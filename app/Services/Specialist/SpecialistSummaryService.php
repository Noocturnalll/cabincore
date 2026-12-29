<?php

namespace App\Services\Specialist;

use App\Models\SpecialistProject;
use App\Models\SpecialistUsDailyCheck;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SpecialistSummaryService
{
    /**
     * Build mini-dashboard operational stats and daily/weekly/monthly production metrics.
     *
     * @param  array<int, string>|null  $stations
     * @return array<string, mixed>
     */
    public function summary(?array $stations = null, ?CarbonInterface $anchor = null): array
    {
        $anchorDate = $anchor ? Carbon::instance($anchor)->startOfDay() : now()->startOfDay();
        $weekStart = $anchorDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
        $weekEnd = $anchorDate->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();
        $monthStart = $anchorDate->copy()->startOfMonth()->toDateString();
        $monthEnd = $anchorDate->copy()->endOfMonth()->toDateString();
        $today = $anchorDate->toDateString();

        if (! Schema::hasTable('specialist_projects')) {
            return [
                'total' => 0,
                'incoming' => 0,
                'in_repair' => 0,
                'robbing' => 0,
                'ready' => 0,
                'installed' => 0,
                'on_progress' => 0,
                'completed' => 0,
                'avg_progress' => 0,
                'aog_active' => 0,
                'urgent_active' => 0,
                'us_total' => 0,
                'us_checked_today' => 0,
                'us_issues' => 0,
                'production' => [
                    'daily' => $this->emptyPeriod($today, $today, 'Harian'),
                    'weekly' => $this->emptyPeriod($weekStart, $weekEnd, 'Mingguan'),
                    'monthly' => $this->emptyPeriod($monthStart, $monthEnd, 'Bulanan'),
                ],
            ];
        }

        $normalizedStations = $this->normalizeStations($stations);
        $activeStatuses = [
            SpecialistProject::STATUS_IN_PROGRESS,
            'On Progress',
            SpecialistProject::STATUS_QUEUED,
            SpecialistProject::STATUS_AWAITING_PARTS,
            SpecialistProject::STATUS_QC_INSPECTION,
        ];
        $completedStatuses = [
            SpecialistProject::STATUS_COMPLETED,
            SpecialistProject::STATUS_INSTALLED,
        ];
        $usConditions = [
            SpecialistProject::COND_UNSERVICEABLE,
            SpecialistProject::COND_IN_REPAIR,
        ];
        $issueStatuses = [
            SpecialistUsDailyCheck::STATUS_MISSING_LABEL,
            SpecialistUsDailyCheck::STATUS_MISPLACED,
            SpecialistUsDailyCheck::STATUS_MISSING_PART,
        ];

        $base = DB::table('specialist_projects');
        $this->applyStationScope($base, $normalizedStations);

        $total = (clone $base)->count();
        $incoming = (clone $base)->where('category', SpecialistProject::CAT_INCOMING)->count();
        $inRepair = (clone $base)->where('category', SpecialistProject::CAT_REPAIR)->count();
        $robbing = (clone $base)->where('category', SpecialistProject::CAT_ROBBING)->count();
        $ready = (clone $base)
            ->where('category', SpecialistProject::CAT_READY)
            ->where('condition', SpecialistProject::COND_SERVICEABLE)
            ->count();
        $installed = (clone $base)
            ->where(function (Builder $q): void {
                $q->where('status', SpecialistProject::STATUS_INSTALLED)
                    ->orWhere('condition', SpecialistProject::COND_INSTALLED);
            })
            ->count();
        $onProgress = (clone $base)->whereIn('status', $activeStatuses)->count();
        $completed = (clone $base)->whereIn('status', $completedStatuses)->count();
        $avgProgress = $total > 0
            ? (int) round((float) (clone $base)->avg(DB::raw('COALESCE(progress, 0)')))
            : 0;
        $aogActive = (clone $base)
            ->where('priority', SpecialistProject::PRIORITY_AOG)
            ->whereIn('status', $activeStatuses)
            ->count();
        $urgentActive = (clone $base)
            ->where('priority', SpecialistProject::PRIORITY_URGENT)
            ->whereIn('status', $activeStatuses)
            ->count();

        $usBase = (clone $base)->whereIn('condition', $usConditions);
        $usTotal = (clone $usBase)->count();
        $usIssues = (clone $usBase)
            ->where(function (Builder $q) use ($issueStatuses): void {
                $q->where('has_physical_label', 0)
                    ->orWhereIn('last_daily_check_status', $issueStatuses);
            })
            ->count();

        $usCheckedToday = 0;
        if (Schema::hasTable('specialist_us_daily_checks')) {
            $usCheckedQuery = DB::table('specialist_us_daily_checks as dc')
                ->join('specialist_projects as sp', 'sp.id', '=', 'dc.specialist_project_id')
                ->whereIn('sp.condition', $usConditions)
                ->whereRaw('DATE(dc.check_date) = ?', [$today]);
            $this->applyStationScope($usCheckedQuery, $normalizedStations, 'sp.station');
            $usCheckedToday = (int) $usCheckedQuery->distinct()->count('sp.id');
        }

        return [
            'total' => (int) $total,
            'incoming' => (int) $incoming,
            'in_repair' => (int) $inRepair,
            'robbing' => (int) $robbing,
            'ready' => (int) $ready,
            'installed' => (int) $installed,
            'on_progress' => (int) $onProgress,
            'completed' => (int) $completed,
            'avg_progress' => $avgProgress,
            'aog_active' => (int) $aogActive,
            'urgent_active' => (int) $urgentActive,
            'us_total' => (int) $usTotal,
            'us_checked_today' => $usCheckedToday,
            'us_issues' => (int) $usIssues,
            'production' => [
                'daily' => $this->periodSummary($today, $today, $normalizedStations, 'Harian'),
                'weekly' => $this->periodSummary($weekStart, $weekEnd, $normalizedStations, 'Mingguan'),
                'monthly' => $this->periodSummary($monthStart, $monthEnd, $normalizedStations, 'Bulanan'),
            ],
        ];
    }

    /**
     * Build production totals for an arbitrary inclusive date range.
     *
     * @param  array<int, string>|null  $stations
     * @return array{
     *     label: string,
     *     from: string,
     *     to: string,
     *     incoming: int,
     *     incoming_qty: int,
     *     completed: int,
     *     completed_qty: int,
     *     robbing: int,
     *     robbing_qty: int,
     *     output: int,
     *     output_qty: int,
     *     daily_checks: int
     * }
     */
    public function periodSummary(string $from, string $to, ?array $stations = null, string $label = ''): array
    {
        if (! Schema::hasTable('specialist_projects')) {
            return $this->emptyPeriod($from, $to, $label);
        }

        $normalizedStations = $this->normalizeStations($stations);

        $incomingQuery = DB::table('specialist_projects')
            ->whereRaw("COALESCE(category, '') != ?", [SpecialistProject::CAT_ROBBING])
            ->whereRaw('DATE(COALESCE(removed_date, start_date, created_at)) >= ? AND DATE(COALESCE(removed_date, start_date, created_at)) <= ?', [$from, $to]);
        $this->applyStationScope($incomingQuery, $normalizedStations);
        $incomingAgg = $incomingQuery->selectRaw('COUNT(*) as cnt, COALESCE(SUM(COALESCE(quantity, 1)), 0) as qty')->first();

        $completedQuery = DB::table('specialist_projects')
            ->whereRaw("COALESCE(category, '') != ?", [SpecialistProject::CAT_ROBBING])
            ->where(function (Builder $q): void {
                $q->whereIn('status', [SpecialistProject::STATUS_COMPLETED, SpecialistProject::STATUS_INSTALLED])
                    ->orWhere('category', SpecialistProject::CAT_READY);
            })
            ->whereRaw('DATE(COALESCE(completed_at, updated_at)) >= ? AND DATE(COALESCE(completed_at, updated_at)) <= ?', [$from, $to]);
        $this->applyStationScope($completedQuery, $normalizedStations);
        $completedAgg = $completedQuery->selectRaw('COUNT(*) as cnt, COALESCE(SUM(COALESCE(quantity, 1)), 0) as qty')->first();

        $robbingQuery = DB::table('specialist_projects')
            ->where('category', SpecialistProject::CAT_ROBBING)
            ->whereRaw('DATE(COALESCE(start_date, completed_at, created_at)) >= ? AND DATE(COALESCE(start_date, completed_at, created_at)) <= ?', [$from, $to]);
        $this->applyStationScope($robbingQuery, $normalizedStations);
        $robbingAgg = $robbingQuery->selectRaw('COUNT(*) as cnt, COALESCE(SUM(COALESCE(quantity, 1)), 0) as qty')->first();

        $dailyChecks = 0;
        if (Schema::hasTable('specialist_us_daily_checks')) {
            $dcQuery = DB::table('specialist_us_daily_checks as dc')
                ->join('specialist_projects as sp', 'sp.id', '=', 'dc.specialist_project_id')
                ->whereRaw('DATE(dc.check_date) >= ? AND DATE(dc.check_date) <= ?', [$from, $to]);
            $this->applyStationScope($dcQuery, $normalizedStations, 'sp.station');
            $dailyChecks = (int) $dcQuery->count();
        }

        $incoming = (int) ($incomingAgg->cnt ?? 0);
        $incomingQty = (int) ($incomingAgg->qty ?? 0);
        $completed = (int) ($completedAgg->cnt ?? 0);
        $completedQty = (int) ($completedAgg->qty ?? 0);
        $robbing = (int) ($robbingAgg->cnt ?? 0);
        $robbingQty = (int) ($robbingAgg->qty ?? 0);

        return [
            'label' => $label,
            'from' => $from,
            'to' => $to,
            'incoming' => $incoming,
            'incoming_qty' => $incomingQty,
            'completed' => $completed,
            'completed_qty' => $completedQty,
            'robbing' => $robbing,
            'robbing_qty' => $robbingQty,
            'output' => $completed + $robbing,
            'output_qty' => $completedQty + $robbingQty,
            'daily_checks' => $dailyChecks,
        ];
    }

    /**
     * @return array{
     *     label: string,
     *     from: string,
     *     to: string,
     *     incoming: int,
     *     incoming_qty: int,
     *     completed: int,
     *     completed_qty: int,
     *     robbing: int,
     *     robbing_qty: int,
     *     output: int,
     *     output_qty: int,
     *     daily_checks: int
     * }
     */
    private function emptyPeriod(string $from, string $to, string $label): array
    {
        return [
            'label' => $label,
            'from' => $from,
            'to' => $to,
            'incoming' => 0,
            'incoming_qty' => 0,
            'completed' => 0,
            'completed_qty' => 0,
            'robbing' => 0,
            'robbing_qty' => 0,
            'output' => 0,
            'output_qty' => 0,
            'daily_checks' => 0,
        ];
    }

    /**
     * @param  array<int, string>|null  $stations
     * @return array<int, string>|null
     */
    private function normalizeStations(?array $stations): ?array
    {
        if ($stations === null) {
            return null;
        }

        $normalized = [];
        foreach ($stations as $station) {
            $code = strtoupper(trim((string) $station));
            if ($code !== '') {
                $normalized[$code] = $code;
            }
        }

        return array_values($normalized);
    }

    /**
     * Match station codes strictly or with descriptive suffixes like "BTH (Hanggar 2)".
     *
     * @param  array<int, string>|null  $stations
     */
    private function applyStationScope(Builder $query, ?array $stations, string $column = 'station'): void
    {
        if ($stations === null) {
            return;
        }

        if ($stations === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $expr = "UPPER(TRIM(COALESCE({$column}, '')))";
        $query->where(function (Builder $sq) use ($stations, $expr): void {
            foreach ($stations as $code) {
                $sq->orWhereRaw("{$expr} = ?", [$code])
                    ->orWhereRaw("{$expr} LIKE ?", [$code.' %'])
                    ->orWhereRaw("{$expr} LIKE ?", [$code.'(%']);
            }
        });
    }
}
