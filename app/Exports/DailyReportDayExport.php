<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\WoLog;
use App\Services\Dja\DjaPersister;
use App\Services\Kpi\OperationalInsights;
use App\Services\Kpi\ReportPeriod;
use App\Support\DashboardScope;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * One workbook for one day: Summary CBM, DJA (WO, DMI, NSRDI), Unplanned (WO, DMI, NSRDI), CML, DBI, and AFML,
 * each with its own pivot and detail, followed by the advanced pivots (WG, AOC, ageing, reasons, planned vs unplanned, man hours) of that day.
 */
class DailyReportDayExport implements Export, WithMultipleSheets
{
    /** tab => sheet name prefix (an Excel sheet name is limited to 31 characters) */
    public const TABS = [
        'dja-wo' => 'DJA WO',
        'unplanned-wo' => 'Unplanned WO',
        'dja-dmi' => 'DJA DMI',
        'unplanned-dmi' => 'Unplanned DMI',
        'dja-nsrdi' => 'DJA NSRDI',
        'unplanned-nsrdi' => 'Unplanned NSRDI',
        'cml' => 'CML',
        'dbi' => 'DBI',
        'afml' => 'AFML',
    ];

    public function __construct(protected string $date = '', protected string $search = '')
    {
        $this->date = $this->date ?: DjaPersister::activeDate();
    }

    public function date(): string
    {
        return $this->date;
    }

    public function sheets(): array
    {
        $sheets = [$this->summarySheet()];
        foreach (self::TABS as $tab => $prefix) {
            foreach ((new DailyReportExport($this->search, $this->date, $tab))->withSheetPrefix($prefix)->sheets() as $sheet) {
                $sheets[] = $sheet;
            }
        }

        return array_merge($sheets, $this->insightSheets());
    }

    private function summarySheet(): DetailDataSheet
    {
        $user = auth()->check() ? auth()->user() : null;
        $d = $this->date;

        $woQuery = WoLog::where('is_submitted', true)
            ->where(fn ($q) => $q->whereHas('dailyJobAssignment', fn ($j) => $j->whereDate('date', $d))->orWhereDate('date', $d));
        $dmiQuery = DmiLog::where('is_submitted', true)
            ->where(fn ($q) => $q->whereHas('dailyJobAssignment', fn ($j) => $j->whereDate('date', $d))->orWhereDate('date', $d));
        $nsrdiQuery = NsrdiLog::where('is_submitted', true)
            ->where(fn ($q) => $q->where('category', 'CBM')->orWhereNull('category'))
            ->where(fn ($q) => $q->whereHas('dailyJobAssignment', fn ($j) => $j->whereDate('date', $d))->orWhereDate('plan_date', $d)->orWhereDate('report_date', $d));
        $cmlQuery = CmlLog::whereDate('date', $d);

        if ($user) {
            CbmStation::applyOperationalStationScope($woQuery, $user, ['act_station', 'plan_station'], true);
            CbmStation::applyOperationalStationScope($dmiQuery, $user, ['act_station', 'plan_station'], true);
            CbmStation::applyOperationalStationScope($nsrdiQuery, $user, ['act_station', 'plan_station'], true);
            CbmStation::applyOperationalStationScope($cmlQuery, $user, 'station');
        }

        $summary = [];
        $ensureStation = static function (string $sta) use (&$summary): string {
            $key = strtoupper(trim($sta)) ?: 'LAINNYA';
            if (! isset($summary[$key])) {
                $summary[$key] = ['WO' => 0, 'DMI' => 0, 'NSRDI' => 0, 'CML' => 0, 'DBI' => 0, 'AFML' => 0, 'TOTAL' => 0];
            }

            return $key;
        };

        foreach ($woQuery->get(['act_station', 'plan_station']) as $wo) {
            $key = $ensureStation((string) ($wo->act_station ?: ($wo->plan_station ?: '')));
            $summary[$key]['WO']++;
            $summary[$key]['TOTAL']++;
        }

        foreach ($dmiQuery->get(['act_station', 'plan_station']) as $dmi) {
            $key = $ensureStation((string) ($dmi->act_station ?: ($dmi->plan_station ?: '')));
            $summary[$key]['DMI']++;
            $summary[$key]['TOTAL']++;
        }

        foreach ($nsrdiQuery->get(['act_station', 'plan_station']) as $nsrdi) {
            $key = $ensureStation((string) ($nsrdi->act_station ?: ($nsrdi->plan_station ?: '')));
            $summary[$key]['NSRDI']++;
            $summary[$key]['TOTAL']++;
        }

        foreach ($cmlQuery->get(['station', 'kind', 'doc_type']) as $cml) {
            $key = $ensureStation((string) ($cml->station ?: ''));
            $col = $cml->isAfml()
                ? 'AFML'
                : (strtoupper((string) $cml->kind) === 'DBI' ? 'DBI' : 'CML');
            $summary[$key][$col]++;
            $summary[$key]['TOTAL']++;
        }

        uasort($summary, fn (array $a, array $b): int => $b['TOTAL'] <=> $a['TOTAL']);

        $totWo = $totDmi = $totNsrdi = $totCml = $totDbi = $totAfml = $grandTotal = 0;
        $rows = collect();
        $no = 1;

        foreach ($summary as $sta => $counts) {
            $totWo += $counts['WO'];
            $totDmi += $counts['DMI'];
            $totNsrdi += $counts['NSRDI'];
            $totCml += $counts['CML'];
            $totDbi += $counts['DBI'];
            $totAfml += $counts['AFML'];
            $grandTotal += $counts['TOTAL'];

            $rows->push([
                $no++,
                $sta,
                $counts['WO'],
                $counts['DMI'],
                $counts['NSRDI'],
                $counts['CML'],
                $counts['DBI'],
                $counts['AFML'],
                $counts['TOTAL'],
            ]);
        }

        $footerRow = ['', 'TOTAL OVERALL', $totWo, $totDmi, $totNsrdi, $totCml, $totDbi, $totAfml, $grandTotal];

        return new DetailDataSheet(
            $rows,
            ['NO', 'STATION', 'TOTAL WO', 'TOTAL DMI', 'TOTAL NSRDI', 'TOTAL CML', 'TOTAL DBI', 'TOTAL AFML', 'GRAND TOTAL'],
            'Summary CBM',
            $footerRow
        );
    }

