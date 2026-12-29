<?php

namespace App\Imports;

use App\Imports\Sheets\DailyReportSheetImport;
use App\Models\NsrdiOverdue;
use App\Services\Nsrdi\NsrdiOverdueSync;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\SkipsUnknownSheets;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Row;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;

class DailyReportImport implements Import, SkipsUnknownSheets, WithMultipleSheets
{
    /**
     * Canonical uppercase sheet-name-to-importer-type map.
     *
     * @var array<string, string>
     */
    private const SHEET_TYPE_MAP = [
        'WO' => 'WO',
        'WO LOG' => 'WO',
        'DJA WO' => 'WO',
        'R01' => 'WO',
        'R01/WO' => 'WO',
        'WORK ORDER' => 'WO',

        'DMI CBM' => 'DMI',
        'DMI' => 'DMI',
        'DMI LOG' => 'DMI',
        'DJA DMI' => 'DMI',

        'DJA AOC NSRDIL R01' => 'NSRDI',
        'NSRDI' => 'NSRDI',
        'NSRDIL' => 'NSRDI',
        'DJA NSRDI' => 'NSRDI',
        'DJA NSRD' => 'NSRDI',
        'NSRDI LOG' => 'NSRDI',
        'AOC/NSRDI' => 'NSRDI',

        'UNPLANNED' => 'UNPLANNED',
        'UNPLAN' => 'UNPLANNED',
        'UNPLANNED WO' => 'UNPLANNED',
        'UNPLAN WO' => 'UNPLANNED',
        'UNPLANNED DMI' => 'UNPLANNED',
        'UNPLAN DMI' => 'UNPLANNED',
        'UNPLANED DMI' => 'UNPLANNED',
        'UNPLANNED NSRDI' => 'UNPLANNED',
        'UNPLAN NSRDI' => 'UNPLANNED',
        'UNPLANED NSRD' => 'UNPLANNED',

        'DAILY REPORT' => 'AUTO',
        'CML' => 'CML',
        'CML LOG' => 'CML',
        'CABIN LOG' => 'CML',

        'DBI' => 'DBI',
        'DAILY BEAUTIFICATION' => 'DBI',

        'AFML' => 'AFML',
        'AFML LOG' => 'AFML',
        'AFML CBM' => 'AFML',

        'ALL FINDING' => 'AUTO',
        'TEMPLATE DATA' => 'AUTO',
        'SHEET1' => 'AUTO',
        'SHEET 1' => 'AUTO',
        'DATABASE' => 'AUTO',
    ];

