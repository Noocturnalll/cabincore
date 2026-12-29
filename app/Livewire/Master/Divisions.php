<?php

namespace App\Livewire\Master;

use App\Models\Division;
use App\Models\User;
use App\Services\Auth\ModulePermissionService;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Divisions extends Component
{
    use WithPagination;

    public function mount(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'master_divisions');
    }

    public function hydrate(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'master_divisions');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public $search = '';

    #[Locked]
    public $division_id;

    public $name;

    public $status = 'Aktif';

    public $effective_days_per_year = Division::DEFAULT_EFFECTIVE_DAYS_PER_YEAR;

    public $effective_hours_per_day = Division::DEFAULT_EFFECTIVE_HOURS_PER_DAY;

    public $isOpen = false;

    public $isEditMode = false;

    public function create()
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_divisions');
        $this->resetInputFields();
        $this->isOpen = true;
        $this->isEditMode = false;
    }

    public function edit($id)
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_divisions');
        $division = Division::findOrFail($id);
        $this->division_id = $id;
        $this->name = $division->name;
        $this->status = $division->status;
        $this->effective_days_per_year = $division->effectiveDaysPerYear();
        $this->effective_hours_per_day = $division->effectiveHoursPerDay();

        $this->isOpen = true;
        $this->isEditMode = true;
    }

    public function store()
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_divisions');
        $this->validate([
            'name' => 'required|string|max:100|unique:divisions,name',
            'status' => 'required|string|in:Aktif,Nonaktif',
            'effective_days_per_year' => 'nullable|integer|min:1|max:366',
            'effective_hours_per_day' => 'nullable|numeric|min:0.5|max:24',
        ], [], [
            'effective_days_per_year' => 'effective days / tahun',
            'effective_hours_per_day' => 'effective hours / hari',
        ]);

        $effectiveDays = $this->effective_days_per_year === '' || $this->effective_days_per_year === null
            ? Division::DEFAULT_EFFECTIVE_DAYS_PER_YEAR
            : (int) $this->effective_days_per_year;
        $effectiveHours = $this->effective_hours_per_day === '' || $this->effective_hours_per_day === null
            ? Division::DEFAULT_EFFECTIVE_HOURS_PER_DAY
            : round((float) $this->effective_hours_per_day, 2);

        Division::create([
            'name' => $this->name,
            'status' => $this->status,
            'effective_days_per_year' => $effectiveDays,
            'effective_hours_per_day' => $effectiveHours,
        ]);

        $this->isOpen = false;
        $this->resetInputFields();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Unit kerja / divisi berhasil ditambahkan.']);
    }

    public function update()
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_divisions');
        $this->validate([
            'name' => 'required|string|max:100|unique:divisions,name,'.$this->division_id,
            'status' => 'required|string|in:Aktif,Nonaktif',
            'effective_days_per_year' => 'nullable|integer|min:1|max:366',
            'effective_hours_per_day' => 'nullable|numeric|min:0.5|max:24',
        ], [], [
            'effective_days_per_year' => 'effective days / tahun',
            'effective_hours_per_day' => 'effective hours / hari',
        ]);

        $effectiveDays = $this->effective_days_per_year === '' || $this->effective_days_per_year === null
            ? Division::DEFAULT_EFFECTIVE_DAYS_PER_YEAR
            : (int) $this->effective_days_per_year;
        $effectiveHours = $this->effective_hours_per_day === '' || $this->effective_hours_per_day === null
            ? Division::DEFAULT_EFFECTIVE_HOURS_PER_DAY
            : round((float) $this->effective_hours_per_day, 2);

        $division = Division::findOrFail($this->division_id);
        $division->update([
            'name' => $this->name,
            'status' => $this->status,
            'effective_days_per_year' => $effectiveDays,
            'effective_hours_per_day' => $effectiveHours,
        ]);

        $this->isOpen = false;
        $this->resetInputFields();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Unit kerja / divisi berhasil diperbarui.']);
    }

    public function delete($id)
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_divisions');
        $division = Division::findOrFail($id);
        $userCount = $division->users()->count();

        if ($userCount > 0) {
            User::where('division_id', $division->id)->update(['division_id' => null]);
        }

        $division->delete();
        $msg = $userCount > 0
            ? "Divisi {$division->name} dihapus ({$userCount} pengguna dilepas dari divisi)."
            : "Divisi {$division->name} berhasil dihapus.";
        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    public function close()
    {
        $this->isOpen = false;
        $this->resetInputFields();
    }

    public function resetInputFields()
    {
        $this->division_id = null;
        $this->name = '';
        $this->status = 'Aktif';
        $this->effective_days_per_year = Division::DEFAULT_EFFECTIVE_DAYS_PER_YEAR;
        $this->effective_hours_per_day = Division::DEFAULT_EFFECTIVE_HOURS_PER_DAY;
        $this->resetValidation();
    }

    public function render()
    {
        $divisions = Division::where('name', 'like', '%'.$this->search.'%')
            ->withCount([
                'users',
                'employees as active_employees_count' => fn ($q) => $q->active(),
            ])
            ->orderBy('name', 'asc')
            ->scrollPaginate(50);

        return view('livewire.master.divisions', [
            'divisions' => $divisions,
        ])->layout('components.layouts.app', ['title' => 'Master Divisi']);
    }
}
