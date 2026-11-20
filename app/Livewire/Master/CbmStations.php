<?php

namespace App\Livewire\Master;

use App\Helpers\RoleHelper;
use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class CbmStations extends Component
{
    use WithPagination;

    public $search = '';

    public $areaFilter = '';

    public $statusFilter = '';

    public $cbm_station_id;

    public $station_code = '';

    public $station_name = '';

    public $area = CbmStation::AREA_BASE;

    public $pic_role = RoleHelper::PIC_CBM;

    public $pic_user_id = null;

    public $status = 'Aktif';

    public $notes = '';

    public $isEditMode = false;

    public $isOpen = false;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingAreaFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStationCode($val): void
    {
        $val = strtoupper(trim((string) $val));
        if ($val !== '' && empty($this->station_name)) {
            $airport = Airport::where('kode', $val)->first();
            if ($airport) {
                $this->station_name = $airport->nama;
            }
        }
    }

    public function updatedArea($val): void
    {
        // Automatically default pic_role based on selected area
        $this->pic_role = match ($val) {
            CbmStation::AREA_OUT_A => RoleHelper::PIC_OUT_STA_A,
            CbmStation::AREA_OUT_B => RoleHelper::PIC_OUT_STA_B,
            default => RoleHelper::PIC_CBM,
        };
    }

    public function create(): void
    {
        $this->resetInputFields();
        $this->isOpen = true;
        $this->isEditMode = false;
    }

    public function openCreateModal(): void
    {
        $this->create();
    }

    public function edit(int $id): void
    {
        $this->resetInputFields();
        $record = CbmStation::findOrFail($id);
        $this->cbm_station_id = $id;
        $this->station_code = $record->station_code;
        $this->station_name = $record->station_name;
        $this->area = $record->area;
        $this->pic_role = $record->pic_role;
        $this->pic_user_id = $record->pic_user_id;
        $this->status = $record->status;
        $this->notes = $record->notes ?? '';

        $this->isOpen = true;
        $this->isEditMode = true;
    }

    protected function rules(): array
    {
        return [
            'station_code' => ['required', 'string', 'max:10', Rule::unique('cbm_stations', 'station_code')->ignore($this->cbm_station_id)],
            'station_name' => ['required', 'string', 'max:100'],
            'area' => ['required', Rule::in(CbmStation::AREAS)],
            'pic_role' => ['nullable', 'string', 'max:50'],
            'pic_user_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', Rule::in(['Aktif', 'Tidak Aktif'])],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'station_code' => 'kode station',
            'station_name' => 'nama station',
            'area' => 'area pembagian CBM',
            'pic_role' => 'peran PIC',
            'pic_user_id' => 'user PIC',
            'status' => 'status',
            'notes' => 'catatan / keterangan',
        ];
    }

    public function save(): void
    {
        if ($this->isEditMode) {
            $this->update();
        } else {
            $this->store();
        }
    }

    public function store(): void
    {
        $this->station_code = strtoupper(trim((string) $this->station_code));
        $this->validate();

        CbmStation::create([
            'station_code' => $this->station_code,
            'station_name' => $this->station_name,
            'area' => $this->area,
            'pic_role' => $this->pic_role,
            'pic_user_id' => $this->pic_user_id ?: null,
            'status' => $this->status,
            'notes' => $this->notes,
        ]);

        $this->close();
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Station {$this->station_code} berhasil ditambahkan ke Area {$this->area}."]);
    }

    public function update(): void
    {
        $this->station_code = strtoupper(trim((string) $this->station_code));
        $this->validate();

        $station = CbmStation::findOrFail($this->cbm_station_id);
        $station->update([
            'station_code' => $this->station_code,
            'station_name' => $this->station_name,
            'area' => $this->area,
            'pic_role' => $this->pic_role,
            'pic_user_id' => $this->pic_user_id ?: null,
            'status' => $this->status,
            'notes' => $this->notes,
        ]);

        $this->close();
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Data station {$this->station_code} berhasil diperbarui."]);
    }

    public function delete(int $id): void
    {
        $station = CbmStation::findOrFail($id);
        $code = $station->station_code;
        $station->delete();

        $this->dispatch('notify', ['icon' => 'success', 'message' => "Station {$code} berhasil dihapus dari data CBM."]);
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetInputFields();
    }

    public function resetInputFields(): void
    {
        $this->cbm_station_id = null;
        $this->station_code = '';
        $this->station_name = '';
        $this->area = CbmStation::AREA_BASE;
        $this->pic_role = RoleHelper::PIC_CBM;
        $this->pic_user_id = null;
        $this->status = 'Aktif';
        $this->notes = '';
        $this->resetValidation();
    }

    public function render()
    {
        $query = CbmStation::query()
            ->with('picUser')
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('station_code', 'like', '%'.$this->search.'%')
                ->orWhere('station_name', 'like', '%'.$this->search.'%')
                ->orWhere('notes', 'like', '%'.$this->search.'%')))
            ->when($this->areaFilter !== '', fn ($q) => $q->where('area', $this->areaFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderByRaw("CASE WHEN area = '".CbmStation::AREA_BASE."' THEN 1 WHEN area = '".CbmStation::AREA_OUT_A."' THEN 2 WHEN area = '".CbmStation::AREA_OUT_B."' THEN 3 ELSE 4 END")
            ->orderBy('station_code');

        $users = User::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'station']);

        $airports = Airport::query()->where('status', 'Aktif')->orderBy('kode')->get(['kode', 'nama', 'kota']);

        $countsByArea = CbmStation::query()
            ->where('status', 'Aktif')
            ->groupBy('area')
            ->selectRaw('area, count(*) as total')
            ->pluck('total', 'area')
            ->all();

        return view('livewire.master.cbm-stations', [
            'stations' => $query->paginate(15),
            'users' => $users,
            'airports' => $airports,
            'areas' => CbmStation::AREAS,
            'countsByArea' => $countsByArea,
            'totals' => [
                'all' => CbmStation::count(),
                'active' => CbmStation::where('status', 'Aktif')->count(),
            ],
        ])->layout('components.layouts.app', ['title' => 'Master Station & Area CBM']);
    }
}
