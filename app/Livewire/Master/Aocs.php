<?php

namespace App\Livewire\Master;

use App\Helpers\RoleHelper;
use App\Models\Aircraft;
use App\Models\Aoc;
use App\Models\MasterEntry;
use App\Services\Master\MasterSettings;
use Database\Seeders\AircraftMasterSeeder;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Aocs extends Component
{
    public string $search = '';

    public bool $isOpen = false;

    #[Locked]
    public ?int $aocId = null;

    public string $code = '';

    public string $name = '';

    public string $aliasesText = '';

    public bool $include_in_report = true;

    public int $sort_order = 0;

    public bool $is_active = true;

    public function mount(): void
    {
        abort_unless($this->canAccess(), 403);
    }

    private function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) $user && ($user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY]) || $user->can('master.aircraft.view') || $user->can('master.system.view'));
    }

    private function canManage(): bool
    {
        $user = auth()->user();

        return (bool) $user && ($user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY]) || $user->can('master.aircraft.manage') || $user->can('master.system.manage'));
    }

    public function create(): void
    {
        abort_unless($this->canManage(), 403);
        $this->resetForm();
        $this->sort_order = (int) Aoc::max('sort_order') + 1;
        $this->isOpen = true;
    }

    public function edit(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $aoc = Aoc::findOrFail($id);

        $this->resetForm();
        $this->aocId = $aoc->id;
        $this->code = (string) $aoc->code;
        $this->name = (string) $aoc->name;
        $this->aliasesText = implode(', ', (array) ($aoc->aliases ?? []));
        $this->include_in_report = (bool) $aoc->include_in_report;
        $this->sort_order = (int) $aoc->sort_order;
        $this->is_active = (bool) $aoc->is_active;
        $this->isOpen = true;
    }

    public function save(): void
    {
        abort_unless($this->canManage(), 403);
        $this->code = strtoupper(trim($this->code));

        $this->validate([
            'code' => ['required', 'string', 'max:12', Rule::unique('aocs', 'code')->ignore($this->aocId)],
            'name' => ['required', 'string', 'max:120'],
            'aliasesText' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['integer', 'min:0', 'max:9999'],
        ], [], [
            'code' => 'kode AOC',
            'name' => 'nama maskapai',
        ]);

        $aliases = array_values(array_filter(array_map('trim', explode(',', $this->aliasesText))));

        Aoc::updateOrCreate(
            ['id' => $this->aocId],
            [
                'code' => $this->code,
                'name' => trim($this->name),
                'aliases' => $aliases,
                'include_in_report' => $this->include_in_report,
                'sort_order' => $this->sort_order,
                'is_active' => $this->is_active,
            ]
        );
        Aoc::flushCache();

        $this->close();
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Maskapai {$this->code} berhasil disimpan."]);
    }

    public function toggle(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $aoc = Aoc::findOrFail($id);
        $aoc->update(['is_active' => ! $aoc->is_active]);
        Aoc::flushCache();
    }

    public function delete(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $aoc = Aoc::findOrFail($id);
        $usedCount = Aircraft::where('aoc_id', $aoc->id)->count();
        if ($usedCount > 0) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => "Maskapai {$aoc->code} masih terhubung dengan {$usedCount} pesawat. Nonaktifkan saja.", 'timer' => 6000]);

            return;
        }

        $aoc->delete();
        Aoc::flushCache();
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Maskapai {$aoc->code} berhasil dihapus."]);
    }

    public function syncMasterFleet(): void
    {
        abort_unless($this->canManage(), 403);

        (new AircraftMasterSeeder)->run();
        (new MasterDataSeeder)->run();

        Aoc::flushCache();
        MasterSettings::flush();

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => 'Data Master Maskapai, Tipe Pesawat, dan Armada berhasil disinkronkan.',
        ]);
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->aocId = null;
        $this->code = '';
        $this->name = '';
        $this->aliasesText = '';
        $this->include_in_report = true;
        $this->sort_order = 0;
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        $aocs = Aoc::query()
            ->withCount('aircraft')
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$this->search}%")
                ->orWhere('name', 'like', "%{$this->search}%")))
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();

        $typesByAoc = [];
        $typeRows = Aircraft::query()
            ->whereNotNull('aoc_id')
            ->whereNotNull('tipe')
            ->where('tipe', '!=', '')
            ->select('aoc_id', 'tipe', DB::raw('COUNT(*) as total'))
            ->groupBy('aoc_id', 'tipe')
            ->orderByDesc('total')
            ->get();

        foreach ($typeRows as $row) {
            $typesByAoc[(int) $row->aoc_id][$row->tipe] = (int) $row->total;
        }

        $aircraftTypesCount = MasterEntry::where('type', 'aircraft_type')
            ->where('is_active', true)
            ->count();

        return view('livewire.master.aocs', [
            'aocs' => $aocs,
            'typesByAoc' => $typesByAoc,
            'aircraftTypesCount' => $aircraftTypesCount,
            'canManage' => $this->canManage(),
        ])->layout('components.layouts.app', ['title' => 'Master Maskapai (AOC)']);
    }
}
