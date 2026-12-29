<?php

use App\Helpers\RoleHelper;
use App\Http\Controllers\AcscDefectPhotoController;
use App\Http\Controllers\AcscPdfReportController;
use App\Http\Controllers\AircraftHistoryExportController;
use App\Http\Controllers\ChunkUploadController;
use App\Http\Controllers\DashboardExportController;
use App\Http\Controllers\ExecutivePdfReportController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ManualPdfController;
use App\Http\Controllers\MediaProxyController;
use App\Http\Controllers\ReportTemplateController;
use App\Http\Controllers\SelfAuditDefectPhotoController;
use App\Http\Controllers\SelfAuditPdfReportController;
use App\Http\Controllers\SpdSlipController;
use App\Livewire\Aircraft\History;
use App\Livewire\Auth\ForcePasswordReset;
use App\Livewire\DashboardHub;
use App\Livewire\Documents\Center;
use App\Livewire\Documents\Master;
use App\Livewire\Documents\TaskCards;
use App\Livewire\Master\Aircraft;
use App\Livewire\Master\Airports;
use App\Livewire\Master\Aocs;
use App\Livewire\Master\Approvals;
use App\Livewire\Master\CapacityConfig;
use App\Livewire\Master\Categories;
use App\Livewire\Master\CbmStations;
use App\Livewire\Master\Checklists;
use App\Livewire\Master\Codes;
use App\Livewire\Master\ComplianceKpi;
use App\Livewire\Master\Divisions;
use App\Livewire\Master\Entries;
use App\Livewire\Master\Hub as MasterHub;
use App\Livewire\Master\ImsStock;
use App\Livewire\Master\PaintingAiecCapacity;
use App\Livewire\Master\Positions;
use App\Livewire\Master\PptThemes;
use App\Livewire\Master\RoleTiers;
use App\Livewire\Master\RonConfig;
use App\Livewire\Master\Workshop;
use App\Livewire\Modules\AircraftCleaning\DailyReport;
use App\Livewire\Modules\AircraftCleaning\DeepCleaning;
use App\Livewire\Modules\AircraftCleaning\Exterior;
use App\Livewire\Modules\AircraftCleaning\General;
use App\Livewire\Modules\AircraftCleaning\GeneralCleaning;
use App\Livewire\Modules\AircraftCleaning\GeneralExterior;
use App\Livewire\Modules\AircraftCleaning\GeneralInterior;
use App\Livewire\Modules\AircraftCleaning\Hub;
use App\Livewire\Modules\AircraftCleaning\Interior;
use App\Livewire\Modules\AircraftCleaning\LongGroundTime;
use App\Livewire\Modules\AircraftCleaning\MaterialStock;
use App\Livewire\Modules\AircraftCleaning\Sync;
use App\Livewire\Modules\Assets\Track;
use App\Livewire\Modules\CmlLog\Pivot;
use App\Livewire\Modules\Documents\Index as DocumentsIndex;
use App\Livewire\Modules\Hr\Employees;
use App\Livewire\Modules\Hr\Training;
use App\Livewire\Modules\Inspection\AcSurveillance;
use App\Livewire\Modules\Inspection\AircraftCondition;
use App\Livewire\Modules\Inspection\IctFindings;
use App\Livewire\Modules\Inspection\PnInvestigate;
use App\Livewire\Modules\Inspection\PnMaster;
use App\Livewire\Modules\Inspection\ProductionSurveillance;
use App\Livewire\Modules\Inspection\SelfAudit;
use App\Livewire\Modules\Workforce\Dashboard;
use App\Livewire\Overview;
use App\Livewire\Profile\Index;
use App\Livewire\Reports\ComplianceQuality;
use App\Livewire\Reports\DocumentAccuracy;
use App\Livewire\Reports\Executive;
use App\Livewire\Reports\Insights;
use App\Livewire\Reports\Kpi;
use App\Livewire\Reports\KpiDashboard;
use App\Livewire\Reports\KpiScorecard;
use App\Livewire\Reports\Lgt;
use App\Livewire\Reports\Manpower;
use App\Livewire\Reports\MonthlyReport;
use App\Livewire\Reports\NsrdiPivot;
use App\Livewire\Reports\Summary;
use App\Livewire\Reports\WeeklyProduction;
use App\Livewire\Sync\Log;
use App\Livewire\Tools\Equipment;
use App\Models\Document;
use App\Models\Rotation;
use App\Models\TaskCard;
use App\Services\RotationPdfConverter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

