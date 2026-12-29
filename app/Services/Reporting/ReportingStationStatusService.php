<?php

namespace App\Services\Reporting;

use App\Helpers\RoleHelper;
use App\Models\AiecStationCapacity;
use App\Models\AircraftCleaning;
use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\Employee;
use App\Models\NsrdiLog;
use App\Models\PpoSchedule;
use App\Models\PpoStation;
use App\Models\User;
use App\Models\WoLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReportingStationStatusService
{
    public const DIVISION_CBM = 'cbm';

    public const DIVISION_PAINTING = 'painting';

    public const DIVISION_AIEC = 'aiec';

    /** @var array<int, string> */
    public const DIVISIONS = [
        self::DIVISION_CBM,
        self::DIVISION_PAINTING,
        self::DIVISION_AIEC,
    ];

    /**
     * Resolve stations that have active manpower (MP) for a specific division.
     *
     * @param  array<int, string>|null  $allowedStations
     * @return array<int, array{code: string, name: string, mp_count: int}>
     */
    public function stationsWithManpower(string $division, ?array $allowedStations = null): array
    {
        $division = strtolower(trim($division));
        $allowedUpper = $allowedStations !== null
            ? array_values(array_unique(array_filter(array_map(
                static fn (string $s): string => strtoupper(trim($s)),
                $allowedStations
            ))))
            : null;

        $mpByStation = $this->activeEmployeeCountsByStation($division);

        if (
            Schema::hasTable('cbm_stations')
            && Schema::hasColumn('cbm_stations', 'has_cbm')
            && Schema::hasColumn('cbm_stations', 'has_aiec')
            && CbmStation::query()->where('status', 'Aktif')->exists()
        ) {
            $flagCol = match ($division) {
                self::DIVISION_PAINTING => 'is_painting_hub',
                self::DIVISION_AIEC => 'has_aiec',
                default => 'has_cbm',
            };

            $masterQuery = CbmStation::query()
                ->where('status', 'Aktif')
                ->where($flagCol, true);

            if ($allowedUpper !== null) {
                if ($allowedUpper === []) {
                    return [];
                }
                $placeholders = implode(', ', array_fill(0, count($allowedUpper), '?'));
                $masterQuery->whereRaw("UPPER(TRIM(station_code)) IN ({$placeholders})", $allowedUpper);
            }

            $masterStations = $masterQuery->get(['station_code', 'station_name']);
            if ($masterStations->isEmpty()) {
                return [];
            }

            $codes = $masterStations
                ->map(static fn (CbmStation $s): string => strtoupper(trim((string) $s->station_code)))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $airportNames = Airport::query()
                ->whereIn('kode', $codes)
                ->pluck('nama', 'kode')
                ->mapWithKeys(static fn ($name, $code): array => [strtoupper(trim((string) $code)) => (string) $name])
                ->all();

            $rows = [];
            foreach ($masterStations as $sta) {
                $code = strtoupper(trim((string) $sta->station_code));
                if ($code === '') {
                    continue;
                }

                $stationName = trim((string) ($sta->station_name ?? ''));
                $rows[$code] = [
                    'code' => $code,
                    'name' => $stationName !== '' ? $stationName : ($airportNames[$code] ?? $code),
                    'mp_count' => (int) ($mpByStation[$code] ?? 0),
                ];
            }

            $rows = array_values($rows);
            usort($rows, static function (array $a, array $b): int {
                if ($a['mp_count'] !== $b['mp_count']) {
                    return $b['mp_count'] <=> $a['mp_count'];
                }

                return strcmp($a['code'], $b['code']);
            });

            return $rows;
        }

        if ($mpByStation === []) {
            $fallbackCodes = match ($division) {
                self::DIVISION_PAINTING => PpoStation::activeCodes(),
                self::DIVISION_AIEC => AiecStationCapacity::query()
                    ->orderBy('station')
                    ->pluck('station')
                    ->map(static fn ($s): string => strtoupper(trim((string) $s)))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all(),
                default => CbmStation::query()
                    ->where('status', 'Aktif')
                    ->orderBy('station_code')
                    ->pluck('station_code')
                    ->map(static fn ($s): string => strtoupper(trim((string) $s)))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all(),
            };

            foreach ($fallbackCodes as $code) {
                $mpByStation[$code] = 0;
            }
        }

        if ($allowedUpper !== null) {
            $mpByStation = array_filter(
                $mpByStation,
                static fn (int $count, string $code): bool => in_array($code, $allowedUpper, true),
                ARRAY_FILTER_USE_BOTH
            );
        }

        if ($mpByStation === []) {
            return [];
        }

        $airportNames = Airport::query()
            ->whereIn('kode', array_keys($mpByStation))
            ->pluck('nama', 'kode')
            ->mapWithKeys(static fn ($name, $code): array => [strtoupper(trim((string) $code)) => (string) $name])
            ->all();

        $rows = [];
        foreach ($mpByStation as $code => $mpCount) {
            $rows[] = [
                'code' => $code,
                'name' => $airportNames[$code] ?? $code,
                'mp_count' => $mpCount,
            ];
        }

        usort($rows, static function (array $a, array $b): int {
            if ($a['mp_count'] !== $b['mp_count']) {
                return $b['mp_count'] <=> $a['mp_count'];
            }

            return strcmp($a['code'], $b['code']);
        });

        return $rows;
    }

    /**
     * Build the per-station reporting status (green = data exists, red = missing) for a division and date.
     *
     * @param  array<int, string>|null  $allowedStations
     * @return array{
     *     division: string,
     *     date: string,
     *     total_stations: int,
     *     reported_count: int,
     *     missing_count: int,
     *     stations: array<int, array{
     *         code: string,
     *         name: string,
     *         mp_count: int,
     *         has_data: bool,
     *         total: int,
     *         breakdown: array<string, int>
     *     }>
     * }
     */
    public function statusForDivision(string $division, string $date, ?array $allowedStations = null): array
    {
        $division = strtolower(trim($division));
        $mpStations = $this->stationsWithManpower($division, $allowedStations);
        $countsByStation = $this->recordCountsByStation($division, $date);

        $stations = [];
        $reportedCount = 0;
        $missingCount = 0;

        foreach ($mpStations as $sta) {
            $code = $sta['code'];
            $breakdown = $countsByStation[$code] ?? $this->emptyBreakdown($division);
            $total = (int) ($breakdown['total'] ?? 0);
            $hasData = $total > 0;

            if ($hasData) {
                $reportedCount++;
            } else {
                $missingCount++;
            }

            $stations[] = [
                'code' => $code,
                'name' => $sta['name'],
                'mp_count' => $sta['mp_count'],
                'has_data' => $hasData,
                'total' => $total,
                'breakdown' => $breakdown,
            ];
        }

        return [
            'division' => $division,
            'date' => $date,
            'total_stations' => count($stations),
            'reported_count' => $reportedCount,
            'missing_count' => $missingCount,
            'stations' => $stations,
        ];
    }

    /**
     * Summary counts across all 3 divisions for tab badges.
     *
     * @param  array<int, string>|null  $allowedStations
     * @return array<string, array{reported: int, total: int, missing: int}>
     */
    public function summaryCountsForAllDivisions(string $date, ?array $allowedStations = null): array
    {
        $out = [];
        foreach (self::DIVISIONS as $div) {
            $status = $this->statusForDivision($div, $date, $allowedStations);
            $out[$div] = [
                'reported' => $status['reported_count'],
                'total' => $status['total_stations'],
                'missing' => $status['missing_count'],
            ];
        }

        return $out;
    }

    /**
     * Count active employees per station for the given division.
     *
     * @return array<string, int>
     */
    private function activeEmployeeCountsByStation(string $division): array
    {
        $query = Employee::active()
            ->whereNotNull('employees.station')
            ->whereRaw("TRIM(employees.station) != ''")
            ->whereHas('division', function ($q) use ($division): void {
                if ($division === self::DIVISION_PAINTING) {
                    $q->whereRaw("LOWER(TRIM(name)) LIKE '%paint%'");
                } elseif ($division === self::DIVISION_AIEC) {
                    $q->where(function ($inner): void {
                        $inner->whereRaw("LOWER(TRIM(name)) IN ('aiec', 'cleaning', 'aircraft cleaning')")
                            ->orWhereRaw("LOWER(TRIM(name)) LIKE '%aiec%'")
                            ->orWhereRaw("LOWER(TRIM(name)) LIKE '%clean%'");
                    });
                } else {
                    $q->where(function ($inner): void {
                        $inner->whereRaw("LOWER(TRIM(name)) IN ('cabin', 'cbm', 'cabin maintenance')")
                            ->orWhereRaw("LOWER(TRIM(name)) LIKE '%cabin%'");
                    });
                }
            });

        $rows = $query
            ->selectRaw('UPPER(TRIM(station)) as sta, COUNT(*) as mp_count')
            ->groupBy(DB::raw('UPPER(TRIM(station))'))
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $sta = strtoupper(trim((string) $row->sta));
            $cnt = (int) $row->mp_count;
            if ($sta !== '' && $cnt > 0) {
                $counts[$sta] = $cnt;
            }
        }

        return $counts;
    }

    /**
     * Count reported records per station for a given division and date.
     *
     * @return array<string, array<string, int>>
     */
    private function recordCountsByStation(string $division, string $date): array
    {
        return match ($division) {
            self::DIVISION_PAINTING => $this->paintingCountsByStation($date),
            self::DIVISION_AIEC => $this->aiecCountsByStation($date),
            default => $this->cbmCountsByStation($date),
        };
    }

    /**
     * @return array<string, array<string, int>>
     */
    private function cbmCountsByStation(string $date): array
    {
        $map = [];

        $add = function (?string $station, string $key, int $count) use (&$map): void {
            $sta = strtoupper(trim((string) $station));
            if ($sta === '' || $count <= 0) {
                return;
            }
            if (! isset($map[$sta])) {
                $map[$sta] = $this->emptyBreakdown(self::DIVISION_CBM);
            }
            $map[$sta][$key] += $count;
            $map[$sta]['total'] += $count;
        };

        $woRows = WoLog::query()
            ->where('is_submitted', true)
            ->where(function ($q) use ($date): void {
                $q->whereDate('date', $date)
                    ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', $date));
            })
            ->selectRaw("UPPER(TRIM(COALESCE(NULLIF(TRIM(act_station), ''), plan_station, ''))) as sta, COUNT(*) as cnt")
            ->groupBy('sta')
            ->get();
        foreach ($woRows as $r) {
            $add($r->sta, 'wo', (int) $r->cnt);
        }

        $dmiRows = DmiLog::query()
            ->where('is_submitted', true)
            ->where(function ($q) use ($date): void {
                $q->whereDate('date', $date)
                    ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', $date));
            })
            ->selectRaw("UPPER(TRIM(COALESCE(NULLIF(TRIM(act_station), ''), plan_station, ''))) as sta, COUNT(*) as cnt")
            ->groupBy('sta')
            ->get();
        foreach ($dmiRows as $r) {
            $add($r->sta, 'dmi', (int) $r->cnt);
        }

        $nsrdiRows = NsrdiLog::query()
            ->where('is_submitted', true)
            ->where(function ($q): void {
                $q->whereNull('category')
                    ->orWhereRaw("UPPER(TRIM(category)) != 'PAINTING'");
            })
            ->where(function ($q) use ($date): void {
                $q->whereDate('plan_date', $date)
                    ->orWhereDate('report_date', $date)
                    ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', $date));
            })
            ->selectRaw("UPPER(TRIM(COALESCE(NULLIF(TRIM(act_station), ''), plan_station, ''))) as sta, COUNT(*) as cnt")
            ->groupBy('sta')
            ->get();
        foreach ($nsrdiRows as $r) {
            $add($r->sta, 'nsrdi', (int) $r->cnt);
        }

        $cmlRows = CmlLog::query()
            ->withoutAfml()
            ->whereDate('date', $date)
            ->selectRaw("UPPER(TRIM(COALESCE(station, ''))) as sta, COUNT(*) as cnt")
            ->groupBy('sta')
            ->get();
        foreach ($cmlRows as $r) {
            $add($r->sta, 'cml', (int) $r->cnt);
        }

        $afmlRows = CmlLog::query()
            ->afml()
            ->whereDate('date', $date)
            ->selectRaw("UPPER(TRIM(COALESCE(station, ''))) as sta, COUNT(*) as cnt")
            ->groupBy('sta')
            ->get();
        foreach ($afmlRows as $r) {
            $add($r->sta, 'afml', (int) $r->cnt);
        }

        return $map;
    }

    /**
     * @return array<string, array<string, int>>
     */
    private function paintingCountsByStation(string $date): array
    {
        $map = [];

        $add = function (?string $station, string $key, int $count) use (&$map): void {
            $sta = strtoupper(trim((string) $station));
            if ($sta === '' || $count <= 0) {
                return;
            }
            if (! isset($map[$sta])) {
                $map[$sta] = $this->emptyBreakdown(self::DIVISION_PAINTING);
            }
            $map[$sta][$key] += $count;
            $map[$sta]['total'] += $count;
        };

        $nsrdiRows = NsrdiLog::query()
            ->where('is_submitted', true)
            ->whereRaw("UPPER(TRIM(COALESCE(category, ''))) = 'PAINTING'")
            ->where(function ($q) use ($date): void {
                $q->whereDate('plan_date', $date)
                    ->orWhereDate('report_date', $date)
                    ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', $date));
            })
            ->selectRaw("UPPER(TRIM(COALESCE(NULLIF(TRIM(act_station), ''), plan_station, ''))) as sta, COUNT(*) as cnt")
            ->groupBy('sta')
            ->get();
        foreach ($nsrdiRows as $r) {
            $add($r->sta, 'nsrdi', (int) $r->cnt);
        }

        $ppoRows = PpoSchedule::query()
            ->whereDate('plan_date', $date)
            ->selectRaw("UPPER(TRIM(COALESCE(station, ''))) as sta, COUNT(*) as cnt")
            ->groupBy('sta')
            ->get();
        foreach ($ppoRows as $r) {
            $add($r->sta, 'ppo', (int) $r->cnt);
        }

        return $map;
    }

    /**
     * @return array<string, array<string, int>>
     */
    private function aiecCountsByStation(string $date): array
    {
        $map = [];

        $rows = AircraftCleaning::aiec()
            ->whereDate('date', $date)
            ->selectRaw("UPPER(TRIM(COALESCE(station, ''))) as sta, COUNT(*) as cnt")
            ->groupBy('sta')
            ->get();

        foreach ($rows as $r) {
            $sta = strtoupper(trim((string) $r->sta));
            $cnt = (int) $r->cnt;
            if ($sta === '' || $cnt <= 0) {
                continue;
            }
            $map[$sta] = [
                'cleaning' => $cnt,
                'total' => $cnt,
            ];
        }

        return $map;
    }

    /**
     * Build compact per-Korhub STA daily report submission status (green = reported, red = not yet inputted)
     * for the Dashboard quick-reference card.
     *
     * @param  array<int, string>|null  $scopedStations
     * @return array{
     *     date: string,
     *     is_single_korhub: bool,
     *     total_stations: int,
     *     reported_count: int,
     *     missing_count: int,
     *     groups: array<int, array{
     *         korhub: string,
     *         total: int,
     *         reported: int,
     *         missing: int,
     *         stations: array<int, array{
     *             code: string,
     *             has_data: bool,
     *             total_records: int,
     *             summary: string
     *         }>
     *     }>
     * }
     */
    public function korhubReportingCard(
        ?User $user,
        ?string $date = null,
        ?string $selectedKorhub = null,
        ?array $scopedStations = null,
    ): array {
        $targetDate = trim((string) $date) !== '' ? trim((string) $date) : now()->toDateString();
        $cbmBySta = $this->cbmCountsByStation($targetDate);
        $paintingBySta = $this->paintingCountsByStation($targetDate);
        $aiecBySta = $this->aiecCountsByStation($targetDate);

        $korhubMap = $this->resolveKorhubStationGroups($user, $selectedKorhub, $scopedStations);

        $groups = [];
        $grandTotal = 0;
        $grandReported = 0;
        $grandMissing = 0;

        foreach ($korhubMap as $korhubName => $stationCodes) {
            $isPaintingHub = $korhubName === RoleHelper::KORHUB_PAINTING;
            $stations = [];
            $groupReported = 0;
            $groupMissing = 0;

            foreach ($stationCodes as $rawCode) {
                $code = strtoupper(trim((string) $rawCode));
                if ($code === '') {
                    continue;
                }

                if ($isPaintingHub) {
                    $pTotal = (int) ($paintingBySta[$code]['total'] ?? 0);
                    $hasData = $pTotal > 0;
                    $totalRecords = $pTotal;
                    $summary = $hasData ? "Sudah Input Painting ({$pTotal} data)" : 'Belum Input Laporan Painting';
                } else {
                    $cTotal = (int) ($cbmBySta[$code]['total'] ?? 0);
                    $aTotal = (int) ($aiecBySta[$code]['total'] ?? 0);
                    $pTotal = (int) ($paintingBySta[$code]['total'] ?? 0);
                    $totalRecords = $cTotal + $aTotal + $pTotal;
                    $hasData = $totalRecords > 0;

                    $parts = array_filter([
                        $cTotal > 0 ? "CBM: {$cTotal}" : null,
                        $aTotal > 0 ? "AIEC: {$aTotal}" : null,
                        $pTotal > 0 ? "Painting: {$pTotal}" : null,
                    ]);
                    $summary = $hasData
                        ? 'Sudah Input ('.implode(', ', $parts).')'
                        : 'Belum Input Laporan';
                }

                if ($hasData) {
                    $groupReported++;
                    $grandReported++;
                } else {
                    $groupMissing++;
                    $grandMissing++;
                }
                $grandTotal++;

                $stations[] = [
                    'code' => $code,
                    'has_data' => $hasData,
                    'total_records' => $totalRecords,
                    'summary' => $summary,
                ];
            }

            if ($stations !== []) {
                $groups[] = [
                    'korhub' => $korhubName,
                    'total' => count($stations),
                    'reported' => $groupReported,
                    'missing' => $groupMissing,
                    'stations' => $stations,
                ];
            }
        }

        return [
            'date' => $targetDate,
            'is_single_korhub' => count($groups) === 1,
            'total_stations' => $grandTotal,
            'reported_count' => $grandReported,
            'missing_count' => $grandMissing,
            'groups' => $groups,
        ];
    }

    /**
     * Build a compact national green/red STA reporting overview across all active Korhubs
     * for General / Manager oversight without altering korhubReportingCard()'s default empty result.
     *
     * @return array{
     *     date: string,
     *     total_stations: int,
     *     reported_count: int,
     *     missing_count: int,
     *     stations: array<int, array{
     *         code: string,
     *         korhub: string,
     *         has_data: bool,
     *         total_records: int,
     *         summary: string
     *     }>
     * }
     */
    public function nationalReportingOverview(?string $date = null): array
    {
        $targetDate = trim((string) $date) !== '' ? trim((string) $date) : now()->toDateString();
        $cbmBySta = $this->cbmCountsByStation($targetDate);
        $aiecBySta = $this->aiecCountsByStation($targetDate);
        $paintingBySta = $this->paintingCountsByStation($targetDate);

        $korhubMap = CbmStation::korhubStationMap();
        $seen = [];
        $stations = [];
        $reportedCount = 0;
        $missingCount = 0;

        foreach ($korhubMap as $korhubName => $stationCodes) {
            if ($korhubName === RoleHelper::KORHUB_PAINTING) {
                continue;
            }

            foreach ($stationCodes as $rawCode) {
                $code = strtoupper(trim((string) $rawCode));
                if ($code === '' || isset($seen[$code])) {
                    continue;
                }
                $seen[$code] = true;

                $cTotal = (int) ($cbmBySta[$code]['total'] ?? 0);
                $aTotal = (int) ($aiecBySta[$code]['total'] ?? 0);
                $pTotal = (int) ($paintingBySta[$code]['total'] ?? 0);
                $totalRecords = $cTotal + $aTotal + $pTotal;
                $hasData = $totalRecords > 0;

                $parts = array_filter([
                    $cTotal > 0 ? "CBM: {$cTotal}" : null,
                    $aTotal > 0 ? "AIEC: {$aTotal}" : null,
                    $pTotal > 0 ? "Painting: {$pTotal}" : null,
                ]);
                $summary = $hasData
                    ? 'Sudah Input ('.implode(', ', $parts).')'
                    : 'Belum Input Laporan';

                if ($hasData) {
                    $reportedCount++;
                } else {
                    $missingCount++;
                }

                $stations[] = [
                    'code' => $code,
                    'korhub' => $korhubName,
                    'has_data' => $hasData,
                    'total_records' => $totalRecords,
                    'summary' => $summary,
                ];
            }
        }

        usort($stations, static function (array $a, array $b): int {
            if ($a['has_data'] !== $b['has_data']) {
                return $a['has_data'] ? 1 : -1;
            }

            return strcmp($a['code'], $b['code']);
        });

        return [
            'date' => $targetDate,
            'total_stations' => count($stations),
            'reported_count' => $reportedCount,
            'missing_count' => $missingCount,
            'stations' => $stations,
        ];
    }

    /**
     * Resolve ONLY the Korhub / stations handled by the logged-in user (or explicitly selected Korhub filter).
     * Never dumps all 8 Korhubs when no specific Korhub applies.
     *
     * @param  array<int, string>|null  $scopedStations
     * @return array<string, array<int, string>>
     */
    private function resolveKorhubStationGroups(
        ?User $user,
        ?string $selectedKorhub,
        ?array $scopedStations,
    ): array {
        $korhubMap = CbmStation::korhubStationMap();
        $chosen = trim((string) $selectedKorhub);
        if ($chosen !== '' && isset($korhubMap[$chosen])) {
            return [$chosen => $korhubMap[$chosen]];
        }

        // Always prioritize the user's own assigned Korhub(s) — via Role or ToolPicAssignment
        $userKorhubs = CbmStation::korhubsForUser($user);
        if (! empty($userKorhubs)) {
            $map = [];
            foreach ($userKorhubs as $kh) {
                if (isset($korhubMap[$kh])) {
                    $map[$kh] = $korhubMap[$kh];
                }
            }
            if ($map !== []) {
                return $map;
            }
        }

        // Fallback for non-Korhub users who still have an explicit station scope (e.g. PIC Out Sta A/B)
        if ($scopedStations !== null && $scopedStations !== []) {
            $upperAllowed = array_values(array_unique(array_filter(array_map(
                static fn ($s): string => strtoupper(trim((string) $s)),
                $scopedStations
            ))));

            if ($upperAllowed !== []) {
                return ['STA Scope' => $upperAllowed];
            }
        }

        return [];
    }

    /**
     * @return array<string, int>
     */
    private function emptyBreakdown(string $division): array
    {
        return match ($division) {
            self::DIVISION_PAINTING => ['nsrdi' => 0, 'ppo' => 0, 'total' => 0],
            self::DIVISION_AIEC => ['cleaning' => 0, 'total' => 0],
            default => ['wo' => 0, 'dmi' => 0, 'nsrdi' => 0, 'cml' => 0, 'afml' => 0, 'total' => 0],
        };
    }
}
