<?php

namespace App\Support;

/**
 * Authentic Lion Air Group aircraft livery specifications for the 6 group AOCs:
 * Lion Air (JT), Batik Air Indonesia (ID), Wings Air (IW), Super Air Jet (IU),
 * Batik Air Malaysia (OD), and Thai Lion Air (SL).
 */
class AircraftLiverySchema
{
    /**
     * Resolve canonical Lion Air Group AOC code (JT, ID, IW, IU, OD, SL)
     * from maskapai/airline label or aircraft registration prefix.
     */
    public static function resolveAoc(?string $maskapai = null, ?string $registration = null): string
    {
        $m = strtoupper(trim((string) $maskapai));
        $reg = strtoupper(trim((string) $registration));

        // 1. Direct IATA / Airline name detection
        if (str_contains($m, 'THAI') || $m === 'SL' || str_starts_with($reg, 'HS-')) {
            return 'SL';
        }
        if (str_contains($m, 'MALAYSIA') || str_contains($m, 'MALINDO') || $m === 'OD' || str_starts_with($reg, '9M-')) {
            return 'OD';
        }
        if (str_contains($m, 'SUPER') || str_contains($m, 'SAJ') || $m === 'IU') {
            return 'IU';
        }
        if (str_contains($m, 'BATIK') || $m === 'ID') {
            return 'ID';
        }
        if (str_contains($m, 'WINGS') || $m === 'IW') {
            return 'IW';
        }
        if (str_contains($m, 'LION') || $m === 'JT') {
            return 'JT';
        }

        // 2. Indonesian Lion Group registration prefix heuristics
        if (preg_match('/^PK-(S|IU|ST|SA)/', $reg)) {
            return 'IU';
        }
        if (preg_match('/^PK-(B|LU|LA|LB|LD|BK|BT)/', $reg)) {
            // PK-LU*, PK-BK*, PK-BT*, PK-LA* are commonly Batik Air Indonesia;
            // PK-L* generic defaults to Lion Air below unless clearly Batik.
            if (preg_match('/^PK-(BK|BT|LU|LA|LB|LD)/', $reg)) {
                return 'ID';
            }
        }
        if (preg_match('/^PK-(W|WF|WG|WH|WI|WJ)/', $reg)) {
            return 'IW';
        }

        return 'JT';
    }

