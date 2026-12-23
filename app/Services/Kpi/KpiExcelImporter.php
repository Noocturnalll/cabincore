<?php

namespace App\Services\Kpi;

use App\Models\DocumentAccuracy;
use App\Models\LgtRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use XMLReader;
use ZipArchive;

/**
 * Imports the two Excel KPI books that stations keep today:
 *  "KPI Document Accuracy"  sheet DATA   per station and day: CML / NSRDI reported and missed (recorded = reported - missed)
 *  "LGT Monitoring"         sheet DATA   one row per long-ground-time aircraft, CBM and AIEC result
 * Both are re-runnable: rows are matched on their natural key and updated.
 */
class KpiExcelImporter
{
    /** The LGT sheet is formatted down to row 1,048,576; only rows up to the last filled date are read. */
    private const MAX_ROWS = 60000;

    /** @return array{read: int, saved: int, from: ?string, to: ?string} */
    public function importDocumentAccuracy(string $path, bool $dryRun = false): array
    {
        $ws = $this->sheet($path, 'DATA');
        $stats = ['read' => 0, 'saved' => 0, 'from' => null, 'to' => null];
        $days = [];

        for ($r = 1, $last = $ws->getHighestDataRow(); $r <= $last; $r++) {
            $date = $this->date($ws->getCell("A$r")->getValue());
            $station = strtoupper(trim((string) $ws->getCell("B$r")->getValue()));
            if (! $date || $station === '' || ! is_numeric($ws->getCell("C$r")->getValue()) && ! is_numeric($ws->getCell("D$r")->getValue())) {
                continue;
            }
            $cml = (int) $ws->getCell("C$r")->getValue();
            $nsrdi = (int) $ws->getCell("D$r")->getValue();
            if ($cml + $nsrdi === 0 && ! trim((string) $ws->getCell("M$r")->getValue())) {
                continue;   // pre-filled future days
            }
            $stats['read']++;

            $row = [
                'cml_reported' => $cml,
                'nsrdi_reported' => $nsrdi,
                'cml_missed' => min($cml, max(0, (int) $this->plain($ws, "G$r"))),
                'nsrdi_missed' => min($nsrdi, max(0, (int) $this->plain($ws, "H$r"))),
                'remarks' => trim((string) $ws->getCell("M$r")->getValue()) ?: null,
            ];
            // The sheet can list a station twice on one day; its own SUMIFS adds them up, so do the same
            $key = $date.'|'.$station;
            if (isset($days[$key])) {
                foreach (['cml_reported', 'nsrdi_reported', 'cml_missed', 'nsrdi_missed'] as $k) {
                    $days[$key][$k] += $row[$k];
                }
                $days[$key]['remarks'] = collect([$days[$key]['remarks'], $row['remarks']])->filter()->unique()->implode('; ') ?: null;
            } else {
                $days[$key] = ['work_date' => $date, 'station' => $station] + $row;
            }
            $stats['from'] = $stats['from'] === null ? $date : min($stats['from'], $date);
            $stats['to'] = $stats['to'] === null ? $date : max($stats['to'], $date);
        }

        $stats['saved'] = count($days);
        if (! $dryRun) {
            // Plain upsert with Y-m-d strings, so the date column keeps one format (queries compare it as text)
            $now = now();
            foreach (array_chunk(array_values($days), 500) as $chunk) {
                DocumentAccuracy::upsert(
                    array_map(fn ($d) => $d + ['created_at' => $now, 'updated_at' => $now], $chunk),
                    ['work_date', 'station'],
                    ['cml_reported', 'nsrdi_reported', 'cml_missed', 'nsrdi_missed', 'remarks', 'updated_at']
                );
            }
        }

        return $stats;
    }

