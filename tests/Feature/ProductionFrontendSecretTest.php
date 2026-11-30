<?php

namespace Tests\Feature;

use App\Exports\Support\FormulaSafeValueBinder;
use App\Exports\Templates\ProductionReportTemplateExport;
use App\Helpers\RoleHelper;
use App\Livewire\Components\WhatsAppReportModal;
use App\Livewire\Modules\AcMovement\Index as AcMovementIndex;
use App\Livewire\Modules\DailyJobAssigment\Index as DjaIndex;
use App\Livewire\Modules\DailyReport\Index as DailyReportIndex;
use App\Livewire\Modules\Painting\DailyReport as PaintingDailyReport;
use App\Models\CbmStation;
use App\Models\SyncSetting;
use App\Models\User;
use App\Services\Export\DashboardPptxService;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Mockery;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use ZipArchive;

class ProductionFrontendSecretTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserWithRole(string $roleName, array $permissions = [], array $overrides = []): User
    {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            if (! $role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }

        $user = User::factory()->create(array_merge([
            'status' => 'active',
            'is_default_password' => false,
            'station' => 'SUB',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    public function test_vite_config_htaccess_and_bootstrap_enforce_production_secret_hygiene(): void
    {
        $viteConfig = (string) file_get_contents(base_path('vite.config.js'));
        $this->assertStringContainsString("envPrefix: ['VITE_']", $viteConfig);
        $this->assertStringContainsString('sourcemap: false', $viteConfig);

        $htaccess = (string) file_get_contents(public_path('.htaccess'));
        $this->assertStringContainsString('ServerSignature Off', $htaccess);
        $this->assertStringContainsString('map|pem|key', $htaccess);
        $this->assertStringContainsString('credentials|service', $htaccess);

        $bootstrap = (string) file_get_contents(base_path('bootstrap/app.php'));
        $this->assertDoesNotMatchRegularExpression('/\benv\s*\(/', $bootstrap);
        $this->assertFileExists(config_path('trustedproxy.php'));
    }

    public function test_public_build_contains_no_sourcemaps_and_no_server_secrets(): void
    {
        $buildDir = public_path('build');
        $this->assertDirectoryExists($buildDir);

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($buildDir));
        $jsFiles = [];
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $this->assertNotSame('map', strtolower($file->getExtension()), 'Production build must not emit sourcemap files.');
            if (strtolower($file->getExtension()) === 'js') {
                $jsFiles[] = $file->getPathname();
            }
        }

        $this->assertNotEmpty($jsFiles, 'Expected compiled JS assets in public/build.');

        $forbiddenNeedles = array_values(array_filter([
            'TELEGRAM_BOT_TOKEN',
            'TELEGRAM_WEBHOOK_SECRET',
            'WHATSAPP_WEBHOOK_SECRET',
            'WHATSAPP_SERVICE_SECRET',
            'GOOGLE_DRIVE_CLIENT_SECRET',
            'GOOGLE_DRIVE_REFRESH_TOKEN',
            'MICROSOFT_CLIENT_SECRET',
            'SHEETS_SYNC_TOKEN',
            'DB_PASSWORD',
            'APP_KEY',
            'rock-cairn-508901-m1',
            (string) config('app.key'),
            (string) config('services.telegram.bot_token'),
            (string) config('services.whatsapp.service_secret'),
            (string) config('services.whatsapp.webhook_secret'),
            (string) config('services.sheets_sync.token'),
            (string) config('services.google_drive.client_secret'),
            (string) config('services.microsoft.client_secret'),
        ], static fn (string $v): bool => strlen(trim($v)) >= 6));

        foreach ($jsFiles as $path) {
            $content = (string) file_get_contents($path);
            foreach ($forbiddenNeedles as $needle) {
                $this->assertStringNotContainsString(
                    $needle,
                    $content,
                    'Sensitive token or secret name leaked into compiled frontend bundle: '.basename($path)
                );
            }
        }
    }

    public function test_daily_report_does_not_leak_env_chat_or_group_ids_and_blocks_view_only_dispatch(): void
    {
        config([
            'services.telegram.chat_id' => '-1009998887776',
            'services.telegram.bot_token' => '999999:SUPER_SECRET_BOT_TOKEN',
            'services.whatsapp.report_group' => '120363999888777@g.us',
        ]);

        $viewer = $this->makeUserWithRole('Station View Only', ['menu.production']);

        $component = Livewire::actingAs($viewer)->test(DailyReportIndex::class);
        $component->assertSet('telegramChatId', '');
        $component->assertSet('selectedWaGroups', [DailyReportIndex::DEFAULT_WA_GROUP_TOKEN]);

        $html = $component->html();
        $this->assertStringNotContainsString('-1009998887776', $html);
        $this->assertStringNotContainsString('SUPER_SECRET_BOT_TOKEN', $html);
        $this->assertStringNotContainsString('120363999888777@g.us', $html);

        $component->call('dismissAnomaly', 1)->assertForbidden();
        Livewire::actingAs($viewer)->test(DailyReportIndex::class)->call('generateCodReport')->assertForbidden();
        Livewire::actingAs($viewer)->test(DailyReportIndex::class)->call('sendCodReportToSelectedGroups')->assertForbidden();
        Livewire::actingAs($viewer)->test(DailyReportIndex::class)->call('sendCodReportViaTelegram')->assertForbidden();
    }

    public function test_whatsapp_report_modal_blocks_unauthorized_control_and_never_calls_external_qr_api(): void
    {
        $blade = (string) file_get_contents(resource_path('views/livewire/components/whats-app-report-modal.blade.php'));
        $this->assertStringNotContainsString('api.qrserver.com', $blade);

        $viewer = $this->makeUserWithRole('Auditor View Only', ['menu.production']);
        Livewire::actingAs($viewer)
            ->test(WhatsAppReportModal::class)
            ->call('open')
            ->assertForbidden();

        Livewire::actingAs($viewer)
            ->test(WhatsAppReportModal::class)
            ->call('restartBotClient')
            ->assertForbidden();

        $fakeQrUri = 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $waMock = Mockery::mock(WhatsAppService::class);
        $waMock->shouldReceive('getStatus')->andReturn([
            'ready' => false,
            'qr_data_uri' => $fakeQrUri,
            'message' => 'Menunggu scan QR',
        ]);
        $this->app->instance(WhatsAppService::class, $waMock);

        // Regular technician (can write logs, NOT central sync/gateway admin) cannot restart or view pairing QR
        $tech = $this->makeUserWithRole('Technician', ['menu.production']);
        Livewire::actingAs($tech)
            ->test(WhatsAppReportModal::class)
            ->call('refreshBotStatus')
            ->assertSet('botQrDataUri', null)
            ->call('toggleQrSection')
            ->assertForbidden();

        Livewire::actingAs($tech)
            ->test(WhatsAppReportModal::class)
            ->call('restartBotClient')
            ->assertForbidden();

        // Central Super Admin receives local SVG Data URI
        $admin = $this->makeUserWithRole(RoleHelper::SUPER_ADMIN, ['menu.production']);
        Livewire::actingAs($admin)
            ->test(WhatsAppReportModal::class)
            ->call('refreshBotStatus')
            ->assertSet('botQrDataUri', $fakeQrUri);
    }

    public function test_sync_settings_and_google_sheet_urls_are_hidden_from_non_admin_livewire_and_json(): void
    {
        $secretDjaId = '1AbCdEfGhIjKlMnOpQrStUvWxYzSecretDjaId99';
        $secretAcId = '1ZyXwVuTsRqPoNmLkJiHgFeDcBaSecretAcId88';

        $djaSetting = SyncSetting::saveSpreadsheetId(SyncSetting::Dja, $secretDjaId);
        SyncSetting::saveSpreadsheetId(SyncSetting::AcMovement, $secretAcId);

        $this->assertArrayNotHasKey('spreadsheet_id', $djaSetting->fresh()->toArray());

        $tech = $this->makeUserWithRole('Technician', ['menu.production']);

        $djaComp = Livewire::actingAs($tech)->test(DjaIndex::class);
        $djaComp->assertSet('sheetUrl', '');
        $this->assertStringNotContainsString($secretDjaId, $djaComp->html());
        $this->assertStringNotContainsString('rock-cairn-508901-m1', $djaComp->html());

        $acComp = Livewire::actingAs($tech)->test(AcMovementIndex::class);
        $acComp->assertSet('sheetUrl', '');
        $this->assertStringNotContainsString($secretAcId, $acComp->html());

        $admin = $this->makeUserWithRole(RoleHelper::SUPER_ADMIN, ['menu.production']);
        Livewire::actingAs($admin)
            ->test(DjaIndex::class)
            ->assertSet('sheetUrl', "https://docs.google.com/spreadsheets/d/{$secretDjaId}/edit");
    }

    public function test_production_hashing_formula_binder_korhub7_painting_and_report_templates(): void
    {
        // 1. Global Excel Formula Injection Value Binder
        $this->assertSame(FormulaSafeValueBinder::class, config('excel.value_binder.default'));
        $this->assertSame("'=CMD|' /C calc'!A0", FormulaSafeValueBinder::sanitizeString("=CMD|' /C calc'!A0"));

        // 2. Strong adaptive password hashing (Bcrypt >= 12 or Argon2)
        $driver = (string) config('hashing.driver');
        $this->assertContains($driver, ['bcrypt', 'argon', 'argon2id']);
        $this->assertGreaterThanOrEqual(12, (int) config('hashing.bcrypt.rounds', 0));
        $hashed = Hash::make('StrongPass123');
        $this->assertTrue(Hash::check('StrongPass123', $hashed));
        $this->assertNotSame(md5('StrongPass123'), $hashed);

        // 3. No Out Sta A / Out Sta B in CbmStation grouping & Painting maps to KORHUB 7
        $this->assertSame(RoleHelper::KORHUB_7, PaintingDailyReport::resolveOperationalKorhub('CGK', true));
        $this->assertSame(RoleHelper::KORHUB_7, PaintingDailyReport::resolveOperationalKorhub('SUB', true));
        $grouped = CbmStation::getGroupedByArea();
        $this->assertArrayNotHasKey('Out Sta A', $grouped);
        $this->assertArrayNotHasKey('Out Sta B', $grouped);
        $this->assertArrayHasKey(RoleHelper::KORHUB_7, $grouped);

        // 4. Production Report Templates route enforces auth, validates type, and downloads Excel
        $this->get(route('reports.template.download', ['type' => 'painting']))
            ->assertRedirect(route('login'));

        $admin = $this->makeUserWithRole(RoleHelper::SUPER_ADMIN, ['menu.production', 'menu.painting', 'kpi.view']);
        $this->actingAs($admin)
            ->get(route('reports.template.download', ['type' => 'invalid-type']))
            ->assertNotFound();

        foreach (ProductionReportTemplateExport::VALID_TYPES as $tplType) {
            $res = $this->actingAs($admin)->get(route('reports.template.download', ['type' => $tplType]));
            $res->assertOk();
        }

        // 5. PPTX Export contains KORHUB 7 (Painting) & Action Taken slide
        $pptxPath = app(DashboardPptxService::class)->generate([
            'year' => 2026,
            'month' => 11,
            'month_label' => 'November 2026',
            'quarter' => 'Q4',
            'summary' => ['total_kpis' => 1, 'hits' => 0, 'misses' => 1, 'hit_rate' => 0],
            'section_summaries' => [['name' => 'Aircraft Painting', 'total' => 1, 'hits' => 0, 'misses' => 1]],
            'scorecard' => [[
                'name' => 'Aircraft Painting',
                'kpis' => [[
                    'name' => 'PPO Finding Closing',
                    'unit' => 'count',
                    'target' => 100,
                    'months' => [11 => ['value' => 80, 'status' => 'MISSES']],
                ]],
            ]],
            'station_breakdown' => [[
                'station' => 'KUL', 'wo_closed' => 10, 'wo_total' => 10, 'wo_rate' => 100,
                'nsrdi_closed' => 5, 'nsrdi_total' => 5, 'nsrdi_rate' => 100,
            ]],
        ]);
        $this->assertFileExists($pptxPath);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($pptxPath) === true);
        $allSlideXml = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (str_starts_with($name, 'ppt/slides/slide') && str_ends_with($name, '.xml')) {
                $allSlideXml .= (string) $zip->getFromIndex($i);
            }
        }
        $zip->close();
        @unlink($pptxPath);

        $this->assertStringContainsString('Action Taken', $allSlideXml);
        $this->assertStringContainsString('KORHUB 7', $allSlideXml);
        $this->assertStringNotContainsString('Out Sta A', $allSlideXml);
        $this->assertStringNotContainsString('Out Sta B', $allSlideXml);
    }
}
