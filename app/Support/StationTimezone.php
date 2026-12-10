<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Resolves IATA airport codes to IANA timezones and short labels (WIB, WITA, WIT, international)
 * so cross-timezone flight durations, live aircraft positions, and turnaround ground times stay exact.
 */
class StationTimezone
{
    /** @var array<int, string> */
    private const WIB_STATIONS = [
        'CGK', 'HLP', 'SUB', 'KNO', 'BTH', 'PLM', 'PDG', 'PKU', 'SRG', 'SOC',
        'YIA', 'JOG', 'BDO', 'KJT', 'PNK', 'PKY', 'DJB', 'TKG', 'PGK', 'TJQ',
        'BTJ', 'BKS', 'TNJ', 'FLZ', 'DTB', 'GNS', 'MEQ', 'LSW', 'MLG', 'BWX',
        'SMQ', 'PKN', 'KTG', 'SQG', 'PSU', 'DUM', 'RGT', 'AEG', 'SIW', 'LLJ',
        'NTX', 'MWK', 'BTO', 'CBN', 'TGL', 'PWL', 'CPF', 'KWB', 'SUM', 'BGN',
        'LKI', 'DHX', 'SKJ', 'BUU', 'LMU', 'HMS',
    ];

    /** @var array<int, string> */
    private const WITA_STATIONS = [
        'DPS', 'UPG', 'BPN', 'MDC', 'LOP', 'KOE', 'BDJ', 'AAP', 'TRK', 'PLW',
        'KDI', 'GTO', 'LBJ', 'BMU', 'SWQ', 'WGP', 'TMC', 'ENE', 'MOF', 'RTG',
        'BJW', 'LKA', 'ARD', 'RTI', 'SAU', 'ABU', 'BUW', 'KSR', 'MJU', 'LUW',
        'PSJ', 'TLI', 'UOL', 'NAH', 'MNA', 'BEJ', 'TJS', 'NNX', 'KBU', 'TJG',
        'SRI',
        'MOH', 'KXB', 'LLO', 'BTW', 'GHS', 'TRT', 'LWE', 'MWS', 'TQQ', 'LNU',
    ];

    /** @var array<int, string> */
    private const WIT_STATIONS = [
        'DJJ', 'AMQ', 'SOQ', 'TIM', 'MKQ', 'MKW', 'BIK', 'TTE', 'NBX', 'WMX',
        'FKQ', 'KNG', 'BXB', 'LUV', 'SXK', 'DOB', 'KAZ', 'LAH', 'OTI', 'GLX',
        'OBD', 'NAM', 'BJK', 'OKL', 'DEX', 'TMH', 'RDE', 'KEI', 'TAX',
        'WDB', 'EWE',
    ];

