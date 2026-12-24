<?php

namespace App\Livewire\Modules\Attendance;

use App\Exports\LeaderDailyAttendanceExport;
use App\Helpers\RoleHelper;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\RosterEntry;
use App\Models\ShiftCode;
use App\Models\User;
use App\Services\Auth\ModulePermissionService;
use App\Services\JobDesk\StationJobAggregator;
use App\Support\DashboardScope;
use App\Support\ScrollPaginator;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Station- and unit-scoped daily attendance check-in pulled exclusively from working roster entries.
 * Lives under Production so Leaders (CBM / AIEC) can fill daily staff presence without accessing Development menus.
 */
class LeaderDailyCheckin extends Component
{
    use WithPagination;

    /** @var array<string, array{label: string, full: string, group: string, tone: string}> */
    public const STATUS_OPTIONS = [
        'H' => ['label' => 'H', 'full' => 'Present', 'group' => 'hadir', 'tone' => 'success'],
        'S' => ['label' => 'S', 'full' => 'Sick', 'group' => 'sakit', 'tone' => 'warning'],
        'SPD' => ['label' => 'SPD', 'full' => 'Business Trip', 'group' => 'spd', 'tone' => 'info'],
        'ASM' => ['label' => 'ASM', 'full' => 'Assessment', 'group' => 'assessment', 'tone' => 'purple'],
        'C' => ['label' => 'C', 'full' => 'Leave', 'group' => 'cuti', 'tone' => 'danger'],
    ];

    /** @var array<string, string> */
    public const DIVISION_LABELS = [
        'cbm' => 'CBM',
        'aiec' => 'AIEC',
        'painting' => 'Painting',
    ];

    #[Url(as: 'd')]
    public string $workDate = '';

    #[Url(as: 'sta')]
    public string $stationFilter = '';

    #[Url(as: 'div')]
    public string $divisionFilter = '';

    #[Url(as: 'sh')]
    public string $shiftFilter = '';

    #[Url(as: 'q')]
    public string $search = '';

    /** @var array<int, string> */
    public array $notes = [];

    public static function canAccess(?User $user): bool
    {
        if (! $user || strtolower(trim((string) $user->status)) === 'inactive') {
            return false;
        }

        if ($user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return true;
        }

        $allowedRoles = array_values(array_unique(array_merge(
            RoleHelper::LEADER_ROLES,
            RoleHelper::ALL_PIC,
            RoleHelper::CBM_PIC_ROLES,
            RoleHelper::KORHUB_ROLES,
            RoleHelper::GENERAL_SCOPE_ROLES,
            RoleHelper::COD_DESK,
            [
                RoleHelper::DEPUTY,
                RoleHelper::ADMIN_HC,
                RoleHelper::ADMIN_CGK,
                RoleHelper::ADMIN_AIEC,
            ]
        )));

        if ($user->hasAnyRole($allowedRoles)) {
            return true;
        }

        return $user->can('attendance.view')
            || ModulePermissionService::canView($user, 'jobs')
            || ModulePermissionService::canView($user, 'roster')
            || ModulePermissionService::canView($user, 'attendance');
    }

    /**
     * Resolve strictly allowed unit divisions (cbm, aiec, painting) for the user.
     *
     * @return array<int, string>
     */
    public static function allowedDivisionsFor(?User $user): array
    {
        if (! $user) {
            return [];
        }

        if (
            $user->hasRole(RoleHelper::SUPER_ADMIN)
            || $user->hasRole(RoleHelper::ADMIN_HC)
            || $user->hasRole(RoleHelper::DEPUTY)
            || $user->hasAnyRole(RoleHelper::GENERAL_SCOPE_ROLES)
        ) {
            return ['cbm', 'aiec', 'painting'];
        }

        $divs = StationJobAggregator::allowedDivisionsForUser($user);

        return $divs !== [] ? $divs : ['cbm'];
    }

