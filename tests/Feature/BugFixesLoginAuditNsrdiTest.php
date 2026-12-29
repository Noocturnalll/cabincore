<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\AuditTrail\Index as AuditTrailPage;
use App\Livewire\Auth\Login as LoginPage;
use App\Livewire\Modules\NsrdiLog\Index as NsrdiPage;
use App\Models\AuditLog;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Services\Dja\DailyReportArchiver;
use App\Services\Dja\DjaPersister;
use App\Services\Dja\DjaWorkbookImporter;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class BugFixesLoginAuditNsrdiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_login_page_protects_mobile_portrait_layout_from_virtual_keyboard_reflow(): void
    {
        $response = $this->get(route('login'))->assertOk();

        $response->assertSee('interactive-widget=resizes-visual', false);
        $response->assertSee('@media (min-width: 560px) and (max-width: 859px) and (max-height: 560px) and (orientation: landscape)', false);
        $response->assertDontSee('@media (max-height: 560px) and (max-width: 859px)', false);
        $response->assertSee('min-height: 100svh;', false);
    }

    public function test_audit_trail_formats_descriptions_cleanly_without_raw_syntax_and_shows_ledger_status(): void
    {
        $admin = $this->admin();

        // Simulate legacy broken syntax row already stored in DB (immutable)
        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'Ubah User',
            'description' => 'User 212223 (#21) (password diubah; is_default_password: 1 -> )',
            'ip_address' => '127.0.0.1',
        ]);

        // Simulate new Observer update on User toggling boolean is_default_password
        $this->actingAs($admin);
        $target = User::factory()->create(['status' => 'active', 'is_default_password' => true]);
        $target->update(['is_default_password' => false]);

        $latest = AuditLog::latest('id')->firstOrFail();
        $this->assertStringContainsString('Password Default: Ya → Tidak', (string) $latest->description);
        $this->assertStringNotContainsString('is_default_password', (string) $latest->description);
        $this->assertStringNotContainsString('->', (string) $latest->description);

        // Verify Audit Trail page renders cleanly with ledger integrity banner and formatted legacy row
        $component = Livewire::actingAs($admin)->test(AuditTrailPage::class);
        $html = $component->html();

        $this->assertStringContainsString('Integritas Ledger Terverifikasi', $html);
        $this->assertStringContainsString('Password Default: Ya → Tidak', $html);
        $this->assertStringNotContainsString('is_default_password: 1 -&gt;', $html);
        $this->assertStringNotContainsString('<code>GENESIS</code>', $html);
        $this->assertTrue(AuditLog::verifyChain()['valid']);

        // Bracketed normal tags stay intact while JSON arrays/objects are cleaned
        $jsonLog = AuditLog::create([
            'user_id' => $target->id,
            'action' => 'Ubah Master',
            'description' => '[CBM] Station diubah: ["CGK","SUB"]',
            'ip_address' => '127.0.0.1',
        ]);
        $this->assertSame('[CBM] Station diubah: CGK, SUB', $jsonLog->formattedDescription());

        // Soft-deleted actor still resolves on AuditLog::user()
        $targetName = $target->name;
        $target->delete();
        $this->assertSame($targetName, $jsonLog->fresh()->user?->name);
    }

    public function test_nsrdi_imported_from_dja_with_closed_or_reason_is_archived_and_not_stuck_in_carry_over(): void
    {
        Carbon::setTestNow('2026-12-16 10:00:00'); // activeDate = 2026-12-15

        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('DJA NSRD');
        $sheet->fromArray([
            ['REFRESH DATE', 'WG', 'AC REG', 'NSRDI', 'FINDING DESCRIPTION', 'CATEGORY', 'REPORT DATE', 'DUE DATE', 'PART NUMBER', 'PART DESCRIPTION', 'DEFER', 'AOC', 'TYPE', 'PLAN STA', 'PLAN DATE', 'REMARKS', 'STATUS', 'CLOSE DATE', 'ACT STA', 'REASON OPEN', 'CODE OPEN'],
            // Past cutoff + Closed -> must archive immediately, NOT stuck
            ['2026-12-14', 'WG 10', 'PK-LKA', 'NSRDI-PAST-CL', 'SEAT COVER TORN', 'CBM', '2026-12-10', '2026-12-20', '', '', '', 'LNI', 'B738', 'CGK', '2026-12-14', '', 'CLOSED', '2026-12-14', 'CGK', '', ''],
            // Past cutoff + Open with code & reason -> must archive immediately, NOT stuck
            ['2026-12-14', 'WG 10', 'PK-LKB', 'NSRDI-PAST-RS', 'TRAY TABLE BROKEN', 'CBM', '2026-12-10', '2026-12-20', '', '', '', 'LNI', 'B738', 'CGK', '2026-12-14', '', 'OPEN', '', 'CGK', 'WAITING MATERIAL', 'NS'],
            // Past cutoff + Open with inline "NS - ..." reason -> code extracted, must archive immediately
            ['2026-12-14', 'WG 10', 'PK-LKC', 'NSRDI-PAST-INLINE', 'ARMREST LOOSE', 'CBM', '2026-12-10', '2026-12-20', '', '', '', 'LNI', 'B738', 'CGK', '2026-12-14', '', 'OPEN', '', 'CGK', 'NS - NO SPARE IN STORE', ''],
            // Past cutoff + Open WITHOUT code or reason -> genuinely held
            ['2026-12-14', 'WG 10', 'PK-LKD', 'NSRDI-PAST-EMPTY', 'CARPET STAINED', 'CBM', '2026-12-10', '2026-12-20', '', '', '', 'LNI', 'B738', 'CGK', '2026-12-14', '', 'OPEN', '', 'CGK', '', ''],
        ], null, 'A1');

        $tmp = tempnam(sys_get_temp_dir(), 'dja_nsrdi_stuck_').'.xlsx';
        (new Xlsx($book))->save($tmp);

        try {
            app(DjaWorkbookImporter::class)->import($tmp, 'R01 DJA 14 DESEMBER 2026.xlsx', 'xlsx');
        } finally {
            @unlink($tmp);
        }

        $closed = NsrdiLog::where('nsrdi_number', 'NSRDI-PAST-CL')->firstOrFail();
        $reasoned = NsrdiLog::where('nsrdi_number', 'NSRDI-PAST-RS')->firstOrFail();
        $inline = NsrdiLog::where('nsrdi_number', 'NSRDI-PAST-INLINE')->firstOrFail();
        $empty = NsrdiLog::where('nsrdi_number', 'NSRDI-PAST-EMPTY')->firstOrFail();

        $this->assertSame('Closed', $closed->status);
        $this->assertTrue((bool) $closed->is_submitted, 'Closed DJA NSRDI past cutoff must be archived automatically');

        $this->assertSame('NS', $reasoned->code_open);
        $this->assertSame('WAITING MATERIAL', $reasoned->reason_open);
        $this->assertTrue((bool) $reasoned->is_submitted, 'Open DJA NSRDI with code + reason past cutoff must be archived automatically');

        $this->assertSame('NS', $inline->code_open);
        $this->assertSame('NO SPARE IN STORE', $inline->reason_open);
        $this->assertTrue((bool) $inline->is_submitted, 'Open DJA NSRDI with inline code prefix must be archived automatically');

        $this->assertFalse((bool) $empty->is_submitted, 'Open DJA NSRDI with empty reason remains held');
        $this->assertSame(1, app(DailyReportArchiver::class)->held()['nsrdi']);

        $page = Livewire::actingAs($this->admin())->test(NsrdiPage::class);
        $this->assertSame(1, $page->viewData('carryOver'));
        $shownDocs = collect($page->viewData('logs')->items())->pluck('nsrdi_number')->all();
        $this->assertSame(['NSRDI-PAST-EMPTY'], $shownDocs);
    }

    public function test_active_day_nsrdi_with_complete_reason_does_not_show_pending_reason_badge(): void
    {
        Carbon::setTestNow('2026-12-16 10:00:00');
        $activeDay = DjaPersister::activeDate();

        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('DJA NSRD');
        $sheet->fromArray([
            ['REFRESH DATE', 'WG', 'AC REG', 'NSRDI', 'FINDING DESCRIPTION', 'CATEGORY', 'REPORT DATE', 'PLAN STA', 'PLAN DATE', 'STATUS', 'REASON OPEN', 'CODE OPEN'],
            [$activeDay, 'WG 10', 'PK-TODAY', 'NSRDI-TODAY-RS', 'SIDEWALL PANEL SCRATCH', 'CBM', $activeDay, 'CGK', $activeDay, 'OPEN', 'NO STOCK AT CGK', 'NS'],
        ], null, 'A1');

        $tmp = tempnam(sys_get_temp_dir(), 'dja_nsrdi_today_').'.xlsx';
        (new Xlsx($book))->save($tmp);

        try {
            app(DjaWorkbookImporter::class)->import($tmp, 'R01 DJA 15 DESEMBER 2026.xlsx', 'xlsx');
        } finally {
            @unlink($tmp);
        }

        $page = Livewire::actingAs($this->admin())->test(NsrdiPage::class);
        $html = $page->html();

        $this->assertStringContainsString('NSRDI-TODAY-RS', $html);
        $this->assertStringContainsString('Reason Filled', $html);
        $this->assertStringNotContainsString('Pending Reason', $html);
    }

    public function test_login_page_fixes_theme_morph_and_renders_dashboard_launch_transition(): void
    {
        $response = $this->get(route('login'))->assertOk();

        $response->assertSee('meta name="csrf-token"', false);
        $response->assertSee('cl-light', false);
        $response->assertSee('html.cl-light .cl', false);
        $response->assertSee('id="clLaunch"', false);
        $response->assertSee('cbm-login-launch', false);
        $response->assertSee('interceptRequest', false);
        $response->assertDontSee('cl-form-skel', false);

        Livewire::test(LoginPage::class)
            ->set('nik', '')
            ->set('password', '')
            ->call('login')
            ->assertHasErrors(['nik', 'password'])
            ->assertSee('ID Karyawan wajib diisi.')
            ->assertSee('Password wajib diisi.');

        $user = User::factory()->create(['status' => 'active']);
        Livewire::test(LoginPage::class)
            ->set('nik', $user->nik)
            ->set('password', 'wrong-secret')
            ->call('login')
            ->assertHasErrors(['nik'])
            ->assertSee('Caps Lock');
    }
}
