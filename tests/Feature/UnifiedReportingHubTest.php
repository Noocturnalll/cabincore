<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\AircraftCleaning\DailyReport as AiecDailyReport;
use App\Livewire\Modules\DailyReport\Index as DailyReportIndex;
use App\Livewire\Modules\Reporting\Index as ReportingIndex;
use App\Models\AircraftCleaning;
use App\Models\CmlLog;
use App\Models\Division;
use App\Models\DmiLog;
use App\Models\Employee;
use App\Models\NsrdiLog;
use App\Models\RoleTier;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Reporting\ReportingStationStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UnifiedReportingHubTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => RoleHelper::SUPER_ADMIN, 'guard_name' => 'web']);
        foreach (['menu.production', 'menu.painting', 'menu.cleaning'] as $perm) {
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

    private function seedDivisionManpower(): void
    {
        $divCabin = Division::create(['name' => 'Cabin', 'status' => 'Aktif']);
        $divPainting = Division::create(['name' => 'Painting', 'status' => 'Aktif']);
        $divAiec = Division::create(['name' => 'AIEC', 'status' => 'Aktif']);

        // CBM MP at CGK, SUB, DPS
        Employee::create(['nik' => 'CBM-01', 'name' => 'CBM CGK', 'division_id' => $divCabin->id, 'station' => 'CGK', 'status' => 'Aktif']);
        Employee::create(['nik' => 'CBM-02', 'name' => 'CBM SUB', 'division_id' => $divCabin->id, 'station' => 'SUB', 'status' => 'Aktif']);
        Employee::create(['nik' => 'CBM-03', 'name' => 'CBM DPS', 'division_id' => $divCabin->id, 'station' => 'DPS', 'status' => 'Aktif']);
        // Resigned employee at BPN should NOT count as active MP
        Employee::create(['nik' => 'CBM-04', 'name' => 'CBM Resign', 'division_id' => $divCabin->id, 'station' => 'BPN', 'status' => 'Resign']);

        // Painting MP ONLY at CGK & HLP
        Employee::create(['nik' => 'PNT-01', 'name' => 'Paint CGK', 'division_id' => $divPainting->id, 'station' => 'CGK', 'status' => 'Aktif']);
        Employee::create(['nik' => 'PNT-02', 'name' => 'Paint HLP', 'division_id' => $divPainting->id, 'station' => 'HLP', 'status' => 'Aktif']);

        // AIEC MP ONLY at CGK & KNO
        Employee::create(['nik' => 'AIEC-01', 'name' => 'AIEC CGK', 'division_id' => $divAiec->id, 'station' => 'CGK', 'status' => 'Aktif']);
        Employee::create(['nik' => 'AIEC-02', 'name' => 'AIEC KNO', 'division_id' => $divAiec->id, 'station' => 'KNO', 'status' => 'Aktif']);
    }

    public function test_sta_list_only_includes_stations_with_active_mp_for_each_division(): void
    {
        $this->seedDivisionManpower();
        $service = app(ReportingStationStatusService::class);
        $date = '2026-11-20';

        $cbm = $service->statusForDivision('cbm', $date);
        $cbmCodes = collect($cbm['stations'])->pluck('code')->all();
        $this->assertEqualsCanonicalizing(['CGK', 'SUB', 'DPS'], $cbmCodes);
        $this->assertNotContains('BPN', $cbmCodes);
        $this->assertNotContains('KNO', $cbmCodes);

        $painting = $service->statusForDivision('painting', $date);
        $paintingCodes = collect($painting['stations'])->pluck('code')->all();
        $this->assertEqualsCanonicalizing(['CGK', 'HLP'], $paintingCodes);
        $this->assertNotContains('DPS', $paintingCodes);
        $this->assertNotContains('KNO', $paintingCodes);

        $aiec = $service->statusForDivision('aiec', $date);
        $aiecCodes = collect($aiec['stations'])->pluck('code')->all();
        $this->assertEqualsCanonicalizing(['CGK', 'KNO'], $aiecCodes);
        $this->assertNotContains('HLP', $aiecCodes);
        $this->assertNotContains('DPS', $aiecCodes);
    }

    public function test_sta_indicators_turn_green_when_reported_and_stay_red_when_missing(): void
    {
        $this->seedDivisionManpower();
        $admin = $this->createSuperAdmin();
        $date = '2026-11-20';

        // Initially all red in CBM
        $service = app(ReportingStationStatusService::class);
        $initialCbm = $service->statusForDivision('cbm', $date);
        $this->assertSame(0, $initialCbm['reported_count']);
        $this->assertSame(3, $initialCbm['missing_count']);

        // Submit CBM WO for CGK via Reporting Hub
        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->set('activeDivision', 'cbm')
            ->set('reportDate', $date)
            ->set('reportType', 'wo')
            ->set('aircraftRegistration', 'PK-LUV')
            ->set('docNumber', 'WO-HUB-01')
            ->set('station', 'CGK')
            ->set('description', 'Replaced cabin reading light')
            ->call('submitReport')
            ->assertHasNoErrors()
            ->assertSeeHtml('data-sta-code="CGK"')
            ->assertSeeHtml('data-sta-status="green"')
            ->assertSeeHtml('data-sta-code="SUB"')
            ->assertSeeHtml('data-sta-status="red"');

        $afterCbm = $service->statusForDivision('cbm', $date);
        $this->assertSame(1, $afterCbm['reported_count']);
        $this->assertSame(2, $afterCbm['missing_count']);
        $this->assertTrue(WoLog::where('wo_number', 'WO-HUB-01')->exists());

        // Switch to Painting tab and submit Painting report for HLP
        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->call('setDivision', 'painting')
            ->set('reportDate', $date)
            ->set('paintingAircraftRegistration', 'PK-PNT')
            ->set('paintingDocNumber', 'NSRDI-PNT-77')
            ->set('paintingStation', 'HLP')
            ->set('paintingJobType', 'Paint Peel Off (PPO)')
            ->set('paintingDescription', 'Radome peel off touch-up')
            ->call('submitPaintingReport')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('nsrdi_logs', [
            'nsrdi_number' => 'NSRDI-PNT-77',
            'category' => 'PAINTING',
            'act_station' => 'HLP',
            'import_source' => 'reporting',
            'is_submitted' => 1,
        ]);

        $afterPainting = $service->statusForDivision('painting', $date);
        $paintingByCode = collect($afterPainting['stations'])->keyBy('code');
        $this->assertTrue($paintingByCode['HLP']['has_data']);
        $this->assertFalse($paintingByCode['CGK']['has_data']);

        // Switch to AIEC tab and submit AIEC report for KNO
        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->call('setDivision', 'aiec')
            ->set('reportDate', $date)
            ->set('aiecAircraftRegistration', 'PK-CLN')
            ->set('aiecStation', 'KNO')
            ->set('aiecShift', 'Malam')
            ->set('aiecCleaningType', 'DCI')
            ->set('aiecAcStatus', 'RON')
            ->set('aiecManPower', 5)
            ->set('aiecManHour', 3.5)
            ->call('submitAiecReport')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('aircraft_cleanings', [
            'aircraft_registration' => 'PK-CLN',
            'station' => 'KNO',
            'type' => 'DCI',
            'import_source' => 'reporting',
        ]);

        $afterAiec = $service->statusForDivision('aiec', $date);
        $aiecByCode = collect($afterAiec['stations'])->keyBy('code');
        $this->assertTrue($aiecByCode['KNO']['has_data']);
        $this->assertFalse($aiecByCode['CGK']['has_data']);
    }

    public function test_aiec_csv_import_through_reporting_hub_marks_sta_green_and_aiec_daily_report_has_no_import(): void
    {
        $this->seedDivisionManpower();
        $admin = $this->createSuperAdmin();
        $date = '2026-11-20';

        // AIEC Daily Report should no longer expose Import modal/button (centralized in Reporting)
        Livewire::actingAs($admin)
            ->test(AiecDailyReport::class)
            ->assertDontSee('Import Data AIEC')
            ->assertDontSee('isImportModalOpen')
            ->assertSee('Input / Import Reporting');

        // Import CSV via Reporting Hub AIEC tab
        $csvContent = implode("\n", [
            'DATE,A/C REG,A/C TYPE,OPERATOR,STA,SHIFT,ACTION TAKEN / REASON,A/C STATUS,TASK TYPE,NO. DOC,STATUS,TOTAL MP,ACTUAL MHRS',
            '2026-11-20,PK-IMP,B737-800,Lion Air,CGK,Malam,DCI,RON,DCI,DOC-AIEC-1,Closed,6,4.0',
        ]);
        $csvFile = UploadedFile::fake()->createWithContent('aiec_report.csv', $csvContent);

        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->call('setDivision', 'aiec')
            ->set('reportDate', $date)
            ->set('aiecImportFile', $csvFile)
            ->call('importAiecExcel')
            ->assertHasNoErrors();

        $this->assertTrue(AircraftCleaning::where('aircraft_registration', 'PK-IMP')->where('station', 'CGK')->exists());

        $status = app(ReportingStationStatusService::class)->statusForDivision('aiec', $date);
        $byCode = collect($status['stations'])->keyBy('code');
        $this->assertTrue($byCode['CGK']['has_data']);
        $this->assertFalse($byCode['KNO']['has_data']);
    }

    public function test_aiec_user_with_menu_cleaning_can_access_reporting_and_view_only_cannot_write(): void
    {
        $this->seedDivisionManpower();

        Permission::firstOrCreate(['name' => 'menu.cleaning', 'guard_name' => 'web']);
        $cleaningRole = Role::firstOrCreate(['name' => 'PIC AIEC Test', 'guard_name' => 'web']);
        $cleaningRole->givePermissionTo('menu.cleaning');

        $aiecUser = User::factory()->create([
            'status' => 'Aktif',
            'is_default_password' => false,
            'station' => 'CGK',
        ]);
        $aiecUser->assignRole($cleaningRole);

        $this->actingAs($aiecUser)
            ->get(route('modules.reporting', ['division' => 'aiec']))
            ->assertStatus(200)
            ->assertSee('Reporting Hub');

        // View-only user cannot submit Painting/AIEC reports
        $viewOnlyRole = Role::firstOrCreate(['name' => 'Observer Painting', 'guard_name' => 'web']);
        $viewOnlyRole->givePermissionTo('menu.cleaning');
        RoleTier::create([
            'role_id' => $viewOnlyRole->id,
            'tier_level' => 1,
            'tier_name' => 'Observer',
            'is_view_only' => true,
            'sta_scope_mode' => RoleTier::SCOPE_ASSIGNED_STA,
        ]);

        $viewer = User::factory()->create([
            'status' => 'Aktif',
            'is_default_password' => false,
            'station' => 'CGK',
        ]);
        $viewer->assignRole($viewOnlyRole);

        Livewire::actingAs($viewer)
            ->test(ReportingIndex::class)
            ->call('setDivision', 'aiec')
            ->set('reportDate', '2026-11-20')
            ->set('aiecAircraftRegistration', 'PK-BLK')
            ->set('aiecStation', 'CGK')
            ->call('submitAiecReport')
            ->assertForbidden();
    }

    /**
     * @param  array<string, array<int, array<int, mixed>>>  $sheets
     */
    private function makeUploadedXlsx(string $filename, array $sheets): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $first = true;
        foreach ($sheets as $title => $rows) {
            $ws = $first ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $first = false;
            $ws->setTitle($title);
            $ws->fromArray($rows, null, 'A1');
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'rp_test_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);
        $content = (string) file_get_contents($tmpPath);
        @unlink($tmpPath);

        return UploadedFile::fake()->createWithContent($filename, $content);
    }

    public function test_cbm_excel_templates_and_multi_sheet_workbook_import_through_reporting_hub(): void
    {
        $this->seedDivisionManpower();
        $admin = $this->createSuperAdmin();
        $date = '2026-11-20';

        $xlsxFile = $this->makeUploadedXlsx('cbm_production.xlsx', [
            'WO' => [
                ['TITLE BANNER'],
                ['DATE', 'AIRCRAFT REGISTRATION', 'WO NUMBER', 'WORK GROUP', 'DESCRIPTION', 'PLAN STATION', 'ACT STATION', 'STATUS', 'ACTION TAKEN / REASON', 'HOLD CODE'],
                ['20/11/2026', 'PK-LUV', 'WO-TMPL-01', 'CBM', 'SEAT 12A RECLINE INOP', 'CGK', 'CGK', 'Closed', 'REPLACED LOCK', ''],
            ],
            'DMI CBM' => [
                ['INPUT DATE', 'REG', 'DMI NO', 'DMI DESCRIPTION', 'STA', 'STATUS DMI', 'PLAN DATE'],
                ['2026-11-20', 'PK-LUV', 'DMI-TMPL-01', 'OVERHEAD BIN LATCH', 'SUB', 'Closed', '2026-11-20'],
            ],
            'NSRDI' => [
                ['PLAN DATE', 'AIRCRAFT REGISTRATION', 'NSRDI NUMBER', 'DESCRIPTION', 'CATEGORY', 'ACT STATION', 'STATUS'],
                ['2026-11-20', 'PK-LUV', 'NLA099881', 'CARPET AISLE WORN', 'CBM', 'DPS', 'Closed'],
            ],
            'DAILY REPORT' => [
                ['DATE', 'A/C REG', 'STA', 'DOC TYPE', 'TASK TYPE', 'NO.DOC', 'ACTION TAKEN / REASON', 'STATUS'],
                ['2026-11-20', 'PK-LUV', 'CGK', 'CML', 'DBI', 'C099881', 'PERFORMED BEAUTIFICATION INSPECTION DAILY CHECK', 'CLOSED'],
            ],
        ]);

        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->set('activeDivision', 'cbm')
            ->set('reportDate', $date)
            ->set('cbmImportFile', $xlsxFile)
            ->call('importCbmExcel')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', '')
            ->assertSeeHtml('data-sta-code="CGK"')
            ->assertSeeHtml('data-sta-status="green"');

        $this->assertTrue(WoLog::where('wo_number', 'WO-TMPL-01')->where('act_station', 'CGK')->exists());
        $this->assertTrue(DmiLog::where('dmi_number', 'DMI-TMPL-01')->where('act_station', 'SUB')->exists());
        $this->assertTrue(NsrdiLog::where('nsrdi_number', 'NLA099881')->where('act_station', 'DPS')->exists());
        $this->assertTrue(CmlLog::where('kind', 'DBI')->where('no_doc', 'C099881')->where('station', 'CGK')->exists());

        $status = app(ReportingStationStatusService::class)->statusForDivision('cbm', $date);
        $this->assertSame(3, $status['reported_count']);
    }

    public function test_painting_multisheet_xlsx_import_with_aliases_and_dmy_date_through_reporting_hub(): void
    {
        $this->seedDivisionManpower();
        $admin = $this->createSuperAdmin();
        $date = '2026-11-20';

        $xlsxFile = $this->makeUploadedXlsx('painting_report.xlsx', [
            'Summary' => [
                ['SUMMARY REPORT OF AIRCRAFT PAINTING'],
                ['Total Jobs', '1'],
            ],
            'Data Painting' => [
                ['Date', 'OPERATOR', 'A/C TYPE', 'A/C REG', 'A/C Status', 'STATION', 'SHIFT', 'TASK TYPE', 'DOC TYPE', 'DOC NUMBER', 'STATUS', 'DEFECT FINDING', 'ACTION TAKEN', 'START', 'FINISH', 'MP 1'],
                ['20/11/2026', 'BATIK AIR', 'A320', 'PK-LAM', 'RON', 'CGK', 'NIGHT', 'UNSCHEDULE', 'CML', 'C900111', 'CLOSED', 'NOSE CONE PAINT PEEL OFF', 'REPAINT NOSE CONE', '21:00', '23:00', '83102118'],
            ],
        ]);

        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->call('setDivision', 'painting')
            ->set('reportDate', $date)
            ->set('paintingImportFile', $xlsxFile)
            ->call('importPaintingExcel')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', '')
            ->assertSeeHtml('data-sta-code="CGK"')
            ->assertSeeHtml('data-sta-status="green"');

        $this->assertDatabaseHas('nsrdi_logs', [
            'category' => 'PAINTING',
            'nsrdi_number' => 'C900111',
            'aircraft_registration' => 'PK-LAM',
            'act_station' => 'CGK',
            'plan_date' => $date,
        ]);
    }

    public function test_aiec_multisheet_xlsx_import_with_dec_nov_sheets_through_reporting_hub(): void
    {
        $this->seedDivisionManpower();
        $admin = $this->createSuperAdmin();
        $date = '2026-11-20';

        $xlsxFile = $this->makeUploadedXlsx('aiec_multi_2026.xlsx', [
            'MANHOURS' => [
                ['SUMMARY ONLY'],
            ],
            'DEC 26' => [
                ['DAILY REPORT AIEC 2026'],
                ['DATE', 'OPERATOR', 'A/C TYPE', 'A/C REG', 'A/C Status', 'STA', 'SHIFT', 'ACTION TAKEN / REASON', 'NO. DOC', 'STATUS', 'START PERFORM', 'FINISH PERFORM', 'MP 1', 'MP 2'],
                ['20/11/2026', 'LION AIR', 'B737', 'PK-LQP', 'RON', 'CGK', 'MALAM', 'DCI', 'DOC-DEC-1', 'CLOSED', 0.25, 0.2916666667, '250409', '83117667'],
            ],
            'NOV 26' => [
                ['DATE', 'A/C REG', 'OPERATOR', 'STA', 'SHIFT', 'ACTION TAKEN / REASON', 'A/C STATUS', 'TASK TYPE', 'NO. DOC', 'STATUS', 'TOTAL MP', 'ACTUAL MHRS'],
                ['2026-11-20', 'PK-WJY', 'WINGS AIR', 'KNO', 'PAGI', 'TRANSIT', 'TRANSIT', 'UNSCHEDULE', 'IW-901', 'CLOSED', 3, 1.5],
            ],
        ]);

        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->call('setDivision', 'aiec')
            ->set('reportDate', $date)
            ->set('aiecImportFile', $xlsxFile)
            ->call('importAiecExcel')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', '')
            ->assertSeeHtml('data-sta-code="CGK"')
            ->assertSeeHtml('data-sta-status="green"');

        $this->assertTrue(AircraftCleaning::where('aircraft_registration', 'PK-LQP')->where('station', 'CGK')->where('type', 'DCI')->exists());
        $this->assertTrue(AircraftCleaning::where('aircraft_registration', 'PK-WJY')->where('station', 'KNO')->where('type', 'Transit')->exists());

        $status = app(ReportingStationStatusService::class)->statusForDivision('aiec', $date);
        $this->assertSame(2, $status['reported_count']);
    }

    public function test_zero_row_uploads_show_error_message_instead_of_false_success(): void
    {
        $this->seedDivisionManpower();
        $admin = $this->createSuperAdmin();

        $emptyCbm = $this->makeUploadedXlsx('empty_cbm.xlsx', [
            'Sheet1' => [['NOTES'], ['No CBM columns here']],
        ]);
        $emptyPainting = $this->makeUploadedXlsx('empty_painting.xlsx', [
            'Sheet1' => [['NOTES'], ['No Painting columns here']],
        ]);
        $emptyAiec = $this->makeUploadedXlsx('empty_aiec.xlsx', [
            'Sheet1' => [['NOTES'], ['No AIEC columns here']],
        ]);

        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->set('activeDivision', 'cbm')
            ->set('cbmImportFile', $emptyCbm)
            ->call('importCbmExcel')
            ->assertSet('successMessage', '')
            ->assertNotSet('errorMessage', '');

        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->call('setDivision', 'painting')
            ->set('paintingImportFile', $emptyPainting)
            ->call('importPaintingExcel')
            ->assertSet('successMessage', '')
            ->assertNotSet('errorMessage', '');

        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->call('setDivision', 'aiec')
            ->set('aiecImportFile', $emptyAiec)
            ->call('importAiecExcel')
            ->assertSet('successMessage', '')
            ->assertNotSet('errorMessage', '');

        $this->assertSame('local', config('livewire.temporary_file_upload.disk'));
    }

    public function test_cbm_lop_sta_format_import_and_template_download(): void
    {
        $this->seedDivisionManpower();
        $admin = $this->createSuperAdmin();
        $date = '2026-11-22';

        $xlsxFile = $this->makeUploadedXlsx('daily_report_cbm_lop.xlsx', [
            'DAILY REPORT' => [
                [
                    'DATE', 'OPERATOR', 'A/C TYPE', 'REG A/C', 'A/C Status', 'STA', 'SHIFT',
                    'TASK TYPE', 'DOC TYPE', 'STATUS', 'NO. DOC', 'ACTION TAKEN / REASON',
                    'START PERFORM', 'FINISH PERFORM', 'MP 1', 'MP 2', 'MP 3', 'MP 4', 'MP 5',
                    'ACTUAL MP', 'Individual MHRS', 'ACTUAL MH',
                ],
                [
                    $date, 'Super Air Jet', 'A320', 'PK-SJV', 'RON', 'CGK', 'MALAM',
                    'ROUTINE', 'CML', 'CLOSE', '566863', 'PERFORMED DAILY CHECK CARRIED OUT',
                    '23:40', '00:10', 'CBM-01', '', '', '', '',
                    1, 0.5, 0.5,
                ],
                [
                    $date, 'Lion Air', 'B739ER', 'PK-LGP', 'TRANSIT', 'CGK', 'PAGI',
                    'UNROUTINE', 'WO', 'CLOSE', 'WO-LOP-001', 'REPLACED SEAT COVER 12A',
                    '08:00', '09:00', 'CBM-01', 'CBM-02', '', '', '',
                    2, 1.0, 2.0,
                ],
                [
                    $date, 'Batik Air', 'A320', 'PK-BKF', 'RON', 'SUB', 'MALAM',
                    'UNROUTINE', 'DMI', 'CLOSE', 'DMI-LOP-002', 'FIXED TRAY TABLE 14C',
                    '22:00', '22:45', 'CBM-02', '', '', '', '',
                    1, 0.75, 0.75,
                ],
                [
                    $date, 'Batik Air', 'B737-800', 'PK-LZM', 'RON', 'CGK', 'SIANG',
                    'UNROUTINE', 'NSRDI', 'CLOSE', 'NSRDI-LOP-003', 'REPLACED READING LIGHT 08F',
                    '13:30', '14:15', 'CBM-01', '', '', '', '',
                    1, 0.75, 0.75,
                ],
                [
                    $date, 'Wings Air', 'ATR72', 'PK-WFG', 'RON', 'CGK', 'MALAM',
                    'UNROUTINE', 'AFML', 'CLOSE', 'AFML-LOP-004', 'SECURED OVERHEAD HINGE 04A',
                    '21:00', '21:30', 'CBM-01', '', '', '', '',
                    1, 0.5, 0.5,
                ],
            ],
        ]);

        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->set('activeDivision', 'cbm')
            ->set('reportDate', $date)
            ->set('cbmImportFile', $xlsxFile)
            ->call('importCbmExcel')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', '')
            ->call('downloadCbmTemplate')
            ->assertFileDownloaded('Template_Daily_Report_CBM.xlsx')
            ->call('downloadAiecTemplate')
            ->assertFileDownloaded('Template_Daily_Report_AIEC.xlsx')
            ->call('downloadPaintingTemplate')
            ->assertFileDownloaded('Template_Daily_Report_Painting.xlsx');

        $cml = CmlLog::where('no_doc', '566863')->where('aircraft_registration', 'PK-SJV')->first();
        $this->assertNotNull($cml);
        $this->assertSame('Closed', $cml->status);
        $this->assertSame(0.5, (float) $cml->man_hour);

        $afml = CmlLog::where('no_doc', 'AFML-LOP-004')->where('aircraft_registration', 'PK-WFG')->first();
        $this->assertNotNull($afml);
        $this->assertSame('AFML', $afml->doc_type);
        $this->assertSame('Closed', $afml->status);

        $wo = WoLog::where('wo_number', 'WO-LOP-001')->where('aircraft_registration', 'PK-LGP')->first();
        $this->assertNotNull($wo);
        $this->assertSame('Closed', $wo->status);
        $this->assertSame(2, (int) $wo->man_power);
        $this->assertSame(2.0, (float) $wo->man_hour);

        $dmi = DmiLog::where('dmi_number', 'DMI-LOP-002')->where('aircraft_registration', 'PK-BKF')->first();
        $this->assertNotNull($dmi);
        $this->assertSame('Closed', $dmi->status);
        $this->assertSame(0.75, (float) $dmi->man_hour);

        $nsrdi = NsrdiLog::where('nsrdi_number', 'NSRDI-LOP-003')->where('aircraft_registration', 'PK-LZM')->first();
        $this->assertNotNull($nsrdi);
        $this->assertSame('Closed', $nsrdi->status);
        $this->assertSame(0.75, (float) $nsrdi->man_hour);

        // Same 22-column STA format imported into AIEC division
        $aiecStaFile = $this->makeUploadedXlsx('daily_report_aiec_sta.xlsx', [
            'DAILY REPORT' => [
                [
                    'DATE', 'OPERATOR', 'A/C TYPE', 'REG A/C', 'A/C Status', 'STA', 'SHIFT',
                    'TASK TYPE', 'DOC TYPE', 'STATUS', 'NO. DOC', 'ACTION TAKEN / REASON',
                    'START PERFORM', 'FINISH PERFORM', 'MP 1', 'MP 2', 'MP 3', 'MP 4', 'MP 5',
                    'ACTUAL MP', 'Individual MHRS', 'ACTUAL MH',
                ],
                [
                    $date, 'Super Air Jet', 'A320', 'PK-SJV', 'TRANSIT', 'CGK', 'PAGI',
                    'CLEANING', 'AIEC', 'CLOSE', 'AIEC-STA-001', 'TRANSIT CLEANING INTERIOR CARRIED OUT',
                    '07:00', '07:30', 'AIEC-01', 'AIEC-02', '', '', '',
                    2, 0.5, 1.0,
                ],
            ],
        ]);

        Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->call('setDivision', 'aiec')
            ->set('reportDate', $date)
            ->set('aiecImportFile', $aiecStaFile)
            ->call('importAiecExcel')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', '');

        $this->assertTrue(
            AircraftCleaning::where('aircraft_registration', 'PK-SJV')
                ->where('station', 'CGK')
                ->where('type', 'Transit')
                ->exists()
        );
    }

    public function test_reporting_division_upload_panels_are_isolated_and_daily_report_wa_modal_does_not_crash(): void
    {
        $this->seedDivisionManpower();
        $admin = $this->createSuperAdmin();

        $component = Livewire::actingAs($admin)
            ->test(ReportingIndex::class)
            ->assertSeeHtml('reporting-upload-cbm')
            ->assertSeeHtml('cbmDirectChunkUploader')
            ->assertSeeHtml('importCbmExcel')
            ->call('setDivision', 'painting')
            ->assertSeeHtml('reporting-upload-painting')
            ->assertSeeHtml('importPaintingExcel')
            ->call('setDivision', 'aiec')
            ->assertSeeHtml('reporting-upload-aiec')
            ->assertSeeHtml('importAiecExcel');

        $this->assertNotNull($component);

        Livewire::actingAs($admin)
            ->test(DailyReportIndex::class)
            ->call('openWaModal')
            ->assertDispatched('open-wa-report-modal');
    }
}
