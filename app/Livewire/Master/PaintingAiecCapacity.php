<?php

namespace App\Livewire\Master;

use App\Helpers\RoleHelper;
use App\Models\AiecStationCapacity;
use App\Models\Airport;
use App\Models\Aoc;
use App\Models\PaintingCapacityConfig;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class PaintingAiecCapacity extends Component
{
    #[Url(as: 'tab')]
    public string $activeTab = 'painting';

    public bool $embedded = false;

    public string $forcedTab = '';

    public string $search = '';

    // Painting Capacity Modal
    public bool $isPaintingOpen = false;

    #[Locked]
    public ?int $paintingId = null;

    public string $p_station = 'CGK';

    public string $p_aoc = 'JT';

    public int $p_qty = 1;

    public string $p_qty_mode = PaintingCapacityConfig::MODE_PER_AOC;

    public int $p_sort_order = 0;

    public bool $p_active = true;

    public string $p_notes = '';

    // AIEC / DCIE Capacity Modal
    public bool $isAiecOpen = false;

    #[Locked]
    public ?int $aiecId = null;

    public string $a_station = '';

    public int $a_dci_capacity = 1;

    public int $a_dce_capacity = 1;

    public int $a_gc_capacity = 2;

    public int $a_sort_order = 0;

    public bool $a_active = true;

    public string $a_remarks = '';

    public function mount(string $forcedTab = '', bool $embedded = false): void
    {
        abort_unless($this->canAccess(), 403);
        $this->embedded = $embedded;
        if ($forcedTab !== '' && in_array($forcedTab, ['painting', 'aiec'], true)) {
            $this->forcedTab = $forcedTab;
            $this->activeTab = $forcedTab;
        } elseif (! in_array($this->activeTab, ['painting', 'aiec'], true)) {
            $this->activeTab = 'painting';
        }
    }

    private function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA, RoleHelper::PIC_PAINTING, RoleHelper::PIC_AIEC])
            || $user->canAny(['master.capacity.view', 'master.system.view', 'menu.capacity'])
        );
    }

    private function canManage(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PIC_PAINTING, RoleHelper::PIC_AIEC])
            || $user->canAny(['master.capacity.manage', 'master.system.manage'])
        );
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['painting', 'aiec'], true) ? $tab : 'painting';
        $this->search = '';
    }

    public function create(): void
    {
        if ($this->activeTab === 'painting') {
            $this->createPainting();
        } else {
            $this->createAiec();
        }
    }

    public function createPainting(): void
    {
        abort_unless($this->canManage(), 403);
        $this->paintingId = null;
        $this->p_station = 'CGK';
        $this->p_aoc = 'JT';
        $this->p_qty = 1;
        $this->p_qty_mode = PaintingCapacityConfig::MODE_PER_AOC;
        $this->p_sort_order = (int) PaintingCapacityConfig::max('sort_order') + 1;
        $this->p_active = true;
        $this->p_notes = '';
        $this->resetValidation();
        $this->isPaintingOpen = true;
    }

    public function editPainting(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $row = PaintingCapacityConfig::findOrFail($id);
        $this->paintingId = $row->id;
        $this->p_station = (string) $row->station_code;
        $this->p_aoc = (string) $row->aoc_code;
        $this->p_qty = (int) $row->qty;
        $this->p_qty_mode = (string) $row->qty_mode;
        $this->p_sort_order = (int) $row->sort_order;
        $this->p_active = (bool) $row->is_active;
        $this->p_notes = (string) ($row->notes ?? '');
        $this->resetValidation();
        $this->isPaintingOpen = true;
    }

    public function savePainting(): void
    {
        abort_unless($this->canManage(), 403);
        $this->p_station = strtoupper(trim($this->p_station));
        $this->p_aoc = strtoupper(trim($this->p_aoc));

        $this->validate([
            'p_station' => ['required', 'string', 'max:10'],
            'p_aoc' => [
                'required',
                'string',
                'max:12',
                Rule::unique('painting_capacity_configs', 'aoc_code')
                    ->where('station_code', $this->p_station)
                    ->ignore($this->paintingId),
            ],
            'p_qty' => ['required', 'integer', 'min:0', 'max:99'],
            'p_qty_mode' => ['required', Rule::in([PaintingCapacityConfig::MODE_PER_AOC, PaintingCapacityConfig::MODE_SHARED_STATION])],
            'p_sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'p_notes' => ['nullable', 'string', 'max:255'],
        ], [], [
            'p_station' => 'station',
            'p_aoc' => 'maskapai (AOC)',
            'p_qty' => 'QTY kapasitas',
        ]);

        PaintingCapacityConfig::updateOrCreate(
            ['id' => $this->paintingId],
            [
                'station_code' => $this->p_station,
                'aoc_code' => $this->p_aoc,
                'qty' => $this->p_qty,
                'qty_mode' => $this->p_qty_mode,
                'sort_order' => $this->p_sort_order,
                'is_active' => $this->p_active,
                'notes' => trim($this->p_notes) ?: null,
            ]
        );

        // Keep qty_mode & shared qty consistent across the same station when shared_station is selected
        if ($this->p_qty_mode === PaintingCapacityConfig::MODE_SHARED_STATION) {
            PaintingCapacityConfig::where('station_code', $this->p_station)->update([
                'qty_mode' => PaintingCapacityConfig::MODE_SHARED_STATION,
                'qty' => $this->p_qty,
            ]);
        }

        $this->isPaintingOpen = false;
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Master Painting Capacity {$this->p_station} ({$this->p_aoc}) berhasil disimpan."]);
    }

    public function togglePainting(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $row = PaintingCapacityConfig::findOrFail($id);
        $row->update(['is_active' => ! $row->is_active]);
    }

    public function deletePainting(int $id): void
    {
        abort_unless($this->canManage(), 403);
        PaintingCapacityConfig::findOrFail($id)->delete();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Baris Painting Capacity berhasil dihapus.']);
    }

    public function createAiec(): void
    {
        abort_unless($this->canManage(), 403);
        $this->aiecId = null;
        $this->a_station = '';
        $this->a_dci_capacity = 1;
        $this->a_dce_capacity = 1;
        $this->a_gc_capacity = 2;
        $this->a_sort_order = (int) AiecStationCapacity::max('sort_order') + 1;
        $this->a_active = true;
        $this->a_remarks = '';
        $this->resetValidation();
        $this->isAiecOpen = true;
    }

    public function editAiec(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $row = AiecStationCapacity::findOrFail($id);
        $this->aiecId = $row->id;
        $this->a_station = (string) $row->station;
        $this->a_dci_capacity = (int) $row->dci_capacity;
        $this->a_dce_capacity = (int) $row->dce_capacity;
        $this->a_gc_capacity = (int) $row->gc_capacity;
        $this->a_sort_order = (int) ($row->sort_order ?? 0);
        $this->a_active = (bool) ($row->is_active ?? true);
        $this->a_remarks = (string) ($row->remarks ?? '');
        $this->resetValidation();
        $this->isAiecOpen = true;
    }

    public function saveAiec(): void
    {
        abort_unless($this->canManage(), 403);
        $this->a_station = strtoupper(trim($this->a_station));

        $this->validate([
            'a_station' => ['required', 'string', 'max:10', Rule::unique('aiec_station_capacities', 'station')->ignore($this->aiecId)],
            'a_dci_capacity' => ['required', 'integer', 'min:0', 'max:50'],
            'a_dce_capacity' => ['required', 'integer', 'min:0', 'max:50'],
            'a_gc_capacity' => ['required', 'integer', 'min:0', 'max:100'],
            'a_sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'a_remarks' => ['nullable', 'string', 'max:255'],
        ], [], [
            'a_station' => 'station',
            'a_dci_capacity' => 'kapasitas DCI',
            'a_dce_capacity' => 'kapasitas DCE',
            'a_gc_capacity' => 'kapasitas General Cleaning',
        ]);

        AiecStationCapacity::updateOrCreate(
            ['id' => $this->aiecId],
            [
                'station' => $this->a_station,
                'dci_capacity' => $this->a_dci_capacity,
                'dce_capacity' => $this->a_dce_capacity,
                'gc_capacity' => $this->a_gc_capacity,
                'sort_order' => $this->a_sort_order,
                'is_active' => $this->a_active,
                'remarks' => trim($this->a_remarks) ?: null,
            ]
        );

        $this->isAiecOpen = false;
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Master AIEC / DCIE Capacity {$this->a_station} berhasil disimpan."]);
    }

    public function toggleAiec(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $row = AiecStationCapacity::findOrFail($id);
        $row->update(['is_active' => ! $row->is_active]);
    }

    public function deleteAiec(int $id): void
    {
        abort_unless($this->canManage(), 403);
        AiecStationCapacity::findOrFail($id)->delete();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Station AIEC Capacity berhasil dihapus.']);
    }

    public function close(): void
    {
        $this->isPaintingOpen = false;
        $this->isAiecOpen = false;
    }

    public function render()
    {
        $paintingRows = PaintingCapacityConfig::query()
            ->when($this->activeTab === 'painting' && $this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('station_code', 'like', "%{$this->search}%")
                ->orWhere('aoc_code', 'like', "%{$this->search}%")
                ->orWhere('notes', 'like', "%{$this->search}%")))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $aiecRows = AiecStationCapacity::query()
            ->when($this->activeTab === 'aiec' && $this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('station', 'like', "%{$this->search}%")
                ->orWhere('remarks', 'like', "%{$this->search}%")))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('livewire.master.painting-aiec-capacity', [
            'paintingRows' => $paintingRows,
            'aiecRows' => $aiecRows,
            'totalAiecDcieCap' => $aiecRows->where('is_active', true)->sum(fn ($r) => (int) $r->dci_capacity + (int) $r->dce_capacity),
            'airports' => Airport::where('status', 'Aktif')->orderBy('kode')->get(['kode', 'nama']),
            'aocOptions' => Aoc::activeOptions(),
            'canManage' => $this->canManage(),
        ])->layout('components.layouts.app', ['title' => 'Master Painting & AIEC Capacity']);
    }
}
