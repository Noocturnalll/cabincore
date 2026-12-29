<?php

namespace App\Services\Kpi;

use App\Support\CmlKind;
use App\Support\TaskStation;
use Illuminate\Support\Facades\DB;

/**
 * Extra pivots over WO / DMI / NSRDI / CML for one period: by work group, by operator (AOC), aging of what is still
 * open, the reasons behind open work, planned vs unplanned per station, and man hours (CML / DBI, the KPI basis).
 * Everything follows the station scope of the user, like the operational pivot.
 */
class OperationalInsights
{
    /** key => [label, table, date column, work group column, operator column] */
    private const SOURCES = [
        'wo' => ['WO', 'wo_logs', 'date', 'work_group', 'operator'],
        'dmi' => ['DMI', 'dmi_logs', 'date', 'work_group', 'aoc'],
        'nsrdi' => ['NSRDI', 'nsrdi_logs', 'plan_date', 'work_group', 'aoc'],
    ];

    private const AGING = ['0-3 hari' => [0, 3], '4-7 hari' => [4, 7], '8-14 hari' => [8, 14], '>14 hari' => [15, 100000]];

    /**
     * @param  array<int, string>|null  $stations
     * @return array<string, mixed>
     */
    public function build(ReportPeriod $period, ?array $stations = null): array
    {
        $from = $period->from->toDateString();
        $to = $period->to->toDateString();
        $sta = TaskStation::unplannedSql();
        $normalizedStations = $stations !== null
            ? array_values(array_unique(array_filter(array_map(
                static fn ($s): string => strtoupper(trim((string) $s)),
                $stations
            ))))
            : null;
        $scoped = static function ($q) use ($normalizedStations, $sta) {
            if ($normalizedStations === null) {
                return $q;
            }
            if ($normalizedStations === []) {
                return $q->whereRaw('1 = 0');
            }

            return $q->whereIn(DB::raw($sta), $normalizedStations);
        };
        $closed = "LOWER(status) = 'closed'";

        $d3 = today()->subDays(3)->toDateString();
        $d7 = today()->subDays(7)->toDateString();
        $d14 = today()->subDays(14)->toDateString();

        $byWg = $byAoc = $aging = $reasons = [];
        $planned = [];
        foreach (array_keys(self::AGING) as $name) {
            $aging[$name] = [];
        }

        foreach (self::SOURCES as $key => [$label, $table, $dateCol, $wgCol, $opCol]) {
            $dateExpr = $key === 'nsrdi' ? "COALESCE({$table}.plan_date, {$table}.report_date)" : "{$table}.{$dateCol}";
            $qualifiedSta = TaskStation::unplannedSql($table);
            $scopedTable = static function ($q) use ($normalizedStations, $qualifiedSta, $table) {
                $q->leftJoin('daily_job_assignments as _dja', '_dja.id', '=', "{$table}.dja_id")
                    ->where(fn ($w) => $w->whereNull("{$table}.dja_id")->orWhereNull('_dja.deleted_at'));
                if ($normalizedStations === null) {
                    return $q;
                }
                if ($normalizedStations === []) {
                    return $q->whereRaw('1 = 0');
                }

                return $q->whereIn(DB::raw($qualifiedSta), $normalizedStations);
            };
            $periodQuery = fn () => $scopedTable(DB::table($table)->whereRaw("DATE({$dateExpr}) >= ? AND DATE({$dateExpr}) <= ?", [$from, $to]));

            foreach ([$wgCol => &$byWg, $opCol => &$byAoc] as $col => &$bucket) {
                $rows = $periodQuery()->selectRaw("COALESCE(NULLIF(TRIM({$table}.{$col}), ''), 'Kosong') as k, COUNT(*) as total, SUM(CASE WHEN LOWER({$table}.status) = 'closed' THEN 1 ELSE 0 END) as done")
                    ->groupBy('k')->get();
                foreach ($rows as $r) {
                    $bucket[$r->k][$key] = ['total' => (int) $r->total, 'closed' => (int) $r->done];
                }
            }
            unset($bucket);

            // still open now (not limited to the period): how old, and why (SQL conditional aggregation)
            $open = $scopedTable(DB::table($table)->whereRaw("NOT (LOWER({$table}.status) = 'closed')"));
            $ageAgg = (clone $open)
                ->whereRaw("{$dateExpr} IS NOT NULL")
                ->selectRaw("
                    SUM(CASE WHEN DATE({$dateExpr}) >= ? THEN 1 ELSE 0 END) as b0_3,
                    SUM(CASE WHEN DATE({$dateExpr}) < ? AND DATE({$dateExpr}) >= ? THEN 1 ELSE 0 END) as b4_7,
                    SUM(CASE WHEN DATE({$dateExpr}) < ? AND DATE({$dateExpr}) >= ? THEN 1 ELSE 0 END) as b8_14,
                    SUM(CASE WHEN DATE({$dateExpr}) < ? THEN 1 ELSE 0 END) as b15_plus
                ", [$d3, $d3, $d7, $d7, $d14, $d14])
                ->first();

            $aging['0-3 hari'][$key] = (int) ($ageAgg->b0_3 ?? 0);
            $aging['4-7 hari'][$key] = (int) ($ageAgg->b4_7 ?? 0);
            $aging['8-14 hari'][$key] = (int) ($ageAgg->b8_14 ?? 0);
            $aging['>14 hari'][$key] = (int) ($ageAgg->b15_plus ?? 0);

            foreach ((clone $open)->selectRaw("COALESCE(NULLIF(TRIM({$table}.hold_reason_category), ''), 'Belum Ada Code') as k, COUNT(*) as n")->groupBy('k')->get() as $r) {
                $reasons[$r->k] = ($reasons[$r->k] ?? 0) + (int) $r->n;
            }

            // planned vs unplanned per station
            foreach ($periodQuery()->selectRaw("COALESCE(NULLIF({$qualifiedSta}, ''), 'Tanpa Station') as s, SUM(CASE WHEN {$table}.dja_id IS NULL THEN 0 ELSE 1 END) as p, SUM(CASE WHEN {$table}.dja_id IS NULL THEN 1 ELSE 0 END) as u")->groupBy('s')->get() as $r) {
                $planned[$r->s]['planned'] = ($planned[$r->s]['planned'] ?? 0) + (int) $r->p;
                $planned[$r->s]['unplanned'] = ($planned[$r->s]['unplanned'] ?? 0) + (int) $r->u;
            }
        }

        arsort($reasons);

        // the planner-sheet columns of the WO: class, planner and PPC on duty
        $bySheet = [];
        foreach (['class_wo' => 'CLASS WO', 'planner' => 'PLANNER', 'ppc_onduty' => 'PPC ONDUTY'] as $col => $label) {
            $rows = $scoped(DB::table('wo_logs')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to))
                ->selectRaw("COALESCE(NULLIF(TRIM({$col}), ''), 'Kosong') as k, COUNT(*) as total, SUM(CASE WHEN {$closed} THEN 1 ELSE 0 END) as done")
                ->groupBy('k')->orderByDesc('total')->limit(15)->get();
            $bySheet[$label] = $rows->map(fn ($r) => ['name' => $r->k, 'total' => (int) $r->total, 'closed' => (int) $r->done])->all();
        }

        return [
            'byWg' => $this->rows($byWg),
            'byAoc' => $this->rows($byAoc),
            'aging' => $aging,
            'bySheet' => $bySheet,
            'reasons' => array_slice($reasons, 0, 10, true),
            'planned' => collect($planned)->sortByDesc(fn ($v) => $v['planned'] + $v['unplanned'])->all(),
            'manHours' => $this->manHours($from, $to, $normalizedStations),
        ];
    }

