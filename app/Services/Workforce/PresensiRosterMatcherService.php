<?php

namespace App\Services\Workforce;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaderReportRow;
use App\Models\RosterDiscrepancy;
use App\Models\RosterEntry;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PresensiRosterMatcherService
{
    /**
     * Synchronize personnel identified in Daily Report to Attendance & Roster.
     *
     * @return array{present_count: int, protected_manual_count: int, discrepancy_count: int}
     */
    public function syncDailyReportToAttendance(string|Carbon $date, ?string $station = null): array
    {
        $dateStr = Carbon::parse($date)->toDateString();
        $station = $station ? strtoupper(trim($station)) : null;

        // 1. Gather all unique personnel IDs / names from Daily Report for this date
        $crewNamesOrIds = $this->extractPersonnelFromDailyReport($dateStr, $station);

        $presentCount = 0;
        $protectedManualCount = 0;
        $discrepancyCount = 0;

        foreach ($crewNamesOrIds as $identifier) {
            $employee = $this->resolveEmployee($identifier, $station);
            if (! $employee) {
                continue;
            }

            // Find roster entry for this employee on this date
            $rosterEntry = RosterEntry::where('employee_id', $employee->nik)
                ->where('work_date', $dateStr)
                ->first();

            $category = $rosterEntry?->scheduleCategory() ?? RosterEntry::CATEGORY_OFF;

            // Protection: Manual / Approved leaves & duties must NEVER be overwritten
            if (in_array($category, [
                RosterEntry::CATEGORY_CUTI,
                RosterEntry::CATEGORY_SAKIT,
                RosterEntry::CATEGORY_TRAINING,
                RosterEntry::CATEGORY_SPD,
                RosterEntry::CATEGORY_ASSESSMENT,
            ], true)) {
                $protectedManualCount++;

                continue;
            }

            // If scheduled to work according to roster
            if ($category === RosterEntry::CATEGORY_WORKING) {
                AttendanceRecord::updateOrCreate(
                    [
                        'employee_nik' => $employee->nik,
                        'work_date' => $dateStr,
                    ],
                    [
                        'employee_name' => $employee->name,
                        'station' => $employee->station,
                        'status_code' => 'H', // Hadir / Masuk
                        'status_group' => 'hadir',
                        'source' => 'daily_report',
                    ]
                );
                $presentCount++;
            } else {
                // Technician worked in Daily Report but roster was OFF or empty -> Record Discrepancy
                RosterDiscrepancy::firstOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'work_date' => $dateStr,
                        'discrepancy_type' => 'unrostered_presence',
                    ],
                    [
                        'employee_nik' => $employee->nik,
                        'employee_name' => $employee->name,
                        'station' => $employee->station,
                        'status' => 'pending',
                        'notes' => 'Technician recorded activity in Daily Report while roster was OFF/Unscheduled.',
                    ]
                );
                $discrepancyCount++;
            }
        }

        return [
            'present_count' => $presentCount,
            'protected_manual_count' => $protectedManualCount,
            'discrepancy_count' => $discrepancyCount,
        ];
    }

    /**
     * Extract unique technician names or IDs from daily report rows.
     */
    protected function extractPersonnelFromDailyReport(string $date, ?string $station): Collection
    {
        $query = LeaderReportRow::whereDate('work_date', $date);
        if ($station) {
            $query->where('station', $station);
        }

        $rawEntries = $query->pluck('crew')->filter();

        $allPersonnel = collect();
        foreach ($rawEntries as $entry) {
            // Support comma, semicolon, newline, or slash separated names/IDs
            $parts = preg_split('/[,;\/\n\r]+/', (string) $entry);
            foreach ($parts as $p) {
                $trimmed = trim($p);
                if ($trimmed !== '') {
                    $allPersonnel->push($trimmed);
                }
            }
        }

        return $allPersonnel->unique();
    }

    /**
     * Resolve employee record by NIK or name.
     */
    protected function resolveEmployee(string $identifier, ?string $station): ?Employee
    {
        $idClean = trim($identifier);

        // Try exact NIK match
        $emp = Employee::where('nik', $idClean)->first();
        if ($emp) {
            return $emp;
        }

        // Try name match
        $query = Employee::where('name', 'like', '%'.$idClean.'%');
        if ($station) {
            $query->where('station', $station);
        }

        return $query->first();
    }
}
