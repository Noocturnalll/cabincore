<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Master\CbmStations;
use App\Models\CbmStation;
use App\Models\User;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CbmStationsMasterTest extends TestCase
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

    public function test_cbm_stations_master_page_renders_successfully(): void
    {
        CbmStation::create([
            'station_code' => 'CGK',
            'station_name' => 'Soekarno-Hatta International Airport',
            'area' => CbmStation::AREA_BASE,
            'pic_role' => RoleHelper::PIC_CBM,
            'status' => 'Aktif',
        ]);

        CbmStation::create([
            'station_code' => 'KNO',
            'station_name' => 'Kualanamu International Airport',
            'area' => CbmStation::AREA_OUT_A,
            'pic_role' => RoleHelper::PIC_OUT_STA_A,
            'status' => 'Aktif',
        ]);

        $this->actingAs($this->admin)
            ->get(route('master.cbm-stations'))
            ->assertOk()
            ->assertSee('Station &amp; Area CBM', false)
            ->assertSee('CGK')
            ->assertSee('KNO')
            ->assertSee('Base (CGK)')
            ->assertSee('Out Sta A');
    }

    public function test_can_filter_stations_by_area(): void
    {
        CbmStation::create([
            'station_code' => 'CGK',
            'station_name' => 'Soekarno-Hatta International Airport',
            'area' => CbmStation::AREA_BASE,
            'status' => 'Aktif',
        ]);

        CbmStation::create([
            'station_code' => 'DPS',
            'station_name' => 'Ngurah Rai International Airport',
            'area' => CbmStation::AREA_OUT_B,
            'status' => 'Aktif',
        ]);

        Livewire::actingAs($this->admin)
            ->test(CbmStations::class)
            ->set('areaFilter', CbmStation::AREA_OUT_B)
            ->assertSee('DPS')
            ->assertDontSee('Soekarno-Hatta');
    }

    public function test_can_create_new_station_via_master_data(): void
    {
        Livewire::actingAs($this->admin)
            ->test(CbmStations::class)
            ->call('openCreateModal')
            ->set('station_code', 'SUB')
            ->set('station_name', 'Juanda International Airport')
            ->set('area', CbmStation::AREA_OUT_B)
            ->set('pic_role', RoleHelper::PIC_OUT_STA_B)
            ->set('status', 'Aktif')
            ->call('save')
            ->assertDispatched('notify');

        $this->assertDatabaseHas('cbm_stations', [
            'station_code' => 'SUB',
            'area' => CbmStation::AREA_OUT_B,
            'status' => 'Aktif',
        ]);
    }
}
