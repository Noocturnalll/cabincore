<?php

namespace App\Services\Export;

use App\Services\Kpi\ReportPeriod;
use App\Services\Reports\ComplianceQualityAnalyticsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fast, SQL-aggregated dashboard report builder supporting Daily, Weekly, Biweekly, Monthly, Quarterly, and Yearly periods.
 * Uses cross-database date filters and PHP-side bucketing so SQLite tests and MySQL production behave identically.
 */
class DashboardPeriodReportBuilder
{
    /** @var array<int, array{key: string, label: string, short: string, target: float}> */
    private const DIVISION_META = [
        ['key' => 'wo', 'label' => 'Work Order (WO)', 'short' => 'WO', 'target' => 95.0],
        ['key' => 'dmi', 'label' => 'Deferred Maint. (DMI)', 'short' => 'DMI', 'target' => 95.0],
        ['key' => 'nsrdi_cbm', 'label' => 'NSRDI CBM', 'short' => 'NSRDI', 'target' => 95.0],
        ['key' => 'aiec', 'label' => 'AIEC Cleaning', 'short' => 'AIEC', 'target' => 93.0],
        ['key' => 'painting', 'label' => 'Painting KORHUB 7', 'short' => 'Paint', 'target' => 95.0],
        ['key' => 'lgt', 'label' => 'Long Ground Time (LGT)', 'short' => 'LGT', 'target' => 97.0],
        ['key' => 'ict_fumig', 'label' => 'ICT & Fumigasi', 'short' => 'ICT/Fum', 'target' => 95.0],
    ];

    /**
     * Normalize incoming period aliases to canonical dashboard export mode names.
     */
    public function normalizeMode(?string $mode): string
    {
        return match (strtolower(trim((string) $mode))) {
            'day', 'daily' => 'daily',
            'week', 'weekly' => 'weekly',
            'biweekly', 'bi-weekly', '2week', '14d' => 'biweekly',
            'quarter', 'quarterly' => 'quarter',
            'year', 'yearly', 'annual' => 'yearly',
            default => 'monthly',
        };
    }

    /**
     * Resolve the closed ReportPeriod range for the given mode and date selectors.
     */
    public function resolvePeriod(
        string $mode,
        ?string $refDate = null,
        ?int $year = null,
        ?int $month = null,
        ?int $quarter = null
    ): ReportPeriod {
        $normalized = $this->normalizeMode($mode);
        $now = now()->startOfDay();
        $resolvedYear = max(2020, min(2100, $year ?? (int) $now->year));
        $resolvedMonth = max(1, min(12, $month ?? (int) $now->month));
        $resolvedQuarter = max(1, min(4, $quarter ?? (int) ceil($resolvedMonth / 3)));

        $anchor = $now->copy();
        if (is_string($refDate) && trim($refDate) !== '') {
            try {
                $anchor = Carbon::parse(trim($refDate))->startOfDay();
            } catch (\Throwable) {
                $anchor = $now->copy();
            }
        }

        return match ($normalized) {
            'daily' => ReportPeriod::day($anchor),
            'weekly' => ReportPeriod::week($anchor),
            'biweekly' => ReportPeriod::biweekly($anchor),
            'quarter' => ReportPeriod::fromQuarter($resolvedYear, $resolvedQuarter),
            'yearly' => ReportPeriod::fromYear($resolvedYear),
            default => ReportPeriod::month(Carbon::create($resolvedYear, $resolvedMonth, 1)->startOfDay()),
        };
    }

