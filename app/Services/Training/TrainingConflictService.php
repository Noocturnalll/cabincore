<?php

namespace App\Services\Training;

use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Models\ShiftCode;
use App\Models\TrainingCourse;
use App\Models\TrainingSession;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Validates training nominations and batches against three non-overlap rules:
 * 1) Personal schedule collision (TR/SPD/ASM pending or approved, or Roster Leave/Sick/Training/SPD/ASM, or session capacity)
 * 2) Course / incompatible cohort collision
 * 3) All-Station operational quorum (prevents draining small outstations or hubs simultaneously)
 */
class TrainingConflictService
{
    /**
     * Evaluates candidate employees across [startDate .. endDate].
     *
     * @param  array<int, string>  $employeeNiks
     * @return array{
     *   ok: bool,
     *   has_hard_block: bool,
     *   has_station_block: bool,
     *   hard_blocks: array<int, array<string, mixed>>,
     *   cohort_warnings: array<int, string>,
     *   station_checks: array<int, array<string, mixed>>,
     *   capacity_error: ?string,
     *   summary_message: ?string
     * }
     */
    public function assessCandidates(
        array $employeeNiks,
        string $startDate,
        string $endDate,
        ?int $courseId = null,
        ?int $sessionId = null,
        ?int $ignoreRequestId = null
    ): array {
        $niks = array_values(array_unique(array_filter(array_map(
            static fn ($n): string => strtoupper(trim((string) $n)),
            $employeeNiks
        ))));

        $start = Carbon::parse($startDate)->toDateString();
        $end = Carbon::parse($endDate)->toDateString();
        if ($end < $start) {
            [$start, $end] = [$end, $start];
        }

        $course = $courseId ? TrainingCourse::find($courseId) : null;
        $session = $sessionId ? TrainingSession::find($sessionId) : null;

        $hardBlocks = [];
        $cohortWarnings = [];
        $stationChecks = [];
        $capacityError = null;

        if ($niks === []) {
            return [
                'ok' => true,
                'has_hard_block' => false,
                'has_station_block' => false,
                'hard_blocks' => [],
                'cohort_warnings' => [],
                'station_checks' => [],
                'capacity_error' => null,
                'summary_message' => null,
            ];
        }

        // Capacity check when targeting a specific TrainingSession
        if ($session) {
            $alreadyOccupied = RosterScheduleRequest::query()
                ->where('training_session_id', $session->id)
                ->when($ignoreRequestId, fn ($q) => $q->where('id', '!=', $ignoreRequestId))
                ->whereIn('status', [RosterScheduleRequest::STATUS_PENDING, RosterScheduleRequest::STATUS_APPROVED])
                ->whereNotIn('employee_nik', $niks)
                ->count();

            $remaining = max(0, (int) $session->capacity - $alreadyOccupied);
            if (count($niks) > $remaining) {
                $capacityError = "Insufficient capacity for batch {$session->session_code} ({$remaining} of {$session->capacity} seat(s) left, requested ".count($niks).' personnel).';
            }
        }

        // Preload Employee info for names and stations
        $empMeta = $this->resolveEmployeesMeta($niks);
        $shiftLabels = ShiftCode::pluck('label', 'code')
            ->mapWithKeys(static fn ($lbl, $code): array => [strtoupper(trim((string) $code)) => (string) $lbl])
            ->all();

        // Layer 1A: Personal overlapping RosterScheduleRequests (TR, SPD, ASM — pending or approved)
        $overlappingRequests = RosterScheduleRequest::query()
            ->whereIn(DB::raw('UPPER(employee_nik)'), $niks)
            ->when($ignoreRequestId, fn ($q) => $q->where('id', '!=', $ignoreRequestId))
            ->whereIn('status', [RosterScheduleRequest::STATUS_PENDING, RosterScheduleRequest::STATUS_APPROVED])
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->get();

        foreach ($overlappingRequests as $req) {
            $nik = strtoupper(trim((string) $req->employee_nik));
            $code = strtoupper((string) $req->target_code);
            $sameSession = $sessionId !== null && (int) $req->training_session_id === $sessionId;
            $reason = $sameSession
                ? "{$req->employee_name} ({$nik}) is already enrolled in this batch ({$req->request_no} · {$req->statusLabel()})."
                : "{$req->employee_name} ({$nik}) has an overlapping {$code} schedule \"{$req->title}\" ({$req->start_date->format('d M')}–{$req->end_date->format('d M Y')}, {$req->statusLabel()}).";

            $hardBlocks[] = [
                'nik' => $nik,
                'name' => $req->employee_name,
                'station' => $req->station,
                'layer' => 1,
                'type' => 'schedule_request',
                'reason' => $reason,
            ];
        }

        // Layer 1B: Existing Roster entries showing TR / SPD / ASM / Leave (C) / Sick (S) on same dates
        $blockingCategories = [
            RosterEntry::CATEGORY_TRAINING,
            RosterEntry::CATEGORY_SPD,
            RosterEntry::CATEGORY_ASSESSMENT,
            RosterEntry::CATEGORY_CUTI,
            RosterEntry::CATEGORY_SAKIT,
        ];

        $rosterConflicts = RosterEntry::query()
            ->whereIn(DB::raw('UPPER(employee_id)'), $niks)
            ->whereDate('work_date', '>=', $start)
            ->whereDate('work_date', '<=', $end)
            ->orderBy('work_date')
            ->get();

        // Avoid duplicating if already covered by an approved RosterScheduleRequest on that date
        $alreadyReportedNikDates = [];
        foreach ($overlappingRequests as $req) {
            if ($req->status === RosterScheduleRequest::STATUS_APPROVED) {
                foreach (CarbonPeriod::create($req->start_date, $req->end_date) as $dt) {
                    $alreadyReportedNikDates[strtoupper($req->employee_nik).'|'.$dt->toDateString()] = true;
                }
            }
        }

        $rosterConflictGrouped = [];
        foreach ($rosterConflicts as $entry) {
            $nik = strtoupper(trim((string) $entry->employee_id));
            $ds = $entry->work_date->toDateString();
            if (isset($alreadyReportedNikDates[$nik.'|'.$ds])) {
                continue;
            }
            $code = strtoupper(trim((string) $entry->shift_code));
            $cat = RosterEntry::categoryFor($entry->shift, $entry->shift_code, $shiftLabels[$code] ?? null);
            if (! in_array($cat, $blockingCategories, true)) {
                continue;
            }
            $rosterConflictGrouped[$nik][$cat][] = Carbon::parse($ds)->format('d M');
        }

        foreach ($rosterConflictGrouped as $nik => $cats) {
            $meta = $empMeta[$nik] ?? ['name' => $nik, 'station' => 'CGK'];
            $parts = [];
            foreach ($cats as $cat => $days) {
                $parts[] = "{$cat} (".implode(', ', array_slice($days, 0, 4)).')';
            }
            $hardBlocks[] = [
                'nik' => $nik,
                'name' => $meta['name'],
                'station' => $meta['station'],
                'layer' => 1,
                'type' => 'roster_entry',
                'reason' => "{$meta['name']} ({$nik}) is already recorded as ".implode(' & ', $parts).' on the Roster during this period.',
            ];
        }

        // Layer 2: Overlapping incompatible training courses
        if ($course && is_array($course->incompatible_course_codes) && ! empty($course->incompatible_course_codes)) {
            $incompatIds = TrainingCourse::whereIn('code', $course->incompatible_course_codes)->pluck('name', 'id');
            if ($incompatIds->isNotEmpty()) {
                $overlappingSessions = TrainingSession::query()
                    ->whereIn('training_course_id', $incompatIds->keys()->all())
                    ->whereIn('status', TrainingSession::BOOKABLE_STATUSES)
                    ->whereDate('start_date', '<=', $end)
                    ->whereDate('end_date', '>=', $start)
                    ->get();

                foreach ($overlappingSessions as $os) {
                    $cohortWarnings[] = "Cohort warning: {$os->session_code} ({$os->title}, {$os->start_date->format('d M')}–{$os->end_date->format('d M Y')}) overlaps with the anti-conflict rule for {$course->name}.";
                }
            }
        }

        // Layer 3: Station Operational Quorum across all affected stations
        $nomineesByStation = [];
        foreach ($niks as $nik) {
            $sta = $empMeta[$nik]['station'] ?? 'CGK';
            $nomineesByStation[$sta][] = $nik;
        }

        $stationList = array_keys($nomineesByStation);
        $headcounts = $this->stationHeadcounts($stationList);

        // Preload existing TR requests (pending/approved) + approved SPD/ASM requests in those stations
        $stationReqs = RosterScheduleRequest::query()
            ->whereIn(DB::raw('UPPER(station)'), $stationList)
            ->when($ignoreRequestId, fn ($q) => $q->where('id', '!=', $ignoreRequestId))
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->where(function ($q): void {
                $q->where(function ($tr): void {
                    $tr->where('module_type', RosterScheduleRequest::MODULE_TRAINING)
                        ->whereIn('status', [RosterScheduleRequest::STATUS_PENDING, RosterScheduleRequest::STATUS_APPROVED]);
                })->orWhere(function ($other): void {
                    $other->whereIn('module_type', [RosterScheduleRequest::MODULE_SPD, RosterScheduleRequest::MODULE_ASSESSMENT])
                        ->where('status', RosterScheduleRequest::STATUS_APPROVED);
                });
            })
            ->get(['employee_nik', 'station', 'module_type', 'start_date', 'end_date']);

        $stationRosterOff = RosterEntry::query()
            ->whereIn(DB::raw('UPPER(station)'), $stationList)
            ->whereDate('work_date', '>=', $start)
            ->whereDate('work_date', '<=', $end)
            ->whereNull('shift')
            ->get(['employee_id', 'station', 'work_date', 'shift_code', 'shift']);

        $dates = [];
        foreach (CarbonPeriod::create($start, $end) as $dt) {
            $dates[] = $dt->toDateString();
        }

        $hasStationBlock = false;
        foreach ($nomineesByStation as $sta => $staNominees) {
            $headcount = max(count($staNominees), $headcounts[$sta] ?? 0);
            $cap = $this->stationDailyCap($headcount, $course);

            foreach ($dates as $ds) {
                $occupiedNiks = [];

                foreach ($stationReqs as $sr) {
                    if (strtoupper(trim((string) $sr->station)) !== $sta) {
                        continue;
                    }
                    if ($ds >= $sr->start_date->toDateString() && $ds <= $sr->end_date->toDateString()) {
                        $occupiedNiks[strtoupper(trim((string) $sr->employee_nik))] = true;
                    }
                }

                foreach ($stationRosterOff as $re) {
                    if (strtoupper(trim((string) $re->station)) !== $sta || $re->work_date->toDateString() !== $ds) {
                        continue;
                    }
                    $code = strtoupper(trim((string) $re->shift_code));
                    $cat = RosterEntry::categoryFor($re->shift, $re->shift_code, $shiftLabels[$code] ?? null);
                    if (in_array($cat, $blockingCategories, true)) {
                        $occupiedNiks[strtoupper(trim((string) $re->employee_id))] = true;
                    }
                }

                $alreadyAway = count($occupiedNiks);
                $addedDistinct = 0;
                foreach ($staNominees as $n) {
                    if (! isset($occupiedNiks[$n])) {
                        $addedDistinct++;
                    }
                }
                $projectedAway = $alreadyAway + $addedDistinct;
                $exceeded = $addedDistinct > 0 && $projectedAway > $cap;

                if ($exceeded) {
                    $hasStationBlock = true;
                }

                if ($exceeded || $alreadyAway > 0) {
                    $stationChecks[] = [
                        'station' => $sta,
                        'date' => $ds,
                        'date_label' => Carbon::parse($ds)->format('d M Y'),
                        'headcount' => $headcount,
                        'cap' => $cap,
                        'already_away' => $alreadyAway,
                        'adding' => $addedDistinct,
                        'projected_away' => $projectedAway,
                        'exceeded' => $exceeded,
                    ];
                }
            }
        }

        $hasHardBlock = $hardBlocks !== [] || $capacityError !== null;
        $ok = ! $hasHardBlock && ! $hasStationBlock;

        $messages = [];
        if ($capacityError !== null) {
            $messages[] = $capacityError;
        }
        if ($hardBlocks !== []) {
            $messages[] = $hardBlocks[0]['reason'];
            if (count($hardBlocks) > 1) {
                $messages[] = '+ '.(count($hardBlocks) - 1).' other personal schedule conflict(s).';
            }
        }
        if ($hasStationBlock) {
            $firstFail = collect($stationChecks)->firstWhere('exceeded', true);
            if ($firstFail) {
                $messages[] = "Station {$firstFail['station']} operational quorum exceeded on {$firstFail['date_label']}: {$firstFail['projected_away']} of {$firstFail['headcount']} personnel away (safe cap: max {$firstFail['cap']}/day).";
            }
        }

        return [
            'ok' => $ok,
            'has_hard_block' => $hasHardBlock,
            'has_station_block' => $hasStationBlock,
            'hard_blocks' => $hardBlocks,
            'cohort_warnings' => $cohortWarnings,
            'station_checks' => $stationChecks,
            'capacity_error' => $capacityError,
            'summary_message' => $messages !== [] ? implode(' ', $messages) : null,
        ];
    }

