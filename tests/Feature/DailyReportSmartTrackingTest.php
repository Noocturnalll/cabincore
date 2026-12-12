<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Imports\DailyReportImport;
use App\Imports\Sheets\AircraftCleaningSheetImport;
use App\Imports\Sheets\DailyReportSheetImport;
use App\Livewire\Modules\CmlLog\Index;
use App\Livewire\Modules\CmlLog\Pivot;
use App\Models\AircraftCleaning;
use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DjaSyncReview;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\SheetSyncLog;
use App\Models\User;
use App\Models\WoLog;
use App\Support\CmlKind;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use Maatwebsite\Excel\Row;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Row as SheetRow;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DailyReportSmartTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-18 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_document_existing_in_dja_is_not_overwritten_and_links_to_dja(): void
    {
        // 1. Create Planned DJA tasks
        $djaWo = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-LKM',
            'date' => '2026-10-17',
            'task_id' => 'WO-888999',
            'job_type' => 'R01/WO',
            'description' => 'PLANNER DESCRIPTION SEAT 12A',
            'station' => 'CGK',
        ]);

        $djaDmi = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-LKM',
            'date' => '2026-10-17',
            'task_id' => 'DMI-444555',
            'job_type' => 'DMI',
            'description' => 'PLANNER DMI DESCRIPTION',
            'station' => 'SUB',
        ]);

        $djaNsrdi = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-LKM',
            'date' => '2026-10-17',
            'task_id' => 'NSRDI-111222',
            'job_type' => 'AOC/NSRDI',
            'description' => 'PLANNER NSRDI DESCRIPTION',
            'station' => 'UPG',
        ]);

        // 2. Import station daily report with execution results
        $importWo = new DailyReportSheetImport('WO');
        $this->feedImport($importWo, [
            'date' => '2026-10-17',
            'ac_reg' => 'PK-LKM',
            'wo' => 'WO-888999',
            'wo_description' => 'STATION REPLACED SEAT CUSHION',
            'status' => 'Closed',
            'act_sta' => 'CGK',
            'man_hours' => 2.5,
        ]);

        $importDmi = new DailyReportSheetImport('DMI');
        $this->feedImport($importDmi, [
            'date' => '2026-10-17',
            'reg' => 'PK-LKM',
            'dmi_no' => 'DMI-444555',
            'dmi_description' => 'DMI RECTIFIED',
            'status' => 'Closed',
            'sta' => 'SUB',
        ]);

        $importNsrdi = new DailyReportSheetImport('NSRDI');
        $this->feedImport($importNsrdi, [
            'plan_date' => '2026-10-17',
            'ac_reg' => 'PK-LKM',
            'nsrdi' => 'NSRDI-111222',
            'finding_description' => 'NSRDI CARPET FIX',
            'status' => 'Closed',
            'act_sta' => 'UPG',
        ]);

        // Verify WO Log was linked to DJA and status is Closed
        $woLog = WoLog::where('wo_number', 'WO-888999')->first();
        $this->assertNotNull($woLog);
        $this->assertSame($djaWo->id, $woLog->dja_id);
        $this->assertSame('Closed', $woLog->status);
        // Verify original DJA was not overwritten
        $djaWo->refresh();
        $this->assertSame('PLANNER DESCRIPTION SEAT 12A', $djaWo->description);

        // Verify DMI Log was linked to DJA
        $dmiLog = DmiLog::where('dmi_number', 'DMI-444555')->first();
        $this->assertNotNull($dmiLog);
        $this->assertSame($djaDmi->id, $dmiLog->dja_id);
        $this->assertSame('Closed', $dmiLog->status);

        // Verify NSRDI Log was linked to DJA
        $nsrdiLog = NsrdiLog::where('nsrdi_number', 'NSRDI-111222')->first();
        $this->assertNotNull($nsrdiLog);
        $this->assertSame($djaNsrdi->id, $nsrdiLog->dja_id);
        $this->assertSame('Closed', $nsrdiLog->status);
    }

    public function test_document_not_in_dja_goes_to_unplanned(): void
    {
        $importWo = new DailyReportSheetImport('AUTO');
        $this->feedImport($importWo, [
            'date' => '2026-10-17',
            'ac_reg' => 'PK-LKL',
            'no_doc' => 'WO-UNPLANNED-01',
            'doc_type' => 'WO',
            'defect_description' => 'LAVATORY DOOR LATCH FIX',
            'status' => 'Closed',
            'act_sta' => 'KNO',
            'man_hours' => 1.5,
        ]);

        $wo = WoLog::where('wo_number', 'WO-UNPLANNED-01')->first();
        $this->assertNotNull($wo);
        $this->assertNull($wo->dja_id, 'Should have null dja_id indicating unplanned');
        $this->assertSame('Closed', $wo->status);
    }

    public function test_document_already_in_unplanned_is_not_overwritten_or_duplicated(): void
    {
        // Pre-existing unplanned record
        $wo = WoLog::create([
            'dja_id' => null,
            'wo_number' => 'WO-EXISTING-UNPLANNED',
            'aircraft_registration' => 'PK-LKL',
            'act_station' => 'KNO',
            'description' => 'ORIGINAL UNPLANNED RECORD',
            'status' => 'Closed',
            'date' => '2026-10-17',
        ]);

        $initialCount = WoLog::count();

        // Attempt re-import from station report
        $importWo = new DailyReportSheetImport('AUTO');
        $this->feedImport($importWo, [
            'date' => '2026-10-17',
            'ac_reg' => 'PK-LKL',
            'no_doc' => 'WO-EXISTING-UNPLANNED',
            'doc_type' => 'WO',
            'defect_description' => 'ATTEMPTED OVERWRITE TEXT',
            'status' => 'Open',
            'act_sta' => 'DPS',
        ]);

        // Must not duplicate
        $this->assertSame($initialCount, WoLog::count());

        // Must not overwrite
        $wo->refresh();
        $this->assertSame('ORIGINAL UNPLANNED RECORD', $wo->description);
        $this->assertSame('Closed', $wo->status);
        $this->assertSame('KNO', $wo->act_station);
    }

    public function test_dbi_import_stores_in_cml_logs_with_kind_dbi_and_deduplicates(): void
    {
        $importDbi = new DailyReportSheetImport('DBI');
        $this->feedImport($importDbi, [
            'date' => '2026-10-17',
            'ac_reg' => 'PK-LKH',
            'no_doc' => 'DBI-CGK-001',
            'sta' => 'CGK',
            'action_taken' => 'PERFORMED BEAUTIFICATION INSPECTION DAILY CHECK HAS BEEN C/O',
            'status' => 'Closed',
        ]);

        $dbi = CmlLog::where('kind', 'DBI')->where('no_doc', 'DBI-CGK-001')->first();
        $this->assertNotNull($dbi);
        $this->assertSame('DBI', $dbi->kind);
        $this->assertSame('CGK', $dbi->station);
        $this->assertSame('Closed', $dbi->status);

        // Attempt re-import of same DBI
        $countBefore = CmlLog::where('kind', 'DBI')->count();
        $importDbi2 = new DailyReportSheetImport('DBI');
        $this->feedImport($importDbi2, [
            'date' => '2026-10-17',
            'ac_reg' => 'PK-LKH',
            'no_doc' => 'DBI-CGK-001',
            'sta' => 'CGK',
            'action_taken' => 'PERFORMED BEAUTIFICATION INSPECTION DAILY CHECK HAS BEEN C/O',
            'status' => 'Closed',
        ]);

        $this->assertSame($countBefore, CmlLog::where('kind', 'DBI')->count(), 'Must not duplicate existing DBI');
    }

    public function test_open_non_dja_item_is_held_and_not_added_to_unplanned_until_closed(): void
    {
        $import = new DailyReportSheetImport('AUTO');
        $this->feedImport($import, [
            'date' => '2026-10-17',
            'ac_reg' => 'PK-LKL',
            'no_doc' => 'WO-OPEN-NON-DJA',
            'doc_type' => 'WO',
            'defect_description' => 'SEAT TABLE LOOSE',
            'status' => 'Open',
            'act_sta' => 'CGK',
        ]);

        // Must NOT be inserted into WoLog unplanned
        $this->assertNull(WoLog::where('wo_number', 'WO-OPEN-NON-DJA')->first());

        // Must be recorded in SheetSyncLog as open_held
        $heldLog = SheetSyncLog::where('direction', 'import')
            ->where('event', 'open_held')
            ->where('doc_no', 'WO-OPEN-NON-DJA')
            ->whereNull('resolved_at')
            ->first();
        $this->assertNotNull($heldLog);

        // Next day: imported with status Closed -> now added to Unplanned and resolves the open_held entry
        $importNextDay = new DailyReportSheetImport('AUTO');
        $this->feedImport($importNextDay, [
            'date' => '2026-10-18',
            'ac_reg' => 'PK-LKL',
            'no_doc' => 'WO-OPEN-NON-DJA',
            'doc_type' => 'WO',
            'defect_description' => 'SEAT TABLE LOOSE FIXED',
            'status' => 'Closed',
            'act_sta' => 'CGK',
        ]);

        $wo = WoLog::where('wo_number', 'WO-OPEN-NON-DJA')->first();
        $this->assertNotNull($wo);
        $this->assertSame('Closed', $wo->status);
        $this->assertNotNull($heldLog->fresh()->resolved_at);
    }

    public function test_duplicate_closed_no_doc_is_logged_in_anomaly_table_with_previous_date(): void
    {
        WoLog::create([
            'dja_id' => null,
            'wo_number' => 'WO-DUP-12OCT',
            'aircraft_registration' => 'PK-LKL',
            'act_station' => 'CGK',
            'description' => 'ORIGINAL CLOSED WORK',
            'status' => 'Closed',
            'date' => '2026-10-12',
            'close_date' => '2026-10-12',
        ]);

        $import = new DailyReportSheetImport('AUTO');
        $this->feedImport($import, [
            'date' => '2026-10-18',
            'ac_reg' => 'PK-LKL',
            'no_doc' => 'WO-DUP-12OCT',
            'doc_type' => 'WO',
            'defect_description' => 'DUPLICATE SUBMISSION',
            'status' => 'Closed',
            'act_sta' => 'SUB',
        ]);

        $dupLog = SheetSyncLog::where('direction', 'import')
            ->where('event', 'duplicate')
            ->where('doc_no', 'WO-DUP-12OCT')
            ->first();
        $this->assertNotNull($dupLog);
        $this->assertStringContainsString('12 Oct 2026', $dupLog->message);
    }

    public function test_nsrdi_import_closes_matching_nsrdi_overdue_and_respects_two_month_retention(): void
    {
        $overdue = NsrdiOverdue::create([
            'aircraft_registration' => 'PK-LKM',
            'nsrdi_number' => '80991122',
            'description' => 'ARMREST BROKEN',
            'status' => 'Open',
            'due_date' => '2026-10-10',
        ]);

        $import = new DailyReportSheetImport('NSRDI');
        $this->feedImport($import, [
            'plan_date' => '2026-10-17',
            'ac_reg' => 'PK-LKM',
            'nsrdi' => '80991122',
            'finding_description' => 'ARMREST REPLACED',
            'status' => 'Closed',
            'act_sta' => 'CGK',
            'remarks' => 'C/O BY CGK TEAM',
        ]);

        // Both NsrdiLog and NsrdiOverdue exist, and NsrdiOverdue is updated to Closed (not deleted)
        $this->assertNotNull(NsrdiLog::where('nsrdi_number', '80991122')->first());
        $overdue->refresh();
        $this->assertSame('Closed', $overdue->status);
        $this->assertSame('daily_report', $overdue->closed_via);

        // Visible during Oct 2026 and Nov 2026
        $this->assertSame(1, NsrdiOverdue::visibleInTable(Carbon::parse('2026-10-25'))->whereKey($overdue->id)->count());
        $this->assertSame(1, NsrdiOverdue::visibleInTable(Carbon::parse('2026-11-29'))->whereKey($overdue->id)->count());

        // Hidden from table starting Dec 2026, but still preserved in database
        $this->assertSame(0, NsrdiOverdue::visibleInTable(Carbon::parse('2026-12-01'))->whereKey($overdue->id)->count());
        $this->assertDatabaseHas('nsrdi_overdues', ['id' => $overdue->id, 'status' => 'Closed']);
    }

    public function test_aiec_dci_and_dce_route_wo_to_dja_or_unplanned_wo_while_keeping_aiec_summary(): void
    {
        $dja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-LKM',
            'date' => '2026-10-17',
            'task_id' => 'WO-DCI-PLANNED',
            'job_type' => 'R01/WO',
            'description' => 'DEEP CLEANING INTERIOR',
            'station' => 'CGK',
        ]);

        $sheetImport = new AircraftCleaningSheetImport('DATABASE');
        $rows = new Collection([
            ['DATE', 'A/C REG', 'STA', 'SHIFT', 'ACTION TAKEN / REASON', 'NO. DOC', 'STATUS', 'TOTAL MP', 'ACTUAL MHRS'],
            ['2026-10-17', 'PK-LKM', 'CGK', 'Pagi', 'DCI', 'WO-DCI-PLANNED', 'Closed', 4, 8.0],
            ['2026-10-17', 'PK-LKL', 'SUB', 'Malam', 'DCE', 'WO-DCE-UNPLANNED', 'Closed', 5, 10.0],
        ]);
        $sheetImport->collection($rows);

        // Saved in AircraftCleaning for AIEC division summary
        $this->assertSame(2, AircraftCleaning::whereIn('type', ['DCI', 'DCE'])->count());

        // Planned DCI linked to DJA in WoLog
        $plannedWo = WoLog::where('wo_number', 'WO-DCI-PLANNED')->first();
        $this->assertNotNull($plannedWo);
        $this->assertSame($dja->id, $plannedWo->dja_id);
        $this->assertSame('Closed', $plannedWo->status);

        // Unplanned DCE stored in local WoLog with null dja_id
        $unplannedWo = WoLog::where('wo_number', 'WO-DCE-UNPLANNED')->first();
        $this->assertNotNull($unplannedWo);
        $this->assertNull($unplannedWo->dja_id);
        $this->assertSame('Closed', $unplannedWo->status);
    }

    public function test_unchecked_dja_r01_review_item_is_auto_promoted_to_dja_planned_when_imported_as_closed(): void
    {
        // Simulate a row from DJA R01 that was parked in dja_sync_reviews (forgotten/unchecked the night before)
        $reviewWo = DjaSyncReview::create([
            'row_key' => DjaSyncReview::keyFor('DJA', 'WO-FORGOTTEN-01', 'PK-LKM', 'SPECIAL CABIN PANEL INSPECTION'),
            'tab' => 'DJA',
            'kind' => 'wo',
            'task_id' => 'WO-FORGOTTEN-01',
            'aircraft_registration' => 'PK-LKM',
            'description' => 'SPECIAL CABIN PANEL INSPECTION',
            'bucket' => 'review',
            'rule' => 'no_match',
            'reason' => 'Belum disortir',
            'payload' => [
                'kind' => 'wo',
                'tab' => 'DJA',
                'task_id' => 'WO-FORGOTTEN-01',
                'ac_reg' => 'PK-LKM',
                'description' => 'SPECIAL CABIN PANEL INSPECTION',
                'job_type' => 'R01/WO',
                'station' => 'CGK',
                'date' => '2026-10-17',
                'log' => [
                    'wo_number' => 'WO-FORGOTTEN-01',
                    'aircraft_registration' => 'PK-LKM',
                    'description' => 'SPECIAL CABIN PANEL INSPECTION',
                ],
            ],
            'last_seen_at' => now(),
        ]);

        // Morning report reports WO-FORGOTTEN-01 as Closed
        $importWo = new DailyReportSheetImport('AUTO');
        $this->feedImport($importWo, [
            'date' => '2026-10-17',
            'ac_reg' => 'PK-LKM',
            'no_doc' => 'WO-FORGOTTEN-01',
            'doc_type' => 'WO',
            'defect_description' => 'SPECIAL CABIN PANEL INSPECTION COMPLETED',
            'status' => 'Closed',
            'act_sta' => 'CGK',
            'man_hours' => 2.0,
        ]);

        // Must be promoted to DailyJobAssignment and linked as Planned (dja_id NOT NULL), NOT Unplanned
        $dja = DailyJobAssignment::where('task_id', 'WO-FORGOTTEN-01')->first();
        $this->assertNotNull($dja);

        $woLog = WoLog::where('wo_number', 'WO-FORGOTTEN-01')->first();
        $this->assertNotNull($woLog);
        $this->assertSame($dja->id, $woLog->dja_id);
        $this->assertSame('Closed', $woLog->status);
        $this->assertSame('accepted', $reviewWo->fresh()->decision);
        $this->assertSame('auto.morning_closed', $reviewWo->fresh()->rule);
    }

    public function test_cml_subtypes_transit_check_and_reclassification_roll_up_into_cml_calculations(): void
    {
        $this->assertSame('TRANSIT', CmlKind::detect('PERFORMED TRANSIT CHECK CABIN ALL NORMAL'));
        $this->assertSame('TRANSIT', CmlKind::detect('Routine check', 'TRANSIT CHECK'));

        $c1 = CmlLog::create([
            'aircraft_registration' => 'PK-LPA',
            'station' => 'CGK',
            'date' => '2026-10-17',
            'status' => 'Closed',
            'description' => 'PERFORMED TRANSIT CHECK CABIN ALL NORMAL',
        ]);
        $c2 = CmlLog::create([
            'aircraft_registration' => 'PK-LPB',
            'station' => 'CGK',
            'date' => '2026-10-17',
            'status' => 'Closed',
            'description' => 'BEAUTIFICATION INSPECTION DAILY CHECK',
        ]);
        $c3 = CmlLog::create([
            'aircraft_registration' => 'PK-LPC',
            'station' => 'CGK',
            'date' => '2026-10-17',
            'status' => 'Closed',
            'description' => 'SEAT ARMREST CAP LOOSE',
        ]);

        $this->assertSame('TRANSIT', $c1->fresh()->kind);
        $this->assertSame('DBI', $c2->fresh()->kind);
        $this->assertSame('CML', $c3->fresh()->kind);

        // All 3 count in CML Summary Pivot
        $this->seed(RegistryPermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);

        Livewire::actingAs($admin)
            ->test(Pivot::class)
            ->set('targetDate', '2026-10-17')
            ->assertViewHas('dailyClosed', 3)
            ->assertViewHas('dailyTotal', 3);

        // Test moving c3 to OTHER via checkbox in CmlLog\Index
        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('selectedLogs', [(string) $c3->id])
            ->call('moveSelectedToKind', 'OTHER');

        $this->assertSame('OTHER', $c3->fresh()->kind);
    }

    private function feedImport(DailyReportSheetImport $import, array $data): void
    {
        $sheet = new Spreadsheet;
        $activeSheet = $sheet->getActiveSheet();

        // Write header on row 1
        $col = 1;
        foreach (array_keys($data) as $key) {
            $activeSheet->setCellValue([$col++, 1], strtoupper(str_replace('_', ' ', $key)));
        }

        // Write data on row 2
        $col = 1;
        foreach (array_values($data) as $val) {
            $activeSheet->setCellValue([$col++, 2], $val);
        }

        $row1 = new Row(new SheetRow($activeSheet, 1));
        $row2 = new Row(new SheetRow($activeSheet, 2));

        $import->onRow($row1);
        $import->onRow($row2);
    }

    public function test_cumulative_import_1_to_5_then_1_to_10_appends_new_dates_without_duplicate_anomalies(): void
    {
        $rows1to5 = [
            ['DATE', 'AC REG', 'STA', 'DOC TYPE', 'NO. DOC', 'ACTION TAKEN / REASON', 'STATUS'],
            ['2026-10-01', 'PK-LKA', 'CGK', 'WO', 'WO-CUM-01', 'TASK DAY 1', 'Closed'],
            ['2026-10-02', 'PK-LKB', 'CGK', 'WO', 'WO-CUM-02', 'TASK DAY 2', 'Closed'],
            ['2026-10-03', 'PK-LKC', 'CGK', 'WO', 'WO-CUM-03', 'TASK DAY 3', 'Closed'],
            ['2026-10-04', 'PK-LKD', 'CGK', 'WO', 'WO-CUM-04', 'TASK DAY 4', 'Closed'],
            ['2026-10-05', 'PK-LKE', 'CGK', 'WO', 'WO-CUM-05', 'TASK DAY 5', 'Closed'],
        ];

        $file1 = $this->writeDailyReportWorkbook(['DAILY REPORT' => $rows1to5]);
        try {
            $summary1 = DailyReportImport::importFile($file1, 'xlsx');
        } finally {
            @unlink($file1);
        }

        $this->assertSame(5, $summary1['saved']);
        $this->assertSame(0, $summary1['duplicate']);
        $this->assertSame(5, WoLog::count());

        $rows1to10 = array_merge($rows1to5, [
            ['2026-10-06', 'PK-LKF', 'CGK', 'WO', 'WO-CUM-06', 'TASK DAY 6', 'Closed'],
            ['2026-10-07', 'PK-LKG', 'CGK', 'WO', 'WO-CUM-07', 'TASK DAY 7', 'Closed'],
            ['2026-10-08', 'PK-LKH', 'CGK', 'WO', 'WO-CUM-08', 'TASK DAY 8', 'Closed'],
            ['2026-10-09', 'PK-LKI', 'CGK', 'WO', 'WO-CUM-09', 'TASK DAY 9', 'Closed'],
            ['2026-10-10', 'PK-LKJ', 'CGK', 'WO', 'WO-CUM-10', 'TASK DAY 10', 'Closed'],
        ]);

        $file2 = $this->writeDailyReportWorkbook(['DAILY REPORT' => $rows1to10]);
        try {
            $summary2 = DailyReportImport::importFile($file2, 'xlsx');
        } finally {
            @unlink($file2);
        }

        $this->assertSame(5, $summary2['saved']);
        $this->assertSame(5, $summary2['unchanged']);
        $this->assertSame(0, $summary2['duplicate']);
        $this->assertSame(10, WoLog::count());
        $this->assertSame(0, SheetSyncLog::where('direction', 'import')->where('event', 'duplicate')->count());
    }

    public function test_same_doc_reimported_on_different_date_is_flagged_as_double_for_unplanned_and_dja(): void
    {
        $dja = DailyJobAssignment::create([
            'task_id' => 'WO-DJA-DBL-02',
            'date' => '2026-10-02',
            'aircraft_registration' => 'PK-LKA',
            'job_type' => 'R01/WO',
            'station' => 'CGK',
            'description' => 'SEAT REPAIR',
        ]);

        $fileDay2 = $this->writeDailyReportWorkbook([
            'DAILY REPORT' => [
                ['DATE', 'AC REG', 'STA', 'DOC TYPE', 'NO. DOC', 'ACTION TAKEN / REASON', 'STATUS'],
                ['2026-10-02', 'PK-LKA', 'CGK', 'WO', 'WO-UNP-DBL-02', 'UNPLANNED WORK', 'Closed'],
                ['2026-10-02', 'PK-LKA', 'CGK', 'WO', 'WO-DJA-DBL-02', 'DJA WORK', 'Closed'],
            ],
        ]);
        try {
            $s1 = DailyReportImport::importFile($fileDay2, 'xlsx');
        } finally {
            @unlink($fileDay2);
        }
        $this->assertSame(2, $s1['saved']);
        $this->assertSame($dja->id, WoLog::where('wo_number', 'WO-DJA-DBL-02')->value('dja_id'));

        // Day 15 / Day 30 re-imports same docs with a new date -> MUST flag as double
        $fileDay30 = $this->writeDailyReportWorkbook([
            'DAILY REPORT' => [
                ['DATE', 'AC REG', 'STA', 'DOC TYPE', 'NO. DOC', 'ACTION TAKEN / REASON', 'STATUS'],
                ['2026-10-15', 'PK-LKA', 'CGK', 'WO', 'WO-UNP-DBL-02', 'UNPLANNED WORK', 'Closed'],
                ['2026-10-30', 'PK-LKA', 'CGK', 'WO', 'WO-DJA-DBL-02', 'DJA WORK', 'Closed'],
            ],
        ]);
        try {
            $s2 = DailyReportImport::importFile($fileDay30, 'xlsx');
        } finally {
            @unlink($fileDay30);
        }

        $this->assertSame(0, $s2['saved']);
        $this->assertSame(2, $s2['duplicate']);
        $this->assertSame(1, WoLog::where('wo_number', 'WO-UNP-DBL-02')->count());
        $this->assertSame(1, WoLog::where('wo_number', 'WO-DJA-DBL-02')->count());
        $this->assertSame(2, SheetSyncLog::where('direction', 'import')->where('event', 'duplicate')->count());
    }

    public function test_non_cumulative_import_for_day_30_with_stray_day_2_row_flags_day_2_row_as_double(): void
    {
        $file1to5 = $this->writeDailyReportWorkbook([
            'DAILY REPORT' => [
                ['DATE', 'AC REG', 'STA', 'DOC TYPE', 'NO. DOC', 'ACTION TAKEN / REASON', 'STATUS'],
                ['2026-10-01', 'PK-LKA', 'CGK', 'WO', 'WO-HIST-01', 'DAY 1', 'Closed'],
                ['2026-10-02', 'PK-LKA', 'CGK', 'WO', 'WO-HIST-02', 'DAY 2', 'Closed'],
                ['2026-10-03', 'PK-LKA', 'CGK', 'WO', 'WO-HIST-03', 'DAY 3', 'Closed'],
                ['2026-10-04', 'PK-LKA', 'CGK', 'WO', 'WO-HIST-04', 'DAY 4', 'Closed'],
                ['2026-10-05', 'PK-LKA', 'CGK', 'WO', 'WO-HIST-05', 'DAY 5', 'Closed'],
            ],
        ]);
        try {
            DailyReportImport::importFile($file1to5, 'xlsx');
        } finally {
            @unlink($file1to5);
        }
        $this->assertSame(5, WoLog::count());

        // Import ONLY day 30, but a stray row from Oct 2 is inside the file
        $fileDay30WithStray = $this->writeDailyReportWorkbook([
            'DAILY REPORT' => [
                ['DATE', 'AC REG', 'STA', 'DOC TYPE', 'NO. DOC', 'ACTION TAKEN / REASON', 'STATUS'],
                ['2026-10-02', 'PK-LKA', 'CGK', 'WO', 'WO-HIST-02', 'STRAY DAY 2', 'Closed'],
                ['2026-10-30', 'PK-LKB', 'CGK', 'WO', 'WO-DAY30-NEW', 'DAY 30 WORK', 'Closed'],
            ],
        ]);
        try {
            $summary = DailyReportImport::importFile($fileDay30WithStray, 'xlsx');
        } finally {
            @unlink($fileDay30WithStray);
        }

        $this->assertSame(1, $summary['saved']);
        $this->assertSame(1, $summary['duplicate']);
        $this->assertSame(0, $summary['unchanged']);
        $this->assertSame(6, WoLog::count());
        $this->assertSame(1, SheetSyncLog::where('direction', 'import')->where('event', 'duplicate')->where('doc_no', 'WO-HIST-02')->count());
    }

    public function test_same_doc_appearing_twice_inside_same_import_file_flags_second_as_double(): void
    {
        $file = $this->writeDailyReportWorkbook([
            'DAILY REPORT' => [
                ['DATE', 'AC REG', 'STA', 'DOC TYPE', 'NO. DOC', 'ACTION TAKEN / REASON', 'STATUS'],
                ['2026-10-10', 'PK-LKA', 'CGK', 'WO', 'WO-SAME-FILE-1', 'FIRST ENTRY', 'Closed'],
                ['2026-10-10', 'PK-LKA', 'CGK', 'WO', 'WO-SAME-FILE-1', 'DUPLICATE ENTRY', 'Closed'],
            ],
        ]);
        try {
            $summary = DailyReportImport::importFile($file, 'xlsx');
        } finally {
            @unlink($file);
        }

        $this->assertSame(1, $summary['saved']);
        $this->assertSame(1, $summary['duplicate']);
        $this->assertSame(1, WoLog::where('wo_number', 'WO-SAME-FILE-1')->count());
        $this->assertSame(1, SheetSyncLog::where('direction', 'import')->where('event', 'duplicate')->where('doc_no', 'WO-SAME-FILE-1')->count());
    }

    /**
     * @param  array<string, array<int, array<int, mixed>>>  $sheets
     */
    private function writeDailyReportWorkbook(array $sheets): string
    {
        $book = new Spreadsheet;
        $first = true;
        foreach ($sheets as $title => $rows) {
            $ws = $first ? $book->getActiveSheet() : $book->createSheet();
            $first = false;
            $ws->setTitle($title);
            $ws->fromArray($rows, null, 'A1');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'dr_imp_').'.xlsx';
        (new Xlsx($book))->save($tmpFile);

        return $tmpFile;
    }
}
