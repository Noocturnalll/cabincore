<?php

namespace App\Livewire\Modules\Spd;

use App\Exports\WorkforceRequestsExport;
use App\Livewire\Concerns\HasWorkforceDiscrepancies;
use App\Livewire\Concerns\HasWorkforceScheduleRequests;
use App\Models\Division;
use App\Models\Employee;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Services\Roster\RosterManpowerService;
use App\Services\Roster\RosterScheduleRequestService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use HasWorkforceDiscrepancies, HasWorkforceScheduleRequests, WithPagination;

    #[Url(as: 'tab')]
    public string $tab = 'dashboard';

    #[Url(as: 'd')]
    public string $activeDate = '';

    #[Url(as: 'm')]
    public string $month = '';

    #[Url(as: 'sta')]
    public string $station = '';

    public string $logSearch = '';

    public string $logDivisionFilter = '';

    public string $logTeamFilter = '';

    public int $logPerPage = 30;

    public function mount(): void
    {
        abort_unless($this->canView(), 403);

        $today = now()->toDateString();
        if ($this->activeDate === '') {
            $hasToday = RosterEntry::whereDate('work_date', $today)->exists();
            $latest = $hasToday ? $today : RosterEntry::max('work_date');
            $this->activeDate = $latest ? Carbon::parse($latest)->toDateString() : $today;
        }
        if ($this->month === '') {
            $this->month = substr($this->activeDate, 0, 7);
        }
        $this->reqModuleType = RosterScheduleRequest::MODULE_SPD;
    }

    protected function defaultWorkforceModuleType(): string
    {
        return RosterScheduleRequest::MODULE_SPD;
    }

    public function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->canAny([
            'workforce.request',
            'workforce.approve',
            'hr.view',
            'attendance.view',
            'kpi.view',
            'menu.production',
            'menu.painting',
            'menu.cleaning',
        ]);
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['dashboard', 'requests', 'roster_log'], true) ? $tab : 'dashboard';
        $this->resetPage();
    }

    public function updatingStation(): void
    {
        $this->resetPage();
    }

    public function updatingLogSearch(): void
    {
        $this->resetPage();
    }

    public function updatingLogDivisionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingLogTeamFilter(): void
    {
        $this->resetPage();
    }

    public function updatingLogPerPage(): void
    {
        $this->resetPage();
    }

    public function resetLogFilters(): void
    {
        $this->logSearch = '';
        $this->logDivisionFilter = '';
        $this->logTeamFilter = '';
        $this->resetPage();
    }

    public function exportSpdExcel()
    {
        abort_unless($this->canView(), 403);

        $date = $this->activeDate ?: now()->toDateString();
        $month = preg_match('/^\d{4}-\d{2}$/', $this->month) ? $this->month : substr($date, 0, 7);
        $staLimit = $this->workforceStationLimit() ?: ($this->station !== '' ? strtoupper(trim($this->station)) : null);

        $requests = $this->queryWorkforceRequests(RosterScheduleRequest::MODULE_SPD, $staLimit)->get();
        $rosterLog = $this->rosterLogQuery($staLimit, $month)->get();

        $metadata = [
            'Station Scope' => $staLimit ?: ($this->reqStationFilter !== '' ? strtoupper(trim($this->reqStationFilter)) : 'All Stations'),
            'Roster Log Month' => $month,
            'Synced Roster Entries' => number_format($rosterLog->count()).' entries',
        ];
        $suffix = $staLimit ? "-{$staLimit}" : '';

        return Excel::download(
            new WorkforceRequestsExport(
                $requests,
                $metadata,
                'OFFICIAL TRAVEL (SPD) REPORT - '.$month,
                'SPD Requests',
                $rosterLog
            ),
            "SPD-Report-{$month}{$suffix}.xlsx"
        );
    }

    private function rosterLogQuery(?string $staLimit, string $month): Builder
    {
        $startMonth = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->toDateString();
        $endMonth = Carbon::createFromFormat('Y-m', $month)->endOfMonth()->toDateString();
        $divId = $this->logDivisionFilter !== '' ? (int) $this->logDivisionFilter : null;
        $teamVal = $this->logTeamFilter !== '' ? strtoupper(trim($this->logTeamFilter)) : null;

        return RosterEntry::query()
            ->where('shift_code', 'SPD')
            ->whereDate('work_date', '>=', $startMonth)
            ->whereDate('work_date', '<=', $endMonth)
            ->when($staLimit, fn (Builder $q) => $q->whereRaw('UPPER(station) = ?', [$staLimit]))
            ->when($teamVal, fn (Builder $q) => $q->whereRaw('UPPER(team) = ?', [$teamVal]))
            ->when($divId, function (Builder $q) use ($divId): void {
                $q->whereIn(
                    DB::raw('UPPER(TRIM(employee_id))'),
                    Employee::where('division_id', $divId)->selectRaw('UPPER(TRIM(nik))')
                );
            })
            ->when($this->logSearch !== '', function (Builder $q): void {
                $needle = '%'.trim($this->logSearch).'%';
                $q->where(function (Builder $sub) use ($needle): void {
                    $sub->where('employee_id', 'like', $needle)
                        ->orWhere('employee_name', 'like', $needle)
                        ->orWhere('station', 'like', $needle)
                        ->orWhere('position', 'like', $needle)
                        ->orWhere('team', 'like', $needle)
                        ->orWhere('notes', 'like', $needle);
                });
            })
            ->orderByDesc('work_date')
            ->orderBy('station')
            ->orderBy('employee_name');
    }

    public function render(RosterManpowerService $manpowerService, RosterScheduleRequestService $requestService)
    {
        $date = $this->activeDate ?: now()->toDateString();
        $month = preg_match('/^\d{4}-\d{2}$/', $this->month) ? $this->month : substr($date, 0, 7);
        $staLimit = $this->workforceStationLimit() ?: ($this->station !== '' ? strtoupper(trim($this->station)) : null);

        $crossSummary = $requestService->crossModuleSummary($date, $staLimit);
        $alerts = $this->tab === 'dashboard'
            ? $manpowerService->unrecordedRosterAlerts($date, $date, $staLimit, capAtToday: false)
            : ['pending' => [], 'resolved' => [], 'summary' => ['unresolved' => 0]];
        $leaveSummary = $this->tab === 'dashboard'
            ? $manpowerService->leaveAndSickSummary($date, $date, $staLimit)
            : ['cuti_count' => 0, 'sakit_count' => 0, 'cuti_items' => [], 'sakit_items' => []];

        $requests = $this->queryWorkforceRequests(RosterScheduleRequest::MODULE_SPD, $staLimit)->scrollPaginate($this->clampedReqPerPage());

        $activeTodaySpd = RosterScheduleRequest::query()
            ->with(['approver:id,name', 'employee.division:id,name'])
            ->where('module_type', RosterScheduleRequest::MODULE_SPD)
            ->where('status', RosterScheduleRequest::STATUS_APPROVED)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->when($staLimit, fn ($q) => $q->whereRaw('UPPER(station) = ?', [$staLimit]))
            ->orderBy('station')
            ->orderBy('employee_name')
            ->get();

        $activeSpdDivMap = $this->tab === 'dashboard'
            ? $this->resolveRequestDivisionMap($activeTodaySpd)
            : [];

        $rosterLog = collect();
        $rosterLogProfiles = [];
        if ($this->tab === 'roster_log') {
            $logPerPage = in_array($this->logPerPage, [15, 30, 50, 100, 1000], true) ? $this->logPerPage : 30;
            $rosterLog = $this->rosterLogQuery($staLimit, $month)->scrollPaginate($logPerPage);

            $rosterLogProfiles = $manpowerService->resolveEmployeeProfileMap(
                $rosterLog->getCollection()->pluck('employee_id')->all()
            );
        }

        $employeeDirectory = $this->showRequestModal
            ? $requestService->employeeDirectory($this->workforceStationLimits())
            : [];

        return view('livewire.modules.spd.index', [
            'date' => $date,
            'month' => $month,
            'crossSummary' => $crossSummary,
            'spdStats' => $crossSummary['spd'],
            'activeTodaySpd' => $activeTodaySpd,
            'activeSpdDivMap' => $activeSpdDivMap,
            'alerts' => $alerts,
            'leaveSummary' => $leaveSummary,
            'requests' => $requests,
            'rosterLog' => $rosterLog,
            'rosterLogProfiles' => $rosterLogProfiles,
            'divisions' => Division::where('status', 'Aktif')->orderBy('name')->get(['id', 'name']),
            'stationOptions' => $manpowerService->availableStations($this->workforceStationLimits()),
            'teamOptions' => $manpowerService->availableTeams(),
            'employeeDirectory' => $employeeDirectory,
            'categories' => $this->workforceCategoriesFor(RosterScheduleRequest::MODULE_SPD),
            'seesAllStations' => $this->seesAllWorkforceStations(),
            'canRequest' => $this->canRequestWorkforce(),
            'canApprove' => $this->canApproveWorkforce(),
            'canResolve' => $this->canResolveWorkforce(),
        ])->layout('components.layouts.app', ['title' => 'Official Travel (SPD)']);
    }
}
