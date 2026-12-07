<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Master\PptThemes;
use App\Livewire\Reports\KpiDashboard;
use App\Livewire\Reports\MonthlyReport;
use App\Livewire\Reports\Summary;
use App\Models\AircraftCleaning;
use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\EmployeeTraining;
use App\Models\IctFinding;
use App\Models\LgtRecord;
use App\Models\NsrdiLog;
use App\Models\PnInvestigation;
use App\Models\PpoSchedule;
use App\Models\PptTheme;
use App\Models\Stretcher;
use App\Models\StretcherTransaction;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Export\DashboardPptxService;
use App\Services\Export\MonthlyReportDataBuilder;
use App\Services\Kpi\KpiScorecard;
use App\Services\Kpi\ReportPeriod;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use ZipArchive;

class DashboardPptxExecutiveTest extends TestCase
{
    use RefreshDatabase;

    private function makePngBytes(int $w, int $h, int $r = 15, int $g = 23, int $b = 42): string
    {
        $chunk = static function (string $type, string $data): string {
            $crc = pack('N', crc32($type.$data) & 0xFFFFFFFF);

            return pack('N', strlen($data)).$type.$data.$crc;
        };

        $ihdr = pack('N2C5', $w, $h, 8, 2, 0, 0, 0);
        $scanline = "\x00".str_repeat(chr($r).chr($g).chr($b), $w);
        $raw = str_repeat($scanline, $h);
        $idat = gzcompress($raw, 1);

        return "\x89PNG\r\n\x1A\n"
            .$chunk('IHDR', $ihdr)
            .$chunk('IDAT', $idat ?: '')
            .$chunk('IEND', '');
    }

