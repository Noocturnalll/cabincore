<?php

namespace App\Services\JobDesk;

use App\Helpers\RoleHelper;
use App\Models\AcscDefect;
use App\Models\AircraftCleaning;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DjaNsrdiR00;
use App\Models\DmiLog;
use App\Models\FumigationWo;
use App\Models\IctFinding;
use App\Models\LgtRecord;
use App\Models\NsrdiLog;
use App\Models\PpoSchedule;
use App\Models\StretcherTransaction;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Auth\ModulePermissionService;
use App\Services\Dja\DjaPersister;
use App\Support\TaskStation;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Aggregates station jobdesk items across DJA and all operational CBM/Painting/AIEC/LGT/Inspection modules
 * into a uniform list bounded by the user's operational station scope and module permissions.
 */
class StationJobAggregator
{
    /** @var array<string, string> */
    public const DIVISIONS = [
        'cbm' => 'CBM',
        'aiec' => 'AIEC',
        'painting' => 'Painting',
    ];

    /** @var array<string, string> */
    public const SOURCES = [
        'wo' => 'WO',
        'dmi' => 'DMI',
        'nsrdi' => 'NSRDI',
        'dja' => 'DJA Plan',
        'dja_r00' => 'DJA R00',
        'cml' => 'CML',
        'dbi' => 'DBI',
        'lgt' => 'LGT',
        'ppo' => 'PPO Painting',
        'fumigation' => 'Fumigation',
        'cleaning' => 'Aircraft Cleaning',
        'stretcher' => 'Stretcher',
        'ict' => 'ICT Findings',
        'acsc' => 'AC Surveillance',
    ];

    /** @var array<string, array<int, string>> */
    public const SOURCE_GROUPS = [
        'findings' => ['ict', 'acsc'],
    ];

    /**
     * Resolve the JobDesk division for a Work Order based on its WO category and work group.
     * Categories CBMIC and CBMEC belong to AIEC (not CBM).
     */
    public static function divisionForWoCategory(?string $woCategory, ?string $workGroup = null): string
    {
        $cat = strtoupper(trim((string) $woCategory));
        $wg = strtoupper(trim((string) $workGroup));

        if (
            in_array($cat, ['CBMIC', 'CBMEC'], true)
            || str_contains($cat, 'AIEC')
            || str_contains($wg, 'AIEC')
            || str_contains($cat, 'CLEAN')
            || str_contains($wg, 'CLEAN')
        ) {
            return 'aiec';
        }

        if (
            str_contains($cat, 'PAINTING')
            || str_contains($wg, 'PAINTING')
            || str_contains($cat, 'PPO')
            || str_contains($wg, 'PPO')
        ) {
            return 'painting';
        }

        return 'cbm';
    }

    /**
     * Resolve the strictly allowed JobDesk divisions (cbm, aiec, painting) for a user based on role and permissions.
     *
     * @return array<int, string>
     */
    public static function allowedDivisionsForUser(?User $user): array
    {
        if (! $user) {
            return [];
        }

        if ($user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return ['cbm', 'aiec', 'painting'];
        }

        if (ModulePermissionService::hasGranularMatrix($user)) {
            $divs = [];
            $hasCbmPerm = $user->can('menu.production')
                || ModulePermissionService::canView($user, 'wo')
                || ModulePermissionService::canView($user, 'dmi')
                || ModulePermissionService::canView($user, 'nsrdi')
                || ModulePermissionService::canView($user, 'cml')
                || ModulePermissionService::canView($user, 'dbi')
                || ModulePermissionService::canView($user, 'fumigation')
                || ModulePermissionService::canView($user, 'ict_pi')
                || ModulePermissionService::canView($user, 'ict_qaa')
                || ModulePermissionService::canView($user, 'ac_surveillance')
                || ModulePermissionService::canView($user, 'stretcher')
                || ModulePermissionService::canView($user, 'dja')
                || ModulePermissionService::canView($user, 'dja_r00');
            if ($hasCbmPerm) {
                $divs[] = 'cbm';
            }

            if ($user->can('menu.cleaning') || ModulePermissionService::canView($user, 'cleaning')) {
                $divs[] = 'aiec';
            }

            if (
                $user->can('menu.painting')
                || ModulePermissionService::canView($user, 'ppo')
                || ModulePermissionService::canView($user, 'painting_nsrdi')
            ) {
                $divs[] = 'painting';
            }

            if ($divs !== []) {
                return $divs;
            }

            if (ModulePermissionService::canView($user, 'lgt')) {
                return ['cbm', 'aiec'];
            }

            return ['cbm'];
        }

        $centralRoles = array_merge(RoleHelper::GENERAL_SCOPE_ROLES, [
            RoleHelper::DEPUTY,
            RoleHelper::ADMIN_CGK,
            RoleHelper::ADMIN_ICT,
        ]);
        if ($user->hasAnyRole($centralRoles)) {
            return ['cbm', 'aiec', 'painting'];
        }

        $allowed = [];
        $generalKorhubs = [
            RoleHelper::KORHUB_1,
            RoleHelper::KORHUB_2,
            RoleHelper::KORHUB_3,
            RoleHelper::KORHUB_4,
            RoleHelper::KORHUB_5,
            RoleHelper::KORHUB_6,
            RoleHelper::KORHUB_7,
        ];
        if ($user->hasAnyRole($generalKorhubs)) {
            $allowed[] = 'cbm';
            if ($user->can('menu.cleaning')) {
                $allowed[] = 'aiec';
            }
            if ($user->can('menu.painting')) {
                $allowed[] = 'painting';
            }
        }

        if ($user->hasAnyRole([
            RoleHelper::LEADER_CBM,
            ...RoleHelper::CBM_PIC_ROLES,
            RoleHelper::PIC_SUPPORTING,
            RoleHelper::PIC_FINISHING,
        ])) {
            $allowed[] = 'cbm';
        }

        if ($user->hasAnyRole([
            RoleHelper::LEADER_AIEC,
            RoleHelper::PIC_AIEC,
            RoleHelper::ADMIN_AIEC,
        ])) {
            $allowed[] = 'aiec';
        }

        if ($user->hasAnyRole([
            RoleHelper::PIC_PAINTING,
            RoleHelper::KORHUB_PAINTING,
        ])) {
            $allowed[] = 'painting';
        }

        if ($allowed !== []) {
            return array_values(array_filter(
                ['cbm', 'aiec', 'painting'],
                static fn (string $div): bool => in_array($div, $allowed, true)
            ));
        }

        $fallback = [];
        if ($user->can('menu.production') || ModulePermissionService::canView($user, 'wo') || ModulePermissionService::canView($user, 'nsrdi')) {
            $fallback[] = 'cbm';
        }
        if ($user->can('menu.cleaning') || ModulePermissionService::canView($user, 'cleaning')) {
            $fallback[] = 'aiec';
        }
        if ($user->can('menu.painting') || ModulePermissionService::canView($user, 'ppo') || ModulePermissionService::canView($user, 'painting_nsrdi')) {
            $fallback[] = 'painting';
        }

        return $fallback !== [] ? $fallback : ['cbm'];
    }

