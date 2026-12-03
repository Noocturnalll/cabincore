<?php

namespace App\Services\Aiec;

use App\Models\Aircraft;
use App\Models\AircraftCleaning;
use App\Models\DailyJobAssignment;
use App\Models\JobCrew;
use App\Models\WoLog;
use App\Services\Audit\AocResolver;
use App\Services\Crew\CrewWriter;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/**
 * Imports the AIEC Report workbook: every sheet with the job table (DATE, A/C REG, STA, SHIFT, ACTION TAKEN,
 * START PERFORM, FINISH PERFORM, MP 1..n) becomes aircraft cleaning records with their real crew and man hours:
 *
 *     man hours = people listed in MP 1..n  x  (finish - start, finish after midnight rolls to the next day)
 *
 * Re-running replaces ONLY the exact dates found in the file for rows created by this import:
 * records entered manually are preserved.
 */
class AiecReportImporter
{
    public const SOURCE = 'aiec_report';

    private const TYPES = [
        'TRANSIT' => 'Transit',
        'GENERAL' => 'General',
        'GENERAL INTERIOR' => 'GCI',
        'GENERAL EXTERIOR' => 'GCE',
        'GENERAL CLEANING INTERIOR' => 'GCI',
        'GENERAL CLEANING EXTERIOR' => 'GCE',
        'GC INTERIOR' => 'GCI',
        'GC EXTERIOR' => 'GCE',
        'GCI' => 'GCI',
        'GCE' => 'GCE',
        'DCI' => 'DCI',
        'DCE' => 'DCE',
        'DBI' => 'DBI',
        'LGT' => 'LGT',
    ];

    /** @var array<int, string> */
    private const SKIP_NON_JOB_SHEETS = [
        'MANHOURS',
        'DASHBOARD DCIE',
        'AC DATABASE',
        'ROTATION',
        'CAPABILITY AIEC',
        'DAILY REPORT',
    ];

