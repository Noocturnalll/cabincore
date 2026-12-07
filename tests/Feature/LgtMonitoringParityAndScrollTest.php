<?php

namespace Tests\Feature;

use App\Exports\LgtExport;
use App\Helpers\RoleHelper;
use App\Livewire\Modules\Lgt\Index as LgtIndex;
use App\Models\LgtRecord;
use App\Models\User;
use App\Services\Kpi\KpiExcelImporter;
use App\Support\ChunkUploadResolver;
use App\Support\ScrollPaginator;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class LgtMonitoringParityAndScrollTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
    }

    private function userWithRole(string $role, ?string $station = 'CGK'): User
    {
        $u = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => $station,
        ]);
        $u->assignRole($role);

        return $u;
    }

    public function test_lgt_module_renders_exact_lgt_monitoring_headers_and_full_cumulative_scroll(): void
    {
        $this->assertGreaterThanOrEqual(25000, ScrollPaginator::MAX_ROWS);

        for ($i = 1; $i <= 65; $i++) {
            LgtRecord::create([
                'work_date' => now()->subDays($i)->toDateString(),
                'station' => $i % 2 === 0 ? 'CGK' : 'UPG',
                'aircraft_registration' => sprintf('PK-LG%02d', $i),
                'aoc' => 'BATIK AIR',
                'sta_time' => '08:00',
                'std_time' => '13:30',
                'cbm_action' => sprintf('CBM TASK %02d', $i),
                'cbm_mp' => 'BUDI',
                'cbm_status' => 'CLOSED',
                'aiec_action' => sprintf('AIEC TASK %02d', $i),
                'aiec_mp' => 'SARI',
                'aiec_status' => 'CLOSED',
                'reason' => null,
            ]);
        }

        $viewer = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $viewer->givePermissionTo(['lgt.view', 'registry.view_all']);

        $viewerTest = Livewire::actingAs($viewer)
            ->test(LgtIndex::class)
            ->assertSeeHtml('lg-table-wrap')
            ->assertSeeHtml('max-height:none !important;')
            ->assertSeeHtml('overflow-y:visible !important;')
            ->assertSeeHtml('lg-top-scroll')
            ->assertSeeHtml('data-cbm-scroll-sentinel');

        $html = $viewerTest->html();
        preg_match_all('/<table[^>]*class="[^"]*lg-table[^"]*"[^>]*>.*?<thead>(.*?)<\/thead>/s', $html, $theadMatch);
        $this->assertNotEmpty($theadMatch[1][0] ?? null);
        preg_match_all('/<th[^>]*>(.*?)<\/th>/s', $theadMatch[1][0], $thMatches);
        $renderedHeaders = array_map(
            fn (string $th) => trim(html_entity_decode(strip_tags($th), ENT_QUOTES, 'UTF-8')),
            $thMatches[1]
        );
        $this->assertSame(LgtExport::HEADINGS, $renderedHeaders);

        // Initial batch shows newest 50 rows (#01..#50), hiding oldest #65; nextPage keeps both #01 and #65 loaded.
        $viewerTest
            ->assertSee('PK-LG01')
            ->assertDontSee('PK-LG65')
            ->call('nextPage')
            ->assertSee('PK-LG01')
            ->assertSee('PK-LG65');
    }

    public function test_lgt_export_matches_lgt_monitoring_headers_and_round_trips_through_import(): void
    {
        LgtRecord::create([
            'work_date' => '2026-10-08',
            'station' => 'CGK',
            'aircraft_registration' => 'PK-LBW',
            'aoc' => 'BATIK AIR',
            'sta_time' => '08:00',
            'std_time' => '13:30',
            'cbm_action' => 'REPLACE SEAT TRACK COVER 16EF',
            'cbm_mp' => 'M. ISMAIL JAYA',
            'cbm_status' => 'CLOSED',
            'aiec_action' => 'PERFORMED GENERAL CLEANING',
            'aiec_mp' => 'ADE HALIMAH',
            'aiec_status' => 'CLOSED',
            'reason' => null,
        ]);

        LgtRecord::create([
            'work_date' => '2026-10-08',
            'station' => 'UPG',
            'aircraft_registration' => 'PK-LDK',
            'aoc' => 'BATIK AIR',
            'sta_time' => '10:00',
            'std_time' => '12:15',
            'cbm_action' => null,
            'cbm_mp' => 'AMIRUDIN',
            'cbm_status' => 'CANCEL',
            'aiec_action' => null,
            'aiec_mp' => 'AHMAD',
            'aiec_status' => 'CANCEL',
            'reason' => 'AC ROTATION CHANGED',
        ]);

        $raw = Excel::raw(new LgtExport('2026-10-08'), \Maatwebsite\Excel\Excel::XLSX);
        $tmp = tempnam(sys_get_temp_dir(), 'lgtexp').'.xlsx';
        file_put_contents($tmp, $raw);

        try {
            $spreadsheet = IOFactory::load($tmp);
            $detailSheet = $spreadsheet->getSheetByName('Detail Jadwal LGT');
            $this->assertNotNull($detailSheet);

            $headings = [];
            for ($c = 1; $c <= 14; $c++) {
                $headings[] = $detailSheet->getCell([$c, 1])->getValue();
            }
            $this->assertSame(LgtExport::HEADINGS, $headings);
            $this->assertNull($detailSheet->getCell([15, 1])->getValue());

            // Row 2 = CGK PK-LBW (ordered by station asc)
            $this->assertSame('2026-10-08', $detailSheet->getCell('A2')->getValue());
            $this->assertSame('CGK', $detailSheet->getCell('B2')->getValue());
            $this->assertSame('PK-LBW', $detailSheet->getCell('C2')->getValue());
            $this->assertSame('08:00', $detailSheet->getCell('E2')->getValue());
            $this->assertSame('13:30', $detailSheet->getCell('F2')->getValue());
            $this->assertSame('05:30', $detailSheet->getCell('G2')->getValue());
            $this->assertSame('', (string) $detailSheet->getCell('N2')->getValue());

            // Round-trip re-import
            LgtRecord::query()->delete();
            $stats = (new KpiExcelImporter)->importLgt($tmp);
            $this->assertSame(2, $stats['saved']);
            $this->assertSame(2, LgtRecord::count());

            $this->assertDatabaseHas('lgt_records', [
                'station' => 'CGK',
                'aircraft_registration' => 'PK-LBW',
                'aoc' => 'BATIK AIR',
                'sta_time' => '08:00',
                'std_time' => '13:30',
                'cbm_action' => 'REPLACE SEAT TRACK COVER 16EF',
                'cbm_mp' => 'M. ISMAIL JAYA',
                'cbm_status' => 'CLOSED',
                'aiec_action' => 'PERFORMED GENERAL CLEANING',
                'aiec_mp' => 'ADE HALIMAH',
                'aiec_status' => 'CLOSED',
                'reason' => null,
            ]);

            $this->assertDatabaseHas('lgt_records', [
                'station' => 'UPG',
                'aircraft_registration' => 'PK-LDK',
                'sta_time' => '10:00',
                'std_time' => '12:15',
                'cbm_action' => null,
                'cbm_status' => 'CANCEL',
                'aiec_status' => 'CANCEL',
                'reason' => 'AC ROTATION CHANGED',
            ]);
        } finally {
            @unlink($tmp);
        }
    }

    public function test_kpi_excel_importer_streams_data_sheet_with_blank_station_header_and_backdate_dual_reasons(): void
    {
        $book = new Spreadsheet;
        $dataSheet = $book->getActiveSheet();
        $dataSheet->setTitle('DATA');
        $dataSheet->fromArray([
            ['AIRCRAFT LONG GROUND TIME MONITORING'],
            ['DATE', null, 'AC REG', 'AOC', 'STA', 'STD', 'GROUND TIME', 'ACTION TAKEN / REASON CANCEL (CBM)', 'MP INCH', 'STATUS', 'ACTION TAKEN (AIEC)', 'MP INCH', 'STATUS', 'REASON (IF OPEN)'],
            [45943, 'CGK', 'PK-LBW', 'BATIK AIR', 0.6388888888888888, 0.7430555555555556, null, 'CML B89038 PERFORMED CHECK', 'M. ISMAIL', 'CLOSED', 'GENERAL CLEANING', 'ADE HALIMAH', 'CLOSED', null],
            [45943, 'UPG', 'PK-LAQ', 'BATIK', 0.6805555555555556, 0.8055555555555556, null, null, null, null, null, null, null, null],
        ]);

        $backdateSheet = $book->createSheet();
        $backdateSheet->setTitle('BACKDATE 6-12 OCT');
        $backdateSheet->fromArray([
            ['AIRCRAFT LONG GROUND TIME MONITORING'],
            ['DATE', 'STATION', 'AC REG', 'AOC', 'STA', 'STD', 'GROUND TIME', 'ACTION TAKEN (CBM)', 'MP INCH', 'STATUS CBM', 'REASON (IF OPEN)', 'ACTION TAKEN (AIEC)', 'MP INCH', 'STATUS AIEC', 'REASON (IF OPEN)'],
            [45936, 'CGK', 'PK-LUU', 'BATIK', 0.5, 0.625, null, null, 'ALDI', 'CANCEL', null, null, 'LILIS', 'CANCEL', 'A/C ROTATION CHANGED'],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'lgtstream').'.xlsx';
        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();

        try {
            $importer = new KpiExcelImporter;
            $dataStats = $importer->importLgt($path);
            $this->assertSame(2, $dataStats['read']);
            $this->assertSame(1, $dataStats['saved']);
            $this->assertSame(1, $dataStats['skipped']);
            $this->assertDatabaseHas('lgt_records', [
                'station' => 'CGK',
                'aircraft_registration' => 'PK-LBW',
                'cbm_status' => 'CLOSED',
            ]);

            $backdateStats = $importer->importLgt($path, false, 'BACKDATE 6-12 OCT');
            $this->assertSame(1, $backdateStats['saved']);
            $this->assertDatabaseHas('lgt_records', [
                'station' => 'CGK',
                'aircraft_registration' => 'PK-LUU',
                'cbm_status' => 'CANCEL',
                'aiec_status' => 'CANCEL',
                'reason' => 'A/C ROTATION CHANGED',
            ]);
        } finally {
            @unlink($path);
        }
    }

    public function test_lgt_livewire_import_excel_supports_file_upload_chunk_token_station_isolation_and_permissions(): void
    {
        $viewer = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $viewer->givePermissionTo(['lgt.view', 'registry.view_all']);
        Livewire::actingAs($viewer)->test(LgtIndex::class)->call('openImportModal')->assertForbidden();
        Livewire::actingAs($viewer)->test(LgtIndex::class)->call('importExcel')->assertForbidden();

        // Build an xlsx matching LGT Monitoring
        $book = new Spreadsheet;
        $ws = $book->getActiveSheet();
        $ws->setTitle('DATA');
        $ws->fromArray([
            ['AIRCRAFT LONG GROUND TIME MONITORING'],
            LgtExport::HEADINGS,
            ['2026-10-08', 'CGK', 'PK-CGK1', 'BATIK AIR', '08:00', '10:30', '02:30', 'CBM CHECK', 'ALI', 'CLOSED', 'CLEANING', 'SITI', 'CLOSED', ''],
            ['2026-10-08', 'SUB', 'PK-SUB1', 'BATIK AIR', '11:00', '13:00', '02:00', 'SUB CHECK', 'DODI', 'OPEN', '', '', '', ''],
        ]);

        $tmp = tempnam(sys_get_temp_dir(), 'lgtui').'.xlsx';
        (new Xlsx($book))->save($tmp);
        $book->disconnectWorksheets();

        $manager = $this->userWithRole(RoleHelper::MANAGER, null);
        $uploaded = UploadedFile::fake()->createWithContent('LGT Monitoring.xlsx', (string) file_get_contents($tmp));

        Livewire::actingAs($manager)
            ->test(LgtIndex::class)
            ->call('openImportModal')
            ->assertSet('isImportModalOpen', true)
            ->set('importFile', $uploaded)
            ->call('importExcel')
            ->assertHasNoErrors('importFile')
            ->assertDispatched('notify');

        $this->assertSame(2, LgtRecord::count());

        // Station-scoped PIC at SUB imports via chunkToken: must update SUB only and keep CGK untouched
        $subPic = $this->userWithRole(RoleHelper::PIC_CABIN, 'SUB');
        $token = 'lgtchunktoken12345678';
        @mkdir(ChunkUploadResolver::storageRoot(), 0777, true);
        $chunkPath = ChunkUploadResolver::storageRoot().DIRECTORY_SEPARATOR."{$subPic->id}_{$token}.xlsx";

        $subBook = new Spreadsheet;
        $subBook->getActiveSheet()->setTitle('DATA')->fromArray([
            ['AIRCRAFT LONG GROUND TIME MONITORING'],
            LgtExport::HEADINGS,
            ['2026-10-08', 'CGK', 'PK-OTHER', 'BATIK AIR', '07:00', '09:00', '02:00', 'SHOULD IGNORE', 'X', 'CLOSED', '', '', '', ''],
            ['2026-10-08', 'SUB', 'PK-SUB2', 'BATIK AIR', '14:00', '16:30', '02:30', 'SUB NEW', 'RUDI', 'CLOSED', 'CLEAN SUB', 'NIA', 'CLOSED', ''],
        ]);
        (new Xlsx($subBook))->save($chunkPath);
        $subBook->disconnectWorksheets();

        Livewire::actingAs($subPic)
            ->test(LgtIndex::class)
            ->call('openImportModal')
            ->set('chunkToken', $token)
            ->set('chunkFilename', 'LGT Monitoring.xlsx')
            ->call('importExcel')
            ->assertHasNoErrors('importFile');

        $this->assertDatabaseHas('lgt_records', ['station' => 'CGK', 'aircraft_registration' => 'PK-CGK1']);
        $this->assertDatabaseMissing('lgt_records', ['aircraft_registration' => 'PK-OTHER']);
        $this->assertDatabaseMissing('lgt_records', ['station' => 'SUB', 'aircraft_registration' => 'PK-SUB1']);
        $this->assertDatabaseHas('lgt_records', ['station' => 'SUB', 'aircraft_registration' => 'PK-SUB2']);

        $cgkRecord = LgtRecord::where('station', 'CGK')->firstOrFail();
        Livewire::actingAs($subPic)
            ->test(LgtIndex::class)
            ->call('edit', $cgkRecord->id)
            ->assertNotFound()
            ->assertSet('isOpen', false);

        @unlink($tmp);
        @unlink($chunkPath);
    }
}
