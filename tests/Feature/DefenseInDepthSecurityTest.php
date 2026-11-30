<?php

namespace Tests\Feature;

use App\Exports\Support\FormulaSafeValueBinder;
use App\Helpers\RoleHelper;
use App\Livewire\Auth\ForcePasswordReset;
use App\Livewire\Master\PptThemes;
use App\Livewire\Master\RoleTiers;
use App\Livewire\Modules\CmlLog\Index as CmlIndex;
use App\Livewire\Profile\Index as ProfileIndex;
use App\Livewire\Roles\Index as RolesIndex;
use App\Livewire\Sync\Log as SyncLog;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\AcscInspection;
use App\Models\CmlLog;
use App\Models\Employee;
use App\Models\RoleTier;
use App\Models\RosterScheduleRequest;
use App\Models\SelfAudit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DefenseInDepthSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $roleName, array $permissions = [], array $attrs = []): User
    {
        $role = Role::findOrCreate($roleName, 'web');
        foreach ($permissions as $perm) {
            Permission::findOrCreate($perm, 'web');
        }
        if ($permissions !== []) {
            $role->givePermissionTo($permissions);
        }

        $user = User::factory()->create(array_merge([
            'status' => 'active',
            'is_default_password' => false,
        ], $attrs));
        $user->assignRole($role);

        return $user;
    }

    public function test_public_debug_script_and_unauthenticated_docs_are_removed(): void
    {
        $this->assertFileDoesNotExist(public_path('upinfo.php'));
        $this->assertDirectoryDoesNotExist(public_path('docs'));
    }

    public function test_security_headers_and_no_store_cache_control_are_applied(): void
    {
        $loginRes = $this->get('/login');
        $loginRes->assertOk();
        $loginRes->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $loginRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $loginRes->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $loginRes->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $loginRes->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
        $loginRes->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
        $this->assertNotEmpty($loginRes->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $loginRes->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("object-src 'none'", (string) $loginRes->headers->get('Content-Security-Policy'));

        $user = $this->makeUser(RoleHelper::SUPER_ADMIN);
        $authRes = $this->actingAs($user)->get('/profile');
        $authRes->assertOk();
        $cacheControl = strtolower((string) $authRes->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $cacheControl);
    }

    public function test_view_only_rbac_tier_is_globally_blocked_from_livewire_write_actions(): void
    {
        $role = Role::findOrCreate('Observer View Only', 'web');
        $perm = Permission::findOrCreate('menu.production', 'web');
        $role->givePermissionTo($perm);

        RoleTier::create([
            'role_id' => $role->id,
            'tier_level' => 1,
            'tier_name' => 'Observer',
            'is_view_only' => true,
            'sta_scope_mode' => RoleTier::SCOPE_ASSIGNED_STA,
            'is_active' => true,
        ]);

        $viewer = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
            'station' => 'CGK',
        ]);
        $viewer->assignRole($role);

        $cml = CmlLog::create([
            'cml_number' => 'CML-SEC-001',
            'aircraft_registration' => 'PK-LUV',
            'description' => 'Seat pocket loose',
            'status' => 'Open',
            'act_station' => 'CGK',
        ]);

        // Reading / filtering works
        Livewire::actingAs($viewer)
            ->test(CmlIndex::class)
            ->call('resetFilters')
            ->assertOk();

        // Any mutating action (delete) is blocked globally by LivewireSecurityGuard
        Livewire::actingAs($viewer)
            ->test(CmlIndex::class)
            ->call('delete', $cml->id)
            ->assertForbidden();

        $this->assertDatabaseHas('cml_logs', ['id' => $cml->id]);
    }

    public function test_cross_station_idor_is_blocked_on_spd_acsc_and_self_audit_pdfs(): void
    {
        $korhub2 = $this->makeUser(RoleHelper::KORHUB_2, [
            'menu.production',
            'workforce.request',
        ], ['station' => null, 'nik' => 'KH2-001']);

        // SPD slip belongs to SUB (KORHUB 1), not KORHUB 2 (CGK/BTH/KNO/etc.)
        $spd = RosterScheduleRequest::create([
            'request_no' => 'SPD-SEC-001',
            'module_type' => RosterScheduleRequest::MODULE_SPD,
            'target_code' => 'SPD',
            'title' => 'Dinas Luar SUB',
            'employee_nik' => 'EMP-OTHER-99',
            'employee_name' => 'Teknisi Surabaya',
            'station' => 'SUB',
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-12',
            'status' => 'approved',
        ]);

        $this->actingAs($korhub2)
            ->get(route('modules.spd.slip', $spd))
            ->assertForbidden();

        // ACSC inspection belongs to SUB
        $acsc = AcscInspection::create([
            'date' => '2026-11-10',
            'ac_reg' => 'PK-LUV',
            'sta_sector' => 'SUB',
            'score_total' => 92.5,
            'grade' => 'A',
        ]);

        $this->actingAs($korhub2)
            ->get(route('modules.inspection.acsc.pdf', $acsc->id))
            ->assertForbidden();

        // Self Audit belongs to SUB
        $audit = SelfAudit::create([
            'no_rec' => 'SA-SUB-01',
            'plan_date' => '2026-11-10',
            'ac_reg' => 'PK-LUV',
            'station' => 'SUB',
            'status' => 'Open',
        ]);

        $this->actingAs($korhub2)
            ->get(route('modules.inspection.self-audit.pdf', $audit->id))
            ->assertForbidden();
    }

    public function test_unauthorized_users_cannot_access_admin_components_or_dashboard_exports(): void
    {
        $basic = $this->makeUser('Basic Staff', ['profile.view'], ['station' => 'CGK']);

        $this->actingAs($basic)->get(route('dashboard.export.pdf'))->assertForbidden();
        $this->actingAs($basic)->get(route('dashboard.export.pptx'))->assertForbidden();
        $this->actingAs($basic)->get(route('master.rbac-tiers'))->assertForbidden();
        $this->actingAs($basic)->get(route('master.ppt-themes'))->assertForbidden();

        Livewire::actingAs($basic)->test(RoleTiers::class)->assertForbidden();
        Livewire::actingAs($basic)->test(PptThemes::class)->assertForbidden();
        Livewire::actingAs($basic)->test(RolesIndex::class)->assertForbidden();
        Livewire::actingAs($basic)->test(SyncLog::class)->assertForbidden();
    }

    public function test_profile_does_not_leak_unbounded_employees_to_non_hr_stationless_user(): void
    {
        Employee::create(['nik' => 'EMP-PRIV-1', 'name' => 'Rahasia Karyawan', 'station' => 'CGK', 'status' => 'Aktif']);

        $user = $this->makeUser('Stationless Basic', ['profile.view'], ['station' => null]);

        Livewire::actingAs($user)
            ->test(ProfileIndex::class)
            ->assertDontSee('Rahasia Karyawan');
    }

    public function test_force_password_reset_does_not_leak_default_password_and_enforces_strength(): void
    {
        $user = User::factory()->create([
            'status' => 'active',
            'is_default_password' => true,
        ]);

        Livewire::actingAs($user)
            ->test(ForcePasswordReset::class)
            ->set('password', UsersIndex::DEFAULT_PASSWORD)
            ->set('password_confirmation', UsersIndex::DEFAULT_PASSWORD)
            ->call('updatePassword')
            ->assertHasErrors('password')
            ->assertDontSee('('.UsersIndex::DEFAULT_PASSWORD.')');

        Livewire::actingAs($user)
            ->test(ForcePasswordReset::class)
            ->set('password', 'onlyletters')
            ->set('password_confirmation', 'onlyletters')
            ->call('updatePassword')
            ->assertHasErrors('password');
    }

    public function test_deactivating_or_resetting_user_revokes_active_database_sessions(): void
    {
        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN);
        $target = $this->makeUser(RoleHelper::MANAGER);

        DB::table('sessions')->insert([
            'id' => 'active-session-token-123',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('{}'),
            'last_activity' => time(),
        ]);

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('resetPassword', $target->id);

        $this->assertDatabaseMissing('sessions', ['id' => 'active-session-token-123']);
    }

    public function test_telegram_webhook_blocks_unauthorized_chat_ids(): void
    {
        Http::fake();
        config([
            'services.telegram.webhook_secret' => 'tg-secret',
            'services.telegram.bot_token' => 'fake-bot-token',
            'services.telegram.allowed_chat_ids' => '111222333',
        ]);

        $this->postJson('/api/telegram/webhook', [
            'message' => ['chat' => ['id' => 999888777], 'text' => '/nsrdi'],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret'])->assertOk();

        Http::assertNothingSent();
    }

    public function test_formula_safe_value_binder_neutralizes_spreadsheet_injection(): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $binder = new FormulaSafeValueBinder;

        $binder->bindValue($sheet->getCell('A1'), '=CMD|\' /C calc\'!A0');
        $binder->bindValue($sheet->getCell('A2'), '+1+1');
        $binder->bindValue($sheet->getCell('A3'), '@SUM(1+1)');
        $binder->bindValue($sheet->getCell('A4'), '-15');
        $binder->bindValue($sheet->getCell('A5'), 'Normal Cabin Remark');

        $this->assertSame("'=CMD|' /C calc'!A0", $sheet->getCell('A1')->getValue());
        $this->assertSame("'+1+1", $sheet->getCell('A2')->getValue());
        $this->assertSame("'@SUM(1+1)", $sheet->getCell('A3')->getValue());
        $this->assertEquals(-15, $sheet->getCell('A4')->getValue());
        $this->assertSame('Normal Cabin Remark', $sheet->getCell('A5')->getValue());
    }
}
