<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\AcHealthy\Index;
use App\Models\AircraftCleaning;
use App\Models\User;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AcHealthyTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsProductionUser(): User
    {
        $this->seed(RegistryPermissionSeeder::class);

        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_ac_healthy_page_renders_with_aiec_cleaning_data(): void
    {
        $user = $this->actingAsProductionUser();

        // Seed sample AIEC cleaning data
        AircraftCleaning::create([
            'aircraft_registration' => 'PK-LQF',
            'date' => now()->toDateString(),
            'shift' => 'Pagi',
            'type' => 'DCI',
            'status' => 'Closed',
            'station' => 'CGK',
            'operator' => 'Lion Air',
            'man_power' => 4,
            'man_hour' => 2.5,
            'remarks' => 'DCI cleaning tuntas di CGK',
            'import_source' => 'aiec_report',
        ]);

        AircraftCleaning::create([
            'aircraft_registration' => 'PK-BGF',
            'date' => now()->toDateString(),
            'shift' => 'Malam',
            'type' => 'Transit',
            'status' => 'Closed',
            'station' => 'SUB',
            'operator' => 'Batik Air',
            'man_power' => 2,
            'man_hour' => 1.0,
            'remarks' => 'Transit cleaning tuntas di SUB',
            'import_source' => 'aiec_report',
        ]);

        $this->actingAs($user)
            ->get('/modules/ac-healthy')
            ->assertOk()
            ->assertSee('AC Healthy')
            ->assertSee('Daily Cleanliness')
            ->assertSee('PK-LQF')
            ->assertSee('PK-BGF')
            ->assertSee('Healthy');
    }

    public function test_ac_healthy_filters_and_tabs_work(): void
    {
        $user = $this->actingAsProductionUser();

        AircraftCleaning::create([
            'aircraft_registration' => 'PK-LQA',
            'date' => now()->toDateString(),
            'shift' => 'Siang',
            'type' => 'DCE',
            'status' => 'Closed',
            'station' => 'CGK',
            'operator' => 'Lion Air',
            'import_source' => 'aiec_report',
        ]);

        AircraftCleaning::create([
            'aircraft_registration' => 'PK-SAJ',
            'date' => now()->toDateString(),
            'shift' => 'Malam',
            'type' => 'General',
            'status' => 'Closed',
            'station' => 'KNO',
            'operator' => 'Super Air Jet',
            'import_source' => 'aiec_report',
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertSee('PK-LQA')
            ->assertSee('PK-SAJ')
            // Test search
            ->set('search', 'PK-LQA')
            ->assertSee('PK-LQA')
            ->assertDontSee('PK-SAJ')
            ->set('search', '')
            // Test station filter
            ->set('stationFilter', 'KNO')
            ->assertSee('PK-SAJ')
            ->assertDontSee('PK-LQA')
            ->set('stationFilter', '')
            // Test switch tab to log
            ->call('setTab', 'log')
            ->assertSet('activeTab', 'log')
            ->assertSee('Log Laporan Daily AIEC');
    }
}
