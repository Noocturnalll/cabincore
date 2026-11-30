<?php

namespace App\Livewire\Master;

use App\Helpers\RoleHelper;
use App\Models\ShiftCode;
use App\Models\StandardDefectCode;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class Codes extends Component
{
    #[Url(as: 'tab')]
    public string $activeTab = 'defect';

    public string $search = '';

    // Standard Defect Code Modal
    public bool $isDefectOpen = false;

    #[Locked]
    public ?int $defectId = null;

    public string $d_code = '';

    public string $d_ata_chapter = '25-20';

    public string $d_item_group = '';

    public string $d_defect_title = '';

    public string $d_severity = StandardDefectCode::SEVERITY_NORMAL;

    public string $d_suggested_action = '';

    // Shift Code Modal
    public bool $isShiftOpen = false;

    #[Locked]
    public ?int $shiftId = null;

    public string $s_code = '';

    public string $s_shift = 'Pagi';

    public string $s_time_range = '';

    public string $s_label = '';

    public function mount(): void
    {
        abort_unless($this->canAccess(), 403);
        if (! in_array($this->activeTab, ['defect', 'shift'], true)) {
            $this->activeTab = 'defect';
        }
    }

    private function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) $user && ($user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA]) || $user->can('master.system.view'));
    }

    private function canManage(): bool
    {
        $user = auth()->user();

        return (bool) $user && ($user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY]) || $user->can('master.system.manage'));
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['defect', 'shift'], true) ? $tab : 'defect';
        $this->search = '';
    }

    public function create(): void
    {
        if ($this->activeTab === 'defect') {
            $this->createDefect();
        } else {
            $this->createShift();
        }
    }

    public function createDefect(): void
    {
        abort_unless($this->canManage(), 403);
        $this->defectId = null;
        $this->d_code = '';
        $this->d_ata_chapter = '25-20';
        $this->d_item_group = '';
        $this->d_defect_title = '';
        $this->d_severity = StandardDefectCode::SEVERITY_NORMAL;
        $this->d_suggested_action = '';
        $this->resetValidation();
        $this->isDefectOpen = true;
    }

    public function editDefect(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $row = StandardDefectCode::findOrFail($id);
        $this->defectId = $row->id;
        $this->d_code = (string) $row->code;
        $this->d_ata_chapter = (string) $row->ata_chapter;
        $this->d_item_group = (string) $row->item_group;
        $this->d_defect_title = (string) $row->defect_title;
        $this->d_severity = (string) $row->severity;
        $this->d_suggested_action = (string) ($row->suggested_action ?? '');
        $this->resetValidation();
        $this->isDefectOpen = true;
    }

    public function saveDefect(): void
    {
        abort_unless($this->canManage(), 403);
        $this->d_code = strtoupper(trim($this->d_code));

        $this->validate([
            'd_code' => ['required', 'string', 'max:40', Rule::unique('standard_defect_codes', 'code')->ignore($this->defectId)],
            'd_ata_chapter' => ['required', 'string', 'max:30'],
            'd_item_group' => ['required', 'string', 'max:100'],
            'd_defect_title' => ['required', 'string', 'max:255'],
            'd_severity' => ['required', Rule::in([StandardDefectCode::SEVERITY_NORMAL, StandardDefectCode::SEVERITY_URGENT, StandardDefectCode::SEVERITY_NO_GO])],
            'd_suggested_action' => ['nullable', 'string', 'max:500'],
        ], [], [
            'd_code' => 'kode defect',
            'd_ata_chapter' => 'ATA chapter',
            'd_item_group' => 'kelompok item',
            'd_defect_title' => 'judul defect',
        ]);

        StandardDefectCode::updateOrCreate(
            ['id' => $this->defectId],
            [
                'code' => $this->d_code,
                'ata_chapter' => trim($this->d_ata_chapter),
                'item_group' => trim($this->d_item_group),
                'defect_title' => trim($this->d_defect_title),
                'severity' => $this->d_severity,
                'suggested_action' => trim($this->d_suggested_action) ?: null,
            ]
        );

        $this->isDefectOpen = false;
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Kode defect {$this->d_code} berhasil disimpan."]);
    }

    public function deleteDefect(int $id): void
    {
        abort_unless($this->canManage(), 403);
        StandardDefectCode::findOrFail($id)->delete();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Kode defect berhasil dihapus.']);
    }

    public function createShift(): void
    {
        abort_unless($this->canManage(), 403);
        $this->shiftId = null;
        $this->s_code = '';
        $this->s_shift = 'Pagi';
        $this->s_time_range = '';
        $this->s_label = '';
        $this->resetValidation();
        $this->isShiftOpen = true;
    }

    public function editShift(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $row = ShiftCode::findOrFail($id);
        $this->shiftId = $row->id;
        $this->s_code = (string) $row->code;
        $this->s_shift = (string) ($row->shift ?? '');
        $this->s_time_range = (string) ($row->time_range ?? '');
        $this->s_label = (string) ($row->label ?? '');
        $this->resetValidation();
        $this->isShiftOpen = true;
    }

    public function saveShift(): void
    {
        abort_unless($this->canManage(), 403);
        $this->s_code = strtoupper(trim($this->s_code));

        $this->validate([
            's_code' => ['required', 'string', 'max:20', Rule::unique('shift_codes', 'code')->ignore($this->shiftId)],
            's_shift' => ['nullable', 'string', 'max:40'],
            's_time_range' => ['nullable', 'string', 'max:40'],
            's_label' => ['nullable', 'string', 'max:120'],
        ], [], [
            's_code' => 'kode shift',
        ]);

        ShiftCode::updateOrCreate(
            ['id' => $this->shiftId],
            [
                'code' => $this->s_code,
                'shift' => trim($this->s_shift) ?: null,
                'time_range' => trim($this->s_time_range) ?: null,
                'label' => trim($this->s_label) ?: null,
            ]
        );

        $this->isShiftOpen = false;
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Kode shift {$this->s_code} berhasil disimpan."]);
    }

    public function deleteShift(int $id): void
    {
        abort_unless($this->canManage(), 403);
        ShiftCode::findOrFail($id)->delete();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Kode shift berhasil dihapus.']);
    }

    public function close(): void
    {
        $this->isDefectOpen = false;
        $this->isShiftOpen = false;
    }

    public function render()
    {
        $defects = StandardDefectCode::query()
            ->when($this->activeTab === 'defect' && $this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$this->search}%")
                ->orWhere('item_group', 'like', "%{$this->search}%")
                ->orWhere('defect_title', 'like', "%{$this->search}%")
                ->orWhere('ata_chapter', 'like', "%{$this->search}%")))
            ->orderBy('item_group')
            ->orderBy('code')
            ->get();

        $shifts = ShiftCode::query()
            ->when($this->activeTab === 'shift' && $this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$this->search}%")
                ->orWhere('shift', 'like', "%{$this->search}%")
                ->orWhere('label', 'like', "%{$this->search}%")))
            ->orderBy('code')
            ->get();

        return view('livewire.master.codes', [
            'defects' => $defects,
            'shifts' => $shifts,
            'canManage' => $this->canManage(),
        ])->layout('components.layouts.app', ['title' => 'Kode Defect & Shift Roster']);
    }
}
