<?php

namespace App\Livewire;

use App\Http\Controllers\DashboardExportController;
use App\Models\PptTheme;
use App\Services\Auth\ModulePermissionService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Export\DashboardPeriodReportBuilder;
use App\Services\Export\DashboardPptxService;
use App\Services\Export\ExecutiveCleanPptxService;
use App\Services\Export\ExecutiveNarrativeService;
use App\Services\Export\MonthlyReportDataBuilder;
use App\Services\Kpi\KpiScorecard;
use App\Support\DashboardScope;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Dashboard terpadu (terpisah dari Overview): Operations, KPI Summary, KPI Scorecard, dan Monthly Report dalam 1 halaman gulir.
 * Module data is served through DashboardSummarySyncService snapshots and can be refreshed on demand.
 */
class DashboardHub extends Component
{
    /** @var array<int, string> */
    private const EXPORT_PERMISSIONS = [
        'kpi.view',
        'menu.analytics',
        'reports.kpi.view',
        'reports.summary.view',
        'reports.executive.view',
        'module.overview.view',
        'module.weekly_production.view',
    ];

    #[Url(as: 't')]
    public string $tab = '';

    public bool $showExportModal = false;

    public string $exportPeriod = 'monthly';

    public string $exportFormat = 'pptx_full';

    public string $exportDate = '';

    public int $exportMonth = 1;

    public int $exportYear = 2026;

    public bool $exportUseAi = false;

    public ?string $exportDownloadUrl = null;

    public ?string $exportFilename = null;

    public ?string $exportStatusMessage = null;

    public ?string $exportError = null;

    public function mount(): void
    {
        $this->tab = $this->resolve($this->tab);
        $this->exportDate = now()->toDateString();
        $this->exportMonth = (int) now()->month;
        $this->exportYear = (int) now()->year;
    }

    public function setTab(string $tab): void
    {
        $this->tab = $this->resolve($tab);
    }

    public function syncNow(DashboardSummarySyncService $syncService): void
    {
        $syncService->invalidateAll();
        $this->dispatch('dashboard-synced');
        $this->dispatch('notify', icon: 'success', title: 'Ringkasan modul dashboard berhasil disinkronkan.');
    }

    public function openExportModal(): void
    {
        $this->authorizeExport();
        $this->resetExportFeedback();
        $this->showExportModal = true;
    }

    public function closeExportModal(): void
    {
        $this->showExportModal = false;
    }

    public function updatedExportPeriod(): void
    {
        if (! in_array($this->exportPeriod, ['daily', 'weekly', 'biweekly', 'monthly', 'yearly'], true)) {
            $this->exportPeriod = 'monthly';
        }
        if ($this->exportFormat === 'pptx_full' && ! in_array($this->exportPeriod, ['monthly', 'yearly'], true)) {
            $this->exportFormat = 'pptx_executive';
        }
        $this->resetExportFeedback();
    }

    public function updatedExportFormat(): void
    {
        if (! in_array($this->exportFormat, ['pptx_executive', 'pptx_full', 'pdf'], true)) {
            $this->exportFormat = 'pptx_executive';
        }
        if ($this->exportFormat === 'pptx_full' && ! in_array($this->exportPeriod, ['monthly', 'yearly'], true)) {
            $this->exportFormat = 'pptx_executive';
        }
        $this->resetExportFeedback();
    }

