<?php

namespace App\Services\Hr;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\RosterDiscrepancy;
use App\Models\RosterEntry;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Calculates employee annual leave entitlement and carry-over rules per Ministry of Manpower regulations:
 * - Standard annual entitlement: 12 days per calendar year.
 * - Unused leave at year-end carries over into the first 3 months of the next year (Jan 1 – Mar 31).
 * - Leave taken during the 3-month carry-over window consumes carried-over days first (FIFO).
 * - Any remaining carried-over days automatically expire/forfeit after the 3-month cutoff (after Mar 31).
 */
class AnnualLeaveService
{
    public const ANNUAL_ENTITLEMENT = 12;

    public const CARRY_OVER_MONTHS = 3;

    /**
     * Calculate annual leave balance for an employee in a given year as of a reference date.
     *
     * @param  array<int, string>|null  $currentYearLeaveDates  Optional explicit YYYY-MM-DD leave dates in $year (for pure unit tests or overrides)
     * @return array{
     *     year: int,
     *     as_of_date: string,
     *     entitlement: int,
     *     previous_year_used: int,
     *     carried_over_initial: int,
     *     carried_over_used: int,
     *     carried_over_remaining: int,
     *     carried_over_expired: int,
     *     carry_over_expires_at: string,
     *     is_carry_over_expired: bool,
     *     current_year_used: int,
     *     current_year_remaining: int,
     *     total_used: int,
     *     available_balance: int
     * }
     */
    public function calculateForEmployee(
        Employee|int|string $employee,
        int $year,
        ?CarbonInterface $asOfDate = null,
        ?int $previousYearUsedOverride = null,
        ?array $currentYearLeaveDates = null,
    ): array {
        $model = $this->resolveEmployee($employee);
        $nik = $model ? strtoupper(trim((string) $model->nik)) : (is_string($employee) ? strtoupper(trim($employee)) : '');

        $asOf = $asOfDate ? Carbon::parse($asOfDate)->startOfDay() : Carbon::today();
        $cutoff = Carbon::create($year, self::CARRY_OVER_MONTHS, 1)->endOfMonth()->startOfDay();
        $isExpired = $asOf->gt($cutoff);

        // Determine unused days from year - 1 eligible for carry-over
        if ($previousYearUsedOverride !== null) {
            $prevUsed = max(0, $previousYearUsedOverride);
            $carriedOverInitial = max(0, self::ANNUAL_ENTITLEMENT - $prevUsed);
        } else {
            $joinedAfterPreviousYear = $model && $model->join_date && Carbon::parse($model->join_date)->year >= $year;
            if ($joinedAfterPreviousYear || $nik === '') {
                $prevUsed = 0;
                $carriedOverInitial = 0;
            } else {
                $prevDates = $this->collectLeaveDatesForNiks([$nik], $year - 1)[$nik] ?? [];
                $prevUsed = count($prevDates);
                $carriedOverInitial = max(0, self::ANNUAL_ENTITLEMENT - $prevUsed);
            }
        }

        // Collect leave dates in target year up to $asOf (capped to the year)
        $dates = $currentYearLeaveDates !== null
            ? array_values(array_unique(array_map(static fn (string $d): string => substr(trim($d), 0, 10), $currentYearLeaveDates)))
            : ($nik !== '' ? ($this->collectLeaveDatesForNiks([$nik], $year)[$nik] ?? []) : []);

        $effectiveEndDate = $asOf->year === $year
            ? $asOf->toDateString()
            : ($asOf->year > $year ? "{$year}-12-31" : "{$year}-01-01");

        $cutoffDateString = $cutoff->toDateString();
        $q1Used = 0;
        $postQ1Used = 0;

        foreach ($dates as $dateStr) {
            if (substr($dateStr, 0, 4) !== (string) $year) {
                continue;
            }
            if ($asOf->year < $year || $dateStr > $effectiveEndDate) {
                continue;
            }
            if ($dateStr <= $cutoffDateString) {
                $q1Used++;
            } else {
                $postQ1Used++;
            }
        }

        // FIFO: Q1 leave consumes carried-over balance first, then current year entitlement
        $carriedOverUsed = min($carriedOverInitial, $q1Used);
        $q1FromCurrent = max(0, $q1Used - $carriedOverUsed);

        $carriedOverUnspent = max(0, $carriedOverInitial - $carriedOverUsed);
        $carriedOverExpired = $isExpired ? $carriedOverUnspent : 0;
        $carriedOverRemaining = $isExpired ? 0 : $carriedOverUnspent;

        $currentYearUsed = $q1FromCurrent + $postQ1Used;
        $currentYearRemaining = max(0, self::ANNUAL_ENTITLEMENT - $currentYearUsed);
        $availableBalance = $currentYearRemaining + $carriedOverRemaining;

        return [
            'year' => $year,
            'as_of_date' => $asOf->toDateString(),
            'entitlement' => self::ANNUAL_ENTITLEMENT,
            'previous_year_used' => $prevUsed,
            'carried_over_initial' => $carriedOverInitial,
            'carried_over_used' => $carriedOverUsed,
            'carried_over_remaining' => $carriedOverRemaining,
            'carried_over_expired' => $carriedOverExpired,
            'carry_over_expires_at' => $cutoffDateString,
            'is_carry_over_expired' => $isExpired,
            'current_year_used' => $currentYearUsed,
            'current_year_remaining' => $currentYearRemaining,
            'total_used' => $carriedOverUsed + $currentYearUsed,
            'available_balance' => $availableBalance,
        ];
    }

