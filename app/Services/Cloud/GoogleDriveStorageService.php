<?php

namespace App\Services\Cloud;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Exception as GoogleServiceException;
use RuntimeException;
use Throwable;

class GoogleDriveStorageService
{
    private const FOLDER_MIME = 'application/vnd.google-apps.folder';

    /** @var array<int, Drive> */
    private array $drives = [];

    /** @var array<string, string> */
    private array $folderIds = [];

    /**
     * Check if Google Drive storage is configured.
     * When $account is provided, checks only that specific account (1 or 2).
     * When $account is null, returns true if at least one account is configured.
     */
    public function isConfigured(?int $account = null): bool
    {
        $hasCredentials = ! empty(config('services.google_drive.client_id'))
            && ! empty(config('services.google_drive.client_secret'));

        if (! $hasCredentials) {
            return false;
        }

        if ($account !== null) {
            return ! empty($this->getRefreshToken($account));
        }

        return ! empty($this->configuredAccounts());
    }

    /**
     * Get the refresh token for a specific account.
     */
    public function getRefreshToken(int $account = 1): ?string
    {
        if ($account === 1) {
            $token = config('services.google_drive.refresh_token_1') ?: config('services.google_drive.refresh_token');

            return ! empty($token) ? (string) $token : null;
        }

        if ($account === 2) {
            $token = config('services.google_drive.refresh_token_2');

            return ! empty($token) ? (string) $token : null;
        }

        return null;
    }

    /**
     * List account numbers that currently have a valid refresh token.
     *
     * @return array<int, int>
     */
    public function configuredAccounts(): array
    {
        $accounts = [];
        foreach ([1, 2] as $acc) {
            if (! empty($this->getRefreshToken($acc))) {
                $accounts[] = $acc;
            }
        }

        return $accounts;
    }

    /**
     * Build an OAuth client for the configured Google Cloud app.
     */
    public function makeClient(): Client
    {
        $client = new Client;
        $client->setClientId((string) config('services.google_drive.client_id'));
        $client->setClientSecret((string) config('services.google_drive.client_secret'));
        $client->setScopes([Drive::DRIVE_FILE]);

        return $client;
    }

    /**
     * Upload a file into {base folder}/{subFolder} and return the Drive file id.
     * Automatically uses Account 1 until the configured spillover ratio (default 85%) is reached,
     * then spillovers to Account 2 if configured.
     */
    public function upload(string $contents, string $filename, string $subFolder, ?int $forceAccount = null, ?string $mimeType = 'image/jpeg'): string
    {
        $account = $forceAccount ?? $this->activeAccountForUpload();
        $baseFolder = (string) config('services.google_drive.folder', 'CBM_ACSC');
        $baseFolderId = $this->folderId($baseFolder, 'root', $account);
        $parentId = $this->folderId($subFolder, $baseFolderId, $account);

        $file = $this->drive($account)->files->create(
            new DriveFile(['name' => $filename, 'parents' => [$parentId]]),
            ['data' => $contents, 'mimeType' => $mimeType ?: 'application/octet-stream', 'uploadType' => 'multipart', 'fields' => 'id']
        );

        return (string) $file->getId();
    }

