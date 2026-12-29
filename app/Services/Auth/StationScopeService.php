<?php

namespace App\Services\Auth;

use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Models\RoleTier;
use App\Models\User;
use App\Support\DashboardScope;
use App\Support\SchemaCache;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Single source of truth for configurable station access scopes on Roles and Users.
 *
 * Separates:
 *   1. User's home/base station (`users.station`)
 *   2. View / Monitoring station scope (`sta_scope_mode` + `allowed_stations`)
 *   3. Work / Write (CRUD/Input/Edit/Close/Delete) station scope (`work_sta_scope_mode` + `work_allowed_stations`)
 *
 * Precedence for both layers:
 *   Super Admin => always all stations (null), writable
 *   User-level override => overrides Role-level
 *   Role-level => union across multi-roles ('all' wins)
 *   Default => View falls back to legacy rules; Work falls back to View scope.
 */
class StationScopeService
{
    public const MODE_DEFAULT = '';

    public const MODE_ALL = 'all';

    public const MODE_ASSIGNED_STA = 'assigned_sta';

    public const MODE_KORHUB = 'korhub';

    public const MODE_CUSTOM_STAS = 'custom_stas';

    public const MODE_READ_ONLY = 'read_only';

    /** @var array<int, string> */
    public const MODES = [
        self::MODE_ALL,
        self::MODE_ASSIGNED_STA,
        self::MODE_KORHUB,
        self::MODE_CUSTOM_STAS,
    ];

    /** @var array<int, string> */
    public const WORK_MODES = [
        self::MODE_ALL,
        self::MODE_ASSIGNED_STA,
        self::MODE_KORHUB,
        self::MODE_CUSTOM_STAS,
        self::MODE_READ_ONLY,
    ];

    /** @var array<string, array{explicit: bool, stations: ?array<int, string>, source: string, mode: ?string}> */
    private static array $memo = [];

    /** @var array<string, array{explicit: bool, stations: ?array<int, string>, read_only: bool, source: string, mode: ?string}> */
    private static array $workMemo = [];

    private static ?int $memoRequestId = null;

    public static function flushCache(): void
    {
        self::$memo = [];
        self::$workMemo = [];
        self::$memoRequestId = null;
    }

