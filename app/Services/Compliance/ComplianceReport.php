<?php

namespace App\Services\Compliance;

use App\Models\ComplianceEntry;
use App\Models\ComplianceShiftOff;
use App\Models\ComplianceStationConfig;
use App\Models\RosterEntry;
use App\Services\Master\MasterSettings;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Compliance per station for a period and a unit: how many station-shift reports were expected, how many arrived,
 * and how many arrived with all three photos (5R, Att List, Briefing).
 *
 * What is "expected" depends on the unit (config/compliance.php):
 *   AIEC / CBM  configured stations, shifts, start dates, and weekday-only flag (AMQ/CBN) minus manual OFF rows;
 *   PAINTING    the shifts that have people of that team in the roster that day minus manual OFF rows;
 *   EXTRA       nothing is expected; the report only lists what was uploaded.
 * Today is never counted as expected - its shifts may still be running.
 */
class ComplianceReport
{
    /**
     * @param  array<int, string>|null  $onlyStations  null = every station of the unit
     * @return array{stations: array<string, array>, total: array, unit: string}
     */
    public function build(CarbonInterface $from, CarbonInterface $to, ?array $onlyStations = null, string $unit = 'AIEC'): array
    {
        $from = Carbon::instance($from)->startOfDay();
        $toDay = Carbon::instance($to)->startOfDay();
        $lastExpected = $toDay->copy()->min(now()->startOfDay()->subDay());

        $entries = $this->entries($unit, $from, $toDay, $onlyStations);
        $expected = $this->expected($unit, $from, $lastExpected, $onlyStations);

        // free units list whatever has been uploaded; the others list their expected stations
        $codes = $unit === 'EXTRA'
            ? $entries->map(fn ($e) => $e->station)->unique()->sort()->values()->all()
            : array_keys($expected);

        $stations = [];
        foreach ($codes as $code) {
            $row = ['expected' => 0, 'submitted' => 0, 'complete' => 0, 'docs' => ['5r' => 0, 'att' => 0, 'brf' => 0], 'missing' => [], 'incomplete' => [], 'shifts' => [], 'slots' => []];

            if ($unit === 'EXTRA') {
                foreach ($entries->filter(fn ($e) => $e->station === $code) as $entry) {
                    $row['submitted']++;
                    $this->countDocs($row, $entry);
                    $entry->isComplete() ? $row['complete']++ : null;
                }
                $row['percent'] = null;
                $stations[$code] = $row;

                continue;
            }

            foreach ($expected[$code] as [$date, $shift]) {
                $row['expected']++;
                $row['shifts'][$shift] = true;
                $row['slots'][] = [$date, $shift];
                $entry = $entries->get($code.'|'.$date.'|'.$shift);
                if (! $entry || $entry->photoCount() === 0) {
                    $row['missing'][] = ['date' => $date, 'shift' => $shift];

                    continue;
                }
                $row['submitted']++;
                $this->countDocs($row, $entry);
                if ($entry->isComplete()) {
                    $row['complete']++;
                } else {
                    $row['incomplete'][] = [
                        'date' => $date, 'shift' => $shift,
                        'lacking' => array_keys(array_filter([
                            '5r' => empty($entry->url_5r) && empty($entry->id_5r),
                            'att' => empty($entry->url_att) && empty($entry->id_att),
                            'brf' => empty($entry->url_brf) && empty($entry->id_brf),
                        ])),
                    ];
                }
            }

            $row['shifts'] = array_keys($row['shifts']);
            $row['percent'] = $row['expected'] ? round($row['complete'] / $row['expected'] * 100, 1) : null;
            $stations[$code] = $row;
        }

        $total = ['expected' => 0, 'submitted' => 0, 'complete' => 0];
        foreach ($stations as $row) {
            foreach ($total as $k => $_) {
                $total[$k] += $row[$k];
            }
        }
        $total['percent'] = $total['expected'] ? round($total['complete'] / $total['expected'] * 100, 1) : null;

        return ['stations' => $stations, 'total' => $total, 'unit' => $unit];
    }

