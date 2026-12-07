<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Auth\Login;
use App\Livewire\DashboardHub;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\Division;
use App\Models\User;
use Database\Seeders\InitialUsersSeeder;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class InitialUsersAndHubTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_all_production_accounts_with_default_password_and_forced_reset(): void
    {
        $this->seed(InitialUsersSeeder::class);

        $coreNiks = ['000000', '83119910', '83099398', '145340', '83040043', '53030503', '83075251', '221927', '212223'];
        $unassignedNiks = [
            '240862', '240863', '241551', '241560', '83086608', '83102208', '152475', '135040', '83063945', '83075406', '145323',
            '142262', '83102209', '83130108', '83102747', '53020311', '241925', '240740', '240879', '241924', '53041523', '241923', '241926', '83075849',
        ];

        $this->assertSame(9, User::whereIn('nik', $coreNiks)->count());
        $this->assertSame(24, User::whereIn('nik', $unassignedNiks)->count());

        $joko = User::where('nik', '142262')->firstOrFail();
        $haris = User::where('nik', '83119910')->firstOrFail();
        $this->assertSame($haris->id, $joko->supervisor_id);

        $andi = User::where('nik', '83102209')->firstOrFail();
        $rokib = User::where('nik', '83040043')->firstOrFail();
        $this->assertSame($rokib->id, $andi->supervisor_id);

        $bambang = User::where('nik', '53020311')->firstOrFail();
        $numan = User::where('nik', '53030503')->firstOrFail();
        $this->assertSame($numan->id, $bambang->supervisor_id);

        $dody = User::where('nik', '53041523')->firstOrFail();
        $this->assertSame($bambang->id, $dody->supervisor_id);

        $jihan = User::where('nik', '241924')->firstOrFail();
        $this->assertSame($bambang->id, $jihan->supervisor_id);

        $this->assertFalse(Division::where('name', 'IT')->exists());
        $this->assertNull(User::where('nik', '000000')->value('division_id'));

        $owner = User::where('nik', '212223')->firstOrFail();
        $this->assertTrue($owner->hasRole(RoleHelper::SUPER_ADMIN));
        $this->assertNotSame(User::where('nik', '221927')->value('id'), $owner->id, 'the COD account and the Super Admin account are two different logins');

        $cod = User::where('nik', '221927')->firstOrFail();
        $this->assertTrue($cod->hasRole(RoleHelper::COD));
        $this->assertTrue(Hash::check('Password123', $cod->password));
        $this->assertTrue((bool) $cod->is_default_password);

        // Verify NIK 221927 can authenticate cleanly through the Login Livewire component
        Livewire::test(Login::class)
            ->set('nik', '221927')
            ->set('password', 'Password123')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($cod);

        $ahmad = User::where('nik', '83099398')->firstOrFail();
        $this->assertTrue($ahmad->hasRole(RoleHelper::PIC_SUPPORTING) && $ahmad->hasRole(RoleHelper::COD));
        $this->assertTrue(User::where('nik', '53030503')->firstOrFail()->hasRole(RoleHelper::MANAGER));

        // Newly registered staff accounts start without roles so Super Admin can configure them
        foreach ($unassignedNiks as $nik) {
            $staff = User::where('nik', $nik)->firstOrFail();
            $this->assertCount(0, $staff->roles, "User {$nik} should start without roles");
            $this->assertTrue(Hash::check('Password123', $staff->password));
            $this->assertTrue((bool) $staff->is_default_password);
        }

        // first login goes to the change-password form
        $this->actingAs($cod)->get('/dashboard')->assertRedirect(route('force-password-reset'));
    }

    public function test_running_the_seeder_again_does_not_reset_passwords_or_manual_roles(): void
    {
        $this->seed(InitialUsersSeeder::class);
        $user = User::where('nik', '145340')->firstOrFail();
        $user->update(['password' => Hash::make('my-own-secret-1'), 'is_default_password' => false]);

        $staff = User::where('nik', '145323')->firstOrFail();
        $staff->assignRole(RoleHelper::COD);

        $this->seed(InitialUsersSeeder::class);

        $user->refresh();
        $staff->refresh();
        $this->assertTrue(Hash::check('my-own-secret-1', $user->password));
        $this->assertFalse((bool) $user->is_default_password);
        $this->assertTrue($staff->hasRole(RoleHelper::COD), 'manually assigned role on unassigned staff must be preserved');
        $this->assertSame(33, User::where('email', 'like', '%@bat.local')->count());
    }

    public function test_the_default_password_for_new_users_is_the_agreed_one(): void
    {
        $this->assertSame('Password123', UsersIndex::DEFAULT_PASSWORD);
    }

    public function test_one_dashboard_with_kpi_and_operational_tabs(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $manager = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $manager->assignRole(RoleHelper::MANAGER);

        // Overview & Dashboard dipisah menjadi halaman tersendiri
        $this->actingAs($manager)->get('/overview')->assertOk()->assertSee('Overview')->assertSee('Action Points');
        $this->actingAs($manager)->get('/dashboard')->assertOk()->assertSee('Operations')->assertSee('KPI Summary')->assertSee('KPI Scorecard')->assertSee('Monthly Report');

        Livewire::actingAs($manager)->test(DashboardHub::class)->assertSet('tab', 'ops')
            ->call('setTab', 'kpi')->assertSet('tab', 'kpi')
            ->call('setTab', 'scorecard')->assertSet('tab', 'scorecard')
            ->call('setTab', 'monthly')->assertSet('tab', 'monthly')
            ->call('setTab', 'nonsense')->assertSet('tab', 'ops');
    }

    public function test_a_user_without_kpi_access_only_gets_the_operational_view(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $plain = User::factory()->create(['is_default_password' => false, 'status' => 'active']);

        Livewire::actingAs($plain)->test(DashboardHub::class)->assertSet('tab', 'ops')
            ->call('setTab', 'kpi')->assertSet('tab', 'ops')->assertDontSee('KPI Summary');
    }
}
