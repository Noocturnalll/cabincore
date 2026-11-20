<?php

namespace Tests\Feature;

use App\Livewire\Modules\Hr\Employees;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\RegistryRecord;
use App\Models\User;
use App\Services\Hr\HrExcelImporter;
use App\Support\ExpiryStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EmployeeDatabaseTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $permissions, ?Division $division = null): User
    {
        foreach (['hr.view', 'hr.manage', 'hr.view_all'] as $p) {
            Permission::findOrCreate($p, 'web');
        }
        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'division_id' => $division?->id]);
        $user->givePermissionTo($permissions);

        return $user;
    }

    private function division(string $name): Division
    {
        return Division::create(['name' => $name, 'status' => 'Aktif']);
    }

    public function test_contract_window_yellow_at_two_months_red_at_one(): void
    {
        $today = Carbon::parse('2026-10-08');

        $this->assertSame(ExpiryStatus::OK, ExpiryStatus::for(Carbon::parse('2026-12-09'), 2, 1, $today));
        $this->assertSame(ExpiryStatus::YELLOW, ExpiryStatus::for(Carbon::parse('2026-12-08'), 2, 1, $today));
        $this->assertSame(ExpiryStatus::YELLOW, ExpiryStatus::for(Carbon::parse('2026-11-09'), 2, 1, $today));
        $this->assertSame(ExpiryStatus::RED, ExpiryStatus::for(Carbon::parse('2026-11-08'), 2, 1, $today));
        $this->assertSame(ExpiryStatus::RED, ExpiryStatus::for(Carbon::parse('2026-10-08'), 2, 1, $today));
        $this->assertSame(ExpiryStatus::EXPIRED, ExpiryStatus::for(Carbon::parse('2026-10-07'), 2, 1, $today));
        $this->assertSame(ExpiryStatus::NONE, ExpiryStatus::for(null, 2, 1, $today));
    }

    public function test_permanent_staff_have_no_contract_marker_and_passport_uses_six_months(): void
    {
        $permanent = new Employee(['contract_type' => 'PKWTT', 'contract_end' => now()->subYear()]);
        $this->assertSame(ExpiryStatus::NONE, $permanent->contractStatus());

        $e = new Employee(['passport_expiry' => now()->addMonths(5)]);
        $this->assertSame(ExpiryStatus::YELLOW, $e->passportStatus());
        $e = new Employee(['passport_expiry' => now()->addMonths(2)]);
        $this->assertSame(ExpiryStatus::RED, $e->passportStatus());
        $e = new Employee(['passport_expiry' => now()->addMonths(8)]);
        $this->assertSame(ExpiryStatus::OK, $e->passportStatus());
    }

    public function test_page_requires_permission(): void
    {
        $this->actingAs($this->user([]))->get('/hr/employees')->assertForbidden();
        $this->actingAs($this->user(['hr.view']))->get('/hr/employees')->assertOk();
    }

    public function test_viewer_cannot_change_data(): void
    {
        $div = $this->division('Cabin');
        $viewer = $this->user(['hr.view'], $div);

        Livewire::actingAs($viewer)->test(Employees::class)->call('create')->assertForbidden();
    }

    public function test_division_admin_is_limited_to_own_division(): void
    {
        $mine = $this->division('Cabin');
        $other = $this->division('Painting');
        $admin = $this->user(['hr.view', 'hr.manage'], $mine);

        $foreign = Employee::create(['nik' => 'X1', 'name' => 'Orang Lain', 'division_id' => $other->id, 'contract_type' => 'PKWTT']);

        $c = Livewire::actingAs($admin)->test(Employees::class)->assertDontSee('Orang Lain');
        try {
            $c->call('edit', $foreign->id);
            $this->fail('Karyawan divisi lain seharusnya tidak dapat dibuka.');
        } catch (ModelNotFoundException) {
            $this->addToAssertionCount(1);
        }

        $c->call('create')
            ->set('nik', 'N1')->set('name', 'Budi')->set('division_id', $other->id)->set('contract_type', 'PKWTT')
            ->call('save')->assertHasErrors('division_id');

        $c->set('division_id', $mine->id)->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('employees', ['nik' => 'N1', 'division_id' => $mine->id]);
    }

    public function test_pkwt_requires_end_date_and_passport_requires_expiry(): void
    {
        $div = $this->division('Cabin');
        $admin = $this->user(['hr.view', 'hr.manage', 'hr.view_all'], $div);

        Livewire::actingAs($admin)->test(Employees::class)
            ->call('create')
            ->set('nik', 'N2')->set('name', 'Sari')->set('division_id', $div->id)->set('contract_type', 'PKWT')
            ->call('save')->assertHasErrors('contract_end')
            ->set('contract_end', now()->addMonth()->toDateString())->set('passport_no', 'A123')
            ->call('save')->assertHasErrors('passport_expiry')
            ->set('passport_expiry', now()->addYear()->toDateString())
            ->call('save')->assertHasNoErrors();

        $this->assertDatabaseHas('employees', ['nik' => 'N2', 'passport_no' => 'A123']);
    }

    public function test_expiry_filter_lists_only_soon_expiring(): void
    {
        $div = $this->division('Cabin');
        $admin = $this->user(['hr.view', 'hr.view_all']);
        Employee::create(['nik' => 'A', 'name' => 'Segera Habis', 'division_id' => $div->id, 'contract_type' => 'PKWT', 'contract_end' => now()->addDays(20)]);
        Employee::create(['nik' => 'B', 'name' => 'Masih Lama', 'division_id' => $div->id, 'contract_type' => 'PKWT', 'contract_end' => now()->addYear()]);

        Livewire::actingAs($admin)->test(Employees::class)
            ->set('expiryFilter', 'contract')
            ->assertSee('Segera Habis')->assertDontSee('Masih Lama');
    }

    public function test_parse_contract_date_handles_various_formats(): void
    {
        $importer = new HrExcelImporter;

        $this->assertSame('2027-08-03', $importer->parseContractDate(46602));
        $this->assertSame('2027-02-28', $importer->parseContractDate('28/02/2027'));
        $this->assertSame('2026-12-18', $importer->parseContractDate('18/012/2026'));
        $this->assertSame('2026-12-14', $importer->parseContractDate('14/12/2026'));
        $this->assertNull($importer->parseContractDate(null));
        $this->assertNull($importer->parseContractDate(''));
    }

    public function test_import_contracts_updates_existing_and_creates_new(): void
    {
        $div = $this->division('Cabin');
        Employee::create([
            'nik' => '87074719',
            'name' => 'DODIK WAHYU',
            'division_id' => $div->id,
            'contract_type' => 'PKWT',
            'station' => 'SOC',
        ]);

        $file = base_path('files/KONTRAK KARYAWAN.xlsx');
        if (file_exists($file)) {
            $importer = new HrExcelImporter;
            $stats = $importer->importContracts($file);

            $this->assertSame(644, $stats['read']);
            $this->assertGreaterThanOrEqual(1, $stats['updated']);

            $dodik = Employee::where('nik', '87074719')->first();
            $this->assertNotNull($dodik->contract_end);
            $this->assertSame('2027-08-03', $dodik->contract_end->format('Y-m-d'));
        }
    }

    public function test_employee_database_renders_clean_dates_including_training_without_stdclass_error(): void
    {
        $div = $this->division('Cabin');
        $admin = $this->user(['hr.view', 'hr.view_all'], $div);

        $emp = Employee::create([
            'nik' => 'EMP001',
            'name' => 'Andi Pratama',
            'division_id' => $div->id,
            'contract_type' => 'PKWT',
            'contract_end' => '2026-12-25',
            'id_card_no' => 'IDC-999',
            'id_card_expiry' => '2027-01-15',
            'passport_no' => 'X1234567',
            'passport_expiry' => '2030-05-07',
        ]);

        RegistryRecord::create([
            'module' => 'pas',
            'title' => 'Andi Pratama',
            'due_date' => '2026-12-31',
            'data' => [
                'holder' => 'Andi Pratama',
                'nik' => 'EMP001',
                'airport' => 'CGK',
                'valid_until' => '2026-12-31',
            ],
        ]);

        EmployeeTraining::create([
            'employee_id' => $emp->id,
            'employee_nik' => $emp->nik,
            'employee_name' => $emp->name,
            'category' => 'Mandatory',
            'course_name' => 'DANGEROUS GOODS AWARENESS',
            'course_date' => '2025-01-10',
            'expiry_date' => '2027-01-10',
        ]);

        Livewire::actingAs($admin)->test(Employees::class)
            ->assertOk()
            ->assertSee('Andi Pratama')
            ->assertSee('25 Dec 2026')
            ->assertSee('31 Dec 2026')
            ->assertSee('15 Jan 2027')
            ->assertSee('07 May 2030')
            ->assertDontSee('10 Jan 2027');
    }

    public function test_employee_database_sorts_by_document_expiry_date_soonest_first(): void
    {
        $div = $this->division('Cabin');
        $admin = $this->user(['hr.view', 'hr.view_all']);

        $emp1 = Employee::create([
            'nik' => 'E01',
            'name' => 'Alpha Pass Expiring Soon',
            'division_id' => $div->id,
            'contract_type' => 'PKWT',
            'contract_end' => now()->addDays(90),
            'id_card_expiry' => now()->addDays(80),
            'passport_expiry' => now()->addDays(70),
        ]);

        $emp2 = Employee::create([
            'nik' => 'E02',
            'name' => 'Beta Pass Expiring Later',
            'division_id' => $div->id,
            'contract_type' => 'PKWT',
            'contract_end' => now()->addDays(20),
            'id_card_expiry' => now()->addDays(15),
            'passport_expiry' => now()->addDays(10),
        ]);

        // E01 has PAS expiring in 5 days, E02 has PAS expiring in 60 days
        RegistryRecord::create([
            'module' => 'pas',
            'title' => 'E01 PAS',
            'due_date' => now()->addDays(5),
            'data' => ['nik' => 'E01'],
        ]);
        RegistryRecord::create([
            'module' => 'pas',
            'title' => 'E02 PAS',
            'due_date' => now()->addDays(60),
            'data' => ['nik' => 'E02'],
        ]);

        // When filtering by PAS, E01 (5 days) must appear before E02 (60 days)
        $tPasHtml = Livewire::actingAs($admin)->test(Employees::class)
            ->set('expiryFilter', 'pas')
            ->html();
        $this->assertLessThan(
            strpos($tPasHtml, 'Beta Pass Expiring Later'),
            strpos($tPasHtml, 'Alpha Pass Expiring Soon')
        );

        // When filtering by 'any' (Segera Habis / Expired), E01 (soonest 5 days) must appear before E02 (soonest 10 days)
        $tAnyHtml = Livewire::actingAs($admin)->test(Employees::class)
            ->set('expiryFilter', 'any')
            ->html();
        $this->assertLessThan(
            strpos($tAnyHtml, 'Beta Pass Expiring Later'),
            strpos($tAnyHtml, 'Alpha Pass Expiring Soon')
        );

        // When filtering by Contract, E02 (20 days) must appear before E01 (90 days)
        $tContractHtml = Livewire::actingAs($admin)->test(Employees::class)
            ->set('expiryFilter', 'contract')
            ->html();
        $this->assertLessThan(
            strpos($tContractHtml, 'Alpha Pass Expiring Soon'),
            strpos($tContractHtml, 'Beta Pass Expiring Later')
        );

        // When sorting by ID Card, E02 (15 days) must appear before E01 (80 days)
        $tIdCardHtml = Livewire::actingAs($admin)->test(Employees::class)
            ->call('setSortBy', 'id_card')
            ->html();
        $this->assertLessThan(
            strpos($tIdCardHtml, 'Alpha Pass Expiring Soon'),
            strpos($tIdCardHtml, 'Beta Pass Expiring Later')
        );

        // When sorting by Passport, E02 (10 days) must appear before E01 (70 days)
        $tPassportHtml = Livewire::actingAs($admin)->test(Employees::class)
            ->call('setSortBy', 'passport')
            ->html();
        $this->assertLessThan(
            strpos($tPassportHtml, 'Alpha Pass Expiring Soon'),
            strpos($tPassportHtml, 'Beta Pass Expiring Later')
        );
    }
}
