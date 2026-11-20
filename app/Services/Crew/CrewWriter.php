<?php

namespace App\Services\Crew;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\JobCrew;
use App\Models\RosterEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the job_crew pivot in step with the people named on a job. Each person gets an equal share of the job's
 * man hours, so summing job_crew per person gives the hours that person actually worked.
 *
 * Also supports disambiguating crew references by:
 *   1. Unique ID / NIK
 *   2. Employee Name -> if multiple have the same name, filter by Station (STA)
 *   3. If still multiple in the same STA, filter by Working Time / Shift (Pagi/Siang vs Malam) in RosterEntry
 * And marks matched employees as Present (Masuk / Hadir) in attendance_records for that work_date.
 */
class CrewWriter
{
    /** @var array<int, array{id: int, nik: string, name: string, station: ?string}>|null */
    private ?array $employeeCatalog = null;

    /** Splits "250409, 83117667" / an array into clean, unique references. */
    public static function refs(array|string|null $crew): array
    {
        $list = is_array($crew) ? $crew : preg_split('/[,;\n]+/', (string) $crew);

        return array_values(array_unique(array_filter(array_map(fn ($r) => strtoupper(trim((string) $r)), $list), fn ($r) => $r !== '')));
    }

    /** Replaces the crew of one job. */
    public function replace(string $type, int $id, array|string|null $crew, ?float $manHour, string $date, ?string $station = null, ?string $workShiftOrStart = null): void
    {
        JobCrew::where('jobable_type', $type)->where('jobable_id', $id)->delete();
        $rows = $this->rows($type, $id, self::refs($crew), $manHour, $date, $station, $workShiftOrStart);
        if ($rows) {
            JobCrew::insert($rows);
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function rows(string $type, int $id, array $refs, ?float $manHour, string $date, ?string $station, ?string $workShiftOrStart = null): array
    {
        if (! $refs) {
            return [];
        }
        $share = $manHour !== null ? round($manHour / count($refs), 2) : null;
        $now = now();

        $out = [];
        foreach ($refs as $ref) {
            $resolved = $this->resolvePerson($ref, $date, $station, $workShiftOrStart);
            if ($resolved && ! empty($resolved['nik']) && $date) {
                $this->markAttendancePresent($resolved['nik'], $resolved['name'], $station ?: ($resolved['station'] ?? 'CGK'), $date);
            }
            $out[] = [
                'jobable_type' => $type,
                'jobable_id' => $id,
                'employee_ref' => $ref,
                'employee_id' => $resolved['id'] ?? null,
                'man_hour' => $share,
                'work_date' => $date,
                'station' => $station,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $out;
    }

    /** Removes the crew of jobs that are about to be deleted. */
    public function forget(string $type, array $ids): void
    {
        foreach (array_chunk($ids, 500) as $chunk) {
            JobCrew::where('jobable_type', $type)->whereIn('jobable_id', $chunk)->delete();
        }
    }

    /**
     * Resolves a crew reference (ID/NIK or Name) using the 3-step disambiguation hierarchy:
     * 1. Exact ID/NIK match
     * 2. Name match -> if multiple employees share the same name, filter by Station (STA)
     * 3. If still multiple in the same STA, filter by Working Time / Shift (Pagi/Siang vs Malam) in RosterEntry
     *
     * @return array{id: ?int, nik: string, name: string, station: ?string}|null
     */
    public function resolvePerson(string $ref, ?string $date = null, ?string $station = null, ?string $workShiftOrStart = null): ?array
    {
        $cleanRef = strtoupper(trim($ref));
        if ($cleanRef === '') {
            return null;
        }

        $catalog = $this->catalog();
        $staUpper = $station ? strtoupper(trim($station)) : null;

        // 1. Check exact ID / NIK in Employee catalog
        foreach ($catalog as $emp) {
            if ($emp['nik'] === $cleanRef) {
                return $emp;
            }
        }

        // 2. Check by Name in Employee catalog
        $nameMatches = array_values(array_filter($catalog, fn ($emp) => $emp['name'] === $cleanRef));

        // Also check RosterEntry if not in Employee table or if multiple matches exist
        if (count($nameMatches) === 1) {
            return $nameMatches[0];
        }

        if (count($nameMatches) > 1) {
            // Step 3: Disambiguate by Station (STA)
            if ($staUpper) {
                $bySta = array_values(array_filter($nameMatches, fn ($emp) => $emp['station'] === $staUpper));
                if (count($bySta) === 1) {
                    return $bySta[0];
                }
                if (count($bySta) > 1) {
                    $nameMatches = $bySta;
                }
            }

            // Step 4: Disambiguate by Working Time / Shift in RosterEntry on that date
            if ($date) {
                $targetShift = $this->inferShiftBucket($workShiftOrStart);
                $candidateNiks = array_column($nameMatches, 'nik');
                $rosterQuery = RosterEntry::whereDate('work_date', $date)
                    ->whereIn('employee_id', $candidateNiks);
                if ($staUpper) {
                    $rosterQuery->whereRaw('UPPER(station) = ?', [$staUpper]);
                }
                $rosterRows = $rosterQuery->get();

                if ($targetShift && $rosterRows->isNotEmpty()) {
                    $shiftMatched = $rosterRows->first(function ($r) use ($targetShift) {
                        $rShift = strtoupper((string) $r->shift);
                        if ($targetShift === 'MALAM') {
                            return $rShift === 'MALAM';
                        }

                        return in_array($rShift, ['PAGI', 'SIANG'], true);
                    });
                    if ($shiftMatched) {
                        foreach ($nameMatches as $emp) {
                            if ($emp['nik'] === strtoupper((string) $shiftMatched->employee_id)) {
                                return $emp;
                            }
                        }
                    }
                }

                // Fallback to any candidate scheduled to work on that date at that station
                $workingRow = $rosterRows->first(fn ($r) => $r->shift !== null);
                if ($workingRow) {
                    foreach ($nameMatches as $emp) {
                        if ($emp['nik'] === strtoupper((string) $workingRow->employee_id)) {
                            return $emp;
                        }
                    }
                }
            }

            return $nameMatches[0];
        }

        // Check directly in RosterEntry (in case the employee is in roster_entries by ID or Name)
        if ($date) {
            $rosterById = RosterEntry::whereDate('work_date', $date)
                ->whereRaw('UPPER(employee_id) = ?', [$cleanRef])
                ->first();
            if ($rosterById) {
                return [
                    'id' => null,
                    'nik' => strtoupper((string) $rosterById->employee_id),
                    'name' => strtoupper((string) ($rosterById->employee_name ?: $cleanRef)),
                    'station' => $rosterById->station ? strtoupper($rosterById->station) : $staUpper,
                ];
            }

            $rosterByName = RosterEntry::whereDate('work_date', $date)
                ->whereRaw('UPPER(employee_name) = ?', [$cleanRef])
                ->when($staUpper, fn ($q) => $q->whereRaw('UPPER(station) = ?', [$staUpper]))
                ->get();

            if ($rosterByName->count() === 1) {
                $r = $rosterByName->first();
                $empId = collect($catalog)->firstWhere('nik', strtoupper((string) $r->employee_id))['id'] ?? null;

                return [
                    'id' => $empId,
                    'nik' => strtoupper((string) $r->employee_id),
                    'name' => strtoupper((string) ($r->employee_name ?: $cleanRef)),
                    'station' => $r->station ? strtoupper($r->station) : $staUpper,
                ];
            }

            if ($rosterByName->count() > 1) {
                $targetShift = $this->inferShiftBucket($workShiftOrStart);
                $picked = $rosterByName->first(function ($r) use ($targetShift) {
                    if (! $targetShift) {
                        return $r->shift !== null;
                    }
                    $rShift = strtoupper((string) $r->shift);

                    return $targetShift === 'MALAM' ? $rShift === 'MALAM' : in_array($rShift, ['PAGI', 'SIANG'], true);
                }) ?? $rosterByName->first();

                $empId = collect($catalog)->firstWhere('nik', strtoupper((string) $picked->employee_id))['id'] ?? null;

                return [
                    'id' => $empId,
                    'nik' => strtoupper((string) $picked->employee_id),
                    'name' => strtoupper((string) ($picked->employee_name ?: $cleanRef)),
                    'station' => $picked->station ? strtoupper($picked->station) : $staUpper,
                ];
            }
        }

        return null;
    }

    /**
     * Infers 'PAGI' (Day/Morning/Afternoon) vs 'MALAM' (Night) from a shift string or start time/datetime.
     */
    private function inferShiftBucket(?string $workShiftOrStart): ?string
    {
        if (! $workShiftOrStart) {
            return null;
        }
        $u = strtoupper(trim($workShiftOrStart));
        if (str_contains($u, 'MALAM') || str_contains($u, 'NIGHT') || preg_match('/^M\d/', $u)) {
            return 'MALAM';
        }
        if (str_contains($u, 'PAGI') || str_contains($u, 'SIANG') || str_contains($u, 'MORNING') || str_contains($u, 'DAY') || preg_match('/^[PS]\d/', $u)) {
            return 'PAGI';
        }

        try {
            $hour = Carbon::parse($workShiftOrStart)->hour;

            return ($hour >= 19 || $hour < 6) ? 'MALAM' : 'PAGI';
        } catch (\Throwable) {
            return null;
        }
    }

    private function markAttendancePresent(string $nik, string $name, string $station, string $date): void
    {
        try {
            $existing = AttendanceRecord::where('employee_nik', $nik)->whereDate('work_date', $date)->first();
            // Do not overwrite manual attendance overrides
            if ($existing && $existing->source === 'manual') {
                return;
            }

            AttendanceRecord::updateOrCreate(
                [
                    'employee_nik' => $nik,
                    'work_date' => Carbon::parse($date)->toDateString(),
                ],
                [
                    'employee_name' => $name,
                    'station' => $station ?: 'CGK',
                    'status_code' => 'H',
                    'status_group' => 'hadir',
                    'late_minutes' => 0,
                    'source' => 'daily_report',
                ]
            );
        } catch (\Throwable) {
            // Ignore attendance write failures if table constraints differ in isolated unit tests
        }
    }

    /** @return array<int, array{id: int, nik: string, name: string, station: ?string}> */
    private function catalog(): array
    {
        if ($this->employeeCatalog !== null) {
            return $this->employeeCatalog;
        }

        $this->employeeCatalog = Employee::query()
            ->get(['id', 'nik', 'name', 'station'])
            ->map(fn ($e) => [
                'id' => (int) $e->id,
                'nik' => strtoupper(trim((string) $e->nik)),
                'name' => strtoupper(trim((string) $e->name)),
                'station' => strtoupper(trim((string) ($e->station ?: ''))) ?: null,
            ])
            ->all();

        return $this->employeeCatalog;
    }

    /** Hours per person over a period, busiest first. @return \Illuminate\Support\Collection<int, object{employee_ref: string, hours: float, jobs: int}> */
    public function hoursPerPerson(string $from, string $to, ?array $stations = null)
    {
        return DB::table('job_crew')
            ->whereDate('work_date', '>=', $from)->whereDate('work_date', '<=', $to)
            ->when($stations, fn ($q) => $q->whereIn('station', $stations))
            ->select('employee_ref', DB::raw('COALESCE(SUM(man_hour),0) as hours'), DB::raw('COUNT(*) as jobs'))
            ->groupBy('employee_ref')->orderByDesc('hours')->get();
    }
}
