<?php

namespace App\Services\FlightTracking;

use App\Models\Rotation;
use App\Services\Rotation\RotationFlightSearchService;
use App\Support\StationTimezone;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Read-only, cache-backed live aircraft tracking service using community ADS-B feeds
 * (adsb.lol primary, airplanes.live fallback, adsbdb route lookup, and optional read-only fallback
 * to the uploaded Aircraft Rotation Excel schedule). Never writes to any database table or storage file.
 */
class LiveAircraftTrackerService
{
    private const CACHE_TTL_SECONDS = 60;

    private const ZONE_CACHE_TTL_SECONDS = 45;

    private const ROUTE_CACHE_TTL_SECONDS = 1800;

    private const CONNECT_TIMEOUT_SECONDS = 3;

    private const REQUEST_TIMEOUT_SECONDS = 5;

    private const USER_AGENT = 'CBM-Operations-Portal/1.0';

    /** @var array<string, string> */
    private const IATA_TO_ICAO = [
        'JT' => 'LNI',
        'ID' => 'BTK',
        'IU' => 'SJV',
        'IW' => 'WON',
        'OD' => 'MXD',
        'SL' => 'TLM',
        'GA' => 'GIA',
        'QG' => 'CTV',
        'QZ' => 'AWQ',
        'SJ' => 'SJY',
        'IN' => 'LKN',
        'IP' => 'PAS',
        '8B' => 'TNU',
    ];

    /** @var array<string, string> */
    private const ICAO_TO_IATA = [
        'LNI' => 'JT',
        'BTK' => 'ID',
        'SJV' => 'IU',
        'WON' => 'IW',
        'MXD' => 'OD',
        'TLM' => 'SL',
        'GIA' => 'GA',
        'CTV' => 'QG',
        'AWQ' => 'QZ',
        'SJY' => 'SJ',
        'LKN' => 'IN',
        'PAS' => 'IP',
        'TNU' => '8B',
    ];

    /** @var array<string, string> */
    private const AIRLINE_NAMES = [
        'JT' => 'Lion Air',
        'ID' => 'Batik Air',
        'IU' => 'Super Air Jet',
        'IW' => 'Wings Air',
        'OD' => 'Batik Air Malaysia',
        'SL' => 'Thai Lion Air',
        'GA' => 'Garuda Indonesia',
        'QG' => 'Citilink',
        'QZ' => 'AirAsia',
        'SJ' => 'Sriwijaya Air',
        'IN' => 'NAM Air',
        'IP' => 'Pelita Air',
        '8B' => 'TransNusa',
    ];

    /** @var array<int, string> */
    private const LION_GROUP_CALLSIGNS = ['LNI', 'BTK', 'SJV', 'WON', 'MXD', 'TLM'];

    /** @var array<int, string> */
    private const LION_GROUP_REG_PREFIXES = [
        'PK-L', 'PK-B', 'PK-S', 'PK-W', 'PK-M', 'PK-O', 'PK-Y',
        '9M-L', '9M-M', 'HS-L',
    ];

    /** @var array<string, array{label: string, lat: float, lon: float, radius: int, zoom: int}> */
    private const RADAR_ZONES = [
        'all' => ['label' => 'All Indonesia', 'lat' => -2.2, 'lon' => 117.5, 'radius' => 250, 'zoom' => 5],
        'java' => ['label' => 'Jawa & Jakarta', 'lat' => -6.8, 'lon' => 109.5, 'radius' => 250, 'zoom' => 7],
        'sumatra' => ['label' => 'Sumatera & Batam', 'lat' => 0.5, 'lon' => 102.0, 'radius' => 250, 'zoom' => 6],
        'bali' => ['label' => 'Bali & NT', 'lat' => -8.6, 'lon' => 116.5, 'radius' => 250, 'zoom' => 7],
        'kalimantan' => ['label' => 'Kalimantan', 'lat' => -1.5, 'lon' => 114.5, 'radius' => 250, 'zoom' => 6],
        'sulawesi' => ['label' => 'Sulawesi & Makassar', 'lat' => -3.0, 'lon' => 120.5, 'radius' => 250, 'zoom' => 6],
        'papua' => ['label' => 'Papua & Maluku', 'lat' => -2.8, 'lon' => 134.5, 'radius' => 250, 'zoom' => 6],
    ];

    /** @var array<int, string> */
    private const REGIONAL_ZONE_KEYS = ['java', 'sumatra', 'bali', 'kalimantan', 'sulawesi', 'papua'];

    /** @var array<int, string> */
    private const MAJOR_AIRPORT_CODES = [
        'CGK', 'SUB', 'DPS', 'UPG', 'KNO', 'BTH', 'BPN', 'YIA', 'SRG', 'PLM', 'MDC', 'DJJ',
        'PKU', 'PDG', 'BDJ', 'PNK', 'LOP', 'AMQ',
    ];

