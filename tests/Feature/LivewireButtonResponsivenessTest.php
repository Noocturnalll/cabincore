<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\SelfAudit as SelfAuditComponent;
use App\Livewire\Modules\NsrdiOverdue\Index as NsrdiOverdueComponent;
use App\Livewire\Modules\Ppo\Index as PpoComponent;
use App\Livewire\Modules\Workforce\Dashboard as WorkforceDashboardComponent;
use App\Models\AcscAircraftSummary;
use App\Models\NsrdiOverdue;
use App\Models\SelfAudit;
use App\Models\SelfAuditDefect;
use App\Models\SelfAuditPlan;
use App\Models\User;
use App\Services\Acsc\AcscSummaryService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireButtonResponsivenessTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsSuperAdmin(): User
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);
        $this->actingAs($user);

        return $user;
    }

    public function test_self_audit_tabs_and_consolidated_aggregates(): void
    {
        $this->actingAsSuperAdmin();

        $acAudit = SelfAudit::create([
            'no_rec' => 'SA-AC-001',
            'audit_type' => SelfAudit::TYPE_AIRCRAFT,
            'schedule_type' => 'CBM',
            'plan_date' => now()->toDateString(),
            'ac_reg' => 'PK-ABC',
            'station' => 'CGK',
            'inspector_name' => 'Inspector Satu',
            'status' => 'Passed',
            'score' => 95.0,
        ]);

        $roomAudit = SelfAudit::create([
            'no_rec' => 'SA-RM-001',
            'audit_type' => SelfAudit::TYPE_ROOM,
            'schedule_type' => 'PI',
            'plan_date' => now()->subMonths(2)->toDateString(),
            'room_name' => 'Line Maintenance Office',
            'station' => 'CGK',
            'inspector_name' => 'Inspector Dua',
            'status' => 'Failed',
            'score' => 70.0,
        ]);

        SelfAuditDefect::create([
            'self_audit_id' => $acAudit->id,
            'no_finding' => 'F-AC-1',
            'defect_description' => 'Seat pocket torn',
            'status' => 'Open',
        ]);
        SelfAuditDefect::create([
            'self_audit_id' => $acAudit->id,
            'no_finding' => 'F-AC-2',
            'defect_description' => 'Tray table dirty',
            'status' => 'Closed',
        ]);
        SelfAuditDefect::create([
            'self_audit_id' => $roomAudit->id,
            'no_finding' => 'F-RM-1',
            'defect_description' => 'Dust on shelf',
            'status' => 'Open',
        ]);

        SelfAuditPlan::create([
            'plan_date' => now()->toDateString(),
            'division' => 'PI',
            'aircraft_registration' => 'PK-XYZ',
            'station' => 'CGK',
            'status' => SelfAuditPlan::STATUS_PLANNED,
        ]);
        SelfAuditPlan::create([
            'plan_date' => now()->toDateString(),
            'division' => 'CBM',
            'aircraft_registration' => 'PK-XYY',
            'station' => 'CGK',
            'status' => SelfAuditPlan::STATUS_DONE,
        ]);

        $component = Livewire::test(SelfAuditComponent::class)
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats['total_audits_all'] === 2
                    && $stats['total_audits_month'] === 1
                    && $stats['pass_rate'] === '50.00%'
                    && $stats['total_findings'] === 3
                    && $stats['open_findings'] === 2
                    && $stats['aircraft_findings'] === 2
                    && $stats['open_aircraft_findings'] === 1
                    && $stats['room_findings'] === 1
                    && $stats['open_room_findings'] === 1
                    && $stats['active_technicians'] === 2;
            })
            ->assertViewHas('planStats', function (array $planStats): bool {
                return $planStats['planned'] === 1
                    && $planStats['done'] === 1
                    && $planStats['cancelled'] === 0
                    && $planStats['pi_planned'] === 1;
            });

        foreach (['monitoring', 'defects', 'room_findings', 'plan', 'summary', 'form', 'history'] as $tab) {
            $component->call('setTab', $tab)
                ->assertSet('activeTab', $tab)
                ->assertHasNoErrors();
        }
    }

    public function test_workforce_dashboard_tabs_and_month_scope_render_cleanly(): void
    {
        $this->actingAsSuperAdmin();

        Livewire::test(WorkforceDashboardComponent::class)
            ->assertOk()
            ->call('setAlertScope', 'month')
            ->assertSet('alertScope', 'month')
            ->call('setTab', 'requests')
            ->assertSet('tab', 'requests')
            ->assertOk()
            ->call('setTab', 'alerts')
            ->assertSet('tab', 'alerts')
            ->assertOk()
            ->call('setTab', 'overview')
            ->assertSet('tab', 'overview')
            ->assertOk();
    }

    public function test_ppo_tabs_render_cleanly_with_gated_queries(): void
    {
        $this->actingAsSuperAdmin();

        $component = Livewire::test(PpoComponent::class)->assertOk();

        foreach (['meeting', 'quarterly', 'logs', 'schedule'] as $tab) {
            $component->call('setTab', $tab)
                ->assertSet('activeTab', $tab)
                ->assertOk();
        }
    }

    public function test_nsrdi_overdue_consolidated_counts_are_accurate(): void
    {
        $this->actingAsSuperAdmin();

        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-O01',
            'nsrdi_number' => 'NS-001',
            'status' => 'Open',
            'due_date' => now()->subDays(3)->toDateString(),
        ]);
        NsrdiOverdue::create([
            'operator' => 'ID',
            'aircraft_registration' => 'PK-O02',
            'nsrdi_number' => 'NS-002',
            'status' => 'Open',
            'due_date' => now()->addDays(5)->toDateString(),
        ]);
        NsrdiOverdue::create([
            'operator' => 'IU',
            'aircraft_registration' => 'PK-O03',
            'nsrdi_number' => 'NS-003',
            'status' => 'Closed',
            'due_date' => now()->subDays(1)->toDateString(),
        ]);

        Livewire::test(NsrdiOverdueComponent::class)
            ->assertViewHas('allCount', 3)
            ->assertViewHas('openCount', 2)
            ->assertViewHas('closedCount', 1)
            ->assertViewHas('overduePassCount', 1);
    }

    public function test_acsc_summary_service_memoizes_and_clears_cache(): void
    {
        $this->seed(RegistryPermissionSeeder::class);

        AcscAircraftSummary::create([
            'ac_reg' => 'PK-MEM',
            'operator' => 'BATIK AIR',
            'type' => 'A320',
            'aoc' => 'BATIK AIR',
            'last_score' => 92.5,
            'last_grade' => 'A',
            'last_date' => now()->toDateString(),
            'last_inspection_date' => now()->toDateString(),
            'avg_score3' => 92.5,
            'inspection_count' => 1,
            'last_defect_count' => 0,
            'last_open_defect_count' => 0,
        ]);

        $service = app(AcscSummaryService::class);
        $first = $service->getSummarySource((int) now()->year, null);
        $this->assertCount(1, $first);

        AcscAircraftSummary::create([
            'ac_reg' => 'PK-NEW',
            'operator' => 'LION AIR',
            'type' => 'B737-800',
            'aoc' => 'LION AIR',
            'last_score' => 88.0,
            'last_grade' => 'B',
            'last_date' => now()->toDateString(),
            'last_inspection_date' => now()->toDateString(),
            'avg_score3' => 88.0,
            'inspection_count' => 1,
            'last_defect_count' => 0,
            'last_open_defect_count' => 0,
        ]);

        $memoized = $service->getSummarySource((int) now()->year, null);
        $this->assertCount(1, $memoized);

        $service->clearMemoryCache();
        $refreshed = $service->getSummarySource((int) now()->year, null);
        $this->assertCount(2, $refreshed);
    }
}
