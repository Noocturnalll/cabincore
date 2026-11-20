<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AssetTemplateExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles
{
    use Exportable;

    public function collection(): Collection
    {
        return collect([
            [
                '2026-01-01',
                'CHAIRUL ANWAR',
                '534211',
                'LAPTOP DELL VOSTRO 3400',
                'AST-2026-0001',
                '2026',
                'OFFICE CABIN MAINTENANCE',
                'B.2.1',
                'HITAM',
                'DELL',
                'PERSONAL',
                'VOSTRO 3400 I5 16GB',
            ],
            [
                '2026-01-01',
                '',
                '',
                'MEJA RAPAT OVAL 10 SEAT',
                'AST-2026-0002',
                '2026',
                'MEETING ROOM CABIN',
                'B.1.4',
                'COKLAT',
                'CHITOSE',
                'PUBLIC',
                'MEJA RAPAT KAYU',
            ],
        ]);
    }

    public function headings(): array
    {
        return [
            'TANGGAL',
            'NAMA PEMEGANG',
            'ID NUMBER / NIK',
            'NAMA ASET *',
            'BARCODE / KODE ASET *',
            'TAHUN',
            'LOKASI RUANGAN',
            'KODE RUANGAN',
            'WARNA',
            'MEREK / BRAND',
            'TIPE PEMAKAI',
            'TIPE / SPESIFIKASI',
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
