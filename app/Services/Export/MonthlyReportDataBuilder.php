<?php

namespace App\Services\Export;

use App\Livewire\Modules\Painting\DailyReport;
use App\Services\Kpi\ManHourService;
use App\Services\Kpi\ReportPeriod;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aggregates full 12-month (JAN-DEC) & quarterly (Q1-Q4) operational tables, station DJA R01 vs Unplanned breakdowns,
 * AOC matrices, training compliance, manpower utilization, and quality/growth KPIs for the Executive PPTX report.
 * Uses cross-database date range filters (works identically on SQLite tests and MySQL production).
 */
class MonthlyReportDataBuilder
{
    public const AOC_ORDER = ['JT', 'IW', 'ID', 'IU', 'SL', 'OD', 'OTHER'];

    public function __construct(private ?ManHourService $manHours = null)
    {
        $this->manHours ??= app(ManHourService::class);
    }

    /**
     * Build the full monthly report pack for the requested year/month and optional station scope.
     *
     * @param  array<int, string>|null  $stations
     * @return array<string, mixed>
     */
    public function build(int $year, int $month, ?array $stations = null): array
    {
        $month = max(1, min(12, $month));
        $yearStart = sprintf('%04d-01-01', $year);
        $yearEnd = sprintf('%04d-12-31', $year);
        $monthFrom = Carbon::create($year, $month, 1)->toDateString();
        $monthTo = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
        $allowedStations = $stations !== null ? array_map(fn ($s) => strtoupper(trim((string) $s)), $stations) : null;

        [$woMonthly, $woStations] = $this->buildWoData($yearStart, $yearEnd, $month, $allowedStations);
        [$nsrdiMonthly, $nsrdiStations] = $this->buildNsrdiData($yearStart, $yearEnd, $month, $allowedStations);
        $dmiMonthly = $this->buildDmiData($yearStart, $yearEnd, $month, $allowedStations);
        $ictMonthly = $this->buildIctData($yearStart, $yearEnd, $month);
        $stretcherMonthly = $this->buildStretcherData($yearStart, $yearEnd, $month, $allowedStations);
        [$ppoMonthly, $ppoByAoc] = $this->buildPpoData($yearStart, $yearEnd, $month, $allowedStations);
        [$gciMonthly, $gciMatrix, $dcieByAoc] = $this->buildCleaningData($yearStart, $yearEnd, $month, $allowedStations);
        [$paintingMonthly, $paintingStations] = $this->buildPaintingData($yearStart, $yearEnd, $month, $allowedStations);
        $lgtMonthly = $this->buildLgtData($yearStart, $yearEnd, $month, $allowedStations);
        $pnInvestigation = $this->buildPnInvestigationData($yearStart, $yearEnd, $month, $allowedStations);
        $surveillanceMonthly = $this->buildSurveillanceData($yearStart, $yearEnd, $month, $allowedStations);
        $dbiMonthly = $this->buildDbiData($yearStart, $yearEnd, $month, $allowedStations);
        $docAccuracyStations = $this->buildDocumentAccuracyData($monthFrom, $monthTo, $allowedStations);
        $trainingMonthly = $this->buildTrainingData($yearStart, $yearEnd, $month, $allowedStations);
        $manpowerMonthly = $this->buildManpowerData($year, $month);

        return [
            'year' => $year,
            'month' => $month,
            'wo_monthly' => $woMonthly,
            'wo_stations' => $woStations,
            'nsrdi_monthly' => $nsrdiMonthly,
            'nsrdi_stations' => $nsrdiStations,
            'dmi_monthly' => $dmiMonthly,
            'ict_monthly' => $ictMonthly,
            'stretcher_monthly' => $stretcherMonthly,
            'ppo_monthly' => $ppoMonthly,
            'ppo_by_aoc' => $ppoByAoc,
            'gci_monthly' => $gciMonthly,
            'gci_matrix' => $gciMatrix,
            'dcie_by_aoc' => $dcieByAoc,
            'painting_monthly' => $paintingMonthly,
            'painting_stations' => $paintingStations,
            'lgt_monthly' => $lgtMonthly,
            'pn_investigation' => $pnInvestigation,
            'surveillance_monthly' => $surveillanceMonthly,
            'dbi_monthly' => $dbiMonthly,
            'document_accuracy_stations' => $docAccuracyStations,
            'training_monthly' => $trainingMonthly,
            'manpower_monthly' => $manpowerMonthly,
        ];
    }