    /**
     * Import a CBM Excel/CSV workbook sheet by sheet with low memory overhead and full stats.
     *
     * @return array{saved: int, skipped: int, unchanged: int, open_held: int, duplicate: int, sheets: array<string, int>, dates: array<int, string>}
     */
    public static function importFile(string $filePath, ?string $extensionHint = null): array
    {
        $ext = strtolower(trim((string) ($extensionHint ?: pathinfo($filePath, PATHINFO_EXTENSION))));
        $summary = [
            'saved' => 0,
            'skipped' => 0,
            'unchanged' => 0,
            'open_held' => 0,
            'duplicate' => 0,
            'sheets' => [],
            'dates' => [],
        ];

        if ($ext === 'csv' || $ext === 'txt') {
            $reader = new Csv;
            $reader->setReadDataOnly(true);
            $book = $reader->load($filePath);
            $ws = $book->getActiveSheet();
            $batchDates = DailyReportSheetImport::scanWorksheetDates($ws);
            $importer = new DailyReportSheetImport('AUTO');
            $importer->setImportContextDates($batchDates);
            $sheetStats = DB::transaction(static function () use ($ws, $importer): array {
                foreach ($ws->getRowIterator() as $wsRow) {
                    $importer->onRow(new Row($wsRow));
                }

                return $importer->finish();
            });
            self::mergeSummary($summary, $ws->getTitle(), $sheetStats);
            $book->disconnectWorksheets();

            if (NsrdiOverdueSync::scopeOpen(NsrdiOverdue::query())->exists()) {
                app(NsrdiOverdueSync::class)->closeFromBank();
            }

            return $summary;
        }

        $sheetReader = IOFactory::createReaderForFile($filePath);
        $sheetReader->setReadDataOnly(true);
        $sheetNames = $sheetReader->listWorksheetNames($filePath);
        $mappedTargets = self::resolveMappedTargets($sheetNames);

        if ($mappedTargets === []) {
            return $summary;
        }

        if (method_exists($sheetReader, 'setLoadSheetsOnly')) {
            $sheetReader->setLoadSheetsOnly(array_column($mappedTargets, 0));
        }

        $book = $sheetReader->load($filePath);

        // Pre-scan workbook-wide dates across mapped sheets so cumulative vs stray-date overlap checks have full context
        $workbookDates = [];
        foreach ($mappedTargets as [$sheetName, $type]) {
            $scanWs = $book->getSheetByName($sheetName) ?? $book->getActiveSheet();
            foreach (DailyReportSheetImport::scanWorksheetDates($scanWs) as $d) {
                $workbookDates[$d] = true;
            }
        }
        $batchDates = array_keys($workbookDates);
        sort($batchDates);

        foreach ($mappedTargets as [$sheetName, $type]) {
            $ws = $book->getSheetByName($sheetName) ?? $book->getActiveSheet();
            $importer = new DailyReportSheetImport($type);
            $importer->setImportContextDates($batchDates);

            $sheetStats = DB::transaction(static function () use ($ws, $importer): array {
                foreach ($ws->getRowIterator() as $wsRow) {
                    $importer->onRow(new Row($wsRow));
                }

                return $importer->finish();
            });

            self::mergeSummary($summary, $sheetName, $sheetStats);
        }

        $book->disconnectWorksheets();
        unset($book, $sheetReader);

        sort($summary['dates']);

        if (NsrdiOverdueSync::scopeOpen(NsrdiOverdue::query())->exists()) {
            app(NsrdiOverdueSync::class)->closeFromBank();
        }

        return $summary;
    }

    /**
     * Inspect a CBM workbook once to determine which sheets will be imported and the workbook-wide date context.
     *
     * @return array{targets: array<int, array{0: string, 1: string}>, batch_dates: array<int, string>}
     */
    public static function inspectWorkbook(string $filePath, ?string $extensionHint = null): array
    {
        $ext = strtolower(trim((string) ($extensionHint ?: pathinfo($filePath, PATHINFO_EXTENSION))));

        if ($ext === 'csv' || $ext === 'txt') {
            $reader = new Csv;
            $reader->setReadDataOnly(true);
            $book = $reader->load($filePath);
            $ws = $book->getActiveSheet();
            $title = $ws->getTitle() ?: 'CSV';
            $batchDates = DailyReportSheetImport::scanWorksheetDates($ws);
            $book->disconnectWorksheets();
            unset($book, $reader);

            return [
                'targets' => [[$title, 'AUTO']],
                'batch_dates' => $batchDates,
            ];
        }

        $scanReader = IOFactory::createReaderForFile($filePath);
        $scanReader->setReadDataOnly(true);
        $sheetNames = $scanReader->listWorksheetNames($filePath);
        $mappedTargets = self::resolveMappedTargets($sheetNames);

        if ($mappedTargets === []) {
            return [
                'targets' => [],
                'batch_dates' => [],
            ];
        }

        if (method_exists($scanReader, 'setLoadSheetsOnly')) {
            $scanReader->setLoadSheetsOnly(array_column($mappedTargets, 0));
        }

        $scanBook = $scanReader->load($filePath);
        $workbookDates = [];
        foreach ($mappedTargets as [$sheetName, $type]) {
            $scanWs = $scanBook->getSheetByName($sheetName) ?? $scanBook->getActiveSheet();
            foreach (DailyReportSheetImport::scanWorksheetDates($scanWs) as $d) {
                $workbookDates[$d] = true;
            }
        }
        $scanBook->disconnectWorksheets();
        unset($scanBook, $scanReader);

        $batchDates = array_keys($workbookDates);
        sort($batchDates);

        return [
            'targets' => $mappedTargets,
            'batch_dates' => $batchDates,
        ];
    }

