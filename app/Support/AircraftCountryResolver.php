<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Resolves aircraft nationality/country from ICAO Annex 7 registration prefixes
 * (e.g. PK -> Indonesia, 9M -> Malaysia, HS -> Thailand, 9V -> Singapura, etc.).
 */
final class AircraftCountryResolver
{
    /**
     * Exact nationality mark prefix -> [ISO alpha-2 code, Indonesian country name].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const PREFIX_MAP = [
        // ASEAN & Regional Asia-Pacific
        'PK' => ['ID', 'Indonesia'],
        '9M' => ['MY', 'Malaysia'],
        'HS' => ['TH', 'Thailand'],
        '9V' => ['SG', 'Singapura'],
        'VN' => ['VN', 'Vietnam'],
        'RP' => ['PH', 'Filipina'],
        'V8' => ['BN', 'Brunei Darussalam'],
        'XU' => ['KH', 'Kamboja'],
        'RDPL' => ['LA', 'Laos'],
        'XY' => ['MM', 'Myanmar'],
        'XZ' => ['MM', 'Myanmar'],
        '4W' => ['TL', 'Timor-Leste'],
        'VH' => ['AU', 'Australia'],
        'ZK' => ['NZ', 'Selandia Baru'],
        'P2' => ['PG', 'Papua Nugini'],
        'JA' => ['JP', 'Jepang'],
        'HL' => ['KR', 'Korea Selatan'],
        'VT' => ['IN', 'India'],
        '4R' => ['LK', 'Sri Lanka'],
        'S2' => ['BD', 'Bangladesh'],
        'AP' => ['PK', 'Pakistan'],
        '9N' => ['NP', 'Nepal'],
        '8Q' => ['MV', 'Maladewa'],
        'A5' => ['BT', 'Bhutan'],
        'JU' => ['MN', 'Mongolia'],

        // Middle East
        'A6' => ['AE', 'Uni Emirat Arab'],
        'A7' => ['QA', 'Qatar'],
        'HZ' => ['SA', 'Arab Saudi'],
        'A4O' => ['OM', 'Oman'],
        'A9C' => ['BH', 'Bahrain'],
        '9K' => ['KW', 'Kuwait'],
        'JY' => ['JO', 'Yordania'],
        'TC' => ['TR', 'Turki'],
        'OD' => ['LB', 'Lebanon'],
        'EP' => ['IR', 'Iran'],
        'YI' => ['IQ', 'Irak'],

        // Europe & Common Aircraft Lessor Registries
        'EI' => ['IE', 'Irlandia'],
        'EJ' => ['IE', 'Irlandia'],
        '2' => ['GG', 'Guernsey'],
        'M' => ['IM', 'Isle of Man'],
        'OE' => ['AT', 'Austria'],
        'F' => ['FR', 'Prancis'],
        'D' => ['DE', 'Jerman'],
        'G' => ['GB', 'Inggris'],
        'PH' => ['NL', 'Belanda'],
        'HB' => ['CH', 'Swiss'],
        'EC' => ['ES', 'Spanyol'],
        'I' => ['IT', 'Italia'],
        '9H' => ['MT', 'Malta'],
        'LZ' => ['BG', 'Bulgaria'],
        'CS' => ['PT', 'Portugal'],
        'SE' => ['SE', 'Swedia'],
        'LN' => ['NO', 'Norwegia'],
        'OY' => ['DK', 'Denmark'],
        'OH' => ['FI', 'Finlandia'],
        'SP' => ['PL', 'Polandia'],
        'OK' => ['CZ', 'Ceko'],
        'HA' => ['HU', 'Hungaria'],
        'OO' => ['BE', 'Belgia'],
        'LX' => ['LU', 'Luksemburg'],
        'SX' => ['GR', 'Yunani'],
        'YR' => ['RO', 'Rumania'],
        'TF' => ['IS', 'Islandia'],
        'RA' => ['RU', 'Rusia'],
        'RF' => ['RU', 'Rusia'],
        'UR' => ['UA', 'Ukraina'],
        'UP' => ['KZ', 'Kazakhstan'],
        'UK' => ['UZ', 'Uzbekistan'],

        // Americas & Africa
        'C' => ['CA', 'Kanada'],
        'XA' => ['MX', 'Meksiko'],
        'XB' => ['MX', 'Meksiko'],
        'XC' => ['MX', 'Meksiko'],
        'PP' => ['BR', 'Brasil'],
        'PR' => ['BR', 'Brasil'],
        'PT' => ['BR', 'Brasil'],
        'PU' => ['BR', 'Brasil'],
        'PS' => ['BR', 'Brasil'],
        'LV' => ['AR', 'Argentina'],
        'CC' => ['CL', 'Chili'],
        'HK' => ['CO', 'Kolombia'],
        'ZS' => ['ZA', 'Afrika Selatan'],
        'ZT' => ['ZA', 'Afrika Selatan'],
        'ZU' => ['ZA', 'Afrika Selatan'],
        'ET' => ['ET', 'Etiopia'],
        'SU' => ['EG', 'Mesir'],
        'CN' => ['MA', 'Maroko'],
        '5Y' => ['KE', 'Kenya'],
        '5N' => ['NG', 'Nigeria'],
    ];

    /**
     * Preferred display sort order for primary operating countries.
     *
     * @var array<string, int>
     */
    private const SORT_PRIORITY = [
        'ID' => 1,
        'MY' => 2,
        'TH' => 3,
        'SG' => 4,
        'VN' => 5,
        'PH' => 6,
    ];

