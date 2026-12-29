<?php

namespace App\Livewire\Master;

use App\Models\Position;
use App\Models\User;
use App\Services\Auth\ModulePermissionService;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Positions extends Component
{
    use WithPagination;

    public function mount(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'master_positions');
    }

    public function hydrate(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'master_positions');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public $search = '';

    #[Locked]
    public $position_id;

    public $name;

    public $status = 'Aktif';

    public $isOpen = false;

    public $isEditMode = false;

    public function create()
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_positions');
        $this->resetInputFields();
        $this->isOpen = true;
        $this->isEditMode = false;
    }

    public function edit($id)
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_positions');
        $position = Position::findOrFail($id);
        $this->position_id = $id;
        $this->name = $position->name;
        $this->status = $position->status;

        $this->isOpen = true;
        $this->isEditMode = true;
    }

    public function store()
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_positions');
        $this->validate([
            'name' => 'required|string|max:100|unique:positions,name',
            'status' => 'required|string|in:Aktif,Nonaktif',
        ]);

        Position::create([
            'name' => $this->name,
            'status' => $this->status,
        ]);

        $this->isOpen = false;
        $this->resetInputFields();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Jabatan berhasil ditambahkan.']);
    }

    public function update()
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_positions');
        $this->validate([
            'name' => 'required|string|max:100|unique:positions,name,'.$this->position_id,
            'status' => 'required|string|in:Aktif,Nonaktif',
        ]);

        $position = Position::findOrFail($this->position_id);
        $position->update([
            'name' => $this->name,
            'status' => $this->status,
        ]);

        $this->isOpen = false;
        $this->resetInputFields();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Jabatan berhasil diperbarui.']);
    }

    public function delete($id)
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'master_positions');
        $position = Position::findOrFail($id);
        $userCount = $position->users()->count();

        if ($userCount > 0) {
            User::where('position_id', $position->id)->update(['position_id' => null]);
        }

        $position->delete();
        $msg = $userCount > 0
            ? "Jabatan {$position->name} dihapus ({$userCount} pengguna dilepas dari jabatan)."
            : "Jabatan {$position->name} berhasil dihapus.";
        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    public function close()
    {
        $this->isOpen = false;
        $this->resetInputFields();
    }

    public function resetInputFields()
    {
        $this->position_id = null;
        $this->name = '';
        $this->status = 'Aktif';
        $this->resetValidation();
    }

    public function render()
    {
        $positions = Position::where('name', 'like', '%'.$this->search.'%')
            ->withCount('users')
            ->orderBy('name', 'asc')
            ->scrollPaginate(50);

        return view('livewire.master.positions', [
            'positions' => $positions,
        ])->layout('components.layouts.app', ['title' => 'Master Jabatan']);
    }
}
