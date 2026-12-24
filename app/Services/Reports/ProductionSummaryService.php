<?php

namespace App\Services\Reports;

use App\Models\Airport;
use App\Models\CapacityStation;
use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\WoLog;
use App\Services\Kpi\NsrdiPivotService;
use App\Support\TaskStation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ProductionSummaryService
{
    /**
     * Discover the latest operational report date present in the database.
     * Defaults to yesterday (H-1) if no data or if today is not closed yet.
     */
    public function getLatestReportDate(): string
    {
        $dmiMax = DmiLog::max('date');
        $woMax = WoLog::max('date');
        $nsrdiMax = NsrdiLog::max('plan_date') ?: NsrdiLog::max('report_date');
        $cmlMax = CmlLog::max('date');

        $dates = array_filter([$dmiMax, $woMax, $nsrdiMax, $cmlMax]);
        if (! empty($dates)) {
            $maxRaw = max($dates);
            try {
                $carbon = Carbon::parse($maxRaw);
                // If max date in db is in the future, cap at yesterday
                if ($carbon->isAfter(now())) {
                    return now()->subDay()->toDateString();
                }

                return $carbon->toDateString();
            } catch (\Throwable) {
                // fallback
            }
        }

        return now()->hour >= 18 ? now()->toDateString() : now()->subDay()->toDateString();
    }

    /**
     * Resolve date range based on preset.
     *
     * @return array{0: string, 1: string, 2: int, 3: string} [startStr, endStr, daysCount, label]
     */
    public function resolveDateRange(string $preset, ?string $customStart = null, ?string $customEnd = null): array
    {
        $latestDate = $this->getLatestReportDate();
        $latestCarbon = Carbon::parse($latestDate);

        switch ($preset) {
            case 'daily':
                $start = $customStart ? Carbon::parse($customStart) : $latestCarbon->copy();
                $end = $start->copy();
                $label = 'Harian ('.$start->translatedFormat('d M Y').')';
                break;

            case 'today':
                $start = now()->startOfDay();
                $end = now()->startOfDay();
                $label = 'Hari Ini ('.$start->translatedFormat('d M Y').')';
                break;

            case 'yesterday':
                $start = now()->subDay()->startOfDay();
                $end = now()->subDay()->startOfDay();
                $label = 'Kemarin ('.$start->translatedFormat('d M Y').')';
                break;

            case 'weekly':
                $start = $customStart ? Carbon::parse($customStart) : now()->copy()->startOfWeek();
                $end = $customEnd ? Carbon::parse($customEnd) : now()->copy()->endOfWeek();
                $label = 'Weekly · '.$start->format('d M').' - '.$end->format('d M Y');
                break;

            case 'quarterly':
                $ref = $customStart ? Carbon::parse($customStart) : $latestCarbon->copy();
                $start = $customStart ? Carbon::parse($customStart) : $ref->copy()->startOfQuarter();
                $end = $customEnd ? Carbon::parse($customEnd) : $ref->copy()->endOfQuarter();
                $label = 'Q'.$start->quarter.' '.$start->year.' · '.$start->format('d M').' - '.$end->format('d M Y');
                break;

            case 'yearly':
                $ref = $customStart ? Carbon::parse($customStart) : $latestCarbon->copy();
                $start = $customStart ? Carbon::parse($customStart) : $ref->copy()->startOfYear();
                $end = $customEnd ? Carbon::parse($customEnd) : $ref->copy()->endOfYear();
                $label = 'Full Year '.$start->year.' · '.$start->format('d M').' - '.$end->format('d M Y');
                break;

            case 'monthly':
            default:
                $start = $customStart ? Carbon::parse($customStart) : now()->copy()->startOfMonth();
                $end = $customEnd ? Carbon::parse($customEnd) : now()->startOfDay();
                $label = 'Monthly · '.$start->format('d M').' - '.$end->format('d M Y');
                break;

            case 'custom':
                $start = $customStart ? Carbon::parse($customStart) : now()->copy()->startOfMonth();
                $end = $customEnd ? Carbon::parse($customEnd) : now()->startOfDay();
                $label = 'Rentang Custom ('.$start->translatedFormat('d M Y').' - '.$end->translatedFormat('d M Y').')';
                break;
        }

        $startStr = $start->toDateString();
        $endStr = $end->toDateString();
        $daysCount = max(1, (int) $start->diffInDays($end) + 1);

        return [$startStr, $endStr, $daysCount, $label];
    }

    /**
     * Filter a collection of log rows to strictly allowed standard stations using TaskStation.
     *
     * @param  array<int, string>  $allowedStations
     */
    private function filterStandardStations(Collection $logs, array $allowedStations): Collection
    {
        if ($allowedStations === []) {
            return collect();
        }

        return $logs->filter(fn ($r) => in_array(TaskStation::of($r), $allowedStations, true))->values();
    }

    /**
     * Build consolidated and stream-by-stream production summary report.
     *
     * @param  string|array<int, string>|null  $filterStation
     * @return array<string, mixed>
     */
    public function getSummaryReport(
        string $preset = 'daily',
        ?string $customStart = null,
        ?string $customEnd = null,
        string|array|null $filterStation = null
    ): array {
        [$startStr, $endStr, $daysCount, $periodLabel] = $this->resolveDateRange($preset, $customStart, $customEnd);

        $filterStations = null;
        if (is_array($filterStation)) {
            $filterStations = array_values(array_unique(array_filter(array_map(
                static fn ($s): string => strtoupper(trim((string) $s)),
                $filterStation
            ))));
        } elseif (is_string($filterStation) && trim($filterStation) !== '') {
            $filterStations = [strtoupper(trim($filterStation))];
        }

        $allowedStandardStations = NsrdiPivotService::masterStations($filterStations);

        $applyStationFilter = static function ($query, ?array $stations, bool $hasDja = true): void {
            if ($stations === null) {
                return;
            }
            if ($stations === []) {
                $query->whereRaw('1 = 0');

                return;
            }
            if ($hasDja) {
                $query->where(function ($q) use ($stations): void {
                    $q->whereIn('act_station', $stations)
                        ->orWhereIn('plan_station', $stations)
                        ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereIn('station', $stations));
                });

                return;
            }
            $query->whereIn('station', $stations);
        };

        // ----------------------------------------------------
        // 1. QUERY CORE STREAMS
        // ----------------------------------------------------

        // A. NSRDI (CBM & General Cabin) — strict 18 standard stations + non-IRR
        $nsrdiQ = NsrdiLog::where('is_submitted', true)
            ->where(function ($q) {
                $q->where('category', 'CBM')->orWhereNull('category');
            })
            ->where(function ($q) {
                $q->whereNull('hold_reason_category')
                    ->orWhereRaw("UPPER(TRIM(hold_reason_category)) <> 'IRR'");
            })
            ->where(function ($q) {
                $q->whereNull('code_open')
                    ->orWhereRaw("UPPER(TRIM(code_open)) <> 'IRR'");
            })
            ->where(function ($q) use ($startStr, $endStr) {
                $q->where(fn ($x) => $x->whereDate('plan_date', '>=', $startStr)->whereDate('plan_date', '<=', $endStr))
                    ->orWhere(fn ($x) => $x->whereDate('report_date', '>=', $startStr)->whereDate('report_date', '<=', $endStr))
                    ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', '>=', $startStr)->whereDate('date', '<=', $endStr));
            });
        $applyStationFilter($nsrdiQ, $filterStations, true);
        $nsrdi = $this->filterStandardStations($nsrdiQ->with('dailyJobAssignment')->get(), $allowedStandardStations);

        // B. WO (Work Orders) — strict 18 standard stations + non-IRR
        $woQ = WoLog::where('is_submitted', true)
            ->where(function ($q) {
                $q->whereNull('hold_reason_category')
                    ->orWhereRaw("UPPER(TRIM(hold_reason_category)) <> 'IRR'");
            })
            ->where(function ($q) {
                $q->whereNull('code_open')
                    ->orWhereRaw("UPPER(TRIM(code_open)) <> 'IRR'");
            })
            ->where(function ($q) use ($startStr, $endStr) {
                $q->where(fn ($x) => $x->whereDate('date', '>=', $startStr)->whereDate('date', '<=', $endStr))
                    ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', '>=', $startStr)->whereDate('date', '<=', $endStr));
            });
        $applyStationFilter($woQ, $filterStations, true);
        $wo = $this->filterStandardStations($woQ->with('dailyJobAssignment')->get(), $allowedStandardStations);

        // C. DMI — strict 18 standard stations + non-IRR
        $dmiQ = DmiLog::where('is_submitted', true)
            ->where(function ($q) {
                $q->whereNull('hold_reason_category')
                    ->orWhereRaw("UPPER(TRIM(hold_reason_category)) <> 'IRR'");
            })
            ->where(function ($q) use ($startStr, $endStr) {
                $q->where(fn ($x) => $x->whereDate('date', '>=', $startStr)->whereDate('date', '<=', $endStr))
                    ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', '>=', $startStr)->whereDate('date', '<=', $endStr));
            });
        $applyStationFilter($dmiQ, $filterStations, true);
        $dmi = $this->filterStandardStations($dmiQ->with('dailyJobAssignment')->get(), $allowedStandardStations);

        // D. CML (Cabin Maintenance Log)
        $cmlQ = CmlLog::where('kind', 'CML')
            ->whereDate('date', '>=', $startStr)
            ->whereDate('date', '<=', $endStr);
        $applyStationFilter($cmlQ, $filterStations, false);
        $cml = $cmlQ->get();

        // E. DBI (Deep Beautification Interior) from cml_logs where kind = 'DBI'
        $dbiQ = CmlLog::where('kind', 'DBI')
            ->whereDate('date', '>=', $startStr)
            ->whereDate('date', '<=', $endStr);
        $applyStationFilter($dbiQ, $filterStations, false);
        $dbi = $dbiQ->get();

        // ----------------------------------------------------
        // 2. STATIONS LIST FOR MATRIX
        // ----------------------------------------------------
        $activeAirports = Airport::where('status', 'Aktif')->orderBy('kode')->pluck('kode')
            ->map(fn ($k) => strtoupper(trim((string) $k)))
            ->filter()
            ->all();
        $allAirports = array_values(array_unique(array_merge(
            NsrdiPivotService::STATION_ORDER,
            $activeAirports,
            $filterStations ?? []
        )));

        // Airport names for readable labels
        $airportNames = Airport::pluck('nama', 'kode')->all();

        // Daily NSRDI closed target aligned with Core-4 AOC & 18 standard stations (55 when unscoped)
        $dailyTarget = NsrdiPivotService::dailyGroupTarget($filterStations);
        $periodTargetTotal = $dailyTarget * $daysCount;
        $staDailyTargets = NsrdiPivotService::stationDailyTargets($filterStations);
        $stationFilterLabel = $filterStations === null
            ? null
            : (count($filterStations) === 1 ? $filterStations[0] : implode(', ', $filterStations));

        // Station capacity profiles from CapacityStation
        $stationProfiles = CapacityStation::all()->keyBy('station_code');

        // ----------------------------------------------------
        // 3. STREAM-SPECIFIC CALCULATIONS
        // ----------------------------------------------------

        // --- WO METRICS ---
        $woTotal = $wo->count();
        $woClosed = $wo->filter(fn ($r) => strcasecmp((string) $r->status, 'Closed') === 0)->count();
        $woOpen = $woTotal - $woClosed;
        $woRate = $woTotal > 0 ? round(($woClosed / $woTotal) * 100, 1) : 0.0;
        $woPlanned = $wo->whereNotNull('dja_id')->count();
        $woUnplanned = $woTotal - $woPlanned;
        $woMatchingRate = $woTotal > 0 ? round(($woPlanned / $woTotal) * 100, 1) : 0.0;
        $woManHours = round((float) $wo->sum('man_hour'), 1);

        // --- DMI METRICS ---
        $dmiTotal = $dmi->count();
        $dmiClosed = $dmi->filter(fn ($r) => strcasecmp((string) $r->status, 'Closed') === 0)->count();
        $dmiOpen = $dmiTotal - $dmiClosed;
        $dmiRate = $dmiTotal > 0 ? round(($dmiClosed / $dmiTotal) * 100, 1) : 0.0;
        $dmiPlanned = $dmi->whereNotNull('dja_id')->count();
        $dmiUnplanned = $dmiTotal - $dmiPlanned;
        $dmiMatchingRate = $dmiTotal > 0 ? round(($dmiPlanned / $dmiTotal) * 100, 1) : 0.0;

        // --- NSRDI METRICS ---
        $nsrdiTotal = $nsrdi->count();
        $nsrdiClosed = $nsrdi->filter(fn ($r) => strcasecmp((string) $r->status, 'Closed') === 0)->count();
        $nsrdiOpen = $nsrdiTotal - $nsrdiClosed;
        $nsrdiRate = $nsrdiTotal > 0 ? round(($nsrdiClosed / $nsrdiTotal) * 100, 1) : 0.0;
        $nsrdiPlanned = $nsrdi->whereNotNull('dja_id')->count();
        $nsrdiUnplanned = $nsrdiTotal - $nsrdiPlanned;
        $nsrdiMatchingRate = $nsrdiTotal > 0 ? round(($nsrdiPlanned / $nsrdiTotal) * 100, 1) : 0.0;
        $nsrdiTargetAchievement = $periodTargetTotal > 0 ? round(($nsrdiClosed / $periodTargetTotal) * 100, 1) : 0.0;

        // --- CML METRICS ---
        $cmlTotal = $cml->count();
        $cmlClosed = $cml->filter(fn ($r) => strcasecmp((string) $r->status, 'Closed') === 0)->count();
        $cmlOpen = $cmlTotal - $cmlClosed;
        $cmlRate = $cmlTotal > 0 ? round(($cmlClosed / $cmlTotal) * 100, 1) : 0.0;
        $cmlManHours = round((float) $cml->sum('man_hour'), 1);

        // --- DBI METRICS ---
        $dbiTotal = $dbi->count();
        $dbiClosed = $dbi->filter(fn ($r) => strcasecmp((string) $r->status, 'Closed') === 0)->count();
        $dbiOpen = $dbiTotal - $dbiClosed;
        $dbiRate = $dbiTotal > 0 ? round(($dbiClosed / $dbiTotal) * 100, 1) : 0.0;
        $dbiManHours = round((float) $dbi->sum('man_hour'), 1);

        // ----------------------------------------------------
        // 4. CONSOLIDATED (GABUNG) KPIS
        // ----------------------------------------------------
        $totalProduction = $nsrdiTotal + $woTotal + $dmiTotal + $cmlTotal + $dbiTotal;
        $totalClosed = $nsrdiClosed + $woClosed + $dmiClosed + $cmlClosed + $dbiClosed;
        $totalOpen = $totalProduction - $totalClosed;
        $globalClosureRate = $totalProduction > 0 ? round(($totalClosed / $totalProduction) * 100, 1) : 0.0;

        $totalPlanned = $nsrdiPlanned + $woPlanned + $dmiPlanned;
        $totalUnplanned = $nsrdiUnplanned + $woUnplanned + $dmiUnplanned + $cmlTotal + $dbiTotal;
        $globalMatchingRate = ($totalPlanned + $totalUnplanned) > 0
            ? round(($totalPlanned / ($totalPlanned + $totalUnplanned)) * 100, 1)
            : 0.0;

        $totalManHours = round($woManHours + $cmlManHours + $dbiManHours, 1);

        // ----------------------------------------------------
        // 5. PER-STATION DETAILED MATRICES
        // ----------------------------------------------------
        $consolidatedStationMatrix = [];
        $woStationMatrix = [];
        $dmiStationMatrix = [];
        $nsrdiStationMatrix = [];
        $cmlStationMatrix = [];
        $dbiStationMatrix = [];
        $capacityStationMatrix = [];

        foreach ($allAirports as $code) {
            $sta = strtoupper(trim($code));
            if ($filterStations !== null && ! in_array($sta, $filterStations, true)) {
                continue;
            }

            $sNsrdi = $nsrdi->filter(fn ($r) => TaskStation::of($r) === $sta);
            $sWo = $wo->filter(fn ($r) => TaskStation::of($r) === $sta);
            $sDmi = $dmi->filter(fn ($r) => TaskStation::of($r) === $sta);
            $sCml = $cml->filter(fn ($r) => strtoupper(trim((string) $r->station)) === $sta);
            $sDbi = $dbi->filter(fn ($r) => strtoupper(trim((string) $r->station)) === $sta);

            $sTot = $sNsrdi->count() + $sWo->count() + $sDmi->count() + $sCml->count() + $sDbi->count();
            if ($sTot === 0 && $filterStations === null) {
                // If no station filter is selected, skip stations with 0 activity across all streams
                continue;
            }

            // Station Closed counts
            $sNsrdiClosed = $sNsrdi->filter(fn ($r) => strcasecmp((string) $r->status, 'Closed') === 0)->count();
            $sWoClosed = $sWo->filter(fn ($r) => strcasecmp((string) $r->status, 'Closed') === 0)->count();
            $sDmiClosed = $sDmi->filter(fn ($r) => strcasecmp((string) $r->status, 'Closed') === 0)->count();
            $sCmlClosed = $sCml->filter(fn ($r) => strcasecmp((string) $r->status, 'Closed') === 0)->count();
            $sDbiClosed = $sDbi->filter(fn ($r) => strcasecmp((string) $r->status, 'Closed') === 0)->count();

            $sClosed = $sNsrdiClosed + $sWoClosed + $sDmiClosed + $sCmlClosed + $sDbiClosed;
            $sOpen = $sTot - $sClosed;
            $sRate = $sTot > 0 ? round(($sClosed / $sTot) * 100, 1) : 0.0;

            // Matching DJA vs Unplanned per station
            $sPlanned = $sNsrdi->whereNotNull('dja_id')->count() + $sWo->whereNotNull('dja_id')->count() + $sDmi->whereNotNull('dja_id')->count();
            $sUnplanned = $sTot - $sPlanned;
            $sMatchingRate = $sTot > 0 ? round(($sPlanned / $sTot) * 100, 1) : 0.0;

            // Target Capacity per station (strictly bounded to the 18 standard stations)
            $isStandardStation = in_array($sta, $allowedStandardStations, true);
            $profile = $stationProfiles->get($sta);
            $staTechCount = (int) (($profile?->tech_day ?? 0) + ($profile?->tech_night ?? 0));
            $staDailyTarget = $isStandardStation ? (int) ($staDailyTargets[$sta] ?? 0) : 0;
            $staPeriodTarget = $staDailyTarget * $daysCount;
            $staAchieveRate = $staPeriodTarget > 0 ? round(($sNsrdiClosed / $staPeriodTarget) * 100, 1) : ($sNsrdiClosed > 0 ? 100.0 : 0.0);
            $isTargetAchieved = $staPeriodTarget > 0 ? ($sNsrdiClosed >= $staPeriodTarget) : ($sNsrdiClosed > 0);

            $staName = $airportNames[$sta] ?? $sta;
            $sWoMh = round((float) $sWo->sum('man_hour'), 1);
            $sCmlMh = round((float) $sCml->sum('man_hour'), 1);
            $sDbiMh = round((float) $sDbi->sum('man_hour'), 1);
            $staManHours = round($sWoMh + $sCmlMh + $sDbiMh, 1);

            // A. Consolidated Matrix Row
            $consolidatedStationMatrix[$sta] = [
                'station' => $sta,
                'station_name' => $staName,
                'nsrdi' => $sNsrdi->count(),
                'nsrdi_closed' => $sNsrdiClosed,
                'wo' => $sWo->count(),
                'wo_closed' => $sWoClosed,
                'dmi' => $sDmi->count(),
                'dmi_closed' => $sDmiClosed,
                'cml' => $sCml->count(),
                'cml_closed' => $sCmlClosed,
                'dbi' => $sDbi->count(),
                'dbi_closed' => $sDbiClosed,
                'dbi_count' => $sDbi->count(),
                'total' => $sTot,
                'total_work' => $sTot,
                'closed' => $sClosed,
                'open' => $sOpen,
                'rate' => $sRate,
                'achievement_rate' => $sRate,
                'planned' => $sPlanned,
                'unplanned' => $sUnplanned,
                'matching_rate' => $sMatchingRate,
                'man_hours' => $staManHours,
                'wo_man_hours' => $sWoMh,
                'cml_man_hours' => $sCmlMh,
                'dbi_man_hours' => $sDbiMh,
                'is_active' => $sTot > 0,
            ];

            // B. WO Matrix Row
            if ($isStandardStation && ($sWo->count() > 0 || $filterStations !== null)) {
                $woPlannedCnt = $sWo->whereNotNull('dja_id')->count();
                $woUnplannedCnt = $sWo->count() - $woPlannedCnt;
                $woStationMatrix[$sta] = [
                    'station' => $sta,
                    'station_name' => $staName,
                    'total' => $sWo->count(),
                    'planned' => $woPlannedCnt,
                    'unplanned' => $woUnplannedCnt,
                    'matching_rate' => $sWo->count() > 0 ? round(($woPlannedCnt / $sWo->count()) * 100, 1) : 0.0,
                    'closed' => $sWoClosed,
                    'open' => $sWo->count() - $sWoClosed,
                    'rate' => $sWo->count() > 0 ? round(($sWoClosed / $sWo->count()) * 100, 1) : 0.0,
                    'achievement_rate' => $sWo->count() > 0 ? round(($sWoClosed / $sWo->count()) * 100, 1) : 0.0,
                    'man_hours' => $sWoMh,
                    'achieved' => $sWo->count() > 0 && $sWoClosed === $sWo->count(),
                ];
            }

            // C. DMI Matrix Row
            if ($isStandardStation && ($sDmi->count() > 0 || $filterStations !== null)) {
                $dmiPlannedCnt = $sDmi->whereNotNull('dja_id')->count();
                $dmiUnplannedCnt = $sDmi->count() - $dmiPlannedCnt;
                $dmiStationMatrix[$sta] = [
                    'station' => $sta,
                    'station_name' => $staName,
                    'total' => $sDmi->count(),
                    'planned' => $dmiPlannedCnt,
                    'unplanned' => $dmiUnplannedCnt,
                    'matching_rate' => $sDmi->count() > 0 ? round(($dmiPlannedCnt / $sDmi->count()) * 100, 1) : 0.0,
                    'closed' => $sDmiClosed,
                    'open' => $sDmi->count() - $sDmiClosed,
                    'rate' => $sDmi->count() > 0 ? round(($sDmiClosed / $sDmi->count()) * 100, 1) : 0.0,
                    'achievement_rate' => $sDmi->count() > 0 ? round(($sDmiClosed / $sDmi->count()) * 100, 1) : 0.0,
                    'achieved' => $sDmi->count() > 0 && $sDmiClosed === $sDmi->count(),
                ];
            }

            // D. NSRDI Matrix Row
            if ($isStandardStation && ($sNsrdi->count() > 0 || $staPeriodTarget > 0 || $filterStations !== null)) {
                $nsrdiPlannedCnt = $sNsrdi->whereNotNull('dja_id')->count();
                $nsrdiUnplannedCnt = $sNsrdi->count() - $nsrdiPlannedCnt;
                $nsrdiStationMatrix[$sta] = [
                    'station' => $sta,
                    'station_name' => $staName,
                    'target' => $staPeriodTarget,
                    'target_period' => $staPeriodTarget,
                    'realized_closed' => $sNsrdiClosed,
                    'target_achieve_rate' => $staAchieveRate,
                    'is_achieved' => $isTargetAchieved,
                    'total' => $sNsrdi->count(),
                    'planned' => $nsrdiPlannedCnt,
                    'unplanned' => $nsrdiUnplannedCnt,
                    'matching_rate' => $sNsrdi->count() > 0 ? round(($nsrdiPlannedCnt / $sNsrdi->count()) * 100, 1) : 0.0,
                    'closed' => $sNsrdiClosed,
                    'open' => $sNsrdi->count() - $sNsrdiClosed,
                    'rate' => $sNsrdi->count() > 0 ? round(($sNsrdiClosed / $sNsrdi->count()) * 100, 1) : 0.0,
                    'achievement_rate' => $sNsrdi->count() > 0 ? round(($sNsrdiClosed / $sNsrdi->count()) * 100, 1) : 0.0,
                ];
            }

            // E. CML Matrix Row
            if ($sCml->count() > 0 || $filterStations !== null) {
                $cmlStationMatrix[$sta] = [
                    'station' => $sta,
                    'station_name' => $staName,
                    'total' => $sCml->count(),
                    'closed' => $sCmlClosed,
                    'open' => $sCml->count() - $sCmlClosed,
                    'rate' => $sCml->count() > 0 ? round(($sCmlClosed / $sCml->count()) * 100, 1) : 0.0,
                    'achievement_rate' => $sCml->count() > 0 ? round(($sCmlClosed / $sCml->count()) * 100, 1) : 0.0,
                    'man_hours' => $sCmlMh,
                ];
            }

            // F. DBI Matrix Row (Deep Beautification Interior per station)
            if ($sDbi->count() > 0 || $filterStations !== null) {
                $dbiStationMatrix[$sta] = [
                    'station' => $sta,
                    'station_name' => $staName,
                    'total' => $sDbi->count(),
                    'total_dbi' => $sDbi->count(),
                    'closed' => $sDbiClosed,
                    'open' => $sDbi->count() - $sDbiClosed,
                    'rate' => $sDbi->count() > 0 ? round(($sDbiClosed / $sDbi->count()) * 100, 1) : 0.0,
                    'achievement_rate' => $sDbi->count() > 0 ? round(($sDbiClosed / $sDbi->count()) * 100, 1) : 0.0,
                    'man_hours' => $sDbiMh,
                    'aircraft' => $sDbi->pluck('aircraft_registration')->filter()->unique()->values()->all(),
                ];
            }

            // G. Capacity & Matching Matrix Row
            $capacityStationMatrix[$sta] = [
                'station' => $sta,
                'station_name' => $staName,
                'target_capacity' => $staPeriodTarget,
                'target_nsrdi' => $staPeriodTarget,
                'realized_nsrdi' => $sNsrdiClosed,
                'actual_closed' => $sClosed,
                'target_achieve_rate' => $staAchieveRate,
                'target_status' => $isTargetAchieved ? 'ACHIEVED' : 'NOT ACHIEVED',
                'planned_dja' => $sPlanned,
                'unplanned' => $sUnplanned,
                'matching_rate' => $sMatchingRate,
                'matching_status' => $sMatchingRate >= 80 ? 'HIGH MATCHING' : ($sMatchingRate >= 50 ? 'MODERATE' : 'UNPLANNED DOMINANT'),
                'total_production' => $sTot,
                'closed_production' => $sClosed,
                'closure_rate' => $sRate,
                'tech_day' => (int) ($profile?->tech_day ?? 0),
                'tech_night' => (int) ($profile?->tech_night ?? 0),
                'tech_total' => $staTechCount,
                'ron_capacity' => (int) ($profile?->ron_capacity ?? 0),
            ];
        }

        // Sort matrices by total desc
        uasort($consolidatedStationMatrix, fn ($a, $b) => $b['total'] <=> $a['total']);
        uasort($woStationMatrix, fn ($a, $b) => $b['total'] <=> $a['total']);
        uasort($dmiStationMatrix, fn ($a, $b) => $b['total'] <=> $a['total']);
        uasort($nsrdiStationMatrix, fn ($a, $b) => $b['total'] <=> $a['total']);
        uasort($cmlStationMatrix, fn ($a, $b) => $b['total'] <=> $a['total']);
        uasort($dbiStationMatrix, fn ($a, $b) => $b['total'] <=> $a['total']);
        uasort($capacityStationMatrix, fn ($a, $b) => $b['total_production'] <=> $a['total_production']);

        // ----------------------------------------------------
        // 6. DETAILED LOG ITEMS (FOR DRILL-DOWN TABS)
        // ----------------------------------------------------
        $woItems = $wo->map(fn ($r) => [
            'id' => $r->id,
            'task_id' => $r->wo_number,
            'doc_no' => $r->wo_number,
            'reg' => $r->aircraft_registration,
            'station' => TaskStation::of($r),
            'plan_station' => $r->plan_station,
            'act_station' => $r->act_station,
            'date' => $r->date?->format('Y-m-d') ?: (string) $r->date,
            'description' => $r->description,
            'status' => $r->status,
            'is_matched' => ! empty($r->dja_id),
            'is_planned' => ! empty($r->dja_id),
            'matching_label' => ! empty($r->dja_id) ? 'Planned DJA' : 'Unplanned',
            'is_achieved' => strcasecmp((string) $r->status, 'Closed') === 0,
            'man_hours' => $r->man_hour,
            'operator' => $r->operator,
        ])->values()->all();

        $dmiItems = $dmi->map(fn ($r) => [
            'id' => $r->id,
            'task_id' => $r->dmi_number,
            'doc_no' => $r->dmi_number,
            'reg' => $r->aircraft_registration,
            'station' => TaskStation::of($r),
            'plan_station' => $r->plan_station,
            'act_station' => $r->act_station,
            'date' => $r->date?->format('Y-m-d') ?: (string) $r->date,
            'description' => $r->description,
            'status' => $r->status,
            'is_matched' => ! empty($r->dja_id),
            'is_planned' => ! empty($r->dja_id),
            'matching_label' => ! empty($r->dja_id) ? 'Planned DJA' : 'Unplanned',
            'is_achieved' => strcasecmp((string) $r->status, 'Closed') === 0,
            'dmi_category' => $r->dmi_category,
        ])->values()->all();

        $nsrdiItems = $nsrdi->map(fn ($r) => [
            'id' => $r->id,
            'task_id' => $r->nsrdi_number,
            'doc_no' => $r->nsrdi_number,
            'reg' => $r->aircraft_registration,
            'station' => TaskStation::of($r),
            'plan_station' => $r->plan_station,
            'act_station' => $r->act_station,
            'date' => $r->plan_date?->format('Y-m-d') ?: ($r->report_date?->format('Y-m-d') ?: (string) $r->plan_date),
            'description' => $r->description,
            'status' => $r->status,
            'is_matched' => ! empty($r->dja_id),
            'is_planned' => ! empty($r->dja_id),
            'matching_label' => ! empty($r->dja_id) ? 'Planned DJA' : 'Unplanned',
            'is_achieved' => strcasecmp((string) $r->status, 'Closed') === 0,
            'work_group' => $r->work_group,
        ])->values()->all();

        $dbiItems = $dbi->map(fn ($r) => [
            'id' => $r->id,
            'task_id' => $r->no_doc ?: 'DBI-'.$r->id,
            'doc_no' => $r->no_doc,
            'reg' => $r->aircraft_registration,
            'station' => $r->station,
            'date' => $r->date?->format('Y-m-d') ?: (string) $r->date,
            'description' => $r->description,
            'status' => $r->status,
            'is_achieved' => strcasecmp((string) $r->status, 'Closed') === 0,
            'man_hours' => $r->man_hour,
            'shift' => $r->shift,
        ])->values()->all();

        return [
            'period' => [
                'preset' => $preset,
                'start' => $startStr,
                'end' => $endStr,
                'days' => $daysCount,
                'label' => $periodLabel,
                'latest_report_date' => $this->getLatestReportDate(),
            ],
            'meta' => [
                'preset' => $preset,
                'start_date' => $startStr,
                'end_date' => $endStr,
                'days_count' => $daysCount,
                'label' => $periodLabel,
                'latest_operational_date' => $this->getLatestReportDate(),
                'filter_station' => $stationFilterLabel,
            ],
            'station_filter' => $stationFilterLabel,
            'consolidated' => [
                'total_work' => $totalProduction,
                'total_closed' => $totalClosed,
                'total_open' => $totalOpen,
                'achievement_rate' => $globalClosureRate,
                'total_planned' => $totalPlanned,
                'total_unplanned' => $totalUnplanned,
                'matching_rate' => $globalMatchingRate,
                'total_man_hours' => $totalManHours,
                'total_dbi' => $dbiTotal,
                'stations_with_activity' => count(array_filter($consolidatedStationMatrix, fn ($r) => $r['total'] > 0)),
                'target_period' => $periodTargetTotal,
                'target_achievement' => $nsrdiTargetAchievement,
            ],
            'streams' => [
                'wo' => [
                    'total' => $woTotal,
                    'closed' => $woClosed,
                    'open' => $woOpen,
                    'rate' => $woRate,
                    'planned' => $woPlanned,
                    'unplanned' => $woUnplanned,
                    'matching_rate' => $woMatchingRate,
                    'man_hours' => $woManHours,
                ],
                'dmi' => [
                    'total' => $dmiTotal,
                    'closed' => $dmiClosed,
                    'open' => $dmiOpen,
                    'rate' => $dmiRate,
                    'planned' => $dmiPlanned,
                    'unplanned' => $dmiUnplanned,
                    'matching_rate' => $dmiMatchingRate,
                ],
                'nsrdi' => [
                    'total' => $nsrdiTotal,
                    'closed' => $nsrdiClosed,
                    'open' => $nsrdiOpen,
                    'rate' => $nsrdiRate,
                    'planned' => $nsrdiPlanned,
                    'unplanned' => $nsrdiUnplanned,
                    'matching_rate' => $nsrdiMatchingRate,
                    'target_period' => $periodTargetTotal,
                    'target_achievement' => $nsrdiTargetAchievement,
                ],
                'cml' => [
                    'total' => $cmlTotal,
                    'closed' => $cmlClosed,
                    'open' => $cmlOpen,
                    'rate' => $cmlRate,
                    'man_hours' => $cmlManHours,
                ],
                'dbi' => [
                    'total' => $dbiTotal,
                    'closed' => $dbiClosed,
                    'open' => $dbiOpen,
                    'rate' => $dbiRate,
                    'man_hours' => $dbiManHours,
                    'station_count' => count($dbiStationMatrix),
                ],
            ],
            'capacity' => [
                'daily_target' => $dailyTarget,
                'target_period' => $periodTargetTotal,
                'target_achievement' => $nsrdiTargetAchievement,
            ],
            'kpis' => [
                'consolidated' => [
                    'total' => $totalProduction,
                    'closed' => $totalClosed,
                    'open' => $totalOpen,
                    'rate' => $globalClosureRate,
                    'planned' => $totalPlanned,
                    'unplanned' => $totalUnplanned,
                    'matching_rate' => $globalMatchingRate,
                    'man_hours' => $totalManHours,
                    'target_period' => $periodTargetTotal,
                    'nsrdi_closed' => $nsrdiClosed,
                    'target_achievement' => $nsrdiTargetAchievement,
                ],
                'wo' => [
                    'total' => $woTotal,
                    'closed' => $woClosed,
                    'open' => $woOpen,
                    'rate' => $woRate,
                    'planned' => $woPlanned,
                    'unplanned' => $woUnplanned,
                    'matching_rate' => $woMatchingRate,
                    'man_hours' => $woManHours,
                ],
                'dmi' => [
                    'total' => $dmiTotal,
                    'closed' => $dmiClosed,
                    'open' => $dmiOpen,
                    'rate' => $dmiRate,
                    'planned' => $dmiPlanned,
                    'unplanned' => $dmiUnplanned,
                    'matching_rate' => $dmiMatchingRate,
                ],
                'nsrdi' => [
                    'total' => $nsrdiTotal,
                    'closed' => $nsrdiClosed,
                    'open' => $nsrdiOpen,
                    'rate' => $nsrdiRate,
                    'planned' => $nsrdiPlanned,
                    'unplanned' => $nsrdiUnplanned,
                    'matching_rate' => $nsrdiMatchingRate,
                    'target_period' => $periodTargetTotal,
                    'target_achievement' => $nsrdiTargetAchievement,
                ],
                'cml' => [
                    'total' => $cmlTotal,
                    'closed' => $cmlClosed,
                    'open' => $cmlOpen,
                    'rate' => $cmlRate,
                    'man_hours' => $cmlManHours,
                ],
                'dbi' => [
                    'total' => $dbiTotal,
                    'closed' => $dbiClosed,
                    'open' => $dbiOpen,
                    'rate' => $dbiRate,
                    'man_hours' => $dbiManHours,
                    'station_count' => count($dbiStationMatrix),
                ],
            ],
            'matrices' => [
                'consolidated' => array_values($consolidatedStationMatrix),
                'wo' => array_values($woStationMatrix),
                'dmi' => array_values($dmiStationMatrix),
                'nsrdi' => array_values($nsrdiStationMatrix),
                'cml' => array_values($cmlStationMatrix),
                'dbi' => array_values($dbiStationMatrix),
                'capacity' => array_values($capacityStationMatrix),
            ],
            'drilldown' => [
                'wo' => $woItems,
                'dmi' => $dmiItems,
                'nsrdi' => $nsrdiItems,
                'dbi' => $dbiItems,
            ],
        ];
    }
}
