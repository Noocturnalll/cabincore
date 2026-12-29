<?php

namespace App\Livewire\Modules\AcHealthy;

use App\Models\AircraftCleaning;
use App\Models\CbmStation;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'sta')]
    public string $stationFilter = '';

    #[Url(as: 'op')]
    public string $operatorFilter = '';

    #[Url(as: 'type')]
    public string $cleaningTypeFilter = '';

    #[Url(as: 'd')]
    public string $dateFilter = '';

    #[Url(as: 'tab')]
    public string $activeTab = 'fleet'; // 'fleet' (Per A/C) or 'log' (Laporan AIEC)

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStationFilter(): void
    {
        $this->resetPage();
    }

    public function updatedOperatorFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCleaningTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFilter(): void
    {
        $this->resetPage();
    }

    public function updatedActiveTab(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->stationFilter = '';
        $this->operatorFilter = '';
        $this->cleaningTypeFilter = '';
        $this->dateFilter = '';
        $this->resetPage();
    }

    public function render()
    {
        // Base query for AIEC cleaning reports that are completed/closed (Healthy)
        $baseQuery = AircraftCleaning::query()
            ->where(function ($q) {
                $q->where('status', 'Closed')
                    ->orWhere('status', 'Healthy')
                    ->orWhere('status', 'Aktif');
            });
        CbmStation::applyOperationalStationScope($baseQuery, auth()->user(), 'station');

        // Summary statistics (computed across all healthy records)
        $totalHealthyAc = (clone $baseQuery)->distinct('aircraft_registration')->count('aircraft_registration');
        $totalDciDceHealthy = (clone $baseQuery)->whereIn('type', ['DCI', 'DCE'])->count();
        $totalTransitGeneral = (clone $baseQuery)->whereIn('type', ['Transit', 'General', 'GCI', 'GCE'])->count();

        $activeStations = (clone $baseQuery)
            ->whereNotNull('station')
            ->where('station', '!=', '')
            ->select('station', DB::raw('count(*) as count'))
            ->groupBy('station')
            ->orderByDesc('count')
            ->limit(6)
            ->pluck('count', 'station')
            ->all();

        $allStations = (clone $baseQuery)
            ->whereNotNull('station')
            ->where('station', '!=', '')
            ->distinct()
            ->orderBy('station')
            ->pluck('station')
            ->all();

        $allOperators = (clone $baseQuery)
            ->whereNotNull('operator')
            ->where('operator', '!=', '')
            ->distinct()
            ->orderBy('operator')
            ->pluck('operator')
            ->all();

        if ($this->activeTab === 'fleet') {
            // Grouped by Aircraft Registration: Showing the latest healthy cleaning report per A/C by date DESC, id DESC
            $latestIds = (clone $baseQuery)
                ->when($this->search, function ($q) {
                    $q->where(function ($sub) {
                        $sub->where('aircraft_registration', 'like', '%'.$this->search.'%')
                            ->orWhere('station', 'like', '%'.$this->search.'%')
                            ->orWhere('operator', 'like', '%'.$this->search.'%');
                    });
                })
                ->when($this->stationFilter, fn ($q) => $q->where('station', $this->stationFilter))
                ->when($this->operatorFilter, fn ($q) => $q->where('operator', $this->operatorFilter))
                ->when($this->cleaningTypeFilter, fn ($q) => $q->where('type', $this->cleaningTypeFilter))
                ->when($this->dateFilter, fn ($q) => $q->whereDate('date', $this->dateFilter))
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get(['id', 'aircraft_registration'])
                ->unique(fn ($row) => strtoupper(trim((string) $row->aircraft_registration)))
                ->pluck('id')
                ->all();

            $records = AircraftCleaning::query()
                ->whereIn('id', $latestIds === [] ? [-1] : $latestIds)
                ->orderByDesc('date')
                ->orderBy('aircraft_registration')
                ->scrollPaginate(50);
        } else {
            // Full AIEC Daily Report Log of Healthy Cleanings
            $records = (clone $baseQuery)
                ->when($this->search, function ($q) {
                    $q->where(function ($sub) {
                        $sub->where('aircraft_registration', 'like', '%'.$this->search.'%')
                            ->orWhere('ref_no', 'like', '%'.$this->search.'%')
                            ->orWhere('station', 'like', '%'.$this->search.'%')
                            ->orWhere('remarks', 'like', '%'.$this->search.'%');
                    });
                })
                ->when($this->stationFilter, fn ($q) => $q->where('station', $this->stationFilter))
                ->when($this->operatorFilter, fn ($q) => $q->where('operator', $this->operatorFilter))
                ->when($this->cleaningTypeFilter, fn ($q) => $q->where('type', $this->cleaningTypeFilter))
                ->when($this->dateFilter, fn ($q) => $q->whereDate('date', $this->dateFilter))
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->scrollPaginate(50);
        }

        $stats = [
            'total_healthy_ac' => $totalHealthyAc,
            'dci_dce_healthy' => $totalDciDceHealthy,
            'transit_general_healthy' => $totalTransitGeneral,
            'active_stations' => $activeStations,
        ];

        return view('livewire.modules.ac-healthy.index', [
            'records' => $records,
            'stats' => $stats,
            'stations' => $allStations,
            'operators' => $allOperators,
        ])->layout('components.layouts.app', ['title' => 'AC Healthy']);
    }
}
