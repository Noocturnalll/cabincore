<?php

namespace App\Services\Kpi;

use App\Models\KpiDefinition;
use App\Models\User;
use App\Support\CmlKind;
use App\Support\SchemaCache;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Monthly KPI scorecard & Monthly Report aggregator (config/kpi_scorecard.php),
 * aligned with the 8-PIC Cabin Maintenance KPI report specification.
 */
class KpiScorecard
{
    public function __construct(private ?ManHourService $manHours = null)
    {
        $this->manHours ??= app(ManHourService::class);
    }

    /** @return array<int, string> sections the user answers for */
    public static function sectionsFor(User $user): array
    {
        $all = array_keys(KpiDefinition::sectionsMap());
        $map = config('kpi_scorecard.role_sections');
        $own = [];
        $limited = false;
        foreach ($user->getRoleNames() as $role) {
            if (array_key_exists($role, $map)) {
                $limited = true;
                $own = array_merge($own, $map[$role]);
            } else {
                return $all;
            }
        }

        return $limited ? array_values(array_intersect($all, $own)) : $all;
    }

    public static function canEdit(User $user): bool
    {
        return $user->hasAnyRole(config('kpi_scorecard.editors'));
    }

    public static function forgetCache(): void
    {
        Cache::put('kpi_scorecard:ver', (int) Cache::get('kpi_scorecard:ver', 1) + 1, now()->addDays(7));
    }

    /**
     * @param  array<int, string>  $sections
     * @param  array<int, string>|null  $stations
     * @return array<string, array{name: string, meta: array<string, string>, kpis: array<string, array<string, mixed>>}>
     */
    public function build(int $year, array $sections, ?array $stations = null, ?int $uptoMonth = null, ?int $onlyMonth = null): array
    {
        $compute = function () use ($year, $sections, $stations, $uptoMonth, $onlyMonth): array {
            $uptoMonth ??= $year < (int) now()->year ? 12 : ($year > (int) now()->year ? 0 : (int) now()->month);
            $targets = SchemaCache::hasTable('kpi_targets')
                ? DB::table('kpi_targets')->where('year', $year)->pluck('target', 'kpi_key')
                : collect();
            $manual = SchemaCache::hasTable('kpi_manual_values')
                ? DB::table('kpi_manual_values')->where('year', $year)->get()
                    ->groupBy('kpi_key')->map(fn ($rows) => $rows->pluck('value', 'month'))
                : collect();

            $sectionMeta = config('kpi_scorecard.section_meta', []);
            $out = [];
            foreach (KpiDefinition::sectionsMap() as $key => $label) {
                if (in_array($key, $sections, true)) {
                    $out[$key] = [
                        'name' => $label,
                        'meta' => $sectionMeta[$key] ?? ['title' => $label, 'pic' => '-', 'emp_id' => '-'],
                        'kpis' => [],
                    ];
                }
            }

            foreach (KpiDefinition::kpisMap() as $key => $def) {
                if (! isset($out[$def['section']])) {
                    continue;
                }
                $target = (float) ($targets[$key] ?? $def['target']);
                $annualTarget = (float) ($def['annual_target'] ?? ($def['unit'] === 'percent' ? $target : $target * 12));
                $months = [];
                for ($m = 1; $m <= 12; $m++) {
                    $value = null;
                    if ($onlyMonth !== null ? $m === $onlyMonth : $m <= $uptoMonth) {
                        if ($def['source'] === 'manual') {
                            $value = isset($manual[$key][$m]) ? (float) $manual[$key][$m] : null;
                        } else {
                            $computed = $this->compute($def['source'], $year, $m, $stations);
                            // Allow manual override if DB returned null/0 and a manual entry exists
                            $value = ($computed === null && isset($manual[$key][$m]))
                                ? (float) $manual[$key][$m]
                                : $computed;
                        }
                    }
                    $months[$m] = $this->cell($value, $target, $def['unit']);
                }

                // Compute Q1..Q4 rollups
                $quarters = [];
                for ($q = 1; $q <= 4; $q++) {
                    $qStart = ($q - 1) * 3 + 1;
                    $qSlice = array_filter(
                        array_map(fn (int $m) => $months[$m]['value'], range($qStart, $qStart + 2)),
                        fn ($v) => $v !== null
                    );
                    $qVal = $qSlice === [] ? null : ($def['unit'] === 'percent'
                        ? round(array_sum($qSlice) / count($qSlice), 1)
                        : array_sum($qSlice));
                    $qTarget = ($def['cadence'] ?? 'month') === 'quarter'
                        ? $target
                        : ($def['unit'] === 'percent' ? $target : $target * max(1, count($qSlice)));
                    $quarters['Q'.$q] = $this->cell($qVal, $qTarget, $def['unit']) + ['target' => $qTarget];
                }

                $values = array_filter(array_column($months, 'value'), fn ($v) => $v !== null);
                $ytd = $values === [] ? null : ($def['unit'] === 'percent'
                    ? round(array_sum($values) / count($values), 1)
                    : array_sum($values));
                $ytdTarget = $def['unit'] === 'percent' ? $target : $target * count($values);

                $out[$def['section']]['kpis'][$key] = [
                    'name' => $this->cleanKpiName((string) $def['name']),
                    'unit' => $def['unit'],
                    'target' => $target,
                    'annual_target' => $annualTarget,
                    'cadence' => $def['cadence'] ?? 'month',
                    'manual' => $def['source'] === 'manual',
                    'months' => $months,
                    'quarters' => $quarters,
                    'ytd' => $this->cell($ytd, $ytdTarget, $def['unit']) + ['target' => $ytdTarget],
                ];
            }

            return $out;
        };

        if (app()->runningUnitTests()) {
            return $compute();
        }

        $ver = (int) Cache::get('kpi_scorecard:ver', 1);
        $cacheKey = 'kpi_scorecard:v2:'.$ver.':'.md5(json_encode([
            DB::connection()->getDatabaseName(),
            $year,
            $sections,
            $stations,
            $uptoMonth,
            $onlyMonth,
        ]));

        return Cache::remember($cacheKey, 300, $compute);
    }

