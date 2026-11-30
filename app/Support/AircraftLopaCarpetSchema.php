<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Authoritative Cabin LOPA (Layout of Passenger Accommodations) & Carpet Layout catalog.
 *
 * Primary references:
 * 1. Official BAT / Lion Air / Batik Air Engineering Drawings:
 *    - B739MAX-25-LOPA-0001 Rev 7.0 (Lion Air B737-9 MAX — 215 PAX All Economy, PK-LRF..PK-LRI)
 *    - A322-25-LOPA-0050 Rev 8.0 (Batik Air A320-214 — 156 PAX 12C + 144Y, PK-LAF..PK-LZH)
 *    - A320-25-15/10-0171 Rev 1.0 (Batik Air A320-214 Carpet Layout — 43 Panels + Part Numbers)
 *    - A330-25-23/09-0536 Rev 0.0 (Lion Air A330-900neo Carpet Layout — 76 Items, PK-LEI..PK-LEV)
 * 2. AeroLOPA (aerolopa.com) & SeatMaps (seatmaps.com) fleet seat-map standards:
 *    - Lion Air (JT) B737-800 (189Y), B737-900ER (215Y), A330-300 / A330-900neo (436–440Y)
 *    - Batik Air (ID) B737-800 (12C+150Y=162), A330-300 (18C+374Y=392)
 *    - Batik Air Malaysia / Malindo (OD) B737-800 / MAX 8 (12C+150Y=162), A330-300 (12C+365Y=377)
 *    - Super Air Jet (IU) A320-200 (180Y)
 *    - Thai Lion Air (SL) B737-800 (189Y), B737-900ER (215Y)
 *    - Wings Air (IW) ATR 72-500 / 72-600 (72Y 2-2)
 */
