<?php

namespace App\Services\Kpi;

use App\Models\Division;
use App\Models\Employee;
use App\Services\Master\MasterSettings;
use App\Support\CmlKind;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Man hours for a period.
 *   capacity = technicians (day + night, Master Capacity) x effective hours (config kpi.effective_hours) x days
 *   used     = WO / DMI / NSRDI / CML: the man_hour column (filled by the leader report import). Cleaning: end_at - start_at.
 * Each module also reports `records` and `timed`, so a half-filled period shows as such instead of a false low number.
 */
class ManHourService
{
    public function capacity(ReportPeriod $period): array
    {
        return $this->rosterCapacity($period) ?? $this->masterCapacity($period);
    }

    /**
     * From the imported roster: every working person-shift of the capacity teams x the effective hours of that shift.
     * Null when the roster has nothing for the period (the Master Capacity numbers are used instead).
     */
    private function rosterCapacity(ReportPeriod $period): ?array
    {
        $perShift = DB::table('roster_entries')
            ->whereDate('work_date', '>=', $period->from->toDateString())->whereDate('work_date', '<=', $period->to->toDateString())
            ->whereIn('team', app(MasterSettings::class)->capacityTeams())->whereNotNull('shift')
            ->select('shift', DB::raw('COUNT(*) as n'))->groupBy('shift')->pluck('n', 'shift');
        if ($perShift->isEmpty()) {
            return null;
        }

        $hoursByShift = app(MasterSettings::class)->shiftHours();
        $hours = $perShift->sum(fn ($n, $shift) => $n * ($hoursByShift[$shift] ?? config('kpi.effective_hours')));

        return [
            'source' => 'roster',
            'technicians' => (int) round($perShift->sum() / $period->days()),   // average people working per day
            'hours_per_tech_day' => round($hours / max(1, $perShift->sum()), 1),
            'days' => $period->days(),
            'hours' => round($hours, 1),
            'per_shift' => $perShift->all(),
        ];
    }

    private function masterCapacity(ReportPeriod $period): array
    {
        $technicians = (int) DB::table('capacity_stations')
            ->selectRaw('COALESCE(SUM(COALESCE(tech_day,0) + COALESCE(tech_night,0)),0) as n')->value('n');
        $perDay = $technicians * (float) config('kpi.effective_hours');

        return [
            'source' => 'master',
            'technicians' => $technicians,
            'hours_per_tech_day' => (float) config('kpi.effective_hours'),
            'days' => $period->days(),
            'hours' => round($perDay * $period->days(), 1),
        ];
    }

