<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\AircraftRotation\Index as AircraftRotationIndex;
use App\Models\Aircraft;
use App\Models\Aoc;
use App\Models\Rotation;
use App\Models\User;
use App\Services\Rotation\RotationFlightSearchService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AircraftRotationSearchTest extends TestCase
{
    use RefreshDatabase;

    private function createRotationFixture(): Rotation
    {
        Storage::fake('local');

        $spreadsheet = new Spreadsheet;

        // Sheet 0: B737-900ER (Lion Air -> JT)
        $jtSheet = $spreadsheet->getActiveSheet();
        $jtSheet->setTitle('B737-900ER');
        $jtSheet->fromArray([
            [null, null, null, 'BOEING 737-900 ER (SEAT CONFIG 215Y)'],
            [],
            [],
            [null, null, null, null, null, '690', null, null, '690'],
            ['LHY', null, null, 'CGK', null, null, 'SUB', null, null, 'KOE'],
            [],
            [null, '1', null, null, 0.25, null, 0.3125, 0.3402777778, null, 0.4652777778],
            [],
            [null, null, null, null, null, '798', null, null, '797'],
            ['LHI', null, null, 'UPG', null, null, 'DJJ', null, null, 'UPG'],
            [],
            [null, '2', null, null, 0.0659722222, null, 0.2534722222, 0.2916666667, null, 0.4270833333],
        ]);

        // Sheet 1: A320 NEO & V2500 (Batik Air -> ID)
        $idSheet = $spreadsheet->createSheet();
        $idSheet->setTitle('A320 NEO & V2500');
        $idSheet->fromArray([
            [],
            [null, null, null, null, null, null, null, 'AIRBUS A320-200 NEO'],
            [],
            [],
            [],
            [null, null, null, null, null, '7011', null, null, '6406'],
            ['BDF', null, null, 'CGK', null, null, 'KNO', null, null, 'CGK'],
        ]);
        // Add second Batik aircraft flying CGK -> SUB on flight 6406
        $idSheet->fromArray([
            [null, null, null, null, null, '6406', null, null, '6401'],
            ['BKE', null, null, 'CGK', null, null, 'SUB', null, null, 'CGK'],
            [],
            [null, '2', null, null, 0.375, null, 0.4375, 0.5, null, 0.5625],
        ], null, 'A9');

        // Sheet 2: ROTATION SAJ (Super Air Jet -> IU)
        $iuSheet = $spreadsheet->createSheet();
        $iuSheet->setTitle('ROTATION SAJ');
        $iuSheet->fromArray([
            [],
            [],
            [],
            [],
            [],
            [],
            [null, null, null, null, null, '604'],
            ['SAV', null, null, 'CGK', null, null, 'SUB'],
        ]);

        // Sheet 3: Date sheet resolved via Master Aircraft DB (Wings Air -> IW)
        $iwSheet = $spreadsheet->createSheet();
        $iwSheet->setTitle('01 OKT 2026');
        $iwSheet->fromArray([
            [],
            [],
            [],
            [],
            [null, null, null, null, null, '1854'],
            ['WFS', null, null, 'CGK', null, null, 'SUB'],
        ]);

        $relPath = 'rotations/test-rotation.xlsx';
        $absPath = Storage::path($relPath);
        @mkdir(dirname($absPath), 0777, true);

        $writer = new Xlsx($spreadsheet);
        $writer->save($absPath);
        $spreadsheet->disconnectWorksheets();

        return Rotation::create([
            'title' => 'Test Lion Group Rotation',
            'file_path' => $relPath,
            'html_path' => '',
        ]);
    }

    public function test_route_pair_and_flight_number_search_resolves_airline_prefixes_across_sheets(): void
    {
        $this->seed(RegistryPermissionSeeder::class);

        $iwAoc = Aoc::create(['code' => 'IW', 'name' => 'Wings Air', 'is_active' => true]);
        Aircraft::create(['registration' => 'PK-WFS', 'aoc_id' => $iwAoc->id, 'maskapai' => 'Wings Air', 'tipe' => 'ATR72', 'status' => 'Aktif']);

        $this->createRotationFixture();

        $user = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        // Route pair search: "cgk sub" returns all CGK -> SUB flights across JT, ID, IU, IW
        $component = Livewire::actingAs($user)
            ->test(AircraftRotationIndex::class)
            ->set('flightSearch', 'cgk sub');

        $legs = $component->viewData('searchResult')['legs'];
        $flightNumbers = collect($legs)->pluck('full_flight_no')->all();

        $this->assertContains('JT690', $flightNumbers);
        $this->assertContains('ID6406', $flightNumbers);
        $this->assertContains('IU604', $flightNumbers);
        $this->assertContains('IW1854', $flightNumbers);
        $this->assertNotContains('JT798', $flightNumbers);

        // Airline filter narrows down "cgk sub" to JT only
        $jtLegs = $component->call('setAirlineFilter', 'JT')->viewData('searchResult')['legs'];
        $this->assertSame(['JT690'], collect($jtLegs)->pluck('full_flight_no')->all());

        // Clear airline filter and search flight number "798" => resolves Lion Air JT798 (UPG -> DJJ, PK-LHI)
        $component->call('setAirlineFilter', 'JT')->set('flightSearch', '798');
        $f798 = $component->viewData('searchResult')['legs'];
        $this->assertCount(1, $f798);
        $this->assertSame('JT798', $f798[0]['full_flight_no']);
        $this->assertSame('UPG', $f798[0]['origin']);
        $this->assertSame('DJJ', $f798[0]['destination']);
        $this->assertSame('PK-LHI', $f798[0]['registration']);

        // Searching with prefix "JT798" or "PK-LHY" works too
        $component->set('flightSearch', 'JT798');
        $this->assertSame(['JT798'], collect($component->viewData('searchResult')['legs'])->pluck('full_flight_no')->all());

        // Route swap flips CGK SUB -> SUB CGK
        $component->set('flightSearch', 'cgk sub')->call('swapRoute')->assertSet('flightSearch', 'SUB CGK');
    }

    public function test_annotated_flights_like_stretcher_charter_and_unassigned_aircraft_are_parsed_and_searchable(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        Storage::fake('local');

        $spreadsheet = new Spreadsheet;

        // Sheet 0: Batik Air A320 -> ID
        $idSheet = $spreadsheet->getActiveSheet();
        $idSheet->setTitle('A320 NEO & V2500');
        $idSheet->fromArray([
            [],
            [null, null, null, null, null, '6104/STRECHER', null, null, 'ID6108 (VIP)', null, null, 'STRETCHER 6110', null, null, '6111', null, null, '6112'],
            ['BKE', null, null, 'CGK', null, null, 'SUB', null, null, 'CGK', null, null, 'SUB', null, null, 'CGK*', null, null, 'SUB (RON)'],
        ]);

        // Sheet 1: Lion Air B737-900ER -> JT
        $jtSheet = $spreadsheet->createSheet();
        $jtSheet->setTitle('B737-900ER');
        $jtSheet->fromArray([
            [],
            [null, null, null, null, null, '138/STRETCHER'],
            ['LSL', null, null, 'KNO', null, null, 'PEN'],
        ]);

        // Sheet 2: Lion Air B737-800 NG -> JT
        $ngSheet = $spreadsheet->createSheet();
        $ngSheet->setTitle('B737-800 NG');
        $ngSheet->fromArray([
            [],
            [null, null, null, null, null, '3883/CHT'],
            ['LOV', null, null, 'KOS', null, null, 'CGK'],
        ]);

        // Sheet 3: Super Air Jet -> IU
        $iuSheet = $spreadsheet->createSheet();
        $iuSheet->setTitle('ROTATION SAJ');
        $iuSheet->fromArray([
            [],
            [null, null, null, null, null, '2255/CHARTER'],
            ['SJD', null, null, 'PLW', null, null, 'MWS'],
            [],
            [null, null, null, null, null, '974'],
            ['MINUS AIRCRAFT', null, null, 'DJB', null, null, 'BTH'],
        ]);

        // Sheet 4: Wings Air -> IW
        $iwSheet = $spreadsheet->createSheet();
        $iwSheet->setTitle('01 OKT 2026');
        $iwSheet->fromArray([
            [],
            [null, null, null, null, null, 'CHT/2513S'],
            ['WFS', null, null, 'BXB', null, null, 'SOQ'],
        ]);

        $relPath = 'rotations/annotated-rotation.xlsx';
        $absPath = Storage::path($relPath);
        @mkdir(dirname($absPath), 0777, true);
        (new Xlsx($spreadsheet))->save($absPath);
        $spreadsheet->disconnectWorksheets();

        $rotation = Rotation::create([
            'title' => 'Annotated Rotation Workbook',
            'file_path' => $relPath,
            'html_path' => '',
        ]);

        $iwAoc = Aoc::create(['code' => 'IW', 'name' => 'Wings Air', 'is_active' => true]);
        Aircraft::create(['registration' => 'PK-WFS', 'aoc_id' => $iwAoc->id, 'maskapai' => 'Wings Air', 'tipe' => 'ATR72', 'status' => 'Aktif']);

        $user = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        $component = Livewire::actingAs($user)
            ->test(AircraftRotationIndex::class)
            ->call('selectRotation', $rotation->id)
            ->set('flightSearch', 'cgk sub');

        $cgkSubFlights = collect($component->viewData('searchResult')['legs'])->pluck('full_flight_no')->all();
        $this->assertEqualsCanonicalizing(['ID6104', 'ID6110', 'ID6112'], $cgkSubFlights);

        // Note: ID6108 and ID6111 are SUB -> CGK reverse legs
        $subCgkFlights = collect($component->set('flightSearch', 'sub cgk')->viewData('searchResult')['legs'])
            ->pluck('full_flight_no')
            ->all();
        $this->assertEqualsCanonicalizing(['ID6108', 'ID6111'], $subCgkFlights);

        // Search by number "6104" or note "strecher"
        $by6104 = $component->set('flightSearch', '6104')->viewData('searchResult')['legs'];
        $this->assertCount(1, $by6104);
        $this->assertSame('ID6104', $by6104[0]['full_flight_no']);
        $this->assertSame('STRECHER', $by6104[0]['flight_note']);

        $byStrecher = $component->set('flightSearch', 'strecher')->viewData('searchResult')['legs'];
        $this->assertCount(1, $byStrecher);
        $this->assertSame('ID6104', $byStrecher[0]['full_flight_no']);

        // Other real-world cases: JT138, JT3883, IU2255, IW2513S, and MINUS AIRCRAFT IU974
        $by138 = $component->set('flightSearch', '138')->viewData('searchResult')['legs'];
        $this->assertSame('JT138', $by138[0]['full_flight_no']);
        $this->assertSame('STRETCHER', $by138[0]['flight_note']);

        $by3883 = $component->set('flightSearch', '3883')->viewData('searchResult')['legs'];
        $this->assertSame('JT3883', $by3883[0]['full_flight_no']);
        $this->assertSame('CHT', $by3883[0]['flight_note']);

        $by2255 = $component->set('flightSearch', '2255')->viewData('searchResult')['legs'];
        $this->assertSame('IU2255', $by2255[0]['full_flight_no']);
        $this->assertSame('CHARTER', $by2255[0]['flight_note']);

        $by2513s = $component->set('flightSearch', '2513S')->viewData('searchResult')['legs'];
        $this->assertSame('IW2513S', $by2513s[0]['full_flight_no']);
        $this->assertSame('CHT', $by2513s[0]['flight_note']);

        $by974 = $component->set('flightSearch', '974')->viewData('searchResult')['legs'];
        $this->assertSame('IU974', $by974[0]['full_flight_no']);
        $this->assertSame('MINUS AIRCRAFT', $by974[0]['registration']);
        $this->assertSame('DJB', $by974[0]['origin']);
        $this->assertSame('BTH', $by974[0]['destination']);
    }

    public function test_copy_sheets_hidden_rows_and_schedule_revision_notes_below_are_handled_accurately(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        Storage::fake('local');

        $spreadsheet = new Spreadsheet;

        // Primary sheet: ROTATION SAJ
        $sajSheet = $spreadsheet->getActiveSheet();
        $sajSheet->setTitle('ROTATION SAJ');
        $sajSheet->fromArray([
            ['ROTATION SAJ'],
            [],
            [],
            [null, null, null, null, null, '652', null, null, '653', null, null, '706'],
            ['SGB', null, null, 'SUB', null, null, 'AAP', null, null, 'SUB', null, null, 'DPS'],
            [],
            [null, '1', null, null, '09:10', null, '10:40', '12:30', null, '13:10', "14:00\n14:35", null, '16:00'],
            [null, null, null, null, null, null, '11:10', '11;45', null, 'REV 13:45'],
            [],
            [null, null, null, null, null, '610'],
            ['SJA', null, null, 'SRG', null, null, 'CGK'],
            [],
            [null, '2', null, null, '07:00', null, '08:15'],
            [],
            [null, null, null, null, null, '620'],
            ['SJR', null, null, 'PKY', null, null, 'CGK'],
            [],
            [null, '3', null, null, '08:00', null, '09:30'],
            [],
            [null, null, null, null, null, '604'],
            ['SAV', null, null, 'CGK', null, null, 'KNO', null, null, 'SWAP PK-SGB AT CGK'],
            [],
            [null, '4', null, null, '06:00', null, '08:20'],
        ]);
        // Hide SJR registration row (0-indexed row 15 => Excel row 16)
        $sajSheet->getRowDimension(16)->setVisible(false);

        // Copy / scratch sheets that must be ignored when primary sheets exist
        $salinanSheet = $spreadsheet->createSheet();
        $salinanSheet->setTitle('Salinan SAJ');
        $salinanSheet->fromArray([
            ['SALINAN ROTATION SAJ'],
            [],
            [],
            [null, null, null, null, null, '652', null, null, '653'],
            ['SGB', null, null, 'SUB', null, null, 'AAP', null, null, 'SUB'],
            [],
            [null, '1', null, null, '09:10', null, '10:40', '12:30', null, '13:10'],
            [],
            [null, null, null, null, null, '610'],
            ['SJA', null, null, 'SRG', null, null, 'CGK'],
            [],
            [null, '2', null, null, '07:00', null, '08:15'],
            [],
            [null, null, null, null, null, '620'],
            ['SJR', null, null, 'PKY', null, null, 'CGK'],
            [],
            [null, '3', null, null, '08:00', null, '09:30'],
        ]);

        $copySheet = $spreadsheet->createSheet();
        $copySheet->setTitle('Copy of SAJ');
        $copySheet->fromArray([
            ['COPY SAJ'],
            [],
            [],
            [null, null, null, null, null, '652'],
            ['SGB', null, null, 'SUB', null, null, 'AAP'],
            [],
            [null, '1', null, null, '09:10', null, '10:40'],
        ]);

        $scratchSheet = $spreadsheet->createSheet();
        $scratchSheet->setTitle('Sheet1');
        $scratchSheet->fromArray([
            ['SCRATCH'],
            [],
            [],
            [null, null, null, null, null, '652'],
            ['SGB', null, null, 'SUB', null, null, 'AAP'],
            [],
            [null, '1', null, null, '09:10', null, '10:40'],
        ]);

        $relPath = 'rotations/copy-revision-rotation.xlsx';
        $absPath = Storage::path($relPath);
        @mkdir(dirname($absPath), 0777, true);
        (new Xlsx($spreadsheet))->save($absPath);
        $spreadsheet->disconnectWorksheets();

        $rotation = Rotation::create([
            'title' => 'Copy And Revision Rotation',
            'file_path' => $relPath,
            'html_path' => '',
        ]);

        $user = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        $component = Livewire::actingAs($user)
            ->test(AircraftRotationIndex::class)
            ->call('selectRotation', $rotation->id);

        // Searching SGB returns ONLY the 3 legs from ROTATION SAJ (never duplicated from Salinan/Copy/Sheet1, never matched via SAV remark)
        $sgbLegs = $component->set('flightSearch', 'sgb')->viewData('searchResult')['legs'];
        $this->assertCount(3, $sgbLegs);
        $this->assertSame(['ROTATION SAJ'], array_values(array_unique(array_column($sgbLegs, 'sheet_name'))));

        $this->assertSame('09:10', $sgbLegs[0]['etd']);
        $this->assertSame('11:10', $sgbLegs[0]['eta']);
        $this->assertSame('10:40', $sgbLegs[0]['original_eta']);

        $this->assertSame('11:45', $sgbLegs[1]['etd']);
        $this->assertSame('12:30', $sgbLegs[1]['original_etd']);
        $this->assertSame('13:45', $sgbLegs[1]['eta']);
        $this->assertSame('13:10', $sgbLegs[1]['original_eta']);

        $this->assertSame('14:35', $sgbLegs[2]['etd']);
        $this->assertSame('14:00', $sgbLegs[2]['original_etd']);
        $this->assertSame('16:00', $sgbLegs[2]['eta']);

        $component->assertSee('11:10')->assertDontSee('Salinan SAJ');

        // Searching SJA returns ONLY 1 leg from ROTATION SAJ (Salinan SAJ ignored)
        $sjaLegs = $component->set('flightSearch', 'sja')->viewData('searchResult')['legs'];
        $this->assertCount(1, $sjaLegs);
        $this->assertSame('ROTATION SAJ', $sjaLegs[0]['sheet_name']);

        // Searching SJR returns 0 legs (hidden row in ROTATION SAJ excluded, Salinan SAJ ignored)
        $sjrLegs = $component->set('flightSearch', 'sjr')->viewData('searchResult')['legs'];
        $this->assertCount(0, $sjrLegs);

        // Fallback safety: single-sheet workbook named Sheet1 still parses normally
        $singleWb = new Spreadsheet;
        $onlySheet = $singleWb->getActiveSheet();
        $onlySheet->setTitle('Sheet1');
        $onlySheet->fromArray([
            ['SINGLE SHEET'],
            [],
            [],
            [null, null, null, null, null, '6104'],
            ['PK-BKE', null, null, 'CGK', null, null, 'SUB'],
            [],
            [null, '1', null, null, '06:30', null, '08:00'],
        ]);
        $singleRel = 'rotations/single-sheet1-fallback.xlsx';
        (new Xlsx($singleWb))->save(Storage::path($singleRel));
        $singleWb->disconnectWorksheets();

        $singleRot = Rotation::create([
            'title' => 'Single Sheet1 Fallback',
            'file_path' => $singleRel,
            'html_path' => '',
        ]);

        $fallbackLegs = $component->call('selectRotation', $singleRot->id)
            ->set('flightSearch', 'bke')
            ->viewData('searchResult')['legs'];
        $this->assertCount(1, $fallbackLegs);
        $this->assertSame('ID6104', $fallbackLegs[0]['full_flight_no']);
        $this->assertSame('Sheet1', $fallbackLegs[0]['sheet_name']);
    }

    public function test_aog_and_maintenance_grounded_aircraft_search_and_timezone_flight_tracker_with_ground_time(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        Storage::fake('local');

        $spreadsheet = new Spreadsheet;

        // Sheet 0: BOEING Batik Air (flying CGK->UPG->CGK + grounded AOG + grounded MAINT + flying aircraft mentioning EX AOG)
        $batikSheet = $spreadsheet->getActiveSheet();
        $batikSheet->setTitle('BOEING BATIK');
        $batikSheet->fromArray([
            ['AIRCRAFT ROTATION BATIK AIR 01 OKT 2026'],
            [],
            [],
            // PK-LUV: CGK (11:40 WIB) -> UPG (13:50 WITA) [70m], ground 100m (1j 40m) @ UPG, UPG (15:30 WITA) -> CGK (15:40 WIB) [70m]
            [null, null, null, null, null, '6200', null, null, '6201'],
            ['LUV', null, null, 'CGK', null, null, 'UPG', null, null, 'CGK'],
            [],
            [null, '1', null, null, '11:40', null, '13:50', '15:30', null, '15:40'],
            [],
            // PK-BGF: SUB (10:30 WIB) -> CGK (12:00 WIB), ground 100m (1j 40m) @ CGK, CGK (13:40 WIB) -> KNO (16:00 WIB)
            [null, null, null, null, null, '6110', null, null, '6111'],
            ['BGF', null, null, 'SUB', null, null, 'CGK', null, null, 'KNO'],
            [],
            [null, '2', null, null, '10:30', null, '12:00', '13:40', null, '16:00'],
            [],
            // Grounded AOG rows
            [],
            ['LRG', null, null, 'UPG', null, null, 'AOG'],
            [],
            [],
            [],
            [],
            ['BKU', null, null, 'CGK', null, null, 'A/C AOG D/T HYD B SYS LO PR Fault'],
            [],
            [],
            [],
            [],
            // Grounded Maintenance row
            ['LFK', null, null, 'CGK', null, null, 'MAINT'],
            [],
            [],
            [],
            [null, null, null, null, null, '6500'],
            ['LKH', null, null, 'CGK', null, null, 'DPS', null, null, 'A/C EX AOG // REPOS FOR MTCE'],
            [],
            [null, '3', null, null, '07:00', null, '09:50'],
        ]);

        // Sheet 1: B737-900 ER with merged-up registration in r-1 (LGM above BTH + C-CHECK)
        $mergedSheet = $spreadsheet->createSheet();
        $mergedSheet->setTitle('B737-900 ER');
        $mergedSheet->fromArray([
            ['BOEING 737-900 ER'],
            [],
            [],
            ['LGM', null, null, null, null, null, null, '0'],
            [null, null, null, 'BTH', null, null, 'C-CHECK'],
        ]);

        $relPath = 'rotations/aog-tracker-01okt2026.xlsx';
        $absPath = Storage::path($relPath);
        @mkdir(dirname($absPath), 0777, true);
        (new Xlsx($spreadsheet))->save($absPath);
        $spreadsheet->disconnectWorksheets();

        $rotation = Rotation::create([
            'title' => 'AIRCRAFT ROTATION 01 OKT 2026',
            'file_path' => $relPath,
            'html_path' => '',
        ]);

        $user = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        $component = Livewire::actingAs($user)
            ->test(AircraftRotationIndex::class)
            ->call('selectRotation', $rotation->id);

        // 1. Timezone-accurate flight window & groundtime checks on PK-LUV
        $luvRes = $component->set('flightSearch', 'LUV')->viewData('searchResult');
        $luvLegs = $luvRes['legs'];
        $this->assertCount(2, $luvLegs);

        $this->assertSame('WIB', $luvLegs[0]['origin_tz']);
        $this->assertSame('WITA', $luvLegs[0]['dest_tz']);
        $this->assertSame(70, $luvLegs[0]['flight_duration_minutes']);
        $this->assertSame('1j 10m', $luvLegs[0]['flight_duration_label']);
        $this->assertSame(4200, $luvLegs[0]['arr_ts'] - $luvLegs[0]['dep_ts']);

        // At 12:10 WIB on 2026-10-01 (dep 11:40 WIB + 30m), progress is 30/70 = 42.9%
        $check1210 = \App\Support\StationTimezone::toUtcTimestamp('2026-10-01', '12:10', 'CGK');
        $pct1210 = round((($check1210 - $luvLegs[0]['dep_ts']) / ($luvLegs[0]['arr_ts'] - $luvLegs[0]['dep_ts'])) * 100, 1);
        $this->assertSame(42.9, $pct1210);

        $this->assertSame('UPG', $luvLegs[0]['next_ground_station']);
        $this->assertSame(100, $luvLegs[0]['next_ground_minutes']);
        $this->assertSame('1j 40m', $luvLegs[0]['next_ground_label']);
        $this->assertSame('ID6201', $luvLegs[0]['next_flight_no']);
        $this->assertSame('15:30', $luvLegs[0]['next_etd']);
        $this->assertSame(70, $luvLegs[1]['flight_duration_minutes']);

        $component->assertSee('Radar Posisi Pesawat')
            ->assertSee('1j 40m')
            ->assertSee('WIB')
            ->assertSee('WITA')
            ->assertSeeHtml('rot-tl-scroll-btn')
            ->assertSeeHtml('rot-tl-strip')
            ->assertSee('UPG (WITA)')
            ->assertSeeHtml('min-width:0;width:100%;max-width:100%')
            ->assertSeeHtml('is-matched');

        // 2. CGK turnaround 12:00 -> 13:40 = 1j 40m on PK-BGF
        $bgfLegs = $component->set('flightSearch', 'BGF')->viewData('searchResult')['legs'];
        $this->assertCount(2, $bgfLegs);
        $this->assertSame('CGK', $bgfLegs[0]['next_ground_station']);
        $this->assertSame(100, $bgfLegs[0]['next_ground_minutes']);
        $this->assertSame('1j 40m', $bgfLegs[0]['next_ground_label']);

        // 3. Searching "AOG" returns ONLY grounded AOG rows (never maintenance, never flying LKH remark)
        $aogLegs = $component->set('flightSearch', 'AOG')->viewData('searchResult')['legs'];
        $this->assertCount(2, $aogLegs);
        $this->assertEqualsCanonicalizing(['PK-LRG', 'PK-BKU'], array_column($aogLegs, 'registration'));
        foreach ($aogLegs as $row) {
            $this->assertSame('status', $row['entry_type']);
            $this->assertSame('AOG', $row['ground_status']);
        }

        // 4. Searching "MAINTENANCE" returns ONLY grounded Maintenance rows (including merged-up PK-LGM)
        $maintLegs = $component->set('flightSearch', 'MAINTENANCE')->viewData('searchResult')['legs'];
        $this->assertCount(2, $maintLegs);
        $this->assertEqualsCanonicalizing(['PK-LFK', 'PK-LGM'], array_column($maintLegs, 'registration'));

        // 5. Searching "C-CHECK" narrows to PK-LGM; direct reg searches BKU & LGM return their status row
        $ccheckLegs = $component->set('flightSearch', 'C-CHECK')->viewData('searchResult')['legs'];
        $this->assertCount(1, $ccheckLegs);
        $this->assertSame('PK-LGM', $ccheckLegs[0]['registration']);

        $bkuLegs = $component->set('flightSearch', 'BKU')->viewData('searchResult')['legs'];
        $this->assertCount(1, $bkuLegs);
        $this->assertSame('AOG', $bkuLegs[0]['ground_status']);

        $lgmLegs = $component->set('flightSearch', 'LGM')->viewData('searchResult')['legs'];
        $this->assertCount(1, $lgmLegs);
        $this->assertSame('MAINTENANCE', $lgmLegs[0]['ground_status']);
    }

    public function test_merged_registration_above_a_station_row_is_not_replaced_by_the_first_station(): void
    {
        Storage::fake('local');

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('WIDE BODY (JT)');
        $sheet->fromArray([
            [],
            ['LET', null, null, null, null, '094', null, null, '111'],
            [null, null, null, 'UPG', null, null, 'JED', null, null, 'CGK'],
        ]);

        $relPath = 'rotations/merged-reg-rotation.xlsx';
        $absPath = Storage::path($relPath);
        @mkdir(dirname($absPath), 0777, true);
        (new Xlsx($spreadsheet))->save($absPath);
        $spreadsheet->disconnectWorksheets();

        $rotation = Rotation::create([
            'title' => 'Merged Registration Workbook',
            'file_path' => $relPath,
            'html_path' => '',
        ]);

        $legs = app(RotationFlightSearchService::class)->extractLegs($rotation);

        $registrations = array_values(array_unique(array_column($legs, 'registration')));
        $this->assertNotEmpty($legs);
        $this->assertSame(['PK-LET'], $registrations);
    }

    public function test_std_sta_and_company_policy_aircraft_are_extracted_without_false_station_registrations(): void
    {
        Storage::fake('local');

        $spreadsheet = new Spreadsheet;

        // Sheet 0: ROTATION SAJ with PK-STD, PK-STA, an unattached station row, and a schedule header row
        $sajSheet = $spreadsheet->getActiveSheet();
        $sajSheet->setTitle('ROTATION SAJ');
        $sajSheet->fromArray([
            ['STD', 'ETD', 'STA', 'CGK', null, null, 'ETA'],
            [null, null, null, null, null, '697', null, null, '680'],
            ['STD', null, null, 'PNK', null, null, 'CGK', null, null, 'SUB'],
            [],
            ['STA', null, null, 'BTH', null, null, 'STBY'],
            [],
            // Station-only row with empty left cells must never book CGK as PK-CGK
            [null, null, null, null, null, '999'],
            [null, null, null, 'CGK', null, null, 'SUB'],
        ]);

        // Sheet 1: 01 OKT 2026 with PK-WHU (COMPANY POLICY), charter flight row (CHT/2512), and 3-row merged reg
        $octSheet = $spreadsheet->createSheet();
        $octSheet->setTitle('01 OKT 2026');
        $octSheet->fromArray([
            [],
            ['WHU', null, null, 'UPG', null, null, 'COMPANY POLICY'],
            [],
            [null, null, null, null, null, 'CHT/2512', null, null, 'CHT/2513S'],
            [],
            ['WFS', null, null, null, null, null, null, null],
            [null, null, null, null, null, '1854'],
            [null, null, null, 'CGK', null, null, 'DPS'],
        ]);

        $relPath = 'rotations/std-sta-whu-rotation.xlsx';
        $absPath = Storage::path($relPath);
        @mkdir(dirname($absPath), 0777, true);
        (new Xlsx($spreadsheet))->save($absPath);
        $spreadsheet->disconnectWorksheets();

        $iwAoc = Aoc::create(['code' => 'IW', 'name' => 'Wings Air', 'is_active' => true]);
        Aircraft::create(['registration' => 'PK-WFS', 'aoc_id' => $iwAoc->id, 'maskapai' => 'Wings Air', 'tipe' => 'ATR72', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-WHU', 'aoc_id' => $iwAoc->id, 'maskapai' => 'Wings Air', 'tipe' => 'ATR72', 'status' => 'Aktif']);

        $rotation = Rotation::create([
            'title' => 'STD STA WHU Rotation',
            'file_path' => $relPath,
            'html_path' => '',
        ]);

        $svc = app(RotationFlightSearchService::class);
        $legs = $svc->extractLegs($rotation);
        $registrations = array_values(array_unique(array_column($legs, 'registration')));

        $this->assertContains('PK-STD', $registrations);
        $this->assertContains('PK-STA', $registrations);
        $this->assertContains('PK-WHU', $registrations);
        $this->assertContains('PK-WFS', $registrations);
        $this->assertNotContains('PK-PNK', $registrations);
        $this->assertNotContains('PK-CGK', $registrations);
        $this->assertNotContains('PK-CHT', $registrations);

        // Searching explicit PK-CGK must return 0 (must not match PK-STD flying PNK -> CGK -> SUB)
        $this->assertCount(0, $svc->search($rotation, 'PK-CGK')['legs']);
        $this->assertCount(2, $svc->search($rotation, 'PK-STD')['legs']);
        $this->assertCount(2, $svc->search($rotation, 'STD')['legs']);
        $this->assertCount(1, $svc->search($rotation, 'PK-STA')['legs']);
        $this->assertCount(1, $svc->search($rotation, 'STA')['legs']);

        $whuRes = $svc->search($rotation, 'PK-WHU')['legs'];
        $this->assertCount(1, $whuRes);
        $this->assertSame('GROUNDED', $whuRes[0]['ground_status']);
        $this->assertSame('UPG', $whuRes[0]['origin']);
    }

    public function test_rotation_search_renders_sync_wire_keys_resets_radar_on_switch_and_jumps_from_radar(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        Storage::fake('local');

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('ROTATION ID');
        $sheet->fromArray([
            ['ROTATION ID'],
            [],
            [],
            [null, null, null, null, null, '6104'],
            ['BKY', null, null, 'CGK', null, null, 'SUB'],
            [],
            [null, '1', null, null, '08:00', null, '09:30'],
        ]);

        $relPath = 'rotations/sync-test-rotation.xlsx';
        $absPath = Storage::path($relPath);
        @mkdir(dirname($absPath), 0777, true);
        (new Xlsx($spreadsheet))->save($absPath);
        $spreadsheet->disconnectWorksheets();

        $rotation = Rotation::create([
            'title' => 'ROTATION 20 DEC 2026',
            'file_path' => $relPath,
            'html_path' => '',
        ]);

        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => 'CGK']);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        Livewire::actingAs($user)
            ->test(AircraftRotationIndex::class)
            ->call('selectRotation', $rotation->id)
            ->set('airlineFilter', 'JT')
            ->call('syncSearchFromRadar', 'PK-BKY')
            ->assertSet('flightSearch', 'PK-BKY')
            ->assertSet('airlineFilter', '')
            ->assertSeeHtml('wire:key="rot-tracker-'.$rotation->id.'-')
            ->assertSeeHtml('wire:key="rot-tl-'.$rotation->id.'-')
            ->assertSeeHtml('wire:key="rot-leg-'.$rotation->id.'-')
            ->assertSee('Jadwal · ')
            ->set('liveRadarResult', [
                'status' => 'airborne',
                'status_label' => 'Airborne',
                'registration' => 'PK-BKY',
                'lat' => -6.2,
                'lon' => 107.0,
                'altitude_ft' => 28000,
                'ground_speed_kt' => 420,
                'ground_speed_kmh' => 778,
                'heading_deg' => 110,
                'squawk' => '1234',
                'seen_seconds' => 3,
                'distance_to_dest_km' => 120,
                'route_progress_pct' => 50,
                'eta_minutes' => 15,
            ])
            ->set('liveAircraftSnapshots', [
                'PK-BKY' => [
                    'status' => 'airborne',
                    'status_label' => 'Airborne',
                    'altitude_ft' => 28000,
                    'ground_speed_kt' => 420,
                    'checked_at' => '14:00',
                ],
            ])
            ->call('selectRotation', $rotation->id)
            ->assertSet('liveRadarResult', null)
            ->assertSet('liveAircraftSnapshots', [])
            ->assertDispatched('radar-map-updated');
    }
}