    /**
     * Return full authentic visual livery palette, motifs, and typography for the resolved AOC.
     *
     * @return array{
     *     aoc: string,
     *     airline: string,
     *     wordmark: string,
     *     wordmark_sub: string,
     *     flag: string,
     *     fuselage_top: string,
     *     fuselage_bottom: string,
     *     belly_fill: string,
     *     radome_fill: string,
     *     wing_fill: string,
     *     wing_le_fill: string,
     *     engine_cowl: string,
     *     engine_nacelle: string,
     *     engine_stripe: string,
     *     winglet_fill: string,
     *     winglet_accent: string,
     *     tail_bg: string,
     *     tail_secondary: string,
     *     tail_motif: string,
     *     cheatline_primary: string,
     *     cheatline_secondary: string,
     *     title_primary: string,
     *     title_secondary: string,
     *     cockpit_mask: bool,
     *     accent_hex: string
     * }
     */
    public static function resolve(?string $maskapai = null, ?string $registration = null): array
    {
        $aoc = self::resolveAoc($maskapai, $registration);

        return match ($aoc) {
            // Batik Air Indonesia — Pearl white fuselage, deep purple-magenta & gold Indonesian Batik tail + sweeping ribbon
            'ID' => [
                'aoc' => 'ID',
                'airline' => 'Batik Air',
                'wordmark' => 'Batik air',
                'wordmark_sub' => 'LION AIR GROUP',
                'flag' => 'ID',
                'fuselage_top' => '#F8FAFC',
                'fuselage_bottom' => '#EEF1F6',
                'belly_fill' => '#E2E8F0',
                'radome_fill' => '#F8FAFC',
                'wing_fill' => '#E5E9F0',
                'wing_le_fill' => '#CBD5E1',
                'engine_cowl' => '#F8FAFC',
                'engine_nacelle' => '#E2E8F0',
                'engine_stripe' => '#7E1B6B',
                'winglet_fill' => '#7E1B6B',
                'winglet_accent' => '#D9A426',
                'tail_bg' => '#6E175E',
                'tail_secondary' => '#B31942',
                'tail_motif' => 'batik_id',
                'cheatline_primary' => '#7E1B6B',
                'cheatline_secondary' => '#D9A426',
                'title_primary' => '#6E175E',
                'title_secondary' => '#C8102E',
                'cockpit_mask' => false,
                'accent_hex' => '#7E1B6B',
            ],
            // Batik Air Malaysia — Pearl white, royal purple + crimson Malaysian songket/batik tail & curved gold wave
            'OD' => [
                'aoc' => 'OD',
                'airline' => 'Batik Air Malaysia',
                'wordmark' => 'Batik air',
                'wordmark_sub' => 'MALAYSIA',
                'flag' => 'MY',
                'fuselage_top' => '#F8FAFC',
                'fuselage_bottom' => '#EEF1F6',
                'belly_fill' => '#E2E8F0',
                'radome_fill' => '#F8FAFC',
                'wing_fill' => '#E5E9F0',
                'wing_le_fill' => '#CBD5E1',
                'engine_cowl' => '#F8FAFC',
                'engine_nacelle' => '#E2E8F0',
                'engine_stripe' => '#C8102E',
                'winglet_fill' => '#5A1F7D',
                'winglet_accent' => '#EAB308',
                'tail_bg' => '#5A1F7D',
                'tail_secondary' => '#C8102E',
                'tail_motif' => 'batik_my',
                'cheatline_primary' => '#C8102E',
                'cheatline_secondary' => '#EAB308',
                'title_primary' => '#5A1F7D',
                'title_secondary' => '#C8102E',
                'cockpit_mask' => false,
                'accent_hex' => '#5A1F7D',
            ],
            // Super Air Jet — Iconic bright metallic silver-white fuselage, bold crimson red tail + red cowls + giant SUPER AIR JET billboard + bandit cockpit mask
            'IU' => [
                'aoc' => 'IU',
                'airline' => 'Super Air Jet',
                'wordmark' => 'SUPER AIR JET',
                'wordmark_sub' => 'INDONESIA',
                'flag' => 'ID',
                'fuselage_top' => '#F4F6F9',
                'fuselage_bottom' => '#DCE1E8',
                'belly_fill' => '#CBD2DC',
                'radome_fill' => '#F4F6F9',
                'wing_fill' => '#DFE4EC',
                'wing_le_fill' => '#C4CCD8',
                'engine_cowl' => '#D71920',
                'engine_nacelle' => '#B9151B',
                'engine_stripe' => '#F8FAFC',
                'winglet_fill' => '#D71920',
                'winglet_accent' => '#F8FAFC',
                'tail_bg' => '#D71920',
                'tail_secondary' => '#9F1117',
                'tail_motif' => 'saj',
                'cheatline_primary' => '#D71920',
                'cheatline_secondary' => '#334155',
                'title_primary' => '#D71920',
                'title_secondary' => '#1E293B',
                'cockpit_mask' => true,
                'accent_hex' => '#D71920',
            ],
            // Wings Air — White ATR 72 fuselage, white tail with official Red Winged Lion emblem + sweeping red & navy lower band
            'IW' => [
                'aoc' => 'IW',
                'airline' => 'Wings Air',
                'wordmark' => 'Wings air',
                'wordmark_sub' => 'LION AIR GROUP',
                'flag' => 'ID',
                'fuselage_top' => '#F8FAFC',
                'fuselage_bottom' => '#EEF2F6',
                'belly_fill' => '#1D3268',
                'radome_fill' => '#F8FAFC',
                'wing_fill' => '#E5E9F0',
                'wing_le_fill' => '#334155', // ATR black pneumatic de-icing boots
                'engine_cowl' => '#F8FAFC',
                'engine_nacelle' => '#E2E8F0',
                'engine_stripe' => '#D71920',
                'winglet_fill' => '#D71920',
                'winglet_accent' => '#F8FAFC',
                'tail_bg' => '#F8FAFC',
                'tail_secondary' => '#E2E8F0',
                'tail_motif' => 'lion_head',
                'cheatline_primary' => '#D71920',
                'cheatline_secondary' => '#1D3268',
                'title_primary' => '#D71920',
                'title_secondary' => '#1D3268',
                'cockpit_mask' => false,
                'accent_hex' => '#D71920',
            ],
            // Thai Lion Air — White fuselage, white tail with official Red Winged Lion emblem + red/blue wave & Thai flag
            'SL' => [
                'aoc' => 'SL',
                'airline' => 'Thai Lion Air',
                'wordmark' => 'Thai Lion air',
                'wordmark_sub' => 'FREEDOM TO FLY',
                'flag' => 'TH',
                'fuselage_top' => '#F8FAFC',
                'fuselage_bottom' => '#EDF1F7',
                'belly_fill' => '#1B346E',
                'radome_fill' => '#F8FAFC',
                'wing_fill' => '#E5E9F0',
                'wing_le_fill' => '#CBD5E1',
                'engine_cowl' => '#F8FAFC',
                'engine_nacelle' => '#E2E8F0',
                'engine_stripe' => '#DC1E28',
                'winglet_fill' => '#DC1E28',
                'winglet_accent' => '#FFFFFF',
                'tail_bg' => '#F8FAFC',
                'tail_secondary' => '#E2E8F0',
                'tail_motif' => 'lion_head',
                'cheatline_primary' => '#DC1E28',
                'cheatline_secondary' => '#1B346E',
                'title_primary' => '#DC1E28',
                'title_secondary' => '#1B346E',
                'cockpit_mask' => false,
                'accent_hex' => '#DC1E28',
            ],
            // Lion Air (Default JT) — White fuselage, white tail with official Red Winged Lion emblem, bold red & deep navy sweeping band
            default => [
                'aoc' => 'JT',
                'airline' => 'Lion Air',
                'wordmark' => 'Lion air',
                'wordmark_sub' => 'WE MAKE PEOPLE FLY',
                'flag' => 'ID',
                'fuselage_top' => '#F8FAFC',
                'fuselage_bottom' => '#EDF1F7',
                'belly_fill' => '#192E63',
                'radome_fill' => '#F8FAFC',
                'wing_fill' => '#E5E9F0',
                'wing_le_fill' => '#CBD5E1',
                'engine_cowl' => '#F8FAFC',
                'engine_nacelle' => '#E2E8F0',
                'engine_stripe' => '#DC1E28',
                'winglet_fill' => '#DC1E28',
                'winglet_accent' => '#FFFFFF',
                'tail_bg' => '#F8FAFC',
                'tail_secondary' => '#E2E8F0',
                'tail_motif' => 'lion_head',
                'cheatline_primary' => '#DC1E28',
                'cheatline_secondary' => '#192E63',
                'title_primary' => '#DC1E28',
                'title_secondary' => '#192E63',
                'cockpit_mask' => false,
                'accent_hex' => '#DC1E28',
            ],
        };
    }
}