    /**
     * Structured Monthly Report payload matching the Cabin Maintenance KPI presentation
     * (delegates to buildPeriodReport with 'month' mode for backwards compatibility).
     *
     * @param  array<int, string>|null  $stations
     * @return array<string, mixed>
     */
    public function buildMonthlyReport(int $year, int $month, ?array $stations = null, ?array $sections = null): array
    {
        return $this->buildPeriodReport('month', $year, $month, (int) ceil($month / 3), $stations, $sections);
    }

    /**
     * Structured KPI & operational period report across Monthly, Quarterly, or Yearly horizons.
     *
     * @param  array<int, string>|null  $stations
     * @param  array<int, string>|null  $sections
     * @return array<string, mixed>
     */
    public function buildPeriodReport(string $periodMode, int $year, int $month, int $quarter, ?array $stations = null, ?array $sections = null): array
    {
        $periodMode = in_array($periodMode, ['month', 'quarter', 'year'], true) ? $periodMode : 'month';
        $month = max(1, min(12, $month));
        $quarter = max(1, min(4, $quarter));

        if ($periodMode === 'quarter') {
            $reportPeriod = ReportPeriod::fromQuarter($year, $quarter);
            $uptoMonth = $quarter * 3;
            $periodLabel = "Q{$quarter} {$year}";
        } elseif ($periodMode === 'year') {
            $reportPeriod = ReportPeriod::fromYear($year);
            $uptoMonth = $year < (int) now()->year ? 12 : ($year > (int) now()->year ? 1 : (int) now()->month);
            $periodLabel = "Full Year {$year}";
        } else {
            $baseMonth = Carbon::create($year, $month, 1);
            $reportPeriod = ReportPeriod::month($baseMonth);
            $uptoMonth = $month;
            $periodLabel = $baseMonth->format('F Y');
            $quarter = (int) ceil($month / 3);
        }

        $sections ??= array_keys(KpiDefinition::sectionsMap());
        $scorecard = $this->build($year, $sections, $stations, uptoMonth: $uptoMonth);

        $totalKpis = 0;
        $evaluated = 0;
        $hits = 0;
        $misses = 0;
        $sectionSummaries = [];

        foreach ($scorecard as $secKey => $sec) {
            $secHits = 0;
            $secMisses = 0;
            foreach ($sec['kpis'] as $kpi) {
                $totalKpis++;
                $evalCell = match ($periodMode) {
                    'quarter' => $kpi['quarters']["Q{$quarter}"] ?? null,
                    'year' => $kpi['ytd'] ?? null,
                    default => $kpi['months'][$month] ?? null,
                };
                $st = $evalCell['status'] ?? null;
                if ($st === 'HITS') {
                    $hits++;
                    $secHits++;
                    $evaluated++;
                } elseif ($st === 'MISSES') {
                    $misses++;
                    $secMisses++;
                    $evaluated++;
                }
            }
            $sectionSummaries[$secKey] = [
                'name' => $sec['name'],
                'meta' => $sec['meta'],
                'total' => count($sec['kpis']),
                'hits' => $secHits,
                'misses' => $secMisses,
            ];
        }

        $from = $reportPeriod->from->toDateString();
        $to = $reportPeriod->to->toDateString();
        $toNext = $reportPeriod->to->copy()->addDay()->toDateString();

        // Station WO & NSRDI closure breakdown
        $stationBreakdown = [];
        if (SchemaCache::hasTable('wo_logs') && SchemaCache::hasTable('nsrdi_logs')) {
            $woRows = DB::table('wo_logs')
                ->leftJoin('daily_job_assignments as _d', '_d.id', '=', 'wo_logs.dja_id')
                ->where(fn ($q) => $q->whereNull('wo_logs.dja_id')->orWhereNull('_d.deleted_at'))
                ->where('wo_logs.date', '>=', $from)
                ->where('wo_logs.date', '<', $toNext)
                ->when($stations !== null, fn ($q) => $q->whereIn(DB::raw("UPPER(COALESCE(NULLIF(TRIM(wo_logs.act_station), ''), NULLIF(TRIM(wo_logs.plan_station), '')))"), $stations))
                ->selectRaw("UPPER(COALESCE(NULLIF(TRIM(wo_logs.act_station), ''), NULLIF(TRIM(wo_logs.plan_station), ''))) as sta, COUNT(DISTINCT wo_logs.wo_number) as total, COUNT(DISTINCT CASE WHEN LOWER(wo_logs.status) = 'closed' THEN wo_logs.wo_number END) as closed")
                ->groupBy('sta')
                ->get();

            foreach ($woRows as $r) {
                $sta = trim((string) ($r->sta ?? ''));
                if ($sta === '') {
                    continue;
                }
                $stationBreakdown[$sta] = [
                    'station' => $sta,
                    'wo_total' => (int) $r->total,
                    'wo_closed' => (int) $r->closed,
                    'wo_rate' => $r->total > 0 ? round(($r->closed / $r->total) * 100, 1) : 0.0,
                    'nsrdi_total' => 0,
                    'nsrdi_closed' => 0,
                    'nsrdi_rate' => 0.0,
                ];
            }

            $nsrdiRows = DB::table('nsrdi_logs')
                ->leftJoin('daily_job_assignments as _d', '_d.id', '=', 'nsrdi_logs.dja_id')
                ->where(fn ($q) => $q->whereNull('nsrdi_logs.dja_id')->orWhereNull('_d.deleted_at'))
                ->whereRaw("UPPER(TRIM(COALESCE(nsrdi_logs.category, 'CBM'))) <> 'PAINTING'")
                ->whereRaw('DATE(COALESCE(nsrdi_logs.plan_date, nsrdi_logs.report_date)) >= ? AND DATE(COALESCE(nsrdi_logs.plan_date, nsrdi_logs.report_date)) <= ?', [$from, $to])
                ->when($stations !== null, fn ($q) => $q->whereIn(DB::raw("UPPER(COALESCE(NULLIF(TRIM(nsrdi_logs.act_station), ''), NULLIF(TRIM(nsrdi_logs.plan_station), '')))"), $stations))
                ->selectRaw("UPPER(COALESCE(NULLIF(TRIM(nsrdi_logs.act_station), ''), NULLIF(TRIM(nsrdi_logs.plan_station), ''))) as sta, COUNT(DISTINCT nsrdi_logs.nsrdi_number) as total, COUNT(DISTINCT CASE WHEN LOWER(nsrdi_logs.status) = 'closed' THEN nsrdi_logs.nsrdi_number END) as closed")
                ->groupBy('sta')
                ->get();

            foreach ($nsrdiRows as $r) {
                $sta = trim((string) ($r->sta ?? ''));
                if ($sta === '') {
                    continue;
                }
                if (! isset($stationBreakdown[$sta])) {
                    $stationBreakdown[$sta] = [
                        'station' => $sta,
                        'wo_total' => 0,
                        'wo_closed' => 0,
                        'wo_rate' => 0.0,
                        'nsrdi_total' => 0,
                        'nsrdi_closed' => 0,
                        'nsrdi_rate' => 0.0,
                    ];
                }
                $stationBreakdown[$sta]['nsrdi_total'] = (int) $r->total;
                $stationBreakdown[$sta]['nsrdi_closed'] = (int) $r->closed;
                $stationBreakdown[$sta]['nsrdi_rate'] = $r->total > 0 ? round(($r->closed / $r->total) * 100, 1) : 0.0;
            }
            ksort($stationBreakdown);
        }

        // AOC breakdown (PPO + Cleaning + ICT)
        $aocBreakdown = [];
        if (SchemaCache::hasTable('ppo_schedules')) {
            $ppoAocs = DB::table('ppo_schedules')
                ->where('plan_date', '>=', $from)
                ->where('plan_date', '<', $toNext)
                ->when($stations !== null, fn ($q) => $q->whereIn(DB::raw('UPPER(station)'), $stations))
                ->selectRaw("UPPER(COALESCE(NULLIF(TRIM(operator), ''), 'OTHER')) as aoc, COUNT(*) as total, SUM(CASE WHEN UPPER(status) = 'COMPLETED' THEN 1 ELSE 0 END) as closed")
                ->groupBy('aoc')
                ->get();
            foreach ($ppoAocs as $r) {
                $aocBreakdown[$r->aoc] = [
                    'aoc' => $r->aoc,
                    'ppo_total' => (int) $r->total,
                    'ppo_closed' => (int) $r->closed,
                ];
            }
        }

        return [
            'year' => $year,
            'month' => $month,
            'active_month' => $uptoMonth,
            'period_mode' => $periodMode,
            'quarter_num' => $quarter,
            'period_label' => $periodLabel,
            'month_label' => $periodLabel,
            'quarter' => 'Q'.$quarter,
            'summary' => [
                'total_kpis' => $totalKpis,
                'evaluated' => $evaluated,
                'hits' => $hits,
                'misses' => $misses,
                'hit_rate' => $evaluated > 0 ? round(($hits / $evaluated) * 100, 1) : 0.0,
            ],
            'section_summaries' => $sectionSummaries,
            'scorecard' => $scorecard,
            'station_breakdown' => array_values($stationBreakdown),
            'aoc_breakdown' => array_values($aocBreakdown),
            'division_summary' => $this->buildDivisionSummary($from, $to, $stations),
            'operational' => $this->buildOperationalSummary($reportPeriod, $stations),
        ];
    }

