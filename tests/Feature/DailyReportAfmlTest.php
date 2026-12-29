<?php

namespace Tests\Feature;

use App\Exports\DailyReportDayExport;
use App\Exports\PaintingDailyReportDayExport;
use App\Helpers\RoleHelper;
use App\Livewire\Modules\CmlLog\Index as CmlLogIndex;
use App\Livewire\Modules\DailyReport\Index as DailyReportIndex;
use App\Livewire\Modules\Painting\DailyReport as PaintingDailyReport;
use App\Livewire\Modules\Reporting\Index as ReportingIndex;
use App\Models\Airport;
use App\Models\CmlLog;
use App\Models\Division;
use App\Models\Employee;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Services\Painting\PaintingReportImporter;
use App\Services\Reporting\ReportingStationStatusService;
use App\Support\CmlKind;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DailyReportAfmlTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => RoleHelper::SUPER_ADMIN, 'guard_name' => 'web']);
        foreach (['menu.production', 'menu.painting', 'menu.cleaning', 'menu.cabin.cml', 'kpi.view'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
        $role->syncPermissions(Permission::all());

        $user = User::factory()->create([
            'status' => 'Aktif',
            'is_default_password' => false,
            'station' => 'CGK',
        ]);
        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  array<string, array<int, array<int, mixed>>>  $sheets
     */
    private function makeUploadedXlsx(string $filename, array $sheets): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $first = true;
        foreach ($sheets as $title => $rows) {
            $ws = $first ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $first = false;
            $ws->setTitle($title);
            $ws->fromArray($rows, null, 'A1');
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'afml_test_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);
        $content = (string) file_get_contents($tmpPath);
        @unlink($tmpPath);

        return UploadedFile::fake()->createWithContent($filename, $content);
    }

    private function loadWorkbookFromExport(object $export): Spreadsheet
    {
        $binary = Excel::raw($export, ExcelFormat::XLSX);
        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'afml_export_'.uniqid('', true).'.xlsx';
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

    public function test_cbm_manual_afml_entry_isolated_from_cml_and_visible_in_daily_report_afml_summary_and_feedback(): void
    {
        $admin = $this->createSuperAdmin();
        $date = '2026-11-20';

        Airport::create(['kode' => 'CGK', 'nama' => 'Soekarno-Hatta', 'kota' => 'Tangerang', 'status' => 'Aktif']);
        Airport::create(['kode' => 'SUB', 'nama' => 'Juanda', 'kota' => 'Surabaya', 'status' => 'Aktif']);

        $divCabin = Division::create(['name' => 'Cabin', 'status' => 'Aktif']);
        Employee::create(['nik' => 'CBM-A1', 'name' => 'Tech CGK', 'division_id' => $divCabin->id, 'station' => 'CGK', 'status' => 'Aktif']);
        Employee::create(['nik' => 'CBM-A2', 'name' => 'Tech SUB', 'division_id' => $divCabin->id, 'station' => 'SUB', 'status' => 'Aktif']);

        // 1. Submit manual AFML & CML via Reporting Hub
        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->set('activeDivision', 'cbm')
            ->set('reportDate', $date)
            ->set('reportType', 'afml')
            ->set('aircraftRegistration', 'PK-WFG')
            ->set('docNumber', 'AFML-CBM-01')
            ->set('station', 'CGK')
            ->set('category', 'AFML CABIN')
            ->set('manHour', 1.5)
            ->set('description', 'Secured overhead bin latch 04A')
            ->call('submitReport')
            ->assertHasNoErrors()
            ->set('reportType', 'cml')
            ->set('cmlDocType', 'CML')
            ->set('aircraftRegistration', 'PK-LQP')
            ->set('docNumber', 'CML-CBM-01')
            ->set('station', 'CGK')
            ->set('description', 'Replaced reading light 12A')
            ->call('submitReport')
            ->assertHasNoErrors();

        $afml = CmlLog::where('no_doc', 'AFML-CBM-01')->firstOrFail();
        $this->assertSame('AFML', $afml->doc_type);
        $this->assertSame(CmlKind::AFML, $afml->kind);
        $this->assertTrue($afml->isAfml());

        $cml = CmlLog::where('no_doc', 'CML-CBM-01')->firstOrFail();
        $this->assertSame('CML', $cml->doc_type);
        $this->assertSame(CmlKind::CML, $cml->kind);
        $this->assertFalse($cml->isAfml());

        // 2. ReportingStationStatusService marks CGK green with separate afml & cml counts
        $status = app(ReportingStationStatusService::class)->statusForDivision('cbm', $date);
        $byCode = collect($status['stations'])->keyBy('code');
        $this->assertTrue($byCode['CGK']['has_data']);
        $this->assertSame(1, $byCode['CGK']['breakdown']['afml']);
        $this->assertSame(1, $byCode['CGK']['breakdown']['cml']);
        $this->assertSame(2, $byCode['CGK']['breakdown']['total']);
        $this->assertFalse($byCode['SUB']['has_data']);

        // 3. Daily Report CBM tabs isolate AFML vs CML & DBI
        Livewire::actingAs($admin)
            ->test(DailyReportIndex::class)
            ->set('dateFilter', $date)
            ->call('setTab', 'afml')
            ->assertSee('AFML-CBM-01')
            ->assertDontSee('CML-CBM-01')
            ->call('setTab', 'cml')
            ->assertSee('CML-CBM-01')
            ->assertDontSee('AFML-CBM-01')
            ->call('setCmlKindFilter', 'all')
            ->assertSee('CML-CBM-01')
            ->assertDontSee('AFML-CBM-01')
            ->call('setTab', 'summary')
            ->assertSee('Total AFML')
            ->assertSee('TOTAL AFML')
            ->assertViewHas('logs', function (array $logs): bool {
                return ($logs['CGK']['AFML'] ?? 0) === 1
                    && ($logs['CGK']['CML'] ?? 0) === 1
                    && ($logs['CGK']['TOTAL'] ?? 0) === 2;
            })
            ->call('setTab', 'station-feedback')
            ->set('feedbackDate', $date)
            ->assertViewHas('logs', function (array $feedback): bool {
                $cgk = collect($feedback['rows'] ?? [])->firstWhere('code', 'CGK');

                return is_array($cgk)
                    && $cgk['is_submitted'] === true
                    && $cgk['afml'] === 1
                    && $cgk['cml'] === 1
                    && $cgk['total'] === 2;
            });

        // 4. DailyReportDayExport keeps AFML in dedicated sheet and Summary CBM TOTAL AFML column
        $spreadsheet = $this->loadWorkbookFromExport(new DailyReportDayExport($date));
        $summarySheet = $spreadsheet->getSheetByName('Summary CBM');
        $this->assertNotNull($summarySheet);
        $this->assertSame(
            ['NO', 'STATION', 'TOTAL WO', 'TOTAL DMI', 'TOTAL NSRDI', 'TOTAL CML', 'TOTAL DBI', 'TOTAL AFML', 'GRAND TOTAL'],
            $this->readHeaderRow($summarySheet, 9)
        );
        $this->assertSame(1, (int) $summarySheet->getCell('F2')->getValue()); // CGK CML
        $this->assertSame(1, (int) $summarySheet->getCell('H2')->getValue()); // CGK AFML
        $this->assertSame(2, (int) $summarySheet->getCell('I2')->getValue()); // CGK GRAND TOTAL

        $cmlSheet = $spreadsheet->getSheetByName('CML - Detail');
        $this->assertNotNull($cmlSheet);
        $this->assertSame('CML-CBM-01', (string) $cmlSheet->getCell('K2')->getValue());
        $this->assertSame(2, $cmlSheet->getHighestRow());

        $afmlSheet = $spreadsheet->getSheetByName('AFML - Detail');
        $this->assertNotNull($afmlSheet);
        $this->assertSame('AFML-CBM-01', (string) $afmlSheet->getCell('K2')->getValue());
        $this->assertSame(2, $afmlSheet->getHighestRow());
    }

    public function test_cbm_excel_import_routes_afml_sheet_and_doc_type_while_preserving_cml_transfer_description(): void
    {
        $admin = $this->createSuperAdmin();
        $date = '2026-11-21';

        $xlsxFile = $this->makeUploadedXlsx('cbm_afml_import.xlsx', [
            'AFML' => [
                ['DATE', 'A/C REG', 'STA', 'NO. DOC', 'ACTION TAKEN / REASON', 'STATUS'],
                [$date, 'PK-WFA', 'CGK', 'AFML-SHT-01', 'REPAIRED SEAT BELT BUCKLE 02A', 'CLOSED'],
            ],
            'DAILY REPORT' => [
                ['DATE', 'A/C REG', 'STA', 'DOC TYPE', 'NO. DOC', 'ACTION TAKEN / REASON', 'STATUS'],
                [$date, 'PK-WFB', 'SUB', 'AFML', 'AFML-DR-02', 'FIXED LAVATORY DOOR LATCH', 'CLOSED'],
                [$date, 'PK-LQC', 'CGK', 'CML', 'CML-TR-03', 'PROBLEM TRANSFER TO AFML (WINDOW LIGHT)', 'CLOSED'],
            ],
        ]);

        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->set('activeDivision', 'cbm')
            ->set('reportDate', $date)
            ->set('cbmImportFile', $xlsxFile)
            ->call('importCbmExcel')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', '');

        $sheetAfml = CmlLog::where('no_doc', 'AFML-SHT-01')->firstOrFail();
        $this->assertSame('AFML', $sheetAfml->doc_type);
        $this->assertSame(CmlKind::AFML, $sheetAfml->kind);

        $dailyAfml = CmlLog::where('no_doc', 'AFML-DR-02')->firstOrFail();
        $this->assertSame('AFML', $dailyAfml->doc_type);
        $this->assertSame(CmlKind::AFML, $dailyAfml->kind);

        $cmlTransfer = CmlLog::where('no_doc', 'CML-TR-03')->firstOrFail();
        $this->assertSame('CML', $cmlTransfer->doc_type);
        $this->assertSame(CmlKind::CML, $cmlTransfer->kind);
        $this->assertFalse($cmlTransfer->isAfml());
    }

    public function test_painting_afml_manual_entry_excel_import_tab_summary_and_export(): void
    {
        $admin = $this->createSuperAdmin();
        $date = '2026-11-22';

        $divPainting = Division::create(['name' => 'Painting', 'status' => 'Aktif']);
        Employee::create(['nik' => 'PNT-A1', 'name' => 'Paint CGK', 'division_id' => $divPainting->id, 'station' => 'CGK', 'status' => 'Aktif']);
        Employee::create(['nik' => 'PNT-A2', 'name' => 'Paint SUB', 'division_id' => $divPainting->id, 'station' => 'SUB', 'status' => 'Aktif']);

        // 1. Manual AFML Painting entry via Reporting Hub
        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->call('setDivision', 'painting')
            ->set('reportDate', $date)
            ->set('paintingOperator', 'LION AIR')
            ->set('paintingAcType', 'B737-900ER')
            ->set('paintingAircraftRegistration', 'PK-LGP')
            ->set('paintingStation', 'CGK')
            ->set('paintingTaskType', 'UNSCHEDULE')
            ->set('paintingDocType', 'AFML')
            ->set('paintingDocNumber', 'AFML-PNT-01')
            ->set('paintingStatus', 'Closed')
            ->set('paintingDescription', 'RADOME PAINT PEEL OFF')
            ->set('paintingActionTaken', 'PERFORMED RADOME TOUCH UP')
            ->call('submitPaintingReport')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('nsrdi_logs', [
            'category' => 'PAINTING',
            'doc_type' => 'AFML',
            'nsrdi_number' => 'AFML-PNT-01',
            'act_station' => 'CGK',
            'status' => 'Closed',
        ]);

        // 2. Import Painting Excel with DOC TYPE = AFML, DOC TYPE = CML, and AFML NUMBER column alias
        $xlsxFile = $this->makeUploadedXlsx('painting_afml.xlsx', [
            'PAINTING REPORT' => [
                ['DATE', 'OPERATOR', 'AC TYPE', 'AC REG', 'STATION', 'SHIFT', 'TASK TYPE', 'DOC TYPE', 'DOC NUMBER', 'STATUS', 'DEFECT FINDING', 'ACTION TAKEN'],
                [$date, 'BATIK AIR', 'A320', 'PK-LAM', 'SUB', 'NIGHT', 'UNSCHEDULE', 'AFML', 'AFML-PNT-02', 'OPEN', 'NOSE CONE EROSION', 'WAITING CURING'],
                [$date, 'SUPER AIR JET', 'A320', 'PK-SGD', 'CGK', 'NIGHT', 'SCHEDULE', 'CML', 'CML-PNT-03', 'CLOSED', 'PLACARD EXIT DOOR', 'REPLACED PLACARD'],
            ],
        ]);

        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->call('setDivision', 'painting')
            ->set('reportDate', $date)
            ->set('paintingImportFile', $xlsxFile)
            ->call('importPaintingExcel')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', '');

        // Also test PaintingReportImporter with explicit AFML NUMBER header (no DOC TYPE column)
        $tmpCsv = tempnam(sys_get_temp_dir(), 'paint_afml_col_').'.csv';
        $fh = fopen($tmpCsv, 'wb');
        fputcsv($fh, ['DATE', 'OPERATOR', 'AC REG', 'STATION', 'NO AFML', 'STATUS', 'DEFECT FINDING', 'ACTION TAKEN']);
        fputcsv($fh, [$date, 'WINGS AIR', 'PK-WFG', 'CGK', 'AFML-PNT-04', 'CLOSED', 'WINGLET PAINT CHIP', 'TOUCH UP WINGLET']);
        fclose($fh);

        try {
            $stats = app(PaintingReportImporter::class)->import($tmpCsv, 'csv');
            $this->assertSame(1, $stats['imported']);
        } finally {
            @unlink($tmpCsv);
        }

        $importedAlias = NsrdiLog::where('nsrdi_number', 'AFML-PNT-04')->firstOrFail();
        $this->assertSame('AFML', $importedAlias->doc_type);
        $this->assertSame('PAINTING', $importedAlias->category);

        // 3. Daily Report Painting: AFML Painting tab & Summary
        Livewire::actingAs($admin)
            ->test(PaintingDailyReport::class)
            ->set('dateFilter', $date)
            ->call('setTab', 'afml-painting')
            ->assertSee('AFML-PNT-01')
            ->assertSee('AFML-PNT-02')
            ->assertSee('AFML-PNT-04')
            ->assertDontSee('CML-PNT-03')
            ->call('setTab', 'summary')
            ->assertSee('Total AFML Painting')
            ->assertViewHas('summaryData', function (array $summary): bool {
                $kh7 = collect($summary['byKorhub'] ?? [])->firstWhere('korhub', RoleHelper::KORHUB_7);
                $cgk = collect($summary['byStation'] ?? [])->firstWhere('station', 'CGK');
                $sub = collect($summary['byStation'] ?? [])->firstWhere('station', 'SUB');

                return $summary['total'] === 4
                    && $summary['afml'] === 3
                    && $summary['afmlClosed'] === 2
                    && $summary['afmlOpen'] === 1
                    && is_array($kh7) && ($kh7['afml'] ?? 0) === 3
                    && is_array($cgk) && ($cgk['afml'] ?? 0) === 2
                    && is_array($sub) && ($sub['afml'] ?? 0) === 1;
            });

        // 4. PaintingDailyReportDayExport has Summary Painting AFML column and AFML - Sheet1
        $spreadsheet = $this->loadWorkbookFromExport(new PaintingDailyReportDayExport($date));
        $summarySheet = $spreadsheet->getSheetByName('Summary Painting');
        $this->assertNotNull($summarySheet);
        $this->assertSame(
            ['KORHUB', 'STATION', 'TOTAL', 'SCHEDULE', 'UNSCHEDULE', 'AFML', 'CLOSED', 'OPEN', '% CLOSED'],
            $this->readHeaderRow($summarySheet, 9)
        );
        $lastRow = $summarySheet->getHighestRow();
        $this->assertSame('TOTAL OVERALL', (string) $summarySheet->getCell("A{$lastRow}")->getValue());
        $this->assertSame(4, (int) $summarySheet->getCell("C{$lastRow}")->getValue());
        $this->assertSame(3, (int) $summarySheet->getCell("F{$lastRow}")->getValue());

        $afmlSheet = $spreadsheet->getSheetByName('AFML - Sheet1');
        $this->assertNotNull($afmlSheet);
        $this->assertSame(4, $afmlSheet->getHighestRow()); // header + 3 AFML rows
        $afmlDocNumbers = [
            (string) $afmlSheet->getCell('K2')->getValue(),
            (string) $afmlSheet->getCell('K3')->getValue(),
            (string) $afmlSheet->getCell('K4')->getValue(),
        ];
        $this->assertEqualsCanonicalizing(['AFML-PNT-01', 'AFML-PNT-02', 'AFML-PNT-04'], $afmlDocNumbers);
        $this->assertNotContains('CML-PNT-03', $afmlDocNumbers);
    }

    public function test_cml_kind_sync_backfills_legacy_afml_rows_and_cml_module_tab_stays_isolated(): void
    {
        $admin = $this->createSuperAdmin();

        DB::table('cml_logs')->insert([
            [
                'date' => '2026-11-18',
                'aircraft_registration' => 'PK-WFA',
                'station' => 'CGK',
                'doc_type' => 'AFML',
                'task_type' => 'UNROUTINE',
                'kind' => 'CML',
                'no_doc' => 'AFML-LEGACY-1',
                'description' => 'Overhead bin door misaligned',
                'status' => 'Closed',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'date' => '2026-11-18',
                'aircraft_registration' => 'PK-LQB',
                'station' => 'CGK',
                'doc_type' => 'CML',
                'task_type' => 'CML DEFECT',
                'kind' => 'CML',
                'no_doc' => 'CML-KEEP-1',
                'description' => 'PROBLEM TRANSFER TO AFML (READING LIGHT)',
                'status' => 'Closed',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        CmlKind::sync();

        $legacyAfml = CmlLog::where('no_doc', 'AFML-LEGACY-1')->firstOrFail();
        $this->assertSame(CmlKind::AFML, $legacyAfml->kind);

        $keptCml = CmlLog::where('no_doc', 'CML-KEEP-1')->firstOrFail();
        $this->assertSame(CmlKind::CML, $keptCml->kind);

        Livewire::actingAs($admin)
            ->test(CmlLogIndex::class)
            ->set('dateStart', '2026-11-01')
            ->set('dateEnd', '2026-11-30')
            ->call('setTab', 'all')
            ->assertSee('CML-KEEP-1')
            ->assertDontSee('AFML-LEGACY-1')
            ->call('setTab', 'afml')
            ->assertSee('AFML-LEGACY-1')
            ->assertDontSee('CML-KEEP-1')
            ->set('selectedLogs', [(string) $legacyAfml->id])
            ->call('moveSelectedToKind', CmlKind::CML);

        $moved = $legacyAfml->fresh();
        $this->assertSame(CmlKind::CML, $moved->kind);
        $this->assertSame('CML', $moved->doc_type);
        $this->assertFalse($moved->isAfml());
    }
}
