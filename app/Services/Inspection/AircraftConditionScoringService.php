<?php

declare(strict_types=1);

namespace App\Services\Inspection;

use App\Models\AcscInspection;
use App\Models\Aircraft;
use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\IctFinding;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\SelfAudit;
use App\Models\SelfAuditDefect;
use App\Services\Acsc\AcscDefectStatusResolver;
use App\Services\Acsc\AcscFleetService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Ict\IctFindingMatcher;
use App\Services\Master\MasterSettings;
use App\Support\AircraftCountryResolver;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AircraftConditionScoringService
{
    public const PERIOD_WEEKLY = 'weekly';

    public const PERIOD_MONTHLY = 'monthly';

    public const PERIOD_QUARTERLY = 'quarterly';

    public const PERIOD_ALL_TIME = 'all_time';

    public function __construct(
        protected AcscFleetService $fleetService,
        protected MasterSettings $masterSettings,
    ) {}

    /**
     * Current calendar week slot within the month (Week 1 = 1-7, ..., Week 5 = 29-end).
     *
     * @return array{year: int, month: int, week_no: int}
     */
    public function currentWeekInMonth(?Carbon $date = null): array
    {
        $d = ($date ? $date->copy() : now());

        return [
            'year' => $d->year,
            'month' => $d->month,
            'week_no' => min(5, (int) floor(($d->day - 1) / 7) + 1),
        ];
    }

    /**
     * Split a month into deterministic 7-day competition weeks (Minggu 1..4/5).
     *
     * @return array<int, array{week_no: int, short_label: string, label: string, from: string, to: string, is_current: bool, is_future: bool}>
     */
    public function weeksInMonth(int $year, int $month): array
    {
        $monthStart = Carbon::create($year, max(1, min(12, $month)), 1)->startOfDay();
        $daysInMonth = $monthStart->daysInMonth;
        $today = now()->toDateString();
        $monthShort = $monthStart->translatedFormat('M');

        $ranges = [
            1 => [1, min(7, $daysInMonth)],
            2 => [8, min(14, $daysInMonth)],
            3 => [15, min(21, $daysInMonth)],
            4 => [22, min(28, $daysInMonth)],
        ];
        if ($daysInMonth > 28) {
            $ranges[5] = [29, $daysInMonth];
        }

        $weeks = [];
        foreach ($ranges as $weekNo => [$d1, $d2]) {
            $from = $monthStart->copy()->day($d1)->toDateString();
            $to = $monthStart->copy()->day($d2)->toDateString();

            $weeks[] = [
                'week_no' => $weekNo,
                'short_label' => 'W'.$weekNo,
                'label' => "Minggu {$weekNo} ({$d1}-{$d2} {$monthShort})",
                'from' => $from,
                'to' => $to,
                'is_current' => $today >= $from && $today <= $to,
                'is_future' => $from > $today,
            ];
        }

        return $weeks;
    }

    /**
     * Resolve the active period window and its immediate comparison period.
     *
     * @return array{
     *     mode: string,
     *     from: ?string,
     *     to: string,
     *     as_of: string,
     *     label: string,
     *     week_no: int,
     *     prev: ?array{from: ?string, to: string, as_of: string, label: string}
     * }
     */
    public function resolvePeriod(string $periodMode, int $year, int $month, int $weekNo): array
    {
        $today = now()->toDateString();
        $safeMonth = max(1, min(12, $month));

        if ($periodMode === self::PERIOD_ALL_TIME) {
            return [
                'mode' => self::PERIOD_ALL_TIME,
                'from' => null,
                'to' => $today,
                'as_of' => $today,
                'label' => 'Semua Periode',
                'week_no' => $weekNo,
                'prev' => null,
            ];
        }

        if ($periodMode === self::PERIOD_QUARTERLY) {
            $toCarbon = now()->startOfDay();
            $fromCarbon = $toCarbon->copy()->subDays(89);
            $prevToCarbon = $fromCarbon->copy()->subDay();
            $prevFromCarbon = $prevToCarbon->copy()->subDays(89);

            return [
                'mode' => self::PERIOD_QUARTERLY,
                'from' => $fromCarbon->toDateString(),
                'to' => $toCarbon->toDateString(),
                'as_of' => $toCarbon->toDateString(),
                'label' => '90 Hari Terakhir',
                'week_no' => $weekNo,
                'prev' => [
                    'from' => $prevFromCarbon->toDateString(),
                    'to' => $prevToCarbon->toDateString(),
                    'as_of' => $prevToCarbon->toDateString(),
                    'label' => '90 Hari Sebelumnya',
                ],
            ];
        }

        if ($periodMode === self::PERIOD_MONTHLY) {
            $start = Carbon::create($year, $safeMonth, 1)->startOfDay();
            $end = $start->copy()->endOfMonth()->startOfDay();
            $prevStart = $start->copy()->subMonth()->startOfMonth();
            $prevEnd = $prevStart->copy()->endOfMonth()->startOfDay();

            $fromStr = $start->toDateString();
            $toStr = $end->toDateString();

            return [
                'mode' => self::PERIOD_MONTHLY,
                'from' => $fromStr,
                'to' => $toStr,
                'as_of' => min($toStr, $today),
                'label' => $start->translatedFormat('F Y'),
                'week_no' => $weekNo,
                'prev' => [
                    'from' => $prevStart->toDateString(),
                    'to' => $prevEnd->toDateString(),
                    'as_of' => min($prevEnd->toDateString(), $today),
                    'label' => $prevStart->translatedFormat('F Y'),
                ],
            ];
        }

        // Default: Weekly
        $weeks = $this->weeksInMonth($year, $safeMonth);
        $selectedWeek = null;
        foreach ($weeks as $w) {
            if ($w['week_no'] === $weekNo) {
                $selectedWeek = $w;
                break;
            }
        }
        if ($selectedWeek === null) {
            $selectedWeek = end($weeks);
        }

        $prevWeek = null;
        if ($selectedWeek['week_no'] > 1) {
            foreach ($weeks as $w) {
                if ($w['week_no'] === $selectedWeek['week_no'] - 1) {
                    $prevWeek = $w;
                    break;
                }
            }
        } else {
            $prevMonthCarbon = Carbon::create($year, $safeMonth, 1)->subMonth();
            $prevWeeks = $this->weeksInMonth($prevMonthCarbon->year, $prevMonthCarbon->month);
            $prevWeek = end($prevWeeks) ?: null;
        }

        return [
            'mode' => self::PERIOD_WEEKLY,
            'from' => $selectedWeek['from'],
            'to' => $selectedWeek['to'],
            'as_of' => min($selectedWeek['to'], $today),
            'label' => $selectedWeek['label'],
            'week_no' => $selectedWeek['week_no'],
            'prev' => $prevWeek ? [
                'from' => $prevWeek['from'],
                'to' => $prevWeek['to'],
                'as_of' => min($prevWeek['to'], $today),
                'label' => $prevWeek['label'],
            ] : null,
        ];
    }

    /**
     * Current scoring formula configuration (weights, penalties, grade thresholds).
     *
     * @return array{
     *     weights: array{acsc: float, nsrdi: float, self_audit: float, ict: float, dmi: float, cml: float},
     *     penalties: array{nsrdi_open: float, nsrdi_overdue: float, dmi_open: float, dmi_overdue: float, ict_open: float, ict_overdue: float, cml_open: float},
     *     grades: array{A: float, B: float, C: float}
     * }
     */
    public function formulaConfig(): array
    {
        return [
            'weights' => [
                'acsc' => (float) $this->masterSettings->operationalRule('AC_COND_W_ACSC', 25),
                'nsrdi' => (float) $this->masterSettings->operationalRule('AC_COND_W_NSRDI', 20),
                'self_audit' => (float) $this->masterSettings->operationalRule('AC_COND_W_SELF_AUDIT', 15),
                'ict' => (float) $this->masterSettings->operationalRule('AC_COND_W_ICT', 15),
                'dmi' => (float) $this->masterSettings->operationalRule('AC_COND_W_DMI', 15),
                'cml' => (float) $this->masterSettings->operationalRule('AC_COND_W_CML', 10),
            ],
            'penalties' => [
                'nsrdi_open' => (float) $this->masterSettings->operationalRule('AC_COND_PEN_NSRDI_OPEN', 2.0),
                'nsrdi_overdue' => (float) $this->masterSettings->operationalRule('AC_COND_PEN_NSRDI_OVERDUE', 5.0),
                'dmi_open' => (float) $this->masterSettings->operationalRule('AC_COND_PEN_DMI_OPEN', 3.0),
                'dmi_overdue' => (float) $this->masterSettings->operationalRule('AC_COND_PEN_DMI_OVERDUE', 6.0),
                'ict_open' => (float) $this->masterSettings->operationalRule('AC_COND_PEN_ICT_OPEN', 2.0),
                'ict_overdue' => (float) $this->masterSettings->operationalRule('AC_COND_PEN_ICT_OVERDUE', 4.0),
                'cml_open' => (float) $this->masterSettings->operationalRule('AC_COND_PEN_CML_OPEN', 1.5),
            ],
            'grades' => [
                'A' => (float) $this->masterSettings->operationalRule('ACSC_GRADE_A', (float) config('acsc.grades.A', 90)),
                'B' => (float) $this->masterSettings->operationalRule('ACSC_GRADE_B', (float) config('acsc.grades.B', 80)),
                'C' => (float) $this->masterSettings->operationalRule('ACSC_GRADE_C', (float) config('acsc.grades.C', 60)),
            ],
        ];
    }

    /**
     * Build complete fleet assessment, Top 10 Best/Worst, summary stats, and week-over-week deltas.
     *
     * @return array{
     *     period: array<string, mixed>,
     *     formula: array<string, mixed>,
     *     rows: array<int, array<string, mixed>>,
     *     ranked: array<int, array<string, mixed>>,
     *     top10: array<int, array<string, mixed>>,
     *     worst10: array<int, array<string, mixed>>,
     *     summary: array<string, mixed>,
     *     countries: array<int, array{code: string, name: string, prefix: string, label: string, count: int}>,
     *     aocs: array<int, string>,
     *     types: array<int, string>
     * }
     */
    public function evaluateFleet(
        string $periodMode = self::PERIOD_WEEKLY,
        ?int $year = null,
        ?int $month = null,
        ?int $weekNo = null,
        string $aocFilter = '',
        string $typeFilter = '',
        string $countryFilter = '',
    ): array {
        $currentSlot = $this->currentWeekInMonth();
        $y = $year ?? $currentSlot['year'];
        $m = $month ?? $currentSlot['month'];
        $w = $weekNo ?? $currentSlot['week_no'];

        $period = $this->resolvePeriod($periodMode, $y, $m, $w);
        $formula = $this->formulaConfig();

        $current = $this->scoreDataset($period['from'], $period['as_of'], $formula);

        $countryRows = $this->filterRawRows($current['rows'], '', '', $countryFilter);
        $aocSet = [];
        foreach ($countryRows as $r) {
            $a = trim((string) ($r['aoc'] ?? ''));
            if ($a !== '') {
                $aocSet[$a] = true;
            }
        }
        $availableAocs = array_keys($aocSet);
        sort($availableAocs);

        $effectiveAocFilter = trim($aocFilter);
        if ($effectiveAocFilter !== '') {
            $upperAocs = array_map('strtoupper', $availableAocs);
            if (! in_array(strtoupper($effectiveAocFilter), $upperAocs, true)) {
                $effectiveAocFilter = '';
            }
        }

        $aocRows = $this->filterRawRows($countryRows, $effectiveAocFilter, '');
        $typeSet = [];
        foreach ($aocRows as $r) {
            $t = trim((string) ($r['type'] ?? ''));
            if ($t !== '') {
                $typeSet[$t] = true;
            }
        }
        $availableTypes = array_keys($typeSet);
        sort($availableTypes);

        $effectiveTypeFilter = trim($typeFilter);
        if ($effectiveTypeFilter !== '') {
            $upperAvailable = array_map('strtoupper', $availableTypes);
            if (! in_array(strtoupper($effectiveTypeFilter), $upperAvailable, true)) {
                $effectiveTypeFilter = '';
            }
        }

        $prevByReg = [];
        if ($period['prev'] !== null) {
            $prevData = $this->scoreDataset($period['prev']['from'], $period['prev']['as_of'], $formula);
            $prevRanked = $this->rankRows($this->filterRawRows($prevData['rows'], $effectiveAocFilter, $effectiveTypeFilter, $countryFilter));
            foreach ($prevRanked as $pRow) {
                $prevByReg[$pRow['reg_norm']] = [
                    'rank' => $pRow['rank'],
                    'final_score' => $pRow['final_score'],
                ];
            }
        }

        $filteredRows = $this->filterRawRows($aocRows, '', $effectiveTypeFilter);
        $ranked = $this->rankRows($filteredRows);
        $rankedMap = [];
        foreach ($ranked as $idx => $r) {
            $prev = $prevByReg[$r['reg_norm']] ?? null;
            $ranked[$idx]['prev_rank'] = $prev ? $prev['rank'] : null;
            $ranked[$idx]['rank_delta'] = $prev ? ($prev['rank'] - $r['rank']) : null;
            $ranked[$idx]['prev_score'] = $prev ? $prev['final_score'] : null;
            $ranked[$idx]['score_delta'] = $prev ? round($r['final_score'] - $prev['final_score'], 2) : null;
            $rankedMap[$r['reg_norm']] = $ranked[$idx];
        }

        // Attach rank metadata to full filtered list (active ranked first, grounded after)
        $allRows = [];
        foreach ($ranked as $r) {
            $allRows[] = $r;
        }
        foreach ($filteredRows as $r) {
            if ($r['is_grounded'] && ! isset($rankedMap[$r['reg_norm']])) {
                $r['rank'] = null;
                $r['prev_rank'] = null;
                $r['rank_delta'] = null;
                $r['prev_score'] = null;
                $r['score_delta'] = null;
                $allRows[] = $r;
            }
        }

        $top10 = array_slice($ranked, 0, 10);

        $worst10 = $ranked;
        usort($worst10, static function (array $a, array $b): int {
            return $a['final_score'] <=> $b['final_score']
                ?: $b['overdue_total'] <=> $a['overdue_total']
                ?: $b['open_total'] <=> $a['open_total']
                ?: $a['closed_total'] <=> $b['closed_total']
                ?: strcmp($a['reg'], $b['reg']);
        });
        $worst10 = array_slice($worst10, 0, 10);

        $gradeCounts = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
        $vipReadyCount = 0;
        $scoreSum = 0.0;
        $overdueTotal = 0;
        $openTotal = 0;
        $groundedCount = 0;

        foreach ($filteredRows as $r) {
            if ($r['is_grounded']) {
                $groundedCount++;
            } else {
                $gradeCounts[$r['grade']] = ($gradeCounts[$r['grade']] ?? 0) + 1;
                if ($r['vip_ready']) {
                    $vipReadyCount++;
                }
                $scoreSum += $r['final_score'];
            }
            $overdueTotal += $r['overdue_total'];
            $openTotal += $r['open_total'];
        }

        $activeCount = count($ranked);

        return [
            'period' => $period,
            'formula' => $formula,
            'rows' => $allRows,
            'ranked' => $ranked,
            'top10' => $top10,
            'worst10' => $worst10,
            'summary' => [
                'total_fleet' => count($filteredRows),
                'active_count' => $activeCount,
                'grounded_count' => $groundedCount,
                'vip_ready_count' => $vipReadyCount,
                'avg_score' => $activeCount > 0 ? round($scoreSum / $activeCount, 2) : 0.0,
                'grade_counts' => $gradeCounts,
                'overdue_total' => $overdueTotal,
                'open_total' => $openTotal,
                'leader' => $top10[0] ?? null,
            ],
            'countries' => $current['countries'],
            'aocs' => $availableAocs,
            'types' => $availableTypes,
        ];
    }

    /**
     * Cached current-week condition map keyed by normalized aircraft registration.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getCurrentWeekConditionMap(): array
    {
        $slot = $this->currentWeekInMonth();
        $opsVersion = app(DashboardSummarySyncService::class)->opsCacheVersion();
        $cacheKey = "cbm_ac_cond_map_v{$opsVersion}_{$slot['year']}_{$slot['month']}_{$slot['week_no']}";

        return Cache::remember($cacheKey, 300, function () use ($slot): array {
            $eval = $this->evaluateFleet(
                self::PERIOD_WEEKLY,
                $slot['year'],
                $slot['month'],
                $slot['week_no']
            );

            $periodLabel = (string) ($eval['period']['label'] ?? '');
            $map = [];
            foreach ($eval['rows'] as $row) {
                $map[$row['reg_norm']] = [
                    ...$row,
                    'period_label' => $periodLabel,
                ];
            }

            return $map;
        });
    }

    /**
     * Monthly Weekly Champions strip showing #1, #2, #3 podium and VIP Grade A counts per week.
     *
     * @return array<int, array{
     *     week_no: int,
     *     short_label: string,
     *     label: string,
     *     from: string,
     *     to: string,
     *     is_current: bool,
     *     is_future: bool,
     *     podium: array<int, array{rank: int, reg: string, aoc: string, type: string, final_score: float, grade: string, vip_ready: bool, rank_delta: ?int}>,
     *     vip_ready_count: int,
     *     avg_score: float,
     *     active_count: int
     * }>
     */
    public function getMonthlyWeeklyChampions(int $year, int $month, string $aocFilter = '', string $typeFilter = '', string $countryFilter = ''): array
    {
        $opsVersion = app(DashboardSummarySyncService::class)->opsCacheVersion();
        $cacheKey = "cbm_ac_cond_weekly_v{$opsVersion}_".md5(json_encode([
            'y' => $year,
            'm' => $month,
            'country' => strtoupper(trim($countryFilter)),
            'aoc' => strtoupper(trim($aocFilter)),
            'type' => strtoupper(trim($typeFilter)),
        ]));

        return Cache::remember($cacheKey, 600, function () use ($year, $month, $aocFilter, $typeFilter, $countryFilter): array {
            $weeks = $this->weeksInMonth($year, $month);
            $out = [];

            foreach ($weeks as $w) {
                if ($w['is_future']) {
                    $out[] = [
                        ...$w,
                        'podium' => [],
                        'vip_ready_count' => 0,
                        'avg_score' => 0.0,
                        'active_count' => 0,
                    ];

                    continue;
                }

                $eval = $this->evaluateFleet(
                    self::PERIOD_WEEKLY,
                    $year,
                    $month,
                    $w['week_no'],
                    $aocFilter,
                    $typeFilter,
                    $countryFilter
                );

                $podium = [];
                foreach (array_slice($eval['ranked'], 0, 3) as $item) {
                    $podium[] = [
                        'rank' => $item['rank'],
                        'reg' => $item['reg'],
                        'aoc' => $item['aoc'],
                        'type' => $item['type'],
                        'final_score' => $item['final_score'],
                        'grade' => $item['grade'],
                        'vip_ready' => $item['vip_ready'],
                        'rank_delta' => $item['rank_delta'],
                    ];
                }

                $out[] = [
                    ...$w,
                    'podium' => $podium,
                    'vip_ready_count' => (int) $eval['summary']['vip_ready_count'],
                    'avg_score' => (float) $eval['summary']['avg_score'],
                    'active_count' => (int) $eval['summary']['active_count'],
                ];
            }

            return $out;
        });
    }

    /**
     * Detailed scoring & open/overdue penalty breakdown for one aircraft registration.
     *
     * @return ?array{
     *     aircraft: array<string, mixed>,
     *     period: array<string, mixed>,
     *     formula: array<string, mixed>,
     *     active_items: array<int, array<string, mixed>>,
     *     dmi_open_items: array<int, array<string, mixed>>,
     *     nsrdi_open_items: array<int, array<string, mixed>>,
     *     other_open_items: array<int, array<string, mixed>>
     * }
     */
    public function getAircraftBreakdown(
        string $registration,
        string $periodMode = self::PERIOD_WEEKLY,
        ?int $year = null,
        ?int $month = null,
        ?int $weekNo = null,
    ): ?array {
        $regNorm = IctFindingMatcher::normalizeRegistration($registration);
        if ($regNorm === '') {
            return null;
        }

        $eval = $this->evaluateFleet($periodMode, $year, $month, $weekNo);
        $target = null;
        foreach ($eval['rows'] as $row) {
            if ($row['reg_norm'] === $regNorm) {
                $target = $row;
                break;
            }
        }

        if ($target === null) {
            return null;
        }

        $asOf = $eval['period']['as_of'];
        $penalties = $eval['formula']['penalties'];
        $activeItems = $this->collectActivePenaltyItemsForReg($regNorm, $asOf, $penalties);

        return [
            'aircraft' => $target,
            'period' => $eval['period'],
            'formula' => $eval['formula'],
            'active_items' => $activeItems,
            'dmi_open_items' => array_values(array_filter($activeItems, static fn (array $it): bool => ($it['group'] ?? '') === 'dmi')),
            'nsrdi_open_items' => array_values(array_filter($activeItems, static fn (array $it): bool => ($it['group'] ?? '') === 'nsrdi')),
            'other_open_items' => array_values(array_filter($activeItems, static fn (array $it): bool => ($it['group'] ?? '') === 'other')),
        ];
    }

    /**
     * Batch-compute raw scores for every aircraft up to $asOf and closure rates over [$from, $asOf].
     *
     * @param  array<string, mixed>  $formula
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     countries: array<int, array{code: string, name: string, prefix: string, label: string, count: int}>,
     *     aocs: array<int, string>,
     *     types: array<int, string>
     * }
     */
    private function scoreDataset(?string $from, string $asOf, array $formula): array
    {
        $aircraftList = Aircraft::query()->orderBy('registration')->get();
        $fleetMeta = [];
        $countrySet = [];
        $aocSet = [];
        $typeSet = [];

        foreach ($aircraftList as $ac) {
            $regNorm = IctFindingMatcher::normalizeRegistration($ac->registration);
            if ($regNorm === '') {
                continue;
            }

            $aoc = $this->fleetService->getAocGroup($ac->maskapai);
            if ($aoc === null) {
                $rawMaskapai = strtoupper(trim((string) $ac->maskapai));
                $aoc = $rawMaskapai !== '' ? $rawMaskapai : 'OTHER';
            }
            $type = trim((string) ($ac->tipe ?? $ac->type_raw ?? ''));
            $isGrounded = $this->fleetService->isGrounded($ac->status);
            $country = AircraftCountryResolver::resolve($ac->registration);

            $fleetMeta[$regNorm] = [
                'reg' => trim((string) $ac->registration),
                'reg_norm' => $regNorm,
                'country_code' => $country['code'],
                'country_name' => $country['name'],
                'country_prefix' => $country['prefix'],
                'country_label' => $country['label'],
                'aoc' => $aoc,
                'operator' => trim((string) $ac->maskapai),
                'type' => $type,
                'status' => trim((string) ($ac->status ?: 'Aktif')),
                'is_grounded' => $isGrounded,
            ];

            if (! isset($countrySet[$country['code']])) {
                $countrySet[$country['code']] = [
                    ...$country,
                    'count' => 0,
                ];
            }
            $countrySet[$country['code']]['count']++;

            $aocSet[$aoc] = true;
            if ($type !== '') {
                $typeSet[$type] = true;
            }
        }

        // 1. Latest AC Surveillance per aircraft up to $asOf
        $acscLatest = [];
        if (Schema::hasTable('acsc_inspections')) {
            $acscRows = AcscInspection::query()
                ->whereDate('date', '<=', $asOf)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get(['ac_reg', 'score_total', 'grade', 'date']);

            foreach ($acscRows as $row) {
                $regNorm = IctFindingMatcher::normalizeRegistration($row->ac_reg);
                if ($regNorm === '' || isset($acscLatest[$regNorm])) {
                    continue;
                }
                $acscLatest[$regNorm] = [
                    'score' => round((float) $row->score_total, 2),
                    'grade' => (string) ($row->grade ?: 'D'),
                    'date' => $this->normalizeDate($row->date),
                ];
            }
        }

        // 2. Latest Self Audit (aircraft only) per aircraft up to $asOf
        $selfAuditLatest = [];
        if (Schema::hasTable('self_audits')) {
            $saRows = SelfAudit::query()
                ->where('audit_type', SelfAudit::TYPE_AIRCRAFT)
                ->whereDate('plan_date', '<=', $asOf)
                ->orderByDesc('plan_date')
                ->orderByDesc('id')
                ->get(['ac_reg', 'score', 'plan_date']);

            foreach ($saRows as $row) {
                $regNorm = IctFindingMatcher::normalizeRegistration($row->ac_reg);
                if ($regNorm === '' || isset($selfAuditLatest[$regNorm])) {
                    continue;
                }
                $selfAuditLatest[$regNorm] = [
                    'score' => round((float) $row->score, 2),
                    'date' => $this->normalizeDate($row->plan_date),
                ];
            }
        }

        // 3. NSRDI Logs + NSRDI Overdues (merged & deduplicated per aircraft by canonical doc no)
        $nsrdiBuckets = [];
        $knownDocsByReg = [];
        $nsrdiMerged = [];

        if (Schema::hasTable('nsrdi_logs')) {
            $nsrdiLogRows = NsrdiLog::query()->toBase()->get([
                'id', 'aircraft_registration', 'nsrdi_number', 'status', 'plan_date', 'report_date', 'due_date', 'close_date', 'created_at',
            ]);

            foreach ($nsrdiLogRows as $row) {
                $regNorm = IctFindingMatcher::normalizeRegistration($row->aircraft_registration);
                if ($regNorm === '') {
                    continue;
                }

                $effDate = $this->normalizeDate($row->plan_date)
                    ?? $this->normalizeDate($row->report_date)
                    ?? $this->normalizeDate($row->created_at);
                if ($effDate !== null && $effDate > $asOf) {
                    continue;
                }

                $docKey = AcscDefectStatusResolver::canonicalDocNo($row->nsrdi_number);
                if ($docKey !== '') {
                    $knownDocsByReg[$regNorm][$docKey] = true;
                }
                $entryKey = $docKey !== '' ? 'doc:'.$docKey : 'log:'.$row->id;

                $closeDate = $this->normalizeDate($row->close_date);
                $isClosed = strtolower(trim((string) $row->status)) === 'closed'
                    && ($closeDate === null || $closeDate <= $asOf);
                $dueDate = $this->normalizeDate($row->due_date);

                $existing = $nsrdiMerged[$regNorm][$entryKey] ?? null;
                if ($existing === null) {
                    $nsrdiMerged[$regNorm][$entryKey] = [
                        'closed' => $isClosed,
                        'closed_in_period' => $isClosed && $this->inPeriod($closeDate ?? $effDate, $from, $asOf),
                        'overdue' => ! $isClosed && $dueDate !== null && $dueDate < $asOf,
                        'eff_date' => $effDate,
                    ];
                } else {
                    // Prefer Closed if any entry is Closed by $asOf; preserve earlier due date / in-period close
                    $mergedClosed = $existing['closed'] || $isClosed;
                    $mergedClosedInPeriod = $existing['closed_in_period']
                        || ($isClosed && $this->inPeriod($closeDate ?? $effDate, $from, $asOf));
                    $mergedOverdue = ! $mergedClosed && ($existing['overdue'] || ($dueDate !== null && $dueDate < $asOf));

                    $nsrdiMerged[$regNorm][$entryKey] = [
                        'closed' => $mergedClosed,
                        'closed_in_period' => $mergedClosedInPeriod,
                        'overdue' => $mergedOverdue,
                        'eff_date' => $existing['eff_date'] ?? $effDate,
                    ];
                }
            }
        }

        if (Schema::hasTable('nsrdi_overdues')) {
            $overdueRows = NsrdiOverdue::query()->toBase()->get([
                'id', 'aircraft_registration', 'nsrdi_number', 'mddr', 'status', 'report_date', 'due_date', 'closed_at', 'created_at',
            ]);

            foreach ($overdueRows as $row) {
                $regNorm = IctFindingMatcher::normalizeRegistration($row->aircraft_registration);
                if ($regNorm === '') {
                    continue;
                }

                $effDate = $this->normalizeDate($row->report_date) ?? $this->normalizeDate($row->created_at);
                if ($effDate !== null && $effDate > $asOf) {
                    continue;
                }

                $docKey = AcscDefectStatusResolver::canonicalDocNo($row->nsrdi_number ?: $row->mddr);
                if ($docKey !== '') {
                    $knownDocsByReg[$regNorm][$docKey] = true;
                }
                $entryKey = $docKey !== '' ? 'doc:'.$docKey : 'ovd:'.$row->id;

                $closedAt = $this->normalizeDate($row->closed_at);
                $isClosed = strtolower(trim((string) $row->status)) === 'closed'
                    && ($closedAt === null || $closedAt <= $asOf);
                // Any open item in nsrdi_overdues is inherently overdue unless closed by $asOf.
                $existing = $nsrdiMerged[$regNorm][$entryKey] ?? null;
                if ($existing === null) {
                    $nsrdiMerged[$regNorm][$entryKey] = [
                        'closed' => $isClosed,
                        'closed_in_period' => $isClosed && $this->inPeriod($closedAt ?? $effDate, $from, $asOf),
                        'overdue' => ! $isClosed,
                        'eff_date' => $effDate,
                    ];
                } else {
                    if ($existing['closed']) {
                        continue;
                    }
                    if (! $isClosed) {
                        $nsrdiMerged[$regNorm][$entryKey]['overdue'] = true;
                    } else {
                        $nsrdiMerged[$regNorm][$entryKey] = [
                            'closed' => true,
                            'closed_in_period' => $existing['closed_in_period'] || $this->inPeriod($closedAt ?? $effDate, $from, $asOf),
                            'overdue' => false,
                            'eff_date' => $existing['eff_date'] ?? $effDate,
                        ];
                    }
                }
            }
        }

        foreach ($nsrdiMerged as $regNorm => $entries) {
            $closedPeriod = 0;
            $openNonOverdue = 0;
            $overdue = 0;
            foreach ($entries as $e) {
                if ($e['closed']) {
                    if ($e['closed_in_period']) {
                        $closedPeriod++;
                    }
                } elseif ($e['overdue']) {
                    $overdue++;
                } else {
                    $openNonOverdue++;
                }
            }
            $nsrdiBuckets[$regNorm] = [
                'closed' => $closedPeriod,
                'open' => $openNonOverdue + $overdue,
                'open_non_overdue' => $openNonOverdue,
                'overdue' => $overdue,
            ];
        }

        // 4. DMI Logs
        $dmiBuckets = [];
        if (Schema::hasTable('dmi_logs')) {
            $dmiRows = DmiLog::query()->toBase()->get([
                'aircraft_registration', 'status', 'date', 'plan_date', 'close_date', 'due_date_dmi', 'created_at',
            ]);

            foreach ($dmiRows as $row) {
                $regNorm = IctFindingMatcher::normalizeRegistration($row->aircraft_registration);
                if ($regNorm === '') {
                    continue;
                }

                $effDate = $this->normalizeDate($row->date)
                    ?? $this->normalizeDate($row->plan_date)
                    ?? $this->normalizeDate($row->created_at);
                if ($effDate !== null && $effDate > $asOf) {
                    continue;
                }

                $closeDate = $this->normalizeDate($row->close_date);
                $isClosed = strtolower(trim((string) $row->status)) === 'closed'
                    && ($closeDate === null || $closeDate <= $asOf);
                $dueDate = $this->normalizeDate($row->due_date_dmi);

                if (! isset($dmiBuckets[$regNorm])) {
                    $dmiBuckets[$regNorm] = ['closed' => 0, 'open' => 0, 'open_non_overdue' => 0, 'overdue' => 0];
                }

                if ($isClosed) {
                    if ($this->inPeriod($closeDate ?? $effDate, $from, $asOf)) {
                        $dmiBuckets[$regNorm]['closed']++;
                    }
                } else {
                    $dmiBuckets[$regNorm]['open']++;
                    if ($dueDate !== null && $dueDate < $asOf) {
                        $dmiBuckets[$regNorm]['overdue']++;
                    } else {
                        $dmiBuckets[$regNorm]['open_non_overdue']++;
                    }
                }
            }
        }

        // 5. CML Defect Logs
        $cmlBuckets = [];
        if (Schema::hasTable('cml_logs')) {
            $cmlRows = CmlLog::query()->toBase()
                ->whereRaw("UPPER(COALESCE(NULLIF(TRIM(kind), ''), 'CML')) = ?", ['CML'])
                ->get(['aircraft_registration', 'no_doc', 'status', 'date', 'created_at']);

            foreach ($cmlRows as $row) {
                $regNorm = IctFindingMatcher::normalizeRegistration($row->aircraft_registration);
                if ($regNorm === '') {
                    continue;
                }

                $effDate = $this->normalizeDate($row->date) ?? $this->normalizeDate($row->created_at);
                if ($effDate !== null && $effDate > $asOf) {
                    continue;
                }

                $docKey = AcscDefectStatusResolver::canonicalDocNo($row->no_doc);
                if ($docKey !== '') {
                    $knownDocsByReg[$regNorm][$docKey] = true;
                }

                if (! isset($cmlBuckets[$regNorm])) {
                    $cmlBuckets[$regNorm] = ['closed' => 0, 'open' => 0];
                }

                $isClosed = strtolower(trim((string) $row->status)) === 'closed';
                if ($isClosed) {
                    if ($this->inPeriod($effDate, $from, $asOf)) {
                        $cmlBuckets[$regNorm]['closed']++;
                    }
                } else {
                    $cmlBuckets[$regNorm]['open']++;
                }
            }
        }

        // 6. Inspection / ICT Findings + Unlinked Self Audit Defects (with anti-double counting via canonical no_doc)
        $ictBuckets = [];
        if (Schema::hasTable('ict_findings')) {
            $ictRows = IctFinding::query()->toBase()->get([
                'aircraft_registration', 'no_doc', 'doc_source', 'doc_status', 'status',
                'date', 'perform_date', 'due_date', 'closed_date', 'closed_date_doc', 'created_at',
            ]);

            foreach ($ictRows as $row) {
                $regNorm = IctFindingMatcher::normalizeRegistration($row->aircraft_registration);
                if ($regNorm === '') {
                    continue;
                }

                $effDate = $this->normalizeDate($row->perform_date)
                    ?? $this->normalizeDate($row->date)
                    ?? $this->normalizeDate($row->created_at);
                if ($effDate !== null && $effDate > $asOf) {
                    continue;
                }

                // Avoid double-counting findings already tracked via an NSRDI or CML document on this aircraft
                $docKey = AcscDefectStatusResolver::canonicalDocNo($row->no_doc);
                if ($docKey !== '' && isset($knownDocsByReg[$regNorm][$docKey])) {
                    continue;
                }

                $hasPeak = trim((string) $row->no_doc) !== ''
                    && in_array((string) $row->doc_source, IctFinding::PEAK_DOC_SOURCES, true);

                if ($hasPeak) {
                    $closedDate = $this->normalizeDate($row->closed_date_doc);
                    $isClosed = strtolower(trim((string) $row->doc_status)) === 'closed'
                        && ($closedDate === null || $closedDate <= $asOf);
                } else {
                    $closedDate = $this->normalizeDate($row->closed_date);
                    $isClosed = strtolower(trim((string) $row->status)) === 'closed'
                        && ($closedDate === null || $closedDate <= $asOf);
                }

                $dueDate = $this->normalizeDate($row->due_date);

                if (! isset($ictBuckets[$regNorm])) {
                    $ictBuckets[$regNorm] = ['closed' => 0, 'open' => 0, 'open_non_overdue' => 0, 'overdue' => 0];
                }

                if ($isClosed) {
                    if ($this->inPeriod($closedDate ?? $effDate, $from, $asOf)) {
                        $ictBuckets[$regNorm]['closed']++;
                    }
                } else {
                    $ictBuckets[$regNorm]['open']++;
                    if ($dueDate !== null && $dueDate < $asOf) {
                        $ictBuckets[$regNorm]['overdue']++;
                    } else {
                        $ictBuckets[$regNorm]['open_non_overdue']++;
                    }
                }
            }
        }

        if (Schema::hasTable('self_audit_defects') && Schema::hasTable('self_audits')) {
            $saDefectRows = SelfAuditDefect::query()
                ->join('self_audits as sa', 'sa.id', '=', 'self_audit_defects.self_audit_id')
                ->whereNull('self_audit_defects.ict_finding_id')
                ->where('sa.audit_type', SelfAudit::TYPE_AIRCRAFT)
                ->toBase()
                ->get([
                    'sa.ac_reg',
                    'sa.plan_date',
                    'self_audit_defects.status',
                    'self_audit_defects.closed_at',
                ]);

            foreach ($saDefectRows as $row) {
                $regNorm = IctFindingMatcher::normalizeRegistration($row->ac_reg);
                if ($regNorm === '') {
                    continue;
                }

                $effDate = $this->normalizeDate($row->plan_date);
                if ($effDate !== null && $effDate > $asOf) {
                    continue;
                }

                $closedAt = $this->normalizeDate($row->closed_at);
                $isClosed = strtolower(trim((string) $row->status)) === 'closed'
                    && ($closedAt === null || $closedAt <= $asOf);

                if (! isset($ictBuckets[$regNorm])) {
                    $ictBuckets[$regNorm] = ['closed' => 0, 'open' => 0, 'open_non_overdue' => 0, 'overdue' => 0];
                }

                if ($isClosed) {
                    if ($this->inPeriod($closedAt ?? $effDate, $from, $asOf)) {
                        $ictBuckets[$regNorm]['closed']++;
                    }
                } else {
                    $ictBuckets[$regNorm]['open']++;
                    $ictBuckets[$regNorm]['open_non_overdue']++;
                }
            }
        }

        $weights = $formula['weights'];
        $penalties = $formula['penalties'];
        $grades = $formula['grades'];

        $rows = [];
        foreach ($fleetMeta as $regNorm => $meta) {
            $acsc = $acscLatest[$regNorm] ?? null;
            $selfAudit = $selfAuditLatest[$regNorm] ?? null;

            $nsrdi = $nsrdiBuckets[$regNorm] ?? ['closed' => 0, 'open' => 0, 'open_non_overdue' => 0, 'overdue' => 0];
            $dmi = $dmiBuckets[$regNorm] ?? ['closed' => 0, 'open' => 0, 'open_non_overdue' => 0, 'overdue' => 0];
            $cml = $cmlBuckets[$regNorm] ?? ['closed' => 0, 'open' => 0];
            $ict = $ictBuckets[$regNorm] ?? ['closed' => 0, 'open' => 0, 'open_non_overdue' => 0, 'overdue' => 0];

            $nsrdiScore = $this->closureRate($nsrdi['closed'], $nsrdi['open']);
            $dmiScore = $this->closureRate($dmi['closed'], $dmi['open']);
            $cmlScore = $this->closureRate($cml['closed'], $cml['open']);
            $ictScore = $this->closureRate($ict['closed'], $ict['open']);

            $componentScores = [
                'acsc' => $acsc !== null ? $acsc['score'] : null,
                'nsrdi' => $nsrdiScore,
                'self_audit' => $selfAudit !== null ? $selfAudit['score'] : null,
                'ict' => $ictScore,
                'dmi' => $dmiScore,
                'cml' => $cmlScore,
            ];

            $activeWeightSum = 0.0;
            $weightedSum = 0.0;
            foreach ($componentScores as $key => $val) {
                if ($val === null) {
                    continue;
                }
                $w = (float) ($weights[$key] ?? 0.0);
                if ($w <= 0) {
                    continue;
                }
                $activeWeightSum += $w;
                $weightedSum += $val * $w;
            }

            $baseScore = $activeWeightSum > 0 ? round($weightedSum / $activeWeightSum, 2) : 0.0;

            $penaltyNsrdi = round(
                ($nsrdi['open_non_overdue'] * $penalties['nsrdi_open'])
                + ($nsrdi['overdue'] * $penalties['nsrdi_overdue']),
                2
            );
            $penaltyDmi = round(
                ($dmi['open_non_overdue'] * $penalties['dmi_open'])
                + ($dmi['overdue'] * $penalties['dmi_overdue']),
                2
            );
            $penaltyIct = round(
                ($ict['open_non_overdue'] * $penalties['ict_open'])
                + ($ict['overdue'] * $penalties['ict_overdue']),
                2
            );
            $penaltyCml = round($cml['open'] * $penalties['cml_open'], 2);

            $totalPenalty = round($penaltyNsrdi + $penaltyDmi + $penaltyIct + $penaltyCml, 2);
            $finalScore = round(max(0.0, min(100.0, $baseScore - $totalPenalty)), 2);

            $grade = match (true) {
                $finalScore >= $grades['A'] => 'A',
                $finalScore >= $grades['B'] => 'B',
                $finalScore >= $grades['C'] => 'C',
                default => 'D',
            };

            $vipReady = ($grade === 'A') && ! $meta['is_grounded'];
            $vipLabel = $meta['is_grounded']
                ? 'AOG / MX'
                : ($vipReady ? 'VIP READY' : 'NON-VIP');

            $overdueTotal = $nsrdi['overdue'] + $dmi['overdue'] + $ict['overdue'];
            $openTotal = $nsrdi['open'] + $dmi['open'] + $cml['open'] + $ict['open'];
            $closedTotal = $nsrdi['closed'] + $dmi['closed'] + $cml['closed'] + $ict['closed'];

            $rows[] = [
                ...$meta,
                'acsc_score' => $acsc !== null ? $acsc['score'] : null,
                'acsc_date' => $acsc !== null ? $acsc['date'] : null,
                'self_audit_score' => $selfAudit !== null ? $selfAudit['score'] : null,
                'self_audit_date' => $selfAudit !== null ? $selfAudit['date'] : null,
                'nsrdi_score' => $nsrdiScore,
                'dmi_score' => $dmiScore,
                'cml_score' => $cmlScore,
                'ict_score' => $ictScore,
                'nsrdi' => $nsrdi,
                'dmi' => $dmi,
                'cml' => $cml,
                'ict' => $ict,
                'penalty_breakdown' => [
                    'nsrdi' => $penaltyNsrdi,
                    'dmi' => $penaltyDmi,
                    'ict' => $penaltyIct,
                    'cml' => $penaltyCml,
                ],
                'base_score' => $baseScore,
                'total_penalty' => $totalPenalty,
                'final_score' => $finalScore,
                'grade' => $grade,
                'vip_ready' => $vipReady,
                'vip_label' => $vipLabel,
                'overdue_total' => $overdueTotal,
                'open_total' => $openTotal,
                'closed_total' => $closedTotal,
            ];
        }

        $countries = AircraftCountryResolver::sortCountryOptions(array_values($countrySet));
        $aocs = array_keys($aocSet);
        sort($aocs);
        $types = array_keys($typeSet);
        sort($types);

        return [
            'rows' => $rows,
            'countries' => $countries,
            'aocs' => $aocs,
            'types' => $types,
        ];
    }

    /**
     * Collect detailed active open & overdue penalty rows for one normalized aircraft registration.
     *
     * @param  array<string, float>  $penalties
     * @return array<int, array{
     *     group: string,
     *     source: string,
     *     doc_no: string,
     *     category: ?string,
     *     defer_type: ?string,
     *     description: string,
     *     part_number: ?string,
     *     part_description: ?string,
     *     station: ?string,
     *     remarks: ?string,
     *     due_date: ?string,
     *     is_overdue: bool,
     *     penalty: float
     * }>
     */
    private function collectActivePenaltyItemsForReg(string $regNorm, string $asOf, array $penalties): array
    {
        $items = [];
        $knownDocs = [];
        $seenNsrdiKeys = [];
        $closedNsrdiKeys = [];

        $nsrdiLogRows = Schema::hasTable('nsrdi_logs')
            ? DB::table('nsrdi_logs')->get([
                'id', 'aircraft_registration', 'nsrdi_number', 'description', 'status',
                'plan_date', 'report_date', 'due_date', 'close_date', 'created_at',
                'part_number', 'part_description', 'plan_station', 'act_station',
                'remarks', 'hold_remarks', 'category',
            ])
            : collect();

        $nsrdiOvdRows = Schema::hasTable('nsrdi_overdues')
            ? DB::table('nsrdi_overdues')->get([
                'id', 'aircraft_registration', 'nsrdi_number', 'mddr', 'description', 'status',
                'report_date', 'due_date', 'closed_at', 'created_at',
                'part_number', 'area', 'remarks',
            ])
            : collect();

        foreach ($nsrdiLogRows as $row) {
            if (IctFindingMatcher::normalizeRegistration($row->aircraft_registration) !== $regNorm) {
                continue;
            }
            $effDate = $this->normalizeDate($row->plan_date)
                ?? $this->normalizeDate($row->report_date)
                ?? $this->normalizeDate($row->created_at);
            if ($effDate !== null && $effDate > $asOf) {
                continue;
            }
            $docKey = AcscDefectStatusResolver::canonicalDocNo($row->nsrdi_number);
            if ($docKey !== '') {
                $knownDocs[$docKey] = true;
            }
            $entryKey = $docKey !== '' ? 'doc:'.$docKey : 'log:'.$row->id;
            $closeDate = $this->normalizeDate($row->close_date);
            if (strtolower(trim((string) $row->status)) === 'closed' && ($closeDate === null || $closeDate <= $asOf)) {
                $closedNsrdiKeys[$entryKey] = true;
            }
        }

        foreach ($nsrdiOvdRows as $row) {
            if (IctFindingMatcher::normalizeRegistration($row->aircraft_registration) !== $regNorm) {
                continue;
            }
            $effDate = $this->normalizeDate($row->report_date) ?? $this->normalizeDate($row->created_at);
            if ($effDate !== null && $effDate > $asOf) {
                continue;
            }
            $docKey = AcscDefectStatusResolver::canonicalDocNo($row->nsrdi_number ?: $row->mddr);
            if ($docKey !== '') {
                $knownDocs[$docKey] = true;
            }
            $entryKey = $docKey !== '' ? 'doc:'.$docKey : 'ovd:'.$row->id;
            $closedAt = $this->normalizeDate($row->closed_at);
            if (strtolower(trim((string) $row->status)) === 'closed' && ($closedAt === null || $closedAt <= $asOf)) {
                $closedNsrdiKeys[$entryKey] = true;
            }
        }

        foreach ($nsrdiLogRows as $row) {
            if (IctFindingMatcher::normalizeRegistration($row->aircraft_registration) !== $regNorm) {
                continue;
            }
            $effDate = $this->normalizeDate($row->plan_date)
                ?? $this->normalizeDate($row->report_date)
                ?? $this->normalizeDate($row->created_at);
            if ($effDate !== null && $effDate > $asOf) {
                continue;
            }
            $docKey = AcscDefectStatusResolver::canonicalDocNo($row->nsrdi_number);
            $entryKey = $docKey !== '' ? 'doc:'.$docKey : 'log:'.$row->id;
            if (isset($closedNsrdiKeys[$entryKey]) || isset($seenNsrdiKeys[$entryKey])) {
                continue;
            }
            $seenNsrdiKeys[$entryKey] = true;
            $dueDate = $this->normalizeDate($row->due_date);
            $isOverdue = $dueDate !== null && $dueDate < $asOf;

            $items[] = [
                'group' => 'nsrdi',
                'source' => 'NSRDI',
                'doc_no' => trim((string) ($row->nsrdi_number ?: '-')),
                'category' => trim((string) ($row->category ?? '')) ?: null,
                'defer_type' => null,
                'description' => trim((string) ($row->description ?: '-')),
                'part_number' => trim((string) ($row->part_number ?? '')) ?: null,
                'part_description' => trim((string) ($row->part_description ?? '')) ?: null,
                'station' => trim((string) ($row->plan_station ?: $row->act_station ?: '')) ?: null,
                'remarks' => trim((string) ($row->remarks ?: $row->hold_remarks ?: '')) ?: null,
                'due_date' => $dueDate,
                'is_overdue' => $isOverdue,
                'penalty' => $isOverdue ? $penalties['nsrdi_overdue'] : $penalties['nsrdi_open'],
            ];
        }

        foreach ($nsrdiOvdRows as $row) {
            if (IctFindingMatcher::normalizeRegistration($row->aircraft_registration) !== $regNorm) {
                continue;
            }
            $effDate = $this->normalizeDate($row->report_date) ?? $this->normalizeDate($row->created_at);
            if ($effDate !== null && $effDate > $asOf) {
                continue;
            }
            $docKey = AcscDefectStatusResolver::canonicalDocNo($row->nsrdi_number ?: $row->mddr);
            $entryKey = $docKey !== '' ? 'doc:'.$docKey : 'ovd:'.$row->id;
            if (isset($closedNsrdiKeys[$entryKey])) {
                continue;
            }

            if (isset($seenNsrdiKeys[$entryKey])) {
                $docNoTarget = trim((string) ($row->nsrdi_number ?: $row->mddr));
                $ovdPartNo = trim((string) ($row->part_number ?? '')) ?: null;
                $ovdRemarks = trim((string) ($row->remarks ?? '')) ?: null;
                $ovdDueDate = $this->normalizeDate($row->due_date);

                foreach ($items as $idx => $existing) {
                    if ($existing['group'] === 'nsrdi' && AcscDefectStatusResolver::canonicalDocNo($existing['doc_no']) === $docKey) {
                        $items[$idx]['is_overdue'] = true;
                        $items[$idx]['penalty'] = $penalties['nsrdi_overdue'];
                        if ($docNoTarget !== '' && $items[$idx]['doc_no'] === '-') {
                            $items[$idx]['doc_no'] = $docNoTarget;
                        }
                        if ($items[$idx]['part_number'] === null && $ovdPartNo !== null) {
                            $items[$idx]['part_number'] = $ovdPartNo;
                        }
                        if ($items[$idx]['remarks'] === null && $ovdRemarks !== null) {
                            $items[$idx]['remarks'] = $ovdRemarks;
                        }
                        if ($items[$idx]['due_date'] === null && $ovdDueDate !== null) {
                            $items[$idx]['due_date'] = $ovdDueDate;
                        }
                    }
                }

                continue;
            }

            $seenNsrdiKeys[$entryKey] = true;
            $items[] = [
                'group' => 'nsrdi',
                'source' => 'NSRDI Overdue',
                'doc_no' => trim((string) ($row->nsrdi_number ?: $row->mddr ?: '-')),
                'category' => trim((string) ($row->area ?? '')) ?: null,
                'defer_type' => null,
                'description' => trim((string) ($row->description ?: '-')),
                'part_number' => trim((string) ($row->part_number ?? '')) ?: null,
                'part_description' => null,
                'station' => null,
                'remarks' => trim((string) ($row->remarks ?? '')) ?: null,
                'due_date' => $this->normalizeDate($row->due_date),
                'is_overdue' => true,
                'penalty' => $penalties['nsrdi_overdue'],
            ];
        }

        if (Schema::hasTable('dmi_logs')) {
            $dmiRows = DB::table('dmi_logs')->get([
                'aircraft_registration', 'dmi_number', 'dmi_category', 'defer_type', 'description',
                'pn_required', 'plan_station', 'remarks', 'hold_remarks', 'ata',
                'status', 'date', 'plan_date', 'close_date', 'due_date_dmi', 'created_at',
            ]);
            foreach ($dmiRows as $row) {
                if (IctFindingMatcher::normalizeRegistration($row->aircraft_registration) !== $regNorm) {
                    continue;
                }
                $effDate = $this->normalizeDate($row->date)
                    ?? $this->normalizeDate($row->plan_date)
                    ?? $this->normalizeDate($row->created_at);
                if ($effDate !== null && $effDate > $asOf) {
                    continue;
                }
                $closeDate = $this->normalizeDate($row->close_date);
                $isClosed = strtolower(trim((string) $row->status)) === 'closed'
                    && ($closeDate === null || $closeDate <= $asOf);
                if ($isClosed) {
                    continue;
                }
                $dueDate = $this->normalizeDate($row->due_date_dmi);
                $isOverdue = $dueDate !== null && $dueDate < $asOf;

                $items[] = [
                    'group' => 'dmi',
                    'source' => 'DMI',
                    'doc_no' => trim((string) ($row->dmi_number ?: '-')),
                    'category' => trim((string) ($row->dmi_category ?? '')) ?: null,
                    'defer_type' => trim((string) ($row->defer_type ?? '')) ?: null,
                    'description' => trim((string) ($row->description ?: '-')),
                    'part_number' => trim((string) ($row->pn_required ?? '')) ?: null,
                    'part_description' => null,
                    'station' => trim((string) ($row->plan_station ?? '')) ?: null,
                    'remarks' => trim((string) ($row->remarks ?: $row->hold_remarks ?: '')) ?: null,
                    'due_date' => $dueDate,
                    'is_overdue' => $isOverdue,
                    'penalty' => $isOverdue ? $penalties['dmi_overdue'] : $penalties['dmi_open'],
                ];
            }
        }

        if (Schema::hasTable('cml_logs')) {
            $cmlRows = DB::table('cml_logs')
                ->whereRaw("UPPER(COALESCE(NULLIF(TRIM(kind), ''), 'CML')) = ?", ['CML'])
                ->get(['aircraft_registration', 'no_doc', 'description', 'status', 'date', 'created_at']);
            foreach ($cmlRows as $row) {
                if (IctFindingMatcher::normalizeRegistration($row->aircraft_registration) !== $regNorm) {
                    continue;
                }
                $effDate = $this->normalizeDate($row->date) ?? $this->normalizeDate($row->created_at);
                if ($effDate !== null && $effDate > $asOf) {
                    continue;
                }
                $docKey = AcscDefectStatusResolver::canonicalDocNo($row->no_doc);
                if ($docKey !== '') {
                    $knownDocs[$docKey] = true;
                }
                if (strtolower(trim((string) $row->status)) === 'closed') {
                    continue;
                }

                $items[] = [
                    'group' => 'other',
                    'source' => 'CML',
                    'doc_no' => trim((string) ($row->no_doc ?: '-')),
                    'category' => null,
                    'defer_type' => null,
                    'description' => trim((string) ($row->description ?: '-')),
                    'part_number' => null,
                    'part_description' => null,
                    'station' => null,
                    'remarks' => null,
                    'due_date' => null,
                    'is_overdue' => false,
                    'penalty' => $penalties['cml_open'],
                ];
            }
        }

        if (Schema::hasTable('ict_findings')) {
            $ictRows = DB::table('ict_findings')->get([
                'category', 'aircraft_registration', 'no_finding', 'no_doc', 'doc_source', 'doc_status', 'status',
                'defect_description', 'date', 'perform_date', 'due_date', 'closed_date', 'closed_date_doc', 'created_at',
            ]);
            foreach ($ictRows as $row) {
                if (IctFindingMatcher::normalizeRegistration($row->aircraft_registration) !== $regNorm) {
                    continue;
                }
                $effDate = $this->normalizeDate($row->perform_date)
                    ?? $this->normalizeDate($row->date)
                    ?? $this->normalizeDate($row->created_at);
                if ($effDate !== null && $effDate > $asOf) {
                    continue;
                }
                $docKey = AcscDefectStatusResolver::canonicalDocNo($row->no_doc);
                if ($docKey !== '' && isset($knownDocs[$docKey])) {
                    continue;
                }
                $hasPeak = trim((string) $row->no_doc) !== ''
                    && in_array((string) $row->doc_source, IctFinding::PEAK_DOC_SOURCES, true);
                if ($hasPeak) {
                    $closedDate = $this->normalizeDate($row->closed_date_doc);
                    $isClosed = strtolower(trim((string) $row->doc_status)) === 'closed'
                        && ($closedDate === null || $closedDate <= $asOf);
                } else {
                    $closedDate = $this->normalizeDate($row->closed_date);
                    $isClosed = strtolower(trim((string) $row->status)) === 'closed'
                        && ($closedDate === null || $closedDate <= $asOf);
                }
                if ($isClosed) {
                    continue;
                }
                $dueDate = $this->normalizeDate($row->due_date);
                $isOverdue = $dueDate !== null && $dueDate < $asOf;

                $items[] = [
                    'group' => 'other',
                    'source' => 'Inspection '.($row->category ?: 'ICT'),
                    'doc_no' => trim((string) ($row->no_finding ?: $row->no_doc ?: '-')),
                    'category' => null,
                    'defer_type' => null,
                    'description' => trim((string) ($row->defect_description ?: '-')),
                    'part_number' => null,
                    'part_description' => null,
                    'station' => null,
                    'remarks' => null,
                    'due_date' => $dueDate,
                    'is_overdue' => $isOverdue,
                    'penalty' => $isOverdue ? $penalties['ict_overdue'] : $penalties['ict_open'],
                ];
            }
        }

        if (Schema::hasTable('self_audit_defects') && Schema::hasTable('self_audits')) {
            $saDefects = DB::table('self_audit_defects as d')
                ->join('self_audits as sa', 'sa.id', '=', 'd.self_audit_id')
                ->whereNull('d.ict_finding_id')
                ->where('sa.audit_type', SelfAudit::TYPE_AIRCRAFT)
                ->get(['sa.ac_reg', 'sa.plan_date', 'd.no_finding', 'd.defect_description', 'd.status', 'd.closed_at']);
            foreach ($saDefects as $row) {
                if (IctFindingMatcher::normalizeRegistration($row->ac_reg) !== $regNorm) {
                    continue;
                }
                $effDate = $this->normalizeDate($row->plan_date);
                if ($effDate !== null && $effDate > $asOf) {
                    continue;
                }
                $closedAt = $this->normalizeDate($row->closed_at);
                $isClosed = strtolower(trim((string) $row->status)) === 'closed'
                    && ($closedAt === null || $closedAt <= $asOf);
                if ($isClosed) {
                    continue;
                }

                $items[] = [
                    'group' => 'other',
                    'source' => 'Self Audit Defect',
                    'doc_no' => trim((string) ($row->no_finding ?: '-')),
                    'category' => null,
                    'defer_type' => null,
                    'description' => trim((string) ($row->defect_description ?: '-')),
                    'part_number' => null,
                    'part_description' => null,
                    'station' => null,
                    'remarks' => null,
                    'due_date' => null,
                    'is_overdue' => false,
                    'penalty' => $penalties['ict_open'],
                ];
            }
        }

        usort($items, static function (array $a, array $b): int {
            return $b['is_overdue'] <=> $a['is_overdue']
                ?: $b['penalty'] <=> $a['penalty']
                ?: strcmp($a['source'], $b['source']);
        });

        return $items;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function filterRawRows(array $rows, string $aocFilter, string $typeFilter, string $countryFilter = ''): array
    {
        $countryTarget = strtoupper(trim($countryFilter));
        $aocTarget = strtoupper(trim($aocFilter));
        $typeTarget = strtoupper(trim($typeFilter));

        if ($countryTarget === '' && $aocTarget === '' && $typeTarget === '') {
            return $rows;
        }

        return array_values(array_filter($rows, static function (array $r) use ($countryTarget, $aocTarget, $typeTarget): bool {
            if ($countryTarget !== '' && strtoupper((string) ($r['country_code'] ?? '')) !== $countryTarget) {
                return false;
            }
            if ($aocTarget !== '' && strtoupper((string) $r['aoc']) !== $aocTarget) {
                return false;
            }
            if ($typeTarget !== '' && strtoupper((string) $r['type']) !== $typeTarget) {
                return false;
            }

            return true;
        }));
    }

    /**
     * Rank active (non-grounded) aircraft deterministically.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function rankRows(array $rows): array
    {
        $active = array_values(array_filter($rows, static fn (array $r): bool => ! $r['is_grounded']));

        usort($active, static function (array $a, array $b): int {
            return $b['final_score'] <=> $a['final_score']
                ?: $a['overdue_total'] <=> $b['overdue_total']
                ?: $a['open_total'] <=> $b['open_total']
                ?: $b['closed_total'] <=> $a['closed_total']
                ?: strcmp($a['reg'], $b['reg']);
        });

        foreach ($active as $i => $row) {
            $active[$i]['rank'] = $i + 1;
        }

        return $active;
    }

    private function closureRate(int $closed, int $open): float
    {
        $total = $closed + $open;
        if ($total <= 0) {
            return 100.0;
        }

        return round(($closed / $total) * 100, 2);
    }

    private function inPeriod(?string $date, ?string $from, string $asOf): bool
    {
        if ($from === null) {
            return $date === null || $date <= $asOf;
        }
        if ($date === null) {
            return false;
        }

        return $date >= $from && $date <= $asOf;
    }

    private function normalizeDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $str = substr(trim((string) $value), 0, 10);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $str) === 1 ? $str : null;
    }
}
