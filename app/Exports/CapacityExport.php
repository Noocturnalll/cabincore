<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class CapacityExport implements Export, WithMultipleSheets
{
    /** @param  array<string, mixed>  $dataset */
    public function __construct(protected array $dataset) {}

    public function sheets(): array
    {
        $dayStr = $this->dataset['day']->format('Y-m-d');
        $stationFilter = (string) ($this->dataset['stationFilter'] ?? '');
        $hasReport = (bool) ($this->dataset['hasReport'] ?? false);
        $division = strtoupper((string) ($this->dataset['division'] ?? 'cbm'));

        $metadata = [
            'Report Date' => $dayStr,
            'Active Division Tab' => $division,
            'Data Source' => $hasReport ? 'Archived Report Snapshot' : 'Live Master Station Template',
            'Station Filter' => $stationFilter !== '' ? $stationFilter : 'All Stations',
            'Exported At' => now()->format('d M Y H:i:s'),
        ];

        $capacityData = $this->dataset['capacityData'] ?? [];
        $targets = $this->dataset['targets'] ?? [];
        $nsrdiTotals = $this->dataset['nsrdiTotals'] ?? [];
        $rosterDeductions = $this->dataset['rosterDeductions'] ?? [];
        $aiecCapabilities = $this->dataset['aiecCapabilities'] ?? [];
        $aiecDone = $this->dataset['aiecDone'] ?? [];
        $paintingStations = $this->dataset['paintingStations'] ?? [];
        $paintingLogs = $this->dataset['paintingLogs'] ?? [];

        // Summary Table 1: CBM Region Pivot
        $regionRows = [];
        $totStations = 0;
        $totDay = 0;
        $totNight = 0;
        $totPlanned = 0;
        $totAway = 0;
        $totNet = 0;
        $totRon = 0;
        $totNsrdi = 0;

        foreach ($capacityData as $kh => $rows) {
            $rStations = count($rows);
            $rDay = 0;
            $rNight = 0;
            $rPlanned = 0;
            $rAway = 0;
            $rNet = 0;
            $rRon = 0;
            $rNsrdi = 0;

            foreach ($rows as $r) {
                $rDay += (int) $r['day'];
                $rNight += (int) $r['night'];
                $rPlanned += (int) ($r['planned'] ?? ((int) $r['day'] + (int) $r['night']));
                $rAway += (int) ($r['away'] ?? 0);
                $rNet += (int) ($r['net'] ?? 0);
                $rRon += array_sum($r['ron']);
                $rNsrdi += (int) ($r['nsrdi']['TOTAL'] ?? 0);
            }

            $regionRows[] = [$kh, $rStations, $rDay, $rNight, $rPlanned, $rAway, $rNet, $rRon, $rNsrdi];
            $totStations += $rStations;
            $totDay += $rDay;
            $totNight += $rNight;
            $totPlanned += $rPlanned;
            $totAway += $rAway;
            $totNet += $rNet;
            $totRon += $rRon;
            $totNsrdi += $rNsrdi;
        }

        // Summary Table 2: NSRDI Targets
        $targetRows = [];
        foreach (['JT', 'IU', 'ID'] as $aoc) {
            $cur = (int) ($nsrdiTotals[$aoc] ?? 0);
            $tgt = (int) ($targets[$aoc] ?? 0);
            $pct = $tgt > 0 ? round(($cur / $tgt) * 100, 1).'%' : '-';
            $gap = $tgt > 0 ? $cur - $tgt : 0;
            $targetRows[] = [$aoc, $cur, $tgt, $pct, $gap];
        }

        // Summary Table 3: Roster Away Deductions
        $awayRows = [];
        $sumTr = 0;
        $sumSpd = 0;
        $sumAsm = 0;
        $sumCuti = 0;
        $sumSakit = 0;
        $sumAll = 0;
        foreach ($rosterDeductions as $sta => $d) {
            if (($d['total_away'] ?? 0) <= 0) {
                continue;
            }
            if ($stationFilter !== '' && strtoupper($stationFilter) !== $sta) {
                continue;
            }
            $awayRows[] = [
                $sta,
                $d['training'],
                $d['spd'],
                $d['assessment'],
                $d['cuti'],
                $d['sakit'],
                $d['total_away'],
            ];
            $sumTr += $d['training'];
            $sumSpd += $d['spd'];
            $sumAsm += $d['assessment'];
            $sumCuti += $d['cuti'];
            $sumSakit += $d['sakit'];
            $sumAll += $d['total_away'];
        }

        $tables = [
            [
                'title' => '1. CBM Region Manpower, RON & NSRDI Summary',
                'headers' => ['KH REGION', 'STATIONS', 'DAY TECH', 'NIGHT TECH', 'PLANNED TECH', 'AWAY (TR/SPD/ASM/C/S)', 'NET ACTIVE TECH', 'TOTAL A/C RON', 'NSRDI CLOSED'],
                'rows' => $regionRows,
                'totalRow' => ['TOTAL', $totStations, $totDay, $totNight, $totPlanned, $totAway, $totNet, $totRon, $totNsrdi],
            ],
            [
                'title' => '2. Daily NSRDI Closed Target vs Actual',
                'headers' => ['AOC', 'NSRDI CLOSED', 'TARGET', 'ACHIEVEMENT', 'VARIANCE'],
                'rows' => $targetRows,
            ],
            [
                'title' => '3. Live Roster Availability Deductions (TR / SPD / ASM / Leave / Sick)',
                'headers' => ['STATION', 'TRAINING (TR)', 'SPD', 'ASSESSMENT (ASM)', 'LEAVE (C)', 'SICK (S)', 'TOTAL AWAY'],
                'rows' => $awayRows ?: [['No away deductions recorded', 0, 0, 0, 0, 0, 0]],
                'totalRow' => ['TOTAL', $sumTr, $sumSpd, $sumAsm, $sumCuti, $sumSakit, $sumAll],
            ],
        ];

        // Sheet 2: CBM Station Detail
        $cbmRows = collect();
        foreach ($capacityData as $kh => $rows) {
            foreach ($rows as $r) {
                $cbmRows->push([
                    $kh,
                    $r['no'],
                    $r['group'],
                    $r['sta'],
                    $r['code_store'],
                    $r['time'],
                    (int) $r['day'],
                    (int) $r['night'],
                    (int) ($r['planned'] ?? ((int) $r['day'] + (int) $r['night'])),
                    (int) ($r['away'] ?? 0),
                    (int) ($r['net'] ?? 0),
                    (int) $r['ron']['JT'],
                    (int) $r['ron']['IW'],
                    (int) $r['ron']['ID'],
                    (int) $r['ron']['IU'],
                    (int) $r['ron']['SL'],
                    (int) $r['ron']['OD'],
                    (int) $r['nsrdi']['JT'],
                    (int) $r['nsrdi']['IW'],
                    (int) $r['nsrdi']['ID'],
                    (int) $r['nsrdi']['IU'],
                    (int) $r['nsrdi']['TOTAL'],
                ]);
            }
        }

        // Sheet 3: AIEC Capability & Capacity Detail
        $aiecRows = collect();
        $no = 1;
        foreach ($aiecCapabilities as $code => $cap) {
            $ded = $rosterDeductions[$code]['total_away'] ?? 0;
            $planMp = (float) ($cap['mp_plan'] ?? 0);
            $netMp = max(0, round($planMp - $ded, 1));
            $aiecRows->push([
                $no++,
                $code,
                $cap['name'],
                $cap['ac_types'],
                $planMp,
                $ded,
                $netMp,
                (int) ($cap['dci_cap'] ?? 0),
                (int) ($aiecDone[$code]['DCI'] ?? 0),
                (int) ($cap['dce_cap'] ?? 0),
                (int) ($aiecDone[$code]['DCE'] ?? 0),
                $cap['notes'] ?? '-',
            ]);
        }

        // Sheet 4: Painting Capacity Detail
        $paintRows = collect();
        $pNo = 1;
        foreach ($paintingStations as $ps) {
            $realP = (int) ($paintingLogs[$ps['code']] ?? 0);
            $ded = $rosterDeductions[$ps['code']]['total_away'] ?? 0;
            $status = $realP >= $ps['target']
                ? 'Target Reached'
                : ($realP > 0 ? "In Progress ({$realP}/{$ps['target']})" : 'Standby / No Jobs');
            $paintRows->push([
                $pNo++,
                $ps['code'],
                $ps['name'],
                $ps['cap'],
                $ded,
                $ps['target'],
                $realP,
                $status,
            ]);
        }

        return [
            new PivotRekapSheet('Summary', 'STATION CAPACITY & TARGET SUMMARY', $metadata, $tables),
            new DetailDataSheet('CBM Capacity', [
                'KH', 'NO', 'GROUP', 'STA', 'CODE STORE', 'WORKING HOURS',
                'DAY TECH', 'NIGHT TECH', 'PLANNED TECH', 'AWAY (TR/SPD/ASM/C/S)', 'NET ACTIVE TECH',
                'RON JT', 'RON IW', 'RON ID', 'RON IU', 'RON SL', 'RON OD',
                'NSRDI JT', 'NSRDI IW', 'NSRDI ID', 'NSRDI IU', 'NSRDI TOTAL',
            ], $cbmRows),
            new DetailDataSheet('AIEC Capability', [
                'NO', 'STATION', 'AIRPORT / STATION', 'FLEET TYPE', 'PLAN MP', 'AWAY MP', 'NET ACTIVE MP',
                'DCI CAP', 'DCI ACTUAL', 'DCE CAP', 'DCE ACTUAL', 'OPERATIONAL NOTES',
            ], $aiecRows),
            new DetailDataSheet('Painting Capacity', [
                'NO', 'STATION', 'LOCATION NAME', 'HANGAR / LINE CAPACITY', 'AWAY MP', 'TARGET JOB', 'NSRDI CLOSED', 'ACHIEVEMENT STATUS',
            ], $paintRows),
        ];
    }
}
