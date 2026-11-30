<?php

namespace App\Http\Controllers;

use App\Exports\Templates\ProductionReportTemplateExport;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportTemplateController extends Controller
{
    public function download(string $type): BinaryFileResponse
    {
        abort_unless(in_array($type, ProductionReportTemplateExport::VALID_TYPES, true), 404);

        $export = new ProductionReportTemplateExport($type);

        return Excel::download($export, $export->filename());
    }
}
