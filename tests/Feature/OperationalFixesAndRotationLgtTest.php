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
}
