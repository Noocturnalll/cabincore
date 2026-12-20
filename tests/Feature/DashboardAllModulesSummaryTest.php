<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Dashboard;
use App\Livewire\Overview;
use App\Models\AircraftCleaning;
use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Dashboard\DashboardSummarySyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardAllModulesSummaryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $role = Role::firstOrCreate(['name' => RoleHelper::SUPER_ADMIN]);
        $this->user = User::factory()->create([
            'station' => 'CGK',
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $this->user->assignRole($role);
    }

    public function test_dashboard_hub_renders_successfully(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_overview_displays_operational_support_metrics(): void
    {
        $this->actingAs($this->user);

        Livewire::test(Overview::class)
            ->assertOk()
            ->assertSee('Projects &amp; Operational Support', false)
            ->assertSee('R00 Part Readiness')
            ->assertSee('Transit Checks')
            ->assertSee('Active Projects')
            ->assertSee('Tools Ready')
            ->assertSee('Controlled Docs');
    }

    public function test_operations_dashboard_displays_all_modules_support_summary(): void
    {
        $this->actingAs($this->user);

        Livewire::test(Dashboard::class)
            ->assertOk()
            ->assertSee('Projects &amp; Support', false)
            ->assertSee('DJA NSRDI R00')
            ->assertSee('Transit Check')
            ->assertSee('Specialist Projects')
            ->assertSee('Tools &amp; Equipment', false)
            ->assertSee('Quality &amp; Surveillance', false)
            ->assertSee('Controlled Documents');
    }

    public function test_dashboard_reflects_uploaded_data_with_timestamps_and_mixed_case_statuses(): void
    {
        $this->actingAs($this->user);
        $activeDate = (now()->hour >= 18 ? now() : now()->subDay())->format('Y-m-d');
        $activeTimestamp = $activeDate.' 08:30:00';

        $dja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-ABC',
            'date' => $activeDate,
            'task_id' => 'TASK-DASH-01',
            'job_type' => 'R01/WO',
            'description' => 'Dashboard live upload verification',
            'station' => 'CGK',
        ]);

        DB::table('wo_logs')->insert([
            'dja_id' => $dja->id,
            'date' => $activeTimestamp,
            'wo_number' => 'WO-LIVE-01',
            'aircraft_registration' => 'PK-ABC',
            'operator' => 'JT',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Closed',
            'description' => 'WO timestamp closed row',
            'is_submitted' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('dmi_logs')->insert([
            'dja_id' => $dja->id,
            'date' => $activeTimestamp,
            'dmi_number' => 'DMI-LIVE-01',
            'aircraft_registration' => 'PK-ABC',
            'operator' => 'JT',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Open',
            'description' => 'DMI timestamp open row',
            'is_submitted' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        NsrdiLog::create([
            'dja_id' => $dja->id,
            'nsrdi_number' => 'NSRDI-LIVE-01',
            'aircraft_registration' => 'PK-ABC',
            'aoc' => 'JT',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Closed',
            'plan_date' => $activeDate,
            'category' => 'CBM',
            'is_submitted' => true,
        ]);

        CmlLog::create([
            'date' => $activeTimestamp,
            'aircraft_registration' => 'PK-ABC',
            'station' => 'CGK',
            'description' => 'CML check live upload',
            'status' => 'Closed',
            'operator' => 'JT',
        ]);

        $baselineAc = AircraftCleaning::count();

        AircraftCleaning::create([
            'date' => $activeTimestamp,
            'aircraft_registration' => 'PK-ABC',
            'station' => 'CGK',
            'shift' => 'Morning',
            'type' => 'General',
            'status' => 'CLOSED',
            'operator' => 'JT',
        ]);

        app(DashboardSummarySyncService::class)->invalidateAll();

        $component = Livewire::test(Dashboard::class)->assertOk();
        $stats = $component->viewData('stats');

        $this->assertSame(1, $stats['dja']['wo_total'] ?? null, 'dja.wo_total');
        $this->assertSame(1, $stats['dja']['wo_closed'] ?? null, 'dja.wo_closed');
        $this->assertSame(1, $stats['dja']['dmi_total'] ?? null, 'dja.dmi_total');
        $this->assertSame(1, $stats['dja']['dmi_open'] ?? null, 'dja.dmi_open');
        $this->assertSame(1, $stats['dja']['nsrdi_total'] ?? null, 'dja.nsrdi_total');
        $this->assertSame(1, $stats['dja']['nsrdi_closed'] ?? null, 'dja.nsrdi_closed');
        $this->assertSame(1, $stats['cml']['total'] ?? null, 'cml.total');
        $this->assertSame(1, $stats['cml']['closed'] ?? null, 'cml.closed');
        $this->assertSame(1, $stats['ac']['total'] ?? null, 'ac.total');
        $this->assertSame(1, $stats['ac']['closed'] ?? null, 'ac.closed');
        $this->assertSame(1, $stats['overall']['wo'] ?? null, 'overall.wo');
        $this->assertSame(1, $stats['overall']['dmi'] ?? null, 'overall.dmi');
        $this->assertSame(1, $stats['overall']['nsrdi'] ?? null, 'overall.nsrdi');
        $this->assertSame(1, $stats['overall']['cml'] ?? null, 'overall.cml');
        $this->assertSame($baselineAc + 1, $stats['overall']['ac'] ?? null, 'overall.ac');
    }

    public function test_dashboard_updates_immediately_after_cache_invalidation(): void
    {
        $this->actingAs($this->user);
        $activeDate = (now()->hour >= 18 ? now() : now()->subDay())->format('Y-m-d');

        // Prime cache with initial empty dataset
        Livewire::test(Dashboard::class)
            ->assertOk()
            ->assertViewHas('stats', function (array $stats): bool {
                return ($stats['dja']['wo_total'] ?? -1) === 0
                    && ($stats['overall']['wo'] ?? -1) === 0
                    && ($stats['overall']['dmi'] ?? -1) === 0;
            });

        $dja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-XYZ',
            'date' => $activeDate,
            'task_id' => 'TASK-DASH-02',
            'job_type' => 'R01/WO',
            'description' => 'Post-prime upload',
            'station' => 'CGK',
        ]);

        WoLog::create([
            'dja_id' => $dja->id,
            'date' => $activeDate,
            'wo_number' => 'WO-LIVE-02',
            'aircraft_registration' => 'PK-XYZ',
            'operator' => 'JT',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Closed',
            'description' => 'WO post-prime',
            'is_submitted' => true,
        ]);

        DmiLog::create([
            'date' => $activeDate,
            'dmi_number' => 'DMI-LIVE-02',
            'aircraft_registration' => 'PK-XYZ',
            'operator' => 'JT',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'description' => 'DMI post-prime',
        ]);

        CmlLog::create([
            'date' => $activeDate,
            'aircraft_registration' => 'PK-XYZ',
            'station' => 'CGK',
            'description' => 'CML post-prime',
            'status' => 'Closed',
            'operator' => 'JT',
        ]);

        app(DashboardSummarySyncService::class)->invalidateAll();

        Livewire::test(Dashboard::class)
            ->assertOk()
            ->assertViewHas('stats', function (array $stats): bool {
                return ($stats['dja']['wo_total'] ?? 0) === 1
                    && ($stats['cml']['total'] ?? 0) === 1
                    && ($stats['overall']['wo'] ?? 0) === 1
                    && ($stats['overall']['dmi'] ?? 0) === 1
                    && ($stats['overall']['cml'] ?? 0) === 1;
            });
    }

    public function test_dashboard_displays_todays_date_even_when_data_uses_yesterday_cutoff(): void
    {
        $this->actingAs($this->user);
        \Carbon\Carbon::setTestNow('2026-12-20 13:00:00');

        try {
            Livewire::test(Dashboard::class)
                ->assertOk()
                ->assertSee('20 Desember 2026')
                ->assertViewHas('stats', function (array $stats): bool {
                    return ($stats['range'][0] ?? null) === '2026-12-19'
                        && ($stats['range'][1] ?? null) === '2026-12-19';
                });
        } finally {
            \Carbon\Carbon::setTestNow();
        }
    }
}
