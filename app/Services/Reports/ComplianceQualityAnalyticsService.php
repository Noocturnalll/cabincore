<?php

namespace App\Services\Reports;

use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Services\Fumigation\FumigationMonitoringService;
use App\Support\SchemaCache;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Unified analytics service combining:
 * 1. STA Daily Compliance (Daily Report submission, Daily Attendance, Briefing & 5R)
 * 2. Quality & Fumigation (AC Surveillance by AOC, Self Audit & ICT Findings, Fumigation compliance)
 * 3. Cross-module Backlog Aging & Top Holding Reasons
 */
class ComplianceQualityAnalyticsService
{
    /** @var array<int, string> */
    private const NON_WORKING_CODES = [
        'OFF', 'C', 'CT', 'CUTI', 'AL', 'LEAVE',
        'S', 'SK', 'SKT', 'SAKIT', 'SICK',
        'A', 'ALPA', 'ALPHA',
        'P00', 'TR', 'TRN', 'TRAINING',
        'SPD', 'ASM', 'ASSESSMENT', 'LIBUR',
    ];

    /**
     * @param  array<int, string>|null  $stations
     * @return array{
     *     range: array{from: string, to: string, days: int},
     *     sta_compliance: array{
     *         summary: array{total_stations: int, avg_report_pct: float, avg_att_pct: float, avg_comp_pct: float, attention_count: int},
     *         rows: array<int, array<string, mixed>>
     *     },
     *     quality_fumigation: array{
     *         acsc_by_aoc: array<int, array<string, mixed>>,
     *         acsc_totals: array{inspections: int, avg_score: ?float, open_defects: int},
     *         self_audit: array{total: int, closed: int, open: int, closure_pct: float},
     *         ict_findings: array{total: int, closed: int, open: int, closure_pct: float},
     *         fumigation: array{summary: array<string, mixed>, aoc_breakdown: array<int, array<string, mixed>>}
     *     },
     *     backlog_aging: array{
     *         rows: array<int, array<string, mixed>>,
     *         totals: array<string, int>,
     *         reasons: array<int, array{reason: string, count: int, pct: float}>
     *     }
     * }
     */
    public function build(string $from, string $to, ?array $stations = null): array
    {
        $fromCarbon = Carbon::parse($from)->startOfDay();
        $toCarbon = Carbon::parse($to)->startOfDay();
        if ($fromCarbon->gt($toCarbon)) {
            [$fromCarbon, $toCarbon] = [$toCarbon, $fromCarbon];
        }

        $fromStr = $fromCarbon->toDateString();
        $toStr = $toCarbon->toDateString();
        $daysCount = max(1, (int) $fromCarbon->diffInDays($toCarbon) + 1);

        $normalizedStations = $stations !== null
            ? array_values(array_unique(array_filter(array_map(
                static fn ($s): string => strtoupper(trim((string) $s)),
                $stations
            ))))
            : null;

        return [
            'range' => [
                'from' => $fromStr,
                'to' => $toStr,
                'days' => $daysCount,
            ],
            'sta_compliance' => $this->buildStaCompliance($fromStr, $toStr, $daysCount, $normalizedStations),
            'quality_fumigation' => $this->buildQualityAndFumigation($fromStr, $toStr, $normalizedStations),
            'backlog_aging' => $this->buildBacklogAging($normalizedStations),
        ];
    }

