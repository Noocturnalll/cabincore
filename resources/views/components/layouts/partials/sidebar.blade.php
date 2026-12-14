    @php
        $u = auth()->user();
        $RH = \App\Helpers\RoleHelper::class;

        // 1. Main
        $canOverview = (bool) $u?->can('kpi.view');
        $canAircraftHistory = Route::has('aircraft.history') && $u && (
            $u->hasAnyRole(array_unique($RH::AIRCRAFT_HISTORY_ROLES))
            || $u->can('menu.aircraft_history')
        );

        // 2. Production
        $canJobDesk = (bool) $u?->canAny(['menu.production', 'menu.painting', 'menu.cleaning', 'lgt.view', 'menu.ict', 'kpi.view']);
        $canDja = (bool) $u?->can('menu.production');
        $canDjaNsrdiR00 = (bool) $u?->can('menu.production');
        $canCml = (bool) $u?->can('menu.production');
        $canNsrdi = (bool) $u?->canAny(['menu.production', 'menu.painting']);
        $canWo = (bool) $u?->can('menu.production');
        $canPpo = (bool) $u?->canAny(['menu.production', 'menu.painting']);
        $canFumigation = (bool) $u?->canAny(['menu.production', 'menu.cleaning']);
        $canDmi = (bool) $u?->can('menu.production');
        $canStretcher = (bool) $u?->can('menu.production');
        $canDbi = (bool) $u?->can('menu.production');
        $canLgt = (bool) $u?->can('lgt.view');
        $canCleaning = (bool) $u?->can('menu.cleaning');
        $canAcHealthy = (bool) $u?->canAny(['menu.production', 'menu.cleaning']);
        $canTransitCheck = (bool) $u?->canAny(['menu.production', 'menu.cleaning']);
        $canSpecialist = (bool) $u?->can('menu.production');
        $canAcMovement = (bool) $u?->canAny(['menu.capacity', 'menu.capacity.movement', 'menu.production']);
        $canAircraftRotation = (bool) $u?->canAny(['menu.capacity', 'menu.capacity.rotation', 'menu.production']);
        $canReporting = (bool) $u?->canAny(['menu.production', 'menu.painting', 'menu.cleaning']);
        $canDailyReportCbm = (bool) $u?->canAny(['menu.production', 'menu.painting']);
        $canDailyReportAiec = (bool) $u?->can('menu.cleaning');
        $canDailyReportPainting = (bool) $u?->canAny(['menu.painting', 'menu.production']);
        $canDailyReportGroup = $canDailyReportCbm || $canDailyReportAiec || $canDailyReportPainting;
        $canLeaderReport = (bool) $u?->can('leader.import');
        $canNsrdiOverdue = (bool) $u?->canAny(['menu.nsrdi.overdue', 'menu.nsrdi', 'menu.production']);
        $canNsrdiNoSpare = (bool) $u?->can('menu.nsrdi');
        $canNsrdiPivot = (bool) $u?->can('kpi.view');
        $canProductionGroup = $canJobDesk || $canDja || $canDjaNsrdiR00 || $canCml || $canNsrdi || $canWo
            || $canPpo || $canFumigation || $canDmi || $canStretcher || $canDbi
            || $canLgt || $canCleaning || $canAcHealthy || $canTransitCheck || $canSpecialist
            || $canAcMovement || $canAircraftRotation || $canReporting || $canDailyReportGroup
            || $canLeaderReport || $canNsrdiOverdue || $canNsrdiNoSpare || $canNsrdiPivot;

        // 3. Inspection
        $canInspAcSurveillance = (bool) $u?->canAny(['menu.production', 'menu.ict', 'kpi.view']);
        $canInspAircraftCondition = (bool) $u?->canAny(['menu.production', 'menu.ict', 'kpi.view']);
        $canInspSelfAudit = (bool) $u?->canAny(['menu.production', 'menu.cleaning', 'menu.painting', 'kpi.view']);
        $canInspIctFindings = (bool) $u?->canAny(['menu.ict', 'menu.production', 'kpi.view']);
        $canInspProdSurveillance = (bool) $u?->canAny(['menu.production', 'menu.cleaning', 'menu.painting', 'kpi.view']);
        $canInspPnMaster = (bool) $u?->canAny(['menu.production', 'kpi.view']);
        $canInspPnInvestigate = (bool) $u?->canAny(['menu.production', 'kpi.view']);
        $canInspectionGroup = $canInspAcSurveillance || $canInspAircraftCondition || $canInspSelfAudit || $canInspIctFindings
            || $canInspProdSurveillance || $canInspPnMaster || $canInspPnInvestigate;

        // 4. Development
        $canWorkforceDashboard = (bool) $u?->canAny(['kpi.view', 'hr.view', 'attendance.view', 'workforce.request', 'workforce.approve', 'menu.production', 'menu.painting', 'menu.cleaning', 'registry.assess_internal.view', 'registry.assess_hc.view']);
        $canEmployees = (bool) $u?->can('hr.view');
        $canAttendance = (bool) $u?->can('attendance.view');
        $canTraining = (bool) $u?->canAny(['registry.training.view', 'hr.view', 'workforce.request', 'workforce.approve']);
        $canSpd = (bool) $u?->canAny(['workforce.request', 'workforce.approve', 'hr.view', 'attendance.view', 'kpi.view', 'menu.production', 'menu.painting', 'menu.cleaning']);
        $canHrDocuments = (bool) $u?->canAny(['registry.pas.view', 'hr.view', 'hr.view_all', 'hr.manage']);
        $canDevGaSub = $canWorkforceDashboard || $canEmployees || $canAttendance || $canTraining || $canSpd || $canHrDocuments;

        $canAssessment = (bool) $u?->canAny(['workforce.request', 'workforce.approve', 'hr.view', 'attendance.view', 'kpi.view', 'registry.assess_internal.view', 'registry.assess_hc.view', 'menu.production', 'menu.painting', 'menu.cleaning']);
        $canEmployeeForms = (bool) $u?->can('registry.form.view');
        $canOrgAssessSub = $canAssessment || $canEmployeeForms;

        $canRoster = (bool) $u?->canAny(['kpi.view', 'hr.view', 'attendance.view', 'workforce.request', 'workforce.approve', 'menu.production', 'menu.painting', 'menu.cleaning']);
        $canCapacity = (bool) $u?->can('menu.capacity');
        $canCapPlanSub = $canRoster || $canCapacity;
        $canDevelopmentGroup = $canDevGaSub || $canOrgAssessSub || $canCapPlanSub;

        // 5. Supporting
        $canIms = (bool) ($u && $u->can('menu.inventory') && $u->can('ims.catalog.view'));
        $canAssets = (bool) $u?->can('asset.view');
        $canToolsEquipment = (bool) $u?->hasAnyRole(array_merge([
            $RH::SUPER_ADMIN, $RH::MANAGER, $RH::DEPUTY, $RH::ADMIN_CGK,
            $RH::PIC_CBM, $RH::PIC_PAINTING, $RH::PIC_AIEC, $RH::PIC_SUPPORTING, $RH::PIC_FINISHING,
            $RH::PEMBINA, $RH::PIC_CBM_PRODUCTION, $RH::PIC_CBM_DEVELOPMENT,
        ], $RH::KORHUB_ROLES));
        $canCompliance = (bool) $u?->can('compliance.view');
        $canSupportingGroup = $canIms || $canAssets || $canToolsEquipment || $canCompliance;

        // 6. Analytics & Reporting
        $canWeeklyProduction = (bool) $u?->canAny(['kpi.view', 'menu.production']);
        $canExecutiveReport = (bool) $u?->hasAnyRole(array_merge([
            $RH::SUPER_ADMIN, $RH::MANAGER, $RH::PIC_CBM, $RH::PIC_PAINTING,
            $RH::PIC_AIEC, $RH::PIC_SUPPORTING, $RH::PIC_FINISHING, $RH::ADMIN_CGK, $RH::COD,
            $RH::PEMBINA, $RH::PIC_CBM_PRODUCTION, $RH::PIC_CBM_DEVELOPMENT,
        ], $RH::KORHUB_ROLES));
        $canReportKpi = (bool) $u?->can('menu.analytics');
        $canReportSummary = (bool) $u?->can('menu.analytics');
        $canReportDocAccuracy = (bool) $u?->can('kpi.view');
        $canReportLgt = (bool) $u?->can('kpi.view');
        $canReportManpower = (bool) $u?->can('kpi.view');
        $canReportInsights = (bool) $u?->can('kpi.view');
        $canSyncLog = (bool) $u?->hasAnyRole([$RH::SUPER_ADMIN, ...$RH::COD_DESK]);
        $canAnalyticsGroup = $canWeeklyProduction || $canExecutiveReport || $canReportKpi
            || $canReportSummary || $canReportDocAccuracy || $canReportLgt
            || $canReportManpower || $canReportInsights || $canSyncLog;

        // 7. Master Data
        $canMasterHub = (bool) ($u && (
            $u->hasAnyRole([$RH::SUPER_ADMIN, $RH::MANAGER, $RH::DEPUTY, $RH::PEMBINA])
            || $u->canAny(['master.system.view', 'master.airports.view', 'master.aircraft.view', 'master.capacity.view', 'master.divisions.view', 'master.positions.view', 'master.categories.view'])
        ));
        $canMasterApprovals = (bool) ($u && (
            $u->hasAnyRole([$RH::SUPER_ADMIN, $RH::MANAGER, $RH::DEPUTY, $RH::PEMBINA])
            || $u->canAny(['security.roles.view', 'master.system.view'])
        ));
        $canMasterAocs = (bool) ($u && (
            $u->hasAnyRole([$RH::SUPER_ADMIN, $RH::MANAGER, $RH::DEPUTY])
            || $u->canAny(['master.aircraft.view', 'master.system.view'])
        ));
        $canMasterAirports = (bool) $u?->hasAnyRole([$RH::SUPER_ADMIN, $RH::DEPUTY]);
        $canMasterCbmStations = (bool) $u?->hasAnyRole([$RH::SUPER_ADMIN, $RH::MANAGER, $RH::DEPUTY, $RH::PEMBINA, $RH::PIC_CBM_PRODUCTION, $RH::PIC_CBM_DEVELOPMENT]);
        $canMasterAircraft = (bool) $u?->hasAnyRole([$RH::SUPER_ADMIN, $RH::DEPUTY]);
        $canMasterChecklists = (bool) ($u && (
            $u->hasAnyRole([$RH::SUPER_ADMIN, $RH::MANAGER, $RH::DEPUTY, $RH::PEMBINA, $RH::PIC_CBM_PRODUCTION])
            || $u->can('master.system.view')
        ));
        $canMasterComplianceCodes = (bool) ($u && (
            $u->hasAnyRole([$RH::SUPER_ADMIN, $RH::MANAGER, $RH::DEPUTY, $RH::PEMBINA])
            || $u->can('master.system.view')
        ));
        $canMasterWorkshop = (bool) ($u && (
            $u->hasAnyRole([$RH::SUPER_ADMIN, $RH::MANAGER, $RH::DEPUTY, $RH::PEMBINA, $RH::PIC_CBM_PRODUCTION])
            || $u->can('master.system.view')
            || app(\App\Services\ApprovalMatrixService::class)->can($u, \App\Models\ApprovalAssignment::CAP_IMS_STOCK_SPECIALIST)
        ));
        $canMasterCategories = (bool) $u?->hasRole($RH::SUPER_ADMIN);
        $canMasterDivisions = (bool) $u?->hasRole($RH::SUPER_ADMIN);
        $canMasterPositions = (bool) $u?->hasRole($RH::SUPER_ADMIN);
        $canMasterCapacityConfig = (bool) $u?->hasAnyRole([$RH::SUPER_ADMIN, $RH::MANAGER, $RH::DEPUTY, $RH::PEMBINA, $RH::PIC_PAINTING, $RH::PIC_AIEC]);
        $canMasterRonConfig = (bool) $u?->hasAnyRole([$RH::SUPER_ADMIN, $RH::COD]);
        $canSources = (bool) $u?->can('sources.view');
        $canMasterDropdowns = (bool) ($u && (
            $u->can('master.hold_reason.view')
            || $u->can('master.system.view')
            || $u->hasAnyRole([$RH::SUPER_ADMIN, $RH::MANAGER, $RH::DEPUTY])
        ));
        $canMasterGroup = $canMasterHub || $canMasterApprovals || $canMasterAocs || $canMasterAirports
            || $canMasterCbmStations || $canMasterAircraft || $canMasterChecklists || $canMasterComplianceCodes
            || $canMasterWorkshop || $canMasterCategories || $canMasterDivisions || $canMasterPositions
            || $canMasterCapacityConfig || $canMasterRonConfig || $canSources || $canMasterDropdowns;

        // 8. System & Security
        $canUsers = (bool) $u?->hasRole($RH::SUPER_ADMIN);
        $canRoles = (bool) $u?->hasRole($RH::SUPER_ADMIN);
        $canRbacTiers = Route::has('master.rbac-tiers') && (bool) $u?->hasRole($RH::SUPER_ADMIN);
        $canPptThemes = Route::has('master.ppt-themes') && (bool) $u?->hasAnyRole([$RH::SUPER_ADMIN, $RH::MANAGER, $RH::DEPUTY]);
        $canAudit = (bool) $u?->hasAnyRole([$RH::SUPER_ADMIN, $RH::MANAGER, $RH::PEMBINA]);
        $canSecurityGroup = $canUsers || $canRoles || $canRbacTiers || $canPptThemes || $canAudit;

        // 9. Documents & Profile
        $canDocumentsCenter = (bool) $u?->can('documents.view');
        $canTaskCards = (bool) ($u && ($u->can('documents.view') || $u->can('menu.production')));
        $canDocumentsMaster = (bool) $u?->hasRole($RH::SUPER_ADMIN);
        $canProfile = (bool) $u?->can('profile.view');
        $canDocsProfileGroup = $canDocumentsCenter || $canTaskCards || $canDocumentsMaster || $canProfile;

        $canOpsSection = $canProductionGroup || $canInspectionGroup || $canDevelopmentGroup || $canSupportingGroup || $canAnalyticsGroup;
        $canAdminSection = $canMasterGroup || $canSecurityGroup || $canDocsProfileGroup;
    @endphp
    <aside id="cbm-sidebar" class="cbm-sidebar">

        {{-- Header --}}
        <div class="cbm-sidebar-header">
            <a href="{{ route('dashboard') }}" wire:navigate class="cbm-sidebar-logo" aria-label="Dashboard">
                <img src="{{ asset('images/lion-logo.png') }}" alt="Logo Lion" width="40" height="40">
            </a>
            <div class="cbm-sidebar-brand">
                <div class="cbm-sidebar-brand-name"><span>Cluster Cabin</span><span class="accent">Maintenance</span></div>
                <div class="cbm-sidebar-brand-sub">Batam Aero Technic</div>
            </div>
            <button type="button" class="cbm-sidebar-toggle-btn" onclick="cbmToggleSidebar()" aria-label="Collapse sidebar" title="Collapse sidebar">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2" ry="2"/>
                    <line x1="9" x2="9" y1="3" y2="21"/>
                    <path d="m14 9-3 3 3 3"/>
                </svg>
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="cbm-sidebar-nav" style="padding-bottom: 2rem;">

            {{-- 1. UTAMA (Overview & Dashboard terpisah) --}}
            <div class="cbm-nav-section-label">Main</div>
            @if($canOverview)
            <a href="{{ route('overview.index') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('overview.index') ? 'cbm-active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                    <path fill-rule="evenodd" d="M3 6a3 3 0 013-3h2.25a3 3 0 013 3v2.25a3 3 0 01-3 3H6a3 3 0 01-3-3V6zm9.75 0a3 3 0 013-3H18a3 3 0 013 3v2.25a3 3 0 01-3 3h-2.25a3 3 0 01-3-3V6zM3 15.75a3 3 0 013-3h2.25a3 3 0 013 3V18a3 3 0 01-3 3H6a3 3 0 01-3-3v-2.25zm9.75 0a3 3 0 013-3H18a3 3 0 013 3V18a3 3 0 01-3 3h-2.25a3 3 0 01-3-3v-2.25z" clip-rule="evenodd" />
                </svg>
                Overview
            </a>
            @endif
            <a href="{{ route('dashboard') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs(['dashboard', 'kpi.dashboard', 'reports.kpi-scorecard', 'reports.monthly']) ? 'cbm-active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M11.47 3.84a.75.75 0 011.06 0l8.69 8.69a.75.75 0 101.06-1.06l-8.689-8.69a2.25 2.25 0 00-3.182 0l-8.69 8.69a.75.75 0 001.061 1.06l8.69-8.69z" />
                    <path d="M12 5.432l8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 01-.75-.75v-4.5a.75.75 0 00-.75-.75h-3a.75.75 0 00-.75.75V21a.75.75 0 01-.75.75H5.625a1.875 1.875 0 01-1.875-1.875v-6.198a2.29 2.29 0 00.091-.086L12 5.43z" />
                </svg>
                Dashboard
            </a>
            @if($canAircraftHistory)
            <a href="{{ route('aircraft.history') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('aircraft.history') ? 'cbm-active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M3.478 2.405a.75.75 0 00-.926.94l2.432 7.905H13.5a.75.75 0 010 1.5H4.984l-2.432 7.905a.75.75 0 00.926.94 60.519 60.519 0 0018.445-8.986.75.75 0 000-1.218A60.517 60.517 0 003.478 2.405z" />
                </svg>
                Aircraft History
            </a>
            @endif

            @if($canOpsSection)
            <div class="cbm-nav-section-label" style="margin-top: .75rem;">Operations &amp; Management</div>
            @endif

            {{-- 2. PRODUCTION --}}
            @if($canProductionGroup)
            <div x-data="{ open: {{ request()->routeIs(['modules.jobs', 'modules.dja', 'modules.dja-nsrdi-r00', 'modules.cml', 'modules.nsrdi', 'modules.painting.*', 'modules.dmi', 'modules.wo', 'modules.fumigation', 'modules.stretcher.*', 'modules.dbi', 'modules.reporting', 'modules.daily-report', 'modules.lgt', 'modules.leader-report', 'modules.nsrdi-overdue', 'modules.nsrdi-no-spare', 'reports.nsrdi-pivot', 'modules.ppo', 'modules.transit-check', 'modules.ac-healthy', 'modules.specialist', 'modules.ac-movement', 'modules.aircraft-rotation', 'modules.cleaning.*']) ? 'true' : 'false' }} }">
                <button type="button" @click="open = !open" class="cbm-nav-item {{ request()->routeIs(['modules.jobs', 'modules.dja', 'modules.dja-nsrdi-r00', 'modules.cml', 'modules.nsrdi', 'modules.painting.*', 'modules.dmi', 'modules.wo', 'modules.fumigation', 'modules.stretcher.*', 'modules.dbi', 'modules.reporting', 'modules.daily-report', 'modules.lgt', 'modules.leader-report', 'modules.nsrdi-overdue', 'modules.nsrdi-no-spare', 'reports.nsrdi-pivot', 'modules.ppo', 'modules.transit-check', 'modules.ac-healthy', 'modules.specialist', 'modules.ac-movement', 'modules.aircraft-rotation', 'modules.cleaning.*']) ? 'cbm-active' : '' }}" style="justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: .75rem; min-width: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M2 20a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8l-7 5V8l-7 5V4a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M17 18h1"/><path d="M12 18h1"/><path d="M7 18h1"/></svg>
                        <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Production</span>
                    </div>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1rem; height: 1rem; flex-shrink: 0; transition: transform 0.2s ease;" :style="{ transform: open ? 'rotate(180deg)' : 'rotate(0deg)' }">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
                <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:leave="transition ease-in duration-150" style="margin-left: 1rem; padding-left: .75rem; border-left: 1.5px solid var(--cbm-card-border, rgba(255,255,255,.08)); margin-top: 0.25rem; display: flex; flex-direction: column; gap: 0.2rem;">
                    @if($canJobDesk)
                    <a href="{{ route('modules.jobs') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.jobs') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M7.5 5.25a3 3 0 013-3h3a3 3 0 013 3v.205c.933.085 1.857.197 2.774.334 1.454.218 2.476 1.483 2.476 2.917v3.033c0 1.211-.734 2.352-1.936 2.752A24.726 24.726 0 0112 15.75c-2.73 0-5.36-.442-7.814-1.259-1.202-.4-1.936-1.541-1.936-2.752V8.706c0-1.434 1.022-2.7 2.476-2.917A48.814 48.814 0 017.5 5.455V5.25zm7.5 0v.09a49.488 49.488 0 00-6 0v-.09a1.5 1.5 0 011.5-1.5h3a1.5 1.5 0 011.5 1.5zm-3 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" /><path d="M3 18.4v-2.796a4.3 4.3 0 00.713.31A26.226 26.226 0 0012 17.25c2.892 0 5.68-.468 8.287-1.335.252-.084.49-.189.713-.311V18.4c0 1.452-1.047 2.728-2.523 2.923-2.12.282-4.282.427-6.477.427a49.19 49.19 0 01-6.477-.427C4.047 21.128 3 19.852 3 18.4z" /></svg>
                        Job
                    </a>
                    @endif
                    @if($canDja)
                    <a href="{{ route('modules.dja') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.dja') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M7.502 6h7.128A3.375 3.375 0 0117.75 9.124v10.126A3.375 3.375 0 0114.375 22.5H7.5A3.375 3.375 0 014.125 19.25V9.124A3.375 3.375 0 017.502 6zm.373 5.25a.75.75 0 000 1.5h6.75a.75.75 0 000-1.5H7.875zm0 3.75a.75.75 0 000 1.5h6.75a.75.75 0 000-1.5H7.875zm0 3.75a.75.75 0 000 1.5h4.5a.75.75 0 000-1.5h-4.5z" clip-rule="evenodd" /><path d="M14.25 5.25a5.23 5.23 0 00-1.279-3.434 9.768 9.768 0 016.963 6.963A5.23 5.23 0 0016.5 7.5h-1.875a.375.375 0 01-.375-.375V5.25z" /></svg>
                        DJA
                    </a>
                    @endif
                    @if($canDjaNsrdiR00)
                    <a href="{{ route('modules.dja-nsrdi-r00') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.dja-nsrdi-r00') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M6.75 2.25A.75.75 0 017.5 3v1.5h9V3A.75.75 0 0118 3v1.5h.75a3 3 0 013 3v11.25a3 3 0 01-3 3H5.25a3 3 0 01-3-3V7.5a3 3 0 013-3H6V3a.75.75 0 01.75-.75zm13.5 9H3.75v7.5a1.5 1.5 0 001.5 1.5h13.5a1.5 1.5 0 001.5-1.5v-7.5z" clip-rule="evenodd" /></svg>
                        DJA NSRDI R00
                    </a>
                    @endif
                    @if($canCml)
                    <a href="{{ route('modules.cml') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.cml*') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M11.25 4.533A9.707 9.707 0 006 3a9.735 9.735 0 00-3.25.555.75.75 0 00-.5.707v14.25a.75.75 0 001 .707A8.237 8.237 0 016 18.75c1.995 0 3.823.707 5.25 1.886V4.533zM12.75 20.636A8.214 8.214 0 0118 18.75c.966 0 1.89.166 2.75.47a.75.75 0 001-.708V4.262a.75.75 0 00-.5-.707A9.735 9.735 0 0018 3a9.707 9.707 0 00-5.25 1.533v16.103z" /></svg>
                        CML
                    </a>
                    @endif
                    @if($canNsrdi)
                    <a href="{{ route('modules.nsrdi') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.nsrdi') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M5.25 2.25a3 3 0 00-3 3v4.318a3 3 0 00.879 2.121l9.58 9.581c.92.92 2.39.92 3.31 0l5.879-5.879a2.34 2.34 0 000-3.31l-9.58-9.581A3 3 0 0010.182 2.25H5.25zM7.5 6a1.5 1.5 0 100 3 1.5 1.5 0 000-3z" clip-rule="evenodd" /></svg>
                        NSRDI
                    </a>
                    @endif
                    @if($canWo)
                    <a href="{{ route('modules.wo') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.wo') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/></svg>
                        WO
                    </a>
                    @endif
                    @if($canPpo)
                    <a href="{{ route('modules.ppo') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.ppo') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12.75 12.75a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM7.5 15.75a.75.75 0 100-1.5.75.75 0 000 1.5zM8.25 17.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM9.75 15.75a.75.75 0 100-1.5.75.75 0 000 1.5zM10.5 17.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM12 15.75a.75.75 0 100-1.5.75.75 0 000 1.5zM12.75 17.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM14.25 15.75a.75.75 0 100-1.5.75.75 0 000 1.5zM15 17.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM16.5 15.75a.75.75 0 100-1.5.75.75 0 000 1.5zM15 12.75a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM16.5 13.5a.75.75 0 100-1.5.75.75 0 000 1.5z" /><path fill-rule="evenodd" d="M6.75 2.25A.75.75 0 017.5 3v1.5h9V3A.75.75 0 0118 3v1.5h.75a3 3 0 013 3v11.25a3 3 0 01-3 3H5.25a3 3 0 01-3-3V7.5a3 3 0 013-3H6V3a.75.75 0 01.75-.75zm13.5 9a1.5 1.5 0 00-1.5-1.5H5.25a1.5 1.5 0 00-1.5 1.5v7.5a1.5 1.5 0 001.5 1.5h13.5a1.5 1.5 0 001.5-1.5v-7.5z" clip-rule="evenodd" /></svg>
                        PPO &bull; Paint Peel Off
                    </a>
                    @endif
                    @if($canFumigation)
                    <a href="{{ route('modules.fumigation') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.fumigation') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12.516 2.17a.75.75 0 00-1.032 0 11.209 11.209 0 01-7.877 3.08.75.75 0 00-.722.515A12.74 12.74 0 002.25 9.75c0 5.942 4.064 10.933 9.563 12.348a.749.749 0 00.374 0c5.499-1.415 9.563-6.406 9.563-12.348 0-1.39-.223-2.73-.635-3.985a.75.75 0 00-.722-.516l-.143.001c-2.996 0-5.717-1.17-7.734-3.08zm3.094 8.016a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" /></svg>
                        Fumigation WO
                    </a>
                    @endif
                    @if($canDmi)
                    <a href="{{ route('modules.dmi') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.dmi') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 7.5V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h3.5"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h5"/><circle cx="16" cy="16" r="6"/><path d="M16 14v2l1.5 1"/></svg>
                        DMI
                    </a>
                    @endif
                    @if($canStretcher)
                    <a href="{{ route('modules.stretcher.index') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.stretcher.*') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M7.5 3.75A1.5 1.5 0 006 5.25v1.5a1.5 1.5 0 001.5 1.5h9A1.5 1.5 0 0018 6.75v-1.5A1.5 1.5 0 0016.5 3.75h-9zm-3 4.5A2.25 2.25 0 002.25 10.5v8.25A2.25 2.25 0 004.5 21h15a2.25 2.25 0 002.25-2.25V10.5A2.25 2.25 0 0019.5 8.25h-15zm8.25 3.75a.75.75 0 00-1.5 0v1.5h-1.5a.75.75 0 000 1.5h1.5v1.5a.75.75 0 001.5 0v-1.5h1.5a.75.75 0 000-1.5h-1.5v-1.5z" clip-rule="evenodd" /></svg>
                        Stretcher Records
                    </a>
                    @endif
                    @if($canDbi)
                    <a href="{{ route('modules.dbi') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.dbi') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" /></svg>
                        DBI
                    </a>
                    @endif
                    @if($canLgt)
                    <a href="{{ route('modules.lgt') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.lgt') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25zM12.75 6a.75.75 0 00-1.5 0v6c0 .414.336.75.75.75h4.5a.75.75 0 000-1.5h-3.75V6z" clip-rule="evenodd" /></svg>
                        LGT
                    </a>
                    @endif
                    @if($canCleaning)
                    <a href="{{ route('modules.cleaning.deep') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.cleaning.deep') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12 2.25c-.414 0-.75.336-.75.75v2.25a.75.75 0 001.5 0V3a.75.75 0 00-.75-.75zm-6.364 3.386a.75.75 0 00-1.06 1.06l1.591 1.592a.75.75 0 001.06-1.06L5.636 5.636zm12.728 0a.75.75 0 00-1.06 0l-1.591 1.592a.75.75 0 001.06 1.06l1.591-1.592a.75.75 0 000-1.06zm-6.364 4.114a4.5 4.5 0 100 9 4.5 4.5 0 000-9zM3 12a.75.75 0 01.75-.75h2.25a.75.75 0 010 1.5H3.75A.75.75 0 013 12zm14.25 0a.75.75 0 01.75-.75h2.25a.75.75 0 010 1.5H18a.75.75 0 01-.75-.75zm-10.773 4.773a.75.75 0 00-1.06 1.06l1.591 1.591a.75.75 0 101.06-1.06l-1.591-1.591zm9.546 0a.75.75 0 00-1.06 0l-1.591 1.591a.75.75 0 101.06 1.06l1.591-1.591a.75.75 0 000-1.06zM12 18a.75.75 0 01.75.75v2.25a.75.75 0 01-1.5 0v-2.25A.75.75 0 0112 18z" clip-rule="evenodd" /></svg>
                        Deep Cleaning
                    </a>
                    <a href="{{ route('modules.cleaning.general-cleaning') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.cleaning.general-cleaning') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M3 6.75A.75.75 0 013.75 6h16.5a.75.75 0 010 1.5H3.75A.75.75 0 013 6.75zM3 12a.75.75 0 01.75-.75h16.5a.75.75 0 010 1.5H3.75A.75.75 0 013 12zm0 5.25a.75.75 0 01.75-.75h16.5a.75.75 0 010 1.5H3.75a.75.75 0 01-.75-.75z" clip-rule="evenodd" /></svg>
                        General Cleaning
                    </a>
                    <a href="{{ route('modules.cleaning.hub') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.cleaning.hub') && !request()->has('tipe') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M2.625 6.75a1.125 1.125 0 112.25 0 1.125 1.125 0 01-2.25 0zm4.875 0A.75.75 0 018.25 6h12a.75.75 0 010 1.5h-12a.75.75 0 01-.75-.75zM2.625 12a1.125 1.125 0 112.25 0 1.125 1.125 0 01-2.25 0zM7.5 12a.75.75 0 01.75-.75h12a.75.75 0 010 1.5h-12A.75.75 0 017.5 12zm-4.875 5.25a1.125 1.125 0 112.25 0 1.125 1.125 0 01-2.25 0zm4.875 0a.75.75 0 01.75-.75h12a.75.75 0 010 1.5h-12a.75.75 0 01-.75-.75z" clip-rule="evenodd" /></svg>
                        Aircraft Cleaning
                    </a>
                    @endif
                    @if($canCleaning || $canIms)
                    <a href="{{ route('modules.cleaning.materials') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.cleaning.materials') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M3.375 3C2.339 3 1.5 3.84 1.5 4.875v.75c0 1.036.84 1.875 1.875 1.875h17.25c1.035 0 1.875-.84 1.875-1.875v-.75C22.5 3.839 21.66 3 20.625 3H3.375z" /><path fill-rule="evenodd" d="M3.087 9l.54 9.176A3 3 0 006.62 21h10.757a3 3 0 002.995-2.824L20.913 9H3.087zm6.163 3.75A.75.75 0 0110 12h4a.75.75 0 010 1.5h-4a.75.75 0 01-.75-.75z" clip-rule="evenodd" /></svg>
                        AIEC Stock Material
                    </a>
                    @endif
                    @if($canAcHealthy)
                    <a href="{{ route('modules.ac-healthy') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.ac-healthy') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" /></svg>
                        AC Healthy
                    </a>
                    @endif
                    @if($canTransitCheck)
                    <a href="{{ route('modules.transit-check') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.transit-check') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M14.615 1.595a.75.75 0 01.359.852L12.982 9.75h7.268a.75.75 0 01.548 1.262l-10.5 11.25a.75.75 0 01-1.272-.71l1.992-7.302H3.75a.75.75 0 01-.548-1.262l10.5-11.25a.75.75 0 01.913-.143z" clip-rule="evenodd" /></svg>
                        Transit Check
                    </a>
                    @endif
                    @if($canSpecialist)
                    <a href="{{ route('modules.specialist') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.specialist') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M9.315 7.584C12.195 3.883 16.695 1.5 21.75 1.5a.75.75 0 01.75.75c0 5.055-2.383 9.555-6.084 12.436A6.75 6.75 0 019.75 22.5a.75.75 0 01-.75-.75v-4.131A15.838 15.838 0 016.382 15H2.25a.75.75 0 01-.75-.75 6.75 6.75 0 017.815-6.666zM12 10.5a1.5 1.5 0 100-3 1.5 1.5 0 000 3z" clip-rule="evenodd" /><path d="M5.26 17.242a.75.75 0 01.442.22l2.836 2.836a.75.75 0 01-.22.442 5.25 5.25 0 01-6.84-6.84.75.75 0 01.442-.22l2.836 2.836a.75.75 0 01.504.726z" /></svg>
                        Specialist Project
                    </a>
                    @endif
                    @if($canAcMovement)
                    <a href="{{ route('modules.ac-movement') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.ac-movement') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M11.54 22.351l.07.04.028.016a.76.76 0 00.723 0l.028-.015.071-.041a16.975 16.975 0 001.144-.742 19.58 19.58 0 002.683-2.282c1.944-1.99 3.963-4.98 3.963-8.827a8.25 8.25 0 00-16.5 0c0 3.846 2.02 6.837 3.963 8.827a19.58 19.58 0 002.682 2.282 16.975 16.975 0 001.145.742zM12 13.5a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd" /></svg>
                        Aircraft Movement
                    </a>
                    @endif
                    @if($canAircraftRotation)
                    <a href="{{ route('modules.aircraft-rotation') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.aircraft-rotation') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M4.755 10.059a7.5 7.5 0 0112.548-3.364l1.903 1.903h-3.183a.75.75 0 100 1.5h4.992a.75.75 0 00.75-.75V4.356a.75.75 0 00-1.5 0v3.18l-1.9-1.9A9 9 0 003.306 9.67a.75.75 0 101.45.388zm15.408 3.352a.75.75 0 00-.919.53 7.5 7.5 0 01-12.548 3.364l-1.902-1.903h3.183a.75.75 0 000-1.5H2.984a.75.75 0 00-.75.75v4.992a.75.75 0 001.5 0v-3.18l1.9 1.9a9 9 0 0014.536-4.041.75.75 0 00-.507-.912z" clip-rule="evenodd"/></svg>
                        Aircraft Rotation
                    </a>
                    @endif
                    @if($canReporting)
                    <a href="{{ route('modules.reporting') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.reporting') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M21.731 2.269a2.625 2.625 0 00-3.712 0l-1.157 1.157 3.712 3.712 1.157-1.157a2.625 2.625 0 000-3.712zM19.513 8.199l-3.712-3.712-8.4 8.4a5.25 5.25 0 00-1.32 2.214l-.8 2.685a.75.75 0 00.933.933l2.685-.8a5.25 5.25 0 002.214-1.32l8.4-8.4z" /><path d="M5.25 5.25a3 3 0 00-3 3v10.5a3 3 0 003 3h10.5a3 3 0 003-3V13.5a.75.75 0 00-1.5 0v5.25a1.5 1.5 0 01-1.5 1.5H5.25a1.5 1.5 0 01-1.5-1.5V8.25a1.5 1.5 0 011.5-1.5h5.25a.75.75 0 000-1.5H5.25z" /></svg>
                        Reporting
                    </a>
                    @endif
                    @if($canDailyReportGroup)
                    <div x-data="{ openDr: {{ request()->routeIs(['modules.daily-report', 'modules.cleaning.daily-report', 'modules.painting.daily-report']) ? 'true' : 'false' }} }">
                        <button type="button" @click="openDr = !openDr" class="cbm-nav-item {{ request()->routeIs(['modules.daily-report', 'modules.cleaning.daily-report', 'modules.painting.daily-report']) ? 'cbm-active' : '' }}" style="justify-content: space-between; width: 100%;">
                            <div style="display: flex; align-items: center; gap: .75rem; min-width: 0;">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M7.5 5.25a3 3 0 013-3h3a3 3 0 013 3v.205c.933.085 1.857.197 2.774.334 1.454.218 2.476 1.483 2.476 2.917v3.033c0 1.211-.734 2.352-1.936 2.752A24.726 24.726 0 0112 15.75c-2.73 0-5.36-.442-7.814-1.259-1.202-.4-1.936-1.541-1.936-2.752V8.706c0-1.434 1.022-2.7 2.476-2.917A48.814 48.814 0 017.5 5.455V5.25zm7.5 0v.09a49.488 49.488 0 00-6 0v-.09a1.5 1.5 0 011.5-1.5h3a1.5 1.5 0 011.5 1.5zm-3 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" /><path d="M3 18.4v-2.796a4.3 4.3 0 00.713.31A26.226 26.226 0 0012 17.25c2.892 0 5.68-.468 8.287-1.335.252-.084.49-.189.713-.311V18.4c0 1.452-1.047 2.728-2.523 2.923-2.12.282-4.282.427-6.477.427a49.19 49.19 0 01-6.477-.427C4.047 21.128 3 19.852 3 18.4z" /></svg>
                                <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Daily Report</span>
                            </div>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 0.9rem; height: 0.9rem; flex-shrink: 0; transition: transform 0.2s ease;" :style="{ transform: openDr ? 'rotate(180deg)' : 'rotate(0deg)' }">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div x-show="openDr" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:leave="transition ease-in duration-150" style="margin-left: 1rem; padding-left: .65rem; border-left: 1.5px solid var(--cbm-card-border, rgba(255,255,255,.08)); margin-top: 0.2rem; display: flex; flex-direction: column; gap: 0.15rem;">
                            @if($canDailyReportCbm)
                            <a href="{{ route('modules.daily-report') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.daily-report') ? 'cbm-active' : '' }}" style="font-size: 0.8125rem; padding-top: 0.35rem; padding-bottom: 0.35rem;">
                                CBM
                            </a>
                            @endif
                            @if($canDailyReportAiec)
                            <a href="{{ route('modules.cleaning.daily-report') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.cleaning.daily-report') ? 'cbm-active' : '' }}" style="font-size: 0.8125rem; padding-top: 0.35rem; padding-bottom: 0.35rem;">
                                AIEC
                            </a>
                            @endif
                            @if($canDailyReportPainting)
                            <a href="{{ route('modules.painting.daily-report') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.painting.daily-report') ? 'cbm-active' : '' }}" style="font-size: 0.8125rem; padding-top: 0.35rem; padding-bottom: 0.35rem;">
                                Painting
                            </a>
                            @endif
                        </div>
                    </div>
                    @endif
                    @if($canLeaderReport)
                    <a href="{{ route('modules.leader-report') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.leader-report') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M4.5 3.75A1.5 1.5 0 003 5.25v13.5A1.5 1.5 0 004.5 20.25h15a1.5 1.5 0 001.5-1.5V5.25a1.5 1.5 0 00-1.5-1.5h-15zm3.75 4.5a2.25 2.25 0 100 4.5 2.25 2.25 0 000-4.5zM15 9a.75.75 0 000 1.5h3a.75.75 0 000-1.5h-3zm0 3a.75.75 0 000 1.5h3a.75.75 0 000-1.5h-3z" clip-rule="evenodd" /></svg>
                        STA Report
                    </a>
                    @endif
                    @if($canNsrdiOverdue)
                    <a href="{{ route('modules.nsrdi-overdue') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.nsrdi-overdue') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" /></svg>
                        NSRDI Overdue
                    </a>
                    @endif
                    @if($canNsrdiNoSpare)
                    <a href="{{ route('modules.nsrdi-no-spare') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.nsrdi-no-spare') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M3.375 3C2.339 3 1.5 3.84 1.5 4.875v.75c0 1.036.84 1.875 1.875 1.875h17.25c1.035 0 1.875-.84 1.875-1.875v-.75C22.5 3.839 21.66 3 20.625 3H3.375z" /><path fill-rule="evenodd" d="M3.087 9l.54 9.176A3 3 0 006.62 21h10.757a3 3 0 002.995-2.824L20.913 9H3.087zm6.133 2.842a.75.75 0 011.06 0L12 13.56l1.72-1.718a.75.75 0 111.06 1.06L13.06 14.62l1.72 1.72a.75.75 0 11-1.06 1.06L12 15.682l-1.72 1.718a.75.75 0 01-1.06-1.06l1.72-1.72-1.72-1.718a.75.75 0 010-1.06z" clip-rule="evenodd" /></svg>
                        NSRDI No Spare
                    </a>
                    @endif
                    @if($canNsrdiPivot)
                    <a href="{{ route('reports.nsrdi-pivot') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('reports.nsrdi-pivot') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M3 6a3 3 0 013-3h12a3 3 0 013 3v12a3 3 0 01-3 3H6a3 3 0 01-3-3V6zm14.25 1.5a.75.75 0 00-1.5 0v1.5a.75.75 0 001.5 0V7.5zm0 4.5a.75.75 0 00-1.5 0v1.5a.75.75 0 001.5 0V12zm0 4.5a.75.75 0 00-1.5 0v1.5a.75.75 0 001.5 0v-1.5z" clip-rule="evenodd" /></svg>
                        NSRDI by AOC
                    </a>
                    @endif
                </div>
            </div>
            @endif

            {{-- 3. INSPECTION (QUALITY & SURVEILLANCE) --}}
            @if($canInspectionGroup)
            <div x-data="{ open: {{ request()->routeIs(['modules.inspection.*']) ? 'true' : 'false' }} }">
                <button type="button" @click="open = !open" class="cbm-nav-item {{ request()->routeIs(['modules.inspection.*']) ? 'cbm-active' : '' }}" style="justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: .75rem; min-width: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><circle cx="12" cy="12" r="3"/><path d="m16 16-1.9-1.9"/></svg>
                        <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Inspection</span>
                    </div>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1rem; height: 1rem; flex-shrink: 0; transition: transform 0.2s ease;" :style="{ transform: open ? 'rotate(180deg)' : 'rotate(0deg)' }">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
                <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:leave="transition ease-in duration-150" style="margin-left: 1rem; padding-left: .75rem; border-left: 1.5px solid var(--cbm-card-border, rgba(255,255,255,.08)); margin-top: 0.25rem; display: flex; flex-direction: column; gap: 0.2rem;">
                    @if($canInspAcSurveillance)
                    <a href="{{ route('modules.inspection.ac-surveillance') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.inspection.ac-surveillance') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M10.5 3.75a6.75 6.75 0 100 13.5 6.75 6.75 0 000-13.5zM2.25 10.5a8.25 8.25 0 1114.59 5.28l4.69 4.69a.75.75 0 11-1.06 1.06l-4.69-4.69A8.25 8.25 0 012.25 10.5z" clip-rule="evenodd" /></svg>
                        AC Surveillance
                    </a>
                    @endif
                    @if($canInspAircraftCondition)
                    <a href="{{ route('modules.inspection.aircraft-condition') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.inspection.aircraft-condition') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M5.166 2.621v.858c-1.035.148-2.059.33-3.071.543a.75.75 0 00-.584.859 6.753 6.753 0 006.138 5.6 6.73 6.73 0 002.743 1.346A6.707 6.707 0 019.279 15H8.54c-1.036 0-1.875.84-1.875 1.875V19.5h-.75a2.25 2.25 0 00-2.25 2.25c0 .414.336.75.75.75h15a.75.75 0 00.75-.75 2.25 2.25 0 00-2.25-2.25h-.75v-2.625c0-1.036-.84-1.875-1.875-1.875h-.739a6.706 6.706 0 01-1.112-3.173 6.73 6.73 0 002.743-1.347 6.753 6.753 0 006.139-5.6.75.75 0 00-.585-.858 47.077 47.077 0 00-3.07-.543V2.62a.75.75 0 00-.658-.744 49.22 49.22 0 00-6.093-.377c-2.063 0-4.096.128-6.093.377a.75.75 0 00-.657.744z" clip-rule="evenodd" /></svg>
                        AC Condition &amp; VIP
                    </a>
                    @endif
                    @if($canInspSelfAudit)
                    <a href="{{ route('modules.inspection.self-audit') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.inspection.self-audit') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M7.502 6h7.128A3.375 3.375 0 0117.75 9.124v10.126A3.375 3.375 0 0114.375 22.5H7.5A3.375 3.375 0 014.125 19.25V9.124A3.375 3.375 0 017.502 6zm7.248 4.72a.75.75 0 00-1.06-1.06l-4.5 4.5-1.97-1.97a.75.75 0 10-1.06 1.06l2.5 2.5a.75.75 0 001.06 0l5.03-5.03z" clip-rule="evenodd" /><path d="M14.25 5.25a5.23 5.23 0 00-1.279-3.434 9.768 9.768 0 016.963 6.963A5.23 5.23 0 0016.5 7.5h-1.875a.375.375 0 01-.375-.375V5.25z" /></svg>
                        Self Audit
                    </a>
                    @endif
                    @if($canInspIctFindings)
                    <a href="{{ route('modules.inspection.ict-findings') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.inspection.ict-findings') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M3 2.25a.75.75 0 01.75.75v.54l1.838-.46a9.75 9.75 0 016.725.738l.108.054A8.25 8.25 0 0018 4.5V14a8.25 8.25 0 01-5.579-.622l-.108-.054a9.75 9.75 0 00-6.725-.738L3.75 13.045v6.205a.75.75 0 01-1.5 0V3a.75.75 0 01.75-.75z" clip-rule="evenodd" /></svg>
                        ICT Findings
                    </a>
                    @endif
                    @if($canInspProdSurveillance)
                    <a href="{{ route('modules.inspection.production-surveillance') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.inspection.production-surveillance') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M2.25 13.5a8.25 8.25 0 018.25-8.25.75.75 0 01.75.75v6.75H18a.75.75 0 01.75.75 8.25 8.25 0 01-16.5 0z" clip-rule="evenodd" /><path fill-rule="evenodd" d="M12.75 3a.75.75 0 01.75-.75 8.25 8.25 0 018.25 8.25.75.75 0 01-.75.75h-7.5a.75.75 0 01-.75-.75V3z" clip-rule="evenodd" /></svg>
                        Production Surveillance
                    </a>
                    @endif
                    @if($canInspPnMaster)
                    <a href="{{ route('modules.inspection.pn-master') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.inspection.pn-master') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M11.25 4.533A9.707 9.707 0 006 3a9.735 9.735 0 00-3.25.555.75.75 0 00-.5.707v14.25a.75.75 0 001 .707A8.237 8.237 0 016 18.75c1.995 0 3.823.707 5.25 1.886V4.533zM12.75 20.636A8.214 8.214 0 0118 18.75c.966 0 1.89.166 2.75.47a.75.75 0 001-.708V4.262a.75.75 0 00-.5-.707A9.735 9.735 0 0018 3a9.707 9.707 0 00-5.25 1.533v16.103z" /></svg>
                        P/N Master Catalog
                    </a>
                    @endif
                    @if($canInspPnInvestigate)
                    <a href="{{ route('modules.inspection.pn-investigate') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.inspection.pn-investigate') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><circle cx="11.5" cy="14.5" r="2.5"/><path d="M13.3 16.3 15 18"/></svg>
                        PN Investigate
                    </a>
                    @endif
                </div>
            </div>
            @endif

            {{-- 4. DEVELOPMENT --}}
            @if($canDevelopmentGroup)
            <div x-data="{ open: {{ request()->routeIs(['modules.workforce-dashboard', 'hr.employees', 'hr.documents', 'attendance.index', 'hr.training', 'modules.spd', 'modules.assessment', 'registry.index', 'modules.capacity', 'modules.roster']) ? 'true' : 'false' }} }">
                <button type="button" @click="open = !open" class="cbm-nav-item {{ request()->routeIs(['modules.workforce-dashboard', 'hr.employees', 'hr.documents', 'attendance.index', 'hr.training', 'modules.spd', 'modules.assessment', 'registry.index', 'modules.capacity', 'modules.roster']) ? 'cbm-active' : '' }}" style="justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: .75rem; min-width: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM3.751 20.105a8.25 8.25 0 0116.498 0 .75.75 0 01-.437.695A18.683 18.683 0 0112 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 01-.437-.695z" clip-rule="evenodd" />
                        </svg>
                        <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Development</span>
                    </div>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1rem; height: 1rem; flex-shrink: 0; transition: transform 0.2s ease;" :style="{ transform: open ? 'rotate(180deg)' : 'rotate(0deg)' }">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
                <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:leave="transition ease-in duration-150" style="margin-left: 1rem; padding-left: .75rem; border-left: 1.5px solid var(--cbm-card-border, rgba(255,255,255,.08)); margin-top: 0.25rem; display: flex; flex-direction: column; gap: 0.2rem;">
                    @if($canDevGaSub)
                    <div class="cbm-nav-section-label" style="font-size: .65rem; padding: 0.25rem 0.5rem; text-transform: uppercase; color: var(--cbm-text-muted); opacity: .7;">Development &amp; GA</div>
                    @endif
                    @if($canWorkforceDashboard)
                    <a href="{{ route('modules.workforce-dashboard') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.workforce-dashboard') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" /></svg>
                        Workforce Dashboard
                    </a>
                    @endif
                    @if($canEmployees)
                    <a href="{{ route('hr.employees') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('hr.employees') && request()->query('view') !== 'quick_expiry' ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12 4.5a4.5 4.5 0 100 9 4.5 4.5 0 000-9zM2.25 18a9.75 9.75 0 0119.5 0v1.5a.75.75 0 01-.75.75H3a.75.75 0 01-.75-.75V18z" clip-rule="evenodd" /></svg>
                        Employee Database
                    </a>
                    <a href="{{ route('hr.employees', ['view' => 'quick_expiry']) }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('hr.employees') && request()->query('view') === 'quick_expiry' ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25zM12.75 6a.75.75 0 00-1.5 0v6c0 .414.336.75.75.75h4.5a.75.75 0 000-1.5h-3.75V6z" clip-rule="evenodd" /></svg>
                        Expiry Quick Access
                    </a>
                    @endif
                    @if($canAttendance)
                    <a href="{{ route('attendance.index') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('attendance.index') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M6.75 2.25A.75.75 0 017.5 3v1.5h9V3A.75.75 0 0118 3v1.5h.75a3 3 0 013 3v11.25a3 3 0 01-3 3H5.25a3 3 0 01-3-3V7.5a3 3 0 013-3H6V3a.75.75 0 01.75-.75zm13.5 9a1.5 1.5 0 00-1.5-1.5H5.25a1.5 1.5 0 00-1.5 1.5v7.5a1.5 1.5 0 001.5 1.5h13.5a1.5 1.5 0 001.5-1.5v-7.5z" clip-rule="evenodd" /></svg>
                        Attendance &amp; Discipline
                    </a>
                    @endif
                    @if($canTraining)
                    <a href="{{ route('hr.training') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('hr.training') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M11.7 2.824a.75.75 0 01.6 0l8.25 4.5a.75.75 0 010 1.352l-8.25 4.5a.75.75 0 01-.6 0l-8.25-4.5a.75.75 0 010-1.352l8.25-4.5z" /><path d="M2.25 12.083l8.25 4.5a2.25 2.25 0 002 0l8.25-4.5v3.167a.75.75 0 01-.39.66l-7.5 4.125a2.25 2.25 0 01-2.22 0l-7.5-4.125a.75.75 0 01-.39-.66v-3.167z" /></svg>
                        Training
                    </a>
                    @endif
                    @if($canSpd)
                    <a href="{{ route('modules.spd') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.spd') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M3.478 2.405a.75.75 0 00-.926.94l2.432 7.905H13.5a.75.75 0 010 1.5H4.984l-2.432 7.905a.75.75 0 00.926.94 60.519 60.519 0 0018.445-8.986.75.75 0 000-1.218A60.517 60.517 0 003.478 2.405z" /></svg>
                        Official Travel
                    </a>
                    @endif
                    @if($canHrDocuments)
                    <a href="{{ route('hr.documents') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('hr.documents') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M4.5 3.75A1.5 1.5 0 003 5.25v13.5A1.5 1.5 0 004.5 20.25h15a1.5 1.5 0 001.5-1.5V5.25a1.5 1.5 0 00-1.5-1.5h-15zm3.75 4.5a2.25 2.25 0 100 4.5 2.25 2.25 0 000-4.5zM15 9a.75.75 0 000 1.5h3a.75.75 0 000-1.5h-3zm0 3a.75.75 0 000 1.5h3a.75.75 0 000-1.5h-3z" clip-rule="evenodd" /></svg>
                        Airport Pass &amp; ID Cards
                    </a>
                    @endif
                    @if($canOrgAssessSub)
                    <div class="cbm-nav-section-label" style="font-size: .65rem; padding: 0.25rem 0.5rem; text-transform: uppercase; color: var(--cbm-text-muted); opacity: .7;">Organization &amp; Assessment</div>
                    @endif
                    @if($canAssessment)
                    <a href="{{ route('modules.assessment') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.assessment') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/></svg>
                        Assessment
                    </a>
                    @endif
                    @if($canEmployeeForms)
                    <a href="{{ route('registry.index', 'form') }}" wire:navigate class="cbm-nav-item {{ request()->is('registry/form') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M5.625 1.5c-1.036 0-1.875.84-1.875 1.875v17.25c0 1.035.84 1.875 1.875 1.875h12.75c1.035 0 1.875-.84 1.875-1.875V12.75A3.75 3.75 0 0016.5 9h-1.875a1.875 1.875 0 01-1.875-1.875V5.25A3.75 3.75 0 009 1.5H5.625z" clip-rule="evenodd" /></svg>
                        Employee Forms
                    </a>
                    @endif
                    @if($canCapPlanSub)
                    <div class="cbm-nav-section-label" style="font-size: .65rem; padding: 0.25rem 0.5rem; text-transform: uppercase; color: var(--cbm-text-muted); opacity: .7;">Capacity &amp; Planning</div>
                    @endif
                    @if($canRoster)
                    <a href="{{ route('modules.roster') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.roster') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M6.75 2.25A.75.75 0 017.5 3v1.5h9V3A.75.75 0 0118 3v1.5h.75a3 3 0 013 3v11.25a3 3 0 01-3 3H5.25a3 3 0 01-3-3V7.5a3 3 0 013-3H6V3a.75.75 0 01.75-.75zm13.5 9a1.5 1.5 0 00-1.5-1.5H5.25a1.5 1.5 0 00-1.5 1.5v7.5a1.5 1.5 0 001.5 1.5h13.5a1.5 1.5 0 001.5-1.5v-7.5z" clip-rule="evenodd"/></svg>
                        Roster &amp; Manpower
                    </a>
                    @endif
                    @if($canCapacity)
                    <a href="{{ route('modules.capacity') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('modules.capacity') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M3 6a3 3 0 013-3h12a3 3 0 013 3v12a3 3 0 01-3 3H6a3 3 0 01-3-3V6zm14.25 1.5a.75.75 0 00-1.5 0v1.5a.75.75 0 001.5 0V7.5zm0 4.5a.75.75 0 00-1.5 0v1.5a.75.75 0 001.5 0V12zm0 4.5a.75.75 0 00-1.5 0v1.5a.75.75 0 001.5 0v-1.5z" clip-rule="evenodd" /></svg>
                        Station Capacity &amp; Target
                    </a>
                    @endif
                </div>
            </div>
            @endif

            {{-- 5. SUPPORTING (TERMASUK INVENTORY MANAGEMENT TERPADU) --}}
            @if($canSupportingGroup)
            <div x-data="{ open: {{ request()->routeIs(['ims.*', 'assets.index', 'tools.equipment', 'compliance.daily', 'manual.index']) ? 'true' : 'false' }} }">
                <button type="button" @click="open = !open" class="cbm-nav-item {{ request()->routeIs(['ims.*', 'assets.index', 'tools.equipment', 'compliance.daily', 'manual.index']) ? 'cbm-active' : '' }}" style="justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: .75rem; min-width: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd" d="M3 6a3 3 0 013-3h12a3 3 0 013 3v12a3 3 0 01-3 3H6a3 3 0 01-3-3V6zm4.5 7.5a.75.75 0 01.75.75v2.25a.75.75 0 01-1.5 0v-2.25a.75.75 0 01.75-.75zm3.75-1.5a.75.75 0 00-1.5 0v4.5a.75.75 0 001.5 0V12zm3.75-1.5a.75.75 0 01.75.75v6a.75.75 0 01-1.5 0v-6a.75.75 0 01.75-.75z" clip-rule="evenodd" />
                        </svg>
                        <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Supporting</span>
                    </div>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1rem; height: 1rem; flex-shrink: 0; transition: transform 0.2s ease;" :style="{ transform: open ? 'rotate(180deg)' : 'rotate(0deg)' }">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
                <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:leave="transition ease-in duration-150" style="margin-left: 1rem; padding-left: .75rem; border-left: 1.5px solid var(--cbm-card-border, rgba(255,255,255,.08)); margin-top: 0.25rem; display: flex; flex-direction: column; gap: 0.2rem;">
                    @if($canIms)
                    <a href="{{ route('ims.catalog') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('ims.*') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12.378 1.602a.75.75 0 00-.756 0L3.372 6.416a.75.75 0 00-.372.648v9.872a.75.75 0 00.372.648l8.25 4.814a.75.75 0 00.756 0l8.25-4.814a.75.75 0 00.372-.648V7.064a.75.75 0 00-.372-.648l-8.25-4.814zM12 3.14l6.634 3.87-6.634 3.87-6.634-3.87L12 3.14zM4.5 8.643l6.75 3.937v7.74l-6.75-3.937V8.643zm8.25 11.677v-7.74l6.75-3.937v7.74l-6.75 3.937z" /></svg>
                        Inventory Management
                    </a>
                    @endif
                    @if($canAssets)
                    <a href="{{ route('assets.index') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('assets.index') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M11.622 1.602a.75.75 0 01.756 0l8.25 4.813a.75.75 0 010 1.304l-8.25 4.813a.75.75 0 01-.756 0L3.372 7.72a.75.75 0 010-1.304l8.25-4.814z" clip-rule="evenodd" /><path d="M2.25 10.375a.75.75 0 01.75-.75h18a.75.75 0 010 1.5H3a.75.75 0 01-.75-.75zM3.75 14.25a.75.75 0 000 1.5h16.5a.75.75 0 000-1.5H3.75zM4.5 18.75a.75.75 0 000 1.5h15a.75.75 0 000-1.5H4.5z" /></svg>
                        Asset Data
                    </a>
                    @endif
                    @if($canToolsEquipment)
                    <a href="{{ route('tools.equipment') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('tools.equipment') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M3.75 6.75A3.75 3.75 0 017.5 3h9A3.75 3.75 0 0120.25 6.75v10.5A3.75 3.75 0 0116.5 21h-9a3.75 3.75 0 01-3.75-3.75V6.75zM13.5 6a1.5 1.5 0 10-3 0 1.5 1.5 0 003 0zM10.5 9a1.5 1.5 0 100 3 1.5 1.5 0 000-3zm0 4.5a1.5 1.5 0 100 3 1.5 1.5 0 000-3zm4.5-4.5a1.5 1.5 0 100 3 1.5 1.5 0 000-3zm0 4.5a1.5 1.5 0 100 3 1.5 1.5 0 000-3z" clip-rule="evenodd" /></svg>
                        Tools &amp; Equipment
                    </a>
                    @endif
                    <a href="{{ route('manual.index') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('manual.index') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M11.25 4.533A9.707 9.707 0 006 3a9.735 9.735 0 00-3.25.555.75.75 0 00-.5.707v14.25a.75.75 0 001 .707A8.237 8.237 0 016 18.75c1.995 0 3.823.707 5.25 1.886V4.533zM12.75 20.636A8.214 8.214 0 0118 18.75c.966 0 1.89.166 2.75.47a.75.75 0 001-.708V4.262a.75.75 0 00-.5-.707A9.735 9.735 0 0018 3a9.707 9.707 0 00-5.25 1.533v16.103z"/></svg>
                        Manual Reference
                    </a>
                    @if($canCompliance)
                    <a href="{{ route('compliance.daily') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('compliance.daily') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m3 17 2 2 4-4"/><path d="m3 7 2 2 4-4"/><path d="M13 6h8"/><path d="M13 12h8"/><path d="M13 18h8"/></svg>
                        Briefing &amp; 5R Compliance
                    </a>
                    @endif
                </div>
            </div>
            @endif

            {{-- 6. ANALITIK & REPORTING --}}
            @if($canAnalyticsGroup)
            <div x-data="{ open: {{ request()->routeIs(['reports.weekly-production', 'reports.kpi-scorecard', 'reports.summary', 'reports.kpi', 'reports.document-accuracy', 'reports.lgt', 'reports.manpower', 'reports.insights', 'sync.log', 'reports.executive']) ? 'true' : 'false' }} }">
                <button type="button" @click="open = !open" class="cbm-nav-item {{ request()->routeIs(['reports.weekly-production', 'reports.kpi-scorecard', 'reports.summary', 'reports.kpi', 'reports.document-accuracy', 'reports.lgt', 'reports.manpower', 'reports.insights', 'sync.log', 'reports.executive']) ? 'cbm-active' : '' }}" style="justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: .75rem; min-width: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd" d="M2.25 13.5a8.25 8.25 0 018.25-8.25.75.75 0 01.75.75v6.75H18a.75.75 0 01.75.75 8.25 8.25 0 01-16.5 0z" clip-rule="evenodd" /><path fill-rule="evenodd" d="M12.75 3a.75.75 0 01.75-.75 8.25 8.25 0 018.25 8.25.75.75 0 01-.75.75h-7.5a.75.75 0 01-.75-.75V3z" clip-rule="evenodd" />
                        </svg>
                        <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Analytics &amp; Reporting</span>
                    </div>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1rem; height: 1rem; flex-shrink: 0; transition: transform 0.2s ease;" :style="{ transform: open ? 'rotate(180deg)' : 'rotate(0deg)' }">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
                <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:leave="transition ease-in duration-150" style="margin-left: 1rem; padding-left: .75rem; border-left: 1.5px solid var(--cbm-card-border, rgba(255,255,255,.08)); margin-top: 0.25rem; display: flex; flex-direction: column; gap: 0.2rem;">
                    @if($canWeeklyProduction)
                    <a href="{{ route('reports.weekly-production') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('reports.weekly-production') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M6.75 2.25A.75.75 0 017.5 3v1.5h9V3A.75.75 0 0118 3v1.5h.75a3 3 0 013 3v11.25a3 3 0 01-3 3H5.25a3 3 0 01-3-3V7.5a3 3 0 013-3H6V3a.75.75 0 01.75-.75zm13.5 9a1.5 1.5 0 00-1.5-1.5H5.25a1.5 1.5 0 00-1.5 1.5v7.5a1.5 1.5 0 001.5 1.5h13.5a1.5 1.5 0 001.5-1.5v-7.5z" clip-rule="evenodd"/></svg>
                        Weekly Production
                    </a>
                    @endif
                    @if($canExecutiveReport)
                    <a href="{{ route('reports.executive') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('reports.executive') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M18.375 2.25c-1.035 0-1.875.84-1.875 1.875v15.75c0 1.035.84 1.875 1.875 1.875h.75c1.035 0 1.875-.84 1.875-1.875V4.125c0-1.036-.84-1.875-1.875-1.875h-.75zM9.75 8.625c0-1.036.84-1.875 1.875-1.875h.75c1.036 0 1.875.84 1.875 1.875v11.25c0 1.035-.84 1.875-1.875 1.875h-.75a1.875 1.875 0 01-1.875-1.875V8.625zM3 13.125c0-1.036.84-1.875 1.875-1.875h.75c1.036 0 1.875.84 1.875 1.875v6.75c0 1.035-.84 1.875-1.875 1.875h-.75A1.875 1.875 0 013 19.875v-6.75z" /></svg>
                        Executive Production Report
                    </a>
                    @endif
                    @if($canReportKpi)
                    <a href="{{ route('reports.kpi') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('reports.kpi') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M2.25 13.5a8.25 8.25 0 018.25-8.25.75.75 0 01.75.75v6.75H18a.75.75 0 01.75.75 8.25 8.25 0 01-16.5 0z" clip-rule="evenodd" /><path fill-rule="evenodd" d="M12.75 3a.75.75 0 01.75-.75 8.25 8.25 0 018.25 8.25.75.75 0 01-.75.75h-7.5a.75.75 0 01-.75-.75V3z" clip-rule="evenodd" /></svg>
                        KPI &amp; Man Hours
                    </a>
                    @endif
                    @if($canReportSummary)
                    <a href="{{ route('reports.summary') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('reports.summary') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M3 6a3 3 0 013-3h12a3 3 0 013 3v12a3 3 0 01-3 3H6a3 3 0 01-3-3V6zm14.25 1.5a.75.75 0 00-1.5 0v1.5a.75.75 0 001.5 0V7.5zm0 4.5a.75.75 0 00-1.5 0v1.5a.75.75 0 001.5 0V12zm0 4.5a.75.75 0 00-1.5 0v1.5a.75.75 0 001.5 0v-1.5z" clip-rule="evenodd" /></svg>
                        Production Summary
                    </a>
                    @endif
                    @if($canReportDocAccuracy)
                    <a href="{{ route('reports.document-accuracy') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('reports.document-accuracy') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M8.603 3.799A4.49 4.49 0 0112 2.25c1.357 0 2.573.6 3.397 1.549a4.49 4.49 0 013.498 1.307 4.491 4.491 0 011.307 3.497A4.49 4.49 0 0121.75 12a4.49 4.49 0 01-1.549 3.397 4.491 4.491 0 01-1.307 3.497 4.491 4.491 0 01-3.497 1.307A4.49 4.49 0 0112 21.75a4.49 4.49 0 01-3.397-1.549 4.49 4.49 0 01-3.498-1.306 4.491 4.491 0 01-1.307-3.498A4.49 4.49 0 012.25 12c0-1.357.6-2.573 1.549-3.397a4.49 4.49 0 011.307-3.497 4.49 4.49 0 013.497-1.307zm7.007 6.387a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" /></svg>
                        Document Accuracy
                    </a>
                    @endif
                    @if($canReportLgt)
                    <a href="{{ route('reports.lgt') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('reports.lgt') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25zM12.75 6a.75.75 0 00-1.5 0v6c0 .414.336.75.75.75h4.5a.75.75 0 000-1.5h-3.75V6z" clip-rule="evenodd" /></svg>
                        LGT Monitoring
                    </a>
                    @endif
                    @if($canReportManpower)
                    <a href="{{ route('reports.manpower') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('reports.manpower') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM3.751 20.105a8.25 8.25 0 0116.498 0 .75.75 0 01-.437.695A18.683 18.683 0 0112 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 01-.437-.695z" clip-rule="evenodd" /></svg>
                        Daily Manpower
                    </a>
                    @endif
                    @if($canReportInsights)
                    <a href="{{ route('reports.insights') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('reports.insights') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M18.375 2.25c-1.035 0-1.875.84-1.875 1.875v15.75c0 1.035.84 1.875 1.875 1.875h.75c1.035 0 1.875-.84 1.875-1.875V4.125c0-1.036-.84-1.875-1.875-1.875h-.75zM9.75 8.625c0-1.036.84-1.875 1.875-1.875h.75c1.036 0 1.875.84 1.875 1.875v11.25c0 1.035-.84 1.875-1.875 1.875h-.75a1.875 1.875 0 01-1.875-1.875V8.625zM3 13.125c0-1.036.84-1.875 1.875-1.875h.75c1.036 0 1.875.84 1.875 1.875v6.75c0 1.035-.84 1.875-1.875 1.875h-.75A1.875 1.875 0 013 19.875v-6.75z"/></svg>
                        Advanced Pivot
                    </a>
                    @endif
                    @if($canSyncLog)
                    <a href="{{ route('sync.log') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('sync.log') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M4.755 10.059a7.5 7.5 0 0112.548-3.364l1.903 1.903h-3.183a.75.75 0 100 1.5h4.992a.75.75 0 00.75-.75V4.356a.75.75 0 00-1.5 0v3.18l-1.9-1.9A9 9 0 003.306 9.67a.75.75 0 101.45.388zm15.408 3.352a.75.75 0 00-.919.53 7.5 7.5 0 01-12.548 3.364l-1.902-1.903h3.183a.75.75 0 000-1.5H2.984a.75.75 0 00-.75.75v4.992a.75.75 0 001.5 0v-3.18l1.9 1.9a9 9 0 0014.536-4.041.75.75 0 00-.507-.912z" clip-rule="evenodd"/></svg>
                        GSS Sync Log
                    </a>
                    @endif
                </div>
            </div>
            @endif

            @if($canAdminSection)
            <div class="cbm-nav-section-label" style="margin-top: .75rem;">System Administration</div>
            @endif

            {{-- 7. DATA MASTER & SISTEM --}}
            @if($canMasterGroup)
            @php
                $isMasterNavActive = request()->routeIs(['master.*', 'sources.index']) && ! request()->routeIs(['master.rbac-tiers', 'master.ppt-themes']);
            @endphp
            <div x-data="{ open: {{ $isMasterNavActive ? 'true' : 'false' }} }">
                <button type="button" @click="open = !open" class="cbm-nav-item {{ $isMasterNavActive ? 'cbm-active' : '' }}" style="justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: .75rem; min-width: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M2.25 5.25a3 3 0 013-3h13.5a3 3 0 013 3V15a3 3 0 01-3 3H5.25a3 3 0 01-3-3V5.25zM4.5 15a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM19.5 15a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM4.5 9a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM19.5 9a1.5 1.5 0 100-3 1.5 1.5 0 000 3z" />
                        </svg>
                        <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Master Data</span>
                    </div>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1rem; height: 1rem; flex-shrink: 0; transition: transform 0.2s ease;" :style="{ transform: open ? 'rotate(180deg)' : 'rotate(0deg)' }">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
                <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:leave="transition ease-in duration-150" style="margin-left: 1rem; padding-left: .75rem; border-left: 1.5px solid var(--cbm-card-border, rgba(255,255,255,.08)); margin-top: 0.25rem; display: flex; flex-direction: column; gap: 0.2rem;">
                    @if($canMasterHub)
                    <a href="{{ route('master.hub') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.hub') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M3 6a3 3 0 013-3h2.25a3 3 0 013 3v2.25a3 3 0 01-3 3H6a3 3 0 01-3-3V6zm9.75 0a3 3 0 013-3H18a3 3 0 013 3v2.25a3 3 0 01-3 3h-2.25a3 3 0 01-3-3V6zM3 15.75a3 3 0 013-3h2.25a3 3 0 013 3V18a3 3 0 01-3 3H6a3 3 0 01-3-3v-2.25zm9.75 0a3 3 0 013-3H18a3 3 0 013 3V18a3 3 0 01-3 3h-2.25a3 3 0 01-3-3v-2.25z" clip-rule="evenodd" /></svg>
                        Pusat Master Data
                    </a>
                    @endif
                    @if($canMasterApprovals)
                    <a href="{{ route('master.approvals') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.approvals') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" /></svg>
                        Master Approval
                    </a>
                    <a href="{{ route('master.ims-stock') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.ims-stock') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12.378 1.602a.75.75 0 00-.756 0L3.372 6.416a.75.75 0 00-.372.648v9.872a.75.75 0 00.372.648l8.25 4.814a.75.75 0 00.756 0l8.25-4.814a.75.75 0 00.372-.648V7.064a.75.75 0 00-.372-.648l-8.25-4.814z" /></svg>
                        Pengatur Stok IMS
                    </a>
                    @endif
                    @if($canMasterAocs)
                    <a href="{{ route('master.aocs') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.aocs') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M3.478 2.405a.75.75 0 00-.926.94l2.432 7.905H13.5a.75.75 0 010 1.5H4.984l-2.432 7.905a.75.75 0 00.926.94 60.519 60.519 0 0018.445-8.986.75.75 0 000-1.218A60.517 60.517 0 003.478 2.405z" /></svg>
                        Maskapai (AOC)
                    </a>
                    @endif
                    @if($canMasterAirports)
                    <a href="{{ route('master.airports') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.airports') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M11.54 22.351l.07.04.028.016a.76.76 0 00.723 0l.028-.015.071-.041a16.975 16.975 0 001.144-.742 19.58 19.58 0 002.683-2.282c1.944-1.99 3.963-4.98 3.963-8.827a8.25 8.25 0 00-16.5 0c0 3.846 2.02 6.837 3.963 8.827a19.58 19.58 0 002.682 2.282 16.975 16.975 0 001.145.742zM12 13.5a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd" /></svg>
                        Stations &amp; Timezone
                    </a>
                    @endif
                    @if($canMasterCbmStations)
                    <a href="{{ route('master.cbm-stations') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.cbm-stations') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M4.5 2.25a.75.75 0 000 1.5v16.5h-.75a.75.75 0 000 1.5h16.5a.75.75 0 000-1.5h-.75V3.75a.75.75 0 000-1.5H4.5zm3 3.75a.75.75 0 01.75-.75h1.5a.75.75 0 01.75.75v1.5a.75.75 0 01-.75.75h-1.5a.75.75 0 01-.75-.75V6zm6 0a.75.75 0 01.75-.75h1.5a.75.75 0 01.75.75v1.5a.75.75 0 01-.75.75h-1.5a.75.75 0 01-.75-.75V6zm-6 6a.75.75 0 01.75-.75h1.5a.75.75 0 01.75.75v1.5a.75.75 0 01-.75.75h-1.5a.75.75 0 01-.75-.75v-1.5zm6 0a.75.75 0 01.75-.75h1.5a.75.75 0 01.75.75v1.5a.75.75 0 01-.75.75h-1.5a.75.75 0 01-.75-.75v-1.5zm-6 6a.75.75 0 01.75-.75h1.5a.75.75 0 01.75.75v1.5a.75.75 0 01-.75.75h-1.5a.75.75 0 01-.75-.75v-1.5zm6 0a.75.75 0 01.75-.75h1.5a.75.75 0 01.75.75v1.5a.75.75 0 01-.75.75h-1.5a.75.75 0 01-.75-.75v-1.5z" clip-rule="evenodd" /></svg>
                        CBM Station &amp; Korhub
                    </a>
                    @endif
                    @if($canMasterAircraft)
                    <a href="{{ route('master.aircraft') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.aircraft') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M3.478 2.405a.75.75 0 00-.926.94l2.432 7.905H13.5a.75.75 0 010 1.5H4.984l-2.432 7.905a.75.75 0 00.926.94 60.519 60.519 0 0018.445-8.986.75.75 0 000-1.218A60.517 60.517 0 003.478 2.405z" /></svg>
                        Aircraft Registry
                    </a>
                    @endif
                    @if($canMasterChecklists)
                    <a href="{{ route('master.checklists') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.checklists') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M7.502 6h7.128A3.375 3.375 0 0118 9.375v9.375a3 3 0 003-3V6.108c0-1.505-1.125-2.811-2.664-2.94a48.972 48.972 0 00-.673-.05A3 3 0 0015 1.5h-1.5a3 3 0 00-2.663 1.618c-.225.015-.45.032-.673.05C8.662 3.295 7.554 4.542 7.502 6zM13.5 3A1.5 1.5 0 0012 4.5h4.5A1.5 1.5 0 0015 3h-1.5z" clip-rule="evenodd" /><path fill-rule="evenodd" d="M3 9.375C3 8.339 3.84 7.5 4.875 7.5h9.75c1.036 0 1.875.84 1.875 1.875v11.25c0 1.035-.84 1.875-1.875 1.875h-9.75A1.875 1.875 0 013 20.625V9.375zm6.75 4.125a.75.75 0 00-1.06 0l-1.72 1.72-.72-.72a.75.75 0 00-1.06 1.06l1.25 1.25a.75.75 0 001.06 0l2.25-2.25a.75.75 0 000-1.06z" clip-rule="evenodd" /></svg>
                        Checklist Inspeksi
                    </a>
                    @endif
                    @if($canMasterComplianceCodes)
                    <a href="{{ route('master.compliance-kpi') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.compliance-kpi') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M2.25 13.5a8.25 8.25 0 018.25-8.25.75.75 0 01.75.75v6.75H18a.75.75 0 01.75.75 8.25 8.25 0 01-16.5 0z" clip-rule="evenodd" /><path fill-rule="evenodd" d="M12.75 3a.75.75 0 01.75-.75 8.25 8.25 0 018.25 8.25.75.75 0 01-.75.75h-7.5a.75.75 0 01-.75-.75V3z" clip-rule="evenodd" /></svg>
                        Compliance &amp; KPI
                    </a>
                    <a href="{{ route('master.codes') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.codes') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M5.25 2.25a3 3 0 00-3 3v4.318a3 3 0 00.879 2.121l9.58 9.581c.92.92 2.39 1.186 3.548.428a18.849 18.849 0 005.441-5.44c.758-1.16.492-2.629-.428-3.548l-9.58-9.581a3 3 0 00-2.122-.879H5.25zM6.375 7.5a1.125 1.125 0 100-2.25 1.125 1.125 0 000 2.25z" clip-rule="evenodd" /></svg>
                        Defect &amp; Shift Codes
                    </a>
                    @endif
                    @if($canMasterWorkshop)
                    <a href="{{ route('master.workshop') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.workshop') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12.378 1.602a.75.75 0 00-.756 0L3.372 6.416a.75.75 0 00-.372.648v9.872a.75.75 0 00.372.648l8.25 4.814a.75.75 0 00.756 0l8.25-4.814a.75.75 0 00.372-.648V7.064a.75.75 0 00-.372-.648l-8.25-4.814z" /></svg>
                        Workshop Catalog &amp; Racks
                    </a>
                    @endif
                    @if($canMasterCategories)
                    <a href="{{ route('master.categories') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.categories') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M19.5 21a3 3 0 003-3V9a3 3 0 00-3-3h-5.379a1.5 1.5 0 01-1.06-.44l-2.122-2.12a1.5 1.5 0 00-1.06-.44H4.5A3 3 0 001.5 6v12a3 3 0 003 3h15z" clip-rule="evenodd" /></svg>
                        Job Categories
                    </a>
                    @endif
                    @if($canMasterDivisions)
                    <a href="{{ route('master.divisions') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.divisions') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M4.5 6.375a4.125 4.125 0 118.25 0 4.125 4.125 0 01-8.25 0zM14.25 8.625a3.375 3.375 0 116.75 0 3.375 3.375 0 01-6.75 0zM1.5 19.125a7.125 7.125 0 0114.25 0v.003l-.001.119a.75.75 0 01-.363.63 13.067 13.067 0 01-6.761 1.873c-2.472 0-4.786-.684-6.76-1.873a.75.75 0 01-.364-.63l-.001-.122zM17.25 19.128l-.001.144a2.25 2.25 0 01-.233.96 10.088 10.088 0 005.06-1.01.75.75 0 00.42-.643 4.875 4.875 0 00-6.957-4.611 8.586 8.586 0 011.71 5.157v.003z" /></svg>
                        Divisions
                    </a>
                    @endif
                    @if($canMasterPositions)
                    <a href="{{ route('master.positions') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.positions') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M7.5 5.25a3 3 0 013-3h3a3 3 0 013 3v.205c.933.085 1.857.197 2.774.334 1.454.218 2.476 1.483 2.476 2.917v3.033c0 1.211-.734 2.352-1.936 2.752A24.726 24.726 0 0112 15.75c-2.73 0-5.36-.442-7.814-1.259-1.202-.4-1.936-1.541-1.936-2.752V8.706c0-1.434 1.022-2.7 2.476-2.917A48.814 48.814 0 017.5 5.455V5.25zm7.5 0v.09a49.488 49.488 0 00-6 0v-.09a1.5 1.5 0 011.5-1.5h3a1.5 1.5 0 011.5 1.5zm-3 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" /></svg>
                        Positions
                    </a>
                    @endif
                    @if($canMasterCapacityConfig)
                    <a href="{{ route('master.capacity-config') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs(['master.capacity-config', 'master.painting-aiec-capacity']) ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M3 10.5a.75.75 0 01.75-.75h1.5a.75.75 0 01.75.75v8.25a.75.75 0 01-.75.75h-1.5a.75.75 0 01-.75-.75v-8.25zm5.25-4.5a.75.75 0 01.75-.75h1.5a.75.75 0 01.75.75v12.75a.75.75 0 01-.75.75h-1.5a.75.75 0 01-.75-.75V6zm5.25-3a.75.75 0 01.75-.75h1.5a.75.75 0 01.75.75v15.75a.75.75 0 01-.75.75h-1.5a.75.75 0 01-.75-.75V3z" clip-rule="evenodd" /></svg>
                        Capacity Settings
                    </a>
                    @endif
                    @if($canMasterRonConfig)
                    <a href="{{ route('master.ron-config') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.ron-config') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M9.528 1.718a.75.75 0 01.162.819A8.97 8.97 0 009 6a9 9 0 009 9 8.97 8.97 0 003.463-.69.75.75 0 01.981.98 10.503 10.503 0 01-9.694 6.46c-5.799 0-10.5-4.701-10.5-10.5 0-4.368 2.667-8.112 6.46-9.694a.75.75 0 01.818.162z" clip-rule="evenodd" /></svg>
                        RON Config
                    </a>
                    @endif
                    @if($canSources)
                    <a href="{{ route('sources.index') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('sources.index') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M4.755 10.059a7.5 7.5 0 0112.548-3.364l1.903 1.903h-3.183a.75.75 0 100 1.5h4.992a.75.75 0 00.75-.75V4.356a.75.75 0 00-1.5 0v3.18l-1.9-1.9A9 9 0 003.306 9.67a.75.75 0 101.45.388zm15.408 3.352a.75.75 0 00-.919.53 7.5 7.5 0 01-12.548 3.364l-1.902-1.903h3.183a.75.75 0 000-1.5H2.984a.75.75 0 00-.75.75v4.992a.75.75 0 001.5 0v-3.18l1.9 1.9a9 9 0 0013.621-4.004.75.75 0 00-.53-.919z" clip-rule="evenodd" /></svg>
                        Data Sources
                    </a>
                    @endif
                    @if($canMasterDropdowns)
                    <a href="{{ route('master.data', 'hold_reason') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.data') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M3 6a3 3 0 013-3h12a3 3 0 013 3v12a3 3 0 01-3 3H6a3 3 0 01-3-3V6zm14.25 1.5a.75.75 0 00-1.5 0v1.5a.75.75 0 001.5 0V7.5zm0 4.5a.75.75 0 00-1.5 0v1.5a.75.75 0 001.5 0V12zm0 4.5a.75.75 0 00-1.5 0v1.5a.75.75 0 001.5 0v-1.5z" clip-rule="evenodd" /></svg>
                        Pilihan Dropdown &amp; Aturan
                    </a>
                    @endif
                </div>
            </div>
            @endif

            {{-- 8. SISTEM & KEAMANAN --}}
            @if($canSecurityGroup)
            @php
                $isSecurityNavActive = request()->routeIs(['users.index', 'roles.index', 'audit.index', 'master.rbac-tiers', 'master.ppt-themes']);
            @endphp
            <div x-data="{ open: {{ $isSecurityNavActive ? 'true' : 'false' }} }">
                <button type="button" @click="open = !open" class="cbm-nav-item {{ $isSecurityNavActive ? 'cbm-active' : '' }}" style="justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: .75rem; min-width: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd" d="M12.516 2.17a.75.75 0 00-1.032 0 11.209 11.209 0 01-7.877 3.08.75.75 0 00-.722.515A12.74 12.74 0 002.25 9.75c0 5.942 4.064 10.933 9.563 12.348a.749.749 0 00.374 0c5.499-1.415 9.563-6.406 9.563-12.348 0-1.39-.223-2.73-.635-3.985a.75.75 0 00-.722-.516l-.143.001c-2.996 0-5.717-1.17-7.734-3.08zm3.094 8.016a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" />
                        </svg>
                        <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">System &amp; Security</span>
                    </div>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1rem; height: 1rem; flex-shrink: 0; transition: transform 0.2s ease;" :style="{ transform: open ? 'rotate(180deg)' : 'rotate(0deg)' }">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
                <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:leave="transition ease-in duration-150" style="margin-left: 1rem; padding-left: .75rem; border-left: 1.5px solid var(--cbm-card-border, rgba(255,255,255,.08)); margin-top: 0.25rem; display: flex; flex-direction: column; gap: 0.2rem;">
                    @if($canUsers)
                    <a href="{{ route('users.index') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('users.index') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M8.25 6.75a3.75 3.75 0 117.5 0 3.75 3.75 0 01-7.5 0zM15.75 9.75a3 3 0 116 0 3 3 0 01-6 0zM2.25 9.75a3 3 0 116 0 3 3 0 01-6 0zM6.31 15.117A6.745 6.745 0 0112 12a6.745 6.745 0 016.709 7.498.75.75 0 01-.372.568A12.696 12.696 0 0112 21.75c-2.305 0-4.47-.612-6.337-1.684a.75.75 0 01-.372-.568 6.787 6.787 0 011.019-4.38z" clip-rule="evenodd" /></svg>
                        Users
                    </a>
                    @endif
                    @if($canRoles)
                    <a href="{{ route('roles.index') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('roles.index') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M15.75 1.5a6.75 6.75 0 00-6.651 7.906c-.067.39-.232.748-.48 1.036L3.42 15.64a2.25 2.25 0 00-.67 1.591v2.52c0 .621.504 1.125 1.125 1.125h2.25a1.125 1.125 0 001.125-1.125v-1.125h1.5a1.125 1.125 0 001.125-1.125v-1.125h1.5a1.125 1.125 0 00.796-.33l1.164-1.164c.288-.248.646-.413 1.036-.48A6.75 6.75 0 1015.75 1.5zm2.25 5.25a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z" clip-rule="evenodd" /></svg>
                        Roles &amp; Permissions
                    </a>
                    @endif
                    @if($canRbacTiers)
                    <a href="{{ route('master.rbac-tiers') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.rbac-tiers') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12.516 2.17a.75.75 0 00-1.032 0 11.209 11.209 0 01-7.877 3.08.75.75 0 00-.722.515A12.74 12.74 0 002.25 9.75c0 5.942 4.064 10.933 9.563 12.348a.749.749 0 00.374 0c5.499-1.415 9.563-6.406 9.563-12.348 0-1.39-.223-2.73-.635-3.985a.75.75 0 00-.722-.516l-.143.001c-2.996 0-5.717-1.17-7.734-3.08z" clip-rule="evenodd" /></svg>
                        RBAC View-Only Tiers
                    </a>
                    @endif
                    @if($canPptThemes)
                    <a href="{{ route('master.ppt-themes') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('master.ppt-themes') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M1.5 6a2.25 2.25 0 012.25-2.25h16.5A2.25 2.25 0 0122.5 6v12a2.25 2.25 0 01-2.25 2.25H3.75A2.25 2.25 0 011.5 18V6zM3 16.06V18c0 .414.336.75.75.75h16.5A.75.75 0 0021 18v-1.94l-2.69-2.689a1.5 1.5 0 00-2.12 0l-.88.879.97.97a.75.75 0 11-1.06 1.06l-5.16-5.159a1.5 1.5 0 00-2.12 0L3 16.061zm10.125-7.81a1.125 1.125 0 112.25 0 1.125 1.125 0 01-2.25 0z" clip-rule="evenodd" /></svg>
                        Master Tema PPT
                    </a>
                    @endif
                    @if($canAudit)
                    <a href="{{ route('audit.index') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('audit.index') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12 1.5a5.25 5.25 0 00-5.25 5.25v3a3 3 0 00-3 3v6.75a3 3 0 003 3h10.5a3 3 0 003-3v-6.75a3 3 0 00-3-3v-3c0-2.9-2.35-5.25-5.25-5.25zm3.75 8.25v-3a3.75 3.75 0 10-7.5 0v3h7.5z" clip-rule="evenodd" /></svg>
                        Audit Trail
                    </a>
                    @endif
                </div>
            </div>
            @endif

            {{-- 9. PUSAT DOKUMEN & PROFIL --}}
            @if($canDocsProfileGroup)
            <div x-data="{ open: {{ request()->routeIs(['documents.*', 'profile.index']) ? 'true' : 'false' }} }">
                <button type="button" @click="open = !open" class="cbm-nav-item {{ request()->routeIs(['documents.*', 'profile.index']) ? 'cbm-active' : '' }}" style="justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: .75rem; min-width: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.625 1.5c-1.036 0-1.875.84-1.875 1.875v17.25c0 1.035.84 1.875 1.875 1.875h12.75c1.035 0 1.875-.84 1.875-1.875V12.75A3.75 3.75 0 0016.5 9h-1.875a1.875 1.875 0 01-1.875-1.875V5.25A3.75 3.75 0 009 1.5H5.625zM7.5 15a.75.75 0 01.75-.75h7.5a.75.75 0 010 1.5h-7.5A.75.75 0 017.5 15zm.75 2.25a.75.75 0 000 1.5H12a.75.75 0 000-1.5H8.25z" clip-rule="evenodd" /><path d="M12.971 1.816A5.23 5.23 0 0114.25 5.25v1.875c0 .207.168.375.375.375H16.5a5.23 5.23 0 013.434 1.279 9.768 9.768 0 00-6.963-6.963z" />
                        </svg>
                        <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Documents &amp; Profile</span>
                    </div>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1rem; height: 1rem; flex-shrink: 0; transition: transform 0.2s ease;" :style="{ transform: open ? 'rotate(180deg)' : 'rotate(0deg)' }">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
                <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:leave="transition ease-in duration-150" style="margin-left: 1rem; padding-left: .75rem; border-left: 1.5px solid var(--cbm-card-border, rgba(255,255,255,.08)); margin-top: 0.25rem; display: flex; flex-direction: column; gap: 0.2rem;">
                    @if($canDocumentsCenter)
                    <a href="{{ route('documents.index') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('documents.index') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M4.5 4.5a3 3 0 00-3 3v9a3 3 0 003 3h8.25a3 3 0 003-3v-9a3 3 0 00-3-3H4.5zm0 1.5h8.25a1.5 1.5 0 011.5 1.5v9a1.5 1.5 0 01-1.5 1.5H4.5A1.5 1.5 0 013 16.5v-9A1.5 1.5 0 014.5 6z" clip-rule="evenodd" /><path d="M19.5 5.25v13.5a1.5 1.5 0 01-1.5 1.5h-3v-16.5h3a1.5 1.5 0 011.5 1.5zM12 9.75a.75.75 0 00-1.5 0v3a.75.75 0 001.5 0v-3z" /></svg>
                        CMPM &amp; SOP Documents
                    </a>
                    @endif
                    @if($canTaskCards)
                    <a href="{{ route('documents.task-cards') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('documents.task-cards') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M5.625 1.5c-1.036 0-1.875.84-1.875 1.875v17.25c0 1.035.84 1.875 1.875 1.875h12.75c1.035 0 1.875-.84 1.875-1.875V12.75A3.75 3.75 0 0016.5 9h-1.875a1.875 1.875 0 01-1.875-1.875V5.25A3.75 3.75 0 009 1.5H5.625zM7.5 15a.75.75 0 01.75-.75h7.5a.75.75 0 010 1.5h-7.5A.75.75 0 017.5 15zm0-3.75a.75.75 0 01.75-.75h3.75a.75.75 0 010 1.5H8.25a.75.75 0 01-.75-.75z" clip-rule="evenodd" /></svg>
                        Task Card Library
                    </a>
                    @endif
                    @if($canDocumentsMaster)
                    <a href="{{ route('documents.master') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('documents.master') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M2.25 5.25a3 3 0 013-3h13.5a3 3 0 013 3V15a3 3 0 01-3 3H5.25a3 3 0 01-3-3V5.25zM4.5 15a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM19.5 15a1.5 1.5 0 100-3 1.5 1.5 0 000 3z" /></svg>
                        Document Categories
                    </a>
                    @endif
                    @if($canProfile)
                    <a href="{{ route('profile.index') }}" wire:navigate class="cbm-nav-item {{ request()->routeIs('profile.index') ? 'cbm-active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M11.078 2.25c-.917 0-1.699.663-1.85 1.567L9.05 4.889c-.02.12-.115.26-.297.348a7.493 7.493 0 00-.986.57c-.166.115-.334.126-.45.083L6.3 5.508a1.875 1.875 0 00-2.282.819l-.922 1.597a1.875 1.875 0 00.432 2.385l.84.692c.095.078.17.229.154.43a7.598 7.598 0 000 1.139c.015.2-.059.352-.153.43l-.841.692a1.875 1.875 0 00-.432 2.385l.922 1.597a1.875 1.875 0 002.282.818l1.019-.382c.115-.043.283-.031.45.082.312.214.641.405.985.57.182.088.277.228.297.35l.178 1.071c.151.904.933 1.567 1.85 1.567h1.844c.916 0 1.699-.663 1.85-1.567l.178-1.072c.02-.12.114-.26.297-.349.344-.165.673-.356.985-.57.167-.114.335-.125.45-.082l1.02.382a1.875 1.875 0 002.28-.819l.923-1.597a1.875 1.875 0 00-.432-2.385l-.84-.692c-.095-.078-.17-.229-.154-.43a7.614 7.614 0 000-1.139c-.016-.2.059-.352.153-.43l.84-.692c.708-.582.891-1.59.433-2.385l-.922-1.597a1.875 1.875 0 00-2.282-.818l-1.02.382c-.114.043-.282.031-.449-.083a7.49 7.49 0 00-.985-.57c-.183-.087-.277-.227-.297-.348l-.179-1.072a1.875 1.875 0 00-1.85-1.567h-1.843zM12 15.75a3.75 3.75 0 100-7.5 3.75 3.75 0 000 7.5z" clip-rule="evenodd" /></svg>
                        My Profile
                    </a>
                    @endif
                </div>
            </div>
            @endif

        </nav>

        {{-- Footer (user info + logout) --}}
        <div class="cbm-sidebar-footer">
            <div class="cbm-user-card">
                <div class="cbm-user-avatar">
                    {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 2)) }}
                </div>
                <div style="flex:1; min-width:0;">
                    <div class="cbm-user-name">
                        <x-text-popup :text="auth()->user()->name ?? 'User'" />
                    </div>
                    <div class="cbm-user-role">{{ auth()->user()->roles->first()?->name ?? auth()->user()->jabatan ?? 'Staff' }}</div>
                </div>
                <button type="button" onclick="document.getElementById('cbm-logout-form').submit();" style="background:transparent; border:none; padding:0; cursor:pointer; color:var(--cbm-text-sub); display:flex;" title="Log Out">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1rem;height:1rem;">
                        <path fill-rule="evenodd" d="M7.5 3.75A1.5 1.5 0 006 5.25v13.5a1.5 1.5 0 001.5 1.5h6a1.5 1.5 0 001.5-1.5V15a.75.75 0 011.5 0v3.75a3 3 0 01-3 3h-6a3 3 0 01-3-3V5.25a3 3 0 013-3h6a3 3 0 013 3V9A.75.75 0 0115 9V5.25a1.5 1.5 0 00-1.5-1.5h-6zm10.72 4.72a.75.75 0 011.06 0l3 3a.75.75 0 010 1.06l-3 3a.75.75 0 11-1.06-1.06l1.72-1.72H9a.75.75 0 010-1.5h10.94l-1.72-1.72a.75.75 0 010-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
            <form id="cbm-logout-form" action="{{ route('logout') ?? '#' }}" method="POST" style="display:none;">
                @csrf
            </form>
        </div>

    </aside>
