<?php

namespace App\Livewire\Modules\Workforce;

use App\Livewire\Concerns\HasWorkforceDiscrepancies;
use App\Livewire\Concerns\HasWorkforceScheduleRequests;
use App\Models\Employee;
use App\Models\RegistryRecord;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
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

    #[Url(as: 'top_cat')]
    public string $topCategory = 'sakit';

    #[Url(as: 'sta')]
    public string $station = '';

    #[Url(as: 'tm')]
    public string $team = '';

    public function mount(): void
    {
        abort_unless($this->canView(), 403);

        if ($this->activeDate === '') {
            $today = now()->toDateString();
            $hasToday = RosterEntry::whereDate('work_date', $today)->exists();
            $latest = $hasToday ? $today : RosterEntry::max('work_date');
            $this->activeDate = $latest ? Carbon::parse($latest)->toDateString() : $today;
        }
    }

    public function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->canAny([
            'kpi.view',
            'hr.view',
            'attendance.view',
            'workforce.request',
            'workforce.approve',
            'menu.production',
            'menu.painting',
            'menu.cleaning',
            'registry.assess_internal.view',
            'registry.assess_hc.view',
        ]);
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

    public function updatingStation(): void
    {
        $this->resetPage();
    }

    public function updatingTeam(): void
    {
        $this->resetPage();
    }

    public function render(
        RosterManpowerService $manpowerService,
        RosterScheduleRequestService $requestService,
        AnnualLeaveService $annualLeaveService,
    ) {
        $date = $this->activeDate ?: now()->toDateString();
        $staLimit = $this->workforceStationLimit() ?: ($this->station !== '' ? strtoupper(trim($this->station)) : null);
        $teamLimit = $this->team !== '' ? strtoupper(trim($this->team)) : null;

        [$rangeFrom, $rangeTo] = $this->resolveScopeWindow($date);

        $selectedMonth = $this->topMonth !== ''
            ? $this->topMonth
            : Carbon::parse($date)->format('Y-m');
        $topMonthCarbon = Carbon::parse($selectedMonth.'-01');
        $topMonthFrom = $topMonthCarbon->copy()->startOfMonth()->toDateString();
        $topMonthTo = $topMonthCarbon->copy()->endOfMonth()->toDateString();

        $daily = $manpowerService->dailySummary($date, $staLimit, $teamLimit);
        $crossSummary = $requestService->crossModuleSummary($date, $staLimit);
        $alerts = $manpowerService->unrecordedRosterAlerts($rangeFrom, $rangeTo, $staLimit, $teamLimit, capAtToday: false);
        $leaveSummary = $manpowerService->leaveAndSickSummary($rangeFrom, $rangeTo, $staLimit, $teamLimit);
        $periodRollup = $manpowerService->attendanceAndRosterPeriodRollup($rangeFrom, $rangeTo, $staLimit, $teamLimit);
        $monthlyRollup = $manpowerService->attendanceAndRosterPeriodRollup($topMonthFrom, $topMonthTo, $staLimit, $teamLimit);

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
            ->when($staLimit, fn ($q) => $q->whereRaw('UPPER(station) = ?', [$staLimit]))
            ->when($teamLimit, fn ($q) => $q->whereRaw('UPPER(team) = ?', [$teamLimit]))
            ->orderBy('start_date')
            ->limit(15)
            ->get();

        $pendingDivMap = $this->resolveRequestDivisionMap($pendingQueue);

        $requests = $this->tab === 'requests'
            ? $this->queryWorkforceRequests(null, $staLimit)->paginate($this->clampedReqPerPage())
            : $pendingQueue;

        $employeeDirectory = $this->showRequestModal
            ? $requestService->employeeDirectory($this->workforceStationLimits())
            : [];

        $categoriesByModule = [
            RosterScheduleRequest::MODULE_TRAINING => $this->workforceCategoriesFor(RosterScheduleRequest::MODULE_TRAINING),
            RosterScheduleRequest::MODULE_SPD => $this->workforceCategoriesFor(RosterScheduleRequest::MODULE_SPD),
            RosterScheduleRequest::MODULE_ASSESSMENT => $this->workforceCategoriesFor(RosterScheduleRequest::MODULE_ASSESSMENT),
        ];

        return view('livewire.modules.workforce.dashboard', [
            'date' => $date,
            'rangeFrom' => $rangeFrom,
            'rangeTo' => $rangeTo,
            'exportStation' => $staLimit ?? '',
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
            'expiryQuickSummary' => $this->fiveDomainExpirySummary($staLimit),
            'periodRollup' => $periodRollup,
            'topMonth' => $selectedMonth,
            'topMonthFrom' => $topMonthFrom,
            'topMonthTo' => $topMonthTo,
            'topCategory' => $topCategory,
            'topList' => $topList,
            'annualLeaveMap' => $annualLeaveMap,
            'monthlyRollup' => $monthlyRollup,
            'headcountStats' => $this->personnelHeadcountSummary($staLimit),
        ])->layout('components.layouts.app', ['title' => 'Workforce Dashboard']);
    }

    /** @return array<string, int> */
    private function personnelHeadcountSummary(?string $stationLimit = null): array
    {
        $q = Employee::query();
        if ($stationLimit) {
            $q->whereRaw('UPPER(station) = ?', [$stationLimit]);
        }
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

    /** @return array<string, int> */
    private function fiveDomainExpirySummary(?string $stationLimit = null): array
    {
        $cutoff = today()->addMonthsNoOverflow(4)->toDateString();

        $cutoffNext = today()->addMonthsNoOverflow(4)->addDay()->toDateString();

        $empQuery = Employee::query()->active();
        if ($stationLimit) {
            $empQuery->whereRaw('UPPER(station) = ?', [$stationLimit]);
        }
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
            ->each(function (RegistryRecord $r) use ($stationLimit, $nikSet, $separatedNiks, &$pasDue, &$asmDue): void {
                $k = strtoupper(trim((string) ($r->data['nik'] ?? '')));
                if ($k !== '' && isset($separatedNiks[$k])) {
                    return;
                }
                if ($stationLimit && ($k === '' || ! isset($nikSet[$k]))) {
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
        if ($stationLimit) {
            $trQuery->whereRaw('UPPER(et.station) = ?', [$stationLimit]);
        }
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
