<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\AcMovement\Index as AcMovementIndex;
use App\Livewire\Modules\AircraftRotation\Index as AircraftRotationIndex;
use App\Models\AcRon;
use App\Models\LgtRecord;
use App\Models\Rotation;
use App\Models\User;
use App\Services\FlightTracking\LiveAircraftTrackerService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class LiveAircraftTrackerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seed(RegistryPermissionSeeder::class);
    }

    private function adminUser(): User
    {
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_lookup_by_registration_returns_airborne_telemetry_route_and_nearest_airport(): void
    {
        Http::fake([
            'api.adsb.lol/v2/reg/PK-LQP' => Http::response([
                'ac' => [[
                    'hex' => '8a0123',
                    'r' => 'PK-LQP',
                    't' => 'B739',
                    'flight' => 'LNI610 ',
                    'alt_baro' => 32000,
                    'gs' => 440,
                    'track' => 110,
                    'baro_rate' => 1200,
                    'squawk' => '4512',
                    'lat' => -6.1500,
                    'lon' => 106.7000,
                    'seen_pos' => 2.5,
                ]],
            ], 200),
            'api.adsbdb.com/v0/callsign/LNI610' => Http::response([
                'response' => [
                    'flightroute' => [
                        'airline' => ['name' => 'Lion Air', 'iata' => 'JT'],
                        'origin' => ['iata_code' => 'CGK', 'municipality' => 'Jakarta', 'name' => 'Soekarno-Hatta'],
                        'destination' => ['iata_code' => 'SUB', 'municipality' => 'Surabaya', 'name' => 'Juanda'],
                    ],
                ],
            ], 200),
        ]);

        $tracker = app(LiveAircraftTrackerService::class);
        $first = $tracker->lookup('pklqp');

        $this->assertSame('airborne', $first['status']);
        $this->assertSame('PK-LQP', $first['registration']);
        $this->assertSame('B739', $first['aircraft_type']);
        $this->assertSame('JT 610', $first['flight_number']);
        $this->assertSame('FL320', $first['flight_level']);
        $this->assertSame(440, $first['ground_speed_kt']);
        $this->assertSame('Naik', $first['vertical_trend']);
        $this->assertSame('CGK', $first['origin']);
        $this->assertSame('SUB', $first['destination']);
        $this->assertSame('adsbdb', $first['route_source']);
        $this->assertSame('CGK', $first['nearest_airport']['code']);
        $this->assertSame('adsb.lol', $first['source']);
        $this->assertFalse($first['from_cache']);

        // Second lookup serves cached result without extra HTTP requests
        $second = $tracker->lookup('PK-LQP');
        $this->assertTrue($second['from_cache']);
        $this->assertSame('PK-LQP', $second['registration']);
        Http::assertSentCount(2);
    }

    public function test_lookup_falls_back_to_airplanes_live_and_detects_on_ground_by_flight_number(): void
    {
        Http::fake([
            'api.adsb.lol/v2/callsign/BTK6510' => Http::response(['error' => 'upstream down'], 500),
            'api.airplanes.live/v2/callsign/BTK6510' => Http::response([
                'ac' => [[
                    'hex' => '8a0456',
                    'r' => 'PK-BKY',
                    't' => 'A320',
                    'flight' => 'BTK6510',
                    'alt_baro' => 'ground',
                    'gs' => 12,
                    'track' => 250,
                    'lat' => -6.1260,
                    'lon' => 106.6560,
                    'seen_pos' => 1.0,
                ]],
            ], 200),
            'api.adsbdb.com/v0/callsign/BTK6510' => Http::response(['response' => []], 404),
        ]);

        $res = app(LiveAircraftTrackerService::class)->lookup('ID6510');

        $this->assertSame('on_ground', $res['status']);
        $this->assertSame('airplanes.live', $res['source']);
        $this->assertSame('PK-BKY', $res['registration']);
        $this->assertSame('ID 6510', $res['flight_number']);
        $this->assertSame('CGK', $res['nearest_airport']['code']);
    }

    public function test_invalid_query_is_rejected_without_outbound_http_requests(): void
    {
        Http::fake();
        $tracker = app(LiveAircraftTrackerService::class);

        foreach (['../../etc/passwd', 'http://127.0.0.1', 'A', '   '] as $badInput) {
            $res = $tracker->lookup($badInput);
            $this->assertSame('invalid', $res['status'], "Expected invalid status for {$badInput}");
        }

        Http::assertNothingSent();
    }

    public function test_aircraft_rotation_live_radar_is_strictly_read_only_and_preserves_rotations_and_lgt(): void
    {
        $admin = $this->adminUser();
        $rotation = Rotation::create([
            'title' => 'ROTATION BATIK 19 DEC 2026',
            'file_path' => 'rotations/sample-nonexistent.xlsx',
            'html_path' => '',
        ]);
        $lgt = LgtRecord::create([
            'work_date' => '2026-12-19',
            'station' => 'CGK',
            'aircraft_registration' => 'PK-LQP',
            'sta_time' => '08:00',
            'std_time' => '11:00',
            'cbm_action' => 'Seat inspection kept intact',
        ]);

        Http::fake([
            'api.adsb.lol/v2/reg/PK-LQP' => Http::response([
                'ac' => [[
                    'hex' => '8a0123',
                    'r' => 'PK-LQP',
                    't' => 'B739',
                    'flight' => 'LNI798',
                    'alt_baro' => 28000,
                    'gs' => 420,
                    'track' => 90,
                    'lat' => -7.38,
                    'lon' => 112.78,
                ]],
            ], 200),
            'api.adsbdb.com/v0/callsign/LNI798' => Http::response([
                'response' => [
                    'flightroute' => [
                        'origin' => ['iata_code' => 'CGK', 'municipality' => 'Jakarta'],
                        'destination' => ['iata_code' => 'UPG', 'municipality' => 'Makassar'],
                    ],
                ],
            ], 200),
        ]);

        Livewire::actingAs($admin)
            ->test(AircraftRotationIndex::class)
            ->set('liveRadarQuery', 'PK-LQP')
            ->call('checkLiveRadar')
            ->assertSee('Airborne (Terbang)')
            ->assertSee('JT 798')
            ->assertSee('CGK')
            ->assertSee('UPG')
            ->assertSee('FL280')
            ->call('checkLiveAircraft', 'PK-LQP');

        $this->assertSame(1, Rotation::count());
        $this->assertSame('ROTATION BATIK 19 DEC 2026', $rotation->fresh()->title);
        $this->assertSame(1, LgtRecord::count());
        $freshLgt = $lgt->fresh();
        $this->assertSame('08:00', $freshLgt->sta_time);
        $this->assertSame('11:00', $freshLgt->std_time);
        $this->assertSame('Seat inspection kept intact', $freshLgt->cbm_action);
    }

    public function test_ac_movement_live_radar_modal_works_read_only_without_mutating_movement_tables(): void
    {
        $admin = $this->adminUser();
        $ron = AcRon::create([
            'ron_date' => '2026-12-19',
            'no_seq' => 1,
            'reg_flt' => 'PK-LQP / JT610',
            'stand' => 'A12',
            'route' => 'CGK-SUB',
        ]);

        Http::fake([
            'api.adsb.lol/v2/reg/PK-LQP' => Http::response([
                'ac' => [[
                    'hex' => '8a0123',
                    'r' => 'PK-LQP',
                    't' => 'B739',
                    'flight' => 'LNI610',
                    'alt_baro' => 'ground',
                    'gs' => 0,
                    'lat' => -6.1256,
                    'lon' => 106.6559,
                ]],
            ], 200),
            'api.adsbdb.com/v0/callsign/LNI610' => Http::response(['response' => []], 404),
        ]);

        Livewire::actingAs($admin)
            ->test(AcMovementIndex::class)
            ->call('checkLiveRadar', 'PK-LQP / JT610')
            ->assertSet('isLiveRadarModalOpen', true)
            ->assertSet('liveRadarReg', 'PK-LQP')
            ->assertSee('Live Radar ADS-B (Read-Only)')
            ->assertSee('On Ground (Di Darat)')
            ->assertSee('CGK')
            ->call('closeLiveRadarModal')
            ->assertSet('isLiveRadarModalOpen', false);

        $this->assertSame(1, AcRon::count());
        $this->assertSame('PK-LQP / JT610', $ron->fresh()->reg_flt);
        $this->assertSame('A12', $ron->fresh()->stand);
    }
}
