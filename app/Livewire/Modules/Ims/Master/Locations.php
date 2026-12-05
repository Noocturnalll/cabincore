<?php

namespace App\Livewire\Modules\Ims\Master;

use App\Models\Airport;
use App\Models\Ims\Item;
use App\Models\Ims\Location;
use App\Models\Ims\Stock;
use App\Models\Ims\TransactionItem;
use App\Services\ApprovalMatrixService;
use App\Services\Master\MasterSettings;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Locations extends Component
{
    use WithPagination;

    public $search = '';

    #[Url(as: 'scope')]
    public string $scopeFilter = '';

    public string $stationFilter = '';

    public $isOpen = false;

    public $isEdit = false;

    #[Locked]
    public $editId = null;

    public $form = [
        'code' => '',
        'name' => '',
        'type' => '',
        'scope_type' => 'station',
        'station_code' => '',
        'is_active' => true,
    ];

    public function mount(): void
    {
        abort_unless(
            app(ApprovalMatrixService::class)->canManageImsStock(auth()->user(), null, null, 'ims.master.manage'),
            403,
            'Anda tidak memiliki akses ke halaman ini.'
        );
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetForm();
        if (in_array($this->scopeFilter, ['central', 'station', 'specialist_project'], true)) {
            $this->form['scope_type'] = $this->scopeFilter;
        }
        if ($this->stationFilter !== '') {
            $this->form['station_code'] = $this->stationFilter;
        }
        $this->isEdit = false;
        $this->isOpen = true;
    }

    public function edit($id, ApprovalMatrixService $matrix): void
    {
        $this->resetForm();
        $record = Location::findOrFail($id);
        abort_unless(
            $matrix->canManageImsStock(auth()->user(), $record->scope_type, $record->station_code, 'ims.master.manage'),
            403,
            'Anda tidak memiliki kewenangan mengubah lokasi milik station/peruntukan lain.'
        );
        $this->editId = $record->id;
        $this->isEdit = true;

        foreach (array_keys($this->form) as $key) {
            $this->form[$key] = $record->{$key} ?? ($key === 'scope_type' ? 'station' : ($key === 'is_active' ? true : ''));
        }

        $this->isOpen = true;
    }

    public function save(ApprovalMatrixService $matrix): void
    {
        $this->validate([
            'form.code' => 'required|string|max:255',
            'form.name' => 'required|string|max:255',
            'form.type' => ['required', Rule::in(app(MasterSettings::class)->codes('ims_location_type'))],
            'form.scope_type' => 'required|in:central,station,specialist_project',
            'form.station_code' => 'nullable|string|max:10',
            'form.is_active' => 'boolean',
        ]);

        $scope = (string) ($this->form['scope_type'] ?: 'station');
        $station = strtoupper(trim((string) ($this->form['station_code'] ?? ''))) ?: null;

        abort_unless(
            $matrix->canManageImsStock(auth()->user(), $scope, $station, 'ims.master.manage'),
            403,
            'Anda tidak memiliki kewenangan mengatur lokasi IMS untuk peruntukan/station ini.'
        );

        $payload = [
            'code' => trim((string) $this->form['code']),
            'name' => trim((string) $this->form['name']),
            'type' => (string) $this->form['type'],
            'scope_type' => $scope,
            'station_code' => $station,
            'is_active' => (bool) $this->form['is_active'],
        ];

        if ($this->isEdit) {
            $record = Location::findOrFail($this->editId);
            abort_unless(
                $matrix->canManageImsStock(auth()->user(), $record->scope_type, $record->station_code, 'ims.master.manage'),
                403,
                'Anda tidak memiliki kewenangan mengubah lokasi milik station/peruntukan lain.'
            );
            $record->update($payload);
            session()->flash('success', 'Data lokasi berhasil diperbarui.');
        } else {
            Location::create($payload);
            session()->flash('success', 'Data lokasi berhasil ditambahkan.');
        }

        $this->isOpen = false;
    }

    public function delete($id, ApprovalMatrixService $matrix): void
    {
        $record = Location::findOrFail($id);

        abort_unless(
            $matrix->canManageImsStock(auth()->user(), $record->scope_type, $record->station_code, 'ims.master.manage'),
            403,
            'Anda tidak memiliki kewenangan menghapus lokasi ini.'
        );

        if (Stock::where('location_id', $record->id)->exists() || Item::where('default_location_id', $record->id)->exists() || TransactionItem::where('location_id', $record->id)->exists()) {
            session()->flash('error', 'Lokasi masih memiliki stok atau riwayat transaksi. Nonaktifkan saja.');

            return;
        }

        try {
            $record->delete();
            session()->flash('success', 'Data berhasil dihapus.');
        } catch (QueryException $e) {
            session()->flash('error', 'Data tidak dapat dihapus karena masih dipakai. Nonaktifkan saja.');
        }
    }

    public function resetForm(): void
    {
        $this->form = [
            'code' => '',
            'name' => '',
            'type' => '',
            'scope_type' => 'station',
            'station_code' => '',
            'is_active' => true,
        ];
        $this->editId = null;
    }

    public function render()
    {
        $query = Location::query()
            ->when($this->scopeFilter !== '', fn ($q) => $q->where('scope_type', $this->scopeFilter))
            ->when($this->stationFilter !== '', fn ($q) => $q->where('station_code', strtoupper($this->stationFilter)))
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$this->search.'%')->orWhere('code', 'like', '%'.$this->search.'%')))
            ->orderBy('scope_type')
            ->orderBy('station_code')
            ->orderBy('code');

        return view('livewire.modules.ims.master.locations', [
            'records' => $query->scrollPaginate(50),
            'airports' => Airport::where('status', 'Aktif')->orderBy('kode')->get(['kode', 'nama']),
        ])->layout('components.layouts.app', ['title' => 'Lokasi & Rak - IMS Master']);
    }
}
