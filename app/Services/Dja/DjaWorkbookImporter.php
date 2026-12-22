<?php

namespace App\Services\Dja;

use App\Services\GoogleSheetsReader;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * Multi-sheet DJA workbook importer supporting real R01 workbooks.
 *
 * Uses streaming ZipArchive + XMLReader on `.xlsx`/`.xlsm` so large non-planned summary/archive tabs
 * (e.g. 75 MB Bank WO Open) are skipped before decompression and never hit PhpSpreadsheet's zip cap,
 * then prioritizes matching any DJA rows whose document number already exists in Daily Report so they
 * are pulled and linked as Planned instead of remaining Unplanned.
 */
class DjaWorkbookImporter
{
    private const SKIP_SHEET_PATTERN = '/^(BANK\b|DASHBOARD\b|PIVOT\b|SUMMARY\b|REPORT\s+DJA|CW\+?MHP|QUERY\s+CLOSED|DMI\s+QUERY|REKAP\b|HISTORY\b|ARCHIVE\b)|\b(R00|OVERDUE)\b/i';

    private const RON_SHEET_PATTERN = '/^LIST[\s_-]*AC$/i';

    public function __construct(
        private DjaRowMapper $mapper,
        private DjaIngestor $ingestor,
        private DjaDailyReportMatcher $matcher,
        private DjaRonSyncService $ronSync,
        private GoogleSheetsReader $reader,
        private UnplannedSheetPuller $unplannedPuller,
    ) {}

    /**
     * @return array{
     *     sheets_imported: array<int, string>,
     *     sheets_skipped: array<int, string>,
     *     created: int,
     *     updated: int,
     *     unchanged: int,
     *     review: int,
     *     rejected: int,
     *     matched_total: int,
     *     matched_wo: int,
     *     matched_dmi: int,
     *     matched_nsrdi: int,
     *     matched_cml: int,
     *     remaining_unplanned: int,
     *     unplanned_created: int,
     *     unplanned_updated: int,
     *     unplanned_skipped: int,
     *     ron_stations: int,
     *     ron_aircraft: int
     * }
     */
    public function import(string $filePath, string $originalFilename = '', ?string $extensionHint = null): array
    {
        if (! is_file($filePath)) {
            throw new RuntimeException('File Excel DJA tidak ditemukan.');
        }

        @ini_set('memory_limit', '1024M');

        $ext = strtolower(trim((string) ($extensionHint ?: pathinfo($originalFilename ?: $filePath, PATHINFO_EXTENSION))));
        $fileDate = GoogleSheetsReader::extractDateFromText($originalFilename ?: basename($filePath)) ?: DjaPersister::activeDate();
        $spreadsheetTag = 'excel:'.basename($originalFilename ?: $filePath);

        $this->ingestor->begin();
        $existingDailyDocs = $this->matcher->collectExistingDocNumbers();

        $summary = [
            'sheets_imported' => [],
            'sheets_skipped' => [],
            'created' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'review' => 0,
            'rejected' => 0,
            'matched_total' => 0,
            'matched_wo' => 0,
            'matched_dmi' => 0,
            'matched_nsrdi' => 0,
            'matched_cml' => 0,
            'remaining_unplanned' => 0,
            'unplanned_created' => 0,
            'unplanned_updated' => 0,
            'unplanned_skipped' => 0,
            'unplanned_review' => 0,
            'unplanned_rejected' => 0,
            'ron_stations' => 0,
            'ron_aircraft' => 0,
        ];

        if (in_array($ext, ['xlsx', 'xlsm'], true)) {
            $this->importZipWorkbook($filePath, $fileDate, $spreadsheetTag, $existingDailyDocs, $summary);
        } else {
            $this->importSpreadsheetFallback($filePath, $fileDate, $spreadsheetTag, $existingDailyDocs, $summary);
        }

        $ingestorStats = $this->ingestor->stats();
        $summary['created'] = $ingestorStats['created'];
        $summary['updated'] = $ingestorStats['updated'];
        $summary['unchanged'] = $ingestorStats['unchanged'];
        $summary['review'] = $ingestorStats['review'] + (int) ($summary['unplanned_review'] ?? 0);
        $summary['rejected'] = $ingestorStats['rejected'] + (int) ($summary['unplanned_rejected'] ?? 0);

        $matchStats = $this->matcher->reconcile();
        $summary = array_merge($summary, $matchStats);

        // Immediately archive any past-cutoff rows that arrived Closed or with a complete open reason
        app(DailyReportArchiver::class)->run();

        return $summary;
    }

