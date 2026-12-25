<?php

namespace App\Services\Rotation;

use App\Livewire\Modules\Lgt\Index as LgtIndex;
use App\Models\Aircraft;
use App\Models\Rotation;
use App\Support\StationTimezone;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Extracts flight legs from uploaded Lion Group Aircraft Rotation Excel workbooks
 * and enables fast route-pair (e.g. "CGK SUB"), flight number (e.g. "798" / "JT798"),
 * station, and registration search with airline IATA prefix resolution.
 */
class RotationFlightSearchService
{
    private const NON_REG_TOKENS = [
        'NO', 'REG', 'AOG', 'IFE', 'REM', 'REQ', 'ETA', 'ETD', 'FLT', 'NIL',
    ];

    private const NON_STATION_TOKENS = [
        'AOG', 'RON', 'MNT', 'CHK', 'OFF', 'NIL', 'REQ', 'MAX', 'DAY', 'HRS', 'FOR',
        'NOT', 'AND', 'THE', 'IFE', 'DMI', 'APU', 'GSE', 'ENG', 'RUN', 'WAY',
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

    /** @var array<string, string> */
    private const MONTH_MAP = [
        'JAN' => '01', 'JANUARI' => '01', 'JANUARY' => '01',
        'FEB' => '02', 'FEBRUARI' => '02', 'FEBRUARY' => '02', 'PEB' => '02',
        'MAR' => '03', 'MARET' => '03', 'MARCH' => '03',
        'APR' => '04', 'APRIL' => '04',
        'MEI' => '05', 'MAY' => '05',
        'JUN' => '06', 'JUNI' => '06', 'JUNE' => '06',
        'JUL' => '07', 'JULI' => '07', 'JULY' => '07',
        'AGU' => '08', 'AGUSTUS' => '08', 'AUG' => '08', 'AUGUST' => '08',
        'SEP' => '09', 'SEPT' => '09', 'SEPTEMBER' => '09',
        'OKT' => '10', 'OKTOBER' => '10', 'OCT' => '10', 'OCTOBER' => '10',
        'NOV' => '11', 'NOVEMBER' => '11', 'NOP' => '11',
        'DES' => '12', 'DESEMBER' => '12', 'DEC' => '12', 'DECEMBER' => '12',
    ];

    public function resolveOperationDate(Rotation $rotation): string
    {
        $title = strtoupper(trim((string) $rotation->title));
        $fallbackYear = $rotation->created_at instanceof Carbon ? (int) $rotation->created_at->year : (int) now()->year;

        if (preg_match('/\b(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})\b/', $title, $m)) {
            if (checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
            }
        }

        if (preg_match('/\b(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})\b/', $title, $m)) {
            if (checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
            }
        }

        if (preg_match('/\b(\d{1,2})[-\/](\d{1,2})[-\/](\d{2})\b/', $title, $m)) {
            $yr = 2000 + (int) $m[3];
            if (checkdate((int) $m[2], (int) $m[1], $yr)) {
                return sprintf('%04d-%02d-%02d', $yr, (int) $m[2], (int) $m[1]);
            }
        }

        if (preg_match('/\b(\d{1,2})\s+([A-Z]{3,9})\s+(\d{4})\b/', $title, $m)) {
            $month = self::MONTH_MAP[$m[2]] ?? null;
            if ($month !== null && checkdate((int) $month, (int) $m[1], (int) $m[3])) {
                return sprintf('%04d-%s-%02d', (int) $m[3], $month, (int) $m[1]);
            }
        }

        if (preg_match('/\b(\d{1,2})\s+([A-Z]{3,9})\s+(\d{2})\b/', $title, $m)) {
            $month = self::MONTH_MAP[$m[2]] ?? null;
            $yr = 2000 + (int) $m[3];
            if ($month !== null && checkdate((int) $month, (int) $m[1], $yr)) {
                return sprintf('%04d-%s-%02d', $yr, $month, (int) $m[1]);
            }
        }

        if (preg_match('/\b(\d{1,2})\s+([A-Z]{3,9})\b/', $title, $m)) {
            $month = self::MONTH_MAP[$m[2]] ?? null;
            if ($month !== null && checkdate((int) $month, (int) $m[1], $fallbackYear)) {
                return sprintf('%04d-%s-%02d', $fallbackYear, $month, (int) $m[1]);
            }
        }

        return $rotation->created_at instanceof Carbon
            ? $rotation->created_at->toDateString()
            : now()->toDateString();
    }

    /**
     * Extract and cache all flight legs and grounded AOG/Maintenance status entries from a rotation Excel file.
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
        if (! in_array($ext, ['xls', 'xlsx', 'xlsm'], true)) {
            return [];
        }

        $absPath = Storage::path($filePath);
        $mtime = @filemtime($absPath) ?: 0;
        $workDate = $this->resolveOperationDate($rotation);
        $cacheKey = "rotation_legs_v8_{$rotation->id}_{$mtime}_{$workDate}";

        return Cache::remember($cacheKey, 3600, function () use ($absPath, $workDate): array {
            return $this->parseWorkbook($absPath, $workDate);
        });
    }

    /**
     * Search flight legs & AOG/Maintenance status rows in a rotation workbook.
     *
     * @return array{
     *     legs: array<int, array<string, mixed>>,
     *     total_legs: int,
     *     grounded_count: int,
     *     reverse_count: int,
     *     parsed_origin: ?string,
     *     parsed_dest: ?string,
     *     work_date: string,
     *     aircraft_timelines: array<int, array<string, mixed>>,
     *     airlines: array<string, int>
     * }
     */
    public function search(Rotation $rotation, string $query, string $airlineFilter = ''): array
    {
        $workDate = $this->resolveOperationDate($rotation);
        $allLegs = $this->extractLegs($rotation);
        $airlineFilter = strtoupper(trim($airlineFilter));

        $flyingTotal = 0;
        $groundedTotal = 0;
        $airlines = [];
        foreach ($allLegs as $leg) {
            if (($leg['entry_type'] ?? 'flight') === 'status') {
                $groundedTotal++;
            } else {
                $flyingTotal++;
            }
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

        // Two 3-letter station tokens (e.g. "CGK SUB") => flying route leg matching
        if (count($remaining) === 2 && preg_match('/^[A-Z]{3}$/', $remaining[0]) && preg_match('/^[A-Z]{3}$/', $remaining[1])) {
            $parsedOrigin = $remaining[0];
            $parsedDest = $remaining[1];

            $pool = $filterByAirline($allLegs);
            $matched = [];
            foreach ($pool as $leg) {
                if (($leg['entry_type'] ?? 'flight') !== 'flight') {
                    continue;
                }
                if ($leg['origin'] === $parsedOrigin && $leg['destination'] === $parsedDest) {
                    $matched[] = $leg;
                } elseif ($leg['origin'] === $parsedDest && $leg['destination'] === $parsedOrigin) {
                    $reverseCount++;
                }
            }

            return [
                'legs' => $matched,
                'total_legs' => $flyingTotal,
                'grounded_count' => $groundedTotal,
                'reverse_count' => $reverseCount,
                'parsed_origin' => $parsedOrigin,
                'parsed_dest' => $parsedDest,
                'work_date' => $workDate,
                'aircraft_timelines' => $this->buildAircraftTimelines($matched, $allLegs),
                'airlines' => $airlines,
            ];
        }

        $compactQuery = preg_replace('/[^A-Z0-9]/', '', $rawQuery) ?? '';
        $pool = $filterByAirline($allLegs);

        if ($tokens === [] && $effectiveAirline !== '') {
            return [
                'legs' => $pool,
                'total_legs' => $flyingTotal,
                'grounded_count' => $groundedTotal,
                'reverse_count' => 0,
                'parsed_origin' => null,
                'parsed_dest' => null,
                'work_date' => $workDate,
                'aircraft_timelines' => $this->buildAircraftTimelines($pool, $allLegs),
                'airlines' => $airlines,
            ];
        }

        if ($tokens === []) {
            return [
                'legs' => [],
                'total_legs' => $flyingTotal,
                'grounded_count' => $groundedTotal,
                'reverse_count' => 0,
                'parsed_origin' => null,
                'parsed_dest' => null,
                'work_date' => $workDate,
                'aircraft_timelines' => [],
                'airlines' => $airlines,
            ];
        }

        // Strict status keyword search (e.g. "AOG" returns ONLY grounded AOG rows, "MAINTENANCE" ONLY maintenance rows)
        $statusQuery = implode(' ', $remaining);
        $rawRemaining = strtoupper(trim($rawQuery));
        $statusMatched = $this->matchStrictStatusQuery($pool, $statusQuery, $rawRemaining);
        if ($statusMatched !== null) {
            return [
                'legs' => $statusMatched,
                'total_legs' => $flyingTotal,
                'grounded_count' => $groundedTotal,
                'reverse_count' => 0,
                'parsed_origin' => null,
                'parsed_dest' => null,
                'work_date' => $workDate,
                'aircraft_timelines' => [],
                'airlines' => $airlines,
            ];
        }

        $matchesLeg = function (array $leg, bool $includeRemarks) use ($remaining, $compactQuery): bool {
            $haystackCompact = strtoupper(preg_replace('/[^A-Z0-9|]/', '', implode('|', [
                $leg['full_flight_no'] ?? '',
                $leg['flight_no'] ?? '',
                $leg['origin'] ?? '',
                $leg['destination'] ?? '',
                $leg['registration'] ?? '',
                $leg['short_reg'] ?? '',
                $leg['ground_status'] ?? '',
            ])) ?? '');

            $textFields = [
                $leg['full_flight_no'] ?? '',
                $leg['flight_note'] ?? '',
                $leg['ground_status'] ?? '',
                $leg['airline_code'] ?? '',
                $leg['airline_name'] ?? '',
                $leg['origin'] ?? '',
                $leg['destination'] ?? '',
                $leg['registration'] ?? '',
                $leg['sheet_name'] ?? '',
            ];
            if ($includeRemarks) {
                $textFields[] = $leg['remarks'] ?? '';
            }

            $haystackText = strtoupper(implode(' ', $textFields));

            if ($compactQuery !== '' && str_contains($haystackCompact, $compactQuery)) {
                return true;
            }

            foreach ($remaining as $tok) {
                if (! str_contains($haystackText, $tok) && ! str_contains($haystackCompact, $tok)) {
                    return false;
                }
            }

            return true;
        };

        $isExplicitFullReg = count($remaining) <= 2
            && preg_match('/^(PK|9M|HS)[-\s]?([A-Z]{3})$/', $rawQuery, $fullRegMatch) === 1;

        if ($isExplicitFullReg) {
            $targetReg = "{$fullRegMatch[1]}-{$fullRegMatch[2]}";
            $targetCompact = "{$fullRegMatch[1]}{$fullRegMatch[2]}";
            $matched = array_values(array_filter(
                $pool,
                static fn (array $leg): bool => strtoupper((string) ($leg['registration'] ?? '')) === $targetReg
            ));
            if ($matched === []) {
                $matched = array_values(array_filter(
                    $pool,
                    static function (array $leg) use ($targetReg, $targetCompact): bool {
                        $remarkCompact = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) ($leg['remarks'] ?? '')) ?? '');
                        $remarkUpper = strtoupper((string) ($leg['remarks'] ?? ''));

                        return str_contains($remarkUpper, $targetReg) || str_contains($remarkCompact, $targetCompact);
                    }
                ));
            }
        } else {
            $isDirectRegQuery = count($remaining) === 1
                && preg_match('/^(?:(?:PK|9M|HS)-?)?[A-Z]{3}$/', $rawQuery) === 1;

            if ($isDirectRegQuery) {
                $directMatched = array_values(array_filter(
                    $pool,
                    fn (array $leg): bool => $matchesLeg($leg, false)
                ));
                $matched = $directMatched !== []
                    ? $directMatched
                    : array_values(array_filter($pool, fn (array $leg): bool => $matchesLeg($leg, true)));
            } else {
                $matched = array_values(array_filter($pool, fn (array $leg): bool => $matchesLeg($leg, true)));
            }
        }

