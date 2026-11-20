<?php

namespace Tests\Feature;

use App\Exports\TrainingExport;
use App\Helpers\RoleHelper;
use App\Livewire\Modules\Assessment\Index as AssessmentIndex;
use App\Livewire\Modules\Hr\Employees;
use App\Livewire\Modules\Hr\Training;
use App\Livewire\Modules\Registry\Index as RegistryIndex;
use App\Livewire\Modules\Roster\Index as RosterIndex;
use App\Livewire\Modules\Spd\Index as SpdIndex;
use App\Livewire\Modules\Workforce\Dashboard as WorkforceDashboard;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\JobCrew;
use App\Models\NsrdiLog;
use App\Models\Position;
use App\Models\RegistryRecord;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Models\ShiftCode;
use App\Models\TrainingCourse;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\Roster\RosterScheduleRequestService;
use App\Services\Training\TrainingConflictService;
use App\Services\Training\TrainingPredictionService;
use App\Support\ExpiryStatus;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class TrainingPredictionAndConflictTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{manager: User, cod: User, hrAll: User, cabin: Division, cleaning: Division, position: Position}
     */
    private function seedWorkforceAndHrFixture(): array
    {
        $this->seed(RegistryPermissionSeeder::class);

        $cabin = Division::where('name', 'Cabin')->firstOrFail();
        $cleaning = Division::where('name', 'AIEC')->first() ?? Division::firstOrCreate(['name' => 'AIEC'], ['status' => 'Aktif']);
        $position = Position::firstOrCreate(['name' => 'Cabin Technician'], ['status' => 'Aktif']);

        ShiftCode::firstOrCreate(['code' => 'P40'], ['shift' => 'PAGI', 'time_range' => '08:00-17:00', 'label' => 'PAGI']);
        ShiftCode::firstOrCreate(['code' => 'TR'], ['shift' => null, 'time_range' => null, 'label' => 'TRAINING']);
        ShiftCode::firstOrCreate(['code' => 'SPD'], ['shift' => null, 'time_range' => null, 'label' => 'SPD']);
        ShiftCode::firstOrCreate(['code' => 'ASM'], ['shift' => null, 'time_range' => null, 'label' => 'ASSESSMENT']);
        ShiftCode::firstOrCreate(['code' => 'C'], ['shift' => null, 'time_range' => null, 'label' => 'CUTI']);
        ShiftCode::firstOrCreate(['code' => 'S'], ['shift' => null, 'time_range' => null, 'label' => 'SAKIT']);

        $manager = User::factory()->create([
            'division_id' => $cabin->id,
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $manager->assignRole(RoleHelper::MANAGER);

        $cod = User::factory()->create([
            'division_id' => $cabin->id,
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $cod->assignRole(RoleHelper::COD);

        $hrAll = User::factory()->create([
            'division_id' => $cabin->id,
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $hrAll->givePermissionTo([
            'hr.view',
            'hr.view_all',
            'hr.manage',
            'workforce.request',
            'workforce.approve',
            'registry.view_all',
            'registry.pas.view',
            'registry.training.view',
            'registry.assess_internal.view',
            'registry.assess_internal.manage',
            'registry.assess_hc.view',
            'registry.assess_hc.manage',
        ]);

        return compact('manager', 'cod', 'hrAll', 'cabin', 'cleaning', 'position');
    }

    public function test_expiry_status_three_two_one_month_tiers_and_missing_dates(): void
    {
        $ref = Carbon::parse('2026-11-11');

        $this->assertSame(
            ExpiryStatus::TIER_SAFE,
            ExpiryStatus::tier(Carbon::parse('2027-03-01'), 3, 2, 1, $ref, true)
        );
        $this->assertSame(
            ExpiryStatus::TIER_EARLY,
            ExpiryStatus::tier(Carbon::parse('2027-01-25'), 3, 2, 1, $ref, true)
        );
        $this->assertSame(
            ExpiryStatus::TIER_ATTENTION,
            ExpiryStatus::tier(Carbon::parse('2026-12-28'), 3, 2, 1, $ref, true)
        );
        $this->assertSame(
            ExpiryStatus::TIER_CRITICAL,
            ExpiryStatus::tier(Carbon::parse('2026-11-25'), 3, 2, 1, $ref, true)
        );
        $this->assertSame(
            ExpiryStatus::TIER_EXPIRED,
            ExpiryStatus::tier(Carbon::parse('2026-11-01'), 3, 2, 1, $ref, true)
        );
        $this->assertSame(
            ExpiryStatus::TIER_MISSING,
            ExpiryStatus::tier(null, 3, 2, 1, $ref, true)
        );
        $this->assertSame(
            ExpiryStatus::TIER_NONE,
            ExpiryStatus::tier(null, 3, 2, 1, $ref, false)
        );

        $earlyMeta = ExpiryStatus::tierMeta(ExpiryStatus::TIER_EARLY, 75);
        $attentionMeta = ExpiryStatus::tierMeta(ExpiryStatus::TIER_ATTENTION, 47);
        $criticalMeta = ExpiryStatus::tierMeta(ExpiryStatus::TIER_CRITICAL, 14);
        $expiredMeta = ExpiryStatus::tierMeta(ExpiryStatus::TIER_EXPIRED, -10);

        $this->assertSame('Early Notice (3–2 Mo)', $earlyMeta['label']);
        $this->assertSame('Need Attention (2–1 Mo)', $attentionMeta['label']);
        $this->assertSame('Critical (<= 1 Mo)', $criticalMeta['label']);
        $this->assertSame('Expired', $expiredMeta['label']);
        $this->assertStringContainsString('3–2 bulan', $earlyMeta['hint_id']);
        $this->assertGreaterThan($attentionMeta['weight'], $criticalMeta['weight']);
        $this->assertGreaterThan($earlyMeta['weight'], $attentionMeta['weight']);
    }

    public function test_all_station_discovery_course_rules_open_sessions_and_course_filter(): void
    {
        $fx = $this->seedWorkforceAndHrFixture();

        $empCgk = Employee::create([
            'nik' => '910001',
            'name' => 'ANDI PRATAMA',
            'station' => 'CGK',
            'division_id' => $fx['cabin']->id,
            'position_id' => $fx['position']->id,
            'job_title' => 'Cabin Technician',
            'status' => 'Aktif',
        ]);
        $empKul = Employee::create([
            'nik' => '910002',
            'name' => 'RAHMAT HIDAYAT',
            'station' => 'KUL',
            'division_id' => $fx['cleaning']->id,
            'position_id' => $fx['position']->id,
            'job_title' => 'Cabin Support',
            'status' => 'Aktif',
        ]);
        Employee::create([
            'nik' => '910003',
            'name' => 'DEWI SARI',
            'station' => 'SUB',
            'division_id' => $fx['cabin']->id,
            'status' => 'Aktif',
        ]);
        RosterEntry::create([
            'work_date' => '2026-11-12',
            'station' => 'AMQ',
            'employee_id' => '910004',
            'employee_name' => 'YUSUF MALIK',
            'position' => 'TECHNICIAN',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);
        RegistryRecord::create([
            'module' => 'pas',
            'division_id' => $fx['cabin']->id,
            'title' => 'UPG HOLDER',
            'due_date' => '2027-06-01',
            'data' => [
                'nik' => '910005',
                'holder' => 'UPG HOLDER',
                'airport' => 'UPG',
                'valid_until' => '2027-06-01',
            ],
        ]);

        $prediction = app(TrainingPredictionService::class);
        $stations = $prediction->allStations();
        foreach (['AMQ', 'CGK', 'KUL', 'SUB', 'UPG'] as $expectedSta) {
            $this->assertContains($expectedSta, $stations);
        }

        $courseSms = TrainingCourse::create([
            'code' => 'SMS',
            'name' => 'Safety Management System',
            'category' => 'Mandatory Training',
            'is_mandatory' => true,
            'is_recurrent' => true,
            'validity_months' => 24,
            'renewal_lead_months' => 3,
            'typical_duration_days' => 2,
            'default_batch_capacity' => 15,
            'max_concurrent_per_station' => 2,
            'min_station_active_pct' => 75,
            'is_active' => true,
        ]);

        EmployeeTraining::create([
            'employee_id' => $empCgk->id,
            'employee_nik' => '910001',
            'employee_name' => 'ANDI PRATAMA',
            'station' => 'CGK',
            'category' => 'Mandatory Training',
            'training_course_id' => $courseSms->id,
            'course_name' => 'Safety Management System',
            'course_date' => today()->subMonths(25)->toDateString(),
            'last_recurrent_date' => today()->subMonths(25)->toDateString(),
            'expiry_date' => today()->subMonth()->toDateString(),
            'status' => 'expired',
        ]);
        EmployeeTraining::create([
            'employee_id' => $empKul->id,
            'employee_nik' => '910002',
            'employee_name' => 'RAHMAT HIDAYAT',
            'station' => 'KUL',
            'category' => 'Mandatory Training',
            'course_name' => 'Human Factors Recurrent',
            'course_date' => today()->subMonths(2)->toDateString(),
            'expiry_date' => today()->addMonths(22)->toDateString(),
            'status' => 'valid',
        ]);

        // Course config rule edit + recalculate via Hr\Training
        Livewire::actingAs($fx['hrAll'])
            ->test(Training::class)
            ->call('openCreateCourseModal')
            ->set('courseCode', 'EWIS')
            ->set('courseName', 'EWIS Recurrent')
            ->set('courseCategory', 'Mandatory Training')
            ->set('courseValidityMonths', 24)
            ->set('courseDurationDays', 2)
            ->call('saveCourseConfig')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('training_courses', ['code' => 'EWIS', 'name' => 'EWIS Recurrent']);

        Livewire::actingAs($fx['hrAll'])
            ->test(Training::class)
            ->call('openCourseConfigModal', $courseSms->id)
            ->set('courseValidityMonths', 36)
            ->call('saveCourseConfig', recalculate: true)
            ->assertHasNoErrors();

        $this->assertSame(
            today()->subMonths(25)->addMonthsNoOverflow(36)->toDateString(),
            EmployeeTraining::where('employee_nik', '910001')->firstOrFail()->expiry_date->toDateString()
        );

        // Open batch session creation and availability tab
        $batchStart = today()->addDays(10)->toDateString();
        $batchEnd = today()->addDays(11)->toDateString();
        Livewire::actingAs($fx['hrAll'])
            ->test(Training::class)
            ->call('openCreateSessionModal', $courseSms->id, $batchStart, $batchEnd)
            ->set('sessionHostStation', 'ALL')
            ->set('sessionCapacity', 12)
            ->call('saveTrainingSession')
            ->assertHasNoErrors()
            ->assertSet('tab', 'availability')
            ->assertSee('Safety Management System Batch');

        $this->assertDatabaseHas('training_sessions', [
            'training_course_id' => $courseSms->id,
            'host_station' => 'ALL',
            'status' => TrainingSession::STATUS_OPEN,
        ]);

        // Course filter via filterByCourseId isolates SMS row cleanly
        Livewire::actingAs($fx['hrAll'])
            ->test(Training::class)
            ->call('filterByCourseId', $courseSms->id, 'matrix')
            ->assertSet('tab', 'matrix')
            ->assertSet('courseFilter', 'Safety Management System')
            ->assertSee('ANDI PRATAMA')
            ->assertDontSee('RAHMAT HIDAYAT');
    }

    public function test_conflict_service_layers_and_conflict_free_suggestions(): void
    {
        $fx = $this->seedWorkforceAndHrFixture();

        $niks = ['920001', '920002', '920003', '920004'];
        foreach ($niks as $idx => $nik) {
            $name = 'CREW MEMBER '.($idx + 1);
            Employee::create([
                'nik' => $nik,
                'name' => $name,
                'station' => 'CGK',
                'division_id' => $fx['cabin']->id,
                'status' => 'Aktif',
            ]);
            foreach (['2026-11-16', '2026-11-17', '2026-11-18', '2026-11-19', '2026-11-20'] as $ds) {
                RosterEntry::create([
                    'work_date' => $ds,
                    'station' => 'CGK',
                    'employee_id' => $nik,
                    'employee_name' => $name,
                    'position' => 'MECHANIC',
                    'team' => 'CBM',
                    'shift_code' => $nik === '920002' && $ds === '2026-11-18' ? 'C' : 'P40',
                    'shift' => $nik === '920002' && $ds === '2026-11-18' ? null : 'PAGI',
                ]);
            }
        }

        // Layer 1A: pending SPD request on 2026-11-16..17 for 920001
        $requestService = app(RosterScheduleRequestService::class);
        $requestService->submit([
            'module_type' => RosterScheduleRequest::MODULE_SPD,
            'employee_nik' => '920001',
            'station' => 'CGK',
            'start_date' => '2026-11-16',
            'end_date' => '2026-11-17',
            'title' => 'Line Station Audit SUB',
        ], $fx['cod']);

        $conflicts = app(TrainingConflictService::class);

        $l1RequestBlock = $conflicts->assessCandidates(['920001'], '2026-11-16', '2026-11-17');
        $this->assertFalse($l1RequestBlock['ok']);
        $this->assertTrue($l1RequestBlock['has_hard_block']);
        $this->assertSame('schedule_request', $l1RequestBlock['hard_blocks'][0]['type']);

        // Layer 1B: Roster Leave (C) on 2026-11-18 for 920002
        $l1RosterBlock = $conflicts->assessCandidates(['920002'], '2026-11-18', '2026-11-18');
        $this->assertFalse($l1RosterBlock['ok']);
        $this->assertTrue($l1RosterBlock['has_hard_block']);
        $this->assertSame('roster_entry', $l1RosterBlock['hard_blocks'][0]['type']);

        // Layer 2: incompatible course batch overlap
        $courseHf = TrainingCourse::create([
            'code' => 'HF',
            'name' => 'Human Factors',
            'category' => 'Mandatory Training',
            'is_active' => true,
        ]);
        $courseSms = TrainingCourse::create([
            'code' => 'SMS',
            'name' => 'Safety Management System',
            'category' => 'Mandatory Training',
            'incompatible_course_codes' => ['HF'],
            'max_concurrent_per_station' => 2,
            'min_station_active_pct' => 75,
            'is_active' => true,
        ]);
        TrainingSession::create([
            'session_code' => 'HF-202611-01',
            'training_course_id' => $courseHf->id,
            'title' => 'Human Factors Batch',
            'host_station' => 'ALL',
            'delivery_mode' => 'classroom',
            'start_date' => '2026-11-19',
            'end_date' => '2026-11-20',
            'capacity' => 15,
            'status' => TrainingSession::STATUS_OPEN,
        ]);

        // Layer 3: CGK headcount=4 -> stationDailyCap=1; nominating 920003 & 920004 exceeds station quorum AND triggers cohort warning
        $l23Assessment = $conflicts->assessCandidates(['920003', '920004'], '2026-11-19', '2026-11-20', $courseSms->id);
        $this->assertFalse($l23Assessment['ok']);
        $this->assertFalse($l23Assessment['has_hard_block']);
        $this->assertTrue($l23Assessment['has_station_block']);
        $this->assertNotEmpty($l23Assessment['cohort_warnings']);
        $this->assertSame(1, $conflicts->stationDailyCap(4, $courseSms));
        $this->assertTrue($l23Assessment['station_checks'][0]['exceeded']);

        // Conflict-free window suggestions skip 920001's busy SPD window (16-17 Nov)
        $suggestions = $conflicts->suggestConflictFreeWindows(['920001'], 2, $courseSms->id, Carbon::parse('2026-11-16'), 30, 3);
        $this->assertNotEmpty($suggestions);
        $this->assertGreaterThanOrEqual('2026-11-18', $suggestions[0]['start_date']);

        // Submit blocked by station quorum unless approver provides written override
        $requestService->submit([
            'module_type' => RosterScheduleRequest::MODULE_TRAINING,
            'employee_nik' => '920003',
            'station' => 'CGK',
            'training_course_id' => $courseSms->id,
            'start_date' => '2026-11-19',
            'end_date' => '2026-11-20',
            'title' => 'SMS Wave 1',
        ], $fx['cod']);

        $blockedExceptionThrown = false;
        try {
            $requestService->submit([
                'module_type' => RosterScheduleRequest::MODULE_TRAINING,
                'employee_nik' => '920004',
                'station' => 'CGK',
                'training_course_id' => $courseSms->id,
                'start_date' => '2026-11-19',
                'end_date' => '2026-11-20',
                'title' => 'SMS Same Day Breach',
            ], $fx['cod']);
        } catch (ValidationException $e) {
            $blockedExceptionThrown = true;
            $this->assertArrayHasKey('training_conflict', $e->errors());
        }
        $this->assertTrue($blockedExceptionThrown, 'Second CGK trainee on same date must be blocked by station quorum.');

        $overrideReq = $requestService->submit([
            'module_type' => RosterScheduleRequest::MODULE_TRAINING,
            'employee_nik' => '920004',
            'station' => 'CGK',
            'training_course_id' => $courseSms->id,
            'start_date' => '2026-11-19',
            'end_date' => '2026-11-20',
            'title' => 'SMS Approved Exception',
            'conflict_override_reason' => 'Operational relief standby crew arranged by duty manager',
        ], $fx['manager']);

        $this->assertSame(RosterScheduleRequest::STATUS_PENDING, $overrideReq->status);
    }

    public function test_balanced_wave_planner_and_approval_gate_invariant(): void
    {
        $fx = $this->seedWorkforceAndHrFixture();

        $course = TrainingCourse::create([
            'code' => 'DG',
            'name' => 'Dangerous Goods Recurrent',
            'category' => 'Mandatory Training',
            'is_mandatory' => true,
            'is_recurrent' => true,
            'validity_months' => 24,
            'renewal_lead_months' => 3,
            'typical_duration_days' => 2,
            'default_batch_capacity' => 10,
            'max_concurrent_per_station' => 2,
            'min_station_active_pct' => 75,
            'is_active' => true,
        ]);

        $crew = [
            ['nik' => '930001', 'name' => 'AMQ ONE', 'station' => 'AMQ'],
            ['nik' => '930002', 'name' => 'AMQ TWO', 'station' => 'AMQ'],
            ['nik' => '930003', 'name' => 'CGK ONE', 'station' => 'CGK'],
        ];

        $rosterStart = today();
        foreach ($crew as $c) {
            $emp = Employee::create([
                'nik' => $c['nik'],
                'name' => $c['name'],
                'station' => $c['station'],
                'company' => 'AAS',
                'division_id' => $fx['cabin']->id,
                'status' => 'Aktif',
            ]);
            EmployeeTraining::create([
                'employee_id' => $emp->id,
                'employee_nik' => $c['nik'],
                'employee_name' => $c['name'],
                'station' => $c['station'],
                'company' => 'AAS',
                'category' => 'Mandatory Training',
                'training_course_id' => $course->id,
                'course_name' => $course->name,
                'course_date' => today()->subMonths(23)->toDateString(),
                'expiry_date' => today()->addDays(15)->toDateString(),
                'status' => 'expiring_soon',
            ]);

            for ($d = 0; $d <= 20; $d++) {
                RosterEntry::create([
                    'work_date' => $rosterStart->copy()->addDays($d)->toDateString(),
                    'station' => $c['station'],
                    'employee_id' => $c['nik'],
                    'employee_name' => $c['name'],
                    'position' => 'TECHNICIAN',
                    'team' => 'CBM',
                    'shift_code' => 'P40',
                    'shift' => 'PAGI',
                ]);
            }
        }

        // Direct service check: AMQ has 2 due personnel and cap=1 -> must split into >= 2 non-overlapping waves
        $waves = app(TrainingPredictionService::class)->planBalancedWaves(
            $course->id,
            ['930001', '930002', '930003'],
            today()->addDays(3)
        );
        $this->assertGreaterThanOrEqual(2, count($waves));
        $this->assertLessThanOrEqual(1, $waves[0]['stations']['AMQ'] ?? 0);
        $this->assertLessThan($waves[1]['start_date'], $waves[0]['end_date']);

        // Commit balanced waves via Hr\Training Livewire component
        Livewire::actingAs($fx['manager'])
            ->test(Training::class)
            ->call('openWavePlanner', $course->id)
            ->assertSet('isWaveModalOpen', true)
            ->call('commitPlannedWaves')
            ->assertHasNoErrors()
            ->assertSet('isWaveModalOpen', false)
            ->assertSet('tab', 'assignments');

        $requests = RosterScheduleRequest::where('training_course_id', $course->id)->orderBy('start_date')->get();
        $this->assertCount(3, $requests);
        $this->assertTrue($requests->every(fn (RosterScheduleRequest $r): bool => $r->status === RosterScheduleRequest::STATUS_PENDING));

        // Approval Gate Invariant: RosterEntry rows must still be P40 / PAGI while requests are pending
        foreach ($requests as $req) {
            $entry = RosterEntry::where('employee_id', $req->employee_nik)
                ->whereDate('work_date', $req->start_date->toDateString())
                ->firstOrFail();
            $this->assertSame('P40', $entry->shift_code);
            $this->assertSame('PAGI', $entry->shift);
        }

        // Approving requests converts RosterEntry rows into shift_code = 'TR', shift = null
        $service = app(RosterScheduleRequestService::class);
        foreach ($requests as $req) {
            $service->approve($req, $fx['manager'], 'Approved wave assignment');
            $entry = RosterEntry::where('employee_id', $req->employee_nik)
                ->whereDate('work_date', $req->start_date->toDateString())
                ->firstOrFail();
            $this->assertSame('TR', $entry->shift_code);
            $this->assertNull($entry->shift);
        }

        // Completing a session renews employee training certificates to valid + new expiry
        $firstSession = TrainingSession::where('training_course_id', $course->id)->orderBy('start_date')->firstOrFail();
        Livewire::actingAs($fx['manager'])
            ->test(Training::class)
            ->call('completeSession', $firstSession->id)
            ->assertHasNoErrors();

        $this->assertSame(TrainingSession::STATUS_COMPLETED, $firstSession->fresh()->status);

        $attendedNik = RosterScheduleRequest::where('training_session_id', $firstSession->id)->value('employee_nik');
        $renewedCert = EmployeeTraining::where('employee_nik', $attendedNik)->where('training_course_id', $course->id)->firstOrFail();
        $this->assertSame('valid', $renewedCert->status);
        $this->assertSame($firstSession->end_date->toDateString(), $renewedCert->last_recurrent_date->toDateString());
        $this->assertSame(
            $firstSession->end_date->copy()->addMonthsNoOverflow(24)->toDateString(),
            $renewedCert->expiry_date->toDateString()
        );
        $this->assertSame(
            $firstSession->end_date->copy()->addMonthsNoOverflow(21)->toDateString(),
            $renewedCert->target_next_date->toDateString()
        );
    }

    public function test_employee_database_four_domains_split_columns_and_filters(): void
    {
        $fx = $this->seedWorkforceAndHrFixture();

        $empCritical = Employee::create([
            'nik' => '940001',
            'name' => 'FARHAN AKBAR',
            'station' => 'CGK',
            'division_id' => $fx['cabin']->id,
            'position_id' => $fx['position']->id,
            'job_title' => 'Lead Cabin Tech',
            'contract_type' => 'PKWT',
            'contract_end' => today()->addDays(20)->toDateString(),
            'id_card_no' => 'IDC-940001',
            'id_card_expiry' => null, // Missing ID card date
            'status' => 'Aktif',
        ]);
        $empEarly = Employee::create([
            'nik' => '940002',
            'name' => 'INTAN PERMATA',
            'station' => 'KUL',
            'division_id' => $fx['cleaning']->id,
            'position_id' => $fx['position']->id,
            'job_title' => 'AIEC Coordinator',
            'contract_type' => 'PKWT',
            'contract_end' => today()->addMonths(12)->toDateString(),
            'id_card_no' => 'IDC-940002',
            'id_card_expiry' => today()->addDays(75)->toDateString(),
            'status' => 'Aktif',
        ]);

        RegistryRecord::create([
            'module' => 'pas',
            'division_id' => $fx['cabin']->id,
            'title' => 'FARHAN AKBAR',
            'due_date' => today()->addDays(45)->toDateString(),
            'data' => [
                'nik' => '940001',
                'holder' => 'FARHAN AKBAR',
                'airport' => 'CGK',
                'pas_no' => 'PAS-940001',
                'valid_until' => today()->addDays(45)->toDateString(),
            ],
        ]);
        EmployeeTraining::create([
            'employee_id' => $empCritical->id,
            'employee_nik' => '940001',
            'employee_name' => 'FARHAN AKBAR',
            'station' => 'CGK',
            'category' => 'Mandatory Training',
            'course_name' => 'SMS Recurrent',
            'expiry_date' => today()->addDays(15)->toDateString(),
            'status' => 'expiring_soon',
        ]);
        EmployeeTraining::create([
            'employee_id' => $empEarly->id,
            'employee_nik' => '940002',
            'employee_name' => 'INTAN PERMATA',
            'station' => 'KUL',
            'category' => 'Mandatory Training',
            'course_name' => 'SMS Recurrent',
            'expiry_date' => today()->addYear()->toDateString(),
            'status' => 'valid',
        ]);

        $component = Livewire::actingAs($fx['hrAll'])->test(Employees::class);

        // Split headers + 4 mandatory domain headers (ID only, without NIK)
        $component->assertDontSee('ID / NIK');
        foreach (['ID', 'NAME', 'DIVISION', 'STATION', 'POSITION', 'AIRPORT PASS', 'CONTRACT', 'ID CARD', 'STATUS'] as $header) {
            $component->assertSee($header);
        }

        // Filter by NIK search, division, station, domain expiry filters, tier, and perPage clamping
        $component->set('search', '940002')
            ->assertSee('INTAN PERMATA')
            ->assertDontSee('FARHAN AKBAR')
            ->call('resetFilters')
            ->set('divisionFilter', (string) $fx['cabin']->id)
            ->assertSee('FARHAN AKBAR')
            ->assertDontSee('INTAN PERMATA')
            ->set('divisionFilter', '')
            ->set('stationFilter', 'KUL')
            ->assertSee('INTAN PERMATA')
            ->assertDontSee('FARHAN AKBAR')
            ->set('stationFilter', '')
            ->set('expiryFilter', 'id_card_missing')
            ->assertSee('FARHAN AKBAR')
            ->assertDontSee('INTAN PERMATA')
            ->set('expiryFilter', 'pas')
            ->assertSee('FARHAN AKBAR')
            ->set('expiryFilter', 'training')
            ->assertSee('FARHAN AKBAR')
            ->assertDontSee('INTAN PERMATA')
            ->set('expiryFilter', '')
            ->set('tierFilter', 'critical')
            ->assertSee('FARHAN AKBAR')
            ->assertDontSee('INTAN PERMATA')
            ->set('perPage', 50)
            ->assertSet('perPage', 50)
            ->set('perPage', 999)
            ->assertSet('perPage', 15);
    }

    public function test_workforce_panels_split_columns_filters_and_alert_pagination(): void
    {
        $fx = $this->seedWorkforceAndHrFixture();
        $workDate = '2026-10-05';

        // Seed 17 active unrecorded P40 roster staff across 2 divisions/stations/teams + 1 C + 1 S
        for ($i = 1; $i <= 17; $i++) {
            $isSecondGroup = $i === 17;
            $nik = sprintf('95%04d', $i);
            $name = $isSecondGroup ? 'ZARA OUTSTATION' : sprintf('ALPHA CREW %02d', $i);
            $sta = $isSecondGroup ? 'KUL' : 'CGK';
            $div = $isSecondGroup ? $fx['cleaning'] : $fx['cabin'];
            $tm = $isSecondGroup ? 'AIEC' : 'CBM';

            Employee::create([
                'nik' => $nik,
                'name' => $name,
                'station' => $sta,
                'division_id' => $div->id,
                'position_id' => $fx['position']->id,
                'job_title' => 'Technician',
                'status' => 'Aktif',
            ]);
            RosterEntry::create([
                'work_date' => $workDate,
                'station' => $sta,
                'employee_id' => $nik,
                'employee_name' => $name,
                'position' => 'TECHNICIAN',
                'team' => $tm,
                'shift_code' => $i === 16 ? 'S40' : 'P40',
                'shift' => $i === 16 ? 'SIANG' : 'PAGI',
            ]);
        }

        RosterEntry::create([
            'work_date' => $workDate,
            'station' => 'CGK',
            'employee_id' => '950091',
            'employee_name' => 'CUTI STAFF',
            'position' => 'TECHNICIAN',
            'team' => 'CBM',
            'shift_code' => 'C',
            'shift' => null,
        ]);
        RosterEntry::create([
            'work_date' => $workDate,
            'station' => 'CGK',
            'employee_id' => '950092',
            'employee_name' => 'SAKIT STAFF',
            'position' => 'TECHNICIAN',
            'team' => 'CBM',
            'shift_code' => 'S',
            'shift' => null,
        ]);

        // Seed requests across stations/divisions/teams on another date
        $reqService = app(RosterScheduleRequestService::class);
        $reqService->submit([
            'module_type' => RosterScheduleRequest::MODULE_TRAINING,
            'employee_nik' => '950001',
            'station' => 'CGK',
            'team' => 'CBM',
            'start_date' => '2026-10-10',
            'end_date' => '2026-10-10',
            'title' => 'CGK Technical Drill',
        ], $fx['cod']);
        $reqService->submit([
            'module_type' => RosterScheduleRequest::MODULE_SPD,
            'employee_nik' => '950017',
            'station' => 'KUL',
            'team' => 'AIEC',
            'start_date' => '2026-10-11',
            'end_date' => '2026-10-11',
            'title' => 'KUL Turnaround Duty',
        ], $fx['cod']);

        $wf = Livewire::actingAs($fx['manager'])
            ->test(WorkforceDashboard::class)
            ->set('activeDate', $workDate)
            ->call('setTab', 'alerts');

        // Split headers on Unrecorded Staff panel (ID only, without NIK)
        $wf->assertDontSee('ID / NIK');
        foreach (['DATE', 'ID', 'NAME', 'DIVISION', 'STATION', 'POSITION', 'TEAM', 'ROSTER SHIFT'] as $hdr) {
            $wf->assertSee($hdr);
        }

        // Pagination 15/page across 17 unresolved alerts + stable unfiltered KPI count
        $wf->set('alertPerPage', 15)
            ->assertSee('Unrecorded Scheduled Staff Notifications (17)')
            ->assertSee('Showing')
            ->assertSee('Page 1 / 2')
            ->call('setAlertPage', 2)
            ->assertSet('alertPage', 2)
            ->assertSee('Page 2 / 2');

        // Alert multi-criteria filters
        $wf->set('alertStationFilter', 'KUL')
            ->assertSee('ZARA OUTSTATION')
            ->assertDontSee('ALPHA CREW 01')
            ->call('resetAlertFilters')
            ->set('alertDivisionFilter', 'AIEC')
            ->assertSee('ZARA OUTSTATION')
            ->set('alertDivisionFilter', '')
            ->set('alertTeamFilter', 'AIEC')
            ->assertSee('ZARA OUTSTATION')
            ->set('alertTeamFilter', '')
            ->set('alertShiftFilter', 'S40')
            ->assertSee('ALPHA CREW 16')
            ->assertDontSee('ALPHA CREW 01')
            ->set('alertShiftFilter', '')
            ->set('alertSearch', '950002')
            ->assertSee('ALPHA CREW 02')
            ->call('resetAlertFilters')
            ->assertSee('Unrecorded Scheduled Staff Notifications (17)');

        // Schedule Requests panel split columns & filters
        $wf->call('setTab', 'requests')
            ->assertSee('DIVISION')
            ->assertSee('STATION')
            ->assertSee('TEAM')
            ->set('reqStationFilter', 'KUL')
            ->assertSee('ZARA OUTSTATION')
            ->assertDontSee('ALPHA CREW 01')
            ->call('resetReqFilters')
            ->set('reqDivisionFilter', (string) $fx['cabin']->id)
            ->assertSee('ALPHA CREW 01')
            ->assertDontSee('ZARA OUTSTATION')
            ->call('resetReqFilters')
            ->set('reqTeamFilter', 'AIEC')
            ->assertSee('ZARA OUTSTATION')
            ->assertDontSee('ALPHA CREW 01');
    }

    public function test_split_columns_and_filters_return_ok_across_all_workforce_and_registry_modules(): void
    {
        $fx = $this->seedWorkforceAndHrFixture();
        $workDate = '2026-10-08';

        Employee::create([
            'nik' => '960001',
            'name' => 'GITA RAMADHANI',
            'station' => 'CGK',
            'division_id' => $fx['cabin']->id,
            'position_id' => $fx['position']->id,
            'job_title' => 'Cabin Technician',
            'status' => 'Aktif',
        ]);
        Employee::create([
            'nik' => '960002',
            'name' => 'HENDRA GUNAWAN',
            'station' => 'SUB',
            'division_id' => $fx['cleaning']->id,
            'position_id' => $fx['position']->id,
            'job_title' => 'AIEC Specialist',
            'status' => 'Aktif',
        ]);

        RosterEntry::create([
            'work_date' => $workDate,
            'station' => 'CGK',
            'employee_id' => '960001',
            'employee_name' => 'GITA RAMADHANI',
            'position' => 'TECHNICIAN',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);
        RosterEntry::create([
            'work_date' => $workDate,
            'station' => 'SUB',
            'employee_id' => '960002',
            'employee_name' => 'HENDRA GUNAWAN',
            'position' => 'CLEANING',
            'team' => 'AIEC',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        $nsrdi = NsrdiLog::withoutEvents(fn () => NsrdiLog::forceCreate([
            'nsrdi_number' => 'NS9601',
            'aircraft_registration' => 'PK-ABC',
            'description' => 'SEAT COVER REPAIR',
            'category' => 'CABIN',
            'status' => 'Closed',
            'act_station' => 'CGK',
            'close_date' => $workDate,
            'plan_date' => $workDate,
            'is_submitted' => true,
        ]));
        JobCrew::create([
            'jobable_type' => 'nsrdi_log',
            'jobable_id' => $nsrdi->id,
            'employee_ref' => '960001',
            'man_hour' => 1.5,
            'work_date' => $workDate,
            'station' => 'CGK',
        ]);

        $spdService = app(RosterScheduleRequestService::class);
        $spdCgk = $spdService->submit([
            'module_type' => RosterScheduleRequest::MODULE_SPD,
            'employee_nik' => '960001',
            'station' => 'CGK',
            'team' => 'CBM',
            'start_date' => $workDate,
            'end_date' => $workDate,
            'title' => 'SPD Inspection CGK',
            'location' => 'DPS',
        ], $fx['cod']);
        $spdService->approve($spdCgk, $fx['manager']);

        $spdSub = $spdService->submit([
            'module_type' => RosterScheduleRequest::MODULE_SPD,
            'employee_nik' => '960002',
            'station' => 'SUB',
            'team' => 'AIEC',
            'start_date' => $workDate,
            'end_date' => $workDate,
            'title' => 'SPD Support SUB',
            'location' => 'UPG',
        ], $fx['cod']);
        $spdService->approve($spdSub, $fx['manager']);

        // HTTP 200 across all modules
        foreach (['/modules/workforce', '/modules/spd', '/modules/assessment', '/modules/roster', '/hr/employees', '/hr/training', '/registry/assess_hc'] as $uri) {
            $this->actingAs($fx['hrAll'])->get($uri)->assertOk();
        }

        // 1. SPD module split columns & synced roster log filters
        Livewire::actingAs($fx['hrAll'])
            ->test(SpdIndex::class)
            ->set('activeDate', $workDate)
            ->set('month', '2026-10')
            ->assertSee('ID')
            ->assertDontSee('ID / NIK')
            ->assertSee('DIVISION')
            ->assertSee('STATION')
            ->assertSee('TEAM')
            ->call('setTab', 'roster_log')
            ->assertSee('GITA RAMADHANI')
            ->assertSee('HENDRA GUNAWAN')
            ->set('logSearch', '960002')
            ->assertSee('HENDRA GUNAWAN')
            ->assertDontSee('GITA RAMADHANI')
            ->call('resetLogFilters')
            ->set('logDivisionFilter', (string) $fx['cabin']->id)
            ->assertSee('GITA RAMADHANI')
            ->assertDontSee('HENDRA GUNAWAN')
            ->call('resetLogFilters')
            ->set('logTeamFilter', 'AIEC')
            ->assertSee('HENDRA GUNAWAN')
            ->assertDontSee('GITA RAMADHANI');

        // 2. Assessment module scoreStationFilter & optional nik/station
        Livewire::actingAs($fx['hrAll'])
            ->test(AssessmentIndex::class)
            ->call('setTab', 'internal')
            ->call('openCreateScoreModal', 'assess_internal')
            ->set('scoreDivisionId', $fx['cabin']->id)
            ->set('scoreForm.nik', '960001')
            ->set('scoreForm.employee', 'GITA RAMADHANI')
            ->set('scoreForm.station', 'CGK')
            ->set('scoreForm.period', '2026-10')
            ->set('scoreForm.score', '95')
            ->set('scoreForm.grade', 'A')
            ->call('saveScoreRecord')
            ->assertHasNoErrors()
            ->call('openCreateScoreModal', 'assess_internal')
            ->set('scoreDivisionId', $fx['cleaning']->id)
            ->set('scoreForm.nik', '960002')
            ->set('scoreForm.employee', 'HENDRA GUNAWAN')
            ->set('scoreForm.station', 'SUB')
            ->set('scoreForm.period', '2026-10')
            ->set('scoreForm.score', '88')
            ->set('scoreForm.grade', 'B')
            ->call('saveScoreRecord')
            ->assertHasNoErrors()
            ->assertSee('ID')
            ->assertDontSee('ID / NIK')
            ->assertSee('DIVISION')
            ->assertSee('STATION')
            ->set('scoreStationFilter', 'SUB')
            ->assertSee('HENDRA GUNAWAN')
            ->assertDontSee('GITA RAMADHANI')
            ->call('resetScoreFilters')
            ->assertSee('GITA RAMADHANI');

        // 3. Roster module daily / monthly / daily_report split headers
        Livewire::actingAs($fx['hrAll'])
            ->test(RosterIndex::class)
            ->set('date', $workDate)
            ->set('month', '2026-10')
            ->call('setTab', 'daily')
            ->assertSee('ID')
            ->assertDontSee('ID / NIK')
            ->assertSee('DIVISION')
            ->assertSee('STATION')
            ->assertSee('POSITION')
            ->assertSee('TEAM')
            ->call('setTab', 'monthly')
            ->assertSee('ID')
            ->assertDontSee('ID / NIK')
            ->assertSee('DIVISION')
            ->assertSee('STATION')
            ->call('setTab', 'daily_report')
            ->assertSee('ID')
            ->assertDontSee('ID / NIK')
            ->assertSee('DIVISION')
            ->assertSee('STATION')
            ->assertSee('GITA RAMADHANI');

        // 4. Registry module (/registry/assess_hc) stationFilter & metadata columns
        RegistryRecord::create([
            'module' => 'assess_hc',
            'division_id' => $fx['cabin']->id,
            'title' => 'GITA RAMADHANI',
            'data' => ['employee' => 'GITA RAMADHANI', 'period' => '2026-10', 'score' => 91, 'grade' => 'A', 'assessor' => 'HC Lead'],
        ]);
        RegistryRecord::create([
            'module' => 'assess_hc',
            'division_id' => $fx['cleaning']->id,
            'title' => 'HENDRA GUNAWAN',
            'data' => ['employee' => 'HENDRA GUNAWAN', 'period' => '2026-10', 'score' => 84, 'grade' => 'B', 'assessor' => 'HC Lead'],
        ]);

        Livewire::actingAs($fx['hrAll'])
            ->test(RegistryIndex::class, ['module' => 'assess_hc'])
            ->assertSee('ID')
            ->assertDontSee('ID / NIK')
            ->assertSee('STATION')
            ->assertSee('960001')
            ->set('stationFilter', 'SUB')
            ->assertSee('HENDRA GUNAWAN')
            ->assertDontSee('GITA RAMADHANI')
            ->call('resetFilters')
            ->assertSee('GITA RAMADHANI');
    }

    public function test_training_export_includes_annual_forecast_and_certificate_upload_flow(): void
    {
        Storage::fake('public');
        $fx = $this->seedWorkforceAndHrFixture();

        // 1. Verify TrainingExport sheets include Annual Forecast
        $export = new TrainingExport;
        $sheets = $export->sheets();
        $sheetTitles = array_map(fn ($s) => $s->title(), $sheets);

        $this->assertContains('Summary Pivot', $sheetTitles);
        $this->assertContains('Training Matrix Data', $sheetTitles);
        $this->assertContains('Recurrent Expiry (HF & SMS)', $sheetTitles);
        $this->assertContains('Training Types & Forecast', $sheetTitles);
        $this->assertContains('Annual Forecast (2024-2030)', $sheetTitles);

        // 2. Test Certificate Upload via Livewire modal
        $emp = Employee::create([
            'nik' => '990001',
            'name' => 'KURNIAWAN TEST',
            'station' => 'CGK',
            'division_id' => $fx['cabin']->id,
            'position_id' => $fx['position']->id,
            'status' => 'Aktif',
        ]);
        $record = EmployeeTraining::create([
            'employee_id' => $emp->id,
            'employee_nik' => $emp->nik,
            'employee_name' => $emp->name,
            'station' => $emp->station,
            'category' => 'Mandatory Training',
            'course_name' => 'Human Factor Recurrent',
            'status' => 'valid',
            'course_date' => '2026-05-10',
            'expiry_date' => '2028-05-10',
        ]);

        $file = UploadedFile::fake()->create('certificate_sample.pdf', 500, 'application/pdf');

        Livewire::actingAs($fx['hrAll'])
            ->test(Training::class)
            ->call('openEditCertModal', $record->id)
            ->assertSet('editingCertId', $record->id)
            ->set('certFile', $file)
            ->call('saveCertUpdate')
            ->assertHasNoErrors();

        $record->refresh();
        $this->assertNotNull($record->certificate_file);
        Storage::disk('public')->assertExists($record->certificate_file);

        // 3. Test Certificate Removal
        Livewire::actingAs($fx['hrAll'])
            ->test(Training::class)
            ->call('removeCertificateFile', $record->id)
            ->assertHasNoErrors();

        $record->refresh();
        $this->assertNull($record->certificate_file);
    }

    public function test_multi_employee_training_submission_with_prediction_quota_time_and_expiry(): void
    {
        $fx = $this->seedWorkforceAndHrFixture();

        $course = TrainingCourse::create([
            'code' => 'RAMP',
            'name' => 'Ramp Safety Awareness',
            'category' => 'Mandatory Training',
            'is_mandatory' => true,
            'is_recurrent' => true,
            'validity_months' => 24,
            'renewal_lead_months' => 3,
            'typical_duration_days' => 2,
            'default_batch_capacity' => 20,
            'max_concurrent_per_station' => 10,
            'min_station_active_pct' => 50,
            'is_active' => true,
        ]);

        $stations = ['CGK', 'SUB', 'DPS', 'KNO', 'UPG'];
        $niks = [];
        foreach ($stations as $idx => $st) {
            $nik = '98000'.($idx + 1);
            $niks[] = $nik;
            $emp = Employee::create([
                'nik' => $nik,
                'name' => 'PESERTA TRAINING '.($idx + 1),
                'station' => $st,
                'division_id' => $fx['cabin']->id,
                'position_id' => $fx['position']->id,
                'status' => 'active',
            ]);

            EmployeeTraining::create([
                'employee_id' => $emp->id,
                'employee_nik' => $emp->nik,
                'employee_name' => $emp->name,
                'station' => $st,
                'training_course_id' => $course->id,
                'category' => 'Mandatory Training',
                'course_name' => $course->name,
                'course_date' => today()->subMonths(22)->toDateString(),
                'expiry_date' => today()->addDays(25 + $idx)->toDateString(),
                'target_next_date' => today()->subDays(5)->toDateString(),
                'status' => 'expiring_soon',
            ]);
        }

        $startDate = today()->addDays(7)->toDateString();
        $endDate = today()->addDays(8)->toDateString();
        $expectedExpiry = Carbon::parse($endDate)->addMonths(24)->toDateString();

        Livewire::actingAs($fx['hrAll'])
            ->test(Training::class)
            ->call('openCourseSchedule', $course->id, 5)
            ->assertSet('isQuickScheduleOpen', true)
            ->assertSet('quickCourseId', $course->id)
            ->assertCount('quickSelectedNiks', 5)
            ->set('quickStartDate', $startDate)
            ->set('quickEndDate', $endDate)
            ->set('quickStartTime', '08:30')
            ->set('quickEndTime', '16:30')
            ->set('quickTitle', 'Ramp Safety Batch 5 Orang')
            ->call('submitQuickSchedule')
            ->assertHasNoErrors()
            ->assertSet('isQuickScheduleOpen', false);

        foreach ($niks as $nik) {
            $this->assertDatabaseHas('roster_schedule_requests', [
                'module_type' => RosterScheduleRequest::MODULE_TRAINING,
                'employee_nik' => $nik,
                'training_course_id' => $course->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'start_time' => '08:30',
                'end_time' => '16:30',
                'certificate_expiry_date' => $expectedExpiry,
                'status' => RosterScheduleRequest::STATUS_PENDING,
            ]);
        }
    }
}
