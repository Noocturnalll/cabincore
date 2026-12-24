<?php

namespace Tests\Feature;

use App\Exports\AiecStockAllStationCompareExport;
use App\Exports\AiecStockMaterialExport;
use App\Exports\AiecStockMatrixExport;
use App\Helpers\RoleHelper;
use App\Livewire\Modules\AircraftCleaning\MaterialStock;
use App\Models\AiecDailyStockLog;
use App\Models\AiecMaterial;
use App\Models\AiecMaterialUsage;
use App\Models\AiecStationStock;
use App\Models\User;
use App\Services\Aiec\AiecStockService;
use App\Services\Auth\ModulePermissionService;
use App\Support\Security\ModuleAccessRegistry;
use Carbon\Carbon;
use Database\Seeders\AiecLeaderUsersSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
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

        $disposal = AiecMaterial::where('part_number', 'DISPSL-60X100CM-KG')->firstOrFail();
        $this->assertSame('EA', $disposal->unit);
    }

    public function test_disposal_unit_migration_updates_existing_kg_row_to_ea(): void
    {
        AiecMaterial::ensureDefaultCatalogSeeded();
        $disposal = AiecMaterial::where('part_number', 'DISPSL-60X100CM-KG')->firstOrFail();
        $disposal->update(['unit' => 'KG']);

        $migration = require database_path('migrations/2026_12_14_230010_update_disposal_unit_to_ea_in_aiec_materials_table.php');
        $migration->up();

        $this->assertSame('EA', $disposal->fresh()->unit);

        $migration->down();

        $this->assertSame('KG', $disposal->fresh()->unit);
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
            ->call('setUpdateMode', 'stock_in')
            ->set("stockEdits.{$ceeBeeStock->id}.add_qty", '6,5')
            ->set("stockEdits.{$aeroStock->id}.add_qty", '23')
            ->set("stockEdits.{$attendanceStock->id}.add_qty", '8')
            ->set("stockEdits.{$attendanceStock->id}.note", 'PRINT SENDIRI')
            ->call('saveDailyUpdate');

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
        $adminCgk = $this->user(RoleHelper::ADMIN_CGK, ['station' => 'CGK', 'aiec_aoc' => 'JT']);
        $picAiec = $this->user(RoleHelper::PIC_AIEC);

        // Admin CGK (JT) adds a new item via Master modal with alsoAddToStation = true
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
            'station' => 'CGK-JT',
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
        $adminCgk = $this->user(RoleHelper::ADMIN_CGK, ['station' => 'CGK', 'aiec_aoc' => 'JT']);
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

        // Admin CGK (JT) is always locked to CGK-JT even if requesting MDC
        $cgkComponent = Livewire::actingAs($adminCgk)
            ->test(MaterialStock::class, ['station' => 'MDC'])
            ->assertSet('station', 'CGK-JT')
            ->assertViewHas('canSwitchStation', false);

        // Tampering station snaps back to CGK-JT; cross-station usage edit/delete aborts 403
        $cgkComponent->set('station', 'MDC')->assertSet('station', 'CGK-JT');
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

    public function test_aiec_stock_material_daily_stock_in_then_closing_usage_reconciliation_and_export(): void
    {
        $leaderMorning = $this->user(RoleHelper::LEADER_AIEC, ['station' => 'MDC', 'name' => 'Leader Pagi']);
        $leaderNight = $this->user(RoleHelper::LEADER_AIEC, ['station' => 'MDC', 'name' => 'Leader Malam']);
        $date = '2026-12-08';

        $this->actingAs($leaderMorning)
            ->get(route('modules.cleaning.materials'))
            ->assertOk()
            ->assertSee('AIEC Stock Material');

        $ardrox = AiecMaterial::where('part_number', 'ARDROX-6025')->firstOrFail();
        $ardroxStock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $ardrox->id)->firstOrFail();
        $ardroxStock->update(['qty' => 10.0]);

        // Morning leader adds incoming stock (Stock In) using unified form mode without shift restrictions
        Livewire::actingAs($leaderMorning)
            ->test(MaterialStock::class, ['station' => 'MDC'])
            ->set('logDate', $date)
            ->call('setUpdateMode', 'stock_in')
            ->assertSet('updateMode', 'stock_in')
            ->set("stockEdits.{$ardroxStock->id}.add_qty", '5,5')
            ->set("stockEdits.{$ardroxStock->id}.note", 'DROP GUDANG PAGI')
            ->call('saveDailyUpdate')
            ->assertDispatched('notify');

        $this->assertEquals(15.5, (float) $ardroxStock->fresh()->qty);
        $log = AiecDailyStockLog::where('station', 'MDC')
            ->where('aiec_material_id', $ardrox->id)
            ->whereDate('log_date', $date)
            ->firstOrFail();

        $this->assertEquals(10.0, (float) $log->opening_qty);
        $this->assertEquals(5.5, (float) $log->stock_in_qty);
        $this->assertNull($log->closing_qty);
        $this->assertSame($leaderMorning->id, $log->stock_in_by);

        // Night leader (or any leader) enters usage => system locks & auto-calculates closing = 10 + 5.5 - 3.5 = 12
        $nightComponent = Livewire::actingAs($leaderNight)
            ->test(MaterialStock::class, ['station' => 'MDC'])
            ->set('logDate', $date)
            ->call('setUpdateMode', 'closing')
            ->assertSet('updateMode', 'closing')
            ->set("stockEdits.{$ardroxStock->id}.usage_qty", '3,5')
            ->assertSet("stockEdits.{$ardroxStock->id}.qty", '12')
            ->call('saveDailyUpdate')
            ->assertDispatched('notify');

        $log->refresh();
        $this->assertEquals(12.0, (float) $log->closing_qty);
        $this->assertEquals(3.5, (float) $log->usage_qty);
        $this->assertSame($leaderNight->id, $log->closing_by);
        $this->assertEquals(12.0, (float) $ardroxStock->fresh()->qty);

        // Correcting usage to 4.5 updates closing to 11 without double-counting
        $nightComponent
            ->set("stockEdits.{$ardroxStock->id}.usage_qty", '4,5')
            ->assertSet("stockEdits.{$ardroxStock->id}.qty", '11')
            ->call('saveDailyUpdate');

        $log->refresh();
        $this->assertEquals(11.0, (float) $log->closing_qty);
        $this->assertEquals(4.5, (float) $log->usage_qty);
        $this->assertEquals(11.0, (float) $ardroxStock->fresh()->qty);

        // Switching to Usage Recap tab renders recap metrics and exportExcel downloads workbook
        $nightComponent
            ->call('setTab', 'usage')
            ->assertSee('Daily Stock & Usage Recap')
            ->assertSee('4,5 LT')
            ->call('exportExcel')
            ->assertFileDownloaded();

        $tmpPath = storage_path('app/tmp/test_aiec_stock_material.xlsx');
        @mkdir(dirname($tmpPath), 0775, true);
        @unlink($tmpPath);

        $raw = Excel::raw(
            new AiecStockMaterialExport('MDC', $date, '2026-12-01', '2026-12-31'),
            \Maatwebsite\Excel\Excel::XLSX
        );
        file_put_contents($tmpPath, $raw);

        $spreadsheet = IOFactory::load($tmpPath);
        $this->assertSame(['Stock Level', 'Usage Recap'], $spreadsheet->getSheetNames());

        $recapSheet = $spreadsheet->getSheetByName('Usage Recap');
        $this->assertSame($date, $recapSheet->getCell('A2')->getValue());
        $this->assertEquals(10.0, (float) $recapSheet->getCell('G2')->getValue());
        $this->assertEquals(5.5, (float) $recapSheet->getCell('H2')->getValue());
        $this->assertEquals(11.0, (float) $recapSheet->getCell('I2')->getValue());
        $this->assertEquals(4.5, (float) $recapSheet->getCell('J2')->getValue());

        @unlink($tmpPath);
    }

    public function test_nil_checkbox_marks_stock_nil_and_unchecking_restores_qty_editing(): void
    {
        $leader = $this->user(RoleHelper::LEADER_AIEC, ['station' => 'MDC', 'name' => 'Leader AIEC']);
        $date = '2026-12-08';

        app(AiecStockService::class)->ensureStationInitialized('MDC', $leader->id);

        $ardrox = AiecMaterial::where('part_number', 'ARDROX-6025')->firstOrFail();
        $ardroxStock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $ardrox->id)->firstOrFail();
        $ardroxStock->update(['qty' => 8.0]);

        $safetyA330 = AiecMaterial::where('part_number', 'SAFETY-CARD-A330-R7')->firstOrFail();
        $zeroStock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $safetyA330->id)->firstOrFail();
        $zeroStock->update(['qty' => 0.0]);

        $component = Livewire::actingAs($leader)
            ->test(MaterialStock::class, ['station' => 'MDC'])
            ->set('logDate', $date)
            ->assertSet("stockEdits.{$zeroStock->id}.is_nil", false)
            ->assertSet("stockEdits.{$zeroStock->id}.qty", '0')
            ->assertSet("stockEdits.{$ardroxStock->id}.is_nil", false)
            ->assertSet("stockEdits.{$ardroxStock->id}.qty", '8')
            ->assertSee('NIL / HABIS')
            ->assertSee('Submit Update &amp; Usage', false);

        $component
            ->call('setUpdateMode', 'stock_in')
            ->assertSee('Submit Penambahan')
            ->call('setUpdateMode', 'closing')
            ->assertSee('Submit Update &amp; Usage', false);

        // Tick NIL checkbox -> qty resets to 0, saving turns stock to 0 (NIL) & calculates usage = 8,
        // while checkbox resets to unchecked by default after reload so qty remains editable
        $component
            ->set("stockEdits.{$ardroxStock->id}.is_nil", true)
            ->assertSet("stockEdits.{$ardroxStock->id}.qty", '0')
            ->call('saveDailyUpdate');

        $this->assertEquals(0.0, (float) $ardroxStock->fresh()->qty);
        $log = AiecDailyStockLog::where('station', 'MDC')
            ->where('aiec_material_id', $ardrox->id)
            ->whereDate('log_date', $date)
            ->firstOrFail();
        $this->assertEquals(0.0, (float) $log->closing_qty);
        $this->assertEquals(8.0, (float) $log->usage_qty);
        $component->assertSet("stockEdits.{$ardroxStock->id}.is_nil", false);

        // Direct qty edit is locked at avail - usage (8 - 8 = 0); setting usage_qty = '0.5' yields closing = 7.5 cleanly
        $component
            ->set("stockEdits.{$ardroxStock->id}.qty", '99')
            ->assertSet("stockEdits.{$ardroxStock->id}.qty", '0')
            ->set("stockEdits.{$ardroxStock->id}.is_nil", false)
            ->set("stockEdits.{$ardroxStock->id}.usage_qty", '0.5')
            ->assertSet("stockEdits.{$ardroxStock->id}.qty", '7.5')
            ->assertSet("stockEdits.{$ardroxStock->id}.is_nil", false)
            ->call('saveDailyUpdate');

        $this->assertEquals(7.5, (float) $ardroxStock->fresh()->qty);

        // Quick row modal starts unchecked on zero-stock items, rejects usage with SweetAlert warning,
        // and toggling NIL on available stock saves qty = 0
        $component
            ->call('openRowModal', $zeroStock->id)
            ->assertSet('rowEditIsNil', false)
            ->set('rowEditUsageQty', '2')
            ->assertSet('rowEditUsageQty', '0')
            ->assertDispatched('swal:modal')
            ->call('closeRowModal')
            ->call('openRowModal', $ardroxStock->id)
            ->assertSet('rowEditIsNil', false)
            ->set('rowEditIsNil', true)
            ->assertSet('rowEditQty', '0')
            ->call('saveRowEdit');

        $this->assertEquals(0.0, (float) $ardroxStock->fresh()->qty);
    }

    public function test_authorized_all_station_user_can_compare_all_stations_rank_highest_usage_and_export_excel(): void
    {
        $pic = $this->user(RoleHelper::PIC_AIEC, ['station' => 'CGK']);
        $today = now()->toDateString();

        $service = app(AiecStockService::class);
        $service->ensureStationInitialized('CGK-JT', $pic->id);
        $service->ensureStationInitialized('SUB', $pic->id);
        $service->ensureStationInitialized('MDC', $pic->id);

        $ardrox = AiecMaterial::where('part_number', 'ARDROX-6025')->firstOrFail();
        $ceeBee = AiecMaterial::where('part_number', 'CEEBEERUG')->firstOrFail();
        $bag = AiecMaterial::where('part_number', 'AIRSICKNES-LG')->firstOrFail();

        // Seed CGK-JT usage = 12 LT (Ardrox) + 8 LT (CeeBee) = 20 total via daily logs & aircraft usage
        $cgkArdroxStock = AiecStationStock::where('station', 'CGK-JT')->where('aiec_material_id', $ardrox->id)->firstOrFail();
        $cgkArdroxStock->update(['qty' => 25.0]);
        $service->recordDailyClosing('CGK-JT', $today, [
            $cgkArdroxStock->id => ['qty' => '13'],
        ], $pic->id); // usage = 12 LT

        $service->recordUsages('CGK-JT', $today, 'PK-BKF', 'DCI', 'Malam', null, [
            ['aiec_material_id' => $ceeBee->id, 'qty' => 8.0],
        ], $pic->id);

        // Seed SUB usage = 30 EA (Bag) + 5 LT (Ardrox) = 35 total -> should rank #1 overall
        $subBagStock = AiecStationStock::where('station', 'SUB')->where('aiec_material_id', $bag->id)->firstOrFail();
        $subBagStock->update(['qty' => 50.0]);
        $service->recordDailyClosing('SUB', $today, [
            $subBagStock->id => ['qty' => '20'],
        ], $pic->id); // usage = 30 EA

        $subArdroxStock = AiecStationStock::where('station', 'SUB')->where('aiec_material_id', $ardrox->id)->firstOrFail();
        $subArdroxStock->update(['qty' => 15.0]);
        $service->recordDailyClosing('SUB', $today, [
            $subArdroxStock->id => ['qty' => '10'],
        ], $pic->id); // usage = 5 LT

        // Seed MDC usage = 4 LT (Ardrox)
        $mdcArdroxStock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $ardrox->id)->firstOrFail();
        $mdcArdroxStock->update(['qty' => 10.0]);
        $service->recordDailyClosing('MDC', $today, [
            $mdcArdroxStock->id => ['qty' => '6'],
        ], $pic->id); // usage = 4 LT

        $component = Livewire::actingAs($pic)
            ->test(MaterialStock::class)
            ->assertViewHas('canCompareAllStations', true)
            ->assertSee('Compare All STA')
            ->call('setTab', 'compare')
            ->assertSet('activeTab', 'compare')
            ->assertSee('Ranking Pemakaian Material Terbanyak per STA');

        $compareData = $component->viewData('compareData');
        $this->assertNotNull($compareData);
        $this->assertSame('SUB', $compareData['summary']['top_station']['station']);
        $this->assertEquals(35.0, $compareData['summary']['top_station']['total_usage']);
        $this->assertSame('CGK-JT', $compareData['summary']['runner_up_station']['station']);
        $this->assertEquals(20.0, $compareData['summary']['runner_up_station']['total_usage']);
        $this->assertEquals(59.0, $compareData['summary']['total_usage']);

        // Filtering by CHEMICAL only makes CGK-JT #1 (20 LT) ahead of SUB (5 LT) and MDC (4 LT)
        $component->set('compareCriteriaFilter', 'CHEMICAL');
        $chemData = $component->viewData('compareData');
        $this->assertSame('CGK-JT', $chemData['summary']['top_station']['station']);
        $this->assertEquals(20.0, $chemData['summary']['top_station']['total_usage']);
        $this->assertSame('CGK-JT', $chemData['material_comparisons'][0]['top_station']);

        // Filtering by specific material (Ardrox) isolates its top station
        $component->set('compareMaterialId', (string) $ardrox->id);
        $ardroxData = $component->viewData('compareData');
        $this->assertCount(1, $ardroxData['material_comparisons']);
        $this->assertSame('CGK-JT', $ardroxData['material_comparisons'][0]['top_station']);
        $this->assertEquals(12.0, $ardroxData['material_comparisons'][0]['top_station_qty']);

        // Export Compare Excel succeeds and produces Ranking STA + Compare per Material sheets
        $component->call('exportCompareExcel')->assertFileDownloaded();

        $tmpPath = storage_path('app/tmp/test_aiec_compare_all_sta.xlsx');
        @mkdir(dirname($tmpPath), 0775, true);
        @unlink($tmpPath);

        $raw = Excel::raw(
            new AiecStockAllStationCompareExport(['CGK-JT', 'SUB', 'MDC'], now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()),
            \Maatwebsite\Excel\Excel::XLSX
        );
        file_put_contents($tmpPath, $raw);

        $spreadsheet = IOFactory::load($tmpPath);
        $this->assertSame(['Ranking STA', 'Compare per Material'], $spreadsheet->getSheetNames());

        $rankingSheet = $spreadsheet->getSheetByName('Ranking STA');
        $this->assertSame(1, (int) $rankingSheet->getCell('A2')->getValue());
        $this->assertSame('SUB', $rankingSheet->getCell('B2')->getValue());
        $this->assertEquals(35.0, (float) $rankingSheet->getCell('C2')->getValue());

        $materialSheet = $spreadsheet->getSheetByName('Compare per Material');
        $this->assertSame('AIRSICKNES-LG', $materialSheet->getCell('D2')->getValue());
        $this->assertSame('SUB', $materialSheet->getCell('G2')->getValue());

        @unlink($tmpPath);

        // Drilling down via inspectStation jumps to that station's Stock tab
        $component
            ->call('inspectStation', 'SUB')
            ->assertSet('station', 'SUB')
            ->assertSet('activeTab', 'stock');
    }

    public function test_multi_station_leader_compares_only_authorized_stations_and_single_station_user_cannot_access_compare(): void
    {
        $this->seed(AiecLeaderUsersSeeder::class);
        $today = now()->toDateString();

        $pic = $this->user(RoleHelper::PIC_AIEC, ['station' => 'CGK']);
        $service = app(AiecStockService::class);
        $service->ensureStationInitialized('CGK', $pic->id);
        $service->ensureStationInitialized('MDC', $pic->id);
        $service->ensureStationInitialized('AMQ', $pic->id);

        $ardrox = AiecMaterial::where('part_number', 'ARDROX-6025')->firstOrFail();

        $service->recordUsages('CGK', $today, 'PK-CGK', 'DCI', null, null, [
            ['aiec_material_id' => $ardrox->id, 'qty' => 99.0],
        ], $pic->id);
        $service->recordUsages('AMQ', $today, 'PK-AMQ', 'DCI', null, null, [
            ['aiec_material_id' => $ardrox->id, 'qty' => 6.0],
        ], $pic->id);
        $service->recordUsages('MDC', $today, 'PK-MDC', 'DCI', null, null, [
            ['aiec_material_id' => $ardrox->id, 'qty' => 2.5],
        ], $pic->id);

        // Lira covers MDC & AMQ: sees Compare STA (2), ranks AMQ (#1) over MDC (#2), never sees CGK's 99 LT
        $lira = User::where('nik', '240881')->firstOrFail();
        $liraComponent = Livewire::actingAs($lira)
            ->test(MaterialStock::class)
            ->assertViewHas('canCompareAllStations', true)
            ->call('setTab', 'compare')
            ->assertSet('activeTab', 'compare')
            ->assertSee('STA AMQ')
            ->assertSee('STA MDC')
            ->assertDontSee('STA CGK');

        $liraCompare = $liraComponent->viewData('compareData');
        $this->assertSame('AMQ', $liraCompare['summary']['top_station']['station']);
        $this->assertEquals(8.5, $liraCompare['summary']['total_usage']);
        $this->assertSame(['AMQ', 'MDC'], array_column($liraCompare['station_rankings'], 'station'));

        $liraComponent->call('inspectStation', 'CGK')->assertStatus(403);

        // Single-station Leader AIEC BPN (Dedy) & Admin CGK cannot access Compare All STA tab or export
        $dedy = User::where('nik', '131240')->firstOrFail();
        Livewire::actingAs($dedy)
            ->test(MaterialStock::class, ['activeTab' => 'compare'])
            ->assertSet('activeTab', 'stock')
            ->assertViewHas('canCompareAllStations', false)
            ->assertDontSee('Compare All STA')
            ->call('exportCompareExcel')
            ->assertStatus(403);

        $adminCgk = $this->user(RoleHelper::ADMIN_CGK, ['station' => 'CGK', 'aiec_aoc' => 'JT']);
        Livewire::actingAs($adminCgk)
            ->test(MaterialStock::class)
            ->call('setTab', 'compare')
            ->assertSet('activeTab', 'stock')
            ->call('exportCompareExcel')
            ->assertStatus(403);
    }

    public function test_authorized_user_can_view_item_by_station_stock_matrix_filter_quick_edit_and_export_excel(): void
    {
        $pic = $this->user(RoleHelper::PIC_AIEC, ['station' => 'CGK']);
        $today = now()->toDateString();

        $service = app(AiecStockService::class);
        $service->ensureStationInitialized('CGK-JT', $pic->id);
        $service->ensureStationInitialized('CGK-ID', $pic->id);
        $service->ensureStationInitialized('CGK-IU', $pic->id);
        $service->ensureStationInitialized('HLP', $pic->id);
        $service->ensureStationInitialized('CBN', $pic->id);
        $service->ensureStationInitialized('UPG', $pic->id);
        $service->ensureStationInitialized('SUB', $pic->id);

        $majun = AiecMaterial::where('name', 'MAJUN')->firstOrFail();
        $ardrox = AiecMaterial::where('part_number', 'ARDROX-6025')->firstOrFail();

        $cgkMajun = AiecStationStock::where('station', 'CGK-JT')->where('aiec_material_id', $majun->id)->firstOrFail();
        $cgkMajun->update(['qty' => 50.0]);

        $upgMajun = AiecStationStock::where('station', 'UPG')->where('aiec_material_id', $majun->id)->firstOrFail();
        $upgMajun->update(['qty' => 60.0]);

        $cgkArdrox = AiecStationStock::where('station', 'CGK-JT')->where('aiec_material_id', $ardrox->id)->firstOrFail();
        $cgkArdrox->update(['qty' => 25.0]);
        $service->recordDailyStockIn('CGK-JT', $today, [
            $cgkArdrox->id => ['add_qty' => '5'],
        ], $pic->id); // opening 25 + stock_in 5 = 30
        $service->recordDailyClosing('CGK-JT', $today, [
            $cgkArdrox->id => ['qty' => '22'],
        ], $pic->id); // usage = 8

        $component = Livewire::actingAs($pic)
            ->test(MaterialStock::class)
            ->assertViewHas('canCompareAllStations', true)
            ->assertSee('Matrix Stok All STA')
            ->call('setTab', 'matrix')
            ->assertSet('activeTab', 'matrix')
            ->assertSee('Item ke Bawah');

        $matrixData = $component->viewData('matrixData');
        $this->assertNotNull($matrixData);
        $this->assertSame('stock', $matrixData['metric']);

        // Korhub hierarchy groups CGK-JT, CGK-ID, CGK-IU, HLP, CBN together under KORHUB 1 above the STA row
        $korhub1Group = collect($matrixData['korhub_groups'] ?? [])->firstWhere('korhub', RoleHelper::KORHUB_1);
        $this->assertNotNull($korhub1Group);
        $this->assertSame(5, $korhub1Group['colspan']);
        $this->assertEqualsCanonicalizing(['CGK-JT', 'CGK-ID', 'CGK-IU', 'HLP', 'CBN'], $korhub1Group['stations']);
        $component->assertSeeHtml('aiec-matrix-korhub-row')->assertSeeHtml('colspan="5"')->assertSee(RoleHelper::KORHUB_1);

        $majunRow = collect($matrixData['rows'])->firstWhere('material_id', $majun->id);
        $this->assertNotNull($majunRow);
        $this->assertEquals(50.0, $majunRow['values']['CGK-JT']);
        $this->assertEquals(60.0, $majunRow['values']['UPG']);
        $this->assertEquals(0.0, $majunRow['values']['SUB']);
        $this->assertEquals(110.0, $majunRow['row_total']);

        // Toggle filters: only filled stations & only non-zero items + search MAJUN
        $component
            ->set('matrixOnlyFilledStations', true)
            ->set('matrixOnlyNonZeroItems', true)
            ->set('matrixSearch', 'MAJUN');

        $filteredMatrix = $component->viewData('matrixData');
        $this->assertSame(['CGK-JT', 'UPG'], $filteredMatrix['stations']);
        $this->assertCount(1, $filteredMatrix['rows']);
        $this->assertEquals(110.0, $filteredMatrix['summary']['grand_total']);

        // Reset search/toggles and test Korhub filter (KORHUB 5 -> includes UPG, excludes CGK-JT)
        $component
            ->set('matrixSearch', '')
            ->set('matrixOnlyFilledStations', false)
            ->set('matrixOnlyNonZeroItems', false)
            ->set('matrixKorhubFilter', RoleHelper::KORHUB_5);

        $khMatrix = $component->viewData('matrixData');
        $this->assertContains('UPG', $khMatrix['stations']);
        $this->assertNotContains('CGK-JT', $khMatrix['stations']);

        // Reset Korhub and verify metric switchers ('usage' and 'stock_in')
        $component
            ->set('matrixKorhubFilter', '')
            ->call('setMatrixMetric', 'usage')
            ->assertSet('matrixMetric', 'usage');

        $usageMatrix = $component->viewData('matrixData');
        $ardroxUsageRow = collect($usageMatrix['rows'])->firstWhere('material_id', $ardrox->id);
        $this->assertNotNull($ardroxUsageRow);
        $this->assertEquals(8.0, $ardroxUsageRow['values']['CGK-JT']);

        $component
            ->call('setMatrixMetric', 'stock_in')
            ->assertSet('matrixMetric', 'stock_in');

        $inMatrix = $component->viewData('matrixData');
        $ardroxInRow = collect($inMatrix['rows'])->firstWhere('material_id', $ardrox->id);
        $this->assertNotNull($ardroxInRow);
        $this->assertEquals(5.0, $ardroxInRow['values']['CGK-JT']);

        // Switch back to stock & quick-edit existing cell via usage (UPG MAJUN: 60 - 15 = 45)
        // and verify uninitialized station cell (KNO MAJUN: 0) warns on usage attempt and adds stock via Stock In mode
        $component
            ->call('setMatrixMetric', 'stock')
            ->call('openMatrixCellModal', 'UPG', $majun->id)
            ->assertSet('rowEditStation', 'UPG')
            ->assertSet('rowEditQty', '60')
            ->set('rowEditUsageQty', '15')
            ->assertSet('rowEditQty', '45')
            ->call('saveRowEdit');

        $this->assertEquals(45.0, (float) $upgMajun->fresh()->qty);

        $component
            ->call('openMatrixCellModal', 'KNO', $majun->id)
            ->assertSet('rowEditStation', 'KNO')
            ->set('rowEditUsageQty', '5')
            ->assertSet('rowEditUsageQty', '0')
            ->assertDispatched('swal:modal')
            ->call('goToStockInMode', 'KNO')
            ->assertSet('activeTab', 'stock')
            ->assertSet('updateMode', 'stock_in')
            ->assertSet('station', 'KNO');

        $knoMajun = AiecStationStock::where('station', 'KNO')->where('aiec_material_id', $majun->id)->firstOrFail();
        $component
            ->set("stockEdits.{$knoMajun->id}.add_qty", '20')
            ->call('saveDailyUpdate');

        $this->assertEquals(20.0, (float) $knoMajun->fresh()->qty);

        // Export Matrix Excel downloads workbook and contains horizontal STA columns + MAJUN row
        $component->call('exportMatrixExcel')->assertFileDownloaded();

        $tmpPath = storage_path('app/tmp/test_aiec_matrix_all_sta.xlsx');
        @mkdir(dirname($tmpPath), 0775, true);
        @unlink($tmpPath);

        $raw = Excel::raw(
            new AiecStockMatrixExport(['CGK-JT', 'UPG', 'KNO'], 'stock', null, null, '', 'MAJUN', true, true),
            \Maatwebsite\Excel\Excel::XLSX
        );
        file_put_contents($tmpPath, $raw);

        $spreadsheet = IOFactory::load($tmpPath);
        $this->assertSame(['Matrix Stok STA'], $spreadsheet->getSheetNames());

        $sheet = $spreadsheet->getSheetByName('Matrix Stok STA');
        $this->assertSame('ITEM MATERIAL', $sheet->getCell('C1')->getValue());
        $this->assertSame('CGK-JT', $sheet->getCell('F1')->getValue());
        $this->assertSame('UPG', $sheet->getCell('G1')->getValue());
        $this->assertSame('KNO', $sheet->getCell('H1')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('I1')->getValue());

        $this->assertSame('MAJUN', $sheet->getCell('C2')->getValue());
        $this->assertEquals(50.0, (float) $sheet->getCell('F2')->getValue());
        $this->assertEquals(45.0, (float) $sheet->getCell('G2')->getValue());
        $this->assertEquals(20.0, (float) $sheet->getCell('H2')->getValue());
        $this->assertEquals(115.0, (float) $sheet->getCell('I2')->getValue());

        @unlink($tmpPath);
    }

    public function test_matrix_tab_enforces_multi_station_and_single_station_rbac_boundaries(): void
    {
        $this->seed(AiecLeaderUsersSeeder::class);

        $pic = $this->user(RoleHelper::PIC_AIEC, ['station' => 'CGK']);
        $service = app(AiecStockService::class);
        $service->ensureStationInitialized('CGK', $pic->id);
        $service->ensureStationInitialized('MDC', $pic->id);
        $service->ensureStationInitialized('AMQ', $pic->id);

        $majun = AiecMaterial::where('name', 'MAJUN')->firstOrFail();
        AiecStationStock::where('station', 'CGK')->where('aiec_material_id', $majun->id)->update(['qty' => 50.0]);
        AiecStationStock::where('station', 'AMQ')->where('aiec_material_id', $majun->id)->update(['qty' => 12.0]);

        // Multi-station leader Lira (MDC & AMQ): sees only AMQ & MDC columns, cannot edit CGK cell
        $lira = User::where('nik', '240881')->firstOrFail();
        $liraComponent = Livewire::actingAs($lira)
            ->test(MaterialStock::class)
            ->assertViewHas('canCompareAllStations', true)
            ->call('setTab', 'matrix')
            ->assertSet('activeTab', 'matrix');

        $liraMatrix = $liraComponent->viewData('matrixData');
        $this->assertSame(['AMQ', 'MDC'], $liraMatrix['stations']);

        $liraComponent->call('openMatrixCellModal', 'CGK', $majun->id)->assertStatus(403);

        Livewire::actingAs($lira)
            ->test(MaterialStock::class)
            ->call('setTab', 'matrix')
            ->call('openMatrixCellModal', 'AMQ', $majun->id)
            ->assertSet('rowEditStation', 'AMQ')
            ->set('rowEditUsageQty', '4')
            ->assertSet('rowEditQty', '8')
            ->call('saveRowEdit');
        $this->assertEquals(8.0, (float) AiecStationStock::where('station', 'AMQ')->where('aiec_material_id', $majun->id)->value('qty'));

        // Single-station Leader AIEC BPN (Dedy) & Admin CGK cannot open Matrix tab or export Matrix Excel
        $dedy = User::where('nik', '131240')->firstOrFail();
        Livewire::actingAs($dedy)
            ->test(MaterialStock::class, ['activeTab' => 'matrix'])
            ->assertSet('activeTab', 'stock')
            ->assertViewHas('canCompareAllStations', false)
            ->assertDontSee('Matrix Stok All STA')
            ->call('exportMatrixExcel')
            ->assertStatus(403);

        $adminCgk = $this->user(RoleHelper::ADMIN_CGK, ['station' => 'CGK', 'aiec_aoc' => 'JT']);
        Livewire::actingAs($adminCgk)
            ->test(MaterialStock::class)
            ->call('setTab', 'matrix')
            ->assertSet('activeTab', 'stock')
            ->call('openMatrixCellModal', 'UPG', $majun->id)
            ->assertStatus(403);
    }

    public function test_usage_input_syncs_with_closing_stock_and_deleting_daily_log_reverts_station_stock(): void
    {
        $pic = $this->user(RoleHelper::PIC_AIEC, ['station' => 'MDC']);
        $service = app(AiecStockService::class);
        $service->ensureStationInitialized('MDC', $pic->id);

        $majun = AiecMaterial::where('name', 'MAJUN')->firstOrFail();
        $majunStock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $majun->id)->firstOrFail();
        $majunStock->update(['qty' => 50.0]);

        $day1 = '2026-12-08';
        $day2 = '2026-12-09';

        // Day 1: User enters "Kepake (Usage)" = 12 => Sisa Stok (Closing) auto-computes to 38
        $component = Livewire::actingAs($pic)
            ->test(MaterialStock::class, ['station' => 'MDC'])
            ->set('logDate', $day1)
            ->assertSet("stockEdits.{$majunStock->id}.qty", '50')
            ->assertSet("stockEdits.{$majunStock->id}.usage_qty", '0')
            ->set("stockEdits.{$majunStock->id}.usage_qty", '12')
            ->assertSet("stockEdits.{$majunStock->id}.qty", '38')
            ->call('saveDailyUpdate');

        $logDay1 = AiecDailyStockLog::where('station', 'MDC')
            ->where('aiec_material_id', $majun->id)
            ->whereDate('log_date', $day1)
            ->firstOrFail();

        $this->assertEquals(50.0, (float) $logDay1->opening_qty);
        $this->assertEquals(38.0, (float) $logDay1->closing_qty);
        $this->assertEquals(12.0, (float) $logDay1->usage_qty);
        $this->assertEquals(38.0, (float) $majunStock->fresh()->qty);

        // Quick-Edit modal also syncs rowEditUsageQty <-> rowEditQty
        $component
            ->call('openRowModal', $majunStock->id)
            ->assertSet('rowEditQty', '38')
            ->assertSet('rowEditUsageQty', '12')
            ->set('rowEditUsageQty', '15')
            ->assertSet('rowEditQty', '35')
            ->call('saveRowEdit');

        $logDay1->refresh();
        $this->assertEquals(35.0, (float) $logDay1->closing_qty);
        $this->assertEquals(15.0, (float) $logDay1->usage_qty);
        $this->assertEquals(35.0, (float) $majunStock->fresh()->qty);

        // Day 2: User enters Kepake (Usage) = 10 => Sisa Stok (Closing) auto-computes to 25 (35 - 10)
        $component
            ->set('logDate', $day2)
            ->assertSet("stockEdits.{$majunStock->id}.qty", '35')
            ->set("stockEdits.{$majunStock->id}.usage_qty", '10')
            ->assertSet("stockEdits.{$majunStock->id}.qty", '25')
            ->call('saveDailyUpdate');

        $logDay2 = AiecDailyStockLog::where('station', 'MDC')
            ->where('aiec_material_id', $majun->id)
            ->whereDate('log_date', $day2)
            ->firstOrFail();

        $this->assertEquals(35.0, (float) $logDay2->opening_qty);
        $this->assertEquals(25.0, (float) $logDay2->closing_qty);
        $this->assertEquals(10.0, (float) $logDay2->usage_qty);
        $this->assertEquals(25.0, (float) $majunStock->fresh()->qty);

        // Deleting Day 1 (intermediate log) recalculates Day 2's opening to 50 and usage to 25 (50 - 25), keeping Day 2 closing = 25
        $component->call('deleteDailyLog', $logDay1->id);
        $this->assertDatabaseMissing('aiec_daily_stock_logs', ['id' => $logDay1->id]);

        $logDay2->refresh();
        $this->assertEquals(50.0, (float) $logDay2->opening_qty);
        $this->assertEquals(25.0, (float) $logDay2->closing_qty);
        $this->assertEquals(25.0, (float) $logDay2->usage_qty);
        $this->assertEquals(25.0, (float) $majunStock->fresh()->qty);

        // Deleting the last remaining log (Day 2) reverts station stock back to 50.0
        $component->call('deleteDailyLog', $logDay2->id);
        $this->assertDatabaseMissing('aiec_daily_stock_logs', ['id' => $logDay2->id]);
        $this->assertEquals(50.0, (float) $majunStock->fresh()->qty);
        $component->assertSet("stockEdits.{$majunStock->id}.qty", '50');
    }

    public function test_mdc_daily_entries_including_zero_usage_confirmations_and_daily_period_appear_in_monthly_recap(): void
    {
        Carbon::setTestNow('2026-12-18 10:00:00');

        try {
            $mdcLeader = $this->user(RoleHelper::LEADER_AIEC, ['station' => 'MDC', 'name' => 'Lira Andini']);
            app(AiecStockService::class)->ensureStationInitialized('MDC', $mdcLeader->id);

            $majun = AiecMaterial::where('name', 'MAJUN')->firstOrFail();
            $majunStock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $majun->id)->firstOrFail();
            $majunStock->update(['qty' => 20.0]);

            $component = Livewire::actingAs($mdcLeader)
                ->test(MaterialStock::class, ['station' => 'MDC']);

            // Dec 10 & Dec 11: usage recorded via usage_qty / closing
            $component
                ->set('logDate', '2026-12-10')
                ->set("stockEdits.{$majunStock->id}.usage_qty", '2')
                ->call('saveDailyUpdate')
                ->set('logDate', '2026-12-11')
                ->set("stockEdits.{$majunStock->id}.usage_qty", '3')
                ->call('saveDailyUpdate');

            // Dec 12: Stock In recorded (+5 -> 20), then closing submitted with 0 usage (must finalize closing_qty & closing_by)
            $component
                ->set('logDate', '2026-12-12')
                ->call('setUpdateMode', 'stock_in')
                ->set("stockEdits.{$majunStock->id}.add_qty", '5')
                ->call('saveDailyUpdate')
                ->call('setUpdateMode', 'closing')
                ->call('saveDailyUpdate');

            $logDec12 = AiecDailyStockLog::where('station', 'MDC')
                ->where('aiec_material_id', $majun->id)
                ->whereDate('log_date', '2026-12-12')
                ->firstOrFail();
            $this->assertEquals(20.0, (float) $logDec12->closing_qty);
            $this->assertEquals(0.0, (float) $logDec12->usage_qty);
            $this->assertSame($mdcLeader->id, $logDec12->closing_by);

            // Dec 15: Unchanged daily confirmation submit (0 usage, closing = opening = 20) still records daily log
            $component
                ->set('logDate', '2026-12-15')
                ->call('saveDailyUpdate');

            $logDec15 = AiecDailyStockLog::where('station', 'MDC')
                ->where('aiec_material_id', $majun->id)
                ->whereDate('log_date', '2026-12-15')
                ->firstOrFail();
            $this->assertEquals(20.0, (float) $logDec15->closing_qty);
            $this->assertEquals(0.0, (float) $logDec15->usage_qty);

            // Dec 18 (today): Usage entered via usage_qty = 4 => closing = 16
            $component
                ->set('logDate', '2026-12-18')
                ->set("stockEdits.{$majunStock->id}.usage_qty", '4')
                ->call('saveDailyUpdate');

            // Monthly recap shows all 5 days (including Dec 12, Dec 15, Dec 18) and Daily period on Dec 18 includes Dec 18 row
            $component
                ->call('setTab', 'usage')
                ->assertSet('usagePeriod', 'monthly')
                ->assertSee('18 Dec 2026')
                ->assertSee('15 Dec 2026')
                ->assertSee('12 Dec 2026')
                ->assertSee('11 Dec 2026')
                ->assertSee('10 Dec 2026')
                ->set('usagePeriod', 'daily')
                ->assertSee('18 Dec 2026')
                ->assertSee('4 KG')
                ->assertDontSee('11 Dec 2026');

            // Daily Excel export for single day 2026-12-18 returns the 2026-12-18 log
            $raw = Excel::raw(
                new AiecStockMaterialExport('MDC', '2026-12-18', '2026-12-18', '2026-12-18'),
                \Maatwebsite\Excel\Excel::XLSX
            );
            $tmpPath = storage_path('app/tmp/test_aiec_daily_recap.xlsx');
            @mkdir(dirname($tmpPath), 0775, true);
            file_put_contents($tmpPath, $raw);
            $spreadsheet = IOFactory::load($tmpPath);
            $recapSheet = $spreadsheet->getSheetByName('Usage Recap');
            $this->assertSame('2026-12-18', $recapSheet->getCell('A2')->getValue());
            $this->assertEquals(4.0, (float) $recapSheet->getCell('J2')->getValue());
            @unlink($tmpPath);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_read_only_aiec_user_can_toggle_modes_and_is_blocked_from_writing(): void
    {
        ModulePermissionService::ensurePermissionsRegistered(true);
        $roRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'AIEC Read Only Test', 'guard_name' => 'web']);
        $roRole->syncPermissions([
            ModuleAccessRegistry::GRANULAR_MARKER,
            'module.cleaning_materials.view',
        ]);

        $reader = User::factory()->create([
            'station' => 'MDC',
            'status' => 'active',
        ]);
        $reader->assignRole($roRole);

        Livewire::actingAs($reader)
            ->test(MaterialStock::class, ['station' => 'MDC'])
            ->call('setUpdateMode', 'stock_in')
            ->assertSet('updateMode', 'stock_in')
            ->call('setUpdateMode', 'closing')
            ->assertSet('updateMode', 'closing')
            ->call('saveDailyUpdate')
            ->assertForbidden();
    }

    public function test_usage_recap_uses_cumulative_scroll_pagination_keeping_newest_entries_visible(): void
    {
        Carbon::setTestNow('2026-12-31 10:00:00');

        try {
            $leader = $this->user(RoleHelper::LEADER_AIEC, ['station' => 'MDC', 'name' => 'Lira Andini']);
            app(AiecStockService::class)->ensureStationInitialized('MDC', $leader->id);

            $majun = AiecMaterial::where('name', 'MAJUN')->firstOrFail();

            // Seed 30 daily logs from 2026-12-01 to 2026-12-30
            for ($day = 1; $day <= 30; $day++) {
                AiecDailyStockLog::create([
                    'log_date' => sprintf('2026-12-%02d', $day),
                    'station' => 'MDC',
                    'aiec_material_id' => $majun->id,
                    'opening_qty' => 100 - $day,
                    'stock_in_qty' => 0,
                    'closing_qty' => 99 - $day,
                    'usage_qty' => 1,
                    'note' => sprintf('LOG-DAY-%02d', $day),
                    'closing_by' => $leader->id,
                    'closing_at' => now(),
                ]);
            }

            Livewire::actingAs($leader)
                ->test(MaterialStock::class, ['station' => 'MDC'])
                ->call('setTab', 'usage')
                ->assertSet('usagePeriod', 'monthly')
                ->assertSee('LOG-DAY-30')
                ->assertSee('Menampilkan 25 dari 30 data')
                ->assertSee('Muat data lainnya')
                ->assertDontSee('LOG-DAY-01')
                ->call('nextPage', 'usagePage')
                ->assertSee('LOG-DAY-30')
                ->assertSee('LOG-DAY-01')
                ->assertSee('Menampilkan semua 30 catatan');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_sisa_stok_is_read_only_and_empty_stock_warns_only_when_usage_attempted(): void
    {
        $pic = $this->user(RoleHelper::PIC_AIEC, ['station' => 'MDC']);
        $service = app(AiecStockService::class);
        $service->ensureStationInitialized('MDC', $pic->id);

        $generalMat = AiecMaterial::where('criteria', 'GENERAL PART')->firstOrFail();
        $chemicalMat = AiecMaterial::where('criteria', 'CHEMICAL')->firstOrFail();
        $equipMat = AiecMaterial::where('criteria', 'EQUIPMENT & TOOLS')->firstOrFail();

        $generalStock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $generalMat->id)->firstOrFail();
        $chemicalStock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $chemicalMat->id)->firstOrFail();
        $equipStock = AiecStationStock::where('station', 'MDC')->where('aiec_material_id', $equipMat->id)->firstOrFail();

        $date = '2026-12-22';

        $component = Livewire::actingAs($pic)
            ->test(MaterialStock::class, ['station' => 'MDC'])
            ->set('logDate', $date)
            ->assertSet('updateMode', 'closing')
            ->assertDontSee('+Adjust')
            ->assertSeeHtml('warnEmptyStock');

        // Zero-stock rows left untouched: submitting does NOT trigger SweetAlert modal and keeps qty = 0
        $component
            ->call('saveDailyUpdate')
            ->assertNotDispatched('swal:modal');

        $this->assertEquals(0.0, (float) $generalStock->fresh()->qty);
        $this->assertEquals(0.0, (float) $chemicalStock->fresh()->qty);
        $this->assertEquals(0.0, (float) $equipStock->fresh()->qty);

        // Tampering Sisa Stok (qty) directly on zero-stock rows is ignored and reverted to 0
        $component
            ->set("stockEdits.{$generalStock->id}.qty", '50')
            ->assertSet("stockEdits.{$generalStock->id}.qty", '0')
            ->call('saveDailyUpdate')
            ->assertNotDispatched('swal:modal');
        $this->assertEquals(0.0, (float) $generalStock->fresh()->qty);

        // Attempting to fill usage_qty on zero-stock rows across all criteria resets to 0 & dispatches SweetAlert warning
        foreach ([$generalStock, $chemicalStock, $equipStock] as $zeroRow) {
            $component
                ->set("stockEdits.{$zeroRow->id}.usage_qty", '5')
                ->assertSet("stockEdits.{$zeroRow->id}.usage_qty", '0')
                ->assertSet("stockEdits.{$zeroRow->id}.qty", '0')
                ->assertDispatched('swal:modal');
        }

        // Quick-Edit modal on zero-stock row: saving only note succeeds silently, attempting usage warns
        $component
            ->call('openRowModal', $generalStock->id)
            ->set('rowEditNote', 'CEK FISIK KOSONG')
            ->call('saveRowEdit')
            ->assertNotDispatched('swal:modal');
        $this->assertSame('CEK FISIK KOSONG', $generalStock->fresh()->note);
        $this->assertEquals(0.0, (float) $generalStock->fresh()->qty);

        $component
            ->call('openRowModal', $generalStock->id)
            ->set('rowEditUsageQty', '3')
            ->assertSet('rowEditUsageQty', '0')
            ->assertDispatched('swal:modal')
            ->call('goToStockInMode')
            ->assertSet('activeTab', 'stock')
            ->assertSet('updateMode', 'stock_in');

        // Stock In 10 to GENERAL PART item, then switch back to closing mode
        $component
            ->set("stockEdits.{$generalStock->id}.add_qty", '10')
            ->call('saveDailyUpdate')
            ->call('setUpdateMode', 'closing')
            ->assertSet("stockEdits.{$generalStock->id}.qty", '10')
            ->assertSet("stockEdits.{$generalStock->id}.usage_qty", '0');

        // Valid usage (3) -> Sisa Stok auto = 7
        $component
            ->set("stockEdits.{$generalStock->id}.usage_qty", '3')
            ->assertSet("stockEdits.{$generalStock->id}.qty", '7');

        // Direct qty tamper (99) reverts strictly to avail - usage (7)
        $component
            ->set("stockEdits.{$generalStock->id}.qty", '99')
            ->assertSet("stockEdits.{$generalStock->id}.qty", '7')
            ->assertSet("stockEdits.{$generalStock->id}.usage_qty", '3');

        // Excess usage (25) clamps to avail (10) and closing = 0
        $component
            ->set("stockEdits.{$generalStock->id}.usage_qty", '25')
            ->assertSet("stockEdits.{$generalStock->id}.usage_qty", '10')
            ->assertSet("stockEdits.{$generalStock->id}.qty", '0')
            ->call('saveDailyUpdate');

        $this->assertEquals(0.0, (float) $generalStock->fresh()->qty);

        // Backend service safeguard: recordDailyClosing never inflates stock above available
        $service->recordDailyClosing('MDC', $date, [
            $chemicalStock->id => ['qty' => '50'],
            $generalStock->id => ['qty' => '50'],
        ], $pic->id);

        $this->assertEquals(0.0, (float) $chemicalStock->fresh()->qty);
        $this->assertEquals(10.0, (float) $generalStock->fresh()->qty);

        $html = $component->html();
        $this->assertStringContainsString('aria-label="Sisa Stok '.$generalMat->name.' (Otomatis)"', $html);
        $this->assertStringContainsString('readonly', $html);
    }
}
