<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\AircraftCondition;
use App\Models\AcscInspection;
use App\Models\Aircraft;
use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\IctFinding;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\SelfAudit;
use App\Models\SelfAuditDefect;
use App\Models\User;
use App\Services\Inspection\AircraftConditionScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AircraftConditionScoringTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => RoleHelper::SUPER_ADMIN]);
        $perm = Permission::firstOrCreate(['name' => 'menu.production']);
        $role->givePermissionTo($perm);

        $this->user = User::factory()->create([
            'station' => 'CGK',
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $this->user->assignRole($role);
    }

    public function test_scoring_combines_all_six_sources_applies_open_and_overdue_penalties_and_deduplicates_docs(): void
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        Aircraft::create([
            'registration' => 'PK-TEST1',
            'tipe' => 'B738',
            'maskapai' => 'LION AIR',
            'status' => 'Aktif',
        ]);

        AcscInspection::create([
            'ac_reg' => 'PK-TEST1',
            'operator' => 'LION AIR',
            'type' => 'B738',
            'aoc' => 'LION AIR',
            'date' => $today,
            'score_total' => 92.0,
            'grade' => 'A',
        ]);

        SelfAudit::create([
            'no_rec' => 'SA-COND-001',
            'audit_type' => SelfAudit::TYPE_AIRCRAFT,
            'plan_date' => $today,
            'ac_reg' => 'PK-TEST1',
            'score' => 96.0,
            'status' => 'Passed',
        ]);

        $dja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-TEST1',
            'date' => $today,
            'task_id' => 'TASK-COND-1',
            'job_type' => 'AOC/NSRDI',
            'description' => 'Active NSRDI & DMI test',
            'station' => 'CGK',
        ]);

        // 1 Closed NSRDI + 1 Open (non-overdue) + 1 Overdue NSRDI -> rate 1/3 = 33.33, penalty 2 + 5 = 7.0
        NsrdiLog::create([
            'dja_id' => $dja->id,
            'nsrdi_number' => 'NSR-100',
            'aircraft_registration' => 'PK-TEST1',
            'plan_date' => $today,
            'close_date' => $today,
            'status' => 'Closed',
            'category' => 'CBM',
            'is_submitted' => true,
        ]);
        NsrdiLog::create([
            'dja_id' => $dja->id,
            'nsrdi_number' => 'NSR-101',
            'aircraft_registration' => 'PK-TEST1',
            'plan_date' => $today,
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => 'Open',
            'category' => 'CBM',
        ]);
        NsrdiLog::create([
            'dja_id' => $dja->id,
            'nsrdi_number' => 'NSR-102',
            'aircraft_registration' => 'PK-TEST1',
            'plan_date' => $today,
            'due_date' => $yesterday,
            'status' => 'Open',
            'category' => 'CBM',
        ]);
        // Matching NsrdiOverdue for same doc NSR-102 must NOT double count
        NsrdiOverdue::create([
            'aircraft_registration' => 'PK-TEST1',
            'nsrdi_number' => 'NSR0102',
            'status' => 'Open',
            'report_date' => $today,
            'due_date' => $yesterday,
        ]);

        // 1 Closed DMI + 1 Open Overdue DMI -> rate 1/2 = 50.0, penalty = 6.0
        DmiLog::create([
            'dja_id' => $dja->id,
            'dmi_number' => 'DMI-200',
            'aircraft_registration' => 'PK-TEST1',
            'date' => $today,
            'close_date' => $today,
            'status' => 'Closed',
            'is_submitted' => true,
        ]);
        DmiLog::create([
            'dja_id' => $dja->id,
            'dmi_number' => 'DMI-201',
            'aircraft_registration' => 'PK-TEST1',
            'date' => $today,
            'due_date_dmi' => $yesterday,
            'status' => 'Open',
        ]);

        // 1 Open CML -> rate 0.0, penalty = 1.5
        CmlLog::create([
            'aircraft_registration' => 'PK-TEST1',
            'no_doc' => 'CML-300',
            'date' => $today,
            'description' => 'CML panel latch',
            'status' => 'Open',
            'kind' => 'cml',
        ]);

        // ICT Finding referencing duplicate NSR-101 must be ignored; unique FIND-401 Open (non-overdue) -> rate 0.0, penalty = 2.0
        IctFinding::create([
            'category' => 'PI',
            'date' => $today,
            'no_finding' => 'FIND-DUP',
            'aircraft_registration' => 'PK-TEST1',
            'defect_description' => 'Duplicate tracked by NSR-101',
            'status' => 'Closed',
            'no_doc' => 'NSR-101',
            'doc_source' => 'NSRDI',
            'doc_status' => 'Open',
        ]);
        IctFinding::create([
            'category' => 'QAA',
            'date' => $today,
            'no_finding' => 'FIND-401',
            'aircraft_registration' => 'PK-TEST1',
            'defect_description' => 'Unique open finding',
            'status' => 'Open',
            'due_date' => now()->addDays(3)->toDateString(),
        ]);

        $service = app(AircraftConditionScoringService::class);
        $eval = $service->evaluateFleet(AircraftConditionScoringService::PERIOD_ALL_TIME);

        $this->assertCount(1, $eval['rows']);
        $row = $eval['rows'][0];

        // Base Score = 92*0.25 + 33.33*0.20 + 96*0.15 + 0*0.15 + 50*0.15 + 0*0.10 = 23 + 6.666 + 14.4 + 0 + 7.5 + 0 = 51.57
        $this->assertSame(51.57, $row['base_score']);
        // Penalties: NSRDI (2+5=7) + DMI (6) + CML (1.5) + ICT (2) = 16.5
        $this->assertSame(16.5, $row['total_penalty']);
        // Final Score = 51.57 - 16.50 = 35.07
        $this->assertSame(35.07, $row['final_score']);
        $this->assertSame('D', $row['grade']);
        $this->assertFalse($row['vip_ready']);
        $this->assertSame(2, $row['overdue_total']);
        $this->assertSame(5, $row['open_total']);
    }

    public function test_vip_readiness_requires_grade_a_and_active_aircraft_only(): void
    {
        $today = now()->toDateString();

        Aircraft::create(['registration' => 'PK-VIPA', 'tipe' => 'A320', 'maskapai' => 'BATIK AIR', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-VIPB', 'tipe' => 'A320', 'maskapai' => 'BATIK AIR', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-VIPAOG', 'tipe' => 'A320', 'maskapai' => 'BATIK AIR', 'status' => 'AOG']);

        // PK-VIPA: High scores + 1 minor Open CML (100% across others except CML: Base = 25+20+15+15+15+0 = 90.0? No, wait -> let's keep 0 open so score = 96.0 -> Grade A)
        AcscInspection::create([
            'ac_reg' => 'PK-VIPA',
            'operator' => 'BATIK AIR',
            'date' => $today,
            'score_total' => 96.0,
            'grade' => 'A',
        ]);
        SelfAudit::create([
            'no_rec' => 'SA-VIPA',
            'audit_type' => SelfAudit::TYPE_AIRCRAFT,
            'plan_date' => $today,
            'ac_reg' => 'PK-VIPA',
            'score' => 94.0,
        ]);
        // Plus one open unlinked SelfAuditDefect that still leaves Final Score >= 90 if score is high? Wait: 100 - 15% = 85 so keep it closed on VIPA
        // And on PK-VIPB: Grade B (84) -> NON-VIP
        AcscInspection::create([
            'ac_reg' => 'PK-VIPB',
            'operator' => 'BATIK AIR',
            'date' => $today,
            'score_total' => 60.0,
            'grade' => 'C',
        ]);
        SelfAudit::create([
            'no_rec' => 'SA-VIPB',
            'audit_type' => SelfAudit::TYPE_AIRCRAFT,
            'plan_date' => $today,
            'ac_reg' => 'PK-VIPB',
            'score' => 80.0,
        ]);

        // PK-VIPAOG: Perfect inspection score but AOG status -> not VIP Ready & excluded from active leaderboard
        AcscInspection::create([
            'ac_reg' => 'PK-VIPAOG',
            'operator' => 'BATIK AIR',
            'date' => $today,
            'score_total' => 99.0,
            'grade' => 'A',
        ]);

        $eval = app(AircraftConditionScoringService::class)
            ->evaluateFleet(AircraftConditionScoringService::PERIOD_ALL_TIME);

        $byReg = collect($eval['rows'])->keyBy('reg');

        $this->assertTrue($byReg['PK-VIPA']['vip_ready']);
        $this->assertSame('A', $byReg['PK-VIPA']['grade']);
        $this->assertSame('VIP READY', $byReg['PK-VIPA']['vip_label']);

        // Base = 60*0.25 + 80*0.15 + 100*(0.20+0.15+0.15+0.10) = 15 + 12 + 60 = 87.0 -> Grade B
        $this->assertSame('B', $byReg['PK-VIPB']['grade']);
        $this->assertFalse($byReg['PK-VIPB']['vip_ready']);
        $this->assertSame('NON-VIP', $byReg['PK-VIPB']['vip_label']);

        $this->assertSame('A', $byReg['PK-VIPAOG']['grade']);
        $this->assertFalse($byReg['PK-VIPAOG']['vip_ready']);
        $this->assertSame('AOG / MX', $byReg['PK-VIPAOG']['vip_label']);
        $this->assertNull($byReg['PK-VIPAOG']['rank']);

        // Only active aircraft count toward Top 10 leaderboard
        $this->assertCount(2, $eval['top10']);
        $this->assertSame('PK-VIPA', $eval['top10'][0]['reg']);
    }

    public function test_weekly_competition_tracks_leaders_and_rank_changes_across_weeks(): void
    {
        $targetMonth = now()->subMonth()->startOfMonth();
        $year = $targetMonth->year;
        $month = $targetMonth->month;
        $week1Day = $targetMonth->copy()->day(3)->toDateString();
        $week2Day = $targetMonth->copy()->day(10)->toDateString();

        Aircraft::create(['registration' => 'PK-LEAD1', 'tipe' => 'B738', 'maskapai' => 'LION AIR', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-LEAD2', 'tipe' => 'B738', 'maskapai' => 'LION AIR', 'status' => 'Aktif']);

        AcscInspection::create([
            'ac_reg' => 'PK-LEAD1',
            'operator' => 'LION AIR',
            'date' => $week1Day,
            'score_total' => 92.0,
            'grade' => 'A',
        ]);
        AcscInspection::create([
            'ac_reg' => 'PK-LEAD2',
            'operator' => 'LION AIR',
            'date' => $week1Day,
            'score_total' => 97.0,
            'grade' => 'A',
        ]);

        // In Week 1, PK-LEAD2 has an open NSRDI (closed in Week 2), so PK-LEAD1 leads Week 1
        $dja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-LEAD2',
            'date' => $week1Day,
            'task_id' => 'TASK-WK-1',
            'job_type' => 'AOC/NSRDI',
            'description' => 'Week 1 obstacle',
            'station' => 'CGK',
        ]);
        NsrdiLog::create([
            'dja_id' => $dja->id,
            'nsrdi_number' => 'NSR-WK-01',
            'aircraft_registration' => 'PK-LEAD2',
            'plan_date' => $week1Day,
            'due_date' => $targetMonth->copy()->day(25)->toDateString(),
            'close_date' => $week2Day,
            'status' => 'Closed',
            'category' => 'CBM',
            'is_submitted' => true,
        ]);

        $service = app(AircraftConditionScoringService::class);
        $week1Eval = $service->evaluateFleet(AircraftConditionScoringService::PERIOD_WEEKLY, $year, $month, 1);
        $week2Eval = $service->evaluateFleet(AircraftConditionScoringService::PERIOD_WEEKLY, $year, $month, 2);

        $this->assertSame('PK-LEAD1', $week1Eval['top10'][0]['reg']);
        $this->assertSame('PK-LEAD2', $week1Eval['top10'][1]['reg']);

        // In Week 2, NSRDI is closed by Week 2 end so PK-LEAD2 overtakes PK-LEAD1 to become #1
        $this->assertSame('PK-LEAD2', $week2Eval['top10'][0]['reg']);
        $this->assertSame(1, $week2Eval['top10'][0]['rank']);
        $this->assertSame(2, $week2Eval['top10'][0]['prev_rank']);
        $this->assertSame(1, $week2Eval['top10'][0]['rank_delta']);
        $this->assertGreaterThan(0.0, $week2Eval['top10'][0]['score_delta']);

        $champions = $service->getMonthlyWeeklyChampions($year, $month);
        $this->assertSame('PK-LEAD1', $champions[0]['podium'][0]['reg']);
        $this->assertSame('PK-LEAD2', $champions[1]['podium'][0]['reg']);
    }

    public function test_aircraft_condition_page_renders_leaderboards_filters_modal_and_export(): void
    {
        $today = now()->toDateString();

        Aircraft::create(['registration' => 'PK-PAGE1', 'tipe' => 'A320', 'maskapai' => 'BATIK AIR', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-PAGE2', 'tipe' => 'B739', 'maskapai' => 'LION AIR', 'status' => 'Aktif']);

        AcscInspection::create([
            'ac_reg' => 'PK-PAGE1',
            'operator' => 'BATIK AIR',
            'date' => $today,
            'score_total' => 95.0,
            'grade' => 'A',
        ]);
        AcscInspection::create([
            'ac_reg' => 'PK-PAGE2',
            'operator' => 'LION AIR',
            'date' => $today,
            'score_total' => 70.0,
            'grade' => 'C',
        ]);

        // Unlinked Open Self Audit Defect on PK-PAGE2 lowers score further & shows up in breakdown modal
        $sa = SelfAudit::create([
            'no_rec' => 'SA-PAGE2',
            'audit_type' => SelfAudit::TYPE_AIRCRAFT,
            'plan_date' => $today,
            'ac_reg' => 'PK-PAGE2',
            'score' => 72.0,
        ]);
        SelfAuditDefect::create([
            'self_audit_id' => $sa->id,
            'no_finding' => 'SAD-01',
            'defect_description' => 'Seat pocket torn in row 12',
            'status' => 'Open',
        ]);

        $this->actingAs($this->user)
            ->get(route('modules.inspection.aircraft-condition'))
            ->assertOk()
            ->assertSee('AC Condition')
            ->assertSee('PK-PAGE1')
            ->assertSee('PK-PAGE2');

        Livewire::actingAs($this->user)
            ->test(AircraftCondition::class)
            ->assertOk()
            ->set('vipOnly', true)
            ->assertSee('Peringkat Kondisi Seluruh Pesawat (1)')
            ->assertViewHas('fleetRows', fn ($paginator): bool => $paginator->total() === 1 && ($paginator->items()[0]['reg'] ?? '') === 'PK-PAGE1')
            ->set('vipOnly', false)
            ->set('aocFilter', 'LION AIR')
            ->assertSee('PK-PAGE2')
            ->set('aocFilter', '')
            ->call('openDetail', 'PK-PAGE2')
            ->assertSee('SAD-01')
            ->assertSee('Seat pocket torn in row 12')
            ->call('exportExcel')
            ->assertFileDownloaded();
    }

    public function test_aircraft_history_displays_ac_condition_percentage_in_list_and_detail_views(): void
    {
        $today = now()->toDateString();
        $this->user->givePermissionTo(Permission::firstOrCreate(['name' => 'menu.aircraft_history']));

        Aircraft::create([
            'registration' => 'PK-HIST1',
            'tipe' => 'A320',
            'maskapai' => 'BATIK AIR',
            'status' => 'Aktif',
        ]);

        AcscInspection::create([
            'ac_reg' => 'PK-HIST1',
            'operator' => 'BATIK AIR',
            'date' => $today,
            'score_total' => 94.0,
            'grade' => 'A',
        ]);

        SelfAudit::create([
            'no_rec' => 'SA-HIST1',
            'audit_type' => SelfAudit::TYPE_AIRCRAFT,
            'plan_date' => $today,
            'ac_reg' => 'PK-HIST1',
            'score' => 96.0,
            'status' => 'Passed',
        ]);

        app(\App\Services\Dashboard\DashboardSummarySyncService::class)->invalidateAll();

        // Expected Base Score = 94*0.25 + 100*0.20 + 96*0.15 + 100*0.15 + 100*0.15 + 100*0.10 = 97.9%
        $this->actingAs($this->user)
            ->get(route('aircraft.history'))
            ->assertOk()
            ->assertSee('AC CONDITION')
            ->assertSee('PK-HIST1')
            ->assertSee('97.9%')
            ->assertSee('Grade A');

        $this->actingAs($this->user)
            ->get(route('aircraft.history', ['view' => 'detail', 'reg' => 'PK-HIST1']))
            ->assertOk()
            ->assertSee('AC Condition (0&ndash;100%)', false)
            ->assertSee('97.9%')
            ->assertSee('GRADE A')
            ->assertSee('VIP READY')
            ->assertSee('AC Surveillance')
            ->assertSee('Self Audit')
            ->assertSee('NSRDI')
            ->assertSee('DMI')
            ->assertSee('CML Defect')
            ->assertSee('Inspection Finding');
    }
}
