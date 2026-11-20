<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class WorkforceAlertsExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $alerts
     * @param  array<string, mixed>  $leaveSummary
     * @param  array<int, array<string, mixed>>  $pendingRows
     * @param  array<int, array<string, mixed>>  $resolvedRows
     * @param  array<int, array<string, mixed>>  $cutiRows
     * @param  array<int, array<string, mixed>>  $sakitRows
     * @param  array<string, string>  $metadata
     */
    public function __construct(
        protected string $from,
        protected string $to,
        protected array $alerts,
        protected array $leaveSummary,
        protected array $pendingRows,
        protected array $resolvedRows,
        protected array $cutiRows,
        protected array $sakitRows,
        protected array $metadata = []
    ) {}

    /** @return array<int, object> */
    public function sheets(): array
    {
        $summary = $this->alerts['summary'] ?? [];
        $meta = array_merge([
            'Reconciliation Window' => "{$this->from} to {$this->to}",
            'Scheduled Working' => number_format((int) ($summary['total_scheduled'] ?? 0)),
            'Recorded in DR' => number_format((int) ($summary['recorded_dr'] ?? 0)),
            'Unrecorded Alerts (Open)' => number_format((int) ($summary['unresolved'] ?? 0)),
            'Verified Present' => number_format((int) ($summary['recording_error'] ?? 0)),
            'Leave (C) / Sick (S)' => number_format((int) ($this->leaveSummary['cuti_count'] ?? 0)).' / '.number_format((int) ($this->leaveSummary['sakit_count'] ?? 0)),
            'Exported At' => now()->format('d M Y H:i:s'),
        ], $this->metadata);

        $pendingCollection = collect($this->pendingRows)->map(static fn (array $r): array => [
            'station' => strtoupper(trim((string) ($r['station'] ?? '-'))) ?: '-',
            'shift_code' => strtoupper(trim((string) ($r['shift_code'] ?? '-'))) ?: '-',
            'dr_state' => ! empty($r['station_has_dr']) ? 'Station DR Uploaded · Missing' : 'No Station DR',
        ]);

        $resolvedCollection = collect($this->resolvedRows)->map(static fn (array $r): array => [
            'station' => strtoupper(trim((string) ($r['station'] ?? '-'))) ?: '-',
            'resolution_label' => $r['resolution_label'] ?? ($r['resolution_type'] ?? '-'),
        ]);

        $tables = [
            PivotBuilder::buildMatrix(
                $pendingCollection,
                'station',
                'dr_state',
                ['Station DR Uploaded · Missing', 'No Station DR'],
                'Station',
                '1. Pending Unrecorded Alerts by Station'
            ),
            PivotBuilder::buildMatrix(
                $resolvedCollection,
                'station',
                'resolution_label',
                [],
                'Station',
                '2. Verified Discrepancy Resolutions by Station'
            ),
        ];

        $pendingDetail = collect($this->pendingRows)->map(static fn (array $al): array => [
            $al['work_date'] ?? '-',
            $al['employee_id'] ?? '-',
            $al['employee_name'] ?? '-',
            $al['division'] ?? '-',
            $al['station'] ?? '-',
            $al['position'] ?? '-',
            $al['team'] ?? '-',
            $al['shift_code'] ?? '-',
            $al['shift'] ?? '-',
            ! empty($al['station_has_dr']) ? 'Station DR Uploaded · Staff Missing' : 'No Station DR Uploaded',
            $al['attendance_hint'] ?? '-',
        ]);

        $resolvedDetail = collect($this->resolvedRows)->map(static fn (array $res): array => [
            $res['work_date'] ?? '-',
            $res['employee_id'] ?? '-',
            $res['employee_name'] ?? '-',
            $res['division'] ?? '-',
            $res['station'] ?? '-',
            $res['position'] ?? '-',
            $res['team'] ?? '-',
            $res['roster_shift_code'] ?? '-',
            $res['resolution_label'] ?? ($res['resolution_type'] ?? '-'),
            $res['notes'] ?? '-',
            $res['resolved_by'] ?? '-',
            $res['resolved_at'] ?? '-',
        ]);

        $leaveCombined = collect($this->cutiRows)
            ->map(static fn (array $item): array => [
                'Leave (C)',
                $item['work_date'] ?? '-',
                $item['employee_id'] ?? '-',
                $item['employee_name'] ?? '-',
                $item['division'] ?? '-',
                $item['station'] ?? '-',
                $item['position'] ?? '-',
                $item['team'] ?? '-',
                $item['code'] ?? 'C',
                $item['source'] ?? '-',
                $item['notes'] ?? '-',
            ])
            ->merge(
                collect($this->sakitRows)->map(static fn (array $item): array => [
                    'Sick Leave (S)',
                    $item['work_date'] ?? '-',
                    $item['employee_id'] ?? '-',
                    $item['employee_name'] ?? '-',
                    $item['division'] ?? '-',
                    $item['station'] ?? '-',
                    $item['position'] ?? '-',
                    $item['team'] ?? '-',
                    $item['code'] ?? 'S',
                    $item['source'] ?? '-',
                    $item['notes'] ?? '-',
                ])
            );

        return [
            new PivotRekapSheet('Summary Pivot', 'WORKFORCE ALERTS & LEAVE RECONCILIATION', $meta, $tables),
            new DetailDataSheet(
                'Pending Alerts',
                ['DATE', 'ID', 'NAME', 'DIVISION', 'STATION', 'POSITION', 'TEAM', 'ROSTER CODE', 'SHIFT', 'DR CHECK', 'ATTENDANCE HINT'],
                $pendingDetail
            ),
            new DetailDataSheet(
                'Resolved Log',
                ['DATE', 'ID', 'NAME', 'DIVISION', 'STATION', 'POSITION', 'TEAM', 'ORIGINAL SHIFT', 'RESOLUTION', 'NOTES', 'VERIFIED BY', 'VERIFIED AT'],
                $resolvedDetail
            ),
            new DetailDataSheet(
                'Leave & Sick Leave',
                ['TYPE', 'DATE', 'ID', 'NAME', 'DIVISION', 'STATION', 'POSITION', 'TEAM', 'CODE', 'SOURCE', 'NOTES'],
                $leaveCombined
            ),
        ];
    }
}
