<?php

namespace App\Services\Kpi;

use App\Models\AocStationCapacity;
use App\Services\Audit\AocResolver;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * The weekly meeting report ("SUMMARY DJA R01 CABIN ON-DUTY"): for each document type and AOC, deploy and closed per
 * actual station and per day, against the closed capacity of that station.
 *
 * Same rules as the workbook: DJA and unplanned together, the reason IRR left out, NSRDI split into CBM and PAINTING,
 * the station is the actual station. The week starts on the day set in config kpi.nsrdi_week_starts_on (Friday).
 */
class WeeklyProduction
{
    public const AOCS = ['JT', 'ID', 'IU', 'IW'];

    public const DOCS = ['NSRDI', 'WO', 'DMI'];

    /** document => [table, date column, AOC column, document number column] */
    private const SOURCES = [
        'NSRDI' => ['nsrdi_logs', 'plan_date', 'aoc'],
        'WO' => ['wo_logs', 'date', 'operator'],
        'DMI' => ['dmi_logs', 'date', 'aoc'],
    ];

    public function __construct(private ?AocResolver $aocs = null)
    {
        $this->aocs ??= app(AocResolver::class);
    }

    public static function weekStart(CarbonInterface $date): Carbon
    {
        $d = Carbon::instance($date)->startOfDay();
        $offset = ($d->dayOfWeek - (int) config('kpi.nsrdi_week_starts_on', 5) + 7) % 7;

        return $d->subDays($offset);
    }

    /**
     * @param  array<int, string>|null  $stations  null = every station
     * @return array<string, mixed>
     */
    public function build(string $doc, CarbonInterface $anyDay, ?array $stations = null): array
    {
        $doc = in_array($doc, self::DOCS, true) ? $doc : 'NSRDI';
        $from = self::weekStart($anyDay);
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[] = $from->copy()->addDays($i)->toDateString();
        }

        $allowedStations = NsrdiPivotService::masterStations($stations);
        $capacity = $this->capacity($doc, $allowedStations);
        $grid = $this->counts($doc, $days, $allowedStations);

        $aocs = [];
        foreach (self::AOCS as $aoc) {
            $rows = [];
            foreach ($allowedStations as $sta) {
                $cell = $grid[$aoc][$sta] ?? [];
                $perDay = (int) ($capacity[$aoc][$sta] ?? 0);
                $rows[$sta] = $this->row($cell, $days, $perDay);
            }
            $aocs[$aoc] = ['stations' => $rows] + $this->sum($rows, $days);
        }

        $total = $this->sum(array_map(fn ($a) => array_diff_key($a, ['stations' => 0]), $aocs), $days);

