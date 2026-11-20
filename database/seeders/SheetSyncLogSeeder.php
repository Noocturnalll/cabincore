<?php

namespace Database\Seeders;

use App\Models\SheetSyncLog;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SheetSyncLogSeeder extends Seeder
{
    /**
     * Seed realistic sync logs into sheet_sync_logs.
     */
    public function run(): void
    {
        $logs = [
            [
                'direction' => 'inbound',
                'event' => 'import_completed',
                'kind' => 'DJA_NSRDI_R00',
                'doc_no' => 'R00-DJA-28-OKT',
                'message' => 'Berhasil sinkronisasi 163 data temuan dari sheet DJA NSRD.',
                'payload' => ['sheet' => 'DJA NSRD', 'created' => 163, 'updated' => 7],
                'attempts' => 1,
                'resolved_at' => Carbon::now()->subHours(2),
            ],
            [
                'direction' => 'inbound',
                'event' => 'healed',
                'kind' => 'DAILY_REPORT',
                'doc_no' => 'CBM-CGK-DR-01',
                'message' => 'Status otomatis terselaraskan dengan closing harian CBM.',
                'payload' => ['station' => 'CGK', 'healed_rows' => 14],
                'attempts' => 1,
                'resolved_at' => Carbon::now()->subDay(),
            ],
            [
                'direction' => 'inbound',
                'event' => 'conflict',
                'kind' => 'NSRDI_STATUS',
                'doc_no' => 'NWA005226',
                'message' => 'Status part pada sheet berubah menjadi OK, menunggu verifikasi lead technician.',
                'payload' => ['ac_reg' => 'PK-WGT', 'part' => 'BT-F0436475'],
                'attempts' => 2,
                'resolved_at' => null,
            ],
            [
                'direction' => 'outbound',
                'event' => 'healed',
                'kind' => 'GSS_EXPORT',
                'doc_no' => 'AIEC_SYNC_01',
                'message' => 'Push update closing cleaning ke GSS berhasil tanpa hambatan.',
                'payload' => ['records' => 45],
                'attempts' => 1,
                'resolved_at' => Carbon::now()->subHours(5),
            ],
            [
                'direction' => 'inbound',
                'event' => 'failed',
                'kind' => 'SHEET_READ',
                'doc_no' => 'GSS_POLL_TEMP',
                'message' => 'Koneksi jaringan sempat mengalami timeout saat polling sheet, auto-retry berhasil.',
                'payload' => ['error' => 'Timeout 30s', 'retry' => 'success'],
                'attempts' => 3,
                'resolved_at' => Carbon::now()->subHours(1),
            ],
        ];

        foreach ($logs as $l) {
            SheetSyncLog::firstOrCreate(
                [
                    'kind' => $l['kind'],
                    'doc_no' => $l['doc_no'],
                ],
                $l
            );
        }
    }
}
