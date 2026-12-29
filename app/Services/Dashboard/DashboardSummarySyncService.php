<?php

namespace App\Services\Dashboard;

use App\Models\DashboardModuleSnapshot;
use App\Models\DjaNsrdiR00;
use App\Models\Document;
use App\Models\RosterEntry;
use App\Models\SpecialistProject;
use App\Models\ToolEquipment;
use App\Models\User;
use App\Services\Kpi\AttentionList;
use App\Services\Kpi\DivisionStatus;
use App\Services\Kpi\ModuleTiles;
use App\Services\Kpi\OperationalCharts;
use App\Services\Kpi\OperationalPivot;
use App\Services\Kpi\ReportPeriod;
use App\Services\Kpi\RoleOverview;
use App\Services\Kpi\StationKpiService;
use App\Services\Roster\RosterManpowerService;
use App\Services\Roster\RosterScheduleRequestService;
use App\Services\Specialist\SpecialistSummaryService;
use App\Services\TransitCheck\TransitCheckReportService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Synchronizes and serves per-module summary snapshots so the main Dashboard Hub reads
 * pre-aggregated module summaries instead of scanning raw operational tables on every render.
 */
class DashboardSummarySyncService
{
    public const MODULE_ROLE_OVERVIEW = 'role_overview';

    public const MODULE_DIVISION_STATUS = 'division_status';

    public const MODULE_WORKFORCE = 'workforce_summary';

    public const MODULE_SUPPORT = 'support_summary';

    public const MODULE_KPI_DASHBOARD = 'kpi_dashboard';

    public const MODULE_OPERATIONS = 'ops_dashboard';

    public const DEFAULT_TTL_SECONDS = 1800;

    private const OPS_VERSION_CACHE_KEY = 'cbm_dashboard_ops_version';

    /** @var array<string, array<string, mixed>> */
    private static array $requestCache = [];

    private static ?bool $snapshotTableAvailable = null;

