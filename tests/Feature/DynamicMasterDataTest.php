<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Master\Aocs;
use App\Livewire\Master\Checklists;
use App\Livewire\Master\Codes;
use App\Livewire\Master\ComplianceKpi;
use App\Livewire\Master\Entries;
use App\Livewire\Master\Hub;
use App\Livewire\Master\Workshop;
use App\Models\Airport;
use App\Models\Aoc;
use App\Models\CbmStation;
use App\Models\ComplianceStationConfig;
use App\Models\InspectionChecklistItem;
use App\Models\KpiDefinition;
use App\Models\MasterEntry;
use App\Models\PpoSchedule;
use App\Models\User;
use App\Services\Acsc\AcscScoreCalculator;
use App\Services\Analytics\TopDefectsByAocService;
use App\Services\Inspection\SelfAuditService;
use App\Services\Kpi\KpiScorecard;
use App\Services\Master\MasterSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DynamicMasterDataTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => RoleHelper::SUPER_ADMIN, 'guard_name' => 'web']);
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole($role);

        return $user;
    }

    public function test_master_hub_and_all_new_master_pages_render_for_super_admin(): void
    {
        $admin = $this->createSuperAdmin();

        $this->actingAs($admin)->get(route('master.hub'))->assertOk()->assertSee('Pusat Master Data');
        $this->actingAs($admin)->get(route('master.aocs'))->assertOk()->assertSee('Master Maskapai (AOC)');
        $this->actingAs($admin)->get(route('master.checklists'))->assertOk()->assertSee('Master Checklist Inspeksi');
        $this->actingAs($admin)->get(route('master.compliance-kpi'))->assertOk()->assertSee('Compliance');
        $this->actingAs($admin)->get(route('master.codes'))->assertOk()->assertSee('Standard Defect Codes');
        $this->actingAs($admin)->get(route('master.workshop'))->assertOk()->assertSee('Master Workshop');
        $this->actingAs($admin)->get(route('master.data', 'hold_reason'))->assertOk()->assertSee('Kode Alasan Open');

        Livewire::actingAs($admin)->test(Hub::class)->assertStatus(200);
    }

    public function test_dynamic_aoc_crud_updates_active_options_immediately(): void
    {
        $admin = $this->createSuperAdmin();

        Livewire::actingAs($admin)
            ->test(Aocs::class)
            ->call('create')
            ->set('code', 'QZ')
            ->set('name', 'Indonesia AirAsia')
            ->set('aliasesText', 'AIRASIA, IAA')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('aocs', ['code' => 'QZ', 'name' => 'Indonesia AirAsia', 'is_active' => 1]);
        $this->assertArrayHasKey('QZ', Aoc::activeOptions());
        $this->assertSame('Indonesia AirAsia', Aoc::activeOptions()['QZ']);
    }

    public function test_dynamic_acsc_and_self_audit_checklists_drive_services_without_code_changes(): void
    {
        $admin = $this->createSuperAdmin();

        // Add custom ACSC checklist area via Master Checklists UI
        Livewire::actingAs($admin)
            ->test(Checklists::class)
            ->set('activeTab', 'acsc')
            ->call('create')
            ->set('area_name', 'WIFI SYSTEM')
            ->set('area_weight', 100)
            ->set('group_label', 'CONNECTIVITY')
            ->set('item_label', 'ROUTER SIGNAL')
            ->call('save')
            ->assertHasNoErrors();

        $structure = InspectionChecklistItem::acscStructure();
        $areaNames = array_column($structure, 'name');
        $this->assertContains('WIFI SYSTEM', $areaNames);

        // Score calculator uses dynamic ACSC structure & operational penalty rule
        MasterEntry::create([
            'type' => 'operational_rule',
            'code' => 'ACSC_DEFECT_PENALTY',
            'label' => 'Penalty',
            'attrs' => ['value' => 5],
            'is_active' => true,
        ]);
        MasterSettings::flush();

        $result = app(AcscScoreCalculator::class)->computeScore(
            [['area' => 'WIFI SYSTEM', 'item' => 'ROUTER SIGNAL', 'func' => 5, 'appearance' => 5]],
            [['area' => 'WIFI SYSTEM', 'status' => 'Open']]
        );
        $this->assertSame(95.0, $result['areaScores']['WIFI SYSTEM']);

        // Add custom Self Audit point via Master Checklists UI
        Livewire::actingAs($admin)
            ->test(Checklists::class)
            ->call('setTab', 'self_audit')
            ->call('create')
            ->set('area_code', 'F')
            ->set('area_name', 'F. SPECIAL CHECK')
            ->set('item_no', 1)
            ->set('item_label', 'Verify custom cabin safety card.')
            ->call('save')
            ->assertHasNoErrors();

        $saList = SelfAuditService::getMasterChecklist();
        $this->assertTrue(collect($saList)->contains('detail_activity', 'Verify custom cabin safety card.'));
    }

    public function test_dynamic_compliance_station_and_kpi_definitions_work_end_to_end(): void
    {
        $admin = $this->createSuperAdmin();

        Livewire::actingAs($admin)
            ->test(ComplianceKpi::class)
            ->call('createCompliance')
            ->set('station_code', 'DPS')
            ->set('selected_shifts', ['Pagi', 'Malam'])
            ->set('since_date', '2026-11-01')
            ->call('saveCompliance')
            ->assertHasNoErrors();

        $map = ComplianceStationConfig::activeStationsMap();
        $this->assertArrayHasKey('DPS', $map);
        $this->assertSame(['Pagi', 'Malam'], $map['DPS']['shifts']);

        Livewire::actingAs($admin)
            ->test(ComplianceKpi::class)
            ->call('setTab', 'kpi')
            ->call('createKpi')
            ->set('kpi_key', 'custom_cabin_readiness')
            ->set('category_key', 'custom_ops')
            ->set('category_label', 'Custom Operational Excellence')
            ->set('kpi_name', 'Cabin Turnaround Readiness')
            ->set('cadence', 'month')
            ->set('unit', 'percent')
            ->set('target', '98')
            ->call('saveKpi')
            ->assertHasNoErrors();

        $this->assertArrayHasKey('custom_ops', KpiDefinition::sectionsMap());
        $scorecard = app(KpiScorecard::class)->build(2026, ['custom_ops']);
        $this->assertArrayHasKey('custom_cabin_readiness', $scorecard['custom_ops']['kpis']);
    }

    public function test_dynamic_lookup_entries_codes_workshop_korhub_and_timezone_work(): void
    {
        $admin = $this->createSuperAdmin();

        // Dynamic Painting Area & Custom Defect Alias via Master\Entries
        Livewire::actingAs($admin)
            ->test(Entries::class, ['type' => 'painting_area'])
            ->call('create')
            ->set('code', 'NOSE_CONE')
            ->set('label', 'Nose Cone Special')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertArrayHasKey('Nose Cone Special', PpoSchedule::componentAreas());

        Livewire::actingAs($admin)
            ->test(Entries::class, ['type' => 'defect_alias'])
            ->call('create')
            ->set('code', 'COFFEE_MAKER')
            ->set('label', 'Galley Coffee Maker')
            ->set('attrs.area', 'Galley')
            ->set('attrs.keywords', 'NESPRESSO, ESPRESSO UNIT')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Galley Coffee Maker', TopDefectsByAocService::classifyDefect('ESPRESSO UNIT LEAKING IN FWD GALLEY'));

        // Dynamic Airport Timezone
        Airport::create(['kode' => 'DJJ', 'nama' => 'Sentani', 'kota' => 'Jayapura', 'timezone_offset' => 9, 'status' => 'Aktif']);
        Airport::flushCache();
        $this->assertSame(9, Airport::timezoneMap()['DJJ']);

        // Dynamic Korhub mapping on CbmStation
        CbmStation::create([
            'station_code' => 'TIM',
            'station_name' => 'Mozes Kilangin',
            'area' => CbmStation::AREA_OUT_B,
            'korhub' => RoleHelper::KORHUB_5,
            'status' => 'Aktif',
        ]);
        CbmStation::flushCache();
        $this->assertSame(RoleHelper::KORHUB_5, CbmStation::korhubForStation('TIM'));

        // Standard Defect Code & Workshop Rack CRUD
        Livewire::actingAs($admin)
            ->test(Codes::class)
            ->call('createDefect')
            ->set('d_code', 'DEF-TEST-99')
            ->set('d_ata_chapter', '25-20')
            ->set('d_item_group', 'Window')
            ->set('d_defect_title', 'Test Dynamic Defect')
            ->set('d_severity', 'URGENT')
            ->call('saveDefect')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('standard_defect_codes', ['code' => 'DEF-TEST-99']);

        Livewire::actingAs($admin)
            ->test(Workshop::class)
            ->call('setTab', 'racks')
            ->call('createRack')
            ->set('r_rack_code', 'BTH-Z99')
            ->set('r_rack_name', 'Rak Dinamis Test')
            ->set('r_station', 'BTH')
            ->call('saveRack')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('workshop_racks', ['rack_code' => 'BTH-Z99']);
    }
}
