<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Master\CbmStations;
use App\Models\CbmStation;
use App\Models\Employee;
use App\Models\RegistryRecord;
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

        $this->assertSame(20, User::count());
        $this->assertSame(24, CbmStation::count());
        $this->assertSame(645, Employee::count());
    }
}
