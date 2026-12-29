<?php

namespace App\Services\Painting;

use App\Models\Aircraft;
use App\Services\Nsrdi\NsrdiOverdueSync;
use App\Support\DocNoNormalizer;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use RuntimeException;
use XMLReader;
use ZipArchive;

class PaintingReportImporter
{
    /**
     * Normalize messy station codes found in field Excel reports.
     */
    public static function normalizeStation(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $sta = strtoupper(trim($raw));
        if ($sta === '' || $sta === '-' || is_numeric($sta)) {
            return null;
        }

        // Ignore accidental aircraft registrations entered into the station column
        if (preg_match('/^(PK|HS|9M)-[A-Z0-9]{3,4}$/', $sta)) {
            return null;
        }

        $aliases = [
            'HM-BTH' => 'BTH',
            'BM-SUB' => 'SUB',
            'KLIA' => 'KUL',
            'SOETTA' => 'CGK',
            'JUANDA' => 'SUB',
            'KUALANAMU' => 'KNO',
            'HALIM' => 'HLP',
            'DON MUEANG' => 'DMK',
        ];

        if (isset($aliases[$sta])) {
            return $aliases[$sta];
        }

        if (preg_match('/([A-Z]{3})$/', $sta, $m) && str_contains($sta, '-')) {
            return $m[1];
        }

        return mb_substr($sta, 0, 10);
    }

    /**
     * Map airline operator name or code to 2-letter AOC code while keeping full operator label.
     *
     * @return array{aoc: ?string, operator_name: ?string}
     */
    public static function resolveOperator(?string $rawOperator, ?string $acReg = null): array
    {
        $op = strtoupper(trim((string) $rawOperator));
        $reg = strtoupper(trim((string) $acReg));

        $map = [
            'LION AIR' => ['JT', 'LION AIR'],
            'JT' => ['JT', 'LION AIR'],
            'BATIK AIR' => ['ID', 'BATIK AIR'],
            'BATIK INDONESIA' => ['ID', 'BATIK AIR'],
            'ID' => ['ID', 'BATIK AIR'],
            'SUPER AIR JET' => ['IU', 'SUPER AIR JET'],
            'SAJ' => ['IU', 'SUPER AIR JET'],
            'IU' => ['IU', 'SUPER AIR JET'],
            'WINGS AIR' => ['IW', 'WINGS AIR'],
            'IW' => ['IW', 'WINGS AIR'],
            'THAI LION' => ['SL', 'THAI LION'],
            'THAI LION AIR' => ['SL', 'THAI LION'],
            'SL' => ['SL', 'THAI LION'],
            'BATIK MY' => ['OD', 'BATIK MY'],
            'BATIK AIR MALAYSIA' => ['OD', 'BATIK MY'],
            'MALINDO' => ['OD', 'BATIK MY'],
            'MALINDO AIR' => ['OD', 'BATIK MY'],
            'OD' => ['OD', 'BATIK MY'],
        ];

        if ($op !== '' && isset($map[$op])) {
            return ['aoc' => $map[$op][0], 'operator_name' => $map[$op][1]];
        }

        if ($op !== '') {
            foreach ($map as $needle => $pair) {
                if (strlen($needle) > 2 && str_contains($op, $needle)) {
                    return ['aoc' => $pair[0], 'operator_name' => $op];
                }
            }
        }

        if (str_starts_with($reg, 'HS-')) {
            return ['aoc' => 'SL', 'operator_name' => $op !== '' ? $op : 'THAI LION'];
        }
        if (str_starts_with($reg, '9M-')) {
            return ['aoc' => 'OD', 'operator_name' => $op !== '' ? $op : 'BATIK MY'];
        }

        return [
            'aoc' => $op !== '' ? mb_substr($op, 0, 20) : null,
            'operator_name' => $op !== '' ? $op : null,
        ];
    }