    /**
     * Operational absence cap per station per day.
     */
    public function stationDailyCap(int $headcount, ?TrainingCourse $course = null): int
    {
        $configuredMax = max(1, (int) ($course?->max_concurrent_per_station ?? 2));
        $minActivePct = min(95, max(50, (int) ($course?->min_station_active_pct ?? 75)));

        if ($headcount <= 5) {
            return 1;
        }

        if ($headcount <= 20) {
            return min(2, $configuredMax);
        }

        $pctCap = (int) floor($headcount * (100 - $minActivePct) / 100);

        return max($configuredMax, $pctCap, 1);
    }

    /**
     * Proposes up to $limit nearest conflict-free date ranges across [searchFrom .. +horizonDays]
     * using preloaded batch data so even large cohorts evaluate in milliseconds.
     *
     * @param  array<int, string>  $employeeNiks
     * @return array<int, array{start_date: string, end_date: string, label: string, duration_days: int}>
     */
    public function suggestConflictFreeWindows(
        array $employeeNiks,
        int $durationDays = 2,
        ?int $courseId = null,
        ?Carbon $searchFrom = null,
        int $horizonDays = 90,
        int $limit = 3
    ): array {
        $niks = array_values(array_unique(array_filter(array_map(
            static fn ($n): string => strtoupper(trim((string) $n)),
            $employeeNiks
        ))));

        $durationDays = max(1, min(14, $durationDays));
        $from = ($searchFrom ?? today()->addDay())->copy()->startOfDay();
        if ($from->lt(today())) {
            $from = today()->copy();
        }
        $to = $from->copy()->addDays($horizonDays + $durationDays);
        $fromStr = $from->toDateString();
        $toStr = $to->toDateString();

        $course = $courseId ? TrainingCourse::find($courseId) : null;
        $empMeta = $this->resolveEmployeesMeta($niks);
        $nomineesByStation = [];
        foreach ($niks as $nik) {
            $sta = $empMeta[$nik]['station'] ?? 'CGK';
            $nomineesByStation[$sta][] = $nik;
        }
        $stations = array_keys($nomineesByStation);
        $headcounts = $this->stationHeadcounts($stations);

        // Preload personal requests, station requests, and roster blocks across the entire horizon
        $personalBusy = [];
        $stationBusy = [];

        if ($niks !== []) {
            RosterScheduleRequest::query()
                ->whereIn(DB::raw('UPPER(employee_nik)'), $niks)
                ->whereIn('status', [RosterScheduleRequest::STATUS_PENDING, RosterScheduleRequest::STATUS_APPROVED])
                ->whereDate('start_date', '<=', $toStr)
                ->whereDate('end_date', '>=', $fromStr)
                ->get(['employee_nik', 'start_date', 'end_date'])
                ->each(function (RosterScheduleRequest $r) use (&$personalBusy): void {
                    $nik = strtoupper(trim((string) $r->employee_nik));
                    foreach (CarbonPeriod::create($r->start_date, $r->end_date) as $d) {
                        $personalBusy[$nik][$d->toDateString()] = true;
                    }
                });
        }

        $shiftLabels = ShiftCode::pluck('label', 'code')
            ->mapWithKeys(static fn ($lbl, $code): array => [strtoupper(trim((string) $code)) => (string) $lbl])
            ->all();

        $blockingCategories = [
            RosterEntry::CATEGORY_TRAINING,
            RosterEntry::CATEGORY_SPD,
            RosterEntry::CATEGORY_ASSESSMENT,
            RosterEntry::CATEGORY_CUTI,
            RosterEntry::CATEGORY_SAKIT,
        ];

        if ($stations !== []) {
            RosterScheduleRequest::query()
                ->whereIn(DB::raw('UPPER(station)'), $stations)
                ->whereDate('start_date', '<=', $toStr)
                ->whereDate('end_date', '>=', $fromStr)
                ->where(function ($q): void {
                    $q->where(function ($tr): void {
                        $tr->where('module_type', RosterScheduleRequest::MODULE_TRAINING)
                            ->whereIn('status', [RosterScheduleRequest::STATUS_PENDING, RosterScheduleRequest::STATUS_APPROVED]);
                    })->orWhere(function ($other): void {
                        $other->whereIn('module_type', [RosterScheduleRequest::MODULE_SPD, RosterScheduleRequest::MODULE_ASSESSMENT])
                            ->where('status', RosterScheduleRequest::STATUS_APPROVED);
                    });
                })
                ->get(['employee_nik', 'station', 'start_date', 'end_date'])
                ->each(function (RosterScheduleRequest $r) use (&$stationBusy): void {
                    $sta = strtoupper(trim((string) $r->station));
                    $nik = strtoupper(trim((string) $r->employee_nik));
                    foreach (CarbonPeriod::create($r->start_date, $r->end_date) as $d) {
                        $stationBusy[$sta][$d->toDateString()][$nik] = true;
                    }
                });

            RosterEntry::query()
                ->whereIn(DB::raw('UPPER(station)'), $stations)
                ->whereDate('work_date', '>=', $fromStr)
                ->whereDate('work_date', '<=', $toStr)
                ->whereNull('shift')
                ->get(['employee_id', 'station', 'work_date', 'shift_code', 'shift'])
                ->each(function (RosterEntry $re) use (&$personalBusy, &$stationBusy, $niks, $shiftLabels, $blockingCategories): void {
                    $code = strtoupper(trim((string) $re->shift_code));
                    $cat = RosterEntry::categoryFor($re->shift, $re->shift_code, $shiftLabels[$code] ?? null);
                    if (! in_array($cat, $blockingCategories, true)) {
                        return;
                    }
                    $ds = $re->work_date->toDateString();
                    $nik = strtoupper(trim((string) $re->employee_id));
                    $sta = strtoupper(trim((string) $re->station));
                    $stationBusy[$sta][$ds][$nik] = true;
                    if (in_array($nik, $niks, true)) {
                        $personalBusy[$nik][$ds] = true;
                    }
                });
        }

        $suggestions = [];
        for ($offset = 0; $offset <= $horizonDays; $offset++) {
            $candStart = $from->copy()->addDays($offset);
            // Skip Sunday starts for cleaner training batch proposals when possible
            if ($candStart->isSunday()) {
                continue;
            }
            $candEnd = $candStart->copy()->addDays($durationDays - 1);

            $clean = true;
            foreach (CarbonPeriod::create($candStart, $candEnd) as $d) {
                $ds = $d->toDateString();

                foreach ($niks as $nik) {
                    if (isset($personalBusy[$nik][$ds])) {
                        $clean = false;
                        break 2;
                    }
                }

                foreach ($nomineesByStation as $sta => $staNominees) {
                    $headcount = max(count($staNominees), $headcounts[$sta] ?? 0);
                    $cap = $this->stationDailyCap($headcount, $course);
                    $existing = $stationBusy[$sta][$ds] ?? [];
                    $away = count($existing);
                    foreach ($staNominees as $n) {
                        if (! isset($existing[$n])) {
                            $away++;
                        }
                    }
                    if ($away > $cap) {
                        $clean = false;
                        break 2;
                    }
                }
            }

            if ($clean) {
                $suggestions[] = [
                    'start_date' => $candStart->toDateString(),
                    'end_date' => $candEnd->toDateString(),
                    'label' => $durationDays === 1
                        ? $candStart->format('d M Y')
                        : $candStart->format('d M').' – '.$candEnd->format('d M Y'),
                    'duration_days' => $durationDays,
                ];
                if (count($suggestions) >= $limit) {
                    break;
                }
                // Advance past this proposed window so suggestions aren't redundant adjacent days
                $offset += $durationDays;
            }
        }

        return $suggestions;
    }