    /**
     * @param  array<int, string>|string|null  $onlyStation
     * @return array{read: int, saved: int, from: ?string, to: ?string, skipped: int}
     */
    public function importLgt(string $path, bool $dryRun = false, ?string $sheet = null, array|string|null $onlyStation = null): array
    {
        $allowedStations = null;
        if (is_string($onlyStation)) {
            $clean = strtoupper(trim($onlyStation));
            $allowedStations = $clean !== '' ? [$clean] : null;
        } elseif (is_array($onlyStation)) {
            $allowedStations = array_values(array_unique(array_filter(array_map(
                static fn (mixed $s): string => strtoupper(trim((string) $s)),
                $onlyStation
            ))));
        }

        $stats = ['read' => 0, 'saved' => 0, 'skipped' => 0, 'from' => null, 'to' => null];

        [$cols, $rows] = $this->readLgtRows($path, $sheet);

        $batch = [];
        $get = fn (string $key, array $row, int $nth = 0) => isset($cols[$key][$nth]) ? ($row[$cols[$key][$nth]] ?? null) : null;

        foreach ($rows as $r => $row) {
            if ($r <= $cols['_header']) {
                continue;
            }

            $date = $this->date($get('date', $row));
            $reg = strtoupper(trim((string) $get('reg', $row)));
            $station = strtoupper(trim((string) $get('station', $row)));
            if (! $date || $reg === '' || $reg === '-' || $station === '' || $station === '-') {
                continue;
            }
            if ($allowedStations !== null && ! in_array($station, $allowedStations, true)) {
                continue;
            }
            $stats['read']++;

            $cbmStatus = $this->status($get('status', $row, 0));
            $aiecStatus = $this->status($get('status', $row, 1));
            if (! $cbmStatus && ! $aiecStatus) {
                $stats['skipped']++;

                continue;
            }

            $sta = $this->clock($get('sta', $row));
            $rowData = [
                'aoc' => $this->text($get('aoc', $row), 40),
                'std_time' => $this->clock($get('std', $row)),
                'cbm_action' => $this->text($get('action', $row, 0)),
                'cbm_mp' => $this->text($get('mp', $row, 0)),
                'cbm_status' => $cbmStatus,
                'aiec_action' => $this->text($get('action', $row, 1)),
                'aiec_mp' => $this->text($get('mp', $row, 1)),
                'aiec_status' => $aiecStatus,
                'reason' => $this->text($get('reason', $row, 0)) ?? $this->text($get('reason', $row, 1)),
                'import_source' => 'excel_import',
            ];
            $batch[] = ['work_date' => $date, 'station' => $station, 'aircraft_registration' => $reg, 'sta_time' => $sta] + $rowData;
            $stats['saved']++;
            $stats['from'] = $stats['from'] === null ? $date : min($stats['from'], $date);
            $stats['to'] = $stats['to'] === null ? $date : max($stats['to'], $date);
        }

        // A task row has no natural key (one aircraft can have several tasks in the same long ground time), so a re-import
        // replaces the whole date range found in the file instead of adding to it.
        if (! $dryRun && $batch) {
            DB::transaction(function () use ($batch, $stats, $allowedStations) {
                $deleteQuery = LgtRecord::whereDate('work_date', '>=', $stats['from'])
                    ->whereDate('work_date', '<=', $stats['to']);
                if ($allowedStations !== null) {
                    $deleteQuery->whereIn('station', $allowedStations);
                }
                $deleteQuery->delete();

                $now = now();
                foreach (array_chunk($batch, 500) as $chunk) {
                    LgtRecord::insert(array_map(fn ($r) => $r + ['created_at' => $now, 'updated_at' => $now], $chunk));
                }
            });
        }

        return $stats;
    }

