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

    #[Url(as: 'sh')]
    public string $shiftFilter = '';

    #[Url(as: 'q')]
    public string $search = '';

    /** Filter for STA status cards: all | reported | missing */
    public string $stationStatusFilter = 'all';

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
        if (! $user || ! RoleHelper::isSingleStationLeader($user)) {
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

        $leaderCodeRaw = strtoupper(trim((string) ($entry->shift_code ?? '')));
        $sc = $leaderCodeRaw !== ''
            ? ShiftCode::query()->where('code', $leaderCodeRaw)->first(['code', 'shift', 'time_range', 'label'])
            : null;
        $scMap = $sc ? collect([strtoupper(trim((string) $sc->code)) => $sc]) : collect();
        $resolvedShift = self::resolveWorkingShift($entry->shift_code, $entry->shift, $scMap);
        $leaderCode = $leaderCodeRaw !== '' ? $leaderCodeRaw : strtoupper(trim((string) ($entry->shift ?: '-')));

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

    public function toggleAttendance(int $rosterEntryId, string $code): void
    {
        $user = auth()->user();
        abort_unless(self::canAccess($user), 403);

        $code = strtoupper(trim($code));
        abort_unless(array_key_exists($code, self::STATUS_OPTIONS), 422, 'Invalid attendance status.');

        [$entry, $unit, $dateStr] = $this->authorizeEntry($rosterEntryId, $user);

        $existing = AttendanceRecord::query()
            ->where('employee_nik', $entry->employee_id)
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

        [$entry, $unit, $dateStr] = $this->authorizeEntry($rosterEntryId, $user);

        $deleted = AttendanceRecord::query()
            ->where('employee_nik', $entry->employee_id)
            ->whereDate('work_date', $dateStr)
            ->delete();

        $this->notes[$rosterEntryId] = '';

        if ($deleted > 0) {
            $this->dispatch('notify', icon: 'info', title: "{$entry->employee_name} attendance unchecked.");
        } else {
            $this->dispatch('notify', icon: 'info', title: "{$entry->employee_name} has no attendance recorded.");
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

        $niksToClear = $rowsToClear->pluck('nik')->filter()->unique()->values()->all();
        $cleared = AttendanceRecord::query()
            ->whereDate('work_date', $dateStr)
            ->whereIn('employee_nik', $niksToClear)
            ->delete();

        foreach ($rowsToClear as $row) {
            $this->notes[$row['id']] = '';
        }

        $this->dispatch('notify', icon: 'info', title: "{$cleared} staff attendance unchecked.");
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

    public function resetFilters(): void
    {
        $user = auth()->user();
        $allowedStations = self::allowedStationsFor($user);
        $this->stationFilter = (is_array($allowedStations) && count($allowedStations) === 1)
            ? $allowedStations[0]
            : '';
        $this->divisionFilter = '';
        $this->shiftFilter = '';
        $this->search = '';
        $this->stationStatusFilter = 'all';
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
        $lines[] = trim($divLabel.' '.$staLabel);

        return implode("\n", $lines);
    }

    /**
     * @return array{0: RosterEntry, 1: string, 2: string}
     */
    private function authorizeEntry(int $rosterEntryId, User $user): array
    {
        $dateStr = $this->normalizeDate($this->workDate);
        $entry = RosterEntry::query()->findOrFail($rosterEntryId);

        abort_unless($entry->work_date->toDateString() === $dateStr, 403, 'Roster entry does not match the active date.');

        $entryShift = self::resolveWorkingShift($entry->shift_code, $entry->shift);
        abort_unless($entryShift !== null, 422, 'Only staff scheduled to work can be recorded.');

        $allowedStations = self::allowedStationsFor($user);
        $entrySta = strtoupper(trim((string) $entry->station));
        if (is_array($allowedStations) && ! in_array($entrySta, $allowedStations, true)) {
            abort(403, 'You do not have access to this employee station.');
        }

        $leaderScope = self::resolveLeaderShiftScope($user, $dateStr);
        if (is_array($leaderScope['allowed_shifts']) && ! in_array($entryShift, $leaderScope['allowed_shifts'], true)) {
            abort(403, 'This employee is outside your scheduled shift on this date.');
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
    private function buildRows(
        User $user,
        string $dateStr,
        ?array $leaderScope = null,
        bool $ignoreStationFilter = false,
        bool $ignoreSearch = false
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

        $nonWorkingPlaceholders = implode(', ', array_fill(0, count(self::NON_WORKING_CODES), '?'));
        $query = RosterEntry::query()
            ->whereDate('work_date', $dateStr)
            ->where(static function ($q) use ($nonWorkingPlaceholders): void {
                $q->where(static function ($sq): void {
                    $sq->whereNotNull('shift')
                        ->whereRaw("TRIM(COALESCE(shift, '')) != ''");
                })->orWhere(static function ($sq) use ($nonWorkingPlaceholders): void {
                    $sq->whereNotNull('shift_code')
                        ->whereRaw("TRIM(COALESCE(shift_code, '')) != ''")
                        ->whereRaw("UPPER(TRIM(shift_code)) NOT IN ({$nonWorkingPlaceholders})", self::NON_WORKING_CODES);
                });
            })
            ->orderBy('station')
            ->orderBy('employee_name');

        if (is_array($allowedStations)) {
            $query->whereIn('station', $allowedStations);
        }

        $selectedSta = strtoupper(trim($this->stationFilter));
        if (! $ignoreStationFilter && $selectedSta !== '') {
            if (is_array($allowedStations) && ! in_array($selectedSta, $allowedStations, true)) {
                return collect();
            }
            $query->where('station', $selectedSta);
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
            ->whereIn('code', $entries->pluck('shift_code')->filter()->map(static fn ($c): string => strtoupper(trim((string) $c)))->unique()->values()->all())
            ->get(['code', 'shift', 'time_range', 'label'])
            ->keyBy(static fn (ShiftCode $s): string => strtoupper(trim((string) $s->code)));

        $records = AttendanceRecord::query()
            ->whereDate('work_date', $dateStr)
            ->whereIn('employee_nik', $niks)
            ->get()
            ->keyBy(static fn (AttendanceRecord $r): string => strtoupper(trim((string) $r->employee_nik)));

        $selectedDiv = strtolower(trim($this->divisionFilter));
        $selectedShift = strtoupper(trim($this->shiftFilter));
        $searchLower = $ignoreSearch ? '' : mb_strtolower(trim($this->search));
        $allowedShifts = $leaderScope['allowed_shifts'];

        return $entries->map(function (RosterEntry $entry) use ($employees, $shiftCodes, $records): ?array {
            $resolvedShift = self::resolveWorkingShift($entry->shift_code, $entry->shift, $shiftCodes);
            if ($resolvedShift === null) {
                return null;
            }

            $nikKey = strtoupper(trim((string) $entry->employee_id));
            $employee = $employees[$nikKey] ?? null;
            $unit = self::resolveUnitForEntry($entry, $employee);
            $codeKey = strtoupper(trim((string) ($entry->shift_code ?? '')));
            $scMeta = $shiftCodes[$codeKey] ?? null;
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
                'shift' => $resolvedShift,
                'shift_code' => $codeKey !== '' ? $codeKey : '-',
                'time_range' => (string) ($scMeta?->time_range ?? ''),
                'status_code' => $statusCode,
                'notes' => (string) ($rec?->notes ?? ''),
                'source' => (string) ($rec?->source ?? ''),
            ];
        })->filter()->filter(function (array $row) use ($allowedDivisions, $allowedShifts, $selectedDiv, $selectedShift, $searchLower): bool {
            if (! in_array($row['unit'], $allowedDivisions, true)) {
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
                $haystack = mb_strtolower("{$row['name']} {$row['nik']} {$row['shift_code']} {$row['position']} {$row['station']}");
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
        $this->stationStatusFilter = in_array($filter, ['all', 'reported', 'missing'], true) ? $filter : 'all';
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
     * Build Reporting-Hub style per-station red/green report status cards.
     *
     * @param  Collection<int, array<string, mixed>>  $scopeRows
     * @param  array<int, string>|null  $allowedStations
     * @param  array<int, string>  $allowedDivisions
     * @return array{
     *     date: string,
     *     total_stations: int,
     *     reported_count: int,
     *     missing_count: int,
     *     stations: array<int, array{
     *         code: string,
     *         name: string,
     *         mp_count: int,
     *         scheduled: int,
     *         recorded: int,
     *         pending: int,
     *         has_report: bool,
     *         is_complete: bool,
     *         summary_title: string
     *     }>,
     *     filtered_stations: array<int, array<string, mixed>>
     * }
     */
    private function buildStationStatusData(Collection $scopeRows, ?array $allowedStations, array $allowedDivisions, string $dateStr): array
    {
        $activeDivisions = ($this->divisionFilter !== '' && in_array($this->divisionFilter, $allowedDivisions, true))
            ? [$this->divisionFilter]
            : $allowedDivisions;

        $statusService = app(ReportingStationStatusService::class);
        $stationMeta = [];

        foreach ($activeDivisions as $div) {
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
                    ];
                } else {
                    $stationMeta[$code]['mp_count'] += (int) ($sta['mp_count'] ?? 0);
                    if ($stationMeta[$code]['name'] === $code && trim((string) ($sta['name'] ?? '')) !== '') {
                        $stationMeta[$code]['name'] = trim((string) $sta['name']);
                    }
                }
            }
        }

        foreach ($scopeRows as $row) {
            $code = strtoupper(trim((string) ($row['station'] ?? '')));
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
                ];
            }
        }

        $rowsByStation = $scopeRows->groupBy(static fn (array $r): string => strtoupper(trim((string) ($r['station'] ?? ''))));

        $stations = [];
        $reportedCount = 0;
        $missingCount = 0;

        foreach ($stationMeta as $code => $meta) {
            $staRows = $rowsByStation->get($code, collect());
            $scheduled = $staRows->count();
            $recorded = $staRows->where('status_code', '!=', '')->count();
            $pending = $scheduled - $recorded;
            $hasReport = $recorded > 0;
            $isComplete = $scheduled > 0 && $pending === 0;

            $hCount = $staRows->where('status_code', 'H')->count();
            $sCount = $staRows->where('status_code', 'S')->count();
            $spdCount = $staRows->where('status_code', 'SPD')->count();
            $asmCount = $staRows->where('status_code', 'ASM')->count();
            $cCount = $staRows->where('status_code', 'C')->count();

            if ($hasReport) {
                $reportedCount++;
            } else {
                $missingCount++;
            }

            $stations[] = [
                'code' => $code,
                'name' => $meta['name'],
                'mp_count' => $meta['mp_count'],
                'scheduled' => $scheduled,
                'recorded' => $recorded,
                'pending' => $pending,
                'has_report' => $hasReport,
                'is_complete' => $isComplete,
                'summary_title' => $scheduled > 0
                    ? "{$meta['name']} — {$recorded}/{$scheduled} recorded (H: {$hCount}, S: {$sCount}, SPD: {$spdCount}, ASM: {$asmCount}, C: {$cCount}, Pending: {$pending})"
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
            'reported' => array_filter($stations, static fn (array $s): bool => $s['has_report'] === true),
            'missing' => array_filter($stations, static fn (array $s): bool => $s['has_report'] === false),
            default => $stations,
        };

        return [
            'date' => $dateStr,
            'total_stations' => count($stations),
            'reported_count' => $reportedCount,
            'missing_count' => $missingCount,
            'stations' => $stations,
            'filtered_stations' => array_values($filteredStations),
        ];
    }

    public function render()
    {
        $user = auth()->user();
        $dateStr = $this->normalizeDate($this->workDate);
        $allowedStations = self::allowedStationsFor($user);
        $allowedDivisions = self::allowedDivisionsFor($user);
        $leaderShiftScope = self::resolveLeaderShiftScope($user, $dateStr);

        $scopeRows = $this->buildRows($user, $dateStr, $leaderShiftScope, ignoreStationFilter: true, ignoreSearch: true);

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
                    $haystack = mb_strtolower("{$row['name']} {$row['nik']} {$row['shift_code']} {$row['position']} {$row['station']}");
                    if (! str_contains($haystack, $searchLower)) {
                        return false;
                    }
                }

                return true;
            })->values();
        }

        $complianceRows = self::buildComplianceRows($scopeRows, $dateStr);
        $showCompliancePanel = count($complianceRows) > 1
            || $allowedStations === null
            || (is_array($allowedStations) && count($allowedStations) > 1);

        $showStationStatusPanel = $allowedStations === null || count($allowedStations) > 1;
        $stationStatus = $showStationStatusPanel
            ? $this->buildStationStatusData($scopeRows, $allowedStations, $allowedDivisions, $dateStr)
            : null;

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
                RosterEntry::query()
                    ->whereDate('work_date', $dateStr)
                    ->whereNotNull('station')
                    ->whereRaw("TRIM(COALESCE(station, '')) != ''")
                    ->distinct()
                    ->orderBy('station')
                    ->pluck('station')
                    ->map(static fn ($s): string => strtoupper(trim((string) $s)))
                    ->all(),
                array_column($stationStatus['stations'] ?? [], 'code')
            ))->filter()->unique()->sort()->values()->all();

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
            'stationStatus' => $stationStatus,
            'showStationStatusPanel' => $showStationStatusPanel,
            'summary' => $summary,
            'statusOptions' => self::STATUS_OPTIONS,
            'allowedStations' => $allowedStations,
            'allowedDivisions' => $allowedDivisions,
            'divisionLabels' => self::DIVISION_LABELS,
            'stationOptions' => $stationOptions,
            'scopeUnitLabel' => $scopeUnitLabel,
            'scopeStaLabel' => $scopeStaLabel,
            'leaderShiftScope' => $leaderShiftScope,
            'dateDisplay' => Carbon::parse($dateStr)->locale('en')->isoFormat('dddd, D MMMM YYYY'),
        ])->layout('components.layouts.app', ['title' => 'Daily Attendance']);
    }
}
