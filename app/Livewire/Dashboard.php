<?php

namespace App\Livewire;

use App\Helpers\RoleHelper;
use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\Employee;
use App\Models\IctFinding;
use App\Models\RegistryRecord;
use App\Models\SelfAudit;
use App\Models\SelfAuditDefect;
use App\Models\User;
use App\Services\Analytics\TopDefectsByAocService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Fumigation\FumigationMonitoringService;
use App\Services\Kpi\KpiScorecard;
use App\Services\Kpi\NsrdiPivotService;
use App\Services\Reporting\ReportingStationStatusService;
use App\Services\Roster\RosterManpowerService;
use App\Support\DashboardScope;
use App\Support\SchemaCache;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\On;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class Dashboard extends Component
{
    public string $period = 'daily';

    public string $selectedStation = '';

    public string $selectedArea = '';

    /** @var array<string, bool> */
    private static array $tableExistsCache = [];

    private function tableExists(string $table): bool
    {
        return self::$tableExistsCache[$table] ??= Schema::hasTable($table);
    }

    private function scope(): DashboardScope
    {
        $base = DashboardScope::for(auth()->user());

        if ($this->selectedStation !== '') {
            $sta = strtoupper(trim($this->selectedStation));
            if ($base->stations === null || in_array($sta, $base->stations, true)) {
                return new DashboardScope([$sta], $base->modules, $base->periods);
            }
        }

        if ($this->selectedArea !== '') {
            $areaStations = Cache::remember('cbm_korhub_area_stations_'.md5($this->selectedArea), 300, function () {
                return CbmStation::stationsForAreaOrKorhub($this->selectedArea);
            });

            if ($base->stations !== null) {
                $areaStations = array_values(array_intersect($areaStations, $base->stations));
            }

            return new DashboardScope($areaStations ?: ($base->stations ?? []), $base->modules, $base->periods);
        }

        return $base;
    }

    private function range(): array
    {
        $period = $this->effectivePeriod();

        $active = now()->hour >= 18 ? now() : now()->subDay();

        [$from, $to] = match ($period) {
            'weekly' => [$active->copy()->startOfWeek(), $active->copy()],
            'monthly' => [$active->copy()->startOfMonth(), $active->copy()],
            default => [$active->copy(), $active->copy()],
        };

        return [$from->format('Y-m-d'), $to->format('Y-m-d')];
    }

    /**
     * Bounds a Y-m-d range so both bare dates and datetime strings on the end day match.
     *
     * @return array{0: string, 1: string}
     */
    private function dateWindow(string $from, string $to): array
    {
        return [$from, $to.' 23:59:59'];
    }

    /** Range as full timestamps, for datetime columns such as created_at. */
    private function rangeTimestamps(): array
    {
        [$from, $to] = $this->range();

        return [$from.' 00:00:00', $to.' 23:59:59'];
    }

    /** Period actually used, limited to what the user's role may select. */
    public function effectivePeriod(): string
    {
        return in_array($this->period, $this->scope()->periods, true) ? $this->period : 'daily';
    }

    public function mount(): void
    {
        $hour = now()->hour;
        if ($hour >= 7 && $hour <= 9) {
            $activeDate = now()->hour >= 18 ? now()->format('Y-m-d') : now()->subDays(1)->format('Y-m-d');
            $missingCount = DB::table('wo_logs')
                ->where('is_submitted', false)
                ->where('status', '!=', 'Closed')
                ->where('date', '<=', $activeDate.' 23:59:59')
                ->where(fn ($q) => $q->whereNull('hold_reason_category')->orWhere('hold_reason_category', ''))
                ->count();

            if ($missingCount > 0) {
                $this->dispatch('swal:modal', [
                    'title' => 'Pengingat Pukul 07:00 - 09:00',
                    'text' => "Terdapat {$missingCount} log DJA berstatus Open yang belum dilengkapi alasan (reason). Harap segera dilengkapi sebelum batas waktu.",
                    'icon' => 'warning',
                ]);
            }
        }
    }

    private function has(string $module): bool
    {
        return in_array($module, $this->scope()->modules, true);
    }

    public function updatedPeriod(): void
    {
        $this->refreshDashboard();
    }

    public function updatedSelectedStation(): void
    {
        $this->refreshDashboard();
    }

    public function updatedSelectedArea(): void
    {
        $this->selectedStation = '';
        $this->refreshDashboard();
    }

    public function refreshDashboard(): void
    {
        $scope = $this->scope();
        $opsVersion = app(DashboardSummarySyncService::class)->opsCacheVersion();
        $opsDate = (now()->hour >= 18 ? now() : now()->subDay())->format('Y-m-d');
        $cacheKey = "cbm_dash_stats_v{$opsVersion}_".md5(json_encode([
            'u' => auth()->id(),
            'st' => $scope->stations,
            'p' => $this->period,
            'sel_st' => $this->selectedStation,
            'sel_ar' => $this->selectedArea,
            'd' => $opsDate,
        ]));
        Cache::forget($cacheKey.'_bundle');
        Cache::forget($cacheKey);
        Cache::forget($cacheKey.'_exec');
        Cache::forget($cacheKey.'_adv');
        Cache::forget($cacheKey.'_wf');
        Cache::forget($cacheKey.'_support');

        $stateKey = "cbm_dash_sub_v3_{$opsVersion}_".md5(json_encode([
            'st' => $scope->stations,
            'sel_st' => $this->selectedStation,
            'sel_ar' => $this->selectedArea,
            'has_kpi' => $this->has('kpi'),
            'has_ict' => $this->has('ict'),
            'date' => now()->toDateString(),
        ]));
        Cache::forget($stateKey.'_sub_bundle');

        $legacyStateKey = 'cbm_dash_sub_v2_'.md5(json_encode([
            'st' => $scope->stations,
            'sel_st' => $this->selectedStation,
            'sel_ar' => $this->selectedArea,
        ]));
        Cache::forget($legacyStateKey.'_heatmap');
        Cache::forget($legacyStateKey.'_kpi');
        Cache::forget($legacyStateKey.'_overall');

        $this->dispatch('dashboard-updated');
    }

    private function applyStationFilter($query, string $table, ?string $djaJoinTable = null, bool $excludeIrr = true)
    {
        $scope = $this->scope();
        if (in_array($table, ['wo_logs', 'dmi_logs', 'nsrdi_logs'], true)) {
            $allowedStations = NsrdiPivotService::masterStations($scope->stations);
            if ($allowedStations === []) {
                return $query->whereRaw('1 = 0');
            }

            if ($djaJoinTable) {
                $staExpr = "UPPER(COALESCE(NULLIF(TRIM({$table}.act_station), ''), NULLIF(TRIM({$table}.plan_station), ''), NULLIF(TRIM({$djaJoinTable}.station), '')))";
            } else {
                $staExpr = "UPPER(COALESCE(NULLIF(TRIM({$table}.act_station), ''), NULLIF(TRIM({$table}.plan_station), ''), COALESCE((SELECT TRIM(_d.station) FROM daily_job_assignments _d WHERE _d.id = {$table}.dja_id LIMIT 1), '')))";
            }

            $query->whereIn(DB::raw($staExpr), $allowedStations);

            if ($djaJoinTable) {
                $query->where(function ($q) use ($table, $djaJoinTable): void {
                    $q->whereNull("{$table}.dja_id")
                        ->orWhereNull("{$djaJoinTable}.deleted_at");
                });
            } else {
                $query->where(function ($q) use ($table): void {
                    $q->whereNull("{$table}.dja_id")
                        ->orWhereExists(function ($sub) use ($table): void {
                            $sub->select(DB::raw(1))
                                ->from('daily_job_assignments as _dja')
                                ->whereColumn('_dja.id', "{$table}.dja_id")
                                ->whereNull('_dja.deleted_at');
                        });
                });
            }

            if ($excludeIrr) {
                $query->where(function ($q) use ($table) {
                    $q->whereNull("{$table}.hold_reason_category")
                        ->orWhereRaw("UPPER(TRIM({$table}.hold_reason_category)) <> 'IRR'");
                });
                if ($table !== 'dmi_logs') {
                    $query->where(function ($q) use ($table) {
                        $q->whereNull("{$table}.code_open")
                            ->orWhereRaw("UPPER(TRIM({$table}.code_open)) <> 'IRR'");
                    });
                }
            }

            return $query;
        }

        if ($scope->stations === null) {
            return $query;
        }

        if ($djaJoinTable) {
            $query->whereIn("{$djaJoinTable}.station", $scope->stations);
        } else {
            $column = match ($table) {
                'cml_logs', 'aircraft_cleanings' => 'station',
                default => null,
            };
            if ($column) {
                $query->whereIn("{$table}.{$column}", $scope->stations);
            }
        }

        return $query;
    }

    private function applyCbmNsrdiFilter($query, string $table = 'nsrdi_logs')
    {
        return $query->whereRaw("UPPER(TRIM(COALESCE({$table}.category, 'CBM'))) <> 'PAINTING'");
    }

    private function getDashboardStats(): array
    {
        $scope = $this->scope();
        [$from, $to] = $this->range();
        $activeCarbon = now()->hour >= 18 ? now() : now()->subDays(1);
        $targetDate = $activeCarbon->format('Y-m-d');

        // ─── 1. WO (Planned & Unplanned) ────────────────────────────────────
        $woAgg = $this->applyStationFilter(DB::table('wo_logs'), 'wo_logs')
            ->whereBetween('date', $this->dateWindow($from, $to))
            ->selectRaw("
                SUM(CASE WHEN dja_id IS NOT NULL THEN 1 ELSE 0 END) as dja_total,
                SUM(CASE WHEN dja_id IS NOT NULL AND LOWER(TRIM(COALESCE(status, ''))) <> 'closed' THEN 1 ELSE 0 END) as dja_open,
                SUM(CASE WHEN dja_id IS NOT NULL AND LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as dja_closed,
                SUM(CASE WHEN dja_id IS NULL THEN 1 ELSE 0 END) as unplanned_total
            ")->first();

        $wo_dja_total = (int) ($woAgg->dja_total ?? 0);
        $wo_dja_open = (int) ($woAgg->dja_open ?? 0);
        $wo_dja_closed = (int) ($woAgg->dja_closed ?? 0);
        // Unplanned tasks have no open status; all unplanned items are closed upon recording
        $wo_unplanned_total = (int) ($woAgg->unplanned_total ?? 0);
        $wo_unplanned_open = 0;
        $wo_unplanned_closed = $wo_unplanned_total;

        // ─── 2. DMI (Planned & Unplanned) ───────────────────────────────────
        $dmiAgg = $this->applyStationFilter(DB::table('dmi_logs'), 'dmi_logs')
            ->whereBetween('date', $this->dateWindow($from, $to))
            ->selectRaw("
                SUM(CASE WHEN dja_id IS NOT NULL THEN 1 ELSE 0 END) as dja_total,
                SUM(CASE WHEN dja_id IS NOT NULL AND LOWER(TRIM(COALESCE(status, ''))) <> 'closed' THEN 1 ELSE 0 END) as dja_open,
                SUM(CASE WHEN dja_id IS NOT NULL AND LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as dja_closed,
                SUM(CASE WHEN dja_id IS NULL THEN 1 ELSE 0 END) as unplanned_total
            ")->first();

        $dmi_dja_total = (int) ($dmiAgg->dja_total ?? 0);
        $dmi_dja_open = (int) ($dmiAgg->dja_open ?? 0);
        $dmi_dja_closed = (int) ($dmiAgg->dja_closed ?? 0);
        $dmi_unplanned_total = (int) ($dmiAgg->unplanned_total ?? 0);
        $dmi_unplanned_open = 0;
        $dmi_unplanned_closed = $dmi_unplanned_total;

        // ─── 3. NSRDI CBM Planned (plan_date) & Unplanned (COALESCE plan_date/report_date) ───
        $nsrdiDjaAgg = $this->applyCbmNsrdiFilter(
            $this->applyStationFilter(DB::table('nsrdi_logs'), 'nsrdi_logs')
        )
            ->whereBetween('plan_date', $this->dateWindow($from, $to))
            ->whereNotNull('dja_id')
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) <> 'closed' THEN 1 ELSE 0 END) as open_count,
                SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count
            ")->first();

        $nsrdi_dja_total = (int) ($nsrdiDjaAgg->total ?? 0);
        $nsrdi_dja_open = (int) ($nsrdiDjaAgg->open_count ?? 0);
        $nsrdi_dja_closed = (int) ($nsrdiDjaAgg->closed_count ?? 0);

        $nsrdiUnplannedAgg = $this->applyCbmNsrdiFilter(
            $this->applyStationFilter(DB::table('nsrdi_logs'), 'nsrdi_logs')
        )
            ->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$from, $to])
            ->whereNull('dja_id')
            ->selectRaw('COUNT(*) as total')->first();

        $nsrdi_unplanned_total = (int) ($nsrdiUnplannedAgg->total ?? 0);
        $nsrdi_unplanned_open = 0;
        $nsrdi_unplanned_closed = $nsrdi_unplanned_total;

        // ─── 4. CML (All CML sub-types: CML Defect, Transit Check CBM, DBI, Other) ───
        $cmlAgg = $this->applyStationFilter(DB::table('cml_logs'), 'cml_logs')
            ->whereBetween('date', $this->dateWindow($from, $to))
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) <> 'closed' THEN 1 ELSE 0 END) as open_count,
                SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count
            ")->first();

        $cml_total = (int) ($cmlAgg->total ?? 0);
        $cml_open = (int) ($cmlAgg->open_count ?? 0);
        $cml_closed = (int) ($cmlAgg->closed_count ?? 0);

        // ─── 5. ICT Findings ────────────────────────────────────────────────
        $hasIct = $this->has('ict');
        $ictAgg = $hasIct ? DB::table('ict_findings')
            ->whereBetween('date', $this->dateWindow($from, $to))
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) <> 'closed' THEN 1 ELSE 0 END) as open_count,
                SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count
            ")->first() : null;

        $ict_total = (int) ($ictAgg->total ?? 0);
        $ict_open = (int) ($ictAgg->open_count ?? 0);
        $ict_closed = (int) ($ictAgg->closed_count ?? 0);

        // ICT breakdown by operator (daily)
        $ict_breakdown_raw = DB::table('ict_findings')
            ->select(
                'operator',
                DB::raw("SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) <> 'closed' THEN 1 ELSE 0 END) as open_count"),
                DB::raw("SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count"),
                DB::raw('COUNT(*) as total_count')
            )
            ->whereBetween('date', $this->dateWindow($from, $to))
            ->when(! $hasIct, fn ($q) => $q->whereRaw('1 = 0'))
            ->groupBy('operator')
            ->get();

        $ict_breakdown = [];
        foreach ($ict_breakdown_raw as $item) {
            $op = $item->operator ?: 'Unknown';
            $ict_breakdown[$op] = [
                'open' => $item->open_count,
                'closed' => $item->closed_count,
                'total' => $item->total_count,
            ];
        }

        // ICT monthly chart
        $monthStart = $activeCarbon->copy()->startOfMonth()->format('Y-m-d');
        $monthEnd = $activeCarbon->copy()->endOfMonth()->format('Y-m-d');

        $ict_monthly_raw = DB::table('ict_findings')
            ->select(
                'operator',
                DB::raw("SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) <> 'closed' THEN 1 ELSE 0 END) as open_count"),
                DB::raw("SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count")
            )
            ->whereBetween('date', $this->dateWindow($monthStart, $monthEnd))
            ->when(! $hasIct, fn ($q) => $q->whereRaw('1 = 0'))
            ->groupBy('operator')
            ->get();

        $ict_charts = [
            'daily' => ['labels' => [], 'open' => [], 'closed' => []],
            'monthly' => ['labels' => [], 'open' => [], 'closed' => []],
        ];

        foreach ($ict_breakdown as $op => $data) {
            $ict_charts['daily']['labels'][] = $op;
            $ict_charts['daily']['open'][] = $data['open'];
            $ict_charts['daily']['closed'][] = $data['closed'];
        }

        foreach ($ict_monthly_raw as $item) {
            $op = $item->operator ?: 'Unknown';
            $ict_charts['monthly']['labels'][] = $op;
            $ict_charts['monthly']['open'][] = $item->open_count;
            $ict_charts['monthly']['closed'][] = $item->closed_count;
        }

        // â”€â”€â”€ 4b. IMS & Repair â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        [$tsFrom, $tsTo] = $this->rangeTimestamps();
        $hasIms = $this->has('ims');
        // Stock is warehouse-wide (locations have no station), so IMS figures are not station-filtered.
        // Source of truth is the stock movement log: it covers requests, direct receipts, transfers, adjustments, loan
        // returns and repair returns alike.
        $imsMoves = fn () => DB::table('ims_stock_movements')->whereBetween('created_at', [$tsFrom, $tsTo]);

        $ims_transactions = $hasIms ? $imsMoves()->count() : 0;
        $ims_transactions_in = $hasIms ? $imsMoves()->whereIn('movement_type', ['in', 'loan_return', 'repair_return'])->count() : 0;
        $ims_transactions_out = $hasIms ? $imsMoves()->where('movement_type', 'out')->count() : 0;

        $repair_waiting = $hasIms ? DB::table('ims_repair_waiting')->whereNull('deleted_at')->count() : 0;
        $repair_progress = $hasIms ? DB::table('ims_repair_in_progress')->whereNull('deleted_at')->count() : 0;
        $repair_completed_today = $hasIms ? DB::table('ims_repair_completed')->whereBetween('completed_at', [$tsFrom, $tsTo])->count() : 0;
        $repair_completed_all = $hasIms ? DB::table('ims_repair_completed')->count() : 0;

        // â”€â”€â”€ 5. Aggregations â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $dja_total_laporan = $wo_dja_total + $dmi_dja_total + $nsrdi_dja_total;
        $dja_total_closed = $wo_dja_closed + $dmi_dja_closed + $nsrdi_dja_closed;
        $dja_total_open = $wo_dja_open + $dmi_dja_open + $nsrdi_dja_open;
        $dja_close_rate = $dja_total_laporan > 0
            ? round(($dja_total_closed / $dja_total_laporan) * 100)
            : 0;

        $unplanned_total = $wo_unplanned_total + $dmi_unplanned_total + $nsrdi_unplanned_total;
        $unplanned_closed = $wo_unplanned_closed + $dmi_unplanned_closed + $nsrdi_unplanned_closed;
        $unplanned_open = $wo_unplanned_open + $dmi_unplanned_open + $nsrdi_unplanned_open;
        $unplanned_close_rate = $unplanned_total > 0
            ? round(($unplanned_closed / $unplanned_total) * 100)
            : 0;

        // â”€â”€â”€ 5B. Consolidated Planning Workload â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $planningWorkload = [
            'wo' => [
                'dja_deploy' => $wo_dja_total,
                'dja_closed' => $wo_dja_closed,
                'dja_open' => $wo_dja_open,
                'dja_rate' => $wo_dja_total > 0 ? round(($wo_dja_closed / $wo_dja_total) * 100) : 0,
                'unplanned_total' => $wo_unplanned_total,
                'unplanned_closed' => $wo_unplanned_closed,
                'unplanned_open' => $wo_unplanned_open,
                'unplanned_rate' => $wo_unplanned_total > 0 ? round(($wo_unplanned_closed / $wo_unplanned_total) * 100) : 0,
                'total' => $wo_dja_total + $wo_unplanned_total,
                'closed' => $wo_dja_closed + $wo_unplanned_closed,
                'open' => $wo_dja_open + $wo_unplanned_open,
                'rate' => ($wo_dja_total + $wo_unplanned_total) > 0 ? round((($wo_dja_closed + $wo_unplanned_closed) / ($wo_dja_total + $wo_unplanned_total)) * 100) : 0,
            ],
            'dmi' => [
                'dja_deploy' => $dmi_dja_total,
                'dja_closed' => $dmi_dja_closed,
                'dja_open' => $dmi_dja_open,
                'dja_rate' => $dmi_dja_total > 0 ? round(($dmi_dja_closed / $dmi_dja_total) * 100) : 0,
                'unplanned_total' => $dmi_unplanned_total,
                'unplanned_closed' => $dmi_unplanned_closed,
                'unplanned_open' => $dmi_unplanned_open,
                'unplanned_rate' => $dmi_unplanned_total > 0 ? round(($dmi_unplanned_closed / $dmi_unplanned_total) * 100) : 0,
                'total' => $dmi_dja_total + $dmi_unplanned_total,
                'closed' => $dmi_dja_closed + $dmi_unplanned_closed,
                'open' => $dmi_dja_open + $dmi_unplanned_open,
                'rate' => ($dmi_dja_total + $dmi_unplanned_total) > 0 ? round((($dmi_dja_closed + $dmi_unplanned_closed) / ($dmi_dja_total + $dmi_unplanned_total)) * 100) : 0,
            ],
            'nsrdi' => [
                'dja_deploy' => $nsrdi_dja_total,
                'dja_closed' => $nsrdi_dja_closed,
                'dja_open' => $nsrdi_dja_open,
                'dja_rate' => $nsrdi_dja_total > 0 ? round(($nsrdi_dja_closed / $nsrdi_dja_total) * 100) : 0,
                'unplanned_total' => $nsrdi_unplanned_total,
                'unplanned_closed' => $nsrdi_unplanned_closed,
                'unplanned_open' => $nsrdi_unplanned_open,
                'unplanned_rate' => $nsrdi_unplanned_total > 0 ? round(($nsrdi_unplanned_closed / $nsrdi_unplanned_total) * 100) : 0,
                'total' => $nsrdi_dja_total + $nsrdi_unplanned_total,
                'closed' => $nsrdi_dja_closed + $nsrdi_unplanned_closed,
                'open' => $nsrdi_dja_open + $nsrdi_unplanned_open,
                'rate' => ($nsrdi_dja_total + $nsrdi_unplanned_total) > 0 ? round((($nsrdi_dja_closed + $nsrdi_unplanned_closed) / ($nsrdi_dja_total + $nsrdi_unplanned_total)) * 100) : 0,
            ],
            'total_dja' => [
                'deploy' => $dja_total_laporan,
                'closed' => $dja_total_closed,
                'open' => $dja_total_open,
                'rate' => $dja_close_rate,
            ],
            'total_unplanned' => [
                'total' => $unplanned_total,
                'closed' => $unplanned_closed,
                'open' => $unplanned_open,
                'rate' => $unplanned_close_rate,
            ],
            'total_consolidated' => [
                'total' => $dja_total_laporan + $unplanned_total,
                'closed' => $dja_total_closed + $unplanned_closed,
                'open' => $dja_total_open + $unplanned_open,
                'rate' => ($dja_total_laporan + $unplanned_total) > 0 ? round((($dja_total_closed + $unplanned_closed) / ($dja_total_laporan + $unplanned_total)) * 100) : 0,
            ],
        ];

        // â”€â”€â”€ 6. Station Stats & Tabbed Station Breakdown â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $stationsList = [
            'CGK', 'HLP', 'SUB', 'KNO', 'UPG', 'MDC', 'BPN',
            'AMQ', 'SRG', 'PLM', 'DPS', 'KOE', 'LOP', 'SOC',
            'PDG', 'BTH', 'YIA', 'PKU',
        ];

        // Structure per station:
        // 'dja' => ['all' => [deploy, closed, open], 'wo' => [...], 'nsrdi' => [...], 'dmi' => [...]]
        // 'consolidated' => ['all' => [...], 'wo' => [...], 'nsrdi' => [...], 'dmi' => [...]]
        $stationGrid = [
            'dja' => ['all' => [], 'wo' => [], 'nsrdi' => [], 'dmi' => []],
            'consolidated' => ['all' => [], 'wo' => [], 'nsrdi' => [], 'dmi' => []],
        ];

        $stationStats = [];
        foreach ($stationsList as $s) {
            $stationStats[$s] = [
                'total' => 0,
                'closed' => 0,
                'open' => 0,
                'details' => [
                    'wo' => ['closed' => 0, 'open' => 0],
                    'dmi' => ['closed' => 0, 'open' => 0],
                    'nsrdi' => ['closed' => 0, 'open' => 0],
                    'ac_gc' => ['closed' => 0, 'open' => 0],
                    'ac_dci' => ['closed' => 0, 'open' => 0],
                    'ac_dce' => ['closed' => 0, 'open' => 0],
                    'ac_tc' => ['closed' => 0, 'open' => 0],
                ],
            ];

            foreach (['all', 'wo', 'nsrdi', 'dmi'] as $k) {
                $stationGrid['dja'][$k][$s] = ['deploy' => 0, 'closed' => 0, 'open' => 0];
                $stationGrid['consolidated'][$k][$s] = ['deploy' => 0, 'closed' => 0, 'open' => 0];
            }
        }

        // 6A. DJA Station Data
        $djaLogTables = [
            'wo_logs' => 'date',
            'dmi_logs' => 'date',
            'nsrdi_logs' => 'plan_date',
        ];

        foreach ($djaLogTables as $table => $dateCol) {
            $type = str_replace('_logs', '', $table);

            $djaQuery = $this->applyStationFilter(
                DB::table($table)
                    ->join('daily_job_assignments', "{$table}.dja_id", '=', 'daily_job_assignments.id')
                    ->whereNull('daily_job_assignments.deleted_at'),
                $table,
                'daily_job_assignments'
            );
            if ($table === 'nsrdi_logs') {
                $this->applyCbmNsrdiFilter($djaQuery, 'nsrdi_logs');
            }
            $djaData = $djaQuery
                ->select(
                    DB::raw("COALESCE(NULLIF(TRIM({$table}.act_station), ''), NULLIF(TRIM({$table}.plan_station), ''), daily_job_assignments.station) as station"),
                    DB::raw('COUNT(*) as total'),
                    DB::raw("SUM(CASE WHEN LOWER(TRIM(COALESCE({$table}.status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count"),
                    DB::raw("SUM(CASE WHEN LOWER(TRIM(COALESCE({$table}.status, ''))) <> 'closed' THEN 1 ELSE 0 END) as open_count")
                )
                ->whereBetween("{$table}.{$dateCol}", $this->dateWindow($from, $to))
                ->groupBy(DB::raw("COALESCE(NULLIF(TRIM({$table}.act_station), ''), NULLIF(TRIM({$table}.plan_station), ''), daily_job_assignments.station)"))
                ->get();

            foreach ($djaData as $row) {
                $station = strtoupper(trim((string) $row->station)) ?: 'Unknown';
                if (! in_array($station, $stationsList, true)) {
                    continue;
                }
                $tot = (int) $row->total;
                $cls = (int) $row->closed_count;
                $opn = (int) $row->open_count;

                // DJA mode
                $stationGrid['dja'][$type][$station]['deploy'] += $tot;
                $stationGrid['dja'][$type][$station]['closed'] += $cls;
                $stationGrid['dja'][$type][$station]['open'] += $opn;

                $stationGrid['dja']['all'][$station]['deploy'] += $tot;
                $stationGrid['dja']['all'][$station]['closed'] += $cls;
                $stationGrid['dja']['all'][$station]['open'] += $opn;

                // Consolidated mode base
                $stationGrid['consolidated'][$type][$station]['deploy'] += $tot;
                $stationGrid['consolidated'][$type][$station]['closed'] += $cls;
                $stationGrid['consolidated'][$type][$station]['open'] += $opn;

                $stationGrid['consolidated']['all'][$station]['deploy'] += $tot;
                $stationGrid['consolidated']['all'][$station]['closed'] += $cls;
                $stationGrid['consolidated']['all'][$station]['open'] += $opn;

                // Legacy stationStats
                $stationStats[$station]['total'] += $tot;
                $stationStats[$station]['closed'] += $cls;
                $stationStats[$station]['open'] += $opn;
                $stationStats[$station]['details'][$type]['closed'] += $cls;
                $stationStats[$station]['details'][$type]['open'] += $opn;
            }
        }

        // 6B. Unplanned Station Data (Consolidated into stationGrid['consolidated'])
        $unplannedLogConfigs = [
            'wo' => ['table' => 'wo_logs', 'dateCol' => 'date'],
            'dmi' => ['table' => 'dmi_logs', 'dateCol' => 'date'],
            'nsrdi' => ['table' => 'nsrdi_logs', 'dateCol' => 'report_date'],
        ];

        foreach ($unplannedLogConfigs as $type => $cfg) {
            $tbl = $cfg['table'];
            $dCol = $cfg['dateCol'];

            $unpQuery = $this->applyStationFilter(DB::table($tbl), $tbl)
                ->whereNull('dja_id');

            if ($type === 'nsrdi') {
                $this->applyCbmNsrdiFilter($unpQuery, 'nsrdi_logs');
                $unpQuery->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$from, $to]);
            } else {
                $unpQuery->whereBetween($dCol, $this->dateWindow($from, $to));
            }

            $unpStationExpr = "UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), '')))";
            $unpData = $unpQuery
                ->select(
                    DB::raw("{$unpStationExpr} as station"),
                    DB::raw('COUNT(*) as total')
                )
                ->groupBy(DB::raw($unpStationExpr))
                ->get();

            foreach ($unpData as $row) {
                $station = strtoupper(trim((string) $row->station)) ?: 'Unknown';
                if (! in_array($station, $stationsList, true)) {
                    continue;
                }
                $tot = (int) $row->total;

                $stationGrid['consolidated'][$type][$station]['deploy'] += $tot;
                $stationGrid['consolidated'][$type][$station]['closed'] += $tot;

                $stationGrid['consolidated']['all'][$station]['deploy'] += $tot;
                $stationGrid['consolidated']['all'][$station]['closed'] += $tot;
            }
        }

        // Aircraft Cleaning station stats (uses own station column)
        $acStationData = $this->applyStationFilter(DB::table('aircraft_cleanings'), 'aircraft_cleanings')
            ->select(
                'station',
                'type',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count"),
                DB::raw("SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) <> 'closed' THEN 1 ELSE 0 END) as open_count")
            )
            ->whereBetween('date', $this->dateWindow($from, $to))
            ->groupBy('station', 'type')
            ->get();

        $acTypeMap = ['General' => 'ac_gc', 'DCI' => 'ac_dci', 'DCE' => 'ac_dce', 'Transit' => 'ac_tc'];

        foreach ($acStationData as $row) {
            $station = $row->station ?: 'Unknown';
            if (! isset($stationStats[$station])) {
                continue;
            }
            $acType = $acTypeMap[$row->type] ?? null;

            $stationStats[$station]['total'] += $row->total;
            $stationStats[$station]['closed'] += $row->closed_count;
            $stationStats[$station]['open'] += $row->open_count;

            if ($acType) {
                $stationStats[$station]['details'][$acType]['closed'] += $row->closed_count;
                $stationStats[$station]['details'][$acType]['open'] += $row->open_count;
            }
        }

        // â”€â”€â”€ 7. 7-Day Trend â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $trendLabels = [];

        $targetDates = [];
        $periodMode = $this->effectivePeriod();
        $loopCount = match ($periodMode) {
            'weekly' => 8, 'monthly' => 6, default => 7
        };

        $trendCmlClosed = array_fill(0, $loopCount, 0);
        $trendAcTotal = array_fill(0, $loopCount, 0);
        $trendDja = array_fill(0, $loopCount, 0);
        $trendUnplanned = array_fill(0, $loopCount, 0);
        $trendClosed = array_fill(0, $loopCount, 0);
        $trendManHours = array_fill(0, $loopCount, 0.0);

        for ($i = $loopCount - 1; $i >= 0; $i--) {
            if ($periodMode === 'weekly') {
                $d = $activeCarbon->copy()->subWeeks($i);
                $trendLabels[] = 'W'.$d->weekOfYear;
                $targetDates[] = [$d->copy()->startOfWeek()->format('Y-m-d'), $d->copy()->endOfWeek()->format('Y-m-d')];
            } elseif ($periodMode === 'monthly') {
                $d = $activeCarbon->copy()->subMonths($i);
                $trendLabels[] = $d->translatedFormat('M Y');
                $targetDates[] = [$d->copy()->startOfMonth()->format('Y-m-d'), $d->copy()->endOfMonth()->format('Y-m-d')];
            } else {
                $d = $activeCarbon->copy()->subDays($i);
                $trendLabels[] = $d->translatedFormat('d M');
                $targetDates[] = [$d->format('Y-m-d'), $d->format('Y-m-d')];
            }
        }

        $getDayIndex = function (string $dateStr) use ($targetDates): int {
            $dateStr = substr($dateStr, 0, 10);
            foreach ($targetDates as $idx => $range) {
                if ($dateStr >= $range[0] && $dateStr <= $range[1]) {
                    return $idx;
                }
            }

            return -1;
        };

        $startDateStr = $targetDates[0][0];
        $endDateStr = $targetDates[$loopCount - 1][1];

        // CML closed trend
        $cmlTrend = $this->applyStationFilter(DB::table('cml_logs'), 'cml_logs')
            ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) = ?", ['closed'])
            ->whereBetween('date', $this->dateWindow($startDateStr, $endDateStr))
            ->select('date', DB::raw('COUNT(*) as total'))
            ->groupBy('date')
            ->pluck('total', 'date');

        foreach ($cmlTrend as $dateVal => $count) {
            $idx = $getDayIndex((string) $dateVal);
            if ($idx >= 0) {
                $trendCmlClosed[$idx] += (int) $count;
            }
        }

        // Aircraft Cleaning trend
        $acTrend = $this->applyStationFilter(DB::table('aircraft_cleanings'), 'aircraft_cleanings')
            ->whereBetween('date', $this->dateWindow($startDateStr, $endDateStr))
            ->select('date', DB::raw('COUNT(*) as total'))
            ->groupBy('date')
            ->pluck('total', 'date');

        foreach ($acTrend as $dateVal => $count) {
            $idx = $getDayIndex((string) $dateVal);
            if ($idx >= 0) {
                $trendAcTotal[$idx] += (int) $count;
            }
        }

        // DJA and Unplanned trend
        foreach (['wo_logs', 'dmi_logs'] as $t) {
            $logs = $this->applyStationFilter(DB::table($t), $t)
                ->whereBetween('date', $this->dateWindow($startDateStr, $endDateStr))
                ->select(
                    'date as the_date',
                    DB::raw('SUM(CASE WHEN dja_id IS NOT NULL THEN 1 ELSE 0 END) as dja_count'),
                    DB::raw('SUM(CASE WHEN dja_id IS NULL THEN 1 ELSE 0 END) as unplanned_count'),
                    DB::raw("SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count"),
                    DB::raw('SUM(COALESCE(man_hour, 0)) as man_hours')
                )
                ->groupBy('the_date')
                ->get();

            foreach ($logs as $row) {
                $idx = $getDayIndex((string) $row->the_date);
                if ($idx >= 0) {
                    $trendDja[$idx] += (int) $row->dja_count;
                    $trendUnplanned[$idx] += (int) $row->unplanned_count;
                    $trendClosed[$idx] += (int) $row->closed_count;
                    if ($t === 'wo_logs') {
                        $trendManHours[$idx] += (float) $row->man_hours;
                    }
                }
            }
        }

        // NSRDI trend: DJA uses plan_date; unplanned uses COALESCE(plan_date, report_date) (CBM only)
        $nsrdiDja = $this->applyCbmNsrdiFilter(
            $this->applyStationFilter(DB::table('nsrdi_logs'), 'nsrdi_logs')
        )
            ->whereNotNull('dja_id')
            ->whereBetween('plan_date', $this->dateWindow($startDateStr, $endDateStr))
            ->select('plan_date as the_date', DB::raw('COUNT(*) as total'), DB::raw("SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count"))
            ->groupBy('plan_date')
            ->get();

        foreach ($nsrdiDja as $row) {
            $idx = $getDayIndex((string) $row->the_date);
            if ($idx >= 0) {
                $trendDja[$idx] += (int) $row->total;
                $trendClosed[$idx] += (int) $row->closed_count;
            }
        }

        $nsrdiUnplanned = $this->applyCbmNsrdiFilter(
            $this->applyStationFilter(DB::table('nsrdi_logs'), 'nsrdi_logs')
        )
            ->whereNull('dja_id')
            ->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$startDateStr, $endDateStr])
            ->select(DB::raw('DATE(COALESCE(plan_date, report_date)) as the_date'), DB::raw('COUNT(*) as total'), DB::raw("SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count"))
            ->groupBy(DB::raw('DATE(COALESCE(plan_date, report_date))'))
            ->get();

        foreach ($nsrdiUnplanned as $row) {
            $idx = $getDayIndex((string) $row->the_date);
            if ($idx >= 0) {
                $trendUnplanned[$idx] += (int) $row->total;
                $trendClosed[$idx] += (int) $row->closed_count;
            }
        }

        // â”€â”€â”€ 8. Aircraft Cleaning Detail (today) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $ac_raw = $this->applyStationFilter(DB::table('aircraft_cleanings'), 'aircraft_cleanings')
            ->whereBetween('date', $this->dateWindow($from, $to))
            ->select(
                'type',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count"),
                DB::raw("SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) <> 'closed' THEN 1 ELSE 0 END) as open_count")
            )
            ->groupBy('type')
            ->get()
            ->keyBy('type');

        $acGet = fn ($type, $key) => (int) ($ac_raw->get($type)?->{$key} ?? 0);

        $ac_total = (int) $ac_raw->sum('total');
        $ac_closed = (int) $ac_raw->sum('closed_count');
        $ac_open = (int) $ac_raw->sum('open_count');

        $ac_gc_total = $acGet('General', 'total');
        $ac_gc_closed = $acGet('General', 'closed_count');
        $ac_gc_open = $acGet('General', 'open_count');

        $ac_dci_total = $acGet('DCI', 'total');
        $ac_dci_closed = $acGet('DCI', 'closed_count');
        $ac_dci_open = $acGet('DCI', 'open_count');

        $ac_dce_total = $acGet('DCE', 'total');
        $ac_dce_closed = $acGet('DCE', 'closed_count');
        $ac_dce_open = $acGet('DCE', 'open_count');

        $ac_tc_total = $acGet('Transit', 'total');
        $ac_tc_closed = $acGet('Transit', 'closed_count');
        $ac_tc_open = $acGet('Transit', 'open_count');

        // AC close rates
        $ac_close_rate = $ac_total > 0 ? round(($ac_closed / $ac_total) * 100) : 0;
        $ac_gc_close_rate = $ac_gc_total > 0 ? round(($ac_gc_closed / $ac_gc_total) * 100) : 0;
        $ac_dci_close_rate = $ac_dci_total > 0 ? round(($ac_dci_closed / $ac_dci_total) * 100) : 0;
        $ac_dce_close_rate = $ac_dce_total > 0 ? round(($ac_dce_closed / $ac_dce_total) * 100) : 0;
        $ac_tc_close_rate = $ac_tc_total > 0 ? round(($ac_tc_closed / $ac_tc_total) * 100) : 0;

        // AC per operator (monthly)
        $acMonthlyByOperator = $this->applyStationFilter(DB::table('aircraft_cleanings'), 'aircraft_cleanings')
            ->select(
                'operator',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count")
            )
            ->whereBetween('date', $this->dateWindow($monthStart, $monthEnd))
            ->groupBy('operator')
            ->get();

        $acOperatorChart = ['labels' => [], 'total' => [], 'closed' => []];
        foreach ($acMonthlyByOperator as $row) {
            $acOperatorChart['labels'][] = $row->operator ?: 'Unknown';
            $acOperatorChart['total'][] = $row->total;
            $acOperatorChart['closed'][] = $row->closed_count;
        }

        // â”€â”€â”€ 9. Man Power & Man Hours â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        // only roles that exist: asking Spatie for a missing role throws, which would take the whole dashboard down
        $picRoles = Role::whereIn('name', RoleHelper::ALL_PIC)->pluck('name')->all();
        $man_power = $picRoles === [] ? 0 : User::role($picRoles)
            ->when($scope->stations, fn ($q) => $q->whereIn('station', $scope->stations))
            ->count();
        $man_hours = $this->applyStationFilter(DB::table('wo_logs'), 'wo_logs')->whereBetween('date', $this->dateWindow($from, $to))->sum('man_hour') ?: 0;

        // â”€â”€â”€ 10. NSRDI Overdue (Open & past due_date) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $nsrdiOverdueMap = [
            'Batik Air' => 0,
            'Lion Air' => 0,
            'Super Air Jet' => 0,
            'Wings Air' => 0,
        ];

        $nsrdiOverdueRaw = $this->applyCbmNsrdiFilter(
            $this->applyStationFilter(DB::table('nsrdi_logs'), 'nsrdi_logs')
        )
            ->select('nsrdi_number', 'aoc')
            ->whereRaw("LOWER(TRIM(COALESCE(status, 'open'))) <> ?", ['closed'])
            ->whereDate('due_date', '<', now()->format('Y-m-d'))
            ->whereNotNull('aoc')
            ->get();

        $mapOverdueOperator = static function (?string $rawOperator): ?string {
            $aocStr = strtolower(trim((string) $rawOperator));
            if ($aocStr === '') {
                return null;
            }
            if ($aocStr === 'id' || (str_contains($aocStr, 'batik') && ! str_contains($aocStr, 'malaysia'))) {
                return 'Batik Air';
            }
            if ($aocStr === 'jt' || (str_contains($aocStr, 'lion') && ! str_contains($aocStr, 'thai'))) {
                return 'Lion Air';
            }
            if ($aocStr === 'iu' || $aocStr === 'saj' || str_contains($aocStr, 'super')) {
                return 'Super Air Jet';
            }
            if ($aocStr === 'iw' || str_contains($aocStr, 'wings')) {
                return 'Wings Air';
            }

            return null;
        };

        $seenOverdueDocs = [];
        foreach ($nsrdiOverdueRaw as $row) {
            $mappedOp = $mapOverdueOperator($row->aoc);
            if ($mappedOp !== null) {
                $docKey = strtoupper(trim((string) ($row->nsrdi_number ?? '')));
                if ($docKey !== '') {
                    if (isset($seenOverdueDocs[$docKey])) {
                        continue;
                    }
                    $seenOverdueDocs[$docKey] = true;
                }
                $nsrdiOverdueMap[$mappedOp]++;
            }
        }

        if ($this->tableExists('nsrdi_overdues')) {
            // the overdue table keeps the airline in `operator` (it has no `aoc` column)
            $dedicatedOverdues = DB::table('nsrdi_overdues')
                ->whereRaw("LOWER(TRIM(COALESCE(status, 'open'))) <> ?", ['closed'])
                ->select('nsrdi_number', 'operator')
                ->whereNotNull('operator')
                ->get();
            foreach ($dedicatedOverdues as $row) {
                $docKey = strtoupper(trim((string) ($row->nsrdi_number ?? '')));
                if ($docKey !== '' && isset($seenOverdueDocs[$docKey])) {
                    continue;
                }
                $mappedOp = $mapOverdueOperator($row->operator);
                if ($mappedOp !== null) {
                    if ($docKey !== '') {
                        $seenOverdueDocs[$docKey] = true;
                    }
                    $nsrdiOverdueMap[$mappedOp]++;
                }
            }
        }

        // â”€â”€â”€ 11. Overall / All-time summary â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $opsVersion = app(DashboardSummarySyncService::class)->opsCacheVersion();
        $stateKey = "cbm_dash_sub_v{$opsVersion}_".md5(json_encode([
            'st' => $scope->stations,
            'sel_st' => $this->selectedStation,
            'sel_ar' => $this->selectedArea,
        ]));
        $overall = $this->rememberCacheSafely($stateKey.'_overall', 300, function () use ($hasIct, $hasIms, $repair_waiting, $repair_progress, $repair_completed_all) {
            return [
                'wo' => $this->applyStationFilter(DB::table('wo_logs'), 'wo_logs')->count(),
                'cml' => $this->applyStationFilter(DB::table('cml_logs'), 'cml_logs')->count(),
                'dmi' => $this->applyStationFilter(DB::table('dmi_logs'), 'dmi_logs')->count(),
                'nsrdi' => $this->applyCbmNsrdiFilter($this->applyStationFilter(DB::table('nsrdi_logs'), 'nsrdi_logs'))->count(),
                'nsrdi_overdues' => $this->tableExists('nsrdi_overdues') ? DB::table('nsrdi_overdues')->whereRaw("LOWER(COALESCE(status, 'open')) != ?", ['closed'])->count() : 0,
                'stretcher' => $this->tableExists('stretchers') ? DB::table('stretchers')->count() : 0,
                'stretcher_in_use' => $this->tableExists('stretchers') ? DB::table('stretchers')->where('status', 'IN_USE')->count() : 0,
                'stretcher_requested' => $this->tableExists('stretcher_transactions') ? DB::table('stretcher_transactions')->where('status', 'REQUESTED')->count() : 0,
                'ict' => $hasIct ? DB::table('ict_findings')->count() : 0,
                'ict_open' => $hasIct ? DB::table('ict_findings')->whereRaw("LOWER(TRIM(COALESCE(status, ''))) = ?", ['open'])->count() : 0,
                'ac' => $this->applyStationFilter(DB::table('aircraft_cleanings'), 'aircraft_cleanings')->count(),
                'ims_transactions' => $hasIms ? DB::table('ims_stock_movements')->count() : 0,
                'repair_total' => $repair_waiting + $repair_progress + $repair_completed_all,
            ];
        });

        // â”€â”€â”€ 12. Recurring "No Spare" NSRDI â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $thirtyDaysAgo = $activeCarbon->copy()->subDays(30)->format('Y-m-d');

        $activeNsrdisToday = $this->applyCbmNsrdiFilter(
            $this->applyStationFilter(DB::table('nsrdi_logs'), 'nsrdi_logs')
        )
            ->where(function ($q) use ($from, $to) {
                $q->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$from, $to])
                    ->orWhereRaw("LOWER(TRIM(COALESCE(status, ''))) <> ?", ['closed']);
            })
            ->get();

        $recurringNs = [];
        $seenNs = [];

        $nsrdiNumbers = $activeNsrdisToday->pluck('nsrdi_number')->filter()->unique()->values()->all();

        $pastNsGrouped = collect();
        if (! empty($nsrdiNumbers)) {
            $maxId = $activeNsrdisToday->max('id');
            $pastNsGrouped = $this->applyCbmNsrdiFilter(
                $this->applyStationFilter(DB::table('nsrdi_logs'), 'nsrdi_logs')
            )
                ->whereIn('nsrdi_number', $nsrdiNumbers)
                ->where('id', '<', $maxId)
                ->where(function ($q) {
                    $q->where('hold_reason_category', 'like', '%NS%')
                        ->orWhere('code_open', 'like', '%NS%')
                        ->orWhere('reason_open', 'like', '%NO SPARE%')
                        ->orWhere('reason_open', 'like', '%NS%');
                })
                ->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$thirtyDaysAgo, $targetDate])
                ->orderBy('id', 'desc')
                ->get()
                ->groupBy('nsrdi_number');
        }

        foreach ($activeNsrdisToday as $log) {
            if (! $log->nsrdi_number || in_array($log->nsrdi_number, $seenNs)) {
                continue;
            }

            $candidates = $pastNsGrouped->get($log->nsrdi_number);
            $pastNs = $candidates ? $candidates->firstWhere('id', '<', $log->id) : null;

            if ($pastNs) {
                $log->past_ns_date = $pastNs->plan_date ?? $pastNs->report_date;
                $log->past_ns_reason = $pastNs->reason_open ?? $pastNs->code_open;
                $recurringNs[] = $log;
                $seenNs[] = $log->nsrdi_number;
            }
        }

        // â”€â”€â”€ 13. DBI Count (Daily Beautification) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $dbi_count = $this->applyStationFilter(DB::table('aircraft_cleanings'), 'aircraft_cleanings')
            ->whereBetween('date', $this->dateWindow($from, $to))
            ->where('type', 'DBI')
            ->count();

        // ─── 14. Open Codes & Reasons Analysis (WO & NSRDI Only, DMI excluded) ──
        $openWos = $this->applyStationFilter(DB::table('wo_logs'), 'wo_logs')
            ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) <> ?", ['closed'])
            ->whereBetween('date', $this->dateWindow($from, $to))
            ->select('wo_number as doc_no', 'aircraft_registration', 'act_station', 'plan_station', 'code_open', 'hold_reason_category', 'reason_open', 'hold_remarks', DB::raw("'WO' as doc_type"))
            ->get();

        $openNsrdis = $this->applyCbmNsrdiFilter(
            $this->applyStationFilter(DB::table('nsrdi_logs'), 'nsrdi_logs')
        )
            ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) <> ?", ['closed'])
            ->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$from, $to])
            ->select('nsrdi_number as doc_no', 'aircraft_registration', 'act_station', 'plan_station', 'code_open', 'hold_reason_category', 'reason_open', 'hold_remarks', DB::raw("'NSRDI' as doc_type"))
            ->get();

        $allOpenWoNsrdi = $openWos->concat($openNsrdis);
        $openCodesCount = [];
        $openStationsCount = [];
        $openDetails = [];

        foreach ($allOpenWoNsrdi as $r) {
            $sta = strtoupper(trim((string) ($r->act_station ?: ($r->plan_station ?: 'UNKNOWN'))));
            $rawCode = strtoupper(trim((string) ($r->code_open ?: ($r->hold_reason_category ?? ''))));
            $rawReason = trim((string) ($r->reason_open ?: ($r->hold_remarks ?? '')));

            if ($rawCode !== '' && $rawCode !== '-') {
                $code = $rawCode;
            } elseif (str_contains(strtoupper($rawReason), 'NO SPARE') || str_contains(strtoupper($rawReason), 'PART') || str_contains(strtoupper($rawReason), 'WAITING SPARE')) {
                $code = 'NS';
            } elseif (str_contains(strtoupper($rawReason), 'TRANSIT') || str_contains(strtoupper($rawReason), 'TIME')) {
                $code = 'TC';
            } elseif (str_contains(strtoupper($rawReason), 'IRR') || str_contains(strtoupper($rawReason), 'DEFECT')) {
                $code = 'IRR';
            } elseif (str_contains(strtoupper($rawReason), 'MANPOWER') || str_contains(strtoupper($rawReason), 'PERSONEL') || str_contains(strtoupper($rawReason), 'MP')) {
                $code = 'MP';
            } elseif (str_contains(strtoupper($rawReason), 'GSE')) {
                $code = 'GSE';
            } elseif (str_contains(strtoupper($rawReason), 'TOOL')) {
                $code = 'WT';
            } else {
                $code = $rawReason ? 'OTHER' : 'UNCATEGORIZED';
            }

            $openCodesCount[$code] = ($openCodesCount[$code] ?? 0) + 1;
            $openStationsCount[$sta] = ($openStationsCount[$sta] ?? 0) + 1;

            $openDetails[] = [
                'type' => $r->doc_type,
                'doc_no' => $r->doc_no ?: '-',
                'reg' => $r->aircraft_registration ?: '-',
                'station' => $sta,
                'code' => $code,
                'reason' => $rawReason ?: ($r->hold_remarks ?: '-'),
            ];
        }

        arsort($openCodesCount);
        arsort($openStationsCount);

        // ─── 15. Top 15 Defects by AOC (Pareto across NSRDI, WO, CML, DMI, ACSC) ──
        $topDefectsAoc = app(TopDefectsByAocService::class)->build($from, $to, $scope->stations, 15);
        $topDefects = $topDefectsAoc['items'];

        // â”€â”€â”€ 16. Capacity & RON Summary â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $ronCount = DB::table('ac_rons')->whereDate('ron_date', $targetDate)->count();
        if ($ronCount === 0) {
            $latestRonDate = DB::table('ac_rons')->max('ron_date');
            $ronCount = $latestRonDate ? DB::table('ac_rons')->whereDate('ron_date', $latestRonDate)->count() : 0;
        }
        $standbyCount = DB::table('ac_standbies')->count();
        $stretcherRequested = (int) ($overall['stretcher_requested'] ?? 0);
        $stretcherInUse = (int) ($overall['stretcher_in_use'] ?? 0);
        $nsrdiOverdueOpen = (int) ($overall['nsrdi_overdues'] ?? 0);

        $capacitySummary = [
            'ron_count' => $ronCount,
            'standby_count' => $standbyCount,
            'man_hours' => $man_hours,
            'man_power' => $man_power,
            'stretcher_requested' => $stretcherRequested,
            'stretcher_in_use' => $stretcherInUse,
            'nsrdi_overdue_open' => $nsrdiOverdueOpen,
        ];

        return [
            'target_date' => $targetDate,
            'range' => [$from, $to],

            'dja' => [
                'total' => $dja_total_laporan,
                'closed' => $dja_total_closed,
                'open' => $dja_total_open,
                'close_rate' => $dja_close_rate,
                'wo_total' => $wo_dja_total,
                'wo_closed' => $wo_dja_closed,
                'wo_open' => $wo_dja_open,
                'dmi_total' => $dmi_dja_total,
                'dmi_closed' => $dmi_dja_closed,
                'dmi_open' => $dmi_dja_open,
                'nsrdi_total' => $nsrdi_dja_total,
                'nsrdi_closed' => $nsrdi_dja_closed,
                'nsrdi_open' => $nsrdi_dja_open,
            ],

            'unplanned' => [
                'total' => $unplanned_total,
                'closed' => $unplanned_closed,
                'open' => $unplanned_open,
                'close_rate' => $unplanned_close_rate,
                'wo_total' => $wo_unplanned_total,
                'wo_closed' => $wo_unplanned_closed,
                'wo_open' => $wo_unplanned_open,
                'dmi_total' => $dmi_unplanned_total,
                'dmi_closed' => $dmi_unplanned_closed,
                'dmi_open' => $dmi_unplanned_open,
                'nsrdi_total' => $nsrdi_unplanned_total,
                'nsrdi_closed' => $nsrdi_unplanned_closed,
                'nsrdi_open' => $nsrdi_unplanned_open,
                'all_rate' => $unplanned_close_rate,
            ],

            'cml' => [
                'total' => $cml_total,
                'closed' => $cml_closed,
                'open' => $cml_open,
                'rate' => $cml_total > 0 ? round(($cml_closed / $cml_total) * 100) : 0,
            ],

            'ict' => [
                'total' => $ict_total,
                'closed' => $ict_closed,
                'open' => $ict_open,
                'breakdown' => $ict_breakdown,
                'charts' => $ict_charts,
            ],

            'ac' => [
                'total' => $ac_total,
                'closed' => $ac_closed,
                'open' => $ac_open,
                'close_rate' => $ac_close_rate,
                'gc_total' => $ac_gc_total,
                'gc_closed' => $ac_gc_closed,
                'gc_open' => $ac_gc_open,
                'gc_close_rate' => $ac_gc_close_rate,
                'dci_total' => $ac_dci_total,
                'dci_closed' => $ac_dci_closed,
                'dci_open' => $ac_dci_open,
                'dci_close_rate' => $ac_dci_close_rate,
                'dce_total' => $ac_dce_total,
                'dce_closed' => $ac_dce_closed,
                'dce_open' => $ac_dce_open,
                'dce_close_rate' => $ac_dce_close_rate,
                'tc_total' => $ac_tc_total,
                'tc_closed' => $ac_tc_closed,
                'tc_open' => $ac_tc_open,
                'tc_close_rate' => $ac_tc_close_rate,
                'operator_chart' => $acOperatorChart,
            ],

            'ims' => [
                'transactions' => $ims_transactions,
                'in' => $ims_transactions_in,
                'out' => $ims_transactions_out,
                'repair_waiting' => $repair_waiting,
                'repair_progress' => $repair_progress,
                'repair_completed' => $repair_completed_today,
            ],

            'cml_closed' => $cml_closed,
            'dja_close_rate' => $dja_close_rate,
            'stationStats' => $stationStats,
            'trendLabels' => $trendLabels,
            'trendCmlClosed' => $trendCmlClosed,
            'trendAcTotal' => $trendAcTotal,
            'trendDja' => $trendDja,
            'trendUnplanned' => $trendUnplanned,
            'trendClosed' => $trendClosed,
            'trendManHours' => array_map(fn ($v) => round($v, 1), $trendManHours),
            'trendRange' => [$startDateStr, $endDateStr],
            'trendTargetDates' => $targetDates,
            'totalOpen' => $dja_total_open + $unplanned_open,
            'totalClosed' => $dja_total_closed + $unplanned_closed + $cml_closed,
            'overall' => $overall,
            'nsrdi_overdue' => $nsrdiOverdueMap,
            'man_power' => $man_power,
            'man_hours' => $man_hours,
            'recurring_ns' => $recurringNs,
            'dbi_count' => $dbi_count,
            'dja_open_reasons' => $openCodesCount,
            'stations_dja_open' => $openStationsCount,
            'top_defects' => $topDefects,
            'top_defects_aoc' => $topDefectsAoc,
            'capacity_summary' => $capacitySummary,
            'planning_workload' => $planningWorkload,
            'station_grid' => $stationGrid,
            'stations_list' => $stationsList,
            'open_codes' => $openCodesCount,
            'open_stations_count' => $openStationsCount,
            'open_details' => $openDetails,
            'aoc_workload' => $this->getAocWorkload($from, $to, $scope),
        ];
    }

    /**
     * DJA R01 Cabin On-Duty recap: NSRDI, WO and DMI each on their own, per AOC and per station, against the closed
     * capacity per day of the TARGET sheet (Capacity master). DJA and unplanned together, reason IRR left out of deploy.
     *
     * @return array{streams: array<string, array<string, mixed>>}
     */
    private function getAocWorkload(string $from, string $to, DashboardScope $scope): array
    {
        $streams = [];
        foreach (['NSRDI', 'WO', 'DMI'] as $doc) {
            $streams[$doc] = $this->buildAocStream($doc, $from, $to);
        }

        return ['streams' => $streams];
    }

    /** @return array<string, mixed> */
    private function buildAocStream(string $doc, string $from, string $to): array
    {
        $stationsList = NsrdiPivotService::STATION_ORDER;

        $aocDefinitions = [
            'JT' => ['name' => 'Lion Air', 'color' => '#ef4444'],
            'ID' => ['name' => 'Batik Air', 'color' => '#8b5cf6'],
            'IU' => ['name' => 'Super Air Jet', 'color' => '#f59e0b'],
            'IW' => ['name' => 'Wings Air', 'color' => '#ec4899'],
        ];

        $caps = $this->tableExists('aoc_station_capacities')
            ? DB::table('aoc_station_capacities')
                ->where('doc_type', $doc)
                ->whereIn('station', $stationsList)
                ->where('per_day', '>', 0)
                ->get(['aoc', 'station', 'per_day'])
            : collect();

        foreach ($aocDefinitions as $code => $def) {
            $perStation = $caps->where('aoc', $code)
                ->mapWithKeys(fn ($c) => [strtoupper(trim((string) $c->station)) => (int) $c->per_day])
                ->filter(fn ($v, $k) => in_array($k, $stationsList, true))
                ->all();
            $aocDefinitions[$code]['code'] = $code;
            $aocDefinitions[$code]['target_stations'] = $perStation;
            $aocDefinitions[$code]['target'] = array_sum($perStation);
        }

        $normalizeAoc = function (?string $operator, ?string $reg): ?string {
            $op = strtoupper(trim((string) $operator));
            if ($op === 'JT' || (str_contains($op, 'LION') && ! str_contains($op, 'THAI'))) {
                return 'JT';
            }
            if ($op === 'ID' || (str_contains($op, 'BATIK') && ! str_contains($op, 'MALAYSIA'))) {
                return 'ID';
            }
            if ($op === 'IU' || str_contains($op, 'SUPER') || $op === 'SAJ') {
                return 'IU';
            }
            if ($op === 'IW' || str_contains($op, 'WINGS')) {
                return 'IW';
            }
            $r = strtoupper(trim((string) $reg));
            if (str_starts_with($r, 'PK-L') || str_starts_with($r, 'PK-J')) {
                return 'JT';
            }
            if (str_starts_with($r, 'PK-B') || str_starts_with($r, 'PK-LU')) {
                return 'ID';
            }
            if (str_starts_with($r, 'PK-S') || str_starts_with($r, 'PK-SA')) {
                return 'IU';
            }
            if (str_starts_with($r, 'PK-W')) {
                return 'IW';
            }

            return null;
        };

        $blank = fn (int $target = 0) => [
            'target' => $target, 'deploy' => 0, 'closed' => 0, 'open' => 0, 'rate' => 0,
            'irr' => 0, 'cbm' => 0, 'painting' => 0,
        ];

        $result = [
            'doc' => $doc,
            'summary' => ['target_capacity' => array_sum(array_column($aocDefinitions, 'target'))] + $blank(),
            'aocs' => [],
        ];

        foreach ($aocDefinitions as $aocKey => $def) {
            $stnMap = [];
            foreach ($stationsList as $stn) {
                $stnMap[$stn] = ['station' => $stn] + $blank($def['target_stations'][$stn] ?? 0);
            }
            $result['aocs'][$aocKey] = [
                'code' => $def['code'],
                'name' => $def['name'],
                'color' => $def['color'],
                'target_capacity' => $def['target'],
                'stations' => $stnMap,
            ] + $blank($def['target']);
        }

        $rows = match ($doc) {
            'WO' => $this->applyStationFilter(
                DB::table('wo_logs')->leftJoin('daily_job_assignments as d', 'd.id', '=', 'wo_logs.dja_id'),
                'wo_logs',
                'd',
                false
            )
                ->whereBetween('wo_logs.date', $this->dateWindow($from, $to))
                ->select('wo_logs.operator', 'wo_logs.aircraft_registration', 'wo_logs.act_station', 'wo_logs.plan_station', 'd.station as dja_station', 'wo_logs.status', 'wo_logs.wo_category as category', 'wo_logs.code_open', 'wo_logs.hold_reason_category')
                ->get(),
            'DMI' => $this->applyStationFilter(
                DB::table('dmi_logs')->leftJoin('daily_job_assignments as d', 'd.id', '=', 'dmi_logs.dja_id'),
                'dmi_logs',
                'd',
                false
            )
                ->whereBetween('dmi_logs.date', $this->dateWindow($from, $to))
                ->selectRaw("COALESCE(NULLIF(dmi_logs.aoc, ''), dmi_logs.operator) as operator, dmi_logs.aircraft_registration, dmi_logs.act_station, dmi_logs.plan_station, d.station as dja_station, dmi_logs.status, COALESCE(NULLIF(dmi_logs.defer_type, ''), dmi_logs.category) as category, NULL as code_open, dmi_logs.hold_reason_category")
                ->get(),
            default => $this->applyStationFilter(
                DB::table('nsrdi_logs')->leftJoin('daily_job_assignments as d', 'd.id', '=', 'nsrdi_logs.dja_id'),
                'nsrdi_logs',
                'd',
                false
            )
                ->whereRaw('DATE(COALESCE(nsrdi_logs.plan_date, nsrdi_logs.report_date)) >= ? AND DATE(COALESCE(nsrdi_logs.plan_date, nsrdi_logs.report_date)) <= ?', [$from, $to])
                ->select('nsrdi_logs.aoc as operator', 'nsrdi_logs.aircraft_registration', 'nsrdi_logs.act_station', 'nsrdi_logs.plan_station', 'd.station as dja_station', 'nsrdi_logs.status', 'nsrdi_logs.category', 'nsrdi_logs.code_open', 'nsrdi_logs.hold_reason_category')
                ->get(),
        };

        foreach ($rows as $row) {
            $aoc = $normalizeAoc($row->operator ?? null, $row->aircraft_registration ?? null);
            if (! $aoc || ! isset($result['aocs'][$aoc])) {
                continue;
            }

            $stn = strtoupper(trim((string) ($row->act_station ?: ($row->plan_station ?: ($row->dja_station ?: '')))));
            if ($stn === '' || ! isset($result['aocs'][$aoc]['stations'][$stn])) {
                continue;
            }

            $isIrr = strtoupper(trim((string) ($row->code_open ?? ''))) === 'IRR'
                || strtoupper(trim((string) ($row->hold_reason_category ?? ''))) === 'IRR';

            $targets = [&$result['aocs'][$aoc], &$result['aocs'][$aoc]['stations'][$stn], &$result['summary']];

            if ($isIrr) {
                foreach ($targets as &$t) {
                    $t['irr']++;
                }
                unset($t);

                continue;
            }

            $isClosed = strtolower((string) $row->status) === 'closed';
            $isPainting = str_contains(strtoupper(trim((string) ($row->category ?? ''))), 'PAINT');

            foreach ($targets as &$t) {
                $t['deploy']++;
                $t[$isClosed ? 'closed' : 'open']++;
                $t[$isPainting ? 'painting' : 'cbm']++;
            }
            unset($t);
        }
        unset($targets);

        $rate = fn (array $x) => $x['deploy'] > 0 ? (int) round($x['closed'] / $x['deploy'] * 100) : 0;
        $result['summary']['rate'] = $rate($result['summary']);
        foreach ($result['aocs'] as &$aocItem) {
            $aocItem['rate'] = $rate($aocItem);
            foreach ($aocItem['stations'] as &$stnItem) {
                $stnItem['rate'] = $rate($stnItem);
            }
            unset($stnItem);
        }
        unset($aocItem);

        return $result;
    }

    /**
     * Build KPI chart datasets for the last 30 days (ending on the active date).
     *
     * @return array<string, mixed>
     */
    private function getKpiStats(): array
    {
        $activeCarbon = now()->hour >= 18 ? now() : now()->subDays(1);
        $endDate = $activeCarbon->format('Y-m-d');
        $startDate = $activeCarbon->copy()->subDays(29)->format('Y-m-d');
        $monthStart = $startDate;
        $targetPercent = 90;

        $dates = [];
        $labels = [];
        for ($i = 29; $i >= 0; $i--) {
            $day = $activeCarbon->copy()->subDays($i);
            $dates[] = $day->format('Y-m-d');
            $labels[] = $day->translatedFormat('d M');
        }
        $dateIndex = array_flip($dates);

        $nsrdiDateExpr = 'DATE(COALESCE(plan_date, report_date))';
        $sources = [
            'WO' => ['table' => 'wo_logs', 'date' => 'DATE(date)', 'col' => 'date'],
            'DMI' => ['table' => 'dmi_logs', 'date' => 'DATE(date)', 'col' => 'date'],
            'NSRDI' => ['table' => 'nsrdi_logs', 'date' => $nsrdiDateExpr, 'col' => null],
            'CML' => ['table' => 'cml_logs', 'date' => 'DATE(date)', 'col' => 'date'],
            'AC' => ['table' => 'aircraft_cleanings', 'date' => 'DATE(date)', 'col' => 'date'],
            'ICT' => ['table' => 'ict_findings', 'date' => 'DATE(date)', 'col' => 'date'],
        ];

        if (! $this->has('ict')) {
            unset($sources['ICT']);
        }

        $dailyBySource = [];
        $dailyTotal = array_fill(0, 30, 0);
        $dailyClosed = array_fill(0, 30, 0);
        $composition = [];
        $monthTotals = ['total' => 0, 'closed' => 0, 'open' => 0];

        foreach ($sources as $key => $source) {
            $query = $this->applyStationFilter(DB::table($source['table']), $source['table'])
                ->selectRaw("{$source['date']} as d, COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count");

            if ($source['col']) {
                $query->whereBetween($source['col'], $this->dateWindow($startDate, $endDate));
            } else {
                $this->applyCbmNsrdiFilter($query, 'nsrdi_logs');
                $query->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$startDate, $endDate]);
            }

            $rows = $query->groupBy('d')->get();

            $series = array_fill(0, 30, 0);
            $composition[$key] = 0;

            foreach ($rows as $row) {
                if (! isset($dateIndex[$row->d])) {
                    continue;
                }
                $idx = $dateIndex[$row->d];
                $series[$idx] = (int) $row->total;
                $dailyTotal[$idx] += (int) $row->total;
                $dailyClosed[$idx] += (int) $row->closed_count;

                if ($row->d >= $monthStart) {
                    $composition[$key] += (int) $row->total;
                    $monthTotals['total'] += (int) $row->total;
                    $monthTotals['closed'] += (int) $row->closed_count;
                }
            }

            $dailyBySource[$key] = $series;
        }
        $monthTotals['open'] = $monthTotals['total'] - $monthTotals['closed'];

        // Line: daily close rate (%)
        $dailyRate = array_map(
            fn (int $total, int $closed): ?float => $total > 0 ? round($closed / $total * 100, 1) : null,
            $dailyTotal,
            $dailyClosed
        );

        // Area: cumulative volume per source
        $cumulative = [];
        foreach (['WO', 'DMI', 'NSRDI', 'CML'] as $key) {
            $running = 0;
            $cumulative[$key] = array_map(function (int $value) use (&$running): int {
                $running += $value;

                return $running;
            }, $dailyBySource[$key]);
        }

        // Station performance (month-to-date) from Airport master
        $kpiStations = $this->scope()->stations;
        $stationCodes = Airport::where('status', 'Aktif')
            ->when($kpiStations, fn ($q) => $q->whereIn('kode', $kpiStations))
            ->orderBy('kode')->pluck('kode')->all();
        $stationPerf = array_fill_keys($stationCodes, ['total' => 0, 'closed' => 0]);

        foreach (['wo_logs' => 'date', 'dmi_logs' => 'date', 'nsrdi_logs' => 'plan_date'] as $table => $dateCol) {
            $perfQuery = $this->applyStationFilter(
                DB::table($table)
                    ->leftJoin('daily_job_assignments', "{$table}.dja_id", '=', 'daily_job_assignments.id'),
                $table,
                'daily_job_assignments'
            );

            if ($table === 'nsrdi_logs') {
                $this->applyCbmNsrdiFilter($perfQuery, 'nsrdi_logs');
                $perfQuery->whereRaw('DATE(COALESCE(nsrdi_logs.plan_date, nsrdi_logs.report_date)) >= ? AND DATE(COALESCE(nsrdi_logs.plan_date, nsrdi_logs.report_date)) <= ?', [$monthStart, $endDate]);
            } else {
                $perfQuery->whereBetween("{$table}.{$dateCol}", $this->dateWindow($monthStart, $endDate));
            }

            $rows = $perfQuery
                ->selectRaw("UPPER(COALESCE(NULLIF(TRIM({$table}.act_station), ''), NULLIF(TRIM({$table}.plan_station), ''), daily_job_assignments.station)) as station, COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE({$table}.status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count")
                ->groupBy(DB::raw("UPPER(COALESCE(NULLIF(TRIM({$table}.act_station), ''), NULLIF(TRIM({$table}.plan_station), ''), daily_job_assignments.station))"))
                ->get();

            foreach ($rows as $row) {
                $staKey = strtoupper(trim((string) $row->station));
                if (isset($stationPerf[$staKey])) {
                    $stationPerf[$staKey]['total'] += (int) $row->total;
                    $stationPerf[$staKey]['closed'] += (int) $row->closed_count;
                }
            }
        }

        $acRows = $this->applyStationFilter(DB::table('aircraft_cleanings'), 'aircraft_cleanings')
            ->selectRaw("station, COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count")
            ->whereBetween('date', $this->dateWindow($monthStart, $endDate))
            ->groupBy('station')
            ->get();

        foreach ($acRows as $row) {
            $staKey = strtoupper(trim((string) $row->station));
            if (isset($stationPerf[$staKey])) {
                $stationPerf[$staKey]['total'] += (int) $row->total;
                $stationPerf[$staKey]['closed'] += (int) $row->closed_count;
            }
        }

        $stationBar = ['labels' => [], 'closed' => [], 'open' => []];
        $scatter = [];
        foreach ($stationPerf as $code => $perf) {
            $stationBar['labels'][] = $code;
            $stationBar['closed'][] = $perf['closed'];
            $stationBar['open'][] = $perf['total'] - $perf['closed'];

            if ($perf['total'] > 0) {
                $scatter[] = [
                    'x' => $perf['total'],
                    'y' => round($perf['closed'] / $perf['total'] * 100, 1),
                    'label' => $code,
                ];
            }
        }

        // NSRDI open aging buckets
        $aging = ['0-7 hari' => 0, '8-14 hari' => 0, '15-30 hari' => 0, '> 30 hari' => 0];
        $openNsrdi = $this->applyCbmNsrdiFilter(
            $this->applyStationFilter(DB::table('nsrdi_logs'), 'nsrdi_logs')
        )
            ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) <> ?", ['closed'])
            ->selectRaw('COALESCE(report_date, plan_date) as start_date')
            ->get();

        foreach ($openNsrdi as $row) {
            if (! $row->start_date) {
                continue;
            }
            $days = (int) Carbon::parse($row->start_date)->diffInDays($activeCarbon, true);
            $bucket = match (true) {
                $days <= 7 => '0-7 hari',
                $days <= 14 => '8-14 hari',
                $days <= 30 => '15-30 hari',
                default => '> 30 hari',
            };
            $aging[$bucket]++;
        }

        // Gauges (month-to-date close rates for WO, DMI, NSRDI, CML, and Total)
        $rate = fn (int $total, int $closed): int => $total > 0 ? (int) round($closed / $total * 100) : 0;

        $woRow = $this->applyStationFilter(DB::table('wo_logs'), 'wo_logs')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count")
            ->whereBetween('date', $this->dateWindow($monthStart, $endDate))
            ->first();
        $woTotal = (int) ($woRow->total ?? 0);
        $woClosed = (int) ($woRow->closed_count ?? 0);

        $dmiRow = $this->applyStationFilter(DB::table('dmi_logs'), 'dmi_logs')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count")
            ->whereBetween('date', $this->dateWindow($monthStart, $endDate))
            ->first();
        $dmiTotal = (int) ($dmiRow->total ?? 0);
        $dmiClosed = (int) ($dmiRow->closed_count ?? 0);

        $nsrdiRow = $this->applyCbmNsrdiFilter(
            $this->applyStationFilter(DB::table('nsrdi_logs'), 'nsrdi_logs')
        )
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count")
            ->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$monthStart, $endDate])
            ->first();
        $nsrdiTotal = (int) ($nsrdiRow->total ?? 0);
        $nsrdiClosed = (int) ($nsrdiRow->closed_count ?? 0);

        $cmlRow = $this->applyStationFilter(DB::table('cml_logs'), 'cml_logs')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed_count")
            ->whereBetween('date', $this->dateWindow($monthStart, $endDate))
            ->first();
        $cmlTotal = (int) ($cmlRow->total ?? 0);
        $cmlClosed = (int) ($cmlRow->closed_count ?? 0);

        $totalAll = $woTotal + $dmiTotal + $nsrdiTotal + $cmlTotal;
        $totalClosed = $woClosed + $dmiClosed + $nsrdiClosed + $cmlClosed;

        $gauges = [
            'WO' => $rate($woTotal, $woClosed),
            'DMI' => $rate($dmiTotal, $dmiClosed),
            'NSRDI' => $rate($nsrdiTotal, $nsrdiClosed),
            'CML' => $rate($cmlTotal, $cmlClosed),
            'Total' => $rate($totalAll, $totalClosed),
        ];

        $manHoursMonth = (float) $this->applyStationFilter(DB::table('wo_logs'), 'wo_logs')->whereBetween('date', $this->dateWindow($monthStart, $endDate))->sum('man_hour');
        $busiestIdx = array_search(max($dailyTotal), $dailyTotal);
        $activeDays = count(array_filter($dailyTotal));

        return [
            'target' => $targetPercent,
            'period' => Carbon::parse($startDate)->translatedFormat('d M').' – '.Carbon::parse($endDate)->translatedFormat('d M Y'),
            'labels' => $labels,
            'daily_total' => $dailyTotal,
            'daily_closed' => $dailyClosed,
            'daily_rate' => $dailyRate,
            'cumulative' => $cumulative,
            'composition' => $composition,
            'station_bar' => $stationBar,
            'scatter' => $scatter,
            'aging' => $aging,
            'gauges' => $gauges,
            'summary' => [
                'month_total' => $monthTotals['total'],
                'month_closed' => $monthTotals['closed'],
                'month_open' => $monthTotals['open'],
                'close_rate' => $rate($monthTotals['total'], $monthTotals['closed']),
                'man_hours' => round($manHoursMonth, 1),
                'avg_daily' => $activeDays > 0 ? round(array_sum($dailyTotal) / $activeDays, 1) : 0,
                'busiest_day' => max($dailyTotal) > 0 ? $labels[$busiestIdx] : '-',
                'busiest_count' => max($dailyTotal),
                'nsrdi_open' => array_sum($aging),
                'nsrdi_critical' => $aging['> 30 hari'],
                'active_stations' => count($scatter),
                'total_stations' => count($stationCodes),
            ],
        ];
    }

    /**
     * Heatmap table chart untuk DJA NSRDI dalam 30 hari terakhir.
     */
    private function getNsrdiDjaHeatmap(): array
    {
        $to = now()->startOfDay();
        $from = $to->copy()->subDays(29);

        $dates = [];
        $monthGroups = [];
        $cur = $from->copy();
        while ($cur->lte($to)) {
            $monthKey = $cur->format('Y-m');
            $monthLabel = $cur->isoFormat('MMM YYYY');

            $dates[] = [
                'raw' => $cur->format('Y-m-d'),
                'day' => $cur->format('d'),
                'label' => $cur->isoFormat('D MMM'),
                'weekday' => $cur->isoFormat('ddd'),
                'month' => $monthLabel,
                'month_short' => strtoupper($cur->isoFormat('MMM')),
                'month_key' => $monthKey,
                'is_weekend' => $cur->isWeekend(),
                'is_today' => $cur->isToday(),
            ];

            if ($monthGroups === [] || $monthGroups[count($monthGroups) - 1]['key'] !== $monthKey) {
                $monthGroups[] = [
                    'key' => $monthKey,
                    'label' => $monthLabel,
                    'colspan' => 1,
                ];
            } else {
                $monthGroups[count($monthGroups) - 1]['colspan']++;
            }

            $cur->addDay();
        }

        $rawDateKeys = array_column($dates, 'raw');

        // Source of truth is the DJA itself (one row = one NSRDI deploy), dated by the DJA row.
        // Prefer the linked nsrdi_logs' plan_station / act_station so legacy DJA rows with missing or polluted
        // default stations never inflate BTH, while excluding soft-deleted DJAs and IRR-flagged items.
        $scopeStations = $this->scope()->stations;
        $allowedStations = NsrdiPivotService::masterStations($scopeStations);

        $djaRows = $this->tableExists('daily_job_assignments')
            ? DB::table('daily_job_assignments')
                ->where('job_type', 'AOC/NSRDI')
                ->whereNull('deleted_at')
                ->whereBetween('date', $this->dateWindow($from->format('Y-m-d'), $to->format('Y-m-d')))
                ->orderBy('id')
                ->get(['id', 'date', 'station'])
            : collect();

        $logsByDja = collect();
        if ($djaRows->isNotEmpty() && $this->tableExists('nsrdi_logs')) {
            $logsByDja = DB::table('nsrdi_logs')
                ->whereIn('dja_id', $djaRows->pluck('id')->all())
                ->orderBy('id')
                ->get(['dja_id', 'plan_station', 'act_station', 'hold_reason_category', 'code_open'])
                ->groupBy('dja_id');
        }

        $normalizeStation = static function (mixed $value): string {
            $clean = strtoupper(trim((string) ($value ?? '')));
            if ($clean === '' || in_array($clean, ['-', '--', 'N/A', 'NA', 'NONE', 'NULL', 'UNKNOWN'], true)) {
                return '';
            }

            return $clean;
        };

        $matrix = [];
        $stationTotals = [];
        $dateTotals = array_fill_keys($rawDateKeys, 0);
        $maxDeploy = 0;
        $unassignedCount = 0;

        foreach ($djaRows as $row) {
            $d = substr((string) $row->date, 0, 10);
            if (! isset($dateTotals[$d])) {
                continue;
            }

            $djaStation = $normalizeStation($row->station);
            $logs = $logsByDja->get($row->id, collect());
            $stn = '';

            if ($logs->isNotEmpty()) {
                $nonIrrLogs = $logs->filter(static function (object $log): bool {
                    $holdCat = strtoupper(trim((string) ($log->hold_reason_category ?? '')));
                    $codeOpen = strtoupper(trim((string) ($log->code_open ?? '')));

                    return $holdCat !== 'IRR' && $codeOpen !== 'IRR';
                });

                if ($nonIrrLogs->isEmpty()) {
                    continue;
                }

                $logPlan = '';
                $logAct = '';
                foreach ($nonIrrLogs as $log) {
                    if ($logPlan === '') {
                        $logPlan = $normalizeStation($log->plan_station);
                    }
                    if ($logAct === '') {
                        $logAct = $normalizeStation($log->act_station);
                    }
                }

                $stn = $logPlan !== '' ? $logPlan : ($logAct !== '' ? $logAct : $djaStation);
            } else {
                $stn = $djaStation;
            }

            if ($stn === '') {
                if ($scopeStations === null) {
                    $unassignedCount++;
                }

                continue;
            }

            if ($allowedStations === [] || ! in_array($stn, $allowedStations, true)) {
                continue;
            }

            $matrix[$stn][$d] = ($matrix[$stn][$d] ?? 0) + 1;
            $stationTotals[$stn] = ($stationTotals[$stn] ?? 0) + 1;
            $dateTotals[$d] += 1;

            if ($matrix[$stn][$d] > $maxDeploy) {
                $maxDeploy = $matrix[$stn][$d];
            }
        }

        uksort($stationTotals, static function (string $a, string $b) use ($stationTotals): int {
            return ($stationTotals[$b] <=> $stationTotals[$a]) ?: strcmp($a, $b);
        });

        $maxDateTotal = $dateTotals !== [] ? max(array_values($dateTotals)) : 0;

        return [
            'dates' => $dates,
            'monthGroups' => $monthGroups,
            'matrix' => $matrix,
            'stationTotals' => $stationTotals,
            'dateTotals' => $dateTotals,
            'grandTotal' => array_sum($stationTotals),
            'maxDeploy' => $maxDeploy,
            'maxDateTotal' => $maxDateTotal,
            'activeStations' => count($stationTotals),
            'unassignedCount' => $unassignedCount,
            'startDate' => $from->isoFormat('D MMM YYYY'),
            'endDate' => $to->isoFormat('D MMM YYYY'),
        ];
    }

    /**
     * Kondisi saat ini (semua periode) temuan ICT PI dan QAA, untuk kartu ringkasan di dashboard.
     *
     * @return array<string, array{label: string, total: int, open: int, closed: int, closed_percent: int, with_doc: int, doc_open: int, overdue: int, route: string}>
     */
    private function getIctSummary(): array
    {
        $rows = DB::table('ict_findings')
            ->selectRaw(
                "category,
                COUNT(*) AS total,
                SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'open' THEN 1 ELSE 0 END) AS open_count,
                SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) AS closed_count,
                SUM(CASE WHEN no_doc IS NOT NULL AND no_doc != '' THEN 1 ELSE 0 END) AS with_doc,
                SUM(CASE WHEN no_doc IS NOT NULL AND no_doc != '' AND LOWER(TRIM(COALESCE(doc_status, ''))) = 'open' THEN 1 ELSE 0 END) AS doc_open,
                SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'open' AND due_date IS NOT NULL AND due_date < ? THEN 1 ELSE 0 END) AS overdue",
                [now()->toDateString()]
            )
            ->groupBy('category')
            ->get()
            ->keyBy('category');

        $summary = [];
        foreach (['PI' => ['ICT PI', 'modules.inspection.ict-findings'], 'QAA' => ['ICT QAA', 'modules.inspection.ict-findings']] as $category => [$label, $route]) {
            $row = $rows->get($category);
            $total = (int) ($row->total ?? 0);
            $closed = (int) ($row->closed_count ?? 0);

            $summary[$category] = [
                'label' => $label,
                'total' => $total,
                'open' => (int) ($row->open_count ?? 0),
                'closed' => $closed,
                'closed_percent' => $total > 0 ? (int) round($closed / $total * 100) : 0,
                'with_doc' => (int) ($row->with_doc ?? 0),
                'doc_open' => (int) ($row->doc_open ?? 0),
                'overdue' => (int) ($row->overdue ?? 0),
                'route' => $route,
            ];
        }

        return $summary;
    }

    #[On('dashboard-synced')]
    public function refreshSummaries(): void
    {
        // Trigger Livewire re-render with updated ops cache version.
    }

    /**
     * Read and write cache entries while tolerating transient SQLite write-lock contention.
     */
    private function rememberCacheSafely(string $key, int $ttl, callable $callback): mixed
    {
        try {
            $cached = Cache::get($key);
            if ($cached !== null) {
                return $cached;
            }
        } catch (\Throwable) {
            // Fall through and compute fresh payload if cache read fails transiently.
        }

        $value = $callback();

        try {
            Cache::put($key, $value, $ttl);
        } catch (\Throwable) {
            // Tolerate transient SQLite lock contention so rendering never aborts.
        }

        return $value;
    }

    public function render()
    {
        if (function_exists('set_time_limit') && PHP_SAPI !== 'cli') {
            @set_time_limit(max(90, (int) ini_get('max_execution_time')));
        }

        $syncService = app(DashboardSummarySyncService::class);
        $opsVersion = $syncService->opsCacheVersion();
        $ttl = DashboardSummarySyncService::DEFAULT_TTL_SECONDS;

        $scope = $this->scope();
        $canViewIctFindings = in_array('ict', $scope->modules, true);
        $canViewRoomFindings = $canViewIctFindings || (auth()->user()?->canAny([
            'menu.production',
            'menu.cleaning',
            'menu.painting',
            'kpi.view',
        ]) ?? false);

        $baseScope = DashboardScope::for(auth()->user());
        $userKorhubs = CbmStation::korhubsForUser(auth()->user());
        $isGeneralScope = $baseScope->stations === null;

        $lockedDivision = RoleHelper::selfAuditDivisionScope(auth()->user());
        $findingsKey = "cbm_dash_findings_v{$opsVersion}_".md5(json_encode([
            'st' => $scope->stations,
            'sel_st' => $this->selectedStation,
            'sel_ar' => $this->selectedArea,
            'can_ict' => $canViewIctFindings,
            'can_room' => $canViewRoomFindings,
            'room_div' => $lockedDivision,
        ]));

        $findingsBundle = $this->rememberCacheSafely($findingsKey, $ttl, function () use ($canViewIctFindings, $canViewRoomFindings, $scope, $lockedDivision): array {
            $openIctFindings = collect();
            $openIctCount = 0;
            $openQaaFindings = collect();
            $openQaaCount = 0;

            if ($canViewIctFindings && $this->tableExists('ict_findings')) {
                $ictBaseQuery = IctFinding::query()
                    ->where('status', 'Open')
                    ->where(fn ($q) => $q->whereNull('category')->orWhere('category', '!=', 'QAA'));

                $qaaBaseQuery = IctFinding::query()
                    ->where('status', 'Open')
                    ->where('category', 'QAA');

                if ($scope->stations !== null) {
                    if ($scope->stations === []) {
                        $ictBaseQuery->whereRaw('1 = 0');
                        $qaaBaseQuery->whereRaw('1 = 0');
                    } else {
                        $placeholders = implode(', ', array_fill(0, count($scope->stations), '?'));
                        $ictBaseQuery->whereRaw("UPPER(TRIM(COALESCE(station, ''))) IN ({$placeholders})", $scope->stations);
                        $qaaBaseQuery->whereRaw("UPPER(TRIM(COALESCE(station, ''))) IN ({$placeholders})", $scope->stations);
                    }
                }

                $openIctCount = (clone $ictBaseQuery)->count();
                $openIctFindings = (clone $ictBaseQuery)
                    ->orderBy('date', 'desc')
                    ->orderBy('id', 'desc')
                    ->take(10)
                    ->get();

                $openQaaCount = (clone $qaaBaseQuery)->count();
                $openQaaFindings = (clone $qaaBaseQuery)
                    ->orderBy('date', 'desc')
                    ->orderBy('id', 'desc')
                    ->take(10)
                    ->get();
            }

            $openRoomFindings = collect();
            $openRoomCount = 0;

            if ($canViewRoomFindings && $this->tableExists('self_audit_defects') && $this->tableExists('self_audits')) {
                $roomBaseQuery = SelfAuditDefect::with('selfAudit')
                    ->where('status', '!=', 'Closed')
                    ->whereHas('selfAudit', function ($aq) use ($scope, $lockedDivision): void {
                        $aq->where('audit_type', SelfAudit::TYPE_ROOM);

                        if ($scope->stations !== null) {
                            if ($scope->stations === []) {
                                $aq->whereRaw('1 = 0');
                            } else {
                                $placeholders = implode(', ', array_fill(0, count($scope->stations), '?'));
                                $aq->whereRaw("UPPER(TRIM(station)) IN ({$placeholders})", $scope->stations);
                            }
                        }

                        if ($lockedDivision !== null) {
                            $aq->whereRaw('UPPER(TRIM(schedule_type)) = ?', [$lockedDivision]);
                        }
                    });

                $openRoomCount = (clone $roomBaseQuery)->count();
                $openRoomFindings = (clone $roomBaseQuery)
                    ->orderBy('id', 'desc')
                    ->take(10)
                    ->get();
            }

            return [
                'openIctFindings' => $openIctFindings,
                'openIctCount' => $openIctCount,
                'openQaaFindings' => $openQaaFindings,
                'openQaaCount' => $openQaaCount,
                'openRoomFindings' => $openRoomFindings,
                'openRoomCount' => $openRoomCount,
            ];
        });

        $openIctFindings = $findingsBundle['openIctFindings'];
        $openIctCount = $findingsBundle['openIctCount'];
        $openQaaFindings = $findingsBundle['openQaaFindings'];
        $openQaaCount = $findingsBundle['openQaaCount'];
        $openRoomFindings = $findingsBundle['openRoomFindings'];
        $openRoomCount = $findingsBundle['openRoomCount'];

        $cbmStationsQuery = CbmStation::query()->where('status', 'Aktif');
        if ($baseScope->stations !== null) {
            $cbmStationsQuery->whereIn('station_code', $baseScope->stations);
        }
        $availableStations = $cbmStationsQuery->orderBy('station_code')->get();

        // Build General vs Per-KORHUB filter options (dynamic from Master CBM Station & Korhub)
        $korhubMap = CbmStation::korhubStationMap();
        if ($isGeneralScope) {
            $availableKorhubs = $korhubMap;
        } elseif (! empty($userKorhubs)) {
            $availableKorhubs = array_intersect_key($korhubMap, array_flip($userKorhubs));
        } else {
            $availableKorhubs = [];
        }

        $selectedKorhubStations = $this->selectedArea !== ''
            ? CbmStation::stationsForAreaOrKorhub($this->selectedArea)
            : null;
        $availableAreas = array_keys($availableKorhubs);
        $opsDate = (now()->hour >= 18 ? now() : now()->subDay())->format('Y-m-d');
        $cacheKey = "cbm_dash_stats_v{$opsVersion}_".md5(json_encode([
            'u' => auth()->id(),
            'st' => $scope->stations,
            'p' => $this->period,
            'sel_st' => $this->selectedStation,
            'sel_ar' => $this->selectedArea,
            'd' => $opsDate,
        ]));

        $primaryBundle = $this->rememberCacheSafely($cacheKey.'_bundle', $ttl, function (): array {
            $stats = $this->getDashboardStats();

            return [
                'stats' => $stats,
                'executiveInsights' => $this->getExecutiveInsights($stats),
                'advancedAnalytics' => $this->getAdvancedAnalytics($stats),
                'workforceSummary' => $this->getWorkforceAndHrSummary(),
                'supportSummary' => $this->getOperationalSupportSummary(),
            ];
        });
        $stats = $primaryBundle['stats'];
        $executiveInsights = $primaryBundle['executiveInsights'];
        $advancedAnalytics = $primaryBundle['advancedAnalytics'];
        $workforceSummary = $primaryBundle['workforceSummary'];
        $supportSummary = $primaryBundle['supportSummary'];

        $hasKpi = $this->has('kpi');
        $hasIct = $this->has('ict');
        $stateKey = "cbm_dash_sub_v3_{$opsVersion}_".md5(json_encode([
            'st' => $scope->stations,
            'sel_st' => $this->selectedStation,
            'sel_ar' => $this->selectedArea,
            'has_kpi' => $hasKpi,
            'has_ict' => $hasIct,
            'date' => now()->toDateString(),
        ]));
        $secondaryBundle = $this->rememberCacheSafely($stateKey.'_sub_bundle', $ttl, fn (): array => [
            'nsrdiHeatmap' => $this->getNsrdiDjaHeatmap(),
            'kpi' => $hasKpi ? $this->getKpiStats() : [],
            'ictSummary' => $hasIct ? $this->getIctSummary() : [],
        ]);
        $nsrdiHeatmap = $secondaryBundle['nsrdiHeatmap'];
        $kpi = $secondaryBundle['kpi'];
        $ictSummary = $secondaryBundle['ictSummary'];

        $activeOpsDate = $stats['range'][1] ?? now()->toDateString();
        $korhubReportingCard = $syncService->getOrCompute(
            'korhub_reporting_card',
            [
                'u' => auth()->id(),
                'area' => $this->selectedArea,
                'stations' => $scope->stations,
                'date' => $activeOpsDate,
            ],
            fn (): array => app(ReportingStationStatusService::class)->korhubReportingCard(
                auth()->user(),
                $activeOpsDate,
                $this->selectedArea !== '' ? $this->selectedArea : null,
                $scope->stations,
            ),
        );

        $nationalReportingOverview = null;
        if ($isGeneralScope && empty($korhubReportingCard['groups'])) {
            $nationalReportingOverview = $syncService->getOrCompute(
                'national_reporting_overview',
                ['date' => $activeOpsDate],
                fn (): array => app(ReportingStationStatusService::class)->nationalReportingOverview($activeOpsDate),
                180,
            );
        }

        return view('livewire.dashboard', [
            'ictSummary' => $ictSummary,
            'korhubReportingCard' => $korhubReportingCard,
            'nationalReportingOverview' => $nationalReportingOverview,
            'stats' => $stats,
            'executiveInsights' => $executiveInsights,
            'advancedAnalytics' => $advancedAnalytics,
            'workforceSummary' => $workforceSummary,
            'supportSummary' => $supportSummary,
            'nsrdiHeatmap' => $nsrdiHeatmap,
            'kpi' => $kpi,
            'canViewIctFindings' => $canViewIctFindings,
            'canViewRoomFindings' => $canViewRoomFindings,
            'openIctFindings' => $openIctFindings,
            'openQaaFindings' => $openQaaFindings,
            'openRoomFindings' => $openRoomFindings,
            'openFindingsCounts' => [
                'ict' => $openIctCount,
                'qaa' => $openQaaCount,
                'room' => $openRoomCount,
            ],
            'scope' => $scope,
            'isGeneralScope' => $isGeneralScope,
            'userKorhubs' => $userKorhubs,
            'availableKorhubs' => $availableKorhubs,
            'selectedKorhubStations' => $selectedKorhubStations,
            'availableStations' => $availableStations,
            'availableAreas' => $availableAreas,
        ])->layout('components.layouts.app', ['title' => 'Dashboard']);
    }

    /**
     * Cross-module summary pulling key HR, Roster, Daily Report Attendance, 5-Domain Expiry,
     * Resign counts, and Top 10 Attendance Issues for the Main Dashboard.
     *
     * @return array<string, mixed>
     */
    private function getWorkforceAndHrSummary(): array
    {
        [$from, $to] = $this->range();
        $scope = $this->scope();
        $singleStation = $this->selectedStation !== ''
            ? strtoupper(trim($this->selectedStation))
            : ($scope->stations !== null && count($scope->stations) === 1 ? strtoupper(trim((string) $scope->stations[0])) : null);

        $empQuery = Employee::query();
        if ($singleStation) {
            $empQuery->whereRaw('UPPER(station) = ?', [$singleStation]);
        } elseif ($scope->stations !== null && $scope->stations !== []) {
            $empQuery->whereIn(DB::raw('UPPER(station)'), array_map('strtoupper', $scope->stations));
        }

        $empRows = $empQuery->get(['id', 'nik', 'status', 'resign_date', 'contract_type', 'contract_end', 'id_card_expiry']);
        $cutoff = today()->addMonthsNoOverflow(4)->toDateString();
        $nikSet = [];
        $contractDue = 0;
        $idCardDue = 0;

        foreach ($empRows as $e) {
            if ($e->isSeparated()) {
                continue;
            }
            $k = strtoupper(trim((string) $e->nik));
            if ($k !== '') {
                $nikSet[$k] = true;
            }
            if ($e->contract_type !== 'PKWTT' && $e->contract_end && $e->contract_end->toDateString() <= $cutoff) {
                $contractDue++;
            }
            if ($e->id_card_expiry && $e->id_card_expiry->toDateString() <= $cutoff) {
                $idCardDue++;
            }
        }

        $separatedEmps = ($singleStation === null && $scope->stations === null)
            ? $empRows->filter(static fn (Employee $e): bool => $e->isSeparated())
            : Employee::query()->separated()->get(['id', 'nik']);
        $separatedIds = $separatedEmps->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $separatedNiks = [];
        foreach ($separatedEmps as $sepEmp) {
            $cleanSep = strtoupper(trim((string) $sepEmp->nik));
            if ($cleanSep !== '') {
                $separatedNiks[$cleanSep] = true;
            }
        }

        $cutoffNext = today()->addMonthsNoOverflow(4)->addDay()->toDateString();
        $pasDue = 0;
        $asmDue = 0;
        RegistryRecord::query()
            ->whereIn('module', ['pas', 'assess_internal', 'assess_hc'])
            ->whereNotNull('due_date')
            ->where('due_date', '<', $cutoffNext)
            ->get(['module', 'due_date', 'data'])
            ->each(function (RegistryRecord $r) use ($singleStation, $scope, $nikSet, $separatedNiks, &$pasDue, &$asmDue): void {
                $k = strtoupper(trim((string) ($r->data['nik'] ?? '')));
                if ($k !== '' && isset($separatedNiks[$k])) {
                    return;
                }
                if (($singleStation || $scope->stations !== null) && ($k === '' || ! isset($nikSet[$k]))) {
                    return;
                }
                if ($r->module === 'pas') {
                    $pasDue++;
                } else {
                    $asmDue++;
                }
            });

        $hasUnlinked = DB::table('employee_trainings')->whereNull('employee_id')->exists();
        $trQuery = DB::table('employee_trainings as et')
            ->whereNotNull('et.expiry_date')
            ->where('et.expiry_date', '<', $cutoffNext);
        if ($separatedIds !== []) {
            $sepNikList = array_keys($separatedNiks);
            if (! $hasUnlinked) {
                foreach (array_chunk($separatedIds, 450) as $chunk) {
                    $trQuery->whereNotIn('et.employee_id', $chunk);
                }
            } else {
                $trQuery->where(function ($sub) use ($separatedIds, $sepNikList): void {
                    $sub->where(function ($linked) use ($separatedIds): void {
                        $linked->whereNotNull('et.employee_id');
                        foreach (array_chunk($separatedIds, 450) as $chunk) {
                            $linked->whereNotIn('et.employee_id', $chunk);
                        }
                    })->orWhere(function ($unlinked) use ($sepNikList): void {
                        $unlinked->whereNull('et.employee_id');
                        foreach (array_chunk($sepNikList, 450) as $chunk) {
                            $unlinked->whereNotIn(DB::raw('UPPER(TRIM(et.employee_nik))'), $chunk);
                        }
                    });
                });
            }
        }
        if ($singleStation) {
            $trQuery->whereRaw('UPPER(et.station) = ?', [$singleStation]);
        } elseif ($scope->stations !== null && $scope->stations !== []) {
            $trQuery->whereIn(DB::raw('UPPER(et.station)'), array_map('strtoupper', $scope->stations));
        }
        $trainingDue = (int) $trQuery->count();

        $attendanceRollup = app(RosterManpowerService::class)->attendanceAndRosterPeriodRollup($from, $to, $singleStation);

        $activeRows = $empRows->filter(fn (Employee $e): bool => ! $e->isSeparated());
        $resigned = $empRows->filter(fn (Employee $e): bool => $e->isResigned())->count();
        $inactive = $empRows->filter(fn (Employee $e): bool => $e->isSeparated() && ! $e->isResigned())->count();
        $leave = $activeRows->filter(fn (Employee $e): bool => strcasecmp(trim((string) ($e->status ?: '')), 'Cuti') === 0)->count();
        $activeNonLeave = $activeRows->filter(fn (Employee $e): bool => strcasecmp(trim((string) ($e->status ?: 'Aktif')), 'Cuti') !== 0);

        return [
            'from' => $from,
            'to' => $to,
            'station' => $singleStation,
            'headcount' => [
                'total' => $empRows->count(),
                'active' => $activeNonLeave->count(),
                'resigned' => $resigned,
                'leave' => $leave,
                'inactive' => $inactive,
                'pkwtt' => $activeNonLeave->where('contract_type', 'PKWTT')->count(),
                'pkwt' => $activeNonLeave->where('contract_type', '!=', 'PKWTT')->count(),
            ],
            'expiry' => [
                'total' => $pasDue + $contractDue + $idCardDue + $trainingDue + $asmDue,
                'pas' => $pasDue,
                'contract' => $contractDue,
                'id_card' => $idCardDue,
                'training' => $trainingDue,
                'assessment' => $asmDue,
            ],
            'attendance' => $attendanceRollup,
        ];
    }

    /**
     * Cross-module summary for R00 part readiness, transit checks, specialist projects,
     * tools & equipment calibration, and technical documents.
     *
     * @return array<string, mixed>
     */
    private function getOperationalSupportSummary(): array
    {
        $scope = $this->scope();
        $singleStation = $this->selectedStation !== ''
            ? strtoupper(trim($this->selectedStation))
            : ($scope->stations !== null && count($scope->stations) === 1 ? strtoupper(trim((string) $scope->stations[0])) : null);

        // 1. DJA NSRDI R00
        $r00 = [
            'total' => 0,
            'ok' => 0,
            'not_ok' => 0,
            'pending' => 0,
            'readiness_rate' => 0,
        ];
        if ($this->tableExists('dja_nsrdi_r00s')) {
            $r00Query = DB::table('dja_nsrdi_r00s');
            if ($singleStation) {
                $r00Query->whereRaw('UPPER(plan_station) = ?', [$singleStation]);
            } elseif ($scope->stations !== null && $scope->stations !== []) {
                $r00Query->whereIn(DB::raw('UPPER(plan_station)'), array_map('strtoupper', $scope->stations));
            }
            $r00Agg = $r00Query->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN readiness_status = 'OK' THEN 1 ELSE 0 END) as ok_count,
                SUM(CASE WHEN readiness_status = 'NOT OK' THEN 1 ELSE 0 END) as not_ok_count,
                SUM(CASE WHEN readiness_status NOT IN ('OK', 'NOT OK') OR readiness_status IS NULL THEN 1 ELSE 0 END) as pending_count
            ")->first();

            $r00Total = (int) ($r00Agg->total ?? 0);
            $r00Ok = (int) ($r00Agg->ok_count ?? 0);
            $r00NotOk = (int) ($r00Agg->not_ok_count ?? 0);
            $r00Pending = (int) ($r00Agg->pending_count ?? 0);
            $decided = $r00Ok + $r00NotOk;

            $r00 = [
                'total' => $r00Total,
                'ok' => $r00Ok,
                'not_ok' => $r00NotOk,
                'pending' => $r00Pending,
                'readiness_rate' => $decided > 0 ? round(($r00Ok / $decided) * 100) : 0,
            ];
        }

        // 2. Transit Check (live from Daily Report CBM & AIEC)
        $transitStations = $singleStation !== null
            ? [$singleStation]
            : (($scope->stations !== null && $scope->stations !== []) ? $scope->stations : null);
        $transit = app(\App\Services\TransitCheck\TransitCheckReportService::class)
            ->summaryCounts(null, $transitStations);

        // 3. Specialist Projects
        $specialist = [
            'total' => 0,
            'on_progress' => 0,
            'completed' => 0,
            'avg_progress' => 0,
        ];
        if ($this->tableExists('specialist_projects')) {
            $spQuery = DB::table('specialist_projects');
            if ($singleStation) {
                $spQuery->whereRaw('UPPER(station) = ?', [$singleStation]);
            } elseif ($scope->stations !== null && $scope->stations !== []) {
                $spQuery->whereIn(DB::raw('UPPER(station)'), array_map('strtoupper', $scope->stations));
            }
            $spAgg = $spQuery->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'On Progress' THEN 1 ELSE 0 END) as progress_count,
                SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed_count,
                AVG(COALESCE(progress, 0)) as avg_prog
            ")->first();

            $specialist = [
                'total' => (int) ($spAgg->total ?? 0),
                'on_progress' => (int) ($spAgg->progress_count ?? 0),
                'completed' => (int) ($spAgg->completed_count ?? 0),
                'avg_progress' => round((float) ($spAgg->avg_prog ?? 0)),
            ];
        }

        // 4. Tools & Equipment
        $tools = [
            'total' => 0,
            'available' => 0,
            'in_use' => 0,
            'maintenance' => 0,
            'expiring_soon' => 0,
        ];
        if ($this->tableExists('tools_equipment')) {
            $toolsQuery = DB::table('tools_equipment');
            if ($scope->stations !== null || $singleStation !== null) {
                if (SchemaCache::hasColumn('tools_equipment', 'station')) {
                    if ($singleStation !== null) {
                        $toolsQuery->whereRaw("UPPER(TRIM(COALESCE(station, ''))) = ?", [$singleStation]);
                    } elseif ($scope->stations === []) {
                        $toolsQuery->whereRaw('1 = 0');
                    } else {
                        $toolsQuery->whereIn(DB::raw("UPPER(TRIM(COALESCE(station, '')))"), array_map('strtoupper', $scope->stations));
                    }
                }
            }
            $toolCutoff = today()->addDays(30)->toDateString();
            $toolAgg = $toolsQuery->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'Available' THEN 1 ELSE 0 END) as available_count,
                SUM(CASE WHEN status = 'In Use' THEN 1 ELSE 0 END) as in_use_count,
                SUM(CASE WHEN status = 'Maintenance' THEN 1 ELSE 0 END) as maintenance_count,
                SUM(CASE WHEN calibration_expiry IS NOT NULL AND calibration_expiry <= ? THEN 1 ELSE 0 END) as expiring_count
            ", [$toolCutoff])->first();

            $tools = [
                'total' => (int) ($toolAgg->total ?? 0),
                'available' => (int) ($toolAgg->available_count ?? 0),
                'in_use' => (int) ($toolAgg->in_use_count ?? 0),
                'maintenance' => (int) ($toolAgg->maintenance_count ?? 0),
                'expiring_soon' => (int) ($toolAgg->expiring_count ?? 0),
            ];
        }

        // 5. Inspection, Surveillance & Audits (scoped, real avg score + open findings)
        $inspection = [
            'surveillance_total' => 0,
            'surveillance_avg_score' => null,
            'surveillance_open_defects' => 0,
            'self_audit_total' => 0,
            'self_audit_open_defects' => 0,
            'pn_investigate_total' => 0,
        ];
        $stationList = $singleStation !== null
            ? [$singleStation]
            : ($scope->stations !== null ? array_map('strtoupper', $scope->stations) : null);

        if ($this->tableExists('acsc_inspections')) {
            $acscQ = DB::table('acsc_inspections');
            if ($stationList !== null) {
                if ($stationList === []) {
                    $acscQ->whereRaw('1 = 0');
                } else {
                    $acscQ->whereIn(DB::raw("UPPER(TRIM(COALESCE(sta_sector, '')))"), $stationList);
                }
            }
            $acscAgg = $acscQ->selectRaw('COUNT(*) as total, AVG(score_total) as avg_score')->first();
            $inspection['surveillance_total'] = (int) ($acscAgg->total ?? 0);
            $inspection['surveillance_avg_score'] = $acscAgg->avg_score !== null ? round((float) $acscAgg->avg_score, 1) : null;

            if ($this->tableExists('acsc_defects')) {
                $defQ = DB::table('acsc_defects as ad')
                    ->join('acsc_inspections as ai', 'ai.id', '=', 'ad.inspection_id')
                    ->whereRaw("LOWER(COALESCE(ad.status, 'open')) != 'closed'");
                if ($stationList !== null) {
                    if ($stationList === []) {
                        $defQ->whereRaw('1 = 0');
                    } else {
                        $defQ->whereIn(DB::raw("UPPER(TRIM(COALESCE(ai.sta_sector, '')))"), $stationList);
                    }
                }
                $inspection['surveillance_open_defects'] = (int) $defQ->count();
            }
        }
        if ($this->tableExists('self_audits')) {
            $saQ = DB::table('self_audits');
            if ($stationList !== null) {
                if ($stationList === []) {
                    $saQ->whereRaw('1 = 0');
                } else {
                    $saQ->whereIn(DB::raw("UPPER(TRIM(COALESCE(station, '')))"), $stationList);
                }
            }
            $inspection['self_audit_total'] = (int) $saQ->count();

            if ($this->tableExists('self_audit_defects')) {
                $sadQ = DB::table('self_audit_defects as sad')
                    ->join('self_audits as sa', 'sa.id', '=', 'sad.self_audit_id')
                    ->whereRaw("LOWER(COALESCE(sad.status, 'open')) != 'closed'");
                if ($stationList !== null) {
                    if ($stationList === []) {
                        $sadQ->whereRaw('1 = 0');
                    } else {
                        $sadQ->whereIn(DB::raw("UPPER(TRIM(COALESCE(sa.station, '')))"), $stationList);
                    }
                }
                $inspection['self_audit_open_defects'] = (int) $sadQ->count();
            }
        }
        if ($this->tableExists('pn_investigations')) {
            $inspection['pn_investigate_total'] = (int) DB::table('pn_investigations')->count();
        }

        // 6. CMPM & SOP Technical Documents
        $documents = [
            'total' => 0,
            'sop' => 0,
            'cmpm' => 0,
            'regulasi' => 0,
            'template' => 0,
        ];
        if ($this->tableExists('documents')) {
            $docAgg = DB::table('documents')->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN LOWER(category) = 'sop' THEN 1 ELSE 0 END) as sop_count,
                SUM(CASE WHEN LOWER(category) = 'cmpm' THEN 1 ELSE 0 END) as cmpm_count,
                SUM(CASE WHEN LOWER(category) = 'regulasi' THEN 1 ELSE 0 END) as regulasi_count,
                SUM(CASE WHEN LOWER(category) = 'template' THEN 1 ELSE 0 END) as template_count
            ")->first();

            $documents = [
                'total' => (int) ($docAgg->total ?? 0),
                'sop' => (int) ($docAgg->sop_count ?? 0),
                'cmpm' => (int) ($docAgg->cmpm_count ?? 0),
                'regulasi' => (int) ($docAgg->regulasi_count ?? 0),
                'template' => (int) ($docAgg->template_count ?? 0),
            ];
        }

        // 7. Daily Attendance Today (fast SQL per-station scheduled vs recorded)
        $todayStr = now()->toDateString();
        $attendanceToday = [
            'date' => $todayStr,
            'scheduled' => 0,
            'recorded' => 0,
            'pending' => 0,
            'completion_pct' => 0.0,
            'stations_total' => 0,
            'stations_reported' => 0,
            'stations_missing' => 0,
        ];
        if ($this->tableExists('roster_entries') && $this->tableExists('attendance_records')) {
            $nonWorkingCodes = [
                'OFF', 'C', 'CT', 'CUTI', 'AL', 'LEAVE',
                'S', 'SK', 'SKT', 'SAKIT', 'SICK',
                'A', 'ALPA', 'ALPHA',
                'P00', 'TR', 'TRN', 'TRAINING',
                'SPD', 'ASM', 'ASSESSMENT', 'LIBUR',
            ];
            $nwPlaceholders = implode(', ', array_fill(0, count($nonWorkingCodes), '?'));
            $roQ = DB::table('roster_entries as r')
                ->leftJoin('attendance_records as a', function ($join) use ($todayStr): void {
                    $join->on(DB::raw('UPPER(TRIM(a.employee_nik))'), '=', DB::raw('UPPER(TRIM(r.employee_id))'))
                        ->whereDate('a.work_date', $todayStr);
                })
                ->whereDate('r.work_date', $todayStr)
                ->where(static function ($q) use ($nwPlaceholders, $nonWorkingCodes): void {
                    $q->where(static function ($sq): void {
                        $sq->whereNotNull('r.shift')
                            ->whereRaw("TRIM(COALESCE(r.shift, '')) != ''");
                    })->orWhere(static function ($sq) use ($nwPlaceholders, $nonWorkingCodes): void {
                        $sq->whereNotNull('r.shift_code')
                            ->whereRaw("TRIM(COALESCE(r.shift_code, '')) != ''")
                            ->whereRaw("UPPER(TRIM(r.shift_code)) NOT IN ({$nwPlaceholders})", $nonWorkingCodes);
                    });
                });

            if ($stationList !== null) {
                if ($stationList === []) {
                    $roQ->whereRaw('1 = 0');
                } else {
                    $roQ->whereIn(DB::raw("UPPER(TRIM(COALESCE(r.station, '')))"), $stationList);
                }
            }

            $attRows = $roQ
                ->selectRaw("
                    UPPER(TRIM(COALESCE(r.station, ''))) as sta,
                    COUNT(DISTINCT r.employee_id) as scheduled_cnt,
                    COUNT(DISTINCT CASE WHEN a.id IS NOT NULL AND UPPER(TRIM(COALESCE(a.status_code, ''))) IN ('H','S','SPD','ASM','C') THEN r.employee_id ELSE NULL END) as recorded_cnt
                ")
                ->groupBy(DB::raw("UPPER(TRIM(COALESCE(r.station, '')))"))
                ->get();

            $scheduledTotal = 0;
            $recordedTotal = 0;
            $staReported = 0;
            $staMissing = 0;
            foreach ($attRows as $ar) {
                $sch = (int) ($ar->scheduled_cnt ?? 0);
                $rec = (int) ($ar->recorded_cnt ?? 0);
                if ($sch <= 0) {
                    continue;
                }
                $scheduledTotal += $sch;
                $recordedTotal += $rec;
                if ($rec > 0) {
                    $staReported++;
                } else {
                    $staMissing++;
                }
            }

            $attendanceToday = [
                'date' => $todayStr,
                'scheduled' => $scheduledTotal,
                'recorded' => $recordedTotal,
                'pending' => max(0, $scheduledTotal - $recordedTotal),
                'completion_pct' => $scheduledTotal > 0 ? round(($recordedTotal / $scheduledTotal) * 100, 1) : 0.0,
                'stations_total' => $staReported + $staMissing,
                'stations_reported' => $staReported,
                'stations_missing' => $staMissing,
            ];
        }

        // 8. Fumigation Interval Monitoring
        $fumigation = [
            'total' => 0,
            'compliant' => 0,
            'due_soon' => 0,
            'overdue' => 0,
            'no_record' => 0,
            'compliance_pct' => 0.0,
        ];
        if ($this->tableExists('fumigation_wos') && $this->tableExists('aircrafts')) {
            try {
                $fumSummary = app(FumigationMonitoringService::class)
                    ->buildMonitoring(['ac_status' => 'Aktif'])['summary'] ?? [];
                $fumTotal = (int) ($fumSummary['total'] ?? 0);
                $fumCompliant = (int) ($fumSummary['compliant'] ?? 0);
                $fumigation = [
                    'total' => $fumTotal,
                    'compliant' => $fumCompliant,
                    'due_soon' => (int) ($fumSummary['due_soon'] ?? 0),
                    'overdue' => (int) ($fumSummary['overdue'] ?? 0),
                    'no_record' => (int) ($fumSummary['no_record'] ?? 0),
                    'compliance_pct' => $fumTotal > 0 ? round(($fumCompliant / $fumTotal) * 100, 1) : 0.0,
                ];
            } catch (\Throwable) {
                // Keep zero fallback if monitoring cannot run.
            }
        }

        // 9. Briefing & 5R Compliance (latest date with entries within last 7 days, default yesterday)
        $compDate = now()->subDay()->toDateString();
        $compliance5r = [
            'date' => $compDate,
            'submitted' => 0,
            'complete' => 0,
            'incomplete' => 0,
            'stations_count' => 0,
            'complete_pct' => 0.0,
        ];
        if ($this->tableExists('compliance_entries')) {
            $recentFrom = now()->subDays(7)->toDateString();
            $latestCompQ = DB::table('compliance_entries')
                ->whereDate('work_date', '>=', $recentFrom)
                ->whereDate('work_date', '<=', $todayStr);
            if ($stationList !== null) {
                if ($stationList === []) {
                    $latestCompQ->whereRaw('1 = 0');
                } else {
                    $latestCompQ->whereIn(DB::raw("UPPER(TRIM(COALESCE(station, '')))"), $stationList);
                }
            }
            $latestCompDate = $latestCompQ->max('work_date');
            if ($latestCompDate) {
                $compDate = Carbon::parse($latestCompDate)->toDateString();
                $compAggQ = DB::table('compliance_entries')->whereDate('work_date', $compDate);
                if ($stationList !== null) {
                    if ($stationList === []) {
                        $compAggQ->whereRaw('1 = 0');
                    } else {
                        $compAggQ->whereIn(DB::raw("UPPER(TRIM(COALESCE(station, '')))"), $stationList);
                    }
                }
                $compAgg = $compAggQ->selectRaw("
                    SUM(CASE WHEN (COALESCE(url_5r, '') != '' OR COALESCE(id_5r, '') != '' OR COALESCE(url_att, '') != '' OR COALESCE(id_att, '') != '' OR COALESCE(url_brf, '') != '' OR COALESCE(id_brf, '') != '') THEN 1 ELSE 0 END) as submitted_cnt,
                    SUM(CASE WHEN (COALESCE(url_5r, '') != '' OR COALESCE(id_5r, '') != '') AND (COALESCE(url_att, '') != '' OR COALESCE(id_att, '') != '') AND (COALESCE(url_brf, '') != '' OR COALESCE(id_brf, '') != '') THEN 1 ELSE 0 END) as complete_cnt,
                    COUNT(DISTINCT UPPER(TRIM(COALESCE(station, '')))) as sta_cnt
                ")->first();

                $subCnt = (int) ($compAgg->submitted_cnt ?? 0);
                $cmpCnt = (int) ($compAgg->complete_cnt ?? 0);
                $compliance5r = [
                    'date' => $compDate,
                    'submitted' => $subCnt,
                    'complete' => $cmpCnt,
                    'incomplete' => max(0, $subCnt - $cmpCnt),
                    'stations_count' => (int) ($compAgg->sta_cnt ?? 0),
                    'complete_pct' => $subCnt > 0 ? round(($cmpCnt / $subCnt) * 100, 1) : 0.0,
                ];
            }
        }

        return [
            'r00' => $r00,
            'transit' => $transit,
            'specialist' => $specialist,
            'tools' => $tools,
            'inspection' => $inspection,
            'documents' => $documents,
            'attendance_today' => $attendanceToday,
            'fumigation' => $fumigation,
            'compliance_5r' => $compliance5r,
        ];
    }

    private function getExecutiveInsights(array $stats): array
    {
        $pw = (array) ($stats['planning_workload'] ?? []);
        $wo = (array) ($pw['wo'] ?? ['dja_deploy' => 0, 'dja_closed' => 0, 'dja_open' => 0, 'dja_rate' => 0, 'unplanned' => 0, 'total' => 0]);
        $dmi = (array) ($pw['dmi'] ?? ['dja_deploy' => 0, 'dja_closed' => 0, 'dja_open' => 0, 'dja_rate' => 0, 'unplanned' => 0, 'total' => 0]);
        $nsrdi = (array) ($pw['nsrdi'] ?? ['dja_deploy' => 0, 'dja_closed' => 0, 'dja_open' => 0, 'dja_rate' => 0, 'unplanned' => 0, 'total' => 0]);
        $totDja = (array) ($pw['total_dja'] ?? ['deploy' => 0, 'closed' => 0, 'open' => 0, 'rate' => 0]);
        $totUnplanned = (array) ($pw['total_unplanned'] ?? ['deploy' => 0, 'closed' => 0, 'open' => 0, 'rate' => 0]);
        $totConsolidated = (array) ($pw['total_consolidated'] ?? ['deploy' => 0, 'closed' => 0, 'open' => 0, 'rate' => 0]);

        $djaDeploy = (int) ($totDja['deploy'] ?? ($stats['dja']['total'] ?? 0));
        $djaClosed = (int) ($totDja['closed'] ?? ($stats['dja']['closed'] ?? 0));
        $djaOpen = (int) ($totDja['open'] ?? ($stats['dja']['open'] ?? 0));
        $djaRate = (float) ($totDja['rate'] ?? ($stats['dja']['close_rate'] ?? 0));

        $unplannedDeploy = (int) ($totUnplanned['deploy'] ?? ($stats['unplanned']['total'] ?? 0));
        $unplannedClosed = (int) ($totUnplanned['closed'] ?? ($stats['unplanned']['closed'] ?? 0));
        $unplannedOpen = (int) ($totUnplanned['open'] ?? ($stats['unplanned']['open'] ?? 0));
        $unplannedRate = (float) ($totUnplanned['rate'] ?? ($stats['unplanned']['close_rate'] ?? 0));

        $grandDeploy = (int) ($totConsolidated['deploy'] ?? ($djaDeploy + $unplannedDeploy));
        $grandClosed = (int) ($totConsolidated['closed'] ?? ($djaClosed + $unplannedClosed));
        $grandOpen = (int) ($totConsolidated['open'] ?? ($djaOpen + $unplannedOpen));
        $grandRate = (float) ($totConsolidated['rate'] ?? ($grandDeploy > 0 ? round(($grandClosed / $grandDeploy) * 100, 1) : 0.0));

        $manPower = (int) ($stats['man_power'] ?? 0);
        $manHours = (float) ($stats['man_hours'] ?? 0);
        $ronCount = (int) ($stats['capacity_summary']['ron_count'] ?? 0);
        $recurringCount = count((array) ($stats['recurring_ns'] ?? []));

        // Holding codes & reasons: ONLY WO & NSRDI (DMI excluded per planner requirement)
        $openCodes = (array) ($stats['open_codes'] ?? []);
        arsort($openCodes);
        $topCode = ! empty($openCodes) ? (string) array_key_first($openCodes) : null;
        $topCodeCount = $topCode ? (int) $openCodes[$topCode] : 0;

        $codeDescriptions = [
            'NS' => 'No Spare',
            'TC' => 'Time Constraint',
            'IRR' => 'Irregularity',
            'MP' => 'Man Power',
            'GSE' => 'Ground Support Equipment',
            'WT' => 'Weather',
            'OTHER' => 'Other',
        ];

        // Station with highest open backlog: ONLY WO & NSRDI
        $openStations = (array) ($stats['open_stations_count'] ?? []);
        arsort($openStations);
        $topStation = ! empty($openStations) ? (string) array_key_first($openStations) : null;
        $topStationCount = $topStation ? (int) $openStations[$topStation] : 0;

        // Top defect category from real CBM logs
        $topDefects = (array) ($stats['top_defects'] ?? []);
        $topDefectName = null;
        $topDefectCount = 0;
        if (! empty($topDefects) && isset($topDefects[0])) {
            $firstDef = $topDefects[0];
            if (is_array($firstDef)) {
                $topDefectName = (string) ($firstDef['category'] ?? '');
                $topDefectCount = (int) ($firstDef['count'] ?? 0);
            } elseif (is_object($firstDef)) {
                $topDefectName = (string) ($firstDef->category ?? '');
                $topDefectCount = (int) ($firstDef->count ?? 0);
            }
        }

        // Operational Status Assessment based strictly on actual metrics
        if ($djaDeploy === 0) {
            $status = 'optimal';
            $statusLabel = 'NO DJA';
            $statusBadgeClass = 'cbm-insight-optimal';
            $statusColor = '#10b981';
            $headline = 'Tidak ada DJA aktif pada cakupan ini.';
        } elseif ($djaRate >= 80 && $djaOpen <= 10) {
            $status = 'optimal';
            $statusLabel = 'ON TRACK';
            $statusBadgeClass = 'cbm-insight-optimal';
            $statusColor = '#10b981';
            $headline = "Close rate DJA {$djaRate}% ({$djaClosed}/{$djaDeploy}), {$djaOpen} Open.";
        } elseif ($djaRate >= 60 || $djaOpen <= 25) {
            $status = 'warning';
            $statusLabel = 'WATCH';
            $statusBadgeClass = 'cbm-insight-warning';
            $statusColor = '#f59e0b';
            $headline = "Close rate DJA {$djaRate}% ({$djaClosed}/{$djaDeploy}), {$djaOpen} Open.";
        } else {
            $status = 'critical';
            $statusLabel = 'BACKLOG';
            $statusBadgeClass = 'cbm-insight-critical';
            $statusColor = '#ef4444';
            $headline = "Close rate DJA {$djaRate}%, {$djaOpen} dari {$djaDeploy} belum Closed.";
        }

        // 1. Workload & Performance Observations
        $observations = [
            "Close rate DJA <strong>{$djaRate}%</strong> ({$djaClosed} Closed dari {$djaDeploy} Deploy, {$djaOpen} Open).",
            "Per tipe: WO <strong>{$wo['dja_rate']}%</strong> ({$wo['dja_closed']}/{$wo['dja_deploy']}), NSRDI <strong>{$nsrdi['dja_rate']}%</strong> ({$nsrdi['dja_closed']}/{$nsrdi['dja_deploy']}), DMI <strong>{$dmi['dja_rate']}%</strong> ({$dmi['dja_closed']}/{$dmi['dja_deploy']}).",
            "Unplanned <strong>{$unplannedDeploy}</strong> ({$unplannedClosed} Closed, rate <strong>{$unplannedRate}%</strong>).",
            "Total DJA + Unplanned <strong>{$grandDeploy}</strong> ({$grandClosed} Closed, <span style='color:#ef4444;font-weight:700;'>{$grandOpen} Open</span>, rate <strong>{$grandRate}%</strong>).",
        ];
        if ($manHours > 0 || $manPower > 0) {
            $observations[] = "<strong>{$manHours} Man Hours</strong> oleh <strong>{$manPower}</strong> teknisi.";
        } elseif ($ronCount > 0) {
            $observations[] = "<strong>{$ronCount}</strong> A/C RON.";
        }

        // 2. Bottlenecks & Holding Items (Strictly WO & NSRDI)
        $bottlenecks = [];
        if ($topCode && $topCodeCount > 0) {
            $codeDesc = e($codeDescriptions[$topCode] ?? 'Holding Code '.$topCode);
            $safeCode = e($topCode);
            $bottlenecks[] = "Holding code terbanyak: <strong>{$safeCode}</strong> ({$codeDesc}), <strong>{$topCodeCount}</strong> item.";
        } else {
            $bottlenecks[] = 'Tidak ada holding code Open di WO dan NSRDI.';
        }

        if ($topStation && $topStationCount > 0) {
            $safeStation = e($topStation);
            $bottlenecks[] = "Open terbanyak: <strong>Station {$safeStation}</strong> ({$topStationCount} item).";
        } else {
            $bottlenecks[] = 'Tidak ada backlog per station.';
        }

        if ($topDefectName && $topDefectCount > 0) {
            $safeDefect = e($topDefectName);
            $bottlenecks[] = "Defect terbanyak: <strong>{$safeDefect}</strong> ({$topDefectCount}).";
        }

        if ($recurringCount > 0) {
            $bottlenecks[] = "<strong style='color:#ef4444;'>{$recurringCount} recurring No Spare</strong> dalam 30 hari.";
        } else {
            $bottlenecks[] = 'Tidak ada recurring No Spare.';
        }

        // 3. Operational Shift Actions: only when the data points at something to act on
        $recommendations = [];

        // High priority
        if ($topCode === 'NS' && $topStation) {
            $recommendations[] = [
                'priority' => 'High',
                'badge' => 'Material Allocation',
                'tone' => '#ef4444',
                'title' => "Part Expediting: Station {$topStation}",
                'description' => "Koordinasi material NS ke Station {$topStation} untuk A/C RON.",
            ];
        } elseif ($topCode === 'TC' && $topStation) {
            $recommendations[] = [
                'priority' => 'High',
                'badge' => 'RON Ground Time',
                'tone' => '#ef4444',
                'title' => "Ground Time: Station {$topStation}",
                'description' => "Pakai ground time panjang di Station {$topStation} untuk item Code TC.",
            ];
        } elseif ($topStation && $topStationCount > 0) {
            $recommendations[] = [
                'priority' => 'High',
                'badge' => 'Backlog Clearance',
                'tone' => '#ef4444',
                'title' => "Backlog: Station {$topStation}",
                'description' => "Fokuskan shift malam di Station {$topStation} untuk {$topStationCount} Open.",
            ];
        }

        // Medium priority
        if ($recurringCount > 0) {
            $recommendations[] = [
                'priority' => 'Medium',
                'badge' => 'Escalation',
                'tone' => '#f59e0b',
                'title' => 'Recurring No Spare',
                'description' => "Eskalasi {$recurringCount} A/C recurring No Spare ke Material Planning.",
            ];
        } elseif ($topCode && $topCodeCount > 0) {
            $recommendations[] = [
                'priority' => 'Medium',
                'badge' => 'Task Follow-up',
                'tone' => '#f59e0b',
                'title' => "Holding Code {$topCode} Monitoring",
                'description' => "Follow up {$topCodeCount} item holding code {$topCode}.",
            ];
        }

        return [
            'status' => $status,
            'status_label' => $statusLabel,
            'status_badge_class' => $statusBadgeClass,
            'status_color' => $statusColor,
            'headline' => $headline,
            'observations' => $observations,
            'bottlenecks' => $bottlenecks,
            'recommendations' => $recommendations,
        ];
    }

    private function getAdvancedAnalytics(array $stats): array
    {
        $labels = $stats['trendLabels'] ?? ['H-6', 'H-5', 'H-4', 'H-3', 'H-2', 'H-1', 'Hari Ini'];
        $trendDja = $stats['trendDja'] ?? array_fill(0, count($labels), 0);
        $trendUnplanned = $stats['trendUnplanned'] ?? array_fill(0, count($labels), 0);
        $trendCml = $stats['trendCmlClosed'] ?? array_fill(0, count($labels), 0);
        $trendAc = $stats['trendAcTotal'] ?? array_fill(0, count($labels), 0);
        $trendClosed = $stats['trendClosed'] ?? array_fill(0, count($labels), 0);
        $targetDates = $stats['trendTargetDates'] ?? [];

        // 1. Stacked Area (Daily task volume distribution)
        $stackedArea = [
            'labels' => $labels,
            'dja' => $trendDja,
            'unplanned' => $trendUnplanned,
            'cml' => $trendCml,
            'ac' => $trendAc,
        ];

        // 2. 100% Stacked Bar (per station)
        $stationStats = $stats['stationStats'] ?? [];
        $stnLabels = [];
        $stnClosedPct = [];
        $stnOpenPct = [];
        $stnRaw = [];

        // Filter and sort stations with real activity
        $sortedStns = collect($stationStats)->sortByDesc(fn ($s) => (int) ($s['total'] ?? 0));
        $activeStns = $sortedStns->filter(fn ($s) => ((int) ($s['total'] ?? 0)) > 0);
        $topStns = ($activeStns->isNotEmpty() ? $activeStns : $sortedStns)->take(8);

        foreach ($topStns as $stnCode => $stnData) {
            $stnLabels[] = (string) $stnCode;
            $tot = (int) ($stnData['total'] ?? 0);
            $cls = (int) ($stnData['closed'] ?? 0);
            $op = (int) ($stnData['open'] ?? max(0, $tot - $cls));
            if ($tot > 0) {
                $cRate = round(($cls / $tot) * 100, 1);
                $oRate = round(100 - $cRate, 1);
            } else {
                $cRate = 0.0;
                $oRate = 0.0;
            }
            $stnClosedPct[] = $cRate;
            $stnOpenPct[] = $oRate;
            $stnRaw[] = ['closed' => $cls, 'open' => $op, 'total' => $tot];
        }

        // 3. Stepped Area (Cumulative tasks inbound vs completed)
        $cumInbound = [];
        $cumClosed = [];
        $runIn = 0;
        $runCl = 0;
        foreach ($labels as $idx => $lbl) {
            $inThisDay = ($trendDja[$idx] ?? 0) + ($trendUnplanned[$idx] ?? 0);
            $clThisDay = ($trendClosed[$idx] ?? 0);
            $runIn += $inThisDay;
            $runCl += $clThisDay;
            $cumInbound[] = $runIn;
            $cumClosed[] = $runCl;
        }

        // 4. Bubble Chart (Station Workload vs Real Aging Matrix)
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $dateDiffExpr = $isSqlite ? "julianday('now') - julianday(date)" : 'DATEDIFF(NOW(), date)';

        $stationAgingMap = [];
        try {
            $agingStaExpr = "UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), '')))";
            $stationAgingMap = $this->applyStationFilter(DB::table('wo_logs'), 'wo_logs')
                ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) <> ?", ['closed'])
                ->whereRaw("{$agingStaExpr} <> ''")
                ->select(DB::raw("{$agingStaExpr} as station"), DB::raw("AVG({$dateDiffExpr}) as avg_days"))
                ->groupBy(DB::raw($agingStaExpr))
                ->pluck('avg_days', 'station')
                ->all();
        } catch (\Throwable $e) {
            $stationAgingMap = [];
        }

        $bubbleData = [];
        $colors = ['#3b82f6', '#10b981', '#f59e0b', '#6366f1', '#06b6d4', '#0ea5e9', '#14b8a6', '#2563eb'];
        $i = 0;
        foreach ($topStns as $stnCode => $stnData) {
            $tot = (int) ($stnData['total'] ?? 0);
            $open = (int) ($stnData['open'] ?? 0);
            $avgAging = isset($stationAgingMap[$stnCode]) ? round((float) $stationAgingMap[$stnCode], 1) : 0.0;
            $r = min(22, max(8, (int) round(sqrt(max(1, $tot)) * 4)));
            $bubbleData[] = [
                'x' => $tot,
                'y' => $avgAging,
                'r' => $r,
                'station' => (string) $stnCode,
                'open' => $open,
                'color' => $colors[$i % count($colors)],
            ];
            $i++;
        }

        // 5. Radar Chart (5 Operational Pillars based on real data)
        $djaCloseRate = (float) ($stats['dja']['close_rate'] ?? 0);
        $unplannedCloseRate = (float) ($stats['unplanned']['close_rate'] ?? 0);
        $acCloseRate = (float) ($stats['ac']['close_rate'] ?? 0);

        // On-time SLA rate (from NSRDI overdue vs open)
        $nsrdiOverdueCount = array_sum((array) ($stats['nsrdi_overdue'] ?? []));
        $totalNsrdiOpen = (int) ($stats['dja']['nsrdi_open'] ?? 0) + (int) ($stats['unplanned']['nsrdi_open'] ?? 0);
        $onTimeRate = $totalNsrdiOpen > 0
            ? max(0.0, min(100.0, round((1 - ($nsrdiOverdueCount / max(1, $totalNsrdiOpen))) * 100, 1)))
            : 100.0;

        // Part readiness (proportion of open items NOT held for spare parts)
        $openReasons = (array) ($stats['dja_open_reasons'] ?? []);
        $nsHoldCount = 0;
        foreach ($openReasons as $reasonCode => $reasonItem) {
            if (is_array($reasonItem)) {
                $rText = strtolower((string) ($reasonItem['reason'] ?? ($reasonItem['code'] ?? $reasonCode)));
                $cnt = (int) ($reasonItem['count'] ?? 1);
            } else {
                $rText = strtolower((string) $reasonCode);
                $cnt = is_numeric($reasonItem) ? (int) $reasonItem : 1;
            }
            if ($rText === 'ns' || str_contains($rText, 'spare') || str_contains($rText, 'part')) {
                $nsHoldCount += $cnt;
            }
        }
        $totalOpenTasks = (int) ($stats['totalOpen'] ?? 0);
        $partReadiness = $totalOpenTasks > 0
            ? max(20.0, min(100.0, round((1 - ($nsHoldCount / max(1, $totalOpenTasks))) * 100, 1)))
            : 100.0;

        $kpiChart = null;
        try {
            $user = auth()->user();
            $curYear = (int) now()->year;
            $curMonth = (int) now()->month;
            $stationHash = md5(json_encode($this->scope()->stations ?? []));
            $opsVer = app(DashboardSummarySyncService::class)->opsCacheVersion();
            $cacheKey = "dash_kpi_scorecard_v{$opsVer}_{$user?->id}_{$curYear}_{$curMonth}_{$stationHash}";

            $kpiChart = Cache::remember($cacheKey, 60, function () use ($user, $curYear, $curMonth) {
                $card = app(KpiScorecard::class)->build(
                    $curYear,
                    KpiScorecard::sectionsFor($user),
                    $this->scope()->stations,
                    $curMonth,
                    $curMonth
                );
                $names = $values = $colors = $extra = [];
                foreach ($card as $section) {
                    foreach ($section['kpis'] as $kpi) {
                        $now = $kpi['months'][$curMonth] ?? null;
                        if (! $now || $now['achievement'] === null) {
                            continue;
                        }
                        $names[] = $kpi['name'];
                        $values[] = min(150, $now['achievement']);
                        $colors[] = $now['status'] === 'HITS' ? '#34d399' : '#ef4444';
                        $extra[] = $kpi['unit'] === 'percent' ? "{$now['value']}% / target {$kpi['target']}%" : "{$now['value']} / target {$kpi['target']}";
                    }
                }
                if ($names) {
                    return [
                        'id' => 'ops-kpi',
                        'title' => 'KPI Achievement',
                        'sub' => 'pencapaian bulan ini dibanding target (100% = tercapai)',
                        'type' => 'bar',
                        'horizontal' => true,
                        'labels' => $names,
                        'percent' => true,
                        'legend' => false,
                        'datasets' => [['label' => 'Achievement', 'data' => $values, 'colors' => $colors, 'extra' => $extra]],
                    ];
                }

                return null;
            });
        } catch (\Throwable $e) {
            report($e);
        }

        // 6. Candlestick / Turnaround Box Range (from real wo_logs man_hour)
        $catNameMap = [
            'HT' => 'Holding Tank / Lavatory (HT)',
            'OP' => 'Operational Check (OP)',
            'CBMS' => 'Cabin Inspection (CBMS)',
            'EO' => 'Engineering Order (EO)',
            'CBMIC' => 'Cabin Interior Check (CBMIC)',
            'AD' => 'Airworthiness Directive (AD)',
        ];

        [$rangeFrom, $rangeTo] = $this->range();
        $candlestick = [];
        try {
            $catGroups = $this->applyStationFilter(DB::table('wo_logs'), 'wo_logs')
                ->where('date', '>=', $rangeFrom)->where('date', '<=', $rangeTo.' 23:59:59')
                ->whereNotNull('wo_category')->where('wo_category', '!=', '')
                ->where('man_hour', '>', 0)
                ->select('wo_category', 'man_hour')->get()->groupBy('wo_category');

            foreach ($catGroups->sortByDesc(fn ($g) => $g->count())->take(5) as $cat => $rows) {
                $vals = $rows->pluck('man_hour')->map(fn ($v) => (float) $v)->sort()->values();
                $n = $vals->count();
                $candlestick[] = [
                    'name' => $catNameMap[$cat] ?? (string) $cat,
                    'jobs' => $n,
                    'min' => round($vals->first(), 1),
                    'q1' => round($vals->get((int) floor($n * 0.25)), 1),
                    'median' => round($vals->get((int) floor($n * 0.5)), 1),
                    'max' => round($vals->last(), 1),
                ];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // 7. Annotated Timeline (Latest real operational records)
        $timeline = [];
        try {
            // Latest CML
            $latestCml = $this->applyStationFilter(DB::table('cml_logs'), 'cml_logs')
                ->whereNotNull('no_doc')
                ->select('no_doc', 'station', 'status', 'date', 'created_at')
                ->orderByDesc('id')
                ->take(2)
                ->get();
            foreach ($latestCml as $c) {
                $timeStr = $c->created_at ? Carbon::parse($c->created_at)->format('H:i') : Carbon::parse($c->date)->format('d M');
                $isClosed = strtolower((string) $c->status) === 'closed';
                $stn = $c->station ?: 'CGK';
                $timeline[] = [
                    'timestamp' => $c->created_at ?? $c->date,
                    'time' => $timeStr,
                    'title' => "CML Log {$c->no_doc} ({$stn})",
                    'category' => 'Cabin Log',
                    'status' => $c->status ?: 'Open',
                    'status_tone' => $isClosed ? '#10b981' : '#f59e0b',
                    'desc' => "Pencatatan cabin defect item pada Cabin Maintenance Log di Station {$stn} berstatus ".($c->status ?: 'Open').'.',
                ];
            }

            // Latest WO
            $latestWo = $this->applyStationFilter(DB::table('wo_logs'), 'wo_logs')
                ->whereNotNull('wo_number')
                ->select('wo_number', 'wo_category', 'act_station', 'status', 'date', 'created_at')
                ->orderByDesc('id')
                ->take(2)
                ->get();
            foreach ($latestWo as $w) {
                $timeStr = $w->created_at ? Carbon::parse($w->created_at)->format('H:i') : Carbon::parse($w->date)->format('d M');
                $isClosed = strtolower((string) $w->status) === 'closed';
                $stn = $w->act_station ?: 'CGK';
                $cat = $w->wo_category ?: 'CBM';
                $timeline[] = [
                    'timestamp' => $w->created_at ?? $w->date,
                    'time' => $timeStr,
                    'title' => "Work Order {$w->wo_number} [{$cat}]",
                    'category' => 'Work Order',
                    'status' => $w->status ?: 'Open',
                    'status_tone' => $isClosed ? '#10b981' : '#ef4444',
                    'desc' => "Pelaksanaan maintenance order {$cat} di Station {$stn} berstatus ".($w->status ?: 'Open').'.',
                ];
            }

            // Latest Aircraft Cleaning
            $latestAc = $this->applyStationFilter(DB::table('aircraft_cleanings'), 'aircraft_cleanings')
                ->select('aircraft_registration', 'type', 'station', 'shift', 'status', 'date', 'created_at')
                ->orderByDesc('id')
                ->take(2)
                ->get();
            foreach ($latestAc as $a) {
                $timeStr = $a->created_at ? Carbon::parse($a->created_at)->format('H:i') : Carbon::parse($a->date)->format('d M');
                $isClosed = strtolower((string) $a->status) === 'closed';
                $reg = $a->aircraft_registration ?: 'Armada';
                $stn = $a->station ?: 'CGK';
                $timeline[] = [
                    'timestamp' => $a->created_at ?? $a->date,
                    'time' => $timeStr,
                    'title' => "Cleaning {$a->type} {$reg} ({$a->shift})",
                    'category' => 'Cleaning Sanitas',
                    'status' => $a->status ?: 'Closed',
                    'status_tone' => $isClosed ? '#10b981' : '#3b82f6',
                    'desc' => "Pembersihan {$a->type} armada {$reg} di Station {$stn} pada shift {$a->shift}.",
                ];
            }
        } catch (\Throwable $e) {
            // Gracefully ignore
        }

        usort($timeline, fn ($a, $b) => strcmp((string) ($b['timestamp'] ?? ''), (string) ($a['timestamp'] ?? '')));
        $timeline = array_slice($timeline, 0, 5);

        // 8. Table Chart (Station Performance Matrix with single pre-grouped query)
        $stnSparkMap = [];
        if (! empty($topStns) && ! empty($targetDates)) {
            $topCodes = array_map('strval', array_keys(is_array($topStns) ? $topStns : $topStns->all()));
            try {
                $firstStart = $targetDates[0][0] ?? null;
                $lastEnd = end($targetDates)[1] ?? null;
                if ($firstStart && $lastEnd) {
                    $acGrouped = DB::table('aircraft_cleanings')
                        ->whereIn('station', $topCodes)
                        ->whereBetween('date', $this->dateWindow($firstStart, $lastEnd))
                        ->select('station', 'date', DB::raw('COUNT(*) as total'))
                        ->groupBy('station', 'date')
                        ->get();

                    foreach ($acGrouped as $row) {
                        $rowDate = substr((string) $row->date, 0, 10);
                        foreach ($targetDates as $tIdx => $range) {
                            if ($rowDate >= $range[0] && $rowDate <= $range[1]) {
                                $stnSparkMap[$row->station][$tIdx] = ($stnSparkMap[$row->station][$tIdx] ?? 0) + (int) $row->total;
                                break;
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Ignore and use fallback
            }
        }

        $tableChart = [];
        foreach ($topStns as $stnCode => $stnData) {
            $tot = (int) ($stnData['total'] ?? 0);
            $cls = (int) ($stnData['closed'] ?? 0);
            $op = (int) ($stnData['open'] ?? max(0, $tot - $cls));
            $rate = $tot > 0 ? round(($cls / $tot) * 100, 1) : 0.0;

            $spark = [];
            for ($p = 0; $p < count($targetDates); $p++) {
                $spark[] = $stnSparkMap[$stnCode][$p] ?? 0;
            }
            if (array_sum($spark) === 0) {
                $spark = array_fill(0, max(6, count($targetDates)), $cls);
            }

            $tableChart[] = [
                'station' => (string) $stnCode,
                'total' => $tot,
                'closed' => $cls,
                'open' => $op,
                'rate' => $rate,
                'spark' => $spark,
                'status' => $rate >= 80 ? 'Optimal' : ($rate >= 60 ? 'Warning' : 'Kritis'),
                'tone' => $rate >= 80 ? '#10b981' : ($rate >= 60 ? '#f59e0b' : '#ef4444'),
            ];
        }

        // 9. Sparklines for main KPI cards (100% real trend metrics)
        $sparkDja = $trendDja;
        $sparkUnplanned = $trendUnplanned;
        $sparkHours = (array) ($stats['trendManHours'] ?? []);
        $sparkAc = $trendAc;

        // 10. Heatmap (7 Days x 3 Shifts cached intensity from aircraft_cleanings)
        $heatmapDays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $heatmapShifts = ['Pagi', 'Siang', 'Malam'];

        $heatmapMatrix = [];
        try {
            $dowExpr = $isSqlite ? "strftime('%w', date)" : 'DAYOFWEEK(date)';
            $hmRows = $this->applyStationFilter(DB::table('aircraft_cleanings'), 'aircraft_cleanings')
                ->where('date', '>=', $rangeFrom)->where('date', '<=', $rangeTo.' 23:59:59')
                ->whereNotNull('shift')
                ->select(DB::raw("{$dowExpr} as dow"), 'shift', DB::raw('COUNT(*) as cnt'))
                ->groupBy('dow', 'shift')->get();

            $dayMap = $isSqlite
                ? ['1' => 'Senin', '2' => 'Selasa', '3' => 'Rabu', '4' => 'Kamis', '5' => 'Jumat', '6' => 'Sabtu', '0' => 'Minggu']
                : ['2' => 'Senin', '3' => 'Selasa', '4' => 'Rabu', '5' => 'Kamis', '6' => 'Jumat', '7' => 'Sabtu', '1' => 'Minggu'];
            $raw = [];
            foreach ($heatmapDays as $d) {
                $raw[$d] = array_fill_keys($heatmapShifts, 0);
            }
            foreach ($hmRows as $r) {
                $d = $dayMap[(string) $r->dow] ?? null;
                $sh = ucfirst(strtolower(trim((string) $r->shift)));
                if ($d && isset($raw[$d][$sh])) {
                    $raw[$d][$sh] += (int) $r->cnt;
                }
            }
            $maxLoad = max(array_map('max', $raw));
            if ($maxLoad > 0) {
                foreach ($raw as $d => $cells) {
                    $heatmapMatrix[$d] = array_values(array_map(fn ($c) => (int) round($c / $maxLoad * 100), $cells));
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return [
            'stacked_area' => $stackedArea,
            'stacked_bar_100' => [
                'labels' => $stnLabels,
                'closed' => $stnClosedPct,
                'open' => $stnOpenPct,
                'raw' => $stnRaw,
            ],
            'stepped_area' => [
                'labels' => $labels,
                'inbound' => $cumInbound,
                'closed' => $cumClosed,
            ],
            'bubble_chart' => $bubbleData,
            'kpi_chart' => $kpiChart,
            'candlestick' => $candlestick,
            'annotated_timeline' => $timeline,
            'table_chart' => $tableChart,
            'sparklines' => [
                'dja' => $sparkDja,
                'unplanned' => $sparkUnplanned,
                'hours' => $sparkHours,
                'ac' => $sparkAc,
            ],
            'heatmap' => [
                'days' => $heatmapDays,
                'shifts' => $heatmapShifts,
                'matrix' => $heatmapMatrix,
            ],
        ];
    }
}
