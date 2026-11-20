<?php

namespace App\Console\Commands;

use App\Services\Acsc\AcscDefectPhotoService;
use App\Services\Cloud\GoogleDriveStorageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncAcscPhotosToDrive extends Command
{
    private const QUOTA_WARNING_RATIO = 0.8;

    protected $signature = 'acsc:sync-photos';

    protected $description = 'Kirim foto defect AC Surveillance yang belum terkirim ke Google Drive (dengan multi-account pool)';

    public function handle(AcscDefectPhotoService $photoService, GoogleDriveStorageService $drive): int
    {
        if (! $drive->isConfigured()) {
            $this->info('Akun Google Drive belum diatur. Foto tetap tersimpan di server.');

            return self::SUCCESS;
        }

        $result = $photoService->syncToDrive();
        $this->info("Terkirim: {$result['uploaded']}, gagal: {$result['failed']}");

        $this->warnWhenStorageIsNearlyFull($drive);

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function warnWhenStorageIsNearlyFull(GoogleDriveStorageService $drive): void
    {
        try {
            $usage = $drive->storageUsage();
        } catch (Throwable $e) {
            Log::warning('Gagal membaca kuota Google Drive: '.$e->getMessage());

            return;
        }

        if (! empty($usage['accounts']) && is_array($usage['accounts'])) {
            foreach ($usage['accounts'] as $accNum => $acc) {
                $limit = (int) ($acc['limit'] ?? 0);
                $used = (int) ($acc['used'] ?? 0);

                if ($limit > 0 && ($used / $limit) >= self::QUOTA_WARNING_RATIO) {
                    $message = sprintf(
                        'Peringatan Kuota Google Drive Akun #%d: terpakai %.1f GB dari %.1f GB (%.1f%%).',
                        $accNum,
                        $used / 1024 ** 3,
                        $limit / 1024 ** 3,
                        ($used / $limit) * 100
                    );
                    Log::warning($message);
                    $this->warn($message);
                }
            }
        } elseif (($usage['limit'] ?? 0) > 0 && $usage['used'] / $usage['limit'] >= self::QUOTA_WARNING_RATIO) {
            $message = sprintf('Kuota Google Drive terpakai %.1f GB dari %.1f GB.', $usage['used'] / 1024 ** 3, $usage['limit'] / 1024 ** 3);
            Log::warning($message);
            $this->warn($message);
        }
    }
}
