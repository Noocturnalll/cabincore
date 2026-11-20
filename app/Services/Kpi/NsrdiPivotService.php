<?php

namespace App\Services\Kpi;

use App\Models\Aoc;
use App\Models\AocStationCapacity;
use App\Models\MasterEntry;
use App\Services\Audit\AocResolver;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * The Thursday-meeting pivot of the resume workbook ("NSRDI IU - ACT PER STA CBM", "NSRDIL AOC - CBM"):
 * for each DJA day of a week, how many NSRDI were DEPLOYED to a station and how many of them ended CLOSED,
 * per AOC, station and defer type (CBM / PAINTING), against the target per day kept in Data Master.
 *
 * Includes both DJA and Unplanned records, evaluated against daily capacity targets.
 */
class NsrdiPivotService
{
    public const CATEGORIES = ['CBM', 'PAINTING'];

    /** Exact 18 stations and workbook order; records outside these 18 stations are excluded. */
    public const STATION_ORDER = [
        'CGK', 'HLP', 'SUB', 'KNO', 'UPG', 'MDC', 'BPN', 'AMQ', 'SRG',
        'PLM', 'DPS', 'KOE', 'LOP', 'SOC', 'PDG', 'BTH', 'YIA', 'PKU',
    ];

    /** Core AOCs included in standard NSRDI / WO / DMI capacity & production targets. */
    public const CORE_AOCS = ['JT', 'ID', 'IU', 'IW'];

    /** Standard daily closed NSRDI targets per AOC (total = 55). */
    public const DEFAULT_AOC_DAILY_TARGETS = [
        'JT' => 10,
        'ID' => 15,
        'IU' => 18,
        'IW' => 12,
    ];

    /**
     * Only the 18 standard operational stations (narrowed by $stations when user scope is station-restricted).
     *
     * @param  array<int, string>|null  $stations
     * @return array<int, string>
     */
    public static function masterStations(?array $stations = null): array
    {
        if ($stations === null) {
            return self::STATION_ORDER;
        }

        $allowed = array_map(fn ($s) => strtoupper(trim((string) $s)), $stations);

        return array_values(array_filter(
            self::STATION_ORDER,
            fn ($sta) => in_array($sta, $allowed, true)
        ));
    }

    /**
     * Resolve per-station daily NSRDI closed targets across the core AOCs (JT, ID, IU, IW),
     * strictly bounded to the 18 standard stations (and narrowed by $stations when provided).
     *
     * @param  array<int, string>|null  $stations
     * @return array<string, int>
     */
    public static function stationDailyTargets(?array $stations = null): array
    {
        $allowedStations = self::masterStations($stations);
        if ($allowedStations === []) {
            return [];
        }

        $masterByAoc = [];
        MasterEntry::where('type', 'kpi_target')
            ->where('is_active', true)
            ->get()
            ->each(function (MasterEntry $entry) use (&$masterByAoc, $allowedStations): void {
                $aoc = strtoupper(trim((string) ($entry->attrs['aoc'] ?? '')));
                $sta = strtoupper(trim((string) ($entry->attrs['station'] ?? '')));
                if (! in_array($aoc, self::CORE_AOCS, true) || ! in_array($sta, $allowedStations, true)) {
                    return;
                }
                $masterByAoc[$aoc][$sta] = (int) round((float) ($entry->attrs['target'] ?? 0));
            });

        $capByAoc = [];
        AocStationCapacity::where('doc_type', 'NSRDI')
            ->whereIn('aoc', self::CORE_AOCS)
            ->whereIn('station', $allowedStations)
            ->get(['aoc', 'station', 'per_day'])
            ->each(function (AocStationCapacity $cap) use (&$capByAoc): void {
                $aoc = strtoupper(trim((string) $cap->aoc));
                $sta = strtoupper(trim((string) $cap->station));
                $capByAoc[$aoc][$sta] = (int) $cap->per_day;
            });

        $perStation = array_fill_keys($allowedStations, 0);
        foreach (self::CORE_AOCS as $aoc) {
            $source = isset($masterByAoc[$aoc]) ? $masterByAoc[$aoc] : ($capByAoc[$aoc] ?? []);
            foreach ($allowedStations as $sta) {
                $perStation[$sta] += (int) ($source[$sta] ?? 0);
            }
        }

        return $perStation;
    }

