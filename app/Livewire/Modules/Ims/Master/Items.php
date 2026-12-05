<?php

namespace App\Livewire\Modules\Ims\Master;

use App\Models\Airport;
use App\Models\Ims\Category;
use App\Models\Ims\Item;
use App\Models\Ims\Location;
use App\Models\Ims\TransactionItem;
use App\Models\Ims\Unit;
use App\Services\ApprovalMatrixService;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Items extends Component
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
        'part_number' => '',
        'name' => '',
        'description' => '',
        'category_id' => '',
        'unit_id' => '',
        'default_location_id' => '',
        'scope_type' => 'station',
        'station_code' => '',
        'min_stock' => 0,
        'tracking_type' => 'quantity',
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
        $record = Item::findOrFail($id);
        abort_unless(
            $matrix->canManageImsStock(auth()->user(), $record->scope_type, $record->station_code, 'ims.master.manage'),
            403,
            'Anda tidak memiliki kewenangan mengubah master barang milik station/peruntukan lain.'
        );
        $this->editId = $record->id;
        $this->isEdit = true;

        foreach (array_keys($this->form) as $key) {
            $this->form[$key] = $record->{$key} ?? match ($key) {
                'scope_type' => 'station',
                'min_stock' => 0,
                'tracking_type' => 'quantity',
                'is_active' => true,
                default => '',
            };
        }

        $this->isOpen = true;
    }

    public function save(ApprovalMatrixService $matrix): void
    {
        $this->validate([
            'form.part_number' => 'required|string|max:255',
            'form.name' => 'required|string|max:255',
            'form.description' => 'nullable|string',
            'form.category_id' => 'required|exists:ims_categories,id',
            'form.unit_id' => 'required|exists:ims_units,id',
            'form.default_location_id' => 'nullable|exists:ims_locations,id',
            'form.scope_type' => 'required|in:central,station,specialist_project',
            'form.station_code' => 'nullable|string|max:10',
            'form.min_stock' => 'nullable|numeric|min:0',
            'form.tracking_type' => 'required|in:quantity,serial',
            'form.is_active' => 'boolean',
        ]);

        $scope = (string) ($this->form['scope_type'] ?: 'station');
        $station = strtoupper(trim((string) ($this->form['station_code'] ?? ''))) ?: null;

        abort_unless(
            $matrix->canManageImsStock(auth()->user(), $scope, $station, 'ims.master.manage'),
            403,
            'Anda tidak memiliki kewenangan mengatur master barang untuk peruntukan/station ini.'
        );

        $payload = $this->form;
        $payload['default_location_id'] = $payload['default_location_id'] ?: null;
        $payload['scope_type'] = $scope;
        $payload['station_code'] = $station;
        $payload['min_stock'] = $payload['min_stock'] === '' || $payload['min_stock'] === null ? 0 : $payload['min_stock'];

        if ($this->isEdit) {
            $record = Item::findOrFail($this->editId);
            abort_unless(
                $matrix->canManageImsStock(auth()->user(), $record->scope_type, $record->station_code, 'ims.master.manage'),
                403,
                'Anda tidak memiliki kewenangan mengubah master barang milik station/peruntukan lain.'
            );
            $record->update($payload);
            session()->flash('success', 'Data barang berhasil diperbarui.');
        } else {
            Item::create($payload);
            session()->flash('success', 'Data barang berhasil ditambahkan.');
        }

        $this->isOpen = false;
    }

    public function delete($id, ApprovalMatrixService $matrix): void
    {
        $record = Item::findOrFail($id);

        abort_unless(
            $matrix->canManageImsStock(auth()->user(), $record->scope_type, $record->station_code, 'ims.master.manage'),
            403,
            'Anda tidak memiliki kewenangan menghapus barang ini.'
        );

        if ($record->stocks()->exists() || TransactionItem::where('item_id', $record->id)->exists()) {
            session()->flash('error', 'Barang sudah memiliki stok atau riwayat transaksi. Nonaktifkan saja.');

            return;
        }

        try {
            $record->delete();
            session()->flash('success', 'Data barang berhasil dihapus.');
        } catch (QueryException $e) {
            session()->flash('error', 'Barang tidak dapat dihapus karena sudah memiliki stok atau riwayat. Nonaktifkan saja.');
        }
    }

    public function resetForm(): void
    {
        $this->form = [
            'part_number' => '',
            'name' => '',
            'description' => '',
            'category_id' => '',
            'unit_id' => '',
            'default_location_id' => '',
            'scope_type' => 'station',
            'station_code' => '',
            'min_stock' => 0,
            'tracking_type' => 'quantity',
            'is_active' => true,
        ];
        $this->editId = null;
    }

    public function render()
    {
        $query = Item::with(['category', 'unit', 'location'])
            ->when($this->scopeFilter !== '', fn ($q) => $q->where('scope_type', $this->scopeFilter))
            ->when($this->stationFilter !== '', fn ($q) => $q->where('station_code', strtoupper($this->stationFilter)))
            ->when($this->search, function ($q) {
                $q->where(function ($w) {
                    $w->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('part_number', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('scope_type')
            ->orderBy('station_code')
            ->orderBy('part_number');

        return view('livewire.modules.ims.master.items', [
            'records' => $query->scrollPaginate(50),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'units' => Unit::where('is_active', true)->orderBy('code')->get(),
            'locations' => Location::where('is_active', true)->orderBy('code')->get(),
            'airports' => Airport::where('status', 'Aktif')->orderBy('kode')->get(['kode', 'nama']),
        ])->layout('components.layouts.app', ['title' => 'Data Barang - IMS Master']);
    }
}
