<?php

namespace App\Services\FlightTracking;

use App\Models\Rotation;
use App\Services\Rotation\RotationFlightSearchService;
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

    /** @var array<int, string> */
    private const LION_GROUP_CALLSIGNS = ['LNI', 'BTK', 'SJV', 'WON', 'MXD', 'TLM'];

    /** @var array<int, string> */
    private const LION_GROUP_REG_PREFIXES = [
        'PK-L', 'PK-B', 'PK-S', 'PK-W', 'PK-M', 'PK-O', 'PK-Y',
        '9M-L', '9M-M', 'HS-L',
    ];

    /** @var array<string, array{label: string, lat: float, lon: float, radius: int, zoom: int}> */
    private const RADAR_ZONES = [
        'java' => ['label' => 'Jawa & Jakarta', 'lat' => -6.8, 'lon' => 109.5, 'radius' => 250, 'zoom' => 7],
        'sumatra' => ['label' => 'Sumatera & Batam', 'lat' => 0.5, 'lon' => 102.0, 'radius' => 250, 'zoom' => 6],
        'bali' => ['label' => 'Bali & NT', 'lat' => -8.6, 'lon' => 116.5, 'radius' => 250, 'zoom' => 7],
        'kalimantan' => ['label' => 'Kalimantan', 'lat' => -1.5, 'lon' => 114.5, 'radius' => 250, 'zoom' => 6],
        'sulawesi' => ['label' => 'Sulawesi & Makassar', 'lat' => -3.0, 'lon' => 120.5, 'radius' => 250, 'zoom' => 6],
        'papua' => ['label' => 'Papua & Maluku', 'lat' => -2.8, 'lon' => 134.5, 'radius' => 250, 'zoom' => 6],
    ];

    /** @var array<int, string> */
    private const MAJOR_AIRPORT_CODES = [
        'CGK', 'SUB', 'DPS', 'UPG', 'KNO', 'BTH', 'BPN', 'YIA', 'SRG', 'PLM', 'MDC', 'DJJ',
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
        'PLM' => [-2.8983, 104.6999, 'Sultan Mahmud Badaruddin II'],
        'PDG' => [-0.7869, 100.2806, 'Minangkabau Padang'],
        'PKU' => [0.4608, 101.4445, 'Sultan Syarif Kasim II Pekanbaru'],
        'BDJ' => [-3.4424, 114.7626, 'Syamsudin Noor Banjarmasin'],
        'PNK' => [-0.1507, 109.4039, 'Supadio Pontianak'],
        'SRG' => [-6.9714, 110.3741, 'Jenderal Ahmad Yani Semarang'],
        'YIA' => [-7.9056, 110.0544, 'Yogyakarta International'],
        'SOC' => [-7.5161, 110.7569, 'Adisumarmo Solo'],
        'LOP' => [-8.7573, 116.2767, 'Zainuddin Abdul Madjid Lombok'],
        'KOE' => [-10.1716, 123.6712, 'El Tari Kupang'],
        'MDC' => [1.5494, 124.9259, 'Sam Ratulangi Manado'],
        'AMQ' => [-3.7103, 128.0891, 'Pattimura Ambon'],
        'DJJ' => [-2.5769, 140.5164, 'Sentani Jayapura'],
        'SOQ' => [-0.8911, 131.2886, 'Domine Eduard Osok Sorong'],
        'TIM' => [-4.5283, 136.8874, 'Mozes Kilangin Timika'],
        'MKW' => [-0.8918, 134.0492, 'Rendani Manokwari'],
        'BTJ' => [5.5235, 95.4204, 'Sultan Iskandar Muda Aceh'],
        'TKG' => [-5.2423, 105.1790, 'Radin Inten II Lampung'],
        'BDO' => [-6.9006, 107.5763, 'Husein Sastranegara Bandung'],
        'MLG' => [-7.9266, 112.7145, 'Abdul Rachman Saleh Malang'],
        'BWX' => [-8.3103, 114.3402, 'Banyuwangi'],
        'TRK' => [3.3267, 117.5656, 'Juwata Tarakan'],
        'PGK' => [-2.1622, 106.1394, 'Depati Amir Pangkalpinang'],
        'TJQ' => [-2.7457, 107.7549, 'HAS Hanandjoeddin Belitung'],
        'TNJ' => [0.9227, 104.5320, 'Raja Haji Fisabilillah Tanjungpinang'],
        'DJB' => [-1.6380, 103.6444, 'Sultan Thaha Jambi'],
        'BKS' => [-3.8637, 102.3390, 'Fatmawati Soekarno Bengkulu'],
        'GTO' => [0.6371, 122.8499, 'Djalaluddin Gorontalo'],
        'PLW' => [-0.9185, 119.9096, 'Mutiara SIS Al-Jufrie Palu'],
        'KDI' => [-4.0816, 122.4182, 'Haluoleo Kendari'],
        'TTE' => [0.8314, 127.3810, 'Sultan Babullah Ternate'],
        'LBJ' => [-8.4867, 119.8890, 'Komodo Labuan Bajo'],
        'SIN' => [1.3644, 103.9915, 'Changi Singapore'],
        'KUL' => [2.7456, 101.7099, 'Kuala Lumpur International'],
        'PEN' => [5.2971, 100.2769, 'Penang International'],
        'DMK' => [13.9126, 100.6068, 'Don Mueang Bangkok'],
        'BKK' => [13.6811, 100.7473, 'Suvarnabhumi Bangkok'],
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
        $cacheKey = sprintf('live_flight:zone:v1:%s:%s', $key, $filterTag);
        $checkedAt = now('Asia/Jakarta')->format('d M Y H:i:s').' WIB';

        if (! $forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $endpoint = sprintf('/v2/point/%s/%s/%d', $zone['lat'], $zone['lon'], $zone['radius']);
        $source = null;
        $rawList = [];

        $primary = $this->fetchJson('https://api.adsb.lol'.$endpoint);
        if (is_array($primary) && isset($primary['ac']) && is_array($primary['ac'])) {
            $rawList = $primary['ac'];
            $source = 'adsb.lol';
        } else {
            $secondary = $this->fetchJson('https://api.airplanes.live'.$endpoint);
            if (is_array($secondary) && isset($secondary['ac']) && is_array($secondary['ac'])) {
                $rawList = $secondary['ac'];
                $source = 'airplanes.live';
            }
        }

        $filtered = [];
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

            $totalRegional++;

            $reg = isset($ac['r']) && is_string($ac['r']) && trim($ac['r']) !== ''
                ? $this->normalizeRegistration($ac['r'])
                : null;
            $callsign = isset($ac['flight']) && is_string($ac['flight']) && trim($ac['flight']) !== ''
                ? strtoupper(trim($ac['flight']))
                : null;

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
            $seenSec = is_numeric($ac['seen_pos'] ?? null)
                ? round((float) $ac['seen_pos'], 1)
                : (is_numeric($ac['seen'] ?? null) ? round((float) $ac['seen'], 1) : 999.0);
            $nearest = $this->resolveNearestAirport($lat, $lon);
            $flightDisplay = $callsign !== null ? $this->callsignToDisplayFlight($callsign) : null;

            $filtered[] = [
                'registration' => $reg,
                'callsign' => $callsign,
                'flight_number' => $flightDisplay,
                'identifier' => $reg ?: ($flightDisplay ?: $callsign ?: ''),
                'aircraft_type' => isset($ac['t']) && is_string($ac['t']) ? strtoupper(trim($ac['t'])) : null,
                'status' => $isGround ? 'on_ground' : 'airborne',
                'altitude_ft' => $altFt,
                'flight_level' => (! $isGround && $altFt !== null && $altFt >= 18000)
                    ? 'FL'.str_pad((string) intdiv($altFt, 100), 3, '0', STR_PAD_LEFT)
                    : null,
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

        $aircraftList = array_slice($filtered, 0, 60);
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
            $routeFallback = $this->lookupRotationScheduleFallback($normalizedKey, $fallbackRotation);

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
            'origin' => $origin,
            'origin_name' => $originName,
            'destination' => $destination,
            'destination_name' => $destinationName,
            'origin_coords' => $originCoords,
            'destination_coords' => $destinationCoords,
            'distance_to_dest_km' => $distanceToDestKm,
            'route_progress_pct' => $routeProgressPct,
            'eta_minutes' => $etaMinutes,
            'route_source' => $routeSource,
            'altitude_ft' => $altitudeFt,
            'flight_level' => $flightLevel,
            'ground_speed_kt' => $groundSpeedKt,
            'ground_speed_kmh' => $groundSpeedKmh,
            'heading_deg' => $headingDeg,
            'heading_compass' => $headingCompass,
            'vertical_rate_fpm' => $vertRateFpm,
            'vertical_trend' => $verticalTrend,
            'squawk' => $squawk,
            'lat' => $lat,
            'lon' => $lon,
            'nearest_airport' => $nearestAirport,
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
            'origin' => null,
            'origin_name' => null,
            'destination' => null,
            'destination_name' => null,
            'origin_coords' => null,
            'destination_coords' => null,
            'distance_to_dest_km' => null,
            'route_progress_pct' => null,
            'eta_minutes' => null,
            'route_source' => null,
            'altitude_ft' => null,
            'flight_level' => null,
            'ground_speed_kt' => null,
            'ground_speed_kmh' => null,
            'heading_deg' => null,
            'heading_compass' => null,
            'vertical_rate_fpm' => null,
            'vertical_trend' => null,
            'squawk' => null,
            'lat' => null,
            'lon' => null,
            'nearest_airport' => null,
            'source' => null,
            'seen_seconds' => null,
            'checked_at' => $checkedAt,
            'from_cache' => false,
            'map_url' => null,
            'message' => $message,
        ];
    }
}