        return [
            'doc' => $doc,
            'from' => $from->toDateString(),
            'to' => $from->copy()->addDays(6)->toDateString(),
            'days' => $days,
            'aocs' => $aocs,
            'total' => $total,
        ];
    }

    /** @return array<string, array<string, int>> aoc => station => closed per day */
    private function capacity(string $doc, array $allowedStations): array
    {
        if ($allowedStations === []) {
            return [];
        }

        $out = [];
        AocStationCapacity::query()->where('doc_type', $doc)
            ->whereIn('station', $allowedStations)
            ->get(['station', 'aoc', 'per_day'])
            ->each(function ($c) use (&$out) {
                $out[strtoupper($c->aoc)][strtoupper($c->station)] = (int) $c->per_day;
            });

        return $out;
    }

    /**
     * @param  array<int, string>  $days
     * @param  array<int, string>  $allowedStations
     * @return array<string, array<string, array<string, array{deploy: int, closed: int, cbm: array{0: int, 1: int}, painting: array{0: int, 1: int}}>>>
     */
    private function counts(string $doc, array $days, array $allowedStations): array
    {
        if ($allowedStations === []) {
            return [];
        }

        [$table, $dateCol, $aocCol] = self::SOURCES[$doc];
        $sta = "UPPER(COALESCE(NULLIF(TRIM({$table}.act_station), ''), NULLIF(TRIM({$table}.plan_station), ''), NULLIF(TRIM(d.station), '')))";

        $dateExpr = $doc === 'NSRDI'
            ? "DATE(COALESCE({$table}.plan_date, {$table}.report_date))"
            : "DATE({$table}.{$dateCol})";

        $rows = DB::table($table)
            ->leftJoin('daily_job_assignments as d', 'd.id', '=', "{$table}.dja_id")
            ->where(fn ($q) => $q->whereNull("{$table}.dja_id")->orWhereNull('d.deleted_at'))
            ->whereRaw("{$dateExpr} >= ? AND {$dateExpr} <= ?", [$days[0], $days[6]])
            ->where(fn ($q) => $q->whereNull("{$table}.hold_reason_category")->orWhereRaw("UPPER(TRIM({$table}.hold_reason_category)) <> 'IRR'"))
            ->when($doc !== 'DMI', fn ($q) => $q->where(fn ($sq) => $sq->whereNull("{$table}.code_open")->orWhereRaw("UPPER(TRIM({$table}.code_open)) <> 'IRR'")))
            ->whereIn(DB::raw($sta), $allowedStations)
            ->selectRaw("{$sta} as sta, {$dateExpr} as d, {$table}.{$aocCol} as aoc_text, {$table}.aircraft_registration as reg, LOWER({$table}.status) as st".($doc === 'NSRDI' ? ", {$table}.category" : ''))
            ->get();

        $grid = [];
        foreach ($rows as $r) {
            $aoc = $this->aocs->resolve($r->reg, $r->aoc_text)?->code ?? strtoupper(trim((string) $r->aoc_text));
            $station = strtoupper(trim((string) $r->sta));
            if (! in_array($aoc, self::AOCS, true) || $station === '' || ! in_array($station, $allowedStations, true)) {
                continue;
            }
            $day = substr((string) $r->d, 0, 10);
            $closed = $r->st === 'closed' ? 1 : 0;
            $cell = &$grid[$aoc][$station][$day];
            $cell ??= ['deploy' => 0, 'closed' => 0, 'cbm' => [0, 0], 'painting' => [0, 0]];
            $cell['deploy']++;
            $cell['closed'] += $closed;
            if ($doc === 'NSRDI') {
                $part = strtoupper((string) ($r->category ?? '')) === 'PAINTING' ? 'painting' : 'cbm';
                $cell[$part][0]++;
                $cell[$part][1] += $closed;
            }
            unset($cell);
        }

        return $grid;
    }

    private function row(array $cells, array $days, int $perDay): array
    {
        $byDay = [];
        $deploy = $closed = 0;
        $cbm = $painting = [0, 0];
        foreach ($days as $d) {
            $c = $cells[$d] ?? ['deploy' => 0, 'closed' => 0, 'cbm' => [0, 0], 'painting' => [0, 0]];
            $byDay[$d] = ['deploy' => $c['deploy'], 'closed' => $c['closed']];
            $deploy += $c['deploy'];
            $closed += $c['closed'];
            $cbm = [$cbm[0] + $c['cbm'][0], $cbm[1] + $c['cbm'][1]];
            $painting = [$painting[0] + $c['painting'][0], $painting[1] + $c['painting'][1]];
        }
        $capacity = $perDay * count($days);

        return [
            'days' => $byDay, 'deploy' => $deploy, 'closed' => $closed, 'per_day' => $perDay, 'capacity' => $capacity,
            'pct' => $capacity > 0 ? round($closed / $capacity * 100, 1) : null,
            'cbm' => $cbm, 'painting' => $painting,
        ];
    }

    /** Totals of a set of rows (stations of one AOC, or the AOCs of the week). */
    private function sum(array $rows, array $days): array
    {
        $byDay = array_fill_keys($days, ['deploy' => 0, 'closed' => 0]);
        $deploy = $closed = $capacity = $perDay = 0;
        foreach ($rows as $r) {
            foreach ($days as $d) {
                $byDay[$d]['deploy'] += $r['days'][$d]['deploy'] ?? 0;
                $byDay[$d]['closed'] += $r['days'][$d]['closed'] ?? 0;
            }
            $deploy += $r['deploy'];
            $closed += $r['closed'];
            $capacity += $r['capacity'];
            $perDay += $r['per_day'];
        }

        return [
            'days' => $byDay, 'deploy' => $deploy, 'closed' => $closed, 'per_day' => $perDay, 'capacity' => $capacity,
            'pct' => $capacity > 0 ? round($closed / $capacity * 100, 1) : null,
        ];
    }

    /**
     * Short notes for the meeting, written from the numbers only: where closing fell short of capacity, where it went
     * over, and what to look at first. At most four lines; nothing when there is nothing to say.
     *
     * @return array<int, string>
     */
    public function notes(array $week): array
    {
        $notes = [];
        $t = $week['total'];
        if ($t['capacity'] > 0) {
            $notes[] = "Closed {$t['closed']} dari kapasitas {$t['capacity']} minggu ini ({$t['pct']}%), deploy {$t['deploy']}.";
        }

        $short = [];
        $over = [];
        foreach ($week['aocs'] as $aoc => $a) {
            foreach ($a['stations'] as $sta => $r) {
                if ($r['capacity'] <= 0) {
                    continue;
                }
                if ($r['pct'] !== null && $r['pct'] < 80) {
                    $short[] = ['label' => "{$sta} ({$aoc})", 'gap' => $r['capacity'] - $r['closed'], 'pct' => $r['pct']];
                } elseif ($r['pct'] !== null && $r['pct'] > 120) {
                    $over[] = "{$sta} ({$aoc}) {$r['pct']}%";
                }
            }
        }
        usort($short, fn ($a, $b) => $b['gap'] <=> $a['gap']);
        if ($short) {
            $top = array_slice($short, 0, 3);
            $notes[] = 'Di bawah kapasitas: '.implode(', ', array_map(fn ($x) => "{$x['label']} {$x['pct']}%, kurang {$x['gap']}", $top))
                .'. Arahan: cek alokasi MP dan ketersediaan material di station tersebut.';
        }
        if ($over) {
            $notes[] = 'Melebihi kapasitas: '.implode(', ', array_slice($over, 0, 3)).'. Arahan: tinjau ulang kapasitas di menu Capacity atau sebaran pekerjaan.';
        }

        $lowAoc = collect($week['aocs'])->filter(fn ($a) => $a['capacity'] > 0)->sortBy('pct')->keys()->first();
        if ($lowAoc && ($week['aocs'][$lowAoc]['pct'] ?? 100) < 80) {
            $a = $week['aocs'][$lowAoc];
            $notes[] = "AOC dengan pencapaian terendah: {$lowAoc} ({$a['closed']} dari {$a['capacity']}, {$a['pct']}%).";
        }

        return array_slice($notes, 0, 4);
    }
}