class AircraftLopaCarpetSchema
{
    /**
     * Resolve LOPA seat-map configuration for any aircraft in the fleet.
     *
     * @return array<string, mixed>
     */
    public static function resolveLopa(?string $typeRaw, ?string $aoc = null, ?string $registration = null): array
    {
        $t = strtoupper(trim((string) ($typeRaw ?? '')));
        $reg = strtoupper(trim((string) ($registration ?? '')));
        $aocCode = strtoupper(trim((string) ($aoc ?: AircraftLiverySchema::resolveAoc(null, $reg))));
        $isDualClassCarrier = in_array($aocCode, ['ID', 'OD'], true);
        $airlineName = match ($aocCode) {
            'ID' => 'Batik Air',
            'OD' => 'Batik Air Malaysia',
            'IW' => 'Wings Air',
            'IU' => 'Super Air Jet',
            'SL' => 'Thai Lion Air',
            default => 'Lion Air',
        };

        // 1. AIRBUS A330-300 / A330-900neo (Widebody Twin-Aisle)
        if (str_contains($t, 'A330') || str_contains($t, '330')) {
            $hasBiz = $isDualClassCarrier;
            $bizRows = $hasBiz ? 3 : 0; // AeroLOPA id-333 / od-333: Business Rows 1-3 (2-2-2)
            $ecoStart = match ($aocCode) {
                'OD' => 7, // AeroLOPA Batik Air Malaysia A330-300: 12C + 365Y (Rows 7-51)
                'ID' => 6, // Batik Air Indonesia A330-300: 18C + 374Y (Rows 6-51)
                default => 1, // AeroLOPA Lion Air jt-339-1: 436Y/440Y (Rows 1-54)
            };
            $maxRow = $hasBiz ? 51 : 54;
            $skipRows = [13, 14];
            $exitRows = $hasBiz ? [15, 34] : [15, 34];

            // Rear fuselage taper (rows 51-54) & crew-seat cutout on 436Y A330-900neo (AeroLOPA jt-339-1)
            $missingSeats = $hasBiz
                ? [
                    '01A', '01J', // OD 12C or bulkhead stagger
                    '50A', '50J', '51A', '51J',
                ]
                : [
                    '51A', '51J', '52A', '52J', '53A', '53G', '53H', '53J', '54A', '54B', '54C', '54G', '54H', '54J',
                ];
            if ($aocCode === 'ID') {
                // Batik Air ID A330-300 has 18C (all 6 seats in rows 1-3)
                $missingSeats = ['50A', '50J', '51A', '51J'];
            }

            $isNeoReg = in_array($reg, ['PK-LEI', 'PK-LEJ', 'PK-LEQ', 'PK-LER', 'PK-LES', 'PK-LET', 'PK-LEU', 'PK-LEV'], true)
                || str_contains($t, 'NEO') || str_contains($t, '900');

            $lopaLabel = match ($aocCode) {
                'ID' => 'LOPA Batik Air (AeroLOPA) • 392 PAX (18C 2-2-2 + 374Y 3-3-3)',
                'OD' => 'LOPA Batik Air Malaysia (AeroLOPA) • 377 PAX (12C 2-2-2 + 365Y 3-3-3)',
                'SL' => 'LOPA Thai Lion Air (AeroLOPA) • 436Y All-Economy (3-3-3)',
                default => $isNeoReg
                    ? 'LOPA Lion Air A330-900neo (AeroLOPA jt-339) • 436Y All-Economy (Rows 1–54)'
                    : 'LOPA Lion Air A330-300 (AeroLOPA jt-333) • 440Y All-Economy (Rows 1–54)',
            };

            $zones = [
                'cockpit' => 'Cockpit',
                ...($hasBiz ? ['business' => "Business Class 2-2-2 (Row 1–{$bizRows})", 'curtain' => 'Class Divider'] : []),
                'zone_a' => $hasBiz ? "Zone A (Row {$ecoStart}–12)" : 'Zone A (Row 1–12)',
                'mid_lav' => 'Mid Lavs & Doors 2/3',
                'zone_b' => 'Zone B (Row 15–33)',
                'zone_c' => "Zone C (Row 34–{$maxRow})",
                'aft_lav' => 'AFT Lavatories',
                'aft_galley' => 'AFT Galley G3/G4',
                'carpet' => 'Carpet Floor',
                'lighting' => 'Lighting',
                'emergency' => 'Emergency (FAK / POB)',
            ];

            return [
                'key' => 'A330',
                'family' => 'A330',
                'aoc' => $aocCode,
                'airline' => $airlineName,
                'oem' => 'Airbus',
                'name' => 'Airbus A330-300 / A330-900neo',
                'category' => 'Widebody Twin-Aisle (IATA: 333/339 • ICAO: A333/A339)',
                'lopa_label' => $lopaLabel,
                'lopa_ref' => $isNeoReg ? 'AeroLOPA jt-339 & Carpet A330-25-23/09-0536' : 'AeroLOPA / SeatMaps A330',
                'total_seats' => match ($aocCode) {
                    'ID' => 392,
                    'OD' => 377,
                    default => $isNeoReg ? 436 : 440,
                },
                'fuselage_width' => 'wide',
                'aisles' => 2,
                'max_row' => $maxRow,
                'skip_rows' => $skipRows,
                'missing_seats' => $missingSeats,
                'economy_start_row' => $ecoStart,
                'layout_type' => 'widebody_3_3_3',
                'left_cols' => ['A', 'B', 'C'],
                'center_cols' => ['D', 'E', 'F'],
                'right_cols' => ['G', 'H', 'J'],
                'business_left_cols' => ['A', 'C'],
                'business_center_cols' => ['D', 'F'],
                'business_right_cols' => ['G', 'J'],
                'exit_rows' => $exitRows,
                'has_business' => $hasBiz,
                'business_rows' => $bizRows,
                'doors' => [
                    'fwd' => ['L1', 'R1'],
                    'mid1' => ['L2', 'R2'],
                    'mid2' => ['L3', 'R3'],
                    'aft' => ['L4', 'R4'],
                ],
                'lavatories' => [
                    'fwd' => ['LAV 1A', 'LAV 1B'],
                    'mid' => ['LAV 2A', 'LAV 2B', 'LAV 3A', 'LAV 3B'],
                    'aft' => ['LAV 4A', 'LAV 4B'],
                ],
                'galleys' => ['G1 (FWD)', 'G2 (MID)', 'G3/G4 (AFT)'],
                'zones' => $zones,
            ];
        }

        // 2. BOEING 737-9 MAX & 737-900ER
        // Official Drawing: B739MAX-25-LOPA-0001 Rev 7.0 (PK-LRF, PK-LRG, PK-LRH, PK-LRI) — 215 PAX All Economy
        if (str_contains($t, '739') || str_contains($t, '737-9') || str_contains($t, 'B739')) {
            $isMax9 = str_contains($t, 'MAX') || $t === 'B737-9'
                || in_array($reg, ['PK-LRF', 'PK-LRG', 'PK-LRH', 'PK-LRI'], true);
            $hasBiz = $isDualClassCarrier;
            $bizRows = $hasBiz ? 3 : 0;
            $ecoStart = $hasBiz ? 4 : 1;

            if ($hasBiz) {
                $maxRow = 35;
                $skipRows = [13, 14];
                $exitRows = [15, 16];
                $midExitRow = 27;
                $missingSeats = [];
                $lopaLabel = "LOPA {$airlineName} • 192 PAX (12C 2-2 + 180Y 3-3)";
                $lopaRef = 'AeroLOPA / SeatMaps B739';
                $totalSeats = 192;
            } elseif ($isMax9) {
                // Official Engineering Drawing B739MAX-25-LOPA-0001 Rev 7.0:
                // Rows 01–36 (no row 13 skip; Row 01 has 1B, 1C on LH & 1D, 1E, 1F on RH -> 1A omitted)
                // 36 * 6 - 1 = 215 PAX exact! Overwing Exits Rows 16 & 17; Mid-Exit Type II between Row 27 & 28.
                $maxRow = 36;
                $skipRows = [];
                $exitRows = [16, 17];
                $midExitRow = 28;
                $missingSeats = ['01A'];
                $lopaLabel = 'LOPA B739MAX-25-LOPA-0001 R7 • 215 PAX All-Economy (Rows 01–36, 01A omitted)';
                $lopaRef = 'Drawing B739MAX-25-LOPA-0001 Rev 7.0';
                $totalSeats = 215;
            } else {
                // Lion Air / Thai Lion Air B737-900ER (AeroLOPA jt-739 / sl-739):
                // 215 PAX All-Economy: Rows 01–38 (skip 13 & 14 = 36 rows * 6 - 1 omitted 01A = 215 PAX)
                $maxRow = 38;
                $skipRows = [13, 14];
                $exitRows = [16, 17];
                $midExitRow = 28;
                $missingSeats = ['01A'];
                $lopaLabel = "LOPA {$airlineName} (AeroLOPA) • 215 PAX All-Economy (3-3, Rows 1–38, Row 13–14 omitted)";
                $lopaRef = 'AeroLOPA jt-739 / sl-739 & SeatMaps';
                $totalSeats = 215;
            }

            return [
                'key' => 'B739',
                'family' => 'B739',
                'aoc' => $aocCode,
                'airline' => $airlineName,
                'oem' => 'Boeing',
                'name' => 'Boeing 737-900ER / MAX 9',
                'category' => 'Extended Single-Aisle Narrowbody (IATA: 739/7M9 • ICAO: B739/B39M)',
                'lopa_label' => $lopaLabel,
                'lopa_ref' => $lopaRef,
                'total_seats' => $totalSeats,
                'fuselage_width' => 'standard',
                'aisles' => 1,
                'max_row' => $maxRow,
                'skip_rows' => $skipRows,
                'missing_seats' => $missingSeats,
                'economy_start_row' => $ecoStart,
                'layout_type' => 'narrowbody_3_3',
                'left_cols' => ['A', 'B', 'C'],
                'center_cols' => [],
                'right_cols' => ['D', 'E', 'F'],
                'exit_rows' => $exitRows,
                'mid_exit_row' => $midExitRow,
                'has_business' => $hasBiz,
                'business_rows' => $bizRows,
                'doors' => [
                    'fwd' => ['L1', 'R1'],
                    'mid' => ['L3 (Type II)', 'R3 (Type II)'],
                    'aft' => ['L2', 'R2'],
                ],
                'lavatories' => [
                    'fwd' => ['LAV A (LH)'],
                    'aft' => ['LAV D (LH)', 'LAV E (RH)'],
                ],
                'galleys' => ['G1 (FWD RH)', 'G4B (AFT)'],
                'zones' => [
                    'cockpit' => 'Cockpit',
                    ...($hasBiz ? ['business' => 'Bisnis (Row 1–3)', 'curtain' => 'Tirai & Pembatas'] : []),
                    'zone_a' => $hasBiz ? 'Zone A (Row 4–15)' : 'Zone A (Row 1–15)',
                    'zone_b' => 'Zone B • Overwing (Row 16–27)',
                    'mid_exit' => 'Mid Exit Type II L3/R3 (Row 27/28)',
                    'zone_c' => "Zone C • AFT (Row 28–{$maxRow})",
                    'fwd_lav' => 'FWD Lav A',
                    'aft_lav' => 'AFT Lav D & E',
                    'aft_galley' => 'AFT Galley G4B & L2/R2',
                    'carpet' => 'Carpet Floor',
                    'lighting' => 'Lighting',
                    'emergency' => 'Emergency (FAK / POB)',
                ],
            ];
        }

        // 3. AIRBUS A320-214 / A320neo
        // Official Drawing: A322-25-LOPA-0050 Rev 8.0 (Batik Air PK-LAF..PK-LZH) — 156 PAX (12C + 144Y)
        // Super Air Jet (IU): SeatMaps — 180Y All-Economy (3-3)
        if (str_contains($t, 'A320') || str_contains($t, '320')) {
            $hasBiz = $isDualClassCarrier;
            if ($hasBiz) {
                // Official Engineering Drawing A322-25-LOPA-0050 Rev 8.0:
                // Business: Rows 01–03 (2-2 = 12C, 38" pitch)
                // Economy: Rows 04–12 (9 rows) + 15–29 (15 rows) = 24 rows * 6 = 144Y (Rows 13 & 14 skipped!)
                // Overwing Exits (Type III): Rows 10 & 11 (38.0" pitch)
                $bizRows = 3;
                $ecoStart = 4;
                $maxRow = 29;
                $skipRows = [13, 14];
                $exitRows = [10, 11];
                $lopaLabel = 'LOPA A322-25-LOPA-0050 R8 • 156 PAX (12C 2-2 + 144Y 3-3, Row 13–14 omitted)';
                $lopaRef = 'Drawing A322-25-LOPA-0050 Rev 8.0';
                $totalSeats = 156;
            } else {
                // Super Air Jet (IU) Airbus A320-200 (SeatMaps 180Y):
                // Rows 01–12, 14–31 (skip 13 -> 30 rows * 6 = 180Y), Overwing Exits Rows 12 & 14
                $bizRows = 0;
                $ecoStart = 1;
                $maxRow = 31;
                $skipRows = [13];
                $exitRows = [12, 14];
                $lopaLabel = "LOPA {$airlineName} (SeatMaps) • 180Y All-Economy (3-3, Rows 1–31, Row 13 omitted)";
                $lopaRef = 'SeatMaps Super Air Jet A320-200';
                $totalSeats = 180;
            }

            return [
                'key' => 'A320',
                'family' => 'A320',
                'aoc' => $aocCode,
                'airline' => $airlineName,
                'oem' => 'Airbus',
                'name' => 'Airbus A320-200 / A320neo',
                'category' => 'Single-Aisle Narrowbody (IATA: 320/32N • ICAO: A320/A20N)',
                'lopa_label' => $lopaLabel,
                'lopa_ref' => $lopaRef,
                'total_seats' => $totalSeats,
                'fuselage_width' => 'standard',
                'aisles' => 1,
                'max_row' => $maxRow,
                'skip_rows' => $skipRows,
                'missing_seats' => [],
                'economy_start_row' => $ecoStart,
                'layout_type' => 'narrowbody_3_3',
                'left_cols' => ['A', 'B', 'C'],
                'center_cols' => [],
                'right_cols' => ['D', 'E', 'F'],
                'exit_rows' => $exitRows,
                'has_business' => $hasBiz,
                'business_rows' => $bizRows,
                'doors' => [
                    'fwd' => ['L1', 'R1'],
                    'aft' => ['L2', 'R2'],
                ],
                'lavatories' => [
                    'fwd' => ['LAV A (LH)'],
                    'aft' => ['LAV D (LH)', 'LAV E (RH)'],
                ],
                'galleys' => ['G1 (FWD)', 'G4 (AFT)'],
                'zones' => [
                    'cockpit' => 'Cockpit',
                    ...($hasBiz ? ['business' => 'Bisnis (Row 1–3)', 'curtain' => 'Tirai & Pembatas'] : []),
                    'zone_a' => $hasBiz ? 'Zone A (Row 4–9)' : 'Zone A (Row 1–11)',
                    'zone_b' => $hasBiz ? 'Zone B • Overwing (Row 10–19)' : 'Zone B • Overwing (Row 12–20)',
                    'zone_c' => 'Zone C • AFT (Row '.($hasBiz ? 20 : 21)."–{$maxRow})",
                    'fwd_lav' => 'FWD Lav A',
                    'aft_lav' => 'AFT Lav D & E',
                    'aft_galley' => 'AFT Galley G4 & L2/R2',
                    'carpet' => 'Carpet Floor (43 Panel)',
                    'lighting' => 'Lighting',
                    'emergency' => 'Emergency (FAK / POB)',
                ],
            ];
        }

        // 4. ATR 72-500 / ATR 72-600 — Wings Air (SeatMaps 72Y 2-2)
        if (str_contains($t, 'ATR') || str_contains($t, '72')) {
            return [
                'key' => 'ATR72',
                'family' => 'ATR72',
                'aoc' => $aocCode,
                'airline' => $airlineName,
                'oem' => 'ATR',
                'name' => 'ATR 72-500 / ATR 72-600',
                'category' => 'Regional Turboprop (IATA: AT7 • ICAO: AT72/AT76)',
                'lopa_label' => "LOPA {$airlineName} (SeatMaps) • 72Y All-Economy (2-2, 18 Rows, Row 13 omitted)",
                'lopa_ref' => 'SeatMaps Wings Air ATR 72-600',
                'total_seats' => 72,
                'fuselage_width' => 'turboprop',
                'aisles' => 1,
                'max_row' => 19,
                'skip_rows' => [13],
                'missing_seats' => [],
                'economy_start_row' => 1,
                'layout_type' => 'regional_2_2',
                'left_cols' => ['A', 'C'],
                'center_cols' => [],
                'right_cols' => ['D', 'F'],
                'exit_rows' => [1],
                'has_business' => false,
                'business_rows' => 0,
                'fwd_cargo' => true,
                'rear_boarding' => true,
                'doors' => [
                    'fwd' => ['Service Door (RH)', 'Cargo Door (LH)'],
                    'aft' => ['Main Passenger Door (LH)', 'Service Door (RH)'],
                ],
                'lavatories' => [
                    'aft' => ['AFT Lavatory (LH)'],
                ],
                'galleys' => ['AFT Galley Buffet'],
                'zones' => [
                    'cockpit' => 'Cockpit',
                    'fwd_cargo' => 'FWD Cargo & Propeller',
                    'zone_a' => 'Zone A (Row 1–6)',
                    'zone_b' => 'Zone B • Wing (Row 7–12)',
                    'zone_c' => 'Zone C • AFT (Row 14–19)',
                    'aft_lav' => 'AFT Lavatory (LH)',
                    'aft_galley' => 'AFT Passenger Door & Galley',
                    'carpet' => 'Carpet Floor',
                    'lighting' => 'Lighting',
                    'emergency' => 'Emergency (FAK / POB)',
                ],
            ];
        }

        // 5. General Aviation & Training (C172, BE58)
        if (str_contains($t, 'C172') || str_contains($t, 'BE58')) {
            $isBe58 = str_contains($t, 'BE58');

            return [
                'key' => 'GA',
                'family' => 'GA',
                'aoc' => $aocCode,
                'airline' => $airlineName,
                'oem' => $isBe58 ? 'Beechcraft' : 'Cessna',
                'name' => $isBe58 ? 'Beechcraft Baron 58' : 'Cessna 172 Skyhawk',
                'category' => 'General Aviation & Training (ICAO: '.$t.')',
                'lopa_label' => $isBe58 ? 'General Aviation • 6 Seats (2+2+2)' : 'Training Aircraft • 4 Seats (2+2)',
                'lopa_ref' => 'OEM Standard POH',
                'total_seats' => $isBe58 ? 6 : 4,
                'fuselage_width' => 'compact',
                'aisles' => 0,
                'max_row' => $isBe58 ? 3 : 2,
                'skip_rows' => [],
                'missing_seats' => [],
                'economy_start_row' => 1,
                'layout_type' => 'light_aircraft',
                'left_cols' => ['A'],
                'center_cols' => [],
                'right_cols' => ['B'],
                'exit_rows' => [],
                'has_business' => false,
                'business_rows' => 0,
                'doors' => ['fwd' => ['Pilot Door', 'Copilot Door']],
                'lavatories' => [],
                'galleys' => [],
                'zones' => [
                    'cockpit' => 'Flight Deck',
                    'zone_a' => 'Cabin Seats',
                    'carpet' => 'Cabin Carpet',
                ],
            ];
        }

        // 6. DEFAULT: BOEING 737-800 / 737 MAX 8 / 737-700
        // Batik Air (ID) & Batik Air Malaysia (OD) per AeroLOPA id-738 / od-738: 162 PAX (12C Rows 1–3 + 150Y Rows 4–12, 15–30)
        // Lion Air (JT) & Thai Lion Air (SL) per AeroLOPA jt-738 / sl-738: 189Y All-Economy (Row 01 ABC only + Rows 02–12, 14–33)
        $hasBiz = $isDualClassCarrier;
        $isMax8 = str_contains($t, 'MAX') || $t === 'B737-8';
        if ($hasBiz) {
            $bizRows = 3;
            $ecoStart = 4;
            $maxRow = 30;
            $skipRows = [13, 14]; // 9 + 16 = 25 eco rows * 6 = 150Y + 12C = 162 PAX exact!
            $exitRows = [15, 16];
            $missingSeats = [];
            $lopaLabel = "LOPA {$airlineName} (AeroLOPA) • 162 PAX (12C 2-2 + 150Y 3-3, Row 13–14 omitted)";
            $lopaRef = $aocCode === 'OD' ? 'AeroLOPA od-738 / SeatMaps' : 'AeroLOPA id-738 / SeatMaps';
            $totalSeats = 162;
        } else {
            $bizRows = 0;
            $ecoStart = 1;
            $maxRow = 33;
            $skipRows = [13]; // Row 01 has ABC (3) + Rows 02–12 (11) + 14–33 (20) = 3 + 31*6 = 189Y exact!
            $exitRows = [16, 17];
            $missingSeats = ['01D', '01E', '01F'];
            $lopaLabel = "LOPA {$airlineName} (AeroLOPA) • 189Y All-Economy (3-3, Row 01 ABC + Rows 2–33, Row 13 omitted)";
            $lopaRef = $aocCode === 'SL' ? 'AeroLOPA sl-738 / SeatMaps' : 'AeroLOPA jt-738 / SeatMaps';
            $totalSeats = 189;
        }

        return [
            'key' => 'B738',
            'family' => 'B738',
            'aoc' => $aocCode,
            'airline' => $airlineName,
            'oem' => 'Boeing',
            'name' => 'Boeing 737-800 / MAX 8',
            'category' => 'Single-Aisle Narrowbody (IATA: 738/7M8 • ICAO: B738/B38M)',
            'lopa_label' => $lopaLabel,
            'lopa_ref' => $lopaRef,
            'total_seats' => $totalSeats,
            'fuselage_width' => 'standard',
            'aisles' => 1,
            'max_row' => $maxRow,
            'skip_rows' => $skipRows,
            'missing_seats' => $missingSeats,
            'economy_start_row' => $ecoStart,
            'layout_type' => 'narrowbody_3_3',
            'left_cols' => ['A', 'B', 'C'],
            'center_cols' => [],
            'right_cols' => ['D', 'E', 'F'],
            'exit_rows' => $exitRows,
            'has_business' => $hasBiz,
            'business_rows' => $bizRows,
            'doors' => [
                'fwd' => ['L1', 'R1'],
                'aft' => ['L2', 'R2'],
            ],
            'lavatories' => [
                'fwd' => ['LAV A (LH)'],
                'aft' => ['LAV D (LH)', 'LAV E (RH)'],
            ],
            'galleys' => ['G1 (FWD)', 'G2 (AFT)'],
            'zones' => [
                'cockpit' => 'Cockpit',
                ...($hasBiz ? ['business' => 'Bisnis (Row 1–3)', 'curtain' => 'Tirai & Pembatas'] : []),
                'zone_a' => $hasBiz ? 'Zone A (Row 4–12)' : 'Zone A (Row 1–15)',
                'zone_b' => $hasBiz ? 'Zone B • Overwing (Row 15–22)' : 'Zone B • Overwing (Row 16–24)',
                'zone_c' => 'Zone C • AFT (Row '.($hasBiz ? 23 : 25)."–{$maxRow})",
                'fwd_lav' => 'FWD Lav A',
                'aft_lav' => 'AFT Lav D & E',
                'aft_galley' => 'AFT Galley & L2/R2',
                'carpet' => 'Carpet Floor',
                'lighting' => 'Lighting',
                'emergency' => 'Emergency (FAK / POB)',
            ],
        ];
    }

