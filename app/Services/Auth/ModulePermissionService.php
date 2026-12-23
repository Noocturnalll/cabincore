<?php

namespace App\Services\Auth;

use App\Helpers\RoleHelper;
use App\Models\ApprovalAssignment;
use App\Models\User;
use App\Services\ApprovalMatrixService;
use App\Support\SchemaCache;
use App\Support\Security\ModuleAccessRegistry;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Resolves per-module Read-Only vs CRUD authorization for both granular matrix roles
 * and legacy built-in roles without leaking ungranted modules.
 */
class ModulePermissionService
{
    private static bool $permissionsEnsured = false;

    /** @var array<string, \Illuminate\Support\Collection<int, string>> */
    private static array $userPermCache = [];

    private static ?int $userPermRequestId = null;

    public static function ensurePermissionsRegistered(bool $force = false): void
    {
        if (self::$permissionsEnsured && ! $force) {
            return;
        }

        if (! SchemaCache::hasTable('permissions')) {
            return;
        }

        $existing = Permission::query()
            ->where('guard_name', 'web')
            ->pluck('name')
            ->flip()
            ->all();

        $created = false;
        foreach (ModuleAccessRegistry::allPermissionNames() as $name) {
            if (! isset($existing[$name])) {
                Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
                $created = true;
            }
        }

        if ($created) {
            app()[PermissionRegistrar::class]->forgetCachedPermissions();
        }

        self::$permissionsEnsured = true;
    }

    public static function resetEnsureCache(): void
    {
        self::$permissionsEnsured = false;
        self::$userPermCache = [];
        self::$userPermRequestId = null;
    }

    public static function hasGranularMatrix(?User $user): bool
    {
        if (! $user || ! SchemaCache::hasTable('permissions')) {
            return false;
        }

        return self::userPermissionNames($user)->contains(ModuleAccessRegistry::GRANULAR_MARKER);
    }

    public static function roleHasGranularMatrix(Role $role): bool
    {
        if (! SchemaCache::hasTable('permissions')) {
            return false;
        }

        return $role->permissions->contains('name', ModuleAccessRegistry::GRANULAR_MARKER);
    }

    public static function canView(?User $user, string $moduleKey): bool
    {
        if (! $user || strtolower(trim((string) $user->status)) === 'inactive') {
            return false;
        }

        if ($user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return true;
        }

        $module = ModuleAccessRegistry::get($moduleKey);
        if ($module === null) {
            return false;
        }

        $permNames = self::userPermissionNames($user);

        // 1. Explicit module-level view or manage permissions always grant view access
        $explicitPerms = array_filter([
            $module['view_permission'],
            $module['manage_permission'],
            ...$module['extra_view_permissions'],
            ...$module['extra_manage_permissions'],
        ]);

        if ($permNames->intersect($explicitPerms)->isNotEmpty()) {
            return true;
        }

        // 2. Granular roles never fall back to legacy umbrellas or role-name lists (zero-leak guarantee)
        if ($permNames->contains(ModuleAccessRegistry::GRANULAR_MARKER)) {
            return false;
        }

        // 3. Legacy built-in roles / non-granular test setups
        $legacyPerms = array_filter([
            ...$module['legacy_view_permissions'],
            ...$module['legacy_manage_permissions'],
        ]);

        if ($legacyPerms !== [] && $permNames->intersect($legacyPerms)->isNotEmpty()) {
            return true;
        }

        if ($module['legacy_roles'] !== [] && $user->hasAnyRole($module['legacy_roles'])) {
            return true;
        }

        if ($moduleKey === 'master_workshop' && app(ApprovalMatrixService::class)->can($user, ApprovalAssignment::CAP_IMS_STOCK_SPECIALIST)) {
            return true;
        }

        if ($module['legacy_open_to_any_role'] && $user->roles->isNotEmpty()) {
            return true;
        }

        return false;
    }

