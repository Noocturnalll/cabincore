<?php

namespace App\Services\Roster;

use App\Helpers\RoleHelper;
use App\Models\AircraftCleaning;
use App\Models\AttendanceRecord;
use App\Models\CbmStation;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\NsrdiLog;
use App\Models\RegistryRecord;
use App\Models\RosterDiscrepancy;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Models\ShiftCode;
use App\Models\ToolPicAssignment;
use App\Models\User;
use App\Support\SchemaCache;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Interactive Roster & Manpower service:
 * - Aggregates Daily, Weekly, and Monthly roster schedules & manpower counts
 *   (including WORKING, TRAINING, SPD, ASSESSMENT, OFF, LEAVE, SICK LEAVE)
 * - Links Roster employees (by NIK & Name) with Daily Report activity across CBM, Painting, and AIEC
 *   and flags Schedule Mismatches (e.g., Training/SPD/ASM/OFF while active in Daily Report)
 * - Performs single-cell and bulk date-range schedule updates atomically
 */
class RosterManpowerService
{
    /** @var array<int, string> */
    public const DEFAULT_TEAMS = ['CBM', 'AIEC', 'PAINTING', 'IRREG', 'SUPPORTING', 'PI', 'COD'];

    /** @var array<string, string> */
    private array $codeLabelCache = [];

    /** @var array<string, array<string, mixed>> */
    private array $linkageCache = [];

    /** @var array<string, array<string, bool>> */
    private array $stationDrCache = [];

    /** @var array<string, array<string, mixed>> */
    private array $alertsCache = [];

    /** @var array<string, array<string, mixed>> */
    private array $rollupCache = [];

    /** @var array<string, array<int, string>> */
    private array $expandedTokenCache = [];

    public function clearRequestCache(): void
    {
        $this->linkageCache = [];
        $this->stationDrCache = [];
        $this->alertsCache = [];
        $this->rollupCache = [];
    }

    private function applyDateRange($query, string $column, string $from, string $to): void
    {
        $start = Carbon::parse($from)->toDateString();
        $nextDay = Carbon::parse($to)->addDay()->toDateString();
        $query->where($column, '>=', $start)->where($column, '<', $nextDay);
    }

    private function applySingleDate($query, string $column, string $date): void
    {
        $start = Carbon::parse($date)->toDateString();
        $nextDay = Carbon::parse($date)->addDay()->toDateString();
        $query->where($column, '>=', $start)->where($column, '<', $nextDay);
    }

    /**
     * Normalize a single station string or multi-station array into an uppercase list (or null if unscoped).
     *
     * @param  string|array<int, string>|null  $station
     * @return array<int, string>|null
     */
    private function normalizeStationFilter(string|array|null $station): ?array
    {
        if (is_array($station)) {
            return array_values(array_unique(array_filter(array_map(
                static fn ($v): string => strtoupper(trim((string) $v)),
                $station
            ))));
        }

        if (is_string($station) && trim($station) !== '') {
            return [strtoupper(trim($station))];
        }

        return null;
    }

    /**
     * Build a deterministic cache key fragment for a single or multi-station filter.
     *
     * @param  string|array<int, string>|null  $station
     */
    private function stationCacheKey(string|array|null $station): string
    {
        $list = $this->normalizeStationFilter($station);
        if ($list === null) {
            return '';
        }
        sort($list);

        return implode(',', $list);
    }

    /**
     * Apply a single or multi-station filter onto a query builder.
     *
     * @param  string|array<int, string>|null  $station
     */
    private function applyStationFilter($query, string|array|null $station, string $columnExpr = 'UPPER(station)'): void
    {
        $list = $this->normalizeStationFilter($station);
        if ($list === null) {
            return;
        }
        if ($list === []) {
            $query->whereRaw('1 = 0');

            return;
        }
        if (count($list) === 1) {
            $query->whereRaw("{$columnExpr} = ?", [$list[0]]);

            return;
        }

        $placeholders = implode(', ', array_fill(0, count($list), '?'));
        $query->whereRaw("{$columnExpr} IN ({$placeholders})", $list);
    }

    /**
     * Resolves Division & Position in batch (zero N+1) for roster/alert NIK collections.
     *
     * @param  array<int, string|null>  $niks
     * @return array<string, array{name: string, division: string, position: string, canonical_team: ?string, supervisor: string, station: string, aoc: ?string, separated: bool, resign_date: string}>
     */
    public function resolveEmployeeProfileMap(array $niks): array
    {
        $clean = array_values(array_unique(array_filter(array_map(
            static fn ($nik): string => strtoupper(trim((string) $nik)),
            $niks
        ), static fn (string $nik): bool => $nik !== '')));

        if ($clean === []) {
            return [];
        }

        $map = [];
        foreach (array_chunk($clean, 400) as $chunk) {
            $placeholders = implode(', ', array_fill(0, count($chunk), '?'));
            Employee::with(['division:id,name', 'position:id,name'])
                ->whereRaw("UPPER(TRIM(nik)) IN ({$placeholders})", $chunk)
                ->get(['id', 'nik', 'name', 'station', 'aoc', 'division_id', 'position_id', 'job_title', 'supervisor_name', 'status', 'resign_date'])
                ->each(function (Employee $emp) use (&$map): void {
                    $key = strtoupper(trim((string) $emp->nik));
                    if ($key === '') {
                        return;
                    }
                    $divisionName = $emp->division?->name ?: '-';
                    $positionName = $emp->position?->name ?: ($emp->job_title ?: '-');
                    $sta = strtoupper(trim((string) ($emp->station ?? '')));
                    $statusLower = strtolower(trim((string) ($emp->status ?? '')));
                    $map[$key] = [
                        'name' => trim((string) $emp->name),
                        'division' => $divisionName,
                        'position' => $positionName,
                        'canonical_team' => Employee::canonicalTeamFor($divisionName === '-' ? null : $divisionName, $positionName === '-' ? null : $positionName),
                        'supervisor' => strtoupper(trim((string) ($emp->supervisor_name ?: 'TANPA ATASAN'))),
                        'station' => $sta,
                        'aoc' => Employee::normalizeAiecCgkAoc($emp->aoc, $sta, $divisionName),
                        'separated' => $emp->resign_date !== null || in_array($statusLower, ['resign', 'nonaktif'], true),
                        'resign_date' => $emp->resign_date?->toDateString() ?? '',
                    ];
                });
        }

        return $map;
    }

    /**
     * Maps UPPER(TRIM(nik)) => separation date ('YYYY-MM-DD') or '' when separated without resign_date.
     *
     * @param  array<int, string|null>  $niks
     * @return array<string, string>
     */
    private function separatedDateMap(array $niks): array
    {
        $clean = array_values(array_unique(array_filter(array_map(
            static fn ($nik): string => strtoupper(trim((string) $nik)),
            $niks
        ))));

        if ($clean === []) {
            return [];
        }

        $map = [];
        foreach (array_chunk($clean, 400) as $chunk) {
            Employee::query()
                ->whereIn(DB::raw('UPPER(TRIM(nik))'), $chunk)
                ->separated()
                ->get(['nik', 'resign_date'])
                ->each(function (Employee $emp) use (&$map): void {
                    $key = strtoupper(trim((string) $emp->nik));
                    if ($key !== '') {
                        $map[$key] = $emp->resign_date?->toDateString() ?? '';
                    }
                });
        }

        return $map;
    }

    /** @param array<string, string> $separatedMap */
    private function isSeparatedOnDate(array $separatedMap, string $nik, string $workDate): bool
    {
        $key = strtoupper(trim($nik));
        if ($key === '' || ! array_key_exists($key, $separatedMap)) {
            return false;
        }

        $cutoff = $separatedMap[$key];

        return $cutoff === '' || substr($workDate, 0, 10) >= $cutoff;
    }