    /**
     * Import one specific worksheet of a CBM workbook inside its own transaction.
     *
     * @param  array<int, string>  $batchDates
     * @return array{read: int, skipped: int, saved: int, unchanged: int, open_held: int, duplicate: int, dates: array<int, string>, has_headers: bool}
     */
    public static function importSingleSheet(
        string $filePath,
        string $sheetName,
        string $type,
        array $batchDates = [],
        ?string $extensionHint = null,
    ): array {
        $ext = strtolower(trim((string) ($extensionHint ?: pathinfo($filePath, PATHINFO_EXTENSION))));

        if ($ext === 'csv' || $ext === 'txt') {
            $reader = new Csv;
            $reader->setReadDataOnly(true);
            $book = $reader->load($filePath);
            $ws = $book->getActiveSheet();
        } else {
            $reader = IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(true);
            if (method_exists($reader, 'setLoadSheetsOnly')) {
                $reader->setLoadSheetsOnly([$sheetName]);
            }
            $book = $reader->load($filePath);
            $ws = $book->getSheetByName($sheetName) ?? $book->getActiveSheet();
        }

        $importer = new DailyReportSheetImport($type);
        $importer->setImportContextDates($batchDates);

        $sheetStats = DB::transaction(static function () use ($ws, $importer): array {
            foreach ($ws->getRowIterator() as $wsRow) {
                $importer->onRow(new Row($wsRow));
            }

            return $importer->finish();
        });

        $book->disconnectWorksheets();
        unset($book, $reader);

        return $sheetStats;
    }

    /**
     * @param  array<int, string>  $sheetNames
     * @return array<int, array{0: string, 1: string}>
     */
    public static function resolveMappedTargets(array $sheetNames): array
    {
        $mappedTargets = [];
        foreach ($sheetNames as $sheetName) {
            $upper = strtoupper(trim($sheetName));
            if (isset(self::SHEET_TYPE_MAP[$upper])) {
                $mappedTargets[] = [$sheetName, self::SHEET_TYPE_MAP[$upper]];
            }
        }

        if ($mappedTargets === []) {
            foreach ($sheetNames as $sheetName) {
                if (self::shouldSkipGenericSheet($sheetName)) {
                    continue;
                }
                $mappedTargets[] = [$sheetName, 'AUTO'];
            }
        }

        return $mappedTargets;
    }