    public static function canManage(?User $user, string $moduleKey): bool
    {
        if (! $user || strtolower(trim((string) $user->status)) === 'inactive') {
            return false;
        }

        if ($user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return true;
        }

        if (RbacTierService::isViewOnly($user)) {
            return false;
        }

        $module = ModuleAccessRegistry::get($moduleKey);
        if ($module === null || empty($module['supports_crud'])) {
            return false;
        }

        $permNames = self::userPermissionNames($user);

        // 1. Explicit manage permissions for this module
        $explicitManagePerms = array_filter([
            $module['manage_permission'],
            ...$module['extra_manage_permissions'],
        ]);

        if ($explicitManagePerms !== [] && $permNames->intersect($explicitManagePerms)->isNotEmpty()) {
            return true;
        }

        // 2. Granular roles require explicit manage permission (never fall back to legacy umbrellas)
        if ($permNames->contains(ModuleAccessRegistry::GRANULAR_MARKER)) {
            return false;
        }

        // 3. Legacy non-granular checks
        $legacyManagePerms = array_filter($module['legacy_manage_permissions']);
        if ($legacyManagePerms !== [] && $permNames->intersect($legacyManagePerms)->isNotEmpty()) {
            return true;
        }

        // If user has explicit view-only permission without any legacy manage permission, keep it Read-Only
        $explicitViewOnlyPerms = array_filter([
            $module['view_permission'],
            ...$module['extra_view_permissions'],
        ]);
        if ($explicitViewOnlyPerms !== [] && $permNames->intersect($explicitViewOnlyPerms)->isNotEmpty()) {
            // Note: master_* roles and approval specialist checks still apply when no granular flag is set
            if ($moduleKey === 'master_workshop' && app(ApprovalMatrixService::class)->can($user, ApprovalAssignment::CAP_IMS_STOCK_SPECIALIST)) {
                return true;
            }

            if ($module['legacy_roles'] !== [] && $user->hasAnyRole($module['legacy_roles'])) {
                return self::legacyRoleCanManage($user, $moduleKey, $module);
            }

            return false;
        }

        if ($module['legacy_roles'] !== [] && $user->hasAnyRole($module['legacy_roles'])) {
            return self::legacyRoleCanManage($user, $moduleKey, $module);
        }

        if ($moduleKey === 'master_workshop' && app(ApprovalMatrixService::class)->can($user, ApprovalAssignment::CAP_IMS_STOCK_SPECIALIST)) {
            return true;
        }

        return false;
    }

    public static function authorizeView(?User $user, string $moduleKey): void
    {
        abort_unless(self::canView($user, $moduleKey), 403, 'Anda tidak memiliki akses ke modul ini.');
    }

    public static function authorizeManage(?User $user, string $moduleKey): void
    {
        if (RbacTierService::isViewOnly($user)) {
            abort(403, 'Akses View-Only tidak diperbolehkan melakukan penambahan, perubahan, atau penghapusan data.');
        }

        abort_unless(self::canManage($user, $moduleKey), 403, 'Akses Read-Only pada modul ini tidak diperbolehkan melakukan penambahan, perubahan, atau penghapusan data.');
    }

