<?php

namespace App\Models;

use App\Helpers\RoleHelper;
use App\Services\Auth\RbacTierService;
use App\Services\Auth\StationScopeService;
use App\Support\DashboardScope;
use App\Support\SchemaCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

#[Fillable(['station_code', 'station_name', 'area', 'korhub', 'is_painting_hub', 'has_cbm', 'has_aiec', 'pic_role', 'pic_user_id', 'status', 'notes'])]
class CbmStation extends Model
{
    use SoftDeletes;

    private const CACHE_KEY_KORHUB = 'master.cbm_stations.korhub.v2';

    /** @var array<string, array<int, string>>|null */
    private static ?array $memoryKorhubMap = null;

    private static ?int $memoryKorhubRequestId = null;

    protected function casts(): array
    {
        return [
            'is_painting_hub' => 'boolean',
            'has_cbm' => 'boolean',
            'has_aiec' => 'boolean',
        ];
    }

    public const AREAS = [
        RoleHelper::KORHUB_1,
        RoleHelper::KORHUB_2,
        RoleHelper::KORHUB_3,
        RoleHelper::KORHUB_4,
        RoleHelper::KORHUB_5,
        RoleHelper::KORHUB_6,
        RoleHelper::KORHUB_7,
    ];

    /** @deprecated Legacy area constants kept solely for backward DB compatibility; UI and reports use KORHUB 1–7. */
    public const AREA_BASE = RoleHelper::KORHUB_1;

    public const AREA_OUT_A = RoleHelper::KORHUB_2;

