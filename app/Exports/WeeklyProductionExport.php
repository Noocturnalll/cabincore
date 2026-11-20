<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** The weekly meeting workbook: one sheet per document type and AOC, station x day, deploy / closed, capacity. */
class WeeklyProductionExport implements Export, WithMultipleSheets
{
    /** @param  array<string, array<string, mixed>>  $weeks  document => WeeklyProduction::build() */
    public function __construct(private array $weeks) {}

    public function sheets(): array
    {
        $sheets = [];
        foreach ($this->weeks as $doc => $week) {
            $headings = ['STATION', 'CAPACITY / DAY'];
            foreach ($week['days'] as $d) {
                $label = Carbon::parse($d)->format('d M');
                $headings[] = "{$label} DEPLOY";
                $headings[] = "{$label} CLOSED";
            }
            array_push($headings, 'TOTAL DEPLOY', 'TOTAL CLOSED', 'AVG/DAY', 'ACHIEVEMENT %');

            foreach ($week['aocs'] as $aoc => $a) {
                $rows = collect($a['stations'])->map(fn ($r, $sta) => $this->line($sta, $r, $week['days']))->values();
                $rows->push($this->line('GRAND TOTAL', $a, $week['days']));
                $sheets[] = new DetailDataSheet($rows, $headings, "{$doc} {$aoc}");
            }
        }

        return $sheets;
    }

    private function line(string $label, array $r, array $days): array
    {
        $line = [$label, $r['per_day']];
        foreach ($days as $d) {
            $line[] = $r['days'][$d]['deploy'];
            $line[] = $r['days'][$d]['closed'];
        }
        $avgDay = round(($r['closed'] ?? 0) / 7, 1);
        array_push($line, $r['deploy'], $r['closed'], $avgDay, $r['pct'] ?? '');

        return $line;
    }
}