    /**
     * Resolve Interactive Carpet Layout blueprint & Part Number catalog per aircraft family.
     *
     * @return array<string, mixed>
     */
    public static function resolveCarpetLayout(string $family, ?string $airline = null): array
    {
        return match ($family) {
            'A320' => self::a320CarpetLayout(),
            'A330' => self::a330CarpetLayout(),
            'ATR72' => self::atr72CarpetLayout(),
            'B739' => self::b737CarpetLayout('B739', 'Boeing 737-900ER / MAX 9', true),
            default => self::b737CarpetLayout('B738', 'Boeing 737-800NG / MAX 8', false),
        };
    }

    /**
     * Official Engineering Drawing: A320-25-15/10-0171 Rev 1.0 (Batik Air A320-214 — 43 Panels).
     *
     * @return array<string, mixed>
     */
    private static function a320CarpetLayout(): array
    {
        // Color themes matching Page 1 of A320-25-15/10-0171 R1 LAYOUT CARPET A320-214.pdf
        $cFwdEntry = '#fde047'; // Yellow (F7, D6, B7)
        $cZone1Outer = '#ca8a04'; // Olive/Gold (G1, A1)
        $cZone1Inner = '#ef4444'; // Red (F1, E1, C1, B1)
        $cAisle1 = '#f59e0b'; // Amber (D1)
        $cDivider = '#22d3ee'; // Cyan (EFG2, ABC2)
        $cZone3Outer = '#bef264'; // Lime (G3, A3)
        $cZone3Mid = '#f472b6'; // Pink (F3, B3)
        $cZone3Inner = '#06b6d4'; // Teal/Cyan (E3, C3)
        $cAisle2 = '#a78bfa'; // Lavender (D2)
        $cExit = '#22c55e'; // Green (E4, D3, C4)
        $cZone4Outer = '#b91c1c'; // Dark Red (G4, A4)
        $cZone4Mid = '#e11d48'; // Crimson/Magenta (F4, B4)
        $cZone4Inner = '#c026d3'; // Fuchsia (E5, C5)
        $cAisle4 = '#38bdf8'; // Sky Blue (D4)
        $cZone5Outer = '#94a3b8'; // Slate Grey (G5, A5)
        $cZone5Mid = '#3b82f6'; // Blue (F5, B5)
        $cZone5Inner = '#16a34a'; // Emerald (E6, C6)
        $cAisle5 = '#e2e8f0'; // Light Grey (D5)
        $cAft = '#06b6d4'; // Cyan/Aqua (G6, F6, E7, C7, B6, A6)

        // Normalized SVG horizontal grid: X from 90 (FWD) to 1010 (AFT), Y from 24 (Port/G) to 276 (Stbd/A)
        // 7 Longitudinal Lanes (top to bottom matching PDF Page 1):
        // Lane G (y: 26, h: 32), F (y: 61, h: 34), E (y: 98, h: 34), D Aisle (y: 135, h: 30), C (y: 168, h: 34), B (y: 205, h: 34), A (y: 242, h: 32)
        $panels = [
            // FWD Entry Threshold (x: 92..136)
            ['code' => 'F7', 'pn' => 'A320-25-0171-036', 'dim' => '151 × 70 cm', 'area' => '10,570 cm²', 'iw' => '-', 'zone' => 'FWD Entry (RH)', 'lane' => 'F/G', 'x' => 92, 'y' => 26, 'w' => 42, 'h' => 106, 'color' => $cFwdEntry],
            ['code' => 'D6', 'pn' => 'A320-25-0171-024', 'dim' => '95 × 102.5 cm', 'area' => '9,737.5 cm²', 'iw' => '-', 'zone' => 'FWD Entry Aisle', 'lane' => 'D (Aisle)', 'x' => 92, 'y' => 135, 'w' => 42, 'h' => 30, 'color' => $cFwdEntry],
            ['code' => 'B7', 'pn' => 'A320-25-0171-012', 'dim' => '151 × 70 cm', 'area' => '10,570 cm²', 'iw' => '-', 'zone' => 'FWD Entry (LH)', 'lane' => 'A/B', 'x' => 92, 'y' => 168, 'w' => 42, 'h' => 106, 'color' => $cFwdEntry],

            // Zone 1 — Business Class (x: 138..236)
            ['code' => 'G1', 'pn' => 'A320-25-0171-037', 'dim' => '243 × 45 cm', 'area' => '10,935 cm²', 'iw' => 'A1', 'zone' => 'Zone 1 • Business (RH)', 'lane' => 'G', 'x' => 138, 'y' => 26, 'w' => 98, 'h' => 32, 'color' => $cZone1Outer],
            ['code' => 'F1', 'pn' => 'A320-25-0171-031', 'dim' => '243 × 50 cm', 'area' => '12,150 cm²', 'iw' => 'B1, C1, E1', 'zone' => 'Zone 1 • Business (RH)', 'lane' => 'F', 'x' => 138, 'y' => 61, 'w' => 98, 'h' => 34, 'color' => $cZone1Inner],
            ['code' => 'E1', 'pn' => 'A320-25-0171-025', 'dim' => '243 × 50 cm', 'area' => '12,150 cm²', 'iw' => 'B1, C1, F1', 'zone' => 'Zone 1 • Business (RH)', 'lane' => 'E', 'x' => 138, 'y' => 98, 'w' => 98, 'h' => 34, 'color' => $cZone1Inner],
            ['code' => 'D1', 'pn' => 'A320-25-0171-019', 'dim' => '317 × 50 cm', 'area' => '15,850 cm²', 'iw' => '-', 'zone' => 'Zone 1 • Business Aisle', 'lane' => 'D (Aisle)', 'x' => 138, 'y' => 135, 'w' => 126, 'h' => 30, 'color' => $cAisle1],
            ['code' => 'C1', 'pn' => 'A320-25-0171-013', 'dim' => '243 × 50 cm', 'area' => '12,150 cm²', 'iw' => 'B1, E1, F1', 'zone' => 'Zone 1 • Business (LH)', 'lane' => 'C', 'x' => 138, 'y' => 168, 'w' => 98, 'h' => 34, 'color' => $cZone1Inner],
            ['code' => 'B1', 'pn' => 'A320-25-0171-007', 'dim' => '243 × 50 cm', 'area' => '12,150 cm²', 'iw' => 'C1, E1, F1', 'zone' => 'Zone 1 • Business (LH)', 'lane' => 'B', 'x' => 138, 'y' => 205, 'w' => 98, 'h' => 34, 'color' => $cZone1Inner],
            ['code' => 'A1', 'pn' => 'A320-25-0171-001', 'dim' => '243 × 45 cm', 'area' => '10,935 cm²', 'iw' => 'G1', 'zone' => 'Zone 1 • Business (LH)', 'lane' => 'A', 'x' => 138, 'y' => 242, 'w' => 98, 'h' => 32, 'color' => $cZone1Outer],

            // Zone 2 — Class Divider Bulkhead (x: 240..264)
            ['code' => 'EFG2', 'pn' => 'A320-25-0171-043', 'dim' => '151 × 73 cm', 'area' => '11,023 cm²', 'iw' => 'ABC2', 'zone' => 'Zone 2 • Bulkhead Divider (RH)', 'lane' => 'E/F/G', 'x' => 240, 'y' => 26, 'w' => 24, 'h' => 106, 'color' => $cDivider],
            ['code' => 'ABC2', 'pn' => 'A320-25-0171-042', 'dim' => '151 × 73 cm', 'area' => '11,023 cm²', 'iw' => 'EFG2', 'zone' => 'Zone 2 • Bulkhead Divider (LH)', 'lane' => 'A/B/C', 'x' => 240, 'y' => 168, 'w' => 24, 'h' => 106, 'color' => $cDivider],

            // Zone 3 — FWD Economy (Rows 4–9) (x: 268..436)
            ['code' => 'G3', 'pn' => 'A320-25-0171-038', 'dim' => '477 × 50 cm', 'area' => '23,850 cm²', 'iw' => 'A3, B3, F3', 'zone' => 'Zone 3 • FWD Economy (RH)', 'lane' => 'G', 'x' => 268, 'y' => 26, 'w' => 176, 'h' => 32, 'color' => $cZone3Outer],
            ['code' => 'F3', 'pn' => 'A320-25-0171-032', 'dim' => '477 × 50 cm', 'area' => '23,850 cm²', 'iw' => 'A3, B3, G3', 'zone' => 'Zone 3 • FWD Economy (RH)', 'lane' => 'F', 'x' => 268, 'y' => 61, 'w' => 176, 'h' => 34, 'color' => $cZone3Mid],
            ['code' => 'E3', 'pn' => 'A320-25-0171-026', 'dim' => '427 × 50 cm', 'area' => '21,350 cm²', 'iw' => 'C3', 'zone' => 'Zone 3 • FWD Economy (RH)', 'lane' => 'E', 'x' => 268, 'y' => 98, 'w' => 148, 'h' => 34, 'color' => $cZone3Inner],
            ['code' => 'D2', 'pn' => 'A320-25-0171-020', 'dim' => '430 × 44 cm', 'area' => '18,920 cm²', 'iw' => '-', 'zone' => 'Zone 3 • FWD Economy Aisle', 'lane' => 'D (Aisle)', 'x' => 268, 'y' => 135, 'w' => 148, 'h' => 30, 'color' => $cAisle2],
            ['code' => 'C3', 'pn' => 'A320-25-0171-014', 'dim' => '427 × 50 cm', 'area' => '21,350 cm²', 'iw' => 'E3', 'zone' => 'Zone 3 • FWD Economy (LH)', 'lane' => 'C', 'x' => 268, 'y' => 168, 'w' => 148, 'h' => 34, 'color' => $cZone3Inner],
            ['code' => 'B3', 'pn' => 'A320-25-0171-008', 'dim' => '477 × 50 cm', 'area' => '23,850 cm²', 'iw' => 'A3, F3, G3', 'zone' => 'Zone 3 • FWD Economy (LH)', 'lane' => 'B', 'x' => 268, 'y' => 205, 'w' => 176, 'h' => 34, 'color' => $cZone3Mid],
            ['code' => 'A3', 'pn' => 'A320-25-0171-002', 'dim' => '477 × 50 cm', 'area' => '23,850 cm²', 'iw' => 'B3, F3, G3', 'zone' => 'Zone 3 • FWD Economy (LH)', 'lane' => 'A', 'x' => 268, 'y' => 242, 'w' => 176, 'h' => 32, 'color' => $cZone3Outer],

            // Overwing Exit Zone (Rows 10–11) (x: 420..448)
            ['code' => 'E4', 'pn' => 'A320-25-0171-027', 'dim' => '63 × 50 cm', 'area' => '3,150 cm²', 'iw' => 'C4', 'zone' => 'Overwing Exit (RH)', 'lane' => 'E', 'x' => 420, 'y' => 98, 'w' => 24, 'h' => 34, 'color' => $cExit],
            ['code' => 'D3', 'pn' => 'A320-25-0171-021', 'dim' => '150 × 129 cm (T-Shape)', 'area' => '19,350 cm²', 'iw' => '-', 'zone' => 'Overwing Exit Aisle', 'lane' => 'D (Aisle)', 'x' => 420, 'y' => 135, 'w' => 24, 'h' => 30, 'color' => $cExit],
            ['code' => 'C4', 'pn' => 'A320-25-0171-015', 'dim' => '63 × 50 cm', 'area' => '3,150 cm²', 'iw' => 'E4', 'zone' => 'Overwing Exit (LH)', 'lane' => 'C', 'x' => 420, 'y' => 168, 'w' => 24, 'h' => 34, 'color' => $cExit],

            // Zone 4 — MID Economy (x: 448..672)
            ['code' => 'G4', 'pn' => 'A320-25-0171-039', 'dim' => '630 × 48.5 cm', 'area' => '30,555 cm²', 'iw' => 'A4', 'zone' => 'Zone 4 • MID Economy (RH)', 'lane' => 'G', 'x' => 448, 'y' => 26, 'w' => 224, 'h' => 32, 'color' => $cZone4Outer],
            ['code' => 'F4', 'pn' => 'A320-25-0171-033', 'dim' => '630 × 50 cm', 'area' => '31,500 cm²', 'iw' => 'B4', 'zone' => 'Zone 4 • MID Economy (RH)', 'lane' => 'F', 'x' => 448, 'y' => 61, 'w' => 224, 'h' => 34, 'color' => $cZone4Mid],
            ['code' => 'E5', 'pn' => 'A320-25-0171-028', 'dim' => '548 × 50 cm', 'area' => '27,400 cm²', 'iw' => 'C5', 'zone' => 'Zone 4 • MID Economy (RH)', 'lane' => 'E', 'x' => 448, 'y' => 98, 'w' => 224, 'h' => 34, 'color' => $cZone4Inner],
            ['code' => 'D4', 'pn' => 'A320-25-0171-022', 'dim' => '548 × 44 cm', 'area' => '24,112 cm²', 'iw' => '-', 'zone' => 'Zone 4 • MID Economy Aisle', 'lane' => 'D (Aisle)', 'x' => 448, 'y' => 135, 'w' => 224, 'h' => 30, 'color' => $cAisle4],
            ['code' => 'C5', 'pn' => 'A320-25-0171-016', 'dim' => '548 × 50 cm', 'area' => '27,400 cm²', 'iw' => 'E5', 'zone' => 'Zone 4 • MID Economy (LH)', 'lane' => 'C', 'x' => 448, 'y' => 168, 'w' => 224, 'h' => 34, 'color' => $cZone4Inner],
            ['code' => 'B4', 'pn' => 'A320-25-0171-009', 'dim' => '630 × 50 cm', 'area' => '31,500 cm²', 'iw' => 'F4', 'zone' => 'Zone 4 • MID Economy (LH)', 'lane' => 'B', 'x' => 448, 'y' => 205, 'w' => 224, 'h' => 34, 'color' => $cZone4Mid],
            ['code' => 'A4', 'pn' => 'A320-25-0171-003', 'dim' => '630 × 48.5 cm', 'area' => '30,555 cm²', 'iw' => 'G4', 'zone' => 'Zone 4 • MID Economy (LH)', 'lane' => 'A', 'x' => 448, 'y' => 242, 'w' => 224, 'h' => 32, 'color' => $cZone4Outer],

            // Zone 5 — AFT Economy (x: 676..924)
            ['code' => 'G5', 'pn' => 'A320-25-0171-040', 'dim' => '704 × 48.5 cm', 'area' => '34,144 cm²', 'iw' => 'A5', 'zone' => 'Zone 5 • AFT Economy (RH)', 'lane' => 'G', 'x' => 676, 'y' => 26, 'w' => 248, 'h' => 32, 'color' => $cZone5Outer],
            ['code' => 'F5', 'pn' => 'A320-25-0171-034', 'dim' => '704 × 50 cm', 'area' => '35,200 cm²', 'iw' => 'B5, C6, E6', 'zone' => 'Zone 5 • AFT Economy (RH)', 'lane' => 'F', 'x' => 676, 'y' => 61, 'w' => 248, 'h' => 34, 'color' => $cZone5Mid],
            ['code' => 'E6', 'pn' => 'A320-25-0171-029', 'dim' => '704 × 50 cm', 'area' => '35,200 cm²', 'iw' => 'B5, C6, F5', 'zone' => 'Zone 5 • AFT Economy (RH)', 'lane' => 'E', 'x' => 676, 'y' => 98, 'w' => 248, 'h' => 34, 'color' => $cZone5Inner],
            ['code' => 'D5', 'pn' => 'A320-25-0171-023', 'dim' => '754 × 44 cm', 'area' => '33,176 cm²', 'iw' => '-', 'zone' => 'Zone 5 • AFT Economy Aisle', 'lane' => 'D (Aisle)', 'x' => 676, 'y' => 135, 'w' => 274, 'h' => 30, 'color' => $cAisle5],
            ['code' => 'C6', 'pn' => 'A320-25-0171-017', 'dim' => '704 × 50 cm', 'area' => '35,200 cm²', 'iw' => 'B5, E6, F5', 'zone' => 'Zone 5 • AFT Economy (LH)', 'lane' => 'C', 'x' => 676, 'y' => 168, 'w' => 248, 'h' => 34, 'color' => $cZone5Inner],
            ['code' => 'B5', 'pn' => 'A320-25-0171-010', 'dim' => '704 × 50 cm', 'area' => '35,200 cm²', 'iw' => 'C6, E6, F5', 'zone' => 'Zone 5 • AFT Economy (LH)', 'lane' => 'B', 'x' => 676, 'y' => 205, 'w' => 248, 'h' => 34, 'color' => $cZone5Mid],
            ['code' => 'A5', 'pn' => 'A320-25-0171-004', 'dim' => '704 × 48.5 cm', 'area' => '34,144 cm²', 'iw' => 'G5', 'zone' => 'Zone 5 • AFT Economy (LH)', 'lane' => 'A', 'x' => 676, 'y' => 242, 'w' => 248, 'h' => 32, 'color' => $cZone5Outer],

            // Zone 6 — AFT Threshold (x: 928..956)
            ['code' => 'G6', 'pn' => 'A320-25-0171-041', 'dim' => '50 × 50 cm', 'area' => '2,500 cm²', 'iw' => 'A6, B6, C7, E7, F6', 'zone' => 'Zone 6 • AFT Threshold', 'lane' => 'G', 'x' => 928, 'y' => 26, 'w' => 26, 'h' => 32, 'color' => $cAft],
            ['code' => 'F6', 'pn' => 'A320-25-0171-035', 'dim' => '50 × 50 cm', 'area' => '2,500 cm²', 'iw' => 'A6, B6, C7, E7, G6', 'zone' => 'Zone 6 • AFT Threshold', 'lane' => 'F', 'x' => 928, 'y' => 61, 'w' => 26, 'h' => 34, 'color' => $cAft],
            ['code' => 'E7', 'pn' => 'A320-25-0171-030', 'dim' => '50 × 50 cm', 'area' => '2,500 cm²', 'iw' => 'A6, B6, C7, F6, G6', 'zone' => 'Zone 6 • AFT Threshold', 'lane' => 'E', 'x' => 928, 'y' => 98, 'w' => 26, 'h' => 34, 'color' => $cAft],
            ['code' => 'C7', 'pn' => 'A320-25-0171-018', 'dim' => '50 × 50 cm', 'area' => '2,500 cm²', 'iw' => 'A6, B6, E7, F6, G6', 'zone' => 'Zone 6 • AFT Threshold', 'lane' => 'C', 'x' => 928, 'y' => 168, 'w' => 26, 'h' => 34, 'color' => $cAft],
            ['code' => 'B6', 'pn' => 'A320-25-0171-011', 'dim' => '50 × 50 cm', 'area' => '2,500 cm²', 'iw' => 'A6, C7, E7, F6, G6', 'zone' => 'Zone 6 • AFT Threshold', 'lane' => 'B', 'x' => 928, 'y' => 205, 'w' => 26, 'h' => 34, 'color' => $cAft],
            ['code' => 'A6', 'pn' => 'A320-25-0171-005', 'dim' => '50 × 50 cm', 'area' => '2,500 cm²', 'iw' => 'B6, C7, E7, F6, G6', 'zone' => 'Zone 6 • AFT Threshold', 'lane' => 'A', 'x' => 928, 'y' => 242, 'w' => 26, 'h' => 32, 'color' => $cAft],
        ];

        return [
            'family' => 'A320',
            'title' => 'Aircraft Cabin Passenger Layout Carpet — Airbus A320-214',
            'drawing_no' => 'A320-25-15/10-0171 (Rev 1.0)',
            'kit_pn' => 'A320-25-0171-ASSY',
            'raw_material' => '75BWW366 (Nylon Yarn 008-BRW & 027-BRW)',
            'total_area' => '80.70 m² (807,003 cm²)',
            'effectivity' => 'PK-LAF..PK-LZH (Batik Air A320-214 & A320 Fleet)',
            'is_official_pdf' => true,
            'viewbox' => '0 0 1080 302',
            'fuselage_type' => 'narrowbody',
            'lanes' => ['G (RH Win)', 'F (RH Mid)', 'E (RH Aisle)', 'D (Aisle)', 'C (LH Aisle)', 'B (LH Mid)', 'A (LH Win)'],
            'panels' => $panels,
        ];
    }

