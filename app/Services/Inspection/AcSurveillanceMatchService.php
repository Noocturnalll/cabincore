<?php

namespace App\Services\Inspection;

use App\Models\AcscDefect;
use App\Models\CmlLog;
use App\Models\IctFinding;
use App\Models\NsrdiLog;
use Illuminate\Support\Collection;

class AcSurveillanceMatchService
{
    /**
     * Match an AC Surveillance defect description against closed Daily Report items.
     * If similarity >= 85%, closes the defect automatically.
     *
     * @param  Collection|array  $closedDailyReportItems  items containing ['no_doc' => string, 'description' => string]
     * @return array{matched: bool, similarity: float, matched_doc: ?string}
     */
    public function matchDefectWithDailyReport(AcscDefect $defect, Collection|array $closedDailyReportItems): array
    {
        $desc = strtolower(trim((string) $defect->description));
        if ($desc === '') {
            return ['matched' => false, 'similarity' => 0.0, 'matched_doc' => null];
        }

        $highestSimilarity = 0.0;
        $bestDoc = null;

        foreach ($closedDailyReportItems as $item) {
            $itemDesc = strtolower(trim((string) ($item['description'] ?? '')));
            if ($itemDesc === '') {
                continue;
            }

            // 1. Calculate similarity percentage
            similar_text($desc, $itemDesc, $percent);

            if ($percent > $highestSimilarity) {
                $highestSimilarity = $percent;
                $bestDoc = $item['no_doc'] ?? $item['doc_number'] ?? null;
            }

            // Threshold: 85% match closes the defect
            if ($percent >= 85.0) {
                $defect->update([
                    'status' => AcscDefect::STATUS_CLOSED,
                    'no_doc' => $bestDoc ?? $defect->no_doc,
                ]);

                return [
                    'matched' => true,
                    'similarity' => round($percent, 2),
                    'matched_doc' => $bestDoc,
                ];
            }
        }

        return [
            'matched' => false,
            'similarity' => round($highestSimilarity, 2),
            'matched_doc' => $bestDoc,
        ];
    }

    /**
     * Calculate score for ICT & QAA findings under AC Surveillance.
     * Rule: If an ICT/QAA finding is deferred to CML or NSRDI,
     * status is closed but it does NOT add score until the referenced CML or NSRDI is actually Closed in Daily Report.
     */
    public function evaluateDeferredFindingScore(IctFinding $finding): array
    {
        $isDeferred = ! empty($finding->defer) || ! empty($finding->no_doc);

        if (! $isDeferred) {
            // Direct finding (not deferred) - normal scoring
            $isClosed = $finding->status === 'Closed';

            return [
                'is_deferred' => false,
                'can_add_score' => $isClosed,
                'score_awarded' => $isClosed ? 100 : 0,
                'reason' => 'Direct non-deferred finding',
            ];
        }

        // Check if referenced document is closed in CML or NSRDI
        $noDoc = trim((string) $finding->no_doc);
        $referencedClosed = false;

        if ($noDoc !== '') {
            $cmlClosed = CmlLog::where('no_doc', $noDoc)->where('status', 'Closed')->exists();
            $nsrdiClosed = NsrdiLog::where('nsrdi_number', $noDoc)->where('status', 'Closed')->exists();

            $referencedClosed = $cmlClosed || $nsrdiClosed;
        }

        if ($referencedClosed) {
            return [
                'is_deferred' => true,
                'referenced_doc' => $noDoc,
                'can_add_score' => true,
                'score_awarded' => 100,
                'reason' => 'Referenced document is Closed in Daily Report; score awarded.',
            ];
        }

        return [
            'is_deferred' => true,
            'referenced_doc' => $noDoc,
            'can_add_score' => false,
            'score_awarded' => 0,
            'reason' => 'Finding deferred; score delayed until CML/NSRDI is Closed in Daily Report.',
        ];
    }
}
