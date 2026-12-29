<?php

namespace App\Exports\Templates;

use App\Exports\PaintingDailyReportExport;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Official Production Excel Report & Import Templates across all CBM divisions.
 * Strictly follows KORHUB 1–7 governance (Aircraft Painting mapped to KORHUB 7; no Out Sta A/B)
 * and enforces an explicit ACTION TAKEN column on every operational report template.
 */
class ProductionReportTemplateExport implements Export, WithMultipleSheets
{
    public const VALID_TYPES = ['painting', 'wo', 'dmi', 'nsrdi', 'cml', 'executive-action'];

    public function __construct(
        protected string $type = 'painting',
    ) {
        $this->type = in_array($type, self::VALID_TYPES, true) ? $type : 'painting';
    }

    public function filename(): string
    {
        return match ($this->type) {
            'painting' => 'Template Report Aircraft Painting KORHUB7.xlsx',
            'wo' => 'Template Laporan Work Order WO.xlsx',
            'dmi' => 'Template Laporan DMI.xlsx',
            'nsrdi' => 'Template Laporan NSRDI.xlsx',
            'cml' => 'Template Laporan CML DBI.xlsx',
            'executive-action' => 'Template Executive Action Taken KORHUB1-7.xlsx',
            default => 'Template Laporan Produksi CBM.xlsx',
        };
    }

    public function sheets(): array
    {
        [$title, $headings, $sampleRows, $notes] = $this->definition();

        $metadata = [
            'Jenis Template' => $title,
            'Struktur Wilayah' => 'KORHUB 1–7 (Aircraft Painting masuk KORHUB 7; tidak ada Out Sta A/B)',
            'Kolom Wajib' => 'Tanggal, Registrasi A/C, Station/Korhub, Status, dan Action Taken',
            'Versi Production' => now()->format('Y-m-d'),
        ];

        $korhubTable = [
            'title' => 'Referensi Pembagian Wilayah Korhub Resmi (KORHUB 1–7)',
            'headers' => ['Korhub', 'Cakupan Station / Divisi', 'Catatan Operasional'],
            'rows' => [
                ['KORHUB 1', 'CGK, HLP, CBN', 'Cabin Maintenance & Cleaning'],
                ['KORHUB 2', 'KNO, BTH, PLM, PDG, PKU', 'Cabin Maintenance & Cleaning'],
                ['KORHUB 3', 'SUB, SRG, SOC, YIA, PNK', 'Cabin Maintenance & Cleaning'],
                ['KORHUB 4', 'DPS, LOP, KOE, BDJ', 'Cabin Maintenance & Cleaning'],
                ['KORHUB 5', 'UPG, BPN, MDC, AMQ', 'Cabin Maintenance & Cleaning'],
                ['KORHUB 6', 'DMK', 'Cabin Maintenance & Cleaning'],
                ['KORHUB 7', 'KUL, SZB & Aircraft Painting (All Painting Hubs)', 'Seluruh laporan & aktivitas Aircraft Painting masuk KORHUB 7'],
            ],
        ];

        $guideTable = [
            'title' => 'Panduan Pengisian Template Production',
            'headers' => ['No', 'Aturan Pengisian', 'Keterangan'],
            'rows' => $notes,
        ];

        return [
            new DetailDataSheet(new Collection($sampleRows), $headings, 'Template Data'),
            new PivotRekapSheet('Panduan & Korhub', 'PANDUAN TEMPLATE LAPORAN PRODUCTION CBM', $metadata, [$korhubTable, $guideTable]),
        ];
    }

