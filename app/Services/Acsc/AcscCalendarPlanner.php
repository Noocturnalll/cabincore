<?php

namespace App\Services\Acsc;

use App\Models\AcscCalendarOverride;
use App\Models\AcscInspection;
use App\Models\Aircraft;
use Carbon\Carbon;

class AcscCalendarPlanner
{
    public function __construct(
        protected AcscFleetService $fleetService,
        protected AcscSummaryService $summaryService
    ) {}

    /**
     * Build the calendar plan for a given month and year.
     *
     * @return array{quarter: int, summary: array{target: int, done: int, pending: int}, days: array<int, array>, overrideCount: int}
     */
    public function getCalendarPlan(int $year, int $month): array
    {
        $quarter = (int) ceil($month / 3);
        $qRange = $this->summaryService->getQuarterRange($year, $quarter);
        $qStart = Carbon::parse($qRange['from'])->startOfDay();
        $qEnd = Carbon::parse($qRange['to'])->startOfDay();
        $totalDays = $qStart->diffInDays($qEnd) + 1;

        // Active fleet only, sorted by reg
        $fleetByAoc = $this->fleetService->getActiveFleetByAoc();
        $allFleet = [];
        foreach (AcscFleetService::AOC_LIST as $aoc) {
            foreach ($fleetByAoc[$aoc] ?? [] as $a) {
                $allFleet[] = $a;
            }
        }
        usort($allFleet, fn ($a, $b) => strcmp($a['reg'], $b['reg']));

        $n = count($allFleet);
        $plannedDay = [];
        foreach ($allFleet as $i => $a) {
            $plannedDay[$a['reg']] = $n > 0 ? (int) floor($i * $totalDays / $n) : 0;
        }

        // Inspections within the quarter
        $inspections = AcscInspection::query()
            ->whereBetween('date', [$qRange['from'], $qRange['to']])
            ->get(['ac_reg', 'date']);

        $doneDate = [];
        foreach ($inspections as $insp) {
            $d = $insp->date->toDateString();
            if (! isset($doneDate[$insp->ac_reg]) || $d < $doneDate[$insp->ac_reg]) {
                $doneDate[$insp->ac_reg] = $d;
            }
        }

        $dayIndexOf = function (string $dateStr) use ($qStart): int {
            return (int) $qStart->diffInDays(Carbon::parse($dateStr)->startOfDay(), false);
        };

        $finalDay = $plannedDay;

        // Early-done swap
        $earlyDone = [];
        foreach ($doneDate as $reg => $dStr) {
            if (isset($plannedDay[$reg]) && $dayIndexOf($dStr) < $plannedDay[$reg]) {
                $earlyDone[$reg] = $dStr;
            }
        }
        asort($earlyDone);

        foreach ($earlyDone as $reg => $dStr) {
            $targetDay = $dayIndexOf($dStr);
            if ($targetDay < 0 || $targetDay >= $totalDays) {
                continue;
            }
            $victim = null;
            foreach ($finalDay as $r => $dIdx) {
                if ($r !== $reg && $dIdx === $targetDay && ! isset($doneDate[$r])) {
                    $victim = $r;
                    break;
                }
            }
            if ($victim) {
                $finalDay[$victim] = $finalDay[$reg];
            }
            $finalDay[$reg] = $targetDay;
        }

        // Manual overrides from database
        $overrides = AcscCalendarOverride::query()
            ->where('year', $year)
            ->where('quarter', $quarter)
            ->get(['reg', 'date']);

        $overrideMap = [];
        foreach ($overrides as $o) {
            $dStr = $o->date->toDateString();
            $overrideMap[$o->reg] = $dStr;
            $di = $dayIndexOf($dStr);
            if ($di >= 0 && $di < $totalDays) {
                $finalDay[$o->reg] = $di;
            }
        }

        // Build dayMap
        $dayMap = array_fill(0, $totalDays, []);
        $acByReg = [];
        foreach ($allFleet as $a) {
            $acByReg[$a['reg']] = $a;
        }

        $missingRegs = [];
        foreach ($finalDay as $reg => $dIdx) {
            if (isset($dayMap[$dIdx]) && ! isset($acByReg[$reg])) {
                $missingRegs[] = $reg;
            }
        }
        $missingAircraftMap = $missingRegs !== []
            ? Aircraft::query()->whereIn('registration', array_values(array_unique($missingRegs)))->get()->keyBy('registration')
            : collect();

        foreach ($finalDay as $reg => $dIdx) {
            if (isset($dayMap[$dIdx])) {
                $acInfo = $acByReg[$reg] ?? null;
                if (! $acInfo) {
                    $acDb = $missingAircraftMap->get($reg);
                    $resolved = $this->fleetService->resolveAircraftStatus($reg, $acDb?->status);
                    $acInfo = [
                        'reg' => $reg,
                        'operator' => $acDb?->maskapai ?? '',
                        'type' => $acDb?->tipe ?? $acDb?->type_raw ?? '',
                        'status' => $resolved['status'],
                        'status_code' => $resolved['code'],
                        'status_source' => $resolved['source'],
                        'station' => $resolved['station'],
                    ];
                }
                $dayMap[$dIdx][] = [
                    'reg' => $reg,
                    'operator' => $acInfo['operator'] ?? '',
                    'type' => $acInfo['type'] ?? '',
                    'status' => isset($doneDate[$reg]) ? 'done' : 'pending',
                    'doneDate' => $doneDate[$reg] ?? '',
                    'manual' => isset($overrideMap[$reg]),
                    'opStatus' => $acInfo['status'] ?? 'Aktif',
                    'opStatusCode' => $acInfo['status_code'] ?? 'AKTIF',
                    'opStation' => $acInfo['station'] ?? '',
                    'opSource' => $acInfo['status_source'] ?? 'master',
                ];
            }
        }

        // Build result for the requested month
        $numDays = Carbon::create($year, $month, 1)->daysInMonth;
        $days = [];
        $summary = ['target' => 0, 'done' => 0, 'pending' => 0];

        for ($d = 1; $d <= $numDays; $d++) {
            $date = Carbon::create($year, $month, $d)->startOfDay();
            $dIndex = (int) $qStart->diffInDays($date, false);
            $list = ($dIndex >= 0 && $dIndex < $totalDays) ? ($dayMap[$dIndex] ?? []) : [];

            $nDone = 0;
            $nPending = 0;
            foreach ($list as $a) {
                if ($a['status'] === 'done') {
                    $nDone++;
                } else {
                    $nPending++;
                }
            }

            $summary['done'] += $nDone;
            $summary['pending'] += $nPending;

            $days[] = [
                'date' => $date->toDateString(),
                'label' => $date->format('D, d-M-y'),
                'aircraft' => $list,
                'totalCount' => count($list),
                'done' => $nDone,
                'pending' => $nPending,
            ];
        }

        $summary['target'] = $summary['done'] + $summary['pending'];

        return [
            'quarter' => $quarter,
            'summary' => $summary,
            'days' => $days,
            'overrideCount' => count($overrideMap),
        ];
    }

