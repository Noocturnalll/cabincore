<?php

namespace App\Services\Rotation;

use App\Models\Aircraft;
use App\Models\Rotation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Extracts flight legs from uploaded Lion Group Aircraft Rotation Excel workbooks
 * and enables fast route-pair (e.g. "CGK SUB"), flight number (e.g. "798" / "JT798"),
 * station, and registration search with airline IATA prefix resolution.
 */
class RotationFlightSearchService
{
    private const NON_REG_TOKENS = [
        'NO', 'REG', 'STA', 'AOG', 'IFE', 'REM', 'REQ', 'STD', 'ETA', 'ETD', 'FLT', 'NIL',
    ];

    private const NON_STATION_TOKENS = [
        'AOG', 'RON', 'MNT', 'CHK', 'OFF', 'NIL', 'REQ', 'MAX', 'DAY', 'HRS', 'FOR',
        'NOT', 'AND', 'THE', 'IFE', 'DMI', 'APU', 'GSE', 'ENG', 'RUN', 'WAY', 'PER',
        'NEW', 'OLD', 'END', 'STD', 'STA', 'ETD', 'ETA', 'FLT', 'REG', 'AVG', 'MIN',
        'SUM', 'ALL', 'YES', 'NON', 'TBD', 'TBA', 'VIP', 'OUT', 'INB', 'DLY', 'CNL',
        'EXT', 'DER', 'OBS', 'FERRY', 'CHARTER',
    ];

    /** @var array<string, string> */
    private const AIRLINE_NAMES = [
        'JT' => 'Lion Air',
        'ID' => 'Batik Air',
        'IU' => 'Super Air Jet',
        'IW' => 'Wings Air',
        'OD' => 'Batik Air Malaysia',
        'SL' => 'Thai Lion Air',
    ];