    /**
     * Batch-calculate annual leave balances for a list of employee NIKs without N+1 queries.
     *
     * @param  array<int, string>  $niks
     * @return array<string, array<string, mixed>>
     */
    public function calculateBulkForNiks(array $niks, int $year, ?CarbonInterface $asOfDate = null): array
    {
        $normalizedNiks = array_values(array_unique(array_filter(array_map(
            static fn (string $n): string => strtoupper(trim($n)),
            $niks
        ))));

        if ($normalizedNiks === []) {
            return [];
        }

        $employees = Employee::query()
            ->whereIn('nik', $normalizedNiks)
            ->get(['id', 'nik', 'join_date'])
            ->keyBy(static fn (Employee $e): string => strtoupper(trim((string) $e->nik)));

        $prevYearDatesByNik = $this->collectLeaveDatesForNiks($normalizedNiks, $year - 1);
        $currYearDatesByNik = $this->collectLeaveDatesForNiks($normalizedNiks, $year);

        $results = [];
        foreach ($normalizedNiks as $nik) {
            $emp = $employees->get($nik);
            $joinedAfterPrev = $emp && $emp->join_date && Carbon::parse($emp->join_date)->year >= $year;
            $prevUsed = $joinedAfterPrev ? self::ANNUAL_ENTITLEMENT : count($prevYearDatesByNik[$nik] ?? []);

            $results[$nik] = $this->calculateForEmployee(
                $emp ?? $nik,
                $year,
                $asOfDate,
                $joinedAfterPrev ? self::ANNUAL_ENTITLEMENT : $prevUsed,
                $currYearDatesByNik[$nik] ?? [],
            );
        }

        return $results;
    }

    /**
     * Collect deduplicated YYYY-MM-DD 'cuti' dates per NIK across Roster, Attendance, and Discrepancies.
     * Strictly counts annual leave ('cuti') and excludes 'izin' (permits).
     *
     * @param  array<int, string>  $niks
     * @return array<string, array<int, string>>
     */
    private function collectLeaveDatesForNiks(array $niks, int $year): array
    {
        $from = "{$year}-01-01";
        $to = "{$year}-12-31";
        $byNik = [];

        // 1. Roster entries categorized as CUTI
        $rosterRows = RosterEntry::query()
            ->whereIn('employee_id', $niks)
            ->whereBetween('work_date', [$from, $to])
            ->whereNull('shift')
            ->get(['employee_id', 'work_date', 'shift_code']);

        foreach ($rosterRows as $re) {
            if (RosterEntry::categoryFor(null, (string) $re->shift_code) === RosterEntry::CATEGORY_CUTI) {
                $nik = strtoupper(trim((string) $re->employee_id));
                $ds = substr((string) $re->work_date, 0, 10);
                $byNik[$nik][$ds] = true;
            }
        }

        // 2. Attendance records strictly with status_group = 'cuti' (excludes 'izin')
        $attRows = AttendanceRecord::query()
            ->whereIn('employee_nik', $niks)
            ->whereBetween('work_date', [$from, $to])
            ->whereRaw('LOWER(status_group) = ?', ['cuti'])
            ->get(['employee_nik', 'work_date']);

        foreach ($attRows as $att) {
            $nik = strtoupper(trim((string) $att->employee_nik));
            $ds = substr((string) $att->work_date, 0, 10);
            $byNik[$nik][$ds] = true;
        }

        // 3. Verified roster discrepancies resolved as CUTI
        $discRows = RosterDiscrepancy::query()
            ->whereIn('employee_nik', $niks)
            ->whereBetween('work_date', [$from, $to])
            ->where('resolution_type', RosterDiscrepancy::RESOLUTION_CUTI)
            ->get(['employee_nik', 'work_date']);

        foreach ($discRows as $disc) {
            $nik = strtoupper(trim((string) $disc->employee_nik));
            $ds = substr((string) $disc->work_date, 0, 10);
            $byNik[$nik][$ds] = true;
        }

        $normalized = [];
        foreach ($byNik as $nik => $dateMap) {
            $dates = array_keys($dateMap);
            sort($dates);
            $normalized[$nik] = $dates;
        }

        return $normalized;
    }

    private function resolveEmployee(Employee|int|string $employee): ?Employee
    {
        if ($employee instanceof Employee) {
            return $employee;
        }
        if (is_int($employee)) {
            return Employee::find($employee);
        }

        $trimmed = trim($employee);
        if ($trimmed === '') {
            return null;
        }

        return Employee::whereRaw('UPPER(TRIM(nik)) = ?', [strtoupper($trimmed)])->first();
    }
}
