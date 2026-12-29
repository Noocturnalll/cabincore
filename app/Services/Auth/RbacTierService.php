<?php

namespace App\Services\Auth;

use App\Helpers\RoleHelper;
use App\Models\RoleTier;
use App\Models\User;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Master-data-driven multi-tier View-Only RBAC and STA scoping service (R9).
 */
class RbacTierService
{
    public const CACHE_KEY = 'rbac.active_role_tiers.v1';

    /** @var array<int, array<string, mixed>>|null */
    private static ?array $memoryTiers = null;

    private static ?int $memoryRequestId = null;

    public static function flushCache(): void
    {
        self::$memoryTiers = null;
        self::$memoryRequestId = null;
        Cache::forget(self::CACHE_KEY);
    }
    /**
     * Catalog of selectable view-only module permissions managed from Master Data UI.
     *
     * @return array<string, string>
     */
    public static function availableModulePermissions(): array
    {
        return [
            'profile.view' => 'Profile (sesuai STA)',
            'kpi.view' => 'KPI Dashboard, KPI Scorecard & Monthly Report',
            'menu.aircraft_history' => 'Aircraft History',
            'hr.view' => 'Employee Database / HR Profiles (sesuai STA)',
            'attendance.view' => 'Attendance & Discipline',
            'menu.production' => 'Production — WO, DMI, NSRDI, Daily Report',
            'menu.painting' => 'Painting & PPO',
            'menu.cleaning' => 'Aircraft Cleaning / AIEC',
            'asset.view' => 'Assets Inventory',
            'compliance.view' => 'Briefing & 5R Compliance',
            'lgt.view' => 'LGT Monitoring',
        ];
    }

    public static function activeTierFor(?User $user): ?RoleTier
    {
        if (! $user || ! SchemaCache::hasTable('role_tiers')) {
            return null;
        }
        if ($user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return null;
        }

        $roleIds = $user->roles->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        if ($roleIds === []) {
            return null;
        }

        $reqId = app()->bound('request') ? spl_object_id(request()) : 0;
        if (self::$memoryRequestId !== $reqId || self::$memoryTiers === null) {
            self::$memoryRequestId = $reqId;
            $cached = Cache::remember(self::CACHE_KEY, 300, static function (): array {
                return RoleTier::query()
                    ->where('is_active', true)
                    ->orderBy('tier_level')
                    ->get()
                    ->map(static fn (RoleTier $t): array => $t->toArray())
                    ->all();
            });
            self::$memoryTiers = is_array($cached) ? $cached : [];
        }

        foreach (self::$memoryTiers as $row) {
            if (in_array((int) ($row['role_id'] ?? 0), $roleIds, true)) {
                $tier = new RoleTier;
                $tier->forceFill($row);
                $tier->exists = true;

                return $tier;
            }
        }

        return null;
    }

    public static function isViewOnly(?User $user): bool
    {
        if (! $user || $user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return false;
        }

        if (StationScopeService::isWorkReadOnly($user)) {
            return true;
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
        if (! $user || ! SchemaCache::hasTable('role_tiers') || $user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return ['has_tier' => false, 'stations' => null];
        }

        $roleIds = $user->roles->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        if ($roleIds === []) {
            return ['has_tier' => false, 'stations' => null];
        }

        $reqId = app()->bound('request') ? spl_object_id(request()) : 0;
        if (self::$memoryRequestId !== $reqId || self::$memoryTiers === null) {
            self::$memoryRequestId = $reqId;
            $cached = Cache::remember(self::CACHE_KEY, 300, static function (): array {
                return RoleTier::query()
                    ->where('is_active', true)
                    ->orderBy('tier_level')
                    ->get()
                    ->map(static fn (RoleTier $t): array => $t->toArray())
                    ->all();
            });
            self::$memoryTiers = is_array($cached) ? $cached : [];
        }

        $matchedTiers = array_values(array_filter(
            self::$memoryTiers,
            static fn (array $row): bool => in_array((int) ($row['role_id'] ?? 0), $roleIds, true)
        ));

        if ($matchedTiers === []) {
            return ['has_tier' => false, 'stations' => null];
        }

        foreach ($matchedTiers as $row) {
            if (($row['sta_scope_mode'] ?? '') === RoleTier::SCOPE_ALL) {
                return ['has_tier' => true, 'stations' => null];
            }
        }

        $union = [];
        $userSta = strtoupper(trim((string) ($user->station ?? '')));
        foreach ($matchedTiers as $row) {
            $mode = (string) ($row['sta_scope_mode'] ?? RoleTier::SCOPE_ASSIGNED_STA);
            if ($mode === RoleTier::SCOPE_CUSTOM_STAS) {
                foreach ((array) ($row['allowed_stations'] ?? []) as $s) {
                    $code = strtoupper(trim((string) $s));
                    if ($code !== '') {
                        $union[$code] = $code;
                    }
                }
            } elseif ($userSta !== '') {
                $union[$userSta] = $userSta;
            }
        }

        return [
            'has_tier' => true,
            'stations' => $union !== [] ? array_values($union) : ['__NO_STATION__'],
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

        $tier = RoleTier::updateOrCreate(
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

        self::flushCache();

        return $tier;
    }
}
