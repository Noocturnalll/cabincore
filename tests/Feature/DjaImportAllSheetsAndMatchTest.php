<?php

namespace Tests\Feature;

use App\Exports\DailyReportExport;
use App\Helpers\RoleHelper;
use App\Imports\Sheets\DailyReportSheetImport;
use App\Livewire\Modules\DailyJobAssigment\Index as DjaIndex;
use App\Models\CapacityStation;
use App\Models\DailyJobAssignment;
use App\Models\DjaDescriptionFilter;
use App\Models\DjaSyncReview;
use App\Models\DmiLog;
use App\Models\FumigationWo;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Dja\DjaDailyReportMatcher;
use App\Services\Dja\DjaPersister;
use App\Services\Dja\DjaWorkbookImporter;
use App\Services\Export\DashboardPeriodReportBuilder;
use App\Services\Export\MonthlyReportDataBuilder;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DjaImportAllSheetsAndMatchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);

        $this->admin = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $this->admin->assignRole(RoleHelper::SUPER_ADMIN);
    }

    public function test_import_all_sheets_skips_summary_sheets_and_matches_existing_daily_report_to_planned(): void
    {
        $matchedWo = WoLog::create([
            'dja_id' => null,
            'wo_number' => 'WO-MATCH-101',
            'aircraft_registration' => 'PK-BKF',
            'act_station' => 'CGK',
            'description' => 'GENERAL CHECK ITEM AMBIGUOUS DESCRIPTION',
            'status' => 'Closed',
            'date' => '2026-10-14',
            'close_date' => '2026-10-14',
            'man_power' => 2,
            'man_hour' => 2.5,
            'is_submitted' => true,
        ]);

        $unplannedWo = WoLog::create([
            'dja_id' => null,
            'wo_number' => 'WO-UNPLANNED-99',
            'aircraft_registration' => 'PK-LGP',
            'act_station' => 'SUB',
            'description' => 'REPLACED SEAT BELT 12A',
            'status' => 'Closed',
            'date' => '2026-10-14',
            'close_date' => '2026-10-14',
            'man_power' => 1,
            'man_hour' => 1.0,
            'is_submitted' => true,
        ]);

        $matchedDmi = DmiLog::create([
            'dja_id' => null,
            'dmi_number' => 'DMI-MATCH-202',
            'aircraft_registration' => 'PK-SJV',
            'act_station' => 'CGK',
            'description' => 'CABIN READING LIGHT 04F',
            'status' => 'Closed',
            'date' => '2026-10-14',
            'close_date' => '2026-10-14',
            'man_power' => 1,
            'man_hour' => 1.5,
            'is_submitted' => true,
        ]);

        $matchedNsrdi = NsrdiLog::create([
            'dja_id' => null,
            'nsrdi_number' => 'NSRDI-MATCH-303',
            'aircraft_registration' => 'PK-WFT',
            'plan_station' => 'CGK',
            'description' => 'CABIN CARPET REPAIR ENTRY',
            'status' => 'Closed',
            'plan_date' => '2026-10-14',
            'close_date' => '2026-10-14',
            'man_power' => 2,
            'man_hour' => 3.0,
            'is_submitted' => true,
            'import_source' => 'unplanned',
        ]);

        // Plan-only WO without Daily Report match needs Quick Filter whitelist to enter DJA directly
        DjaDescriptionFilter::register('wo', 'REPLACE SEAT COVER 11A');

        $book = new Spreadsheet;

        // Sheet 1: List AC (RON)
        $listAc = $book->getActiveSheet();
        $listAc->setTitle('List AC');
        $listAc->fromArray([
            ['CGK', 'SUB'],
            ['PK-BKF', 'PK-LGP'],
            ['PK-SJV', ''],
        ], null, 'A1');

        // Sheet 2: DJA (WO)
        $djaSheet = $book->createSheet();
        $djaSheet->setTitle('DJA');
        $djaSheet->fromArray([
            ['REFRESH DATE', 'WG', 'AC REG', 'WO', 'WO CAT', 'WO DESCRIPTION', 'ATA', 'PLAN STA', 'PLAN DATE', 'STATUS'],
            ['2026-10-14', 'WG 10', 'PK-BKF', 'WO-MATCH-101', 'CBM', 'GENERAL CHECK ITEM AMBIGUOUS DESCRIPTION', '2520', 'CGK', '2026-10-14', 'OPEN'],
            ['2026-10-14', 'WG 10', 'PK-BKF', 'WO-PLAN-ONLY-102', 'CBM', 'REPLACE SEAT COVER 11A', '2520', 'CGK', '2026-10-14', 'OPEN'],
        ], null, 'A1');

        // Sheet 3: DJA DMI
        $dmiSheet = $book->createSheet();
        $dmiSheet->setTitle('DJA DMI');
        $dmiSheet->fromArray([
            ['INPUT DATE', 'WG', 'AC REG', 'DMI NO', 'DMI CAT', 'DMI DESCRIPTION', 'ATA', 'PLAN STA', 'PLAN DATE', 'STATUS'],
            ['2026-10-14', 'WG 10', 'PK-SJV', 'DMI-MATCH-202', 'B', 'CABIN READING LIGHT 04F', '2520', 'CGK', '2026-10-14', 'OPEN'],
        ], null, 'A1');

        // Sheet 4: DJA NSRD
        $nsrdSheet = $book->createSheet();
        $nsrdSheet->setTitle('DJA NSRD');
        $nsrdSheet->fromArray([
            ['REFRESH DATE', 'WG', 'AC REG', 'NSRDI', 'FINDING DESCRIPTION', 'CATEGORY', 'PLAN STA', 'PLAN DATE', 'STATUS'],
            ['2026-10-14', 'WG 10', 'PK-WFT', 'NSRDI-MATCH-303', 'CABIN CARPET REPAIR ENTRY', 'CABIN', 'CGK', '2026-10-14', 'OPEN'],
        ], null, 'A1');

        // Non-planned sheets that must be skipped
        foreach (['Bank WO Open', 'Dashboard DJA', 'Unplanned WO'] as $skipName) {
            $s = $book->createSheet();
            $s->setTitle($skipName);
            $s->fromArray([
                ['REFRESH DATE', 'WG', 'AC REG', 'WO', 'WO CAT', 'WO DESCRIPTION', 'PLAN STA', 'PLAN DATE', 'STATUS'],
                ['2026-10-14', 'WG 10', 'PK-XXX', 'WO-SKIP-'.strtoupper(substr($skipName, 0, 3)), 'CBM', 'SHOULD BE SKIPPED', 'CGK', '2026-10-14', 'OPEN'],
            ], null, 'A1');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'dja_all_').'.xlsx';
        (new Xlsx($book))->save($tmpFile);

        try {
            $stats = app(DjaWorkbookImporter::class)->import($tmpFile, 'R01 DJA 14 OKTOBER 2026.xlsx', 'xlsx');
        } finally {
            @unlink($tmpFile);
        }

        $this->assertContains('List AC', $stats['sheets_imported']);
        $this->assertContains('DJA', $stats['sheets_imported']);
        $this->assertContains('DJA DMI', $stats['sheets_imported']);
        $this->assertContains('DJA NSRD', $stats['sheets_imported']);
        $this->assertContains('Bank WO Open', $stats['sheets_skipped']);
        $this->assertContains('Dashboard DJA', $stats['sheets_skipped']);
        $this->assertContains('Unplanned WO', $stats['sheets_imported']);
        $this->assertNull(DailyJobAssignment::where('task_id', 'WO-SKIP-UNP')->first());
        $this->assertNull(WoLog::where('wo_number', 'WO-SKIP-UNP')->first());
        $this->assertDatabaseHas('dja_sync_reviews', [
            'task_id' => 'WO-SKIP-UNP',
            'tab' => 'Unplanned WO',
            'rule' => 'unplanned.unfiltered',
        ]);

        $matchedWo->refresh();
        $unplannedWo->refresh();
        $matchedDmi->refresh();
        $matchedNsrdi->refresh();

        // Matching Daily Report records are pulled into Planned and preserve submitted hours/status
        $this->assertNotNull($matchedWo->dja_id);
        $this->assertSame('Closed', $matchedWo->status);
        $this->assertEquals(2.5, (float) $matchedWo->man_hour);

        $this->assertNotNull($matchedDmi->dja_id);
        $this->assertSame('Closed', $matchedDmi->status);
        $this->assertEquals(1.5, (float) $matchedDmi->man_hour);

        $this->assertNotNull($matchedNsrdi->dja_id);
        $this->assertSame('Closed', $matchedNsrdi->status);
        $this->assertEquals(3.0, (float) $matchedNsrdi->man_hour);

        // Non-matching Daily Report record remains clearly Unplanned
        $this->assertNull($unplannedWo->dja_id);

        // Plan-only row exists in DJA; skipped sheet row does not
        $this->assertNotNull(DailyJobAssignment::where('task_id', 'WO-PLAN-ONLY-102')->first());
        $this->assertNull(DailyJobAssignment::where('task_id', 'WO-SKIP-BAN')->first());

        // RON station synced from List AC
        $cgk = CapacityStation::where('station_code', 'CGK')->first();
        $this->assertNotNull($cgk);
        $this->assertSame(1, (int) $cgk->ron_id);
        $this->assertSame(1, (int) $cgk->ron_iu);
    }

    public function test_match_daily_report_action_promotes_parked_review_item_to_planned(): void
    {
        $review = DjaSyncReview::create([
            'row_key' => 'DJA|WO-REV-100|PK-BKF|CABIN CHECK ITEM',
            'spreadsheet_id' => 'excel:test.xlsx',
            'tab' => 'DJA',
            'kind' => 'wo',
            'task_id' => 'WO-REV-100',
            'aircraft_registration' => 'PK-BKF',
            'description' => 'CABIN CHECK ITEM',
            'bucket' => 'review',
            'rule' => 'test.review',
            'reason' => 'Perlu dicek manual.',
            'payload' => [
                'kind' => 'wo',
                'tab' => 'DJA',
                'job_type' => 'R01/WO',
                'ac_reg' => 'PK-BKF',
                'task_id' => 'WO-REV-100',
                'description' => 'CABIN CHECK ITEM',
                'date' => '2026-10-14',
                'station' => 'CGK',
                'log' => [
                    'date' => '2026-10-14',
                    'aircraft_registration' => 'PK-BKF',
                    'wo_number' => 'WO-REV-100',
                    'description' => 'CABIN CHECK ITEM',
                    'plan_station' => 'CGK',
                    'status' => 'Open',
                ],
            ],
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ]);

        $woLog = WoLog::create([
            'dja_id' => null,
            'wo_number' => 'WO-REV-100',
            'aircraft_registration' => 'PK-BKF',
            'act_station' => 'CGK',
            'description' => 'CABIN CHECK ITEM',
            'status' => 'Closed',
            'date' => '2026-10-14',
            'close_date' => '2026-10-14',
            'man_power' => 1,
            'man_hour' => 1.0,
            'is_submitted' => true,
        ]);

        Livewire::actingAs($this->admin)
            ->test(DjaIndex::class)
            ->call('matchDailyReport')
            ->assertDispatched('notify');

        $woLog->refresh();
        $review->refresh();

        $this->assertNotNull($woLog->dja_id);
        $this->assertSame('accepted', $review->decision);
        $this->assertSame('Closed', $woLog->status);
    }

    public function test_mix_and_match_calibrates_spaced_and_high_similarity_daily_report_docs_to_dja_r01(): void
    {
        $spacedWo = WoLog::create([
            'dja_id' => null,
            'wo_number' => ' WO MATCH 101 ',
            'aircraft_registration' => 'PK-BKF',
            'act_station' => 'CGK',
            'description' => 'GENERAL CHECK ITEM',
            'status' => 'Closed',
            'date' => '2026-10-14',
            'close_date' => '2026-10-14',
            'man_power' => 2,
            'man_hour' => 2.0,
            'is_submitted' => true,
        ]);

        $distinctShortWo = WoLog::create([
            'dja_id' => null,
            'wo_number' => '2327344',
            'aircraft_registration' => 'PK-BKF',
            'act_station' => 'CGK',
            'description' => 'DIFFERENT SHORT WO',
            'status' => 'Closed',
            'date' => '2026-10-14',
            'close_date' => '2026-10-14',
            'man_power' => 1,
            'man_hour' => 1.0,
            'is_submitted' => true,
        ]);

        $typoDmi = DmiLog::create([
            'dja_id' => null,
            'dmi_number' => 'DMI2026000012345678X',
            'aircraft_registration' => 'PK-SJV',
            'act_station' => 'CGK',
            'description' => 'CABIN READING LIGHT',
            'status' => 'Closed',
            'date' => '2026-10-14',
            'close_date' => '2026-10-14',
            'man_power' => 1,
            'man_hour' => 1.0,
            'is_submitted' => true,
        ]);

        $spacedNsrdi = NsrdiLog::create([
            'dja_id' => null,
            'nsrdi_number' => '2327 343',
            'aircraft_registration' => 'PK-WFT',
            'plan_station' => 'CGK',
            'description' => 'CABIN CARPET REPAIR',
            'status' => 'Closed',
            'plan_date' => '2026-10-14',
            'close_date' => '2026-10-14',
            'man_power' => 2,
            'man_hour' => 2.0,
            'is_submitted' => true,
            'import_source' => 'unplanned',
        ]);

        $djaWo = DailyJobAssignment::create([
            'task_id' => 'WO-MATCH-101',
            'job_type' => 'R01/WO',
            'aircraft_registration' => 'PK-BKF',
            'station' => 'CGK',
            'date' => '2026-10-14',
            'description' => 'GENERAL CHECK ITEM',
            'status' => 'Open',
        ]);

        DailyJobAssignment::create([
            'task_id' => '2327343',
            'job_type' => 'AOC/NSRDI',
            'aircraft_registration' => 'PK-WFT',
            'station' => 'CGK',
            'date' => '2026-10-14',
            'description' => 'CABIN CARPET REPAIR',
            'status' => 'Open',
        ]);

        $djaDmi = DailyJobAssignment::create([
            'task_id' => 'DMI20260000123456789',
            'job_type' => 'DMI',
            'aircraft_registration' => 'PK-SJV',
            'station' => 'CGK',
            'date' => '2026-10-14',
            'description' => 'CABIN READING LIGHT',
            'status' => 'Open',
        ]);

        $stats = app(DjaDailyReportMatcher::class)->reconcile();

        $spacedWo->refresh();
        $distinctShortWo->refresh();
        $typoDmi->refresh();
        $spacedNsrdi->refresh();

        $this->assertSame($djaWo->id, $spacedWo->dja_id);
        $this->assertSame('WO-MATCH-101', $spacedWo->wo_number);

        $this->assertNull($distinctShortWo->dja_id);
        $this->assertSame('2327344', $distinctShortWo->wo_number);

        $this->assertSame($djaDmi->id, $typoDmi->dja_id);
        $this->assertSame('DMI20260000123456789', $typoDmi->dmi_number);

        $this->assertNotNull($spacedNsrdi->dja_id);
        $this->assertSame('2327343', $spacedNsrdi->nsrdi_number);
        $this->assertSame(3, $stats['calibrated']);
    }

    public function test_daily_report_sheet_import_calibrates_incoming_spaced_wo_against_existing_dja_r01(): void
    {
        $dja = DailyJobAssignment::create([
            'task_id' => 'WO-CBM-2026-0099',
            'job_type' => 'R01/WO',
            'aircraft_registration' => 'PK-LGP',
            'station' => 'CGK',
            'date' => '2026-10-14',
            'description' => 'REPLACE SEAT COVER',
            'status' => 'Open',
        ]);

        // Plan-only WO without Daily Report match needs Quick Filter whitelist to enter DJA directly
        DjaDescriptionFilter::register('wo', 'REPLACE SEAT COVER 11A');

        $book = new Spreadsheet;
        $ws = $book->getActiveSheet();
        $ws->setTitle('WO');
        $ws->fromArray([
            ['DATE', 'AC REG', 'STA', 'WO', 'WO CAT', 'WO DESCRIPTION', 'STATUS'],
            ['2026-10-14', 'PK-LGP', 'CGK', ' WO CBM 2026 0099 ', 'CBM', 'REPLACE SEAT COVER', 'CLOSED'],
        ], null, 'A1');

        $tmpFile = tempnam(sys_get_temp_dir(), 'dr_cal_').'.xlsx';
        (new Xlsx($book))->save($tmpFile);

        try {
            Excel::import(new DailyReportSheetImport('WO'), $tmpFile);
        } finally {
            @unlink($tmpFile);
        }

        $saved = WoLog::where('dja_id', $dja->id)->first();
        $this->assertNotNull($saved);
        $this->assertSame('WO-CBM-2026-0099', $saved->wo_number);
    }

    public function test_workbook_importer_skips_nsrdi_r00_and_overdue_tabs(): void
    {
        $book = new Spreadsheet;
        $dja = $book->getActiveSheet()->setTitle('DJA NSRD');
        $dja->fromArray([
            ['NO', 'WG', 'AC REG', 'NSRDI', 'DESCRIPTION', 'CATEGORY', 'PLAN STA', 'STATUS'],
            ['1', 'CABIN', 'PK-GQA', 'NSR-R01-ACTIVE', 'Seat cover torn', 'CBM', 'CGK', 'Open'],
        ], null, 'A1');

        $r00 = $book->createSheet()->setTitle('DJA NSRDI R00');
        $r00->fromArray([
            ['NO', 'WG', 'AC REG', 'NSRDI', 'DESCRIPTION', 'CATEGORY', 'PLAN STA', 'STATUS'],
            ['1', 'CABIN', 'PK-GQB', 'NSR-R00-CANDIDATE', 'Pre-release item', 'CBM', 'CGK', 'Open'],
        ], null, 'A1');

        $ovd = $book->createSheet()->setTitle('NSRDI OVERDUE');
        $ovd->fromArray([
            ['NO', 'WG', 'AC REG', 'NSRDI', 'DESCRIPTION', 'CATEGORY', 'PLAN STA', 'STATUS'],
            ['1', 'CABIN', 'PK-GQC', 'NSR-OVERDUE-HIST', 'Old overdue item', 'CBM', 'CGK', 'Open'],
        ], null, 'A1');

        $tmpFile = tempnam(sys_get_temp_dir(), 'dja_skip_r00_').'.xlsx';
        (new Xlsx($book))->save($tmpFile);

        try {
            $stats = app(DjaWorkbookImporter::class)->import($tmpFile, 'DJA R01.xlsx', 'xlsx');
        } finally {
            @unlink($tmpFile);
        }

        $this->assertContains('DJA NSRD', $stats['sheets_imported']);
        $this->assertContains('DJA NSRDI R00', $stats['sheets_skipped']);
        $this->assertContains('NSRDI OVERDUE', $stats['sheets_skipped']);
        $this->assertTrue(DailyJobAssignment::where('task_id', 'NSR-R01-ACTIVE')->exists());
        $this->assertFalse(DailyJobAssignment::where('task_id', 'NSR-R00-CANDIDATE')->exists());
        $this->assertFalse(DailyJobAssignment::where('task_id', 'NSR-OVERDUE-HIST')->exists());
    }

    public function test_import_workbook_pulls_unplanned_wo_dmi_and_nsrdi_tabs_without_duplicating_planned_and_syncs_fumigation(): void
    {
        DjaDescriptionFilter::register('wo', 'PLANNED SEAT CHECK');
        DjaDescriptionFilter::register('wo', 'TC-25-101');
        DjaDescriptionFilter::register('wo', 'GEN-EA-25-002-IDN');
        DjaDescriptionFilter::register('dmi', 'ARMREST BROKEN 08A');

        $book = new Spreadsheet;

        // Planned DJA WO sheet
        $dja = $book->getActiveSheet()->setTitle('DJA');
        $dja->fromArray([
            ['DATE', 46367],
            ['REFRESH DATE', 'WG', 'AC REG', 'WO', 'WO CAT', 'WO DESCRIPTION', 'PLAN STA', 'PLAN DATE', 'STATUS'],
            [46367, 'WG 10', 'PK-BKF', 'WO-PLANNED-01', 'CBM', 'PLANNED SEAT CHECK', 'CGK', 46367, 'OPEN'],
        ], null, 'A1');

        // Unplanned WO sheet mirroring real R01 structure (Excel serial 46367 = 2026-12-11)
        $uWo = $book->createSheet()->setTitle('Unplanned WO');
        $uWo->fromArray([
            ['DATE', 46367],
            ['REFRESH DATE', 'WG', 'AC REG', 'WO', 'WO CAT', 'WO DESCRIPTION', 'TASK CARD', 'TASK CARD DESCRIPTION', 'MAN HOURS', 'SITE', 'DUE DATE WO', 'CLASS WO', 'OPERATOR', 'TYPE', 'PLAN STA', 'PLAN DATE', 'STATUS WO', 'CLOSE DATE', 'ACT STA', 'COUNTIF'],
            [46367, 'WG 10', 'PK-BKF', 'WO-PLANNED-01', 'CBM', 'PLANNED SEAT CHECK', '', '', 1.5, 'CGK', 46370, 'R01', 'ID', 'A320', 'CGK', 46367, 'CLOSED', 46367, 'CGK', '0'],
            [46367, 'WG 11', 'PK-LGP', 'WO-UNP-101', 'CBM', 'REPLACE TRAY TABLE 14C', 'TC-25-101', 'TRAY TABLE REPLACE', 2.0, 'SUB', 46372, 'R01', 'JT', 'B738', 'SUB', 46367, 'CLOSED', 46367, 'SUB', '0'],
            [46367, 'WG 12', 'PK-LAF', 'WO-UNP-FUM', 'CBM', 'AIRCRAFT FUMIGATION FOR A320', 'GEN-EA-25-002-IDN', 'AIRCRAFT FUMIGATION FOR A320', 1.5, 'CGK', 46372, 'R01', 'ID', 'A320', 'CGK', 46367, 'CLOSED', 46367, 'CGK', '0'],
            [46367, 'WG 08', 'PK-SAT', 'WO-UNP-ENG', 'RB', 'REMOVE ADIRU FROM ENGINE', 'N/R-00001', 'REMOVE ADIRU FROM ENGINE', 1.0, 'KNO', 46372, 'R01', 'IU', 'A320', 'KNO', 46367, 'CLOSED', 46367, 'KNO', '0'],
            [null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, '0'],
        ], null, 'A1');

        // Unplaned DMI sheet mirroring real R01 spelling & multi-line headers
        $uDmi = $book->createSheet()->setTitle('Unplaned DMI');
        $uDmi->fromArray([
            ['DATE', 46367],
            ['INPUT DATE', 'WG', 'REG', "DMI NO/\nNO AFML FOR AOG", "CAT FOR DMI /\nTS FOR AOG", 'DEFER TYPE', 'STATUS DMI', 'WO', 'DESCRIPTION', 'ATA', 'DUE DATE WO', 'PN REQUIRED', 'PICKLIST NUMBER', 'AOC', 'TYPE', 'PLAN STA', 'PLAN DATE', "REMARKS FOR\n1. RESOLUTION DMI\n2. PROGRESS TS AOG OR RESOLUTION AOG", 'STATUS WO', 'CLOSE DATE', 'ACT STA', 'HIHLIGHT'],
            [46367, 'WG 10', 'PK-SJV', 'DMI-UNP-201', 'CAT C', 'MEL', 'CLOSED', 'WO-DMI-201', 'ARMREST BROKEN 08A', '2520', 46375, 'PN-ARM-08A', 'PL-998', 'IU', 'A320', 'CGK', 46367, 'REPLACED ARMREST ASSY', 'CLOSED', 46367, 'CGK', 'Unplaned DMI'],
            [46367, 'WG 10', 'PK-WHR', 'DMI-UNP-ELC', 'CAT C', 'INVESTIG', 'CLOSED', '2351560', 'EXT POWER DISCONNECT', '24', 46375, '', '', 'IW', 'ATR72', 'DPS', 46367, 'CHECK GCU', 'CLOSED', 46367, 'DPS', 'Unplaned DMI'],
            [null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, 'Unplaned DMI'],
        ], null, 'A1');

        // Unplaned NSRD sheet mirroring real R01 spelling (only CATEGORY = CBM allowed)
        $uNsr = $book->createSheet()->setTitle('Unplaned NSRD');
        $uNsr->fromArray([
            ['DATE', 46367],
            ['REFRESH DATE', 'WG', 'AC REG', 'NSRDI', 'FINDING DESCRIPTION', 'CATEGORY', 'REPORT DATE', 'DUE DATE', 'PART NUMBER', 'PART DESCRIPTION', 'DEFER', 'AOC', 'TYPE', 'PLAN STA', 'PLAN DATE', 'REMARKS', 'STATUS', 'CLOSE DATE', 'ACT STA'],
            [46367, 'WG 10', 'PK-WFT', 'NSR-UNP-301', 'WINDOW SHADE STUCK 12F', 'CBM', 46365, 46374, 'PN-SHADE-12', 'WINDOW SHADE ASSY', 'D', 'IW', 'ATR72', 'DPS', 46367, 'CLOSED AT NIGHT STOP', 'CLOSED', 46367, 'DPS'],
            [46367, 'WG 10', 'PK-WFT', 'NSR-UNP-PAINT', 'REPAINT NOSE CONE', 'PAINTING', 46365, 46374, '', '', 'D', 'IW', 'ATR72', 'DPS', 46367, 'PAINTING ONLY', 'CLOSED', 46367, 'DPS'],
        ], null, 'A1');

        $tmpFile = tempnam(sys_get_temp_dir(), 'dja_unp_').'.xlsx';
        (new Xlsx($book))->save($tmpFile);

        try {
            $stats = app(DjaWorkbookImporter::class)->import($tmpFile, 'R01 DJA 11 DESEMBER 2026.xlsx', 'xlsx');
            // Re-import must be idempotent (no duplicate Unplanned rows)
            $reimportStats = app(DjaWorkbookImporter::class)->import($tmpFile, 'R01 DJA 11 DESEMBER 2026.xlsx', 'xlsx');
        } finally {
            @unlink($tmpFile);
        }

        $this->assertContains('DJA', $stats['sheets_imported']);
        $this->assertContains('Unplanned WO', $stats['sheets_imported']);
        $this->assertContains('Unplaned DMI', $stats['sheets_imported']);
        $this->assertContains('Unplaned NSRD', $stats['sheets_imported']);
        $this->assertSame(4, $stats['unplanned_created']);
        $this->assertSame(2, $stats['unplanned_review']);
        $this->assertSame(1, $stats['unplanned_rejected']);
        $this->assertSame(0, $reimportStats['unplanned_created']);

        // Planned WO-PLANNED-01 must NOT be duplicated by Unplanned WO tab
        $this->assertSame(1, WoLog::where('wo_number', 'WO-PLANNED-01')->count());
        $this->assertNotNull(WoLog::where('wo_number', 'WO-PLANNED-01')->first()?->dja_id);

        // Non-CBM PAINTING Unplanned NSRDI must be rejected
        $this->assertNull(NsrdiLog::where('nsrdi_number', 'NSR-UNP-PAINT')->first());

        // Unfiltered Unplanned WO & DMI must park in DjaSyncReview with is_unplanned=true instead of entering logs
        $this->assertNull(WoLog::where('wo_number', 'WO-UNP-ENG')->first());
        $this->assertNull(DmiLog::where('dmi_number', 'DMI-UNP-ELC')->first());
        $engReview = DjaSyncReview::where('task_id', 'WO-UNP-ENG')->firstOrFail();
        $this->assertTrue((bool) ($engReview->payload['is_unplanned'] ?? false));
        $this->assertSame('unplanned.unfiltered', $engReview->rule);
        $this->assertNotNull(DjaSyncReview::where('task_id', 'DMI-UNP-ELC')->first());

        // Accepting a parked Unplanned review stores it directly with dja_id = null (never creating a Planned DJA)
        app(DjaPersister::class)->store($engReview->payload, $engReview->spreadsheet_id);
        $acceptedEng = WoLog::where('wo_number', 'WO-UNP-ENG')->firstOrFail();
        $this->assertNull($acceptedEng->dja_id);
        $this->assertSame('2026-12-11', $acceptedEng->date?->toDateString());
        $this->assertNull(DailyJobAssignment::where('task_id', 'WO-UNP-ENG')->first());

        // Genuine Unplanned WO, DMI, NSRDI exist with dja_id = null and NOT inside daily_job_assignments
        $unpWo = WoLog::where('wo_number', 'WO-UNP-101')->firstOrFail();
        $this->assertNull($unpWo->dja_id);
        $this->assertSame('TC-25-101', $unpWo->task_card);
        $this->assertSame('TRAY TABLE REPLACE', $unpWo->task_card_description);
        $this->assertSame('2026-12-11', $unpWo->date?->toDateString());
        $this->assertNull(DailyJobAssignment::where('task_id', 'WO-UNP-101')->first());

        $unpDmi = DmiLog::where('dmi_number', 'DMI-UNP-201')->firstOrFail();
        $this->assertNull($unpDmi->dja_id);
        $this->assertSame('CAT C', $unpDmi->dmi_category);
        $this->assertSame('MEL', $unpDmi->defer_type);
        $this->assertSame('WO-DMI-201', $unpDmi->wo_number);
        $this->assertSame('REPLACED ARMREST ASSY', $unpDmi->remarks);
        $this->assertSame('2026-12-11', $unpDmi->date?->toDateString());
        $this->assertNull(DailyJobAssignment::where('task_id', 'DMI-UNP-201')->first());

        $unpNsrdi = NsrdiLog::where('nsrdi_number', 'NSR-UNP-301')->firstOrFail();
        $this->assertNull($unpNsrdi->dja_id);
        $this->assertSame('PN-SHADE-12', $unpNsrdi->part_number);
        $this->assertSame('2026-12-09', $unpNsrdi->report_date?->toDateString());
        $this->assertSame('2026-12-18', $unpNsrdi->due_date?->toDateString());
        $this->assertNull(DailyJobAssignment::where('task_id', 'NSR-UNP-301')->first());

        // Unplanned Fumigation WO automatically syncs into fumigation_wos
        $this->assertDatabaseHas('fumigation_wos', [
            'wo_number' => 'WO-UNP-FUM',
            'aircraft_registration' => 'PK-LAF',
            'source' => 'Unplanned WO',
            'status' => 'Closed',
        ]);
        $this->assertSame(1, FumigationWo::where('wo_number', 'WO-UNP-FUM')->count());
    }

    public function test_unplanned_real_r01_dates_categories_normalization_and_meeting_reports_align(): void
    {
        DjaDescriptionFilter::register('wo', 'DEEP CLEANING EXTERIOR');
        DjaDescriptionFilter::register('dmi', 'EXT POWER CHECK');
        DjaDescriptionFilter::register('dmi', 'WINDOW LIGHT 7DEF');

        $book = new Spreadsheet;
        $book->getActiveSheet()->setTitle('DJA');
        $book->getActiveSheet()->fromArray([
            ['REFRESH DATE', 'WG', 'AC REG', 'WO', 'WO CAT', 'WO DESCRIPTION', 'PLAN STA', 'PLAN DATE', 'STATUS'],
        ], null, 'A1');

        // 46350 = 2026-11-24, 46352 = 2026-11-26, 46356 = 2026-11-30, 46357 = 2026-12-01, 46310 = 2026-10-15
        $uWo = $book->createSheet()->setTitle('Unplanned WO');
        $uWo->fromArray([
            ['DATE', 46357],
            ['REFRESH DATE', 'WG', 'AC REG', 'WO', 'WO CAT', 'WO DESCRIPTION', 'MAN HOURS', 'OPERATOR', 'TYPE', 'PLAN STA', 'PLAN DATE', 'STATUS WO', 'CLOSE DATE', 'ACT STA'],
            [46356, 'WG 02', 'PK-LOI', '2337902.0', 'CBMEC', 'DEEP CLEANING EXTERIOR', 4.0, 'JT', 'B737', 'KNO', 46352, 'CLOSED', 46350, 'KNO'],
        ], null, 'A1');

        $uDmi = $book->createSheet()->setTitle('Unplaned DMI');
        $uDmi->fromArray([
            ['DATE', 46357],
            ['INPUT DATE', 'WG', 'REG', 'DMI NO', 'DMI CAT', 'DEFER TYPE', 'STATUS DMI', 'WO', 'WO DESCRIPTION', 'AOC', 'TYPE', 'PLAN STA', 'PLAN DATE', 'STATUS WO', 'CLOSE DATE', 'ACT STA'],
            [46357, 'WG 10', 'PK-WHR', 'WA-021155', 'C', 'INVESTIG', 'CLOSED', '2351560.0', 'EXT POWER CHECK', 'IW', 'ATR72', 'DPS', 46357, 'CLOSED', 46357, 'DPS'],
            [46357, 'WG 09', 'PK-STH', 'SAJ039864', 'C', 'NOPARTS', 'CLOSED', 'NIL', 'WINDOW LIGHT 7DEF', 'IU', 'A320', 'PLM', 46357, 'CLOSED', 46357, 'PLM'],
        ], null, 'A1');

        $uNsr = $book->createSheet()->setTitle('Unplaned NSRD');
        $uNsr->fromArray([
            ['DATE', 46357],
            ['REFRESH DATE', 'WG', 'AC REG', 'NSRDI', 'FINDING DESCRIPTION', 'CATEGORY', 'REPORT DATE', 'AOC', 'TYPE', 'PLAN STA', 'PLAN DATE', 'STATUS', 'CLOSE DATE', 'ACT STA'],
            [46357, 'WG 06', 'PK-BLA', 'NSR-UNP-DEC01', 'SEAT POCKET MAGAZINE', 'CBM', 46310, 'IU', 'A320', 'SOC', null, 'CLOSED', 46357, 'SOC'],
        ], null, 'A1');

        $tmpFile = tempnam(sys_get_temp_dir(), 'dja_unp_dec_').'.xlsx';
        (new Xlsx($book))->save($tmpFile);

        try {
            $stats = app(DjaWorkbookImporter::class)->import($tmpFile, 'R01 DJA 01 DESEMBER 2026.xlsx', 'xlsx');
        } finally {
            @unlink($tmpFile);
        }

        $this->assertSame(4, $stats['unplanned_created']);

        // Unplanned WO keeps refresh_date=H-1 while operational date/plan_date/close_date=Dec 1 & wo_category=CBMEC
        $wo = WoLog::where('wo_number', '2337902')->firstOrFail();
        $this->assertSame('2026-12-01', $wo->date?->toDateString());
        $this->assertSame('2026-11-30', $wo->refresh_date?->toDateString());
        $this->assertSame('2026-12-01', $wo->plan_date?->toDateString());
        $this->assertSame('2026-12-01', $wo->close_date?->toDateString());
        $this->assertSame('CBMEC', $wo->wo_category);

        // Unplanned DMI normalizes float ".0" WO number and turns "NIL" into null
        $dmi1 = DmiLog::where('dmi_number', 'WA-021155')->firstOrFail();
        $this->assertSame('2351560', $dmi1->wo_number);
        $dmi2 = DmiLog::where('dmi_number', 'SAJ039864')->firstOrFail();
        $this->assertNull($dmi2->wo_number);

        // Unplanned NSRDI uses import_source=unplanned and Dec 1 plan_date/close_date even with older report_date
        $nsr = NsrdiLog::where('nsrdi_number', 'NSR-UNP-DEC01')->firstOrFail();
        $this->assertSame('unplanned', $nsr->import_source);
        $this->assertSame('2026-12-01', $nsr->plan_date?->toDateString());
        $this->assertSame('2026-12-01', $nsr->close_date?->toDateString());
        $this->assertSame('2026-10-15', $nsr->report_date?->toDateString());

        // DailyReportExport unplanned-nsrdi query includes it on 2026-12-01
        $this->actingAs($this->admin);
        $exportRows = (new DailyReportExport('', '2026-12-01', 'unplanned-nsrdi'))->collection();
        $this->assertTrue($exportRows->contains('nsrdi', 'NSR-UNP-DEC01'));

        // MonthlyReportDataBuilder counts WO, DMI, NSRDI unplanned closures in December 2026
        $monthly = app(MonthlyReportDataBuilder::class)->build(2026, 12);
        $this->assertSame(1, $monthly['wo_monthly']['months'][12]['closed_unplanned']);
        $this->assertSame(2, $monthly['dmi_monthly']['months'][12]['closed_unplanned']);
        $this->assertSame(1, $monthly['nsrdi_monthly']['months'][12]['closed_unplanned']);

        // DashboardPeriodReportBuilder includes all three in December 2026 headline totals
        $period = app(DashboardPeriodReportBuilder::class)->build('monthly', null, 2026, 12);
        $divisions = collect($period['divisions'])->keyBy('key');
        $this->assertSame(1, $divisions['wo']['total']);
        $this->assertSame(2, $divisions['dmi']['total']);
        $this->assertSame(1, $divisions['nsrdi_cbm']['total']);
    }
}