    /**
     * Build the full executive Dashboard report matching the Briefing Report Apps Script analytics.
     * Compliance % follows the web KPI standard: complete (3/3 photos) / expected * 100.
     *
     * @param  array<int, string>|null  $onlyStations
     * @return array{
     *     report: array,
     *     avg_compliance: ?float,
     *     total_missing: int,
     *     total_incomplete: int,
     *     full_photo_pct: ?float,
     *     last_day: array,
     *     last_day_label: string,
     *     top_stations: array<int, array>,
     *     low_stations: array<int, array>,
     *     shift_stats: array<string, array{expected: int, submitted: int, complete: int, percent: ?float}>,
     *     station_rows: array<int, array>
     * }
     */
    public function buildDashboard(CarbonInterface $from, CarbonInterface $to, ?array $onlyStations = null, string $unit = 'AIEC'): array
    {
        $fromDay = Carbon::instance($from)->startOfDay();
        $toDay = Carbon::instance($to)->startOfDay();
        $report = $this->build($fromDay, $toDay, $onlyStations, $unit);

        $rows = [];
        $totalMissing = 0;
        $totalIncomplete = 0;
        foreach ($report['stations'] as $code => $data) {
            $missCount = count($data['missing']);
            $incCount = count($data['incomplete']);
            $totalMissing += $missCount;
            $totalIncomplete += $incCount;
            $rows[] = [
                'station' => $code,
                'shifts' => $data['shifts'],
                'expected' => $data['expected'],
                'submitted' => $data['submitted'],
                'complete' => $data['complete'],
                'missing' => $missCount,
                'incomplete' => $incCount,
                'percent' => $data['percent'],
                'docs' => $data['docs'],
            ];
        }

        $withExpected = array_values(array_filter($rows, fn (array $r): bool => $r['expected'] > 0 && $r['percent'] !== null));
        usort($withExpected, fn (array $a, array $b): int => ($b['percent'] <=> $a['percent']) ?: ($b['complete'] <=> $a['complete']) ?: strcmp($a['station'], $b['station']));

        $avgCompliance = $withExpected !== []
            ? round(array_sum(array_column($withExpected, 'percent')) / count($withExpected), 1)
            : null;

        $topStations = array_slice($withExpected, 0, 3);
        $topCodes = array_column($topStations, 'station');
        $lowCandidates = array_values(array_filter($withExpected, fn (array $r): bool => ! in_array($r['station'], $topCodes, true)));
        usort($lowCandidates, fn (array $a, array $b): int => ($a['percent'] <=> $b['percent']) ?: ($a['complete'] <=> $b['complete']) ?: strcmp($a['station'], $b['station']));
        $lowStations = array_slice($lowCandidates, 0, 3);

        $submitted = (int) ($report['total']['submitted'] ?? 0);
        $complete = (int) ($report['total']['complete'] ?? 0);
        $fullPhotoPct = $submitted > 0 ? round($complete / $submitted * 100, 1) : null;

        $lastDay = $toDay->copy()->min(now()->startOfDay()->subDay());
        $lastDayTotal = $lastDay->gte($fromDay)
            ? $this->build($lastDay, $lastDay, $onlyStations, $unit)['total']
            : ['expected' => 0, 'submitted' => 0, 'complete' => 0, 'percent' => null];

        // Per-shift stats
        $shiftStats = [];
        $baseShifts = ['Pagi', 'Malam'];
        foreach ($baseShifts as $sh) {
            $shiftStats[$sh] = ['expected' => 0, 'submitted' => 0, 'complete' => 0, 'percent' => null];
        }
        $lastExpected = $toDay->copy()->min(now()->startOfDay()->subDay());
        $expectedSlots = $this->expected($unit, $fromDay, $lastExpected, $onlyStations);
        $entries = $this->entries($unit, $fromDay, $toDay, $onlyStations);
        foreach ($expectedSlots as $code => $slots) {
            foreach ($slots as [$date, $shift]) {
                if (! isset($shiftStats[$shift])) {
                    $shiftStats[$shift] = ['expected' => 0, 'submitted' => 0, 'complete' => 0, 'percent' => null];
                }
                $shiftStats[$shift]['expected']++;
                $entry = $entries->get($code.'|'.$date.'|'.$shift);
                if ($entry && $entry->photoCount() > 0) {
                    $shiftStats[$shift]['submitted']++;
                    if ($entry->isComplete()) {
                        $shiftStats[$shift]['complete']++;
                    }
                }
            }
        }
        foreach ($shiftStats as $sh => $st) {
            $shiftStats[$sh]['percent'] = $st['expected'] > 0 ? round($st['complete'] / $st['expected'] * 100, 1) : null;
        }

        // All station rows sorted by compliance desc
        usort($rows, fn (array $a, array $b): int => (($b['percent'] ?? -1) <=> ($a['percent'] ?? -1)) ?: ($b['complete'] <=> $a['complete']) ?: strcmp($a['station'], $b['station']));

        return [
            'report' => $report,
            'avg_compliance' => $avgCompliance,
            'total_missing' => $totalMissing,
            'total_incomplete' => $totalIncomplete,
            'full_photo_pct' => $fullPhotoPct,
            'last_day' => $lastDayTotal,
            'last_day_label' => $lastDay->format('d M'),
            'top_stations' => $topStations,
            'low_stations' => $lowStations,
            'shift_stats' => $shiftStats,
            'station_rows' => $rows,
        ];
    }

