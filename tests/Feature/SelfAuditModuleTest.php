<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\SelfAudit;
use App\Models\Division;
use App\Models\IctFinding;
use App\Models\SelfAudit as SelfAuditModel;
use App\Models\User;
use App\Services\Inspection\SelfAuditService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SelfAuditModuleTest extends TestCase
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

    public function test_self_audit_page_renders_successfully(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $response = $this->actingAs($user)->get(route('modules.inspection.self-audit'));

        $response->assertStatus(200);
        $response->assertSee('Self Audit');
        $response->assertDontSee('LG-CL-CBM-01');
    }

    public function test_submitting_self_audit_with_un_items_creates_audit_items_and_syncs_to_ict_findings(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $service = app(SelfAuditService::class);
        $masterItems = SelfAuditService::getMasterChecklist();

        $evaluated = [];
        $defects = [];

        foreach ($masterItems as $item) {
            $isUn = ($item['category_code'] === 'A' && $item['item_no'] === 2);

            $evaluated[] = array_merge($item, [
                'implementation' => $isUn ? 'UN' : 'SAT',
                'remarks' => $isUn ? 'Fuselage kotor' : null,
            ]);

            if ($isUn) {
                $defects['A_2'] = [
                    'defect_description' => 'Fuselage kotor pada section 41',
                    'severity' => 'Major',
                    'corrective_action' => 'Cleaning body pesawat',
                    'photo_path' => null,
                ];
            }
        }

        $audit = $service->storeAudit([
            'no_rec' => '20955',
            'schedule_type' => 'CBM',
            'objectivity' => 'BEAUTIFICATION_INSP',
            'plan_date' => '2026-10-26',
            'periode' => '202610',
            'provider' => 'ID',
            'ac_reg' => 'PK-LUY',
            'station' => 'CGK',
            'inspector_name' => $user->name,
            'checklist_no' => 'LG-CL-CBM-01',
            'created_by' => $user->id,
        ], $evaluated, $defects);

        // Assert SelfAudit created
        $this->assertDatabaseHas('self_audits', [
            'id' => $audit->id,
            'no_rec' => '20955',
            'ac_reg' => 'PK-LUY',
            'provider' => 'ID',
            'station' => 'CGK',
            'total_sat' => 22,
            'total_un' => 1,
            'status' => 'Defect Found',
        ]);

        // Assert exactly 23 items created
        $this->assertCount(23, $audit->items);

        // Assert Defect created
        $this->assertDatabaseHas('self_audit_defects', [
            'self_audit_id' => $audit->id,
            'category_code' => 'A',
            'item_no' => 2,
            'defect_description' => 'Fuselage kotor pada section 41',
            'severity' => 'Major',
            'status' => 'Open',
        ]);

        // Assert synchronized to ict_findings
        $this->assertDatabaseHas('ict_findings', [
            'category' => 'SELF_AUDIT',
            'aircraft_registration' => 'PK-LUY',
            'operator' => 'ID',
            'station' => 'CGK',
            'status' => 'Open',
            'defect_description' => 'Fuselage kotor pada section 41',
            'doc_source' => 'Self Audit',
            'no_rec' => '20955',
            'no_doc' => null,
        ]);
    }

    public function test_category_summary_and_score_calculation(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $service = app(SelfAuditService::class);
        $masterItems = SelfAuditService::getMasterChecklist();

        $evaluated = [];
        foreach ($masterItems as $item) {
            // Cat A has 3 items: 1 SAT, 2 UN (matches screenshot)
            if ($item['category_code'] === 'A') {
                $impl = $item['item_no'] === 1 ? 'SAT' : 'UN';
            } else {
                $impl = 'SAT';
            }

            $evaluated[] = array_merge($item, [
                'implementation' => $impl,
                'remarks' => null,
            ]);
        }

        $audit = $service->storeAudit([
            'no_rec' => '20999',
            'plan_date' => '2026-11-05',
            'provider' => 'JT',
            'ac_reg' => 'PK-LEF',
            'station' => 'SUB',
            'created_by' => $user->id,
        ], $evaluated);

        $summary = $audit->category_summary;

        // Check Category A summary (1 SAT, 2 UN)
        $this->assertEquals(1, $summary['A']['sat']);
        $this->assertEquals(2, $summary['A']['un']);
        $this->assertEquals(0, $summary['A']['na']);
        $this->assertEquals(0, $summary['A']['np']);

        // Check overall score: 21 SAT out of 23 = 91.30%
        $this->assertEquals(21, $audit->total_sat);
        $this->assertEquals(2, $audit->total_un);
        $this->assertEquals(91.30, $audit->score);
    }

    public function test_toggling_defect_status_syncs_with_ict_finding_and_audit(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $service = app(SelfAuditService::class);
        $masterItems = SelfAuditService::getMasterChecklist();

        $evaluated = [];
        $defects = [];

        foreach ($masterItems as $item) {
            $isUn = ($item['category_code'] === 'C' && $item['item_no'] === 1);
            $evaluated[] = array_merge($item, ['implementation' => $isUn ? 'UN' : 'SAT']);
            if ($isUn) {
                $defects['C_1'] = [
                    'defect_description' => 'Galley latch broken',
                    'severity' => 'Minor',
                    'corrective_action' => 'Replace latch',
                ];
            }
        }

        $audit = $service->storeAudit([
            'no_rec' => '21000',
            'plan_date' => '2026-11-05',
            'provider' => 'JT',
            'ac_reg' => 'PK-LFO',
            'station' => 'CGK',
            'created_by' => $user->id,
        ], $evaluated, $defects);

        $defect = $audit->defects()->first();
        $this->assertNotNull($defect);
        $this->assertEquals('Open', $defect->status);

        // Update status to Closed
        $service->updateDefectStatus($defect->id, 'Closed', $user->name);

        $defect->refresh();
        $this->assertEquals('Closed', $defect->status);
        $this->assertNotNull($defect->closed_at);
        $this->assertEquals($user->name, $defect->closed_by);

        // Verify ICT finding is also updated
        $ictFinding = IctFinding::find($defect->ict_finding_id);
        $this->assertEquals('Closed', $ictFinding->status);
        $this->assertEquals(now()->toDateString(), $ictFinding->closed_date?->toDateString());

        // Since all defects on this audit are closed, audit status should be Resolved
        $audit->refresh();
        $this->assertEquals('Resolved', $audit->status);
    }

    public function test_livewire_component_open_detail_modal_shows_kapan_dimana_dan_defect(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $service = app(SelfAuditService::class);
        $masterItems = SelfAuditService::getMasterChecklist();

        $evaluated = [];
        $defects = [];
        foreach ($masterItems as $item) {
            $isUn = ($item['category_code'] === 'D' && $item['item_no'] === 3);
            $evaluated[] = array_merge($item, ['implementation' => $isUn ? 'UN' : 'SAT']);
            if ($isUn) {
                $defects['D_3'] = [
                    'defect_description' => 'Wastafel mampet',
                    'severity' => 'Minor',
                    'corrective_action' => 'Unclog pipe',
                ];
            }
        }

        $audit = $service->storeAudit([
            'no_rec' => '21001',
            'plan_date' => '2026-11-05',
            'provider' => 'IU',
            'ac_reg' => 'PK-SAU',
            'station' => 'DPS',
            'inspector_name' => 'Inspector Bali',
            'created_by' => $user->id,
        ], $evaluated, $defects);

        Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->assertSee('PK-SAU')
            ->call('openDetail', $audit->id)
            ->assertSet('showDetailModal', true)
            ->assertSet('selectedAuditId', $audit->id)
            ->assertSee('Score Rate')
            ->assertSee('Self Audit Findings')
            ->assertSee('Wastafel mampet')
            ->assertDontSee('Shift 2 (Siang)')
            ->assertSee('DPS');
    }

    /**
     * @return array{0: User, 1: SelfAuditModel}
     */
    private function createAuditWithDefect(): array
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $evaluated = [];
        foreach (SelfAuditService::getMasterChecklist() as $item) {
            $isUn = $item['category_code'] === 'D' && $item['item_no'] === 3;
            $evaluated[] = array_merge($item, ['implementation' => $isUn ? 'UN' : 'SAT']);
        }

        $audit = app(SelfAuditService::class)->storeAudit([
            'no_rec' => '21002',
            'plan_date' => '2026-11-04',
            'provider' => 'JT',
            'ac_reg' => 'PK-LEF',
            'station' => 'SUB',
            'inspector_name' => 'Budi Santoso',
            'created_by' => $user->id,
        ], $evaluated, [
            'D_3' => [
                'defect_description' => 'Wastafel mampet',
                'severity' => 'Major',
                'corrective_action' => 'Unclog pipe',
            ],
        ]);

        return [$user, $audit];
    }

    public function test_official_report_renders_letterhead_findings_and_full_checklist(): void
    {
        [$user, $audit] = $this->createAuditWithDefect();

        $this->actingAs($user)
            ->get(route('modules.inspection.self-audit.pdf', $audit->id))
            ->assertOk()
            ->assertSee('BATAM AERO TECHNIC')
            ->assertSee('LG-CBM-SA-20261104-PKLEF-21002')
            ->assertSee('Aircraft Cabin Self Audit Report')
            ->assertSee('Wastafel mampet')
            ->assertSee('Major')
            ->assertSee('Approved By')
            ->assertSee('Appendix A')
            ->assertSee('Do check of Cabin emergency Equipment')
            ->assertDontSee('Appendix B');
    }

    public function test_official_report_requires_permission(): void
    {
        [, $audit] = $this->createAuditWithDefect();
        $userWithoutPermission = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);

        $this->actingAs($userWithoutPermission)
            ->get(route('modules.inspection.self-audit.pdf', $audit->id))
            ->assertForbidden();
    }

    public function test_finding_closed_from_ict_side_is_counted_closed_and_can_be_reopened(): void
    {
        [$user, $audit] = $this->createAuditWithDefect();
        $defect = $audit->defects()->first();
        IctFinding::whereKey($defect->ict_finding_id)->update(['status' => 'Closed']);

        $component = Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->call('openDetail', $audit->id)
            ->assertSee('0 Open')
            ->assertSee('1 Closed')
            ->assertSee('Reopen')
            ->call('toggleDefectStatus', $defect->id);

        $this->assertSame('Open', $defect->fresh()->status);
        $this->assertSame('Open', IctFinding::find($defect->ict_finding_id)->status);
        $component->assertSee('1 Open');
    }

    public function test_defect_photo_preview_uses_stored_photo(): void
    {
        [$user, $audit] = $this->createAuditWithDefect();
        $defect = $audit->defects()->first();
        $defect->update(['photo_path' => 'self-audit-defects/photo.jpg', 'no_finding' => "ICT-O'NEIL-1"]);

        Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->call('openDefectPhoto', $defect->id)
            ->assertSet('previewPhotoTitle', "ICT-O'NEIL-1")
            ->assertSet('previewPhotoUrl', route('modules.inspection.self-audit.defect-photo', $defect->id, false));
    }

    public function test_detail_modal_area_summary_includes_item_and_defect_breakdown(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $evaluated = [];
        $defects = [];
        foreach (SelfAuditService::getMasterChecklist() as $item) {
            $isUn = $item['category_code'] === 'D' && $item['item_no'] === 3;
            $isNa = $item['category_code'] === 'B' && $item['item_no'] === 4;
            $evaluated[] = array_merge($item, [
                'implementation' => $isUn ? 'UN' : ($isNa ? 'N/A' : 'SAT'),
                'remarks' => $isNa ? 'Equipment check not applicable' : null,
            ]);
            if ($isUn) {
                $defects['D_3'] = [
                    'no_finding' => 'ICT-SA-202611-0099',
                    'defect_description' => 'Wastafel mampet',
                    'severity' => 'Major',
                    'corrective_action' => 'Unclog pipe',
                ];
            }
        }

        $audit = app(SelfAuditService::class)->storeAudit([
            'no_rec' => '21002',
            'plan_date' => '2026-11-05',
            'provider' => 'IU',
            'ac_reg' => 'PK-SAU',
            'station' => 'DPS',
            'inspector_name' => 'Inspector Bali',
            'created_by' => $user->id,
        ], $evaluated, $defects);

        app(SelfAuditService::class)->updateDefectStatus($audit->defects()->first()->id, 'Closed', 'Lead Bali');

        Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->assertDontSee('Ensure the toilet including the flapper is clean and satisfied.')
            ->call('openDetail', $audit->id)
            ->assertSee('Ensure the toilet including the flapper is clean and satisfied.')
            ->assertSee('Remarks: Equipment check not applicable')
            ->assertSee('ICT-SA-202611-0099')
            ->assertSee('Major')
            ->assertSee('Action: Unclog pipe')
            ->assertSee('Closed by Lead Bali')
            ->assertSeeHtml("toggle('D', 'UN')")
            ->assertSeeHtml("toggle('A', 'SAT')");
    }

    public function test_one_un_checkpoint_can_have_several_defects_from_the_form(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();
        $component = Livewire::actingAs($user)->test(SelfAudit::class);
        $cabinSeatIndex = collect(SelfAuditService::getMasterChecklist())
            ->search(fn (array $item) => $item['category_code'] === 'E' && $item['item_no'] === 6);
        $lavatoryIndex = collect(SelfAuditService::getMasterChecklist())
            ->search(fn (array $item) => $item['category_code'] === 'D' && $item['item_no'] === 3);

        $component
            ->call('setTab', 'form')
            ->set('f_ac_reg', 'PK-LEF')
            ->set('f_station', 'SUB')
            ->call('setImplementation', $cabinSeatIndex, 'UN')
            ->call('setImplementation', $lavatoryIndex, 'UN')
            ->call('addDefect', 'E_6')
            ->call('addDefect', 'E_6')
            ->assertSee('Defect 3')
            ->call('removeDefect', 'E_6', 2)
            ->assertDontSee('Defect 3')
            ->set('defectsData.E_6.0.defect_description', 'Armrest seat 18B kendur')
            ->set('defectsData.E_6.1.defect_description', 'Table latch seat 19C aus')
            ->set('defectsData.E_6.1.severity', 'Major')
            ->set('defectsData.D_3.0.defect_description', 'Wastafel mampet')
            ->call('saveAudit')
            ->assertHasNoErrors();

        $audit = SelfAuditModel::where('ac_reg', 'PK-LEF')->firstOrFail();
        $this->assertSame(2, $audit->total_un, 'skor tetap dihitung per checkpoint');
        $this->assertSame(3, $audit->total_published_findings);
        $this->assertSame(3, IctFinding::where('category', 'SELF_AUDIT')->count());

        $numbers = $audit->defects()->pluck('no_finding');
        $this->assertCount(3, $numbers->unique(), 'setiap defect mendapat nomor finding sendiri');

        $seatDefects = $audit->defects()->where('category_code', 'E')->where('item_no', 6)->get();
        $this->assertCount(2, $seatDefects);
        $this->assertSame(1, $seatDefects->pluck('self_audit_item_id')->unique()->count());
        $this->assertSame('Major', $seatDefects->firstWhere('defect_description', 'Table latch seat 19C aus')->severity);
    }

    public function test_detail_shows_every_defect_of_a_checkpoint(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $evaluated = [];
        foreach (SelfAuditService::getMasterChecklist() as $item) {
            $evaluated[] = array_merge($item, ['implementation' => $item['category_code'] === 'E' && $item['item_no'] === 6 ? 'UN' : 'SAT']);
        }
        $audit = app(SelfAuditService::class)->storeAudit(['no_rec' => '21010', 'plan_date' => '2026-11-04', 'ac_reg' => 'PK-LEF', 'station' => 'SUB'], $evaluated, [
            'E_6' => [
                ['defect_description' => 'Armrest seat 18B kendur'],
                ['defect_description' => 'Table latch seat 19C aus'],
                ['defect_description' => ''],
            ],
        ]);

        $this->assertSame(2, $audit->defects->count(), 'defect tanpa uraian tidak disimpan');

        Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->call('openDetail', $audit->id)
            ->assertSee('Self Audit Findings')
            ->assertSee('Armrest seat 18B kendur')
            ->assertSee('Table latch seat 19C aus');
    }

    public function test_periode_and_finding_numbers_follow_the_ict_app_format(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $this->getManagerUser();

        // PERIODE dari file ICT PI di bulan yang sama dipakai sebagai urutan terakhir
        IctFinding::create(['category' => 'PI', 'no_finding' => 'X', 'aircraft_registration' => 'PK-LOP', 'periode' => 'JT-CBM-SUB-261107']);

        $evaluated = [];
        foreach (SelfAuditService::getMasterChecklist() as $item) {
            $isUn = ($item['category_code'] === 'E' && $item['item_no'] === 2) || ($item['category_code'] === 'D' && $item['item_no'] === 3);
            $evaluated[] = array_merge($item, ['implementation' => $isUn ? 'UN' : 'SAT']);
        }

        $service = app(SelfAuditService::class);
        $audit = $service->storeAudit(['no_rec' => '30001', 'plan_date' => '2026-11-04', 'provider' => 'JT', 'ac_reg' => 'PK-LEF', 'station' => 'sub'], $evaluated, [
            'E_2' => [['defect_description' => 'Placard UU at partisi front faded'], ['defect_description' => 'Placard open/buka at entry door aft faded']],
            'D_3' => [['defect_description' => 'Wastafel mampet']],
        ]);

        $this->assertSame('JT-CBM-SUB-261108', $audit->periode);
        $this->assertEqualsCanonicalizing(
            ['JT-CBM-SUB-261108-5-2-0', 'JT-CBM-SUB-261108-5-2-1', 'JT-CBM-SUB-261108-4-3-0'],
            $audit->defects->pluck('no_finding')->all()
        );

        $ict = IctFinding::where('no_finding', 'JT-CBM-SUB-261108-4-3-0')->firstOrFail();
        $this->assertSame('30001', $ict->no_rec);
        $this->assertSame('JT-CBM-SUB-261108', $ict->periode);
        $this->assertSame('D. LAVATORY AREA', $ict->scope);

        $next = $service->storeAudit(['no_rec' => '30002', 'plan_date' => '2026-11-20', 'provider' => 'JT', 'ac_reg' => 'PK-LEG', 'station' => 'SUB'], $evaluated);
        $this->assertSame('JT-CBM-SUB-261109', $next->periode);
    }

    public function test_history_and_findings_tabs_use_the_excel_columns(): void
    {
        [$user, $audit] = $this->createAuditWithDefect();

        Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->assertSee('PERFORM_DATE')
            ->assertSee('TOTAL_FINDING')
            ->assertSee($audit->periode)
            ->call('setTab', 'defects')
            ->assertSee('FINDING_NO')
            ->assertSee('STATUS DOC')
            ->assertSee($audit->defects->first()->no_finding);
    }

    public function test_input_choice_modal_starts_aircraft_checklist_or_room_form(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->call('openInputChoiceModal')
            ->assertSet('showInputChoiceModal', true)
            ->assertSee('Select Self Audit Type')
            ->assertSee('Aircraft')
            ->assertSee('Room')
            ->call('startInput', 'room')
            ->assertSet('showInputChoiceModal', false)
            ->assertSet('activeTab', 'form')
            ->assertSet('f_audit_type', 'room')
            ->assertSee('ROOM SELF AUDIT FORM')
            ->assertDontSee('CHECKLIST ITEMS')
            ->call('startInput', 'aircraft')
            ->assertSet('activeTab', 'form')
            ->assertSet('f_audit_type', 'aircraft')
            ->assertSee('SELF AUDIT CHECKLIST')
            ->assertSee('CATEGORY SUMMARY');
    }

    public function test_room_self_audit_form_saves_without_checklist_syncs_findings_and_excludes_aircraft_metrics(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        // 1. Passed Room Audit (no findings)
        Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->call('startInput', 'room')
            ->set('f_plan_date', '2026-12-03')
            ->set('f_schedule_type', 'CBM')
            ->set('f_station', 'CGK')
            ->set('f_room_name', 'Briefing Room')
            ->set('f_room_location', 'Hangar 2 Floor 1')
            ->set('f_room_condition', 'passed')
            ->set('f_remarks', 'Clean and organized')
            ->call('saveAudit')
            ->assertHasNoErrors();

        $passedRoom = SelfAuditModel::where('room_name', 'Briefing Room')->firstOrFail();
        $this->assertSame('room', $passedRoom->audit_type);
        $this->assertNull($passedRoom->ac_reg);
        $this->assertSame('Passed', $passedRoom->status);
        $this->assertSame(0, $passedRoom->items()->count());
        $this->assertSame(0, $passedRoom->total_published_findings);

        // 2. Room Audit with findings
        Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->call('startInput', 'room')
            ->set('f_plan_date', '2026-12-03')
            ->set('f_schedule_type', 'CBM')
            ->set('f_station', 'CGK')
            ->set('f_room_name', 'Chemical Room')
            ->set('f_room_location', 'Hangar 4')
            ->call('setRoomCondition', 'finding')
            ->call('addRoomFinding')
            ->set('roomFindings.0.area', 'Safety & Emergency Readiness')
            ->set('roomFindings.0.defect_description', 'Fire extinguisher pressure gauge in red zone')
            ->set('roomFindings.0.severity', 'Critical')
            ->set('roomFindings.0.corrective_action', 'Replace extinguisher unit')
            ->set('roomFindings.1.area', 'Materials & Chemical Control')
            ->set('roomFindings.1.defect_description', 'Missing SDS binder on chemical shelf')
            ->set('roomFindings.1.severity', 'Major')
            ->call('saveAudit')
            ->assertHasNoErrors();

        $findingRoom = SelfAuditModel::where('room_name', 'Chemical Room')->firstOrFail();
        $this->assertSame('room', $findingRoom->audit_type);
        $this->assertSame('ROOM', $findingRoom->provider);
        $this->assertNull($findingRoom->ac_reg);
        $this->assertSame('Defect Found', $findingRoom->status);
        $this->assertSame(0, $findingRoom->items()->count());
        $this->assertSame(2, $findingRoom->total_published_findings);

        // Room Self Audit findings must NOT be pushed into ICT Findings
        $this->assertDatabaseMissing('ict_findings', [
            'aircraft_registration' => 'Chemical Room',
        ]);
        $this->assertSame(0, IctFinding::where('doc_source', 'Room Self Audit')->count());
        $this->assertNull($findingRoom->defects()->firstOrFail()->ict_finding_id);

        // Room Findings appear in dedicated Room Findings tab, NOT in Aircraft Findings tab
        Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->assertSee('Aircraft Findings')
            ->assertSee('Room Findings')
            ->assertSee('2 Open')
            ->call('setTab', 'defects')
            ->assertDontSee('Fire extinguisher pressure gauge in red zone')
            ->call('setTab', 'room_findings')
            ->assertSee('Fire extinguisher pressure gauge in red zone')
            ->assertSee('Missing SDS binder on chemical shelf');

        // Clearing room defects resolves the room audit without touching ICT Findings
        $defect = $findingRoom->defects()->firstOrFail();
        Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->call('toggleDefectStatus', $defect->id);
        $this->assertSame('Closed', $defect->fresh()->status);

        // PDF report for room audit renders Room Self Audit Report without Checklist Details appendix
        $this->actingAs($user)
            ->get(route('modules.inspection.self-audit.pdf', $findingRoom->id))
            ->assertOk()
            ->assertSee('Room Self Audit Report')
            ->assertSee('Chemical Room')
            ->assertSee('Hangar 4')
            ->assertSee('Fire extinguisher pressure gauge in red zone')
            ->assertDontSee('Appendix A &mdash; Checklist Details');

        // Filter by auditTypeFilter = room vs aircraft
        Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->set('auditTypeFilter', 'room')
            ->assertSee('Chemical Room')
            ->assertSee('Briefing Room')
            ->set('auditTypeFilter', 'aircraft')
            ->assertDontSee('Chemical Room');

        // Room audits must NOT inflate Aircraft fleet coverage or Cluster DE matrix
        $readiness = app(\App\Services\Inspection\SelfAuditPlanService::class)->readinessSummary();
        $this->assertSame(0, $readiness['unique_audited_fleet']);
        $this->assertSame(0, $readiness['divisions']['CBM']['audits']);

        $matrix = app(\App\Services\Inspection\SelfAuditFindingSummaryService::class)->buildSummary(2026, 12, 0, 'all');
        $this->assertSame(0, $matrix['grand_total']);
    }

    public function test_self_audit_ui_has_english_labels_without_parentheses(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $html = $this->actingAs($user)
            ->get(route('modules.inspection.self-audit'))
            ->assertOk()
            ->assertSee('Input')
            ->assertSee('Import Manual')
            ->assertSee('Self Audit Plan')
            ->assertSee('Summary Matrix')
            ->assertDontSee('Kesiapan Self Audit Multi-Divisi')
            ->assertDontSee('Mulai Input Self Audit Sekarang')
            ->assertDontSee('Tambah Plan Registrasi')
            ->getContent();

        $this->assertStringNotContainsString('ICT Findings (Self Audit)', (string) $html);
        $this->assertStringNotContainsString('Self Audit Plan (PI)', (string) $html);
        $this->assertStringNotContainsString('Summary Finding (Cluster DE)', (string) $html);
        $this->assertStringNotContainsString('All Airlines (AOC)', (string) $html);
        $this->assertStringNotContainsString('Passed (Zero Defect)', (string) $html);
        $this->assertStringNotContainsString('>ICT Findings<', (string) $html);
        $this->assertStringContainsString('Self Audit Findings', (string) $html);
    }

    public function test_defect_photo_controller_streams_photo_and_pdf_uses_photo_route(): void
    {
        Storage::fake('public');
        [$user, $audit] = $this->createAuditWithDefect();
        $defect = $audit->defects()->firstOrFail();

        $file = UploadedFile::fake()->image('evidence.jpg', 400, 300);
        $storedPath = $file->store('self-audit-defects', 'public');
        $defect->update(['photo_path' => $storedPath]);

        $photoUrl = route('modules.inspection.self-audit.defect-photo', $defect->id, false);

        $this->actingAs($user)
            ->get($photoUrl)
            ->assertOk()
            ->assertHeader('Cache-Control');

        $unauthorized = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);

        $this->actingAs($unauthorized)
            ->get($photoUrl)
            ->assertForbidden();

        Storage::disk('public')->delete($storedPath);

        $this->actingAs($user)
            ->get($photoUrl)
            ->assertNotFound();

        $defect->update(['photo_path' => $storedPath]);
        $pdfHtml = $this->actingAs($user)
            ->get(route('modules.inspection.self-audit.pdf', $audit->id))
            ->assertOk()
            ->assertSee('Self Audit Findings List')
            ->assertDontSee('ICT Findings')
            ->assertSee($photoUrl)
            ->getContent();

        $this->assertStringContainsString('@media screen and (max-width: 767px)', (string) $pdfHtml);
        $this->assertStringContainsString('class="table-scroll"', (string) $pdfHtml);
    }

    public function test_room_form_photo_upload_persists_and_is_viewable_in_detail_and_findings(): void
    {
        Storage::fake('public');
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $file = UploadedFile::fake()->image('room-evidence.jpg', 600, 400);

        $component = Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->call('startInput', 'room')
            ->set('f_room_name', 'Paint Storage Room')
            ->set('f_room_location', 'Hangar 3')
            ->set('f_station', 'CGK')
            ->set('f_schedule_type', 'CBM')
            ->set('f_inspector_name', 'Inspector Room')
            ->call('setRoomCondition', 'finding')
            ->set('roomFindings', [[
                'area' => 'Safety Equipment',
                'severity' => 'Major',
                'defect_description' => 'Damaged chemical cabinet seal',
                'corrective_action' => 'Replace gasket immediately',
            ]])
            ->set('roomFindingPhotos.0', $file)
            ->call('saveAudit')
            ->assertHasNoErrors();

        $audit = SelfAuditModel::where('room_name', 'Paint Storage Room')->firstOrFail();
        $defect = $audit->defects()->firstOrFail();

        $this->assertNotNull($defect->photo_path);
        Storage::disk('public')->assertExists($defect->photo_path);

        $expectedPhotoUrl = route('modules.inspection.self-audit.defect-photo', $defect->id, false);

        $component->call('openDetail', $audit->id)
            ->assertSee('View Photo')
            ->assertSee($expectedPhotoUrl)
            ->call('setTab', 'room_findings')
            ->assertSee('Room Findings')
            ->assertSee('View Photo')
            ->assertSee($expectedPhotoUrl);
    }

    public function test_room_and_aircraft_open_and_closed_evidence_workflow_and_pdf(): void
    {
        Storage::fake('public');
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $openRoomPhoto = UploadedFile::fake()->image('room-open.jpg', 500, 400);
        $closedRoomPhoto = UploadedFile::fake()->image('room-closed.jpg', 500, 400);

        $component = Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->call('startInput', 'room')
            ->set('f_room_name', 'Chemical Room')
            ->set('f_room_location', 'Hangar 2')
            ->set('f_station', 'CGK')
            ->set('f_schedule_type', 'CBM')
            ->set('f_inspector_name', 'Inspector Room')
            ->call('setRoomCondition', 'finding')
            ->set('roomFindings', [[
                'area' => 'Materials & Chemical Control',
                'severity' => 'Major',
                'defect_description' => 'Spill tray missing under drum',
                'corrective_action' => 'Place secondary containment tray',
            ]])
            ->set('roomFindingPhotos.0', $openRoomPhoto)
            ->call('saveAudit')
            ->assertHasNoErrors();

        $roomAudit = SelfAuditModel::where('room_name', 'Chemical Room')->firstOrFail();
        $roomDefect = $roomAudit->defects()->firstOrFail();
        $this->assertNotNull($roomDefect->photo_path);
        $this->assertNull($roomDefect->closed_photo_path);

        // Close room finding with Closed Evidence photo and closing remarks
        $component
            ->call('openEvidenceModal', $roomDefect->id, true)
            ->assertSet('showEvidenceModal', true)
            ->set('closedEvidencePhoto', $closedRoomPhoto)
            ->set('evidenceClosingRemarks', 'Containment tray installed and area cleaned.')
            ->call('saveDefectEvidence')
            ->assertSet('showEvidenceModal', false)
            ->assertHasNoErrors();

        $roomDefect->refresh();
        $roomAudit->refresh();
        $this->assertSame('Closed', $roomDefect->status);
        $this->assertSame('Resolved', $roomAudit->status);
        $this->assertNotNull($roomDefect->closed_photo_path);
        $this->assertSame('Containment tray installed and area cleaned.', $roomDefect->closing_remarks);
        Storage::disk('public')->assertExists($roomDefect->photo_path);
        Storage::disk('public')->assertExists($roomDefect->closed_photo_path);

        $openUrl = route('modules.inspection.self-audit.defect-photo', $roomDefect->id, false);
        $closedUrl = route('modules.inspection.self-audit.defect-photo', ['defect' => $roomDefect->id, 'type' => 'closed'], false);

        $this->actingAs($user)->get($openUrl)->assertOk();
        $this->actingAs($user)->get($closedUrl)->assertOk();

        $unauthorized = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $this->actingAs($unauthorized)->get($closedUrl)->assertForbidden();

        $component->call('setTab', 'room_findings')
            ->assertSee($openUrl)
            ->assertSee($closedUrl)
            ->call('openDetail', $roomAudit->id)
            ->assertSee($openUrl)
            ->assertSee($closedUrl)
            ->assertSee('Containment tray installed and area cleaned.');

        $this->actingAs($user)
            ->get(route('modules.inspection.self-audit.pdf', $roomAudit->id))
            ->assertOk()
            ->assertSee('OPEN EVIDENCE')
            ->assertSee('CLOSED EVIDENCE')
            ->assertSee($openUrl)
            ->assertSee($closedUrl);
    }
}