    /**
     * @param  string|array<int, string>|null  $stationLimit
     * @return array<int, string>
     */
    public function availableStations(string|array|null $stationLimit = null): array
    {
        if (is_array($stationLimit)) {
            $clean = array_values(array_unique(array_filter(array_map(static fn ($v): string => strtoupper(trim((string) $v)), $stationLimit))));
            if ($clean !== []) {
                sort($clean);

                return $clean;
            }
        } elseif (is_string($stationLimit) && trim($stationLimit) !== '') {
            return [strtoupper(trim($stationLimit))];
        }

        $rosterStations = RosterEntry::query()
            ->whereNotNull('station')
            ->where('station', '!=', '')
            ->selectRaw('UPPER(TRIM(station)) as sta')
            ->distinct()
            ->pluck('sta');

        $employeeStations = Employee::query()
            ->whereNotNull('station')
            ->where('station', '!=', '')
            ->selectRaw('UPPER(TRIM(station)) as sta')
            ->distinct()
            ->pluck('sta');

        $trainingStations = EmployeeTraining::query()
            ->whereNotNull('station')
            ->where('station', '!=', '')
            ->selectRaw('UPPER(TRIM(station)) as sta')
            ->distinct()
            ->pluck('sta');

        $pasStations = RegistryRecord::query()
            ->where('module', 'pas')
            ->get(['data'])
            ->map(function (RegistryRecord $rec): string {
                $raw = $rec->data['airport'] ?? ($rec->data['station'] ?? '');

                return strtoupper(trim((string) $raw));
            })
            ->filter();

        return $rosterStations
            ->merge($employeeStations)
            ->merge($trainingStations)
            ->merge($pasStations)
            ->map(static fn (string $s): string => strtoupper(trim($s)))
            ->filter(static fn (string $s): bool => $s !== '' && $s !== '-')
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /** @return array<int, string> */
    public function availableTeams(?string $teamLimit = null): array
    {
        if ($teamLimit !== null && $teamLimit !== '') {
            return [strtoupper($teamLimit)];
        }

        $fromDb = RosterEntry::query()
            ->whereNotNull('team')
            ->where('team', '!=', '')
            ->select('team')
            ->distinct()
            ->orderBy('team')
            ->pluck('team')
            ->map(fn (string $t): string => strtoupper(trim($t)))
            ->all();

        $merged = array_values(array_unique(array_merge(self::DEFAULT_TEAMS, $fromDb)));

        return array_values(array_filter($merged, fn (string $t): bool => $t !== ''));
    }

    /** @return array<int, string> */
    public function availableSupervisors(): array
    {
        return Employee::query()
            ->whereNotNull('supervisor_name')
            ->where('supervisor_name', '!=', '')
            ->select('supervisor_name')
            ->distinct()
            ->orderBy('supervisor_name')
            ->pluck('supervisor_name')
            ->map(fn (string $s): string => strtoupper(trim($s)))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Quick options for interactive schedule modals & dropdowns.
     *
     * @return array{non_working: array<int, array{code: string, label: string, category: string}>, working: array<int, array{code: string, shift: string, time_range: ?string}>}
     */
    public function codeOptions(): array
    {
        $nonWorking = [
            ['code' => 'TR', 'label' => 'Training (TR)', 'category' => RosterEntry::CATEGORY_TRAINING],
            ['code' => 'TRN', 'label' => 'Training (TRN)', 'category' => RosterEntry::CATEGORY_TRAINING],
            ['code' => 'P00', 'label' => 'Training (P00)', 'category' => RosterEntry::CATEGORY_TRAINING],
            ['code' => 'SPD', 'label' => 'Official Travel (SPD)', 'category' => RosterEntry::CATEGORY_SPD],
            ['code' => 'ASM', 'label' => 'Assessment (ASM)', 'category' => RosterEntry::CATEGORY_ASSESSMENT],
            ['code' => 'OFF', 'label' => 'Day Off (OFF)', 'category' => RosterEntry::CATEGORY_OFF],
            ['code' => 'C', 'label' => 'Leave (C)', 'category' => RosterEntry::CATEGORY_CUTI],
            ['code' => 'S', 'label' => 'Sick Leave (S)', 'category' => RosterEntry::CATEGORY_SAKIT],
        ];

        $working = ShiftCode::query()
            ->whereNotNull('shift')
            ->orderByRaw("CASE shift WHEN 'PAGI' THEN 1 WHEN 'SIANG' THEN 2 WHEN 'MALAM' THEN 3 ELSE 4 END")
            ->orderBy('code')
            ->get(['code', 'shift', 'time_range'])
            ->map(fn (ShiftCode $sc): array => [
                'code' => strtoupper(trim((string) $sc->code)),
                'shift' => strtoupper(trim((string) $sc->shift)),
                'time_range' => $sc->time_range,
            ])
            ->values()
            ->all();

        if ($working === []) {
            $working = [
                ['code' => 'P40', 'shift' => 'PAGI', 'time_range' => '08:00-17:00'],
                ['code' => 'P33', 'shift' => 'PAGI', 'time_range' => '07:00-19:00'],
                ['code' => 'S10', 'shift' => 'SIANG', 'time_range' => '12:00-21:00'],
                ['code' => 'S12', 'shift' => 'SIANG', 'time_range' => '14:00-23:00'],
                ['code' => 'M11', 'shift' => 'MALAM', 'time_range' => '19:00-07:00'],
                ['code' => 'M21', 'shift' => 'MALAM', 'time_range' => '20:00-08:00'],
            ];
        }

        return [
            'non_working' => $nonWorking,
            'working' => $working,
        ];
    }

    /**
     * Resolves a shift code (e.g., P40, S10, M11, TRN, P00, SPD, ASM, OFF, C, S, PAGI, SIANG, MALAM)
     * into [normalizedCode, shiftBucketOrNull, scheduleCategory].
     *
     * @return array{code: string, shift: ?string, category: string}
     */
    public function resolveShiftCode(string $rawCode): array
    {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            $code = 'OFF';
        }

        $nonWorkingExplicit = ['P00', 'TR', 'TRN', 'SPD', 'ASM', 'OFF', 'C', 'CT', 'CUTI', 'AL', 'S', 'SK', 'SKT', 'SAKIT', 'A', 'ALPA', 'ALPHA', 'TRAINING', 'ASSESSMENT', 'LIBUR'];
        if (in_array($code, $nonWorkingExplicit, true) || str_starts_with($code, 'TR') || str_starts_with($code, 'SPD') || str_starts_with($code, 'ASM')) {
            return [
                'code' => $code,
                'shift' => null,
                'category' => RosterEntry::categoryFor(null, $code),
            ];
        }

        if (in_array($code, ['PAGI', 'SIANG', 'MALAM'], true)) {
            return [
                'code' => $code,
                'shift' => $code,
                'category' => RosterEntry::CATEGORY_WORKING,
            ];
        }

        $dbCode = ShiftCode::where('code', $code)->first(['shift', 'label']);
        if ($dbCode) {
            $shift = $dbCode->shift ? strtoupper(trim((string) $dbCode->shift)) : null;

            return [
                'code' => $code,
                'shift' => $shift,
                'category' => RosterEntry::categoryFor($shift, $code, $dbCode->label),
            ];
        }

        $inferredShift = match (true) {
            (bool) preg_match('/^P\d/', $code) && $code !== 'P00' => 'PAGI',
            (bool) preg_match('/^S\d/', $code) => 'SIANG',
            (bool) preg_match('/^M\d/', $code) => 'MALAM',
            default => null,
        };

        return [
            'code' => $code,
            'shift' => $inferredShift,
            'category' => RosterEntry::categoryFor($inferredShift, $code),
        ];
    }

    /**
     * Updates or inserts a single roster cell while enforcing shift = null for non-working statuses.
     */
    public function updateScheduleCell(
        string $employeeId,
        string $station,
        string $workDate,
        string $shiftCode,
        ?string $notes = null,
        ?string $employeeName = null,
        ?string $position = null,
        ?string $team = null
    ): RosterEntry {
        $resolved = $this->resolveShiftCode($shiftCode);
        $sta = strtoupper(trim($station));
        $empId = strtoupper(trim($employeeId));
        $date = Carbon::parse($workDate)->toDateString();
        $this->clearRequestCache();

        return DB::transaction(function () use ($empId, $sta, $date, $resolved, $notes, $employeeName, $position, $team): RosterEntry {
            $existing = RosterEntry::where('employee_id', $empId)
                ->where('station', $sta)
                ->where(fn ($q) => $this->applySingleDate($q, 'work_date', $date))
                ->first();

            $emp = Employee::with('division:id,name')->whereRaw('UPPER(TRIM(nik)) = ?', [$empId])->first(['id', 'name', 'job_title', 'station', 'aoc', 'division_id']);
            if (! $existing) {
                $profile = RosterEntry::where('employee_id', $empId)
                    ->where('station', $sta)
                    ->orderByDesc('work_date')
                    ->first(['employee_name', 'position', 'team']);

                $employeeName = $employeeName ?: ($profile?->employee_name ?? $emp?->name);
                $position = $position ?: ($profile?->position ?? $emp?->job_title);
                $team = $team ?: $profile?->team;
            }
            $resolvedAoc = $emp
                ? Employee::normalizeAiecCgkAoc($emp->aoc, $sta, $emp->division?->name)
                : null;

            if ($existing) {
                $existing->update([
                    'shift_code' => $resolved['code'],
                    'shift' => $resolved['shift'],
                    'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : $notes,
                    'employee_name' => $employeeName ?: $existing->employee_name,
                    'position' => $position ?: $existing->position,
                    'team' => $team ? strtoupper(trim($team)) : $existing->team,
                    'aoc' => $resolvedAoc,
                ]);

                return $existing->refresh();
            }

            $this->ensureShiftCodeExists($resolved);

            return RosterEntry::create([
                'work_date' => $date,
                'station' => $sta,
                'employee_id' => $empId,
                'employee_name' => $employeeName ?: null,
                'position' => $position ?: null,
                'team' => $team ? strtoupper(trim($team)) : null,
                'aoc' => $resolvedAoc,
                'shift_code' => $resolved['code'],
                'shift' => $resolved['shift'],
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            ]);
        });
    }

    /**
     * Applies a schedule change (e.g., TRN, SPD, ASM, OFF, P40) over an inclusive date range.
     */
    public function bulkUpdateRange(
        string $employeeId,
        string $station,
        string $fromDate,
        string $toDate,
        string $shiftCode,
        ?string $notes = null,
        ?string $employeeName = null,
        ?string $position = null,
        ?string $team = null
    ): int {
        $start = Carbon::parse($fromDate)->startOfDay();
        $end = Carbon::parse($toDate)->startOfDay();
        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        $count = 0;
        DB::transaction(function () use ($employeeId, $station, $start, $end, $shiftCode, $notes, $employeeName, $position, $team, &$count): void {
            foreach (CarbonPeriod::create($start, $end) as $day) {
                $this->updateScheduleCell(
                    $employeeId,
                    $station,
                    $day->toDateString(),
                    $shiftCode,
                    $notes,
                    $employeeName,
                    $position,
                    $team
                );
                $count++;
            }
        });

        return $count;
    }

    private function ensureShiftCodeExists(array $resolved): void
    {
        if (array_key_exists($resolved['code'], RosterImporter::DEFAULT_STATUS_CODES)) {
            $meta = RosterImporter::DEFAULT_STATUS_CODES[$resolved['code']];
            ShiftCode::firstOrCreate(
                ['code' => $resolved['code']],
                ['shift' => $meta['shift'], 'time_range' => $meta['time'], 'label' => $meta['label']]
            );
        }
    }

    /**
     * Daily breakdown: station x team matrix + employee rows linked with Daily Report activity.
     *
     * @return array{
     *   date: string,
     *   kpis: array<string, int>,
     *   teams: array<int, string>,
     *   stations: array<int, array<string, mixed>>,
     *   employees: array<int, array<string, mixed>>,
     *   unmatched_dr: array<int, array<string, mixed>>
     * }
     */
    public function dailySummary(
        string $date,
        string|array|null $station = null,
        ?string $team = null,
        ?string $categoryFilter = null,
        string $search = '',
        ?string $supervisor = null,
        ?string $aoc = null
    ): array {
        $d = Carbon::parse($date)->toDateString();
        $labels = $this->shiftLabels();

        $query = RosterEntry::query()
            ->where(fn ($q) => $this->applySingleDate($q, 'work_date', $d))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->when($team !== null && $team !== '', fn ($q) => $q->where('team', strtoupper($team)));

        $entries = $query->orderBy('station')->orderBy('team')->orderBy('employee_name')->get();

        $activeEmployees = Employee::query()
            ->active()
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->get(['id', 'nik', 'name', 'station', 'aoc', 'supervisor_name', 'directorate', 'job_title', 'position_id', 'division_id']);

        $attRecords = AttendanceRecord::query()
            ->where(fn ($q) => $this->applySingleDate($q, 'work_date', $d))
            ->get()
            ->keyBy(fn ($r) => strtoupper(trim((string) $r->employee_nik)));

        $approvedRequests = RosterScheduleRequest::query()
            ->where('status', RosterScheduleRequest::STATUS_APPROVED)
            ->whereDate('start_date', '<=', $d)
            ->whereDate('end_date', '>=', $d)
            ->get()
            ->keyBy(fn ($r) => strtoupper(trim((string) $r->employee_nik)));

        $teams = $this->resolveTeamsInEntries($entries);
        $linkage = $this->collectDailyReportLinkage($d, $d, $entries, $station);

        $allEmpIds = array_unique(array_merge(
            $entries->pluck('employee_id')->map(fn ($k) => strtoupper(trim((string) $k)))->all(),
            $activeEmployees->pluck('nik')->map(fn ($k) => strtoupper(trim((string) $k)))->all()
        ));
        $profileMap = $this->resolveEmployeeProfileMap($allEmpIds);
        $separatedMap = $this->separatedDateMap($entries->pluck('employee_id')->all());

        $rows = [];
        $stationBuckets = [];
        $supervisorBuckets = [];
        $aocBuckets = [];
        $kpis = $this->emptyCounters();
        $uniqueEmployees = [];
        $processedEmps = [];
        $aocFilterNorm = $aoc !== null && trim($aoc) !== '' ? strtoupper(trim($aoc)) : '';

        // Pre-populate supervisor buckets from active workforce pool so total manpower is accurate
        foreach ($activeEmployees as $emp) {
            $empKey = strtoupper(trim((string) $emp->nik));
            $empSta = strtoupper(trim((string) ($emp->station ?: 'CGK')));
            $empDiv = (string) ($profileMap[$empKey]['division'] ?? '');
            $empAoc = Employee::normalizeAiecCgkAoc($emp->aoc ?: ($profileMap[$empKey]['aoc'] ?? null), $empSta, $empDiv);
            if ($aocFilterNorm !== '' && ! $this->matchesAocFilter($empAoc, $empSta, $empDiv, $aocFilterNorm)) {
                continue;
            }
            $spv = $emp->supervisor_name ?: ($profileMap[$empKey]['supervisor'] ?? 'TANPA ATASAN');
            if (! isset($supervisorBuckets[$spv])) {
                $supervisorBuckets[$spv] = [
                    'supervisor' => $spv,
                    'working_total' => 0,
                    'pagi' => 0,
                    'siang' => 0,
                    'malam' => 0,
                    'training' => 0,
                    'spd' => 0,
                    'assessment' => 0,
                    'off' => 0,
                    'cuti' => 0,
                    'sakit' => 0,
                    'total' => 0,
                    'total_mp' => 0,
                    'tidak_hadir' => 0,
                    'dr_active' => 0,
                    'mismatch' => 0,
                ];
            }
            $supervisorBuckets[$spv]['total_mp']++;
            $supervisorBuckets[$spv]['total']++;
        }

        foreach ($entries as $entry) {
            $cat = $entry->scheduleCategory($labels[strtoupper((string) $entry->shift_code)] ?? null);
            $empKey = strtoupper(trim((string) $entry->employee_id));
            if ($this->isSeparatedOnDate($separatedMap, $empKey, $d)) {
                continue;
            }
            $processedEmps[$empKey] = true;
            $profile = $profileMap[$empKey] ?? null;
            $sta = strtoupper(trim((string) $entry->station));
            $tm = strtoupper(trim((string) ($profile['canonical_team'] ?? ($entry->team ?: 'OTHER'))));
            $empDiv = ($profile['division'] ?? '-') !== '-' ? $profile['division'] : $tm;
            $empAoc = Employee::normalizeAiecCgkAoc($profile !== null ? $profile['aoc'] : $entry->aoc, $sta, $empDiv);
            $empName = ($profile['name'] ?? '') !== '' ? $profile['name'] : ($entry->employee_name ?: $empKey);
            $empPos = ($profile['position'] ?? '-') !== '-' ? $profile['position'] : ($entry->position ?: '-');
            $spv = $profile['supervisor'] ?? 'TANPA ATASAN';

            $empDr = $linkage['by_employee'][$empKey]['by_date'][$d] ?? [
                'cbm' => 0,
                'painting' => 0,
                'aiec' => 0,
                'man_hour' => 0.0,
                'docs' => [],
            ];
            $hasDr = ($empDr['cbm'] + $empDr['painting'] + $empDr['aiec']) > 0;
            $isMismatch = $entry->shift === null && $hasDr;

            // Collect AIEC CGK AOC recap before applying the AOC filter so users can switch chips freely
            if (Employee::isAiecCgk($sta, $empDiv)) {
                $this->accumulateAocBucket($aocBuckets, $empAoc, $empKey, $cat, $entry->shift, $hasDr, $isMismatch);
            }
            if ($aocFilterNorm !== '' && ! $this->matchesAocFilter($empAoc, $sta, $empDiv, $aocFilterNorm)) {
                continue;
            }

            // Accumulate unfiltered KPIs & station matrix (for active filters station/team)
            $uniqueEmployees[$empKey] = true;
            $this->accumulateCategoryCounter($kpis, $cat, $entry->shift);
            if ($hasDr) {
                $kpis['linked_dr']++;
            }
            if ($isMismatch) {
                $kpis['mismatch']++;
            }

            if (! isset($stationBuckets[$sta])) {
                $stationBuckets[$sta] = [
                    'station' => $sta,
                    'teams' => [],
                    'working_total' => 0,
                    'pagi' => 0,
                    'siang' => 0,
                    'malam' => 0,
                    'training' => 0,
                    'spd' => 0,
                    'assessment' => 0,
                    'off' => 0,
                    'cuti' => 0,
                    'sakit' => 0,
                    'total' => 0,
                    'dr_active' => 0,
                    'mismatch' => 0,
                ];
                foreach ($teams as $t) {
                    $stationBuckets[$sta]['teams'][$t] = ['PAGI' => 0, 'SIANG' => 0, 'MALAM' => 0, 'total' => 0];
                }
            }

            $stationBuckets[$sta]['total']++;
            if ($entry->shift !== null) {
                $stationBuckets[$sta]['working_total']++;
                $sh = strtoupper((string) $entry->shift);
                if (isset($stationBuckets[$sta][$this->shiftBucketKey($sh)])) {
                    $stationBuckets[$sta][$this->shiftBucketKey($sh)]++;
                }
                if (isset($stationBuckets[$sta]['teams'][$tm][$sh])) {
                    $stationBuckets[$sta]['teams'][$tm][$sh]++;
                    $stationBuckets[$sta]['teams'][$tm]['total']++;
                }
            } else {
                $catKey = strtolower($cat);
                if (isset($stationBuckets[$sta][$catKey])) {
                    $stationBuckets[$sta][$catKey]++;
                }
            }
            if ($hasDr) {
                $stationBuckets[$sta]['dr_active']++;
            }
            if ($isMismatch) {
                $stationBuckets[$sta]['mismatch']++;
            }

            // Accumulate supervisor breakdown
            if (! isset($supervisorBuckets[$spv])) {
                $supervisorBuckets[$spv] = [
                    'supervisor' => $spv,
                    'working_total' => 0,
                    'pagi' => 0,
                    'siang' => 0,
                    'malam' => 0,
                    'training' => 0,
                    'spd' => 0,
                    'assessment' => 0,
                    'off' => 0,
                    'cuti' => 0,
                    'sakit' => 0,
                    'total' => 0,
                    'total_mp' => 0,
                    'tidak_hadir' => 0,
                    'dr_active' => 0,
                    'mismatch' => 0,
                ];
                $supervisorBuckets[$spv]['total_mp']++;
                $supervisorBuckets[$spv]['total']++;
            }
            if ($entry->shift !== null) {
                $supervisorBuckets[$spv]['working_total']++;
                $sh = strtoupper((string) $entry->shift);
                if (isset($supervisorBuckets[$spv][$this->shiftBucketKey($sh)])) {
                    $supervisorBuckets[$spv][$this->shiftBucketKey($sh)]++;
                }
            } else {
                $catKey = strtolower($cat);
                if (in_array($catKey, ['training', 'spd', 'assessment', 'sakit', 'cuti'], true)) {
                    $supervisorBuckets[$spv][$catKey]++;
                    $supervisorBuckets[$spv]['tidak_hadir']++;
                } elseif ($catKey === 'off') {
                    $supervisorBuckets[$spv]['off']++;
                } else {
                    $supervisorBuckets[$spv]['tidak_hadir']++;
                }
            }
            if ($hasDr) {
                $supervisorBuckets[$spv]['dr_active']++;
            }
            if ($isMismatch) {
                $supervisorBuckets[$spv]['mismatch']++;
            }

            if ($supervisor !== null && $supervisor !== '' && strtoupper(trim($spv)) !== strtoupper(trim($supervisor))) {
                continue;
            }
            if ($categoryFilter !== null && $categoryFilter !== '' && strtoupper($categoryFilter) !== 'MISMATCH' && strtoupper($categoryFilter) !== $cat) {
                continue;
            }
            if ($categoryFilter !== null && strtoupper($categoryFilter) === 'MISMATCH' && ! $isMismatch) {
                continue;
            }
            if ($search !== '') {
                $needle = strtoupper(trim($search));
                $hayName = strtoupper((string) $entry->employee_name);
                $hayPos = strtoupper((string) ($entry->position ?: ($profileMap[$empKey]['position'] ?? '')));
                $hayDiv = strtoupper((string) ($profileMap[$empKey]['division'] ?? ''));
                $hayTeam = strtoupper((string) ($entry->team ?? ''));
                $haySpv = strtoupper((string) $spv);
                if (
                    ! str_contains($empKey, $needle)
                    && ! str_contains($hayName, $needle)
                    && ! str_contains($hayPos, $needle)
                    && ! str_contains($hayDiv, $needle)
                    && ! str_contains($hayTeam, $needle)
                    && ! str_contains($haySpv, $needle)
                    && ! str_contains($sta, $needle)
                ) {
                    continue;
                }
            }

            $rows[] = [
                'id' => $entry->id,
                'work_date' => $d,
                'employee_id' => $empKey,
                'employee_name' => $empName,
                'division' => $profile['division'] ?? '-',
                'position' => $empPos,
                'station' => $sta,
                'aoc' => $empAoc,
                'team' => $profile['canonical_team'] ?? ($entry->team ?: '-'),
                'supervisor' => $spv,
                'shift_code' => strtoupper((string) $entry->shift_code),
                'shift' => $entry->shift,
                'category' => $cat,
                'notes' => $entry->notes,
                'dr' => $empDr,
                'has_dr' => $hasDr,
                'mismatch' => $isMismatch,
            ];
        }

        // Process active employees who do not have an explicit roster entry for this date
        foreach ($activeEmployees as $emp) {
            $empKey = strtoupper(trim((string) $emp->nik));
            if (isset($processedEmps[$empKey])) {
                continue;
            }
            $processedEmps[$empKey] = true;
            $sta = strtoupper(trim((string) ($emp->station ?: 'CGK')));
            $tm = strtoupper(trim((string) ($profileMap[$empKey]['division'] ?? ($emp->directorate ?: 'OTHER'))));
            $empAoc = Employee::normalizeAiecCgkAoc($emp->aoc ?: ($profileMap[$empKey]['aoc'] ?? null), $sta, $tm);
            $spv = $emp->supervisor_name ?: ($profileMap[$empKey]['supervisor'] ?? 'TANPA ATASAN');

            // Determine non-rostered status for this date from requests / attendance
            $req = $approvedRequests[$empKey] ?? null;
            $att = $attRecords[$empKey] ?? null;
            $cat = 'OFF';
            $shiftCode = 'OFF';
            $shift = null;
            $reqNotes = null;

            if ($req !== null) {
                $type = strtolower((string) ($req->target_code ?: $req->module_type));
                if (in_array($type, ['tr', 'training'], true)) {
                    $cat = 'TRAINING';
                    $shiftCode = 'TR';
                } elseif ($type === 'spd') {
                    $cat = 'SPD';
                    $shiftCode = 'SPD';
                } elseif (in_array($type, ['asm', 'assessment'], true)) {
                    $cat = 'ASSESSMENT';
                    $shiftCode = 'ASM';
                } elseif (in_array($type, ['c', 'cuti', 'leave'], true)) {
                    $cat = 'CUTI';
                    $shiftCode = 'C';
                } elseif (in_array($type, ['s', 'sakit', 'sick'], true)) {
                    $cat = 'SAKIT';
                    $shiftCode = 'S';
                }
                $reqNotes = $req->title;
            } elseif ($att !== null) {
                $code = strtoupper(trim((string) $att->status_code));
                $grp = strtolower(trim((string) $att->status_group));
                if ($code === 'TR' || $grp === 'training') {
                    $cat = 'TRAINING';
                    $shiftCode = 'TR';
                } elseif ($code === 'SPD' || $grp === 'spd') {
                    $cat = 'SPD';
                    $shiftCode = 'SPD';
                } elseif ($code === 'ASM' || $grp === 'assessment') {
                    $cat = 'ASSESSMENT';
                    $shiftCode = 'ASM';
                } elseif ($code === 'S' || $grp === 'sakit') {
                    $cat = 'SAKIT';
                    $shiftCode = 'S';
                } elseif ($code === 'C' || $grp === 'cuti') {
                    $cat = 'CUTI';
                    $shiftCode = 'C';
                } elseif (in_array($code, ['A', 'I'], true) || in_array($grp, ['alpa', 'izin'], true)) {
                    $cat = $code === 'A' ? 'ALPA' : 'IZIN';
                    $shiftCode = $code ?: 'TH';
                } elseif ($code === 'H' || $grp === 'hadir') {
                    $cat = 'WORKING';
                    $shiftCode = 'PRES';
                    $shift = 'PAGI';
                }
                $reqNotes = $att->notes;
            }

            $empDr = $linkage['by_employee'][$empKey]['by_date'][$d] ?? [
                'cbm' => 0,
                'painting' => 0,
                'aiec' => 0,
                'man_hour' => 0.0,
                'docs' => [],
            ];
            $hasDr = ($empDr['cbm'] + $empDr['painting'] + $empDr['aiec']) > 0;
            $isMismatch = $shift === null && $hasDr;

            if (Employee::isAiecCgk($sta, $tm)) {
                $this->accumulateAocBucket($aocBuckets, $empAoc, $empKey, $cat, $shift, $hasDr, $isMismatch);
            }
            if ($aocFilterNorm !== '' && ! $this->matchesAocFilter($empAoc, $sta, $tm, $aocFilterNorm)) {
                continue;
            }

            // KPIs & unique employee
            $uniqueEmployees[$empKey] = true;
            $this->accumulateCategoryCounter($kpis, $cat, $shift);
            if ($hasDr) {
                $kpis['linked_dr']++;
            }
            if ($isMismatch) {
                $kpis['mismatch']++;
            }

            // Station buckets
            if (! isset($stationBuckets[$sta])) {
                $stationBuckets[$sta] = [
                    'station' => $sta,
                    'teams' => [],
                    'working_total' => 0,
                    'pagi' => 0,
                    'siang' => 0,
                    'malam' => 0,
                    'training' => 0,
                    'spd' => 0,
                    'assessment' => 0,
                    'off' => 0,
                    'cuti' => 0,
                    'sakit' => 0,
                    'total' => 0,
                    'dr_active' => 0,
                    'mismatch' => 0,
                ];
                foreach ($teams as $t) {
                    $stationBuckets[$sta]['teams'][$t] = ['PAGI' => 0, 'SIANG' => 0, 'MALAM' => 0, 'total' => 0];
                }
            }
            $stationBuckets[$sta]['total']++;
            if ($shift !== null) {
                $stationBuckets[$sta]['working_total']++;
                $sh = strtoupper((string) $shift);
                if (isset($stationBuckets[$sta][$this->shiftBucketKey($sh)])) {
                    $stationBuckets[$sta][$this->shiftBucketKey($sh)]++;
                }
            } else {
                $catKey = strtolower($cat);
                if (isset($stationBuckets[$sta][$catKey])) {
                    $stationBuckets[$sta][$catKey]++;
                }
            }
            if ($hasDr) {
                $stationBuckets[$sta]['dr_active']++;
            }
            if ($isMismatch) {
                $stationBuckets[$sta]['mismatch']++;
            }

            // Supervisor buckets
            if (! isset($supervisorBuckets[$spv])) {
                $supervisorBuckets[$spv] = [
                    'supervisor' => $spv,
                    'working_total' => 0,
                    'pagi' => 0,
                    'siang' => 0,
                    'malam' => 0,
                    'training' => 0,
                    'spd' => 0,
                    'assessment' => 0,
                    'off' => 0,
                    'cuti' => 0,
                    'sakit' => 0,
                    'total' => 0,
                    'total_mp' => 0,
                    'tidak_hadir' => 0,
                    'dr_active' => 0,
                    'mismatch' => 0,
                ];
                $supervisorBuckets[$spv]['total_mp']++;
                $supervisorBuckets[$spv]['total']++;
            }
            if ($shift !== null) {
                $supervisorBuckets[$spv]['working_total']++;
                $sh = strtoupper((string) $shift);
                if (isset($supervisorBuckets[$spv][$this->shiftBucketKey($sh)])) {
                    $supervisorBuckets[$spv][$this->shiftBucketKey($sh)]++;
                }
            } else {
                $catKey = strtolower($cat);
                if (in_array($catKey, ['training', 'spd', 'assessment', 'sakit', 'cuti'], true)) {
                    $supervisorBuckets[$spv][$catKey]++;
                    $supervisorBuckets[$spv]['tidak_hadir']++;
                } elseif ($catKey === 'off') {
                    $supervisorBuckets[$spv]['off']++;
                } else {
                    $supervisorBuckets[$spv]['tidak_hadir']++;
                }
            }
            if ($hasDr) {
                $supervisorBuckets[$spv]['dr_active']++;
            }
            if ($isMismatch) {
                $supervisorBuckets[$spv]['mismatch']++;
            }

            // Check filters for employee rows
            if ($supervisor !== null && $supervisor !== '' && strtoupper(trim($spv)) !== strtoupper(trim($supervisor))) {
                continue;
            }
            if ($categoryFilter !== null && $categoryFilter !== '' && strtoupper($categoryFilter) !== 'MISMATCH' && strtoupper($categoryFilter) !== $cat) {
                continue;
            }
            if ($categoryFilter !== null && strtoupper($categoryFilter) === 'MISMATCH' && ! $isMismatch) {
                continue;
            }
            if ($search !== '') {
                $needle = strtoupper(trim($search));
                $hayName = strtoupper((string) $emp->name);
                $hayPos = strtoupper((string) ($emp->job_title ?: ($profileMap[$empKey]['position'] ?? '')));
                $hayDiv = strtoupper((string) ($profileMap[$empKey]['division'] ?? ''));
                $hayTeam = strtoupper((string) ($profileMap[$empKey]['division'] ?? ($emp->directorate ?: '')));
                $haySpv = strtoupper((string) $spv);
                if (
                    ! str_contains($empKey, $needle)
                    && ! str_contains($hayName, $needle)
                    && ! str_contains($hayPos, $needle)
                    && ! str_contains($hayDiv, $needle)
                    && ! str_contains($hayTeam, $needle)
                    && ! str_contains($haySpv, $needle)
                    && ! str_contains($sta, $needle)
                ) {
                    continue;
                }
            }

            $rows[] = [
                'id' => 'off-'.$empKey,
                'work_date' => $d,
                'employee_id' => $empKey,
                'employee_name' => $emp->name ?: $empKey,
                'division' => $profileMap[$empKey]['division'] ?? '-',
                'position' => $emp->job_title ?: ($profileMap[$empKey]['position'] ?? '-'),
                'station' => $sta,
                'aoc' => $empAoc,
                'team' => $profileMap[$empKey]['division'] ?? ($emp->directorate ?: '-'),
                'supervisor' => $spv,
                'shift_code' => $shiftCode,
                'shift' => $shift,
                'category' => $cat,
                'notes' => $reqNotes,
                'dr' => $empDr,
                'has_dr' => $hasDr,
                'mismatch' => $isMismatch,
            ];
        }

        // Finalize supervisor counters: ensure off = max(0, total_mp - (working_total + tidak_hadir))
        foreach ($supervisorBuckets as $spv => &$b) {
            $b['off'] = max(0, $b['total_mp'] - ($b['working_total'] + $b['tidak_hadir']));
        }
        unset($b);

        $kpis['employees'] = count($uniqueEmployees);
        uasort($stationBuckets, fn (array $a, array $b): int => $b['working_total'] <=> $a['working_total']);
        uasort($supervisorBuckets, fn (array $a, array $b): int => $b['total_mp'] <=> $a['total_mp']);

        return [
            'date' => $d,
            'kpis' => $kpis,
            'teams' => $teams,
            'stations' => array_values($stationBuckets),
            'supervisors' => array_values($supervisorBuckets),
            'aiec_cgk_aoc_summary' => $this->buildAiecCgkAocSummary($aocBuckets),
            'employees' => $rows,
            'unmatched_dr' => $linkage['unmatched'],
        ];
    }

    /**
     * Weekly manpower summary (Monday to Sunday containing `$anyDate`).
     *
     * @return array{
     *   from: string,
     *   to: string,
     *   week_number: int,
     *   kpis: array<string, mixed>,
     *   days: array<int, array<string, mixed>>,
     *   stations: array<int, array<string, mixed>>
     * }
     */
    public function weeklySummary(
        string $anyDate,
        string|array|null $station = null,
        ?string $team = null,
        ?string $supervisor = null,
        ?string $aoc = null
    ): array {
        $anchor = Carbon::parse($anyDate);
        $from = $anchor->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
        $to = $anchor->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();
        $labels = $this->shiftLabels();

        $entries = RosterEntry::query()
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->when($team !== null && $team !== '', fn ($q) => $q->where('team', strtoupper($team)))
            ->get();

        $linkage = $this->collectDailyReportLinkage($from, $to, $entries, $station);
        $profileMap = $this->resolveEmployeeProfileMap($entries->pluck('employee_id')->all());
        $separatedMap = $this->separatedDateMap($entries->pluck('employee_id')->all());

        if ($supervisor !== null && $supervisor !== '') {
            $supFilter = strtoupper(trim($supervisor));
            $entries = $entries->filter(function ($entry) use ($profileMap, $supFilter) {
                $empKey = strtoupper(trim((string) $entry->employee_id));
                $empSpv = strtoupper(trim((string) ($profileMap[$empKey]['supervisor'] ?? '')));

                return $empSpv === $supFilter;
            });
        }

        $daysMap = [];
        foreach (CarbonPeriod::create($from, $to) as $dt) {
            $ds = $dt->toDateString();
            $daysMap[$ds] = array_merge(['date' => $ds, 'label' => $dt->format('D, d M')], $this->emptyCounters(), [
                'cbm_dr' => 0,
                'painting_dr' => 0,
                'aiec_dr' => 0,
            ]);
        }

        $stationBuckets = [];
        $aocBuckets = [];
        $kpis = array_merge($this->emptyCounters(), ['avg_working_per_day' => 0.0]);
        $uniqueEmployees = [];
        $aocFilterNorm = $aoc !== null && trim($aoc) !== '' ? strtoupper(trim($aoc)) : '';

        foreach ($entries as $entry) {
            $ds = $entry->work_date->toDateString();
            $cat = $entry->scheduleCategory($labels[strtoupper((string) $entry->shift_code)] ?? null);
            $empKey = strtoupper(trim((string) $entry->employee_id));
            if ($this->isSeparatedOnDate($separatedMap, $empKey, $ds)) {
                continue;
            }
            $profile = $profileMap[$empKey] ?? null;
            $sta = strtoupper(trim((string) $entry->station));
            $empDiv = ($profile['division'] ?? '-') !== '-' ? $profile['division'] : (string) ($entry->team ?? '');
            $empAoc = Employee::normalizeAiecCgkAoc($profile !== null ? $profile['aoc'] : $entry->aoc, $sta, $empDiv);

            $empDrDay = $linkage['by_employee'][$empKey]['by_date'][$ds] ?? ['cbm' => 0, 'painting' => 0, 'aiec' => 0, 'man_hour' => 0.0];
            $hasDr = ($empDrDay['cbm'] + $empDrDay['painting'] + $empDrDay['aiec']) > 0;
            $isMismatch = $entry->shift === null && $hasDr;

            if (Employee::isAiecCgk($sta, $empDiv)) {
                $this->accumulateAocBucket($aocBuckets, $empAoc, $empKey, $cat, $entry->shift, $hasDr, $isMismatch);
            }
            if ($aocFilterNorm !== '' && ! $this->matchesAocFilter($empAoc, $sta, $empDiv, $aocFilterNorm)) {
                continue;
            }

            $uniqueEmployees[$empKey] = true;
            $this->accumulateCategoryCounter($kpis, $cat, $entry->shift);

            if ($hasDr) {
                $kpis['linked_dr']++;
            }
            if ($isMismatch) {
                $kpis['mismatch']++;
            }

            if (isset($daysMap[$ds])) {
                $this->accumulateCategoryCounter($daysMap[$ds], $cat, $entry->shift);
                if ($hasDr) {
                    $daysMap[$ds]['linked_dr']++;
                }
                if ($isMismatch) {
                    $daysMap[$ds]['mismatch']++;
                }
                if ($empDrDay['cbm'] > 0) {
                    $daysMap[$ds]['cbm_dr']++;
                }
                if ($empDrDay['painting'] > 0) {
                    $daysMap[$ds]['painting_dr']++;
                }
                if ($empDrDay['aiec'] > 0) {
                    $daysMap[$ds]['aiec_dr']++;
                }
            }

            if (! isset($stationBuckets[$sta])) {
                $stationBuckets[$sta] = array_merge($this->emptyCounters(), ['station' => $sta, 'employees' => []]);
            }
            $stationBuckets[$sta]['employees'][$empKey] = true;
            $this->accumulateCategoryCounter($stationBuckets[$sta], $cat, $entry->shift);
            if ($hasDr) {
                $stationBuckets[$sta]['linked_dr']++;
            }
            if ($isMismatch) {
                $stationBuckets[$sta]['mismatch']++;
            }
        }

        $kpis['employees'] = count($uniqueEmployees);
        $kpis['avg_working_per_day'] = round($kpis['working'] / 7, 1);

        $stationsOut = array_map(function (array $row): array {
            $row['headcount'] = count($row['employees']);
            $row['avg_working_per_day'] = round($row['working'] / 7, 1);
            unset($row['employees']);

            return $row;
        }, array_values($stationBuckets));

        usort($stationsOut, fn (array $a, array $b): int => $b['working'] <=> $a['working']);

        return [
            'from' => $from,
            'to' => $to,
            'week_number' => $anchor->isoWeek(),
            'kpis' => $kpis,
            'days' => array_values($daysMap),
            'stations' => $stationsOut,
            'aiec_cgk_aoc_summary' => $this->buildAiecCgkAocSummary($aocBuckets),
        ];
    }

    /**
     * Monthly employee x date matrix + per-day manpower trend & Daily Report linkage counts.
     *
     * @return array{
     *   month: string,
     *   month_label_id: string,
     *   from: string,
     *   to: string,
     *   days: array<int, array{date: string, day: int, weekday: string, weekday_id: string, is_weekend: bool}>,
     *   daily_totals: array<string, array<string, int>>,
     *   kpis: array<string, mixed>,
     *   rows: array<int, array<string, mixed>>,
     *   unmatched_dr: array<int, array<string, mixed>>
     * }
     */
    public function monthlyMatrix(
        string $monthYm,
        string|array|null $station = null,
        ?string $team = null,
        ?string $categoryFilter = null,
        string $search = '',
        ?string $supervisor = null,
        ?string $aoc = null
    ): array {
        $start = Carbon::createFromFormat('Y-m', substr($monthYm, 0, 7))->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $from = $start->toDateString();
        $to = $end->toDateString();
        $labels = $this->shiftLabels();

        $entries = DB::table('roster_entries')
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->when($team !== null && $team !== '', fn ($q) => $q->where('team', strtoupper($team)))
            ->orderBy('station')
            ->orderBy('team')
            ->orderBy('employee_name')
            ->orderBy('work_date')
            ->get(['work_date', 'station', 'employee_id', 'employee_name', 'position', 'team', 'aoc', 'shift_code', 'shift', 'notes']);

        $linkage = $this->collectDailyReportLinkage($from, $to, $entries, $station);
        $profileMap = $this->resolveEmployeeProfileMap($entries->pluck('employee_id')->all());
        $separatedMap = $this->separatedDateMap($entries->pluck('employee_id')->all());

        $attRecords = DB::table('attendance_records')
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->get(['employee_nik', 'work_date', 'status_code', 'status_group', 'notes']);

        $attMap = [];
        $attDailyCounts = [];
        foreach ($attRecords as $ar) {
            $ads = substr((string) $ar->work_date, 0, 10);
            $anik = strtoupper(trim((string) $ar->employee_nik));
            $acode = strtoupper(trim((string) $ar->status_code));
            $agrp = strtolower(trim((string) $ar->status_group));
            $attMap[$anik.'|'.$ads] = [
                'code' => $acode,
                'group' => $agrp,
                'notes' => $ar->notes,
            ];
            $attDailyCounts[$ads][$acode] = ($attDailyCounts[$ads][$acode] ?? 0) + 1;
        }

        $indonesianWeekdays = [
            1 => 'SEN',
            2 => 'SEL',
            3 => 'RAB',
            4 => 'KAM',
            5 => 'JUM',
            6 => 'SAB',
            7 => 'MIN',
        ];
        $indonesianMonths = [
            1 => 'JANUARI',
            2 => 'FEBRUARI',
            3 => 'MARET',
            4 => 'APRIL',
            5 => 'MEI',
            6 => 'JUNI',
            7 => 'JULI',
            8 => 'AGUSTUS',
            9 => 'SEPTEMBER',
            10 => 'OKTOBER',
            11 => 'NOVEMBER',
            12 => 'DESEMBER',
        ];
        $monthLabelId = ($indonesianMonths[(int) $start->month] ?? strtoupper($start->format('F'))).' '.$start->year;

        $days = [];
        $dailyTotals = [];
        foreach (CarbonPeriod::create($from, $to) as $dt) {
            $ds = $dt->toDateString();
            $days[] = [
                'date' => $ds,
                'day' => (int) $dt->day,
                'weekday' => $dt->format('D'),
                'weekday_id' => $indonesianWeekdays[$dt->dayOfWeekIso] ?? strtoupper($dt->format('D')),
                'is_weekend' => $dt->isWeekend(),
            ];
            $dailyTotals[$ds] = $this->emptyCounters();
        }

        $empRows = [];
        $aocBuckets = [];
        $kpis = $this->emptyCounters();
        $uniqueEmployees = [];
        $aocFilterNorm = $aoc !== null && trim($aoc) !== '' ? strtoupper(trim($aoc)) : '';

        foreach ($entries as $entry) {
            $ds = substr((string) $entry->work_date, 0, 10);
            $sta = strtoupper(trim((string) $entry->station));
            $empId = strtoupper(trim((string) $entry->employee_id));
            if ($this->isSeparatedOnDate($separatedMap, $empId, $ds)) {
                continue;
            }
            $profile = $profileMap[$empId] ?? null;
            $empDiv = ($profile['division'] ?? '-') !== '-' ? $profile['division'] : (string) ($entry->team ?? '');
            $empAoc = Employee::normalizeAiecCgkAoc($profile !== null ? $profile['aoc'] : $entry->aoc, $sta, $empDiv);
            $rowKey = $sta.'|'.$empId;
            $cat = RosterEntry::categoryFor($entry->shift, $entry->shift_code, $labels[strtoupper((string) $entry->shift_code)] ?? null);

            $empDrDay = $linkage['by_employee'][$empId]['by_date'][$ds] ?? null;
            $hasDrDay = $empDrDay !== null && ($empDrDay['cbm'] + $empDrDay['painting'] + $empDrDay['aiec']) > 0;
            $isMismatch = $entry->shift === null && $hasDrDay;

            if (Employee::isAiecCgk($sta, $empDiv)) {
                $this->accumulateAocBucket($aocBuckets, $empAoc, $empId, $cat, $entry->shift, $hasDrDay, $isMismatch);
            }
            if ($aocFilterNorm !== '' && ! $this->matchesAocFilter($empAoc, $sta, $empDiv, $aocFilterNorm)) {
                continue;
            }

            $uniqueEmployees[$empId] = true;
            $this->accumulateCategoryCounter($kpis, $cat, $entry->shift);
            if (isset($dailyTotals[$ds])) {
                $this->accumulateCategoryCounter($dailyTotals[$ds], $cat, $entry->shift);
            }

            if (! isset($empRows[$rowKey])) {
                $empDr = $linkage['by_employee'][$empId] ?? null;
                $empRows[$rowKey] = [
                    'station' => $sta,
                    'aoc' => $empAoc,
                    'employee_id' => $empId,
                    'employee_name' => ($profile['name'] ?? '') !== '' ? $profile['name'] : ($entry->employee_name ?: $empId),
                    'division' => $profile['division'] ?? '-',
                    'position' => ($profile['position'] ?? '-') !== '-' ? $profile['position'] : ($entry->position ?: '-'),
                    'team' => $profile['canonical_team'] ?? ($entry->team ?: '-'),
                    'supervisor' => $profile['supervisor'] ?? 'TANPA ATASAN',
                    'cells' => [],
                    'counts' => [
                        'WORKING' => 0,
                        'TRAINING' => 0,
                        'SPD' => 0,
                        'ASSESSMENT' => 0,
                        'OFF' => 0,
                        'CUTI' => 0,
                        'SAKIT' => 0,
                    ],
                    'dr' => [
                        'cbm_jobs' => $empDr['cbm_jobs'] ?? 0,
                        'painting_jobs' => $empDr['painting_jobs'] ?? 0,
                        'aiec_jobs' => $empDr['aiec_jobs'] ?? 0,
                        'total_hours' => round($empDr['total_hours'] ?? 0.0, 1),
                        'active_days' => isset($empDr['by_date']) ? count($empDr['by_date']) : 0,
                        'mismatch_days' => 0,
                    ],
                ];
            }

            if ($hasDrDay) {
                $kpis['linked_dr']++;
                if (isset($dailyTotals[$ds])) {
                    $dailyTotals[$ds]['linked_dr']++;
                }
            }
            if ($isMismatch) {
                $kpis['mismatch']++;
                $empRows[$rowKey]['dr']['mismatch_days']++;
                if (isset($dailyTotals[$ds])) {
                    $dailyTotals[$ds]['mismatch']++;
                }
            }

            $empRows[$rowKey]['counts'][$cat] = ($empRows[$rowKey]['counts'][$cat] ?? 0) + 1;
            $attInfo = $attMap[$empId.'|'.$ds] ?? null;
            $empRows[$rowKey]['cells'][$ds] = [
                'code' => strtoupper((string) $entry->shift_code),
                'shift' => $entry->shift,
                'category' => $cat,
                'notes' => $entry->notes,
                'has_dr' => $hasDrDay,
                'mismatch' => $isMismatch,
                'att_code' => $attInfo['code'] ?? null,
                'att_group' => $attInfo['group'] ?? null,
                'att_notes' => $attInfo['notes'] ?? null,
            ];
        }

        foreach ($empRows as &$rRow) {
            foreach ($days as $dObj) {
                $dayStr = $dObj['date'];
                if (! isset($rRow['cells'][$dayStr])) {
                    $attInfo = $attMap[$rRow['employee_id'].'|'.$dayStr] ?? null;
                    $rRow['cells'][$dayStr] = [
                        'code' => 'OFF',
                        'shift' => null,
                        'category' => 'OFF',
                        'notes' => null,
                        'has_dr' => false,
                        'mismatch' => false,
                        'att_code' => $attInfo['code'] ?? null,
                        'att_group' => $attInfo['group'] ?? null,
                        'att_notes' => $attInfo['notes'] ?? null,
                    ];
                }
            }
        }
        unset($rRow);

        $kpis['employees'] = count($uniqueEmployees);
        $kpis['days_count'] = count($days);
        $kpis['avg_working_per_day'] = count($days) > 0 ? round($kpis['working'] / count($days), 1) : 0.0;
        $kpis['att_total'] = count($attRecords);

        $filteredRows = array_values(array_filter($empRows, function (array $row) use ($categoryFilter, $search, $supervisor): bool {
            if ($supervisor !== null && $supervisor !== '') {
                if (strtoupper(trim((string) ($row['supervisor'] ?? ''))) !== strtoupper(trim($supervisor))) {
                    return false;
                }
            }

            if ($categoryFilter !== null && $categoryFilter !== '') {
                $catU = strtoupper($categoryFilter);
                if ($catU === 'MISMATCH') {
                    if ($row['dr']['mismatch_days'] === 0) {
                        return false;
                    }
                } elseif (($row['counts'][$catU] ?? 0) === 0) {
                    return false;
                }
            }

            if ($search !== '') {
                $needle = strtoupper(trim($search));
                if (
                    ! str_contains($row['employee_id'], $needle)
                    && ! str_contains(strtoupper((string) $row['employee_name']), $needle)
                    && ! str_contains(strtoupper((string) $row['position']), $needle)
                    && ! str_contains(strtoupper((string) ($row['division'] ?? '')), $needle)
                    && ! str_contains(strtoupper((string) $row['team']), $needle)
                    && ! str_contains(strtoupper((string) ($row['supervisor'] ?? '')), $needle)
                    && ! str_contains(strtoupper((string) $row['station']), $needle)
                ) {
                    return false;
                }
            }

            return true;
        }));

        $spvBreakdown = [];
        $staBreakdown = [];
        foreach ($empRows as $rRow) {
            $spv = $rRow['supervisor'] ?? 'TANPA ATASAN';
            if (! isset($spvBreakdown[$spv])) {
                $spvBreakdown[$spv] = [
                    'supervisor' => $spv,
                    'employees_count' => 0,
                    'working' => 0,
                    'training' => 0,
                    'spd' => 0,
                    'assessment' => 0,
                    'off' => 0,
                    'cuti' => 0,
                    'sakit' => 0,
                    'tidak_hadir' => 0,
                ];
            }
            $spvBreakdown[$spv]['employees_count']++;
            $spvBreakdown[$spv]['working'] += $rRow['counts']['WORKING'];
            $spvBreakdown[$spv]['training'] += $rRow['counts']['TRAINING'];
            $spvBreakdown[$spv]['spd'] += $rRow['counts']['SPD'];
            $spvBreakdown[$spv]['assessment'] += $rRow['counts']['ASSESSMENT'];
            $spvBreakdown[$spv]['off'] += $rRow['counts']['OFF'];
            $spvBreakdown[$spv]['cuti'] += $rRow['counts']['CUTI'];
            $spvBreakdown[$spv]['sakit'] += $rRow['counts']['SAKIT'];
            $spvBreakdown[$spv]['tidak_hadir'] += (
                $rRow['counts']['TRAINING'] +
                $rRow['counts']['SPD'] +
                $rRow['counts']['ASSESSMENT'] +
                $rRow['counts']['OFF'] +
                $rRow['counts']['CUTI'] +
                $rRow['counts']['SAKIT']
            );

            $sta = $rRow['station'] ?: 'OTHER';
            if (! isset($staBreakdown[$sta])) {
                $staBreakdown[$sta] = [
                    'station' => $sta,
                    'employees_count' => 0,
                    'working' => 0,
                    'training' => 0,
                    'spd' => 0,
                    'assessment' => 0,
                    'off' => 0,
                    'cuti' => 0,
                    'sakit' => 0,
                    'tidak_hadir' => 0,
                ];
            }
            $staBreakdown[$sta]['employees_count']++;
            $staBreakdown[$sta]['working'] += $rRow['counts']['WORKING'];
            $staBreakdown[$sta]['training'] += $rRow['counts']['TRAINING'];
            $staBreakdown[$sta]['spd'] += $rRow['counts']['SPD'];
            $staBreakdown[$sta]['assessment'] += $rRow['counts']['ASSESSMENT'];
            $staBreakdown[$sta]['off'] += $rRow['counts']['OFF'];
            $staBreakdown[$sta]['cuti'] += $rRow['counts']['CUTI'];
            $staBreakdown[$sta]['sakit'] += $rRow['counts']['SAKIT'];
            $staBreakdown[$sta]['tidak_hadir'] += (
                $rRow['counts']['TRAINING'] +
                $rRow['counts']['SPD'] +
                $rRow['counts']['ASSESSMENT'] +
                $rRow['counts']['OFF'] +
                $rRow['counts']['CUTI'] +
                $rRow['counts']['SAKIT']
            );
        }
        uasort($spvBreakdown, fn ($a, $b) => $b['employees_count'] <=> $a['employees_count']);
        uasort($staBreakdown, fn ($a, $b) => $b['employees_count'] <=> $a['employees_count']);

        return [
            'month' => $start->format('Y-m'),
            'month_label_id' => $monthLabelId,
            'from' => $from,
            'to' => $to,
            'days' => $days,
            'daily_totals' => $dailyTotals,
            'att_daily_counts' => $attDailyCounts,
            'kpis' => $kpis,
            'rows' => $filteredRows,
            'supervisor_breakdown' => array_values($spvBreakdown),
            'station_breakdown' => array_values($staBreakdown),
            'aiec_cgk_aoc_summary' => $this->buildAiecCgkAocSummary($aocBuckets),
            'unmatched_dr' => $linkage['unmatched'],
        ];
    }

    private function matchesAocFilter(?string $rowAoc, string $station, string $division, string $aocFilterNorm): bool
    {
        if ($aocFilterNorm === '') {
            return true;
        }

        $normalized = Employee::normalizeAiecCgkAoc($rowAoc, $station, $division);
        if ($aocFilterNorm === 'UNASSIGNED') {
            return Employee::isAiecCgk($station, $division) && $normalized === null;
        }

        return $normalized === $aocFilterNorm;
    }

    /** @param array<string, array<string, mixed>> $buckets */
    private function accumulateAocBucket(
        array &$buckets,
        ?string $aocCode,
        string $empKey,
        string $category,
        ?string $shift,
        bool $hasDr,
        bool $isMismatch
    ): void {
        $bucketKey = $aocCode ?: 'UNASSIGNED';
        if (! isset($buckets[$bucketKey])) {
            $buckets[$bucketKey] = [
                'aoc' => $bucketKey,
                'label' => $bucketKey === 'UNASSIGNED' ? 'Belum Diisi' : $bucketKey,
                'employees_map' => [],
                'working' => 0,
                'pagi' => 0,
                'siang' => 0,
                'malam' => 0,
                'training' => 0,
                'spd' => 0,
                'assessment' => 0,
                'off' => 0,
                'cuti' => 0,
                'sakit' => 0,
                'dr_active' => 0,
                'mismatch' => 0,
            ];
        }

        $buckets[$bucketKey]['employees_map'][$empKey] = true;
        $this->accumulateCategoryCounter($buckets[$bucketKey], $category, $shift);
        if ($hasDr) {
            $buckets[$bucketKey]['dr_active']++;
        }
        if ($isMismatch) {
            $buckets[$bucketKey]['mismatch']++;
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $buckets
     * @return array{has_data: bool, rows: array<int, array<string, mixed>>, total_mp: int, total_working: int}
     */
    private function buildAiecCgkAocSummary(array $buckets): array
    {
        $rows = [];
        $totalMp = 0;
        $totalWorking = 0;
        $hasData = false;
        $order = array_merge(Employee::AIEC_CGK_AOCS, ['UNASSIGNED']);

        foreach ($order as $key) {
            $b = $buckets[$key] ?? null;
            if ($b === null) {
                if ($key === 'UNASSIGNED') {
                    continue;
                }
                $rows[] = [
                    'aoc' => $key,
                    'label' => $key,
                    'headcount' => 0,
                    'working' => 0,
                    'pagi' => 0,
                    'siang' => 0,
                    'malam' => 0,
                    'training' => 0,
                    'spd' => 0,
                    'assessment' => 0,
                    'off' => 0,
                    'cuti' => 0,
                    'sakit' => 0,
                    'dr_active' => 0,
                    'mismatch' => 0,
                ];

                continue;
            }

            $hc = count($b['employees_map']);
            if ($key === 'UNASSIGNED' && $hc === 0) {
                continue;
            }
            $hasData = $hasData || $hc > 0;
            $totalMp += $hc;
            $totalWorking += (int) $b['working'];

            $rows[] = [
                'aoc' => $key,
                'label' => (string) $b['label'],
                'headcount' => $hc,
                'working' => (int) $b['working'],
                'pagi' => (int) $b['pagi'],
                'siang' => (int) $b['siang'],
                'malam' => (int) $b['malam'],
                'training' => (int) $b['training'],
                'spd' => (int) $b['spd'],
                'assessment' => (int) $b['assessment'],
                'off' => (int) $b['off'],
                'cuti' => (int) $b['cuti'],
                'sakit' => (int) $b['sakit'],
                'dr_active' => (int) $b['dr_active'],
                'mismatch' => (int) $b['mismatch'],
            ];
        }

        return [
            'has_data' => $hasData,
            'rows' => $rows,
            'total_mp' => $totalMp,
            'total_working' => $totalWorking,
        ];
    }

    /**
     * Builds the Daily Report (CBM / Painting / AIEC) linkage dataset for a date range.
     *
     * @return array{
     *   by_employee: array<string, array{
     *     employee_id: string,
     *     employee_name: ?string,
     *     station: ?string,
     *     team: ?string,
     *     cbm_jobs: int,
     *     painting_jobs: int,
     *     aiec_jobs: int,
     *     total_hours: float,
     *     by_date: array<string, array{cbm: int, painting: int, aiec: int, man_hour: float, docs: array<int, array<string, mixed>>}>
     *   }>,
     *   unmatched: array<int, array{ref: string, date: string, station: ?string, module: string, doc_no: ?string}>,
     *   stats: array{cbm_rows: int, painting_rows: int, aiec_rows: int, matched_people: int, unmatched_refs: int}
     * }
     */
    public function collectDailyReportLinkage(
        string $from,
        string $to,
        ?Collection $rosterEntries = null,
        string|array|null $station = null,
        bool $includeDocs = false
    ): array {
        $fromNorm = Carbon::parse($from)->toDateString();
        $toNorm = Carbon::parse($to)->toDateString();
        $staNorm = $this->stationCacheKey($station);

        $rosterSig = $rosterEntries === null
            ? 'all'
            : $rosterEntries->count().':'.($rosterEntries->first()?->employee_id ?? '').':'.($rosterEntries->last()?->employee_id ?? '');
        $cacheKey = $fromNorm.'|'.$toNorm.'|'.$staNorm.'|'.($includeDocs ? '1' : '0').'|'.$rosterSig;

        if (isset($this->linkageCache[$cacheKey])) {
            return $this->linkageCache[$cacheKey];
        }

        $rosterEntries ??= DB::table('roster_entries')
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $fromNorm, $toNorm))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->get(['employee_id', 'employee_name', 'station', 'team', 'work_date']);

        $index = $this->buildPersonLookupIndex($rosterEntries);

        $byEmployee = [];
        $unmatchedSamples = [];
        $unmatchedSeen = [];
        $seenPersonDoc = [];
        $stats = ['cbm_rows' => 0, 'painting_rows' => 0, 'aiec_rows' => 0, 'matched_people' => 0, 'unmatched_refs' => 0];
        $splitCache = [];
        $tokMatchCache = [];

        $resolveTokCached = function (string $tok, string $preferredStation) use (&$tokMatchCache, $index): ?array {
            $cacheKey = $preferredStation.'|'.$tok;
            if (array_key_exists($cacheKey, $tokMatchCache)) {
                return $tokMatchCache[$cacheKey];
            }

            return $tokMatchCache[$cacheKey] = $this->resolveFromIndex(
                $index,
                $this->expandTokenCandidates($tok),
                $preferredStation !== '' ? $preferredStation : null
            );
        };

        $recordMatch = function (
            string $empId,
            ?string $empName,
            ?string $empStation,
            ?string $empTeam,
            string $date,
            string $module,
            string $docKey,
            string $docLabel,
            ?string $docStation,
            ?string $acReg,
            float $manHour
        ) use (&$byEmployee, &$seenPersonDoc, &$stats, $includeDocs): void {
            $dedupeKey = $empId.'|'.$date.'|'.$module.'|'.$docKey;
            if (isset($seenPersonDoc[$dedupeKey])) {
                return;
            }
            $seenPersonDoc[$dedupeKey] = true;

            if (! isset($byEmployee[$empId])) {
                $byEmployee[$empId] = [
                    'employee_id' => $empId,
                    'employee_name' => $empName,
                    'station' => $empStation,
                    'team' => $empTeam,
                    'cbm_jobs' => 0,
                    'painting_jobs' => 0,
                    'aiec_jobs' => 0,
                    'total_hours' => 0.0,
                    'by_date' => [],
                ];
            }
            if (! isset($byEmployee[$empId]['by_date'][$date])) {
                $byEmployee[$empId]['by_date'][$date] = [
                    'cbm' => 0,
                    'painting' => 0,
                    'aiec' => 0,
                    'man_hour' => 0.0,
                    'docs' => [],
                ];
            }

            $byEmployee[$empId][$module.'_jobs']++;
            $byEmployee[$empId]['total_hours'] += $manHour;
            $byEmployee[$empId]['by_date'][$date][$module]++;
            $byEmployee[$empId]['by_date'][$date]['man_hour'] += $manHour;
            if ($includeDocs) {
                $byEmployee[$empId]['by_date'][$date]['docs'][] = [
                    'module' => strtoupper($module),
                    'doc_no' => $docLabel,
                    'station' => $docStation,
                    'ac_reg' => $acReg,
                    'man_hour' => round($manHour, 2),
                ];
            }
            $stats[$module.'_rows']++;
        };

        $recordUnmatched = function (string $ref, string $date, ?string $docStation, string $module, ?string $docNo) use (&$unmatchedSeen, &$unmatchedSamples, &$stats): void {
            $uKey = strtoupper($ref).'|'.$date.'|'.$module.'|'.($docNo ?? '');
            if (isset($unmatchedSeen[$uKey])) {
                return;
            }
            $unmatchedSeen[$uKey] = true;
            $stats['unmatched_refs']++;

            if (count($unmatchedSamples) < 200) {
                $unmatchedSamples[] = [
                    'ref' => $ref,
                    'date' => $date,
                    'station' => $docStation,
                    'module' => $module,
                    'doc_no' => $docNo,
                ];
            }
        };

        // 1. job_crew (authoritative parsed crew pivot for wo_log, dmi_log, cml_log, nsrdi_log, aircraft_cleaning)
        $crewBase = DB::table('job_crew as jc')
            ->where(fn ($q) => $this->applyDateRange($q, 'jc.work_date', $fromNorm, $toNorm))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station, 'UPPER(jc.station)'));

