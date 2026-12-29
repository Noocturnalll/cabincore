<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Reports\DocumentAccuracy as DocumentAccuracyPage;
use App\Livewire\Reports\Executive;
use App\Livewire\Reports\Insights;
use App\Livewire\Reports\Kpi;
use App\Livewire\Reports\KpiDashboard;
use App\Livewire\Reports\Summary;
use App\Models\AircraftCleaning;
use App\Models\CmlLog;
use App\Models\ComplianceEntry;
use App\Models\DailyJobAssignment;
use App\Models\DocumentAccuracy;
use App\Models\LgtRecord;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Kpi\KpiScorecard;
use App\Services\Reports\ProductionExecutiveService;
use App\Services\Reports\ProductionSummaryService;
use App\Support\CmlKind;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AnalyticsAndReportingAccuracyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
    }

    private function manager(): User
    {
        $user = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $user->assignRole(RoleHelper::MANAGER);

        return $user;
    }

    public function test_kpi_scorecard_computes_compliance_lgt_and_aircraft_healthy_using_real_columns(): void
    {
        ComplianceEntry::create([
            'entry_id' => 'CMP-ACC-001',
            'unit' => 'AIEC',
            'station' => 'CGK',
            'work_date' => '2026-10-14',
            'shift' => 'PAGI',
            'url_brf' => 'https://example.com/briefing.jpg',
            'url_5r' => 'https://example.com/5r.jpg',
        ]);

        LgtRecord::create([
            'work_date' => '2026-10-14',
            'station' => 'CGK',
            'aircraft_registration' => 'PK-LGT',
            'aoc' => 'BATIK AIR',
            'cbm_status' => 'CLOSED',
            'aiec_status' => 'CLOSED',
        ]);

        AircraftCleaning::create([
            'aircraft_registration' => 'PK-HL1',
            'aircraft_type' => 'A320',
            'date' => '2026-10-14',
            'station' => 'CGK',
            'shift' => 'Pagi',
            'type' => 'DCI',
            'status' => 'Closed',
            'operator' => 'BATIK AIR',
            'man_power' => 4,
            'man_hour' => 2.0,
        ]);

        NsrdiLog::create([
            'aircraft_registration' => 'PK-NS1',
            'nsrdi_number' => 'NSRDI-NULLPLAN-01',
            'plan_date' => null,
            'report_date' => '2026-10-14',
            'category' => 'CBM',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'aoc' => 'JT',
            'status' => 'Closed',
            'description' => 'Armrest loose',
            'is_submitted' => true,
        ]);

        CmlLog::create([
            'aircraft_registration' => 'PK-CM1',
            'station' => 'CGK',
            'date' => '2026-10-14',
            'operator' => 'LION AIR',
            'status' => 'Closed',
            'doc_type' => 'CML',
            'kind' => CmlKind::CML,
            'description' => 'Seat cushion repair',
        ]);

        CmlLog::create([
            'aircraft_registration' => 'PK-AF1',
            'station' => 'CGK',
            'date' => '2026-10-14',
            'operator' => 'LION AIR',
            'status' => 'Closed',
            'doc_type' => 'AFML',
            'kind' => CmlKind::AFML,
            'description' => 'AFML entry excluded from CML count',
        ]);

        $scorecard = app(KpiScorecard::class)->build(
            2026,
            ['deputy', 'onduty', 'station', 'cleaning'],
            null,
            12
        );

        $this->assertEquals(100.0, $scorecard['station']['kpis']['daily_briefing']['months'][10]['value']);
        $this->assertGreaterThan(0, $scorecard['station']['kpis']['daily_5r_checklist']['months'][10]['value']);
        $this->assertGreaterThan(0, $scorecard['cleaning']['kpis']['aiec_5r_briefing']['months'][10]['value']);
        $this->assertEquals(100.0, $scorecard['cleaning']['kpis']['batik_lgt_improvement']['months'][10]['value']);
        $this->assertGreaterThan(0, $scorecard['deputy']['kpis']['aircraft_healthy']['months'][10]['value']);
        $this->assertEquals(1, $scorecard['onduty']['kpis']['nsrdi_closure']['months'][10]['value']);

        $periodReport = app(KpiScorecard::class)->buildPeriodReport(
            'month',
            2026,
            10,
            4,
            null,
            ['deputy', 'onduty', 'station', 'cleaning']
        );

        $this->assertSame(1, $periodReport['division_summary']['cml']['total']);
    }

    public function test_production_summary_and_executive_include_unsubmitted_logs_and_ignore_painting_date_for_cbm_latest(): void
    {
        $dja = DailyJobAssignment::create([
            'task_id' => 'TASK-UNSUB-01',
            'aircraft_registration' => 'PK-UN1',
            'date' => '2026-10-14',
            'job_type' => 'R01/WO',
            'station' => 'CGK',
            'description' => 'Unsubmitted WO test',
        ]);

        $deletedDja = DailyJobAssignment::create([
            'task_id' => 'TASK-DEL-01',
            'aircraft_registration' => 'PK-DEL',
            'date' => '2026-10-14',
            'job_type' => 'R01/WO',
            'station' => 'CGK',
            'description' => 'Soft deleted DJA test',
        ]);
        $deletedDja->delete();

        WoLog::create([
            'dja_id' => $dja->id,
            'wo_number' => 'WO-UNSUB-001',
            'aircraft_registration' => 'PK-UN1',
            'act_station' => 'CGK',
            'plan_station' => 'CGK',
            'date' => '2026-10-14 00:00:00',
            'status' => 'Open',
            'is_submitted' => false,
            'description' => 'Cabin light repair',
            'man_hour' => 1.5,
        ]);

        WoLog::create([
            'dja_id' => $deletedDja->id,
            'wo_number' => 'WO-DELETED-001',
            'aircraft_registration' => 'PK-DEL',
            'act_station' => 'CGK',
            'plan_station' => 'CGK',
            'date' => '2026-10-14 00:00:00',
            'status' => 'Open',
            'is_submitted' => false,
            'description' => 'Should be excluded',
        ]);

        DB::table('dmi_logs')->insert([
            'dja_id' => $dja->id,
            'dmi_number' => 'DMI-UNSUB-001',
            'aircraft_registration' => 'PK-UN1',
            'act_station' => 'CGK',
            'plan_station' => 'CGK',
            'date' => '2026-10-14',
            'status' => 'Open',
            'is_submitted' => false,
            'description' => 'Seat belt check',
            'man_hour' => 2.0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        NsrdiLog::create([
            'aircraft_registration' => 'PK-CBM1',
            'nsrdi_number' => 'NSRDI-CBM-001',
            'plan_date' => '2026-10-14',
            'category' => 'CBM',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'aoc' => 'JT',
            'status' => 'Closed',
            'description' => 'CBM task',
            'is_submitted' => true,
        ]);

        NsrdiLog::create([
            'aircraft_registration' => 'PK-PNT1',
            'nsrdi_number' => 'NSRDI-PNT-001',
            'plan_date' => '2026-11-25',
            'category' => 'PAINTING',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'aoc' => 'ID',
            'status' => 'Closed',
            'description' => 'Painting task later date',
            'is_submitted' => true,
        ]);

        $summaryService = app(ProductionSummaryService::class);
        $this->assertSame('2026-10-14', $summaryService->getLatestReportDate());

        $summary = $summaryService->getSummaryReport('daily');
        $this->assertSame(1, $summary['kpis']['wo']['total']);
        $this->assertSame(1, $summary['kpis']['dmi']['total']);
        $this->assertSame(1, $summary['kpis']['nsrdi']['total']);
        $this->assertSame(3, $summary['kpis']['consolidated']['total']);

        $exec = app(ProductionExecutiveService::class)->getProductionReport('2026-10-14', '2026-10-14');
        $this->assertSame(3, $exec['kpis']['cbm']['total']);
        $this->assertGreaterThanOrEqual(3.5, $exec['kpis']['man_hours']);
    }

    public function test_report_pages_auto_snap_to_latest_data_period_and_render_without_parenthetical_ui_labels(): void
    {
        Carbon::setTestNow('2026-12-27 10:00:00');

        try {
            $user = $this->manager();
            $this->actingAs($user);

            WoLog::create([
                'wo_number' => 'WO-SNAP-001',
                'aircraft_registration' => 'PK-SN1',
                'act_station' => 'CGK',
                'plan_station' => 'CGK',
                'date' => '2026-10-14 00:00:00',
                'status' => 'Closed',
                'description' => 'Cabin panel fix',
                'man_hour' => 2.5,
            ]);

            DocumentAccuracy::create([
                'work_date' => '2026-09-30',
                'station' => 'CGK',
                'cml_reported' => 10,
                'nsrdi_reported' => 5,
                'cml_missed' => 1,
                'nsrdi_missed' => 0,
            ]);

            LgtRecord::create([
                'work_date' => '2026-10-14',
                'station' => 'CGK',
                'aircraft_registration' => 'PK-SNL',
                'aoc' => 'BATIK AIR',
                'cbm_status' => 'CLOSED',
                'aiec_status' => 'CLOSED',
            ]);

            Livewire::test(Summary::class)
                ->assertSee('DJA Matching Rate')
                ->assertDontSee('General (All Stations)');

            Livewire::test(Executive::class)
                ->assertSee('All Stations')
                ->assertDontSee('General (All Stations)');

            Livewire::test(Kpi::class)
                ->assertSet('date', '2026-10-14')
                ->assertSee('Kapasitas Available Man-Hours per Unit Kerja')
                ->assertSee('2.5 jam');

            Livewire::test(DocumentAccuracyPage::class)
                ->assertSet('date', '2026-09-30')
                ->assertSee('Checklist eMRO Manual');

            Livewire::test(Insights::class)
                ->assertSet('date', '2026-10-14')
                ->assertSee('Man-hour CML');

            Livewire::test(KpiDashboard::class)
                ->assertSet('date', '2026-10-14')
                ->assertSee('Aircraft Cleaning AIEC');
        } finally {
            Carbon::setTestNow();
        }
    }
}