    /**
     * Get fleet surveillance status grouped by AOC for a quarter.
     *
     * @return array<string, array{aoc: string, label: string, doneCount: int, activeCount: int, aogCount: int, aircraft: array<int, array>}>
     */
    public function getFleetSurveillanceStatus(int $year, ?int $quarter = null): array
    {
        if ($quarter === null) {
            $quarter = (int) ceil(now()->month / 3);
        }

        $qRange = $this->summaryService->getQuarterRange($year, $quarter);

        $inspections = AcscInspection::query()
            ->whereBetween('date', [$qRange['from'], $qRange['to']])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get(['id', 'ac_reg', 'date', 'score_total', 'grade']);

        $doneMap = [];
        foreach ($inspections as $insp) {
            if (! isset($doneMap[$insp->ac_reg])) {
                $doneMap[$insp->ac_reg] = [
                    'inspection_id' => $insp->id,
                    'date' => $insp->date->toDateString(),
                    'score' => (float) $insp->score_total,
                    'grade' => $insp->grade,
                ];
            }
        }

        $activeByAoc = $this->fleetService->getActiveFleetByAoc();
        $groundedByAoc = $this->fleetService->getGroundedFleetByAoc();

        $result = [];
        foreach (AcscFleetService::AOC_LIST as $aoc) {
            $acList = [];
            $activeList = $activeByAoc[$aoc] ?? [];
            $groundedList = $groundedByAoc[$aoc] ?? [];

            $doneCount = 0;
            foreach ($activeList as $a) {
                $isDone = isset($doneMap[$a['reg']]);
                if ($isDone) {
                    $doneCount++;
                }
                $acList[] = [
                    'reg' => $a['reg'],
                    'operator' => $a['operator'] ?? '',
                    'type' => $a['type'] ?? '',
                    'status' => $isDone ? 'done' : 'pending',
                    'doneDate' => $doneMap[$a['reg']]['date'] ?? null,
                    'score' => $doneMap[$a['reg']]['score'] ?? null,
                    'grade' => $doneMap[$a['reg']]['grade'] ?? null,
                    'inspection_id' => $doneMap[$a['reg']]['inspection_id'] ?? null,
                    'opStatus' => $a['status'] ?? 'Aktif',
                    'opStatusCode' => $a['status_code'] ?? strtoupper((string) ($a['status'] ?? 'AKTIF')),
                    'opSource' => $a['status_source'] ?? 'master',
                    'opStation' => $a['station'] ?? '',
                    'opRoute' => $a['route'] ?? '',
                    'opRemarks' => $a['remarks'] ?? '',
                    'flightCount' => $a['flight_count'] ?? 0,
                    'rotationDate' => $a['rotation_date'] ?? null,
                ];
            }

            $aogDoneCount = 0;
            $aogPendingCount = 0;
            foreach ($groundedList as $g) {
                $isDone = isset($doneMap[$g['reg']]);
                if ($isDone) {
                    $doneCount++;
                    $aogDoneCount++;
                } else {
                    $aogPendingCount++;
                }
                $acList[] = [
                    'reg' => $g['reg'],
                    'operator' => $g['operator'] ?? '',
                    'type' => $g['type'] ?? '',
                    'status' => $isDone ? 'aogdone' : 'aog',
                    'doneDate' => $doneMap[$g['reg']]['date'] ?? null,
                    'score' => $doneMap[$g['reg']]['score'] ?? null,
                    'grade' => $doneMap[$g['reg']]['grade'] ?? null,
                    'inspection_id' => $doneMap[$g['reg']]['inspection_id'] ?? null,
                    'opStatus' => $g['status'] ?? 'AOG',
                    'opStatusCode' => $g['status_code'] ?? strtoupper((string) ($g['status'] ?? 'AOG')),
                    'opSource' => $g['status_source'] ?? 'master',
                    'opStation' => $g['station'] ?? '',
                    'opRoute' => $g['route'] ?? '',
                    'opRemarks' => $g['remarks'] ?? '',
                    'flightCount' => $g['flight_count'] ?? 0,
                    'rotationDate' => $g['rotation_date'] ?? null,
                ];
            }

            usort($acList, fn ($x, $y) => strcmp($x['reg'], $y['reg']));

            $result[$aoc] = [
                'aoc' => $aoc,
                'label' => $aoc,
                'doneCount' => $doneCount,
                'activeCount' => count($activeList) + $aogDoneCount,
                'aogCount' => $aogPendingCount,
                'aogDoneCount' => $aogDoneCount,
                'aircraft' => $acList,
            ];
        }

        return $result;
    }
}
