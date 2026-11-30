<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Auth\ForcePasswordReset;
use App\Livewire\Modules\AcMovement\Index as AcMovementIndex;
use App\Livewire\Modules\AircraftCleaning\Sync as CleaningSync;
use App\Livewire\Modules\Assets\Index as AssetsIndex;
use App\Livewire\Modules\DailyJobAssigment\Index as DjaIndex;
use App\Livewire\Modules\DjaNsrdiR00\Index as DjaNsrdiR00Index;
use App\Livewire\Modules\Ims\Approval\Index as ImsApprovalIndex;
use App\Livewire\Modules\Ims\Master\Items as ImsItems;
use App\Livewire\Modules\Ims\Master\Locations as ImsLocations;
use App\Livewire\Modules\Inspection\AcSurveillance;
use App\Livewire\Modules\Inspection\IctFindings;
use App\Livewire\Modules\Inspection\PnInvestigate;
use App\Livewire\Modules\Inspection\SelfAudit as SelfAuditComponent;
use App\Livewire\Modules\Ppo\Index as PpoIndex;
use App\Livewire\Modules\Registry\Index as RegistryIndex;
use App\Livewire\Modules\Stretcher\Index as StretcherIndex;
use App\Livewire\Modules\WoLog\Index as WoLogIndex;
use App\Livewire\Tools\Equipment as ToolsEquipmentComponent;
use App\Models\AcscInspection;
use App\Models\Airport;
use App\Models\ApprovalAssignment;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\DailyJobAssignment;
use App\Models\Division;
use App\Models\DjaNsrdiR00;
use App\Models\Employee;
use App\Models\IctFinding;
use App\Models\Ims\Category as ImsCategory;
use App\Models\Ims\Item as ImsItem;
use App\Models\Ims\Location as ImsLocation;
use App\Models\Ims\Transaction as ImsTransaction;
use App\Models\Ims\TransactionItem as ImsTransactionItem;
use App\Models\Ims\Unit as ImsUnit;
use App\Models\PnInvestigation;
use App\Models\PpoSchedule;
use App\Models\RegistryRecord;
use App\Models\RosterScheduleRequest;
use App\Models\SelfAudit;
use App\Models\SelfAuditDefect;
use App\Models\Stretcher;
use App\Models\StretcherTransaction;
use App\Models\SyncSetting;
use App\Models\ToolEquipment;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Acsc\AcscDefectPhotoService;
use App\Services\Roster\RosterScheduleRequestService;
use App\Services\Tools\ToolEquipmentService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ComprehensiveSecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
        Cache::flush();

        foreach ([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::COD, RoleHelper::ADMIN_CGK] as $coreRole) {
            Role::findOrCreate($coreRole, 'web');
        }
    }

    private function makeRoleUser(string $roleName, array $permissions = [], array $attrs = []): User
    {
        $role = Role::findOrCreate($roleName, 'web');
        foreach ($permissions as $perm) {
            Permission::findOrCreate($perm, 'web');
        }
        if ($permissions !== []) {
            $role->givePermissionTo($permissions);
        }

        $user = User::factory()->create(array_merge([
            'status' => 'active',
            'is_default_password' => false,
        ], $attrs));
        $user->assignRole($role);

        return $user;
    }

    private function makeStationTechnician(string $station = 'SUB', array $permissions = ['menu.production']): User
    {
        $division = Division::firstOrCreate(['name' => 'Cabin']);

        return $this->makeRoleUser('Station Technician Test', $permissions, [
            'station' => $station,
            'division_id' => $division->id,
        ]);
    }

    private function ensureAirports(): array
    {
        $cgk = Airport::firstOrCreate(['kode' => 'CGK'], ['nama' => 'Soekarno-Hatta', 'kota' => 'Tangerang']);
        $sub = Airport::firstOrCreate(['kode' => 'SUB'], ['nama' => 'Juanda', 'kota' => 'Surabaya']);
        $dps = Airport::firstOrCreate(['kode' => 'DPS'], ['nama' => 'I Gusti Ngurah Rai', 'kota' => 'Denpasar']);

        return [$cgk, $sub, $dps];
    }

    public function test_private_local_disk_does_not_expose_http_storage_route(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('acsc-defects/confidential-evidence.jpg', 'binary-jpeg-stub');

        $this->assertFalse((bool) config('filesystems.disks.local.serve'));

        $admin = $this->makeRoleUser(RoleHelper::SUPER_ADMIN);

        $this->actingAs($admin)
            ->get('/storage/acsc-defects/confidential-evidence.jpg')
            ->assertNotFound();
    }

    public function test_force_password_reset_blocks_account_with_already_changed_password(): void
    {
        $originalHash = Hash::make('OriginalStrongPass99');
        $user = $this->makeRoleUser('Standard Operator', ['dashboard.view'], [
            'password' => $originalHash,
            'is_default_password' => false,
        ]);

        Livewire::actingAs($user)
            ->test(ForcePasswordReset::class)
            ->assertRedirect(route('profile.index'));

        $user->forceFill(['is_default_password' => true])->save();

        $component = Livewire::actingAs($user)->test(ForcePasswordReset::class);

        // Concurrent/post-init state flip before updatePassword executes
        $user->forceFill(['is_default_password' => false])->save();

        $component
            ->set('password', 'AttackerTakeover123')
            ->set('password_confirmation', 'AttackerTakeover123')
            ->call('updatePassword')
            ->assertForbidden();

        $this->assertTrue(Hash::check('OriginalStrongPass99', $user->fresh()->password));
    }

    public function test_global_google_sheet_source_cannot_be_overwritten_by_station_technician_or_viewer(): void
    {
        $tech = $this->makeStationTechnician('SUB', ['menu.production', 'menu.cleaning', 'kpi.view']);
        SyncSetting::saveSpreadsheetId(SyncSetting::DjaR00, '1OriginalOfficialSheetId0000000000000000000');

        Livewire::actingAs($tech)
            ->test(DjaIndex::class)
            ->set('sheetUrl', '1AttackerPoisonSheetId99999999999999999999')
            ->call('syncNow')
            ->assertForbidden();

        Livewire::actingAs($tech)
            ->test(AcMovementIndex::class)
            ->set('sheetUrl', '1AttackerPoisonSheetId99999999999999999999')
            ->call('syncNow')
            ->assertForbidden();

        Livewire::actingAs($tech)
            ->test(CleaningSync::class)
            ->set('sheetUrl', '1AttackerPoisonSheetId99999999999999999999')
            ->call('syncNow')
            ->assertForbidden();

        Livewire::actingAs($tech)
            ->test(DjaNsrdiR00Index::class)
            ->set('sheetUrl', '1AttackerPoisonSheetId99999999999999999999')
            ->call('syncFromGss')
            ->assertForbidden();

        $this->assertSame(
            '1OriginalOfficialSheetId0000000000000000000',
            SyncSetting::spreadsheetIdFor(SyncSetting::DjaR00)
        );
    }

    public function test_tools_equipment_blocks_cross_station_idor_edit_delete_and_locks_selected_item_id(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        [$cgk] = $this->ensureAirports();

        $cgkTool = ToolEquipment::create([
            'nama' => 'CGK Calibration Torque Wrench',
            'serial_number' => 'CGK-TW-77',
            'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
            'item_kind' => ToolEquipment::KIND_TOOLS,
            'division' => 'CBM',
            'category' => 'Hand Tools',
            'stok' => 4,
            'min_stock' => 2,
            'airport_id' => $cgk->id,
            'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
        ]);

        $subPic = $this->makeRoleUser(RoleHelper::PIC_CBM, ['menu.production'], [
            'station' => 'SUB',
        ]);

        Livewire::actingAs($subPic)
            ->test(ToolsEquipmentComponent::class)
            ->call('openEditItemModal', $cgkTool->id)
            ->assertForbidden();

        Livewire::actingAs($subPic)
            ->test(ToolsEquipmentComponent::class)
            ->call('deleteItem', $cgkTool->id)
            ->assertForbidden();

        $this->assertDatabaseHas('tools_equipment', ['id' => $cgkTool->id, 'airport_id' => $cgk->id]);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::actingAs($subPic)
            ->test(ToolsEquipmentComponent::class)
            ->set('selectedItemId', $cgkTool->id);
    }

    public function test_ims_master_items_and_locations_block_cross_station_idor_and_lock_edit_id(): void
    {
        $this->ensureAirports();
        $category = ImsCategory::create(['code' => 'CAT-SEC', 'name' => 'Cabin Sec', 'is_active' => true]);
        $unit = ImsUnit::create(['code' => 'EA', 'name' => 'Each', 'is_active' => true]);

        $cgkLocation = ImsLocation::create([
            'code' => 'CGK-RACK-01',
            'name' => 'CGK Main Store',
            'type' => 'rack',
            'scope_type' => 'station',
            'station_code' => 'CGK',
            'is_active' => true,
        ]);

        $cgkItem = ImsItem::create([
            'part_number' => 'PN-CGK-SECRET-01',
            'name' => 'CGK Restricted Actuator',
            'description' => 'Restricted CGK inventory item',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'scope_type' => 'station',
            'station_code' => 'CGK',
            'is_active' => true,
        ]);

        $subManager = $this->makeStationTechnician('SUB', ['ims.master.view', 'ims.master.manage']);
        ApprovalAssignment::create([
            'user_id' => $subManager->id,
            'capability' => ApprovalAssignment::CAP_IMS_STOCK_STATION,
            'station_scopes' => ['SUB'],
            'approval_level' => 1,
            'is_active' => true,
        ]);
        Cache::forget(ApprovalAssignment::CACHE_KEY);

        Livewire::actingAs($subManager)
            ->test(ImsItems::class)
            ->call('edit', $cgkItem->id)
            ->assertForbidden();

        Livewire::actingAs($subManager)
            ->test(ImsLocations::class)
            ->call('edit', $cgkLocation->id)
            ->assertForbidden();

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::actingAs($subManager)
            ->test(ImsItems::class)
            ->set('editId', $cgkItem->id);
    }

    public function test_ims_approval_blocks_cross_station_approve_reject_and_handover(): void
    {
        $this->ensureAirports();
        $category = ImsCategory::create(['code' => 'CAT-APR', 'name' => 'Approval Cat', 'is_active' => true]);
        $unit = ImsUnit::create(['code' => 'PCS', 'name' => 'Pieces', 'is_active' => true]);
        $cgkLoc = ImsLocation::create([
            'code' => 'CGK-BIN-9',
            'name' => 'CGK Bin 9',
            'type' => 'bin',
            'scope_type' => 'station',
            'station_code' => 'CGK',
            'is_active' => true,
        ]);
        $cgkItem = ImsItem::create([
            'part_number' => 'PN-CGK-900',
            'name' => 'Seat Belt Buckle',
            'description' => 'CGK Stock Item',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'scope_type' => 'station',
            'station_code' => 'CGK',
            'is_active' => true,
        ]);

        $requester = $this->makeStationTechnician('CGK');
        $subApprover = $this->makeStationTechnician('SUB', ['ims.approval.view', 'ims.approval.act', 'ims.stock.handover']);

        ApprovalAssignment::create([
            'user_id' => $subApprover->id,
            'capability' => ApprovalAssignment::CAP_APPROVE_IMS,
            'station_scopes' => ['SUB'],
            'approval_level' => 1,
            'is_active' => true,
        ]);
        ApprovalAssignment::create([
            'user_id' => $subApprover->id,
            'capability' => ApprovalAssignment::CAP_IMS_STOCK_STATION,
            'station_scopes' => ['SUB'],
            'approval_level' => 1,
            'is_active' => true,
        ]);
        Cache::forget(ApprovalAssignment::CACHE_KEY);

        $tx = ImsTransaction::create([
            'code' => 'TRX-CGK-0001',
            'type' => 'out',
            'status' => 'pending_approval',
            'usage_type' => 'consume',
            'purpose_description' => 'Replace seat buckle PK-LQP',
            'requested_by' => $requester->id,
            'requested_at' => now(),
            'submitted_at' => now(),
        ]);
        ImsTransactionItem::create([
            'transaction_id' => $tx->id,
            'item_id' => $cgkItem->id,
            'location_id' => $cgkLoc->id,
            'qty' => 1,
        ]);

        Livewire::actingAs($subApprover)
            ->test(ImsApprovalIndex::class)
            ->call('approve', $tx->id)
            ->assertForbidden();

        Livewire::actingAs($subApprover)
            ->test(ImsApprovalIndex::class)
            ->call('confirmReject', $tx->id)
            ->assertForbidden();

        $tx->update(['status' => 'approved', 'approved_by' => $requester->id, 'approved_at' => now()]);

        Livewire::actingAs($subApprover)
            ->test(ImsApprovalIndex::class)
            ->call('openHandover', $tx->id)
            ->assertForbidden();

        $this->assertSame('approved', $tx->fresh()->status);
        $this->assertNull($tx->fresh()->picked_up_at);
    }

    public function test_assets_module_blocks_cross_division_idor_and_rejects_disallowed_photo_extension(): void
    {
        Storage::fake('public');

        $divCabin = Division::firstOrCreate(['name' => 'Cabin']);
        $divPainting = Division::firstOrCreate(['name' => 'Painting']);

        $paintingAsset = Asset::create([
            'code' => 'AST-PNT-001',
            'name' => 'Electrostatic Spray Gun',
            'category' => 'IT',
            'condition' => 'GOOD',
            'item_state' => 'NEW',
            'user_type' => 'PUBLIC',
            'qty_total' => 2,
            'unit' => 'unit',
            'division_id' => $divPainting->id,
            'station' => 'CGK',
        ]);

        $cabinManager = $this->makeStationTechnician('SUB', ['asset.view', 'asset.manage']);
        $cabinManager->update(['division_id' => $divCabin->id]);

        Livewire::actingAs($cabinManager)
            ->test(AssetsIndex::class)
            ->call('edit', $paintingAsset->id)
            ->assertNotFound();

        $fakeScript = UploadedFile::fake()->create('disguised.svg', 12, 'image/svg+xml');

        Livewire::actingAs($cabinManager)
            ->test(AssetsIndex::class)
            ->call('openCreate')
            ->set('code', 'AST-CBN-009')
            ->set('name', 'Cabin Vacuum')
            ->set('condition', 'GOOD')
            ->set('item_state', 'NEW')
            ->set('qty_total', 1)
            ->set('user_type', 'PUBLIC')
            ->set('assetPhoto', $fakeScript)
            ->call('save')
            ->assertHasErrors(['assetPhoto']);
    }

    public function test_operational_wo_log_blocks_cross_station_idor_and_post_submission_tampering(): void
    {
        $this->ensureAirports();
        $subTech = $this->makeStationTechnician('SUB', ['menu.production']);

        $cgkDja = DailyJobAssignment::create([
            'date' => '2026-11-20',
            'task_id' => 'TASK-CGK-1001',
            'job_type' => 'R01/WO',
            'description' => 'Scheduled cabin check',
            'station' => 'CGK',
            'aircraft_registration' => 'PK-LQP',
        ]);

        $cgkWo = WoLog::create([
            'dja_id' => $cgkDja->id,
            'date' => '2026-11-20',
            'wo_number' => 'WO-CGK-1001',
            'aircraft_registration' => 'PK-LQP',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Open',
            'is_submitted' => false,
        ]);

        $submittedSubWo = WoLog::create([
            'date' => '2026-11-20',
            'wo_number' => 'WO-SUB-2002',
            'aircraft_registration' => 'PK-LQZ',
            'plan_station' => 'SUB',
            'act_station' => 'SUB',
            'status' => 'CLOSED',
            'is_submitted' => true,
        ]);

        // Cross-station IDOR -> 403
        Livewire::actingAs($subTech)
            ->test(WoLogIndex::class)
            ->call('markClosed', $cgkWo->id)
            ->assertForbidden();

        Livewire::actingAs($subTech)
            ->test(WoLogIndex::class)
            ->call('openStatusModal', $cgkWo->id)
            ->assertForbidden();

        Livewire::actingAs($subTech)
            ->test(WoLogIndex::class)
            ->call('updateWoCategory', $cgkWo->id, 'CABIN')
            ->assertForbidden();

        // Quick-paste into unauthorized station CGK -> 403
        Livewire::actingAs($subTech)
            ->test(WoLogIndex::class)
            ->set('quickText', "PK-LQP\tWO-INJECT-1\tCABIN\tReplace carpet\tCGK\t1.5")
            ->call('saveQuick')
            ->assertForbidden();

        // Post-submission lock bypass attempt on own station -> 403
        Livewire::actingAs($subTech)
            ->test(WoLogIndex::class)
            ->call('openStatusModal', $submittedSubWo->id)
            ->assertForbidden();

        $this->assertSame('Open', $cgkWo->fresh()->status);
        $this->assertSame('Closed', $submittedSubWo->fresh()->status);
    }

    public function test_dja_nsrdi_r00_blocks_view_only_kpi_user_and_cross_station_mutation(): void
    {
        $this->ensureAirports();
        $cgkItem = DjaNsrdiR00::create([
            'plan_date' => '2026-11-20',
            'nsrdi_number' => 'NSRDI-CGK-77',
            'aircraft_registration' => 'PK-LFF',
            'aoc' => 'JT',
            'description' => 'Lavatory latch loose',
            'plan_station' => 'CGK',
            'readiness_status' => DjaNsrdiR00::STATUS_PENDING,
            'is_matched_daily_report' => false,
        ]);

        $kpiViewer = $this->makeStationTechnician('CGK', ['kpi.view']);
        Livewire::actingAs($kpiViewer)
            ->test(DjaNsrdiR00Index::class, ['planDate' => '2026-11-20'])
            ->call('markOk', $cgkItem->id)
            ->assertForbidden();

        $subTech = $this->makeStationTechnician('SUB', ['menu.production']);
        Livewire::actingAs($subTech)
            ->test(DjaNsrdiR00Index::class, ['planDate' => '2026-11-20'])
            ->call('markOk', $cgkItem->id)
            ->assertForbidden();

        $this->assertSame(DjaNsrdiR00::STATUS_PENDING, $cgkItem->fresh()->readiness_status);
    }

    public function test_acsc_defect_photo_controller_blocks_cross_station_idor_and_sets_nosniff(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->ensureAirports();

        $photo = app(AcscDefectPhotoService::class)->store(UploadedFile::fake()->image('defect-cgk.jpg', 800, 600));

        $inspection = AcscInspection::create([
            'ac_reg' => 'PK-LQP',
            'operator' => 'LION AIR',
            'sta_sector' => 'CGK',
            'date' => '2026-11-20',
            'score_total' => 88,
            'grade' => 'B',
            'area_scores' => ['CABIN' => 88.0],
        ]);
        $inspection->defects()->create([
            'area' => 'CABIN',
            'doc_type' => 'NSRDI',
            'no_doc' => 'NLA099111',
            'description' => 'Overhead bin scratch',
            'photos' => [$photo],
        ]);

        $subUser = $this->makeStationTechnician('SUB', ['menu.production']);
        $this->actingAs($subUser)
            ->get(route('modules.inspection.acsc.photo', ['photoId' => $photo['id']]))
            ->assertForbidden();

        $cgkUser = $this->makeStationTechnician('CGK', ['menu.production']);
        $okRes = $this->actingAs($cgkUser)
            ->get(route('modules.inspection.acsc.photo', ['photoId' => $photo['id']]));

        $okRes->assertOk();
        $okRes->assertHeader('Content-Type', 'image/jpeg');
        $okRes->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_workforce_self_approval_is_blocked_for_requester_and_target_employee(): void
    {
        $division = Division::firstOrCreate(['name' => 'Cabin']);
        $emp = Employee::create([
            'nik' => '99001122',
            'name' => 'SELF APPROVER MGR',
            'station' => 'CGK',
            'division_id' => $division->id,
            'status' => 'Aktif',
        ]);

        $manager = $this->makeRoleUser(RoleHelper::MANAGER, ['workforce.approve'], [
            'nik' => '99001122',
            'division_id' => $division->id,
        ]);

        $otherRequester = $this->makeRoleUser(RoleHelper::COD, [], [
            'nik' => '99001199',
            'division_id' => $division->id,
        ]);

        // Case 1: Approver is the requester
        $ownRequest = RosterScheduleRequest::create([
            'request_no' => 'SPD-202611-0001',
            'module_type' => RosterScheduleRequest::MODULE_SPD,
            'target_code' => 'SPD',
            'employee_nik' => '88001100',
            'employee_name' => 'OTHER CREW',
            'station' => 'CGK',
            'start_date' => '2026-11-25',
            'end_date' => '2026-11-26',
            'title' => 'Dinas Luar Kota',
            'status' => RosterScheduleRequest::STATUS_PENDING,
            'requested_by' => $manager->id,
            'requested_at' => now(),
        ]);

        try {
            app(RosterScheduleRequestService::class)->approve($ownRequest, $manager, 'Self approve');
            $this->fail('Self-approval by requester should have thrown ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('decision', $e->errors());
        }

        // Case 2: Request was created by someone else, but targets the approver's own NIK
        $targetSelfRequest = RosterScheduleRequest::create([
            'request_no' => 'TR-202611-0002',
            'module_type' => RosterScheduleRequest::MODULE_TRAINING,
            'target_code' => 'TR',
            'employee_id' => $emp->id,
            'employee_nik' => '99001122',
            'employee_name' => 'SELF APPROVER MGR',
            'station' => 'CGK',
            'start_date' => '2026-11-27',
            'end_date' => '2026-11-28',
            'title' => 'Recurrent Training',
            'status' => RosterScheduleRequest::STATUS_PENDING,
            'requested_by' => $otherRequester->id,
            'requested_at' => now(),
        ]);

        $this->expectException(ValidationException::class);
        app(RosterScheduleRequestService::class)->approve($targetSelfRequest, $manager, 'Self beneficiary approve');
    }

    public function test_tool_request_self_approval_is_blocked_at_korhub_and_pusat_stages(): void
    {
        [, $sub] = $this->ensureAirports();
        $requesterManager = $this->makeRoleUser(RoleHelper::MANAGER, [], ['station' => 'SUB']);
        $otherKorhub = $this->makeRoleUser(RoleHelper::MANAGER);

        $service = app(ToolEquipmentService::class);
        $req = $service->createRequest(
            $requesterManager,
            $sub->id,
            'CBM',
            [['item_name' => 'Heat Gun Steinel', 'qty' => 2]],
            'URGENT',
            'Urgent replacement'
        );

        try {
            $service->approveByKorhub($req, $requesterManager, 'Self approve Korhub');
            $this->fail('Expected Korhub self-approval to fail.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Self-Approval diblokir', $e->getMessage());
        }

        $service->approveByKorhub($req->fresh(), $otherKorhub, 'Valid Korhub approval');

        $this->expectException(InvalidArgumentException::class);
        $service->approveByPusat($req->fresh(), $requesterManager, 'Self approve Pusat');
    }

    public function test_ac_surveillance_blocks_unauthorized_fleet_status_override_and_cross_station_delete(): void
    {
        $this->ensureAirports();
        $inspection = AcscInspection::create([
            'ac_reg' => 'PK-LQP',
            'operator' => 'LION AIR',
            'sta_sector' => 'CGK',
            'date' => '2026-11-21',
            'score_total' => 91,
            'grade' => 'A',
            'area_scores' => ['CABIN' => 91.0],
        ]);

        $subTech = $this->makeStationTechnician('SUB', ['menu.production']);

        Livewire::actingAs($subTech)
            ->test(AcSurveillance::class)
            ->call('saveFleetStatus', 'PK-LQP', 'PROLONG', 'Grounded fake')
            ->assertForbidden();

        Livewire::actingAs($subTech)
            ->test(AcSurveillance::class)
            ->call('resetCalendarOverrides')
            ->assertForbidden();

        Livewire::actingAs($subTech)
            ->test(AcSurveillance::class)
            ->call('deleteInspection', $inspection->id)
            ->assertForbidden();

        $this->assertDatabaseHas('acsc_inspections', ['id' => $inspection->id]);
    }

    public function test_self_audit_and_ict_findings_block_cross_station_tampering_and_unauthorized_delete(): void
    {
        $this->ensureAirports();
        $audit = SelfAudit::create([
            'no_rec' => 'SA-CGK-001',
            'plan_date' => '2026-11-21',
            'provider' => 'JT',
            'ac_reg' => 'PK-LQP',
            'station' => 'CGK',
            'inspector_name' => 'Auditor CGK',
            'status' => 'Open',
        ]);
        $defect = SelfAuditDefect::create([
            'self_audit_id' => $audit->id,
            'no_finding' => 'SAD-CGK-001',
            'category_code' => 'CAB',
            'item_no' => 1,
            'checkpoint_title' => 'Seat condition',
            'defect_description' => 'Armrest loose',
            'status' => 'Open',
        ]);
        $finding = IctFinding::create([
            'category' => 'CABIN',
            'date' => '2026-11-21',
            'no_finding' => 'ICT-CGK-001',
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LQP',
            'station' => 'CGK',
            'defect_description' => 'Tray table cracked',
            'status' => 'Open',
        ]);

        $subTech = $this->makeStationTechnician('SUB', ['menu.production']);

        Livewire::actingAs($subTech)
            ->test(SelfAuditComponent::class)
            ->call('toggleDefectStatus', $defect->id)
            ->assertForbidden();

        Livewire::actingAs($subTech)
            ->test(SelfAuditComponent::class)
            ->call('deleteAudit', $audit->id)
            ->assertForbidden();

        Livewire::actingAs($subTech)
            ->test(IctFindings::class)
            ->call('deleteFinding', $finding->id)
            ->assertForbidden();

        $this->assertSame('Open', $defect->fresh()->status);
        $this->assertDatabaseHas('self_audits', ['id' => $audit->id]);
        $this->assertDatabaseHas('ict_findings', ['id' => $finding->id]);
    }

    public function test_pn_investigate_blocks_deleting_another_users_ticket(): void
    {
        $owner = $this->makeStationTechnician('CGK', ['menu.production']);
        $intruder = $this->makeStationTechnician('SUB', ['menu.production']);

        $ticket = PnInvestigation::create([
            'ticket_no' => 'PNI-202611-0001',
            'request_date' => '2026-11-21',
            'aircraft_registration' => 'PK-LQP',
            'station' => 'CGK',
            'issue_type' => PnInvestigation::ISSUE_MISSING_EMRO_PN,
            'defect_description' => 'Missing seat shroud PN',
            'requested_by' => $owner->name,
            'requester_id' => $owner->id,
            'status' => PnInvestigation::STATUS_OPEN,
        ]);

        Livewire::actingAs($intruder)
            ->test(PnInvestigate::class)
            ->call('deleteTicket', $ticket->id)
            ->assertForbidden();

        $this->assertDatabaseHas('pn_investigations', ['id' => $ticket->id]);
    }

    public function test_ppo_and_stretcher_block_unauthorized_master_and_cross_station_mutations(): void
    {
        $this->ensureAirports();
        $subTech = $this->makeStationTechnician('SUB', ['menu.production']);

        $schedule = PpoSchedule::create([
            'ac_reg' => 'PK-LQP',
            'station' => 'CGK',
            'plan_date' => '2026-11-22',
            'week_number' => 47,
            'quarter' => 4,
            'year' => 2026,
            'slot' => 'Night Transit',
            'ground_time_hours' => 8,
            'curing_time_hours' => 4,
            'status' => PpoSchedule::STATUS_PLANNED,
            'work_scope' => 'Touch-up radome',
            'component_area' => PpoSchedule::AREA_RADOME,
            'severity' => 'Minor',
            'manpower_count' => 2,
        ]);

        Livewire::actingAs($subTech)
            ->test(PpoIndex::class)
            ->call('deleteSchedule', $schedule->id)
            ->assertForbidden();

        Livewire::actingAs($subTech)
            ->test(PpoIndex::class)
            ->call('saveStation')
            ->assertForbidden();

        $stretcher = Stretcher::create([
            'code' => 'STR-CGK-09',
            'name' => 'Stretcher CGK 9',
            'aircraft_type' => 'B737',
            'current_station' => 'DPS',
            'status' => 'AVAILABLE',
            'condition' => 'GOOD',
        ]);
        $cgkDpsTx = StretcherTransaction::create([
            'stretcher_id' => $stretcher->id,
            'date' => '2026-11-22',
            'aircraft_registration' => 'PK-LQP',
            'flight_number' => 'JT-020',
            'origin_station' => 'CGK',
            'destination_station' => 'DPS',
            'route' => 'CGK-DPS',
            'passenger_name' => 'Pasien Medis',
            'status' => 'COMPLETED',
        ]);

        Livewire::actingAs($subTech)
            ->test(StretcherIndex::class)
            ->call('deleteTransaction', $cgkDpsTx->id)
            ->assertForbidden();

        Livewire::actingAs($subTech)
            ->test(StretcherIndex::class)
            ->call('saveUnit')
            ->assertForbidden();

        $this->assertDatabaseHas('stretcher_transactions', ['id' => $cgkDpsTx->id]);
    }

    public function test_registry_form_download_blocks_path_traversal_and_enforces_extension_allowlist(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('documents/confidential.pdf', 'secret');

        $division = Division::firstOrCreate(['name' => 'Cabin']);
        $user = $this->makeStationTechnician('CGK', ['registry.form.view', 'registry.form.manage']);
        $user->update(['division_id' => $division->id]);

        $tamperedRecord = RegistryRecord::create([
            'module' => 'form',
            'division_id' => $division->id,
            'data' => [
                'form_no' => 'FRM-001',
                'title' => 'Tampered Path Record',
                'file_path' => 'registry-forms/../documents/confidential.pdf',
                'file_name' => 'confidential.pdf',
            ],
        ]);

        Livewire::actingAs($user)
            ->test(RegistryIndex::class, ['module' => 'form'])
            ->call('downloadFormFile', $tamperedRecord->id)
            ->assertNotFound();

        $disguisedScript = UploadedFile::fake()->create('disguised.php', 8, 'application/pdf');

        Livewire::actingAs($user)
            ->test(RegistryIndex::class, ['module' => 'form'])
            ->call('create')
            ->set('attachmentFile', $disguisedScript)
            ->call('save')
            ->assertHasErrors(['attachmentFile']);
    }

    public function test_webhook_defenses_fail_closed_on_empty_secrets_and_invalid_sync_payloads(): void
    {
        // 1. Telegram fail-closed when allowed_chat_ids is empty even in non-production
        config([
            'services.telegram.webhook_secret' => 'tg-secret-token-12345',
            'services.telegram.allowed_chat_ids' => '',
        ]);

        $tgRes = $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 999888777],
                'text' => '/status',
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-token-12345',
        ]);
        $tgRes->assertOk()->assertExactJson(['status' => 'ok']);

        // 2. Google Sheet sync blocks empty data wipe (422) and oversized batch >5000 (422)
        config(['services.sheets_sync.token' => 'gs-sync-secret-999']);

        $this->postJson('/api/sync-sheets', [
            'sheet_name' => 'TERMINAL 1',
            'data' => [],
        ], [
            'X-Sync-Token' => 'gs-sync-secret-999',
        ])->assertStatus(422);

        $oversized = array_fill(0, 5001, ['date' => '2026-11-20']);
        $this->postJson('/api/sync-sheets', [
            'sheet_name' => 'TERMINAL 1',
            'data' => $oversized,
        ], [
            'X-Sync-Token' => 'gs-sync-secret-999',
        ])->assertStatus(422);

        // 3. WhatsApp webhook rejects unsigned POST (401) and neutralizes non-scalar hub_challenge
        config([
            'services.whatsapp.webhook_secret' => 'wa-app-secret-abc',
        ]);

        $this->postJson('/api/whatsapp/webhook', ['object' => 'whatsapp_business_account'])
            ->assertStatus(401);

        $waChallenge = $this->postJson('/api/whatsapp/webhook', [
            'hub_challenge' => ['array_inject' => 'blocked'],
        ], [
            'X-WhatsApp-Token' => 'wa-app-secret-abc',
        ]);
        $waChallenge->assertOk();
        $this->assertSame('""', $waChallenge->getContent());
    }

    public function test_telescope_provider_registers_sensitive_parameter_and_header_redaction(): void
    {
        $source = (string) file_get_contents(app_path('Providers/TelescopeServiceProvider.php'));

        $this->assertStringContainsString('hideRequestParameters', $source);
        $this->assertStringContainsString('current_password', $source);
        $this->assertStringContainsString('x-sync-token', $source);
        $this->assertStringContainsString('x-whatsapp-token', $source);
        $this->assertStringContainsString('x-telegram-bot-api-secret-token', $source);
    }

    public function test_audit_log_hash_chain_verifies_valid_sequence_and_enforces_eloquent_immutability(): void
    {
        $admin = $this->makeRoleUser(RoleHelper::SUPER_ADMIN);
        $this->actingAs($admin);

        // Trigger AuditObserver across observed models + explicit log entries
        $division = Division::create(['name' => 'Avionics Audit Division']);
        $division->update(['name' => 'Avionics Audit Updated']);

        $manualEntry = AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'Verifikasi Keamanan',
            'description' => 'Pengujian rantai hash kriptografis AuditLog',
            'ip_address' => '127.0.0.1',
        ]);

        $verification = AuditLog::verifyChain();
        $this->assertTrue($verification['valid']);
        $this->assertGreaterThanOrEqual(3, $verification['checked']);
        $this->assertNull($verification['tampered_id']);
        $this->assertSame(64, strlen($manualEntry->fresh()->integrity_hash));

        try {
            $manualEntry->update(['description' => 'Dimanipulasi lewat Eloquent']);
            $this->fail('AuditLog::update() seharusnya melempar LogicException.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }

        $this->expectException(LogicException::class);
        $manualEntry->delete();
    }

    public function test_audit_log_hash_chain_detects_direct_sql_column_tampering_and_row_deletion(): void
    {
        $admin = User::factory()->create(['is_default_password' => false, 'status' => 'active']);

        $first = AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'Blok #1',
            'description' => 'Genesis transaksi awal',
            'ip_address' => '10.0.0.1',
        ]);
        $second = AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'Blok #2',
            'description' => 'Persetujuan material kritis',
            'ip_address' => '10.0.0.2',
        ]);
        $third = AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'Blok #3',
            'description' => 'Penutupan inspeksi pesawat',
            'ip_address' => '10.0.0.3',
        ]);

        $this->assertTrue(AuditLog::verifyChain()['valid']);

        // Scenario A: Direct SQL column tampering bypassing Eloquent
        $originalDesc = $second->description;
        DB::table('audit_logs')->where('id', $second->id)->update([
            'description' => 'Persetujuan dipalsukan langsung di DB',
        ]);

        $tamperCheck = AuditLog::verifyChain();
        $this->assertFalse($tamperCheck['valid']);
        $this->assertSame($second->id, $tamperCheck['tampered_id']);

        // Restore content, then Scenario B: Direct SQL deletion of middle block #2
        DB::table('audit_logs')->where('id', $second->id)->update([
            'description' => $originalDesc,
        ]);
        $this->assertTrue(AuditLog::verifyChain()['valid']);

        DB::table('audit_logs')->where('id', $second->id)->delete();

        $deletionCheck = AuditLog::verifyChain();
        $this->assertFalse($deletionCheck['valid']);
        $this->assertSame($third->id, $deletionCheck['tampered_id']);
        $this->assertNotNull($first->id);
    }
}
