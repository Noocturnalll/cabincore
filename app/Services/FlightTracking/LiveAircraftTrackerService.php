<?php

namespace App\Services\FlightTracking;

use App\Models\Rotation;
use App\Services\Rotation\RotationFlightSearchService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Read-only, cache-backed hybrid live aircraft tracking service using free community ADS-B APIs
 * (adsb.lol primary, airplanes.live fallback, adsbdb route lookup, and optional read-only fallback
 * to the uploaded Aircraft Rotation Excel schedule). Never writes to any database table or storage file.
 */
class LiveAircraftTrackerService
{
    private const CACHE_TTL_SECONDS = 60;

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
     * Look up live ADS-B position by aircraft registration (e.g. PK-LQP) or flight number / callsign (e.g. JT610 / LNI610).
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
                'Masukkan registrasi pesawat (contoh: PK-LQP) atau nomor penerbangan (contoh: JT610 / LNI610).',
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

        // Primary: adsb.lol
        $primary = $this->fetchJson("https://api.adsb.lol/v2/{$pathSegment}/{$encodedKey}");
        if (is_array($primary) && ! empty($primary['ac']) && is_array($primary['ac'][0] ?? null)) {
            $aircraft = $primary['ac'][0];
            $source = 'adsb.lol';
        }

        // Secondary fallback: airplanes.live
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
                'Sinyal ADS-B Tidak Terpantau',
                'Pesawat kemungkinan sedang parkir dengan transponder mati, berada di hanggar, atau di luar jangkauan receiver komunitas.',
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
                $payload['route_source'] = 'rotation_schedule';
                $payload['flight_number'] = $payload['flight_number'] ?? $routeFallback['flight_number'];
                $payload['message'] .= sprintf(
                    ' Referensi jadwal rotasi: %s (%s → %s).',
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
        $statusLabel = $isGround ? 'On Ground (Di Darat)' : 'Airborne (Terbang)';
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

        // Read-only fallback to uploaded Aircraft Rotation Excel schedule only if route is still empty
        if ($origin === null && $destination === null) {
            $fallbackKey = $reg ?: ($displayFlight ?: $callsign ?: $normalizedKey);
            $routeFallback = $this->lookupRotationScheduleFallback($fallbackKey, $fallbackRotation);
            if ($routeFallback !== null) {
                $origin = $routeFallback['origin'];
                $destination = $routeFallback['destination'];
                $routeSource = 'rotation_schedule';
                if ($displayFlight === null && $routeFallback['flight_number'] !== null) {
                    $displayFlight = $routeFallback['flight_number'];
                }
            }
        }

        $message = $isGround
            ? ($nearestAirport !== null
                ? "Terpantau di darat di sekitar {$nearestAirport['code']} ({$nearestAirport['name']})."
                : 'Terpantau di darat oleh receiver ADS-B komunitas.')
            : ($nearestAirport !== null
                ? "Terbang aktif · posisi terdekat {$nearestAirport['distance_km']} km dari {$nearestAirport['code']} ({$nearestAirport['name']})."
                : 'Terbang aktif · data diterima dari receiver ADS-B komunitas.');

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
