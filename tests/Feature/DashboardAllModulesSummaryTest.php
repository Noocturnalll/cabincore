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
use App\Models\NsrdiOverdue;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Kpi\DivisionStatus;
use Carbon\Carbon;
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

    public function test_dashboard_audit_fixes_exclude_painting_deleted_dja_double_overdue_and_align_metrics(): void
    {
        $this->actingAs($this->user);
        Carbon::setTestNow('2026-12-20 13:00:00');
        $activeDate = '2026-12-19';

        try {
            // 1. Valid CBM DJA WO with blank status must count in dja_open so closed + open === total
            $activeWoDja = DailyJobAssignment::create([
                'aircraft_registration' => 'PK-AUD',
                'date' => $activeDate,
                'task_id' => 'TASK-AUD-WO1',
                'job_type' => 'R01/WO',
                'description' => 'Blank status DJA WO',
                'station' => 'CGK',
            ]);
            DB::table('wo_logs')->insert([
                'dja_id' => $activeWoDja->id,
                'date' => $activeDate,
                'wo_number' => 'WO-PENDING-STATUS',
                'aircraft_registration' => 'PK-AUD',
                'operator' => 'JT',
                'plan_station' => 'CGK',
                'act_station' => 'CGK',
                'status' => 'Pending',
                'code_open' => 'NS',
                'hold_reason_category' => 'NS',
                'description' => 'Waiting spare part',
                'is_submitted' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 2. Soft-deleted DJA linked WO must be excluded from KPI & Station Grid
            $deletedDja = DailyJobAssignment::create([
                'aircraft_registration' => 'PK-DEL',
                'date' => $activeDate,
                'task_id' => 'TASK-AUD-DEL',
                'job_type' => 'R01/WO',
                'description' => 'Deleted DJA WO',
                'station' => 'CGK',
            ]);
            DB::table('wo_logs')->insert([
                'dja_id' => $deletedDja->id,
                'date' => $activeDate,
                'wo_number' => 'WO-DELETED-DJA',
                'aircraft_registration' => 'PK-DEL',
                'operator' => 'JT',
                'plan_station' => 'CGK',
                'act_station' => 'CGK',
                'status' => 'Closed',
                'description' => 'Should be excluded',
                'is_submitted' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $deletedDja->delete();

            // 3. PAINTING unplanned NSRDI must NOT inflate CBM NSRDI stats, overall, or station grid
            NsrdiLog::create([
                'dja_id' => null,
                'nsrdi_number' => 'NSR-PAINT-01',
                'aircraft_registration' => 'PK-PNT',
                'aoc' => 'JT',
                'plan_station' => 'CGK',
                'act_station' => 'CGK',
                'status' => 'Closed',
                'plan_date' => $activeDate,
                'report_date' => $activeDate,
                'category' => 'PAINTING',
                'import_source' => 'painting_report',
                'is_submitted' => true,
            ]);

            // 4. Unplanned CBM NSRDI with plan_date=null and report_date=activeDate must count in both Dashboard and DivisionStatus
            DB::table('nsrdi_logs')->insert([
                'dja_id' => null,
                'nsrdi_number' => 'NSR-CBM-UNP',
                'aircraft_registration' => 'PK-CBM',
                'aoc' => 'JT',
                'plan_station' => 'CGK',
                'act_station' => 'CGK',
                'status' => 'Closed',
                'plan_date' => null,
                'report_date' => $activeDate,
                'category' => 'CBM',
                'import_source' => 'unplanned',
                'is_submitted' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 5. Same overdue doc in BOTH nsrdi_logs (open past due) and nsrdi_overdues (open) must count ONCE
            $overdueDja = DailyJobAssignment::create([
                'aircraft_registration' => 'PK-OVD',
                'date' => '2026-12-10',
                'task_id' => 'TASK-AUD-OVD',
                'job_type' => 'AOC/NSRDI',
                'description' => 'Overdue CBM NSRDI',
                'station' => 'CGK',
            ]);
            NsrdiLog::create([
                'dja_id' => $overdueDja->id,
                'nsrdi_number' => 'NSR-DUP-OVD',
                'aircraft_registration' => 'PK-OVD',
                'aoc' => 'JT',
                'plan_station' => 'CGK',
                'act_station' => 'CGK',
                'status' => 'Open',
                'plan_date' => '2026-12-10',
                'due_date' => '2026-12-12',
                'category' => 'CBM',
                'is_submitted' => false,
            ]);
            NsrdiOverdue::create([
                'operator' => 'Lion Air',
                'aircraft_registration' => 'PK-OVD',
                'nsrdi_number' => 'NSR-DUP-OVD',
                'status' => 'Open',
                'due_date' => '2026-12-12',
            ]);

            // 6. CML closed record must NOT push stepped area cumulative closed above cumulative inbound
            CmlLog::create([
                'date' => $activeDate,
                'aircraft_registration' => 'PK-CML',
                'station' => 'CGK',
                'description' => 'CML closed',
                'status' => 'Closed',
                'operator' => 'JT',
            ]);

            app(DashboardSummarySyncService::class)->invalidateAll();

            $component = Livewire::test(Dashboard::class)->assertOk();
            $stats = $component->viewData('stats');
            $advanced = $component->viewData('advancedAnalytics');

            // Blank status counted in open; deleted DJA excluded
            $this->assertSame(1, $stats['dja']['wo_total']);
            $this->assertSame(0, $stats['dja']['wo_closed']);
            $this->assertSame(1, $stats['dja']['wo_open']);
            $this->assertSame(1, $stats['station_grid']['dja']['wo']['CGK']['deploy']);

            // PAINTING excluded; CBM unplanned with plan_date=null included
            $this->assertSame(1, $stats['unplanned']['nsrdi_total']);
            $this->assertSame(2, $stats['overall']['nsrdi'], 'only NSR-CBM-UNP and NSR-DUP-OVD');
            $this->assertSame(1, $stats['station_grid']['consolidated']['nsrdi']['CGK']['deploy']);

            // Overdue deduplicated across nsrdi_logs + nsrdi_overdues
            $this->assertSame(1, $stats['nsrdi_overdue']['Lion Air']);

            // Stepped area closed <= inbound
            $cumInbound = $advanced['steppedArea']['inbound'] ?? $advanced['stepped_area']['inbound'] ?? [];
            $cumClosed = $advanced['steppedArea']['closed'] ?? $advanced['stepped_area']['closed'] ?? [];
            foreach ($cumInbound as $i => $inVal) {
                $this->assertLessThanOrEqual($inVal, $cumClosed[$i] ?? 0, 'stepped closed must not exceed inbound');
            }

            // Radar partReadiness drops below 100% when open item has code_open = NS
            $radarScores = $advanced['radar']['data'] ?? $advanced['radar']['scores'] ?? null;
            if (is_array($radarScores) && isset($radarScores[4])) {
                $this->assertLessThan(100.0, (float) $radarScores[4]);
            }

            // DivisionStatus production excludes PAINTING and includes CBM unplanned with plan_date=null
            $prod = app(DivisionStatus::class)->build('production', 'day', Carbon::parse($activeDate));
            $this->assertSame(1, $prod['docs']['NSRDI']['combined']['unplanned']);
            $paint = app(DivisionStatus::class)->build('painting', 'day', Carbon::parse($activeDate));
            $this->assertSame(1, $paint['docs']['NSRDI']['combined']['unplanned']);
        } finally {
            Carbon::setTestNow();
        }
    }
}
