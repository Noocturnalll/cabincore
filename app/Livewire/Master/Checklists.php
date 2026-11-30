<?php

namespace App\Livewire\Master;

use App\Helpers\RoleHelper;
use App\Models\InspectionChecklistItem;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class Checklists extends Component
{
    #[Url(as: 'tab')]
    public string $activeTab = 'acsc';

    public string $search = '';

    public string $areaFilter = '';

    public bool $isOpen = false;

    #[Locked]
    public ?int $itemId = null;

    public string $area_code = '';

    public string $area_name = '';

    public ?int $area_weight = 10;

    public string $group_label = '';

    public int $item_no = 1;

    public string $item_label = '';

    public int $sort_order = 0;

    public bool $is_active = true;

    public function mount(): void
    {
        abort_unless($this->canAccess(), 403);
        if (! in_array($this->activeTab, ['acsc', 'self_audit'], true)) {
            $this->activeTab = 'acsc';
        }
    }

    private function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) $user && ($user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION]) || $user->can('master.system.view'));
    }

    private function canManage(): bool
    {
        $user = auth()->user();

        return (bool) $user && ($user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY]) || $user->can('master.system.manage'));
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['acsc', 'self_audit'], true) ? $tab : 'acsc';
        $this->areaFilter = '';
        $this->search = '';
    }

    public function create(): void
    {
        abort_unless($this->canManage(), 403);
        $this->resetForm();
        $this->sort_order = (int) InspectionChecklistItem::where('checklist_type', $this->activeTab)->max('sort_order') + 1;
        $this->item_no = (int) InspectionChecklistItem::where('checklist_type', $this->activeTab)->max('item_no') + 1;
        $this->isOpen = true;
    }

    public function edit(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $row = InspectionChecklistItem::where('checklist_type', $this->activeTab)->findOrFail($id);

        $this->resetForm();
        $this->itemId = $row->id;
        $this->area_code = (string) $row->area_code;
        $this->area_name = (string) $row->area_name;
        $this->area_weight = $row->area_weight;
        $this->group_label = (string) ($row->group_label ?? '');
        $this->item_no = (int) $row->item_no;
        $this->item_label = (string) $row->item_label;
        $this->sort_order = (int) $row->sort_order;
        $this->is_active = (bool) $row->is_active;
        $this->isOpen = true;
    }

    public function save(): void
    {
        abort_unless($this->canManage(), 403);

        $rules = [
            'area_name' => ['required', 'string', 'max:120'],
            'item_label' => ['required', 'string', 'max:1000'],
            'item_no' => ['required', 'integer', 'min:1', 'max:999'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:99999'],
        ];

        if ($this->activeTab === 'acsc') {
            $rules['area_weight'] = ['required', 'integer', 'min:0', 'max:100'];
            $rules['group_label'] = ['nullable', 'string', 'max:120'];
        } else {
            $rules['area_code'] = ['required', 'string', 'max:20'];
        }

        $this->validate($rules, [], [
            'area_code' => 'kode area',
            'area_name' => 'nama area',
            'area_weight' => 'bobot area (%)',
            'item_label' => 'poin pemeriksaan',
        ]);

        $areaName = $this->activeTab === 'acsc' ? strtoupper(trim($this->area_name)) : trim($this->area_name);
        $areaCode = $this->activeTab === 'acsc' ? $areaName : strtoupper(trim($this->area_code));
        $groupLabel = $this->activeTab === 'acsc' && trim($this->group_label) !== '' ? strtoupper(trim($this->group_label)) : null;

        InspectionChecklistItem::updateOrCreate(
            ['id' => $this->itemId],
            [
                'checklist_type' => $this->activeTab,
                'area_code' => $areaCode,
                'area_name' => $areaName,
                'area_weight' => $this->activeTab === 'acsc' ? (int) $this->area_weight : null,
                'group_label' => $groupLabel,
                'item_no' => $this->item_no,
                'item_label' => trim($this->item_label),
                'sort_order' => $this->sort_order,
                'is_active' => $this->is_active,
            ]
        );

        // Keep area weight consistent across all items of the same ACSC area
        if ($this->activeTab === 'acsc') {
            InspectionChecklistItem::where('checklist_type', 'acsc')
                ->where('area_name', $areaName)
                ->update(['area_weight' => (int) $this->area_weight]);
        }

        InspectionChecklistItem::flushCache();
        $this->close();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Item checklist berhasil disimpan.']);
    }

    public function toggle(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $row = InspectionChecklistItem::where('checklist_type', $this->activeTab)->findOrFail($id);
        $row->update(['is_active' => ! $row->is_active]);
        InspectionChecklistItem::flushCache();
    }

    public function delete(int $id): void
    {
        abort_unless($this->canManage(), 403);
        InspectionChecklistItem::where('checklist_type', $this->activeTab)->findOrFail($id)->delete();
        InspectionChecklistItem::flushCache();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Item checklist berhasil dihapus.']);
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->itemId = null;
        $this->area_code = '';
        $this->area_name = '';
        $this->area_weight = $this->activeTab === 'acsc' ? 10 : null;
        $this->group_label = '';
        $this->item_no = 1;
        $this->item_label = '';
        $this->sort_order = 0;
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        $items = InspectionChecklistItem::query()
            ->where('checklist_type', $this->activeTab)
            ->when($this->areaFilter !== '', fn ($q) => $q->where('area_name', $this->areaFilter))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('area_name', 'like', "%{$this->search}%")
                ->orWhere('group_label', 'like', "%{$this->search}%")
                ->orWhere('item_label', 'like', "%{$this->search}%")))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $areas = InspectionChecklistItem::query()
            ->where('checklist_type', $this->activeTab)
            ->select('area_name')
            ->distinct()
            ->orderBy('area_name')
            ->pluck('area_name')
            ->all();

        $acscAreaWeights = [];
        $totalAcscWeight = 0;
        if ($this->activeTab === 'acsc') {
            foreach (InspectionChecklistItem::acscStructure() as $a) {
                $acscAreaWeights[$a['name']] = (int) $a['weight'];
                $totalAcscWeight += (int) $a['weight'];
            }
        }

        return view('livewire.master.checklists', [
            'items' => $items,
            'areas' => $areas,
            'acscAreaWeights' => $acscAreaWeights,
            'totalAcscWeight' => $totalAcscWeight,
            'canManage' => $this->canManage(),
            'acscCount' => InspectionChecklistItem::where('checklist_type', 'acsc')->where('is_active', true)->count(),
            'selfAuditCount' => InspectionChecklistItem::where('checklist_type', 'self_audit')->where('is_active', true)->count(),
        ])->layout('components.layouts.app', ['title' => 'Master Checklist Inspeksi']);
    }
}