    /** @var array<string, array{tz: string, label: string}> */
    private const INTL_MAP = [
        'KUL' => ['tz' => 'Asia/Kuala_Lumpur', 'label' => 'MYT'],
        'SZB' => ['tz' => 'Asia/Kuala_Lumpur', 'label' => 'MYT'],
        'PEN' => ['tz' => 'Asia/Kuala_Lumpur', 'label' => 'MYT'],
        'JHB' => ['tz' => 'Asia/Kuala_Lumpur', 'label' => 'MYT'],
        'BKI' => ['tz' => 'Asia/Kuala_Lumpur', 'label' => 'MYT'],
        'KCH' => ['tz' => 'Asia/Kuala_Lumpur', 'label' => 'MYT'],
        'LGK' => ['tz' => 'Asia/Kuala_Lumpur', 'label' => 'MYT'],
        'TWU' => ['tz' => 'Asia/Kuala_Lumpur', 'label' => 'MYT'],
        'SDK' => ['tz' => 'Asia/Kuala_Lumpur', 'label' => 'MYT'],
        'MYY' => ['tz' => 'Asia/Kuala_Lumpur', 'label' => 'MYT'],
        'SIN' => ['tz' => 'Asia/Singapore', 'label' => 'SGT'],
        'DMK' => ['tz' => 'Asia/Bangkok', 'label' => 'ICT'],
        'BKK' => ['tz' => 'Asia/Bangkok', 'label' => 'ICT'],
        'HKT' => ['tz' => 'Asia/Bangkok', 'label' => 'ICT'],
        'CNX' => ['tz' => 'Asia/Bangkok', 'label' => 'ICT'],
        'HDY' => ['tz' => 'Asia/Bangkok', 'label' => 'ICT'],
        'KBV' => ['tz' => 'Asia/Bangkok', 'label' => 'ICT'],
        'SGN' => ['tz' => 'Asia/Ho_Chi_Minh', 'label' => 'ICT'],
        'HAN' => ['tz' => 'Asia/Ho_Chi_Minh', 'label' => 'ICT'],
        'DAD' => ['tz' => 'Asia/Ho_Chi_Minh', 'label' => 'ICT'],
        'PNH' => ['tz' => 'Asia/Ho_Chi_Minh', 'label' => 'ICT'],
        'JED' => ['tz' => 'Asia/Riyadh', 'label' => 'AST'],
        'MED' => ['tz' => 'Asia/Riyadh', 'label' => 'AST'],
        'RUH' => ['tz' => 'Asia/Riyadh', 'label' => 'AST'],
        'DMM' => ['tz' => 'Asia/Riyadh', 'label' => 'AST'],
        'DXB' => ['tz' => 'Asia/Dubai', 'label' => 'GST'],
        'AUH' => ['tz' => 'Asia/Dubai', 'label' => 'GST'],
        'SHJ' => ['tz' => 'Asia/Dubai', 'label' => 'GST'],
        'MCT' => ['tz' => 'Asia/Dubai', 'label' => 'GST'],
        'DEL' => ['tz' => 'Asia/Kolkata', 'label' => 'IST'],
        'BOM' => ['tz' => 'Asia/Kolkata', 'label' => 'IST'],
        'MAA' => ['tz' => 'Asia/Kolkata', 'label' => 'IST'],
        'BLR' => ['tz' => 'Asia/Kolkata', 'label' => 'IST'],
        'CCU' => ['tz' => 'Asia/Kolkata', 'label' => 'IST'],
        'COK' => ['tz' => 'Asia/Kolkata', 'label' => 'IST'],
        'ATQ' => ['tz' => 'Asia/Kolkata', 'label' => 'IST'],
        'HYD' => ['tz' => 'Asia/Kolkata', 'label' => 'IST'],
        'PER' => ['tz' => 'Australia/Perth', 'label' => 'AWST'],
        'SYD' => ['tz' => 'Australia/Sydney', 'label' => 'AEST'],
        'MEL' => ['tz' => 'Australia/Melbourne', 'label' => 'AEST'],
        'BNE' => ['tz' => 'Australia/Brisbane', 'label' => 'AEST'],
        'MNL' => ['tz' => 'Asia/Manila', 'label' => 'PHT'],
        'TPE' => ['tz' => 'Asia/Taipei', 'label' => 'CST'],
        'HKG' => ['tz' => 'Asia/Hong_Kong', 'label' => 'HKT'],
        'MFM' => ['tz' => 'Asia/Macau', 'label' => 'CST'],
        'CAN' => ['tz' => 'Asia/Shanghai', 'label' => 'CST'],
        'PVG' => ['tz' => 'Asia/Shanghai', 'label' => 'CST'],
        'PEK' => ['tz' => 'Asia/Shanghai', 'label' => 'CST'],
        'PKX' => ['tz' => 'Asia/Shanghai', 'label' => 'CST'],
        'CTU' => ['tz' => 'Asia/Shanghai', 'label' => 'CST'],
        'CKG' => ['tz' => 'Asia/Shanghai', 'label' => 'CST'],
        'KMG' => ['tz' => 'Asia/Shanghai', 'label' => 'CST'],
        'NNG' => ['tz' => 'Asia/Shanghai', 'label' => 'CST'],
        'SZX' => ['tz' => 'Asia/Shanghai', 'label' => 'CST'],
        'HGH' => ['tz' => 'Asia/Shanghai', 'label' => 'CST'],
        'XIY' => ['tz' => 'Asia/Shanghai', 'label' => 'CST'],
        'NRT' => ['tz' => 'Asia/Tokyo', 'label' => 'JST'],
        'HND' => ['tz' => 'Asia/Tokyo', 'label' => 'JST'],
        'KIX' => ['tz' => 'Asia/Tokyo', 'label' => 'JST'],
        'ICN' => ['tz' => 'Asia/Seoul', 'label' => 'KST'],
        'DIL' => ['tz' => 'Asia/Dili', 'label' => 'TLT'],
        'BWN' => ['tz' => 'Asia/Brunei', 'label' => 'BNT'],
        'DAC' => ['tz' => 'Asia/Dhaka', 'label' => 'BST'],
        'KTM' => ['tz' => 'Asia/Kathmandu', 'label' => 'NPT'],
    ];