    /**
     * Import an Aircraft Painting Excel/CSV file.
     * Supports multi-sheet "REPORT OF AIRCRAFT PAINTING" workbooks (XLSX/XLSM/XLS) and CSV files.
     *
     * @return array{imported: int, updated: int, skipped: int, dates: array<int, string>, sheets: array<int, string>}
     */
    public function import(string $filePath, ?string $extensionHint = null): array
    {
        if (! is_file($filePath)) {
            throw new RuntimeException('File Excel Painting tidak ditemukan.');
        }

        $ext = strtolower(trim((string) ($extensionHint ?: pathinfo($filePath, PATHINFO_EXTENSION))));
        if (in_array($ext, ['xlsx', 'xlsm'], true)) {
            return $this->importXlsxStreaming($filePath);
        }

        if ($ext === 'csv' || $ext === 'txt') {
            return $this->importCsv($filePath);
        }

        return $this->importViaSpreadsheetReader($filePath);
    }

    /**
     * @return array{imported: int, updated: int, skipped: int, dates: array<int, string>, sheets: array<int, string>}
     */
    private function importXlsxStreaming(string $filePath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Gagal membuka arsip file XLSX Painting.');
        }

        $shared = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $xrSs = new XMLReader;
            $xrSs->XML($ssXml);
            while ($xrSs->read()) {
                if ($xrSs->nodeType === XMLReader::ELEMENT && $xrSs->name === 'si') {
                    $siNode = simplexml_load_string($xrSs->readOuterXML());
                    if ($siNode === false) {
                        $shared[] = '';

                        continue;
                    }
                    if (isset($siNode->t)) {
                        $shared[] = (string) $siNode->t;
                    } else {
                        $buf = '';
                        foreach ($siNode->r as $run) {
                            $buf .= (string) $run->t;
                        }
                        $shared[] = $buf;
                    }
                }
            }
            $xrSs->close();
        }

        $sheetEntries = $this->resolveWorkbookSheetPaths($zip);
        if ($sheetEntries === []) {
            $zip->close();
            throw new RuntimeException('Worksheet tidak ditemukan di dalam XLSX Painting.');
        }

        $aircraftMap = $this->loadAircraftMap();
        $stats = ['imported' => 0, 'updated' => 0, 'skipped' => 0, 'dates' => [], 'sheets' => []];

        foreach ($sheetEntries as $sheetMeta) {
            $sheetXml = $zip->getFromName($sheetMeta['path']);
            if ($sheetXml === false) {
                continue;
            }

            $xr = new XMLReader;
            $xr->XML($sheetXml);

            $headerMap = [];
            $batch = [];
            $sheetImportedBefore = $stats['imported'] + $stats['updated'];

            while ($xr->read()) {
                if ($xr->nodeType !== XMLReader::ELEMENT || $xr->name !== 'row') {
                    continue;
                }

                $rowNode = simplexml_load_string($xr->readOuterXML());
                if ($rowNode === false) {
                    continue;
                }

                $cells = [];
                foreach ($rowNode->c as $c) {
                    $ref = (string) $c['r'];
                    $col = preg_replace('/\d+/', '', $ref) ?: '';
                    $type = (string) $c['t'];
                    $val = '';

                    if ($type === 'e') {
                        continue;
                    } elseif ($type === 'inlineStr') {
                        if (isset($c->is->t)) {
                            $val = (string) $c->is->t;
                        } elseif (isset($c->is->r)) {
                            foreach ($c->is->r as $run) {
                                $val .= (string) $run->t;
                            }
                        }
                    } elseif (isset($c->v)) {
                        $raw = (string) $c->v;
                        $val = $type === 's' ? ($shared[(int) $raw] ?? $raw) : $raw;
                    }

                    $cleanVal = trim(str_replace("\xC2\xA0", ' ', $val));
                    if ($col !== '' && $cleanVal !== '' && ! str_starts_with($cleanVal, '#')) {
                        $cells[$col] = $cleanVal;
                    }
                }

                if ($cells === []) {
                    continue;
                }

                if ($headerMap === []) {
                    $normalized = array_map(fn (string $v): string => self::normalizeHeaderKey($v), $cells);
                    if (self::isPaintingHeader($normalized)) {
                        $headerMap = $normalized;
                    }

                    continue;
                }

                $assoc = [];
                foreach ($cells as $col => $v) {
                    if (isset($headerMap[$col]) && $headerMap[$col] !== '') {
                        $assoc[$headerMap[$col]] = $v;
                    }
                }

                $parsed = $this->mapAssocRow($assoc, $aircraftMap);
                if ($parsed === null) {
                    $stats['skipped']++;

                    continue;
                }

                if (! empty($parsed['plan_date']) && ! in_array($parsed['plan_date'], $stats['dates'], true)) {
                    $stats['dates'][] = $parsed['plan_date'];
                }

                $batch[] = $parsed;
                if (count($batch) >= 500) {
                    $this->flushBatch($batch, $stats);
                    $batch = [];
                }
            }

            $xr->close();

            if ($batch !== []) {
                $this->flushBatch($batch, $stats);
            }

            if (($stats['imported'] + $stats['updated']) > $sheetImportedBefore) {
                $stats['sheets'][] = $sheetMeta['name'];
            }
        }

        $zip->close();
        sort($stats['dates']);

        return $stats;
    }

    /**
     * @return array{imported: int, updated: int, skipped: int, dates: array<int, string>, sheets: array<int, string>}
     */
    private function importViaSpreadsheetReader(string $filePath): array
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $sheetNames = method_exists($reader, 'listWorksheetNames')
            ? $reader->listWorksheetNames($filePath)
            : [];

        $aircraftMap = $this->loadAircraftMap();
        $stats = ['imported' => 0, 'updated' => 0, 'skipped' => 0, 'dates' => [], 'sheets' => []];

        if ($sheetNames === []) {
            $book = $reader->load($filePath);
            foreach ($book->getAllSheets() as $ws) {
                $this->processSpreadsheetWorksheet($ws, $aircraftMap, $stats);
            }
            $book->disconnectWorksheets();
            sort($stats['dates']);

            return $stats;
        }

        foreach ($sheetNames as $sheetName) {
            $sheetReader = IOFactory::createReaderForFile($filePath);
            $sheetReader->setReadDataOnly(true);
            if (method_exists($sheetReader, 'setLoadSheetsOnly')) {
                $sheetReader->setLoadSheetsOnly([$sheetName]);
            }
            $book = $sheetReader->load($filePath);
            $ws = $book->getSheetByName($sheetName) ?? $book->getActiveSheet();
            $this->processSpreadsheetWorksheet($ws, $aircraftMap, $stats);
            $book->disconnectWorksheets();
            unset($book, $sheetReader);
        }

        sort($stats['dates']);

        return $stats;
    }

    /**
     * @param  Collection<string, Aircraft>  $aircraftMap
     * @param  array{imported: int, updated: int, skipped: int, dates: array<int, string>, sheets: array<int, string>}  $stats
     */
    private function processSpreadsheetWorksheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $ws, Collection $aircraftMap, array &$stats): void
    {
        $headerMap = [];
        $batch = [];
        $sheetImportedBefore = $stats['imported'] + $stats['updated'];

        foreach ($ws->getRowIterator() as $row) {
            $it = $row->getCellIterator();
            $it->setIterateOnlyExistingCells(true);

            $cells = [];
            foreach ($it as $cell) {
                $val = $this->extractPhpSpreadsheetCellValue($cell);
                if ($val !== null) {
                    $cells[$cell->getColumn()] = $val;
                }
            }

            if ($cells === []) {
                continue;
            }

            if ($headerMap === []) {
                $normalized = array_map(fn (string $v): string => self::normalizeHeaderKey($v), $cells);
                if (self::isPaintingHeader($normalized)) {
                    $headerMap = $normalized;
                }

                continue;
            }

            $assoc = [];
            foreach ($cells as $col => $v) {
                if (isset($headerMap[$col]) && $headerMap[$col] !== '') {
                    $assoc[$headerMap[$col]] = $v;
                }
            }

            $parsed = $this->mapAssocRow($assoc, $aircraftMap);
            if ($parsed === null) {
                $stats['skipped']++;

                continue;
            }

            if (! empty($parsed['plan_date']) && ! in_array($parsed['plan_date'], $stats['dates'], true)) {
                $stats['dates'][] = $parsed['plan_date'];
            }

            $batch[] = $parsed;
            if (count($batch) >= 500) {
                $this->flushBatch($batch, $stats);
                $batch = [];
            }
        }

        if ($batch !== []) {
            $this->flushBatch($batch, $stats);
        }

        if (($stats['imported'] + $stats['updated']) > $sheetImportedBefore) {
            $stats['sheets'][] = $ws->getTitle();
        }
    }

    private function extractPhpSpreadsheetCellValue(Cell $cell): ?string
    {
        $raw = $cell->isFormula() ? $cell->getOldCalculatedValue() : $cell->getValue();
        if ($raw === null || is_bool($raw)) {
            return null;
        }

        $clean = trim(str_replace("\xC2\xA0", ' ', (string) $raw));
        if ($clean === '' || str_starts_with($clean, '#')) {
            return null;
        }

        return $clean;
    }

    /**
     * @return array{imported: int, updated: int, skipped: int, dates: array<int, string>, sheets: array<int, string>}
     */
    private function importCsv(string $filePath): array
    {
        $fh = fopen($filePath, 'rb');
        if ($fh === false) {
            throw new RuntimeException('Gagal membaca file CSV Painting.');
        }

        $aircraftMap = $this->loadAircraftMap();

        $headerMap = [];
        $batch = [];
        $stats = ['imported' => 0, 'updated' => 0, 'skipped' => 0, 'dates' => [], 'sheets' => []];

        while (($row = fgetcsv($fh)) !== false) {
            $nonEmpty = array_filter($row, static fn ($v) => $v !== null && trim((string) $v) !== '');
            if ($nonEmpty === []) {
                continue;
            }

            if ($headerMap === []) {
                $normalized = array_map(static fn ($v): string => self::normalizeHeaderKey((string) $v), $row);
                if (self::isPaintingHeader($normalized)) {
                    $headerMap = $normalized;
                }

                continue;
            }

            $assoc = [];
            foreach ($row as $idx => $v) {
                $key = $headerMap[$idx] ?? '';
                if ($key !== '' && $v !== null && trim((string) $v) !== '') {
                    $assoc[$key] = trim(str_replace("\xC2\xA0", ' ', (string) $v));
                }
            }

            $parsed = $this->mapAssocRow($assoc, $aircraftMap);
            if ($parsed === null) {
                $stats['skipped']++;

                continue;
            }

            if (! empty($parsed['plan_date']) && ! in_array($parsed['plan_date'], $stats['dates'], true)) {
                $stats['dates'][] = $parsed['plan_date'];
            }

            $batch[] = $parsed;
            if (count($batch) >= 500) {
                $this->flushBatch($batch, $stats);
                $batch = [];
            }
        }

        fclose($fh);

        if ($batch !== []) {
            $this->flushBatch($batch, $stats);
        }

        if (($stats['imported'] + $stats['updated']) > 0) {
            $stats['sheets'][] = 'CSV';
        }
        sort($stats['dates']);

        return $stats;
    }

    /**
     * @return Collection<string, Aircraft>
     */
    private function loadAircraftMap(): Collection
    {
        return Aircraft::query()
            ->get(['registration', 'maskapai', 'tipe', 'fleet'])
            ->keyBy(fn (Aircraft $a): string => strtoupper(trim((string) $a->registration)));
    }

    /**
     * @return array<int, array{name: string, path: string}>
     */
    private function resolveWorkbookSheetPaths(ZipArchive $zip): array
    {
        $relsMap = [];
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($relsXml !== false) {
            $relsDoc = @simplexml_load_string($relsXml);
            if ($relsDoc !== false) {
                foreach ($relsDoc->Relationship as $rel) {
                    $id = (string) $rel['Id'];
                    $target = ltrim((string) $rel['Target'], '/');
                    if ($target !== '' && ! str_starts_with($target, 'xl/')) {
                        $target = 'xl/'.$target;
                    }
                    $relsMap[$id] = $target;
                }
            }
        }

        $entries = [];
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        if ($workbookXml !== false) {
            $wbDoc = @simplexml_load_string($workbookXml);
            if ($wbDoc !== false && isset($wbDoc->sheets->sheet)) {
                foreach ($wbDoc->sheets->sheet as $sheet) {
                    $attrsR = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $rId = (string) ($attrsR['id'] ?? '');
                    $path = $relsMap[$rId] ?? null;
                    if ($path !== null && $zip->locateName($path) !== false) {
                        $entries[] = [
                            'name' => (string) ($sheet['name'] ?? basename($path)),
                            'path' => $path,
                        ];
                    }
                }
            }
        }

        if ($entries !== []) {
            return $entries;
        }

        $fallbackPaths = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name)) {
                $fallbackPaths[] = $name;
            }
        }
        natsort($fallbackPaths);

        foreach ($fallbackPaths as $path) {
            $entries[] = ['name' => basename($path, '.xml'), 'path' => $path];
        }

        return $entries;
    }

    private static function normalizeHeaderKey(string $raw): string
    {
        return trim((string) preg_replace('/[^a-zA-Z0-9]+/', '_', strtolower(trim($raw))), '_');
    }

    /**
     * @param  array<array-key, string>  $normalized
     */
    private static function isPaintingHeader(array $normalized): bool
    {
        $hasReg = array_intersect($normalized, ['ac_reg', 'a_c_reg', 'aircraft_registration', 'registration', 'reg']) !== [];
        if ($hasReg) {
            return true;
        }

        return in_array('nsrdi_number', $normalized, true)
            || in_array('afml_number', $normalized, true)
            || in_array('afml_no', $normalized, true)
            || in_array('no_afml', $normalized, true)
            || (in_array('nsrdi', $normalized, true) && in_array('status', $normalized, true))
            || (in_array('doc_number', $normalized, true) && in_array('defect_finding', $normalized, true));
    }

    /**
     * @param  array<string, string>  $row
     * @param  Collection<string, Aircraft>  $aircraftMap
     * @return array<string, mixed>|null
     */
    private function mapAssocRow(array $row, $aircraftMap): ?array
    {
        $acReg = strtoupper(trim((string) ($row['ac_reg'] ?? $row['a_c_reg'] ?? $row['aircraft_registration'] ?? $row['registration'] ?? $row['reg'] ?? '')));
        $afmlNumber = DocNoNormalizer::normalizeOrEmpty($row['afml_number'] ?? $row['afml_no'] ?? $row['no_afml'] ?? $row['afml'] ?? '');
        $docNumber = DocNoNormalizer::normalizeOrEmpty($row['doc_number'] ?? $row['nsrdi_number'] ?? $row['nsrdi'] ?? $row['nsrdi_no'] ?? $row['doc_no'] ?? $row['no_doc'] ?? $row['nodoc'] ?? $afmlNumber);

        if ($acReg === '' && $docNumber === '') {
            return null;
        }

        $externalId = isset($row['id']) && ctype_digit((string) $row['id']) ? (int) $row['id'] : null;

        $dateStr = $this->parseReportDate(
            $row['date'] ?? $row['plan_date'] ?? $row['report_date'] ?? $row['reported_date'] ?? $row['tanggal'] ?? null,
            $row['start_time'] ?? $row['completion_time'] ?? null
        );

        $ac = $acReg !== '' ? $aircraftMap->get($acReg) : null;
        $opResolved = self::resolveOperator($row['operator'] ?? $row['aoc'] ?? $row['airline'] ?? $ac?->maskapai, $acReg);

        $acType = strtoupper(trim((string) ($row['ac_type'] ?? $row['a_c_type'] ?? $row['type'] ?? $ac?->fleet ?? $ac?->tipe ?? '')));
        $acStatus = strtoupper(trim((string) ($row['ac_status'] ?? $row['a_c_status'] ?? '')));
        if ($acStatus === 'STBY') {
            $acStatus = 'STANDBY';
        }

        $station = self::normalizeStation($row['station'] ?? $row['act_station'] ?? $row['plan_station'] ?? $row['act_sta'] ?? $row['plan_sta'] ?? $row['sta'] ?? null);
        $shift = strtoupper(trim((string) ($row['shift'] ?? '')));
        $taskType = strtoupper(trim((string) ($row['task_type'] ?? '')));
        $docType = strtoupper(trim((string) ($row['doc_type'] ?? '')));
        if ($docType === 'JOB CARD') {
            $docType = 'JOBCARD';
        } elseif ($docType === 'AIRCRAFT FLIGHT MAINTENANCE LOG') {
            $docType = 'AFML';
        } elseif ($docType === '' && ($afmlNumber !== '' || str_starts_with($docNumber, 'AFML'))) {
            $docType = 'AFML';
        }

        $statusRaw = strtoupper(trim((string) ($row['status'] ?? 'CLOSED')));
        $status = str_contains($statusRaw, 'OPEN') ? 'Open' : 'Closed';

        $defectFinding = trim((string) ($row['defect_finding'] ?? $row['finding_description'] ?? $row['defect_description'] ?? $row['deffect_description'] ?? $row['description'] ?? ''));
        $actionTaken = trim((string) ($row['action_taken'] ?? ''));

        if ($defectFinding === '' && $actionTaken !== '') {
            $defectFinding = $actionTaken;
        }

        $startTime = $this->normalizeTime($row['start'] ?? null);
        $finishTime = $this->normalizeTime($row['finish'] ?? null);

        $mps = [];
        for ($i = 1; $i <= 6; $i++) {
            $val = trim((string) ($row["mp_{$i}"] ?? $row["mp{$i}"] ?? ''));
            $mps[$i] = ($val !== '' && $val !== '-') ? mb_substr($val, 0, 40) : null;
        }

        $mpCount = count(array_filter($mps, static fn ($v): bool => $v !== null));
        if ($mpCount === 0 && isset($row['man_power']) && is_numeric($row['man_power'])) {
            $mpCount = max(1, (int) $row['man_power']);
        }

        $manHour = $this->computeManHours($startTime, $finishTime, max(1, $mpCount));
        $now = now()->format('Y-m-d H:i:s');

        return [
            'external_row_id' => $externalId,
            'dja_id' => null,
            'report_date' => $dateStr,
            'plan_date' => $dateStr,
            'refresh_date' => $dateStr,
            'close_date' => $status === 'Closed' ? $dateStr : null,
            'work_group' => 'PAINTING',
            'aircraft_registration' => $acReg !== '' ? $acReg : '-',
            'nsrdi_number' => $docNumber !== '' ? $docNumber : null,
            'description' => $defectFinding !== '' ? $defectFinding : null,
            'action_taken' => $actionTaken !== '' ? $actionTaken : null,
            'start_time' => $startTime,
            'finish_time' => $finishTime,
            'mp_1' => $mps[1],
            'mp_2' => $mps[2],
            'mp_3' => $mps[3],
            'mp_4' => $mps[4],
            'mp_5' => $mps[5],
            'mp_6' => $mps[6],
            'man_power' => $mpCount > 0 ? $mpCount : null,
            'man_hour' => $manHour,
            'category' => 'PAINTING',
            'aoc' => $opResolved['aoc'],
            'operator_name' => $opResolved['operator_name'],
            'type' => $acType !== '' ? $acType : null,
            'ac_status' => $acStatus !== '' ? $acStatus : null,
            'plan_station' => $station,
            'act_station' => $station,
            'shift' => $shift !== '' ? $shift : null,
            'task_type' => $taskType !== '' ? $taskType : 'UNSCHEDULE',
            'doc_type' => $docType !== '' ? $docType : null,
            'remarks' => trim((string) ($row['remarks'] ?? $row['reason_open'] ?? '')) ?: null,
            'status' => $status,
            'is_submitted' => true,
            'import_source' => 'painting_report',
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function parseReportDate(?string $rawDate, ?string $fallbackStartTimestamp): ?string
    {
        foreach ([$rawDate, $fallbackStartTimestamp] as $candidate) {
            if ($candidate === null || trim($candidate) === '') {
                continue;
            }

            $trimmed = trim($candidate);
            if (is_numeric($trimmed)) {
                $num = (float) $trimmed;
                if ($num >= 25000 && $num <= 70000) {
                    try {
                        return ExcelDate::excelToDateTimeObject($num)->format('Y-m-d');
                    } catch (\Throwable) {
                    }
                }

                continue;
            }

            $translated = (string) preg_replace(
                [
                    '/\bJanuari\b/i', '/\bFebruari\b/i', '/\bPebruari\b/i', '/\bMaret\b/i',
                    '/\bMei\b/i', '/\bJuni\b/i', '/\bJuli\b/i', '/\bAgustus\b/i',
                    '/\bAgu\b/i', '/\bAgst\b/i', '/\bOkt\b/i', '/\bOktober\b/i',
                    '/\bNop\b/i', '/\bNopember\b/i', '/\bDes\b/i', '/\bDesember\b/i',
                ],
                [
                    'January', 'February', 'February', 'March',
                    'May', 'June', 'July', 'August',
                    'Aug', 'Aug', 'Oct', 'October',
                    'Nov', 'November', 'Dec', 'December',
                ],
                $trimmed
            );

            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})(?:\s+.*)?$/', $translated, $m)) {
                try {
                    return Carbon::createFromFormat('j/n/Y', ((int) $m[1]).'/'.((int) $m[2]).'/'.$m[3])->format('Y-m-d');
                } catch (\Throwable) {
                }
            }

            try {
                return Carbon::parse($translated)->format('Y-m-d');
            } catch (\Throwable) {
            }
        }

        return null;
    }

    private function normalizeTime(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '' || trim($raw) === '-') {
            return null;
        }

        $t = trim($raw);
        if (is_numeric($t)) {
            $num = (float) $t;
            if ($num >= 0 && $num < 2) {
                $totalMinutes = (int) round(($num - floor($num)) * 1440);
                $h = intdiv($totalMinutes, 60) % 24;
                $m = $totalMinutes % 60;

                return sprintf('%02d:%02d', $h, $m);
            }
        }

        $t = str_replace('.', ':', $t);
        if (preg_match('/^(\d{1,2}):(\d{2})/', $t, $m)) {
            $h = ((int) $m[1]) % 24;
            $min = min(59, (int) $m[2]);

            return sprintf('%02d:%02d', $h, $min);
        }

        return mb_substr($t, 0, 16);
    }

    private function computeManHours(?string $start, ?string $finish, int $mpCount): ?float
    {
        if ($start === null || $finish === null) {
            return null;
        }

        if (! preg_match('/^(\d{2}):(\d{2})$/', $start, $sm) || ! preg_match('/^(\d{2}):(\d{2})$/', $finish, $fm)) {
            return null;
        }

        $startMin = ((int) $sm[1]) * 60 + (int) $sm[2];
        $finishMin = ((int) $fm[1]) * 60 + (int) $fm[2];
        $diffMin = $finishMin - $startMin;
        if ($diffMin < 0) {
            $diffMin += 1440; // Overnight shift (e.g., 23:00 -> 01:00)
        }
        if ($diffMin <= 0 || $diffMin > 960) {
            return null;
        }

        return round(($diffMin / 60) * max(1, $mpCount), 2);
    }

    /**
     * @param  array<int, array<string, mixed>>  $batch
     * @param  array{imported: int, updated: int, skipped: int}  $stats
     */
    private function flushBatch(array $batch, array &$stats): void
    {
        DB::transaction(function () use ($batch, &$stats): void {
            $externalIds = array_values(array_filter(array_column($batch, 'external_row_id')));
            $existingByExt = [];

            if ($externalIds !== []) {
                $existingByExt = DB::table('nsrdi_logs')
                    ->where('category', 'PAINTING')
                    ->whereIn('external_row_id', $externalIds)
                    ->pluck('id', 'external_row_id')
                    ->all();
            }

            $toInsert = [];
            foreach ($batch as $row) {
                $extId = $row['external_row_id'];
                if ($extId !== null && isset($existingByExt[$extId])) {
                    $updateData = $row;
                    unset($updateData['created_at']);
                    DB::table('nsrdi_logs')->where('id', $existingByExt[$extId])->update($updateData);
                    $stats['updated']++;
                } else {
                    $toInsert[] = $row;
                    $stats['imported']++;
                }
            }

            if ($toInsert !== []) {
                foreach (array_chunk($toInsert, 100) as $chunk) {
                    DB::table('nsrdi_logs')->insert($chunk);
                }
            }
        });

        // Bulk DB::table writes bypass NsrdiLog Eloquent events, so close matching NSRDI Overdue docs explicitly
        foreach ($batch as $row) {
            if (strtolower((string) ($row['status'] ?? '')) === 'closed' && ! empty($row['nsrdi_number'])) {
                NsrdiOverdueSync::closeMatchingNumber(
                    (string) $row['nsrdi_number'],
                    $row['close_date'] ?? $row['plan_date'] ?? $row['report_date'] ?? null,
                    $row['remarks'] ?? null,
                    'daily_report'
                );
            }
        }
    }
}