    /**
     * Download file bytes from Google Drive.
     * If $account is specified, tries only that account.
     * Otherwise attempts configured accounts in order and returns null if unavailable.
     */
    public function download(string $fileId, ?int $account = null): ?string
    {
        $accounts = $account !== null ? [$account] : $this->configuredAccounts();
        if (empty($accounts)) {
            $accounts = [1];
        }

        foreach ($accounts as $acc) {
            try {
                $response = $this->drive($acc)->files->get($fileId, ['alt' => 'media']);
                $bytes = (string) $response->getBody();
                if ($bytes !== '') {
                    return $bytes;
                }
            } catch (GoogleServiceException $e) {
                if (in_array((int) $e->getCode(), [403, 404], true)) {
                    continue;
                }

                continue;
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    /**
     * Delete a file from Google Drive.
     * If $account is specified, deletes directly from that account.
     * Otherwise, attempts deletion across configured accounts (ignoring 404 on the wrong account).
     */
    public function delete(string $fileId, ?int $account = null): void
    {
        if ($account !== null) {
            $this->drive($account)->files->delete($fileId);

            return;
        }

        $accounts = $this->configuredAccounts();
        if (empty($accounts)) {
            $accounts = [1];
        }

        $lastException = null;
        foreach ($accounts as $acc) {
            try {
                $this->drive($acc)->files->delete($fileId);

                return;
            } catch (GoogleServiceException $e) {
                if ($e->getCode() === 404) {
                    $lastException = $e;

                    continue;
                }

                throw $e;
            } catch (Throwable $e) {
                $lastException = $e;
            }
        }

        if ($lastException !== null) {
            throw $lastException;
        }
    }

    /**
     * Storage quota usage for a single account.
     *
     * @return array{used: int, limit: int, ratio: float}
     */
    public function accountStorageUsage(int $account): array
    {
        $quota = $this->drive($account)->about->get(['fields' => 'storageQuota'])->getStorageQuota();
        $used = (int) $quota->getUsage();
        $limit = (int) $quota->getLimit();

        return [
            'used' => $used,
            'limit' => $limit,
            'ratio' => $limit > 0 ? (float) ($used / $limit) : 0.0,
        ];
    }

    /**
     * Total storage usage across all configured accounts in the pool.
     *
     * @return array{used: int, limit: int, accounts: array<int, array{used: int, limit: int, ratio: float}>}
     */
    public function storageUsage(): array
    {
        $accounts = $this->configuredAccounts();
        if (empty($accounts)) {
            $accounts = [1];
        }

        $totalUsed = 0;
        $totalLimit = 0;
        $details = [];

        foreach ($accounts as $acc) {
            try {
                $usage = $this->accountStorageUsage($acc);
                $totalUsed += $usage['used'];
                $totalLimit += $usage['limit'];
                $details[$acc] = $usage;
            } catch (Throwable) {
                // If an account fails to query quota, continue to next
            }
        }

        return [
            'used' => $totalUsed,
            'limit' => $totalLimit,
            'accounts' => $details,
        ];
    }

    /**
     * Determine which account should receive new uploads based on quota and spillover ratio.
     */
    public function activeAccountForUpload(): int
    {
        $accounts = $this->configuredAccounts();
        if (! in_array(2, $accounts, true)) {
            return 1;
        }

        if (! in_array(1, $accounts, true)) {
            return 2;
        }

        $spilloverRatio = (float) config('services.google_drive.spillover_ratio', 0.85);

        try {
            $usage1 = $this->accountStorageUsage(1);
            if ($usage1['limit'] > 0 && $usage1['ratio'] >= $spilloverRatio) {
                return 2;
            }
        } catch (Throwable) {
            return 1;
        }

        return 1;
    }

    /**
     * Get or instantiate the Google Drive service instance for the given account.
     */
    public function drive(int $account = 1): Drive
    {
        if (isset($this->drives[$account])) {
            return $this->drives[$account];
        }

        if (! $this->isConfigured($account)) {
            throw new RuntimeException("Akun Google Drive #{$account} belum diatur.");
        }

        $refreshToken = (string) $this->getRefreshToken($account);
        $client = $this->makeClient();
        $token = $client->fetchAccessTokenWithRefreshToken($refreshToken);

        if (isset($token['error'])) {
            throw new RuntimeException("Gagal login Google Drive Akun #{$account}: ".($token['error_description'] ?? $token['error']));
        }

        return $this->drives[$account] = new Drive($client);
    }

    /**
     * Find a folder by name within a specific parent and account, creating it if missing.
     */
    public function folderId(string $name, string $parentId = 'root', int $account = 1): string
    {
        $cacheKey = "{$account}:{$parentId}/{$name}";
        if (isset($this->folderIds[$cacheKey])) {
            return $this->folderIds[$cacheKey];
        }

        $escapedName = str_replace(['\\', "'"], ['\\\\', "\\'"], $name);
        $query = "name = '{$escapedName}' and mimeType = '".self::FOLDER_MIME."' and '{$parentId}' in parents and trashed = false";
        $existing = $this->drive($account)->files->listFiles(['q' => $query, 'fields' => 'files(id)', 'pageSize' => 1])->getFiles();

        $folderId = ! empty($existing)
            ? $existing[0]->getId()
            : $this->drive($account)->files->create(
                new DriveFile(['name' => $name, 'mimeType' => self::FOLDER_MIME, 'parents' => [$parentId]]),
                ['fields' => 'id']
            )->getId();

        return $this->folderIds[$cacheKey] = (string) $folderId;
    }
}
