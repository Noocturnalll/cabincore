<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Dashboard as MainDashboard;
use App\Livewire\Modules\Assessment\Index as AssessmentIndex;
use App\Livewire\Modules\Documents\Index as DocumentsIndex;
use App\Livewire\Modules\Hr\Employees;
use App\Livewire\Modules\Hr\Training;
use App\Livewire\Modules\Workforce\Dashboard as WorkforceDashboard;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\EmployeeTrainingHistory;
use App\Models\RegistryRecord;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Models\ShiftCode;
use App\Models\TrainingCourse;
use App\Models\User;
use App\Services\Kpi\AttentionList;
use App\Services\Roster\RosterManpowerService;
use App\Services\Roster\RosterScheduleRequestService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DocumentPortalAndTrainingRulesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{manager: User, adminHc: User, pic: User, viewer: User, nobody: User, cabin: Division, aiec: Division} */
    private function seedFixture(): array
    {
        $this->seed(RegistryPermissionSeeder::class);

        $cabin = Division::where('name', 'Cabin')->firstOrFail();
        $aiec = Division::firstOrCreate(['name' => 'AIEC'], ['status' => 'Aktif']);

        ShiftCode::firstOrCreate(['code' => 'P40'], ['shift' => 'PAGI', 'time_range' => '08:00-17:00', 'label' => 'PAGI']);
        ShiftCode::firstOrCreate(['code' => 'TR'], ['shift' => null, 'time_range' => null, 'label' => 'TRAINING']);
        ShiftCode::firstOrCreate(['code' => 'ASM'], ['shift' => null, 'time_range' => null, 'label' => 'ASSESSMENT']);

        $manager = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $manager->assignRole(RoleHelper::MANAGER);

        $adminHc = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $adminHc->assignRole(RoleHelper::ADMIN_HC);

        $pic = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
            'division_id' => $cabin->id,
        ]);
        $pic->assignRole(RoleHelper::PIC_CBM);

        $viewer = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'division_id' => $cabin->id,
        ]);
        $viewer->givePermissionTo(['hr.view', 'registry.pas.view']);

        $nobody = User::factory()->create(['is_default_password' => false, 'status' => 'active']);

        return compact('manager', 'adminHc', 'pic', 'viewer', 'nobody', 'cabin', 'aiec');
    }

    public function test_dokumen_pas_portal_merges_three_tabs_filters_by_company_and_excludes_separated_staff(): void
    {
        $fx = $this->seedFixture();

        $batEmp = Employee::create([
            'nik' => 'BAT001',
            'name' => 'ALICE BAT',
            'division_id' => $fx['cabin']->id,
            'station' => 'CGK',
            'company' => 'BAT',
            'directorate' => 'BAT',
            'status' => 'Aktif',
            'id_card_no' => 'IDC-BAT001',
            'id_card_expiry' => today()->addDays(20)->toDateString(),
            'passport_no' => 'PP-BAT001',
            'passport_expiry' => today()->addMonths(4)->toDateString(),
        ]);

        Employee::create([
            'nik' => 'AAS001',
            'name' => 'BOB AAS',
            'division_id' => $fx['aiec']->id,
            'station' => 'SUB',
            'company' => 'AAS',
            'directorate' => 'AIEC',
            'status' => 'Aktif',
            'id_card_no' => 'IDC-AAS001',
            'id_card_expiry' => today()->addYears(2)->toDateString(),
        ]);

        Employee::create([
            'nik' => 'RES999',
            'name' => 'RESIGNED HOLDER',
            'division_id' => $fx['cabin']->id,
            'station' => 'CGK',
            'company' => 'BAT',
            'status' => 'Resign',
            'resign_date' => today()->subDays(5)->toDateString(),
            'id_card_no' => 'IDC-RES999',
            'id_card_expiry' => today()->subDays(10)->toDateString(),
            'passport_no' => 'PP-RES999',
            'passport_expiry' => today()->subDays(10)->toDateString(),
        ]);

        RegistryRecord::create([
            'module' => 'pas',
            'division_id' => $fx['cabin']->id,
            'title' => 'ALICE BAT',
            'due_date' => today()->addDays(25)->toDateString(),
            'data' => [
                'nik' => 'BAT001',
                'holder' => 'ALICE BAT',
                'airport' => 'CGK',
                'pas_no' => 'PAS-BAT001',
                'codes' => 'A, P',
                'pas_type' => 'Tetap',
                'valid_until' => today()->addDays(25)->toDateString(),
            ],
        ]);

        RegistryRecord::create([
            'module' => 'pas',
            'division_id' => $fx['cabin']->id,
            'title' => 'RESIGNED HOLDER',
            'due_date' => today()->subDays(3)->toDateString(),
            'data' => [
                'nik' => 'RES999',
                'holder' => 'RESIGNED HOLDER',
                'airport' => 'CGK',
                'pas_no' => 'PAS-RES999',
                'valid_until' => today()->subDays(3)->toDateString(),
            ],
        ]);

        $this->actingAs($fx['nobody'])->get(route('hr.documents'))->assertForbidden();
        $this->actingAs($fx['adminHc'])->get(route('hr.documents'))
            ->assertOk()
            ->assertSee('ID &amp; Pas', false)
            ->assertSee('Airport Pass')
            ->assertSee('ID Card')
            ->assertSee('Passport')
            ->assertDontSee('Keterangan:');

        // PAS tab excludes resigned employee and supports CRUD + quick extend
        $comp = Livewire::actingAs($fx['adminHc'])->test(DocumentsIndex::class)
            ->assertSee('ALICE BAT')
            ->assertSee('PAS-BAT001')
            ->assertDontSee('RESIGNED HOLDER')
            ->assertDontSee('PAS-RES999');

        // ID Card tab + company filter
        $comp->call('setTab', 'id_card')
            ->assertSee('ALICE BAT')
            ->assertSee('BOB AAS')
            ->assertDontSee('RESIGNED HOLDER')
            ->set('companyFilter', 'AAS')
            ->assertSee('BOB AAS')
            ->assertDontSee('ALICE BAT')
            ->call('resetFilters');

        // Edit ID Card via Documents modal syncs directly to Employee model
        $comp->call('openEditEmployeeDocModal', $batEmp->id, 'id_card')
            ->set('docNumber', 'IDC-NEW-777')
            ->set('docExpiry', '2028-11-15')
            ->call('saveEmployeeDocModal');

        $batEmp->refresh();
        $this->assertSame('IDC-NEW-777', $batEmp->id_card_no);
        $this->assertSame('2028-11-15', $batEmp->id_card_expiry?->toDateString());

        // Passport tab + clearing/updating passport via modal (null expiry when blank docNo)
        $comp->call('setTab', 'passport')
            ->assertSee('PP-BAT001')
            ->assertDontSee('RESIGNED HOLDER')
            ->call('openEditEmployeeDocModal', $batEmp->id, 'passport')
            ->set('docNumber', 'PP-NEW-888')
            ->set('docExpiry', '2030-05-20')
            ->call('saveEmployeeDocModal');

        $batEmp->refresh();
        $this->assertSame('PP-NEW-888', $batEmp->passport_no);
        $this->assertSame('2030-05-20', $batEmp->passport_expiry?->toDateString());

        // Create new PAS for BOB AAS and export Excel
        $comp->call('setTab', 'pas')
            ->call('openCreatePasModal')
            ->set('pasNik', 'AAS001')
            ->set('pasHolder', 'BOB AAS')
            ->set('pasAirport', 'SUB')
            ->set('pasNo', 'PAS-AAS-001')
            ->set('pasCodes', 'AD, P')
            ->set('pasValidUntil', '2028-04-01')
            ->call('savePasRecord')
            ->assertSee('PAS-AAS-001');

        $this->assertDatabaseHas('registry_records', [
            'module' => 'pas',
            'title' => 'BOB AAS',
        ]);

        $comp->call('exportExcel')->assertFileDownloaded();
        $comp->call('downloadTemplate')->assertFileDownloaded();
    }

    public function test_sidebar_consolidates_dokumen_pas_and_assessment_while_keeping_registry_routes_working(): void
    {
        $fx = $this->seedFixture();

        $this->actingAs($fx['manager'])->get(route('dashboard'))
            ->assertOk()
            ->assertSee('ID &amp; Pas', false)
            ->assertDontSee('Airport Pass')
            ->assertDontSee('Internal Assessment')
            ->assertDontSee('HC Assessment');

        $this->actingAs($fx['manager'])->get('/registry/pas')->assertOk();
        $this->actingAs($fx['manager'])->get('/registry/assess_internal')->assertOk();
        $this->actingAs($fx['manager'])->get('/registry/assess_hc')->assertOk();
    }

    public function test_company_validity_rules_and_initial_to_recurrent_history_progression(): void
    {
        $fx = $this->seedFixture();

        $hf = TrainingCourse::create([
            'code' => 'HF',
            'name' => 'Human Factors',
            'category' => 'Mandatory Recurrent',
            'is_recurrent' => true,
            'validity_months' => 24,
            'aas_validity_months' => 36,
            'renewal_lead_months' => 3,
            'is_active' => true,
        ]);

        $sms = TrainingCourse::create([
            'code' => 'SMS',
            'name' => 'Safety Management System',
            'category' => 'Mandatory Recurrent',
            'is_recurrent' => true,
            'validity_months' => 24,
            'aas_validity_months' => 36,
            'renewal_lead_months' => 3,
            'is_active' => true,
        ]);

        $fire = TrainingCourse::create([
            'code' => 'FIRE',
            'name' => 'Fire Safety',
            'category' => 'Safety',
            'is_recurrent' => true,
            'validity_months' => 24,
            'renewal_lead_months' => 3,
            'is_active' => true,
        ]);

        $this->assertSame(24, $hf->validityMonthsForCompany('BAT'));
        $this->assertSame(36, $hf->validityMonthsForCompany('AAS'));
        $this->assertSame(36, $sms->validityMonthsForCompany('AIEC'));
        $this->assertSame(24, $fire->validityMonthsForCompany('BAT'));
        $this->assertSame(24, $fire->validityMonthsForCompany('AAS'));

        $aasEmp = Employee::create([
            'nik' => 'AAS701',
            'name' => 'DINA AIEC',
            'division_id' => $fx['aiec']->id,
            'station' => 'CGK',
            'company' => 'AAS',
            'status' => 'Aktif',
        ]);

        $batEmp = Employee::create([
            'nik' => 'BAT702',
            'name' => 'EKO BAT',
            'division_id' => $fx['cabin']->id,
            'station' => 'CGK',
            'company' => 'BAT',
            'status' => 'Aktif',
        ]);

        // 1st training entry for AAS employee with empty explicit expiry -> auto 36 months & Initial
        Livewire::actingAs($fx['adminHc'])->test(Employees::class)
            ->call('edit', $aasEmp->id, 'training')
            ->set('trCourseId', $hf->id)
            ->set('trCourseName', 'Human Factors')
            ->set('trCourseDate', '2026-01-15')
            ->set('trLastRecurrentDate', null)
            ->set('trExpiryDate', null)
            ->call('saveEmployeeTraining');

        $recAas = EmployeeTraining::where('employee_nik', 'AAS701')->firstOrFail();
        $this->assertSame('AAS', $recAas->company);
        $this->assertSame('2029-01-15', $recAas->expiry_date?->toDateString());
        $this->assertSame(EmployeeTraining::PHASE_INITIAL, $recAas->phaseLabel());
        $this->assertSame(1, (int) $recAas->completion_count);
        $this->assertSame(1, EmployeeTrainingHistory::where('employee_training_id', $recAas->id)->count());

        // 2nd completion via Training TR approval & completion transitions Initial -> Recurrent
        RosterEntry::create([
            'work_date' => '2026-10-10',
            'station' => 'CGK',
            'employee_id' => 'BAT702',
            'employee_name' => 'EKO BAT',
            'position' => 'MEKANIK',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        $firstTr = EmployeeTraining::create([
            'employee_id' => $batEmp->id,
            'employee_nik' => 'BAT702',
            'employee_name' => 'EKO BAT',
            'station' => 'CGK',
            'company' => 'BAT',
            'category' => 'Mandatory Recurrent',
            'training_course_id' => $sms->id,
            'course_name' => 'Safety Management System',
            'phase' => EmployeeTraining::PHASE_INITIAL,
            'completion_count' => 1,
            'course_date' => '2024-10-10',
            'expiry_date' => '2026-10-10',
            'status' => 'expiring_soon',
        ]);

        $reqService = app(RosterScheduleRequestService::class);
        $trReq = $reqService->submit([
            'module_type' => RosterScheduleRequest::MODULE_TRAINING,
            'employee_nik' => 'BAT702',
            'station' => 'CGK',
            'start_date' => '2026-10-10',
            'end_date' => '2026-10-10',
            'title' => 'Safety Management System',
            'training_course_id' => $sms->id,
        ], $fx['pic']);
        $reqService->approve($trReq, $fx['manager']);

        Livewire::actingAs($fx['manager'])->test(Training::class)
            ->call('completeTrainingRequestNow', $trReq->id);

        $firstTr->refresh();
        $trReq->refresh();
        $this->assertTrue($trReq->isCompleted());
        $this->assertSame(EmployeeTraining::PHASE_RECURRENT, $firstTr->phaseLabel());
        $this->assertSame(2, (int) $firstTr->completion_count);
        $this->assertSame('2028-10-10', $firstTr->expiry_date?->toDateString());
        $this->assertDatabaseHas('employee_training_histories', [
            'employee_training_id' => $firstTr->id,
            'phase' => EmployeeTraining::PHASE_RECURRENT,
            'sequence_no' => 2,
            'company' => 'BAT',
        ]);

        // Quick extend on Employees quick_expiry also increments Recurrent & logs history
        Livewire::actingAs($fx['adminHc'])->test(Employees::class)
            ->call('quickExtendItem', $aasEmp->id, 'training', 36, $recAas->id);

        $recAas->refresh();
        $this->assertSame(EmployeeTraining::PHASE_RECURRENT, $recAas->phaseLabel());
        $this->assertSame(2, (int) $recAas->completion_count);
        $this->assertSame(2, EmployeeTrainingHistory::where('employee_training_id', $recAas->id)->count());
    }

    public function test_assessment_complete_and_score_closes_request_with_completed_badge(): void
    {
        $fx = $this->seedFixture();

        $emp = Employee::create([
            'nik' => 'ASM501',
            'name' => 'FARHAN ASSESS',
            'division_id' => $fx['cabin']->id,
            'station' => 'CGK',
            'company' => 'BAT',
            'status' => 'Aktif',
        ]);

        RosterEntry::create([
            'work_date' => today()->toDateString(),
            'station' => 'CGK',
            'employee_id' => 'ASM501',
            'employee_name' => 'FARHAN ASSESS',
            'position' => 'MEKANIK',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        $reqService = app(RosterScheduleRequestService::class);
        $asmReq = $reqService->submit([
            'module_type' => RosterScheduleRequest::MODULE_ASSESSMENT,
            'employee_nik' => 'ASM501',
            'station' => 'CGK',
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
            'title' => 'Internal Competency Check',
            'category' => 'Internal Assessment',
        ], $fx['pic']);
        $reqService->approve($asmReq, $fx['manager']);

        $asmComp = Livewire::actingAs($fx['manager'])->test(AssessmentIndex::class)
            ->assertSee('Complete &amp; Score', false)
            ->call('openCompleteToScoreModal', $asmReq->id)
            ->set('scoreForm.score', 91)
            ->set('scoreForm.grade', 'A')
            ->set('scoreForm.assessor', 'Chief Assessor')
            ->call('saveScoreRecord');

        $asmReq->refresh();
        $this->assertTrue($asmReq->isCompleted());
        $this->assertNotNull($asmReq->registry_record_id);
        $this->assertNotNull($asmReq->completed_at);

        $asmComp->assertSee('Completed')
            ->assertDontSee('Complete &amp; Score', false);
    }

    public function test_separated_employees_are_excluded_from_default_lists_dashboards_alerts_and_roster_monitoring(): void
    {
        $fx = $this->seedFixture();
        $resignCutoff = '2026-10-05';
        $beforeResign = '2026-10-03';
        $onOrAfterResign = '2026-10-06';

        $activeEmp = Employee::create([
            'nik' => 'ACT100',
            'name' => 'ACTIVE WORKER',
            'division_id' => $fx['cabin']->id,
            'station' => 'CGK',
            'company' => 'BAT',
            'status' => 'Aktif',
            'contract_type' => 'PKWT',
            'contract_end' => today()->addDays(15)->toDateString(),
            'id_card_expiry' => today()->addDays(12)->toDateString(),
        ]);

        $resignedByStatus = Employee::create([
            'nik' => 'RES101',
            'name' => 'STATUS RESIGNED',
            'division_id' => $fx['cabin']->id,
            'station' => 'CGK',
            'company' => 'BAT',
            'status' => 'Resign',
            'contract_type' => 'PKWT',
            'contract_end' => today()->subDays(5)->toDateString(),
            'id_card_expiry' => today()->subDays(5)->toDateString(),
        ]);

        $inactiveEmp = Employee::create([
            'nik' => 'NON102',
            'name' => 'STATUS NONAKTIF',
            'division_id' => $fx['cabin']->id,
            'station' => 'CGK',
            'company' => 'AAS',
            'status' => 'Nonaktif',
            'contract_type' => 'PKWT',
            'contract_end' => today()->subDays(5)->toDateString(),
            'id_card_expiry' => today()->subDays(5)->toDateString(),
        ]);

        $resignedByDate = Employee::create([
            'nik' => 'DAT103',
            'name' => 'DATED RESIGNEE',
            'division_id' => $fx['cabin']->id,
            'station' => 'CGK',
            'company' => 'BAT',
            'status' => 'Aktif',
            'resign_date' => $resignCutoff,
            'contract_type' => 'PKWT',
            'contract_end' => today()->subDays(5)->toDateString(),
            'id_card_expiry' => today()->subDays(5)->toDateString(),
        ]);

        foreach ([$activeEmp, $resignedByStatus, $inactiveEmp, $resignedByDate] as $e) {
            RegistryRecord::create([
                'module' => 'pas',
                'division_id' => $fx['cabin']->id,
                'title' => $e->name,
                'due_date' => $e->isSeparated() ? today()->subDays(2)->toDateString() : today()->addDays(20)->toDateString(),
                'data' => [
                    'nik' => $e->nik,
                    'holder' => $e->name,
                    'airport' => 'CGK',
                    'pas_no' => 'PAS-'.$e->nik,
                ],
            ]);

            EmployeeTraining::create([
                'employee_id' => $e->id,
                'employee_nik' => $e->nik,
                'employee_name' => $e->name,
                'station' => 'CGK',
                'company' => $e->company,
                'category' => 'Mandatory Recurrent',
                'course_name' => 'Human Factors',
                'expiry_date' => $e->isSeparated() ? today()->subDays(3)->toDateString() : today()->addDays(18)->toDateString(),
                'status' => $e->isSeparated() ? 'expired' : 'expiring_soon',
            ]);
        }

        // Roster entries: active on both days; dated resignee before & after resign cutoff; status-resigned on after day
        foreach ([$beforeResign, $onOrAfterResign] as $d) {
            RosterEntry::create([
                'work_date' => $d,
                'station' => 'CGK',
                'employee_id' => 'ACT100',
                'employee_name' => 'ACTIVE WORKER',
                'position' => 'MEKANIK',
                'team' => 'CBM',
                'shift_code' => 'P40',
                'shift' => 'PAGI',
            ]);
            RosterEntry::create([
                'work_date' => $d,
                'station' => 'CGK',
                'employee_id' => 'DAT103',
                'employee_name' => 'DATED RESIGNEE',
                'position' => 'MEKANIK',
                'team' => 'CBM',
                'shift_code' => 'P40',
                'shift' => 'PAGI',
            ]);
        }
        RosterEntry::create([
            'work_date' => $onOrAfterResign,
            'station' => 'CGK',
            'employee_id' => 'RES101',
            'employee_name' => 'STATUS RESIGNED',
            'position' => 'MEKANIK',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        // 1. Employees default view excludes separated staff and keeps clean UI without Keterangan or ribbons
        $empComp = Livewire::actingAs($fx['adminHc'])->test(Employees::class)
            ->assertSee('ACTIVE WORKER')
            ->assertDontSee('STATUS RESIGNED')
            ->assertDontSee('STATUS NONAKTIF')
            ->assertDontSee('DATED RESIGNEE')
            ->assertDontSee('Keterangan:')
            ->assertDontSee('DIVISION FILTER:')
            ->assertDontSee('STATION FILTER (');

        // Company filter on Employees
        $empComp->set('companyFilter', 'AAS')
            ->assertDontSee('ACTIVE WORKER')
            ->set('companyFilter', 'BAT')
            ->assertSee('ACTIVE WORKER')
            ->set('companyFilter', '');

        // Explicitly filtering Resign shows both Resign-status & resign_date personnel
        $empComp->set('statusFilter', 'Resign')
            ->assertSee('STATUS RESIGNED')
            ->assertSee('DATED RESIGNEE')
            ->assertDontSee('ACTIVE WORKER')
            ->assertDontSee('STATUS NONAKTIF');

        $empComp->set('statusFilter', 'Nonaktif')
            ->assertSee('STATUS NONAKTIF')
            ->assertDontSee('STATUS RESIGNED');

        // Quick Expiry excludes separated employees
        $empComp->call('resetFilters')
            ->call('setViewMode', 'quick_expiry')
            ->assertSee('ACTIVE WORKER')
            ->assertDontSee('STATUS RESIGNED')
            ->assertDontSee('STATUS NONAKTIF')
            ->assertDontSee('DATED RESIGNEE');

        // 2. Workforce Dashboard & Main Dashboard exclude separated staff from active/expiry counts while keeping resigned count
        $wfData = Livewire::actingAs($fx['manager'])->test(WorkforceDashboard::class);
        $hc = $wfData->viewData('headcountStats');
        $exp = $wfData->viewData('expiryQuickSummary');
        $this->assertSame(1, $hc['active']);
        $this->assertSame(2, $hc['resigned']);
        $this->assertSame(1, $hc['inactive']);
        $this->assertSame(1, $exp['pas']);
        $this->assertSame(1, $exp['contract']);
        $this->assertSame(1, $exp['id_card']);
        $this->assertSame(1, $exp['training']);

        $mainDash = Livewire::actingAs($fx['manager'])->test(MainDashboard::class);
        $mainWf = $mainDash->viewData('workforceSummary');
        $this->assertSame(1, $mainWf['headcount']['active']);
        $this->assertSame(2, $mainWf['headcount']['resigned']);
        $this->assertSame(1, $mainWf['expiry']['pas']);
        $this->assertSame(1, $mainWf['expiry']['contract']);
        $this->assertSame(1, $mainWf['expiry']['id_card']);
        $this->assertSame(1, $mainWf['expiry']['training']);

        // 3. AttentionList excludes separated staff across Training, Contract, ID Card, and PAS
        $labels = collect(app(AttentionList::class)->build($fx['manager'], null))->pluck('count', 'label');
        $this->assertSame(1, $labels['ID Card mendekati habis'] ?? null);
        $this->assertSame(1, $labels['Kontrak PKWT mendekati habis'] ?? null);
        $this->assertSame(1, $labels['PAS Bandara mendekati habis (<= 3 bulan)'] ?? null);
        $this->assertSame(1, $labels['Sertifikasi / Training mendekati kedaluwarsa (<= 3 bulan)'] ?? null);
        $this->assertArrayNotHasKey('Sertifikasi / Training telah kedaluwarsa (Expired)', $labels->all());
        $this->assertArrayNotHasKey('ID Card sudah habis', $labels->all());
        $this->assertArrayNotHasKey('Kontrak PKWT sudah habis', $labels->all());
        $this->assertArrayNotHasKey('PAS Bandara sudah habis', $labels->all());

        // 4. RosterManpowerService excludes separated employees on/after resign date, while preserving historical pre-resign dates
        $rosterService = app(RosterManpowerService::class);
        $afterAlerts = $rosterService->unrecordedRosterAlerts($onOrAfterResign, $onOrAfterResign, 'CGK', null, capAtToday: false);
        $this->assertSame(1, $afterAlerts['summary']['total_scheduled']);
        $this->assertSame(['ACT100'], array_values(array_column($afterAlerts['pending'], 'employee_id')));

        $periodRollup = $rosterService->attendanceAndRosterPeriodRollup($beforeResign, $onOrAfterResign, 'CGK');
        // Historical beforeResign counts ACT100 + DAT103 (2), afterResign counts only ACT100 (1) = 3 total scheduled working days
        $this->assertSame(3, $periodRollup['scheduled_working_days']);
    }
}