        $nsrdiCategories = [];
        $nsrdiIds = (clone $crewBase)->where('jc.jobable_type', 'nsrdi_log')->distinct()->pluck('jc.jobable_id')->all();
        if ($nsrdiIds !== []) {
            foreach (array_chunk($nsrdiIds, 500) as $chunk) {
                $cats = DB::table('nsrdi_logs')->whereIn('id', $chunk)->get(['id', 'category', 'nsrdi_number', 'aircraft_registration']);
                foreach ($cats as $c) {
                    $nsrdiCategories[$c->id] = $c;
                }
            }
        }
        unset($nsrdiIds);

        $cleaningTypes = [];
        $cleaningIds = (clone $crewBase)->where('jc.jobable_type', 'aircraft_cleaning')->distinct()->pluck('jc.jobable_id')->all();
        if ($cleaningIds !== []) {
            foreach (array_chunk($cleaningIds, 500) as $chunk) {
                $cls = DB::table('aircraft_cleanings')->whereIn('id', $chunk)->get(['id', 'type', 'ref_no', 'aircraft_registration']);
                foreach ($cls as $cl) {
                    $cleaningTypes[$cl->id] = $cl;
                }
            }
        }
        unset($cleaningIds);

        $crewQuery = (clone $crewBase)
            ->leftJoin('employees as e', 'jc.employee_id', '=', 'e.id')
            ->orderBy('jc.id')
            ->select(['jc.jobable_type', 'jc.jobable_id', 'jc.employee_ref', 'jc.man_hour', 'jc.work_date', 'jc.station', 'e.nik as emp_nik', 'e.name as emp_name']);