    /**
     * Official Engineering Drawing: A330-25-23/09-0536 Rev 0.0 (Lion Air A330-900neo — PK-LEI..PK-LEV).
     *
     * @return array<string, mixed>
     */
    private static function a330CarpetLayout(): array
    {
        // Twin-aisle widebody: 11 longitudinal tracks (K/J/I RH, H RH-Aisle, G/F/E Center, D LH-Aisle, C/B/A LH)
        // SVG viewbox 0 0 1240 368
        // Y tracks: K(24,18), J(44,34), I(80,22), H Aisle(104,26), G(132,20), F(154,48), E(204,20), D Aisle(226,26), C(254,22), B(278,34), A(314,18)
        $cDoor = '#fde047';
        $cZoneA = '#38bdf8';
        $cZoneA2 = '#60a5fa';
        $cZoneB = '#34d399';
        $cZoneC = '#a78bfa';
        $cZoneD = '#f472b6';
        $cAisle = '#f59e0b';
        $cCenter = '#22d3ee';

        $panels = [
            // Door 1 Threshold (x: 74..108)
            ['code' => 'IJK1', 'pn' => 'A330-25-0536-0003', 'dim' => '148 × 68 cm', 'area' => '10,064 cm²', 'iw' => 'ABC1', 'zone' => 'Zone A • Door 1 (RH)', 'lane' => 'I/J/K', 'x' => 74, 'y' => 24, 'w' => 32, 'h' => 78, 'color' => $cDoor],
            ['code' => 'EFG1', 'pn' => 'A330-25-0536-0002', 'dim' => '145 × 73 cm', 'area' => '10,585 cm²', 'iw' => '-', 'zone' => 'Zone A • Door 1 Center', 'lane' => 'E/F/G', 'x' => 74, 'y' => 132, 'w' => 32, 'h' => 92, 'color' => $cDoor],
            ['code' => 'ABC1', 'pn' => 'A330-25-0536-0001', 'dim' => '148 × 68 cm', 'area' => '10,064 cm²', 'iw' => 'IJK1', 'zone' => 'Zone A • Door 1 (LH)', 'lane' => 'A/B/C', 'x' => 74, 'y' => 254, 'w' => 32, 'h' => 78, 'color' => $cDoor],

            // Zone A1 (Door 1 -> Mid Zone A) (x: 110..268)
            ['code' => 'K2', 'pn' => 'A330-25-0536-0054', 'dim' => '457.5 × 13 cm', 'area' => '5,947.5 cm²', 'iw' => 'A2', 'zone' => 'Zone A • FWD Cabin (RH)', 'lane' => 'K', 'x' => 110, 'y' => 24, 'w' => 158, 'h' => 18, 'color' => $cZoneA],
            ['code' => 'J2', 'pn' => 'A330-25-0536-0006', 'dim' => '915 × 196 cm (Pair)', 'area' => '44,835 cm²', 'iw' => 'B2', 'zone' => 'Zone A • FWD Cabin (RH)', 'lane' => 'J', 'x' => 110, 'y' => 44, 'w' => 158, 'h' => 34, 'color' => $cZoneA],
            ['code' => 'I2', 'pn' => 'A330-25-0536-0007', 'dim' => '915 × 61 cm (Pair)', 'area' => '13,953 cm²', 'iw' => 'C2', 'zone' => 'Zone A • FWD Cabin (RH)', 'lane' => 'I', 'x' => 110, 'y' => 80, 'w' => 158, 'h' => 22, 'color' => $cZoneA],
            ['code' => 'H1', 'pn' => 'A330-25-0536-0041', 'dim' => '508 × 56 cm', 'area' => '28,448 cm²', 'iw' => 'D1', 'zone' => 'Zone A • RH Aisle', 'lane' => 'H (RH Aisle)', 'x' => 110, 'y' => 104, 'w' => 158, 'h' => 26, 'color' => $cAisle],
            ['code' => 'G2', 'pn' => 'A330-25-0536-0008', 'dim' => '534.5 × 52 cm (Pair)', 'area' => '13,897 cm²', 'iw' => 'E2', 'zone' => 'Zone A • Center Block', 'lane' => 'G', 'x' => 110, 'y' => 132, 'w' => 158, 'h' => 20, 'color' => $cCenter],
            ['code' => 'F2', 'pn' => 'A330-25-0536-0009', 'dim' => '534.5 × 86.5 cm', 'area' => '46,234 cm²', 'iw' => '-', 'zone' => 'Zone A • Center Block', 'lane' => 'F', 'x' => 110, 'y' => 154, 'w' => 158, 'h' => 48, 'color' => $cCenter],
            ['code' => 'E2', 'pn' => 'A330-25-0536-0008', 'dim' => '534.5 × 52 cm (Pair)', 'area' => '13,897 cm²', 'iw' => 'G2', 'zone' => 'Zone A • Center Block', 'lane' => 'E', 'x' => 110, 'y' => 204, 'w' => 158, 'h' => 20, 'color' => $cCenter],
            ['code' => 'D1', 'pn' => 'A330-25-0536-0004', 'dim' => '508 × 56 cm', 'area' => '28,448 cm²', 'iw' => 'H1', 'zone' => 'Zone A • LH Aisle', 'lane' => 'D (LH Aisle)', 'x' => 110, 'y' => 226, 'w' => 158, 'h' => 26, 'color' => $cAisle],
            ['code' => 'C2', 'pn' => 'A330-25-0536-0007', 'dim' => '915 × 61 cm (Pair)', 'area' => '13,953 cm²', 'iw' => 'I2', 'zone' => 'Zone A • FWD Cabin (LH)', 'lane' => 'C', 'x' => 110, 'y' => 254, 'w' => 158, 'h' => 22, 'color' => $cZoneA],
            ['code' => 'B2', 'pn' => 'A330-25-0536-0006', 'dim' => '915 × 196 cm (Pair)', 'area' => '44,835 cm²', 'iw' => 'J2', 'zone' => 'Zone A • FWD Cabin (LH)', 'lane' => 'B', 'x' => 110, 'y' => 278, 'w' => 158, 'h' => 34, 'color' => $cZoneA],
            ['code' => 'A2', 'pn' => 'A330-25-0536-0005', 'dim' => '457.5 × 13 cm', 'area' => '5,947.5 cm²', 'iw' => 'K2', 'zone' => 'Zone A • FWD Cabin (LH)', 'lane' => 'A', 'x' => 110, 'y' => 314, 'w' => 158, 'h' => 18, 'color' => $cZoneA],

            // Zone A2 (Approaching Door 2) (x: 272..412)
            ['code' => 'K3', 'pn' => 'A330-25-0536-0011', 'dim' => '762 × 16 cm (Pair)', 'area' => '6,096 cm²', 'iw' => 'A3', 'zone' => 'Zone A • Pre-Door 2 (RH)', 'lane' => 'K', 'x' => 272, 'y' => 24, 'w' => 136, 'h' => 18, 'color' => $cZoneA2],
            ['code' => 'J3', 'pn' => 'A330-25-0536-0012', 'dim' => '762 × 194 cm (Pair)', 'area' => '36,957 cm²', 'iw' => 'B3', 'zone' => 'Zone A • Pre-Door 2 (RH)', 'lane' => 'J', 'x' => 272, 'y' => 44, 'w' => 136, 'h' => 34, 'color' => $cZoneA2],
            ['code' => 'I3', 'pn' => 'A330-25-0536-0013', 'dim' => '762 × 61 cm (Pair)', 'area' => '11,620 cm²', 'iw' => 'C3', 'zone' => 'Zone A • Pre-Door 2 (RH)', 'lane' => 'I', 'x' => 272, 'y' => 80, 'w' => 136, 'h' => 22, 'color' => $cZoneA2],
            ['code' => 'H2', 'pn' => 'A330-25-0536-0024', 'dim' => '501.5 × 72 cm (Pair)', 'area' => '18,054 cm²', 'iw' => 'D2', 'zone' => 'Zone A • RH Aisle 2', 'lane' => 'H (RH Aisle)', 'x' => 272, 'y' => 104, 'w' => 136, 'h' => 26, 'color' => $cAisle],
            ['code' => 'G3', 'pn' => 'A330-25-0536-0014', 'dim' => '762 × 26 cm (Pair)', 'area' => '9,906 cm²', 'iw' => 'E3', 'zone' => 'Zone A • Center Block 2', 'lane' => 'G', 'x' => 272, 'y' => 132, 'w' => 136, 'h' => 20, 'color' => $cCenter],
            ['code' => 'F3', 'pn' => 'A330-25-0536-0015', 'dim' => '762 × 16 cm', 'area' => '32,956 cm²', 'iw' => '-', 'zone' => 'Zone A • Center Block 2', 'lane' => 'F', 'x' => 272, 'y' => 154, 'w' => 136, 'h' => 48, 'color' => $cCenter],
            ['code' => 'E3', 'pn' => 'A330-25-0536-0014', 'dim' => '762 × 26 cm (Pair)', 'area' => '9,906 cm²', 'iw' => 'G3', 'zone' => 'Zone A • Center Block 2', 'lane' => 'E', 'x' => 272, 'y' => 204, 'w' => 136, 'h' => 20, 'color' => $cCenter],
            ['code' => 'D2', 'pn' => 'A330-25-0536-0024', 'dim' => '501.5 × 72 cm (Pair)', 'area' => '18,054 cm²', 'iw' => 'H2', 'zone' => 'Zone A • LH Aisle 2', 'lane' => 'D (LH Aisle)', 'x' => 272, 'y' => 226, 'w' => 136, 'h' => 26, 'color' => $cAisle],
            ['code' => 'C3', 'pn' => 'A330-25-0536-0013', 'dim' => '762 × 61 cm (Pair)', 'area' => '11,620 cm²', 'iw' => 'I3', 'zone' => 'Zone A • Pre-Door 2 (LH)', 'lane' => 'C', 'x' => 272, 'y' => 254, 'w' => 136, 'h' => 22, 'color' => $cZoneA2],
            ['code' => 'B3', 'pn' => 'A330-25-0536-0012', 'dim' => '762 × 194 cm (Pair)', 'area' => '36,957 cm²', 'iw' => 'J3', 'zone' => 'Zone A • Pre-Door 2 (LH)', 'lane' => 'B', 'x' => 272, 'y' => 278, 'w' => 136, 'h' => 34, 'color' => $cZoneA2],
            ['code' => 'A3', 'pn' => 'A330-25-0536-0011', 'dim' => '762 × 16 cm (Pair)', 'area' => '6,096 cm²', 'iw' => 'K3', 'zone' => 'Zone A • Pre-Door 2 (LH)', 'lane' => 'A', 'x' => 272, 'y' => 314, 'w' => 136, 'h' => 18, 'color' => $cZoneA2],

            // Door 2 Cross-Aisle & Bulkhead (x: 412..468)
            ['code' => 'J4/I5', 'pn' => 'A330-25-0536-0016', 'dim' => '109×89 / 189.5×181 cm', 'area' => '21,500 cm²', 'iw' => 'B4/C5', 'zone' => 'Door 2L/2R Threshold (RH)', 'lane' => 'I/J', 'x' => 412, 'y' => 24, 'w' => 54, 'h' => 78, 'color' => $cDoor],
            ['code' => 'EFG5/6', 'pn' => 'A330-25-0536-0028', 'dim' => '149.5×86.5 / 145×14.5 cm', 'area' => '15,034 cm²', 'iw' => '-', 'zone' => 'Door 2 Center Bulkhead', 'lane' => 'E/F/G', 'x' => 412, 'y' => 132, 'w' => 54, 'h' => 92, 'color' => $cDoor],
            ['code' => 'B4/C5', 'pn' => 'A330-25-0536-0017', 'dim' => '109×89 / 189.5×181 cm', 'area' => '21,500 cm²', 'iw' => 'J4/I5', 'zone' => 'Door 2L/2R Threshold (LH)', 'lane' => 'B/C', 'x' => 412, 'y' => 254, 'w' => 54, 'h' => 78, 'color' => $cDoor],

            // Zone B — Mid-Forward Cabin (Door 2 -> Door 3) (x: 470..692)
            ['code' => 'K7', 'pn' => 'A330-25-0536-0032', 'dim' => '1526 × 16 cm (Pair)', 'area' => '12,208 cm²', 'iw' => 'A7', 'zone' => 'Zone B • Mid Cabin (RH)', 'lane' => 'K', 'x' => 470, 'y' => 24, 'w' => 222, 'h' => 18, 'color' => $cZoneB],
            ['code' => 'J7', 'pn' => 'A330-25-0536-0033', 'dim' => '1526 × 195 cm (Pair)', 'area' => '74,392 cm²', 'iw' => 'B7', 'zone' => 'Zone B • Mid Cabin (RH)', 'lane' => 'J', 'x' => 470, 'y' => 44, 'w' => 222, 'h' => 34, 'color' => $cZoneB],
            ['code' => 'I7', 'pn' => 'A330-25-0536-0034', 'dim' => '1526 × 61 cm (Pair)', 'area' => '23,271 cm²', 'iw' => 'C7', 'zone' => 'Zone B • Mid Cabin (RH)', 'lane' => 'I', 'x' => 470, 'y' => 80, 'w' => 222, 'h' => 22, 'color' => $cZoneB],
            ['code' => 'H3', 'pn' => 'A330-25-0536-0035', 'dim' => '1509 × 72 cm (Pair)', 'area' => '54,324 cm²', 'iw' => 'D3', 'zone' => 'Zone B • RH Aisle', 'lane' => 'H (RH Aisle)', 'x' => 470, 'y' => 104, 'w' => 222, 'h' => 26, 'color' => $cAisle],
            ['code' => 'G6', 'pn' => 'A330-25-0536-0036', 'dim' => '1526 × 52 cm (Pair)', 'area' => '19,838 cm²', 'iw' => 'E6', 'zone' => 'Zone B • Center Block', 'lane' => 'G', 'x' => 470, 'y' => 132, 'w' => 222, 'h' => 20, 'color' => $cCenter],
            ['code' => 'F6', 'pn' => 'A330-25-0536-0037', 'dim' => '763 × 86.5 cm', 'area' => '65,999 cm²', 'iw' => '-', 'zone' => 'Zone B • Center Block', 'lane' => 'F', 'x' => 470, 'y' => 154, 'w' => 222, 'h' => 48, 'color' => $cCenter],
            ['code' => 'E6', 'pn' => 'A330-25-0536-0036', 'dim' => '1526 × 52 cm (Pair)', 'area' => '19,838 cm²', 'iw' => 'G6', 'zone' => 'Zone B • Center Block', 'lane' => 'E', 'x' => 470, 'y' => 204, 'w' => 222, 'h' => 20, 'color' => $cCenter],
            ['code' => 'D3', 'pn' => 'A330-25-0536-0035', 'dim' => '1509 × 72 cm (Pair)', 'area' => '54,324 cm²', 'iw' => 'H3', 'zone' => 'Zone B • LH Aisle', 'lane' => 'D (LH Aisle)', 'x' => 470, 'y' => 226, 'w' => 222, 'h' => 26, 'color' => $cAisle],
            ['code' => 'C7', 'pn' => 'A330-25-0536-0034', 'dim' => '1526 × 61 cm (Pair)', 'area' => '23,271 cm²', 'iw' => 'I7', 'zone' => 'Zone B • Mid Cabin (LH)', 'lane' => 'C', 'x' => 470, 'y' => 254, 'w' => 222, 'h' => 22, 'color' => $cZoneB],
            ['code' => 'B7', 'pn' => 'A330-25-0536-0033', 'dim' => '1526 × 195 cm (Pair)', 'area' => '74,392 cm²', 'iw' => 'J7', 'zone' => 'Zone B • Mid Cabin (LH)', 'lane' => 'B', 'x' => 470, 'y' => 278, 'w' => 222, 'h' => 34, 'color' => $cZoneB],
            ['code' => 'A7', 'pn' => 'A330-25-0536-0032', 'dim' => '1526 × 16 cm (Pair)', 'area' => '12,208 cm²', 'iw' => 'K7', 'zone' => 'Zone B • Mid Cabin (LH)', 'lane' => 'A', 'x' => 470, 'y' => 314, 'w' => 222, 'h' => 18, 'color' => $cZoneB],

            // Zone C — Mid-Aft Cabin (Door 3 -> Door 4) (x: 696..918)
            ['code' => 'K8/L8', 'pn' => 'A330-25-0536-0039', 'dim' => '1373 × 21 cm (Pair)', 'area' => '14,416 cm²', 'iw' => 'A8', 'zone' => 'Zone C • Mid-Aft (RH)', 'lane' => 'K/L', 'x' => 696, 'y' => 24, 'w' => 220, 'h' => 18, 'color' => $cZoneC],
            ['code' => 'J8', 'pn' => 'A330-25-0536-0039', 'dim' => '1373 × 195 cm (Pair)', 'area' => '66,933 cm²', 'iw' => 'B8', 'zone' => 'Zone C • Mid-Aft (RH)', 'lane' => 'J', 'x' => 696, 'y' => 44, 'w' => 220, 'h' => 34, 'color' => $cZoneC],
            ['code' => 'I8', 'pn' => 'A330-25-0536-0040', 'dim' => '687 × 53 cm (Pair)', 'area' => '18,205 cm²', 'iw' => 'C8', 'zone' => 'Zone C • Mid-Aft (RH)', 'lane' => 'I', 'x' => 696, 'y' => 80, 'w' => 220, 'h' => 22, 'color' => $cZoneC],
            ['code' => 'H4', 'pn' => 'A330-25-0536-0069', 'dim' => '1516 × 73 cm (Pair)', 'area' => '55,334 cm²', 'iw' => 'D4', 'zone' => 'Zone C • RH Aisle', 'lane' => 'H (RH Aisle)', 'x' => 696, 'y' => 104, 'w' => 220, 'h' => 26, 'color' => $cAisle],
            ['code' => 'G7', 'pn' => 'A330-25-0536-0042', 'dim' => '763 × 61 cm (Pair)', 'area' => '23,271 cm²', 'iw' => 'E7', 'zone' => 'Zone C • Center Block', 'lane' => 'G', 'x' => 696, 'y' => 132, 'w' => 220, 'h' => 20, 'color' => $cCenter],
            ['code' => 'F7', 'pn' => 'A330-25-0536-0043', 'dim' => '763 × 97.5 cm', 'area' => '74,392 cm²', 'iw' => '-', 'zone' => 'Zone C • Center Block', 'lane' => 'F', 'x' => 696, 'y' => 154, 'w' => 220, 'h' => 48, 'color' => $cCenter],
            ['code' => 'E7', 'pn' => 'A330-25-0536-0042', 'dim' => '763 × 61 cm (Pair)', 'area' => '23,271 cm²', 'iw' => 'G7', 'zone' => 'Zone C • Center Block', 'lane' => 'E', 'x' => 696, 'y' => 204, 'w' => 220, 'h' => 20, 'color' => $cCenter],
            ['code' => 'D4', 'pn' => 'A330-25-0536-0069', 'dim' => '1516 × 73 cm (Pair)', 'area' => '55,334 cm²', 'iw' => 'H4', 'zone' => 'Zone C • LH Aisle', 'lane' => 'D (LH Aisle)', 'x' => 696, 'y' => 226, 'w' => 220, 'h' => 26, 'color' => $cAisle],
            ['code' => 'C8', 'pn' => 'A330-25-0536-0040', 'dim' => '687 × 53 cm (Pair)', 'area' => '18,205 cm²', 'iw' => 'I8', 'zone' => 'Zone C • Mid-Aft (LH)', 'lane' => 'C', 'x' => 696, 'y' => 254, 'w' => 220, 'h' => 22, 'color' => $cZoneC],
            ['code' => 'B8', 'pn' => 'A330-25-0536-0039', 'dim' => '1373 × 195 cm (Pair)', 'area' => '66,933 cm²', 'iw' => 'J8', 'zone' => 'Zone C • Mid-Aft (LH)', 'lane' => 'B', 'x' => 696, 'y' => 278, 'w' => 220, 'h' => 34, 'color' => $cZoneC],
            ['code' => 'A8', 'pn' => 'A330-25-0536-0039', 'dim' => '1373 × 21 cm (Pair)', 'area' => '14,416 cm²', 'iw' => 'K8/L8', 'zone' => 'Zone C • Mid-Aft (LH)', 'lane' => 'A', 'x' => 696, 'y' => 314, 'w' => 220, 'h' => 18, 'color' => $cZoneC],

            // Door 3/4 Transition (x: 920..972)
            ['code' => 'J10/H5', 'pn' => 'A330-25-0536-0052', 'dim' => '154.5×108 / 262×79 cm', 'area' => '20,698 cm²', 'iw' => 'B10/D5', 'zone' => 'Door 3/4 Cross-Aisle (RH)', 'lane' => 'H/I/J', 'x' => 920, 'y' => 24, 'w' => 50, 'h' => 106, 'color' => $cDoor],
            ['code' => 'EFG8/9', 'pn' => 'A330-25-0536-0050', 'dim' => '150.5×68.5 / 145.5×14 cm', 'area' => '12,346 cm²', 'iw' => '-', 'zone' => 'Door 3/4 Center Threshold', 'lane' => 'E/F/G', 'x' => 920, 'y' => 132, 'w' => 50, 'h' => 92, 'color' => $cDoor],
            ['code' => 'B10/D5', 'pn' => 'A330-25-0536-0051', 'dim' => '154.5×108 / 262×79 cm', 'area' => '20,698 cm²', 'iw' => 'J10/H5', 'zone' => 'Door 3/4 Cross-Aisle (LH)', 'lane' => 'B/C/D', 'x' => 920, 'y' => 226, 'w' => 50, 'h' => 106, 'color' => $cDoor],

            // Zone D — AFT Taper Cabin (x: 974..1168)
            ['code' => 'K12', 'pn' => 'A330-25-0536-0074', 'dim' => '763 × 28 cm', 'area' => '21,364 cm²', 'iw' => 'A12', 'zone' => 'Zone D • AFT Cabin (RH)', 'lane' => 'K', 'x' => 974, 'y' => 28, 'w' => 142, 'h' => 16, 'color' => $cZoneD],
            ['code' => 'J12', 'pn' => 'A330-25-0536-0073', 'dim' => '763 × 97.5 cm', 'area' => '74,392 cm²', 'iw' => 'B12', 'zone' => 'Zone D • AFT Cabin (RH)', 'lane' => 'J', 'x' => 974, 'y' => 46, 'w' => 142, 'h' => 32, 'color' => $cZoneD],
            ['code' => 'I12', 'pn' => 'A330-25-0536-0057', 'dim' => '1184 × 61 cm (Pair)', 'area' => '36,112 cm²', 'iw' => 'C12', 'zone' => 'Zone D • AFT Cabin (RH)', 'lane' => 'I', 'x' => 974, 'y' => 80, 'w' => 142, 'h' => 22, 'color' => $cZoneD],
            ['code' => 'H6/H7', 'pn' => 'A330-25-0536-0065', 'dim' => '606×33 / 608×80 cm', 'area' => '48,640 cm²', 'iw' => 'D6/D7', 'zone' => 'Zone D • AFT RH Aisle', 'lane' => 'H (RH Aisle)', 'x' => 974, 'y' => 104, 'w' => 186, 'h' => 26, 'color' => $cAisle],
            ['code' => 'G10/G11', 'pn' => 'A330-25-0536-0063', 'dim' => '885 × 75 cm (Pair)', 'area' => '33,187 cm²', 'iw' => 'E10/E11', 'zone' => 'Zone D • AFT Center', 'lane' => 'G', 'x' => 974, 'y' => 132, 'w' => 168, 'h' => 20, 'color' => $cCenter],
            ['code' => 'F10/F11', 'pn' => 'A330-25-0536-0071', 'dim' => '610×86.5 / 607.5×86.5 cm', 'area' => '52,765 cm²', 'iw' => '-', 'zone' => 'Zone D • AFT Center', 'lane' => 'F', 'x' => 974, 'y' => 154, 'w' => 168, 'h' => 48, 'color' => $cCenter],
            ['code' => 'E10/E11', 'pn' => 'A330-25-0536-0063', 'dim' => '885 × 75 cm (Pair)', 'area' => '33,187 cm²', 'iw' => 'G10/G11', 'zone' => 'Zone D • AFT Center', 'lane' => 'E', 'x' => 974, 'y' => 204, 'w' => 168, 'h' => 20, 'color' => $cCenter],
            ['code' => 'D6/D7', 'pn' => 'A330-25-0536-0062', 'dim' => '606×33 / 608×80 cm', 'area' => '48,640 cm²', 'iw' => 'H6/H7', 'zone' => 'Zone D • AFT LH Aisle', 'lane' => 'D (LH Aisle)', 'x' => 974, 'y' => 226, 'w' => 186, 'h' => 26, 'color' => $cAisle],
            ['code' => 'C12', 'pn' => 'A330-25-0536-0057', 'dim' => '1184 × 61 cm (Pair)', 'area' => '36,112 cm²', 'iw' => 'I12', 'zone' => 'Zone D • AFT Cabin (LH)', 'lane' => 'C', 'x' => 974, 'y' => 254, 'w' => 142, 'h' => 22, 'color' => $cZoneD],
            ['code' => 'B12', 'pn' => 'A330-25-0536-0072', 'dim' => '763 × 97.5 cm', 'area' => '74,392 cm²', 'iw' => 'J12', 'zone' => 'Zone D • AFT Cabin (LH)', 'lane' => 'B', 'x' => 974, 'y' => 278, 'w' => 142, 'h' => 32, 'color' => $cZoneD],
            ['code' => 'A12', 'pn' => 'A330-25-0536-0055', 'dim' => '763 × 28 cm', 'area' => '21,364 cm²', 'iw' => 'K12', 'zone' => 'Zone D • AFT Cabin (LH)', 'lane' => 'A', 'x' => 974, 'y' => 312, 'w' => 142, 'h' => 16, 'color' => $cZoneD],
            ['code' => 'J13/J14', 'pn' => 'A330-25-0536-0066', 'dim' => '313.5×94 / 103.5×41 cm', 'area' => '29,469 cm²', 'iw' => 'B13/B14', 'zone' => 'Zone D • AFT Taper (RH)', 'lane' => 'J', 'x' => 1120, 'y' => 46, 'w' => 44, 'h' => 56, 'color' => $cZoneD],
            ['code' => 'B13/B14', 'pn' => 'A330-25-0536-0061', 'dim' => '313.5×94 / 103.5×41 cm', 'area' => '29,469 cm²', 'iw' => 'J13/J14', 'zone' => 'Zone D • AFT Taper (LH)', 'lane' => 'B', 'x' => 1120, 'y' => 254, 'w' => 44, 'h' => 56, 'color' => $cZoneD],
        ];

        return [
            'family' => 'A330',
            'title' => 'Aircraft Layout Carpet — Airbus A330-900neo / A330-300 (Twin-Aisle)',
            'drawing_no' => 'A330-25-23/09-0536 (Rev 0.0 • 76 Line Items)',
            'kit_pn' => 'A330-25-0536-KIT',
            'raw_material' => '3BWW930 (236 SQM • Thread 027-BLUE & 008-BLUE)',
            'total_area' => '236.0 m² (Twin-Aisle Zones A–D)',
            'effectivity' => 'PK-LEI, PK-LEJ, PK-LEQ, PK-LER, PK-LES, PK-LET, PK-LEU, PK-LEV',
            'is_official_pdf' => true,
            'viewbox' => '0 0 1230 356',
            'fuselage_type' => 'widebody',
            'lanes' => ['K/J/I (RH)', 'H (RH Aisle)', 'G/F/E (Center)', 'D (LH Aisle)', 'C/B/A (LH)'],
            'panels' => $panels,
        ];
    }