    /**
     * Extract and cache all flight legs from a rotation Excel file.
     *
     * @return array<int, array<string, mixed>>
     */
    public function extractLegs(Rotation $rotation): array
    {
        $filePath = (string) $rotation->file_path;
        if ($filePath === '' || ! Storage::exists($filePath)) {
            return [];
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if (! in_array($ext, ['xls', 'xlsx'], true)) {
            return [];
        }

        $absPath = Storage::path($filePath);
        $mtime = @filemtime($absPath) ?: 0;
        $cacheKey = "rotation_legs_v1_{$rotation->id}_{$mtime}";

        return Cache::remember($cacheKey, 3600, function () use ($absPath): array {
            return $this->parseWorkbook($absPath);
        });
    }

    /**
     * Search flight legs in a rotation by route pair, flight number, station, or registration.
     *
     * @return array{
     *     legs: array<int, array<string, mixed>>,
     *     total_legs: int,
     *     reverse_count: int,
     *     parsed_origin: ?string,
     *     parsed_dest: ?string,
     *     airlines: array<string, int>
     * }
     */
    public function search(Rotation $rotation, string $query, string $airlineFilter = ''): array
    {
        $allLegs = $this->extractLegs($rotation);
        $airlineFilter = strtoupper(trim($airlineFilter));

        $airlines = [];
        foreach ($allLegs as $leg) {
            $code = (string) ($leg['airline_code'] ?? '');
            if ($code !== '') {
                $airlines[$code] = ($airlines[$code] ?? 0) + 1;
            }
        }
        arsort($airlines);

        $rawQuery = strtoupper(trim($query));
        $tokens = array_values(array_filter(
            preg_split('/[\s\-\/>→,]+/u', $rawQuery) ?: [],
            fn (string $t): bool => $t !== ''
        ));

        $parsedOrigin = null;
        $parsedDest = null;
        $inlineAirline = null;
        $remaining = [];

        foreach ($tokens as $tok) {
            if ($inlineAirline === null && isset(self::AIRLINE_NAMES[$tok]) && count($tokens) >= 2) {
                $inlineAirline = $tok;

                continue;
            }
            $remaining[] = $tok;
        }

        $effectiveAirline = $airlineFilter !== '' ? $airlineFilter : ($inlineAirline ?? '');

        $filterByAirline = function (array $legs) use ($effectiveAirline): array {
            if ($effectiveAirline === '') {
                return $legs;
            }

            return array_values(array_filter(
                $legs,
                fn (array $leg): bool => ($leg['airline_code'] ?? '') === $effectiveAirline
            ));
        };

        $reverseCount = 0;

        // Two 3-letter station tokens (e.g. "CGK SUB") => route leg matching
        if (count($remaining) === 2 && preg_match('/^[A-Z]{3}$/', $remaining[0]) && preg_match('/^[A-Z]{3}$/', $remaining[1])) {
            $parsedOrigin = $remaining[0];
            $parsedDest = $remaining[1];

            $pool = $filterByAirline($allLegs);
            $matched = [];
            foreach ($pool as $leg) {
                if ($leg['origin'] === $parsedOrigin && $leg['destination'] === $parsedDest) {
                    $matched[] = $leg;
                } elseif ($leg['origin'] === $parsedDest && $leg['destination'] === $parsedOrigin) {
                    $reverseCount++;
                }
            }

            return [
                'legs' => $matched,
                'total_legs' => count($allLegs),
                'reverse_count' => $reverseCount,
                'parsed_origin' => $parsedOrigin,
                'parsed_dest' => $parsedDest,
                'airlines' => $airlines,
            ];
        }

        // General search across flight number, route, stations, registration, sheet, and remarks
        $compactQuery = preg_replace('/[^A-Z0-9]/', '', $rawQuery) ?? '';
        $pool = $filterByAirline($allLegs);

        if ($tokens === [] && $effectiveAirline !== '') {
            return [
                'legs' => $pool,
                'total_legs' => count($allLegs),
                'reverse_count' => 0,
                'parsed_origin' => null,
                'parsed_dest' => null,
                'airlines' => $airlines,
            ];
        }

        if ($tokens === []) {
            return [
                'legs' => [],
                'total_legs' => count($allLegs),
                'reverse_count' => 0,
                'parsed_origin' => null,
                'parsed_dest' => null,
                'airlines' => $airlines,
            ];
        }

        $matched = array_values(array_filter($pool, function (array $leg) use ($remaining, $compactQuery): bool {
            $haystackCompact = strtoupper(preg_replace('/[^A-Z0-9]/', '', implode('', [
                $leg['full_flight_no'] ?? '',
                $leg['flight_no'] ?? '',
                $leg['origin'] ?? '',
                $leg['destination'] ?? '',
                $leg['registration'] ?? '',
                $leg['short_reg'] ?? '',
            ])) ?? '');

            $haystackText = strtoupper(implode(' ', [
                $leg['full_flight_no'] ?? '',
                $leg['airline_code'] ?? '',
                $leg['airline_name'] ?? '',
                $leg['origin'] ?? '',
                $leg['destination'] ?? '',
                $leg['registration'] ?? '',
                $leg['sheet_name'] ?? '',
                $leg['remarks'] ?? '',
            ]));

            if ($compactQuery !== '' && str_contains($haystackCompact, $compactQuery)) {
                return true;
            }

            foreach ($remaining as $tok) {
                if (! str_contains($haystackText, $tok) && ! str_contains($haystackCompact, $tok)) {
                    return false;
                }
            }

            return true;
        }));

        return [
            'legs' => $matched,
            'total_legs' => count($allLegs),
            'reverse_count' => $reverseCount,
            'parsed_origin' => $parsedOrigin,
            'parsed_dest' => $parsedDest,
            'airlines' => $airlines,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseWorkbook(string $absPath): array
    {
        $reader = IOFactory::createReaderForFile($absPath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($absPath);

        $aircraftMap = $this->loadAircraftLookup();
        $legs = [];

        try {
            foreach ($spreadsheet->getAllSheets() as $sheet) {
                if ($sheet->getSheetState() !== Worksheet::SHEETSTATE_VISIBLE) {
                    continue;
                }

                $sheetTitle = (string) $sheet->getTitle();
                $sheetAirline = $this->inferAirlineFromSheetTitle($sheetTitle);
                $rows = $sheet->toArray(null, true, false, false);
                $rowCount = count($rows);

                for ($r = 1; $r < $rowCount; $r++) {
                    $row = $rows[$r] ?? [];
                    $regInfo = $this->detectRegistrationCell($row);
                    if ($regInfo === null) {
                        continue;
                    }

                    [$regCol, $shortReg, $fullRegInput] = $regInfo;
                    $stationsByCol = [];
                    $remarkParts = [];
                    $maxCol = count($row);

                    for ($c = $regCol + 3; $c < $maxCol; $c++) {
                        $val = trim((string) ($row[$c] ?? ''));
                        if ($val === '') {
                            continue;
                        }

                        $upperVal = strtoupper($val);
                        if (($c - $regCol) % 3 === 0 && preg_match('/^[A-Z]{3}$/', $upperVal) && ! in_array($upperVal, self::NON_STATION_TOKENS, true)) {
                            $stationsByCol[$c] = $upperVal;

                            continue;
                        }

                        if (strlen($val) > 3 || str_contains($val, ' ') || in_array($upperVal, ['MAINT', 'C-CHECK', 'MAINTENANCE'], true)) {
                            $remarkParts[] = $val;
                        }
                    }

                    if (count($stationsByCol) < 2) {
                        continue;
                    }

                    $chain = implode(' → ', array_values($stationsByCol));
                    $remarks = implode(' | ', array_unique($remarkParts));
                    $flightRow = $rows[$r - 1] ?? [];
                    $timeRow = $rows[$r + 2] ?? [];
                    $altTimeRow = $rows[$r + 3] ?? [];

                    $stationCols = array_keys($stationsByCol);
                    foreach ($stationCols as $colA) {
                        $colB = $colA + 3;
                        if (! isset($stationsByCol[$colB])) {
                            continue;
                        }

                        $origin = $stationsByCol[$colA];
                        $destination = $stationsByCol[$colB];

                        $rawFlight = $this->findFlightCell($flightRow, $colA);
                        if ($rawFlight === null) {
                            continue;
                        }

                        [$airlineCode, $fullFlightNo, $normalizedFlightNo, $resolvedReg] = $this->resolveAirlineAndFlight(
                            $rawFlight,
                            $shortReg,
                            $fullRegInput,
                            $sheetAirline,
                            $aircraftMap
                        );

                        $etd = $this->formatExcelTime($timeRow[$colA + 1] ?? ($altTimeRow[$colA + 1] ?? null));
                        $eta = $this->formatExcelTime($timeRow[$colB] ?? ($altTimeRow[$colB] ?? null));

                        $legs[] = [
                            'airline_code' => $airlineCode,
                            'airline_name' => self::AIRLINE_NAMES[$airlineCode] ?? $airlineCode,
                            'flight_no' => $normalizedFlightNo,
                            'full_flight_no' => $fullFlightNo,
                            'origin' => $origin,
                            'destination' => $destination,
                            'route' => "{$origin} → {$destination}",
                            'etd' => $etd,
                            'eta' => $eta,
                            'registration' => $resolvedReg,
                            'short_reg' => $shortReg,
                            'sheet_name' => $sheetTitle,
                            'rotation_chain' => $chain,
                            'remarks' => $remarks,
                        ];
                    }
                }
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        return $legs;
    }

    /**
     * @return array<string, array<int, array{aoc: string, reg: string}>>
     */
    private function loadAircraftLookup(): array
    {
        $map = [];
        try {
            $aircraft = Aircraft::with('aoc:id,code')->get(['id', 'registration', 'aoc_id']);
            foreach ($aircraft as $ac) {
                $reg = strtoupper(trim((string) $ac->registration));
                $aoc = strtoupper(trim((string) ($ac->aoc?->code ?? '')));
                if ($reg === '' || $aoc === '') {
                    continue;
                }
                if (preg_match('/^([A-Z0-9]{2})-?([A-Z]{3})$/', $reg, $m)) {
                    $map[$m[2]][] = ['aoc' => $aoc, 'reg' => "{$m[1]}-{$m[2]}"];
                }
            }
        } catch (\Throwable) {
            // Allow graceful degradation if master DB tables are empty
        }

        return $map;
    }

    private function inferAirlineFromSheetTitle(string $title): ?string
    {
        $upper = strtoupper(trim($title));

        if (str_contains($upper, 'SAJ') || str_contains($upper, 'SUPER AIR')) {
            return 'IU';
        }
        if (str_contains($upper, 'WIDE BODY') && str_contains($upper, 'JT')) {
            return 'JT';
        }
        if (preg_match('/\bB-?737/', $upper)) {
            return 'JT';
        }
        if (str_contains($upper, 'WINGS') || str_contains($upper, 'ATR')) {
            return 'IW';
        }
        if (str_contains($upper, 'BATIK') || str_contains($upper, 'BOEING') || str_contains($upper, 'AIRBUS') || str_contains($upper, 'A320') || str_contains($upper, 'A330')) {
            return 'ID';
        }
        if (str_contains($upper, 'MALINDO') || preg_match('/\bOD\b/', $upper)) {
            return 'OD';
        }
        if (str_contains($upper, 'THAI LION') || preg_match('/\bSL\b/', $upper)) {
            return 'SL';
        }

        return null;
    }

    /**
     * Detect aircraft short/full registration in columns 0..4 followed by a 3-letter station at regCol + 3.
     *
     * @param  array<int, mixed>  $row
     * @return array{0: int, 1: string, 2: ?string}|null [regCol, shortReg, fullRegIfPresent]
     */
    private function detectRegistrationCell(array $row): ?array
    {
        for ($c = 0; $c <= 4; $c++) {
            $raw = strtoupper(trim((string) ($row[$c] ?? '')));
            if ($raw === '' || in_array($raw, self::NON_REG_TOKENS, true)) {
                continue;
            }

            if (preg_match('/^(?:(PK|9M|HS)[-\s]?)?([A-Z]{3})$/', $raw, $m)) {
                $short = $m[2];
                if (in_array($short, self::NON_REG_TOKENS, true)) {
                    continue;
                }

                // Confirm a station/status cell exists at regCol + 3 so headers don't false-match
                $firstStation = strtoupper(trim((string) ($row[$c + 3] ?? '')));
                if (! preg_match('/^[A-Z]{3}$/', $firstStation)) {
                    continue;
                }

                $full = $m[1] !== '' ? "{$m[1]}-{$short}" : null;

                return [$c, $short, $full];
            }
        }

        return null;
    }

    /**
     * Read the flight number bridging column A and column A + 3 from the row directly above.
     *
     * @param  array<int, mixed>  $flightRow
     */
    private function findFlightCell(array $flightRow, int $colA): ?string
    {
        foreach ([$colA + 2, $colA + 1, $colA + 3] as $colIdx) {
            $val = strtoupper(trim((string) ($flightRow[$colIdx] ?? '')));
            if ($val !== '' && preg_match('/^(?:[A-Z]{2}\s*-?\s*)?\d{1,4}[A-Z]?$/', $val)) {
                return $val;
            }
        }

        return null;
    }

    /**
     * @param  array<string, array<int, array{aoc: string, reg: string}>>  $aircraftMap
     * @return array{0: string, 1: string, 2: string, 3: string} [airlineCode, fullFlightNo, numericPart, registration]
     */
    private function resolveAirlineAndFlight(
        string $rawFlight,
        string $shortReg,
        ?string $fullRegInput,
        ?string $sheetAirline,
        array $aircraftMap
    ): array {
        $compact = strtoupper(preg_replace('/[\s\-]+/', '', $rawFlight) ?? $rawFlight);
        $explicitPrefix = null;
        $numericPart = $compact;

        if (preg_match('/^([A-Z]{2})(\d{1,4}[A-Z]?)$/', $compact, $m)) {
            $explicitPrefix = $m[1];
            $numericPart = $m[2];
        }

        $candidates = $aircraftMap[$shortReg] ?? [];
        $resolvedReg = $fullRegInput;
        $dbAoc = null;

        if ($sheetAirline !== null) {
            foreach ($candidates as $cand) {
                if ($cand['aoc'] === $sheetAirline) {
                    $dbAoc = $cand['aoc'];
                    $resolvedReg = $resolvedReg ?? $cand['reg'];
                    break;
                }
            }
        }

        if ($dbAoc === null && count($candidates) === 1) {
            $dbAoc = $candidates[0]['aoc'];
            $resolvedReg = $resolvedReg ?? $candidates[0]['reg'];
        }

        if ($explicitPrefix !== null) {
            $airlineCode = $explicitPrefix;
        } elseif ($sheetAirline !== null) {
            $airlineCode = $sheetAirline;
        } elseif ($dbAoc !== null) {
            $airlineCode = $dbAoc;
        } else {
            $airlineCode = $this->heuristicAirline($shortReg, $numericPart);
        }

        if ($resolvedReg === null) {
            $prefix = match ($airlineCode) {
                'OD' => '9M',
                'SL' => 'HS',
                default => 'PK',
            };
            $resolvedReg = "{$prefix}-{$shortReg}";
        }

        return [$airlineCode, $airlineCode.$numericPart, $numericPart, $resolvedReg];
    }

    private function heuristicAirline(string $shortReg, string $numericPart): string
    {
        if (str_starts_with($shortReg, 'W') || preg_match('/^(?:1[89]\d{2}|2\d{3})$/', $numericPart)) {
            return 'IW';
        }
        if (preg_match('/^(?:SA|SJ|ST)/', $shortReg)) {
            return 'IU';
        }
        if (preg_match('/^[67]\d{3}$/', $numericPart)) {
            return 'ID';
        }

        return 'JT';
    }

    private function formatExcelTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $float = (float) $value;
            if ($float >= 0 && $float < 2) {
                $totalMinutes = (int) round(($float - floor($float)) * 1440);
                $hours = intdiv($totalMinutes, 60) % 24;
                $minutes = $totalMinutes % 60;

                return sprintf('%02d:%02d', $hours, $minutes);
            }
        }

        $str = trim((string) $value);
        if (preg_match('/^(\d{1,2})[:.](\d{2})(?::\d{2})?$/', $str, $m)) {
            return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
        }

        return $str !== '' ? $str : null;
    }
}