    /**
     * Retrieve a fresh module summary snapshot or compute and store it.
     *
     * @param  array<string, mixed>  $scopeParams
     * @param  callable(): array<string, mixed>  $builder
     * @return array<string, mixed>
     */
    public function getOrCompute(
        string $moduleKey,
        array $scopeParams,
        callable $builder,
        int $ttlSeconds = self::DEFAULT_TTL_SECONDS,
        bool $forceRefresh = false,
    ): array {
        $normalized = $this->normalizeScope($scopeParams);
        $scopeHash = hash('sha256', json_encode($normalized) ?: '');
        $memKey = "{$moduleKey}:{$scopeHash}";

        if (! $forceRefresh && isset(self::$requestCache[$memKey])) {
            return self::$requestCache[$memKey];
        }

        if (! $this->hasSnapshotTable()) {
            $payload = $builder();
            self::$requestCache[$memKey] = $payload;

            return $payload;
        }

        if (! $forceRefresh) {
            $snapshot = DashboardModuleSnapshot::query()
                ->where('module_key', $moduleKey)
                ->where('scope_hash', $scopeHash)
                ->whereNull('invalidated_at')
                ->where(function ($query): void {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->first();

            if ($snapshot !== null && is_array($snapshot->payload)) {
                self::$requestCache[$memKey] = $snapshot->payload;

                return $snapshot->payload;
            }
        }

        $payload = $builder();
        $now = now();

        try {
            DashboardModuleSnapshot::query()->updateOrCreate(
                [
                    'module_key' => $moduleKey,
                    'scope_hash' => $scopeHash,
                ],
                [
                    'scope_meta' => $normalized,
                    'payload' => $payload,
                    'synced_at' => $now,
                    'expires_at' => $now->copy()->addSeconds(max(30, $ttlSeconds)),
                    'invalidated_at' => null,
                ]
            );
        } catch (\Throwable) {
            // Tolerate transient SQLite write locks during concurrent dashboard requests.
        }

        self::$requestCache[$memKey] = $payload;

        return $payload;
    }

    /**
     * Invalidate specific modules so their next read or scheduled sync recomputes fresh data.
     *
     * @param  array<int, string>  $moduleKeys
     */
    public function invalidateModules(array $moduleKeys): void
    {
        self::$requestCache = [];

        if ($this->hasSnapshotTable() && $moduleKeys !== []) {
            DashboardModuleSnapshot::query()
                ->whereIn('module_key', $moduleKeys)
                ->whereNull('invalidated_at')
                ->update(['invalidated_at' => now()]);
        }

        if (in_array(self::MODULE_OPERATIONS, $moduleKeys, true)) {
            $this->bumpOpsCacheVersion();
        }
    }

    /**
     * Invalidate every module summary snapshot and bump the Operations tab cache version.
     */
    public function invalidateAll(): void
    {
        self::$requestCache = [];

        if ($this->hasSnapshotTable()) {
            DashboardModuleSnapshot::query()
                ->whereNull('invalidated_at')
                ->update(['invalidated_at' => now()]);
        }

        $this->bumpOpsCacheVersion();
    }

    /**
     * Compute the shared Operational Support module summary (R00, Transit, Specialist, Tools, Documents).
     *
     * @return array<string, int>|null
     */
    public function buildSupportSummary(): ?array
    {
        if (! Schema::hasTable('dja_nsrdi_r00s')) {
            return null;
        }

        $r00Total = DjaNsrdiR00::count();
        $r00Decided = DjaNsrdiR00::whereIn('readiness_status', ['OK', 'NOT OK'])->count();
        $r00Rate = $r00Decided > 0
            ? (int) round((DjaNsrdiR00::where('readiness_status', 'OK')->count() / $r00Decided) * 100)
            : 0;

        $transitSummary = app(TransitCheckReportService::class)->summaryCounts();
        $sp = app(SpecialistSummaryService::class)->summary();

        return [
            'r00_total' => $r00Total,
            'r00_rate' => $r00Rate,
            'transit_total' => $transitSummary['total'],
            'specialist_active' => (int) ($sp['on_progress'] ?? 0),
            'specialist_incoming' => (int) ($sp['incoming'] ?? 0),
            'specialist_in_repair' => (int) ($sp['in_repair'] ?? 0),
            'specialist_ready' => (int) ($sp['ready'] ?? 0),
            'specialist_aog' => (int) ($sp['aog_active'] ?? 0),
            'specialist_us_issues' => (int) ($sp['us_issues'] ?? 0),
            'specialist_daily_output' => (int) ($sp['production']['daily']['output'] ?? 0),
            'specialist_weekly_output' => (int) ($sp['production']['weekly']['output'] ?? 0),
            'specialist_monthly_output' => (int) ($sp['production']['monthly']['output'] ?? 0),
            'tools_available' => Schema::hasTable('tools_equipment') ? ToolEquipment::where('status', 'Available')->count() : 0,
            'documents_active' => Schema::hasTable('documents') ? Document::count() : 0,
        ];
    }

    /**
     * Compute the Workforce & Roster module summary for a station (or all stations when null).
     *
     * @return array<string, mixed>
     */
    public function buildWorkforceSummary(?string $station = null): array
    {
        $manpowerService = app(RosterManpowerService::class);
        $requestService = app(RosterScheduleRequestService::class);

        $today = now()->toDateString();
        $hasToday = RosterEntry::whereDate('work_date', $today)->exists();
        $latest = $hasToday ? $today : RosterEntry::max('work_date');
        $wfDate = $latest ? Carbon::parse($latest)->toDateString() : $today;

        $wfDaily = $manpowerService->dailySummary($wfDate, $station);
        $wfCross = $requestService->crossModuleSummary($wfDate, $station);
        $wfAlerts = $manpowerService->unrecordedRosterAlerts($wfDate, $wfDate, $station, capAtToday: false);
        $wfLeave = $manpowerService->leaveAndSickSummary($wfDate, $wfDate, $station);

        return [
            'date' => $wfDate,
            'station' => $station,
            'working' => (int) ($wfDaily['kpis']['working'] ?? 0),
            'training' => (int) ($wfDaily['kpis']['training'] ?? 0),
            'spd' => (int) ($wfDaily['kpis']['spd'] ?? 0),
            'assessment' => (int) ($wfDaily['kpis']['assessment'] ?? 0),
            'pending_requests' => (int) ($wfCross['total_pending'] ?? 0),
            'unresolved_alerts' => (int) ($wfAlerts['summary']['unresolved'] ?? 0),
            'cuti' => (int) ($wfLeave['cuti_count'] ?? 0),
            'sakit' => (int) ($wfLeave['sakit_count'] ?? 0),
        ];
    }

    /**
     * Pre-warm core module snapshots for the main Dashboard Hub so users get instant loads.
     *
     * @return array{synced: int, modules: array<int, string>, duration_ms: int}
     */
    public function syncAllModules(?User $referenceUser = null): array
    {
        $startedAt = microtime(true);
        $syncedModules = [];

        // Keep existing valid snapshots readable while recomputing to prevent cache stampedes
        // and SQLite write-lock timeouts for concurrent browser requests.
        self::$requestCache = [];

        // 1. Operational Support summary (R00, Transit, Specialist, Tools, Docs)
        $this->getOrCompute(
            self::MODULE_SUPPORT,
            ['scope' => 'global'],
            fn (): array => ['data' => $this->buildSupportSummary()],
            forceRefresh: true,
        );
        $syncedModules[] = self::MODULE_SUPPORT;

        // 2. Workforce & Roster summary (All stations)
        $this->getOrCompute(
            self::MODULE_WORKFORCE,
            ['station' => null, 'date' => now()->toDateString()],
            fn (): array => $this->buildWorkforceSummary(null),
            forceRefresh: true,
        );
        $syncedModules[] = self::MODULE_WORKFORCE;

        // 3. Division Status for CBM, Painting, Cleaning (default day anchor)
        $divisionService = app(DivisionStatus::class);
        $anchor = DivisionStatus::defaultAnchor();
        foreach (['cbm', 'painting', 'cleaning'] as $division) {
            foreach (['day', 'week', 'month'] as $period) {
                $prevAnchor = DivisionStatus::previousAnchor($period, $anchor);
                $this->getOrCompute(
                    self::MODULE_DIVISION_STATUS,
                    [
                        'division' => $division,
                        'period' => $period,
                        'anchor' => $anchor->toDateString(),
                        'stations' => null,
                    ],
                    fn (): array => [
                        'now' => $divisionService->build($division, $period, $anchor, null),
                        'before' => $divisionService->build($division, $period, $prevAnchor, null),
                    ],
                    forceRefresh: true,
                );
            }
        }
        $syncedModules[] = self::MODULE_DIVISION_STATUS;

        // 4. Role Overview & KPI Summary for global reference user (Manager / Super Admin)
        $actor = $referenceUser ?? User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['Super Admin', 'Manager', 'Deputy']))
            ->first();

        if ($actor !== null) {
            $today = now()->toDateString();
            $roles = $actor->getRoleNames()->sort()->values()->all();

            $this->getOrCompute(
                self::MODULE_ROLE_OVERVIEW,
                [
                    'roles' => $roles,
                    'stations' => null,
                    'date' => $today,
                ],
                fn (): array => app(RoleOverview::class)->build($actor),
                forceRefresh: true,
            );
            $syncedModules[] = self::MODULE_ROLE_OVERVIEW;

            $period = ReportPeriod::of('week', now());
            $this->getOrCompute(
                self::MODULE_KPI_DASHBOARD,
                [
                    'kind' => 'week',
                    'date' => $today,
                    'stations' => null,
                    'team' => 'ALL',
                    'user_roles' => $roles,
                ],
                function () use ($actor, $period): array {
                    $data = app(StationKpiService::class)->build($period, null, 'ALL');
                    $tiles = app(ModuleTiles::class)->build($actor, $period, null);
                    $attention = app(AttentionList::class)->build($actor, null);
                    $pivot = app(OperationalPivot::class)->build($actor, $period, null);
                    $charts = app(OperationalCharts::class)->build($pivot, $data['rows']);

                    return [
                        'data' => $data,
                        'tiles' => $tiles,
                        'attention' => $attention,
                        'pivot' => $pivot,
                        'charts' => $charts,
                    ];
                },
                forceRefresh: true,
            );
            $syncedModules[] = self::MODULE_KPI_DASHBOARD;
        }

        $this->bumpOpsCacheVersion();

        if ($this->hasSnapshotTable()) {
            try {
                DashboardModuleSnapshot::query()
                    ->where(function ($query): void {
                        $query->whereNotNull('invalidated_at')
                            ->orWhere('expires_at', '<', now()->subDay());
                    })
                    ->delete();
            } catch (\Throwable) {
                // Cleanup is best-effort and must not fail the sync cycle.
            }
        }

        return [
            'synced' => count($syncedModules),
            'modules' => $syncedModules,
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ];
    }

