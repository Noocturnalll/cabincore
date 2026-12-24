<?php

namespace App\Livewire\Reports;

use App\Models\Airport;
use App\Models\CbmStation;
use App\Services\Auth\ModulePermissionService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Kpi\NsrdiPivotService;
use App\Services\Reports\ProductionSummaryService;
use Carbon\Carbon;
use Livewire\Component;

class Summary extends Component
{
    /**
     * Active time period preset: 'daily', 'weekly', 'monthly', 'quarterly', 'yearly', 'custom'.
     */
    public string $period = 'daily';

    /**
     * Active tab: 'all' (Consolidated), 'wo', 'dmi', 'nsrdi', 'cml', 'dbi', 'manhours', 'capacity'.
     */
    public string $activeTab = 'all';

    public ?string $startDate = null;

    public ?string $endDate = null;

    public string $selectedStation = '';

    public string $search = '';

    public string $statusFilter = 'all'; // all, closed, open

    public string $matchingFilter = 'all'; // all, planned, unplanned

    protected $queryString = [
        'period' => ['except' => 'daily'],
        'activeTab' => ['except' => 'all'],
        'selectedStation' => ['except' => ''],
        'startDate' => ['except' => null],
        'endDate' => ['except' => null],
    ];

    public function mount(ProductionSummaryService $service): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'report_summary');

        if (empty($this->startDate) && empty($this->endDate)) {
            $latest = $service->getLatestReportDate();
            if ($this->period === 'daily') {
                $this->startDate = $latest;
                $this->endDate = $latest;
            } elseif ($this->period === 'weekly') {
                $this->startDate = Carbon::parse($latest)->startOfWeek()->toDateString();
                $this->endDate = Carbon::parse($latest)->endOfWeek()->toDateString();
            } elseif ($this->period === 'monthly') {
                $this->startDate = Carbon::parse($latest)->startOfMonth()->toDateString();
                $this->endDate = Carbon::parse($latest)->toDateString();
            } elseif ($this->period === 'quarterly') {
                $this->startDate = Carbon::parse($latest)->startOfQuarter()->toDateString();
                $this->endDate = Carbon::parse($latest)->endOfQuarter()->toDateString();
            } elseif ($this->period === 'yearly') {
                $this->startDate = Carbon::parse($latest)->startOfYear()->toDateString();
                $this->endDate = Carbon::parse($latest)->endOfYear()->toDateString();
            }
        }
    }

    public function setPeriod(string $val, ProductionSummaryService $service): void
    {
        $this->period = $val;
        $latest = $service->getLatestReportDate();

        if ($val === 'daily') {
            $this->startDate = $latest;
            $this->endDate = $latest;
        } elseif ($val === 'today') {
            $this->startDate = now()->toDateString();
            $this->endDate = now()->toDateString();
        } elseif ($val === 'yesterday') {
            $this->startDate = now()->subDay()->toDateString();
            $this->endDate = now()->subDay()->toDateString();
        } elseif ($val === 'weekly') {
            $this->startDate = Carbon::parse($latest)->startOfWeek()->toDateString();
            $this->endDate = Carbon::parse($latest)->endOfWeek()->toDateString();
        } elseif ($val === 'monthly') {
            $this->startDate = Carbon::parse($latest)->startOfMonth()->toDateString();
            $this->endDate = Carbon::parse($latest)->toDateString();
        } elseif ($val === 'quarterly') {
            $this->startDate = Carbon::parse($latest)->startOfQuarter()->toDateString();
            $this->endDate = Carbon::parse($latest)->endOfQuarter()->toDateString();
        } elseif ($val === 'yearly') {
            $this->startDate = Carbon::parse($latest)->startOfYear()->toDateString();
            $this->endDate = Carbon::parse($latest)->endOfYear()->toDateString();
        }
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function resetFilters(): void
    {
        $this->selectedStation = '';
        $this->search = '';
        $this->statusFilter = 'all';
        $this->matchingFilter = 'all';
    }

    public function render(ProductionSummaryService $service)
    {
        $lockedStations = CbmStation::operationalStationsForUser(auth()->user());
        $requestedStation = strtoupper(trim($this->selectedStation));

        if ($lockedStations !== null) {
            if ($requestedStation !== '' && in_array($requestedStation, $lockedStations, true)) {
                $effectiveStationFilter = $requestedStation;
            } else {
                $this->selectedStation = '';
                $effectiveStationFilter = $lockedStations;
            }
        } else {
            $effectiveStationFilter = $requestedStation !== '' ? $requestedStation : null;
        }

        $summary = app(DashboardSummarySyncService::class)->getOrCompute(
            'report_summary',
            [
                'period' => $this->period,
                'start' => $this->startDate,
                'end' => $this->endDate,
                'station' => $effectiveStationFilter,
            ],
            fn (): array => $service->getSummaryReport(
                $this->period,
                $this->startDate,
                $this->endDate,
                $effectiveStationFilter
            ),
            180
        );

        $activeAirports = Airport::where('status', 'Aktif')->orderBy('kode')->pluck('nama', 'kode')->all();
        $stationsList = [];
        if ($lockedStations !== null) {
            foreach ($lockedStations as $staCode) {
                $stationsList[$staCode] = $activeAirports[$staCode] ?? $staCode;
            }
        } else {
            foreach (NsrdiPivotService::STATION_ORDER as $staCode) {
                $stationsList[$staCode] = $activeAirports[$staCode] ?? $staCode;
            }
            foreach ($activeAirports as $staCode => $staName) {
                $upper = strtoupper(trim((string) $staCode));
                if ($upper !== '' && ! isset($stationsList[$upper])) {
                    $stationsList[$upper] = $staName;
                }
            }
        }

        // Apply search filter on active matrices if search term is provided
        if (! empty($this->search)) {
            $term = strtoupper(trim($this->search));
            foreach ($summary['matrices'] as $matrixKey => $rows) {
                $summary['matrices'][$matrixKey] = array_filter($rows, function ($r) use ($term) {
                    $sta = strtoupper((string) ($r['station'] ?? ''));
                    $desc = strtoupper((string) ($r['station_name'] ?? ''));

                    return str_contains($sta, $term) || str_contains($desc, $term);
                });
            }

            foreach ($summary['drilldown'] as $streamKey => $items) {
                $summary['drilldown'][$streamKey] = array_filter($items, function ($item) use ($term) {
                    $doc = strtoupper((string) ($item['task_id'] ?? ''));
                    $reg = strtoupper((string) ($item['reg'] ?? ''));
                    $sta = strtoupper((string) ($item['station'] ?? ''));
                    $desc = strtoupper((string) ($item['description'] ?? ''));

                    return str_contains($doc, $term) || str_contains($reg, $term) || str_contains($sta, $term) || str_contains($desc, $term);
                });
            }
        }

        // Apply status filter on drilldowns
        if ($this->statusFilter !== 'all') {
            $targetStatus = ucfirst(strtolower($this->statusFilter));
            foreach ($summary['drilldown'] as $streamKey => $items) {
                $summary['drilldown'][$streamKey] = array_filter($items, function ($item) use ($targetStatus) {
                    return strcasecmp((string) ($item['status'] ?? ''), $targetStatus) === 0;
                });
            }
        }

        // Apply matching filter on drilldowns
        if ($this->matchingFilter !== 'all') {
            $isPlanned = ($this->matchingFilter === 'planned');
            foreach ($summary['drilldown'] as $streamKey => $items) {
                $summary['drilldown'][$streamKey] = array_filter($items, function ($item) use ($isPlanned) {
                    return ($item['is_planned'] ?? false) === $isPlanned;
                });
            }
        }

        return view('livewire.reports.summary', [
            'summary' => $summary,
            'stationsList' => $stationsList,
        ])->layout('components.layouts.app');
    }
}
