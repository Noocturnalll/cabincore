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
use App\Services\Auth\StationScopeService;
use App\Services\JobDesk\StationJobAggregator;
use App\Services\Reporting\ReportingStationStatusService;
use App\Support\DashboardScope;
use App\Support\ScrollPaginator;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

    public const AOC_NONE = 'NONE';

    /** @var array<int, string> */
    private const NON_WORKING_CODES = [
        'OFF', 'C', 'CT', 'CUTI', 'AL', 'LEAVE',
        'S', 'SK', 'SKT', 'SAKIT', 'SICK',
        'A', 'ALPA', 'ALPHA',
        'P00', 'TR', 'TRN', 'TRAINING',
        'SPD', 'ASM', 'ASSESSMENT', 'LIBUR',
    ];

    #[Url(as: 'd')]
    public string $workDate = '';

    #[Url(as: 'sta')]
    public string $stationFilter = '';

    #[Url(as: 'div')]
    public string $divisionFilter = '';

    #[Url(as: 'aoc')]
    public string $aocFilter = '';

    #[Url(as: 'sh')]
    public string $shiftFilter = '';

    #[Url(as: 'q')]
    public string $search = '';

    /** Filter for STA status cards: all | complete | partial | missing | reported */
    public string $stationStatusFilter = 'all';

    public string $detailModalStation = '';

    /** @var array<int, string> */
    public array $notes = [];

    public bool $isWhatsappModalOpen = false;

    public string $whatsappText = '';

    public int $whatsappPendingCount = 0;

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
     * Strict oversight-only gate for the Station Report Status grid & shift reminder modal.
     * Single-station and multi-station Leaders (Leader CBM / Leader AIEC) only input attendance.
     */
    public static function canViewStationStatusOverview(?User $user): bool
    {
        if (! $user || strtolower(trim((string) $user->status)) === 'inactive') {
            return false;
        }

        if ($user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return true;
        }

        $oversightRoles = array_values(array_unique(array_merge(
            RoleHelper::GENERAL_SCOPE_ROLES,
            RoleHelper::KORHUB_ROLES,
            RoleHelper::ALL_PIC,
            RoleHelper::CBM_PIC_ROLES,
            RoleHelper::NATIONAL_ADMIN_ROLES,
            [
                RoleHelper::PIC_CBM_DEVELOPMENT,
                RoleHelper::ADMIN_CGK,
            ]
        )));

        return $user->hasAnyRole($oversightRoles);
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

        $explicit = StationScopeService::resolveExplicitScope($user);
        if ($explicit['explicit']) {
            if ($explicit['stations'] === null) {
                return null;
            }

            return array_values(array_filter(array_map(
                static fn ($s): string => strtoupper(trim((string) $s)),
                $explicit['stations']
            ), static fn (string $s): bool => $s !== '' && $s !== '__NO_STATION__'));
        }

        $allStationRoles = array_values(array_unique(array_merge(
            RoleHelper::GENERAL_SCOPE_ROLES,
            RoleHelper::NATIONAL_ADMIN_ROLES,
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

    /**
     * Resolve strictly locked AOC (JT, ID, IU, DCE) for single-station CGK AIEC Leaders.
     * Checks users.aiec_aoc first and falls back to the leader's Employee DB record (by NIK).
     * Returns null for non-CGK leaders, CBM/Painting leaders, PICs, Korhubs, and central admins.
     */
    public static function allowedAocFor(?User $user): ?string
    {
        if (
            ! $user
            || ! RoleHelper::isSingleStationLeader($user)
            || ! $user->hasRole(RoleHelper::LEADER_AIEC)
        ) {
            return null;
        }

        $allowedStations = self::allowedStationsFor($user);
        $userSta = strtoupper(trim((string) ($user->station ?? '')));
        $isCgk = $userSta === 'CGK' || $allowedStations === ['CGK'];
        if (! $isCgk) {
            return null;
        }

        $fromUser = Employee::normalizeAiecCgkAoc($user->aiec_aoc, 'CGK', 'AIEC');
        if ($fromUser !== null) {
            return $fromUser;
        }

        $userNik = strtoupper(trim((string) ($user->nik ?? '')));
        if ($userNik !== '') {
            $emp = Employee::with('division:id,name')
                ->whereRaw('UPPER(TRIM(nik)) = ?', [$userNik])
                ->first(['id', 'nik', 'station', 'aoc', 'division_id']);

            if ($emp !== null) {
                return Employee::normalizeAiecCgkAoc($emp->aoc, $emp->station, $emp->division?->name);
            }
        }

        return null;
    }

    public static function resolveUnitForEntry(RosterEntry $entry, ?Employee $employee = null): string
    {
        return Employee::canonicalUnitFor($employee?->division?->name, $entry->team);
    }

    /**
     * Resolve the effective working shift for a roster entry, falling back to its backed-up
     * original shift when Daily Attendance temporarily overrode the roster row to S/C/SPD/ASM.
     *
     * @return array{shift: string, shift_code: string, is_overridden: bool}|null
     */
    public static function resolveEffectiveWorkingShift(RosterEntry $entry, ?Collection $shiftCodeMap = null): ?array
    {
        $resolved = self::resolveWorkingShift($entry->shift_code, $entry->shift, $shiftCodeMap);
        if ($resolved !== null) {
            $code = strtoupper(trim((string) ($entry->shift_code ?? '')));

            return [
                'shift' => $resolved,
                'shift_code' => $code !== '' ? $code : $resolved,
                'is_overridden' => false,
            ];
        }

        $origCode = strtoupper(trim((string) ($entry->original_shift_code ?? '')));
        if ($origCode !== '' || trim((string) ($entry->original_shift ?? '')) !== '') {
            $origResolved = self::resolveWorkingShift($entry->original_shift_code, $entry->original_shift, $shiftCodeMap);
            if ($origResolved !== null) {
                return [
                    'shift' => $origResolved,
                    'shift_code' => $origCode !== '' ? $origCode : $origResolved,
                    'is_overridden' => true,
                ];
            }
        }

        return null;
    }

    /**
     * Resolve a working shift bucket (PAGI, SIANG, MALAM) primarily from the roster shift_code
     * using the shift_codes master table before prefix heuristics and stored shift fallback.
     */
    public static function resolveWorkingShift(?string $shiftCode, ?string $storedShift = null, ?Collection $shiftCodeMap = null): ?string
    {
        $code = strtoupper(trim((string) $shiftCode));
        if ($code !== '') {
            if (
                in_array($code, self::NON_WORKING_CODES, true)
                || str_starts_with($code, 'TR')
                || str_starts_with($code, 'SPD')
                || str_starts_with($code, 'ASM')
            ) {
                return null;
            }

            $meta = null;
            if ($shiftCodeMap !== null) {
                $meta = $shiftCodeMap->get($code);
            } else {
                $meta = ShiftCode::query()->where('code', $code)->first(['code', 'shift', 'time_range', 'label']);
            }

            if ($meta !== null) {
                $dbShift = strtoupper(trim((string) ($meta->shift ?? '')));
                if (in_array($dbShift, ['PAGI', 'SIANG', 'MALAM'], true)) {
                    return $dbShift;
                }

                return null;
            }

            if (in_array($code, ['PAGI', 'SIANG', 'MALAM'], true)) {
                return $code;
            }

            if (preg_match('/^P(?:\d|[A-Z]\d)/', $code) === 1 && $code !== 'P00') {
                return 'PAGI';
            }

            if (preg_match('/^S\d/', $code) === 1) {
                return 'SIANG';
            }

            if (preg_match('/^M\d/', $code) === 1) {
                return 'MALAM';
            }
        }

        $stored = strtoupper(trim((string) $storedShift));
        if (in_array($stored, ['PAGI', 'SIANG', 'MALAM'], true)) {
            return $stored;
        }

        return null;
    }

    /**
     * Resolve the shift group scope for a single-station Leader based on their own roster shift_code on the date.
     * Day codes (e.g. P33, P40, S12) scope to Morning - Afternoon (PAGI + SIANG).
     * Night codes (e.g. M11, M21, S66) scope to Night (MALAM).
     *
     * @return array{
     *     scoped: bool,
     *     status: string,
     *     leader_code: ?string,
     *     leader_shift: ?string,
     *     leader_time_range: ?string,
     *     allowed_shifts: array<int, string>|null,
     *     group_label: ?string
     * }
     */
    public static function resolveLeaderShiftScope(?User $user, string $dateStr): array
    {
        if (! $user || ! RoleHelper::isSingleStationLeader($user) || (bool) ($user->attendance_all_shifts ?? false)) {
            return [
                'scoped' => false,
                'status' => 'unrestricted',
                'leader_code' => null,
                'leader_shift' => null,
                'leader_time_range' => null,
                'allowed_shifts' => null,
                'group_label' => null,
            ];
        }

        $entry = null;
        $userNik = trim((string) ($user->nik ?? ''));
        $userSta = strtoupper(trim((string) ($user->station ?? '')));

        if ($userNik !== '') {
            $nikQuery = RosterEntry::query()
                ->whereDate('work_date', $dateStr)
                ->whereRaw('LOWER(TRIM(employee_id)) = ?', [mb_strtolower($userNik)]);

            if ($userSta !== '') {
                $nikQuery->orderByRaw('CASE WHEN UPPER(TRIM(station)) = ? THEN 0 ELSE 1 END', [$userSta]);
            }

            $entry = $nikQuery->first();
        }

        if ($entry === null && trim((string) ($user->name ?? '')) !== '') {
            $allowedStations = self::allowedStationsFor($user);
            $nameQuery = RosterEntry::query()
                ->whereDate('work_date', $dateStr)
                ->whereRaw('LOWER(TRIM(employee_name)) = ?', [mb_strtolower(trim((string) $user->name))]);

            if (is_array($allowedStations) && $allowedStations !== []) {
                $nameQuery->whereIn('station', $allowedStations);
            }

            $entry = $nameQuery->first();
        }

        if ($entry === null) {
            $monthStart = Carbon::parse($dateStr)->startOfMonth()->toDateString();
            $monthEnd = Carbon::parse($dateStr)->endOfMonth()->toDateString();
            $hasMonthlyRoster = false;

            if ($userNik !== '') {
                $hasMonthlyRoster = RosterEntry::query()
                    ->whereDate('work_date', '>=', $monthStart)
                    ->whereDate('work_date', '<=', $monthEnd)
                    ->whereRaw('LOWER(TRIM(employee_id)) = ?', [mb_strtolower($userNik)])
                    ->exists();
            }

            if (! $hasMonthlyRoster && trim((string) ($user->name ?? '')) !== '') {
                $allowedStations = self::allowedStationsFor($user);
                $monthNameQuery = RosterEntry::query()
                    ->whereDate('work_date', '>=', $monthStart)
                    ->whereDate('work_date', '<=', $monthEnd)
                    ->whereRaw('LOWER(TRIM(employee_name)) = ?', [mb_strtolower(trim((string) $user->name))]);

                if (is_array($allowedStations) && $allowedStations !== []) {
                    $monthNameQuery->whereIn('station', $allowedStations);
                }

                $hasMonthlyRoster = $monthNameQuery->exists();
            }

            if ($hasMonthlyRoster) {
                return [
                    'scoped' => true,
                    'status' => 'off_duty',
                    'leader_code' => 'OFF',
                    'leader_shift' => null,
                    'leader_time_range' => null,
                    'allowed_shifts' => [],
                    'group_label' => 'Off Duty',
                ];
            }

            return [
                'scoped' => false,
                'status' => 'not_in_roster',
                'leader_code' => null,
                'leader_shift' => null,
                'leader_time_range' => null,
                'allowed_shifts' => null,
                'group_label' => null,
            ];
        }

        $leaderCodeRaw = strtoupper(trim((string) ($entry->original_shift_code ?: ($entry->shift_code ?? ''))));
        $sc = $leaderCodeRaw !== ''
            ? ShiftCode::query()->where('code', $leaderCodeRaw)->first(['code', 'shift', 'time_range', 'label'])
            : null;
        $scMap = $sc ? collect([strtoupper(trim((string) $sc->code)) => $sc]) : collect();
        $effective = self::resolveEffectiveWorkingShift($entry, $scMap);
        $resolvedShift = $effective['shift'] ?? null;
        $leaderCode = $effective['shift_code'] ?? ($leaderCodeRaw !== '' ? $leaderCodeRaw : strtoupper(trim((string) ($entry->shift ?: '-'))));

        if ($resolvedShift === 'PAGI' || $resolvedShift === 'SIANG') {
            return [
                'scoped' => true,
                'status' => 'working_day',
                'leader_code' => $leaderCode,
                'leader_shift' => $resolvedShift,
                'leader_time_range' => $sc?->time_range,
                'allowed_shifts' => ['PAGI', 'SIANG'],
                'group_label' => 'Morning - Afternoon',
            ];
        }

        if ($resolvedShift === 'MALAM') {
            return [
                'scoped' => true,
                'status' => 'working_night',
                'leader_code' => $leaderCode,
                'leader_shift' => 'MALAM',
                'leader_time_range' => $sc?->time_range,
                'allowed_shifts' => ['MALAM'],
                'group_label' => 'Night',
            ];
        }

        return [
            'scoped' => true,
            'status' => 'off_duty',
            'leader_code' => $leaderCode,
            'leader_shift' => null,
            'leader_time_range' => null,
            'allowed_shifts' => [],
            'group_label' => 'Off Duty',
        ];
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

        $lockedAoc = self::allowedAocFor($user);
        if ($lockedAoc !== null) {
            $this->aocFilter = $lockedAoc;
        } elseif ($this->aocFilter !== '' && ! self::isValidAocFilter(strtoupper(trim($this->aocFilter)))) {
            $this->aocFilter = '';
        }
    }

    private static function isValidAocFilter(string $value): bool
    {
        return in_array($value, array_merge(Employee::AIEC_CGK_AOCS, [self::AOC_NONE]), true);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function matchesAocFilterRow(array $row, string $effectiveAoc): bool
    {
        if ($effectiveAoc === '') {
            return true;
        }

        if (($row['station'] ?? '') !== 'CGK' || ($row['unit'] ?? '') !== 'aiec') {
            return false;
        }

        $rowAoc = strtoupper(trim((string) ($row['aoc'] ?? '')));
        if ($effectiveAoc === self::AOC_NONE) {
            return ! in_array($rowAoc, Employee::AIEC_CGK_AOCS, true);
        }

        return $rowAoc === $effectiveAoc;
    }

    public function updatedWorkDate(): void
    {
        $this->workDate = $this->normalizeDate($this->workDate);
        $this->shiftFilter = '';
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

    public function updatedAocFilter(): void
    {
        $lockedAoc = self::allowedAocFor(auth()->user());
        if ($lockedAoc !== null) {
            $this->aocFilter = $lockedAoc;
        } else {
            $clean = strtoupper(trim($this->aocFilter));
            $this->aocFilter = self::isValidAocFilter($clean) ? $clean : '';
        }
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

        [$entry, $unit, $dateStr, $employee, $canonicalStation, $effective] = $this->authorizeEntry($rosterEntryId, $user);

        $meta = self::STATUS_OPTIONS[$code];
        $shiftCodeMeta = ShiftCode::query()->where('code', $effective['shift_code'])->first(['time_range']);
        $scheduledStart = $this->extractScheduledStart($shiftCodeMeta?->time_range);
        $nikKey = strtoupper(trim((string) $employee->nik));

        $existing = AttendanceRecord::query()
            ->whereRaw('UPPER(TRIM(employee_nik)) = ?', [$nikKey])
            ->whereDate('work_date', $dateStr)
            ->first();

        $enteredNote = trim((string) ($this->notes[$rosterEntryId] ?? ''));
        $noteValue = $enteredNote !== ''
            ? $enteredNote
            : ($existing?->notes ?: "Recorded by {$user->name} ({$meta['full']})");

        $payload = [
            'employee_name' => $employee->name,
            'station' => $canonicalStation,
            'status_code' => $code,
            'status_group' => $meta['group'],
            'scheduled_start' => $scheduledStart,
            'source' => 'LEADER_CHECKIN',
            'notes' => $noteValue,
        ];

        DB::transaction(function () use ($existing, $payload, $employee, $dateStr, $entry, $canonicalStation, $code, $noteValue, $effective): void {
            if ($existing) {
                $existing->update($payload);
            } else {
                AttendanceRecord::query()->create(array_merge($payload, [
                    'employee_nik' => $employee->nik,
                    'work_date' => $dateStr,
                ]));
            }

            $this->syncAttendanceToRoster(
                $entry,
                $employee,
                $canonicalStation,
                $code,
                $noteValue,
                $effective['shift_code'],
                $effective['shift']
            );
        });

        $this->notes[$rosterEntryId] = $noteValue;

        $this->dispatch('notify', icon: 'success', title: "{$employee->name} marked {$code} ({$meta['full']}).");
    }

    public function toggleAttendance(int $rosterEntryId, string $code): void
    {
        $user = auth()->user();
        abort_unless(self::canAccess($user), 403);

        $code = strtoupper(trim($code));
        abort_unless(array_key_exists($code, self::STATUS_OPTIONS), 422, 'Invalid attendance status.');

        [$entry, $unit, $dateStr, $employee] = $this->authorizeEntry($rosterEntryId, $user);
        $nikKey = strtoupper(trim((string) $employee->nik));

        $existing = AttendanceRecord::query()
            ->whereRaw('UPPER(TRIM(employee_nik)) = ?', [$nikKey])
            ->whereDate('work_date', $dateStr)
            ->first();

        if ($existing !== null && strtoupper(trim((string) $existing->status_code)) === $code) {
            $this->clearAttendance($rosterEntryId);

            return;
        }

        $this->setAttendance($rosterEntryId, $code);
    }

    public function clearAttendance(int $rosterEntryId): void
    {
        $user = auth()->user();
        abort_unless(self::canAccess($user), 403);

        [$entry, $unit, $dateStr, $employee, $canonicalStation] = $this->authorizeEntry($rosterEntryId, $user);
        $nikKey = strtoupper(trim((string) $employee->nik));

        $deleted = DB::transaction(function () use ($nikKey, $dateStr, $entry, $employee, $canonicalStation): int {
            $count = AttendanceRecord::query()
                ->whereRaw('UPPER(TRIM(employee_nik)) = ?', [$nikKey])
                ->whereDate('work_date', $dateStr)
                ->delete();

            $this->syncAttendanceToRoster($entry, $employee, $canonicalStation, null, null);

            return $count;
        });

        $this->notes[$rosterEntryId] = '';

        if ($deleted > 0) {
            $this->dispatch('notify', icon: 'info', title: "{$employee->name} attendance unchecked.");
        } else {
            $this->dispatch('notify', icon: 'info', title: "{$employee->name} has no attendance recorded.");
        }
    }

    public function clearVisibleAttendance(): void
    {
        $user = auth()->user();
        abort_unless(self::canAccess($user), 403);

        $dateStr = $this->normalizeDate($this->workDate);
        $visibleRows = $this->buildRows($user, $dateStr);

        $rowsToClear = $visibleRows->filter(static fn (array $row): bool => $row['status_code'] !== '');
        if ($rowsToClear->isEmpty()) {
            $this->dispatch('notify', icon: 'info', title: 'No recorded attendance in the current filter to uncheck.');

            return;
        }

        $niksToClear = $rowsToClear
            ->pluck('nik')
            ->map(static fn ($nik): string => strtoupper(trim((string) $nik)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $cleared = DB::transaction(function () use ($dateStr, $niksToClear, $rowsToClear): int {
            $placeholders = implode(', ', array_fill(0, count($niksToClear), '?'));
            $count = AttendanceRecord::query()
                ->whereDate('work_date', $dateStr)
                ->whereRaw("UPPER(TRIM(employee_nik)) IN ({$placeholders})", $niksToClear)
                ->delete();

            foreach ($rowsToClear as $row) {
                $this->syncAttendanceToRoster(
                    $row['entry'],
                    $row['employee'],
                    $row['station'],
                    null,
                    null
                );
            }

            return $count;
        });

        foreach ($rowsToClear as $row) {
            $this->notes[$row['id']] = '';
        }

        $this->dispatch('notify', icon: 'info', title: "{$cleared} staff attendance unchecked.");
    }

    public function saveNote(int $rosterEntryId): void
    {
        $user = auth()->user();
        abort_unless(self::canAccess($user), 403);

        [$entry, $unit, $dateStr, $employee] = $this->authorizeEntry($rosterEntryId, $user);
        $nikKey = strtoupper(trim((string) $employee->nik));

        $existing = AttendanceRecord::query()
            ->whereRaw('UPPER(TRIM(employee_nik)) = ?', [$nikKey])
            ->whereDate('work_date', $dateStr)
            ->first();

        if (! $existing) {
            $this->dispatch('notify', icon: 'warning', title: 'Select an attendance status (H/S/SPD/ASM/C) before saving notes.');

            return;
        }

        $note = trim((string) ($this->notes[$rosterEntryId] ?? ''));
        $noteValue = $note !== '' ? $note : null;

        DB::transaction(function () use ($existing, $entry, $noteValue): void {
            $existing->update(['notes' => $noteValue]);
            $entry->update(['notes' => $noteValue]);
        });

        $this->dispatch('notify', icon: 'success', title: "Notes saved for {$employee->name}.");
    }

    public function markVisiblePresent(): void
    {
        $user = auth()->user();
        abort_unless(self::canAccess($user), 403);

        $dateStr = $this->normalizeDate($this->workDate);
        $visibleRows = $this->buildRows($user, $dateStr);
        $marked = 0;

        DB::transaction(function () use ($visibleRows, $dateStr, $user, &$marked): void {
            foreach ($visibleRows as $row) {
                if ($row['status_code'] !== '') {
                    continue;
                }

                /** @var RosterEntry $entry */
                $entry = $row['entry'];
                /** @var Employee $employee */
                $employee = $row['employee'];
                $scheduledStart = $this->extractScheduledStart($row['time_range']);

                AttendanceRecord::query()->create([
                    'employee_nik' => $employee->nik,
                    'employee_name' => $employee->name,
                    'station' => $row['station'],
                    'work_date' => $dateStr,
                    'status_code' => 'H',
                    'status_group' => 'hadir',
                    'scheduled_start' => $scheduledStart,
                    'source' => 'LEADER_CHECKIN',
                    'notes' => "Bulk marked Present by {$user->name}",
                ]);

                $this->syncAttendanceToRoster(
                    $entry,
                    $employee,
                    $row['station'],
                    'H',
                    null,
                    $row['shift_code'],
                    $row['shift']
                );
                $marked++;
            }
        });

        if ($marked > 0) {
            $this->dispatch('notify', icon: 'success', title: "{$marked} unmarked staff marked Present (H).");
        } else {
            $this->dispatch('notify', icon: 'info', title: 'All staff in the current filter already have an attendance status.');
        }
    }

    /**
     * Posts Daily Attendance state and canonical Employee DB fields back onto the corresponding RosterEntry.
     * Backs up original working shift when overriding to S/C/SPD/ASM and restores it on H or uncheck.
     */
    private function syncAttendanceToRoster(
        RosterEntry $entry,
        Employee $employee,
        string $canonicalStation,
        ?string $statusCode,
        ?string $noteValue,
        ?string $effectiveShiftCode = null,
        ?string $effectiveShift = null
    ): void {
        $updates = [
            'employee_name' => $employee->name,
            'team' => $employee->canonicalTeam() ?? $entry->team,
            'position' => $employee->position?->name ?: ($employee->job_title ?: $entry->position),
            'aoc' => Employee::normalizeAiecCgkAoc($employee->aoc, $canonicalStation, $employee->division?->name),
        ];

        if (strtoupper(trim((string) $entry->station)) !== $canonicalStation) {
            $conflict = DB::table('roster_entries')
                ->where('id', '!=', $entry->id)
                ->whereDate('work_date', $entry->work_date->toDateString())
                ->whereRaw('UPPER(TRIM(station)) = ?', [$canonicalStation])
                ->whereRaw('UPPER(TRIM(employee_id)) = ?', [strtoupper(trim((string) $entry->employee_id))])
                ->exists();
            if (! $conflict) {
                $updates['station'] = $canonicalStation;
            }
        }

        $hasBackup = $entry->original_shift_code !== null && trim((string) $entry->original_shift_code) !== '';

        if ($statusCode !== null && in_array($statusCode, ['S', 'C', 'SPD', 'ASM'], true)) {
            if (! $hasBackup) {
                $origCode = $effectiveShiftCode ?: strtoupper(trim((string) $entry->shift_code));
                $origShift = $effectiveShift ?: self::resolveWorkingShift($entry->shift_code, $entry->shift);
                $updates['original_shift_code'] = $origCode !== '' ? $origCode : null;
                $updates['original_shift'] = $origShift;
            }
            $updates['shift_code'] = $statusCode;
            $updates['shift'] = null;
            $updates['notes'] = $noteValue;
        } elseif ($statusCode === 'H') {
            if ($hasBackup) {
                $updates['shift_code'] = $entry->original_shift_code;
                $updates['shift'] = $entry->original_shift;
                $updates['original_shift_code'] = null;
                $updates['original_shift'] = null;
            }
            if ($noteValue !== null && ! str_starts_with($noteValue, 'Recorded by ') && ! str_starts_with($noteValue, 'Bulk marked Present by ')) {
                $updates['notes'] = $noteValue;
            } elseif ($hasBackup) {
                $updates['notes'] = null;
            }
        } elseif ($statusCode === null) {
            if ($hasBackup) {
                $updates['shift_code'] = $entry->original_shift_code;
                $updates['shift'] = $entry->original_shift;
                $updates['original_shift_code'] = null;
                $updates['original_shift'] = null;
                $updates['notes'] = null;
            }
        }

        $entry->update($updates);
    }

    public function resetFilters(): void
    {
        $user = auth()->user();
        $allowedStations = self::allowedStationsFor($user);
        $this->stationFilter = (is_array($allowedStations) && count($allowedStations) === 1)
            ? $allowedStations[0]
            : '';
        $this->divisionFilter = count($allowedDivisions = self::allowedDivisionsFor($user)) === 1
            ? $allowedDivisions[0]
            : '';
        $this->aocFilter = self::allowedAocFor($user) ?? '';
        $this->shiftFilter = '';
        $this->search = '';
        $this->stationStatusFilter = 'all';
        $this->detailModalStation = '';
        $this->resetPage();
    }

    public function openWhatsappModal(): void
    {
        abort_unless(self::canAccess(auth()->user()), 403);

        $this->whatsappText = $this->buildWhatsappReport();
        $this->isWhatsappModalOpen = true;
    }

    public function closeWhatsappModal(): void
    {
        $this->isWhatsappModalOpen = false;
    }

    public function buildWhatsappReport(): string
    {
        $user = auth()->user();
        abort_unless(self::canAccess($user), 403);

        $dateStr = $this->normalizeDate($this->workDate);
        $leaderShiftScope = self::resolveLeaderShiftScope($user, $dateStr);
        $rows = $this->buildRows($user, $dateStr, $leaderShiftScope);
        $allowedStations = self::allowedStationsFor($user);
        $allowedDivisions = self::allowedDivisionsFor($user);

        $this->whatsappPendingCount = $rows->where('status_code', '')->count();

        if ($this->shiftFilter === 'PAGI') {
            $greeting = 'Selamat Pagi,';
        } elseif ($this->shiftFilter === 'SIANG') {
            $greeting = 'Selamat Siang,';
        } elseif ($this->shiftFilter === 'MALAM' || ($leaderShiftScope['status'] ?? '') === 'working_night') {
            $greeting = 'Selamat Malam,';
        } else {
            $hour = (int) now('Asia/Jakarta')->hour;
            $greeting = match (true) {
                $hour >= 4 && $hour <= 10 => 'Selamat Pagi,',
                $hour >= 11 && $hour <= 14 => 'Selamat Siang,',
                $hour >= 15 && $hour <= 17 => 'Selamat Sore,',
                default => 'Selamat Malam,',
            };
        }

        $dateLabel = Carbon::parse($dateStr)->locale('id')->translatedFormat('l, d F Y');

        $presentDay = $rows
            ->filter(static fn (array $r): bool => $r['status_code'] === 'H' && in_array($r['shift'], ['PAGI', 'SIANG'], true))
            ->values();
        $presentNight = $rows
            ->filter(static fn (array $r): bool => $r['status_code'] === 'H' && $r['shift'] === 'MALAM')
            ->values();
        $absentRows = $rows
            ->filter(static fn (array $r): bool => in_array($r['status_code'], ['S', 'SPD', 'ASM', 'C'], true))
            ->values();

        $reasonLabels = [
            'S' => 'Sakit',
            'SPD' => 'SPD',
            'ASM' => 'Assessment',
            'C' => 'Cuti',
        ];

        $lines = [
            $greeting,
            $dateLabel,
            '',
        ];

        if ($presentDay->isNotEmpty() || $presentNight->isEmpty()) {
            $lines[] = 'Day Shift';
            if ($presentDay->isEmpty()) {
                $lines[] = '-';
            } else {
                foreach ($presentDay as $idx => $row) {
                    $lines[] = ($idx + 1).'. '.trim((string) $row['name']).' / '.trim((string) $row['nik']);
                }
            }
            $lines[] = '';
        }

        if ($presentNight->isNotEmpty()) {
            $lines[] = 'Night Shift';
            foreach ($presentNight as $idx => $row) {
                $lines[] = ($idx + 1).'. '.trim((string) $row['name']).' / '.trim((string) $row['nik']);
            }
            $lines[] = '';
        }

        $lines[] = 'Tidak Hadir :';
        if ($absentRows->isEmpty()) {
            $lines[] = '-';
        } else {
            foreach ($absentRows as $idx => $row) {
                $reason = $reasonLabels[$row['status_code']] ?? $row['status_code'];
                $note = trim((string) ($row['notes'] ?? ''));
                if ($note !== '' && ! str_starts_with($note, 'Bulk marked Present by')) {
                    $reason .= ' - '.$note;
                }
                $lines[] = ($idx + 1).'. '.trim((string) $row['name']).' / '.trim((string) $row['nik']).' / '.$reason;
            }
        }

        $lines[] = '';

        if ($this->divisionFilter !== '') {
            $divLabel = self::DIVISION_LABELS[$this->divisionFilter] ?? strtoupper($this->divisionFilter);
        } else {
            $unitLabels = $rows->pluck('unit_label')->map(static fn ($v) => trim((string) $v))->filter()->unique()->values();
            if ($unitLabels->isNotEmpty()) {
                $divLabel = $unitLabels->implode(' / ');
            } else {
                $divLabel = implode(' / ', array_map(static fn (string $d): string => self::DIVISION_LABELS[$d] ?? strtoupper($d), $allowedDivisions));
            }
        }

        $selectedSta = strtoupper(trim($this->stationFilter));
        if ($selectedSta !== '') {
            $staLabel = $selectedSta;
        } else {
            $rowStations = $rows->pluck('station')->map(static fn ($v) => strtoupper(trim((string) $v)))->filter()->unique()->values();
            if ($rowStations->count() >= 1 && $rowStations->count() <= 3) {
                $staLabel = $rowStations->implode('/');
            } elseif ($rowStations->count() > 3) {
                $staLabel = 'ALL STA';
            } elseif (is_array($allowedStations) && count($allowedStations) === 1) {
                $staLabel = $allowedStations[0];
            } else {
                $staLabel = 'ALL STA';
            }
        }

        $lines[] = 'Terimakasih';
        $activeAoc = self::allowedAocFor($user) ?? strtoupper(trim($this->aocFilter));
        $footer = trim($divLabel.' '.$staLabel);
        if ($activeAoc !== '' && in_array($activeAoc, Employee::AIEC_CGK_AOCS, true)) {
            $footer .= ' - '.$activeAoc;
        }
        $lines[] = $footer;

        return implode("\n", $lines);
    }

    /**
     * @return array{0: RosterEntry, 1: string, 2: string, 3: Employee, 4: string, 5: array{shift: string, shift_code: string, is_overridden: bool}}
     */
    private function authorizeEntry(int $rosterEntryId, User $user): array
    {
        $dateStr = $this->normalizeDate($this->workDate);
        $entry = RosterEntry::query()->findOrFail($rosterEntryId);

        abort_unless($entry->work_date->toDateString() === $dateStr, 403, 'Roster entry does not match the active date.');

        $effective = self::resolveEffectiveWorkingShift($entry);
        abort_unless($effective !== null, 422, 'Only staff scheduled to work can be recorded.');

        $nikKey = strtoupper(trim((string) $entry->employee_id));
        $employee = Employee::with(['division:id,name', 'position:id,name'])
            ->whereRaw('UPPER(TRIM(nik)) = ?', [$nikKey])
            ->first();
        abort_unless($employee !== null && ! $employee->isSeparatedOn($dateStr), 422, 'Employee is not active in the Employee Database.');

        $canonicalStation = strtoupper(trim((string) ($employee->station ?: $entry->station)));
        $allowedStations = self::allowedStationsFor($user);
        if (is_array($allowedStations) && ! in_array($canonicalStation, $allowedStations, true)) {
            abort(403, 'You do not have access to this employee station.');
        }

        $leaderScope = self::resolveLeaderShiftScope($user, $dateStr);
        if (is_array($leaderScope['allowed_shifts']) && ! in_array($effective['shift'], $leaderScope['allowed_shifts'], true)) {
            abort(403, 'This employee is outside your scheduled shift on this date.');
        }

        $unit = self::resolveUnitForEntry($entry, $employee);
        $allowedDivisions = self::allowedDivisionsFor($user);
        if (! in_array($unit, $allowedDivisions, true)) {
            abort(403, 'You do not have access to this employee unit.');
        }

        $lockedAoc = self::allowedAocFor($user);
        if ($lockedAoc !== null) {
            $employeeAoc = Employee::normalizeAiecCgkAoc($employee->aoc, $canonicalStation, $employee->division?->name);
            if ($employeeAoc !== $lockedAoc) {
                abort(403, "You can only record attendance for AIEC CGK AOC {$lockedAoc} staff.");
            }
        }

        return [$entry, $unit, $dateStr, $employee, $canonicalStation, $effective];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function buildRows(
        User $user,
        string $dateStr,
        ?array $leaderScope = null,
        bool $ignoreStationFilter = false,
        bool $ignoreSearch = false,
        bool $ignoreViewFilters = false
    ): Collection {
        $allowedStations = self::allowedStationsFor($user);
        $allowedDivisions = self::allowedDivisionsFor($user);
        $leaderScope ??= self::resolveLeaderShiftScope($user, $dateStr);

        if (is_array($allowedStations) && $allowedStations === []) {
            return collect();
        }

        if (is_array($leaderScope['allowed_shifts']) && $leaderScope['allowed_shifts'] === []) {
            return collect();
        }

        $selectedSta = strtoupper(trim($this->stationFilter));
        if (! $ignoreStationFilter && $selectedSta !== '' && is_array($allowedStations) && ! in_array($selectedSta, $allowedStations, true)) {
            return collect();
        }

        $nonWorkingPlaceholders = implode(', ', array_fill(0, count(self::NON_WORKING_CODES), '?'));
        $entries = RosterEntry::query()
            ->whereDate('work_date', $dateStr)
            ->where(static function ($q) use ($nonWorkingPlaceholders): void {
                $q->where(static function ($sq): void {
                    $sq->whereNotNull('shift')
                        ->whereRaw("TRIM(COALESCE(shift, '')) != ''");
                })->orWhere(static function ($sq) use ($nonWorkingPlaceholders): void {
                    $sq->whereNotNull('shift_code')
                        ->whereRaw("TRIM(COALESCE(shift_code, '')) != ''")
                        ->whereRaw("UPPER(TRIM(shift_code)) NOT IN ({$nonWorkingPlaceholders})", self::NON_WORKING_CODES);
                })->orWhere(static function ($sq): void {
                    $sq->whereNotNull('original_shift_code')
                        ->whereRaw("TRIM(COALESCE(original_shift_code, '')) != ''");
                });
            })
            ->orderBy('station')
            ->orderBy('employee_name')
            ->get();

        if ($entries->isEmpty()) {
            return collect();
        }

        $niks = $entries->pluck('employee_id')
            ->map(static fn ($nik): string => strtoupper(trim((string) $nik)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $employees = collect();
        foreach (array_chunk($niks, 400) as $chunk) {
            $placeholders = implode(', ', array_fill(0, count($chunk), '?'));
            Employee::with(['division:id,name', 'position:id,name'])
                ->whereRaw("UPPER(TRIM(nik)) IN ({$placeholders})", $chunk)
                ->get(['id', 'nik', 'name', 'station', 'aoc', 'division_id', 'position_id', 'job_title', 'status', 'resign_date'])
                ->each(function (Employee $e) use (&$employees): void {
                    $key = strtoupper(trim((string) $e->nik));
                    if ($key !== '') {
                        $employees->put($key, $e);
                    }
                });
        }

        $allShiftCodes = $entries->pluck('shift_code')
            ->merge($entries->pluck('original_shift_code'))
            ->filter()
            ->map(static fn ($c): string => strtoupper(trim((string) $c)))
            ->unique()
            ->values()
            ->all();

        $shiftCodes = $allShiftCodes !== []
            ? ShiftCode::query()
                ->whereIn('code', $allShiftCodes)
                ->get(['code', 'shift', 'time_range', 'label'])
                ->keyBy(static fn (ShiftCode $s): string => strtoupper(trim((string) $s->code)))
            : collect();

        $records = collect();
        foreach (array_chunk($niks, 400) as $chunk) {
            $placeholders = implode(', ', array_fill(0, count($chunk), '?'));
            AttendanceRecord::query()
                ->whereDate('work_date', $dateStr)
                ->whereRaw("UPPER(TRIM(employee_nik)) IN ({$placeholders})", $chunk)
                ->get()
                ->each(function (AttendanceRecord $r) use (&$records): void {
                    $key = strtoupper(trim((string) $r->employee_nik));
                    if ($key !== '') {
                        $records->put($key, $r);
                    }
                });
        }

        $selectedDiv = $ignoreViewFilters ? '' : strtolower(trim($this->divisionFilter));
        $selectedShift = $ignoreViewFilters ? '' : strtoupper(trim($this->shiftFilter));
        $lockedAoc = self::allowedAocFor($user);
        $effectiveAoc = $lockedAoc ?? ($ignoreViewFilters ? '' : strtoupper(trim($this->aocFilter)));
        if ($effectiveAoc !== '' && ! self::isValidAocFilter($effectiveAoc)) {
            $effectiveAoc = '';
        }
        $searchLower = ($ignoreSearch || $ignoreViewFilters) ? '' : mb_strtolower(trim($this->search));
        $allowedShifts = $leaderScope['allowed_shifts'];

        return $entries->map(function (RosterEntry $entry) use ($employees, $shiftCodes, $records, $dateStr): ?array {
            $effective = self::resolveEffectiveWorkingShift($entry, $shiftCodes);
            if ($effective === null) {
                return null;
            }

            $nikKey = strtoupper(trim((string) $entry->employee_id));
            /** @var Employee|null $employee */
            $employee = $employees->get($nikKey);
            if ($employee === null || $employee->isSeparatedOn($dateStr)) {
                return null;
            }

            $canonicalStation = strtoupper(trim((string) ($employee->station ?: $entry->station)));
            $unit = self::resolveUnitForEntry($entry, $employee);
            $codeKey = $effective['shift_code'];
            $scMeta = $shiftCodes->get($codeKey);
            $rec = $records->get($nikKey);
            $statusCode = strtoupper(trim((string) ($rec?->status_code ?? '')));
            if (! array_key_exists($statusCode, self::STATUS_OPTIONS)) {
                $statusCode = '';
            }
            $canonicalAoc = Employee::normalizeAiecCgkAoc($employee->aoc, $canonicalStation, $employee->division?->name);

            return [
                'id' => (int) $entry->id,
                'entry' => $entry,
                'employee' => $employee,
                'nik' => (string) $employee->nik,
                'name' => (string) $employee->name,
                'position' => (string) ($employee->position?->name ?: ($employee->job_title ?: ($entry->position ?: '-'))),
                'station' => $canonicalStation,
                'team' => (string) ($employee->canonicalTeam() ?? strtoupper(trim((string) ($entry->team ?? '')))),
                'aoc' => $canonicalAoc,
                'unit' => $unit,
                'unit_label' => self::DIVISION_LABELS[$unit] ?? strtoupper($unit),
                'shift' => $effective['shift'],
                'shift_code' => $codeKey !== '' ? $codeKey : '-',
                'time_range' => (string) ($scMeta?->time_range ?? ''),
                'status_code' => $statusCode,
                'notes' => (string) ($rec?->notes ?? ''),
                'source' => (string) ($rec?->source ?? ''),
            ];
        })->filter()->filter(function (array $row) use ($allowedStations, $selectedSta, $ignoreStationFilter, $ignoreViewFilters, $allowedDivisions, $allowedShifts, $selectedDiv, $selectedShift, $effectiveAoc, $searchLower): bool {
            if (is_array($allowedStations) && ! in_array($row['station'], $allowedStations, true)) {
                return false;
            }
            if (! $ignoreStationFilter && ! $ignoreViewFilters && $selectedSta !== '' && $row['station'] !== $selectedSta) {
                return false;
            }
            if (! in_array($row['unit'], $allowedDivisions, true)) {
                return false;
            }
            if (! self::matchesAocFilterRow($row, $effectiveAoc)) {
                return false;
            }
            if (is_array($allowedShifts) && ! in_array($row['shift'], $allowedShifts, true)) {
                return false;
            }
            if ($selectedDiv !== '' && $row['unit'] !== $selectedDiv) {
                return false;
            }
            if ($selectedShift === 'DAY' && ! in_array($row['shift'], ['PAGI', 'SIANG'], true)) {
                return false;
            }
            if (in_array($selectedShift, ['PAGI', 'SIANG', 'MALAM'], true) && $row['shift'] !== $selectedShift) {
                return false;
            }
            if ($searchLower !== '') {
                $haystack = mb_strtolower("{$row['name']} {$row['nik']} {$row['shift_code']} {$row['position']} {$row['station']} {$row['aoc']}");
                if (! str_contains($haystack, $searchLower)) {
                    return false;
                }
            }

            return true;
        })->sortBy(static function (array $row): string {
            $shiftOrder = match ($row['shift']) {
                'PAGI' => '1',
                'SIANG' => '2',
                'MALAM' => '3',
                default => '9',
            };

            return $row['station'].'|'.$shiftOrder.'|'.$row['name'];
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

    public function setStationStatusFilter(string $filter): void
    {
        abort_unless(self::canViewStationStatusOverview(auth()->user()), 403);

        $this->stationStatusFilter = in_array($filter, ['all', 'complete', 'partial', 'missing', 'reported'], true) ? $filter : 'all';
    }

    public function openStationDetailModal(string $station): void
    {
        $user = auth()->user();
        abort_unless(self::canViewStationStatusOverview($user), 403);

        $sta = strtoupper(trim($station));
        $allowedStations = self::allowedStationsFor($user);
        if ($sta === '' || (is_array($allowedStations) && ! in_array($sta, $allowedStations, true))) {
            abort(403);
        }

        $this->detailModalStation = $sta;
    }

    public function closeStationDetailModal(): void
    {
        $this->detailModalStation = '';
    }

    public function applyStationModalFilter(string $station, ?string $unit = null, ?string $shift = null, ?string $aoc = null): void
    {
        $user = auth()->user();
        abort_unless(self::canViewStationStatusOverview($user), 403);

        $sta = strtoupper(trim($station));
        $allowedStations = self::allowedStationsFor($user);
        $allowedDivisions = self::allowedDivisionsFor($user);
        $lockedAoc = self::allowedAocFor($user);

        if ($sta !== '' && (is_array($allowedStations) && ! in_array($sta, $allowedStations, true))) {
            abort(403);
        }

        $this->stationFilter = $sta;

        $unitClean = strtolower(trim((string) ($unit ?? '')));
        if ($unitClean !== '' && in_array($unitClean, $allowedDivisions, true)) {
            $this->divisionFilter = $unitClean;
        } elseif ($unit === null || $unit === '') {
            $this->divisionFilter = count($allowedDivisions) === 1 ? $allowedDivisions[0] : '';
        }

        $shiftClean = strtoupper(trim((string) ($shift ?? '')));
        $this->shiftFilter = in_array($shiftClean, ['', 'DAY', 'PAGI', 'SIANG', 'MALAM'], true) ? $shiftClean : '';

        if ($lockedAoc !== null) {
            $this->aocFilter = $lockedAoc;
        } elseif ($sta === 'CGK' && $unitClean === 'aiec') {
            $aocClean = strtoupper(trim((string) ($aoc ?? '')));
            $this->aocFilter = self::isValidAocFilter($aocClean) ? $aocClean : '';
        } else {
            $this->aocFilter = '';
        }

        $this->search = '';
        $this->detailModalStation = '';
        $this->resetPage();
        $this->dispatch('la-scroll-to-table');
    }

    public function selectStationCard(string $station): void
    {
        $sta = strtoupper(trim($station));
        $allowedStations = self::allowedStationsFor(auth()->user());

        if ($this->stationFilter === $sta) {
            if ($allowedStations === null || count($allowedStations) > 1) {
                $this->stationFilter = '';
            }
            $this->resetPage();

            return;
        }

        if ($allowedStations === null || in_array($sta, $allowedStations, true)) {
            $this->stationFilter = $sta;
        }
        $this->resetPage();
    }

    /**
     * Build oversight per-station white cards with per-unit status dots (complete/partial/missing)
     * and 2-shift (+ AIEC CGK AOC × shift) breakdown for warning modal & WhatsApp reminder.
     *
     * @param  Collection<int, array<string, mixed>>  $oversightRows
     * @param  array<int, string>|null  $allowedStations
     * @param  array<int, string>  $allowedDivisions
     * @return array<string, mixed>
     */
    private function buildStationStatusData(Collection $oversightRows, ?array $allowedStations, array $allowedDivisions, string $dateStr): array
    {
        $unitOrder = array_values(array_intersect(['cbm', 'aiec', 'painting'], $allowedDivisions));
        if ($unitOrder === []) {
            $unitOrder = $allowedDivisions;
        }

        $statusService = app(ReportingStationStatusService::class);
        $stationMeta = [];

        foreach ($unitOrder as $div) {
            foreach ($statusService->stationsWithManpower($div, $allowedStations) as $sta) {
                $code = strtoupper(trim((string) $sta['code']));
                if ($code === '') {
                    continue;
                }
                if (! isset($stationMeta[$code])) {
                    $stationMeta[$code] = [
                        'code' => $code,
                        'name' => trim((string) ($sta['name'] ?? '')) ?: $code,
                        'mp_count' => (int) ($sta['mp_count'] ?? 0),
                        'configured_units' => [$div => true],
                    ];
                } else {
                    $stationMeta[$code]['mp_count'] += (int) ($sta['mp_count'] ?? 0);
                    $stationMeta[$code]['configured_units'][$div] = true;
                    if ($stationMeta[$code]['name'] === $code && trim((string) ($sta['name'] ?? '')) !== '') {
                        $stationMeta[$code]['name'] = trim((string) $sta['name']);
                    }
                }
            }
        }

        foreach ($oversightRows as $row) {
            $code = strtoupper(trim((string) ($row['station'] ?? '')));
            $unitKey = strtolower(trim((string) ($row['unit'] ?? '')));
            if ($code === '') {
                continue;
            }
            if (is_array($allowedStations) && ! in_array($code, $allowedStations, true)) {
                continue;
            }
            if (! isset($stationMeta[$code])) {
                $stationMeta[$code] = [
                    'code' => $code,
                    'name' => $code,
                    'mp_count' => 0,
                    'configured_units' => [],
                ];
            }
            if ($unitKey !== '' && in_array($unitKey, $unitOrder, true)) {
                $stationMeta[$code]['configured_units'][$unitKey] = true;
            }
        }

        $rowsByStation = $oversightRows->groupBy(static fn (array $r): string => strtoupper(trim((string) ($r['station'] ?? ''))));
        $shiftDefs = [
            'DAY' => [
                'label' => 'Shift 1 · Day (Pagi–Siang)',
                'short' => 'Day (Pagi–Siang)',
                'matches' => static fn (array $r): bool => in_array($r['shift'], ['PAGI', 'SIANG'], true),
            ],
            'MALAM' => [
                'label' => 'Shift 2 · Night (Malam)',
                'short' => 'Night (Malam)',
                'matches' => static fn (array $r): bool => $r['shift'] === 'MALAM',
            ],
        ];
        $dateLabelId = Carbon::parse($dateStr)->locale('id')->translatedFormat('l, d F Y');

        $stations = [];
        $completeCount = 0;
        $partialCount = 0;
        $missingCount = 0;

        foreach ($stationMeta as $code => $meta) {
            $staRows = $rowsByStation->get($code, collect());
            $scheduled = $staRows->count();
            $recorded = $staRows->where('status_code', '!=', '')->count();
            $pending = $scheduled - $recorded;

            $overallStatus = match (true) {
                $scheduled > 0 && $pending === 0 => 'complete',
                $scheduled > 0 && $recorded > 0 && $pending > 0 => 'partial',
                default => 'missing',
            };

            if ($overallStatus === 'complete') {
                $completeCount++;
            } elseif ($overallStatus === 'partial') {
                $partialCount++;
            } else {
                $missingCount++;
            }

            $units = [];
            $pendingSlots = [];
            $hasAocBreakdown = false;

            foreach ($unitOrder as $div) {
                $unitRows = $staRows->where('unit', $div)->values();
                if (! isset($meta['configured_units'][$div]) && $unitRows->isEmpty()) {
                    continue;
                }

                $unitLabel = self::DIVISION_LABELS[$div] ?? strtoupper($div);
                $uScheduled = $unitRows->count();
                $uRecorded = $unitRows->where('status_code', '!=', '')->count();
                $uPending = $uScheduled - $uRecorded;

                $uStatus = match (true) {
                    $uScheduled === 0 => 'no_roster',
                    $uPending === 0 => 'complete',
                    $uRecorded > 0 => 'partial',
                    default => 'missing',
                };

                $slots = [];
                if ($code === 'CGK' && $div === 'aiec' && $uScheduled > 0) {
                    $hasAocBreakdown = true;
                    $groupedByAoc = $unitRows->groupBy(static function (array $r): string {
                        $aocVal = strtoupper(trim((string) ($r['aoc'] ?? '')));

                        return in_array($aocVal, Employee::AIEC_CGK_AOCS, true) ? $aocVal : 'TANPA AOC';
                    });

                    $aocOrder = array_merge(Employee::AIEC_CGK_AOCS, ['TANPA AOC']);
                    foreach ($aocOrder as $aocKey) {
                        $aocRows = $groupedByAoc->get($aocKey);
                        if (! $aocRows || $aocRows->isEmpty()) {
                            continue;
                        }
                        foreach ($shiftDefs as $shiftKey => $def) {
                            $slotRows = $aocRows->filter($def['matches'])->values();
                            if ($slotRows->isEmpty()) {
                                continue;
                            }
                            $slotData = $this->buildShiftSlot($div, $unitLabel, $aocKey, $shiftKey, $def['label'], $def['short'], $slotRows);
                            $slots[] = $slotData;
                            if ($slotData['pending'] > 0) {
                                $pendingSlots[] = $slotData;
                            }
                        }
                    }
                } elseif ($uScheduled > 0) {
                    foreach ($shiftDefs as $shiftKey => $def) {
                        $slotRows = $unitRows->filter($def['matches'])->values();
                        if ($slotRows->isEmpty()) {
                            continue;
                        }
                        $slotData = $this->buildShiftSlot($div, $unitLabel, null, $shiftKey, $def['label'], $def['short'], $slotRows);
                        $slots[] = $slotData;
                        if ($slotData['pending'] > 0) {
                            $pendingSlots[] = $slotData;
                        }
                    }
                }

                $units[] = [
                    'unit' => $div,
                    'label' => $unitLabel,
                    'scheduled' => $uScheduled,
                    'recorded' => $uRecorded,
                    'pending' => $uPending,
                    'status' => $uStatus,
                    'status_label' => match ($uStatus) {
                        'complete' => 'Lengkap',
                        'partial' => 'Sebagian',
                        'missing' => 'Belum Input',
                        default => 'No Roster',
                    },
                    'slots' => $slots,
                ];
            }

            $unitRank = array_flip(['cbm', 'aiec', 'painting']);
            $aocRank = array_flip(array_merge(Employee::AIEC_CGK_AOCS, ['TANPA AOC']));
            usort($pendingSlots, static function (array $a, array $b) use ($unitRank, $aocRank): int {
                $sa = $a['status'] === 'missing' ? 0 : 1;
                $sb = $b['status'] === 'missing' ? 0 : 1;
                if ($sa !== $sb) {
                    return $sa <=> $sb;
                }
                $ua = $unitRank[$a['unit']] ?? 99;
                $ub = $unitRank[$b['unit']] ?? 99;
                if ($ua !== $ub) {
                    return $ua <=> $ub;
                }
                $aa = $a['aoc'] !== null ? ($aocRank[$a['aoc']] ?? 99) : -1;
                $ab = $b['aoc'] !== null ? ($aocRank[$b['aoc']] ?? 99) : -1;
                if ($aa !== $ab) {
                    return $aa <=> $ab;
                }

                return ($a['shift_key'] === 'DAY' ? 0 : 1) <=> ($b['shift_key'] === 'DAY' ? 0 : 1);
            });

            $reminderText = '';
            if ($pendingSlots !== []) {
                $lines = [
                    '[REMINDER DAILY ATTENDANCE]',
                    "STA: {$code}",
                    "Tanggal: {$dateLabelId}",
                    '',
                    'Mohon segera melengkapi input Daily Attendance untuk shift berikut:',
                ];
                foreach ($pendingSlots as $i => $ps) {
                    $num = $i + 1;
                    $aocTag = $ps['aoc'] !== null ? " [{$ps['aoc']}]" : '';
                    $lines[] = "{$num}. {$ps['unit_label']}{$aocTag} — {$ps['shift_short']}: {$ps['recorded']}/{$ps['scheduled']} tercatat ({$ps['pending']} belum input)";
                }
                $lines[] = '';
                $lines[] = 'Terima kasih.';
                $reminderText = implode("\n", $lines);
            }

            $stations[] = [
                'code' => $code,
                'name' => $meta['name'],
                'mp_count' => $meta['mp_count'],
                'scheduled' => $scheduled,
                'recorded' => $recorded,
                'pending' => $pending,
                'has_report' => $recorded > 0,
                'is_complete' => $overallStatus === 'complete',
                'overall_status' => $overallStatus,
                'overall_label' => match ($overallStatus) {
                    'complete' => 'Lengkap',
                    'partial' => 'Sebagian',
                    default => 'Belum Input',
                },
                'units' => $units,
                'pending_slots' => $pendingSlots,
                'has_aoc_breakdown' => $hasAocBreakdown,
                'reminder_text' => $reminderText,
                'summary_title' => $scheduled > 0
                    ? "{$meta['name']} — {$recorded}/{$scheduled} recorded ({$pending} pending)"
                    : "{$meta['name']} — No working roster scheduled on {$dateStr}",
            ];
        }

        usort($stations, static function (array $a, array $b): int {
            $aHasRoster = $a['scheduled'] > 0 ? 0 : 1;
            $bHasRoster = $b['scheduled'] > 0 ? 0 : 1;
            if ($aHasRoster !== $bHasRoster) {
                return $aHasRoster <=> $bHasRoster;
            }
            $aWeight = max($a['scheduled'], $a['mp_count']);
            $bWeight = max($b['scheduled'], $b['mp_count']);
            if ($aWeight !== $bWeight) {
                return $bWeight <=> $aWeight;
            }

            return strcmp($a['code'], $b['code']);
        });

        $filteredStations = match ($this->stationStatusFilter) {
            'complete' => array_filter($stations, static fn (array $s): bool => $s['overall_status'] === 'complete'),
            'partial' => array_filter($stations, static fn (array $s): bool => $s['overall_status'] === 'partial'),
            'missing' => array_filter($stations, static fn (array $s): bool => $s['overall_status'] === 'missing'),
            'reported' => array_filter($stations, static fn (array $s): bool => in_array($s['overall_status'], ['complete', 'partial'], true)),
            default => $stations,
        };

        return [
            'date' => $dateStr,
            'total_stations' => count($stations),
            'complete_count' => $completeCount,
            'partial_count' => $partialCount,
            'reported_count' => $completeCount + $partialCount,
            'missing_count' => $missingCount,
            'stations' => $stations,
            'filtered_stations' => array_values($filteredStations),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $slotRows
     * @return array<string, mixed>
     */
    private function buildShiftSlot(
        string $unit,
        string $unitLabel,
        ?string $aoc,
        string $shiftKey,
        string $shiftLabel,
        string $shiftShort,
        Collection $slotRows
    ): array {
        $scheduled = $slotRows->count();
        $recorded = $slotRows->where('status_code', '!=', '')->count();
        $pending = $scheduled - $recorded;
        $pct = $scheduled > 0 ? round(($recorded / $scheduled) * 100, 1) : 0.0;
        $status = match (true) {
            $pending === 0 => 'complete',
            $recorded > 0 => 'partial',
            default => 'missing',
        };
        $codes = $slotRows->pluck('shift_code')
            ->map(static fn ($c): string => strtoupper(trim((string) $c)))
            ->filter(static fn (string $c): bool => $c !== '' && $c !== '-')
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'unit' => $unit,
            'unit_label' => $unitLabel,
            'aoc' => $aoc,
            'shift_key' => $shiftKey,
            'shift_label' => $shiftLabel,
            'shift_short' => $shiftShort,
            'codes_label' => implode(', ', $codes),
            'scheduled' => $scheduled,
            'recorded' => $recorded,
            'pending' => $pending,
            'completion_pct' => $pct,
            'status' => $status,
            'status_label' => match ($status) {
                'complete' => 'Lengkap',
                'partial' => 'Sebagian',
                default => 'Belum Input',
            },
        ];
    }

    public function render()
    {
        $user = auth()->user();
        $dateStr = $this->normalizeDate($this->workDate);
        $allowedStations = self::allowedStationsFor($user);
        $allowedDivisions = self::allowedDivisionsFor($user);
        $lockedAoc = self::allowedAocFor($user);
        if ($lockedAoc !== null) {
            $this->aocFilter = $lockedAoc;
        }
        $leaderShiftScope = self::resolveLeaderShiftScope($user, $dateStr);

        $canViewStationOverview = self::canViewStationStatusOverview($user);
        $showStationStatusPanel = $canViewStationOverview && ($allowedStations === null || count($allowedStations) > 0);

        if ($showStationStatusPanel) {
            $allOversightRows = $this->buildRows(
                $user,
                $dateStr,
                $leaderShiftScope,
                ignoreStationFilter: true,
                ignoreSearch: true,
                ignoreViewFilters: true
            );

            $selectedDiv = strtolower(trim($this->divisionFilter));
            $selectedShift = strtoupper(trim($this->shiftFilter));
            $effectiveAoc = $lockedAoc ?? strtoupper(trim($this->aocFilter));
            if ($effectiveAoc !== '' && ! self::isValidAocFilter($effectiveAoc)) {
                $effectiveAoc = '';
            }

            $scopeRows = $allOversightRows->filter(static function (array $row) use ($selectedDiv, $selectedShift, $effectiveAoc): bool {
                if ($selectedDiv !== '' && $row['unit'] !== $selectedDiv) {
                    return false;
                }
                if (! self::matchesAocFilterRow($row, $effectiveAoc)) {
                    return false;
                }
                if ($selectedShift === 'DAY' && ! in_array($row['shift'], ['PAGI', 'SIANG'], true)) {
                    return false;
                }
                if (in_array($selectedShift, ['PAGI', 'SIANG', 'MALAM'], true) && $row['shift'] !== $selectedShift) {
                    return false;
                }

                return true;
            })->values();

            $stationStatus = $this->buildStationStatusData($allOversightRows, $allowedStations, $allowedDivisions, $dateStr);
            $detailModalData = null;
            if ($this->detailModalStation !== '') {
                $targetSta = strtoupper(trim($this->detailModalStation));
                foreach ($stationStatus['stations'] as $stRow) {
                    if ($stRow['code'] === $targetSta) {
                        $detailModalData = $stRow;
                        break;
                    }
                }
                if ($detailModalData === null) {
                    $this->detailModalStation = '';
                }
            }
        } else {
            $scopeRows = $this->buildRows($user, $dateStr, $leaderShiftScope, ignoreStationFilter: true, ignoreSearch: true);
            $stationStatus = null;
            $detailModalData = null;
            $this->detailModalStation = '';
        }

        $selectedSta = strtoupper(trim($this->stationFilter));
        $searchLower = mb_strtolower(trim($this->search));
        if ($selectedSta !== '' && is_array($allowedStations) && ! in_array($selectedSta, $allowedStations, true)) {
            $rows = collect();
        } else {
            $rows = $scopeRows->filter(static function (array $row) use ($selectedSta, $searchLower): bool {
                if ($selectedSta !== '' && $row['station'] !== $selectedSta) {
                    return false;
                }
                if ($searchLower !== '') {
                    $haystack = mb_strtolower("{$row['name']} {$row['nik']} {$row['shift_code']} {$row['position']} {$row['station']} {$row['aoc']}");
                    if (! str_contains($haystack, $searchLower)) {
                        return false;
                    }
                }

                return true;
            })->values();
        }

        $complianceRows = self::buildComplianceRows($scopeRows, $dateStr);
        $showCompliancePanel = $canViewStationOverview && (
            count($complianceRows) > 1
            || $allowedStations === null
            || (is_array($allowedStations) && count($allowedStations) > 1)
        );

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
            : collect(array_merge(
                $scopeRows->pluck('station')->map(static fn ($s): string => strtoupper(trim((string) $s)))->all(),
                array_column($stationStatus['stations'] ?? [], 'code')
            ))->filter()->unique()->sort()->values()->all();

        $scopeUnitLabel = count($allowedDivisions) === 1
            ? (self::DIVISION_LABELS[$allowedDivisions[0]] ?? strtoupper($allowedDivisions[0]))
            : implode(' / ', array_map(static fn (string $d): string => self::DIVISION_LABELS[$d] ?? strtoupper($d), $allowedDivisions));

        $scopeStaLabel = $allowedStations === null
            ? 'All Stations'
            : (count($allowedStations) === 0 ? 'Station Not Assigned' : 'STA '.implode(', ', $allowedStations));

        $canSeeCgk = $allowedStations === null || in_array('CGK', $allowedStations, true);
        $canSeeAiec = in_array('aiec', $allowedDivisions, true);
        $showAocFilter = $lockedAoc === null
            && $canSeeCgk
            && $canSeeAiec
            && ($this->stationFilter === '' || strtoupper(trim($this->stationFilter)) === 'CGK')
            && ($this->divisionFilter === '' || strtolower(trim($this->divisionFilter)) === 'aiec');

        return view('livewire.modules.attendance.leader-daily-checkin', [
            'rows' => $pagedRows,
            'hasAnyRows' => $rows->isNotEmpty(),
            'complianceRows' => $complianceRows,
            'showCompliancePanel' => $showCompliancePanel,
            'stationStatus' => $stationStatus,
            'showStationStatusPanel' => $showStationStatusPanel,
            'detailModalData' => $detailModalData,
            'summary' => $summary,
            'statusOptions' => self::STATUS_OPTIONS,
            'allowedStations' => $allowedStations,
            'allowedDivisions' => $allowedDivisions,
            'divisionLabels' => self::DIVISION_LABELS,
            'stationOptions' => $stationOptions,
            'lockedAoc' => $lockedAoc,
            'aocOptions' => Employee::AIEC_CGK_AOCS,
            'showAocFilter' => $showAocFilter,
            'scopeUnitLabel' => $scopeUnitLabel,
            'scopeStaLabel' => $scopeStaLabel,
            'leaderShiftScope' => $leaderShiftScope,
            'dateDisplay' => Carbon::parse($dateStr)->locale('en')->isoFormat('dddd, D MMMM YYYY'),
        ])->layout('components.layouts.app', ['title' => 'Daily Attendance']);
    }
}
