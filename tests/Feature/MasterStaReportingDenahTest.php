<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Master\CbmStations;
use App\Livewire\Modules\Reporting\Index as ReportingIndex;
use App\Models\AircraftCleaning;
use App\Models\CbmStation;
use App\Models\User;
use App\Services\Reporting\ReportingStationStatusService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MasterStaReportingDenahTest extends TestCase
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
            'station' => 'CGK',
        ]);
        $this->admin->assignRole(RoleHelper::SUPER_ADMIN);
    }

    public function test_aiec_22_column_import_handles_newlines_formulas_daily_report_sheet_and_no_target_sheet_ui(): void
    {
        $book = new Spreadsheet;

        $summarySheet = $book->getActiveSheet();
        $summarySheet->setTitle('SUMMARY');
        $summarySheet->setCellValue('A1', 'SUMMARY OVERVIEW');

        $reportSheet = $book->createSheet();
        $reportSheet->setTitle('DAILY REPORT');

        $headers = [
            'DATE', 'OPERATOR', 'A/C TYPE', "REG\nA/C", 'A/C Status', 'STA', 'SHIFT',
            'TASK TYPE', 'DOC TYPE', 'STATUS', 'NO. DOC', "ACTION TAKEN/\nREASON",
            'START PERFORM', 'FINISH PERFORM', 'MP 1', 'MP 2', 'MP 3', 'MP 4', 'MP 5',
            'ACTUAL MP', 'Individual MHRS', 'ACTUAL MH',
        ];
        $reportSheet->fromArray($headers, null, 'A2');

        // Row 3: general cleaning description + AIEC doc_type + explicit Excel formula ACTUAL MP
        $reportSheet->fromArray([
            '03-Dec-26', 'Super Air Jet', 'A320', 'PK-SJV', 'RON', 'CGK', 'MALAM',
            'CLEANING', 'AIEC', 'CLOSE', 'AIEC-001', 'Vacuum and wiping cabin floor',
            '22:00', '23:00', '23100101', '23100102', '', '', '',
            '', 1.0, 2.0,
        ], null, 'A3');
        $reportSheet->setCellValueExplicit('T3', '=COUNTA(O3:S3)', DataType::TYPE_FORMULA);

        // Row 4: explicit Excel formula date referencing A3 + TRANSIT A/C Status with DOC TYPE = CLEANING
        $reportSheet->fromArray([
            '', 'Batik Air', 'B737-800', 'PK-LZM', 'TRANSIT', 'SUB', 'PAGI',
            'ROUTINE', 'CLEANING', 'CLOSE', 'AIEC-002', 'Quick cabin sweep and tidy up',
            '08:00', '08:30', '23100103', '', '', '', '',
            1, 0.5, 0.5,
        ], null, 'A4');
        $reportSheet->setCellValueExplicit('A4', '=A3', DataType::TYPE_FORMULA);

        $tmpPath = tempnam(sys_get_temp_dir(), 'aiec22_').'.xlsx';
        (new Xlsx($book))->save($tmpPath);
        $uploaded = UploadedFile::fake()->createWithContent('daily_report_aiec_22col.xlsx', (string) file_get_contents($tmpPath));
        @unlink($tmpPath);

        Livewire::actingAs($this->admin)
            ->test(ReportingIndex::class)
            ->call('setDivision', 'aiec')
            ->assertDontSee('Target Sheet Excel')
            ->set('reportDate', '2026-12-03')
            ->set('aiecImportFile', $uploaded)
            ->call('importAiecExcel')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', '');

        $row1 = AircraftCleaning::where('aircraft_registration', 'PK-SJV')->where('station', 'CGK')->first();
        $this->assertNotNull($row1);
        $this->assertSame('2026-12-03', substr((string) $row1->date, 0, 10));
        $this->assertSame('General', $row1->type);
        $this->assertSame(2, (int) $row1->man_power);
        $this->assertEquals(2.0, (float) $row1->man_hour);

        $row2 = AircraftCleaning::where('aircraft_registration', 'PK-LZM')->where('station', 'SUB')->first();
        $this->assertNotNull($row2);
        $this->assertSame('2026-12-03', substr((string) $row2->date, 0, 10));
        $this->assertSame('Transit', $row2->type);
        $this->assertSame(1, (int) $row2->man_power);
        $this->assertEquals(0.5, (float) $row2->man_hour);
    }

    public function test_master_sta_division_checkboxes_control_reporting_denah_per_division(): void
    {
        $createStation = function (string $code, string $name, string $korhub, bool $cbm, bool $painting, bool $aiec): void {
            Livewire::actingAs($this->admin)
                ->test(CbmStations::class)
                ->call('openCreateModal')
                ->set('station_code', $code)
                ->set('station_name', $name)
                ->set('korhub', $korhub)
                ->set('has_cbm', $cbm)
                ->set('is_painting_hub', $painting)
                ->set('has_aiec', $aiec)
                ->set('status', 'Aktif')
                ->call('save')
                ->assertHasNoErrors();
        };

        $createStation('CGK', 'Soekarno-Hatta', RoleHelper::KORHUB_1, true, true, true);
        $createStation('SUB', 'Juanda Surabaya', RoleHelper::KORHUB_3, true, false, true);
        $createStation('DPS', 'Ngurah Rai Bali', RoleHelper::KORHUB_4, true, false, false);
        $createStation('HLP', 'Halim Perdanakusuma', RoleHelper::KORHUB_1, false, true, false);
        $createStation('KNO', 'Kualanamu Medan', RoleHelper::KORHUB_2, false, false, true);
        $createStation('UPG', 'Hasanuddin Makassar', RoleHelper::KORHUB_5, false, false, false);

        $service = app(ReportingStationStatusService::class);
        $date = '2026-12-03';

        $cbmCodes = collect($service->statusForDivision('cbm', $date)['stations'])->pluck('code')->all();
        $paintingCodes = collect($service->statusForDivision('painting', $date)['stations'])->pluck('code')->all();
        $aiecCodes = collect($service->statusForDivision('aiec', $date)['stations'])->pluck('code')->all();

        $this->assertEqualsCanonicalizing(['CGK', 'SUB', 'DPS'], $cbmCodes);
        $this->assertEqualsCanonicalizing(['CGK', 'HLP'], $paintingCodes);
        $this->assertEqualsCanonicalizing(['CGK', 'SUB', 'KNO'], $aiecCodes);

        // Now edit DPS to also enable AIEC and confirm it immediately enters the AIEC denah
        $dps = CbmStation::where('station_code', 'DPS')->firstOrFail();
        Livewire::actingAs($this->admin)
            ->test(CbmStations::class)
            ->call('edit', $dps->id)
            ->set('has_aiec', true)
            ->call('save')
            ->assertHasNoErrors();

        $aiecAfter = collect($service->statusForDivision('aiec', $date)['stations'])->pluck('code')->all();
        $this->assertEqualsCanonicalizing(['CGK', 'SUB', 'KNO', 'DPS'], $aiecAfter);
    }
}
