<?php

namespace App\Services\Reports;

use App\Models\CmlLog;
use App\Models\NsrdiLog;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DocumentAccuracyService
{
    /**
     * Reconcile closed Daily Report documents (CML & NSRDI) against EMRO feed.
     *
     * @param  string  $station  Station code (e.g. 'CGK', 'PLM', 'SUB')
     * @param  string|Carbon  $date  Work date
     * @param  array<int, string>|Collection  $emroDocumentNumbers  List of doc numbers existing in EMRO
     * @return array{
     *   station: string,
     *   date: string,
     *   cml_count: int,
     *   nsrdi_count: int,
     *   total_daily_report_closed: int,
     *   total_matched_in_emro: int,
     *   accuracy_percentage: float,
     *   is_perfect: bool,
     *   matched_documents: array<string>,
     *   missing_in_emro: array<string>
     * }
     */
    public function reconcileWithEmro(string $station, string|Carbon $date, array|Collection $emroDocumentNumbers): array
    {
        $dateStr = Carbon::parse($date)->toDateString();
        $station = strtoupper(trim($station));

        $emroLookup = collect($emroDocumentNumbers)
            ->map(fn ($d) => strtoupper(trim((string) $d)))
            ->flip();

        // 1. Fetch all Closed CML documents for this station and date
        $closedCmlDocs = CmlLog::where('station', $station)
            ->whereDate('date', $dateStr)
            ->where('status', 'Closed')
            ->pluck('no_doc')
            ->filter()
            ->map(fn ($d) => strtoupper(trim((string) $d)))
            ->values();

        // 2. Fetch all Closed NSRDI documents for this station and date
        $closedNsrdiDocs = NsrdiLog::where(function ($q) use ($station) {
            $q->where('plan_station', $station)
                ->orWhere('act_station', $station);
        })
            ->where(function ($q) use ($dateStr) {
                $q->whereDate('report_date', $dateStr)
                    ->orWhereDate('plan_date', $dateStr)
                    ->orWhereDate('close_date', $dateStr)
                    ->orWhereDate('created_at', $dateStr);
            })
            ->where('status', 'Closed')
            ->pluck('nsrdi_number')
            ->filter()
            ->map(fn ($d) => strtoupper(trim((string) $d)))
            ->values();

        $allReportedDocs = $closedCmlDocs->concat($closedNsrdiDocs)->unique()->values();

        $matched = [];
        $missing = [];

        foreach ($allReportedDocs as $doc) {
            if ($emroLookup->has($doc)) {
                $matched[] = $doc;
            } else {
                $missing[] = $doc;
            }
        }

        $totalReported = count($allReportedDocs);
        $totalMatched = count($matched);

        $percentage = $totalReported > 0
            ? round(($totalMatched / $totalReported) * 100, 2)
            : 100.0;

        return [
            'station' => $station,
            'date' => $dateStr,
            'cml_count' => count($closedCmlDocs),
            'nsrdi_count' => count($closedNsrdiDocs),
            'total_daily_report_closed' => $totalReported,
            'total_matched_in_emro' => $totalMatched,
            'accuracy_percentage' => $percentage,
            'is_perfect' => $percentage >= 100.0,
            'matched_documents' => $matched,
            'missing_in_emro' => $missing,
        ];
    }
}