    public function sheets(): array
    {
        return [
            // WO
            'WO' => new DailyReportSheetImport('WO'),
            'WO LOG' => new DailyReportSheetImport('WO'),
            'DJA WO' => new DailyReportSheetImport('WO'),
            'R01' => new DailyReportSheetImport('WO'),
            'R01/WO' => new DailyReportSheetImport('WO'),
            'WORK ORDER' => new DailyReportSheetImport('WO'),

            // DMI
            'DMI CBM' => new DailyReportSheetImport('DMI'),
            'DMI' => new DailyReportSheetImport('DMI'),
            'DMI LOG' => new DailyReportSheetImport('DMI'),
            'DJA DMI' => new DailyReportSheetImport('DMI'),

            // NSRDI
            'DJA AOC NSRDIL R01' => new DailyReportSheetImport('NSRDI'),
            'NSRDI' => new DailyReportSheetImport('NSRDI'),
            'NSRDIL' => new DailyReportSheetImport('NSRDI'),
            'DJA NSRDI' => new DailyReportSheetImport('NSRDI'),
            'DJA NSRD' => new DailyReportSheetImport('NSRDI'),
            'NSRDI LOG' => new DailyReportSheetImport('NSRDI'),
            'AOC/NSRDI' => new DailyReportSheetImport('NSRDI'),

            // UNPLANNED
            'UNPLANNED' => new DailyReportSheetImport('UNPLANNED'),
            'UNPLAN' => new DailyReportSheetImport('UNPLANNED'),
            'UNPLANNED WO' => new DailyReportSheetImport('UNPLANNED'),
            'UNPLAN WO' => new DailyReportSheetImport('UNPLANNED'),
            'UNPLANNED DMI' => new DailyReportSheetImport('UNPLANNED'),
            'UNPLAN DMI' => new DailyReportSheetImport('UNPLANNED'),
            'UNPLANED DMI' => new DailyReportSheetImport('UNPLANNED'),
            'UNPLANNED NSRDI' => new DailyReportSheetImport('UNPLANNED'),
            'UNPLAN NSRDI' => new DailyReportSheetImport('UNPLANNED'),
            'UNPLANED NSRD' => new DailyReportSheetImport('UNPLANNED'),

            // CML
            'DAILY REPORT' => new DailyReportSheetImport('AUTO'),
            'CML' => new DailyReportSheetImport('CML'),
            'CML LOG' => new DailyReportSheetImport('CML'),
            'CABIN LOG' => new DailyReportSheetImport('CML'),

            // DBI
            'DBI' => new DailyReportSheetImport('DBI'),
            'DAILY BEAUTIFICATION' => new DailyReportSheetImport('DBI'),

            // AFML
            'AFML' => new DailyReportSheetImport('AFML'),
            'AFML LOG' => new DailyReportSheetImport('AFML'),
            'AFML CBM' => new DailyReportSheetImport('AFML'),

            // Fallbacks for single sheet / generic names / official templates
            'Template Data' => new DailyReportSheetImport('AUTO'),
            0 => new DailyReportSheetImport('AUTO'),
            'Sheet1' => new DailyReportSheetImport('AUTO'),
            'Sheet 1' => new DailyReportSheetImport('AUTO'),
            'DATABASE' => new DailyReportSheetImport('AUTO'),
        ];
    }

    public function onUnknownSheet(string|int $sheetName): void
    {
        Log::info('Unknown sheet: '.$sheetName);
    }

    /**
     * @param  array{saved: int, skipped: int, unchanged: int, open_held: int, duplicate: int, sheets: array<string, int>, dates: array<int, string>}  $summary
     * @param  array{read: int, skipped: int, saved: int, unchanged: int, open_held: int, duplicate: int, dates: array<int, string>, has_headers: bool}  $sheetStats
     */
    public static function mergeSummary(array &$summary, string $sheetName, array $sheetStats): void
    {
        $summary['saved'] += $sheetStats['saved'];
        $summary['skipped'] += $sheetStats['skipped'];
        $summary['unchanged'] += $sheetStats['unchanged'] ?? 0;
        $summary['open_held'] += $sheetStats['open_held'];
        $summary['duplicate'] += $sheetStats['duplicate'];

        if ($sheetStats['has_headers'] || $sheetStats['saved'] > 0) {
            $summary['sheets'][$sheetName] = $sheetStats['saved'];
        }

        foreach ($sheetStats['dates'] as $date) {
            if (! in_array($date, $summary['dates'], true)) {
                $summary['dates'][] = $date;
            }
        }
    }

    private static function shouldSkipGenericSheet(string $sheetName): bool
    {
        $upper = strtoupper(trim($sheetName));

        return (bool) preg_match('/^(SUMMARY|PIVOT|DASHBOARD|PANDUAN|GUIDE|TARGET|AOC|LIST AC|BANK|QUERY|UNSCHED)/', $upper);
    }
}