    public function generateExport(
        DashboardPeriodReportBuilder $builder,
        ExecutiveNarrativeService $narrativeService,
        ExecutiveCleanPptxService $cleanPptx,
        KpiScorecard $scorecardService,
        DashboardPptxService $fullPptx
    ): void {
        $this->authorizeExport();
        $this->resetExportFeedback();

        DashboardExportController::raiseExecutionLimits();
        DashboardExportController::cleanupOldExports();

        $user = auth()->user();
        $scope = DashboardScope::for($user);
        $scopeLabel = $scope->stations === null ? 'Semua Station' : implode(', ', $scope->stations);
        $period = in_array($this->exportPeriod, ['daily', 'weekly', 'biweekly', 'monthly', 'yearly'], true)
            ? $this->exportPeriod
            : 'monthly';
        $year = max(2020, min(2100, (int) $this->exportYear));
        $month = max(1, min(12, (int) $this->exportMonth));
        $refDate = $this->exportDate !== '' ? $this->exportDate : now()->toDateString();

        try {
            if ($this->exportFormat === 'pdf') {
                $url = route('dashboard.export.pdf', [
                    'period' => $period,
                    'date' => $refDate,
                    'year' => $year,
                    'month' => $month,
                    'ai' => $this->exportUseAi ? 1 : 0,
                ]);
                $this->exportDownloadUrl = $url;
                $this->exportFilename = 'CBM-Executive-'.ucfirst($period).'-PDF';
                $this->exportStatusMessage = 'Laporan PDF eksekutif siap dibuka dan dicetak.';
                $this->dispatch('dashboard-export-ready', url: $url, openInNewTab: true);

                return;
            }

            if ($this->exportFormat === 'pptx_full' && in_array($period, ['monthly', 'yearly'], true)) {
                $legacyMode = $period === 'yearly' ? 'year' : 'month';
                $quarter = (int) ceil($month / 3);
                $report = $scorecardService->buildPeriodReport(
                    $legacyMode,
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
                $generatedPath = $fullPptx->generate($report, PptTheme::active(), $scopeLabel);
                $filename = $legacyMode === 'year'
                    ? sprintf('CBM Annual Reported %d.pptx', $year)
                    : sprintf('CBM Monthly Reported %d-%02d.pptx', $year, $month);
            } else {
                $data = $builder->build($period, $refDate, $year, $month, null, $scope->stations, $scopeLabel);
                $narrative = $narrativeService->build($data, $this->exportUseAi);
                $generatedPath = $cleanPptx->generate($data, $narrative, PptTheme::active());
                $filename = DashboardExportController::buildExecutiveFilename($data['period'] ?? []);
            }

            $token = Str::random(32);
            $exportDir = storage_path(DashboardExportController::EXPORT_DIR);
            if (! is_dir($exportDir)) {
                mkdir($exportDir, 0775, true);
            }
            $storedPath = $exportDir.DIRECTORY_SEPARATOR."{$token}.pptx";
            if (! @rename($generatedPath, $storedPath)) {
                copy($generatedPath, $storedPath);
                @unlink($generatedPath);
            }

            Cache::put(
                DashboardExportController::TOKEN_CACHE_PREFIX.$token,
                [
                    'user_id' => (int) $user->id,
                    'path' => $storedPath,
                    'filename' => $filename,
                ],
                now()->addMinutes(15)
            );

            $downloadUrl = route('dashboard.export.download', ['token' => $token]);
            $this->exportDownloadUrl = $downloadUrl;
            $this->exportFilename = $filename;
            $this->exportStatusMessage = "File {$filename} berhasil disusun dan siap diunduh.";
            $this->dispatch('dashboard-export-ready', url: $downloadUrl, openInNewTab: false);
        } catch (\Throwable $e) {
            report($e);
            $this->exportError = 'Gagal menyusun laporan: '.$e->getMessage();
        }
    }

    public function canExport(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->canAny(self::EXPORT_PERMISSIONS);
    }

    private function authorizeExport(): void
    {
        abort_unless($this->canExport(), 403, 'Anda tidak memiliki akses export laporan dashboard.');
    }

    private function resetExportFeedback(): void
    {
        $this->exportDownloadUrl = null;
        $this->exportFilename = null;
        $this->exportStatusMessage = null;
        $this->exportError = null;
    }

    private function resolve(string $tab): string
    {
        $canKpi = ModulePermissionService::canView(auth()->user(), 'kpi_dashboard');

        if (! $canKpi) {
            return 'ops';
        }

        return in_array($tab, ['ops', 'kpi', 'scorecard', 'monthly'], true) ? $tab : 'ops';
    }

    public function render(
        DashboardSummarySyncService $syncService,
        DashboardPeriodReportBuilder $periodBuilder,
        ExecutiveNarrativeService $narrativeService
    ) {
        if (function_exists('set_time_limit') && PHP_SAPI !== 'cli') {
            @set_time_limit(max(90, (int) ini_get('max_execution_time')));
        }

        $lastSynced = $syncService->lastSyncedAt();
        $previewPeriod = $periodBuilder->resolvePeriod(
            $this->exportPeriod,
            $this->exportDate !== '' ? $this->exportDate : null,
            $this->exportYear,
            $this->exportMonth,
            null
        );

        return view('livewire.dashboard-hub', [
            'canKpi' => ModulePermissionService::canView(auth()->user(), 'kpi_dashboard'),
            'canExport' => $this->canExport(),
            'lastSyncedLabel' => $lastSynced ? $lastSynced->format('d M Y H:i') : null,
            'exportPeriodPreview' => $previewPeriod->label(),
            'exportCoverage' => $this->showExportModal ? $this->computeExportCoverage($previewPeriod->from->toDateString(), $previewPeriod->to->toDateString()) : null,
            'geminiConfigured' => $narrativeService->isGeminiConfigured(),
        ])->layout('components.layouts.app', ['title' => 'Dashboard']);
    }

    /**
     * Lightweight record-count snapshot for the selected export period.
     *
     * @return array<string, int>
     */
    private function computeExportCoverage(string $from, string $to): array
    {
        $activeDja = static function (string $table) {
            return DB::table($table)->where(function ($q) use ($table): void {
                $q->whereNull("{$table}.dja_id")
                    ->orWhereExists(function ($sub) use ($table): void {
                        $sub->select(DB::raw(1))
                            ->from('daily_job_assignments as _dja')
                            ->whereColumn('_dja.id', "{$table}.dja_id")
                            ->whereNull('_dja.deleted_at');
                    });
            });
        };

        return [
            'wo' => Schema::hasTable('wo_logs') ? (int) $activeDja('wo_logs')->whereDate('wo_logs.date', '>=', $from)->whereDate('wo_logs.date', '<=', $to)->count() : 0,
            'nsrdi' => Schema::hasTable('nsrdi_logs') ? (int) $activeDja('nsrdi_logs')->whereRaw("UPPER(TRIM(COALESCE(nsrdi_logs.category, 'CBM'))) <> 'PAINTING'")->whereRaw('DATE(COALESCE(nsrdi_logs.plan_date, nsrdi_logs.report_date)) >= ? AND DATE(COALESCE(nsrdi_logs.plan_date, nsrdi_logs.report_date)) <= ?', [$from, $to])->count() : 0,
            'dmi' => Schema::hasTable('dmi_logs') ? (int) $activeDja('dmi_logs')->whereDate('dmi_logs.date', '>=', $from)->whereDate('dmi_logs.date', '<=', $to)->count() : 0,
            'cleaning' => Schema::hasTable('aircraft_cleanings') ? (int) DB::table('aircraft_cleanings')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->count() : 0,
            'fumigation' => Schema::hasTable('fumigation_wos') ? (int) DB::table('fumigation_wos')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->count() : 0,
        ];
    }
}
