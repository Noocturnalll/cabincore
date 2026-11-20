<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\AircraftCleaning\DailyReport as AiecDailyReport;
use App\Livewire\Modules\Reporting\Index as ReportingIndex;
use App\Models\AircraftCleaning;
use App\Models\Division;
use App\Models\Employee;
use App\Models\RoleTier;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Reporting\ReportingStationStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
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
            ->set('aiecImportTargetSheet', 'ALL')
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
}
