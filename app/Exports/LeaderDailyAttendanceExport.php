<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use App\Livewire\Modules\Attendance\LeaderDailyCheckin;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class LeaderDailyAttendanceExport implements Export, WithMultipleSheets
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<int, array<string, mixed>>  $complianceRows
     */
    public function __construct(
        protected string $workDate,
        protected Collection $rows,
        protected array $complianceRows,
    ) {}

    /**
     * @return array<int, DetailDataSheet>
     */
    public function sheets(): array
    {
        $detailRows = $this->rows->values()->map(function (array $row, int $index): array {
            $code = (string) ($row['status_code'] ?? '');
            $statusLabel = $code !== '' && isset(LeaderDailyCheckin::STATUS_OPTIONS[$code])
                ? LeaderDailyCheckin::STATUS_OPTIONS[$code]['full']
                : 'Pending';

            return [
                $index + 1,
                $this->workDate,
                (string) ($row['station'] ?? ''),
                (string) ($row['unit_label'] ?? ''),
                (string) ($row['nik'] ?? ''),
                (string) ($row['name'] ?? ''),
                (string) ($row['position'] ?? ''),
                (string) ($row['shift'] ?? ''),
                (string) ($row['shift_code'] ?? ''),
                (string) ($row['time_range'] ?? ''),
                $code !== '' ? $code : '-',
                $statusLabel,
                (string) ($row['notes'] ?? ''),
            ];
        });

        $complianceData = collect($this->complianceRows)->map(function (array $g): array {
            return [
                (string) ($g['station'] ?? ''),
                (string) ($g['unit_label'] ?? ''),
                (int) ($g['scheduled'] ?? 0),
                (int) ($g['recorded'] ?? 0),
                (int) ($g['pending'] ?? 0),
                (int) ($g['H'] ?? 0),
                (int) ($g['S'] ?? 0),
                (int) ($g['SPD'] ?? 0),
                (int) ($g['ASM'] ?? 0),
                (int) ($g['C'] ?? 0),
                number_format((float) ($g['completion_pct'] ?? 0), 1).'%',
                (string) ($g['status_label'] ?? 'Pending'),
            ];
        });

        $totScheduled = collect($this->complianceRows)->sum('scheduled');
        $totRecorded = collect($this->complianceRows)->sum('recorded');
        $totPending = collect($this->complianceRows)->sum('pending');
        $totPct = $totScheduled > 0 ? number_format(round(($totRecorded / $totScheduled) * 100, 1), 1).'%' : '0.0%';

        $complianceFooter = [
            'TOTAL',
            'All Units',
            (int) $totScheduled,
            (int) $totRecorded,
            (int) $totPending,
            (int) collect($this->complianceRows)->sum('H'),
            (int) collect($this->complianceRows)->sum('S'),
            (int) collect($this->complianceRows)->sum('SPD'),
            (int) collect($this->complianceRows)->sum('ASM'),
            (int) collect($this->complianceRows)->sum('C'),
            $totPct,
            $totPending === 0 && $totScheduled > 0 ? 'Complete' : 'Pending',
        ];

        return [
            new DetailDataSheet(
                'Daily Attendance',
                [
                    'No',
                    'Date',
                    'Station',
                    'Unit',
                    'Employee ID',
                    'Employee Name',
                    'Position',
                    'Shift',
                    'Shift Code',
                    'Time Range',
                    'Status Code',
                    'Status',
                    'Notes',
                ],
                $detailRows,
            ),
            new DetailDataSheet(
                'Station Compliance',
                [
                    'Station',
                    'Unit',
                    'Scheduled',
                    'Recorded',
                    'Pending',
                    'Present (H)',
                    'Sick (S)',
                    'Business Trip (SPD)',
                    'Assessment (ASM)',
                    'Leave (C)',
                    'Completion (%)',
                    'Compliance Status',
                ],
                $complianceData,
                $complianceFooter,
            ),
        ];
    }
}
