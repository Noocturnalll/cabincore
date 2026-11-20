<?php

namespace App\Exports;

use App\Models\PnInvestigation;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PnInvestigationExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    use Exportable;

    public function __construct(
        protected string $search = '',
        protected string $statusFilter = '',
        protected string $storeFilter = '',
        protected string $stationFilter = ''
    ) {}

    public function collection(): Enumerable
    {
        $query = PnInvestigation::query()->orderByDesc('request_date')->orderByDesc('id');

        if ($this->search) {
            $s = trim($this->search);
            $query->where(function ($q) use ($s) {
                $q->where('ticket_no', 'like', "%{$s}%")
                    ->orWhere('nsrdi_number', 'like', "%{$s}%")
                    ->orWhere('aircraft_registration', 'like', "%{$s}%")
                    ->orWhere('reported_pn', 'like', "%{$s}%")
                    ->orWhere('valid_pn', 'like', "%{$s}%")
                    ->orWhere('part_name', 'like', "%{$s}%")
                    ->orWhere('defect_description', 'like', "%{$s}%");
            });
        }

        if ($this->statusFilter) {
            if ($this->statusFilter === 'Solved') {
                $query->whereIn('status', ['Solved', 'Closed', 'Answered']);
            } else {
                $query->where('status', $this->statusFilter);
            }
        }

        if ($this->storeFilter) {
            $query->where('store_status', $this->storeFilter);
        }

        if ($this->stationFilter) {
            $query->where('station', $this->stationFilter);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'TICKET NO',
            'REQUEST DATE',
            'NSRDI NO',
            'A/C REG',
            'OPERATOR',
            'A/C TYPE',
            'STATION',
            'ISSUE SITUATION',
            'REPORTED P/N',
            'DEFECT DESCRIPTION',
            'VALID P/N',
            'PART NAME',
            'IPC REF',
            'CMM REF',
            'AMM REF',
            'ALTERNATIVE P/N',
            'STORE STATUS',
            'TICKET STATUS',
            'REQUESTED BY',
            'INVESTIGATED BY',
            'ANSWERED AT',
        ];
    }

    /**
     * @param  PnInvestigation  $item
     */
    public function map($item): array
    {
        return [
            $item->ticket_no,
            $item->request_date ? $item->request_date->format('Y-m-d') : '-',
            $item->nsrdi_number ?: '-',
            $item->aircraft_registration ?: '-',
            $item->aoc ?: '-',
            $item->ac_type ?: '-',
            $item->station ?: '-',
            $item->issue_type ?: '-',
            $item->reported_pn ?: '-',
            $item->defect_description ?: '-',
            $item->valid_pn ?: '-',
            $item->part_name ?: '-',
            $item->ipc_ref ?: '-',
            $item->cmm_ref ?: '-',
            $item->amm_ref ?: '-',
            $item->alternate_pn ?: '-',
            $item->store_status ?: 'Waiting Store',
            in_array($item->status, ['Solved', 'Closed', 'Answered'], true) ? 'Solved' : ($item->status ?: 'Open'),
            $item->requested_by ?: '-',
            $item->investigated_by ?: '-',
            $item->answered_at ? $item->answered_at->format('Y-m-d H:i') : '-',
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF1E293B'],
                ],
            ],
        ];
    }
}
