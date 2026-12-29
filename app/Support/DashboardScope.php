<?php

namespace App\Support;

use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Models\User;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\Auth\StationScopeService;

/**
 * What the dashboard shows a user: which stations, which modules and which periods.
 * Division leads (the five PICs and the COD desk) follow the work of their division across all stations; the modules
 * are the ones their division actually runs, so a Painting PIC does not get a WO board and the AIEC PIC does not get
 * DJA. Every role may look at the daily, weekly and monthly view.
 */
class DashboardScope
{
    private const ALL_PERIODS = ['daily', 'weekly', 'monthly'];

    /** @var array<string, self> */
    private static array $memo = [];

    private static ?int $memoRequestId = null;

    public static function flushCache(): void
    {
        self::$memo = [];
        self::$memoRequestId = null;
        StationScopeService::flushCache();
    }

    public function __construct(
        public ?array $stations,   // null = semua station
        public array $modules,     // modul yang boleh tampil
        public array $periods,     // periode yang boleh dipilih
    ) {}

    public static function for(User $user): self
    {
        $reqId = app()->bound('request') ? spl_object_id(request()) : 0;
        if (self::$memoRequestId !== $reqId) {
            self::$memoRequestId = $reqId;
            self::$memo = [];
        }

        $roles = $user->relationLoaded('roles') ? $user->roles : $user->roles()->get();
        $rolesSig = $roles->map(static function ($r): string {
            $rMode = (string) ($r->sta_scope_mode ?? '');
            $rSta = is_array($r->allowed_stations)
                ? implode(',', $r->allowed_stations)
                : (string) ($r->allowed_stations ?? '');
            $rwMode = (string) ($r->work_sta_scope_mode ?? '');
            $rwSta = is_array($r->work_allowed_stations)
                ? implode(',', $r->work_allowed_stations)
                : (string) ($r->work_allowed_stations ?? '');

            return $r->id.':'.$rMode.':'.$rSta.':'.$rwMode.':'.$rwSta;
        })->sort()->implode(';');
        $userAllowedSig = is_array($user->allowed_stations)
            ? implode(',', $user->allowed_stations)
            : (string) ($user->allowed_stations ?? '');
        $userWorkAllowedSig = is_array($user->work_allowed_stations)
            ? implode(',', $user->work_allowed_stations)
            : (string) ($user->work_allowed_stations ?? '');
        $memoKey = implode('|', [
            (string) $user->id,
            (string) ($user->station ?? ''),
            (string) ($user->korhub ?? ''),
            (string) ($user->supervisor_id ?? ''),
            (string) ($user->sta_scope_mode ?? ''),
            $userAllowedSig,
            (string) ($user->work_sta_scope_mode ?? ''),
            $userWorkAllowedSig,
            $rolesSig,
        ]);

        if (isset(self::$memo[$memoKey])) {
            return self::$memo[$memoKey];
        }

        return self::$memo[$memoKey] = self::resolve($user);
    }

