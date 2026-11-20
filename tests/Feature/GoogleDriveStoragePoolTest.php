<?php

namespace Tests\Feature;

use App\Services\Cloud\GoogleDriveStorageService;
use Tests\TestCase;

class GoogleDriveStoragePoolTest extends TestCase
{
    public function test_is_configured_detects_credentials_and_tokens(): void
    {
        config([
            'services.google_drive.client_id' => 'client-id-123',
            'services.google_drive.client_secret' => 'client-secret-123',
            'services.google_drive.refresh_token_1' => null,
            'services.google_drive.refresh_token_2' => null,
            'services.google_drive.refresh_token' => null,
        ]);

        $service = new GoogleDriveStorageService;
        $this->assertFalse($service->isConfigured());
        $this->assertFalse($service->isConfigured(1));
        $this->assertFalse($service->isConfigured(2));
        $this->assertSame([], $service->configuredAccounts());

        // Account 1 configured
        config(['services.google_drive.refresh_token_1' => 'token-acc-1']);
        $this->assertTrue($service->isConfigured());
        $this->assertTrue($service->isConfigured(1));
        $this->assertFalse($service->isConfigured(2));
        $this->assertSame([1], $service->configuredAccounts());
        $this->assertSame('token-acc-1', $service->getRefreshToken(1));

        // Account 2 also configured
        config(['services.google_drive.refresh_token_2' => 'token-acc-2']);
        $this->assertTrue($service->isConfigured());
        $this->assertTrue($service->isConfigured(1));
        $this->assertTrue($service->isConfigured(2));
        $this->assertSame([1, 2], $service->configuredAccounts());
        $this->assertSame('token-acc-2', $service->getRefreshToken(2));
    }

    public function test_fallback_to_legacy_refresh_token_for_account_1(): void
    {
        config([
            'services.google_drive.client_id' => 'client-id-123',
            'services.google_drive.client_secret' => 'client-secret-123',
            'services.google_drive.refresh_token_1' => null,
            'services.google_drive.refresh_token' => 'legacy-token',
            'services.google_drive.refresh_token_2' => null,
        ]);

        $service = new GoogleDriveStorageService;
        $this->assertTrue($service->isConfigured());
        $this->assertTrue($service->isConfigured(1));
        $this->assertSame('legacy-token', $service->getRefreshToken(1));
        $this->assertSame([1], $service->configuredAccounts());
    }

    public function test_active_account_stays_on_account_1_when_only_account_1_is_configured(): void
    {
        config([
            'services.google_drive.client_id' => 'id',
            'services.google_drive.client_secret' => 'secret',
            'services.google_drive.refresh_token_1' => 'token-1',
            'services.google_drive.refresh_token_2' => null,
        ]);

        $service = new GoogleDriveStorageService;
        $this->assertSame(1, $service->activeAccountForUpload());
    }

    public function test_active_account_spillovers_to_account_2_when_account_1_reaches_spillover_ratio(): void
    {
        config([
            'services.google_drive.client_id' => 'id',
            'services.google_drive.client_secret' => 'secret',
            'services.google_drive.refresh_token_1' => 'token-1',
            'services.google_drive.refresh_token_2' => 'token-2',
            'services.google_drive.spillover_ratio' => 0.85,
        ]);

        // Create partial mock to mock accountStorageUsage without real network calls
        $mock = $this->getMockBuilder(GoogleDriveStorageService::class)
            ->onlyMethods(['accountStorageUsage'])
            ->getMock();

        // Account 1 usage is 50% (< 85%)
        $mock->method('accountStorageUsage')
            ->with(1)
            ->willReturn(['used' => 500, 'limit' => 1000, 'ratio' => 0.50]);

        $this->assertSame(1, $mock->activeAccountForUpload());

        // Account 1 usage is 86% (>= 85%) -> spillover to Account 2
        $mock2 = $this->getMockBuilder(GoogleDriveStorageService::class)
            ->onlyMethods(['accountStorageUsage'])
            ->getMock();

        $mock2->method('accountStorageUsage')
            ->with(1)
            ->willReturn(['used' => 860, 'limit' => 1000, 'ratio' => 0.86]);

        $this->assertSame(2, $mock2->activeAccountForUpload());
    }

    public function test_storage_usage_pools_both_accounts(): void
    {
        config([
            'services.google_drive.client_id' => 'id',
            'services.google_drive.client_secret' => 'secret',
            'services.google_drive.refresh_token_1' => 'token-1',
            'services.google_drive.refresh_token_2' => 'token-2',
        ]);

        $mock = $this->getMockBuilder(GoogleDriveStorageService::class)
            ->onlyMethods(['accountStorageUsage'])
            ->getMock();

        $mock->method('accountStorageUsage')
            ->willReturnCallback(function (int $account) {
                if ($account === 1) {
                    return ['used' => 10 * 1024 ** 3, 'limit' => 15 * 1024 ** 3, 'ratio' => 0.666];
                }

                return ['used' => 2 * 1024 ** 3, 'limit' => 15 * 1024 ** 3, 'ratio' => 0.133];
            });

        $usage = $mock->storageUsage();

        $this->assertSame(12 * 1024 ** 3, $usage['used']);
        $this->assertSame(30 * 1024 ** 3, $usage['limit']);
        $this->assertArrayHasKey(1, $usage['accounts']);
        $this->assertArrayHasKey(2, $usage['accounts']);
    }

    public function test_authorize_command_validates_account_argument(): void
    {
        $this->artisan('acsc:drive-authorize 3')
            ->expectsOutputToContain('Nomor akun harus 1 atau 2')
            ->assertFailed();
    }
}