    /**
     * Standard Narrowbody Carpet Layout for Boeing 737-800NG / 737-900ER / MAX 9.
     *
     * @return array<string, mixed>
     */
    private static function b737CarpetLayout(string $family, string $label, bool $hasMidExit): array
    {
        $cEntry = '#fde047';
        $cFwd = '#38bdf8';
        $cOverwing = '#22c55e';
        $cMid = '#a78bfa';
        $cAft = '#f472b6';
        $cAisle = '#f59e0b';

        $panels = [
            // FWD Entry
            ['code' => 'FWD-RH', 'pn' => "{$family}-25-CARPET-FWD-RH", 'dim' => '145 × 70 cm', 'area' => '10,150 cm²', 'iw' => '-', 'zone' => 'FWD Entry / Galley G1', 'lane' => 'DEF (RH)', 'x' => 92, 'y' => 28, 'w' => 48, 'h' => 104, 'color' => $cEntry],
            ['code' => 'FWD-AISLE', 'pn' => "{$family}-25-CARPET-D0", 'dim' => '110 × 50 cm', 'area' => '5,500 cm²', 'iw' => '-', 'zone' => 'FWD Entry Aisle', 'lane' => 'Aisle', 'x' => 92, 'y' => 135, 'w' => 48, 'h' => 30, 'color' => $cEntry],
            ['code' => 'FWD-LH', 'pn' => "{$family}-25-CARPET-FWD-LH", 'dim' => '145 × 70 cm', 'area' => '10,150 cm²', 'iw' => '-', 'zone' => 'FWD Entry / Door 1L', 'lane' => 'ABC (LH)', 'x' => 92, 'y' => 168, 'w' => 48, 'h' => 104, 'color' => $cEntry],

            // Zone A (FWD Cabin)
            ['code' => 'ZA-RH', 'pn' => "{$family}-25-CARPET-ZA-RH", 'dim' => '740 × 145 cm', 'area' => '107,300 cm²', 'iw' => 'ZA-LH', 'zone' => 'Zone A • FWD Under-Seat (RH)', 'lane' => 'DEF (RH)', 'x' => 144, 'y' => 28, 'w' => 270, 'h' => 104, 'color' => $cFwd],
            ['code' => 'AISLE-1', 'pn' => "{$family}-25-CARPET-D1", 'dim' => '740 × 46 cm', 'area' => '34,040 cm²', 'iw' => '-', 'zone' => 'Zone A • FWD Aisle Runner', 'lane' => 'Aisle', 'x' => 144, 'y' => 135, 'w' => 270, 'h' => 30, 'color' => $cAisle],
            ['code' => 'ZA-LH', 'pn' => "{$family}-25-CARPET-ZA-LH", 'dim' => '740 × 145 cm', 'area' => '107,300 cm²', 'iw' => 'ZA-RH', 'zone' => 'Zone A • FWD Under-Seat (LH)', 'lane' => 'ABC (LH)', 'x' => 144, 'y' => 168, 'w' => 270, 'h' => 104, 'color' => $cFwd],

            // Overwing Exit
            ['code' => 'OW-RH', 'pn' => "{$family}-25-CARPET-OW-RH", 'dim' => '155 × 145 cm', 'area' => '22,475 cm²', 'iw' => 'OW-LH', 'zone' => 'Overwing Exit Row 16–17 (RH)', 'lane' => 'DEF (RH)', 'x' => 418, 'y' => 28, 'w' => 62, 'h' => 104, 'color' => $cOverwing],
            ['code' => 'AISLE-OW', 'pn' => "{$family}-25-CARPET-D2", 'dim' => '155 × 46 cm', 'area' => '7,130 cm²', 'iw' => '-', 'zone' => 'Overwing Exit Aisle', 'lane' => 'Aisle', 'x' => 418, 'y' => 135, 'w' => 62, 'h' => 30, 'color' => $cOverwing],
            ['code' => 'OW-LH', 'pn' => "{$family}-25-CARPET-OW-LH", 'dim' => '155 × 145 cm', 'area' => '22,475 cm²', 'iw' => 'OW-RH', 'zone' => 'Overwing Exit Row 16–17 (LH)', 'lane' => 'ABC (LH)', 'x' => 418, 'y' => 168, 'w' => 62, 'h' => 104, 'color' => $cOverwing],

            // Zone B (MID Cabin)
            ['code' => 'ZB-RH', 'pn' => "{$family}-25-CARPET-ZB-RH", 'dim' => '640 × 145 cm', 'area' => '92,800 cm²', 'iw' => 'ZB-LH', 'zone' => 'Zone B • MID Under-Seat (RH)', 'lane' => 'DEF (RH)', 'x' => 484, 'y' => 28, 'w' => $hasMidExit ? 200 : 230, 'h' => 104, 'color' => $cMid],
            ['code' => 'AISLE-2', 'pn' => "{$family}-25-CARPET-D3", 'dim' => '640 × 46 cm', 'area' => '29,440 cm²', 'iw' => '-', 'zone' => 'Zone B • MID Aisle Runner', 'lane' => 'Aisle', 'x' => 484, 'y' => 135, 'w' => $hasMidExit ? 200 : 230, 'h' => 30, 'color' => $cAisle],
            ['code' => 'ZB-LH', 'pn' => "{$family}-25-CARPET-ZB-LH", 'dim' => '640 × 145 cm', 'area' => '92,800 cm²', 'iw' => 'ZB-RH', 'zone' => 'Zone B • MID Under-Seat (LH)', 'lane' => 'ABC (LH)', 'x' => 484, 'y' => 168, 'w' => $hasMidExit ? 200 : 230, 'h' => 104, 'color' => $cMid],
        ];

        $aftStartX = 718;
        if ($hasMidExit) {
            // Mid-Cabin Type II Exit Threshold (B737-900ER / MAX 9 Row 27/28)
            $panels[] = ['code' => 'MID-EXIT', 'pn' => 'B739-25-CARPET-EXIT3', 'dim' => '135 × 336 cm', 'area' => '45,360 cm²', 'iw' => '-', 'zone' => 'Mid-Exit Type II (Row 27/28)', 'lane' => 'Full Width', 'x' => 688, 'y' => 28, 'w' => 42, 'h' => 244, 'color' => $cOverwing];
            $aftStartX = 734;
        }

        $aftW = 918 - $aftStartX;
        $panels[] = ['code' => 'ZC-RH', 'pn' => "{$family}-25-CARPET-ZC-RH", 'dim' => '680 × 145 cm', 'area' => '98,600 cm²', 'iw' => 'ZC-LH', 'zone' => 'Zone C • AFT Under-Seat (RH)', 'lane' => 'DEF (RH)', 'x' => $aftStartX, 'y' => 28, 'w' => $aftW, 'h' => 104, 'color' => $cAft];
        $panels[] = ['code' => 'AISLE-3', 'pn' => "{$family}-25-CARPET-D4", 'dim' => '680 × 46 cm', 'area' => '31,280 cm²', 'iw' => '-', 'zone' => 'Zone C • AFT Aisle Runner', 'lane' => 'Aisle', 'x' => $aftStartX, 'y' => 135, 'w' => $aftW, 'h' => 30, 'color' => $cAisle];
        $panels[] = ['code' => 'ZC-LH', 'pn' => "{$family}-25-CARPET-ZC-LH", 'dim' => '680 × 145 cm', 'area' => '98,600 cm²', 'iw' => 'ZC-RH', 'zone' => 'Zone C • AFT Under-Seat (LH)', 'lane' => 'ABC (LH)', 'x' => $aftStartX, 'y' => 168, 'w' => $aftW, 'h' => 104, 'color' => $cAft];

        // AFT Lavatory & Galley Threshold
        $panels[] = ['code' => 'AFT-MAT', 'pn' => "{$family}-25-CARPET-AFT", 'dim' => '80 × 280 cm', 'area' => '22,400 cm²', 'iw' => '-', 'zone' => 'AFT Lavatory & Galley Threshold', 'lane' => 'Full Width', 'x' => 922, 'y' => 28, 'w' => 34, 'h' => 244, 'color' => $cEntry];

        return [
            'family' => $family,
            'title' => "Aircraft Cabin Layout Carpet — {$label}",
            'drawing_no' => $hasMidExit ? 'Standard B737-900ER / MAX 9 Carpet Zones' : 'Standard B737-800NG / MAX 8 Carpet Zones',
            'kit_pn' => "{$family}-25-CARPET-KIT",
            'raw_material' => 'Aviation Wool/Nylon Cut-Pile (FAR 25.853 Compliant)',
            'total_area' => $hasMidExit ? '86.4 m²' : '76.8 m²',
            'effectivity' => "All {$label} Fleet",
            'is_official_pdf' => false,
            'viewbox' => '0 0 1080 302',
            'fuselage_type' => 'narrowbody',
            'lanes' => ['DEF (RH)', 'Aisle Runner', 'ABC (LH)'],
            'panels' => $panels,
        ];
    }

