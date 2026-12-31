<?php

namespace App\Livewire\Modules\Workforce;

use App\Helpers\RoleHelper;
use App\Livewire\Concerns\HasWorkforceDiscrepancies;
use App\Livewire\Concerns\HasWorkforceScheduleRequests;
use App\Models\CbmStation;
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

    public string $resignPeriod = 'all';

    public string $resignMonth = '';

    public bool $showResignModal = false;

    public string $resignModalMonthFilter = '';

    public string $resignModalStaFilter = '';

    public string $resignModalSearch = '';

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

        $this->resignMonth = $this->clampResignMonth($this->resignMonth);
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

    public function setResignPeriod(string $period): void
    {
        $this->resignPeriod = in_array($period, ['all', 'month', 'year'], true) ? $period : 'all';
    }

    public function updatedResignMonth(): void
    {
        $this->resignMonth = $this->clampResignMonth($this->resignMonth);
    }

    public function openResignModal(?string $monthFilter = null, ?string $staFilter = null): void
    {
        $this->showResignModal = true;
        $this->resignModalMonthFilter = trim((string) ($monthFilter ?? ''));
        $this->resignModalStaFilter = strtoupper(trim((string) ($staFilter ?? '')));
        $this->resignModalSearch = '';
    }

    public function closeResignModal(): void
    {
        $this->showResignModal = false;
        $this->resignModalMonthFilter = '';
        $this->resignModalStaFilter = '';
        $this->resignModalSearch = '';
    }

    public function setResignModalMonthFilter(string $ym): void
    {
        $clean = trim($ym);
        $this->resignModalMonthFilter = $this->resignModalMonthFilter === $clean ? '' : $clean;
    }

    public function setResignModalStaFilter(string $sta): void
    {
        $clean = strtoupper(trim($sta));
        $this->resignModalStaFilter = $this->resignModalStaFilter === $clean ? '' : $clean;
    }

    private function clampResignMonth(?string $raw): string
    {
        $maxMonth = now()->format('Y-m');
        $val = trim((string) $raw);
        if (preg_match('/^\d{4}-\d{2}$/', $val) !== 1) {
            return $maxMonth;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $val.'-01')->format('Y-m');
        } catch (\Throwable) {
            return $maxMonth;
        }

        return $parsed > $maxMonth ? $maxMonth : $parsed;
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
            $resignSummary = $this->resignMonitoringSummary($staScope, $teamLimit);
            $resignModalRows = [];
            if ($this->showResignModal) {
                $rmMonth = trim($this->resignModalMonthFilter);
                $rmSta = strtoupper(trim($this->resignModalStaFilter));
                $rmNeedle = mb_strtolower(trim($this->resignModalSearch));
                foreach ($resignSummary['all_items'] as $rItem) {
                    if ($rmMonth !== '' && $rItem['resign_month'] !== $rmMonth) {
                        continue;
                    }
                    if ($rmSta !== '' && $rItem['station'] !== $rmSta) {
                        continue;
                    }
                    if ($rmNeedle !== '') {
                        $haystack = mb_strtolower(implode(' ', [
                            $rItem['name'] ?? '',
                            $rItem['nik'] ?? '',
                            $rItem['station'] ?? '',
                            $rItem['korhub'] ?? '',
                            $rItem['division'] ?? '',
                            $rItem['position'] ?? '',
                            $rItem['reason'] ?? '',
                            $rItem['resign_date_label'] ?? '',
                        ]));
                        if (! str_contains($haystack, $rmNeedle)) {
                            continue;
                        }
                    }
                    $resignModalRows[] = $rItem;
                }
            }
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
            $resignSummary = [
                'total_all' => 0,
                'pkwtt_count' => 0,
                'pkwt_count' => 0,
                'current_month_ym' => now()->format('Y-m'),
                'current_month_label' => now()->locale('id')->translatedFormat('F Y'),
                'current_month_count' => 0,
                'selected_month_ym' => $this->clampResignMonth($this->resignMonth),
                'selected_month_label' => '',
                'selected_month_count' => 0,
                'current_year' => now()->format('Y'),
                'current_year_count' => 0,
                'latest_resign_label' => '-',
                'latest_resign_name' => '',
                'peak_month_label' => '-',
                'by_month' => [],
                'by_station' => [],
                'by_division' => [],
                'filtered_items' => [],
                'preview_items' => [],
                'all_items' => [],
            ];
            $resignModalRows = [];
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
            'resignSummary' => $resignSummary,
            'resignModalRows' => $resignModalRows,
            'resignMaxMonth' => now()->format('Y-m'),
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
     * Build scoped resignation summary (totals, monthly timeline, STA/division breakdown, and list).
     *
     * @param  string|array<int, string>|null  $stationLimit
     * @return array<string, mixed>
     */
    private function resignMonitoringSummary(string|array|null $stationLimit = null, ?string $teamLimit = null): array
    {
        $q = Employee::query()
            ->with(['division:id,name', 'position:id,name'])
            ->where(static function ($sub): void {
                $sub->whereNotNull('resign_date')
                    ->orWhereRaw("LOWER(TRIM(COALESCE(status, ''))) = 'resign'");
            });
        $this->applyStationLimitToQuery($q, $stationLimit);

        $rows = $q->get([
            'id',
            'nik',
            'name',
            'station',
            'division_id',
            'position_id',
            'job_title',
            'contract_type',
            'status',
            'join_date',
            'resign_date',
            'resign_reason',
        ]);

        // Build station => KORHUB lookup once
        $stationToKorhub = [];
        $korhubMap = CbmStation::korhubStationMap();
        foreach (RoleHelper::KORHUB_STATIONS as $khKey => $defaultCodes) {
            if ($khKey === RoleHelper::KORHUB_PAINTING) {
                continue;
            }
            $codes = $korhubMap[$khKey] ?? $defaultCodes;
            foreach ($codes as $rawCode) {
                $c = strtoupper(trim((string) $rawCode));
                if ($c !== '' && ! isset($stationToKorhub[$c])) {
                    $stationToKorhub[$c] = $khKey;
                }
            }
        }

        $teamUpper = ($teamLimit !== null && trim($teamLimit) !== '') ? strtoupper(trim($teamLimit)) : null;
        $today = today();
        $currentMonthYm = $today->format('Y-m');
        $currentMonthLabel = $today->locale('id')->translatedFormat('F Y');
        $currentYear = $today->format('Y');
        $selectedMonthYm = $this->clampResignMonth($this->resignMonth);
        $this->resignMonth = $selectedMonthYm;
        $selectedMonthLabel = Carbon::createFromFormat('Y-m-d', $selectedMonthYm.'-01')
            ->locale('id')
            ->translatedFormat('F Y');

        $allItems = [];
        $pkwttCount = 0;
        $pkwtCount = 0;
        $currentMonthCount = 0;
        $selectedMonthCount = 0;
        $currentYearCount = 0;
        $byMonthMap = [];
        $byStationMap = [];
        $byDivisionMap = [];
        $peakCandidates = [];

        foreach ($rows as $emp) {
            $divName = trim((string) ($emp->division?->name ?? ''));
            $posName = trim((string) ($emp->position?->name ?: ($emp->job_title ?? '')));

            if ($teamUpper !== null) {
                $canonicalTeam = Employee::canonicalTeamFor($divName !== '' ? $divName : null, $posName !== '' ? $posName : null);
                if (strtoupper(trim((string) $canonicalTeam)) !== $teamUpper) {
                    continue;
                }
            }

            $sta = strtoupper(trim((string) ($emp->station ?? '')));
            if ($sta === '') {
                $sta = '-';
            }
            $korhub = $sta !== '-' ? ($stationToKorhub[$sta] ?? '-') : '-';
            $contractType = strtoupper(trim((string) ($emp->contract_type ?? '')));
            if ($contractType === 'PKWTT') {
                $pkwttCount++;
            } else {
                $pkwtCount++;
                if ($contractType === '') {
                    $contractType = '-';
                }
            }

            $resignDate = $emp->resign_date;
            $joinDate = $emp->join_date;
            if ($resignDate !== null) {
                $resignDateStr = $resignDate->toDateString();
                $resignDateLabel = $resignDate->locale('id')->translatedFormat('d M Y');
                $resignMonth = $resignDate->format('Y-m');
                $resignMonthLabel = $resignDate->locale('id')->translatedFormat('M Y');

                $diffDays = (int) $resignDate->copy()->startOfDay()->diffInDays($today, false);
                $relativeLabel = match (true) {
                    $diffDays === 0 => 'Hari Ini',
                    $diffDays === 1 => 'Kemarin',
                    $diffDays > 1 => $diffDays.' hari lalu',
                    default => '',
                };

                if ($resignMonth === $currentMonthYm) {
                    $currentMonthCount++;
                }
                if ($resignMonth === $selectedMonthYm) {
                    $selectedMonthCount++;
                }
                if ($resignDate->format('Y') === $currentYear) {
                    $currentYearCount++;
                    $peakCandidates[$resignMonth] = ($peakCandidates[$resignMonth] ?? 0) + 1;
                }
            } else {
                $resignDateStr = '';
                $resignDateLabel = 'Belum diisi';
                $resignMonth = 'unknown';
                $resignMonthLabel = 'Tanpa Tanggal';
                $relativeLabel = '';
            }

            $tenureLabel = $this->formatTenureLabel($joinDate, $resignDate);

            if (! isset($byMonthMap[$resignMonth])) {
                $byMonthMap[$resignMonth] = [
                    'ym' => $resignMonth,
                    'label' => $resignMonthLabel,
                    'count' => 0,
                ];
            }
            $byMonthMap[$resignMonth]['count']++;

            if (! isset($byStationMap[$sta])) {
                $byStationMap[$sta] = [
                    'code' => $sta,
                    'korhub' => $korhub,
                    'count' => 0,
                ];
            }
            $byStationMap[$sta]['count']++;

            $divKey = $divName !== '' ? $divName : 'Tanpa Divisi';
            $byDivisionMap[$divKey] = ($byDivisionMap[$divKey] ?? 0) + 1;

            $allItems[] = [
                'nik' => strtoupper(trim((string) $emp->nik)),
                'name' => trim((string) $emp->name),
                'station' => $sta,
                'korhub' => $korhub,
                'division' => $divName !== '' ? $divName : '-',
                'position' => $posName !== '' ? $posName : '-',
                'contract_type' => $contractType,
                'join_date' => $joinDate?->toDateString() ?? '',
                'resign_date' => $resignDateStr,
                'resign_date_label' => $resignDateLabel,
                'resign_month' => $resignMonth,
                'resign_month_label' => $resignMonthLabel,
                'relative_label' => $relativeLabel,
                'tenure_label' => $tenureLabel,
                'reason' => trim((string) ($emp->resign_reason ?? '')),
            ];
        }

        usort($allItems, static function (array $a, array $b): int {
            $da = $a['resign_date'] !== '' ? $a['resign_date'] : '0000-00-00';
            $db = $b['resign_date'] !== '' ? $b['resign_date'] : '0000-00-00';
            if ($da !== $db) {
                return strcmp($db, $da);
            }

            return strcmp($a['name'], $b['name']);
        });

        // Sort monthly timeline descending, keeping 'unknown' at the end
        $byMonth = array_values($byMonthMap);
        usort($byMonth, static function (array $a, array $b): int {
            if ($a['ym'] === 'unknown') {
                return 1;
            }
            if ($b['ym'] === 'unknown') {
                return -1;
            }

            return strcmp($b['ym'], $a['ym']);
        });

        $byStation = array_values($byStationMap);
        usort($byStation, static fn (array $a, array $b): int => [$b['count'], $a['code']] <=> [$a['count'], $b['code']]);

        $byDivision = [];
        foreach ($byDivisionMap as $dName => $dCount) {
            $byDivision[] = ['name' => $dName, 'count' => $dCount];
        }
        usort($byDivision, static fn (array $a, array $b): int => [$b['count'], $a['name']] <=> [$a['count'], $b['name']]);

        $latestDated = null;
        foreach ($allItems as $it) {
            if ($it['resign_date'] !== '') {
                $latestDated = $it;
                break;
            }
        }

        $peakSource = $peakCandidates;
        if ($peakSource === []) {
            foreach ($byMonth as $mRow) {
                if ($mRow['ym'] !== 'unknown') {
                    $peakSource[$mRow['ym']] = $mRow['count'];
                }
            }
        }
        $peakMonthLabel = '-';
        if ($peakSource !== []) {
            arsort($peakSource);
            $peakYm = (string) array_key_first($peakSource);
            $peakCnt = $peakSource[$peakYm];
            $peakMonthLabel = ($byMonthMap[$peakYm]['label'] ?? $peakYm).' ('.$peakCnt.')';
        }

        $period = in_array($this->resignPeriod, ['all', 'month', 'year'], true) ? $this->resignPeriod : 'all';
        $filteredItems = array_values(array_filter($allItems, static function (array $it) use ($period, $selectedMonthYm, $currentYear): bool {
            return match ($period) {
                'month' => $it['resign_month'] === $selectedMonthYm,
                'year' => $it['resign_date'] !== '' && substr($it['resign_date'], 0, 4) === $currentYear,
                default => true,
            };
        }));

        return [
            'total_all' => count($allItems),
            'pkwtt_count' => $pkwttCount,
            'pkwt_count' => $pkwtCount,
            'current_month_ym' => $currentMonthYm,
            'current_month_label' => $currentMonthLabel,
            'current_month_count' => $currentMonthCount,
            'selected_month_ym' => $selectedMonthYm,
            'selected_month_label' => $selectedMonthLabel,
            'selected_month_count' => $selectedMonthCount,
            'current_year' => $currentYear,
            'current_year_count' => $currentYearCount,
            'latest_resign_label' => $latestDated['resign_date_label'] ?? '-',
            'latest_resign_name' => $latestDated['name'] ?? '',
            'peak_month_label' => $peakMonthLabel,
            'by_month' => $byMonth,
            'by_station' => $byStation,
            'by_division' => $byDivision,
            'filtered_items' => $filteredItems,
            'preview_items' => array_slice($filteredItems, 0, 5),
            'all_items' => $allItems,
        ];
    }

    private function formatTenureLabel(?Carbon $joinDate, ?Carbon $resignDate): string
    {
        if (! $joinDate || ! $resignDate || $resignDate->lt($joinDate)) {
            return '-';
        }

        $diff = $joinDate->diff($resignDate);
        $years = (int) $diff->y;
        $months = (int) $diff->m;

        if ($years > 0 && $months > 0) {
            return "{$years} thn {$months} bln";
        }
        if ($years > 0) {
            return "{$years} thn";
        }
        if ($months > 0) {
            return "{$months} bln";
        }

        return '< 1 bln';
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
