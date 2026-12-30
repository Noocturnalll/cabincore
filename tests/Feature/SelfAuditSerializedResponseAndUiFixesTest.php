<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\AcSurveillance;
use App\Livewire\Modules\Workforce\Dashboard as WorkforceDashboard;
use App\Models\AcscInspection;
use App\Models\Division;
use App\Models\IctFinding;
use App\Models\SelfAudit;
use App\Models\SelfAuditDefect;
use App\Models\User;
use App\Services\Acsc\AcscRotationStatusService;
use App\Services\Inspection\SelfAuditManualImporter;
use App\Support\SelfAuditChecklistResponseParser;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SelfAuditSerializedResponseAndUiFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
    }

    private function adminUser(): User
    {
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_parser_extracts_single_and_multiple_unsat_defects_and_ignores_all_sat(): void
    {
        $singleUnsat = '<1-1>SAT|GOOD CONDITION||</1-1><1-2>SAT|GOOD CONDITION||</1-2><1-3>SAT|GOOD CONDITION||</1-3>'
            .'<2-1>SAT|GOOD CONDITION||</2-1><2-2>SAT|GOOD CONDITION||</2-2><2-3>SAT|GOOD CONDITION||</2-3><2-4>SAT|GOOD CONDITION||</2-4>'
            .'<3-1>SAT|GOOD CONDITION||</3-1><3-2>SAT|GOOD CONDITION||</3-2><3-3>SAT|GOOD CONDITION||</3-3><3-4>SAT|GOOD CONDITION||</3-4>'
            .'<4-1>SAT|GOOD CONDITION||</4-1><4-2>SAT|GOOD CONDITION||</4-2><4-3>SAT|GOOD CONDITION||</4-3><4-4>SAT|GOOD CONDITION||</4-4>'
            .'<4-5>SAT|GOOD CONDITION||</4-5><4-6>SAT|GOOD CONDITION||</4-6><4-7>SAT|GOOD CONDITION||</4-7><4-8>SAT|GOOD CONDITION||</4-8>'
            .'<5-1>SAT|GOOD CONDITION||</5-1>'
            .'<5-2>UNSAT|WASH BASHIN AT LAVATORY E FOUND CLOGGED|(3113075)|</5-2>'
            .'<5-3>SAT|GOOD CONDITION||</5-3><5-4>SAT|GOOD CONDITION||</5-4>';

        $this->assertTrue(SelfAuditChecklistResponseParser::isSerialized($singleUnsat));

        $parsedSingle = SelfAuditChecklistResponseParser::parse($singleUnsat);
        $this->assertCount(1, $parsedSingle['defects']);
        $this->assertSame('D', $parsedSingle['defects'][0]['category_code']);
        $this->assertSame(2, $parsedSingle['defects'][0]['item_no']);
        $this->assertSame('D_2', $parsedSingle['defects'][0]['item_key']);
        $this->assertSame('E_8', array_search('SAT', array_intersect_key($parsedSingle['items'], ['E_8' => true]), true));
        $this->assertSame('WASH BASHIN AT LAVATORY E FOUND CLOGGED', $parsedSingle['defects'][0]['description']);
        $this->assertSame('3113075', $parsedSingle['defects'][0]['ref']);
        $this->assertSame('WASH BASHIN AT LAVATORY E FOUND CLOGGED', SelfAuditChecklistResponseParser::extractReadableDescription($singleUnsat));
        $this->assertSame(['3113075'], SelfAuditChecklistResponseParser::extractRefs($singleUnsat));

        $multiUnsat = '<1-1>UNSAT|Fuselage beside entry door fwd found PPO|(3113034)|<+>UNSAT|Wings upper LH Found PPO|(3113066)|</1-1>'
            .'<1-2>SAT|Good condition||</1-2><4-8>SAT|Good condition||</4-8>';

        $parsedMulti = SelfAuditChecklistResponseParser::parse($multiUnsat);
        $this->assertCount(2, $parsedMulti['defects']);
        $this->assertSame('UN', $parsedMulti['items']['A_1']);
        $this->assertSame('Fuselage beside entry door fwd found PPO', $parsedMulti['defects'][0]['description']);
        $this->assertSame('3113034', $parsedMulti['defects'][0]['ref']);
        $this->assertSame('Wings upper LH Found PPO', $parsedMulti['defects'][1]['description']);
        $this->assertSame('3113066', $parsedMulti['defects'][1]['ref']);
        $this->assertSame(
            'Fuselage beside entry door fwd found PPO; Wings upper LH Found PPO',
            SelfAuditChecklistResponseParser::extractReadableDescription($multiUnsat)
        );

        $allSat = '<1-1>SAT|GOOD CONDITION||</1-1><1-2>SAT|GOOD CONDITION||</1-2>';
        $this->assertSame([], SelfAuditChecklistResponseParser::parse($allSat)['defects']);
        $this->assertSame('', SelfAuditChecklistResponseParser::extractReadableDescription($allSat));
    }

    public function test_manual_importer_splits_serialized_response_and_skips_all_sat_blobs(): void
    {
        $this->actingAs($this->adminUser());

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            SelfAuditManualImporter::STANDARD_HEADERS,
            [
                '1', 'SA-XML-01', 'CBM', 'SELF_AUDIT', '', '2026-12-14', 'IU-CBM-UPG-261214',
                'IU', 'PK-SJG', 'UPG', 'A. GENERAL EXTERIOR AREA', 'Auditor', '1001', '',
                'UPG', '', 'LG-CL-CBM-01', 'All items',
                '<1-1>UNSAT|Fuselage beside entry door fwd found PPO|(3113034)|<+>UNSAT|Wings upper LH Found PPO|(3113066)|</1-1><4-8>SAT|GOOD CONDITION||</4-8>',
                'Open', '', '', 'UPG*2026-12-14', '2026-12-14 08:00:00', 'auditor', '2026-12-14 08:00:00', 'auditor',
            ],
            [
                '2', 'SA-XML-02', 'CBM', 'SELF_AUDIT', '', '2026-12-14', 'IU-CBM-UPG-261215',
                'IU', 'PK-SJH', 'UPG', 'A. GENERAL EXTERIOR AREA', 'Auditor', '1001', '',
                'UPG', '', 'LG-CL-CBM-01', 'All items',
                '<1-1>SAT|GOOD CONDITION||</1-1><1-2>SAT|GOOD CONDITION||</1-2>',
                'Open', '', '', 'UPG*2026-12-15', '2026-12-14 08:00:00', 'auditor', '2026-12-14 08:00:00', 'auditor',
            ],
        ]);

        $tmpPath = tempnam(sys_get_temp_dir(), 'sa_xml_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);
        $spreadsheet->disconnectWorksheets();

        try {
            $result = app(SelfAuditManualImporter::class)->import($tmpPath, 'CBM');
        } finally {
            @unlink($tmpPath);
        }

        $this->assertSame(2, $result['audits_created']);
        $this->assertSame(2, $result['findings_created']);

        $multiFindings = IctFinding::where('aircraft_registration', 'PK-SJG')->orderBy('id')->get();
        $this->assertCount(2, $multiFindings);
        $this->assertSame('Fuselage beside entry door fwd found PPO', $multiFindings[0]->defect_description);
        $this->assertSame('Ref: 3113034', $multiFindings[0]->remarks);
        $this->assertSame('Wings upper LH Found PPO', $multiFindings[1]->defect_description);
        $this->assertSame('Ref: 3113066', $multiFindings[1]->remarks);
        $this->assertStringNotContainsString('<1-1>', (string) $multiFindings[0]->defect_description);

        $this->assertSame(0, IctFinding::where('aircraft_registration', 'PK-SJH')->count());
        $this->assertSame('Passed', SelfAudit::where('ac_reg', 'PK-SJH')->firstOrFail()->status);
    }

    public function test_models_sanitize_legacy_serialized_rows_and_cleanup_command_repairs_database(): void
    {
        $rawUnsat = '<1-1>SAT|GOOD CONDITION||</1-1><5-2>UNSAT|WASH BASHIN AT LAVATORY E FOUND CLOGGED|(3113075)|</5-2>';
        $rawAllSat = '<1-1>SAT|GOOD CONDITION||</1-1><1-2>SAT|GOOD CONDITION||</1-2>';

        $auditUnsat = SelfAudit::create([
            'no_rec' => 'LEGACY-1',
            'audit_type' => SelfAudit::TYPE_AIRCRAFT,
            'schedule_type' => 'CBM',
            'plan_date' => '2026-12-14',
            'periode' => 'IU-CBM-UPG-261214',
            'provider' => 'IU',
            'ac_reg' => 'PK-SJG',
            'station' => 'UPG',
            'inspector_name' => 'Legacy',
            'total_published_findings' => 1,
            'status' => 'Defect Found',
        ]);

        $ictUnsatId = DB::table('ict_findings')->insertGetId([
            'category' => 'SELF_AUDIT',
            'date' => '2026-12-14',
            'no_finding' => 'UPG*2026-12-14',
            'operator' => 'IU',
            'aircraft_registration' => 'PK-SJG',
            'defect_description' => $rawUnsat,
            'status' => 'Open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('self_audit_defects')->insert([
            'self_audit_id' => $auditUnsat->id,
            'ict_finding_id' => $ictUnsatId,
            'no_finding' => 'UPG*2026-12-14',
            'category_code' => 'D',
            'item_no' => 2,
            'defect_description' => $rawUnsat,
            'status' => 'Open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $auditSat = SelfAudit::create([
            'no_rec' => 'LEGACY-2',
            'audit_type' => SelfAudit::TYPE_AIRCRAFT,
            'schedule_type' => 'CBM',
            'plan_date' => '2026-12-14',
            'periode' => 'IU-CBM-UPG-261215',
            'provider' => 'IU',
            'ac_reg' => 'PK-SJJ',
            'station' => 'UPG',
            'inspector_name' => 'Legacy',
            'total_published_findings' => 1,
            'status' => 'Defect Found',
        ]);

        $ictSatId = DB::table('ict_findings')->insertGetId([
            'category' => 'SELF_AUDIT',
            'date' => '2026-12-14',
            'no_finding' => 'UPG*2026-12-15',
            'operator' => 'IU',
            'aircraft_registration' => 'PK-SJJ',
            'defect_description' => $rawAllSat,
            'status' => 'Open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('self_audit_defects')->insert([
            'self_audit_id' => $auditSat->id,
            'ict_finding_id' => $ictSatId,
            'no_finding' => 'UPG*2026-12-15',
            'category_code' => 'A',
            'item_no' => 1,
            'defect_description' => $rawAllSat,
            'status' => 'Open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Accessor immediately hides raw tags even before cleanup command runs
        $this->assertSame('WASH BASHIN AT LAVATORY E FOUND CLOGGED', IctFinding::findOrFail($ictUnsatId)->defect_description);
        $this->assertSame('WASH BASHIN AT LAVATORY E FOUND CLOGGED', SelfAuditDefect::where('self_audit_id', $auditUnsat->id)->firstOrFail()->defect_description);

        $this->artisan('self-audit:clean-serialized-defects')->assertExitCode(0);

        $rawDbIct = DB::table('ict_findings')->where('id', $ictUnsatId)->first();
        $this->assertSame('WASH BASHIN AT LAVATORY E FOUND CLOGGED', $rawDbIct->defect_description);
        $this->assertSame('Ref: 3113075', $rawDbIct->remarks);

        $this->assertNull(DB::table('ict_findings')->where('id', $ictSatId)->first());
        $this->assertSame(0, DB::table('self_audit_defects')->where('self_audit_id', $auditSat->id)->count());
        $this->assertSame('Passed', $auditSat->fresh()->status);
        $this->assertSame(0, $auditSat->fresh()->total_published_findings);
    }

    public function test_rotation_badges_acsc_grades_and_workforce_styles_use_calibrated_semantic_colors(): void
    {
        foreach (['OPERATE', 'AOG', 'MAINTENANCE'] as $status) {
            $meta = AcscRotationStatusService::badgeMeta($status);
            $this->assertNotSame('#E3FF3B', $meta['bg']);
            $this->assertNotSame('#252943', $meta['bg']);
            $this->assertStringStartsWith('rgba(', $meta['bg']);
        }

        $admin = $this->adminUser();
        AcscInspection::create([
            'ac_reg' => 'PK-BDF',
            'aoc' => 'BATIK AIR',
            'date' => '2026-12-10',
            'quarter' => 4,
            'year' => 2026,
            'score_total' => 96,
            'grade' => 'A',
            'surveyor' => 'Surveyor',
            'sta_sector' => 'CGK',
        ]);
        AcscInspection::create([
            'ac_reg' => 'PK-LUF',
            'aoc' => 'BATIK AIR',
            'date' => '2026-12-11',
            'quarter' => 4,
            'year' => 2026,
            'score_total' => 84,
            'grade' => 'B',
            'surveyor' => 'Surveyor',
            'sta_sector' => 'CGK',
        ]);

        IctFinding::create([
            'category' => 'SELF_AUDIT',
            'date' => '2026-12-14',
            'no_finding' => 'UPG*2026-12-14',
            'operator' => 'IU',
            'aircraft_registration' => 'PK-SJG',
            'defect_description' => '<1-1>SAT|GOOD CONDITION||</1-1><5-2>UNSAT|WASH BASHIN AT LAVATORY E FOUND CLOGGED|(3113075)|</5-2>',
            'status' => 'Open',
        ]);

        Livewire::actingAs($admin)
            ->test(AcSurveillance::class)
            ->set('year', 2026)
            ->set('leaderboardAoc', 'BATIK AIR')
            ->assertOk()
            ->assertSee('cbm-grade-A', false)
            ->assertSee('cbm-grade-B', false)
            ->set('activeTab', 'ict')
            ->assertSee('WASH BASHIN AT LAVATORY E FOUND CLOGGED')
            ->assertDontSee('<1-1>SAT|', false);

        Division::firstOrCreate(['name' => 'CBM']);
        Livewire::actingAs($admin)
            ->test(WorkforceDashboard::class)
            ->assertOk()
            ->assertSee('.mod-table tbody td.wf-col-danger', false)
            ->assertSee('wf-cal-swatch is-full', false)
            ->assertSee('Klik tanggal untuk melihat detail daftar ketidakhadiran.')
            ->assertDontSee('arahkan kursor')
            ->assertDontSee('.wf-cal-cell-btn.is-active-full { background:var(--cbm-status-success-bg)', false)
            ->assertDontSee('.wf-cal-cell-btn.is-has-absent { background:var(--cbm-status-danger-bg)', false)
            ->assertDontSee('background:#E3FF3B;border:1px solid #252943;', false);

        $adaptiveHtml = \Illuminate\Support\Facades\Blade::render('<x-adaptive-popup title="Detail"><x-slot:trigger><button type="button">Buka</button></x-slot:trigger>Isi</x-adaptive-popup>');
        $this->assertStringContainsString('@click="onTap($event)"', $adaptiveHtml);
        $this->assertStringNotContainsString('@mouseenter', $adaptiveHtml);
        $this->assertStringNotContainsString('@mouseleave', $adaptiveHtml);

        $textPopupHtml = \Illuminate\Support\Facades\Blade::render('<x-text-popup text="Contoh teks panjang" title="Detail" />');
        $this->assertStringContainsString('@click="onTap($event)"', $textPopupHtml);
        $this->assertStringNotContainsString('@mouseenter', $textPopupHtml);
        $this->assertStringNotContainsString('@mouseleave', $textPopupHtml);
    }

    public function test_self_audit_history_renders_sat_un_without_leaked_blade_directives(): void
    {
        $admin = $this->adminUser();

        SelfAudit::create([
            'no_rec' => 'SA-BLADE-1',
            'audit_type' => SelfAudit::TYPE_AIRCRAFT,
            'schedule_type' => 'CBM',
            'plan_date' => '2026-12-14',
            'ac_reg' => 'PK-SJG',
            'station' => 'UPG',
            'inspector_name' => 'Tester One',
            'total_sat' => 22,
            'total_un' => 1,
            'score' => 95.65,
            'status' => 'Defect Found',
        ]);

        SelfAudit::create([
            'no_rec' => 'SA-BLADE-2',
            'audit_type' => SelfAudit::TYPE_AIRCRAFT,
            'schedule_type' => 'CBM',
            'plan_date' => '2026-12-14',
            'ac_reg' => 'PK-SJH',
            'station' => 'CGK',
            'inspector_name' => 'Tester Two',
            'total_sat' => 23,
            'total_un' => 0,
            'score' => 100.00,
            'status' => 'Passed',
        ]);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Modules\Inspection\SelfAudit::class)
            ->assertOk()
            ->assertSee('22 SAT')
            ->assertSee('1 UN')
            ->assertSee('23 SAT')
            ->assertDontSee('SAT@if', false)
            ->assertDontSee('UN@endif', false)
            ->assertDontSee('@if($a->total_un', false)
            ->assertDontSee('@endif', false);
    }
}
