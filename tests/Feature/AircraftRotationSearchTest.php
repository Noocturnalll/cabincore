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
}
