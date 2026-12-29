<?php

namespace App\Services\Reports;

use App\Livewire\Modules\Painting\DailyReport;
use App\Models\AircraftCleaning;
use App\Models\Airport;
use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\WoLog;
use App\Services\Aiec\StationCapabilityService;
use App\Services\Analytics\TopDefectsByAocService;
use App\Services\Kpi\NsrdiPivotService;
use App\Support\CmlKind;
use App\Support\TaskStation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ProductionExecutiveService
{
    /**
     * Categorize a CML defect description into standard cabin/painting systems.
     */
    public static function categorizeDefect(string $description): string
    {
        $d = strtoupper(trim($description));
        if ($d === '') {
            return 'General Cabin';
        }

        if (preg_match('/\b(PAINT|REPAINT|PPO|PEEL|LIVERY|DECAL|PLACARD|SCRATCH|FADED)\b/i', $d)) {
            return 'Painting & Placard';
        }
        if (preg_match('/\b(SEAT|RECLINE|TRAY|TABLE|ARMREST|CUSHION|BELT|BOTTOM|BACKREST)\b/i', $d)) {
            return 'Seat & Mechanism';
        }
        if (preg_match('/\b(LAV|LAVATORY|TOILET|FLUSH|SINK|FAUCET|MIRROR|SOAP|SHROUD)\b/i', $d)) {
            return 'Lavatory System';
        }
        if (preg_match('/\b(GALLEY|OVEN|COFFEE|CART|LATCH|BOILER|STANDARD\s*UNIT)\b/i', $d)) {
            return 'Galley Equipment';
        }
        if (preg_match('/\b(BIN|OVERHEAD|PSU|GASPER|LIGHT|READING|CALL|BULB)\b/i', $d)) {
            return 'Overhead Bin & PSU';
        }
        if (preg_match('/\b(CARPET|FLOOR|SIDEWALL|CEILING|CURTAIN|PANEL|DADO)\b/i', $d)) {
            return 'Flooring & Interior Furnishing';
        }
        if (preg_match('/\b(VEST|OXYGEN|MASK|POB|FLASHLIGHT|MEGAPHONE|SLIDE|FIRST\s*AID|AXE)\b/i', $d)) {
            return 'Emergency & Safety Equipment';
        }
        if (preg_match('/\b(BEAUTIFICATION|CLEAN|POLISH|WASH)\b/i', $d)) {
            return 'Beautification & Cosmetic';
        }

        return 'Other Defect';
    }

    /**
     * Categorize painting work description into specific job types.
     */
    public static function categorizePaintingJob(string $description): string
    {
        $d = strtoupper(trim($description));
        if (preg_match('/\b(PPO|PEEL|BLISTER|FLAKING)\b/i', $d)) {
            return 'Paint Peel Off';
        }
        if (preg_match('/\b(LIVERY|LOGO|CHEATLINE|DECAL)\b/i', $d)) {
            return 'Livery & Exterior Marking';
        }
        if (preg_match('/\b(PLACARD|CAUTION|WARNING|MARKING)\b/i', $d)) {
            return 'Placards & Signage';
        }
        if (preg_match('/\b(TOUCH\s*UP|SCRATCH|CORROSION)\b/i', $d)) {
            return 'Paint Touch Up';
        }
        if (preg_match('/\b(INT|GALLEY|CABIN|FRAME)\b/i', $d)) {
            return 'Interior Painting';
        }

        return 'Repaint / General Paint';
    }

    /**
     * Filter logs strictly to the allowed standard operational stations using TaskStation.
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
     * Build full consolidated production statistics for executive meeting.
     *
     * @param  string|array<int, string>|null  $filterStation
     * @return array<string, mixed>
     */
    public function getProductionReport(string $startDate, string $endDate, string|array|null $filterStation = null): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        $startStr = $start->toDateString();
        $endStr = $end->toDateString();

        $filterStations = null;
        if (is_array($filterStation)) {
            $filterStations = array_values(array_unique(array_filter(array_map(
                static fn ($s): string => strtoupper(trim((string) $s)),
                $filterStation
            ))));
        } elseif (is_string($filterStation) && trim($filterStation) !== '') {
            $filterStations = [strtoupper(trim($filterStation))];
        }

        $stationLabel = $filterStations === null
            ? null
            : (count($filterStations) === 1 ? $filterStations[0] : implode(', ', $filterStations));
        $allowedStandardStations = NsrdiPivotService::masterStations($filterStations);

        $daysCount = max(1, (int) $start->diffInDays($end) + 1);

        // Target capacity per day aligned with Core-4 AOC & 18 standard stations (55 when unscoped)
        $dailyTarget = NsrdiPivotService::dailyGroupTarget($filterStations);
        $periodTarget = $dailyTarget * $daysCount;

        $applyMultiStationFilter = static function ($query, ?array $stations, bool $hasDja = true): void {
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
        // 1. PILAR CABIN MAINTENANCE (CBM)
        // ----------------------------------------------------
        $nsrdiCbmQ = NsrdiLog::query()
            ->where(fn ($q) => $q->whereNull('dja_id')->orWhereHas('dailyJobAssignment'))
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
        $applyMultiStationFilter($nsrdiCbmQ, $filterStations, true);
        $nsrdiCbm = $this->filterStandardStations($nsrdiCbmQ->with('dailyJobAssignment')->get(), $allowedStandardStations);

        $woQ = WoLog::query()
            ->where(fn ($q) => $q->whereNull('dja_id')->orWhereHas('dailyJobAssignment'))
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
        $applyMultiStationFilter($woQ, $filterStations, true);
        $wo = $this->filterStandardStations($woQ->with('dailyJobAssignment')->get(), $allowedStandardStations);

        $dmiQ = DmiLog::query()
            ->where(fn ($q) => $q->whereNull('dja_id')->orWhereHas('dailyJobAssignment'))
            ->where(function ($q) {
                $q->whereNull('hold_reason_category')
                    ->orWhereRaw("UPPER(TRIM(hold_reason_category)) <> 'IRR'");
            })
            ->where(function ($q) use ($startStr, $endStr) {
                $q->where(fn ($x) => $x->whereDate('date', '>=', $startStr)->whereDate('date', '<=', $endStr))
                    ->orWhereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', '>=', $startStr)->whereDate('date', '<=', $endStr));
            });
        $applyMultiStationFilter($dmiQ, $filterStations, true);
        $dmi = $this->filterStandardStations($dmiQ->with('dailyJobAssignment')->get(), $allowedStandardStations);

        $cmlQ = CmlLog::whereIn('kind', CmlKind::CML_CALC_KINDS)->whereDate('date', '>=', $startStr)->whereDate('date', '<=', $endStr);
        $applyMultiStationFilter($cmlQ, $filterStations, false);
        $cml = $cmlQ->get();

        // Separate CML into Cabin vs Painting
        $cmlCabin = $cml->filter(fn ($r) => self::categorizeDefect($r->description ?? '') !== 'Painting & Placard');
        $cmlPainting = $cml->filter(fn ($r) => self::categorizeDefect($r->description ?? '') === 'Painting & Placard');

        $isClosed = fn ($r) => strcasecmp((string) ($r->status ?? ''), 'Closed') === 0;
        $cbmTotal = $nsrdiCbm->count() + $wo->count() + $dmi->count() + $cmlCabin->count();
        $cbmClosed = $nsrdiCbm->filter($isClosed)->count()
            + $wo->filter($isClosed)->count()
            + $dmi->filter($isClosed)->count()
            + $cmlCabin->filter($isClosed)->count();
        $cbmOpen = $cbmTotal - $cbmClosed;
        $cbmClosureRate = $cbmTotal > 0 ? round(($cbmClosed / $cbmTotal) * 100, 1) : 0.0;

        $cbmPlannedCount = $nsrdiCbm->whereNotNull('dja_id')->count() + $wo->whereNotNull('dja_id')->count() + $dmi->whereNotNull('dja_id')->count();
        $cbmUnplannedCount = $nsrdiCbm->whereNull('dja_id')->count() + $wo->whereNull('dja_id')->count() + $dmi->whereNull('dja_id')->count() + $cmlCabin->count();

        // NSRDI Target vs Achievement
        $nsrdiDeployed = $nsrdiCbm->count();
        $nsrdiClosed = $nsrdiCbm->filter($isClosed)->count();
        $targetAchievementRate = $periodTarget > 0 ? round(($nsrdiClosed / $periodTarget) * 100, 1) : 0.0;

        // ----------------------------------------------------
        // 2. PILAR AIRCRAFT PAINTING
        // ----------------------------------------------------
        $nsrdiPaintQ = NsrdiLog::query()
            ->where(fn ($q) => $q->whereNull('dja_id')->orWhereHas('dailyJobAssignment'))
            ->where('category', 'PAINTING')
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
        $applyMultiStationFilter($nsrdiPaintQ, $filterStations, true);
        $nsrdiPaint = $nsrdiPaintQ->with('dailyJobAssignment')->get();

        $existingPaintDocs = $nsrdiPaint->pluck('nsrdi_number')
            ->filter()
            ->map(static fn ($d): string => strtoupper(trim((string) $d)))
            ->flip()
            ->all();

        $cmlPainting = $cmlPainting->filter(function ($r) use ($existingPaintDocs): bool {
            $doc = strtoupper(trim((string) ($r->no_doc ?? '')));

            return $doc === '' || ! isset($existingPaintDocs[$doc]);
        })->values();

        $paintingTotal = $nsrdiPaint->count() + $cmlPainting->count();
        $paintingClosed = $nsrdiPaint->filter($isClosed)->count() + $cmlPainting->filter($isClosed)->count();
        $paintingOpen = $paintingTotal - $paintingClosed;
        $paintingClosureRate = $paintingTotal > 0 ? round(($paintingClosed / $paintingTotal) * 100, 1) : 0.0;
        $paintingPlanned = $nsrdiPaint->filter(fn ($r) => $r->dja_id !== null || strtoupper((string) ($r->task_type ?? '')) === 'SCHEDULE')->count();
        $paintingUnplanned = max(0, $paintingTotal - $paintingPlanned);

        // ----------------------------------------------------
        // 3. PILAR AIRCRAFT CLEANING (AIEC)
        // ----------------------------------------------------
        $cleanQ = AircraftCleaning::whereDate('date', '>=', $startStr)->whereDate('date', '<=', $endStr);
        $applyMultiStationFilter($cleanQ, $filterStations, false);
        $cleanings = $cleanQ->get();

        $cleanTotal = $cleanings->count();
        $cleanClosed = $cleanings->filter(fn ($c) => strtolower((string) $c->status) === 'closed' || strtolower((string) $c->status) === 'selesai')->count();
        $cleanOpen = $cleanTotal - $cleanClosed;
        $cleanClosureRate = $cleanTotal > 0 ? round(($cleanClosed / $cleanTotal) * 100, 1) : 0.0;

        $dciCount = $cleanings->where('type', 'DCI')->count();
        $dceCount = $cleanings->where('type', 'DCE')->count();
        $generalCount = $cleanings->where('type', 'General')->count();
        $transitCount = $cleanings->where('type', 'Transit')->count();
        $dbiCount = $cleanings->where('type', 'DBI')->count();
        $otherCleanCount = $cleanTotal - ($dciCount + $dceCount + $generalCount + $transitCount + $dbiCount);

        // Daily DCIE capability total is 12 DCI + 9 DCE
        $dciTargetPeriod = 12 * $daysCount;
        $dceTargetPeriod = 9 * $daysCount;
        $dciAchievementRate = $dciTargetPeriod > 0 ? round(($dciCount / $dciTargetPeriod) * 100, 1) : 0.0;
        $dceAchievementRate = $dceTargetPeriod > 0 ? round(($dceCount / $dceTargetPeriod) * 100, 1) : 0.0;

        // Man Hours & Man Power across all
        $totalManHours = round(
            $wo->sum('man_hour') +
            $dmi->sum('man_hour') +
            $nsrdiCbm->sum('man_hour') +
            $nsrdiPaint->sum('man_hour') +
            $cml->sum('man_hour') +
            $cleanings->sum('man_hour'),
            1
        );

        // ----------------------------------------------------
        // 4. MATRIX STATIONS: CBM
        // ----------------------------------------------------
        $activeAirports = Airport::where('status', 'Aktif')->orderBy('kode')->pluck('kode')
            ->map(fn ($s) => strtoupper(trim((string) $s)))
            ->filter()
            ->all();
        $airports = array_values(array_unique(array_merge(
            NsrdiPivotService::STATION_ORDER,
            $activeAirports,
            $filterStations ?? []
        )));

        $isSingleStation = $filterStations !== null && count($filterStations) === 1;
        $cbmStationMatrix = [];
        foreach ($airports as $code) {
            $sta = strtoupper($code);
            if ($filterStations !== null && ! in_array($sta, $filterStations, true)) {
                continue;
            }

            $sNsrdi = $nsrdiCbm->filter(fn ($r) => TaskStation::of($r) === $sta);
            $sWo = $wo->filter(fn ($r) => TaskStation::of($r) === $sta);
            $sDmi = $dmi->filter(fn ($r) => TaskStation::of($r) === $sta);
            $sCml = $cmlCabin->filter(fn ($r) => strtoupper(trim($r->station ?: '')) === $sta);

            $sTotal = $sNsrdi->count() + $sWo->count() + $sDmi->count() + $sCml->count();
            if ($sTotal === 0 && ! $isSingleStation) {
                continue; // Skip stations without activity to keep matrix concise
            }

            $sNsrdiClosed = $sNsrdi->filter($isClosed)->count();
            $sWoClosed = $sWo->filter($isClosed)->count();
            $sDmiClosed = $sDmi->filter($isClosed)->count();
            $sCmlClosed = $sCml->filter($isClosed)->count();
            $sClosed = $sNsrdiClosed + $sWoClosed + $sDmiClosed + $sCmlClosed;

            $cbmStationMatrix[$sta] = [
                'station' => $sta,
                'korhub' => DailyReport::resolveOperationalKorhub($sta),
                'nsrdi' => $sNsrdi->count(),
                'nsrdi_closed' => $sNsrdiClosed,
                'wo' => $sWo->count(),
                'wo_closed' => $sWoClosed,
                'dmi' => $sDmi->count(),
                'dmi_closed' => $sDmiClosed,
                'cml' => $sCml->count(),
                'cml_closed' => $sCmlClosed,
                'total' => $sTotal,
                'closed' => $sClosed,
                'open' => $sTotal - $sClosed,
                'rate' => $sTotal > 0 ? round(($sClosed / $sTotal) * 100, 1) : 0.0,
            ];
        }

        // Sort by total desc
        uasort($cbmStationMatrix, fn ($a, $b) => $b['total'] <=> $a['total']);

        // ----------------------------------------------------
        // 5. MATRIX STATIONS: PAINTING
        // ----------------------------------------------------
        $allPaintItems = collect()->merge($nsrdiPaint)->merge($cmlPainting);
        $paintJobTypes = ['Paint Peel Off', 'Livery & Exterior Marking', 'Placards & Signage', 'Paint Touch Up', 'Interior Painting', 'Repaint / General Paint'];

        $paintingMatrix = [];
        foreach ($allPaintItems as $p) {
            $sta = $p instanceof NsrdiLog
                ? TaskStation::of($p)
                : strtoupper(trim((string) ($p->station ?: 'CGK')));
            if ($sta === '' || ($filterStations !== null && ! in_array($sta, $filterStations, true))) {
                continue;
            }

            $type = self::categorizePaintingJob((string) ($p->description ?: ($p->action_taken ?? '')));
            if (! isset($paintingMatrix[$sta])) {
                $paintingMatrix[$sta] = [
                    'station' => $sta,
                    'korhub' => DailyReport::resolveOperationalKorhub($sta, true),
                    'types' => array_fill_keys($paintJobTypes, 0),
                    'total' => 0,
                    'closed' => 0,
                    'open' => 0,
                ];
            }

            $paintingMatrix[$sta]['types'][$type]++;
            $paintingMatrix[$sta]['total']++;
            if (strtolower(trim($p->status ?? '')) === 'closed') {
                $paintingMatrix[$sta]['closed']++;
            } else {
                $paintingMatrix[$sta]['open']++;
            }
        }
        uasort($paintingMatrix, fn ($a, $b) => $b['total'] <=> $a['total']);

        // ----------------------------------------------------
        // 6. MATRIX STATIONS: CLEANING CAPABILITY HUB
        // ----------------------------------------------------
        $cleaningHubMetrics = StationCapabilityService::getStationMetrics(null, $startStr, $endStr);
        if ($filterStations !== null) {
            $cleaningHubMetrics = $cleaningHubMetrics
                ->filter(fn ($m) => in_array(strtoupper((string) ($m['code'] ?? '')), $filterStations, true))
                ->values();
        }

        // ----------------------------------------------------
        // 7. PARETO TOP 15 DEFECTS BY AOC & TOP REASON OPEN
        // ----------------------------------------------------
        $topDefectsAoc = app(TopDefectsByAocService::class)->build($startStr, $endStr, $filterStations, 15);
        $topDefects = $topDefectsAoc['items'];

        // Reason Open Pareto (Why items are not closed)
        $reasons = [];
        $isOpen = fn ($r) => strcasecmp((string) ($r->status ?? ''), 'Open') === 0;
        $openItems = collect()
            ->merge($nsrdiCbm->filter($isOpen))
            ->merge($wo->filter($isOpen))
            ->merge($dmi->filter($isOpen))
            ->merge($nsrdiPaint->filter($isOpen));

        foreach ($openItems as $item) {
            $r = trim($item->reason_open ?: ($item->hold_reason_category ?: ($item->code_reason ?: '')));
            if (! $r) {
                $r = 'Unspecified / In Progress';
            }
            $reasons[$r] = ($reasons[$r] ?? 0) + 1;
        }
        arsort($reasons);
        $topReasonsOpen = collect($reasons)->take(5)->map(fn ($count, $name) => [
            'reason' => $name,
            'count' => $count,
        ])->values()->all();

        // Top 5 Aircraft with highest active defects/work
        $acCounts = [];
        $allWork = collect()->merge($nsrdiCbm)->merge($wo)->merge($dmi)->merge($cml)->merge($nsrdiPaint);
        foreach ($allWork as $item) {
            $reg = strtoupper(trim($item->aircraft_registration ?? ''));
            if ($reg !== '' && $reg !== '–' && $reg !== '-') {
                $acCounts[$reg] = ($acCounts[$reg] ?? 0) + 1;
            }
        }
        arsort($acCounts);
        $topAircraft = collect($acCounts)->take(5)->map(fn ($count, $reg) => [
            'reg' => $reg,
            'count' => $count,
        ])->values()->all();

        // Consolidated KORHUB 1–7 matrix (Aircraft Painting mapped into KORHUB 7)
        $korhubOrder = [
            \App\Helpers\RoleHelper::KORHUB_1,
            \App\Helpers\RoleHelper::KORHUB_2,
            \App\Helpers\RoleHelper::KORHUB_3,
            \App\Helpers\RoleHelper::KORHUB_4,
            \App\Helpers\RoleHelper::KORHUB_5,
            \App\Helpers\RoleHelper::KORHUB_6,
            \App\Helpers\RoleHelper::KORHUB_7,
        ];
        $korhubSummary = [];
        foreach ($korhubOrder as $khName) {
            $korhubSummary[$khName] = [
                'korhub' => $khName === \App\Helpers\RoleHelper::KORHUB_7 ? 'KORHUB 7 (KUL/SZB & Painting)' : $khName,
                'cbm_total' => 0,
                'cbm_closed' => 0,
                'painting_total' => 0,
                'painting_closed' => 0,
                'total' => 0,
                'closed' => 0,
                'open' => 0,
                'rate' => 0.0,
            ];
        }
        foreach ($cbmStationMatrix as $mRow) {
            $khKey = (string) ($mRow['korhub'] ?? '');
            if (! isset($korhubSummary[$khKey])) {
                continue;
            }
            $korhubSummary[$khKey]['cbm_total'] += (int) $mRow['total'];
            $korhubSummary[$khKey]['cbm_closed'] += (int) $mRow['closed'];
        }
        $korhubSummary[\App\Helpers\RoleHelper::KORHUB_7]['painting_total'] = $paintingTotal;
        $korhubSummary[\App\Helpers\RoleHelper::KORHUB_7]['painting_closed'] = $paintingClosed;
        foreach ($korhubSummary as &$kRow) {
            $kRow['total'] = $kRow['cbm_total'] + $kRow['painting_total'];
            $kRow['closed'] = $kRow['cbm_closed'] + $kRow['painting_closed'];
            $kRow['open'] = max(0, $kRow['total'] - $kRow['closed']);
            $kRow['rate'] = $kRow['total'] > 0 ? round(($kRow['closed'] / $kRow['total']) * 100, 1) : 0.0;
        }
        unset($kRow);

        return [
            'period' => [
                'start' => $startStr,
                'end' => $endStr,
                'days' => $daysCount,
                'label' => $start->format('d M Y').($startStr !== $endStr ? ' - '.$end->format('d M Y') : ''),
            ],
            'station' => $stationLabel,
            'stations' => $filterStations,
            'kpis' => [
                'cbm' => [
                    'total' => $cbmTotal,
                    'closed' => $cbmClosed,
                    'open' => $cbmOpen,
                    'rate' => $cbmClosureRate,
                    'planned' => $cbmPlannedCount,
                    'unplanned' => $cbmUnplannedCount,
                    'target_period' => $periodTarget,
                    'target_daily' => $dailyTarget,
                    'nsrdi_closed' => $nsrdiClosed,
                    'target_achievement' => $targetAchievementRate,
                ],
                'painting' => [
                    'total' => $paintingTotal,
                    'closed' => $paintingClosed,
                    'open' => $paintingOpen,
                    'rate' => $paintingClosureRate,
                    'planned' => $paintingPlanned,
                    'unplanned' => $paintingUnplanned,
                ],
                'cleaning' => [
                    'total' => $cleanTotal,
                    'closed' => $cleanClosed,
                    'open' => $cleanOpen,
                    'rate' => $cleanClosureRate,
                    'dci' => $dciCount,
                    'dce' => $dceCount,
                    'general' => $generalCount,
                    'transit' => $transitCount,
                    'dbi' => $dbiCount,
                    'other' => $otherCleanCount,
                    'dci_target' => $dciTargetPeriod,
                    'dce_target' => $dceTargetPeriod,
                    'dci_rate' => $dciAchievementRate,
                    'dce_rate' => $dceAchievementRate,
                ],
                'man_hours' => $totalManHours,
            ],
            'matrices' => [
                'korhub_summary' => array_values($korhubSummary),
                'cbm_stations' => $cbmStationMatrix,
                'painting_stations' => $paintingMatrix,
                'paint_job_types' => $paintJobTypes,
                'cleaning_hubs' => $cleaningHubMetrics,
            ],
            'pareto' => [
                'top_defects' => $topDefects,
                'top_defects_aoc' => $topDefectsAoc,
                'top_reasons_open' => $topReasonsOpen,
                'top_aircraft' => $topAircraft,
            ],
        ];
    }
}