    /** @var array<string, array{0: float, 1: float, 2: string}> */
    private const AIRPORTS = [
        'CGK' => [-6.1256, 106.6559, 'Soekarno-Hatta Jakarta'],
        'HLP' => [-6.2666, 106.8910, 'Halim Perdanakusuma Jakarta'],
        'SUB' => [-7.3798, 112.7870, 'Juanda Surabaya'],
        'DPS' => [-8.7482, 115.1672, 'I Gusti Ngurah Rai Bali'],
        'UPG' => [-5.0616, 119.5540, 'Sultan Hasanuddin Makassar'],
        'KNO' => [3.6422, 98.8853, 'Kualanamu Medan'],
        'BTH' => [1.1210, 104.1186, 'Hang Nadim Batam'],
        'BPN' => [-1.2683, 116.8945, 'SAMS Sepinggan Balikpapan'],
        'AAP' => [-0.3745, 117.2512, 'APT Pranoto Samarinda'],
        'PLM' => [-2.8983, 104.6999, 'Sultan Mahmud Badaruddin II'],
        'PDG' => [-0.7869, 100.2806, 'Minangkabau Padang'],
        'PKU' => [0.4608, 101.4445, 'Sultan Syarif Kasim II Pekanbaru'],
        'BDJ' => [-3.4424, 114.7626, 'Syamsudin Noor Banjarmasin'],
        'PNK' => [-0.1507, 109.4039, 'Supadio Pontianak'],
        'PKY' => [-2.2251, 113.9427, 'Tjilik Riwut Palangkaraya'],
        'SRG' => [-6.9714, 110.3741, 'Jenderal Ahmad Yani Semarang'],
        'YIA' => [-7.9056, 110.0544, 'Yogyakarta International'],
        'SOC' => [-7.5161, 110.7569, 'Adisumarmo Solo'],
        'KJT' => [-6.6559, 108.1636, 'Kertajati West Java'],
        'LOP' => [-8.7573, 116.2767, 'Zainuddin Abdul Madjid Lombok'],
        'KOE' => [-10.1716, 123.6712, 'El Tari Kupang'],
        'MDC' => [1.5494, 124.9259, 'Sam Ratulangi Manado'],
        'AMQ' => [-3.7103, 128.0891, 'Pattimura Ambon'],
        'DJJ' => [-2.5769, 140.5164, 'Sentani Jayapura'],
        'SOQ' => [-0.8911, 131.2886, 'Domine Eduard Osok Sorong'],
        'TIM' => [-4.5283, 136.8874, 'Mozes Kilangin Timika'],
        'MKW' => [-0.8918, 134.0492, 'Rendani Manokwari'],
        'BIK' => [-1.1900, 136.1080, 'Frans Kaisiepo Biak'],
        'MKQ' => [-8.5203, 140.4180, 'Mopah Merauke'],
        'NBX' => [-3.3682, 135.4960, 'Douw Aturure Nabire'],
        'WMX' => [-4.1025, 138.9574, 'Wamena'],
        'FKQ' => [-2.9203, 132.2670, 'Siboru Fakfak'],
        'KNG' => [-3.6445, 133.6956, 'Utarom Kaimana'],
        'LUV' => [-5.6619, 132.7310, 'Karel Sadsuitubun Langgur'],
        'BTJ' => [5.5235, 95.4204, 'Sultan Iskandar Muda Aceh'],
        'TKG' => [-5.2423, 105.1790, 'Radin Inten II Lampung'],
        'BDO' => [-6.9006, 107.5763, 'Husein Sastranegara Bandung'],
        'MLG' => [-7.9266, 112.7145, 'Abdul Rachman Saleh Malang'],
        'BWX' => [-8.3103, 114.3402, 'Banyuwangi'],
        'TRK' => [3.3267, 117.5656, 'Juwata Tarakan'],
        'BEJ' => [2.1552, 117.4316, 'Kalimarau Berau'],
        'NNX' => [4.1363, 117.6673, 'Nunukan'],
        'MLN' => [3.5750, 116.6170, 'R.A. Bessing Malinau'],
        'PGK' => [-2.1622, 106.1394, 'Depati Amir Pangkalpinang'],
        'TJQ' => [-2.7457, 107.7549, 'HAS Hanandjoeddin Belitung'],
        'TNJ' => [0.9227, 104.5320, 'Raja Haji Fisabilillah Tanjungpinang'],
        'DJB' => [-1.6380, 103.6444, 'Sultan Thaha Jambi'],
        'BKS' => [-3.8637, 102.3390, 'Fatmawati Soekarno Bengkulu'],
        'FLZ' => [1.5544, 98.8892, 'Ferdinand Lumban Tobing Sibolga'],
        'GNS' => [1.1664, 97.7048, 'Binaka Gunungsitoli'],
        'DTB' => [2.2599, 98.9952, 'Sisingamangaraja XII Silangit'],
        'KTG' => [-1.8167, 109.9636, 'Rahadi Oesman Ketapang'],
        'SQG' => [0.0638, 111.4741, 'Tebelian Sintang'],
        'SMQ' => [-2.4995, 112.9746, 'H. Asan Sampit'],
        'PKN' => [-2.7052, 111.6732, 'Iskandar Pangkalan Bun'],
        'GTO' => [0.6371, 122.8499, 'Djalaluddin Gorontalo'],
        'PLW' => [-0.9185, 119.9096, 'Mutiara SIS Al-Jufrie Palu'],
        'KDI' => [-4.0816, 122.4182, 'Haluoleo Kendari'],
        'LUW' => [-1.0389, 122.7717, 'Syukuran Aminuddin Amir Luwuk'],
        'BUW' => [-5.4872, 122.5692, 'Betoambari Baubau'],
        'KSR' => [-6.1782, 120.4368, 'H. Aroeppala Selayar'],
        'TTE' => [0.8314, 127.3810, 'Sultan Babullah Ternate'],
        'LBJ' => [-8.4867, 119.8890, 'Komodo Labuan Bajo'],
        'MOF' => [-8.6406, 122.2371, 'Frans Seda Maumere'],
        'ENE' => [-8.8492, 121.6606, 'H. Hasan Aroeboesman Ende'],
        'TMC' => [-9.4097, 119.2445, 'Lede Kalumbang Tambolaka'],
        'WGP' => [-9.6698, 120.3022, 'Umbu Mehang Kunda Waingapu'],
        'RTG' => [-8.5955, 120.4774, 'Frans Sales Lega Ruteng'],
        'BJW' => [-8.7124, 121.0628, 'Turelelo Soa Bajawa'],
        'BMU' => [-8.5397, 118.6872, 'Sultan Muhammad Salahuddin Bima'],
        'SWQ' => [-8.4890, 117.4123, 'Sultan Muhammad Kaharuddin III Sumbawa'],
        'SIN' => [1.3644, 103.9915, 'Changi Singapore'],
        'KUL' => [2.7456, 101.7099, 'Kuala Lumpur International'],
        'SZB' => [3.1306, 101.5493, 'Sultan Abdul Aziz Shah Subang'],
        'PEN' => [5.2971, 100.2769, 'Penang International'],
        'DMK' => [13.9126, 100.6068, 'Don Mueang Bangkok'],
        'BKK' => [13.6811, 100.7473, 'Suvarnabhumi Bangkok'],
        'SGN' => [10.8188, 106.6520, 'Tan Son Nhat Ho Chi Minh'],
        'PER' => [-31.9403, 115.9670, 'Perth Airport'],
        'HND' => [35.5494, 139.7798, 'Tokyo Haneda'],
        'ICN' => [37.4602, 126.4407, 'Incheon International Seoul'],
        'JED' => [21.6796, 39.1565, 'King Abdulaziz Jeddah'],
        'MED' => [24.5534, 39.7051, 'Prince Mohammad Madinah'],
    ];

    /** @var array<int, string> */
    private const COMPASS_POINTS = ['U', 'TL', 'T', 'TG', 'S', 'BD', 'B', 'BL'];

