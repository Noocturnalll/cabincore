<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class RosterDrLinkageExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, array<string, mixed>>  $unmatched
     * @param  array<string, int>  $stats
     * @param  array<string, string>  $metadata
     */
    public function __construct(
        protected string $from,
        protected string $to,
        protected array $rows,
        protected array $unmatched,
        protected array $stats,
        protected array $metadata = []
    ) {}

    /** @return array<int, object> */
    public function sheets(): array
    {
        $meta = array_merge([
            'Linkage Period' => "{$this->from} to {$this->to}",
            'DR Linked MP' => number_format((int) ($this->stats['matched_people'] ?? 0)),
            'CBM / Painting / AIEC Jobs' => ($this->stats['cbm_rows'] ?? 0).' / '.($this->stats['painting_rows'] ?? 0).' / '.($this->stats['aiec_rows'] ?? 0),
            'Unmatched DR Crew' => number_format((int) ($this->stats['unmatched_refs'] ?? 0)),
            'Exported At' => now()->format('d M Y H:i:s'),
        ], $this->metadata);

        $pivotCollection = collect($this->rows)->map(static fn (array $r): array => [
            'station' => strtoupper(trim((string) ($r['station'] ?? '-'))) ?: '-',
            'mismatch_flag' => ((int) ($r['mismatch_days'] ?? 0)) > 0 ? 'Has Mismatch' : 'Aligned',
        ]);

        $tables = [
            PivotBuilder::buildMatrix(
                $pivotCollection,
                'station',
                'mismatch_flag',
                ['Aligned', 'Has Mismatch'],
                'Station',
                '1. Roster vs Daily Report Alignment by Station'
            ),
        ];

        $detailRows = collect($this->rows)->map(static fn (array $r): array => [
            $r['employee_id'],
            $r['employee_name'],
            $r['division'] ?? '-',
            $r['station'],
            $r['team'],
            $r['position'],
            (int) $r['working_days'],
            (int) $r['training_days'],
            (int) $r['spd_days'],
            (int) $r['assessment_days'],
            (int) $r['off_leave_days'],
            (int) $r['cbm_jobs'],
            (int) $r['painting_jobs'],
            (int) $r['aiec_jobs'],
            round((float) $r['total_hours'], 2),
            (int) $r['active_dr_days'],
            (int) $r['mismatch_days'],
        ]);

        $unmatchedRows = collect($this->unmatched)->map(static fn (array $u): array => [
            $u['ref'] ?? '-',
            $u['date'] ?? '-',
            $u['station'] ?? '-',
            $u['module'] ?? '-',
            $u['doc_no'] ?? '-',
        ]);

        return [
            new PivotRekapSheet('Summary Pivot', 'ROSTER VS DAILY REPORT LINKAGE', $meta, $tables),
            new DetailDataSheet(
                'Employee DR Linkage',
                ['ID', 'NAME', 'DIVISION', 'STATION', 'TEAM', 'POSITION', 'WORKING DAYS', 'TR DAYS', 'SPD DAYS', 'ASM DAYS', 'OFF/C/S DAYS', 'DR CBM', 'DR PAINT', 'DR AIEC', 'MAN HOUR', 'ACTIVE DR DAYS', 'MISMATCH DAYS'],
                $detailRows
            ),
            new DetailDataSheet(
                'Unmatched DR Crew',
                ['REF ID / NAME', 'DATE', 'STATION', 'MODULE', 'DOCUMENT'],
                $unmatchedRows
            ),
        ];
    }
}
