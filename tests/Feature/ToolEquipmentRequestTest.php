<?php

namespace Tests\Feature;

use App\Livewire\Tools\Equipment;
use App\Models\Airport;
use App\Models\ToolEquipment;
use App\Models\ToolRequest;
use App\Models\ToolShipment;
use App\Models\User;
use App\Services\Tools\ToolEquipmentService;
use Database\Seeders\AirportSeeder;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class ToolEquipmentRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pic;

    private User $korhub;

    private Airport $cgk;

    private Airport $sub;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RegistryPermissionSeeder::class);
        $this->seed(AirportSeeder::class);

        $this->cgk = Airport::where('kode', 'CGK')->firstOrFail();
        $this->sub = Airport::where('kode', 'SUB')->firstOrFail();

        $this->admin = User::factory()->create([
            'name' => 'Super Administrator',
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $this->admin->assignRole('Super Admin');

        $this->korhub = User::factory()->create([
            'name' => 'Koordinator Hub Jatim',
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $this->korhub->assignRole('Manager');

        $this->pic = User::factory()->create([
            'name' => 'PIC CBM Surabaya',
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'SUB',
        ]);
        $this->pic->assignRole('PIC CBM');
    }

    public function test_inventory_summary_and_low_stock_detection(): void
    {
        $service = app(ToolEquipmentService::class);

        // Create 1 adequate item (stok >= min_stock)
        ToolEquipment::create([
            'nama' => 'Snap-on Torque Wrench',
            'serial_number' => 'TW-001',
            'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
            'item_kind' => ToolEquipment::KIND_TOOLS,
            'division' => 'CBM',
            'category' => 'Hand Tools',
            'stok' => 5,
            'min_stock' => 3,
            'airport_id' => $this->sub->id,
            'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
        ]);

        // Create 1 low-stock consumable item (stok < min_stock)
        ToolEquipment::create([
            'nama' => '3M Speed Tape 2"',
            'serial_number' => null,
            'type' => ToolEquipment::TYPE_CONSUMABLE,
            'item_kind' => ToolEquipment::KIND_EQUIPMENT,
            'division' => 'CBM',
            'category' => 'Consumables',
            'stok' => 2,
            'min_stock' => 10,
            'airport_id' => $this->sub->id,
            'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
        ]);

        $summary = $service->inventorySummary($this->sub->id, 'CBM');

        $this->assertSame(2, $summary['total_items']);
        $this->assertSame(7, $summary['total_units']); // 5 + 2
        $this->assertSame(1, $summary['low_stock_count']);
        $this->assertSame(2, $summary['serviceable_count']);
        $this->assertSame('KURANG', $summary['low_stock_items']->first()->stockStatusLabel());
    }

    public function test_pic_can_create_tool_request(): void
    {
        $service = app(ToolEquipmentService::class);

        $items = [
            [
                'item_name' => 'Speed Tape 2"',
                'type' => ToolEquipment::TYPE_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_EQUIPMENT,
                'category' => 'Consumables',
                'unit' => 'ROLL',
                'qty' => 5,
                'notes' => 'Kebutuhan transit',
            ],
        ];

        $req = $service->createRequest(
            $this->pic,
            $this->sub->id,
            'CBM',
            $items,
            'URGENT',
            'Stok kritis menjelang weekend'
        );

        $this->assertNotNull($req->id);
        $this->assertStringStartsWith('REQ-TE-', $req->request_no);
        $this->assertSame(ToolRequest::STATUS_SUBMITTED, $req->status);
        $this->assertSame('URGENT', $req->urgency);
        $this->assertCount(1, $req->items);
        $this->assertSame(5, $req->items->first()->qty_requested);
        $this->assertDatabaseHas('tool_request_logs', [
            'tool_request_id' => $req->id,
            'status_to' => ToolRequest::STATUS_SUBMITTED,
        ]);
    }

    public function test_korhub_approval_flow(): void
    {
        $service = app(ToolEquipmentService::class);

        $req = $service->createRequest($this->pic, $this->sub->id, 'CBM', [
            ['item_name' => 'Seat Track Pliers', 'qty' => 2],
        ]);

        $approved = $service->approveByKorhub($req, $this->korhub, 'Disetujui untuk diteruskan ke Pusat');

        $this->assertSame(ToolRequest::STATUS_KORHUB_APPROVED, $approved->status);
        $this->assertSame($this->korhub->id, $approved->korhub_approved_by);
        $this->assertNotNull($approved->korhub_approved_at);
    }

    public function test_pusat_dispatch_shipment_requires_to_number_reg_and_flight(): void
    {
        $service = app(ToolEquipmentService::class);

        $req = $service->createRequest($this->pic, $this->sub->id, 'CBM', [
            ['item_name' => 'Torque Wrench', 'qty' => 1],
        ]);
        $service->approveByKorhub($req, $this->korhub);
        $service->approveByPusat($req, $this->admin);

        $shipment = $service->dispatchShipment(
            $req,
            $this->admin,
            'TO-TRAX-2026-9901',
            'PK-LGP',
            'ID6178',
            '1 unit Torque Wrench',
            'Titip FO Flight ID6178'
        );

        $this->assertNotNull($shipment->id);
        $this->assertSame('TO-TRAX-2026-9901', $shipment->to_number);
        $this->assertSame('PK-LGP', $shipment->reg);
        $this->assertSame('ID6178', $shipment->flight_number);
        $this->assertSame(ToolRequest::STATUS_SHIPPED, $req->fresh()->status);

        // Duplicate TO number must fail
        $this->expectException(InvalidArgumentException::class);
        $service->dispatchShipment(
            $req,
            $this->admin,
            'TO-TRAX-2026-9901', // Duplicate!
            'PK-GHD',
            'JT887'
        );
    }

    public function test_station_confirmation_receipt_increments_inventory(): void
    {
        $service = app(ToolEquipmentService::class);

        // Pre-create consumable in SUB with stock = 2
        $tool = ToolEquipment::create([
            'nama' => 'Nitrile Gloves Size L',
            'type' => ToolEquipment::TYPE_CONSUMABLE,
            'item_kind' => ToolEquipment::KIND_EQUIPMENT,
            'division' => 'CBM',
            'category' => 'Safety',
            'stok' => 2,
            'min_stock' => 10,
            'airport_id' => $this->sub->id,
            'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
        ]);

        $req = $service->createRequest($this->pic, $this->sub->id, 'CBM', [
            ['tool_id' => $tool->id, 'item_name' => 'Nitrile Gloves Size L', 'qty' => 8, 'type' => ToolEquipment::TYPE_CONSUMABLE],
        ]);
        $service->approveByPusat($req, $this->admin, isDirect: true);
        $service->dispatchShipment($req, $this->admin, 'TO-TRAX-2026-9902', 'PK-LGP', 'ID6178');

        // Confirm receipt of all 8 boxes
        $received = $service->confirmReceipt(
            $req,
            $this->pic,
            ToolShipment::RECEIPT_RECEIVED,
            ToolEquipment::KONDISI_SERVICEABLE,
            'Diterima dalam kondisi baik di SUB',
            [$req->items->first()->id => 8]
        );

        $this->assertSame(ToolRequest::STATUS_RECEIVED, $received->status);

        // Verify inventory increased by 8: 2 + 8 = 10
        $tool->refresh();
        $this->assertSame(10, $tool->stok);
        $this->assertSame('CUKUP', $tool->stockStatusLabel());
    }

    public function test_rejection_requires_mandatory_note(): void
    {
        $service = app(ToolEquipmentService::class);

        $req = $service->createRequest($this->pic, $this->sub->id, 'CBM', [
            ['item_name' => 'Borescope Unit', 'qty' => 1],
        ]);

        $this->expectException(InvalidArgumentException::class);
        $service->rejectRequest($req, $this->korhub, '   '); // Empty note should throw
    }

    public function test_direct_pusat_approval_bypass_korhub(): void
    {
        $service = app(ToolEquipmentService::class);

        $req = $service->createRequest($this->pic, $this->sub->id, 'CBM', [
            ['item_name' => 'Cable Ties', 'qty' => 10],
        ]);

        // Directly approved by Pusat without prior Korhub approval
        $approved = $service->approveByPusat($req, $this->admin, isDirect: true, note: 'Bypass Korhub due to urgent operation');

        $this->assertSame(ToolRequest::STATUS_PUSAT_APPROVED, $approved->status);
        $this->assertTrue($approved->is_direct_approval);
    }

    public function test_unauthorized_user_cannot_approve_request(): void
    {
        $unauthorizedUser = User::factory()->create(['status' => 'active']);
        $service = app(ToolEquipmentService::class);

        $req = $service->createRequest($this->pic, $this->sub->id, 'CBM', [
            ['item_name' => 'Torque Wrench', 'qty' => 1],
        ]);

        $this->expectException(InvalidArgumentException::class);
        $service->approveByKorhub($req, $unauthorizedUser);
    }

    public function test_livewire_equipment_component_renders_all_tabs(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Equipment::class)
            ->assertOk()
            ->assertSee('Tools & Equipment')
            ->assertSee('Station Inventory')
            ->call('setTab', 'requests')
            ->assertOk()
            ->assertSee('Request & Distribution')
            ->assertSee('Menunggu Tindakan Saya')
            ->call('setQuickFilter', 'ready_dispatch')
            ->assertSet('quickFilter', 'ready_dispatch')
            ->call('setTab', 'hubs')
            ->assertOk()
            ->assertSee('Hub & PIC Matrix')
            ->assertSee('KORHUB 1')
            ->assertSee('KORHUB A/C PAINTING')
            ->assertSee('CBM Production')
            ->assertSee('CBM Development & General');
    }
}