        return [
            'legs' => $matched,
            'total_legs' => $flyingTotal,
            'grounded_count' => $groundedTotal,
            'reverse_count' => $reverseCount,
            'parsed_origin' => $parsedOrigin,
            'parsed_dest' => $parsedDest,
            'work_date' => $workDate,
            'aircraft_timelines' => $this->buildAircraftTimelines($matched, $allLegs),
            'airlines' => $airlines,
        ];
    }

    /**
     * Match explicit grounded status queries cleanly without mixing remarks from flying aircraft.
     *
     * @param  array<int, array<string, mixed>>  $pool
     * @return array<int, array<string, mixed>>|null
     */
    private function matchStrictStatusQuery(array $pool, string $statusQuery, string $rawQuery): ?array
    {
        $normalized = strtoupper(trim((string) preg_replace('/\s+/', ' ', $statusQuery)));
        $checkRaw = strtoupper(trim($rawQuery));

        if ($normalized === 'AOG') {
            return array_values(array_filter(
                $pool,
                static fn (array $leg): bool => ($leg['entry_type'] ?? 'flight') === 'status'
                    && ($leg['ground_status'] ?? '') === 'AOG'
            ));
        }

        $maintKeywords = ['MAINT', 'MAINTENANCE', 'MTCE', 'MNTNCE', 'C CHECK', 'CCHECK', 'D CHECK', 'DCHECK', 'HANGAR', 'HGR'];
        $cleanNormalized = str_replace('-', ' ', $normalized);
        $cleanRaw = str_replace('-', ' ', $checkRaw);

        if (in_array($cleanNormalized, $maintKeywords, true) || in_array($cleanRaw, ['C CHECK', 'D CHECK'], true)) {
            $isCCheck = str_contains($cleanNormalized, 'C CHECK') || $cleanNormalized === 'CCHECK' || str_contains($cleanRaw, 'C CHECK');
            $isDCheck = str_contains($cleanNormalized, 'D CHECK') || $cleanNormalized === 'DCHECK' || str_contains($cleanRaw, 'D CHECK');
            $isHangar = in_array($cleanNormalized, ['HANGAR', 'HGR'], true);

            return array_values(array_filter($pool, static function (array $leg) use ($isCCheck, $isDCheck, $isHangar): bool {
                if (($leg['entry_type'] ?? 'flight') !== 'status' || ($leg['ground_status'] ?? '') !== 'MAINTENANCE') {
                    return false;
                }
                $remarks = strtoupper((string) ($leg['remarks'] ?? ''));
                if ($isCCheck) {
                    return preg_match('/C-?\s*\d*-?CHECK/i', $remarks) === 1;
                }
                if ($isDCheck) {
                    return preg_match('/D-?\s*\d*-?CHECK/i', $remarks) === 1;
                }
                if ($isHangar) {
                    return str_contains($remarks, 'HANGAR') || str_contains($remarks, 'HGR') || str_contains($remarks, 'HMBTH');
                }

                return true;
            }));
        }

        if ($normalized === 'STBY' || $normalized === 'STANDBY') {
            return array_values(array_filter(
                $pool,
                static fn (array $leg): bool => ($leg['entry_type'] ?? 'flight') === 'status'
                    && ($leg['ground_status'] ?? '') === 'STBY'
            ));
        }

        if ($normalized === 'DEREG') {
            return array_values(array_filter(
                $pool,
                static fn (array $leg): bool => ($leg['entry_type'] ?? 'flight') === 'status'
                    && ($leg['ground_status'] ?? '') === 'DEREG'
            ));
        }

        return null;
    }

    /**
     * Assemble per-aircraft full daily route timelines (with flight windows and ground times) for up to 6 aircraft.
     *
     * @param  array<int, array<string, mixed>>  $matched
     * @param  array<int, array<string, mixed>>  $allLegs
     * @return array<int, array<string, mixed>>
     */
    private function buildAircraftTimelines(array $matched, array $allLegs): array
    {
        $rowKeys = [];
        foreach ($matched as $leg) {
            if (($leg['entry_type'] ?? 'flight') !== 'flight') {
                continue;
            }
            $rk = (string) ($leg['row_key'] ?? '');
            if ($rk !== '' && ! isset($rowKeys[$rk])) {
                $rowKeys[$rk] = true;
                if (count($rowKeys) >= 6) {
                    break;
                }
            }
        }

        if ($rowKeys === []) {
            return [];
        }

        $grouped = [];
        foreach ($allLegs as $leg) {
            if (($leg['entry_type'] ?? 'flight') !== 'flight') {
                continue;
            }
            $rk = (string) ($leg['row_key'] ?? '');
            if (isset($rowKeys[$rk])) {
                $grouped[$rk][] = $leg;
            }
        }

        $timelines = [];
        foreach ($grouped as $rk => $rowLegs) {
            $first = $rowLegs[0];
            $timelines[] = [
                'row_key' => $rk,
                'registration' => (string) ($first['registration'] ?? ''),
                'short_reg' => (string) ($first['short_reg'] ?? ''),
                'airline_code' => (string) ($first['airline_code'] ?? ''),
                'airline_name' => (string) ($first['airline_name'] ?? ''),
                'sheet_name' => (string) ($first['sheet_name'] ?? ''),
                'rotation_chain' => (string) ($first['rotation_chain'] ?? ''),
                'legs' => array_values($rowLegs),
            ];
        }

        return $timelines;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseWorkbook(string $absPath, string $workDate): array
    {
        $reader = IOFactory::createReaderForFile($absPath);
        $reader->setReadDataOnly(false);
        $reader->setReadEmptyCells(false);
        $reader->setReadFilter(new class implements IReadFilter
        {
            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                return $row <= 1500 && Coordinate::columnIndexFromString($columnAddress) <= 160;
            }
        });
        $spreadsheet = $reader->load($absPath);

        $aircraftMap = $this->loadAircraftLookup();
        $legs = [];
        $seenLegIndex = [];

        try {
            $visibleSheets = array_values(array_filter(
                $spreadsheet->getAllSheets(),
                static fn (Worksheet $s): bool => $s->getSheetState() === Worksheet::SHEETSTATE_VISIBLE
            ));
            $primarySheets = array_values(array_filter(
                $visibleSheets,
                fn (Worksheet $s): bool => ! $this->isCopyOrScratchSheet((string) $s->getTitle())
            ));
            $sheetsToParse = $primarySheets !== [] ? $primarySheets : $visibleSheets;

            foreach ($sheetsToParse as $sheet) {
                $sheetTitle = (string) $sheet->getTitle();
                $sheetAirline = $this->inferAirlineFromSheetTitle($sheetTitle);
                $rows = $sheet->toArray(null, true, false, false);
                $rowCount = count($rows);

                for ($r = 1; $r < $rowCount; $r++) {
                    // Preserve Excel row visibility (0-indexed $r maps to 1-indexed Excel row $r + 1)
                    if (! $sheet->getRowDimension($r + 1)->getVisible()) {
                        continue;
                    }

                    $row = $rows[$r] ?? [];
                    $regInfo = $this->detectRegistrationCell($row);
                    if ($r >= 1) {
                        $mergedRegInfo = $this->detectMergedRegistrationFromPrevRow($rows[$r - 1] ?? [], $row);
                        if ($mergedRegInfo === null && $r >= 2 && $this->rowHasEmptyRegColumns($rows[$r - 1] ?? [])) {
                            $mergedRegInfo = $this->detectMergedRegistrationFromPrevRow($rows[$r - 2] ?? [], $row);
                        }
                        // A station row under a merged registration (reg in the row above, left cell empty) can look
                        // like a registration itself: its first station sits 3 columns right of the real reg column
                        // and is followed by another station. Trust the registration in the row above in that case,
                        // otherwise the first station (e.g. UPG, CGK) is booked as "PK-UPG" / "PK-CGK".
                        if ($mergedRegInfo !== null && ($regInfo === null || $regInfo[0] === $mergedRegInfo[0] + 3)) {
                            $regInfo = $mergedRegInfo;
                        }
                    }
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
                        if (($c - $regCol) % 3 === 0) {
                            $parsedSta = $this->extractStationCode($val);
                            if ($parsedSta !== null) {
                                $stationsByCol[$c] = $parsedSta[0];
                                if ($parsedSta[1] !== null) {
                                    $remarkParts[] = "{$parsedSta[0]} {$parsedSta[1]}";
                                }

                                continue;
                            }
                        }

                        if (strlen($val) > 3 || str_contains($val, ' ') || in_array($upperVal, ['AOG', 'MAINT', 'MTCE', 'C-CHECK', 'MAINTENANCE', 'STBY', 'STANDBY', 'DEREG'], true)) {
                            $remarkParts[] = $val;
                        }
                    }

                    // Handle shifted station chains after AOG/remark columns on resumed +3 spacing (e.g. cols 14, 17, 20...)
                    $flightRow = $rows[$r - 1] ?? [];
                    for ($c = $regCol + 4; $c < $maxCol; $c++) {
                        if (isset($stationsByCol[$c])) {
                            continue;
                        }
                        $val = trim((string) ($row[$c] ?? ''));
                        if ($val === '') {
                            continue;
                        }
                        $parsedSta = $this->extractStationCode($val);
                        if ($parsedSta === null) {
                            continue;
                        }
                        $prevAligned = isset($stationsByCol[$c - 3]);
                        $nextSta = $this->extractStationCode(trim((string) ($row[$c + 3] ?? '')));
                        if ($prevAligned || ($nextSta !== null && $this->findFlightCell($flightRow, $c) !== null)) {
                            $stationsByCol[$c] = $parsedSta[0];
                            if ($parsedSta[1] !== null) {
                                $remarkParts[] = "{$parsedSta[0]} {$parsedSta[1]}";
                            }
                        }
                    }
                    ksort($stationsByCol);

                    // Handle single-station grounded aircraft rows (AOG / MAINTENANCE / C-CHECK / STBY / DEREG)
                    if (count($stationsByCol) === 1) {
                        $baseStation = reset($stationsByCol);
                        $statusDetailParts = [];
                        foreach ($row as $ci => $cv) {
                            if ($ci <= $regCol + 3) {
                                continue;
                            }
                            $txt = trim((string) $cv);
                            if ($txt !== '') {
                                $statusDetailParts[] = $txt;
                            }
                        }
                        $statusText = implode(' | ', array_unique($statusDetailParts));
                        $groundStatus = $this->classifyGroundedStatus($statusText);

                        if ($groundStatus !== null) {
                            [$airlineCode, , , $resolvedReg] = $this->resolveAirlineAndFlight(
                                '000',
                                $shortReg,
                                $fullRegInput,
                                $sheetAirline,
                                $aircraftMap
                            );
                            $statusKey = "{$resolvedReg}|STATUS|{$groundStatus}|{$baseStation}";
                            if (! isset($seenLegIndex[$statusKey])) {
                                $seenLegIndex[$statusKey] = count($legs);
                                $legs[] = [
                                    'entry_type' => 'status',
                                    'ground_status' => $groundStatus,
                                    'airline_code' => $airlineCode,
                                    'airline_name' => self::AIRLINE_NAMES[$airlineCode] ?? $airlineCode,
                                    'flight_no' => '',
                                    'full_flight_no' => $groundStatus,
                                    'flight_note' => null,
                                    'origin' => $baseStation,
                                    'destination' => '',
                                    'origin_col' => null,
                                    'dest_col' => null,
                                    'route' => "{$baseStation} · {$groundStatus}",
                                    'etd' => null,
                                    'original_etd' => null,
                                    'eta' => null,
                                    'original_eta' => null,
                                    'origin_tz' => StationTimezone::label($baseStation),
                                    'dest_tz' => null,
                                    'dep_ts' => null,
                                    'arr_ts' => null,
                                    'flight_duration_minutes' => null,
                                    'flight_duration_label' => null,
                                    'next_ground_station' => null,
                                    'next_ground_minutes' => null,
                                    'next_ground_label' => null,
                                    'next_ground_start_ts' => null,
                                    'next_ground_end_ts' => null,
                                    'next_flight_no' => null,
                                    'next_etd' => null,
                                    'prev_ground_station' => null,
                                    'prev_ground_minutes' => null,
                                    'prev_ground_label' => null,
                                    'prev_ground_start_ts' => null,
                                    'prev_ground_end_ts' => null,
                                    'prev_flight_no' => null,
                                    'prev_eta' => null,
                                    'registration' => $resolvedReg,
                                    'short_reg' => $shortReg,
                                    'sheet_name' => $sheetTitle,
                                    'row_key' => $sheetTitle.'#'.$r,
                                    'rotation_chain' => "{$baseStation} · {$groundStatus}",
                                    'remarks' => $statusText,
                                ];
                            }
                        }

                        continue;
                    }

                    if (count($stationsByCol) < 2) {
                        continue;
                    }

                    $chain = implode(' → ', array_values($stationsByCol));
                    $remarks = implode(' | ', array_unique($remarkParts));
                    $flightRow = $rows[$r - 1] ?? [];
                    $timeRow = $rows[$r + 2] ?? [];
                    $candAltRow = $rows[$r + 3] ?? [];
                    $altTimeRow = ($r + 3 < $rowCount
                        && $sheet->getRowDimension($r + 4)->getVisible()
                        && $this->detectRegistrationCell($candAltRow) === null
                        && $this->detectRegistrationCell($rows[$r + 4] ?? []) === null
                        && ! $this->looksLikeFlightNumberRow($candAltRow))
                        ? $candAltRow
                        : [];
                    $candSecondAltRow = $rows[$r + 4] ?? [];
                    $secondAltTimeRow = ($r + 4 < $rowCount
                        && $altTimeRow !== []
                        && $sheet->getRowDimension($r + 5)->getVisible()
                        && $this->detectRegistrationCell($candSecondAltRow) === null
                        && $this->detectRegistrationCell($rows[$r + 5] ?? []) === null
                        && ! $this->looksLikeFlightNumberRow($candSecondAltRow))
                        ? $candSecondAltRow
                        : [];

                    $stationCols = array_keys($stationsByCol);
                    $rowLegs = [];
                    $cursorUtcTs = null;

                    foreach ($stationCols as $colA) {
                        $colB = $colA + 3;
                        if (! isset($stationsByCol[$colB])) {
                            continue;
                        }

                        $origin = $stationsByCol[$colA];
                        $destination = $stationsByCol[$colB];

                        $flightInfo = $this->findFlightCell($flightRow, $colA);
                        if ($flightInfo === null) {
                            continue;
                        }
                        $rawFlight = $flightInfo['flight'];
                        $flightNote = $flightInfo['note'];

                        [$airlineCode, $fullFlightNo, $normalizedFlightNo, $resolvedReg] = $this->resolveAirlineAndFlight(
                            $rawFlight,
                            $shortReg,
                            $fullRegInput,
                            $sheetAirline,
                            $aircraftMap
                        );

                        $etdResolved = $this->resolveEffectiveTime(
                            $timeRow[$colA + 1] ?? null,
                            $altTimeRow[$colA + 1] ?? null,
                            $secondAltTimeRow[$colA + 1] ?? null
                        );
                        $etaResolved = $this->resolveEffectiveTime(
                            $timeRow[$colB] ?? null,
                            $altTimeRow[$colB] ?? null,
                            $secondAltTimeRow[$colB] ?? null
                        );

                        $etd = $etdResolved['effective'];
                        $eta = $etaResolved['effective'];

                        $window = StationTimezone::computeFlightWindow($workDate, $etd, $origin, $eta, $destination, $cursorUtcTs);
                        if ($window !== null) {
                            $cursorUtcTs = $window['arr_ts'];
                        }

                        $legRemarks = $remarks;
                        if ($flightNote !== null && $flightNote !== '') {
                            $legRemarks = $legRemarks !== '' ? "{$flightNote} | {$legRemarks}" : $flightNote;
                        }

                        $rowLegs[] = [
                            'entry_type' => 'flight',
                            'ground_status' => null,
                            'airline_code' => $airlineCode,
                            'airline_name' => self::AIRLINE_NAMES[$airlineCode] ?? $airlineCode,
                            'flight_no' => $normalizedFlightNo,
                            'full_flight_no' => $fullFlightNo,
                            'flight_note' => $flightNote,
                            'origin' => $origin,
                            'destination' => $destination,
                            'origin_col' => $colA,
                            'dest_col' => $colB,
                            'route' => "{$origin} → {$destination}",
                            'etd' => $etd,
                            'original_etd' => $etdResolved['original'],
                            'eta' => $eta,
                            'original_eta' => $etaResolved['original'],
                            'origin_tz' => $window['origin_tz'] ?? StationTimezone::label($origin),
                            'dest_tz' => $window['dest_tz'] ?? StationTimezone::label($destination),
                            'dep_ts' => $window['dep_ts'] ?? null,
                            'arr_ts' => $window['arr_ts'] ?? null,
                            'flight_duration_minutes' => $window['duration_minutes'] ?? null,
                            'flight_duration_label' => isset($window['duration_minutes'])
                                ? StationTimezone::formatDuration($window['duration_minutes'])
                                : null,
                            'next_ground_station' => null,
                            'next_ground_minutes' => null,
                            'next_ground_label' => null,
                            'next_ground_start_ts' => null,
                            'next_ground_end_ts' => null,
                            'next_flight_no' => null,
                            'next_etd' => null,
                            'prev_ground_station' => null,
                            'prev_ground_minutes' => null,
                            'prev_ground_label' => null,
                            'prev_ground_start_ts' => null,
                            'prev_ground_end_ts' => null,
                            'prev_flight_no' => null,
                            'prev_eta' => null,
                            'registration' => $resolvedReg,
                            'short_reg' => $shortReg,
                            'sheet_name' => $sheetTitle,
                            'row_key' => $sheetTitle.'#'.$r,
                            'rotation_chain' => $chain,
                            'remarks' => $legRemarks,
                        ];
                    }

                    // Link consecutive turnaround ground times across strictly adjacent legs (STA -> next STD)
                    $rowLegCount = count($rowLegs);
                    for ($i = 0; $i < $rowLegCount - 1; $i++) {
                        $curr = &$rowLegs[$i];
                        $next = &$rowLegs[$i + 1];
                        if ($curr['destination'] !== $next['origin']) {
                            continue;
                        }
                        if (isset($curr['dest_col'], $next['origin_col']) && $curr['dest_col'] !== $next['origin_col']) {
                            continue;
                        }

                        $gtMinutes = null;
                        $gtStart = $curr['arr_ts'];
                        $gtEnd = $next['dep_ts'];
                        if ($gtStart !== null && $gtEnd !== null) {
                            if ($gtEnd >= $gtStart) {
                                $diff = (int) round(($gtEnd - $gtStart) / 60);
                                if ($diff <= 1080) {
                                    $gtMinutes = $diff;
                                }
                            }
                        } else {
                            $clockDiff = LgtIndex::groundMinutes($curr['eta'], $next['etd']);
                            if ($clockDiff !== null && $clockDiff <= 1080) {
                                $gtMinutes = $clockDiff;
                            }
                        }

                        if ($gtMinutes !== null && $gtMinutes >= 0) {
                            $gtLabel = StationTimezone::formatDuration($gtMinutes);

                            $curr['next_ground_station'] = $next['origin'];
                            $curr['next_ground_minutes'] = $gtMinutes;
                            $curr['next_ground_label'] = $gtLabel;
                            $curr['next_ground_start_ts'] = $gtStart;
                            $curr['next_ground_end_ts'] = $gtEnd;
                            $curr['next_flight_no'] = $next['full_flight_no'];
                            $curr['next_etd'] = $next['etd'];

                            $next['prev_ground_station'] = $curr['destination'];
                            $next['prev_ground_minutes'] = $gtMinutes;
                            $next['prev_ground_label'] = $gtLabel;
                            $next['prev_ground_start_ts'] = $gtStart;
                            $next['prev_ground_end_ts'] = $gtEnd;
                            $next['prev_flight_no'] = $curr['full_flight_no'];
                            $next['prev_eta'] = $curr['eta'];
                        }
                    }
                    unset($curr, $next);

                    foreach ($rowLegs as $rowLeg) {
                        $crossSheetKey = "{$rowLeg['registration']}|{$rowLeg['full_flight_no']}|{$rowLeg['origin']}|{$rowLeg['destination']}";
                        if (isset($seenLegIndex[$crossSheetKey])) {
                            $existingIdx = $seenLegIndex[$crossSheetKey];
                            if ($legs[$existingIdx]['sheet_name'] !== $sheetTitle) {
                                if ($legs[$existingIdx]['etd'] === null && $legs[$existingIdx]['eta'] === null && ($rowLeg['etd'] !== null || $rowLeg['eta'] !== null)) {
                                    $legs[$existingIdx]['etd'] = $rowLeg['etd'];
                                    $legs[$existingIdx]['eta'] = $rowLeg['eta'];
                                    $legs[$existingIdx]['original_etd'] = $rowLeg['original_etd'];
                                    $legs[$existingIdx]['original_eta'] = $rowLeg['original_eta'];
                                    $legs[$existingIdx]['dep_ts'] = $rowLeg['dep_ts'];
                                    $legs[$existingIdx]['arr_ts'] = $rowLeg['arr_ts'];
                                    $legs[$existingIdx]['flight_duration_minutes'] = $rowLeg['flight_duration_minutes'];
                                    $legs[$existingIdx]['flight_duration_label'] = $rowLeg['flight_duration_label'];
                                }

                                continue;
                            }
                        }

                        $seenLegIndex[$crossSheetKey] = count($legs);
                        $legs[] = $rowLeg;
                    }
                }
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        return $legs;
    }

    /**
     * Classify a grounded single-station row as AOG, MAINTENANCE, STBY, or DEREG.
     */
    private function classifyGroundedStatus(string $text): ?string
    {
        if (trim($text) === '') {
            return null;
        }

        if (preg_match('/\bAOG\b/i', $text) === 1) {
            return 'AOG';
        }

        if (preg_match('/\b(MAINT|MAINTENANCE|MTCE|MNTNCE|C-?\s*\d*-?CHECK|D-?CHECK|A-?CHECK|B-?CHECK|PHASE\s*\d+|RPLC\s*ENG|ENGINE\s*CHANGE|LDG\s*REPLACEMENT|HANGAR|HGR)\b/i', $text) === 1) {
            return 'MAINTENANCE';
        }

        if (preg_match('/\b(STBY|STANDBY)\b/i', $text) === 1) {
            return 'STBY';
        }

        if (preg_match('/\bDEREG\b/i', $text) === 1) {
            return 'DEREG';
        }

        if (preg_match('/\b(COMPANY\s*POLICY|POLICY|GROUNDED|NO\s*FLY|UNSERVICEABLE|U\/S)\b/i', $text) === 1) {
            return 'GROUNDED';
        }

        return null;
    }

    /**
     * Detect merged-up registration in the row above when the station row's left cell is empty (e.g. A330 / B737-900 ER).
     *
     * @param  array<int, mixed>  $prevRow
     * @param  array<int, mixed>  $row
     * @return array{0: int, 1: string, 2: ?string}|null
     */
    private function detectMergedRegistrationFromPrevRow(array $prevRow, array $row): ?array
    {
        if (trim((string) ($row[0] ?? '')) !== '') {
            return null;
        }

        if ($this->detectRegistrationCell($prevRow) !== null) {
            return null;
        }

        for ($c = 0; $c <= 2; $c++) {
            $raw = strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) ($prevRow[$c] ?? ''))));
            if ($raw === '' || in_array($raw, self::NON_REG_TOKENS, true)) {
                continue;
            }

            if (preg_match('/^(?:(PK|9M|HS)[-\s]?)?([A-Z]{3})(?:\*+|\s*[\/\(].*)?$/', $raw, $m)) {
                $short = $m[2];
                if (in_array($short, self::NON_REG_TOKENS, true)) {
                    continue;
                }
                if ($m[1] === '' && ! $this->allowsScheduleKeywordAsReg($short, $row, $c)) {
                    continue;
                }
                if ($this->extractStationCode((string) ($row[$c + 3] ?? '')) === null) {
                    continue;
                }

                $full = $m[1] !== '' ? "{$m[1]}-{$short}" : null;

                return [$c, $short, $full];
            }
        }

        return null;
    }

    /**
     * Identify copy, backup, archive, or default scratch tabs (without touching valid tabs like "WIDE BODY (JT)").
     */
    private function isCopyOrScratchSheet(string $title): bool
    {
        $upper = strtoupper(trim((string) preg_replace('/\s+/', ' ', $title)));
        if ($upper === '') {
            return true;
        }

        if (preg_match('/\b(SALINAN|DUPLIKAT|COPY|DUPLICATE|BACKUP|BAK|OLD|LAMA|ARSIP|ARCHIVE|DRAFT|TEMP|TMP|TEMPLATE)\b/', $upper) === 1) {
            return true;
        }

        if (preg_match('/\(\s*\d+\s*\)$/', $upper) === 1) {
            return true;
        }

        return preg_match('/^SHEET\s*\d*$/', $upper) === 1;
    }

    /**
     * Resolve effective HH:MM schedule time, preferring revised times in rows beneath or later in the same cell.
     *
     * @return array{effective: ?string, original: ?string}
     */
    private function resolveEffectiveTime(mixed $baseRaw, mixed $belowRaw, mixed $secondBelowRaw = null): array
    {
        $baseTimes = $this->extractStrictTimes($baseRaw);
        $belowTimes = $this->extractStrictTimes($belowRaw);
        $secondBelowTimes = $this->extractStrictTimes($secondBelowRaw);

        $orig = $baseTimes[0] ?? $this->formatExcelTime($baseRaw);
        $inCellRevised = count($baseTimes) >= 2 ? $baseTimes[count($baseTimes) - 1] : null;
        $belowRevised = $secondBelowTimes !== []
            ? $secondBelowTimes[count($secondBelowTimes) - 1]
            : ($belowTimes !== [] ? $belowTimes[count($belowTimes) - 1] : null);

        $effective = $belowRevised ?? $inCellRevised ?? $orig;
        $revisedFrom = ($orig !== null && $effective !== null && $effective !== $orig) ? $orig : null;

        return [
            'effective' => $effective,
            'original' => $revisedFrom,
        ];
    }

    /**
     * Extract normalized HH:MM timestamps from an Excel serial fraction or annotated string (e.g. "REV 11:10", "11;45").
     *
     * @return list<string>
     */
    private function extractStrictTimes(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_numeric($value)) {
            $float = (float) $value;
            $strVal = (string) $value;
            $isFractionDay = ($float >= 0.0 && $float < 1.0)
                || ($float >= 1.0 && $float < 2.0 && str_contains($strVal, '.'));

            if ($isFractionDay) {
                $totalMinutes = (int) round(($float - floor($float)) * 1440);
                $hours = intdiv($totalMinutes, 60) % 24;
                $minutes = $totalMinutes % 60;

                return [sprintf('%02d:%02d', $hours, $minutes)];
            }

            return [];
        }

        $str = trim((string) $value);
        if ($str === '') {
            return [];
        }

        $times = [];
        if (preg_match_all('/(?<![\d\/])(\d{1,2})([:.;])(\d{2})(?::\d{2})?(?![\d\/])/', $str, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($matches as $m) {
                $fullOffset = $m[0][1];
                $fullLen = strlen($m[0][0]);
                $sep = $m[2][0];

                if ($sep === '.') {
                    $before = $fullOffset > 0 ? $str[$fullOffset - 1] : '';
                    $after = $str[$fullOffset + $fullLen] ?? '';
                    if ($before === '.' || $after === '.') {
                        continue;
                    }
                }

                $h = (int) $m[1][0];
                $min = (int) $m[3][0];
                if ($h < 0 || $h > 23 || $min < 0 || $min > 59) {
                    continue;
                }

                $times[] = sprintf('%02d:%02d', $h, $min);
            }
        }

        return $times;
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
     * Extract a 3-letter IATA station code (and optional operational note like "RON" or "*") from a cell.
     *
     * @return array{0: string, 1: ?string}|null
     */
    private function extractStationCode(string $raw): ?array
    {
        $clean = strtoupper(trim((string) preg_replace('/\s+/', ' ', $raw)));
        if ($clean === '') {
            return null;
        }

        if (preg_match('/^([A-Z]{3})$/', $clean, $m)) {
            return in_array($m[1], self::NON_STATION_TOKENS, true) ? null : [$m[1], null];
        }

        if (preg_match('/^([A-Z]{3})(?:\*+|\s*[\/\(]\s*([^)]+?)\)?|\s+(T[123]|RON|STRETCHER|STRECHER|VIP|CHARTER|FERRY|DLY|CNL|BASE|HGR|HANGAR))$/', $clean, $m)) {
            if (in_array($m[1], self::NON_STATION_TOKENS, true)) {
                return null;
            }

            $note = trim((string) ($m[2] ?? ($m[3] ?? '')));

            return [$m[1], $note !== '' ? $note : null];
        }

        return null;
    }

    /**
     * Detect aircraft short/full registration or unassigned placeholder in columns 0..5 followed by a valid station at regCol + 3.
     *
     * @param  array<int, mixed>  $row
     * @return array{0: int, 1: string, 2: ?string}|null [regCol, shortReg, fullRegIfPresent]
     */
    private function detectRegistrationCell(array $row): ?array
    {
        for ($c = 0; $c <= 5; $c++) {
            $raw = strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) ($row[$c] ?? ''))));
            if ($raw === '' || in_array($raw, self::NON_REG_TOKENS, true)) {
                continue;
            }

            if (preg_match('/^(?:(PK|9M|HS)[-\s]?)?([A-Z]{3})(?:\*+|\s*[\/\(].*)?$/', $raw, $m)) {
                $short = $m[2];
                // Unprefixed 3-letter codes in columns D+ ($c >= 3) are stations or flight codes (e.g. CGK, PNK, CHT),
                // never aircraft registrations.
                if ($c > 2 && $m[1] === '') {
                    continue;
                }
                if (in_array($short, self::NON_REG_TOKENS, true)) {
                    continue;
                }
                if ($m[1] === '' && ! $this->allowsScheduleKeywordAsReg($short, $row, $c)) {
                    continue;
                }

                // Confirm a valid station cell exists at regCol + 3 so headers don't false-match
                if ($this->extractStationCode((string) ($row[$c + 3] ?? '')) === null) {
                    continue;
                }

                $full = $m[1] !== '' ? "{$m[1]}-{$short}" : null;

                return [$c, $short, $full];
            }

            if (preg_match('/^(MINUS\s*A(?:IRCRAFT|\/C)|TBN|TBA|SPARE|BACKUP|UNASSIGNED)(?:\s*\d+)?$/', $raw)) {
                if ($this->extractStationCode((string) ($row[$c + 3] ?? '')) === null) {
                    continue;
                }

                return [$c, $raw, $raw];
            }
        }

        return null;
    }

    /**
     * Allow real aircraft registrations PK-STD / PK-STA while rejecting schedule header rows ("STD | ETD | STA").
     *
     * @param  array<int, mixed>  $stationRow
     */
    private function allowsScheduleKeywordAsReg(string $short, array $stationRow, int $col): bool
    {
        if ($short !== 'STD' && $short !== 'STA') {
            return true;
        }

        if ($col > 2) {
            return false;
        }

        $headerTokens = ['ETD', 'ETA', 'STD', 'STA', 'FLT', 'FLIGHT', 'ORIGIN', 'DEST', 'ROUTE', 'TIME'];
        foreach ([$col + 1, $col + 2] as $checkCol) {
            $adj = strtoupper(trim((string) ($stationRow[$checkCol] ?? '')));
            if ($adj !== '' && in_array($adj, $headerTokens, true)) {
                return false;
            }
        }

        if ($this->extractStationCode((string) ($stationRow[$col + 6] ?? '')) !== null) {
            return true;
        }

        $tailText = implode(' ', array_map(
            static fn (mixed $v): string => trim((string) $v),
            array_slice($stationRow, $col + 4, 8)
        ));

        return $this->classifyGroundedStatus($tailText) !== null;
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function rowHasEmptyRegColumns(array $row): bool
    {
        for ($c = 0; $c <= 2; $c++) {
            if (trim((string) ($row[$c] ?? '')) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * Read the flight number (and optional annotation like STRECHER/CHT) bridging column A and column A + 3 from the row directly above.
     *
     * @param  array<int, mixed>  $flightRow
     * @return array{flight: string, note: ?string}|null
     */
    private function findFlightCell(array $flightRow, int $colA): ?array
    {
        foreach ([$colA + 2, $colA + 1, $colA + 3] as $colIdx) {
            $parsed = $this->parseFlightToken($flightRow[$colIdx] ?? null);
            if ($parsed !== null) {
                return $parsed;
            }
        }

        return null;
    }

    /**
     * @return array{flight: string, note: ?string}|null
     */
    private function parseFlightToken(mixed $raw): ?array
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_numeric($raw) && (float) $raw < 2 && str_contains((string) $raw, '.')) {
            return null;
        }

        $clean = strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) $raw)));
        if ($clean === '') {
            return null;
        }

        if (
            preg_match('/^\d{1,2}[:.]\d{2}(?::\d{2})?$/', $clean)
            || preg_match('/^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}$/', $clean)
            || preg_match('/^\d{4}-\d{2}-\d{2}$/', $clean)
        ) {
            return null;
        }

        $airlines = 'JT|ID|IU|IW|OD|SL';

        if (preg_match("/^(?:({$airlines})\s*-?\s*)?(\d{1,4}[A-Z]?)\**$/", $clean, $m)) {
            return [
                'flight' => ($m[1] ?? '').$m[2],
                'note' => null,
            ];
        }

        if (preg_match("/^(?:({$airlines})\s*-?\s*)?(\d{2,4}[A-Z]?)\s*(?:[\/\-|•*]+|\(|\s)\s*(.+?)[\)\*]*$/", $clean, $m)) {
            $note = trim((string) preg_replace('/^[\s\/\-\(|•*]+|[\s\)\*]+$/', '', $m[3]));

            return [
                'flight' => ($m[1] ?? '').$m[2],
                'note' => $note !== '' ? $note : null,
            ];
        }

        if (preg_match("/^(?!B-?73\d|A-?3[23]\d|ATR|PK\b|9M\b|HS\b|ENG|SEAT|MAX|MIN|RWY)([A-Z][A-Z0-9\s\.\-]{0,18}?)\s*(?:[\/\-|]+|\s)\s*(?:({$airlines})\s*-?\s*)?(\d{2,4}[A-Z]?)(?:\s*(?:[\/\-|•*]+|\(|\s)\s*(.+?)[\)\*]*)?$/", $clean, $m)) {
            $prefixNote = trim((string) preg_replace('/^[\s\/\-\(|•*]+|[\s\)\*]+$/', '', $m[1]));
            $suffixNote = trim((string) preg_replace('/^[\s\/\-\(|•*]+|[\s\)\*]+$/', '', $m[4] ?? ''));
            $notes = array_values(array_filter(
                [$prefixNote, $suffixNote],
                static fn (string $n): bool => $n !== ''
            ));

            return [
                'flight' => ($m[2] ?? '').$m[3],
                'note' => $notes !== [] ? implode(' · ', $notes) : null,
            ];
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

    /**
     * Detect whether a row is the next aircraft's flight-number header row (not a revised time row).
     *
     * @param  array<int, mixed>  $row
     */
    private function looksLikeFlightNumberRow(array $row): bool
    {
        if ($row === []) {
            return false;
        }

        $flightHits = 0;
        $maxCol = min(count($row), 60);
        for ($c = 4; $c < $maxCol; $c++) {
            $val = $row[$c] ?? null;
            if ($val === null || $val === '') {
                continue;
            }
            if (is_numeric($val) && (float) $val >= 100 && (float) $val <= 9999 && ! str_contains((string) $val, '.')) {
                $flightHits++;
                if ($flightHits >= 2) {
                    return true;
                }

                continue;
            }
            $str = strtoupper(trim((string) $val));
            if (preg_match('/^(?:JT|ID|IU|IW|OD|SL)\s*-?\s*\d{2,4}[A-Z]?$/', $str) === 1) {
                $flightHits++;
                if ($flightHits >= 2) {
                    return true;
                }
            }
        }

        return false;
    }
}
