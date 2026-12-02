<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Assessment\Index as AssessmentIndex;
use App\Livewire\Modules\Attendance\Index as AttendanceIndex;
use App\Livewire\Modules\Documents\Index as DocumentsIndex;
use App\Livewire\Modules\Hr\Employees;
use App\Livewire\Modules\Hr\Training;
use App\Livewire\Modules\Registry\Index as RegistryIndex;
use App\Livewire\Modules\Spd\Index as SpdIndex;
use App\Livewire\Modules\Workforce\Dashboard as WorkforceDashboard;
use App\Models\AttendanceRecord;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\RegistryRecord;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Models\ShiftCode;
use App\Models\User;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DevelopmentGaMobileCardsTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        $this->seed(RegistryPermissionSeeder::class);

        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    private function seedCoreEmployees(): Division
    {
        $division = Division::firstOrCreate(['name' => 'Cabin'], ['status' => 'Aktif']);

        Employee::create([
            'nik' => '83090001',
            'name' => 'BUDI MOBILE',
            'station' => 'CGK',
            'division_id' => $division->id,
            'job_title' => 'Cabin Mechanic',
            'status' => 'Aktif',
            'contract_type' => 'PKWT',
            'contract_end' => today()->addDays(25)->toDateString(),
            'id_card_no' => 'IDC-9001',
            'id_card_expiry' => today()->addDays(20)->toDateString(),
            'passport_no' => 'PAS-9001',
            'passport_expiry' => today()->addMonths(4)->toDateString(),
        ]);

        Employee::create([
            'nik' => '83090002',
            'name' => 'SARI SUBANG',
            'station' => 'SUB',
            'division_id' => $division->id,
            'job_title' => 'Cabin Inspector',
            'status' => 'Aktif',
            'contract_type' => 'PKWTT',
        ]);

        return $division;
    }

    public function test_employee_database_and_quick_expiry_render_responsive_mobile_cards_and_bottom_sheet(): void
    {
        $admin = $this->adminUser();
        $this->seedCoreEmployees();

        $response = $this->actingAs($admin)->get(route('hr.employees'));
        $response->assertOk()
            ->assertSee('mcard-mobile-list', false)
            ->assertSee('mcard-desktop-table', false)
            ->assertSee('mcard-search-row', false)
            ->assertSee('mcard-sheet', false)
            ->assertSee('mcard-filter-btn', false);

        Livewire::actingAs($admin)
            ->test(Employees::class)
            ->assertSeeHtml('class="mcard-mobile-list"')
            ->assertSeeHtml('class="mcard-search-row"')
            ->assertSee('BUDI MOBILE')
            ->assertSee('SARI SUBANG')
            ->set('stationFilter', 'CGK')
            ->assertSee('BUDI MOBILE')
            ->assertDontSee('SARI SUBANG')
            ->set('viewMode', 'quick_expiry')
            ->assertSeeHtml('aria-label="Daftar kartu masa berlaku dokumen"')
            ->assertSee('BUDI MOBILE');
    }

    public function test_training_module_renders_mobile_cards_sticky_search_and_bottom_sheet_across_tabs(): void
    {
        $admin = $this->adminUser();
        $this->seedCoreEmployees();

        EmployeeTraining::create([
            'employee_nik' => '83090001',
            'employee_name' => 'BUDI MOBILE',
            'station' => 'CGK',
            'job_title' => 'Cabin Mechanic',
            'company' => 'BAT',
            'category' => 'Mandatory Training',
            'course_name' => 'HUMAN FACTOR',
            'course_date' => today()->subYear()->toDateString(),
            'expiry_date' => today()->addDays(45)->toDateString(),
            'status' => 'expiring_soon',
        ]);

        Livewire::actingAs($admin)
            ->test(Training::class)
            ->assertSeeHtml('mcard-search-row')
            ->assertSeeHtml('mcard-sheet')
            ->call('setTab', 'matrix')
            ->assertSeeHtml('mcard-desktop-table')
            ->assertSeeHtml('mcard-mobile-list')
            ->assertSee('BUDI MOBILE')
            ->call('setViewMode', 'all_records')
            ->assertSeeHtml('aria-label="Kartu data kualifikasi training"')
            ->assertSee('HUMAN FACTOR')
            ->call('setTab', 'pivot')
            ->assertSeeHtml('aria-label="Kartu pivot kualifikasi per station"')
            ->call('setTab', 'dashboard')
            ->assertSeeHtml('aria-label="Kartu jadwal training hari ini"');
    }

    public function test_airport_pass_and_id_cards_render_mobile_cards_and_bottom_sheet(): void
    {
        $admin = $this->adminUser();
        $this->seedCoreEmployees();

        Livewire::actingAs($admin)
            ->test(DocumentsIndex::class)
            ->assertSeeHtml('mcard-search-row')
            ->assertSeeHtml('mcard-sheet')
            ->assertSeeHtml('mcard-desktop-table')
            ->assertSeeHtml('mcard-mobile-list')
            ->call('setTab', 'id_card')
            ->assertSee('BUDI MOBILE')
            ->assertSee('IDC-9001')
            ->call('setTab', 'passport')
            ->assertSee('PAS-9001');
    }

    public function test_attendance_renders_mobile_cards_across_all_tabs(): void
    {
        $admin = $this->adminUser();
        $this->seedCoreEmployees();

        ShiftCode::firstOrCreate(['code' => 'P40'], ['shift' => 'PAGI', 'time_range' => '08:00-17:00', 'label' => 'PAGI']);

        RosterEntry::create([
            'work_date' => today()->toDateString(),
            'station' => 'CGK',
            'employee_id' => '83090001',
            'employee_name' => 'BUDI MOBILE',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        AttendanceRecord::create([
            'employee_nik' => '83090001',
            'station' => 'CGK',
            'work_date' => today()->toDateString(),
            'status_code' => 'S',
            'status_group' => 'sakit',
            'notes' => 'Demam',
        ]);

        Employee::create([
            'nik' => '83090099',
            'name' => 'ZACK RESIGN',
            'station' => 'CGK',
            'status' => 'Resign',
            'resign_date' => today()->toDateString(),
            'resign_reason' => 'Pindah domisili',
            'contract_type' => 'PKWTT',
        ]);

        Livewire::actingAs($admin)
            ->test(AttendanceIndex::class)
            ->set('date', today()->toDateString())
            ->assertSeeHtml('mcard-search-row mcard-bar-standalone')
            ->assertSeeHtml('mcard-sheet')
            ->assertSeeHtml('mcard-desktop-table')
            ->assertSeeHtml('mcard-mobile-list')
            ->call('setTab', 'summary')
            ->assertSeeHtml('aria-label="Kartu summary station"')
            ->call('setTab', 'sakit')
            ->assertSeeHtml('aria-label="Kartu daftar karyawan sakit"')
            ->assertSee('BUDI MOBILE')
            ->call('setTab', 'cuti')
            ->call('setTab', 'alpa')
            ->call('setTab', 'resign')
            ->assertSeeHtml('aria-label="Kartu daftar karyawan resign"')
            ->assertSee('ZACK RESIGN');
    }

    public function test_workforce_spd_assessment_and_registry_render_mobile_cards(): void
    {
        $admin = $this->adminUser();
        $division = $this->seedCoreEmployees();

        $employee = Employee::where('nik', '83090001')->firstOrFail();

        RosterScheduleRequest::create([
            'request_no' => 'SPD-2026-0001',
            'employee_id' => $employee->id,
            'employee_nik' => $employee->nik,
            'employee_name' => $employee->name,
            'station' => 'CGK',
            'module_type' => RosterScheduleRequest::MODULE_SPD,
            'target_code' => 'SPD',
            'title' => 'Support Line Maintenance SUB',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(2)->toDateString(),
            'status' => RosterScheduleRequest::STATUS_PENDING,
            'requested_by' => $admin->id,
        ]);

        RegistryRecord::create([
            'module' => 'form',
            'division_id' => $division->id,
            'title' => 'BUDI MOBILE',
            'data' => [
                'employee' => 'BUDI MOBILE',
                'form_type' => 'Cuti',
                'station' => 'CGK',
            ],
        ]);

        Livewire::actingAs($admin)
            ->test(WorkforceDashboard::class)
            ->assertSeeHtml('mcard-desktop-table')
            ->assertSeeHtml('mcard-mobile-list')
            ->assertSee('BUDI MOBILE');

        Livewire::actingAs($admin)
            ->test(SpdIndex::class)
            ->call('setTab', 'requests')
            ->assertSeeHtml('mcard-search-row')
            ->assertSeeHtml('mcard-sheet')
            ->assertSeeHtml('mcard-mobile-list')
            ->assertSee('Support Line Maintenance SUB');

        Livewire::actingAs($admin)
            ->test(AssessmentIndex::class)
            ->call('setTab', 'scores')
            ->assertSeeHtml('mcard-search-row')
            ->assertSeeHtml('mcard-sheet')
            ->assertSeeHtml('mcard-mobile-list');

        Livewire::actingAs($admin)
            ->test(RegistryIndex::class, ['module' => 'form'])
            ->assertSeeHtml('mcard-search-row')
            ->assertSeeHtml('mcard-sheet')
            ->assertSeeHtml('mcard-mobile-list')
            ->assertSee('BUDI MOBILE');
    }
}