    /** @return array<int, DetailDataSheet> */
    private function insightSheets(): array
    {
        try {
            $user = auth()->user();
            $stations = $user ? DashboardScope::for($user)->stations : null;
            $d = app(OperationalInsights::class)->build(ReportPeriod::day(Carbon::parse($this->date)), $stations);
        } catch (\Throwable $e) {
            report($e);

            return [];
        }

        $sheets = [];
        $mods = ['wo' => 'WO', 'dmi' => 'DMI', 'nsrdi' => 'NSRDI'];

        foreach (['byWg' => ['Pivot WG', 'WG'], 'byAoc' => ['Pivot AOC', 'OPERATOR / AOC']] as $key => [$title, $label]) {
            $rows = collect($d[$key])->map(function ($row, $name) use ($mods) {
                $line = [$name];
                $closed = $total = 0;
                foreach (array_keys($mods) as $m) {
                    $line[] = isset($row[$m]) ? $row[$m]['closed'].' / '.$row[$m]['total'] : '-';
                    $closed += $row[$m]['closed'] ?? 0;
                    $total += $row[$m]['total'] ?? 0;
                }
                $line[] = $total ? round($closed / $total * 100).'%' : '-';

                return $line;
            })->values();
            $sheets[] = new DetailDataSheet($rows, [$label, ...array_values($mods), '% CLOSED'], $title);
        }

        $aging = collect($d['aging'])->map(fn ($row, $bucket) => [$bucket, $row['wo'] ?? 0, $row['dmi'] ?? 0, $row['nsrdi'] ?? 0, array_sum($row)])->values();
        $sheets[] = new DetailDataSheet($aging, ['UMUR OPEN', 'WO', 'DMI', 'NSRDI', 'TOTAL'], 'Umur Open');

        $reasons = collect($d['reasons'])->map(fn ($n, $code) => [$code, $n])->values();
        $sheets[] = new DetailDataSheet($reasons, ['CODE REASON', 'JUMLAH'], 'Reason Open');

        $planned = collect($d['planned'])->map(fn ($r, $sta) => [$sta, $r['planned'], $r['unplanned'], ($r['planned'] + $r['unplanned']) ? round($r['unplanned'] / ($r['planned'] + $r['unplanned']) * 100).'%' : '-'])->values();
        $sheets[] = new DetailDataSheet($planned, ['STATION', 'PLANNED', 'UNPLANNED', '% UNPLANNED'], 'Planned vs Unplanned');

        $mh = collect($d['manHours']['perStation'])->map(fn ($r, $sta) => [$sta, $r['CML']['jobs'] ?? 0, $r['CML']['hours'] ?? 0, $r['DBI']['jobs'] ?? 0, $r['DBI']['hours'] ?? 0])->values();
        $sheets[] = new DetailDataSheet($mh, ['STATION', 'CML JOB', 'CML JAM', 'DBI JOB', 'DBI JAM'], 'Man-hour CML & DBI');

        return $sheets;
    }
}