    /**
     * Return predefined Indonesian radar scan zones.
     *
     * @return array<string, array{label: string, lat: float, lon: float, radius: int, zoom: int}>
     */
    public function radarZones(): array
    {
        return self::RADAR_ZONES;
    }

    /**
     * Return major Indonesian airports for baseline map plotting.
     *
     * @return array<int, array{code: string, name: string, lat: float, lon: float}>
     */
    public function majorAirports(): array
    {
        $airports = [];
        foreach (self::MAJOR_AIRPORT_CODES as $code) {
            if (! isset(self::AIRPORTS[$code])) {
                continue;
            }
            [$lat, $lon, $name] = self::AIRPORTS[$code];
            $airports[] = [
                'code' => $code,
                'name' => $name,
                'lat' => $lat,
                'lon' => $lon,
            ];
        }

        return $airports;
    }

    /**
     * Scan live aircraft traffic within a predefined Indonesian radar zone.
     *
     * @return array<string, mixed>
     */
    public function scanZone(string $zoneKey = 'java', bool $lionGroupOnly = true, bool $forceRefresh = false): array
    {
        $key = array_key_exists($zoneKey, self::RADAR_ZONES) ? $zoneKey : 'java';
        $zone = self::RADAR_ZONES[$key];
        $filterTag = $lionGroupOnly ? 'lion' : 'all';
        $cacheKey = sprintf('live_flight:zone:v2:%s:%s', $key, $filterTag);
        $checkedAt = now('Asia/Jakarta')->format('d M Y H:i:s').' WIB';

        if (! $forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $source = null;
        $rawList = [];

        if ($key === 'all') {
            [$rawList, $source] = $this->fetchAllIndonesiaZone();
        } else {
            $endpoint = sprintf('/v2/point/%s/%s/%d', $zone['lat'], $zone['lon'], $zone['radius']);

            $primary = $this->fetchJson('https://api.adsb.lol'.$endpoint);
            if (is_array($primary) && isset($primary['ac']) && is_array($primary['ac'])) {
                $rawList = $primary['ac'];
                $source = 'adsb.lol';
            } else {
                $secondary = $this->fetchJson('https://api.airplanes.live'.$endpoint);
                if (is_array($secondary) && isset($secondary['ac']) && is_array($secondary['ac'])) {
                    $rawList = $secondary['ac'];
                    $source = 'airplanes.live';
                } else {
                    $tertiary = $this->fetchJson(sprintf(
                        'https://opendata.adsb.fi/api/v2/lat/%s/lon/%s/dist/%d',
                        $zone['lat'],
                        $zone['lon'],
                        $zone['radius']
                    ));
                    if (is_array($tertiary) && isset($tertiary['aircraft']) && is_array($tertiary['aircraft'])) {
                        $rawList = $tertiary['aircraft'];
                        $source = 'adsb.fi';
                    }
                }
            }
        }

        $filtered = [];
        $seenKeys = [];
        $airborneCount = 0;
        $groundCount = 0;
        $totalRegional = 0;

        foreach ($rawList as $ac) {
            if (! is_array($ac)) {
                continue;
            }

            $lat = is_numeric($ac['lat'] ?? null) ? round((float) $ac['lat'], 4) : null;
            $lon = is_numeric($ac['lon'] ?? null) ? round((float) $ac['lon'], 4) : null;
            if ($lat === null || $lon === null) {
                continue;
            }

            $hex = isset($ac['hex']) && is_string($ac['hex']) && trim($ac['hex']) !== ''
                ? strtolower(trim($ac['hex']))
                : null;
            $reg = isset($ac['r']) && is_string($ac['r']) && trim($ac['r']) !== ''
                ? $this->normalizeRegistration($ac['r'])
                : null;
            $callsign = isset($ac['flight']) && is_string($ac['flight']) && trim($ac['flight']) !== ''
                ? strtoupper(trim($ac['flight']))
                : null;

            $dedupKey = $hex ?: ($reg ?: $callsign ?: "{$lat},{$lon}");
            if (isset($seenKeys[$dedupKey])) {
                continue;
            }
            $seenKeys[$dedupKey] = true;

            $totalRegional++;

            if ($lionGroupOnly && ! $this->isLionGroupAircraft($callsign, $reg)) {
                continue;
            }

            $altRaw = $ac['alt_baro'] ?? ($ac['alt_geom'] ?? null);
            $gsKt = is_numeric($ac['gs'] ?? null) ? (int) round((float) $ac['gs']) : null;
            $isGround = false;
            $altFt = null;
            if (is_string($altRaw) && strtolower(trim($altRaw)) === 'ground') {
                $isGround = true;
                $altFt = 0;
            } elseif (is_numeric($altRaw)) {
                $altFt = max(0, (int) round((float) $altRaw));
                if ($altFt <= 400 && ($gsKt ?? 0) <= 45) {
                    $isGround = true;
                }
            }

            $headingDeg = is_numeric($ac['track'] ?? null) ? ((int) round((float) $ac['track']) % 360 + 360) % 360 : 0;
            $vertRateFpm = is_numeric($ac['baro_rate'] ?? null)
                ? (int) round((float) $ac['baro_rate'])
                : (is_numeric($ac['geom_rate'] ?? null) ? (int) round((float) $ac['geom_rate']) : null);
            $seenSec = is_numeric($ac['seen_pos'] ?? null)
                ? round((float) $ac['seen_pos'], 1)
                : (is_numeric($ac['seen'] ?? null) ? round((float) $ac['seen'], 1) : 999.0);
            $nearest = $this->resolveNearestAirport($lat, $lon);
            $flightDisplay = $callsign !== null ? $this->callsignToDisplayFlight($callsign) : null;
            [$airlineCode, $airlineName] = $this->resolveAirlineMeta($callsign, $reg);
            $altBand = $this->resolveAltitudeBand($isGround, $altFt);

            $filtered[] = [
                'icao_hex' => $hex,
                'registration' => $reg,
                'callsign' => $callsign,
                'flight_number' => $flightDisplay,
                'airline_code' => $airlineCode,
                'airline_name' => $airlineName,
                'identifier' => $reg ?: ($flightDisplay ?: $callsign ?: ''),
                'aircraft_type' => isset($ac['t']) && is_string($ac['t']) ? strtoupper(trim($ac['t'])) : null,
                'status' => $isGround ? 'on_ground' : 'airborne',
                'altitude_ft' => $altFt,
                'altitude_band' => $altBand,
                'flight_level' => (! $isGround && $altFt !== null && $altFt >= 18000)
                    ? 'FL'.str_pad((string) intdiv($altFt, 100), 3, '0', STR_PAD_LEFT)
                    : null,
                'vertical_rate_fpm' => $vertRateFpm,
                'ground_speed_kt' => $gsKt,
                'heading_deg' => $headingDeg,
                'lat' => $lat,
                'lon' => $lon,
                'nearest_code' => $nearest['code'] ?? null,
                'nearest_km' => $nearest['distance_km'] ?? null,
                'seen_seconds' => $seenSec,
            ];
        }

        usort($filtered, static function (array $a, array $b): int {
            if ($a['status'] !== $b['status']) {
                return $a['status'] === 'airborne' ? -1 : 1;
            }

            return $a['seen_seconds'] <=> $b['seen_seconds'];
        });

        $maxItems = $key === 'all' ? 180 : 60;
        $aircraftList = array_slice($filtered, 0, $maxItems);
        foreach ($aircraftList as $item) {
            if ($item['status'] === 'airborne') {
                $airborneCount++;
            } else {
                $groundCount++;
            }
        }

        $result = [
            'zone' => $key,
            'label' => $zone['label'],
            'center' => ['lat' => $zone['lat'], 'lon' => $zone['lon'], 'zoom' => $zone['zoom']],
            'lion_only' => $lionGroupOnly,
            'count' => count($aircraftList),
            'total_regional' => $totalRegional,
            'airborne_count' => $airborneCount,
            'ground_count' => $groundCount,
            'aircraft' => $aircraftList,
            'checked_at' => $checkedAt,
            'source' => $source,
        ];

        Cache::put($cacheKey, $result, now()->addSeconds(self::ZONE_CACHE_TTL_SECONDS));

        return $result;
    }

    /**
     * Look up live position by aircraft registration (e.g. PK-LQP) or flight number / callsign (e.g. JT610 / LNI610).
     *
     * @return array<string, mixed>
     */
    public function lookup(string $query, ?Rotation $fallbackRotation = null, bool $forceRefresh = false): array
    {
        $checkedAt = now('Asia/Jakarta')->format('d M Y H:i:s').' WIB';
        $sanitized = strtoupper(preg_replace('/\s+/', '', trim($query)) ?? '');

        if ($sanitized === '' || preg_match('/^[A-Z0-9-]{3,12}$/', $sanitized) !== 1) {
            return $this->emptyPayload(
                $sanitized !== '' ? $sanitized : trim($query),
                'reg',
                'invalid',
                'Format Tidak Valid',
                'Masukkan registrasi pesawat (mis. PK-LQP) atau nomor penerbangan (mis. JT610 / ID6510).',
                $checkedAt
            );
        }

        [$mode, $normalizedKey] = $this->detectModeAndNormalize($sanitized);
        $cacheKey = sprintf('live_flight:v1:%s:%s', $mode, $normalizedKey);

        if (! $forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                $cached['from_cache'] = true;

                return $cached;
            }
        }

        $result = $this->fetchLiveTelemetry($query, $mode, $normalizedKey, $fallbackRotation, $checkedAt);
        $result['from_cache'] = false;

        Cache::put($cacheKey, $result, now()->addSeconds(self::CACHE_TTL_SECONDS));

        return $result;
    }