    /**
     * Build the monthly matrix grid (Tanggal x Station/Shift) for the Input Laporan tab.
     *
     * @param  array<int, string>|null  $onlyStations
     * @return array{
     *     stations: array<string, array{shifts: array<int, string>, since: string, weekdays_only: bool}>,
     *     days: array<int, array{day: int, date: string, label: string, is_today: bool, cells: array<string, array>}>,
     *     footer: array<string, ?float>,
     *     entries_count: int
     * }
     */
    public function buildMonthlyMatrix(int $year, int $month, ?array $onlyStations = null, string $unit = 'AIEC'): array
    {
        $monthStart = Carbon::create($year, $month, 1)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth()->startOfDay();
        $todayStr = now()->toDateString();

        $stationMap = $this->matrixStations($unit, $monthStart, $monthEnd, $onlyStations);
        $entries = $this->entries($unit, $monthStart, $monthEnd, $onlyStations);
        $offSet = $this->manualOffSet($unit, $monthStart, $monthEnd, $onlyStations);
        $report = $this->build($monthStart, $monthEnd, $onlyStations, $unit);

        $footer = [];
        foreach (array_keys($stationMap) as $code) {
            $footer[$code] = $report['stations'][$code]['percent'] ?? null;
        }

        $days = [];
        for ($d = 1; $d <= $monthStart->daysInMonth; $d++) {
            $dayCarbon = Carbon::create($year, $month, $d)->startOfDay();
            $dateStr = $dayCarbon->toDateString();
            $isWeekend = $dayCarbon->isWeekend();
            $cells = [];

            foreach ($stationMap as $code => $cfg) {
                $sinceDate = $cfg['since'] ?? '2026-04-01';
                $weekdaysOnly = (bool) ($cfg['weekdays_only'] ?? false);

                foreach ($cfg['shifts'] as $shift) {
                    $cellKey = "{$code}|{$dateStr}|{$shift}";
                    $entry = $entries->get($cellKey);
                    $hasBeforeStart = $dateStr < $sinceDate;

                    if (($weekdaysOnly && $isWeekend) || $hasBeforeStart) {
                        $status = 'auto_off';
                    } elseif (isset($offSet[$cellKey])) {
                        $status = 'manual_off';
                    } elseif ($entry && $entry->photoCount() > 0) {
                        $status = $entry->isComplete() ? 'complete' : 'partial';
                    } else {
                        $status = 'empty';
                    }

                    $cells[$code.'|'.$shift] = [
                        'status' => $status,
                        'entry_id' => $entry?->id,
                        'photo_count' => $entry ? $entry->photoCount() : 0,
                        'station' => $code,
                        'date' => $dateStr,
                        'shift' => $shift,
                    ];
                }
            }

            $days[] = [
                'day' => $d,
                'date' => $dateStr,
                'label' => $dayCarbon->format('D, j M'),
                'is_today' => $dateStr === $todayStr,
                'cells' => $cells,
            ];
        }

        return [
            'stations' => $stationMap,
            'days' => $days,
            'footer' => $footer,
            'entries_count' => $entries->count(),
        ];
    }

