<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\AircraftCleaning\LongGroundTime as CleaningLgt;
use App\Livewire\Modules\JobDesk\Index as JobDeskIndex;
use App\Livewire\Modules\NsrdiLog\Index as NsrdiLogIndex;
use App\Livewire\Modules\SpecialistProject\Index as SpecialistProjectIndex;
use App\Models\CbmStation;
use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\Ims\Category as ImsCategory;
use App\Models\Ims\Item as ImsItem;
use App\Models\Ims\Location as ImsLocation;
use App\Models\Ims\RepairWaiting;
use App\Models\Ims\Stock as ImsStock;
use App\Models\Ims\Unit as ImsUnit;
use App\Models\LgtRecord;
use App\Models\NsrdiLog;
use App\Models\SpecialistProject;
use App\Models\User;
use App\Services\Ims\PartStockLookupService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CrossModuleIntegrationsTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);
        $this->actingAs($user);

        CbmStation::firstOrCreate(
            ['station_code' => 'CGK'],
            ['station_name' => 'Soekarno-Hatta', 'status' => 'Aktif', 'has_cbm' => true, 'has_aiec' => true]
        );

        return $user;
    }

    public function test_specialist_project_sends_us_part_to_ims_repair_and_displays_stage_badge(): void
    {
        $this->actingAsAdmin();

        $project = SpecialistProject::create([
            'code' => 'SP-RO-001',
            'ro_number' => 'RO-CBM-2026-0001',
            'us_tag_number' => 'US-2026-0001',
            'has_physical_label' => true,
            'title' => 'Armrest Assy 12A Broken',
            'part_name' => 'Armrest Assy',
            'part_number' => 'PN-ARM-99',
            'quantity' => 2,
            'reg' => 'PK-LQP',
            'donor_reg' => 'PK-LQP',
            'type' => 'Repair',
            'station' => 'CGK',
            'start_date' => now()->toDateString(),
            'target_date' => now()->addDays(7)->toDateString(),
            'lead' => 'Workshop Lead',
            'category' => SpecialistProject::CAT_INCOMING,
            'condition' => SpecialistProject::COND_UNSERVICEABLE,
            'priority' => SpecialistProject::PRIORITY_URGENT,
            'status' => SpecialistProject::STATUS_QUEUED,
        ]);

        Livewire::test(SpecialistProjectIndex::class)
            ->set('activeTab', 'incoming')
            ->assertSee('+ IMS Repair')
            ->call('sendToImsRepair', $project->id)
            ->assertHasNoErrors();

        $project->refresh();
        $this->assertNotEmpty($project->ims_repair_code);

        $waiting = RepairWaiting::where('repair_code', $project->ims_repair_code)->first();
        $this->assertNotNull($waiting);
        $this->assertSame(2, (int) $waiting->qty);
        $this->assertSame('PK-LQP', $waiting->aircraft_registration);
        $this->assertSame('high', $waiting->priority);
        $this->assertStringContainsString('RO-CBM-2026-0001', (string) $waiting->fault_description);

        // Sending again does not create duplicate IMS RepairWaiting rows
        Livewire::test(SpecialistProjectIndex::class)
            ->set('activeTab', 'incoming')
            ->assertSee($project->ims_repair_code)
            ->assertSee('Intake IMS')
            ->call('sendToImsRepair', $project->id);

        $this->assertSame(1, RepairWaiting::where('repair_code', $project->ims_repair_code)->count());
    }

    public function test_lgt_cleaning_reads_and_updates_aiec_status_directly_on_lgt_records(): void
    {
        $this->actingAsAdmin();

        $lgt = LgtRecord::create([
            'work_date' => now()->toDateString(),
            'station' => 'CGK',
            'aircraft_registration' => 'PK-LGT',
            'sta_time' => '08:00',
            'std_time' => '15:00',
            'cbm_action' => 'Seat cover check',
            'cbm_status' => 'OPEN',
            'aiec_action' => 'Deep Cleaning Interior',
            'aiec_mp' => '4 MP',
            'aiec_status' => 'OPEN',
        ]);

        Livewire::test(CleaningLgt::class)
            ->assertSee('PK-LGT')
            ->assertSee('Deep Cleaning Interior')
            ->call('setAiecStatus', $lgt->id, 'CLOSED')
            ->assertHasNoErrors();

        $lgt->refresh();
        $this->assertSame('CLOSED', $lgt->aiec_status);
        $this->assertSame('OPEN', $lgt->cbm_status, 'updating AIEC status must not alter CBM status');

        Livewire::test(CleaningLgt::class)
            ->call('openAiecEdit', $lgt->id)
            ->set('editAiecAction', 'DCI + Lavatory Sanitize')
            ->set('editAiecMp', '5 MP')
            ->set('editAiecStatus', 'OPEN')
            ->call('saveAiecUpdate')
            ->assertHasNoErrors();

        $lgt->refresh();
        $this->assertSame('DCI + Lavatory Sanitize', $lgt->aiec_action);
        $this->assertSame('5 MP', $lgt->aiec_mp);
        $this->assertSame('OPEN', $lgt->aiec_status);
    }

    public function test_ims_stock_badges_render_accurately_in_nsrdi_and_jobdesk(): void
    {
        $this->actingAsAdmin();

        $cat = ImsCategory::create(['code' => 'CABIN', 'name' => 'Cabin Parts', 'is_active' => true]);
        $unit = ImsUnit::create(['code' => 'EA', 'name' => 'Each', 'is_active' => true]);
        $loc = ImsLocation::create(['code' => 'CGK-R1', 'name' => 'Rak A1', 'type' => 'rack', 'is_active' => true]);

        $itemInStock = ImsItem::create([
            'part_number' => 'PN-AVAIL-01',
            'name' => 'Seat Cushion',
            'description' => 'Seat cushion cabin part',
            'category_id' => $cat->id,
            'unit_id' => $unit->id,
            'is_active' => true,
        ]);
        ImsStock::create([
            'item_id' => $itemInStock->id,
            'location_id' => $loc->id,
            'qty_on_hand' => 7,
        ]);

        $itemZero = ImsItem::create([
            'part_number' => 'PN-ZERO-02',
            'name' => 'Tray Table Latch',
            'description' => 'Tray table latch cabin part',
            'category_id' => $cat->id,
            'unit_id' => $unit->id,
            'is_active' => true,
        ]);
        ImsStock::create([
            'item_id' => $itemZero->id,
            'location_id' => $loc->id,
            'qty_on_hand' => 0,
        ]);

        $map = app(PartStockLookupService::class)->lookupByPartNumbers(['PN-AVAIL-01', 'PN-ZERO-02', 'PN-UNKNOWN-03']);
        $this->assertTrue($map['PN-AVAIL-01']['is_available']);
        $this->assertSame(7.0, $map['PN-AVAIL-01']['total_qty']);
        $this->assertFalse($map['PN-ZERO-02']['is_available']);
        $this->assertArrayNotHasKey('PN-UNKNOWN-03', $map);

        $today = now()->toDateString();
        $dja = DailyJobAssignment::create([
            'date' => $today,
            'station' => 'CGK',
            'aircraft_registration' => 'PK-NS1',
            'job_type' => 'AOC/NSRDI',
            'task_id' => 'NS-IMS-1',
            'description' => 'Seat cushion torn',
        ]);

        NsrdiLog::create([
            'dja_id' => $dja->id,
            'plan_date' => $today,
            'plan_station' => 'CGK',
            'aircraft_registration' => 'PK-NS1',
            'nsrdi_number' => 'NS-IMS-1',
            'part_number' => 'PN-AVAIL-01',
            'category' => 'CBM',
            'status' => 'Open',
        ]);

        DmiLog::create([
            'dja_id' => $dja->id,
            'date' => $today,
            'plan_station' => 'CGK',
            'aircraft_registration' => 'PK-NS1',
            'dmi_number' => 'DMI-IMS-2',
            'pn_required' => 'PN-ZERO-02',
            'status' => 'Open',
        ]);

        // NSRDI module shows green IMS stock badge
        Livewire::test(NsrdiLogIndex::class)
            ->set('dateFilter', $today)
            ->assertSee('PN-AVAIL-01')
            ->assertSee('IMS: 7 EA');

        // JobDesk NSRDI tab shows available badge and DMI tab shows out-of-stock badge
        Livewire::test(JobDeskIndex::class)
            ->set('sourceFilter', 'nsrdi')
            ->set('dateFilter', $today)
            ->assertSee('IMS: 7 EA')
            ->set('sourceFilter', 'dmi')
            ->assertSee('IMS: Habis (0)');
    }
}