    public const AREA_OUT_B = RoleHelper::KORHUB_3;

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
            return array_values(array_unique(array_map(
                static fn (string $r): string => $r === RoleHelper::KORHUB_PAINTING ? RoleHelper::KORHUB_7 : $r,
                $roleKorhubs
            )));
        }

        if (SchemaCache::hasTable('tool_pic_assignments')) {
            $hubNames = ToolPicAssignment::query()
                ->where('user_id', $user->id)
                ->where('role_type', ToolPicAssignment::ROLE_KORHUB)
                ->pluck('hub_name')
                ->filter(fn ($h) => is_string($h) && array_key_exists($h, RoleHelper::KORHUB_STATIONS))
                ->map(static fn (string $h): string => $h === RoleHelper::KORHUB_PAINTING ? RoleHelper::KORHUB_7 : $h)
                ->unique()
                ->values()
                ->all();

            if (! empty($hubNames)) {
                return $hubNames;
            }
        }

        return [];
    }

    public static function flushCache(): void
    {
        self::$memoryKorhubMap = null;
        self::$memoryKorhubRequestId = null;
        Cache::forget(self::CACHE_KEY_KORHUB);
    }

    /**
     * Dynamic Korhub => [station_code, ...] map backed by cbm_stations.korhub,
     * merging with RoleHelper::KORHUB_STATIONS defaults so legacy/painting roles always resolve.
     *
     * @return array<string, array<int, string>>
     */
    public static function korhubStationMap(): array
    {
        if (! SchemaCache::hasTable('cbm_stations') || ! SchemaCache::hasColumn('cbm_stations', 'korhub')) {
            return RoleHelper::KORHUB_STATIONS;
        }

        $reqId = app()->bound('request') ? spl_object_id(request()) : 0;
        if (self::$memoryKorhubRequestId === $reqId && self::$memoryKorhubMap !== null) {
            return self::$memoryKorhubMap;
        }

        self::$memoryKorhubRequestId = $reqId;
        self::$memoryKorhubMap = Cache::remember(self::CACHE_KEY_KORHUB, 300, function (): array {
            $hasPaintingCol = SchemaCache::hasColumn('cbm_stations', 'is_painting_hub');
            $cols = $hasPaintingCol ? ['station_code', 'korhub', 'is_painting_hub'] : ['station_code', 'korhub'];

            $rows = static::query()
                ->where('status', 'Aktif')
                ->get($cols);

            $assignedRows = $rows->filter(fn ($r) => filled($r->korhub));
            if ($assignedRows->isEmpty()) {
                return RoleHelper::KORHUB_STATIONS;
            }

            $map = [];
            foreach (RoleHelper::KORHUB_ROLES as $roleName) {
                $map[$roleName] = [];
            }

            foreach ($rows as $row) {
                $sta = strtoupper(trim((string) $row->station_code));
                if ($sta === '') {
                    continue;
                }
                $kh = trim((string) ($row->korhub ?? ''));
                if ($kh !== '') {
                    $map[$kh][] = $sta;
                }
                if ($hasPaintingCol && $row->is_painting_hub) {
                    $map[RoleHelper::KORHUB_PAINTING][] = $sta;
                }
            }

            foreach ($map as $kh => $codes) {
                $unique = array_values(array_unique($codes));
                $defaults = RoleHelper::KORHUB_STATIONS[$kh] ?? [];

                if ($unique === [] && $defaults !== []) {
                    $map[$kh] = $defaults;

                    continue;
                }

                if ($defaults !== []) {
                    $defaultIndex = array_flip($defaults);
                    usort($unique, static function (string $a, string $b) use ($defaultIndex): int {
                        $ia = $defaultIndex[$a] ?? PHP_INT_MAX;
                        $ib = $defaultIndex[$b] ?? PHP_INT_MAX;

                        return $ia === $ib ? strcmp($a, $b) : ($ia <=> $ib);
                    });
                }

                $map[$kh] = $unique;
            }

            return array_filter($map, fn ($codes, $kh) => $codes !== [] || array_key_exists($kh, RoleHelper::KORHUB_STATIONS), ARRAY_FILTER_USE_BOTH);
        });

        return self::$memoryKorhubMap;
    }

    /**
     * Default airport display names for the 24 official Korhub stations.
     *
     * @return array<string, string>
     */
    public static function defaultKorhubStationNames(): array
    {
        return [
            'CGK' => 'Soekarno-Hatta International Airport',
            'HLP' => 'Halim Perdanakusuma International Airport',
            'CBN' => 'Cakrabhuwana / Penggung Airport',
            'KNO' => 'Kualanamu International Airport',
            'BTH' => 'Hang Nadim International Airport',
            'PLM' => 'Sultan Mahmud Badaruddin II Airport',
            'PDG' => 'Minangkabau International Airport',
            'PKU' => 'Sultan Syarif Kasim II International Airport',
            'SUB' => 'Juanda International Airport',
            'SRG' => 'Jenderal Ahmad Yani International Airport',
            'SOC' => 'Adi Soemarmo International Airport',
            'YIA' => 'Yogyakarta International Airport',
            'PNK' => 'Supadio International Airport',
            'DPS' => 'I Gusti Ngurah Rai International Airport',
            'LOP' => 'Lombok International Airport',
            'KOE' => 'El Tari Airport',
            'BDJ' => 'Syamsudin Noor International Airport',
            'UPG' => 'Sultan Hasanuddin International Airport',
            'BPN' => 'Sultan Aji Muhammad Sulaiman Sepinggan Airport',
            'MDC' => 'Sam Ratulangi International Airport',
            'AMQ' => 'Pattimura Airport',
            'DMK' => 'Don Mueang International Airport',
            'KUL' => 'Kuala Lumpur International Airport',
            'SZB' => 'Sultan Abdul Aziz Shah Airport',
        ];
    }

    /**
     * Idempotently populate/backfill Master STA (cbm_stations) from RoleHelper::KORHUB_STATIONS.
     * Adds missing official Korhub stations and fills blank korhub/painting flags without overwriting manual edits.
     *
     * @return array{created: int, updated: int}
     */
    public static function syncFromKorhubDefaults(): array
    {
        if (! SchemaCache::hasTable('cbm_stations')) {
            return ['created' => 0, 'updated' => 0];
        }

        $hasKorhubCol = SchemaCache::hasColumn('cbm_stations', 'korhub');
        $hasPaintingCol = SchemaCache::hasColumn('cbm_stations', 'is_painting_hub');

        $airportNames = SchemaCache::hasTable('airports')
            ? Airport::query()->pluck('nama', 'kode')->mapWithKeys(
                static fn ($name, $code): array => [strtoupper(trim((string) $code)) => trim((string) $name)]
            )->all()
            : [];
        $fallbackNames = static::defaultKorhubStationNames();
        $paintingHubs = RoleHelper::KORHUB_STATIONS[RoleHelper::KORHUB_PAINTING] ?? [];
        $hasCbmCol = SchemaCache::hasColumn('cbm_stations', 'has_cbm');
        $hasAiecCol = SchemaCache::hasColumn('cbm_stations', 'has_aiec');
        $aiecStations = SchemaCache::hasTable('aiec_station_capacities')
            ? AiecStationCapacity::query()
                ->whereNotNull('station')
                ->pluck('station')
                ->map(static fn ($s): string => strtoupper(trim((string) $s)))
                ->filter()
                ->unique()
                ->values()
                ->all()
            : [];

        $created = 0;
        $updated = 0;

        foreach (RoleHelper::KORHUB_STATIONS as $korhub => $stations) {
            if ($korhub === RoleHelper::KORHUB_PAINTING) {
                continue;
            }

            foreach ($stations as $rawCode) {
                $code = strtoupper(trim((string) $rawCode));
                if ($code === '') {
                    continue;
                }

                $isPainting = in_array($code, $paintingHubs, true);
                $isAiec = in_array($code, $aiecStations, true);
                $displayName = ($airportNames[$code] ?? '') !== ''
                    ? $airportNames[$code]
                    : ($fallbackNames[$code] ?? $code);
                $picRole = $korhub === RoleHelper::KORHUB_7 ? RoleHelper::PIC_PAINTING : RoleHelper::PIC_CBM;
                $notes = $korhub.' ('.implode(', ', $stations).')'.($isPainting ? ' & KORHUB A/C PAINTING' : '');

                $existing = static::withTrashed()->where('station_code', $code)->first();

                if (! $existing) {
                    $payload = [
                        'station_code' => $code,
                        'station_name' => $displayName,
                        'area' => $korhub,
                        'pic_role' => $picRole,
                        'status' => 'Aktif',
                        'notes' => $notes,
                    ];
                    if ($hasKorhubCol) {
                        $payload['korhub'] = $korhub;
                    }
                    if ($hasPaintingCol) {
                        $payload['is_painting_hub'] = $isPainting;
                    }
                    if ($hasCbmCol) {
                        $payload['has_cbm'] = true;
                    }
                    if ($hasAiecCol) {
                        $payload['has_aiec'] = $isAiec;
                    }

                    static::create($payload);
                    $created++;

                    continue;
                }

                if ($existing->trashed()) {
                    continue;
                }

                $dirty = [];
                if ($hasKorhubCol && blank($existing->korhub)) {
                    $dirty['korhub'] = $korhub;
                }
                if (blank($existing->area)) {
                    $dirty['area'] = $korhub;
                }
                if ($hasPaintingCol && $isPainting && ! $existing->is_painting_hub) {
                    $dirty['is_painting_hub'] = true;
                }
                if (blank($existing->station_name)) {
                    $dirty['station_name'] = $displayName;
                }

                if ($dirty !== []) {
                    $existing->update($dirty);
                    $updated++;
                }
            }
        }

        static::flushCache();

        return ['created' => $created, 'updated' => $updated];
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

        foreach (static::korhubStationMap() as $korhub => $stations) {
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
        $korhubMap = static::korhubStationMap();
        if (array_key_exists($areaOrKorhub, $korhubMap)) {
            return $korhubMap[$areaOrKorhub];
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

        // Explicit User or Role station access scope override takes highest priority
        $explicit = StationScopeService::resolveExplicitScope($user);
        if ($explicit['explicit']) {
            return $explicit['stations'];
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

        // Stoker AIEC accounts stay strictly scoped to their assigned station
        if (RoleHelper::isStokerAiec($user)) {
            $stokerSta = strtoupper(trim((string) ($user->station ?? '')));

            return $stokerSta !== '' ? [$stokerSta] : ['__NO_STATION__'];
        }

        // Leader accounts stay locked to their assigned STA (or explicit multi-STA position such as "MDC - AMQ")
        if (RoleHelper::isSingleStationLeader($user)) {
            $leaderSta = strtoupper(trim((string) ($user->station ?? '')));
            $posName = strtoupper(trim((string) ($user->position?->name ?? '')));

            if ($posName !== '') {
                $knownCodes = static::query()
                    ->where('status', 'Aktif')
                    ->pluck('station_code')
                    ->map(static fn (mixed $s): string => strtoupper(trim((string) $s)))
                    ->filter()
                    ->all();

                $tokens = preg_split('/[\s\/,&\-]+/', $posName) ?: [];
                $matched = array_values(array_unique(array_intersect($tokens, $knownCodes)));
                if (count($matched) >= 2) {
                    if ($leaderSta !== '' && ! in_array($leaderSta, $matched, true)) {
                        array_unshift($matched, $leaderSta);
                    }

                    return $matched;
                }
            }

            return $leaderSta !== '' ? [$leaderSta] : ['__NO_STATION__'];
        }

        // 0. Check Official KORHUB Role(s) or KORHUB assignment (takes precedence even on dual-role with Development)
        $korhubs = static::korhubsForUser($user);
        if (! empty($korhubs)) {
            $korhubMap = static::korhubStationMap();
            $korhubStations = [];
            foreach ($korhubs as $kh) {
                $korhubStations = array_merge($korhubStations, $korhubMap[$kh] ?? RoleHelper::KORHUB_STATIONS[$kh] ?? []);
            }

            if (! empty($korhubStations)) {
                return array_values(array_unique($korhubStations));
            }
        }

        // 0b. Division PICs bound to a Korhub (directly via user.korhub or supervisor chain) see all STAs under that Korhub
        if ($user->hasAnyRole(array_unique([...RoleHelper::ALL_PIC, ...RoleHelper::CBM_PIC_ROLES]))) {
            $picKorhub = trim((string) ($user->korhub ?? ''));
            if ($picKorhub === '' && $user->supervisor) {
                $picKorhub = trim((string) ($user->supervisor->korhub ?? ''));
                if ($picKorhub === '') {
                    $supRole = collect($user->supervisor->getRoleNames())
                        ->first(static fn (string $r): bool => in_array($r, RoleHelper::KORHUB_ROLES, true));
                    if (is_string($supRole)) {
                        $picKorhub = $supRole;
                    }
                }
            }
            if ($picKorhub !== '') {
                $picKorhub = $picKorhub === RoleHelper::KORHUB_PAINTING ? RoleHelper::KORHUB_7 : $picKorhub;
                $picStations = static::stationsForAreaOrKorhub($picKorhub);
                if (! empty($picStations)) {
                    return array_values(array_unique($picStations));
                }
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

        // Default Admin CGK remains scoped to CGK unless overridden on Role or User
        if ($user->hasRole(RoleHelper::ADMIN_CGK)) {
            return ['CGK'];
        }

        // National admin roles and unbound division PICs see all stations regardless of base users.station
        if (
            $user->hasAnyRole(RoleHelper::NATIONAL_ADMIN_ROLES)
            || $user->hasRole(RoleHelper::PIC_CBM_DEVELOPMENT)
            || $user->hasAnyRole(array_unique([...RoleHelper::ALL_PIC, RoleHelper::PIC_CBM]))
        ) {
            return null;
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
     * Writable station scope for the given user (used on create/edit/close/delete mutations).
     * Returns null when the user may write at all stations, [] when read-only / no writable STA,
     * or an array of uppercase station codes.
     *
     * @return array<int, string>|null
     */
    public static function writableStationsForUser(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        $work = StationScopeService::resolveExplicitWorkScope($user);
        if ($work['explicit']) {
            if ($work['read_only']) {
                return [];
            }

            if ($work['stations'] === null) {
                return null;
            }

            return array_values(array_unique(array_filter(array_map(
                static fn ($s): string => strtoupper(trim((string) $s)),
                $work['stations']
            ), static fn (string $s): bool => $s !== '' && $s !== '__NO_STATION__')));
        }

        return static::operationalStationsForUser($user);
    }

    /**
     * Determine whether the user is allowed to execute write/mutation actions for the given station.
     */
    public static function canWriteStation(?User $user, ?string $station): bool
    {
        if (! $user || RbacTierService::isViewOnly($user)) {
            return false;
        }

        $writable = static::writableStationsForUser($user);
        if ($writable === null) {
            return true;
        }

        $sta = strtoupper(trim((string) $station));

        return $sta !== '' && in_array($sta, $writable, true);
    }

    /**
     * Abort with 403 when the user is read-only or not permitted to mutate records at the given station.
     */
    public static function authorizeStationWrite(?User $user, ?string $station): void
    {
        RbacTierService::authorizeWrite($user);
        abort_unless(
            static::canWriteStation($user, $station),
            403,
            'Akses pengerjaan Anda tidak mencakup station ini.'
        );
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

        // Explicit User or Role station access scope override takes highest priority
        $explicit = StationScopeService::resolveExplicitScope($user);
        if ($explicit['explicit']) {
            return $explicit['stations'];
        }

        if (
            $user->hasAnyRole(RoleHelper::GENERAL_SCOPE_ROLES)
            || $user->canAny(['hr.view_all', 'workforce.approve', 'registry.view_all'])
        ) {
            return null;
        }

        // Master-Data RBAC Tier STA Scope takes precedence for view-only/tiered users (R9)
        $tierScope = RbacTierService::stationScopeFor($user);
        if ($tierScope['has_tier']) {
            return $tierScope['stations'];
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

        if ($user->hasAnyRole(RoleHelper::NATIONAL_ADMIN_ROLES)) {
            return null;
        }

        if (! empty($user->station)) {
            return [strtoupper(trim((string) $user->station))];
        }

        return null;
    }

    /**
     * Get all active CBM stations grouped by Korhub (KORHUB 1–7, with Painting mapped under KORHUB 7).
     *
     * @return array<string, array<int, array{code: string, name: string}>>
     */
    public static function getGroupedByArea(): array
    {
        $grouped = [];
        foreach (self::AREAS as $korhub) {
            $grouped[$korhub] = [];
        }

        $records = static::query()->where('status', 'Aktif')->orderBy('station_code')->get();
        foreach ($records as $r) {
            $korhubKey = trim((string) ($r->korhub ?? ''));
            if ($korhubKey === '' || $korhubKey === RoleHelper::KORHUB_PAINTING || ! in_array($korhubKey, self::AREAS, true)) {
                $korhubKey = static::korhubForStation($r->station_code) ?? RoleHelper::KORHUB_7;
            }
            if ($korhubKey === RoleHelper::KORHUB_PAINTING) {
                $korhubKey = RoleHelper::KORHUB_7;
            }
            $grouped[$korhubKey][] = [
                'code' => strtoupper($r->station_code),
                'name' => $r->station_name,
            ];
        }

        return $grouped;
    }

    /**
     * Build the dynamic station option list for user & master forms from Master STA (cbm_stations)
     * merged with Master Bandara (airports), without any hardcoded station entries.
     *
     * @return Collection<int, object{kode: string, nama: string, korhub: ?string, inactive: bool}>
     */
    public static function masterStationOptions(?string $includeCode = null): Collection
    {
        $activeStatuses = ['Aktif', 'aktif', 'Active', 'active', '1'];
        $byCode = [];

        if (SchemaCache::hasTable('cbm_stations')) {
            $hasKorhub = SchemaCache::hasColumn('cbm_stations', 'korhub');
            $cols = $hasKorhub ? ['station_code', 'station_name', 'korhub'] : ['station_code', 'station_name'];

            $cbmStations = static::query()
                ->whereIn('status', $activeStatuses)
                ->orderBy('station_code')
                ->get($cols);

            foreach ($cbmStations as $sta) {
                $code = strtoupper(trim((string) $sta->station_code));
                if ($code === '') {
                    continue;
                }

                $name = trim((string) $sta->station_name);
                $korhub = $hasKorhub && filled($sta->korhub) ? trim((string) $sta->korhub) : null;

                $byCode[$code] = (object) [
                    'kode' => $code,
                    'nama' => $name !== '' ? $name : $code,
                    'korhub' => $korhub,
                    'inactive' => false,
                ];
            }
        }

        if (SchemaCache::hasTable('airports')) {
            $airports = Airport::query()
                ->whereIn('status', $activeStatuses)
                ->orderBy('kode')
                ->get(['kode', 'nama']);

            foreach ($airports as $ap) {
                $code = strtoupper(trim((string) $ap->kode));
                if ($code === '') {
                    continue;
                }

                $name = trim((string) $ap->nama);

                if (! isset($byCode[$code])) {
                    $byCode[$code] = (object) [
                        'kode' => $code,
                        'nama' => $name !== '' ? $name : $code,
                        'korhub' => null,
                        'inactive' => false,
                    ];
                } elseif ($byCode[$code]->nama === $code && $name !== '') {
                    $byCode[$code]->nama = $name;
                }
            }
        }

        $selectedCode = strtoupper(trim((string) $includeCode));
        if ($selectedCode !== '' && ! isset($byCode[$selectedCode])) {
            $inactiveStation = null;

            if (SchemaCache::hasTable('cbm_stations')) {
                $hasKorhub = SchemaCache::hasColumn('cbm_stations', 'korhub');
                $cols = $hasKorhub ? ['station_code', 'station_name', 'korhub'] : ['station_code', 'station_name'];
                $row = static::query()->where('station_code', $selectedCode)->first($cols);
                if ($row) {
                    $inactiveStation = (object) [
                        'kode' => $selectedCode,
                        'nama' => trim((string) $row->station_name) ?: $selectedCode,
                        'korhub' => $hasKorhub && filled($row->korhub) ? trim((string) $row->korhub) : null,
                        'inactive' => true,
                    ];
                }
            }

            if ($inactiveStation === null && SchemaCache::hasTable('airports')) {
                $row = Airport::query()->where('kode', $selectedCode)->first(['kode', 'nama']);
                if ($row) {
                    $inactiveStation = (object) [
                        'kode' => $selectedCode,
                        'nama' => trim((string) $row->nama) ?: $selectedCode,
                        'korhub' => null,
                        'inactive' => true,
                    ];
                }
            }

            if ($inactiveStation !== null) {
                $byCode[$selectedCode] = $inactiveStation;
            }
        }

        ksort($byCode);

        return collect(array_values($byCode));
    }

    /**
     * All valid uppercase station codes registered in Master STA (cbm_stations) or Master Bandara (airports).
     *
     * @return array<int, string>
     */
    public static function masterStationCodes(): array
    {
        $codes = [];

        if (SchemaCache::hasTable('cbm_stations')) {
            foreach (static::query()->pluck('station_code') as $code) {
                $normalized = strtoupper(trim((string) $code));
                if ($normalized !== '') {
                    $codes[$normalized] = $normalized;
                }
            }
        }

        if (SchemaCache::hasTable('airports')) {
            foreach (Airport::query()->pluck('kode') as $code) {
                $normalized = strtoupper(trim((string) $code));
                if ($normalized !== '') {
                    $codes[$normalized] = $normalized;
                }
            }
        }

        return array_values($codes);
    }
}