    private static function resolve(User $user): self
    {
        $allModules = ['dja', 'unplanned', 'cml', 'ict', 'ac', 'ims', 'nsrdi', 'kpi'];

        // 0. Explicit User or Role station access scope override
        $explicit = StationScopeService::resolveExplicitScope($user);
        if ($explicit['explicit']) {
            [$modules, $periods] = self::resolveModulesAndPeriodsForUser($user, $allModules, $explicit['mode']);

            return new self($explicit['stations'], $modules, $periods);
        }

        // 1. General / National Oversight (All Stations + Filter per KORHUB)
        if ($user->hasAnyRole(RoleHelper::GENERAL_SCOPE_ROLES)) {
            return new self(null, $allModules, self::ALL_PERIODS);
        }

        // 1b. Master-Data Multi-Tier View-Only RBAC & STA Scope (R9)
        $tierScope = RbacTierService::stationScopeFor($user);
        if ($tierScope['has_tier']) {
            return new self($tierScope['stations'], $allModules, self::ALL_PERIODS);
        }

        // 1c. Single-station Leaders (Leader CBM / Leader AIEC) with minimal operational scope
        if (RoleHelper::isSingleStationLeader($user)) {
            $leaderStations = CbmStation::stationsForUser($user);
            $leaderModules = $user->hasRole(RoleHelper::LEADER_AIEC)
                ? ['ac', 'ims']
                : ['dja', 'unplanned', 'cml', 'ims'];

            return new self($leaderStations, $leaderModules, ['daily']);
        }

        // 2. Official KORHUB roles (scoped strictly to their Korhub's stations, even on dual-role with Development & General)
        $korhubs = CbmStation::korhubsForUser($user);
        if (! empty($korhubs)) {
            $stations = CbmStation::stationsForUser($user);
            $onlyPainting = count($korhubs) === 1 && $korhubs[0] === RoleHelper::KORHUB_PAINTING;
            $modules = $onlyPainting
                ? ['nsrdi', 'unplanned', 'ims', 'kpi']
                : $allModules;

            return new self($stations, $modules, self::ALL_PERIODS);
        }

        $picKorhubStations = null;
        if ($user->hasAnyRole(array_unique([...RoleHelper::ALL_PIC, ...RoleHelper::CBM_PIC_ROLES])) && (filled($user->korhub ?? null) || $user->supervisor_id !== null)) {
            $resolvedSta = CbmStation::stationsForUser($user);
            if ($resolvedSta !== null) {
                $picKorhubStations = $resolvedSta;
            }
        }

        return match (true) {
            $user->hasRole(RoleHelper::PIC_CBM_DEVELOPMENT) => new self(null, $allModules, self::ALL_PERIODS),
            $user->hasRole(RoleHelper::ADMIN_CGK) => new self(['CGK'], $allModules, self::ALL_PERIODS),
            $user->hasRole(RoleHelper::PIC_CBM) => new self($picKorhubStations, $allModules, self::ALL_PERIODS),
            $user->hasAnyRole([RoleHelper::PIC_OUT_STA_A, RoleHelper::PIC_OUT_STA_B]) => new self(
                CbmStation::stationsForUser($user),
                $allModules,
                self::ALL_PERIODS
            ),
            $user->hasRole(RoleHelper::PIC_PAINTING) => new self($picKorhubStations, ['nsrdi', 'unplanned', 'ims', 'kpi'], self::ALL_PERIODS),
            $user->hasRole(RoleHelper::PIC_AIEC) => new self($picKorhubStations, ['ac', 'ims', 'kpi'], self::ALL_PERIODS),
            $user->hasRole(RoleHelper::PIC_SUPPORTING) => new self($picKorhubStations, ['ims', 'ac', 'kpi'], self::ALL_PERIODS),
            $user->hasRole(RoleHelper::PIC_FINISHING) => new self($picKorhubStations, ['ims', 'kpi'], self::ALL_PERIODS),
            $user->hasRole(RoleHelper::DEPUTY) => new self(null, $allModules, self::ALL_PERIODS),
            $user->hasRole(RoleHelper::ADMIN_ICT) => new self(null, ['ict', 'kpi'], self::ALL_PERIODS),
            $user->hasRole(RoleHelper::ADMIN_HC) => new self(null, ['kpi'], self::ALL_PERIODS),
            $user->hasRole(RoleHelper::ADMIN_DOCUMENT) => new self(null, ['kpi'], self::ALL_PERIODS),
            $user->hasRole(RoleHelper::ADMIN_AIEC) => new self(null, ['ac', 'ims', 'kpi'], self::ALL_PERIODS),
            ModulePermissionService::hasGranularMatrix($user) => new self(
                $user->station ? [strtoupper(trim((string) $user->station))] : null,
                $allModules,
                self::ALL_PERIODS
            ),
            default => new self($user->station ? [strtoupper(trim((string) $user->station))] : null, ['dja', 'unplanned', 'ac'], ['daily']),
        };
    }

    /**
     * Resolve dashboard modules and periods for users with an explicit station scope override.
     *
     * @param  array<int, string>  $allModules
     * @return array{0: array<int, string>, 1: array<int, string>}
     */
    private static function resolveModulesAndPeriodsForUser(User $user, array $allModules, ?string $explicitMode): array
    {
        if (
            $user->hasRole(RoleHelper::SUPER_ADMIN)
            || $user->hasAnyRole(RoleHelper::GENERAL_SCOPE_ROLES)
            || $user->hasAnyRole([RoleHelper::ADMIN_CGK, RoleHelper::DEPUTY, RoleHelper::PIC_CBM_DEVELOPMENT, RoleHelper::PIC_CBM])
        ) {
            return [$allModules, self::ALL_PERIODS];
        }

        if (RoleHelper::isSingleStationLeader($user)) {
            $leaderModules = $user->hasRole(RoleHelper::LEADER_AIEC)
                ? ['ac', 'ims']
                : ['dja', 'unplanned', 'cml', 'ims'];
            $periods = in_array($explicitMode, [StationScopeService::MODE_ALL, StationScopeService::MODE_CUSTOM_STAS, StationScopeService::MODE_KORHUB], true)
                ? self::ALL_PERIODS
                : ['daily'];

            return [$leaderModules, $periods];
        }

        $roleNames = $user->getRoleNames()->values()->all();
        if (count($roleNames) === 1) {
            return match ($roleNames[0]) {
                RoleHelper::PIC_PAINTING, RoleHelper::KORHUB_PAINTING => [['nsrdi', 'unplanned', 'ims', 'kpi'], self::ALL_PERIODS],
                RoleHelper::PIC_AIEC, RoleHelper::ADMIN_AIEC => [['ac', 'ims', 'kpi'], self::ALL_PERIODS],
                RoleHelper::PIC_SUPPORTING => [['ims', 'ac', 'kpi'], self::ALL_PERIODS],
                RoleHelper::PIC_FINISHING => [['ims', 'kpi'], self::ALL_PERIODS],
                RoleHelper::ADMIN_ICT => [['ict', 'kpi'], self::ALL_PERIODS],
                RoleHelper::ADMIN_HC, RoleHelper::ADMIN_DOCUMENT => [['kpi'], self::ALL_PERIODS],
                default => [$allModules, self::ALL_PERIODS],
            };
        }

        return [$allModules, self::ALL_PERIODS];
    }
}
