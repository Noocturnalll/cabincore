<?php

namespace Tests\Feature;

use App\Exports\AircraftCleaningExport;
use App\Exports\DailyReportDayExport;
use App\Exports\DailyReportExport;
use App\Exports\PaintingDailyReportDayExport;
use App\Exports\PaintingDailyReportExport;
use App\Helpers\RoleHelper;
use App\Livewire\Modules\DailyReport\Index as DailyReportPage;
use App\Models\AircraftCleaning;
use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Painting\PaintingReportImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DailyReportMatureExportsTest extends TestCase
{
    use RefreshDatabase;

    private function loadWorkbookFromExport(object $export): Spreadsheet
    {
        $binary = Excel::raw($export, ExcelFormat::XLSX);
        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cbm_export_'.uniqid('', true).'.xlsx';
        file_put_contents($tmpPath, $binary);

        try {
            return IOFactory::load($tmpPath);
        } finally {
            @unlink($tmpPath);
        }
    }

    /** @return array<int, string> */
    private function readHeaderRow($sheet, int $colCount): array
    {
        $headers = [];
        for ($i = 1; $i <= $colCount; $i++) {
            $col = Coordinate::stringFromColumnIndex($i);
            $headers[] = (string) $sheet->getCell("{$col}1")->getValue();
        }

        return $headers;
    }

    public function test_cbm_daily_report_export_has_exact_ui_headers_active_date_rows_and_mature_table_styling(): void
    {
        $activeDate = now()->format('Y-m-d');

        $djaWo = DailyJobAssignment::create([
            'task_id' => 'WO-ACT-1',
            'date' => $activeDate,
            'job_type' => 'R01/WO',
            'aircraft_registration' => 'PK-LQP',
            'description' => 'SEAT 14A RECLINE',
            'station' => 'CGK',
        ]);
        WoLog::create([
            'dja_id' => $djaWo->id,
            'wo_number' => 'WO-9001',
            'work_group' => 'CBM',
            'aircraft_registration' => 'PK-LQP',
            'wo_category' => 'CABIN',
            'description' => 'REPLACE SEAT ACTUATOR',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'operator' => 'LION AIR',
            'type' => 'B737',
            'status' => 'Closed',
            'date' => $activeDate,
            'plan_date' => $activeDate,
            'close_date' => $activeDate,
            'is_submitted' => true,
        ]);

        $djaDmi = DailyJobAssignment::create([
            'task_id' => 'DMI-ACT-1',
            'date' => $activeDate,
            'job_type' => 'DMI',
            'aircraft_registration' => 'PK-LQZ',
            'description' => 'BIN LATCH',
            'station' => 'SUB',
        ]);
        DmiLog::create([
            'dja_id' => $djaDmi->id,
            'dmi_number' => 'DMI-404',
            'aircraft_registration' => 'PK-LQZ',
            'description' => 'OVERHEAD BIN LATCH',
            'plan_station' => 'SUB',
            'act_station' => 'SUB',
            'status' => 'Open',
            'date' => $activeDate,
            'is_submitted' => true,
        ]);

        NsrdiLog::create([
            'nsrdi_number' => 'NSR-77',
            'aircraft_registration' => 'PK-LQM',
            'description' => 'CARPET TEAR AISLE',
            'category' => 'CBM',
            'plan_station' => 'KNO',
            'act_station' => 'KNO',
            'plan_date' => $activeDate,
            'report_date' => $activeDate,
            'status' => 'Closed',
            'is_submitted' => true,
        ]);

        CmlLog::create([
            'date' => $activeDate,
            'kind' => 'CML',
            'operator' => 'LION AIR',
            'ac_type' => 'B737',
            'aircraft_registration' => 'PK-LQP',
            'ac_status' => 'RON',
            'station' => 'CGK',
            'shift' => 'NIGHT',
            'task_type' => 'TRANSIT',
            'doc_type' => 'CML',
            'status' => 'Closed',
            'no_doc' => 'CML-01',
            'description' => 'REPLACED READING LIGHT',
            'start_perform' => '21:00',
            'finish_perform' => '22:00',
            'mp1' => '8001',
            'man_power' => 1,
            'individual_mhrs' => 1.0,
            'man_hour' => 1.0,
        ]);

        CmlLog::create([
            'date' => $activeDate,
            'kind' => 'DBI',
            'operator' => 'BATIK AIR',
            'ac_type' => 'A320',
            'aircraft_registration' => 'PK-LAM',
            'ac_status' => 'RON',
            'station' => 'CGK',
            'shift' => 'NIGHT',
            'task_type' => 'DBI',
            'doc_type' => 'DBI',
            'status' => 'Closed',
            'no_doc' => 'DBI-02',
            'description' => 'DEEP CABIN BEAUTIFICATION',
        ]);

        CmlLog::create([
            'date' => $activeDate,
            'kind' => 'AFML',
            'operator' => 'WINGS AIR',
            'ac_type' => 'ATR72',
            'aircraft_registration' => 'PK-WFG',
            'ac_status' => 'RON',
            'station' => 'CGK',
            'shift' => 'NIGHT',
            'task_type' => 'AFML',
            'doc_type' => 'AFML',
            'status' => 'Closed',
            'no_doc' => 'AFML-03',
            'description' => 'SECURED OVERHEAD BIN HINGE',
        ]);

        $spreadsheet = $this->loadWorkbookFromExport(new DailyReportDayExport($activeDate));

        // 1. Summary CBM sheet
        $summarySheet = $spreadsheet->getSheetByName('Summary CBM');
        $this->assertNotNull($summarySheet);
        $this->assertSame(
            ['NO', 'STATION', 'TOTAL WO', 'TOTAL DMI', 'TOTAL NSRDI', 'TOTAL CML', 'TOTAL DBI', 'TOTAL AFML', 'GRAND TOTAL'],
            $this->readHeaderRow($summarySheet, 9)
        );
        $this->assertSame('TOTAL OVERALL', (string) $summarySheet->getCell('B5')->getValue());
        $this->assertSame(1, (int) $summarySheet->getCell('H5')->getValue());
        $this->assertSame(6, (int) $summarySheet->getCell('I5')->getValue());
        $this->assertSame('1E3A8A', $summarySheet->getStyle('A1')->getFill()->getStartColor()->getRGB());
        $this->assertSame('A2', $summarySheet->getFreezePane());

        // 2. Active-date WO detail sheet has exact 29 DJA-ordered UI headers + row data + styling
        $woSheet = $spreadsheet->getSheetByName('DJA WO - Detail');
        $this->assertNotNull($woSheet);
        $this->assertCount(29, DailyReportExport::WO_HEADINGS);
        $this->assertSame(DailyReportExport::WO_HEADINGS, $this->readHeaderRow($woSheet, count(DailyReportExport::WO_HEADINGS)));
        $this->assertSame('WO-9001', (string) $woSheet->getCell('D2')->getValue());
        $this->assertSame('REPLACE SEAT ACTUATOR', (string) $woSheet->getCell('F2')->getValue());
        $this->assertSame(Fill::FILL_SOLID, $woSheet->getStyle('A1')->getFill()->getFillType());
        $this->assertSame('1E3A8A', $woSheet->getStyle('A1')->getFill()->getStartColor()->getRGB());
        $this->assertSame(Border::BORDER_THIN, $woSheet->getStyle('A2')->getBorders()->getBottom()->getBorderStyle());
        $this->assertSame('DCFCE7', $woSheet->getStyle('X2')->getFill()->getStartColor()->getRGB());
        $this->assertSame('A1:AC2', $woSheet->getAutoFilter()->getRange());
        $this->assertSame('A2', $woSheet->getFreezePane());

        // 2b. Daily Report CBM Livewire WO tab renders the exact 29 DJA WO headers in order
        Role::findOrCreate(RoleHelper::SUPER_ADMIN, 'web');
        $admin = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);
        $woHtml = Livewire::actingAs($admin)
            ->test(DailyReportPage::class)
            ->call('setTab', 'wo')
            ->html();
        $expectedHeadingsHtml = implode('', array_map(
            static fn (string $h): string => '<th>'.e($h).'</th>',
            DailyReportExport::WO_HEADINGS
        ));
        $normalizedWoHtml = preg_replace('/\s+/', '', $woHtml);
        $this->assertStringContainsString(preg_replace('/\s+/', '', $expectedHeadingsHtml), (string) $normalizedWoHtml);

        // 3. DMI Detail
        $dmiSheet = $spreadsheet->getSheetByName('DJA DMI - Detail');
        $this->assertNotNull($dmiSheet);
        $this->assertSame(DailyReportExport::DMI_HEADINGS, $this->readHeaderRow($dmiSheet, count(DailyReportExport::DMI_HEADINGS)));
        $this->assertSame('DMI-404', (string) $dmiSheet->getCell('E2')->getValue());
        $this->assertSame('FEE2E2', $dmiSheet->getStyle('I2')->getFill()->getStartColor()->getRGB());

        // 4. NSRDI Detail
        $nsrdiSheet = $spreadsheet->getSheetByName('Unplanned NSRDI - Detail');
        $this->assertNotNull($nsrdiSheet);
        $this->assertSame(DailyReportExport::NSRDI_HEADINGS, $this->readHeaderRow($nsrdiSheet, count(DailyReportExport::NSRDI_HEADINGS)));
        $this->assertSame('NSR-77', (string) $nsrdiSheet->getCell('D2')->getValue());

        // 5. CML, DBI & AFML Detail (AFML kept isolated from CML)
        $cmlSheet = $spreadsheet->getSheetByName('CML - Detail');
        $this->assertNotNull($cmlSheet);
        $this->assertSame(DailyReportExport::CML_DBI_HEADINGS, $this->readHeaderRow($cmlSheet, count(DailyReportExport::CML_DBI_HEADINGS)));
        $this->assertSame('CML-01', (string) $cmlSheet->getCell('K2')->getValue());
        $this->assertSame(2, $cmlSheet->getHighestRow());

        $dbiSheet = $spreadsheet->getSheetByName('DBI - Detail');
        $this->assertNotNull($dbiSheet);
        $this->assertSame(DailyReportExport::CML_DBI_HEADINGS, $this->readHeaderRow($dbiSheet, count(DailyReportExport::CML_DBI_HEADINGS)));
        $this->assertSame('DBI-02', (string) $dbiSheet->getCell('K2')->getValue());

        $afmlSheet = $spreadsheet->getSheetByName('AFML - Detail');
        $this->assertNotNull($afmlSheet);
        $this->assertSame(DailyReportExport::CML_DBI_HEADINGS, $this->readHeaderRow($afmlSheet, count(DailyReportExport::CML_DBI_HEADINGS)));
        $this->assertSame('AFML-03', (string) $afmlSheet->getCell('K2')->getValue());
        $this->assertSame(2, $afmlSheet->getHighestRow());
    }

    public function test_aiec_daily_report_export_includes_summary_all_sta_fixed_pivot_and_formatted_detail(): void
    {
        $date = '2026-11-24';

        AircraftCleaning::create([
            'date' => $date,
            'operator' => 'BATIK AIR',
            'aircraft_type' => 'A320',
            'aircraft_registration' => 'PK-LAZ',
            'ac_status' => 'RON',
            'station' => 'CGK',
            'shift' => 'Night',
            'task_type' => 'DCI',
            'doc_type' => 'CML',
            'status' => 'Closed',
            'ref_no' => 'AIEC-01',
            'type' => 'DCI',
            'start_at' => $date.' 21:00:00',
            'end_at' => $date.' 22:30:00',
            'mp_1' => '81001',
            'man_power' => 4,
            'individual_mhrs' => 1.5,
            'man_hour' => 6.0,
        ]);

        $export = new AircraftCleaningExport(
            dateFilter: $date,
            dailyStaStartDate: $date,
            dailyStaEndDate: $date,
            includeDailyAllStaSheet: true,
        );
        $spreadsheet = $this->loadWorkbookFromExport($export);

        $summarySheet = $spreadsheet->getSheetByName('Daily Report All STA');
        $this->assertNotNull($summarySheet);
        $this->assertSame(AircraftCleaningExport::SUMMARY_STA_HEADINGS, $this->readHeaderRow($summarySheet, 13));
        $lastRow = $summarySheet->getHighestRow();
        $this->assertSame('GRAND TOTAL', (string) $summarySheet->getCell("A{$lastRow}")->getValue());
        $this->assertSame('E2E8F0', $summarySheet->getStyle("A{$lastRow}")->getFill()->getStartColor()->getRGB());

        // Pivot Rekapitulasi now counts DCI (previously broken because of 'type' vs 'cleaning_type')
        $pivotSheet = $spreadsheet->getSheetByName('Pivot Rekapitulasi');
        $this->assertNotNull($pivotSheet);
        $pivotRows = $pivotSheet->toArray();
        $cgkMatrixRow = collect($pivotRows)->first(fn ($row) => ($row[0] ?? null) === 'CGK');
        $this->assertNotNull($cgkMatrixRow);
        $this->assertSame(1, (int) ($cgkMatrixRow[1] ?? 0));

        $detailSheet = $spreadsheet->getSheetByName('Data Detail Cleaning');
        $this->assertNotNull($detailSheet);
        $this->assertSame(AircraftCleaningExport::HEADINGS, $this->readHeaderRow($detailSheet, 32));
        $this->assertSame('1E3A8A', $detailSheet->getStyle('A1')->getFill()->getStartColor()->getRGB());
        $this->assertSame('A2', $detailSheet->getFreezePane());
        $this->assertSame('A1:AF2', $detailSheet->getAutoFilter()->getRange());
    }

    public function test_painting_export_matches_excel_headers_styles_and_roundtrips_cleanly(): void
    {
        NsrdiLog::create([
            'external_row_id' => 501,
            'plan_date' => '2026-11-24',
            'report_date' => '2026-11-24',
            'operator_name' => 'BATIK AIR',
            'aoc' => 'ID',
            'type' => 'A320',
            'aircraft_registration' => 'PK-LAM',
            'ac_status' => 'RON',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'shift' => 'NIGHT',
            'task_type' => 'UNSCHEDULE',
            'doc_type' => 'CML',
            'nsrdi_number' => 'C158210',
            'status' => 'Closed',
            'description' => 'LH LOWER WING PAINT PEEL OFF',
            'action_taken' => 'PERFORM REPAINT LH LOWER WING',
            'start_time' => '21:00',
            'finish_time' => '23:30',
            'mp_1' => '83102118',
            'category' => 'PAINTING',
            'import_source' => 'painting_report',
            'is_submitted' => true,
        ]);

        $dayExport = new PaintingDailyReportDayExport('2026-11-24');
        $spreadsheet = $this->loadWorkbookFromExport($dayExport);

        $summarySheet = $spreadsheet->getSheetByName('Summary Painting');
        $this->assertNotNull($summarySheet);
        $this->assertSame(
            ['KORHUB', 'STATION', 'TOTAL', 'SCHEDULE', 'UNSCHEDULE', 'AFML', 'CLOSED', 'OPEN', '% CLOSED'],
            $this->readHeaderRow($summarySheet, 9)
        );
        $this->assertSame('TOTAL OVERALL', (string) $summarySheet->getCell('A3')->getValue());

        $detailSheet = $spreadsheet->getSheetByName('All Report - Sheet1');
        $this->assertNotNull($detailSheet);
        $this->assertSame(PaintingDailyReportExport::HEADINGS, $this->readHeaderRow($detailSheet, 22));
        $this->assertSame('1E3A8A', $detailSheet->getStyle('A1')->getFill()->getStartColor()->getRGB());
        $this->assertSame('A1:V2', $detailSheet->getAutoFilter()->getRange());
        $this->assertSame('A2', $detailSheet->getFreezePane());
        $this->assertSame('DCFCE7', $detailSheet->getStyle('L2')->getFill()->getStartColor()->getRGB());

        // Round-trip re-import check on exported PaintingDetail file
        $binary = Excel::raw(new PaintingDailyReportExport(dateFilter: '2026-11-24'), ExcelFormat::XLSX);
        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cbm_paint_roundtrip_'.uniqid('', true).'.xlsx';
        file_put_contents($tmpPath, $binary);

        try {
            NsrdiLog::query()->delete();
            $stats = app(PaintingReportImporter::class)->import($tmpPath, 'xlsx');
            $this->assertSame(1, $stats['imported']);
            $reimported = NsrdiLog::where('category', 'PAINTING')->first();
            $this->assertNotNull($reimported);
            $this->assertSame('PK-LAM', $reimported->aircraft_registration);
            $this->assertSame('CGK', $reimported->act_station);
            $this->assertSame('Closed', $reimported->status);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_wo_daily_report_export_filters_by_task_card_and_task_card_description(): void
    {
        $date = '2026-11-24';

        \App\Models\WoLog::create([
            'date' => $date,
            'plan_date' => $date,
            'aircraft_registration' => 'PK-BKF',
            'wo_number' => 'WO-TC-1',
            'task_card' => '32-11-00-01',
            'task_card_description' => 'NOSE WHEEL STEERING CHECK',
            'description' => 'STEERING',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'operator' => 'BATIK AIR',
            'work_group' => 'CABIN',
            'status' => 'Open',
            'is_submitted' => true,
        ]);

        \App\Models\WoLog::create([
            'date' => $date,
            'plan_date' => $date,
            'aircraft_registration' => 'PK-BKG',
            'wo_number' => 'WO-TC-2',
            'task_card' => '25-20-00-02',
            'task_card_description' => 'OVERHEAD BIN LATCH REPLACE',
            'description' => 'BIN LATCH',
            'plan_station' => 'SUB',
            'act_station' => 'SUB',
            'operator' => 'BATIK AIR',
            'work_group' => 'CABIN',
            'status' => 'Open',
            'is_submitted' => true,
        ]);

        $tcSpreadsheet = $this->loadWorkbookFromExport(new DailyReportExport(
            search: '32-11-00',
            dateFilter: $date,
            activeTab: 'wo',
        ));
        $tcDetail = collect($tcSpreadsheet->getAllSheets())->first(fn ($sheet) => str_contains($sheet->getTitle(), 'Detail'));
        $this->assertNotNull($tcDetail);
        $this->assertSame('WO-TC-1', (string) $tcDetail->getCell('D2')->getValue());
        $this->assertSame(2, $tcDetail->getHighestRow());

        $descSpreadsheet = $this->loadWorkbookFromExport(new DailyReportExport(
            search: 'OVERHEAD BIN',
            dateFilter: $date,
            activeTab: 'wo',
        ));
        $descDetail = collect($descSpreadsheet->getAllSheets())->first(fn ($sheet) => str_contains($sheet->getTitle(), 'Detail'));
        $this->assertNotNull($descDetail);
        $this->assertSame('WO-TC-2', (string) $descDetail->getCell('D2')->getValue());
        $this->assertSame(2, $descDetail->getHighestRow());
    }
}

