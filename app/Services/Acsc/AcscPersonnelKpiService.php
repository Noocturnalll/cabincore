<?php

namespace App\Services\Acsc;

use App\Models\AcscInspection;
use Illuminate\Support\Facades\DB;

/**
 * Computes quarterly surveyor KPI achievement matching Apps Script getPersonnelKpi().
 */
class AcscPersonnelKpiService
{
    /**
     * @param  array<int, string>|null  $allowedStations
     * @return array{
     *   from: string,
     *   to: string,
     *   target_label: string,
     *   quarters: int,
     *   totals: array{surveyors: int, inspections: int, target: int, defects: int},
     *   people: array<int, array<string, mixed>>
     * }
     */
    public function getPersonnelKpi(?string $fromDate = null, ?string $toDate = null, ?array $allowedStations = null): array
    {
        $from = trim((string) ($fromDate ?? '')) ?: '2020-01-01';
        $to = trim((string) ($toDate ?? '')) ?: now()->toDateString();
        $targetLabel = (string) config('acsc.kpi_target_label', 'Q4');
        /** @var array<int, array{name: string, target: int, aliases?: array<int, string>}> $configuredTargets */
        $configuredTargets = (array) config('acsc.kpi_targets', []);

        $query = AcscInspection::query()
            ->with(['defects:id,inspection_id,area,doc_type,no_doc,status,description'])
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to);

        if ($allowedStations !== null) {
            $upper = array_values(array_filter(array_map(
                static fn (string $s): string => strtoupper(trim($s)),
                $allowedStations
            )));
            if ($upper === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn(DB::raw('UPPER(sta_sector)'), $upper);
            }
        }

        $inspections = $query->orderByDesc('date')->orderByDesc('id')->get();

        $minDate = null;
        foreach ($inspections as $insp) {
            $d = $insp->date ? $insp->date->toDateString() : null;
            if ($d !== null && ($minDate === null || $d < $minDate)) {
                $minDate = $d;
            }
        }

        $spanStart = ($minDate !== null && $minDate > $from) ? $minDate : $from;
        $span = $minDate !== null ? $this->quarterSpan($spanStart, $to) : 1;

        $people = [];
        foreach ($configuredTargets as $entry) {
            $name = (string) $entry['name'];
            $people[$name] = $this->emptyPerson($name);
        }

        $totalInspections = 0;
        $totalDefects = 0;

        foreach ($inspections as $insp) {
            $rawName = trim((string) ($insp->surveyor ?? ''));
            $matched = $this->findTargetEntry($rawName, $configuredTargets);
            $name = $matched !== null ? (string) $matched['name'] : ($rawName !== '' ? $rawName : '(Tanpa surveyor)');

            if (! isset($people[$name])) {
                $people[$name] = $this->emptyPerson($name);
            }

            $defs = $insp->defects;
            $score = (float) $insp->score_total;
            $grade = strtoupper((string) ($insp->grade ?? ''));
            $dateStr = $insp->date ? $insp->date->toDateString() : '';

            $people[$name]['inspections']++;
            $people[$name]['score_sum'] += $score;
            $people[$name]['defects'] += $defs->count();

            if (isset($people[$name]['grades'][$grade])) {
                $people[$name]['grades'][$grade]++;
            }

            $reg = (string) $insp->ac_reg;
            if (! isset($people[$name]['ac'][$reg])) {
                $people[$name]['ac'][$reg] = [
                    'reg' => $reg,
                    'type' => (string) ($insp->type ?? ''),
                    'count' => 0,
                    'score_sum' => 0.0,
                    'defects' => 0,
                    'first_date' => '',
                    'last_date' => '',
                ];
            }
            $people[$name]['ac'][$reg]['count']++;
            $people[$name]['ac'][$reg]['score_sum'] += $score;
            $people[$name]['ac'][$reg]['defects'] += $defs->count();
            if ($dateStr !== '' && ($people[$name]['ac'][$reg]['first_date'] === '' || $dateStr < $people[$name]['ac'][$reg]['first_date'])) {
                $people[$name]['ac'][$reg]['first_date'] = $dateStr;
            }
            if ($dateStr > $people[$name]['ac'][$reg]['last_date']) {
                $people[$name]['ac'][$reg]['last_date'] = $dateStr;
            }

            foreach ($defs as $df) {
                $dt = (string) ($df->doc_type ?? '');
                if (isset($people[$name]['doc_types'][$dt])) {
                    $people[$name]['doc_types'][$dt]++;
                }
                $area = (string) ($df->area ?: '(Tanpa area)');
                $people[$name]['by_area'][$area] = ($people[$name]['by_area'][$area] ?? 0) + 1;
                $people[$name]['defect_list'][] = [
                    'date' => $dateStr,
                    'reg' => $reg,
                    'area' => (string) ($df->area ?? ''),
                    'doc_type' => $dt,
                    'no_doc' => (string) ($df->no_doc ?? ''),
                    'status' => (string) ($df->status ?? 'Open'),
                    'desc' => mb_substr((string) ($df->description ?? ''), 0, 200),
                ];
            }

            $totalInspections++;
            $totalDefects += $defs->count();
        }

