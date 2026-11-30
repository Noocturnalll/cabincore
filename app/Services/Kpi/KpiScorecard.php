<?php

namespace App\Services\Kpi;

use App\Models\KpiDefinition;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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

    /**
     * @param  array<int, string>  $sections
     * @param  array<int, string>|null  $stations
     * @return array<string, array{name: string, meta: array<string, string>, kpis: array<string, array<string, mixed>>}>
     */
    public function build(int $year, array $sections, ?array $stations = null, ?int $uptoMonth = null, ?int $onlyMonth = null): array
    {
        $uptoMonth ??= $year < (int) now()->year ? 12 : ($year > (int) now()->year ? 0 : (int) now()->month);
        $targets = Schema::hasTable('kpi_targets')
            ? DB::table('kpi_targets')->where('year', $year)->pluck('target', 'kpi_key')
            : collect();
        $manual = Schema::hasTable('kpi_manual_values')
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
                'name' => $def['name'],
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
    }

    /**
     * Structured Monthly Report payload matching the Cabin Maintenance KPI presentation
     * (8 PIC sections, Q1-Q4 & selected month achievement, HITS/MISSES summary, AOC & Station breakdowns).
     *
     * @param  array<int, string>|null  $stations
     * @return array<string, mixed>
     */
    public function buildMonthlyReport(int $year, int $month, ?array $stations = null, ?array $sections = null): array
    {
        $sections ??= array_keys(KpiDefinition::sectionsMap());
        $scorecard = $this->build($year, $sections, $stations, uptoMonth: $month);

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
                $st = $kpi['months'][$month]['status'] ?? null;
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

        $from = Carbon::create($year, $month, 1)->toDateString();
        $to = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        // Station WO & NSRDI closure breakdown
        $stationBreakdown = [];
        if (Schema::hasTable('wo_logs') && Schema::hasTable('nsrdi_logs')) {
            $woRows = DB::table('wo_logs')
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to)
                ->when($stations !== null, fn ($q) => $q->whereIn(DB::raw("UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), '')))"), $stations))
                ->selectRaw("UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), ''))) as sta, COUNT(DISTINCT wo_number) as total, COUNT(DISTINCT CASE WHEN LOWER(status) = 'closed' THEN wo_number END) as closed")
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
                ->whereDate('plan_date', '>=', $from)
                ->whereDate('plan_date', '<=', $to)
                ->when($stations !== null, fn ($q) => $q->whereIn(DB::raw("UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), '')))"), $stations))
                ->selectRaw("UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), ''))) as sta, COUNT(DISTINCT nsrdi_number) as total, COUNT(DISTINCT CASE WHEN LOWER(status) = 'closed' THEN nsrdi_number END) as closed")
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
        if (Schema::hasTable('ppo_schedules')) {
            $ppoAocs = DB::table('ppo_schedules')
                ->whereDate('plan_date', '>=', $from)
                ->whereDate('plan_date', '<=', $to)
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
            'month_label' => Carbon::create($year, $month, 1)->translatedFormat('F Y'),
            'quarter' => 'Q'.(int) ceil($month / 3),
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
        ];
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

    private function compute(string $source, int $year, int $month, ?array $stations): ?float
    {
        $from = Carbon::create($year, $month, 1)->toDateString();
        $to = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
        $within = fn ($q, string $col) => $q->whereDate($col, '>=', $from)->whereDate($col, '<=', $to);
        $logStation = "UPPER(COALESCE(NULLIF(TRIM(act_station), ''), NULLIF(TRIM(plan_station), '')))";
        $scope = fn ($q, string $expr) => $stations === null ? $q : $q->whereIn(DB::raw($expr), $stations);
        $closed = "LOWER(status) = 'closed'";

        $closedDocs = fn (string $table, string $dateCol, string $docCol, ?callable $extra = null) => Schema::hasTable($table)
            ? (float) $scope($within(DB::table($table), $dateCol)->whereRaw($closed)->when($extra, $extra), $logStation)->distinct()->count($docCol)
            : null;

        $rate = function (string $table, string $dateCol, string $docCol) use ($within, $scope, $logStation, $closed): ?float {
            if (! Schema::hasTable($table)) {
                return null;
            }
            $base = $scope($within(DB::table($table), $dateCol), $logStation);
            $all = (clone $base)->distinct()->count($docCol);

            return $all ? round((clone $base)->whereRaw($closed)->distinct()->count($docCol) / $all * 100, 1) : null;
        };

        return match ($source) {
            'wo_closed' => $closedDocs('wo_logs', 'date', 'wo_number'),
            'dmi_closed' => $closedDocs('dmi_logs', 'date', 'dmi_number'),
            'nsrdi_closed' => $closedDocs('nsrdi_logs', 'plan_date', 'nsrdi_number'),
            'wo_rate' => $rate('wo_logs', 'date', 'wo_number'),
            'nsrdi_rate' => $rate('nsrdi_logs', 'plan_date', 'nsrdi_number'),
            'ict_closed' => Schema::hasTable('ict_findings')
                ? (float) $within(DB::table('ict_findings'), 'date')->whereRaw($closed)->count()
                : null,
            'dbi_aircraft' => Schema::hasTable('cml_logs')
                ? (float) $scope($within(DB::table('cml_logs')->where('kind', 'DBI'), 'date'), 'UPPER(station)')
                    ->distinct()->count('aircraft_registration')
                : null,
            'general_cleaning' => Schema::hasTable('aircraft_cleanings')
                ? (float) $scope($within(DB::table('aircraft_cleanings')->whereIn('type', ['General', 'GCI', 'GCE']), 'date'), 'UPPER(station)')->count()
                : null,
            'dci_dce_rate' => (function () use ($within, $scope, $closed): ?float {
                if (! Schema::hasTable('aircraft_cleanings')) {
                    return null;
                }
                $q = $scope($within(DB::table('aircraft_cleanings')->whereIn('type', ['DCI', 'DCE']), 'date'), 'UPPER(station)');
                $all = (clone $q)->count();

                return $all ? round((clone $q)->whereRaw($closed)->count() / $all * 100, 1) : null;
            })(),
            'mandatory_training' => Schema::hasTable('employee_trainings')
                ? (float) $scope(DB::table('employee_trainings')
                    ->where(fn ($q) => $q->where('course_name', 'like', '%SAFETY MANAGEMENT%')->orWhere('course_name', 'like', '%HUMAN FACTOR%'))
                    ->whereRaw('COALESCE(last_recurrent_date, course_date) >= ? AND COALESCE(last_recurrent_date, course_date) <= ?', [$from, $to.' 23:59:59']), 'UPPER(station)')
                    ->count()
                : null,
            'type_rating_training' => Schema::hasTable('employee_trainings')
                ? (float) $scope(DB::table('employee_trainings')
                    ->where(fn ($q) => $q->where('course_name', 'like', '%TYPE RATING%')->orWhere('course_name', 'like', '%LEVEL II%')->orWhere('course_name', 'like', '%CABIN MAINT%'))
                    ->whereRaw('COALESCE(last_recurrent_date, course_date) >= ? AND COALESCE(last_recurrent_date, course_date) <= ?', [$from, $to.' 23:59:59']), 'UPPER(station)')
                    ->count()
                : null,
            'document_accuracy' => (function () use ($within, $scope): ?float {
                if (! Schema::hasTable('document_accuracy')) {
                    return null;
                }
                $r = $scope($within(DB::table('document_accuracy'), 'work_date'), 'UPPER(station)')
                    ->selectRaw('SUM(cml_reported + nsrdi_reported) reported, SUM(cml_missed + nsrdi_missed) missed')->first();
                $reported = (int) ($r->reported ?? 0);

                return $reported ? round(($reported - (int) $r->missed) / $reported * 100, 1) : null;
            })(),
            'manpower_utilization' => $stations === null
                ? $this->manHours->summary(ReportPeriod::month(Carbon::create($year, $month, 1)))['utilisation']
                : null,
            'routine_surveillance' => (function () use ($within, $scope): ?float {
                if (! Schema::hasTable('acsc_inspections')) {
                    return null;
                }
                $dateCol = Schema::hasColumn('acsc_inspections', 'date') ? 'date' : 'inspection_date';
                $staExpr = Schema::hasColumn('acsc_inspections', 'station')
                    ? 'UPPER(station)'
                    : (Schema::hasColumn('acsc_inspections', 'sta_sector') ? 'UPPER(sta_sector)' : null);
                $q = $within(DB::table('acsc_inspections'), $dateCol);

                return (float) ($staExpr ? $scope($q, $staExpr)->count() : $q->count());
            })(),
            'aircraft_healthy' => (function () use ($within, $scope): ?float {
                if (! Schema::hasTable('aircraft_cleanings')) {
                    return null;
                }
                $cnt = $scope($within(DB::table('aircraft_cleanings')->where('type', 'Healthy'), 'date'), 'UPPER(station)')
                    ->distinct()->count('aircraft_registration');

                return $cnt > 0 ? (float) $cnt : null;
            })(),
            'nsrdi_pn_investigate' => Schema::hasTable('pn_investigations')
                ? (float) $within(DB::table('pn_investigations'), 'created_at')->count()
                : null,
            'daily_check_rectification' => (function () use ($within, $scope): ?float {
                if (! Schema::hasTable('transit_checks')) {
                    return null;
                }
                $q = $scope($within(DB::table('transit_checks'), 'check_date'), 'UPPER(station)');
                $all = (clone $q)->count();

                return $all > 0 ? round((clone $q)->whereRaw("LOWER(status) IN ('closed','completed','ok','done')")->count() / $all * 100, 1) : null;
            })(),
            'daily_briefing' => (function () use ($within, $scope): ?float {
                if (! Schema::hasTable('compliance_entries')) {
                    return null;
                }
                $q = $scope($within(DB::table('compliance_entries'), 'date'), 'UPPER(station)');
                $all = (clone $q)->count();

                return $all > 0 ? round((clone $q)->whereNotNull('url_brf')->where('url_brf', '!=', '')->count() / $all * 100, 1) : null;
            })(),
            'daily_5r_checklist' => Schema::hasTable('compliance_entries')
                ? (float) $scope($within(DB::table('compliance_entries')->whereNotNull('url_5r')->where('url_5r', '!=', ''), 'date'), 'UPPER(station)')->count()
                : null,
            'aiec_5r_briefing' => Schema::hasTable('compliance_entries')
                ? (float) $scope($within(DB::table('compliance_entries')->where('division', 'AIEC')->whereNotNull('url_5r')->where('url_5r', '!=', ''), 'date'), 'UPPER(station)')->count()
                : null,
            'ppo_closing' => (function () use ($within, $scope): ?float {
                if (! Schema::hasTable('ppo_schedules')) {
                    return null;
                }
                $cnt = $scope($within(DB::table('ppo_schedules')->whereRaw("UPPER(status) = 'COMPLETED'"), 'plan_date'), 'UPPER(station)')->count();

                return $cnt > 0 ? (float) $cnt : null;
            })(),
            'cowling_repainting_id' => Schema::hasTable('ppo_schedules')
                ? (float) $scope($within(DB::table('ppo_schedules')
                    ->whereRaw("UPPER(status) = 'COMPLETED'")
                    ->where('component_area', 'like', '%Cowling%')
                    ->where(fn ($q) => $q->whereRaw("UPPER(operator) LIKE '%ID%'")->orWhereRaw("UPPER(operator) LIKE '%BATIK%'")), 'plan_date'), 'UPPER(station)')->count()
                : null,
            'cowling_repainting_jt' => Schema::hasTable('ppo_schedules')
                ? (float) $scope($within(DB::table('ppo_schedules')
                    ->whereRaw("UPPER(status) = 'COMPLETED'")
                    ->where('component_area', 'like', '%Cowling%')
                    ->where(fn ($q) => $q->whereRaw("UPPER(operator) LIKE '%JT%'")->orWhereRaw("UPPER(operator) LIKE '%LION%'")), 'plan_date'), 'UPPER(station)')->count()
                : null,
            'batik_lgt_improvement' => (function () use ($within, $scope): ?float {
                if (! Schema::hasTable('lgt_records')) {
                    return null;
                }
                $q = $scope($within(DB::table('lgt_records'), 'date'), 'UPPER(station)');
                $all = (clone $q)->count();

                return $all > 0 ? round((clone $q)->whereRaw("LOWER(status) IN ('closed','completed','conducted','cancel','cancelled')")->count() / $all * 100, 1) : null;
            })(),
            default => null,
        };
    }
}
