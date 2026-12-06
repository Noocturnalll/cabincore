<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\AircraftRotation\Index as AircraftRotationIndex;
use App\Models\Aircraft;
use App\Models\Aoc;
use App\Models\Rotation;
use App\Models\User;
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
}