    /**
     * Read LGT rows (1-based row => 1-based col => value) and resolved header column map.
     * Uses fast ZipArchive + XMLReader streaming for .xlsx/.xlsm so 1M-row formatted workbooks don't OOM.
     *
     * @return array{0: array<string, mixed>, 1: array<int, array<int, mixed>>}
     */
    private function readLgtRows(string $path, ?string $preferredSheet): array
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($ext, ['xlsx', 'xlsm', ''], true) && class_exists(ZipArchive::class)) {
            $zip = new ZipArchive;
            if ($zip->open($path) === true) {
                try {
                    if ($zip->locateName('xl/workbook.xml') !== false) {
                        return $this->readLgtRowsFromXlsxZip($zip, $preferredSheet);
                    }
                } finally {
                    $zip->close();
                }
            }
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $reader->setReadFilter(new class(self::MAX_ROWS) implements IReadFilter
        {
            public function __construct(private int $max) {}

            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                return $row <= $this->max && strlen($columnAddress) === 1;
            }
        });
        $spreadsheet = $reader->load($path);

        foreach ($this->candidateSheetNames($spreadsheet->getSheetNames(), $preferredSheet) as $candidate) {
            $ws = $spreadsheet->getSheetByName($candidate);
            if (! $ws) {
                continue;
            }
            $rows = [];
            $highestCol = min(26, Coordinate::columnIndexFromString($ws->getHighestDataColumn()));
            $highestRow = min(self::MAX_ROWS, $ws->getHighestDataRow());
            for ($r = 1; $r <= $highestRow; $r++) {
                $rowVals = [];
                for ($c = 1; $c <= $highestCol; $c++) {
                    $v = $ws->getCell([$c, $r])->getValue();
                    if ($v !== null && $v !== '') {
                        $rowVals[$c] = $v;
                    }
                }
                if ($rowVals !== []) {
                    $rows[$r] = $rowVals;
                }
            }
            $cols = $this->detectLgtColumnsFromRows($rows);
            if ($cols !== null) {
                return [$cols, $rows];
            }
        }

        throw new \RuntimeException('Header sheet LGT tidak dikenali (butuh DATE, STATION, AC REG, STATUS sesuai format LGT Monitoring).');
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<int, array<int, mixed>>}
     */
    private function readLgtRowsFromXlsxZip(ZipArchive $zip, ?string $preferredSheet): array
    {
        $sheetMap = $this->xlsxSheetMap($zip);
        if ($sheetMap === []) {
            throw new \RuntimeException('Workbook XLSX tidak memiliki worksheet yang dapat dibaca.');
        }

        $candidates = $this->candidateSheetNames(array_keys($sheetMap), $preferredSheet);
        $sharedStrings = null;

        foreach ($candidates as $sheetName) {
            $xmlPath = $sheetMap[$sheetName] ?? null;
            if (! $xmlPath) {
                continue;
            }

            if ($sharedStrings === null) {
                $sharedStrings = $this->xlsxSharedStrings($zip);
            }

            // First inspect rows 1..6 to verify this sheet matches the LGT Monitoring header structure
            $headerRows = $this->xlsxReadSheetRows($zip, $xmlPath, $sharedStrings, 6);
            $cols = $this->detectLgtColumnsFromRows($headerRows);
            if ($cols === null) {
                continue;
            }

            $rows = $this->xlsxReadSheetRows($zip, $xmlPath, $sharedStrings, self::MAX_ROWS);

            return [$cols, $rows];
        }

        throw new \RuntimeException('Header sheet LGT tidak dikenali (butuh DATE, STATION, AC REG, STATUS sesuai format LGT Monitoring).');
    }

    /**
     * @param  array<int, string>  $available
     * @return array<int, string>
     */
    private function candidateSheetNames(array $available, ?string $preferredSheet): array
    {
        $order = [];
        if ($preferredSheet !== null && $preferredSheet !== '') {
            foreach ($available as $name) {
                if (strcasecmp($name, $preferredSheet) === 0) {
                    $order[] = $name;
                }
            }
        }

        foreach (['DATA', 'Detail Jadwal LGT', 'BACKDATE 6-12 OCT'] as $priority) {
            foreach ($available as $name) {
                if (strcasecmp($name, $priority) === 0 && ! in_array($name, $order, true)) {
                    $order[] = $name;
                }
            }
        }

        foreach ($available as $name) {
            if (! in_array($name, $order, true)) {
                $order[] = $name;
            }
        }

        return $order;
    }

    /**
     * @return array<string, string> sheetName => zip entry path
     */
    private function xlsxSheetMap(ZipArchive $zip): array
    {
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $wbXml = $zip->getFromName('xl/workbook.xml');
        if ($relsXml === false || $wbXml === false) {
            return [];
        }

        $targets = [];
        $xr = new XMLReader;
        if ($xr->XML($relsXml)) {
            while ($xr->read()) {
                if ($xr->nodeType === XMLReader::ELEMENT && $xr->localName === 'Relationship') {
                    $id = (string) $xr->getAttribute('Id');
                    $target = ltrim((string) $xr->getAttribute('Target'), '/');
                    if (! str_starts_with($target, 'xl/')) {
                        $target = 'xl/'.$target;
                    }
                    $targets[$id] = $target;
                }
            }
            $xr->close();
        }

        $sheets = [];
        $xr = new XMLReader;
        if ($xr->XML($wbXml)) {
            while ($xr->read()) {
                if ($xr->nodeType === XMLReader::ELEMENT && $xr->localName === 'sheet') {
                    $name = (string) $xr->getAttribute('name');
                    $rid = (string) ($xr->getAttributeNs('id', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships')
                        ?: $xr->getAttribute('r:id'));
                    if ($name !== '' && isset($targets[$rid])) {
                        $sheets[$name] = $targets[$rid];
                    }
                }
            }
            $xr->close();
        }

        return $sheets;
    }

    /**
     * @return array<int, string>
     */
    private function xlsxSharedStrings(ZipArchive $zip): array
    {
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml === false) {
            return [];
        }

        $strings = [];
        $xr = new XMLReader;
        if (! $xr->XML($ssXml)) {
            return [];
        }

        $inSi = false;
        $inRPh = false;
        $buf = '';
        while ($xr->read()) {
            if ($xr->nodeType === XMLReader::ELEMENT) {
                if ($xr->localName === 'si') {
                    $inSi = true;
                    $buf = '';
                } elseif ($inSi && $xr->localName === 'rPh') {
                    $inRPh = true;
                } elseif ($inSi && ! $inRPh && $xr->localName === 't') {
                    $buf .= $xr->readString();
                }
            } elseif ($xr->nodeType === XMLReader::END_ELEMENT) {
                if ($xr->localName === 'rPh') {
                    $inRPh = false;
                } elseif ($xr->localName === 'si') {
                    $strings[] = $buf;
                    $inSi = false;
                    $inRPh = false;
                }
            }
        }
        $xr->close();

        return $strings;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @return array<int, array<int, mixed>>
     */
    private function xlsxReadSheetRows(ZipArchive $zip, string $entryPath, array $sharedStrings, int $maxRow): array
    {
        $xml = $zip->getFromName($entryPath);
        if ($xml === false) {
            return [];
        }

        $rows = [];
        $xr = new XMLReader;
        if (! $xr->XML($xml)) {
            return [];
        }

        $curRow = 0;
        $rowCells = [];
        while ($xr->read()) {
            if ($xr->nodeType === XMLReader::ELEMENT && $xr->localName === 'row') {
                $curRow = (int) $xr->getAttribute('r');
                if ($curRow > $maxRow) {
                    break;
                }
                $rowCells = [];
            } elseif ($xr->nodeType === XMLReader::ELEMENT && $xr->localName === 'c') {
                if ($curRow <= 0 || $curRow > $maxRow) {
                    continue;
                }
                $ref = (string) $xr->getAttribute('r');
                if (! preg_match('/^([A-Z])\d+$/', $ref, $m)) {
                    // Skip columns past Z (AA+) and malformed refs to avoid huge trailing empty columns
                    continue;
                }
                $colIdx = ord($m[1]) - 64;
                $type = (string) $xr->getAttribute('t');
                $val = null;
                if (! $xr->isEmptyElement) {
                    while ($xr->read()) {
                        if ($xr->nodeType === XMLReader::ELEMENT && $xr->localName === 'v') {
                            $raw = $xr->readString();
                            $val = $type === 's' ? ($sharedStrings[(int) $raw] ?? '') : $raw;
                        } elseif ($xr->nodeType === XMLReader::ELEMENT && $xr->localName === 'is') {
                            $val = $xr->readString();
                        } elseif ($xr->nodeType === XMLReader::END_ELEMENT && $xr->localName === 'c') {
                            break;
                        }
                    }
                }
                if ($val !== null && $val !== '') {
                    $rowCells[$colIdx] = $val;
                }
            } elseif ($xr->nodeType === XMLReader::END_ELEMENT && $xr->localName === 'row') {
                if ($rowCells !== []) {
                    $rows[$curRow] = $rowCells;
                }
            }
        }
        $xr->close();

        return $rows;
    }

    /**
     * Column positions by header name; names that repeat (MP INCH, STATUS, ACTION TAKEN ...) keep every position in order:
     * the first is the CBM block, the second the AIEC block.
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @return array<string, mixed>|null key => list of 1-based columns; '_header' => header row
     */
    private function detectLgtColumnsFromRows(array $rows): ?array
    {
        for ($row = 1; $row <= 6; $row++) {
            if (empty($rows[$row])) {
                continue;
            }
            $cols = ['_header' => $row];
            foreach ($rows[$row] as $c => $rawName) {
                $name = strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) $rawName)));
                $key = match (true) {
                    $name === 'DATE' => 'date',
                    $name === 'AC REG' => 'reg',
                    $name === 'AOC' => 'aoc',
                    $name === 'STA' => 'sta',
                    $name === 'STD' => 'std',
                    $name === 'STATION' => 'station',
                    str_starts_with($name, 'ACTION TAKEN') => 'action',
                    str_starts_with($name, 'MP') => 'mp',
                    str_starts_with($name, 'STATUS') => 'status',
                    str_starts_with($name, 'REASON') => 'reason',
                    default => null,
                };
                if ($key) {
                    $cols[$key][] = (int) $c;
                }
            }
            // The first header cell is the date; the station is either the first of two "STA" columns
            // (Station + Scheduled Time of Arrival) or the untitled column right after DATE.
            if (isset($cols['date'], $cols['reg'], $cols['status'])) {
                if (! isset($cols['station'])) {
                    if (isset($cols['sta']) && count($cols['sta']) >= 2) {
                        $cols['station'] = [array_shift($cols['sta'])];
                    } elseif (! isset($rows[$row][$cols['date'][0] + 1])) {
                        $cols['station'] = [$cols['date'][0] + 1];
                    }
                }
                if (isset($cols['station'])) {
                    return $cols;
                }
            }
        }

        return null;
    }

    private function sheet(string $path, string $name, ?int $maxRows = null): Worksheet
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly([$name]);
        if ($maxRows) {
            $reader->setReadFilter(new class($maxRows) implements IReadFilter
            {
                public function __construct(private int $max) {}

                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row <= $this->max;
                }
            });
        }

        return $reader->load($path)->getSheetByName($name);
    }

    /** A formula cell is read as the value Excel last calculated. */
    private function plain(Worksheet $ws, string $address): mixed
    {
        $cell = $ws->getCell($address);

        return $cell->isFormula() ? $cell->getOldCalculatedValue() : $cell->getValue();
    }

    private function date(mixed $value): ?string
    {
        if (is_numeric($value) && $value > 30000) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString();
        }
        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse($value)->toDateString();
            } catch (\Throwable) {
            }
        }

        return null;
    }

    private function clock(mixed $value): ?string
    {
        if (is_numeric($value) && (float) $value >= 0 && (float) $value < 1) {
            $minutes = (int) round((float) $value * 1440);

            return sprintf('%02d:%02d', intdiv($minutes, 60) % 24, $minutes % 60);
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed !== '' && $trimmed !== '-' && preg_match('/^(\d{1,2})[:.](\d{2})(?::\d{2})?$/', $trimmed, $m)) {
                $h = (int) $m[1];
                $min = (int) $m[2];
                if ($h >= 0 && $h <= 23 && $min >= 0 && $min <= 59) {
                    return sprintf('%02d:%02d', $h, $min);
                }
            }
        }

        return null;
    }

    private function status(mixed $value): ?string
    {
        $s = strtoupper(trim((string) $value));

        return in_array($s, ['CLOSED', 'CANCEL', 'OPEN'], true) ? $s : null;
    }

    private function text(mixed $value, int $maxLength = 250): ?string
    {
        $t = trim((string) preg_replace('/\s+/', ' ', (string) $value));

        return ($t === '' || $t === '-') ? null : mb_substr($t, 0, $maxLength);
    }
}
