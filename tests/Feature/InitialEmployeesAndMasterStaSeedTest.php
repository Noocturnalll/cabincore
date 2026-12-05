<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Master\Aocs;
use App\Livewire\Master\CbmStations;
use App\Models\Aircraft;
use App\Models\Aoc;
use App\Models\CbmStation;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\EmployeeTrainingHistory;
use App\Models\MasterEntry;
use App\Models\RegistryRecord;
use App\Models\TrainingCourse;
use App\Models\User;
use Database\Seeders\CbmStationSeeder;
use Database\Seeders\InitialEmployeesSeeder;
use Database\Seeders\InitialUsersSeeder;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InitialEmployeesAndMasterStaSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_cbm_station_seeder_populates_all_24_korhub_stations_idempotently(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $this->seed(CbmStationSeeder::class);

        $this->assertSame(24, CbmStation::count());
        $this->assertDatabaseHas('cbm_stations', [
            'station_code' => 'CGK',
            'korhub' => RoleHelper::KORHUB_1,
            'is_painting_hub' => true,
        ]);
        $this->assertDatabaseHas('cbm_stations', [
            'station_code' => 'DMK',
            'korhub' => RoleHelper::KORHUB_6,
        ]);
        $this->assertDatabaseHas('cbm_stations', [
            'station_code' => 'KUL',
            'korhub' => RoleHelper::KORHUB_7,
        ]);
        $this->assertSame(4, CbmStation::where('is_painting_hub', true)->count());

        // Manual edit must be preserved on subsequent runs
        CbmStation::where('station_code', 'CGK')->update(['station_name' => 'Custom CGK Name']);
        $this->seed(CbmStationSeeder::class);
        $this->assertSame('Custom CGK Name', CbmStation::where('station_code', 'CGK')->value('station_name'));
    }

    public function test_master_sta_sync_from_korhub_button_populates_empty_table(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);

        $this->assertSame(0, CbmStation::count());

        Livewire::actingAs($admin)
            ->test(CbmStations::class)
            ->call('syncFromKorhub')
            ->assertDispatched('notify')
            ->assertSee('CGK')
            ->assertSee('DMK')
            ->assertSee('KUL');

        $this->assertSame(24, CbmStation::count());
    }

    public function test_initial_employees_seeder_seeds_employees_and_pas_without_overwriting_edits(): void
    {
        $this->seed(InitialEmployeesSeeder::class);

        $this->assertSame(645, Employee::count());
        $this->assertGreaterThanOrEqual(640, RegistryRecord::where('module', 'pas')->count());

        // Edit one employee and soft-delete another; re-seeding must preserve both changes
        $first = Employee::orderBy('id')->firstOrFail();
        $first->update(['name' => 'Edited Production Name']);

        $second = Employee::where('id', '!=', $first->id)->orderBy('id')->firstOrFail();
        $secondNik = $second->nik;
        $second->delete();

        $this->seed(InitialEmployeesSeeder::class);

        $this->assertSame('Edited Production Name', $first->fresh()->name);
        $this->assertSoftDeleted('employees', ['nik' => $secondNik]);
        $this->assertSame(644, Employee::count());
    }

    public function test_initial_users_seeder_deploys_users_stations_and_employees_together(): void
    {
        $this->seed(InitialUsersSeeder::class);

        $this->assertSame(32, User::count());
        $this->assertSame(24, CbmStation::count());
        $this->assertSame(645, Employee::count());
        $this->assertGreaterThanOrEqual(6, Aoc::count());
        $this->assertGreaterThanOrEqual(300, Aircraft::count());
        $this->assertGreaterThanOrEqual(15, MasterEntry::where('type', 'aircraft_type')->count());
    }

    public function test_master_aocs_sync_master_fleet_populates_real_airlines_and_types_idempotently(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);

        Livewire::actingAs($admin)
            ->test(Aocs::class)
            ->call('syncMasterFleet')
            ->assertDispatched('notify')
            ->assertSee('JT')
            ->assertSee('ID')
            ->assertSee('IU')
            ->assertSee('IW')
            ->assertSee('OD')
            ->assertSee('SL')
            ->assertSee('B739ER')
            ->assertSee('A320');

        $this->assertGreaterThanOrEqual(6, Aoc::count());
        $this->assertGreaterThanOrEqual(300, Aircraft::count());
        $this->assertGreaterThanOrEqual(15, MasterEntry::where('type', 'aircraft_type')->count());

        // Calling syncMasterFleet a second time remains idempotent
        $beforeAocCount = Aoc::count();
        $beforeAircraftCount = Aircraft::count();
        Livewire::actingAs($admin)
            ->test(Aocs::class)
            ->call('syncMasterFleet')
            ->assertDispatched('notify');

        $this->assertSame($beforeAocCount, Aoc::count());
        $this->assertSame($beforeAircraftCount, Aircraft::count());
    }

    public function test_employees_sync_button_loads_all_personnel_and_renders_beyond_25_rows(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $admin = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);

        $this->assertSame(0, Employee::count());

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Modules\Hr\Employees::class)
            ->call('syncInitialEmployees')
            ->assertDispatched('notify')
            ->assertViewHas('employees', fn ($paginator): bool => $paginator->count() > 25 && $paginator->total() === 645);

        $this->assertSame(645, Employee::count());
    }

    public function test_employee_sql_exporter_builds_mysql_dump_and_employees_page_downloads_it(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $this->seed(InitialEmployeesSeeder::class);

        $firstEmp = Employee::orderBy('id')->firstOrFail();
        $firstEmp->update([
            'passport_no' => 'A1234567',
            'passport_expiry' => '2029-12-31',
            'id_card_no' => 'ID-CGK-001',
            'id_card_expiry' => '2028-06-30',
        ]);

        $course = TrainingCourse::create([
            'code' => 'HF-01',
            'name' => 'Human Factors Test',
            'category' => 'Mandatory',
            'is_mandatory' => true,
            'is_recurrent' => true,
            'validity_months' => 24,
            'is_active' => true,
        ]);

        $training = EmployeeTraining::create([
            'employee_id' => $firstEmp->id,
            'employee_nik' => $firstEmp->nik,
            'employee_name' => $firstEmp->name,
            'station' => $firstEmp->station,
            'company' => 'BAT',
            'category' => 'Mandatory',
            'course_name' => $course->name,
            'training_course_id' => $course->id,
            'course_date' => '2025-01-10',
            'expiry_date' => '2027-01-10',
            'status' => 'valid',
        ]);

        EmployeeTrainingHistory::create([
            'employee_training_id' => $training->id,
            'employee_id' => $firstEmp->id,
            'employee_nik' => $firstEmp->nik,
            'training_course_id' => $course->id,
            'company' => 'BAT',
            'course_name' => $course->name,
            'phase' => 'Initial',
            'sequence_no' => 1,
            'completed_at' => '2025-01-10',
            'expiry_date' => '2027-01-10',
            'certificate_no' => 'CERT-HF-001',
        ]);

        $admin = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);

        $dump = app(\App\Services\Hr\EmployeeSqlExporter::class)->buildMysqlDump();
        $this->assertStringContainsString('SET NAMES utf8mb4;', $dump);
        $this->assertStringContainsString('INSERT INTO `divisions`', $dump);
        $this->assertStringContainsString('INSERT IGNORE INTO `employees`', $dump);
        $this->assertStringContainsString('SELECT `id` FROM `divisions`', $dump);
        $this->assertStringContainsString('A1234567', $dump);
        $this->assertStringContainsString('ID-CGK-001', $dump);
        $this->assertStringContainsString('INSERT INTO `registry_records`', $dump);
        $this->assertStringContainsString('INSERT IGNORE INTO `training_courses`', $dump);
        $this->assertStringContainsString('INSERT IGNORE INTO `employee_trainings`', $dump);
        $this->assertStringContainsString('INSERT INTO `employee_training_histories`', $dump);
        $this->assertStringContainsString('UPDATE `employee_trainings` `et` INNER JOIN `employees`', $dump);
        $this->assertStringContainsString('UPDATE `employee_training_histories` `eth` INNER JOIN `employee_trainings`', $dump);
        $this->assertSame(645, substr_count($dump, 'INSERT IGNORE INTO `employees`'));

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Modules\Hr\Employees::class)
            ->call('exportSql')
            ->assertFileDownloaded('employees_data_mysql_'.now()->format('Y-m-d').'.sql');

        // Fallback still produces full 645 rows from compressed dataset even when table is empty
        EmployeeTrainingHistory::query()->delete();
        EmployeeTraining::query()->delete();
        TrainingCourse::query()->delete();
        Employee::query()->forceDelete();
        RegistryRecord::where('module', 'pas')->forceDelete();

        $fallbackDump = app(\App\Services\Hr\EmployeeSqlExporter::class)->buildMysqlDump();
        $this->assertSame(645, substr_count($fallbackDump, 'INSERT IGNORE INTO `employees`'));
    }
}