    /**
     * Standard Regional Turboprop Carpet Layout for ATR 72-500 / 72-600.
     *
     * @return array<string, mixed>
     */
    private static function atr72CarpetLayout(): array
    {
        $panels = [
            ['code' => 'ATR-ZA-RH', 'pn' => 'ATR72-25-CARPET-ZA-RH', 'dim' => '420 × 95 cm', 'area' => '39,900 cm²', 'iw' => 'ATR-ZA-LH', 'zone' => 'Zone A • Row 1–6 (RH)', 'lane' => 'DF (RH)', 'x' => 136, 'y' => 42, 'w' => 248, 'h' => 86, 'color' => '#38bdf8'],
            ['code' => 'ATR-AISLE-1', 'pn' => 'ATR72-25-CARPET-D1', 'dim' => '420 × 44 cm', 'area' => '18,480 cm²', 'iw' => '-', 'zone' => 'Zone A • Aisle Runner', 'lane' => 'Aisle', 'x' => 136, 'y' => 132, 'w' => 248, 'h' => 34, 'color' => '#f59e0b'],
            ['code' => 'ATR-ZA-LH', 'pn' => 'ATR72-25-CARPET-ZA-LH', 'dim' => '420 × 95 cm', 'area' => '39,900 cm²', 'iw' => 'ATR-ZA-RH', 'zone' => 'Zone A • Row 1–6 (LH)', 'lane' => 'AC (LH)', 'x' => 136, 'y' => 170, 'w' => 248, 'h' => 86, 'color' => '#38bdf8'],

            ['code' => 'ATR-ZB-RH', 'pn' => 'ATR72-25-CARPET-ZB-RH', 'dim' => '420 × 95 cm', 'area' => '39,900 cm²', 'iw' => 'ATR-ZB-LH', 'zone' => 'Zone B • Wing Row 7–12 (RH)', 'lane' => 'DF (RH)', 'x' => 388, 'y' => 42, 'w' => 248, 'h' => 86, 'color' => '#a78bfa'],
            ['code' => 'ATR-AISLE-2', 'pn' => 'ATR72-25-CARPET-D2', 'dim' => '420 × 44 cm', 'area' => '18,480 cm²', 'iw' => '-', 'zone' => 'Zone B • Wing Aisle Runner', 'lane' => 'Aisle', 'x' => 388, 'y' => 132, 'w' => 248, 'h' => 34, 'color' => '#f59e0b'],
            ['code' => 'ATR-ZB-LH', 'pn' => 'ATR72-25-CARPET-ZB-LH', 'dim' => '420 × 95 cm', 'area' => '39,900 cm²', 'iw' => 'ATR-ZB-RH', 'zone' => 'Zone B • Wing Row 7–12 (LH)', 'lane' => 'AC (LH)', 'x' => 388, 'y' => 170, 'w' => 248, 'h' => 86, 'color' => '#a78bfa'],

            ['code' => 'ATR-ZC-RH', 'pn' => 'ATR72-25-CARPET-ZC-RH', 'dim' => '420 × 95 cm', 'area' => '39,900 cm²', 'iw' => 'ATR-ZC-LH', 'zone' => 'Zone C • AFT Row 14–19 (RH)', 'lane' => 'DF (RH)', 'x' => 640, 'y' => 42, 'w' => 248, 'h' => 86, 'color' => '#34d399'],
            ['code' => 'ATR-AISLE-3', 'pn' => 'ATR72-25-CARPET-D3', 'dim' => '420 × 44 cm', 'area' => '18,480 cm²', 'iw' => '-', 'zone' => 'Zone C • AFT Aisle Runner', 'lane' => 'Aisle', 'x' => 640, 'y' => 132, 'w' => 248, 'h' => 34, 'color' => '#f59e0b'],
            ['code' => 'ATR-ZC-LH', 'pn' => 'ATR72-25-CARPET-ZC-LH', 'dim' => '420 × 95 cm', 'area' => '39,900 cm²', 'iw' => 'ATR-ZC-RH', 'zone' => 'Zone C • AFT Row 14–19 (LH)', 'lane' => 'AC (LH)', 'x' => 640, 'y' => 170, 'w' => 248, 'h' => 86, 'color' => '#34d399'],

            ['code' => 'ATR-AFT-ENTRY', 'pn' => 'ATR72-25-CARPET-ENTRY', 'dim' => '115 × 214 cm', 'area' => '24,610 cm²', 'iw' => '-', 'zone' => 'AFT Main Boarding Door & Galley', 'lane' => 'Full Width', 'x' => 892, 'y' => 42, 'w' => 56, 'h' => 214, 'color' => '#fde047'],
        ];

        return [
            'family' => 'ATR72',
            'title' => 'Aircraft Cabin Layout Carpet — ATR 72-500 / 72-600',
            'drawing_no' => 'Standard ATR 72-500/600 Carpet Zones (2-2 Cabin)',
            'kit_pn' => 'ATR72-25-CARPET-KIT',
            'raw_material' => 'Aviation Cut-Pile Carpet (FAR 25.853)',
            'total_area' => '31.9 m²',
            'effectivity' => 'All Wings Air ATR 72-500 / 72-600 Fleet',
            'is_official_pdf' => false,
            'viewbox' => '0 0 1080 302',
            'fuselage_type' => 'turboprop',
            'lanes' => ['DF (RH)', 'Aisle Runner', 'AC (LH)'],
            'panels' => $panels,
        ];
    }
}
