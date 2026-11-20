<?php

namespace App\Services\Auth;

use App\Helpers\RoleHelper;
use App\Models\RoleTier;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Master-data-driven multi-tier View-Only RBAC and STA scoping service (R9).
 */
class RbacTierService
{
    /**
     * Catalog of selectable view-only module permissions managed from Master Data UI.
     *
     * @return array<string, string>
     */
    public static function availableModulePermissions(): array
    {
        return [
            'profile.view' => 'Profile (STA Scoped)',
            'kpi.view' => 'KPI Dashboard, KPI Scorecard & Monthly Report',
            'menu.aircraft_history' => 'Aircraft & Station History (Cabin + Exterior)',
            'hr.view' => 'Employee Database / HR Profiles (STA Scoped)',
            'attendance.view' => 'Attendance & Discipline (View Only)',
            'menu.production' => 'Production Logs — WO, DMI, NSRDI, Daily Report (View Only)',
            'menu.painting' => 'Painting & PPO (View Only)',
            'menu.cleaning' => 'Aircraft Cleaning / AIEC (View Only)',
            'asset.view' => 'Assets Inventory (View Only)',
            'compliance.view' => 'Daily Compliance / 5R (View Only)',
            'lgt.view' => 'LGT Monitoring (View Only)',
        ];
    }

    public static function activeTierFor(?User $user): ?RoleTier
    {
        if (! $user || ! Schema::hasTable('role_tiers')) {
            return null;
        }
        if ($user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return null;
        }

        $roleIds = $user->roles()->pluck('id')->all();
        if ($roleIds === []) {
            return null;
        }

        return RoleTier::query()
            ->whereIn('role_id', $roleIds)
            ->where('is_active', true)
            ->orderBy('tier_level')
            ->first();
    }

    public static function isViewOnly(?User $user): bool
    {
        if (! $user || $user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return false;
        }

        $tier = self::activeTierFor($user);
        if ($tier !== null) {
            return (bool) $tier->is_view_only;
        }

        // Also treat any role explicitly containing "view only" in its name as view-only
        foreach ($user->getRoleNames() as $name) {
            if (str_contains(strtolower($name), 'view only') || str_contains(strtolower($name), 'view_only')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve station scope from active RoleTier.
     * Returns:
     *   - ['has_tier' => false, 'stations' => null] when user has no active RoleTier (caller uses legacy rules)
     *   - ['has_tier' => true, 'stations' => null] when tier allows all stations
     *   - ['has_tier' => true, 'stations' => ['CGK', ...]] when tier restricts to specific STA(s)
     *
     * @return array{has_tier: bool, stations: ?array<int, string>}
     */
    public static function stationScopeFor(?User $user): array
    {
        $tier = self::activeTierFor($user);
        if (! $tier) {
            return ['has_tier' => false, 'stations' => null];
        }

        if ($tier->sta_scope_mode === RoleTier::SCOPE_ALL) {
            return ['has_tier' => true, 'stations' => null];
        }

        if ($tier->sta_scope_mode === RoleTier::SCOPE_CUSTOM_STAS) {
            $custom = array_values(array_unique(array_filter(array_map(
                static fn (mixed $s): string => strtoupper(trim((string) $s)),
                (array) ($tier->allowed_stations ?? [])
            ))));

            return ['has_tier' => true, 'stations' => $custom];
        }

        // Default: SCOPE_ASSIGNED_STA -> strictly user's assigned station
        $userSta = strtoupper(trim((string) ($user->station ?? '')));

        return [
            'has_tier' => true,
            'stations' => $userSta !== '' ? [$userSta] : ['__NO_STATION__'],
        ];
    }

    public static function authorizeWrite(?User $user = null): void
    {
        $user ??= auth()->user();
        if (self::isViewOnly($user)) {
            abort(403, 'Akses View-Only tidak diperbolehkan melakukan penambahan, perubahan, atau penghapusan data.');
        }
    }

    /**
     * Create or update a Role + RoleTier and sync its Spatie permissions.
     *
     * @param  array<int, string>  $modulePermissions
     * @param  array<int, string>  $allowedStations
     */
    public function upsertTier(
        string $roleName,
        int $tierLevel,
        string $tierName,
        bool $isViewOnly,
        string $staScopeMode,
        array $modulePermissions,
        array $allowedStations = [],
        ?string $description = null,
        ?int $roleTierId = null,
    ): RoleTier {
        $cleanRoleName = trim($roleName);
        $role = $roleTierId
            ? (RoleTier::findOrFail($roleTierId)->role ?? Role::firstOrCreate(['name' => $cleanRoleName, 'guard_name' => 'web']))
            : Role::firstOrCreate(['name' => $cleanRoleName, 'guard_name' => 'web']);

        if ($role->name !== $cleanRoleName) {
            $role->update(['name' => $cleanRoleName]);
        }

        // Always include profile.view so view-only users can view their STA-scoped profile
        $perms = array_values(array_unique(array_merge(['profile.view'], array_filter($modulePermissions))));
        foreach ($perms as $permName) {
            Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
        }
        $role->syncPermissions($perms);

        $stations = array_values(array_unique(array_filter(array_map(
            static fn (string $s): string => strtoupper(trim($s)),
            $allowedStations
        ))));

        return RoleTier::updateOrCreate(
            ['role_id' => $role->id],
            [
                'tier_level' => max(1, $tierLevel),
                'tier_name' => trim($tierName),
                'description' => $description !== null && trim($description) !== '' ? trim($description) : null,
                'is_view_only' => $isViewOnly,
                'sta_scope_mode' => in_array($staScopeMode, [RoleTier::SCOPE_ASSIGNED_STA, RoleTier::SCOPE_CUSTOM_STAS, RoleTier::SCOPE_ALL], true)
                    ? $staScopeMode
                    : RoleTier::SCOPE_ASSIGNED_STA,
                'allowed_stations' => $staScopeMode === RoleTier::SCOPE_CUSTOM_STAS ? $stations : null,
                'module_permissions' => $perms,
                'is_active' => true,
            ]
        );
    }
}
