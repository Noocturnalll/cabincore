<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Master\CapacityConfig;
use App\Livewire\Master\Divisions;
use App\Models\Division;
use App\Models\Employee;
use App\Models\User;
use App\Services\Kpi\ManHourService;
use App\Services\Kpi\ReportPeriod;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WorkUnitManHoursTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(string $role): User
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    public function test_divisions_master_stores_and_updates_effective_days_and_hours(): void
    {
        $this->actingAsRole(RoleHelper::SUPER_ADMIN);

        Livewire::test(Divisions::class)
            ->call('create')
            ->set('name', 'Workshop Cabin')
            ->set('status', 'Aktif')
            ->set('effective_days_per_year', 250)
            ->set('effective_hours_per_day', 8.5)
            ->call('store')
            ->assertHasNoErrors();

        $division = Division::where('name', 'Workshop Cabin')->firstOrFail();
        $this->assertSame(250, $division->effectiveDaysPerYear());
        $this->assertSame(8.5, $division->effectiveHoursPerDay());

        Livewire::test(Divisions::class)
            ->call('edit', $division->id)
            ->set('effective_days_per_year', 240)
            ->set('effective_hours_per_day', 9.0)
            ->call('update')
            ->assertHasNoErrors();

        $division->refresh();
        $this->assertSame(240, $division->effectiveDaysPerYear());
        $this->assertSame(9.0, $division->effectiveHoursPerDay());
    }

    public function test_capacity_config_updates_work_unit_effective_metrics(): void
    {
        $this->actingAsRole(RoleHelper::MANAGER);

        $cabin = Division::updateOrCreate(
            ['name' => 'Cabin'],
            ['status' => 'Aktif', 'effective_days_per_year' => 260, 'effective_hours_per_day' => 8.0]
        );

        Livewire::test(CapacityConfig::class)
            ->call('setDivisionTab', 'work_units')
            ->set("unitWorkConfigs.{$cabin->id}.effective_days_per_year", 245)
            ->set("unitWorkConfigs.{$cabin->id}.effective_hours_per_day", 9.5)
            ->call('saveUnitWorkConfigs')
            ->assertHasNoErrors();

        $cabin->refresh();
        $this->assertSame(245, $cabin->effectiveDaysPerYear());
        $this->assertSame(9.5, $cabin->effectiveHoursPerDay());
    }

    public function test_man_hour_service_computes_daily_period_and_annual_available_man_hours(): void
    {
        $cabin = Division::create([
            'name' => 'Cabin Unit',
            'status' => 'Aktif',
            'effective_days_per_year' => 240,
            'effective_hours_per_day' => 10.0,
        ]);

        $painting = Division::create([
            'name' => 'Painting Unit',
            'status' => 'Aktif',
            'effective_days_per_year' => 250,
            'effective_hours_per_day' => 8.0,
        ]);

        // 2 active employees + 1 resigned employee in Cabin Unit
        Employee::create(['nik' => 'EMP-001', 'name' => 'Budi Santoso', 'division_id' => $cabin->id, 'station' => 'CGK', 'job_title' => 'Technician', 'status' => 'Aktif']);
        Employee::create(['nik' => 'EMP-002', 'name' => 'Andi Wijaya', 'division_id' => $cabin->id, 'station' => 'SUB', 'job_title' => 'Lead Technician', 'status' => 'Aktif']);
        Employee::create(['nik' => 'EMP-003', 'name' => 'Eks Karyawan', 'division_id' => $cabin->id, 'station' => 'CGK', 'job_title' => 'Technician', 'status' => 'Resign']);

        // 3 active employees in Painting Unit
        Employee::create(['nik' => 'EMP-004', 'name' => 'Citra Lestari', 'division_id' => $painting->id, 'station' => 'CGK', 'job_title' => 'Painter', 'status' => 'Aktif']);
        Employee::create(['nik' => 'EMP-005', 'name' => 'Dedi Pratama', 'division_id' => $painting->id, 'station' => 'CGK', 'job_title' => 'Painter', 'status' => 'Aktif']);
        Employee::create(['nik' => 'EMP-006', 'name' => 'Eka Putri', 'division_id' => $painting->id, 'station' => 'KNO', 'job_title' => 'Painter', 'status' => 'Aktif']);

        // 1 unassigned active employee
        Employee::create(['nik' => 'EMP-007', 'name' => 'Tanpa Divisi', 'division_id' => null, 'station' => 'CGK', 'job_title' => 'Staff', 'status' => 'Aktif']);

        $period = ReportPeriod::week(Carbon::parse('2026-10-08')); // 7 days
        $summary = app(ManHourService::class)->unitWorkCapacity($period);

        $byName = collect($summary['units'])->keyBy('name');

        $this->assertSame(2, $byName['Cabin Unit']['active_employees']);
        $this->assertSame(20.0, $byName['Cabin Unit']['daily_available_hours']);
        $this->assertSame(140.0, $byName['Cabin Unit']['period_available_hours']);
        $this->assertSame(4800.0, $byName['Cabin Unit']['annual_available_hours']);

        $this->assertSame(3, $byName['Painting Unit']['active_employees']);
        $this->assertSame(24.0, $byName['Painting Unit']['daily_available_hours']);
        $this->assertSame(168.0, $byName['Painting Unit']['period_available_hours']);
        $this->assertSame(6000.0, $byName['Painting Unit']['annual_available_hours']);

        $this->assertSame(1, $summary['unassigned_active_employees']);
        $this->assertSame(5, $summary['totals']['active_employees']);
        $this->assertSame(44.0, $summary['totals']['daily_available_hours']);
        $this->assertSame(308.0, $summary['totals']['period_available_hours']);
        $this->assertSame(10800.0, $summary['totals']['annual_available_hours']);
    }

    public function test_kpi_report_page_renders_work_unit_available_man_hours(): void
    {
        $this->actingAsRole(RoleHelper::MANAGER);

        $unit = Division::create([
            'name' => 'Cabin Special Unit',
            'status' => 'Aktif',
            'effective_days_per_year' => 250,
            'effective_hours_per_day' => 8.0,
        ]);

        Employee::create([
            'nik' => 'EMP-900',
            'name' => 'Chairul Anwar',
            'division_id' => $unit->id,
            'station' => 'CGK',
            'job_title' => 'Engineer',
            'status' => 'Aktif',
        ]);

        $this->get(route('reports.kpi'))
            ->assertOk()
            ->assertSee('Kapasitas Available Man-Hours per Unit Kerja')
            ->assertSee('Cabin Special Unit')
            ->assertSee('2,000.0 jam');
    }
}
