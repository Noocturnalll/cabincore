<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Services\Roster\RosterManpowerService;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class RosterDailyExport implements Export, WithMultipleSheets
{
    /** @param string|array<int, string>|null $station */
    public function __construct(
        protected string $date,
        protected string|array|null $station = null,
        protected ?string $team = null,
        protected ?string $categoryFilter = null,
        protected string $search = ''
    ) {}

    /** @return array<int, object> */
    public function sheets(): array
    {
        $daily = app(RosterManpowerService::class)->dailySummary(
            $this->date,
            $this->station,
            $this->team,
            $this->categoryFilter,
            $this->search
        );

        $kpis = $daily['kpis'];
        $stationLabel = is_array($this->station)
            ? (empty($this->station) ? 'None' : implode(', ', $this->station))
            : ($this->station ?: 'All Stations');
        $metadata = [
            'Roster Date' => $daily['date'],
            'Station Filter' => $stationLabel,
            'Team Filter' => $this->team ?: 'All Teams',
            'Category Filter' => $this->categoryFilter ?: 'All Statuses',
            'Search Query' => $this->search ?: 'All Staff',
            'Total Roster MP' => number_format((int) $kpis['employees']),
            'Active Working MP' => number_format((int) $kpis['working'])." (P:{$kpis['pagi']} / S:{$kpis['siang']} / M:{$kpis['malam']})",
            'TR / SPD / ASM' => "{$kpis['training']} / {$kpis['spd']} / {$kpis['assessment']}",
            'OFF / Leave / Sick' => "{$kpis['off']} / {$kpis['cuti']} / {$kpis['sakit']}",
            'DR Linked / Mismatch' => "{$kpis['linked_dr']} / {$kpis['mismatch']}",
            'Exported At' => now()->format('d M Y H:i:s'),
        ];

        $stationHeaders = array_merge(
            ['STATION'],
            $daily['teams'],
            ['MORNING', 'AFTERNOON', 'NIGHT', 'WORKING MP', 'TR', 'SPD', 'ASM', 'OFF/C/S', 'DR ACTIVE', 'MISMATCH']
        );
        $stationRows = [];
        foreach ($daily['stations'] as $s) {
            $row = [$s['station']];
            foreach ($daily['teams'] as $tm) {
                $row[] = (int) ($s['teams'][$tm]['total'] ?? 0);
            }
            $row[] = (int) $s['pagi'];
            $row[] = (int) $s['siang'];
            $row[] = (int) $s['malam'];
            $row[] = (int) $s['working_total'];
            $row[] = (int) $s['training'];
            $row[] = (int) $s['spd'];
            $row[] = (int) $s['assessment'];
            $row[] = (int) ($s['off'] + $s['cuti'] + $s['sakit']);
            $row[] = (int) $s['dr_active'];
            $row[] = (int) $s['mismatch'];
            $stationRows[] = $row;
        }

        $empRows = collect($daily['employees'])->map(static fn (array $emp): array => [
            $emp['work_date'],
            $emp['employee_id'],
            $emp['employee_name'],
            $emp['division'] ?? '-',
            $emp['station'],
            $emp['position'],
            $emp['team'],
            $emp['shift_code'],
            $emp['shift'] ?: $emp['category'],
            (int) ($emp['dr']['cbm'] ?? 0),
            (int) ($emp['dr']['painting'] ?? 0),
            (int) ($emp['dr']['aiec'] ?? 0),
            round((float) ($emp['dr']['man_hour'] ?? 0), 2),
            ! empty($emp['mismatch']) ? 'YES' : 'NO',
            $emp['notes'] ?: '-',
        ]);

        $unmatchedRows = collect($daily['unmatched_dr'])->map(static fn (array $u): array => [
            $u['ref'] ?? '-',
            $u['date'] ?? '-',
            $u['station'] ?? '-',
            $u['module'] ?? '-',
            $u['doc_no'] ?? '-',
        ]);

        return [
            new PivotRekapSheet(
                'Summary Pivot',
                'DAILY ROSTER & MANPOWER SUMMARY - '.$daily['date'],
                $metadata,
                [
                    [
                        'title' => '1. Station Breakdown by Team & Shift Category',
                        'headers' => $stationHeaders,
                        'rows' => $stationRows,
                    ],
                ]
            ),
            new DetailDataSheet(
                'Daily Roster Detail',
                ['DATE', 'ID', 'NAME', 'DIVISION', 'STATION', 'POSITION', 'TEAM', 'CODE', 'STATUS / SHIFT', 'DR CBM', 'DR PAINT', 'DR AIEC', 'MAN HOUR', 'MISMATCH', 'NOTES'],
                $empRows
            ),
            new DetailDataSheet(
                'Unmatched DR Crew',
                ['REF ID / NAME', 'DATE', 'STATION', 'MODULE', 'DOCUMENT'],
                $unmatchedRows
            ),
        ];
    }
}