        $totalTarget = 0;
        $activeSurveyors = 0;
        $list = [];

        foreach ($people as $p) {
            $matched = $this->findTargetEntry($p['name'], $configuredTargets);
            $target = $matched !== null ? ((int) $matched['target']) * $span : null;
            if ($target !== null) {
                $totalTarget += $target;
            }
            if ($p['inspections'] > 0) {
                $activeSurveyors++;
            }

            $aircraft = array_values(array_map(static function (array $a): array {
                return [
                    'reg' => $a['reg'],
                    'type' => $a['type'],
                    'count' => $a['count'],
                    'avg_score' => $a['count'] > 0 ? round($a['score_sum'] / $a['count'], 2) : 0.0,
                    'defects' => $a['defects'],
                    'first_date' => $a['first_date'],
                    'last_date' => $a['last_date'],
                ];
            }, $p['ac']));

            usort($aircraft, static function (array $x, array $y): int {
                return strcmp($x['first_date'], $y['first_date'])
                    ?: strcmp($x['last_date'], $y['last_date'])
                    ?: strcmp($x['reg'], $y['reg']);
            });

            usort($p['defect_list'], static fn (array $x, array $y): int => strcmp($y['date'], $x['date']));
            arsort($p['by_area']);

            $list[] = [
                'name' => $p['name'],
                'inspections' => $p['inspections'],
                'aircraft_count' => count($aircraft),
                'defects' => $p['defects'],
                'target' => $target,
                'target_pct' => ($target !== null && $target > 0) ? round(($p['inspections'] / $target) * 100, 1) : null,
                'defect_per_insp' => $p['inspections'] > 0 ? round($p['defects'] / $p['inspections'], 2) : 0.0,
                'avg_score' => $p['inspections'] > 0 ? round($p['score_sum'] / $p['inspections'], 2) : 0.0,
                'doc_types' => $p['doc_types'],
                'by_area' => $p['by_area'],
                'grades' => $p['grades'],
                'aircraft' => $aircraft,
                'defect_list' => array_slice($p['defect_list'], 0, 100),
            ];
        }

        usort($list, static function (array $x, array $y): int {
            return ($y['inspections'] <=> $x['inspections'])
                ?: ($y['defects'] <=> $x['defects'])
                ?: strcmp($x['name'], $y['name']);
        });

        return [
            'from' => $from,
            'to' => $to,
            'target_label' => $targetLabel,
            'quarters' => $span,
            'totals' => [
                'surveyors' => $activeSurveyors,
                'inspections' => $totalInspections,
                'target' => $totalTarget,
                'defects' => $totalDefects,
            ],
            'people' => $list,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyPerson(string $name): array
    {
        return [
            'name' => $name,
            'inspections' => 0,
            'defects' => 0,
            'score_sum' => 0.0,
            'doc_types' => ['CML' => 0, 'NSRDI' => 0, 'Additional' => 0],
            'by_area' => [],
            'grades' => ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0],
            'ac' => [],
            'defect_list' => [],
        ];
    }

    /**
     * @param  array<int, array{name: string, target: int, aliases?: array<int, string>}>  $targets
     * @return array{name: string, target: int, aliases?: array<int, string>}|null
     */
    private function findTargetEntry(string $rawName, array $targets): ?array
    {
        $needle = strtolower(trim($rawName));
        if ($needle === '') {
            return null;
        }

        foreach ($targets as $entry) {
            if (strtolower((string) $entry['name']) === $needle) {
                return $entry;
            }
            foreach ($entry['aliases'] ?? [] as $alias) {
                if (strtolower((string) $alias) === $needle) {
                    return $entry;
                }
            }
        }

        return null;
    }

    private function quarterSpan(string $fromDate, string $toDate): int
    {
        $f = explode('-', substr($fromDate, 0, 10));
        $t = explode('-', substr($toDate, 0, 10));
        if (count($f) < 2 || count($t) < 2) {
            return 1;
        }

        $fromQ = ((int) $f[0]) * 4 + (int) floor(((int) $f[1] - 1) / 3);
        $toQ = ((int) $t[0]) * 4 + (int) floor(((int) $t[1] - 1) / 3);

        return max(1, $toQ - $fromQ + 1);
    }
}
