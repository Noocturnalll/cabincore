<?php

namespace App\Models;

use App\Helpers\RoleHelper;
use App\Services\Auth\RbacTierService;
use App\Support\DashboardScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

#[Fillable(['station_code', 'station_name', 'area', 'pic_role', 'pic_user_id', 'status', 'notes'])]
class CbmStation extends Model
{
    use SoftDeletes;

    public const AREA_BASE = 'Base (CGK)';

    public const AREA_OUT_A = 'Out Sta A';

    public const AREA_OUT_B = 'Out Sta B';

    public const AREAS = [
        self::AREA_BASE,
        self::AREA_OUT_A,
        self::AREA_OUT_B,
    ];

    public function picUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'station_code', 'kode');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Aktif');
    }

    /**
     * Get the list of Korhub names assigned to a user (via Spatie roles or ToolPicAssignment).
     *
     * @return array<int, string>
     */
    public static function korhubsForUser(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $roleKorhubs = array_values(array_intersect(
            $user->getRoleNames()->all(),
            RoleHelper::KORHUB_ROLES
        ));

        if (! empty($roleKorhubs)) {
            return $roleKorhubs;
        }

        if (Schema::hasTable('tool_pic_assignments')) {
            $hubNames = ToolPicAssignment::query()
                ->where('user_id', $user->id)
                ->where('role_type', ToolPicAssignment::ROLE_KORHUB)
                ->pluck('hub_name')
                ->filter(fn ($h) => is_string($h) && array_key_exists($h, RoleHelper::KORHUB_STATIONS))
                ->unique()
                ->values()
                ->all();

            if (! empty($hubNames)) {
                return $hubNames;
            }
        }

        return [];
    }

    /**
     * Resolve the Korhub name for a given 3-letter station code.
     */
    public static function korhubForStation(?string $station): ?string
    {
        $code = strtoupper(trim((string) $station));
        if ($code === '') {
            return null;
        }

        foreach (RoleHelper::KORHUB_STATIONS as $korhub => $stations) {
            if (in_array($code, $stations, true)) {
                return $korhub;
            }
        }

        return null;
    }

    /**
     * Return station codes belonging to a specific KORHUB or legacy Area.
     *
     * @return array<int, string>
     */
    public static function stationsForAreaOrKorhub(string $areaOrKorhub): array
    {
        if (array_key_exists($areaOrKorhub, RoleHelper::KORHUB_STATIONS)) {
            return RoleHelper::KORHUB_STATIONS[$areaOrKorhub];
        }

        return static::query()
            ->where('area', $areaOrKorhub)
            ->where('status', 'Aktif')
            ->pluck('station_code')
            ->map(fn ($s) => strtoupper(trim($s)))
            ->all();
    }

    /**
     * Determine which station codes a user has authority to monitor.
     * Returns null if the user is authorized to view all national stations.
     * Returns an array of uppercase station codes if scoped to specific stations, Korhub, or area.
     *
     * @return array<int, string>|null
     */
    public static function stationsForUser(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        // Super Admin, Manager, Pembina, PIC CBM Production, and COD desk have national (General) oversight
        if ($user->hasAnyRole(RoleHelper::GENERAL_SCOPE_ROLES)) {
            return null;
        }

        // Master-Data RBAC Tier STA Scope (R9)
        $tierScope = RbacTierService::stationScopeFor($user);
        if ($tierScope['has_tier']) {
            return $tierScope['stations'];
        }

        // 0. Check Official KORHUB Role(s) or KORHUB assignment (takes precedence even on dual-role with Development)
        $korhubs = static::korhubsForUser($user);
        if (! empty($korhubs)) {
            $korhubStations = [];
            foreach ($korhubs as $kh) {
                $korhubStations = array_merge($korhubStations, RoleHelper::KORHUB_STATIONS[$kh] ?? []);
            }

            if (! empty($korhubStations)) {
                return array_values(array_unique($korhubStations));
            }
        }

        // 1. If user is explicitly assigned as pic_user_id on specific station(s)
        $assignedStations = static::query()
            ->where('status', 'Aktif')
            ->where('pic_user_id', $user->id)
            ->pluck('station_code')
            ->map(fn ($s) => strtoupper(trim($s)))
            ->all();

        // 2. Check CBM PIC Area Roles
        $roleStations = [];
        if ($user->hasRole(RoleHelper::PIC_OUT_STA_A)) {
            $roleStations = static::query()
                ->where('status', 'Aktif')
                ->where('area', self::AREA_OUT_A)
                ->pluck('station_code')
                ->map(fn ($s) => strtoupper(trim($s)))
                ->all();
        } elseif ($user->hasRole(RoleHelper::PIC_OUT_STA_B)) {
            $roleStations = static::query()
                ->where('status', 'Aktif')
                ->where('area', self::AREA_OUT_B)
                ->pluck('station_code')
                ->map(fn ($s) => strtoupper(trim($s)))
                ->all();
        }

        $merged = array_values(array_unique(array_merge($assignedStations, $roleStations)));
        if (! empty($merged)) {
            return $merged;
        }

        // 3. Fallback to user station if set
        if (! empty($user->station)) {
            $userSta = strtoupper(trim($user->station));
            // Check if this station is part of an area
            $area = static::query()->where('station_code', $userSta)->value('area');
            if ($area && ($user->hasRole(RoleHelper::PIC_OUT_STA_A) || $user->hasRole(RoleHelper::PIC_OUT_STA_B))) {
                return static::query()->where('area', $area)->where('status', 'Aktif')->pluck('station_code')->all();
            }

            return [$userSta];
        }

        return null;
    }

    /**
     * Operational station scope for the given user (used by operational logs, pivots, and Executive reports).
     * Returns null when the user has national/general operational visibility.
     *
     * @return array<int, string>|null
     */
    public static function operationalStationsForUser(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        $stations = DashboardScope::for($user)->stations;
        if ($stations === null) {
            return null;
        }

        return array_values(array_unique(array_filter(array_map(
            static fn ($s): string => strtoupper(trim((string) $s)),
            $stations
        ))));
    }

    /**
     * Apply the user's operational station boundary directly onto an Eloquent/Query builder.
     *
     * @param  string|array<int, string>  $columns  Single station column or fallback columns in priority order (e.g. ['act_station', 'plan_station']).
     */
    public static function applyOperationalStationScope($query, ?User $user, string|array $columns = 'station', bool $includeDjaFallback = false): void
    {
        $stations = static::operationalStationsForUser($user);
        if ($stations === null) {
            return;
        }

        if ($stations === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $placeholders = implode(', ', array_fill(0, count($stations), '?'));

        if (is_array($columns)) {
            $parts = array_map(static fn (string $c): string => "NULLIF(TRIM({$c}), '')", $columns);
            $expr = 'UPPER(COALESCE('.implode(', ', $parts).", ''))";

            if ($includeDjaFallback) {
                $query->where(function ($q) use ($expr, $placeholders, $stations): void {
                    $q->whereRaw("{$expr} IN ({$placeholders})", $stations)
                        ->orWhere(function ($fallback) use ($expr, $placeholders, $stations): void {
                            $fallback->whereRaw("{$expr} = ''")
                                ->whereHas('dailyJobAssignment', fn ($d) => $d->whereRaw("UPPER(TRIM(COALESCE(station, ''))) IN ({$placeholders})", $stations));
                        });
                });

                return;
            }

            $query->whereRaw("{$expr} IN ({$placeholders})", $stations);

            return;
        }

        $query->whereRaw("UPPER(TRIM(COALESCE({$columns}, ''))) IN ({$placeholders})", $stations);
    }

    /**
     * Station scope for HR / Employee Database & Workforce / Roster modules.
     * Grants national (null) visibility to HR/Development approvers and General leadership,
     * including dual-role users holding PIC CBM Development & General + KORHUB X.
     * Regular Korhub users are strictly bounded to their Korhub's station list even if users.station is empty.
     *
     * @return array<int, string>|null
     */
    public static function hrStationsForUser(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        // Master-Data RBAC Tier STA Scope takes precedence for view-only/tiered users (R9)
        $tierScope = RbacTierService::stationScopeFor($user);
        if ($tierScope['has_tier']) {
            return $tierScope['stations'];
        }

        if (
            $user->hasAnyRole(RoleHelper::GENERAL_SCOPE_ROLES)
            || $user->canAny(['hr.view_all', 'workforce.approve', 'registry.view_all'])
        ) {
            return null;
        }

        $korhubs = static::korhubsForUser($user);
        if (! empty($korhubs)) {
            return static::stationsForUser($user);
        }

        if ($user->hasAnyRole([RoleHelper::PIC_OUT_STA_A, RoleHelper::PIC_OUT_STA_B])) {
            return static::stationsForUser($user);
        }

        if ($user->hasRole(RoleHelper::ADMIN_CGK)) {
            return ['CGK'];
        }

        if (! empty($user->station)) {
            return [strtoupper(trim((string) $user->station))];
        }

        return null;
    }

    /**
     * Get all active CBM stations grouped by area.
     *
     * @return array<string, array<int, array{code: string, name: string}>>
     */
    public static function getGroupedByArea(): array
    {
        $grouped = [];
        foreach (self::AREAS as $area) {
            $grouped[$area] = [];
        }

        $records = static::query()->where('status', 'Aktif')->orderBy('station_code')->get();
        foreach ($records as $r) {
            $areaKey = in_array($r->area, self::AREAS, true) ? $r->area : self::AREA_OUT_B;
            $grouped[$areaKey][] = [
                'code' => strtoupper($r->station_code),
                'name' => $r->station_name,
            ];
        }

        return $grouped;
    }
}
