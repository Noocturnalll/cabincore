<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Reports\NsrdiPivot;
use App\Models\Airport;
use App\Models\Aoc;
use App\Models\CapacityStation;
use App\Models\CapacityTarget;
use App\Models\CbmStation;
use App\Models\DailyJobAssignment;
use App\Models\MasterEntry;
use App\Models\User;
use App\Services\Kpi\NsrdiPivotService;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class NsrdiPivotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-08 10:00:00');   // Thursday: the 8th is still pending
        $this->seed(RegistryPermissionSeeder::class);
        Aoc::create(['code' => 'IU', 'name' => 'Super Air Jet', 'aliases' => ['SUPER AIR JET'], 'include_in_report' => true, 'sort_order' => 3]);
        Aoc::create(['code' => 'JT', 'name' => 'Lion Air', 'aliases' => ['LION AIR'], 'include_in_report' => true, 'sort_order' => 1]);
        Aoc::create(['code' => 'ID', 'name' => 'Batik Air', 'aliases' => ['BATIK AIR'], 'include_in_report' => true, 'sort_order' => 2]);
        Aoc::create(['code' => 'IW', 'name' => 'Wings Air', 'aliases' => ['WINGS AIR'], 'include_in_report' => true, 'sort_order' => 4]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function nsrdi(string $djaDate, string $aoc, string $station, string $status, string $category = 'CBM'): void
    {
        $dja = DailyJobAssignment::create(['aircraft_registration' => 'PK-'.uniqid(), 'date' => $djaDate, 'job_type' => 'AOC/NSRDI', 'station' => $station, 'task_id' => uniqid('T')]);
        DB::table('nsrdi_logs')->insert([
            'dja_id' => $dja->id, 'aircraft_registration' => $dja->aircraft_registration, 'nsrdi_number' => uniqid('N'), 'aoc' => $aoc,
            'category' => $category, 'status' => $status, 'act_station' => $station, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_week_runs_friday_to_thursday(): void
    {
        $this->assertSame('2026-10-02', NsrdiPivotService::weekStart(Carbon::parse('2026-10-08'))->toDateString());
        $this->assertSame('2026-10-02', NsrdiPivotService::weekStart(Carbon::parse('2026-10-02'))->toDateString());
        $this->assertSame('2026-10-09', NsrdiPivotService::weekStart(Carbon::parse('2026-10-09'))->toDateString());
        $this->assertSame('2026-09-25', NsrdiPivotService::weekStart(Carbon::parse('2026-10-01'))->toDateString());
    }

    public function test_deploy_and_closed_per_aoc_station_day_and_defer_type(): void
    {
        // IU at CGK: 2 Oct deploy 3 closed 2 ; 3 Oct deploy 1 closed 1 ; painting 3 Oct deploy 1 closed 1
        foreach (['Closed', 'Closed', 'Open'] as $s) {
            $this->nsrdi('2026-10-02', 'IU', 'CGK', $s);
        }
        $this->nsrdi('2026-10-03', 'IU', 'CGK', 'Closed');
        $this->nsrdi('2026-10-03', 'IU', 'CGK', 'Closed', 'PAINTING');
        $this->nsrdi('2026-10-02', 'IU', 'SUB', 'Closed');
        $this->nsrdi('2026-10-02', 'JT', 'CGK', 'Closed');                  // another AOC
        $this->nsrdi('2026-10-01', 'IU', 'CGK', 'Closed');                  // previous week: not counted

        MasterEntry::create(['type' => 'kpi_target', 'code' => 'CGK-IU', 'label' => 'CGK / IU', 'attrs' => ['station' => 'CGK', 'aoc' => 'IU', 'target' => 7]]);
        MasterEntry::create(['type' => 'kpi_target', 'code' => 'SUB-IU', 'label' => 'SUB / IU', 'attrs' => ['station' => 'SUB', 'aoc' => 'IU', 'target' => 1]]);
        MasterEntry::create(['type' => 'kpi_target', 'code' => 'HLP-IU', 'label' => 'HLP / IU', 'attrs' => ['station' => 'HLP', 'aoc' => 'IU', 'target' => 2]]);

        $data = (new NsrdiPivotService)->build(Carbon::parse('2026-10-02'));

        $this->assertSame('2026-10-02', $data['days'][0]);
        $this->assertSame('2026-10-08', $data['days'][6]);
        $this->assertSame([false, false, false, false, false, false, true], $data['pending'], 'today (8 Oct) has not finished');

        $iu = $data['aocs']['IU'];
        $cgk = $iu['stations']['CGK'];
        $this->assertEquals(7, $cgk['capacity']);
        $this->assertSame([3, 2], $cgk['categories']['CBM']['days'][0], '2 Oct: deploy 3, closed 2');
        $this->assertSame([1, 1], $cgk['categories']['CBM']['days'][1]);
        $this->assertSame(4, $cgk['categories']['CBM']['deploy']);
        $this->assertSame([1, 1], $cgk['categories']['PAINTING']['days'][1]);
        $this->assertArrayNotHasKey('PAINTING', $iu['stations']['SUB']['categories'], 'a painting row exists only where painting was deployed');

        $this->assertArrayHasKey('HLP', $iu['stations'], 'a station with a target is listed even without work');
        $this->assertSame(NsrdiPivotService::STATION_ORDER, array_keys($iu['stations']), 'strictly the 18 workbook stations in exact order');
        $this->assertCount(18, $iu['stations']);

        $this->assertEquals(10, $iu['capacity']);                              // 7 + 1 + 2 per day
        $this->assertSame(6, $iu['totals']['deploy']);                         // 3 + 1 + 1 (CGK CBM+painting) + 1 SUB ...
        $this->assertSame(1, $data['aocs']['JT']['totals']['deploy']);
        $this->assertSame($iu['totals']['deploy'] + 1, $data['overview']['deploy']);
    }

    public function test_aoc_is_found_from_the_aircraft_when_the_text_is_a_name(): void
    {
        $this->nsrdi('2026-10-02', 'SUPER AIR JET', 'CGK', 'Closed');
        $data = (new NsrdiPivotService)->build(Carbon::parse('2026-10-02'));

        $this->assertSame(1, $data['aocs']['IU']['totals']['deploy']);
    }

    public function test_all_four_aoc_tabs_and_matrix_target_editing(): void
    {
        $this->nsrdi('2026-10-02', 'JT', 'CGK', 'Closed');
        $this->nsrdi('2026-10-02', 'ID', 'CGK', 'Closed');
        $this->nsrdi('2026-10-02', 'IU', 'CGK', 'Closed');
        $this->nsrdi('2026-10-02', 'IW', 'KNO', 'Closed');

        $manager = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $manager->assignRole(RoleHelper::MANAGER);

        // Verify tabs for JT, ID, IU, IW
        Livewire::actingAs($manager)->test(NsrdiPivot::class)->set('date', '2026-10-05')
            ->call('setTab', 'JT')->assertSee('NSRDI JT')
            ->call('setTab', 'ID')->assertSee('NSRDI ID')
            ->call('setTab', 'IU')->assertSee('NSRDI IU')
            ->call('setTab', 'IW')->assertSee('NSRDI IW')
            ->call('setTab', 'TARGET')->assertSee('Daily Closed Target')
            ->set('matrixTargets.CGK.JT', 3)
            ->set('matrixTargets.CGK.ID', 7)
            ->set('matrixTargets.CGK.IU', 7)
            ->set('matrixTargets.KNO.IW', 3)
            ->call('saveMatrixTargets')
            ->assertDispatched('notify');

        $this->assertDatabaseHas('capacity_targets', ['aoc' => 'JT', 'target_nsrdi' => 3]);
        $this->assertDatabaseHas('capacity_targets', ['aoc' => 'ID', 'target_nsrdi' => 7]);
        $this->assertDatabaseHas('capacity_targets', ['aoc' => 'IU', 'target_nsrdi' => 7]);
        $this->assertDatabaseHas('capacity_targets', ['aoc' => 'IW', 'target_nsrdi' => 3]);
    }

    public function test_station_scope_and_page_access(): void
    {
        $this->nsrdi('2026-10-02', 'IU', 'CGK', 'Closed');
        $this->nsrdi('2026-10-02', 'IU', 'SUB', 'Closed');

        $scoped = (new NsrdiPivotService)->build(Carbon::parse('2026-10-02'), ['SUB']);
        $this->assertSame(['SUB'], array_keys($scoped['aocs']['IU']['stations']));

        $manager = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $manager->assignRole(RoleHelper::MANAGER);
        Livewire::actingAs($manager)->test(NsrdiPivot::class)->set('date', '2026-10-05')
            ->assertSee('NSRDI AOC')->assertSee('2 – 8 October 2026')
            ->call('setTab', 'IU')->assertSee('Act per Station')->assertSee('CGK')->assertSee('SUB')
            ->call('move', 1)->assertSee('9 – 15 October 2026');

        $pic = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => 'SUB']);
        $pic->assignRole(RoleHelper::PIC_CABIN);
        Livewire::actingAs($pic)->test(NsrdiPivot::class)->set('date', '2026-10-05')->call('setTab', 'IU')->assertSee('SUB')->assertDontSeeHtml('np-IU-CGK');

        $nobody = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $this->actingAs($nobody)->get('/reports/nsrdi-pivot')->assertForbidden();
    }

    public function test_strictly_18_stations_ignore_outside_closed_and_match_grand_total_capacity(): void
    {
        // Even if these extra stations exist in master tables or capacity_targets has stale 15 for JT,
        // only the 18 standard stations may appear and count, and JT capacity total must equal sum of rows (10).
        CbmStation::create([
            'station_code' => 'BDJ',
            'station_name' => 'Syamsudin Noor',
            'area' => CbmStation::AREA_OUT_B,
            'pic_role' => RoleHelper::PIC_OUT_STA_B,
            'status' => 'Aktif',
        ]);
        Airport::create([
            'kode' => 'TKG',
            'nama' => 'Radin Inten II',
            'kota' => 'Lampung',
            'status' => 'Aktif',
        ]);
        CapacityStation::create([
            'order_no' => 13,
            'kh_region' => 'KH-3',
            'group_type' => 'C',
            'station_code' => 'PNK',
        ]);

        // Seed stale CapacityTarget (JT=15) vs actual station capacities summing to 10
        CapacityTarget::updateOrCreate(['aoc' => 'JT'], ['target_nsrdi' => 15]);
        foreach (['CGK' => 2, 'SUB' => 1, 'KNO' => 1, 'UPG' => 1, 'SRG' => 1, 'DPS' => 1, 'KOE' => 1, 'SOC' => 1, 'PDG' => 1] as $sta => $target) {
            MasterEntry::create([
                'type' => 'kpi_target',
                'code' => "{$sta}-JT",
                'label' => "{$sta} / JT",
                'attrs' => ['station' => $sta, 'aoc' => 'JT', 'target' => $target],
                'is_active' => true,
            ]);
        }
        // Outside-18 target entry must also be ignored
        MasterEntry::create([
            'type' => 'kpi_target',
            'code' => 'BDJ-JT',
            'label' => 'BDJ / JT',
            'attrs' => ['station' => 'BDJ', 'aoc' => 'JT', 'target' => 5],
            'is_active' => true,
        ]);

        // Inside-18 records (counted) + outside-18 records (BDJ, BTJ, DJB -> NOT counted for NSRDI, WO, DMI)
        $this->nsrdi('2026-10-02', 'JT', 'CGK', 'Closed');
        $this->nsrdi('2026-10-02', 'JT', 'BDJ', 'Closed');
        $this->nsrdi('2026-10-02', 'JT', 'DJB', 'Closed');

        DB::table('wo_logs')->insert([
            [
                'wo_number' => 'WO-IN', 'aircraft_registration' => 'PK-LQA', 'operator' => 'JT',
                'wo_category' => 'CBM', 'status' => 'Closed', 'act_station' => 'HLP',
                'date' => '2026-10-02', 'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'wo_number' => 'WO-OUT', 'aircraft_registration' => 'PK-LQB', 'operator' => 'JT',
                'wo_category' => 'CBM', 'status' => 'Closed', 'act_station' => 'BDJ',
                'date' => '2026-10-02', 'created_at' => now(), 'updated_at' => now(),
            ],
        ]);

        DB::table('dmi_logs')->insert([
            [
                'dmi_number' => 'DMI-IN', 'aircraft_registration' => 'PK-WGA', 'aoc' => 'IW',
                'category' => 'CBM', 'status' => 'Closed', 'act_station' => 'PKU',
                'date' => '2026-10-03', 'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'dmi_number' => 'DMI-OUT', 'aircraft_registration' => 'PK-WGB', 'aoc' => 'IW',
                'category' => 'CBM', 'status' => 'Closed', 'act_station' => 'BTJ',
                'date' => '2026-10-03', 'created_at' => now(), 'updated_at' => now(),
            ],
        ]);

        $data = (new NsrdiPivotService)->build(Carbon::parse('2026-10-02'));

        // NSRDI JT: row sum is 10, so GRAND TOTAL / overview capacity MUST be 10 (not stale 15)
        $this->assertEquals(10.0, $data['aocs']['JT']['capacity']);
        $this->assertEquals(70.0, $data['aocs']['JT']['weekly_capacity']);
        $this->assertSame(NsrdiPivotService::STATION_ORDER, array_keys($data['aocs']['JT']['stations']));
        $this->assertSame(1, $data['aocs']['JT']['totals']['deploy'], 'NSRDI outside-18 stations must not count');
        $this->assertSame(1, $data['aocs']['JT']['totals']['closed']);

        // WO & DMI: outside-18 stations must not count in per-station or AOC totals
        $this->assertSame(NsrdiPivotService::STATION_ORDER, array_keys($data['wo_overview']['aocs']['JT']['stations']));
        $this->assertSame(1, $data['wo_overview']['aocs']['JT']['totals']['deploy']);
        $this->assertSame(1, $data['wo_overview']['aocs']['JT']['totals']['closed']);
        $this->assertSame(1, $data['wo_overview']['totals']['closed']);

        $this->assertSame(NsrdiPivotService::STATION_ORDER, array_keys($data['dmi_overview']['aocs']['IW']['stations']));
        $this->assertSame(1, $data['dmi_overview']['aocs']['IW']['totals']['deploy']);
        $this->assertSame(1, $data['dmi_overview']['aocs']['IW']['totals']['closed']);
        $this->assertSame(1, $data['dmi_overview']['totals']['closed']);

        $manager = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $manager->assignRole(RoleHelper::MANAGER);

        Livewire::actingAs($manager)->test(NsrdiPivot::class)->set('date', '2026-10-05')
            // Overview renders all 4 AOCs for WO and DMI even with 0 deploys
            ->assertSeeHtml('ov-wo-JT-CBM')
            ->assertSeeHtml('ov-wo-ID-CBM')
            ->assertSeeHtml('ov-wo-IU-CBM')
            ->assertSeeHtml('ov-wo-IW-CBM')
            ->assertSeeHtml('ov-dmi-JT-CBM')
            ->assertSeeHtml('ov-dmi-ID-CBM')
            ->assertSeeHtml('ov-dmi-IU-CBM')
            ->assertSeeHtml('ov-dmi-IW-CBM')
            // Per-AOC JT renders all 18 stations including 0-capacity PKU, but NOT BDJ/TKG/PNK
            ->call('setTab', 'JT')
            ->assertSeeHtml('np-JT-PKU')
            ->assertSeeHtml('wo-JT-HLP')
            ->assertSeeHtml('dmi-JT-PKU')
            ->assertDontSeeHtml('np-JT-BDJ')
            ->assertDontSeeHtml('wo-JT-BDJ')
            ->assertDontSeeHtml('dmi-JT-BTJ')
            // Target Matrix renders ONLY the 18 stations
            ->call('setTab', 'TARGET')
            ->assertSeeHtml('matrix-row-CGK')
            ->assertSeeHtml('matrix-row-PKU')
            ->assertDontSeeHtml('matrix-row-BDJ')
            ->assertDontSeeHtml('matrix-row-TKG')
            ->assertDontSeeHtml('matrix-row-PNK');

        // Scoped user within the 18 stations sees only their station
        $pic = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => 'HLP']);
        $pic->assignRole(RoleHelper::PIC_CABIN);
        Livewire::actingAs($pic)->test(NsrdiPivot::class)->set('date', '2026-10-05')
            ->call('setTab', 'JT')
            ->assertSeeHtml('wo-JT-HLP')
            ->assertDontSeeHtml('wo-JT-CGK')
            ->assertDontSeeHtml('dmi-JT-CGK');
    }
}
