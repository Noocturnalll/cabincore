<?php

namespace App\Services\Roster;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\RosterEntry;
use App\Models\ShiftCode;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Imports monthly roster workbooks in any of three supported layouts:
 *  - Monthly Dual / Cluster sheets (e.g. "NOVEMBER 2026", "DESEMBER 2026", RosterMonthlyDualExport)
 *  - SUMBER_ROASTER / SUMBER_ROSTER unified sheet
 *  - Legacy per-station sheets ("CGK", "BTH", ...) with Row 2 dates and "Code" sheet
 *
 * Re-running replaces only the date range and stations present in each imported sheet.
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

    /** @var array<string, array<int, string>> */
    private const MONTHLY_HEADER_ALIASES = [
        'id' => ['no_id', 'id_no', 'id', 'nik', 'employee_id', 'id_karyawan', 'nip'],
        'name' => ['nama', 'name', 'employee', 'nama_karyawan'],
        'station' => ['sta', 'station', 'stn', 'stasiun', 'lokasi'],
        'position' => ['jabatan', 'position'],
        'team' => ['div', 'divisi', 'team'],
    ];

    /** @var array<string, int> */
    private const MONTH_NAMES = [
        'JANUARI' => 1, 'JANUARY' => 1,
        'FEBRUARI' => 2, 'FEBRUARY' => 2,
        'MARET' => 3, 'MARCH' => 3,
        'APRIL' => 4,
        'MEI' => 5, 'MAY' => 5,
        'JUNI' => 6, 'JUNE' => 6,
        'JULI' => 7, 'JULY' => 7,
        'AGUSTUS' => 8, 'AUGUST' => 8,
        'SEPTEMBER' => 9,
        'OKTOBER' => 10, 'OCTOBER' => 10,
        'NOVEMBER' => 11,
        'DESEMBER' => 12, 'DECEMBER' => 12,
    ];

    /** @var array<string, array{shift: ?string, time: ?string, label: ?string}> */
    private array $codes = [];

    /** @return array{stations: int, entries: int, attendance_entries: int, duplicates: int, unknown_codes: array<string, int>, from: ?string, to: ?string} */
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

        $stats = [
            'stations' => 0,
            'entries' => 0,
            'attendance_entries' => 0,
            'duplicates' => 0,
            'unknown_codes' => [],
            'from' => null,
            'to' => null,
        ];
        $uniqueStations = [];
        $dirCache = null;

        foreach ($book->getAllSheets() as $ws) {
            if (in_array(strtoupper(trim($ws->getTitle())), self::NOT_STATIONS, true)) {
                continue;
            }

            $monthly = $this->parseMonthlyClusterSheet($ws, $stats, $dirCache);
            if ($monthly !== null) {
                foreach ($monthly['stations'] as $station => $stnRows) {
                    if (! $stnRows) {
                        continue;
                    }
                    $uniqueStations[$station] = true;
                    $stats['entries'] += count($stnRows);
                    if (! $dryRun) {
                        $this->store($station, $stnRows);
                    }
                }
                if ($monthly['attendance']) {
                    $stats['attendance_entries'] += count($monthly['attendance']);
                    if (! $dryRun) {
                        $this->storeAttendance($monthly['attendance']);
                    }
                }

                continue;
            }

            $rows = $this->readStation($ws, $stats, $dirCache);
            if (! $rows) {
                continue;
            }
            $groupedByStation = [];
            foreach ($rows as $row) {
                $rowSta = strtoupper(trim((string) ($row['station'] ?? $ws->getTitle())));
                if ($rowSta === '') {
                    continue;
                }
                unset($row['station']);
                $groupedByStation[$rowSta][] = $row;
            }
            foreach ($groupedByStation as $station => $stnRows) {
                if (! $stnRows) {
                    continue;
                }
                $uniqueStations[$station] = true;
                $stats['entries'] += count($stnRows);
                if (! $dryRun) {
                    $this->store($station, $stnRows);
                }
            }
        }

        $stats['stations'] = count($uniqueStations);
        arsort($stats['unknown_codes']);

        return $stats;
    }

    /** Shift for a roster code; a code missing from the Code sheet is guessed from its first letter. */
    public function shiftOf(string $code): ?string
    {
        $code = strtoupper(trim($code));
        if ($code === '0FF') {
            $code = 'OFF';
        }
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

    /**
     * @param  array<string, mixed>|null  $dirCache
     * @return array<int, array<string, mixed>>
     */
    private function readStation(Worksheet $ws, array &$stats, ?array &$dirCache = null): array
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
        $sheetStation = strtoupper(trim($ws->getTitle()));
        $dirCache ??= $this->loadEmployeeDirectoryCache();

        $rows = [];
        $seen = [];
        for ($r = 4; $r <= $highestRow; $r++) {
            $rawId = $ws->getCell([3, $r])->getValue();
            $rawName = trim((string) $ws->getCell([2, $r])->getValue());
            $rawPosition = trim((string) $ws->getCell([4, $r])->getValue());
            $sheetTeam = $teamCol ? strtoupper(trim((string) $ws->getCell([$teamCol, $r])->getValue())) : '';

            $profile = $this->resolveEmployeeProfile($rawId, $rawName, $sheetStation, $rawPosition !== '' ? $rawPosition : null, $dirCache);
            $id = $profile !== null ? $profile['nik'] : $this->id($rawId);
            if (! $id) {
                continue;
            }

            $name = $profile !== null ? $profile['name'] : $rawName;
            $station = ($profile !== null && $profile['station'] !== '') ? $profile['station'] : $sheetStation;
            $position = ($profile !== null && $profile['position'] !== '') ? $profile['position'] : $rawPosition;
            $team = ($profile !== null && $profile['canonical_team'] !== null)
                ? $profile['canonical_team']
                : $this->resolveTeam($id, $position !== '' ? $position : null, $sheetTeam, $dirCache);
            $aoc = $profile !== null
                ? Employee::normalizeAiecCgkAoc($profile['aoc'], $station, $profile['division'])
                : null;

            foreach ($dates as $c => $date) {
                $code = strtoupper(trim((string) $ws->getCell([$c, $r])->getValue()));
                if ($code === '') {
                    continue;   // empty cell = no entry (not a working day)
                }
                if ($this->isProfileSeparatedOnDate($profile, $date)) {
                    continue;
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
                    'station' => $station,
                    'work_date' => $date,
                    'employee_id' => $id,
                    'employee_name' => $name !== '' ? $name : null,
                    'position' => $position !== '' ? $position : null,
                    'team' => $team,
                    'aoc' => $aoc,
                    'shift_code' => $code,
                    'shift' => $shift,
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

        DB::transaction(function () use ($station, $rows, $dates, $now): void {
            RosterEntry::where('station', $station)
                ->whereDate('work_date', '>=', min($dates))->whereDate('work_date', '<=', max($dates))->delete();

            foreach (array_chunk($rows, 200) as $chunk) {
                RosterEntry::insert(array_map(fn ($r) => $r + ['station' => $station, 'created_at' => $now, 'updated_at' => $now], $chunk));
            }
        });
    }

    /** @param  array<int, array<string, mixed>>  $rows */
    private function storeAttendance(array $rows): void
    {
        $now = now();

        DB::transaction(function () use ($rows, $now): void {
            foreach (array_chunk($rows, 200) as $chunk) {
                AttendanceRecord::upsert(
                    array_map(static fn (array $r): array => $r + ['created_at' => $now, 'updated_at' => $now], $chunk),
                    ['employee_nik', 'work_date'],
                    ['employee_name', 'station', 'status_code', 'status_group', 'source', 'notes', 'updated_at']
                );
            }
        });
    }

    /**
     * Parses a Monthly Dual / Cluster sheet (e.g. "NOVEMBER 2026 ", "DESEMBER 2026", or RosterMonthlyDualExport).
     *
     * @param  array<string, mixed>  $stats
     * @param  array<string, mixed>|null  $dirCache
     * @return array{stations: array<string, array<int, array<string, mixed>>>, attendance: array<int, array<string, mixed>>}|null
     */
    private function parseMonthlyClusterSheet(Worksheet $ws, array &$stats, ?array &$dirCache): ?array
    {
        [$month, $year] = $this->detectMonthYearFromTitleOrBanner($ws);
        if (! $month || ! $year) {
            return null;
        }

        $headers = $this->detectMonthlyHeaders($ws, $month, $year);
        if ($headers === null) {
            return null;
        }

        $dirCache ??= $this->loadEmployeeDirectoryCache();

        $meta = $headers['meta'];
        $rosterCols = $headers['roster_cols'];
        $attCols = $headers['att_cols'];
        $dataStartRow = $headers['date_row'] + 1;
        $highestRow = $ws->getHighestDataRow();

        $stations = [];
        $attendance = [];
        $seenRoster = [];
        $seenAtt = [];

        for ($r = $dataStartRow; $r <= $highestRow; $r++) {
            $rawName = isset($meta['name']) ? trim((string) $ws->getCell([$meta['name'], $r])->getValue()) : '';
            $rawId = $ws->getCell([$meta['id'], $r])->getValue();
            if (
                str_starts_with(strtoupper($rawName), 'TOTAL ')
                || str_contains(strtoupper($rawName), 'TOTAL WORKING MP')
                || (is_string($rawId) && stripos($rawId, 'employee') !== false)
            ) {
                continue;
            }

            $rawStation = strtoupper(trim((string) $ws->getCell([$meta['station'], $r])->getValue()));
            $rawPosition = isset($meta['position']) ? trim((string) $ws->getCell([$meta['position'], $r])->getValue()) : '';
            $sheetTeam = isset($meta['team']) ? strtoupper(trim((string) $ws->getCell([$meta['team'], $r])->getValue())) : '';

            $profile = $this->resolveEmployeeProfile($rawId, $rawName, $rawStation !== '' ? $rawStation : null, $rawPosition !== '' ? $rawPosition : null, $dirCache);
            $id = $profile !== null ? $profile['nik'] : $this->id($rawId);
            if (! $id) {
                continue;
            }

            $name = $profile !== null ? $profile['name'] : $rawName;
            if ($profile !== null && $profile['station'] !== '') {
                $rawStation = $profile['station'];
            } elseif ($rawStation === '') {
                $rawStation = 'CGK';
            }
            $station = substr(strtoupper(trim($rawStation)), 0, 10);

            $position = ($profile !== null && $profile['position'] !== '') ? $profile['position'] : $rawPosition;
            $team = ($profile !== null && $profile['canonical_team'] !== null)
                ? $profile['canonical_team']
                : $this->resolveTeam($id, $position !== '' ? $position : null, $sheetTeam, $dirCache);
            $aoc = $profile !== null
                ? Employee::normalizeAiecCgkAoc($profile['aoc'], $station, $profile['division'])
                : null;

            foreach ($rosterCols as $c => $date) {
                $code = strtoupper(trim((string) $ws->getCell([$c, $r])->getValue()));
                if ($code === '0FF') {
                    $code = 'OFF';
                }
                if ($code === '' || $code === '-') {
                    continue;
                }
                if ($this->isProfileSeparatedOnDate($profile, $date)) {
                    continue;
                }

                $rosterKey = $date.'|'.$station.'|'.$id;
                if (isset($seenRoster[$rosterKey])) {
                    $stats['duplicates']++;

                    continue;
                }
                $seenRoster[$rosterKey] = true;

                $shift = $this->shiftOf($code);
                if (! isset($this->codes[$code]) && $shift === null && ! array_key_exists($code, self::DEFAULT_STATUS_CODES)) {
                    $stats['unknown_codes'][$code] = ($stats['unknown_codes'][$code] ?? 0) + 1;
                }

                $stations[$station][] = [
                    'work_date' => $date,
                    'employee_id' => $id,
                    'employee_name' => $name !== '' ? $name : null,
                    'position' => $position !== '' ? $position : null,
                    'team' => $team,
                    'aoc' => $aoc,
                    'shift_code' => $code,
                    'shift' => $shift,
                ];
                $stats['from'] = $stats['from'] === null ? $date : min($stats['from'], $date);
                $stats['to'] = $stats['to'] === null ? $date : max($stats['to'], $date);
            }

            foreach ($attCols as $c => $date) {
                if ($this->isProfileSeparatedOnDate($profile, $date)) {
                    continue;
                }
                $rawAtt = strtoupper(trim((string) $ws->getCell([$c, $r])->getValue()));
                if ($rawAtt === '' || $rawAtt === '-') {
                    continue;
                }

                $mapped = $this->mapAttendanceCode($rawAtt);
                if ($mapped === null) {
                    continue;
                }

                $attKey = $id.'|'.$date;
                if (isset($seenAtt[$attKey])) {
                    continue;
                }
                $seenAtt[$attKey] = true;

                [$statusCode, $statusGroup, $notes] = $mapped;
                $attendance[] = [
                    'employee_nik' => $id,
                    'employee_name' => $name !== '' ? $name : null,
                    'station' => $station,
                    'work_date' => $date,
                    'status_code' => $statusCode,
                    'status_group' => $statusGroup,
                    'scheduled_start' => null,
                    'clock_in' => null,
                    'clock_out' => null,
                    'late_minutes' => 0,
                    'early_leave_minutes' => 0,
                    'source' => 'roster',
                    'notes' => $notes,
                ];
            }
        }

        if (! $stations && ! $attendance) {
            return null;
        }

        return [
            'stations' => $stations,
            'attendance' => $attendance,
        ];
    }

    /** @return array{0: ?int, 1: ?int} */
    private function detectMonthYearFromTitleOrBanner(Worksheet $ws): array
    {
        $title = $ws->getTitle();
        [$month, $year] = $this->extractMonthYearFromText($title);
        if ($month && $year) {
            return [$month, $year];
        }

        $maxCol = min(8, Coordinate::columnIndexFromString($ws->getHighestDataColumn()));
        $bannerParts = [];
        for ($r = 1; $r <= min(3, $ws->getHighestDataRow()); $r++) {
            for ($c = 1; $c <= $maxCol; $c++) {
                $val = $ws->getCell([$c, $r])->getValue();
                if ($val !== null && $val !== '') {
                    $bannerParts[] = (string) $val;
                }
            }
        }

        [$bMonth, $bYear] = $this->extractMonthYearFromText(implode(' ', $bannerParts));

        return [$month ?: $bMonth, $year ?: $bYear];
    }

    /** @return array{0: ?int, 1: ?int} */
    private function extractMonthYearFromText(string $text): array
    {
        $upper = strtoupper($text);
        $foundMonth = null;
        foreach (self::MONTH_NAMES as $name => $num) {
            if (preg_match('/\b'.$name.'\b/', $upper)) {
                $foundMonth = $num;
                break;
            }
        }
        $foundYear = null;
        if (preg_match('/\b(20[2-4]\d)\b/', $upper, $m)) {
            $foundYear = (int) $m[1];
        }

        return [$foundMonth, $foundYear];
    }

    /**
     * @return array{date_row: int, meta: array<string, int>, roster_cols: array<int, string>, att_cols: array<int, string>}|null
     */
    private function detectMonthlyHeaders(Worksheet $ws, int $month, int $year): ?array
    {
        $highestCol = Coordinate::columnIndexFromString($ws->getHighestDataColumn());
        $scanRows = min(6, $ws->getHighestDataRow());

        $best = null;

        // Pass 1: prefer rows with R.1..R.31 headers (dual or roster-only monthly format)
        for ($r = 1; $r <= $scanRows; $r++) {
            $rosterCols = [];
            $attCols = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $raw = trim((string) $ws->getCell([$c, $r])->getValue());
                if (preg_match('/^R\.?\s*(\d{1,2})$/i', $raw, $m)) {
                    $day = (int) $m[1];
                    if ($day >= 1 && $day <= 31 && checkdate($month, $day, $year)) {
                        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
                        $rosterCols[$c] = $dateStr;
                        if ($c + 1 <= $highestCol) {
                            $nextVal = trim((string) $ws->getCell([$c + 1, $r])->getValue());
                            if (is_numeric($nextVal) && (int) $nextVal === $day) {
                                $attCols[$c + 1] = $dateStr;
                            }
                        }
                    }
                }
            }
            if (count($rosterCols) >= 7) {
                $meta = $this->findMonthlyMetaColumns($ws, $r, min(array_keys($rosterCols)));
                if (isset($meta['id'], $meta['station'])) {
                    $best = [
                        'date_row' => $r,
                        'meta' => $meta,
                        'roster_cols' => $rosterCols,
                        'att_cols' => $attCols,
                    ];
                    break;
                }
            }
        }

        if ($best !== null) {
            return $best;
        }

        // Pass 2: fallback to single-column plain day numbers 1..31 with ID + Station headers
        for ($r = 1; $r <= $scanRows; $r++) {
            $plainCols = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $raw = $ws->getCell([$c, $r])->getValue();
                if (is_numeric($raw) && floor((float) $raw) === (float) $raw) {
                    $day = (int) $raw;
                    if ($day >= 1 && $day <= 31 && checkdate($month, $day, $year)) {
                        $plainCols[$c] = sprintf('%04d-%02d-%02d', $year, $month, $day);
                    }
                }
            }
            if (count($plainCols) >= 7) {
                $meta = $this->findMonthlyMetaColumns($ws, $r, min(array_keys($plainCols)));
                if (isset($meta['id'], $meta['station'])) {
                    return [
                        'date_row' => $r,
                        'meta' => $meta,
                        'roster_cols' => $plainCols,
                        'att_cols' => [],
                    ];
                }
            }
        }

        return null;
    }

    /** @return array<string, int> */
    private function findMonthlyMetaColumns(Worksheet $ws, int $dateRow, int $firstDateCol): array
    {
        $meta = [];
        $rowsToCheck = $dateRow > 1 ? [$dateRow, $dateRow - 1] : [$dateRow];

        foreach ($rowsToCheck as $r) {
            for ($c = 1; $c < $firstDateCol; $c++) {
                $raw = trim((string) $ws->getCell([$c, $r])->getValue());
                if ($raw === '') {
                    continue;
                }
                $slug = Str::slug($raw, '_');
                foreach (self::MONTHLY_HEADER_ALIASES as $field => $aliases) {
                    if (! isset($meta[$field]) && in_array($slug, $aliases, true)) {
                        $meta[$field] = $c;
                        break;
                    }
                }
            }
        }

        return $meta;
    }

    /**
     * Loads roster team history plus Employee DB lookup indexes (NIK-first, normalized Name fallback).
     *
     * @return array{
     *   roster: array<string, string>,
     *   employee: array<string, string>,
     *   by_nik: array<string, array{nik: string, name: string, station: string, division: string, position: string, canonical_team: ?string, aoc: ?string, separated: bool, resign_date: string}>,
     *   by_name: array<string, array<int, array{nik: string, name: string, station: string, division: string, position: string, canonical_team: ?string, aoc: ?string, separated: bool, resign_date: string}>>
     * }
     */
    private function loadEmployeeDirectoryCache(): array
    {
        $rosterTeams = [];
        DB::table('roster_entries')
            ->whereNotNull('team')
            ->where('team', '!=', '')
            ->orderByDesc('work_date')
            ->get(['employee_id', 'team'])
            ->each(function (object $row) use (&$rosterTeams): void {
                $key = strtoupper(trim((string) $row->employee_id));
                if ($key !== '' && ! isset($rosterTeams[$key])) {
                    $rosterTeams[$key] = strtoupper(trim((string) $row->team));
                }
            });

        $employeeDivisions = [];
        $byNik = [];
        $byName = [];

        Employee::with(['division:id,name', 'position:id,name'])
            ->orderByRaw('CASE WHEN resign_date IS NULL THEN 0 ELSE 1 END')
            ->orderBy('id')
            ->get(['id', 'nik', 'name', 'station', 'aoc', 'division_id', 'position_id', 'job_title', 'status', 'resign_date'])
            ->each(function (Employee $emp) use (&$employeeDivisions, &$byNik, &$byName): void {
                $nikKey = strtoupper(trim((string) $emp->nik));
                if ($nikKey === '') {
                    return;
                }
                $divName = strtoupper(trim((string) ($emp->division?->name ?? '')));
                $sta = strtoupper(trim((string) ($emp->station ?? '')));
                $pos = trim((string) ($emp->position?->name ?: ($emp->job_title ?: '')));
                $statusLower = strtolower(trim((string) ($emp->status ?? '')));
                $record = [
                    'nik' => $nikKey,
                    'name' => trim((string) $emp->name),
                    'station' => $sta,
                    'division' => $divName,
                    'position' => $pos,
                    'canonical_team' => Employee::canonicalTeamFor($divName, $pos),
                    'aoc' => Employee::normalizeAiecCgkAoc($emp->aoc, $sta, $divName),
                    'separated' => $emp->resign_date !== null || in_array($statusLower, ['resign', 'nonaktif'], true),
                    'resign_date' => $emp->resign_date?->toDateString() ?? '',
                ];

                $byNik[$nikKey] = $record;
                if ($divName !== '') {
                    $employeeDivisions[$nikKey] = $divName;
                }

                $normName = $this->normalizeName($record['name']);
                if ($normName !== '') {
                    $byName[$normName][] = $record;
                }
            });

        return [
            'roster' => $rosterTeams,
            'employee' => $employeeDivisions,
            'by_nik' => $byNik,
            'by_name' => $byName,
        ];
    }

    /**
     * @param  array{separated?: bool, resign_date?: string}|null  $profile
     */
    private function isProfileSeparatedOnDate(?array $profile, string $date): bool
    {
        if ($profile === null || ! ($profile['separated'] ?? false)) {
            return false;
        }

        $cutoff = (string) ($profile['resign_date'] ?? '');

        return $cutoff === '' || $date >= $cutoff;
    }

    /**
     * Resolves canonical employee profile from Employee DB (NIK first, normalized Name fallback).
     *
     * @param  array{
     *   by_nik: array<string, array{nik: string, name: string, station: string, division: string, position: string, canonical_team: ?string, aoc: ?string, separated: bool, resign_date: string}>,
     *   by_name: array<string, array<int, array{nik: string, name: string, station: string, division: string, position: string, canonical_team: ?string, aoc: ?string, separated: bool, resign_date: string}>>
     * }  $cache
     * @return array{nik: string, name: string, station: string, division: string, position: string, canonical_team: ?string, aoc: ?string, separated: bool, resign_date: string}|null
     */
    private function resolveEmployeeProfile(mixed $rawId, string $rawName, ?string $rawStation, ?string $rawPosition, array $cache): ?array
    {
        $cleanId = $this->id($rawId);
        if ($cleanId !== null && isset($cache['by_nik'][$cleanId])) {
            return $cache['by_nik'][$cleanId];
        }

        $normName = $this->normalizeName($rawName);
        if ($normName === '' || ! isset($cache['by_name'][$normName])) {
            return null;
        }

        $candidates = $cache['by_name'][$normName];
        if (count($candidates) === 1) {
            return $candidates[0];
        }

        $sta = strtoupper(trim((string) $rawStation));
        if ($sta !== '') {
            foreach ($candidates as $cand) {
                if ($cand['station'] === $sta) {
                    return $cand;
                }
            }
        }

        return $candidates[0];
    }

    private function normalizeName(string $name): string
    {
        $upper = str_replace(["'", '`', '’'], '', strtoupper($name));
        $clean = preg_replace('/[^A-Z0-9]+/', ' ', $upper) ?? '';

        return trim($clean);
    }

    /**
     * @param  array{roster: array<string, string>, employee: array<string, string>}  $teamCache
     */
    private function resolveTeam(string $employeeId, ?string $position, string $sheetTeam, array $teamCache): ?string
    {
        if ($sheetTeam !== '') {
            return $sheetTeam;
        }

        $div = $teamCache['employee'][$employeeId] ?? '';
        if ($div !== '') {
            $mapped = Employee::canonicalTeamFor($div, $position);
            if ($mapped !== null) {
                return $mapped;
            }
        }

        if (isset($teamCache['roster'][$employeeId])) {
            return $teamCache['roster'][$employeeId];
        }

        return Employee::canonicalTeamFor(null, $position);
    }

    /** @return array{0: string, 1: string, 2: ?string}|null */
    private function mapAttendanceCode(string $raw): ?array
    {
        $code = strtoupper(trim($raw));

        return match (true) {
            $code === 'H', $code === 'HADIR' => ['H', 'hadir', null],
            $code === 'OFF', $code === '0FF', $code === 'LIBUR' => ['OFF', 'libur', 'Libur Roster'],
            $code === 'SPD' => ['SPD', 'hadir', 'Dinas Luar (SPD)'],
            in_array($code, ['TR', 'TRN', 'P00', 'TRAINING'], true) => ['TR', 'training', 'Training'],
            in_array($code, ['ASM', 'ASMT', 'ASSESSMENT'], true), str_starts_with($code, 'ASM') => ['ASM', 'training', 'Assessment'],
            in_array($code, ['C', 'CT', 'CUTI'], true) => ['C', 'cuti', 'Cuti'],
            in_array($code, ['S', 'SKT', 'SAKIT'], true) => ['S', 'sakit', 'Sakit'],
            in_array($code, ['I', 'IZIN', 'IJIN'], true) => ['I', 'izin', 'Izin'],
            in_array($code, ['A', 'ALPA', 'ALPHA'], true) => ['A', 'alpa', 'Alpa (Tanpa Keterangan)'],
            default => null,
        };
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
            return ['stations' => 0, 'entries' => 0, 'attendance_entries' => 0, 'duplicates' => 0, 'unknown_codes' => [], 'from' => null, 'to' => null];
        }

        $stats = ['stations' => 0, 'entries' => 0, 'attendance_entries' => 0, 'duplicates' => 0, 'unknown_codes' => [], 'from' => min($dates), 'to' => max($dates)];
        $dirCache = $this->loadEmployeeDirectoryCache();
        $rowsByStation = [];
        $seen = [];

        for ($r = 2; $r <= $highestRow; $r++) {
            $rawId = $ws->getCell([1, $r])->getValue();
            $id = $this->extractCleanValue($rawId);
            $rawName = (string) ($this->extractCleanValue($ws->getCell([2, $r])->getValue()) ?? '');
            $rawStn = $this->extractCleanValue($ws->getCell([3, $r])->getValue());
            $station = strtoupper(trim((string) $rawStn));
            if (str_contains($station, ':') || preg_match('/^[A-Z]{3}[A-Z]\d+/', $station)) {
                $station = substr($station, 0, 3);
            }

            $profile = $this->resolveEmployeeProfile($id, $rawName, $station !== '' ? $station : null, null, $dirCache);
            $cleanId = $profile !== null ? $profile['nik'] : $this->id($id);
            if (! $cleanId) {
                continue;
            }

            $name = $profile !== null ? $profile['name'] : $rawName;
            if ($profile !== null && $profile['station'] !== '') {
                $station = $profile['station'];
            } elseif ($station === '') {
                $station = 'CGK';
            }
            $position = ($profile !== null && $profile['position'] !== '') ? $profile['position'] : null;
            $team = ($profile !== null && $profile['canonical_team'] !== null)
                ? $profile['canonical_team']
                : $this->resolveTeam($cleanId, $position !== '' ? $position : null, '', $dirCache);
            $aoc = $profile !== null
                ? Employee::normalizeAiecCgkAoc($profile['aoc'], $station, $profile['division'])
                : null;

            foreach ($dates as $c => $date) {
                $rawCode = $ws->getCell([$c, $r])->getValue();
                $code = strtoupper(trim((string) $this->extractCleanValue($rawCode)));
                if ($code === '') {
                    continue; // OFF / unscheduled
                }
                if ($this->isProfileSeparatedOnDate($profile, $date)) {
                    continue;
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
                    'employee_name' => $name !== '' ? $name : null,
                    'position' => $position !== '' ? $position : null,
                    'team' => $team,
                    'aoc' => $aoc,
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
