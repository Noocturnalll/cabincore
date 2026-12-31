<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Assessment\Index as AssessmentIndex;
use App\Livewire\Modules\Hr\Training;
use App\Livewire\Modules\Roster\Index as RosterIndex;
use App\Livewire\Modules\Spd\Index as SpdIndex;
use App\Livewire\Modules\Workforce\Dashboard as WorkforceDashboard;
use App\Livewire\Overview;
use App\Models\AttendanceRecord;
use App\Models\Division;
use App\Models\Employee;
use App\Models\JobCrew;
use App\Models\NsrdiLog;
use App\Models\RegistryRecord;
use App\Models\RosterDiscrepancy;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Models\ShiftCode;
use App\Models\User;
use App\Services\Roster\RosterManpowerService;
use App\Services\Roster\RosterScheduleRequestService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WorkforceModulesTest extends TestCase
{
    use RefreshDatabase;

    private function seedWorkforceFixture(): array
    {
        $this->seed(RegistryPermissionSeeder::class);

        $division = Division::where('name', 'Cabin')->firstOrFail();

        ShiftCode::firstOrCreate(['code' => 'P40'], ['shift' => 'PAGI', 'time_range' => '08:00-17:00', 'label' => 'PAGI']);
        ShiftCode::firstOrCreate(['code' => 'TR'], ['shift' => null, 'time_range' => null, 'label' => 'TRAINING']);
        ShiftCode::firstOrCreate(['code' => 'SPD'], ['shift' => null, 'time_range' => null, 'label' => 'SPD']);
        ShiftCode::firstOrCreate(['code' => 'ASM'], ['shift' => null, 'time_range' => null, 'label' => 'ASSESSMENT']);
        ShiftCode::firstOrCreate(['code' => 'C'], ['shift' => null, 'time_range' => null, 'label' => 'CUTI']);
        ShiftCode::firstOrCreate(['code' => 'S'], ['shift' => null, 'time_range' => null, 'label' => 'SAKIT']);

        $cod = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $cod->assignRole(RoleHelper::COD);

        $manager = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $manager->assignRole(RoleHelper::MANAGER);

        $nobody = User::factory()->create(['is_default_password' => false, 'status' => 'active']);

        Employee::create(['nik' => '83064072', 'name' => 'BUDI SANTOSO', 'station' => 'CGK', 'division_id' => $division->id, 'status' => 'Aktif']);
        Employee::create(['nik' => '83064073', 'name' => 'SARI DEWI', 'station' => 'CGK', 'division_id' => $division->id, 'status' => 'Aktif']);
        Employee::create(['nik' => '83064074', 'name' => 'ANDI WIJAYA', 'station' => 'CGK', 'division_id' => $division->id, 'status' => 'Aktif']);
        Employee::create(['nik' => '83064075', 'name' => 'RINA KUSUMA', 'station' => 'CGK', 'division_id' => $division->id, 'status' => 'Aktif']);

        foreach ([
            ['id' => '83064072', 'name' => 'BUDI SANTOSO', 'pos' => 'MEKANIK'],
            ['id' => '83064073', 'name' => 'SARI DEWI', 'pos' => 'MEKANIK'],
            ['id' => '83064074', 'name' => 'ANDI WIJAYA', 'pos' => 'CLEANING'],
            ['id' => '83064075', 'name' => 'RINA KUSUMA', 'pos' => 'PAINTER'],
        ] as $row) {
            foreach (['2026-10-01', '2026-10-02', '2026-10-03'] as $day) {
                RosterEntry::create([
                    'work_date' => $day,
                    'station' => 'CGK',
                    'employee_id' => $row['id'],
                    'employee_name' => $row['name'],
                    'position' => $row['pos'],
                    'team' => 'CBM',
                    'shift_code' => 'P40',
                    'shift' => 'PAGI',
                ]);
            }
        }

        return compact('cod', 'manager', 'nobody', 'division');
    }

    public function test_training_spd_and_assessment_requests_require_approval_before_changing_roster(): void
    {
        $fx = $this->seedWorkforceFixture();
        $service = app(RosterManpowerService::class);

        $this->assertSame(4, $service->dailySummary('2026-10-01', 'CGK')['kpis']['working']);

        // 1. COD (requester, non-approver) submits Training via Hr\Training
        Livewire::actingAs($fx['cod'])
            ->test(Training::class)
            ->call('setTab', 'assignments')
            ->call('openCreateRequestModal', 'training')
            ->set('reqSelectedNiks', ['83064072'])
            ->set('reqStartDate', '2026-10-01')
            ->set('reqEndDate', '2026-10-02')
            ->set('reqTitle', 'SMS Recurrent')
            ->set('reqCategory', 'Human Factors & SMS')
            ->call('saveScheduleRequest')
            ->assertHasNoErrors();

        // 2. COD submits SPD via Spd\Index
        Livewire::actingAs($fx['cod'])
            ->test(SpdIndex::class)
            ->call('openCreateRequestModal', 'spd')
            ->set('reqSelectedNiks', ['83064073'])
            ->set('reqStartDate', '2026-10-01')
            ->set('reqEndDate', '2026-10-01')
            ->set('reqTitle', 'Support Line Check')
            ->set('reqLocation', 'SUB')
            ->call('saveScheduleRequest')
            ->assertHasNoErrors();

        // 3. COD submits Assessment via Assessment\Index
        Livewire::actingAs($fx['cod'])
            ->test(AssessmentIndex::class)
            ->call('openCreateRequestModal', 'assessment')
            ->set('reqSelectedNiks', ['83064074'])
            ->set('reqStartDate', '2026-10-01')
            ->set('reqEndDate', '2026-10-01')
            ->set('reqTitle', 'Authorization Exam')
            ->call('saveScheduleRequest')
            ->assertHasNoErrors();

        // All 3 must remain pending and roster entries must remain P40 / PAGI
        $this->assertSame(3, RosterScheduleRequest::where('status', 'pending')->count());
        foreach (['83064072', '83064073', '83064074'] as $nik) {
            $entry = RosterEntry::where('employee_id', $nik)->whereDate('work_date', '2026-10-01')->firstOrFail();
            $this->assertSame('P40', $entry->shift_code);
            $this->assertSame('PAGI', $entry->shift);
        }
        $this->assertSame(4, $service->dailySummary('2026-10-01', 'CGK')['kpis']['working']);

        // COD cannot approve
        $trReq = RosterScheduleRequest::where('module_type', 'training')->firstOrFail();
        $spdReq = RosterScheduleRequest::where('module_type', 'spd')->firstOrFail();
        $asmReq = RosterScheduleRequest::where('module_type', 'assessment')->firstOrFail();

        Livewire::actingAs($fx['cod'])
            ->test(WorkforceDashboard::class)
            ->call('approveRequestNow', $trReq->id)
            ->assertForbidden();

        // Manager approves all 3
        Livewire::actingAs($fx['manager'])
            ->test(Training::class)
            ->call('approveRequestNow', $trReq->id)
            ->assertHasNoErrors();

        Livewire::actingAs($fx['manager'])
            ->test(SpdIndex::class)
            ->call('approveRequestNow', $spdReq->id)
            ->assertHasNoErrors();

        Livewire::actingAs($fx['manager'])
            ->test(AssessmentIndex::class)
            ->call('approveRequestNow', $asmReq->id)
            ->assertHasNoErrors();

        // Roster cells converted and snapshots captured
        $this->assertSame('TR', RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-10-01')->value('shift_code'));
        $this->assertNull(RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-10-01')->value('shift'));
        $this->assertSame('TR', RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-10-02')->value('shift_code'));
        $this->assertSame('SPD', RosterEntry::where('employee_id', '83064073')->whereDate('work_date', '2026-10-01')->value('shift_code'));
        $this->assertSame('ASM', RosterEntry::where('employee_id', '83064074')->whereDate('work_date', '2026-10-01')->value('shift_code'));

        $afterApprove = $service->dailySummary('2026-10-01', 'CGK');
        $this->assertSame(1, $afterApprove['kpis']['working']);
        $this->assertSame(1, $afterApprove['kpis']['training']);
        $this->assertSame(1, $afterApprove['kpis']['spd']);
        $this->assertSame(1, $afterApprove['kpis']['assessment']);

        // Editing an approved SPD resets it to pending and restores P40/PAGI until re-approved
        Livewire::actingAs($fx['cod'])
            ->test(SpdIndex::class)
            ->call('editScheduleRequest', $spdReq->id)
            ->set('reqTitle', 'Support Line Check Revised')
            ->call('saveScheduleRequest')
            ->assertHasNoErrors();

        $spdReq->refresh();
        $this->assertSame('pending', $spdReq->status);
        $restoredEntry = RosterEntry::where('employee_id', '83064073')->whereDate('work_date', '2026-10-01')->firstOrFail();
        $this->assertSame('P40', $restoredEntry->shift_code);
        $this->assertSame('PAGI', $restoredEntry->shift);
        $this->assertSame(2, $service->dailySummary('2026-10-01', 'CGK')['kpis']['working']);

        // Rejecting pending SPD keeps roster as P40
        Livewire::actingAs($fx['manager'])
            ->test(SpdIndex::class)
            ->call('openDecisionModal', $spdReq->id, 'reject')
            ->set('decisionNotes', 'Postponed by ops')
            ->call('confirmDecision')
            ->assertHasNoErrors();

        $this->assertSame('rejected', $spdReq->fresh()->status);
        $this->assertSame('P40', RosterEntry::where('employee_id', '83064073')->whereDate('work_date', '2026-10-01')->value('shift_code'));

        // Cancelling approved TR restores BUDI back to P40/PAGI
        Livewire::actingAs($fx['manager'])
            ->test(WorkforceDashboard::class)
            ->call('openDecisionModal', $trReq->id, 'cancel')
            ->set('decisionNotes', 'Course rescheduled')
            ->call('confirmDecision')
            ->assertHasNoErrors();

        $this->assertSame('cancelled', $trReq->fresh()->status);
        $budiDay1 = RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-10-01')->firstOrFail();
        $this->assertSame('P40', $budiDay1->shift_code);
        $this->assertSame('PAGI', $budiDay1->shift);
    }

    public function test_unrecorded_roster_alerts_leave_and_sick_reconciliation(): void
    {
        $fx = $this->seedWorkforceFixture();
        $service = app(RosterManpowerService::class);

        // Give RINA a Daily Report job on 2026-10-01 so she is recorded and NOT alerted
        $nsrdi = NsrdiLog::withoutEvents(fn () => NsrdiLog::forceCreate([
            'nsrdi_number' => 'NS9910',
            'aircraft_registration' => 'PK-GLR',
            'description' => 'CABIN PANEL FIX',
            'category' => 'CABIN',
            'status' => 'Closed',
            'act_station' => 'CGK',
            'close_date' => '2026-10-01',
            'plan_date' => '2026-10-01',
            'is_submitted' => true,
        ]));
        JobCrew::create([
            'jobable_type' => 'nsrdi_log',
            'jobable_id' => $nsrdi->id,
            'employee_ref' => '83064075',
            'man_hour' => 2.0,
            'work_date' => '2026-10-01',
            'station' => 'CGK',
        ]);

        // Approve TR for ANDI on 2026-10-01 so he is excluded from unrecorded alerts
        $trReq = app(RosterScheduleRequestService::class)->submit([
            'module_type' => 'training',
            'employee_nik' => '83064074',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-01',
            'title' => 'Approved TR',
            'station' => 'CGK',
        ], $fx['cod']);
        app(RosterScheduleRequestService::class)->approve($trReq, $fx['manager']);

        // Pending alerts on 2026-10-01 should only contain BUDI (83064072) and SARI (83064073)
        $alerts = $service->unrecordedRosterAlerts('2026-10-01', '2026-10-01', 'CGK', capAtToday: false);
        $alertIds = collect($alerts['pending'])->pluck('employee_id')->all();
        $this->assertEqualsCanonicalizing(['83064072', '83064073'], $alertIds);

        // 1. Resolve BUDI via modal as recording_error -> Roster keeps P40/PAGI, Attendance gets H
        Livewire::actingAs($fx['manager'])
            ->test(RosterIndex::class)
            ->call('setTab', 'dashboard')
            ->call('openResolveModal', '2026-10-01', '83064072', 'BUDI SANTOSO', 'CGK', 'P40')
            ->set('resResolutionType', RosterDiscrepancy::RESOLUTION_RECORDING_ERROR)
            ->set('resNotes', 'Present on morning shift, omitted by leader')
            ->call('saveDiscrepancyResolution')
            ->assertHasNoErrors();

        $this->assertSame('P40', RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-10-01')->value('shift_code'));
        $this->assertSame('H', AttendanceRecord::where('employee_nik', '83064072')->whereDate('work_date', '2026-10-01')->value('status_code'));

        // 2. Quick-resolve SARI as Leave (cuti) on 2026-10-01 and Sick (sakit) on 2026-10-02
        Livewire::actingAs($fx['manager'])
            ->test(WorkforceDashboard::class)
            ->set('activeDate', '2026-10-01')
            ->call('quickResolveDiscrepancy', '2026-10-01', '83064073', 'CGK', RosterDiscrepancy::RESOLUTION_CUTI)
            ->call('quickResolveDiscrepancy', '2026-10-02', '83064073', 'CGK', RosterDiscrepancy::RESOLUTION_SAKIT)
            ->assertHasNoErrors();

        $this->assertSame('C', RosterEntry::where('employee_id', '83064073')->whereDate('work_date', '2026-10-01')->value('shift_code'));
        $this->assertNull(RosterEntry::where('employee_id', '83064073')->whereDate('work_date', '2026-10-01')->value('shift'));
        $this->assertSame('S', RosterEntry::where('employee_id', '83064073')->whereDate('work_date', '2026-10-02')->value('shift_code'));
        $this->assertSame('C', AttendanceRecord::where('employee_nik', '83064073')->whereDate('work_date', '2026-10-01')->value('status_code'));
        $this->assertSame('S', AttendanceRecord::where('employee_nik', '83064073')->whereDate('work_date', '2026-10-02')->value('status_code'));

        $alertsAfter = $service->unrecordedRosterAlerts('2026-10-01', '2026-10-01', 'CGK', capAtToday: false);
        $this->assertCount(0, $alertsAfter['pending']);

        $leaveSum = $service->leaveAndSickSummary('2026-10-01', '2026-10-02', 'CGK');
        $this->assertSame(1, $leaveSum['cuti_count']);
        $this->assertSame(1, $leaveSum['sakit_count']);

        // Reopen SARI 2026-10-01 restores P40/PAGI and brings back alert
        $discId = RosterDiscrepancy::where('employee_nik', '83064073')->whereDate('work_date', '2026-10-01')->value('id');
        Livewire::actingAs($fx['manager'])
            ->test(RosterIndex::class)
            ->call('reopenDiscrepancy', $discId)
            ->assertHasNoErrors();

        $reopenedEntry = RosterEntry::where('employee_id', '83064073')->whereDate('work_date', '2026-10-01')->firstOrFail();
        $this->assertSame('P40', $reopenedEntry->shift_code);
        $this->assertSame('PAGI', $reopenedEntry->shift);
        $this->assertCount(1, $service->unrecordedRosterAlerts('2026-10-01', '2026-10-01', 'CGK', capAtToday: false)['pending']);
    }

    public function test_routes_permissions_assessment_scores_and_consistent_english_ui(): void
    {
        $fx = $this->seedWorkforceFixture();

        foreach (['/modules/workforce', '/modules/spd', '/modules/assessment', '/hr/training', '/modules/roster'] as $uri) {
            $this->actingAs($fx['nobody'])->get($uri)->assertForbidden();
        }

        $this->actingAs($fx['manager'])->get('/overview')
            ->assertOk()
            ->assertSee('Workforce, Roster &amp; Alerts', false);

        $this->actingAs($fx['manager'])->get('/modules/workforce')
            ->assertOk()
            ->assertSee('Workforce Dashboard')
            ->assertSee('Development &amp; Workforce Suite', false)
            ->assertSee('Unrecorded Scheduled Staff Notifications')
            ->assertSee('Leave (C)')
            ->assertSee('Sick Leave (S)')
            ->assertDontSee('background:#ef4444', false)
            ->assertDontSee('background:#355BF5', false);

        $this->actingAs($fx['manager'])->get('/modules/spd')
            ->assertOk()
            ->assertSee('Official Travel (SPD)')
            ->assertSee('Synced Roster Log');

        $this->actingAs($fx['manager'])->get('/modules/assessment')
            ->assertOk()
            ->assertSee('Assessment')
            ->assertSee('Internal Assessment Records')
            ->assertSee('HC Assessment Records');

        $this->actingAs($fx['manager'])->get('/modules/roster')
            ->assertOk()
            ->assertSee('Roster &amp; Manpower', false)
            ->assertSee('Dashboard')
            ->assertSee('Weekly — 7 Days')
            ->assertSee('Monthly — Matrix')
            ->assertDontSee('Harian')
            ->assertDontSee('Mingguan (7 Hari)');

        // Overview snapshot widget renders cleanly in English
        Livewire::actingAs($fx['manager'])
            ->test(Overview::class)
            ->assertOk()
            ->assertSee('Workforce, Roster &amp; Alerts', false)
            ->assertSee('Open Workforce Dashboard');

        // Create and delete Internal Assessment score record in Assessment\Index
        Livewire::actingAs($fx['manager'])
            ->test(AssessmentIndex::class)
            ->call('setTab', 'internal')
            ->call('openCreateScoreModal', 'assess_internal')
            ->set('scoreDivisionId', $fx['division']->id)
            ->set('scoreForm.employee', 'BUDI SANTOSO')
            ->set('scoreForm.period', '2026-10')
            ->set('scoreForm.score', '92')
            ->set('scoreForm.grade', 'A')
            ->set('scoreForm.assessor', 'QA Lead')
            ->call('saveScoreRecord')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('registry_records', [
            'module' => 'assess_internal',
            'title' => 'BUDI SANTOSO',
        ]);

        $recId = RegistryRecord::where('module', 'assess_internal')->value('id');
        Livewire::actingAs($fx['manager'])
            ->test(AssessmentIndex::class)
            ->call('deleteScoreRecord', $recId)
            ->assertHasNoErrors();

        $this->assertSoftDeleted('registry_records', ['id' => $recId]);
    }

    public function test_workforce_dashboard_handles_empty_dates_korhub_scope_and_valid_employee_columns(): void
    {
        $fx = $this->seedWorkforceFixture();
        $this->seed(\Database\Seeders\CbmStationSeeder::class);

        $korhubUser = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $korhubUser->assignRole(RoleHelper::KORHUB_1);

        Livewire::actingAs($korhubUser)
            ->test(WorkforceDashboard::class)
            ->set('topMonth', '')
            ->set('activeDate', '')
            ->assertHasNoErrors()
            ->assertSee('Workforce Dashboard')
            ->assertSee('Total Roster');
    }

    public function test_workforce_dashboard_renders_active_days_calendar_with_adaptive_absence_popup(): void
    {
        $fx = $this->seedWorkforceFixture();
        $calDate = '2026-12-15';

        // Seed working staff, Sick attendance record, Leave roster entry, and regular OFF entry (must NOT be listed as absent)
        Employee::firstOrCreate(['nik' => 'CAL-H1'], ['name' => 'Raka Hadir', 'station' => 'CGK', 'division_id' => $fx['division']->id, 'status' => 'Aktif']);
        RosterEntry::create(['work_date' => $calDate, 'station' => 'CGK', 'employee_id' => 'CAL-H1', 'employee_name' => 'Raka Hadir', 'team' => 'CBM', 'shift_code' => 'P40', 'shift' => 'PAGI']);

        Employee::firstOrCreate(['nik' => 'CAL-S1'], ['name' => 'Dina Sakit', 'station' => 'CGK', 'division_id' => $fx['division']->id, 'status' => 'Aktif']);
        RosterEntry::create(['work_date' => $calDate, 'station' => 'CGK', 'employee_id' => 'CAL-S1', 'employee_name' => 'Dina Sakit', 'team' => 'CBM', 'shift_code' => 'P40', 'shift' => 'PAGI']);
        \App\Models\AttendanceRecord::create([
            'employee_nik' => 'CAL-S1',
            'employee_name' => 'Dina Sakit',
            'station' => 'CGK',
            'work_date' => $calDate,
            'status_code' => 'S',
            'status_group' => 'sakit',
            'source' => 'LEADER_CHECKIN',
            'notes' => 'Demam sejak malam',
        ]);

        Employee::firstOrCreate(['nik' => 'CAL-C1'], ['name' => 'Tio Cuti', 'station' => 'CGK', 'division_id' => $fx['division']->id, 'status' => 'Aktif']);
        RosterEntry::create(['work_date' => $calDate, 'station' => 'CGK', 'employee_id' => 'CAL-C1', 'employee_name' => 'Tio Cuti', 'team' => 'CBM', 'shift_code' => 'C', 'shift' => null]);

        Employee::firstOrCreate(['nik' => 'CAL-O1'], ['name' => 'Sari Libur Regular', 'station' => 'CGK', 'division_id' => $fx['division']->id, 'status' => 'Aktif']);
        RosterEntry::create(['work_date' => $calDate, 'station' => 'CGK', 'employee_id' => 'CAL-O1', 'employee_name' => 'Sari Libur Regular', 'team' => 'CBM', 'shift_code' => 'OFF', 'shift' => null]);

        $component = Livewire::actingAs($fx['manager'])
            ->test(WorkforceDashboard::class)
            ->set('calendarMonth', '2026-12')
            ->set('activeDate', $calDate)
            ->assertOk()
            ->assertSee('Kalender Hari Aktif')
            ->assertSee('cbmAdaptivePopup', false)
            ->assertSee('x-teleport="body"', false)
            ->assertSee('Dina Sakit')
            ->assertSee('Demam sejak malam')
            ->assertSee('Tio Cuti')
            ->assertSee('data-cal-date="'.$calDate.'"', false)
            ->assertDontSee('Sari Libur Regular');

        $component->call('prevCalendarMonth')
            ->assertSet('calendarMonth', '2026-11')
            ->call('nextCalendarMonth')
            ->assertSet('calendarMonth', '2026-12')
            ->call('selectCalendarDate', '2026-12-10')
            ->assertSet('activeDate', '2026-12-10');

        // Confirm universal <x-text-popup> uses the same adaptive popup engine
        $popupHtml = \Illuminate\Support\Facades\Blade::render('<x-text-popup text="Catatan lapangan panjang" title="Detail Catatan" />');
        $this->assertStringContainsString('cbmAdaptivePopup', $popupHtml);
        $this->assertStringContainsString('x-teleport="body"', $popupHtml);
        $this->assertStringContainsString('Catatan lapangan panjang', $popupHtml);
    }

    public function test_workforce_dashboard_renders_korhub_1_to_5_absence_cards_and_detail_modal_with_reasons_and_filters(): void
    {
        $fx = $this->seedWorkforceFixture();
        $this->seed(\Database\Seeders\CbmStationSeeder::class);
        \App\Models\CbmStation::flushCache();

        $yesterday = now()->subDay()->toDateString();

        $kh1Pic = User::factory()->create(['name' => 'Hendra Korhub Satu', 'is_default_password' => false, 'status' => 'active']);
        $kh1Pic->assignRole(RoleHelper::KORHUB_1);
        $kh2Pic = User::factory()->create(['name' => 'Rudi Korhub Dua', 'is_default_password' => false, 'status' => 'active']);
        $kh2Pic->assignRole(RoleHelper::KORHUB_2);

        // KORHUB 1 (CGK): Cuti via RosterEntry
        Employee::firstOrCreate(['nik' => 'KH1-C1'], ['name' => 'Raka Cuti CGK', 'station' => 'CGK', 'division_id' => $fx['division']->id, 'status' => 'Aktif']);
        RosterEntry::create([
            'work_date' => $yesterday,
            'station' => 'CGK',
            'employee_id' => 'KH1-C1',
            'employee_name' => 'Raka Cuti CGK',
            'team' => 'CBM',
            'shift_code' => 'C',
            'shift' => null,
            'notes' => 'Cuti tahunan keluarga',
        ]);

        // KORHUB 1 (CGK): Assessment via approved RosterScheduleRequest
        Employee::firstOrCreate(['nik' => 'KH1-A1'], ['name' => 'Nadia Asesmen CGK', 'station' => 'CGK', 'division_id' => $fx['division']->id, 'status' => 'Aktif']);
        RosterScheduleRequest::create([
            'request_no' => 'ASM-202612-0001',
            'module_type' => RosterScheduleRequest::MODULE_ASSESSMENT,
            'target_code' => 'ASM',
            'employee_nik' => 'KH1-A1',
            'employee_name' => 'Nadia Asesmen CGK',
            'station' => 'CGK',
            'team' => 'CBM',
            'start_date' => $yesterday,
            'end_date' => $yesterday,
            'title' => 'Authorization Exam',
            'notes' => 'Batch Q4',
            'status' => RosterScheduleRequest::STATUS_APPROVED,
            'requested_by' => $fx['cod']->id,
            'approved_by' => $fx['manager']->id,
            'approved_at' => now()->subDay(),
        ]);

        // KORHUB 1 (HLP): Sakit via AttendanceRecord
        Employee::firstOrCreate(['nik' => 'KH1-S1'], ['name' => 'Bima Sakit HLP', 'station' => 'HLP', 'division_id' => $fx['division']->id, 'status' => 'Aktif']);
        AttendanceRecord::create([
            'employee_nik' => 'KH1-S1',
            'employee_name' => 'Bima Sakit HLP',
            'station' => 'HLP',
            'work_date' => $yesterday,
            'status_code' => 'S',
            'status_group' => 'sakit',
            'source' => 'LEADER_CHECKIN',
            'notes' => 'Demam tinggi',
        ]);

        // KORHUB 2 (KNO): SPD via approved RosterScheduleRequest
        Employee::firstOrCreate(['nik' => 'KH2-SPD1'], ['name' => 'Fajar SPD KNO', 'station' => 'KNO', 'division_id' => $fx['division']->id, 'status' => 'Aktif']);
        RosterScheduleRequest::create([
            'request_no' => 'SPD-202612-0001',
            'module_type' => RosterScheduleRequest::MODULE_SPD,
            'target_code' => 'SPD',
            'employee_nik' => 'KH2-SPD1',
            'employee_name' => 'Fajar SPD KNO',
            'station' => 'KNO',
            'team' => 'CBM',
            'start_date' => $yesterday,
            'end_date' => $yesterday,
            'title' => 'Support Audit',
            'location' => 'CGK',
            'status' => RosterScheduleRequest::STATUS_APPROVED,
            'requested_by' => $fx['cod']->id,
            'approved_by' => $fx['manager']->id,
            'approved_at' => now()->subDay(),
        ]);

        // KORHUB 3 (SUB): Regular OFF (must NOT be counted as absent) and Working staff
        Employee::firstOrCreate(['nik' => 'KH3-OFF1'], ['name' => 'Dewi Off Regular', 'station' => 'SUB', 'division_id' => $fx['division']->id, 'status' => 'Aktif']);
        RosterEntry::create([
            'work_date' => $yesterday,
            'station' => 'SUB',
            'employee_id' => 'KH3-OFF1',
            'employee_name' => 'Dewi Off Regular',
            'team' => 'CBM',
            'shift_code' => 'OFF',
            'shift' => null,
        ]);
        Employee::firstOrCreate(['nik' => 'KH3-H1'], ['name' => 'Agus Hadir SUB', 'station' => 'SUB', 'division_id' => $fx['division']->id, 'status' => 'Aktif']);
        RosterEntry::create([
            'work_date' => $yesterday,
            'station' => 'SUB',
            'employee_id' => 'KH3-H1',
            'employee_name' => 'Agus Hadir SUB',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        // Separated/resigned staff on CGK with C (must NOT appear)
        Employee::firstOrCreate(['nik' => 'KH1-RES1'], [
            'name' => 'Sinta Resign',
            'station' => 'CGK',
            'division_id' => $fx['division']->id,
            'status' => 'Resign',
            'resign_date' => now()->subDays(5)->toDateString(),
        ]);
        RosterEntry::create([
            'work_date' => $yesterday,
            'station' => 'CGK',
            'employee_id' => 'KH1-RES1',
            'employee_name' => 'Sinta Resign',
            'team' => 'CBM',
            'shift_code' => 'C',
            'shift' => null,
        ]);

        $component = Livewire::actingAs($fx['manager'])
            ->test(WorkforceDashboard::class)
            ->call('setKorhubAbsenceDate', $yesterday)
            ->assertOk()
            ->assertSee('KORHUB 1')
            ->assertSee('Hendra Korhub Satu')
            ->assertSee('KORHUB 2')
            ->assertSee('Rudi Korhub Dua')
            ->assertSee('KORHUB 3')
            ->assertSee('KORHUB 4')
            ->assertSee('KORHUB 5')
            ->assertSee('CGK')
            ->assertSee('HLP')
            ->assertSee('KNO')
            ->assertSee('3 Tidak Masuk')
            ->assertDontSee('wf-kh-card is-has-absent', false)
            ->assertDontSee('wf-kh-card.is-has-absent', false)
            ->assertDontSee('border-top:3px solid', false)
            ->assertDontSee('Dewi Off Regular')
            ->assertDontSee('Sinta Resign');

        $component->call('openKorhubAbsenceModal', 'KORHUB 1')
            ->assertSet('selectedKorhub', 'KORHUB 1')
            ->assertSee('Detail Ketidakhadiran — KORHUB 1')
            ->assertSee('Hendra Korhub Satu')
            ->assertSee('Raka Cuti CGK')
            ->assertSee('Cuti tahunan keluarga')
            ->assertSee('Nadia Asesmen CGK')
            ->assertSee('Authorization Exam')
            ->assertSee('Bima Sakit HLP')
            ->assertSee('Demam tinggi');

        // Filter by STA HLP
        $component->call('setKorhubModalStaFilter', 'HLP')
            ->assertSet('korhubModalStaFilter', 'HLP')
            ->assertSee('Bima Sakit HLP')
            ->assertSee('Menampilkan <strong>1</strong> dari <strong>3</strong> staff tidak masuk', false);

        // Reset STA filter, then filter by category Sakit
        $component->call('setKorhubModalStaFilter', 'HLP')
            ->call('setKorhubModalCategoryFilter', 'Sakit')
            ->assertSet('korhubModalCategoryFilter', 'Sakit')
            ->assertSee('Bima Sakit HLP')
            ->assertSee('Menampilkan <strong>1</strong> dari <strong>3</strong> staff tidak masuk', false);

        // Close modal
        $component->call('closeKorhubAbsenceModal')
            ->assertSet('selectedKorhub', '')
            ->assertDontSee('Detail Ketidakhadiran — KORHUB 1');
    }

    public function test_korhub_absence_date_filter_allows_past_dates_but_blocks_future_dates(): void
    {
        $fx = $this->seedWorkforceFixture();
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $threeDaysAgo = now()->subDays(3)->toDateString();
        $future = now()->addDays(5)->toDateString();

        Livewire::actingAs($fx['manager'])
            ->test(WorkforceDashboard::class)
            ->call('setKorhubAbsenceYesterday')
            ->assertSet('korhubAbsenceDate', $yesterday)
            ->call('moveKorhubAbsenceDate', -2)
            ->assertSet('korhubAbsenceDate', $threeDaysAgo)
            ->call('setKorhubAbsenceToday')
            ->assertSet('korhubAbsenceDate', $today)
            ->call('moveKorhubAbsenceDate', 1)
            ->assertSet('korhubAbsenceDate', $today)
            ->set('korhubAbsenceDate', $future)
            ->assertSet('korhubAbsenceDate', $today);
    }

    public function test_korhub_absence_cards_enforce_korhub_station_scope(): void
    {
        $fx = $this->seedWorkforceFixture();
        $this->seed(\Database\Seeders\CbmStationSeeder::class);
        \App\Models\CbmStation::flushCache();

        $yesterday = now()->subDay()->toDateString();

        Employee::firstOrCreate(['nik' => 'SC-KH1'], ['name' => 'Staff Korhub Satu', 'station' => 'CGK', 'division_id' => $fx['division']->id, 'status' => 'Aktif']);
        RosterEntry::create([
            'work_date' => $yesterday,
            'station' => 'CGK',
            'employee_id' => 'SC-KH1',
            'employee_name' => 'Staff Korhub Satu',
            'team' => 'CBM',
            'shift_code' => 'C',
            'shift' => null,
        ]);

        Employee::firstOrCreate(['nik' => 'SC-KH2'], ['name' => 'Staff Korhub Dua', 'station' => 'KNO', 'division_id' => $fx['division']->id, 'status' => 'Aktif']);
        RosterEntry::create([
            'work_date' => $yesterday,
            'station' => 'KNO',
            'employee_id' => 'SC-KH2',
            'employee_name' => 'Staff Korhub Dua',
            'team' => 'CBM',
            'shift_code' => 'C',
            'shift' => null,
        ]);

        $korhub1User = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $korhub1User->assignRole(RoleHelper::KORHUB_1);

        Livewire::actingAs($korhub1User)
            ->test(WorkforceDashboard::class)
            ->call('setKorhubAbsenceDate', $yesterday)
            ->assertOk()
            ->assertSee('KORHUB 1')
            ->assertSee('Staff Korhub Satu')
            ->assertDontSee('KORHUB 2')
            ->assertDontSee('Staff Korhub Dua')
            ->call('openKorhubAbsenceModal', 'KORHUB 2')
            ->assertSet('selectedKorhub', '')
            ->assertDontSee('Staff Korhub Dua');
    }

    public function test_workforce_dashboard_renders_resign_monitoring_section_and_detail_modal_with_dates_and_filters(): void
    {
        $fx = $this->seedWorkforceFixture();
        $this->seed(\Database\Seeders\CbmStationSeeder::class);
        \App\Models\CbmStation::flushCache();

        $resignDate1 = now()->subDay()->toDateString();
        $resignDate2 = now()->subMonthsNoOverflow(2)->toDateString();
        $monthFilter2 = now()->subMonthsNoOverflow(2)->format('Y-m');

        Employee::firstOrCreate(['nik' => 'RES-1'], [
            'name' => 'Ari Resign CGK',
            'station' => 'CGK',
            'division_id' => $fx['division']->id,
            'status' => 'Resign',
            'contract_type' => 'PKWT',
            'join_date' => now()->subYears(2)->toDateString(),
            'resign_date' => $resignDate1,
            'resign_reason' => 'Pindah domisili',
        ]);

        Employee::firstOrCreate(['nik' => 'RES-2'], [
            'name' => 'Tono Resign KNO',
            'station' => 'KNO',
            'division_id' => $fx['division']->id,
            'status' => 'Resign',
            'contract_type' => 'PKWTT',
            'resign_date' => $resignDate2,
            'resign_reason' => 'Melanjutkan studi',
        ]);

        Employee::firstOrCreate(['nik' => 'NON-1'], [
            'name' => 'Joko Nonaktif',
            'station' => 'CGK',
            'division_id' => $fx['division']->id,
            'status' => 'Nonaktif',
            'resign_date' => null,
        ]);

        $component = Livewire::actingAs($fx['manager'])
            ->test(WorkforceDashboard::class)
            ->assertOk()
            ->assertSee('Monitoring Karyawan Resign')
            ->assertSee('Ari Resign CGK')
            ->assertSee('Pindah domisili')
            ->assertSee('Tono Resign KNO')
            ->assertSee('Melanjutkan studi')
            ->assertDontSee('Joko Nonaktif');

        $component->call('openResignModal')
            ->assertSet('showResignModal', true)
            ->assertSee('Detail Karyawan Resign');

        $component->call('setResignModalStaFilter', 'CGK')
            ->assertSet('resignModalStaFilter', 'CGK')
            ->assertSee('Ari Resign CGK')
            ->assertSee('Menampilkan <strong>1</strong> dari <strong>2</strong> karyawan resign', false);

        $component->call('setResignModalStaFilter', 'CGK')
            ->call('setResignModalMonthFilter', $monthFilter2)
            ->assertSet('resignModalMonthFilter', $monthFilter2)
            ->assertSee('Tono Resign KNO')
            ->assertSee('Menampilkan <strong>1</strong> dari <strong>2</strong> karyawan resign', false);

        $component->call('closeResignModal')
            ->assertSet('showResignModal', false);

        // Korhub 1 scoped user must only see CGK resigned staff, not KNO
        $korhub1User = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $korhub1User->assignRole(RoleHelper::KORHUB_1);

        Livewire::actingAs($korhub1User)
            ->test(WorkforceDashboard::class)
            ->assertOk()
            ->assertSee('Ari Resign CGK')
            ->assertDontSee('Tono Resign KNO');
    }
}
