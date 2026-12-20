<?php

namespace App\Http\Controllers;

use App\Models\PptTheme;
use App\Services\Export\DashboardPeriodReportBuilder;
use App\Services\Export\DashboardPptxService;
use App\Services\Export\ExecutiveChartImageService;
use App\Services\Export\ExecutiveCleanPptxService;
use App\Services\Export\ExecutiveNarrativeService;
use App\Services\Export\MonthlyReportDataBuilder;
use App\Services\Kpi\KpiScorecard;
use App\Support\DashboardScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardExportController extends Controller
{
    public const EXPORT_DIR = 'app/tmp/exports';

    public const TOKEN_CACHE_PREFIX = 'dashboard_export_token:';

    public function pdf(
        Request $request,
        DashboardPeriodReportBuilder $builder,
        ExecutiveNarrativeService $narrativeService,
        ExecutiveChartImageService $chartService
    ): View {
        $this->raiseExecutionLimits();

        $user = $request->user();
        $scope = DashboardScope::for($user);
        $mode = $builder->normalizeMode((string) $request->query('period', 'monthly'));
        $refDate = $request->query('date') ? (string) $request->query('date') : null;
        $year = max(2020, min(2100, (int) $request->query('year', (int) now()->year)));
        $month = max(1, min(12, (int) $request->query('month', (int) now()->month)));
        $quarter = max(1, min(4, (int) $request->query('quarter', (int) ceil($month / 3))));
        $useAi = $request->boolean('ai', false);

        $scopeLabel = $scope->stations === null ? 'Semua Station' : implode(', ', $scope->stations);
        $data = $builder->build($mode, $refDate, $year, $month, $quarter, $scope->stations, $scopeLabel);
        $narrative = $narrativeService->build($data, $useAi);

        $theme = PptTheme::active();
        $palette = [
            'text' => '0F172A',
            'muted' => '64748B',
            'cardBg' => 'FFFFFF',
        ];

        $reasonColors = ['DC2626', 'F97316', 'F59E0B', '3B82F6', '8B5CF6', '64748B'];
        $reasonSlices = [];
        foreach ($data['backlog']['hold_reasons'] ?? [] as $idx => $r) {
            $reasonSlices[] = [
                'label' => (string) ($r['code'] ?? '-'),
                'value' => (int) ($r['count'] ?? 0),
                'color' => $reasonColors[$idx % count($reasonColors)],
            ];
        }

        $aiecMix = $data['support_highlights']['aiec_breakdown'] ?? [];
        $aiecSlices = [
            ['label' => 'General (GCI)', 'value' => (int) ($aiecMix['General (GCI)'] ?? 0), 'color' => '1D4ED8'],
            ['label' => 'Transit', 'value' => (int) ($aiecMix['Transit'] ?? 0), 'color' => '10B981'],
            ['label' => 'DCI', 'value' => (int) ($aiecMix['DCI'] ?? 0), 'color' => 'F59E0B'],
            ['label' => 'DCE', 'value' => (int) ($aiecMix['DCE'] ?? 0), 'color' => '8B5CF6'],
        ];

        $charts = [
            'trend' => 'data:image/png;base64,'.base64_encode($chartService->renderTrendComboChart($data['trend'] ?? [], $palette)),
            'divisions' => 'data:image/png;base64,'.base64_encode($chartService->renderDivisionAchievementChart($data['divisions'] ?? [], $palette)),
            'stations' => 'data:image/png;base64,'.base64_encode($chartService->renderStationComparisonChart($data['stations'] ?? [], $palette)),
            'aging' => 'data:image/png;base64,'.base64_encode($chartService->renderAgingBarChart($data['backlog']['aging'] ?? [], $palette)),
            'reasons' => 'data:image/png;base64,'.base64_encode($chartService->renderDonutChart(
                'Top Hold Reasons',
                $reasonSlices,
                number_format((int) array_sum(array_column($reasonSlices, 'value'))),
                'Item Open',
                $palette
            )),
            'aiec' => 'data:image/png;base64,'.base64_encode($chartService->renderDonutChart(
                'Komposisi AIEC Cleaning',
                $aiecSlices,
                number_format((int) array_sum(array_column($aiecSlices, 'value'))),
                'Layanan',
                $palette
            )),
        ];

        return view('reports.dashboard-pdf', [
            'data' => $data,
            'narrative' => $narrative,
            'charts' => $charts,
            'scopeLabel' => $scopeLabel,
            'activeTheme' => $theme,
            'useAi' => $useAi,
        ]);
    }

    public function pptx(
        Request $request,
        DashboardPeriodReportBuilder $builder,
        ExecutiveNarrativeService $narrativeService,
        ExecutiveCleanPptxService $cleanPptx,
        KpiScorecard $scorecardService,
        DashboardPptxService $fullPptx
    ): BinaryFileResponse {
        $this->raiseExecutionLimits();
        $this->cleanupOldExports();

        $user = $request->user();
        $scope = DashboardScope::for($user);
        $rawPeriod = (string) $request->query('period', 'monthly');
        $mode = $builder->normalizeMode($rawPeriod);
        $rawStyle = strtolower(trim((string) $request->query('style', '')));
        $style = $rawStyle !== ''
            ? $rawStyle
            : (in_array($mode, ['monthly', 'quarter', 'yearly'], true) ? 'full' : 'executive');
        $refDate = $request->query('date') ? (string) $request->query('date') : null;
        $year = max(2020, min(2100, (int) $request->query('year', (int) now()->year)));
        $month = max(1, min(12, (int) $request->query('month', (int) now()->month)));
        $quarter = max(1, min(4, (int) $request->query('quarter', (int) ceil($month / 3))));
        $useAi = $request->boolean('ai', false);
        $scopeLabel = $scope->stations === null ? 'Semua Station' : implode(', ', $scope->stations);

        if ($style === 'full' && in_array($mode, ['monthly', 'quarter', 'yearly'], true)) {
            $legacyPeriod = match ($mode) {
                'quarter' => 'quarter',
                'yearly' => 'year',
                default => 'month',
            };
            $report = $scorecardService->buildPeriodReport(
                $legacyPeriod,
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
            $filePath = $fullPptx->generate($report, PptTheme::active(), $scopeLabel);
            $filename = match ($legacyPeriod) {
                'quarter' => sprintf('CBM-Quarterly-Reported-%d-Q%d.pptx', $year, $quarter),
                'year' => sprintf('CBM-Annual-Reported-%d.pptx', $year),
                default => sprintf('CBM-Monthly-Reported-%d-%02d.pptx', $year, $month),
            };
        } else {
            $data = $builder->build($mode, $refDate, $year, $month, $quarter, $scope->stations, $scopeLabel);
            $narrative = $narrativeService->build($data, $useAi);
            $filePath = $cleanPptx->generate($data, $narrative, PptTheme::active());
            $filename = self::buildExecutiveFilename($data['period'] ?? []);
        }

        if (! app()->runningUnitTests() && ob_get_level() > 0 && ob_get_length()) {
            @ob_clean();
        }

        return response()->download(
            $filePath,
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation']
        )->deleteFileAfterSend(true);
    }

    public function downloadPrepared(Request $request, string $token): BinaryFileResponse
    {
        abort_unless(preg_match('/^[a-zA-Z0-9]{24,64}$/', $token) === 1, 404);

        $meta = Cache::get(self::TOKEN_CACHE_PREFIX.$token);
        abort_unless(is_array($meta) && isset($meta['user_id'], $meta['path'], $meta['filename']), 404, 'Tautan unduhan sudah kedaluwarsa.');
        abort_unless((int) $meta['user_id'] === (int) $request->user()?->id, 403, 'Anda tidak memiliki akses ke file ini.');

        $baseDir = realpath(storage_path(self::EXPORT_DIR));
        $filePath = realpath((string) $meta['path']);
        abort_unless($baseDir !== false && $filePath !== false && str_starts_with($filePath, $baseDir) && is_file($filePath), 404, 'File hasil export tidak ditemukan.');

        if (! app()->runningUnitTests() && ob_get_level() > 0 && ob_get_length()) {
            @ob_clean();
        }

        return response()->download(
            $filePath,
            (string) $meta['filename'],
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation']
        )->deleteFileAfterSend(false);
    }

    /**
     * Build a clean human-readable filename for executive PPTX downloads.
     *
     * @param  array<string, mixed>  $period
     */
    public static function buildExecutiveFilename(array $period): string
    {
        $mode = (string) ($period['mode'] ?? 'monthly');
        $prefix = (string) ($period['title_prefix'] ?? 'Monthly');
        $to = (string) ($period['to'] ?? now()->toDateString());
        $year = (int) ($period['year'] ?? now()->year);
        $month = (int) ($period['month'] ?? now()->month);
        $quarter = (int) ($period['quarter'] ?? 1);

        return match ($mode) {
            'daily' => "CBM-Executive-Daily-{$to}.pptx",
            'weekly' => "CBM-Executive-Weekly-{$to}.pptx",
            'biweekly' => "CBM-Executive-Biweekly-{$to}.pptx",
            'quarter' => sprintf('CBM-Executive-Q%d-%d.pptx', $quarter, $year),
            'yearly' => "CBM-Executive-Yearly-{$year}.pptx",
            default => sprintf('CBM-Executive-%s-%d-%02d.pptx', $prefix, $year, $month),
        };
    }

    /**
     * Raise PHP execution limits safely for heavy multi-period report generation.
     */
    public static function raiseExecutionLimits(): void
    {
        if (PHP_SAPI !== 'cli') {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            @ignore_user_abort(true);
        }
        @ini_set('memory_limit', '1024M');
    }

    /**
     * Remove temporary exported PPTX files older than 30 minutes.
     */
    public static function cleanupOldExports(): void
    {
        $dir = storage_path(self::EXPORT_DIR);
        if (! is_dir($dir)) {
            return;
        }

        $cutoff = time() - 1800;
        foreach (glob($dir.DIRECTORY_SEPARATOR.'*.pptx') ?: [] as $file) {
            if (is_file($file) && (@filemtime($file) ?: time()) < $cutoff) {
                @unlink($file);
            }
        }
    }
}
