<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\SelfAudit as SelfAuditComponent;
use App\Models\CbmStation;
use App\Models\SelfAudit;
use App\Models\User;
use App\Services\Inspection\SelfAuditStationMonitorService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SelfAuditStationMonitorTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(string $role, array $attributes = []): User
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create(array_merge([
            'is_default_password' => false,
            'status' => 'active',
        ], $attributes));
        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    private function seedStations(): void
    {
        CbmStation::create([
            'station_code' => 'CGK',
            'station_name' => 'Soekarno-Hatta',
            'area' => RoleHelper::KORHUB_1,
            'has_cbm' => true,
            'has_aiec' => true,
            'is_painting_hub' => true,
            'status' => 'Aktif',
        ]);
        CbmStation::create([
            'station_code' => 'SUB',
            'station_name' => 'Juanda',
            'area' => RoleHelper::KORHUB_2,
            'has_cbm' => true,
            'has_aiec' => false,
            'is_painting_hub' => false,
            'status' => 'Aktif',
        ]);
        CbmStation::create([
            'station_code' => 'BTH',
            'station_name' => 'Hang Nadim',
            'area' => RoleHelper::KORHUB_3,
            'has_cbm' => true,
            'has_aiec' => true,
            'is_painting_hub' => false,
            'status' => 'Aktif',
        ]);
    }

    private function createAudit(string $noRec, string $station, string $date, string $division = 'CBM', string $type = 'aircraft', int $findings = 0): SelfAudit
    {
        return SelfAudit::create([
            'no_rec' => $noRec,
            'audit_type' => $type,
            'schedule_type' => $division,
            'plan_date' => $date,
            'provider' => $type === 'room' ? 'ROOM' : 'JT',
            'ac_reg' => $type === 'aircraft' ? 'PK-TST' : null,
            'room_name' => $type === 'room' ? 'Cabin Store' : null,
            'station' => $station,
            'inspector_name' => 'Inspector Test',
            'total_published_findings' => $findings,
            'status' => $findings > 0 ? 'Defect Found' : 'Passed',
        ]);
    }

    public function test_daily_and_range_monitoring_flag_missing_stations_accurately(): void
    {
        $this->seedStations();
        $this->createAudit('SA-1', 'CGK', '2026-12-20', 'CBM', 'aircraft', 1);
        $this->createAudit('SA-2', 'SUB', '2026-12-20', 'CBM', 'aircraft', 0);
        $this->createAudit('SA-3', 'CGK', '2026-12-21', 'CBM', 'aircraft', 0);
        $this->createAudit('SA-4', 'BTH', '2026-12-21', 'CBM', 'aircraft', 2);

        $service = app(SelfAuditStationMonitorService::class);

        // Single day: 20 Dec -> CGK & SUB green, BTH red
        $daily = $service->build('2026-12-20', '2026-12-20');
        $this->assertSame(3, $daily['summary']['total_stations']);
        $this->assertSame(2, $daily['summary']['reported_slots']);
        $this->assertSame(1, $daily['summary']['missing_slots']);
        $this->assertSame(['BTH'], $daily['dates'][0]['missing_stations']);

        // Range: 20 Dec - 21 Dec -> 20 Dec missing BTH, 21 Dec missing SUB
        $range = $service->build('2026-12-20', '2026-12-21');
        $this->assertSame(6, $range['summary']['total_slots']);
        $this->assertSame(4, $range['summary']['reported_slots']);
        $this->assertSame(2, $range['summary']['missing_slots']);
        $this->assertSame(['BTH'], $range['dates'][0]['missing_stations']);
        $this->assertSame(['SUB'], $range['dates'][1]['missing_stations']);
        $this->assertStringContainsString('20 Dec 2026 belum self audit: BTH', $range['copy_text']);
        $this->assertStringContainsString('21 Dec 2026 belum self audit: SUB', $range['copy_text']);

        $byCode = collect($range['stations'])->keyBy('code');
        $this->assertTrue($byCode['CGK']['days']['2026-12-20']['has_data']);
        $this->assertTrue($byCode['CGK']['days']['2026-12-21']['has_data']);
        $this->assertFalse($byCode['BTH']['days']['2026-12-20']['has_data']);
        $this->assertTrue($byCode['BTH']['days']['2026-12-21']['has_data']);
        $this->assertTrue($byCode['SUB']['days']['2026-12-20']['has_data']);
        $this->assertFalse($byCode['SUB']['days']['2026-12-21']['has_data']);
    }

    public function test_monitoring_tab_renders_red_x_and_supports_filters_drilldown_and_export(): void
    {
        $this->actingAsRole(RoleHelper::MANAGER);
        $this->seedStations();

        $this->createAudit('SA-20-CGK', 'CGK', '2026-12-20', 'CBM', 'aircraft', 0);
        $this->createAudit('SA-20-SUB', 'SUB', '2026-12-20', 'CBM', 'room', 1);
        $this->createAudit('SA-21-BTH', 'BTH', '2026-12-21', 'AIEC', 'aircraft', 0);

        // Range view renders green & red cells
        $component = Livewire::test(SelfAuditComponent::class)
            ->call('setTab', 'monitoring')
            ->set('monitorMode', 'range')
            ->set('monitorDateFrom', '2026-12-20')
            ->set('monitorDateTo', '2026-12-21')
            ->assertSee('STA Monitoring')
            ->assertSee('20 Dec')
            ->assertSee('21 Dec')
            ->assertSee('data-cell="BTH-2026-12-20"', false)
            ->assertSee('data-cell-status="red"', false)
            ->assertSee('data-cell-status="green"', false);

        // Division filter AIEC excludes SUB (has_aiec = false)
        $component->set('monitorDivision', 'AIEC')
            ->assertSee('CGK')
            ->assertSee('BTH')
            ->assertDontSee('data-cell="SUB-2026-12-20"', false);

        // Audit type filter room keeps only room audits
        $component->set('monitorDivision', 'CBM')
            ->set('monitorAuditType', 'room')
            ->assertSee('data-cell="SUB-2026-12-20"', false);

        // Status filter missing shows stations with missing days
        $component->set('monitorAuditType', '')
            ->set('monitorStatusFilter', 'missing')
            ->assertSee('BTH')
            ->assertSee('SUB');

        // Export Excel uses spaces (no underscores)
        $component->call('exportStationMonitor')
            ->assertFileDownloaded('Self Audit STA Monitoring 20261220 20261221.xlsx');

        // Daily view switches cleanly
        $component->call('setMonitorMode', 'daily')
            ->set('monitorDate', '2026-12-20')
            ->assertSee('data-sta-code="BTH"', false)
            ->assertSee('data-sta-status="red"', false);

        // Drill-down jumps to history filtered to station + date
        $component->call('inspectStationDate', 'CGK', '2026-12-20')
            ->assertSet('activeTab', 'history')
            ->assertSet('stationFilter', 'CGK')
            ->assertSet('dateStart', '2026-12-20')
            ->assertSet('dateEnd', '2026-12-20')
            ->assertSee('SA-20-CGK')
            ->assertDontSee('SA-20-SUB');
    }

    public function test_single_station_leader_only_sees_own_station_in_monitoring(): void
    {
        $this->actingAsRole(RoleHelper::LEADER_CBM, ['station' => 'BTH']);
        $this->seedStations();

        Livewire::test(SelfAuditComponent::class)
            ->call('setTab', 'monitoring')
            ->set('monitorMode', 'daily')
            ->set('monitorDate', '2026-12-20')
            ->assertSee('data-sta-code="BTH"', false)
            ->assertDontSee('data-sta-code="CGK"', false)
            ->assertDontSee('data-sta-code="SUB"', false);
    }
}
