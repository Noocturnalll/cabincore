<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\AcMovement\Index as AcMovementIndex;
use App\Livewire\Modules\AircraftRotation\Index as AircraftRotationIndex;
use App\Livewire\Modules\Assets\Index as AssetsIndex;
use App\Livewire\Modules\Lgt\Index as LgtIndex;
use App\Models\Asset;
use App\Models\LgtRecord;
use App\Models\Rotation;
use App\Models\SyncSetting;
use App\Models\TerminalMovement;
use App\Models\User;
use App\Services\Asset\QrCodeService;
use App\Services\GoogleSheetsReader;
use App\Services\Rotation\RotationFlightSearchService;
use App\Services\Rotation\RotationLgtSyncService;
use Database\Seeders\RegistryPermissionSeeder;
use Google\Service\Sheets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class OperationalFixesAndRotationLgtTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = RoleHelper::SUPER_ADMIN, ?string $station = 'CGK'): User
    {
        $this->seed(RegistryPermissionSeeder::class);

        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => $station,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_ac_movement_refresh_button_pulls_saved_sheet_and_allows_view_only_reload(): void
    {
        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN);
        $viewOnly = $this->makeUser(RoleHelper::MANAGER, null);

        SyncSetting::saveSpreadsheetId(SyncSetting::AcMovement, '1RefreshSheetId12345678901234567890');

        $reader = Mockery::mock(GoogleSheetsReader::class)->makePartial();
        $reader->shouldReceive('isReady')->andReturn(true);
        $reader->shouldReceive('service')->andReturn(Mockery::mock(Sheets::class));
        $reader->shouldReceive('tabTitles')->andReturn(['TERMINAL 1']);
        $reader->shouldReceive('values')->with('1RefreshSheetId12345678901234567890', 'TERMINAL 1')->andReturn([
            ['DATE', 'NO', 'REGISTRASI', 'FLIGHT NO (IN)', 'STA', 'ETA', 'PLAN PS', 'FLIGHT NO (OUT)', 'STD', 'ATD'],
            ['06/12/2026', '1', 'PK-LUV', 'ID6100', '08:00', '08:05', 'A1', 'ID6101', '09:30', '09:35'],
        ]);
        $this->app->instance(GoogleSheetsReader::class, $reader);

        Livewire::actingAs($admin)
            ->test(AcMovementIndex::class)
            ->assertSee('wire:click="refreshData"', false)
            ->call('refreshData')
            ->assertDispatched('notify');

        $this->assertSame(1, TerminalMovement::where('registration', 'PK-LUV')->count());

        Livewire::actingAs($viewOnly)
            ->test(AcMovementIndex::class)
            ->call('refreshData')
            ->assertDispatched('notify');
    }

    public function test_asset_qr_png_and_mobile_detail_quick_action_work_across_roles(): void
    {
        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN);
        $viewOnly = $this->makeUser(RoleHelper::MANAGER, null);

        $asset = Asset::create([
            'code' => 'BTCGKLAPT250999',
            'barcode' => 'BTCGKLAPT250999',
            'name' => 'LAPTOP OPERASIONAL',
            'category' => 'IT',
            'brand' => 'Lenovo',
            'condition' => 'GOOD',
            'item_state' => 'NEW',
            'user_type' => 'PERSONAL',
            'pic_name' => 'BUDI OPERASIONAL',
            'station' => 'CGK',
            'room_name' => 'OFFICE CBM',
            'qty_total' => 1,
        ]);

        $trackUrl = QrCodeService::assetTrackUrl($asset);
        $pngUri = QrCodeService::pngDataUri($trackUrl, 240, 4);
        $this->assertStringStartsWith('data:image/png;base64,', $pngUri);

        $binary = base64_decode(substr($pngUri, strlen('data:image/png;base64,')), true);
        $this->assertIsString($binary);
        $info = getimagesizefromstring($binary);
        $this->assertIsArray($info);
        $this->assertGreaterThanOrEqual(240, $info[0]);
        $this->assertSame($info[0], $info[1]);

        Livewire::actingAs($admin)
            ->test(AssetsIndex::class)
            ->assertSee('mcard-quick-actions', false)
            ->call('showDetail', $asset->id)
            ->assertSet('isDetailOpen', true)
            ->assertSet('detailAssetId', $asset->id)
            ->assertSee($pngUri, false)
            ->assertSee($trackUrl, false)
            ->call('openSticker', $asset->id)
            ->assertSet('isStickerModalOpen', true)
            ->assertSee('Stiker QR Aset');

        Livewire::actingAs($viewOnly)
            ->test(AssetsIndex::class)
            ->call('showDetail', $asset->id)
            ->assertSet('isDetailOpen', true)
            ->assertSet('detailAssetId', $asset->id)
            ->call('openSticker', $asset->id)
            ->assertSet('isStickerModalOpen', true)
            ->call('openScanner')
            ->assertSet('isScannerOpen', true)
            ->call('scanCode', $trackUrl)
            ->assertSet('detailScanStatus', 'verified');
    }

    public function test_rotation_ground_time_at_least_90_minutes_connects_to_lgt_for_batik_air_only(): void
    {
        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN);
        $rotation = $this->createBatikAndMultiAirlineRotationFixture();

        $syncService = app(RotationLgtSyncService::class);
        $this->assertSame('2026-10-01', $syncService->resolveOperationDate($rotation));

        $candidates = $syncService->extractBatikAirLgtCandidates($rotation);

        // Must include ONLY Batik Air (ID) legs with ground time >= 90 minutes (90m exact + 135m + 180m)
        // Must EXCLUDE Batik Air 85m (< 90m), Lion Air (JT) 240m, Super Air Jet (IU) 180m, Wings Air (IW) 180m.
        $this->assertCount(2, $candidates);
        $regs = array_column($candidates, 'aircraft_registration');
        $this->assertSame(['PK-BGF', 'PK-LDK'], array_values(array_unique($regs)) === ['PK-BGF', 'PK-LDK'] ? $regs : $regs);

        $byReg = collect($candidates)->keyBy('aircraft_registration');
        $this->assertSame('SUB', $byReg['PK-LDK']['station']);
        $this->assertSame('08:00', $byReg['PK-LDK']['sta_time']);
        $this->assertSame('09:30', $byReg['PK-LDK']['std_time']);
        $this->assertSame(90, $byReg['PK-LDK']['ground_minutes']);

        $this->assertSame('CGK', $byReg['PK-BGF']['station']);
        $this->assertSame('09:30', $byReg['PK-BGF']['sta_time']);
        $this->assertSame('11:45', $byReg['PK-BGF']['std_time']);
        $this->assertSame(135, $byReg['PK-BGF']['ground_minutes']);

        // Sync from Aircraft Rotation module (first run creates 2 drafts; second run is idempotent)
        Livewire::actingAs($admin)
            ->test(AircraftRotationIndex::class)
            ->assertSee('LGT Batik Air')
            ->assertSee('PK-LDK')
            ->assertSee('PK-BGF')
            ->assertDontSee('PK-SAV')
            ->assertDontSee('PK-WFS')
            ->assertDontSee('JT690')
            ->call('syncBatikLgt')
            ->assertDispatched('notify');

        $this->assertSame(2, LgtRecord::whereDate('work_date', '2026-10-01')->count());
        $this->assertDatabaseHas('lgt_records', [
            'station' => 'SUB',
            'aircraft_registration' => 'PK-LDK',
            'sta_time' => '08:00',
            'std_time' => '09:30',
        ]);
        $this->assertDatabaseHas('lgt_records', [
            'station' => 'CGK',
            'aircraft_registration' => 'PK-BGF',
            'sta_time' => '09:30',
            'std_time' => '11:45',
        ]);

        // Ensure other airlines were NOT imported
        $this->assertDatabaseMissing('lgt_records', ['aircraft_registration' => 'PK-LHY']);
        $this->assertDatabaseMissing('lgt_records', ['aircraft_registration' => 'PK-SAV']);
        $this->assertDatabaseMissing('lgt_records', ['aircraft_registration' => 'PK-WFS']);

        // Sync from LGT module on same date does not duplicate existing drafts
        Livewire::actingAs($admin)
            ->test(LgtIndex::class, ['date' => '2026-10-01'])
            ->assertSee('Tarik LGT Batik Air')
            ->assertSee('PK-BGF')
            ->call('syncFromRotation')
            ->assertDispatched('notify');

        $this->assertSame(2, LgtRecord::whereDate('work_date', '2026-10-01')->count());
    }

    public function test_batik_lgt_upload_followed_by_all_aoc_revision_updates_drafts_protects_filled_tasks_and_prevents_duplicates(): void
    {
        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN);
        Storage::fake('local');

        // 1. Initial upload: dedicated Batik Air only rotation ("Batik Air · LGT")
        $batikWorkbook = new Spreadsheet;
        $batikSheet = $batikWorkbook->getActiveSheet();
        $batikSheet->setTitle('BOEING BATIK');
        $batikSheet->fromArray([
            ['BATIK AIR ROTATION 02 OKT 2026'],
            [],
            [],
            [null, null, null, null, null, '6180', null, null, '6181'],
            ['PK-LDK', null, null, 'CGK', null, null, 'SUB', null, null, 'CGK'],
            [],
            [null, '1', null, null, '06:00', null, '08:00', '09:30', null, '11:00'],
            [],
            [null, null, null, null, null, '6271', null, null, '6280'],
            ['PK-BGF', null, null, 'MDC', null, null, 'CGK', null, null, 'MDC'],
            [],
            [null, '2', null, null, '07:15', null, '09:30', '11:45', null, '16:10'],
            [],
            [null, null, null, null, null, '6742', null, null, '6743'],
            ['PK-LZV', null, null, 'CGK', null, null, 'BPN', null, null, 'CGK'],
            [],
            [null, '3', null, null, '08:00', null, '10:00', '12:00', null, '14:00'],
        ]);

        $batikRel = 'rotations/batik-only-02okt.xlsx';
        @mkdir(dirname(Storage::path($batikRel)), 0777, true);
        (new Xlsx($batikWorkbook))->save(Storage::path($batikRel));
        $batikWorkbook->disconnectWorksheets();

        $batikRotation = Rotation::create([
            'title' => 'ROTASI BATIK AIR LGT 02 OKT 2026',
            'file_path' => $batikRel,
            'html_path' => '',
        ]);

        $syncService = app(RotationLgtSyncService::class);
        $this->assertSame(RotationLgtSyncService::SCOPE_BATIK_LGT, $syncService->detectRotationScope($batikRotation, true));

        $firstSync = $syncService->syncFromRotation($batikRotation, $admin->id);
        $this->assertSame(3, $firstSync['created']);
        $this->assertSame(3, LgtRecord::whereDate('work_date', '2026-10-02')->count());

        // Team fills task on PK-LDK (SUB 08:00-09:30), while PK-BGF and PK-LZV remain empty DRAFTs
        LgtRecord::where('aircraft_registration', 'PK-LDK')
            ->whereDate('work_date', '2026-10-02')
            ->update([
                'cbm_action' => 'Deep Clean Lavatory',
                'cbm_status' => 'OPEN',
            ]);

        // 2. Later upload: full All AOC rotation ("All AOC") where:
        //    - PK-LDK @ SUB shifts 08:00-09:30 -> 08:15-10:00 (MUST BE PROTECTED because CBM task already filled)
        //    - PK-BGF @ CGK shifts 09:30-11:45 -> 09:45-12:15 (DRAFT -> updated in place)
        //    - PK-LZV @ BPN stays 10:00-12:00 (exact match -> skipped)
        //    - PK-LBS @ CGK is new 13:00-15:00 (new -> created)
        //    - Lion Air PK-LHY @ SUB 07:30-11:30 (other AOC -> excluded)
        $allWorkbook = new Spreadsheet;
        $allBatikSheet = $allWorkbook->getActiveSheet();
        $allBatikSheet->setTitle('BOEING BATIK');
        $allBatikSheet->fromArray([
            ['ALL AOC ROTATION 02 OKT 2026'],
            [],
            [],
            [null, null, null, null, null, '6180', null, null, '6181'],
            ['PK-LDK', null, null, 'CGK', null, null, 'SUB', null, null, 'CGK'],
            [],
            [null, '1', null, null, '06:15', null, '08:15', '10:00', null, '11:30'],
            [],
            [null, null, null, null, null, '6271', null, null, '6280'],
            ['PK-BGF', null, null, 'MDC', null, null, 'CGK', null, null, 'MDC'],
            [],
            [null, '2', null, null, '07:30', null, '09:45', '12:15', null, '16:40'],
            [],
            [null, null, null, null, null, '6742', null, null, '6743'],
            ['PK-LZV', null, null, 'CGK', null, null, 'BPN', null, null, 'CGK'],
            [],
            [null, '3', null, null, '08:00', null, '10:00', '12:00', null, '14:00'],
            [],
            [null, null, null, null, null, '6391', null, null, '7161'],
            ['PK-LBS', null, null, 'MES', null, null, 'CGK', null, null, 'UPG'],
            [],
            [null, '4', null, null, '10:30', null, '13:00', '15:00', null, '17:30'],
            [null, null, null, null, null, null, null, 'REV 15:30'],
        ]);

        $allLionSheet = $allWorkbook->createSheet();
        $allLionSheet->setTitle('B737-900ER');
        $allLionSheet->fromArray([
            ['LION AIR'],
            [],
            [],
            [null, null, null, null, null, '690', null, null, '691'],
            ['PK-LHY', null, null, 'CGK', null, null, 'SUB', null, null, 'CGK'],
            [],
            [null, '1', null, null, '06:00', null, '07:30', '11:30', null, '13:00'],
        ]);

        $allRel = 'rotations/all-aoc-02okt.xlsx';
        (new Xlsx($allWorkbook))->save(Storage::path($allRel));
        $allWorkbook->disconnectWorksheets();

        $allRotation = Rotation::create([
            'title' => 'AIRCRAFT ROTATION LION GROUP 02 OKT 2026',
            'file_path' => $allRel,
            'html_path' => '',
        ]);

        $this->assertSame(RotationLgtSyncService::SCOPE_ALL_AOC, $syncService->detectRotationScope($allRotation, true));
        $this->assertSame($allRotation->id, $syncService->findBestRotationForDate('2026-10-02')?->id);

        $secondSync = $syncService->syncFromRotation($allRotation, $admin->id);
        $this->assertSame(1, $secondSync['created']);
        $this->assertSame(1, $secondSync['updated']);
        $this->assertSame(1, $secondSync['protected']);
        $this->assertSame(1, $secondSync['skipped']);

        // Total LGT rows for 2026-10-02 must be 4 (zero duplicates)
        $this->assertSame(4, LgtRecord::whereDate('work_date', '2026-10-02')->count());

        // Filled task on PK-LDK kept original times and CBM task intact
        $this->assertDatabaseHas('lgt_records', [
            'aircraft_registration' => 'PK-LDK',
            'station' => 'SUB',
            'sta_time' => '08:00',
            'std_time' => '09:30',
            'cbm_action' => 'Deep Clean Lavatory',
        ]);

        // Unfilled draft on PK-BGF updated cleanly in place to 09:45 - 12:15
        $this->assertDatabaseHas('lgt_records', [
            'aircraft_registration' => 'PK-BGF',
            'station' => 'CGK',
            'sta_time' => '09:45',
            'std_time' => '12:15',
        ]);
        $this->assertDatabaseMissing('lgt_records', [
            'aircraft_registration' => 'PK-BGF',
            'sta_time' => '09:30',
        ]);

        // New PK-LBS added with revised STD (15:30 from note below); Lion Air PK-LHY excluded
        $this->assertDatabaseHas('lgt_records', [
            'aircraft_registration' => 'PK-LBS',
            'station' => 'CGK',
            'sta_time' => '13:00',
            'std_time' => '15:30',
        ]);
        $this->assertDatabaseMissing('lgt_records', ['aircraft_registration' => 'PK-LHY']);

        // AircraftRotation UI shows All AOC badge and Protected Task status on PK-LDK
        Livewire::actingAs($admin)
            ->test(AircraftRotationIndex::class)
            ->assertSee('All AOC')
            ->assertSee('Revisi Jam')
            ->assertSee('Task Terjaga');
    }

    private function createBatikAndMultiAirlineRotationFixture(): Rotation
    {
        Storage::fake('local');

        $spreadsheet = new Spreadsheet;

        // Sheet 0: BOEING Batik Air (ID)
        // Row A4/A5: PK-LDK -> CGK (06:00) -> SUB (08:00), then SUB (09:30) -> CGK (11:00) [90m exact @ SUB],
        //             then CGK (12:25) -> DPS (15:00) [85m @ CGK -> must be excluded]
        $idSheet = $spreadsheet->getActiveSheet();
        $idSheet->setTitle('BOEING BATIK');
        $idSheet->fromArray([
            ['AIRCRAFT ROTATION BATIK AIR'],
            [],
            [],
            [null, null, null, null, null, '6180', null, null, '6181', null, null, '6502'],
            ['PK-LDK', null, null, 'CGK', null, null, 'SUB', null, null, 'CGK', null, null, 'DPS'],
            [],
            [null, '1', null, null, '06:00', null, '08:00', '09:30', null, '11:00', '12:25', null, '15:00'],
            [],
            [null, null, null, null, null, '6271', null, null, '6280'],
            ['PK-BGF', null, null, 'MDC', null, null, 'CGK', null, null, 'MDC'],
            [],
            [null, '2', null, null, '07:15', null, '09:30', '11:45', null, '16:10'],
        ]);

        // Sheet 1: Lion Air (JT) with 240m ground time -> MUST BE EXCLUDED
        $jtSheet = $spreadsheet->createSheet();
        $jtSheet->setTitle('B737-900ER');
        $jtSheet->fromArray([
            ['BOEING 737-900ER'],
            [],
            [],
            [null, null, null, null, null, '690', null, null, '691'],
            ['PK-LHY', null, null, 'CGK', null, null, 'SUB', null, null, 'CGK'],
            [],
            [null, '1', null, null, '06:00', null, '07:30', '11:30', null, '13:00'],
        ]);

        // Sheet 2: Super Air Jet (IU) with 180m ground time -> MUST BE EXCLUDED
        $iuSheet = $spreadsheet->createSheet();
        $iuSheet->setTitle('ROTATION SAJ');
        $iuSheet->fromArray([
            ['SUPER AIR JET'],
            [],
            [],
            [null, null, null, null, null, '604', null, null, '605'],
            ['PK-SAV', null, null, 'CGK', null, null, 'KNO', null, null, 'CGK'],
            [],
            [null, '1', null, null, '05:00', null, '07:15', '10:15', null, '12:30'],
        ]);

        // Sheet 3: Wings Air (IW) with 180m ground time -> MUST BE EXCLUDED
        $iwSheet = $spreadsheet->createSheet();
        $iwSheet->setTitle('ATR WINGS');
        $iwSheet->fromArray([
            ['WINGS AIR ATR'],
            [],
            [],
            [null, null, null, null, null, '1854', null, null, '1855'],
            ['PK-WFS', null, null, 'SUB', null, null, 'JOG', null, null, 'SUB'],
            [],
            [null, '1', null, null, '06:00', null, '07:00', '10:00', null, '11:00'],
        ]);

        $relPath = 'rotations/batik-lgt-test.xlsx';
        $absPath = Storage::path($relPath);
        @mkdir(dirname($absPath), 0777, true);

        $writer = new Xlsx($spreadsheet);
        $writer->save($absPath);
        $spreadsheet->disconnectWorksheets();

        return Rotation::create([
            'title' => 'AIRCRAFT ROTATION LION GROUP 01 OKT 2026',
            'file_path' => $relPath,
            'html_path' => '',
        ]);
    }

    public function test_rotation_flight_and_ground_time_handles_perth_regional_timezones_and_adjacent_gaps(): void
    {
        Storage::fake('local');

        $book = new Spreadsheet;

        // 1. Batik Air Perth rotation (SUB -> DPS -> PER -> DPS -> SUB): PER must NOT be skipped!
        $airbus = $book->getActiveSheet();
        $airbus->setTitle('AIRBUS');
        $airbus->fromArray([
            ['AIRBUS A320'],
            [],
            [],
            [null, null, null, null, null, '6414', null, null, '6007', null, null, '6008', null, null, '6415'],
            ['PK-LAZ', null, null, 'SUB', null, null, 'DPS', null, null, 'PER', null, null, 'DPS', null, null, 'SUB'],
            [],
            [null, '1', null, null, '05:15', null, '07:15', '09:30', null, '13:15', '14:15', null, '18:05', '20:30', null, '20:30'],
            [],
            // Unparseable gap case: PK-GAP has missing flight no between BPN -> CGK -> KNO
            [null, null, null, null, null, '6100', null, null, null, null, null, '6200'],
            ['PK-GAP', null, null, 'CGK', null, null, 'CGK', null, null, 'CGK', null, null, 'KNO'],
            [],
            [null, '2', null, null, '05:00', null, '07:00', null, null, null, '15:00', null, '17:20'],
        ]);

        // 2. Wings Air regional airports across WIB, WITA, WIT
        $wings = $book->createSheet();
        $wings->setTitle('04 NOV 2026');
        $wings->fromArray([
            ['WINGS AIR'],
            [],
            [],
            [null, null, null, null, null, '1382', null, null, '1383'],
            ['PK-WHK', null, null, 'BDJ', null, null, 'BTW', null, null, 'BDJ'],
            [],
            [null, '1', null, null, '12:50', null, '13:30', '13:50', null, '14:30'],
            [],
            [null, null, null, null, null, '1995', null, null, '1994'],
            ['PK-WFW', null, null, 'KOE', null, null, 'LWE', null, null, 'KOE'],
            [],
            [null, '2', null, null, '08:30', null, '09:25', '09:50', null, '10:45'],
            [],
            [null, null, null, null, null, '1604', null, null, '1605'],
            ['PK-WGT', null, null, 'TIM', null, null, 'EWE', null, null, 'TIM'],
            [],
            [null, '3', null, null, '08:25', null, '09:10', '09:45', null, '10:30'],
        ]);

        $rel = 'rotations/rotation-tz-perth-test.xlsx';
        $abs = Storage::path($rel);
        @mkdir(dirname($abs), 0777, true);
        (new Xlsx($book))->save($abs);
        $book->disconnectWorksheets();

        $rotation = Rotation::create([
            'title' => 'AIRCRAFT ROTATION 04 NOV 2026',
            'file_path' => $rel,
            'html_path' => '',
        ]);

        $searchService = app(RotationFlightSearchService::class);
        $perthLegs = array_values(array_filter(
            $searchService->search($rotation, 'PK-LAZ')['legs'],
            static fn (array $l): bool => ($l['entry_type'] ?? 'flight') === 'flight'
        ));

        $this->assertCount(4, $perthLegs);
        // Leg 1: ID6414 SUB (WIB 05:15) -> DPS (WITA 07:15) = 60m flight time, next GT @ DPS (07:15 -> 09:30) = 135m
        $this->assertSame('ID6414', $perthLegs[0]['full_flight_no']);
        $this->assertSame(60, $perthLegs[0]['flight_duration_minutes']);
        $this->assertSame('DPS', $perthLegs[0]['next_ground_station']);
        $this->assertSame(135, $perthLegs[0]['next_ground_minutes']);

        // Leg 2: ID6007 DPS (09:30) -> PER (13:15 AWST = +08:00) = 225m flight time, next GT @ PER (13:15 -> 14:15) = 60m
        $this->assertSame('PER', $perthLegs[1]['destination']);
        $this->assertSame(225, $perthLegs[1]['flight_duration_minutes']);
        $this->assertSame('PER', $perthLegs[1]['next_ground_station']);
        $this->assertSame(60, $perthLegs[1]['next_ground_minutes']);

        // Leg 3: ID6008 PER (14:15) -> DPS (18:05) = 230m flight time, next GT @ DPS (18:05 -> 20:30) = 145m
        $this->assertSame('PER', $perthLegs[2]['origin']);
        $this->assertSame(230, $perthLegs[2]['flight_duration_minutes']);
        $this->assertSame(145, $perthLegs[2]['next_ground_minutes']);

        // Leg 4: ID6415 DPS (WITA 20:30) -> SUB (WIB 20:30) = 60m flight time
        $this->assertSame(60, $perthLegs[3]['flight_duration_minutes']);

        // Unparseable gap leg must NEVER bridge ground time across missing column
        $gapLegs = array_values(array_filter(
            $searchService->search($rotation, 'PK-GAP')['legs'],
            static fn (array $l): bool => ($l['entry_type'] ?? 'flight') === 'flight'
        ));
        $this->assertCount(2, $gapLegs);
        $this->assertNull($gapLegs[0]['next_ground_minutes']);

        // Missing regional airports must NOT wrap flight duration to 24h (1440m / 1420m / 1365m)
        $whk = array_values(array_filter(
            $searchService->search($rotation, 'PK-WHK')['legs'],
            static fn (array $l): bool => ($l['entry_type'] ?? 'flight') === 'flight'
        ));
        $this->assertSame('WITA', $whk[0]['dest_tz']);
        $this->assertSame(40, $whk[0]['flight_duration_minutes']); // BDJ(WITA 12:50) -> BTW(WITA 13:30) = 40m
        $this->assertSame(20, $whk[0]['next_ground_minutes']);    // BTW 13:30 -> 13:50 = 20m

        $wfw = array_values(array_filter(
            $searchService->search($rotation, 'PK-WFW')['legs'],
            static fn (array $l): bool => ($l['entry_type'] ?? 'flight') === 'flight'
        ));
        $this->assertSame(55, $wfw[0]['flight_duration_minutes']); // KOE 08:30 -> LWE 09:25 (both WITA) = 55m
        $this->assertSame(25, $wfw[0]['next_ground_minutes']);    // LWE 09:25 -> 09:50 = 25m
        $this->assertSame(55, $wfw[1]['flight_duration_minutes']); // LWE 09:50 -> KOE 10:45 = 55m

        $wgt = array_values(array_filter(
            $searchService->search($rotation, 'PK-WGT')['legs'],
            static fn (array $l): bool => ($l['entry_type'] ?? 'flight') === 'flight'
        ));
        $this->assertSame('WIT', $wgt[0]['dest_tz']);
        $this->assertSame(45, $wgt[0]['flight_duration_minutes']); // TIM 08:25 -> EWE 09:10 (both WIT) = 45m
        $this->assertSame(35, $wgt[0]['next_ground_minutes']);    // EWE 09:10 -> 09:45 = 35m
        $this->assertSame(45, $wgt[1]['flight_duration_minutes']); // EWE 09:45 -> TIM 10:30 = 45m
    }

    public function test_deploying_revised_rotation_prunes_stale_non_lgt_drafts_locks_batik_aoc_and_excludes_intl_ports(): void
    {
        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN);
        Storage::fake('local');

        // Stale master aircraft record wrongly tagged as Lion Air for shared PK-L.. tail
        $lionAoc = \App\Models\Aoc::create(['code' => 'JT', 'name' => 'Lion Air', 'is_active' => true]);
        \App\Models\Aircraft::create([
            'registration' => 'PK-LDK',
            'aoc_id' => $lionAoc->id,
            'maskapai' => 'Lion Air',
            'tipe' => 'B737-800',
            'status' => 'Aktif',
        ]);

        // Pre-existing LGT rows on 2026-12-10 from an earlier revision:
        // - PK-BKY (draft, no longer LGT in latest rotation -> MUST be pruned on deploy)
        // - PK-LBS (filled by CBM team -> MUST remain protected even if revised/absent)
        LgtRecord::create([
            'work_date' => '2026-12-10',
            'station' => 'CGK',
            'aircraft_registration' => 'PK-BKY',
            'aoc' => 'Batik Air',
            'sta_time' => '13:25',
            'std_time' => '15:15',
            'drafted_by' => $admin->id,
        ]);
        LgtRecord::create([
            'work_date' => '2026-12-10',
            'station' => 'CGK',
            'aircraft_registration' => 'PK-LBS',
            'aoc' => 'BATIK',
            'sta_time' => '06:35',
            'std_time' => '09:15',
            'cbm_action' => 'Completed seat belt inspection',
            'cbm_status' => 'CLOSED',
        ]);

        // Revised workbook with 2-digit year title ("10 DES 26"):
        // - PK-LDK @ SUB 08:00-09:30 (90m -> LGT)
        // - PK-BKY @ CGK 13:25-14:30 (65m -> NOT LGT!)
        // - PK-LBW @ KUL 13:45-19:00 (315m international port -> excluded from domestic CBM LGT!)
        $wb = new Spreadsheet;
        $sheet = $wb->getActiveSheet();
        $sheet->setTitle('BOEING');
        $sheet->fromArray([
            ['ROTASI BATIK AIR'],
            [],
            [],
            [null, null, null, null, null, '6180', null, null, '6181'],
            ['PK-LDK', null, null, 'CGK', null, null, 'SUB', null, null, 'CGK'],
            [],
            [null, '1', null, null, '06:00', null, '08:00', '09:30', null, '11:00'],
            [],
            [null, null, null, null, null, '6711', null, null, '6818'],
            ['PK-BKY', null, null, 'TKG', null, null, 'CGK', null, null, 'BKS'],
            [],
            [null, '2', null, null, '12:35', null, '13:25', '14:30', null, '15:45'],
            [],
            [null, null, null, null, null, '7250', null, null, '7251'],
            ['PK-LBW', null, null, 'SUB', null, null, 'KUL', null, null, 'SUB'],
            [],
            [null, '3', null, null, '10:05', null, '13:45', '19:00', null, '20:45'],
        ]);

        $rel = 'rotations/batik-10des26.xlsx';
        @mkdir(dirname(Storage::path($rel)), 0777, true);
        (new Xlsx($wb))->save(Storage::path($rel));
        $wb->disconnectWorksheets();

        $rotation = Rotation::create([
            'title' => 'ROTASI BATIK 10 DES 26',
            'file_path' => $rel,
            'html_path' => '',
        ]);

        $syncService = app(RotationLgtSyncService::class);
        $this->assertSame('2026-12-10', $syncService->resolveOperationDate($rotation));

        $cands = $syncService->extractBatikAirLgtCandidates($rotation);
        $this->assertCount(1, $cands);
        $this->assertSame('PK-LDK', $cands[0]['aircraft_registration']);

        Livewire::actingAs($admin)
            ->test(AircraftRotationIndex::class)
            ->assertSee('1 draft lama non-LGT akan dibersihkan')
            ->call('syncBatikLgt')
            ->assertDispatched('notify');

        // Stale PK-BKY draft pruned, foreign KUL excluded, PK-LDK locked as Batik Air with flight pair, filled PK-LBS preserved
        $this->assertDatabaseMissing('lgt_records', ['aircraft_registration' => 'PK-BKY']);
        $this->assertDatabaseMissing('lgt_records', ['station' => 'KUL']);
        $this->assertDatabaseHas('lgt_records', [
            'work_date' => '2026-12-10',
            'station' => 'SUB',
            'aircraft_registration' => 'PK-LDK',
            'aoc' => 'Batik Air',
            'flight_in' => 'ID6180',
            'flight_out' => 'ID6181',
            'source_rotation_id' => $rotation->id,
        ]);
        $this->assertDatabaseHas('lgt_records', [
            'aircraft_registration' => 'PK-LBS',
            'cbm_action' => 'Completed seat belt inspection',
        ]);
        $this->assertSame(2, LgtRecord::whereDate('work_date', '2026-12-10')->count());
    }
}