    /** @return array{0: array<string, mixed>, 1: array<int, array<string, mixed>>} */
    private function buildWoData(string $yearStart, string $yearEnd, int $activeMonth, ?array $allowedStations): array
    {
        $months = $this->emptyMonthlyGrid(['deploy_dja' => 0, 'closed_dja' => 0, 'closed_unplanned' => 0, 'total_closed' => 0, 'rate' => 0.0]);
        $stations = [];

        if (Schema::hasTable('wo_logs')) {
            $rows = DB::table('wo_logs')
                ->whereDate('date', '>=', $yearStart)
                ->whereDate('date', '<=', $yearEnd)
                ->select(['date', 'dja_id', 'act_station', 'plan_station', 'status'])
                ->get();

            foreach ($rows as $r) {
                $m = $this->extractMonth($r->date);
                if ($m === null || $m > $activeMonth) {
                    continue;
                }
                $sta = strtoupper(trim((string) ($r->act_station ?: ($r->plan_station ?: ''))));
                if ($allowedStations !== null && ($sta === '' || ! in_array($sta, $allowedStations, true))) {
                    continue;
                }

                $isDja = ! empty($r->dja_id);
                $isClosed = strtolower(trim((string) ($r->status ?? ''))) === 'closed';

                if ($isDja) {
                    $months[$m]['deploy_dja']++;
                    if ($isClosed) {
                        $months[$m]['closed_dja']++;
                        $months[$m]['total_closed']++;
                    }
                } else {
                    if ($isClosed) {
                        $months[$m]['closed_unplanned']++;
                        $months[$m]['total_closed']++;
                    }
                }

                if ($m === $activeMonth) {
                    $staKey = $sta !== '' ? $sta : 'N/A';
                    if (! isset($stations[$staKey])) {
                        $stations[$staKey] = [
                            'station' => $staKey,
                            'korhub' => DailyReport::resolveOperationalKorhub($staKey),
                            'dja_deploy' => 0,
                            'dja_closed' => 0,
                            'dja_open' => 0,
                            'unplanned' => 0,
                            'total_deploy' => 0,
                            'total_closed' => 0,
                            'rate' => 0.0,
                        ];
                    }
                    $stations[$staKey]['total_deploy']++;
                    if ($isDja) {
                        $stations[$staKey]['dja_deploy']++;
                        if ($isClosed) {
                            $stations[$staKey]['dja_closed']++;
                            $stations[$staKey]['total_closed']++;
                        } else {
                            $stations[$staKey]['dja_open']++;
                        }
                    } else {
                        $stations[$staKey]['unplanned']++;
                        if ($isClosed) {
                            $stations[$staKey]['total_closed']++;
                        }
                    }
                }
            }
        }

        foreach ($months as $m => &$cell) {
            $cell['rate'] = $cell['deploy_dja'] > 0
                ? round(($cell['total_closed'] / $cell['deploy_dja']) * 100, 1)
                : 0.0;
        }
        unset($cell);

        foreach ($stations as &$s) {
            $s['rate'] = $s['total_deploy'] > 0 ? round(($s['total_closed'] / $s['total_deploy']) * 100, 1) : 0.0;
        }
        unset($s);
        usort($stations, fn (array $a, array $b): int => $b['total_deploy'] <=> $a['total_deploy']);

        return [
            [
                'months' => $months,
                'quarters' => $this->buildQuarterRollup($months, 'deploy_dja', 'total_closed', 95.0),
            ],
            array_values($stations),
        ];
    }

    /** @return array{0: array<string, mixed>, 1: array<int, array<string, mixed>>} */
    private function buildNsrdiData(string $yearStart, string $yearEnd, int $activeMonth, ?array $allowedStations): array
    {
        $months = $this->emptyMonthlyGrid(['target' => 1650, 'deploy_dja' => 0, 'closed_dja' => 0, 'closed_unplanned' => 0, 'total_closed' => 0, 'rate' => 0.0]);
        $stations = [];

        if (Schema::hasTable('nsrdi_logs')) {
            $rows = DB::table('nsrdi_logs')
                ->where(fn ($q) => $q->where('category', 'CBM')->orWhereNull('category'))
                ->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$yearStart, $yearEnd])
                ->select(['plan_date', 'report_date', 'dja_id', 'import_source', 'act_station', 'plan_station', 'status'])
                ->get();

