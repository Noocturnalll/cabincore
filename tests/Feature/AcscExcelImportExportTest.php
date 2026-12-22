<?php

namespace Tests\Feature;

use App\Exports\AcscExport;
use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\AcSurveillance;
use App\Models\AcscAircraftSummary;
use App\Models\AcscCalendarOverride;
use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\AcscInspectionItem;
use App\Models\Division;
use App\Models\User;
use App\Services\Acsc\AcscExcelImporter;
use App\Services\Acsc\AcscInspectionService;
use Database\Seeders\InitialAcscSeeder;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AcscExcelImportExportTest extends TestCase
{
    use RefreshDatabase;

    private function getManagerUser(): User
    {
        $this->seed(RegistryPermissionSeeder::class);

        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'division_id' => Division::firstOrCreate(['name' => 'Cabin'])->id,
        ]);
        $user->assignRole(RoleHelper::MANAGER);

        return $user;
    }

    private function buildSampleExcel(string $path): void
    {
        $spreadsheet = new Spreadsheet;

        $insp = $spreadsheet->getActiveSheet();
        $insp->setTitle('Inspections');
        $insp->fromArray([
            [
                'Tanggal', 'Jam', 'AC Reg', 'Operator', 'AOC', 'Type', 'STA/Sector',
                'Surveyor', 'Skor Total', 'Grade', 'Jml Finding', 'Remarks',
                'Skor COCKPIT', 'Skor CABIN', 'Skor LAVATORIES', 'Skor GALLEYS',
                'Skor DOORS', 'Skor OTHERS', 'Skor EXTERIOR',
            ],
            [
                '2026-12-10', '09:30', 'PK-TST', 'LION AIR', 'LION AIR', 'B737-800NG', 'CGK',
                'Fajar', 78.456, 'C', 2, 'Good check',
                82.5, 74.12, 80, 79, 90, 88, 70.33,
            ],
        ]);

        $findings = $spreadsheet->createSheet();
        $findings->setTitle('Findings');
        $findings->fromArray([
            [
                'Tanggal', 'AC Reg', 'AOC', 'Surveyor', 'Area', 'DOC Type', 'No. Doc',
                'Finding Desc', 'Jml Foto', 'Link Foto (Drive)', 'Foto 1', 'Foto 2', 'Foto 3',
            ],
            [
                '2026-12-10', 'PK-TST', 'LION AIR', 'Fajar', 'CABIN', 'NSRDI', 'NLA001234',
                'Seat 12A torn', 2,
                "https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQr/view\nhttps://drive.google.com/file/d/2ZyXwVuTsRqPoNmLkJi/view",
                'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQr/view',
                'https://drive.google.com/file/d/2ZyXwVuTsRqPoNmLkJi/view',
                '',
            ],
            [
                '2026-12-10', 'PK-TST', 'LION AIR', 'Fajar', 'GALLEYS', 'Additional', '',
                'Waste bin latch loose', 1,
                'https://drive.google.com/file/d/3QrStUvWxYzAbCdEfGh/view',
                '', '', '',
            ],
        ]);

        (new Xlsx($spreadsheet))->save($path);
    }

    public function test_excel_importer_creates_and_updates_without_deleting_existing_items(): void
    {
        $tmpPath = sys_get_temp_dir().'/acsc_import_test_'.uniqid().'.xlsx';
        $this->buildSampleExcel($tmpPath);

        try {
            // Dry run writes nothing
            $this->artisan('acsc:import-excel', ['file' => $tmpPath, '--dry-run' => true])
                ->assertSuccessful()
                ->expectsOutputToContain('inspections_created: 1')
                ->expectsOutputToContain('defects_imported: 2');
            $this->assertSame(0, AcscInspection::count());

            // Pre-create inspection with checklist items to ensure update preserves them
            $existing = AcscInspection::create([
                'ac_reg' => 'PK-TST',
                'operator' => 'LION AIR',
                'aoc' => 'LION AIR',
                'date' => '2026-12-10',
                'score_total' => 50,
                'grade' => 'D',
            ]);
            $existing->items()->create([
                'area' => 'CABIN',
                'item' => 'CARPETS',
                'func' => 4,
                'appearance' => 4,
            ]);

            $stats = app(AcscExcelImporter::class)->import($tmpPath);

            $this->assertSame(0, $stats['inspections_created']);
            $this->assertSame(1, $stats['inspections_updated']);
            $this->assertSame(2, $stats['defects_imported']);
            $this->assertSame(0, $stats['skipped']);

            $existing->refresh();
            $this->assertSame('78.46', (string) $existing->score_total);
            $this->assertSame('C', $existing->grade);
            $this->assertSame(1, $existing->items()->count());
            $this->assertSame(2, $existing->defects()->count());

            $firstDefect = $existing->defects()->orderBy('id')->first();
            $this->assertCount(2, $firstDefect->photos);
            $this->assertSame('1AbCdEfGhIjKlMnOpQr', $firstDefect->photos[0]['drive_id']);
            $this->assertSame('2ZyXwVuTsRqPoNmLkJi', $firstDefect->photos[1]['drive_id']);

            $secondDefect = $existing->defects()->orderByDesc('id')->first();
            $this->assertCount(1, $secondDefect->photos);
            $this->assertSame('3QrStUvWxYzAbCdEfGh', $secondDefect->photos[0]['drive_id']);

            $this->assertSame(1, AcscAircraftSummary::where('ac_reg', 'PK-TST')->count());
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_acsc_export_has_exact_headers_rounded_scores_and_drive_hyperlinks(): void
    {
        $inspection = AcscInspection::create([
            'ac_reg' => 'PK-EXP',
            'operator' => 'BATIK AIR',
            'aoc' => 'BATIK AIR',
            'type' => 'A320-200',
            'sta_sector' => 'CGK',
            'date' => '2026-12-15',
            'surveyor' => 'Dila',
            'remarks' => 'Verified',
            'score_total' => 84.567,
            'grade' => 'B',
            'area_scores' => [
                'COCKPIT' => 90,
                'CABIN' => 75.333,
                'LAVATORIES' => 82.1,
                'GALLEYS' => 88,
                'DOORS' => 95,
                'OTHERS' => 92,
                'EXTERIOR' => 80.5,
            ],
        ]);
        $inspection->defects()->create([
            'area' => 'CABIN',
            'doc_type' => 'NSRDI',
            'no_doc' => 'NBA012345',
            'status' => AcscDefect::STATUS_OPEN,
            'description' => 'Armrest loose',
            'photos' => [
                ['id' => '1DriveTestPhotoId999', 'drive_id' => '1DriveTestPhotoId999'],
            ],
        ]);

        $tmpExport = sys_get_temp_dir().'/acsc_export_test_'.uniqid().'.xlsx';
        $raw = Excel::raw(new AcscExport(dateFrom: '2026-12-01', dateTo: '2026-12-31'), \Maatwebsite\Excel\Excel::XLSX);
        file_put_contents($tmpExport, $raw);

        try {
            $loaded = IOFactory::load($tmpExport);
            $this->assertSame(['Inspections', 'Findings'], $loaded->getSheetNames());

            $inspSheet = $loaded->getSheetByName('Inspections');
            $inspHeaders = $inspSheet->rangeToArray('A1:S1', null, true, false, false)[0];
            $this->assertSame([
                'Tanggal', 'Jam', 'AC Reg', 'Operator', 'AOC', 'Type', 'STA/Sector',
                'Surveyor', 'Skor Total', 'Grade', 'Jml Finding', 'Remarks',
                'Skor COCKPIT', 'Skor CABIN', 'Skor LAVATORIES', 'Skor GALLEYS',
                'Skor DOORS', 'Skor OTHERS', 'Skor EXTERIOR',
            ], $inspHeaders);
            $this->assertSame('PK-EXP', $inspSheet->getCell('C2')->getValue());
            $this->assertEquals(84.57, $inspSheet->getCell('I2')->getValue());
            $this->assertEquals(75.33, $inspSheet->getCell('N2')->getValue());
            $this->assertEquals(1, $inspSheet->getCell('K2')->getValue());

            $findSheet = $loaded->getSheetByName('Findings');
            $findHeaders = $findSheet->rangeToArray('A1:M1', null, true, false, false)[0];
            $this->assertSame([
                'Tanggal', 'AC Reg', 'AOC', 'Surveyor', 'Area', 'DOC Type', 'No. Doc',
                'Finding Desc', 'Jml Foto', 'Link Foto (Drive)', 'Foto 1', 'Foto 2', 'Foto 3',
            ], $findHeaders);
            $expectedUrl = 'https://drive.google.com/file/d/1DriveTestPhotoId999/view';
            $this->assertSame($expectedUrl, $findSheet->getCell('K2')->getValue());
            $this->assertSame($expectedUrl, $findSheet->getCell('K2')->getHyperlink()->getUrl());
        } finally {
            @unlink($tmpExport);
        }
    }

    public function test_livewire_export_excel_downloads_filtered_workbook(): void
    {
        $user = $this->getManagerUser();
        AcscInspection::create([
            'ac_reg' => 'PK-DL1',
            'operator' => 'LION AIR',
            'aoc' => 'LION AIR',
            'date' => '2026-12-05',
            'score_total' => 81,
            'grade' => 'B',
        ]);

        Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->set('historyDateFrom', '2026-12-01')
            ->set('historyDateTo', '2026-12-21')
            ->call('exportExcel')
            ->assertFileDownloaded('ACSC_Export_01-Dec-26_to_21-Dec-26.xlsx');
    }

    public function test_drive_only_photo_is_visible_in_detail_and_preserved_on_edit(): void
    {
        $user = $this->getManagerUser();
        $driveId = '1DriveOnlyPhotoIdABC';

        $inspection = AcscInspection::create([
            'ac_reg' => 'PK-DRV',
            'operator' => 'SUPER AIR JET',
            'aoc' => 'SUPER AIR JET',
            'date' => '2026-12-11',
            'score_total' => 88,
            'grade' => 'B',
            'area_scores' => ['CABIN' => 88],
        ]);
        $inspection->defects()->create([
            'area' => 'CABIN',
            'doc_type' => 'NSRDI',
            'no_doc' => 'NSAJ999999',
            'status' => AcscDefect::STATUS_OPEN,
            'description' => 'Lamp cracked',
            'photos' => [['id' => $driveId, 'drive_id' => $driveId]],
        ]);

        Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->call('openDetail', $inspection->id)
            ->assertSee('Foto Defect 1')
            ->assertSee('Buka di Google Drive')
            ->assertSee($driveId, false);

        // Editing preserves known Drive photo ID from DB, while dropping forged unknown ID
        $saved = app(AcscInspectionService::class)->saveInspection([
            'acReg' => 'PK-DRV',
            'date' => '2026-12-11',
            'items' => [['area' => 'CABIN', 'item' => 'LIGHTING', 'func' => 5, 'appearance' => 5]],
            'defects' => [[
                'area' => 'CABIN',
                'docType' => 'NSRDI',
                'noDoc' => 'NSAJ999999',
                'description' => 'Lamp cracked updated',
                'photos' => [
                    ['id' => $driveId, 'drive_id' => $driveId],
                    ['id' => 'forgedFakeId', 'drive_id' => 'forgedFakeId'],
                ],
            ]],
        ], $inspection->id);

        $photos = $saved->defects()->first()->photos;
        $this->assertCount(1, $photos);
        $this->assertSame($driveId, $photos[0]['drive_id']);
    }

    public function test_initial_acsc_seeder_is_idempotent(): void
    {
        $seeder = new InitialAcscSeeder;
        $seeder->run();

        $inspCount = AcscInspection::count();
        $itemCount = AcscInspectionItem::count();
        $defectCount = AcscDefect::count();
        $overrideCount = AcscCalendarOverride::count();

        $this->assertGreaterThanOrEqual(171, $inspCount);
        $this->assertGreaterThan(0, $itemCount);
        $this->assertGreaterThan(0, $defectCount);
        $this->assertGreaterThan(0, $overrideCount);

        // Second run must produce identical counts with zero duplicates
        $seeder->run();

        $this->assertSame($inspCount, AcscInspection::count());
        $this->assertSame($itemCount, AcscInspectionItem::count());
        $this->assertSame($defectCount, AcscDefect::count());
        $this->assertSame($overrideCount, AcscCalendarOverride::count());
    }
}
