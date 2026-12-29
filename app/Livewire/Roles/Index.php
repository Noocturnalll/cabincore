<?php

namespace App\Livewire\Roles;

use App\Helpers\RoleHelper;
use App\Models\AuditLog;
use App\Models\CbmStation;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\StationScopeService;
use App\Support\DashboardScope;
use App\Support\Security\ModuleAccessRegistry;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    // Modal Create / Edit Role
    public bool $isRoleModalOpen = false;

    public bool $isEditRoleMode = false;

    #[Locked]
    public ?int $editingRoleId = null;

    public string $roleName = '';

    public string $roleStaScopeMode = '';

    /** @var array<int, string> */
    public array $roleAllowedStations = [];

    public string $roleWorkStaScopeMode = '';

    /** @var array<int, string> */
    public array $roleWorkAllowedStations = [];

    // Modal Permission Matrix
    public bool $isMatrixModalOpen = false;

    #[Locked]
    public ?int $matrixRoleId = null;

    public string $matrixRoleName = '';

    public string $matrixStaScopeMode = '';

    /** @var array<int, string> */
    public array $matrixAllowedStations = [];

    public string $matrixWorkStaScopeMode = '';

    /** @var array<int, string> */
    public array $matrixWorkAllowedStations = [];

    public string $permissionSearch = '';

    /** @var array<string, bool> */
    public array $selectedPermissions = [];

    /** @var array<string, 'none'|'read'|'crud'> */
    public array $moduleAccess = [];

    /** @var array<string, 'none'|'read'|'crud'> */
    public array $initialModuleAccess = [];

    /** @var array<string, bool> */
    public array $selectedSpecialPermissions = [];

    /** @var array<string, bool> */
    public array $initialSpecialPermissions = [];

    public bool $granularMatrixTouched = false;

    protected function rules(): array
    {
        return [
            'roleName' => ['required', 'string', 'min:2', 'max:50', 'unique:roles,name,'.($this->editingRoleId ?? 'NULL').',id'],
            'roleStaScopeMode' => ['nullable', 'string', Rule::in(StationScopeService::MODES)],
            'roleAllowedStations' => ['array', Rule::requiredIf(fn (): bool => $this->roleStaScopeMode === StationScopeService::MODE_CUSTOM_STAS)],
            'roleAllowedStations.*' => ['string', Rule::in(CbmStation::masterStationCodes())],
            'roleWorkStaScopeMode' => ['nullable', 'string', Rule::in(StationScopeService::WORK_MODES)],
            'roleWorkAllowedStations' => ['array', Rule::requiredIf(fn (): bool => $this->roleWorkStaScopeMode === StationScopeService::MODE_CUSTOM_STAS)],
            'roleWorkAllowedStations.*' => ['string', Rule::in(CbmStation::masterStationCodes())],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'roleName' => 'nama role',
            'roleStaScopeMode' => 'scope lihat station',
            'roleAllowedStations' => 'daftar station lihat',
            'roleWorkStaScopeMode' => 'scope pengerjaan station',
            'roleWorkAllowedStations' => 'daftar station pengerjaan',
            'matrixStaScopeMode' => 'scope lihat station',
            'matrixAllowedStations' => 'daftar station lihat',
            'matrixWorkStaScopeMode' => 'scope pengerjaan station',
            'matrixWorkAllowedStations' => 'daftar station pengerjaan',
        ];
    }

    private function authorizeView(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'roles');
    }

    private function authorizeManage(): void
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'roles');
    }

    public function mount(): void
    {
        $this->authorizeView();
    }

    public function hydrate(): void
    {
        $this->authorizeView();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->createRole();
    }

    public function createRole(): void
    {
        $this->authorizeManage();
        $this->resetValidation();
        $this->editingRoleId = null;
        $this->roleName = '';
        $this->roleStaScopeMode = '';
        $this->roleAllowedStations = [];
        $this->roleWorkStaScopeMode = '';
        $this->roleWorkAllowedStations = [];
        $this->isEditRoleMode = false;
        $this->isRoleModalOpen = true;
    }

    public function editRole(int $id): void
    {
        $this->authorizeManage();
        $this->resetValidation();
        $role = Role::findOrFail($id);

        if ($role->name === RoleHelper::SUPER_ADMIN) {
            session()->flash('error', 'Nama role Super Admin tidak dapat diubah.');

            return;
        }

        $this->editingRoleId = $role->id;
        $this->roleName = $role->name;
        $this->roleStaScopeMode = (string) ($role->sta_scope_mode ?? '');
        $this->roleAllowedStations = StationScopeService::normalizeStations($role->allowed_stations ?? null);
        $this->roleWorkStaScopeMode = (string) ($role->work_sta_scope_mode ?? '');
        $this->roleWorkAllowedStations = StationScopeService::normalizeStations($role->work_allowed_stations ?? null);
        $this->isEditRoleMode = true;
        $this->isRoleModalOpen = true;
    }

    public function saveRole(): void
    {
        $this->authorizeManage();
        $this->roleStaScopeMode = trim($this->roleStaScopeMode);
        $this->roleAllowedStations = StationScopeService::normalizeStations($this->roleAllowedStations);
        $this->roleWorkStaScopeMode = trim($this->roleWorkStaScopeMode);
        $this->roleWorkAllowedStations = StationScopeService::normalizeStations($this->roleWorkAllowedStations);
        $this->validate();

        $trimmedName = trim($this->roleName);
        if (strcasecmp($trimmedName, RoleHelper::SUPER_ADMIN) === 0) {
            $this->addError('roleName', 'Nama role Super Admin dilindungi.');

            return;
        }

        if ($this->isEditRoleMode && $this->editingRoleId) {
            $role = Role::findOrFail($this->editingRoleId);
            if ($role->name === RoleHelper::SUPER_ADMIN) {
                session()->flash('error', 'Nama role Super Admin tidak dapat diubah.');

                return;
            }
            $oldName = $role->name;
            $role->update(['name' => $trimmedName]);
            StationScopeService::saveRoleScope(
                $role,
                $this->roleStaScopeMode ?: null,
                $this->roleAllowedStations,
                $this->roleWorkStaScopeMode ?: null,
                $this->roleWorkAllowedStations,
            );
            $scopeInfo = StationScopeService::describeRoleScope($role->fresh());
            $scopeLabel = $scopeInfo['label'].($scopeInfo['work_label'] ? ' | '.$scopeInfo['work_label'] : '');
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'Ubah Role',
                'description' => "Role '{$oldName}' -> '{$role->name}' (Scope: {$scopeLabel})",
                'ip_address' => request()->ip(),
            ]);
            session()->flash('message', "Role '{$role->name}' berhasil diperbarui (Scope: {$scopeLabel}).");
        } else {
            $role = Role::create([
                'name' => $trimmedName,
                'guard_name' => 'web',
            ]);
            StationScopeService::saveRoleScope(
                $role,
                $this->roleStaScopeMode ?: null,
                $this->roleAllowedStations,
                $this->roleWorkStaScopeMode ?: null,
                $this->roleWorkAllowedStations,
            );
            $scopeInfo = StationScopeService::describeRoleScope($role->fresh());
            $scopeLabel = $scopeInfo['label'].($scopeInfo['work_label'] ? ' | '.$scopeInfo['work_label'] : '');
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'Tambah Role',
                'description' => "Role '{$role->name}' dibuat (Scope: {$scopeLabel})",
                'ip_address' => request()->ip(),
            ]);
            session()->flash('message', "Role '{$role->name}' berhasil dibuat. Silakan atur hak aksesnya.");
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $this->closeRoleModal();
    }

    public function closeRoleModal(): void
    {
        $this->isRoleModalOpen = false;
        $this->resetValidation();
        $this->reset(['roleName', 'roleStaScopeMode', 'roleAllowedStations', 'roleWorkStaScopeMode', 'roleWorkAllowedStations', 'editingRoleId', 'isEditRoleMode']);
    }

    public function closeMatrixModal(): void
    {
        $this->isMatrixModalOpen = false;
        $this->reset([
            'matrixRoleId',
            'matrixRoleName',
            'matrixStaScopeMode',
            'matrixAllowedStations',
            'matrixWorkStaScopeMode',
            'matrixWorkAllowedStations',
            'permissionSearch',
            'selectedPermissions',
            'moduleAccess',
            'initialModuleAccess',
            'selectedSpecialPermissions',
            'initialSpecialPermissions',
            'granularMatrixTouched',
        ]);
    }

    public function deleteRole(int $id): void
    {
        $this->authorizeManage();
        $role = Role::withCount('users')->findOrFail($id);

        if ($role->name === RoleHelper::SUPER_ADMIN) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'Role Super Admin dilindungi dan tidak dapat dihapus.']);
            session()->flash('error', 'Role Super Admin dilindungi dan tidak dapat dihapus.');

            return;
        }

        if ($role->users_count > 0) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => "Role '{$role->name}' masih digunakan oleh {$role->users_count} pengguna. Pindahkan pengguna terlebih dahulu."]);
            session()->flash('error', "Role '{$role->name}' masih digunakan oleh {$role->users_count} pengguna. Pindahkan pengguna terlebih dahulu.");

            return;
        }

        $name = $role->name;
        $role->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Hapus Role',
            'description' => "Role '{$name}' dihapus",
            'ip_address' => request()->ip(),
        ]);

        $this->dispatch('notify', ['icon' => 'success', 'message' => "Role '{$name}' berhasil dihapus."]);
        session()->flash('success', "Role '{$name}' berhasil dihapus.");
    }

    public function openPermissionsMatrix(int $roleId): void
    {
        $this->authorizeManage();
        ModulePermissionService::ensurePermissionsRegistered();

        $role = Role::with('permissions')->findOrFail($roleId);
        $this->matrixRoleId = $role->id;
        $this->matrixRoleName = $role->name;
        $this->matrixStaScopeMode = (string) ($role->sta_scope_mode ?? '');
        $this->matrixAllowedStations = StationScopeService::normalizeStations($role->allowed_stations ?? null);
        $this->matrixWorkStaScopeMode = (string) ($role->work_sta_scope_mode ?? '');
        $this->matrixWorkAllowedStations = StationScopeService::normalizeStations($role->work_allowed_stations ?? null);
        $this->permissionSearch = '';

        $access = [];
        foreach (ModuleAccessRegistry::all() as $modKey => $meta) {
            $access[$modKey] = ModulePermissionService::roleAccessLevel($role, $modKey);
        }
        $this->moduleAccess = $access;
        $this->initialModuleAccess = $access;

        $rolePermNames = $role->permissions->pluck('name')->flip();
        $special = [];
        foreach (array_keys(ModuleAccessRegistry::extraSpecialPermissions()) as $permName) {
            $special[$permName] = $rolePermNames->has($permName);
        }
        $this->selectedSpecialPermissions = $special;
        $this->initialSpecialPermissions = $special;
        $this->granularMatrixTouched = ModulePermissionService::roleHasGranularMatrix($role);

        // Populate legacy selectedPermissions structure for backward-compatible bindings/tests
        $selected = [];
        foreach ($role->permissions as $perm) {
            data_set($selected, $perm->name, true);
        }
        $this->selectedPermissions = $selected;

        $this->isMatrixModalOpen = true;
    }

    public function setModuleAccess(string $moduleKey, string $level): void
    {
        $this->authorizeManage();
        $meta = ModuleAccessRegistry::get($moduleKey);
        if ($meta === null) {
            return;
        }

        $normalized = in_array($level, ['none', 'read', 'crud'], true) ? $level : 'none';
        if (! $meta['supports_crud'] && $normalized === 'crud') {
            $normalized = 'read';
        }

        $this->moduleAccess[$moduleKey] = $normalized;
        $this->granularMatrixTouched = true;
    }

    public function setCategoryAccess(string $categoryKey, string $level): void
    {
        $this->authorizeManage();
        $groups = ModuleAccessRegistry::groups();
        if (! isset($groups[$categoryKey])) {
            return;
        }

        $normalized = in_array($level, ['none', 'read', 'crud'], true) ? $level : 'none';
        foreach ($groups[$categoryKey]['modules'] as $mod) {
            $applied = (! $mod['supports_crud'] && $normalized === 'crud') ? 'read' : $normalized;
            $this->moduleAccess[$mod['key']] = $applied;
        }

        $this->granularMatrixTouched = true;
    }

    public function setAllModulesAccess(string $level): void
    {
        $this->authorizeManage();
        $normalized = in_array($level, ['none', 'read', 'crud'], true) ? $level : 'none';
        foreach (ModuleAccessRegistry::all() as $modKey => $meta) {
            $this->moduleAccess[$modKey] = (! $meta['supports_crud'] && $normalized === 'crud') ? 'read' : $normalized;
        }

        $this->granularMatrixTouched = true;
    }

    public function toggleAll(bool $enable): void
    {
        $this->authorizeManage();
        foreach ($this->allPermissionGroups() as $group) {
            foreach (array_keys($group['items']) as $permName) {
                data_set($this->selectedPermissions, $permName, $enable);
            }
        }
    }

    public function toggleCategory(string $categoryKey, bool $enable): void
    {
        $this->authorizeManage();
        $groups = $this->allPermissionGroups();
        if (! isset($groups[$categoryKey])) {
            return;
        }

        foreach (array_keys($groups[$categoryKey]['items']) as $permName) {
            data_set($this->selectedPermissions, $permName, $enable);
        }
    }

    public function savePermissions(): void
    {
        $this->authorizeManage();
        ModulePermissionService::ensurePermissionsRegistered();

        if (! $this->matrixRoleId) {
            return;
        }

        $this->matrixStaScopeMode = trim($this->matrixStaScopeMode);
        $this->matrixAllowedStations = StationScopeService::normalizeStations($this->matrixAllowedStations);
        $this->matrixWorkStaScopeMode = trim($this->matrixWorkStaScopeMode);
        $this->matrixWorkAllowedStations = StationScopeService::normalizeStations($this->matrixWorkAllowedStations);
        $this->validate([
            'matrixStaScopeMode' => ['nullable', 'string', Rule::in(StationScopeService::MODES)],
            'matrixAllowedStations' => ['array', Rule::requiredIf(fn (): bool => $this->matrixStaScopeMode === StationScopeService::MODE_CUSTOM_STAS)],
            'matrixAllowedStations.*' => ['string', Rule::in(CbmStation::masterStationCodes())],
            'matrixWorkStaScopeMode' => ['nullable', 'string', Rule::in(StationScopeService::WORK_MODES)],
            'matrixWorkAllowedStations' => ['array', Rule::requiredIf(fn (): bool => $this->matrixWorkStaScopeMode === StationScopeService::MODE_CUSTOM_STAS)],
            'matrixWorkAllowedStations.*' => ['string', Rule::in(CbmStation::masterStationCodes())],
        ]);

        $role = Role::findOrFail($this->matrixRoleId);
        if ($role->name === RoleHelper::SUPER_ADMIN) {
            session()->flash('error', 'Hak akses role Super Admin dilindungi.');

            return;
        }

        $oldMode = (string) ($role->sta_scope_mode ?? '');
        $oldStations = StationScopeService::normalizeStations($role->allowed_stations ?? null);
        $oldWorkMode = (string) ($role->work_sta_scope_mode ?? '');
        $oldWorkStations = StationScopeService::normalizeStations($role->work_allowed_stations ?? null);
        $scopeChanged = $oldMode !== $this->matrixStaScopeMode
            || ($this->matrixStaScopeMode === StationScopeService::MODE_CUSTOM_STAS && $oldStations !== $this->matrixAllowedStations)
            || $oldWorkMode !== $this->matrixWorkStaScopeMode
            || ($this->matrixWorkStaScopeMode === StationScopeService::MODE_CUSTOM_STAS && $oldWorkStations !== $this->matrixWorkAllowedStations);

        StationScopeService::saveRoleScope(
            $role,
            $this->matrixStaScopeMode ?: null,
            $this->matrixAllowedStations,
            $this->matrixWorkStaScopeMode ?: null,
            $this->matrixWorkAllowedStations,
        );

        $useGranular = $this->granularMatrixTouched
            || $this->moduleAccess !== $this->initialModuleAccess
            || $this->selectedSpecialPermissions !== $this->initialSpecialPermissions;

        $initialLegacyFlat = [];
        foreach ($role->permissions as $existingPerm) {
            $initialLegacyFlat[] = $existingPerm->name;
        }
        sort($initialLegacyFlat);
        $submittedLegacyFlat = $this->flattenPermissions($this->selectedPermissions);
        sort($submittedLegacyFlat);
        $legacyChanged = $initialLegacyFlat !== $submittedLegacyFlat;

        if (! $useGranular && ! $legacyChanged && $scopeChanged) {
            DashboardScope::flushCache();
            StationScopeService::flushCache();
            $scopeLabel = StationScopeService::describeRoleScope($role->fresh())['label'];
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'Ubah Scope Station Role',
                'description' => "Role '{$role->name}': scope station diperbarui menjadi {$scopeLabel}",
                'ip_address' => request()->ip(),
            ]);

            session()->flash('message', "Scope station untuk role '{$role->name}' berhasil diperbarui menjadi {$scopeLabel}.");
            $this->closeMatrixModal();

            return;
        }

        if ($useGranular) {
            $requestedPerms = [ModuleAccessRegistry::GRANULAR_MARKER];

            foreach (ModuleAccessRegistry::all() as $modKey => $meta) {
                $level = $this->moduleAccess[$modKey] ?? 'none';
                if (! $meta['supports_crud'] && $level === 'crud') {
                    $level = 'read';
                }

                if ($level === 'read' || $level === 'crud') {
                    $requestedPerms[] = $meta['view_permission'];
                }
                if ($level === 'crud' && ! empty($meta['manage_permission'])) {
                    $requestedPerms[] = $meta['manage_permission'];
                }
            }

            $validSpecial = ModuleAccessRegistry::extraSpecialPermissions();
            foreach ($this->selectedSpecialPermissions as $permName => $enabled) {
                if ($enabled && array_key_exists($permName, $validSpecial)) {
                    $requestedPerms[] = $permName;
                }
            }

            $requestedPerms = array_values(array_unique(array_filter($requestedPerms)));
        } else {
            $requestedPerms = $this->flattenPermissions($this->selectedPermissions);
            if (in_array('menu.aircraft_history', $requestedPerms, true)) {
                Permission::firstOrCreate(['name' => 'menu.aircraft_history', 'guard_name' => 'web']);
            }
        }

        $validPerms = Permission::where('guard_name', 'web')->whereIn('name', $requestedPerms)->pluck('name')->all();

        // Sync only registered permissions
        $role->syncPermissions($validPerms);
        DashboardScope::flushCache();
        StationScopeService::flushCache();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $scopeLabel = StationScopeService::describeRoleScope($role->fresh())['label'];
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Ubah Hak Akses Role',
            'description' => "Role '{$role->name}': ".count($validPerms)." hak akses disimpan (Scope: {$scopeLabel})",
            'ip_address' => request()->ip(),
        ]);

        session()->flash('message', "Hak akses untuk role '{$role->name}' (".count($validPerms)." hak akses, Scope: {$scopeLabel}) berhasil diperbarui.");
        $this->closeMatrixModal();
    }

    private function flattenPermissions(array $array, string $prefix = ''): array
    {
        $result = [];
        foreach ($array as $key => $value) {
            $fullKey = $prefix === '' ? (string) $key : "{$prefix}.{$key}";
            if (is_array($value)) {
                $result = array_merge($result, $this->flattenPermissions($value, $fullKey));
            } elseif (! empty($value)) {
                $result[] = $fullKey;
            }
        }

        return $result;
    }

    public function closeModals(): void
    {
        $this->isRoleModalOpen = false;
        $this->isMatrixModalOpen = false;
        $this->reset([
            'roleName',
            'roleStaScopeMode',
            'roleAllowedStations',
            'roleWorkStaScopeMode',
            'roleWorkAllowedStations',
            'editingRoleId',
            'isEditRoleMode',
            'matrixRoleId',
            'matrixRoleName',
            'matrixStaScopeMode',
            'matrixAllowedStations',
            'matrixWorkStaScopeMode',
            'matrixWorkAllowedStations',
            'selectedPermissions',
            'moduleAccess',
            'initialModuleAccess',
            'selectedSpecialPermissions',
            'initialSpecialPermissions',
            'granularMatrixTouched',
            'permissionSearch',
        ]);
        $this->resetValidation();
    }

    /**
     * Module groups for the 3-state (No Access / Read-Only / CRUD) matrix modal, filtered by search.
     *
     * @return array<string, array{title: string, desc: string, modules: array<int, array<string, mixed>>}>
     */
    public function moduleGroups(): array
    {
        $all = ModuleAccessRegistry::groups();
        $query = trim(strtolower($this->permissionSearch));

        if ($query === '') {
            return $all;
        }

        $filtered = [];
        foreach ($all as $key => $group) {
            $groupMatches = str_contains(strtolower($group['title']), $query);
            $matchingModules = $groupMatches
                ? $group['modules']
                : array_values(array_filter(
                    $group['modules'],
                    static fn (array $mod): bool => str_contains(strtolower($mod['label']), $query)
                        || str_contains(strtolower($mod['description']), $query)
                        || str_contains(strtolower($mod['key']), $query)
                        || str_contains(strtolower($mod['view_permission']), $query)
                        || str_contains(strtolower((string) ($mod['manage_permission'] ?? '')), $query)
                ));

            if ($matchingModules !== []) {
                $group['modules'] = $matchingModules;
                $filtered[$key] = $group;
            }
        }

        return $filtered;
    }

    public function permissionGroups(): array
    {
        $all = $this->allPermissionGroups();
        $query = trim(strtolower($this->permissionSearch));

        if ($query === '') {
            return $all;
        }

        $filtered = [];
        foreach ($all as $key => $group) {
            $matchingItems = array_filter(
                $group['items'],
                fn ($label, $permKey) => str_contains(strtolower($label), $query) || str_contains(strtolower($permKey), $query),
                ARRAY_FILTER_USE_BOTH
            );

            if (! empty($matchingItems)) {
                $group['items'] = $matchingItems;
                $filtered[$key] = $group;
            }
        }

        return $filtered;
    }

    /**
     * Complete permission groups organized by Department / Division.
     *
     * @return array<string, array{title: string, desc: string, items: array<string, string>}>
     */
    public function allPermissionGroups(): array
    {
        return [
            'cabin' => [
                'title' => 'Cabin Maintenance',
                'desc' => 'DJA, log teknis kabin, tracking stretcher, daily report, dan pengawasan NSRDI.',
                'items' => [
                    'menu.production' => 'Akses Menu Cabin Maintenance',
                    'menu.cabin.dja' => 'DJA',
                    'menu.cabin.cml' => 'CML',
                    'menu.cabin.nsrdi' => 'NSRDI',
                    'menu.cabin.dmi' => 'DMI',
                    'menu.cabin.wo' => 'WO',
                    'menu.cabin.stretcher' => 'Stretcher Records',
                    'menu.cabin.dbi' => 'DBI',
                    'menu.cabin.daily_report' => 'Daily Report Cabin Maintenance',
                    'lgt.view' => 'LGT Monitoring',
                    'lgt.plan' => 'Buat & Edit Draft Rencana LGT',
                    'lgt.manage' => 'Update Penutupan Task LGT',
                    'menu.nsrdi.overdue' => 'NSRDI Overdue Monitoring',
                    'menu.nsrdi.no_spare' => 'NSRDI No Spare',
                    'menu.nsrdi.pivot' => 'NSRDI Pivot per AOC',
                ],
            ],
            'painting' => [
                'title' => 'Aircraft Painting',
                'desc' => 'Task pengecatan eksterior dan interior pesawat, NSRDI painting, serta daily report.',
                'items' => [
                    'menu.painting' => 'Akses Menu Aircraft Painting',
                    'menu.painting.nsrdi' => 'NSRDI Painting',
                    'menu.painting.daily_report' => 'Daily Report Painting',
                ],
            ],
            'cleaning' => [
                'title' => 'Aircraft Cleaning',
                'desc' => 'Pembersihan interior, eksterior, 7 tipe cleaning log, sinkronisasi, dan laporan.',
                'items' => [
                    'menu.cleaning' => 'Akses Menu Aircraft Cleaning',
                    'menu.cleaning.hub' => 'Aircraft Cleaning Logs',
                    'menu.cleaning.daily_report' => 'Daily Report AIEC',
                    'menu.cleaning.sync' => 'Cleaning Data Sync',
                ],
            ],
            'inventory' => [
                'title' => 'Supporting & Inventory',
                'desc' => 'Manajemen stok gudang suku cadang, permintaan, persetujuan, repair, serta inventaris aset.',
                'items' => [
                    'menu.inventory' => 'Akses Menu Inventory Management',
                    'ims.catalog.view' => 'Lihat Katalog & Stok Barang',
                    'ims.request.create' => 'Ajukan Permintaan Barang',
                    'ims.request.view_own' => 'Lihat Riwayat Permintaan Sendiri',
                    'ims.request.view_all' => 'Lihat Semua Permintaan Barang',
                    'ims.approval.view' => 'Lihat Antrean Persetujuan Barang',
                    'ims.approval.act' => 'Setujui / Tolak Permintaan Barang',
                    'ims.stock.handover' => 'Serah Terima Barang Gudang',
                    'ims.stock.in' => 'Penerimaan Barang Masuk',
                    'ims.stock.adjust' => 'Stock Opname & Penyesuaian Saldo',
                    'ims.stock.transfer' => 'Transfer Stok Antar Lokasi / Rak',
                    'ims.repair.request' => 'Ajukan Barang Rusak untuk Repair',
                    'ims.repair.manage' => 'Proses Barang Repair',
                    'ims.report.view' => 'Lihat Laporan Mutasi & Stok Gudang',
                    'ims.report.export' => 'Export Laporan Gudang Excel & PDF',
                    'ims.master.manage' => 'Kelola Master Barang, Kategori & Rak',
                    'asset.view' => 'Lihat Data Asset',
                    'asset.manage' => 'Tambah, Edit & Hapus Data Asset',
                    'asset.assign' => 'Peminjaman & Pengembalian Asset',
                    'menu.tools_equipment' => 'Tools & Equipment',
                    'compliance.view' => 'Briefing, Attlist & 5R',
                ],
            ],
            'ict' => [
                'title' => 'ICT & IFE',
                'desc' => 'Pencatatan dan tindak lanjut temuan ICT PI, QAA, dan status perbaikan.',
                'items' => [
                    'menu.ict' => 'Akses Menu ICT Findings',
                    'menu.ict.pi' => 'Findings ICT PI',
                    'menu.ict.qaa' => 'Findings ICT QAA',
                ],
            ],
            'capacity' => [
                'title' => 'Capacity & Planning',
                'desc' => 'Monitoring kapasitas station, target, pergerakan armada, dan rotasi pesawat.',
                'items' => [
                    'menu.capacity' => 'Akses Menu Capacity',
                    'menu.capacity.index' => 'Capacity Station & Target',
                    'menu.capacity.rotation' => 'Aircraft Rotation',
                    'menu.capacity.movement' => 'Aircraft Movement',
                ],
            ],
            'people' => [
                'title' => 'Human Capital & Development',
                'desc' => 'Database profil karyawan, rekap presensi, tracking PAS bandara, dan training berkala.',
                'items' => [
                    'hr.view' => 'Lihat Database Karyawan Lingkup Divisi',
                    'hr.view_all' => 'Lihat Database Karyawan Semua Divisi',
                    'hr.manage' => 'Tambah, Edit & Hapus Data Karyawan',
                    'attendance.view' => 'Lihat Rekap Presensi & Disiplin',
                    'attendance.manage' => 'Impor & Kelola Data Presensi',
                    'registry.pas.view' => 'Lihat Data PAS Bandara',
                    'registry.pas.manage' => 'Kelola Data PAS Bandara',
                    'registry.training.view' => 'Lihat Data Training & Sertifikasi',
                    'registry.training.manage' => 'Kelola Data Training Karyawan',
                    'registry.assess_internal.view' => 'Lihat Assessment Internal',
                    'registry.assess_internal.manage' => 'Kelola Assessment Internal',
                    'registry.assess_hc.view' => 'Lihat Assessment Human Capital',
                    'registry.assess_hc.manage' => 'Kelola Assessment Human Capital',
                    'registry.form.view' => 'Lihat Form Kerja Karyawan',
                    'registry.form.manage' => 'Kelola Form Kerja Karyawan',
                ],
            ],
            'operational' => [
                'title' => 'Operational & Dispatch',
                'desc' => 'Riwayat pesawat, antrean verifikasi hasil task, dan rekap shift.',
                'items' => [
                    'menu.aircraft_history' => 'Aircraft History',
                    'menu.operational.verification' => 'Verification Queue',
                    'menu.operational.shift_recap' => 'Shift Recap',
                ],
            ],
            'analytics' => [
                'title' => 'Analytics & Reporting',
                'desc' => 'Statistik performa armada, ringkasan eksekutif, akurasi dokumen, dan KPI harian.',
                'items' => [
                    'menu.analytics' => 'Akses Menu Analytics',
                    'reports.summary.view' => 'Summary Performa Operasional',
                    'reports.kpi.view' => 'KPI & Man Hours Karyawan',
                    'kpi.view' => 'Kartu KPI Dashboard & Performa Station',
                    'reports.document_accuracy.view' => 'KPI Document Accuracy',
                    'reports.lgt.view' => 'LGT Monitoring Report',
                    'reports.manpower.view' => 'Manpower Harian',
                    'reports.executive.view' => 'Executive Report',
                ],
            ],
            'master_data' => [
                'title' => 'Master Data',
                'desc' => 'Master referensi bandara, registrasi pesawat, jabatan, divisi, dan sinkronisasi sumber data.',
                'items' => [
                    'master.airports.view' => 'Master Bandara & Station',
                    'master.aircraft.view' => 'Master Registrasi Pesawat',
                    'master.categories.view' => 'Master Kategori Task',
                    'master.divisions.view' => 'Master Divisi Perusahaan',
                    'master.positions.view' => 'Master Jabatan & Posisi',
                    'master.capacity.view' => 'Master Kapasitas Station & Target',
                    'master.system.view' => 'Master Data Sistem',
                    'sources.view' => 'Lihat Status Sumber Data',
                    'sources.sync' => 'Sinkronisasi Sumber Data Manual',
                ],
            ],
            'security' => [
                'title' => 'System & Security',
                'desc' => 'Akun pengguna, role dan hak akses, serta audit trail.',
                'items' => [
                    'security.users.view' => 'User Management',
                    'security.roles.view' => 'Roles & Permissions',
                    'security.audit.view' => 'Audit Trail',
                ],
            ],
            'documents' => [
                'title' => 'Documents & Profile',
                'desc' => 'Dokumentasi SOP, CMPM, regulasi teknis, dan pengaturan akun.',
                'items' => [
                    'documents.view' => 'Document Center',
                    'documents.master.view' => 'Master Data Kategori & File Dokumen',
                    'profile.view' => 'Pengaturan Profil Pengguna',
                ],
            ],
        ];
    }

    public function render()
    {
        $roles = Role::withCount(['users', 'permissions'])
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('name')
            ->scrollPaginate(50);

        $roleScopeBadges = [];
        foreach ($roles as $r) {
            $roleScopeBadges[$r->id] = StationScopeService::describeRoleScope($r);
        }

        return view('livewire.roles.index', [
            'roles' => $roles,
            'roleScopeBadges' => $roleScopeBadges,
            'stationScopeOptions' => StationScopeService::modeOptions(false),
            'workStationScopeOptions' => StationScopeService::workModeOptions(false),
            'stationOptions' => CbmStation::masterStationOptions(),
            'groups' => $this->permissionGroups(),
            'moduleGroups' => $this->moduleGroups(),
            'specialPermissions' => ModuleAccessRegistry::extraSpecialPermissions(),
            'canManageRoles' => ModulePermissionService::canManage(auth()->user(), 'roles'),
            'totalRoles' => Role::count(),
            'totalPermissions' => Permission::count(),
        ])->layout('components.layouts.app', ['title' => 'Roles & Permissions']);
    }
}
