<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Services\Roster\RosterManpowerService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class WorkforceRequestsExport implements Export, WithMultipleSheets
{
    /**
     * @param  Collection<int, RosterScheduleRequest>  $requests
     * @param  array<string, string>  $metadata
     * @param  Collection<int, RosterEntry>|null  $syncedRosterLog
     */
    public function __construct(
        protected Collection $requests,
        protected array $metadata = [],
        protected string $reportTitle = 'WORKFORCE SCHEDULE REQUESTS (TR / SPD / ASM)',
        protected string $detailSheetTitle = 'Request Detail',
        protected ?Collection $syncedRosterLog = null
    ) {}

    /** @return array<int, object> */
    public function sheets(): array
    {
        $manpower = app(RosterManpowerService::class);
        $niks = $this->requests->pluck('employee_nik')->all();
        if ($this->syncedRosterLog !== null) {
            $niks = array_merge($niks, $this->syncedRosterLog->pluck('employee_id')->all());
        }
        $profileMap = $manpower->resolveEmployeeProfileMap($niks);

        $rows = $this->requests->map(function (RosterScheduleRequest $req) use ($profileMap): array {
            $nikKey = strtoupper(trim((string) $req->employee_nik));
            $div = $req->relationLoaded('employee') && $req->employee?->division?->name
                ? $req->employee->division->name
                : ($profileMap[$nikKey]['division'] ?? '-');

            return [
                'request_no' => $req->request_no,
                'module' => $req->moduleLabel(),
                'target_code' => $req->target_code,
                'employee_nik' => $req->employee_nik ?: '-',
                'employee_name' => $req->employee_name ?: '-',
                'division' => $div,
                'station' => strtoupper(trim((string) $req->station)),
                'origin_station' => $req->origin_station ? strtoupper(trim((string) $req->origin_station)) : '-',
                'team' => $req->team ?: '-',
                'start_date' => $req->start_date?->toDateString() ?? '-',
                'end_date' => $req->end_date?->toDateString() ?? '-',
                'days' => $req->dayCount(),
                'title' => $req->title,
                'category' => $req->category ?: '-',
                'location' => $req->location ?: '-',
                'transport_mode' => $req->transport_mode ?: '-',
                'reference_no' => $req->reference_no ?: '-',
                'status' => $req->statusLabel(),
                'roster_synced_at' => $req->roster_synced_at?->format('Y-m-d H:i') ?? 'Not Applied',
                'requester' => $req->requester?->name ?? '-',
                'reviewer' => $req->status === RosterScheduleRequest::STATUS_APPROVED
                    ? ($req->approver?->name ?? '-')
                    : ($req->status === RosterScheduleRequest::STATUS_REJECTED ? ($req->rejector?->name ?? '-') : '-'),
                'notes' => trim(($req->notes ? $req->notes.' ' : '').($req->decision_notes ? '['.$req->decision_notes.']' : '')) ?: '-',
            ];
        });

        $meta = array_merge([
            'Total Requests' => number_format($rows->count()).' records',
            'Exported At' => now()->format('d M Y H:i:s'),
        ], $this->metadata);

        $tables = [
            PivotBuilder::buildMatrix(
                $rows,
                'module',
                'status',
                ['Pending Approval', 'Approved', 'Rejected', 'Cancelled'],
                'Module',
                '1. Matrix Summary: Module vs Approval Status'
            ),
            PivotBuilder::buildMatrix(
                $rows,
                'station',
                'status',
                ['Pending Approval', 'Approved', 'Rejected', 'Cancelled'],
                'Station',
                '2. Matrix Summary: Station vs Approval Status'
            ),
        ];

        $headings = [
            'REQUEST NO',
            'MODULE',
            'ROSTER CODE',
            'ID',
            'NAME',
            'DIVISION',
            'STATION',
            'ORIGIN STATION',
            'TEAM',
            'START DATE',
            'END DATE',
            'DAYS',
            'TITLE / PURPOSE',
            'CATEGORY',
            'DESTINATION / LOCATION',
            'TRANSPORT MODE',
            'REFERENCE NO',
            'STATUS',
            'ROSTER SYNCED AT',
            'REQUESTED BY',
            'APPROVED / REJECTED BY',
            'NOTES',
        ];

        $detailRows = $rows->map(static fn (array $r): array => [
            $r['request_no'],
            $r['module'],
            $r['target_code'],
            $r['employee_nik'],
            $r['employee_name'],
            $r['division'],
            $r['station'],
            $r['origin_station'],
            $r['team'],
            $r['start_date'],
            $r['end_date'],
            $r['days'],
            $r['title'],
            $r['category'],
            $r['location'],
            $r['transport_mode'],
            $r['reference_no'],
            $r['status'],
            $r['roster_synced_at'],
            $r['requester'],
            $r['reviewer'],
            $r['notes'],
        ]);

        $sheets = [
            new PivotRekapSheet('Summary Pivot', $this->reportTitle, $meta, $tables),
            new DetailDataSheet(substr($this->detailSheetTitle, 0, 31), $headings, $detailRows),
        ];

        if ($this->syncedRosterLog !== null) {
            $logRows = $this->syncedRosterLog->map(function (RosterEntry $re) use ($profileMap): array {
                $nikKey = strtoupper(trim((string) $re->employee_id));

                return [
                    $re->work_date?->toDateString() ?? '-',
                    $re->employee_id ?: '-',
                    $re->employee_name ?: '-',
                    $profileMap[$nikKey]['division'] ?? '-',
                    strtoupper(trim((string) $re->station)) ?: '-',
                    $re->position ?: ($profileMap[$nikKey]['position'] ?? '-'),
                    $re->team ?: '-',
                    $re->shift_code ?: '-',
                    $re->notes ?: '-',
                ];
            });

            $sheets[] = new DetailDataSheet(
                'Synced Roster Log',
                ['DATE', 'ID', 'NAME', 'DIVISION', 'STATION', 'POSITION', 'TEAM', 'ROSTER CODE', 'NOTES'],
                $logRows
            );
        }

        return $sheets;
    }
}
