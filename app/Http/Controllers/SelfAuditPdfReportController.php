<?php

namespace App\Http\Controllers;

use App\Models\CbmStation;
use App\Models\SelfAudit;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SelfAuditPdfReportController extends Controller
{
    /**
     * Render the official Self Audit report for print/PDF.
     */
    public function __invoke(Request $request, int $id): View
    {
        $audit = SelfAudit::with(['items', 'defects.ictFinding'])->findOrFail($id);

        $allowedStations = CbmStation::operationalStationsForUser($request->user());
        if ($allowedStations !== null) {
            $sta = strtoupper(trim((string) $audit->station));
            abort_unless($sta !== '' && in_array($sta, $allowedStations, true), 403);
        }

        $rawTarget = $audit->isRoomAudit()
            ? ($audit->room_name ?: 'ROOM')
            : ($audit->ac_reg ?: 'GENERAL');
        $cleanTarget = preg_replace('/[^A-Z0-9]+/', '', strtoupper($rawTarget)) ?: ($audit->isRoomAudit() ? 'ROOM' : 'GENERAL');
        $docNumber = "LG-CBM-SA-{$audit->plan_date->format('Ymd')}-{$cleanTarget}-{$audit->no_rec}";

        return view('reports.self-audit-pdf', [
            'audit' => $audit,
            'docNumber' => $docNumber,
            'printedAt' => now()->format('d F Y, H:i').' WIB',
            'printedBy' => auth()->user()?->name ?? 'Quality Surveyor',
        ]);
    }
}
