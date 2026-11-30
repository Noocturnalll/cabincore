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

        $cleanReg = str_replace('-', '', strtoupper($audit->ac_reg ?: 'GENERAL'));
        $docNumber = "LG-CBM-SA-{$audit->plan_date->format('Ymd')}-{$cleanReg}-{$audit->no_rec}";

        return view('reports.self-audit-pdf', [
            'audit' => $audit,
            'docNumber' => $docNumber,
            'printedAt' => now()->translatedFormat('d F Y, H:i').' WIB',
            'printedBy' => auth()->user()?->name ?? 'Quality Surveyor',
        ]);
    }
}
