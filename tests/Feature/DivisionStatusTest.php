<?php

namespace Tests\Feature;

use App\Livewire\Overview;
use App\Models\AircraftCleaning;
use App\Models\DailyJobAssignment;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Kpi\DivisionStatus;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DivisionStatusTest extends TestCase
{
    use RefreshDatabase;

    private function dja(string $task, string $station, string $date = '2026-10-27', string $type = 'R01/WO'): DailyJobAssignment
    {
        return DailyJobAssignment::create(['task_id' => $task, 'date' => $date, 'job_type' => $type, 'aircraft_registration' => 'PK-'.$task, 'description' => 'x', 'station' => $station]);
    }

    private function wo(string $no, string $sta, string $status, ?string $reason = null, string $aoc = 'JT', bool $planned = true, string $date = '2026-10-27'): void
    {
        WoLog::create([
            'dja_id' => $planned ? $this->dja($no, $sta, $date)->id : null, 'wo_number' => $no, 'aircraft_registration' => 'PK-'.$no,
            'plan_station' => $planned ? $sta : null, 'act_station' => $planned ? null : $sta, 'operator' => $aoc,
            'status' => $status, 'hold_reason_category' => $reason, 'date' => $date,
        ]);
    }

    public function test_dja_and_dja_plus_unplanned_follow_the_managers_rules(): void
    {
        $this->wo('W1', 'CGK', 'Closed');
        $this->wo('W2', 'CGK', 'Open', 'NS');
        $this->wo('W3', 'SUB', 'Open', 'IRR', 'ID');                 // DJA counts it; DJA + Unplanned leaves it out
        $this->wo('U1', 'KNO', 'Closed', null, 'IW', false);           // unplanned, counted on its actual station
        $this->wo('U2', 'KNO', 'Open', 'IRR', 'IW', false);            // unplanned with IRR: left out

        $s = app(DivisionStatus::class)->build('production', 'day', Carbon::parse('2026-10-27'));
        $wo = $s['docs']['WO'];

        $this->assertSame(['deploy' => 3, 'closed' => 1, 'open' => 2, 'rate' => 33.3, 'irr' => 1], $wo['dja']);
        $this->assertSame(3, $wo['combined']['deploy']);               // W1, W2 (DJA without IRR) + U1
        $this->assertSame(2, $wo['combined']['closed']);
        $this->assertSame(1, $wo['combined']['unplanned']);
        $this->assertSame(2, $wo['by_aoc']['JT']['deploy']);
        $this->assertSame(1, $wo['by_aoc']['ID']['open']);
        $this->assertSame(['CGK', 'SUB'], array_keys($wo['by_station']));
        $this->assertSame(3, $s['docs']['ALL']['dja']['deploy']);
    }

    public function test_a_document_carried_over_counts_once_in_a_week(): void
    {
        $this->wo('W1', 'CGK', 'Open', 'NS', 'JT', true, '2026-10-23');
        WoLog::create(['dja_id' => $this->dja('W1', 'CGK', '2026-10-24')->id, 'wo_number' => 'W1', 'aircraft_registration' => 'PK-W1', 'plan_station' => 'CGK', 'operator' => 'JT', 'status' => 'Closed', 'date' => '2026-10-24']);

        $week = app(DivisionStatus::class)->build('production', 'week', Carbon::parse('2026-10-25'));

        $this->assertSame(1, $week['docs']['WO']['dja']['deploy']);
        $this->assertSame(1, $week['docs']['WO']['dja']['closed']);
    }

    public function test_station_scope_and_painting_and_cleaning(): void
    {
        $this->wo('W1', 'CGK', 'Closed');
        $this->wo('W2', 'KNO', 'Open');
        $scoped = app(DivisionStatus::class)->build('production', 'day', Carbon::parse('2026-10-27'), ['KNO']);
        $this->assertSame(1, $scoped['docs']['WO']['dja']['deploy']);
        $this->assertSame(['KNO'], array_keys($scoped['docs']['WO']['by_station']));

        NsrdiLog::create(['dja_id' => $this->dja('N1', 'CGK', '2026-10-27', 'AOC/NSRDI')->id, 'nsrdi_number' => 'N1', 'aircraft_registration' => 'PK-N1', 'plan_station' => 'CGK', 'aoc' => 'JT', 'status' => 'Closed', 'plan_date' => '2026-10-27', 'category' => 'PAINTING']);
        NsrdiLog::create(['dja_id' => $this->dja('N2', 'CGK', '2026-10-27', 'AOC/NSRDI')->id, 'nsrdi_number' => 'N2', 'aircraft_registration' => 'PK-N2', 'plan_station' => 'CGK', 'aoc' => 'JT', 'status' => 'Open', 'plan_date' => '2026-10-27', 'category' => 'CBM']);
        $paint = app(DivisionStatus::class)->build('painting', 'day', Carbon::parse('2026-10-27'));
        $this->assertSame(['ALL', 'NSRDI'], array_keys($paint['docs']));
        $this->assertSame(1, $paint['docs']['NSRDI']['dja']['deploy']);

        AircraftCleaning::create(['date' => '2026-10-27', 'station' => 'CGK', 'type' => 'DCI', 'shift' => 'PAGI', 'aircraft_registration' => 'PK-C1', 'status' => 'Closed']);
        AircraftCleaning::create(['date' => '2026-10-27', 'station' => 'CGK', 'type' => 'DBI', 'shift' => 'PAGI', 'aircraft_registration' => 'PK-C2', 'status' => 'Closed']);   // Cabin Maintenance
        $clean = app(DivisionStatus::class)->build('cleaning', 'day', Carbon::parse('2026-10-27'));
        $this->assertSame(1, $clean['jobs']['deploy']);
        $this->assertSame(['DCI'], array_keys($clean['by_type']));
    }

    public function test_each_role_follows_its_own_division(): void
    {
        $role = function (string $name) {
            $u = User::factory()->create(['status' => 'active']);
            $u->assignRole(Role::findOrCreate($name));

            return DivisionStatus::divisionsFor($u);
        };

        $this->assertSame(['production', 'painting', 'cleaning'], $role('Manager'));
        $this->assertSame(['production'], $role('COD'));
        $this->assertSame(['production'], $role('PIC Out Sta A'));
        $this->assertSame(['painting'], $role('PIC Painting'));
        $this->assertSame(['cleaning'], $role('PIC AIEC'));
        $this->assertSame([], $role('PIC Supporting'));
    }

    public function test_the_status_block_switches_division_period_and_document(): void
    {
        $this->wo('W1', 'CGK', 'Closed', null, 'JT', true, now()->toDateString());
        $u = User::factory()->create(['status' => 'active']);
        $u->assignRole(Role::findOrCreate('Manager'));
        $u->givePermissionTo(Permission::findOrCreate('kpi.view'));
        $this->actingAs($u);

        Livewire::test(Overview::class)
            ->assertSee('Production Status')->assertSee('DJA + Unplanned')->assertSee('DJA PER AOC')
            ->call('setStatusPeriod', 'week')->assertOk()
            ->call('setStatusPeriod', 'month')->call('moveStatus', -1)->assertOk()
            ->call('statusToday')->call('setStatusPeriod', 'day')
            ->call('setStatusDoc', 'WO')->assertOk()
            ->call('setStatusDivision', 'painting')->assertSee('Painting Status')
            ->call('setStatusDivision', 'cleaning')->assertSee('Aircraft Cleaning Status')
            ->assertSee('Belum ada pekerjaan pada periode ini')->assertDontSee('JOBS PER AOC');
    }

    public function test_painting_sees_only_its_own_division_and_cannot_switch_to_another(): void
    {
        $u = User::factory()->create(['status' => 'active']);
        $u->assignRole(Role::findOrCreate('PIC Painting'));
        $u->givePermissionTo(Permission::findOrCreate('kpi.view'));
        $this->actingAs($u);

        Livewire::test(Overview::class)
            ->assertSee('Painting Status')->assertDontSee('Production Status')
            ->call('setStatusDivision', 'production')->assertSee('Painting Status')->assertDontSee('Production Status');
    }
}
