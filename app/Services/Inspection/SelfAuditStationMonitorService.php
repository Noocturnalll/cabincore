<?php

namespace App\Services\Inspection;

use App\Models\CbmStation;
use App\Models\SelfAudit;
use App\Services\Kpi\NsrdiPivotService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Builds daily or multi-day STA compliance monitoring data for Self Audit,
 * flagging stations without any Self Audit entry on a given date.
 */
class SelfAuditStationMonitorService
{
    public const MAX_RANGE_DAYS = 31;

    /**
     * @param  array<int, string>|null  $allowedStations
     * @return array{
     *     date_from: string,
     *     date_to: string,
     *     division: string,
     *     audit_type: string,
     *     status_filter: string,
     *     dates: array<int, array{
     *         date: string,
     *         short: string,
     *         day: string,
     *         reported_count: int,
     *         missing_count: int,
     *         reported_stations: array<int, string>,
     *         missing_stations: array<int, string>
     *     }>,
     *     stations: array<int, array{
     *         code: string,
     *         name: string,
     *         days: array<string, array{count: int, findings: int, has_data: bool}>,
     *         reported_days: int,
     *         missing_days: int,
     *         total_audits: int,
     *         total_findings: int,
     *         compliance_pct: float
     *     }>,
     *     filtered_stations: array<int, array{
     *         code: string,
     *         name: string,
     *         days: array<string, array{count: int, findings: int, has_data: bool}>,
     *         reported_days: int,
     *         missing_days: int,
     *         total_audits: int,
     *         total_findings: int,
     *         compliance_pct: float
     *     }>,
     *     summary: array{
     *         total_stations: int,
     *         total_days: int,
     *         total_slots: int,
     *         reported_slots: int,
     *         missing_slots: int,
     *         compliance_pct: float,
     *         stations_with_data: int,
     *         stations_with_missing: int,
     *         stations_fully_compliant: int
     *     },
     *     copy_text: string
     * }
     */
    public function build(
        string $dateFrom,
        string $dateTo,
        string $division = '',
        string $auditType = '',
        ?array $allowedStations = null,
        string $statusFilter = 'all'
    ): array {
        [$from, $to] = $this->normalizeRange($dateFrom, $dateTo);
        $fromStr = $from->toDateString();
        $toStr = $to->toDateString();
        $divisionNorm = strtoupper(trim($division));
        $auditTypeNorm = strtolower(trim($auditType));
        $statusNorm = in_array($statusFilter, ['all', 'reported', 'missing'], true) ? $statusFilter : 'all';

        $dateStrings = [];
        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $dateStrings[] = $cursor->toDateString();
            $cursor->addDay();
        }

        $stationList = $this->resolveStations($divisionNorm, $allowedStations);
        $counts = $this->fetchCountsByStationAndDate(
            $fromStr,
            $toStr,
            $divisionNorm,
            $auditTypeNorm,
            $allowedStations
        );

        $stations = [];
        $reportedSlots = 0;
        $missingSlots = 0;
        $stationsWithData = 0;
        $stationsWithMissing = 0;
        $stationsFullyCompliant = 0;

        $perDateReported = array_fill_keys($dateStrings, []);
        $perDateMissing = array_fill_keys($dateStrings, []);

        $totalDays = count($dateStrings);

        foreach ($stationList as $sta) {
            $code = $sta['code'];
            $days = [];
            $reportedDays = 0;
            $missingDays = 0;
            $totalAudits = 0;
            $totalFindings = 0;

            foreach ($dateStrings as $ds) {
                $entry = $counts[$code][$ds] ?? ['count' => 0, 'findings' => 0];
                $count = (int) $entry['count'];
                $findings = (int) $entry['findings'];
                $hasData = $count > 0;

                $days[$ds] = [
                    'count' => $count,
                    'findings' => $findings,
                    'has_data' => $hasData,
                ];

                if ($hasData) {
                    $reportedDays++;
                    $reportedSlots++;
                    $totalAudits += $count;
                    $totalFindings += $findings;
                    $perDateReported[$ds][] = $code;
                } else {
                    $missingDays++;
                    $missingSlots++;
                    $perDateMissing[$ds][] = $code;
                }
            }

            if ($reportedDays > 0) {
                $stationsWithData++;
            }
            if ($missingDays > 0) {
                $stationsWithMissing++;
            } elseif ($totalDays > 0) {
                $stationsFullyCompliant++;
            }

            $compliancePct = $totalDays > 0 ? round(($reportedDays / $totalDays) * 100, 1) : 0.0;

            $stations[] = [
                'code' => $code,
                'name' => $sta['name'],
                'days' => $days,
                'reported_days' => $reportedDays,
                'missing_days' => $missingDays,
                'total_audits' => $totalAudits,
                'total_findings' => $totalFindings,
                'compliance_pct' => $compliancePct,
            ];
        }

