<?php

namespace Tests\Feature;

use App\Exports\RegistryExport;
use App\Exports\RosterDailyExport;
use App\Exports\RosterDrLinkageExport;
use App\Exports\RosterWeeklyExport;
use App\Exports\TrainingExport;
use App\Exports\WorkforceAlertsExport;
use App\Exports\WorkforceRequestsExport;
use App\Helpers\RoleHelper;
use App\Livewire\Modules\Assessment\Index as AssessmentIndex;
use App\Livewire\Modules\Hr\Employees;
use App\Livewire\Modules\Registry\Index as RegistryIndex;
use App\Livewire\Modules\Roster\Index as RosterIndex;
use App\Livewire\Modules\Spd\Index as SpdIndex;
use App\Livewire\Modules\Workforce\Dashboard as WorkforceDashboard;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeTraining;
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
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class DevelopmentSuiteEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private function loadSpreadsheetFromExport(object $export): Spreadsheet
    {
        $binary = Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);
        $path = tempnam(sys_get_temp_dir(), 'exp').'.xlsx';
        file_put_contents($path, $binary);
        try {
            return IOFactory::load($path);
        } finally {
            @unlink($path);
        }
    }

    /** @return array{manager: User, cgkPic: User, subPic: User, knoPic: User, cod: User, nobody: User, division: Division} */
    private function seedSuiteFixture(): array
    {
        $this->seed(RegistryPermissionSeeder::class);

        $division = Division::where('name', 'Cabin')->firstOrFail();

        ShiftCode::firstOrCreate(['code' => 'P40'], ['shift' => 'PAGI', 'time_range' => '08:00-17:00', 'label' => 'PAGI']);
        ShiftCode::firstOrCreate(['code' => 'TR'], ['shift' => null, 'time_range' => null, 'label' => 'TRAINING']);
        ShiftCode::firstOrCreate(['code' => 'SPD'], ['shift' => null, 'time_range' => null, 'label' => 'SPD']);
        ShiftCode::firstOrCreate(['code' => 'ASM'], ['shift' => null, 'time_range' => null, 'label' => 'ASSESSMENT']);
        ShiftCode::firstOrCreate(['code' => 'C'], ['shift' => null, 'time_range' => null, 'label' => 'CUTI']);
        ShiftCode::firstOrCreate(['code' => 'S'], ['shift' => null, 'time_range' => null, 'label' => 'SAKIT']);

        $manager = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $manager->assignRole(RoleHelper::MANAGER);

        $cgkPic = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
            'division_id' => $division->id,
        ]);
        $cgkPic->assignRole(RoleHelper::PIC_CBM);

        $subPic = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'SUB',
            'division_id' => $division->id,
        ]);
        $subPic->assignRole(RoleHelper::PIC_CBM);

        $knoPic = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'KNO',
            'division_id' => $division->id,
        ]);
        $knoPic->assignRole(RoleHelper::PIC_CBM);

        $cod = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $cod->assignRole(RoleHelper::COD);

        $nobody = User::factory()->create(['is_default_password' => false, 'status' => 'active']);

        foreach ([
            ['id' => '83064072', 'name' => 'BUDI SANTOSO', 'sta' => 'CGK', 'job' => 'MEKANIK'],
            ['id' => '83064073', 'name' => 'SARI DEWI', 'sta' => 'CGK', 'job' => 'MEKANIK'],
            ['id' => '83064074', 'name' => 'ANDI WIJAYA', 'sta' => 'CGK', 'job' => 'CLEANING'],
            ['id' => '83064075', 'name' => 'RINA KUSUMA', 'sta' => 'CGK', 'job' => 'PAINTER'],
            ['id' => '83064076', 'name' => 'HENDRA SAPUTRA', 'sta' => 'CGK', 'job' => 'MEKANIK'],
            ['id' => '83064099', 'name' => 'DODI PRATAMA', 'sta' => 'SUB', 'job' => 'TECHNICIAN'],
        ] as $row) {
            Employee::create([
                'nik' => $row['id'],
                'name' => $row['name'],
                'station' => $row['sta'],
                'division_id' => $division->id,
                'job_title' => $row['job'],
                'status' => 'Aktif',
            ]);
            RosterEntry::create([
                'work_date' => '2026-10-01',
                'station' => $row['sta'],
                'employee_id' => $row['id'],
                'employee_name' => $row['name'],
                'position' => $row['job'],
                'team' => 'CBM',
                'shift_code' => 'P40',
                'shift' => 'PAGI',
            ]);
        }

        return compact('manager', 'cgkPic', 'subPic', 'knoPic', 'cod', 'nobody', 'division');
    }

    public function test_bulk_approve_and_bulk_reject_handle_station_scope_and_overlap_conflicts(): void
    {
        $fx = $this->seedSuiteFixture();
        $service = app(RosterScheduleRequestService::class);

        $cgkValid = $service->submit([
            'module_type' => RosterScheduleRequest::MODULE_TRAINING,
            'employee_nik' => '83064072',
            'station' => 'CGK',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-01',
            'title' => 'AVSEC Recurrent',
        ], $fx['cod']);

        // SARI already on Leave (C) on 2026-10-02 -> triggers Layer 1B conflict ValidationException during bulk approve
        RosterEntry::create([
            'work_date' => '2026-10-02',
            'station' => 'CGK',
            'employee_id' => '83064073',
            'employee_name' => 'SARI DEWI',
            'position' => 'MEKANIK',
            'team' => 'CBM',
            'shift_code' => 'C',
            'shift' => null,
        ]);

        $cgkOverlap = $service->submit([
            'module_type' => RosterScheduleRequest::MODULE_SPD,
            'employee_nik' => '83064073',
            'station' => 'CGK',
            'start_date' => '2026-10-02',
            'end_date' => '2026-10-02',
            'title' => 'Conflict SPD',
            'skip_conflict_check' => true,
        ], $fx['cod']);

        $subForeign = $service->submit([
            'module_type' => RosterScheduleRequest::MODULE_TRAINING,
            'employee_nik' => '83064099',
            'station' => 'SUB',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-01',
            'title' => 'SUB Station Course',
        ], $fx['cod']);

        Livewire::actingAs($fx['nobody'])
            ->test(WorkforceDashboard::class)
            ->assertForbidden();

        Livewire::actingAs($fx['cod'])
            ->test(WorkforceDashboard::class)
            ->call('bulkApproveSelected')
            ->assertForbidden();

        Livewire::actingAs($fx['cgkPic'])
            ->test(WorkforceDashboard::class)
            ->set('selectedRequestIds', [$cgkValid->id, $cgkOverlap->id, $subForeign->id])
            ->call('bulkApproveSelected')
            ->assertHasNoErrors();

        $this->assertSame(RosterScheduleRequest::STATUS_APPROVED, $cgkValid->fresh()->status);
        $this->assertSame(RosterScheduleRequest::STATUS_PENDING, $cgkOverlap->fresh()->status);
        $this->assertSame(RosterScheduleRequest::STATUS_PENDING, $subForeign->fresh()->status);
        $this->assertSame('TR', RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-10-01')->value('shift_code'));
        $this->assertSame('P40', RosterEntry::where('employee_id', '83064099')->whereDate('work_date', '2026-10-01')->value('shift_code'));

        Livewire::actingAs($fx['manager'])
            ->test(WorkforceDashboard::class)
            ->set('selectedRequestIds', [$cgkOverlap->id, $subForeign->id])
            ->call('bulkRejectSelected')
            ->assertHasNoErrors();

        $this->assertSame(RosterScheduleRequest::STATUS_REJECTED, $cgkOverlap->fresh()->status);
        $this->assertSame(RosterScheduleRequest::STATUS_REJECTED, $subForeign->fresh()->status);
        $this->assertSame('P40', RosterEntry::where('employee_id', '83064099')->whereDate('work_date', '2026-10-01')->value('shift_code'));
    }

    public function test_workforce_requests_and_alerts_exports_produce_structured_english_workbooks(): void
    {
        $fx = $this->seedSuiteFixture();
        $reqService = app(RosterScheduleRequestService::class);
        $manpower = app(RosterManpowerService::class);

        $spd = $reqService->submit([
            'module_type' => RosterScheduleRequest::MODULE_SPD,
            'employee_nik' => '83064072',
            'station' => 'CGK',
            'origin_station' => 'CGK',
            'transport_mode' => 'Company Flight',
            'location' => 'SUB',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-01',
            'title' => 'Line Check Support',
        ], $fx['cod']);
        $reqService->approve($spd, $fx['manager']);

        RosterDiscrepancy::create([
            'work_date' => '2026-10-01',
            'station' => 'SUB',
            'employee_nik' => '83064099',
            'employee_name' => 'DODI PRATAMA',
            'team' => 'CBM',
            'roster_shift_code' => 'P40',
            'roster_shift' => 'PAGI',
            'resolution_type' => RosterDiscrepancy::RESOLUTION_CUTI,
            'resolved_by' => $fx['manager']->id,
            'resolved_at' => now(),
        ]);

        Livewire::actingAs($fx['manager'])
            ->test(WorkforceDashboard::class)
            ->set('activeDate', '2026-10-01')
            ->call('exportWorkforceRequests')
            ->assertFileDownloaded();

        Livewire::actingAs($fx['manager'])
            ->test(WorkforceDashboard::class)
            ->set('activeDate', '2026-10-01')
            ->call('exportAlertsExcel', '2026-10-01', '2026-10-01', '', '')
            ->assertFileDownloaded();

        $reqSpreadsheet = $this->loadSpreadsheetFromExport(
            new WorkforceRequestsExport(RosterScheduleRequest::with(['requester', 'approver', 'rejector', 'employee.division'])->get())
        );
        $this->assertSame(['Summary Pivot', 'Request Detail'], $reqSpreadsheet->getSheetNames());
        $detailRows = $reqSpreadsheet->getSheetByName('Request Detail')->toArray();
        $this->assertContains('ORIGIN STATION', $detailRows[0]);
        $this->assertContains('BUDI SANTOSO', $detailRows[1]);

        $alerts = $manpower->unrecordedRosterAlerts('2026-10-01', '2026-10-01', null, null, null, capAtToday: false);
        $leave = $manpower->leaveAndSickSummary('2026-10-01', '2026-10-01');
        $alertSpreadsheet = $this->loadSpreadsheetFromExport(
            new WorkforceAlertsExport(
                '2026-10-01',
                '2026-10-01',
                $alerts,
                $leave,
                $alerts['pending'],
                $alerts['resolved'],
                $leave['cuti_items'],
                $leave['sakit_items']
            )
        );
        $this->assertSame(['Summary Pivot', 'Pending Alerts', 'Resolved Log', 'Leave & Sick Leave'], $alertSpreadsheet->getSheetNames());
        $pendingFlat = collect($alertSpreadsheet->getSheetByName('Pending Alerts')->toArray())->flatten()->all();
        $this->assertContains('SARI DEWI', $pendingFlat);
    }

    public function test_spd_origin_transport_export_and_printable_assignment_slip_enforce_scope(): void
    {
        $fx = $this->seedSuiteFixture();

        Livewire::actingAs($fx['cod'])
            ->test(SpdIndex::class)
            ->call('openCreateRequestModal', RosterScheduleRequest::MODULE_SPD)
            ->set('reqSelectedNiks', ['83064072'])
            ->set('reqStartDate', '2026-10-01')
            ->set('reqEndDate', '2026-10-01')
            ->set('reqTitle', 'AOG Cabin Support')
            ->set('reqOriginStation', 'CGK')
            ->set('reqLocation', 'DPS')
            ->set('reqTransportMode', 'Commercial Flight')
            ->set('reqReferenceNo', 'ST-998')
            ->call('saveScheduleRequest')
            ->assertHasNoErrors();

        $spd = RosterScheduleRequest::where('module_type', RosterScheduleRequest::MODULE_SPD)->firstOrFail();
        $this->assertSame('CGK', $spd->origin_station);
        $this->assertSame('Commercial Flight', $spd->transport_mode);

        app(RosterScheduleRequestService::class)->approve($spd, $fx['manager']);

        $tr = app(RosterScheduleRequestService::class)->submit([
            'module_type' => RosterScheduleRequest::MODULE_TRAINING,
            'employee_nik' => '83064073',
            'station' => 'CGK',
            'start_date' => '2026-10-02',
            'end_date' => '2026-10-02',
            'title' => 'Safety Training',
        ], $fx['cod']);

        auth()->logout();
        $this->get(route('modules.spd.slip', $spd))->assertRedirect(route('login'));
        $this->actingAs($fx['nobody'])->get(route('modules.spd.slip', $spd))->assertForbidden();
        $this->actingAs($fx['subPic'])->get(route('modules.spd.slip', $spd))->assertForbidden();
        $this->actingAs($fx['manager'])->get(route('modules.spd.slip', $tr))->assertNotFound();

        $this->actingAs($fx['cgkPic'])->get(route('modules.spd.slip', $spd))
            ->assertOk()
            ->assertSee('OFFICIAL TRAVEL ORDER (SPD)')
            ->assertSee($spd->request_no)
            ->assertSee('BUDI SANTOSO')
            ->assertSee('Commercial Flight')
            ->assertSee('DPS')
            ->assertSee('ST-998');

        Livewire::actingAs($fx['manager'])
            ->test(SpdIndex::class)
            ->set('activeDate', '2026-10-01')
            ->set('month', '2026-10')
            ->call('exportSpdExcel')
            ->assertFileDownloaded('SPD-Report-2026-10.xlsx');

        $spdExportBook = $this->loadSpreadsheetFromExport(
            new WorkforceRequestsExport(
                RosterScheduleRequest::where('module_type', 'spd')->get(),
                [],
                'OFFICIAL TRAVEL (SPD) REPORT - 2026-10',
                'SPD Requests',
                RosterEntry::where('shift_code', 'SPD')->get()
            )
        );
        $this->assertSame(['Summary Pivot', 'SPD Requests', 'Synced Roster Log'], $spdExportBook->getSheetNames());
    }

    public function test_assessment_complete_to_score_creates_registry_record_and_enforces_station_scope(): void
    {
        $fx = $this->seedSuiteFixture();
        $service = app(RosterScheduleRequestService::class);

        $asm = $service->submit([
            'module_type' => RosterScheduleRequest::MODULE_ASSESSMENT,
            'employee_nik' => '83064072',
            'station' => 'CGK',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-01',
            'title' => 'Cabin Authorization Exam',
            'category' => 'Internal Assessment',
        ], $fx['cod']);
        $service->approve($asm, $fx['manager']);

        $tr = $service->submit([
            'module_type' => RosterScheduleRequest::MODULE_TRAINING,
            'employee_nik' => '83064073',
            'station' => 'CGK',
            'start_date' => '2026-10-02',
            'end_date' => '2026-10-02',
            'title' => 'Non-ASM Request',
        ], $fx['cod']);

        Livewire::actingAs($fx['subPic'])
            ->test(AssessmentIndex::class)
            ->call('openCompleteToScoreModal', $asm->id)
            ->assertForbidden();

        Livewire::actingAs($fx['manager'])
            ->test(AssessmentIndex::class)
            ->call('openCompleteToScoreModal', $tr->id)
            ->assertNotFound();

        Livewire::actingAs($fx['manager'])
            ->test(AssessmentIndex::class)
            ->call('openCompleteToScoreModal', $asm->id)
            ->assertSet('scoreModule', 'assess_internal')
            ->assertSet('scoreForm.nik', '83064072')
            ->assertSet('scoreForm.employee', 'BUDI SANTOSO')
            ->assertSet('scoreForm.station', 'CGK')
            ->set('scoreForm.score', '96')
            ->set('scoreForm.grade', 'A')
            ->call('saveScoreRecord')
            ->assertHasNoErrors();

        $record = RegistryRecord::where('module', 'assess_internal')->firstOrFail();
        $this->assertSame('BUDI SANTOSO', $record->title);
        $this->assertSame('83064072', $record->data['nik'] ?? null);
        $this->assertSame('CGK', $record->data['station'] ?? null);
        $this->assertSame('96', (string) ($record->data['score'] ?? ''));
    }

    public function test_roster_pagination_and_tab_excel_exports_preserve_unfiltered_totals(): void
    {
        $fx = $this->seedSuiteFixture();

        for ($i = 1; $i <= 20; $i++) {
            $nik = sprintf('9000%04d', $i);
            Employee::create(['nik' => $nik, 'name' => sprintf('STAFF %02d', $i), 'station' => 'CGK', 'division_id' => $fx['division']->id, 'status' => 'Aktif']);
            RosterEntry::create([
                'work_date' => '2026-10-01',
                'station' => 'CGK',
                'employee_id' => $nik,
                'employee_name' => sprintf('STAFF %02d', $i),
                'position' => 'MEKANIK',
                'team' => 'CBM',
                'shift_code' => 'P40',
                'shift' => 'PAGI',
            ]);
        }

        Livewire::actingAs($fx['manager'])
            ->test(RosterIndex::class)
            ->set('date', '2026-10-01')
            ->set('month', '2026-10')
            ->set('perPage', 15)
            ->assertSee('STAFF 01')
            ->assertDontSee('STAFF 20')
            ->call('setDailyPage', 2)
            ->assertSee('STAFF 20')
            ->call('setTab', 'monthly')
            ->call('setMonthlyPage', 2)
            ->assertSee('STAFF 20')
            ->call('setTab', 'daily_report')
            ->call('setDrPage', 2)
            ->call('exportActiveTab')
            ->assertFileDownloaded('Roster-DR-Linkage-2026-10-01-to-2026-10-31.xlsx')
            ->call('setTab', 'daily')
            ->call('exportActiveTab')
            ->assertFileDownloaded('Roster-Daily-2026-10-01.xlsx');

        $dailyBook = $this->loadSpreadsheetFromExport(new RosterDailyExport('2026-10-01', 'CGK'));
        $this->assertSame(['Summary Pivot', 'Daily Roster Detail', 'Unmatched DR Crew'], $dailyBook->getSheetNames());
        $dailyHeadings = $dailyBook->getSheetByName('Daily Roster Detail')->toArray()[0];
        $this->assertContains('ID', $dailyHeadings);
        $this->assertNotContains('ID / NIK', $dailyHeadings);

        $weeklyBook = $this->loadSpreadsheetFromExport(new RosterWeeklyExport('2026-10-01', 'CGK'));
        $this->assertSame(['Summary Pivot', 'Station Weekly Summary'], $weeklyBook->getSheetNames());

        $drBook = $this->loadSpreadsheetFromExport(
            new RosterDrLinkageExport(
                '2026-10-01',
                '2026-10-01',
                [[
                    'employee_id' => '83064072',
                    'employee_name' => 'BUDI SANTOSO',
                    'division' => 'Cabin',
                    'station' => 'CGK',
                    'team' => 'CBM',
                    'position' => 'MEKANIK',
                    'working_days' => 1,
                    'training_days' => 0,
                    'spd_days' => 0,
                    'assessment_days' => 0,
                    'off_leave_days' => 0,
                    'cbm_jobs' => 1,
                    'painting_jobs' => 0,
                    'aiec_jobs' => 0,
                    'total_hours' => 2.5,
                    'active_dr_days' => 1,
                    'mismatch_days' => 0,
                ]],
                [],
                ['matched_people' => 1, 'cbm_rows' => 1, 'painting_rows' => 0, 'aiec_rows' => 0, 'unmatched_refs' => 0]
            )
        );
        $this->assertSame(['Summary Pivot', 'Employee DR Linkage', 'Unmatched DR Crew'], $drBook->getSheetNames());
    }

    public function test_daily_workforce_digest_and_deep_linked_notifications_respect_station_scope(): void
    {
        $fx = $this->seedSuiteFixture();

        app(RosterScheduleRequestService::class)->submit([
            'module_type' => RosterScheduleRequest::MODULE_TRAINING,
            'employee_nik' => '83064072',
            'station' => 'CGK',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-01',
            'title' => 'Recurrent HF',
        ], $fx['cod']);

        $this->artisan('workforce:notify-pending-and-alerts', ['--date' => '2026-10-01'])
            ->assertSuccessful();

        $this->assertSame(1, $fx['manager']->notifications()->count());
        $this->assertSame(1, $fx['cgkPic']->notifications()->count());
        $this->assertSame(1, $fx['subPic']->notifications()->count());
        $this->assertSame(0, $fx['knoPic']->notifications()->count());
        $this->assertSame(0, $fx['nobody']->notifications()->count());

        $managerNotif = $fx['manager']->notifications()->firstOrFail();
        $cgkNotif = $fx['cgkPic']->notifications()->firstOrFail();
        $subNotif = $fx['subPic']->notifications()->firstOrFail();

        $this->assertSame('workforce', $managerNotif->data['domain']);
        $this->assertStringContainsString('tab=requests', (string) ($managerNotif->data['url'] ?? ''));
        $this->assertStringContainsString('sta=CGK', (string) ($cgkNotif->data['url'] ?? ''));
        $this->assertStringContainsString('tab=alerts', (string) ($subNotif->data['url'] ?? ''));
        $this->assertStringContainsString('sta=SUB', (string) ($subNotif->data['url'] ?? ''));

        // Running again on the same day without --force deduplicates cleanly
        $this->artisan('workforce:notify-pending-and-alerts', ['--date' => '2026-10-01'])
            ->assertSuccessful();
        $this->assertSame(1, $fx['manager']->notifications()->count());

        // Expiring trainings and documents also carry deep-link URLs
        EmployeeTraining::create([
            'category' => 'GENERAL',
            'employee_nik' => '83064072',
            'employee_name' => 'BUDI SANTOSO',
            'station' => 'CGK',
            'course_name' => 'AVSEC',
            'expiry_date' => today()->addDays(30)->toDateString(),
            'status' => 'valid',
        ]);
        $fx['manager']->notifications()->delete();

        $this->artisan('training:notify-expiring')->assertSuccessful();
        $trainingNotif = $fx['manager']->notifications()->firstOrFail();
        $this->assertStringContainsString('tab=recurrent', (string) ($trainingNotif->data['url'] ?? ''));
        $this->assertStringContainsString('urgency=urgent', (string) ($trainingNotif->data['url'] ?? ''));
        $this->assertStringNotContainsString('SMS', json_encode($trainingNotif->data));

        Livewire::actingAs($fx['manager'])
            ->test(NotificationsIndex::class)
            ->assertSee('Open Module')
            ->assertSee('tab=recurrent')
            ->assertSee('urgency=urgent');
    }

    public function test_quick_expiry_monitor_4_to_2_months_and_independent_5_domain_updates_work(): void
    {
        $fx = $this->seedSuiteFixture();
        $budi = Employee::where('nik', '83064072')->firstOrFail();

        // 1. Independent 1-click Contract update via 'contract' tab
        $contractDue = today()->addDays(105)->toDateString(); // ~3.5 months (in 4–2 Mo window)
        Livewire::actingAs($fx['manager'])
            ->test(Employees::class)
            ->call('edit', $budi->id, 'contract')
            ->assertSet('modalTab', 'contract')
            ->set('contract_type', 'PKWT')
            ->set('contract_end', $contractDue)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($contractDue, $budi->fresh()->contract_end?->toDateString());

        // 2. Independent 1-click Assessment + Expiry update via 'assessment' tab
        $asmDue = today()->addDays(45)->toDateString(); // ~1.5 months (in 2–1 Mo window)
        Livewire::actingAs($fx['manager'])
            ->test(Employees::class)
            ->call('edit', $budi->id, 'assessment')
            ->assertSet('modalTab', 'assessment')
            ->set('asm_module', 'assess_internal')
            ->set('asm_period', '2026-Q1')
            ->set('asm_score', 91)
            ->set('asm_grade', 'A')
            ->set('asm_valid_until', $asmDue)
            ->call('save')
            ->assertHasNoErrors();

        // 3. Switch to Quick Access Expiring Monitor (4–2–1 Mo) and verify both items appear
        Livewire::actingAs($fx['manager'])
            ->test(Employees::class)
            ->call('setViewMode', 'quick_expiry')
            ->assertSet('viewMode', 'quick_expiry')
            ->assertSee('Monitoring Masa Berlaku')
            ->assertSee('BUDI SANTOSO')
            ->assertSee('Contract')
            ->assertSee('Assessment')
            ->call('setQuickWindowFilter', 'window_4_2')
            ->assertSee('Fixed-Term Contract')
            ->call('setQuickWindowFilter', '')
            // 4. Toggle Renewal In Progress & filter by in_renewal
            ->call('toggleRenewalInProgress', $budi->id, 'contract')
            ->call('setQuickWindowFilter', 'in_renewal')
            ->assertSee('Renewal In Progress')
            ->assertSee('Fixed-Term Contract')
            ->call('setQuickWindowFilter', '')
            // 5. Bulk select & bulk set expiry date
            ->set('selectedQuickKeys', ["{$budi->id}:contract:0"])
            ->set('bulkExpiryDate', today()->addDays(95)->toDateString())
            ->call('bulkSetQuickExpiryDate')
            ->assertHasNoErrors()
            // 6. Export Expiring Monitor Excel
            ->call('exportQuickExpiryExcel')
            ->assertFileDownloaded();

        $this->assertSame(today()->addDays(95)->toDateString(), $budi->fresh()->contract_end?->toDateString());

        // 7. 1-Click Quick Extend (+1 Year)
        Livewire::actingAs($fx['manager'])
            ->test(Employees::class)
            ->call('quickExtendItem', $budi->id, 'contract', 12)
            ->assertHasNoErrors();

        $expectedExtended = today()->addDays(95)->addMonthsNoOverflow(12)->toDateString();
        $this->assertSame($expectedExtended, $budi->fresh()->contract_end?->toDateString());

        // 8. Verify Expiry Monitor widget on Workforce Dashboard
        Livewire::actingAs($fx['manager'])
            ->test(WorkforceDashboard::class)
            ->assertSee('Monitoring Masa Berlaku')
            ->assertSee('Lihat Semua');
    }

    public function test_roster_daily_report_attendance_top_10_issues_direct_duty_sync_and_resign_tracking(): void
    {
        $fx = $this->seedSuiteFixture();
        $budi = Employee::where('nik', '83064072')->firstOrFail();

        // 1. Direct Assessment input with assessment_date syncs RosterEntry to ASM
        Livewire::actingAs($fx['manager'])
            ->test(Employees::class)
            ->call('edit', $budi->id, 'assessment')
            ->set('asm_module', 'assess_hc')
            ->set('asm_period', '2026-10')
            ->set('asm_date', '2026-10-01')
            ->set('asm_score', 94)
            ->set('asm_grade', 'A')
            ->set('asm_valid_until', '2027-10-01')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(
            'ASM',
            RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-10-01')->value('shift_code')
        );

        // 2. Direct Training certificate input on 2026-10-02 syncs RosterEntry to TR
        RosterEntry::create([
            'work_date' => '2026-10-02',
            'station' => 'CGK',
            'employee_id' => '83064072',
            'employee_name' => 'BUDI SANTOSO',
            'position' => 'MEKANIK',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        Livewire::actingAs($fx['manager'])
            ->test(Employees::class)
            ->call('edit', $budi->id, 'training')
            ->set('trCourseName', 'Human Factors')
            ->set('trCategory', 'Mandatory Training')
            ->set('trLastRecurrentDate', '2026-10-02')
            ->set('trExpiryDate', '2028-10-02')
            ->set('trStatus', 'valid')
            ->call('saveEmployeeTraining', true)
            ->assertHasNoErrors();

        $this->assertSame(
            'TR',
            RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-10-02')->value('shift_code')
        );

        // 3. Roster & Daily Report Attendance Rollup + Top 10 Attendance Issues
        $manpower = app(RosterManpowerService::class);
        $manpower->resolveDiscrepancy('2026-10-01', '83064073', 'CGK', RosterDiscrepancy::RESOLUTION_SAKIT, 'Medical cert', (int) $fx['manager']->id);
        $manpower->resolveDiscrepancy('2026-10-01', '83064074', 'CGK', RosterDiscrepancy::RESOLUTION_CUTI, 'Annual leave', (int) $fx['manager']->id);

        $rollup = $manpower->attendanceAndRosterPeriodRollup('2026-10-01', '2026-10-02');
        $this->assertSame(1, $rollup['assessment_days']);
        $this->assertSame(1, $rollup['training_days']);
        $this->assertSame(1, $rollup['sick_days']);
        $this->assertSame(1, $rollup['leave_days']);
        $this->assertNotEmpty($rollup['top_problematic']);

        Livewire::actingAs($fx['manager'])
            ->test(WorkforceDashboard::class)
            ->set('activeDate', '2026-10-01')
            ->set('alertScope', 'month')
            ->assertSee('Top 10 Catatan Kehadiran')
            ->assertSee('Ringkasan Kehadiran')
            ->assertSee('SARI DEWI');

        // 4. Resign status, resign_date, resign_reason, and Resigned counter in Employee Database
        $sari = Employee::where('nik', '83064073')->firstOrFail();
        Livewire::actingAs($fx['manager'])
            ->test(Employees::class)
            ->call('edit', $sari->id, 'profile')
            ->set('status', 'Resign')
            ->set('resign_date', '2026-10-15')
            ->set('resign_reason', 'Career progression')
            ->call('save')
            ->assertHasNoErrors()
            ->call('setStatusFilter', 'Resign')
            ->assertSee('SARI DEWI')
            ->assertSee('Career progression');

        $this->assertSame('Resign', $sari->fresh()->status);
        $this->assertSame('2026-10-15', $sari->fresh()->resign_date?->toDateString());
        $this->assertSame('Career progression', $sari->fresh()->resign_reason);
    }

    public function test_development_tables_and_exports_separate_employee_identity_columns(): void
    {
        $fx = $this->seedSuiteFixture();
        $budi = Employee::where('nik', '83064072')->firstOrFail();
        $budi->update(['contract_type' => 'PKWT', 'contract_end' => today()->addDays(45)->toDateString()]);

        RegistryRecord::create([
            'module' => 'pas',
            'division_id' => $fx['division']->id,
            'title' => 'BUDI SANTOSO',
            'due_date' => today()->addMonths(4)->toDateString(),
            'data' => [
                'nik' => '83064072',
                'holder' => 'BUDI SANTOSO',
                'airport' => 'CGK',
                'codes' => 'AD, P',
                'pas_no' => 'PAS-100',
                'valid_until' => today()->addMonths(4)->toDateString(),
            ],
        ]);

        RegistryRecord::create([
            'module' => 'assess_internal',
            'division_id' => $fx['division']->id,
            'title' => 'BUDI SANTOSO',
            'due_date' => today()->addMonths(5)->toDateString(),
            'data' => [
                'nik' => '83064072',
                'employee' => 'BUDI SANTOSO',
                'station' => 'CGK',
                'period' => '2026-Q4',
                'score' => 92,
                'grade' => 'A',
                'assessor' => 'Lead Assessor',
                'valid_until' => today()->addMonths(5)->toDateString(),
            ],
        ]);

        EmployeeTraining::create([
            'employee_id' => $budi->id,
            'category' => 'GENERAL',
            'employee_nik' => '83064072',
            'employee_name' => 'BUDI SANTOSO',
            'station' => 'CGK',
            'job_title' => 'MEKANIK',
            'course_name' => 'AVSEC',
            'expiry_date' => today()->addDays(35)->toDateString(),
            'status' => 'valid',
        ]);

        $assertIdentityTableColumns = function (string $html, string $followingHeader, string $followingCellValue): void {
            $this->assertStringNotContainsString('ID / NIK', $html);
            preg_match_all('/<th\b[^>]*>(.*?)<\/th>/si', $html, $thMatches);
            $headers = array_values(array_map(
                static fn (string $raw): string => trim((string) preg_replace('/\s+/', ' ', strip_tags($raw))),
                $thMatches[1]
            ));
            $nikIdx = array_search('ID', $headers, true);
            $this->assertNotFalse($nikIdx, 'Expected ID column header in table headers: '.implode(', ', $headers));
            $this->assertSame(
                ['ID', 'NAME', 'DIVISION', 'STATION', 'POSITION', $followingHeader],
                array_slice($headers, (int) $nikIdx, 6)
            );

            preg_match_all('/<tr\b[^>]*>(.*?)<\/tr>/si', $html, $trMatches);
            $matchingRow = null;
            foreach ($trMatches[1] as $trHtml) {
                if (str_contains($trHtml, '<code>83064072</code>')) {
                    $matchingRow = $trHtml;
                    break;
                }
            }
            $this->assertNotNull($matchingRow, 'Expected row containing 83064072.');

            preg_match_all('/<td\b[^>]*>(.*?)<\/td>/si', (string) $matchingRow, $tdMatches);
            $cells = array_values(array_map(
                static fn (string $raw): string => trim((string) preg_replace('/\s+/', ' ', strip_tags($raw))),
                $tdMatches[1]
            ));
            $cellNikIdx = array_search('83064072', $cells, true);
            $this->assertNotFalse($cellNikIdx, 'Expected 83064072 cell in row cells: '.implode(' | ', $cells));
            $this->assertSame(
                ['83064072', 'BUDI SANTOSO', 'Cabin', 'CGK', 'MEKANIK', $followingCellValue],
                array_slice($cells, (int) $cellNikIdx, 6)
            );
        };

        // 1. Quick-Access Expiring Monitor separates ID, NAME, DIVISION, STATION, POSITION
        $quickHtml = Livewire::actingAs($fx['manager'])
            ->test(Employees::class)
            ->call('setViewMode', 'quick_expiry')
            ->html();
        $assertIdentityTableColumns($quickHtml, 'DOMAIN', 'Training');
        $this->assertStringContainsString('mod-table-nosticky', $quickHtml);

        // 2. Registry tables (pas & assess_internal) separate ID, NAME, DIVISION, STATION, POSITION
        $pasHtml = Livewire::actingAs($fx['manager'])
            ->test(RegistryIndex::class, ['module' => 'pas'])
            ->html();
        $assertIdentityTableColumns($pasHtml, 'PAS AIRPORT', 'CGK');

        $internalHtml = Livewire::actingAs($fx['manager'])
            ->test(RegistryIndex::class, ['module' => 'assess_internal'])
            ->html();
        $assertIdentityTableColumns($internalHtml, 'PERIOD', '2026-Q4');

        // 3. Assessment Score tab includes POSITION in separated identity columns
        $asmHtml = Livewire::actingAs($fx['manager'])
            ->test(AssessmentIndex::class)
            ->call('setTab', 'internal')
            ->html();
        $assertIdentityTableColumns($asmHtml, 'PERIOD', '2026-Q4');

        // 4. RegistryExport separates RECORD ID, ID, EMPLOYEE NAME, DIVISION, STATION, POSITION
        $pasBook = $this->loadSpreadsheetFromExport(new RegistryExport('pas'));
        $pasSheet = $pasBook->getSheetByName('Detail Airport Pass')->toArray();
        $this->assertSame(
            ['RECORD ID', 'ID', 'EMPLOYEE NAME', 'DIVISION', 'STATION', 'POSITION', 'AIRPORT / STATION', 'PAS AREA CODE', 'PAS NO.', 'PAS VALID UNTIL', 'EXPIRY STATUS'],
            $pasSheet[0]
        );
        $this->assertSame('83064072', (string) $pasSheet[1][1]);
        $this->assertSame('BUDI SANTOSO', $pasSheet[1][2]);
        $this->assertSame('Cabin', $pasSheet[1][3]);
        $this->assertSame('CGK', $pasSheet[1][4]);
        $this->assertSame('MEKANIK', $pasSheet[1][5]);

        // 5. TrainingExport includes separated Division column and ID heading
        $trnBook = $this->loadSpreadsheetFromExport(new TrainingExport);
        $trnSheet = $trnBook->getSheetByName('Training Matrix Data')->toArray();
        $this->assertSame(
            ['ID', 'Employee Name', 'Division', 'Station', 'Job Title', 'Company', 'Category', 'Training Course', 'Course Date', 'Last Recurrent', 'Expiry Date', 'Target Renewal (-3 Mo)', 'Attention Tier', 'Status', 'Schedule Status', 'Notes / Raw'],
            $trnSheet[0]
        );
        $this->assertSame('83064072', (string) $trnSheet[1][0]);
        $this->assertSame('BUDI SANTOSO', $trnSheet[1][1]);
        $this->assertSame('Cabin', $trnSheet[1][2]);
        $this->assertSame('CGK', $trnSheet[1][3]);
        $this->assertSame('MEKANIK', $trnSheet[1][4]);
    }

    public function test_development_routes_return_ok_without_nik_labels_and_enforce_nosticky_table_layout(): void
    {
        $fx = $this->seedSuiteFixture();

        $routes = [
            '/hr/employees',
            '/hr/employees?view=quick_expiry',
            '/hr/training',
            '/hr/training?tab=matrix',
            '/hr/dokumen-pas',
            '/modules/workforce',
            '/modules/roster',
            '/modules/roster?tab=monthly',
            '/modules/roster?tab=requests',
            '/modules/assessment',
            '/modules/spd',
            '/attendance',
            '/registry/pas',
        ];

        foreach ($routes as $uri) {
            $resp = $this->actingAs($fx['manager'])->get($uri);
            $resp->assertOk();
            $resp->assertDontSee('ID / NIK');
        }

        // Verify ?tab=requests falls safely back to daily
        Livewire::actingAs($fx['manager'])
            ->withQueryParams(['tab' => 'requests'])
            ->test(RosterIndex::class)
            ->assertSet('tab', 'daily');

        // Verify non-overlapping horizontal table classes on wide sticky tables
        $empMaster = $this->actingAs($fx['manager'])->get('/hr/employees');
        $empMaster->assertSee('mod-table-nosticky')->assertSee('--cbm-row-hover');

        $empQuick = $this->actingAs($fx['manager'])->get('/hr/employees?view=quick_expiry');
        $empQuick->assertSee('mod-table-nosticky');

        $docs = $this->actingAs($fx['manager'])->get('/hr/dokumen-pas');
        $docs->assertSee('mod-table-nosticky');

        $rosterMonthly = $this->actingAs($fx['manager'])->get('/modules/roster?tab=monthly');
        $rosterMonthly->assertSee('mod-table-nosticky');
    }
}
