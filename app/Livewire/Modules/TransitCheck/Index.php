<?php

namespace App\Livewire\Modules\TransitCheck;

use App\Models\CbmStation;
use App\Services\TransitCheck\TransitCheckReportService;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(as: 'tab')]
    public string $activeTab = 'cbm'; // 'cbm' or 'aiec'

    public string $search = '';

    public string $stationFilter = '';

    #[Url(as: 'd')]
    public string $dateFilter = '';

    public function updatedSearch(): void
    {
        $this->resetPage('cbmPage');
        $this->resetPage('aiecPage');
    }

    public function updatedStationFilter(): void
    {
        $this->resetPage('cbmPage');
        $this->resetPage('aiecPage');
    }

    public function updatedDateFilter(): void
    {
        $this->resetPage('cbmPage');
        $this->resetPage('aiecPage');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['cbm', 'aiec'], true)) {
            $this->activeTab = $tab;
            $this->resetPage('cbmPage');
            $this->resetPage('aiecPage');
        }
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->stationFilter = '';
        $this->dateFilter = '';
        $this->resetPage('cbmPage');
        $this->resetPage('aiecPage');
    }

    public function render()
    {
        $user = auth()->user();
        $service = app(TransitCheckReportService::class);

        $summary = $service->summaryCounts(
            $user,
            null,
            $this->search,
            $this->stationFilter,
            $this->dateFilter
        );

        $cbmRecords = $this->activeTab === 'cbm'
            ? $service->paginateCbm($user, $this->search, $this->stationFilter, $this->dateFilter, 25)
            : null;

        $aiecRecords = $this->activeTab === 'aiec'
            ? $service->paginateAiec($user, $this->search, $this->stationFilter, $this->dateFilter, 25)
            : null;

        $allowedStations = CbmStation::operationalStationsForUser($user);
        $stationOptions = CbmStation::masterStationOptions($this->stationFilter ?: null)
            ->when($allowedStations !== null, fn ($c) => $c->filter(fn ($s) => in_array($s->kode, $allowedStations, true))->values());

        return view('livewire.modules.transit-check.index', [
            'cbmRecords' => $cbmRecords,
            'aiecRecords' => $aiecRecords,
            'summary' => $summary,
            'stationOptions' => $stationOptions,
        ])->layout('components.layouts.app', ['title' => 'Transit Check']);
    }
}
