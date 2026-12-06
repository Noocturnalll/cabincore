<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Dashboard;
use App\Livewire\Modules\AcHealthy\Index as AcHealthyIndex;
use App\Livewire\Modules\CmlLog\Index as CmlLogIndex;
use App\Livewire\Modules\DjaNsrdiR00\Index as DjaR00Index;
use App\Livewire\Modules\Fumigation\Index as FumigationIndex;
use App\Livewire\Modules\Hr\Employees as HrEmployees;
use App\Livewire\Modules\Roster\Index as RosterIndex;
use App\Livewire\Modules\TransitCheck\Index as TransitCheckIndex;
use App\Livewire\Modules\WoLog\Index as WoLogIndex;
use App\Livewire\Reports\Executive as ExecutiveReport;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\AircraftCleaning;
use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\Division;
use App\Models\DjaNsrdiR00;
use App\Models\Employee;
use App\Models\FumigationWo;
use App\Models\Position;
use App\Models\RosterEntry;
use App\Models\ToolEquipment;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Roster\RosterManpowerService;
use App\Services\Roster\RosterScheduleRequestService;
use App\Support\DashboardScope;
use Database\Seeders\AirportSeeder;
use Database\Seeders\CbmStationSeeder;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Tests\TestCase;

class KorhubScopeAndAlertsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RegistryPermissionSeeder::class);
        $this->seed(AirportSeeder::class);
        $this->seed(CbmStationSeeder::class);
    }

    public function test_korhub_user_only_sees_their_own_korhub_stations_on_dashboard(): void
    {
        $korhub2 = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $korhub2->assignRole(RoleHelper::KORHUB_2);

        $scope = DashboardScope::for($korhub2);

        $this->assertSame(['KNO', 'BTH', 'PLM', 'PDG', 'PKU'], $scope->stations);

        Livewire::actingAs($korhub2)
            ->test(Dashboard::class)
            ->assertOk()
            ->assertSee('KORHUB 2')
            ->assertSee('KNO, BTH, PLM, PDG, PKU')
            ->assertDontSee('General (All Stations)');
    }

    public function test_general_user_sees_general_all_stations_and_can_filter_by_korhub(): void
    {
        $pembina = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $pembina->assignRole(RoleHelper::PEMBINA);

        $scope = DashboardScope::for($pembina);
        $this->assertNull($scope->stations);

        Livewire::actingAs($pembina)
            ->test(Dashboard::class)
            ->assertOk()
            ->assertSee('General (All Stations)')
            ->assertSee('KORHUB 1 (CGK, HLP, CBN)')
            ->assertSee('KORHUB A/C PAINTING (CGK, SUB, KNO, UPG)')
            ->set('selectedArea', RoleHelper::KORHUB_3)
            ->assertSee('SUB, SRG, SOC, YIA, PNK');
    }

    public function test_dual_role_korhub_and_development_keeps_korhub_station_scope_and_central_development_approval(): void
    {
        $admin = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);
        $pos = Position::create(['name' => 'Coordinator', 'status' => 'Aktif']);

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('create')
            ->set('nik', '99001122')
            ->set('name', 'Dual Role Lead')
            ->set('email', 'dual@bat.local')
            ->set('position_id', $pos->id)
            ->set('selectedRoles', [RoleHelper::KORHUB_1, RoleHelper::PIC_CBM_DEVELOPMENT])
            ->call('store')
            ->assertHasNoErrors();

        $dualUser = User::where('nik', '99001122')->firstOrFail();

        $this->assertTrue($dualUser->hasRole(RoleHelper::KORHUB_1));
        $this->assertTrue($dualUser->hasRole(RoleHelper::PIC_CBM_DEVELOPMENT));
        // Centralized Development & General approver permission
        $this->assertTrue($dualUser->can('workforce.approve'));
        // Operational dashboard scope remains scoped to KORHUB 1 stations only
        $this->assertSame(['CGK', 'HLP', 'CBN'], DashboardScope::for($dualUser)->stations);
        $this->assertSame(['CGK', 'HLP', 'CBN'], CbmStation::stationsForUser($dualUser));

        // Regular Korhub / PIC CBM cannot approve Development requests (only request)
        $plainKorhub = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $plainKorhub->assignRole(RoleHelper::KORHUB_2);
        $this->assertTrue($plainKorhub->can('workforce.request'));
        $this->assertFalse($plainKorhub->can('workforce.approve'));
    }

    public function test_tools_notify_alerts_command_notifies_central_and_matching_korhub_only(): void
    {
        $pembina = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $pembina->assignRole(RoleHelper::PEMBINA);

        $korhub3 = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $korhub3->assignRole(RoleHelper::KORHUB_3);

        $korhub5 = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $korhub5->assignRole(RoleHelper::KORHUB_5);

        $sub = Airport::where('kode', 'SUB')->firstOrFail(); // Belongs to KORHUB 3

        ToolEquipment::create([
            'nama' => 'Torque Wrench SUB',
            'serial_number' => 'TW-SUB-99',
            'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
            'item_kind' => ToolEquipment::KIND_TOOLS,
            'division' => 'CBM',
            'category' => 'Calibration',
            'stok' => 1,
            'min_stock' => 3,
            'airport_id' => $sub->id,
            'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
            'calibration_expiry' => today()->addDays(15),
        ]);

        Artisan::call('tools:notify-alerts', ['--force' => true]);

        // Central (Pembina) and KORHUB 3 (SUB) receive alerts; KORHUB 5 (UPG/BPN/MDC/AMQ) does not
        $this->assertSame(1, $pembina->fresh()->notifications()->count());
        $this->assertSame(1, $korhub3->fresh()->notifications()->count());
        $this->assertSame(0, $korhub5->fresh()->notifications()->count());
    }

    public function test_korhub_and_pembina_roles_can_access_protected_routes_without_403(): void
    {
        $korhub2 = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $korhub2->assignRole(RoleHelper::KORHUB_2);

        $this->actingAs($korhub2)->get('/tools/equipment')->assertOk();
        $this->actingAs($korhub2)->get('/verification/queue')->assertOk();
        $this->actingAs($korhub2)->get('/reports/executive')->assertOk();
        $this->actingAs($korhub2)->get('/aircraft/history')->assertOk();
        $this->actingAs($korhub2)->get('/kpi')->assertOk()->assertSee('KORHUB 2');
        $this->actingAs($korhub2)->get('/reports/nsrdi-pivot')->assertOk()->assertSee('KORHUB 2');
        $this->actingAs($korhub2)->get('/modules/cml/pivot')->assertOk();

        $pembina = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $pembina->assignRole(RoleHelper::PEMBINA);

        $this->actingAs($pembina)->get('/master/cbm-stations')->assertOk();
        $this->actingAs($pembina)->get('/audit')->assertOk();
        $this->actingAs($pembina)->get('/kpi')->assertOk()->assertSee('General (All Korhubs)');
    }

    public function test_workforce_multi_station_korhub_directory_and_available_stations(): void
    {
        Employee::create(['nik' => 'EMP-KNO', 'name' => 'Teknisi Medan', 'station' => 'KNO', 'status' => 'Aktif']);
        Employee::create(['nik' => 'EMP-BTH', 'name' => 'Teknisi Batam', 'station' => 'BTH', 'status' => 'Aktif']);
        Employee::create(['nik' => 'EMP-SUB', 'name' => 'Teknisi Surabaya', 'station' => 'SUB', 'status' => 'Aktif']);

        $manpower = app(RosterManpowerService::class);
        $requestSvc = app(RosterScheduleRequestService::class);

        $this->assertSame(['BTH', 'KNO', 'PDG', 'PKU', 'PLM'], $manpower->availableStations(RoleHelper::KORHUB_STATIONS[RoleHelper::KORHUB_2]));

        $dir = $requestSvc->employeeDirectory(RoleHelper::KORHUB_STATIONS[RoleHelper::KORHUB_2]);
        $niks = array_column($dir, 'nik');
        $this->assertContains('EMP-KNO', $niks);
        $this->assertContains('EMP-BTH', $niks);
        $this->assertNotContains('EMP-SUB', $niks);
    }

    public function test_korhub_operational_log_modules_only_show_own_korhub_stations(): void
    {
        $korhub2 = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $korhub2->assignRole(RoleHelper::KORHUB_2); // KNO, BTH, PLM, PDG, PKU

        $today = now()->toDateString();

        // WO Logs (Unplanned)
        WoLog::create([
            'wo_number' => 'WO-KNO-001',
            'aircraft_registration' => 'PK-KNO',
            'act_station' => 'KNO',
            'date' => $today,
            'status' => 'Open',
            'is_submitted' => true,
        ]);
        WoLog::create([
            'wo_number' => 'WO-SUB-999',
            'aircraft_registration' => 'PK-SUB',
            'act_station' => 'SUB',
            'date' => $today,
            'status' => 'Open',
            'is_submitted' => true,
        ]);

        Livewire::actingAs($korhub2)
            ->test(WoLogIndex::class)
            ->set('activeTab', 'unplanned')
            ->set('dateFilter', $today)
            ->assertSee('WO-KNO-001')
            ->assertDontSee('WO-SUB-999');

        // CML Logs
        $cmlDate = now()->subDay()->toDateString();
        CmlLog::create([
            'date' => $cmlDate,
            'station' => 'BTH',
            'aircraft_registration' => 'PK-BTH',
            'no_doc' => 'CML-BTH-01',
            'kind' => 'CML',
            'status' => 'Closed',
        ]);
        CmlLog::create([
            'date' => $cmlDate,
            'station' => 'CGK',
            'aircraft_registration' => 'PK-CGK',
            'no_doc' => 'CML-CGK-99',
            'kind' => 'CML',
            'status' => 'Closed',
        ]);

        Livewire::actingAs($korhub2)
            ->test(CmlLogIndex::class)
            ->assertSee('CML-BTH-01')
            ->assertDontSee('CML-CGK-99');

        // Transit Check (from real Daily Report CBM)
        CmlLog::create([
            'aircraft_registration' => 'PK-PLM',
            'station' => 'PLM',
            'date' => $today,
            'no_doc' => 'TC-PLM-10',
            'task_type' => 'TRANSIT CHECK',
            'description' => 'PERFORMED TRANSIT CHECK PLM',
            'status' => 'Closed',
        ]);
        CmlLog::create([
            'aircraft_registration' => 'PK-UPG',
            'station' => 'UPG',
            'date' => $today,
            'no_doc' => 'TC-UPG-99',
            'task_type' => 'TRANSIT CHECK',
            'description' => 'PERFORMED TRANSIT CHECK UPG',
            'status' => 'Closed',
        ]);

        Livewire::actingAs($korhub2)
            ->test(TransitCheckIndex::class)
            ->assertSee('TC-PLM-10')
            ->assertDontSee('TC-UPG-99');

        // Fumigation
        FumigationWo::create([
            'wo_number' => 'FUM-PDG-01',
            'aircraft_registration' => 'PK-PDG',
            'date' => $today,
            'station' => 'PDG',
            'status' => 'Closed',
        ]);
        FumigationWo::create([
            'wo_number' => 'FUM-DPS-99',
            'aircraft_registration' => 'PK-DPS',
            'date' => $today,
            'station' => 'DPS',
            'status' => 'Closed',
        ]);

        Livewire::actingAs($korhub2)
            ->test(FumigationIndex::class)
            ->assertSee('FUM-PDG-01')
            ->assertDontSee('FUM-DPS-99');

        // DJA NSRDI R00
        DjaNsrdiR00::create([
            'nsrdi_number' => 'R00-PKU-01',
            'aircraft_registration' => 'PK-PKU',
            'aoc' => 'JT',
            'plan_station' => 'PKU',
            'plan_date' => $today,
            'readiness_status' => DjaNsrdiR00::STATUS_PENDING,
        ]);
        DjaNsrdiR00::create([
            'nsrdi_number' => 'R00-CGK-99',
            'aircraft_registration' => 'PK-CGK',
            'aoc' => 'JT',
            'plan_station' => 'CGK',
            'plan_date' => $today,
            'readiness_status' => DjaNsrdiR00::STATUS_PENDING,
        ]);

        Livewire::actingAs($korhub2)
            ->test(DjaR00Index::class)
            ->set('planDate', $today)
            ->assertSee('R00-PKU-01')
            ->assertDontSee('R00-CGK-99');

        // AC Healthy
        AircraftCleaning::create([
            'date' => $today,
            'shift' => 'PAGI',
            'station' => 'KNO',
            'aircraft_registration' => 'PK-KNO-CLN',
            'type' => 'DCI',
            'status' => 'Closed',
            'operator' => 'JT',
        ]);
        AircraftCleaning::create([
            'date' => $today,
            'shift' => 'PAGI',
            'station' => 'SUB',
            'aircraft_registration' => 'PK-SUB-CLN',
            'type' => 'DCI',
            'status' => 'Closed',
            'operator' => 'JT',
        ]);

        Livewire::actingAs($korhub2)
            ->test(AcHealthyIndex::class)
            ->assertSee('PK-KNO-CLN')
            ->assertDontSee('PK-SUB-CLN');
    }

    public function test_korhub_executive_report_and_pdf_enforce_station_boundary_against_tampering(): void
    {
        $korhub2 = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $korhub2->assignRole(RoleHelper::KORHUB_2);

        $pembina = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $pembina->assignRole(RoleHelper::PEMBINA);

        $today = now()->toDateString();

        WoLog::create([
            'wo_number' => 'WO-EXEC-KNO',
            'aircraft_registration' => 'PK-EXK',
            'act_station' => 'KNO',
            'date' => $today,
            'status' => 'Closed',
            'is_submitted' => true,
        ]);
        WoLog::create([
            'wo_number' => 'WO-EXEC-CGK',
            'aircraft_registration' => 'PK-EXC',
            'act_station' => 'CGK',
            'date' => $today,
            'status' => 'Closed',
            'is_submitted' => true,
        ]);

        // KORHUB 2 trying to tamper station='CGK' is forced back to KORHUB 2 stations only
        Livewire::actingAs($korhub2)
            ->test(ExecutiveReport::class)
            ->set('startDate', $today)
            ->set('endDate', $today)
            ->set('station', 'CGK')
            ->assertSet('station', '')
            ->assertSee('Scope: KORHUB 2')
            ->assertSee('PK-EXK')
            ->assertDontSee('PK-EXC');

        // PDF export with tampered ?sta=CGK must still only contain KORHUB 2 data
        $this->actingAs($korhub2)
            ->get(route('reports.executive.pdf', ['from' => $today, 'to' => $today, 'sta' => 'CGK']))
            ->assertOk()
            ->assertSee('KORHUB-2')
            ->assertSee('KNO')
            ->assertSee('Closed: <strong>1</strong> / 1 Total', false)
            ->assertDontSee('<td class="font-bold">CGK</td>', false);

        // General user (Pembina) sees both CGK and KNO, and can filter by Korhub
        Livewire::actingAs($pembina)
            ->test(ExecutiveReport::class)
            ->set('startDate', $today)
            ->set('endDate', $today)
            ->assertSee('PK-EXK')
            ->assertSee('PK-EXC')
            ->set('korhub', RoleHelper::KORHUB_2)
            ->assertSee('PK-EXK')
            ->assertDontSee('PK-EXC');
    }

    public function test_korhub_employee_database_and_roster_enforce_multi_station_boundary_while_dual_role_development_sees_all(): void
    {
        $div = Division::create(['name' => 'Cabin Maintenance', 'status' => 'Aktif']);

        $korhub2 = User::factory()->create(['status' => 'active', 'is_default_password' => false, 'station' => null]);
        $korhub2->assignRole(RoleHelper::KORHUB_2); // plain Korhub, no hr.view_all, no users.station

        $dualLead = User::factory()->create(['status' => 'active', 'is_default_password' => false, 'station' => null]);
        $dualLead->assignRole([RoleHelper::KORHUB_1, RoleHelper::PIC_CBM_DEVELOPMENT]);

        Employee::create(['nik' => 'KH2-KNO', 'name' => 'Ahmad KNO', 'station' => 'KNO', 'division_id' => $div->id, 'status' => 'Aktif']);
        Employee::create(['nik' => 'KH2-BTH', 'name' => 'Budi BTH', 'station' => 'BTH', 'division_id' => $div->id, 'status' => 'Aktif']);
        Employee::create(['nik' => 'KH3-SUB', 'name' => 'Citra SUB', 'station' => 'SUB', 'division_id' => $div->id, 'status' => 'Aktif']);

        // Plain KORHUB 2 sees KNO + BTH only (even with users.station = null), never SUB
        Livewire::actingAs($korhub2)
            ->test(HrEmployees::class)
            ->assertSee('Ahmad KNO')
            ->assertSee('Budi BTH')
            ->assertDontSee('Citra SUB');

        // Dual-role KORHUB 1 + PIC CBM Development & General sees ALL stations in Employee Database
        Livewire::actingAs($dualLead)
            ->test(HrEmployees::class)
            ->assertSee('Ahmad KNO')
            ->assertSee('Budi BTH')
            ->assertSee('Citra SUB');

        // Roster entries across stations
        $today = now()->toDateString();
        RosterEntry::create([
            'work_date' => $today,
            'station' => 'KNO',
            'employee_id' => 'KH2-KNO',
            'employee_name' => 'Ahmad KNO',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);
        RosterEntry::create([
            'work_date' => $today,
            'station' => 'BTH',
            'employee_id' => 'KH2-BTH',
            'employee_name' => 'Budi BTH',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);
        RosterEntry::create([
            'work_date' => $today,
            'station' => 'SUB',
            'employee_id' => 'KH3-SUB',
            'employee_name' => 'Citra SUB',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        // Plain KORHUB 2 on Roster sees KNO + BTH only, even when attempting ?sta=SUB
        Livewire::actingAs($korhub2)
            ->test(RosterIndex::class)
            ->set('date', $today)
            ->set('tab', 'daily')
            ->set('station', 'SUB')
            ->assertSee('Ahmad KNO')
            ->assertSee('Budi BTH')
            ->assertDontSee('Citra SUB');

        // Dual-role Development Lead on Roster sees ALL stations
        Livewire::actingAs($dualLead)
            ->test(RosterIndex::class)
            ->set('date', $today)
            ->set('tab', 'daily')
            ->assertSee('Ahmad KNO')
            ->assertSee('Budi BTH')
            ->assertSee('Citra SUB');
    }
}
