<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\AcHealthy\Index as AcHealthyIndex;
use App\Livewire\Modules\Inspection\PnMaster as PnMasterComponent;
use App\Livewire\Modules\Inspection\ProductionSurveillance;
use App\Livewire\Modules\Ppo\Index as PpoIndex;
use App\Livewire\Modules\SpecialistProject\Index as SpecialistProjectIndex;
use App\Livewire\Modules\TransitCheck\Index as TransitCheckIndex;
use App\Livewire\Tools\Equipment as ToolsEquipment;
use App\Models\Aoc;
use App\Models\CbmStation;
use App\Models\MasterEntry;
use App\Models\User;
use App\Services\Master\MasterSettings;
use Database\Seeders\CbmStationSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DynamicMasterDropdownsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RegistryPermissionSeeder::class);
        $this->seed(MasterDataSeeder::class);
        $this->seed(CbmStationSeeder::class);

        $this->admin = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
            'station' => 'CGK',
        ]);
        $this->admin->assignRole(RoleHelper::SUPER_ADMIN);
    }

    public function test_custom_master_station_appears_dynamically_in_specialist_project_and_transit_check(): void
    {
        CbmStation::create([
            'station_code' => 'ZZZ',
            'station_name' => 'Custom Dynamic Test Airport',
            'area' => RoleHelper::KORHUB_1,
            'korhub' => RoleHelper::KORHUB_1,
            'status' => 'Aktif',
        ]);
        CbmStation::flushCache();

        Livewire::actingAs($this->admin)
            ->test(SpecialistProjectIndex::class)
            ->call('openIncomingModal')
            ->assertSee('ZZZ')
            ->assertSee('Custom Dynamic Test Airport');

        Livewire::actingAs($this->admin)
            ->test(TransitCheckIndex::class)
            ->assertSee('ZZZ (Custom Dynamic Test Airport)');
    }

    public function test_custom_master_entries_appear_dynamically_in_operational_and_inspection_dropdowns(): void
    {
        MasterEntry::create([
            'type' => 'cleaning_type',
            'code' => 'CUSTOM_CLN',
            'label' => 'Custom Sterilization Cleaning',
            'attrs' => [],
            'sort_order' => 99,
            'is_active' => true,
        ]);
        MasterEntry::create([
            'type' => 'team',
            'code' => 'CUSTOM_DIV',
            'label' => 'Custom Avionics Division',
            'attrs' => ['capacity' => 'Ya', 'division' => 'Avionics'],
            'sort_order' => 99,
            'is_active' => true,
        ]);
        MasterEntry::create([
            'type' => 'inspection_area_dept',
            'code' => 'CARGO_HOLD',
            'label' => 'CARGO HOLD CUSTOM',
            'attrs' => [],
            'sort_order' => 99,
            'is_active' => true,
        ]);
        MasterEntry::create([
            'type' => 'manual_doc_type',
            'code' => 'WDM',
            'label' => 'WDM - Wiring Diagram Manual',
            'attrs' => [],
            'sort_order' => 99,
            'is_active' => true,
        ]);
        MasterEntry::create([
            'type' => 'ppo_slot',
            'code' => 'C-Check Slot',
            'label' => 'C-Check Hangar Slot',
            'attrs' => [],
            'sort_order' => 99,
            'is_active' => true,
        ]);
        MasterSettings::flush();

        Livewire::actingAs($this->admin)
            ->test(AcHealthyIndex::class)
            ->assertSee('Custom Sterilization Cleaning');

        Livewire::actingAs($this->admin)
            ->test(ToolsEquipment::class)
            ->call('setTab', 'requests')
            ->assertSee('CUSTOM_DIV (Custom Avionics Division)');

        Livewire::actingAs($this->admin)
            ->test(ProductionSurveillance::class)
            ->call('openCreateModal')
            ->assertSee('CARGO HOLD CUSTOM');

        Livewire::actingAs($this->admin)
            ->test(PnMasterComponent::class)
            ->assertSee('WDM - Wiring Diagram Manual');

        Livewire::actingAs($this->admin)
            ->test(PpoIndex::class)
            ->call('openScheduleModal')
            ->assertSee('C-Check Hangar Slot');
    }

    public function test_master_settings_covers_all_new_dynamic_types_and_active_aocs(): void
    {
        Aoc::create([
            'code' => 'ZZ',
            'name' => 'Custom Airways',
            'is_active' => true,
            'sort_order' => 99,
        ]);
        Aoc::flushCache();

        $this->assertArrayHasKey('ZZ', Aoc::activeOptions());
        $this->assertContains('CUSTOM AIRWAYS', Aoc::activeUpperNames());

        $ms = app(MasterSettings::class);
        foreach ([
            'cleaning_type',
            'maintenance_doc_type',
            'aircraft_ops_status',
            'ppo_slot',
            'inspection_area_dept',
            'self_audit_objectivity',
            'training_category',
            'assessment_grade',
            'asset_maintenance_type',
            'ims_location_type',
        ] as $type) {
            $this->assertNotEmpty($ms->options($type), "MasterSettings type [{$type}] must return options.");
        }

        $this->assertArrayHasKey('sakit', $ms->attendanceRecordStatusOptions());
        $this->assertArrayHasKey('hadir', $ms->attendanceRecordStatusOptions());
    }
}