        foreach ($crewQuery->cursor() as $cr) {
            $ds = substr((string) $cr->work_date, 0, 10);
            $jobType = strtolower((string) $cr->jobable_type);
            $module = 'cbm';
            $docLabel = strtoupper(str_replace('_log', '', $jobType)).' #'.$cr->jobable_id;
            $acReg = null;

            if ($jobType === 'aircraft_cleaning' || str_contains($jobType, 'aircraftcleaning')) {
                $meta = $cleaningTypes[$cr->jobable_id] ?? null;
                $isDbi = $meta && strtoupper((string) $meta->type) === 'DBI';
                $module = $isDbi ? 'cbm' : 'aiec';
                $docLabel = ($meta?->type ?: 'Cleaning').($meta?->ref_no && $meta->ref_no !== 'N/A' ? ' '.$meta->ref_no : '');
                $acReg = $meta?->aircraft_registration;
            } elseif ($jobType === 'nsrdi_log' || str_contains($jobType, 'nsrdilog')) {
                $meta = $nsrdiCategories[$cr->jobable_id] ?? null;
                if ($meta && strtoupper((string) $meta->category) === 'PAINTING') {
                    $module = 'painting';
                }
                if ($meta?->nsrdi_number) {
                    $docLabel = $meta->nsrdi_number;
                }
                $acReg = $meta?->aircraft_registration;
            }

            $docKey = $jobType.'#'.$cr->jobable_id;
            $candidates = array_filter([
                $cr->emp_nik ? strtoupper(trim((string) $cr->emp_nik)) : null,
                trim((string) $cr->employee_ref),
                $cr->emp_name ? trim((string) $cr->emp_name) : null,
            ]);

            $matched = $this->resolveFromIndex($index, $candidates, $cr->station ? strtoupper(trim((string) $cr->station)) : null);
            if ($matched !== null) {
                $recordMatch(
                    $matched['employee_id'],
                    $matched['employee_name'],
                    $matched['station'],
                    $matched['team'],
                    $ds,
                    $module,
                    $docKey,
                    $docLabel,
                    $cr->station,
                    $acReg,
                    (float) ($cr->man_hour ?? 0)
                );
            } else {
                $recordUnmatched(
                    trim((string) ($cr->employee_ref ?: $cr->emp_nik)),
                    $ds,
                    $cr->station,
                    strtoupper($module),
                    $docLabel
                );
            }
        }
        unset($nsrdiCategories, $cleaningTypes);

