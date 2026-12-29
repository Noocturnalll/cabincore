<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\AircraftCleaning\MaterialStock;
use App\Livewire\Modules\Attendance\Index as AttendanceIndex;
use App\Livewire\Modules\Lgt\Index as LgtIndex;
use App\Livewire\Reports\DocumentAccuracy as DocumentAccuracyReport;
use App\Livewire\Reports\Executive as ExecutiveReport;
use App\Livewire\Reports\KpiDashboard;
use App\Livewire\Reports\Lgt as LgtReport;
use App\Livewire\Reports\Manpower as ManpowerReport;
use App\Livewire\Reports\NsrdiPivot;
use App\Livewire\Roles\Index as RolesIndex;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\CbmStation;
use App\Models\DocumentAccuracy;
use App\Models\LgtRecord;
use App\Models\Position;
use App\Models\RosterEntry;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\Auth\StationScopeService;
use App\Support\DashboardScope;
use Database\Seeders\AirportSeeder;
use Database\Seeders\CbmStationSeeder;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleAndUserStationScopeTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RegistryPermissionSeeder::class);
        $this->seed(AirportSeeder::class);
        $this->seed(CbmStationSeeder::class);
        ModulePermissionService::ensurePermissionsRegistered(true);

        StationScopeService::flushCache();
        DashboardScope::flushCache();
        RbacTierService::flushCache();

        $this->superAdmin = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
            'station' => 'CGK',
        ]);
        $this->superAdmin->assignRole(RoleHelper::SUPER_ADMIN);
    }

    private function makeUser(string|array|Role $roles, array $attrs = []): User
    {
        $user = User::factory()->create(array_merge([
            'status' => 'active',
            'is_default_password' => false,
            'station' => 'CGK',
        ], $attrs));
        $user->assignRole($roles);

        return $user->fresh('roles');
    }

    public function test_admin_all_role_is_not_seeded(): void
    {
        $this->assertFalse(Role::where('name', 'Admin All')->exists());
    }

    public function test_admin_cgk_defaults_to_cgk_and_switching_role_to_all_stations_unlocks_every_module(): void
    {
        $adminCgk = $this->makeUser(RoleHelper::ADMIN_CGK, ['station' => 'CGK']);
        $today = now()->toDateString();

        LgtRecord::create([
            'work_date' => $today,
            'station' => 'CGK',
            'aircraft_registration' => 'PK-CGK1',
            'sta_time' => '06:00',
            'std_time' => '14:00',
        ]);
        LgtRecord::create([
            'work_date' => $today,
            'station' => 'SUB',
            'aircraft_registration' => 'PK-SUB1',
            'sta_time' => '06:00',
            'std_time' => '14:00',
        ]);

        DocumentAccuracy::create([
            'work_date' => $today,
            'station' => 'CGK',
            'cml_reported' => 2,
            'nsrdi_reported' => 1,
            'cml_missed' => 0,
            'nsrdi_missed' => 0,
        ]);
        DocumentAccuracy::create([
            'work_date' => $today,
            'station' => 'SUB',
            'cml_reported' => 4,
            'nsrdi_reported' => 1,
            'cml_missed' => 1,
            'nsrdi_missed' => 0,
        ]);

        RosterEntry::create([
            'work_date' => $today,
            'station' => 'CGK',
            'employee_id' => 'EMP-CGK',
            'employee_name' => 'Teknisi CGK',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);
        RosterEntry::create([
            'work_date' => $today,
            'station' => 'SUB',
            'employee_id' => 'EMP-SUB',
            'employee_name' => 'Teknisi SUB',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        WoLog::create([
            'wo_number' => 'WO-CGK-10',
            'aircraft_registration' => 'PK-WC1',
            'act_station' => 'CGK',
            'date' => $today,
            'status' => 'Closed',
            'is_submitted' => true,
        ]);
        WoLog::create([
            'wo_number' => 'WO-SUB-20',
            'aircraft_registration' => 'PK-WS2',
            'act_station' => 'SUB',
            'date' => $today,
            'status' => 'Closed',
            'is_submitted' => true,
        ]);

        // 1. Default Admin CGK remains strictly scoped to CGK (backward compatibility)
        $this->assertSame(['CGK'], DashboardScope::for($adminCgk)->stations);
        $this->assertSame(['CGK'], CbmStation::stationsForUser($adminCgk));
        $this->assertSame(['CGK'], CbmStation::operationalStationsForUser($adminCgk));
        $this->assertSame(['CGK'], CbmStation::hrStationsForUser($adminCgk));

        // 2. Super Admin flips Admin CGK role to 'all' stations via /roles edit modal
        $role = Role::findByName(RoleHelper::ADMIN_CGK);
        Livewire::actingAs($this->superAdmin)
            ->test(RolesIndex::class)
            ->call('editRole', $role->id)
            ->set('roleStaScopeMode', StationScopeService::MODE_ALL)
            ->call('saveRole')
            ->assertHasNoErrors();

        $refreshed = $adminCgk->fresh('roles');
        StationScopeService::flushCache();
        DashboardScope::flushCache();

        $this->assertNull(DashboardScope::for($refreshed)->stations);
        $this->assertNull(CbmStation::stationsForUser($refreshed));
        $this->assertNull(CbmStation::operationalStationsForUser($refreshed));
        $this->assertNull(CbmStation::hrStationsForUser($refreshed));

        // Modules immediately reflect All Stations
        Livewire::actingAs($refreshed)
            ->test(LgtIndex::class)
            ->set('date', $today)
            ->assertSee('PK-CGK1')
            ->assertSee('PK-SUB1');

        Livewire::actingAs($refreshed)
            ->test(LgtReport::class)
            ->set('kind', 'day')
            ->set('date', $today)
            ->assertSee('CGK')
            ->assertSee('SUB');

        Livewire::actingAs($refreshed)
            ->test(DocumentAccuracyReport::class)
            ->set('kind', 'day')
            ->set('date', $today)
            ->assertSee('CGK')
            ->assertSee('SUB');

        Livewire::actingAs($refreshed)
            ->test(ManpowerReport::class)
            ->set('date', $today)
            ->assertSee('CGK')
            ->assertSee('SUB');

        Livewire::actingAs($refreshed)
            ->test(ExecutiveReport::class)
            ->set('startDate', $today)
            ->set('endDate', $today)
            ->assertSee('PK-WC1')
            ->assertSee('PK-WS2');

        Livewire::actingAs($refreshed)
            ->test(KpiDashboard::class)
            ->assertViewHas('seesAll', true)
            ->assertViewHas('canPickStation', true)
            ->assertViewHas('lockedStation', null);

        Livewire::actingAs($refreshed)
            ->test(NsrdiPivot::class)
            ->assertViewHas('isGeneral', true);

        Livewire::actingAs($refreshed)
            ->test(AttendanceIndex::class)
            ->assertOk();

        Livewire::actingAs($refreshed)
            ->test(MaterialStock::class)
            ->assertViewHas('canCompareAllStations', true);
    }

    public function test_view_all_with_work_assigned_sta_allows_monitoring_all_and_restricts_writes_to_cgk(): void
    {
        $pos = Position::create(['name' => 'Administrator', 'status' => 'Aktif']);
        $friend = $this->makeUser(RoleHelper::ADMIN_CGK, [
            'station' => 'CGK',
            'position_id' => $pos->id,
        ]);
        $today = now()->toDateString();

        $lgtCgk = LgtRecord::create([
            'work_date' => $today,
            'station' => 'CGK',
            'aircraft_registration' => 'PK-LCGK',
            'sta_time' => '06:00',
            'std_time' => '14:00',
            'cbm_action' => 'Clean galley',
            'cbm_status' => 'OPEN',
        ]);
        $lgtSub = LgtRecord::create([
            'work_date' => $today,
            'station' => 'SUB',
            'aircraft_registration' => 'PK-LSUB',
            'sta_time' => '06:00',
            'std_time' => '14:00',
            'cbm_action' => 'Clean cabin',
            'cbm_status' => 'OPEN',
        ]);

        // Set user-level override: View ALL stations, Work ONLY assigned station (CGK)
        Livewire::actingAs($this->superAdmin)
            ->test(UsersIndex::class)
            ->call('edit', $friend->id)
            ->set('sta_scope_mode', StationScopeService::MODE_ALL)
            ->set('work_sta_scope_mode', StationScopeService::MODE_ASSIGNED_STA)
            ->call('update')
            ->assertHasNoErrors()
            ->assertSee('Lihat: Semua Station')
            ->assertSee('Kerja: CGK');

        $friend = $friend->fresh('roles');
        StationScopeService::flushCache();
        DashboardScope::flushCache();
        RbacTierService::flushCache();

        $this->assertSame('CGK', $friend->station);
        $this->assertNull(DashboardScope::for($friend)->stations);
        $this->assertNull(CbmStation::operationalStationsForUser($friend));
        $this->assertSame(['CGK'], CbmStation::writableStationsForUser($friend));
        $this->assertTrue(CbmStation::canWriteStation($friend, 'CGK'));
        $this->assertFalse(CbmStation::canWriteStation($friend, 'SUB'));
        $this->assertFalse(RbacTierService::isViewOnly($friend));

        // Can VIEW both CGK and SUB in LGT
        Livewire::actingAs($friend)
            ->test(LgtIndex::class)
            ->set('date', $today)
            ->assertSee('PK-LCGK')
            ->assertSee('PK-LSUB');

        // Can WRITE (close) CGK record
        Livewire::actingAs($friend)
            ->test(LgtIndex::class)
            ->call('markTeamClosed', $lgtCgk->id, 'cbm')
            ->assertOk();
        $this->assertSame('CLOSED', $lgtCgk->fresh()->cbm_status);

        // Cannot WRITE (close) SUB record -> 403
        Livewire::actingAs($friend)
            ->test(LgtIndex::class)
            ->call('markTeamClosed', $lgtSub->id, 'cbm')
            ->assertForbidden();
        $this->assertSame('OPEN', $lgtSub->fresh()->cbm_status);
    }

    public function test_work_scope_read_only_allows_viewing_all_and_blocks_all_writes(): void
    {
        $role = Role::findByName(RoleHelper::ADMIN_CGK);
        Livewire::actingAs($this->superAdmin)
            ->test(RolesIndex::class)
            ->call('editRole', $role->id)
            ->set('roleStaScopeMode', StationScopeService::MODE_ALL)
            ->set('roleWorkStaScopeMode', StationScopeService::MODE_READ_ONLY)
            ->call('saveRole')
            ->assertHasNoErrors()
            ->assertSee('Kerja: Read-Only');

        $viewer = $this->makeUser(RoleHelper::ADMIN_CGK, ['station' => 'CGK']);
        StationScopeService::flushCache();
        DashboardScope::flushCache();
        RbacTierService::flushCache();

        $this->assertNull(DashboardScope::for($viewer)->stations);
        $this->assertSame([], CbmStation::writableStationsForUser($viewer));
        $this->assertTrue(RbacTierService::isViewOnly($viewer));
        $this->assertFalse(CbmStation::canWriteStation($viewer, 'CGK'));

        $lgtCgk = LgtRecord::create([
            'work_date' => now()->toDateString(),
            'station' => 'CGK',
            'aircraft_registration' => 'PK-RO1',
            'sta_time' => '06:00',
            'std_time' => '14:00',
            'cbm_action' => 'Clean galley',
            'cbm_status' => 'OPEN',
        ]);

        Livewire::actingAs($viewer)
            ->test(LgtIndex::class)
            ->call('markTeamClosed', $lgtCgk->id, 'cbm')
            ->assertForbidden();
    }

    public function test_custom_role_with_custom_stas_enforces_exact_boundaries(): void
    {
        $today = now()->toDateString();

        WoLog::create([
            'wo_number' => 'WO-C1',
            'aircraft_registration' => 'PK-C1',
            'act_station' => 'CGK',
            'date' => $today,
            'status' => 'Closed',
            'is_submitted' => true,
        ]);
        WoLog::create([
            'wo_number' => 'WO-S1',
            'aircraft_registration' => 'PK-S1',
            'act_station' => 'SUB',
            'date' => $today,
            'status' => 'Closed',
            'is_submitted' => true,
        ]);
        WoLog::create([
            'wo_number' => 'WO-K1',
            'aircraft_registration' => 'PK-K1',
            'act_station' => 'KNO',
            'date' => $today,
            'status' => 'Closed',
            'is_submitted' => true,
        ]);

        Livewire::actingAs($this->superAdmin)
            ->test(RolesIndex::class)
            ->call('createRole')
            ->set('roleName', 'Regional Ops Admin')
            ->set('roleStaScopeMode', StationScopeService::MODE_CUSTOM_STAS)
            ->set('roleAllowedStations', ['CGK', 'SUB'])
            ->set('roleWorkStaScopeMode', StationScopeService::MODE_CUSTOM_STAS)
            ->set('roleWorkAllowedStations', ['CGK'])
            ->call('saveRole')
            ->assertHasNoErrors();

        $customRole = Role::findByName('Regional Ops Admin');
        Livewire::actingAs($this->superAdmin)
            ->test(RolesIndex::class)
            ->call('openPermissionsMatrix', $customRole->id)
            ->call('setModuleAccess', 'report_executive', 'read')
            ->call('savePermissions')
            ->assertHasNoErrors();

        $regionalUser = $this->makeUser($customRole->fresh(), ['station' => 'CGK']);
        StationScopeService::flushCache();
        DashboardScope::flushCache();

        $this->assertSame(['CGK', 'SUB'], DashboardScope::for($regionalUser)->stations);
        $this->assertSame(['CGK', 'SUB'], CbmStation::operationalStationsForUser($regionalUser));
        $this->assertSame(['CGK'], CbmStation::writableStationsForUser($regionalUser));
        $this->assertTrue(CbmStation::canWriteStation($regionalUser, 'CGK'));
        $this->assertFalse(CbmStation::canWriteStation($regionalUser, 'SUB'));

        Livewire::actingAs($regionalUser)
            ->test(ExecutiveReport::class)
            ->set('startDate', $today)
            ->set('endDate', $today)
            ->assertSee('PK-C1')
            ->assertSee('PK-S1')
            ->assertDontSee('PK-K1');
    }

    public function test_built_in_national_admin_roles_and_unbound_pic_with_cgk_station_are_not_locked_to_cgk(): void
    {
        foreach ([
            RoleHelper::ADMIN_AIEC,
            RoleHelper::ADMIN_HC,
            RoleHelper::ADMIN_ICT,
            RoleHelper::ADMIN_DOCUMENT,
            RoleHelper::DEPUTY,
            RoleHelper::PIC_CBM,
        ] as $roleName) {
            $user = $this->makeUser($roleName, ['station' => 'CGK', 'korhub' => null]);
            StationScopeService::flushCache();
            DashboardScope::flushCache();

            $this->assertNull(DashboardScope::for($user)->stations, "{$roleName} DashboardScope should be null");
            $this->assertNull(CbmStation::stationsForUser($user), "{$roleName} stationsForUser should be null");
            $this->assertNull(CbmStation::operationalStationsForUser($user), "{$roleName} operationalStationsForUser should be null");

            if ($roleName !== RoleHelper::PIC_CBM) {
                $this->assertNull(CbmStation::hrStationsForUser($user), "{$roleName} hrStationsForUser should be null");
            }
        }
    }

    public function test_changing_view_and_work_scope_only_in_roles_matrix_preserves_legacy_permissions(): void
    {
        $role = Role::findByName(RoleHelper::ADMIN_CGK);
        $this->assertFalse($role->hasPermissionTo('rbac.granular'));
        $originalCount = $role->permissions()->count();

        Livewire::actingAs($this->superAdmin)
            ->test(RolesIndex::class)
            ->call('openPermissionsMatrix', $role->id)
            ->set('matrixStaScopeMode', StationScopeService::MODE_ALL)
            ->set('matrixWorkStaScopeMode', StationScopeService::MODE_ASSIGNED_STA)
            ->call('savePermissions')
            ->assertHasNoErrors();

        $freshRole = $role->fresh('permissions');
        $this->assertSame(StationScopeService::MODE_ALL, $freshRole->sta_scope_mode);
        $this->assertSame(StationScopeService::MODE_ASSIGNED_STA, $freshRole->work_sta_scope_mode);
        $this->assertFalse($freshRole->hasPermissionTo('rbac.granular'));
        $this->assertSame($originalCount, $freshRole->permissions->count());
    }

    public function test_selecting_cgk_station_in_users_form_does_not_auto_fill_korhub_for_admin_roles(): void
    {
        Livewire::actingAs($this->superAdmin)
            ->test(UsersIndex::class)
            ->call('create')
            ->set('selectedRoles', [RoleHelper::ADMIN_CGK])
            ->set('korhub', '')
            ->set('station', 'CGK')
            ->assertSet('korhub', '');

        Livewire::actingAs($this->superAdmin)
            ->test(UsersIndex::class)
            ->call('create')
            ->set('selectedRoles', [RoleHelper::LEADER_AIEC])
            ->set('korhub', '')
            ->set('station', 'CGK')
            ->assertSet('korhub', RoleHelper::KORHUB_1);
    }
}