    /**
     * Ordered stations/shifts for the Input Laporan matrix grid.
     *
     * @param  array<int, string>|null  $onlyStations
     * @return array<string, array{shifts: array<int, string>, since: string, weekdays_only: bool}>
     */
    public function matrixStations(string $unit, CarbonInterface $from, CarbonInterface $to, ?array $onlyStations = null): array
    {
        $cfg = config("compliance.units.$unit", []);
        $source = $cfg['source'] ?? 'config';
        $map = [];

        if ($source === 'config') {
            foreach (ComplianceStationConfig::activeStationsMap($unit) as $code => $station) {
                $upper = strtoupper((string) $code);
                if ($onlyStations !== null && ! in_array($upper, $onlyStations, true)) {
                    continue;
                }
                $map[$upper] = [
                    'shifts' => array_values((array) ($station['shifts'] ?? ['Pagi', 'Malam'])),
                    'since' => (string) ($station['since'] ?? '2026-04-01'),
                    'weekdays_only' => (bool) ($station['weekdays_only'] ?? false),
                ];
            }

            return $map;
        }

        if ($source === 'roster') {
            $shifts = app(MasterSettings::class)->shiftLabels();
            $rows = RosterEntry::query()
                ->whereIn('team', (array) ($cfg['teams'] ?? []))
                ->whereIn(DB::raw('UPPER(shift)'), array_map('strtoupper', $shifts))
                ->whereDate('work_date', '>=', Carbon::instance($from)->toDateString())
                ->whereDate('work_date', '<=', Carbon::instance($to)->toDateString())
                ->when($onlyStations !== null, fn ($q) => $q->whereIn('station', $onlyStations))
                ->select('station', DB::raw('UPPER(shift) as s'))
                ->distinct()
                ->orderBy('station')
                ->get();

            foreach ($rows as $r) {
                $code = strtoupper((string) $r->station);
                $shift = ucfirst(strtolower((string) $r->s));
                if (! isset($map[$code])) {
                    $map[$code] = ['shifts' => [], 'since' => Carbon::instance($from)->toDateString(), 'weekdays_only' => false];
                }
                if (! in_array($shift, $map[$code]['shifts'], true)) {
                    $map[$code]['shifts'][] = $shift;
                }
            }
            ksort($map);
        }

        return $map;
    }

    /**
     * The (date, shift) lines of one station that can carry evidence, today included (today is not counted as
     * expected in the report, but its evidence may be uploaded while the shift runs).
     *
     * @return array<int, array{0: string, 1: string}>
     */
    public function slots(string $unit, string $station, CarbonInterface $from, CarbonInterface $to): array
    {
        $expected = $this->expected($unit, Carbon::instance($from)->startOfDay(), Carbon::instance($to)->startOfDay(), [$station]);

        return $expected[strtoupper($station)] ?? $expected[$station] ?? [];
    }

    private function countDocs(array &$row, ComplianceEntry $entry): void
    {
        foreach (['5r', 'att', 'brf'] as $doc) {
            $row['docs'][$doc] += (! empty($entry->{'url_'.$doc}) || ! empty($entry->{'id_'.$doc})) ? 1 : 0;
        }
    }

    /**
     * One entry per station|date|shift. The sheet and an upload can both describe the same shift: their documents are
     * combined, so evidence is never hidden by a second row.
     *
     * @return Collection<string, ComplianceEntry>
     */
    private function entries(string $unit, Carbon $from, Carbon $to, ?array $onlyStations): Collection
    {
        $rows = ComplianceEntry::where('unit', $unit)
            ->whereDate('work_date', '>=', $from->toDateString())->whereDate('work_date', '<=', $to->toDateString())
            ->when($onlyStations !== null, fn ($q) => $q->whereIn('station', $onlyStations))
            ->orderBy('id')->get();

        if ($unit === 'EXTRA') {
            return $rows->keyBy('id');
        }

        $merged = collect();
        foreach ($rows as $e) {
            $key = $e->station.'|'.$e->work_date->toDateString().'|'.$e->shift;
            if (! $merged->has($key)) {
                $merged->put($key, $e);

                continue;
            }
            $kept = $merged->get($key);
            foreach (['url_5r', 'url_att', 'url_brf', 'id_5r', 'id_att', 'id_brf'] as $col) {
                $kept->{$col} = $kept->{$col} ?: $e->{$col};
            }
            if ($e->submitted_at && (! $kept->submitted_at || $e->submitted_at->gt($kept->submitted_at))) {
                $kept->submitted_at = $e->submitted_at;
            }
        }

        return $merged;
    }