    /**
     * Collect, filter, and summarize station jobs for the given user.
     *
     * @param  array{station?: string, division?: string, source?: string, tab?: string, date?: string, search?: string, only_empty_status?: bool}  $filters
     * @return array{
     *     items: Collection<int, array<string, mixed>>,
     *     station_counts: array<string, int>,
     *     plan_sta_recap: array<int, array{station: string, wo: int, dmi: int, nsrdi: int, other: int, open: int, closed: int, pending_status: int, total: int}>,
     *     unassigned_plan_sta: array{wo: int, dmi: int, nsrdi: int, total: int},
     *     division_counts: array<string, int>,
     *     source_counts: array<string, int>,
     *     available_sources: array<int, string>,
     *     summary: array{total: int, planned: int, non_dja: int, open: int, closed: int, pending_status: int},
     *     allowed_stations: array<int, string>|null,
     *     allowed_divisions: array<int, string>,
     * }
     */
    public function collect(User $user, array $filters = []): array
    {
        $allowedStations = CbmStation::operationalStationsForUser($user);
        $allowedDivisions = self::allowedDivisionsForUser($user);
        $stationFilter = strtoupper(trim((string) ($filters['station'] ?? '')));
        $divisionFilter = strtolower(trim((string) ($filters['division'] ?? '')));

        if (count($allowedDivisions) === 1) {
            $divisionFilter = $allowedDivisions[0];
        } elseif ($divisionFilter !== '' && ! in_array($divisionFilter, $allowedDivisions, true)) {
            $divisionFilter = '';
        }
        $sourceFilter = strtolower(trim((string) ($filters['source'] ?? '')));
        $onlyEmptyStatus = (bool) ($filters['only_empty_status'] ?? false);
        $tab = strtolower(trim((string) ($filters['tab'] ?? 'active')));
        $dateFilter = trim((string) ($filters['date'] ?? ''));
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));

        if (! in_array($tab, ['active', 'planned', 'other', 'all'], true)) {
            $tab = 'active';
        }

        if ($allowedStations !== null && $stationFilter !== '' && ! in_array($stationFilter, $allowedStations, true)) {
            $stationFilter = $allowedStations[0] ?? '__NO_STATION__';
        }

        $activeDate = DjaPersister::activeDate();
        $today = now()->toDateString();

        $availableSources = [];
        $allItems = $this->gatherAuthorizedItems($user, $allowedStations, $allowedDivisions, $stationFilter, $dateFilter, $activeDate, $today, $availableSources);

        // Apply tab + date + search BEFORE station counting so station chips reflect the active filter context.
        $contextItems = $allItems->filter(function (array $item) use ($tab, $dateFilter, $search, $activeDate, $today): bool {
            if ($tab === 'planned' && ! $item['is_planned']) {
                return false;
            }
            if ($tab === 'other' && $item['is_planned']) {
                return false;
            }
            if ($tab === 'active' && $item['is_closed']) {
                return false;
            }

            if ($dateFilter !== '') {
                $datesAll = $item['dates_all'] ?? array_filter([$item['date']]);
                if (! in_array($dateFilter, $datesAll, true)) {
                    return false;
                }
            } elseif ($tab === 'all') {
                // Keep recent window + all open items when browsing All Status without a specific date.
                if ($item['is_closed'] && $item['date'] !== '' && $item['date'] < min($activeDate, $today)) {
                    $cutoff = now()->subDays(7)->toDateString();
                    if ($item['date'] < $cutoff) {
                        return false;
                    }
                }
            }

            if ($search !== '' && ! $this->matchesSearch($item, $search)) {
                return false;
            }

            return true;
        })->values();

        $stationCounts = [];
        foreach ($contextItems as $item) {
            foreach ($item['stations_all'] as $sta) {
                if ($sta === '' || ($allowedStations !== null && ! in_array($sta, $allowedStations, true))) {
                    continue;
                }
                $stationCounts[$sta] = ($stationCounts[$sta] ?? 0) + 1;
            }
        }
        arsort($stationCounts);

        $recapSource = $divisionFilter !== '' && array_key_exists($divisionFilter, self::DIVISIONS)
            ? $contextItems->filter(fn (array $item): bool => $item['division'] === $divisionFilter)->values()
            : $contextItems;

        $recapMap = [];
        foreach ($recapSource as $item) {
            foreach ($item['stations_all'] as $sta) {
                if ($sta === '' || ($allowedStations !== null && ! in_array($sta, $allowedStations, true))) {
                    continue;
                }
                if (! isset($recapMap[$sta])) {
                    $recapMap[$sta] = [
                        'station' => $sta,
                        'wo' => 0,
                        'dmi' => 0,
                        'nsrdi' => 0,
                        'other' => 0,
                        'open' => 0,
                        'closed' => 0,
                        'pending_status' => 0,
                        'total' => 0,
                    ];
                }
                $recapMap[$sta]['total']++;
                if ($item['source_key'] === 'wo') {
                    $recapMap[$sta]['wo']++;
                } elseif ($item['source_key'] === 'dmi') {
                    $recapMap[$sta]['dmi']++;
                } elseif ($item['source_key'] === 'nsrdi') {
                    $recapMap[$sta]['nsrdi']++;
                } else {
                    $recapMap[$sta]['other']++;
                }
                if ($item['is_closed']) {
                    $recapMap[$sta]['closed']++;
                } else {
                    $recapMap[$sta]['open']++;
                }
                if (! empty($item['is_status_empty'])) {
                    $recapMap[$sta]['pending_status']++;
                }
            }
        }
        $planStaRecap = array_values($recapMap);
        usort($planStaRecap, static function (array $a, array $b): int {
            $totalCmp = $b['total'] <=> $a['total'];

            return $totalCmp !== 0 ? $totalCmp : strcmp($a['station'], $b['station']);
        });

        $unassignedPlanSta = $allowedStations === null
            ? $this->countUnassignedPlanSta($allowedDivisions)
            : ['wo' => 0, 'dmi' => 0, 'nsrdi' => 0, 'total' => 0];

        $stationScoped = $stationFilter !== ''
            ? $contextItems->filter(fn (array $item): bool => in_array($stationFilter, $item['stations_all'], true))->values()
            : $contextItems;

        $divisionCounts = [
            'cbm' => 0,
            'aiec' => 0,
            'painting' => 0,
        ];
        foreach ($stationScoped as $item) {
            $divKey = $item['division'];
            $divisionCounts[$divKey] = ($divisionCounts[$divKey] ?? 0) + 1;
        }

        $divisionScoped = $divisionFilter !== '' && array_key_exists($divisionFilter, self::DIVISIONS)
            ? $stationScoped->filter(fn (array $item): bool => $item['division'] === $divisionFilter)->values()
            : $stationScoped;

        $sourceCounts = [];
        foreach ($divisionScoped as $item) {
            $key = $item['source_key'];
            $sourceCounts[$key] = ($sourceCounts[$key] ?? 0) + 1;
        }

        if ($sourceFilter !== '' && array_key_exists($sourceFilter, self::SOURCE_GROUPS)) {
            $groupedKeys = self::SOURCE_GROUPS[$sourceFilter];
            $finalItems = $divisionScoped
                ->filter(fn (array $item): bool => in_array($item['source_key'], $groupedKeys, true))
                ->values();
        } elseif ($sourceFilter !== '' && array_key_exists($sourceFilter, self::SOURCES)) {
            $finalItems = $divisionScoped
                ->filter(fn (array $item): bool => $item['source_key'] === $sourceFilter)
                ->values();
        } else {
            $finalItems = $divisionScoped;
        }

        if ($onlyEmptyStatus) {
            $finalItems = $finalItems
                ->filter(fn (array $item): bool => (bool) ($item['is_status_empty'] ?? false))
                ->values();
        }

        $sorted = $finalItems->sortBy([
            fn (array $a, array $b): int => ($a['is_closed'] ? 1 : 0) <=> ($b['is_closed'] ? 1 : 0),
            fn (array $a, array $b): int => strcmp($b['date'] ?: '0000-00-00', $a['date'] ?: '0000-00-00'),
            fn (array $a, array $b): int => strcmp($a['station'], $b['station']),
            fn (array $a, array $b): int => $b['sort_id'] <=> $a['sort_id'],
        ])->values();

        $openCount = $divisionScoped->where('is_closed', false)->count();
        $closedCount = $divisionScoped->count() - $openCount;
        $plannedCount = $divisionScoped->where('is_planned', true)->count();
        $pendingStatusCount = $divisionScoped->where('is_status_empty', true)->count();

        return [
            'items' => $sorted,
            'station_counts' => $stationCounts,
            'plan_sta_recap' => $planStaRecap,
            'unassigned_plan_sta' => $unassignedPlanSta,
            'division_counts' => $divisionCounts,
            'source_counts' => $sourceCounts,
            'available_sources' => $availableSources,
            'summary' => [
                'total' => $divisionScoped->count(),
                'planned' => $plannedCount,
                'non_dja' => $divisionScoped->count() - $plannedCount,
                'open' => $openCount,
                'closed' => $closedCount,
                'pending_status' => $pendingStatusCount,
            ],
            'allowed_stations' => $allowedStations,
            'allowed_divisions' => $allowedDivisions,
        ];
    }

    /**
     * Gather items from each source the user is permitted to view, strictly locked to allowed divisions.
     *
     * @param  array<int, string>|null  $allowedStations
     * @param  array<int, string>  $allowedDivisions
     * @param  array<int, string>  $availableSources
     * @return Collection<int, array<string, mixed>>
     */
    private function gatherAuthorizedItems(
        User $user,
        ?array $allowedStations,
        array $allowedDivisions,
        string $stationFilter,
        string $dateFilter,
        string $activeDate,
        string $today,
        array &$availableSources = []
    ): Collection {
        $items = collect();
        $recentFloor = $dateFilter !== '' ? $dateFilter : now()->subDays(14)->toDateString();

        $allowsCbm = in_array('cbm', $allowedDivisions, true);
        $allowsAiec = in_array('aiec', $allowedDivisions, true);
        $allowsPainting = in_array('painting', $allowedDivisions, true);

        $hasJobDesk = ModulePermissionService::canView($user, 'jobs');
        $hasSpecificOps = ModulePermissionService::canView($user, 'wo')
            || ModulePermissionService::canView($user, 'dmi')
            || ModulePermissionService::canView($user, 'nsrdi')
            || ModulePermissionService::canView($user, 'painting_nsrdi')
            || ModulePermissionService::canView($user, 'cml')
            || ModulePermissionService::canView($user, 'cleaning')
            || ModulePermissionService::canView($user, 'lgt');
        $includeDefaultDjaCore = $hasJobDesk && ! $hasSpecificOps && ! ModulePermissionService::canView($user, 'dja') && ! ModulePermissionService::canView($user, 'dja_r00');

        $canWoCbm = $allowsCbm && ($includeDefaultDjaCore || ModulePermissionService::canView($user, 'wo'));
        $canWoAiec = $allowsAiec && ($hasJobDesk || ModulePermissionService::canView($user, 'wo') || ModulePermissionService::canView($user, 'cleaning'));
        $canWoPainting = $allowsPainting && ($hasJobDesk || ModulePermissionService::canView($user, 'wo') || ModulePermissionService::canView($user, 'ppo'));
        $canWo = $canWoCbm || $canWoAiec || $canWoPainting;
        $canDmi = $allowsCbm && ($includeDefaultDjaCore || ModulePermissionService::canView($user, 'dmi'));
        $canDja = $allowsCbm && ($includeDefaultDjaCore || ModulePermissionService::canView($user, 'dja') || $canWoCbm || $canDmi);
        $canDjaR00 = $allowsCbm && ModulePermissionService::canView($user, 'dja_r00');
        $canCml = $allowsCbm && (ModulePermissionService::canView($user, 'cml') || ModulePermissionService::canView($user, 'dbi'));
        $canStretcher = $allowsCbm && ModulePermissionService::canView($user, 'stretcher');
        $canNsrdiCbm = $allowsCbm && ($includeDefaultDjaCore || ModulePermissionService::canView($user, 'nsrdi'));
        $canNsrdiPainting = $allowsPainting && (ModulePermissionService::canView($user, 'painting_nsrdi') || ModulePermissionService::canView($user, 'nsrdi'));
        $canPpo = $allowsPainting && ModulePermissionService::canView($user, 'ppo');
        $canCleaning = $allowsAiec && ModulePermissionService::canView($user, 'cleaning');
        $canFumigation = $allowsCbm && (ModulePermissionService::canView($user, 'fumigation') || $canWoCbm);
        $canLgt = ($allowsCbm || $allowsAiec) && ModulePermissionService::canView($user, 'lgt');
        $canIct = $allowsCbm && (ModulePermissionService::canView($user, 'ict_pi') || ModulePermissionService::canView($user, 'ict_qaa') || ModulePermissionService::canView($user, 'kpi_dashboard') || $canWoCbm);
        $canAcsc = $allowsCbm && (ModulePermissionService::canView($user, 'ac_surveillance') || ModulePermissionService::canView($user, 'kpi_dashboard') || $canWoCbm);

        $allowedWoDivisions = array_values(array_filter([
            $canWoCbm ? 'cbm' : null,
            $canWoAiec ? 'aiec' : null,
            $canWoPainting ? 'painting' : null,
        ]));

        $availableSources = array_values(array_filter([
            $canWo ? 'wo' : null,
            $canDmi ? 'dmi' : null,
            ($canNsrdiCbm || $canNsrdiPainting) ? 'nsrdi' : null,
            $canDja ? 'dja' : null,
            $canDjaR00 ? 'dja_r00' : null,
            $canCml ? 'cml' : null,
            $canCml ? 'dbi' : null,
            $canLgt ? 'lgt' : null,
            $canPpo ? 'ppo' : null,
            $canFumigation ? 'fumigation' : null,
            $canCleaning ? 'cleaning' : null,
            $canStretcher ? 'stretcher' : null,
            $canIct ? 'ict' : null,
            $canAcsc ? 'acsc' : null,
        ]));

        if ($canWo) {
            $items = $items->concat($this->collectWoItems($allowedStations, $allowedWoDivisions, $stationFilter, $dateFilter, $recentFloor, $activeDate, $today));
        }

        if ($canDmi) {
            $items = $items->concat($this->collectDmiItems($allowedStations, $stationFilter, $dateFilter, $recentFloor, $activeDate, $today));
        }

        if ($canDja) {
            $items = $items->concat($this->collectStandaloneDjaItems($allowedStations, $stationFilter, $dateFilter, $recentFloor));
        }

        if ($canDjaR00) {
            $items = $items->concat($this->collectDjaR00Items($allowedStations, $dateFilter, $recentFloor));
        }

        if ($canCml) {
            $items = $items->concat($this->collectCmlItems($allowedStations, $dateFilter, $recentFloor));
        }

        if ($canStretcher) {
            $items = $items->concat($this->collectStretcherItems($allowedStations, $dateFilter, $recentFloor));
        }

        if ($canNsrdiCbm || $canNsrdiPainting) {
            $items = $items->concat($this->collectNsrdiItems($allowedStations, $stationFilter, $dateFilter, $recentFloor, ! $canNsrdiCbm && $canNsrdiPainting, $activeDate, $today));
        }

        if ($canPpo) {
            $items = $items->concat($this->collectPpoItems($allowedStations, $dateFilter, $recentFloor));
        }

        if ($canFumigation) {
            $items = $items->concat($this->collectFumigationItems($allowedStations, $dateFilter, $recentFloor, $canWoCbm));
        }

        if ($canCleaning) {
            $items = $items->concat($this->collectCleaningItems($allowedStations, $dateFilter, $recentFloor));
        }

        if ($canLgt) {
            $items = $items->concat($this->collectLgtItems($allowedStations, $dateFilter, $recentFloor));
        }

        if ($canIct) {
            $items = $items->concat($this->collectIctItems($allowedStations, $dateFilter, $recentFloor));
        }

        if ($canAcsc) {
            $items = $items->concat($this->collectAcscItems($allowedStations, $dateFilter, $recentFloor));
        }

        return $items
            ->filter(static fn (array $item): bool => in_array($item['division'], $allowedDivisions, true))
            ->values();
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     * @param  array<int, string>  $allowedWoDivisions
     * @return Collection<int, array<string, mixed>>
     */
    private function collectWoItems(?array $allowedStations, array $allowedWoDivisions, string $stationFilter, string $dateFilter, string $recentFloor, string $activeDate, string $today): Collection
    {
        $query = WoLog::query()->with('dailyJobAssignment')
            ->whereDoesntHave('dailyJobAssignment', static fn ($d) => $d->where('source_spreadsheet_id', 'like', 'excel:%'))
            ->where(static fn ($q) => $q->whereNull('import_source')->orWhereNotIn('import_source', ['excel_dja', 'excel_unplanned']));
        $this->applySqlStationPrefilter($query, $allowedStations, $stationFilter, ['plan_station', 'act_station'], true);

        $onlyAiec = $allowedWoDivisions === ['aiec'];
        $onlyPainting = $allowedWoDivisions === ['painting'];
        $onlyCbm = $allowedWoDivisions === ['cbm'];

        if ($onlyAiec) {
            $query->where(function ($w): void {
                $w->whereRaw("UPPER(TRIM(COALESCE(wo_category, ''))) IN ('CBMIC', 'CBMEC')")
                    ->orWhereRaw("UPPER(COALESCE(wo_category, '')) LIKE '%AIEC%'")
                    ->orWhereRaw("UPPER(COALESCE(wo_category, '')) LIKE '%CLEAN%'")
                    ->orWhereRaw("UPPER(COALESCE(work_group, '')) LIKE '%AIEC%'")
                    ->orWhereRaw("UPPER(COALESCE(work_group, '')) LIKE '%CLEAN%'");
            });
        } elseif ($onlyPainting) {
            $query->where(function ($w): void {
                $w->whereRaw("UPPER(COALESCE(wo_category, '')) LIKE '%PAINTING%'")
                    ->orWhereRaw("UPPER(COALESCE(wo_category, '')) LIKE '%PPO%'")
                    ->orWhereRaw("UPPER(COALESCE(work_group, '')) LIKE '%PAINTING%'")
                    ->orWhereRaw("UPPER(COALESCE(work_group, '')) LIKE '%PPO%'");
            });
        } elseif ($onlyCbm) {
            $query->whereRaw("UPPER(TRIM(COALESCE(wo_category, ''))) NOT IN ('CBMIC', 'CBMEC')")
                ->whereRaw("UPPER(COALESCE(wo_category, '')) NOT LIKE '%AIEC%'")
                ->whereRaw("UPPER(COALESCE(wo_category, '')) NOT LIKE '%CLEAN%'")
                ->whereRaw("UPPER(COALESCE(wo_category, '')) NOT LIKE '%PAINTING%'")
                ->whereRaw("UPPER(COALESCE(wo_category, '')) NOT LIKE '%PPO%'");
        }

        if ($dateFilter !== '') {
            $query->where(function ($q) use ($dateFilter): void {
                $q->whereDate('close_date', $dateFilter)
                    ->orWhereDate('date', $dateFilter)
                    ->orWhereDate('plan_date', $dateFilter)
                    ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', $dateFilter)->orWhereDate('last_dja_date', $dateFilter));
            });
        } else {
            $query->where(function ($q) use ($recentFloor): void {
                $q->whereRaw("LOWER(COALESCE(status, 'open')) != 'closed'")
                    ->orWhereDate('close_date', '>=', $recentFloor)
                    ->orWhereDate('date', '>=', $recentFloor)
                    ->orWhereDate('plan_date', '>=', $recentFloor)
                    ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', '>=', $recentFloor)->orWhereDate('last_dja_date', '>=', $recentFloor));
            });
        }

        return $query->orderByDesc('id')->limit(600)->get()->map(function (WoLog $log) use ($allowedStations, $allowedWoDivisions, $activeDate, $today): ?array {
            $division = self::divisionForWoCategory($log->wo_category, $log->work_group);
            if (! in_array($division, $allowedWoDivisions, true)) {
                return null;
            }

            $stationsAll = $this->resolveJobStations($log);
            if (! $this->stationTokensAllowed($stationsAll, $allowedStations)) {
                return null;
            }
            $station = $stationsAll[0] ?? '';

            $status = trim((string) ($log->status ?: 'Open'));
            $isClosed = strcasecmp($status, 'closed') === 0;
            $datesAll = $this->collectDates([
                $isClosed ? $log->close_date : null,
                $log->plan_date,
                $log->dailyJobAssignment?->date,
                $log->dailyJobAssignment?->last_dja_date,
                $log->date,
                $log->refresh_date,
            ]);
            $date = $this->formatDate(
                ($isClosed ? $log->close_date : null)
                ?? $log->plan_date
                ?? $log->dailyJobAssignment?->date
                ?? $log->date
                ?? $log->refresh_date
            ) ?: $activeDate ?: $today;

            return $this->makeItem([
                'uid' => 'wo-'.$log->id,
                'sort_id' => $log->id,
                'source_key' => 'wo',
                'source_label' => 'WO',
                'division' => $division,
                'is_planned' => ! empty($log->dja_id),
                'reappeared_note' => $log->dailyJobAssignment?->reappeared_note,
                'station' => $station,
                'stations_all' => $stationsAll,
                'plan_station' => $log->plan_station,
                'act_station' => $log->act_station,
                'date' => $date,
                'plan_date' => $this->formatDate($log->plan_date),
                'close_date' => $this->formatDate($log->close_date),
                'dates_all' => $datesAll !== [] ? $datesAll : [$date],
                'due_date' => $this->formatDate($log->due_date_wo),
                'aircraft_registration' => $log->aircraft_registration,
                'doc_no' => $log->wo_number,
                'task_card' => $log->task_card,
                'title' => $log->task_card_description ?: ($log->description ?: 'Work Order'),
                'description' => $log->description ?: $log->task_card_description,
                'category' => $log->wo_category,
                'wo_category' => $log->wo_category,
                'task_card_description' => $log->task_card_description ?: $log->description,
                'pn_picklist' => $log->pn_picklist,
                'remarks_ppc_to_lm' => $log->remarks_ppc_to_lm,
                'operator' => $log->operator,
                'work_group' => $log->work_group,
                'status' => $status,
                'reason_code' => $log->hold_reason_category ?: $log->code_open,
                'reason_text' => $log->hold_remarks ?: $log->reason_open,
                'supports_status_option' => true,
                'evidence_url' => StationJobEvidenceService::resolvePhotoUrl($log->evidence_path ?: $log->photo_evidence_path),
                'can_upload_evidence' => true,
                'sync_target' => 'local_only',
                'route_name' => 'modules.wo',
                'route_params' => ['q' => $log->wo_number ?: $log->aircraft_registration],
            ]);
        })->filter()->values();
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     * @return Collection<int, array<string, mixed>>
     */
    private function collectDmiItems(?array $allowedStations, string $stationFilter, string $dateFilter, string $recentFloor, string $activeDate, string $today): Collection
    {
        $query = DmiLog::query()->with('dailyJobAssignment')
            ->whereDoesntHave('dailyJobAssignment', static fn ($d) => $d->where('source_spreadsheet_id', 'like', 'excel:%'))
            ->where(static fn ($q) => $q->whereNull('import_source')->orWhereNotIn('import_source', ['excel_dja', 'excel_unplanned']));
        $this->applySqlStationPrefilter($query, $allowedStations, $stationFilter, ['plan_station', 'act_station'], true);
        if ($dateFilter !== '') {
            $query->where(function ($q) use ($dateFilter): void {
                $q->whereDate('close_date', $dateFilter)
                    ->orWhereDate('date', $dateFilter)
                    ->orWhereDate('plan_date', $dateFilter)
                    ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', $dateFilter)->orWhereDate('last_dja_date', $dateFilter));
            });
        } else {
            $query->where(function ($q) use ($recentFloor): void {
                $q->whereRaw("LOWER(COALESCE(status, 'open')) != 'closed'")
                    ->orWhereDate('close_date', '>=', $recentFloor)
                    ->orWhereDate('date', '>=', $recentFloor)
                    ->orWhereDate('plan_date', '>=', $recentFloor)
                    ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', '>=', $recentFloor)->orWhereDate('last_dja_date', '>=', $recentFloor));
            });
        }

        return $query->orderByDesc('id')->limit(600)->get()->map(function (DmiLog $log) use ($allowedStations, $activeDate, $today): ?array {
            $stationsAll = $this->resolveJobStations($log);
            if (! $this->stationTokensAllowed($stationsAll, $allowedStations)) {
                return null;
            }
            $station = $stationsAll[0] ?? '';

            $status = trim((string) ($log->status ?: 'Open'));
            $isClosed = strcasecmp($status, 'closed') === 0;
            $datesAll = $this->collectDates([
                $isClosed ? $log->close_date : null,
                $log->plan_date,
                $log->dailyJobAssignment?->date,
                $log->dailyJobAssignment?->last_dja_date,
                $log->date,
                $log->refresh_date,
            ]);
            $date = $this->formatDate(
                ($isClosed ? $log->close_date : null)
                ?? $log->plan_date
                ?? $log->dailyJobAssignment?->date
                ?? $log->date
                ?? $log->refresh_date
            ) ?: $activeDate ?: $today;

            return $this->makeItem([
                'uid' => 'dmi-'.$log->id,
                'sort_id' => $log->id,
                'source_key' => 'dmi',
                'source_label' => 'DMI',
                'is_planned' => ! empty($log->dja_id),
                'reappeared_note' => $log->dailyJobAssignment?->reappeared_note,
                'station' => $station,
                'stations_all' => $stationsAll,
                'plan_station' => $log->plan_station,
                'act_station' => $log->act_station,
                'date' => $date,
                'plan_date' => $this->formatDate($log->plan_date),
                'close_date' => $this->formatDate($log->close_date),
                'dates_all' => $datesAll !== [] ? $datesAll : [$date],
                'due_date' => $this->formatDate($log->due_date_dmi),
                'aircraft_registration' => $log->aircraft_registration,
                'doc_no' => $log->dmi_number,
                'task_card' => $log->wo_number,
                'title' => $log->description ?: 'Deferred Maintenance Item',
                'description' => $log->remarks ?: $log->description,
                'category' => $log->dmi_category ?: $log->category,
                'dmi_category' => $log->dmi_category ?: $log->category,
                'defer_type' => $log->defer_type,
                'dmi_description' => $log->description,
                'pn_required' => $log->pn_required,
                'remarks_text' => $log->remarks,
                'operator' => $log->operator ?: $log->aoc,
                'work_group' => $log->work_group,
                'status' => $status,
                'reason_code' => $log->hold_reason_category,
                'reason_text' => $log->hold_remarks,
                'supports_status_option' => true,
                'evidence_url' => StationJobEvidenceService::resolvePhotoUrl($log->evidence_path ?: $log->photo_evidence_path),
                'can_upload_evidence' => true,
                'sync_target' => 'local_only',
                'route_name' => 'modules.dmi',
                'route_params' => ['q' => $log->dmi_number ?: $log->aircraft_registration],
            ]);
        })->filter()->values();
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     * @return Collection<int, array<string, mixed>>
     */
    private function collectNsrdiItems(?array $allowedStations, string $stationFilter, string $dateFilter, string $recentFloor, bool $paintingOnly, string $activeDate, string $today): Collection
    {
        $query = NsrdiLog::query()->with('dailyJobAssignment')
            ->whereDoesntHave('dailyJobAssignment', static fn ($d) => $d->where('source_spreadsheet_id', 'like', 'excel:%'))
            ->where(static fn ($q) => $q->whereNull('external_row_id')->orWhere('external_row_id', 'not like', 'excel:%'))
            ->where(static fn ($q) => $q->whereNull('import_source')->orWhereNotIn('import_source', ['excel_dja', 'excel_unplanned']));
        $this->applySqlStationPrefilter($query, $allowedStations, $stationFilter, ['plan_station', 'act_station'], true);
        if ($paintingOnly) {
            $query->where('category', 'PAINTING');
        }
        if ($dateFilter !== '') {
            $query->where(function ($q) use ($dateFilter): void {
                $q->whereDate('close_date', $dateFilter)
                    ->orWhereDate('plan_date', $dateFilter)
                    ->orWhereDate('report_date', $dateFilter)
                    ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', $dateFilter)->orWhereDate('last_dja_date', $dateFilter));
            });
        } else {
            $query->where(function ($q) use ($recentFloor): void {
                $q->whereRaw("LOWER(COALESCE(status, 'open')) != 'closed'")
                    ->orWhereDate('close_date', '>=', $recentFloor)
                    ->orWhereDate('plan_date', '>=', $recentFloor)
                    ->orWhereDate('report_date', '>=', $recentFloor)
                    ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', '>=', $recentFloor)->orWhereDate('last_dja_date', '>=', $recentFloor));
            });
        }

        return $query->orderByDesc('id')->limit(600)->get()->map(function (NsrdiLog $log) use ($allowedStations, $activeDate, $today): ?array {
            $stationsAll = $this->resolveJobStations($log);
            if (! $this->stationTokensAllowed($stationsAll, $allowedStations)) {
                return null;
            }
            $station = $stationsAll[0] ?? '';

            $status = trim((string) ($log->status ?: 'Open'));
            $isClosed = strcasecmp($status, 'closed') === 0;
            $datesAll = $this->collectDates([
                $isClosed ? $log->close_date : null,
                $log->plan_date,
                $log->dailyJobAssignment?->date,
                $log->dailyJobAssignment?->last_dja_date,
                $log->report_date,
                $log->refresh_date,
            ]);
            $date = $this->formatDate(
                ($isClosed ? $log->close_date : null)
                ?? $log->plan_date
                ?? $log->dailyJobAssignment?->date
                ?? $log->report_date
                ?? $log->refresh_date
            ) ?: $activeDate ?: $today;
            $isPainting = strtoupper(trim((string) $log->category)) === 'PAINTING';

            return $this->makeItem([
                'uid' => 'nsrdi-'.$log->id,
                'sort_id' => $log->id,
                'source_key' => 'nsrdi',
                'source_label' => $isPainting ? 'NSRDI Painting' : 'NSRDI',
                'division' => $isPainting ? 'painting' : 'cbm',
                'is_planned' => ! empty($log->dja_id),
                'reappeared_note' => $log->dailyJobAssignment?->reappeared_note,
                'station' => $station,
                'stations_all' => $stationsAll,
                'plan_station' => $log->plan_station,
                'act_station' => $log->act_station,
                'date' => $date,
                'plan_date' => $this->formatDate($log->plan_date),
                'close_date' => $this->formatDate($log->close_date),
                'dates_all' => $datesAll !== [] ? $datesAll : [$date],
                'due_date' => $this->formatDate($log->due_date),
                'aircraft_registration' => $log->aircraft_registration,
                'doc_no' => $log->nsrdi_number,
                'task_card' => $log->part_number,
                'title' => $log->description ?: 'NSRDI Defect',
                'description' => $log->action_taken ?: $log->remarks ?: $log->description,
                'category' => $log->category,
                'findings_description' => $log->description,
                'part_number' => $log->part_number,
                'part_description' => $log->part_description,
                'remarks_text' => $log->remarks ?: $log->action_taken,
                'operator' => $log->aoc ?: $log->operator_name,
                'work_group' => $log->work_group,
                'status' => $status,
                'reason_code' => $log->hold_reason_category ?: $log->code_open,
                'reason_text' => $log->hold_remarks ?: $log->reason_open,
                'supports_status_option' => true,
                'evidence_url' => StationJobEvidenceService::resolvePhotoUrl($log->evidence_path ?: $log->photo_evidence_path),
                'can_upload_evidence' => true,
                'sync_target' => ! empty($log->dja_id) ? 'dja_nsrdi' : 'unplanned_nsrdi',
                'route_name' => $isPainting ? 'modules.painting.nsrdi' : 'modules.nsrdi',
                'route_params' => ['q' => $log->nsrdi_number ?: $log->aircraft_registration],
            ]);
        })->filter()->values();
    }

    /**
     * Include standalone DJA rows that have not yet spawned WO/DMI/NSRDI/CML logs so nothing planned is invisible.
     *
     * @param  array<int, string>|null  $allowedStations
     * @return Collection<int, array<string, mixed>>
     */
    private function collectStandaloneDjaItems(?array $allowedStations, string $stationFilter, string $dateFilter, string $recentFloor): Collection
    {
        $query = DailyJobAssignment::query()
            ->doesntHave('woLogs')
            ->doesntHave('dmiLogs')
            ->doesntHave('nsrdiLogs')
            ->doesntHave('cmlLogs')
            ->where(static fn ($q) => $q->whereNull('source_spreadsheet_id')->orWhere('source_spreadsheet_id', 'not like', 'excel:%'));

        $this->applySqlStationPrefilter($query, $allowedStations, $stationFilter, ['station'], false);

        if ($dateFilter !== '') {
            $query->where(function ($q) use ($dateFilter): void {
                $q->whereDate('date', $dateFilter)
                    ->orWhereDate('last_dja_date', $dateFilter);
            });
        } else {
            $query->where(function ($q) use ($recentFloor): void {
                $q->whereDate('date', '>=', $recentFloor)
                    ->orWhereDate('last_dja_date', '>=', $recentFloor);
            });
        }

        return $query->orderByDesc('id')->limit(300)->get()->map(function (DailyJobAssignment $dja) use ($allowedStations): ?array {
            $stationsAll = $this->splitStationTokens((string) $dja->station);
            if (! $this->stationTokensAllowed($stationsAll, $allowedStations)) {
                return null;
            }
            $station = $stationsAll[0] ?? '';
            $datesAll = $this->collectDates([$dja->date, $dja->last_dja_date]);

            return $this->makeItem([
                'uid' => 'dja-'.$dja->id,
                'sort_id' => $dja->id,
                'source_key' => 'dja',
                'source_label' => 'DJA Plan',
                'is_planned' => true,
                'station' => $station,
                'stations_all' => $stationsAll,
                'date' => $this->formatDate($dja->date),
                'dates_all' => $datesAll,
                'due_date' => '',
                'aircraft_registration' => $dja->aircraft_registration,
                'doc_no' => $dja->task_id,
                'task_card' => $dja->job_type,
                'title' => $dja->description ?: 'Planned DJA Assignment',
                'description' => $dja->description,
                'category' => $dja->job_type,
                'operator' => null,
                'work_group' => null,
                'status' => 'Open',
                'route_name' => 'modules.dja',
                'route_params' => [],
            ]);
        })->filter()->values();
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     * @return Collection<int, array<string, mixed>>
     */
    private function collectDjaR00Items(?array $allowedStations, string $dateFilter, string $recentFloor): Collection
    {
        $query = DjaNsrdiR00::query();
        if ($dateFilter !== '') {
            $query->whereDate('plan_date', $dateFilter);
        } else {
            $query->whereDate('plan_date', '>=', $recentFloor);
        }

        return $query->orderByDesc('id')->limit(400)->get()->map(function (DjaNsrdiR00 $r00) use ($allowedStations): ?array {
            $station = strtoupper(trim((string) $r00->plan_station));
            if (! $this->stationAllowed($station, $allowedStations)) {
                return null;
            }

            $isClosed = (bool) $r00->is_matched_daily_report;
            $status = $isClosed ? 'Closed' : trim((string) ($r00->readiness_status ?: DjaNsrdiR00::STATUS_PENDING));
            $date = $this->formatDate($r00->plan_date);

            return $this->makeItem([
                'uid' => 'r00-'.$r00->id,
                'sort_id' => $r00->id,
                'source_key' => 'dja_r00',
                'source_label' => 'DJA R00',
                'division' => strtoupper(trim((string) $r00->category)) === 'PAINTING' ? 'painting' : 'cbm',
                'is_planned' => true,
                'station' => $station,
                'date' => $date,
                'due_date' => $this->formatDate($r00->due_date),
                'aircraft_registration' => $r00->aircraft_registration,
                'doc_no' => $r00->nsrdi_number,
                'task_card' => $r00->part_number,
                'title' => $r00->description ?: 'DJA NSRDI R00 Task',
                'description' => $r00->readiness_remarks ?: $r00->part_description ?: $r00->description,
                'category' => $r00->category,
                'operator' => $r00->aoc,
                'work_group' => null,
                'status' => $status,
                'is_closed' => $isClosed,
                'route_name' => 'modules.dja-nsrdi-r00',
                'route_params' => array_filter([
                    'date' => $date,
                    'station' => $station,
                ]),
            ]);
        })->filter()->values();
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     * @return Collection<int, array<string, mixed>>
     */
    private function collectCmlItems(?array $allowedStations, string $dateFilter, string $recentFloor): Collection
    {
        $query = CmlLog::query();
        if ($dateFilter !== '') {
            $query->whereDate('date', $dateFilter);
        } else {
            $query->where(function ($q) use ($recentFloor): void {
                $q->whereRaw("LOWER(COALESCE(status, 'open')) != 'closed'")
                    ->orWhereDate('date', '>=', $recentFloor);
            });
        }

        return $query->orderByDesc('id')->limit(500)->get()->map(function (CmlLog $log) use ($allowedStations): ?array {
            $station = strtoupper(trim((string) $log->station));
            if (! $this->stationAllowed($station, $allowedStations)) {
                return null;
            }

            $isDbi = strtoupper(trim((string) $log->kind)) === 'DBI';

            return $this->makeItem([
                'uid' => 'cml-'.$log->id,
                'sort_id' => $log->id,
                'source_key' => $isDbi ? 'dbi' : 'cml',
                'source_label' => $isDbi ? 'DBI' : 'CML',
                'is_planned' => ! empty($log->dja_id),
                'station' => $station,
                'date' => $this->formatDate($log->date),
                'due_date' => '',
                'aircraft_registration' => $log->aircraft_registration,
                'doc_no' => $log->no_doc,
                'task_card' => $log->task_type,
                'title' => $log->description ?: ($isDbi ? 'Daily Beautification Inspection' : 'Cabin Maintenance Log'),
                'description' => $log->hold_remarks ?: $log->description,
                'category' => $log->doc_type ?: $log->kind,
                'operator' => $log->operator,
                'work_group' => $log->task_type,
                'status' => trim((string) ($log->status ?: 'Open')),
                'can_quick_edit' => true,
                'evidence_url' => StationJobEvidenceService::resolvePhotoUrl($log->evidence_path),
                'route_name' => $isDbi ? 'modules.dbi' : 'modules.cml',
                'route_params' => ['q' => $log->no_doc ?: $log->aircraft_registration],
            ]);
        })->filter()->values();
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     * @return Collection<int, array<string, mixed>>
     */
    private function collectLgtItems(?array $allowedStations, string $dateFilter, string $recentFloor): Collection
    {
        $query = LgtRecord::query();
        if (Schema::hasColumn('lgt_records', 'import_source')) {
            $query->where(static fn ($q) => $q->whereNull('import_source')->orWhere('import_source', '!=', 'excel_import'));
        }
        if ($dateFilter !== '') {
            $query->whereDate('work_date', $dateFilter);
        } else {
            $query->where(function ($q) use ($recentFloor): void {
                $q->whereRaw("UPPER(COALESCE(cbm_status, 'OPEN')) = 'OPEN'")
                    ->orWhereRaw("UPPER(COALESCE(aiec_status, 'OPEN')) = 'OPEN'")
                    ->orWhereDate('work_date', '>=', $recentFloor);
            });
        }

        return $query->orderByDesc('work_date')->orderByDesc('id')->limit(300)->get()->flatMap(function (LgtRecord $lgt) use ($allowedStations): array {
            $station = strtoupper(trim((string) $lgt->station));
            if (! $this->stationAllowed($station, $allowedStations)) {
                return [];
            }

            $date = $this->formatDate($lgt->work_date);
            $window = trim(($lgt->sta_time ?? '').(($lgt->sta_time && $lgt->std_time) ? ' - ' : '').($lgt->std_time ?? ''));
            $entries = [];

            if (filled($lgt->cbm_action) || filled($lgt->cbm_mp)) {
                $status = strtoupper(trim((string) ($lgt->cbm_status ?: 'OPEN')));
                $entries[] = $this->makeItem([
                    'uid' => 'lgt-cbm-'.$lgt->id,
                    'sort_id' => $lgt->id,
                    'source_key' => 'lgt',
                    'source_label' => 'LGT CBM',
                    'division' => 'cbm',
                    'is_planned' => false,
                    'station' => $station,
                    'date' => $date,
                    'due_date' => '',
                    'aircraft_registration' => $lgt->aircraft_registration,
                    'doc_no' => $window !== '' ? 'LGT '.$window : 'LGT-'.$lgt->id,
                    'task_card' => 'CBM',
                    'title' => $lgt->cbm_action ?: 'LGT Cabin Maintenance Task',
                    'description' => $lgt->reason ?: $lgt->cbm_action,
                    'category' => 'LGT CBM',
                    'operator' => null,
                    'work_group' => $lgt->cbm_mp ? 'MP '.$lgt->cbm_mp : 'CBM',
                    'status' => $status,
                    'is_closed' => in_array($status, ['CLOSED', 'CANCEL'], true),
                    'can_quick_edit' => true,
                    'lgt_slot' => 'cbm',
                    'lgt_window' => $window,
                    'lgt_mp' => (string) ($lgt->cbm_mp ?? ''),
                    'lgt_reason' => (string) ($lgt->reason ?? ''),
                    'route_name' => 'modules.lgt',
                    'route_params' => array_filter(['sta' => $station, 'd' => $date]),
                ]);
            }

            if (filled($lgt->aiec_action) || filled($lgt->aiec_mp)) {
                $status = strtoupper(trim((string) ($lgt->aiec_status ?: 'OPEN')));
                $entries[] = $this->makeItem([
                    'uid' => 'lgt-aiec-'.$lgt->id,
                    'sort_id' => $lgt->id,
                    'source_key' => 'lgt',
                    'source_label' => 'LGT AIEC',
                    'division' => 'aiec',
                    'is_planned' => false,
                    'station' => $station,
                    'date' => $date,
                    'due_date' => '',
                    'aircraft_registration' => $lgt->aircraft_registration,
                    'doc_no' => $window !== '' ? 'LGT '.$window : 'LGT-'.$lgt->id,
                    'task_card' => 'AIEC',
                    'title' => $lgt->aiec_action ?: 'LGT Cleaning Task',
                    'description' => $lgt->reason ?: $lgt->aiec_action,
                    'category' => 'LGT AIEC',
                    'operator' => null,
                    'work_group' => $lgt->aiec_mp ? 'MP '.$lgt->aiec_mp : 'AIEC',
                    'status' => $status,
                    'is_closed' => in_array($status, ['CLOSED', 'CANCEL'], true),
                    'can_quick_edit' => true,
                    'lgt_slot' => 'aiec',
                    'lgt_window' => $window,
                    'lgt_mp' => (string) ($lgt->aiec_mp ?? ''),
                    'lgt_reason' => (string) ($lgt->reason ?? ''),
                    'route_name' => 'modules.lgt',
                    'route_params' => array_filter(['sta' => $station, 'd' => $date]),
                ]);
            }

            if ($entries === []) {
                $entries[] = $this->makeItem([
                    'uid' => 'lgt-draft-'.$lgt->id,
                    'sort_id' => $lgt->id,
                    'source_key' => 'lgt',
                    'source_label' => 'LGT Draft',
                    'division' => 'cbm',
                    'is_planned' => false,
                    'station' => $station,
                    'date' => $date,
                    'due_date' => '',
                    'aircraft_registration' => $lgt->aircraft_registration,
                    'doc_no' => $window !== '' ? 'LGT '.$window : 'LGT-'.$lgt->id,
                    'task_card' => 'DRAFT',
                    'title' => 'Draft LGT — menunggu assignment CBM / AIEC',
                    'description' => $lgt->reason ?: 'Draft rencana LGT',
                    'category' => 'LGT',
                    'operator' => null,
                    'work_group' => null,
                    'status' => 'OPEN',
                    'is_closed' => false,
                    'can_quick_edit' => true,
                    'lgt_slot' => 'draft',
                    'lgt_window' => $window,
                    'lgt_mp' => '',
                    'lgt_reason' => (string) ($lgt->reason ?? ''),
                    'route_name' => 'modules.lgt',
                    'route_params' => array_filter(['sta' => $station, 'd' => $date]),
                ]);
            }

            return $entries;
        })->values();
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     * @return Collection<int, array<string, mixed>>
     */
    private function collectPpoItems(?array $allowedStations, string $dateFilter, string $recentFloor): Collection
    {
        $query = PpoSchedule::query();
        if ($dateFilter !== '') {
            $query->whereDate('plan_date', $dateFilter);
        } else {
            $query->where(function ($q) use ($recentFloor): void {
                $q->whereIn('status', [PpoSchedule::STATUS_PLANNED, PpoSchedule::STATUS_IN_PROGRESS])
                    ->orWhereDate('plan_date', '>=', $recentFloor);
            });
        }

        return $query->orderByDesc('plan_date')->orderByDesc('id')->limit(300)->get()->map(function (PpoSchedule $ppo) use ($allowedStations): ?array {
            $station = strtoupper(trim((string) $ppo->station));
            if (! $this->stationAllowed($station, $allowedStations)) {
                return null;
            }

            $status = strtoupper(trim((string) ($ppo->status ?: PpoSchedule::STATUS_PLANNED)));

            return $this->makeItem([
                'uid' => 'ppo-'.$ppo->id,
                'sort_id' => $ppo->id,
                'source_key' => 'ppo',
                'source_label' => 'PPO Painting',
                'division' => 'painting',
                'is_planned' => false,
                'station' => $station,
                'date' => $this->formatDate($ppo->plan_date),
                'due_date' => '',
                'aircraft_registration' => $ppo->ac_reg,
                'doc_no' => 'PPO-'.$ppo->id,
                'task_card' => $ppo->component_area,
                'title' => $ppo->work_scope ?: ($ppo->component_area ?: 'Paint Peel Off Schedule'),
                'description' => $ppo->notes ?: $ppo->work_scope,
                'category' => $ppo->severity ?: 'PPO',
                'operator' => $ppo->operator,
                'work_group' => 'PAINTING',
                'status' => $status,
                'is_closed' => in_array($status, [PpoSchedule::STATUS_COMPLETED, PpoSchedule::STATUS_CANCELLED, 'CLOSED'], true),
                'can_quick_edit' => true,
                'route_name' => 'modules.ppo',
                'route_params' => [],
            ]);
        })->filter()->values();
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     * @return Collection<int, array<string, mixed>>
     */
    private function collectFumigationItems(
        ?array $allowedStations,
        string $dateFilter,
        string $recentFloor,
        bool $excludeWoLogSynced = false
    ): Collection {
        $query = FumigationWo::query();
        if ($excludeWoLogSynced && Schema::hasColumn('fumigation_wos', 'wo_log_id')) {
            $query->whereNull('wo_log_id');
        }
        if ($dateFilter !== '') {
            $query->whereDate('date', $dateFilter);
        } else {
            $query->where(function ($q) use ($recentFloor): void {
                $q->whereRaw("LOWER(COALESCE(status, 'open')) != 'closed'")
                    ->orWhereDate('date', '>=', $recentFloor);
            });
        }

        return $query->orderByDesc('date')->orderByDesc('id')->limit(300)->get()->map(function (FumigationWo $fum) use ($allowedStations): ?array {
            $station = strtoupper(trim((string) $fum->station));
            if (! $this->stationAllowed($station, $allowedStations)) {
                return null;
            }

            return $this->makeItem([
                'uid' => 'fum-'.$fum->id,
                'sort_id' => $fum->id,
                'source_key' => 'fumigation',
                'source_label' => 'Fumigation',
                'division' => 'cbm',
                'is_planned' => false,
                'station' => $station,
                'date' => $this->formatDate($fum->date),
                'due_date' => '',
                'aircraft_registration' => $fum->aircraft_registration,
                'doc_no' => $fum->wo_number ?: 'FUM-'.$fum->id,
                'task_card' => $fum->chemical_used,
                'dosage' => trim((string) ($fum->dosage ?? '')),
                'title' => $fum->description ?: 'Fumigation Work Order',
                'description' => $fum->remarks ?: $fum->description,
                'category' => 'FUMIGATION',
                'operator' => $fum->operator,
                'work_group' => $fum->performed_by ?: 'FUMIGATION',
                'status' => trim((string) ($fum->status ?: 'Open')),
                'can_quick_edit' => true,
                'route_name' => 'modules.fumigation',
                'route_params' => [],
            ]);
        })->filter()->values();
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     * @return Collection<int, array<string, mixed>>
     */
    private function collectCleaningItems(?array $allowedStations, string $dateFilter, string $recentFloor): Collection
    {
        $query = AircraftCleaning::query()->where('type', '!=', 'DBI');
        if ($dateFilter !== '') {
            $query->whereDate('date', $dateFilter);
        } else {
            $query->where(function ($q) use ($recentFloor): void {
                $q->whereRaw("LOWER(COALESCE(status, 'open')) != 'closed'")
                    ->orWhereDate('date', '>=', $recentFloor);
            });
        }

        return $query->orderByDesc('date')->orderByDesc('id')->limit(400)->get()->map(function (AircraftCleaning $ac) use ($allowedStations): ?array {
            $station = strtoupper(trim((string) $ac->station));
            if (! $this->stationAllowed($station, $allowedStations)) {
                return null;
            }

            return $this->makeItem([
                'uid' => 'clean-'.$ac->id,
                'sort_id' => $ac->id,
                'source_key' => 'cleaning',
                'source_label' => 'AIEC Cleaning',
                'division' => 'aiec',
                'is_planned' => false,
                'station' => $station,
                'date' => $this->formatDate($ac->date),
                'due_date' => '',
                'aircraft_registration' => $ac->aircraft_registration,
                'doc_no' => $ac->ref_no ?: ($ac->type ?: 'CLEAN-'.$ac->id),
                'task_card' => $ac->task_type ?: $ac->type,
                'title' => trim(($ac->type ? $ac->type.' Cleaning' : 'Aircraft Cleaning').($ac->shift ? ' ('.$ac->shift.')' : '')),
                'description' => $ac->notes ?? $ac->remarks ?? null,
                'category' => $ac->type,
                'operator' => $ac->operator,
                'work_group' => 'AIEC',
                'shift' => trim((string) ($ac->shift ?? '')),
                'status' => trim((string) ($ac->status ?: 'Open')),
                'can_quick_edit' => true,
                'route_name' => 'modules.cleaning.hub',
                'route_params' => [],
            ]);
        })->filter()->values();
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     * @return Collection<int, array<string, mixed>>
     */
    private function collectStretcherItems(?array $allowedStations, string $dateFilter, string $recentFloor): Collection
    {
        $query = StretcherTransaction::query()->with('stretcher')->where('status', '!=', 'CANCELLED');
        if ($dateFilter !== '') {
            $query->whereDate('date', $dateFilter);
        } else {
            $query->where(function ($q) use ($recentFloor): void {
                $q->where('status', 'IN_TRANSIT')
                    ->orWhereDate('date', '>=', $recentFloor);
            });
        }

        return $query->orderByDesc('date')->orderByDesc('id')->limit(200)->get()->map(function (StretcherTransaction $tx) use ($allowedStations): ?array {
            $origin = strtoupper(trim((string) $tx->origin_station));
            $dest = strtoupper(trim((string) $tx->destination_station));
            $stations = array_values(array_unique(array_filter([$dest, $origin])));

            if ($allowedStations !== null && array_intersect($stations, $allowedStations) === []) {
                return null;
            }

            $status = strtoupper(trim((string) $tx->status));
            $stretcherCode = $tx->stretcher?->code ? ' ['.$tx->stretcher->code.']' : '';

            return $this->makeItem([
                'uid' => 'str-'.$tx->id,
                'sort_id' => $tx->id,
                'source_key' => 'stretcher',
                'source_label' => 'Stretcher',
                'is_planned' => false,
                'station' => $dest ?: $origin,
                'stations_all' => $stations,
                'date' => $this->formatDate($tx->date),
                'due_date' => '',
                'aircraft_registration' => $tx->aircraft_registration,
                'doc_no' => $tx->flight_number,
                'task_card' => $tx->route,
                'title' => 'Stretcher '.$tx->route.$stretcherCode.' — '.$tx->passenger_name,
                'description' => $tx->medical_notes ?: $tx->notes,
                'category' => 'STRETCHER',
                'operator' => null,
                'work_group' => $tx->pic_name,
                'status' => $status,
                'is_closed' => in_array($status, ['COMPLETED', 'CLOSED', 'CANCELLED'], true),
                'route_name' => 'modules.stretcher.index',
                'route_params' => [],
            ]);
        })->filter()->values();
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     * @return Collection<int, array<string, mixed>>
     */
    private function collectIctItems(?array $allowedStations, string $dateFilter, string $recentFloor): Collection
    {
        $query = IctFinding::query()->whereNotNull('station')->where('station', '!=', '');
        if (Schema::hasColumn('ict_findings', 'deployed_to_job_at')) {
            $query->whereNotNull('deployed_to_job_at');
        }
        if ($dateFilter !== '') {
            $query->where(function ($q) use ($dateFilter): void {
                $q->whereDate('perform_date', $dateFilter)->orWhereDate('date', $dateFilter);
            });
        } else {
            $query->where(function ($q) use ($recentFloor): void {
                $q->whereRaw("LOWER(COALESCE(status, 'open')) != 'closed'")
                    ->orWhereDate('perform_date', '>=', $recentFloor)
                    ->orWhereDate('date', '>=', $recentFloor);
            });
        }

        return $query->orderByDesc('id')->limit(300)->get()->map(function (IctFinding $ict) use ($allowedStations): ?array {
            $station = strtoupper(trim((string) $ict->station));
            if (! $this->stationAllowed($station, $allowedStations)) {
                return null;
            }

            return $this->makeItem([
                'uid' => 'ict-'.$ict->id,
                'sort_id' => $ict->id,
                'source_key' => 'ict',
                'source_label' => 'ICT Findings',
                'is_planned' => false,
                'station' => $station,
                'date' => $this->formatDate($ict->perform_date ?? $ict->date),
                'due_date' => $this->formatDate($ict->due_date),
                'aircraft_registration' => $ict->aircraft_registration,
                'doc_no' => $ict->no_finding ?: ($ict->no_doc ?: 'ICT-'.$ict->id),
                'task_card' => $ict->category,
                'title' => $ict->defect_description ?: 'ICT Finding',
                'description' => $ict->remarks ?: $ict->defect_description,
                'category' => $ict->category,
                'operator' => $ict->operator,
                'work_group' => $ict->area_dept ?: $ict->responsible_dept,
                'status' => trim((string) ($ict->status ?: 'Open')),
                'can_quick_edit' => true,
                'route_name' => 'modules.inspection.ict-findings',
                'route_params' => [],
            ]);
        })->filter()->values();
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     * @return Collection<int, array<string, mixed>>
     */
    private function collectAcscItems(?array $allowedStations, string $dateFilter, string $recentFloor): Collection
    {
        $query = AcscDefect::query()
            ->with('inspection')
            ->whereHas('inspection', function ($q) use ($dateFilter, $recentFloor): void {
                $q->whereNotNull('sta_sector')->where('sta_sector', '!=', '');
                if ($dateFilter !== '') {
                    $q->whereDate('date', $dateFilter);
                } else {
                    $q->whereDate('date', '>=', $recentFloor);
                }
            });

        if ($dateFilter === '') {
            $query->orWhere(function ($q): void {
                $q->whereRaw("LOWER(COALESCE(status, 'open')) != 'closed'")
                    ->whereHas('inspection', fn ($i) => $i->whereNotNull('sta_sector')->where('sta_sector', '!=', ''));
            });
        }

        return $query->orderByDesc('id')->limit(250)->get()->map(function (AcscDefect $defect) use ($allowedStations): ?array {
            $inspection = $defect->inspection;
            if (! $inspection) {
                return null;
            }

            $stations = $this->extractStationsFromSector((string) $inspection->sta_sector);
            if ($stations === []) {
                return null;
            }
            if ($allowedStations !== null && array_intersect($stations, $allowedStations) === []) {
                return null;
            }

            return $this->makeItem([
                'uid' => 'acsc-'.$defect->id,
                'sort_id' => $defect->id,
                'source_key' => 'acsc',
                'source_label' => 'AC Surveillance',
                'is_planned' => false,
                'station' => $stations[0],
                'stations_all' => $stations,
                'date' => $this->formatDate($inspection->date),
                'due_date' => '',
                'aircraft_registration' => $inspection->ac_reg,
                'doc_no' => $defect->no_doc ?: 'ACSC-'.$defect->id,
                'task_card' => $defect->area,
                'title' => $defect->description ?: 'AC Surveillance Defect',
                'description' => $defect->description,
                'category' => $defect->doc_type ?: 'ACSC',
                'operator' => $inspection->aoc ?: $inspection->operator,
                'work_group' => $defect->area,
                'status' => trim((string) ($defect->status ?: 'Open')),
                'can_quick_edit' => true,
                'route_name' => 'modules.inspection.ac-surveillance',
                'route_params' => [],
            ]);
        })->filter()->values();
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     */
    private function stationAllowed(string $station, ?array $allowedStations): bool
    {
        if ($station === '') {
            return false;
        }

        if ($allowedStations === null) {
            return true;
        }

        return in_array($station, $allowedStations, true);
    }

    /**
     * Split raw station strings such as "CGK/SUB", "CGK, DPS", or "CGK - DPS" into valid 3-letter IATA station codes.
     * Non-station phrases like "NOT OPERATE", "UNKNOWN", or "N/A" are strictly rejected.
     *
     * @return array<int, string>
     */
    private function splitStationTokens(?string $raw): array
    {
        $clean = strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) $raw)));
        $invalidPhrases = [
            '', '-', '--', '---', 'N/A', 'NONE', 'NULL', 'NIL', 'TBD', 'TBA', 'AOG',
            'NOT OPERATE', 'NO OPERATE', 'UNKNOWN', 'UNASSIGNED',
        ];
        if (in_array($clean, $invalidPhrases, true) || str_contains($clean, 'NOT OPERATE') || str_contains($clean, 'NO OPERATE')) {
            return [];
        }

        $stopWords = [
            'NOT', 'NON', 'NIL', 'TBA', 'TBD', 'AOG', 'RON', 'DBI', 'CML', 'DMI',
            'ALL', 'AND', 'FOR', 'THE', 'OFF', 'OUT', 'VIA',
        ];

        $normalized = preg_replace('/\s*-\s*/', ' ', $clean) ?? '';
        $parts = preg_split('/[\s\/,;|&+]+/', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $valid = [];
        foreach ($parts as $part) {
            $tok = trim($part);
            if (preg_match('/^[A-Z]{3}$/', $tok) === 1 && ! in_array($tok, $stopWords, true)) {
                $valid[] = $tok;
            }
        }

        return array_values(array_unique($valid));
    }

    /**
     * Count active Open WO/DMI/NSRDI records whose resolved Plan STA is empty or invalid,
     * scoped to the user's allowed divisions.
     *
     * @param  array<int, string>  $allowedDivisions
     * @return array{wo: int, dmi: int, nsrdi: int, total: int}
     */
    private function countUnassignedPlanSta(array $allowedDivisions = ['cbm', 'aiec', 'painting']): array
    {
        $allowsCbm = in_array('cbm', $allowedDivisions, true);
        $allowsAiec = in_array('aiec', $allowedDivisions, true);
        $allowsPainting = in_array('painting', $allowedDivisions, true);

        $woCount = ($allowsCbm || $allowsAiec || $allowsPainting)
            ? WoLog::query()
                ->with('dailyJobAssignment')
                ->whereRaw("LOWER(COALESCE(status, 'open')) != 'closed'")
                ->get()
                ->filter(fn (WoLog $log): bool => in_array(self::divisionForWoCategory($log->wo_category, $log->work_group), $allowedDivisions, true)
                    && $this->resolveJobStations($log) === [])
                ->count()
            : 0;

        $dmiCount = $allowsCbm
            ? DmiLog::query()
                ->with('dailyJobAssignment')
                ->whereRaw("LOWER(COALESCE(status, 'open')) != 'closed'")
                ->get()
                ->filter(fn (DmiLog $log): bool => $this->resolveJobStations($log) === [])
                ->count()
            : 0;

        $nsrdiCount = 0;
        if ($allowsCbm || $allowsPainting) {
            $nsrdiQuery = NsrdiLog::query()
                ->with('dailyJobAssignment')
                ->whereRaw("LOWER(COALESCE(status, 'open')) != 'closed'");
            if (! $allowsCbm && $allowsPainting) {
                $nsrdiQuery->whereRaw("UPPER(TRIM(COALESCE(category, ''))) = 'PAINTING'");
            } elseif ($allowsCbm && ! $allowsPainting) {
                $nsrdiQuery->whereRaw("UPPER(TRIM(COALESCE(category, ''))) != 'PAINTING'");
            }
            $nsrdiCount = $nsrdiQuery
                ->get()
                ->filter(fn (NsrdiLog $log): bool => $this->resolveJobStations($log) === [])
                ->count();
        }

        return [
            'wo' => $woCount,
            'dmi' => $dmiCount,
            'nsrdi' => $nsrdiCount,
            'total' => $woCount + $dmiCount + $nsrdiCount,
        ];
    }

    /**
     * @param  array<int, string>  $stations
     * @param  array<int, string>|null  $allowedStations
     */
    private function stationTokensAllowed(array $stations, ?array $allowedStations): bool
    {
        if ($stations === []) {
            return false;
        }

        if ($allowedStations === null) {
            return true;
        }

        return array_intersect($stations, $allowedStations) !== [];
    }

    /**
     * Narrow SQL queries by station before hitting limit() so high-volume plans never truncate a station's jobs.
     *
     * @param  array<int, string>|null  $allowedStations
     * @param  array<int, string>  $columns
     */
    private function applySqlStationPrefilter(
        \Illuminate\Database\Eloquent\Builder $query,
        ?array $allowedStations,
        string $stationFilter,
        array $columns,
        bool $withDjaRelation
    ): void {
        $tokens = $stationFilter !== ''
            ? [$stationFilter]
            : ($allowedStations !== null ? array_values(array_filter($allowedStations)) : []);

        if ($tokens === []) {
            return;
        }

        $query->where(function ($w) use ($tokens, $columns, $withDjaRelation): void {
            foreach ($tokens as $tok) {
                $like = '%'.strtoupper(trim($tok)).'%';
                foreach ($columns as $col) {
                    $w->orWhere($col, 'like', $like);
                }
                if ($withDjaRelation) {
                    $w->orWhereHas('dailyJobAssignment', fn ($d) => $d->where('station', 'like', $like));
                }
            }
        });
    }

    /**
     * @param  array<int, mixed>  $rawDates
     * @return array<int, string>
     */
    private function collectDates(array $rawDates): array
    {
        $out = [];
        foreach ($rawDates as $raw) {
            $formatted = $this->formatDate($raw);
            if ($formatted !== '' && ! in_array($formatted, $out, true)) {
                $out[] = $formatted;
            }
        }

        return $out;
    }

    /**
     * Extract canonical 3-letter station codes from sector strings like "CGK" or "CGK - DPS".
     *
     * @return array<int, string>
     */
    private function extractStationsFromSector(string $sector): array
    {
        preg_match_all('/\b[A-Z]{3}\b/', strtoupper($sector), $matches);

        return array_values(array_unique($matches[0] ?? []));
    }

    /**
     * Direct jobdesk station routing from Plan Station first, then DJA assignment station, then actual station,
     * preserving compound Plan STA entries such as "CGK/SUB".
     *
     * @return array<int, string>
     */
    private function resolveJobStations(object $log): array
    {
        $isPlanned = ! empty($log->dja_id);
        $djaStation = $isPlanned && method_exists($log, 'relationLoaded') && $log->relationLoaded('dailyJobAssignment')
            ? $log->dailyJobAssignment?->station
            : null;

        $tokens = [];
        foreach ([$log->plan_station ?? null, $djaStation, $log->act_station ?? null] as $candidate) {
            foreach ($this->splitStationTokens((string) $candidate) as $tok) {
                $tokens[] = $tok;
            }
            if ($tokens !== []) {
                // Prioritize plan_station tokens when explicitly present, while also keeping DJA/actual station if compound
                break;
            }
        }

        if ($tokens !== []) {
            return array_values(array_unique($tokens));
        }

        return $this->splitStationTokens(TaskStation::of($log));
    }

    /**
     * Direct jobdesk station routing from Plan Station first, then DJA assignment station, then actual station.
     */
    private function resolveJobStation(object $log): string
    {
        return $this->resolveJobStations($log)[0] ?? '';
    }

    /**
     * Classify a job item into one of the three operational divisions: cbm, aiec, or painting.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveDivision(array $data): string
    {
        $explicit = strtolower(trim((string) ($data['division'] ?? '')));
        if ($explicit !== '' && array_key_exists($explicit, self::DIVISIONS)) {
            return $explicit;
        }

        $sourceKey = strtolower(trim((string) ($data['source_key'] ?? '')));
        $uid = strtolower(trim((string) ($data['uid'] ?? '')));
        $cat = strtoupper(trim((string) ($data['category'] ?? '')));
        $woCat = strtoupper(trim((string) ($data['wo_category'] ?? '')));
        $wg = strtoupper(trim((string) ($data['work_group'] ?? '')));

        if (
            $sourceKey === 'ppo'
            || str_contains($cat, 'PAINTING')
            || str_contains($woCat, 'PAINTING')
            || str_contains($wg, 'PAINTING')
            || str_contains($cat, 'PPO')
            || str_contains($woCat, 'PPO')
            || str_contains($wg, 'PPO')
        ) {
            return 'painting';
        }

        if (
            $sourceKey === 'cleaning'
            || str_starts_with($uid, 'lgt-aiec-')
            || in_array($cat, ['CBMIC', 'CBMEC'], true)
            || in_array($woCat, ['CBMIC', 'CBMEC'], true)
            || str_contains($cat, 'AIEC')
            || str_contains($woCat, 'AIEC')
            || str_contains($wg, 'AIEC')
            || str_contains($cat, 'CLEAN')
            || str_contains($woCat, 'CLEAN')
            || str_contains($wg, 'CLEAN')
        ) {
            return 'aiec';
        }

        return 'cbm';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function makeItem(array $data): array
    {
        $station = strtoupper(trim((string) ($data['station'] ?? '')));
        $planStation = strtoupper(trim((string) ($data['plan_station'] ?? $station)));
        $actStation = strtoupper(trim((string) ($data['act_station'] ?? '')));
        $stationsAll = $data['stations_all'] ?? ($station !== '' ? [$station] : []);
        $status = trim((string) ($data['status'] ?? 'Open'));
        $isClosed = array_key_exists('is_closed', $data)
            ? (bool) $data['is_closed']
            : in_array(strtolower($status), ['closed', 'completed', 'done', 'selesai', 'cancel', 'cancelled'], true);
        $division = $this->resolveDivision($data);
        $supportsStatusOption = (bool) ($data['supports_status_option'] ?? false);
        $reasonCode = trim((string) ($data['reason_code'] ?? ''));
        $reasonText = trim((string) ($data['reason_text'] ?? ''));
        $leaderStatus = $supportsStatusOption
            ? ($isClosed ? 'closed' : (($reasonCode !== '' || $reasonText !== '') ? 'open' : ''))
            : '';
        $isStatusEmpty = $supportsStatusOption && $leaderStatus === '';
        $reappearedNote = trim((string) ($data['reappeared_note'] ?? ''));
        $remarksPpcToLm = trim((string) ($data['remarks_ppc_to_lm'] ?? ''));
        $remarksText = trim((string) ($data['remarks_text'] ?? ''));

        if ($reappearedNote !== '') {
            if (($data['source_key'] ?? '') === 'wo') {
                $remarksPpcToLm = $remarksPpcToLm !== '' ? "[{$reappearedNote}] {$remarksPpcToLm}" : "[{$reappearedNote}]";
            } else {
                $remarksText = $remarksText !== '' ? "[{$reappearedNote}] {$remarksText}" : "[{$reappearedNote}]";
            }
        }

        return [
            'uid' => (string) $data['uid'],
            'sort_id' => (int) ($data['sort_id'] ?? 0),
            'source_key' => (string) $data['source_key'],
            'source_label' => (string) $data['source_label'],
            'division' => $division,
            'division_label' => self::DIVISIONS[$division],
            'is_planned' => (bool) ($data['is_planned'] ?? false),
            'reappeared_note' => $reappearedNote !== '' ? $reappearedNote : null,
            'station' => $station,
            'plan_station' => $planStation,
            'act_station' => $actStation,
            'stations_all' => $stationsAll,
            'date' => (string) ($data['date'] ?? ''),
            'date_display' => $this->formatDateDisplay((string) ($data['date'] ?? '')),
            'plan_date' => (string) ($data['plan_date'] ?? ''),
            'plan_date_display' => $this->formatDateDisplay((string) ($data['plan_date'] ?? '')),
            'close_date' => (string) ($data['close_date'] ?? ''),
            'close_date_display' => $this->formatDateDisplay((string) ($data['close_date'] ?? '')),
            'dates_all' => array_values(array_unique(array_filter($data['dates_all'] ?? [($data['date'] ?? '')]))),
            'due_date' => (string) ($data['due_date'] ?? ''),
            'due_date_display' => $this->formatDateDisplay((string) ($data['due_date'] ?? '')),
            'aircraft_registration' => strtoupper(trim((string) ($data['aircraft_registration'] ?? ''))),
            'doc_no' => trim((string) ($data['doc_no'] ?? '')),
            'task_card' => trim((string) ($data['task_card'] ?? '')),
            'title' => trim((string) ($data['title'] ?? '')),
            'description' => trim((string) ($data['description'] ?? '')),
            'category' => trim((string) ($data['category'] ?? '')),
            'wo_category' => trim((string) ($data['wo_category'] ?? '')),
            'task_card_description' => trim((string) ($data['task_card_description'] ?? '')),
            'pn_picklist' => trim((string) ($data['pn_picklist'] ?? '')),
            'remarks_ppc_to_lm' => $remarksPpcToLm,
            'dmi_category' => trim((string) ($data['dmi_category'] ?? '')),
            'defer_type' => trim((string) ($data['defer_type'] ?? '')),
            'dmi_description' => trim((string) ($data['dmi_description'] ?? '')),
            'pn_required' => trim((string) ($data['pn_required'] ?? '')),
            'findings_description' => trim((string) ($data['findings_description'] ?? '')),
            'part_number' => trim((string) ($data['part_number'] ?? '')),
            'part_description' => trim((string) ($data['part_description'] ?? '')),
            'remarks_text' => $remarksText,
            'operator' => trim((string) ($data['operator'] ?? '')),
            'work_group' => trim((string) ($data['work_group'] ?? '')),
            'status' => $status,
            'is_closed' => $isClosed,
            'reason_code' => $reasonCode,
            'reason_text' => $reasonText,
            'supports_status_option' => $supportsStatusOption,
            'leader_status' => $leaderStatus,
            'is_status_empty' => $isStatusEmpty,
            'evidence_url' => $data['evidence_url'] ?? null,
            'can_upload_evidence' => (bool) ($data['can_upload_evidence'] ?? false),
            'can_quick_edit' => (bool) ($data['can_quick_edit'] ?? false),
            'lgt_slot' => (string) ($data['lgt_slot'] ?? ''),
            'lgt_window' => (string) ($data['lgt_window'] ?? ''),
            'lgt_mp' => trim((string) ($data['lgt_mp'] ?? '')),
            'lgt_reason' => trim((string) ($data['lgt_reason'] ?? '')),
            'dosage' => trim((string) ($data['dosage'] ?? '')),
            'shift' => trim((string) ($data['shift'] ?? '')),
            'sync_target' => (string) ($data['sync_target'] ?? 'local_only'),
            'route_name' => (string) $data['route_name'],
            'route_params' => (array) ($data['route_params'] ?? []),
        ];
    }

    private function formatDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if ($value instanceof CarbonInterface) {
            return $value->format('Y-m-d');
        }

        $clean = trim((string) $value);
        if ($clean === '' || in_array(strtoupper($clean), ['-', '--', '---', 'N/A', 'NULL'], true)) {
            return '';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $clean) === 1) {
            return substr($clean, 0, 10);
        }

        try {
            return Carbon::parse($clean)->format('Y-m-d');
        } catch (\Throwable) {
            return '';
        }
    }

    private function formatDateDisplay(?string $ymd): string
    {
        $clean = trim((string) $ymd);
        if ($clean === '') {
            return '';
        }

        try {
            return Carbon::parse($clean)->format('d M Y');
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function matchesSearch(array $item, string $needle): bool
    {
        $fields = [
            $item['station'],
            $item['plan_station'],
            $item['act_station'],
            $item['division_label'],
            $item['source_label'],
            $item['aircraft_registration'],
            $item['doc_no'],
            $item['task_card'],
            $item['title'],
            $item['description'],
            $item['category'],
            $item['wo_category'],
            $item['task_card_description'],
            $item['pn_picklist'],
            $item['remarks_ppc_to_lm'],
            $item['dmi_category'],
            $item['defer_type'],
            $item['dmi_description'],
            $item['pn_required'],
            $item['findings_description'],
            $item['part_number'],
            $item['part_description'],
            $item['remarks_text'],
            $item['reason_code'],
            $item['reason_text'],
            $item['operator'],
            $item['work_group'],
            $item['status'],
        ];

        foreach ($fields as $field) {
            if ($field !== '' && str_contains(mb_strtolower((string) $field), $needle)) {
                return true;
            }
        }

        return false;
    }
}