    /**
     * @param  array<int, string>|null  $stations
     * @return array{
     *     summary: array{total_stations: int, avg_report_pct: float, avg_att_pct: float, avg_comp_pct: float, attention_count: int},
     *     rows: array<int, array<string, mixed>>
     * }
     */
    private function buildStaCompliance(string $from, string $to, int $daysCount, ?array $stations): array
    {
        $stationCodes = $this->resolveActiveStations($stations);
        if ($stationCodes === []) {
            return [
                'summary' => [
                    'total_stations' => 0,
                    'avg_report_pct' => 0.0,
                    'avg_att_pct' => 0.0,
                    'avg_comp_pct' => 0.0,
                    'attention_count' => 0,
                ],
                'rows' => [],
            ];
        }

        $reportDaysBySta = $this->collectDailyReportDays($from, $to, $stations);
        $attendanceBySta = $this->collectAttendanceCounts($from, $to, $stations);
        $complianceBySta = $this->collectCompliance5rCounts($from, $to, $stations);

        $rows = [];
        $sumReportPct = 0.0;
        $sumAttPct = 0.0;
        $attStationsCount = 0;
        $sumCompPct = 0.0;
        $compStationsCount = 0;
        $attentionCount = 0;

        foreach ($stationCodes as $code) {
            $reportDays = count($reportDaysBySta[$code] ?? []);
            $reportPct = round(min(100.0, ($reportDays / $daysCount) * 100), 1);

            $attSch = (int) ($attendanceBySta[$code]['scheduled'] ?? 0);
            $attRec = (int) ($attendanceBySta[$code]['recorded'] ?? 0);
            $attPct = $attSch > 0 ? round(min(100.0, ($attRec / $attSch) * 100), 1) : null;

            $compSub = (int) ($complianceBySta[$code]['submitted'] ?? 0);
            $compFull = (int) ($complianceBySta[$code]['complete'] ?? 0);
            $compPct = $compSub > 0 ? round(min(100.0, ($compFull / $compSub) * 100), 1) : null;

            $availablePcts = [$reportPct];
            $sumReportPct += $reportPct;
            if ($attPct !== null) {
                $availablePcts[] = $attPct;
                $sumAttPct += $attPct;
                $attStationsCount++;
            }
            if ($compPct !== null) {
                $availablePcts[] = $compPct;
                $sumCompPct += $compPct;
                $compStationsCount++;
            }

            $overallPct = round(array_sum($availablePcts) / count($availablePcts), 1);
            $tone = $overallPct >= 85.0 ? 'green' : ($overallPct >= 60.0 ? 'yellow' : 'red');
            if ($overallPct < 60.0) {
                $attentionCount++;
            }

            $rows[] = [
                'station' => $code,
                'korhub' => CbmStation::korhubForStation($code) ?? '-',
                'report_days' => $reportDays,
                'days_total' => $daysCount,
                'report_pct' => $reportPct,
                'att_scheduled' => $attSch,
                'att_recorded' => $attRec,
                'att_pct' => $attPct,
                'comp_submitted' => $compSub,
                'comp_complete' => $compFull,
                'comp_pct' => $compPct,
                'overall_pct' => $overallPct,
                'tone' => $tone,
            ];
        }

        usort($rows, static function (array $a, array $b): int {
            $cmp = $a['overall_pct'] <=> $b['overall_pct'];

            return $cmp !== 0 ? $cmp : strcmp($a['station'], $b['station']);
        });

        $totalSta = count($rows);

        return [
            'summary' => [
                'total_stations' => $totalSta,
                'avg_report_pct' => $totalSta > 0 ? round($sumReportPct / $totalSta, 1) : 0.0,
                'avg_att_pct' => $attStationsCount > 0 ? round($sumAttPct / $attStationsCount, 1) : 0.0,
                'avg_comp_pct' => $compStationsCount > 0 ? round($sumCompPct / $compStationsCount, 1) : 0.0,
                'attention_count' => $attentionCount,
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<int, string>|null  $stations
     * @return array<int, string>
     */
    private function resolveActiveStations(?array $stations): array
    {
        if ($stations === []) {
            return [];
        }

        $codes = [];
        if (SchemaCache::hasTable('cbm_stations')) {
            $query = DB::table('cbm_stations')->where('status', 'Aktif');
            if ($stations !== null) {
                $query->whereIn(DB::raw("UPPER(TRIM(COALESCE(station_code, '')))"), $stations);
            }
            $codes = $query->pluck('station_code')
                ->map(static fn ($c): string => strtoupper(trim((string) $c)))
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        if ($codes === []) {
            foreach (CbmStation::korhubStationMap() as $kh => $khCodes) {
                if ($kh === RoleHelper::KORHUB_PAINTING) {
                    continue;
                }
                foreach ($khCodes as $c) {
                    $upper = strtoupper(trim((string) $c));
                    if ($upper !== '' && ($stations === null || in_array($upper, $stations, true))) {
                        $codes[] = $upper;
                    }
                }
            }
            $codes = array_values(array_unique($codes));
        }

        sort($codes);

        return $codes;
    }

    /**
     * @param  array<int, string>|null  $stations
     * @return array<string, array<string, bool>>
     */
    private function collectDailyReportDays(string $from, string $to, ?array $stations): array
    {
        $daysBySta = [];
        $register = static function (iterable $rows) use (&$daysBySta): void {
            foreach ($rows as $row) {
                $sta = strtoupper(trim((string) ($row->sta ?? '')));
                $day = substr(trim((string) ($row->day ?? '')), 0, 10);
                if ($sta !== '' && $day !== '') {
                    $daysBySta[$sta][$day] = true;
                }
            }
        };

        $djaTables = [
            ['wo_logs', 'date'],
            ['dmi_logs', 'date'],
            ['nsrdi_logs', 'COALESCE(plan_date, report_date)'],
        ];

        foreach ($djaTables as [$table, $dateExpr]) {
            if (! SchemaCache::hasTable($table)) {
                continue;
            }
            $staExpr = "UPPER(TRIM(COALESCE(NULLIF(TRIM(act_station), ''), plan_station, '')))";
            $q = DB::table($table)
                ->where(function ($w) use ($table): void {
                    $w->whereNull("{$table}.dja_id")
                        ->orWhereExists(function ($sub) use ($table): void {
                            $sub->select(DB::raw(1))
                                ->from('daily_job_assignments as _dja')
                                ->whereColumn('_dja.id', "{$table}.dja_id")
                                ->whereNull('_dja.deleted_at');
                        });
                })
                ->whereRaw("DATE({$dateExpr}) >= ? AND DATE({$dateExpr}) <= ?", [$from, $to]);
            $this->applyStationIn($q, $staExpr, $stations);
            $register($q->selectRaw("{$staExpr} as sta, DATE({$dateExpr}) as day")->distinct()->get());
        }

        foreach (['cml_logs', 'aircraft_cleanings'] as $table) {
            if (! SchemaCache::hasTable($table)) {
                continue;
            }
            $staExpr = "UPPER(TRIM(COALESCE(station, '')))";
            $q = DB::table($table)
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to);
            $this->applyStationIn($q, $staExpr, $stations);
            $register($q->selectRaw("{$staExpr} as sta, DATE(date) as day")->distinct()->get());
        }

        return $daysBySta;
    }

    /**
     * @param  array<int, string>|null  $stations
     * @return array<string, array{scheduled: int, recorded: int}>
     */
    private function collectAttendanceCounts(string $from, string $to, ?array $stations): array
    {
        if (! SchemaCache::hasTable('roster_entries') || ! SchemaCache::hasTable('attendance_records')) {
            return [];
        }

        $nwPlaceholders = implode(', ', array_fill(0, count(self::NON_WORKING_CODES), '?'));
        $staExpr = "UPPER(TRIM(COALESCE(r.station, '')))";

        $q = DB::table('roster_entries as r')
            ->leftJoin('attendance_records as a', function ($join): void {
                $join->on(DB::raw('UPPER(TRIM(a.employee_nik))'), '=', DB::raw('UPPER(TRIM(r.employee_id))'))
                    ->on(DB::raw('DATE(a.work_date)'), '=', DB::raw('DATE(r.work_date)'));
            })
            ->whereDate('r.work_date', '>=', $from)
            ->whereDate('r.work_date', '<=', $to)
            ->where(static function ($w) use ($nwPlaceholders): void {
                $w->where(static function ($sq): void {
                    $sq->whereNotNull('r.shift')
                        ->whereRaw("TRIM(COALESCE(r.shift, '')) != ''");
                })->orWhere(static function ($sq) use ($nwPlaceholders): void {
                    $sq->whereNotNull('r.shift_code')
                        ->whereRaw("TRIM(COALESCE(r.shift_code, '')) != ''")
                        ->whereRaw("UPPER(TRIM(r.shift_code)) NOT IN ({$nwPlaceholders})", self::NON_WORKING_CODES);
                });
            });

        $this->applyStationIn($q, $staExpr, $stations);

        $rows = $q->selectRaw("
                {$staExpr} as sta,
                COUNT(*) as scheduled_cnt,
                SUM(CASE WHEN a.id IS NOT NULL AND UPPER(TRIM(COALESCE(a.status_code, ''))) IN ('H','S','SPD','ASM','C') THEN 1 ELSE 0 END) as recorded_cnt
            ")
            ->groupBy(DB::raw($staExpr))
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $sta = strtoupper(trim((string) ($r->sta ?? '')));
            if ($sta !== '') {
                $out[$sta] = [
                    'scheduled' => (int) ($r->scheduled_cnt ?? 0),
                    'recorded' => (int) ($r->recorded_cnt ?? 0),
                ];
            }
        }

        return $out;
    }

    /**
     * @param  array<int, string>|null  $stations
     * @return array<string, array{submitted: int, complete: int}>
     */
    private function collectCompliance5rCounts(string $from, string $to, ?array $stations): array
    {
        if (! SchemaCache::hasTable('compliance_entries')) {
            return [];
        }

        $staExpr = "UPPER(TRIM(COALESCE(station, '')))";
        $q = DB::table('compliance_entries')
            ->whereDate('work_date', '>=', $from)
            ->whereDate('work_date', '<=', $to);
        $this->applyStationIn($q, $staExpr, $stations);

        $rows = $q->selectRaw("
                {$staExpr} as sta,
                SUM(CASE WHEN (COALESCE(url_5r, '') != '' OR COALESCE(id_5r, '') != '' OR COALESCE(url_att, '') != '' OR COALESCE(id_att, '') != '' OR COALESCE(url_brf, '') != '' OR COALESCE(id_brf, '') != '') THEN 1 ELSE 0 END) as submitted_cnt,
                SUM(CASE WHEN (COALESCE(url_5r, '') != '' OR COALESCE(id_5r, '') != '') AND (COALESCE(url_att, '') != '' OR COALESCE(id_att, '') != '') AND (COALESCE(url_brf, '') != '' OR COALESCE(id_brf, '') != '') THEN 1 ELSE 0 END) as complete_cnt
            ")
            ->groupBy(DB::raw($staExpr))
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $sta = strtoupper(trim((string) ($r->sta ?? '')));
            if ($sta !== '') {
                $out[$sta] = [
                    'submitted' => (int) ($r->submitted_cnt ?? 0),
                    'complete' => (int) ($r->complete_cnt ?? 0),
                ];
            }
        }

        return $out;
    }

    /**
     * @param  array<int, string>|null  $stations
     * @return array<string, mixed>
     */
    private function buildQualityAndFumigation(string $from, string $to, ?array $stations): array
    {
        $acscByAoc = [];
        $acscTotalCount = 0;
        $acscScoreSum = 0.0;
        $acscOpenDefects = 0;

        if (SchemaCache::hasTable('acsc_inspections')) {
            $aocExpr = "UPPER(TRIM(COALESCE(NULLIF(TRIM(aoc), ''), NULLIF(TRIM(operator), ''), 'UNKNOWN')))";
            $staExpr = "UPPER(TRIM(COALESCE(sta_sector, '')))";

            $inspQ = DB::table('acsc_inspections')
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to);
            $this->applyStationIn($inspQ, $staExpr, $stations);

            $inspRows = $inspQ->selectRaw("
                    {$aocExpr} as aoc_key,
                    COUNT(*) as total_cnt,
                    AVG(score_total) as avg_score,
                    SUM(score_total) as sum_score
                ")
                ->groupBy(DB::raw($aocExpr))
                ->orderByDesc('total_cnt')
                ->get();

            $openByAoc = [];
            if (SchemaCache::hasTable('acsc_defects')) {
                $defQ = DB::table('acsc_defects as ad')
                    ->join('acsc_inspections as ai', 'ai.id', '=', 'ad.inspection_id')
                    ->whereDate('ai.date', '>=', $from)
                    ->whereDate('ai.date', '<=', $to)
                    ->whereRaw("LOWER(COALESCE(ad.status, 'open')) != 'closed'");
                $this->applyStationIn($defQ, "UPPER(TRIM(COALESCE(ai.sta_sector, '')))", $stations);

                $defAocExpr = "UPPER(TRIM(COALESCE(NULLIF(TRIM(ai.aoc), ''), NULLIF(TRIM(ai.operator), ''), 'UNKNOWN')))";
                foreach ($defQ->selectRaw("{$defAocExpr} as aoc_key, COUNT(*) as open_cnt")->groupBy(DB::raw($defAocExpr))->get() as $d) {
                    $openByAoc[$d->aoc_key] = (int) $d->open_cnt;
                }
            }

            foreach ($inspRows as $r) {
                $cnt = (int) ($r->total_cnt ?? 0);
                $openCnt = (int) ($openByAoc[$r->aoc_key] ?? 0);
                $acscTotalCount += $cnt;
                $acscScoreSum += (float) ($r->sum_score ?? 0);
                $acscOpenDefects += $openCnt;

                $acscByAoc[] = [
                    'aoc' => (string) $r->aoc_key,
                    'inspections' => $cnt,
                    'avg_score' => $r->avg_score !== null ? round((float) $r->avg_score, 1) : null,
                    'open_defects' => $openCnt,
                ];
            }
        }

        $selfAudit = ['total' => 0, 'closed' => 0, 'open' => 0, 'closure_pct' => 0.0];
        if (SchemaCache::hasTable('self_audit_defects') && SchemaCache::hasTable('self_audits')) {
            $saQ = DB::table('self_audit_defects as sad')
                ->join('self_audits as sa', 'sa.id', '=', 'sad.self_audit_id')
                ->whereDate('sa.plan_date', '>=', $from)
                ->whereDate('sa.plan_date', '<=', $to);
            $this->applyStationIn($saQ, "UPPER(TRIM(COALESCE(sa.station, '')))", $stations);
            $saAgg = $saQ->selectRaw("
                    COUNT(*) as total_cnt,
                    SUM(CASE WHEN LOWER(COALESCE(sad.status, 'open')) = 'closed' THEN 1 ELSE 0 END) as closed_cnt
                ")->first();
            $total = (int) ($saAgg->total_cnt ?? 0);
            $closed = (int) ($saAgg->closed_cnt ?? 0);
            $selfAudit = [
                'total' => $total,
                'closed' => $closed,
                'open' => max(0, $total - $closed),
                'closure_pct' => $total > 0 ? round(($closed / $total) * 100, 1) : 0.0,
            ];
        }

        $ictFindings = ['total' => 0, 'closed' => 0, 'open' => 0, 'closure_pct' => 0.0];
        if (SchemaCache::hasTable('ict_findings')) {
            $ictQ = DB::table('ict_findings')
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to);
            $this->applyStationIn($ictQ, "UPPER(TRIM(COALESCE(station, '')))", $stations);
            $ictAgg = $ictQ->selectRaw("
                    COUNT(*) as total_cnt,
                    SUM(CASE WHEN LOWER(COALESCE(status, 'open')) = 'closed' THEN 1 ELSE 0 END) as closed_cnt
                ")->first();
            $total = (int) ($ictAgg->total_cnt ?? 0);
            $closed = (int) ($ictAgg->closed_cnt ?? 0);
            $ictFindings = [
                'total' => $total,
                'closed' => $closed,
                'open' => max(0, $total - $closed),
                'closure_pct' => $total > 0 ? round(($closed / $total) * 100, 1) : 0.0,
            ];
        }

        $fumigation = [
            'summary' => ['total' => 0, 'compliant' => 0, 'due_soon' => 0, 'overdue' => 0, 'no_record' => 0, 'compliance_pct' => 0.0],
            'aoc_breakdown' => [],
        ];
        if (SchemaCache::hasTable('fumigation_wos') && SchemaCache::hasTable('aircrafts')) {
            try {
                $mon = app(FumigationMonitoringService::class)->buildMonitoring(['ac_status' => 'Aktif']);
                $sum = $mon['summary'] ?? [];
                $tot = (int) ($sum['total'] ?? 0);
                $cmp = (int) ($sum['compliant'] ?? 0);
                $fumigation = [
                    'summary' => [
                        'total' => $tot,
                        'compliant' => $cmp,
                        'due_soon' => (int) ($sum['due_soon'] ?? 0),
                        'overdue' => (int) ($sum['overdue'] ?? 0),
                        'no_record' => (int) ($sum['no_record'] ?? 0),
                        'compliance_pct' => $tot > 0 ? round(($cmp / $tot) * 100, 1) : 0.0,
                    ],
                    'aoc_breakdown' => $mon['aoc_breakdown'] ?? [],
                ];
            } catch (\Throwable) {
                // Leave zero fallback.
            }
        }

        return [
            'acsc_by_aoc' => $acscByAoc,
            'acsc_totals' => [
                'inspections' => $acscTotalCount,
                'avg_score' => $acscTotalCount > 0 ? round($acscScoreSum / $acscTotalCount, 1) : null,
                'open_defects' => $acscOpenDefects,
            ],
            'self_audit' => $selfAudit,
            'ict_findings' => $ictFindings,
            'fumigation' => $fumigation,
        ];
    }

    /**
     * @param  array<int, string>|null  $stations
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     totals: array<string, int>,
     *     reasons: array<int, array{reason: string, count: int, pct: float}>
     * }
     */
    private function buildBacklogAging(?array $stations): array
    {
        $d3 = today()->subDays(3)->toDateString();
        $d7 = today()->subDays(7)->toDateString();
        $d14 = today()->subDays(14)->toDateString();
        $d30 = today()->subDays(30)->toDateString();

        $totals = ['b0_3' => 0, 'b4_7' => 0, 'b8_14' => 0, 'b15_30' => 0, 'b30_plus' => 0, 'total' => 0];
        $rows = [];
        $reasonCounts = [];

        $logSources = [
            ['WO Open', 'wo_logs', 'date'],
            ['NSRDI Open', 'nsrdi_logs', 'COALESCE(plan_date, report_date)'],
            ['DMI Open', 'dmi_logs', 'date'],
        ];

        foreach ($logSources as [$label, $table, $dateExpr]) {
            if (! SchemaCache::hasTable($table)) {
                continue;
            }
            $staExpr = "UPPER(TRIM(COALESCE(NULLIF(TRIM(act_station), ''), plan_station, '')))";
            $base = DB::table($table)
                ->whereRaw("LOWER(COALESCE(status, 'open')) != 'closed'")
                ->where(function ($q) use ($table): void {
                    $q->whereNull("{$table}.dja_id")
                        ->orWhereExists(function ($sub) use ($table): void {
                            $sub->select(DB::raw(1))
                                ->from('daily_job_assignments as _dja')
                                ->whereColumn('_dja.id', "{$table}.dja_id")
                                ->whereNull('_dja.deleted_at');
                        });
                });
            $this->applyStationIn($base, $staExpr, $stations);

            $agg = (clone $base)
                ->whereRaw("{$dateExpr} IS NOT NULL")
                ->selectRaw("
                    SUM(CASE WHEN DATE({$dateExpr}) >= ? THEN 1 ELSE 0 END) as b0_3,
                    SUM(CASE WHEN DATE({$dateExpr}) < ? AND DATE({$dateExpr}) >= ? THEN 1 ELSE 0 END) as b4_7,
                    SUM(CASE WHEN DATE({$dateExpr}) < ? AND DATE({$dateExpr}) >= ? THEN 1 ELSE 0 END) as b8_14,
                    SUM(CASE WHEN DATE({$dateExpr}) < ? AND DATE({$dateExpr}) >= ? THEN 1 ELSE 0 END) as b15_30,
                    SUM(CASE WHEN DATE({$dateExpr}) < ? THEN 1 ELSE 0 END) as b30_plus
                ", [$d3, $d3, $d7, $d7, $d14, $d14, $d30, $d30])
                ->first();

            $entry = [
                'source' => $label,
                'b0_3' => (int) ($agg->b0_3 ?? 0),
                'b4_7' => (int) ($agg->b4_7 ?? 0),
                'b8_14' => (int) ($agg->b8_14 ?? 0),
                'b15_30' => (int) ($agg->b15_30 ?? 0),
                'b30_plus' => (int) ($agg->b30_plus ?? 0),
            ];
            $entry['total'] = $entry['b0_3'] + $entry['b4_7'] + $entry['b8_14'] + $entry['b15_30'] + $entry['b30_plus'];
            $rows[] = $entry;
            foreach (['b0_3', 'b4_7', 'b8_14', 'b15_30', 'b30_plus', 'total'] as $k) {
                $totals[$k] += $entry[$k];
            }

            $hasCodeOpen = SchemaCache::hasColumn($table, 'code_open');
            $codeExpr = $hasCodeOpen
                ? "COALESCE(NULLIF(TRIM(hold_reason_category), ''), NULLIF(TRIM(code_open), ''), 'UNASSIGNED')"
                : "COALESCE(NULLIF(TRIM(hold_reason_category), ''), 'UNASSIGNED')";
            foreach ((clone $base)->selectRaw("{$codeExpr} as reason_key, COUNT(*) as cnt")->groupBy(DB::raw($codeExpr))->get() as $r) {
                $key = strtoupper(trim((string) ($r->reason_key ?? 'UNASSIGNED')));
                $reasonCounts[$key] = ($reasonCounts[$key] ?? 0) + (int) ($r->cnt ?? 0);
            }
        }

        if (SchemaCache::hasTable('specialist_projects')) {
            $spQ = DB::table('specialist_projects')->whereIn('status', ['In Progress', 'On Progress', 'Queued', 'Awaiting Parts', 'QC Inspection']);
            if ($stations !== null) {
                if ($stations === []) {
                    $spQ->whereRaw('1 = 0');
                } else {
                    $spStaExpr = "UPPER(TRIM(COALESCE(station, '')))";
                    $spQ->where(static function ($sq) use ($stations, $spStaExpr): void {
                        foreach ($stations as $code) {
                            $sq->orWhereRaw("{$spStaExpr} = ?", [$code])
                                ->orWhereRaw("{$spStaExpr} LIKE ?", [$code.' %'])
                                ->orWhereRaw("{$spStaExpr} LIKE ?", [$code.'(%']);
                        }
                    });
                }
            }
            $spAgg = $spQ->selectRaw('
                    SUM(CASE WHEN DATE(created_at) >= ? THEN 1 ELSE 0 END) as b0_3,
                    SUM(CASE WHEN DATE(created_at) < ? AND DATE(created_at) >= ? THEN 1 ELSE 0 END) as b4_7,
                    SUM(CASE WHEN DATE(created_at) < ? AND DATE(created_at) >= ? THEN 1 ELSE 0 END) as b8_14,
                    SUM(CASE WHEN DATE(created_at) < ? AND DATE(created_at) >= ? THEN 1 ELSE 0 END) as b15_30,
                    SUM(CASE WHEN DATE(created_at) < ? THEN 1 ELSE 0 END) as b30_plus
                ', [$d3, $d3, $d7, $d7, $d14, $d14, $d30, $d30])
                ->first();

            $entry = [
                'source' => 'Specialist Projects',
                'b0_3' => (int) ($spAgg->b0_3 ?? 0),
                'b4_7' => (int) ($spAgg->b4_7 ?? 0),
                'b8_14' => (int) ($spAgg->b8_14 ?? 0),
                'b15_30' => (int) ($spAgg->b15_30 ?? 0),
                'b30_plus' => (int) ($spAgg->b30_plus ?? 0),
            ];
            $entry['total'] = $entry['b0_3'] + $entry['b4_7'] + $entry['b8_14'] + $entry['b15_30'] + $entry['b30_plus'];
            $rows[] = $entry;
            foreach (['b0_3', 'b4_7', 'b8_14', 'b15_30', 'b30_plus', 'total'] as $k) {
                $totals[$k] += $entry[$k];
            }
        }

        if (SchemaCache::hasTable('self_audit_defects') && SchemaCache::hasTable('self_audits')) {
            $sadQ = DB::table('self_audit_defects as sad')
                ->join('self_audits as sa', 'sa.id', '=', 'sad.self_audit_id')
                ->whereRaw("LOWER(COALESCE(sad.status, 'open')) != 'closed'")
                ->whereNotNull('sa.plan_date');
            $this->applyStationIn($sadQ, "UPPER(TRIM(COALESCE(sa.station, '')))", $stations);
            $sadAgg = $sadQ->selectRaw('
                    SUM(CASE WHEN DATE(sa.plan_date) >= ? THEN 1 ELSE 0 END) as b0_3,
                    SUM(CASE WHEN DATE(sa.plan_date) < ? AND DATE(sa.plan_date) >= ? THEN 1 ELSE 0 END) as b4_7,
                    SUM(CASE WHEN DATE(sa.plan_date) < ? AND DATE(sa.plan_date) >= ? THEN 1 ELSE 0 END) as b8_14,
                    SUM(CASE WHEN DATE(sa.plan_date) < ? AND DATE(sa.plan_date) >= ? THEN 1 ELSE 0 END) as b15_30,
                    SUM(CASE WHEN DATE(sa.plan_date) < ? THEN 1 ELSE 0 END) as b30_plus
                ', [$d3, $d3, $d7, $d7, $d14, $d14, $d30, $d30])
                ->first();

            $entry = [
                'source' => 'Self Audit Open',
                'b0_3' => (int) ($sadAgg->b0_3 ?? 0),
                'b4_7' => (int) ($sadAgg->b4_7 ?? 0),
                'b8_14' => (int) ($sadAgg->b8_14 ?? 0),
                'b15_30' => (int) ($sadAgg->b15_30 ?? 0),
                'b30_plus' => (int) ($sadAgg->b30_plus ?? 0),
            ];
            $entry['total'] = $entry['b0_3'] + $entry['b4_7'] + $entry['b8_14'] + $entry['b15_30'] + $entry['b30_plus'];
            $rows[] = $entry;
            foreach (['b0_3', 'b4_7', 'b8_14', 'b15_30', 'b30_plus', 'total'] as $k) {
                $totals[$k] += $entry[$k];
            }
        }

        arsort($reasonCounts);
        $totalReasons = array_sum($reasonCounts);
        $reasons = [];
        foreach (array_slice($reasonCounts, 0, 10, true) as $reason => $cnt) {
            $reasons[] = [
                'reason' => $reason,
                'count' => (int) $cnt,
                'pct' => $totalReasons > 0 ? round(($cnt / $totalReasons) * 100, 1) : 0.0,
            ];
        }

        return [
            'rows' => $rows,
            'totals' => $totals,
            'reasons' => $reasons,
        ];
    }

    /**
     * @param  array<int, string>|null  $stations
     */
    private function applyStationIn($query, string $sqlExpr, ?array $stations): void
    {
        if ($stations === null) {
            return;
        }
        if ($stations === []) {
            $query->whereRaw('1 = 0');

            return;
        }
        $placeholders = implode(', ', array_fill(0, count($stations), '?'));
        $query->whereRaw("{$sqlExpr} IN ({$placeholders})", $stations);
    }
}
