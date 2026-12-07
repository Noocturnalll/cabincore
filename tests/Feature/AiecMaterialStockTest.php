<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\AircraftCleaning\MaterialStock;
use App\Models\AiecMaterial;
use App\Models\AiecMaterialUsage;
use App\Models\AiecStationStock;
use App\Models\User;
use App\Services\Aiec\AiecStockService;
use Database\Seeders\AiecLeaderUsersSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AiecMaterialStockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
        $this->seed(MasterDataSeeder::class);
    }

    private function user(string $role, array $attrs = []): User
    {
        $u = User::factory()->create(['is_default_password' => false, 'status' => 'active'] + $attrs);
        $u->assignRole($role);

        return $u;
    }

    public function test_auto_seeds_51_default_items_and_initializes_station_on_first_mount(): void
    {
        $pic = $this->user(RoleHelper::PIC_AIEC);

        Livewire::actingAs($pic)
            ->test(MaterialStock::class, ['station' => 'MDC'])
            ->assertOk()
            ->assertSet('station', 'MDC');

        $this->assertSame(51, AiecMaterial::count());
        $this->assertSame(22, AiecMaterial::where('criteria', 'GENERAL PART')->count());
        $this->assertSame(9, AiecMaterial::where('criteria', 'CHEMICAL')->count());
        $this->assertSame(20, AiecMaterial::where('criteria', 'EQUIPMENT & TOOLS')->count());
        $this->assertSame(51, AiecStationStock::where('station', 'MDC')->count());
    }

    public function test_bulk_inline_update_handles_decimals_nil_and_whatsapp_report_format(): void
    {
        $pic = $this->user(RoleHelper::PIC_AIEC);

        $component = Livewire::actingAs($pic)
            ->test(MaterialStock::class, ['station' => 'MDC']);

        $ceeBee = AiecMaterial::where('part_number', 'CEEBEERUG')->firstOrFail();
        $ceeBeeStock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $ceeBee->id)->firstOrFail();

        $aeroLeather = AiecMaterial::where('part_number', '9040/25')->firstOrFail();
        $aeroStock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $aeroLeather->id)->firstOrFail();

        $safetyA330 = AiecMaterial::where('part_number', 'SAFETY-CARD-A330-R7')->firstOrFail();
        $safetyA330Stock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $safetyA330->id)->firstOrFail();

        $attendance = AiecMaterial::where('name', 'ATTENDANCE LIST')->firstOrFail();
        $attendanceStock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $attendance->id)->firstOrFail();

        $component
            ->set("stockEdits.{$ceeBeeStock->id}.qty", '6,5')
            ->set("stockEdits.{$aeroStock->id}.qty", '23')
            ->set("stockEdits.{$safetyA330Stock->id}.qty", '0')
            ->set("stockEdits.{$attendanceStock->id}.qty", '8')
            ->set("stockEdits.{$attendanceStock->id}.note", 'PRINT SENDIRI')
            ->call('saveAllStocks');

        $this->assertEquals(6.5, (float) $ceeBeeStock->fresh()->qty);
        $this->assertEquals(23.0, (float) $aeroStock->fresh()->qty);
        $this->assertEquals(0.0, (float) $safetyA330Stock->fresh()->qty);

        $wa = app(AiecStockService::class)->buildWhatsappReport('MDC', '2026-12-07');
        $this->assertStringContainsString('*_STOCK LEVEL MATERIAL AIEC STA MDC 07 DES 2026_*', $wa);
        $this->assertStringContainsString('*GENERAL PART*', $wa);
        $this->assertStringContainsString('*CHEMICAL*', $wa);
        $this->assertStringContainsString('*EQUIPMENT & TOOLS*', $wa);
        $this->assertStringContainsString('• CEE BEE RUG CLEANER 20060 [CEEBEERUG]: 6,5LT', $wa);
        $this->assertStringContainsString('• AERO LEATHER CARE [9040/25]: 23 BOTTLE', $wa);
        $this->assertStringContainsString('• SAFETY CARD A330 REVISI THN 2024REV.07 [SAFETY-CARD-A330-R7]: NIL', $wa);
        $this->assertStringContainsString('• ATTENDANCE LIST: PRINT SENDIRI (8LEMBAR)', $wa);
    }

    public function test_remove_row_and_readd_from_criteria_dropdown(): void
    {
        $pic = $this->user(RoleHelper::PIC_AIEC);
        $component = Livewire::actingAs($pic)->test(MaterialStock::class, ['station' => 'MDC']);

        $kuas = AiecMaterial::where('name', 'KUAS')->firstOrFail();
        $kuasStock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $kuas->id)->firstOrFail();

        $component->call('removeStockRow', $kuasStock->id);

        $this->assertSoftDeleted('aiec_station_stocks', ['id' => $kuasStock->id]);
        $this->assertNotNull(AiecMaterial::find($kuas->id));

        $component
            ->set('addMaterialSelection.EQUIPMENT & TOOLS', (string) $kuas->id)
            ->call('addItemFromDropdown', 'EQUIPMENT & TOOLS');

        $restored = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $kuas->id)->first();
        $this->assertNotNull($restored);
        $this->assertNull($restored->deleted_at);
    }

    public function test_new_item_enters_master_and_master_revision_edit_propagates_to_all_stations(): void
    {
        $adminCgk = $this->user(RoleHelper::ADMIN_CGK, ['station' => 'CGK']);
        $picAiec = $this->user(RoleHelper::PIC_AIEC);

        // Admin CGK adds a new item via Master modal with alsoAddToStation = true
        Livewire::actingAs($adminCgk)
            ->test(MaterialStock::class)
            ->call('openMasterModal', null, 'CHEMICAL', true)
            ->set('masterName', 'DESINFECTANT BARU')
            ->set('masterPartNumber', 'DES-NEW-01')
            ->set('masterUnit', 'LT')
            ->call('saveMasterItem');

        $newMat = AiecMaterial::where('part_number', 'DES-NEW-01')->first();
        $this->assertNotNull($newMat);
        $this->assertDatabaseHas('aiec_station_stocks', [
            'station' => 'CGK',
            'aiec_material_id' => $newMat->id,
        ]);

        // Initialize SUB and confirm new item is visible in Item Master / available to sync
        Livewire::actingAs($picAiec)
            ->test(MaterialStock::class, ['station' => 'SUB'])
            ->call('syncMasterItems');

        $this->assertDatabaseHas('aiec_station_stocks', [
            'station' => 'SUB',
            'aiec_material_id' => $newMat->id,
        ]);

        // Update Safety Card B737-900 Lion Air from REV.12 to REV.13 in Item Master
        $b739 = AiecMaterial::where('part_number', 'LA-DO-03-DFFA-29 REV.12')->firstOrFail();
        Livewire::actingAs($adminCgk)
            ->test(MaterialStock::class)
            ->call('openMasterModal', $b739->id)
            ->set('masterPartNumber', 'LA-DO-03-DFFA-29 REV.13')
            ->call('saveMasterItem');

        $this->assertSame('LA-DO-03-DFFA-29 REV.13', $b739->fresh()->part_number);
        $subStock = AiecStationStock::with('material')->where('station', 'SUB')->where('aiec_material_id', $b739->id)->firstOrFail();
        $this->assertSame('LA-DO-03-DFFA-29 REV.13', $subStock->material->part_number);
    }

    public function test_aircraft_usage_crud_deducts_adjusts_and_restores_station_stock(): void
    {
        $pic = $this->user(RoleHelper::PIC_AIEC);
        $component = Livewire::actingAs($pic)->test(MaterialStock::class, ['station' => 'MDC']);

        $ardrox = AiecMaterial::where('part_number', 'ARDROX-6025')->firstOrFail();
        $ardroxStock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $ardrox->id)->firstOrFail();
        $ardroxStock->update(['qty' => 30.0]);

        // Record multi-decimal usage: 2.5 LT for PK-LQP
        $component
            ->set('usageDate', '2026-12-07')
            ->set('usageAircraft', 'PK-LQP')
            ->set('usageCleaningType', 'DCE')
            ->set('usageRows', [
                ['criteria' => 'CHEMICAL', 'material_id' => (string) $ardrox->id, 'qty' => '2,5'],
            ])
            ->call('submitUsage');

        $this->assertEquals(27.5, (float) $ardroxStock->fresh()->qty);
        $usage = AiecMaterialUsage::where('station', 'MDC')->where('aircraft_registration', 'PK-LQP')->firstOrFail();
        $this->assertEquals(2.5, (float) $usage->qty);

        // Edit usage from 2.5 -> 4.0 LT => stock should go from 27.5 -> 26.0
        $component
            ->call('editUsage', $usage->id)
            ->set('editUsageQty', '4')
            ->call('saveUsageEdit');

        $this->assertEquals(26.0, (float) $ardroxStock->fresh()->qty);
        $this->assertEquals(4.0, (float) $usage->fresh()->qty);

        // Delete usage => 4.0 LT restored back to 30.0
        $component->call('deleteUsage', $usage->id);

        $this->assertEquals(30.0, (float) $ardroxStock->fresh()->qty);
        $this->assertDatabaseMissing('aiec_material_usages', ['id' => $usage->id]);
    }

    public function test_station_scoping_locks_single_station_user_and_allows_super_admin_to_switch(): void
    {
        $adminCgk = $this->user(RoleHelper::ADMIN_CGK, ['station' => 'CGK']);
        $superAdmin = $this->user(RoleHelper::SUPER_ADMIN);
        AiecMaterial::ensureDefaultCatalogSeeded();
        $ardrox = AiecMaterial::where('part_number', 'ARDROX-6025')->firstOrFail();

        $mdcUsage = AiecMaterialUsage::create([
            'usage_date' => '2026-12-07',
            'station' => 'MDC',
            'aiec_material_id' => $ardrox->id,
            'aircraft_registration' => 'PK-LQP',
            'cleaning_type' => 'DCE',
            'qty' => 2.0,
        ]);

        // Admin CGK is always locked to CGK even if requesting MDC
        $cgkComponent = Livewire::actingAs($adminCgk)
            ->test(MaterialStock::class, ['station' => 'MDC'])
            ->assertSet('station', 'CGK')
            ->assertViewHas('canSwitchStation', false);

        // Tampering station snaps back to CGK; cross-station usage edit/delete aborts 403
        $cgkComponent->set('station', 'MDC')->assertSet('station', 'CGK');
        $cgkComponent->call('editUsage', $mdcUsage->id)->assertStatus(403);
        Livewire::actingAs($adminCgk)
            ->test(MaterialStock::class)
            ->call('deleteUsage', $mdcUsage->id)
            ->assertStatus(403);

        // Super Admin can freely switch to MDC
        Livewire::actingAs($superAdmin)
            ->test(MaterialStock::class, ['station' => 'MDC'])
            ->assertSet('station', 'MDC')
            ->assertViewHas('canSwitchStation', true);
    }

    public function test_aiec_leader_users_seeder_grants_access_and_enforces_single_and_multi_station_scopes(): void
    {
        $this->seed(AiecLeaderUsersSeeder::class);
        $this->seed(AiecLeaderUsersSeeder::class); // idempotent re-run

        $dedy = User::where('nik', '131240')->firstOrFail();
        $this->assertTrue($dedy->hasRole(RoleHelper::LEADER_AIEC));
        $this->assertSame('BPN', $dedy->station);
        $this->assertTrue($dedy->can('menu.cleaning'));
        $this->assertTrue($dedy->can('menu.inventory'));

        Livewire::actingAs($dedy)
            ->test(MaterialStock::class, ['station' => 'CGK'])
            ->assertOk()
            ->assertSet('station', 'BPN')
            ->assertViewHas('canSwitchStation', false);

        // Lira Andini covers both MDC and AMQ per position title "GROUP LEADER AIEC MDC - AMQ"
        $lira = User::where('nik', '240881')->firstOrFail();
        $this->assertTrue($lira->hasRole(RoleHelper::LEADER_AIEC));
        Livewire::actingAs($lira)
            ->test(MaterialStock::class, ['station' => 'MDC'])
            ->assertOk()
            ->assertSet('station', 'MDC')
            ->assertViewHas('canSwitchStation', true)
            ->set('station', 'AMQ')
            ->assertSet('station', 'AMQ')
            ->set('station', 'CGK')
            ->assertSet('station', 'MDC');

        // Supriyatna (PIC AIEC OUT STATION) can inspect all stations
        $supriyatna = User::where('nik', '83075406')->firstOrFail();
        $this->assertTrue($supriyatna->hasRole(RoleHelper::PIC_AIEC));
        Livewire::actingAs($supriyatna)
            ->test(MaterialStock::class, ['station' => 'UPG'])
            ->assertOk()
            ->assertSet('station', 'UPG')
            ->assertViewHas('canSwitchStation', true);
    }
}
