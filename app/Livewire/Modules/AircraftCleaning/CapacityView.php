<?php

namespace App\Livewire\Modules\AircraftCleaning;

use App\Models\AiecStationCapacity;
use App\Services\Aiec\StationCapabilityService;
use Livewire\Attributes\Url;
use Livewire\Component;

class CapacityView extends Component
{
    #[Url]
    public string $date = '';

    #[Url]
    public string $stationFilter = '';

    // Modal Edit Target Kapasitas
    public bool $showEditModal = false;

    public ?int $editingStationId = null;

    public string $editStation = '';

    public int $editDci = 0;

    public int $editDce = 0;

    public int $editGc = 0;

    public string $editRemarks = '';

    public function mount(): void
    {
        $this->date = $this->date ?: now()->toDateString();
    }

    public function openEditModal(string $station): void
    {
        $cap = AiecStationCapacity::where('station', $station)->first();
        if ($cap) {
            $this->editingStationId = $cap->id;
            $this->editStation = $cap->station;
            $this->editDci = $cap->dci_capacity;
            $this->editDce = $cap->dce_capacity;
            $this->editGc = $cap->gc_capacity;
            $this->editRemarks = $cap->remarks ?? '';
            $this->showEditModal = true;
        }
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->reset(['editingStationId', 'editStation', 'editDci', 'editDce', 'editGc', 'editRemarks']);
    }

    public function saveCapacity(): void
    {
        $this->validate([
            'editDci' => 'required|integer|min:0|max:50',
            'editDce' => 'required|integer|min:0|max:50',
            'editGc' => 'required|integer|min:0|max:100',
            'editRemarks' => 'nullable|string|max:255',
        ]);

        if ($this->editingStationId) {
            $cap = AiecStationCapacity::findOrFail($this->editingStationId);
            $cap->update([
                'dci_capacity' => $this->editDci,
                'dce_capacity' => $this->editDce,
                'gc_capacity' => $this->editGc,
                'remarks' => $this->editRemarks,
            ]);

            $this->closeEditModal();
            $this->dispatch('notify', [
                'icon' => 'success',
                'message' => "Target kapasitas station {$cap->station} berhasil diperbarui.",
            ]);
        }
    }

    public function render()
    {
        $capacityData = StationCapabilityService::getNightRonCapacityComparison($this->date);
        $aocData = StationCapabilityService::getAocDashboardComparison(null, $this->date);

        $stationRows = collect($capacityData['rows']);
        if ($this->stationFilter !== '') {
            $stationRows = $stationRows->filter(fn ($r) => $r['station'] === $this->stationFilter);
        }

        return view('livewire.modules.aircraft-cleaning.capacity-view', [
            'date' => $this->date,
            'summary' => $capacityData['summary'],
            'stationRows' => $stationRows,
            'aocData' => $aocData,
            'allStations' => array_keys($capacityData['rows']),
        ]);
    }
}
