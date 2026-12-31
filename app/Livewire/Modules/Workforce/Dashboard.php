<?php

namespace App\Livewire\Modules\Workforce;

use App\Helpers\RoleHelper;
use App\Livewire\Concerns\HasWorkforceDiscrepancies;
use App\Livewire\Concerns\HasWorkforceScheduleRequests;
use App\Models\Employee;
use App\Models\RegistryRecord;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Services\Auth\ModulePermissionService;
use App\Services\Hr\AnnualLeaveService;
use App\Services\Roster\RosterManpowerService;
use App\Services\Roster\RosterScheduleRequestService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Dashboard extends Component
{
    use HasWorkforceDiscrepancies, HasWorkforceScheduleRequests, WithPagination;

    #[Url(as: 'tab')]
    public string $tab = 'overview';

    #[Url(as: 'd')]
    public string $activeDate = '';

    #[Url(as: 'scope')]
    public string $alertScope = 'day';

    #[Url(as: 'top_m')]
    public string $topMonth = '';

    #[Url(as: 'cal_m')]
    public string $calendarMonth = '';

    #[Url(as: 'top_cat')]
    public string $topCategory = 'sakit';

    #[Url(as: 'sta')]
    public string $station = '';

    #[Url(as: 'tm')]
    public string $team = '';

    #[Url(as: 'kh_d')]
    public string $korhubAbsenceDate = '';

    public string $selectedKorhub = '';

    public string $korhubModalStaFilter = '';

    public string $korhubModalCategoryFilter = '';

    public string $korhubModalSearch = '';

    public function mount(): void
    {
        abort_unless($this->canView(), 403);

        if ($this->activeDate === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->activeDate)) {
            $today = now()->toDateString();
            $hasToday = RosterEntry::whereDate('work_date', $today)->exists();
            $latest = $hasToday ? $today : RosterEntry::max('work_date');
            $this->activeDate = $latest ? Carbon::parse($latest)->toDateString() : $today;
        }

        if ($this->topMonth === '' || ! preg_match('/^\d{4}-\d{2}$/', $this->topMonth)) {
            $this->topMonth = Carbon::parse($this->activeDate)->format('Y-m');
        }

        if ($this->calendarMonth === '' || ! preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth)) {
            $this->calendarMonth = Carbon::parse($this->activeDate)->format('Y-m');
        }

        $this->korhubAbsenceDate = $this->clampKorhubAbsenceDate(
            $this->korhubAbsenceDate !== '' ? $this->korhubAbsenceDate : $this->activeDate
        );
    }

    public function canView(): bool
    {
        return ModulePermissionService::canView(auth()->user(), 'workforce_dashboard');
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['overview', 'requests', 'alerts'], true) ? $tab : 'overview';
        $this->resetPage();
    }

    public function setAlertScope(string $scope): void
    {
        $this->alertScope = in_array($scope, ['day', 'week', 'month'], true) ? $scope : 'day';
    }

    public function moveDate(int $days): void
    {
        $this->activeDate = Carbon::parse($this->activeDate ?: now()->toDateString())->addDays($days)->toDateString();
    }

    public function prevTopMonth(): void
    {
        $current = $this->topMonth !== '' ? $this->topMonth : Carbon::parse($this->activeDate ?: now()->toDateString())->format('Y-m');
        $this->topMonth = Carbon::parse($current.'-01')->subMonth()->format('Y-m');
    }

    public function nextTopMonth(): void
    {
        $current = $this->topMonth !== '' ? $this->topMonth : Carbon::parse($this->activeDate ?: now()->toDateString())->format('Y-m');
        $this->topMonth = Carbon::parse($current.'-01')->addMonth()->format('Y-m');
    }

    public function setTopMonth(string $month): void
    {
        $this->topMonth = $month;
    }

    public function setTopCategory(string $category): void
    {
        $this->topCategory = strtolower(trim($category)) === 'cuti' ? 'cuti' : 'sakit';
    }

    public function prevCalendarMonth(): void
    {
        $current = preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth)
            ? $this->calendarMonth
            : Carbon::parse($this->activeDate ?: now()->toDateString())->format('Y-m');
        $this->calendarMonth = Carbon::parse($current.'-01')->subMonth()->format('Y-m');
    }

    public function nextCalendarMonth(): void
    {
        $current = preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth)
            ? $this->calendarMonth
            : Carbon::parse($this->activeDate ?: now()->toDateString())->format('Y-m');
        $this->calendarMonth = Carbon::parse($current.'-01')->addMonth()->format('Y-m');
    }

    public function goCalendarToday(): void
    {
        $this->calendarMonth = now()->format('Y-m');
        $this->activeDate = now()->toDateString();
    }

    public function selectCalendarDate(string $dateStr): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($dateStr)) === 1) {
            $this->activeDate = trim($dateStr);
            $this->calendarMonth = substr($this->activeDate, 0, 7);
        }
    }

    public function updatingStation(): void
    {
        $this->resetPage();
    }

    public function updatingTeam(): void
    {
        $this->resetPage();
    }

    public function updatedKorhubAbsenceDate(): void
    {
        $this->korhubAbsenceDate = $this->clampKorhubAbsenceDate($this->korhubAbsenceDate);
    }

    public function moveKorhubAbsenceDate(int $days): void
    {
        $base = Carbon::parse($this->clampKorhubAbsenceDate($this->korhubAbsenceDate));
        $this->korhubAbsenceDate = $this->clampKorhubAbsenceDate($base->addDays($days)->toDateString());
    }

    public function setKorhubAbsenceDate(string $dateStr): void
    {
        $this->korhubAbsenceDate = $this->clampKorhubAbsenceDate($dateStr);
    }

    public function setKorhubAbsenceYesterday(): void
    {
        $this->korhubAbsenceDate = now()->subDay()->toDateString();
    }

    public function setKorhubAbsenceToday(): void
    {
        $this->korhubAbsenceDate = now()->toDateString();
    }

    public function openKorhubAbsenceModal(string $korhub): void
    {
        $clean = strtoupper(trim($korhub));
        $valid = [
            RoleHelper::KORHUB_1,
            RoleHelper::KORHUB_2,
            RoleHelper::KORHUB_3,
            RoleHelper::KORHUB_4,
            RoleHelper::KORHUB_5,
        ];
        if (! in_array($clean, $valid, true)) {
            return;
        }

        $this->selectedKorhub = $clean;
        $this->korhubModalStaFilter = '';
        $this->korhubModalCategoryFilter = '';
        $this->korhubModalSearch = '';
    }

    public function closeKorhubAbsenceModal(): void
    {
        $this->selectedKorhub = '';
        $this->korhubModalStaFilter = '';
        $this->korhubModalCategoryFilter = '';
        $this->korhubModalSearch = '';
    }

    public function setKorhubModalStaFilter(string $sta): void
    {
        $clean = strtoupper(trim($sta));
        $this->korhubModalStaFilter = $this->korhubModalStaFilter === $clean ? '' : $clean;
    }

    public function setKorhubModalCategoryFilter(string $category): void
    {
        $clean = trim($category);
        $this->korhubModalCategoryFilter = $this->korhubModalCategoryFilter === $clean ? '' : $clean;
    }

    private function clampKorhubAbsenceDate(?string $raw): string
    {
        $today = now()->toDateString();
        $val = trim((string) $raw);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val) !== 1) {
            return $today;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $val)->toDateString();
        } catch (\Throwable) {
            return $today;
        }

        return $parsed > $today ? $today : $parsed;
    }

    public function render(
        RosterManpowerService $manpowerService,
        RosterScheduleRequestService $requestService,
        AnnualLeaveService $annualLeaveService,
    ) {
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($this->activeDate))
            ? trim($this->activeDate)
            : now()->toDateString();

        $allowedStations = $this->workforceStationLimits();
        $staScope = $allowedStations;
        if ($this->station !== '') {
            $chosenSta = strtoupper(trim($this->station));
            if ($allowedStations === null || in_array($chosenSta, $allowedStations, true)) {
                $staScope = $chosenSta;
            } else {
                $this->station = '';
            }
        }
        $teamLimit = $this->team !== '' ? strtoupper(trim($this->team)) : null;

        [$rangeFrom, $rangeTo] = $this->resolveScopeWindow($date);

        $selectedMonth = preg_match('/^\d{4}-\d{2}$/', trim($this->topMonth))
            ? trim($this->topMonth)
            : Carbon::parse($date)->format('Y-m');
        $topMonthCarbon = Carbon::parse($selectedMonth.'-01');
        $topMonthFrom = $topMonthCarbon->copy()->startOfMonth()->toDateString();
        $topMonthTo = $topMonthCarbon->copy()->endOfMonth()->toDateString();

        $korhubToday = now()->toDateString();
        $korhubYesterday = now()->subDay()->toDateString();
        $korhubDate = $this->clampKorhubAbsenceDate($this->korhubAbsenceDate);
        $this->korhubAbsenceDate = $korhubDate;

        $isOverview = $this->tab === 'overview';
        $daily = $isOverview
            ? $manpowerService->dailySummary($date, $staScope, $teamLimit)
            : ['kpis' => ['employees' => 0, 'working' => 0, 'pagi' => 0, 'siang' => 0, 'malam' => 0, 'training' => 0, 'spd' => 0, 'assessment' => 0, 'linked_dr' => 0]];
        $crossSummary = $requestService->crossModuleSummary($date, $staScope);
        $alerts = $manpowerService->unrecordedRosterAlerts($rangeFrom, $rangeTo, $staScope, $teamLimit, capAtToday: false);
        $leaveSummary = $manpowerService->leaveAndSickSummary($rangeFrom, $rangeTo, $staScope, $teamLimit);

        if ($isOverview) {
            $periodRollup = $manpowerService->attendanceAndRosterPeriodRollup($rangeFrom, $rangeTo, $staScope, $teamLimit);
            $monthlyRollup = ($rangeFrom === $topMonthFrom && $rangeTo === $topMonthTo)
                ? $periodRollup
                : $manpowerService->attendanceAndRosterPeriodRollup($topMonthFrom, $topMonthTo, $staScope, $teamLimit);

            $topCategory = $this->topCategory === 'cuti' ? 'cuti' : 'sakit';
            $topList = $topCategory === 'cuti'
                ? ($monthlyRollup['top_leave'] ?? [])
                : ($monthlyRollup['top_sick'] ?? []);
            $topNiks = array_column($topList, 'nik');
            $annualLeaveMap = $annualLeaveService->calculateBulkForNiks(
                $topNiks,
                (int) $topMonthCarbon->year,
                $topMonthCarbon->copy()->endOfMonth(),
            );

            $pendingQueue = RosterScheduleRequest::query()
                ->with(['requester:id,name', 'employee.division:id,name'])
                ->where('status', RosterScheduleRequest::STATUS_PENDING)
                ->when(is_string($staScope) && $staScope !== '', fn ($q) => $q->whereRaw('UPPER(station) = ?', [$staScope]))
                ->when(is_array($staScope), function ($q) use ($staScope): void {
                    if ($staScope === []) {
                        $q->whereRaw('1 = 0');

                        return;
                    }
                    $q->whereIn(DB::raw('UPPER(station)'), $staScope);
                })
                ->when($teamLimit, fn ($q) => $q->whereRaw('UPPER(team) = ?', [$teamLimit]))
                ->orderBy('start_date')
                ->limit(15)
                ->get();

            $pendingDivMap = $this->resolveRequestDivisionMap($pendingQueue);
            $calMonth = preg_match('/^\d{4}-\d{2}$/', trim($this->calendarMonth))
                ? trim($this->calendarMonth)
                : Carbon::parse($date)->format('Y-m');
            $activeCalendar = $manpowerService->monthlyActiveAbsenceCalendar($calMonth, $staScope, $teamLimit);
            $expiryQuickSummary = $this->fiveDomainExpirySummary($staScope);
            $headcountStats = $this->personnelHeadcountSummary($staScope);
            $korhubAbsenceRecap = $manpowerService->korhubAbsenceRecap($korhubDate, $staScope, $teamLimit);
            $selectedKorhubData = null;
            if ($this->selectedKorhub !== '') {
                foreach ($korhubAbsenceRecap['korhubs'] as $khRow) {
                    if ($khRow['key'] === $this->selectedKorhub) {
                        $selectedKorhubData = $khRow;
                        break;
                    }
                }
                if ($selectedKorhubData === null) {
                    $this->selectedKorhub = '';
                }
            }
            $selectedKorhubAbsences = [];
            if ($selectedKorhubData !== null) {
                $staFilter = strtoupper(trim($this->korhubModalStaFilter));
                $catFilter = trim($this->korhubModalCategoryFilter);
                $needle = mb_strtolower(trim($this->korhubModalSearch));
                foreach ($selectedKorhubData['absences'] as $absRow) {
                    if ($staFilter !== '' && $absRow['station'] !== $staFilter) {
                        continue;
                    }
                    if ($catFilter !== '' && $absRow['category'] !== $catFilter) {
                        continue;
                    }
                    if ($needle !== '') {
                        $haystack = mb_strtolower(implode(' ', [
                            $absRow['name'] ?? '',
                            $absRow['nik'] ?? '',
                            $absRow['station'] ?? '',
                            $absRow['division'] ?? '',
                            $absRow['position'] ?? '',
                            $absRow['category'] ?? '',
                            $absRow['reason'] ?? '',
                        ]));
                        if (! str_contains($haystack, $needle)) {
                            continue;
                        }
                    }
                    $selectedKorhubAbsences[] = $absRow;
                }
            }
        } else {
            $periodRollup = [];
            $monthlyRollup = [];
            $topCategory = $this->topCategory === 'cuti' ? 'cuti' : 'sakit';
            $topList = [];
            $annualLeaveMap = [];
            $pendingQueue = collect();
            $pendingDivMap = [];
            $calMonth = preg_match('/^\d{4}-\d{2}$/', trim($this->calendarMonth))
                ? trim($this->calendarMonth)
                : Carbon::parse($date)->format('Y-m');
            $activeCalendar = [
                'month_label' => '',
                'leading_blanks' => 0,
                'summary' => ['active_days' => 0, 'full_attendance_days' => 0, 'days_with_absences' => 0, 'total_absences' => 0],
                'days' => [],
            ];
            $expiryQuickSummary = ['total' => 0, 'pas' => 0, 'contract' => 0, 'id_card' => 0, 'training' => 0, 'assessment' => 0];
            $headcountStats = ['total' => 0, 'active' => 0, 'resigned' => 0, 'leave' => 0, 'inactive' => 0, 'pkwtt' => 0, 'pkwt' => 0];
            $korhubAbsenceRecap = [
                'date' => $korhubDate,
                'date_label' => '',
                'categories' => ['Cuti', 'Sakit', 'Assessment', 'SPD', 'Training', 'Izin', 'Alpha'],
                'summary' => [
                    'total_absent' => 0,
                    'total_working' => 0,
                    'total_roster' => 0,
                    'attendance_rate' => 0.0,
                    'affected_stations' => 0,
                    'total_stations' => 0,
                    'by_category' => [],
                ],
                'korhubs' => [],
            ];
            $selectedKorhubData = null;
            $selectedKorhubAbsences = [];
        }

        $requests = $this->tab === 'requests'
            ? $this->queryWorkforceRequests(null, is_string($staScope) ? $staScope : null)->scrollPaginate($this->clampedReqPerPage())
            : $pendingQueue;

        $employeeDirectory = $this->showRequestModal
            ? $requestService->employeeDirectory($this->workforceStationLimits())
            : [];

        $categoriesByModule = $this->showRequestModal
            ? [
                RosterScheduleRequest::MODULE_TRAINING => $this->workforceCategoriesFor(RosterScheduleRequest::MODULE_TRAINING),
                RosterScheduleRequest::MODULE_SPD => $this->workforceCategoriesFor(RosterScheduleRequest::MODULE_SPD),
                RosterScheduleRequest::MODULE_ASSESSMENT => $this->workforceCategoriesFor(RosterScheduleRequest::MODULE_ASSESSMENT),
            ]
            : [
                RosterScheduleRequest::MODULE_TRAINING => [],
                RosterScheduleRequest::MODULE_SPD => [],
                RosterScheduleRequest::MODULE_ASSESSMENT => [],
            ];

        return view('livewire.modules.workforce.dashboard', [
            'date' => $date,
            'rangeFrom' => $rangeFrom,
            'rangeTo' => $rangeTo,
            'exportStation' => is_string($staScope) ? $staScope : '',
            'exportTeam' => $teamLimit ?? '',
            'daily' => $daily,
            'crossSummary' => $crossSummary,
            'alerts' => $alerts,
            'leaveSummary' => $leaveSummary,
            'pendingQueue' => $pendingQueue,
            'pendingDivMap' => $pendingDivMap,
            'requests' => $requests,
            'stationOptions' => $manpowerService->availableStations($this->workforceStationLimits()),
            'teamOptions' => $manpowerService->availableTeams(),
            'employeeDirectory' => $employeeDirectory,
            'categoriesByModule' => $categoriesByModule,
            'seesAllStations' => $this->seesAllWorkforceStations(),
            'canRequest' => $this->canRequestWorkforce(),
            'canApprove' => $this->canApproveWorkforce(),
            'canResolve' => $this->canResolveWorkforce(),
            'expiryQuickSummary' => $expiryQuickSummary,
            'periodRollup' => $periodRollup,
            'topMonth' => $selectedMonth,
            'topMonthFrom' => $topMonthFrom,
            'topMonthTo' => $topMonthTo,
            'topCategory' => $topCategory,
            'topList' => $topList,
            'annualLeaveMap' => $annualLeaveMap,
            'monthlyRollup' => $monthlyRollup,
            'headcountStats' => $headcountStats,
            'activeCalendar' => $activeCalendar,
            'calendarMonth' => $calMonth,
            'korhubAbsenceRecap' => $korhubAbsenceRecap,
            'korhubAbsenceDate' => $korhubDate,
            'korhubMaxDate' => $korhubToday,
            'korhubYesterdayDate' => $korhubYesterday,
            'selectedKorhubData' => $selectedKorhubData,
            'selectedKorhubAbsences' => $selectedKorhubAbsences,
        ])->layout('components.layouts.app', ['title' => 'Workforce Dashboard']);
    }

    /**
     * Apply a single station string or array of stations onto a query builder.
     *
     * @param  string|array<int, string>|null  $stationLimit
     */
    private function applyStationLimitToQuery($query, string|array|null $stationLimit, string $columnExpr = 'UPPER(station)'): void
    {
        if (is_array($stationLimit)) {
            $clean = array_values(array_unique(array_filter(array_map(
                static fn ($v): string => strtoupper(trim((string) $v)),
                $stationLimit
            ))));
            if ($clean === []) {
                $query->whereRaw('1 = 0');

                return;
            }
            if (count($clean) === 1) {
                $query->whereRaw("{$columnExpr} = ?", [$clean[0]]);

                return;
            }
            $placeholders = implode(', ', array_fill(0, count($clean), '?'));
            $query->whereRaw("{$columnExpr} IN ({$placeholders})", $clean);

            return;
        }

        if (is_string($stationLimit) && trim($stationLimit) !== '') {
            $query->whereRaw("{$columnExpr} = ?", [strtoupper(trim($stationLimit))]);
        }
    }

    /**
     * @param  string|array<int, string>|null  $stationLimit
     * @return array<string, int>
     */
    private function personnelHeadcountSummary(string|array|null $stationLimit = null): array
    {
        $q = Employee::query();
        $this->applyStationLimitToQuery($q, $stationLimit);
        $rows = $q->get(['status', 'resign_date', 'contract_type']);
        $activeRows = $rows->filter(fn (Employee $e): bool => ! $e->isSeparated());
        $resigned = $rows->filter(fn (Employee $e): bool => $e->isResigned())->count();
        $inactive = $rows->filter(fn (Employee $e): bool => $e->isSeparated() && ! $e->isResigned())->count();
        $leave = $activeRows->filter(fn (Employee $e): bool => strcasecmp(trim((string) ($e->status ?: '')), 'Cuti') === 0)->count();
        $active = $activeRows->filter(fn (Employee $e): bool => strcasecmp(trim((string) ($e->status ?: 'Aktif')), 'Cuti') !== 0);

        return [
            'total' => $rows->count(),
            'active' => $active->count(),
            'resigned' => $resigned,
            'leave' => $leave,
            'inactive' => $inactive,
            'pkwtt' => $active->where('contract_type', 'PKWTT')->count(),
            'pkwt' => $active->where('contract_type', '!=', 'PKWTT')->count(),
        ];
    }

    /**
     * @param  string|array<int, string>|null  $stationLimit
     * @return array<string, int>
     */
    private function fiveDomainExpirySummary(string|array|null $stationLimit = null): array
    {
        $cutoff = today()->addMonthsNoOverflow(4)->toDateString();

        $cutoffNext = today()->addMonthsNoOverflow(4)->addDay()->toDateString();
        $hasStationScope = (is_array($stationLimit) || (is_string($stationLimit) && trim($stationLimit) !== ''));

        $empQuery = Employee::query()->active();
        $this->applyStationLimitToQuery($empQuery, $stationLimit);
        $employees = $empQuery->get(['id', 'nik', 'contract_type', 'contract_end', 'id_card_expiry']);
        $nikSet = [];
        $contractDue = 0;
        $idCardDue = 0;

        foreach ($employees as $e) {
            $k = strtoupper(trim((string) $e->nik));
            if ($k !== '') {
                $nikSet[$k] = true;
            }
            if ($e->contract_type !== 'PKWTT' && $e->contract_end && $e->contract_end->toDateString() <= $cutoff) {
                $contractDue++;
            }
            if ($e->id_card_expiry && $e->id_card_expiry->toDateString() <= $cutoff) {
                $idCardDue++;
            }
        }

        $separatedEmps = Employee::query()->separated()->get(['id', 'nik']);
        $separatedIds = $separatedEmps->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $separatedNiks = [];
        foreach ($separatedEmps as $sepEmp) {
            $cleanSep = strtoupper(trim((string) $sepEmp->nik));
            if ($cleanSep !== '') {
                $separatedNiks[$cleanSep] = true;
            }
        }

        $pasDue = 0;
        $asmDue = 0;
        RegistryRecord::query()
            ->whereIn('module', ['pas', 'assess_internal', 'assess_hc'])
            ->whereNotNull('due_date')
            ->where('due_date', '<', $cutoffNext)
            ->get(['module', 'due_date', 'data'])
            ->each(function (RegistryRecord $r) use ($hasStationScope, $nikSet, $separatedNiks, &$pasDue, &$asmDue): void {
                $k = strtoupper(trim((string) ($r->data['nik'] ?? '')));
                if ($k !== '' && isset($separatedNiks[$k])) {
                    return;
                }
                if ($hasStationScope && ($k === '' || ! isset($nikSet[$k]))) {
                    return;
                }
                if ($r->module === 'pas') {
                    $pasDue++;
                } else {
                    $asmDue++;
                }
            });

        $hasUnlinked = DB::table('employee_trainings')->whereNull('employee_id')->exists();
        $trQuery = DB::table('employee_trainings as et')
            ->whereNotNull('et.expiry_date')
            ->where('et.expiry_date', '<', $cutoffNext);
        if ($separatedIds !== []) {
            $sepNikList = array_keys($separatedNiks);
            if (! $hasUnlinked) {
                foreach (array_chunk($separatedIds, 450) as $chunk) {
                    $trQuery->whereNotIn('et.employee_id', $chunk);
                }
            } else {
                $trQuery->where(function ($sub) use ($separatedIds, $sepNikList): void {
                    $sub->where(function ($linked) use ($separatedIds): void {
                        $linked->whereNotNull('et.employee_id');
                        foreach (array_chunk($separatedIds, 450) as $chunk) {
                            $linked->whereNotIn('et.employee_id', $chunk);
                        }
                    })->orWhere(function ($unlinked) use ($sepNikList): void {
                        $unlinked->whereNull('et.employee_id');
                        foreach (array_chunk($sepNikList, 450) as $chunk) {
                            $unlinked->whereNotIn(DB::raw('UPPER(TRIM(et.employee_nik))'), $chunk);
                        }
                    });
                });
            }
        }
        $this->applyStationLimitToQuery($trQuery, $stationLimit, 'UPPER(et.station)');
        $trainingDue = (int) $trQuery->count();

        return [
            'total' => $pasDue + $contractDue + $idCardDue + $trainingDue + $asmDue,
            'pas' => $pasDue,
            'contract' => $contractDue,
            'id_card' => $idCardDue,
            'training' => $trainingDue,
            'assessment' => $asmDue,
        ];
    }

    /** @return array{0: string, 1: string} */
    private function resolveScopeWindow(string $date): array
    {
        $anchor = Carbon::parse($date);

        return match ($this->alertScope) {
            'week' => [$anchor->copy()->startOfWeek(Carbon::MONDAY)->toDateString(), $anchor->copy()->endOfWeek(Carbon::SUNDAY)->toDateString()],
            'month' => [$anchor->copy()->startOfMonth()->toDateString(), $anchor->copy()->endOfMonth()->toDateString()],
            default => [$date, $date],
        };
    }
}