    public function lastSyncedAt(): ?Carbon
    {
        if (! $this->hasSnapshotTable()) {
            return null;
        }

        $latest = DashboardModuleSnapshot::query()
            ->whereNull('invalidated_at')
            ->max('synced_at');

        return $latest ? Carbon::parse($latest) : null;
    }

    public function opsCacheVersion(): int
    {
        return (int) Cache::get(self::OPS_VERSION_CACHE_KEY, 1);
    }

    public function bumpOpsCacheVersion(): int
    {
        $next = $this->opsCacheVersion() + 1;
        Cache::forever(self::OPS_VERSION_CACHE_KEY, $next);

        return $next;
    }

    public static function resetStaticState(): void
    {
        self::$requestCache = [];
        self::$snapshotTableAvailable = null;
    }

    private function hasSnapshotTable(): bool
    {
        if (self::$snapshotTableAvailable !== null) {
            return self::$snapshotTableAvailable;
        }

        self::$snapshotTableAvailable = Schema::hasTable('dashboard_module_snapshots');

        return self::$snapshotTableAvailable;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function normalizeScope(array $params): array
    {
        ksort($params);

        foreach ($params as $key => $value) {
            if (is_array($value)) {
                $params[$key] = $this->normalizeScope($value);
            }
        }

        return $params;
    }
}
