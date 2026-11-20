<?php

namespace App\Livewire\Master;

use App\Models\Airport;
use App\Models\RoleTier;
use App\Services\Auth\RbacTierService;
use Livewire\Component;

class RoleTiers extends Component
{
    public ?int $editingId = null;

    public string $roleName = '';

    public int $tierLevel = 1;

    public string $tierName = '';

    public string $description = '';

    public bool $isViewOnly = true;

    public string $staScopeMode = RoleTier::SCOPE_ASSIGNED_STA;

    /** @var array<int, string> */
    public array $selectedPermissions = ['profile.view'];

    public string $customStationsInput = '';

    public string $flashMessage = '';

    public function saveTier(RbacTierService $service): void
    {
        $this->validate([
            'roleName' => 'required|string|max:100',
            'tierLevel' => 'required|integer|min:1|max:10',
            'tierName' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
            'staScopeMode' => 'required|in:assigned_sta,custom_stas,all',
        ]);

        $customStations = array_values(array_filter(array_map(
            static fn (string $s): string => strtoupper(trim($s)),
            preg_split('/[\s,;]+/', $this->customStationsInput) ?: []
        )));

        $service->upsertTier(
            roleName: $this->roleName,
            tierLevel: $this->tierLevel,
            tierName: $this->tierName,
            isViewOnly: $this->isViewOnly,
            staScopeMode: $this->staScopeMode,
            modulePermissions: $this->selectedPermissions,
            allowedStations: $customStations,
            description: $this->description,
            roleTierId: $this->editingId,
        );

        $this->resetForm();
        $this->flashMessage = 'Konfigurasi RBAC Tier berhasil disimpan dan langsung aktif.';
        $this->dispatch('notify', ['icon' => 'success', 'message' => $this->flashMessage]);
    }

    public function editTier(int $id): void
    {
        $tier = RoleTier::with('role')->findOrFail($id);
        $this->editingId = $tier->id;
        $this->roleName = $tier->role?->name ?? '';
        $this->tierLevel = $tier->tier_level;
        $this->tierName = $tier->tier_name;
        $this->description = (string) ($tier->description ?? '');
        $this->isViewOnly = (bool) $tier->is_view_only;
        $this->staScopeMode = $tier->sta_scope_mode;
        $this->selectedPermissions = (array) ($tier->module_permissions ?? ['profile.view']);
        $this->customStationsInput = implode(', ', (array) ($tier->allowed_stations ?? []));
    }

    public function deleteTier(int $id): void
    {
        $tier = RoleTier::findOrFail($id);
        $tier->delete();
        if ($this->editingId === $id) {
            $this->resetForm();
        }
        $this->flashMessage = 'Tier RBAC berhasil dihapus.';
        $this->dispatch('notify', ['icon' => 'success', 'message' => $this->flashMessage]);
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->roleName = '';
        $this->tierLevel = 1;
        $this->tierName = '';
        $this->description = '';
        $this->isViewOnly = true;
        $this->staScopeMode = RoleTier::SCOPE_ASSIGNED_STA;
        $this->selectedPermissions = ['profile.view'];
        $this->customStationsInput = '';
    }

    public function render()
    {
        return view('livewire.master.role-tiers', [
            'tiers' => RoleTier::with('role')->orderBy('tier_level')->orderBy('tier_name')->get(),
            'permissionCatalog' => RbacTierService::availableModulePermissions(),
            'stations' => Airport::orderBy('kode')->pluck('kode'),
        ])->layout('components.layouts.app', ['title' => 'Master Data RBAC & View-Only Tiers']);
    }
}