    public static function canUploadChunks(?User $user): bool
    {
        if (! $user || strtolower(trim((string) $user->status)) === 'inactive') {
            return false;
        }

        if ($user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return true;
        }

        if (RbacTierService::isViewOnly($user)) {
            return false;
        }

        foreach ([
            'dja',
            'reporting',
            'aircraft_rotation',
            'cleaning',
            'hr_employees',
            'attendance',
            'roster',
            'ict_findings',
            'self_audit',
            'nsrdi',
            'pn_master',
            'manual',
            'documents_master',
            'task_cards',
        ] as $moduleKey) {
            if (self::canManage($user, $moduleKey)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve effective access level ('crud' | 'read' | 'none') of a Role for the /roles Matrix UI.
     */
    public static function roleAccessLevel(Role $role, string $moduleKey): string
    {
        $module = ModuleAccessRegistry::get($moduleKey);
        if ($module === null) {
            return 'none';
        }

        if ($role->name === RoleHelper::SUPER_ADMIN) {
            return $module['supports_crud'] ? 'crud' : 'read';
        }

        $permNames = $role->permissions->pluck('name');
        $isGranular = $permNames->contains(ModuleAccessRegistry::GRANULAR_MARKER);

        $explicitManage = array_filter([$module['manage_permission'], ...$module['extra_manage_permissions']]);
        if ($module['supports_crud'] && $explicitManage !== [] && $permNames->intersect($explicitManage)->isNotEmpty()) {
            return 'crud';
        }

        $explicitView = array_filter([$module['view_permission'], ...$module['extra_view_permissions']]);
        if ($explicitView !== [] && $permNames->intersect($explicitView)->isNotEmpty()) {
            if (! $isGranular && $module['supports_crud']) {
                $legacyManage = array_filter($module['legacy_manage_permissions']);
                if ($legacyManage !== [] && $permNames->intersect($legacyManage)->isNotEmpty()) {
                    return 'crud';
                }
            }

            return 'read';
        }

        if ($isGranular) {
            return 'none';
        }

        // Legacy non-granular role inspection
        if ($module['supports_crud']) {
            $legacyManage = array_filter($module['legacy_manage_permissions']);
            if ($legacyManage !== [] && $permNames->intersect($legacyManage)->isNotEmpty()) {
                return 'crud';
            }
        }

        $legacyView = array_filter($module['legacy_view_permissions']);
        if ($legacyView !== [] && $permNames->intersect($legacyView)->isNotEmpty()) {
            return 'read';
        }

        if ($module['legacy_roles'] !== [] && in_array($role->name, $module['legacy_roles'], true)) {
            if ($module['supports_crud'] && self::legacyRoleNameCanManage($role->name, $moduleKey)) {
                return 'crud';
            }

            return 'read';
        }

        return 'none';
    }

    /**
     * @param  array<string, mixed>  $module
     */
    private static function legacyRoleCanManage(User $user, string $moduleKey, array $module): bool
    {
        if (str_starts_with($moduleKey, 'master_')) {
            // Pembina and PIC_CBM_PRODUCTION have read-only access on shared Master views unless granted system.manage
            if ($moduleKey === 'master_approvals') {
                return $user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY]);
            }
            if (in_array($moduleKey, ['master_checklists', 'master_compliance_kpi', 'master_workshop'], true)) {
                return $user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY]);
            }
            if ($moduleKey === 'master_hub') {
                return $user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY]);
            }
        }

        return true;
    }

    private static function legacyRoleNameCanManage(string $roleName, string $moduleKey): bool
    {
        if (in_array($moduleKey, ['master_approvals', 'master_checklists', 'master_compliance_kpi', 'master_workshop', 'master_hub'], true)) {
            return in_array($roleName, [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY], true);
        }

        return true;
    }

    /**
     * Collect all permission names assigned to a user safely (without throwing on missing DB rows).
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    private static function userPermissionNames(User $user): \Illuminate\Support\Collection
    {
        if (! SchemaCache::hasTable('permissions')) {
            return collect();
        }

        $reqId = app()->bound('request') ? spl_object_id(request()) : 0;
        if (self::$userPermRequestId !== $reqId) {
            self::$userPermRequestId = $reqId;
            self::$userPermCache = [];
        }

        $rolesSig = $user->relationLoaded('roles')
            ? $user->roles->pluck('id')->sort()->implode(',')
            : 'u';
        $permsSig = $user->relationLoaded('permissions')
            ? $user->permissions->pluck('id')->sort()->implode(',')
            : 'u';
        $key = $user->id.':'.$rolesSig.':'.$permsSig;

        if (! isset(self::$userPermCache[$key])) {
            self::$userPermCache[$key] = $user->getAllPermissions()->pluck('name')->values();
        }

        return self::$userPermCache[$key];
    }
}
