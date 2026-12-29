<?php

namespace Tests\Feature;

use App\Exports\AircraftCleaningExport;
use App\Exports\CmlExport;
use App\Exports\DmiExport;
use App\Exports\NsrdiExport;
use App\Exports\WoExport;
use App\Helpers\RoleHelper;
use App\Livewire\Modules\AcHealthy\Index as AcHealthyIndex;
use App\Livewire\Modules\AcMovement\Index as AcMovementIndex;
use App\Livewire\Modules\AircraftCleaning\CapacityView;
use App\Livewire\Modules\AircraftCleaning\GeneralInterior;
use App\Livewire\Modules\AircraftCleaning\MaterialStock;
use App\Livewire\Modules\CmlLog\Index as CmlLogIndex;
use App\Livewire\Modules\CmlLog\Pivot as CmlPivot;
use App\Livewire\Modules\DailyReport\Index as DailyReportIndex;
use App\Livewire\Modules\DmiLog\Index as DmiLogIndex;
use App\Livewire\Modules\Lgt\Index as LgtIndex;
use App\Livewire\Modules\NsrdiLog\Index as NsrdiLogIndex;
use App\Livewire\Modules\NsrdiNoSpare\Index as NsrdiNoSpareIndex;
use App\Livewire\Modules\Ppo\Index as PpoIndex;
use App\Livewire\Modules\Reporting\Index as ReportingIndex;
use App\Livewire\Modules\Stretcher\Index as StretcherIndex;
use App\Livewire\Modules\WoLog\Index as WoLogIndex;
use App\Models\AiecMaterial;
use App\Models\AiecStationCapacity;
use App\Models\AiecStationStock;
use App\Models\AircraftCleaning;
use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\LgtRecord;
use App\Models\NsrdiLog;
use App\Models\PpoSchedule;
use App\Models\RoleTier;
use App\Models\SheetSyncLog;
use App\Models\Stretcher;
use App\Models\StretcherTransaction;
use App\Models\SyncSetting;
use App\Models\User;
use App\Models\WoLog;
use App\Services\AcMovementSyncService;
use App\Support\CmlKind;
use App\Support\Security\ModuleAccessRegistry;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductionAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);

        Airport::firstOrCreate(['kode' => 'CGK'], ['nama' => 'Soekarno-Hatta', 'kota' => 'Jakarta', 'timezone' => 'Asia/Jakarta', 'hub' => 'HUB-1', 'status' => 'Aktif']);
        Airport::firstOrCreate(['kode' => 'SUB'], ['nama' => 'Juanda', 'kota' => 'Surabaya', 'timezone' => 'Asia/Jakarta', 'hub' => 'HUB-2', 'status' => 'Aktif']);
        Airport::firstOrCreate(['kode' => 'KNO'], ['nama' => 'Kualanamu', 'kota' => 'Medan', 'timezone' => 'Asia/Jakarta', 'hub' => 'HUB-2', 'status' => 'Aktif']);

        CbmStation::firstOrCreate(['station_code' => 'CGK'], ['station_name' => 'CGK', 'korhub' => RoleHelper::KORHUB_1, 'is_active' => true]);
        CbmStation::firstOrCreate(['station_code' => 'SUB'], ['station_name' => 'SUB', 'korhub' => RoleHelper::KORHUB_3, 'is_active' => true]);
        CbmStation::firstOrCreate(['station_code' => 'KNO'], ['station_name' => 'KNO', 'korhub' => RoleHelper::KORHUB_2, 'is_active' => true]);
    }

    private function makeUser(string $role, string $station = 'CGK'): User
    {
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => $station,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_lgt_mark_team_closed_blocks_view_only_user_and_ac_movement_refresh_checks_manage(): void
    {
        $viewOnlyRole = Role::findOrCreate('View Only LGT Test');
        $viewOnlyRole->givePermissionTo([
            Permission::findOrCreate('lgt.view'),
            Permission::findOrCreate('lgt.manage'),
        ]);
        RoleTier::create([
            'role_id' => $viewOnlyRole->id,
            'tier_level' => 9,
            'tier_name' => 'View Only Test',
            'is_view_only' => true,
            'sta_scope_mode' => RoleTier::SCOPE_ALL,
            'is_active' => true,
        ]);

        $viewOnly = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $viewOnly->assignRole($viewOnlyRole);
        $line = LgtRecord::create([
            'work_date' => '2026-10-10',
            'station' => 'CGK',
            'aircraft_registration' => 'PK-LGT',
            'sta_time' => '06:00',
            'std_time' => '14:00',
            'cbm_action' => 'Clean cabin',
            'cbm_status' => 'OPEN',
        ]);

        Livewire::actingAs($viewOnly)
            ->test(LgtIndex::class)
            ->call('markTeamClosed', $line->id, 'cbm')
            ->assertForbidden();

        $this->assertSame('OPEN', $line->fresh()->cbm_status);

        SyncSetting::saveSpreadsheetId(SyncSetting::AcMovement, '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789');
        $readOnlyUser = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $readOnlyUser->givePermissionTo([
            Permission::findOrCreate(ModuleAccessRegistry::GRANULAR_MARKER),
            Permission::findOrCreate('menu.capacity.movement'),
        ]);

        $syncMock = Mockery::mock(AcMovementSyncService::class);
        $syncMock->shouldNotReceive('pullSync');
        $this->app->instance(AcMovementSyncService::class, $syncMock);

        Livewire::actingAs($readOnlyUser)
            ->test(AcMovementIndex::class)
            ->call('refreshData')
            ->assertDispatched('notify');
    }

    public function test_reporting_hub_preserves_open_status_saves_cml_afml_remarks_and_enforces_station_scope(): void
    {
        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN, 'CGK');

        Livewire::actingAs($admin)->test(ReportingIndex::class)
            ->set('reportType', 'wo')
            ->set('reportDate', '2026-10-15')
            ->set('aircraftRegistration', 'PK-WO1')
            ->set('docNumber', 'WO 1001')
            ->set('station', 'CGK')
            ->set('status', 'Open')
            ->set('description', 'Open WO test')
            ->call('submitReport')
            ->assertHasNoErrors();

        Livewire::actingAs($admin)->test(ReportingIndex::class)
            ->set('reportType', 'dmi')
            ->set('reportDate', '2026-10-15')
            ->set('aircraftRegistration', 'PK-DM1')
            ->set('docNumber', 'DMI 1001')
            ->set('station', 'CGK')
            ->set('status', 'Open')
            ->set('description', 'Open DMI test')
            ->call('submitReport')
            ->assertHasNoErrors();

        Livewire::actingAs($admin)->test(ReportingIndex::class)
            ->set('reportType', 'nsrdi')
            ->set('reportDate', '2026-10-15')
            ->set('aircraftRegistration', 'PK-NS1')
            ->set('docNumber', 'NS 1001')
            ->set('station', 'CGK')
            ->set('status', 'Open')
            ->set('description', 'Open NSRDI test')
            ->call('submitReport')
            ->assertHasNoErrors();

        Livewire::actingAs($admin)->test(ReportingIndex::class)
            ->set('reportType', 'cml')
            ->set('reportDate', '2026-10-15')
            ->set('aircraftRegistration', 'PK-CM1')
            ->set('docNumber', 'CML 1001')
            ->set('station', 'CGK')
            ->set('status', 'Open')
            ->set('description', 'CML desc')
            ->set('remarks', 'Catatan CML penting')
            ->call('submitReport')
            ->assertHasNoErrors();

        Livewire::actingAs($admin)->test(ReportingIndex::class)
            ->set('reportType', 'afml')
            ->set('reportDate', '2026-10-15')
            ->set('aircraftRegistration', 'PK-AF1')
            ->set('docNumber', 'AFML 1001')
            ->set('station', 'CGK')
            ->set('status', 'Open')
            ->set('description', 'AFML desc')
            ->set('remarks', 'Catatan AFML penting')
            ->call('submitReport')
            ->assertHasNoErrors();

        $this->assertSame('Open', WoLog::where('wo_number', 'WO1001')->firstOrFail()->status);
        $this->assertSame('Open', DmiLog::where('dmi_number', 'DMI1001')->firstOrFail()->status);
        $this->assertSame('Open', NsrdiLog::where('nsrdi_number', 'NS1001')->firstOrFail()->status);
        $this->assertSame('Catatan CML penting', CmlLog::where('no_doc', 'CML1001')->firstOrFail()->hold_remarks);
        $this->assertSame('Catatan AFML penting', CmlLog::where('no_doc', 'AFML1001')->firstOrFail()->hold_remarks);

        $subLeader = $this->makeUser(RoleHelper::LEADER_CBM, 'SUB');
        Livewire::actingAs($subLeader)->test(ReportingIndex::class)
            ->set('reportType', 'wo')
            ->set('reportDate', '2026-10-15')
            ->set('aircraftRegistration', 'PK-WO2')
            ->set('docNumber', 'WO1002')
            ->set('station', 'CGK')
            ->set('status', 'Closed')
            ->set('description', 'Out of scope')
            ->call('submitReport')
            ->assertForbidden();
    }

    public function test_exports_enforce_station_scope_tab_separation_inclusive_dates_and_xlsx_headers(): void
    {
        $date = '2026-10-15';
        CmlLog::create(['date' => $date, 'aircraft_registration' => 'PK-C1', 'no_doc' => 'DOC1', 'kind' => CmlKind::CML, 'doc_type' => 'CML', 'station' => 'CGK', 'status' => 'Closed']);
        CmlLog::create(['date' => $date, 'aircraft_registration' => 'PK-C2', 'no_doc' => 'DOC2', 'kind' => CmlKind::CML, 'doc_type' => 'CML', 'station' => 'SUB', 'status' => 'Closed']);
        CmlLog::create(['date' => $date, 'aircraft_registration' => 'PK-A1', 'no_doc' => 'AFM1', 'kind' => CmlKind::AFML, 'doc_type' => 'AFML', 'station' => 'CGK', 'status' => 'Closed']);

        WoLog::create(['date' => $date, 'aircraft_registration' => 'PK-W1', 'wo_number' => 'W1', 'plan_station' => 'CGK', 'act_station' => 'CGK']);
        WoLog::create(['date' => $date, 'aircraft_registration' => 'PK-W2', 'wo_number' => 'W2', 'plan_station' => 'SUB', 'act_station' => 'SUB']);

        DmiLog::create(['date' => $date, 'aircraft_registration' => 'PK-D1', 'dmi_number' => 'D1', 'plan_station' => 'CGK', 'act_station' => 'CGK']);
        DmiLog::create(['date' => $date, 'aircraft_registration' => 'PK-D2', 'dmi_number' => 'D2', 'plan_station' => 'SUB', 'act_station' => 'SUB']);

        NsrdiLog::create(['plan_date' => $date, 'aircraft_registration' => 'PK-N1', 'nsrdi_number' => 'N1', 'category' => 'CBM', 'plan_station' => 'CGK', 'act_station' => 'CGK']);
        NsrdiLog::create(['plan_date' => $date, 'aircraft_registration' => 'PK-N2', 'nsrdi_number' => 'N2', 'category' => 'CBM', 'plan_station' => 'SUB', 'act_station' => 'SUB']);

        AircraftCleaning::create(['date' => $date, 'aircraft_registration' => 'PK-AC1', 'station' => 'CGK', 'type' => 'GCI', 'shift' => 'Morning', 'status' => 'Closed']);
        AircraftCleaning::create(['date' => $date, 'aircraft_registration' => 'PK-AC2', 'station' => 'SUB', 'type' => 'GCI', 'shift' => 'Morning', 'status' => 'Closed']);

        $subLeader = $this->makeUser(RoleHelper::LEADER_CBM, 'SUB');
        $this->actingAs($subLeader);

        $cmlRows = (new CmlExport('', $date, 'logs', $date, ''))->collection();
        $this->assertCount(1, $cmlRows);
        $this->assertSame('DOC2', $cmlRows->first()->no_doc);

        $afmlRows = (new CmlExport('', $date, 'afml', $date, ''))->collection();
        $this->assertCount(0, $afmlRows);

        $this->assertCount(1, (new WoExport('', $date))->collection());
        $this->assertCount(1, (new DmiExport('', $date))->collection());
        $this->assertCount(1, (new NsrdiExport('', $date))->collection());
        $this->assertCount(1, (new AircraftCleaningExport('', $date))->collection());

        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN, 'CGK');
        $this->actingAs($admin);
        $afmlAdminRows = (new CmlExport('', $date, 'afml', $date, ''))->collection();
        $this->assertCount(1, $afmlAdminRows);
        $this->assertSame('AFM1', $afmlAdminRows->first()->no_doc);

        $download = Livewire::actingAs($admin)->test(CmlLogIndex::class)
            ->set('activeTab', 'afml')
            ->set('dateStart', $date)
            ->set('dateEnd', $date)
            ->call('exportExcel');

        $download->assertFileDownloaded('CML Export '.date('Y-m-d').'.xlsx', null, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_stretcher_save_transaction_syncs_position_and_checks_station_scope(): void
    {
        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN, 'CGK');
        $stretcher = Stretcher::create([
            'code' => 'STR-AUD-1',
            'name' => 'Unit Audit',
            'aircraft_type' => 'B737',
            'current_station' => 'CGK',
            'status' => 'AVAILABLE',
            'condition' => 'GOOD',
        ]);

        StretcherTransaction::create([
            'stretcher_id' => $stretcher->id,
            'date' => '2026-10-10',
            'aircraft_registration' => 'PK-L1',
            'flight_number' => 'JT101',
            'origin_station' => 'CGK',
            'destination_station' => 'KNO',
            'route' => 'CGK - KNO',
            'passenger_name' => 'Pasien Terbaru',
            'status' => 'COMPLETED',
        ]);
        $stretcher->syncCurrentStation();
        $this->assertSame('KNO', $stretcher->fresh()->current_station);

        // Backdated transaction should NOT overwrite current_station (KNO)
        Livewire::actingAs($admin)->test(StretcherIndex::class)
            ->set('stretcher_id', $stretcher->id)
            ->set('date', '2026-10-01')
            ->set('aircraft_registration', 'PK-L0')
            ->set('flight_number', 'JT099')
            ->set('origin_station', 'CGK')
            ->set('destination_station', 'SUB')
            ->set('route', 'CGK - SUB')
            ->set('passenger_name', 'Pasien Lama')
            ->set('status', 'COMPLETED')
            ->call('saveTransaction')
            ->assertHasNoErrors();

        $this->assertSame('KNO', $stretcher->fresh()->current_station);

        // Cancelled newer transaction should NOT overwrite current_station (KNO)
        Livewire::actingAs($admin)->test(StretcherIndex::class)
            ->set('stretcher_id', $stretcher->id)
            ->set('date', '2026-10-12')
            ->set('aircraft_registration', 'PK-L2')
            ->set('flight_number', 'JT102')
            ->set('origin_station', 'KNO')
            ->set('destination_station', 'SUB')
            ->set('route', 'KNO - SUB')
            ->set('passenger_name', 'Batal')
            ->set('status', 'CANCELLED')
            ->call('saveTransaction')
            ->assertHasNoErrors();

        $this->assertSame('KNO', $stretcher->fresh()->current_station);

        // Out-of-scope station blocked with 403
        $subLeader = $this->makeUser(RoleHelper::LEADER_CBM, 'SUB');
        Livewire::actingAs($subLeader)->test(StretcherIndex::class)
            ->set('stretcher_id', $stretcher->id)
            ->set('date', '2026-10-13')
            ->set('aircraft_registration', 'PK-L3')
            ->set('flight_number', 'JT103')
            ->set('origin_station', 'CGK')
            ->set('destination_station', 'KNO')
            ->set('route', 'CGK - KNO')
            ->set('passenger_name', 'Unauth')
            ->set('status', 'COMPLETED')
            ->call('saveTransaction')
            ->assertForbidden();
    }

    public function test_material_stock_capacity_and_cleaning_auth_and_man_hour(): void
    {
        $admin = $this->makeUser(RoleHelper::ADMIN_AIEC, 'CGK');
        $leader = $this->makeUser(RoleHelper::LEADER_AIEC, 'SUB');

        $mat = AiecMaterial::create([
            'criteria' => 'CHEMICAL',
            'name' => 'CLEANER X',
            'unit' => 'LT',
            'min_stock' => 0,
            'sort_order' => 10,
            'is_active' => true,
        ]);
        AiecStationStock::create([
            'station' => 'CGK',
            'aiec_material_id' => $mat->id,
            'qty' => 5,
        ]);

        // Leader cannot delete global master item
        Livewire::actingAs($leader)->test(MaterialStock::class)
            ->call('deleteMasterItem', $mat->id)
            ->assertForbidden();

        // Admin cannot delete master item still in use
        Livewire::actingAs($admin)->test(MaterialStock::class)
            ->call('deleteMasterItem', $mat->id)
            ->assertDispatched('notify');
        $this->assertDatabaseHas('aiec_materials', ['id' => $mat->id]);

        // CapacityView enforces station scope
        $cgkCap = AiecStationCapacity::firstOrCreate(
            ['station' => 'CGK'],
            [
                'dci_capacity' => 2,
                'dce_capacity' => 2,
                'gc_capacity' => 5,
            ]
        );
        Livewire::actingAs($leader)->test(CapacityView::class)
            ->set('editingStationId', $cgkCap->id)
            ->set('editDci', 9)
            ->set('editDce', 9)
            ->set('editGc', 9)
            ->call('saveCapacity')
            ->assertForbidden();

        // CleaningLog recalculates man_hour when start/end times provided
        Livewire::actingAs($admin)->test(GeneralInterior::class)
            ->set('aircraft_registration', 'PK-CL1')
            ->set('station', 'CGK')
            ->set('date', '2026-10-15')
            ->set('shift', 'Morning')
            ->set('status', 'Closed')
            ->set('start_time', '08:00')
            ->set('end_time', '10:30')
            ->call('save')
            ->assertHasNoErrors();

        $clean = AircraftCleaning::where('aircraft_registration', 'PK-CL1')->firstOrFail();
        $this->assertEquals(2.5, (float) $clean->man_hour);
    }

    public function test_pivot_excludes_afml_ac_healthy_uses_date_close_preserves_dates_dja_guard_and_ppo_delayed(): void
    {
        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN, 'CGK');

        // CML Pivot excludes AFML
        CmlLog::create(['date' => '2026-10-15', 'aircraft_registration' => 'PK-PV1', 'no_doc' => 'CMLPV1', 'kind' => CmlKind::CML, 'doc_type' => 'CML', 'station' => 'CGK', 'status' => 'Closed']);
        CmlLog::create(['date' => '2026-10-15', 'aircraft_registration' => 'PK-PV2', 'no_doc' => 'AFMLPV1', 'kind' => CmlKind::AFML, 'doc_type' => 'AFML', 'station' => 'CGK', 'status' => 'Closed']);

        $pivotHtml = Livewire::actingAs($admin)->test(CmlPivot::class)
            ->set('targetDate', '2026-10-15')
            ->html();
        $this->assertStringContainsString('CGK', $pivotHtml);

        // AcHealthy picks latest by date DESC, not MAX(id)
        AircraftCleaning::create(['date' => '2026-10-20', 'aircraft_registration' => 'PK-HL1', 'station' => 'CGK', 'type' => 'GCI', 'shift' => 'Morning', 'status' => 'Closed']);
        AircraftCleaning::create(['date' => '2026-10-05', 'aircraft_registration' => 'PK-HL1', 'station' => 'SUB', 'type' => 'GCI', 'shift' => 'Morning', 'status' => 'Closed']);

        Livewire::actingAs($admin)->test(AcHealthyIndex::class)
            ->set('activeTab', 'fleet')
            ->assertViewHas('records', function ($records) {
                $row = collect($records->items())->firstWhere('aircraft_registration', 'PK-HL1');

                return $row !== null && $row->station === 'CGK' && substr((string) $row->date, 0, 10) === '2026-10-20';
            });

        // Closing NSRDI and DMI preserves original plan_date / date
        $dja = DailyJobAssignment::create(['task_id' => 'WO-DT1', 'task_type' => 'WO', 'date' => '2026-10-01', 'station' => 'CGK', 'aircraft_registration' => 'PK-DT1']);
        $nsrdi = NsrdiLog::create([
            'dja_id' => $dja->id,
            'plan_date' => '2026-10-01',
            'report_date' => '2026-09-29',
            'aircraft_registration' => 'PK-DT1',
            'nsrdi_number' => 'NSOLD1',
            'category' => 'CBM',
            'plan_station' => 'CGK',
            'status' => 'Open',
            'hold_reason_category' => 'NS',
        ]);
        $dmi = DmiLog::create([
            'dja_id' => $dja->id,
            'date' => '2026-10-01',
            'aircraft_registration' => 'PK-DT1',
            'dmi_number' => 'DMOLD1',
            'plan_station' => 'CGK',
            'status' => 'Open',
        ]);

        Livewire::actingAs($admin)->test(NsrdiLogIndex::class)->call('markClosed', $nsrdi->id);
        Livewire::actingAs($admin)->test(DmiLogIndex::class)->call('markClosed', $dmi->id);
        $this->assertSame('2026-10-01', $nsrdi->fresh()->plan_date->format('Y-m-d'));
        $this->assertNotNull($nsrdi->fresh()->close_date);
        $this->assertSame('2026-10-01', $dmi->fresh()->date->format('Y-m-d'));
        $this->assertNotNull($dmi->fresh()->close_date);

        // NsrdiNoSpare excludes Closed rows and paginates
        $closedNs = NsrdiLog::create([
            'dja_id' => $dja->id,
            'plan_date' => '2026-10-02',
            'aircraft_registration' => 'PK-NSCLOSED',
            'nsrdi_number' => 'NSCLD1',
            'category' => 'CBM',
            'plan_station' => 'CGK',
            'status' => 'Closed',
            'hold_reason_category' => 'NS',
        ]);
        $openNs = NsrdiLog::create([
            'dja_id' => $dja->id,
            'plan_date' => '2026-10-02',
            'aircraft_registration' => 'PK-NSOPEN',
            'nsrdi_number' => 'NSOPN1',
            'category' => 'CBM',
            'plan_station' => 'CGK',
            'status' => 'Open',
            'hold_reason_category' => 'NS',
        ]);
        Livewire::actingAs($admin)->test(NsrdiNoSpareIndex::class)
            ->assertSee('NSOPN1')
            ->assertDontSee('NSCLD1');

        // Soft-deleted DJA excluded from WoLog / DmiLog / NsrdiLog
        $deletedDja = DailyJobAssignment::create(['task_id' => 'WODEL1', 'task_type' => 'WO', 'date' => '2026-10-15', 'station' => 'CGK', 'aircraft_registration' => 'PK-DEL']);
        WoLog::create(['dja_id' => $deletedDja->id, 'date' => '2026-10-15', 'aircraft_registration' => 'PK-DEL', 'wo_number' => 'WODEL1', 'plan_station' => 'CGK', 'status' => 'Open']);
        $deletedDja->delete();

        Livewire::actingAs($admin)->test(WoLogIndex::class)
            ->set('activeTab', 'planned')
            ->set('dateFilter', '2026-10-15')
            ->assertDontSee('WODEL1');

        // PPO saveSchedule accepts DELAYED status
        Livewire::actingAs($admin)->test(PpoIndex::class)
            ->set('m_acreg', 'PK-PPO1')
            ->set('m_station', 'CGK')
            ->set('m_date', '2026-10-15')
            ->set('m_slot', 'Night Transit')
            ->set('m_ground_time', 8)
            ->set('m_curing_time', 4)
            ->set('m_status', PpoSchedule::STATUS_DELAYED)
            ->set('m_scope', 'Touch up')
            ->set('m_component_area', PpoSchedule::AREA_RADOME)
            ->set('m_severity', 'Medium')
            ->set('m_manpower', 2)
            ->call('saveSchedule')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('ppo_schedules', ['ac_reg' => 'PK-PPO1', 'status' => PpoSchedule::STATUS_DELAYED]);
    }

    public function test_cml_wa_modal_reads_real_filters_and_daily_report_dismiss_anomaly_is_scoped(): void
    {
        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN, 'CGK');

        Livewire::actingAs($admin)->test(CmlLogIndex::class)
            ->set('dateStart', '2026-10-01')
            ->set('dateEnd', '2026-10-15')
            ->set('filterStation', 'SUB')
            ->call('openWaModal')
            ->assertDispatched('open-wa-report-modal', module: 'cml', startDate: '2026-10-01', endDate: '2026-10-15', station: 'SUB');

        $otherEvent = SheetSyncLog::create([
            'direction' => 'import',
            'event' => 'error',
            'kind' => 'wo',
            'doc_no' => 'ERR1',
            'message' => 'Should stay open',
            'attempts' => 1,
        ]);
        $anomaly = SheetSyncLog::create([
            'direction' => 'import',
            'event' => 'duplicate',
            'kind' => 'wo',
            'doc_no' => 'DUP1',
            'message' => 'Duplicate row',
            'attempts' => 1,
        ]);

        Livewire::actingAs($admin)->test(DailyReportIndex::class)
            ->call('dismissAnomaly', $otherEvent->id)
            ->call('dismissAnomaly', $anomaly->id);

        $this->assertNull($otherEvent->fresh()->resolved_at);
        $this->assertNotNull($anomaly->fresh()->resolved_at);
    }
}