    /**
     * Resolve strictly allowed station codes for the user.
     * Returns null for central all-station roles, or [] (fail-closed) when a scoped leader has no station assigned.
     *
     * @return array<int, string>|null
     */
    public static function allowedStationsFor(?User $user): ?array
    {
        if (! $user) {
            return [];
        }

        $allStationRoles = array_values(array_unique(array_merge(
            RoleHelper::GENERAL_SCOPE_ROLES,
            [
                RoleHelper::SUPER_ADMIN,
                RoleHelper::MANAGER,
                RoleHelper::PEMBINA,
                RoleHelper::DEPUTY,
                RoleHelper::ADMIN_HC,
                RoleHelper::PIC_CBM_DEVELOPMENT,
                RoleHelper::ADMIN_AIEC,
            ]
        )));

        if ($user->hasAnyRole($allStationRoles)) {
            return null;
        }

        $scope = DashboardScope::for($user);
        if (is_array($scope->stations)) {
            return array_values(array_filter(array_map(
                static fn ($s): string => strtoupper(trim((string) $s)),
                $scope->stations
            )));
        }

        $userSta = strtoupper(trim((string) ($user->station ?? '')));
        if ($userSta !== '') {
            return [$userSta];
        }

        return RoleHelper::isSingleStationLeader($user) ? [] : null;
    }

    public static function resolveUnitForEntry(RosterEntry $entry, ?Employee $employee = null): string
    {
        $team = strtoupper(trim((string) ($entry->team ?? '')));
        if (in_array($team, ['AIEC', 'AIC'], true)) {
            return 'aiec';
        }
        if (str_contains($team, 'PAINT')) {
            return 'painting';
        }
        if (in_array($team, ['CBM', 'CABIN', 'IRREG', 'PI', 'COD', 'SUPPORTING', 'FINISHING'], true)) {
            return 'cbm';
        }

        $divName = strtoupper(trim((string) ($employee?->division?->name ?? '')));
        if (in_array($divName, ['AIEC', 'AIC'], true)) {
            return 'aiec';
        }
        if (str_contains($divName, 'PAINT')) {
            return 'painting';
        }

        return 'cbm';
    }

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless(self::canAccess($user), 403, 'You do not have access to Daily Attendance.');

        $this->workDate = $this->normalizeDate($this->workDate);

        $allowedStations = self::allowedStationsFor($user);
        if (is_array($allowedStations) && count($allowedStations) === 1) {
            $this->stationFilter = $allowedStations[0];
        } elseif (is_array($allowedStations) && $this->stationFilter !== '' && ! in_array(strtoupper($this->stationFilter), $allowedStations, true)) {
            $this->stationFilter = '';
        }