    /**
     * @return array{0: string, 1: array<int, string>, 2: array<int, array<int, string>>, 3: array<int, array<int, string>>}
     */
    private function definition(): array
    {
        $today = now()->format('Y-m-d');

        return match ($this->type) {
            'painting' => [
                'Report of Aircraft Painting (KORHUB 7)',
                PaintingDailyReportExport::HEADINGS,
                [
                    ['1', $today, 'BATIK AIR', 'A320', 'PK-LAM', 'RON', 'CGK', 'NIGHT', 'UNSCHEDULE', 'CML', 'C158210', 'CLOSED', 'LH LOWER WING PAINT PEEL OFF', 'PERFORMED SURFACE PREP & REPAINT LH LOWER WING', '21:00', '23:30', '83102118', '135016', '', '', '', ''],
                    ['2', $today, 'LION AIR', 'B737-900ER', 'PK-LGP', 'RON', 'SUB', 'NIGHT', 'UNSCHEDULE', 'AFML', 'AFML-PNT-001', 'CLOSED', 'RADOME PAINT PEEL OFF', 'TOUCH UP & SEAL RADOME PAINT PER AMM', '22:00', '23:30', '83102118', '', '', '', '', ''],
                ],
                [
                    ['1', 'Format Tanggal', 'Gunakan format YYYY-MM-DD (contoh: '.$today.').'],
                    ['2', 'Korhub Painting', 'Seluruh laporan Aircraft Painting wajib berada di KORHUB 7.'],
                    ['3', 'Action Taken', 'Wajib diisi tindakan perbaikan aktual atau alasan hold apabila status OPEN.'],
                    ['4', 'Manpower (MP 1–MP 6)', 'Isi NIK teknisi pelaksana tanpa karakter formula (=, +, -, @).'],
                ],
            ],
            'wo' => [
                'Laporan Work Order (WO) & Action Taken',
                ['DATE', 'AIRCRAFT REGISTRATION', 'WO NUMBER', 'WORK GROUP', 'DESCRIPTION', 'PLAN STATION', 'ACT STATION', 'KORHUB', 'OPERATOR', 'STATUS', 'ACTION TAKEN / REASON', 'HOLD CODE'],
                [
                    [$today, 'PK-LQP', 'WO-2026-001', 'CBM', 'SEAT 12A RECLINE INOP', 'CGK', 'CGK', 'KORHUB 1', 'JT', 'Closed', 'REPLACED HYDRAULIC LOCK & TESTED NORMAL', ''],
                ],
                [
                    ['1', 'Station & Korhub', 'Gunakan kode IATA 3 huruf (CGK, SUB, KNO, dst.) sesuai KORHUB 1–7.'],
                    ['2', 'Status & Action Taken', 'Jika status Closed isi tindakan selesai; jika Open isi alasan hold & kode hold (NS/GT/MP/TL/OP).'],
                ],
            ],
            'dmi' => [
                'Laporan Deferred Maintenance Item (DMI) & Action Taken',
                ['DATE', 'AIRCRAFT REGISTRATION', 'DMI NUMBER', 'DESCRIPTION', 'PLAN STATION', 'ACT STATION', 'KORHUB', 'CATEGORY', 'STATUS', 'ACTION TAKEN / REASON', 'HOLD CODE'],
                [
                    [$today, 'PK-LQZ', 'DMI-2026-045', 'OVERHEAD BIN 14ABC LATCH LOOSE', 'SUB', 'SUB', 'KORHUB 3', 'CABIN', 'Closed', 'ADJUSTED & REPLACED BIN LATCH ASSEMBLY', ''],
                ],
                [
                    ['1', 'Status & Action Taken', 'Wajib mencantumkan tindakan aktual pada kolom ACTION TAKEN / REASON.'],
                    ['2', 'Pembagian Wilayah', 'Gunakan KORHUB 1–7 (tidak menggunakan Out Sta A / Out Sta B).'],
                ],
            ],
            'nsrdi' => [
                'Laporan NSRDI Cabin Maintenance & Action Taken',
                ['PLAN DATE', 'AIRCRAFT REGISTRATION', 'NSRDI NUMBER', 'DESCRIPTION', 'CATEGORY', 'PLAN STATION', 'ACT STATION', 'KORHUB', 'AOC', 'STATUS', 'ACTION TAKEN / REASON', 'HOLD CODE'],
                [
                    [$today, 'PK-SGD', 'NLA099112', 'CARPET AISLE FWD WORN OUT', 'CBM', 'KNO', 'KNO', 'KORHUB 2', 'IU', 'Closed', 'REPLACED FWD AISLE CARPET SECTION PER AMM', ''],
                ],
                [
                    ['1', 'Kategori', 'Gunakan CBM untuk Cabin Maintenance atau PAINTING (masuk KORHUB 7).'],
                    ['2', 'Action Taken', 'Wajib diisi detail pengerjaan atau alasan pending apabila status Open.'],
                ],
            ],
            'cml' => [
                'Laporan CML / DBI / AFML & Action Taken',
                ['DATE', 'OPERATOR', 'A/C TYPE', 'A/C REG', 'A/C STATUS', 'STATION', 'KORHUB', 'SHIFT', 'TASK TYPE', 'DOC TYPE', 'STATUS', 'NO.DOC', 'ACTION TAKEN / REASON', 'START PERFORM', 'FINISH PERFORM', 'MP 1', 'MP 2', 'MP 3', 'MP 4', 'MP 5', 'TOTAL MP', 'INDIVIDUAL MHRS', 'ACTUAL MHRS'],
                [
                    [$today, 'LION AIR', 'B737-900ER', 'PK-LQP', 'RON', 'DPS', 'KORHUB 4', 'NIGHT', 'UNSCHEDULE', 'CML', 'Closed', 'C998120', 'REPAIRED SEAT 18F TRAY TABLE LATCH', '22:00', '23:00', '83102118', '', '', '', '', '1', '1.00', '1.00'],
                    [$today, 'WINGS AIR', 'ATR72', 'PK-WFG', 'RON', 'MDC', 'KORHUB 5', 'NIGHT', 'UNSCHEDULE', 'AFML', 'Closed', 'AFML-2026-019', 'SECURED OVERHEAD BIN HINGE 04A', '21:00', '21:30', '83102119', '', '', '', '', '1', '0.50', '0.50'],
                ],
                [
                    ['1', 'Format Jam', 'Gunakan format 24 jam HH:MM (contoh: 22:00).'],
                    ['2', 'Korhub', 'Gunakan KORHUB 1–7 sesuai station pelaksana.'],
                ],
            ],
            default => [
                'Executive Action Taken & Follow-Up Plan (KORHUB 1–7)',
                ['NO', 'TANGGAL', 'KORHUB', 'STATION', 'DIVISI', 'NO. DOKUMEN / KPI', 'TEMUAN / KENDALA', 'ACTION TAKEN / RENCANA TINDAK LANJUT', 'PIC', 'TARGET SELESAI', 'STATUS'],
                [
                    ['1', $today, 'KORHUB 1', 'CGK', 'Cabin Maintenance', 'NSRDI Backlog', 'Menunggu material carpet aisle B737', 'Koordinasi logistik & substitusi part approved AMM', 'PIC KORHUB 1', $today, 'IN PROGRESS'],
                    ['2', $today, 'KORHUB 7', 'CGK', 'Aircraft Painting', 'PPO Closing', 'Curing time terbatas pada slot transit', 'Penjadwalan ulang slot RON & penambahan 2 MP Painting', 'PIC KORHUB 7 (Painting)', $today, 'OPEN'],
                ],
                [
                    ['1', 'Penggunaan Meeting Direksi', 'Lampirkan template ini bersama PDF/PPT Executive Report pada rapat evaluasi mingguan/bulanan.'],
                    ['2', 'Pemetaan Korhub', 'Gunakan KORHUB 1–6 untuk Cabin/Cleaning dan KORHUB 7 untuk KUL/SZB & seluruh Aircraft Painting.'],
                ],
            ],
        };
    }
}