    /** @var array<int, string> */
    public const MALAYSIA_STATIONS = ['KUL', 'SZB', 'PEN', 'JHB', 'BKI', 'KCH', 'LGK'];

    /** @var array<int, string> */
    public const THAILAND_STATIONS = ['DMK', 'BKK', 'HKT', 'CNX', 'HDY'];

    /**
     * Resolve default aircraft region code (ID, MY, TH) for a user based on station or Korhub.
     */
    public static function resolveRegionForUser(?\App\Models\User $user): string
    {
        if (! $user) {
            return 'ID';
        }

        $sta = strtoupper(trim((string) ($user->station ?? '')));
        if ($sta !== '') {
            if (in_array($sta, self::MALAYSIA_STATIONS, true)) {
                return 'MY';
            }
            if (in_array($sta, self::THAILAND_STATIONS, true)) {
                return 'TH';
            }
        }

        $korhubs = \App\Models\CbmStation::korhubsForUser($user);
        if ($korhubs === []) {
            $single = $user->resolvedKorhub();
            if (is_string($single) && trim($single) !== '') {
                $korhubs = [trim($single)];
            }
        }

        if (in_array(\App\Helpers\RoleHelper::KORHUB_7, $korhubs, true) && ! in_array(\App\Helpers\RoleHelper::KORHUB_1, $korhubs, true)) {
            return 'MY';
        }
        if (in_array(\App\Helpers\RoleHelper::KORHUB_6, $korhubs, true) && ! in_array(\App\Helpers\RoleHelper::KORHUB_1, $korhubs, true)) {
            return 'TH';
        }

        return 'ID';
    }

    /**
     * Return station codes belonging to a given country region code (ID, MY, TH).
     *
     * @return array<int, string>
     */
    public static function stationsForRegion(string $countryCode): array
    {
        $code = strtoupper(trim($countryCode));

        if ($code === 'MY') {
            return self::MALAYSIA_STATIONS;
        }
        if ($code === 'TH') {
            return self::THAILAND_STATIONS;
        }

        if ($code === 'ID') {
            $nonId = array_merge(self::MALAYSIA_STATIONS, self::THAILAND_STATIONS);
            $all = \App\Models\CbmStation::masterStationCodes();

            return array_values(array_filter(
                $all,
                static fn (string $s): bool => $s !== '' && ! in_array($s, $nonId, true)
            ));
        }

        return [];
    }