    /**
     * Resolves display name and primary station for NIKs across Employee, RosterEntry, and EmployeeTraining.
     *
     * @param  array<int, string>  $niks
     * @return array<string, array{name: string, station: string}>
     */
    private function resolveEmployeesMeta(array $niks): array
    {
        if ($niks === []) {
            return [];
        }

        $out = [];

        Employee::query()
            ->whereIn(DB::raw('UPPER(nik)'), $niks)
            ->get(['nik', 'name', 'station'])
            ->each(function (Employee $e) use (&$out): void {
                $n = strtoupper(trim((string) $e->nik));
                $out[$n] = [
                    'name' => $e->name ?: $n,
                    'station' => strtoupper(trim((string) ($e->station ?: 'CGK'))),
                ];
            });

        $missing = array_values(array_diff($niks, array_keys($out)));
        if ($missing !== []) {
            EmployeeTraining::query()
                ->whereIn(DB::raw('UPPER(employee_nik)'), $missing)
                ->select(['employee_nik', DB::raw('MAX(employee_name) as employee_name'), DB::raw('MAX(station) as station')])
                ->groupBy('employee_nik')
                ->get()
                ->each(function (object $r) use (&$out): void {
                    $n = strtoupper(trim((string) $r->employee_nik));
                    $out[$n] = [
                        'name' => $r->employee_name ?: $n,
                        'station' => strtoupper(trim((string) ($r->station ?: 'CGK'))),
                    ];
                });
        }

        $stillMissing = array_values(array_diff($niks, array_keys($out)));
        if ($stillMissing !== []) {
            RosterEntry::query()
                ->whereIn(DB::raw('UPPER(employee_id)'), $stillMissing)
                ->orderByDesc('work_date')
                ->get(['employee_id', 'employee_name', 'station'])
                ->each(function (RosterEntry $re) use (&$out): void {
                    $n = strtoupper(trim((string) $re->employee_id));
                    if (! isset($out[$n])) {
                        $out[$n] = [
                            'name' => $re->employee_name ?: $n,
                            'station' => strtoupper(trim((string) ($re->station ?: 'CGK'))),
                        ];
                    }
                });
        }

        return $out;
    }

