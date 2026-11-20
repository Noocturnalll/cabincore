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

class AssetRequestTemplateExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles
{
    use Exportable;

    public function collection(): Collection
    {
        return collect([
            [
                1,
                '2026-01-15 08:30:00',
                'JAKA SURIPTO',
                '03075251',
                'PENGAJUAN KOMPUTER ALL IN ONE CGK',
                'REQ-2026-001',
                '2026',
                'TERMINAL 2E',
                'STN-T2E-01',
                'HITAM',
                'HP',
                'PUBLIC',
                'CORE I5 / 16GB RAM',
                'PROSES PENGAJUAN',
            ],
            [
                2,
                '2026-01-16 10:00:00',
                'HARIS AFENI',
                '03119910',
                'P3K SET KOTAK OBAT DARURAT',
                'REQ-2026-002',
                '2026',
                'GEDUNG DELTA',
                'GD-DELTA-01',
                'PUTIH',
                'STANDARD',
                'PUBLIC',
                'KOTAK P3K DINDING',
                'SUDAH DITERIMA',
            ],
        ]);
    }

    public function headings(): array
    {
        return [
            'NO',
            'TANGGAL PENGAJUAN',
            'NAMA PEMOHON',
            'ID NUMBER / NIK',
            'JUDUL PENGADAAN BARANG *',
            'BARCODE / KODE PENGAJUAN *',
            'TAHUN RENCANA',
            'RUANGAN TUJUAN',
            'KODE RUANGAN',
            'WARNA',
            'MEREK / BRAND',
            'TIPE PEMAKAI',
            'TIPE / SPESIFIKASI',
            'CATATAN / REMARKS',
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
