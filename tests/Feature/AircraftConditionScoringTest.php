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
use App\Support\AircraftCountryResolver;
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
            ->call('setPeriodMode', AircraftConditionScoringService::PERIOD_MONTHLY)
            ->assertSet('periodMode', AircraftConditionScoringService::PERIOD_MONTHLY)
            ->call('setPeriodMode', AircraftConditionScoringService::PERIOD_ALL_TIME)
            ->assertSet('periodMode', AircraftConditionScoringService::PERIOD_ALL_TIME)
            ->assertSee('Semua Periode')
            ->set('vipOnly', true)
            ->assertSee('Daftar Pesawat')
            ->assertSee('1 pesawat')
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

    public function test_type_filter_options_depend_on_selected_aoc_and_reset_on_aoc_change(): void
    {
        $today = now()->toDateString();

        Aircraft::create(['registration' => 'PK-BTK1', 'tipe' => 'A320', 'maskapai' => 'BATIK AIR', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-BTK2', 'tipe' => 'A330', 'maskapai' => 'BATIK AIR', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-WNG1', 'tipe' => 'ATR72', 'maskapai' => 'WINGS AIR', 'status' => 'Aktif']);

        foreach (['PK-BTK1' => 'BATIK AIR', 'PK-BTK2' => 'BATIK AIR', 'PK-WNG1' => 'WINGS AIR'] as $reg => $op) {
            AcscInspection::create([
                'ac_reg' => $reg,
                'operator' => $op,
                'date' => $today,
                'score_total' => 92.0,
                'grade' => 'A',
            ]);
        }

        $service = app(AircraftConditionScoringService::class);

        $batikEval = $service->evaluateFleet(AircraftConditionScoringService::PERIOD_ALL_TIME, null, null, null, 'BATIK AIR');
        $this->assertSame(['A320', 'A330'], $batikEval['types']);

        $wingsEval = $service->evaluateFleet(AircraftConditionScoringService::PERIOD_ALL_TIME, null, null, null, 'WINGS AIR');
        $this->assertSame(['ATR72'], $wingsEval['types']);

        $mismatchedEval = $service->evaluateFleet(AircraftConditionScoringService::PERIOD_ALL_TIME, null, null, null, 'BATIK AIR', 'ATR72');
        $this->assertCount(2, $mismatchedEval['rows']);

        Livewire::actingAs($this->user)
            ->test(AircraftCondition::class)
            ->assertOk()
            ->set('aocFilter', 'WINGS AIR')
            ->set('typeFilter', 'ATR72')
            ->assertSet('typeFilter', 'ATR72')
            ->set('aocFilter', 'BATIK AIR')
            ->assertSet('typeFilter', '')
            ->assertViewHas('eval', fn (array $eval): bool => $eval['types'] === ['A320', 'A330']);
    }

    public function test_detail_modal_displays_open_dmi_and_nsrdi_with_operational_fields(): void
    {
        $today = now()->toDateString();

        Aircraft::create(['registration' => 'PK-DET1', 'tipe' => 'B738', 'maskapai' => 'LION AIR', 'status' => 'Aktif']);

        $dja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-DET1',
            'date' => $today,
            'task_id' => 'TASK-DET-1',
            'job_type' => 'AOC/NSRDI',
            'description' => 'Detail modal open DMI/NSRDI',
            'station' => 'CGK',
        ]);

        DmiLog::create([
            'dja_id' => $dja->id,
            'dmi_number' => 'DMI-OPEN-77',
            'dmi_category' => 'CABIN',
            'defer_type' => 'CAT C',
            'aircraft_registration' => 'PK-DET1',
            'date' => $today,
            'description' => 'Lavatory faucet leaking aft',
            'pn_required' => 'PN-FAUCET-99',
            'plan_station' => 'CGK',
            'remarks' => 'Need seal kit on night stop',
            'due_date_dmi' => now()->addDays(4)->toDateString(),
            'status' => 'Open',
        ]);

        DmiLog::create([
            'dja_id' => $dja->id,
            'dmi_number' => 'DMI-CLOSED-88',
            'aircraft_registration' => 'PK-DET1',
            'date' => $today,
            'close_date' => $today,
            'description' => 'Already closed DMI',
            'status' => 'Closed',
            'is_submitted' => true,
        ]);

        NsrdiLog::create([
            'dja_id' => $dja->id,
            'nsrdi_number' => 'NSR-OPEN-55',
            'aircraft_registration' => 'PK-DET1',
            'plan_date' => $today,
            'due_date' => now()->subDay()->toDateString(),
            'description' => 'Passenger seat cover torn 14A',
            'part_number' => 'PN-SEAT-14A',
            'part_description' => 'Seat Dress Cover Blue',
            'plan_station' => 'SUB',
            'remarks' => 'Awaiting material from SUB store',
            'status' => 'Open',
            'category' => 'CBM',
        ]);

        NsrdiLog::create([
            'dja_id' => $dja->id,
            'nsrdi_number' => 'NSR-CLOSED-66',
            'aircraft_registration' => 'PK-DET1',
            'plan_date' => $today,
            'close_date' => $today,
            'description' => 'Already closed NSRDI',
            'status' => 'Closed',
            'category' => 'CBM',
            'is_submitted' => true,
        ]);

        $breakdown = app(AircraftConditionScoringService::class)
            ->getAircraftBreakdown('PK-DET1', AircraftConditionScoringService::PERIOD_ALL_TIME);

        $this->assertNotNull($breakdown);
        $this->assertCount(1, $breakdown['dmi_open_items']);
        $this->assertSame('DMI-OPEN-77', $breakdown['dmi_open_items'][0]['doc_no']);
        $this->assertSame('CABIN', $breakdown['dmi_open_items'][0]['category']);
        $this->assertSame('CAT C', $breakdown['dmi_open_items'][0]['defer_type']);
        $this->assertSame('PN-FAUCET-99', $breakdown['dmi_open_items'][0]['part_number']);
        $this->assertSame('CGK', $breakdown['dmi_open_items'][0]['station']);
        $this->assertSame('Need seal kit on night stop', $breakdown['dmi_open_items'][0]['remarks']);

        $this->assertCount(1, $breakdown['nsrdi_open_items']);
        $this->assertSame('NSR-OPEN-55', $breakdown['nsrdi_open_items'][0]['doc_no']);
        $this->assertSame('PN-SEAT-14A', $breakdown['nsrdi_open_items'][0]['part_number']);
        $this->assertSame('Seat Dress Cover Blue', $breakdown['nsrdi_open_items'][0]['part_description']);
        $this->assertSame('SUB', $breakdown['nsrdi_open_items'][0]['station']);
        $this->assertSame('Awaiting material from SUB store', $breakdown['nsrdi_open_items'][0]['remarks']);
        $this->assertTrue($breakdown['nsrdi_open_items'][0]['is_overdue']);

        Livewire::actingAs($this->user)
            ->test(AircraftCondition::class)
            ->call('openDetail', 'PK-DET1')
            ->assertSee('DMI Open')
            ->assertSee('NSRDI Open')
            ->assertSee('DMI-OPEN-77')
            ->assertSee('CAT C')
            ->assertSee('PN-FAUCET-99')
            ->assertSee('Need seal kit on night stop')
            ->assertSee('NSR-OPEN-55')
            ->assertSee('PN-SEAT-14A')
            ->assertSee('Awaiting material from SUB store')
            ->assertDontSee('DMI-CLOSED-88')
            ->assertDontSee('NSR-CLOSED-66');
    }

    public function test_country_resolver_and_ac_condition_country_filter_by_registration_prefix(): void
    {
        // Verify ICAO Annex 7 nationality prefix mapping (Indonesia = PK, Malaysia = 9M, Thailand = HS, etc.)
        $this->assertSame('ID', AircraftCountryResolver::resolve('PK-LQP')['code']);
        $this->assertSame('Indonesia', AircraftCountryResolver::resolve('PK-LQP')['name']);
        $this->assertSame('Indonesia · PK', AircraftCountryResolver::resolve('PKLQP')['label']);
        $this->assertSame('MY', AircraftCountryResolver::resolve('9M-LRP')['code']);
        $this->assertSame('Malaysia', AircraftCountryResolver::resolve('9M-LRP')['name']);
        $this->assertSame('TH', AircraftCountryResolver::resolve('HS-LGI')['code']);
        $this->assertSame('Thailand', AircraftCountryResolver::resolve('HS-LGI')['name']);
        $this->assertSame('SG', AircraftCountryResolver::resolve('9V-SQA')['code']);
        $this->assertSame('VN', AircraftCountryResolver::resolve('VN-A321')['code']);
        $this->assertSame('PH', AircraftCountryResolver::resolve('RP-C3210')['code']);
        $this->assertSame('US', AircraftCountryResolver::resolve('N737BA')['code']);
        $this->assertSame('IE', AircraftCountryResolver::resolve('EI-ABC')['code']);
        $this->assertSame('HK', AircraftCountryResolver::resolve('B-HLA')['code']);
        $this->assertSame('TW', AircraftCountryResolver::resolve('B-18201')['code']);
        $this->assertSame('CN', AircraftCountryResolver::resolve('B-1234')['code']);

        $today = now()->toDateString();

        Aircraft::create(['registration' => 'PK-IND1', 'tipe' => 'A320', 'maskapai' => 'BATIK AIR', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-IND2', 'tipe' => 'B739', 'maskapai' => 'LION AIR', 'status' => 'Aktif']);
        Aircraft::create(['registration' => '9M-MLY1', 'tipe' => 'B738', 'maskapai' => 'BATIK AIR MALAYSIA', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'HS-THA1', 'tipe' => 'B738', 'maskapai' => 'THAI LION AIR', 'status' => 'Aktif']);

        foreach ([
            'PK-IND1' => ['BATIK AIR', 96.0],
            'PK-IND2' => ['LION AIR', 88.0],
            '9M-MLY1' => ['BATIK AIR MALAYSIA', 94.0],
            'HS-THA1' => ['THAI LION AIR', 91.0],
        ] as $reg => [$op, $score]) {
            AcscInspection::create([
                'ac_reg' => $reg,
                'operator' => $op,
                'date' => $today,
                'score_total' => $score,
                'grade' => $score >= 90 ? 'A' : 'B',
            ]);
        }

        $service = app(AircraftConditionScoringService::class);

        $allEval = $service->evaluateFleet(AircraftConditionScoringService::PERIOD_ALL_TIME);
        $this->assertSame(['ID', 'MY', 'TH'], array_column($allEval['countries'], 'code'));
        $this->assertSame([2, 1, 1], array_column($allEval['countries'], 'count'));

        $idEval = $service->evaluateFleet(AircraftConditionScoringService::PERIOD_ALL_TIME, null, null, null, '', '', 'ID');
        $this->assertCount(2, $idEval['rows']);
        $this->assertEqualsCanonicalizing(['PK-IND1', 'PK-IND2'], array_column($idEval['rows'], 'reg'));
        $this->assertSame('PK-IND1', $idEval['summary']['leader']['reg']);

        $myEval = $service->evaluateFleet(AircraftConditionScoringService::PERIOD_ALL_TIME, null, null, null, '', '', 'MY');
        $this->assertCount(1, $myEval['rows']);
        $this->assertSame('9M-MLY1', $myEval['rows'][0]['reg']);
        $this->assertSame('Malaysia', $myEval['rows'][0]['country_name']);

        $thEval = $service->evaluateFleet(AircraftConditionScoringService::PERIOD_ALL_TIME, null, null, null, '', '', 'TH');
        $this->assertCount(1, $thEval['rows']);
        $this->assertSame('HS-THA1', $thEval['rows'][0]['reg']);

        Livewire::actingAs($this->user)
            ->test(AircraftCondition::class)
            ->assertOk()
            ->assertSee('Semua Negara')
            ->assertSee('Indonesia · PK &middot; 2', false)
            ->assertSee('Malaysia · 9M &middot; 1', false)
            ->assertSee('Thailand · HS &middot; 1', false)
            ->assertDontSee('Indonesia (PK)')
            ->set('countryFilter', 'ID')
            ->assertViewHas('fleetRows', fn ($paginator): bool => $paginator->total() === 2)
            ->assertSee('PK-IND1')
            ->assertSee('PK-IND2')
            ->assertDontSee('9M-MLY1')
            ->assertDontSee('HS-THA1')
            ->set('aocFilter', 'LION AIR')
            ->assertViewHas('fleetRows', fn ($paginator): bool => $paginator->total() === 1 && ($paginator->items()[0]['reg'] ?? '') === 'PK-IND2')
            // Switching country resets dependent AOC and Type filters cleanly
            ->set('countryFilter', 'MY')
            ->assertSet('aocFilter', '')
            ->assertSet('typeFilter', '')
            ->assertViewHas('fleetRows', fn ($paginator): bool => $paginator->total() === 1 && ($paginator->items()[0]['reg'] ?? '') === '9M-MLY1')
            ->assertSee('9M-MLY1')
            ->assertDontSee('PK-IND1')
            ->set('countryFilter', 'TH')
            ->assertViewHas('fleetRows', fn ($paginator): bool => $paginator->total() === 1 && ($paginator->items()[0]['reg'] ?? '') === 'HS-THA1')
            ->call('exportExcel')
            ->assertFileDownloaded()
            ->call('resetFilters')
            ->assertSet('countryFilter', '')
            ->assertViewHas('fleetRows', fn ($paginator): bool => $paginator->total() === 4);
    }
}
