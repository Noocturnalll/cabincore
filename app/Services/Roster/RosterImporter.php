<?php

namespace App\Services\Roster;

use App\Models\RosterEntry;
use App\Models\ShiftCode;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Imports the monthly roster workbook ("ROSTER CLUSTER CBM ..."): one sheet per station, one row per employee,
 * one column per date, each cell a shift code (P40, M21, S12 ...). Column "DIV" holds the team.
 * The "Code" sheet maps codes to PAGI / SIANG / MALAM. Re-running replaces the dates found in the file per station.
 */
class RosterImporter
{
    /** Sheets that are summaries, not stations. */
    private const NOT_STATIONS = ['DAILY REPORT MP', 'MP SHIFT', 'MP DAILY', 'CODE'];

    /** @var array<string, array{shift: ?string, time: ?string, label: ?string}> */
    public const DEFAULT_STATUS_CODES = [
        'P00' => ['shift' => null, 'time' => null, 'label' => 'TRAINING'],
        'TR' => ['shift' => null, 'time' => null, 'label' => 'TRAINING'],
        'TRN' => ['shift' => null, 'time' => null, 'label' => 'TRAINING'],
        'SPD' => ['shift' => null, 'time' => null, 'label' => 'SPD'],
        'ASM' => ['shift' => null, 'time' => null, 'label' => 'ASSESSMENT'],
        'OFF' => ['shift' => null, 'time' => null, 'label' => 'OFF'],
        'C' => ['shift' => null, 'time' => null, 'label' => 'CUTI'],
        'S' => ['shift' => null, 'time' => null, 'label' => 'SAKIT'],
        'A' => ['shift' => null, 'time' => null, 'label' => 'ALPHA'],
    ];

    /** @var array<string, array{shift: ?string, time: ?string, label: ?string}> */
    private array $codes = [];

    /** @return array{stations: int, entries: int, duplicates: int, unknown_codes: array<string, int>, from: ?string, to: ?string} */
    public function import(string $path, bool $dryRun = false): array
    {
        @ini_set('memory_limit', '1G');

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);

        $sheetNames = $reader->listWorksheetNames($path);
        $hasSumberRoaster = in_array('SUMBER_ROASTER', $sheetNames, true) || in_array('SUMBER_ROSTER', $sheetNames, true);
        if ($hasSumberRoaster) {
            $loadSheets = array_values(array_intersect($sheetNames, ['SUMBER_ROASTER', 'SUMBER_ROSTER', 'SETTING', 'Code', 'CODE', 'KEHADIRAN ', 'KEHADIRAN']));
            $reader->setLoadSheetsOnly($loadSheets);
        }

        $book = $reader->load($path);

        $codeSheet = $book->getSheetByName('Code');
        $this->codes = $codeSheet ? $this->readCodes($codeSheet) : $this->loadDatabaseCodes();
        foreach (self::DEFAULT_STATUS_CODES as $defCode => $defMeta) {
            if (! isset($this->codes[$defCode]) || in_array($defCode, ['C', 'S', 'A', 'P00', 'TR', 'TRN', 'SPD', 'ASM', 'OFF'], true)) {
                $this->codes[$defCode] = $defMeta;
            }
        }
        if (! $dryRun) {
            $this->saveCodes();
        }

        $sumberRoaster = $book->getSheetByName('SUMBER_ROASTER') ?? $book->getSheetByName('SUMBER_ROSTER');
        if ($sumberRoaster !== null) {
            return $this->importSumberRoaster($book, $sumberRoaster, $dryRun);
        }

        $stats = ['stations' => 0, 'entries' => 0, 'duplicates' => 0, 'unknown_codes' => [], 'from' => null, 'to' => null];
        foreach ($book->getAllSheets() as $ws) {
            if (in_array(strtoupper(trim($ws->getTitle())), self::NOT_STATIONS, true)) {
                continue;
            }
            $rows = $this->readStation($ws, $stats);
            if (! $rows) {
                continue;
            }
            $stats['stations']++;
            $stats['entries'] += count($rows);
            if (! $dryRun) {
                $this->store(strtoupper(trim($ws->getTitle())), $rows);
            }
        }
        arsort($stats['unknown_codes']);

