<?php

namespace App\Support;

use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Models\User;
use App\Services\Auth\RbacTierService;

/**
 * What the dashboard shows a user: which stations, which modules and which periods.
 * Division leads (the five PICs and the COD desk) follow the work of their division across all stations; the modules
 * are the ones their division actually runs, so a Painting PIC does not get a WO board and the AIEC PIC does not get
 * DJA. Every role may look at the daily, weekly and monthly view.
 */
class DashboardScope
{
    private const ALL_PERIODS = ['daily', 'weekly', 'monthly'];

    public function __construct(
        public ?array $stations,   // null = semua station
        public array $modules,     // modul yang boleh tampil
        public array $periods,     // periode yang boleh dipilih
    ) {}

    public static function for(User $user): self
    {
        $allModules = ['dja', 'unplanned', 'cml', 'ict', 'ac', 'ims', 'nsrdi', 'kpi'];

        // 1. General / National Oversight (All Stations + Filter per KORHUB)
        if ($user->hasAnyRole(RoleHelper::GENERAL_SCOPE_ROLES)) {
            return new self(null, $allModules, self::ALL_PERIODS);
        }

        // 1b. Master-Data Multi-Tier View-Only RBAC & STA Scope (R9)
        $tierScope = RbacTierService::stationScopeFor($user);
        if ($tierScope['has_tier']) {
            return new self($tierScope['stations'], $allModules, self::ALL_PERIODS);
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

        return match (true) {
            $user->hasRole(RoleHelper::PIC_CBM_DEVELOPMENT) => new self(null, $allModules, self::ALL_PERIODS),
            $user->hasRole(RoleHelper::ADMIN_CGK) => new self(['CGK'], $allModules, self::ALL_PERIODS),
            $user->hasRole(RoleHelper::PIC_CBM) => new self(null, $allModules, self::ALL_PERIODS),
            $user->hasAnyRole([RoleHelper::PIC_OUT_STA_A, RoleHelper::PIC_OUT_STA_B]) => new self(
                CbmStation::stationsForUser($user),
                $allModules,
                self::ALL_PERIODS
            ),
            $user->hasRole(RoleHelper::PIC_PAINTING) => new self(null, ['nsrdi', 'unplanned', 'ims', 'kpi'], self::ALL_PERIODS),
            $user->hasRole(RoleHelper::PIC_AIEC) => new self(null, ['ac', 'ims', 'kpi'], self::ALL_PERIODS),
            $user->hasRole(RoleHelper::PIC_SUPPORTING) => new self(null, ['ims', 'ac', 'kpi'], self::ALL_PERIODS),
            $user->hasRole(RoleHelper::PIC_FINISHING) => new self(null, ['ims', 'kpi'], self::ALL_PERIODS),
            $user->hasRole(RoleHelper::DEPUTY) => new self(null, $allModules, self::ALL_PERIODS),
            $user->hasRole(RoleHelper::ADMIN_ICT) => new self(null, ['ict', 'kpi'], self::ALL_PERIODS),
            $user->hasRole(RoleHelper::ADMIN_HC) => new self(null, ['kpi'], self::ALL_PERIODS),
            $user->hasRole(RoleHelper::ADMIN_DOCUMENT) => new self(null, ['kpi'], self::ALL_PERIODS),
            $user->hasRole(RoleHelper::ADMIN_AIEC) => new self(null, ['ac', 'ims', 'kpi'], self::ALL_PERIODS),
            default => new self($user->station ? [$user->station] : null, ['dja', 'unplanned', 'ac'], ['daily']),
        };
    }
}