    /** CML and DBI: hours worked per station and per shift, the average per job, and how many jobs are timed. */
    private function manHours(string $from, string $to, ?array $stations): array
    {
        $base = static function () use ($from, $to, $stations) {
            $q = DB::table('cml_logs')
                ->where(fn ($w) => $w->whereNull('kind')->orWhere('kind', '!=', CmlKind::AFML))
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to);
            if ($stations !== null) {
                if ($stations === []) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn(DB::raw("UPPER(TRIM(COALESCE(station, '')))"), $stations);
                }
            }

            return $q;
        };

        $perStation = [];
        foreach (['CML' => CmlKind::CML_CALC_KINDS, 'DBI' => [CmlKind::DBI]] as $kind => $kinds) {
            foreach ($base()->whereIn('kind', $kinds)->selectRaw("COALESCE(NULLIF(TRIM(station), ''), 'Tanpa Station') as s, COUNT(*) as jobs, SUM(COALESCE(man_hour, 0)) as hrs, SUM(CASE WHEN man_hour > 0 THEN 1 ELSE 0 END) as timed")->groupBy('s')->get() as $r) {
                $perStation[$r->s][$kind] = ['jobs' => (int) $r->jobs, 'hours' => round((float) $r->hrs, 1), 'timed' => (int) $r->timed];
            }
        }

        $perShift = $base()->selectRaw("COALESCE(NULLIF(TRIM(shift), ''), 'Kosong') as s, COUNT(*) as jobs, SUM(COALESCE(man_hour, 0)) as hrs")
            ->groupBy('s')->get()->map(fn ($r) => ['shift' => $r->s, 'jobs' => (int) $r->jobs, 'hours' => round((float) $r->hrs, 1)])->all();

        $all = $base();
        $jobs = (clone $all)->count();
        $timed = (clone $all)->where('man_hour', '>', 0)->count();
        $hours = round((float) (clone $all)->sum('man_hour'), 1);

        return [
            'perStation' => $perStation,
            'perShift' => $perShift,
            'jobs' => $jobs,
            'timed' => $timed,
            'hours' => $hours,
            'avgPerJob' => $timed ? round($hours / $timed, 2) : null,
            'coverage' => $jobs ? round($timed / $jobs * 100, 1) : null,
        ];
    }

    private function rows(array $bucket): array
    {
        uasort($bucket, fn ($a, $b) => array_sum(array_column($b, 'total')) <=> array_sum(array_column($a, 'total')));

        return $bucket;
    }
}