Route::redirect('/', '/login');

Route::get('/assets/track/{code}', Track::class)->middleware('throttle:60,1')->name('assets.track');

Route::get('/overview', Overview::class)->middleware(['auth', 'force.password.reset', 'module.access:overview'])->name('overview.index');
Route::get('/dashboard', DashboardHub::class)->middleware(['auth', 'force.password.reset'])->name('dashboard');

Route::middleware(['auth', 'force.password.reset'])->group(function () {
    Route::get('/dashboard/export/pdf', [DashboardExportController::class, 'pdf'])->middleware(['permission:kpi.view|menu.analytics|reports.kpi.view|reports.summary.view|reports.executive.view|module.overview.view|module.weekly_production.view', 'throttle:exports'])->name('dashboard.export.pdf');
    Route::get('/dashboard/export/pptx', [DashboardExportController::class, 'pptx'])->middleware(['permission:kpi.view|menu.analytics|reports.kpi.view|reports.summary.view|reports.executive.view|module.overview.view|module.weekly_production.view', 'throttle:imports'])->name('dashboard.export.pptx');
    Route::get('/dashboard/export/download/{token}', [DashboardExportController::class, 'downloadPrepared'])->middleware(['permission:kpi.view|menu.analytics|reports.kpi.view|reports.summary.view|reports.executive.view|module.overview.view|module.weekly_production.view', 'throttle:downloads'])->name('dashboard.export.download');
    Route::get('/reports/templates/{type}', [ReportTemplateController::class, 'download'])->middleware(['permission:menu.production|menu.painting|menu.cleaning|kpi.view|module.reporting.view|module.reporting.manage', 'throttle:exports'])->name('reports.template.download');
    Route::get('/master/ppt-themes', PptThemes::class)->middleware('module.access:ppt_themes')->name('master.ppt-themes');
    Route::get('/master/rbac-tiers', RoleTiers::class)->middleware('module.access:roles')->name('master.rbac-tiers');
    Route::get('/profile', Index::class)->middleware('module.access:profile')->name('profile.index');

    // Master Data
    Route::get('/master/center', MasterHub::class)->middleware('module.access:master_hub')->name('master.hub');
    Route::get('/master/approvals', Approvals::class)->middleware('module.access:master_approvals')->name('master.approvals');
    Route::get('/master/ims-stock', ImsStock::class)->middleware('module.access:master_approvals')->name('master.ims-stock');
    Route::get('/master/aocs', Aocs::class)->middleware('module.access:master_aocs')->name('master.aocs');
    Route::get('/master/checklists', Checklists::class)->middleware('module.access:master_checklists')->name('master.checklists');
    Route::get('/master/compliance-kpi', ComplianceKpi::class)->middleware('module.access:master_compliance_kpi')->name('master.compliance-kpi');
    Route::get('/master/codes', Codes::class)->middleware('module.access:master_compliance_kpi')->name('master.codes');
    Route::get('/master/workshop', Workshop::class)->middleware('module.access:master_workshop')->name('master.workshop');
    Route::get('/master/painting-aiec-capacity', PaintingAiecCapacity::class)->middleware('module.access:master_capacity')->name('master.painting-aiec-capacity');
    Route::get('/master/airports', Airports::class)->middleware('module.access:master_airports')->name('master.airports');
    Route::get('/master/aircraft', Aircraft::class)->middleware('module.access:master_aircraft')->name('master.aircraft');
    Route::get('/master/categories', Categories::class)->middleware('module.access:master_categories')->name('master.categories');

    Route::get('/master/divisions', Divisions::class)->middleware('module.access:master_divisions')->name('master.divisions');
    Route::get('/master/positions', Positions::class)->middleware('module.access:master_positions')->name('master.positions');

    Route::get('/master/capacity', CapacityConfig::class)->middleware('module.access:master_capacity')->name('master.capacity-config');
    Route::get('/master/ron', RonConfig::class)->middleware('module.access:master_ron')->name('master.ron-config');
    Route::get('/master/cbm-stations', CbmStations::class)->middleware('module.access:master_cbm_stations')->name('master.cbm-stations');

    // Operational
    Route::get('/tools/equipment', Equipment::class)->middleware('module.access:tools_equipment')->name('tools.equipment');
    Route::get('/hr/employees', Employees::class)->middleware('module.access:hr_employees')->name('hr.employees');
    Route::get('/hr/dokumen-pas', DocumentsIndex::class)->middleware('module.access:hr_documents')->name('hr.documents');
    Route::get('/hr/training', Training::class)->middleware('module.access:hr_training')->name('hr.training');
    Route::redirect('/registry/training', '/hr/training');
    Route::get('/modules/workforce', Dashboard::class)->middleware('module.access:workforce_dashboard')->name('modules.workforce-dashboard');
    Route::get('/modules/spd', App\Livewire\Modules\Spd\Index::class)->middleware('module.access:spd')->name('modules.spd');
    Route::get('/modules/spd/{scheduleRequest}/slip', SpdSlipController::class)->middleware(['module.access:spd', 'throttle:downloads'])->name('modules.spd.slip');
    Route::get('/modules/assessment', App\Livewire\Modules\Assessment\Index::class)->middleware('module.access:assessment')->name('modules.assessment');
    Route::get('/registry/{module}', App\Livewire\Modules\Registry\Index::class)->name('registry.index');
    Route::redirect('/modules/aircraft-cleaning/dbi', '/modules/dbi');
    Route::get('/modules/aircraft-cleaning/gci', GeneralInterior::class)->middleware('module.access:cleaning')->name('modules.cleaning.gci');
    Route::get('/modules/aircraft-cleaning/gce', GeneralExterior::class)->middleware('module.access:cleaning')->name('modules.cleaning.gce');
    Route::get('/modules/aircraft-cleaning/lgt', LongGroundTime::class)->middleware('module.access:cleaning')->name('modules.cleaning.lgt');

    // Modules
    Route::get('/modules/jobs', App\Livewire\Modules\JobDesk\Index::class)->middleware('module.access:jobs')->name('modules.jobs');
    Route::get('/modules/leader-attendance', App\Livewire\Modules\Attendance\LeaderDailyCheckin::class)->name('modules.leader-attendance');
    Route::get('/modules/dja', App\Livewire\Modules\DailyJobAssigment\Index::class)->middleware('module.access:dja')->name('modules.dja');
    Route::get('/modules/dja-nsrdi-r00', App\Livewire\Modules\DjaNsrdiR00\Index::class)->middleware('module.access:dja_r00')->name('modules.dja-nsrdi-r00');
    Route::get('/modules/reporting', App\Livewire\Modules\Reporting\Index::class)->middleware('module.access:reporting')->name('modules.reporting');
    Route::get('/modules/daily-report', App\Livewire\Modules\DailyReport\Index::class)->middleware('module.access:daily_report_cbm')->name('modules.daily-report');
    Route::get('/reports/document-accuracy', DocumentAccuracy::class)->middleware('module.access:report_doc_accuracy')->name('reports.document-accuracy');
    Route::get('/reports/lgt', Lgt::class)->middleware('module.access:report_lgt')->name('reports.lgt');
    Route::get('/reports/manpower', Manpower::class)->middleware('module.access:report_manpower')->name('reports.manpower');
    Route::get('/modules/roster', App\Livewire\Modules\Roster\Index::class)->middleware('module.access:roster')->name('modules.roster');
    Route::get('/manual', App\Livewire\Modules\Manual\Index::class)->middleware('module.access:manual')->name('manual.index');
    Route::get('/manual/pdfs/{manualDocument}/view', [ManualPdfController::class, 'view'])->middleware(['module.access:manual', 'throttle:60,1'])->name('manual.pdfs.view');
    Route::get('/manual/pdfs/{manualDocument}/download', [ManualPdfController::class, 'download'])->middleware(['module.access:manual', 'throttle:30,1'])->name('manual.pdfs.download');
    Route::get('/reports/insights', Insights::class)->middleware('module.access:report_insights')->name('reports.insights');
    Route::get('/reports/compliance-quality', ComplianceQuality::class)->middleware('module.access:report_compliance_quality')->name('reports.compliance-quality');
    Route::get('/reports/weekly-production', WeeklyProduction::class)->middleware('module.access:weekly_production')->name('reports.weekly-production');
    Route::get('/reports/kpi-scorecard', KpiScorecard::class)->middleware('module.access:kpi_dashboard')->name('reports.kpi-scorecard');
    Route::get('/reports/monthly', MonthlyReport::class)->middleware('module.access:kpi_dashboard')->name('reports.monthly');
    Route::get('/sync/log', Log::class)->middleware('module.access:sync_log')->name('sync.log');
    Route::get('/master/data/{type}', Entries::class)->middleware('module.access:master_dropdowns')->name('master.data');
    Route::get('/attendance', App\Livewire\Modules\Attendance\Index::class)->middleware('module.access:attendance')->name('attendance.index');
    Route::get('/assets', App\Livewire\Modules\Assets\Index::class)->middleware('module.access:assets')->name('assets.index');
    Route::get('/sources', App\Livewire\Modules\Sources\Index::class)->middleware('module.access:sources')->name('sources.index');
    Route::get('/modules/aircraft-cleaning', Hub::class)->middleware('module.access:cleaning')->name('modules.cleaning.hub');
    Route::get('/modules/lgt', App\Livewire\Modules\Lgt\Index::class)->middleware('module.access:lgt')->name('modules.lgt');
    Route::get('/reports/nsrdi-pivot', NsrdiPivot::class)->middleware('module.access:nsrdi_pivot')->name('reports.nsrdi-pivot');
    Route::get('/kpi', KpiDashboard::class)->middleware('module.access:kpi_dashboard')->name('kpi.dashboard');
    Route::get('/compliance/daily', App\Livewire\Modules\Compliance\Index::class)->middleware('module.access:compliance')->name('compliance.daily');
    Route::get('/modules/cml', App\Livewire\Modules\CmlLog\Index::class)->middleware('module.access:cml')->name('modules.cml');
    Route::get('/modules/cml/pivot', Pivot::class)->middleware('module.access:cml')->name('modules.cml.pivot');
    Route::get('/modules/nsrdi', App\Livewire\Modules\NsrdiLog\Index::class)->middleware('module.access:nsrdi')->name('modules.nsrdi');
    Route::get('/modules/painting/nsrdi', App\Livewire\Modules\NsrdiLog\Index::class)->middleware('module.access:nsrdi')->name('modules.painting.nsrdi');
    Route::get('/modules/painting/daily-report', App\Livewire\Modules\Painting\DailyReport::class)->middleware('module.access:daily_report_painting')->name('modules.painting.daily-report');
    Route::get('/modules/nsrdi-overdue', App\Livewire\Modules\NsrdiOverdue\Index::class)->middleware('module.access:nsrdi_overdue')->name('modules.nsrdi-overdue');
    Route::get('/modules/nsrdi-no-spare', App\Livewire\Modules\NsrdiNoSpare\Index::class)->middleware('module.access:nsrdi_no_spare')->name('modules.nsrdi-no-spare');
    Route::get('/modules/dmi', App\Livewire\Modules\DmiLog\Index::class)->middleware('module.access:dmi')->name('modules.dmi');
    Route::get('/modules/wo', App\Livewire\Modules\WoLog\Index::class)->middleware('module.access:wo')->name('modules.wo');
    Route::get('/modules/stretcher', App\Livewire\Modules\Stretcher\Index::class)->middleware('module.access:stretcher')->name('modules.stretcher.index');
    Route::get('/modules/dbi', App\Livewire\Modules\DailyBeautification\Index::class)->middleware('module.access:dbi')->name('modules.dbi');
    Route::get('/modules/ppo', App\Livewire\Modules\Ppo\Index::class)->middleware('module.access:ppo')->name('modules.ppo');
    Route::get('/modules/transit-check', App\Livewire\Modules\TransitCheck\Index::class)->middleware('module.access:transit_check')->name('modules.transit-check');
    Route::get('/modules/ac-healthy', App\Livewire\Modules\AcHealthy\Index::class)->middleware('module.access:ac_healthy')->name('modules.ac-healthy');
    Route::get('/modules/specialist-project', App\Livewire\Modules\SpecialistProject\Index::class)->middleware('module.access:specialist')->name('modules.specialist');
    Route::get('/modules/specialist-project/export', [App\Http\Controllers\SpecialistDocumentController::class, 'export'])
        ->middleware(['module.access:specialist', 'throttle:exports'])
        ->name('modules.specialist.export');
    Route::get('/modules/specialist-project/{project}/repair-order', [App\Http\Controllers\SpecialistDocumentController::class, 'repairOrder'])
        ->middleware(['module.access:specialist', 'throttle:60,1'])
        ->name('modules.specialist.ro-print');
    Route::get('/modules/specialist-project/{project}/us-tag', [App\Http\Controllers\SpecialistDocumentController::class, 'usTag'])
        ->middleware(['module.access:specialist', 'throttle:60,1'])
        ->name('modules.specialist.us-tag-print');
    Route::get('/modules/fumigation', App\Livewire\Modules\Fumigation\Index::class)->middleware('module.access:fumigation')->name('modules.fumigation');

    // Inspection
    Route::get('/modules/inspection/ac-surveillance', AcSurveillance::class)->middleware('module.access:ac_surveillance')->name('modules.inspection.ac-surveillance');
    Route::get('/modules/inspection/aircraft-condition', AircraftCondition::class)->middleware('module.access:aircraft_condition')->name('modules.inspection.aircraft-condition');
    Route::get('/modules/inspection/acsc/pdf/{id}', AcscPdfReportController::class)->middleware(['module.access:ac_surveillance', 'throttle:exports'])->name('modules.inspection.acsc.pdf');
    Route::get('/modules/inspection/acsc/photo/{photoId}', AcscDefectPhotoController::class)->where('photoId', '[A-Za-z0-9_-]{8,128}')->middleware(['module.access:ac_surveillance', 'throttle:180,1'])->name('modules.inspection.acsc.photo');
    Route::get('/modules/inspection/self-audit', SelfAudit::class)->middleware('module.access:self_audit')->name('modules.inspection.self-audit');
    Route::get('/modules/inspection/self-audit/pdf/{id}', SelfAuditPdfReportController::class)->middleware(['module.access:self_audit', 'throttle:exports'])->name('modules.inspection.self-audit.pdf');
    Route::get('/modules/inspection/self-audit/defect-photo/{defect}/{type?}', SelfAuditDefectPhotoController::class)->whereIn('type', ['open', 'closed'])->middleware(['module.access:self_audit', 'throttle:120,1'])->name('modules.inspection.self-audit.defect-photo');
    Route::get('/modules/inspection/ict-findings', IctFindings::class)->middleware('module.access:ict_findings')->name('modules.inspection.ict-findings');
    Route::get('/modules/inspection/production-surveillance', ProductionSurveillance::class)->middleware('module.access:production_surveillance')->name('modules.inspection.production-surveillance');
    Route::get('/modules/inspection/pn-master', PnMaster::class)->middleware('module.access:pn_master')->name('modules.inspection.pn-master');
    Route::get('/modules/inspection/pn-investigate', PnInvestigate::class)->middleware('module.access:pn_investigate')->name('modules.inspection.pn-investigate');

    Route::get('/modules/capacity', App\Livewire\Modules\Capacity\Index::class)->middleware('module.access:capacity')->name('modules.capacity');
    Route::redirect('/modules/ict/pi', '/modules/inspection/ict-findings?cat=PI')->name('modules.ict-pi');
    Route::redirect('/modules/ict/qaa', '/modules/inspection/ict-findings?cat=QAA')->name('modules.ict-qaa');
    Route::redirect('/modules/ict/tbd', '/modules/inspection/ict-findings?cat=QAA', 301);
    Route::get('/modules/aircraft-cleaning/deep', DeepCleaning::class)->middleware('module.access:cleaning')->name('modules.cleaning.deep');
    Route::get('/modules/aircraft-cleaning/general-cleaning', GeneralCleaning::class)->middleware('module.access:cleaning')->name('modules.cleaning.general-cleaning');
    Route::get('/modules/aircraft-cleaning/general', General::class)->middleware('module.access:cleaning')->name('modules.cleaning.general');
    Route::get('/modules/aircraft-cleaning/interior', Interior::class)->middleware('module.access:cleaning')->name('modules.cleaning.interior');
    Route::get('/modules/aircraft-cleaning/exterior', Exterior::class)->middleware('module.access:cleaning')->name('modules.cleaning.exterior');
    Route::get('/modules/aircraft-cleaning/daily-report', DailyReport::class)->middleware('module.access:daily_report_aiec')->name('modules.cleaning.daily-report');
    Route::get('/modules/aircraft-cleaning/materials', MaterialStock::class)->middleware('module.access:cleaning_materials')->name('modules.cleaning.materials');
    Route::get('/modules/aircraft-cleaning/sync', Sync::class)->middleware('module.access:cleaning')->name('modules.cleaning.sync');
    // old addresses of the cleaning pages (each type used to have its own menu item) land on the hub, never on a 404
    Route::redirect('/modules/aircraft-cleaning/transit', '/modules/aircraft-cleaning?tipe=transit');
    Route::redirect('/modules/aircraft-cleaning/dci', '/modules/aircraft-cleaning?tipe=dci');
    Route::redirect('/modules/aircraft-cleaning/dce', '/modules/aircraft-cleaning?tipe=dce');
    Route::redirect('/modules/cleaning', '/modules/aircraft-cleaning');
    Route::redirect('/modules/aircraft-cleaning/log', '/modules/aircraft-cleaning');
    Route::redirect('/modules/aircraft-cleaning/report', '/modules/aircraft-cleaning/daily-report');
    Route::get('/rotations/{rotation}/view', function (Rotation $rotation) {
        $htmlPath = (string) $rotation->html_path;
        if ($htmlPath === '' && $rotation->pdf_path) {
            return redirect()->route('rotations.pdf', $rotation);
        }

        abort_unless(
            str_starts_with($htmlPath, 'rotations/') && ! str_contains($htmlPath, '..') && Storage::exists($htmlPath),
            404,
            'File rotasi tidak ditemukan.'
        );

        $html = (string) Storage::get($htmlPath);
        if (! str_contains($html, 'cbm-rot-mobile-v1') && str_contains($html, '</head>')) {
            $mobilePatch = <<<'CSS'
<!-- cbm-rot-mobile-v1 -->
<style id="cbm-rot-mobile-v1">
html, body { height: 100% !important; width: 100% !important; }
.excel-shell { height: 100% !important; width: 100% !important; }
.excel-viewport { -webkit-overflow-scrolling: touch; touch-action: pan-x pan-y; }
.excel-bottombar { -webkit-overflow-scrolling: touch; }
@media (max-width: 640px) {
    .excel-topbar { padding: 6px 8px !important; gap: 6px !important; }
    .excel-search { width: 100% !important; }
    .excel-search input { flex: 1 1 auto !important; width: auto !important; min-width: 0 !important; font-size: 16px !important; padding: 6px 9px !important; }
    .excel-controls { width: 100% !important; justify-content: space-between !important; flex-wrap: wrap !important; gap: 6px !important; font-size: 11px !important; }
    .excel-controls input[type="range"] { flex: 1 1 80px !important; width: auto !important; min-width: 64px !important; }
    .excel-btn { padding: 6px 10px !important; font-size: 12px !important; }
    .tab { padding: 8px 14px !important; font-size: 12.5px !important; }
}
</style>
CSS;
            $html = str_replace('</head>', $mobilePatch."\n</head>", $html);
        }

        return response($html)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; img-src data:; form-action 'none'; base-uri 'none'; frame-ancestors 'self'; sandbox allow-scripts allow-modals");
    })->middleware(['module.access:aircraft_rotation', 'throttle:downloads'])->name('rotations.view');
    Route::get('/rotations/{rotation}/pdf', function (Rotation $rotation) {
        $pdfPath = (string) $rotation->pdf_path;

        // On-demand Excel -> PDF conversion for older rotation records without a cached PDF
        if (($pdfPath === '' || ! Storage::exists($pdfPath)) && $rotation->file_path) {
            $srcPath = (string) $rotation->file_path;
            if (str_starts_with($srcPath, 'rotations/') && ! str_contains($srcPath, '..') && Storage::exists($srcPath)) {
                \Illuminate\Support\Facades\Cache::lock("rotation_pdf_convert:{$rotation->id}", 60)->block(30, function () use ($rotation, $srcPath, &$pdfPath): void {
                    $freshPath = (string) ($rotation->fresh()?->pdf_path ?? '');
                    if ($freshPath !== '' && Storage::exists($freshPath)) {
                        $pdfPath = $freshPath;

                        return;
                    }

                    $candidateRel = 'rotations/'.pathinfo($srcPath, PATHINFO_FILENAME).'.pdf';
                    $res = app(RotationPdfConverter::class)->convertExcelToPdf(
                        Storage::path($srcPath),
                        Storage::path($candidateRel)
                    );
                    if ($res['ok'] && Storage::exists($candidateRel)) {
                        $rotation->update(['pdf_path' => $candidateRel]);
                        $pdfPath = $candidateRel;
                    }
                });
            }
        }

        abort_unless(
            str_starts_with($pdfPath, 'rotations/') && ! str_contains($pdfPath, '..') && Storage::exists($pdfPath),
            404,
            'File PDF rotasi belum tersedia.'
        );

        $safeName = (Str::slug((string) $rotation->title) ?: 'aircraft-rotation').'.pdf';
        if (request()->boolean('download')) {
            return Storage::download($pdfPath, $safeName, [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return Storage::response($pdfPath, $safeName, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    })->middleware(['module.access:aircraft_rotation', 'throttle:20,1'])->name('rotations.pdf');
    Route::get('/rotations/{rotation}/download', function (Rotation $rotation) {
        $filePath = (string) $rotation->file_path;
        abort_unless(
            str_starts_with($filePath, 'rotations/') && ! str_contains($filePath, '..') && Storage::exists($filePath),
            404,
            'File rotasi tidak ditemukan.'
        );

        return Storage::download($filePath, basename($filePath), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    })->middleware(['module.access:aircraft_rotation', 'throttle:30,1'])->name('rotations.download');

    Route::get('/modules/aircraft-rotation', App\Livewire\Modules\AircraftRotation\Index::class)->middleware('module.access:aircraft_rotation')->name('modules.aircraft-rotation');
    Route::get('/modules/ac-movement', App\Livewire\Modules\AcMovement\Index::class)->middleware('module.access:ac_movement')->name('modules.ac-movement');

    // Inventory Management System (IMS)
    require __DIR__.'/ims.php';

    // Analitik
    Route::get('/reports/summary', Summary::class)->middleware('module.access:report_summary')->name('reports.summary');
    Route::get('/reports/kpi', Kpi::class)->middleware('module.access:report_kpi')->name('reports.kpi');
    Route::get('/reports/executive', Executive::class)->middleware('module.access:executive_report')->name('reports.executive');
    Route::get('/reports/executive/pdf', ExecutivePdfReportController::class)->middleware(['module.access:executive_report', 'throttle:15,1'])->name('reports.executive.pdf');
    Route::get('/aircraft/history', History::class)->middleware('module.access:aircraft_history')->name('aircraft.history');
    Route::get('/aircraft/history/export/pdf', [AircraftHistoryExportController::class, 'pdf'])->middleware(['module.access:aircraft_history', 'throttle:15,1'])->name('aircraft.history.export.pdf');
    Route::get('/aircraft/history/export/excel', [AircraftHistoryExportController::class, 'excel'])->middleware(['module.access:aircraft_history', 'throttle:15,1'])->name('aircraft.history.export.excel');

    // Sistem & Keamanan
    Route::get('/users', App\Livewire\Users\Index::class)->middleware('module.access:users')->name('users.index');
    Route::get('/roles', App\Livewire\Roles\Index::class)->middleware('module.access:roles')->name('roles.index');
    Route::get('/audit', App\Livewire\AuditTrail\Index::class)->middleware('module.access:audit')->name('audit.index');

    // Lainnya
    Route::get('/documents', Center::class)->middleware('module.access:documents')->name('documents.index');
    Route::get('/documents/task-cards', TaskCards::class)->middleware('module.access:task_cards')->name('documents.task-cards');
    Route::get('/documents/task-cards/{taskCard}/download', function (TaskCard $taskCard) {
        $filePath = (string) $taskCard->file_path;
        abort_unless(
            str_starts_with($filePath, 'task-cards/') && ! str_contains($filePath, '..') && $taskCard->fileExists(),
            404,
            'File task card tidak ditemukan.'
        );

        return Storage::disk('public')->download($filePath, $taskCard->downloadFilename(), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    })->middleware(['module.access:task_cards', 'throttle:30,1'])->name('documents.task-cards.download');
    Route::get('/documents/master', Master::class)->middleware('module.access:documents_master')->name('documents.master');
    Route::get('/documents/{document}/download', function (Document $document) {
        $filePath = (string) $document->file_path;
        abort_unless(
            str_starts_with($filePath, 'documents/') && ! str_contains($filePath, '..') && $document->fileExists(),
            404,
            'File dokumen tidak ditemukan.'
        );

        return Storage::disk('public')->download($filePath, $document->downloadFilename(), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    })->middleware(['module.access:documents', 'throttle:30,1'])->name('documents.download');
    Route::get('/notifications', App\Livewire\Notifications\Index::class)->name('notifications.index');
    Route::get('/force-password-reset', ForcePasswordReset::class)->name('force-password-reset');

    Route::get('/media/drive/{driveId}', MediaProxyController::class)->where('driveId', '[A-Za-z0-9_-]{8,128}')->middleware('throttle:180,1')->name('media.drive');
    Route::post('/uploads/chunk', [ChunkUploadController::class, 'store'])->middleware('throttle:120,1')->name('uploads.chunk');
    Route::post('/import/aircraft-rotation', [ImportController::class, 'aircraftRotation'])->middleware(['module.access:aircraft_rotation,manage', 'throttle:imports'])->name('import.aircraft-rotation');
});

require __DIR__.'/auth.php';