    /**
     * Compute the daily group NSRDI closed target (55 when unscoped).
     *
     * @param  array<int, string>|null  $stations
     */
    public static function dailyGroupTarget(?array $stations = null): int
    {
        $allowedStations = self::masterStations($stations);
        if ($allowedStations === []) {
            return 0;
        }

        $stationSum = (int) array_sum(self::stationDailyTargets($allowedStations));
        if ($stationSum > 0) {
            return $stationSum;
        }

        if ($stations === null) {
            return array_sum(self::DEFAULT_AOC_DAILY_TARGETS);
        }

        return 0;
    }

    /** First day of the pivot week that contains $date (Friday by default: DJA of 2 Oct runs through 8 Oct). */
    public static function weekStart(CarbonInterface $date): Carbon
    {
        $d = Carbon::instance($date)->startOfDay();
        $offset = ($d->dayOfWeek - (int) config('kpi.nsrdi_week_starts_on', 5) + 7) % 7;

        return $d->subDays($offset);
    }

    /**
     * @param  array<int, string>|null  $stations  null = all stations
     * @return array{days: array<int, string>, pending: array<int, bool>, aocs: array<string, array>, overview: array, wo_overview: array, dmi_overview: array}
     */
    public function build(CarbonInterface $weekStart, ?array $stations = null): array
    {
        $start = Carbon::instance($weekStart)->startOfDay();
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[] = $start->copy()->addDays($i)->toDateString();
        }
        // a day that has not finished yet shows pending flag
        $pending = array_map(fn ($d) => $d >= now()->toDateString(), $days);

        // DJA + Unplanned NSRDI records (Reason IRR is excluded from performance count)
        $dateExpr = 'COALESCE(d.date, DATE(n.plan_date), DATE(n.report_date), DATE(n.created_at))';
        $rows = DB::table('nsrdi_logs as n')
            ->leftJoin('daily_job_assignments as d', 'd.id', '=', 'n.dja_id')
            ->whereBetween(DB::raw($dateExpr), [$days[0], $days[6]])
            ->where(function ($q) {
                $q->whereNull('n.hold_reason_category')
                    ->orWhereRaw("UPPER(TRIM(n.hold_reason_category)) <> 'IRR'");
            })
            ->where(function ($q) {
                $q->whereNull('n.code_open')
                    ->orWhereRaw("UPPER(TRIM(n.code_open)) <> 'IRR'");
            })
            ->select(
                DB::raw("{$dateExpr} as dja_date"),
                'n.aircraft_registration',
                'n.aoc',
                'n.category',
                'n.status',
                DB::raw('COALESCE(NULLIF(TRIM(n.act_station), ""), NULLIF(TRIM(n.plan_station), ""), NULLIF(TRIM(d.station), "")) as station')
            )
            ->get();

        $allowedStations = self::masterStations($stations);

        $resolver = app(AocResolver::class);
        $cells = [];   // aoc => station => category => day index => [deploy, closed]
        foreach ($rows as $r) {
            $station = strtoupper(trim((string) $r->station));
            if ($station === '' || ! in_array($station, $allowedStations, true)) {
                continue;
            }
            $aoc = $this->aocCode($resolver, $r->aircraft_registration, $r->aoc);
            if (! $aoc) {
                continue;
            }
            $cat = strtoupper((string) $r->category) === 'PAINTING' ? 'PAINTING' : 'CBM';
            $day = array_search(substr((string) $r->dja_date, 0, 10), $days, true);
            if ($day === false) {
                continue;
            }
            $cells[$aoc][$station][$cat][$day][0] = ($cells[$aoc][$station][$cat][$day][0] ?? 0) + 1;
            $cells[$aoc][$station][$cat][$day][1] = ($cells[$aoc][$station][$cat][$day][1] ?? 0) + (strcasecmp((string) $r->status, 'Closed') === 0 ? 1 : 0);
        }

        $targets = MasterEntry::where('type', 'kpi_target')->where('is_active', true)->get()
            ->groupBy(fn ($e) => strtoupper($e->attrs['aoc'] ?? ''))
            ->map(fn ($g) => $g->mapWithKeys(fn ($e) => [strtoupper(trim((string) ($e->attrs['station'] ?? ''))) => (float) ($e->attrs['target'] ?? 0)]));

