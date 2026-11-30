<?php

namespace App\Livewire\Modules\AircraftCleaning;

use App\Models\AiecStationCapacity;
use App\Models\DcieDailyRemark;
use App\Services\Aiec\StationCapabilityService;
use App\Services\Reports\CapacityMeetingRecapService;
use Carbon\Carbon;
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

    // DCIE Daily Remarks Modal
    public bool $showDcieRemarkModal = false;

    public string $dcieRemarkStation = '';

    public string $dcieRemarkText = '';

    public function mount(): void
    {
        $this->date = $this->date ?: now()->toDateString();
    }

    public function openDcieRemarkModal(string $station, string $currentRemarks = ''): void
    {
        $this->dcieRemarkStation = strtoupper(trim($station));
        $this->dcieRemarkText = $currentRemarks === '-' ? '' : $currentRemarks;
        $this->showDcieRemarkModal = true;
    }

    public function saveDcieRemark(): void
    {
        $this->validate([
            'dcieRemarkStation' => ['required', 'string', 'max:10'],
            'dcieRemarkText' => ['nullable', 'string', 'max:255'],
        ]);

        $dateStr = $this->date ?: now()->toDateString();
        $text = trim($this->dcieRemarkText);

        if ($text === '') {
            DcieDailyRemark::whereDate('work_date', $dateStr)
                ->where('station', $this->dcieRemarkStation)
                ->delete();
        } else {
            DcieDailyRemark::updateOrCreate(
                ['work_date' => $dateStr, 'station' => $this->dcieRemarkStation],
                ['remarks' => $text, 'updated_by' => auth()->id()]
            );
        }

        $this->showDcieRemarkModal = false;
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Remarks DCIE {$this->dcieRemarkStation} berhasil disimpan."]);
    }

    public function closeDcieRemarkModal(): void
    {
        $this->showDcieRemarkModal = false;
        $this->resetValidation();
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

        $dcieReport = app(CapacityMeetingRecapService::class)
            ->dcieDailyReport(Carbon::parse($this->date ?: now()->toDateString()), $this->stationFilter !== '' ? $this->stationFilter : null);

        return view('livewire.modules.aircraft-cleaning.capacity-view', [
            'date' => $this->date,
            'summary' => $capacityData['summary'],
            'stationRows' => $stationRows,
            'aocData' => $aocData,
            'allStations' => array_keys($capacityData['rows']),
            'dcieReport' => $dcieReport,
        ]);
    }
}