        return $stats;
    }

    /** Shift for a roster code; a code missing from the Code sheet is guessed from its first letter. */
    public function shiftOf(string $code): ?string
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return null;
        }
        if (array_key_exists($code, self::DEFAULT_STATUS_CODES) || in_array($code, ['CT', 'CUTI', 'AL', 'SK', 'SKT', 'SAKIT', 'TRAINING', 'ASSESSMENT', 'LIBUR'], true)) {
            return null;
        }
        if (str_starts_with($code, 'TR') || str_starts_with($code, 'SPD') || str_starts_with($code, 'ASM')) {
            return null;
        }
        if (isset($this->codes[$code])) {
            return $this->codes[$code]['shift'];
        }

        return match (true) {
            in_array($code, ['PAGI', 'SIANG', 'MALAM'], true) => $code,
            (bool) preg_match('/^P\d/', $code) && $code !== 'P00' => 'PAGI',
            (bool) preg_match('/^S\d/', $code) => 'SIANG',
            (bool) preg_match('/^M\d/', $code) => 'MALAM',
            default => null,
        };
    }

    /** @return array<string, array{shift: ?string, time: ?string, label: ?string}> */
    private function loadDatabaseCodes(): array
    {
        $codes = [];
        foreach (ShiftCode::all(['code', 'shift', 'time_range', 'label']) as $sc) {
            $k = strtoupper(trim((string) $sc->code));
            if ($k !== '') {
                $codes[$k] = [
                    'shift' => $sc->shift ? strtoupper(trim((string) $sc->shift)) : null,
                    'time' => $sc->time_range,
                    'label' => $sc->label,
                ];
            }
        }

        return $codes;
    }

    /** @return array<string, array{shift: ?string, time: ?string, label: ?string}> */
    private function readCodes(Worksheet $ws): array
    {
        $codes = [];
        // Columns: A/B morning, C/D afternoon, E/F night, G/H other (P00 = training, OFF ...)
        foreach ([['A', 'B', 'PAGI'], ['C', 'D', 'SIANG'], ['E', 'F', 'MALAM'], ['G', 'H', null]] as [$codeCol, $timeCol, $shift]) {
            for ($r = 2, $last = $ws->getHighestDataRow(); $r <= $last; $r++) {
                $code = strtoupper(trim((string) $ws->getCell("$codeCol$r")->getValue()));
                if ($code === '' || isset($codes[$code])) {
                    continue;
                }
                $time = trim((string) $ws->getCell("$timeCol$r")->getValue());
                $codes[$code] = [
                    'shift' => $shift,
                    'time' => preg_match('/^\d{1,2}:\d{2}\s*-\s*\d{1,2}:\d{2}$/', $time) ? str_replace(' ', '', $time) : null,
                    'label' => $shift === null || ! preg_match('/\d/', $time) ? ($time ?: null) : null,
                ];
            }
        }
        // "S" (sick) and "C" (leave) sit under the morning column of the Code sheet but are absences
        foreach (['S', 'C'] as $absence) {
            $codes[$absence] = ['shift' => null, 'time' => null, 'label' => $absence === 'S' ? 'SAKIT' : 'CUTI'];
        }

        return $codes;
    }

    private function saveCodes(): void
    {
        foreach ($this->codes as $code => $c) {
            ShiftCode::updateOrCreate(['code' => $code], ['shift' => $c['shift'], 'time_range' => $c['time'], 'label' => $c['label']]);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function readStation(Worksheet $ws, array &$stats): array
    {
        $highestCol = Coordinate::columnIndexFromString($ws->getHighestDataColumn());
        $highestRow = $ws->getHighestDataRow();

        $dates = [];
        $teamCol = null;
        for ($c = 5; $c <= $highestCol; $c++) {
            $v = $ws->getCell([$c, 2])->getValue();
            if (is_numeric($v) && $v > 40000) {
                $dates[$c] = Carbon::instance(ExcelDate::excelToDateTimeObject((float) $v))->toDateString();
            } elseif (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($v))) {
                $dates[$c] = trim($v);
            }
            // the team column is titled DIV, on row 2 or 3 depending on the sheet
            foreach ([2, 3] as $titleRow) {
                if (strtoupper(trim((string) $ws->getCell([$c, $titleRow])->getValue())) === 'DIV') {
                    $teamCol = $c;
                }
            }
        }
        if (! $dates) {
            return [];
        }
        // Some sheets do not title the team column: it is the one right after the last date
        $teamCol ??= max(array_keys($dates)) + 1;

        $rows = [];
        $seen = [];
        for ($r = 4; $r <= $highestRow; $r++) {
            $id = $this->id($ws->getCell([3, $r])->getValue());
            if (! $id) {
                continue;
            }
            $name = trim((string) $ws->getCell([2, $r])->getValue());
            $position = trim((string) $ws->getCell([4, $r])->getValue());
            $team = $teamCol ? strtoupper(trim((string) $ws->getCell([$teamCol, $r])->getValue())) : '';

            foreach ($dates as $c => $date) {
                $code = strtoupper(trim((string) $ws->getCell([$c, $r])->getValue()));
                if ($code === '') {
                    continue;   // empty cell = no entry (not a working day)
                }
                // The same person can be listed twice on one sheet; the first row wins so nobody counts double
                if (isset($seen[$date.'|'.$id])) {
                    $stats['duplicates']++;

                    continue;
                }
                $seen[$date.'|'.$id] = true;
                $shift = $this->shiftOf($code);
                if (! isset($this->codes[$code]) && $shift === null && ! array_key_exists($code, self::DEFAULT_STATUS_CODES)) {
                    $stats['unknown_codes'][$code] = ($stats['unknown_codes'][$code] ?? 0) + 1;
                }
                $rows[] = [
                    'work_date' => $date, 'employee_id' => $id, 'employee_name' => $name ?: null, 'position' => $position ?: null,
                    'team' => $team ?: null, 'shift_code' => $code, 'shift' => $shift,
                ];
                $stats['from'] = $stats['from'] === null ? $date : min($stats['from'], $date);
                $stats['to'] = $stats['to'] === null ? $date : max($stats['to'], $date);
            }
        }

        return $rows;
    }

    /** @param  array<int, array<string, mixed>>  $rows */
    private function store(string $station, array $rows): void
    {
        $dates = array_column($rows, 'work_date');
        $now = now();

        DB::transaction(function () use ($station, $rows, $dates, $now) {
            RosterEntry::where('station', $station)
                ->whereDate('work_date', '>=', min($dates))->whereDate('work_date', '<=', max($dates))->delete();

            foreach (array_chunk($rows, 500) as $chunk) {
                RosterEntry::insert(array_map(fn ($r) => $r + ['station' => $station, 'created_at' => $now, 'updated_at' => $now], $chunk));
            }
        });
    }

    /**
     * Imports unified cluster roster from SUMBER_ROASTER sheet.
     *
     * @return array{stations: int, entries: int, duplicates: int, unknown_codes: array<string, int>, from: ?string, to: ?string}
     */
    private function importSumberRoaster($book, Worksheet $ws, bool $dryRun = false): array
    {
        $settingSheet = $book->getSheetByName('SETTING');
        $month = 11;
        $year = 2026;
        if ($settingSheet) {
            $mVal = $settingSheet->getCell('C3')->getValue();
            $yVal = $settingSheet->getCell('C4')->getValue();
            if (is_numeric($mVal) && (int) $mVal >= 1 && (int) $mVal <= 12) {
                $month = (int) $mVal;
            }
            if (is_numeric($yVal) && (int) $yVal >= 2020 && (int) $yVal <= 2040) {
                $year = (int) $yVal;
            }
        } else {
            $kSheet = $book->getSheetByName('KEHADIRAN ') ?? $book->getSheetByName('KEHADIRAN');
            if ($kSheet) {
                [$detMonth, $detYear] = $this->detectMonthYearFromSheet($kSheet);
                if ($detMonth) {
                    $month = $detMonth;
                }
                if ($detYear) {
                    $year = $detYear;
                }
            }
        }

        $highestCol = Coordinate::columnIndexFromString($ws->getHighestDataColumn());
        $highestRow = $ws->getHighestDataRow();

        $dates = [];
        for ($c = 4; $c <= $highestCol; $c++) {
            $hVal = $ws->getCell([$c, 1])->getValue();
            if (is_numeric($hVal) && (int) $hVal >= 1 && (int) $hVal <= 31) {
                $dInt = (int) $hVal;
                if (checkdate($month, $dInt, $year)) {
                    $dates[$c] = sprintf('%04d-%02d-%02d', $year, $month, $dInt);
                }
            }
        }

        if (empty($dates)) {
            return ['stations' => 0, 'entries' => 0, 'duplicates' => 0, 'unknown_codes' => [], 'from' => null, 'to' => null];
        }

        $stats = ['stations' => 0, 'entries' => 0, 'duplicates' => 0, 'unknown_codes' => [], 'from' => min($dates), 'to' => max($dates)];
        $rowsByStation = [];
        $seen = [];

        for ($r = 2; $r <= $highestRow; $r++) {
            $rawId = $ws->getCell([1, $r])->getValue();
            $id = $this->extractCleanValue($rawId);
            $cleanId = $this->id($id);
            if (! $cleanId) {
                continue;
            }

            $name = $this->extractCleanValue($ws->getCell([2, $r])->getValue());
            $rawStn = $this->extractCleanValue($ws->getCell([3, $r])->getValue());
            $station = strtoupper(trim((string) $rawStn)) ?: 'CGK';
            if (str_contains($station, ':') || preg_match('/^[A-Z]{3}[A-Z]\d+/', $station)) {
                $station = substr($station, 0, 3);
            }

            foreach ($dates as $c => $date) {
                $rawCode = $ws->getCell([$c, $r])->getValue();
                $code = strtoupper(trim((string) $this->extractCleanValue($rawCode)));
                if ($code === '') {
                    continue; // OFF / unscheduled
                }

                $key = $date.'|'.$cleanId;
                if (isset($seen[$key])) {
                    $stats['duplicates']++;

                    continue;
                }
                $seen[$key] = true;

                $shift = $this->shiftOf($code);
                if (! isset($this->codes[$code]) && $shift === null && ! array_key_exists($code, self::DEFAULT_STATUS_CODES)) {
                    $stats['unknown_codes'][$code] = ($stats['unknown_codes'][$code] ?? 0) + 1;
                }

                $rowsByStation[$station][] = [
                    'work_date' => $date,
                    'employee_id' => $cleanId,
                    'employee_name' => $name ?: null,
                    'position' => null,
                    'team' => null,
                    'shift_code' => $code,
                    'shift' => $shift,
                ];
                $stats['entries']++;
            }
        }

        $stats['stations'] = count($rowsByStation);

        if (! $dryRun) {
            foreach ($rowsByStation as $station => $stnRows) {
                $this->store($station, $stnRows);
            }
        }

        arsort($stats['unknown_codes']);

        return $stats;
    }

    private function extractCleanValue(mixed $val): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }
        if (is_string($val)) {
            if (preg_match('/,\s*"([^"]*)"\s*\)$/', $val, $m)) {
                return trim($m[1]);
            }
            if (preg_match('/,\s*([0-9.]+)\s*\)$/', $val, $m)) {
                return trim($m[1]);
            }
        }

        return trim((string) $val);
    }

    protected function id(mixed $value): ?string
    {
        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }
        $id = strtoupper(trim((string) $value));

        return $id === '' || ! preg_match('/\d/', $id) ? null : $id;
    }

    /** @return array{0: ?int, 1: ?int} */
    private function detectMonthYearFromSheet(Worksheet $ws): array
    {
        $text = (string) ($ws->getCell('A2')->getOldCalculatedValue() ?: $ws->getCell('A2')->getValue());
        $text .= ' '.(string) ($ws->getCell('A3')->getOldCalculatedValue() ?: $ws->getCell('A3')->getValue());

        $months = [
            'JANUARI' => 1, 'FEBRUARI' => 2, 'MARET' => 3, 'APRIL' => 4,
            'MEI' => 5, 'JUNI' => 6, 'JULI' => 7, 'AGUSTUS' => 8,
            'SEPTEMBER' => 9, 'OKTOBER' => 10, 'NOVEMBER' => 11, 'DESEMBER' => 12,
        ];

        $foundMonth = null;
        $foundYear = null;
        foreach ($months as $name => $num) {
            if (stripos($text, $name) !== false) {
                $foundMonth = $num;
                break;
            }
        }
        if (preg_match('/\b(202\d)\b/', $text, $m)) {
            $foundYear = (int) $m[1];
        }

        return [$foundMonth, $foundYear];
    }
}