    /** @return array<string, array{label: string, hours: float|null, records: int, timed: int}> */
    public function used(ReportPeriod $period): array
    {
        $from = $period->from->toDateString();
        $to = $period->to->toDateString();

        // WO, DMI, NSRDI and CML carry man_hour (leader report: man power x finish-start, or the sheet's MAN HOUR for WO)
        $result = [];
        $logs = [
            'wo' => ['WO', 'wo_logs', 'date'],
            'dmi' => ['DMI', 'dmi_logs', 'date'],
            'nsrdi' => ['NSRDI', 'nsrdi_logs', 'plan_date'],
            'cml' => ['CML', 'cml_logs', 'date'],
        ];
        foreach ($logs as $key => [$label, $table, $dateColumn]) {
            $query = DB::table($table);
            if ($key === 'nsrdi') {
                $query->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$from, $to]);
            } else {
                $query->whereDate($dateColumn, '>=', $from)->whereDate($dateColumn, '<=', $to);
            }
            if ($key === 'cml') {
                $query->where(fn ($q) => $q->whereNull('kind')->orWhere('kind', '!=', CmlKind::AFML));
            }
            $row = $query
                ->selectRaw('COUNT(*) AS records, SUM(CASE WHEN man_hour > 0 THEN 1 ELSE 0 END) AS timed, SUM(man_hour) AS hours')
                ->first();
            $timed = (int) ($row->timed ?? 0);
            $result[$key] = [
                'label' => $label,
                'hours' => $timed ? round((float) $row->hours, 1) : null,
                'records' => (int) ($row->records ?? 0),
                'timed' => $timed,
            ];
        }

        // Aircraft cleaning: prefer logged man_hour, fall back to duration (end_at - start_at) when man_hour is empty.
        $cleaning = DB::table('aircraft_cleanings')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to);
        $counts = (clone $cleaning)
            ->selectRaw('COUNT(*) AS records, SUM(CASE WHEN man_hour > 0 OR (start_at IS NOT NULL AND end_at IS NOT NULL AND end_at > start_at) THEN 1 ELSE 0 END) AS timed, SUM(CASE WHEN man_hour > 0 THEN man_hour ELSE 0 END) AS mh_hours')
            ->first();
        $fallbackHours = $this->durationHours(
            (clone $cleaning)->where(fn ($q) => $q->whereNull('man_hour')->orWhere('man_hour', '<=', 0))
        );
        $result['cleaning'] = [
            'label' => 'Aircraft Cleaning',
            'hours' => round((float) ($counts->mh_hours ?? 0) + $fallbackHours, 1),
            'records' => (int) ($counts->records ?? 0),
            'timed' => (int) ($counts->timed ?? 0),
        ];

        return $result;
    }

    /** Sum of (end_at - start_at) in hours, computed in PHP so it behaves the same on SQLite, MySQL and Postgres. */
    private function durationHours($query): float
    {
        $seconds = 0;
        // one streamed query (chunking with OFFSET re-scans the table for every chunk)
        foreach ($query->whereNotNull('start_at')->whereNotNull('end_at')->select('start_at', 'end_at')->cursor() as $row) {
            $diff = strtotime($row->end_at) - strtotime($row->start_at);
            if ($diff > 0) {
                $seconds += $diff;
            }
        }

        return $seconds / 3600;
    }

    public function summary(ReportPeriod $period): array
    {
        $capacity = $this->capacity($period);
        $used = $this->used($period);
        $total = round(array_sum(array_map(fn ($m) => (float) $m['hours'], $used)), 1);
        $utilisation = $capacity['hours'] > 0 ? round($total / $capacity['hours'] * 100, 1) : null;

        return [
            'period' => $period,
            'capacity' => $capacity,
            'used' => $used,
            'total_used' => $total,
            'utilisation' => $utilisation,
            'status' => AchievementStatus::for($utilisation, 100),
        ];
    }

    /**
     * Available Man-Hours per work unit (Division) derived from active employees,
     * effective working days per year, and effective working hours per day.
     *
     * @return array{
     *     units: array<int, array{
     *         id: int,
     *         name: string,
     *         status: string,
     *         active_employees: int,
     *         effective_days_per_year: int,
     *         effective_hours_per_day: float,
     *         annual_hours_per_employee: float,
     *         daily_available_hours: float,
     *         monthly_available_hours: float,
     *         period_available_hours: float,
     *         annual_available_hours: float
     *     }>,
     *     unassigned_active_employees: int,
     *     period_days: int,
     *     totals: array{
     *         active_employees: int,
     *         daily_available_hours: float,
     *         monthly_available_hours: float,
     *         period_available_hours: float,
     *         annual_available_hours: float
     *     }
     * }
     */
    public function unitWorkCapacity(?ReportPeriod $period = null): array
    {
        $periodDays = $period ? max(1, $period->days()) : 1;

        if (! Schema::hasTable('divisions')) {
            return [
                'units' => [],
                'unassigned_active_employees' => 0,
                'period_days' => $periodDays,
                'totals' => [
                    'active_employees' => 0,
                    'daily_available_hours' => 0.0,
                    'monthly_available_hours' => 0.0,
                    'period_available_hours' => 0.0,
                    'annual_available_hours' => 0.0,
                ],
            ];
        }

        $hasEmployeesTable = Schema::hasTable('employees');

        $query = Division::query()
            ->where('status', 'Aktif')
            ->orderBy('name');

        if ($hasEmployeesTable) {
            $query->withCount(['employees as active_employees_count' => fn ($q) => $q->active()]);
        }

        $units = [];
        $totalEmployees = 0;
        $totalDaily = 0.0;
        $totalMonthly = 0.0;
        $totalPeriod = 0.0;
        $totalAnnual = 0.0;

        foreach ($query->get() as $division) {
            $activeEmployees = $hasEmployeesTable ? (int) ($division->active_employees_count ?? 0) : 0;
            $effectiveDays = $division->effectiveDaysPerYear();
            $effectiveHours = $division->effectiveHoursPerDay();
            $annualPerEmployee = round($effectiveDays * $effectiveHours, 1);
            $dailyAvailable = $division->dailyAvailableManHours($activeEmployees);
            $annualAvailable = $division->annualAvailableManHours($activeEmployees);
            $monthlyAvailable = round($annualAvailable / 12, 1);
            $periodAvailable = round($dailyAvailable * $periodDays, 1);

            $units[] = [
                'id' => (int) $division->id,
                'name' => (string) $division->name,
                'status' => (string) $division->status,
                'active_employees' => $activeEmployees,
                'effective_days_per_year' => $effectiveDays,
                'effective_hours_per_day' => $effectiveHours,
                'annual_hours_per_employee' => $annualPerEmployee,
                'daily_available_hours' => $dailyAvailable,
                'monthly_available_hours' => $monthlyAvailable,
                'period_available_hours' => $periodAvailable,
                'annual_available_hours' => $annualAvailable,
            ];

            $totalEmployees += $activeEmployees;
            $totalDaily += $dailyAvailable;
            $totalMonthly += $monthlyAvailable;
            $totalPeriod += $periodAvailable;
            $totalAnnual += $annualAvailable;
        }

        $unassigned = $hasEmployeesTable
            ? Employee::query()->active()->whereNull('division_id')->count()
            : 0;

        return [
            'units' => $units,
            'unassigned_active_employees' => $unassigned,
            'period_days' => $periodDays,
            'totals' => [
                'active_employees' => $totalEmployees,
                'daily_available_hours' => round($totalDaily, 1),
                'monthly_available_hours' => round($totalMonthly, 1),
                'period_available_hours' => round($totalPeriod, 1),
                'annual_available_hours' => round($totalAnnual, 1),
            ],
        ];
    }
}