        $coreAocKeys = ['JT', 'ID', 'IU', 'IW'];
        $rawAocs = Aoc::whereIn('code', $coreAocKeys)->pluck('name', 'code')->all();
        $aocCodes = collect($coreAocKeys)
            ->mapWithKeys(fn ($code) => [$code => $rawAocs[$code] ?? match ($code) {
                'JT' => 'Lion Air',
                'ID' => 'Batik Air',
                'IU' => 'Super Air Jet',
                'IW' => 'Wings Air',
                default => $code,
            }]);

        $out = [];
        foreach ($aocCodes as $code => $name) {
            $cap = ($targets[$code] ?? collect())->filter(fn ($v, $sta) => in_array($sta, $allowedStations, true));

            $rowsOut = [];
            foreach ($allowedStations as $station) {
                $cats = [];
                foreach (self::CATEGORIES as $cat) {
                    $perDay = [];
                    for ($i = 0; $i < 7; $i++) {
                        $perDay[$i] = $cells[$code][$station][$cat][$i] ?? [0, 0];
                    }
                    $deploy = array_sum(array_column($perDay, 0));
                    if ($cat === 'PAINTING' && $deploy === 0) {
                        continue;   // a painting row only exists where painting was deployed
                    }
                    $cats[$cat] = ['days' => $perDay, 'deploy' => $deploy, 'closed' => array_sum(array_column($perDay, 1))];
                }
                $rowsOut[$station] = ['capacity' => (float) ($cap[$station] ?? 0), 'categories' => $cats];
            }

            $dailyCapacity = (float) array_sum(array_column($rowsOut, 'capacity'));

            $out[$code] = [
                'name' => $name,
                'stations' => $rowsOut,
                'capacity' => $dailyCapacity,
                'weekly_capacity' => $dailyCapacity * 7,
                'totals' => $this->totals($rowsOut, null),
                'totals_by_category' => [
                    'CBM' => $this->totals($rowsOut, 'CBM'),
                    'PAINTING' => $this->totals($rowsOut, 'PAINTING'),
                ],
            ];
        }

        $overview = ['days' => array_fill(0, 7, [0, 0]), 'deploy' => 0, 'closed' => 0, 'capacity' => 0.0, 'weekly_capacity' => 0.0];
        foreach ($out as $a) {
            $overview['capacity'] += $a['capacity'];
            $overview['weekly_capacity'] += ($a['weekly_capacity'] ?? ($a['capacity'] * 7));
            foreach ($a['totals']['days'] as $i => [$d, $c]) {
                $overview['days'][$i][0] += $d;
                $overview['days'][$i][1] += $c;
            }
            $overview['deploy'] += $a['totals']['deploy'];
            $overview['closed'] += $a['totals']['closed'];
        }

        $woOverview = $this->buildWoOverview($days, $stations, $aocCodes->toArray(), $resolver, $allowedStations);
        $dmiOverview = $this->buildDmiOverview($days, $stations, $aocCodes->toArray(), $resolver, $allowedStations);

