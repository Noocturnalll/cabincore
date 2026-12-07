<?php

namespace App\Http\Controllers;

use App\Models\PptTheme;
use App\Services\Export\DashboardPptxService;
use App\Services\Export\MonthlyReportDataBuilder;
use App\Services\Kpi\KpiScorecard;
use App\Support\DashboardScope;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardExportController extends Controller
{
    public function pdf(Request $request, KpiScorecard $scorecardService): View
    {
        $user = $request->user();
        $scope = DashboardScope::for($user);
        $period = in_array($request->query('period'), ['month', 'quarter', 'year'], true)
            ? (string) $request->query('period')
            : 'month';
        $year = max(2020, min(2100, (int) $request->query('year', (int) now()->year)));
        $month = max(1, min(12, (int) $request->query('month', (int) now()->month)));
        $quarter = max(1, min(4, (int) $request->query('quarter', (int) ceil($month / 3))));

        $report = $scorecardService->buildPeriodReport(
            $period,
            $year,
            $month,
            $quarter,
            $scope->stations,
            KpiScorecard::sectionsFor($user)
        );

        return view('reports.dashboard-pdf', [
            'report' => $report,
            'scopeLabel' => $scope->stations === null ? 'Semua Station' : implode(', ', $scope->stations),
            'activeTheme' => PptTheme::active(),
        ]);
    }

    public function pptx(Request $request, KpiScorecard $scorecardService, DashboardPptxService $pptxService): BinaryFileResponse
    {
        $user = $request->user();
        $scope = DashboardScope::for($user);
        $period = in_array($request->query('period'), ['month', 'quarter', 'year'], true)
            ? (string) $request->query('period')
            : 'month';
        $year = max(2020, min(2100, (int) $request->query('year', (int) now()->year)));
        $month = max(1, min(12, (int) $request->query('month', (int) now()->month)));
        $quarter = max(1, min(4, (int) $request->query('quarter', (int) ceil($month / 3))));

        $report = $scorecardService->buildPeriodReport(
            $period,
            $year,
            $month,
            $quarter,
            $scope->stations,
            KpiScorecard::sectionsFor($user)
        );
        $report['monthly_pack'] = app(MonthlyReportDataBuilder::class)->build(
            $year,
            (int) ($report['active_month'] ?? $month),
            $scope->stations
        );

        $scopeLabel = $scope->stations === null ? 'Semua Station' : implode(', ', $scope->stations);
        $filePath = $pptxService->generate($report, PptTheme::active(), $scopeLabel);

        if (! app()->runningUnitTests() && ob_get_level() > 0 && ob_get_length()) {
            @ob_clean();
        }

        $filename = match ($period) {
            'quarter' => sprintf('CBM-Dashboard-KPI-%d-Q%d.pptx', $year, $quarter),
            'year' => sprintf('CBM-Dashboard-KPI-%d-Yearly.pptx', $year),
            default => sprintf('CBM-Dashboard-KPI-%d-%02d.pptx', $year, $month),
        };

        return response()->download(
            $filePath,
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation']
        )->deleteFileAfterSend(true);
    }
}