    /**
     * @return array{sheets: array<string, int>, saved: int, skipped: array<string, int>, from: ?string, to: ?string}
     */
    public function import(string $path, bool $dryRun = false, ?string $targetSheet = null, ?string $extensionHint = null): array
    {
        if (! is_file($path)) {
            throw new RuntimeException('File Excel AIEC tidak ditemukan.');
        }

        @ini_set('memory_limit', '1536M');

        $ext = strtolower(trim((string) ($extensionHint ?: pathinfo($path, PATHINFO_EXTENSION))));
        $aocs = app(AocResolver::class);
        $aircraftTypes = Aircraft::query()
            ->get(['registration', 'fleet', 'tipe', 'maskapai'])
            ->keyBy(static fn (Aircraft $a): string => strtoupper(trim((string) $a->registration)));

        $stats = ['sheets' => [], 'saved' => 0, 'skipped' => [], 'from' => null, 'to' => null];
        $clearedDates = [];

        if ($ext === 'csv' || $ext === 'txt') {
            $reader = IOFactory::createReader('Csv');
            $reader->setReadDataOnly(true);
            $book = $reader->load($path);
            $ws = $book->getActiveSheet();
            $rows = $this->readSheet($ws, $aocs, $aircraftTypes, $stats);
            if ($rows !== []) {
                $sheetTitle = $ws->getTitle() ?: 'CSV';
                $stats['sheets'][$sheetTitle] = count($rows);
                $stats['saved'] += count($rows);
                if (! $dryRun) {
                    $this->store($rows, $clearedDates);
                }
            }
            $book->disconnectWorksheets();

            return $stats;
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $sheetNames = method_exists($reader, 'listWorksheetNames')
            ? $reader->listWorksheetNames($path)
            : [];

        if ($sheetNames === []) {
            $book = $reader->load($path);
            foreach ($book->getAllSheets() as $ws) {
                $rows = $this->readSheet($ws, $aocs, $aircraftTypes, $stats);
                if ($rows === []) {
                    continue;
                }
                $stats['sheets'][$ws->getTitle()] = count($rows);
                $stats['saved'] += count($rows);
                if (! $dryRun) {
                    $this->store($rows, $clearedDates);
                }
            }
            $book->disconnectWorksheets();

            return $stats;
        }

        $selectedSheets = $this->resolveTargetSheets($sheetNames, $targetSheet);

        foreach ($selectedSheets as $sheetName) {
            $sheetReader = IOFactory::createReaderForFile($path);
            $sheetReader->setReadDataOnly(true);
            if (method_exists($sheetReader, 'setLoadSheetsOnly')) {
                $sheetReader->setLoadSheetsOnly([$sheetName]);
            }

            $book = $sheetReader->load($path);
            $ws = $book->getSheetByName($sheetName) ?? $book->getActiveSheet();
            $rows = $this->readSheet($ws, $aocs, $aircraftTypes, $stats);
            $book->disconnectWorksheets();
            unset($book, $sheetReader);

            if ($rows === []) {
                continue;
            }

            $stats['sheets'][$sheetName] = count($rows);
            $stats['saved'] += count($rows);
            if (! $dryRun) {
                $this->store($rows, $clearedDates);
            }
        }

        return $stats;
    }

    /**
     * @param  array<int, string>  $availableSheets
     * @return array<int, string>
     */
    private function resolveTargetSheets(array $availableSheets, ?string $targetSheet): array
    {
        $target = trim((string) ($targetSheet ?? 'ALL'));
        if ($target === '' || strtoupper($target) === 'ALL') {
            $filtered = array_values(array_filter(
                $availableSheets,
                static fn (string $name): bool => ! in_array(strtoupper(trim($name)), self::SKIP_NON_JOB_SHEETS, true)
            ));

            return $filtered !== [] ? $filtered : $availableSheets;
        }

        $upperTarget = strtoupper($target);
        $exactMatches = [];
        foreach ($availableSheets as $sheetName) {
            if (strtoupper(trim($sheetName)) === $upperTarget) {
                $exactMatches[] = $sheetName;
            }
        }
        if ($exactMatches !== []) {
            return $exactMatches;
        }

        // Handle month labels such as 'SEP 26' matching sheet 'SEP' (and vice versa)
        if (preg_match('/^([A-Z]{3})\s+\d{2}$/', $upperTarget, $m)) {
            $monthOnly = $m[1];
            foreach ($availableSheets as $sheetName) {
                if (strtoupper(trim($sheetName)) === $monthOnly) {
                    return [$sheetName];
                }
            }
        }

        throw new RuntimeException("Sheet [{$target}] tidak ditemukan di workbook. Sheet tersedia: ".implode(', ', $availableSheets));
    }

    /**
     * @param  \Illuminate\Support\Collection<string, Aircraft>  $aircraftTypes
     * @return array<int, array<string, mixed>>
     */
    private function readSheet(Worksheet $ws, AocResolver $aocs, $aircraftTypes, array &$stats): array
    {
        $last = $ws->getHighestDataRow();
        if ($last < 2) {
            return [];
        }

        $maxCol = $ws->getHighestDataColumn();
        if (strlen($maxCol) > 2 || strcmp($maxCol, 'AZ') > 0 && strlen($maxCol) >= 2) {
            $maxCol = 'AZ';
        }

        $header = null;
        for ($r = 1; $r <= min(6, $last); $r++) {
            $names = array_map(
                static fn ($v): string => strtoupper(trim((string) $v)),
                $ws->rangeToArray("A{$r}:{$maxCol}{$r}", null, false, false, false)[0]
            );
            $hasDate = in_array('DATE', $names, true) || in_array('TANGGAL', $names, true);
            $hasReg = in_array('A/C REG', $names, true)
                || in_array('AC REG', $names, true)
                || in_array('REG A/C', $names, true)
                || in_array('REG AC', $names, true)
                || in_array('AIRCRAFT_REGISTRATION', $names, true)
                || in_array('REGISTRATION', $names, true)
                || in_array('REG', $names, true);

            if ($hasDate && $hasReg) {
                $header = ['row' => $r, 'names' => $names];
                break;
            }
        }
        if (! $header) {
            return [];
        }

        $ix = [];
        $mp = [];
        foreach ($header['names'] as $i => $name) {
            if (preg_match('/^MP\s*\d+$/', $name)) {
                $mp[] = $i;
            } elseif ($name !== '') {
                $ix[$name] ??= $i;
            }
        }

        $colDate = $this->firstCol($ix, ['DATE', 'TANGGAL']);
        $colReg = $this->firstCol($ix, ['A/C REG', 'AC REG', 'REG A/C', 'REG AC', 'AIRCRAFT_REGISTRATION', 'REGISTRATION', 'REG']);
        $colAction = $this->firstCol($ix, ['ACTION TAKEN / REASON', 'ACTION TAKEN / TYPE', 'ACTION TAKEN', 'TYPE', 'JENIS', 'TASK']);
        if ($colDate === null || $colReg === null || $colAction === null) {
            return [];
        }

        $colSta = $this->firstCol($ix, ['STA', 'STATION', 'BANDARA']);
        $colShift = $this->firstCol($ix, ['SHIFT', 'REGU']);
        $colStatus = $this->firstCol($ix, ['STATUS']);
        $colOperator = $this->firstCol($ix, ['OPERATOR', 'AIRLINE', 'AOC']);
        $colAcType = $this->firstCol($ix, ['A/C TYPE', 'AC TYPE', 'TYPE AC', 'AIRCRAFT_TYPE']);
        $colAcStatus = $this->firstCol($ix, ['A/C STATUS', 'AC STATUS', 'STATUS AC']);
        $colTaskType = $this->firstCol($ix, ['TASK TYPE', 'TIPE TASK']);
        $colNoDoc = $this->firstCol($ix, ['NO. DOC', 'NO DOC', 'NO.DOC', 'REF NO', 'FLIGHT NO', 'WO']);
        $colStart = $this->firstCol($ix, ['START PERFORM', 'START', 'MULAI']);
        $colFinish = $this->firstCol($ix, ['FINISH PERFORM', 'FINISH', 'SELESAI']);
        $colTotalMp = $this->firstCol($ix, ['ACTUAL MP', 'TOTAL MP', 'TOTAL', 'MAN POWER', 'MP']);
        $colActualMhrs = $this->firstCol($ix, ['ACTUAL MH', 'ACTUAL MHRS', 'MH', 'MAN HOUR', 'MAN HOURS', 'MHRS', 'INDIVIDUAL MHRS']);
        $colMpIds = $this->firstCol($ix, ['MP IDS', 'MP_IDS', 'MP ID', 'ID MP', 'CREW']);

        $data = $ws->rangeToArray('A'.($header['row'] + 1).":{$maxCol}{$last}", null, false, false, false);
        $out = [];

        foreach ($data as $row) {
            $date = $this->parseDateValue($row[$colDate] ?? null);
            $reg = strtoupper(trim((string) ($row[$colReg] ?? '')));
            if ($date === null || $reg === '') {
                continue;
            }

            $action = strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) ($row[$colAction] ?? ''))));
            $rawTaskType = $colTaskType !== null ? strtoupper(trim((string) ($row[$colTaskType] ?? ''))) : '';
            $type = $this->resolveCleaningType($action, $rawTaskType);
            if ($type === null) {
                $stats['skipped'][$action ?: '(kosong)'] = ($stats['skipped'][$action ?: '(kosong)'] ?? 0) + 1;

                continue;
            }

            $ids = [];
            foreach ($mp as $col) {
                $v = $row[$col] ?? null;
                if (is_float($v) && floor($v) === $v) {
                    $v = (int) $v;
                }
                $v = trim((string) $v);
                if ($v !== '' && ! str_starts_with($v, '=') && ! str_starts_with($v, '#')) {
                    $ids[] = $v;
                }
            }

            if ($ids === [] && $colMpIds !== null) {
                $rawIds = trim((string) ($row[$colMpIds] ?? ''));
                if ($rawIds !== '' && ! in_array(strtoupper($rawIds), ['N/A', 'NA', '-', 'NONE'], true)) {
                    $ids = CrewWriter::refs(preg_replace('/\s*[\/|]+\s*/', ', ', $rawIds));
                }
            }

            $rawStart = $colStart !== null ? ($row[$colStart] ?? null) : null;
            $rawFinish = $colFinish !== null ? ($row[$colFinish] ?? null) : null;
            [$start, $end] = $this->window($date, $rawStart, $rawFinish);

            $explicitMp = $colTotalMp !== null && is_numeric($row[$colTotalMp] ?? null)
                ? (int) $row[$colTotalMp]
                : null;
            if ($explicitMp !== null && ($explicitMp <= 0 || $explicitMp > 50)) {
                $explicitMp = null;
            }

            $people = count($ids) > 0 ? count($ids) : ($explicitMp ?? 0);

            $explicitMh = $colActualMhrs !== null && is_numeric($row[$colActualMhrs] ?? null)
                ? (float) $row[$colActualMhrs]
                : null;
            if ($explicitMh !== null && ($explicitMh < 0 || $explicitMh > 200)) {
                $explicitMh = null;
            }

            $manHour = null;
            if ($people > 0 && $start && $end) {
                $manHour = round($people * (strtotime($end) - strtotime($start)) / 3600, 2);
            } elseif ($explicitMh !== null) {
                $manHour = round($explicitMh, 2);
            }

            $rawStatus = strtoupper(trim((string) ($colStatus !== null ? ($row[$colStatus] ?? 'CLOSED') : 'CLOSED')));
            $status = match ($rawStatus) {
                'CLOSE', 'CLOSED', 'DONE', 'COMPLETED', 'SELESAI' => 'CLOSED',
                'OPEN', 'PENDING', 'HOLD' => 'OPEN',
                default => $rawStatus !== '' ? $rawStatus : 'CLOSED',
            };
            $rawOperator = $colOperator !== null ? trim((string) ($row[$colOperator] ?? '')) : '';
            if ($rawOperator === '' || str_starts_with($rawOperator, '=') || str_starts_with($rawOperator, '#')) {
                $rawOperator = (string) ($aocs->resolve($reg)?->name ?? $aircraftTypes->get($reg)?->maskapai ?? '');
            }

            $rawAcType = $colAcType !== null ? trim((string) ($row[$colAcType] ?? '')) : '';
            if ($rawAcType === '' || str_starts_with($rawAcType, '=') || str_starts_with($rawAcType, '#')) {
                $rawAcType = (string) ($aircraftTypes->get($reg)?->fleet ?? $aircraftTypes->get($reg)?->tipe ?? '');
            }

            $rawShift = $colShift !== null ? trim((string) ($row[$colShift] ?? '')) : '';
            $rawStation = $colSta !== null ? strtoupper(trim((string) ($row[$colSta] ?? ''))) : '';
            $rawAcStatus = $colAcStatus !== null ? strtoupper(trim((string) ($row[$colAcStatus] ?? ''))) : '';
            $rawNoDoc = $colNoDoc !== null ? mb_substr(trim((string) ($row[$colNoDoc] ?? '')), 0, 40) : '';

            $out[] = [
                'aircraft_registration' => $reg,
                'date' => $date,
                'station' => $rawStation !== '' ? $rawStation : null,
                'shift' => ucfirst(strtolower($rawShift)) ?: 'Pagi',
                'type' => $type,
                'status' => $type === 'Transit' ? 'Closed' : ($status === 'OPEN' ? 'Open' : 'Closed'),
                'remarks' => null,
                'operator' => $rawOperator !== '' ? $rawOperator : null,
                'aircraft_type' => $rawAcType !== '' ? $rawAcType : null,
                'start_at' => $start,
                'end_at' => $end,
                'man_power' => $people > 0 ? $people : null,
                'man_hour' => $manHour,
                'mp_ids' => $ids !== [] ? mb_substr(implode(', ', $ids), 0, 250) : null,
                'ac_status' => $rawAcStatus !== '' ? $rawAcStatus : null,
                'task_type' => $rawTaskType !== '' ? $rawTaskType : null,
                'ref_no' => $rawNoDoc !== '' ? $rawNoDoc : null,
                'import_source' => self::SOURCE,
            ];
            $stats['from'] = $stats['from'] === null ? $date : min($stats['from'], $date);
            $stats['to'] = $stats['to'] === null ? $date : max($stats['to'], $date);
        }

        return $out;
    }

    /**
     * @param  array<string, int>  $indexMap
     * @param  array<int, string>  $candidates
     */
    private function firstCol(array $indexMap, array $candidates): ?int
    {
        foreach ($candidates as $candidate) {
            if (isset($indexMap[$candidate])) {
                return $indexMap[$candidate];
            }
        }

        return null;
    }

    private function resolveCleaningType(string $action, string $taskType = ''): ?string
    {
        if (isset(self::TYPES[$action])) {
            return self::TYPES[$action];
        }

        if ($taskType !== '' && isset(self::TYPES[$taskType])) {
            return self::TYPES[$taskType];
        }

        $haystack = trim($action.' '.$taskType);
        if ($haystack === '') {
            return null;
        }

        $patterns = [
            '/\bDCI\b|DEEP\s+CLEANING\s+INTERIOR/i' => 'DCI',
            '/\bDCE\b|DEEP\s+CLEANING\s+EXTERIOR/i' => 'DCE',
            '/\bGCI\b|GENERAL\s+(?:CLEANING\s+)?INTERIOR|\bGC\s+INTERIOR\b/i' => 'GCI',
            '/\bGCE\b|GENERAL\s+(?:CLEANING\s+)?EXTERIOR|\bGC\s+EXTERIOR\b/i' => 'GCE',
            '/\bDBI\b|DAILY\s+BEAUTIFICATION/i' => 'DBI',
            '/\bLGT\b|LAVATORY\s+GALLEY\s+TREATMENT/i' => 'LGT',
            '/\bTRANSIT\b/i' => 'Transit',
            '/\bGENERAL\s+CLEANING\b|\bGENERAL\b/i' => 'General',
        ];

        foreach ($patterns as $regex => $mapped) {
            if (preg_match($regex, $haystack) === 1) {
                return $mapped;
            }
        }

        return null;
    }

    private function parseDateValue(mixed $raw): ?string
    {
        if ($raw instanceof \DateTimeInterface) {
            return Carbon::instance($raw)->toDateString();
        }

        if (is_numeric($raw)) {
            $serial = (float) $raw;
            if ($serial >= 30000 && $serial <= 70000) {
                try {
                    return Carbon::instance(ExcelDate::excelToDateTimeObject($serial))->toDateString();
                } catch (\Throwable) {
                    return null;
                }
            }

            return null;
        }

        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $text = trim($raw);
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
            $text
        );

        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $translated, $m)) {
            try {
                return Carbon::createFromFormat('j/n/Y', ((int) $m[1]).'/'.((int) $m[2]).'/'.$m[3])->toDateString();
            } catch (\Throwable) {
            }
        }

        try {
            return Carbon::parse($translated)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{0: ?string, 1: ?string} datetimes; a finish at or before the start rolls to the next day
     */
    private function window(string $date, mixed $start, mixed $end): array
    {
        $startMin = $this->parseTimeMinutes($start);
        $endMin = $this->parseTimeMinutes($end);
        if ($startMin === null || $endMin === null) {
            return [null, null];
        }

        $s = Carbon::parse($date)->addMinutes($startMin);
        $e = Carbon::parse($date)->addMinutes($endMin);
        if ($e->lte($s)) {
            $e->addDay();
        }
        // No cleaning job takes longer than this; such a row is a data-entry slip and must not inflate man hours
        if ($s->diffInMinutes($e) > config('kpi.max_job_hours', 14) * 60) {
            return [null, null];
        }

        return [$s->toDateTimeString(), $e->toDateTimeString()];
    }

    private function parseTimeMinutes(mixed $raw): ?int
    {
        if (is_numeric($raw)) {
            $num = (float) $raw;
            if ($num >= 1 && floor($num) === $num) {
                return null;
            }

            return (int) round(fmod($num, 1) * 1440);
        }

        if (is_string($raw) && preg_match('/^(\d{1,2})[:;](\d{2})/', trim($raw), $m)) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            if ($h >= 0 && $h <= 23 && $min >= 0 && $min <= 59) {
                return ($h * 60) + $min;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, bool>  $clearedDates
     */
    private function store(array $rows, array &$clearedDates): void
    {
        $distinctDates = array_values(array_unique(array_filter(array_column($rows, 'date'))));
        if ($distinctDates === []) {
            return;
        }

        $datesToClear = array_values(array_filter(
            $distinctDates,
            static fn (string $dt): bool => ! isset($clearedDates[$dt])
        ));
        foreach ($datesToClear as $dt) {
            $clearedDates[$dt] = true;
        }

        $now = now();
        $crew = new CrewWriter;

        DB::transaction(function () use ($rows, $datesToClear, $now, $crew): void {
            foreach (array_chunk($datesToClear, 50) as $dateChunk) {
                $old = AircraftCleaning::where('import_source', self::SOURCE)
                    ->where(function ($q) use ($dateChunk): void {
                        foreach ($dateChunk as $dt) {
                            $q->orWhereDate('date', $dt);
                        }
                    });
                $oldIds = (clone $old)->pluck('id')->all();
                if ($oldIds !== []) {
                    $crew->forget('aircraft_cleaning', $oldIds);
                }
                $old->delete();
            }

            foreach (array_chunk($rows, 400) as $chunk) {
                $before = (int) AircraftCleaning::max('id');
                AircraftCleaning::insert(array_map(fn ($r) => $r + ['created_at' => $now, 'updated_at' => $now], $chunk));
                $ids = AircraftCleaning::where('id', '>', $before)->orderBy('id')->pluck('id')->all();

                $pivot = [];
                foreach ($chunk as $i => $r) {
                    if (isset($ids[$i]) && $r['mp_ids']) {
                        array_push($pivot, ...$crew->rows('aircraft_cleaning', $ids[$i], CrewWriter::refs($r['mp_ids']), $r['man_hour'], $r['date'], $r['station'], $r['shift']));
                    }
                    if (in_array($r['type'], ['DCI', 'DCE'], true) && ! empty($r['ref_no']) && strtoupper((string) $r['ref_no']) !== 'N/A') {
                        $this->syncDciDceWoLog($r);
                    }
                }
                if ($pivot !== []) {
                    foreach (array_chunk($pivot, 500) as $part) {
                        JobCrew::insert($part);
                    }
                }
            }
        });
    }

    /**
     * Routes AIEC DCI & DCE WO documents to DailyJobAssignment (Planned WoLog) if matched,
     * or Unplanned WoLog (local database only, never pushed to Google Sheet DJA R01) if Closed.
     *
     * @param  array<string, mixed>  $r
     */
    private function syncDciDceWoLog(array $r): void
    {
        $woNumber = trim((string) $r['ref_no']);
        if ($woNumber === '') {
            return;
        }

        $dja = DailyJobAssignment::where('task_id', $woNumber)->first();
        $existing = WoLog::where('wo_number', $woNumber)->first();
        $status = $r['status'] ?? 'Closed';

        if ($dja) {
            if ($existing) {
                $existing->update([
                    'dja_id' => $dja->id,
                    'status' => $status,
                    'act_station' => $r['station'] ?? $existing->act_station ?? $dja->station,
                    'close_date' => $status === 'Closed' ? ($existing->close_date ?? $r['date']) : $existing->close_date,
                    'man_power' => $r['man_power'] ?? $existing->man_power,
                    'man_hour' => $r['man_hour'] ?? $existing->man_hour,
                    'wo_category' => $existing->wo_category ?? $r['type'],
                    'is_submitted' => true,
                ]);
            } else {
                WoLog::create([
                    'dja_id' => $dja->id,
                    'wo_number' => $woNumber,
                    'aircraft_registration' => $r['aircraft_registration'] ?: $dja->aircraft_registration,
                    'plan_station' => $dja->station,
                    'act_station' => $r['station'] ?? $dja->station,
                    'operator' => $r['operator'] ?? $dja->operator,
                    'description' => $r['type'].' - '.($dja->description ?: $r['type']),
                    'status' => $status,
                    'date' => $r['date'] ?: $dja->date,
                    'close_date' => $status === 'Closed' ? $r['date'] : null,
                    'wo_category' => $r['type'],
                    'man_power' => $r['man_power'],
                    'man_hour' => $r['man_hour'],
                    'is_submitted' => true,
                ]);
            }

            return;
        }

        if ($status !== 'Closed') {
            return;
        }

        if ($existing) {
            if (strtolower((string) $existing->status) !== 'closed') {
                $existing->update([
                    'status' => 'Closed',
                    'close_date' => $r['date'],
                    'man_power' => $r['man_power'] ?? $existing->man_power,
                    'man_hour' => $r['man_hour'] ?? $existing->man_hour,
                    'is_submitted' => true,
                ]);
            }

            return;
        }

        WoLog::create([
            'dja_id' => null,
            'wo_number' => $woNumber,
            'aircraft_registration' => $r['aircraft_registration'],
            'plan_station' => $r['station'],
            'act_station' => $r['station'],
            'operator' => $r['operator'],
            'description' => $r['type'],
            'status' => 'Closed',
            'date' => $r['date'],
            'close_date' => $r['date'],
            'wo_category' => $r['type'],
            'man_power' => $r['man_power'],
            'man_hour' => $r['man_hour'],
            'is_submitted' => true,
        ]);
    }
}