    /**
     * Monthly operational volume & closure summary across CBM, AIEC, Aircraft Painting, and LGT.
     *
     * @param  array<int, string>|null  $stations
     * @return array<string, array<string, int|float>>
     */
    private function buildDivisionSummary(string $from, string $to, ?array $stations): array
    {
        $toNext = Carbon::parse($to)->addDay()->toDateString();
        $logStation = "UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), '')))";
        $scope = fn ($q, string $expr) => $stations === null ? $q : $q->whereIn(DB::raw($expr), $stations);

        $summary = [
            'wo' => ['total' => 0, 'closed' => 0, 'open' => 0, 'rate' => 0.0],
            'dmi' => ['total' => 0, 'closed' => 0, 'open' => 0, 'rate' => 0.0],
            'nsrdi_cbm' => ['total' => 0, 'closed' => 0, 'open' => 0, 'rate' => 0.0],
            'cml' => ['total' => 0, 'hours' => 0.0],
            'dbi' => ['total' => 0, 'hours' => 0.0],
            'aiec' => ['total' => 0, 'transit' => 0, 'general' => 0, 'dci' => 0, 'dce' => 0, 'closed' => 0, 'rate' => 0.0],
            'painting' => ['total' => 0, 'closed' => 0, 'open' => 0, 'schedule' => 0, 'unschedule' => 0, 'rate' => 0.0],
            'lgt' => ['total' => 0, 'closed' => 0, 'open' => 0, 'rate' => 0.0],
        ];

        if (SchemaCache::hasTable('wo_logs')) {
            $r = $scope(
                DB::table('wo_logs')
                    ->leftJoin('daily_job_assignments as _d', '_d.id', '=', 'wo_logs.dja_id')
                    ->where(fn ($q) => $q->whereNull('wo_logs.dja_id')->orWhereNull('_d.deleted_at'))
                    ->where('wo_logs.date', '>=', $from)
                    ->where('wo_logs.date', '<', $toNext),
                "UPPER(COALESCE(NULLIF(TRIM(wo_logs.act_station), ''), NULLIF(TRIM(wo_logs.plan_station), '')))"
            )
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(COALESCE(wo_logs.status, '')) = 'closed' THEN 1 ELSE 0 END) as closed")
                ->first();
            $tot = (int) ($r->total ?? 0);
            $cls = (int) ($r->closed ?? 0);
            $summary['wo'] = [
                'total' => $tot,
                'closed' => $cls,
                'open' => max(0, $tot - $cls),
                'rate' => $tot > 0 ? round(($cls / $tot) * 100, 1) : 0.0,
            ];
        }