        $dates = [];
        foreach ($dateStrings as $ds) {
            $dt = Carbon::parse($ds);
            $reportedForDate = $perDateReported[$ds] ?? [];
            $missingForDate = $perDateMissing[$ds] ?? [];
            $dates[] = [
                'date' => $ds,
                'short' => $dt->format('d M'),
                'day' => $dt->format('D'),
                'reported_count' => count($reportedForDate),
                'missing_count' => count($missingForDate),
                'reported_stations' => $reportedForDate,
                'missing_stations' => $missingForDate,
            ];
        }

        $filteredStations = array_values(array_filter($stations, static function (array $row) use ($statusNorm): bool {
            if ($statusNorm === 'reported') {
                return $row['reported_days'] > 0;
            }
            if ($statusNorm === 'missing') {
                return $row['missing_days'] > 0;
            }

            return true;
        }));

        $totalStations = count($stations);
        $totalSlots = $totalStations * $totalDays;
        $overallPct = $totalSlots > 0 ? round(($reportedSlots / $totalSlots) * 100, 1) : 0.0;

        $summary = [
            'total_stations' => $totalStations,
            'total_days' => $totalDays,
            'total_slots' => $totalSlots,
            'reported_slots' => $reportedSlots,
            'missing_slots' => $missingSlots,
            'compliance_pct' => $overallPct,
            'stations_with_data' => $stationsWithData,
            'stations_with_missing' => $stationsWithMissing,
            'stations_fully_compliant' => $stationsFullyCompliant,
        ];

        $copyText = $this->buildCopyText($fromStr, $toStr, $divisionNorm, $auditTypeNorm, $dates, $summary);

        return [
            'date_from' => $fromStr,
            'date_to' => $toStr,
            'division' => $divisionNorm,
            'audit_type' => $auditTypeNorm,
            'status_filter' => $statusNorm,
            'dates' => $dates,
            'stations' => $stations,
            'filtered_stations' => $filteredStations,
            'summary' => $summary,
            'copy_text' => $copyText,
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function normalizeRange(string $dateFrom, string $dateTo): array
    {
        $fallback = now()->toDateString();
        $from = $this->parseDateOrFallback($dateFrom, $fallback);
        $to = $this->parseDateOrFallback($dateTo, $from->toDateString());

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        if ($from->diffInDays($to) >= self::MAX_RANGE_DAYS) {
            $from = $to->copy()->subDays(self::MAX_RANGE_DAYS - 1);
        }

        return [$from->startOfDay(), $to->startOfDay()];
    }

    private function parseDateOrFallback(string $value, string $fallback): Carbon
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return Carbon::parse($fallback)->startOfDay();
        }

        try {
            return Carbon::parse($trimmed)->startOfDay();
        } catch (\Throwable) {
            return Carbon::parse($fallback)->startOfDay();
        }
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     * @return array<int, array{code: string, name: string}>
     */
    private function resolveStations(string $division, ?array $allowedStations): array
    {
        $allowedClean = null;
        if ($allowedStations !== null) {
            $allowedClean = array_values(array_unique(array_filter(array_map(
                static fn (string $s): string => strtoupper(trim($s)),
                $allowedStations
            ), static fn (string $s): bool => $s !== '' && $s !== '__NO_STATION__')));

            if ($allowedClean === []) {
                return [];
            }
        }

        $rows = [];

        if (Schema::hasTable('cbm_stations') && CbmStation::query()->where('status', 'Aktif')->exists()) {
            $query = CbmStation::query()->where('status', 'Aktif');

            if ($division === 'CBM' && Schema::hasColumn('cbm_stations', 'has_cbm')) {
                $query->where('has_cbm', true);
            } elseif ($division === 'AIEC' && Schema::hasColumn('cbm_stations', 'has_aiec')) {
                $query->where('has_aiec', true);
            } elseif ($division === 'PAINTING' && Schema::hasColumn('cbm_stations', 'is_painting_hub')) {
                $query->where('is_painting_hub', true);
            }

            if ($allowedClean !== null) {
                $placeholders = implode(', ', array_fill(0, count($allowedClean), '?'));
                $query->whereRaw("UPPER(TRIM(station_code)) IN ({$placeholders})", $allowedClean);
            }

            foreach ($query->get(['station_code', 'station_name']) as $sta) {
                $code = strtoupper(trim((string) $sta->station_code));
                if ($code === '') {
                    continue;
                }
                $name = trim((string) ($sta->station_name ?? ''));
                $rows[$code] = [
                    'code' => $code,
                    'name' => $name !== '' ? $name : $code,
                ];
            }
        } else {
            $dbQuery = SelfAudit::query()
                ->whereNotNull('station')
                ->where('station', '!=', '');

            if ($allowedClean !== null) {
                $placeholders = implode(', ', array_fill(0, count($allowedClean), '?'));
                $dbQuery->whereRaw("UPPER(TRIM(station)) IN ({$placeholders})", $allowedClean);
            }

            foreach ($dbQuery->distinct()->pluck('station') as $staCode) {
                $code = strtoupper(trim((string) $staCode));
                if ($code === '') {
                    continue;
                }
                $rows[$code] = [
                    'code' => $code,
                    'name' => $code,
                ];
            }

            if ($allowedClean !== null) {
                foreach ($allowedClean as $code) {
                    if (! isset($rows[$code])) {
                        $rows[$code] = [
                            'code' => $code,
                            'name' => $code,
                        ];
                    }
                }
            }
        }

        $orderMap = array_flip(NsrdiPivotService::STATION_ORDER);
        $list = array_values($rows);
        usort($list, static function (array $a, array $b) use ($orderMap): int {
            $idxA = $orderMap[$a['code']] ?? PHP_INT_MAX;
            $idxB = $orderMap[$b['code']] ?? PHP_INT_MAX;
            if ($idxA !== $idxB) {
                return $idxA <=> $idxB;
            }

            return strcmp($a['code'], $b['code']);
        });

        return $list;
    }