    /**
     * Build the aggregated executive dashboard report payload (cached 10 minutes per scope/period).
     *
     * @param  array<int, string>|null  $stations
     * @return array<string, mixed>
     */
    public function build(
        string $mode,
        ?string $refDate = null,
        ?int $year = null,
        ?int $month = null,
        ?int $quarter = null,
        ?array $stations = null,
        ?string $scopeLabel = null,
        bool $fresh = false
    ): array {
        $normalizedMode = $this->normalizeMode($mode);
        $period = $this->resolvePeriod($normalizedMode, $refDate, $year, $month, $quarter);
        $allowedStations = $this->normalizeStations($stations);
        $resolvedScopeLabel = $scopeLabel ?: ($allowedStations === null ? 'Semua Station' : implode(', ', $allowedStations));

        $opsVersion = (int) Cache::get('cbm_dashboard_ops_version', 1);
        $scopeHash = $allowedStations === null ? 'all' : md5(implode(',', $allowedStations));
        $cacheKey = sprintf(
            'dashboard_period_export:v2:%s:%s:%s:%s:%d',
            $normalizedMode,
            $period->from->toDateString(),
            $period->to->toDateString(),
            $scopeHash,
            $opsVersion
        );

        if (! $fresh && ! app()->runningUnitTests()) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                $cached['period']['scope_label'] = $resolvedScopeLabel;

                return $cached;
            }
        }

        $payload = $this->compute($normalizedMode, $period, $allowedStations, $resolvedScopeLabel);

        if (! app()->runningUnitTests()) {
            Cache::put($cacheKey, $payload, now()->addMinutes(10));
        }

        return $payload;
    }

    /**
     * Compute the full period report directly via lightweight SQL aggregate queries.
     *
     * @param  array<int, string>|null  $stations
     * @return array<string, mixed>
     */
    private function compute(string $mode, ReportPeriod $period, ?array $stations, string $scopeLabel): array
    {
        $from = $period->from->toDateString();
        $to = $period->to->toDateString();
        $prev = $period->previous();
        $prevFrom = $prev->from->toDateString();
        $prevTo = $prev->to->toDateString();

        $currentAgg = $this->aggregatePeriodDivisions($from, $to, $stations);
        $prevAgg = $this->aggregatePeriodDivisions($prevFrom, $prevTo, $stations);

        $divisions = $this->buildDivisionsList($currentAgg, $prevAgg);
        $totalWork = (int) $currentAgg['wo']['total'] + (int) $currentAgg['dmi']['total'] + (int) $currentAgg['nsrdi_cbm']['total'];
        $totalClosed = (int) $currentAgg['wo']['closed'] + (int) $currentAgg['dmi']['closed'] + (int) $currentAgg['nsrdi_cbm']['closed'];
        $totalOpen = max(0, $totalWork - $totalClosed);
        $closureRate = $totalWork > 0 ? round(($totalClosed / $totalWork) * 100, 1) : 0.0;

        $prevTotalWork = (int) $prevAgg['wo']['total'] + (int) $prevAgg['dmi']['total'] + (int) $prevAgg['nsrdi_cbm']['total'];
        $prevTotalClosed = (int) $prevAgg['wo']['closed'] + (int) $prevAgg['dmi']['closed'] + (int) $prevAgg['nsrdi_cbm']['closed'];
        $prevClosureRate = $prevTotalWork > 0 ? round(($prevTotalClosed / $prevTotalWork) * 100, 1) : 0.0;

        $deltaWorkPct = $prevTotalWork > 0
            ? round((($totalWork - $prevTotalWork) / $prevTotalWork) * 100, 1)
            : ($totalWork > 0 ? 100.0 : 0.0);
        $deltaRatePts = round($closureRate - $prevClosureRate, 1);

        $overdue = $this->aggregateNsrdiOverdue($from, $to);
        $trend = $this->buildTrend($mode, $period, $stations);
        $stationData = $this->buildStationRanking($from, $to, $stations);
        $aging = $this->buildBacklogAging($to, $stations);
        $holdReasons = $this->buildHoldReasons($from, $to, $stations);
        $support = $this->buildSupportHighlights($from, $to, $stations, $currentAgg);
        $complianceQuality = $this->buildComplianceQualitySafe($from, $to, $stations);

        $cqSta = $complianceQuality['sta_compliance']['summary'] ?? [];
        $cqQf = $complianceQuality['quality_fumigation'] ?? [];
        $cqAcsc = $cqQf['acsc_totals'] ?? [];
        $cqSa = $cqQf['self_audit'] ?? [];
        $cqFum = $cqQf['fumigation']['summary'] ?? [];

        $support['qaa_total'] = (int) ($currentAgg['qaa']['total'] ?? 0);
        $support['qaa_closed'] = (int) ($currentAgg['qaa']['closed'] ?? 0);
        $support['self_audit_total'] = (int) ($cqSa['total'] ?? 0);
        $support['self_audit_closed'] = (int) ($cqSa['closed'] ?? 0);
        $support['self_audit_open'] = (int) ($cqSa['open'] ?? 0);
        $support['self_audit_closure_pct'] = (float) ($cqSa['closure_pct'] ?? 0.0);
        $support['acsc_inspections'] = (int) ($cqAcsc['inspections'] ?? 0);
        $support['acsc_avg_score'] = isset($cqAcsc['avg_score']) ? (float) $cqAcsc['avg_score'] : null;
        $support['acsc_open_defects'] = (int) ($cqAcsc['open_defects'] ?? 0);
        $support['fumigation_fleet_total'] = (int) ($cqFum['total'] ?? 0);
        $support['fumigation_compliant'] = (int) ($cqFum['compliant'] ?? 0);
        $support['fumigation_due_soon'] = (int) ($cqFum['due_soon'] ?? 0);
        $support['fumigation_overdue'] = (int) ($cqFum['overdue'] ?? 0);
        $support['fumigation_compliance_pct'] = ((int) ($cqFum['total'] ?? 0)) > 0
            ? round((((int) ($cqFum['compliant'] ?? 0)) / ((int) $cqFum['total'])) * 100, 1)
            : 0.0;

        $titlePrefix = match ($mode) {
            'daily' => 'Daily',
            'weekly' => 'Weekly',
            'biweekly' => 'Biweekly',
            'quarter' => 'Quarterly',
            'yearly' => 'Annual',
            default => 'Monthly',
        };

        $headline = [
            'total_work' => $totalWork,
            'total_closed' => $totalClosed,
            'total_open' => $totalOpen,
            'closure_rate' => $closureRate,
            'prev_total_work' => $prevTotalWork,
            'prev_total_closed' => $prevTotalClosed,
            'prev_closure_rate' => $prevClosureRate,
            'delta_work_pct' => $deltaWorkPct,
            'delta_rate_pts' => $deltaRatePts,
            'aiec_total' => (int) $currentAgg['aiec']['total'],
            'painting_total' => (int) $currentAgg['painting']['total'],
            'lgt_total' => (int) $currentAgg['lgt']['total'],
            'fumigation_total' => (int) $support['fumigation_total'],
            'overdue_open' => (int) $overdue['open'],
            'overdue_past_due' => (int) $overdue['past_due'],
            'overdue_closed_period' => (int) $overdue['closed_in_period'],
            'avg_report_pct' => (float) ($cqSta['avg_report_pct'] ?? 0.0),
            'avg_att_pct' => (float) ($cqSta['avg_att_pct'] ?? 0.0),
            'avg_5r_pct' => (float) ($cqSta['avg_comp_pct'] ?? 0.0),
            'attention_stations_count' => (int) ($cqSta['attention_count'] ?? 0),
            'acsc_inspections' => (int) $support['acsc_inspections'],
            'acsc_avg_score' => $support['acsc_avg_score'],
            'acsc_open_defects' => (int) $support['acsc_open_defects'],
            'self_audit_total' => (int) $support['self_audit_total'],
            'self_audit_closed' => (int) $support['self_audit_closed'],
            'self_audit_open' => (int) $support['self_audit_open'],
            'self_audit_closure_pct' => (float) $support['self_audit_closure_pct'],
            'fumigation_fleet_total' => (int) $support['fumigation_fleet_total'],
            'fumigation_compliant' => (int) $support['fumigation_compliant'],
            'fumigation_due_soon' => (int) $support['fumigation_due_soon'],
            'fumigation_overdue' => (int) $support['fumigation_overdue'],
            'fumigation_compliance_pct' => (float) $support['fumigation_compliance_pct'],
        ];

        $actionPlan = $this->buildActionPlan($divisions, $stationData['attention_stations'], $holdReasons, $overdue, $aging, $complianceQuality);

        return [
            'period' => [
                'mode' => $mode,
                'title_prefix' => $titlePrefix,
                'label' => $period->label(),
                'from' => $from,
                'to' => $to,
                'days' => $period->days(),
                'previous_label' => $prev->label(),
                'previous_from' => $prevFrom,
                'previous_to' => $prevTo,
                'year' => (int) $period->to->year,
                'month' => (int) $period->to->month,
                'quarter' => (int) $period->to->quarter,
                'scope_label' => $scopeLabel,
                'generated_at' => now()->format('d M Y H:i').' WIB',
            ],
            'headline' => $headline,
            'divisions' => $divisions,
            'trend' => $trend,
            'stations' => $stationData['stations'],
            'top_performers' => $stationData['top_performers'],
            'attention_stations' => $stationData['attention_stations'],
            'backlog' => [
                'aging' => $aging,
                'hold_reasons' => $holdReasons,
                'nsrdi_overdue' => $overdue,
            ],
            'support_highlights' => $support,
            'compliance_quality' => $complianceQuality,
            'action_plan' => $actionPlan,
        ];
    }

    /**
     * Aggregate totals and closed counts across all operational divisions for a date window.
     *
     * @param  array<int, string>|null  $stations
     * @return array<string, array{total: int, closed: int}>
     */
    private function aggregatePeriodDivisions(string $from, string $to, ?array $stations): array
    {
        $logStationExpr = "UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), '')))";

        $result = [
            'wo' => ['total' => 0, 'closed' => 0],
            'dmi' => ['total' => 0, 'closed' => 0],
            'nsrdi_cbm' => ['total' => 0, 'closed' => 0],
            'aiec' => ['total' => 0, 'closed' => 0],
            'painting' => ['total' => 0, 'closed' => 0],
            'lgt' => ['total' => 0, 'closed' => 0],
            'ict_fumig' => ['total' => 0, 'closed' => 0],
            'ict' => ['total' => 0, 'closed' => 0],
            'qaa' => ['total' => 0, 'closed' => 0],
            'fumig' => ['total' => 0, 'closed' => 0],
        ];

        if (Schema::hasTable('wo_logs')) {
            $row = $this->excludeDeletedDja(
                $this->scopeStation(
                    DB::table('wo_logs')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to),
                    $logStationExpr,
                    $stations
                ),
                'wo_logs'
            )
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed")
                ->first();
            $result['wo'] = ['total' => (int) ($row->total ?? 0), 'closed' => (int) ($row->closed ?? 0)];
        }

        if (Schema::hasTable('dmi_logs')) {
            $row = $this->excludeDeletedDja(
                $this->scopeStation(
                    DB::table('dmi_logs')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to),
                    $logStationExpr,
                    $stations
                ),
                'dmi_logs'
            )
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed")
                ->first();
            $result['dmi'] = ['total' => (int) ($row->total ?? 0), 'closed' => (int) ($row->closed ?? 0)];
        }

        if (Schema::hasTable('nsrdi_logs')) {
            $cbmRow = $this->excludeDeletedDja(
                $this->scopeStation(
                    DB::table('nsrdi_logs')
                        ->where(function ($q): void {
                            $q->where('category', 'CBM')->orWhereNull('category');
                        })
                        ->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$from, $to]),
                    $logStationExpr,
                    $stations
                ),
                'nsrdi_logs'
            )
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed")
                ->first();
            $result['nsrdi_cbm'] = ['total' => (int) ($cbmRow->total ?? 0), 'closed' => (int) ($cbmRow->closed ?? 0)];

            $paintRow = $this->excludeDeletedDja(
                $this->scopeStation(
                    DB::table('nsrdi_logs')
                        ->where('category', 'PAINTING')
                        ->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$from, $to]),
                    $logStationExpr,
                    $stations
                ),
                'nsrdi_logs'
            )
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed")
                ->first();
            $result['painting'] = ['total' => (int) ($paintRow->total ?? 0), 'closed' => (int) ($paintRow->closed ?? 0)];
        }

        if (Schema::hasTable('aircraft_cleanings')) {
            $row = $this->scopeStation(
                DB::table('aircraft_cleanings')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to),
                'UPPER(TRIM(COALESCE(station, \'\')))',
                $stations
            )
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, 'closed'))) IN ('', 'closed', 'completed', 'done') THEN 1 ELSE 0 END) as closed")
                ->first();
            $result['aiec'] = ['total' => (int) ($row->total ?? 0), 'closed' => (int) ($row->closed ?? 0)];
        }

        if (Schema::hasTable('lgt_records')) {
            $row = $this->scopeStation(
                DB::table('lgt_records')->whereDate('work_date', '>=', $from)->whereDate('work_date', '<=', $to),
                'UPPER(TRIM(COALESCE(station, \'\')))',
                $stations
            )
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(cbm_status, ''))) IN ('closed', 'completed', 'done') OR LOWER(TRIM(COALESCE(aiec_status, ''))) IN ('closed', 'completed', 'done') THEN 1 ELSE 0 END) as closed")
                ->first();
            $result['lgt'] = ['total' => (int) ($row->total ?? 0), 'closed' => (int) ($row->closed ?? 0)];
        }

        if (Schema::hasTable('ict_findings')) {
            $ictRow = $this->scopeStation(
                DB::table('ict_findings')
                    ->whereRaw('DATE(COALESCE(perform_date, date)) >= ? AND DATE(COALESCE(perform_date, date)) <= ?', [$from, $to])
                    ->where(fn ($q) => $q->whereNull('category')->orWhere('category', '!=', 'QAA')),
                'UPPER(TRIM(COALESCE(station, \'\')))',
                $stations
            )
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) IN ('closed', 'completed', 'done') OR LOWER(TRIM(COALESCE(doc_status, ''))) IN ('closed', 'completed', 'done') THEN 1 ELSE 0 END) as closed")
                ->first();
            $result['ict'] = ['total' => (int) ($ictRow->total ?? 0), 'closed' => (int) ($ictRow->closed ?? 0)];

            $qaaRow = $this->scopeStation(
                DB::table('ict_findings')
                    ->whereRaw('DATE(COALESCE(perform_date, date)) >= ? AND DATE(COALESCE(perform_date, date)) <= ?', [$from, $to])
                    ->where('category', 'QAA'),
                'UPPER(TRIM(COALESCE(station, \'\')))',
                $stations
            )
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) IN ('closed', 'completed', 'done') OR LOWER(TRIM(COALESCE(doc_status, ''))) IN ('closed', 'completed', 'done') THEN 1 ELSE 0 END) as closed")
                ->first();
            $result['qaa'] = ['total' => (int) ($qaaRow->total ?? 0), 'closed' => (int) ($qaaRow->closed ?? 0)];
        }

        if (Schema::hasTable('fumigation_wos')) {
            $row = $this->scopeStation(
                DB::table('fumigation_wos')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to),
                'UPPER(TRIM(COALESCE(station, \'\')))',
                $stations
            )
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) IN ('closed', 'completed', 'done') THEN 1 ELSE 0 END) as closed")
                ->first();
            $result['fumig'] = ['total' => (int) ($row->total ?? 0), 'closed' => (int) ($row->closed ?? 0)];
        }

        $result['ict_fumig'] = [
            'total' => $result['ict']['total'] + $result['qaa']['total'] + $result['fumig']['total'],
            'closed' => $result['ict']['closed'] + $result['qaa']['closed'] + $result['fumig']['closed'],
        ];

        return $result;
    }

    /**
     * Format division metrics with closure rate, previous comparison, and status tier.
     *
     * @param  array<string, array{total: int, closed: int}>  $current
     * @param  array<string, array{total: int, closed: int}>  $previous
     * @return array<int, array<string, int|float|string>>
     */
    private function buildDivisionsList(array $current, array $previous): array
    {
        $list = [];
        foreach (self::DIVISION_META as $meta) {
            $key = $meta['key'];
            $tot = (int) ($current[$key]['total'] ?? 0);
            $cls = (int) ($current[$key]['closed'] ?? 0);
            $open = max(0, $tot - $cls);
            $rate = $tot > 0 ? round(($cls / $tot) * 100, 1) : 0.0;

            $pTot = (int) ($previous[$key]['total'] ?? 0);
            $pCls = (int) ($previous[$key]['closed'] ?? 0);
            $prevRate = $pTot > 0 ? round(($pCls / $pTot) * 100, 1) : 0.0;

            $target = (float) $meta['target'];
            $status = $tot === 0
                ? 'IDLE'
                : ($rate >= $target ? 'HIT' : ($rate >= ($target - 10.0) ? 'WARN' : 'MISS'));

            $list[] = [
                'key' => $key,
                'label' => $meta['label'],
                'short' => $meta['short'],
                'total' => $tot,
                'closed' => $cls,
                'open' => $open,
                'rate' => $rate,
                'target' => $target,
                'prev_rate' => $prevRate,
                'delta_rate' => round($rate - $prevRate, 1),
                'status' => $status,
            ];
        }

        return $list;
    }

    /**
     * Build production trend buckets using compact SQL GROUP BY date queries (cross-DB safe).
     *
     * @param  array<int, string>|null  $stations
     * @return array{bucket_label: string, labels: array<int, string>, total: array<int, int>, closed: array<int, int>, rate: array<int, float>}
     */
    private function buildTrend(string $mode, ReportPeriod $period, ?array $stations): array
    {
        $scanFrom = $mode === 'daily'
            ? $period->to->copy()->subDays(6)->toDateString()
            : $period->from->toDateString();
        $scanTo = $period->to->toDateString();

        $dailyMap = $this->fetchDailyTotals($scanFrom, $scanTo, $stations);

        $labels = [];
        $totals = [];
        $closeds = [];
        $rates = [];

        if (in_array($mode, ['daily', 'weekly', 'biweekly'], true)) {
            $cursor = Carbon::parse($scanFrom)->startOfDay();
            $end = Carbon::parse($scanTo)->startOfDay();
            while ($cursor->lte($end)) {
                $key = $cursor->toDateString();
                $t = (int) ($dailyMap[$key]['total'] ?? 0);
                $c = (int) ($dailyMap[$key]['closed'] ?? 0);
                $labels[] = $cursor->format('d M');
                $totals[] = $t;
                $closeds[] = $c;
                $rates[] = $t > 0 ? round(($c / $t) * 100, 1) : 0.0;
                $cursor->addDay();
            }

            $bucketLabel = match ($mode) {
                'daily' => '7 Hari Terakhir',
                'weekly' => 'Harian (7 Hari)',
                default => 'Harian (14 Hari)',
            };
        } elseif ($mode === 'monthly') {
            $buckets = [];
            $cursor = $period->from->copy()->startOfDay();
            $end = $period->to->copy()->startOfDay();
            while ($cursor->lte($end)) {
                $weekIndex = (int) floor(($cursor->day - 1) / 7) + 1;
                $bKey = 'W'.$weekIndex;
                if (! isset($buckets[$bKey])) {
                    $buckets[$bKey] = ['total' => 0, 'closed' => 0];
                }
                $dKey = $cursor->toDateString();
                $buckets[$bKey]['total'] += (int) ($dailyMap[$dKey]['total'] ?? 0);
                $buckets[$bKey]['closed'] += (int) ($dailyMap[$dKey]['closed'] ?? 0);
                $cursor->addDay();
            }

            foreach ($buckets as $label => $vals) {
                $labels[] = $label;
                $totals[] = $vals['total'];
                $closeds[] = $vals['closed'];
                $rates[] = $vals['total'] > 0 ? round(($vals['closed'] / $vals['total']) * 100, 1) : 0.0;
            }
            $bucketLabel = 'Mingguan (W1–W'.count($buckets).')';
        } else {
            $monthLabels = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];
            $startMonth = $mode === 'quarter' ? (($period->from->quarter - 1) * 3) + 1 : 1;
            $endMonth = $mode === 'quarter' ? $startMonth + 2 : 12;

            $buckets = [];
            for ($m = $startMonth; $m <= $endMonth; $m++) {
                $buckets[sprintf('%04d-%02d', $period->from->year, $m)] = [
                    'label' => $monthLabels[$m - 1],
                    'total' => 0,
                    'closed' => 0,
                ];
            }

            foreach ($dailyMap as $dateStr => $vals) {
                $ym = substr($dateStr, 0, 7);
                if (isset($buckets[$ym])) {
                    $buckets[$ym]['total'] += (int) $vals['total'];
                    $buckets[$ym]['closed'] += (int) $vals['closed'];
                }
            }

            foreach ($buckets as $b) {
                $labels[] = $b['label'];
                $totals[] = $b['total'];
                $closeds[] = $b['closed'];
                $rates[] = $b['total'] > 0 ? round(($b['closed'] / $b['total']) * 100, 1) : 0.0;
            }
            $bucketLabel = $mode === 'quarter' ? 'Bulanan (Kuartal)' : 'Bulanan (JAN–DES)';
        }

        return [
            'bucket_label' => $bucketLabel,
            'labels' => $labels,
            'total' => $totals,
            'closed' => $closeds,
            'rate' => $rates,
        ];
    }

    /**
     * Fetch combined daily WO + DMI + CBM NSRDI counts keyed by YYYY-MM-DD.
     *
     * @param  array<int, string>|null  $stations
     * @return array<string, array{total: int, closed: int}>
     */
    private function fetchDailyTotals(string $from, string $to, ?array $stations): array
    {
        $logStationExpr = "UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), '')))";
        $map = [];

        $merge = static function (iterable $rows) use (&$map): void {
            foreach ($rows as $row) {
                $dateKey = substr(trim((string) ($row->d ?? '')), 0, 10);
                if (strlen($dateKey) !== 10) {
                    continue;
                }
                if (! isset($map[$dateKey])) {
                    $map[$dateKey] = ['total' => 0, 'closed' => 0];
                }
                $map[$dateKey]['total'] += (int) ($row->total ?? 0);
                $map[$dateKey]['closed'] += (int) ($row->closed ?? 0);
            }
        };

        if (Schema::hasTable('wo_logs')) {
            $merge(
                $this->excludeDeletedDja(
                    $this->scopeStation(
                        DB::table('wo_logs')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to),
                        $logStationExpr,
                        $stations
                    ),
                    'wo_logs'
                )
                    ->selectRaw("DATE(date) as d, COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed")
                    ->groupByRaw('DATE(date)')
                    ->get()
            );
        }

        if (Schema::hasTable('dmi_logs')) {
            $merge(
                $this->excludeDeletedDja(
                    $this->scopeStation(
                        DB::table('dmi_logs')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to),
                        $logStationExpr,
                        $stations
                    ),
                    'dmi_logs'
                )
                    ->selectRaw("DATE(date) as d, COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed")
                    ->groupByRaw('DATE(date)')
                    ->get()
            );
        }

        if (Schema::hasTable('nsrdi_logs')) {
            $merge(
                $this->excludeDeletedDja(
                    $this->scopeStation(
                        DB::table('nsrdi_logs')
                            ->where(function ($q): void {
                                $q->where('category', 'CBM')->orWhereNull('category');
                            })
                            ->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$from, $to]),
                        $logStationExpr,
                        $stations
                    ),
                    'nsrdi_logs'
                )
                    ->selectRaw("DATE(COALESCE(plan_date, report_date)) as d, COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed")
                    ->groupByRaw('DATE(COALESCE(plan_date, report_date))')
                    ->get()
            );
        }

        return $map;
    }

    /**
     * Build combined WO + DMI + CBM NSRDI station ranking, top performers, and attention stations.
     *
     * @param  array<int, string>|null  $stations
     * @return array{stations: array<int, array<string, mixed>>, top_performers: array<int, array<string, mixed>>, attention_stations: array<int, array<string, mixed>>}
     */
    private function buildStationRanking(string $from, string $to, ?array $stations): array
    {
        $logStationExpr = "UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), '')))";
        $agg = [];

        $merge = static function (iterable $rows, string $bucketKey) use (&$agg): void {
            foreach ($rows as $row) {
                $sta = strtoupper(trim((string) ($row->sta ?? '')));
                if ($sta === '' || strlen($sta) !== 3 || ! ctype_alpha($sta)) {
                    continue;
                }
                if (! isset($agg[$sta])) {
                    $agg[$sta] = [
                        'station' => $sta,
                        'total' => 0,
                        'closed' => 0,
                        'open' => 0,
                        'rate' => 0.0,
                        'wo' => 0,
                        'dmi' => 0,
                        'nsrdi' => 0,
                    ];
                }
                $t = (int) ($row->total ?? 0);
                $c = (int) ($row->closed ?? 0);
                $agg[$sta]['total'] += $t;
                $agg[$sta]['closed'] += $c;
                $agg[$sta][$bucketKey] += $t;
            }
        };

        if (Schema::hasTable('wo_logs')) {
            $merge(
                $this->excludeDeletedDja(
                    $this->scopeStation(
                        DB::table('wo_logs')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to),
                        $logStationExpr,
                        $stations
                    ),
                    'wo_logs'
                )
                    ->selectRaw("{$logStationExpr} as sta, COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed")
                    ->groupByRaw($logStationExpr)
                    ->get(),
                'wo'
            );
        }

        if (Schema::hasTable('dmi_logs')) {
            $merge(
                $this->excludeDeletedDja(
                    $this->scopeStation(
                        DB::table('dmi_logs')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to),
                        $logStationExpr,
                        $stations
                    ),
                    'dmi_logs'
                )
                    ->selectRaw("{$logStationExpr} as sta, COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed")
                    ->groupByRaw($logStationExpr)
                    ->get(),
                'dmi'
            );
        }

        if (Schema::hasTable('nsrdi_logs')) {
            $merge(
                $this->excludeDeletedDja(
                    $this->scopeStation(
                        DB::table('nsrdi_logs')
                            ->where(function ($q): void {
                                $q->where('category', 'CBM')->orWhereNull('category');
                            })
                            ->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$from, $to]),
                        $logStationExpr,
                        $stations
                    ),
                    'nsrdi_logs'
                )
                    ->selectRaw("{$logStationExpr} as sta, COUNT(*) as total, SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'closed' THEN 1 ELSE 0 END) as closed")
                    ->groupByRaw($logStationExpr)
                    ->get(),
                'nsrdi'
            );
        }

        foreach ($agg as &$row) {
            $row['open'] = max(0, $row['total'] - $row['closed']);
            $row['rate'] = $row['total'] > 0 ? round(($row['closed'] / $row['total']) * 100, 1) : 0.0;
        }
        unset($row);

        $all = array_values($agg);
        usort($all, static fn (array $a, array $b): int => $b['total'] <=> $a['total'] ?: strcmp($a['station'], $b['station']));

        $topPerformers = array_values(array_filter($all, static fn (array $r): bool => $r['total'] >= 3));
        usort($topPerformers, static fn (array $a, array $b): int => $b['rate'] <=> $a['rate'] ?: $b['total'] <=> $a['total']);
        $topPerformers = array_slice($topPerformers, 0, 3);

        $attention = array_values(array_filter($all, static fn (array $r): bool => $r['open'] > 0));
        usort($attention, static fn (array $a, array $b): int => $b['open'] <=> $a['open'] ?: $a['rate'] <=> $b['rate']);
        $attention = array_slice($attention, 0, 3);

        return [
            'stations' => array_slice($all, 0, 10),
            'top_performers' => $topPerformers,
            'attention_stations' => $attention,
        ];
    }

    /**
     * Compute open backlog aging buckets as of the report end date across WO, DMI, and NSRDI logs.
     *
     * @param  array<int, string>|null  $stations
     * @return array<int, array{label: string, count: int, wo: int, dmi: int, nsrdi: int}>
     */
    private function buildBacklogAging(string $asOfDate, ?array $stations): array
    {
        $asOf = Carbon::parse($asOfDate)->startOfDay();
        $logStationExpr = "UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), '')))";

        $buckets = [
            '0-3' => ['label' => '0-3 Hari', 'count' => 0, 'wo' => 0, 'dmi' => 0, 'nsrdi' => 0],
            '4-7' => ['label' => '4-7 Hari', 'count' => 0, 'wo' => 0, 'dmi' => 0, 'nsrdi' => 0],
            '8-14' => ['label' => '8-14 Hari', 'count' => 0, 'wo' => 0, 'dmi' => 0, 'nsrdi' => 0],
            '15+' => ['label' => '>14 Hari', 'count' => 0, 'wo' => 0, 'dmi' => 0, 'nsrdi' => 0],
        ];

        $assign = static function (iterable $rows, string $field) use (&$buckets, $asOf): void {
            foreach ($rows as $row) {
                $dStr = substr(trim((string) ($row->d ?? '')), 0, 10);
                if (strlen($dStr) !== 10) {
                    continue;
                }
                $cnt = (int) ($row->cnt ?? 0);
                try {
                    $age = (int) Carbon::parse($dStr)->startOfDay()->diffInDays($asOf, false);
                } catch (\Throwable) {
                    continue;
                }
                if ($age < 0) {
                    continue;
                }
                $bKey = $age <= 3 ? '0-3' : ($age <= 7 ? '4-7' : ($age <= 14 ? '8-14' : '15+'));
                $buckets[$bKey][$field] += $cnt;
                $buckets[$bKey]['count'] += $cnt;
            }
        };

        if (Schema::hasTable('wo_logs')) {
            $assign(
                $this->excludeDeletedDja(
                    $this->scopeStation(
                        DB::table('wo_logs')
                            ->whereRaw("LOWER(TRIM(COALESCE(status, 'open'))) != 'closed'")
                            ->whereNotNull('date')
                            ->whereDate('date', '<=', $asOfDate),
                        $logStationExpr,
                        $stations
                    ),
                    'wo_logs'
                )
                    ->selectRaw('DATE(date) as d, COUNT(*) as cnt')
                    ->groupByRaw('DATE(date)')
                    ->get(),
                'wo'
            );
        }

        if (Schema::hasTable('dmi_logs')) {
            $assign(
                $this->excludeDeletedDja(
                    $this->scopeStation(
                        DB::table('dmi_logs')
                            ->whereRaw("LOWER(TRIM(COALESCE(status, 'open'))) != 'closed'")
                            ->whereNotNull('date')
                            ->whereDate('date', '<=', $asOfDate),
                        $logStationExpr,
                        $stations
                    ),
                    'dmi_logs'
                )
                    ->selectRaw('DATE(date) as d, COUNT(*) as cnt')
                    ->groupByRaw('DATE(date)')
                    ->get(),
                'dmi'
            );
        }

        if (Schema::hasTable('nsrdi_logs')) {
            $assign(
                $this->excludeDeletedDja(
                    $this->scopeStation(
                        DB::table('nsrdi_logs')
                            ->where(function ($q): void {
                                $q->where('category', 'CBM')->orWhereNull('category');
                            })
                            ->whereRaw("LOWER(TRIM(COALESCE(status, 'open'))) != 'closed'")
                            ->whereRaw('DATE(COALESCE(plan_date, report_date)) IS NOT NULL AND DATE(COALESCE(plan_date, report_date)) <= ?', [$asOfDate]),
                        $logStationExpr,
                        $stations
                    ),
                    'nsrdi_logs'
                )
                    ->selectRaw('DATE(COALESCE(plan_date, report_date)) as d, COUNT(*) as cnt')
                    ->groupByRaw('DATE(COALESCE(plan_date, report_date))')
                    ->get(),
                'nsrdi'
            );
        }

        return array_values($buckets);
    }

    /**
     * Collect top hold reason codes across Open WO, DMI, and CBM NSRDI logs inside the period.
     *
     * @param  array<int, string>|null  $stations
     * @return array<int, array{code: string, count: int, share_pct: float}>
     */
    private function buildHoldReasons(string $from, string $to, ?array $stations): array
    {
        $logStationExpr = "UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), '')))";
        $counts = [];

        $merge = static function (iterable $rows) use (&$counts): void {
            foreach ($rows as $row) {
                $code = strtoupper(trim((string) ($row->code ?? '')));
                if ($code === '' || in_array($code, ['-', '--', 'N/A', 'NONE', 'NULL'], true)) {
                    continue;
                }
                $counts[$code] = ($counts[$code] ?? 0) + (int) ($row->cnt ?? 0);
            }
        };

        if (Schema::hasTable('wo_logs')) {
            $codeExpr = "UPPER(TRIM(COALESCE(NULLIF(TRIM(hold_reason_category), ''), NULLIF(TRIM(code_open), ''), '')))";
            $merge(
                $this->excludeDeletedDja(
                    $this->scopeStation(
                        DB::table('wo_logs')
                            ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
                            ->whereRaw("LOWER(TRIM(COALESCE(status, 'open'))) != 'closed'"),
                        $logStationExpr,
                        $stations
                    ),
                    'wo_logs'
                )
                    ->selectRaw("{$codeExpr} as code, COUNT(*) as cnt")
                    ->groupByRaw($codeExpr)
                    ->get()
            );
        }

        if (Schema::hasTable('dmi_logs')) {
            $codeExpr = "UPPER(TRIM(COALESCE(hold_reason_category, '')))";
            $merge(
                $this->excludeDeletedDja(
                    $this->scopeStation(
                        DB::table('dmi_logs')
                            ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
                            ->whereRaw("LOWER(TRIM(COALESCE(status, 'open'))) != 'closed'"),
                        $logStationExpr,
                        $stations
                    ),
                    'dmi_logs'
                )
                    ->selectRaw("{$codeExpr} as code, COUNT(*) as cnt")
                    ->groupByRaw($codeExpr)
                    ->get()
            );
        }

        if (Schema::hasTable('nsrdi_logs')) {
            $codeExpr = "UPPER(TRIM(COALESCE(NULLIF(TRIM(hold_reason_category), ''), NULLIF(TRIM(code_open), ''), '')))";
            $merge(
                $this->excludeDeletedDja(
                    $this->scopeStation(
                        DB::table('nsrdi_logs')
                            ->where(function ($q): void {
                                $q->where('category', 'CBM')->orWhereNull('category');
                            })
                            ->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$from, $to])
                            ->whereRaw("LOWER(TRIM(COALESCE(status, 'open'))) != 'closed'"),
                        $logStationExpr,
                        $stations
                    ),
                    'nsrdi_logs'
                )
                    ->selectRaw("{$codeExpr} as code, COUNT(*) as cnt")
                    ->groupByRaw($codeExpr)
                    ->get()
            );
        }

        arsort($counts);
        $top = array_slice($counts, 0, 6, true);
        $total = array_sum($top);

        $out = [];
        foreach ($top as $code => $cnt) {
            $out[] = [
                'code' => (string) $code,
                'count' => (int) $cnt,
                'share_pct' => $total > 0 ? round(($cnt / $total) * 100, 1) : 0.0,
            ];
        }

        return $out;
    }

    /**
     * Aggregate NSRDI Overdue posture (global table without station column).
     *
     * @return array{open: int, past_due: int, closed_in_period: int}
     */
    private function aggregateNsrdiOverdue(string $from, string $to): array
    {
        if (! Schema::hasTable('nsrdi_overdues')) {
            return ['open' => 0, 'past_due' => 0, 'closed_in_period' => 0];
        }

        $open = DB::table('nsrdi_overdues')
            ->where(function ($q): void {
                $q->whereNull('status')->orWhereRaw("LOWER(TRIM(status)) != 'closed'");
            })
            ->count();

        $pastDue = DB::table('nsrdi_overdues')
            ->where(function ($q): void {
                $q->whereNull('status')->orWhereRaw("LOWER(TRIM(status)) != 'closed'");
            })
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $to)
            ->count();

        $closedInPeriod = DB::table('nsrdi_overdues')
            ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) = 'closed'")
            ->whereNotNull('closed_at')
            ->whereDate('closed_at', '>=', $from)
            ->whereDate('closed_at', '<=', $to)
            ->count();

        return [
            'open' => $open,
            'past_due' => $pastDue,
            'closed_in_period' => $closedInPeriod,
        ];
    }

    /**
     * Aggregate supporting breakdown for AIEC cleaning types, DBI, CML, Painting, PPO, ICT, and Fumigasi.
     *
     * @param  array<int, string>|null  $stations
     * @param  array<string, array{total: int, closed: int}>  $currentAgg
     * @return array<string, mixed>
     */
    private function buildSupportHighlights(string $from, string $to, ?array $stations, array $currentAgg): array
    {
        $aiec = ['Transit' => 0, 'General (GCI)' => 0, 'DCI' => 0, 'DCE' => 0];
        if (Schema::hasTable('aircraft_cleanings')) {
            $rows = $this->scopeStation(
                DB::table('aircraft_cleanings')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to),
                'UPPER(TRIM(COALESCE(station, \'\')))',
                $stations
            )
                ->selectRaw("UPPER(TRIM(COALESCE(type, ''))) as t, UPPER(TRIM(COALESCE(task_type, ''))) as tt, COUNT(*) as cnt")
                ->groupByRaw("UPPER(TRIM(COALESCE(type, ''))), UPPER(TRIM(COALESCE(task_type, '')))")
                ->get();

            foreach ($rows as $row) {
                $combined = trim($row->t.' '.$row->tt);
                $cnt = (int) ($row->cnt ?? 0);
                if (str_contains($combined, 'DCE') || str_contains($combined, 'EXTERIOR')) {
                    $aiec['DCE'] += $cnt;
                } elseif (str_contains($combined, 'DCI') || str_contains($combined, 'DEEP')) {
                    $aiec['DCI'] += $cnt;
                } elseif (str_contains($combined, 'TRANSIT') || str_contains($combined, 'TC')) {
                    $aiec['Transit'] += $cnt;
                } else {
                    $aiec['General (GCI)'] += $cnt;
                }
            }
        }

        $dbiCount = 0;
        $cmlCount = 0;
        if (Schema::hasTable('cml_logs')) {
            $rows = $this->scopeStation(
                DB::table('cml_logs')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to),
                'UPPER(TRIM(COALESCE(station, \'\')))',
                $stations
            )
                ->selectRaw("UPPER(TRIM(COALESCE(kind, 'CML'))) as k, COUNT(*) as cnt")
                ->groupByRaw("UPPER(TRIM(COALESCE(kind, 'CML')))")
                ->get();
            foreach ($rows as $row) {
                if ($row->k === 'DBI') {
                    $dbiCount += (int) $row->cnt;
                } else {
                    $cmlCount += (int) $row->cnt;
                }
            }
        }

        $paintingSchedule = 0;
        $paintingUnschedule = 0;
        if (Schema::hasTable('nsrdi_logs')) {
            $logStationExpr = "UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), '')))";
            $rows = $this->scopeStation(
                DB::table('nsrdi_logs')
                    ->where('category', 'PAINTING')
                    ->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$from, $to]),
                $logStationExpr,
                $stations
            )
                ->selectRaw("UPPER(TRIM(COALESCE(task_type, ''))) as tt, COUNT(*) as cnt")
                ->groupByRaw("UPPER(TRIM(COALESCE(task_type, '')))")
                ->get();

            foreach ($rows as $row) {
                if (str_contains((string) $row->tt, 'UNSCHED') || str_contains((string) $row->tt, 'NON')) {
                    $paintingUnschedule += (int) $row->cnt;
                } else {
                    $paintingSchedule += (int) $row->cnt;
                }
            }
        }

        $ppoTotal = 0;
        $ppoClosed = 0;
        if (Schema::hasTable('ppo_schedules')) {
            $row = $this->scopeStation(
                DB::table('ppo_schedules')->whereDate('plan_date', '>=', $from)->whereDate('plan_date', '<=', $to),
                'UPPER(TRIM(COALESCE(station, \'\')))',
                $stations
            )
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN UPPER(TRIM(COALESCE(status, ''))) IN ('COMPLETED', 'CLOSED', 'DONE') THEN 1 ELSE 0 END) as closed")
                ->first();
            $ppoTotal = (int) ($row->total ?? 0);
            $ppoClosed = (int) ($row->closed ?? 0);
        }

        return [
            'aiec_breakdown' => $aiec,
            'dbi_count' => $dbiCount,
            'cml_count' => $cmlCount,
            'fumigation_total' => (int) ($currentAgg['fumig']['total'] ?? 0),
            'fumigation_closed' => (int) ($currentAgg['fumig']['closed'] ?? 0),
            'ict_total' => (int) ($currentAgg['ict']['total'] ?? 0),
            'ict_closed' => (int) ($currentAgg['ict']['closed'] ?? 0),
            'painting_schedule' => $paintingSchedule,
            'painting_unschedule' => $paintingUnschedule,
            'ppo_total' => $ppoTotal,
            'ppo_closed' => $ppoClosed,
        ];
    }

    /**
     * Derive a prioritized executive action plan from actual period gaps.
     *
     * @param  array<int, array<string, int|float|string>>  $divisions
     * @param  array<int, array<string, mixed>>  $attentionStations
     * @param  array<int, array{code: string, count: int, share_pct: float}>  $holdReasons
     * @param  array{open: int, past_due: int, closed_in_period: int}  $overdue
     * @param  array<int, array{label: string, count: int, wo: int, dmi: int, nsrdi: int}>  $aging
     * @param  array<string, mixed>  $complianceQuality
     * @return array<int, array{priority: string, area: string, issue: string, metric: string, recommendation: string}>
     */
    private function buildActionPlan(
        array $divisions,
        array $attentionStations,
        array $holdReasons,
        array $overdue,
        array $aging,
        array $complianceQuality = []
    ): array {
        $actions = [];

        foreach ($divisions as $div) {
            if ($div['status'] === 'MISS' || $div['status'] === 'WARN') {
                $gap = round(((float) $div['target']) - ((float) $div['rate']), 1);
                $actions[] = [
                    'priority' => $div['status'] === 'MISS' ? 'HIGH' : 'MEDIUM',
                    'area' => (string) $div['label'],
                    'issue' => "Closure rate di bawah target ({$div['target']}%)",
                    'metric' => "{$div['rate']}% ({$div['closed']}/{$div['total']}, gap -{$gap} pts)",
                    'recommendation' => "Review {$div['open']} item Open dan prioritaskan penyelesaian sebelum cutoff shift berikutnya.",
                ];
            }
        }

        if (($overdue['past_due'] ?? 0) > 0) {
            $actions[] = [
                'priority' => 'HIGH',
                'area' => 'NSRDI Overdue',
                'issue' => 'Terdapat dokumen NSRDI melewati jatuh tempo',
                'metric' => number_format($overdue['past_due']).' past due / '.number_format($overdue['open']).' open',
                'recommendation' => 'Lakukan cross-check harian terhadap Daily Report dan percepat ketersediaan part pada dokumen prioritas.',
            ];
        }

        $oldBacklog = (int) (($aging[2]['count'] ?? 0) + ($aging[3]['count'] ?? 0));
        if ($oldBacklog > 0) {
            $actions[] = [
                'priority' => 'HIGH',
                'area' => 'Backlog Aging (>7 Hari)',
                'issue' => 'Akumulasi pekerjaan tertunda lebih dari 7 hari',
                'metric' => number_format($oldBacklog).' item Open',
                'recommendation' => 'Jadwalkan eskalasi mingguan untuk item >14 hari serta validasi status part/tools di masing-masing station.',
            ];
        }

        if ($holdReasons !== []) {
            $topReason = $holdReasons[0];
            $actions[] = [
                'priority' => 'MEDIUM',
                'area' => "Hold Reason ({$topReason['code']})",
                'issue' => "Penyebab kendala dominan pada pekerjaan Open",
                'metric' => "{$topReason['count']} item ({$topReason['share_pct']}%)",
                'recommendation' => "Koordinasikan mitigasi khusus untuk kode kendala {$topReason['code']} bersama PPC/Logistik/Manpower.",
            ];
        }

        if ($attentionStations !== []) {
            $sta = $attentionStations[0];
            $actions[] = [
                'priority' => ((int) $sta['open']) >= 10 ? 'HIGH' : 'MEDIUM',
                'area' => "Station {$sta['station']}",
                'issue' => 'Jumlah backlog Open tertinggi di periode ini',
                'metric' => "{$sta['open']} open (rate {$sta['rate']}%)",
                'recommendation' => "Optimalkan alokasi shift & follow-up closing plan STA {$sta['station']} untuk menaikkan closure rate.",
            ];
        }

        $attStaCount = (int) ($complianceQuality['sta_compliance']['summary']['attention_count'] ?? 0);
        if ($attStaCount > 0) {
            $avgComp = (float) ($complianceQuality['sta_compliance']['summary']['avg_report_pct'] ?? 0.0);
            $actions[] = [
                'priority' => $attStaCount >= 3 ? 'HIGH' : 'MEDIUM',
                'area' => 'STA Daily Compliance',
                'issue' => 'Terdapat station dengan skor kepatuhan harian <60%',
                'metric' => "{$attStaCount} STA (avg report {$avgComp}%)",
                'recommendation' => 'Tindak lanjuti disiplin submit Daily Report, presensi harian, dan bukti Briefing & 5R 3/3.',
            ];
        }

        $fumOverdue = (int) ($complianceQuality['quality_fumigation']['fumigation']['summary']['overdue'] ?? 0);
        if ($fumOverdue > 0) {
            $fumTotal = (int) ($complianceQuality['quality_fumigation']['fumigation']['summary']['total'] ?? 0);
            $actions[] = [
                'priority' => 'HIGH',
                'area' => 'Fumigation Interval',
                'issue' => 'Terdapat armada aktif melewati interval fumigasi',
                'metric' => number_format($fumOverdue).' overdue / '.number_format($fumTotal).' armada',
                'recommendation' => 'Jadwalkan WO fumigasi prioritas pada RON terdekat untuk armada berstatus overdue.',
            ];
        }

        $saOpen = (int) ($complianceQuality['quality_fumigation']['self_audit']['open'] ?? 0);
        if ($saOpen > 0) {
            $saPct = (float) ($complianceQuality['quality_fumigation']['self_audit']['closure_pct'] ?? 0.0);
            $actions[] = [
                'priority' => 'MEDIUM',
                'area' => 'Self Audit / Room Findings',
                'issue' => 'Masih terdapat temuan Self Audit berstatus Open',
                'metric' => "{$saOpen} open (closure {$saPct}%)",
                'recommendation' => 'Pastikan PIC masing-masing divisi/station menutup temuan audit beserta bukti tindak lanjut.',
            ];
        }

        if ($actions === []) {
            $actions[] = [
                'priority' => 'LOW',
                'area' => 'All Divisions',
                'issue' => 'Seluruh KPI periode ini dalam kondisi stabil',
                'metric' => 'Tidak ada gap kritis',
                'recommendation' => 'Pertahankan disiplin pencatatan Daily Report, monitoring RON, dan kesiapan part di seluruh station.',
            ];
        }

        $order = ['HIGH' => 1, 'MEDIUM' => 2, 'LOW' => 3];
        usort($actions, static fn (array $a, array $b): int => ($order[$a['priority']] ?? 9) <=> ($order[$b['priority']] ?? 9));

        return array_slice($actions, 0, 7);
    }

    /**
     * Build Compliance & Quality Analytics snapshot safely across minimal/full schemas.
     *
     * @param  array<int, string>|null  $stations
     * @return array<string, mixed>
     */
    private function buildComplianceQualitySafe(string $from, string $to, ?array $stations): array
    {
        try {
            return app(ComplianceQualityAnalyticsService::class)->build($from, $to, $stations);
        } catch (\Throwable) {
            return [
                'range' => ['from' => $from, 'to' => $to, 'days' => 1],
                'sta_compliance' => [
                    'summary' => [
                        'total_stations' => 0,
                        'avg_report_pct' => 0.0,
                        'avg_att_pct' => 0.0,
                        'avg_comp_pct' => 0.0,
                        'attention_count' => 0,
                    ],
                    'rows' => [],
                ],
                'quality_fumigation' => [
                    'acsc_by_aoc' => [],
                    'acsc_totals' => ['inspections' => 0, 'avg_score' => null, 'open_defects' => 0],
                    'self_audit' => ['total' => 0, 'closed' => 0, 'open' => 0, 'closure_pct' => 0.0],
                    'ict_findings' => ['total' => 0, 'closed' => 0, 'open' => 0, 'closure_pct' => 0.0],
                    'fumigation' => ['summary' => [], 'aoc_breakdown' => []],
                ],
                'backlog_aging' => [
                    'rows' => [],
                    'totals' => [],
                    'reasons' => [],
                ],
            ];
        }
    }

    /**
     * Exclude log rows linked to soft-deleted Daily Job Assignments (parity with App\Livewire\Dashboard).
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    private function excludeDeletedDja($query, string $table)
    {
        if (! Schema::hasTable('daily_job_assignments') || ! Schema::hasColumn('daily_job_assignments', 'deleted_at')) {
            return $query;
        }

        if (! Schema::hasColumn($table, 'dja_id')) {
            return $query;
        }

        return $query->where(function ($q) use ($table): void {
            $q->whereNull("{$table}.dja_id")
                ->orWhereExists(function ($sub) use ($table): void {
                    $sub->selectRaw('1')
                        ->from('daily_job_assignments as _dja')
                        ->whereColumn('_dja.id', "{$table}.dja_id")
                        ->whereNull('_dja.deleted_at');
                });
        });
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $query
     * @param  array<int, string>|null  $stations
     */
    private function scopeStation($query, string $expr, ?array $stations)
    {
        if ($stations === null) {
            return $query;
        }
        if ($stations === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn(DB::raw($expr), $stations);
    }

    /**
     * @param  array<int, string>|null  $stations
     * @return array<int, string>|null
     */
    private function normalizeStations(?array $stations): ?array
    {
        if ($stations === null) {
            return null;
        }

        $clean = array_values(array_unique(array_filter(array_map(
            static fn ($s): string => strtoupper(trim((string) $s)),
            $stations
        ), static fn (string $s): bool => $s !== '')));

        return $clean === [] ? null : $clean;
    }
}
