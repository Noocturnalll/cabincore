<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\CbmStation;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\CbmStationSeeder;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserEmployeeSupervisorSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
        $this->seed(CbmStationSeeder::class);
    }

    public function test_typing_nik_in_create_modal_autofills_fields_and_supervisor_from_employee_db(): void
    {
        $admin = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);

        $rokib = User::factory()->create([
            'nik' => '83040043',
            'name' => 'Muhammad Rokib',
            'station' => 'CGK',
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $rokib->assignRole(RoleHelper::PIC_CBM);

        $divCabin = Division::firstOrCreate(['name' => 'Cabin']);
        CbmStation::where('station_code', 'CGK')->update(['status' => 'Aktif']);

        Employee::create([
            'nik' => '241924',
            'name' => 'JIHAN DWI TAMIRA',
            'station' => 'CGK',
            'division_id' => $divCabin->id,
            'supervisor_name' => 'M. ROKIB',
            'status' => 'Aktif',
        ]);

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('create')
            ->set('nik', '241924')
            ->assertSet('name', 'Jihan Dwi Tamira')
            ->assertSet('email', '241924@bat.local')
            ->assertSet('station', 'CGK')
            ->assertSet('korhub', RoleHelper::KORHUB_1)
            ->assertSet('division_id', $divCabin->id)
            ->assertSet('supervisor_id', $rokib->id);
    }

    public function test_edit_modal_can_pull_supervisor_and_bulk_sync_updates_matched_users(): void
    {
        $admin = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);

        $posStaff = Position::firstOrCreate(['name' => 'Staff']);

        $supervisor = User::factory()->create([
            'nik' => '53020311',
            'name' => 'Bambang Yuliardi',
            'station' => 'CGK',
            'korhub' => RoleHelper::KORHUB_1,
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $supervisor->assignRole(RoleHelper::PIC_CBM);

        $existingSup = User::factory()->create([
            'nik' => '83075251',
            'name' => 'Jaka Suripto',
            'station' => 'CGK',
            'status' => 'active',
            'is_default_password' => false,
        ]);

        $jihan = User::factory()->create([
            'nik' => '241924',
            'name' => 'Jihan Dwi Tamira',
            'station' => 'CGK',
            'position_id' => $posStaff->id,
            'supervisor_id' => null,
            'status' => 'active',
            'is_default_password' => false,
        ]);

        $unmatchedUser = User::factory()->create([
            'nik' => '240881',
            'name' => 'Lira Andini',
            'station' => 'MDC',
            'position_id' => $posStaff->id,
            'supervisor_id' => $existingSup->id,
            'status' => 'active',
            'is_default_password' => false,
        ]);

        Employee::create([
            'nik' => '241924',
            'name' => 'JIHAN DWI TAMIRA',
            'station' => 'CGK',
            'supervisor_name' => 'BAMBANG YULIARDI',
            'status' => 'Aktif',
        ]);

        Employee::create([
            'nik' => '240881',
            'name' => 'LIRA ANDINI',
            'station' => 'MDC',
            'supervisor_name' => 'DENNIS FEBRIAN KIRANA',
            'status' => 'Aktif',
        ]);

        // Test manual pull button inside edit modal first
        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('edit', $jihan->id)
            ->call('fillSupervisorFromEmployee')
            ->assertSet('supervisor_id', $supervisor->id);

        // Now reset supervisor_id to null and test bulk sync button across all users
        $jihan->update(['supervisor_id' => null]);

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('syncSupervisorsFromEmployees')
            ->assertDispatched('notify');

        $this->assertSame($supervisor->id, $jihan->fresh()->supervisor_id);
        // Existing supervisor on user with unmatched Employee supervisor must be preserved
        $this->assertSame($existingSup->id, $unmatchedUser->fresh()->supervisor_id);
    }
}
