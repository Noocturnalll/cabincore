<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\SelfAudit;
use App\Models\Division;
use App\Models\IctFinding;
use App\Models\User;
use App\Services\Ict\IctFindingFileImporter;
use App\Services\Inspection\SelfAuditFindingSummaryService;
use App\Services\Inspection\SelfAuditService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SelfAuditSummaryMatrixTest extends TestCase
{
    use RefreshDatabase;

    private const PI_HEADERS = [
        'NO_REC', 'NOMOR', 'PERIODE', 'PERFORM_DATE', 'SCHEDULE_TYPE', 'PROVIDER', 'AC', 'STATION', 'INSPECTOR_NAME', 'INSPECTOR_ID',
        'SCOPE', 'REFERENCE', 'FINDING_DESCRIPTION', 'TYPE_OF_FINDING', 'FINDING_CLASS', 'DUE_DATE', 'STATUS', 'CLOSED_DATE',
        'QC_VERF_DATE', 'EXTEND', 'DEFER', 'NO_DOC', 'STATUS DOC', 'CLOSED DATE', 'STA',
    ];

    private function createManagerUser(): User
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

    /**
     * @param  array<string, array<string, mixed>>  $unDefects
     */
    private function createSelfAuditWithDefects(User $user, array $overrides, array $unDefects): \App\Models\SelfAudit
    {
        $evaluated = [];
        foreach (SelfAuditService::getMasterChecklist() as $item) {
            $key = $item['category_code'].'_'.$item['item_no'];
            $evaluated[] = array_merge($item, [
                'implementation' => array_key_exists($key, $unDefects) ? 'UN' : 'SAT',
            ]);
        }

        return app(SelfAuditService::class)->storeAudit(array_merge([
            'no_rec' => (string) random_int(10000, 99999),
            'schedule_type' => 'CBM',
            'objectivity' => 'BEAUTIFICATION_INSP',
            'plan_date' => '2026-11-10',
            'provider' => 'JT',
            'ac_reg' => 'PK-LFO',
            'station' => 'CGK',
            'inspector_name' => $user->name,
            'created_by' => $user->id,
        ], $overrides), $evaluated, $unDefects);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rowsOverrides
     */
    private function importPiRows(array $rowsOverrides): array
    {
        $rows = [self::PI_HEADERS];
        foreach ($rowsOverrides as $idx => $override) {
            $row = array_merge(array_fill_keys(self::PI_HEADERS, null), [
                'NO_REC' => 50000 + $idx,
                'NOMOR' => 60000 + $idx,
                'PERIODE' => 'IU-CBM-CGK-2611'.str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                'PERFORM_DATE' => '2026-11-10',
                'SCHEDULE_TYPE' => 'CBM',
                'PROVIDER' => 'IU',
                'AC' => 'PK-SAU',
                'STATION' => 'CGK',
                'INSPECTOR_NAME' => 'INSPECTOR PI',
                'INSPECTOR_ID' => 240000 + $idx,
                'SCOPE' => 'D. CABIN AREA',
                'FINDING_DESCRIPTION' => 'Generic finding',
                'DUE_DATE' => '2026-12-10',
                'STATUS' => 'OPEN',
            ], $override);

            $rows[] = array_values($row);
        }

        $book = new Spreadsheet;
        $book->removeSheetByIndex(0);
        $book->createSheet()->setTitle('Sheet1')->fromArray($rows, null, 'A1', true);

        $path = tempnam(sys_get_temp_dir(), 'pi_matrix').'.xlsx';
        (new Xlsx($book))->save($path);

        return app(IctFindingFileImporter::class)->import($path, 'PI');
    }

    public function test_classifier_maps_representative_descriptions_to_cluster_de_part_categories(): void
    {
        $classifier = app(SelfAuditFindingSummaryService::class);

        $this->assertSame('PPO & MARKING', $classifier->classifyDescriptionPart('Livery paint peel off at LH wing', 'A. GENERAL EXTERIOR'));
        $this->assertSame('DIRTY', $classifier->classifyDescriptionPart('Panel cabin kotor dan ada stain bekas kopi', 'E. PASSENGER CABIN'));
        $this->assertSame('PASSANGER SEAT AREA', $classifier->classifyDescriptionPart('Pax seat 12A armrest broken', 'E. PASSENGER CABIN'));
        $this->assertSame('PLACARD EXTERIOR', $classifier->classifyDescriptionPart('Placard cut here missing on fuselage', 'A. GENERAL EXTERIOR'));
        $this->assertSame('PLACARD INTERIOR -VALIDITY STAMP', $classifier->classifyDescriptionPart('Validity stamp placard faded inside cabin', 'E. PASSENGER CABIN'));
        $this->assertSame('CARPET-FLOOR', $classifier->classifyDescriptionPart('Carpet torn at forward aisle', 'E. PASSENGER CABIN'));
        $this->assertSame('LAVATORY', $classifier->classifyDescriptionPart('Lavatory faucet leaking at FWD LAV', 'D. LAVATORY AREA'));
        $this->assertSame('DEMO KIT', $classifier->classifyDescriptionPart('Demo kit life vest missing at FWD', 'E. PASSENGER CABIN'));
        $this->assertSame('TRAY TABLE', $classifier->classifyDescriptionPart('Tray table latch broken on 14C', 'E. PASSENGER CABIN'));
        $this->assertSame('OHSC/HEADRACK AREA', $classifier->classifyDescriptionPart('OHSC bin latch loose at row 10', 'E. PASSENGER CABIN'));
        $this->assertSame('CURTAIN', $classifier->classifyDescriptionPart('Generic scratch found', 'E. PASSENGER CABIN', 'CURTAIN'));
    }

    public function test_summary_matrix_aggregates_self_audit_and_pi_across_all_aocs_without_double_counting(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->createManagerUser();

        // 1. Self Audit submissions (each UN creates SelfAuditDefect + linked IctFinding category='SELF_AUDIT')
        $auditJt = $this->createSelfAuditWithDefects($user, [
            'no_rec' => '31001',
            'plan_date' => '2026-11-09', // Week 2
            'provider' => 'JT',
            'ac_reg' => 'PK-LFO',
            'station' => 'CGK',
        ], [
            'E_1' => [
                ['defect_description' => 'Carpet torn at fwd aisle'],
                ['defect_description' => 'Generic defect without keyword', 'part_category' => 'CURTAIN'],
            ],
        ]);

        $this->createSelfAuditWithDefects($user, [
            'no_rec' => '31002',
            'plan_date' => '2026-11-11', // Week 2
            'provider' => 'ID',
            'ac_reg' => 'PK-LUY',
            'station' => 'SUB',
        ], [
            'A_1' => [
                'defect_description' => 'Livery paint peel off near nose radome',
            ],
        ]);

        $this->createSelfAuditWithDefects($user, [
            'no_rec' => '31003',
            'plan_date' => '2026-11-13', // Week 2
            'provider' => 'IW',
            'ac_reg' => 'PK-WGU',
            'station' => 'CGK',
        ], [
            'D_3' => [
                'defect_description' => 'Lavatory faucet leaking at aft',
            ],
        ]);

        // Assert Self Audit explicit & auto-classified part_category was persisted on both models
        $curtainDefect = $auditJt->defects()->where('defect_description', 'Generic defect without keyword')->firstOrFail();
        $this->assertSame('CURTAIN', $curtainDefect->part_category);
        $this->assertSame('CURTAIN', IctFinding::findOrFail($curtainDefect->ict_finding_id)->part_category);

        // 2. Import ICT PI Excel rows (3 in Week 2 for IU, OD, SL + 1 in Week 1 for IU)
        $this->importPiRows([
            [
                'PERIODE' => 'IU-CBM-CGK-261101',
                'PERFORM_DATE' => '2026-11-10', // Week 2
                'PROVIDER' => 'IU',
                'AC' => 'PK-SAU',
                'STATION' => 'CGK',
                'FINDING_DESCRIPTION' => 'Pax seat 15A armrest broken',
            ],
            [
                'PERIODE' => 'OD-CBM-CGK-261102',
                'PERFORM_DATE' => '2026-11-12', // Week 2
                'PROVIDER' => 'OD',
                'AC' => '9M-LCG',
                'STATION' => 'KUL',
                'FINDING_DESCRIPTION' => 'Tray table latch broken seat 8F',
            ],
            [
                'PERIODE' => 'SL-CBM-DMK-261103',
                'PERFORM_DATE' => '2026-11-14', // Week 2
                'PROVIDER' => 'SL',
                'AC' => 'HS-LTH',
                'STATION' => 'DMK',
                'FINDING_DESCRIPTION' => 'Carpet frayed at aft galley',
            ],
            [
                'PERIODE' => 'IU-CBM-CGK-261104',
                'PERFORM_DATE' => '2026-11-03', // Week 1 (must be excluded in Week 2 filter)
                'PROVIDER' => 'IU',
                'AC' => 'PK-SAV',
                'STATION' => 'CGK',
                'FINDING_DESCRIPTION' => 'OHSC bin latch loose at row 5',
            ],
        ]);

        $summaryService = app(SelfAuditFindingSummaryService::class);

        // Check Week 2 unified summary (4 Self Audit defects + 3 PI findings = 7 total, zero double-counting)
        $week2All = $summaryService->buildSummary(2026, 11, 2, 'all');
        $this->assertSame('NOVEMBER 2026 — WEEK 2', $week2All['period_label']);
        $this->assertSame(7, $week2All['grand_total']);
        $this->assertSame(4, $week2All['source_counts']['self_audit']);
        $this->assertSame(3, $week2All['source_counts']['pi']);
        $this->assertSame([
            'JT' => 2,
            'ID' => 1,
            'IU' => 1,
            'IW' => 1,
            'OD' => 1,
            'SL' => 1,
        ], $week2All['col_totals']);

        $carpetRow = collect($week2All['rows'])->firstWhere('part', 'CARPET-FLOOR');
        $this->assertNotNull($carpetRow);
        $this->assertSame(1, $carpetRow['counts']['JT']);
        $this->assertSame(1, $carpetRow['counts']['SL']);
        $this->assertSame(2, $carpetRow['total']);

        // Week 0 (full month) adds the 2026-11-03 IU OHSC finding -> grand total 8
        $fullMonth = $summaryService->buildSummary(2026, 11, 0, 'all');
        $this->assertSame(8, $fullMonth['grand_total']);
        $this->assertSame(2, $fullMonth['col_totals']['IU']);

        // Source filtering
        $onlySelfAudit = $summaryService->buildSummary(2026, 11, 2, 'self_audit');
        $this->assertSame(4, $onlySelfAudit['grand_total']);
        $this->assertSame(0, $onlySelfAudit['source_counts']['pi']);

        $onlyPi = $summaryService->buildSummary(2026, 11, 2, 'pi');
        $this->assertSame(3, $onlyPi['grand_total']);
        $this->assertSame(0, $onlyPi['source_counts']['self_audit']);

        // Station filtering
        $cgkOnly = $summaryService->buildSummary(2026, 11, 2, 'all', 'CGK');
        $this->assertSame(4, $cgkOnly['grand_total']);

        // Standard order matches PART_CATEGORIES sequence
        $standardSorted = $summaryService->buildSummary(2026, 11, 2, 'all', '', 'standard');
        $this->assertSame(
            SelfAuditFindingSummaryService::PART_CATEGORIES,
            array_column($standardSorted['rows'], 'part')
        );
    }

    public function test_livewire_summary_tab_renders_cluster_de_matrix_and_supports_cell_drill_down(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->createManagerUser();

        $this->createSelfAuditWithDefects($user, [
            'no_rec' => '32001',
            'plan_date' => '2026-11-10',
            'provider' => 'JT',
            'ac_reg' => 'PK-LFO',
            'station' => 'CGK',
        ], [
            'E_1' => ['defect_description' => 'Carpet torn at fwd aisle'],
        ]);

        $this->importPiRows([
            [
                'PERIODE' => 'IU-CBM-CGK-261199',
                'PERFORM_DATE' => '2026-11-12',
                'PROVIDER' => 'IU',
                'AC' => 'PK-SAU',
                'STATION' => 'CGK',
                'FINDING_DESCRIPTION' => 'Lavatory faucet leaking at aft cabin',
            ],
        ]);

        Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->call('setTab', 'summary')
            ->set('summaryYear', 2026)
            ->set('summaryMonth', 11)
            ->set('summaryWeek', 2)
            ->assertSee('CLUSTER DE')
            ->assertSee('SUMMARY FINDING SELF AUDIT CABIN MAINTENANCE')
            ->assertSee('NOVEMBER 2026 — WEEK 2')
            ->assertSee('CARPET-FLOOR')
            ->assertSee('Form Self Audit: 1')
            ->assertSee('Import ICT PI: 1')
            ->call('selectMatrixCell', 'CARPET-FLOOR', 'JT')
            ->assertSet('drillPart', 'CARPET-FLOOR')
            ->assertSet('drillAoc', 'JT')
            ->assertSee('Rincian Temuan: CARPET-FLOOR')
            ->assertSee('Carpet torn at fwd aisle')
            ->assertDontSee('Lavatory faucet leaking at aft cabin')
            ->call('clearMatrixDrill')
            ->assertSet('drillPart', '')
            ->call('setTab', 'form')
            ->call('setImplementation', 0, 'UN')
            ->assertSee('Kategori Part (Cluster DE)')
            ->assertSee('Otomatis dari Deskripsi');
    }
}
