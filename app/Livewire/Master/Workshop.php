<?php

namespace App\Livewire\Master;

use App\Helpers\RoleHelper;
use App\Models\Airport;
use App\Models\ApprovalAssignment;
use App\Models\WorkshopCatalogItem;
use App\Models\WorkshopRack;
use App\Services\ApprovalMatrixService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class Workshop extends Component
{
    #[Url(as: 'tab')]
    public string $activeTab = 'catalog';

    public string $search = '';

    // Catalog Item Modal
    public bool $isCatalogOpen = false;

    #[Locked]
    public ?int $catalogId = null;

    public string $c_part_name = '';

    public string $c_part_number = '';

    public string $c_category = 'Cabin Furnishings';

    public string $c_ata_chapter = '25';

    public int $c_lead_time = 3;

    public string $c_description = '';

    // Rack Modal
    public bool $isRackOpen = false;

    #[Locked]
    public ?int $rackId = null;

    public string $r_rack_code = '';

    public string $r_rack_name = '';

    public string $r_station = 'BTH';

    public string $r_zone = WorkshopRack::ZONE_WORKSHOP_ACTIVE;

    public string $r_notes = '';

    public function mount(): void
    {
        abort_unless($this->canAccess(), 403);
        if (! in_array($this->activeTab, ['catalog', 'racks'], true)) {
            $this->activeTab = 'catalog';
        }
    }

    private function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION])
            || $user->can('master.system.view')
            || app(ApprovalMatrixService::class)->can($user, ApprovalAssignment::CAP_IMS_STOCK_SPECIALIST)
        );
    }

    private function canManage(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY])
            || $user->can('master.system.manage')
            || app(ApprovalMatrixService::class)->can($user, ApprovalAssignment::CAP_IMS_STOCK_SPECIALIST)
        );
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['catalog', 'racks'], true) ? $tab : 'catalog';
        $this->search = '';
    }

    public function create(): void
    {
        if ($this->activeTab === 'catalog') {
            $this->createCatalog();
        } else {
            $this->createRack();
        }
    }

    public function createCatalog(): void
    {
        abort_unless($this->canManage(), 403);
        $this->catalogId = null;
        $this->c_part_name = '';
        $this->c_part_number = '';
        $this->c_category = 'Cabin Furnishings';
        $this->c_ata_chapter = '25';
        $this->c_lead_time = 3;
        $this->c_description = '';
        $this->resetValidation();
        $this->isCatalogOpen = true;
    }

    public function editCatalog(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $row = WorkshopCatalogItem::findOrFail($id);
        $this->catalogId = $row->id;
        $this->c_part_name = (string) $row->part_name;
        $this->c_part_number = (string) $row->part_number;
        $this->c_category = (string) $row->category;
        $this->c_ata_chapter = (string) $row->ata_chapter;
        $this->c_lead_time = (int) $row->standard_lead_time_days;
        $this->c_description = (string) ($row->description ?? '');
        $this->resetValidation();
        $this->isCatalogOpen = true;
    }

    public function saveCatalog(): void
    {
        abort_unless($this->canManage(), 403);
        $this->validate([
            'c_part_name' => ['required', 'string', 'max:150'],
            'c_part_number' => ['required', 'string', 'max:100'],
            'c_category' => ['required', 'string', 'max:100'],
            'c_ata_chapter' => ['required', 'string', 'max:20'],
            'c_lead_time' => ['required', 'integer', 'min:0', 'max:365'],
            'c_description' => ['nullable', 'string', 'max:500'],
        ], [], [
            'c_part_name' => 'nama komponen',
            'c_part_number' => 'part number',
        ]);

        WorkshopCatalogItem::updateOrCreate(
            ['id' => $this->catalogId],
            [
                'part_name' => trim($this->c_part_name),
                'part_number' => strtoupper(trim($this->c_part_number)),
                'category' => trim($this->c_category),
                'ata_chapter' => trim($this->c_ata_chapter),
                'standard_lead_time_days' => $this->c_lead_time,
                'description' => trim($this->c_description) ?: null,
            ]
        );

        $this->isCatalogOpen = false;
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Katalog komponen workshop disimpan.']);
    }

    public function deleteCatalog(int $id): void
    {
        abort_unless($this->canManage(), 403);
        WorkshopCatalogItem::findOrFail($id)->delete();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Item katalog workshop dihapus.']);
    }

    public function createRack(): void
    {
        abort_unless($this->canManage(), 403);
        $this->rackId = null;
        $this->r_rack_code = '';
        $this->r_rack_name = '';
        $this->r_station = 'BTH';
        $this->r_zone = WorkshopRack::ZONE_WORKSHOP_ACTIVE;
        $this->r_notes = '';
        $this->resetValidation();
        $this->isRackOpen = true;
    }

    public function editRack(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $row = WorkshopRack::findOrFail($id);
        $this->rackId = $row->id;
        $this->r_rack_code = (string) $row->rack_code;
        $this->r_rack_name = (string) $row->rack_name;
        $this->r_station = (string) $row->station;
        $this->r_zone = (string) $row->zone;
        $this->r_notes = (string) ($row->notes ?? '');
        $this->resetValidation();
        $this->isRackOpen = true;
    }

    public function saveRack(): void
    {
        abort_unless($this->canManage(), 403);
        $this->r_rack_code = strtoupper(trim($this->r_rack_code));
        $this->r_station = strtoupper(trim($this->r_station));

        $this->validate([
            'r_rack_code' => ['required', 'string', 'max:40', Rule::unique('workshop_racks', 'rack_code')->ignore($this->rackId)],
            'r_rack_name' => ['required', 'string', 'max:120'],
            'r_station' => ['required', 'string', 'max:10'],
            'r_zone' => ['required', Rule::in([
                WorkshopRack::ZONE_INFLOW_STAGING,
                WorkshopRack::ZONE_WORKSHOP_ACTIVE,
                WorkshopRack::ZONE_READY_SERVICEABLE,
                WorkshopRack::ZONE_MAIN_WAREHOUSE,
            ])],
            'r_notes' => ['nullable', 'string', 'max:500'],
        ], [], [
            'r_rack_code' => 'kode rak',
            'r_rack_name' => 'nama rak',
        ]);

        WorkshopRack::updateOrCreate(
            ['id' => $this->rackId],
            [
                'rack_code' => $this->r_rack_code,
                'rack_name' => trim($this->r_rack_name),
                'station' => $this->r_station,
                'zone' => $this->r_zone,
                'notes' => trim($this->r_notes) ?: null,
            ]
        );

        $this->isRackOpen = false;
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Rak {$this->r_rack_code} berhasil disimpan."]);
    }

    public function deleteRack(int $id): void
    {
        abort_unless($this->canManage(), 403);
        WorkshopRack::findOrFail($id)->delete();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Rak workshop dihapus.']);
    }

    public function close(): void
    {
        $this->isCatalogOpen = false;
        $this->isRackOpen = false;
    }

    public function render()
    {
        $catalog = WorkshopCatalogItem::query()
            ->when($this->activeTab === 'catalog' && $this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('part_name', 'like', "%{$this->search}%")
                ->orWhere('part_number', 'like', "%{$this->search}%")
                ->orWhere('category', 'like', "%{$this->search}%")))
            ->orderBy('category')
            ->orderBy('part_name')
            ->get();

        $racks = WorkshopRack::query()
            ->when($this->activeTab === 'racks' && $this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('rack_code', 'like', "%{$this->search}%")
                ->orWhere('rack_name', 'like', "%{$this->search}%")
                ->orWhere('station', 'like', "%{$this->search}%")))
            ->orderBy('station')
            ->orderBy('zone')
            ->orderBy('rack_code')
            ->get();

        return view('livewire.master.workshop', [
            'catalog' => $catalog,
            'racks' => $racks,
            'airports' => Airport::where('status', 'Aktif')->orderBy('kode')->get(['kode', 'nama']),
            'zones' => [
                WorkshopRack::ZONE_INFLOW_STAGING => 'Inflow / Staging',
                WorkshopRack::ZONE_WORKSHOP_ACTIVE => 'Workshop Active',
                WorkshopRack::ZONE_READY_SERVICEABLE => 'Ready / Serviceable',
                WorkshopRack::ZONE_MAIN_WAREHOUSE => 'Main Warehouse',
            ],
            'canManage' => $this->canManage(),
        ])->layout('components.layouts.app', ['title' => 'Master Workshop (Katalog & Rak)']);
    }
}
