<?php

namespace App\Imports;

use App\Imports\Sheets\DailyReportSheetImport;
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
            foreach ($ws->getRowIterator() as $wsRow) {
                $importer->onRow(new Row($wsRow));
            }
            $sheetStats = $importer->finish();
            self::mergeSummary($summary, $ws->getTitle(), $sheetStats);
            $book->disconnectWorksheets();

            return $summary;
        }

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $sheetNames = $reader->listWorksheetNames($filePath);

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

        // Pre-scan workbook-wide dates across mapped sheets so cumulative vs stray-date overlap checks have full context
        $workbookDates = [];
        foreach ($mappedTargets as [$sheetName, $type]) {
            $scanReader = IOFactory::createReaderForFile($filePath);
            $scanReader->setReadDataOnly(true);
            if (method_exists($scanReader, 'setLoadSheetsOnly')) {
                $scanReader->setLoadSheetsOnly([$sheetName]);
            }
            $scanBook = $scanReader->load($filePath);
            $scanWs = $scanBook->getSheetByName($sheetName) ?? $scanBook->getActiveSheet();
            foreach (DailyReportSheetImport::scanWorksheetDates($scanWs) as $d) {
                $workbookDates[$d] = true;
            }
            $scanBook->disconnectWorksheets();
            unset($scanBook, $scanReader);
        }
        $batchDates = array_keys($workbookDates);
        sort($batchDates);

        foreach ($mappedTargets as [$sheetName, $type]) {
            $sheetReader = IOFactory::createReaderForFile($filePath);
            $sheetReader->setReadDataOnly(true);
            if (method_exists($sheetReader, 'setLoadSheetsOnly')) {
                $sheetReader->setLoadSheetsOnly([$sheetName]);
            }

            $book = $sheetReader->load($filePath);
            $ws = $book->getSheetByName($sheetName) ?? $book->getActiveSheet();
            $importer = new DailyReportSheetImport($type);
            $importer->setImportContextDates($batchDates);

            foreach ($ws->getRowIterator() as $wsRow) {
                $importer->onRow(new Row($wsRow));
            }

            $sheetStats = $importer->finish();
            self::mergeSummary($summary, $sheetName, $sheetStats);

            $book->disconnectWorksheets();
            unset($book, $sheetReader);
        }

        sort($summary['dates']);

        return $summary;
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
    private static function mergeSummary(array &$summary, string $sheetName, array $sheetStats): void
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
