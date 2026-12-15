<?php

namespace App\Livewire\Master;

use App\Helpers\RoleHelper;
use App\Models\Airport;
use App\Models\ApprovalAssignment;
use App\Models\User;
use App\Services\ApprovalMatrixService;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Approvals extends Component
{
    /** @var 'approval'|'stock' */
    public string $mode = 'approval';

    public string $search = '';

    public string $capabilityFilter = '';

    public string $stationFilter = '';

    public bool $onlyAssigned = false;

    // Modal "Atur 1 Orang"
    public bool $showModal = false;

    #[Locked]
    public ?int $selectedUserId = null;

    /** @var array<int, string> */
    public array $selectedCapabilities = [];

    public bool $allStations = true;

    /** @var array<int, string> */
    public array $selectedStations = [];

    public string $notes = '';

    public function mount(): void
    {
        abort_unless($this->canAccess(), 403);
    }

    /**
     * @return array<string, array{label: string, short: string, group: string, desc: string, permissions: array<int, string>}>
     */
    protected function scopedCatalog(): array
    {
        $targetGroup = $this->mode === 'stock' ? 'Pengatur Stok' : 'Approval';

        return array_filter(
            ApprovalAssignment::capabilityCatalog(),
            fn (array $meta): bool => ($meta['group'] ?? '') === $targetGroup
        );
    }

    private function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA])
            || $user->canAny(['security.roles.view', 'master.system.view'])
        );
    }

    private function canManage(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY])
            || $user->canAny(['security.roles.view', 'master.system.manage'])
        );
    }

    public function toggleCell(int $userId, string $capability, ApprovalMatrixService $service): void
    {
        abort_unless($this->canManage(), 403);

        $scopedKeys = array_keys($this->scopedCatalog());
        abort_unless(in_array($capability, $scopedKeys, true), 422);

        $target = User::findOrFail($userId);
        if ($target->hasRole(RoleHelper::SUPER_ADMIN)) {
            $this->dispatch('notify', ['icon' => 'info', 'message' => 'Super Admin otomatis memiliki seluruh kewenangan.']);

            return;
        }

        $exists = ApprovalAssignment::where('user_id', $target->id)
            ->where('capability', $capability)
            ->where('is_active', true)
            ->exists();

        $service->toggleCapability($target, $capability, ! $exists, null, auth()->id());

        $label = ApprovalAssignment::capabilityCatalog()[$capability]['label'] ?? $capability;
        $status = ! $exists ? 'diaktifkan' : 'dinonaktifkan';
        $this->dispatch('notify', ['icon' => 'success', 'message' => "{$label} untuk {$target->name} berhasil {$status}."]);
    }

    public function openUserModal(?int $userId = null): void
    {
        abort_unless($this->canManage(), 403);

        $this->resetValidation();
        $this->selectedUserId = $userId;
        $this->selectedCapabilities = [];
        $this->selectedStations = [];
        $this->allStations = true;
        $this->notes = '';

        if ($userId) {
            $this->loadUserIntoModal($userId);
        }

        $this->showModal = true;
    }

    public function updatedSelectedUserId($value): void
    {
        $id = is_numeric($value) ? (int) $value : null;
        if ($id) {
            $this->loadUserIntoModal($id);
        } else {
            $this->selectedCapabilities = [];
            $this->selectedStations = [];
            $this->allStations = true;
            $this->notes = '';
        }
    }

    private function loadUserIntoModal(int $userId): void
    {
        $scopedKeys = array_keys($this->scopedCatalog());

        $rows = ApprovalAssignment::where('user_id', $userId)
            ->whereIn('capability', $scopedKeys)
            ->where('is_active', true)
            ->get();

        $this->selectedCapabilities = $rows->pluck('capability')->values()->all();

        $stations = $rows->flatMap(fn (ApprovalAssignment $r) => is_array($r->station_scopes) ? $r->station_scopes : [])
            ->map(fn ($s) => strtoupper(trim((string) $s)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $this->allStations = $stations === [];
        $this->selectedStations = $stations;
        $this->notes = (string) ($rows->first()?->notes ?? '');
    }

    public function saveUserModal(ApprovalMatrixService $service): void
    {
        abort_unless($this->canManage(), 403);

        $scopedKeys = array_keys($this->scopedCatalog());

        $this->validate([
            'selectedUserId' => ['required', 'integer', 'exists:users,id'],
            'selectedCapabilities' => ['array'],
            'selectedCapabilities.*' => ['string', 'in:'.implode(',', $scopedKeys)],
            'selectedStations' => ['array'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [], [
            'selectedUserId' => 'pengguna',
            'selectedCapabilities' => $this->mode === 'stock' ? 'tugas pengatur stok' : 'tugas approval',
        ]);

        $target = User::findOrFail((int) $this->selectedUserId);
        if ($target->hasRole(RoleHelper::SUPER_ADMIN)) {
            $this->closeModal();
            $this->dispatch('notify', ['icon' => 'info', 'message' => 'Super Admin otomatis memiliki semua kewenangan.']);

            return;
        }

        $stations = $this->allStations ? [] : $this->selectedStations;
        $service->syncUserAssignments(
            $target,
            $this->selectedCapabilities,
            $stations,
            auth()->id(),
            $this->notes,
            $scopedKeys
        );

        $count = count($this->selectedCapabilities);
        $this->closeModal();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Pengaturan {$target->name} tersimpan ({$count} tugas aktif).",
        ]);
    }

    public function importFromRoles(ApprovalMatrixService $service): void
    {
        abort_unless($this->canManage(), 403);

        $added = $service->importFromCurrentRoles(auth()->id());
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => $added > 0
                ? "Berhasil mengimpor {$added} penugasan dari role saat ini."
                : 'Semua user dari role saat ini sudah terdaftar.',
        ]);
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function render()
    {
        $catalog = $this->scopedCatalog();
        $scopedKeys = array_keys($catalog);
        $matrix = ApprovalAssignment::activeMatrix();

        $allActiveUsers = User::with('roles')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $assignmentsByUser = ApprovalAssignment::where('is_active', true)
            ->whereIn('capability', $scopedKeys)
            ->get()
            ->groupBy('user_id');

        $filteredUsers = $allActiveUsers->filter(function (User $u) use ($assignmentsByUser): bool {
            if ($this->search !== '') {
                $needle = mb_strtolower(trim($this->search));
                $hay = mb_strtolower(implode(' ', [
                    $u->name,
                    $u->nik ?? '',
                    $u->email ?? '',
                    $u->station ?? '',
                    $u->getRoleNames()->implode(' '),
                ]));
                if (! str_contains($hay, $needle)) {
                    return false;
                }
            }

            $userRows = $assignmentsByUser->get($u->id, collect());

            if ($this->onlyAssigned && $userRows->isEmpty() && ! $u->hasRole(RoleHelper::SUPER_ADMIN)) {
                return false;
            }

            if ($this->capabilityFilter !== '') {
                if (! $u->hasRole(RoleHelper::SUPER_ADMIN) && ! $userRows->contains('capability', $this->capabilityFilter)) {
                    return false;
                }
            }

            if ($this->stationFilter !== '') {
                $st = strtoupper($this->stationFilter);
                $userSta = strtoupper(trim((string) ($u->station ?? '')));
                $hasInScope = $userRows->contains(function (ApprovalAssignment $r) use ($st): bool {
                    $scopes = is_array($r->station_scopes) ? $r->station_scopes : [];

                    return $scopes === [] || in_array($st, $scopes, true);
                });
                if ($userSta !== $st && ! $hasInScope) {
                    return false;
                }
            }

            return true;
        })->values();

        $stationOptions = Airport::query()
            ->where('status', 'Aktif')
            ->orderBy('kode')
            ->pluck('nama', 'kode')
            ->all();

        $summaryCounts = [];
        foreach ($scopedKeys as $capKey) {
            $summaryCounts[$capKey] = count($matrix[$capKey] ?? []);
        }

        $pageTitle = $this->mode === 'stock' ? 'IMS Stock Controller Master' : 'Approval Master';

        return view('livewire.master.approvals', [
            'mode' => $this->mode,
            'catalog' => $catalog,
            'users' => $filteredUsers,
            'allActiveUsers' => $allActiveUsers,
            'assignmentsByUser' => $assignmentsByUser,
            'stationOptions' => $stationOptions,
            'summaryCounts' => $summaryCounts,
            'canManage' => $this->canManage(),
        ])->layout('components.layouts.app', ['title' => $pageTitle]);
    }
}