    /**
     * Convenience wrapper to query strictly by registration token (also strips trailing flight text).
     *
     * @return array<string, mixed>
     */
    public function lookupByRegistration(string $registration, ?Rotation $fallbackRotation = null, bool $forceRefresh = false): array
    {
        $clean = $this->extractRegistrationToken($registration);

        return $this->lookup($clean, $fallbackRotation, $forceRefresh);
    }

    /**
     * Extract a clean aircraft registration token from composite strings like "PK-LQP / JT610".
     */
    public function extractRegistrationToken(string $raw): string
    {
        $upper = strtoupper(trim($raw));
        if (preg_match('/\b((?:PK|9M|HS|9V|VH|RP|VN|XU)[-\s]?[A-Z0-9]{2,5})\b/', $upper, $m) === 1) {
            return $this->normalizeRegistration(str_replace(' ', '', $m[1]));
        }

        $firstPart = preg_split('/[\s\/|,]+/', $upper)[0] ?? $upper;

        return $this->normalizeRegistration($firstPart);
    }

    /**
     * Normalize registration format (e.g. PKLQP -> PK-LQP).
     */
    public function normalizeRegistration(string $raw): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z0-9-]/', '', $raw) ?? '');
        if ($clean === '') {
            return '';
        }

        if (str_contains($clean, '-')) {
            return $clean;
        }

        if (preg_match('/^(PK|9M|HS|9V|VH|RP|VN|XU)([A-Z0-9]{2,5})$/', $clean, $m) === 1) {
            return $m[1].'-'.$m[2];
        }

        return $clean;
    }

    private function isLionGroupAircraft(?string $callsign, ?string $registration): bool
    {
        if ($callsign !== null) {
            foreach (self::LION_GROUP_CALLSIGNS as $prefix) {
                if (str_starts_with($callsign, $prefix)) {
                    return true;
                }
            }
        }

        if ($registration !== null) {
            foreach (self::LION_GROUP_REG_PREFIXES as $prefix) {
                if (str_starts_with($registration, $prefix)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function detectModeAndNormalize(string $sanitized): array
    {
        if (
            str_contains($sanitized, '-')
            || preg_match('/^(PK|9M|HS|9V|VH|N|B|RP|VN|XU)[A-Z0-9-]{2,8}$/', $sanitized) === 1
        ) {
            return ['reg', $this->normalizeRegistration($sanitized)];
        }

        if (preg_match('/^([A-Z0-9]{2})(\d{1,4}[A-Z]?)$/', $sanitized, $m) === 1 && isset(self::IATA_TO_ICAO[$m[1]])) {
            return ['callsign', self::IATA_TO_ICAO[$m[1]].$m[2]];
        }

        return ['callsign', str_replace('-', '', $sanitized)];
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchLiveTelemetry(string $originalQuery, string $mode, string $normalizedKey, ?Rotation $fallbackRotation, string $checkedAt): array
    {
        $pathSegment = $mode === 'reg' ? 'reg' : 'callsign';
        $encodedKey = rawurlencode($normalizedKey);

        $aircraft = null;
        $source = null;

        $primary = $this->fetchJson("https://api.adsb.lol/v2/{$pathSegment}/{$encodedKey}");
        if (is_array($primary) && ! empty($primary['ac']) && is_array($primary['ac'][0] ?? null)) {
            $aircraft = $primary['ac'][0];
            $source = 'adsb.lol';
        }

        if ($aircraft === null) {
            $secondary = $this->fetchJson("https://api.airplanes.live/v2/{$pathSegment}/{$encodedKey}");
            if (is_array($secondary) && ! empty($secondary['ac']) && is_array($secondary['ac'][0] ?? null)) {
                $aircraft = $secondary['ac'][0];
                $source = 'airplanes.live';
            }
        }

        if ($aircraft === null) {
            $fiPath = $mode === 'reg' ? "registration/{$encodedKey}" : "callsign/{$encodedKey}";
            $tertiary = $this->fetchJson("https://opendata.adsb.fi/api/v2/{$fiPath}");
            $fiList = is_array($tertiary['aircraft'] ?? null)
                ? $tertiary['aircraft']
                : (is_array($tertiary['ac'] ?? null) ? $tertiary['ac'] : []);
            if (! empty($fiList) && is_array($fiList[0] ?? null)) {
                $aircraft = $fiList[0];
                $source = 'adsb.fi';
            }
        }

        if ($aircraft === null) {
            $routeFallback = $this->lookupRotationScheduleFallback($normalizedKey, $fallbackRotation);
            $rotationLegs = $this->lookupRotationLegs($normalizedKey, $fallbackRotation);

            $payload = $this->emptyPayload(
                trim($originalQuery),
                $mode,
                'not_found',
                'Tidak Terdeteksi',
                'Pesawat tidak terdeteksi di radar saat ini.',
                $checkedAt
            );

            if ($mode === 'reg') {
                $payload['registration'] = $normalizedKey;
            } else {
                $payload['callsign'] = $normalizedKey;
                $payload['flight_number'] = $this->callsignToDisplayFlight($normalizedKey);
            }

            [$airlineCode, $airlineName] = $this->resolveAirlineMeta($payload['callsign'], $payload['registration']);
            $payload['airline_code'] = $airlineCode;
            $payload['airline_name'] = $airlineName;
            $payload['rotation_legs'] = $rotationLegs;

            if ($routeFallback !== null) {
                $payload['origin'] = $routeFallback['origin'];
                $payload['destination'] = $routeFallback['destination'];
                $payload['origin_coords'] = $this->airportCoords($routeFallback['origin']);
                $payload['destination_coords'] = $this->airportCoords($routeFallback['destination']);
                $payload['route_source'] = 'rotation_schedule';
                $payload['flight_number'] = $payload['flight_number'] ?? $routeFallback['flight_number'];
                $payload['message'] = sprintf(
                    'Jadwal terakhir: %s (%s → %s).',
                    $routeFallback['flight_number'] ?: $normalizedKey,
                    $routeFallback['origin'] ?: '-',
                    $routeFallback['destination'] ?: '-'
                );
            }

            return $payload;
        }

        $hex = isset($aircraft['hex']) && is_string($aircraft['hex']) ? strtolower(trim($aircraft['hex'])) : null;
        $reg = isset($aircraft['r']) && is_string($aircraft['r']) && trim($aircraft['r']) !== ''
            ? $this->normalizeRegistration($aircraft['r'])
            : ($mode === 'reg' ? $normalizedKey : null);
        $callsign = isset($aircraft['flight']) && is_string($aircraft['flight']) && trim($aircraft['flight']) !== ''
            ? strtoupper(trim($aircraft['flight']))
            : ($mode === 'callsign' ? $normalizedKey : null);
        $aircraftType = isset($aircraft['t']) && is_string($aircraft['t']) && trim($aircraft['t']) !== ''
            ? strtoupper(trim($aircraft['t']))
            : null;

        $altRaw = $aircraft['alt_baro'] ?? ($aircraft['alt_geom'] ?? null);
        $groundSpeedKt = is_numeric($aircraft['gs'] ?? null) ? (int) round((float) $aircraft['gs']) : null;
        $groundSpeedKmh = $groundSpeedKt !== null ? (int) round($groundSpeedKt * 1.852) : null;

        $isGround = false;
        $altitudeFt = null;
        if (is_string($altRaw) && strtolower(trim($altRaw)) === 'ground') {
            $isGround = true;
            $altitudeFt = 0;
        } elseif (is_numeric($altRaw)) {
            $altitudeFt = max(0, (int) round((float) $altRaw));
            if ($altitudeFt <= 400 && ($groundSpeedKt ?? 0) <= 45) {
                $isGround = true;
            }
        }

        $status = $isGround ? 'on_ground' : 'airborne';
        $statusLabel = $isGround ? 'On Ground' : 'Airborne';
        $flightLevel = (! $isGround && $altitudeFt !== null && $altitudeFt >= 18000)
            ? 'FL'.str_pad((string) intdiv($altitudeFt, 100), 3, '0', STR_PAD_LEFT)
            : null;

        $headingDeg = is_numeric($aircraft['track'] ?? null) ? ((int) round((float) $aircraft['track']) % 360 + 360) % 360 : null;
        $headingCompass = $headingDeg !== null ? self::COMPASS_POINTS[((int) round($headingDeg / 45)) % 8] : null;

        $vertRateFpm = is_numeric($aircraft['baro_rate'] ?? null)
            ? (int) round((float) $aircraft['baro_rate'])
            : (is_numeric($aircraft['geom_rate'] ?? null) ? (int) round((float) $aircraft['geom_rate']) : null);
        $verticalTrend = null;
        if ($vertRateFpm !== null) {
            $verticalTrend = $vertRateFpm > 150 ? 'Naik' : ($vertRateFpm < -150 ? 'Turun' : 'Stabil');
        }

        $lat = is_numeric($aircraft['lat'] ?? null) ? round((float) $aircraft['lat'], 4) : null;
        $lon = is_numeric($aircraft['lon'] ?? null) ? round((float) $aircraft['lon'], 4) : null;
        $nearestAirport = ($lat !== null && $lon !== null) ? $this->resolveNearestAirport($lat, $lon) : null;

        $seenSeconds = is_numeric($aircraft['seen_pos'] ?? null)
            ? round((float) $aircraft['seen_pos'], 1)
            : (is_numeric($aircraft['seen'] ?? null) ? round((float) $aircraft['seen'], 1) : null);

        $squawk = isset($aircraft['squawk']) && is_string($aircraft['squawk']) && trim($aircraft['squawk']) !== ''
            ? trim($aircraft['squawk'])
            : null;
        $emergencyFlag = isset($aircraft['emergency']) && is_string($aircraft['emergency'])
            && ! in_array(strtolower(trim($aircraft['emergency'])), ['', 'none'], true);
        $emergencyAlert = $emergencyFlag || in_array($squawk, ['7700', '7600', '7500'], true);

        $selectedAltitudeFt = is_numeric($aircraft['nav_altitude_mcp'] ?? null)
            ? max(0, (int) round((float) $aircraft['nav_altitude_mcp']))
            : null;
        $iasKt = is_numeric($aircraft['ias'] ?? null) ? (int) round((float) $aircraft['ias']) : null;
        $mach = is_numeric($aircraft['mach'] ?? null) ? round((float) $aircraft['mach'], 2) : null;
        [$airlineCode, $airlineName] = $this->resolveAirlineMeta($callsign, $reg);
        $altitudeBand = $this->resolveAltitudeBand($isGround, $altitudeFt);

        $origin = null;
        $originName = null;
        $destination = null;
        $destinationName = null;
        $routeSource = null;
        $displayFlight = $callsign !== null ? $this->callsignToDisplayFlight($callsign) : null;

        if ($callsign !== null) {
            $route = $this->lookupRouteFromAdsbdb($callsign);
            if ($route !== null) {
                $origin = $route['origin'];
                $originName = $route['origin_name'];
                $destination = $route['destination'];
                $destinationName = $route['destination_name'];
                $routeSource = 'adsbdb';
            }
        }

        if ($origin === null && $destination === null) {
            $fallbackKey = $reg ?: ($displayFlight ?: $callsign ?: $normalizedKey);
            $routeFallback = $this->lookupRotationScheduleFallback($fallbackKey, $fallbackRotation);
            if ($routeFallback !== null) {
                $origin = $routeFallback['origin'];
                $destination = $routeFallback['destination'];
                $originName = $origin !== null && isset(self::AIRPORTS[$origin]) ? self::AIRPORTS[$origin][2] : null;
                $destinationName = $destination !== null && isset(self::AIRPORTS[$destination]) ? self::AIRPORTS[$destination][2] : null;
                $routeSource = 'rotation_schedule';
                if ($displayFlight === null && $routeFallback['flight_number'] !== null) {
                    $displayFlight = $routeFallback['flight_number'];
                }
            }
        }

        $originCoords = $this->airportCoords($origin);
        $destinationCoords = $this->airportCoords($destination);
        $distanceToDestKm = null;
        $routeProgressPct = null;
        $etaMinutes = null;

        if ($lat !== null && $lon !== null && $destinationCoords !== null) {
            $distanceToDestKm = round($this->haversineKm($lat, $lon, $destinationCoords['lat'], $destinationCoords['lon']), 1);

            if ($originCoords !== null) {
                $distFromOrigin = $this->haversineKm($lat, $lon, $originCoords['lat'], $originCoords['lon']);
                $totalRouteKm = $this->haversineKm($originCoords['lat'], $originCoords['lon'], $destinationCoords['lat'], $destinationCoords['lon']);

                if ($isGround) {
                    $routeProgressPct = $distFromOrigin <= $distanceToDestKm ? 0 : 100;
                } elseif ($totalRouteKm > 10.0) {
                    $rawPct = (int) round(($distFromOrigin / $totalRouteKm) * 100);
                    $routeProgressPct = max(2, min(98, $rawPct));
                }
            }

            if (! $isGround && $groundSpeedKmh !== null && $groundSpeedKmh >= 120) {
                $etaMinutes = max(1, (int) round($distanceToDestKm / ($groundSpeedKmh / 60.0)));
            }
        }

        $etaLocalTime = null;
        if ($etaMinutes !== null && $destination !== null) {
            $destTz = StationTimezone::timezone($destination);
            $destTzLabel = StationTimezone::label($destination);
            $etaLocalTime = now('UTC')->addMinutes($etaMinutes)->setTimezone($destTz)->format('H:i').' '.$destTzLabel;
        }

        $rotationLegs = $this->lookupRotationLegs($reg ?: ($displayFlight ?: $callsign ?: $normalizedKey), $fallbackRotation);

        $message = $isGround
            ? ($nearestAirport !== null
                ? "Di area {$nearestAirport['code']} · {$nearestAirport['name']}"
                : 'Pesawat berada di darat.')
            : ($nearestAirport !== null
                ? "Dekat {$nearestAirport['code']} ({$nearestAirport['distance_km']} km) · {$nearestAirport['name']}"
                : 'Pesawat sedang mengudara.');

        return [
            'status' => $status,
            'status_label' => $statusLabel,
            'query' => trim($originalQuery),
            'mode' => $mode,
            'registration' => $reg,
            'icao_hex' => $hex,
            'aircraft_type' => $aircraftType,
            'callsign' => $callsign,
            'flight_number' => $displayFlight,
            'airline_code' => $airlineCode,
            'airline_name' => $airlineName,
            'origin' => $origin,
            'origin_name' => $originName,
            'destination' => $destination,
            'destination_name' => $destinationName,
            'origin_coords' => $originCoords,
            'destination_coords' => $destinationCoords,
            'distance_to_dest_km' => $distanceToDestKm,
            'route_progress_pct' => $routeProgressPct,
            'eta_minutes' => $etaMinutes,
            'eta_local_time' => $etaLocalTime,
            'route_source' => $routeSource,
            'altitude_ft' => $altitudeFt,
            'altitude_band' => $altitudeBand,
            'selected_altitude_ft' => $selectedAltitudeFt,
            'flight_level' => $flightLevel,
            'ground_speed_kt' => $groundSpeedKt,
            'ground_speed_kmh' => $groundSpeedKmh,
            'ias_kt' => $iasKt,
            'mach' => $mach,
            'heading_deg' => $headingDeg,
            'heading_compass' => $headingCompass,
            'vertical_rate_fpm' => $vertRateFpm,
            'vertical_trend' => $verticalTrend,
            'squawk' => $squawk,
            'emergency_alert' => $emergencyAlert,
            'lat' => $lat,
            'lon' => $lon,
            'nearest_airport' => $nearestAirport,
            'rotation_legs' => $rotationLegs,
            'source' => $source,
            'seen_seconds' => $seenSeconds,
            'checked_at' => $checkedAt,
            'from_cache' => false,
            'map_url' => $hex !== null ? 'https://globe.adsbexchange.com/?icao='.rawurlencode($hex) : null,
            'message' => $message,
        ];
    }

    /**
     * @return array{lat: float, lon: float}|null
     */
    private function airportCoords(?string $code): ?array
    {
        if ($code === null) {
            return null;
        }
        $upper = strtoupper(trim($code));
        if (! isset(self::AIRPORTS[$upper])) {
            return null;
        }

        return [
            'lat' => self::AIRPORTS[$upper][0],
            'lon' => self::AIRPORTS[$upper][1],
        ];
    }

    /**
     * Query all 6 Indonesian regional radar circles concurrently via Http::pool()
     * with automatic fallback to airplanes.live and adsb.fi for any region that fails.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: ?string}
     */
    private function fetchAllIndonesiaZone(): array
    {
        $rawList = [];
        $sourcesUsed = [];
        $failedZones = [];

        try {
            $responses = Http::pool(function (Pool $pool): array {
                $reqs = [];
                foreach (self::REGIONAL_ZONE_KEYS as $zKey) {
                    $z = self::RADAR_ZONES[$zKey];
                    $reqs[] = $pool->as($zKey)
                        ->withHeaders(['User-Agent' => self::USER_AGENT])
                        ->acceptJson()
                        ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                        ->timeout(self::REQUEST_TIMEOUT_SECONDS)
                        ->get(sprintf('https://api.adsb.lol/v2/point/%s/%s/%d', $z['lat'], $z['lon'], $z['radius']));
                }

                return $reqs;
            });

            foreach (self::REGIONAL_ZONE_KEYS as $zKey) {
                $resp = $responses[$zKey] ?? null;
                if ($resp instanceof Response && $resp->successful()) {
                    $json = $resp->json();
                    if (is_array($json) && isset($json['ac']) && is_array($json['ac'])) {
                        foreach ($json['ac'] as $ac) {
                            $rawList[] = $ac;
                        }
                        $sourcesUsed['adsb.lol'] = true;

                        continue;
                    }
                }
                $failedZones[] = $zKey;
            }
        } catch (Throwable) {
            $failedZones = self::REGIONAL_ZONE_KEYS;
        }

        if ($failedZones !== []) {
            foreach ($failedZones as $zKey) {
                $z = self::RADAR_ZONES[$zKey];
                $endpoint = sprintf('/v2/point/%s/%s/%d', $z['lat'], $z['lon'], $z['radius']);
                $secondary = $this->fetchJson('https://api.airplanes.live'.$endpoint);
                if (is_array($secondary) && isset($secondary['ac']) && is_array($secondary['ac'])) {
                    foreach ($secondary['ac'] as $ac) {
                        $rawList[] = $ac;
                    }
                    $sourcesUsed['airplanes.live'] = true;

                    continue;
                }

                $tertiary = $this->fetchJson(sprintf(
                    'https://opendata.adsb.fi/api/v2/lat/%s/lon/%s/dist/%d',
                    $z['lat'],
                    $z['lon'],
                    $z['radius']
                ));
                if (is_array($tertiary) && isset($tertiary['aircraft']) && is_array($tertiary['aircraft'])) {
                    foreach ($tertiary['aircraft'] as $ac) {
                        $rawList[] = $ac;
                    }
                    $sourcesUsed['adsb.fi'] = true;
                }
            }
        }

        $sourceLabel = $sourcesUsed !== [] ? array_key_first($sourcesUsed) : null;

        return [$rawList, $sourceLabel];
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveAirlineMeta(?string $callsign, ?string $registration): array
    {
        if ($callsign !== null) {
            $upper = strtoupper(trim($callsign));
            foreach (self::ICAO_TO_IATA as $icao => $iata) {
                if (str_starts_with($upper, $icao)) {
                    return [$iata, self::AIRLINE_NAMES[$iata] ?? $iata];
                }
            }
            if (preg_match('/^([A-Z0-9]{2})\s*\d/', $upper, $m) === 1 && isset(self::AIRLINE_NAMES[$m[1]])) {
                return [$m[1], self::AIRLINE_NAMES[$m[1]]];
            }
        }

        if ($registration !== null) {
            $reg = strtoupper(trim($registration));
            if (str_starts_with($reg, '9M-L') || str_starts_with($reg, '9M-M')) {
                return ['OD', self::AIRLINE_NAMES['OD']];
            }
            if (str_starts_with($reg, 'HS-L')) {
                return ['SL', self::AIRLINE_NAMES['SL']];
            }
        }

        return [null, null];
    }

    private function resolveAltitudeBand(bool $isGround, ?int $altitudeFt): string
    {
        if ($isGround || $altitudeFt === null || $altitudeFt <= 400) {
            return 'ground';
        }
        if ($altitudeFt < 20000) {
            return 'low';
        }
        if ($altitudeFt < 35000) {
            return 'cruise';
        }

        return 'high';
    }

    /**
     * Read-only lookup of scheduled rotation legs for an aircraft (never mutates Excel or DB).
     *
     * @return array<int, array{full_flight_no: string, origin: string, destination: string, etd: string, eta: string, next_ground_station: string, next_ground_label: string}>
     */
    private function lookupRotationLegs(string $query, ?Rotation $rotation): array
    {
        if (! $rotation || ! $rotation->file_path) {
            return [];
        }

        try {
            if (! Storage::exists($rotation->file_path)) {
                return [];
            }

            $search = app(RotationFlightSearchService::class)->search($rotation, $query);
            $legs = [];
            foreach (($search['legs'] ?? []) as $leg) {
                if (($leg['entry_type'] ?? 'flight') !== 'flight') {
                    continue;
                }
                $legs[] = [
                    'full_flight_no' => (string) ($leg['full_flight_no'] ?? '-'),
                    'origin' => strtoupper(trim((string) ($leg['origin'] ?? '-'))),
                    'destination' => strtoupper(trim((string) ($leg['destination'] ?? '-'))),
                    'etd' => (string) ($leg['etd'] ?? '-'),
                    'eta' => (string) ($leg['eta'] ?? '-'),
                    'next_ground_station' => strtoupper(trim((string) ($leg['next_ground_station'] ?? ''))),
                    'next_ground_label' => (string) ($leg['next_ground_label'] ?? ''),
                ];
                if (count($legs) >= 8) {
                    break;
                }
            }

            return $legs;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lookupRouteFromAdsbdb(string $callsign): ?array
    {
        $clean = strtoupper(preg_replace('/[^A-Z0-9]/', '', $callsign) ?? '');
        if ($clean === '') {
            return null;
        }

        $cacheKey = 'live_flight:route:v1:'.$clean;
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached['found'] ? $cached : null;
        }

        $data = $this->fetchJson('https://api.adsbdb.com/v0/callsign/'.rawurlencode($clean));
        $flightroute = is_array($data['response']['flightroute'] ?? null) ? $data['response']['flightroute'] : null;

        if ($flightroute === null) {
            Cache::put($cacheKey, ['found' => false], now()->addSeconds(300));

            return null;
        }

        $orig = is_array($flightroute['origin'] ?? null) ? $flightroute['origin'] : [];
        $dest = is_array($flightroute['destination'] ?? null) ? $flightroute['destination'] : [];
        $originCode = isset($orig['iata_code']) && is_string($orig['iata_code']) ? strtoupper(trim($orig['iata_code'])) : null;
        $destCode = isset($dest['iata_code']) && is_string($dest['iata_code']) ? strtoupper(trim($dest['iata_code'])) : null;

        if ($originCode === null && $destCode === null) {
            Cache::put($cacheKey, ['found' => false], now()->addSeconds(300));

            return null;
        }

        $route = [
            'found' => true,
            'origin' => $originCode,
            'origin_name' => $orig['municipality'] ?? ($orig['name'] ?? null),
            'destination' => $destCode,
            'destination_name' => $dest['municipality'] ?? ($dest['name'] ?? null),
            'airline_name' => $flightroute['airline']['name'] ?? null,
        ];

        Cache::put($cacheKey, $route, now()->addSeconds(self::ROUTE_CACHE_TTL_SECONDS));

        return $route;
    }

    /**
     * Read-only lookup into the uploaded Aircraft Rotation Excel file for scheduled route reference.
     *
     * @return array{origin: ?string, destination: ?string, flight_number: ?string}|null
     */
    private function lookupRotationScheduleFallback(string $query, ?Rotation $rotation): ?array
    {
        if (! $rotation || ! $rotation->file_path) {
            return null;
        }

        try {
            if (! Storage::exists($rotation->file_path)) {
                return null;
            }

            $search = app(RotationFlightSearchService::class)->search($rotation, $query);
            $legs = $search['legs'] ?? [];
            foreach ($legs as $leg) {
                if (($leg['entry_type'] ?? 'flight') !== 'flight') {
                    continue;
                }
                $orig = isset($leg['origin']) && is_string($leg['origin']) && trim($leg['origin']) !== '' ? strtoupper(trim($leg['origin'])) : null;
                $dest = isset($leg['destination']) && is_string($leg['destination']) && trim($leg['destination']) !== '' ? strtoupper(trim($leg['destination'])) : null;
                if ($orig !== null || $dest !== null) {
                    return [
                        'origin' => $orig,
                        'destination' => $dest,
                        'flight_number' => isset($leg['full_flight_no']) && is_string($leg['full_flight_no']) ? trim($leg['full_flight_no']) : null,
                    ];
                }
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    private function callsignToDisplayFlight(string $callsign): string
    {
        $clean = strtoupper(trim($callsign));
        if (preg_match('/^([A-Z]{3})(\d{1,4}[A-Z]?)$/', $clean, $m) === 1 && isset(self::ICAO_TO_IATA[$m[1]])) {
            return self::ICAO_TO_IATA[$m[1]].' '.$m[2];
        }

        return $clean;
    }

    /**
     * @return array{code: string, name: string, distance_km: float}|null
     */
    private function resolveNearestAirport(float $lat, float $lon): ?array
    {
        $bestCode = null;
        $bestName = null;
        $bestDist = INF;

        foreach (self::AIRPORTS as $code => [$aLat, $aLon, $name]) {
            $dist = $this->haversineKm($lat, $lon, $aLat, $aLon);
            if ($dist < $bestDist) {
                $bestDist = $dist;
                $bestCode = $code;
                $bestName = $name;
            }
        }

        if ($bestCode === null || $bestName === null || ! is_finite($bestDist)) {
            return null;
        }

        return [
            'code' => $bestCode,
            'name' => $bestName,
            'distance_km' => round($bestDist, 1),
        ];
    }

    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);

        return $earthRadiusKm * 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchJson(string $url): ?array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => self::USER_AGENT,
            ])
                ->acceptJson()
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->timeout(self::REQUEST_TIMEOUT_SECONDS)
                ->get($url);

            if (! $response->successful()) {
                return null;
            }

            $json = $response->json();

            return is_array($json) ? $json : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyPayload(string $query, string $mode, string $status, string $statusLabel, string $message, string $checkedAt): array
    {
        return [
            'status' => $status,
            'status_label' => $statusLabel,
            'query' => $query,
            'mode' => $mode,
            'registration' => null,
            'icao_hex' => null,
            'aircraft_type' => null,
            'callsign' => null,
            'flight_number' => null,
            'airline_code' => null,
            'airline_name' => null,
            'origin' => null,
            'origin_name' => null,
            'destination' => null,
            'destination_name' => null,
            'origin_coords' => null,
            'destination_coords' => null,
            'distance_to_dest_km' => null,
            'route_progress_pct' => null,
            'eta_minutes' => null,
            'eta_local_time' => null,
            'route_source' => null,
            'altitude_ft' => null,
            'altitude_band' => 'ground',
            'selected_altitude_ft' => null,
            'flight_level' => null,
            'ground_speed_kt' => null,
            'ground_speed_kmh' => null,
            'ias_kt' => null,
            'mach' => null,
            'heading_deg' => null,
            'heading_compass' => null,
            'vertical_rate_fpm' => null,
            'vertical_trend' => null,
            'squawk' => null,
            'emergency_alert' => false,
            'lat' => null,
            'lon' => null,
            'nearest_airport' => null,
            'rotation_legs' => [],
            'source' => null,
            'seen_seconds' => null,
            'checked_at' => $checkedAt,
            'from_cache' => false,
            'map_url' => null,
            'message' => $message,
        ];
    }
}
