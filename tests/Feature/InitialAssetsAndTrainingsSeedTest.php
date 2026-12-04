<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Assets\Index as AssetsIndex;
use App\Livewire\Modules\Hr\Training as HrTraining;
use App\Models\Asset;
use App\Models\AssetRequest;
use App\Models\EmployeeTraining;
use App\Models\EmployeeTrainingHistory;
use App\Models\TrainingCourse;
use App\Models\User;
use App\Services\Hr\EmployeeSqlExporter;
use Database\Seeders\InitialAssetsSeeder;
use Database\Seeders\InitialEmployeesSeeder;
use Database\Seeders\InitialTrainingsSeeder;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InitialAssetsAndTrainingsSeedTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);

        $this->admin = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $this->admin->assignRole(RoleHelper::SUPER_ADMIN);
    }

    public function test_initial_assets_seeder_and_sync_button_populate_idempotently(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AssetsIndex::class)
            ->call('syncInitialAssets')
            ->assertDispatched('notify');

        $this->assertGreaterThan(100, Asset::count());
        $this->assertGreaterThan(10, AssetRequest::count());

        $countBefore = Asset::count();
        $reqBefore = AssetRequest::count();

        $firstAsset = Asset::orderBy('id')->firstOrFail();
        $firstAsset->update(['notes' => 'Edited Production Asset Note']);

        $this->seed(InitialAssetsSeeder::class);

        $this->assertSame($countBefore, Asset::count());
        $this->assertSame($reqBefore, AssetRequest::count());
        $this->assertSame('Edited Production Asset Note', $firstAsset->fresh()->notes);
    }

    public function test_initial_trainings_seeder_and_sync_button_populate_idempotently(): void
    {
        $this->seed(InitialEmployeesSeeder::class);

        Livewire::actingAs($this->admin)
            ->test(HrTraining::class)
            ->call('syncInitialTrainings')
            ->assertDispatched('notify');

        $this->assertGreaterThanOrEqual(50, TrainingCourse::count());
        $this->assertGreaterThan(10000, EmployeeTraining::count());
        $this->assertGreaterThan(1000, EmployeeTrainingHistory::count());

        $courseCount = TrainingCourse::count();
        $trainingCount = EmployeeTraining::count();
        $historyCount = EmployeeTrainingHistory::count();

        $this->seed(InitialTrainingsSeeder::class);

        $this->assertSame($courseCount, TrainingCourse::count());
        $this->assertSame($trainingCount, EmployeeTraining::count());
        $this->assertSame($historyCount, EmployeeTrainingHistory::count());
    }

    public function test_sql_exporter_includes_employees_pas_trainings_and_assets_even_from_compressed_datasets(): void
    {
        $exporter = app(EmployeeSqlExporter::class);

        $fullSql = $exporter->buildMysqlDump();
        $this->assertStringContainsString('INTO `employees`', $fullSql);
        $this->assertStringContainsString('INTO `registry_records`', $fullSql);
        $this->assertStringContainsString('INTO `training_courses`', $fullSql);
        $this->assertStringContainsString('INTO `employee_trainings`', $fullSql);
        $this->assertStringContainsString('INTO `assets`', $fullSql);
        $this->assertStringContainsString('INTO `asset_requests`', $fullSql);

        $assetsSql = $exporter->buildAssetsMysqlDump();
        $this->assertStringContainsString('INTO `assets`', $assetsSql);
        $this->assertStringContainsString('INTO `asset_requests`', $assetsSql);
    }
}
