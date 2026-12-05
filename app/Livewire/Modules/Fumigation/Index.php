<?php

namespace App\Livewire\Modules\Fumigation;

use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\FumigationWo;
use App\Services\Master\MasterSettings;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $stationFilter = '';

    public bool $showModal = false;

    // Form attributes for manual entry
    public string $wo_number = '';

    public string $aircraft_registration = '';

    public string $date = '';

    public string $station = 'CGK';

    public string $chemical_used = 'Permethrin 10%';

    public string $dosage = '';

    public string $performed_by = '';

    public string $description = 'Disinsection & Fumigasi Cockpit & Cabin Area';

    public string $remarks = '';

    public function mount(): void
    {
        $this->date = now()->toDateString();
    }

    public function openCreateModal(): void
    {
        $this->reset(['wo_number', 'aircraft_registration', 'dosage', 'performed_by', 'remarks']);
        $this->date = now()->toDateString();
        $allowedStations = CbmStation::operationalStationsForUser(auth()->user());
        $this->station = ($allowedStations !== null && ! empty($allowedStations)) ? $allowedStations[0] : 'CGK';
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function save(): void
    {
        $allowedStations = CbmStation::operationalStationsForUser(auth()->user());

        $this->validate([
            'wo_number' => 'required|string|max:64',
            'aircraft_registration' => 'required|string|max:32',
            'date' => 'required|date',
            'station' => 'required|string|max:10',
        ]);

        $cleanStation = strtoupper(trim($this->station));
        if ($allowedStations !== null && ! in_array($cleanStation, $allowedStations, true)) {
            $this->addError('station', 'Station berada di luar cakupan wilayah Anda.');

            return;
        }

        FumigationWo::create([
            'wo_number' => strtoupper(trim($this->wo_number)),
            'aircraft_registration' => strtoupper(trim($this->aircraft_registration)),
            'date' => $this->date,
            'station' => $cleanStation,
            'chemical_used' => $this->chemical_used,
            'dosage' => $this->dosage,
            'performed_by' => $this->performed_by,
            'description' => $this->description,
            'remarks' => $this->remarks,
            'status' => 'Closed',
            'source' => 'Manual Record',
        ]);

        $this->closeModal();
        session()->flash('message', 'Catatan pengerjaan WO Fumigasi berhasil disimpan.');
    }

    public function render()
    {
        $query = FumigationWo::query()
            ->when($this->stationFilter !== '', fn ($q) => $q->where('station', $this->stationFilter))
            ->when($this->search !== '', fn ($q) => $q->where(function ($sq) {
                $sq->where('wo_number', 'like', '%'.$this->search.'%')
                    ->orWhere('aircraft_registration', 'like', '%'.$this->search.'%')
                    ->orWhere('performed_by', 'like', '%'.$this->search.'%')
                    ->orWhere('chemical_used', 'like', '%'.$this->search.'%');
            }));
        CbmStation::applyOperationalStationScope($query, auth()->user(), 'station');

        $records = $query
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->scrollPaginate(25);

        $stations = Airport::where('status', 'Aktif')->orderBy('kode')->get(['kode', 'kota']);
        $chemicals = app(MasterSettings::class)->labels('fumigation_chemical', ['Permethrin 10%']);

        return view('livewire.modules.fumigation.index', [
            'records' => $records,
            'stations' => $stations,
            'chemicals' => $chemicals,
        ])->layout('components.layouts.app', ['title' => 'Fumigasi Cabin & Cockpit']);
    }
}
