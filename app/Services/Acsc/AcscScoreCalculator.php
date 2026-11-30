<?php

namespace App\Services\Acsc;

use App\Models\AcscDefect;
use App\Models\InspectionChecklistItem;
use App\Services\Master\MasterSettings;

class AcscScoreCalculator
{
    /**
     * Compute inspection score based on items and defects. Only open defects are penalized,
     * so closing a finding raises the score and an open one lowers it.
     *
     * @param  array<int, array{area: string, item: string, func: int, appearance: int}>  $items
     * @param  array<int, array{area: string, docType?: string, noDoc?: string, description?: string, status?: string}>  $defects
     * @return array{finalScore: float, grade: string, areaScores: array<string, float|null>}
     */
    public function computeScore(array $items, array $defects): array
    {
        $master = app(MasterSettings::class);
        $structure = InspectionChecklistItem::acscStructure();
        $defectPenalty = (int) $master->operationalRule('ACSC_DEFECT_PENALTY', (int) config('acsc.defect_penalty', 2));

        $weightMap = [];
        foreach ($structure as $area) {
            $weightMap[$area['name']] = (float) $area['weight'];
        }

        $areaTally = [];
        foreach ($items as $it) {
            if (! isset($it['func']) || ! isset($it['appearance']) || $it['func'] === null || $it['appearance'] === null) {
                continue;
            }
            $itemScore = (((float) $it['func'] + (float) $it['appearance']) / 2) / 5 * 100;
            $area = $it['area'];
            if (! isset($areaTally[$area])) {
                $areaTally[$area] = ['sum' => 0.0, 'count' => 0];
            }
            $areaTally[$area]['sum'] += $itemScore;
            $areaTally[$area]['count']++;
        }

        $defectCountByArea = [];
        foreach ($defects as $d) {
            $area = $d['area'] ?? '';
            if ($area === '' || AcscDefectStatusResolver::normalizeStatus($d['status'] ?? null) === AcscDefect::STATUS_CLOSED) {
                continue;
            }
            $defectCountByArea[$area] = ($defectCountByArea[$area] ?? 0) + 1;
        }

        $areaScores = [];
        $totalScore = 0.0;
        $totalWeight = 0.0;

        foreach ($weightMap as $area => $weight) {
            $t = $areaTally[$area] ?? null;
            $score = ($t !== null && $t['count'] > 0) ? ($t['sum'] / $t['count']) : null;
            if ($score !== null && isset($defectCountByArea[$area])) {
                $score = max(0.0, $score - ($defectCountByArea[$area] * $defectPenalty));
            }
            $areaScores[$area] = $score !== null ? round($score, 2) : null;
            $totalWeight += $weight;
            $totalScore += ($score !== null ? $score : 0.0) * $weight;
        }

        $finalScore = $totalWeight > 0 ? ($totalScore / $totalWeight) : 0.0;
        $finalScore = round($finalScore, 2);

        $grade = match (true) {
            $finalScore >= $master->operationalRule('ACSC_GRADE_A', (float) config('acsc.grades.A', 90)) => 'A',
            $finalScore >= $master->operationalRule('ACSC_GRADE_B', (float) config('acsc.grades.B', 80)) => 'B',
            $finalScore >= $master->operationalRule('ACSC_GRADE_C', (float) config('acsc.grades.C', 60)) => 'C',
            default => 'D',
        };

        return [
            'finalScore' => $finalScore,
            'grade' => $grade,
            'areaScores' => $areaScores,
        ];
    }
}
