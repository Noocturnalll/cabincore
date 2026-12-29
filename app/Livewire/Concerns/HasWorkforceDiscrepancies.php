<?php

namespace App\Livewire\Concerns;

use App\Exports\WorkforceAlertsExport;
use App\Models\CbmStation;
use App\Models\RosterDiscrepancy;
use App\Services\Roster\RosterManpowerService;
use App\Support\ScrollPaginator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

trait HasWorkforceDiscrepancies
{
    public bool $showResolveModal = false;

    public string $resWorkDate = '';

    public string $resEmployeeNik = '';

    public string $resEmployeeName = '';

    public string $resStation = '';

    public string $resShiftCode = '';

    public string $resResolutionType = RosterDiscrepancy::RESOLUTION_RECORDING_ERROR;

    public string $resNotes = '';

    public bool $showResolvedAlerts = false;

    public string $alertSearch = '';

    public string $alertStationFilter = '';

    public string $alertDivisionFilter = '';

    public string $alertTeamFilter = '';

    public string $alertShiftFilter = '';

    public int $alertPerPage = 25;

    public int $alertPage = 1;

    public function updatingAlertSearch(): void
    {
        $this->alertPage = 1;
    }

    public function updatingAlertStationFilter(): void
    {
        $this->alertPage = 1;
    }

    public function updatingAlertDivisionFilter(): void
    {
        $this->alertPage = 1;
    }

    public function updatingAlertTeamFilter(): void
    {
        $this->alertPage = 1;
    }

    public function updatingAlertShiftFilter(): void
    {
        $this->alertPage = 1;
    }

    public function updatingAlertPerPage(): void
    {
        $this->alertPage = 1;
    }

    public function resetAlertFilters(): void
    {
        $this->alertSearch = '';
        $this->alertStationFilter = '';
        $this->alertDivisionFilter = '';
        $this->alertTeamFilter = '';
        $this->alertShiftFilter = '';
        $this->alertPage = 1;
    }

    public function setAlertPage(int $page): void
    {
        $this->alertPage = max(1, $page);
    }

    /**
     * Filters unrecorded staff alerts, resolved log, and leave/sick summaries without mutating pagination state.
     *
     * @param  array<string, mixed>  $alerts
     * @param  array<string, mixed>  $leaveSummary
     * @return array{
     *     raw_pending_count: int,
     *     raw_resolved_count: int,
     *     pending: array<int, array<string, mixed>>,
     *     resolved: array<int, array<string, mixed>>,
     *     cuti_items: array<int, array<string, mixed>>,
     *     sakit_items: array<int, array<string, mixed>>,
     *     options: array{stations: array<int, string>, divisions: array<int, string>, teams: array<int, string>, shifts: array<int, string>},
     *     has_filters: bool
     * }
     */
    protected function filterAlertDatasets(array $alerts, array $leaveSummary): array
    {
        $rawPending = array_values($alerts['pending'] ?? []);
        $rawResolved = array_values($alerts['resolved'] ?? []);
        $rawCuti = array_values($leaveSummary['cuti_items'] ?? []);
        $rawSakit = array_values($leaveSummary['sakit_items'] ?? []);

        $allRows = array_merge($rawPending, $rawResolved, $rawCuti, $rawSakit);

        $collectOptions = static function (array $items, string $key): array {
            $vals = [];
            foreach ($items as $item) {
                $val = trim((string) ($item[$key] ?? ''));
                if ($val !== '' && $val !== '-') {
                    $vals[] = $val;
                }
            }
            $vals = array_values(array_unique($vals));
            sort($vals, SORT_NATURAL | SORT_FLAG_CASE);

            return $vals;
        };

        $stations = $collectOptions($allRows, 'station');
        $divisions = $collectOptions($allRows, 'division');
        $teams = $collectOptions($allRows, 'team');

        $shifts = [];
        foreach ($rawPending as $p) {
            $sc = strtoupper(trim((string) ($p['shift_code'] ?? '')));
            if ($sc !== '' && $sc !== '-') {
                $shifts[] = $sc;
            }
        }
        foreach ($rawResolved as $r) {
            $sc = strtoupper(trim((string) ($r['roster_shift_code'] ?? '')));
            if ($sc !== '' && $sc !== '-') {
                $shifts[] = $sc;
            }
        }
        $shifts = array_values(array_unique($shifts));
        sort($shifts, SORT_NATURAL | SORT_FLAG_CASE);

        $needle = mb_strtolower(trim($this->alertSearch));
        $staFilter = strtoupper(trim($this->alertStationFilter));
        $divFilter = mb_strtolower(trim($this->alertDivisionFilter));
        $tmFilter = strtoupper(trim($this->alertTeamFilter));
        $shFilter = strtoupper(trim($this->alertShiftFilter));

        $matchesCommon = static function (array $row, bool $checkShift = false) use ($needle, $staFilter, $divFilter, $tmFilter, $shFilter): bool {
            if ($staFilter !== '' && strtoupper(trim((string) ($row['station'] ?? ''))) !== $staFilter) {
                return false;
            }
            if ($divFilter !== '' && mb_strtolower(trim((string) ($row['division'] ?? ''))) !== $divFilter) {
                return false;
            }
            if ($tmFilter !== '' && strtoupper(trim((string) ($row['team'] ?? ''))) !== $tmFilter) {
                return false;
            }
            if ($checkShift && $shFilter !== '') {
                $rowShift = strtoupper(trim((string) ($row['shift_code'] ?? ($row['roster_shift_code'] ?? ''))));
                if ($rowShift !== $shFilter) {
                    return false;
                }
            }
            if ($needle !== '') {
                $hay = mb_strtolower(implode(' ', array_filter([
                    $row['work_date'] ?? null,
                    $row['employee_id'] ?? null,
                    $row['employee_name'] ?? null,
                    $row['division'] ?? null,
                    $row['station'] ?? null,
                    $row['position'] ?? null,
                    $row['team'] ?? null,
                    $row['shift_code'] ?? null,
                    $row['roster_shift_code'] ?? null,
                    $row['notes'] ?? null,
                ])));
                if (! str_contains($hay, $needle)) {
                    return false;
                }
            }

            return true;
        };

        return [
            'raw_pending_count' => count($rawPending),
            'raw_resolved_count' => count($rawResolved),
            'pending' => array_values(array_filter($rawPending, fn (array $r): bool => $matchesCommon($r, true))),
            'resolved' => array_values(array_filter($rawResolved, fn (array $r): bool => $matchesCommon($r, true))),
            'cuti_items' => array_values(array_filter($rawCuti, fn (array $r): bool => $matchesCommon($r, false))),
            'sakit_items' => array_values(array_filter($rawSakit, fn (array $r): bool => $matchesCommon($r, false))),
            'options' => [
                'stations' => $stations,
                'divisions' => $divisions,
                'teams' => $teams,
                'shifts' => $shifts,
            ],
            'has_filters' => $this->alertSearch !== ''
                || $this->alertStationFilter !== ''
                || $this->alertDivisionFilter !== ''
                || $this->alertTeamFilter !== ''
                || $this->alertShiftFilter !== '',
        ];
    }

