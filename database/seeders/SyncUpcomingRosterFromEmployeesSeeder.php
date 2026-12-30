<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\RosterEntry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aligns upcoming roster entries (>= 2026-12-30) with authoritative Employee DB records:
 * - Fixes pasted wrong-NIK collisions when roster name + station unambiguously match another Employee DB record.
 * - Deletes upcoming entries for employees separated (Resign/Nonaktif) on or before work_date.
 * - Syncs employee_id, employee_name, station, team, position, and AIEC CGK AOC from employees
 *   while honoring the UNIQUE(work_date, station, employee_id) constraint.
 *
 * Strictly idempotent.
 */
class SyncUpcomingRosterFromEmployeesSeeder extends Seeder
{
    public const EFFECTIVE_DATE = '2026-12-30';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! Schema::hasTable('employees') || ! Schema::hasTable('roster_entries')) {
            return;
        }

        $hasAocColumn = Schema::hasColumn('roster_entries', 'aoc');
        $allEmployees = Employee::with(['division:id,name', 'position:id,name'])
            ->get(['id', 'nik', 'name', 'station', 'aoc', 'division_id', 'position_id', 'job_title', 'status', 'resign_date']);

        if ($allEmployees->isEmpty()) {
            return;
        }

        $employeesByNik = $allEmployees->keyBy(static fn (Employee $e): string => strtoupper(trim((string) $e->nik)));
        /** @var array<string, array<int, Employee>> $employeesByName */
        $employeesByName = [];
        foreach ($allEmployees as $emp) {
            $norm = self::normalizeName((string) $emp->name);
            if ($norm !== '') {
                $employeesByName[$norm][] = $emp;
            }
        }

        $entries = RosterEntry::query()
            ->whereDate('work_date', '>=', self::EFFECTIVE_DATE)
            ->orderBy('id')
            ->get();

        $now = now();

        DB::transaction(function () use ($entries, $employeesByNik, $employeesByName, $hasAocColumn, $now): void {
            foreach ($entries as $entry) {
                $nikKey = strtoupper(trim((string) $entry->employee_id));
                $entrySta = strtoupper(trim((string) $entry->station));
                $entryNormName = self::normalizeName((string) $entry->employee_name);

                /** @var Employee|null $employee */
                $employee = $employeesByNik->get($nikKey);

                if ($entryNormName !== '' && isset($employeesByName[$entryNormName])) {
                    $nameMatches = $employeesByName[$entryNormName];
                    $stationMatched = null;
                    foreach ($nameMatches as $cand) {
                        if (strtoupper(trim((string) ($cand->station ?? ''))) === $entrySta) {
                            $stationMatched = $cand;
                            break;
                        }
                    }

                    if ($employee === null) {
                        $employee = $stationMatched ?? (count($nameMatches) === 1 ? $nameMatches[0] : null);
                    } elseif (
                        $stationMatched !== null
                        && $stationMatched->id !== $employee->id
                        && self::normalizeName((string) $employee->name) !== $entryNormName
                        && strtoupper(trim((string) ($employee->station ?? ''))) !== $entrySta
                    ) {
                        $employee = $stationMatched;
                    }
                }

                if ($employee === null) {
                    continue;
                }

                $workDate = $entry->work_date->toDateString();
                if ($employee->isSeparatedOn($workDate)) {
                    $entry->delete();

                    continue;
                }

                $canonicalNik = trim((string) $employee->nik);
                $canonicalName = trim((string) $employee->name);
                $canonicalStation = strtoupper(trim((string) ($employee->station ?: $entry->station)));
                $canonicalTeam = $employee->canonicalTeam();
                $canonicalPos = trim((string) ($employee->position?->name ?: ($employee->job_title ?: '')));

                $updates = [];
                $targetNik = $canonicalNik !== '' ? $canonicalNik : (string) $entry->employee_id;
                $targetSta = $canonicalStation !== '' ? $canonicalStation : $entrySta;

                $keyChanged = strtoupper(trim((string) $entry->employee_id)) !== strtoupper($targetNik)
                    || $entrySta !== $targetSta;

                if ($keyChanged) {
                    $conflict = DB::table('roster_entries')
                        ->where('id', '!=', $entry->id)
                        ->whereDate('work_date', $workDate)
                        ->whereRaw('UPPER(TRIM(station)) = ?', [$targetSta])
                        ->whereRaw('UPPER(TRIM(employee_id)) = ?', [strtoupper($targetNik)])
                        ->exists();

                    if (! $conflict) {
                        if (strtoupper(trim((string) $entry->employee_id)) !== strtoupper($targetNik)) {
                            $updates['employee_id'] = $targetNik;
                        }
                        if ($entrySta !== $targetSta) {
                            $updates['station'] = $targetSta;
                        }
                    } else {
                        $targetSta = $entrySta;
                    }
                }

                if ($canonicalName !== '' && (string) $entry->employee_name !== $canonicalName) {
                    $updates['employee_name'] = $canonicalName;
                }
                if ($canonicalTeam !== null && strtoupper(trim((string) ($entry->team ?? ''))) !== $canonicalTeam) {
                    $updates['team'] = $canonicalTeam;
                }
                if ($canonicalPos !== '' && trim((string) ($entry->position ?? '')) !== $canonicalPos) {
                    $updates['position'] = $canonicalPos;
                }
                if ($hasAocColumn) {
                    $effectiveAoc = Employee::normalizeAiecCgkAoc($employee->aoc, $targetSta, $employee->division?->name);
                    if ($entry->aoc !== $effectiveAoc) {
                        $updates['aoc'] = $effectiveAoc;
                    }
                }

                if ($updates !== []) {
                    $updates['updated_at'] = $now;
                    DB::table('roster_entries')
                        ->where('id', $entry->id)
                        ->update($updates);
                }
            }
        });
    }

    private static function normalizeName(string $name): string
    {
        $upper = str_replace(["'", '`', '’'], '', strtoupper($name));
        $clean = preg_replace('/[^A-Z0-9]+/', ' ', $upper) ?? '';

        return trim($clean);
    }
}
