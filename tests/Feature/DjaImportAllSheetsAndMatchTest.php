<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Imports\Sheets\DailyReportSheetImport;
use App\Livewire\Modules\DailyJobAssigment\Index as DjaIndex;
use App\Models\CapacityStation;
use App\Models\DailyJobAssignment;
use App\Models\DjaDescriptionFilter;
use App\Models\DjaSyncReview;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Dja\DjaDailyReportMatcher;
use App\Services\Dja\DjaWorkbookImporter;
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
        $this->assertContains('Unplanned WO', $stats['sheets_skipped']);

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
}