    /**
     * Filters and paginates unrecorded staff alerts, resolved log, and leave/sick summaries
     * without mutating the unfiltered KPI strip counts.
     *
     * @param  array<string, mixed>  $alerts
     * @param  array<string, mixed>  $leaveSummary
     * @return array<string, mixed>
     */
    public function prepareAlertPanelData(array $alerts, array $leaveSummary): array
    {
        $filtered = $this->filterAlertDatasets($alerts, $leaveSummary);
        $filteredPending = $filtered['pending'];

        $perPage = in_array($this->alertPerPage, [15, 25, 50, 100, 1000], true) ? $this->alertPerPage : 25;
        $totalFiltered = count($filteredPending);
        $lastPage = max(1, (int) ceil($totalFiltered / $perPage));
        $page = min(max(1, $this->alertPage), $lastPage);
        $this->alertPage = $page;
        $limit = min(ScrollPaginator::MAX_ROWS, $page * $perPage);
        $loaded = min($totalFiltered, $limit);
        $pagedPending = array_slice($filteredPending, 0, $limit);

        return [
            'pending' => $pagedPending,
            'pending_total_filtered' => $totalFiltered,
            'pending_total_unfiltered' => $filtered['raw_pending_count'],
            'resolved' => $filtered['resolved'],
            'resolved_total_unfiltered' => $filtered['raw_resolved_count'],
            'cuti_items' => $filtered['cuti_items'],
            'sakit_items' => $filtered['sakit_items'],
            'options' => $filtered['options'],
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'last_page' => $lastPage,
                'from' => $totalFiltered > 0 ? 1 : 0,
                'to' => $loaded,
                'total' => $totalFiltered,
                'has_more' => $loaded < $totalFiltered && $limit < ScrollPaginator::MAX_ROWS,
            ],
            'has_filters' => $filtered['has_filters'],
        ];
    }

    public function exportAlertsExcel(RosterManpowerService $service, string $from = '', string $to = '', string $station = '', string $team = '')
    {
        if (method_exists($this, 'canView')) {
            abort_unless($this->canView(), 403);
        } else {
            abort_unless($this->canResolveWorkforce(), 403);
        }

        $today = now()->toDateString();
        $fromDate = trim($from) !== '' ? trim($from) : $today;
        $toDate = trim($to) !== '' ? trim($to) : $fromDate;

        $user = auth()->user();
        $allowedStations = CbmStation::hrStationsForUser($user);
        $requestedStation = trim($station) !== '' ? strtoupper(trim($station)) : null;
        if ($allowedStations === null) {
            $staLimit = $requestedStation;
        } elseif (count($allowedStations) === 1) {
            $staLimit = $allowedStations[0];
        } elseif ($requestedStation !== null && in_array($requestedStation, $allowedStations, true)) {
            $staLimit = $requestedStation;
        } else {
            $staLimit = $allowedStations[0] ?? null;
        }
        $teamLimit = trim($team) !== '' ? strtoupper(trim($team)) : null;

        $alerts = $service->unrecordedRosterAlerts($fromDate, $toDate, $staLimit, $teamLimit, capAtToday: false);
        $leaveSummary = $service->leaveAndSickSummary($fromDate, $toDate, $staLimit, $teamLimit);
        $filtered = $this->filterAlertDatasets($alerts, $leaveSummary);

        $metadata = [
            'Station Scope' => $staLimit ?: ($this->alertStationFilter !== '' ? strtoupper($this->alertStationFilter) : 'All Stations'),
            'Team Scope' => $teamLimit ?: ($this->alertTeamFilter !== '' ? strtoupper($this->alertTeamFilter) : 'All Teams'),
            'Search Filter' => $this->alertSearch !== '' ? $this->alertSearch : 'None',
        ];

        $suffix = $staLimit ? " {$staLimit}" : '';

        return Excel::download(
            new WorkforceAlertsExport(
                $fromDate,
                $toDate,
                $alerts,
                $leaveSummary,
                $filtered['pending'],
                $filtered['resolved'],
                $filtered['cuti_items'],
                $filtered['sakit_items'],
                $metadata
            ),
            "Workforce Alerts {$fromDate} to {$toDate}{$suffix}.xlsx"
        );
    }

    public function canResolveWorkforce(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->canAny([
            'workforce.approve',
            'workforce.request',
            'hr.manage',
            'attendance.manage',
            'menu.production',
            'menu.painting',
            'menu.cleaning',
        ]);
    }

    public function openResolveModal(
        string $workDate,
        string $employeeNik,
        string $employeeName,
        string $station,
        string $shiftCode,
        string $defaultType = RosterDiscrepancy::RESOLUTION_RECORDING_ERROR
    ): void {
        abort_unless($this->canResolveWorkforce(), 403);

        $this->resWorkDate = $workDate;
        $this->resEmployeeNik = strtoupper(trim($employeeNik));
        $this->resEmployeeName = $employeeName;
        $this->resStation = strtoupper(trim($station));
        $this->resShiftCode = strtoupper(trim($shiftCode));
        $this->resResolutionType = array_key_exists($defaultType, RosterDiscrepancy::RESOLUTION_LABELS)
            ? $defaultType
            : RosterDiscrepancy::RESOLUTION_RECORDING_ERROR;
        $this->resNotes = '';
        $this->resetErrorBag();
        $this->showResolveModal = true;
    }

    public function closeResolveModal(): void
    {
        $this->showResolveModal = false;
        $this->resetErrorBag();
    }

    public function quickResolveDiscrepancy(
        RosterManpowerService $service,
        string $workDate,
        string $employeeNik,
        string $station,
        string $resolutionType
    ): void {
        abort_unless($this->canResolveWorkforce(), 403);
        $this->guardDiscrepancyStation($station);
        if (! array_key_exists($resolutionType, RosterDiscrepancy::RESOLUTION_LABELS)) {
            return;
        }

        $disc = $service->resolveDiscrepancy(
            $workDate,
            $employeeNik,
            $station,
            $resolutionType,
            null,
            (int) auth()->id()
        );

        session()->flash('success', "Verified {$disc->employee_name} ({$disc->work_date->toDateString()}) as {$disc->resolutionLabel()}.");
    }

    public function saveDiscrepancyResolution(RosterManpowerService $service): void
    {
        abort_unless($this->canResolveWorkforce(), 403);
        $this->guardDiscrepancyStation($this->resStation);

        $this->validate([
            'resWorkDate' => ['required', 'date'],
            'resEmployeeNik' => ['required', 'string', 'max:40'],
            'resStation' => ['required', 'string', 'max:10'],
            'resResolutionType' => ['required', Rule::in(array_keys(RosterDiscrepancy::RESOLUTION_LABELS))],
            'resNotes' => ['nullable', 'string', 'max:250'],
        ]);

        $disc = $service->resolveDiscrepancy(
            $this->resWorkDate,
            $this->resEmployeeNik,
            $this->resStation,
            $this->resResolutionType,
            $this->resNotes !== '' ? $this->resNotes : null,
            (int) auth()->id()
        );

        $this->showResolveModal = false;
        session()->flash('success', "Verified {$disc->employee_name} ({$disc->work_date->toDateString()}) as {$disc->resolutionLabel()}.");
    }

    public function reopenDiscrepancy(RosterManpowerService $service, int $discrepancyId): void
    {
        abort_unless($this->canResolveWorkforce(), 403);

        $disc = RosterDiscrepancy::findOrFail($discrepancyId);
        $this->guardDiscrepancyStation((string) $disc->station);

        $service->reopenDiscrepancy($discrepancyId);
        session()->flash('success', 'Alert reopened and prior roster shift restored.');
    }

    protected function guardDiscrepancyStation(string $station): void
    {
        $user = auth()->user();
        $allowedStations = CbmStation::hrStationsForUser($user);
        if ($allowedStations !== null && ! in_array(strtoupper(trim($station)), $allowedStations, true)) {
            abort(403);
        }
    }
}
