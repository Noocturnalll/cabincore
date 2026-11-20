<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Hr\Employees;
use App\Models\Division;
use App\Models\Employee;
use App\Models\RegistryRecord;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Services\Kpi\AttentionList;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmployeeDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private function employee(string $nik, array $attrs = []): Employee
    {
        return Employee::create(['nik' => $nik, 'name' => "Nama {$nik}", 'status' => 'Aktif', 'contract_type' => 'PKWT', 'station' => 'CGK'] + $attrs);
    }

    public function test_id_card_expiry_has_its_own_status_like_the_passport(): void
    {
        $soon = $this->employee('1', ['id_card_expiry' => today()->addDays(20)->toDateString()]);
        $past = $this->employee('2', ['id_card_expiry' => today()->subDay()->toDateString()]);
        $none = $this->employee('3');

        $this->assertSame('red', $soon->idCardStatus());
        $this->assertSame('expired', $past->idCardStatus());
        $this->assertSame('none', $none->idCardStatus());
    }

    public function test_hr_enters_the_id_card_on_the_employee_database(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $hr = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $hr->assignRole(RoleHelper::SUPER_ADMIN);
        $division = Division::firstOrCreate(['name' => 'Cabin'], ['status' => 'Aktif']);
        $e = $this->employee('83102749', ['contract_end' => today()->addYear()->toDateString(), 'division_id' => $division->id]);

        Livewire::actingAs($hr)->test(Employees::class)
            ->call('edit', $e->id)
            ->set('id_card_no', 'IDC-001')
            ->set('id_card_expiry', today()->addDays(40)->toDateString())
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('ID CARD')->assertSee('IDC-001');

        $this->assertSame('IDC-001', $e->fresh()->id_card_no);
    }

    public function test_airport_pass_page_shows_contract_passport_and_id_card_through_the_id(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);
        $this->employee('83102749', ['contract_end' => '2026-12-31', 'passport_expiry' => '2027-03-01', 'id_card_expiry' => '2026-11-30']);
        RegistryRecord::create(['module' => 'pas', 'title' => 'Nama 83102749', 'due_date' => '2026-12-23', 'data' => ['holder' => 'Nama 83102749', 'nik' => '83102749', 'airport' => 'CGK', 'valid_until' => '2026-12-23']]);

        $this->actingAs($user)->get(route('registry.index', ['module' => 'pas']))
            ->assertOk()
            ->assertSee('CONTRACT END')->assertSee('PASSPORT EXPIRY')->assertSee('ID CARD EXPIRY')
            ->assertSee('31 Dec 2026')->assertSee('01 Mar 2027')->assertSee('30 Nov 2026');
    }

    public function test_hr_gets_one_reminder_a_day_on_the_step_days(): void
    {
        Notification::fake();
        $hr = User::factory()->create(['status' => 'active']);
        $hr->assignRole(Role::findOrCreate(RoleHelper::ADMIN_HC));

        $this->employee('10', ['id_card_expiry' => today()->addDays(30)->toDateString()]);
        $this->employee('11', ['contract_end' => today()->addDays(14)->toDateString()]);
        $this->employee('12', ['passport_expiry' => today()->addDays(90)->toDateString()]);
        $this->employee('13', ['id_card_expiry' => today()->addDays(45)->toDateString()]);   // not a step day
        RegistryRecord::create(['module' => 'pas', 'title' => 'PAS', 'due_date' => today()->addDays(7)->toDateString(), 'data' => ['holder' => 'Pemegang PAS', 'nik' => '20']]);

        $this->artisan('hr:notify-expiring')->assertSuccessful();

        Notification::assertSentTo($hr, SystemNotification::class, function ($n) use ($hr) {
            $text = json_encode($n->toArray($hr));

            return str_contains($text, 'ID Card 30 hari lagi') && str_contains($text, 'Kontrak 14 hari lagi')
                && str_contains($text, 'Paspor 90 hari lagi') && str_contains($text, 'PAS Bandara 7 hari lagi')
                && ! str_contains($text, 'Nama 13');
        });

        $this->artisan('hr:notify-expiring')->assertSuccessful();
        Notification::assertSentToTimes($hr, SystemNotification::class, 1);
    }

    public function test_dashboard_lists_expiring_documents(): void
    {
        $this->employee('30', ['id_card_expiry' => today()->addDays(10)->toDateString()]);
        $this->employee('31', ['contract_end' => today()->subDays(2)->toDateString()]);
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole(Role::findOrCreate(RoleHelper::SUPER_ADMIN));

        $labels = collect(app(AttentionList::class)->build($user, null))->pluck('count', 'label');

        $this->assertSame(1, $labels['ID Card mendekati habis'] ?? null);
        $this->assertSame(1, $labels['Kontrak PKWT sudah habis'] ?? null);
    }
}
