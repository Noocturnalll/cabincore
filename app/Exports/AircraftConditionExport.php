<?php

declare(strict_types=1);

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AircraftConditionExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, array<string, mixed>>  $weeklyChampions
     */
    public function __construct(
        private readonly array $rows,
        private readonly string $periodLabel = '',
        private readonly array $weeklyChampions = [],
    ) {}

    /**
     * @return array<int, DetailDataSheet>
     */
    public function sheets(): array
    {
        $headings = [
            'RANK',
            'DELTA RANK',
            'REGISTRASI',
            'NEGARA',
            'AOC',
            'TIPE',
            'STATUS ARMADA',
            'AC SURVEILLANCE',
            'SELF AUDIT',
            'DMI (C/O/DUE)',
            'NSRDI (C/O/DUE)',
            'CML (C/O)',
            'FINDING (C/O/DUE)',
            'BASE SCORE',
            'TOTAL PENALTI',
            'FINAL SCORE',
            'DELTA SKOR',
            'GRADE',
            'VIP STATUS',
        ];

        $dataRows = [];
        foreach ($this->rows as $row) {
            $rank = $row['rank'] !== null ? (string) $row['rank'] : '-';
            $rankDelta = '-';
            if ($row['rank_delta'] !== null) {
                $delta = (int) $row['rank_delta'];
                $rankDelta = $delta > 0 ? "+{$delta}" : ($delta < 0 ? (string) $delta : '0');
            }

            $scoreDelta = '-';
            if ($row['score_delta'] !== null) {
                $sDelta = round((float) $row['score_delta'], 2);
                $scoreDelta = $sDelta > 0 ? "+{$sDelta}" : (string) $sDelta;
            }

            $dmi = $row['dmi'];
            $nsrdi = $row['nsrdi'];
            $cml = $row['cml'];
            $ict = $row['ict'];

            $dataRows[] = [
                $rank,
                $rankDelta,
                (string) $row['reg'],
                (string) ($row['country_label'] ?? $row['country_name'] ?? '-'),
                (string) $row['aoc'],
                (string) ($row['type'] ?: '-'),
                (string) $row['status'],
                $row['acsc_score'] !== null ? round((float) $row['acsc_score'], 2) : '-',
                $row['self_audit_score'] !== null ? round((float) $row['self_audit_score'], 2) : '-',
                "{$dmi['closed']}/{$dmi['open']}/{$dmi['overdue']}",
                "{$nsrdi['closed']}/{$nsrdi['open']}/{$nsrdi['overdue']}",
                "{$cml['closed']}/{$cml['open']}",
                "{$ict['closed']}/{$ict['open']}/{$ict['overdue']}",
                round((float) $row['base_score'], 2),
                round((float) $row['total_penalty'], 2),
                round((float) $row['final_score'], 2),
                $scoreDelta,
                (string) $row['grade'],
                (string) $row['vip_label'],
            ];
        }

        $sheets = [
            new DetailDataSheet('AC Condition', $headings, $dataRows),
        ];

        if ($this->weeklyChampions !== []) {
            $weeklyHeadings = [
                'MINGGU',
                'PERIODE',
                '#1 PEMIMPIN (REG & SKOR)',
                '#2 (REG & SKOR)',
                '#3 (REG & SKOR)',
                'VIP READY (GRADE A)',
                'RATA-RATA SKOR',
            ];

            $weeklyRows = [];
            foreach ($this->weeklyChampions as $w) {
                $podium = $w['podium'] ?? [];
                $formatSpot = static function (?array $spot): string {
                    if ($spot === null) {
                        return '-';
                    }

                    return sprintf('%s (%.2f | %s)', $spot['reg'], (float) $spot['final_score'], $spot['grade']);
                };

                $weeklyRows[] = [
                    (string) ($w['short_label'] ?? ''),
                    (string) ($w['label'] ?? $this->periodLabel),
                    $formatSpot($podium[0] ?? null),
                    $formatSpot($podium[1] ?? null),
                    $formatSpot($podium[2] ?? null),
                    (int) ($w['vip_ready_count'] ?? 0),
                    round((float) ($w['avg_score'] ?? 0), 2),
                ];
            }

            $sheets[] = new DetailDataSheet('Weekly Leaders', $weeklyHeadings, $weeklyRows);
        }

        return $sheets;
    }
}
