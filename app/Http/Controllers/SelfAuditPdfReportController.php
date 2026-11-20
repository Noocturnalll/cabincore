<?php

namespace App\Http\Controllers;

use App\Models\SelfAudit;
use Illuminate\View\View;

class SelfAuditPdfReportController extends Controller
{
    /**
     * Render the official Self Audit report for print/PDF.
     */
    public function __invoke(int $id): View
    {
        $audit = SelfAudit::with(['items', 'defects.ictFinding'])->findOrFail($id);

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
