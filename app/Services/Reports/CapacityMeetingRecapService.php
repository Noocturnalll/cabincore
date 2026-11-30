<?php

namespace App\Services\Reports;

use App\Models\AiecStationCapacity;
use App\Models\Aircraft;
use App\Models\AircraftCleaning;
use App\Models\Aoc;
use App\Models\DcieDailyRemark;
use App\Models\NsrdiLog;
use App\Models\PaintingCapacityConfig;
use App\Models\PpoSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Builds the 3 meeting-ready recap & capacity matrices:
 * 1. PAINTING CAPACITY (7-day STA x AOC x QTY matrix)
 * 2. PLAN PPO & ACTUAL PPO (7-day AOC x Date aircraft registration matrix)
 * 3. DCIE REPORT (Daily AIEC station DCI / DCE / TOTAL / CAPACITY / ACHV DCIE / REMARKS + GRAND TOTAL)
 */
class CapacityMeetingRecapService
{
    /**
     * Build Gambar 1: PAINTING CAPACITY matrix (7 consecutive days from $weekStart).
     *
     * @return array{
     *     dates: array<int, array{date: string, label: string, is_future: bool}>,
     *     groups: array<int, array{
     *         station: string,
     *         shared_qty: bool,
     *         station_qty: int,
     *         rows: array<int, array{aoc: string, qty: int, counts: array<string, int|null>}>
     *     }>,
     *     week_label: string
     * }
     */
    public function paintingCapacityMatrix(Carbon $weekStart, ?string $stationFilter = null): array
    {
        $start = $weekStart->copy()->startOfDay();
        $end = $start->copy()->addDays(6);
        $todayStr = now()->toDateString();

        $dates = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $start->copy()->addDays($i);
            $dates[] = [
                'date' => $d->toDateString(),
                'label' => $d->format('d-M-y'),
                'is_future' => $d->toDateString() > $todayStr,
            ];
        }

        $configs = Schema::hasTable('painting_capacity_configs')
            ? PaintingCapacityConfig::query()
                ->where('is_active', true)
                ->when($stationFilter !== null && $stationFilter !== '', fn ($q) => $q->where('station_code', strtoupper($stationFilter)))
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
            : collect();

        $regToAoc = $this->registrationAocMap();

        // Collect unique completed aircraft per (station, aoc, date) from PPO Schedules + Closed Painting NSRDI
        $seen = [];
        $counts = [];

        $recordHit = function (string $sta, string $aoc, string $dateStr, string $regKey) use (&$seen, &$counts): void {
            if ($sta === '' || $aoc === '' || $dateStr === '') {
                return;
            }
            $dedup = "{$sta}|{$aoc}|{$dateStr}|{$regKey}";
            if (isset($seen[$dedup])) {
                return;
            }
            $seen[$dedup] = true;
            $counts[$sta][$aoc][$dateStr] = ($counts[$sta][$aoc][$dateStr] ?? 0) + 1;
        };

        if (Schema::hasTable('ppo_schedules')) {
            $ppoRows = PpoSchedule::query()
                ->whereBetween('plan_date', [$start->toDateString(), $end->toDateString()])
                ->where('status', PpoSchedule::STATUS_COMPLETED)
                ->get(['station', 'operator', 'ac_reg', 'plan_date']);

            foreach ($ppoRows as $r) {
                $sta = strtoupper(trim((string) $r->station));
                $reg = strtoupper(trim((string) $r->ac_reg));
                $aoc = $this->resolveAocCode((string) $r->operator, $reg, $regToAoc);
                $dateStr = $r->plan_date?->toDateString() ?? '';
                $recordHit($sta, $aoc, $dateStr, $reg ?: ('PPO-'.$sta.'-'.$dateStr.'-'.count($seen)));
            }
        }

        if (Schema::hasTable('nsrdi_logs')) {
            $nsrdiRows = NsrdiLog::query()
                ->where('category', 'PAINTING')
                ->where('status', 'Closed')
                ->whereBetween('close_date', [$start->toDateString(), $end->toDateString()])
                ->get(['act_station', 'plan_station', 'aoc', 'aircraft_registration', 'close_date']);

            foreach ($nsrdiRows as $r) {
                $sta = strtoupper(trim((string) ($r->act_station ?: $r->plan_station)));
                $reg = strtoupper(trim((string) $r->aircraft_registration));
                $aoc = $this->resolveAocCode((string) $r->aoc, $reg, $regToAoc);
                $dateStr = $r->close_date ? Carbon::parse($r->close_date)->toDateString() : '';
                $recordHit($sta, $aoc, $dateStr, $reg ?: ('NSR-'.$sta.'-'.$dateStr.'-'.count($seen)));
            }
        }

