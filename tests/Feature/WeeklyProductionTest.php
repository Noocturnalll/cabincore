<?php

namespace Tests\Feature;

use App\Exports\WeeklyProductionExport;
use App\Livewire\Reports\WeeklyProduction as WeeklyProductionPage;
use App\Models\AocStationCapacity;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Kpi\NsrdiPivotService;
use App\Services\Kpi\WeeklyProduction;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Maatwebsite\Excel\Concerns\WithTitle;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WeeklyProductionTest extends TestCase
{
    use RefreshDatabase;

    private function nsrdi(string $no, string $sta, string $aoc, string $status, string $date, string $category = 'CBM', ?string $reason = null): void
    {
        $djaId = null;
        if ($status === 'Open' || $reason !== null) {
            $djaId = DB::table('daily_job_assignments')->insertGetId([
                'task_id' => 'TASK-'.$no,
                'aircraft_registration' => 'PK-'.$no,
                'date' => $date,
                'station' => $sta,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        NsrdiLog::create([
            'dja_id' => $djaId,
            'nsrdi_number' => $no, 'aircraft_registration' => 'PK-'.$no, 'act_station' => $sta, 'aoc' => $aoc, 'status' => $status,
            'plan_date' => $date, 'category' => $category, 'hold_reason_category' => $reason,
        ]);
    }

    public function test_the_week_starts_on_friday_like_the_meeting_workbook(): void
    {
        $this->assertSame('2026-10-23', WeeklyProduction::weekStart(Carbon::parse('2026-10-28'))->toDateString());
        $this->assertSame('2026-10-23', WeeklyProduction::weekStart(Carbon::parse('2026-10-23'))->toDateString());
    }

    public function test_counts_follow_the_workbook_rules(): void
    {
        $this->nsrdi('N1', 'CGK', 'JT', 'Closed', '2026-10-23');
        $this->nsrdi('N2', 'CGK', 'JT', 'Open', '2026-10-24');
        $this->nsrdi('N3', 'CGK', 'JT', 'Closed', '2026-10-24', 'PAINTING');
        $this->nsrdi('N4', 'CGK', 'JT', 'Open', '2026-10-24', 'CBM', 'IRR');   // left out, as in the workbook
        $this->nsrdi('N5', 'SUB', 'ID', 'Closed', '2026-10-25');
        $this->nsrdi('N6', 'CGK', 'JT', 'Closed', '2026-10-30');                // next week

        $week = app(WeeklyProduction::class)->build('NSRDI', Carbon::parse('2026-10-26'));

        $cgk = $week['aocs']['JT']['stations']['CGK'];
        $this->assertSame(3, $cgk['deploy']);
        $this->assertSame(2, $cgk['closed']);
        $this->assertSame([1, 1], $cgk['painting']);
        $this->assertSame(2, $cgk['per_day']);            // TARGET sheet: CGK JT NSRDI = 2 per day
        $this->assertSame(14, $cgk['capacity']);
        $this->assertSame(1, $cgk['days']['2026-10-23']['closed']);
        $this->assertSame(1, $week['aocs']['ID']['stations']['SUB']['closed']);
        $this->assertSame(3, $week['total']['closed']);
    }

    public function test_out_station_scope_keeps_only_its_stations(): void
    {
        $this->nsrdi('N1', 'CGK', 'JT', 'Closed', '2026-10-23');
        $this->nsrdi('N2', 'KNO', 'IW', 'Closed', '2026-10-23');

        $week = app(WeeklyProduction::class)->build('NSRDI', Carbon::parse('2026-10-23'), ['KNO']);

        $this->assertArrayNotHasKey('CGK', $week['aocs']['JT']['stations']);
        $this->assertSame(1, $week['aocs']['IW']['stations']['KNO']['closed']);
    }

    public function test_notes_point_at_stations_below_capacity(): void
    {
        AocStationCapacity::where('doc_type', 'WO')->update(['per_day' => 0]);
        AocStationCapacity::where(['doc_type' => 'WO', 'station' => 'CGK', 'aoc' => 'JT'])->update(['per_day' => 2]);
        WoLog::create(['wo_number' => 'W1', 'aircraft_registration' => 'PK-A', 'act_station' => 'CGK', 'operator' => 'JT', 'status' => 'Closed', 'date' => '2026-10-23']);

        $service = app(WeeklyProduction::class);
        $notes = $service->notes($service->build('WO', Carbon::parse('2026-10-23')));

        $this->assertNotEmpty($notes);
        $this->assertStringContainsString('CGK (JT)', implode(' ', $notes));
    }

    public function test_page_and_export_open_without_errors(): void
    {
        $this->nsrdi('N1', 'CGK', 'JT', 'Closed', '2026-10-23');
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole(Role::findOrCreate('Super Admin'));
        $this->actingAs($user);

        $this->get(route('reports.weekly-production', ['d' => '2026-10-23']))->assertOk()->assertSee('Weekly Production');
        Livewire::test(WeeklyProductionPage::class, ['date' => '2026-10-23'])
            ->call('setDoc', 'WO')->assertOk()
            ->call('setAoc', 'JT')->assertOk()
            ->call('move', -1)->assertOk();

        $weeks = [];
        foreach (WeeklyProduction::DOCS as $doc) {
            $weeks[$doc] = app(WeeklyProduction::class)->build($doc, Carbon::parse('2026-10-23'));
        }
        $sheets = (new WeeklyProductionExport($weeks))->sheets();
        $titles = array_map(fn ($s) => $s instanceof WithTitle ? $s->title() : '?', $sheets);
        $this->assertContains('NSRDI JT', $titles);
        $this->assertCount(12, $titles);
        $this->assertContains('AVG/DAY', $sheets[0]->headings());
        $this->assertNotContains('CAPACITY', $sheets[0]->headings());
    }

    public function test_weekly_production_uses_only_18_stations_excludes_outside_closed_and_omits_weekly_capacity_column(): void
    {
        $this->nsrdi('N1', 'CGK', 'JT', 'Closed', '2026-10-23');
        $this->nsrdi('N2', 'BDJ', 'JT', 'Closed', '2026-10-23');
        WoLog::create(['wo_number' => 'W-IN', 'aircraft_registration' => 'PK-A', 'act_station' => 'HLP', 'operator' => 'JT', 'status' => 'Closed', 'date' => '2026-10-23']);
        WoLog::create(['wo_number' => 'W-OUT', 'aircraft_registration' => 'PK-B', 'act_station' => 'BTJ', 'operator' => 'JT', 'status' => 'Closed', 'date' => '2026-10-23']);
        DmiLog::create(['dmi_number' => 'D-IN', 'aircraft_registration' => 'PK-C', 'act_station' => 'PKU', 'aoc' => 'IW', 'status' => 'Closed', 'date' => '2026-10-23']);
        DmiLog::create(['dmi_number' => 'D-OUT', 'aircraft_registration' => 'PK-D', 'act_station' => 'DJB', 'aoc' => 'IW', 'status' => 'Closed', 'date' => '2026-10-23']);

        $service = app(WeeklyProduction::class);
        $nsrdi = $service->build('NSRDI', Carbon::parse('2026-10-23'));
        $wo = $service->build('WO', Carbon::parse('2026-10-23'));
        $dmi = $service->build('DMI', Carbon::parse('2026-10-23'));

        $this->assertSame(NsrdiPivotService::STATION_ORDER, array_keys($nsrdi['aocs']['JT']['stations']));
        $this->assertSame(1, $nsrdi['aocs']['JT']['closed']);
        $this->assertSame(1, $wo['aocs']['JT']['closed']);
        $this->assertSame(1, $dmi['aocs']['IW']['closed']);

        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole(Role::findOrCreate('Super Admin'));
        $this->actingAs($user);

        // Weekly CAPACITY column is removed from the Weekly Production table while CAPACITY / DAY and ACHIEVEMENT remain
        Livewire::test(WeeklyProductionPage::class, ['date' => '2026-10-23'])
            ->assertSeeHtml('<th rowspan="2" style="text-align:right;">CAPACITY / DAY</th>')
            ->assertDontSeeHtml('<th rowspan="2" style="text-align:right;">CAPACITY</th>')
            ->assertSeeHtml('<th rowspan="2" style="text-align:right;">ACHIEVEMENT</th>')
            ->assertDontSee('BDJ');

        $scoped = $service->build('WO', Carbon::parse('2026-10-23'), ['HLP']);
        $this->assertSame(['HLP'], array_keys($scoped['aocs']['JT']['stations']));
    }
}
