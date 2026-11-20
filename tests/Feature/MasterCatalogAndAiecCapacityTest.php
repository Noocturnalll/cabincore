<?php

namespace Tests\Feature;

use App\Livewire\Modules\AircraftCleaning\CapacityView;
use App\Livewire\Modules\SpecialistProject\Index as SpecialistProjectIndex;
use App\Livewire\Modules\WoLog\Index;
use App\Models\AiecStationCapacity;
use App\Models\Aircraft;
use App\Models\StandardDefectCode;
use App\Models\User;
use App\Models\WorkshopCatalogItem;
use App\Models\WorkshopRack;
use App\Services\Aiec\StationCapabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MasterCatalogAndAiecCapacityTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['station' => 'CGK']);
        Permission::findOrCreate('menu.cleaning');
        $this->user->givePermissionTo('menu.cleaning');
        $this->actingAs($this->user);
    }

    public function test_workshop_master_catalog_and_racks_can_be_selected_in_specialist_project(): void
    {
        $catalog = WorkshopCatalogItem::create([
            'part_name' => 'Passenger Triple Seat Unit Test',
            'part_number' => 'SEAT-TEST-01',
            'category' => 'Seating System',
            'ata_chapter' => '25-20',
            'standard_lead_time_days' => 4,
            'description' => 'Test seat unit',
        ]);

        $rack = WorkshopRack::create([
            'rack_code' => 'STG-T1',
            'rack_name' => 'Staging Test Rack',
            'station' => 'BTH',
            'zone' => WorkshopRack::ZONE_INFLOW_STAGING,
        ]);

        Aircraft::firstOrCreate(['registration' => 'PK-LFF'], ['fleet' => 'B738', 'tipe' => 'B737-800', 'maskapai' => 'Lion Air', 'status' => 'Aktif']);

        Livewire::test(SpecialistProjectIndex::class)
            ->call('openIncomingModal')
            ->set('selected_catalog_id', $catalog->id)
            ->assertSet('m_part_name', 'Passenger Triple Seat Unit Test')
            ->assertSet('m_part_number', 'SEAT-TEST-01')
            ->set('m_donor_reg', 'PK-LFF')
            ->set('m_station', 'BTH (Hanggar 2)')
            ->set('m_rack_location', "{$rack->rack_name} ({$rack->rack_code})")
            ->set('m_damage_description', 'Broken recline lock')
            ->call('saveIncomingItem')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('specialist_projects', [
            'part_name' => 'Passenger Triple Seat Unit Test',
            'part_number' => 'SEAT-TEST-01',
            'donor_reg' => 'PK-LFF',
            'rack_location' => "{$rack->rack_name} ({$rack->rack_code})",
        ]);
    }

    public function test_standard_defect_code_resolves_in_quick_unplanned(): void
    {
        $defect = StandardDefectCode::firstOrCreate([
            'code' => 'CAB-2520-01',
        ], [
            'ata_chapter' => '25-20',
            'item_group' => 'Passenger Seat',
            'defect_title' => 'Passenger seat recline mechanism jammed',
            'severity' => StandardDefectCode::SEVERITY_NORMAL,
            'suggested_action' => 'Replace hydraulic cylinder',
        ]);

        Aircraft::firstOrCreate(['registration' => 'PK-LQA'], ['fleet' => 'B738', 'tipe' => 'B737-800', 'maskapai' => 'Lion Air', 'status' => 'Aktif']);

        // Testing WoLog quick unplanned entry using standard defect code in text
        Livewire::test(Index::class)
            ->set('quickText', 'PK-LQA;WO-TEST-99;CAB-2520-01;CGK;1.5')
            ->call('saveQuick')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('wo_logs', [
            'wo_number' => 'WO-TEST-99',
            'description' => "[{$defect->code}] {$defect->defect_title}",
        ]);
    }

    public function test_aiec_station_capacity_calculation_and_view(): void
    {
        $cap = AiecStationCapacity::updateOrCreate([
            'station' => 'CGK',
        ], [
            'dci_capacity' => 4,
            'dce_capacity' => 2,
            'gc_capacity' => 12,
            'remarks' => 'Main Hub - Dual Shift RON',
        ]);

        $comparison = StationCapabilityService::getNightRonCapacityComparison(now()->toDateString());
        $this->assertArrayHasKey('CGK', $comparison['rows']);
        $this->assertEquals(4, $comparison['rows']['CGK']['dci_target']);
        $this->assertEquals(2, $comparison['rows']['CGK']['dce_target']);
        $this->assertEquals(6, $comparison['rows']['CGK']['dc_target']);
        $this->assertEquals(12, $comparison['rows']['CGK']['gc_target']);

        // Livewire CapacityView test
        Livewire::test(CapacityView::class)
            ->assertSee('Deep Cleaning (DC Total)')
            ->assertSee('CGK')
            ->assertSee('Soekarno-Hatta (Jakarta)')
            ->call('openEditModal', 'CGK')
            ->assertSet('editingStationId', $cap->id)
            ->set('editDci', 5)
            ->call('saveCapacity')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('aiec_station_capacities', [
            'station' => 'CGK',
            'dci_capacity' => 5,
        ]);
    }
}
