<?php

namespace App\Livewire\Modules\TransitCheck;

use App\Models\CbmStation;
use App\Models\TransitCheck;
use Livewire\Attributes\Url;
use Livewire\Component;

class Index extends Component
{
    #[Url(as: 'tab')]
    public string $activeTab = 'cbm'; // 'cbm' or 'aiec'

    public string $search = '';

    public string $stationFilter = '';

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['cbm', 'aiec'])) {
            $this->activeTab = $tab;
        }
    }

    public function render()
    {
        $user = auth()->user();

        $cbmQuery = TransitCheck::query()
            ->where('category', 'cbm')
            ->when($this->stationFilter !== '', fn ($q) => $q->where('station', $this->stationFilter))
            ->when($this->search !== '', fn ($q) => $q->where(function ($sq) {
                $sq->where('flight', 'like', '%'.$this->search.'%')
                    ->orWhere('reg', 'like', '%'.$this->search.'%')
                    ->orWhere('technician', 'like', '%'.$this->search.'%');
            }));
        CbmStation::applyOperationalStationScope($cbmQuery, $user, 'station');

        $aiecQuery = TransitCheck::query()
            ->where('category', 'aiec')
            ->when($this->stationFilter !== '', fn ($q) => $q->where('station', $this->stationFilter))
            ->when($this->search !== '', fn ($q) => $q->where(function ($sq) {
                $sq->where('flight', 'like', '%'.$this->search.'%')
                    ->orWhere('reg', 'like', '%'.$this->search.'%')
                    ->orWhere('technician', 'like', '%'.$this->search.'%');
            }));
        CbmStation::applyOperationalStationScope($aiecQuery, $user, 'station');

        return view('livewire.modules.transit-check.index', [
            'cbmRecords' => $cbmQuery->get(),
            'aiecRecords' => $aiecQuery->get(),
        ])->layout('components.layouts.app', ['title' => 'Transit Check']);
    }
}
