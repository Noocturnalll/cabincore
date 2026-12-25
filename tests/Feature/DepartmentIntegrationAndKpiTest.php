<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Fumigation\Index;
use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DocumentAccuracy;
use App\Models\Employee;
use App\Models\IctFinding;
use App\Models\LeaderReportImport;
use App\Models\LeaderReportRow;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\RosterEntry;
use App\Models\User;
use App\Services\Capacity\CapacitySnapshotService;
use App\Services\Dja\DjaReconciliationService;
use App\Services\Inspection\AcSurveillanceMatchService;
use App\Services\Reports\DocumentAccuracyService;
use App\Services\Workforce\PresensiRosterMatcherService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DepartmentIntegrationAndKpiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test 1: Fumigation WO segregation into dedicated entity.
     */
    public function test_fumigation_wo_is_segregated_into_dedicated_entity(): void
    {
        $djaService = app(DjaReconciliationService::class);

        $result = $djaService->reconcileDocument([
            'type' => 'WO',
            'doc_number' => 'WO-FUMI-001',
            'aircraft_registration' => 'PK-GAA',
            'description' => 'Aircraft Fumigation Cockpit dan Cabin Area',
            'chemical_used' => 'Permethrin 10%',
            'dosage' => '2 Canister',
            'status' => 'Closed',
        ], '2026-11-14', 'CGK');

        $this->assertEquals('fumigation', $result['category']);
        $this->assertDatabaseHas('fumigation_wos', [
            'wo_number' => 'WO-FUMI-001',
            'aircraft_registration' => 'PK-GAA',
            'chemical_used' => 'Permethrin 10%',
            'status' => 'Closed',
        ]);

        // Plain disinsection without "AIRCRAFT FUMIGATION" stays in CBM logs
        $nonFumi = $djaService->reconcileDocument([
            'type' => 'WO',
            'doc_number' => 'WO-DISIN-002',
            'aircraft_registration' => 'PK-GAB',
            'description' => 'Disinsection & Pest Control Cabin Area',
            'status' => 'Closed',
        ], '2026-11-14', 'CGK');
        $this->assertEquals('cbm', $nonFumi['category']);
    }

    /**
     * Test 1b: Fumigation Livewire page renders and creates record.
     */
    public function test_fumigation_page_renders_and_saves_manual_record(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertOk()
            ->set('wo_number', 'WO-FUM-TEST-99')
            ->set('aircraft_registration', 'PK-LQF')
            ->set('date', '2026-11-14')
            ->set('station', 'CGK')
            ->set('chemical_used', 'Permethrin 10%')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('fumigation_wos', [
            'wo_number' => 'WO-FUM-TEST-99',
            'aircraft_registration' => 'PK-LQF',
            'station' => 'CGK',
        ]);
    }

    /**
     * Test 2: Capacity snapshot protection maintains historical indicator status.
     * If capacity was 10 on date 14 and closed was 11 (green),
     * updating capacity to 16 today (date 15) must keep date 14 green!
     */
    public function test_capacity_snapshot_protects_historical_indicators(): void
    {
        $capService = app(CapacitySnapshotService::class);

        // Date 14: target is 10, closed is 11 -> Green
        $capService->captureDailySnapshot(
            date: '2026-11-14',
            station: 'CGK',
            aoc: 'JT',
            overrideClosed: 11,
            overrideTarget: 10,
            notes: 'Day 14 baseline target achieved'
        );

        // On date 15, target is increased to 16
        // Date 14 query MUST return frozen status (Green, target 10, achievement 110%)
        $day14Status = $capService->getIndicatorForDate('2026-11-14', 'CGK', 'JT', currentTarget: 16);

        $this->assertTrue($day14Status['is_frozen']);
        $this->assertEquals(10, $day14Status['target']);
        $this->assertEquals(11, $day14Status['closed']);
        $this->assertEquals('green', $day14Status['indicator_status']);

        // Date 15 (live): closed 11 against new target 16 -> 68.75% -> Red
        $day15Status = $capService->getIndicatorForDate('2026-11-15', 'CGK', 'JT', currentClosed: 11, currentTarget: 16);
        $this->assertFalse($day15Status['is_frozen']);
        $this->assertEquals(16, $day15Status['target']);
        $this->assertEquals('red', $day15Status['indicator_status']);
    }

    /**
     * Test 3: Daily Report technician ID matching to Roster & Attendance with manual protection.
     */
    public function test_daily_report_crew_matches_roster_and_protects_manual_leave(): void
    {
        $matcher = app(PresensiRosterMatcherService::class);
        $workDate = '2026-11-14';

        // Employee 1: Scheduled to work
        $emp1 = Employee::create([
            'nik' => '99001',
            'name' => 'Budi Santoso',
            'station' => 'CGK',
            'status' => 'active',
        ]);
        RosterEntry::create([
            'employee_id' => '99001',
            'station' => 'CGK',
            'work_date' => $workDate,
            'shift' => 'Pagi',
            'shift_code' => 'P',
        ]);

        // Employee 2: On Cuti (Leave)
        $emp2 = Employee::create([
            'nik' => '99002',
            'name' => 'Siti Rahma',
            'station' => 'CGK',
            'status' => 'active',
        ]);
        RosterEntry::create([
            'employee_id' => '99002',
            'station' => 'CGK',
            'work_date' => $workDate,
            'shift' => null,
            'shift_code' => 'CT',
        ]);

        // Mock daily report import & row referencing Budi and Siti
        $import = LeaderReportImport::create([
            'file_name' => 'daily_report_test.xlsx',
            'report_date' => $workDate,
            'status' => 'applied',
        ]);

        LeaderReportRow::create([
            'import_id' => $import->id,
            'work_date' => $workDate,
            'station' => 'CGK',
            'crew' => '99001, 99002',
            'description' => 'Passenger seat fix',
        ]);

        $res = $matcher->syncDailyReportToAttendance($workDate, 'CGK');

        // Budi should be marked present
        $this->assertEquals(1, $res['present_count']);
        $this->assertDatabaseHas('attendance_records', [
            'employee_nik' => '99001',
            'status_code' => 'H',
        ]);

        // Siti's manual cuti must be protected (not overwritten)
        $this->assertEquals(1, $res['protected_manual_count']);
        $this->assertDatabaseMissing('attendance_records', [
            'employee_nik' => '99002',
            'status_code' => 'H',
        ]);
        $this->assertDatabaseMissing('attendance_records', [
            'employee_id' => $emp2->id,
            'nik' => '99002',
            'status_code' => 'H',
        ]);
    }

    /**
     * Test 4: DJA R01 Planned vs Unplanned segregation and strict mutation rights.
     */
    public function test_dja_sorting_and_strict_nsrdi_mutation_rights(): void
    {
        $djaService = app(DjaReconciliationService::class);
        $date = '2026-11-14';

        // Seed a planned task in DJA R01
        $plannedDja = DailyJobAssignment::create([
            'task_id' => 'NSRDI-100',
            'job_type' => 'AOC/NSRDI',
            'aircraft_registration' => 'PK-GAA',
            'date' => $date,
            'station' => 'CGK',
            'description' => 'Cabin reading light broken',
        ]);

        // 1. Process Planned NSRDI -> associated with dja_id, can mutate
        $plannedRes = $djaService->reconcileDocument([
            'type' => 'NSRDI',
            'doc_number' => 'NSRDI-100',
            'aircraft_registration' => 'PK-GAA',
            'status' => 'Open',
            'reason_open' => 'Waiting spare part',
        ], $date, 'CGK');

        $this->assertTrue($plannedRes['is_planned']);
        $this->assertEquals($plannedDja->id, $plannedRes['dja_id']);
        $this->assertTrue($plannedRes['can_mutate']);

        // 2. Process Unplanned NSRDI -> dja_id is null, CANNOT mutate
        $unplannedRes = $djaService->reconcileDocument([
            'type' => 'NSRDI',
            'doc_number' => 'NSRDI-999-UNPLANNED',
            'aircraft_registration' => 'PK-GAA',
            'status' => 'Open',
        ], $date, 'CGK');

        $this->assertFalse($unplannedRes['is_planned']);
        $this->assertNull($unplannedRes['dja_id']);
        $this->assertFalse($unplannedRes['can_mutate']);

        // 3. Process WO and DMI -> strictly cannot mutate status
        $this->assertFalse($djaService->canMutateStatus('WO', $plannedDja->id));
        $this->assertFalse($djaService->canMutateStatus('DMI', $plannedDja->id));
    }

    /**
     * Test 5: Date alignment utility converts random date formats to YYYY-MM-DD.
     */
    public function test_dja_date_alignment_utility(): void
    {
        $djaService = app(DjaReconciliationService::class);

        $this->assertEquals('2026-10-12', $djaService->alignDate('12/10/2026'));
        $this->assertEquals('2026-10-12', $djaService->alignDate('12-10-2026'));
        $this->assertEquals('2026-10-12', $djaService->alignDate('2026-10-12'));
        $this->assertEquals('2026-10-12', $djaService->alignDate('12 Oct 2026'));
    }

    /**
     * Test 6: Overdue NSRDI auto-close when matching closed document appears.
     */
    public function test_nsrdi_overdue_auto_closes_on_closed_daily_report(): void
    {
        $djaService = app(DjaReconciliationService::class);

        // Seed overdue item
        NsrdiOverdue::create([
            'nsrdi_number' => 'NSRDI-OVER-55',
            'status' => 'Open',
            'aircraft_registration' => 'PK-LQF',
            'description' => 'Lavatory door latch inop',
        ]);

        $djaService->reconcileDocument([
            'type' => 'NSRDI',
            'doc_number' => 'NSRDI-OVER-55',
            'aircraft_registration' => 'PK-LQF',
            'status' => 'Closed',
        ], '2026-11-14', 'CGK');

        $this->assertDatabaseHas('nsrdi_overdues', [
            'nsrdi_number' => 'NSRDI-OVER-55',
            'status' => 'Closed',
        ]);
    }

    /**
     * Test 7: AC Surveillance defect matching with Daily Report (>= 85%) & deferred scoring.
     */
    public function test_ac_surveillance_matching_and_deferred_scoring(): void
    {
        $matchService = app(AcSurveillanceMatchService::class);

        $inspection = AcscInspection::create([
            'ac_reg' => 'PK-LQF',
            'date' => '2026-11-14',
            'score_total' => 95.0,
            'grade' => 'A',
            'remarks' => 'Clean inspection',
        ]);

        $defect = AcscDefect::create([
            'inspection_id' => $inspection->id,
            'area' => 'PAX CABIN',
            'description' => 'Tray table row 12A hinge crack broken',
            'status' => AcscDefect::STATUS_OPEN,
        ]);

        // Daily Report closed items: one item has identical/near-identical wording (>= 85%)
        $closedItems = [
            [
                'no_doc' => 'CML-7788',
                'description' => 'Tray table row 12A hinge cracked broken replaced',
            ],
        ];

        $matchResult = $matchService->matchDefectWithDailyReport($defect, $closedItems);

        $this->assertTrue($matchResult['matched']);
        $this->assertGreaterThanOrEqual(85.0, $matchResult['similarity']);
        $this->assertEquals(AcscDefect::STATUS_CLOSED, $defect->fresh()->status);

        // Deferred finding score evaluation
        $finding = IctFinding::create([
            'no_finding' => 'FIND-001',
            'aircraft_registration' => 'PK-LQF',
            'defect_description' => 'Seat belt buckle worn',
            'status' => 'Closed',
            'defer' => 'DEFER-CML',
            'no_doc' => 'CML-PENDING-99',
        ]);

        // Referenced CML is not closed yet -> score is not awarded
        $scoreEval1 = $matchService->evaluateDeferredFindingScore($finding);
        $this->assertFalse($scoreEval1['can_add_score']);

        // Now referenced CML is closed in CmlLog -> score awarded
        CmlLog::create([
            'no_doc' => 'CML-PENDING-99',
            'aircraft_registration' => 'PK-LQF',
            'station' => 'CGK',
            'date' => '2026-11-14',
            'status' => 'Closed',
        ]);

        $scoreEval2 = $matchService->evaluateDeferredFindingScore($finding);
        $this->assertTrue($scoreEval2['can_add_score']);
        $this->assertEquals(100, $scoreEval2['score_awarded']);
    }

    /**
     * Test 8: Document Accuracy reconciliation against EMRO data feed.
     */
    public function test_document_accuracy_emro_reconciliation(): void
    {
        $accuracyService = app(DocumentAccuracyService::class);
        $date = '2026-11-14';

        // Seed closed CML & NSRDI in Daily Report for PLM
        CmlLog::create(['no_doc' => 'CML-01', 'aircraft_registration' => 'PK-GAA', 'station' => 'PLM', 'date' => $date, 'status' => 'Closed']);
        CmlLog::create(['no_doc' => 'CML-02', 'aircraft_registration' => 'PK-GAA', 'station' => 'PLM', 'date' => $date, 'status' => 'Closed']);
        NsrdiLog::create(['nsrdi_number' => 'NSRDI-01', 'aircraft_registration' => 'PK-GAA', 'plan_station' => 'PLM', 'report_date' => $date, 'status' => 'Closed']);

        // Scenario 1: All 3 exist in EMRO -> 100% Perfect
        $perfectResult = $accuracyService->reconcileWithEmro('PLM', $date, ['CML-01', 'CML-02', 'NSRDI-01']);
        $this->assertTrue($perfectResult['is_perfect']);
        $this->assertEquals(100.0, $perfectResult['accuracy_percentage']);
        $this->assertEmpty($perfectResult['missing_in_emro']);

        // Scenario 2: Only CML-01 is in EMRO -> 1 of 3 -> 33.33% and list 2 missing
        $degradedResult = $accuracyService->reconcileWithEmro('PLM', $date, ['CML-01']);
        $this->assertFalse($degradedResult['is_perfect']);
        $this->assertEquals(33.33, $degradedResult['accuracy_percentage']);
        $this->assertCount(2, $degradedResult['missing_in_emro']);
        $this->assertContains('CML-02', $degradedResult['missing_in_emro']);
        $this->assertContains('NSRDI-01', $degradedResult['missing_in_emro']);
    }

    /**
     * Test 10: Manual eMRO Verification Livewire Component with 1-click copy, checkboxes, and save.
     */
    public function test_document_accuracy_livewire_manual_emro_checker(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create();
        $user->givePermissionTo('kpi.view');

        $date = '2026-11-14';

        // Seed 2 CML and 1 NSRDI
        CmlLog::create(['no_doc' => 'CML-CHK-01', 'aircraft_registration' => 'PK-LQF', 'station' => 'CGK', 'date' => $date, 'status' => 'Closed']);
        CmlLog::create(['no_doc' => 'CML-CHK-02', 'aircraft_registration' => 'PK-LQF', 'station' => 'CGK', 'date' => $date, 'status' => 'Closed']);
        NsrdiLog::create(['nsrdi_number' => 'NSRDI-CHK-01', 'aircraft_registration' => 'PK-LQF', 'plan_station' => 'CGK', 'report_date' => $date, 'status' => 'Closed']);

        Livewire::actingAs($user)
            ->test(\App\Livewire\Reports\DocumentAccuracy::class)
            ->set('tab', 'checker')
            ->set('checkerStation', 'CGK')
            ->set('checkerDate', $date)
            ->assertSee('CML-CHK-01')
            ->assertSee('CML-CHK-02')
            ->assertSee('NSRDI-CHK-01')
            // Toggle CML-CHK-01 and NSRDI-CHK-01 as verified in eMRO (2 out of 3 = 66.7%)
            ->call('toggleDoc', 'CML-CHK-01')
            ->call('toggleDoc', 'NSRDI-CHK-01')
            ->call('saveVerification')
            ->assertHasNoErrors();

        // Check database persistence
        $saved = DocumentAccuracy::where('station', 'CGK')
            ->where('work_date', $date)
            ->first();

        $this->assertNotNull($saved);
        $this->assertEquals(2, $saved->cml_reported);
        $this->assertEquals(1, $saved->nsrdi_reported);
        $this->assertEquals(1, $saved->cml_missed); // CML-CHK-02 was not checked
        $this->assertEquals(0, $saved->nsrdi_missed);
        $this->assertContains('CML-CHK-01', $saved->verified_docs);
        $this->assertContains('NSRDI-CHK-01', $saved->verified_docs);
        $this->assertContains('CML-CHK-02', $saved->missed_docs);
    }
}
