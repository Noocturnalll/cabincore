<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\DashboardHub;
use App\Livewire\Reports\ComplianceQuality;
use App\Models\AircraftCleaning;
use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\IctFinding;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\PptTheme;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Export\DashboardPeriodReportBuilder;
use App\Services\Export\ExecutiveCleanPptxService;
use App\Services\Export\ExecutiveNarrativeService;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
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

            $this->assertSame(10, $slideCount, "Expected 10 slides for {$mode}");
            $this->assertSame(7, $pngCount, "Expected 7 embedded PNG charts for {$mode}");

            $slide1 = (string) $zip->getFromName('ppt/slides/slide1.xml');
            $this->assertStringContainsString($data['period']['title_prefix'], $slide1);
            $this->assertStringNotContainsStringIgnoringCase('Gemini', $slide1);
            $this->assertStringNotContainsString('AI Enhanced', $slide1);
            $slide2 = (string) $zip->getFromName('ppt/slides/slide2.xml');
            $this->assertStringContainsString('Ringkasan Eksekutif', $slide2);
            $slide8 = (string) $zip->getFromName('ppt/slides/slide8.xml');
            $this->assertStringContainsString('Kepatuhan Harian STA', $slide8);
            $slide10 = (string) $zip->getFromName('ppt/slides/slide10.xml');
            $this->assertStringNotContainsStringIgnoringCase('Gemini', $slide10);
            $this->assertStringNotContainsString('Engine Narasi', $slide10);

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

    public function test_executive_clean_pptx_embeds_theme_template_logo_and_preserves_chart_aspect_ratios(): void
    {
        Storage::fake('public');
        $this->seedOperationalSample();

        $logoImg = imagecreatetruecolor(300, 100);
        $logoBg = imagecolorallocate($logoImg, 63, 95, 224);
        imagefill($logoImg, 0, 0, $logoBg);
        ob_start();
        imagepng($logoImg);
        $logoBytes = (string) ob_get_clean();
        imagedestroy($logoImg);
        Storage::disk('public')->put('ppt-themes/test-logo.png', $logoBytes);

        $bgImg = imagecreatetruecolor(1280, 720);
        $bgCol = imagecolorallocate($bgImg, 23, 22, 27);
        imagefill($bgImg, 0, 0, $bgCol);
        ob_start();
        imagepng($bgImg);
        $bgBytes = (string) ob_get_clean();
        imagedestroy($bgImg);

        $tplTemp = tempnam(sys_get_temp_dir(), 'cbm_tpl_').'.pptx';
        $tplZip = new ZipArchive;
        $this->assertTrue($tplZip->open($tplTemp, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);
        $tplZip->addFromString('ppt/media/bg_master.png', $bgBytes);
        $tplZip->close();
        Storage::disk('public')->put('ppt-themes/test-template.pptx', (string) file_get_contents($tplTemp));
        @unlink($tplTemp);

        $theme = PptTheme::create([
            'name' => 'Corporate Template Theme',
            'pptx_template_path' => 'ppt-themes/test-template.pptx',
            'logo_path' => 'ppt-themes/test-logo.png',
            'primary_color' => '#17161B',
            'accent_color' => '#3F5FE0',
            'text_color' => '#FFFFFF',
            'is_active' => true,
        ]);

        $data = app(DashboardPeriodReportBuilder::class)->build('monthly', '2026-12-19', 2026, 12, null, null, 'Semua Station', true);
        $narrative = app(ExecutiveNarrativeService::class)->build($data, false);
        $path = app(ExecutiveCleanPptxService::class)->generate($data, $narrative, $theme);

        $this->assertFileExists($path);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);

        $this->assertStringStartsWith("\x89PNG", (string) $zip->getFromName('ppt/media/template_bg.png'));
        $this->assertStringStartsWith("\x89PNG", (string) $zip->getFromName('ppt/media/logo.png'));

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = (string) $zip->getNameIndex($i);
            if (str_ends_with($entry, '.xml') || str_ends_with($entry, '.rels')) {
                $dom = new DOMDocument;
                $this->assertTrue(@$dom->loadXML((string) $zip->getFromIndex($i)), "Invalid XML in {$entry}");
            }
        }

        // Slide 1 and Slide 10 reference template_bg.png
        $this->assertStringContainsString('../media/template_bg.png', (string) $zip->getFromName('ppt/slides/_rels/slide1.xml.rels'));
        $this->assertStringContainsString('../media/template_bg.png', (string) $zip->getFromName('ppt/slides/_rels/slide10.xml.rels'));

        // Slides 2-9 reference logo.png in header chrome
        for ($s = 2; $s <= 9; $s++) {
            $rels = (string) $zip->getFromName("ppt/slides/_rels/slide{$s}.xml.rels");
            $this->assertStringContainsString('../media/logo.png', $rels, "Slide {$s} should reference header logo.png");
        }

        // Every embedded chart <p:pic> across Slides 3-7 must match its native PNG aspect ratio within 2%
        $verifiedCharts = 0;
        for ($s = 3; $s <= 7; $s++) {
            $relsXml = (string) $zip->getFromName("ppt/slides/_rels/slide{$s}.xml.rels");
            $relsDom = new DOMDocument;
            $relsDom->loadXML($relsXml);
            $relMap = [];
            foreach ($relsDom->getElementsByTagName('Relationship') as $relNode) {
                $relMap[$relNode->getAttribute('Id')] = $relNode->getAttribute('Target');
            }

            $slideDom = new DOMDocument;
            $slideDom->loadXML((string) $zip->getFromName("ppt/slides/slide{$s}.xml"));
            $xpath = new DOMXPath($slideDom);
            $xpath->registerNamespace('p', 'http://schemas.openxmlformats.org/presentationml/2006/main');
            $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
            $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

            foreach ($xpath->query('//p:pic') ?: [] as $picNode) {
                $blip = $xpath->query('.//a:blip', $picNode)->item(0);
                $ext = $xpath->query('.//p:spPr/a:xfrm/a:ext', $picNode)->item(0);
                $cNvPr = $xpath->query('.//p:nvPicPr/p:cNvPr', $picNode)->item(0);
                if (! $blip || ! $ext) {
                    continue;
                }
                $rId = $blip->attributes?->getNamedItemNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'embed')?->nodeValue ?? '';
                $target = $relMap[$rId] ?? '';
                if (! str_contains($target, 'chart_')) {
                    continue;
                }

                $mediaEntry = 'ppt/'.ltrim(str_replace('../', '', $target), '/');
                $pngBytes = (string) $zip->getFromName($mediaEntry);
                $size = @getimagesizefromstring($pngBytes);
                $this->assertIsArray($size, "Could not inspect dimensions for {$mediaEntry}");

                $cx = (float) ($ext->attributes?->getNamedItem('cx')?->nodeValue ?? 0);
                $cy = (float) ($ext->attributes?->getNamedItem('cy')?->nodeValue ?? 0);
                $this->assertGreaterThan(0, $cx);
                $this->assertGreaterThan(0, $cy);

                $renderedRatio = $cx / $cy;
                $nativeRatio = $size[0] / $size[1];
                $distortion = abs($renderedRatio - $nativeRatio) / $nativeRatio;
                $shapeName = $cNvPr?->attributes?->getNamedItem('name')?->nodeValue ?? $mediaEntry;

                $this->assertLessThanOrEqual(
                    0.02,
                    $distortion,
                    sprintf('Chart %s on slide %d is distorted by %.2f%% (rendered %.3f vs native %.3f)', $shapeName, $s, $distortion * 100, $renderedRatio, $nativeRatio)
                );
                $verifiedCharts++;
            }
        }

        $this->assertSame(7, $verifiedCharts, 'Expected all 7 charts across slides 3-7 to be verified for aspect ratio.');

        $zip->close();
        @unlink($path);
    }

    public function test_period_builder_excludes_soft_deleted_dja_and_exposes_compliance_quality_metrics(): void
    {
        $this->seedOperationalSample();

        $deletedDja = DailyJobAssignment::create([
            'task_id' => 'WO-DEL-999',
            'date' => '2026-12-19',
            'job_type' => 'R01/WO',
            'aircraft_registration' => 'PK-DEL',
            'station' => 'CGK',
            'description' => 'Should be excluded',
        ]);
        WoLog::create([
            'dja_id' => $deletedDja->id,
            'wo_number' => 'WO-DEL-999',
            'aircraft_registration' => 'PK-DEL',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Open',
            'date' => '2026-12-19',
        ]);
        $deletedDja->delete();

        IctFinding::create([
            'date' => '2026-12-18',
            'no_finding' => 'QAA-EXEC-001',
            'station' => 'CGK',
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LQP',
            'category' => 'QAA',
            'status' => 'Closed',
        ]);

        $data = app(DashboardPeriodReportBuilder::class)->build('biweekly', '2026-12-19', 2026, 12, null, null, 'Semua Station', true);

        // Soft-deleted DJA WO-DEL-999 must not be counted (stays at 4 total work)
        $this->assertSame(4, $data['headline']['total_work']);
        $this->assertSame(1, $data['support_highlights']['qaa_total']);
        $this->assertSame(1, $data['support_highlights']['qaa_closed']);
        $this->assertArrayHasKey('compliance_quality', $data);
        $this->assertArrayHasKey('avg_report_pct', $data['headline']);
        $this->assertArrayHasKey('fumigation_compliance_pct', $data['headline']);

        $admin = $this->adminUser();
        Livewire::actingAs($admin)
            ->test(ComplianceQuality::class)
            ->assertSee('Export PPTX')
            ->assertSee('dashboard/export/pptx', false);
    }
}
