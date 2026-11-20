<?php

namespace App\Console\Commands;

use App\Services\Cloud\GoogleDriveStorageService;
use Illuminate\Console\Command;

class AuthorizeGoogleDrive extends Command
{
    protected $signature = 'acsc:drive-authorize {account=1 : Nomor akun Google Drive (1 atau 2)}';

    protected $description = 'Hubungkan akun Google Drive untuk penyimpanan foto defect (dijalankan per akun)';

    public function handle(GoogleDriveStorageService $drive): int
    {
        $account = (int) $this->argument('account');
        if (! in_array($account, [1, 2], true)) {
            $this->error('Nomor akun harus 1 atau 2 (contoh: php artisan acsc:drive-authorize 1 atau 2).');

            return self::FAILURE;
        }

        if (empty(config('services.google_drive.client_id')) || empty(config('services.google_drive.client_secret'))) {
            $this->error('Isi GOOGLE_DRIVE_CLIENT_ID dan GOOGLE_DRIVE_CLIENT_SECRET di .env terlebih dahulu.');

            return self::FAILURE;
        }

        $client = $drive->makeClient();
        $client->setRedirectUri('http://localhost');
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        $this->info("=== Otorisasi Google Drive Akun #{$account} ===");
        $this->line("1. Buka link ini di browser, lalu login dengan Akun Google #{$account} yang diinginkan:");
        $this->line($client->createAuthUrl());
        $this->line('2. Setelah klik Izinkan, browser akan diarahkan ke localhost dan menampilkan error (itu normal). Salin seluruh URL dari address bar browser.');

        $answer = trim((string) $this->ask('3. Tempel URL tersebut di sini'));
        parse_str((string) parse_url($answer, PHP_URL_QUERY), $query);
        $token = $client->fetchAccessTokenWithAuthCode($query['code'] ?? $answer);

        if (empty($token['refresh_token'])) {
            $this->error('Gagal menghubungkan akun: '.($token['error_description'] ?? $token['error'] ?? 'tidak ada refresh token'));

            return self::FAILURE;
        }

        $envVar = $account === 1 ? 'GOOGLE_DRIVE_REFRESH_TOKEN_1' : 'GOOGLE_DRIVE_REFRESH_TOKEN_2';
        $this->info("Berhasil menghubungkan Akun #{$account}! Tambahkan baris ini ke file .env Anda:");
        $this->line("{$envVar}={$token['refresh_token']}");
        if ($account === 1) {
            $this->line('GOOGLE_DRIVE_REFRESH_TOKEN='.$token['refresh_token']);
        }

        return self::SUCCESS;
    }
}
