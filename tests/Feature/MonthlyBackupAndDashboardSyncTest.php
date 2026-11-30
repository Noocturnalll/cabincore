<?php

namespace Tests\Feature;

use App\Console\Commands\BackupDatabase;
use App\Helpers\RoleHelper;
use App\Livewire\DashboardHub;
use App\Livewire\Overview;
use App\Models\DashboardModuleSnapshot;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Reporting\ReportingStationStatusService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class MonthlyBackupAndDashboardSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        DashboardSummarySyncService::resetStaticState();
    }

    public function test_backup_database_creates_12_monthly_partitions_and_moves_previous_copy_to_archive_without_overwriting(): void
    {
        $tempDir = storage_path('framework/testing/backup_partitions_'.uniqid());
        $sourceDb = $tempDir.DIRECTORY_SEPARATOR.'source.sqlite';
        File::ensureDirectoryExists($tempDir);
        File::put($sourceDb, '');

        $originalDefault = config('database.default');
        config([
            'database.connections.sqlite_backup_test' => [
                'driver' => 'sqlite',
                'database' => $sourceDb,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => 'sqlite_backup_test',
        ]);

        try {
            DB::purge('sqlite_backup_test');
            DB::connection('sqlite_backup_test')->statement('CREATE TABLE sample_items (id INTEGER PRIMARY KEY, name TEXT)');
            DB::connection('sqlite_backup_test')->statement("INSERT INTO sample_items (name) VALUES ('backup-ok')");

            $this->artisan('app:backup-database', [
                '--month' => '2026-04',
                '--path' => $tempDir,
            ])->assertExitCode(0);

            $yearDir = $tempDir.DIRECTORY_SEPARATOR.'2026';
            foreach (BackupDatabase::MONTH_PARTITIONS as $folder) {
                $this->assertDirectoryExists($yearDir.DIRECTORY_SEPARATOR.$folder);
            }

            $aprilDir = $yearDir.DIRECTORY_SEPARATOR.'04-April';
            $firstRunFiles = collect(File::files($aprilDir))
                ->filter(fn ($f) => str_starts_with($f->getFilename(), 'db-202604-'))
                ->values();

            $this->assertCount(1, $firstRunFiles);
            $firstFileName = $firstRunFiles->first()->getFilename();
            $this->assertFileExists($yearDir.DIRECTORY_SEPARATOR.'manifest.json');

            // Run a second backup in the same month: first file must be moved to archive/, never overwritten or deleted
            $this->artisan('app:backup-database', [
                '--month' => '2026-04',
                '--path' => $tempDir,
            ])->assertExitCode(0);

            $secondRunActive = collect(File::files($aprilDir))
                ->filter(fn ($f) => str_starts_with($f->getFilename(), 'db-202604-'))
                ->values();
            $archiveDir = $aprilDir.DIRECTORY_SEPARATOR.'archive';
            $archivedFiles = collect(File::files($archiveDir))
                ->filter(fn ($f) => str_starts_with($f->getFilename(), 'db-202604-'))
                ->values();

            $this->assertCount(1, $secondRunActive);
            $this->assertCount(1, $archivedFiles);
            $this->assertSame($firstFileName, $archivedFiles->first()->getFilename());

            $manifest = json_decode((string) File::get($yearDir.DIRECTORY_SEPARATOR.'manifest.json'), true);
            $this->assertSame('move_to_archive', $manifest['overwrite_policy']);
            $this->assertSame(1, $manifest['partitions']['04-April']['archived_copies']);
        } finally {
            DB::purge('sqlite_backup_test');
            config(['database.default' => $originalDefault]);
            File::deleteDirectory($tempDir);
        }
    }

    public function test_dashboard_summary_sync_service_caches_snapshots_and_invalidates_cleanly(): void
    {
        $service = app(DashboardSummarySyncService::class);
        $calls = 0;

        $first = $service->getOrCompute('test_module', ['station' => 'CGK'], function () use (&$calls): array {
            $calls++;

            return ['total' => 42];
        });

        // Clear in-request memory cache so second call proves DB snapshot hit
        DashboardSummarySyncService::resetStaticState();

        $second = $service->getOrCompute('test_module', ['station' => 'CGK'], function () use (&$calls): array {
            $calls++;

            return ['total' => 99];
        });

        $this->assertSame(1, $calls);
        $this->assertSame(['total' => 42], $first);
        $this->assertSame(['total' => 42], $second);
        $this->assertDatabaseHas('dashboard_module_snapshots', [
            'module_key' => 'test_module',
            'invalidated_at' => null,
        ]);

        $service->invalidateAll();

        $third = $service->getOrCompute('test_module', ['station' => 'CGK'], function () use (&$calls): array {
            $calls++;

            return ['total' => 99];
        });

        $this->assertSame(2, $calls);
        $this->assertSame(['total' => 99], $third);
    }

    public function test_dashboard_sync_command_and_hub_sync_button_populate_and_refresh_snapshots(): void
    {
        $this->seed(RegistryPermissionSeeder::class);

        $manager = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $manager->assignRole(RoleHelper::MANAGER);

        $this->artisan('dashboard:sync-summaries')->assertExitCode(0);

        $this->assertGreaterThanOrEqual(4, DashboardModuleSnapshot::query()->whereNull('invalidated_at')->count());
        $this->assertDatabaseHas('dashboard_module_snapshots', ['module_key' => DashboardSummarySyncService::MODULE_SUPPORT]);
        $this->assertDatabaseHas('dashboard_module_snapshots', ['module_key' => DashboardSummarySyncService::MODULE_WORKFORCE]);
        $this->assertDatabaseHas('dashboard_module_snapshots', ['module_key' => DashboardSummarySyncService::MODULE_DIVISION_STATUS]);

        Livewire::actingAs($manager)
            ->test(Overview::class)
            ->assertOk();

        Livewire::actingAs($manager)
            ->test(DashboardHub::class)
            ->assertSee('Sinkronkan')
            ->call('syncNow')
            ->assertDispatched('dashboard-synced');

        $this->assertSame(0, DashboardModuleSnapshot::query()->whereNull('invalidated_at')->count());
    }

    public function test_korhub_dashboard_shows_compact_sta_reporting_status_card_with_green_and_red_indicators(): void
    {
        $this->seed(RegistryPermissionSeeder::class);

        $korhub2 = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'BTH',
        ]);
        $korhub2->assignRole(RoleHelper::KORHUB_2);

        $today = now()->toDateString();

        // Insert a submitted WO report for BTH today (KNO, PLM, PDG, PKU remain unreported)
        WoLog::create([
            'date' => $today,
            'aircraft_registration' => 'PK-LQP',
            'wo_number' => 'WO-BTH-001',
            'description' => 'Replace seat belt 12A',
            'plan_station' => 'BTH',
            'act_station' => 'BTH',
            'status' => 'Closed',
            'is_submitted' => true,
        ]);

        $card = app(ReportingStationStatusService::class)
            ->korhubReportingCard($korhub2, $today);

        $this->assertTrue($card['is_single_korhub']);
        $this->assertSame(5, $card['total_stations']);
        $this->assertSame(1, $card['reported_count']);
        $this->assertSame(4, $card['missing_count']);
        $this->assertSame(RoleHelper::KORHUB_2, $card['groups'][0]['korhub']);

        $byCode = collect($card['groups'][0]['stations'])->keyBy('code');
        $this->assertTrue($byCode['BTH']['has_data']);
        $this->assertFalse($byCode['KNO']['has_data']);
        $this->assertFalse($byCode['PLM']['has_data']);

        Livewire::actingAs($korhub2)
            ->test(Overview::class)
            ->assertOk()
            ->assertSee('Status Input Laporan STA')
            ->assertSee('KORHUB 2')
            ->assertSee('1/5 Sudah Input')
            ->assertSee('4 Belum Input')
            ->assertSee('BTH')
            ->assertSee('KNO')
            ->assertDontSee('KORHUB 1')
            ->assertDontSee('KORHUB 3');

        // A General Manager with no Korhub assignment and no Korhub filter should NOT see all 8 Korhubs dumped
        $manager = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $manager->assignRole(RoleHelper::MANAGER);

        $generalCard = app(ReportingStationStatusService::class)->korhubReportingCard($manager, $today);
        $this->assertSame([], $generalCard['groups']);

        // When Manager filters a specific Korhub (e.g. KORHUB 3), only KORHUB 3 STAs appear
        $filteredCard = app(ReportingStationStatusService::class)->korhubReportingCard($manager, $today, RoleHelper::KORHUB_3);
        $this->assertCount(1, $filteredCard['groups']);
        $this->assertSame(RoleHelper::KORHUB_3, $filteredCard['groups'][0]['korhub']);
        $this->assertSame(5, $filteredCard['total_stations']);
    }
}
