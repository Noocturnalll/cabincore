<?php

namespace Tests\Feature;

use App\Exports\SpecialistProjectExport;
use App\Livewire\Modules\SpecialistProject\Index;
use App\Models\Aircraft;
use App\Models\SpecialistProject;
use App\Models\User;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SpecialistProjectWorkshopTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RegistryPermissionSeeder::class);

        $this->user = User::factory()->create([
            'name' => 'Workshop Lead Specialist',
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $this->user->assignRole('Super Admin');

        Aircraft::create([
            'registration' => 'PK-LFF',
            'tipe' => 'B737-800',
            'maskapai' => 'Lion Air',
        ]);

        Aircraft::create([
            'registration' => 'PK-LGH',
            'tipe' => 'B737-900ER',
            'maskapai' => 'Lion Air',
        ]);

        Aircraft::create([
            'registration' => 'PK-LGI',
            'tipe' => 'A330-300',
            'maskapai' => 'Batik Air',
        ]);
    }

    public function test_specialist_project_page_renders_successfully(): void
    {
        $this->actingAs($this->user)
            ->get(route('modules.specialist'))
            ->assertOk()
            ->assertSee('Specialist Project &bull; Workshop Component Repair', false)
            ->assertSee('Sedang di-Repair')
            ->assertSee('Alur Specialist Project')
            ->assertSee('Catat Incoming Repair')
            ->assertSee('Pengerjaan Workshop Repair')
            ->assertSee('Kontrol Harian Barang U/S')
            ->assertSee('Ready Stock & Alokasi')
            ->assertSee('Jalur Khusus AOG')
            ->assertSee('Part Robbing (Kanibal Pesawat Donor → Penerima)')
            ->assertDontSee('mod-card-blue', false)
            ->assertDontSee('mod-card-lavender', false)
            ->assertDontSee('mod-title-accent-lavender', false)
            ->assertDontSee('#107c41', false)
            ->assertDontSee('#8b5cf6', false);

        $item = new SpecialistProject([
            'priority' => SpecialistProject::PRIORITY_AOG,
            'condition' => SpecialistProject::COND_IN_REPAIR,
            'last_daily_check_status' => \App\Models\SpecialistUsDailyCheck::STATUS_MISSING_LABEL,
        ]);

        $dailyStyle = $item->dailyCheckBadge()['style'];
        $priorityStyle = $item->priorityBadge()['style'];
        $conditionStyle = $item->conditionBadge()['style'];

        $this->assertStringContainsString('var(--cbm-status-', $dailyStyle);
        $this->assertStringContainsString('var(--cbm-status-', $priorityStyle);
        $this->assertStringContainsString('var(--cbm-status-', $conditionStyle);
        $this->assertStringNotContainsString('#c084fc', $conditionStyle);
        $this->assertStringNotContainsString('#38bdf8', $conditionStyle);

        $installed = new SpecialistProject(['condition' => SpecialistProject::COND_INSTALLED]);
        $this->assertStringContainsString('var(--cbm-status-neutral-', $installed->conditionBadge()['style']);
        $this->assertStringNotContainsString('#38bdf8', $installed->conditionBadge()['style']);
    }

    public function test_can_switch_tabs_across_operational_stages(): void
    {
        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->assertSet('activeTab', 'in_repair')
            ->call('setTab', 'incoming')
            ->assertSet('activeTab', 'incoming')
            ->call('setTab', 'robbing')
            ->assertSet('activeTab', 'robbing')
            ->call('setTab', 'ready')
            ->assertSet('activeTab', 'ready');
    }

    public function test_can_record_incoming_repair_item(): void
    {
        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('openIncomingModal')
            ->assertSet('showIncomingModal', true)
            ->set('m_title', 'Perbaikan Armrest Rusak Row 14')
            ->set('m_part_name', 'Passenger Seat Armrest Assembly')
            ->set('m_part_number', 'ARM-737-01')
            ->set('m_serial_number', 'SN-99120')
            ->set('m_quantity', 2)
            ->set('m_donor_reg', 'PK-LFF')
            ->set('m_station', 'BTH (Hanggar 2)')
            ->set('m_priority', SpecialistProject::PRIORITY_URGENT)
            ->set('m_damage_description', 'Mekanisme recline armrest retak dan baut patah saat penerbangan')
            ->call('saveIncomingItem')
            ->assertSet('showIncomingModal', false)
            ->assertDispatched('notify');

        $this->assertDatabaseHas('specialist_projects', [
            'part_name' => 'Passenger Seat Armrest Assembly',
            'donor_reg' => 'PK-LFF',
            'category' => SpecialistProject::CAT_INCOMING,
            'condition' => SpecialistProject::COND_UNSERVICEABLE,
            'status' => SpecialistProject::STATUS_QUEUED,
            'priority' => SpecialistProject::PRIORITY_URGENT,
        ]);
    }

    public function test_can_start_repair_from_incoming_queue(): void
    {
        $incoming = SpecialistProject::create([
            'code' => 'SP-TEST-001',
            'title' => 'Perbaikan Pintu Lavatory',
            'part_name' => 'Lavatory Door Bi-fold',
            'part_number' => 'LAV-DOOR-01',
            'reg' => 'PK-LFF',
            'donor_reg' => 'PK-LFF',
            'type' => 'Cabin Component Repair',
            'category' => SpecialistProject::CAT_INCOMING,
            'station' => 'BTH (Hanggar 2)',
            'start_date' => now()->toDateString(),
            'target_date' => now()->addDays(2)->toDateString(),
            'progress' => 0,
            'lead' => 'Ahmad Fauzi',
            'status' => SpecialistProject::STATUS_QUEUED,
            'condition' => SpecialistProject::COND_UNSERVICEABLE,
            'priority' => SpecialistProject::PRIORITY_NORMAL,
        ]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('startRepair', $incoming->id)
            ->assertDispatched('notify');

        $incoming->refresh();
        $this->assertEquals(SpecialistProject::CAT_REPAIR, $incoming->category);
        $this->assertEquals(SpecialistProject::STATUS_IN_PROGRESS, $incoming->status);
        $this->assertEquals(SpecialistProject::COND_IN_REPAIR, $incoming->condition);
    }

    public function test_can_update_progress_and_auto_transition_to_ready_stock_when_complete(): void
    {
        $repairItem = SpecialistProject::create([
            'code' => 'SP-TEST-002',
            'title' => 'Overhaul Meal Cart Double',
            'part_name' => 'Atlas Meal Cart Trolley',
            'reg' => 'PK-LFF',
            'donor_reg' => 'PK-LFF',
            'type' => 'Cabin Component Repair',
            'category' => SpecialistProject::CAT_REPAIR,
            'station' => 'BTH (Hanggar 2)',
            'start_date' => now()->toDateString(),
            'target_date' => now()->addDays(1)->toDateString(),
            'progress' => 50,
            'lead' => 'Gunawan Wibisono',
            'status' => SpecialistProject::STATUS_IN_PROGRESS,
            'condition' => SpecialistProject::COND_IN_REPAIR,
            'priority' => SpecialistProject::PRIORITY_NORMAL,
        ]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('openProgressModal', $repairItem->id)
            ->assertSet('showProgressModal', true)
            ->set('m_progress', 100)
            ->set('m_status', SpecialistProject::STATUS_COMPLETED)
            ->set('m_repair_action', 'Selesai rekondisi roda, pengereman, dan stempel QC serviceable.')
            ->set('m_rack_location', 'Rak Serviceable Ready R-05')
            ->call('saveProgress')
            ->assertSet('showProgressModal', false)
            ->assertDispatched('notify');

        $repairItem->refresh();
        $this->assertEquals(SpecialistProject::CAT_READY, $repairItem->category);
        $this->assertEquals(SpecialistProject::COND_SERVICEABLE, $repairItem->condition);
        $this->assertEquals(SpecialistProject::STATUS_COMPLETED, $repairItem->status);
        $this->assertEquals(100, $repairItem->progress);
        $this->assertEquals('Rak Serviceable Ready R-05', $repairItem->rack_location);
        $this->assertNotNull($repairItem->completed_at);
    }

    public function test_can_record_robbing_project_with_donor_and_recipient(): void
    {
        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('openRobbingModal')
            ->assertSet('showRobbingModal', true)
            ->set('m_wo_number', 'WO-ROB-2026-9912')
            ->set('m_title', 'Robbing Overhead Bin Door untuk AOG PK-LGH')
            ->set('m_part_name', 'Overhead Stowage Bin Door')
            ->set('m_part_number', 'BIN-737-88')
            ->set('m_donor_reg', 'PK-LFF')
            ->set('m_recipient_reg', 'PK-LGH')
            ->set('m_station', 'CGK (Line Maintenance)')
            ->set('m_status', SpecialistProject::STATUS_INSTALLED)
            ->set('m_description', 'Pesawat penerima PK-LGH mengalami kerusakan kunci bin sebelum flight JT-010. Kanibal dari pesawat PK-LFF yang sedang RON.')
            ->call('saveRobbingProject')
            ->assertSet('showRobbingModal', false)
            ->assertDispatched('notify');

        $this->assertDatabaseHas('specialist_projects', [
            'wo_number' => 'WO-ROB-2026-9912',
            'part_name' => 'Overhead Stowage Bin Door',
            'donor_reg' => 'PK-LFF',
            'recipient_reg' => 'PK-LGH',
            'category' => SpecialistProject::CAT_ROBBING,
            'priority' => SpecialistProject::PRIORITY_AOG,
            'condition' => SpecialistProject::COND_INSTALLED,
        ]);
    }

    public function test_robbing_fails_if_donor_and_recipient_are_same(): void
    {
        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('openRobbingModal')
            ->set('m_title', 'Robbing Test')
            ->set('m_part_name', 'Test Part')
            ->set('m_donor_reg', 'PK-LFF')
            ->set('m_recipient_reg', 'PK-LFF') // Same as donor!
            ->set('m_station', 'CGK (Line Maintenance)')
            ->set('m_description', 'Validasi testing')
            ->call('saveRobbingProject')
            ->assertHasErrors(['m_recipient_reg']);
    }

    public function test_can_dispatch_ready_part_to_aircraft(): void
    {
        $readyItem = SpecialistProject::create([
            'code' => 'SP-READY-001',
            'title' => 'Ready Passenger Double Seat',
            'part_name' => 'Double Passenger Seat',
            'reg' => 'PK-LFF',
            'donor_reg' => 'PK-LFF',
            'type' => 'Cabin Component Repair',
            'category' => SpecialistProject::CAT_READY,
            'station' => 'BTH (Hanggar 2)',
            'rack_location' => 'Rak Serviceable Ready R-02',
            'start_date' => now()->subDays(3)->toDateString(),
            'target_date' => now()->toDateString(),
            'completed_at' => now(),
            'progress' => 100,
            'lead' => 'Ahmad Fauzi',
            'status' => SpecialistProject::STATUS_COMPLETED,
            'condition' => SpecialistProject::COND_SERVICEABLE,
            'priority' => SpecialistProject::PRIORITY_NORMAL,
        ]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('openDispatchModal', $readyItem->id)
            ->assertSet('showDispatchModal', true)
            ->set('dispatch_action', 'INSTALL')
            ->set('dispatch_target_reg', 'PK-LGI')
            ->set('dispatch_notes', 'Pemasangan pada seat row 15A/B.')
            ->call('saveDispatch')
            ->assertSet('showDispatchModal', false)
            ->assertDispatched('notify');

        $readyItem->refresh();
        $this->assertEquals('PK-LGI', $readyItem->recipient_reg);
        $this->assertEquals(SpecialistProject::STATUS_INSTALLED, $readyItem->status);
        $this->assertEquals(SpecialistProject::COND_INSTALLED, $readyItem->condition);
        $this->assertStringContainsString('PK-LGI', $readyItem->description);
    }

    public function test_can_dispatch_ready_part_to_warehouse_inventory(): void
    {
        $readyItem = SpecialistProject::create([
            'code' => 'SP-READY-002',
            'title' => 'Ready Meal Tray Cart',
            'part_name' => 'Half Size Meal Trolley',
            'reg' => 'PK-LFF',
            'donor_reg' => 'PK-LFF',
            'type' => 'Cabin Component Repair',
            'category' => SpecialistProject::CAT_READY,
            'station' => 'BTH (Hanggar 2)',
            'rack_location' => 'Workshop Temp Holding',
            'start_date' => now()->subDays(2)->toDateString(),
            'target_date' => now()->toDateString(),
            'completed_at' => now(),
            'progress' => 100,
            'lead' => 'Ahmad Fauzi',
            'status' => SpecialistProject::STATUS_COMPLETED,
            'condition' => SpecialistProject::COND_SERVICEABLE,
            'priority' => SpecialistProject::PRIORITY_NORMAL,
        ]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('openDispatchModal', $readyItem->id)
            ->set('dispatch_action', 'WAREHOUSE')
            ->set('dispatch_rack', 'Gudang CBM Utama Blok B-04')
            ->set('dispatch_notes', 'Diserahkan ke tim logistik inventory.')
            ->call('saveDispatch')
            ->assertSet('showDispatchModal', false)
            ->assertDispatched('notify');

        $readyItem->refresh();
        $this->assertEquals('Gudang CBM Utama Blok B-04', $readyItem->rack_location);
        $this->assertNotNull($readyItem->asset_id);
        $this->assertStringContainsString('Auto-sync Asset', $readyItem->description);

        $this->assertDatabaseHas('assets', [
            'id' => $readyItem->asset_id,
            'name' => strtoupper('Half Size Meal Trolley'),
            'category' => 'GENERAL',
            'room_name' => 'Gudang CBM Utama Blok B-04',
        ]);
    }

    public function test_export_excel_current_tab_matches_unified_table_headings_and_filters(): void
    {
        SpecialistProject::create([
            'code' => 'SP-REP-01',
            'wo_number' => 'WO-1001',
            'title' => 'Repair Meal Cart',
            'part_name' => 'Meal Trolley Full Size',
            'part_number' => 'MT-737-01',
            'serial_number' => 'SN-5501',
            'quantity' => 3,
            'reg' => 'PK-LFF',
            'donor_reg' => 'PK-LFF',
            'type' => 'Cabin Component Repair',
            'category' => SpecialistProject::CAT_REPAIR,
            'station' => 'BTH (Hanggar 2)',
            'rack_location' => 'Workshop Bay A-01',
            'start_date' => '2026-12-01',
            'target_date' => '2026-12-05',
            'progress' => 60,
            'lead' => 'Ahmad Fauzi',
            'status' => SpecialistProject::STATUS_IN_PROGRESS,
            'condition' => SpecialistProject::COND_IN_REPAIR,
            'priority' => SpecialistProject::PRIORITY_URGENT,
            'damage_description' => 'Latch pintu bengkok',
            'repair_action' => 'Ganti pin & align latch',
        ]);

        SpecialistProject::create([
            'code' => 'SP-INC-01',
            'title' => 'Antrean Lain',
            'part_name' => 'Window Shade',
            'quantity' => 1,
            'reg' => 'PK-LGH',
            'donor_reg' => 'PK-LGH',
            'type' => 'Cabin Component Repair',
            'category' => SpecialistProject::CAT_INCOMING,
            'station' => 'CGK',
            'start_date' => '2026-12-02',
            'target_date' => '2026-12-06',
            'progress' => 0,
            'lead' => 'Teknisi Workshop',
            'status' => SpecialistProject::STATUS_QUEUED,
            'condition' => SpecialistProject::COND_UNSERVICEABLE,
            'priority' => SpecialistProject::PRIORITY_NORMAL,
        ]);

        $tmpPath = storage_path('app/tmp/test_sp_current.xlsx');
        @mkdir(dirname($tmpPath), 0775, true);
        @unlink($tmpPath);

        $raw = Excel::raw(
            new SpecialistProjectExport('current', 'in_repair', 'Meal', 'BTH', SpecialistProject::PRIORITY_URGENT),
            \Maatwebsite\Excel\Excel::XLSX
        );
        file_put_contents($tmpPath, $raw);

        $spreadsheet = IOFactory::load($tmpPath);
        $this->assertSame(['Workshop Repair', 'Pivot Rekapitulasi'], $spreadsheet->getSheetNames());

        $sheet = $spreadsheet->getSheetByName('Workshop Repair');
        $headers = [];
        for ($c = 1; $c <= count(SpecialistProjectExport::HEADINGS); $c++) {
            $headers[] = $sheet->getCell([$c, 1])->getValue();
        }
        $this->assertSame(SpecialistProjectExport::HEADINGS, $headers);
        $this->assertSame('SP-REP-01', $sheet->getCell('B2')->getValue());
        $this->assertSame('WO-1001', $sheet->getCell('C2')->getValue());
        $this->assertSame('Meal Trolley Full Size', $sheet->getCell('D2')->getValue());
        $this->assertSame(3, (int) $sheet->getCell('G2')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A3')->getValue());
        $this->assertSame(3, (int) $sheet->getCell('G3')->getValue());

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('exportExcel')
            ->assertFileDownloaded();

        @unlink($tmpPath);
    }

    public function test_export_all_tabs_produces_pivot_and_all_four_category_sheets(): void
    {
        SpecialistProject::create([
            'code' => 'SP-ROB-09',
            'wo_number' => 'WO-ROB-99',
            'title' => 'Kanibal Galley Latch',
            'part_name' => 'Galley Door Latch',
            'quantity' => 2,
            'reg' => 'PK-LGI',
            'donor_reg' => 'PK-LGH',
            'recipient_reg' => 'PK-LGI',
            'type' => 'Part Robbing',
            'category' => SpecialistProject::CAT_ROBBING,
            'station' => 'CGK',
            'start_date' => '2026-12-03',
            'target_date' => '2026-12-03',
            'completed_at' => now(),
            'progress' => 100,
            'lead' => 'Gunawan Wibisono',
            'status' => SpecialistProject::STATUS_INSTALLED,
            'condition' => SpecialistProject::COND_INSTALLED,
            'priority' => SpecialistProject::PRIORITY_AOG,
        ]);

        $tmpPath = storage_path('app/tmp/test_sp_all.xlsx');
        @mkdir(dirname($tmpPath), 0775, true);
        @unlink($tmpPath);

        $raw = Excel::raw(new SpecialistProjectExport('all'), \Maatwebsite\Excel\Excel::XLSX);
        file_put_contents($tmpPath, $raw);

        $spreadsheet = IOFactory::load($tmpPath);
        $this->assertSame([
            'Pivot Rekapitulasi',
            'Incoming Queue',
            'Workshop Repair',
            'Part Robbing',
            'Ready Stock',
        ], $spreadsheet->getSheetNames());

        $robbingSheet = $spreadsheet->getSheetByName('Part Robbing');
        $headers = [];
        for ($c = 1; $c <= count(SpecialistProjectExport::HEADINGS); $c++) {
            $headers[] = $robbingSheet->getCell([$c, 1])->getValue();
        }
        $this->assertSame(SpecialistProjectExport::HEADINGS, $headers);
        $this->assertSame('PK-LGH', $robbingSheet->getCell('H2')->getValue());
        $this->assertSame('PK-LGI', $robbingSheet->getCell('I2')->getValue());

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('exportAllTabs')
            ->assertFileDownloaded();

        @unlink($tmpPath);
    }

    public function test_can_edit_and_delete_specialist_project_crud(): void
    {
        $item = SpecialistProject::create([
            'code' => 'SP-INC-2026-001',
            'wo_number' => 'WO-OLD-01',
            'title' => 'Perbaikan Seat Lama',
            'part_name' => 'Passenger Seat Single',
            'part_number' => 'PN-OLD-1',
            'serial_number' => 'SN-OLD-1',
            'quantity' => 1,
            'reg' => 'PK-LFF',
            'donor_reg' => 'PK-LFF',
            'type' => 'Cabin Component Repair',
            'category' => SpecialistProject::CAT_INCOMING,
            'station' => 'BTH',
            'rack_location' => 'Staging A',
            'start_date' => '2026-12-01',
            'target_date' => '2026-12-05',
            'progress' => 0,
            'lead' => 'Teknisi Awal',
            'status' => SpecialistProject::STATUS_QUEUED,
            'condition' => SpecialistProject::COND_UNSERVICEABLE,
            'priority' => SpecialistProject::PRIORITY_NORMAL,
            'damage_description' => 'Busa sobek',
        ]);

        // Edit CRUD via Edit Modal
        $component = Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('openEditModal', $item->id)
            ->assertSet('showEditModal', true)
            ->set('m_title', 'Perbaikan Seat Revisi')
            ->set('m_wo_number', 'WO-NEW-99')
            ->set('m_part_name', 'Passenger Seat Revised')
            ->set('m_quantity', 4)
            ->set('m_station', 'CGK')
            ->set('m_priority', SpecialistProject::PRIORITY_AOG)
            ->set('m_category', SpecialistProject::CAT_REPAIR)
            ->set('m_condition', SpecialistProject::COND_IN_REPAIR)
            ->set('m_status', SpecialistProject::STATUS_IN_PROGRESS)
            ->set('m_progress', 65)
            ->set('m_lead', 'Ahmad Fauzi')
            ->set('m_repair_action', 'Ganti cover kulit & foam')
            ->call('saveEditItem')
            ->assertSet('showEditModal', false)
            ->assertDispatched('notify');

        $item->refresh();
        $this->assertSame('Perbaikan Seat Revisi', $item->title);
        $this->assertSame('WO-NEW-99', $item->wo_number);
        $this->assertSame('Passenger Seat Revised', $item->part_name);
        $this->assertSame(4, $item->quantity);
        $this->assertSame('CGK', $item->station);
        $this->assertSame(SpecialistProject::PRIORITY_AOG, $item->priority);
        $this->assertSame(SpecialistProject::CAT_REPAIR, $item->category);
        $this->assertSame(65, $item->progress);
        $this->assertSame('Ahmad Fauzi', $item->lead);

        // Delete CRUD removes record cleanly
        $component
            ->call('deleteItem', $item->id)
            ->assertDispatched('notify');

        $this->assertDatabaseMissing('specialist_projects', ['id' => $item->id]);

        // Creating a subsequent incoming item still generates a unique code
        $component
            ->call('openIncomingModal')
            ->set('m_title', 'Item Baru Setelah Hapus')
            ->set('m_part_name', 'Tray Table Assembly')
            ->set('m_quantity', 1)
            ->set('m_donor_reg', 'PK-LGH')
            ->set('m_station', 'CGK')
            ->set('m_priority', SpecialistProject::PRIORITY_NORMAL)
            ->set('m_damage_description', 'Engsel macet')
            ->call('saveIncomingItem')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('specialist_projects', [
            'title' => 'Item Baru Setelah Hapus',
            'part_name' => 'Tray Table Assembly',
        ]);
    }

    public function test_repair_order_form_us_tag_print_and_daily_us_control_workflow(): void
    {
        $user = $this->user;

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('openIncomingModal')
            ->set('m_title', 'Repair Lavatory Latch')
            ->set('m_part_name', 'Lavatory Door Latch')
            ->set('m_part_number', 'LAV-991')
            ->set('m_serial_number', 'SN-7741')
            ->set('m_quantity', 1)
            ->set('m_donor_reg', 'PK-LGF')
            ->set('m_station', 'CGK')
            ->set('m_rack_location', 'Quarantine U/S A-01')
            ->set('m_storage_zone', 'Quarantine U/S Rack')
            ->set('m_removal_reason', 'Defect / Unserviceable')
            ->set('m_source_doc_ref', 'CML-B12345')
            ->set('m_handed_over_by', 'Teknisi A')
            ->set('m_received_by', 'Irreg PIC')
            ->set('m_has_physical_label', false)
            ->set('m_priority', SpecialistProject::PRIORITY_URGENT)
            ->set('m_damage_description', 'Latch patah saat flight check')
            ->call('saveIncomingItem')
            ->assertHasNoErrors();

        $project = SpecialistProject::where('title', 'Repair Lavatory Latch')->firstOrFail();
        $this->assertStringStartsWith('RO-CBM-', (string) $project->ro_number);
        $this->assertStringStartsWith('US-CBM-', (string) $project->us_tag_number);
        $this->assertFalse($project->has_physical_label);

        // Printable RO form & U/S Part Tag routes
        $this->actingAs($user)
            ->get(route('modules.specialist.ro-print', $project->id))
            ->assertOk()
            ->assertSee('REPAIR ORDER')
            ->assertSee($project->ro_number)
            ->assertSee($project->us_tag_number)
            ->assertSee('CML-B12345');

        $this->actingAs($user)
            ->get(route('modules.specialist.us-tag-print', $project->id))
            ->assertOk()
            ->assertSee('UNSERVICEABLE TAG')
            ->assertSee($project->us_tag_number)
            ->assertSee('Lavatory Door Latch');

        // Daily Control U/S tab: record missing label, then quick check OK
        $component = Livewire::actingAs($user)
            ->test(Index::class)
            ->call('setTab', 'daily_us')
            ->assertSee($project->ro_number)
            ->assertSee('TANPA LABEL')
            ->call('openDailyCheckModal', $project->id)
            ->set('dc_physical_status', \App\Models\SpecialistUsDailyCheck::STATUS_MISPLACED)
            ->set('dc_actual_rack_location', 'Temporary Floor CGK')
            ->set('dc_remarks', 'Ditemukan tanpa rak, dipindah ke Quarantine U/S')
            ->call('saveDailyCheck')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('specialist_us_daily_checks', [
            'specialist_project_id' => $project->id,
            'physical_status' => \App\Models\SpecialistUsDailyCheck::STATUS_MISPLACED,
            'actual_rack_location' => 'Temporary Floor CGK',
        ]);

        $component
            ->call('quickCheckUsItem', $project->id)
            ->assertHasNoErrors();

        $project->refresh();
        $this->assertTrue($project->has_physical_label);
        $this->assertSame(\App\Models\SpecialistUsDailyCheck::STATUS_OK_TAGGED, $project->last_daily_check_status);
    }

    public function test_direct_http_export_route_and_daily_us_tab_export(): void
    {
        $repairItem = SpecialistProject::create([
            'code' => 'SP-HTTP-01',
            'wo_number' => 'WO-HTTP-01',
            'title' => 'Repair Meal Trolley HTTP',
            'part_name' => 'Meal Trolley HTTP',
            'part_number' => 'MT-HTTP-1',
            'serial_number' => 'SN-HTTP-1',
            'quantity' => 2,
            'reg' => 'PK-LFF',
            'donor_reg' => 'PK-LFF',
            'type' => 'Cabin Component Repair',
            'category' => SpecialistProject::CAT_REPAIR,
            'station' => 'CGK',
            'rack_location' => 'Bench A-01',
            'start_date' => '2026-12-28',
            'target_date' => '2026-12-30',
            'progress' => 40,
            'lead' => 'Teknisi HTTP',
            'status' => SpecialistProject::STATUS_IN_PROGRESS,
            'condition' => SpecialistProject::COND_IN_REPAIR,
            'priority' => SpecialistProject::PRIORITY_URGENT,
            'has_physical_label' => false,
            'damage_description' => 'Roda macet',
        ]);

        \App\Models\SpecialistUsDailyCheck::create([
            'specialist_project_id' => $repairItem->id,
            'check_date' => '2026-12-28',
            'shift' => 'Pagi',
            'label_attached' => false,
            'location_verified' => true,
            'physical_status' => \App\Models\SpecialistUsDailyCheck::STATUS_MISSING_LABEL,
            'actual_rack_location' => 'Bench A-01',
            'remarks' => 'Perlu cetak ulang tag U/S',
            'checked_by' => $this->user->id,
            'checked_by_name' => $this->user->name,
        ]);

        $currentResponse = $this->actingAs($this->user)
            ->get(route('modules.specialist.export', [
                'scope' => 'current',
                'tab' => 'in_repair',
                'search' => 'Meal',
            ]));

        $currentResponse->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('attachment;', (string) $currentResponse->headers->get('Content-Disposition'));
        $currentBinary = file_get_contents($currentResponse->getFile()->getPathname());
        $this->assertSame("PK\x03\x04", substr((string) $currentBinary, 0, 4));

        $allResponse = $this->actingAs($this->user)
            ->get(route('modules.specialist.export', ['scope' => 'all']));

        $allResponse->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $allBinary = file_get_contents($allResponse->getFile()->getPathname());
        $this->assertSame("PK\x03\x04", substr((string) $allBinary, 0, 4));

        $dailyHttpResponse = $this->actingAs($this->user)
            ->get(route('modules.specialist.export', [
                'scope' => 'current',
                'tab' => 'daily_us',
                'check_date' => '2026-12-28',
                'check_filter' => 'issue',
            ]));

        $dailyHttpResponse->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $tmpPath = storage_path('app/tmp/test_sp_daily_us.xlsx');
        @mkdir(dirname($tmpPath), 0775, true);
        @unlink($tmpPath);

        $raw = Excel::raw(
            new SpecialistProjectExport('current', 'daily_us', '', '', '', '2026-12-28', 'issue'),
            \Maatwebsite\Excel\Excel::XLSX
        );
        file_put_contents($tmpPath, $raw);

        $spreadsheet = IOFactory::load($tmpPath);
        $this->assertSame(['Daily Control US', 'Pivot Rekapitulasi'], $spreadsheet->getSheetNames());

        $sheet = $spreadsheet->getSheetByName('Daily Control US');
        $headers = [];
        for ($c = 1; $c <= count(SpecialistProjectExport::DAILY_US_HEADINGS); $c++) {
            $headers[] = $sheet->getCell([$c, 1])->getValue();
        }
        $this->assertSame(SpecialistProjectExport::DAILY_US_HEADINGS, $headers);
        $this->assertSame($repairItem->ro_number, $sheet->getCell('B2')->getValue());
        $this->assertSame('TANPA LABEL', $sheet->getCell('L2')->getValue());
        $this->assertSame('Tanpa Label / Tag Lepas', $sheet->getCell('M2')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A3')->getValue());

        @unlink($tmpPath);
    }
}
