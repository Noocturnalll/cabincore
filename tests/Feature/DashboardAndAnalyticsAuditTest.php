<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Dashboard;
use App\Livewire\Reports\ComplianceQuality;
use App\Livewire\Reports\Executive;
use App\Livewire\Reports\Summary;
use App\Models\AcscInspection;
use App\Models\Aircraft;
use App\Models\AttendanceRecord;
use App\Models\CbmStation;
use App\Models\ComplianceEntry;
use App\Models\DailyJobAssignment;
use App\Models\FumigationWo;
use App\Models\IctFinding;
use App\Models\RosterEntry;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Kpi\OperationalInsights;
use App\Services\Kpi\ReportPeriod;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardAndAnalyticsAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
    }

    private function makeUser(string $role, ?string $station = null): User
    {
        $user = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
            'station' => $station,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_dashboard_shows_real_quality_attendance_fumigation_compliance_and_national_sta_overview(): void
    {
        $manager = $this->makeUser(RoleHelper::MANAGER);
        $today = now()->toDateString();

        CbmStation::updateOrCreate(['station_code' => 'CGK'], ['station_name' => 'CGK', 'korhub' => RoleHelper::KORHUB_1, 'status' => 'Aktif']);
        CbmStation::updateOrCreate(['station_code' => 'SUB'], ['station_name' => 'SUB', 'korhub' => RoleHelper::KORHUB_3, 'status' => 'Aktif']);

        $insp = AcscInspection::create([
            'ac_reg' => 'PK-Q1',
            'operator' => 'BATIK AIR',
            'aoc' => 'ID',
            'sta_sector' => 'CGK',
            'date' => $today,
            'score_total' => 88.5,
            'grade' => 'B',
        ]);
        $insp->defects()->create(['area' => 'CABIN', 'doc_type' => 'NSRDI', 'status' => 'Open', 'description' => 'Seat torn']);

        RosterEntry::create([
            'work_date' => $today,
            'station' => 'CGK',
            'employee_id' => 'E001',
            'employee_name' => 'Staff CGK',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);
        RosterEntry::create([
            'work_date' => $today,
            'station' => 'SUB',
            'employee_id' => 'E002',
            'employee_name' => 'Staff SUB',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);
        AttendanceRecord::create([
            'employee_nik' => 'E001',
            'employee_name' => 'Staff CGK',
            'station' => 'CGK',
            'work_date' => $today,
            'status_code' => 'H',
            'status_group' => 'hadir',
        ]);

        Aircraft::create(['registration' => 'PK-FUM', 'maskapai' => 'BATIK AIR', 'tipe' => 'A320', 'status' => 'Aktif']);
        FumigationWo::create([
            'wo_number' => 'WO-FUM-1',
            'aircraft_registration' => 'PK-FUM',
            'operator' => 'ID',
            'station' => 'CGK',
            'date' => now()->subDays(40)->toDateString(),
            'status' => 'Closed',
        ]);

        ComplianceEntry::create([
            'entry_id' => 'CMP-TEST-001',
            'unit' => 'CBM',
            'station' => 'CGK',
            'work_date' => now()->subDay()->toDateString(),
            'shift' => 'PAGI',
            'url_5r' => 'https://example.com/5r.jpg',
            'url_att' => 'https://example.com/att.jpg',
            'url_brf' => 'https://example.com/brf.jpg',
        ]);

        app(DashboardSummarySyncService::class)->invalidateAll();

        Livewire::actingAs($manager)
            ->test(Dashboard::class)
            ->assertOk()
            ->assertSee('Avg ACSC Score')
            ->assertSee('88.5%')
            ->assertSee('Open: 1')
            ->assertSee('Daily Attendance Today')
            ->assertSee('1 STA Reported')
            ->assertSee('1 STA Missing')
            ->assertSee('Fumigation Interval')
            ->assertSee('Overdue: 1')
            ->assertSee('Briefing &amp; 5R Compliance', false)
            ->assertSee('Status Input Laporan STA')
            ->assertSee('Nasional');
    }

    public function test_dashboard_scopes_open_ict_and_qaa_findings_to_korhub_stations(): void
    {
        CbmStation::updateOrCreate(['station_code' => 'CGK'], ['station_name' => 'CGK', 'korhub' => RoleHelper::KORHUB_1, 'status' => 'Aktif']);
        CbmStation::updateOrCreate(['station_code' => 'KNO'], ['station_name' => 'KNO', 'korhub' => RoleHelper::KORHUB_2, 'status' => 'Aktif']);

        $korhub1 = $this->makeUser(RoleHelper::KORHUB_1, 'CGK');

        IctFinding::create([
            'category' => 'PI',
            'date' => now()->toDateString(),
            'no_finding' => 'ICT-CGK-01',
            'operator' => 'JT',
            'aircraft_registration' => 'PK-C1',
            'station' => 'CGK',
            'defect_description' => 'In scope',
            'status' => 'Open',
        ]);
        IctFinding::create([
            'category' => 'PI',
            'date' => now()->toDateString(),
            'no_finding' => 'ICT-KNO-99',
            'operator' => 'JT',
            'aircraft_registration' => 'PK-K9',
            'station' => 'KNO',
            'defect_description' => 'Out of scope',
            'status' => 'Open',
        ]);
        IctFinding::create([
            'category' => 'QAA',
            'date' => now()->toDateString(),
            'no_finding' => 'QAA-CGK-01',
            'operator' => 'ID',
            'aircraft_registration' => 'PK-Q1',
            'station' => 'CGK',
            'defect_description' => 'QAA in scope',
            'status' => 'Open',
        ]);
        IctFinding::create([
            'category' => 'QAA',
            'date' => now()->toDateString(),
            'no_finding' => 'QAA-KNO-99',
            'operator' => 'ID',
            'aircraft_registration' => 'PK-Q9',
            'station' => 'KNO',
            'defect_description' => 'QAA out of scope',
            'status' => 'Open',
        ]);

        app(DashboardSummarySyncService::class)->invalidateAll();

        $component = Livewire::actingAs($korhub1)
            ->test(Dashboard::class)
            ->assertOk();

        $this->assertSame(['ICT-CGK-01'], $component->viewData('openIctFindings')->pluck('no_finding')->all());
        $this->assertSame(['QAA-CGK-01'], $component->viewData('openQaaFindings')->pluck('no_finding')->all());
    }

    public function test_operational_insights_sql_aging_buckets_are_exact(): void
    {
        $dja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-A',
            'date' => today()->toDateString(),
            'task_id' => 'TASK-AGE-1',
            'job_type' => 'R01/WO',
            'description' => 'Aging bucket check',
            'station' => 'CGK',
        ]);

        WoLog::create(['dja_id' => $dja->id, 'wo_number' => 'A1', 'aircraft_registration' => 'PK-A', 'status' => 'Open', 'date' => today()->subDays(2)->toDateString(), 'act_station' => 'CGK']);
        WoLog::create(['dja_id' => $dja->id, 'wo_number' => 'A2', 'aircraft_registration' => 'PK-A', 'status' => 'Open', 'date' => today()->subDays(5)->toDateString(), 'act_station' => 'CGK']);
        WoLog::create(['dja_id' => $dja->id, 'wo_number' => 'A3', 'aircraft_registration' => 'PK-A', 'status' => 'Open', 'date' => today()->subDays(10)->toDateString(), 'act_station' => 'CGK']);
        WoLog::create(['dja_id' => $dja->id, 'wo_number' => 'A4', 'aircraft_registration' => 'PK-A', 'status' => 'Open', 'date' => today()->subDays(20)->toDateString(), 'act_station' => 'CGK']);
        WoLog::create(['dja_id' => $dja->id, 'wo_number' => 'A5', 'aircraft_registration' => 'PK-A', 'status' => 'Closed', 'date' => today()->subDays(20)->toDateString(), 'act_station' => 'CGK']);

        $data = app(OperationalInsights::class)->build(ReportPeriod::of('month', Carbon::now()), ['CGK']);

        $this->assertSame(1, $data['aging']['0-3 hari']['wo']);
        $this->assertSame(1, $data['aging']['4-7 hari']['wo']);
        $this->assertSame(1, $data['aging']['8-14 hari']['wo']);
        $this->assertSame(1, $data['aging']['>14 hari']['wo']);
    }

    public function test_reports_summary_and_executive_enforce_scope_and_cache(): void
    {
        CbmStation::updateOrCreate(['station_code' => 'CGK'], ['station_name' => 'CGK', 'korhub' => RoleHelper::KORHUB_1, 'status' => 'Aktif']);
        CbmStation::updateOrCreate(['station_code' => 'KNO'], ['station_name' => 'KNO', 'korhub' => RoleHelper::KORHUB_2, 'status' => 'Aktif']);

        $korhub1 = $this->makeUser(RoleHelper::KORHUB_1, 'CGK');

        $summaryComponent = Livewire::actingAs($korhub1)
            ->test(Summary::class)
            ->assertOk()
            ->set('selectedStation', 'KNO')
            ->assertSet('selectedStation', '');

        $stationsList = $summaryComponent->viewData('stationsList');
        $this->assertArrayHasKey('CGK', $stationsList);
        $this->assertArrayNotHasKey('KNO', $stationsList);

        Livewire::actingAs($korhub1)
            ->test(Executive::class)
            ->assertOk()
            ->call('setPillar', 'cbm')
            ->call('setPillar', 'painting')
            ->call('setPillar', 'cleaning')
            ->call('setPillar', 'all');
    }

    public function test_compliance_quality_analytics_renders_all_tabs_enforces_scope_and_blocks_unauthorized(): void
    {
        $manager = $this->makeUser(RoleHelper::MANAGER);
        $korhub1 = $this->makeUser(RoleHelper::KORHUB_1, 'CGK');
        $plainUser = User::factory()->create(['status' => 'active', 'is_default_password' => false]);

        $this->actingAs($plainUser)
            ->get(route('reports.compliance-quality'))
            ->assertForbidden();

        CbmStation::updateOrCreate(['station_code' => 'CGK'], ['station_name' => 'CGK', 'korhub' => RoleHelper::KORHUB_1, 'status' => 'Aktif']);
        CbmStation::updateOrCreate(['station_code' => 'KNO'], ['station_name' => 'KNO', 'korhub' => RoleHelper::KORHUB_2, 'status' => 'Aktif']);

        $dja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-CQ1',
            'date' => today()->subDays(35)->toDateString(),
            'task_id' => 'TASK-CQ-1',
            'job_type' => 'R01/WO',
            'description' => 'Compliance quality check',
            'station' => 'CGK',
        ]);

        WoLog::create([
            'dja_id' => $dja->id,
            'wo_number' => 'WO-CQ-1',
            'aircraft_registration' => 'PK-CQ1',
            'act_station' => 'CGK',
            'status' => 'Open',
            'date' => today()->subDays(35)->toDateString(),
            'hold_reason_category' => 'NS',
            'is_submitted' => true,
        ]);

        AcscInspection::create([
            'ac_reg' => 'PK-CQ1',
            'operator' => 'LION AIR',
            'aoc' => 'JT',
            'sta_sector' => 'CGK',
            'date' => today()->toDateString(),
            'score_total' => 91.0,
            'grade' => 'A',
        ]);

        Livewire::actingAs($manager)
            ->test(ComplianceQuality::class)
            ->assertOk()
            ->assertSee('Compliance &amp; Quality Analytics', false)
            ->assertSee('Unified STA Compliance Matrix')
            ->assertSee('CGK')
            ->assertSee('KNO')
            ->call('setTab', 'quality')
            ->assertSee('AC Surveillance by AOC')
            ->assertSee('Fumigation Interval by Airline')
            ->assertSee('91.0')
            ->call('setTab', 'aging')
            ->assertSee('Cross-Module Open Aging Matrix')
            ->assertSee('NS');

        $scoped = Livewire::actingAs($korhub1)
            ->test(ComplianceQuality::class)
            ->assertOk()
            ->set('station', 'KNO')
            ->assertSet('station', '');

        $rows = $scoped->viewData('analytics')['sta_compliance']['rows'];
        $stationCodes = array_column($rows, 'station');
        $this->assertContains('CGK', $stationCodes);
        $this->assertNotContains('KNO', $stationCodes);
    }
}