        // 2. leader_report_rows (stream descending by id so first seen per doc_type|doc_no|work_date is latest without buffering rows in RAM)
        $leaderStaList = $this->normalizeStationFilter($station);
        $leaderQuery = DB::table('leader_report_rows')
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $fromNorm, $toNorm))
            ->whereNotNull('crew')
            ->where('crew', '!=', '')
            ->when($leaderStaList !== null, function ($q) use ($leaderStaList): void {
                if ($leaderStaList === []) {
                    $q->whereRaw('1 = 0');

                    return;
                }
                $q->where(function ($sub) use ($leaderStaList): void {
                    if (count($leaderStaList) === 1) {
                        $sub->whereRaw('UPPER(station) = ?', [$leaderStaList[0]])
                            ->orWhereRaw('UPPER(plan_station) = ?', [$leaderStaList[0]]);
                    } else {
                        $placeholders = implode(', ', array_fill(0, count($leaderStaList), '?'));
                        $sub->whereRaw("UPPER(station) IN ({$placeholders})", $leaderStaList)
                            ->orWhereRaw("UPPER(plan_station) IN ({$placeholders})", $leaderStaList);
                    }
                });
            })
            ->select(['id', 'sheet', 'doc_type', 'doc_no', 'aircraft_registration', 'station', 'plan_station', 'description', 'work_date', 'man_hour', 'target_table', 'target_id', 'category', 'crew'])
            ->orderByDesc('id');

        $seenLeaderDocs = [];
        foreach ($leaderQuery->cursor() as $lr) {
            $ds = substr((string) $lr->work_date, 0, 10);
            $dtNorm = strtoupper(trim((string) ($lr->doc_type ?: 'UNK')));
            $dnNorm = strtoupper(trim((string) ($lr->doc_no ?: 'ROW_'.$lr->id)));
            $leaderDedupeKey = $dtNorm.'|'.$dnNorm.'|'.$ds;
            if (isset($seenLeaderDocs[$leaderDedupeKey])) {
                continue;
            }
            $seenLeaderDocs[$leaderDedupeKey] = true;

            $lrSta = strtoupper(trim((string) ($lr->station ?: $lr->plan_station ?: '')));
            $sheetUp = strtoupper(trim((string) ($lr->sheet ?? '')));
            $catUp = strtoupper(trim((string) ($lr->category ?? '')));
            $docTypeUp = strtoupper(trim((string) ($lr->doc_type ?? '')));
            $targetTable = strtolower(trim((string) ($lr->target_table ?? '')));

            $module = 'cbm';
            if ($targetTable === 'aircraft_cleanings' || str_contains($sheetUp, 'AIEC') || str_contains($sheetUp, 'CLEANING')) {
                $module = 'aiec';
            } elseif (
                $catUp === 'PAINTING'
                || str_contains($catUp, 'PAINT')
                || str_contains($sheetUp, 'PAINT')
                || str_contains($sheetUp, 'PPO')
                || in_array($docTypeUp, ['PAINTING', 'PPO'], true)
                || ($docTypeUp === 'NSRDI' && NsrdiLog::determineCategory($lr->category, $lr->description, $lr->sheet) === 'PAINTING')
            ) {
                $module = 'painting';
            }

            if ($lr->target_table && $lr->target_id) {
                $singularTable = rtrim($targetTable, 's');
                $docKey = $singularTable.'#'.$lr->target_id;
            } else {
                $docKey = 'lr_'.($docTypeUp ?: 'UNK').'#'.($lr->doc_no ?: $lr->id);
            }
            $docLabel = trim(($docTypeUp !== '' ? $docTypeUp.' ' : '').($lr->doc_no ?: '#'.$lr->id));

            $rawCrew = (string) $lr->crew;
            $tokens = $splitCache[$rawCrew] ??= $this->splitCrewTokens($rawCrew);
            $perPersonMh = $tokens !== [] ? round(((float) ($lr->man_hour ?? 0)) / count($tokens), 2) : 0.0;
            foreach ($tokens as $tok) {
                $matched = $resolveTokCached($tok, $lrSta);
                if ($matched !== null) {
                    $recordMatch(
                        $matched['employee_id'],
                        $matched['employee_name'],
                        $matched['station'],
                        $matched['team'],
                        $ds,
                        $module,
                        $docKey,
                        $docLabel,
                        $lrSta ?: null,
                        $lr->aircraft_registration,
                        $perPersonMh
                    );
                } else {
                    $recordUnmatched(
                        $tok,
                        $ds,
                        $lrSta ?: null,
                        strtoupper($module),
                        $docLabel
                    );
                }
            }
        }
        unset($seenLeaderDocs);

        // 3. Direct AircraftCleaning AIEC records (mp_ids) in case rows haven't been synced into job_crew yet
        $acQuery = AircraftCleaning::query()
            ->aiec()
            ->whereNotNull('type')
            ->where(fn ($q) => $this->applyDateRange($q, 'date', $fromNorm, $toNorm))
            ->whereNotNull('mp_ids')
            ->where('mp_ids', '!=', '')
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->select(['id', 'date', 'station', 'type', 'ref_no', 'aircraft_registration', 'mp_ids', 'man_hour']);

        foreach ($acQuery->cursor() as $ac) {
            $ds = substr((string) $ac->date, 0, 10);
            $acSta = strtoupper(trim((string) ($ac->station ?? '')));
            $docKey = 'aircraft_cleaning#'.$ac->id;
            $docLabel = trim($ac->type.($ac->ref_no && $ac->ref_no !== 'N/A' ? ' '.$ac->ref_no : ''));
            $rawMp = (string) $ac->mp_ids;
            $tokens = $splitCache[$rawMp] ??= $this->splitCrewTokens($rawMp);
            $perPersonMh = $tokens !== [] ? round(((float) ($ac->man_hour ?? 0)) / count($tokens), 2) : 0.0;

            foreach ($tokens as $tok) {
                $matched = $resolveTokCached($tok, $acSta);
                if ($matched !== null) {
                    $recordMatch(
                        $matched['employee_id'],
                        $matched['employee_name'],
                        $matched['station'],
                        $matched['team'],
                        $ds,
                        'aiec',
                        $docKey,
                        $docLabel,
                        $acSta ?: null,
                        $ac->aircraft_registration,
                        $perPersonMh
                    );
                } else {
                    $recordUnmatched(
                        $tok,
                        $ds,
                        $acSta ?: null,
                        'AIEC',
                        $docLabel
                    );
                }
            }
        }

        unset($seenPersonDoc, $unmatchedSeen, $index);

        $stats['matched_people'] = count($byEmployee);

        $result = [
            'by_employee' => $byEmployee,
            'unmatched' => $unmatchedSamples,
            'stats' => $stats,
        ];

        return $this->linkageCache[$cacheKey] = $result;
    }

    /**
     * Drilldown details of all linked Daily Report documents for one employee over [from..to].
     *
     * @return array<int, array<string, mixed>>
     */
    /** @param string|array<int, string>|null $station */
    public function employeeDailyReportDetails(string $employeeId, string $from, string $to, string|array|null $station = null): array
    {
        $empId = strtoupper(trim($employeeId));
        $entries = RosterEntry::query()
            ->where('employee_id', $empId)
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->get()
            ->keyBy(fn (RosterEntry $e): string => $e->work_date->toDateString());

        $linkage = $this->collectDailyReportLinkage($from, $to, $entries->values(), $station, includeDocs: true);
        $empDr = $linkage['by_employee'][$empId]['by_date'] ?? [];
        $labels = $this->shiftLabels();

        $out = [];
        foreach ($empDr as $date => $dayData) {
            $roster = $entries[$date] ?? null;
            $cat = $roster ? $roster->scheduleCategory($labels[strtoupper((string) $roster->shift_code)] ?? null) : null;
            $isMismatch = $roster !== null && $roster->shift === null;

            foreach ($dayData['docs'] as $doc) {
                $out[] = [
                    'date' => $date,
                    'roster_code' => $roster?->shift_code ?? '-',
                    'roster_category' => $cat ?? 'NO_ROSTER',
                    'mismatch' => $isMismatch,
                    'module' => $doc['module'],
                    'doc_no' => $doc['doc_no'],
                    'station' => $doc['station'],
                    'ac_reg' => $doc['ac_reg'],
                    'man_hour' => $doc['man_hour'],
                ];
            }
        }

        usort($out, fn (array $a, array $b): int => strcmp($b['date'], $a['date']));

        return $out;
    }

    /**
     * Builds an indexed lookup of employees from roster_entries enriched with Employee master data.
     *
     * @return array{by_nik: array<string, array<int, array<string, mixed>>>, by_name: array<string, array<int, array<string, mixed>>>}
     */
    private function buildPersonLookupIndex(Collection $rosterEntries): array
    {
        $byNik = [];
        $byName = [];
        $rosterProfiles = [];

        foreach ($rosterEntries as $re) {
            $nik = strtoupper(trim((string) $re->employee_id));
            if ($nik === '') {
                continue;
            }
            $name = $this->normalizeName($re->employee_name);
            $sta = strtoupper(trim((string) $re->station));
            $team = strtoupper(trim((string) ($re->team ?? '')));

            if (! isset($rosterProfiles[$nik])) {
                $rosterProfiles[$nik] = [
                    'employee_id' => $nik,
                    'employee_name' => $re->employee_name ?: $nik,
                    'station' => $sta ?: null,
                    'team' => $team ?: null,
                ];
            }
            if ($name !== '') {
                $byName[$name][$nik] = $rosterProfiles[$nik];
            }
        }

        if ($rosterProfiles !== []) {
            foreach (array_chunk(array_keys($rosterProfiles), 500) as $nikChunk) {
                $empModels = Employee::query()
                    ->whereIn('nik', $nikChunk)
                    ->get(['nik', 'name', 'station']);
                foreach ($empModels as $emp) {
                    $nik = strtoupper(trim((string) $emp->nik));
                    $normName = $this->normalizeName($emp->name);
                    if (isset($rosterProfiles[$nik]) && $normName !== '') {
                        $byName[$normName][$nik] = $rosterProfiles[$nik];
                    }
                }
            }
        }

        foreach ($rosterProfiles as $nik => $profile) {
            $nikStr = (string) $nik;
            $byNik[$nikStr][] = $profile;
            if (ctype_digit($nikStr)) {
                $unpadded = ltrim($nikStr, '0');
                if ($unpadded !== '' && strlen($unpadded) >= 5 && $unpadded !== $nikStr) {
                    $byNik[$unpadded][] = $profile;
                }
            }
        }

        foreach ($byName as $k => $map) {
            $byName[$k] = array_values($map);
        }

        return [
            'by_nik' => $byNik,
            'by_name' => $byName,
        ];
    }

    /**
     * @param  array{by_nik: array<string, array<int, array<string, mixed>>>, by_name: array<string, array<int, array<string, mixed>>>}  $index
     * @param  array<int, string>  $candidates
     * @return array<string, mixed>|null
     */
    private function resolveFromIndex(array $index, array $candidates, ?string $preferredStation): ?array
    {
        foreach ($candidates as $cand) {
            $nikKey = strtoupper(trim($cand));
            if ($nikKey !== '' && isset($index['by_nik'][$nikKey])) {
                return $this->pickStationPreferred($index['by_nik'][$nikKey], $preferredStation);
            }
        }

        foreach ($candidates as $cand) {
            $nameKey = $this->normalizeName($cand);
            if ($nameKey !== '' && isset($index['by_name'][$nameKey])) {
                return $this->pickStationPreferred($index['by_name'][$nameKey], $preferredStation);
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $matches
     * @return array<string, mixed>|null
     */
    private function pickStationPreferred(array $matches, ?string $preferredStation): ?array
    {
        if (count($matches) === 1) {
            return $matches[0];
        }

        if ($preferredStation !== null && $preferredStation !== '') {
            $pref = strtoupper(trim($preferredStation));
            foreach ($matches as $m) {
                if (($m['station'] ?? '') === $pref) {
                    return $m;
                }
            }
        }

        return $matches[0] ?? null;
    }

    /** @return array<int, string> */
    private function splitCrewTokens(string $raw): array
    {
        $parts = preg_split('/[,;\n\/|]+/', $raw) ?: [];

        return array_values(array_filter(array_map(function (string $s): string {
            return trim($s);
        }, $parts), fn (string $s): bool => $s !== '' && ! in_array(strtoupper($s), ['N/A', 'NA', '-', 'NONE'], true)));
    }

    /** @return array<int, string> */
    private function expandTokenCandidates(string $token): array
    {
        if (isset($this->expandedTokenCache[$token])) {
            return $this->expandedTokenCache[$token];
        }

        $candidates = [$token];
        if (preg_match('/\b(\d{5,})\b/', $token, $m)) {
            $candidates[] = $m[1];
            $stripped = trim((string) preg_replace('/\b\d{5,}\b|[()\-:]+/', ' ', $token));
            if ($stripped !== '') {
                $candidates[] = $stripped;
            }
        }

        return $this->expandedTokenCache[$token] = array_values(array_unique(array_filter($candidates)));
    }

    private function normalizeName(?string $name): string
    {
        $clean = strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) $name)));
        $clean = trim((string) preg_replace('/[^A-Z0-9 ]/', '', $clean));

        return trim((string) preg_replace('/\s+/', ' ', $clean));
    }

    /** @return array<string, string> */
    public function shiftLabels(): array
    {
        if ($this->codeLabelCache !== []) {
            return $this->codeLabelCache;
        }

        foreach (RosterImporter::DEFAULT_STATUS_CODES as $code => $meta) {
            if (! empty($meta['label'])) {
                $this->codeLabelCache[$code] = strtoupper((string) $meta['label']);
            }
        }

        foreach (ShiftCode::all(['code', 'label']) as $sc) {
            if (! empty($sc->label)) {
                $this->codeLabelCache[strtoupper(trim((string) $sc->code))] = strtoupper(trim((string) $sc->label));
            }
        }

        return $this->codeLabelCache;
    }

    /** @return array<int, string> */
    private function resolveTeamsInEntries(Collection $entries): array
    {
        $found = $entries->pluck('team')
            ->map(fn (?string $t): string => strtoupper(trim((string) $t)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $ordered = array_values(array_intersect(['CBM', 'AIEC', 'PAINTING', 'IRREG', 'SUPPORTING'], $found));
        foreach ($found as $f) {
            if (! in_array($f, $ordered, true)) {
                $ordered[] = $f;
            }
        }

        return $ordered !== [] ? $ordered : ['CBM', 'AIEC', 'PAINTING', 'IRREG', 'SUPPORTING'];
    }

    /** @return array<string, int> */
    private function emptyCounters(): array
    {
        return [
            'employees' => 0,
            'working' => 0,
            'pagi' => 0,
            'siang' => 0,
            'malam' => 0,
            'training' => 0,
            'spd' => 0,
            'assessment' => 0,
            'off' => 0,
            'cuti' => 0,
            'sakit' => 0,
            'linked_dr' => 0,
            'mismatch' => 0,
        ];
    }

    /** @param array<string, int> $bucket */
    private function accumulateCategoryCounter(array &$bucket, string $cat, ?string $shift): void
    {
        if ($shift !== null) {
            $bucket['working']++;
            $shKey = $this->shiftBucketKey(strtoupper($shift));
            if (isset($bucket[$shKey])) {
                $bucket[$shKey]++;
            }

            return;
        }

        $key = strtolower($cat);
        if (isset($bucket[$key])) {
            $bucket[$key]++;
        } else {
            $bucket['off']++;
        }
    }

    private function shiftBucketKey(string $shift): string
    {
        return match ($shift) {
            'PAGI' => 'pagi',
            'SIANG' => 'siang',
            'MALAM' => 'malam',
            default => 'pagi',
        };
    }

    /**
     * Reconciles scheduled working staff in Roster against Daily Report activity (CBM, Painting, AIEC),
     * approved Training/SPD/Assessment requests, and Dashboard discrepancy resolutions.
     *
     * @return array{
     *   pending: array<int, array<string, mixed>>,
     *   resolved: array<int, array<string, mixed>>,
     *   summary: array{total_scheduled: int, recorded_dr: int, unresolved: int, recording_error: int, cuti: int, sakit: int, alpha: int}
     * }
     */
    public function unrecordedRosterAlerts(
        string $from,
        string $to,
        string|array|null $station = null,
        ?string $team = null,
        ?array $linkage = null,
        bool $capAtToday = true
    ): array {
        $today = now()->toDateString();
        $scanTo = ($capAtToday && $to > $today && $from <= $today) ? $today : $to;

        if ($capAtToday && $from > $today) {
            return [
                'pending' => [],
                'resolved' => [],
                'summary' => [
                    'total_scheduled' => 0,
                    'recorded_dr' => 0,
                    'unresolved' => 0,
                    'recording_error' => 0,
                    'cuti' => 0,
                    'sakit' => 0,
                    'alpha' => 0,
                ],
            ];
        }

        $alertsKey = Carbon::parse($from)->toDateString().'|'.Carbon::parse($scanTo)->toDateString().'|'.$this->stationCacheKey($station).'|'.strtoupper(trim((string) $team)).'|'.($capAtToday ? '1' : '0');
        if (isset($this->alertsCache[$alertsKey])) {
            return $this->alertsCache[$alertsKey];
        }

        $workingEntries = DB::table('roster_entries')
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $scanTo))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->when($team !== null && $team !== '', fn ($q) => $q->where('team', strtoupper($team)))
            ->orderByDesc('work_date')
            ->orderBy('station')
            ->orderBy('employee_name')
            ->get(['work_date', 'station', 'employee_id', 'employee_name', 'position', 'team', 'shift_code', 'shift']);

        if ($linkage === null) {
            $linkage = $this->collectDailyReportLinkage($from, $scanTo, $workingEntries, $station);
        }

        // Map dates+stations where at least one Daily Report entry exists (to distinguish "missing upload" vs "staff not recorded")
        $stationHasDrMap = $this->collectStationDrPresenceMap($from, $scanTo, $station);

        // Extra safeguard: approved Training/SPD/Assessment requests covering date range
        $nextDayScanTo = Carbon::parse($scanTo)->addDay()->toDateString();
        $fromNorm = Carbon::parse($from)->toDateString();
        $approvedRequests = RosterScheduleRequest::query()
            ->where('status', RosterScheduleRequest::STATUS_APPROVED)
            ->where('start_date', '<', $nextDayScanTo)
            ->where('end_date', '>=', $fromNorm)
            ->get(['employee_nik', 'start_date', 'end_date']);

        $approvedCoverage = [];
        foreach ($approvedRequests as $req) {
            $nik = strtoupper(trim((string) $req->employee_nik));
            foreach (CarbonPeriod::create($req->start_date, $req->end_date) as $dt) {
                $ds = $dt->toDateString();
                if ($ds >= $fromNorm && $ds <= $scanTo) {
                    $approvedCoverage[$ds.'|'.$nik] = true;
                }
            }
        }

        $discrepancies = RosterDiscrepancy::query()
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $scanTo))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->with('resolver:id,name')
            ->get()
            ->keyBy(fn (RosterDiscrepancy $d): string => $d->work_date->toDateString().'|'.strtoupper(trim((string) $d->employee_nik)));

        $attendanceMap = [];
        foreach (DB::table('attendance_records')
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $scanTo))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->get(['work_date', 'employee_nik', 'status_code', 'status_group', 'notes']) as $att) {
            $ds = substr((string) $att->work_date, 0, 10);
            $attendanceMap[$ds.'|'.strtoupper(trim((string) $att->employee_nik))] = $att;
        }

        $pending = [];
        $resolved = [];
        $summary = [
            'total_scheduled' => 0,
            'recorded_dr' => 0,
            'unresolved' => 0,
            'recording_error' => 0,
            'cuti' => 0,
            'sakit' => 0,
            'alpha' => 0,
        ];

        $alertNiks = array_merge(
            $discrepancies->pluck('employee_nik')->all(),
            $workingEntries->pluck('employee_id')->all()
        );
        $profileMap = $this->resolveEmployeeProfileMap($alertNiks);
        $separatedMap = $this->separatedDateMap($alertNiks);

        // Track resolved discrepancies even after their roster shift was converted to C/S/A
        foreach ($discrepancies as $key => $disc) {
            $discNik = strtoupper(trim((string) $disc->employee_nik));
            $discDate = $disc->work_date->toDateString();
            if ($this->isSeparatedOnDate($separatedMap, $discNik, $discDate)) {
                continue;
            }
            $type = $disc->resolution_type;
            if (isset($summary[$type])) {
                $summary[$type]++;
            }
            $resolved[] = [
                'id' => $disc->id,
                'work_date' => $discDate,
                'station' => strtoupper((string) $disc->station),
                'employee_id' => $discNik,
                'employee_name' => $disc->employee_name,
                'division' => $profileMap[$discNik]['division'] ?? '-',
                'position' => $profileMap[$discNik]['position'] ?? '-',
                'team' => $disc->team ?: '-',
                'roster_shift_code' => $disc->roster_shift_code ?: '-',
                'roster_shift' => $disc->roster_shift ?: '-',
                'resolution_type' => $type,
                'resolution_label' => $disc->resolutionLabel(),
                'notes' => $disc->notes,
                'resolved_by' => $disc->resolver?->name ?? 'System',
                'resolved_at' => $disc->resolved_at?->format('d M Y H:i'),
            ];
        }

        foreach ($workingEntries as $entry) {
            if ($entry->shift === null) {
                continue;
            }
            $ds = substr((string) $entry->work_date, 0, 10);
            $nik = strtoupper(trim((string) $entry->employee_id));
            if ($this->isSeparatedOnDate($separatedMap, $nik, $ds)) {
                continue;
            }
            $summary['total_scheduled']++;

            $sta = strtoupper(trim((string) $entry->station));
            $key = $ds.'|'.$nik;

            if (isset($approvedCoverage[$key])) {
                continue;
            }

            $empDrDay = $linkage['by_employee'][$nik]['by_date'][$ds] ?? null;
            $hasDr = $empDrDay !== null && ($empDrDay['cbm'] + $empDrDay['painting'] + $empDrDay['aiec']) > 0;
            if ($hasDr) {
                $summary['recorded_dr']++;

                continue;
            }

            if (isset($discrepancies[$key])) {
                continue;
            }

            $att = $attendanceMap[$key] ?? null;
            $summary['unresolved']++;
            $pending[] = [
                'work_date' => $ds,
                'station' => $sta,
                'employee_id' => $nik,
                'employee_name' => $entry->employee_name ?: $nik,
                'division' => $profileMap[$nik]['division'] ?? '-',
                'position' => $entry->position ?: ($profileMap[$nik]['position'] ?? '-'),
                'team' => $entry->team ?: '-',
                'shift_code' => strtoupper((string) $entry->shift_code),
                'shift' => strtoupper((string) $entry->shift),
                'station_has_dr' => isset($stationHasDrMap[$ds.'|'.$sta]),
                'attendance_hint' => $att ? strtoupper((string) $att->status_group).' ('.$att->status_code.')' : null,
            ];
        }

        return $this->alertsCache[$alertsKey] = [
            'pending' => $pending,
            'resolved' => $resolved,
            'summary' => $summary,
        ];
    }

    /**
     * Aggregates Leave (Cuti) & Sick Leave (Sakit) across Roster, Attendance Records, and Discrepancy Resolutions
     * for display directly on the Dashboard.
     *
     * @return array{
     *   cuti_count: int,
     *   sakit_count: int,
     *   cuti_items: array<int, array<string, mixed>>,
     *   sakit_items: array<int, array<string, mixed>>
     * }
     */
    public function leaveAndSickSummary(
        string $from,
        string $to,
        string|array|null $station = null,
        ?string $team = null
    ): array {
        $labels = $this->shiftLabels();
        $leaveMap = [];

        $rosterRows = DB::table('roster_entries')
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->whereNull('shift')
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->when($team !== null && $team !== '', fn ($q) => $q->whereRaw('UPPER(team) = ?', [strtoupper($team)]))
            ->get(['work_date', 'station', 'employee_id', 'employee_name', 'team', 'shift_code', 'notes']);

        foreach ($rosterRows as $re) {
            $cat = RosterEntry::categoryFor(null, $re->shift_code, $labels[strtoupper((string) $re->shift_code)] ?? null);
            if (! in_array($cat, [RosterEntry::CATEGORY_CUTI, RosterEntry::CATEGORY_SAKIT], true)) {
                continue;
            }
            $ds = substr((string) $re->work_date, 0, 10);
            $nik = strtoupper(trim((string) $re->employee_id));
            $leaveMap[$ds.'|'.$nik] = [
                'work_date' => $ds,
                'employee_id' => $nik,
                'employee_name' => $re->employee_name ?: $nik,
                'station' => strtoupper(trim((string) $re->station)),
                'team' => $re->team ?: '-',
                'type' => $cat,
                'code' => strtoupper((string) $re->shift_code),
                'notes' => $re->notes,
                'source' => 'Roster',
            ];
        }

        $attRows = DB::table('attendance_records')
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->whereIn('status_group', ['cuti', 'sakit'])
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->get(['work_date', 'station', 'employee_nik', 'employee_name', 'status_code', 'status_group', 'notes']);

        foreach ($attRows as $att) {
            $ds = substr((string) $att->work_date, 0, 10);
            $nik = strtoupper(trim((string) $att->employee_nik));
            $type = $att->status_group === 'cuti' ? RosterEntry::CATEGORY_CUTI : RosterEntry::CATEGORY_SAKIT;
            $key = $ds.'|'.$nik;
            $existing = $leaveMap[$key] ?? null;

            $leaveMap[$key] = [
                'work_date' => $ds,
                'employee_id' => $nik,
                'employee_name' => $att->employee_name ?: ($existing['employee_name'] ?? $nik),
                'station' => strtoupper(trim((string) ($att->station ?: ($existing['station'] ?? '-')))),
                'team' => $existing['team'] ?? '-',
                'type' => $type,
                'code' => strtoupper((string) $att->status_code),
                'notes' => $att->notes ?: ($existing['notes'] ?? null),
                'source' => $existing ? 'Roster & Attendance' : 'Attendance',
            ];
        }

        $discrepancies = RosterDiscrepancy::query()
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->whereIn('resolution_type', [RosterDiscrepancy::RESOLUTION_CUTI, RosterDiscrepancy::RESOLUTION_SAKIT])
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->when($team !== null && $team !== '', fn ($q) => $q->whereRaw('UPPER(team) = ?', [strtoupper($team)]))
            ->get();

        foreach ($discrepancies as $disc) {
            $ds = $disc->work_date->toDateString();
            $nik = strtoupper(trim((string) $disc->employee_nik));
            $type = $disc->resolution_type === RosterDiscrepancy::RESOLUTION_CUTI ? RosterEntry::CATEGORY_CUTI : RosterEntry::CATEGORY_SAKIT;
            $key = $ds.'|'.$nik;

            $leaveMap[$key] = [
                'work_date' => $ds,
                'employee_id' => $nik,
                'employee_name' => $disc->employee_name ?: $nik,
                'station' => strtoupper(trim((string) $disc->station)),
                'team' => $disc->team ?: '-',
                'type' => $type,
                'code' => $type === RosterEntry::CATEGORY_CUTI ? 'C' : 'S',
                'notes' => $disc->notes ?: ($leaveMap[$key]['notes'] ?? null),
                'source' => 'Verified Alert',
            ];
        }

        $leaveNiks = array_map(static fn (array $item): string => (string) $item['employee_id'], $leaveMap);
        $leaveProfiles = $this->resolveEmployeeProfileMap($leaveNiks);
        $separatedLeaveMap = $this->separatedDateMap($leaveNiks);

        $cutiItems = [];
        $sakitItems = [];
        foreach ($leaveMap as $item) {
            $itemNik = strtoupper(trim((string) $item['employee_id']));
            if ($this->isSeparatedOnDate($separatedLeaveMap, $itemNik, (string) $item['work_date'])) {
                continue;
            }
            $item['division'] = $leaveProfiles[$itemNik]['division'] ?? '-';
            $item['position'] = $leaveProfiles[$itemNik]['position'] ?? '-';
            if ($item['type'] === RosterEntry::CATEGORY_CUTI) {
                $cutiItems[] = $item;
            } else {
                $sakitItems[] = $item;
            }
        }

        usort($cutiItems, fn (array $a, array $b): int => strcmp($b['work_date'].$a['employee_name'], $a['work_date'].$b['employee_name']));
        usort($sakitItems, fn (array $a, array $b): int => strcmp($b['work_date'].$a['employee_name'], $a['work_date'].$b['employee_name']));

        return [
            'cuti_count' => count($cutiItems),
            'sakit_count' => count($sakitItems),
            'cuti_items' => $cutiItems,
            'sakit_items' => $sakitItems,
        ];
    }

    /**
     * Resolves an unrecorded scheduled Roster notification as a Recording Error (Present),
     * Leave (Cuti), Sick Leave (Sakit), or Unexcused Absence (Alpha), syncing Roster and Attendance.
     */
    public function resolveDiscrepancy(
        string $workDate,
        string $employeeNik,
        string $station,
        string $resolutionType,
        ?string $notes,
        int $userId
    ): RosterDiscrepancy {
        $ds = Carbon::parse($workDate)->toDateString();
        $nik = strtoupper(trim($employeeNik));
        $sta = strtoupper(trim($station));
        $this->clearRequestCache();

        return DB::transaction(function () use ($ds, $nik, $sta, $resolutionType, $notes, $userId): RosterDiscrepancy {
            $entry = RosterEntry::query()
                ->where(fn ($q) => $this->applySingleDate($q, 'work_date', $ds))
                ->where('employee_id', $nik)
                ->orderByRaw('CASE WHEN UPPER(station) = ? THEN 0 ELSE 1 END', [$sta])
                ->first();

            $emp = Employee::query()->where('nik', $nik)->first();
            $existing = RosterDiscrepancy::query()
                ->where(fn ($q) => $this->applySingleDate($q, 'work_date', $ds))
                ->where('employee_nik', $nik)
                ->first();

            $origCode = $existing?->roster_shift_code ?: ($entry?->shift_code);
            $origShift = $existing?->roster_shift ?: ($entry?->shift);

            $disc = RosterDiscrepancy::updateOrCreate(
                ['work_date' => $ds, 'employee_nik' => $nik],
                [
                    'station' => $entry?->station ?: ($sta ?: ($emp?->station ?: 'CGK')),
                    'employee_id' => $emp?->id,
                    'employee_name' => $entry?->employee_name ?: ($emp?->name ?: $nik),
                    'team' => $entry?->team ?: ($emp?->division?->name ? strtoupper($emp->division->name) : null),
                    'roster_shift_code' => $origCode,
                    'roster_shift' => $origShift,
                    'resolution_type' => $resolutionType,
                    'notes' => $notes ? mb_substr(trim($notes), 0, 250) : null,
                    'resolved_by' => $userId,
                    'resolved_at' => now(),
                ]
            );

            $attMapping = match ($resolutionType) {
                RosterDiscrepancy::RESOLUTION_CUTI => ['code' => 'C', 'group' => 'cuti', 'roster_non_working' => true],
                RosterDiscrepancy::RESOLUTION_SAKIT => ['code' => 'S', 'group' => 'sakit', 'roster_non_working' => true],
                RosterDiscrepancy::RESOLUTION_ALPHA => ['code' => 'A', 'group' => 'alpa', 'roster_non_working' => true],
                default => ['code' => 'H', 'group' => 'hadir', 'roster_non_working' => false],
            };

            if ($entry) {
                if ($attMapping['roster_non_working']) {
                    $entry->update([
                        'shift_code' => $attMapping['code'],
                        'shift' => null,
                        'notes' => $disc->notes ? '[Verified] '.$disc->notes : $entry->notes,
                    ]);
                } elseif ($origCode && $origShift) {
                    $entry->update([
                        'shift_code' => $origCode,
                        'shift' => $origShift,
                        'notes' => $disc->notes ? '[DR Missed] '.$disc->notes : $entry->notes,
                    ]);
                }
            }

            AttendanceRecord::updateOrCreate(
                ['employee_nik' => $nik, 'work_date' => $ds],
                [
                    'employee_name' => $disc->employee_name,
                    'station' => $disc->station,
                    'status_code' => $attMapping['code'],
                    'status_group' => $attMapping['group'],
                    'late_minutes' => 0,
                    'source' => 'dashboard',
                    'notes' => $disc->notes,
                ]
            );

            return $disc;
        });
    }

    /**
     * Reopens a resolved discrepancy and restores the employee's prior Roster shift if changed.
     */
    public function reopenDiscrepancy(int $discrepancyId): void
    {
        $this->clearRequestCache();

        DB::transaction(function () use ($discrepancyId): void {
            $disc = RosterDiscrepancy::findOrFail($discrepancyId);
            $ds = $disc->work_date->toDateString();

            $entry = RosterEntry::query()
                ->where(fn ($q) => $this->applySingleDate($q, 'work_date', $ds))
                ->where('employee_id', $disc->employee_nik)
                ->first();

            if ($entry && $disc->roster_shift_code !== null) {
                $entry->update([
                    'shift_code' => $disc->roster_shift_code,
                    'shift' => $disc->roster_shift,
                    'notes' => null,
                ]);
            }

            AttendanceRecord::query()
                ->where('employee_nik', $disc->employee_nik)
                ->where(fn ($q) => $this->applySingleDate($q, 'work_date', $ds))
                ->where('source', 'dashboard')
                ->delete();

            $disc->delete();
        });
    }

    /**
     * Returns map of "YYYY-MM-DD|STATION" => true where Daily Report entries exist.
     *
     * @return array<string, bool>
     */
    /** @param string|array<int, string>|null $station */
    private function collectStationDrPresenceMap(string $from, string $to, string|array|null $station = null): array
    {
        $staKey = $this->stationCacheKey($station);
        $cacheKey = Carbon::parse($from)->toDateString().'|'.Carbon::parse($to)->toDateString().'|'.$staKey;
        if (isset($this->stationDrCache[$cacheKey])) {
            return $this->stationDrCache[$cacheKey];
        }

        $map = [];

        foreach (DB::table('job_crew')
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->whereNotNull('station')
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->selectRaw('DATE(work_date) as dt, UPPER(station) as sta')
            ->distinct()
            ->get() as $row) {
            $map[$row->dt.'|'.$row->sta] = true;
        }

        foreach (DB::table('leader_report_rows')
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->whereNotNull('crew')
            ->where('crew', '!=', '')
            ->tap(fn ($q) => $this->applyStationFilter($q, $station, 'UPPER(COALESCE(station, plan_station))'))
            ->selectRaw('DATE(work_date) as dt, UPPER(COALESCE(station, plan_station)) as sta')
            ->distinct()
            ->get() as $row) {
            if ($row->sta) {
                $map[$row->dt.'|'.$row->sta] = true;
            }
        }

        foreach (DB::table('aircraft_cleanings')
            ->where(fn ($q) => $this->applyDateRange($q, 'date', $from, $to))
            ->whereNotNull('mp_ids')
            ->where('mp_ids', '!=', '')
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->selectRaw('DATE(date) as dt, UPPER(station) as sta')
            ->distinct()
            ->get() as $row) {
            if ($row->sta) {
                $map[$row->dt.'|'.$row->sta] = true;
            }
        }

        return $this->stationDrCache[$cacheKey] = $map;
    }

    /**
     * Updates an existing RosterEntry on a given date (or date range) when Training (TR),
     * Official Travel (SPD), or Assessment (ASM) is recorded directly.
     */
    public function syncDirectDutyToRoster(
        string $employeeNik,
        string $startDate,
        ?string $endDate,
        string $targetCode,
        ?string $note = null
    ): int {
        $nik = strtoupper(trim($employeeNik));
        $code = strtoupper(trim($targetCode));
        if ($nik === '' || ! in_array($code, ['TR', 'SPD', 'ASM'], true)) {
            return 0;
        }

        $from = Carbon::parse($startDate)->toDateString();
        $to = Carbon::parse($endDate ?: $startDate)->toDateString();
        $this->clearRequestCache();

        $entries = RosterEntry::query()
            ->whereRaw('UPPER(employee_id) = ?', [$nik])
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->get();

        $updated = 0;
        foreach ($entries as $entry) {
            $entry->update([
                'shift_code' => $code,
                'shift' => null,
                'notes' => $note ?: $entry->notes,
            ]);
            $updated++;
        }

        return $updated;
    }

    /**
     * Computes Daily / Weekly / Monthly Roster vs Daily Report Attendance summary,
     * TR / SPD / ASM non-working duty counts, and Top 10 Employees with Attendance Issues.
     *
     * @return array{
     *   from: string,
     *   to: string,
     *   scheduled_working_days: int,
     *   present_dr_days: int,
     *   training_days: int,
     *   spd_days: int,
     *   assessment_days: int,
     *   sick_days: int,
     *   leave_days: int,
     *   alpha_days: int,
     *   late_days: int,
     *   unrecorded_days: int,
     *   attendance_rate: float,
     *   top_problematic: array<int, array<string, mixed>>
     * }
     */
    public function attendanceAndRosterPeriodRollup(
        string $from,
        string $to,
        string|array|null $station = null,
        ?string $team = null
    ): array {
        $staKey = $this->stationCacheKey($station);
        $tm = $team !== null && $team !== '' ? strtoupper(trim($team)) : null;
        $rollupKey = Carbon::parse($from)->toDateString().'|'.Carbon::parse($to)->toDateString().'|'.$staKey.'|'.($tm ?? '');
        if (isset($this->rollupCache[$rollupKey])) {
            return $this->rollupCache[$rollupKey];
        }

        $labels = $this->shiftLabels();

        $rosterRows = DB::table('roster_entries')
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->when($tm, fn ($q) => $q->whereRaw('UPPER(team) = ?', [$tm]))
            ->get(['work_date', 'station', 'employee_id', 'employee_name', 'team', 'shift_code', 'shift']);

        $linkage = $this->collectDailyReportLinkage($from, $to, $rosterRows, $station, includeDocs: false);
        $alerts = $this->unrecordedRosterAlerts($from, $to, $station, $tm, linkage: $linkage, capAtToday: false);

        $discrepancyByKey = [];
        foreach (RosterDiscrepancy::query()
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->when($tm, fn ($q) => $q->whereRaw('UPPER(team) = ?', [$tm]))
            ->get() as $disc) {
            $discrepancyByKey[$disc->work_date->toDateString().'|'.strtoupper(trim((string) $disc->employee_nik))] = $disc;
        }

        $unrecordedByKey = [];
        foreach ($alerts['pending'] as $p) {
            $unrecordedByKey[$p['work_date'].'|'.strtoupper(trim((string) $p['employee_id']))] = $p;
        }

        $attByKey = [];
        foreach (DB::table('attendance_records')
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->get(['work_date', 'station', 'employee_nik', 'employee_name', 'status_code', 'status_group', 'late_minutes']) as $att) {
            $ds = substr((string) $att->work_date, 0, 10);
            $nik = strtoupper(trim((string) $att->employee_nik));
            $attByKey[$ds.'|'.$nik] = $att;
        }

        $scheduledWorkingDays = 0;
        $presentDrDays = 0;
        $trainingDays = 0;
        $spdDays = 0;
        $assessmentDays = 0;
        $sickDays = 0;
        $leaveDays = 0;
        $alphaDays = 0;
        $lateDays = 0;
        $unrecordedDays = count($alerts['pending']);

        $empStats = [];
        $ensureEmp = static function (string $nik, string $name, string $stationCode, string $teamCode = '-') use (&$empStats): void {
            if (! isset($empStats[$nik])) {
                $empStats[$nik] = [
                    'nik' => $nik,
                    'name' => $name ?: $nik,
                    'station' => $stationCode ?: '-',
                    'team' => $teamCode ?: '-',
                    'scheduled_days' => 0,
                    'present_days' => 0,
                    'training_days' => 0,
                    'spd_days' => 0,
                    'assessment_days' => 0,
                    'sick_count' => 0,
                    'leave_count' => 0,
                    'alpha_count' => 0,
                    'late_count' => 0,
                    'unrecorded_count' => 0,
                ];
            }
        };

        $allRollupNiks = array_merge(
            $rosterRows->pluck('employee_id')->all(),
            array_map(static fn ($att): string => (string) $att->employee_nik, array_values($attByKey))
        );
        $separatedMap = $this->separatedDateMap($allRollupNiks);

        $seenRosterKeys = [];
        foreach ($rosterRows as $re) {
            $ds = substr((string) $re->work_date, 0, 10);
            $nik = strtoupper(trim((string) $re->employee_id));
            if ($nik === '' || $this->isSeparatedOnDate($separatedMap, $nik, $ds)) {
                continue;
            }
            $key = $ds.'|'.$nik;
            $seenRosterKeys[$key] = true;
            $ensureEmp($nik, (string) $re->employee_name, strtoupper(trim((string) $re->station)), (string) ($re->team ?: '-'));

            $code = strtoupper(trim((string) $re->shift_code));
            $cat = RosterEntry::categoryFor($re->shift, $code, $labels[$code] ?? null);
            $disc = $discrepancyByKey[$key] ?? null;
            $att = $attByKey[$key] ?? null;

            if ($re->shift !== null) {
                $scheduledWorkingDays++;
                $empStats[$nik]['scheduled_days']++;

                $empDrDay = $linkage['by_employee'][$nik]['by_date'][$ds] ?? null;
                $hasDr = $empDrDay !== null && ($empDrDay['cbm'] + $empDrDay['painting'] + $empDrDay['aiec']) > 0;
                $isPresentConfirmed = $disc && $disc->resolution_type === RosterDiscrepancy::RESOLUTION_RECORDING_ERROR;
                $isAttPresent = $att && in_array($att->status_group, ['hadir', 'terlambat'], true);
                $isAttSick = ($att && strtolower((string) $att->status_group) === 'sakit') || ($disc && $disc->resolution_type === RosterDiscrepancy::RESOLUTION_SAKIT);
                $isAttCuti = ($att && strtolower((string) $att->status_group) === 'cuti') || ($disc && $disc->resolution_type === RosterDiscrepancy::RESOLUTION_CUTI);
                $isAttLeave = $isAttCuti || ($att && strtolower((string) $att->status_group) === 'izin');
                $isAttAlpha = ($att && in_array(strtolower((string) $att->status_group), ['alpa', 'alpha'], true)) || ($disc && $disc->resolution_type === RosterDiscrepancy::RESOLUTION_ALPHA);

                if ($hasDr || $isPresentConfirmed || $isAttPresent) {
                    $presentDrDays++;
                    $empStats[$nik]['present_days']++;
                } elseif ($isAttSick) {
                    $sickDays++;
                    $empStats[$nik]['sick_count']++;
                } elseif ($isAttLeave) {
                    $leaveDays++;
                    $empStats[$nik]['leave_count']++;
                    if ($isAttCuti) {
                        $empStats[$nik]['cuti_count'] = ($empStats[$nik]['cuti_count'] ?? 0) + 1;
                    }
                } elseif ($isAttAlpha) {
                    $alphaDays++;
                    $empStats[$nik]['alpha_count']++;
                } elseif (isset($unrecordedByKey[$key])) {
                    $empStats[$nik]['unrecorded_count']++;
                }

                if ($att && ($att->status_group === 'terlambat' || (int) $att->late_minutes > 0)) {
                    $lateDays++;
                    $empStats[$nik]['late_count']++;
                }
            } else {
                if ($cat === RosterEntry::CATEGORY_TRAINING) {
                    $trainingDays++;
                    $empStats[$nik]['training_days']++;
                } elseif ($cat === RosterEntry::CATEGORY_SPD) {
                    $spdDays++;
                    $empStats[$nik]['spd_days']++;
                } elseif ($cat === RosterEntry::CATEGORY_ASSESSMENT) {
                    $assessmentDays++;
                    $empStats[$nik]['assessment_days']++;
                } elseif ($cat === RosterEntry::CATEGORY_SAKIT || ($disc && $disc->resolution_type === RosterDiscrepancy::RESOLUTION_SAKIT)) {
                    $sickDays++;
                    $empStats[$nik]['sick_count']++;
                } elseif ($cat === RosterEntry::CATEGORY_CUTI || ($disc && $disc->resolution_type === RosterDiscrepancy::RESOLUTION_CUTI)) {
                    $leaveDays++;
                    $empStats[$nik]['leave_count']++;
                    $empStats[$nik]['cuti_count'] = ($empStats[$nik]['cuti_count'] ?? 0) + 1;
                } elseif ($code === 'A' || ($disc && $disc->resolution_type === RosterDiscrepancy::RESOLUTION_ALPHA)) {
                    $alphaDays++;
                    $empStats[$nik]['alpha_count']++;
                }
            }
        }

        // Also include standalone AttendanceRecord entries not already counted via non-working roster rows
        foreach ($attByKey as $key => $att) {
            if (isset($seenRosterKeys[$key])) {
                continue;
            }
            $ds = substr((string) $att->work_date, 0, 10);
            $nik = strtoupper(trim((string) $att->employee_nik));
            if ($nik === '' || $this->isSeparatedOnDate($separatedMap, $nik, $ds)) {
                continue;
            }
            $ensureEmp($nik, (string) $att->employee_name, strtoupper(trim((string) $att->station)));

            $grp = strtolower(trim((string) $att->status_group));
            if ($grp === 'sakit') {
                $sickDays++;
                $empStats[$nik]['sick_count']++;
            } elseif (in_array($grp, ['cuti', 'izin'], true)) {
                $leaveDays++;
                $empStats[$nik]['leave_count']++;
                if ($grp === 'cuti') {
                    $empStats[$nik]['cuti_count'] = ($empStats[$nik]['cuti_count'] ?? 0) + 1;
                }
            } elseif (in_array($grp, ['alpa', 'alpha'], true)) {
                $alphaDays++;
                $empStats[$nik]['alpha_count']++;
            } elseif ($grp === 'terlambat' || (int) $att->late_minutes > 0) {
                $lateDays++;
                $empStats[$nik]['late_count']++;
            }
        }

        $profileMap = $this->resolveEmployeeProfileMap(array_keys($empStats));
        $problematicList = [];

        foreach ($empStats as $nik => $st) {
            $totalIssues = $st['alpha_count'] + $st['unrecorded_count'] + $st['sick_count'] + $st['late_count'] + $st['leave_count'];
            if ($totalIssues <= 0) {
                continue;
            }
            $st['division'] = $profileMap[$nik]['division'] ?? '-';
            $st['position'] = $profileMap[$nik]['position'] ?? '-';
            $st['present_dr_days'] = $st['present_days'];
            $st['tr_days'] = $st['training_days'];
            $st['asm_days'] = $st['assessment_days'];
            $st['sick_days'] = $st['sick_count'];
            $st['leave_days'] = $st['leave_count'];
            $st['cuti_days'] = (int) ($st['cuti_count'] ?? 0);
            $st['alpha_days'] = $st['alpha_count'];
            $st['late_days'] = $st['late_count'];
            $st['unrecorded_days'] = $st['unrecorded_count'];
            $st['issue_days'] = $totalIssues;
            $st['total_issues'] = $totalIssues;
            $st['issue_score'] = ($st['alpha_count'] * 4)
                + ($st['unrecorded_count'] * 3)
                + ($st['sick_count'] * 2)
                + ($st['late_count'] * 2)
                + ($st['leave_count'] * 1);
            $problematicList[] = $st;
        }

        usort($problematicList, static function (array $a, array $b): int {
            return [$b['sick_count'], $b['alpha_count'], $b['unrecorded_count'], $b['total_issues'], $b['issue_score'], $a['name']]
                <=> [$a['sick_count'], $a['alpha_count'], $a['unrecorded_count'], $a['total_issues'], $a['issue_score'], $b['name']];
        });

        $topSickList = array_values(array_filter($problematicList, static fn (array $r): bool => $r['sick_days'] > 0));
        usort($topSickList, static fn (array $a, array $b): int => [$b['sick_days'], $a['name']] <=> [$a['sick_days'], $b['name']]);

        $topLeaveList = array_values(array_filter($problematicList, static fn (array $r): bool => $r['cuti_days'] > 0));
        usort($topLeaveList, static fn (array $a, array $b): int => [$b['cuti_days'], $a['name']] <=> [$a['cuti_days'], $b['name']]);

        return $this->rollupCache[$rollupKey] = [
            'from' => $from,
            'to' => $to,
            'scheduled_working_days' => $scheduledWorkingDays,
            'present_dr_days' => $presentDrDays,
            'training_days' => $trainingDays,
            'spd_days' => $spdDays,
            'assessment_days' => $assessmentDays,
            'sick_days' => $sickDays,
            'leave_days' => $leaveDays,
            'alpha_days' => $alphaDays,
            'late_days' => $lateDays,
            'unrecorded_days' => $unrecordedDays,
            'attendance_rate' => $scheduledWorkingDays > 0
                ? round(($presentDrDays / $scheduledWorkingDays) * 100, 1)
                : 0.0,
            'top_problematic' => array_slice($problematicList, 0, 10),
            'top_sick' => array_slice($topSickList, 0, 10),
            'top_leave' => array_slice($topLeaveList, 0, 10),
        ];
    }

    /**
     * Build monthly active-days & absence calendar payload for the Development (Workforce) Dashboard.
     * Excludes regular OFF/LIBUR rest days from absences so only real absences/away statuses appear.
     *
     * @param  string|array<int, string>|null  $station
     * @return array{
     *     month: string,
     *     month_label: string,
     *     from: string,
     *     to: string,
     *     leading_blanks: int,
     *     days: array<int, array<string, mixed>>,
     *     summary: array{active_days: int, days_with_absences: int, total_absences: int, full_attendance_days: int}
     * }
     */
    public function monthlyActiveAbsenceCalendar(
        string $monthYm,
        string|array|null $station = null,
        ?string $team = null
    ): array {
        $cleanMonth = preg_match('/^\d{4}-\d{2}$/', trim($monthYm)) === 1
            ? trim($monthYm)
            : now()->format('Y-m');
        $anchor = Carbon::createFromFormat('Y-m-d', $cleanMonth.'-01')->startOfMonth();
        $from = $anchor->toDateString();
        $to = $anchor->copy()->endOfMonth()->toDateString();
        $todayStr = now()->toDateString();
        $teamUpper = ($team !== null && trim($team) !== '') ? strtoupper(trim($team)) : null;

        $labels = $this->shiftLabels();
        $workingByDate = [];
        $presentByDate = [];
        $absencesByDate = [];
        $teamNikSet = [];
        $allNiks = [];

        $rosterRows = DB::table('roster_entries')
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->when($teamUpper !== null, fn ($q) => $q->whereRaw('UPPER(team) = ?', [$teamUpper]))
            ->get(['work_date', 'station', 'employee_id', 'employee_name', 'team', 'shift', 'shift_code', 'notes']);

        foreach ($rosterRows as $re) {
            $ds = substr((string) $re->work_date, 0, 10);
            $nik = strtoupper(trim((string) $re->employee_id));
            if ($nik === '') {
                continue;
            }
            $allNiks[$nik] = true;
            if ($teamUpper !== null) {
                $teamNikSet[$nik] = true;
            }

            $code = strtoupper(trim((string) ($re->shift_code ?? '')));
            $cat = RosterEntry::categoryFor($re->shift, $re->shift_code, $labels[$code] ?? null);

            if ($cat === RosterEntry::CATEGORY_WORKING) {
                $workingByDate[$ds][$nik] = true;

                continue;
            }

            if (in_array($code, ['A', 'ALPA', 'ALPHA'], true)) {
                $absLabel = 'Alpha';
            } else {
                $absLabel = match ($cat) {
                    RosterEntry::CATEGORY_SAKIT => 'Sakit',
                    RosterEntry::CATEGORY_CUTI => 'Cuti',
                    RosterEntry::CATEGORY_SPD => 'SPD',
                    RosterEntry::CATEGORY_ASSESSMENT => 'Assessment',
                    RosterEntry::CATEGORY_TRAINING => 'Training',
                    default => null,
                };
            }

            if ($absLabel === null) {
                continue;
            }

            $absencesByDate[$ds][$nik] = [
                'nik' => $nik,
                'name' => trim((string) ($re->employee_name ?: $nik)),
                'station' => strtoupper(trim((string) ($re->station ?: '-'))),
                'team' => trim((string) ($re->team ?: '-')),
                'category' => $absLabel,
                'code' => $code !== '' ? $code : strtoupper(substr($absLabel, 0, 1)),
                'notes' => trim((string) ($re->notes ?? '')),
                'source' => 'Roster',
            ];
        }

        $attRows = DB::table('attendance_records')
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->get(['work_date', 'station', 'employee_nik', 'employee_name', 'status_code', 'status_group', 'notes']);

        foreach ($attRows as $att) {
            $ds = substr((string) $att->work_date, 0, 10);
            $nik = strtoupper(trim((string) $att->employee_nik));
            if ($nik === '') {
                continue;
            }
            if ($teamUpper !== null && ! isset($teamNikSet[$nik])) {
                continue;
            }
            $allNiks[$nik] = true;

            $statusCode = strtoupper(trim((string) ($att->status_code ?? '')));
            $statusGroup = strtolower(trim((string) ($att->status_group ?? '')));

            if ($statusCode === 'H' || $statusGroup === 'hadir') {
                $presentByDate[$ds][$nik] = true;
                unset($absencesByDate[$ds][$nik]);

                continue;
            }

            $absLabel = match (true) {
                $statusCode === 'S' || $statusGroup === 'sakit' => 'Sakit',
                $statusCode === 'C' || $statusGroup === 'cuti' => 'Cuti',
                in_array($statusCode, ['A', 'ALPA', 'ALPHA'], true) || in_array($statusGroup, ['alpha', 'alpa'], true) => 'Alpha',
                $statusCode === 'SPD' || $statusGroup === 'spd' => 'SPD',
                $statusCode === 'ASM' || $statusGroup === 'assessment' => 'Assessment',
                $statusCode === 'I' || $statusGroup === 'izin' => 'Izin',
                default => null,
            };

            if ($absLabel === null) {
                continue;
            }

            $existing = $absencesByDate[$ds][$nik] ?? null;
            $note = trim((string) ($att->notes ?? ''));
            if (str_starts_with($note, 'Bulk marked Present by')) {
                $note = '';
            }

            $absencesByDate[$ds][$nik] = [
                'nik' => $nik,
                'name' => trim((string) ($att->employee_name ?: ($existing['name'] ?? $nik))),
                'station' => strtoupper(trim((string) ($att->station ?: ($existing['station'] ?? '-')))),
                'team' => $existing['team'] ?? '-',
                'category' => $absLabel,
                'code' => $statusCode !== '' ? $statusCode : ($existing['code'] ?? ''),
                'notes' => $note !== '' ? $note : ($existing['notes'] ?? ''),
                'source' => $existing ? 'Roster & Attendance' : 'Attendance',
            ];
        }

        $discrepancies = RosterDiscrepancy::query()
            ->where(fn ($q) => $this->applyDateRange($q, 'work_date', $from, $to))
            ->whereIn('resolution_type', [
                RosterDiscrepancy::RESOLUTION_CUTI,
                RosterDiscrepancy::RESOLUTION_SAKIT,
                RosterDiscrepancy::RESOLUTION_ALPHA,
            ])
            ->tap(fn ($q) => $this->applyStationFilter($q, $station))
            ->when($teamUpper !== null, fn ($q) => $q->whereRaw('UPPER(team) = ?', [$teamUpper]))
            ->get();

        foreach ($discrepancies as $disc) {
            $ds = $disc->work_date->toDateString();
            $nik = strtoupper(trim((string) $disc->employee_nik));
            if ($nik === '') {
                continue;
            }
            $allNiks[$nik] = true;

            $absLabel = match ($disc->resolution_type) {
                RosterDiscrepancy::RESOLUTION_CUTI => 'Cuti',
                RosterDiscrepancy::RESOLUTION_SAKIT => 'Sakit',
                RosterDiscrepancy::RESOLUTION_ALPHA => 'Alpha',
                default => null,
            };
            if ($absLabel === null) {
                continue;
            }

            $existing = $absencesByDate[$ds][$nik] ?? null;
            $absencesByDate[$ds][$nik] = [
                'nik' => $nik,
                'name' => trim((string) ($disc->employee_name ?: ($existing['name'] ?? $nik))),
                'station' => strtoupper(trim((string) ($disc->station ?: ($existing['station'] ?? '-')))),
                'team' => trim((string) ($disc->team ?: ($existing['team'] ?? '-'))),
                'category' => $absLabel,
                'code' => match ($absLabel) {
                    'Cuti' => 'C',
                    'Sakit' => 'S',
                    default => 'A',
                },
                'notes' => trim((string) ($disc->notes ?: ($existing['notes'] ?? ''))),
                'source' => 'Verified Alert',
            ];
        }

        $nikList = array_keys($allNiks);
        $profiles = $nikList !== [] ? $this->resolveEmployeeProfileMap($nikList) : [];
        $separatedMap = $nikList !== [] ? $this->separatedDateMap($nikList) : [];

        $categoryOrder = [
            'Alpha' => 1,
            'Sakit' => 2,
            'Cuti' => 3,
            'Izin' => 4,
            'SPD' => 5,
            'Assessment' => 6,
            'Training' => 7,
        ];

        $days = [];
        $activeDays = 0;
        $daysWithAbsences = 0;
        $totalAbsences = 0;
        $fullAttendanceDays = 0;

        for ($dayNum = 1; $dayNum <= $anchor->daysInMonth; $dayNum++) {
            $d = $anchor->copy()->day($dayNum);
            $ds = $d->toDateString();

            $workingCount = 0;
            foreach (array_keys($workingByDate[$ds] ?? []) as $nik) {
                if (! $this->isSeparatedOnDate($separatedMap, $nik, $ds)) {
                    $workingCount++;
                }
            }

            $presentCount = 0;
            foreach (array_keys($presentByDate[$ds] ?? []) as $nik) {
                if (! $this->isSeparatedOnDate($separatedMap, $nik, $ds)) {
                    $presentCount++;
                }
            }

            $dayAbsences = [];
            foreach ($absencesByDate[$ds] ?? [] as $nik => $item) {
                if ($this->isSeparatedOnDate($separatedMap, (string) $nik, $ds)) {
                    continue;
                }
                $item['division'] = $profiles[$nik]['division'] ?? '-';
                $dayAbsences[] = $item;
            }

            usort($dayAbsences, static function (array $a, array $b) use ($categoryOrder): int {
                $oa = $categoryOrder[$a['category']] ?? 99;
                $ob = $categoryOrder[$b['category']] ?? 99;
                if ($oa !== $ob) {
                    return $oa <=> $ob;
                }

                return strcmp($a['name'], $b['name']);
            });

            $absentCount = count($dayAbsences);
            $hasActivity = $workingCount > 0 || $presentCount > 0 || $absentCount > 0;

            if ($hasActivity) {
                $activeDays++;
            }
            if ($absentCount > 0) {
                $daysWithAbsences++;
                $totalAbsences += $absentCount;
            } elseif ($workingCount > 0) {
                $fullAttendanceDays++;
            }

            $days[] = [
                'date' => $ds,
                'day' => $dayNum,
                'date_label' => $d->locale('id')->translatedFormat('l, d F Y'),
                'is_today' => $ds === $todayStr,
                'is_weekend' => $d->isWeekend(),
                'working_count' => $workingCount,
                'present_count' => $presentCount,
                'absent_count' => $absentCount,
                'has_activity' => $hasActivity,
                'absences' => $dayAbsences,
            ];
        }

        return [
            'month' => $cleanMonth,
            'month_label' => $anchor->locale('id')->translatedFormat('F Y'),
            'from' => $from,
            'to' => $to,
            'leading_blanks' => max(0, (int) $anchor->dayOfWeekIso - 1),
            'days' => $days,
            'summary' => [
                'active_days' => $activeDays,
                'days_with_absences' => $daysWithAbsences,
                'total_absences' => $totalAbsences,
                'full_attendance_days' => $fullAttendanceDays,
            ],
        ];
    }

    /**
     * Build per-Korhub (KORHUB 1–5) absence recap for a single date, merging Roster,
     * Attendance Records, Verified Discrepancies, and Approved Schedule Requests (TR/SPD/ASM).
     *
     * @param  string|array<int, string>|null  $station
     * @return array{
     *     date: string,
     *     date_label: string,
     *     categories: array<int, string>,
     *     summary: array{
     *         total_absent: int,
     *         total_working: int,
     *         total_roster: int,
     *         attendance_rate: float,
     *         affected_stations: int,
     *         total_stations: int,
     *         by_category: array<string, int>
     *     },
     *     korhubs: array<int, array<string, mixed>>
     * }
     */
    public function korhubAbsenceRecap(
        string $date,
        string|array|null $station = null,
        ?string $team = null
    ): array {
        $targetDate = Carbon::parse($date)->toDateString();
        $dateLabel = Carbon::parse($targetDate)->locale('id')->translatedFormat('l, d F Y');
        $teamUpper = ($team !== null && trim($team) !== '') ? strtoupper(trim($team)) : null;

        $displayCategories = ['Cuti', 'Sakit', 'Assessment', 'SPD', 'Training', 'Izin', 'Alpha'];
        $emptyCategories = array_fill_keys($displayCategories, 0);
        $categoryOrder = [
            'Alpha' => 1,
            'Sakit' => 2,
            'Cuti' => 3,
            'Izin' => 4,
            'Assessment' => 5,
            'SPD' => 6,
            'Training' => 7,
        ];

        $targetKorhubKeys = [
            RoleHelper::KORHUB_1,
            RoleHelper::KORHUB_2,
            RoleHelper::KORHUB_3,
            RoleHelper::KORHUB_4,
            RoleHelper::KORHUB_5,
        ];

        $korhubMap = CbmStation::korhubStationMap();
        $allowedStations = $this->normalizeStationFilter($station);

        $korhubDefs = [];
        $allStations = [];
        $stationToKorhub = [];

        foreach ($targetKorhubKeys as $khKey) {
            $rawCodes = $korhubMap[$khKey] ?? RoleHelper::KORHUB_STATIONS[$khKey] ?? [];
            $codes = array_values(array_unique(array_filter(array_map(
                static fn ($c): string => strtoupper(trim((string) $c)),
                $rawCodes
            ))));

            if ($allowedStations !== null) {
                $codes = array_values(array_intersect($codes, $allowedStations));
            }

            if ($codes === []) {
                continue;
            }

            $korhubDefs[$khKey] = $codes;
            foreach ($codes as $code) {
                $allStations[$code] = $code;
                $stationToKorhub[$code] = $khKey;
            }
        }

        $flatStations = array_values($allStations);
        if ($flatStations === []) {
            return [
                'date' => $targetDate,
                'date_label' => $dateLabel,
                'categories' => $displayCategories,
                'summary' => [
                    'total_absent' => 0,
                    'total_working' => 0,
                    'total_roster' => 0,
                    'attendance_rate' => 0.0,
                    'affected_stations' => 0,
                    'total_stations' => 0,
                    'by_category' => $emptyCategories,
                ],
                'korhubs' => [],
            ];
        }

        $labels = $this->shiftLabels();
        $workingByStation = [];
        $absencesByNik = [];
        $explicitPresentNiks = [];
        $teamNikSet = [];
        $allNiks = [];

        // Source 1: roster_entries
        $rosterRows = DB::table('roster_entries')
            ->where(fn ($q) => $this->applySingleDate($q, 'work_date', $targetDate))
            ->tap(fn ($q) => $this->applyStationFilter($q, $flatStations))
            ->when($teamUpper !== null, fn ($q) => $q->whereRaw('UPPER(team) = ?', [$teamUpper]))
            ->get(['station', 'employee_id', 'employee_name', 'team', 'shift', 'shift_code', 'notes']);

        foreach ($rosterRows as $re) {
            $nik = strtoupper(trim((string) $re->employee_id));
            $sta = strtoupper(trim((string) ($re->station ?? '')));
            if ($nik === '' || $sta === '' || ! isset($stationToKorhub[$sta])) {
                continue;
            }
            $allNiks[$nik] = true;
            if ($teamUpper !== null) {
                $teamNikSet[$nik] = true;
            }

            $code = strtoupper(trim((string) ($re->shift_code ?? '')));
            $cat = RosterEntry::categoryFor($re->shift, $re->shift_code, $labels[$code] ?? null);

            if ($cat === RosterEntry::CATEGORY_WORKING) {
                $workingByStation[$sta][$nik] = true;

                continue;
            }

            if (in_array($code, ['A', 'ALPA', 'ALPHA'], true)) {
                $absLabel = 'Alpha';
            } elseif (in_array($code, ['I', 'IZIN'], true)) {
                $absLabel = 'Izin';
            } else {
                $absLabel = match ($cat) {
                    RosterEntry::CATEGORY_SAKIT => 'Sakit',
                    RosterEntry::CATEGORY_CUTI => 'Cuti',
                    RosterEntry::CATEGORY_ASSESSMENT => 'Assessment',
                    RosterEntry::CATEGORY_SPD => 'SPD',
                    RosterEntry::CATEGORY_TRAINING => 'Training',
                    default => null,
                };
            }

            if ($absLabel === null) {
                continue;
            }

            $absencesByNik[$nik] = [
                'nik' => $nik,
                'name' => trim((string) ($re->employee_name ?: $nik)),
                'station' => $sta,
                'team' => trim((string) ($re->team ?: '-')),
                'category' => $absLabel,
                'code' => $code !== '' ? $code : strtoupper(substr($absLabel, 0, 1)),
                'reason' => trim((string) ($re->notes ?? '')),
                'source' => 'Roster',
                'request_no' => null,
                'period_label' => null,
            ];
        }

        // Source 2: attendance_records
        $attRows = DB::table('attendance_records')
            ->where(fn ($q) => $this->applySingleDate($q, 'work_date', $targetDate))
            ->tap(fn ($q) => $this->applyStationFilter($q, $flatStations))
            ->get(['station', 'employee_nik', 'employee_name', 'status_code', 'status_group', 'notes']);

        foreach ($attRows as $att) {
            $nik = strtoupper(trim((string) $att->employee_nik));
            $sta = strtoupper(trim((string) ($att->station ?? '')));
            if ($nik === '') {
                continue;
            }
            if ($teamUpper !== null && ! isset($teamNikSet[$nik])) {
                continue;
            }

            $existing = $absencesByNik[$nik] ?? null;
            $resolvedSta = ($sta !== '' && isset($stationToKorhub[$sta]))
                ? $sta
                : ($existing['station'] ?? '');
            if ($resolvedSta === '' || ! isset($stationToKorhub[$resolvedSta])) {
                continue;
            }
            $allNiks[$nik] = true;

            $statusCode = strtoupper(trim((string) ($att->status_code ?? '')));
            $statusGroup = strtolower(trim((string) ($att->status_group ?? '')));

            if ($statusCode === 'H' || $statusGroup === 'hadir') {
                $workingByStation[$resolvedSta][$nik] = true;
                $explicitPresentNiks[$nik] = true;
                unset($absencesByNik[$nik]);

                continue;
            }

            $absLabel = match (true) {
                $statusCode === 'S' || $statusGroup === 'sakit' => 'Sakit',
                $statusCode === 'C' || $statusGroup === 'cuti' => 'Cuti',
                in_array($statusCode, ['A', 'ALPA', 'ALPHA'], true) || in_array($statusGroup, ['alpa', 'alpha'], true) => 'Alpha',
                $statusCode === 'I' || $statusGroup === 'izin' => 'Izin',
                $statusCode === 'ASM' || $statusGroup === 'assessment' => 'Assessment',
                $statusCode === 'SPD' || $statusGroup === 'spd' => 'SPD',
                in_array($statusCode, ['TR', 'TRN'], true) || $statusGroup === 'training' => 'Training',
                default => null,
            };

            if ($absLabel === null) {
                continue;
            }

            $note = trim((string) ($att->notes ?? ''));
            if (str_starts_with($note, 'Bulk marked Present by')) {
                $note = '';
            }

            $absencesByNik[$nik] = [
                'nik' => $nik,
                'name' => trim((string) ($att->employee_name ?: ($existing['name'] ?? $nik))),
                'station' => $resolvedSta,
                'team' => $existing['team'] ?? '-',
                'category' => $absLabel,
                'code' => $statusCode !== '' ? $statusCode : ($existing['code'] ?? strtoupper(substr($absLabel, 0, 1))),
                'reason' => $note !== '' ? $note : ($existing['reason'] ?? ''),
                'source' => $existing ? 'Roster & Attendance' : 'Attendance',
                'request_no' => $existing['request_no'] ?? null,
                'period_label' => $existing['period_label'] ?? null,
            ];
        }

        // Source 3: roster_discrepancies
        $discrepancies = RosterDiscrepancy::query()
            ->where(fn ($q) => $this->applySingleDate($q, 'work_date', $targetDate))
            ->tap(fn ($q) => $this->applyStationFilter($q, $flatStations))
            ->when($teamUpper !== null, fn ($q) => $q->whereRaw('UPPER(team) = ?', [$teamUpper]))
            ->get();

        foreach ($discrepancies as $disc) {
            $nik = strtoupper(trim((string) $disc->employee_nik));
            if ($nik === '') {
                continue;
            }
            $existing = $absencesByNik[$nik] ?? null;
            $discSta = strtoupper(trim((string) ($disc->station ?? '')));
            $resolvedSta = ($discSta !== '' && isset($stationToKorhub[$discSta]))
                ? $discSta
                : ($existing['station'] ?? '');
            if ($resolvedSta === '' || ! isset($stationToKorhub[$resolvedSta])) {
                continue;
            }
            $allNiks[$nik] = true;

            if ($disc->resolution_type === RosterDiscrepancy::RESOLUTION_RECORDING_ERROR) {
                $workingByStation[$resolvedSta][$nik] = true;
                $explicitPresentNiks[$nik] = true;
                unset($absencesByNik[$nik]);

                continue;
            }

            $absLabel = match ($disc->resolution_type) {
                RosterDiscrepancy::RESOLUTION_CUTI => 'Cuti',
                RosterDiscrepancy::RESOLUTION_SAKIT => 'Sakit',
                RosterDiscrepancy::RESOLUTION_ALPHA => 'Alpha',
                default => null,
            };
            if ($absLabel === null) {
                continue;
            }

            $discNote = trim((string) ($disc->notes ?? ''));
            $absencesByNik[$nik] = [
                'nik' => $nik,
                'name' => trim((string) ($disc->employee_name ?: ($existing['name'] ?? $nik))),
                'station' => $resolvedSta,
                'team' => trim((string) ($disc->team ?: ($existing['team'] ?? '-'))),
                'category' => $absLabel,
                'code' => match ($absLabel) {
                    'Cuti' => 'C',
                    'Sakit' => 'S',
                    default => 'A',
                },
                'reason' => $discNote !== '' ? $discNote : ($existing['reason'] ?? ''),
                'source' => 'Verified Alert',
                'request_no' => $existing['request_no'] ?? null,
                'period_label' => $existing['period_label'] ?? null,
            ];
        }

        // Source 4: Approved roster_schedule_requests covering $targetDate
        $nextDay = Carbon::parse($targetDate)->addDay()->toDateString();
        $approvedRequests = RosterScheduleRequest::query()
            ->where('status', RosterScheduleRequest::STATUS_APPROVED)
            ->where('start_date', '<', $nextDay)
            ->where('end_date', '>=', $targetDate)
            ->tap(fn ($q) => $this->applyStationFilter($q, $flatStations))
            ->when($teamUpper !== null, fn ($q) => $q->whereRaw('UPPER(team) = ?', [$teamUpper]))
            ->get();

        foreach ($approvedRequests as $req) {
            $nik = strtoupper(trim((string) $req->employee_nik));
            $sta = strtoupper(trim((string) ($req->station ?? '')));
            if ($nik === '' || $sta === '' || ! isset($stationToKorhub[$sta])) {
                continue;
            }

            [$absLabel, $reqCode] = match ($req->module_type) {
                RosterScheduleRequest::MODULE_TRAINING => ['Training', 'TR'],
                RosterScheduleRequest::MODULE_SPD => ['SPD', 'SPD'],
                RosterScheduleRequest::MODULE_ASSESSMENT => ['Assessment', 'ASM'],
                default => [null, ''],
            };
            if ($absLabel === null) {
                continue;
            }

            $allNiks[$nik] = true;

            $reasonParts = [];
            $title = trim((string) ($req->title ?? ''));
            $categoryText = trim((string) ($req->category ?? ''));
            $locationText = trim((string) ($req->location ?? ''));
            $notesText = trim((string) ($req->notes ?? ''));

            if ($title !== '') {
                $reasonParts[] = $title;
            }
            if ($categoryText !== '' && ($title === '' || stripos($title, $categoryText) === false)) {
                $reasonParts[] = $categoryText;
            }
            if ($locationText !== '') {
                $reasonParts[] = 'Lokasi: '.$locationText;
            }
            if ($notesText !== '' && ($title === '' || stripos($title, $notesText) === false)) {
                $reasonParts[] = $notesText;
            }
            $richReason = implode(' · ', $reasonParts);

            $periodLabel = ($req->start_date && $req->end_date && ! $req->start_date->isSameDay($req->end_date))
                ? $req->start_date->locale('id')->translatedFormat('d M').' – '.$req->end_date->locale('id')->translatedFormat('d M Y')
                : null;

            $reqNo = trim((string) ($req->request_no ?? '')) ?: null;
            $existing = $absencesByNik[$nik] ?? null;

            if ($existing !== null) {
                if ($existing['category'] === $absLabel) {
                    $existingReason = trim((string) $existing['reason']);
                    $isTaggedTitleOnly = $reqNo !== null && str_starts_with($existingReason, "[{$reqNo}]");
                    if ($richReason !== '' && ($existingReason === '' || $isTaggedTitleOnly || strlen($richReason) > strlen($existingReason))) {
                        $existing['reason'] = $richReason;
                    }
                    $existing['request_no'] = $reqNo;
                    $existing['period_label'] = $periodLabel;
                    $absencesByNik[$nik] = $existing;
                }

                continue;
            }

            if (isset($explicitPresentNiks[$nik])) {
                continue;
            }

            $absencesByNik[$nik] = [
                'nik' => $nik,
                'name' => trim((string) ($req->employee_name ?: $nik)),
                'station' => $sta,
                'team' => trim((string) ($req->team ?: '-')),
                'category' => $absLabel,
                'code' => strtoupper(trim((string) ($req->target_code ?: $reqCode))),
                'reason' => $richReason,
                'source' => 'Schedule Request',
                'request_no' => $reqNo,
                'period_label' => $periodLabel,
            ];
        }

        // Batch-resolve employee profiles and filter out separated staff
        $nikList = array_keys($allNiks);
        $profiles = $nikList !== [] ? $this->resolveEmployeeProfileMap($nikList) : [];
        $separatedMap = $nikList !== [] ? $this->separatedDateMap($nikList) : [];

        $filteredWorkingByStation = [];
        foreach ($workingByStation as $sta => $nikMap) {
            foreach (array_keys($nikMap) as $nik) {
                if ($this->isSeparatedOnDate($separatedMap, $nik, $targetDate)) {
                    continue;
                }
                if (isset($absencesByNik[$nik])) {
                    continue;
                }
                $filteredWorkingByStation[$sta][$nik] = true;
            }
        }

        $absencesByKorhub = [];
        $stationAbsentBuckets = [];
        foreach ($absencesByNik as $nik => $item) {
            if ($this->isSeparatedOnDate($separatedMap, $nik, $targetDate)) {
                continue;
            }
            $sta = $item['station'];
            $khKey = $stationToKorhub[$sta] ?? null;
            if ($khKey === null) {
                continue;
            }

            $item['division'] = $profiles[$nik]['division'] ?? '-';
            $item['position'] = $profiles[$nik]['position'] ?? '-';
            $absencesByKorhub[$khKey][] = $item;
            $stationAbsentBuckets[$sta][] = $item;
        }

        $korhubs = [];
        $korhubPicNames = $this->resolveKorhubPicNames(array_keys($korhubDefs));
        $nationalByCategory = $emptyCategories;
        $totalAbsentAll = 0;
        $totalWorkingAll = 0;
        $affectedStationsAll = 0;
        $totalStationsAll = 0;

        foreach ($korhubDefs as $khKey => $codes) {
            $staIndex = array_flip($codes);
            $khAbsences = $absencesByKorhub[$khKey] ?? [];

            usort($khAbsences, static function (array $a, array $b) use ($staIndex, $categoryOrder): int {
                $sa = $staIndex[$a['station']] ?? PHP_INT_MAX;
                $sb = $staIndex[$b['station']] ?? PHP_INT_MAX;
                if ($sa !== $sb) {
                    return $sa <=> $sb;
                }
                $ca = $categoryOrder[$a['category']] ?? 99;
                $cb = $categoryOrder[$b['category']] ?? 99;
                if ($ca !== $cb) {
                    return $ca <=> $cb;
                }

                return strcmp($a['name'], $b['name']);
            });

            $khByCategory = $emptyCategories;
            $stationsPayload = [];
            $khWorking = 0;
            $khAffectedStations = 0;

            foreach ($codes as $code) {
                $staItems = $stationAbsentBuckets[$code] ?? [];
                $staByCat = $emptyCategories;
                foreach ($staItems as $stItem) {
                    $catName = $stItem['category'];
                    if (isset($staByCat[$catName])) {
                        $staByCat[$catName]++;
                        $khByCategory[$catName]++;
                        $nationalByCategory[$catName]++;
                    }
                }
                $staAbsentCount = count($staItems);
                $staWorkingCount = count($filteredWorkingByStation[$code] ?? []);
                $khWorking += $staWorkingCount;
                if ($staAbsentCount > 0) {
                    $khAffectedStations++;
                }

                $stationsPayload[] = [
                    'code' => $code,
                    'absent_count' => $staAbsentCount,
                    'working_count' => $staWorkingCount,
                    'total_count' => $staWorkingCount + $staAbsentCount,
                    'by_category' => $staByCat,
                ];
            }

            $khAbsent = count($khAbsences);
            $khTotalRoster = $khWorking + $khAbsent;
            $khRate = $khTotalRoster > 0
                ? ($khAbsent === 0 ? 100.0 : round(($khWorking / $khTotalRoster) * 100, 1))
                : 0.0;

            $totalAbsentAll += $khAbsent;
            $totalWorkingAll += $khWorking;
            $affectedStationsAll += $khAffectedStations;
            $totalStationsAll += count($codes);

            $korhubLabel = ucfirst(strtolower($khKey));
            $picList = $korhubPicNames[$khKey] ?? [];
            $korhubs[] = [
                'key' => $khKey,
                'label' => $korhubLabel,
                'pic_names' => $picList,
                'pic_name' => implode(', ', $picList),
                'station_codes' => $codes,
                'stations' => $stationsPayload,
                'total_stations' => count($codes),
                'affected_stations' => $khAffectedStations,
                'absent_count' => $khAbsent,
                'working_count' => $khWorking,
                'total_roster' => $khTotalRoster,
                'attendance_rate' => $khRate,
                'by_category' => $khByCategory,
                'preview_staff' => array_slice($khAbsences, 0, 3),
                'absences' => $khAbsences,
            ];
        }

        $totalRosterAll = $totalWorkingAll + $totalAbsentAll;
        $nationalRate = $totalRosterAll > 0
            ? ($totalAbsentAll === 0 ? 100.0 : round(($totalWorkingAll / $totalRosterAll) * 100, 1))
            : 0.0;

        return [
            'date' => $targetDate,
            'date_label' => $dateLabel,
            'categories' => $displayCategories,
            'summary' => [
                'total_absent' => $totalAbsentAll,
                'total_working' => $totalWorkingAll,
                'total_roster' => $totalRosterAll,
                'attendance_rate' => $nationalRate,
                'affected_stations' => $affectedStationsAll,
                'total_stations' => $totalStationsAll,
                'by_category' => $nationalByCategory,
            ],
            'korhubs' => $korhubs,
        ];
    }

    /**
     * Resolve display names for Korhub 1–5 PICs from active Spatie role holders,
     * falling back to cbm_stations.pic_user_id and non-Super-Admin tool_pic_assignments.
     *
     * @param  array<int, string>  $korhubKeys
     * @return array<string, array<int, string>>
     */
    private function resolveKorhubPicNames(array $korhubKeys): array
    {
        $result = array_fill_keys($korhubKeys, []);
        if ($korhubKeys === []) {
            return $result;
        }

        // Priority 1: Active users holding the exact KORHUB role
        $roleUsers = User::query()
            ->with('roles:id,name')
            ->where(static function ($q): void {
                $q->whereNull('status')
                    ->orWhereRaw("LOWER(TRIM(status)) <> 'inactive'");
            })
            ->whereHas('roles', static function ($q) use ($korhubKeys): void {
                $q->whereIn('name', $korhubKeys);
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        foreach ($roleUsers as $user) {
            $name = trim((string) $user->name);
            if ($name === '') {
                continue;
            }
            foreach ($user->roles as $role) {
                $roleName = (string) $role->name;
                if (array_key_exists($roleName, $result) && ! in_array($name, $result[$roleName], true)) {
                    $result[$roleName][] = $name;
                }
            }
        }

        // Priority 2: Fallback to active cbm_stations.pic_user_id
        $missingKeys = array_keys(array_filter($result, static fn (array $names): bool => $names === []));
        if (
            $missingKeys !== []
            && SchemaCache::hasTable('cbm_stations')
            && SchemaCache::hasColumn('cbm_stations', 'pic_user_id')
            && SchemaCache::hasColumn('cbm_stations', 'korhub')
        ) {
            $stationPics = CbmStation::query()
                ->with('picUser:id,name,status')
                ->where('status', 'Aktif')
                ->whereIn('korhub', $missingKeys)
                ->whereNotNull('pic_user_id')
                ->get(['korhub', 'pic_user_id']);

            foreach ($stationPics as $stationRow) {
                $picUser = $stationRow->picUser;
                if (! $picUser || strtolower(trim((string) ($picUser->status ?? ''))) === 'inactive') {
                    continue;
                }
                $name = trim((string) $picUser->name);
                $khKey = (string) $stationRow->korhub;
                if ($name !== '' && array_key_exists($khKey, $result) && ! in_array($name, $result[$khKey], true)) {
                    $result[$khKey][] = $name;
                }
            }
        }

        // Priority 3: Fallback to non-Super-Admin tool_pic_assignments with ROLE_KORHUB
        $missingKeys = array_keys(array_filter($result, static fn (array $names): bool => $names === []));
        if ($missingKeys !== [] && SchemaCache::hasTable('tool_pic_assignments')) {
            $toolPics = ToolPicAssignment::query()
                ->with(['user' => static function ($q): void {
                    $q->select(['id', 'name', 'status'])->with('roles:id,name');
                }])
                ->where('role_type', ToolPicAssignment::ROLE_KORHUB)
                ->whereIn('hub_name', $missingKeys)
                ->get(['hub_name', 'user_id']);

            foreach ($toolPics as $assign) {
                $user = $assign->user;
                if (! $user || strtolower(trim((string) ($user->status ?? ''))) === 'inactive') {
                    continue;
                }
                if ($user->roles->contains(static fn ($r): bool => $r->name === RoleHelper::SUPER_ADMIN)) {
                    continue;
                }
                $name = trim((string) $user->name);
                $khKey = (string) $assign->hub_name;
                if ($name !== '' && array_key_exists($khKey, $result) && ! in_array($name, $result[$khKey], true)) {
                    $result[$khKey][] = $name;
                }
            }
        }

        return $result;
    }
}
