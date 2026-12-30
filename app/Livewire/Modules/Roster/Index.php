<?php

namespace App\Livewire\Modules\Roster;

use App\Exports\RosterDailyExport;
use App\Exports\RosterDrLinkageExport;
use App\Exports\RosterMonthlyDualExport;
use App\Exports\RosterWeeklyExport;
use App\Exports\RosterWorkbookExport;
use App\Livewire\Concerns\HasWorkforceDiscrepancies;
use App\Models\CbmStation;
use App\Models\Employee;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Services\Auth\ModulePermissionService;
use App\Services\Roster\RosterImporter;
use App\Services\Roster\RosterManpowerService;
use App\Services\Roster\RosterScheduleRequestService;
use App\Support\ScrollPaginator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use HasWorkforceDiscrepancies, WithFileUploads;

    #[Url(as: 'tab')]
    public string $tab = 'daily';

    #[Url(as: 'd')]
    public string $date = '';

    #[Url(as: 'm')]
    public string $month = '';

    #[Url(as: 'sta')]
    public string $station = '';

    #[Url(as: 'tm')]
    public string $team = '';

    #[Url(as: 'aoc')]
    public string $aoc = '';

    #[Url(as: 'spv')]
    public string $supervisor = '';

    #[Url(as: 'cat')]
    public string $categoryFilter = '';

    #[Url(as: 'dr')]
    public string $drScope = 'month';

    #[Url(as: 'vm')]
    public string $matrixViewMode = 'dual'; // dual | roster | kehadiran

    public string $search = '';

    public int $perPage = 25;

    public int $dailyPage = 1;

    public int $monthlyPage = 1;

    public int $drPage = 1;

    public $importFile = null;

    public bool $showImportModal = false;

    /** @var array<string, mixed>|null */
    public ?array $lastImportStats = null;

    public bool $showEditModal = false;

    public string $editEmployeeId = '';

    public string $editEmployeeName = '';

    public string $editStation = '';

    public string $editTeam = '';

    public string $editPosition = '';

    public string $editDate = '';

    public string $editShiftCode = '';

    public string $editNotes = '';

    public bool $showBulkModal = false;

    public string $bulkEmployeeId = '';

    public string $bulkStation = '';

    public string $bulkTeam = '';

    public string $bulkFromDate = '';

    public string $bulkToDate = '';

    public string $bulkShiftCode = 'TRN';

    public string $bulkNotes = '';

    public bool $showDrModal = false;

    public string $drEmployeeId = '';

    public string $drEmployeeName = '';

    public string $drFrom = '';

    public string $drTo = '';

    /** @var array<int, array<string, mixed>> */
    public array $drDetails = [];

    public function mount(): void
    {
        abort_unless($this->canView(), 403);

        if (! in_array($this->tab, ['dashboard', 'daily', 'weekly', 'monthly', 'daily_report'], true)) {
            $this->tab = 'daily';
        }

        $today = now()->toDateString();
        if ($this->date === '') {
            $hasToday = RosterEntry::where('work_date', '>=', $today)
                ->where('work_date', '<', now()->addDay()->toDateString())
                ->exists();
            $latest = $hasToday ? $today : RosterEntry::max('work_date');
            $this->date = $latest ? Carbon::parse($latest)->toDateString() : $today;
        }
        if ($this->month === '') {
            $this->month = substr($this->date, 0, 7);
        }
        $this->bulkFromDate = $this->date;
        $this->bulkToDate = $this->date;
    }

    public function canView(): bool
    {
        return ModulePermissionService::canView(auth()->user(), 'roster');
    }

    public function canManage(): bool
    {
        return ModulePermissionService::canManage(auth()->user(), 'roster');
    }

    /** @return array<int, string>|null */
    private function allowedStations(): ?array
    {
        return CbmStation::hrStationsForUser(auth()->user());
    }

    private function seesAllStations(): bool
    {
        return $this->allowedStations() === null;
    }

    /** @return string|array<int, string>|null */
    private function effectiveStationLimit(): string|array|null
    {
        $allowed = $this->allowedStations();
        $requested = $this->station !== '' ? strtoupper(trim($this->station)) : null;

        if ($allowed !== null) {
            if ($requested !== null && in_array($requested, $allowed, true)) {
                return $requested;
            }

            return $allowed;
        }

        return $requested;
    }

    /** @param string|array<int, string>|null $sta */
    private function stationSuffix(string|array|null $sta): string
    {
        if (is_array($sta)) {
            return ! empty($sta) ? ' '.implode(' ', array_slice($sta, 0, 3)) : '';
        }

        return $sta ? " {$sta}" : '';
    }

    /** @param string|array<int, string>|null $sta */
    private function stationLabel(string|array|null $sta): string
    {
        if (is_array($sta)) {
            return ! empty($sta) ? implode(', ', $sta) : 'None';
        }

        return $sta ?: 'All Stations';
    }

    private function resolveAllowedStationInput(string $requested): string
    {
        $clean = strtoupper(trim($requested));
        $allowed = $this->allowedStations();

        if ($allowed === null) {
            return $clean;
        }

        abort_unless($clean !== '' && in_array($clean, $allowed, true), 403);

        return $clean;
    }

    /** @param string|array<int, string>|null $staLimit */
    private function applyRosterStationLimit($query, string|array|null $staLimit, string $columnExpr = 'UPPER(station)'): void
    {
        if ($staLimit === null) {
            return;
        }

        $list = is_array($staLimit)
            ? array_values(array_unique(array_filter(array_map(static fn ($v): string => strtoupper(trim((string) $v)), $staLimit))))
            : (trim($staLimit) !== '' ? [strtoupper(trim($staLimit))] : []);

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

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['dashboard', 'daily', 'weekly', 'monthly', 'daily_report'], true) ? $tab : 'daily';
        $this->resetRosterPagination();
    }

    public function setDrScope(string $scope): void
    {
        $this->drScope = in_array($scope, ['date', 'week', 'month'], true) ? $scope : 'month';
        $this->drPage = 1;
    }

    public function setMatrixViewMode(string $mode): void
    {
        $this->matrixViewMode = in_array($mode, ['dual', 'roster', 'kehadiran'], true) ? $mode : 'dual';
    }

    public function updatedDate(string $value): void
    {
        if ($value !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            $this->month = substr($value, 0, 7);
        }
        $this->resetRosterPagination();
    }

    public function updatedMonth(string $value): void
    {
        if ($value !== '' && preg_match('/^\d{4}-\d{2}$/', $value) && substr($this->date, 0, 7) !== $value) {
            $this->date = $value.'-01';
        }
        $this->resetRosterPagination();
    }

    public function moveDate(int $days): void
    {
        $next = Carbon::parse($this->date ?: now()->toDateString())->addDays($days);
        $this->date = $next->toDateString();
        $this->month = $next->format('Y-m');
        $this->resetRosterPagination();
    }

    public function moveMonth(int $months): void
    {
        $next = Carbon::createFromFormat('Y-m', substr($this->month ?: now()->format('Y-m'), 0, 7))
            ->startOfMonth()
            ->addMonthsNoOverflow($months);
        $this->month = $next->format('Y-m');
        $this->date = $next->toDateString();
        $this->resetRosterPagination();
    }

    public function updatingStation(): void
    {
        $this->resetRosterPagination();
    }

    public function updatingTeam(): void
    {
        $this->resetRosterPagination();
    }

    public function updatingAoc(): void
    {
        $this->resetRosterPagination();
    }

    public function setAocFilter(string $aocCode): void
    {
        $next = strtoupper(trim($aocCode));
        $this->aoc = $this->aoc === $next ? '' : $next;
        $this->resetRosterPagination();
    }

    public function updatingSupervisor(): void
    {
        $this->resetRosterPagination();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetRosterPagination();
    }

    public function updatingSearch(): void
    {
        $this->resetRosterPagination();
    }

    public function updatingPerPage(): void
    {
        $this->resetRosterPagination();
    }

    public function setDailyPage(int $page): void
    {
        $this->dailyPage = max(1, $page);
    }

    public function setMonthlyPage(int $page): void
    {
        $this->monthlyPage = max(1, $page);
    }

    public function setDrPage(int $page): void
    {
        $this->drPage = max(1, $page);
    }

    private function resetRosterPagination(): void
    {
        $this->dailyPage = 1;
        $this->monthlyPage = 1;
        $this->drPage = 1;
    }

    public function resetFilters(): void
    {
        $this->station = '';
        $this->team = '';
        $this->aoc = '';
        $this->supervisor = '';
        $this->categoryFilter = '';
        $this->search = '';
        $this->resetRosterPagination();
    }

    public function openEditCell(
        string $employeeId,
        string $station,
        string $date,
        string $currentCode = 'OFF',
        ?string $notes = null,
        ?string $name = null,
        ?string $position = null,
        ?string $team = null
    ): void {
        abort_unless($this->canManage(), 403);

        $this->editEmployeeId = strtoupper(trim($employeeId));
        $this->editStation = strtoupper(trim($station));
        $this->editDate = $date;

        if ($name === null || $position === null || $team === null) {
            $existing = RosterEntry::where('employee_id', $this->editEmployeeId)
                ->where('station', $this->editStation)
                ->where('work_date', $date)
                ->first()
                ?? RosterEntry::where('employee_id', $this->editEmployeeId)->first();

            $name ??= $existing?->employee_name;
            $position ??= $existing?->position;
            $team ??= $existing?->team;
            $currentCode = $existing?->shift_code ?: $currentCode;
            $notes ??= $existing?->notes;
        }

        $this->editEmployeeName = $name ?: $this->editEmployeeId;
        $this->editShiftCode = strtoupper(trim($currentCode)) ?: 'OFF';
        $this->editNotes = (string) ($notes ?? '');
        $this->editPosition = (string) ($position ?? '');
        $this->editTeam = (string) ($team ?? '');
        $this->showEditModal = true;
    }

    public function pickEditCode(string $code): void
    {
        $this->editShiftCode = strtoupper(trim($code));
    }

    public function saveCellEdit(RosterManpowerService $service): void
    {
        abort_unless($this->canManage(), 403);

        $this->validate([
            'editEmployeeId' => ['required', 'string', 'max:30'],
            'editStation' => ['required', 'string', 'max:10'],
            'editDate' => ['required', 'date'],
            'editShiftCode' => ['required', 'string', 'max:12'],
            'editNotes' => ['nullable', 'string', 'max:255'],
        ]);

        $sta = $this->resolveAllowedStationInput($this->editStation);

        $entry = $service->updateScheduleCell(
            $this->editEmployeeId,
            $sta,
            $this->editDate,
            $this->editShiftCode,
            $this->editNotes !== '' ? $this->editNotes : null,
            $this->editEmployeeName ?: null,
            $this->editPosition !== '' && $this->editPosition !== '-' ? $this->editPosition : null,
            $this->editTeam !== '' && $this->editTeam !== '-' ? $this->editTeam : null
        );

        $this->showEditModal = false;
        session()->flash('success', "Updated {$this->editEmployeeName} ({$this->editDate}) schedule to {$entry->shift_code} (".($entry->shift ?: 'Non-Working').').');
    }

    public function openBulkModal(?string $employeeId = null, ?string $station = null): void
    {
        abort_unless($this->canManage(), 403);

        $lim = $this->effectiveStationLimit();
        $defaultSta = is_array($lim) ? ($lim[0] ?? '') : ($lim ?? '');

        $this->bulkEmployeeId = $employeeId ? strtoupper(trim($employeeId)) : '';
        $this->bulkStation = $station ? strtoupper(trim($station)) : $defaultSta;
        $this->bulkTeam = $this->team ?: '';
        $this->bulkFromDate = $this->date ?: now()->toDateString();
        $this->bulkToDate = $this->date ?: now()->toDateString();
        $this->bulkShiftCode = 'TR';
        $this->bulkNotes = '';
        $this->showBulkModal = true;
    }

    public function updatedBulkEmployeeId(string $value): void
    {
        if ($value === '') {
            return;
        }
        $latest = RosterEntry::where('employee_id', strtoupper(trim($value)))
            ->orderByDesc('work_date')
            ->first(['station', 'team']);
        if ($latest) {
            if ($this->bulkStation === '' || $this->seesAllStations()) {
                $this->bulkStation = strtoupper((string) $latest->station);
            }
            $this->bulkTeam = (string) ($latest->team ?? '');
        }
    }

    public function saveBulkEdit(RosterManpowerService $service): void
    {
        abort_unless($this->canManage(), 403);

        $this->validate([
            'bulkEmployeeId' => ['required', 'string', 'max:30'],
            'bulkStation' => ['required', 'string', 'max:10'],
            'bulkFromDate' => ['required', 'date'],
            'bulkToDate' => ['required', 'date'],
            'bulkShiftCode' => ['required', 'string', 'max:12'],
            'bulkNotes' => ['nullable', 'string', 'max:255'],
        ]);

        $sta = $this->resolveAllowedStationInput($this->bulkStation);

        $updated = $service->bulkUpdateRange(
            $this->bulkEmployeeId,
            $sta,
            $this->bulkFromDate,
            $this->bulkToDate,
            $this->bulkShiftCode,
            $this->bulkNotes !== '' ? $this->bulkNotes : null,
            null,
            null,
            $this->bulkTeam !== '' ? $this->bulkTeam : null
        );

        $this->showBulkModal = false;
        session()->flash('success', "Updated {$updated} day(s) ({$this->bulkShiftCode}) for ID {$this->bulkEmployeeId} at {$sta}.");
    }

    public function openImportModal(): void
    {
        abort_unless($this->canManage(), 403);
        $this->importFile = null;
        $this->showImportModal = true;
    }

    public function importWorkbook(): void
    {
        abort_unless($this->canManage(), 403);

        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls'],
        ]);

        $storedPath = $this->importFile->store('tmp-roster-imports');
        $fullPath = storage_path('app/'.$storedPath);
        if (! file_exists($fullPath)) {
            $fullPath = storage_path('app/private/'.$storedPath);
        }

        try {
            $stats = (new RosterImporter)->import($fullPath);
            $this->lastImportStats = $stats;
            if (! empty($stats['from'])) {
                $this->date = $stats['from'];
                $this->month = substr($stats['from'], 0, 7);
            }
            $this->showImportModal = false;
            $this->importFile = null;
            $attendancePart = ($stats['attendance_entries'] ?? 0) > 0
                ? ", {$stats['attendance_entries']} attendance records"
                : '';
            session()->flash(
                'success',
                "Roster import complete: {$stats['stations']} stations, {$stats['entries']} schedule entries{$attendancePart} ({$stats['from']} to {$stats['to']}), duplicates skipped: {$stats['duplicates']}."
            );
        } finally {
            @unlink($fullPath);
        }
    }

    public function exportMonthly()
    {
        abort_unless($this->canView(), 403);

        $month = preg_match('/^\d{4}-\d{2}$/', $this->month) ? $this->month : now()->format('Y-m');
        $sta = $this->effectiveStationLimit();
        $tm = $this->team !== '' ? strtoupper($this->team) : null;
        $aoc = $this->aoc !== '' ? strtoupper($this->aoc) : null;
        $suffix = $this->stationSuffix($sta);

        return Excel::download(
            new RosterWorkbookExport($month, $sta, $tm, $aoc),
            "Roster Manpower {$month}{$suffix}.xlsx"
        );
    }

    public function exportMonthlyDual()
    {
        abort_unless($this->canView(), 403);

        $month = preg_match('/^\d{4}-\d{2}$/', $this->month) ? $this->month : now()->format('Y-m');
        $sta = $this->effectiveStationLimit();
        $tm = $this->team !== '' ? strtoupper($this->team) : null;
        $cat = $this->categoryFilter !== '' ? $this->categoryFilter : null;
        $spv = $this->supervisor !== '' ? $this->supervisor : null;
        $aoc = $this->aoc !== '' ? strtoupper($this->aoc) : null;
        $suffix = $this->stationSuffix($sta);

        return Excel::download(
            new RosterMonthlyDualExport($month, $sta, $tm, $cat, $this->search, $this->matrixViewMode, $spv, $aoc),
            "Roster Kehadiran Dual {$month}{$suffix}.xlsx"
        );
    }

    public function exportDaily(RosterManpowerService $service)
    {
        abort_unless($this->canView(), 403);

        $activeDate = $this->date ?: now()->toDateString();
        $sta = $this->effectiveStationLimit();
        $tm = $this->team !== '' ? strtoupper($this->team) : null;
        $cat = $this->categoryFilter !== '' ? $this->categoryFilter : null;
        $aoc = $this->aoc !== '' ? strtoupper($this->aoc) : null;
        $suffix = $this->stationSuffix($sta);

        return Excel::download(
            new RosterDailyExport($activeDate, $sta, $tm, $cat, $this->search, $aoc),
            "Roster Daily {$activeDate}{$suffix}.xlsx"
        );
    }

    public function exportWeekly()
    {
        abort_unless($this->canView(), 403);

        $activeDate = $this->date ?: now()->toDateString();
        $sta = $this->effectiveStationLimit();
        $tm = $this->team !== '' ? strtoupper($this->team) : null;
        $aoc = $this->aoc !== '' ? strtoupper($this->aoc) : null;
        $suffix = $this->stationSuffix($sta);

        return Excel::download(
            new RosterWeeklyExport($activeDate, $sta, $tm, $aoc),
            "Roster Weekly {$activeDate}{$suffix}.xlsx"
        );
    }

    public function exportDailyReport(RosterManpowerService $service)
    {
        abort_unless($this->canView(), 403);

        $sta = $this->effectiveStationLimit();
        $tm = $this->team !== '' ? strtoupper($this->team) : null;
        $drView = $this->buildDailyReportTabData($service, $sta, $tm);
        $suffix = $this->stationSuffix($sta);

        $metadata = [
            'Station Filter' => $this->stationLabel($sta),
            'Team Filter' => $tm ?: 'All Teams',
            'Scope' => ucfirst($this->drScope),
            'Search Query' => $this->search !== '' ? $this->search : 'None',
        ];

        return Excel::download(
            new RosterDrLinkageExport($drView['from'], $drView['to'], $drView['rows'], $drView['unmatched'], $drView['stats'], $metadata),
            "Roster DR Linkage {$drView['from']} to {$drView['to']}{$suffix}.xlsx"
        );
    }

    public function exportActiveTab(RosterManpowerService $service)
    {
        return match ($this->tab) {
            'daily' => $this->exportDaily($service),
            'weekly' => $this->exportWeekly(),
            'daily_report' => $this->exportDailyReport($service),
            default => $this->matrixViewMode === 'dual' ? $this->exportMonthlyDual() : $this->exportMonthly(),
        };
    }

    /**
     * Slices a list of table rows cumulatively for vertical scroll and returns normalized pagination metadata.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{items: array<int, array<string, mixed>>, meta: array{page: int, per_page: int, last_page: int, from: int, to: int, total: int, has_more: bool}}
     */
    private function sliceRows(array $rows, int $page, int $perPage): array
    {
        $perPage = in_array($perPage, [15, 25, 50, 100, 1000], true) ? $perPage : 25;
        $total = count($rows);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = min(max(1, $page), $lastPage);
        $limit = min(ScrollPaginator::MAX_ROWS, $currentPage * $perPage);
        $loaded = min($total, $limit);

        return [
            'items' => array_slice(array_values($rows), 0, $limit),
            'meta' => [
                'page' => $currentPage,
                'per_page' => $perPage,
                'last_page' => $lastPage,
                'from' => $total > 0 ? 1 : 0,
                'to' => $loaded,
                'total' => $total,
                'has_more' => $loaded < $total && $limit < ScrollPaginator::MAX_ROWS,
            ],
        ];
    }

    public function openDrDetail(RosterManpowerService $service, string $employeeId, string $employeeName, string $from, string $to): void
    {
        $this->drEmployeeId = strtoupper(trim($employeeId));
        $this->drEmployeeName = $employeeName;
        $this->drFrom = $from;
        $this->drTo = $to;
        $this->drDetails = $service->employeeDailyReportDetails(
            $this->drEmployeeId,
            $from,
            $to,
            $this->effectiveStationLimit()
        );
        $this->showDrModal = true;
    }

    public function render(RosterManpowerService $service, RosterScheduleRequestService $requestService)
    {
        $allowedStations = $this->allowedStations();
        $staLimit = $this->effectiveStationLimit();
        $teamLimit = $this->team !== '' ? strtoupper($this->team) : null;
        $aocLimit = $this->aoc !== '' ? strtoupper($this->aoc) : null;
        $stationOptions = $service->availableStations($allowedStations);
        $teamOptions = $service->availableTeams();
        $codeOptions = $service->codeOptions();

        $activeDate = $this->date ?: now()->toDateString();
        $daily = null;
        $weekly = null;
        $monthly = null;
        $drView = null;
        $alerts = null;
        $leaveSummary = null;
        $approvedRequestsToday = collect();
        $approvedProfiles = [];

        $crossSummary = $requestService->crossModuleSummary($activeDate, $staLimit);

        if (! in_array($this->tab, ['dashboard', 'daily', 'weekly', 'monthly', 'daily_report'], true)) {
            $this->tab = 'daily';
        }

        if ($this->tab === 'dashboard') {
            $daily = $service->dailySummary(
                $activeDate,
                $staLimit,
                $teamLimit,
                $this->categoryFilter !== '' ? $this->categoryFilter : null,
                $this->search,
                null,
                $aocLimit
            );
            $alerts = $service->unrecordedRosterAlerts($activeDate, $activeDate, $staLimit, $teamLimit, capAtToday: false);
            $leaveSummary = $service->leaveAndSickSummary($activeDate, $activeDate, $staLimit, $teamLimit);
            $approvedRequestsToday = RosterScheduleRequest::query()
                ->with(['approver:id,name', 'employee.division:id,name'])
                ->where('status', RosterScheduleRequest::STATUS_APPROVED)
                ->whereDate('start_date', '<=', $activeDate)
                ->whereDate('end_date', '>=', $activeDate)
                ->tap(fn ($q) => $this->applyRosterStationLimit($q, $staLimit))
                ->orderBy('module_type')
                ->orderBy('station')
                ->orderBy('employee_name')
                ->get();
            $approvedProfiles = $service->resolveEmployeeProfileMap(
                $approvedRequestsToday->pluck('employee_nik')->all()
            );
        } elseif ($this->tab === 'daily') {
            $daily = $service->dailySummary(
                $activeDate,
                $staLimit,
                $teamLimit,
                $this->categoryFilter !== '' ? $this->categoryFilter : null,
                $this->search,
                $this->supervisor !== '' ? $this->supervisor : null,
                $aocLimit
            );
        } elseif ($this->tab === 'weekly') {
            $weekly = $service->weeklySummary(
                $activeDate,
                $staLimit,
                $teamLimit,
                $this->supervisor !== '' ? $this->supervisor : null,
                $aocLimit
            );
        } elseif ($this->tab === 'monthly') {
            $monthly = $service->monthlyMatrix(
                $this->month ?: now()->format('Y-m'),
                $staLimit,
                $teamLimit,
                $this->categoryFilter !== '' ? $this->categoryFilter : null,
                $this->search,
                $this->supervisor !== '' ? $this->supervisor : null,
                $aocLimit
            );
        } else {
            $drView = $this->buildDailyReportTabData($service, $staLimit, $teamLimit);
        }

        $perPage = in_array($this->perPage, [15, 25, 50, 100, 1000], true) ? $this->perPage : 25;
        $dailyPg = $daily ? $this->sliceRows($daily['employees'] ?? [], $this->dailyPage, $perPage) : null;
        if ($dailyPg !== null) {
            $this->dailyPage = $dailyPg['meta']['page'];
        }
        $monthlyPg = $monthly ? $this->sliceRows($monthly['rows'] ?? [], $this->monthlyPage, $perPage) : null;
        if ($monthlyPg !== null) {
            $this->monthlyPage = $monthlyPg['meta']['page'];
        }
        $drPg = $drView ? $this->sliceRows($drView['rows'] ?? [], $this->drPage, $perPage) : null;
        if ($drPg !== null) {
            $this->drPage = $drPg['meta']['page'];
        }

        $employeeDirectory = ($this->showBulkModal || $this->showEditModal)
            ? DB::table('roster_entries')
                ->tap(fn ($q) => $this->applyRosterStationLimit($q, $staLimit))
                ->when($teamLimit, fn ($q) => $q->where('team', $teamLimit))
                ->select('employee_id', 'employee_name', 'station', 'team')
                ->distinct()
                ->orderBy('employee_name')
                ->limit(800)
                ->get()
                ->unique('employee_id')
                ->values()
            : collect();

        return view('livewire.modules.roster.index', [
            'activeDate' => $activeDate,
            'daily' => $daily,
            'weekly' => $weekly,
            'monthly' => $monthly,
            'matrixViewMode' => $this->matrixViewMode,
            'drView' => $drView,
            'dailyPg' => $dailyPg,
            'monthlyPg' => $monthlyPg,
            'drPg' => $drPg,
            'crossSummary' => $crossSummary,
            'alerts' => $alerts,
            'leaveSummary' => $leaveSummary,
            'approvedRequestsToday' => $approvedRequestsToday,
            'approvedProfiles' => $approvedProfiles,
            'stationOptions' => $stationOptions,
            'teamOptions' => $teamOptions,
            'aocOptions' => Employee::AIEC_CGK_AOCS,
            'supervisorOptions' => $service->availableSupervisors(),
            'supervisor' => $this->supervisor,
            'codeOptions' => $codeOptions,
            'employeeDirectory' => $employeeDirectory,
            'seesAllStations' => $this->seesAllStations(),
            'canManage' => $this->canManage(),
            'canResolve' => $this->canResolveWorkforce(),
        ])->layout('components.layouts.app', ['title' => 'Roster & Manpower']);
    }

    /**
     * @param  string|array<int, string>|null  $staLimit
     * @return array<string, mixed>
     */
    private function buildDailyReportTabData(RosterManpowerService $service, string|array|null $staLimit, ?string $teamLimit): array
    {
        if ($this->drScope === 'date') {
            $from = $this->date ?: now()->toDateString();
            $to = $from;
        } elseif ($this->drScope === 'week') {
            $anchor = Carbon::parse($this->date ?: now()->toDateString());
            $from = $anchor->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
            $to = $anchor->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();
        } else {
            $start = Carbon::createFromFormat('Y-m', substr($this->month ?: now()->format('Y-m'), 0, 7))->startOfMonth();
            $from = $start->toDateString();
            $to = $start->copy()->endOfMonth()->toDateString();
        }

        $nextDayTo = Carbon::parse($to)->addDay()->toDateString();
        $entries = DB::table('roster_entries')
            ->where('work_date', '>=', $from)
            ->where('work_date', '<', $nextDayTo)
            ->tap(fn ($q) => $this->applyRosterStationLimit($q, $staLimit))
            ->when($teamLimit, fn ($q) => $q->where('team', $teamLimit))
            ->orderBy('station')
            ->orderBy('employee_name')
            ->get(['work_date', 'station', 'employee_id', 'employee_name', 'position', 'team', 'shift_code', 'shift']);

        $linkage = $service->collectDailyReportLinkage($from, $to, $entries, $staLimit);
        $drProfiles = $service->resolveEmployeeProfileMap($entries->pluck('employee_id')->all());
        $labels = $service->shiftLabels();

        $rowsByPerson = [];
        foreach ($entries as $e) {
            $empId = strtoupper(trim((string) $e->employee_id));
            $ds = substr((string) $e->work_date, 0, 10);
            if (! isset($rowsByPerson[$empId])) {
                $empDr = $linkage['by_employee'][$empId] ?? null;
                $rowsByPerson[$empId] = [
                    'employee_id' => $empId,
                    'employee_name' => $e->employee_name ?: $empId,
                    'division' => $drProfiles[$empId]['division'] ?? '-',
                    'station' => strtoupper(trim((string) $e->station)),
                    'team' => $e->team ?: '-',
                    'position' => $e->position ?: ($drProfiles[$empId]['position'] ?? '-'),
                    'working_days' => 0,
                    'training_days' => 0,
                    'spd_days' => 0,
                    'assessment_days' => 0,
                    'off_leave_days' => 0,
                    'cbm_jobs' => $empDr['cbm_jobs'] ?? 0,
                    'painting_jobs' => $empDr['painting_jobs'] ?? 0,
                    'aiec_jobs' => $empDr['aiec_jobs'] ?? 0,
                    'total_hours' => round($empDr['total_hours'] ?? 0.0, 1),
                    'active_dr_days' => isset($empDr['by_date']) ? count($empDr['by_date']) : 0,
                    'mismatch_days' => 0,
                ];
            }

            $cat = RosterEntry::categoryFor($e->shift, $e->shift_code, $labels[strtoupper((string) $e->shift_code)] ?? null);
            if ($e->shift !== null) {
                $rowsByPerson[$empId]['working_days']++;
            } elseif ($cat === RosterEntry::CATEGORY_TRAINING) {
                $rowsByPerson[$empId]['training_days']++;
            } elseif ($cat === RosterEntry::CATEGORY_SPD) {
                $rowsByPerson[$empId]['spd_days']++;
            } elseif ($cat === RosterEntry::CATEGORY_ASSESSMENT) {
                $rowsByPerson[$empId]['assessment_days']++;
            } else {
                $rowsByPerson[$empId]['off_leave_days']++;
            }

            $empDrDay = $linkage['by_employee'][$empId]['by_date'][$ds] ?? null;
            $hasDrDay = $empDrDay !== null && ($empDrDay['cbm'] + $empDrDay['painting'] + $empDrDay['aiec']) > 0;
            if ($e->shift === null && $hasDrDay) {
                $rowsByPerson[$empId]['mismatch_days']++;
            }
        }

        $rows = array_values(array_filter($rowsByPerson, function (array $r): bool {
            if ($this->categoryFilter === 'MISMATCH' && $r['mismatch_days'] === 0) {
                return false;
            }
            if ($this->search !== '') {
                $needle = strtoupper(trim($this->search));
                if (
                    ! str_contains($r['employee_id'], $needle)
                    && ! str_contains(strtoupper((string) $r['employee_name']), $needle)
                    && ! str_contains(strtoupper((string) ($r['division'] ?? '')), $needle)
                    && ! str_contains(strtoupper((string) $r['station']), $needle)
                    && ! str_contains(strtoupper((string) $r['team']), $needle)
                    && ! str_contains(strtoupper((string) $r['position']), $needle)
                ) {
                    return false;
                }
            }

            return true;
        }));

        usort($rows, function (array $a, array $b): int {
            $scoreA = $a['cbm_jobs'] + $a['painting_jobs'] + $a['aiec_jobs'];
            $scoreB = $b['cbm_jobs'] + $b['painting_jobs'] + $b['aiec_jobs'];

            return $scoreB <=> $scoreA;
        });

        return [
            'from' => $from,
            'to' => $to,
            'stats' => $linkage['stats'],
            'rows' => $rows,
            'unmatched' => $linkage['unmatched'],
        ];
    }
}