    /**
     * Normalize station list from array, JSON string, comma-separated string, or null.
     *
     * @return array<int, string>
     */
    public static function normalizeStations(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }

        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return [];
            }

            if (str_starts_with($trimmed, '[')) {
                $decoded = json_decode($trimmed, true);
                if (is_array($decoded)) {
                    $raw = $decoded;
                } else {
                    $raw = preg_split('/[\s,;]+/', $trimmed) ?: [];
                }
            } else {
                $raw = preg_split('/[\s,;]+/', $trimmed) ?: [];
            }
        }

        if (! is_array($raw)) {
            return [];
        }

        $normalized = [];
        foreach ($raw as $item) {
            $code = strtoupper(trim((string) $item));
            if ($code !== '') {
                $normalized[$code] = $code;
            }
        }

        $codes = array_values($normalized);
        sort($codes);

        return $codes;
    }

    /**
     * Persist View and Work station scope configuration on a Spatie Role
     * (Spatie Role does not cast JSON columns to array).
     *
     * @param  array<int, string>  $stations
     * @param  array<int, string>  $workStations
     */
    public static function saveRoleScope(
        Role $role,
        ?string $mode,
        array $stations = [],
        ?string $workMode = null,
        array $workStations = [],
    ): void {
        $payload = [];

        if (SchemaCache::hasColumn('roles', 'sta_scope_mode')) {
            $cleanMode = $mode !== null ? trim($mode) : '';
            $validMode = in_array($cleanMode, self::MODES, true) ? $cleanMode : null;
            $payload['sta_scope_mode'] = $validMode;

            if (SchemaCache::hasColumn('roles', 'allowed_stations')) {
                $payload['allowed_stations'] = $validMode === self::MODE_CUSTOM_STAS
                    ? json_encode(self::normalizeStations($stations))
                    : null;
            }
        }

        if (SchemaCache::hasColumn('roles', 'work_sta_scope_mode')) {
            $cleanWorkMode = $workMode !== null ? trim($workMode) : '';
            $validWorkMode = in_array($cleanWorkMode, self::WORK_MODES, true) ? $cleanWorkMode : null;
            $payload['work_sta_scope_mode'] = $validWorkMode;

            if (SchemaCache::hasColumn('roles', 'work_allowed_stations')) {
                $payload['work_allowed_stations'] = $validWorkMode === self::MODE_CUSTOM_STAS
                    ? json_encode(self::normalizeStations($workStations))
                    : null;
            }
        }

        if ($payload !== []) {
            $role->forceFill($payload)->save();
        }

        self::flushCache();
        DashboardScope::flushCache();
        RbacTierService::flushCache();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Resolve explicit View / Monitoring station access scope configured on User or Role(s).
     *
     * @return array{explicit: bool, stations: ?array<int, string>, source: string, mode: ?string}
     */
    public static function resolveExplicitScope(?User $user): array
    {
        if (! $user) {
            return [
                'explicit' => false,
                'stations' => null,
                'source' => 'guest',
                'mode' => null,
            ];
        }

        self::syncMemoWindow();

        $hasUserCol = SchemaCache::hasColumn('users', 'sta_scope_mode');
        $hasRoleCol = SchemaCache::hasColumn('roles', 'sta_scope_mode');

        $userMode = $hasUserCol ? trim((string) ($user->sta_scope_mode ?? '')) : '';
        $userStations = $hasUserCol ? self::normalizeStations($user->allowed_stations ?? null) : [];

        $roles = $user->relationLoaded('roles') ? $user->roles : $user->roles()->get();
        $rolesSig = $roles->map(static function (Role $r) use ($hasRoleCol): string {
            if (! $hasRoleCol) {
                return (string) $r->id;
            }
            $rStations = implode(',', self::normalizeStations($r->allowed_stations ?? null));

            return $r->id.':'.trim((string) ($r->sta_scope_mode ?? '')).':'.$rStations;
        })->sort()->implode(';');

        $memoKey = implode('|', [
            'view',
            (string) $user->id,
            strtoupper(trim((string) ($user->station ?? ''))),
            trim((string) ($user->korhub ?? '')),
            (string) ($user->supervisor_id ?? ''),
            $userMode,
            implode(',', $userStations),
            $rolesSig,
        ]);

        if (isset(self::$memo[$memoKey])) {
            return self::$memo[$memoKey];
        }

        // 1. Super Admin always has unrestricted All Stations access
        if ($roles->contains(static fn (Role $r): bool => $r->name === RoleHelper::SUPER_ADMIN)) {
            return self::$memo[$memoKey] = [
                'explicit' => true,
                'stations' => null,
                'source' => 'super_admin',
                'mode' => self::MODE_ALL,
            ];
        }

        // 2. User-level explicit override takes precedence over role-level defaults
        if ($hasUserCol && in_array($userMode, self::MODES, true)) {
            return self::$memo[$memoKey] = [
                'explicit' => true,
                'stations' => self::resolveModeStations($user, $userMode, $userStations),
                'source' => 'user',
                'mode' => $userMode,
            ];
        }

        // 3. Role-level explicit scope across all assigned roles (any 'all' wins; otherwise union)
        if ($hasRoleCol) {
            $explicitRoles = $roles->filter(
                static fn (Role $r): bool => in_array(trim((string) ($r->sta_scope_mode ?? '')), self::MODES, true)
            );

            if ($explicitRoles->isNotEmpty()) {
                $hasAll = $explicitRoles->contains(
                    static fn (Role $r): bool => trim((string) ($r->sta_scope_mode ?? '')) === self::MODE_ALL
                );

                if ($hasAll) {
                    return self::$memo[$memoKey] = [
                        'explicit' => true,
                        'stations' => null,
                        'source' => 'role',
                        'mode' => self::MODE_ALL,
                    ];
                }

                $union = [];
                $primaryMode = null;
                foreach ($explicitRoles as $r) {
                    $mode = trim((string) ($r->sta_scope_mode ?? ''));
                    $primaryMode ??= $mode;
                    $resolved = self::resolveModeStations(
                        $user,
                        $mode,
                        self::normalizeStations($r->allowed_stations ?? null)
                    );

                    if ($resolved === null) {
                        return self::$memo[$memoKey] = [
                            'explicit' => true,
                            'stations' => null,
                            'source' => 'role',
                            'mode' => self::MODE_ALL,
                        ];
                    }

                    foreach ($resolved as $code) {
                        if ($code !== '__NO_STATION__') {
                            $union[$code] = $code;
                        }
                    }
                }

                $finalStations = $union !== [] ? array_values($union) : ['__NO_STATION__'];

                return self::$memo[$memoKey] = [
                    'explicit' => true,
                    'stations' => $finalStations,
                    'source' => 'role',
                    'mode' => $primaryMode,
                ];
            }
        }

        return self::$memo[$memoKey] = [
            'explicit' => false,
            'stations' => null,
            'source' => 'default',
            'mode' => null,
        ];
    }

    /**
     * Resolve explicit Work / Write station scope configured on User or Role(s).
     * When `explicit` is false, callers fall back to the user's View / operational scope.
     *
     * @return array{explicit: bool, stations: ?array<int, string>, read_only: bool, source: string, mode: ?string}
     */
    public static function resolveExplicitWorkScope(?User $user): array
    {
        if (! $user) {
            return [
                'explicit' => false,
                'stations' => null,
                'read_only' => false,
                'source' => 'guest',
                'mode' => null,
            ];
        }

        self::syncMemoWindow();

        $hasUserCol = SchemaCache::hasColumn('users', 'work_sta_scope_mode');
        $hasRoleCol = SchemaCache::hasColumn('roles', 'work_sta_scope_mode');

        $userMode = $hasUserCol ? trim((string) ($user->work_sta_scope_mode ?? '')) : '';
        $userStations = $hasUserCol ? self::normalizeStations($user->work_allowed_stations ?? null) : [];

        $roles = $user->relationLoaded('roles') ? $user->roles : $user->roles()->get();
        $rolesSig = $roles->map(static function (Role $r) use ($hasRoleCol): string {
            if (! $hasRoleCol) {
                return (string) $r->id;
            }
            $rStations = implode(',', self::normalizeStations($r->work_allowed_stations ?? null));

            return $r->id.':'.trim((string) ($r->work_sta_scope_mode ?? '')).':'.$rStations;
        })->sort()->implode(';');

        $memoKey = implode('|', [
            'work',
            (string) $user->id,
            strtoupper(trim((string) ($user->station ?? ''))),
            trim((string) ($user->korhub ?? '')),
            (string) ($user->supervisor_id ?? ''),
            $userMode,
            implode(',', $userStations),
            $rolesSig,
        ]);

        if (isset(self::$workMemo[$memoKey])) {
            return self::$workMemo[$memoKey];
        }

        // 1. Super Admin always has unrestricted All Stations write access
        if ($roles->contains(static fn (Role $r): bool => $r->name === RoleHelper::SUPER_ADMIN)) {
            return self::$workMemo[$memoKey] = [
                'explicit' => true,
                'stations' => null,
                'read_only' => false,
                'source' => 'super_admin',
                'mode' => self::MODE_ALL,
            ];
        }

        // 2. User-level explicit work scope override
        if ($hasUserCol && in_array($userMode, self::WORK_MODES, true)) {
            if ($userMode === self::MODE_READ_ONLY) {
                return self::$workMemo[$memoKey] = [
                    'explicit' => true,
                    'stations' => [],
                    'read_only' => true,
                    'source' => 'user',
                    'mode' => self::MODE_READ_ONLY,
                ];
            }

            return self::$workMemo[$memoKey] = [
                'explicit' => true,
                'stations' => self::resolveModeStations($user, $userMode, $userStations),
                'read_only' => false,
                'source' => 'user',
                'mode' => $userMode,
            ];
        }

        // 3. Role-level explicit work scope across all assigned roles
        if ($hasRoleCol) {
            $explicitRoles = $roles->filter(
                static fn (Role $r): bool => in_array(trim((string) ($r->work_sta_scope_mode ?? '')), self::WORK_MODES, true)
            );

            if ($explicitRoles->isNotEmpty()) {
                $writableRoles = $explicitRoles->filter(
                    static fn (Role $r): bool => trim((string) ($r->work_sta_scope_mode ?? '')) !== self::MODE_READ_ONLY
                );

                if ($writableRoles->isEmpty()) {
                    return self::$workMemo[$memoKey] = [
                        'explicit' => true,
                        'stations' => [],
                        'read_only' => true,
                        'source' => 'role',
                        'mode' => self::MODE_READ_ONLY,
                    ];
                }

                $hasAll = $writableRoles->contains(
                    static fn (Role $r): bool => trim((string) ($r->work_sta_scope_mode ?? '')) === self::MODE_ALL
                );

                if ($hasAll) {
                    return self::$workMemo[$memoKey] = [
                        'explicit' => true,
                        'stations' => null,
                        'read_only' => false,
                        'source' => 'role',
                        'mode' => self::MODE_ALL,
                    ];
                }

                $union = [];
                $primaryMode = null;
                foreach ($writableRoles as $r) {
                    $mode = trim((string) ($r->work_sta_scope_mode ?? ''));
                    $primaryMode ??= $mode;
                    $resolved = self::resolveModeStations(
                        $user,
                        $mode,
                        self::normalizeStations($r->work_allowed_stations ?? null)
                    );

                    if ($resolved === null) {
                        return self::$workMemo[$memoKey] = [
                            'explicit' => true,
                            'stations' => null,
                            'read_only' => false,
                            'source' => 'role',
                            'mode' => self::MODE_ALL,
                        ];
                    }

                    foreach ($resolved as $code) {
                        if ($code !== '__NO_STATION__') {
                            $union[$code] = $code;
                        }
                    }
                }

                $finalStations = $union !== [] ? array_values($union) : [];

                return self::$workMemo[$memoKey] = [
                    'explicit' => true,
                    'stations' => $finalStations,
                    'read_only' => $finalStations === [],
                    'source' => 'role',
                    'mode' => $primaryMode,
                ];
            }
        }

        return self::$workMemo[$memoKey] = [
            'explicit' => false,
            'stations' => null,
            'read_only' => false,
            'source' => 'view_scope',
            'mode' => null,
        ];
    }

    /**
     * Whether explicit User/Role scope grants unrestricted All Stations view access.
     */
    public static function isExplicitAllStations(?User $user): bool
    {
        $resolved = self::resolveExplicitScope($user);

        return $resolved['explicit'] && $resolved['stations'] === null;
    }

    /**
     * Whether the user is explicitly locked to Read-Only via work_sta_scope_mode.
     */
    public static function isWorkReadOnly(?User $user): bool
    {
        $work = self::resolveExplicitWorkScope($user);

        return $work['explicit'] && $work['read_only'];
    }

    /**
     * Resolve station list for a specific scope mode on a user.
     *
     * @param  array<int, string>  $customStations
     * @return array<int, string>|null
     */
    public static function resolveModeStations(User $user, string $mode, array $customStations = []): ?array
    {
        return match ($mode) {
            self::MODE_ALL => null,
            self::MODE_CUSTOM_STAS => $customStations !== [] ? self::normalizeStations($customStations) : ['__NO_STATION__'],
            self::MODE_KORHUB => self::resolveKorhubStations($user),
            self::MODE_ASSIGNED_STA => self::resolveAssignedStation($user),
            default => null,
        };
    }

    private static function syncMemoWindow(): void
    {
        $reqId = app()->bound('request') ? spl_object_id(request()) : 0;
        if (self::$memoRequestId !== $reqId) {
            self::$memoRequestId = $reqId;
            self::$memo = [];
            self::$workMemo = [];
        }
    }

    /**
     * @return array<int, string>
     */
    private static function resolveAssignedStation(User $user): array
    {
        $userSta = strtoupper(trim((string) ($user->station ?? '')));

        return $userSta !== '' ? [$userSta] : ['__NO_STATION__'];
    }

    /**
     * @return array<int, string>
     */
    private static function resolveKorhubStations(User $user): array
    {
        $korhubs = CbmStation::korhubsForUser($user);
        if ($korhubs === []) {
            $single = $user->resolvedKorhub();
            if (is_string($single) && trim($single) !== '') {
                $korhubs = [trim($single)];
            }
        }

        $stations = [];
        foreach ($korhubs as $kh) {
            $normalizedKh = $kh === RoleHelper::KORHUB_PAINTING ? RoleHelper::KORHUB_7 : $kh;
            foreach (CbmStation::stationsForAreaOrKorhub($normalizedKh) as $code) {
                $clean = strtoupper(trim((string) $code));
                if ($clean !== '') {
                    $stations[$clean] = $clean;
                }
            }
        }

        if ($stations !== []) {
            return array_values($stations);
        }

        return self::resolveAssignedStation($user);
    }

    /**
     * Select options for View / Monitoring station scope on Role and User forms.
     *
     * @return array<string, string>
     */
    public static function modeOptions(bool $forUser = false): array
    {
        return [
            self::MODE_DEFAULT => $forUser ? 'Ikuti pengaturan Role (Default)' : 'Default sistem',
            self::MODE_ALL => 'Semua Station (All Stations)',
            self::MODE_ASSIGNED_STA => 'Sesuai Station User',
            self::MODE_KORHUB => 'Sesuai Wilayah Korhub',
            self::MODE_CUSTOM_STAS => 'Station Tertentu (Multi-STA)',
        ];
    }

    /**
     * Select options for Work / Write station scope on Role and User forms.
     *
     * @return array<string, string>
     */
    public static function workModeOptions(bool $forUser = false): array
    {
        return [
            self::MODE_DEFAULT => $forUser ? 'Ikuti Scope Lihat / Role (Default)' : 'Ikuti Scope Lihat (Default)',
            self::MODE_ALL => 'Semua Station (All Stations)',
            self::MODE_ASSIGNED_STA => 'Sesuai Station User',
            self::MODE_KORHUB => 'Sesuai Wilayah Korhub',
            self::MODE_CUSTOM_STAS => 'Station Tertentu (Multi-STA)',
            self::MODE_READ_ONLY => 'Hanya Lihat (Read-Only semua STA)',
        ];
    }

    /**
     * Badge metadata describing a Role's configured or default View & Work station scopes.
     *
     * @return array{label: string, tone: string, work_label: ?string, work_tone: ?string}
     */
    public static function describeRoleScope(Role $role): array
    {
        if ($role->name === RoleHelper::SUPER_ADMIN) {
            return ['label' => 'Semua Station', 'tone' => 'all', 'work_label' => null, 'work_tone' => null];
        }

        $workLabel = null;
        $workTone = null;
        if (SchemaCache::hasColumn('roles', 'work_sta_scope_mode')) {
            $wMode = trim((string) ($role->work_sta_scope_mode ?? ''));
            if ($wMode === self::MODE_READ_ONLY) {
                $workLabel = 'Kerja: Read-Only';
                $workTone = 'readonly';
            } elseif ($wMode === self::MODE_ALL) {
                $workLabel = 'Kerja: Semua STA';
                $workTone = 'all';
            } elseif ($wMode === self::MODE_ASSIGNED_STA) {
                $workLabel = 'Kerja: STA User';
                $workTone = 'single';
            } elseif ($wMode === self::MODE_KORHUB) {
                $workLabel = 'Kerja: Korhub';
                $workTone = 'korhub';
            } elseif ($wMode === self::MODE_CUSTOM_STAS) {
                $wCodes = self::normalizeStations($role->work_allowed_stations ?? null);
                $workLabel = $wCodes !== [] ? 'Kerja: '.implode(', ', $wCodes) : 'Kerja: Belum dipilih';
                $workTone = 'custom';
            }
        }

        $mode = SchemaCache::hasColumn('roles', 'sta_scope_mode')
            ? trim((string) ($role->sta_scope_mode ?? ''))
            : '';

        if ($mode === self::MODE_ALL) {
            return ['label' => 'Semua Station', 'tone' => 'all', 'work_label' => $workLabel, 'work_tone' => $workTone];
        }
        if ($mode === self::MODE_ASSIGNED_STA) {
            return ['label' => 'Sesuai STA User', 'tone' => 'single', 'work_label' => $workLabel, 'work_tone' => $workTone];
        }
        if ($mode === self::MODE_KORHUB) {
            return ['label' => 'Sesuai Korhub', 'tone' => 'korhub', 'work_label' => $workLabel, 'work_tone' => $workTone];
        }
        if ($mode === self::MODE_CUSTOM_STAS) {
            $codes = self::normalizeStations($role->allowed_stations ?? null);

            return [
                'label' => $codes !== [] ? 'STA: '.implode(', ', $codes) : 'Belum dipilih',
                'tone' => 'custom',
                'work_label' => $workLabel,
                'work_tone' => $workTone,
            ];
        }

        // Check active RoleTier if present
        if (SchemaCache::hasTable('role_tiers')) {
            $tier = RoleTier::query()->where('role_id', $role->id)->where('is_active', true)->first();
            if ($tier) {
                $base = match ($tier->sta_scope_mode) {
                    RoleTier::SCOPE_ALL => ['label' => 'Semua Station (Tier)', 'tone' => 'all'],
                    RoleTier::SCOPE_CUSTOM_STAS => [
                        'label' => 'STA: '.implode(', ', self::normalizeStations($tier->allowed_stations)).' (Tier)',
                        'tone' => 'custom',
                    ],
                    default => ['label' => 'Sesuai STA User (Tier)', 'tone' => 'single'],
                };

                return [...$base, 'work_label' => $workLabel, 'work_tone' => $workTone];
            }
        }

        if (in_array($role->name, RoleHelper::GENERAL_SCOPE_ROLES, true)
            || in_array($role->name, RoleHelper::NATIONAL_ADMIN_ROLES, true)
            || $role->name === RoleHelper::PIC_CBM_DEVELOPMENT
            || in_array($role->name, RoleHelper::ALL_PIC, true)
            || $role->name === RoleHelper::PIC_CBM) {
            return ['label' => 'Semua Station (Default)', 'tone' => 'default', 'work_label' => $workLabel, 'work_tone' => $workTone];
        }

        if ($role->name === RoleHelper::ADMIN_CGK) {
            return ['label' => 'CGK saja (Default)', 'tone' => 'single', 'work_label' => $workLabel, 'work_tone' => $workTone];
        }

        if (in_array($role->name, RoleHelper::KORHUB_ROLES, true)
            || in_array($role->name, [RoleHelper::PIC_OUT_STA_A, RoleHelper::PIC_OUT_STA_B], true)) {
            return ['label' => 'Sesuai Korhub (Default)', 'tone' => 'korhub', 'work_label' => $workLabel, 'work_tone' => $workTone];
        }

        if (in_array($role->name, RoleHelper::LEADER_ROLES, true) || $role->name === RoleHelper::STOKER_AIEC) {
            return ['label' => 'Sesuai STA User (Default)', 'tone' => 'single', 'work_label' => $workLabel, 'work_tone' => $workTone];
        }

        return ['label' => 'Sesuai STA User (Default)', 'tone' => 'default', 'work_label' => $workLabel, 'work_tone' => $workTone];
    }

    /**
     * Badge metadata describing a User's effective View & Work station scopes in User Management.
     *
     * @return array{label: string, detail: string, tone: string, work_label: ?string, work_detail: ?string, work_tone: ?string}
     */
    public static function describeUserEffectiveScope(User $user): array
    {
        $explicit = self::resolveExplicitScope($user);
        $sourceLabel = match ($explicit['source']) {
            'super_admin' => 'Super Admin',
            'user' => 'Override User',
            'role' => 'Role',
            default => 'Default',
        };

        $stations = $explicit['explicit']
            ? $explicit['stations']
            : CbmStation::stationsForUser($user);

        if ($stations === null) {
            $viewLabel = 'Lihat: Semua Station';
            $viewTone = 'all';
        } elseif ($stations === ['__NO_STATION__'] || $stations === []) {
            $viewLabel = 'Lihat: Belum ada STA';
            $viewTone = 'single';
        } else {
            $display = count($stations) <= 4
                ? implode(', ', $stations)
                : implode(', ', array_slice($stations, 0, 3)).' +'.(count($stations) - 3);
            $viewLabel = 'Lihat: '.$display;
            $viewTone = count($stations) > 1 ? 'custom' : 'single';
        }

        $work = self::resolveExplicitWorkScope($user);
        $workLabel = null;
        $workDetail = null;
        $workTone = null;

        if ($work['explicit'] && $work['source'] !== 'super_admin') {
            $workDetail = $work['source'] === 'user' ? 'Override User' : 'Role';
            if ($work['read_only']) {
                $workLabel = 'Kerja: Read-Only';
                $workTone = 'readonly';
            } elseif ($work['stations'] === null) {
                $workLabel = 'Kerja: Semua Station';
                $workTone = 'all';
            } elseif ($work['stations'] === ['__NO_STATION__'] || $work['stations'] === []) {
                $workLabel = 'Kerja: Belum ada STA';
                $workTone = 'single';
            } else {
                $wDisplay = count($work['stations']) <= 4
                    ? implode(', ', $work['stations'])
                    : implode(', ', array_slice($work['stations'], 0, 3)).' +'.(count($work['stations']) - 3);
                $workLabel = 'Kerja: '.$wDisplay;
                $workTone = count($work['stations']) > 1 ? 'custom' : 'single';
            }
        }

        return [
            'label' => $viewLabel,
            'detail' => $sourceLabel,
            'tone' => $viewTone,
            'work_label' => $workLabel,
            'work_detail' => $workDetail,
            'work_tone' => $workTone,
        ];
    }
}
