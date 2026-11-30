<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Master\PaintingAiecCapacity;
use App\Livewire\Modules\AircraftCleaning\CapacityView;
use App\Livewire\Modules\Capacity\Index as CapacityIndex;
use App\Livewire\Modules\Ppo\Index as PpoIndex;
use App\Models\AircraftCleaning;
use App\Models\Aoc;
use App\Models\PaintingCapacityConfig;
use App\Models\PpoSchedule;
use App\Models\User;
use App\Services\Reports\CapacityMeetingRecapService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaintingAndAiecCapacityMeetingTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => RoleHelper::SUPER_ADMIN, 'guard_name' => 'web']);
        foreach (['menu.capacity', 'menu.production', 'menu.painting', 'menu.cleaning'] as $perm) {
            $p = Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            $role->givePermissionTo($p);
        }

        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole($role);

        return $user;
    }

    public function test_master_painting_and_aiec_capacity_crud_works(): void
    {
        $admin = $this->createSuperAdmin();

        $this->actingAs($admin)
            ->get(route('master.painting-aiec-capacity'))
            ->assertOk()
            ->assertSee('Master Painting');

        // Add new Painting Capacity station+AOC
        Livewire::actingAs($admin)
            ->test(PaintingAiecCapacity::class)
            ->call('createPainting')
            ->set('p_station', 'BTH')
            ->set('p_aoc', 'JT')
            ->set('p_qty', 2)
            ->set('p_qty_mode', PaintingCapacityConfig::MODE_PER_AOC)
            ->call('savePainting')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('painting_capacity_configs', [
            'station_code' => 'BTH',
            'aoc_code' => 'JT',
            'qty' => 2,
            'qty_mode' => 'per_aoc',
        ]);

        // Add new AIEC / DCIE Capacity station
        Livewire::actingAs($admin)
            ->test(PaintingAiecCapacity::class)
            ->call('setTab', 'aiec')
            ->call('createAiec')
            ->set('a_station', 'DPS')
            ->set('a_dci_capacity', 2)
            ->set('a_dce_capacity', 1)
            ->set('a_gc_capacity', 4)
            ->call('saveAiec')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('aiec_station_capacities', [
            'station' => 'DPS',
            'dci_capacity' => 2,
            'dce_capacity' => 1,
            'gc_capacity' => 4,
        ]);
    }

    public function test_painting_capacity_and_ppo_plan_actual_weekly_matrices_match_meeting_structure(): void
    {
        $admin = $this->createSuperAdmin();

        foreach ([['JT', 'Lion Air'], ['ID', 'Batik Air'], ['IU', 'Super Air Jet'], ['IW', 'Wings Air'], ['OD', 'Batik Air Malaysia']] as $i => [$code, $name]) {
            Aoc::firstOrCreate(['code' => $code], ['name' => $name, 'include_in_report' => true, 'sort_order' => $i + 1, 'is_active' => true]);
        }

        $weekStart = Carbon::parse('2026-11-13');

        // Planned & Completed PPO on 13-Nov-26
        PpoSchedule::create([
            'ac_reg' => 'PK-LHI',
            'operator' => 'LION AIR',
            'ac_type' => 'B737-900ER',
            'station' => 'CGK',
            'plan_date' => '2026-11-13',
            'year' => 2026,
            'quarter' => 4,
            'week_number' => 46,
            'slot' => 'Night Transit',
            'status' => PpoSchedule::STATUS_COMPLETED,
            'work_scope' => 'PPO Touch Up',
            'component_area' => 'Radome',
        ]);

        // Planned only (not completed yet) on 14-Nov-26
        PpoSchedule::create([
            'ac_reg' => 'PK-BLB',
            'operator' => 'BATIK AIR',
            'ac_type' => 'A320',
            'station' => 'CGK',
            'plan_date' => '2026-11-14',
            'year' => 2026,
            'quarter' => 4,
            'week_number' => 46,
            'slot' => 'Night Transit',
            'status' => PpoSchedule::STATUS_PLANNED,
            'work_scope' => 'PPO Touch Up',
            'component_area' => 'Leading Edge',
        ]);

        $service = app(CapacityMeetingRecapService::class);

        // Gambar 1: Painting Capacity Matrix
        $matrix = $service->paintingCapacityMatrix($weekStart);
        $this->assertCount(7, $matrix['dates']);
        $this->assertSame('13-Nov-26', $matrix['dates'][0]['label']);

        $cgkGroup = collect($matrix['groups'])->firstWhere('station', 'CGK');
        $subGroup = collect($matrix['groups'])->firstWhere('station', 'SUB');
        $this->assertNotNull($cgkGroup);
        $this->assertFalse($cgkGroup['shared_qty']);
        $this->assertTrue($subGroup['shared_qty']);

        $cgkJt = collect($cgkGroup['rows'])->firstWhere('aoc', 'JT');
        $this->assertSame(1, $cgkJt['counts']['2026-11-13']);

        // Gambar 2: Plan PPO & Actual PPO
        $recap = $service->ppoWeeklyMeetingRecap($weekStart);
        $this->assertSame(['LHI'], $recap['plan']['JT']['2026-11-13']);
        $this->assertSame(['LHI'], $recap['actual']['JT']['2026-11-13']);
        $this->assertSame(['BLB'], $recap['plan']['ID']['2026-11-14']);
        $this->assertSame([], $recap['actual']['ID']['2026-11-14']);

        // Render PPO Meeting Tab & Capacity Painting Tab
        Livewire::actingAs($admin)
            ->test(PpoIndex::class)
            ->call('setTab', 'meeting')
            ->set('meetingWeekStart', '2026-11-13')
            ->assertSee('PLAN PPO')
            ->assertSee('ACTUAL PPO')
            ->assertSee('PAINTING CAPACITY')
            ->assertSee('LHI')
            ->assertSee('BLB');

        Livewire::actingAs($admin)
            ->test(CapacityIndex::class)
            ->call('setDivision', 'painting')
            ->set('paintingWeekStart', '2026-11-13')
            ->assertSee('PAINTING CAPACITY')
            ->assertSee('PLAN PPO')
            ->assertSee('ACTUAL PPO');
    }

    public function test_dcie_report_meeting_table_calculates_achievement_and_persists_daily_remarks(): void
    {
        $admin = $this->createSuperAdmin();
        $date = '2026-11-18';

        // Seed cleaning completions: CGK 4 DCI + 0 DCE (capacity 6 => 66.67%), SUB 1 DCI + 2 DCE (capacity 3 => 100%)
        for ($i = 1; $i <= 4; $i++) {
            AircraftCleaning::create([
                'date' => $date,
                'station' => 'CGK',
                'shift' => 'Malam',
                'aircraft_registration' => "PK-LT{$i}",
                'type' => 'DCI',
                'status' => 'Closed',
            ]);
        }
        AircraftCleaning::create(['date' => $date, 'station' => 'SUB', 'shift' => 'Malam', 'aircraft_registration' => 'PK-LU1', 'type' => 'DCI', 'status' => 'Closed']);
        AircraftCleaning::create(['date' => $date, 'station' => 'SUB', 'shift' => 'Malam', 'aircraft_registration' => 'PK-LU2', 'type' => 'DCE', 'status' => 'Closed']);
        AircraftCleaning::create(['date' => $date, 'station' => 'SUB', 'shift' => 'Malam', 'aircraft_registration' => 'PK-LU3', 'type' => 'DCE', 'status' => 'Closed']);

        // Save custom daily remark via CapacityView
        Livewire::actingAs($admin)
            ->test(CapacityView::class)
            ->set('date', $date)
            ->call('openDcieRemarkModal', 'CGK', '')
            ->set('dcieRemarkText', 'NOT ACHIEVED, A/C OPEN DCE NILL RON RC')
            ->call('saveDcieRemark')
            ->assertSee('DCIE REPORT 18 NOVEMBER 2026')
            ->assertSee('66.67%')
            ->assertSee('100.00%')
            ->assertSee('NOT ACHIEVED, A/C OPEN DCE NILL RON RC')
            ->assertSee('ACHIEVED');

        $report = app(CapacityMeetingRecapService::class)->dcieDailyReport(Carbon::parse($date));
        $cgk = collect($report['rows'])->firstWhere('station', 'CGK');
        $sub = collect($report['rows'])->firstWhere('station', 'SUB');
        $hlp = collect($report['rows'])->firstWhere('station', 'HLP');

        $this->assertSame(4, $cgk['dci']);
        $this->assertSame(0, $cgk['dce']);
        $this->assertSame(4, $cgk['total']);
        $this->assertSame(6, $cgk['capacity']);
        $this->assertSame(66.67, $cgk['achv_pct']);
        $this->assertSame('not_achieved', $cgk['status']);
        $this->assertSame('NOT ACHIEVED, A/C OPEN DCE NILL RON RC', $cgk['remarks']);

        $this->assertSame(100.0, $sub['achv_pct']);
        $this->assertSame('achieved', $sub['status']);
        $this->assertSame('ACHIEVED', $sub['remarks']);

        $this->assertSame(0, $hlp['capacity']);
        $this->assertNull($hlp['achv_pct']);
        $this->assertSame('-', $hlp['remarks']);

        // Also renders inside Capacity -> AIEC tab
        Livewire::actingAs($admin)
            ->test(CapacityIndex::class)
            ->set('activeDate', $date)
            ->call('setDivision', 'aiec')
            ->assertSee('DCIE REPORT 18 NOVEMBER 2026')
            ->assertSee('GRAND');
    }
}