    /**
     * @param  array<int, string>|null  $onlyStations
     * @return array<string, true>
     */
    private function manualOffSet(string $unit, CarbonInterface $from, CarbonInterface $to, ?array $onlyStations = null): array
    {
        if (! Schema::hasTable('compliance_shift_offs')) {
            return [];
        }

        $rows = ComplianceShiftOff::query()
            ->where('unit', $unit)
            ->whereDate('work_date', '>=', Carbon::instance($from)->toDateString())
            ->whereDate('work_date', '<=', Carbon::instance($to)->toDateString())
            ->when($onlyStations !== null, fn ($q) => $q->whereIn('station', $onlyStations))
            ->get(['station', 'work_date', 'shift']);

        $set = [];
        foreach ($rows as $off) {
            $key = strtoupper((string) $off->station).'|'.$off->work_date->toDateString().'|'.$off->shift;
            $set[$key] = true;
        }

        return $set;
    }

    /**
     * @return array<string, array<int, array{0: string, 1: string}>> station => [[date, shift], ...]
     */
    private function expected(string $unit, Carbon $from, Carbon $lastExpected, ?array $onlyStations): array
    {
        $cfg = config("compliance.units.$unit", []);
        $offSet = $lastExpected->gte($from) ? $this->manualOffSet($unit, $from, $lastExpected, $onlyStations) : [];
        $out = [];

        if (($cfg['source'] ?? '') === 'config') {
            foreach (ComplianceStationConfig::activeStationsMap($unit) as $code => $station) {
                $upper = strtoupper((string) $code);
                if ($onlyStations !== null && ! in_array($upper, $onlyStations, true)) {
                    continue;
                }
                $weekdaysOnly = (bool) ($station['weekdays_only'] ?? false);
                $start = $from->copy()->max(Carbon::parse($station['since']));
                for ($day = $start->copy(); $day->lte($lastExpected); $day->addDay()) {
                    if ($weekdaysOnly && $day->isWeekend()) {
                        continue;
                    }
                    $dateStr = $day->toDateString();
                    foreach ($station['shifts'] as $shift) {
                        if (isset($offSet["{$upper}|{$dateStr}|{$shift}"])) {
                            continue;
                        }
                        $out[$upper][] = [$dateStr, $shift];
                    }
                }
                $out[$upper] ??= [];
            }

            return $out;
        }

        if (($cfg['source'] ?? '') === 'roster' && $lastExpected->gte($from)) {
            $shifts = app(MasterSettings::class)->shiftLabels();
            $rows = RosterEntry::query()
                ->whereIn('team', (array) ($cfg['teams'] ?? []))
                ->whereIn(DB::raw('UPPER(shift)'), array_map('strtoupper', $shifts))
                ->whereDate('work_date', '>=', $from->toDateString())->whereDate('work_date', '<=', $lastExpected->toDateString())
                ->when($onlyStations !== null, fn ($q) => $q->whereIn('station', $onlyStations))
                ->select('station', DB::raw('DATE(work_date) as d'), DB::raw('UPPER(shift) as s'))->distinct()
                ->orderBy('station')->orderBy('d')->get();

            foreach ($rows as $r) {
                $code = strtoupper($r->station);
                $shift = ucfirst(strtolower($r->s));
                if (isset($offSet["{$code}|{$r->d}|{$shift}"])) {
                    continue;
                }
                $out[$code][] = [$r->d, $shift];
            }
            ksort($out);
        }

        return $out;
    }
}
