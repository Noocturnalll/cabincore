<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Services\Roster\RosterManpowerService;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class RosterWeeklyExport implements Export, WithMultipleSheets
{
    /** @param string|array<int, string>|null $station */
    public function __construct(
        protected string $date,
        protected string|array|null $station = null,
        protected ?string $team = null,
        protected ?string $aoc = null
    ) {}

    /** @return array<int, object> */
    public function sheets(): array
    {
        $weekly = app(RosterManpowerService::class)->weeklySummary($this->date, $this->station, $this->team, null, $this->aoc);
        $kpis = $weekly['kpis'];
        $stationLabel = is_array($this->station)
            ? (empty($this->station) ? 'None' : implode(', ', $this->station))
            : ($this->station ?: 'All Stations');

        $metadata = [
            'Week Window' => "Week {$weekly['week_number']} ({$weekly['from']} to {$weekly['to']})",
            'Station Filter' => $stationLabel,
            'Team Filter' => $this->team ?: 'All Teams',
            'AOC Filter (AIEC CGK)' => $this->aoc ?: 'All AOC',
            'Unique Headcount' => number_format((int) $kpis['employees']),
            'Working Man-Days' => number_format((int) $kpis['working'])." (Avg {$kpis['avg_working_per_day']} MP/day)",
            'TR / SPD / ASM Man-Days' => "{$kpis['training']} / {$kpis['spd']} / {$kpis['assessment']}",
            'OFF / Leave / Sick' => "{$kpis['off']} / {$kpis['cuti']} / {$kpis['sakit']}",
            'DR Linked / Mismatch' => "{$kpis['linked_dr']} / {$kpis['mismatch']}",
            'Exported At' => now()->format('d M Y H:i:s'),
        ];

        $dayRows = [];
        foreach ($weekly['days'] as $day) {
            $dayRows[] = [
                $day['date'],
                $day['label'],
                (int) $day['working'],
                (int) $day['pagi'],
                (int) $day['siang'],
                (int) $day['malam'],
                (int) $day['training'],
                (int) $day['spd'],
                (int) $day['assessment'],
                (int) ($day['off'] + $day['cuti'] + $day['sakit']),
                (int) $day['cbm_dr'],
                (int) $day['painting_dr'],
                (int) $day['aiec_dr'],
                (int) $day['mismatch'],
            ];
        }

        $stationRows = collect($weekly['stations'])->map(static fn (array $s): array => [
            $s['station'],
            (int) $s['headcount'],
            (int) $s['working'],
            $s['avg_working_per_day'],
            (int) $s['pagi'],
            (int) $s['siang'],
            (int) $s['malam'],
            (int) $s['training'],
            (int) $s['spd'],
            (int) $s['assessment'],
            (int) $s['off'],
            (int) $s['cuti'],
            (int) $s['sakit'],
            (int) $s['linked_dr'],
            (int) $s['mismatch'],
        ]);

        $pivotTables = [
            [
                'title' => "1. Daily Breakdown ({$weekly['from']} to {$weekly['to']})",
                'headers' => ['DATE', 'DAY', 'WORKING MP', 'MORNING', 'AFTERNOON', 'NIGHT', 'TR', 'SPD', 'ASM', 'OFF/C/S', 'DR CBM', 'DR PAINT', 'DR AIEC', 'MISMATCH'],
                'rows' => $dayRows,
            ],
        ];
        if (! empty($weekly['aiec_cgk_aoc_summary']['has_data'])) {
            $aocRows = [];
            foreach ($weekly['aiec_cgk_aoc_summary']['rows'] as $ar) {
                $aocRows[] = [
                    $ar['label'],
                    (int) $ar['headcount'],
                    (int) $ar['working'],
                    round((float) $ar['working'] / 7, 1),
                    (int) $ar['pagi'],
                    (int) $ar['siang'],
                    (int) $ar['malam'],
                    (int) $ar['training'],
                    (int) $ar['spd'],
                    (int) $ar['assessment'],
                    (int) ($ar['off'] + $ar['cuti'] + $ar['sakit']),
                    (int) $ar['dr_active'],
                    (int) $ar['mismatch'],
                ];
            }
            $pivotTables[] = [
                'title' => '2. AIEC CGK Manpower Recap by AOC (JT / ID / IU / DCE)',
                'headers' => ['AOC', 'HEADCOUNT', 'WORKING MAN-DAYS', 'AVG MP/DAY', 'MORNING', 'AFTERNOON', 'NIGHT', 'TR', 'SPD', 'ASM', 'OFF/C/S', 'DR ACTIVE', 'MISMATCH'],
                'rows' => $aocRows,
            ];
        }

        return [
            new PivotRekapSheet(
                'Summary Pivot',
                "WEEKLY ROSTER & MANPOWER SUMMARY - WEEK {$weekly['week_number']}",
                $metadata,
                $pivotTables
            ),
            new DetailDataSheet(
                'Station Weekly Summary',
                ['STATION', 'HEADCOUNT', 'WORKING MAN-DAYS', 'AVG MP/DAY', 'MORNING', 'AFTERNOON', 'NIGHT', 'TR', 'SPD', 'ASM', 'OFF', 'LEAVE (C)', 'SICK (S)', 'DR ACTIVE', 'MISMATCH'],
                $stationRows
            ),
        ];
    }
}