    public static function timezone(string $iata): string
    {
        $code = strtoupper(trim($iata));
        if (in_array($code, self::WIB_STATIONS, true)) {
            return 'Asia/Jakarta';
        }
        if (in_array($code, self::WITA_STATIONS, true)) {
            return 'Asia/Makassar';
        }
        if (in_array($code, self::WIT_STATIONS, true)) {
            return 'Asia/Jayapura';
        }
        if (isset(self::INTL_MAP[$code])) {
            return self::INTL_MAP[$code]['tz'];
        }

        return 'Asia/Jakarta';
    }

    public static function label(string $iata): string
    {
        $code = strtoupper(trim($iata));
        if (in_array($code, self::WIB_STATIONS, true)) {
            return 'WIB';
        }
        if (in_array($code, self::WITA_STATIONS, true)) {
            return 'WITA';
        }
        if (in_array($code, self::WIT_STATIONS, true)) {
            return 'WIT';
        }
        if (isset(self::INTL_MAP[$code])) {
            return self::INTL_MAP[$code]['label'];
        }

        return 'WIB';
    }

    public static function toUtcTimestamp(string $workDate, string $hhmm, string $iata, int $dayOffset = 0): ?int
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})$/', trim($hhmm), $m)) {
            return null;
        }
        $hour = (int) $m[1];
        $minute = (int) $m[2];
        if ($hour < 0 || $hour > 23 || $minute < 0 || $minute > 59) {
            return null;
        }

        try {
            $tz = self::timezone($iata);
            $dt = CarbonImmutable::createFromFormat('Y-m-d H:i', $workDate.' '.sprintf('%02d:%02d', $hour, $minute), $tz);
            if ($dt === false) {
                return null;
            }
            if ($dayOffset !== 0) {
                $dt = $dt->addDays($dayOffset);
            }

            return $dt->getTimestamp();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Compute timezone-accurate UTC departure/arrival timestamps and flight duration in minutes.
     *
     * @return array{dep_ts: int, arr_ts: int, duration_minutes: int, origin_tz: string, dest_tz: string}|null
     */
    public static function computeFlightWindow(
        string $workDate,
        ?string $etd,
        string $origin,
        ?string $eta,
        string $destination,
        ?int $minUtcTs = null
    ): ?array {
        if ($etd === null || $eta === null) {
            return null;
        }

        $depTs = self::toUtcTimestamp($workDate, $etd, $origin);
        $arrTs = self::toUtcTimestamp($workDate, $eta, $destination);
        if ($depTs === null || $arrTs === null) {
            return null;
        }

        if ($minUtcTs !== null && $depTs < ($minUtcTs - 1800)) {
            $depTs += 86400;
            $arrTs += 86400;
        }

        $guard = 0;
        while ($arrTs <= $depTs && $guard < 3) {
            $arrTs += 86400;
            $guard++;
        }

        $durationMinutes = (int) round(($arrTs - $depTs) / 60);
        if ($durationMinutes <= 0 || $durationMinutes > 960) {
            return null;
        }

        return [
            'dep_ts' => $depTs,
            'arr_ts' => $arrTs,
            'duration_minutes' => $durationMinutes,
            'origin_tz' => self::label($origin),
            'dest_tz' => self::label($destination),
        ];
    }

    public static function isInternational(string $iata): bool
    {
        return isset(self::INTL_MAP[strtoupper(trim($iata))]);
    }

    public static function formatDuration(int $minutes): string
    {
        if ($minutes < 0) {
            return '0m';
        }
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;
        if ($hours === 0) {
            return "{$mins}m";
        }

        return sprintf('%dj %02dm', $hours, $mins);
    }
}
