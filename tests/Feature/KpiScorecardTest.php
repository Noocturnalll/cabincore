<?php

namespace Tests\Feature;

use App\Livewire\Reports\KpiScorecard as ScorecardPage;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Kpi\KpiScorecard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class KpiScorecardTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $u = User::factory()->create(['status' => 'active']);
        $u->assignRole(Role::findOrCreate($role));
        $u->givePermissionTo(Permission::findOrCreate('kpi.view'));

        return $u;
    }

    public function test_closure_counts_each_closed_document_once_and_compares_with_the_target(): void
    {
        // WO-1 was carried over: open on the 1st, closed on the 2nd, counted once
        WoLog::create(['wo_number' => 'WO-1', 'aircraft_registration' => 'PK-A', 'act_station' => 'CGK', 'status' => 'Open', 'date' => '2026-09-01']);
        WoLog::create(['wo_number' => 'WO-1', 'aircraft_registration' => 'PK-A', 'act_station' => 'CGK', 'status' => 'Closed', 'date' => '2026-09-02']);
        WoLog::create(['wo_number' => 'WO-2', 'aircraft_registration' => 'PK-B', 'act_station' => 'SUB', 'status' => 'Closed', 'date' => '2026-09-05']);
        DB::table('kpi_targets')->insert(['kpi_key' => 'wo_closure', 'year' => 2026, 'target' => 2, 'created_at' => now(), 'updated_at' => now()]);

        $data = app(KpiScorecard::class)->build(2026, ['onduty', 'station'], null, 12);

        $sep = $data['onduty']['kpis']['wo_closure']['months'][9];
        $this->assertEquals(2, $sep['value']);
        $this->assertSame('HITS', $sep['status']);
        $this->assertEquals(100.0, $data['station']['kpis']['station_wo_rate']['months'][9]['value']);
        $this->assertSame('MISSES', $data['onduty']['kpis']['wo_closure']['months'][8]['status']);   // nothing closed in August
    }

    public function test_out_station_pic_sees_only_the_station_section_for_its_stations(): void
    {
        $pic = $this->user('PIC Out Sta A');
        $this->assertSame(['station'], KpiScorecard::sectionsFor($pic));

        WoLog::create(['wo_number' => 'WO-1', 'aircraft_registration' => 'PK-A', 'act_station' => 'CGK', 'status' => 'Open', 'date' => '2026-09-01']);
        WoLog::create(['wo_number' => 'WO-2', 'aircraft_registration' => 'PK-B', 'act_station' => 'KNO', 'status' => 'Closed', 'date' => '2026-09-01']);

        $data = app(KpiScorecard::class)->build(2026, ['station'], ['KNO'], 12);
        $this->assertEquals(100.0, $data['station']['kpis']['station_wo_rate']['months'][9]['value']);
    }

    public function test_manager_enters_a_manual_kpi_and_it_shows_on_the_scorecard(): void
    {
        $this->actingAs($this->user('Manager'));

        Livewire::test(ScorecardPage::class, ['year' => 2026, 'month' => 9])
            ->call('edit', 'dispatch_reliability')
            ->set('editTarget', '95')
            ->set('editValues.9', '99.4')
            ->call('saveEdit')
            ->assertHasNoErrors()
            ->assertSee('Cabin Dispatch Reliability')
            ->assertSee('99.4%');

        $this->assertEquals(99.4, (float) DB::table('kpi_manual_values')->where(['kpi_key' => 'dispatch_reliability', 'month' => 9])->value('value'));
    }

    public function test_a_pic_cannot_edit_and_every_role_opens_the_page(): void
    {
        $pic = $this->user('PIC Painting');
        $this->actingAs($pic);

        $this->get(route('reports.kpi-scorecard'))->assertOk()->assertSee('Aircraft Painting')->assertDontSee('Cabin On-Duty Production');
        Livewire::test(ScorecardPage::class)->call('edit', 'ppo_closing')->assertForbidden();
    }
}
