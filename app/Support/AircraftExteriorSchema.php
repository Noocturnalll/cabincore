<?php

namespace App\Support;

use App\Models\PpoSchedule;

/**
 * Canonical aircraft exterior taxonomy and parser for Aircraft History (R11).
 * Covers Landing Gear, Fuselage, Empennage, Wings, and Powerplant sub-areas,
 * mapping both PPO schedules and free-text painting/exterior findings.
 */
class AircraftExteriorSchema
{
    /**
     * @return array<string, array{label: string, code: string, areas: array<string, array{label: string, short: string}>}>
     */
    public static function groups(): array
    {
        return [
            'fuselage' => [
                'label' => 'Fuselage',
                'code' => 'ATA 53',
                'areas' => [
                    'radome' => ['label' => 'Nose / Radome', 'short' => 'Radome'],
                    'fwd_fuselage' => ['label' => 'Forward Fuselage & Crown', 'short' => 'FWD Fuselage'],
                    'mid_fuselage' => ['label' => 'Mid Fuselage & Livery', 'short' => 'Mid Fuselage'],
                    'aft_fuselage' => ['label' => 'Aft Fuselage', 'short' => 'AFT Fuselage'],
                    'belly' => ['label' => 'Belly / Belly Fairing', 'short' => 'Belly Fairing'],
                    'pax_doors' => ['label' => 'Passenger / Service Door Surround', 'short' => 'Pax Doors'],
                    'cargo_doors' => ['label' => 'Cargo Door Surround', 'short' => 'Cargo Doors'],
                ],
            ],
            'wings' => [
                'label' => 'Wings',
                'code' => 'ATA 57',
                'areas' => [
                    'upper_wing' => ['label' => 'Upper Wing Surface', 'short' => 'Upper Wing'],
                    'lower_wing' => ['label' => 'Lower Wing Surface', 'short' => 'Lower Wing'],
                    'leading_edge' => ['label' => 'Leading Edge & Slats', 'short' => 'Leading Edge'],
                    'trailing_edge' => ['label' => 'Trailing Edge', 'short' => 'Trailing Edge'],
                    'winglet' => ['label' => 'Wingtip / Winglet / Sharklet', 'short' => 'Winglet'],
                    'flaps' => ['label' => 'Flaps & Flap Track Fairings', 'short' => 'Flaps'],
                    'aileron' => ['label' => 'Aileron & Spoilers', 'short' => 'Aileron / Spoiler'],
                ],
            ],
            'powerplant' => [
                'label' => 'Powerplant',
                'code' => 'ATA 71-78',
                'areas' => [
                    'inlet' => ['label' => 'Engine Inlet / Lip Skin', 'short' => 'Inlet'],
                    'cowling' => ['label' => 'Engine Cowling (Fan / Core)', 'short' => 'Cowling'],
                    'nacelle' => ['label' => 'Nacelle & Thrust Reverser', 'short' => 'Nacelle'],
                    'exhaust' => ['label' => 'Exhaust Nozzle', 'short' => 'Exhaust'],
                    'pylon' => ['label' => 'Engine Pylon / Strut', 'short' => 'Pylon'],
                ],
            ],
            'empennage' => [
                'label' => 'Empennage',
                'code' => 'ATA 55',
                'areas' => [
                    'tail_cone' => ['label' => 'Tail Cone & APU Exhaust', 'short' => 'Tail Cone'],
                    'vertical_stabilizer' => ['label' => 'Vertical Stabilizer / Fin', 'short' => 'Vertical Stab'],
                    'rudder' => ['label' => 'Rudder', 'short' => 'Rudder'],
                    'horizontal_stabilizer' => ['label' => 'Horizontal Stabilizer', 'short' => 'Horizontal Stab'],
                    'elevator' => ['label' => 'Elevator', 'short' => 'Elevator'],
                ],
            ],
            'landing_gear' => [
                'label' => 'Landing Gear',
                'code' => 'ATA 32',
                'areas' => [
                    'nlg' => ['label' => 'Nose Landing Gear (NLG)', 'short' => 'NLG'],
                    'mlg_lh' => ['label' => 'Main Landing Gear LH', 'short' => 'MLG LH'],
                    'mlg_rh' => ['label' => 'Main Landing Gear RH', 'short' => 'MLG RH'],
                    'gear_doors' => ['label' => 'Landing Gear Doors & Struts', 'short' => 'Gear Doors'],
                ],
            ],
        ];
    }

