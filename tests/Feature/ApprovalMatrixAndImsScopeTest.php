<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Master\Approvals;
use App\Livewire\Modules\Ims\Master\Items as ImsItems;
use App\Livewire\Modules\Ims\Master\Locations as ImsLocations;
use App\Models\Airport;
use App\Models\ApprovalAssignment;
use App\Models\Ims\Category;
use App\Models\Ims\Item;
use App\Models\Ims\Location;
use App\Models\Ims\Unit;
use App\Models\RosterScheduleRequest;
use App\Models\User;
use App\Services\ApprovalMatrixService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ApprovalMatrixAndImsScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_assign_per_user_approvals_and_station_scopes_dynamically(): void
    {
        $this->seed(RegistryPermissionSeeder::class);

        $admin = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);

        $userA = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => 'CGK']);
        $userB = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => 'SUB']);
        $userC = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $userC->givePermissionTo('workforce.approve');

        // 1. Both separate pages render cleanly
        $this->actingAs($admin)
            ->get('/master/approvals')
            ->assertOk()
            ->assertSee('Approval Master')
            ->assertSee('Approval SPD');

        $this->actingAs($admin)
            ->get('/master/ims-stock')
            ->assertOk()
            ->assertSee('IMS Stock Controller Master')
            ->assertSee('Pengatur Stok IMS Station')
            ->assertSee('Pengatur Stok IMS Specialist Project');

        // 2. Assign User A -> Approval SPD (CGK only) via modal
        Livewire::actingAs($admin)
            ->test(Approvals::class)
            ->call('openUserModal', $userA->id)
            ->set('selectedCapabilities', [ApprovalAssignment::CAP_APPROVE_SPD])
            ->set('allStations', false)
            ->set('selectedStations', ['CGK'])
            ->set('notes', 'Approver SPD khusus CGK')
            ->call('saveUserModal')
            ->assertHasNoErrors();

        // 3. Assign User B -> Approval Training (All stations) via modal
        Livewire::actingAs($admin)
            ->test(Approvals::class)
            ->call('openUserModal', $userB->id)
            ->set('selectedCapabilities', [ApprovalAssignment::CAP_APPROVE_TRAINING])
            ->set('allStations', true)
            ->call('saveUserModal')
            ->assertHasNoErrors();

        $service = app(ApprovalMatrixService::class);

        // User A: ONLY SPD at CGK
        $this->assertTrue($service->canApproveWorkforce($userA, RosterScheduleRequest::MODULE_SPD, 'CGK'));
        $this->assertFalse($service->canApproveWorkforce($userA, RosterScheduleRequest::MODULE_SPD, 'SUB'));
        $this->assertFalse($service->canApproveWorkforce($userA, RosterScheduleRequest::MODULE_TRAINING, 'CGK'));

        // User B: ONLY Training at any station
        $this->assertTrue($service->canApproveWorkforce($userB, RosterScheduleRequest::MODULE_TRAINING, 'SUB'));
        $this->assertTrue($service->canApproveWorkforce($userB, RosterScheduleRequest::MODULE_TRAINING, 'CGK'));
        $this->assertFalse($service->canApproveWorkforce($userB, RosterScheduleRequest::MODULE_SPD, 'SUB'));

        // User C (not checked in Master Approval): blocked on SPD & Training once configured, still allowed on Assessment (unconfigured fallback)
        $this->assertFalse($service->canApproveWorkforce($userC, RosterScheduleRequest::MODULE_SPD, 'CGK'));
        $this->assertFalse($service->canApproveWorkforce($userC, RosterScheduleRequest::MODULE_TRAINING, 'CGK'));
        $this->assertTrue($service->canApproveWorkforce($userC, RosterScheduleRequest::MODULE_ASSESSMENT, 'CGK'));

        // Super Admin always allowed
        $this->assertTrue($service->canApproveWorkforce($admin, RosterScheduleRequest::MODULE_SPD, 'SUB'));
    }

    public function test_ims_station_and_specialist_project_stock_managers_are_separated_and_enforced(): void
    {
        $this->seed(RegistryPermissionSeeder::class);

        Airport::firstOrCreate(['kode' => 'CGK'], ['nama' => 'Soekarno-Hatta', 'kota' => 'Tangerang', 'status' => 'Aktif']);
        Airport::firstOrCreate(['kode' => 'BTH'], ['nama' => 'Hang Nadim', 'kota' => 'Batam', 'status' => 'Aktif']);

        $cat = Category::create(['code' => 'CAT-01', 'name' => 'Cabin Part', 'is_active' => true]);
        $unit = Unit::create(['code' => 'EA', 'name' => 'Each', 'is_active' => true]);

        $admin = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);

        $stationMgr = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => 'CGK']);
        $specialistMgr = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => 'BTH']);

        $service = app(ApprovalMatrixService::class);
        $service->syncUserAssignments($stationMgr, [ApprovalAssignment::CAP_IMS_STOCK_STATION], ['CGK'], $admin->id);
        $service->syncUserAssignments($specialistMgr, [ApprovalAssignment::CAP_IMS_STOCK_SPECIALIST], ['BTH'], $admin->id);

        // Station manager can create CGK IMS Station location & item
        Livewire::actingAs($stationMgr->fresh())
            ->test(ImsLocations::class)
            ->call('create')
            ->set('form.code', 'LOC-CGK-01')
            ->set('form.name', 'Gudang Cabin CGK')
            ->set('form.type', 'warehouse')
            ->set('form.scope_type', 'station')
            ->set('form.station_code', 'CGK')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('ims_locations', [
            'code' => 'LOC-CGK-01',
            'scope_type' => 'station',
            'station_code' => 'CGK',
        ]);

        // Station manager CANNOT create Specialist Project location
        Livewire::actingAs($stationMgr->fresh())
            ->test(ImsLocations::class)
            ->call('create')
            ->set('form.code', 'LOC-SP-DENY')
            ->set('form.name', 'Unauthorized Specialist Rack')
            ->set('form.type', 'rack')
            ->set('form.scope_type', 'specialist_project')
            ->set('form.station_code', 'BTH')
            ->call('save')
            ->assertForbidden();

        // Specialist manager CAN create Specialist Project item at BTH
        Livewire::actingAs($specialistMgr->fresh())
            ->test(ImsItems::class)
            ->call('create')
            ->set('form.part_number', 'SP-PN-900')
            ->set('form.name', 'Seat Cover Leather BTH')
            ->set('form.category_id', $cat->id)
            ->set('form.unit_id', $unit->id)
            ->set('form.scope_type', 'specialist_project')
            ->set('form.station_code', 'BTH')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('ims_items', [
            'part_number' => 'SP-PN-900',
            'scope_type' => 'specialist_project',
            'station_code' => 'BTH',
        ]);

        // Master Hub lists Master Approval, Pengatur Stok IMS, & IMS Master links separately
        $this->actingAs($admin)
            ->get('/master/center')
            ->assertOk()
            ->assertSee('Master Approval')
            ->assertSee('Pengatur Stok IMS')
            ->assertSee('IMS Master Barang')
            ->assertSee('IMS Lokasi &amp; Rak', false);
    }
}
