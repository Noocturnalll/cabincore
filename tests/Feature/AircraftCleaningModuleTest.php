<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Models\AircraftCleaning;
use App\Models\User;
use App\Services\Aiec\StationCapabilityService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AircraftCleaningModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);

        $this->admin = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $this->admin->assignRole(RoleHelper::SUPER_ADMIN);
    }

    public function test_daily_report_page_opens_and_renders_all_tabs(): void
    {
        $this->actingAs($this->admin)
            ->get(route('modules.cleaning.daily-report'))
            ->assertOk()
            ->assertSee('AIEC Report &amp; Capacity Hub', false)
            ->assertSee('Daily Report')
            ->assertSee('Kapasitas &amp; Kapabilitas Station (DCIE)', false)
            ->assertSee('Pivot &amp; Matrix', false)
            ->assertSee('Monitoring Overdue Batik OD (9M-)', false);
    }

    public function test_station_capability_service_returns_matrix_and_metrics(): void
    {
        $caps = StationCapabilityService::getStationCapabilities();
        $this->assertArrayHasKey('CGK', $caps);
        $this->assertArrayHasKey('SUB', $caps);
        $this->assertArrayHasKey('UPG', $caps);
        $this->assertSame(4, $caps['CGK']['dci_cap']);
        $this->assertSame(2, $caps['CGK']['dce_cap']);
        $this->assertSame(2, $caps['SUB']['dce_cap']);

        $metrics = StationCapabilityService::getStationMetrics();
        $this->assertGreaterThan(5, $metrics->count());
    }

    public function test_pivots_and_monthly_trends_generate_clean_data(): void
    {
        AircraftCleaning::create([
            'aircraft_registration' => 'PK-BGF',
            'aircraft_type' => 'B737-800NG',
            'date' => '2026-10-02',
            'station' => 'CGK',
            'shift' => 'Pagi',
            'type' => 'Transit',
            'status' => 'Closed',
            'operator' => 'BATIK AIR',
            'man_power' => 4,
            'man_hour' => 0.5,
        ]);

        $typePivot = StationCapabilityService::getStationTypePivot();
        $this->assertArrayHasKey('matrix', $typePivot);
        $this->assertArrayHasKey('CGK', $typePivot['matrix']);
        $this->assertSame(1, $typePivot['matrix']['CGK']['Transit']);

        $shiftPivot = StationCapabilityService::getStationShiftPivot();
        $this->assertArrayHasKey('matrix', $shiftPivot);
        $this->assertArrayHasKey('CGK', $shiftPivot['matrix']);
        $this->assertSame(1, $shiftPivot['matrix']['CGK']['Pagi']);

        $trends = StationCapabilityService::getMonthlyTrendPivot();
        $this->assertCount(5, $trends);
    }

    public function test_batik_od_overdue_monitoring_identifies_jobs(): void
    {
        $overdue = StationCapabilityService::getBatikOdOverdueMonitoring();
        $this->assertNotEmpty($overdue);
        $this->assertTrue(collect($overdue)->pluck('reg')->contains('9M-LRP') || collect($overdue)->pluck('reg')->contains('9M-LDJ'));
    }

    public function test_aiec_importer_reads_full_32_column_headers_and_renders_daily_report(): void
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('AIEC');

        $mpHeaders = [];
        for ($i = 1; $i <= 15; $i++) {
            $mpHeaders[] = 'MP '.$i;
        }

        $headers = [
            'DATE', 'OPERATOR', 'A/C TYPE', 'A/C REG', 'A/C STATUS', 'STA', 'SHIFT',
            'TASK TYPE', 'DOC TYPE', 'STATUS', 'NO. DOC', 'CLEANING TYPE',
            'START PERFORM', 'FINISH PERFORM', ...$mpHeaders,
            'TOTAL MP', 'INDIVIDUAL MHRS', 'ACTUAL MHRS',
        ];

        $row = [
            '2026-10-14', 'BATIK AIR', 'A320', 'PK-BKF', 'RON', 'CGK', 'MALAM',
            'CLEANING', 'AIEC', 'CLOSE', 'AIEC-2026-999', 'DCI',
            '22:00', '23:30',
            '231001', '231002', '231003', '231004', '231005',
            '231006', '231007', '231008', '231009', '231010',
            '231011', '231012', '231013', '231014', '231015',
            15, 1.50, 22.50,
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($row, null, 'A2');

        $tmpFile = tempnam(sys_get_temp_dir(), 'aiec_test_').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tmpFile);

        try {
            $stats = app(\App\Services\Aiec\AiecReportImporter::class)->import($tmpFile, false, 'xlsx');
            $this->assertSame(1, $stats['saved']);
        } finally {
            @unlink($tmpFile);
        }

        $saved = AircraftCleaning::where('ref_no', 'AIEC-2026-999')->first();
        $this->assertNotNull($saved);
        $this->assertSame('AIEC', $saved->doc_type);
        $this->assertSame('DCI', $saved->type);
        $this->assertSame(15, (int) $saved->man_power);
        $this->assertEquals(1.5, (float) $saved->individual_mhrs);
        $this->assertEquals(22.5, (float) $saved->man_hour);
        $this->assertSame('231001', $saved->mp_1);
        $this->assertSame('231015', $saved->mp_15);

        $this->actingAs($this->admin)
            ->get(route('modules.cleaning.daily-report', ['mainTab' => 'logs']))
            ->assertOk()
            ->assertSee('AIEC-2026-999')
            ->assertSee('231015')
            ->assertSee('INDIVIDUAL MHRS')
            ->assertSee('ACTUAL MHRS');
    }

    public function test_aiec_wo_doc_type_no_doc_and_gci_general_appear_across_cleaning_modules(): void
    {
        AircraftCleaning::create([
            'aircraft_registration' => 'PK-LEG',
            'aircraft_type' => 'B737-800NG',
            'date' => '2026-10-13',
            'station' => 'SUB',
            'shift' => 'Pagi',
            'type' => 'General',
            'status' => 'Closed',
            'doc_type' => 'AIEC',
            'ref_no' => 'LEG-100',
        ]);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('SEP');

        $headers = [
            'DATE', 'OPERATOR', 'A/C TYPE', 'A/C REG', 'A/C STATUS', 'STA', 'SHIFT',
            'TASK TYPE', 'DOC TYPE', 'STATUS', 'NO. DOC', 'ACTION TAKEN / REASON',
            'START PERFORM', 'FINISH PERFORM', 'MP 1',
        ];

        $sheet->fromArray(['DAILY REPORT AIEC 2026'], null, 'A1');
        $sheet->fromArray($headers, null, 'A2');
        $sheet->fromArray(['2026-10-14', 'BATIK AIR', 'A320', 'PK-DCI', 'RON', 'CGK', 'MALAM', 'SCHEDULE', 'WO', 'CLOSED', 2327343.0, 'DCI', '22:00', '23:30', 250409], null, 'A3');
        $sheet->fromArray(['2026-10-14', 'BATIK AIR', 'A320', 'PK-DCE', 'RON', 'CGK', 'PAGI', 'SCHEDULE', 'w.o.', 'CLOSED', 2325418.0, 'DCE', '08:00', '09:30', 250409], null, 'A4');
        $sheet->fromArray(['2026-10-14', 'LION AIR', 'B737', 'PK-GEN', 'RON', 'UPG', 'SIANG', 'UNSCHEDULE', 'N/A', 'CLOSED', 'JT-748', 'GENERAL', '12:00', '13:00', 250409], null, 'A5');

        $tmpFile = tempnam(sys_get_temp_dir(), 'aiec_wo_').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tmpFile);

        try {
            $stats = app(\App\Services\Aiec\AiecReportImporter::class)->import($tmpFile, false, 'xlsx');
            $this->assertSame(3, $stats['saved']);
        } finally {
            @unlink($tmpFile);
        }

        $dci = AircraftCleaning::where('aircraft_registration', 'PK-DCI')->first();
        $dce = AircraftCleaning::where('aircraft_registration', 'PK-DCE')->first();
        $gci = AircraftCleaning::where('aircraft_registration', 'PK-GEN')->first();

        $this->assertSame('DCI', $dci?->type);
        $this->assertSame('WO', $dci?->doc_type);
        $this->assertSame('2327343', $dci?->ref_no);

        $this->assertSame('DCE', $dce?->type);
        $this->assertSame('WO', $dce?->doc_type);
        $this->assertSame('2325418', $dce?->ref_no);

        $this->assertSame('GCI', $gci?->type);
        $this->assertNull($gci?->doc_type);
        $this->assertSame('JT-748', $gci?->ref_no);

        $this->actingAs($this->admin)
            ->get(route('modules.cleaning.deep', ['tab' => 'dci']))
            ->assertOk()
            ->assertSee('DOC TYPE')
            ->assertSee('NO. DOC')
            ->assertSee('WO')
            ->assertSee('2327343');

        $this->actingAs($this->admin)
            ->get(route('modules.cleaning.deep', ['tab' => 'dce']))
            ->assertOk()
            ->assertSee('WO')
            ->assertSee('2325418');

        $this->actingAs($this->admin)
            ->get(route('modules.cleaning.general-cleaning', ['tab' => 'gci']))
            ->assertOk()
            ->assertSee('PK-GEN')
            ->assertSee('PK-LEG');

        $this->actingAs($this->admin)
            ->get(route('modules.cleaning.daily-report', ['mainTab' => 'logs', 'cleaningType' => 'GCI']))
            ->assertOk()
            ->assertSee('PK-GEN')
            ->assertSee('PK-LEG');
    }
}
