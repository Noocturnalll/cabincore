<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Assets\Index;
use App\Livewire\Modules\Assets\Track;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetRequest;
use App\Models\Employee;
use App\Models\User;
use App\Services\Asset\QrCodeService;
use App\Services\Master\MasterSettings;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssetCbmRequestAndInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
        $this->seed(MasterDataSeeder::class);
        MasterSettings::flush();
    }

    private function user(string $role): User
    {
        $u = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $u->assignRole($role);

        return $u;
    }

    public function test_can_switch_tabs_and_view_inventory_and_request_metrics(): void
    {
        $manager = $this->user(RoleHelper::MANAGER);

        Asset::create([
            'code' => 'AST-TEST-001',
            'barcode' => 'AST-TEST-001',
            'name' => 'LAPTOP THINKPAD',
            'type' => 'T14',
            'brand' => 'LENOVO',
            'category' => 'IT',
            'condition' => 'BAIK',
            'user_type' => 'PERSONAL',
            'pic_name' => 'AHMAD',
            'pic_id_number' => '12345',
            'room_name' => 'OFFICE CABIN',
            'room_code' => 'B.3.2',
            'station' => 'CGK',
            'qty_total' => 1,
            'unit' => 'unit',
        ]);

        AssetRequest::create([
            'request_no' => 'REQ-TEST-001',
            'request_date' => now(),
            'requester_name' => 'BUDI SANTOSO',
            'requester_id_number' => '54321',
            'title' => 'KOMPUTER ALL IN ONE',
            'item_type' => 'CORE I5',
            'category' => 'GENERAL',
            'brand' => 'HP',
            'color' => 'BLACK',
            'year' => '2026',
            'room_name' => 'OFFICE CABIN',
            'room_code' => 'B.3.2',
            'user_type' => 'PUBLIC',
            'status' => 'SUDAH DITERIMA',
            'remarks' => 'Unit lengkap',
        ]);

        Livewire::actingAs($manager)->test(Index::class)
            ->assertSee('LAPTOP THINKPAD')
            ->assertSee('AST-TEST-001')
            ->call('switchTab', 'requests')
            ->assertSet('activeTab', 'requests')
            ->assertSee('KOMPUTER ALL IN ONE')
            ->assertSee('REQ-TEST-001')
            ->call('switchTab', 'inventory')
            ->assertSet('activeTab', 'inventory');
    }

    public function test_can_open_document_detail_modal_for_asset_and_request(): void
    {
        $manager = $this->user(RoleHelper::MANAGER);

        $asset = Asset::create([
            'code' => 'AST-DOC-001',
            'barcode' => 'AST-DOC-001',
            'name' => 'KURSI DIREKSI',
            'category' => 'GENERAL',
            'condition' => 'BAIK',
            'user_type' => 'PERSONAL',
            'station' => 'CGK',
            'qty_total' => 1,
            'unit' => 'unit',
        ]);

        $request = AssetRequest::create([
            'request_no' => 'REQ-DOC-001',
            'title' => 'MEJA RAPAT OVAL',
            'status' => 'PROSES PENGAJUAN',
        ]);

        Livewire::actingAs($manager)->test(Index::class)
            ->call('showDetail', $asset->id)
            ->assertSet('isDetailOpen', true)
            ->assertSet('detailAssetId', $asset->id)
            ->assertSee('Lembar Inventaris Aset Operasional')
            ->assertSee('KURSI DIREKSI')
            ->call('closeDetail')
            ->assertSet('isDetailOpen', false)
            ->call('showRequestDetail', $request->id)
            ->assertSet('isRequestDetailOpen', true)
            ->assertSet('detailRequestId', $request->id)
            ->assertSee('Formulir Pengajuan Pengadaan Aset General')
            ->assertSee('MEJA RAPAT OVAL')
            ->call('closeRequestDetail')
            ->assertSet('isRequestDetailOpen', false);
    }

    public function test_can_create_update_and_delete_asset_request(): void
    {
        $manager = $this->user(RoleHelper::MANAGER);

        $c = Livewire::actingAs($manager)->test(Index::class)
            ->call('openCreateRequest')
            ->assertSet('isRequestOpen', true)
            ->set('req_no', 'REQ-CRUD-001')
            ->set('req_title', 'PRINTER LASERJET')
            ->set('req_item_type', 'M404DN')
            ->set('req_brand', 'HP')
            ->set('req_status', 'PROSES PENGAJUAN')
            ->set('req_remarks', 'Pengadaan Q4')
            ->call('saveRequest')
            ->assertHasNoErrors();

        $req = AssetRequest::where('request_no', 'REQ-CRUD-001')->first();
        $this->assertNotNull($req);
        $this->assertSame('PRINTER LASERJET', $req->title);

        $c->call('editRequest', $req->id)
            ->set('req_status', 'SEBAGIAN DITERIMA')
            ->call('saveRequest')
            ->assertHasNoErrors();

        $this->assertSame('SEBAGIAN DITERIMA', $req->fresh()->status);

        $c->call('deleteRequest', $req->id);
        $this->assertNull(AssetRequest::find($req->id));
    }

    public function test_can_convert_received_request_into_active_inventory_asset(): void
    {
        $manager = $this->user(RoleHelper::MANAGER);

        $request = AssetRequest::create([
            'request_no' => 'REQ-CONVERT-001',
            'title' => 'DISPENSER AIR MINUM',
            'item_type' => 'BOTTOM LOADING',
            'category' => 'GENERAL',
            'brand' => 'SHARP',
            'color' => 'WHITE',
            'year' => '2026',
            'room_name' => 'PANTRY CABIN',
            'room_code' => 'P.1',
            'user_type' => 'PUBLIC',
            'status' => 'SUDAH DITERIMA',
            'remarks' => 'Pengadaan selesai',
        ]);

        Livewire::actingAs($manager)->test(Index::class)
            ->call('convertToActiveAsset', $request->id)
            ->assertHasNoErrors();

        $reqFresh = $request->fresh();
        $this->assertNotNull($reqFresh->converted_asset_id);

        $asset = Asset::find($reqFresh->converted_asset_id);
        $this->assertNotNull($asset);
        $this->assertSame('DISPENSER AIR MINUM', $asset->name);
        $this->assertSame('BOTTOM LOADING', $asset->type);
        $this->assertSame('SHARP', $asset->brand);
        $this->assertSame('PANTRY CABIN', $asset->room_name);
        $this->assertSame('GOOD', $asset->condition);
        $this->assertSame('NEW', $asset->item_state);
    }

    public function test_can_quick_update_asset_condition_and_item_state_with_remarks(): void
    {
        $manager = $this->user(RoleHelper::MANAGER);

        $asset = Asset::create([
            'code' => 'AST-COND-001',
            'barcode' => 'AST-COND-001',
            'name' => 'MONITOR 24 INCH',
            'category' => 'IT',
            'condition' => 'GOOD',
            'item_state' => 'NEW',
            'user_type' => 'PERSONAL',
            'station' => 'CGK',
            'qty_total' => 1,
            'unit' => 'unit',
            'notes' => 'Kondisi awal normal.',
        ]);

        Livewire::actingAs($manager)->test(Index::class)
            ->call('openUpdateCondition', $asset->id)
            ->assertSet('isConditionModalOpen', true)
            ->assertSet('newCondition', 'GOOD')
            ->assertSet('newItemState', 'NEW')
            ->set('newCondition', 'UNDER REPAIR')
            ->set('newItemState', 'SECOND')
            ->set('conditionRemarks', 'Adaptor mati total, menunggu part cadangan')
            ->call('saveCondition')
            ->assertHasNoErrors()
            ->assertSet('isConditionModalOpen', false);

        $assetFresh = $asset->fresh();
        $this->assertSame('UNDER REPAIR', $assetFresh->condition);
        $this->assertSame('SECOND', $assetFresh->item_state);
        $this->assertStringContainsString('Adaptor mati total', $assetFresh->notes);
        $this->assertStringContainsString('Kondisi: GOOD -> UNDER REPAIR', $assetFresh->notes);
    }

    public function test_auto_transitions_new_asset_to_second_on_pic_handover(): void
    {
        $manager = $this->user(RoleHelper::MANAGER);

        $asset = Asset::create([
            'code' => 'AST-HANDOVER-001',
            'barcode' => 'AST-HANDOVER-001',
            'name' => 'LAPTOP THINKPAD T14',
            'category' => 'IT',
            'condition' => 'GOOD',
            'item_state' => 'NEW',
            'user_type' => 'PERSONAL',
            'pic_name' => 'HERI SUSANTO',
            'pic_id_number' => '51234',
            'station' => 'CGK',
            'qty_total' => 1,
            'unit' => 'unit',
        ]);

        Livewire::actingAs($manager)->test(Index::class)
            ->call('edit', $asset->id)
            ->assertSet('item_state', 'NEW')
            ->set('pic_name', 'ANDI WIJAYA')
            ->set('pic_id_number', '59876')
            ->call('save')
            ->assertHasNoErrors();

        $fresh = $asset->fresh();
        $this->assertSame('SECOND', $fresh->item_state);
        $this->assertSame('ANDI WIJAYA', $fresh->pic_name);
        $this->assertStringContainsString('Handover alih kepemilikan dari HERI SUSANTO', $fresh->notes);
    }

    public function test_qr_code_service_and_asset_passport_tracking_page(): void
    {
        $manager = $this->user(RoleHelper::MANAGER);

        $asset = Asset::create([
            'code' => 'AST-TRACK-001',
            'barcode' => 'AST-TRACK-001',
            'name' => 'RADIO HT MOTOROLA',
            'category' => 'TOOLS',
            'condition' => 'GOOD',
            'item_state' => 'NEW',
            'user_type' => 'PERSONAL',
            'pic_name' => 'BAMBANG',
            'pic_id_number' => '88991',
            'room_name' => 'LINE MAINTENANCE',
            'room_code' => 'H.01',
            'station' => 'CGK',
            'qty_total' => 1,
            'unit' => 'unit',
        ]);

        // QR Code Service
        $svg = QrCodeService::svg("http://localhost/assets/track/{$asset->code}", 150);
        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);

        // Tracking Route
        $response = $this->actingAs($manager)->get(route('assets.track', ['code' => $asset->code]));
        $response->assertStatus(200);
        $response->assertSee('RADIO HT MOTOROLA');
        $response->assertSee('BAMBANG');
        $response->assertSee('LINE MAINTENANCE');
        $response->assertSee('H.01');
    }

    public function test_can_log_maintenance_and_update_condition_from_index_and_track(): void
    {
        $manager = $this->user(RoleHelper::MANAGER);

        $asset = Asset::create([
            'code' => 'AST-MAINT-001',
            'barcode' => 'AST-MAINT-001',
            'name' => 'PC WORKSTATION DELL',
            'category' => 'IT',
            'condition' => 'GOOD',
            'item_state' => 'SECOND',
            'station' => 'CGK',
            'qty_total' => 1,
            'unit' => 'unit',
        ]);

        // Save maintenance from Index
        Livewire::actingAs($manager)->test(Index::class)
            ->call('openMaintenanceModal', $asset->id)
            ->assertSet('isMaintenanceModalOpen', true)
            ->set('maintenanceType', 'CORRECTIVE')
            ->set('reporterName', 'JONI TEKNISI')
            ->set('mConditionBefore', 'GOOD')
            ->set('mConditionAfter', 'UNDER REPAIR')
            ->set('issueDescription', 'Power supply terbakar')
            ->set('actionTaken', 'Unit dibawa ke lab IT untuk penggantian PSU')
            ->set('technicianVendor', 'INTERNAL IT CBM')
            ->set('maintenanceCost', 350000)
            ->set('maintenanceStatus', 'IN_PROGRESS')
            ->call('saveMaintenance')
            ->assertHasNoErrors()
            ->assertSet('isMaintenanceModalOpen', false);

        $this->assertDatabaseHas('asset_maintenance_logs', [
            'asset_id' => $asset->id,
            'maintenance_type' => 'CORRECTIVE',
            'reporter_name' => 'JONI TEKNISI',
            'condition_after' => 'UNDER REPAIR',
            'status' => 'IN_PROGRESS',
        ]);

        $this->assertSame('UNDER REPAIR', $asset->fresh()->condition);

        // Save maintenance completion from Track component
        Livewire::actingAs($manager)->test(Track::class, ['code' => $asset->code])
            ->call('openMaintenanceModal')
            ->set('maintenanceType', 'CORRECTIVE')
            ->set('conditionBefore', 'UNDER REPAIR')
            ->set('conditionAfter', 'GOOD')
            ->set('issueDescription', 'Penggantian PSU selesai dan lulus uji beban')
            ->set('actionTaken', 'Dipasang PSU baru 500W')
            ->set('technicianVendor', 'INTERNAL IT CBM')
            ->set('status', 'COMPLETED')
            ->call('saveMaintenance')
            ->assertHasNoErrors();

        $this->assertSame('GOOD', $asset->fresh()->condition);
        $this->assertSame(2, $asset->maintenanceLogs()->count());
    }

    public function test_can_open_sticker_and_bast_modals(): void
    {
        $manager = $this->user(RoleHelper::MANAGER);

        $asset = Asset::create([
            'code' => 'AST-STICKER-001',
            'barcode' => 'AST-STICKER-001',
            'name' => 'PRINTER EPSON L3110',
            'category' => 'IT',
            'condition' => 'GOOD',
            'station' => 'CGK',
            'qty_total' => 1,
            'unit' => 'unit',
        ]);

        $employee = Employee::create([
            'nik' => '998811',
            'name' => 'EKO WAHYUDI',
            'contract_type' => 'PKWTT',
            'status' => 'Aktif',
            'station' => 'CGK',
        ]);

        $assignment = AssetAssignment::create([
            'asset_id' => $asset->id,
            'holder_type' => 'employee',
            'employee_id' => $employee->id,
            'holder_name' => 'EKO WAHYUDI',
            'qty' => 1,
            'assigned_at' => now(),
        ]);

        Livewire::actingAs($manager)->test(Index::class)
            ->call('openSticker', $asset->id)
            ->assertSet('isStickerModalOpen', true)
            ->assertSet('stickerAssetId', $asset->id)
            ->call('closeSticker')
            ->assertSet('isStickerModalOpen', false)
            ->call('openBast', $assignment->id)
            ->assertSet('isBastModalOpen', true)
            ->assertSet('bastAssignmentId', $assignment->id)
            ->call('closeBast')
            ->assertSet('isBastModalOpen', false);
    }

    public function test_camera_scanner_and_code_resolution(): void
    {
        $manager = $this->user(RoleHelper::MANAGER);

        $asset = Asset::create([
            'code' => 'AST-SCAN-888',
            'barcode' => '888000111',
            'name' => 'BOR PORTABLE MAKITA',
            'category' => 'TOOLS',
            'condition' => 'GOOD',
            'station' => 'CGK',
            'qty_total' => 1,
            'unit' => 'unit',
        ]);

        $request = AssetRequest::create([
            'request_no' => 'REQ-SCAN-999',
            'title' => 'TOOLBOX TROLLEY',
            'requester_name' => 'DEDI',
            'room_name' => 'LINE 1',
            'status' => 'PROSES PENGAJUAN',
        ]);

        // Test scanner open/close and scanning raw asset code
        Livewire::actingAs($manager)->test(Index::class)
            ->call('openScanner')
            ->assertSet('isScannerOpen', true)
            ->call('closeScanner')
            ->assertSet('isScannerOpen', false)
            ->call('scanCode', 'AST-SCAN-888')
            ->assertSet('isDetailOpen', true)
            ->assertSet('detailAssetId', $asset->id)
            ->assertSet('isScannerOpen', false);

        // Test scanning full tracking URL
        Livewire::actingAs($manager)->test(Index::class)
            ->call('scanCode', 'http://cbm.test/assets/track/AST-SCAN-888')
            ->assertSet('isDetailOpen', true)
            ->assertSet('detailAssetId', $asset->id);

        // Test scanning barcode
        Livewire::actingAs($manager)->test(Index::class)
            ->call('scanCode', '888000111')
            ->assertSet('isDetailOpen', true)
            ->assertSet('detailAssetId', $asset->id);

        // Test scanning request number
        Livewire::actingAs($manager)->test(Index::class)
            ->call('scanCode', 'REQ-SCAN-999')
            ->assertSet('isRequestDetailOpen', true)
            ->assertSet('detailRequestId', $request->id);
    }

    public function test_asset_ui_removes_biaya_servis_uses_station_and_keeps_print_headers_hidden_on_screen(): void
    {
        $manager = $this->user(RoleHelper::MANAGER);

        $asset = Asset::create([
            'code' => 'AST-UI-001',
            'barcode' => 'AST-UI-001',
            'name' => 'NOTEBOOK TEST',
            'category' => 'IT',
            'condition' => 'GOOD',
            'item_state' => 'NEW',
            'user_type' => 'PUBLIC',
            'pic_name' => 'BUDI HOLDER',
            'station' => 'CGK',
            'qty_total' => 2,
            'unit' => 'unit',
        ]);

        AssetAssignment::create([
            'asset_id' => $asset->id,
            'holder_type' => 'employee',
            'holder_name' => 'BUDI HOLDER',
            'qty' => 1,
            'assigned_at' => now(),
        ]);

        Livewire::actingAs($manager)->test(Index::class)
            ->assertSee('Tipe Pemakai')->assertDontSee('Dipinjam')
            ->assertSee('Pemegang')
            ->assertDontSee('<th>PIC</th>', false)
            ->assertDontSee('Biaya Servis')
            ->assertDontSee('Semua Stasiun')
            ->assertDontSee('Pemegang / PIC')
            ->assertDontSee('Pemegang PIC')
            ->assertDontSee('Nama PIC')
            ->call('showDetail', $asset->id)
            ->assertSee('Station / Divisi')
            ->assertSee('Lokasi &amp; Pemegang', false)
            ->assertSee('Nama Pemegang')
            ->assertSee('<th>Penerima</th>', false)
            ->assertDontSee('Lokasi &amp; PIC', false)
            ->assertDontSee('Nama PIC')
            ->assertDontSee('Pemegang / PIC')
            ->assertDontSee('Penerima / PIC')
            ->assertDontSee('Stasiun / Divisi')
            ->assertSee('.as-print-only.as-doc-signatures { display: none !important; }', false)
            ->call('closeDetail')
            ->call('openSticker', $asset->id)
            ->assertSee('BUDI HOLDER')
            ->assertDontSee('PIC:')
            ->call('closeSticker')
            ->call('openLend', $asset->id)
            ->assertSee('Station')->assertDontSee('Station (Public)')->assertDontSee('(Personal)')
            ->assertDontSee('Stasiun')
            ->call('closeLend')
            ->call('openMaintenanceModal', $asset->id)
            ->assertDontSee('Biaya (Rp)');

        $response = $this->actingAs($manager)->get(route('assets.track', ['code' => $asset->code]));
        $response->assertStatus(200)
            ->assertSee('Pemegang &amp; Lokasi Saat Ini', false)
            ->assertSee('Nama Pemegang')
            ->assertSee('<th>Penerima</th>', false)
            ->assertDontSee('PIC &amp; Lokasi', false)
            ->assertDontSee('Nama PIC')
            ->assertDontSee('Penerima / PIC')
            ->assertDontSee('Pemegang PIC')
            ->assertDontSee('riwayat peminjaman')
            ->assertDontSee('Peminjam')
            ->assertSee('Station / Divisi')
            ->assertDontSee('Stasiun / Divisi')
            ->assertDontSee('Biaya (Rp)');
    }
}
