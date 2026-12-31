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

    public function test_lookup_by_registration_returns_airborne_telemetry_route_geometry_and_cache(): void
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
                    'lat' => -6.8000,
                    'lon' => 109.7000,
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
        $this->assertSame('Airborne', $first['status_label']);
        $this->assertSame('PK-LQP', $first['registration']);
        $this->assertSame('B739', $first['aircraft_type']);
        $this->assertSame('JT 610', $first['flight_number']);
        $this->assertSame('FL320', $first['flight_level']);
        $this->assertSame(440, $first['ground_speed_kt']);
        $this->assertSame('Naik', $first['vertical_trend']);
        $this->assertSame('CGK', $first['origin']);
        $this->assertSame('SUB', $first['destination']);
        $this->assertIsArray($first['origin_coords']);
        $this->assertIsArray($first['destination_coords']);
        $this->assertGreaterThan(10, $first['route_progress_pct']);
        $this->assertLessThan(90, $first['route_progress_pct']);
        $this->assertGreaterThan(0, $first['distance_to_dest_km']);
        $this->assertGreaterThan(0, $first['eta_minutes']);
        $this->assertSame('adsbdb', $first['route_source']);
        $this->assertSame('SRG', $first['nearest_airport']['code']);
        $this->assertSame('adsb.lol', $first['source']);
        $this->assertFalse($first['from_cache']);

        $second = $tracker->lookup('PK-LQP');
        $this->assertTrue($second['from_cache']);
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
        $this->assertSame('On Ground', $res['status_label']);
        $this->assertSame('airplanes.live', $res['source']);
        $this->assertSame('PK-BKY', $res['registration']);
        $this->assertSame('ID 6510', $res['flight_number']);
        $this->assertSame('CGK', $res['nearest_airport']['code']);
    }

    public function test_scan_zone_filters_lion_group_and_falls_back_to_airplanes_live(): void
    {
        Http::fake([
            'api.adsb.lol/v2/point/*' => Http::response(['error' => 'down'], 503),
            'api.airplanes.live/v2/point/*' => Http::response([
                'ac' => [
                    [
                        'r' => 'PK-LQP',
                        't' => 'B739',
                        'flight' => 'LNI798',
                        'alt_baro' => 30000,
                        'gs' => 430,
                        'track' => 95,
                        'lat' => -6.5,
                        'lon' => 108.2,
                        'seen_pos' => 1.2,
                    ],
                    [
                        'r' => 'PK-GIA',
                        't' => 'B738',
                        'flight' => 'GIA402',
                        'alt_baro' => 28000,
                        'gs' => 420,
                        'track' => 90,
                        'lat' => -6.4,
                        'lon' => 108.5,
                        'seen_pos' => 1.5,
                    ],
                    [
                        'r' => 'PK-BKY',
                        't' => 'A320',
                        'flight' => 'BTK6510',
                        'alt_baro' => 'ground',
                        'gs' => 0,
                        'track' => 180,
                        'lat' => -6.1256,
                        'lon' => 106.6559,
                        'seen_pos' => 0.8,
                    ],
                ],
            ], 200),
        ]);

        $tracker = app(LiveAircraftTrackerService::class);
        $lionOnly = $tracker->scanZone('java', true);
        $this->assertSame('airplanes.live', $lionOnly['source']);
        $this->assertSame(2, $lionOnly['count']);
        $this->assertSame(3, $lionOnly['total_regional']);
        $this->assertSame(1, $lionOnly['airborne_count']);
        $this->assertSame(1, $lionOnly['ground_count']);

        $allTraffic = $tracker->scanZone('java', false);
        $this->assertSame(3, $allTraffic['count']);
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

    public function test_aircraft_rotation_flight_radar_has_clean_ui_and_preserves_rotations_and_lgt(): void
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
            'api.adsb.lol/v2/point/*' => Http::response([
                'ac' => [[
                    'r' => 'PK-LQP',
                    't' => 'B739',
                    'flight' => 'LNI798',
                    'alt_baro' => 28000,
                    'gs' => 420,
                    'track' => 90,
                    'lat' => -7.38,
                    'lon' => 112.78,
                    'seen_pos' => 1.0,
                ]],
            ], 200),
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
            ->assertSee('Flight Radar')
            ->assertSee('class="mod-toolbar rot-radar-toolbar"', false)
            ->assertSee('class="rot-live-toolbar"', false)
            ->assertDontSee('mod-filters rot-live-toolbar', false)
            ->assertDontSee('Read-Only')
            ->assertDontSee('adsb.lol')
            ->assertDontSee('airplanes.live')
            ->assertDontSee('Tidak menimpa')
            ->call('loadRadarZone', 'java')
            ->assertDispatched('radar-map-updated')
            ->assertSee('PK-LQP')
            ->call('selectRadarAircraft', 'PK-LQP')
            ->assertSee('Airborne')
            ->assertSee('JT 798')
            ->assertSee('CGK')
            ->assertSee('UPG')
            ->assertSee('FL280')
            ->assertSee('cbmFlightRadarMap', false);

        $this->assertSame(1, Rotation::count());
        $this->assertSame('ROTATION BATIK 19 DEC 2026', $rotation->fresh()->title);
        $this->assertSame(1, LgtRecord::count());
        $freshLgt = $lgt->fresh();
        $this->assertSame('08:00', $freshLgt->sta_time);
        $this->assertSame('11:00', $freshLgt->std_time);
        $this->assertSame('Seat inspection kept intact', $freshLgt->cbm_action);
    }

    public function test_ac_movement_radar_modal_shows_clean_copy_and_mini_map_without_mutating_tables(): void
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
            ->assertDispatched('acm-radar-updated')
            ->assertSet('isLiveRadarModalOpen', true)
            ->assertSet('liveRadarReg', 'PK-LQP')
            ->assertSee('Flight Radar')
            ->assertSee('On Ground')
            ->assertSee('CGK')
            ->assertSee('acmMiniRadarCanvas', false)
            ->assertDontSee('Read-Only')
            ->assertDontSee('adsb.lol')
            ->call('closeLiveRadarModal')
            ->assertSet('isLiveRadarModalOpen', false);

        $this->assertSame(1, AcRon::count());
        $this->assertSame('PK-LQP / JT610', $ron->fresh()->reg_flt);
        $this->assertSame('A12', $ron->fresh()->stand);
    }

    public function test_scan_zone_all_indonesia_merges_regions_deduplicates_by_hex_and_enriches_metadata(): void
    {
        Http::fake([
            'api.adsb.lol/v2/point/-6.8/109.5/250' => Http::response([
                'ac' => [
                    [
                        'hex' => '8a0111',
                        'r' => 'PK-LQP',
                        't' => 'B739',
                        'flight' => 'LNI610',
                        'alt_baro' => 36000,
                        'baro_rate' => -450,
                        'gs' => 455,
                        'track' => 95,
                        'lat' => -6.80,
                        'lon' => 109.50,
                        'seen_pos' => 1.2,
                    ],
                    [
                        'hex' => '8a0222',
                        'r' => 'PK-BKY',
                        't' => 'A320',
                        'flight' => 'BTK6510',
                        'alt_baro' => 'ground',
                        'gs' => 0,
                        'track' => 180,
                        'lat' => -6.1256,
                        'lon' => 106.6559,
                        'seen_pos' => 0.5,
                    ],
                ],
            ], 200),
            'api.adsb.lol/v2/point/-8.6/116.5/250' => Http::response([
                'ac' => [
                    // Duplicate hex from java overlap should be deduplicated
                    [
                        'hex' => '8a0111',
                        'r' => 'PK-LQP',
                        't' => 'B739',
                        'flight' => 'LNI610',
                        'alt_baro' => 36000,
                        'baro_rate' => -450,
                        'gs' => 455,
                        'track' => 95,
                        'lat' => -6.80,
                        'lon' => 109.50,
                        'seen_pos' => 1.8,
                    ],
                    [
                        'hex' => '8a0333',
                        'r' => 'PK-IUJ',
                        't' => 'A320',
                        'flight' => 'SJV732',
                        'alt_baro' => 15000,
                        'baro_rate' => 1400,
                        'gs' => 360,
                        'track' => 275,
                        'lat' => -8.74,
                        'lon' => 115.20,
                        'seen_pos' => 2.1,
                    ],
                ],
            ], 200),
            'api.adsb.lol/v2/point/*' => Http::response(['ac' => []], 200),
        ]);

        $res = app(LiveAircraftTrackerService::class)->scanZone('all', true, true);

        $this->assertSame('all', $res['zone']);
        $this->assertSame('All Indonesia', $res['label']);
        $this->assertSame('adsb.lol', $res['source']);
        $this->assertSame(3, $res['count']);
        $this->assertSame(3, $res['total_regional']);
        $this->assertSame(2, $res['airborne_count']);
        $this->assertSame(1, $res['ground_count']);

        $byReg = collect($res['aircraft'])->keyBy('registration');
        $this->assertSame('JT', $byReg['PK-LQP']['airline_code']);
        $this->assertSame('Lion Air', $byReg['PK-LQP']['airline_name']);
        $this->assertSame('high', $byReg['PK-LQP']['altitude_band']);
        $this->assertSame(-450, $byReg['PK-LQP']['vertical_rate_fpm']);

        $this->assertSame('IU', $byReg['PK-IUJ']['airline_code']);
        $this->assertSame('Super Air Jet', $byReg['PK-IUJ']['airline_name']);
        $this->assertSame('low', $byReg['PK-IUJ']['altitude_band']);
        $this->assertSame(1400, $byReg['PK-IUJ']['vertical_rate_fpm']);

        $this->assertSame('ID', $byReg['PK-BKY']['airline_code']);
        $this->assertSame('Batik Air', $byReg['PK-BKY']['airline_name']);
        $this->assertSame('ground', $byReg['PK-BKY']['altitude_band']);
    }

    public function test_lookup_falls_back_to_adsb_fi_and_returns_enriched_telemetry_and_emergency_alert(): void
    {
        Http::fake([
            'api.adsb.lol/v2/reg/PK-LQP' => Http::response(['error' => 'down'], 503),
            'api.airplanes.live/v2/reg/PK-LQP' => Http::response(['error' => 'down'], 503),
            'opendata.adsb.fi/api/v2/registration/PK-LQP' => Http::response([
                'aircraft' => [[
                    'hex' => '8a0123',
                    'r' => 'PK-LQP',
                    't' => 'B739',
                    'flight' => 'LNI610',
                    'alt_baro' => 28000,
                    'nav_altitude_mcp' => 35008,
                    'gs' => 430,
                    'ias' => 285,
                    'mach' => 0.78,
                    'track' => 105,
                    'baro_rate' => 900,
                    'squawk' => '7700',
                    'emergency' => 'general',
                    'lat' => -6.8000,
                    'lon' => 109.7000,
                    'seen_pos' => 1.4,
                ]],
            ], 200),
            'api.adsbdb.com/v0/callsign/LNI610' => Http::response([
                'response' => [
                    'flightroute' => [
                        'airline' => ['name' => 'Lion Air', 'iata' => 'JT'],
                        'origin' => ['iata_code' => 'CGK', 'municipality' => 'Jakarta'],
                        'destination' => ['iata_code' => 'UPG', 'municipality' => 'Makassar'],
                    ],
                ],
            ], 200),
        ]);

        $res = app(LiveAircraftTrackerService::class)->lookup('PK-LQP', null, true);

        $this->assertSame('adsb.fi', $res['source']);
        $this->assertSame('airborne', $res['status']);
        $this->assertSame(35008, $res['selected_altitude_ft']);
        $this->assertSame(285, $res['ias_kt']);
        $this->assertSame(0.78, $res['mach']);
        $this->assertTrue($res['emergency_alert']);
        $this->assertSame('7700', $res['squawk']);
        $this->assertSame('cruise', $res['altitude_band']);
        $this->assertIsString($res['eta_local_time']);
        $this->assertStringContainsString('WITA', $res['eta_local_time']);
        $this->assertSame([], $res['rotation_legs']);
    }

    public function test_aircraft_rotation_radar_filters_station_focus_auto_refresh_and_trail_work_without_mutating_db(): void
    {
        $admin = $this->adminUser();
        $rotation = Rotation::create([
            'title' => 'ROTATION LION 20 DEC 2026',
            'file_path' => 'rotations/nonexistent.xlsx',
            'html_path' => '',
        ]);
        $lgt = LgtRecord::create([
            'work_date' => '2026-12-20',
            'station' => 'CGK',
            'aircraft_registration' => 'PK-LQP',
            'sta_time' => '09:00',
            'std_time' => '12:00',
            'cbm_action' => 'Cabin check untouched',
        ]);

        Http::fake([
            'api.adsb.lol/v2/point/*' => Http::response([
                'ac' => [
                    [
                        'hex' => '8a0111',
                        'r' => 'PK-LQP',
                        't' => 'B739',
                        'flight' => 'LNI610',
                        'alt_baro' => 30000,
                        'gs' => 440,
                        'track' => 100,
                        'lat' => -6.20,
                        'lon' => 106.80,
                        'seen_pos' => 1.0,
                    ],
                    [
                        'hex' => '8a0222',
                        'r' => 'PK-BKY',
                        't' => 'A320',
                        'flight' => 'BTK6510',
                        'alt_baro' => 'ground',
                        'gs' => 0,
                        'track' => 180,
                        'lat' => -7.3798,
                        'lon' => 112.7870,
                        'seen_pos' => 1.1,
                    ],
                ],
            ], 200),
            'api.adsb.lol/v2/reg/PK-LQP' => Http::sequence()
                ->push([
                    'ac' => [[
                        'hex' => '8a0111',
                        'r' => 'PK-LQP',
                        't' => 'B739',
                        'flight' => 'LNI610',
                        'alt_baro' => 30000,
                        'gs' => 440,
                        'track' => 100,
                        'lat' => -6.2000,
                        'lon' => 106.8000,
                    ]],
                ], 200)
                ->push([
                    'ac' => [[
                        'hex' => '8a0111',
                        'r' => 'PK-LQP',
                        't' => 'B739',
                        'flight' => 'LNI610',
                        'alt_baro' => 32000,
                        'gs' => 445,
                        'track' => 102,
                        'lat' => -6.2500,
                        'lon' => 107.0500,
                    ]],
                ], 200),
            'api.adsbdb.com/v0/callsign/LNI610' => Http::response([
                'response' => [
                    'flightroute' => [
                        'origin' => ['iata_code' => 'CGK', 'municipality' => 'Jakarta'],
                        'destination' => ['iata_code' => 'SUB', 'municipality' => 'Surabaya'],
                    ],
                ],
            ], 200),
        ]);

        Livewire::actingAs($admin)
            ->test(AircraftRotationIndex::class)
            ->assertDontSee('Read-Only')
            ->assertDontSee('adsb.lol')
            ->assertDontSee('airplanes.live')
            ->assertDontSee('adsb.fi')
            ->assertDontSee('Tidak menimpa')
            ->call('loadRadarZone', 'java')
            ->assertSee('PK-LQP')
            ->assertSee('PK-BKY')
            ->call('setRadarAirlineFilter', 'JT')
            ->assertSet('radarAirlineFilter', 'JT')
            ->call('setRadarStatusFilter', 'airborne')
            ->assertSet('radarStatusFilter', 'airborne')
            ->call('setRadarAirlineFilter', 'JT')
            ->call('setRadarStatusFilter', 'airborne')
            ->call('focusRadarAirport', 'SUB')
            ->assertSet('radarStationFocus', 'SUB')
            ->assertSee('Near SUB')
            ->call('clearRadarStationFocus')
            ->assertSet('radarStationFocus', '')
            ->call('toggleRadarAutoRefresh')
            ->assertSet('radarAutoRefresh', true)
            ->call('selectRadarAircraft', 'PK-LQP')
            ->assertCount('liveRadarTrail', 1)
            ->call('refreshActiveRadar')
            ->assertCount('liveRadarTrail', 2)
            ->call('backToRadarZone')
            ->assertSet('liveRadarResult', null)
            ->assertCount('liveRadarTrail', 0);

        $this->assertSame(1, Rotation::count());
        $this->assertSame('ROTATION LION 20 DEC 2026', $rotation->fresh()->title);
        $this->assertSame(1, LgtRecord::count());
        $this->assertSame('Cabin check untouched', $lgt->fresh()->cbm_action);
    }
}