        // Group configs preserving station order
        $groupsMap = [];
        foreach ($configs as $cfg) {
            $sta = strtoupper(trim((string) $cfg->station_code));
            $aoc = strtoupper(trim((string) $cfg->aoc_code));
            if (! isset($groupsMap[$sta])) {
                $groupsMap[$sta] = [
                    'station' => $sta,
                    'shared_qty' => $cfg->qty_mode === PaintingCapacityConfig::MODE_SHARED_STATION,
                    'station_qty' => (int) $cfg->qty,
                    'rows' => [],
                ];
            }

            $dayCounts = [];
            foreach ($dates as $d) {
                $dStr = $d['date'];
                if ($d['is_future'] && ! isset($counts[$sta][$aoc][$dStr])) {
                    $dayCounts[$dStr] = null;
                } else {
                    $dayCounts[$dStr] = (int) ($counts[$sta][$aoc][$dStr] ?? 0);
                }
            }

            $groupsMap[$sta]['rows'][] = [
                'aoc' => $aoc,
                'qty' => (int) $cfg->qty,
                'counts' => $dayCounts,
            ];
        }

        return [
            'dates' => $dates,
            'groups' => array_values($groupsMap),
            'week_label' => 'WEEK '.max(1, (int) ceil($start->day / 7)),
        ];
    }

    /**
     * Build Gambar 2: PLAN PPO & ACTUAL PPO weekly matrix (AOC rows x 7 dates, 3-letter reg codes).
     *
     * @return array{
     *     week_label: string,
     *     dates: array<int, array{date: string, label: string, is_future: bool}>,
     *     aocs: array<int, string>,
     *     plan: array<string, array<string, array<int, string>>>,
     *     actual: array<string, array<string, array<int, string>>>
     * }
     */
    public function ppoWeeklyMeetingRecap(Carbon $weekStart, ?string $stationFilter = null): array
    {
        $start = $weekStart->copy()->startOfDay();
        $end = $start->copy()->addDays(6);
        $todayStr = now()->toDateString();

        $dates = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $start->copy()->addDays($i);
            $dates[] = [
                'date' => $d->toDateString(),
                'label' => $d->format('d-M-y'),
                'is_future' => $d->toDateString() > $todayStr,
            ];
        }

        // Core AOCs from Master Data (preserve order, default JT, ID, IU, IW)
        $coreAocs = Aoc::activeRecords()
            ->where('include_in_report', true)
            ->pluck('code')
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->filter()
            ->values()
            ->all();

        $aocs = $coreAocs !== [] ? array_slice($coreAocs, 0, 6) : ['JT', 'ID', 'IU', 'IW'];
        $regToAoc = $this->registrationAocMap();

        $plan = [];
        $actual = [];
        foreach ($aocs as $aoc) {
            foreach ($dates as $d) {
                $plan[$aoc][$d['date']] = [];
                $actual[$aoc][$d['date']] = [];
            }
        }

        if (Schema::hasTable('ppo_schedules')) {
            $rows = PpoSchedule::query()
                ->whereBetween('plan_date', [$start->toDateString(), $end->toDateString()])
                ->where('status', '!=', PpoSchedule::STATUS_CANCELLED)
                ->when($stationFilter !== null && $stationFilter !== '', fn ($q) => $q->where('station', strtoupper($stationFilter)))
                ->orderBy('plan_date')
                ->orderBy('id')
                ->get(['ac_reg', 'operator', 'plan_date', 'status']);

            foreach ($rows as $r) {
                $dateStr = $r->plan_date?->toDateString() ?? '';
                $regShort = $this->shortReg((string) $r->ac_reg);
                if ($dateStr === '' || $regShort === '') {
                    continue;
                }
                $aoc = $this->resolveAocCode((string) $r->operator, (string) $r->ac_reg, $regToAoc);
                if ($aoc === '') {
                    continue;
                }
                if (! in_array($aoc, $aocs, true)) {
                    $aocs[] = $aoc;
                    foreach ($dates as $d) {
                        $plan[$aoc][$d['date']] = [];
                        $actual[$aoc][$d['date']] = [];
                    }
                }
                if (! in_array($regShort, $plan[$aoc][$dateStr], true)) {
                    $plan[$aoc][$dateStr][] = $regShort;
                }
                if ($r->status === PpoSchedule::STATUS_COMPLETED && ! in_array($regShort, $actual[$aoc][$dateStr], true)) {
                    $actual[$aoc][$dateStr][] = $regShort;
                }
            }
        }

        // Also include closed Painting NSRDI logs in Actual PPO so unplanned completions appear automatically
        if (Schema::hasTable('nsrdi_logs')) {
            $nsrdiRows = NsrdiLog::query()
                ->where('category', 'PAINTING')
                ->where('status', 'Closed')
                ->whereBetween('close_date', [$start->toDateString(), $end->toDateString()])
                ->when($stationFilter !== null && $stationFilter !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('act_station', strtoupper($stationFilter))
                    ->orWhere('plan_station', strtoupper($stationFilter))))
                ->get(['aircraft_registration', 'aoc', 'close_date']);

            foreach ($nsrdiRows as $r) {
                $dateStr = $r->close_date ? Carbon::parse($r->close_date)->toDateString() : '';
                $regShort = $this->shortReg((string) $r->aircraft_registration);
                if ($dateStr === '' || $regShort === '') {
                    continue;
                }
                $aoc = $this->resolveAocCode((string) $r->aoc, (string) $r->aircraft_registration, $regToAoc);
                if ($aoc === '' || ! isset($actual[$aoc][$dateStr])) {
                    continue;
                }
                if (! in_array($regShort, $actual[$aoc][$dateStr], true)) {
                    $actual[$aoc][$dateStr][] = $regShort;
                }
            }
        }

        return [
            'week_label' => 'WEEK '.max(1, (int) ceil($start->day / 7)),
            'dates' => $dates,
            'aocs' => $aocs,
            'plan' => $plan,
            'actual' => $actual,
        ];
    }

    /**
     * Build Gambar 3: DCIE REPORT <DATE> (AIEC daily capacity vs realization).
     *
     * @return array{
     *     date: string,
     *     title_date: string,
     *     rows: array<int, array{
     *         station: string,
     *         dci: int,
     *         dce: int,
     *         total: int,
     *         capacity: int,
     *         achv_pct: float|null,
     *         status: string,
     *         remarks: string,
     *         has_custom_remark: bool
     *     }>,
     *     grand_total: array{dci: int, dce: int, total: int, capacity: int, achv_pct: float}
     * }
     */
    public function dcieDailyReport(Carbon $date, ?string $stationFilter = null): array
    {
        $dateStr = $date->toDateString();

        $stationCaps = Schema::hasTable('aiec_station_capacities')
            ? AiecStationCapacity::query()
                ->when(Schema::hasColumn('aiec_station_capacities', 'is_active'), fn ($q) => $q->where('is_active', true))
                ->when($stationFilter !== null && $stationFilter !== '', fn ($q) => $q->where('station', strtoupper($stationFilter)))
                ->when(Schema::hasColumn('aiec_station_capacities', 'sort_order'), fn ($q) => $q->orderBy('sort_order'))
                ->orderBy('id')
                ->get()
            : collect();

        $doneMap = [];
        if (Schema::hasTable('aircraft_cleanings')) {
            $rawDone = AircraftCleaning::query()
                ->whereDate('date', $dateStr)
                ->whereIn('type', ['DCI', 'DCE'])
                ->selectRaw('UPPER(station) as s, UPPER(type) as t, COUNT(*) as cnt')
                ->groupBy('s', 't')
                ->get();

            foreach ($rawDone as $r) {
                $doneMap[$r->s][$r->t] = (int) $r->cnt;
            }
        }

        $customRemarks = Schema::hasTable('dcie_daily_remarks')
            ? DcieDailyRemark::query()
                ->whereDate('work_date', $dateStr)
                ->pluck('remarks', 'station')
                ->mapWithKeys(fn ($val, $key) => [strtoupper((string) $key) => (string) $val])
                ->all()
            : [];

        $rows = [];
        $sumDci = 0;
        $sumDce = 0;
        $sumTotal = 0;
        $sumCap = 0;

        foreach ($stationCaps as $cap) {
            $sta = strtoupper(trim((string) $cap->station));
            $dci = (int) ($doneMap[$sta]['DCI'] ?? 0);
            $dce = (int) ($doneMap[$sta]['DCE'] ?? 0);
            $total = $dci + $dce;
            $capacity = (int) $cap->dci_capacity + (int) $cap->dce_capacity;

            $achvPct = $capacity > 0 ? round(($total / $capacity) * 100, 2) : null;
            $status = $capacity === 0 ? 'neutral' : ($total >= $capacity ? 'achieved' : 'not_achieved');

            $custom = trim((string) ($customRemarks[$sta] ?? ''));
            if ($custom !== '') {
                $remarkText = $custom;
            } elseif ($status === 'neutral') {
                $remarkText = '-';
            } elseif ($status === 'achieved') {
                $remarkText = 'ACHIEVED';
            } else {
                $remarkText = "NOT ACHIEVED, A/C OPEN DCIE NILL RON {$sta}";
            }

            $rows[] = [
                'station' => $sta,
                'dci' => $dci,
                'dce' => $dce,
                'total' => $total,
                'capacity' => $capacity,
                'achv_pct' => $achvPct,
                'status' => $status,
                'remarks' => $remarkText,
                'has_custom_remark' => $custom !== '',
            ];

            $sumDci += $dci;
            $sumDce += $dce;
            $sumTotal += $total;
            $sumCap += $capacity;
        }

        $grandPct = $sumCap > 0 ? round(($sumTotal / $sumCap) * 100, 2) : 0.0;

        return [
            'date' => $dateStr,
            'title_date' => strtoupper($date->format('d F Y')),
            'rows' => $rows,
            'grand_total' => [
                'dci' => $sumDci,
                'dce' => $sumDce,
                'total' => $sumTotal,
                'capacity' => $sumCap,
                'achv_pct' => $grandPct,
            ],
        ];
    }

    /** @return array<string, string> uppercase registration => AOC code */
    private function registrationAocMap(): array
    {
        if (! Schema::hasTable('aircraft')) {
            return [];
        }

        $aocById = Aoc::pluck('code', 'id')->all();
        $map = [];
        foreach (Aircraft::query()->get(['registration', 'aoc_id', 'maskapai']) as $ac) {
            $reg = strtoupper(trim((string) $ac->registration));
            if ($reg === '') {
                continue;
            }
            $code = $ac->aoc_id && isset($aocById[$ac->aoc_id])
                ? strtoupper((string) $aocById[$ac->aoc_id])
                : $this->normalizeOperatorToAoc((string) $ac->maskapai);
            if ($code !== '') {
                $map[$reg] = $code;
                $short = $this->shortReg($reg);
                if ($short !== '') {
                    $map[$short] = $code;
                }
            }
        }

        return $map;
    }

    private function shortReg(string $raw): string
    {
        $clean = strtoupper(trim($raw));
        if ($clean === '') {
            return '';
        }
        $clean = preg_replace('/^(PK|9M|HS)[-\s]?/', '', $clean) ?? $clean;

        return trim($clean);
    }

    /**
     * @param  array<string, string>  $regToAoc
     */
    private function resolveAocCode(string $rawOperator, string $rawReg, array $regToAoc): string
    {
        $reg = strtoupper(trim($rawReg));
        if ($reg !== '' && isset($regToAoc[$reg])) {
            return $regToAoc[$reg];
        }
        $short = $this->shortReg($reg);
        if ($short !== '' && isset($regToAoc[$short])) {
            return $regToAoc[$short];
        }

        return $this->normalizeOperatorToAoc($rawOperator);
    }

    private function normalizeOperatorToAoc(string $raw): string
    {
        $up = strtoupper(trim($raw));
        if ($up === '') {
            return '';
        }

        foreach (Aoc::activeRecords() as $aoc) {
            $code = strtoupper((string) $aoc->code);
            $name = strtoupper((string) $aoc->name);
            if ($up === $code || $up === $name || str_contains($up, $name)) {
                return $code;
            }
            foreach ((array) ($aoc->aliases ?? []) as $alias) {
                $al = strtoupper(trim((string) $alias));
                if ($al !== '' && ($up === $al || str_contains($up, $al))) {
                    return $code;
                }
            }
        }

        return match (true) {
            str_contains($up, 'BATIK') && str_contains($up, 'MALAYSIA') => 'OD',
            str_contains($up, 'MALINDO') => 'OD',
            str_contains($up, 'THAI') => 'SL',
            str_contains($up, 'BATIK') => 'ID',
            str_contains($up, 'SUPER AIR') || str_contains($up, 'SAJ') => 'IU',
            str_contains($up, 'WINGS') => 'IW',
            str_contains($up, 'LION') => 'JT',
            strlen($up) <= 4 => $up,
            default => '',
        };
    }
}
