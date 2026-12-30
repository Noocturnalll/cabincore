<?php

namespace App\Services\Acsc;

use App\Models\AcscAircraftSummary;
use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\CapacityTarget;
use App\Models\IctFinding;
use App\Services\Ict\IctFindingMatcher;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AcscSummaryService
{
    /** @var array<string, array<int, array<string, mixed>>> */
    private array $summarySourceMemo = [];

    public function __construct(
        protected AcscFleetService $fleetService,
        protected AcscDefectStatusResolver $statusResolver
    ) {}

    public function clearMemoryCache(): void
    {
        $this->summarySourceMemo = [];
    }

    /**
     * @return array{from: string, to: string}
     */
    public function getQuarterRange(int $year, int $quarter): array
    {
        $startMonth = ($quarter - 1) * 3 + 1;
        $start = Carbon::create($year, $startMonth, 1)->startOfDay();
        $end = $start->copy()->addMonths(2)->endOfMonth()->endOfDay();

        return [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
        ];
    }

    /**
     * @return array{from: string, to: string}
     */
    public function getYearRange(int $year): array
    {
        return [
            'from' => "{$year}-01-01",
            'to' => "{$year}-12-31",
        ];
    }

    /**
     * Get summary source: either all-time (from AcscAircraftSummary) or per-quarter computed from inspections.
     *
     * @return array<int, array{acReg: string, operator: string, type: string, aoc: string, lastScore: float, lastGrade: string, lastDate: string, avgScore3: float, inspectionCount: int, lastDefectCount: int, lastOpenDefectCount: int}>
     */
    public function getSummarySource(int $year, ?int $quarter): array
    {
        $memoKey = $year.':'.($quarter ?? 'all');
        if (array_key_exists($memoKey, $this->summarySourceMemo)) {
            return $this->summarySourceMemo[$memoKey];
        }

        if ($quarter) {
            $range = $this->getQuarterRange($year, $quarter);
            $inspections = AcscInspection::query()
                ->whereBetween('date', [$range['from'], $range['to']])
                ->with('defects')
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            $byReg = [];
            foreach ($inspections as $insp) {
                $byReg[$insp->ac_reg][] = $insp;
            }

            $ictByReg = [];
            foreach (IctFinding::whereNotNull('aircraft_registration')->get() as $ict) {
                $rKey = IctFindingMatcher::normalizeRegistration($ict->aircraft_registration);
                if ($rKey !== '') {
                    $ictByReg[$rKey][] = $ict;
                }
            }

            $out = [];
            foreach ($byReg as $reg => $arr) {
                $latest = $arr[0];
                $last3 = array_slice($arr, 0, 3);
                $sum3 = 0.0;
                foreach ($last3 as $x) {
                    $sum3 += (float) $x->score_total;
                }
                $avg3 = count($last3) > 0 ? round($sum3 / count($last3), 2) : 0.0;

                $knownDocs = [];
                foreach ($latest->defects as $df) {
                    $k = AcscDefectStatusResolver::canonicalDocNo($df->no_doc);
                    if ($k !== '') {
                        $knownDocs[$k] = true;
                    }
                }

                $regNorm = IctFindingMatcher::normalizeRegistration($reg);
                $regIct = collect($ictByReg[$regNorm] ?? [])->filter(function (IctFinding $f) use ($knownDocs) {
                    $k = AcscDefectStatusResolver::canonicalDocNo($f->no_doc);

                    return $k === '' || ! isset($knownDocs[$k]);
                });

                $ictTotal = $regIct->count();
                $ictOpen = $regIct->filter(fn (IctFinding $f) => $f->isPhysicallyOpenOnAircraft())->count();

                $lastInspectionDate = $latest->date->toDateString();
                foreach ($arr as $inspItem) {
                    foreach ($inspItem->defects as $dfItem) {
                        if ($dfItem->status === AcscDefect::STATUS_CLOSED && $dfItem->closed_at !== null) {
                            $cd = $dfItem->closed_at->toDateString();
                            if ($cd > $lastInspectionDate) {
                                $lastInspectionDate = $cd;
                            }
                        }
                    }
                }

                $out[] = [
                    'acReg' => $reg,
                    'operator' => $latest->operator ?? '',
                    'type' => $latest->type ?? '',
                    'aoc' => $latest->aoc ?? $this->fleetService->getAocGroup($latest->operator) ?? '',
                    'lastScore' => (float) $latest->score_total,
                    'lastGrade' => $latest->grade ?? 'D',
                    'lastDate' => $latest->date->toDateString(),
                    'lastInspectionDate' => $lastInspectionDate,
                    'avgScore3' => $avg3,
                    'inspectionCount' => count($arr),
                    'lastDefectCount' => $latest->defects->count() + $ictTotal,
                    'lastOpenDefectCount' => $latest->defects->where('status', AcscDefect::STATUS_OPEN)->count() + $ictOpen,
                ];
            }

            return $this->summarySourceMemo[$memoKey] = $out;
        }

        return $this->summarySourceMemo[$memoKey] = AcscAircraftSummary::all()->map(function ($s) {
            return [
                'acReg' => $s->ac_reg,
                'operator' => $s->operator ?? '',
                'type' => $s->type ?? '',
                'aoc' => $s->aoc ?? '',
                'lastScore' => (float) ($s->last_score ?? 0),
                'lastGrade' => $s->last_grade ?? 'D',
                'lastDate' => $s->last_date ? $s->last_date->toDateString() : '',
                'lastInspectionDate' => $s->last_inspection_date ? $s->last_inspection_date->toDateString() : ($s->last_date ? $s->last_date->toDateString() : ''),
                'avgScore3' => (float) ($s->avg_score3 ?? 0),
                'inspectionCount' => (int) $s->inspection_count,
                'lastDefectCount' => (int) $s->last_defect_count,
                'lastOpenDefectCount' => (int) $s->last_open_defect_count,
            ];
        })->toArray();
    }

    /**
     * Dashboard statistics per AOC.
     *
     * @return array<string, array{total: int, aog: int, sudah: int, belum: int, avgScore: float, gradeCounts: array<string, int>, totalOpenDefects: int}>
     */
    public function getDashboardData(int $year, ?int $quarter): array
    {
        $fleetByAoc = $this->fleetService->getActiveFleetByAoc();
        $groundedByAoc = $this->fleetService->getGroundedFleetByAoc();
        $summaries = $this->getSummarySource($year, $quarter);

        $summaryRegSet = [];
        foreach ($summaries as $s) {
            $summaryRegSet[$s['acReg']] = $s;
        }

        $result = [];
        foreach (AcscFleetService::AOC_LIST as $aoc) {
            $activeFleet = $fleetByAoc[$aoc] ?? [];
            $groundedFleet = $groundedByAoc[$aoc] ?? [];

            $groundedDone = [];
            $groundedPending = [];
            foreach ($groundedFleet as $ga) {
                if (isset($summaryRegSet[$ga['reg']])) {
                    $groundedDone[] = $ga;
                } else {
                    $groundedPending[] = $ga;
                }
            }

            // Include grounded aircraft that were already inspected in target & inspected counts (matches Apps Script).
            $fleet = array_merge($activeFleet, $groundedDone);
            $total = count($fleet);
            $inspected = 0;
            $sumScore = 0.0;
            $gradeCounts = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
            $defects = 0;

            foreach ($fleet as $a) {
                if (isset($summaryRegSet[$a['reg']])) {
                    $s = $summaryRegSet[$a['reg']];
                    $inspected++;
                    $sumScore += (float) ($s['lastScore'] ?? 0);
                    $g = $s['lastGrade'] ?? 'D';
                    if (isset($gradeCounts[$g])) {
                        $gradeCounts[$g]++;
                    }
                    $defects += (int) ($s['lastOpenDefectCount'] ?? 0);
                }
            }

            $statusBreakdown = [
                'operate' => 0,
                'standby' => 0,
                'aog' => 0,
                'maintenance' => 0,
                'otherGrounded' => 0,
                'masterActive' => 0,
            ];
            foreach (array_merge($activeFleet, $groundedFleet) as $item) {
                $code = strtoupper((string) ($item['status_code'] ?? $item['status'] ?? ''));
                if ($code === 'OPERATE') {
                    $statusBreakdown['operate']++;
                } elseif ($code === 'STBY' || $code === 'STANDBY') {
                    $statusBreakdown['standby']++;
                } elseif ($code === 'AOG') {
                    $statusBreakdown['aog']++;
                } elseif ($code === 'MAINTENANCE' || $code === 'MAINT') {
                    $statusBreakdown['maintenance']++;
                } elseif ($this->fleetService->isGrounded($code)) {
                    $statusBreakdown['otherGrounded']++;
                } else {
                    $statusBreakdown['masterActive']++;
                }
            }

            $result[$aoc] = [
                'total' => $total,
                'aog' => count($groundedPending),
                'aogDone' => count($groundedDone),
                'sudah' => $inspected,
                'belum' => max(0, $total - $inspected),
                'avgScore' => $inspected > 0 ? round($sumScore / $inspected, 2) : 0.0,
                'gradeCounts' => $gradeCounts,
                'totalOpenDefects' => $defects,
                'statusBreakdown' => $statusBreakdown,
            ];
        }

        return $result;
    }

    /**
     * Leaderboard sorted by score.
     *
     * @return array{top: array<int, array>, bottom: array<int, array>}
     */
    public function getLeaderboard(string $mode, string $aoc, int $year, ?int $quarter): array
    {
        $statusMap = $this->fleetService->getResolvedStatusMap();

        $list = collect($this->getSummarySource($year, $quarter))
            ->filter(fn ($a) => $a['aoc'] === $aoc)
            ->map(function ($a) use ($mode, $statusMap) {
                $score = $mode === 'avg' ? ($a['avgScore3'] ?? 0) : ($a['lastScore'] ?? 0);
                $regKey = strtoupper(trim((string) $a['acReg']));
                $st = $statusMap[$regKey] ?? $this->fleetService->resolveAircraftStatus($regKey);

                return [
                    'reg' => $a['acReg'],
                    'operator' => $a['operator'],
                    'type' => $a['type'],
                    'score' => round((float) $score, 2),
                    'grade' => $a['lastGrade'],
                    'lastDate' => $a['lastDate'],
                    'lastInspectionDate' => $a['lastInspectionDate'] ?? $a['lastDate'],
                    'inspectionCount' => $a['inspectionCount'],
                    'defectCount' => $a['lastDefectCount'],
                    'opStatus' => $st['status'],
                    'opStatusCode' => $st['code'],
                    'opSource' => $st['source'],
                    'opStation' => $st['station'],
                    'opRoute' => $st['route'],
                    'opRemarks' => $st['remarks'],
                    'opRotationDate' => $st['rotation_date'],
                ];
            })
            ->sortByDesc('score')
            ->values();

        $top = $list->take(10)->all();
        $bottom = $list->reverse()->take(10)->values()->all();

        return [
            'top' => $top,
            'bottom' => $bottom,
            'total' => $list->count(),
        ];
    }

    /**
     * Map of AOC code to standard AOC name.
     */
    public const AOC_CODE_MAP = [
        'ID' => 'BATIK AIR',
        'JT' => 'LION AIR',
        'IU' => 'SUPER AIR JET',
        'IW' => 'WINGS AIR',
    ];

    /**
     * Map arbitrary operator or AOC string/code to standard AOC name.
     */
    public function normalizeAoc(?string $aocOrOperator): ?string
    {
        if (! $aocOrOperator) {
            return null;
        }
        $val = strtoupper(trim($aocOrOperator));

        return match ($val) {
            'JT', 'LION', 'LION AIR' => 'LION AIR',
            'ID', 'BATIK', 'BATIK AIR' => 'BATIK AIR',
            'IU', 'SAJ', 'SUPER AIR JET' => 'SUPER AIR JET',
            'IW', 'WINGS', 'WINGS AIR' => 'WINGS AIR',
            default => $this->fleetService->getAocGroup($aocOrOperator),
        };
    }

    /**
     * Get monthly surveillance target per AOC from CapacityTarget table, with defaults (17, 17, 17, 14).
     *
     * @return array<string, int> Map of AOC name => monthly target
     */
    public function getMonthlySurveillanceTargets(): array
    {
        $targets = [
            'BATIK AIR' => 17,
            'LION AIR' => 17,
            'SUPER AIR JET' => 17,
            'WINGS AIR' => 14,
        ];

        try {
            $capTargets = CapacityTarget::all()->keyBy('aoc');
            foreach (self::AOC_CODE_MAP as $code => $name) {
                if (isset($capTargets[$code]) && (int) $capTargets[$code]->target_surveillance_monthly > 0) {
                    $targets[$name] = (int) $capTargets[$code]->target_surveillance_monthly;
                }
            }
        } catch (\Throwable) {
            // Keep default fallback
        }

        return $targets;
    }

    /**
     * Achievement comparison per quarter & yearly.
     */
    public function getYearlyOverview(int $year): array
    {
        $now = now();
        $currentYear = $now->year;
        $currentQuarter = (int) ceil($now->month / 3);

        $yr = $this->getYearRange($year);
        $yearInspections = AcscInspection::query()
            ->whereBetween('date', [$yr['from'], $yr['to']])
            ->get(['ac_reg', 'date', 'aoc', 'operator']);

        $targetsByAoc = $this->getMonthlySurveillanceTargets();
        $monthlyTarget = array_sum($targetsByAoc); // 65 (17 + 17 + 17 + 14)
        $quarterlyTarget = $monthlyTarget * 3;     // 195 (51 + 51 + 51 + 42)
        $yearlyTarget = $monthlyTarget * 12;       // 780

        $quarters = [];
        $totalDone = 0;

        for ($q = 1; $q <= 4; $q++) {
            $qRange = $this->getQuarterRange($year, $q);
            $doneByAoc = [];
            foreach (AcscFleetService::AOC_LIST as $a) {
                $doneByAoc[$a] = [];
            }

            foreach ($yearInspections as $insp) {
                $d = $insp->date->toDateString();
                if ($d < $qRange['from'] || $d > $qRange['to']) {
                    continue;
                }
                $aocNorm = $this->normalizeAoc($insp->aoc) ?? $this->normalizeAoc($insp->operator);
                if ($aocNorm && isset($doneByAoc[$aocNorm])) {
                    $doneByAoc[$aocNorm][$insp->ac_reg] = true;
                }
            }

            $byAoc = [];
            $qTarget = 0;
            $qDone = 0;
            foreach (AcscFleetService::AOC_LIST as $aoc) {
                $target = ($targetsByAoc[$aoc] ?? 17) * 3;
                $done = count($doneByAoc[$aoc] ?? []);
                $pct = $target > 0 ? round(($done / $target) * 100, 1) : 0.0;
                $byAoc[$aoc] = [
                    'target' => $target,
                    'done' => $done,
                    'pct' => $pct,
                ];
                $qTarget += $target;
                $qDone += $done;
            }

            $pct = $qTarget > 0 ? round(($qDone / $qTarget) * 100, 1) : 0.0;

            // Months elapsed in quarter
            if ($year < $currentYear || ($year === $currentYear && $q < $currentQuarter)) {
                $monthsElapsed = 3;
            } elseif ($year === $currentYear && $q === $currentQuarter) {
                $monthsElapsed = (($now->month - 1) % 3) + 1;
            } else {
                $monthsElapsed = 0;
            }

            $status = match (true) {
                $qDone >= $qTarget => 'achieved',
                $monthsElapsed === 0 => 'pending',
                $monthsElapsed === 3 => ($pct >= 100 ? 'achieved' : 'missed'),
                default => ($qDone >= ($qTarget * ($monthsElapsed / 3)) ? 'on-track' : 'missed'),
            };

            $quarters[] = [
                'quarter' => $q,
                'range' => $qRange,
                'target' => $qTarget,
                'done' => $qDone,
                'pct' => $pct,
                'status' => $status,
                'monthsElapsed' => $monthsElapsed,
                'byAoc' => $byAoc,
            ];

            $totalDone += $qDone;
        }

        // Monthly breakdown
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $mStart = Carbon::createFromDate($year, $m, 1)->startOfMonth()->toDateString();
            $mEnd = Carbon::createFromDate($year, $m, 1)->endOfMonth()->toDateString();

            $mDoneRegs = [];
            $mDoneByAoc = [];
            foreach (AcscFleetService::AOC_LIST as $a) {
                $mDoneByAoc[$a] = [];
            }

            foreach ($yearInspections as $insp) {
                $d = $insp->date->toDateString();
                if ($d >= $mStart && $d <= $mEnd) {
                    $mDoneRegs[$insp->ac_reg] = true;
                    $aocNorm = $this->normalizeAoc($insp->aoc) ?? $this->normalizeAoc($insp->operator);
                    if ($aocNorm && isset($mDoneByAoc[$aocNorm])) {
                        $mDoneByAoc[$aocNorm][$insp->ac_reg] = true;
                    }
                }
            }
            $mDone = count($mDoneRegs);
            $mPct = $monthlyTarget > 0 ? round(($mDone / $monthlyTarget) * 100, 1) : 0.0;

            // Per AOC breakdown for this month
            $byAocMonth = [];
            foreach (AcscFleetService::AOC_LIST as $aoc) {
                $aocTarget = $targetsByAoc[$aoc] ?? 17;
                $aocDone = count($mDoneByAoc[$aoc] ?? []);
                $aocPct = $aocTarget > 0 ? round(($aocDone / $aocTarget) * 100, 1) : 0.0;
                $aocStatus = match (true) {
                    $aocDone >= $aocTarget => 'achieved',
                    $year < $currentYear || ($year === $currentYear && $m < $now->month) => 'missed',
                    $year === $currentYear && $m === $now->month => ($aocDone >= ($aocTarget * ($now->day / $now->daysInMonth)) ? 'on-track' : 'missed'),
                    default => ($aocDone > 0 ? 'on-track' : 'pending'),
                };
                $byAocMonth[$aoc] = [
                    'target' => $aocTarget,
                    'done' => $aocDone,
                    'pct' => $aocPct,
                    'status' => $aocStatus,
                ];
            }

            // Month status: If achieved monthly target, mark achieved!
            $mStatus = match (true) {
                $mDone >= $monthlyTarget => 'achieved',
                $year < $currentYear || ($year === $currentYear && $m < $now->month) => ($mPct >= 100 ? 'achieved' : 'missed'),
                $year === $currentYear && $m === $now->month => ($mDone >= ($monthlyTarget * ($now->day / $now->daysInMonth)) ? 'on-track' : 'missed'),
                default => ($mDone > 0 ? 'on-track' : 'pending'),
            };

            $months[] = [
                'month' => $m,
                'name' => Carbon::createFromDate($year, $m, 1)->format('F'),
                'shortName' => Carbon::createFromDate($year, $m, 1)->format('M'),
                'range' => ['from' => $mStart, 'to' => $mEnd],
                'target' => $monthlyTarget,
                'done' => $mDone,
                'pct' => $mPct,
                'status' => $mStatus,
                'byAoc' => $byAocMonth,
            ];
        }

        // Count unique inspections across whole year
        $yearUniqueDone = count(array_unique($yearInspections->pluck('ac_reg')->toArray()));
        $yearPct = $yearlyTarget > 0 ? round(($yearUniqueDone / $yearlyTarget) * 100, 1) : 0.0;

        return [
            'year' => $year,
            'yearProgress' => [
                'target' => $yearlyTarget,
                'done' => $yearUniqueDone,
                'pct' => $yearPct,
            ],
            'targetsByAoc' => $targetsByAoc,
            'quarters' => $quarters,
            'months' => $months,
        ];
    }

    /**
     * Smart operational insights connecting ACSC findings to CBM.
     *
     * @return array<string, mixed>
     */
    public function getInsights(int $year, ?int $quarter): array
    {
        $range = $quarter ? $this->getQuarterRange($year, $quarter) : $this->getYearRange($year);

        // 1. Defect cross-reference with CBM nsrdi_logs
        $defects = AcscDefect::query()
            ->whereHas('inspection', fn ($q) => $q->whereBetween('date', [$range['from'], $range['to']]))
            ->get(['id', 'inspection_id', 'area', 'doc_type', 'no_doc', 'description']);

        $nsrdiNumbers = $defects->where('doc_type', 'NSRDI')
            ->pluck('no_doc')
            ->filter()
            ->map(fn ($no) => AcscDefectStatusResolver::canonicalDocNo($no))
            ->unique()
            ->values();

        $cbmMatches = $nsrdiNumbers->isNotEmpty()
            ? array_intersect_key($this->statusResolver->lookup(), $nsrdiNumbers->flip()->all())
            : [];

        $statusCounts = array_count_values($cbmMatches);
        $openInCbm = $statusCounts[AcscDefect::STATUS_OPEN] ?? 0;
        $closedInCbm = $statusCounts[AcscDefect::STATUS_CLOSED] ?? 0;

        // 2. Area scores average across fleet
        $areaAverages = DB::table('acsc_inspections')
            ->whereBetween('date', [$range['from'], $range['to']])
            ->selectRaw('aoc, avg(score_total) as avg_score, count(*) as count')
            ->groupBy('aoc')
            ->get();

        // 3. Top defective cabin items
        $defectsByArea = $defects->groupBy('area')->map(fn ($g) => $g->count())->sortDesc()->all();

        // 4. Surveyor breakdown
        $surveyorStats = DB::table('acsc_inspections')
            ->whereBetween('date', [$range['from'], $range['to']])
            ->selectRaw('surveyor, count(*) as count, round(avg(score_total), 2) as avg_score')
            ->groupBy('surveyor')
            ->orderByDesc('count')
            ->get();

        return [
            'total_defects' => $defects->count(),
            'nsrdi_defects_count' => $defects->where('doc_type', 'NSRDI')->count(),
            'cbm_matched_nsrdi' => count($cbmMatches),
            'cbm_open_nsrdi' => $openInCbm,
            'cbm_closed_nsrdi' => $closedInCbm,
            'defects_by_area' => $defectsByArea,
            'surveyor_stats' => $surveyorStats,
            'area_averages' => $areaAverages,
        ];
    }
}
