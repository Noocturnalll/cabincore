<?php

namespace App\Exports;

use App\Models\AssetRequest;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AssetRequestsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    use Exportable;

    public function __construct(
        protected string $search = '',
        protected string $statusFilter = '',
        protected string $userTypeFilter = ''
    ) {}

    public function collection(): Enumerable
    {
        $query = AssetRequest::query()->orderByDesc('id');

        if ($this->search) {
            $s = trim($this->search);
            $query->where(function ($q) use ($s) {
                $q->where('request_no', 'like', "%{$s}%")
                    ->orWhere('title', 'like', "%{$s}%")
                    ->orWhere('item_type', 'like', "%{$s}%")
                    ->orWhere('requester_name', 'like', "%{$s}%")
                    ->orWhere('requester_id_number', 'like', "%{$s}%")
                    ->orWhere('room_name', 'like', "%{$s}%")
                    ->orWhere('remarks', 'like', "%{$s}%");
            });
        }

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        if ($this->userTypeFilter) {
            $query->where('user_type', $this->userTypeFilter);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'NO',
            'BARCODE / KODE PENGAJUAN',
            'TANGGAL PENGAJUAN',
            'NAMA PEMOHON',
            'ID NUMBER',
            'NAMA BARANG',
            'TIPE BARANG',
            'BRAND',
            'COLOR',
            'YEAR',
            'ROOM NAME',
            'ROOM CODE',
            'USER TYPE',
            'STATUS REALISASI',
            'CATATAN',
        ];
    }

    /**
     * @param  AssetRequest  $req
     */
    public function map($req): array
    {
        static $no = 0;
        $no++;

        return [
            $no,
            $req->request_no ?: '-',
            $req->request_date ? $req->request_date->format('Y-m-d H:i') : '-',
            $req->requester_name ?: '-',
            $req->requester_id_number ?: '-',
            $req->title,
            $req->item_type ?: '-',
            $req->brand ?: '-',
            $req->color ?: '-',
            $req->year ?: '-',
            $req->room_name ?: '-',
            $req->room_code ?: '-',
            $req->user_type ?: 'PUBLIC',
            $req->status,
            $req->remarks ?: '-',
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