        if (SchemaCache::hasTable('dmi_logs')) {
            $r = $scope(
                DB::table('dmi_logs')
                    ->leftJoin('daily_job_assignments as _d', '_d.id', '=', 'dmi_logs.dja_id')
                    ->where(fn ($q) => $q->whereNull('dmi_logs.dja_id')->orWhereNull('_d.deleted_at'))
                    ->where('dmi_logs.date', '>=', $from)
                    ->where('dmi_logs.date', '<', $toNext),
                "UPPER(COALESCE(NULLIF(TRIM(dmi_logs.act_station), ''), NULLIF(TRIM(dmi_logs.plan_station), '')))"
            )
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(COALESCE(dmi_logs.status, '')) = 'closed' THEN 1 ELSE 0 END) as closed")
                ->first();
            $tot = (int) ($r->total ?? 0);
            $cls = (int) ($r->closed ?? 0);
            $summary['dmi'] = [
                'total' => $tot,
                'closed' => $cls,
                'open' => max(0, $tot - $cls),
                'rate' => $tot > 0 ? round(($cls / $tot) * 100, 1) : 0.0,
            ];
        }

        if (SchemaCache::hasTable('nsrdi_logs')) {
            $rCbm = $scope(
                DB::table('nsrdi_logs')
                    ->leftJoin('daily_job_assignments as _d', '_d.id', '=', 'nsrdi_logs.dja_id')
                    ->where(fn ($q) => $q->whereNull('nsrdi_logs.dja_id')->orWhereNull('_d.deleted_at'))
                    ->whereRaw("UPPER(TRIM(COALESCE(nsrdi_logs.category, 'CBM'))) <> 'PAINTING'")
                    ->whereRaw('DATE(COALESCE(nsrdi_logs.plan_date, nsrdi_logs.report_date)) >= ? AND DATE(COALESCE(nsrdi_logs.plan_date, nsrdi_logs.report_date)) <= ?', [$from, $to]),
                "UPPER(COALESCE(NULLIF(TRIM(nsrdi_logs.act_station), ''), NULLIF(TRIM(nsrdi_logs.plan_station), '')))"
            )
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(COALESCE(nsrdi_logs.status, '')) = 'closed' THEN 1 ELSE 0 END) as closed")
                ->first();
            $tot = (int) ($rCbm->total ?? 0);
            $cls = (int) ($rCbm->closed ?? 0);
            $summary['nsrdi_cbm'] = [
                'total' => $tot,
                'closed' => $cls,
                'open' => max(0, $tot - $cls),
                'rate' => $tot > 0 ? round(($cls / $tot) * 100, 1) : 0.0,
            ];

            $rPaint = $scope(
                DB::table('nsrdi_logs')
                    ->leftJoin('daily_job_assignments as _d', '_d.id', '=', 'nsrdi_logs.dja_id')
                    ->where(fn ($q) => $q->whereNull('nsrdi_logs.dja_id')->orWhereNull('_d.deleted_at'))
                    ->where('nsrdi_logs.category', 'PAINTING')
                    ->whereRaw('DATE(COALESCE(nsrdi_logs.plan_date, nsrdi_logs.report_date)) >= ? AND DATE(COALESCE(nsrdi_logs.plan_date, nsrdi_logs.report_date)) <= ?', [$from, $to]),
                "UPPER(COALESCE(NULLIF(TRIM(nsrdi_logs.act_station), ''), NULLIF(TRIM(nsrdi_logs.plan_station), '')))"
            )
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(COALESCE(nsrdi_logs.status, '')) = 'closed' THEN 1 ELSE 0 END) as closed, SUM(CASE WHEN nsrdi_logs.dja_id IS NOT NULL OR UPPER(COALESCE(nsrdi_logs.task_type, '')) = 'SCHEDULE' THEN 1 ELSE 0 END) as sch")
                ->first();
            $pTot = (int) ($rPaint->total ?? 0);
            $pCls = (int) ($rPaint->closed ?? 0);
            $pSch = (int) ($rPaint->sch ?? 0);
            $summary['painting'] = [
                'total' => $pTot,
                'closed' => $pCls,
                'open' => max(0, $pTot - $pCls),
                'schedule' => $pSch,
                'unschedule' => max(0, $pTot - $pSch),
                'rate' => $pTot > 0 ? round(($pCls / $pTot) * 100, 1) : 0.0,
            ];
        }

        if (SchemaCache::hasTable('cml_logs')) {
            $rCml = $scope(
                DB::table('cml_logs')
                    ->where(fn ($q) => $q->whereNull('kind')->orWhereIn('kind', CmlKind::CML_CALC_KINDS))
                    ->where('date', '>=', $from)
                    ->where('date', '<', $toNext),
                'UPPER(station)'
            )->selectRaw('COUNT(*) as total, SUM(COALESCE(man_hour, 0)) as hrs')->first();
            $summary['cml'] = [
                'total' => (int) ($rCml->total ?? 0),
                'hours' => round((float) ($rCml->hrs ?? 0), 1),
            ];

            $rDbi = $scope(
                DB::table('cml_logs')
                    ->where('kind', 'DBI')
                    ->where('date', '>=', $from)
                    ->where('date', '<', $toNext),
                'UPPER(station)'
            )->selectRaw('COUNT(*) as total, SUM(COALESCE(man_hour, 0)) as hrs')->first();
            $summary['dbi'] = [
                'total' => (int) ($rDbi->total ?? 0),
                'hours' => round((float) ($rDbi->hrs ?? 0), 1),
            ];
        }

        if (SchemaCache::hasTable('aircraft_cleanings')) {
            $rAiec = $scope(
                DB::table('aircraft_cleanings')
                    ->where(fn ($q) => $q->whereNull('type')->orWhereNotIn('type', ['DBI', 'LGT']))
                    ->where('date', '>=', $from)
                    ->where('date', '<', $toNext),
                'UPPER(station)'
            )->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN UPPER(COALESCE(type, '')) = 'TRANSIT' THEN 1 ELSE 0 END) as transit,
                SUM(CASE WHEN UPPER(COALESCE(type, '')) IN ('GENERAL', 'GCI', 'GCE', 'GENERAL EXTERIOR') THEN 1 ELSE 0 END) as general,
                SUM(CASE WHEN UPPER(COALESCE(type, '')) = 'DCI' THEN 1 ELSE 0 END) as dci,
                SUM(CASE WHEN UPPER(COALESCE(type, '')) = 'DCE' THEN 1 ELSE 0 END) as dce,
                SUM(CASE WHEN LOWER(COALESCE(status, '')) = 'closed' THEN 1 ELSE 0 END) as closed
            ")->first();
            $aTot = (int) ($rAiec->total ?? 0);
            $aCls = (int) ($rAiec->closed ?? 0);
            $summary['aiec'] = [
                'total' => $aTot,
                'transit' => (int) ($rAiec->transit ?? 0),
                'general' => (int) ($rAiec->general ?? 0),
                'dci' => (int) ($rAiec->dci ?? 0),
                'dce' => (int) ($rAiec->dce ?? 0),
                'closed' => $aCls,
                'rate' => $aTot > 0 ? round(($aCls / $aTot) * 100, 1) : 0.0,
            ];
        }

        if (SchemaCache::hasTable('lgt_records')) {
            $rLgt = $scope(
                DB::table('lgt_records')->where('work_date', '>=', $from)->where('work_date', '<', $toNext),
                'UPPER(station)'
            )->selectRaw("COUNT(*) as total, SUM(CASE WHEN UPPER(COALESCE(cbm_status, aiec_status, '')) IN ('CLOSED', 'COMPLETED', 'CONDUCTED') THEN 1 ELSE 0 END) as closed")->first();
            $lTot = (int) ($rLgt->total ?? 0);
            $lCls = (int) ($rLgt->closed ?? 0);
            $summary['lgt'] = [
                'total' => $lTot,
                'closed' => $lCls,
                'open' => max(0, $lTot - $lCls),
                'rate' => $lTot > 0 ? round(($lCls / $lTot) * 100, 1) : 0.0,
            ];
        }

        return $summary;
    }

    /** @return array<string, mixed> */
    private function buildOperationalSummary(ReportPeriod $period, ?array $stations): array
    {
        try {
            return app(OperationalInsights::class)->build($period, $stations);
        } catch (\Throwable) {
            return [];
        }
    }

    /** value, achievement % against the target, and HITS / MISSES */
    private function cell(?float $value, float $target, string $unit): array
    {
        if ($value === null) {
            return ['value' => null, 'achievement' => null, 'status' => null];
        }
        $achievement = $target > 0 ? round($value / $target * 100, 1) : null;
        $hit = $unit === 'percent' ? $value >= $target : ($target <= 0 || $value >= $target);

        return ['value' => round($value, 1), 'achievement' => $achievement, 'status' => $hit ? 'HITS' : 'MISSES'];
    }

    private function cleanKpiName(string $name): string
    {
        $cleaned = preg_replace('/\s*\(([^)]+)\)\s*/', ' · $1 ', $name) ?? $name;
        $cleaned = preg_replace('/\s+/', ' ', $cleaned) ?? $cleaned;

        return trim($cleaned, " ·");
    }

    private function compute(string $source, int $year, int $month, ?array $stations): ?float
    {
        $from = Carbon::create($year, $month, 1)->toDateString();
        $to = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
        $toNext = Carbon::create($year, $month, 1)->addMonth()->toDateString();
        $within = fn ($q, string $col) => $q->where($col, '>=', $from)->where($col, '<', $toNext);
        $logStation = "UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), '')))";
        $nsrdiStation = "UPPER(COALESCE(NULLIF(TRIM(nsrdi_logs.act_station), ''), NULLIF(TRIM(nsrdi_logs.plan_station), '')))";
        $scope = fn ($q, string $expr) => $stations === null ? $q : $q->whereIn(DB::raw($expr), $stations);
        $closed = "LOWER(status) = 'closed'";

        $closedDocs = fn (string $table, string $dateCol, string $docCol, ?callable $extra = null) => SchemaCache::hasTable($table)
            ? (float) $scope($within(DB::table($table), $dateCol)->whereRaw($closed)->when($extra, $extra), $logStation)->distinct()->count($docCol)
            : null;

        $nsrdiBase = function () use ($from, $to, $scope, $nsrdiStation) {
            return $scope(
                DB::table('nsrdi_logs')
                    ->leftJoin('daily_job_assignments as _d', '_d.id', '=', 'nsrdi_logs.dja_id')
                    ->where(fn ($q) => $q->whereNull('nsrdi_logs.dja_id')->orWhereNull('_d.deleted_at'))
                    ->whereRaw('DATE(COALESCE(nsrdi_logs.plan_date, nsrdi_logs.report_date)) >= ? AND DATE(COALESCE(nsrdi_logs.plan_date, nsrdi_logs.report_date)) <= ?', [$from, $to]),
                $nsrdiStation
            );
        };

        $rate = function (string $table, string $dateCol, string $docCol) use ($within, $scope, $logStation, $closed): ?float {
            if (! SchemaCache::hasTable($table)) {
                return null;
            }
            $base = $scope($within(DB::table($table), $dateCol), $logStation);
            $all = (clone $base)->distinct()->count($docCol);

            return $all ? round((clone $base)->whereRaw($closed)->distinct()->count($docCol) / $all * 100, 1) : null;
        };

        return match ($source) {
            'wo_closed' => $closedDocs('wo_logs', 'date', 'wo_number'),
            'dmi_closed' => $closedDocs('dmi_logs', 'date', 'dmi_number'),
            'nsrdi_closed' => SchemaCache::hasTable('nsrdi_logs')
                ? (float) $nsrdiBase()->whereRaw("LOWER(COALESCE(nsrdi_logs.status, '')) = 'closed'")->distinct()->count('nsrdi_logs.nsrdi_number')
                : null,
            'wo_rate' => $rate('wo_logs', 'date', 'wo_number'),
            'nsrdi_rate' => (function () use ($nsrdiBase): ?float {
                if (! SchemaCache::hasTable('nsrdi_logs')) {
                    return null;
                }
                $base = $nsrdiBase();
                $all = (clone $base)->distinct()->count('nsrdi_logs.nsrdi_number');

                return $all ? round((clone $base)->whereRaw("LOWER(COALESCE(nsrdi_logs.status, '')) = 'closed'")->distinct()->count('nsrdi_logs.nsrdi_number') / $all * 100, 1) : null;
            })(),
            'ict_closed' => SchemaCache::hasTable('ict_findings')
                ? (float) $within(DB::table('ict_findings'), 'date')->whereRaw($closed)->count()
                : null,
            'dbi_aircraft' => SchemaCache::hasTable('cml_logs')
                ? (float) $scope($within(DB::table('cml_logs')->where('kind', CmlKind::DBI), 'date'), 'UPPER(station)')
                    ->distinct()->count('aircraft_registration')
                : null,
            'general_cleaning' => SchemaCache::hasTable('aircraft_cleanings')
                ? (float) $scope($within(DB::table('aircraft_cleanings')->whereIn('type', ['General', 'GCI', 'GCE']), 'date'), 'UPPER(station)')->count()
                : null,
            'dci_dce_rate' => (function () use ($within, $scope, $closed): ?float {
                if (! SchemaCache::hasTable('aircraft_cleanings')) {
                    return null;
                }
                $q = $scope($within(DB::table('aircraft_cleanings')->whereIn('type', ['DCI', 'DCE']), 'date'), 'UPPER(station)');
                $all = (clone $q)->count();

                return $all ? round((clone $q)->whereRaw($closed)->count() / $all * 100, 1) : null;
            })(),
            'mandatory_training' => SchemaCache::hasTable('employee_trainings')
                ? (float) $scope(DB::table('employee_trainings')
                    ->where(fn ($q) => $q->where('course_name', 'like', '%SAFETY MANAGEMENT%')->orWhere('course_name', 'like', '%HUMAN FACTOR%'))
                    ->whereRaw('COALESCE(last_recurrent_date, course_date) >= ? AND COALESCE(last_recurrent_date, course_date) <= ?', [$from, $to.' 23:59:59']), 'UPPER(station)')
                    ->count()
                : null,
            'type_rating_training' => SchemaCache::hasTable('employee_trainings')
                ? (float) $scope(DB::table('employee_trainings')
                    ->where(fn ($q) => $q->where('course_name', 'like', '%TYPE RATING%')->orWhere('course_name', 'like', '%LEVEL II%')->orWhere('course_name', 'like', '%CABIN MAINT%'))
                    ->whereRaw('COALESCE(last_recurrent_date, course_date) >= ? AND COALESCE(last_recurrent_date, course_date) <= ?', [$from, $to.' 23:59:59']), 'UPPER(station)')
                    ->count()
                : null,
            'document_accuracy' => (function () use ($within, $scope): ?float {
                if (! SchemaCache::hasTable('document_accuracy')) {
                    return null;
                }
                $r = $scope($within(DB::table('document_accuracy'), 'work_date'), 'UPPER(station)')
                    ->selectRaw('SUM(cml_reported + nsrdi_reported) reported, SUM(cml_missed + nsrdi_missed) missed')->first();
                $reported = (int) ($r->reported ?? 0);

                return $reported ? round(($reported - (int) $r->missed) / $reported * 100, 1) : null;
            })(),
            'manpower_utilization' => $stations === null
                ? $this->manHours->summary(ReportPeriod::month(Carbon::create($year, $month, 1)))['utilisation']
                : app(StationKpiService::class)->build(ReportPeriod::month(Carbon::create($year, $month, 1)), $stations, 'ALL')['total']['utilisation'],
            'routine_surveillance' => (function () use ($within, $scope): ?float {
                if (! SchemaCache::hasTable('acsc_inspections')) {
                    return null;
                }
                $dateCol = SchemaCache::hasColumn('acsc_inspections', 'date') ? 'date' : 'inspection_date';
                $staExpr = SchemaCache::hasColumn('acsc_inspections', 'station')
                    ? 'UPPER(station)'
                    : (SchemaCache::hasColumn('acsc_inspections', 'sta_sector') ? 'UPPER(sta_sector)' : null);
                $q = $within(DB::table('acsc_inspections'), $dateCol);

                return (float) ($staExpr ? $scope($q, $staExpr)->count() : $q->count());
            })(),
            'aircraft_healthy' => (function () use ($within, $scope): ?float {
                if (! SchemaCache::hasTable('aircraft_cleanings')) {
                    return null;
                }
                $cnt = $scope(
                    $within(DB::table('aircraft_cleanings')->whereRaw("LOWER(COALESCE(status, '')) IN ('closed', 'healthy', 'aktif')"), 'date'),
                    'UPPER(station)'
                )->distinct()->count('aircraft_registration');

                return $cnt > 0 ? (float) $cnt : null;
            })(),
            'nsrdi_pn_investigate' => SchemaCache::hasTable('pn_investigations')
                ? (float) $within(DB::table('pn_investigations'), 'created_at')->count()
                : null,
            'daily_check_rectification' => (function () use ($within, $scope): ?float {
                if (! SchemaCache::hasTable('transit_checks')) {
                    return null;
                }
                $q = $scope($within(DB::table('transit_checks'), 'check_date'), 'UPPER(station)');
                $all = (clone $q)->count();

                return $all > 0 ? round((clone $q)->whereRaw("LOWER(status) IN ('closed','completed','ok','done')")->count() / $all * 100, 1) : null;
            })(),
            'daily_briefing' => (function () use ($within, $scope): ?float {
                if (! SchemaCache::hasTable('compliance_entries')) {
                    return null;
                }
                $q = $scope($within(DB::table('compliance_entries'), 'work_date'), 'UPPER(station)');
                $all = (clone $q)->count();

                return $all > 0
                    ? round((clone $q)->whereRaw("(COALESCE(url_brf, '') != '' OR COALESCE(id_brf, '') != '')")->count() / $all * 100, 1)
                    : null;
            })(),
            'daily_5r_checklist' => SchemaCache::hasTable('compliance_entries')
                ? (float) $scope(
                    $within(DB::table('compliance_entries')->whereRaw("(COALESCE(url_5r, '') != '' OR COALESCE(id_5r, '') != '')"), 'work_date'),
                    'UPPER(station)'
                )->count()
                : null,
            'aiec_5r_briefing' => SchemaCache::hasTable('compliance_entries')
                ? (float) $scope(
                    $within(
                        DB::table('compliance_entries')
                            ->whereRaw("UPPER(TRIM(COALESCE(unit, ''))) = 'AIEC'")
                            ->whereRaw("(COALESCE(url_5r, '') != '' OR COALESCE(id_5r, '') != '')"),
                        'work_date'
                    ),
                    'UPPER(station)'
                )->count()
                : null,
            'ppo_closing' => (function () use ($within, $scope): ?float {
                if (! SchemaCache::hasTable('ppo_schedules')) {
                    return null;
                }
                $cnt = $scope($within(DB::table('ppo_schedules')->whereRaw("UPPER(status) = 'COMPLETED'"), 'plan_date'), 'UPPER(station)')->count();

                return $cnt > 0 ? (float) $cnt : null;
            })(),
            'cowling_repainting_id' => SchemaCache::hasTable('ppo_schedules')
                ? (float) $scope($within(DB::table('ppo_schedules')
                    ->whereRaw("UPPER(status) = 'COMPLETED'")
                    ->where('component_area', 'like', '%Cowling%')
                    ->where(fn ($q) => $q->whereRaw("UPPER(operator) LIKE '%ID%'")->orWhereRaw("UPPER(operator) LIKE '%BATIK%'")), 'plan_date'), 'UPPER(station)')->count()
                : null,
            'cowling_repainting_jt' => SchemaCache::hasTable('ppo_schedules')
                ? (float) $scope($within(DB::table('ppo_schedules')
                    ->whereRaw("UPPER(status) = 'COMPLETED'")
                    ->where('component_area', 'like', '%Cowling%')
                    ->where(fn ($q) => $q->whereRaw("UPPER(operator) LIKE '%JT%'")->orWhereRaw("UPPER(operator) LIKE '%LION%'")), 'plan_date'), 'UPPER(station)')->count()
                : null,
            'batik_lgt_improvement' => (function () use ($within, $scope): ?float {
                if (! SchemaCache::hasTable('lgt_records')) {
                    return null;
                }
                $base = $scope($within(DB::table('lgt_records'), 'work_date'), 'UPPER(station)');
                $batik = (clone $base)->whereRaw("(UPPER(COALESCE(aoc, '')) LIKE '%BATIK%' OR UPPER(TRIM(COALESCE(aoc, ''))) = 'ID')");
                $target = (clone $batik)->exists() ? $batik : $base;
                $decided = (clone $target)->whereRaw("TRIM(COALESCE(cbm_status, aiec_status, '')) != ''");
                $all = (clone $decided)->count();

                return $all > 0
                    ? round((clone $decided)->whereRaw("UPPER(TRIM(COALESCE(cbm_status, aiec_status, ''))) IN ('CLOSED', 'COMPLETED', 'CONDUCTED')")->count() / $all * 100, 1)
                    : null;
            })(),
            default => null,
        };
    }
}