    /**
     * @param  array<int, string>|null  $allowedStations
     * @return array<string, array<string, array{count: int, findings: int}>>
     */
    private function fetchCountsByStationAndDate(
        string $fromStr,
        string $toStr,
        string $division,
        string $auditType,
        ?array $allowedStations
    ): array {
        if (! Schema::hasTable('self_audits')) {
            return [];
        }

        $query = SelfAudit::query()
            ->whereDate('plan_date', '>=', $fromStr)
            ->whereDate('plan_date', '<=', $toStr)
            ->whereNotNull('station')
            ->where('station', '!=', '');

        if ($division !== '') {
            $query->whereRaw('UPPER(TRIM(schedule_type)) = ?', [$division]);
        }

        if ($auditType === SelfAudit::TYPE_ROOM) {
            $query->where('audit_type', SelfAudit::TYPE_ROOM);
        } elseif ($auditType === SelfAudit::TYPE_AIRCRAFT) {
            $query->where(static function ($sub): void {
                $sub->whereNull('audit_type')
                    ->orWhere('audit_type', SelfAudit::TYPE_AIRCRAFT);
            });
        }

        if ($allowedStations !== null) {
            $clean = array_values(array_unique(array_filter(array_map(
                static fn (string $s): string => strtoupper(trim($s)),
                $allowedStations
            ), static fn (string $s): bool => $s !== '' && $s !== '__NO_STATION__')));

            if ($clean === []) {
                return [];
            }

            $placeholders = implode(', ', array_fill(0, count($clean), '?'));
            $query->whereRaw("UPPER(TRIM(station)) IN ({$placeholders})", $clean);
        }

        $rows = $query
            ->selectRaw('UPPER(TRIM(station)) as sta, DATE(plan_date) as audit_date, COUNT(*) as audit_count, COALESCE(SUM(total_published_findings), 0) as findings_count')
            ->groupByRaw('UPPER(TRIM(station)), DATE(plan_date)')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $sta = strtoupper(trim((string) $row->sta));
            $date = substr(trim((string) $row->audit_date), 0, 10);
            if ($sta === '' || $date === '') {
                continue;
            }
            $map[$sta][$date] = [
                'count' => (int) $row->audit_count,
                'findings' => (int) $row->findings_count,
            ];
        }

        return $map;
    }

    /**
     * @param  array<int, array{date: string, short: string, day: string, reported_count: int, missing_count: int, reported_stations: array<int, string>, missing_stations: array<int, string>}>  $dates
     * @param  array{total_stations: int, total_days: int, total_slots: int, reported_slots: int, missing_slots: int, compliance_pct: float}  $summary
     */
    private function buildCopyText(
        string $fromStr,
        string $toStr,
        string $division,
        string $auditType,
        array $dates,
        array $summary
    ): string {
        $periodLabel = $fromStr === $toStr
            ? Carbon::parse($fromStr)->format('d M Y')
            : Carbon::parse($fromStr)->format('d M Y').' - '.Carbon::parse($toStr)->format('d M Y');

        $divLabel = $division !== '' ? $division : 'Semua Divisi';
        $typeLabel = match ($auditType) {
            SelfAudit::TYPE_ROOM => 'Room',
            SelfAudit::TYPE_AIRCRAFT => 'Aircraft',
            default => 'Aircraft & Room',
        };

        $lines = [
            'Monitoring Self Audit STA',
            'Periode: '.$periodLabel,
            'Divisi: '.$divLabel.' | Jenis: '.$typeLabel,
            'Kepatuhan: '.$summary['reported_slots'].'/'.$summary['total_slots'].' slot | '.$summary['compliance_pct'].'%',
            '',
        ];

        $anyMissing = false;
        foreach ($dates as $d) {
            $dateTitle = Carbon::parse($d['date'])->format('d M Y');
            if ($d['missing_count'] > 0) {
                $anyMissing = true;
                $lines[] = '- '.$dateTitle.' belum self audit: '.implode(', ', $d['missing_stations']);
            } else {
                $lines[] = '- '.$dateTitle.': semua STA sudah self audit';
            }
        }

        if (! $anyMissing && $summary['total_stations'] > 0) {
            $lines[] = '';
            $lines[] = 'Semua STA sudah melaksanakan self audit pada periode ini.';
        }

        return implode("\n", $lines);
    }
}