            foreach ($rows as $r) {
                $m = $this->extractMonth($r->plan_date ?? $r->report_date);
                if ($m === null || $m > $activeMonth) {
                    continue;
                }
                $sta = strtoupper(trim((string) ($r->act_station ?: ($r->plan_station ?: ''))));
                if ($allowedStations !== null && ($sta === '' || ! in_array($sta, $allowedStations, true))) {
                    continue;
                }

                $isDja = ! empty($r->dja_id) || ($r->import_source ?? '') === 'dja';
                $isClosed = strtolower(trim((string) ($r->status ?? ''))) === 'closed';

                if ($isDja) {
                    $months[$m]['deploy_dja']++;
                    if ($isClosed) {
                        $months[$m]['closed_dja']++;
                        $months[$m]['total_closed']++;
                    }
                } else {
                    if ($isClosed) {
                        $months[$m]['closed_unplanned']++;
                        $months[$m]['total_closed']++;
                    }
                }

                if ($m === $activeMonth) {
                    $staKey = $sta !== '' ? $sta : 'N/A';
                    if (! isset($stations[$staKey])) {
                        $stations[$staKey] = [
                            'station' => $staKey,
                            'korhub' => DailyReport::resolveOperationalKorhub($staKey),
                            'dja_deploy' => 0,
                            'dja_closed' => 0,
                            'dja_open' => 0,
                            'unplanned' => 0,
                            'total_deploy' => 0,
                            'total_closed' => 0,
                            'rate' => 0.0,
                        ];
                    }
                    $stations[$staKey]['total_deploy']++;
                    if ($isDja) {
                        $stations[$staKey]['dja_deploy']++;
                        if ($isClosed) {
                            $stations[$staKey]['dja_closed']++;
                            $stations[$staKey]['total_closed']++;
                        } else {
                            $stations[$staKey]['dja_open']++;
                        }
                    } else {
                        $stations[$staKey]['unplanned']++;
                        if ($isClosed) {
                            $stations[$staKey]['total_closed']++;
                        }
                    }
                }
            }
        }

        foreach ($months as &$cell) {
            $cell['rate'] = $cell['target'] > 0 ? round(($cell['total_closed'] / $cell['target']) * 100, 1) : 0.0;
        }
        unset($cell);

        foreach ($stations as &$s) {
            $s['rate'] = $s['total_deploy'] > 0 ? round(($s['total_closed'] / $s['total_deploy']) * 100, 1) : 0.0;
        }
        unset($s);
        usort($stations, fn (array $a, array $b): int => $b['total_deploy'] <=> $a['total_deploy']);

        return [
            [
                'months' => $months,
                'quarters' => $this->buildQuarterRollup($months, 'target', 'total_closed', 95.0),
            ],
            array_values($stations),
        ];
    }

    /** @return array<string, mixed> */
    private function buildDmiData(string $yearStart, string $yearEnd, int $activeMonth, ?array $allowedStations): array
    {
        $months = $this->emptyMonthlyGrid(['deploy_dja' => 0, 'closed_dja' => 0, 'closed_unplanned' => 0, 'total_closed' => 0, 'remaining_dja' => 0, 'rate' => 0.0]);

        if (Schema::hasTable('dmi_logs')) {
            $rows = DB::table('dmi_logs')
                ->whereDate('date', '>=', $yearStart)
                ->whereDate('date', '<=', $yearEnd)
                ->select(['date', 'dja_id', 'act_station', 'plan_station', 'status'])
                ->get();

            foreach ($rows as $r) {
                $m = $this->extractMonth($r->date);
                if ($m === null || $m > $activeMonth) {
                    continue;
                }
                $sta = strtoupper(trim((string) ($r->act_station ?: ($r->plan_station ?: ''))));
                if ($allowedStations !== null && ($sta === '' || ! in_array($sta, $allowedStations, true))) {
                    continue;
                }

                $isDja = ! empty($r->dja_id);
                $isClosed = strtolower(trim((string) ($r->status ?? ''))) === 'closed';

                if ($isDja) {
                    $months[$m]['deploy_dja']++;
                    if ($isClosed) {
                        $months[$m]['closed_dja']++;
                        $months[$m]['total_closed']++;
                    } else {
                        $months[$m]['remaining_dja']++;
                    }
                } elseif ($isClosed) {
                    $months[$m]['closed_unplanned']++;
                    $months[$m]['total_closed']++;
                }
            }
        }

        foreach ($months as &$cell) {
            $cell['rate'] = $cell['deploy_dja'] > 0 ? round(($cell['total_closed'] / $cell['deploy_dja']) * 100, 1) : 0.0;
        }
        unset($cell);

        return [
            'months' => $months,
            'quarters' => $this->buildQuarterRollup($months, 'deploy_dja', 'total_closed', 95.0),
        ];
    }

    /** @return array<string, mixed> */
    private function buildIctData(string $yearStart, string $yearEnd, int $activeMonth): array
    {
        $aocTemplate = array_fill_keys(self::AOC_ORDER, 0);
        $months = $this->emptyMonthlyGrid(['deploy' => 0, 'closed' => 0, 'rate' => 0.0, 'aocs' => $aocTemplate]);

        if (Schema::hasTable('ict_findings')) {
            $rows = DB::table('ict_findings')
                ->whereDate('date', '>=', $yearStart)
                ->whereDate('date', '<=', $yearEnd)
                ->select(['date', 'operator', 'aircraft_registration', 'status'])
                ->get();

            foreach ($rows as $r) {
                $m = $this->extractMonth($r->date);
                if ($m === null || $m > $activeMonth) {
                    continue;
                }
                $months[$m]['deploy']++;
                if (strtolower(trim((string) ($r->status ?? ''))) === 'closed') {
                    $months[$m]['closed']++;
                }
                $aoc = $this->normalizeAoc($r->operator ?? null, $r->aircraft_registration ?? null);
                $months[$m]['aocs'][$aoc]++;
            }
        }

        foreach ($months as &$cell) {
            $cell['rate'] = $cell['deploy'] > 0 ? round(($cell['closed'] / $cell['deploy']) * 100, 1) : 0.0;
        }
        unset($cell);

        return [
            'months' => $months,
            'quarters' => $this->buildQuarterRollup($months, 'deploy', 'closed', 98.0),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function buildStretcherData(string $yearStart, string $yearEnd, int $activeMonth, ?array $allowedStations): array
    {
        $months = $this->emptyMonthlyGrid(['total' => 0, 'completed' => 0, 'delayed' => 0, 'rate' => 0.0]);

        if (Schema::hasTable('stretcher_transactions')) {
            $rows = DB::table('stretcher_transactions')
                ->whereDate('date', '>=', $yearStart)
                ->whereDate('date', '<=', $yearEnd)
                ->select(['date', 'origin_station', 'destination_station', 'status'])
                ->get();

            foreach ($rows as $r) {
                $m = $this->extractMonth($r->date);
                if ($m === null || $m > $activeMonth) {
                    continue;
                }
                if ($allowedStations !== null) {
                    $orig = strtoupper(trim((string) ($r->origin_station ?? '')));
                    $dest = strtoupper(trim((string) ($r->destination_station ?? '')));
                    if (! in_array($orig, $allowedStations, true) && ! in_array($dest, $allowedStations, true)) {
                        continue;
                    }
                }
                $months[$m]['total']++;
                $st = strtoupper(trim((string) ($r->status ?? '')));
                if ($st === 'COMPLETED' || $st === 'CLOSED') {
                    $months[$m]['completed']++;
                } elseif ($st !== 'CANCELLED') {
                    $months[$m]['delayed']++;
                }
            }
        }

        foreach ($months as &$cell) {
            $cell['rate'] = $cell['total'] > 0 ? round(($cell['completed'] / $cell['total']) * 100, 1) : 0.0;
        }
        unset($cell);

        return $months;
    }

    /** @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>} */
    private function buildPpoData(string $yearStart, string $yearEnd, int $activeMonth, ?array $allowedStations): array
    {
        $months = $this->emptyMonthlyGrid(['total' => 0, 'closed' => 0, 'achv_pct' => 0.0]);
        $byAoc = [];
        foreach (self::AOC_ORDER as $code) {
            $byAoc[$code] = ['aoc' => $code, 'closed' => 0, 'open' => 0, 'overdue' => 0, 'total' => 0];
        }

        $today = now()->toDateString();

        if (Schema::hasTable('ppo_schedules')) {
            $rows = DB::table('ppo_schedules')
                ->whereDate('plan_date', '>=', $yearStart)
                ->whereDate('plan_date', '<=', $yearEnd)
                ->select(['plan_date', 'station', 'operator', 'ac_reg', 'status'])
                ->get();

            foreach ($rows as $r) {
                $m = $this->extractMonth($r->plan_date);
                if ($m === null || $m > $activeMonth) {
                    continue;
                }
                $sta = strtoupper(trim((string) ($r->station ?? '')));
                if ($allowedStations !== null && ($sta === '' || ! in_array($sta, $allowedStations, true))) {
                    continue;
                }

                $st = strtoupper(trim((string) ($r->status ?? '')));
                if ($st === 'CANCELLED') {
                    continue;
                }
                $isClosed = $st === 'COMPLETED' || $st === 'CLOSED';
                $months[$m]['total']++;
                if ($isClosed) {
                    $months[$m]['closed']++;
                }

                if ($m === $activeMonth) {
                    $aoc = $this->normalizeAoc($r->operator ?? null, $r->ac_reg ?? null);
                    $byAoc[$aoc]['total']++;
                    if ($isClosed) {
                        $byAoc[$aoc]['closed']++;
                    } else {
                        $byAoc[$aoc]['open']++;
                        $planStr = substr((string) $r->plan_date, 0, 10);
                        if ($planStr !== '' && $planStr < $today) {
                            $byAoc[$aoc]['overdue']++;
                        }
                    }
                }
            }
        }

        foreach ($months as &$cell) {
            $cell['achv_pct'] = round(($cell['closed'] / 100) * 100, 1);
        }
        unset($cell);

        $filteredAoc = array_values(array_filter($byAoc, fn (array $r): bool => $r['total'] > 0));

        return [$months, $filteredAoc];
    }

    /** @return array{0: array<int, array<string, mixed>>, 1: array<string, mixed>, 2: array<int, array<string, mixed>>} */
    private function buildCleaningData(string $yearStart, string $yearEnd, int $activeMonth, ?array $allowedStations): array
    {
        $gciMonths = $this->emptyMonthlyGrid(['total' => 0, 'achv_pct' => 0.0]);
        $gciCells = [];
        $stationCounts = [];

        $dcieByAoc = [];
        foreach (self::AOC_ORDER as $code) {
            $dcieByAoc[$code] = [
                'aoc' => $code,
                'dci_closed' => 0,
                'dci_open' => 0,
                'dci_total' => 0,
                'dci_rate' => 0.0,
                'dce_closed' => 0,
                'dce_open' => 0,
                'dce_total' => 0,
                'dce_rate' => 0.0,
            ];
        }

        if (Schema::hasTable('aircraft_cleanings')) {
            $rows = DB::table('aircraft_cleanings')
                ->where(fn ($q) => $q->whereNull('type')->orWhereNotIn('type', ['DBI', 'LGT']))
                ->whereDate('date', '>=', $yearStart)
                ->whereDate('date', '<=', $yearEnd)
                ->select(['date', 'station', 'operator', 'aircraft_registration', 'type', 'status'])
                ->get();

            foreach ($rows as $r) {
                $m = $this->extractMonth($r->date);
                if ($m === null || $m > $activeMonth) {
                    continue;
                }
                $sta = strtoupper(trim((string) ($r->station ?? '')));
                if ($allowedStations !== null && ($sta === '' || ! in_array($sta, $allowedStations, true))) {
                    continue;
                }

                $type = strtoupper(trim((string) ($r->type ?? '')));
                $isClosed = strtolower(trim((string) ($r->status ?? ''))) === 'closed';
                $aoc = $this->normalizeAoc($r->operator ?? null, $r->aircraft_registration ?? null);
                $staKey = $sta !== '' ? $sta : 'N/A';

                if (in_array($type, ['GENERAL', 'GCI', 'GCE', 'GENERAL EXTERIOR'], true)) {
                    $gciMonths[$m]['total']++;
                    if ($m === $activeMonth) {
                        $gciCells[$aoc][$staKey] = ($gciCells[$aoc][$staKey] ?? 0) + 1;
                        $stationCounts[$staKey] = ($stationCounts[$staKey] ?? 0) + 1;
                    }
                } elseif ($m === $activeMonth && ($type === 'DCI' || $type === 'DCE')) {
                    if ($type === 'DCI') {
                        $dcieByAoc[$aoc]['dci_total']++;
                        $isClosed ? $dcieByAoc[$aoc]['dci_closed']++ : $dcieByAoc[$aoc]['dci_open']++;
                    } else {
                        $dcieByAoc[$aoc]['dce_total']++;
                        $isClosed ? $dcieByAoc[$aoc]['dce_closed']++ : $dcieByAoc[$aoc]['dce_open']++;
                    }
                }
            }
        }

        foreach ($gciMonths as &$cell) {
            $cell['achv_pct'] = round(($cell['total'] / 3000) * 100, 1);
        }
        unset($cell);

        arsort($stationCounts);
        $topStations = array_slice(array_keys($stationCounts), 0, 9);

        foreach ($dcieByAoc as &$dRow) {
            $dRow['dci_rate'] = $dRow['dci_total'] > 0 ? round(($dRow['dci_closed'] / $dRow['dci_total']) * 100, 1) : 0.0;
            $dRow['dce_rate'] = $dRow['dce_total'] > 0 ? round(($dRow['dce_closed'] / $dRow['dce_total']) * 100, 1) : 0.0;
        }
        unset($dRow);

        return [
            $gciMonths,
            [
                'stations' => $topStations,
                'aocs' => self::AOC_ORDER,
                'cells' => $gciCells,
            ],
            array_values(array_filter($dcieByAoc, fn (array $r): bool => ($r['dci_total'] + $r['dce_total']) > 0)),
        ];
    }

    /** @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>} */
    private function buildPaintingData(string $yearStart, string $yearEnd, int $activeMonth, ?array $allowedStations): array
    {
        $months = $this->emptyMonthlyGrid(['schedule' => 0, 'unschedule' => 0, 'total' => 0, 'closed' => 0, 'open' => 0, 'rate' => 0.0]);
        $stations = [];

        if (Schema::hasTable('nsrdi_logs')) {
            $rows = DB::table('nsrdi_logs')
                ->where('category', 'PAINTING')
                ->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$yearStart, $yearEnd])
                ->select(['plan_date', 'report_date', 'dja_id', 'task_type', 'act_station', 'plan_station', 'status'])
                ->get();

            foreach ($rows as $r) {
                $m = $this->extractMonth($r->plan_date ?? $r->report_date);
                if ($m === null || $m > $activeMonth) {
                    continue;
                }
                $sta = strtoupper(trim((string) ($r->act_station ?: ($r->plan_station ?: ''))));
                if ($allowedStations !== null && ($sta === '' || ! in_array($sta, $allowedStations, true))) {
                    continue;
                }

                $isSchedule = ! empty($r->dja_id) || strtoupper(trim((string) ($r->task_type ?? ''))) === 'SCHEDULE';
                $isClosed = strtolower(trim((string) ($r->status ?? ''))) === 'closed';

                $months[$m]['total']++;
                $isSchedule ? $months[$m]['schedule']++ : $months[$m]['unschedule']++;
                $isClosed ? $months[$m]['closed']++ : $months[$m]['open']++;

                if ($m === $activeMonth) {
                    $staKey = $sta !== '' ? $sta : 'N/A';
                    if (! isset($stations[$staKey])) {
                        $stations[$staKey] = ['station' => $staKey, 'total' => 0, 'schedule' => 0, 'unschedule' => 0, 'closed' => 0, 'open' => 0, 'rate' => 0.0];
                    }
                    $stations[$staKey]['total']++;
                    $isSchedule ? $stations[$staKey]['schedule']++ : $stations[$staKey]['unschedule']++;
                    $isClosed ? $stations[$staKey]['closed']++ : $stations[$staKey]['open']++;
                }
            }
        }

        foreach ($months as &$cell) {
            $cell['rate'] = $cell['total'] > 0 ? round(($cell['closed'] / $cell['total']) * 100, 1) : 0.0;
        }
        unset($cell);
        foreach ($stations as &$s) {
            $s['rate'] = $s['total'] > 0 ? round(($s['closed'] / $s['total']) * 100, 1) : 0.0;
        }
        unset($s);
        usort($stations, fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        return [$months, array_values($stations)];
    }

    /** @return array<int, array<string, mixed>> */
    private function buildLgtData(string $yearStart, string $yearEnd, int $activeMonth, ?array $allowedStations): array
    {
        $months = $this->emptyMonthlyGrid(['total' => 0, 'closed' => 0, 'open' => 0, 'rate' => 0.0]);

        if (Schema::hasTable('lgt_records')) {
            $rows = DB::table('lgt_records')
                ->whereDate('work_date', '>=', $yearStart)
                ->whereDate('work_date', '<=', $yearEnd)
                ->select(['work_date', 'station', 'cbm_status', 'aiec_status'])
                ->get();

            foreach ($rows as $r) {
                $m = $this->extractMonth($r->work_date);
                if ($m === null || $m > $activeMonth) {
                    continue;
                }
                $sta = strtoupper(trim((string) ($r->station ?? '')));
                if ($allowedStations !== null && ($sta === '' || ! in_array($sta, $allowedStations, true))) {
                    continue;
                }

                $months[$m]['total']++;
                $st = strtoupper(trim((string) ($r->cbm_status ?: ($r->aiec_status ?: ''))));
                if (in_array($st, ['CLOSED', 'COMPLETED', 'CONDUCTED'], true)) {
                    $months[$m]['closed']++;
                } else {
                    $months[$m]['open']++;
                }
            }
        }

        foreach ($months as &$cell) {
            $cell['rate'] = $cell['total'] > 0 ? round(($cell['closed'] / $cell['total']) * 100, 1) : 0.0;
        }
        unset($cell);

        return $months;
    }

    /** @return array<string, mixed> */
    private function buildPnInvestigationData(string $yearStart, string $yearEnd, int $activeMonth, ?array $allowedStations): array
    {
        $months = $this->emptyMonthlyGrid(['total' => 0, 'resolved' => 0, 'remaining' => 0, 'overdue' => 0, 'rate' => 0.0]);
        $byAoc = [];
        foreach (self::AOC_ORDER as $code) {
            $byAoc[$code] = ['aoc' => $code, 'resolved' => 0, 'remaining' => 0, 'overdue' => 0, 'total' => 0];
        }

        if (Schema::hasTable('pn_investigations')) {
            $rows = DB::table('pn_investigations')
                ->whereDate('request_date', '>=', $yearStart)
                ->whereDate('request_date', '<=', $yearEnd)
                ->select(['request_date', 'answered_at', 'station', 'aoc', 'aircraft_registration', 'status'])
                ->get();

            $now = Carbon::now();
            foreach ($rows as $r) {
                $m = $this->extractMonth($r->request_date);
                if ($m === null || $m > $activeMonth) {
                    continue;
                }
                $sta = strtoupper(trim((string) ($r->station ?? '')));
                if ($allowedStations !== null && ($sta === '' || ! in_array($sta, $allowedStations, true))) {
                    continue;
                }

                $st = strtolower(trim((string) ($r->status ?? '')));
                $isResolved = in_array($st, ['answered', 'closed'], true);
                $reqDate = Carbon::parse((string) $r->request_date);
                $compareAt = $r->answered_at ? Carbon::parse((string) $r->answered_at) : $now;
                $isOverdue = ! $isResolved && $reqDate->diffInDays($compareAt) > 3;

                $months[$m]['total']++;
                if ($isResolved) {
                    $months[$m]['resolved']++;
                } elseif ($isOverdue) {
                    $months[$m]['overdue']++;
                } else {
                    $months[$m]['remaining']++;
                }

                if ($m === $activeMonth) {
                    $aoc = $this->normalizeAoc($r->aoc ?? null, $r->aircraft_registration ?? null);
                    $byAoc[$aoc]['total']++;
                    if ($isResolved) {
                        $byAoc[$aoc]['resolved']++;
                    } elseif ($isOverdue) {
                        $byAoc[$aoc]['overdue']++;
                    } else {
                        $byAoc[$aoc]['remaining']++;
                    }
                }
            }
        }

        foreach ($months as &$cell) {
            $cell['rate'] = $cell['total'] > 0 ? round(($cell['resolved'] / $cell['total']) * 100, 1) : 0.0;
        }
        unset($cell);

        return [
            'months' => $months,
            'by_aoc' => array_values(array_filter($byAoc, fn (array $r): bool => $r['total'] > 0)),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function buildSurveillanceData(string $yearStart, string $yearEnd, int $activeMonth, ?array $allowedStations): array
    {
        $months = $this->emptyMonthlyGrid(['count' => 0, 'progress_pct' => 0.0]);

        if (Schema::hasTable('acsc_inspections')) {
            $dateCol = Schema::hasColumn('acsc_inspections', 'date') ? 'date' : 'inspection_date';
            $staCol = Schema::hasColumn('acsc_inspections', 'station')
                ? 'station'
                : (Schema::hasColumn('acsc_inspections', 'sta_sector') ? 'sta_sector' : null);

            $cols = [$dateCol.' as d'];
            if ($staCol !== null) {
                $cols[] = $staCol.' as sta';
            }

            $rows = DB::table('acsc_inspections')
                ->whereDate($dateCol, '>=', $yearStart)
                ->whereDate($dateCol, '<=', $yearEnd)
                ->select($cols)
                ->get();

            foreach ($rows as $r) {
                $m = $this->extractMonth($r->d);
                if ($m === null || $m > $activeMonth) {
                    continue;
                }
                if ($allowedStations !== null && $staCol !== null) {
                    $sta = strtoupper(trim((string) ($r->sta ?? '')));
                    if ($sta === '' || ! in_array($sta, $allowedStations, true)) {
                        continue;
                    }
                }
                $months[$m]['count']++;
            }
        }

        foreach ($months as &$cell) {
            $cell['progress_pct'] = round(($cell['count'] / 2) * 100, 1);
        }
        unset($cell);

        return $months;
    }

    /** @return array<int, array<string, mixed>> */
    private function buildDbiData(string $yearStart, string $yearEnd, int $activeMonth, ?array $allowedStations): array
    {
        $months = $this->emptyMonthlyGrid(['jobs' => 0, 'aircraft' => 0, 'hours' => 0.0, 'rate' => 0.0]);
        $acPerMonth = array_fill(1, 12, []);

        if (Schema::hasTable('cml_logs')) {
            $rows = DB::table('cml_logs')
                ->where('kind', 'DBI')
                ->whereDate('date', '>=', $yearStart)
                ->whereDate('date', '<=', $yearEnd)
                ->select(['date', 'station', 'aircraft_registration', 'man_hour'])
                ->get();

            foreach ($rows as $r) {
                $m = $this->extractMonth($r->date);
                if ($m === null || $m > $activeMonth) {
                    continue;
                }
                $sta = strtoupper(trim((string) ($r->station ?? '')));
                if ($allowedStations !== null && ($sta === '' || ! in_array($sta, $allowedStations, true))) {
                    continue;
                }

                $months[$m]['jobs']++;
                $months[$m]['hours'] += (float) ($r->man_hour ?? 0);
                $reg = strtoupper(trim((string) ($r->aircraft_registration ?? '')));
                if ($reg !== '') {
                    $acPerMonth[$m][$reg] = true;
                }
            }
        }

        foreach ($months as $m => &$cell) {
            $cell['hours'] = round($cell['hours'], 1);
            $cell['aircraft'] = count($acPerMonth[$m]);
            $cell['rate'] = round(($cell['aircraft'] / 65) * 100, 1);
        }
        unset($cell);

        return $months;
    }

    /** @return array<int, array<string, mixed>> */
    private function buildDocumentAccuracyData(string $monthFrom, string $monthTo, ?array $allowedStations): array
    {
        if (! Schema::hasTable('document_accuracy')) {
            return [];
        }

        $rows = DB::table('document_accuracy')
            ->whereDate('work_date', '>=', $monthFrom)
            ->whereDate('work_date', '<=', $monthTo)
            ->select(['station', 'cml_reported', 'nsrdi_reported', 'cml_missed', 'nsrdi_missed'])
            ->get();

        $stations = [];
        foreach ($rows as $r) {
            $sta = strtoupper(trim((string) ($r->station ?? '')));
            if ($sta === '') {
                continue;
            }
            if ($allowedStations !== null && ! in_array($sta, $allowedStations, true)) {
                continue;
            }

            if (! isset($stations[$sta])) {
                $stations[$sta] = [
                    'station' => $sta,
                    'cml_reported' => 0,
                    'nsrdi_reported' => 0,
                    'cml_missed' => 0,
                    'nsrdi_missed' => 0,
                    'total_reported' => 0,
                    'total_recorded' => 0,
                    'total_missed' => 0,
                    'rate' => 0.0,
                ];
            }
            $cmlR = (int) ($r->cml_reported ?? 0);
            $nsrR = (int) ($r->nsrdi_reported ?? 0);
            $cmlM = (int) ($r->cml_missed ?? 0);
            $nsrM = (int) ($r->nsrdi_missed ?? 0);

            $stations[$sta]['cml_reported'] += $cmlR;
            $stations[$sta]['nsrdi_reported'] += $nsrR;
            $stations[$sta]['cml_missed'] += $cmlM;
            $stations[$sta]['nsrdi_missed'] += $nsrM;
            $stations[$sta]['total_reported'] += ($cmlR + $nsrR);
            $stations[$sta]['total_missed'] += ($cmlM + $nsrM);
            $stations[$sta]['total_recorded'] += max(0, ($cmlR + $nsrR) - ($cmlM + $nsrM));
        }

        foreach ($stations as &$s) {
            $s['rate'] = $s['total_reported'] > 0
                ? round((($s['total_reported'] - $s['total_missed']) / $s['total_reported']) * 100, 1)
                : 0.0;
        }
        unset($s);
        usort($stations, fn (array $a, array $b): int => $b['total_reported'] <=> $a['total_reported']);

        return array_values($stations);
    }

    /** @return array<int, array<string, mixed>> */
    private function buildTrainingData(string $yearStart, string $yearEnd, int $activeMonth, ?array $allowedStations): array
    {
        $months = $this->emptyMonthlyGrid(['sms' => 0, 'hf' => 0, 'mandatory_total' => 0, 'mandatory_pct' => 0.0, 'type_rating' => 0, 'type_rating_pct' => 0.0]);

        if (Schema::hasTable('employee_trainings')) {
            $hasRecurrent = Schema::hasColumn('employee_trainings', 'last_recurrent_date');
            $hasCourseDate = Schema::hasColumn('employee_trainings', 'course_date');
            $cols = ['course_name', 'station'];
            if ($hasRecurrent) {
                $cols[] = 'last_recurrent_date';
            }
            if ($hasCourseDate) {
                $cols[] = 'course_date';
            }

            $rows = DB::table('employee_trainings')->select($cols)->get();

            foreach ($rows as $r) {
                $dateVal = ($hasRecurrent && ! empty($r->last_recurrent_date))
                    ? $r->last_recurrent_date
                    : ($hasCourseDate ? ($r->course_date ?? null) : null);
                $dateStr = $dateVal ? substr((string) $dateVal, 0, 10) : '';
                if ($dateStr === '' || $dateStr < $yearStart || $dateStr > $yearEnd) {
                    continue;
                }
                $m = $this->extractMonth($dateStr);
                if ($m === null || $m > $activeMonth) {
                    continue;
                }
                if ($allowedStations !== null) {
                    $sta = strtoupper(trim((string) ($r->station ?? '')));
                    if ($sta === '' || ! in_array($sta, $allowedStations, true)) {
                        continue;
                    }
                }

                $course = strtoupper((string) ($r->course_name ?? ''));
                if (str_contains($course, 'SAFETY MANAGEMENT') || str_contains($course, 'SMS')) {
                    $months[$m]['sms']++;
                    $months[$m]['mandatory_total']++;
                } elseif (str_contains($course, 'HUMAN FACTOR')) {
                    $months[$m]['hf']++;
                    $months[$m]['mandatory_total']++;
                } elseif (str_contains($course, 'TYPE RATING') || str_contains($course, 'LEVEL II') || str_contains($course, 'CABIN MAINT')) {
                    $months[$m]['type_rating']++;
                }
            }
        }

        foreach ($months as &$cell) {
            $cell['mandatory_pct'] = round(($cell['mandatory_total'] / 20) * 100, 1);
            $cell['type_rating_pct'] = round(($cell['type_rating'] / 15) * 100, 1);
        }
        unset($cell);

        return $months;
    }

    /** @return array<int, array<string, mixed>> */
    private function buildManpowerData(int $year, int $activeMonth): array
    {
        $months = $this->emptyMonthlyGrid(['avail' => 0.0, 'used' => 0.0, 'pct' => 0.0]);

        for ($m = 1; $m <= $activeMonth; $m++) {
            try {
                $summary = $this->manHours->summary(ReportPeriod::month(Carbon::create($year, $m, 1)));
                $avail = (float) ($summary['capacity']['hours'] ?? 0);
                $used = (float) ($summary['total_used'] ?? 0);
                $pct = $avail > 0 ? round(($used / $avail) * 100, 1) : 0.0;
                $months[$m] = [
                    'avail' => round($avail, 1),
                    'used' => round($used, 1),
                    'pct' => $pct,
                ];
            } catch (\Throwable) {
                // Leave zeroed if capacity tables are empty/missing
            }
        }

        return $months;
    }

    /**
     * @param  array<string, mixed>  $template
     * @return array<int, array<string, mixed>>
     */
    private function emptyMonthlyGrid(array $template): array
    {
        $grid = [];
        for ($m = 1; $m <= 12; $m++) {
            $grid[$m] = $template;
        }

        return $grid;
    }

    /**
     * @param  array<int, array<string, mixed>>  $months
     * @return array<string, array<string, mixed>>
     */
    private function buildQuarterRollup(array $months, string $denomKey, string $numKey, float $hitThreshold): array
    {
        $quarters = [];
        $sumNum = 0;
        $sumDen = 0;

        for ($q = 1; $q <= 4; $q++) {
            $qStart = ($q - 1) * 3 + 1;
            $num = 0;
            $den = 0;
            for ($m = $qStart; $m <= $qStart + 2; $m++) {
                $num += (int) ($months[$m][$numKey] ?? 0);
                $den += (int) ($months[$m][$denomKey] ?? 0);
            }
            $sumNum += $num;
            $sumDen += $den;
            $rate = $den > 0 ? round(($num / $den) * 100, 1) : 0.0;
            $quarters['Q'.$q] = [
                'closed' => $num,
                'deploy' => $den,
                'rate' => $rate,
                'status' => $den > 0 ? ($rate >= $hitThreshold ? 'HITS' : 'MISSES') : '-',
            ];
        }

        $sumRate = $sumDen > 0 ? round(($sumNum / $sumDen) * 100, 1) : 0.0;
        $quarters['SUM'] = [
            'closed' => $sumNum,
            'deploy' => $sumDen,
            'rate' => $sumRate,
            'status' => $sumDen > 0 ? ($sumRate >= $hitThreshold ? 'HITS' : 'MISSES') : '-',
        ];

        return $quarters;
    }

    private function extractMonth(mixed $dateVal): ?int
    {
        if ($dateVal === null || $dateVal === '') {
            return null;
        }
        $str = (string) $dateVal;
        if (preg_match('/^\d{4}-(\d{2})-\d{2}/', $str, $m)) {
            $mon = (int) $m[1];

            return ($mon >= 1 && $mon <= 12) ? $mon : null;
        }
        try {
            return (int) Carbon::parse($str)->month;
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeAoc(?string $operator, ?string $reg): string
    {
        $op = strtoupper(trim((string) $operator));
        if ($op === 'JT' || str_contains($op, 'LION AIR') || str_contains($op, 'LION-JT')) {
            return 'JT';
        }
        if ($op === 'IW' || str_contains($op, 'WINGS')) {
            return 'IW';
        }
        if ($op === 'ID' || str_contains($op, 'BATIK INDONESIA') || $op === 'BATIK AIR' || str_contains($op, 'BATIK-ID')) {
            return 'ID';
        }
        if ($op === 'IU' || str_contains($op, 'SUPER AIR') || $op === 'SAJ') {
            return 'IU';
        }
        if ($op === 'SL' || str_contains($op, 'THAI LION')) {
            return 'SL';
        }
        if ($op === 'OD' || str_contains($op, 'MALINDO') || str_contains($op, 'BATIK MY') || str_contains($op, 'BATIK AIR MALAYSIA')) {
            return 'OD';
        }

        $acReg = strtoupper(trim((string) $reg));
        if (str_starts_with($acReg, 'HS-')) {
            return 'SL';
        }
        if (str_starts_with($acReg, '9M-')) {
            return 'OD';
        }

        return 'OTHER';
    }
}