    /**
     * Resolve country metadata from an aircraft registration string.
     *
     * @return array{code: string, name: string, prefix: string, label: string}
     */
    public static function resolve(?string $registration): array
    {
        $reg = strtoupper(trim((string) $registration));
        if ($reg === '') {
            return self::unknown();
        }

        // Remove spaces around hyphen if any (e.g. "PK - LQP" -> "PK-LQP")
        $reg = (string) preg_replace('/\s*-\s*/', '-', $reg);
        $reg = (string) preg_replace('/\s+/', '', $reg);

        // 1. Multi-character special prefixes (Bermuda, Cayman, Laos, Oman, Bahrain)
        if (preg_match('/^(V[PQ])-?B[A-Z0-9]+$/', $reg, $m) === 1) {
            return self::make('BM', 'Bermuda', $m[1].'-B');
        }
        if (preg_match('/^VP-?C[A-Z0-9]+$/', $reg) === 1) {
            return self::make('KY', 'Kepulauan Cayman', 'VP-C');
        }
        if (preg_match('/^RDPL-?[A-Z0-9]+$/', $reg) === 1) {
            return self::make('LA', 'Laos', 'RDPL');
        }
        if (preg_match('/^A4O-?[A-Z0-9]+$/', $reg) === 1) {
            return self::make('OM', 'Oman', 'A4O');
        }
        if (preg_match('/^A9C-?[A-Z0-9]+$/', $reg) === 1) {
            return self::make('BH', 'Bahrain', 'A9C');
        }

        // 2. Shared "B-" prefix: Hong Kong (B-H/K/L), Macau (B-M), Taiwan (B-#####), Mainland China (B-*)
        if (str_starts_with($reg, 'B-')) {
            $suffix = substr($reg, 2);
            if ($suffix !== '' && in_array($suffix[0], ['H', 'K', 'L'], true)) {
                return self::make('HK', 'Hong Kong', 'B-'.$suffix[0]);
            }
            if ($suffix !== '' && $suffix[0] === 'M') {
                return self::make('MO', 'Makau', 'B-M');
            }
            if (preg_match('/^\d{5}$/', $suffix) === 1) {
                return self::make('TW', 'Taiwan', 'B');
            }

            return self::make('CN', 'Tiongkok', 'B');
        }

        // 3. United States N-number (N followed by 1-9 and up to 4 alphanumeric chars, typically no hyphen)
        if (preg_match('/^N-?[1-9][A-Z0-9]{0,4}$/', $reg) === 1) {
            return self::make('US', 'Amerika Serikat', 'N');
        }

        // 4. Standard hyphenated ICAO nationality mark (e.g. PK-LQP, 9M-LRP, HS-LGI, F-WWBA, 2-ABCD)
        if (str_contains($reg, '-')) {
            [$prefix] = explode('-', $reg, 2);
            if ($prefix !== '' && isset(self::PREFIX_MAP[$prefix])) {
                [$code, $name] = self::PREFIX_MAP[$prefix];

                return self::make($code, $name, $prefix);
            }

            return self::unknown($prefix);
        }

        // 5. Fallback for non-hyphenated registrations (e.g. PKLQP, 9MLRP, HSLGI)
        if (strlen($reg) >= 4) {
            $twoChar = substr($reg, 0, 2);
            if (isset(self::PREFIX_MAP[$twoChar])) {
                [$code, $name] = self::PREFIX_MAP[$twoChar];

                return self::make($code, $name, $twoChar);
            }
        }

        return self::unknown();
    }

    /**
     * Sort priority for country options (Indonesia, Malaysia, Thailand first, then alphabetical, OTHER last).
     *
     * @param  array<int, array{code: string, name: string, prefix: string, label: string, count: int}>  $countries
     * @return array<int, array{code: string, name: string, prefix: string, label: string, count: int}>
     */
    public static function sortCountryOptions(array $countries): array
    {
        usort($countries, static function (array $a, array $b): int {
            if ($a['code'] === 'OTHER' && $b['code'] !== 'OTHER') {
                return 1;
            }
            if ($b['code'] === 'OTHER' && $a['code'] !== 'OTHER') {
                return -1;
            }

            $pa = self::SORT_PRIORITY[$a['code']] ?? 99;
            $pb = self::SORT_PRIORITY[$b['code']] ?? 99;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }

            return strcmp($a['name'], $b['name']);
        });

        return $countries;
    }

    /**
     * @return array{code: string, name: string, prefix: string, label: string}
     */
    private static function make(string $code, string $name, string $prefix): array
    {
        return [
            'code' => $code,
            'name' => $name,
            'prefix' => $prefix,
            'label' => $prefix !== '' ? "{$name} · {$prefix}" : $name,
        ];
    }

    /**
     * @return array{code: string, name: string, prefix: string, label: string}
     */
    private static function unknown(string $prefix = ''): array
    {
        return [
            'code' => 'OTHER',
            'name' => 'Lainnya',
            'prefix' => $prefix,
            'label' => 'Lainnya',
        ];
    }
}
