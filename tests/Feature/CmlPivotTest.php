<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\CmlLog\Pivot;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\User;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CmlPivotTest extends TestCase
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

        CbmStation::create([
            'station_code' => 'CGK',
            'station_name' => 'Soekarno-Hatta',
            'area' => CbmStation::AREA_BASE,
            'status' => 'Aktif',
        ]);

        CbmStation::create([
            'station_code' => 'DPS',
            'station_name' => 'Ngurah Rai',
            'area' => CbmStation::AREA_OUT_B,
            'status' => 'Aktif',
        ]);
    }

    public function test_cml_pivot_renders_and_aggregates_matrix_and_categories(): void
    {
        CmlLog::create([
            'aircraft_registration' => 'PK-LPA',
            'station' => 'CGK',
            'date' => now()->toDateString(),
            'operator' => 'LION AIR',
            'status' => 'Closed',
            'description' => 'Tray table arm loose at 12A',
        ]);

        CmlLog::create([
            'aircraft_registration' => 'PK-LPB',
            'station' => 'DPS',
            'date' => now()->toDateString(),
            'operator' => 'BATIK AIR',
            'status' => 'Open',
            'description' => 'Lavatory door latch stuck',
        ]);

        Livewire::actingAs($this->admin)
            ->test(Pivot::class)
            ->assertSee('CML Closed Summary')
            ->assertSee('CGK')
            ->assertSee('DPS')
            ->assertSee('LION AIR')
            ->assertSee('BATIK AIR')
            ->assertSee('Seat & Mechanism')
            ->assertSee('Lavatory System');
    }

    public function test_cml_pivot_can_filter_by_station_and_area(): void
    {
        CmlLog::create([
            'aircraft_registration' => 'PK-LPA',
            'station' => 'CGK',
            'date' => now()->toDateString(),
            'operator' => 'LION AIR',
            'status' => 'Closed',
            'description' => 'Tray table arm loose',
        ]);

        CmlLog::create([
            'aircraft_registration' => 'PK-LPB',
            'station' => 'DPS',
            'date' => now()->toDateString(),
            'operator' => 'BATIK AIR',
            'status' => 'Open',
            'description' => 'Lavatory door latch stuck',
        ]);

        Livewire::actingAs($this->admin)
            ->test(Pivot::class)
            ->set('filterArea', CbmStation::AREA_OUT_B)
            ->assertSee('DPS')
            ->assertDontSee('Soekarno-Hatta');
    }

    public function test_cml_pivot_dispatches_wa_modal(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Pivot::class)
            ->call('openWaModal')
            ->assertDispatched('open-wa-report-modal');
    }

    public function test_cml_pivot_daily_closed_counts_and_no_pekerjaan_wording(): void
    {
        CmlLog::create([
            'aircraft_registration' => 'PK-LPA',
            'station' => 'CGK',
            'date' => '2026-10-30',
            'operator' => 'LION AIR',
            'status' => 'Closed',
            'description' => 'Tray table arm loose at 12A',
        ]);

        CmlLog::create([
            'aircraft_registration' => 'PK-LPB',
            'station' => 'CGK',
            'date' => '2026-10-30',
            'operator' => 'LION AIR',
            'status' => 'Open',
            'description' => 'Armrest broken',
        ]);

        Livewire::actingAs($this->admin)
            ->test(Pivot::class)
            ->set('targetDate', '2026-10-30')
            ->assertViewHas('dailyClosed', 1)
            ->assertViewHas('dailyTotal', 2)
            ->assertDontSee('pekerjaan');
    }
}
