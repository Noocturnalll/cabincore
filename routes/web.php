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

Route::get('/overview', Overview::class)->middleware(['auth', 'force.password.reset', 'permission:kpi.view'])->name('overview.index');
Route::get('/dashboard', DashboardHub::class)->middleware(['auth', 'force.password.reset'])->name('dashboard');

Route::middleware(['auth', 'force.password.reset'])->group(function () {
    Route::get('/dashboard/export/pdf', [DashboardExportController::class, 'pdf'])->middleware(['permission:kpi.view|menu.analytics', 'throttle:exports'])->name('dashboard.export.pdf');
    Route::get('/dashboard/export/pptx', [DashboardExportController::class, 'pptx'])->middleware(['permission:kpi.view|menu.analytics', 'throttle:imports'])->name('dashboard.export.pptx');
    Route::get('/reports/templates/{type}', [ReportTemplateController::class, 'download'])->middleware(['permission:menu.production|menu.painting|menu.cleaning|kpi.view', 'throttle:exports'])->name('reports.template.download');
    Route::get('/master/ppt-themes', PptThemes::class)->middleware('role:'.RoleHelper::SUPER_ADMIN.'|'.RoleHelper::MANAGER.'|'.RoleHelper::DEPUTY)->name('master.ppt-themes');
    Route::get('/master/rbac-tiers', RoleTiers::class)->middleware('role:'.RoleHelper::SUPER_ADMIN)->name('master.rbac-tiers');
    Route::get('/profile', Index::class)->name('profile.index');

    // Master Data
    Route::get('/master/center', MasterHub::class)->name('master.hub');
    Route::get('/master/approvals', Approvals::class)->name('master.approvals');
    Route::get('/master/ims-stock', ImsStock::class)->name('master.ims-stock');
    Route::get('/master/aocs', Aocs::class)->name('master.aocs');
    Route::get('/master/checklists', Checklists::class)->name('master.checklists');
    Route::get('/master/compliance-kpi', ComplianceKpi::class)->name('master.compliance-kpi');
    Route::get('/master/codes', Codes::class)->name('master.codes');
    Route::get('/master/workshop', Workshop::class)->name('master.workshop');
    Route::get('/master/painting-aiec-capacity', PaintingAiecCapacity::class)->name('master.painting-aiec-capacity');
    Route::get('/master/airports', Airports::class)->middleware('role:'.RoleHelper::SUPER_ADMIN.'|'.RoleHelper::DEPUTY)->name('master.airports');
    Route::get('/master/aircraft', Aircraft::class)->middleware('role:'.RoleHelper::SUPER_ADMIN.'|'.RoleHelper::DEPUTY)->name('master.aircraft');
    Route::get('/master/categories', Categories::class)->middleware('role:'.RoleHelper::SUPER_ADMIN)->name('master.categories');

    Route::middleware(['role:'.RoleHelper::SUPER_ADMIN])->group(function () {
        Route::get('/master/divisions', Divisions::class)->name('master.divisions');
        Route::get('/master/positions', Positions::class)->name('master.positions');
    });

    Route::get('/master/capacity', CapacityConfig::class)->middleware('role:'.implode('|', [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA, RoleHelper::PIC_PAINTING, RoleHelper::PIC_AIEC]))->name('master.capacity-config');
    Route::get('/master/ron', RonConfig::class)->middleware('role:'.RoleHelper::SUPER_ADMIN.'|'.RoleHelper::COD)->name('master.ron-config');
    Route::get('/master/cbm-stations', CbmStations::class)->middleware('role:'.implode('|', [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::PIC_CBM_DEVELOPMENT]))->name('master.cbm-stations');

    // Operational
    Route::get('/tools/equipment', Equipment::class)->middleware('role:'.implode('|', array_merge(['Super Admin', 'Manager', 'Deputy', 'Admin CGK', 'PIC CBM', 'PIC Painting', 'PIC AIEC', 'PIC Supporting', 'PIC Finishing', RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::PIC_CBM_DEVELOPMENT], RoleHelper::KORHUB_ROLES)))->name('tools.equipment');
    Route::get('/hr/employees', Employees::class)->middleware('permission:hr.view')->name('hr.employees');
    Route::get('/hr/dokumen-pas', DocumentsIndex::class)->middleware('permission:registry.pas.view|hr.view|hr.view_all|hr.manage')->name('hr.documents');
    Route::get('/hr/training', Training::class)->middleware('permission:hr.view|workforce.request|workforce.approve|registry.training.view')->name('hr.training');
    Route::redirect('/registry/training', '/hr/training');
    Route::get('/modules/workforce', Dashboard::class)->middleware('permission:kpi.view|hr.view|attendance.view|workforce.request|workforce.approve|menu.production|menu.painting|menu.cleaning|registry.assess_internal.view|registry.assess_hc.view')->name('modules.workforce-dashboard');
    Route::get('/modules/spd', App\Livewire\Modules\Spd\Index::class)->middleware('permission:workforce.request|workforce.approve|hr.view|attendance.view|kpi.view|menu.production|menu.painting|menu.cleaning')->name('modules.spd');
    Route::get('/modules/spd/{scheduleRequest}/slip', SpdSlipController::class)->middleware(['permission:workforce.request|workforce.approve|hr.view|attendance.view|kpi.view|menu.production|menu.painting|menu.cleaning', 'throttle:downloads'])->name('modules.spd.slip');
    Route::get('/modules/assessment', App\Livewire\Modules\Assessment\Index::class)->middleware('permission:workforce.request|workforce.approve|hr.view|attendance.view|kpi.view|registry.assess_internal.view|registry.assess_hc.view|menu.production|menu.painting|menu.cleaning')->name('modules.assessment');
    Route::get('/registry/{module}', App\Livewire\Modules\Registry\Index::class)->name('registry.index');
    Route::redirect('/modules/aircraft-cleaning/dbi', '/modules/dbi');
    Route::get('/modules/aircraft-cleaning/gci', GeneralInterior::class)->middleware('permission:menu.cleaning')->name('modules.cleaning.gci');
    Route::get('/modules/aircraft-cleaning/gce', GeneralExterior::class)->middleware('permission:menu.cleaning')->name('modules.cleaning.gce');
    Route::get('/modules/aircraft-cleaning/lgt', LongGroundTime::class)->middleware('permission:menu.cleaning')->name('modules.cleaning.lgt');

    // Modules
    Route::get('/modules/jobs', App\Livewire\Modules\JobDesk\Index::class)->middleware('permission:menu.production|menu.painting|menu.cleaning|lgt.view|menu.ict|kpi.view')->name('modules.jobs');
    Route::get('/modules/dja', App\Livewire\Modules\DailyJobAssigment\Index::class)->middleware('permission:menu.production')->name('modules.dja');
    Route::get('/modules/dja-nsrdi-r00', App\Livewire\Modules\DjaNsrdiR00\Index::class)->middleware('permission:menu.production')->name('modules.dja-nsrdi-r00');
    Route::get('/modules/reporting', App\Livewire\Modules\Reporting\Index::class)->middleware('permission:menu.production|menu.painting|menu.cleaning')->name('modules.reporting');
    Route::get('/modules/daily-report', App\Livewire\Modules\DailyReport\Index::class)->middleware('permission:menu.production|menu.painting')->name('modules.daily-report');
    Route::get('/reports/document-accuracy', DocumentAccuracy::class)->middleware('permission:kpi.view')->name('reports.document-accuracy');
    Route::get('/reports/lgt', Lgt::class)->middleware('permission:kpi.view')->name('reports.lgt');
    Route::get('/reports/manpower', Manpower::class)->middleware('permission:kpi.view')->name('reports.manpower');
    Route::get('/modules/roster', App\Livewire\Modules\Roster\Index::class)->middleware('permission:kpi.view|hr.view|attendance.view|workforce.request|workforce.approve|menu.production|menu.painting|menu.cleaning')->name('modules.roster');
    Route::get('/manual', App\Livewire\Modules\Manual\Index::class)->name('manual.index');
    Route::get('/manual/pdfs/{manualDocument}/view', [ManualPdfController::class, 'view'])->middleware('throttle:60,1')->name('manual.pdfs.view');
    Route::get('/manual/pdfs/{manualDocument}/download', [ManualPdfController::class, 'download'])->middleware('throttle:30,1')->name('manual.pdfs.download');
    Route::get('/reports/insights', Insights::class)->middleware('permission:kpi.view')->name('reports.insights');
    Route::get('/reports/weekly-production', WeeklyProduction::class)->middleware('permission:kpi.view|menu.production')->name('reports.weekly-production');
    Route::get('/reports/kpi-scorecard', KpiScorecard::class)->middleware('permission:kpi.view')->name('reports.kpi-scorecard');
    Route::get('/reports/monthly', MonthlyReport::class)->middleware('permission:kpi.view')->name('reports.monthly');
    Route::get('/sync/log', Log::class)->name('sync.log');
    Route::get('/master/data/{type}', Entries::class)->name('master.data');
    Route::get('/attendance', App\Livewire\Modules\Attendance\Index::class)->middleware('permission:attendance.view')->name('attendance.index');
    Route::get('/assets', App\Livewire\Modules\Assets\Index::class)->middleware('permission:asset.view')->name('assets.index');
    Route::get('/sources', App\Livewire\Modules\Sources\Index::class)->middleware('permission:sources.view')->name('sources.index');
    Route::get('/modules/aircraft-cleaning', Hub::class)->middleware('permission:menu.cleaning')->name('modules.cleaning.hub');
    Route::get('/modules/lgt', App\Livewire\Modules\Lgt\Index::class)->middleware('permission:lgt.view')->name('modules.lgt');
    Route::get('/reports/nsrdi-pivot', NsrdiPivot::class)->middleware('permission:kpi.view')->name('reports.nsrdi-pivot');
    Route::get('/kpi', KpiDashboard::class)->middleware('permission:kpi.view')->name('kpi.dashboard');
    Route::get('/compliance/daily', App\Livewire\Modules\Compliance\Index::class)->middleware('permission:compliance.view')->name('compliance.daily');
    Route::get('/modules/leader-report', App\Livewire\Modules\LeaderReport\Index::class)->middleware('permission:leader.import')->name('modules.leader-report');
    Route::get('/modules/cml', App\Livewire\Modules\CmlLog\Index::class)->middleware('permission:menu.production')->name('modules.cml');
    Route::get('/modules/cml/pivot', Pivot::class)->middleware('permission:menu.production')->name('modules.cml.pivot');
    Route::get('/modules/nsrdi', App\Livewire\Modules\NsrdiLog\Index::class)->middleware('permission:menu.production|menu.painting')->name('modules.nsrdi');
    Route::get('/modules/painting/nsrdi', App\Livewire\Modules\NsrdiLog\Index::class)->middleware('permission:menu.painting|menu.production')->name('modules.painting.nsrdi');
    Route::get('/modules/painting/daily-report', App\Livewire\Modules\Painting\DailyReport::class)->middleware('permission:menu.painting|menu.production')->name('modules.painting.daily-report');
    Route::get('/modules/nsrdi-overdue', App\Livewire\Modules\NsrdiOverdue\Index::class)->middleware('permission:menu.nsrdi.overdue|menu.nsrdi|menu.production')->name('modules.nsrdi-overdue');
    Route::get('/modules/nsrdi-no-spare', App\Livewire\Modules\NsrdiNoSpare\Index::class)->middleware('permission:menu.nsrdi')->name('modules.nsrdi-no-spare');
    Route::get('/modules/dmi', App\Livewire\Modules\DmiLog\Index::class)->middleware('permission:menu.production')->name('modules.dmi');
    Route::get('/modules/wo', App\Livewire\Modules\WoLog\Index::class)->middleware('permission:menu.production')->name('modules.wo');
    Route::get('/modules/stretcher', App\Livewire\Modules\Stretcher\Index::class)->middleware('permission:menu.production')->name('modules.stretcher.index');
    Route::get('/modules/dbi', App\Livewire\Modules\DailyBeautification\Index::class)->middleware('permission:menu.production')->name('modules.dbi');
    Route::get('/modules/ppo', App\Livewire\Modules\Ppo\Index::class)->middleware('permission:menu.production|menu.painting')->name('modules.ppo');
    Route::get('/modules/transit-check', App\Livewire\Modules\TransitCheck\Index::class)->middleware('permission:menu.production|menu.cleaning')->name('modules.transit-check');
    Route::get('/modules/ac-healthy', App\Livewire\Modules\AcHealthy\Index::class)->middleware('permission:menu.production|menu.cleaning')->name('modules.ac-healthy');
    Route::get('/modules/specialist-project', App\Livewire\Modules\SpecialistProject\Index::class)->middleware('permission:menu.production')->name('modules.specialist');
    Route::get('/modules/fumigation', App\Livewire\Modules\Fumigation\Index::class)->middleware('permission:menu.production|menu.cleaning')->name('modules.fumigation');

    // Inspection
    Route::get('/modules/inspection/ac-surveillance', AcSurveillance::class)->middleware('permission:menu.production|menu.ict|kpi.view')->name('modules.inspection.ac-surveillance');
    Route::get('/modules/inspection/aircraft-condition', AircraftCondition::class)->middleware('permission:menu.production|menu.ict|kpi.view')->name('modules.inspection.aircraft-condition');
    Route::get('/modules/inspection/acsc/pdf/{id}', AcscPdfReportController::class)->middleware(['permission:menu.production|menu.ict|kpi.view', 'throttle:exports'])->name('modules.inspection.acsc.pdf');
    Route::get('/modules/inspection/acsc/photo/{photoId}', AcscDefectPhotoController::class)->whereUuid('photoId')->middleware(['permission:menu.production|menu.ict|kpi.view', 'throttle:60,1'])->name('modules.inspection.acsc.photo');
    Route::get('/modules/inspection/self-audit', SelfAudit::class)->middleware('permission:menu.production|menu.cleaning|menu.painting|kpi.view')->name('modules.inspection.self-audit');
    Route::get('/modules/inspection/self-audit/pdf/{id}', SelfAuditPdfReportController::class)->middleware(['permission:menu.production|menu.cleaning|menu.painting|kpi.view', 'throttle:exports'])->name('modules.inspection.self-audit.pdf');
    Route::get('/modules/inspection/self-audit/defect-photo/{defect}/{type?}', SelfAuditDefectPhotoController::class)->whereIn('type', ['open', 'closed'])->middleware(['permission:menu.production|menu.cleaning|menu.painting|kpi.view', 'throttle:120,1'])->name('modules.inspection.self-audit.defect-photo');
    Route::get('/modules/inspection/ict-findings', IctFindings::class)->middleware('permission:menu.ict|menu.production|kpi.view')->name('modules.inspection.ict-findings');
    Route::get('/modules/inspection/production-surveillance', ProductionSurveillance::class)->middleware('permission:menu.production|menu.cleaning|menu.painting|kpi.view')->name('modules.inspection.production-surveillance');
    Route::get('/modules/inspection/pn-master', PnMaster::class)->middleware('permission:menu.production|kpi.view')->name('modules.inspection.pn-master');
    Route::get('/modules/inspection/pn-investigate', PnInvestigate::class)->middleware('permission:menu.production|kpi.view')->name('modules.inspection.pn-investigate');

    Route::get('/modules/capacity', App\Livewire\Modules\Capacity\Index::class)->middleware('permission:menu.capacity')->name('modules.capacity');
    Route::redirect('/modules/ict/pi', '/modules/inspection/ict-findings?cat=PI')->name('modules.ict-pi');
    Route::redirect('/modules/ict/qaa', '/modules/inspection/ict-findings?cat=QAA')->name('modules.ict-qaa');
    Route::redirect('/modules/ict/tbd', '/modules/inspection/ict-findings?cat=QAA', 301);
    Route::get('/modules/aircraft-cleaning/deep', DeepCleaning::class)->middleware('permission:menu.cleaning')->name('modules.cleaning.deep');
    Route::get('/modules/aircraft-cleaning/general-cleaning', GeneralCleaning::class)->middleware('permission:menu.cleaning')->name('modules.cleaning.general-cleaning');
    Route::get('/modules/aircraft-cleaning/general', General::class)->middleware('permission:menu.cleaning')->name('modules.cleaning.general');
    Route::get('/modules/aircraft-cleaning/interior', Interior::class)->middleware('permission:menu.cleaning')->name('modules.cleaning.interior');
    Route::get('/modules/aircraft-cleaning/exterior', Exterior::class)->middleware('permission:menu.cleaning')->name('modules.cleaning.exterior');
    Route::get('/modules/aircraft-cleaning/daily-report', DailyReport::class)->middleware('permission:menu.cleaning')->name('modules.cleaning.daily-report');
    Route::get('/modules/aircraft-cleaning/materials', MaterialStock::class)->middleware('permission:menu.cleaning|menu.inventory')->name('modules.cleaning.materials');
    Route::get('/modules/aircraft-cleaning/sync', Sync::class)->middleware('permission:menu.cleaning')->name('modules.cleaning.sync');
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

        return response(Storage::get($htmlPath))
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; img-src data:; form-action 'none'; base-uri 'none'; frame-ancestors 'self'; sandbox allow-scripts allow-modals");
    })->middleware(['permission:menu.capacity|menu.capacity.rotation|menu.production', 'throttle:downloads'])->name('rotations.view');
    Route::get('/rotations/{rotation}/pdf', function (Rotation $rotation) {
        $pdfPath = (string) $rotation->pdf_path;

        // On-demand Excel -> PDF conversion for older rotation records without a cached PDF
        if (($pdfPath === '' || ! Storage::exists($pdfPath)) && $rotation->file_path) {
            $srcPath = (string) $rotation->file_path;
            if (str_starts_with($srcPath, 'rotations/') && ! str_contains($srcPath, '..') && Storage::exists($srcPath)) {
                $candidateRel = 'rotations/'.pathinfo($srcPath, PATHINFO_FILENAME).'.pdf';
                $res = app(RotationPdfConverter::class)->convertExcelToPdf(
                    Storage::path($srcPath),
                    Storage::path($candidateRel)
                );
                if ($res['ok'] && Storage::exists($candidateRel)) {
                    $rotation->update(['pdf_path' => $candidateRel]);
                    $pdfPath = $candidateRel;
                }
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
    })->middleware(['permission:menu.capacity|menu.capacity.rotation|menu.production', 'throttle:20,1'])->name('rotations.pdf');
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
    })->middleware(['permission:menu.capacity|menu.capacity.rotation|menu.production', 'throttle:30,1'])->name('rotations.download');

    Route::get('/modules/aircraft-rotation', App\Livewire\Modules\AircraftRotation\Index::class)->middleware('permission:menu.capacity|menu.capacity.rotation|menu.production')->name('modules.aircraft-rotation');
    Route::get('/modules/ac-movement', App\Livewire\Modules\AcMovement\Index::class)->middleware('permission:menu.capacity|menu.capacity.movement|menu.production')->name('modules.ac-movement');

    // Inventory Management System (IMS)
    require __DIR__.'/ims.php';

    // Analitik
    Route::get('/reports/summary', Summary::class)->middleware('permission:menu.analytics')->name('reports.summary');
    Route::get('/reports/kpi', Kpi::class)->middleware('permission:menu.analytics')->name('reports.kpi');
    Route::get('/reports/executive', Executive::class)->middleware('role:'.implode('|', array_merge(['Super Admin', 'Manager', 'PIC CBM', 'PIC Painting', 'PIC AIEC', 'PIC Supporting', 'PIC Finishing', 'Admin CGK', 'COD', RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::PIC_CBM_DEVELOPMENT], RoleHelper::KORHUB_ROLES)))->name('reports.executive');
    Route::get('/reports/executive/pdf', ExecutivePdfReportController::class)->middleware(['role:'.implode('|', array_merge(['Super Admin', 'Manager', 'PIC CBM', 'PIC Painting', 'PIC AIEC', 'PIC Supporting', 'PIC Finishing', 'Admin CGK', 'COD', RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::PIC_CBM_DEVELOPMENT], RoleHelper::KORHUB_ROLES)), 'throttle:15,1'])->name('reports.executive.pdf');
    $aircraftHistoryMiddleware = 'role_or_permission:'.implode('|', array_unique(array_merge(RoleHelper::AIRCRAFT_HISTORY_ROLES, ['menu.aircraft_history'])));
    Route::get('/aircraft/history', History::class)->middleware($aircraftHistoryMiddleware)->name('aircraft.history');
    Route::get('/aircraft/history/export/pdf', [AircraftHistoryExportController::class, 'pdf'])->middleware([$aircraftHistoryMiddleware, 'throttle:15,1'])->name('aircraft.history.export.pdf');
    Route::get('/aircraft/history/export/excel', [AircraftHistoryExportController::class, 'excel'])->middleware([$aircraftHistoryMiddleware, 'throttle:15,1'])->name('aircraft.history.export.excel');

    // Sistem & Keamanan
    Route::get('/users', App\Livewire\Users\Index::class)->middleware('role:'.RoleHelper::SUPER_ADMIN)->name('users.index');
    Route::get('/roles', App\Livewire\Roles\Index::class)->middleware('role:'.RoleHelper::SUPER_ADMIN)->name('roles.index');
    Route::get('/audit', App\Livewire\AuditTrail\Index::class)->middleware('role:Super Admin|Manager|'.RoleHelper::PEMBINA)->name('audit.index');

    // Lainnya
    Route::get('/documents', Center::class)->name('documents.index');
    Route::get('/documents/task-cards', TaskCards::class)->middleware('permission:documents.view|menu.production')->name('documents.task-cards');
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
    })->middleware(['permission:documents.view|menu.production', 'throttle:30,1'])->name('documents.task-cards.download');
    Route::get('/documents/master', Master::class)->middleware('role:'.RoleHelper::SUPER_ADMIN)->name('documents.master');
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
    })->middleware('throttle:30,1')->name('documents.download');
    Route::get('/notifications', App\Livewire\Notifications\Index::class)->name('notifications.index');
    Route::get('/force-password-reset', ForcePasswordReset::class)->name('force-password-reset');

    Route::post('/uploads/chunk', [ChunkUploadController::class, 'store'])->name('uploads.chunk');
    Route::post('/import/aircraft-rotation', [ImportController::class, 'aircraftRotation'])->middleware(['permission:menu.capacity', 'throttle:imports'])->name('import.aircraft-rotation');
});

require __DIR__.'/auth.php';