    /**
     * Parse exterior group, sub-area, and painting flag from an aircraft timeline record.
     *
     * @return array{
     *     group: ?string,
     *     group_label: ?string,
     *     area: ?string,
     *     area_label: ?string,
     *     is_painting: bool
     * }
     */
    public static function parse(
        ?string $description,
        ?string $category = null,
        ?string $componentArea = null,
        ?string $module = null,
        ?string $nsrdiCategory = null,
    ): array {
        $mod = strtoupper(trim((string) $module));
        $cat = strtoupper(trim((string) $category));
        $nsrdiCat = strtoupper(trim((string) $nsrdiCategory));
        $comp = trim((string) $componentArea);
        $haystack = strtoupper(trim(($comp !== '' ? $comp.' ' : '').($description ?? '').' '.$cat));

        $isPainting = $mod === 'PPO'
            || $nsrdiCat === 'PAINTING'
            || str_contains($cat, 'PAINT')
            || str_contains($cat, 'PPO')
            || (bool) preg_match('/\b(PAINT|PAINTING|REPAINT|PPO|PEEL OFF|PEELING|TOUCH[\s-]?UP|LIVERY|PENGECATAN|CAT MENGELUPAS|COATING|PRIMER|TOPCOAT)\b/', $haystack);

        // 1. Direct PpoSchedule::component_area mapping
        if ($comp !== '') {
            $mapped = match ($comp) {
                PpoSchedule::AREA_RADOME => ['fuselage', 'radome'],
                PpoSchedule::AREA_ENGINE_COWLING => ['powerplant', 'cowling'],
                PpoSchedule::AREA_WING_TIP => ['wings', 'winglet'],
                PpoSchedule::AREA_LEADING_EDGE => ['wings', 'leading_edge'],
                PpoSchedule::AREA_PAX_DOOR => ['fuselage', 'pax_doors'],
                PpoSchedule::AREA_CARGO_DOOR => ['fuselage', 'cargo_doors'],
                PpoSchedule::AREA_VERTICAL_STABILIZER => ['empennage', 'vertical_stabilizer'],
                PpoSchedule::AREA_FUSELAGE_BELLY => ['fuselage', 'belly'],
                default => null,
            };

            if ($mapped !== null) {
                return self::buildResult($mapped[0], $mapped[1], $isPainting);
            }
        }

        // 2. Keyword pattern matching across all 5 exterior groups (ordered most-specific first)
        $patterns = [
            // Landing Gear
            ['landing_gear', 'nlg', '/\b(NLG|NOSE\s+LANDING\s+GEAR|NOSE\s+GEAR)\b/'],
            ['landing_gear', 'mlg_lh', '/\b(LH\s+MLG|MLG\s+LH|LEFT\s+MAIN\s+LANDING\s+GEAR|MAIN\s+GEAR\s+LH)\b/'],
            ['landing_gear', 'mlg_rh', '/\b(RH\s+MLG|MLG\s+RH|RIGHT\s+MAIN\s+LANDING\s+GEAR|MAIN\s+GEAR\s+RH)\b/'],
            ['landing_gear', 'gear_doors', '/\b(LANDING\s+GEAR|MLG|GEAR\s+DOOR|WHEEL\s+WELL|OLEO\s+STRUT|SHOCK\s+STRUT|MAIN\s+GEAR)\b/'],

            // Powerplant
            ['powerplant', 'inlet', '/\b(INLET|INTAKE\s+COWL|LIP\s+SKIN|AIR\s+INTAKE)\b/'],
            ['powerplant', 'cowling', '/\b(COWLING|COWL|FAN\s+COWL|CORE\s+COWL|ENGINE\s+COVER)\b/'],
            ['powerplant', 'nacelle', '/\b(NACELLE|THRUST\s+REVERSER|T\/R\s+COWL|TRANSLATING\s+SLEEVE)\b/'],
            ['powerplant', 'exhaust', '/\b(EXHAUST|TAILPIPE|EXHAUST\s+NOZZLE|ENGINE\s+NOZZLE)\b/'],
            ['powerplant', 'pylon', '/\b(PYLON|ENGINE\s+STRUT|POWERPLANT|ENGINE\s+#?[12]|ENG\s+#?[12])\b/'],

            // Empennage
            ['empennage', 'tail_cone', '/\b(TAIL\s+CONE|TAILCONE|APU\s+EXHAUST|APU\s+COWL|APU\s+DOOR)\b/'],
            ['empennage', 'rudder', '/\b(RUDDER)\b/'],
            ['empennage', 'vertical_stabilizer', '/\b(VERTICAL\s+STABILIZER|VERT\s+STAB|V[\s-]?STAB|TAIL\s+FIN|FIN\s+TIP)\b/'],
            ['empennage', 'elevator', '/\b(ELEVATOR)\b/'],
            ['empennage', 'horizontal_stabilizer', '/\b(HORIZONTAL\s+STABILIZER|HORIZ\s+STAB|H[\s-]?STAB|THS|EMPENNAGE|TAIL\s+PLANE)\b/'],

            // Wings
            ['wings', 'winglet', '/\b(WINGLET|WING\s+TIP|WINGTIP|SHARKLET)\b/'],
            ['wings', 'upper_wing', '/\b(UPPER\s*WING|UPPER\s+SURFACE|TOP\s+WING|WING\s+UPPER)\b/'],
            ['wings', 'lower_wing', '/\b(LOWER\s*WING|LOWER\s+SURFACE|UNDER\s*WING|WING\s+LOWER)\b/'],
            ['wings', 'leading_edge', '/\b(LEADING\s+EDGE|SLAT|KRUEGER\s+FLAP)\b/'],
            ['wings', 'trailing_edge', '/\b(TRAILING\s+EDGE)\b/'],
            ['wings', 'flaps', '/\b(FLAP\s+TRACK|FLAP\s+FAIRING|FLAPS?|CANOE\s+FAIRING)\b/'],
            ['wings', 'aileron', '/\b(AILERON|SPOILER|SPEED\s+BRAKE|WING\s+ROOT|WING\s+BOX|WING)\b/'],

            // Fuselage
            ['fuselage', 'radome', '/\b(RADOME|NOSE\s+CONE|NOSE\s+SECTION|NOSE\s+SKIN)\b/'],
            ['fuselage', 'belly', '/\b(BELLY|BELLY\s+FAIRING|WING[\s-]?TO[\s-]?BODY\s+FAIRING|LOWER\s+FUSELAGE|KEEL\s+BEAM)\b/'],
            ['fuselage', 'cargo_doors', '/\b(CARGO\s+DOOR|BULK\s+CARGO\s+DOOR|FWD\s+CARGO\s+DOOR|AFT\s+CARGO\s+DOOR)\b/'],
            ['fuselage', 'pax_doors', '/\b(DOOR\s+SURROUND|PAX\s+DOOR|PASSENGER\s+DOOR|ENTRY\s+DOOR\s+EXTERIOR|SERVICE\s+DOOR\s+SURROUND)\b/'],
            ['fuselage', 'fwd_fuselage', '/\b(FWD\s+FUSELAGE|FORWARD\s+FUSELAGE|FUSELAGE\s+CROWN|CROWN\s+SKIN)\b/'],
            ['fuselage', 'aft_fuselage', '/\b(AFT\s+FUSELAGE|REAR\s+FUSELAGE)\b/'],
            ['fuselage', 'mid_fuselage', '/\b(FUSELAGE|LIVERY|SKIN\s+PANEL|EXTERIOR\s+SKIN|EXTERIOR\s+PLACARD|REGISTRATION\s+MARKING)\b/'],
        ];

        foreach ($patterns as [$group, $area, $regex]) {
            if (preg_match($regex, $haystack)) {
                // Guard against cabin-only waste flap or overwing escape slide matching exterior wings
                if ($group === 'wings' && preg_match('/\b(WASTE\s+FLAP|BIN\s+FLAP|ESCAPE\s+SLIDE|SLIDE\s+RAFT)\b/', $haystack)) {
                    continue;
                }

                return self::buildResult($group, $area, $isPainting);
            }
        }

        // Default fallback for unmapped PPO / Painting records so they still appear on Mid Fuselage exterior
        if ($isPainting) {
            return self::buildResult('fuselage', 'mid_fuselage', true);
        }

        return [
            'group' => null,
            'group_label' => null,
            'area' => null,
            'area_label' => null,
            'is_painting' => false,
        ];
    }

    /**
     * @return array{group: string, group_label: string, area: string, area_label: string, is_painting: bool}
     */
    private static function buildResult(string $group, string $area, bool $isPainting): array
    {
        $groups = self::groups();

        return [
            'group' => $group,
            'group_label' => $groups[$group]['label'] ?? ucfirst($group),
            'area' => $area,
            'area_label' => $groups[$group]['areas'][$area]['label'] ?? $area,
            'is_painting' => $isPainting,
        ];
    }
}