    /**
     * @param  array<string, true>  $existingDailyDocs
     * @param  array<string, mixed>  $summary
     */
    private function importZipWorkbook(
        string $filePath,
        ?string $fileDate,
        string $spreadsheetTag,
        array $existingDailyDocs,
        array &$summary
    ): void {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            $this->importSpreadsheetFallback($filePath, $fileDate, $spreadsheetTag, $existingDailyDocs, $summary);

            return;
        }

        try {
            $sheets = $this->readWorkbookManifest($zip);
            if ($sheets === []) {
                return;
            }

            $sharedStrings = $this->readSharedStrings($zip);
            $deferredUnplanned = [];
            $workbookRow1Date = null;

            foreach ($sheets as $sheetInfo) {
                $sheetName = $sheetInfo['name'];
                $entryPath = $sheetInfo['target'];

                if (preg_match(self::SKIP_SHEET_PATTERN, trim($sheetName)) === 1) {
                    $summary['sheets_skipped'][] = $sheetName;

                    continue;
                }

                if ($zip->locateName($entryPath) === false) {
                    $summary['sheets_skipped'][] = $sheetName;

                    continue;
                }

                $unplannedType = $this->resolveUnplannedType($sheetName);
                if ($unplannedType !== null) {
                    $deferredUnplanned[] = [
                        'name' => $sheetName,
                        'target' => $entryPath,
                        'type' => $unplannedType,
                    ];

                    continue;
                }

                if (preg_match(self::RON_SHEET_PATTERN, trim($sheetName)) === 1) {
                    $ronRows = [];
                    $this->streamWorksheetXml($zip, $entryPath, $sharedStrings, static function (array $rowCells) use (&$ronRows): void {
                        if ($rowCells !== []) {
                            $ronRows[] = self::denseRow($rowCells);
                        }
                    });
                    $ronDate = $this->detectPreHeaderDate($ronRows, 5) ?? $fileDate;
                    $ronRes = $this->ronSync->syncFromArray($ronRows, $sheetName, $ronDate);
                    $summary['ron_stations'] += (int) ($ronRes['total_stations'] ?? 0);
                    $summary['ron_aircraft'] += (int) ($ronRes['total_aircraft'] ?? 0);
                    if (($ronRes['total_stations'] ?? 0) > 0) {
                        $summary['sheets_imported'][] = $sheetName;
                    } else {
                        $summary['sheets_skipped'][] = $sheetName;
                    }

                    continue;
                }

                $this->processStreamedPlannerSheet(
                    $zip,
                    $entryPath,
                    $sharedStrings,
                    $sheetName,
                    $fileDate,
                    $spreadsheetTag,
                    $existingDailyDocs,
                    $summary,
                    $workbookRow1Date
                );
            }

            // Process Unplanned sheets after Planned sheets so planned jobs are never duplicated
            foreach ($deferredUnplanned as $uSheet) {
                $rows = [];
                $this->streamWorksheetXml($zip, $uSheet['target'], $sharedStrings, static function (array $rowCells) use (&$rows): void {
                    if ($rowCells !== []) {
                        $rows[] = self::denseRow($rowCells);
                    }
                });
                $res = $this->unplannedPuller->ingestSheetRows(
                    $uSheet['type'],
                    $rows,
                    $workbookRow1Date ?? $fileDate,
                    'unplanned',
                    true,
                    $spreadsheetTag,
                    $uSheet['name']
                );
                $summary['unplanned_created'] += $res['created'];
                $summary['unplanned_updated'] += $res['updated'];
                $summary['unplanned_skipped'] += $res['skipped'];
                $summary['unplanned_review'] += $res['review'];
                $summary['unplanned_rejected'] += $res['rejected'];
                if ($res['processed'] > 0 || $res['review'] > 0 || $res['rejected'] > 0) {
                    $summary['sheets_imported'][] = $uSheet['name'];
                } else {
                    $summary['sheets_skipped'][] = $uSheet['name'];
                }
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @param  array<string, true>  $existingDailyDocs
     * @param  array<string, mixed>  $summary
     */
    private function processStreamedPlannerSheet(
        ZipArchive $zip,
        string $entryPath,
        array $sharedStrings,
        string $sheetName,
        ?string $fileDate,
        string $spreadsheetTag,
        array $existingDailyDocs,
        array &$summary,
        ?string &$workbookRow1Date = null
    ): void {
        $knownHeaders = DjaRowMapper::knownHeaders();
        $headBuffer = [];
        $headerInfo = null;
        $effectiveTab = null;
        $sheetDate = $fileDate;
        $sheetProcessedRows = 0;

        $this->streamWorksheetXml($zip, $entryPath, $sharedStrings, function (array $rowCells, int $rowNum) use (
            &$headBuffer,
            &$headerInfo,
            &$effectiveTab,
            &$sheetDate,
            &$sheetProcessedRows,
            &$workbookRow1Date,
            $sheetName,
            $fileDate,
            $knownHeaders,
            $spreadsheetTag,
            $existingDailyDocs
        ): void {
            if ($rowCells === []) {
                return;
            }

            $dense = self::denseRow($rowCells);

            if ($headerInfo === null) {
                if ($rowNum <= 25) {
                    $headBuffer[$rowNum] = $dense;
                    $detected = $this->detectPlannerHeader($headBuffer, $knownHeaders);
                    if ($detected !== null) {
                        $headerInfo = $detected;
                        $effectiveTab = $this->resolveEffectiveTabName($sheetName, $headerInfo['map']);
                        $detectedRow1Date = $this->detectPreHeaderDate($headBuffer, $headerInfo['index']);
                        if ($detectedRow1Date !== null && $workbookRow1Date === null) {
                            $workbookRow1Date = $detectedRow1Date;
                        }
                        $sheetDate = $detectedRow1Date ?? $workbookRow1Date ?? $fileDate;

                        foreach ($headBuffer as $bufRowNum => $bufRow) {
                            if ($bufRowNum > $headerInfo['index'] && $effectiveTab !== null) {
                                if ($this->ingestPlannerRow($effectiveTab, $bufRow, $headerInfo['map'], $spreadsheetTag, $sheetDate, $existingDailyDocs)) {
                                    $sheetProcessedRows++;
                                }
                            }
                        }
                        $headBuffer = [];
                    }
                }

                return;
            }

            if ($effectiveTab === null) {
                return;
            }

            if ($this->ingestPlannerRow($effectiveTab, $dense, $headerInfo['map'], $spreadsheetTag, $sheetDate, $existingDailyDocs)) {
                $sheetProcessedRows++;
            }
        });

        if ($headerInfo !== null && $effectiveTab !== null && $sheetProcessedRows > 0) {
            $summary['sheets_imported'][] = $sheetName;
        } else {
            $summary['sheets_skipped'][] = $sheetName;
        }
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $headerMap
     * @param  array<string, true>  $existingDailyDocs
     */
    private function ingestPlannerRow(
        string $effectiveTab,
        array $row,
        array $headerMap,
        string $spreadsheetTag,
        ?string $sheetDate,
        array $existingDailyDocs
    ): bool {
        $mapped = $this->mapper->map($effectiveTab, $row, $headerMap, $sheetDate);
        if ($mapped === null) {
            return false;
        }

        $forceAccept = $this->matcher->hasMatchingDoc($existingDailyDocs, $mapped['task_id'] ?? null);

        $this->ingestor->ingestMapped($effectiveTab, $mapped, $spreadsheetTag, $sheetDate, $forceAccept);

        return true;
    }

    /**
     * @param  array<string, true>  $existingDailyDocs
     * @param  array<string, mixed>  $summary
     */
    private function importSpreadsheetFallback(
        string $filePath,
        ?string $fileDate,
        string $spreadsheetTag,
        array $existingDailyDocs,
        array &$summary
    ): void {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $book = $reader->load($filePath);
        $knownHeaders = DjaRowMapper::knownHeaders();

        try {
            $deferredUnplanned = [];
            $workbookRow1Date = null;

            foreach ($book->getAllSheets() as $ws) {
                $sheetName = $ws->getTitle();
                if (preg_match(self::SKIP_SHEET_PATTERN, trim($sheetName)) === 1) {
                    $summary['sheets_skipped'][] = $sheetName;

                    continue;
                }

                $unplannedType = $this->resolveUnplannedType($sheetName);
                if ($unplannedType !== null) {
                    $deferredUnplanned[] = [
                        'name' => $sheetName,
                        'type' => $unplannedType,
                        'sheet' => $ws,
                    ];

                    continue;
                }

                $rows = $ws->toArray(null, true, false, false);
                if (preg_match(self::RON_SHEET_PATTERN, trim($sheetName)) === 1) {
                    $ronDate = $this->detectPreHeaderDate($rows, 5) ?? $fileDate;
                    $ronRes = $this->ronSync->syncFromArray($rows, $sheetName, $ronDate);
                    $summary['ron_stations'] += (int) ($ronRes['total_stations'] ?? 0);
                    $summary['ron_aircraft'] += (int) ($ronRes['total_aircraft'] ?? 0);
                    if (($ronRes['total_stations'] ?? 0) > 0) {
                        $summary['sheets_imported'][] = $sheetName;
                    } else {
                        $summary['sheets_skipped'][] = $sheetName;
                    }

                    continue;
                }

                $headerInfo = $this->detectPlannerHeader($rows, $knownHeaders);
                if ($headerInfo === null) {
                    $summary['sheets_skipped'][] = $sheetName;

                    continue;
                }

                $effectiveTab = $this->resolveEffectiveTabName($sheetName, $headerInfo['map']);
                if ($effectiveTab === null) {
                    $summary['sheets_skipped'][] = $sheetName;

                    continue;
                }

                $detectedRow1Date = $this->detectPreHeaderDate($rows, $headerInfo['index']);
                if ($detectedRow1Date !== null && $workbookRow1Date === null) {
                    $workbookRow1Date = $detectedRow1Date;
                }
                $sheetDate = $detectedRow1Date ?? $workbookRow1Date ?? $fileDate;
                $sheetProcessedRows = 0;

                foreach ($rows as $rowIdx => $row) {
                    if ($rowIdx <= $headerInfo['index']) {
                        continue;
                    }
                    if ($this->ingestPlannerRow($effectiveTab, $row, $headerInfo['map'], $spreadsheetTag, $sheetDate, $existingDailyDocs)) {
                        $sheetProcessedRows++;
                    }
                }

                if ($sheetProcessedRows > 0) {
                    $summary['sheets_imported'][] = $sheetName;
                } else {
                    $summary['sheets_skipped'][] = $sheetName;
                }
            }

            foreach ($deferredUnplanned as $uSheet) {
                $rows = $uSheet['sheet']->toArray(null, true, false, false);
                $res = $this->unplannedPuller->ingestSheetRows(
                    $uSheet['type'],
                    $rows,
                    $workbookRow1Date ?? $fileDate,
                    'unplanned',
                    true,
                    $spreadsheetTag,
                    $uSheet['name']
                );
                $summary['unplanned_created'] += $res['created'];
                $summary['unplanned_updated'] += $res['updated'];
                $summary['unplanned_skipped'] += $res['skipped'];
                $summary['unplanned_review'] += $res['review'];
                $summary['unplanned_rejected'] += $res['rejected'];
                if ($res['processed'] > 0 || $res['review'] > 0 || $res['rejected'] > 0) {
                    $summary['sheets_imported'][] = $uSheet['name'];
                } else {
                    $summary['sheets_skipped'][] = $uSheet['name'];
                }
            }
        } finally {
            $book->disconnectWorksheets();
        }
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $knownHeaders
     * @return array{index: int, map: array<string, int>}|null
     */
    private function detectPlannerHeader(array $rows, array $knownHeaders): ?array
    {
        $headerInfo = $this->reader->locateHeader($rows, $knownHeaders, 3, 20);
        if ($headerInfo === null) {
            return null;
        }

        $keys = array_keys($headerInfo['map']);
        $hasAcReg = array_intersect($keys, ['AC REG', 'A/C REG', 'AIRCRAFT', 'REG', 'AIRCRAFT REGISTRATION']) !== [];
        $hasTaskId = array_intersect($keys, ['WO', 'WO NUMBER', 'NO WO', 'DMI NO', 'DMI NUMBER', 'NSRDI', 'NSRDI NO', 'NSRDI NUMBER', 'TASK ID']) !== [];

        if (! $hasAcReg || ! $hasTaskId) {
            return null;
        }

        return $headerInfo;
    }

    /**
     * @param  array<string, int>  $headerMap
     */
    private function resolveEffectiveTabName(string $sheetName, array $headerMap): ?string
    {
        if (DjaRowMapper::kindForTab($sheetName) !== null) {
            return $sheetName;
        }

        if (isset($headerMap['DMI NO']) || isset($headerMap['DMI NUMBER']) || isset($headerMap['DMI CAT'])) {
            return 'DJA DMI';
        }

        if (isset($headerMap['NSRDI']) || isset($headerMap['NSRDI NO']) || isset($headerMap['NSRDI NUMBER']) || isset($headerMap['FINDING DESCRIPTION'])) {
            return 'DJA NSRD';
        }

        if (isset($headerMap['WO']) || isset($headerMap['WO NUMBER']) || isset($headerMap['NO WO']) || isset($headerMap['WO CAT'])) {
            return 'DJA';
        }

        return null;
    }

    private function resolveUnplannedType(string $sheetName): ?string
    {
        $upper = strtoupper(trim((string) preg_replace('/\s+/', ' ', $sheetName)));
        if (! str_contains($upper, 'UNPLAN')) {
            return null;
        }
        if (str_contains($upper, 'NSRD')) {
            return 'NSRDI';
        }
        if (str_contains($upper, 'DMI')) {
            return 'DMI';
        }
        if (str_contains($upper, 'WO')) {
            return 'WO';
        }

        return null;
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function detectPreHeaderDate(array $rows, int $beforeRowIndex): ?string
    {
        foreach ($rows as $idx => $row) {
            if ($idx >= $beforeRowIndex) {
                break;
            }
            foreach ($row as $cell) {
                if (is_numeric($cell)) {
                    $num = (float) $cell;
                    if ($num >= 25000 && $num <= 70000) {
                        try {
                            return Carbon::instance(ExcelDate::excelToDateTimeObject($num))->toDateString();
                        } catch (\Throwable) {
                        }
                    }
                } elseif (is_string($cell) && trim($cell) !== '') {
                    $parsed = GoogleSheetsReader::parseDate($cell);
                    if ($parsed !== null) {
                        return $parsed;
                    }
                }
            }
        }

        return null;
    }

    /**
     * @return array<int, array{name: string, target: string}>
     */
    private function readWorkbookManifest(ZipArchive $zip): array
    {
        $wbRaw = $zip->getFromName('xl/workbook.xml');
        $relsRaw = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if (! is_string($wbRaw) || ! is_string($relsRaw)) {
            return [];
        }

        $wb = @simplexml_load_string($wbRaw);
        $rels = @simplexml_load_string($relsRaw);
        if (! $wb || ! $rels) {
            return [];
        }

        $relMap = [];
        foreach ($rels->Relationship as $rel) {
            $id = (string) $rel['Id'];
            $target = (string) $rel['Target'];
            if (str_starts_with($target, '/')) {
                $target = ltrim($target, '/');
            } elseif (! str_starts_with($target, 'xl/')) {
                $target = 'xl/'.ltrim($target, '/');
            }
            $relMap[$id] = $target;
        }

        $sheets = [];
        $relNs = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        foreach ($wb->sheets->sheet as $sheet) {
            $name = (string) $sheet['name'];
            $attrs = $sheet->attributes($relNs);
            $rId = $attrs ? (string) $attrs['id'] : (string) $sheet['id'];
            if (isset($relMap[$rId])) {
                $sheets[] = ['name' => $name, 'target' => $relMap[$rId]];
            }
        }

        return $sheets;
    }

    /**
     * @return array<int, string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $entryName = 'xl/sharedStrings.xml';
        if ($zip->locateName($entryName) === false) {
            return [];
        }

        $tmpFile = $this->extractEntryToTempFile($zip, $entryName);
        if ($tmpFile === null) {
            return [];
        }

        $strings = [];
        $reader = new XMLReader;

        try {
            if (! $reader->open($tmpFile)) {
                return [];
            }

            while ($reader->read()) {
                if ($reader->nodeType === XMLReader::ELEMENT && $reader->name === 'si') {
                    $xml = $reader->readOuterXml();
                    if ($xml === '') {
                        $strings[] = '';

                        continue;
                    }
                    $node = @simplexml_load_string($xml);
                    if (! $node) {
                        $strings[] = '';

                        continue;
                    }
                    if (isset($node->t)) {
                        $strings[] = (string) $node->t;
                    } elseif (isset($node->r)) {
                        $text = '';
                        foreach ($node->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $strings[] = $text;
                    } else {
                        $strings[] = '';
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('DjaWorkbookImporter sharedStrings read warning: '.$e->getMessage());
        } finally {
            $reader->close();
            @unlink($tmpFile);
        }

        return $strings;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @param  callable(array<int, mixed>, int): void  $onRow
     */
    private function streamWorksheetXml(
        ZipArchive $zip,
        string $entryName,
        array $sharedStrings,
        callable $onRow
    ): void {
        $tmpFile = $this->extractEntryToTempFile($zip, $entryName);
        if ($tmpFile === null) {
            return;
        }

        $reader = new XMLReader;

        try {
            if (! $reader->open($tmpFile)) {
                return;
            }

            $inRow = false;
            $inCell = false;
            $rowNum = 0;
            $nextColIdx = 0;
            $rowCells = [];
            $cellColIdx = 0;
            $cellType = '';
            $cellVal = null;

            while ($reader->read()) {
                $type = $reader->nodeType;
                $name = $reader->name;

                if ($type === XMLReader::ELEMENT) {
                    if ($name === 'row') {
                        $inRow = true;
                        $rowAttr = $reader->getAttribute('r');
                        $rowNum = $rowAttr !== null && is_numeric($rowAttr) ? (int) $rowAttr : ($rowNum + 1);
                        $nextColIdx = 0;
                        $rowCells = [];

                        if ($reader->isEmptyElement) {
                            $inRow = false;
                        }
                    } elseif ($inRow && $name === 'c') {
                        $ref = $reader->getAttribute('r');
                        if ($ref !== null && preg_match('/^([A-Z]+)\d+$/i', $ref, $m)) {
                            $cellColIdx = Coordinate::columnIndexFromString(strtoupper($m[1])) - 1;
                            $nextColIdx = $cellColIdx + 1;
                        } else {
                            $cellColIdx = $nextColIdx++;
                        }

                        $cellType = (string) ($reader->getAttribute('t') ?? '');
                        $cellVal = null;
                        $inCell = ! $reader->isEmptyElement;
                    } elseif ($inCell && $name === 'v') {
                        $raw = $reader->readString();
                        $cellVal = $this->decodeCellValue($raw, $cellType, $sharedStrings);
                    } elseif ($inCell && $name === 'is') {
                        $cellVal = $reader->readString();
                    }
                } elseif ($type === XMLReader::END_ELEMENT) {
                    if ($name === 'c' && $inCell) {
                        if ($cellVal !== null && $cellVal !== '') {
                            $rowCells[$cellColIdx] = $cellVal;
                        }
                        $inCell = false;
                    } elseif ($name === 'row' && $inRow) {
                        if ($rowCells !== []) {
                            $onRow($rowCells, $rowNum);
                        }
                        $inRow = false;
                        $rowCells = [];
                    }
                }
            }
        } finally {
            $reader->close();
            @unlink($tmpFile);
        }
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    private function decodeCellValue(string $raw, string $cellType, array $sharedStrings): mixed
    {
        if ($raw === '') {
            return null;
        }

        return match ($cellType) {
            's' => $sharedStrings[(int) $raw] ?? null,
            'b' => $raw === '1' ? 'TRUE' : 'FALSE',
            'e' => null,
            default => $raw,
        };
    }

    /**
     * @param  array<int, mixed>  $rowCells
     * @return array<int, mixed>
     */
    private static function denseRow(array $rowCells): array
    {
        if ($rowCells === []) {
            return [];
        }

        $maxCol = max(array_keys($rowCells));
        $dense = array_fill(0, $maxCol + 1, null);
        foreach ($rowCells as $idx => $val) {
            $dense[$idx] = $val;
        }

        return $dense;
    }

    private function extractEntryToTempFile(ZipArchive $zip, string $entryName): ?string
    {
        $stream = $zip->getStream($entryName);
        if (! is_resource($stream)) {
            return null;
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'dja_xml_');
        if (! is_string($tmpFile)) {
            fclose($stream);

            return null;
        }

        $out = fopen($tmpFile, 'wb');
        if (! is_resource($out)) {
            fclose($stream);
            @unlink($tmpFile);

            return null;
        }

        stream_copy_to_stream($stream, $out);
        fclose($out);
        fclose($stream);

        return $tmpFile;
    }
}