        $allowedDivisions = self::allowedDivisionsFor($user);
        if (count($allowedDivisions) === 1) {
            $this->divisionFilter = $allowedDivisions[0];
        } elseif ($this->divisionFilter !== '' && ! in_array($this->divisionFilter, $allowedDivisions, true)) {
            $this->divisionFilter = '';
        }
    }

    public function updatedWorkDate(): void
    {
        $this->workDate = $this->normalizeDate($this->workDate);
        $this->notes = [];
        $this->resetPage();
    }

    public function updatedStationFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDivisionFilter(): void
    {
        $this->resetPage();
    }

    public function updatedShiftFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setAttendance(int $rosterEntryId, string $code): void
    {
        $user = auth()->user();
        abort_unless(self::canAccess($user), 403);

        $code = strtoupper(trim($code));
        abort_unless(array_key_exists($code, self::STATUS_OPTIONS), 422, 'Invalid attendance status.');

        [$entry, $unit, $dateStr] = $this->authorizeEntry($rosterEntryId, $user);

        $meta = self::STATUS_OPTIONS[$code];
        $shiftCodeMeta = $entry->shift_code
            ? ShiftCode::query()->where('code', $entry->shift_code)->first(['time_range'])
            : null;
        $scheduledStart = $this->extractScheduledStart($shiftCodeMeta?->time_range);

        $existing = AttendanceRecord::query()
            ->where('employee_nik', $entry->employee_id)
            ->whereDate('work_date', $dateStr)
            ->first();

        $enteredNote = trim((string) ($this->notes[$rosterEntryId] ?? ''));
        $noteValue = $enteredNote !== ''
            ? $enteredNote
            : ($existing?->notes ?: "Recorded by {$user->name} ({$meta['full']})");

        $payload = [
            'employee_name' => $entry->employee_name,
            'station' => strtoupper(trim((string) $entry->station)),
            'status_code' => $code,
            'status_group' => $meta['group'],
            'scheduled_start' => $scheduledStart,
            'source' => 'LEADER_CHECKIN',
            'notes' => $noteValue,
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            AttendanceRecord::query()->create(array_merge($payload, [
                'employee_nik' => $entry->employee_id,
                'work_date' => $dateStr,
            ]));
        }

        $this->notes[$rosterEntryId] = $noteValue;

        $this->dispatch('notify', icon: 'success', title: "{$entry->employee_name} marked {$code} ({$meta['full']}).");
    }

    public function saveNote(int $rosterEntryId): void
    {
        $user = auth()->user();
        abort_unless(self::canAccess($user), 403);

        [$entry, $unit, $dateStr] = $this->authorizeEntry($rosterEntryId, $user);

        $existing = AttendanceRecord::query()
            ->where('employee_nik', $entry->employee_id)
            ->whereDate('work_date', $dateStr)
            ->first();

        if (! $existing) {
            $this->dispatch('notify', icon: 'warning', title: 'Select an attendance status (H/S/SPD/ASM/C) before saving notes.');

            return;
        }

        $note = trim((string) ($this->notes[$rosterEntryId] ?? ''));
        $existing->update(['notes' => $note !== '' ? $note : null]);

        $this->dispatch('notify', icon: 'success', title: "Notes saved for {$entry->employee_name}.");
    }

    public function markVisiblePresent(): void
    {
        $user = auth()->user();
        abort_unless(self::canAccess($user), 403);

        $dateStr = $this->normalizeDate($this->workDate);
        $visibleRows = $this->buildRows($user, $dateStr);
        $marked = 0;

        foreach ($visibleRows as $row) {
            if ($row['status_code'] !== '') {
                continue;
            }

            /** @var RosterEntry $entry */
            $entry = $row['entry'];
            $scheduledStart = $this->extractScheduledStart($row['time_range']);

            AttendanceRecord::query()->create([
                'employee_nik' => $entry->employee_id,
                'employee_name' => $entry->employee_name,
                'station' => strtoupper(trim((string) $entry->station)),
                'work_date' => $dateStr,
                'status_code' => 'H',
                'status_group' => 'hadir',
                'scheduled_start' => $scheduledStart,
                'source' => 'LEADER_CHECKIN',
                'notes' => "Bulk marked Present by {$user->name}",
            ]);
            $marked++;
        }

        if ($marked > 0) {
            $this->dispatch('notify', icon: 'success', title: "{$marked} unmarked staff marked Present (H).");
        } else {
            $this->dispatch('notify', icon: 'info', title: 'All staff in the current filter already have an attendance status.');
        }
    }

    /**
     * @return array{0: RosterEntry, 1: string, 2: string}
     */
    private function authorizeEntry(int $rosterEntryId, User $user): array
    {
        $dateStr = $this->normalizeDate($this->workDate);
        $entry = RosterEntry::query()->findOrFail($rosterEntryId);

        abort_unless($entry->work_date->toDateString() === $dateStr, 403, 'Roster entry does not match the active date.');
        abort_unless($entry->scheduleCategory() === RosterEntry::CATEGORY_WORKING, 422, 'Only staff scheduled to work can be recorded.');

        $allowedStations = self::allowedStationsFor($user);
        $entrySta = strtoupper(trim((string) $entry->station));
        if (is_array($allowedStations) && ! in_array($entrySta, $allowedStations, true)) {
            abort(403, 'You do not have access to this employee station.');
        }

        $employee = Employee::with('division:id,name')
            ->where('nik', $entry->employee_id)
            ->first(['id', 'nik', 'division_id']);
        $unit = self::resolveUnitForEntry($entry, $employee);
        $allowedDivisions = self::allowedDivisionsFor($user);
        if (! in_array($unit, $allowedDivisions, true)) {
            abort(403, 'You do not have access to this employee unit.');
        }

        return [$entry, $unit, $dateStr];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function buildRows(User $user, string $dateStr): Collection
    {
        $allowedStations = self::allowedStationsFor($user);
        $allowedDivisions = self::allowedDivisionsFor($user);

        if (is_array($allowedStations) && $allowedStations === []) {
            return collect();
        }

        $query = RosterEntry::query()
            ->whereDate('work_date', $dateStr)
            ->whereNotNull('shift')
            ->whereRaw("TRIM(COALESCE(shift, '')) != ''")
            ->orderBy('station')
            ->orderBy('shift')
            ->orderBy('employee_name');

        if (is_array($allowedStations)) {
            $query->whereIn('station', $allowedStations);
        }

        $selectedSta = strtoupper(trim($this->stationFilter));
        if ($selectedSta !== '') {
            if (is_array($allowedStations) && ! in_array($selectedSta, $allowedStations, true)) {
                return collect();
            }
            $query->where('station', $selectedSta);
        }

        $selectedShift = strtoupper(trim($this->shiftFilter));
        if (in_array($selectedShift, ['PAGI', 'SIANG', 'MALAM'], true)) {
            $query->where('shift', $selectedShift);
        }

        $entries = $query->get();
        if ($entries->isEmpty()) {
            return collect();
        }

        $niks = $entries->pluck('employee_id')->filter()->unique()->values()->all();
        $employees = Employee::with('division:id,name')
            ->whereIn('nik', $niks)
            ->get(['id', 'nik', 'name', 'division_id', 'job_title'])
            ->keyBy(static fn (Employee $e): string => strtoupper(trim((string) $e->nik)));

        $shiftCodes = ShiftCode::query()
            ->whereIn('code', $entries->pluck('shift_code')->filter()->unique()->values()->all())
            ->get(['code', 'time_range', 'label'])
            ->keyBy(static fn (ShiftCode $s): string => strtoupper(trim((string) $s->code)));

        $records = AttendanceRecord::query()
            ->whereDate('work_date', $dateStr)
            ->whereIn('employee_nik', $niks)
            ->get()
            ->keyBy(static fn (AttendanceRecord $r): string => strtoupper(trim((string) $r->employee_nik)));

        $selectedDiv = strtolower(trim($this->divisionFilter));
        $searchLower = mb_strtolower(trim($this->search));

        return $entries->map(function (RosterEntry $entry) use ($employees, $shiftCodes, $records): array {
            $nikKey = strtoupper(trim((string) $entry->employee_id));
            $employee = $employees[$nikKey] ?? null;
            $unit = self::resolveUnitForEntry($entry, $employee);
            $scMeta = $shiftCodes[strtoupper(trim((string) ($entry->shift_code ?? '')))] ?? null;
            $rec = $records[$nikKey] ?? null;
            $statusCode = strtoupper(trim((string) ($rec?->status_code ?? '')));
            if (! array_key_exists($statusCode, self::STATUS_OPTIONS)) {
                $statusCode = '';
            }

            return [
                'id' => (int) $entry->id,
                'entry' => $entry,
                'nik' => (string) $entry->employee_id,
                'name' => (string) $entry->employee_name,
                'position' => (string) ($entry->position ?: ($employee?->job_title ?? '-')),
                'station' => strtoupper(trim((string) $entry->station)),
                'team' => strtoupper(trim((string) ($entry->team ?? ''))),
                'unit' => $unit,
                'unit_label' => self::DIVISION_LABELS[$unit] ?? strtoupper($unit),
                'shift' => strtoupper(trim((string) $entry->shift)),
                'shift_code' => strtoupper(trim((string) ($entry->shift_code ?? '-'))),
                'time_range' => (string) ($scMeta?->time_range ?? ''),
                'status_code' => $statusCode,
                'notes' => (string) ($rec?->notes ?? ''),
                'source' => (string) ($rec?->source ?? ''),
            ];
        })->filter(function (array $row) use ($allowedDivisions, $selectedDiv, $searchLower): bool {
            if (! in_array($row['unit'], $allowedDivisions, true)) {
                return false;
            }
            if ($selectedDiv !== '' && $row['unit'] !== $selectedDiv) {
                return false;
            }
            if ($searchLower !== '') {
                $haystack = mb_strtolower("{$row['name']} {$row['nik']} {$row['shift_code']} {$row['position']} {$row['station']}");
                if (! str_contains($haystack, $searchLower)) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    private function normalizeDate(?string $raw): string
    {
        $trimmed = trim((string) $raw);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) === 1) {
            try {
                return Carbon::createFromFormat('Y-m-d', $trimmed)->toDateString();
            } catch (\Throwable) {
                return now()->toDateString();
            }
        }

        return now()->toDateString();
    }

    private function extractScheduledStart(?string $timeRange): ?string
    {
        if ($timeRange === null || trim($timeRange) === '') {
            return null;
        }
        if (preg_match('/(\d{1,2}:\d{2})/', $timeRange, $m) === 1) {
            [$h, $min] = explode(':', $m[1]);

            return sprintf('%02d:%02d:00', (int) $h, (int) $min);
        }

        return null;
    }

    /**
     * Build per-station & per-unit daily attendance compliance metrics with shift cutoff status.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<int, array{
     *     station: string,
     *     unit: string,
     *     unit_label: string,
     *     scheduled: int,
     *     recorded: int,
     *     pending: int,
     *     completion_pct: float,
     *     H: int,
     *     S: int,
     *     SPD: int,
     *     ASM: int,
     *     C: int,
     *     morning_pending: int,
     *     afternoon_pending: int,
     *     night_pending: int,
     *     status_label: string,
     *     status_tone: string
     * }>
     */
    public static function buildComplianceRows(Collection $rows, string $dateStr, ?Carbon $now = null): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $clock = $now ?? now();
        $today = $clock->toDateString();
        $currentTime = $clock->format('H:i');

        $grouped = $rows->groupBy(static fn (array $r): string => ($r['station'] ?: 'UNASSIGNED').'|||'.$r['unit']);

        $result = [];
        foreach ($grouped as $key => $items) {
            [$station, $unit] = explode('|||', (string) $key, 2);
            $scheduled = $items->count();
            $recorded = $items->where('status_code', '!=', '')->count();
            $pending = $scheduled - $recorded;
            $completionPct = $scheduled > 0 ? round(($recorded / $scheduled) * 100, 1) : 0.0;

            $unfilled = $items->where('status_code', '');
            $morningPending = $unfilled->where('shift', 'PAGI')->count();
            $afternoonPending = $unfilled->where('shift', 'SIANG')->count();
            $nightPending = $unfilled->where('shift', 'MALAM')->count();

            $isPastCutoff = false;
            if ($pending > 0) {
                if ($dateStr < $today) {
                    $isPastCutoff = true;
                } elseif ($dateStr === $today) {
                    if ($morningPending > 0 && $currentTime >= '09:00') {
                        $isPastCutoff = true;
                    } elseif ($afternoonPending > 0 && $currentTime >= '15:00') {
                        $isPastCutoff = true;
                    } elseif ($nightPending > 0 && $currentTime >= '21:00') {
                        $isPastCutoff = true;
                    }
                }
            }

            if ($pending === 0) {
                $statusLabel = 'Complete';
                $statusTone = 'success';
            } elseif ($isPastCutoff) {
                $statusLabel = 'Past Cutoff';
                $statusTone = 'danger';
            } else {
                $statusLabel = 'Pending';
                $statusTone = 'warning';
            }

            $result[] = [
                'station' => $station,
                'unit' => $unit,
                'unit_label' => self::DIVISION_LABELS[$unit] ?? strtoupper($unit),
                'scheduled' => $scheduled,
                'recorded' => $recorded,
                'pending' => $pending,
                'completion_pct' => $completionPct,
                'H' => $items->where('status_code', 'H')->count(),
                'S' => $items->where('status_code', 'S')->count(),
                'SPD' => $items->where('status_code', 'SPD')->count(),
                'ASM' => $items->where('status_code', 'ASM')->count(),
                'C' => $items->where('status_code', 'C')->count(),
                'morning_pending' => $morningPending,
                'afternoon_pending' => $afternoonPending,
                'night_pending' => $nightPending,
                'status_label' => $statusLabel,
                'status_tone' => $statusTone,
            ];
        }

        usort($result, static function (array $a, array $b): int {
            $pendingCmp = $b['pending'] <=> $a['pending'];
            if ($pendingCmp !== 0) {
                return $pendingCmp;
            }
            $staCmp = strcmp($a['station'], $b['station']);

            return $staCmp !== 0 ? $staCmp : strcmp($a['unit'], $b['unit']);
        });

        return $result;
    }

    /**
     * Compute daily attendance compliance summary for a user's authorized scope on a given date.
     *
     * @return array{
     *     date: string,
     *     scheduled: int,
     *     recorded: int,
     *     pending: int,
     *     completion_pct: float,
     *     complete_groups: int,
     *     total_groups: int,
     *     past_cutoff_groups: int,
     *     groups: array<int, array<string, mixed>>
     * }
     */
    public static function complianceSummaryForUser(User $user, ?string $dateStr = null): array
    {
        $targetDate = $dateStr !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr) === 1
            ? $dateStr
            : now()->toDateString();

        $component = new self;
        $rows = $component->buildRows($user, $targetDate);
        $groups = self::buildComplianceRows($rows, $targetDate);

        $scheduled = $rows->count();
        $recorded = $rows->where('status_code', '!=', '')->count();
        $pending = $scheduled - $recorded;
        $completionPct = $scheduled > 0 ? round(($recorded / $scheduled) * 100, 1) : 0.0;

        $completeGroups = 0;
        $pastCutoffGroups = 0;
        foreach ($groups as $g) {
            if ($g['status_label'] === 'Complete') {
                $completeGroups++;
            } elseif ($g['status_label'] === 'Past Cutoff') {
                $pastCutoffGroups++;
            }
        }

        return [
            'date' => $targetDate,
            'scheduled' => $scheduled,
            'recorded' => $recorded,
            'pending' => $pending,
            'completion_pct' => $completionPct,
            'complete_groups' => $completeGroups,
            'total_groups' => count($groups),
            'past_cutoff_groups' => $pastCutoffGroups,
            'groups' => $groups,
        ];
    }

    public function exportExcel()
    {
        $user = auth()->user();
        abort_unless(self::canAccess($user), 403);

        $dateStr = $this->normalizeDate($this->workDate);
        $rows = $this->buildRows($user, $dateStr);
        $complianceRows = self::buildComplianceRows($rows, $dateStr);

        $staSuffix = '';
        $selectedSta = strtoupper(trim($this->stationFilter));
        $allowedStations = self::allowedStationsFor($user);
        if ($selectedSta !== '') {
            $staSuffix = ' '.$selectedSta;
        } elseif (is_array($allowedStations) && count($allowedStations) === 1) {
            $staSuffix = ' '.$allowedStations[0];
        }

        $filename = "Daily Attendance {$dateStr}{$staSuffix}.xlsx";

        return Excel::download(
            new LeaderDailyAttendanceExport($dateStr, $rows, $complianceRows),
            $filename
        );
    }

    public function filterByStationAndUnit(string $station, string $unit): void
    {
        $allowedStations = self::allowedStationsFor(auth()->user());
        $allowedDivisions = self::allowedDivisionsFor(auth()->user());

        $sta = strtoupper(trim($station));
        $div = strtolower(trim($unit));

        if ($this->stationFilter === $sta && $this->divisionFilter === $div) {
            if ($allowedStations === null || count($allowedStations) > 1) {
                $this->stationFilter = '';
            }
            if (count($allowedDivisions) > 1) {
                $this->divisionFilter = '';
            }
            $this->resetPage();

            return;
        }

        if ($allowedStations === null || in_array($sta, $allowedStations, true)) {
            $this->stationFilter = $sta;
        }
        if (in_array($div, $allowedDivisions, true)) {
            $this->divisionFilter = $div;
        }
        $this->resetPage();
    }

    public function render()
    {
        $user = auth()->user();
        $dateStr = $this->normalizeDate($this->workDate);
        $allowedStations = self::allowedStationsFor($user);
        $allowedDivisions = self::allowedDivisionsFor($user);

        $rows = $this->buildRows($user, $dateStr);
        $complianceRows = self::buildComplianceRows($rows, $dateStr);
        $showCompliancePanel = count($complianceRows) > 1
            || $allowedStations === null
            || (is_array($allowedStations) && count($allowedStations) > 1);

        $pagedRows = ScrollPaginator::fromCollection($rows, 40);

        // Pre-fill note inputs only for visible rows without clobbering active typing
        foreach ($pagedRows as $row) {
            if (! array_key_exists($row['id'], $this->notes) && $row['notes'] !== '') {
                $this->notes[$row['id']] = $row['notes'];
            }
        }

        $summary = [
            'scheduled' => $rows->count(),
            'filled' => $rows->where('status_code', '!=', '')->count(),
            'unfilled' => $rows->where('status_code', '')->count(),
            'H' => $rows->where('status_code', 'H')->count(),
            'S' => $rows->where('status_code', 'S')->count(),
            'SPD' => $rows->where('status_code', 'SPD')->count(),
            'ASM' => $rows->where('status_code', 'ASM')->count(),
            'C' => $rows->where('status_code', 'C')->count(),
        ];

        $stationOptions = is_array($allowedStations)
            ? $allowedStations
            : RosterEntry::query()
                ->whereDate('work_date', $dateStr)
                ->whereNotNull('station')
                ->whereRaw("TRIM(COALESCE(station, '')) != ''")
                ->distinct()
                ->orderBy('station')
                ->pluck('station')
                ->map(static fn ($s): string => strtoupper(trim((string) $s)))
                ->unique()
                ->values()
                ->all();

        $scopeUnitLabel = count($allowedDivisions) === 1
            ? (self::DIVISION_LABELS[$allowedDivisions[0]] ?? strtoupper($allowedDivisions[0]))
            : implode(' / ', array_map(static fn (string $d): string => self::DIVISION_LABELS[$d] ?? strtoupper($d), $allowedDivisions));

        $scopeStaLabel = $allowedStations === null
            ? 'All Stations'
            : (count($allowedStations) === 0 ? 'Station Not Assigned' : 'STA '.implode(', ', $allowedStations));

        return view('livewire.modules.attendance.leader-daily-checkin', [
            'rows' => $pagedRows,
            'hasAnyRows' => $rows->isNotEmpty(),
            'complianceRows' => $complianceRows,
            'showCompliancePanel' => $showCompliancePanel,
            'summary' => $summary,
            'statusOptions' => self::STATUS_OPTIONS,
            'allowedStations' => $allowedStations,
            'allowedDivisions' => $allowedDivisions,
            'divisionLabels' => self::DIVISION_LABELS,
            'stationOptions' => $stationOptions,
            'scopeUnitLabel' => $scopeUnitLabel,
            'scopeStaLabel' => $scopeStaLabel,
            'dateDisplay' => Carbon::parse($dateStr)->locale('en')->isoFormat('dddd, D MMMM YYYY'),
        ])->layout('components.layouts.app', ['title' => 'Daily Attendance']);
    }
}