        return [
            'days' => $days,
            'pending' => $pending,
            'aocs' => $out,
            'overview' => $overview,
            'wo_overview' => $woOverview,
            'dmi_overview' => $dmiOverview,
        ];
    }

    /**
     * @param  array<int, string>  $masterStations
     */
    public function buildWoOverview(array $days, ?array $stations, array $aocCodes, AocResolver $resolver, array $masterStations = []): array
    {
        $dateExpr = 'COALESCE(d.date, DATE(w.date), DATE(w.plan_date), DATE(w.created_at))';
        $rows = DB::table('wo_logs as w')
            ->leftJoin('daily_job_assignments as d', 'd.id', '=', 'w.dja_id')
            ->whereBetween(DB::raw($dateExpr), [$days[0], $days[6]])
            ->where(function ($q) {
                $q->whereNull('w.hold_reason_category')
                    ->orWhereRaw("UPPER(TRIM(w.hold_reason_category)) <> 'IRR'");
            })
            ->where(function ($q) {
                $q->whereNull('w.code_open')
                    ->orWhereRaw("UPPER(TRIM(w.code_open)) <> 'IRR'");
            })
            ->select(
                DB::raw("{$dateExpr} as wo_date"),
                'w.aircraft_registration',
                'w.operator',
                'w.wo_category',
                'w.status',
                DB::raw('COALESCE(NULLIF(TRIM(w.act_station), ""), NULLIF(TRIM(w.plan_station), ""), NULLIF(TRIM(d.station), "")) as station')
            )
            ->get();

        return $this->aggregateStreamOverview($rows, 'wo_date', 'operator', 'wo_category', $days, $stations, $aocCodes, $resolver, 'WO', $masterStations);
    }

    /**
     * @param  array<int, string>  $masterStations
     */
    public function buildDmiOverview(array $days, ?array $stations, array $aocCodes, AocResolver $resolver, array $masterStations = []): array
    {
        $dateExpr = 'COALESCE(d.date, DATE(m.date), DATE(m.plan_date), DATE(m.created_at))';
        $rows = DB::table('dmi_logs as m')
            ->leftJoin('daily_job_assignments as d', 'd.id', '=', 'm.dja_id')
            ->whereBetween(DB::raw($dateExpr), [$days[0], $days[6]])
            ->where(function ($q) {
                $q->whereNull('m.hold_reason_category')
                    ->orWhereRaw("UPPER(TRIM(m.hold_reason_category)) <> 'IRR'");
            })
            ->select(
                DB::raw("{$dateExpr} as dmi_date"),
                'm.aircraft_registration',
                DB::raw('COALESCE(NULLIF(m.aoc, ""), NULLIF(m.operator, "")) as aoc_val'),
                DB::raw('COALESCE(NULLIF(m.defer_type, ""), NULLIF(m.category, "")) as defer_val'),
                'm.status',
                DB::raw('COALESCE(NULLIF(TRIM(m.act_station), ""), NULLIF(TRIM(m.plan_station), ""), NULLIF(TRIM(d.station), "")) as station')
            )
            ->get();

        return $this->aggregateStreamOverview($rows, 'dmi_date', 'aoc_val', 'defer_val', $days, $stations, $aocCodes, $resolver, 'DMI', $masterStations);
    }

    /**
     * @param  array<int, string>  $masterStations
     */
    private function aggregateStreamOverview($rows, string $dateCol, string $aocCol, string $catCol, array $days, ?array $stations, array $aocCodes, AocResolver $resolver, string $doc = 'WO', array $masterStations = []): array
    {
        $allowedStations = $masterStations !== []
            ? array_values(array_filter(self::masterStations($stations), fn ($sta) => in_array($sta, $masterStations, true)))
            : self::masterStations($stations);

        $capacity = AocStationCapacity::where('doc_type', $doc)->get(['aoc', 'station', 'per_day'])
            ->groupBy(fn ($c) => strtoupper($c->aoc))
            ->map(fn ($g) => $g->mapWithKeys(fn ($c) => [strtoupper(trim((string) $c->station)) => (float) $c->per_day])->all())->all();

        $cells = []; // aoc => station => cat => dayIndex => [deploy, closed]
        $aocCells = []; // aoc => cat => dayIndex => [deploy, closed]

        foreach ($rows as $r) {
            $station = strtoupper(trim((string) $r->station));
            if ($station === '' || ! in_array($station, $allowedStations, true)) {
                continue;
            }
            $aoc = $this->aocCode($resolver, $r->aircraft_registration, $r->{$aocCol} ?? null);
            if (! $aoc || ! in_array($aoc, ['JT', 'ID', 'IU', 'IW'], true)) {
                continue;
            }
            $cat = strtoupper((string) ($r->{$catCol} ?? '')) === 'PAINTING' ? 'PAINTING' : 'CBM';
            $day = array_search(substr((string) $r->{$dateCol}, 0, 10), $days, true);
            if ($day === false) {
                continue;
            }

            $isClosed = (strcasecmp((string) $r->status, 'Closed') === 0);

            // Per Station
            $cells[$aoc][$station][$cat][$day][0] = ($cells[$aoc][$station][$cat][$day][0] ?? 0) + 1;
            $cells[$aoc][$station][$cat][$day][1] = ($cells[$aoc][$station][$cat][$day][1] ?? 0) + ($isClosed ? 1 : 0);

            // Per AOC Overview
            $aocCells[$aoc][$cat][$day][0] = ($aocCells[$aoc][$cat][$day][0] ?? 0) + 1;
            $aocCells[$aoc][$cat][$day][1] = ($aocCells[$aoc][$cat][$day][1] ?? 0) + ($isClosed ? 1 : 0);
        }

        $aocs = [];
        $grandDays = array_fill(0, 7, [0, 0]);
        $grandDeploy = 0;
        $grandClosed = 0;
        $grandCapacity = 0.0;

        foreach ($aocCodes as $code => $name) {
            // 1. Build Station rows for this AOC (strictly the 18 standard stations in workbook order)
            $stationRows = [];
            foreach ($allowedStations as $station) {
                $cats = [];
                foreach (self::CATEGORIES as $cat) {
                    $perDay = [];
                    for ($i = 0; $i < 7; $i++) {
                        $perDay[$i] = $cells[$code][$station][$cat][$i] ?? [0, 0];
                    }
                    $dep = array_sum(array_column($perDay, 0));
                    $clo = array_sum(array_column($perDay, 1));
                    if ($cat === 'PAINTING' && $dep === 0) {
                        continue;
                    }
                    $cats[$cat] = ['days' => $perDay, 'deploy' => $dep, 'closed' => $clo];
                }
                $stationRows[$station] = [
                    'capacity' => (float) ($capacity[$code][$station] ?? 0),
                    'categories' => $cats,
                    'deploy' => array_sum(array_column($cats, 'deploy')),
                    'closed' => array_sum(array_column($cats, 'closed')),
                ];
            }

            // 2. Build AOC Overview categories
            $aocCats = [];
            $aocDays = array_fill(0, 7, [0, 0]);
            $aocDeploy = 0;
            $aocClosed = 0;

            foreach (self::CATEGORIES as $cat) {
                $perDay = [];
                for ($i = 0; $i < 7; $i++) {
                    $pair = $aocCells[$code][$cat][$i] ?? [0, 0];
                    $perDay[$i] = $pair;
                    $aocDays[$i][0] += $pair[0];
                    $aocDays[$i][1] += $pair[1];
                    $grandDays[$i][0] += $pair[0];
                    $grandDays[$i][1] += $pair[1];
                }
                $dep = array_sum(array_column($perDay, 0));
                $clo = array_sum(array_column($perDay, 1));
                if ($cat === 'PAINTING' && $dep === 0) {
                    continue;
                }
                $aocCats[$cat] = ['days' => $perDay, 'deploy' => $dep, 'closed' => $clo];
                $aocDeploy += $dep;
                $aocClosed += $clo;
                $grandDeploy += $dep;
                $grandClosed += $clo;
            }

            $dailyCap = (float) array_sum(array_column($stationRows, 'capacity'));
            $grandCapacity += $dailyCap;

            $aocs[$code] = [
                'name' => $name,
                'capacity' => $dailyCap,
                'weekly_capacity' => $dailyCap * 7,
                'stations' => $stationRows,
                'categories' => $aocCats,
                'totals' => ['days' => $aocDays, 'deploy' => $aocDeploy, 'closed' => $aocClosed],
            ];
        }

        return [
            'aocs' => $aocs,
            'totals' => [
                'days' => $grandDays,
                'deploy' => $grandDeploy,
                'closed' => $grandClosed,
                'capacity' => $grandCapacity,
                'weekly_capacity' => $grandCapacity * 7,
            ],
        ];
    }

    private function aocCode(AocResolver $resolver, ?string $registration, ?string $aocText): ?string
    {
        $resolved = $resolver->resolve($registration, $aocText)?->code;
        if ($resolved !== null) {
            return $resolved;
        }

        $fallback = strtoupper(trim((string) $aocText));

        return in_array($fallback, ['JT', 'ID', 'IU', 'IW'], true) ? $fallback : null;
    }

    /** @param  array<string, array>  $rows */
    private function totals(array $rows, ?string $category): array
    {
        $days = array_fill(0, 7, [0, 0]);
        foreach ($rows as $row) {
            foreach ($row['categories'] as $cat => $data) {
                if ($category !== null && $cat !== $category) {
                    continue;
                }
                foreach ($data['days'] as $i => [$d, $c]) {
                    $days[$i][0] += $d;
                    $days[$i][1] += $c;
                }
            }
        }

        return ['days' => $days, 'deploy' => array_sum(array_column($days, 0)), 'closed' => array_sum(array_column($days, 1))];
    }
}