    /**
     * Computes active headcount per station from Employees, falling back to EmployeeTraining or RosterEntry.
     *
     * @param  array<int, string>  $stations
     * @return array<string, int>
     */
    public function stationHeadcounts(array $stations): array
    {
        if ($stations === []) {
            return [];
        }

        $empCounts = Employee::query()
            ->whereNull('resign_date')
            ->where(function ($q): void {
                $q->whereNull('status')->orWhereRaw("LOWER(status) != 'resign'");
            })
            ->whereIn(DB::raw('UPPER(station)'), $stations)
            ->selectRaw('UPPER(station) as sta, COUNT(*) as cnt')
            ->groupBy('sta')
            ->pluck('cnt', 'sta')
            ->all();

        $trainCounts = EmployeeTraining::query()
            ->whereIn(DB::raw('UPPER(station)'), $stations)
            ->selectRaw('UPPER(station) as sta, COUNT(DISTINCT employee_nik) as cnt')
            ->groupBy('sta')
            ->pluck('cnt', 'sta')
            ->all();

        $rosterCounts = RosterEntry::query()
            ->whereIn(DB::raw('UPPER(station)'), $stations)
            ->selectRaw('UPPER(station) as sta, COUNT(DISTINCT employee_id) as cnt')
            ->groupBy('sta')
            ->pluck('cnt', 'sta')
            ->all();

        $out = [];
        foreach ($stations as $sta) {
            $out[$sta] = max(
                (int) ($empCounts[$sta] ?? 0),
                (int) ($trainCounts[$sta] ?? 0),
                (int) ($rosterCounts[$sta] ?? 0)
            );
        }

        return $out;
    }
}
