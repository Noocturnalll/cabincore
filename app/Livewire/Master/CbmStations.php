<?php

namespace App\Livewire\Master;

use App\Helpers\RoleHelper;
use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\User;
use App\Services\Auth\ModulePermissionService;
use App\Services\Dashboard\DashboardSummarySyncService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class CbmStations extends Component
{
    use WithPagination;

    public $search = '';

    public $areaFilter = '';

    public $korhubFilter = '';

    public $statusFilter = '';

    #[Locked]
    public $cbm_station_id;

    public $station_code = '';

    public $station_name = '';

    public $area = CbmStation::AREA_BASE;

    public $korhub = '';

    public bool $is_painting_hub = false;

    public bool $has_cbm = true;

    public bool $has_aiec = false;

    public $pic_role = RoleHelper::PIC_CBM;

    public $pic_user_id = null;

    public $status = 'Aktif';

    public $notes = '';

    public $isEditMode = false;

    public $isOpen = false;

    public function mount(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'master_cbm_stations');

        if (! app()->runningUnitTests() && CbmStation::withTrashed()->count() === 0) {
            CbmStation::syncFromKorhubDefaults();
        }
    }

    public function hydrate(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'master_cbm_stations');
    }

    public function syncFromKorhub(): void
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_cbm_stations');
        $result = CbmStation::syncFromKorhubDefaults();
        app(DashboardSummarySyncService::class)->invalidateAll();
        $msg = "Sinkronisasi Korhub selesai: {$result['created']} STA baru ditambahkan, {$result['updated']} STA diperbarui.";
        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
        session()->flash('message', $msg);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingAreaFilter(): void
    {
        $this->resetPage();
    }

    public function updatingKorhubFilter(): void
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
        $this->pic_role = $val === RoleHelper::KORHUB_7 ? RoleHelper::PIC_PAINTING : RoleHelper::PIC_CBM;
    }

    public function create(): void
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_cbm_stations');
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
        ModulePermissionService::authorizeManage(auth()->user(), 'master_cbm_stations');
        $this->resetInputFields();
        $record = CbmStation::findOrFail($id);
        $this->cbm_station_id = $id;
        $this->station_code = $record->station_code;
        $this->station_name = $record->station_name;
        $this->area = $record->area;
        $this->korhub = (string) ($record->korhub ?? '');
        $this->is_painting_hub = (bool) $record->is_painting_hub;
        $this->has_cbm = (bool) ($record->has_cbm ?? true);
        $this->has_aiec = (bool) ($record->has_aiec ?? false);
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
            'korhub' => ['nullable', 'string', 'max:60'],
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
        ModulePermissionService::authorizeManage(auth()->user(), 'master_cbm_stations');
        if ($this->isEditMode) {
            $this->update();
        } else {
            $this->store();
        }
    }

    public function store(): void
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_cbm_stations');
        $this->station_code = strtoupper(trim((string) $this->station_code));
        $khTrimmed = trim((string) $this->korhub);
        if ($khTrimmed === '' || $khTrimmed === RoleHelper::KORHUB_PAINTING) {
            $khTrimmed = $this->is_painting_hub ? RoleHelper::KORHUB_7 : RoleHelper::KORHUB_1;
        }
        $this->korhub = $khTrimmed;
        $this->area = in_array($khTrimmed, CbmStation::AREAS, true) ? $khTrimmed : RoleHelper::KORHUB_1;
        $this->validate();

        CbmStation::create([
            'station_code' => $this->station_code,
            'station_name' => $this->station_name,
            'area' => $this->area,
            'korhub' => $khTrimmed ?: null,
            'is_painting_hub' => $this->is_painting_hub,
            'has_cbm' => $this->has_cbm,
            'has_aiec' => $this->has_aiec,
            'pic_role' => $this->pic_role,
            'pic_user_id' => $this->pic_user_id ?: null,
            'status' => $this->status,
            'notes' => $this->notes,
        ]);
        CbmStation::flushCache();
        app(DashboardSummarySyncService::class)->invalidateAll();

        $this->close();
        $khLabel = $khTrimmed !== '' ? $khTrimmed : 'daftar CBM';
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Station {$this->station_code} berhasil ditambahkan ke {$khLabel}."]);
    }

    public function update(): void
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_cbm_stations');
        $this->station_code = strtoupper(trim((string) $this->station_code));
        $khTrimmed = trim((string) $this->korhub);
        if ($khTrimmed === RoleHelper::KORHUB_PAINTING) {
            $khTrimmed = RoleHelper::KORHUB_7;
        }
        $this->korhub = $khTrimmed;
        $this->area = in_array($khTrimmed, CbmStation::AREAS, true) ? $khTrimmed : RoleHelper::KORHUB_1;
        $this->validate();

        $station = CbmStation::findOrFail($this->cbm_station_id);
        $station->update([
            'station_code' => $this->station_code,
            'station_name' => $this->station_name,
            'area' => $this->area,
            'korhub' => trim((string) $this->korhub) ?: null,
            'is_painting_hub' => $this->is_painting_hub,
            'has_cbm' => $this->has_cbm,
            'has_aiec' => $this->has_aiec,
            'pic_role' => $this->pic_role,
            'pic_user_id' => $this->pic_user_id ?: null,
            'status' => $this->status,
            'notes' => $this->notes,
        ]);
        CbmStation::flushCache();
        app(DashboardSummarySyncService::class)->invalidateAll();

        $this->close();
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Data station {$this->station_code} berhasil diperbarui."]);
    }

    public function delete(int $id): void
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_cbm_stations');
        $station = CbmStation::findOrFail($id);
        $code = $station->station_code;
        $station->delete();
        CbmStation::flushCache();
        app(DashboardSummarySyncService::class)->invalidateAll();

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
        $this->korhub = '';
        $this->is_painting_hub = false;
        $this->has_cbm = true;
        $this->has_aiec = false;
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
            ->when($this->korhubFilter !== '', function ($q) {
                if ($this->korhubFilter === RoleHelper::KORHUB_PAINTING) {
                    $q->where('is_painting_hub', true);
                } else {
                    $q->where('korhub', $this->korhubFilter);
                }
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderByRaw('CASE WHEN korhub IS NULL OR TRIM(korhub) = "" THEN 99 ELSE 1 END')
            ->orderBy('korhub')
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
            'stations' => $query->scrollPaginate(50),
            'users' => $users,
            'airports' => $airports,
            'areas' => CbmStation::AREAS,
            'korhubMap' => CbmStation::korhubStationMap(),
            'korhubOptions' => array_values(array_filter(RoleHelper::KORHUB_ROLES, fn ($r) => $r !== RoleHelper::KORHUB_PAINTING)),
            'allKorhubFilters' => RoleHelper::KORHUB_ROLES,
            'countsByArea' => $countsByArea,
            'totals' => [
                'all' => CbmStation::count(),
                'active' => CbmStation::where('status', 'Aktif')->count(),
            ],
        ])->layout('components.layouts.app', ['title' => 'Master Station & Area CBM']);
    }
}
