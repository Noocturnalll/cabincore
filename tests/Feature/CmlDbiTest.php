<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\AircraftCleaning\DailyReport;
use App\Livewire\Modules\CmlLog\Index as CmlPage;
use App\Livewire\Modules\DailyBeautification\Index;
use App\Livewire\Modules\DailyReport\Index as DailyReportPage;
use App\Models\Aircraft;
use App\Models\AircraftCleaning;
use App\Models\CmlLog;
use App\Models\RoleTier;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Kpi\ModuleTiles;
use App\Services\Kpi\OperationalPivot;
use App\Services\Kpi\ReportPeriod;
use App\Support\CmlKind;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** DBI (Daily Beautification Inspection) is Cabin Maintenance: a CML that says so goes to the DBI tab, not into the CML figures. */
class CmlDbiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-14 10:00:00');
        $this->seed(RegistryPermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function manager(): User
    {
        $u = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => 'CGK']);
        $u->assignRole(RoleHelper::MANAGER);

        return $u;
    }

    private function cml(string $description, array $extra = []): CmlLog
    {
        return CmlLog::create($extra + [
            'aircraft_registration' => 'PK-LAT', 'station' => 'CGK', 'date' => '2026-10-13', 'status' => 'Closed', 'doc_type' => 'CML',
            'description' => $description,
        ]);
    }

    public function test_the_description_decides(): void
    {
        $this->assertSame('DBI', CmlKind::detect('BEAUTIFICATION INSPECTION DAILY HAS BEEN PERFORMED'));
        $this->assertSame('DBI', CmlKind::detect('IAW AMM 25-00-00 PERFORMED DAILY CHECK BEAUTIFICATION INSPECTION HAS BEEN C/O'));
        $this->assertSame('DBI', CmlKind::detect('dbi performed, all ok'));
        $this->assertSame('DBI', CmlKind::detect('DBI: seat cover cleaned'));
        $this->assertSame('CML', CmlKind::detect('WINDOW LIGHT SN. 21-30ABC ALWAYS ILLUMINATE'));
        $this->assertSame('CML', CmlKind::detect('GDBIN CONNECTOR REPLACED'), 'DBI must be a word of its own');
        $this->assertSame('CML', CmlKind::detect(null));
    }

    public function test_saving_a_cml_classifies_it_and_clears_a_label_that_is_not_a_station(): void
    {
        $dbi = $this->cml('BEAUTIFICATION INSPECTION DAILY HAS BEEN PERFORMED');
        $defect = $this->cml('PROBLEM TRANSFER TO AFML (WINDOW LIGHT)', ['station' => 'DBI']);

        $this->assertSame('DBI', $dbi->fresh()->kind);
        $this->assertSame('CML', $defect->fresh()->kind, 'a defect found during a DBI is still a CML defect');
        $this->assertNull($defect->fresh()->station, '"DBI" in the station cell is a label, not a station');
    }

    public function test_rows_written_in_bulk_are_classified_by_the_archive_run(): void
    {
        DB::table('cml_logs')->insert([
            ['aircraft_registration' => 'PK-A', 'date' => '2026-10-13', 'status' => 'Closed', 'station' => 'DBI', 'description' => 'BEAUTIFICATION INSPECTION DAILY', 'created_at' => now(), 'updated_at' => now()],
            ['aircraft_registration' => 'PK-B', 'date' => '2026-10-13', 'status' => 'Closed', 'station' => 'DBI', 'description' => 'LAMP REPLACED', 'created_at' => now(), 'updated_at' => now()],
        ]);

        CmlKind::sync();

        $rows = DB::table('cml_logs')->orderBy('id')->get(['kind', 'station']);
        $this->assertSame(['DBI', 'CML'], $rows->pluck('kind')->all());
        $this->assertSame([null, null], $rows->pluck('station')->all());
    }

    public function test_the_cml_page_keeps_the_two_lists_apart(): void
    {
        $this->cml('BEAUTIFICATION INSPECTION DAILY HAS BEEN PERFORMED');
        $this->cml('BEAUTIFICATION INSPECTION DAILY HAS BEEN PERFORMED', ['aircraft_registration' => 'PK-LAU']);
        $this->cml('SEAT BELT REPLACED');

        $page = Livewire::actingAs($this->manager())->test(CmlPage::class);
        $this->assertSame(1, $page->viewData('logs')->total(), 'CML list: the defect only');
        $this->assertSame(2, $page->viewData('dbiCount'));

        $page->call('setTab', 'dbi');
        $this->assertSame(2, $page->viewData('logs')->total(), 'DBI tab: the two inspections');
    }

    public function test_the_daily_report_has_a_dbi_tab(): void
    {
        // the Daily Report lists what is older than the active day
        $this->cml('BEAUTIFICATION INSPECTION DAILY HAS BEEN PERFORMED', ['date' => '2026-10-10']);
        $this->cml('SEAT BELT REPLACED', ['date' => '2026-10-10']);
        $this->cml('SEAT COVER TORN', ['date' => '2026-10-10']);

        $page = Livewire::actingAs($this->manager())->test(DailyReportPage::class)->call('setTab', 'cml');
        $this->assertSame(2, $page->viewData('logs')->total());

        $page->call('setTab', 'dbi');
        $this->assertSame(1, $page->viewData('logs')->total());
    }

    public function test_dashboard_figures_do_not_count_a_dbi_as_a_cml_and_show_it_on_its_own(): void
    {
        $this->cml('BEAUTIFICATION INSPECTION DAILY HAS BEEN PERFORMED');
        $this->cml('BEAUTIFICATION INSPECTION DAILY HAS BEEN PERFORMED', ['aircraft_registration' => 'PK-LAU', 'status' => 'Open']);
        $this->cml('SEAT BELT REPLACED');

        $period = ReportPeriod::day(Carbon::parse('2026-10-13'));
        $pivot = app(OperationalPivot::class)->build($this->manager(), $period);
        $this->assertSame(1, $pivot['rows']['CGK']['cml']['total']);
        $this->assertSame(['total' => 2, 'closed' => 1, 'open' => 1, 'rate' => 50.0], $pivot['rows']['CGK']['dbi']);
        $this->assertSame('DBI', $pivot['blocks']['dbi']);

        $tiles = collect(app(ModuleTiles::class)->build($this->manager(), $period))->flatten(1)->keyBy('key');
        $this->assertSame('1', $tiles['cml']['value']);
    }

    public function test_dbi_is_not_aiec_work(): void
    {
        foreach (['Transit', 'DCI', 'DBI'] as $i => $type) {
            DB::table('aircraft_cleanings')->insert(['aircraft_registration' => 'PK-C'.$i, 'date' => '2026-10-10', 'shift' => 'Pagi', 'type' => $type, 'status' => 'Closed', 'station' => 'CGK', 'created_at' => now(), 'updated_at' => now()]);
        }

        $this->assertSame(['DCI', 'Transit'], AircraftCleaning::aiec()->orderBy('type')->pluck('type')->all());

        // the AIEC daily report lists every cleaning type except DBI
        $page = Livewire::actingAs($this->manager())->test(DailyReport::class);
        $this->assertSame(2, $page->viewData('logs')->total());
        $this->assertStringNotContainsString('wire:click="setCleaningType(\'DBI\')"', $page->html());

        // while the Cabin Maintenance DBI page still has it
        $dbi = Livewire::actingAs($this->manager())->test(Index::class);
        $this->assertSame(1, $dbi->viewData('cleanings')->total());
    }

    public function test_dbi_module_pulls_from_cml_and_daily_report_wo_and_exports_excel(): void
    {
        CmlLog::create([
            'aircraft_registration' => 'PK-CML',
            'date' => '2026-10-11',
            'no_doc' => 'C037029',
            'description' => 'BEAUTIFICATION INSPECTION DAILY HAS BEEN PERFORMED',
            'station' => 'CGK',
            'task_type' => 'DBI',
            'status' => 'Closed',
            'mp1' => 'Budi',
            'start_perform' => '08:00',
            'finish_perform' => '09:00',
        ]);

        DB::table('cml_logs')->insert([
            'aircraft_registration' => 'PK-BLK',
            'date' => '2026-10-12',
            'no_doc' => 'C037030',
            'kind' => CmlKind::CML,
            'description' => 'BEAUTIFICATION INSPECTION BULK',
            'station' => 'HLP',
            'status' => 'Open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        WoLog::create([
            'aircraft_registration' => 'PK-WOO',
            'date' => '2026-10-13',
            'wo_number' => 'WO-DBI-901',
            'description' => 'PERFORMED DBI CABIN INSPECTION',
            'act_station' => 'SUB',
            'man_power' => '2',
            'man_hour' => '1.5',
        ]);

        AircraftCleaning::create([
            'aircraft_registration' => 'PK-MNL',
            'date' => '2026-10-14',
            'shift' => 'Pagi',
            'type' => 'DBI',
            'status' => 'Closed',
            'station' => 'CGK',
        ]);

        $component = Livewire::actingAs($this->manager())->test(Index::class);

        $component->call('syncFromSources')
            ->assertDispatched('notify');

        $counts = $component->viewData('sourceCounts');
        $this->assertSame(['all' => 4, 'cml' => 2, 'wo' => 1, 'manual' => 1], $counts);

        $component->assertSee('C037029')
            ->assertSee('C037030')
            ->assertSee('WO-DBI-901')
            ->assertSee('PK-MNL');

        $component->call('setSourceTab', 'cml');
        $this->assertSame(2, $component->viewData('cleanings')->total());

        $component->call('setSourceTab', 'wo')
            ->assertSee('WO-DBI-901')
            ->assertDontSee('C037029');
        $this->assertSame(1, $component->viewData('cleanings')->total());

        $component->call('setSourceTab', 'manual')
            ->assertSee('PK-MNL');
        $this->assertSame(1, $component->viewData('cleanings')->total());

        $component->call('setSourceTab', 'all')
            ->set('stationFilter', 'SUB');
        $this->assertSame(1, $component->viewData('cleanings')->total());

        $component->set('stationFilter', '')
            ->set('statusFilter', 'Open');
        $this->assertSame(1, $component->viewData('cleanings')->total());

        $component->set('statusFilter', '')
            ->set('search', 'WO-DBI-901');
        $this->assertSame(1, $component->viewData('cleanings')->total());

        $component->call('resetDbiFilters')
            ->call('exportExcel')
            ->assertFileDownloaded();
    }

    public function test_dbi_ron_tab_counts_distinct_ron_aircraft_per_night_and_station(): void
    {
        Aircraft::create(['registration' => 'PK-RON1', 'tipe' => 'A320', 'maskapai' => 'Batik Air', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-RON2', 'tipe' => 'B737', 'maskapai' => 'Lion Air', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-RON3', 'tipe' => 'ATR72', 'maskapai' => 'Wings Air', 'status' => 'Aktif']);

        // Night 2026-10-13 @ CGK: PK-RON1 has TWO DBI entries (CML + Manual) -> MUST count as 1 RON aircraft (dbi_count = 2)
        CmlLog::create([
            'aircraft_registration' => 'PK-RON1',
            'date' => '2026-10-13',
            'no_doc' => 'C040001',
            'description' => 'BEAUTIFICATION INSPECTION DAILY PERFORMED',
            'station' => 'CGK',
            'task_type' => 'DBI',
            'status' => 'Closed',
            'mp1' => 'Andi',
            'start_perform' => '22:00',
            'finish_perform' => '23:00',
        ]);
        AircraftCleaning::create([
            'aircraft_registration' => 'PK-RON1',
            'date' => '2026-10-13',
            'shift' => 'Night',
            'type' => 'DBI',
            'status' => 'Open',
            'station' => 'CGK',
            'ref_no' => 'MNL-DBI-1',
        ]);

        // Night 2026-10-13 @ CGK: PK-RON2 via WO -> 2nd RON aircraft at CGK
        WoLog::create([
            'aircraft_registration' => 'PK-RON2',
            'date' => '2026-10-13',
            'wo_number' => 'WO-DBI-102',
            'description' => 'PERFORMED DBI CHECK',
            'act_station' => 'CGK',
        ]);

        // Night 2026-10-13 @ SUB: PK-RON3 -> 1 RON aircraft at SUB
        CmlLog::create([
            'aircraft_registration' => 'PK-RON3',
            'date' => '2026-10-13',
            'no_doc' => 'C040003',
            'description' => 'DBI PERFORMED ALL OK',
            'station' => 'SUB',
            'task_type' => 'DBI',
            'status' => 'Closed',
        ]);

        // Night 2026-10-12 @ CGK: PK-RON1 -> separate night counts as another RON night
        CmlLog::create([
            'aircraft_registration' => 'PK-RON1',
            'date' => '2026-10-12',
            'no_doc' => 'C039999',
            'description' => 'DBI PERFORMED ALL OK',
            'station' => 'CGK',
            'task_type' => 'DBI',
            'status' => 'Closed',
        ]);

        $page = Livewire::actingAs($this->manager())
            ->test(Index::class)
            ->call('setMainTab', 'ron')
            ->assertOk()
            ->assertSee('Rekap Harian Pesawat RON')
            ->assertSee('Detail Daftar Pesawat RON')
            ->assertSee('PK-RON1')
            ->assertSee('PK-RON2')
            ->assertSee('PK-RON3');

        $summary = $page->viewData('ronSummary');
        $this->assertSame(4, $summary['total_ron']);
        $this->assertSame(3, $summary['unique_aircraft']);
        $this->assertSame(2, $summary['total_nights']);
        $this->assertSame(2.0, $summary['avg_per_night']);
        $this->assertSame('CGK', $summary['top_station']);
        $this->assertSame(3, $summary['top_station_count']);

        $stationCounts = $page->viewData('ronStationCounts');
        $this->assertSame(['CGK' => 3, 'SUB' => 1], $stationCounts);

        // Verify PK-RON1 on 2026-10-13 @ CGK merged 2 DBI logs into 1 RON row with status Open (since 1 entry is Open)
        $ronRows = collect($page->viewData('ronRows')->items());
        $ron1 = $ronRows->firstWhere('key', '2026-10-13|CGK|PK-RON1');
        $this->assertNotNull($ron1);
        $this->assertSame(2, $ron1['dbi_count']);
        $this->assertSame('Open', $ron1['status']);
        $this->assertSame('Batik Air', $ron1['airline']);
        $this->assertSame('A320', $ron1['aircraft_type']);

        // Verify daily recap counts
        $daily = $page->viewData('ronDailyRecap');
        $cgk13 = $daily->first(fn (array $d): bool => $d['date'] === '2026-10-13' && $d['station'] === 'CGK');
        $this->assertSame(2, $cgk13['ron_count']);
        $this->assertSame(3, $cgk13['dbi_count']);
        $this->assertSame(['PK-RON1', 'PK-RON2'], $cgk13['aircraft_list']);

        // Filter by station CGK & date 2026-10-13
        $page->call('selectStation', 'CGK')
            ->call('setDate', '2026-10-13')
            ->assertSee('PK-RON1')
            ->assertSee('PK-RON2')
            ->assertDontSee('PK-RON3');
        $this->assertSame(2, $page->viewData('ronSummary')['total_ron']);

        // Clear date filter
        $page->call('clearDateFilter');
        $this->assertSame(3, $page->viewData('ronSummary')['total_ron']);

        // Verify View-Only user can browse and filter the RON tab without 403
        $viewPerm = Permission::findOrCreate('menu.production', 'web');
        $viewerRole = Role::findOrCreate('DBI RON Observer', 'web');
        $viewerRole->givePermissionTo($viewPerm);
        RoleTier::create([
            'role_id' => $viewerRole->id,
            'tier_level' => 1,
            'tier_name' => 'Observer',
            'is_view_only' => true,
            'sta_scope_mode' => RoleTier::SCOPE_ALL,
            'is_active' => true,
        ]);
        $viewer = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $viewer->assignRole($viewerRole);

        Livewire::actingAs($viewer)
            ->test(Index::class)
            ->call('setMainTab', 'ron')
            ->assertOk()
            ->call('selectStation', 'CGK')
            ->assertOk()
            ->call('setDate', '2026-10-13')
            ->assertOk();
    }
}
