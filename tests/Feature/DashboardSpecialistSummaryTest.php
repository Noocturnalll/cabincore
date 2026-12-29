<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Dashboard;
use App\Livewire\Modules\SpecialistProject\Index as SpecialistProjectIndex;
use App\Livewire\Overview;
use App\Models\DashboardModuleSnapshot;
use App\Models\SpecialistProject;
use App\Models\SpecialistUsDailyCheck;
use App\Models\User;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Kpi\ModuleTiles;
use App\Services\Kpi\ReportPeriod;
use App\Services\Specialist\SpecialistSummaryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardSpecialistSummaryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $role = Role::firstOrCreate(['name' => RoleHelper::SUPER_ADMIN]);
        $this->user = User::factory()->create([
            'name' => 'Specialist Lead',
            'station' => 'CGK',
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $this->user->assignRole($role);
    }

    public function test_specialist_summary_service_computes_mini_stats_and_daily_weekly_monthly_production_with_station_scope(): void
    {
        Carbon::setTestNow('2026-12-16 10:00:00');

        try {
            SpecialistUsDailyCheck::query()->delete();
            SpecialistProject::query()->delete();

            $incomingToday = SpecialistProject::create([
                'code' => 'SP-INC-2026-001',
                'title' => 'Armrest Repair AOG',
                'part_name' => 'Armrest',
                'quantity' => 2,
                'reg' => 'PK-LFF',
                'donor_reg' => 'PK-LFF',
                'type' => 'Cabin Component Repair',
                'category' => SpecialistProject::CAT_INCOMING,
                'station' => 'BTH (Hanggar 2)',
                'removed_date' => '2026-12-16',
                'start_date' => '2026-12-16',
                'target_date' => '2026-12-19',
                'lead' => 'Lead BTH',
                'progress' => 0,
                'status' => SpecialistProject::STATUS_QUEUED,
                'condition' => SpecialistProject::COND_UNSERVICEABLE,
                'priority' => SpecialistProject::PRIORITY_AOG,
                'has_physical_label' => false,
                'last_daily_check_status' => SpecialistUsDailyCheck::STATUS_MISSING_LABEL,
            ]);

            $inRepairWeek = SpecialistProject::create([
                'code' => 'SP-REP-2026-002',
                'title' => 'Tray Table Overhaul',
                'part_name' => 'Tray Table',
                'quantity' => 1,
                'reg' => 'PK-LGH',
                'donor_reg' => 'PK-LGH',
                'type' => 'Cabin Component Repair',
                'category' => SpecialistProject::CAT_REPAIR,
                'station' => 'BTH (Hanggar 2)',
                'removed_date' => '2026-12-14',
                'start_date' => '2026-12-14',
                'target_date' => '2026-12-18',
                'lead' => 'Lead BTH',
                'progress' => 50,
                'status' => SpecialistProject::STATUS_IN_PROGRESS,
                'condition' => SpecialistProject::COND_IN_REPAIR,
                'priority' => SpecialistProject::PRIORITY_URGENT,
                'has_physical_label' => true,
                'last_daily_check_status' => SpecialistUsDailyCheck::STATUS_OK_TAGGED,
            ]);

            SpecialistProject::create([
                'code' => 'SP-RDY-2026-003',
                'title' => 'Reading Light Fixed',
                'part_name' => 'Reading Light',
                'quantity' => 3,
                'reg' => 'PK-LGI',
                'donor_reg' => 'PK-LGI',
                'type' => 'Cabin Component Repair',
                'category' => SpecialistProject::CAT_READY,
                'station' => 'BTH',
                'removed_date' => '2026-12-15',
                'start_date' => '2026-12-15',
                'target_date' => '2026-12-18',
                'completed_at' => '2026-12-16 09:00:00',
                'lead' => 'Lead BTH',
                'progress' => 100,
                'status' => SpecialistProject::STATUS_COMPLETED,
                'condition' => SpecialistProject::COND_SERVICEABLE,
                'priority' => SpecialistProject::PRIORITY_NORMAL,
                'has_physical_label' => true,
            ]);

            SpecialistProject::create([
                'code' => 'SP-RDY-2026-004',
                'title' => 'Seat Cushion Earlier Month',
                'part_name' => 'Seat Cushion',
                'quantity' => 1,
                'reg' => 'PK-LFF',
                'donor_reg' => 'PK-LFF',
                'type' => 'Cabin Component Repair',
                'category' => SpecialistProject::CAT_READY,
                'station' => 'BTH (Hanggar 2)',
                'removed_date' => '2026-12-05',
                'start_date' => '2026-12-05',
                'target_date' => '2026-12-08',
                'completed_at' => '2026-12-06 11:00:00',
                'lead' => 'Lead BTH',
                'progress' => 100,
                'status' => SpecialistProject::STATUS_COMPLETED,
                'condition' => SpecialistProject::COND_SERVICEABLE,
                'priority' => SpecialistProject::PRIORITY_NORMAL,
                'has_physical_label' => true,
            ]);

            SpecialistProject::create([
                'code' => 'SP-ROB-2026-005',
                'title' => 'AOG Robbing PSU',
                'part_name' => 'PSU',
                'quantity' => 1,
                'reg' => 'PK-LGH',
                'donor_reg' => 'PK-LFF',
                'recipient_reg' => 'PK-LGH',
                'type' => 'Part Robbing (Cannibalization)',
                'category' => SpecialistProject::CAT_ROBBING,
                'station' => 'BTH (Hanggar 2)',
                'start_date' => '2026-12-16',
                'target_date' => '2026-12-16',
                'completed_at' => '2026-12-16 08:00:00',
                'lead' => 'Lead BTH',
                'progress' => 100,
                'status' => SpecialistProject::STATUS_INSTALLED,
                'condition' => SpecialistProject::COND_INSTALLED,
                'priority' => SpecialistProject::PRIORITY_AOG,
                'has_physical_label' => true,
            ]);

            SpecialistProject::create([
                'code' => 'SP-RDY-2026-006',
                'title' => 'CGK Galley Latch',
                'part_name' => 'Galley Latch',
                'quantity' => 1,
                'reg' => 'PK-LGI',
                'donor_reg' => 'PK-LGI',
                'type' => 'Cabin Component Repair',
                'category' => SpecialistProject::CAT_READY,
                'station' => 'CGK (Line Maintenance)',
                'removed_date' => '2026-12-16',
                'start_date' => '2026-12-16',
                'target_date' => '2026-12-19',
                'completed_at' => '2026-12-16 08:30:00',
                'lead' => 'Lead CGK',
                'progress' => 100,
                'status' => SpecialistProject::STATUS_COMPLETED,
                'condition' => SpecialistProject::COND_SERVICEABLE,
                'priority' => SpecialistProject::PRIORITY_NORMAL,
                'has_physical_label' => true,
            ]);

            SpecialistUsDailyCheck::create([
                'specialist_project_id' => $incomingToday->id,
                'check_date' => '2026-12-14',
                'shift' => 'Pagi',
                'label_attached' => false,
                'location_verified' => true,
                'physical_status' => SpecialistUsDailyCheck::STATUS_MISSING_LABEL,
                'checked_by' => $this->user->id,
                'checked_by_name' => $this->user->name,
            ]);

            SpecialistUsDailyCheck::create([
                'specialist_project_id' => $inRepairWeek->id,
                'check_date' => '2026-12-16',
                'shift' => 'Pagi',
                'label_attached' => true,
                'location_verified' => true,
                'physical_status' => SpecialistUsDailyCheck::STATUS_OK_TAGGED,
                'checked_by' => $this->user->id,
                'checked_by_name' => $this->user->name,
            ]);

            $service = app(SpecialistSummaryService::class);
            $all = $service->summary(null, now());
            $bth = $service->summary(['BTH'], now());

            $this->assertSame(6, $all['total']);
            $this->assertSame(5, $bth['total']);
            $this->assertSame(1, $bth['incoming']);
            $this->assertSame(1, $bth['in_repair']);
            $this->assertSame(1, $bth['robbing']);
            $this->assertSame(2, $bth['ready']);
            $this->assertSame(1, $bth['installed']);
            $this->assertSame(2, $bth['on_progress']);
            $this->assertSame(3, $bth['completed']);
            $this->assertSame(1, $bth['aog_active']);
            $this->assertSame(1, $bth['urgent_active']);
            $this->assertSame(2, $bth['us_total']);
            $this->assertSame(1, $bth['us_checked_today']);
            $this->assertSame(1, $bth['us_issues']);

            $this->assertSame(1, $bth['production']['daily']['incoming']);
            $this->assertSame(2, $bth['production']['daily']['incoming_qty']);
            $this->assertSame(1, $bth['production']['daily']['completed']);
            $this->assertSame(3, $bth['production']['daily']['completed_qty']);
            $this->assertSame(1, $bth['production']['daily']['robbing']);
            $this->assertSame(2, $bth['production']['daily']['output']);
            $this->assertSame(4, $bth['production']['daily']['output_qty']);
            $this->assertSame(1, $bth['production']['daily']['daily_checks']);

            $this->assertSame(3, $bth['production']['weekly']['incoming']);
            $this->assertSame(6, $bth['production']['weekly']['incoming_qty']);
            $this->assertSame(1, $bth['production']['weekly']['completed']);
            $this->assertSame(2, $bth['production']['weekly']['output']);
            $this->assertSame(2, $bth['production']['weekly']['daily_checks']);

            $this->assertSame(4, $bth['production']['monthly']['incoming']);
            $this->assertSame(7, $bth['production']['monthly']['incoming_qty']);
            $this->assertSame(2, $bth['production']['monthly']['completed']);
            $this->assertSame(4, $bth['production']['monthly']['completed_qty']);
            $this->assertSame(3, $bth['production']['monthly']['output']);
            $this->assertSame(5, $bth['production']['monthly']['output_qty']);
            $this->assertSame(2, $bth['production']['monthly']['daily_checks']);
            $this->assertSame(2, $all['production']['daily']['completed']);
            $this->assertSame(3, $all['production']['daily']['output']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dashboard_and_overview_display_specialist_mini_summary_and_production_periods(): void
    {
        Carbon::setTestNow('2026-12-16 10:00:00');

        try {
            SpecialistUsDailyCheck::query()->delete();
            SpecialistProject::query()->delete();

            SpecialistProject::create([
                'code' => 'SP-REP-2026-101',
                'title' => 'Active AOG Repair',
                'part_name' => 'Seat Actuator',
                'quantity' => 1,
                'reg' => 'PK-LFF',
                'donor_reg' => 'PK-LFF',
                'type' => 'Cabin Component Repair',
                'category' => SpecialistProject::CAT_REPAIR,
                'station' => 'BTH (Hanggar 2)',
                'start_date' => '2026-12-16',
                'target_date' => '2026-12-19',
                'lead' => 'Lead BTH',
                'progress' => 40,
                'status' => SpecialistProject::STATUS_IN_PROGRESS,
                'condition' => SpecialistProject::COND_IN_REPAIR,
                'priority' => SpecialistProject::PRIORITY_AOG,
                'has_physical_label' => false,
            ]);

            SpecialistProject::create([
                'code' => 'SP-RDY-2026-102',
                'title' => 'Completed Cabin Latch',
                'part_name' => 'Cabin Latch',
                'quantity' => 2,
                'reg' => 'PK-LGH',
                'donor_reg' => 'PK-LGH',
                'type' => 'Cabin Component Repair',
                'category' => SpecialistProject::CAT_READY,
                'station' => 'BTH (Hanggar 2)',
                'removed_date' => '2026-12-15',
                'start_date' => '2026-12-15',
                'target_date' => '2026-12-18',
                'completed_at' => '2026-12-16 09:00:00',
                'lead' => 'Lead BTH',
                'progress' => 100,
                'status' => SpecialistProject::STATUS_COMPLETED,
                'condition' => SpecialistProject::COND_SERVICEABLE,
                'priority' => SpecialistProject::PRIORITY_NORMAL,
                'has_physical_label' => true,
            ]);

            SpecialistProject::create([
                'code' => 'SP-ROB-2026-103',
                'title' => 'Robbing Door Damper',
                'part_name' => 'Door Damper',
                'quantity' => 1,
                'reg' => 'PK-LGI',
                'donor_reg' => 'PK-LFF',
                'recipient_reg' => 'PK-LGI',
                'type' => 'Part Robbing (Cannibalization)',
                'category' => SpecialistProject::CAT_ROBBING,
                'station' => 'CGK (Line Maintenance)',
                'start_date' => '2026-12-16',
                'target_date' => '2026-12-16',
                'completed_at' => '2026-12-16 07:30:00',
                'lead' => 'Lead CGK',
                'progress' => 100,
                'status' => SpecialistProject::STATUS_INSTALLED,
                'condition' => SpecialistProject::COND_INSTALLED,
                'priority' => SpecialistProject::PRIORITY_AOG,
                'has_physical_label' => true,
            ]);

            app(DashboardSummarySyncService::class)->invalidateAll();
            $this->actingAs($this->user);

            Livewire::test(Dashboard::class)
                ->assertOk()
                ->assertSee('Specialist Production')
                ->assertSee('Specialist Project Workshop')
                ->assertSee('Incoming Queue')
                ->assertSee('Workshop Repair')
                ->assertSee('Part Robbing')
                ->assertSee('Ready Stock')
                ->assertSee('AOG / Urgent')
                ->assertSee('Daily U/S Control')
                ->assertSee('Harian')
                ->assertSee('Mingguan')
                ->assertSee('Bulanan');

            Livewire::test(Overview::class)
                ->assertOk()
                ->assertSee('Projects &amp; Operational Support', false)
                ->assertSee('Active Projects')
                ->assertSee('Specialist Workshop:')
                ->assertSee('Harian')
                ->assertSee('Mingguan')
                ->assertSee('Bulanan');

            Livewire::test(SpecialistProjectIndex::class)
                ->assertOk()
                ->assertSee('Produksi Harian')
                ->assertSee('Produksi Mingguan')
                ->assertSee('Produksi Bulanan');

            $tiles = app(ModuleTiles::class)->build($this->user, ReportPeriod::of('week', now()), null);
            $specialistTile = collect($tiles['production'] ?? [])->firstWhere('key', 'specialist');
            $this->assertNotNull($specialistTile);
            $this->assertSame('Specialist Project', $specialistTile['title']);
            $this->assertSame('2', $specialistTile['value']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_specialist_project_mutation_invalidates_dashboard_summary_cache(): void
    {
        $sync = app(DashboardSummarySyncService::class);
        $sync->invalidateAll();

        $sync->getOrCompute(
            DashboardSummarySyncService::MODULE_SUPPORT,
            ['scope' => 'global'],
            fn (): array => ['data' => ['specialist_active' => 0]],
            forceRefresh: true,
        );
        $sync->getOrCompute(
            DashboardSummarySyncService::MODULE_KPI_DASHBOARD,
            ['scope' => 'global'],
            fn (): array => ['data' => []],
            forceRefresh: true,
        );

        $initialOpsVersion = $sync->opsCacheVersion();

        $this->assertSame(
            0,
            DashboardModuleSnapshot::query()
                ->whereIn('module_key', [
                    DashboardSummarySyncService::MODULE_SUPPORT,
                    DashboardSummarySyncService::MODULE_KPI_DASHBOARD,
                ])
                ->whereNotNull('invalidated_at')
                ->count()
        );

        Livewire::actingAs($this->user)
            ->test(SpecialistProjectIndex::class)
            ->call('openIncomingModal')
            ->set('m_title', 'Cache Invalidation Test')
            ->set('m_part_name', 'Reading Light Switch')
            ->set('m_quantity', 1)
            ->set('m_donor_reg', 'PK-LFF')
            ->set('m_station', 'BTH (Hanggar 2)')
            ->set('m_priority', SpecialistProject::PRIORITY_NORMAL)
            ->set('m_damage_description', 'Tombol lampu baca tidak merespons saat ditekan')
            ->call('saveIncomingItem')
            ->assertDispatched('notify');

        $this->assertSame(
            2,
            DashboardModuleSnapshot::query()
                ->whereIn('module_key', [
                    DashboardSummarySyncService::MODULE_SUPPORT,
                    DashboardSummarySyncService::MODULE_KPI_DASHBOARD,
                ])
                ->whereNotNull('invalidated_at')
                ->count()
        );
        $this->assertGreaterThan($initialOpsVersion, $sync->opsCacheVersion());
    }
}