    public function test_executive_pptx_generates_ordered_ecma376_slides_with_native_tables_charts_and_real_data(): void
    {
        Storage::fake('public');

        $date = '2026-10-15';
        WoLog::create([
            'wo_number' => 'WO-PPT-1',
            'aircraft_registration' => 'PK-LQP',
            'description' => 'SEAT LOCK REPAIR',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Closed',
            'date' => $date,
            'is_submitted' => true,
        ]);
        $djaOpenWo = DailyJobAssignment::create([
            'task_id' => 'WO-PPT-2',
            'date' => $date,
            'job_type' => 'R01/WO',
            'aircraft_registration' => 'PK-LQR',
            'description' => 'GALLEY LATCH HOLD',
            'station' => 'SUB',
        ]);
        WoLog::create([
            'dja_id' => $djaOpenWo->id,
            'wo_number' => 'WO-PPT-2',
            'aircraft_registration' => 'PK-LQR',
            'description' => 'GALLEY LATCH HOLD',
            'plan_station' => 'SUB',
            'act_station' => 'SUB',
            'status' => 'Open',
            'hold_reason_category' => 'MP',
            'date' => $date,
            'is_submitted' => true,
        ]);
        $djaOpenDmi = DailyJobAssignment::create([
            'task_id' => 'DMI-PPT-1',
            'date' => $date,
            'job_type' => 'DMI',
            'aircraft_registration' => 'PK-LQZ',
            'description' => 'BIN HINGE',
            'station' => 'KNO',
        ]);
        DmiLog::create([
            'dja_id' => $djaOpenDmi->id,
            'dmi_number' => 'DMI-PPT-1',
            'aircraft_registration' => 'PK-LQZ',
            'description' => 'BIN HINGE',
            'plan_station' => 'KNO',
            'act_station' => 'KNO',
            'status' => 'Open',
            'hold_reason_category' => 'NS',
            'date' => $date,
            'is_submitted' => true,
        ]);
        NsrdiLog::create([
            'nsrdi_number' => 'NSR-CBM-1',
            'aircraft_registration' => 'PK-LQP',
            'description' => 'SEAT COVER TEAR',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'category' => 'CBM',
            'status' => 'Closed',
            'plan_date' => $date,
            'report_date' => $date,
            'is_submitted' => true,
        ]);
        NsrdiLog::create([
            'nsrdi_number' => 'NSR-PPT-1',
            'aircraft_registration' => 'PK-LAM',
            'description' => 'COWLING REPAINT',
            'plan_station' => 'KUL',
            'act_station' => 'KUL',
            'category' => 'PAINTING',
            'status' => 'Closed',
            'plan_date' => $date,
            'report_date' => $date,
            'is_submitted' => true,
        ]);
        CmlLog::create([
            'date' => $date,
            'kind' => 'CML',
            'aircraft_registration' => 'PK-LQP',
            'station' => 'CGK',
            'no_doc' => 'CML-PPT-1',
            'description' => 'TRANSIT CHECK PERFORMED',
            'status' => 'Closed',
            'man_hour' => 2.5,
        ]);
        CmlLog::create([
            'date' => $date,
            'kind' => 'DBI',
            'aircraft_registration' => 'PK-LAM',
            'station' => 'CGK',
            'no_doc' => 'DBI-PPT-1',
            'description' => 'BEAUTIFICATION CABIN',
            'task_type' => 'DBI',
            'status' => 'Closed',
            'man_hour' => 4.0,
        ]);
        AircraftCleaning::create([
            'date' => $date,
            'station' => 'CGK',
            'shift' => 'Night',
            'aircraft_registration' => 'PK-LQP',
            'operator' => 'JT',
            'type' => 'DCI',
            'status' => 'Closed',
        ]);
        AircraftCleaning::create([
            'date' => $date,
            'station' => 'CGK',
            'shift' => 'Night',
            'aircraft_registration' => 'PK-LQP',
            'operator' => 'JT',
            'type' => 'General',
            'status' => 'Closed',
        ]);
        IctFinding::create([
            'date' => $date,
            'no_finding' => 'ICT-PPT-1',
            'operator' => 'LION AIR',
            'aircraft_registration' => 'PK-LQP',
            'status' => 'Closed',
        ]);
        PpoSchedule::create([
            'ac_reg' => 'PK-LAM',
            'operator' => 'ID',
            'station' => 'CGK',
            'plan_date' => $date,
            'year' => 2026,
            'quarter' => 4,
            'week_number' => 42,
            'status' => 'COMPLETED',
        ]);
        $stretcher = Stretcher::create([
            'code' => 'STR-01',
            'name' => 'Stretcher B737',
            'current_station' => 'CGK',
        ]);
        StretcherTransaction::create([
            'stretcher_id' => $stretcher->id,
            'date' => $date,
            'aircraft_registration' => 'PK-LQP',
            'flight_number' => 'JT-380',
            'origin_station' => 'CGK',
            'destination_station' => 'KNO',
            'route' => 'CGK - KNO',
            'passenger_name' => 'Pax Test',
            'status' => 'COMPLETED',
        ]);
        PnInvestigation::create([
            'ticket_no' => 'PN-001',
            'request_date' => $date,
            'aircraft_registration' => 'PK-LQP',
            'defect_description' => 'PN MISSING',
            'station' => 'CGK',
            'aoc' => 'JT',
            'status' => 'Answered',
        ]);
        DB::table('acsc_inspections')->insert([
            'ac_reg' => 'PK-LQP',
            'sta_sector' => 'CGK',
            'date' => $date,
            'score_total' => 96.5,
            'grade' => 'A',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('document_accuracy')->insert([
            'work_date' => $date,
            'station' => 'CGK',
            'cml_reported' => 100,
            'nsrdi_reported' => 50,
            'cml_missed' => 2,
            'nsrdi_missed' => 1,
        ]);
        EmployeeTraining::create([
            'employee_nik' => '8001122',
            'employee_name' => 'Teknisi Uji',
            'station' => 'CGK',
            'category' => 'Mandatory',
            'course_name' => 'SAFETY MANAGEMENT SYSTEM',
            'course_date' => $date,
            'last_recurrent_date' => $date,
        ]);
        LgtRecord::create([
            'work_date' => $date,
            'station' => 'CGK',
            'aircraft_registration' => 'PK-LQP',
            'cbm_status' => 'CLOSED',
        ]);

        Storage::disk('public')->put('ppt-themes/backgrounds/bg.png', $this->makePngBytes(1280, 720, 15, 23, 42));
        Storage::disk('public')->put('ppt-themes/logos/logo.png', $this->makePngBytes(240, 80, 220, 38, 38));

        $theme = PptTheme::create([
            'name' => 'Corporate Executive Test',
            'primary_color' => '#0F172A',
            'accent_color' => '#DC2626',
            'text_color' => '#FFFFFF',
            'background_image_path' => 'ppt-themes/backgrounds/bg.png',
            'logo_path' => 'ppt-themes/logos/logo.png',
            'is_active' => true,
        ]);

        $report = app(KpiScorecard::class)->buildMonthlyReport(2026, 10, null);
        $report['monthly_pack'] = app(MonthlyReportDataBuilder::class)->build(2026, 10, null);
        $this->assertArrayHasKey('division_summary', $report);
        $this->assertArrayHasKey('operational', $report);
        $this->assertSame(2, $report['division_summary']['wo']['total']);
        $this->assertSame(1, $report['division_summary']['painting']['total']);
        $this->assertSame(1, $report['division_summary']['lgt']['total']);

        $pptxPath = app(DashboardPptxService::class)->generate($report, $theme, 'Semua Station');
        $this->assertFileExists($pptxPath);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($pptxPath) === true);

        // 1. Validate both media assets & deduplicated [Content_Types].xml
        $this->assertNotFalse($zip->locateName('ppt/media/background.png'));
        $this->assertNotFalse($zip->locateName('ppt/media/logo.png'));
        $ctXml = (string) $zip->getFromName('[Content_Types].xml');
        $this->assertSame(1, substr_count($ctXml, '<Default Extension="png"'));

        $presPropsXml = (string) $zip->getFromName('ppt/presProps.xml');
        $this->assertStringContainsString('<p:presentationPr', $presPropsXml);
        $this->assertStringNotContainsString('<p:presPr', $presPropsXml);

        // 2. Validate ALL XML/.rels parts parse cleanly and verify slide structure
        $slideTitles = [];
        $totalTables = 0;
        $slideCount = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (str_ends_with($name, '.xml') || str_ends_with($name, '.rels')) {
                $xml = (string) $zip->getFromIndex($i);
                $dom = new DOMDocument;
                $this->assertTrue(@$dom->loadXML($xml), "Malformed XML in {$name}");
                $this->assertStringNotContainsString('<p:grpSpPr/>', $xml, "Self-closing grpSpPr in {$name}");

                if (preg_match('#^ppt/slides/slide(\d+)\.xml$#', $name, $m)) {
                    $num = (int) $m[1];
                    $slideCount = max($slideCount, $num);
                    $xp = new DOMXPath($dom);
                    $xp->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
                    $xp->registerNamespace('p', 'http://schemas.openxmlformats.org/presentationml/2006/main');

                    // Unique shape IDs per slide
                    $ids = [];
                    foreach ($xp->query('//p:cNvPr/@id') as $attr) {
                        $ids[] = $attr->nodeValue;
                    }
                    $this->assertSame($ids, array_values(array_unique($ids)), "Duplicate shape id on {$name}");

                    // Check ECMA-376 <a:tcPr> child order: borders before solidFill
                    foreach ($xp->query('//a:tcPr') as $tcPr) {
                        $childNames = [];
                        foreach ($tcPr->childNodes as $ch) {
                            $childNames[] = $ch->localName;
                        }
                        $fillPos = array_search('solidFill', $childNames, true);
                        $lnPos = array_search('lnB', $childNames, true);
                        if ($fillPos !== false && $lnPos !== false) {
                            $this->assertLessThan($fillPos, $lnPos, "lnB must appear before solidFill in {$name}");
                        }
                    }

                    $totalTables += $xp->query('//a:tbl')->length;
                    foreach ($xp->query('//p:sp[p:nvSpPr/p:cNvPr[@name="CoverHeader" or @name="SlideHeader"]]//a:t') as $hdrNode) {
                        $this->assertStringNotContainsString('(', $hdrNode->nodeValue, "Unexpected '(' in header XML on {$name}: {$hdrNode->nodeValue}");
                        $this->assertStringNotContainsString(')', $hdrNode->nodeValue, "Unexpected ')' in header XML on {$name}: {$hdrNode->nodeValue}");
                    }
                    $slideTitles[$num] = $xml;
                }
            }
        }
        $zip->close();
        @unlink($pptxPath);

        ksort($slideTitles);
        $this->assertGreaterThanOrEqual(20, $slideCount);
        $this->assertGreaterThanOrEqual(25, $totalTables);

        // Slide ordering matching CBM Monthly Report structure (parentheses-free headings)
        $this->assertStringContainsString('CBM Monthly Report', $slideTitles[1]);
        $this->assertStringContainsString('Production Output Overview', $slideTitles[2]);
        $this->assertStringContainsString('KPI Performance Overview', $slideTitles[3]);
        $this->assertStringContainsString('Work Order Production', $slideTitles[4]);
        $this->assertStringContainsString('WO Stations Production', $slideTitles[5]);
        $this->assertStringContainsString('NSRDI Production', $slideTitles[6]);
        $this->assertStringContainsString('NSRDI Stations Production', $slideTitles[7]);
        $this->assertStringContainsString('Open Backlog Aging &amp; Hold Reason Analysis', $slideTitles[8]);
        $this->assertStringContainsString('DMI Production', $slideTitles[9]);

        $joinedAll = implode("\n", $slideTitles);
        $this->assertStringContainsString('ICT Finding Closure Production', $joinedAll);
        $this->assertStringContainsString('PPO Finding Closure &amp; Stretcher Case', $joinedAll);
        $this->assertStringContainsString('General Cleaning Interior GCI', $joinedAll);
        $this->assertStringContainsString('DCI &amp; DCE Production by AOC', $joinedAll);
        $this->assertStringContainsString('Aircraft Painting KORHUB 7 &amp; LGT Monitoring', $joinedAll);
        $this->assertStringContainsString('PN Investigation &amp; Routine Surveillance', $joinedAll);
        $this->assertStringContainsString('DBI Inspection &amp; Document Accuracy', $joinedAll);
        $this->assertStringContainsString('Mandatory Training &amp; Type Rating', $joinedAll);
        $this->assertStringContainsString('Personnel KPI Matrix JAN–DEC', $joinedAll);
        $this->assertStringContainsString('Manpower Utilization &amp; Korhub Closure', $joinedAll);
        $this->assertStringContainsString('KORHUB 7 — KUL/SZB &amp; Painting', $joinedAll);
        $this->assertStringContainsString('Action Taken', $slideTitles[$slideCount - 1]);
        $this->assertStringContainsString('Thank You', $slideTitles[$slideCount]);
        $this->assertStringContainsString('Together We Keep The Cabin Safe, Clean, and Excellent', $slideTitles[$slideCount]);
        $this->assertStringNotContainsString('Out Sta A', $joinedAll);
        $this->assertStringNotContainsString('Out Sta B', $joinedAll);
        $this->assertStringNotContainsString('Evaluasi backlog, percepatan closing', $joinedAll);

        foreach ($slideTitles as $num => $xml) {
            $this->assertStringContainsString("Slide {$num} / {$slideCount}", $xml);
        }

        // Verify Dashboard Monthly Report UI shows responsive desktop tables + mobile cards & HTTP export works
        $perm = Permission::firstOrCreate(['name' => 'kpi.view', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => RoleHelper::SUPER_ADMIN, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
        $admin = User::factory()->create(['is_default_password' => false]);
        $admin->assignRole($role);

        Livewire::actingAs($admin)
            ->test(MonthlyReport::class)
            ->set('year', 2026)
            ->set('month', 10)
            ->assertSee('Production Output Summary')
            ->assertSee('Work Order')
            ->assertSee('Aircraft Painting')
            ->assertSeeHtml('mr-desktop-table')
            ->assertSeeHtml('mr-mobile-cards');

        $res = $this->actingAs($admin)->get(route('dashboard.export.pptx', ['year' => 2026, 'month' => 10]));
        $res->assertOk();
        $this->assertStringContainsString('presentationml.presentation', (string) $res->headers->get('content-type'));
    }

    public function test_auto_pagination_splits_large_section_and_selects_widescreen_bg_from_pptx_template(): void
    {
        Storage::fake('public');

        // Build fake .pptx template containing a 16x16 icon AND a 1280x720 widescreen background
        $tplAbs = Storage::disk('public')->path('ppt-themes/templates/corp.pptx');
        @mkdir(dirname($tplAbs), 0775, true);
        $tplZip = new ZipArchive;
        $tplZip->open($tplAbs, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $tplZip->addFromString('ppt/media/image1.png', $this->makePngBytes(16, 16, 255, 0, 0));
        $tplZip->addFromString('ppt/media/image2.png', $this->makePngBytes(1280, 720, 17, 24, 39));
        $tplZip->close();

        $theme = PptTheme::create([
            'name' => 'Template Picker Test',
            'primary_color' => '#111827',
            'accent_color' => '#DC2626',
            'text_color' => '#FFFFFF',
            'pptx_template_path' => 'ppt-themes/templates/corp.pptx',
            'is_active' => true,
        ]);

        // 11 KPIs in 1 section -> should split into Part 1/2 (8 rows) & Part 2/2 (3 rows)
        $kpis = [];
        for ($i = 1; $i <= 11; $i++) {
            $kpis["kpi_{$i}"] = [
                'name' => "Indicator {$i}",
                'unit' => 'count',
                'target' => 100,
                'months' => [
                    9 => ['value' => 95, 'achievement' => 95.0, 'status' => 'MISSES'],
                    10 => ['value' => 80, 'achievement' => 80.0, 'status' => 'MISSES'],
                ],
                'ytd' => ['value' => 175, 'achievement' => 87.5, 'status' => 'MISSES'],
            ];
        }

        $report = [
            'year' => 2026,
            'month' => 10,
            'month_label' => 'October 2026',
            'quarter' => 'Q4',
            'summary' => ['total_kpis' => 11, 'evaluated' => 11, 'hits' => 0, 'misses' => 11, 'hit_rate' => 0.0],
            'section_summaries' => [['name' => 'Cabin Station Ops', 'total' => 11, 'hits' => 0, 'misses' => 11]],
            'scorecard' => [['name' => 'Cabin Station Ops', 'kpis' => $kpis]],
        ];

        $pptxPath = app(DashboardPptxService::class)->generate($report, $theme, 'CGK');
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($pptxPath) === true);

        // Must have selected the 1280x720 widescreen image2.png rather than 16x16 image1.png
        $embeddedBg = (string) $zip->getFromName('ppt/media/background.png');
        $size = @getimagesizefromstring($embeddedBg);
        $this->assertIsArray($size);
        $this->assertSame(1280, $size[0]);
        $this->assertSame(720, $size[1]);

        $allXml = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = (string) $zip->getNameIndex($i);
            if (str_starts_with($n, 'ppt/slides/slide') && str_ends_with($n, '.xml')) {
                $allXml .= (string) $zip->getFromIndex($i);
            }
        }
        $zip->close();
        @unlink($pptxPath);

        $this->assertStringContainsString('Cabin Station Ops — Part 1 of 2', $allXml);
        $this->assertStringContainsString('Cabin Station Ops — Part 2 of 2', $allXml);
        $this->assertStringContainsString('Action Taken &amp; Recovery Plan', $allXml);
        $this->assertStringContainsString('— Part 1 of 2', $allXml);
        $this->assertStringContainsString('— Part 2 of 2', $allXml);
    }

    public function test_five_period_analytics_and_quarterly_annual_pptx_exports_work_end_to_end(): void
    {
        // 1. ReportPeriod Quarter & Year date ranges, labels, and previous steps
        $q4 = ReportPeriod::fromQuarter(2026, 4);
        $this->assertSame('quarter', $q4->kind);
        $this->assertSame('2026-10-01', $q4->from->toDateString());
        $this->assertSame('2026-12-31', $q4->to->toDateString());
        $this->assertSame('Q4 2026', $q4->label());
        $this->assertSame('Q3 2026', $q4->previous()->label());

        $fy = ReportPeriod::fromYear(2026);
        $this->assertSame('year', $fy->kind);
        $this->assertSame('2026-01-01', $fy->from->toDateString());
        $this->assertSame('2026-12-31', $fy->to->toDateString());
        $this->assertSame('Full Year 2026', $fy->label());
        $this->assertSame('Full Year 2025', $fy->previous()->label());

        // Seed October 2026 sample record inside Q4 2026 / Full Year 2026
        WoLog::create([
            'wo_number' => 'WO-MULTI-1',
            'aircraft_registration' => 'PK-LQP',
            'description' => 'CABIN FLOOR SEAL',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Closed',
            'date' => '2026-10-20',
            'is_submitted' => true,
        ]);

        $perm = Permission::firstOrCreate(['name' => 'kpi.view', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => RoleHelper::SUPER_ADMIN, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
        $admin = User::factory()->create(['is_default_password' => false]);
        $admin->assignRole($role);

        // 2. KpiDashboard supports all 5 periods cleanly
        Livewire::actingAs($admin)
            ->test(KpiDashboard::class)
            ->call('setKind', 'day')
            ->assertSet('kind', 'day')
            ->call('setKind', 'week')
            ->assertSet('kind', 'week')
            ->call('setKind', 'month')
            ->assertSet('kind', 'month')
            ->call('setKind', 'quarter')
            ->assertSet('kind', 'quarter')
            ->call('setKind', 'year')
            ->assertSet('kind', 'year')
            ->assertSee('Daily')
            ->assertSee('Weekly')
            ->assertSee('Monthly')
            ->assertSee('Quarterly')
            ->assertSee('Yearly');

        // 3. Reports Summary supports Quarterly & Yearly presets cleanly
        Livewire::actingAs($admin)
            ->test(Summary::class)
            ->call('setPeriod', 'quarterly')
            ->assertSet('period', 'quarterly')
            ->call('setPeriod', 'yearly')
            ->assertSet('period', 'yearly')
            ->assertSee('Quarterly')
            ->assertSee('Yearly');

        // 4. MonthlyReport supports Monthly | Quarterly | Yearly with desktop tables & mobile cards
        Livewire::actingAs($admin)
            ->test(MonthlyReport::class)
            ->set('year', 2026)
            ->set('quarter', 4)
            ->call('setPeriodMode', 'quarter')
            ->assertSet('periodMode', 'quarter')
            ->assertSee('Q4 2026')
            ->assertSee('Production Output Summary')
            ->assertSeeHtml('mr-desktop-table')
            ->assertSeeHtml('mr-mobile-cards')
            ->call('setPeriodMode', 'year')
            ->assertSet('periodMode', 'year')
            ->assertSee('Full Year 2026');

        // 5. Quarterly & Annual PPTX exports (HTTP 200 + verified XML headings without parentheses)
        $resQ = $this->actingAs($admin)->get(route('dashboard.export.pptx', [
            'period' => 'quarter',
            'year' => 2026,
            'quarter' => 4,
        ]));
        $resQ->assertOk();
        $this->assertStringContainsString('presentationml.presentation', (string) $resQ->headers->get('content-type'));

        $resY = $this->actingAs($admin)->get(route('dashboard.export.pptx', [
            'period' => 'year',
            'year' => 2026,
        ]));
        $resY->assertOk();
        $this->assertStringContainsString('presentationml.presentation', (string) $resY->headers->get('content-type'));

        $scorecard = app(KpiScorecard::class);
        $builder = app(MonthlyReportDataBuilder::class);
        $pptxSvc = app(DashboardPptxService::class);

        foreach ([
            ['quarter', 4, 'CBM Quarterly Report'],
            ['year', 1, 'CBM Annual Report'],
        ] as [$mode, $qNum, $expectedTitle]) {
            $rep = $scorecard->buildPeriodReport($mode, 2026, 10, $qNum, null);
            $rep['monthly_pack'] = $builder->build(2026, (int) ($rep['active_month'] ?? 10), null);
            $path = $pptxSvc->generate($rep, null, 'Semua Station');
            $this->assertFileExists($path);

            $zip = new ZipArchive;
            $this->assertTrue($zip->open($path) === true);
            $slide1 = (string) $zip->getFromName('ppt/slides/slide1.xml');
            $this->assertStringContainsString($expectedTitle, $slide1);

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = (string) $zip->getNameIndex($i);
                if (preg_match('#^ppt/slides/slide\d+\.xml$#', $n)) {
                    $dom = new DOMDocument;
                    $this->assertTrue(@$dom->loadXML((string) $zip->getFromIndex($i)), "Invalid XML in {$n}");
                    $xp = new DOMXPath($dom);
                    $xp->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
                    $xp->registerNamespace('p', 'http://schemas.openxmlformats.org/presentationml/2006/main');
                    foreach ($xp->query('//p:sp[p:nvSpPr/p:cNvPr[@name="CoverHeader" or @name="SlideHeader"]]//a:t') as $hdrNode) {
                        $this->assertStringNotContainsString('(', $hdrNode->nodeValue);
                        $this->assertStringNotContainsString(')', $hdrNode->nodeValue);
                    }
                }
            }
            $zip->close();
            @unlink($path);
        }
    }

    public function test_ppt_themes_master_ui_saves_optional_logo_and_displays_badge(): void
    {
        Storage::fake('public');
        Role::firstOrCreate(['name' => RoleHelper::SUPER_ADMIN, 'guard_name' => 'web']);
        $admin = User::factory()->create(['is_default_password' => false]);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);

        $bg = UploadedFile::fake()->createWithContent('bg.png', $this->makePngBytes(64, 36));
        $logo = UploadedFile::fake()->createWithContent('logo.png', $this->makePngBytes(40, 20));

        Livewire::actingAs($admin)
            ->test(PptThemes::class)
            ->set('name', 'Tema Corporate Plus Logo')
            ->set('backgroundImage', $bg)
            ->set('logoFile', $logo)
            ->call('saveTheme')
            ->assertHasNoErrors()
            ->assertSee('Logo');

        $theme = PptTheme::active();
        $this->assertNotNull($theme);
        $this->assertNotNull($theme->logoAbsolutePath());
    }
}

