<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\SelfAudit as SelfAuditComponent;
use App\Models\Aircraft;
use App\Models\IctFinding;
use App\Models\SelfAudit;
use App\Models\SelfAuditDefect;
use App\Models\SelfAuditPlan;
use App\Models\User;
use App\Services\Inspection\SelfAuditManualImporter;
use App\Services\Inspection\SelfAuditPlanService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class SelfAuditPlanAndManualImportTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(string $role): User
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    public function test_bulk_plan_creation_and_anti_double_check_enforcement(): void
    {
        $this->actingAsRole(RoleHelper::MANAGER);

        Aircraft::create(['registration' => 'PK-LQP', 'tipe' => 'B737-800', 'maskapai' => 'Lion Air', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-BKM', 'tipe' => 'A320', 'maskapai' => 'Batik Air', 'status' => 'Aktif']);

        $planDate = '2026-12-10';

        // 1. Bulk add 2 registrations for PI
        Livewire::test(SelfAuditComponent::class)
            ->call('openPlanModal')
            ->set('p_plan_date', $planDate)
            ->set('p_division', 'PI')
            ->set('p_station', 'CGK')
            ->set('p_registrations', "PK-LQP, pkbkm\nPK-LQP")
            ->set('p_inspector', 'Inspector PI 1')
            ->call('savePlan')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('self_audit_plans', 2);
        $this->assertDatabaseHas('self_audit_plans', [
            'aircraft_registration' => 'PK-LQP',
            'operator' => 'JT',
            'division' => 'PI',
            'station' => 'CGK',
            'status' => 'Planned',
        ]);
        $this->assertDatabaseHas('self_audit_plans', [
            'aircraft_registration' => 'PK-BKM',
            'operator' => 'ID',
            'division' => 'PI',
            'station' => 'CGK',
            'status' => 'Planned',
        ]);

        // 2. Exact same date + registration must ALWAYS be blocked
        Livewire::test(SelfAuditComponent::class)
            ->call('openPlanModal')
            ->set('p_plan_date', $planDate)
            ->set('p_division', 'CBM')
            ->set('p_station', 'CGK')
            ->set('p_registrations', 'PK-LQP')
            ->set('p_allow_recent_overlap', true)
            ->call('savePlan')
            ->assertHasErrors(['p_registrations']);

        // 3. Different date within 14-day window blocked unless explicitly confirmed
        Livewire::test(SelfAuditComponent::class)
            ->call('openPlanModal')
            ->set('p_plan_date', '2026-12-15')
            ->set('p_division', 'PI')
            ->set('p_station', 'SUB')
            ->set('p_registrations', 'PK-LQP')
            ->set('p_allow_recent_overlap', false)
            ->call('savePlan')
            ->assertHasErrors(['p_registrations']);

        // 4. Allowed when user ticks confirmation for different date
        Livewire::test(SelfAuditComponent::class)
            ->call('openPlanModal')
            ->set('p_plan_date', '2026-12-15')
            ->set('p_division', 'PI')
            ->set('p_station', 'SUB')
            ->set('p_registrations', 'PK-LQP')
            ->set('p_allow_recent_overlap', true)
            ->call('savePlan')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('self_audit_plans', 3);
    }

    public function test_saving_self_audit_auto_completes_matching_plan_and_start_from_plan_prefills_form(): void
    {
        $this->actingAsRole(RoleHelper::MANAGER);

        $plan = SelfAuditPlan::create([
            'plan_date' => '2026-12-12',
            'division' => 'PI',
            'aircraft_registration' => 'PK-SAW',
            'operator' => 'IU',
            'station' => 'SUB',
            'assigned_inspector' => 'Budi PI',
            'status' => SelfAuditPlan::STATUS_PLANNED,
        ]);

        $component = Livewire::test(SelfAuditComponent::class)
            ->call('startAuditFromPlan', $plan->id)
            ->assertSet('activeTab', 'form')
            ->assertSet('f_schedule_type', 'PI')
            ->assertSet('f_ac_reg', 'PK-SAW')
            ->assertSet('f_station', 'SUB')
            ->assertSet('f_provider', 'IU')
            ->assertSet('f_inspector_name', 'Budi PI')
            ->call('saveAudit')
            ->assertHasNoErrors();

        $savedAudit = SelfAudit::where('ac_reg', 'PK-SAW')->firstOrFail();
        $plan->refresh();

        $this->assertSame(SelfAuditPlan::STATUS_DONE, $plan->status);
        $this->assertSame($savedAudit->id, $plan->self_audit_id);
        $this->assertNotNull($component);
    }

    public function test_manual_gform_csv_import_creates_multi_division_audits_findings_and_completes_plans(): void
    {
        $this->actingAsRole(RoleHelper::MANAGER);

        $plan = SelfAuditPlan::create([
            'plan_date' => '2026-12-02',
            'division' => 'PI',
            'aircraft_registration' => 'PK-LQP',
            'operator' => 'JT',
            'station' => 'CGK',
            'status' => SelfAuditPlan::STATUS_PLANNED,
        ]);

        $csv = implode("\r\n", [
            'Tanggal,Divisi,Registrasi,AOC,Station,Inspector,Area,Defect Description,Part Category,Severity,Corrective Action,Remarks',
            '2026-12-02,CBM,PK-LQP,JT,CGK,Auditor CBM,E. CABIN AREA,Seat cover 12A sobek,SEAT,Minor,Replace cover,GForm',
            '2026-12-02,CBM,PK-LQP,JT,CGK,Auditor CBM,D. LAVATORY AREA,Wastafel mampet,LAVATORY,Major,Flush drain,GForm',
            '2026-12-02,PAINTING,PK-BKM,ID,CGK,Auditor Paint,A. GENERAL EXTERIOR AREA,Paint peel off fuselage kiri,EXTERIOR,Major,Repaint area,GForm',
            '2026-12-02,AIEC,PK-IUJ,IU,SUB,Auditor AIEC,E. CABIN AREA,No Defect,,Minor,,Clean',
        ]);

        $file = UploadedFile::fake()->createWithContent('gform_self_audit.csv', $csv);

        Livewire::test(SelfAuditComponent::class)
            ->set('manualImportFile', $file)
            ->set('manualImportDivision', 'CBM')
            ->call('importManualSelfAudit')
            ->assertHasNoErrors();

        // 3 sessions: (CBM PK-LQP with 2 defects), (PAINTING PK-BKM with 1 defect), (AIEC PK-IUJ Passed 0 defects)
        $this->assertDatabaseCount('self_audits', 3);

        $cbmAudit = SelfAudit::where('ac_reg', 'PK-LQP')->where('schedule_type', 'CBM')->firstOrFail();
        $this->assertSame(2, $cbmAudit->total_published_findings);

        $paintAudit = SelfAudit::where('ac_reg', 'PK-BKM')->where('schedule_type', 'PAINTING')->firstOrFail();
        $this->assertSame(1, $paintAudit->total_published_findings);

        $aiecAudit = SelfAudit::where('ac_reg', 'PK-IUJ')->where('schedule_type', 'AIEC')->firstOrFail();
        $this->assertSame(0, $aiecAudit->total_published_findings);
        $this->assertSame('Passed', $aiecAudit->status);

        // ICT Findings synchronized automatically for all 3 defects
        $this->assertSame(3, IctFinding::where('category', 'SELF_AUDIT')->count());

        // Matching PI plan for PK-LQP automatically completed
        $plan->refresh();
        $this->assertSame(SelfAuditPlan::STATUS_DONE, $plan->status);
        $this->assertSame($cbmAudit->id, $plan->self_audit_id);

        // Readiness summary reflects all divisions
        $readiness = app(SelfAuditPlanService::class)->readinessSummary();
        $this->assertSame(1, $readiness['divisions']['CBM']['audits']);
        $this->assertSame(2, $readiness['divisions']['CBM']['findings']);
        $this->assertSame(1, $readiness['divisions']['PAINTING']['audits']);
        $this->assertSame(1, $readiness['divisions']['AIEC']['audits']);
        $this->assertSame(3, $readiness['unique_audited_fleet']);
    }

    public function test_self_audit_page_renders_new_tabs_and_template_download(): void
    {
        $this->actingAsRole(RoleHelper::MANAGER);

        $this->get(route('modules.inspection.self-audit'))
            ->assertOk()
            ->assertSee('Self Audit Plan')
            ->assertSee('Import Manual')
            ->assertSee('Multi-Division Self Audit Readiness');

        $csv = SelfAuditManualImporter::templateCsvContent();
        $firstLine = str_getcsv(strtok($csv, "\r\n") ?: '');
        $this->assertSame(SelfAuditManualImporter::STANDARD_HEADERS, $firstLine);
        $this->assertCount(27, $firstLine);
        $this->assertStringContainsString('PAINTING', $csv);
        $this->assertStringContainsString('AIEC', $csv);
    }

    public function test_standard_27_column_header_import_groups_by_no_rec_maps_all_fields_and_skips_duplicate_no_rec(): void
    {
        $this->actingAsRole(RoleHelper::MANAGER);

        $headers = SelfAuditManualImporter::STANDARD_HEADERS;
        $rows = [
            $headers,
            [
                '1', '20990', 'CBM', 'BEAUTIFICATION_INSP', 'SVR-101', '2026-12-05', 'ID-CBM-CGK-261205',
                'ID', 'PK-LUY', 'CGK', 'A. GENERAL EXTERIOR AREA', 'Auditor Satu', '240188', '081234567890',
                'CGK', 'Pembina A', 'LG-CL-CBM-01', 'Ensure the Placard and Marking are readable.', 'SAT',
                'Open', '', '', 'KEY-1', '2026-12-05 08:00:00', 'creator_one', '2026-12-05 08:05:00', 'updater_one',
            ],
            [
                '2', '20990', 'CBM', 'BEAUTIFICATION_INSP', 'SVR-101', '2026-12-05', 'ID-CBM-CGK-261205',
                'ID', 'PK-LUY', 'CGK', 'B. COCKPIT AREA', 'Auditor Satu', '240188', '081234567890',
                'CGK', 'Pembina A', 'LG-CL-CBM-01', 'Ensure the cockpit area is clean and satisfied.', 'N/A',
                'Open', '', '', 'KEY-2', '2026-12-05 08:00:00', 'creator_one', '2026-12-05 08:05:00', 'updater_one',
            ],
            [
                '3', '20990', 'CBM', 'BEAUTIFICATION_INSP', 'SVR-101', '2026-12-05', 'ID-CBM-CGK-261205',
                'ID', 'PK-LUY', 'CGK', 'D. LAVATORY AREA', 'Auditor Satu', '240188', '081234567890',
                'CGK', 'Pembina A', 'LG-CL-CBM-01', 'Ensure the Wastafel is clean and not clog.', 'UN',
                'Open', 'Wastafel lavatory fwd tersumbat', '', 'KEY-20990-D3', '2026-12-05 08:00:00', 'creator_one', '2026-12-05 08:05:00', 'updater_one',
            ],
            [
                '4', '20990', 'CBM', 'BEAUTIFICATION_INSP', 'SVR-101', '2026-12-05', 'ID-CBM-CGK-261205',
                'ID', 'PK-LUY', 'CGK', 'E. CABIN AREA', 'Auditor Satu', '240188', '081234567890',
                'CGK', 'Pembina A', 'LG-CL-CBM-01', 'Ensure the cabin floor, carpet, and emergency line are clean and satisfied.', 'UN',
                'Closed', 'Carpet row 14 kotor kopi', '', 'KEY-20990-E5', '2026-12-05 08:00:00', 'creator_one', '2026-12-05 08:05:00', 'updater_one',
            ],
        ];

        $csv = '';
        foreach ($rows as $row) {
            $csv .= implode(',', array_map(fn (string $v) => '"'.str_replace('"', '""', $v).'"', $row))."\r\n";
        }

        $file = UploadedFile::fake()->createWithContent('self_audit_standard_27.csv', $csv);

        Livewire::test(SelfAuditComponent::class)
            ->set('manualImportFile', $file)
            ->set('manualImportDivision', 'CBM')
            ->call('importManualSelfAudit')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('self_audits', 1);

        $audit = SelfAudit::with(['items', 'defects'])->where('no_rec', '20990')->firstOrFail();
        $this->assertSame('CBM', $audit->schedule_type);
        $this->assertSame('BEAUTIFICATION_INSP', $audit->objectivity);
        $this->assertSame('SVR-101', $audit->insp_svr_no);
        $this->assertSame('2026-12-05', $audit->plan_date->toDateString());
        $this->assertSame('ID-CBM-CGK-261205', $audit->periode);
        $this->assertSame('ID', $audit->provider);
        $this->assertSame('PK-LUY', $audit->ac_reg);
        $this->assertSame('CGK', $audit->station);
        $this->assertSame('Auditor Satu', $audit->inspector_name);
        $this->assertSame('240188', $audit->inspector_id);
        $this->assertSame('081234567890', $audit->auditee_contact);
        $this->assertSame('LG-CL-CBM-01', $audit->checklist_no);
        $this->assertSame('creator_one', $audit->owner);
        $this->assertSame(1, $audit->total_na);
        $this->assertSame(2, $audit->total_un);
        $this->assertSame(2, $audit->total_published_findings);

        // Verify exact checkpoint matching & defect status preservation
        $lavItem = $audit->items->where('category_code', 'D')->where('item_no', 3)->firstOrFail();
        $this->assertSame('UN', $lavItem->implementation);

        $cabinItem = $audit->items->where('category_code', 'E')->where('item_no', 5)->firstOrFail();
        $this->assertSame('UN', $cabinItem->implementation);

        $cockpitItem = $audit->items->where('category_code', 'B')->where('item_no', 1)->firstOrFail();
        $this->assertSame('N/A', $cockpitItem->implementation);

        $openDefect = $audit->defects->firstWhere('no_finding', 'KEY-20990-D3');
        $this->assertNotNull($openDefect);
        $this->assertSame('Open', $openDefect->status);
        $this->assertSame('Wastafel lavatory fwd tersumbat', $openDefect->defect_description);

        $closedDefect = $audit->defects->firstWhere('no_finding', 'KEY-20990-E5');
        $this->assertNotNull($closedDefect);
        $this->assertSame('Closed', $closedDefect->status);
        $this->assertSame('Carpet row 14 kotor kopi', $closedDefect->defect_description);

        // Re-importing the exact same NO_REC skips duplicate gracefully
        $duplicateFile = UploadedFile::fake()->createWithContent('self_audit_standard_27_dup.csv', $csv);
        Livewire::test(SelfAuditComponent::class)
            ->set('manualImportFile', $duplicateFile)
            ->set('manualImportDivision', 'CBM')
            ->call('importManualSelfAudit')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('self_audits', 1);
    }

    public function test_inspector_filter_works_across_tabs_and_result_columns_use_neutral_styling(): void
    {
        $this->actingAsRole(RoleHelper::MANAGER);

        $auditAlice = SelfAudit::create([
            'no_rec' => 'SA-ALICE-1',
            'audit_type' => SelfAudit::TYPE_AIRCRAFT,
            'schedule_type' => 'CBM',
            'plan_date' => '2026-12-10',
            'provider' => 'JT',
            'ac_reg' => 'PK-AL1',
            'station' => 'CGK',
            'inspector_name' => 'Alice Tester',
            'total_sat' => 21,
            'total_un' => 2,
            'total_published_findings' => 2,
            'score' => 91.30,
            'status' => 'Defect Found',
        ]);

        SelfAuditDefect::create([
            'self_audit_id' => $auditAlice->id,
            'no_finding' => 'FND-ALICE-1',
            'category_code' => 'E',
            'item_no' => 1,
            'defect_description' => 'Seat cover Alice torn',
            'status' => 'Open',
            'is_closed' => false,
        ]);

        $auditBob = SelfAudit::create([
            'no_rec' => 'SA-BOB-1',
            'audit_type' => SelfAudit::TYPE_ROOM,
            'schedule_type' => 'CBM',
            'plan_date' => '2026-12-11',
            'provider' => 'ROOM',
            'room_name' => 'Cabin Store',
            'room_location' => 'CGK T1',
            'station' => 'CGK',
            'inspector_name' => 'Bob Tester',
            'total_published_findings' => 1,
            'status' => 'Defect Found',
        ]);

        SelfAuditDefect::create([
            'self_audit_id' => $auditBob->id,
            'no_finding' => 'FND-BOB-1',
            'category_code' => 'ROOM',
            'item_no' => 1,
            'defect_description' => 'Rack Bob messy',
            'status' => 'Open',
            'is_closed' => false,
        ]);

        // History: neutral styling (no colorful pills on RESULT / TOTAL_FINDING) and inspector filter works
        $component = Livewire::test(SelfAuditComponent::class)
            ->assertSee('SA-ALICE-1')
            ->assertSee('SA-BOB-1')
            ->assertDontSee('rgba(245,158,11,0.2)', false)
            ->assertDontSee('rgba(16,185,129,0.2)', false)
            ->set('inspectorFilter', 'Alice Tester')
            ->assertSee('SA-ALICE-1')
            ->assertDontSee('SA-BOB-1');

        // Aircraft Findings tab respects inspectorFilter
        $component->call('setTab', 'defects')
            ->assertSee('FND-ALICE-1')
            ->set('inspectorFilter', 'Bob Tester')
            ->assertDontSee('FND-ALICE-1');

        // Room Findings tab respects inspectorFilter
        $component->call('setTab', 'room_findings')
            ->assertSee('FND-BOB-1')
            ->set('inspectorFilter', 'Alice Tester')
            ->assertDontSee('FND-BOB-1');

        // resetFilters clears inspectorFilter
        $component->call('resetFilters')
            ->assertSet('inspectorFilter', '')
            ->assertSee('FND-BOB-1');
    }
}
