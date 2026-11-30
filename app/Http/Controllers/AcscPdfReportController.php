<?php

namespace App\Http\Controllers;

use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\CbmStation;
use App\Services\Acsc\AcscDefectAttachmentService;
use App\Services\Acsc\AcscInspectionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcscPdfReportController extends Controller
{
    /**
     * Render the official Aircraft Cabin Surveillance Checklist (ACSC) inspection report for print/PDF.
     */
    public function __invoke(Request $request, int $id, AcscDefectAttachmentService $attachmentService, AcscInspectionService $inspectionService): View
    {
        $inspection = AcscInspection::with(['items', 'defects'])->findOrFail($id);

        $allowedStations = CbmStation::operationalStationsForUser($request->user());
        if ($allowedStations !== null) {
            $sta = strtoupper(trim((string) $inspection->sta_sector));
            abort_unless($sta !== '' && in_array($sta, $allowedStations, true), 403);
        }

        // Keep status and score current with CBM before printing them
        $inspectionService->refreshDefectStatuses($inspection);

        $attachments = $this->buildAttachments($inspection, $attachmentService);

        $cleanReg = str_replace('-', '', strtoupper($inspection->ac_reg));
        $dateStr = Carbon::parse($inspection->date)->format('Ymd');
        $docNumber = "LG-CBM-ACSC-{$dateStr}-{$cleanReg}";

        return view('reports.acsc-inspection-pdf', [
            'inspection' => $inspection,
            'attachments' => $attachments,
            'docNumber' => $docNumber,
            'printedAt' => now()->translatedFormat('d F Y, H:i').' WIB',
            'printedBy' => auth()->user()?->name ?? 'Quality Surveyor',
        ]);
    }

    /**
     * List the defects that have a defect photo or a matching evidence photo.
     *
     * @return array<int, array{number: int, defect: AcscDefect, status: string, photos: array<int, array{url: string, label: string}>}>
     */
    private function buildAttachments(AcscInspection $inspection, AcscDefectAttachmentService $attachmentService): array
    {
        $photosByDefect = $attachmentService->forInspection($inspection);

        $attachments = [];
        foreach ($inspection->defects->values() as $index => $defect) {
            if (($photosByDefect[$index] ?? []) === []) {
                continue;
            }

            $attachments[] = [
                'number' => $index + 1,
                'defect' => $defect,
                'status' => strtoupper($defect->status),
                'photos' => $photosByDefect[$index],
            ];
        }

        return $attachments;
    }
}
