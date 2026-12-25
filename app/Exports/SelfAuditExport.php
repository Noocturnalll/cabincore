<?php

namespace App\Exports;

use App\Models\SelfAudit;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SelfAuditExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    use Exportable;

    public function __construct(
        protected string $search = '',
        protected string $stationFilter = '',
        protected string $providerFilter = '',
        protected string $inspectorFilter = ''
    ) {}

    public function collection(): Enumerable
    {
        $query = SelfAudit::with(['defects'])->orderByDesc('plan_date')->orderByDesc('id');

        if ($this->search) {
            $s = trim($this->search);
            $query->where(function ($q) use ($s) {
                $q->where('no_rec', 'like', "%{$s}%")
                    ->orWhere('ac_reg', 'like', "%{$s}%")
                    ->orWhere('room_name', 'like', "%{$s}%")
                    ->orWhere('room_location', 'like', "%{$s}%")
                    ->orWhere('station', 'like', "%{$s}%")
                    ->orWhere('inspector_name', 'like', "%{$s}%")
                    ->orWhere('checklist_no', 'like', "%{$s}%");
            });
        }

        if ($this->stationFilter) {
            $query->where('station', $this->stationFilter);
        }

        if ($this->providerFilter) {
            $query->where('provider', $this->providerFilter);
        }

        if ($this->inspectorFilter !== '') {
            $query->whereRaw('LOWER(TRIM(inspector_name)) = ?', [mb_strtolower(trim($this->inspectorFilter))]);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'NO. REC',
            'AUDIT TYPE',
            'PLAN DATE',
            'PROVIDER',
            'TARGET',
            'LOCATION',
            'STATION',
            'INSPECTOR NAME',
            'INSPECTOR ID',
            'TOTAL SAT',
            'TOTAL UN',
            'SCORE %',
            'COMPLIANCE STATUS',
            'PUBLISHED FINDINGS',
            'CREATED AT',
        ];
    }

    /**
     * @param  SelfAudit  $audit
     */
    public function map($audit): array
    {
        return [
            $audit->no_rec,
            $audit->isRoomAudit() ? 'Room' : 'Aircraft',
            $audit->plan_date ? $audit->plan_date->format('Y-m-d') : '-',
            $audit->provider ?: '-',
            $audit->audit_target_label,
            $audit->isRoomAudit() ? ($audit->room_location ?: '-') : '-',
            $audit->station,
            $audit->inspector_name,
            $audit->inspector_id ?: '-',
            $audit->total_sat ?? 0,
            $audit->total_un ?? 0,
            number_format((float) ($audit->score ?? 0), 2).'%',
            $audit->status ?: '-',
            $audit->total_published_findings ?? 0,
            $audit->created_at ? $audit->created_at->format('Y-m-d H:i') : '-',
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
