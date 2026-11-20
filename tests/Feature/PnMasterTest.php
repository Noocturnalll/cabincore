<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\PnInvestigate;
use App\Livewire\Modules\Inspection\PnMaster as PnMasterComponent;
use App\Models\PnMaster;
use App\Models\User;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PnMasterTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $this->seed(RegistryPermissionSeeder::class);

        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_pn_master_page_renders_successfully(): void
    {
        $user = $this->actingAsAdmin();

        PnMaster::create([
            'part_number' => '15-0158-1',
            'description' => 'PASSENGER READING LIGHT LED ASSEMBLY ROW',
            'category' => 'LIGHTING',
            'ata_chapter' => '33',
            'effectivity_aoc' => 'JT, ID',
            'effectivity_ac_type' => 'B737-800',
            'effectivity_summary' => 'Lion Air & Batik Air • B737-800',
            'amm_ref' => 'AMM 33-21-01',
            'cmm_ref' => 'CMM 33-21-12 R4',
            'ipc_ref' => 'IPC 33-21-01 FIG 1 ITEM 30',
            'alternate_pn' => '15-0158-3',
            'vendor_name' => 'LUMINATOR AEROSPACE',
            'catalog_source' => 'IPC BOEING B737NG',
        ]);

        $this->actingAs($user)
            ->get(route('modules.inspection.pn-master'))
            ->assertOk()
            ->assertSee('P/N Master Catalog')
            ->assertSee('15-0158-1')
            ->assertSee('PASSENGER READING LIGHT')
            ->assertSee('CMM 33-21-12 R4')
            ->assertSee('IPC 33-21-01');
    }

    public function test_live_search_finds_matching_part_number(): void
    {
        $user = $this->actingAsAdmin();

        PnMaster::create([
            'part_number' => '1011908',
            'description' => 'PAX SEAT TRIPLE PINNACLE',
            'category' => 'PAX SEAT',
            'ata_chapter' => '25',
            'effectivity_aoc' => 'JT',
            'effectivity_ac_type' => 'B737-900ER',
            'cmm_ref' => '25-22-56 R6',
            'ipc_ref' => 'IPC 25-22-01',
            'amm_ref' => 'AMM 25-22-00',
        ]);

        PnMaster::create([
            'part_number' => '3177313-SERIES',
            'description' => 'A330 SAFRAN ECONOMY SEAT',
            'category' => 'PAX SEAT',
            'ata_chapter' => '25',
            'effectivity_aoc' => 'JT',
            'effectivity_ac_type' => 'A330-900',
            'cmm_ref' => '25-04-73',
            'ipc_ref' => 'IPC 25-21-00',
        ]);

        Livewire::actingAs($user)
            ->test(PnMasterComponent::class)
            ->set('search', '1011908')
            ->assertSee('PAX SEAT TRIPLE PINNACLE')
            ->assertDontSee('3177313-SERIES');
    }

    public function test_search_for_non_existent_part_shows_not_available_state(): void
    {
        $user = $this->actingAsAdmin();

        Livewire::actingAs($user)
            ->test(PnMasterComponent::class)
            ->set('search', 'NON-EXISTENT-PART-999')
            ->assertSet('showNotAvailModal', true)
            ->assertSee('Tidak Tersedia di Database Master')
            ->assertSee('Ajukan Investigasi Tiket P/N');
    }

    public function test_can_create_new_master_pn(): void
    {
        $user = $this->actingAsAdmin();

        Livewire::actingAs($user)
            ->test(PnMasterComponent::class)
            ->set('form_part_number', '1L300010-0155A')
            ->set('form_description', 'LAVATORY A FORWARD MODULE')
            ->set('form_category', 'LAVATORY')
            ->set('form_ata_chapter', '25')
            ->set('form_effectivity_aoc', 'JT')
            ->set('form_effectivity_ac_type', 'B737-900ER')
            ->set('form_cmm_ref', '25-40-60 R14')
            ->set('form_amm_ref', 'AMM 25-40-00')
            ->set('form_ipc_ref', 'IPC 25-40-01')
            ->set('form_vendor_name', 'COLLINS AEROSPACE')
            ->call('savePn');

        $this->assertDatabaseHas('pn_masters', [
            'part_number' => '1L300010-0155A',
            'description' => 'LAVATORY A FORWARD MODULE',
            'category' => 'LAVATORY',
            'effectivity_aoc' => 'JT',
            'effectivity_ac_type' => 'B737-900ER',
        ]);
    }

    public function test_can_import_batch_pn_data(): void
    {
        $user = $this->actingAsAdmin();

        $batchCsv = "PN-TEST-001, EMERGENCY SLIDE DOOR 1L, EMERGENCY EQUIPMENT, JT, B737-800, AMM 25-60-00, CMM 25-60-12, IPC 25-60-01, PN-TEST-001-ALT\n"
                  .'PN-TEST-002, CABIN SIDEWALL PANEL WINDOW, CABIN LINING, ID, A320-200, AMM 25-20-00, CMM 25-20-44, IPC 25-20-02, ';

        Livewire::actingAs($user)
            ->test(PnMasterComponent::class)
            ->set('importText', $batchCsv)
            ->call('processImport');

        $this->assertDatabaseHas('pn_masters', [
            'part_number' => 'PN-TEST-001',
            'description' => 'EMERGENCY SLIDE DOOR 1L',
            'effectivity_aoc' => 'JT',
        ]);

        $this->assertDatabaseHas('pn_masters', [
            'part_number' => 'PN-TEST-002',
            'description' => 'CABIN SIDEWALL PANEL WINDOW',
            'effectivity_aoc' => 'ID',
        ]);
    }

    public function test_pn_investigate_receives_prefilled_pn_from_master_search(): void
    {
        $user = $this->actingAsAdmin();

        Livewire::actingAs($user)
            ->withQueryParams(['prefill_pn' => '15-0158-99-UNKNOWN'])
            ->test(PnInvestigate::class)
            ->assertSet('r_reported_pn', '15-0158-99-UNKNOWN')
            ->assertSet('showRequestModal', true);
    }
}
