<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\AcSurveillance;
use App\Livewire\Modules\Inspection\IctFindings;
use App\Livewire\Modules\Inspection\PnInvestigate;
use App\Livewire\Modules\Inspection\ProductionSurveillance;
use App\Livewire\Modules\Inspection\SelfAudit;
use App\Models\AcscAircraftSummary;
use App\Models\CmlLog;
use App\Models\Division;
use App\Models\IctFinding;
use App\Models\NsrdiLog;
use App\Models\PnInvestigation;
use App\Models\User;
use App\Services\Acsc\AcscInspectionService;
use App\Services\Ict\IctFindingMatcher;
use App\Services\Inspection\SelfAuditService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InspectionEcosystemTest extends TestCase
{
    use RefreshDatabase;

    private function getManagerUser(): User
    {
        $division = Division::firstOrCreate(['name' => 'Cabin']);
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'division_id' => $division->id,
        ]);
        $user->assignRole(RoleHelper::MANAGER);

        return $user;
    }

    public function test_ict_finding_85_percent_matcher_and_peak_document_promotion_from_cml_to_nsrdi(): void
    {
        $finding = IctFinding::create([
            'category' => 'SELF_AUDIT',
            'date' => '2026-11-05',
            'no_finding' => 'ICT-SA-202611-0001',
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LOP',
            'defect_description' => 'Armrest seat 18B broken and loose on cabin',
            'status' => 'Open',
            'area_dept' => 'E. CABIN AREA',
        ]);

        // 1. Create matching CML Log (Open) -> ICT becomes Closed, doc_source = CML, doc_status = Open
        $cml = CmlLog::create([
            'no_doc' => 'CML-10025',
            'aircraft_registration' => 'PK-LOP',
            'description' => 'Armrest seat 18B broken and loose on cabin',
            'status' => 'Open',
            'date' => '2026-11-05',
            'station' => 'CGK',
        ]);

        $finding->refresh();
        $this->assertEquals('Closed', $finding->status);
        $this->assertEquals('CML', $finding->doc_source);
        $this->assertEquals('CML-10025', $finding->no_doc);
        $this->assertEquals('Open', $finding->doc_status);
        $this->assertTrue($finding->isPhysicallyOpenOnAircraft());

        // 2. Defer CML to NSRDI (Open) -> Peak Document promotes to NSRDI, defer keeps CML-10025
        $nsrdi = NsrdiLog::withoutEvents(fn () => NsrdiLog::forceCreate([
            'nsrdi_number' => 'NBA-55019',
            'aircraft_registration' => 'PK-LOP',
            'description' => 'Armrest seat 18B broken and loose on cabin',
            'defer' => 'CML-10025',
            'status' => 'Open',
            'report_date' => '2026-11-05',
            'plan_station' => 'CGK',
        ]));

        app(IctFindingMatcher::class)->run();

        $finding->refresh();
        $this->assertEquals('Closed', $finding->status);
        $this->assertEquals('NSRDI', $finding->doc_source);
        $this->assertEquals('NBA-55019', $finding->no_doc);
        $this->assertEquals('CML-10025', $finding->defer);
        $this->assertEquals('Open', $finding->doc_status);
        $this->assertTrue($finding->isPhysicallyOpenOnAircraft());

        // 3. Daily Report closes NSRDI -> doc_status becomes Closed and physical defect on aircraft is Closed
        $nsrdi->update([
            'status' => 'Closed',
            'close_date' => '2026-11-05',
        ]);

        $finding->refresh();
        $this->assertEquals('Closed', $finding->doc_status);
        $this->assertFalse($finding->isPhysicallyOpenOnAircraft());
    }

    public function test_ac_surveillance_score_rate_dynamically_drops_on_self_audit_finding_and_recovers_when_nsrdi_closes(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $acscService = app(AcscInspectionService::class);

        // Build perfect 100-score inspection for PK-LOP across all 7 areas
        $items = [];
        foreach (config('acsc.checklist', []) as $area) {
            $firstItem = $area['groups'][0]['items'][0];
            $items[] = [
                'area' => $area['name'],
                'item' => $firstItem,
                'func' => 5,
                'appearance' => 5,
            ];
        }

        $inspection = $acscService->saveInspection([
            'acReg' => 'PK-LOP',
            'operator' => 'LION AIR',
            'type' => 'B737-900ER',
            'staSector' => 'CGK',
            'date' => '2026-11-05',
            'surveyor' => 'Deni',
            'items' => $items,
            'defects' => [],
        ]);

        $this->assertEquals(100.0, (float) $inspection->score_total);

        // Unrelated closed NSRDI on PK-LOP from general Daily Report must NOT clutter or penalize AC Surveillance
        NsrdiLog::create([
            'nsrdi_number' => 'NBA-UNRELATED-001',
            'aircraft_registration' => 'PK-LOP',
            'description' => 'General unrelated closed carpet replacement',
            'status' => 'Closed',
            'report_date' => '2026-11-05',
        ]);

        // Now create a Self Audit with 1 UN finding on E. CABIN AREA (weight 25%, penalty -2 on CABIN = -0.50 total weighted score -> 99.50)
        $selfAuditService = app(SelfAuditService::class);
        $evaluated = [];
        foreach (SelfAuditService::getMasterChecklist() as $m) {
            $isUn = ($m['category_code'] === 'E' && $m['item_no'] === 6);
            $evaluated[] = array_merge($m, ['implementation' => $isUn ? 'UN' : 'SAT']);
        }

        $selfAuditService->storeAudit([
            'no_rec' => '20988',
            'plan_date' => '2026-11-05',
            'provider' => 'JT',
            'ac_reg' => 'PK-LOP',
            'station' => 'CGK',
        ], $evaluated, [
            'E_6' => [
                'defect_description' => 'Passenger seat 12A meal table latch broken',
                'severity' => 'Minor',
            ],
        ]);

        // Verify PK-LOP score dropped in AC Surveillance (100 -> 99.5)
        $inspection->refresh();
        $summary = AcscAircraftSummary::where('ac_reg', 'PK-LOP')->first();
        $this->assertEquals(99.5, (float) $inspection->score_total);
        $this->assertEquals(99.5, (float) $summary->last_score);
        $this->assertEquals(1, (int) $summary->last_open_defect_count);

        // Defer finding to CML (still Open on aircraft) -> ICT status is Closed, but physical doc_status is Open -> score stays 99.5
        CmlLog::create([
            'no_doc' => 'CML-8812',
            'aircraft_registration' => 'PK-LOP',
            'description' => 'Passenger seat 12A meal table latch broken',
            'status' => 'Open',
            'date' => '2026-11-05',
            'station' => 'CGK',
        ]);

        $inspection->refresh();
        $this->assertEquals(99.5, (float) $inspection->score_total);

        // Defer CML-8812 to NSRDI and close it in Daily Report -> score recovers to 100.0!
        $nsrdi = NsrdiLog::create([
            'dja_id' => null, // Closed in daily report
            'nsrdi_number' => 'NBA-99881',
            'aircraft_registration' => 'PK-LOP',
            'description' => 'Passenger seat 12A meal table latch broken',
            'defer' => 'CML-8812',
            'status' => 'Closed',
            'report_date' => '2026-11-05',
            'close_date' => '2026-11-05',
        ]);

        $inspection->refresh();
        $summary->refresh();
        $this->assertEquals(100.0, (float) $inspection->score_total);
        $this->assertEquals(100.0, (float) $summary->last_score);
        $this->assertEquals(0, (int) $summary->last_open_defect_count);

        // Verify AC Surveillance Detail Modal shows the ICT-linked NSRDI NBA-99881 and does NOT show NBA-UNRELATED-001
        Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->call('openDetail', $inspection->id)
            ->assertSee('NBA-99881')
            ->assertDontSee('NBA-UNRELATED-001');
    }

    public function test_production_surveillance_creates_pi_finding_and_matches_documents(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        Livewire::actingAs($user)
            ->test(ProductionSurveillance::class)
            ->call('openCreateModal')
            ->set('f_date', '2026-11-05')
            ->set('f_operator', 'ID')
            ->set('f_ac_reg', 'PK-LUY')
            ->set('f_station', 'CGK')
            ->set('f_area_dept', 'GALLEYS')
            ->set('f_defect_description', 'Galley oven latch handle loose')
            ->call('saveFinding')
            ->assertSee('Galley oven latch handle loose')
            ->assertSee('PK-LUY');

        $this->assertDatabaseHas('ict_findings', [
            'category' => 'PI',
            'aircraft_registration' => 'PK-LUY',
            'area_dept' => 'GALLEYS',
            'defect_description' => 'Galley oven latch handle loose',
            'status' => 'Open',
        ]);
    }

    public function test_pn_investigate_ticket_request_and_answer_syncs_to_nsrdi_log(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $nsrdi = NsrdiLog::withoutEvents(fn () => NsrdiLog::forceCreate([
            'nsrdi_number' => 'NBA-77401',
            'aircraft_registration' => 'PK-LQP',
            'aoc' => 'JT',
            'type' => 'B737-800',
            'plan_station' => 'CGK',
            'description' => 'Lavatory flush valve solenoid defective',
            'part_number' => 'WRONG-PN-00',
            'status' => 'Open',
            'report_date' => '2026-11-05',
        ]));

        // 1. Requester creates a P/N Mismatch support ticket
        Livewire::actingAs($user)
            ->test(PnInvestigate::class)
            ->call('openRequestModal')
            ->set('r_nsrdi_number', 'NBA-77401')
            ->set('r_issue_type', 'P/N Mismatch')
            ->call('submitRequest');

        $ticket = PnInvestigation::where('nsrdi_number', 'NBA-77401')->first();
        $this->assertNotNull($ticket);
        $this->assertEquals('PK-LQP', $ticket->aircraft_registration);
        $this->assertEquals('P/N Mismatch', $ticket->issue_type);
        $this->assertEquals('Open', $ticket->status);

        // 2. P/N Investigate Team answers with Valid P/N, Part Name, IPC, CMM, AMM
        Livewire::actingAs($user)
            ->test(PnInvestigate::class)
            ->call('openAnswerModal', $ticket->id)
            ->set('a_valid_pn', 'LAV-VALVE-737-02')
            ->set('a_part_name', 'Lavatory Flush Valve Solenoid')
            ->set('a_ipc_ref', 'IPC 38-31-04 Fig 01 Item 10')
            ->set('a_cmm_ref', 'CMM 38-31-12')
            ->set('a_amm_ref', 'AMM 38-31-00-400-801')
            ->set('a_status', 'Solved')
            ->call('submitAnswer');

        $ticket->refresh();
        $this->assertEquals('LAV-VALVE-737-02', $ticket->valid_pn);
        $this->assertEquals('Lavatory Flush Valve Solenoid', $ticket->part_name);
        $this->assertEquals('IPC 38-31-04 Fig 01 Item 10', $ticket->ipc_ref);
        $this->assertEquals('CMM 38-31-12', $ticket->cmm_ref);
        $this->assertEquals('AMM 38-31-00-400-801', $ticket->amm_ref);
        $this->assertEquals('Solved', $ticket->status);

        // 3. Verify NsrdiLog was automatically updated with the valid P/N and Part Name
        $nsrdi->refresh();
        $this->assertEquals('LAV-VALVE-737-02', $nsrdi->part_number);
        $this->assertEquals('Lavatory Flush Valve Solenoid', $nsrdi->part_description);
    }

    public function test_unified_ict_findings_database_and_ac_surveillance_ict_tab(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        Livewire::actingAs($user)
            ->test(IctFindings::class)
            ->call('openCreateModal')
            ->set('f_category', 'QAA')
            ->set('f_no_finding', 'ICT-QAA-202611-0009')
            ->set('f_date', '2026-11-05')
            ->set('f_operator', 'JT')
            ->set('f_ac_reg', 'PK-LJS')
            ->set('f_station', 'CGK')
            ->set('f_area_dept', 'LAVATORY')
            ->set('f_defect_description', 'Lavatory mirror frame cracked and loose')
            ->call('saveNewFinding')
            ->assertSee('ICT-QAA-202611-0009')
            ->assertSee('PK-LJS')
            ->call('setCategory', 'QAA')
            ->assertSee('Lavatory mirror frame cracked and loose');

        // Verify AC Surveillance ICT Findings tab displays the finding
        Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->set('activeTab', 'ict')
            ->assertSee('ICT-QAA-202611-0009')
            ->assertSee('PK-LJS')
            ->assertSee('Lavatory mirror frame cracked and loose');
    }

    public function test_pn_investigation_five_issue_situations_store_status_and_export(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $nsrdi = NsrdiLog::withoutEvents(fn () => NsrdiLog::forceCreate([
            'nsrdi_number' => 'NBA-99881',
            'aircraft_registration' => 'PK-LOZ',
            'description' => 'Cabin attendant seat latch missing',
            'status' => 'Open',
            'report_date' => '2026-11-05',
        ]));

        // Test Situation 1: Defect NSRDI di EMRO tidak ada P/N (Missing P/N on EMRO)
        Livewire::actingAs($user)
            ->test(PnInvestigate::class)
            ->call('openRequestModal')
            ->set('r_nsrdi_number', 'NBA-99881')
            ->set('r_issue_type', PnInvestigation::ISSUE_MISSING_EMRO_PN)
            ->call('submitRequest');

        $ticket = PnInvestigation::where('nsrdi_number', 'NBA-99881')->first();
        $this->assertNotNull($ticket);
        $this->assertEquals(PnInvestigation::ISSUE_MISSING_EMRO_PN, $ticket->issue_type);
        $this->assertEquals('Waiting Store', $ticket->store_status);

        // Expert answers ticket: Valid P/N found, store status marked Ready at Store
        Livewire::actingAs($user)
            ->test(PnInvestigate::class)
            ->call('openAnswerModal', $ticket->id)
            ->set('a_valid_pn', '9237R-428')
            ->set('a_part_name', 'Attendant Seat Latch Mechanism')
            ->set('a_ipc_ref', 'IPC 25-11-01 Fig 03')
            ->set('a_store_status', 'Ready at Store')
            ->set('a_status', 'In Progress')
            ->call('submitAnswer');

        $ticket->refresh();
        $this->assertEquals('9237R-428', $ticket->valid_pn);
        $this->assertEquals('Ready at Store', $ticket->store_status);

        // Daily Report closes NSRDI -> PnInvestigation ticket automatically marked as Solved
        $nsrdi->update(['status' => 'Closed']);
        $ticket->refresh();
        $this->assertEquals('Solved', $ticket->status);

        // Test Export
        $component = Livewire::actingAs($user)->test(PnInvestigate::class);
        $response = $component->call('export');
        $this->assertNotNull($response);

        // Test Delete
        $component->call('deleteTicket', $ticket->id);
        $this->assertNull(PnInvestigation::find($ticket->id));
    }

    public function test_self_audit_export_and_delete_with_score_recalculation(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();
        $service = app(SelfAuditService::class);

        // Create Self Audit with 1 defect
        $headerData = [
            'no_rec' => '20999',
            'plan_date' => '2026-11-05',
            'provider' => 'JT',
            'ac_reg' => 'PK-LXZ',
            'station' => 'SUB',
            'inspector_name' => 'Budi Santoso',
        ];

        $master = $service::getMasterChecklist();
        $items = [];
        foreach ($master as $m) {
            $key = "{$m['category_code']}_{$m['item_no']}";
            $items[] = [
                'key' => $key,
                'category_code' => $m['category_code'],
                'category_name' => $m['category_name'],
                'item_no' => $m['item_no'],
                'detail_activity' => $m['detail_activity'],
                'implementation' => ($key === 'A_1') ? 'UN' : 'SAT',
            ];
        }

        $defectsData = [
            'A_1' => [
                'no_finding' => 'ICT-SA-TEST-01',
                'defect_description' => 'Placard emergency exit scratched and unreadable',
                'severity' => 'Minor',
            ],
        ];

        $audit = $service->storeAudit($headerData, $items, $defectsData);
        $this->assertNotNull($audit);
        $this->assertDatabaseHas('ict_findings', ['no_finding' => 'ICT-SA-TEST-01']);

        // Test Export
        $component = Livewire::actingAs($user)->test(SelfAudit::class);
        $response = $component->call('export');
        $this->assertNotNull($response);

        // Test Delete
        $component->call('deleteAudit', $audit->id);
        $this->assertDatabaseMissing('self_audits', ['id' => $audit->id]);
        $this->assertDatabaseMissing('ict_findings', ['no_finding' => 'ICT-SA-TEST-01']);
    }
}
