<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Aircraft\History;
use App\Livewire\Master\PptThemes;
use App\Livewire\Master\RoleTiers;
use App\Livewire\Modules\DailyReport\Index as DailyReportIndex;
use App\Livewire\Modules\NsrdiLog\Index as NsrdiIndex;
use App\Livewire\Modules\Reporting\Index as ReportingIndex;
use App\Livewire\Modules\WoLog\Index as WoIndex;
use App\Livewire\Modules\Workforce\Dashboard as WorkforceDashboard;
use App\Livewire\Profile\Index as ProfileIndex;
use App\Livewire\Reports\MonthlyReport;
use App\Models\Aircraft;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\JobCategory;
use App\Models\NsrdiLog;
use App\Models\PpoSchedule;
use App\Models\PptTheme;
use App\Models\RoleTier;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Auth\RbacTierService;
use App\Services\Dja\DjaClassifier;
use App\Services\Export\DashboardPptxService;
use App\Services\Hr\AnnualLeaveService;
use App\Services\Kpi\KpiScorecard;
use App\Support\DashboardScope;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use ZipArchive;

class ManagerRevisionsR1ToR12Test extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => RoleHelper::SUPER_ADMIN, 'guard_name' => 'web']);
        foreach ([
            'menu.production', 'menu.painting', 'menu.cleaning', 'kpi.view', 'hr.view',
            'attendance.view', 'security.roles.view', 'master.view', 'profile.view',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
        $role->syncPermissions(Permission::all());

        $user = User::factory()->create([
            'status' => 'Aktif',
            'is_default_password' => false,
            'station' => 'CGK',
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_r1_login_page_contains_no_word_operasional(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $this->assertStringNotContainsString('operasional', strtolower($response->getContent()));
    }

    public function test_r2_dja_classifier_has_no_automatic_keyword_filtering(): void
    {
        $classifier = new DjaClassifier(config('dja'));

        $this->assertSame(DjaClassifier::ACCEPT, $classifier->classify('wo', '72-00', null, 'ENGINE COWLING REPLACEMENT', 'ENGINE')['action']);
        $this->assertSame(DjaClassifier::ACCEPT, $classifier->classify('dmi', '32-10', null, 'LANDING GEAR STRUT', 'MECHANIC')['action']);
        $this->assertSame(DjaClassifier::ACCEPT, $classifier->classify('nsrdi', null, 'CBM', 'CARGO NET')['action']);
        $this->assertSame(DjaClassifier::ACCEPT, $classifier->classify('nsrdi', null, 'PAINTING', 'RADOME PEEL OFF')['action']);
    }

    public function test_r3_and_r12_sidebar_removes_ac_painting_relocates_ppo_and_has_no_ai_sparkles(): void
    {
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertStatus(200);

        $html = $response->getContent();
        $this->assertStringNotContainsString('Aircraft Painting', $html);
        $this->assertStringContainsString('PPO &bull; Paint Peel Off', $html);
        $this->assertStringContainsString('KPI Dashboard', $html);
        $this->assertStringContainsString('Monthly Report', $html);
        $this->assertStringNotContainsString('M9 4.5a.75.75 0 01.721.544', $html);
    }

    public function test_r4_nsrdi_has_cbm_and_painting_category_tabs_that_filter_records(): void
    {
        $admin = $this->createSuperAdmin();
        $activeDate = now()->hour >= 18 ? now()->format('Y-m-d') : now()->subDays(1)->format('Y-m-d');

        NsrdiLog::create([
            'nsrdi_number' => 'NSRDI-CBM-001',
            'aircraft_registration' => 'PK-LUV',
            'category' => 'CBM',
            'description' => 'Seat cushion torn row 10A',
            'plan_date' => $activeDate,
            'report_date' => $activeDate,
            'refresh_date' => $activeDate,
            'status' => 'Open',
        ]);

        NsrdiLog::create([
            'nsrdi_number' => 'NSRDI-PNT-002',
            'aircraft_registration' => 'PK-LUW',
            'category' => 'PAINTING',
            'description' => 'Paint peel off on radome',
            'plan_date' => $activeDate,
            'report_date' => $activeDate,
            'refresh_date' => $activeDate,
            'status' => 'Open',
        ]);

        Livewire::actingAs($admin)
            ->test(NsrdiIndex::class)
            ->call('setTab', 'unplanned')
            ->assertSee('CBM')
            ->assertSee('Painting')
            ->assertSee('NSRDI-CBM-001')
            ->assertDontSee('NSRDI-PNT-002')
            ->call('setCategory', 'PAINTING')
            ->assertSee('NSRDI-PNT-002')
            ->assertDontSee('NSRDI-CBM-001');
    }

    public function test_r5_wo_category_assignment_and_filtering_works(): void
    {
        $admin = $this->createSuperAdmin();
        $today = now()->format('Y-m-d');

        JobCategory::create(['kode' => 'SEAT', 'nama' => 'Seat Maintenance', 'divisi' => 'CBM', 'aktif' => true]);

        $wo1 = WoLog::create([
            'aircraft_registration' => 'PK-LUV',
            'wo_number' => 'WO-CAT-001',
            'wo_category' => 'SEAT',
            'description' => 'Repair seat 05A',
            'date' => $today,
            'refresh_date' => $today,
            'status' => 'Closed',
            'is_submitted' => true,
        ]);

        $wo2 = WoLog::create([
            'aircraft_registration' => 'PK-LUW',
            'wo_number' => 'WO-CAT-002',
            'wo_category' => null,
            'description' => 'Inspect galley latch',
            'date' => $today,
            'refresh_date' => $today,
            'status' => 'Closed',
            'is_submitted' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(WoIndex::class)
            ->set('activeTab', 'unplanned')
            ->set('dateFilter', $today)
            ->call('setWoCategoryFilter', 'SEAT')
            ->assertSee('WO-CAT-001')
            ->assertDontSee('WO-CAT-002')
            ->call('setWoCategoryFilter', '')
            ->call('openCategoryModal', $wo2->id)
            ->set('customWoCategory', 'GALLEY')
            ->call('saveWoCategory');

        $this->assertSame('GALLEY', $wo2->fresh()->wo_category);
    }

    public function test_r6_reporting_submits_into_daily_report_and_daily_report_has_no_import(): void
    {
        $admin = $this->createSuperAdmin();
        $today = now()->format('Y-m-d');

        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->set('reportType', 'wo')
            ->set('reportDate', $today)
            ->set('aircraftRegistration', 'PK-LUV')
            ->set('docNumber', 'WO-REP-999')
            ->set('station', 'CGK')
            ->set('category', 'SEAT')
            ->set('status', 'Closed')
            ->set('description', 'Replaced seat armrest cover 12C')
            ->call('submitReport')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('wo_logs', [
            'wo_number' => 'WO-REP-999',
            'aircraft_registration' => 'PK-LUV',
            'wo_category' => 'SEAT',
            'is_submitted' => 1,
        ]);

        Livewire::actingAs($admin)
            ->test(DailyReportIndex::class)
            ->assertDontSee('Pilih File & Import')
            ->assertDontSee('rawImport')
            ->set('activeTab', 'wo')
            ->set('dateFilter', $today)
            ->assertSee('WO-REP-999');

        $this->assertFalse(Route::has('daily-report.import-raw'));
        $this->assertFalse(Route::has('import.daily-report'));
    }

    public function test_r7_monthly_report_covers_all_8_pic_sections_and_reference_kpis(): void
    {
        $admin = $this->createSuperAdmin();

        Livewire::actingAs($admin)
            ->test(MonthlyReport::class)
            ->set('year', 2026)
            ->set('month', 9)
            ->assertSee('Cabin Dispatch & Reliability')
            ->assertSee('Operations & Surveillance')
            ->assertSee('Production Inspection')
            ->assertSee('Cabin On-Duty Production')
            ->assertSee('Supporting & Training')
            ->assertSee('Station Operations')
            ->assertSee('Aircraft Painting')
            ->assertSee('Aircraft Cleaning')
            ->assertSee('Cabin Dispatch Reliability')
            ->assertSee('Routine Surveillance')
            ->assertSee('NSRDI PN Investigation')
            ->assertSee('CBM Type Rating Training')
            ->assertSee('Batik Air - Long GT Improvement');
    }

    public function test_r8_annual_leave_12_days_carry_over_3_months_and_auto_forfeiture(): void
    {
        $service = app(AnnualLeaveService::class);
        $emp = Employee::create([
            'nik' => 'EMP-LEAVE-01',
            'name' => 'Budi Santoso',
            'station' => 'CGK',
            'join_date' => '2024-01-10',
            'status' => 'Aktif',
        ]);

        // Used 7 days in 2025 -> 5 unused days carry over into Q1 2026 (Jan 1 - Mar 31)
        // Case 1: As of Feb 15, 2026, took 2 days in Feb -> FIFO consumes 2 carry-over, 3 carry-over left + 12 current = 15 available
        $inQ1 = $service->calculateForEmployee(
            $emp,
            2026,
            Carbon::parse('2026-02-15'),
            previousYearUsedOverride: 7,
            currentYearLeaveDates: ['2026-02-05', '2026-02-06'],
        );
        $this->assertSame(12, $inQ1['entitlement']);
        $this->assertSame(5, $inQ1['carried_over_initial']);
        $this->assertSame(2, $inQ1['carried_over_used']);
        $this->assertSame(3, $inQ1['carried_over_remaining']);
        $this->assertSame(0, $inQ1['carried_over_expired']);
        $this->assertSame(15, $inQ1['available_balance']);
        $this->assertFalse($inQ1['is_carry_over_expired']);

        // Case 2: As of Apr 1, 2026 (after 3-month cutoff Mar 31), remaining 3 carried-over days automatically forfeit!
        $afterQ1 = $service->calculateForEmployee(
            $emp,
            2026,
            Carbon::parse('2026-04-01'),
            previousYearUsedOverride: 7,
            currentYearLeaveDates: ['2026-02-05', '2026-02-06'],
        );
        $this->assertTrue($afterQ1['is_carry_over_expired']);
        $this->assertSame(3, $afterQ1['carried_over_expired']);
        $this->assertSame(0, $afterQ1['carried_over_remaining']);
        $this->assertSame(12, $afterQ1['available_balance']);
    }

    public function test_r8_development_top_10_filters_strictly_between_sakit_and_cuti(): void
    {
        $admin = $this->createSuperAdmin();

        Employee::create(['nik' => 'EMP-SICK-01', 'name' => 'Andi Sakit', 'station' => 'CGK', 'status' => 'Aktif']);
        Employee::create(['nik' => 'EMP-CUTI-01', 'name' => 'Citra Cuti', 'station' => 'CGK', 'status' => 'Aktif']);

        AttendanceRecord::create([
            'employee_nik' => 'EMP-SICK-01',
            'employee_name' => 'Andi Sakit',
            'station' => 'CGK',
            'work_date' => '2026-09-10',
            'status_code' => 'S',
            'status_group' => 'sakit',
            'source' => 'manual',
        ]);
        AttendanceRecord::create([
            'employee_nik' => 'EMP-CUTI-01',
            'employee_name' => 'Citra Cuti',
            'station' => 'CGK',
            'work_date' => '2026-09-11',
            'status_code' => 'C',
            'status_group' => 'cuti',
            'source' => 'manual',
        ]);

        Livewire::actingAs($admin)
            ->test(WorkforceDashboard::class)
            ->set('topMonth', '2026-09')
            ->call('setTopCategory', 'sakit')
            ->assertSee('Andi Sakit')
            ->assertDontSee('Citra Cuti')
            ->call('setTopCategory', 'cuti')
            ->assertSee('Citra Cuti')
            ->assertDontSee('Andi Sakit');
    }

    public function test_r9_master_data_multi_tier_view_only_rbac_and_sta_scoping(): void
    {
        $admin = $this->createSuperAdmin();

        // Create View-Only Tier via Master Data UI (no backend code changes)
        Livewire::actingAs($admin)
            ->test(RoleTiers::class)
            ->set('roleName', 'View Only STA Tier 1')
            ->set('tierLevel', 1)
            ->set('tierName', 'Tier 1 Station Observer')
            ->set('isViewOnly', true)
            ->set('staScopeMode', RoleTier::SCOPE_ASSIGNED_STA)
            ->set('selectedPermissions', ['profile.view', 'menu.production'])
            ->call('saveTier')
            ->assertHasNoErrors();

        $viewerStaA = User::factory()->create([
            'status' => 'Aktif',
            'is_default_password' => false,
            'station' => 'SUB',
        ]);
        $viewerStaA->assignRole('View Only STA Tier 1');

        $this->assertTrue(RbacTierService::isViewOnly($viewerStaA));
        $this->assertSame(['SUB'], DashboardScope::for($viewerStaA)->stations);

        Employee::create(['nik' => 'EMP-SUB-1', 'name' => 'Teknisi SUB', 'station' => 'SUB', 'status' => 'Aktif']);
        Employee::create(['nik' => 'EMP-CGK-1', 'name' => 'Teknisi CGK', 'station' => 'CGK', 'status' => 'Aktif']);

        // Profile page strictly scopes employee profiles to SUB (user's STA)
        Livewire::actingAs($viewerStaA)
            ->test(ProfileIndex::class)
            ->assertSee('Teknisi SUB')
            ->assertDontSee('Teknisi CGK');

        // View-Only user is blocked (403) when attempting to submit a report (write mutation)
        Livewire::actingAs($viewerStaA)
            ->test(ReportingIndex::class)
            ->set('reportType', 'wo')
            ->set('reportDate', now()->format('Y-m-d'))
            ->set('aircraftRegistration', 'PK-LUV')
            ->set('docNumber', 'WO-BLOCKED-1')
            ->set('station', 'SUB')
            ->set('description', 'Should be blocked')
            ->call('submitReport')
            ->assertForbidden();
    }

    public function test_r10_ppt_theme_master_data_and_dashboard_pdf_pptx_exports(): void
    {
        Storage::fake('public');
        $admin = $this->createSuperAdmin();

        // Upload company meeting background theme via Master Data UI
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $fakeBg = UploadedFile::fake()->createWithContent('company-bg.png', $pngBytes);

        Livewire::actingAs($admin)
            ->test(PptThemes::class)
            ->set('name', 'Tema Rapat BAT Resmi')
            ->set('primaryColor', '#111827')
            ->set('accentColor', '#DC2626')
            ->set('textColor', '#FFFFFF')
            ->set('backgroundImage', $fakeBg)
            ->set('setAsActive', true)
            ->call('saveTheme')
            ->assertHasNoErrors();

        $activeTheme = PptTheme::active();
        $this->assertNotNull($activeTheme);
        $this->assertSame('Tema Rapat BAT Resmi', $activeTheme->name);

        // Verify Dashboard PDF export still works alongside PPTX
        $pdfRes = $this->actingAs($admin)->get(route('dashboard.export.pdf', ['year' => 2026, 'month' => 9]));
        $pdfRes->assertStatus(200);
        $pdfRes->assertSee('Cabin Maintenance');

        // Verify PPTX generation produces valid OpenXML archive embedding active theme & background media
        $report = app(KpiScorecard::class)->buildMonthlyReport(2026, 9, null);
        $pptxPath = app(DashboardPptxService::class)->generate($report, $activeTheme, 'Semua Station');
        $this->assertFileExists($pptxPath);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($pptxPath) === true);
        $this->assertNotFalse($zip->locateName('ppt/presentation.xml'));
        $this->assertNotFalse($zip->locateName('ppt/slides/slide1.xml'));
        $this->assertNotFalse($zip->locateName('ppt/media/background.png'));
        $this->assertNotFalse($zip->locateName('docProps/core.xml'));
        $this->assertNotFalse($zip->locateName('docProps/app.xml'));
        $this->assertNotFalse($zip->locateName('ppt/presProps.xml'));
        $this->assertNotFalse($zip->locateName('ppt/viewProps.xml'));
        $this->assertNotFalse($zip->locateName('ppt/tableStyles.xml'));
        $themeXml = (string) $zip->getFromName('ppt/theme/theme1.xml');
        $this->assertStringContainsString('Tema Rapat BAT Resmi', $themeXml);
        $this->assertStringContainsString('<a:ea typeface=""/>', $themeXml);
        $this->assertStringContainsString('<a:cs typeface=""/>', $themeXml);

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = (string) $zip->getNameIndex($i);
            if (str_ends_with($entryName, '.xml') || str_ends_with($entryName, '.rels')) {
                $entryXml = (string) $zip->getFromIndex($i);
                $dom = new \DOMDocument;
                $this->assertTrue(@$dom->loadXML($entryXml), "Invalid XML in PPTX part: {$entryName}");
                $this->assertStringNotContainsString('<p:grpSpPr/>', $entryXml, "Self-closing grpSpPr in {$entryName}");
            }
        }
        $zip->close();
        @unlink($pptxPath);

        // Verify HTTP endpoint returns downloadable .pptx
        $pptxRes = $this->actingAs($admin)->get(route('dashboard.export.pptx', ['year' => 2026, 'month' => 9]));
        $pptxRes->assertStatus(200);
        $this->assertStringContainsString('presentationml.presentation', (string) $pptxRes->headers->get('content-type'));
    }

    public function test_r11_ac_history_displays_detailed_exterior_view_with_painting_indicators(): void
    {
        $admin = $this->createSuperAdmin();

        Aircraft::create([
            'registration' => 'PK-EXT',
            'tipe' => 'B737-800',
            'maskapai' => 'Lion Air',
            'status' => 'Aktif',
        ]);

        PpoSchedule::create([
            'ac_reg' => 'PK-EXT',
            'operator' => 'JT',
            'station' => 'CGK',
            'plan_date' => now()->format('Y-m-d'),
            'year' => (int) now()->year,
            'quarter' => (int) ceil(now()->month / 3),
            'week_number' => (int) now()->weekOfYear,
            'slot' => 'RON',
            'component_area' => PpoSchedule::AREA_ENGINE_COWLING,
            'work_scope' => 'Repainting Engine #1 fan cowling peel off',
            'severity' => 'Major',
            'status' => 'IN_PROGRESS',
        ]);

        NsrdiLog::create([
            'nsrdi_number' => 'NSRDI-EXT-01',
            'aircraft_registration' => 'PK-EXT',
            'category' => 'PAINTING',
            'description' => 'Upper wing surface paint peel off near leading edge',
            'plan_date' => now()->format('Y-m-d'),
            'report_date' => now()->format('Y-m-d'),
            'status' => 'Open',
        ]);

        Livewire::actingAs($admin)
            ->test(History::class)
            ->call('selectAircraft', 'PK-EXT')
            ->assertSee('Denah Eksterior')
            ->assertSee('Landing Gear')
            ->assertSee('Fuselage')
            ->assertSee('Empennage')
            ->assertSee('Wings')
            ->assertSee('Powerplant')
            ->assertSee('Nose / Radome')
            ->assertSee('Belly / Belly Fairing')
            ->assertSee('Tail Cone')
            ->assertSee('Upper Wing Surface')
            ->assertSee('Engine Cowling')
            ->assertSee('Engine Inlet')
            ->assertSee('PAINT 1')
            ->call('selectExteriorArea', 'cowling')
            ->assertSee('Repainting Engine #1 fan cowling peel off')
            ->assertDontSee('Upper wing surface paint peel off');
    }
}
