<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\DashboardHub;
use App\Models\AircraftCleaning;
use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Export\DashboardPeriodReportBuilder;
use App\Services\Export\ExecutiveCleanPptxService;
use App\Services\Export\ExecutiveNarrativeService;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class DashboardExecutiveExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-19 10:00:00');
        $this->seed(RegistryPermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function adminUser(): User
    {
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    private function seedOperationalSample(): void
    {
        $djaOpen = DailyJobAssignment::create([
            'task_id' => 'WO-EXEC-OPEN',
            'date' => '2026-12-10',
            'job_type' => 'R01/WO',
            'aircraft_registration' => 'PK-LJQ',
            'station' => 'SUB',
            'description' => 'Seat cover hold',
        ]);

        // Current period Closed WO + Open WO (with aging > 7 days)
        WoLog::create([
            'wo_number' => 'WO-EXEC-1',
            'aircraft_registration' => 'PK-LQP',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Closed',
            'date' => '2026-12-19',
        ]);
        WoLog::create([
            'dja_id' => $djaOpen->id,
            'wo_number' => 'WO-EXEC-OPEN',
            'aircraft_registration' => 'PK-LJQ',
            'plan_station' => 'SUB',
            'act_station' => 'SUB',
            'status' => 'Open',
            'hold_reason_category' => 'LT',
            'hold_remarks' => 'Waiting material',
            'date' => '2026-12-10',
        ]);

        // Previous period WO for delta comparison
        WoLog::create([
            'wo_number' => 'WO-EXEC-PREV',
            'aircraft_registration' => 'PK-LQR',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Closed',
            'date' => '2026-11-15',
        ]);

        // DMI & NSRDI CBM + Painting
        DmiLog::create([
            'dmi_number' => 'DMI-EXEC-1',
            'aircraft_registration' => 'PK-LAF',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Closed',
            'date' => '2026-12-18',
        ]);
        NsrdiLog::create([
            'nsrdi_number' => 'NSR-EXEC-CBM',
            'aircraft_registration' => 'PK-LQP',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'category' => 'CBM',
            'status' => 'Closed',
            'plan_date' => '2026-12-17',
        ]);
        NsrdiLog::create([
            'nsrdi_number' => 'NSR-EXEC-PNT',
            'aircraft_registration' => 'PK-BKY',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'category' => 'PAINTING',
            'task_type' => 'SCHEDULE',
            'status' => 'Closed',
            'plan_date' => '2026-12-16',
        ]);

        AircraftCleaning::create([
            'aircraft_registration' => 'PK-LQP',
            'date' => '2026-12-19',
            'shift' => 'Morning',
            'station' => 'CGK',
            'type' => 'General Cleaning',
            'task_type' => 'GCI',
            'status' => 'Closed',
        ]);
        AircraftCleaning::create([
            'aircraft_registration' => 'PK-LAF',
            'date' => '2026-12-18',
            'shift' => 'Night',
            'station' => 'SUB',
            'type' => 'Transit',
            'task_type' => 'TRANSIT',
            'status' => 'Closed',
        ]);

        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LJQ',
            'nsrdi_number' => 'E0400817',
            'status' => 'Open',
            'due_date' => '2026-12-01',
        ]);
        NsrdiOverdue::create([
            'operator' => 'ID',
            'aircraft_registration' => 'PK-LAF',
            'nsrdi_number' => 'NID009999',
            'status' => 'Closed',
            'closed_at' => '2026-12-18',
            'closed_via' => 'daily_report',
        ]);
    }

    public function test_builder_computes_all_five_periods_with_expected_trend_buckets_and_metrics(): void
    {
        $this->seedOperationalSample();
        $builder = app(DashboardPeriodReportBuilder::class);

        $expectedBuckets = [
            'daily' => 7,
            'weekly' => 7,
            'biweekly' => 14,
            'monthly' => 5,
            'yearly' => 12,
        ];

        foreach ($expectedBuckets as $mode => $bucketCount) {
            $data = $builder->build($mode, '2026-12-19', 2026, 12, null, null, 'Semua Station', true);

            $this->assertSame($mode, $data['period']['mode']);
            $this->assertCount($bucketCount, $data['trend']['labels'], "Unexpected trend bucket count for {$mode}");
            $this->assertCount(7, $data['divisions']);
            $this->assertCount(4, $data['backlog']['aging']);
            $this->assertNotEmpty($data['action_plan']);

            if ($mode === 'biweekly') {
                $this->assertSame('2026-12-06', $data['period']['from']);
                $this->assertSame('2026-12-19', $data['period']['to']);
                $this->assertSame(14, $data['period']['days']);
                $this->assertSame(4, $data['headline']['total_work']);
                $this->assertSame(3, $data['headline']['total_closed']);
                $this->assertSame(1, $data['headline']['total_open']);
                $this->assertSame('LT', $data['backlog']['hold_reasons'][0]['code']);
            }
        }
    }

    public function test_narrative_service_supports_local_gemini_ai_and_graceful_fallback(): void
    {
        $this->seedOperationalSample();
        $data = app(DashboardPeriodReportBuilder::class)->build('monthly', '2026-12-19', 2026, 12, null, null, 'Semua Station', true);
        $svc = app(ExecutiveNarrativeService::class);

        config()->set('services.gemini.api_key', '');
        $this->assertFalse($svc->isGeminiConfigured());
        $local = $svc->build($data, true);
        $this->assertSame('local', $local['source']);
        $this->assertCount(3, $local['wins']);
        $this->assertCount(3, $local['risks']);

        // Mock Gemini success followed by failure (Http::fake() appends stubs; sequence tests both deterministically)
        config()->set('services.gemini.api_key', 'test-key-123');
        config()->set('services.gemini.model', 'gemini-2.5-flash');
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'headline_summary' => 'Ringkasan Gemini AI terpoles rapi.',
                                    'wins' => ['Win 1 AI', 'Win 2 AI', 'Win 3 AI'],
                                    'risks' => ['Risk 1 AI', 'Risk 2 AI', 'Risk 3 AI'],
                                    'trend_insight' => 'Analisis tren AI.',
                                    'division_insight' => 'Analisis divisi AI.',
                                    'station_insight' => 'Analisis station AI.',
                                    'backlog_insight' => 'Analisis backlog AI.',
                                    'support_insight' => 'Analisis support AI.',
                                    'closing_note' => 'Arahan penutup AI.',
                                ]),
                            ]],
                        ],
                    ]],
                ], 200)
                ->push(['error' => 'server busy'], 500),
        ]);

        $ai = $svc->build($data, true);
        $this->assertSame('gemini', $ai['source']);
        $this->assertSame('Ringkasan Gemini AI terpoles rapi.', $ai['headline_summary']);

        $fallback = $svc->build($data, true);
        $this->assertSame('local', $fallback['source']);
    }

    public function test_executive_clean_pptx_generates_valid_9_slide_deck_with_embedded_png_charts(): void
    {
        $this->seedOperationalSample();
        $builder = app(DashboardPeriodReportBuilder::class);
        $narrator = app(ExecutiveNarrativeService::class);
        $pptxSvc = app(ExecutiveCleanPptxService::class);

        foreach (['daily', 'weekly', 'biweekly', 'monthly', 'yearly'] as $mode) {
            $data = $builder->build($mode, '2026-12-19', 2026, 12, null, null, 'Semua Station', true);
            $narrative = $narrator->build($data, false);
            $path = $pptxSvc->generate($data, $narrative, null);

            $this->assertFileExists($path);
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($path) === true, "Failed opening PPTX zip for {$mode}");

            $slideCount = 0;
            $pngCount = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = (string) $zip->getNameIndex($i);
                if (preg_match('#^ppt/slides/slide\d+\.xml$#', $entry)) {
                    $slideCount++;
                    $dom = new DOMDocument;
                    $this->assertTrue(@$dom->loadXML((string) $zip->getFromIndex($i)), "Invalid XML in {$entry} ({$mode})");
                } elseif (preg_match('#^ppt/slides/_rels/slide\d+\.xml\.rels$#', $entry)) {
                    $dom = new DOMDocument;
                    $this->assertTrue(@$dom->loadXML((string) $zip->getFromIndex($i)), "Invalid rels XML in {$entry} ({$mode})");
                } elseif (str_starts_with($entry, 'ppt/media/chart_') && str_ends_with($entry, '.png')) {
                    $bytes = (string) $zip->getFromIndex($i);
                    $this->assertStringStartsWith("\x89PNG", $bytes, "Chart {$entry} is not a valid PNG");
                    $pngCount++;
                }
            }

            $this->assertSame(9, $slideCount, "Expected 9 slides for {$mode}");
            $this->assertSame(7, $pngCount, "Expected 7 embedded PNG charts for {$mode}");

            $slide1 = (string) $zip->getFromName('ppt/slides/slide1.xml');
            $this->assertStringContainsString($data['period']['title_prefix'], $slide1);
            $this->assertStringNotContainsStringIgnoringCase('Gemini', $slide1);
            $this->assertStringNotContainsString('AI Enhanced', $slide1);
            $slide2 = (string) $zip->getFromName('ppt/slides/slide2.xml');
            $this->assertStringContainsString('Ringkasan Eksekutif', $slide2);
            $slide9 = (string) $zip->getFromName('ppt/slides/slide9.xml');
            $this->assertStringNotContainsStringIgnoringCase('Gemini', $slide9);
            $this->assertStringNotContainsString('Engine Narasi', $slide9);

            $zip->close();
            @unlink($path);
        }
    }

    public function test_http_pdf_and_pptx_endpoints_work_for_all_five_periods(): void
    {
        $this->seedOperationalSample();
        $admin = $this->adminUser();

        foreach (['daily', 'weekly', 'biweekly', 'monthly', 'yearly'] as $mode) {
            $pdfRes = $this->actingAs($admin)->get(route('dashboard.export.pdf', [
                'period' => $mode,
                'date' => '2026-12-19',
                'year' => 2026,
                'month' => 12,
            ]));
            $pdfRes->assertOk();
            $pdfRes->assertSee('Ringkasan Eksekutif');
            $pdfRes->assertSee('data:image/png;base64,', false);

            $pptxRes = $this->actingAs($admin)->get(route('dashboard.export.pptx', [
                'period' => $mode,
                'style' => 'executive',
                'date' => '2026-12-19',
                'year' => 2026,
                'month' => 12,
            ]));
            $pptxRes->assertOk();
            $this->assertStringContainsString('presentationml.presentation', (string) $pptxRes->headers->get('content-type'));
        }
    }

    public function test_dashboard_hub_export_modal_generates_token_download_protected_per_user(): void
    {
        $this->seedOperationalSample();
        $admin = $this->adminUser();
        $otherUser = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'SUB',
        ]);
        $otherUser->assignRole(RoleHelper::SUPER_ADMIN);

        $component = Livewire::actingAs($admin)
            ->test(DashboardHub::class)
            ->call('openExportModal')
            ->assertSet('showExportModal', true)
            ->set('exportPeriod', 'monthly')
            ->set('exportFormat', 'pptx_full')
            ->assertSet('exportFormat', 'pptx_full')
            ->set('exportPeriod', 'biweekly')
            ->assertSet('exportFormat', 'pptx_executive')
            ->set('exportDate', '2026-12-19')
            ->assertSee('06 Dec - 19 Dec 2026 (14 Hari)')
            ->assertDontSee('Gemini AI')
            ->assertDontSee('GEMINI_API_KEY')
            ->call('generateExport')
            ->assertDispatched('dashboard-export-ready');

        $downloadUrl = (string) $component->get('exportDownloadUrl');
        $this->assertNotEmpty($downloadUrl);
        $this->assertStringContainsString('/dashboard/export/download/', $downloadUrl);

        // Owner can download
        $this->actingAs($admin)->get($downloadUrl)->assertOk();

        // Different user is blocked (403)
        $this->actingAs($otherUser)->get($downloadUrl)->assertForbidden();
    }
}
