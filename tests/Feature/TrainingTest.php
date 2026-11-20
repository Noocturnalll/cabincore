<?php

namespace Tests\Feature;

use App\Livewire\Modules\Hr\Training;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\TrainingCourse;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class TrainingTest extends TestCase
{
    use RefreshDatabase;

    private User $hrUser;

    private User $guestUser;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('hr.view');
        Permission::findOrCreate('hr.manage');
        Permission::findOrCreate('workforce.request');
        Permission::findOrCreate('workforce.approve');

        $this->hrUser = User::factory()->create();
        $this->hrUser->givePermissionTo(['hr.view', 'hr.manage', 'workforce.request', 'workforce.approve']);

        $this->guestUser = User::factory()->create();
    }

    public function test_hr_user_can_access_training_page(): void
    {
        $this->actingAs($this->hrUser)
            ->get(route('hr.training'))
            ->assertOk()
            ->assertSee('Training Database');
    }

    public function test_user_without_permission_cannot_access_training(): void
    {
        $this->actingAs($this->guestUser)
            ->get(route('hr.training'))
            ->assertForbidden();
    }

    public function test_training_component_renders_records_and_filters(): void
    {
        EmployeeTraining::create([
            'employee_nik' => '99001',
            'employee_name' => 'Budi Santoso',
            'station' => 'CGK',
            'job_title' => 'Cabin Technician',
            'company' => 'BAT',
            'category' => 'Mandatory Training',
            'course_name' => 'Initial Human Factors',
            'course_date' => '2024-05-10',
            'expiry_date' => '2026-05-10',
            'status' => 'valid',
        ]);

        EmployeeTraining::create([
            'employee_nik' => '99002',
            'employee_name' => 'Siti Rahma',
            'station' => 'SUB',
            'job_title' => 'Cabin Lead',
            'company' => 'AAS',
            'category' => 'Type Rating & Systems',
            'course_name' => 'B737 Classic & NG',
            'status' => 'scheduled',
            'schedule_status' => 'TERJADWAL',
        ]);

        $division = Division::create(['name' => 'Cabin Maintenance', 'status' => 'Aktif']);
        $employee = Employee::create([
            'nik' => '99001',
            'name' => 'Budi Santoso',
            'division_id' => $division->id,
            'status' => 'Aktif',
        ]);
        EmployeeTraining::where('employee_nik', '99001')->update(['employee_id' => $employee->id]);

        Livewire::actingAs($this->hrUser)->test(Training::class)
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Rahma')
            ->set('stationFilter', 'CGK')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Rahma')
            ->set('stationFilter', '')
            ->set('divisionFilter', (string) $division->id)
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Rahma')
            ->set('divisionFilter', '')
            ->set('statusFilter', 'scheduled')
            ->assertSee('Siti Rahma')
            ->assertDontSee('Budi Santoso');
    }

    public function test_can_open_employee_training_transcript_modal(): void
    {
        EmployeeTraining::create([
            'employee_nik' => '99001',
            'employee_name' => 'Budi Santoso',
            'station' => 'CGK',
            'category' => 'Mandatory Training',
            'course_name' => 'Safety Management System (SMS)',
            'status' => 'valid',
        ]);

        Livewire::actingAs($this->hrUser)->test(Training::class)
            ->call('openDetail', '99001')
            ->assertSet('isDetailOpen', true)
            ->assertSet('selectedEmployeeName', 'Budi Santoso')
            ->assertSee('Safety Management System (SMS)')
            ->call('closeDetail')
            ->assertSet('isDetailOpen', false);
    }

    public function test_qualification_category_filter_and_tabs(): void
    {
        EmployeeTraining::create([
            'employee_nik' => '99001',
            'employee_name' => 'Budi Santoso',
            'station' => 'CGK',
            'category' => 'Mandatory Training',
            'course_name' => 'Initial Human Factors',
            'status' => 'valid',
        ]);

        EmployeeTraining::create([
            'employee_nik' => '99002',
            'employee_name' => 'Siti Rahma',
            'station' => 'SUB',
            'category' => 'Type Rating & Systems',
            'course_name' => 'B737 Classic & NG',
            'status' => 'valid',
        ]);

        Livewire::actingAs($this->hrUser)->test(Training::class)
            ->assertSee('QUALIFICATION CATEGORY:')
            ->assertSee('Mandatory Training')
            ->assertSee('Type Rating & Systems')
            ->call('setCategory', 'Mandatory Training')
            ->assertSee('Initial Human Factors')
            ->assertDontSee('B737 Classic & NG')
            ->call('setCategory', 'Type Rating & Systems')
            ->assertSee('B737 Classic & NG')
            ->assertDontSee('Initial Human Factors')
            ->call('setCategory', '')
            ->assertSee('Initial Human Factors')
            ->assertSee('B737 Classic & NG');
    }

    public function test_summary_and_pivot_tab_renders_matrices(): void
    {
        EmployeeTraining::create([
            'employee_nik' => '99001',
            'employee_name' => 'Budi Santoso',
            'station' => 'CGK',
            'category' => 'Mandatory Training',
            'course_name' => 'Human Factors',
            'status' => 'valid',
        ]);

        EmployeeTraining::create([
            'employee_nik' => '99002',
            'employee_name' => 'Siti Rahma',
            'station' => 'SUB',
            'category' => 'Type Rating & Systems',
            'course_name' => 'A330 Systems',
            'status' => 'expired',
        ]);

        Livewire::actingAs($this->hrUser)->test(Training::class)
            ->assertSee('Qualification Pivot')
            ->call('setTab', 'pivot')
            ->assertSet('tab', 'pivot')
            ->assertSee('Pivot 1: Qualification per Station')
            ->assertSee('Pivot 2: Qualification Group')
            ->assertSee('Pivot 3: Qualification per Division')
            ->assertSee('CGK')
            ->assertSee('SUB')
            ->assertSee('Mandatory Training');
    }

    public function test_ctrl_f_search_input_and_badge_are_present(): void
    {
        Livewire::actingAs($this->hrUser)->test(Training::class)
            ->assertSeeHtml('id="training-search-input"')
            ->assertSeeHtml('Ctrl + F');
    }

    public function test_per_employee_row_view_with_training_terdekat_and_accordion_rincian(): void
    {
        EmployeeTraining::create([
            'employee_nik' => '99001',
            'employee_name' => 'Budi Santoso',
            'station' => 'CGK',
            'category' => 'Mandatory Training',
            'course_name' => 'Human Factors',
            'expiry_date' => now()->addDays(20)->toDateString(),
            'status' => 'expiring_soon',
        ]);

        EmployeeTraining::create([
            'employee_nik' => '99001',
            'employee_name' => 'Budi Santoso',
            'station' => 'CGK',
            'category' => 'Mandatory Training',
            'course_name' => 'Safety Management System (SMS)',
            'expiry_date' => now()->addYear()->toDateString(),
            'status' => 'valid',
        ]);

        EmployeeTraining::create([
            'employee_nik' => '99002',
            'employee_name' => 'Siti Rahma',
            'station' => 'SUB',
            'category' => 'Mandatory Training',
            'course_name' => 'Aviation Security (AVSEC)',
            'expiry_date' => now()->addDays(45)->toDateString(),
            'status' => 'expiring_soon',
        ]);

        Livewire::actingAs($this->hrUser)->test(Training::class)
            ->assertSet('viewMode', 'per_employee')
            ->assertSee('TRAINING TERDEKAT')
            ->assertDontSee('Sertifikat Mendesak')
            ->assertSee('Human Factors')
            ->assertSee('Aviation Security (AVSEC)')
            ->call('toggleQuickNik', '99001')
            ->call('toggleQuickNik', '99002')
            ->assertSee('2 Peserta Dipilih')
            ->call('toggleExpandNik', '99001')
            ->assertSet('expandedNik', '99001')
            ->assertSee('Rincian Seluruh Modul Training: Budi Santoso')
            ->assertSee('Safety Management System (SMS)')
            ->call('toggleExpandNik', '99001')
            ->assertSet('expandedNik', null)
            ->call('setViewMode', 'all_records')
            ->assertSet('viewMode', 'all_records')
            ->call('setViewMode', 'per_employee')
            ->assertSet('viewMode', 'per_employee');
    }

    public function test_updating_cert_course_date_automatically_updates_recurrent_expiry_and_switches_status_to_valid(): void
    {
        $course = TrainingCourse::create([
            'code' => 'RAMP',
            'name' => 'RAMP SAFETY AWARENESS',
            'category' => 'Mandatory Training',
            'is_mandatory' => true,
            'is_recurrent' => true,
            'aas_validity_months' => 24,
            'renewal_lead_months' => 3,
            'is_active' => true,
        ]);

        $division = Division::create(['name' => 'Cabin Maintenance', 'status' => 'Aktif']);
        $employee = Employee::create([
            'nik' => '240862',
            'name' => 'KHALIS NIR SAMBIKALA',
            'division_id' => $division->id,
            'station' => 'CGK',
            'directorate' => 'AAS',
            'company' => 'AAS',
            'status' => 'Aktif',
        ]);

        $rec = EmployeeTraining::create([
            'employee_id' => $employee->id,
            'employee_nik' => '240862',
            'employee_name' => 'KHALIS NIR SAMBIKALA',
            'station' => 'CGK',
            'company' => 'AAS',
            'category' => 'Mandatory Training',
            'training_course_id' => $course->id,
            'course_name' => 'RAMP SAFETY AWARENESS',
            'course_date' => '2024-12-02',
            'last_recurrent_date' => '2024-12-02',
            'expiry_date' => '2026-12-02',
            'status' => 'expiring_soon',
            'phase' => 'Initial',
            'completion_count' => 1,
        ]);

        Livewire::actingAs($this->hrUser)->test(Training::class)
            ->call('openEditCertModal', $rec->id)
            ->assertSet('isCertEditOpen', true)
            ->assertSet('certCourseDate', '2024-12-02')
            ->assertSet('certLastRecurrentDate', '2024-12-02')
            ->assertSet('certExpiryDate', '2026-12-02')
            ->assertSet('certStatus', 'expiring_soon')
            ->set('certCourseDate', '2026-11-09')
            ->assertSet('certLastRecurrentDate', '2026-11-09')
            ->assertSet('certExpiryDate', '2028-11-09')
            ->assertSet('certStatus', 'valid')
            ->call('saveCertUpdate')
            ->assertSet('isCertEditOpen', false);

        $rec->refresh();
        $this->assertSame('2026-11-09', $rec->course_date->toDateString());
        $this->assertSame('2026-11-09', $rec->last_recurrent_date->toDateString());
        $this->assertSame('2028-11-09', $rec->expiry_date->toDateString());
        $this->assertSame('valid', $rec->status);
    }

    public function test_batch_training_pipeline_and_acc_approval_and_ok_confirmation_with_company_rules(): void
    {
        $division = Division::create(['name' => 'Cabin Maintenance', 'status' => 'Aktif']);

        $empBat = Employee::create([
            'nik' => '99010',
            'name' => 'Rian Hidayat',
            'station' => 'CGK',
            'job_title' => 'Mechanic',
            'company' => 'BAT',
            'division_id' => $division->id,
            'status' => 'Aktif',
        ]);

        $empAas = Employee::create([
            'nik' => '99011',
            'name' => 'Dewi Anggraini',
            'station' => 'SUB',
            'job_title' => 'Technician',
            'company' => 'AAS',
            'division_id' => $division->id,
            'status' => 'Aktif',
        ]);

        $course = TrainingCourse::create([
            'code' => 'RAMP',
            'name' => 'RAMP SAFETY AWARENESS',
            'category' => 'Mandatory Training',
            'is_mandatory' => true,
            'is_recurrent' => true,
            'validity_months' => null, // BAT no expiry
            'aas_validity_months' => 24, // AAS 24 months
        ]);

        // Submit quick schedule batch for both employees
        $component = Livewire::actingAs($this->hrUser)->test(Training::class)
            ->call('openQuickSchedule', '99010', $course->id)
            ->set('quickSelectedNiks', ['99010', '99011'])
            ->set('quickStartDate', '2026-11-10')
            ->set('quickEndDate', '2026-11-12')
            ->set('quickStartTime', '08:00')
            ->set('quickEndTime', '16:00')
            ->set('quickTitle', 'RAMP SAFETY AWARENESS')
            ->call('submitQuickSchedule')
            ->assertSet('tab', 'assignments')
            ->assertSee('Jadwal Batch & Approval Training');

        $session = TrainingSession::where('title', 'RAMP SAFETY AWARENESS')->first();
        $this->assertNotNull($session);
        $this->assertSame(2, $session->scheduleRequests()->count());

        // 1-Click Acc Approval Batch
        $component->call('approveSessionBatch', $session->id);
        $this->assertSame(TrainingSession::STATUS_OPEN, $session->fresh()->status);
        $this->assertSame(0, $session->scheduleRequests()->where('status', 'pending')->count());

        // 1-Click Training OK & Valid (Perbarui Expired)
        $component->call('confirmBatchOk', $session->id);
        $this->assertSame(TrainingSession::STATUS_COMPLETED, $session->fresh()->status);

        // Check BAT employee: Ramp Safety has NO expiry for BAT
        $batRec = EmployeeTraining::where('employee_nik', '99010')->where('course_name', 'RAMP SAFETY AWARENESS')->first();
        $this->assertNotNull($batRec);
        $this->assertSame('valid', $batRec->status);
        $this->assertSame('2026-11-12', $batRec->last_recurrent_date->toDateString());
        $this->assertNull($batRec->expiry_date); // BAT Ramp Safety is permanent / no expired!

        // Check AAS employee: Ramp Safety is 2 years (24 months) for AAS
        $aasRec = EmployeeTraining::where('employee_nik', '99011')->where('course_name', 'RAMP SAFETY AWARENESS')->first();
        $this->assertNotNull($aasRec);
        $this->assertSame('valid', $aasRec->status);
        $this->assertSame('2026-11-12', $aasRec->last_recurrent_date->toDateString());
        $this->assertSame('2028-11-12', $aasRec->expiry_date->toDateString()); // 2 years!
    }

    public function test_company_validity_logic_aas_and_bat_all_rules(): void
    {
        $hfCourse = TrainingCourse::create([
            'code' => 'HF',
            'name' => 'INTIAL HUMAN FACTORS',
            'category' => 'Mandatory Training',
            'is_mandatory' => true,
            'is_recurrent' => true,
            'validity_months' => 24,
            'aas_validity_months' => 36,
        ]);

        $dgCourse = TrainingCourse::create([
            'code' => 'DG',
            'name' => 'DANGEROUS GOODS AWARENESS',
            'category' => 'Mandatory Training',
            'is_mandatory' => true,
            'is_recurrent' => true,
            'validity_months' => null,
            'aas_validity_months' => 24,
        ]);

        $dstCourse = TrainingCourse::create([
            'code' => 'DST',
            'name' => 'DUTY SECURITYTRAINING (DST)',
            'category' => 'Mandatory Training',
            'is_mandatory' => true,
            'is_recurrent' => true,
            'validity_months' => 24,
            'aas_validity_months' => 24,
        ]);

        // AAS: HF is 3 years (36 months)
        $this->assertSame(36, $hfCourse->validityMonthsForCompany('AAS'));
        // BAT: HF is 2 years (24 months)
        $this->assertSame(24, $hfCourse->validityMonthsForCompany('BAT'));

        // BAT: DG and Ramp Safety have no expiry
        $this->assertNull($dgCourse->validityMonthsForCompany('BAT'));
        // AAS: DG is 2 years (24 months)
        $this->assertSame(24, $dgCourse->validityMonthsForCompany('AAS'));

        // BAT: DST if registered is 2 years
        $this->assertSame(24, $dstCourse->validityMonthsForCompany('BAT'));

        // Test AVSEC exemption check
        $division = Division::create(['name' => 'Security Ops', 'status' => 'Aktif']);
        $batEmp = Employee::create([
            'nik' => '99020',
            'name' => 'Agus BAT',
            'station' => 'BTH',
            'company' => 'BAT',
            'division_id' => $division->id,
            'status' => 'Aktif',
        ]);

        $this->assertFalse(TrainingCourse::isBatEmployeeExemptFromDst('99020'));

        // Once completed AVSEC:
        EmployeeTraining::create([
            'employee_nik' => '99020',
            'employee_name' => 'Agus BAT',
            'station' => 'BTH',
            'company' => 'BAT',
            'category' => 'Mandatory Training',
            'course_name' => 'BASIC AVSEC TRAINING',
            'course_date' => '2025-01-01',
            'status' => 'valid',
        ]);

        $this->assertTrue(TrainingCourse::isBatEmployeeExemptFromDst('99020'));
    }

    public function test_dirty_station_artifacts_are_sanitized_and_merged_into_valid_stations(): void
    {
        Permission::findOrCreate('hr.view_all');
        $this->hrUser->givePermissionTo('hr.view_all');

        $division = Division::create(['name' => 'Cabin Line', 'status' => 'Aktif']);
        $emp = Employee::create([
            'nik' => '99030',
            'name' => 'Dian Sanitized',
            'station' => 'CGK',
            'company' => 'BAT',
            'division_id' => $division->id,
            'status' => 'Aktif',
        ]);

        // Insert a record with dirty station artifact (like CGKD13:E18)
        EmployeeTraining::create([
            'employee_id' => $emp->id,
            'employee_nik' => '99030',
            'employee_name' => 'Dian Sanitized',
            'station' => 'CGKD13:E18',
            'company' => 'BAT',
            'category' => 'Mandatory Training',
            'course_name' => 'BASIC INDOCTRINATION',
            'course_date' => '2026-01-01',
            'status' => 'valid',
        ]);

        $test = Livewire::actingAs($this->hrUser)->test(Training::class);
        $stations = $test->viewData('stations');
        $stationCounts = $test->viewData('stationCounts');

        // Ensure CGKD13:E18 never appears as its own station
        $this->assertNotContains('CGKD13:E18', $stations);
        $this->assertArrayNotHasKey('CGKD13:E18', $stationCounts);

        // Ensure it is merged into CGK
        $this->assertContains('CGK', $stations);
        $this->assertGreaterThanOrEqual(1, $stationCounts['CGK'] ?? 0);
    }
}
