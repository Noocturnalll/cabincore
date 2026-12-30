<div class="cbm-page-container">
    <style>
        .sa-detail-table.mod-table { min-width: 720px; table-layout: fixed; font-size: .78rem; }
        .sa-detail-table.mod-table thead th { position: static; padding: .55rem .65rem; white-space: normal; vertical-align: bottom; line-height: 1.25; letter-spacing: .05em; }
        .sa-detail-table.mod-table tbody td { padding: .6rem .65rem; white-space: normal; overflow-wrap: anywhere; vertical-align: top; }
        .sa-detail-table.mod-table tbody td:last-child { background: transparent; }
        .sa-detail-table.mod-table thead th:last-child { box-shadow: inset 0 -2px 0 var(--cbm-divider) !important; }
        .sa-detail-table.mod-table tbody td.sa-detail-nowrap, .sa-detail-nowrap { white-space: nowrap; overflow-wrap: normal; }
        .sa-detail-table.mod-table tfoot td { padding: .55rem .65rem; font-weight: 800; color: var(--cbm-text); border-top: 2px solid var(--cbm-divider); }
        .sa-detail-clamp { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }

        .sa-header-actions { display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap; }
        .sa-stats-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.9rem; margin-bottom: 1.15rem; }
        .sa-division-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.65rem; }
        .sa-choice-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.85rem; }
        .sa-choice-card {
            display: flex; flex-direction: column; align-items: flex-start; gap: 0.5rem;
            padding: 1.15rem; border-radius: 0.85rem; text-align: left; cursor: pointer;
            border: 1.5px solid var(--cbm-card-border); background: var(--cbm-input-bg);
            color: var(--cbm-text); transition: border-color .15s ease, transform .15s ease, background .15s ease;
        }
        .sa-choice-card:hover { border-color: var(--cbm-blue); background: var(--cbm-nav-hover); transform: translateY(-1px); }
        .sa-choice-icon {
            width: 2.5rem; height: 2.5rem; border-radius: 0.7rem;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .sa-mode-bar {
            display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;
            margin-bottom: 1.1rem; padding: 0.75rem 1rem; border-radius: 0.75rem;
            border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg-elevated, var(--cbm-input-bg));
        }
        .sa-mode-pills { display: inline-flex; border-radius: 0.65rem; border: 1px solid var(--cbm-card-border); overflow: hidden; background: var(--cbm-card-bg); }
        .sa-mode-pill {
            display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.48rem 0.95rem;
            font-size: 0.8rem; font-weight: 800; border: none; cursor: pointer; background: transparent; color: var(--cbm-text-muted);
        }
        .sa-mode-pill.is-active-aircraft { background: #059669; color: #ffffff; }
        .sa-mode-pill.is-active-room { background: #2563eb; color: #ffffff; }
        .sa-form-pad { padding: 1.25rem; }
        .sa-form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.9rem; }
        .sa-defect-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.75rem; }
        .sa-summary-filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.75rem; align-items: end; }
        .sa-cluster-banner { display: flex; flex-wrap: wrap; align-items: stretch; border-bottom: 2px solid #cbd5e1; }
        .sa-cluster-badge {
            background: #c80000; color: #ffffff; min-width: 190px; padding: 0.7rem 1.25rem;
            display: flex; align-items: center; justify-content: center; font-size: 0.95rem;
            font-weight: 900; letter-spacing: 0.06em; text-decoration: underline; text-underline-offset: 4px;
        }
        .sa-matrix-sticky th:first-child,
        .sa-matrix-sticky td:first-child { position: sticky; left: 0; z-index: 2; }
        .sa-matrix-sticky thead th:first-child { z-index: 3; }
        .sa-detail-hero {
            display: flex; justify-content: space-between; align-items: flex-start; gap: 0.9rem;
            margin-bottom: 1rem; background: var(--cbm-card-bg-elevated, rgba(148,163,200,0.06));
            border: 1px solid var(--cbm-border, rgba(148,163,200,0.16)); border-radius: 8px; padding: 0.9rem 1.15rem;
        }
        .sa-detail-meta {
            display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.65rem 1rem;
            background: var(--cbm-card-bg-elevated, rgba(148,163,200,0.04));
            border: 1px solid var(--cbm-border, rgba(148,163,200,0.12)); border-radius: 8px;
            padding: 0.8rem 1.1rem; margin-bottom: 1.15rem; font-size: 0.78rem;
        }
        .sa-plan-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.85rem; margin-bottom: 0.85rem; }
        .sa-impl-group { display: inline-flex; border-radius: 8px; overflow: hidden; border: 1px solid var(--cbm-border); flex-shrink: 0; }
        .sa-impl-btn {
            padding: 0.42rem 0.8rem; font-size: 0.78rem; font-weight: 800; border: none; cursor: pointer;
            background: transparent; color: var(--cbm-text-muted); min-height: 36px;
        }
        .sa-impl-btn + .sa-impl-btn { border-left: 1px solid var(--cbm-border); }
        .sa-room-cond-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; }
        .sa-room-cond-btn {
            display: flex; flex-direction: column; align-items: flex-start; gap: 0.25rem;
            padding: 0.85rem 1rem; border-radius: 0.75rem; border: 1.5px solid var(--cbm-card-border);
            background: var(--cbm-card-bg); color: var(--cbm-text); text-align: left; cursor: pointer;
        }
        .sa-room-cond-btn.is-passed { border-color: #10b981; background: rgba(16,185,129,0.12); }
        .sa-room-cond-btn.is-finding { border-color: #ef4444; background: rgba(239,68,68,0.10); }

        @media (max-width: 1023px) {
            .sa-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; }
            .sa-division-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 639px) {
            .sa-header-actions { width: 100%; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.45rem; }
            .sa-header-actions .sa-btn-input-primary { grid-column: 1 / -1; justify-content: center; min-height: 2.65rem; }
            .sa-header-actions > button { justify-content: center; min-height: 2.35rem; font-size: 0.78rem !important; }
            .sa-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.6rem; }
            .sa-stats-grid .cbm-card { padding: 0.85rem !important; }
            .sa-stats-grid .stat-value,
            .sa-stats-grid .sa-stat-num { font-size: 1.35rem !important; }
            .sa-division-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.5rem; }
            .sa-readiness-head { flex-direction: column; align-items: stretch !important; }
            .sa-readiness-head button { width: 100%; justify-content: center; }
            .sa-choice-grid { grid-template-columns: minmax(0, 1fr); }
            .sa-form-pad { padding: 0.85rem; }
            .sa-form-grid,
            .sa-defect-grid,
            .sa-summary-filters,
            .sa-plan-grid,
            .sa-room-cond-grid { grid-template-columns: minmax(0, 1fr) !important; }
            .sa-mode-bar { padding: 0.75rem; }
            .sa-mode-pills { width: 100%; }
            .sa-mode-pill { flex: 1 1 0; justify-content: center; min-height: 2.5rem; }
            .sa-impl-group { width: 100%; }
            .sa-impl-btn { flex: 1 1 0; min-height: 2.5rem; padding: 0.45rem 0.25rem; }
            .sa-form-actions { flex-direction: column-reverse; align-items: stretch !important; }
            .sa-form-actions > button { width: 100%; justify-content: center; min-height: 2.65rem; }
            .sa-cluster-badge { min-width: 0; width: 100%; padding: 0.55rem 0.85rem; }
            .sa-detail-hero { flex-direction: column; align-items: stretch; }
            .sa-detail-hero-right { text-align: left !important; }
            .sa-detail-meta { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .sa-detail-header-actions { width: 100%; justify-content: flex-end; }
        }

        @media (max-width: 399px) {
            .sa-detail-meta { grid-template-columns: minmax(0, 1fr); }
        }
    </style>

    {{-- Header --}}
    <div class="mod-header" style="margin-bottom: 1.25rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-green">
                Inspection &bull; Cabin, Exterior &amp; Facility Readiness
            </span>
            <h1 class="mod-title" style="margin-top: 0.25rem;">Self Audit</h1>
            <p class="mod-subtitle">Aircraft checklist and room audit forms, finding tracking, and document synchronization.</p>
        </div>
        <div class="mod-actions sa-header-actions">
            <button type="button"
                    wire:click="$set('showManualImportModal', true)"
                    class="mod-btn-outline"
                    style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight:700;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 12 15 15"/></svg>
                Import Manual
            </button>
            <button type="button"
                    wire:click="$set('showImportModal', true)"
                    class="mod-btn-outline"
                    style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight:700;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                Import ICT PI
            </button>
            <button type="button"
                    wire:click="export"
                    class="mod-btn-outline"
                    style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight:700;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export Excel
            </button>
            <button type="button"
                    wire:click="openInputChoiceModal"
                    class="mod-btn-primary sa-btn-input-primary"
                    style="display: inline-flex; align-items: center; gap: 0.4rem;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1.1rem; height: 1.1rem;">
                    <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
                </svg>
                Input
            </button>
        </div>
    </div>

    {{-- Flash Message Notification --}}
    @if(session()->has('message'))
    <div style="margin-bottom:1.15rem; padding:0.85rem 1.15rem; border-radius:0.75rem; background:rgba(16,185,129,0.12); border:1px solid rgba(16,185,129,0.3); color:#10b981; font-weight:700; font-size:0.85rem; display:flex; align-items:center; justify-content:space-between; gap:0.75rem;">
        <div style="display:flex; align-items:center; gap:0.6rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <span>{{ session('message') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" style="background:transparent; border:none; color:inherit; cursor:pointer; font-size:1.1rem;">&times;</button>
    </div>
    @endif

    {{-- Stats Cards --}}
    <div class="sa-stats-grid">
        <div class="cbm-card cbm-stat-card-blue" style="padding: 1.1rem;">
            <div class="stat-label">Audits This Month</div>
            <div class="stat-value sa-stat-num">{{ $stats['total_audits_month'] }} <span style="font-size: 0.8rem; font-weight:600; color:var(--cbm-text-muted);">Records</span></div>
            <div class="stat-sub">All-Time Total: {{ $stats['total_audits_all'] }} Audits</div>
        </div>
        <div class="cbm-card cbm-stat-card-green" style="padding: 1.1rem;">
            <div class="stat-label">Pass Rate</div>
            <div class="stat-value">{{ $stats['pass_rate'] }}</div>
            <div class="stat-sub">Zero Defect Compliance</div>
        </div>
        <div class="cbm-card {{ $stats['open_findings'] > 0 ? 'cbm-stat-card-amber' : 'cbm-stat-card-green' }}" style="padding: 1.1rem;">
            <div class="stat-label">Self Audit Findings</div>
            <div class="stat-value">{{ $stats['total_findings'] }} <span style="font-size: 0.8rem; font-weight:600; color:var(--cbm-text-muted);">Findings</span></div>
            <div class="stat-sub">{{ $stats['open_aircraft_findings'] }} Aircraft &bull; {{ $stats['open_room_findings'] }} Room Open</div>
        </div>
        <div class="cbm-card cbm-stat-card-blue" style="padding: 1.1rem;">
            <div class="stat-label">Active Inspectors</div>
            <div class="stat-value">{{ $stats['active_technicians'] }}</div>
            <div class="stat-sub">All Stations</div>
        </div>
    </div>

    {{-- Multi-Division Readiness Strip --}}
    @php
        $divBadgeMeta = [
            'CBM' => ['label' => 'CBM'],
            'PAINTING' => ['label' => 'PAINTING'],
            'AIEC' => ['label' => 'AIEC'],
            'PI' => ['label' => 'PI'],
        ];
    @endphp
    <div class="cbm-card" style="margin-bottom: 1.15rem; padding: 1rem 1.15rem; display: flex; flex-direction: column; gap: 0.8rem;">
        <div class="sa-readiness-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
            <div>
                <div class="cbm-card-title" style="font-size:0.84rem; text-transform:uppercase; letter-spacing:0.04em;">
                    Multi-Division Self Audit Readiness &bull; Target Quality Inspection Feb 2027
                </div>
                <div style="font-size:0.76rem; color:var(--cbm-text-muted); margin-top:0.2rem;">
                    Audited fleet coverage: <strong style="color:var(--cbm-text);">{{ $readiness['unique_audited_fleet'] }}</strong> / {{ $readiness['active_fleet_total'] }} active aircraft &bull; <strong style="color:var(--cbm-text);">{{ $readiness['fleet_coverage_pct'] }}%</strong>
                    @if(($readiness['qaa_overlap']['total'] ?? 0) > 0)
                        &middot; Pre-Found vs Quality QAA: <strong style="color:var(--cbm-status-success-text);">{{ $readiness['qaa_overlap']['also_found'] }}/{{ $readiness['qaa_overlap']['total'] }} &bull; {{ $readiness['qaa_overlap']['percent'] }}%</strong>
                    @endif
                </div>
            </div>
            <button type="button" wire:click="setTab('plan')" class="mod-action-btn" style="font-size:0.76rem; padding:0.4rem 0.8rem;">
                Manage PI Plans &bull; {{ $planStats['pi_planned'] }} Planned
            </button>
        </div>
        <div class="sa-division-grid">
            @foreach($divBadgeMeta as $divKey => $meta)
                @php
                    $dStat = $readiness['divisions'][$divKey] ?? ['audits' => 0, 'unique_aircraft' => 0, 'findings' => 0, 'open_findings' => 0, 'planned' => 0];
                    $isDivActive = $divisionFilter === $divKey;
                @endphp
                <button type="button"
                        wire:click="$set('divisionFilter', '{{ $isDivActive ? '' : $divKey }}')"
                        style="text-align:left; cursor:pointer; padding:0.7rem 0.85rem; border-radius:0.75rem; border:1px solid {{ $isDivActive ? 'var(--cbm-blue)' : 'var(--cbm-card-border)' }}; background:{{ $isDivActive ? 'var(--cbm-row-hover)' : 'var(--cbm-bg-subtle)' }}; transition:all .15s ease;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-size:0.76rem; font-weight:800; color:{{ $isDivActive ? 'var(--cbm-blue)' : 'var(--cbm-text)' }};">{{ $meta['label'] }}</span>
                        <span style="font-size:0.7rem; font-weight:700; color:var(--cbm-text-muted);">{{ $dStat['unique_aircraft'] }} A/C</span>
                    </div>
                    <div style="font-size:0.82rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ $dStat['audits'] }} Audit &middot; {{ $dStat['findings'] }} Finding
                    </div>
                    <div style="font-size:0.7rem; color:var(--cbm-text-muted); margin-top:0.1rem;">
                        {{ $dStat['open_findings'] }} Open &bull; {{ $dStat['planned'] }} Planned
                    </div>
                </button>
            @endforeach
        </div>
    </div>

    @php
        $historyFilterCount = collect([
            $auditTypeFilter !== '',
            $divisionFilter !== '',
            $stationFilter !== '',
            $inspectorFilter !== '',
            $providerFilter !== '',
            $statusFilter !== '',
            $dateStart !== '',
            $dateEnd !== '',
        ])->filter()->count();
        $historyHasAnyFilter = $search !== '' || $historyFilterCount > 0;

        $findingsFilterCount = collect([
            $divisionFilter !== '',
            $stationFilter !== '',
            $inspectorFilter !== '',
            $statusFilter !== '',
        ])->filter()->count();
        $findingsHasAnyFilter = $search !== '' || $findingsFilterCount > 0;

        $planFilterCount = collect([
            $planDivisionFilter !== '',
            $planStationFilter !== '',
            $planStatusFilter !== '',
            $planDateFrom !== '',
            $planDateTo !== '',
        ])->filter()->count();
        $planHasAnyFilter = $planSearch !== '' || $planFilterCount > 0;
    @endphp

    {{-- Main Container Card --}}
    <div class="mod-card mod-card-accent-green mcard-host" x-data="{ filterSheetOpen: false }" @keydown.escape.window="filterSheetOpen = false">
        {{-- Navigation Tabs --}}
        <div class="cbm-tabs" style="padding: 0.75rem 1.15rem 0; border-bottom: 1px solid var(--cbm-divider); display: flex; gap: 0.5rem; overflow-x: auto;">
            <button type="button"
                    wire:click="setTab('history')"
                    class="cbm-tab {{ $activeTab === 'history' ? 'active' : '' }}"
                    style="display:inline-flex; align-items:center; gap:0.45rem; cursor:pointer; white-space:nowrap;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>Self Audit History</span>
                <span class="cbm-tab-count">{{ $audits->total() }}</span>
            </button>

            <button type="button"
                    wire:click="setTab('monitoring')"
                    class="cbm-tab {{ $activeTab === 'monitoring' ? 'active' : '' }}"
                    style="display:inline-flex; align-items:center; gap:0.45rem; cursor:pointer; white-space:nowrap;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="m9 16 2 2 4-4"/></svg>
                <span>STA Monitoring</span>
            </button>

            <button type="button"
                    wire:click="setTab('defects')"
                    class="cbm-tab {{ $activeTab === 'defects' ? 'active' : '' }}"
                    style="display:inline-flex; align-items:center; gap:0.45rem; cursor:pointer; white-space:nowrap;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                <span>Aircraft Findings</span>
                @if($stats['open_aircraft_findings'] > 0)
                <span style="background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text); border:1px solid rgba(255,107,107,0.3); border-radius:999px; font-size:0.68rem; font-weight:800; padding:0.1rem 0.5rem;">
                    {{ $stats['open_aircraft_findings'] }} Open
                </span>
                @else
                <span class="cbm-tab-count">{{ $stats['aircraft_findings'] }}</span>
                @endif
            </button>

            <button type="button"
                    wire:click="setTab('room_findings')"
                    class="cbm-tab {{ $activeTab === 'room_findings' ? 'active' : '' }}"
                    style="display:inline-flex; align-items:center; gap:0.45rem; cursor:pointer; white-space:nowrap;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/><path d="M9 9h1"/><path d="M9 13h1"/><path d="M14 9h1"/><path d="M14 13h1"/></svg>
                <span>Room Findings</span>
                @if($stats['open_room_findings'] > 0)
                <span style="background:var(--cbm-status-warning-bg); color:var(--cbm-status-warning-text); border:1px solid rgba(255,184,77,0.35); border-radius:999px; font-size:0.68rem; font-weight:800; padding:0.1rem 0.5rem;">
                    {{ $stats['open_room_findings'] }} Open
                </span>
                @else
                <span class="cbm-tab-count">{{ $stats['room_findings'] }}</span>
                @endif
            </button>

            <button type="button"
                    wire:click="setTab('plan')"
                    class="cbm-tab {{ $activeTab === 'plan' ? 'active' : '' }}"
                    style="display:inline-flex; align-items:center; gap:0.45rem; cursor:pointer; white-space:nowrap;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <span>Self Audit Plan</span>
                <span class="cbm-tab-count">{{ $planStats['planned'] }}</span>
            </button>

            <button type="button"
                    wire:click="setTab('summary')"
                    class="cbm-tab {{ $activeTab === 'summary' ? 'active' : '' }}"
                    style="display:inline-flex; align-items:center; gap:0.45rem; cursor:pointer; white-space:nowrap;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M3 15h18"/><path d="M9 3v18"/><path d="M15 3v18"/></svg>
                <span>Summary Matrix</span>
                @if($activeTab === 'summary')
                    <span class="cbm-tab-count">{{ number_format((int) ($summaryMatrix['grand_total'] ?? 0)) }}</span>
                @endif
            </button>

            <button type="button"
                    wire:click="setTab('form')"
                    class="cbm-tab {{ $activeTab === 'form' ? 'active' : '' }}"
                    style="display:inline-flex; align-items:center; gap:0.45rem; cursor:pointer; white-space:nowrap;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                <span>Audit Form</span>
            </button>
        </div>

        {{-- ════════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 1: SELF AUDIT HISTORY                                             --}}
        {{-- ════════════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'history')
        <div>
            <div class="mod-toolbar mcard-toolbar-wrap" style="flex-wrap:wrap; gap:0.6rem;">
                <div class="mod-filters mcard-filters-wrap" style="display:flex; gap:0.6rem; flex-wrap:wrap; align-items:center; flex:1 1 auto;">
                    <div class="mcard-search-row">
                        <input type="search"
                               wire:model.live.debounce.300ms="search"
                               placeholder="Search No. Rec, Period, AC Reg, Room, Station, Inspector..."
                               class="cbm-input-control mod-search-input"
                               style="min-width: 240px;">
                        <x-mobile.filter-trigger :count="$historyFilterCount" />
                    </div>

                    <x-mobile.filter-sheet title="Filter Self Audit History" :count="$historyFilterCount" reset-action="resetFilters" :has-reset="$historyHasAnyFilter" apply-label="Apply Filter" close-label="Close filter">
                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Audit Type</span>
                            <select wire:model.live="auditTypeFilter" class="cbm-select-control">
                                <option value="">All Audit Types</option>
                                <option value="aircraft">Aircraft</option>
                                <option value="room">Room</option>
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Division</span>
                            <select wire:model.live="divisionFilter" class="cbm-select-control">
                                <option value="">All Divisions</option>
                                @foreach(\App\Models\SelfAuditPlan::DIVISIONS as $divOpt)
                                    <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Station</span>
                            <select wire:model.live="stationFilter" class="cbm-select-control">
                                <option value="">All Stations</option>
                                @foreach($stationOptions as $staOpt)
                                    <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Inspector / Name</span>
                            <select wire:model.live="inspectorFilter" class="cbm-select-control">
                                <option value="">All Names</option>
                                @foreach($inspectorOptions as $inspOpt)
                                    <option value="{{ $inspOpt }}">{{ $inspOpt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Provider</span>
                            <select wire:model.live="providerFilter" class="cbm-select-control">
                                <option value="">All Providers</option>
                                @foreach(\App\Models\Aoc::activeOptions() as $aocCode => $aocName)
                                    <option value="{{ $aocCode }}">{{ $aocCode }} &mdash; {{ $aocName }}</option>
                                @endforeach
                                <option value="ROOM">ROOM &mdash; Facility Room</option>
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Status</span>
                            <select wire:model.live="statusFilter" class="cbm-select-control">
                                <option value="">All Statuses</option>
                                <option value="Passed">Passed</option>
                                <option value="Defect Found">Defect Found</option>
                                <option value="Resolved">Resolved</option>
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">From Date</span>
                            <input type="date" wire:model.live="dateStart" class="cbm-input-control" title="From Date">
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">To Date</span>
                            <input type="date" wire:model.live="dateEnd" class="cbm-input-control" title="To Date">
                        </div>
                    </x-mobile.filter-sheet>

                    @if($historyHasAnyFilter)
                    <button type="button"
                            wire:click="resetFilters"
                            class="mcard-desktop-reset"
                            style="background:transparent; border:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); padding:0.4rem 0.75rem; border-radius:6px; font-size:0.8rem; cursor:pointer;">
                        Reset
                    </button>
                    @endif
                </div>

                <div class="mcard-meta-row" style="font-size: 0.8rem; color: var(--cbm-text-muted);">
                    Showing <strong>{{ $audits->total() }}</strong> Self Audit records
                </div>
            </div>

            {{-- Desktop Table --}}
            <div class="mod-table-wrap mcard-desktop-table">
                <table class="mod-table capacity-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">NO</th>
                            <th>NO_REC</th>
                            <th>TYPE</th>
                            <th>PERIODE</th>
                            <th>PERFORM_DATE</th>
                            <th>SCHEDULE_TYPE</th>
                            <th>PROVIDER</th>
                            <th>TARGET</th>
                            <th>STATION</th>
                            <th>INSPECTOR</th>
                            <th style="text-align:center;">RESULT</th>
                            <th style="text-align:center;">TOTAL_FINDING</th>
                            <th style="text-align:center;">SCORE</th>
                            <th>STATUS</th>
                            <th style="text-align:center;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($audits as $index => $a)
                            @php
                                $isRoom = $a->isRoomAudit();
                                $rowDiv = strtoupper(trim((string) ($a->schedule_type ?: 'CBM')));
                            @endphp
                            <tr wire:key="audit-row-{{ $a->id }}">
                                <td>{{ $audits->firstItem() + $index }}</td>
                                <td style="font-weight: 800; color: var(--cbm-blue);">{{ $a->no_rec }}</td>
                                <td>
                                    @if($isRoom)
                                        <span class="mod-badge-info">Room</span>
                                    @else
                                        <span class="mod-badge-closed">Aircraft</span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap; font-weight:700;">{{ $a->periode ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ \Carbon\Carbon::parse($a->plan_date)->format('d M Y') }}</td>
                                <td>
                                    <span class="mod-badge-neutral">{{ $rowDiv }}</span>
                                </td>
                                <td style="font-weight: 800;">{{ $a->provider ?: '-' }}</td>
                                <td>
                                    @if($isRoom)
                                        <div style="font-weight: 700; color: #60a5fa;">{{ $a->room_name ?: 'Room' }}</div>
                                        @if($a->room_location)
                                            <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">{{ $a->room_location }}</div>
                                        @endif
                                    @elseif($a->ac_reg)
                                        <span style="font-weight: 700; color: #38bdf8; background: rgba(56,189,248,0.12); padding: 0.15rem 0.45rem; border-radius: 4px; font-size: 0.75rem;">
                                            {{ $a->ac_reg }}
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td><span style="font-weight: 800;">{{ $a->station }}</span></td>
                                <td>
                                    <div style="font-weight: 600;">{{ $a->inspector_name }}</div>
                                    @if($a->inspector_id)
                                    <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">ID: {{ $a->inspector_id }}</div>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    @if($isRoom)
                                        <span class="mod-badge-neutral">Room Form</span>
                                    @else
                                        <span style="font-size:0.78rem; font-weight:700; color:var(--cbm-text); white-space:nowrap;">
                                            {{ $a->total_sat }} SAT @if($a->total_un > 0)<span style="color:var(--cbm-text-muted); font-weight:600;">/</span> {{ $a->total_un }} UN @endif
                                        </span>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    @if($a->total_published_findings > 0)
                                    <span style="font-weight:700; font-size:0.78rem; color:var(--cbm-text); white-space:nowrap;">
                                        {{ $a->total_published_findings }} Finding
                                    </span>
                                    @else
                                    <span style="color:var(--cbm-text-muted); font-size:0.78rem;">0</span>
                                    @endif
                                </td>
                                <td style="text-align:center; font-weight:800; color: {{ $isRoom ? 'var(--cbm-text-muted)' : ($a->score >= 90 ? '#10b981' : ($a->score >= 75 ? '#f59e0b' : '#ef4444')) }};">
                                    {{ $isRoom ? '-' : number_format($a->score, 2).'%' }}
                                </td>
                                <td>
                                    @if($a->status === 'Passed')
                                        <span class="mod-badge-closed"><span class="mod-badge-dot"></span>Passed</span>
                                    @elseif($a->status === 'Resolved')
                                        <span class="mod-badge-closed" style="background:rgba(59,130,246,0.15); color:#3b82f6; border-color:rgba(59,130,246,0.3);"><span class="mod-badge-dot" style="background:#3b82f6;"></span>Resolved</span>
                                    @else
                                        <span class="mod-badge-progress" style="background:rgba(239,68,68,0.15); color:#ef4444; border-color:rgba(239,68,68,0.3);"><span class="mod-badge-dot" style="background:#ef4444;"></span>Defect Found</span>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    <div style="display:inline-flex; align-items:center; gap:0.35rem;">
                                        <button type="button"
                                                wire:click="openDetail({{ $a->id }})"
                                                class="mod-btn-outline"
                                                style="padding:0.35rem 0.75rem; font-size:0.78rem; display:inline-flex; align-items:center; gap:0.3rem;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <span>Detail</span>
                                        </button>
                                        <button type="button"
                                                wire:click="deleteAudit({{ $a->id }})"
                                                wire:confirm="Delete Self Audit #{{ $a->no_rec }}?"
                                                title="Delete Audit"
                                                style="padding:0.35rem 0.5rem; font-size:0.78rem; border-radius:6px; border:1px solid rgba(239,68,68,0.3); background:rgba(239,68,68,0.08); color:#ef4444; cursor:pointer;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="15" style="padding: 3rem; text-align: center; color: var(--cbm-text-muted);">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin: 0 auto 0.75rem; opacity: 0.5;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                    <div>No Self Audit records match the current filters.</div>
                                    <button type="button" wire:click="openInputChoiceModal" class="mod-btn-primary" style="margin-top: 1rem; font-size: 0.8rem; padding: 0.45rem 1.1rem;">
                                        Start Self Audit Input
                                    </button>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="mcard-mobile-list">
                @forelse($audits as $a)
                    @php
                        $isRoom = $a->isRoomAudit();
                        $tone = $a->status === 'Passed' ? 'ok' : ($a->status === 'Resolved' ? 'info' : 'danger');
                        $photoCount = $a->defects->sum(fn ($defItem): int => (filled($defItem->photo_path) ? 1 : 0) + (filled($defItem->closed_photo_path) ? 1 : 0));
                    @endphp
                    <x-mobile.card :tone="$tone" wire:key="audit-mcard-{{ $a->id }}">
                        <x-slot:eyebrow>
                            <span>#{{ $a->no_rec }}</span>
                            <span>&bull;</span>
                            <span>{{ $isRoom ? 'Room' : 'Aircraft' }}</span>
                            <span>&bull;</span>
                            <span>{{ strtoupper($a->schedule_type ?: 'CBM') }}</span>
                            @if($photoCount > 0)
                            <span>&bull;</span>
                            <span style="color:#0284c7; font-weight:800;">{{ $photoCount }} {{ $photoCount === 1 ? 'Photo' : 'Photos' }}</span>
                            @endif
                        </x-slot:eyebrow>

                        <x-slot:title>
                            {{ $a->audit_target_label }}
                        </x-slot:title>

                        <x-slot:subtitle>
                            {{ \Carbon\Carbon::parse($a->plan_date)->format('d M Y') }} &bull; {{ $a->station }}@if($isRoom && $a->room_location) &bull; {{ $a->room_location }}@elseif(! $isRoom && $a->provider) &bull; {{ $a->provider }}@endif
                        </x-slot:subtitle>

                        <x-slot:badge>
                            <span style="font-size:0.7rem; font-weight:800; padding:0.18rem 0.55rem; border-radius:999px; background:{{ $a->status === 'Passed' ? 'rgba(16,185,129,0.16)' : ($a->status === 'Resolved' ? 'rgba(59,130,246,0.16)' : 'rgba(239,68,68,0.16)') }}; color:{{ $a->status === 'Passed' ? '#10b981' : ($a->status === 'Resolved' ? '#3b82f6' : '#ef4444') }};">
                                {{ $a->status }}
                            </span>
                        </x-slot:badge>

                        <x-slot:summary>
                            <div class="mcard-stat">
                                <div class="mcard-stat-label">{{ $isRoom ? 'Mode' : 'Score' }}</div>
                                <div class="mcard-stat-value">{{ $isRoom ? 'Room Form' : number_format($a->score, 1).'%' }}</div>
                            </div>
                            <div class="mcard-stat">
                                <div class="mcard-stat-label">Findings</div>
                                <div class="mcard-stat-value">{{ $a->total_published_findings }}@if($photoCount > 0) <span style="font-size:0.68rem; color:#0284c7;">&bull; {{ $photoCount }} Photo</span>@endif</div>
                            </div>
                            <div class="mcard-stat">
                                <div class="mcard-stat-label">Inspector</div>
                                <div class="mcard-stat-value" style="font-size:0.75rem;">{{ \Illuminate\Support\Str::limit($a->inspector_name ?: '-', 14) }}</div>
                            </div>
                        </x-slot:summary>

                        <div class="mcard-details">
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">Period</div>
                                <div class="mcard-kv-value">{{ $a->periode ?: '-' }}</div>
                            </div>
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">{{ $isRoom ? 'Location' : 'SAT / UN' }}</div>
                                <div class="mcard-kv-value">{{ $isRoom ? ($a->room_location ?: '-') : ($a->total_sat.' SAT / '.$a->total_un.' UN') }}</div>
                            </div>
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">Inspector</div>
                                <div class="mcard-kv-value">{{ $a->inspector_name ?: '-' }}</div>
                            </div>
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">Checklist / Ref</div>
                                <div class="mcard-kv-value">{{ $a->checklist_no ?: '-' }}</div>
                            </div>
                        </div>

                        <x-slot:actions>
                            <button type="button" wire:click="openDetail({{ $a->id }})" class="mod-btn-outline" style="flex:1 1 auto; justify-content:center; padding:0.45rem 0.75rem; font-size:0.78rem;">
                                View Detail
                            </button>
                            <button type="button" wire:click="deleteAudit({{ $a->id }})" wire:confirm="Delete Self Audit #{{ $a->no_rec }}?" class="mod-btn-outline" style="padding:0.45rem 0.75rem; font-size:0.78rem; color:#ef4444; border-color:rgba(239,68,68,0.35);">
                                Delete
                            </button>
                        </x-slot:actions>
                    </x-mobile.card>
                @empty
                    <div style="padding:2.5rem 1rem; text-align:center; color:var(--cbm-text-muted); grid-column:1 / -1;">
                        <div style="font-weight:700; margin-bottom:0.75rem;">No Self Audit records match the current filters.</div>
                        <button type="button" wire:click="openInputChoiceModal" class="mod-btn-primary" style="font-size:0.8rem; padding:0.45rem 1.1rem;">
                            Start Self Audit Input
                        </button>
                    </div>
                @endforelse
            </div>

            @if($audits->hasPages())
            <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--cbm-divider);">
                {{ $audits->links() }}
            </div>
            @endif
        </div>
        @endif

        {{-- ════════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 1B: STA MONITORING                                               --}}
        {{-- ════════════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'monitoring' && is_array($stationMonitor))
        @php
            $monSummary = $stationMonitor['summary'];
            $monDates = $stationMonitor['dates'];
            $monStations = $stationMonitor['filtered_stations'];
            $monDateCount = count($monDates);
            $monSingleDate = $monDates[0]['date'] ?? $monitorDate;
        @endphp
        <div style="padding: 1.15rem 1.25rem; display:flex; flex-direction:column; gap:1rem;"
             x-data="{ copied: false, copySummary() { const txt = @js($stationMonitor['copy_text']); if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(txt).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000); }); } } }">
            {{-- Control Bar --}}
            <div style="background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border); border-radius:0.85rem; padding:1rem 1.1rem; display:flex; flex-direction:column; gap:0.85rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
                    <div style="display:inline-flex; border-radius:0.6rem; border:1px solid var(--cbm-card-border); overflow:hidden; background:var(--cbm-card-bg);">
                        <button type="button"
                                wire:click="setMonitorMode('daily')"
                                style="padding:0.42rem 0.9rem; font-size:0.78rem; font-weight:800; border:none; cursor:pointer; background:{{ $monitorMode === 'daily' ? 'var(--cbm-blue)' : 'transparent' }}; color:{{ $monitorMode === 'daily' ? '#ffffff' : 'var(--cbm-text-muted)' }};">
                            1 Tanggal
                        </button>
                        <button type="button"
                                wire:click="setMonitorMode('range')"
                                style="padding:0.42rem 0.9rem; font-size:0.78rem; font-weight:800; border:none; border-left:1px solid var(--cbm-card-border); cursor:pointer; background:{{ $monitorMode === 'range' ? 'var(--cbm-blue)' : 'transparent' }}; color:{{ $monitorMode === 'range' ? '#ffffff' : 'var(--cbm-text-muted)' }};">
                            Rentang Tanggal
                        </button>
                    </div>

                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:0.4rem;">
                        <button type="button" wire:click="setMonitorPreset('today')" class="mod-btn-outline" style="padding:0.32rem 0.65rem; font-size:0.74rem; font-weight:700;">Hari Ini</button>
                        <button type="button" wire:click="setMonitorPreset('yesterday')" class="mod-btn-outline" style="padding:0.32rem 0.65rem; font-size:0.74rem; font-weight:700;">Kemarin</button>
                        <button type="button" wire:click="setMonitorPreset('7d')" class="mod-btn-outline" style="padding:0.32rem 0.65rem; font-size:0.74rem; font-weight:700;">7 Hari</button>
                        <button type="button" wire:click="setMonitorPreset('14d')" class="mod-btn-outline" style="padding:0.32rem 0.65rem; font-size:0.74rem; font-weight:700;">14 Hari</button>
                        <button type="button" wire:click="setMonitorPreset('month')" class="mod-btn-outline" style="padding:0.32rem 0.65rem; font-size:0.74rem; font-weight:700;">Bulan Ini</button>
                    </div>

                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:0.5rem;">
                        <button type="button" @click="copySummary()" class="mod-btn-outline" style="padding:0.4rem 0.8rem; font-size:0.78rem; font-weight:700; display:inline-flex; align-items:center; gap:0.35rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                            <span x-text="copied ? 'Tersalin' : 'Copy Ringkasan'">Copy Ringkasan</span>
                        </button>
                        <button type="button" wire:click="exportStationMonitor" class="mod-btn-outline" style="padding:0.4rem 0.8rem; font-size:0.78rem; font-weight:700; display:inline-flex; align-items:center; gap:0.35rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            <span>Export Excel</span>
                        </button>
                    </div>
                </div>

                <div class="sa-summary-filters">
                    @if($monitorMode === 'daily')
                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Tanggal</label>
                        <input type="date" wire:model.live="monitorDate" class="cbm-input-control" style="width:100%;">
                    </div>
                    @else
                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Dari Tanggal</label>
                        <input type="date" wire:model.live="monitorDateFrom" class="cbm-input-control" style="width:100%;">
                    </div>
                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Sampai Tanggal</label>
                        <input type="date" wire:model.live="monitorDateTo" class="cbm-input-control" style="width:100%;">
                    </div>
                    @endif

                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Divisi</label>
                        <select wire:model.live="monitorDivision" class="cbm-select-control" style="width:100%;" @disabled($lockedDivision !== null)>
                            <option value="">Semua Divisi</option>
                            @foreach(\App\Models\SelfAuditPlan::DIVISIONS as $divOpt)
                                <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Jenis Audit</label>
                        <select wire:model.live="monitorAuditType" class="cbm-select-control" style="width:100%;">
                            <option value="">Semua Jenis</option>
                            <option value="aircraft">Aircraft</option>
                            <option value="room">Room</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Summary Strip & Status Filter Pills --}}
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:0.85rem; font-size:0.82rem; color:var(--cbm-text-muted);">
                    <span>Periode: <strong style="color:var(--cbm-text);">{{ \Carbon\Carbon::parse($stationMonitor['date_from'])->format('d M Y') }}@if($stationMonitor['date_from'] !== $stationMonitor['date_to']) &ndash; {{ \Carbon\Carbon::parse($stationMonitor['date_to'])->format('d M Y') }}@endif</strong></span>
                    <span>Kepatuhan: <strong style="color:{{ $monSummary['compliance_pct'] >= 80 ? '#10b981' : '#ef4444' }};">{{ $monSummary['reported_slots'] }}/{{ $monSummary['total_slots'] }} &bull; {{ number_format($monSummary['compliance_pct'], 1) }}%</strong></span>
                    <span>STA Aktif: <strong style="color:var(--cbm-text);">{{ $monSummary['total_stations'] }}</strong></span>
                </div>

                <div style="display:flex; align-items:center; gap:0.45rem; flex-wrap:wrap;">
                    <button type="button" wire:click="setMonitorStatusFilter('all')" class="mod-btn-outline" style="padding:0.32rem 0.65rem; font-size:0.74rem; {{ $monitorStatusFilter === 'all' ? 'border-color:var(--cbm-blue); color:var(--cbm-blue);' : '' }}">
                        Semua ({{ $monSummary['total_stations'] }})
                    </button>
                    <button type="button" wire:click="setMonitorStatusFilter('reported')" class="mod-btn-outline" style="padding:0.32rem 0.65rem; font-size:0.74rem; display:inline-flex; align-items:center; gap:0.35rem; {{ $monitorStatusFilter === 'reported' ? 'border-color:#10b981; color:#10b981; background:rgba(16,185,129,0.1);' : '' }}">
                        <span style="width:0.55rem; height:0.55rem; border-radius:999px; background:#10b981; display:inline-block;"></span>
                        Sudah Audit ({{ $monSummary['stations_with_data'] }})
                    </button>
                    <button type="button" wire:click="setMonitorStatusFilter('missing')" class="mod-btn-outline" style="padding:0.32rem 0.65rem; font-size:0.74rem; display:inline-flex; align-items:center; gap:0.35rem; {{ $monitorStatusFilter === 'missing' ? 'border-color:#ef4444; color:#ef4444; background:rgba(239,68,68,0.1);' : '' }}">
                        <span style="width:0.55rem; height:0.55rem; border-radius:999px; background:#ef4444; display:inline-block;"></span>
                        Belum Audit ({{ $monSummary['stations_with_missing'] }})
                    </button>
                </div>
            </div>

            @if(empty($monStations))
                <div style="padding:2rem; text-align:center; color:var(--cbm-text-muted); font-size:0.84rem; border:1px dashed var(--cbm-card-border); border-radius:0.65rem;">
                    Tidak ada STA pada filter yang dipilih.
                </div>
            @elseif($monitorMode === 'daily')
                {{-- Single-Day Reporting Hub Style Chip Grid --}}
                <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(156px, 1fr)); gap:0.6rem;">
                    @foreach($monStations as $staRow)
                        @php
                            $dayCell = $staRow['days'][$monSingleDate] ?? ['count' => 0, 'findings' => 0, 'has_data' => false];
                            $isGreen = ! empty($dayCell['has_data']);
                            $dotColor = $isGreen ? '#10b981' : '#ef4444';
                            $bgStyle = $isGreen
                                ? 'background:rgba(16,185,129,0.10); border:1px solid rgba(16,185,129,0.38);'
                                : 'background:rgba(239,68,68,0.09); border:1px solid rgba(239,68,68,0.34);';
                            $textColor = $isGreen ? '#10b981' : '#ef4444';
                        @endphp
                        <button type="button"
                                wire:key="sa-mon-chip-{{ $staRow['code'] }}-{{ $monSingleDate }}"
                                wire:click="{{ $isGreen ? "inspectStationDate('".$staRow['code']."', '".$monSingleDate."')" : "startAuditForStationDate('".$staRow['code']."', '".$monSingleDate."')" }}"
                                data-sta-code="{{ $staRow['code'] }}"
                                data-sta-status="{{ $isGreen ? 'green' : 'red' }}"
                                title="{{ $staRow['name'] }} — {{ $isGreen ? $dayCell['count'].' audit masuk' : 'Belum self audit, klik untuk input' }}"
                                style="{{ $bgStyle }} border-radius:0.6rem; padding:0.65rem 0.75rem; text-align:left; cursor:pointer; display:flex; flex-direction:column; gap:0.25rem;">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:0.35rem; width:100%;">
                                <span style="display:inline-flex; align-items:center; gap:0.4rem; font-weight:800; font-size:0.9rem; color:var(--cbm-text);">
                                    <span style="width:0.6rem; height:0.6rem; border-radius:999px; background:{{ $dotColor }}; display:inline-block; flex-shrink:0;"></span>
                                    {{ $staRow['code'] }}
                                </span>
                                @if($isGreen && $dayCell['findings'] > 0)
                                    <span style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted);">{{ $dayCell['findings'] }} Fnd</span>
                                @endif
                            </div>
                            <div style="font-size:0.72rem; font-weight:700; color:{{ $textColor }};">
                                @if($isGreen)
                                    &#10003; {{ $dayCell['count'] }} audit
                                @else
                                    &#10007; Belum self audit
                                @endif
                            </div>
                        </button>
                    @endforeach
                </div>
            @else
                {{-- Multi-Day STA x Date Compliance Matrix --}}
                <div class="mod-table-wrap" style="border:1px solid var(--cbm-card-border); border-radius:0.65rem;">
                    <table class="mod-table sa-matrix-sticky" style="font-size:0.78rem; min-width: {{ max(640, 260 + ($monDateCount * 68)) }}px;">
                        <thead>
                            <tr>
                                <th style="min-width:130px; background:var(--cbm-card-bg);">STA</th>
                                @foreach($monDates as $dCol)
                                    <th style="text-align:center; min-width:66px; white-space:nowrap;">
                                        <div>{{ $dCol['short'] }}</div>
                                        <div style="font-size:0.66rem; font-weight:600; color:var(--cbm-text-muted);">{{ $dCol['day'] }}</div>
                                    </th>
                                @endforeach
                                <th style="text-align:center; width:72px;">TERISI</th>
                                <th style="text-align:center; width:72px;">KOSONG</th>
                                <th style="text-align:center; width:74px;">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($monStations as $staRow)
                                <tr wire:key="sa-mon-row-{{ $staRow['code'] }}">
                                    <td style="background:var(--cbm-card-bg); font-weight:800; color:var(--cbm-text); white-space:nowrap;">
                                        <div>{{ $staRow['code'] }}</div>
                                        @if($staRow['name'] !== $staRow['code'])
                                            <div style="font-size:0.68rem; font-weight:500; color:var(--cbm-text-muted); max-width:140px; overflow:hidden; text-overflow:ellipsis;">{{ $staRow['name'] }}</div>
                                        @endif
                                    </td>
                                    @foreach($monDates as $dCol)
                                        @php
                                            $ds = $dCol['date'];
                                            $cell = $staRow['days'][$ds] ?? ['count' => 0, 'findings' => 0, 'has_data' => false];
                                            $cellOk = ! empty($cell['has_data']);
                                        @endphp
                                        <td style="text-align:center; padding:0.3rem;">
                                            @if($cellOk)
                                                <button type="button"
                                                        wire:click="inspectStationDate('{{ $staRow['code'] }}', '{{ $ds }}')"
                                                        title="{{ $staRow['code'] }} pada {{ $dCol['short'] }}: {{ $cell['count'] }} audit"
                                                        data-cell="{{ $staRow['code'] }}-{{ $ds }}"
                                                        data-cell-status="green"
                                                        style="width:100%; min-width:44px; padding:0.28rem 0.35rem; border-radius:6px; border:1px solid rgba(16,185,129,0.38); background:rgba(16,185,129,0.12); color:#10b981; font-weight:800; font-size:0.74rem; cursor:pointer;">
                                                    &#10003; {{ $cell['count'] }}
                                                </button>
                                            @else
                                                <button type="button"
                                                        wire:click="startAuditForStationDate('{{ $staRow['code'] }}', '{{ $ds }}')"
                                                        title="Belum self audit di {{ $staRow['code'] }} pada {{ $dCol['short'] }}"
                                                        data-cell="{{ $staRow['code'] }}-{{ $ds }}"
                                                        data-cell-status="red"
                                                        style="width:100%; min-width:44px; padding:0.28rem 0.35rem; border-radius:6px; border:1px solid rgba(239,68,68,0.35); background:rgba(239,68,68,0.12); color:#ef4444; font-weight:900; font-size:0.8rem; cursor:pointer;">
                                                    &#10005;
                                                </button>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td style="text-align:center; font-weight:700; color:var(--cbm-text);">{{ $staRow['reported_days'] }}</td>
                                    <td style="text-align:center; font-weight:700; color:{{ $staRow['missing_days'] > 0 ? '#ef4444' : 'var(--cbm-text-muted)' }};">{{ $staRow['missing_days'] }}</td>
                                    <td style="text-align:center; font-weight:800; color:{{ $staRow['compliance_pct'] >= 100 ? '#10b981' : ($staRow['compliance_pct'] >= 50 ? 'var(--cbm-text)' : '#ef4444') }};">{{ number_format($staRow['compliance_pct'], 0) }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td style="background:var(--cbm-bg-subtle); font-weight:800; color:var(--cbm-text);">TERISI / STA</td>
                                @foreach($monDates as $dCol)
                                    <td style="text-align:center; font-weight:800; color:{{ $dCol['missing_count'] === 0 ? '#10b981' : 'var(--cbm-text)' }}; white-space:nowrap;">
                                        {{ $dCol['reported_count'] }}/{{ $monSummary['total_stations'] }}
                                    </td>
                                @endforeach
                                <td style="text-align:center; font-weight:800;">{{ $monSummary['reported_slots'] }}</td>
                                <td style="text-align:center; font-weight:800; color:{{ $monSummary['missing_slots'] > 0 ? '#ef4444' : 'var(--cbm-text-muted)' }};">{{ $monSummary['missing_slots'] }}</td>
                                <td style="text-align:center; font-weight:800;">{{ number_format($monSummary['compliance_pct'], 0) }}%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif

            {{-- Ringkasan STA Belum Self Audit per Tanggal --}}
            <div style="background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border); border-radius:0.75rem; padding:0.95rem 1.1rem;">
                <div style="font-size:0.82rem; font-weight:800; color:var(--cbm-text); margin-bottom:0.6rem;">
                    Ringkasan STA Belum Self Audit per Tanggal
                </div>
                <div style="display:flex; flex-direction:column; gap:0.4rem;">
                    @foreach($monDates as $dCol)
                        <div style="display:flex; align-items:flex-start; gap:0.65rem; flex-wrap:wrap; font-size:0.78rem; padding:0.35rem 0; border-bottom:1px dashed var(--cbm-divider);">
                            <span style="min-width:96px; font-weight:800; color:var(--cbm-text);">{{ $dCol['short'] }} &bull; {{ $dCol['day'] }}</span>
                            @if($dCol['missing_count'] > 0)
                                <div style="display:flex; flex-wrap:wrap; gap:0.35rem; align-items:center;">
                                    @foreach($dCol['missing_stations'] as $missSta)
                                        <button type="button"
                                                wire:click="startAuditForStationDate('{{ $missSta }}', '{{ $dCol['date'] }}')"
                                                style="padding:0.12rem 0.5rem; border-radius:5px; border:1px solid rgba(239,68,68,0.35); background:rgba(239,68,68,0.12); color:#ef4444; font-weight:800; font-size:0.72rem; cursor:pointer;">
                                            &#10005; {{ $missSta }}
                                        </button>
                                    @endforeach
                                </div>
                            @else
                                <span style="color:#10b981; font-weight:700;">&#10003; Semua STA sudah self audit</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        {{-- ════════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 2: AIRCRAFT FINDINGS                                             --}}
        {{-- ════════════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'defects')
        <div>
            <div class="mod-toolbar mcard-toolbar-wrap" style="flex-wrap:wrap; gap:0.6rem;">
                <div class="mod-filters mcard-filters-wrap" style="display:flex; gap:0.6rem; flex-wrap:wrap; align-items:center; flex:1 1 auto;">
                    <div class="mcard-search-row">
                        <input type="search"
                               wire:model.live.debounce.300ms="search"
                               placeholder="Search Finding No, Description, AC Reg, Station..."
                               class="cbm-input-control mod-search-input"
                               style="min-width: 260px;">
                        <x-mobile.filter-trigger :count="$findingsFilterCount" />
                    </div>

                    <x-mobile.filter-sheet title="Filter Aircraft Findings" :count="$findingsFilterCount" reset-action="resetFilters" :has-reset="$findingsHasAnyFilter" apply-label="Apply Filter" close-label="Close filter">
                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Station</span>
                            <select wire:model.live="stationFilter" class="cbm-select-control">
                                <option value="">All Stations</option>
                                @foreach($stationOptions as $staOpt)
                                    <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Inspector / Name</span>
                            <select wire:model.live="inspectorFilter" class="cbm-select-control">
                                <option value="">All Names</option>
                                @foreach($inspectorOptions as $inspOpt)
                                    <option value="{{ $inspOpt }}">{{ $inspOpt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Division</span>
                            <select wire:model.live="divisionFilter" class="cbm-select-control">
                                <option value="">All Divisions</option>
                                @foreach(\App\Models\SelfAuditPlan::DIVISIONS as $divOpt)
                                    <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Status</span>
                            <select wire:model.live="statusFilter" class="cbm-select-control">
                                <option value="">All Statuses</option>
                                <option value="Open">Status: Open</option>
                                <option value="Closed">Status: Closed</option>
                            </select>
                        </div>
                    </x-mobile.filter-sheet>
                </div>

                <div class="mcard-meta-row" style="font-size:0.8rem; color:var(--cbm-text-muted);">
                    Automatic Synchronization with CML / NSRDI &amp; AC Surveillance
                </div>
            </div>

            {{-- Desktop Table --}}
            <div class="mod-table-wrap mcard-desktop-table">
                <table class="mod-table capacity-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">NO</th>
                            <th>NO_REC</th>
                            <th>FINDING_NO</th>
                            <th>PERIODE</th>
                            <th>PERFORM_DATE</th>
                            <th>PROVIDER</th>
                            <th>TARGET</th>
                            <th>STATION</th>
                            <th>SCOPE</th>
                            <th>FINDING_DESCRIPTION</th>
                            <th>STATUS</th>
                            <th>CLOSED_DATE</th>
                            <th>DEFER</th>
                            <th>NO_DOC</th>
                            <th>STATUS DOC</th>
                            <th>CLOSED DATE</th>
                            <th>STA</th>
                            <th style="text-align:center;">OPEN &amp; CLOSED PHOTO</th>
                            <th style="text-align:center;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($defectFindings as $index => $def)
                            @php
                                $ict = $def->ictFinding;
                                $sa = $def->selfAudit;
                                $isRoom = $sa?->isRoomAudit() ?? false;
                            @endphp
                            <tr wire:key="defect-log-{{ $def->id }}">
                                <td>{{ $defectFindings->firstItem() + $index }}</td>
                                <td>{{ $sa?->no_rec ?? '-' }}</td>
                                <td style="font-weight: 800; color: #f59e0b; white-space:nowrap;">{{ $def->no_finding }}</td>
                                <td style="white-space:nowrap;">{{ $sa?->periode ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ $sa?->plan_date?->format('d M Y') ?? '-' }}</td>
                                <td>{{ $sa?->provider ?? '-' }}</td>
                                <td style="font-weight:800; color:{{ $isRoom ? '#60a5fa' : '#38bdf8' }};">{{ $sa?->audit_target_label ?? '-' }}</td>
                                <td>{{ $sa?->station ?? '-' }}</td>
                                <td style="white-space:nowrap;" title="{{ $def->checkpoint_title }}">
                                    @if($isRoom)
                                        {{ $def->checkpoint_title ?: 'General Room Area' }}
                                    @else
                                        {{ $sa?->items->firstWhere('category_code', $def->category_code)?->category_name ?? $def->category_code }} &bull; Item {{ $def->item_no }}
                                    @endif
                                </td>
                                <td style="max-width: 280px; min-width: 220px; white-space:normal; font-size: 0.82rem; text-align:left;">
                                    {{ $def->defect_description }}
                                    @if($def->corrective_action)
                                        <div style="font-size:0.72rem; color:var(--cbm-text-muted);">Action: {{ $def->corrective_action }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($def->is_closed)
                                    <span class="mod-badge-closed"><span class="mod-badge-dot"></span>Closed</span>
                                    @else
                                    <span class="mod-badge-progress"><span class="mod-badge-dot"></span>Open</span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">{{ $def->closed_at ? $def->closed_at->format('d M Y') : '-' }}</td>
                                @if($ict && ! $isRoom)
                                    @include('livewire.partials.ict-doc-cells', ['finding' => $ict])
                                @else
                                    <td>-</td><td>-</td><td>-</td><td>-</td><td>-</td>
                                @endif
                                <td style="text-align:center;">
                                    <div style="display:inline-flex; flex-direction:column; gap:0.25rem; align-items:center;">
                                        @if($def->photo_path)
                                        <button type="button"
                                                wire:click="openDefectPhoto({{ $def->id }}, 'open')"
                                                style="background:none; border:1px solid var(--cbm-card-border); border-radius:6px; padding:0.18rem 0.4rem; cursor:pointer; color:#0284c7; display:inline-flex; align-items:center; gap:0.3rem; font-size:0.7rem; font-weight:700;">
                                            <img src="{{ route('modules.inspection.self-audit.defect-photo', $def->id, false) }}"
                                                 alt="{{ $def->no_finding }}"
                                                 loading="lazy"
                                                 style="width:24px; height:24px; object-fit:cover; border-radius:4px; display:block;">
                                            <span>Open</span>
                                        </button>
                                        @endif
                                        @if($def->closed_photo_path)
                                        <button type="button"
                                                wire:click="openDefectPhoto({{ $def->id }}, 'closed')"
                                                style="background:none; border:1px solid rgba(16,185,129,0.4); border-radius:6px; padding:0.18rem 0.4rem; cursor:pointer; color:#10b981; display:inline-flex; align-items:center; gap:0.3rem; font-size:0.7rem; font-weight:700;">
                                            <img src="{{ route('modules.inspection.self-audit.defect-photo', ['defect' => $def->id, 'type' => 'closed'], false) }}"
                                                 alt="{{ $def->no_finding }}"
                                                 loading="lazy"
                                                 style="width:24px; height:24px; object-fit:cover; border-radius:4px; display:block;">
                                            <span>Closed</span>
                                        </button>
                                        @endif
                                        @if(! $def->photo_path && ! $def->closed_photo_path)
                                        <button type="button"
                                                wire:click="openEvidenceModal({{ $def->id }}, {{ $def->is_closed ? 'false' : 'true' }})"
                                                style="background:none; border:1px dashed var(--cbm-card-border); border-radius:6px; padding:0.2rem 0.45rem; cursor:pointer; color:var(--cbm-text-muted); font-size:0.7rem; font-weight:700;">
                                            + Photo
                                        </button>
                                        @endif
                                    </div>
                                </td>
                                <td style="text-align:center;">
                                    <div style="display:inline-flex; gap:0.3rem; align-items:center; justify-content:center;">
                                        @if($def->is_closed)
                                            <button type="button"
                                                    wire:click="openEvidenceModal({{ $def->id }}, false)"
                                                    class="mod-btn-outline"
                                                    style="padding:0.28rem 0.5rem; font-size:0.7rem; color:#0284c7; border-color:rgba(2,132,199,0.35);">
                                                Evidence
                                            </button>
                                            <button type="button"
                                                    wire:click="toggleDefectStatus({{ $def->id }})"
                                                    class="mod-btn-outline"
                                                    style="padding:0.28rem 0.5rem; font-size:0.7rem;">
                                                Reopen
                                            </button>
                                        @else
                                            <button type="button"
                                                    wire:click="openEvidenceModal({{ $def->id }}, true)"
                                                    class="mod-btn-outline"
                                                    style="padding:0.3rem 0.6rem; font-size:0.72rem;">
                                                Close
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="19" style="padding: 2.5rem; text-align: center; color: var(--cbm-text-muted);">
                                    No findings found for Self Audit.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="mcard-mobile-list">
                @forelse($defectFindings as $def)
                    @php
                        $sa = $def->selfAudit;
                        $ict = $def->ictFinding;
                        $isRoom = $sa?->isRoomAudit() ?? false;
                    @endphp
                    <x-mobile.card :tone="$def->is_closed ? 'ok' : 'danger'" wire:key="defect-mcard-{{ $def->id }}">
                        <x-slot:eyebrow>
                            <span>{{ $def->no_finding }}</span>
                            <span>&bull;</span>
                            <span>{{ $isRoom ? 'Room' : 'Aircraft' }}</span>
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $sa?->audit_target_label ?? '-' }}</x-slot:title>
                        <x-slot:subtitle>{{ $sa?->plan_date?->format('d M Y') ?? '-' }} &bull; {{ $sa?->station ?? '-' }}</x-slot:subtitle>
                        <x-slot:badge>
                            <span style="font-size:0.7rem; font-weight:800; padding:0.18rem 0.55rem; border-radius:999px; background:{{ $def->is_closed ? 'rgba(16,185,129,0.16)' : 'rgba(239,68,68,0.16)' }}; color:{{ $def->is_closed ? '#10b981' : '#ef4444' }};">
                                {{ $def->is_closed ? 'Closed' : 'Open' }}
                            </span>
                        </x-slot:badge>

                        <div style="font-size:0.82rem; font-weight:600; color:var(--cbm-text); line-height:1.4; margin-bottom:0.5rem;">
                            {{ $def->defect_description }}
                        </div>

                        @if($def->photo_path)
                        <div style="margin-bottom:0.45rem;">
                            <button type="button"
                                    wire:click="openDefectPhoto({{ $def->id }}, 'open')"
                                    style="display:inline-flex; align-items:center; gap:0.6rem; width:100%; padding:0.4rem 0.6rem; border-radius:8px; border:1px solid rgba(2,132,199,0.35); background:rgba(2,132,199,0.06); color:#0284c7; font-size:0.76rem; font-weight:700; cursor:pointer; text-align:left;">
                                <img src="{{ route('modules.inspection.self-audit.defect-photo', $def->id, false) }}"
                                     alt="{{ $def->no_finding }}"
                                     loading="lazy"
                                     style="width:48px; height:48px; object-fit:cover; border-radius:6px; flex-shrink:0;">
                                <span style="flex:1 1 auto;">Open Evidence Photo</span>
                                <span>View Photo</span>
                            </button>
                        </div>
                        @endif

                        @if($def->closed_photo_path)
                        <div style="margin-bottom:0.55rem;">
                            <button type="button"
                                    wire:click="openDefectPhoto({{ $def->id }}, 'closed')"
                                    style="display:inline-flex; align-items:center; gap:0.6rem; width:100%; padding:0.4rem 0.6rem; border-radius:8px; border:1px solid rgba(16,185,129,0.4); background:rgba(16,185,129,0.08); color:#10b981; font-size:0.76rem; font-weight:700; cursor:pointer; text-align:left;">
                                <img src="{{ route('modules.inspection.self-audit.defect-photo', ['defect' => $def->id, 'type' => 'closed'], false) }}"
                                     alt="{{ $def->no_finding }}"
                                     loading="lazy"
                                     style="width:48px; height:48px; object-fit:cover; border-radius:6px; flex-shrink:0;">
                                <span style="flex:1 1 auto;">Closed Evidence Photo</span>
                                <span>View Photo</span>
                            </button>
                        </div>
                        @endif

                        <div class="mcard-details">
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">Area</div>
                                <div class="mcard-kv-value">{{ $isRoom ? ($def->checkpoint_title ?: 'General Room Area') : ('Area '.$def->category_code.' Item '.$def->item_no) }}</div>
                            </div>
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">Severity</div>
                                <div class="mcard-kv-value">{{ $def->severity ?: 'Minor' }}</div>
                            </div>
                            @if($def->corrective_action)
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">Action</div>
                                <div class="mcard-kv-value">{{ $def->corrective_action }}</div>
                            </div>
                            @endif
                            @if($def->closing_remarks)
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">Closing Note</div>
                                <div class="mcard-kv-value">{{ $def->closing_remarks }}</div>
                            </div>
                            @endif
                            @if($ict?->no_doc)
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">Document</div>
                                <div class="mcard-kv-value">{{ $ict->doc_source }} {{ $ict->no_doc }}</div>
                            </div>
                            @endif
                        </div>

                        <x-slot:actions>
                            @if($def->is_closed)
                            <button type="button" wire:click="openEvidenceModal({{ $def->id }}, false)" class="mod-btn-outline" style="padding:0.4rem 0.75rem; font-size:0.76rem; color:#0284c7; border-color:rgba(2,132,199,0.4);">
                                Evidence
                            </button>
                            <button type="button" wire:click="toggleDefectStatus({{ $def->id }})" class="mod-btn-outline" style="flex:1 1 auto; justify-content:center; padding:0.4rem 0.75rem; font-size:0.76rem;">
                                Reopen
                            </button>
                            @else
                            <button type="button" wire:click="openEvidenceModal({{ $def->id }}, true)" class="mod-btn-outline" style="flex:1 1 auto; justify-content:center; padding:0.4rem 0.75rem; font-size:0.76rem;">
                                Close Finding
                            </button>
                            @endif
                        </x-slot:actions>
                    </x-mobile.card>
                @empty
                    <div style="padding:2.5rem 1rem; text-align:center; color:var(--cbm-text-muted); grid-column:1 / -1;">
                        No findings found for Self Audit.
                    </div>
                @endforelse
            </div>

            @if($defectFindings->hasPages())
            <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--cbm-divider);">
                {{ $defectFindings->links() }}
            </div>
            @endif
        </div>
        @endif

        {{-- ════════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 2B: ROOM FINDINGS (STANDALONE FACILITY CLEARANCE NOTICE)          --}}
        {{-- ════════════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'room_findings')
        <div>
            @if($stats['open_room_findings'] > 0)
            <div style="padding:0.85rem 1.25rem; background:var(--cbm-status-warning-bg); border-bottom:1px solid var(--cbm-divider); color:var(--cbm-status-warning-text); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.6rem; font-size:0.82rem; font-weight:700;">
                <span style="display:inline-flex; align-items:center; gap:0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <span>Notice: {{ $stats['open_room_findings'] }} room {{ $stats['open_room_findings'] === 1 ? 'finding requires' : 'findings require' }} facility clearance.</span>
                </span>
                <span style="font-size:0.74rem; opacity:0.9;">Tracked separately from ICT Findings</span>
            </div>
            @endif

            <div class="mod-toolbar mcard-toolbar-wrap" style="flex-wrap:wrap; gap:0.6rem;">
                <div class="mod-filters mcard-filters-wrap" style="display:flex; gap:0.6rem; flex-wrap:wrap; align-items:center; flex:1 1 auto;">
                    <div class="mcard-search-row">
                        <input type="search"
                               wire:model.live.debounce.300ms="search"
                               placeholder="Search Room, Location, Area, Finding No, Description..."
                               class="cbm-input-control mod-search-input"
                               style="min-width: 260px;">
                        <x-mobile.filter-trigger :count="$findingsFilterCount" />
                    </div>

                    <x-mobile.filter-sheet title="Filter Room Findings" :count="$findingsFilterCount" reset-action="resetFilters" :has-reset="$findingsHasAnyFilter" apply-label="Apply Filter" close-label="Close filter">
                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Station</span>
                            <select wire:model.live="stationFilter" class="cbm-select-control">
                                <option value="">All Stations</option>
                                @foreach($stationOptions as $staOpt)
                                    <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Inspector / Name</span>
                            <select wire:model.live="inspectorFilter" class="cbm-select-control">
                                <option value="">All Names</option>
                                @foreach($inspectorOptions as $inspOpt)
                                    <option value="{{ $inspOpt }}">{{ $inspOpt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Division</span>
                            <select wire:model.live="divisionFilter" class="cbm-select-control">
                                <option value="">All Divisions</option>
                                @foreach(\App\Models\SelfAuditPlan::DIVISIONS as $divOpt)
                                    <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Status</span>
                            <select wire:model.live="statusFilter" class="cbm-select-control">
                                <option value="">All Statuses</option>
                                <option value="Open">Status: Open</option>
                                <option value="Closed">Status: Closed</option>
                            </select>
                        </div>
                    </x-mobile.filter-sheet>
                </div>

                <div class="mcard-meta-row" style="font-size:0.8rem; color:var(--cbm-text-muted);">
                    Facility &amp; Workshop Clearance Log
                </div>
            </div>

            {{-- Desktop Table --}}
            <div class="mod-table-wrap mcard-desktop-table">
                <table class="mod-table capacity-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">NO</th>
                            <th>NO_REC</th>
                            <th>FINDING_NO</th>
                            <th>DATE</th>
                            <th>ROOM</th>
                            <th>LOCATION</th>
                            <th>STATION</th>
                            <th>AREA</th>
                            <th>FINDING_DESCRIPTION</th>
                            <th>SEVERITY</th>
                            <th>STATUS</th>
                            <th>CLEARED DATE</th>
                            <th style="text-align:center;">OPEN &amp; CLOSED PHOTO</th>
                            <th style="text-align:center;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($roomFindingsList as $index => $def)
                            @php $sa = $def->selfAudit; @endphp
                            <tr wire:key="room-defect-log-{{ $def->id }}">
                                <td>{{ $roomFindingsList->firstItem() + $index }}</td>
                                <td>{{ $sa?->no_rec ?? '-' }}</td>
                                <td style="font-weight: 800; color: var(--cbm-text); white-space:nowrap;">{{ $def->no_finding }}</td>
                                <td style="white-space:nowrap;">{{ $sa?->plan_date?->format('d M Y') ?? '-' }}</td>
                                <td style="font-weight:800; color:var(--cbm-blue);">{{ $sa?->room_name ?? '-' }}</td>
                                <td>{{ $sa?->room_location ?: '-' }}</td>
                                <td>{{ $sa?->station ?? '-' }}</td>
                                <td style="white-space:nowrap;">{{ $def->checkpoint_title ?: 'General Room Area' }}</td>
                                <td style="max-width: 280px; min-width: 220px; white-space:normal; font-size: 0.82rem; text-align:left;">
                                    {{ $def->defect_description }}
                                    @if($def->corrective_action)
                                        <div style="font-size:0.72rem; color:var(--cbm-text-muted);">Action: {{ $def->corrective_action }}</div>
                                    @endif
                                    @if($def->closing_remarks)
                                        <div style="font-size:0.72rem; color:#10b981;">Closing: {{ $def->closing_remarks }}</div>
                                    @endif
                                </td>
                                <td>{{ $def->severity ?: 'Minor' }}</td>
                                <td>
                                    @if($def->is_closed)
                                    <span class="mod-badge-closed"><span class="mod-badge-dot"></span>Closed</span>
                                    @else
                                    <span class="mod-badge-open"><span class="mod-badge-dot"></span>Needs Clearance</span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">{{ $def->closed_at ? $def->closed_at->format('d M Y') : '-' }}</td>
                                <td style="text-align:center;">
                                    <div style="display:inline-flex; flex-direction:column; gap:0.25rem; align-items:center;">
                                        @if($def->photo_path)
                                        <button type="button"
                                                wire:click="openDefectPhoto({{ $def->id }}, 'open')"
                                                style="background:none; border:1px solid var(--cbm-card-border); border-radius:6px; padding:0.2rem 0.45rem; cursor:pointer; color:var(--cbm-blue); display:inline-flex; align-items:center; gap:0.35rem; font-size:0.72rem; font-weight:700;">
                                            <img src="{{ route('modules.inspection.self-audit.defect-photo', $def->id, false) }}"
                                                 alt="{{ $def->no_finding }}"
                                                 loading="lazy"
                                                 style="width:26px; height:26px; object-fit:cover; border-radius:4px; display:block;">
                                            <span>View Photo</span>
                                        </button>
                                        @endif
                                        @if($def->closed_photo_path)
                                        <button type="button"
                                                wire:click="openDefectPhoto({{ $def->id }}, 'closed')"
                                                style="background:none; border:1px solid rgba(16,185,129,0.4); border-radius:6px; padding:0.2rem 0.45rem; cursor:pointer; color:#10b981; display:inline-flex; align-items:center; gap:0.35rem; font-size:0.72rem; font-weight:700;">
                                            <img src="{{ route('modules.inspection.self-audit.defect-photo', ['defect' => $def->id, 'type' => 'closed'], false) }}"
                                                 alt="{{ $def->no_finding }}"
                                                 loading="lazy"
                                                 style="width:26px; height:26px; object-fit:cover; border-radius:4px; display:block;">
                                            <span>Closed Photo</span>
                                        </button>
                                        @endif
                                        @if(! $def->photo_path || ! $def->closed_photo_path)
                                        <button type="button"
                                                wire:click="openEvidenceModal({{ $def->id }}, {{ $def->is_closed ? 'false' : 'true' }})"
                                                style="background:none; border:1px dashed var(--cbm-card-border); border-radius:6px; padding:0.18rem 0.45rem; cursor:pointer; color:var(--cbm-text-muted); font-size:0.7rem; font-weight:700;">
                                            {{ ! $def->photo_path && ! $def->closed_photo_path ? '+ Add Evidence' : ($def->closed_photo_path ? '+ Open Photo' : '+ Closed Photo') }}
                                        </button>
                                        @endif
                                    </div>
                                </td>
                                <td style="text-align:center;">
                                    <div style="display:inline-flex; gap:0.3rem; align-items:center; justify-content:center;">
                                        @if($def->is_closed)
                                            <button type="button"
                                                    wire:click="openEvidenceModal({{ $def->id }}, false)"
                                                    class="mod-btn-outline"
                                                    style="padding:0.28rem 0.55rem; font-size:0.72rem; color:#0284c7; border-color:rgba(2,132,199,0.35);">
                                                Evidence
                                            </button>
                                            <button type="button"
                                                    wire:click="toggleDefectStatus({{ $def->id }})"
                                                    class="mod-btn-outline"
                                                    style="padding:0.28rem 0.55rem; font-size:0.72rem;">
                                                Reopen
                                            </button>
                                        @else
                                            <button type="button"
                                                    wire:click="openEvidenceModal({{ $def->id }}, true)"
                                                    class="mod-btn-outline"
                                                    style="padding:0.3rem 0.65rem; font-size:0.72rem;">
                                                Mark Cleared
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" style="padding: 2.5rem; text-align: center; color: var(--cbm-text-muted);">
                                    No room findings recorded.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="mcard-mobile-list">
                @forelse($roomFindingsList as $def)
                    @php $sa = $def->selfAudit; @endphp
                    <x-mobile.card :tone="$def->is_closed ? 'ok' : 'danger'" wire:key="room-defect-mcard-{{ $def->id }}">
                        <x-slot:eyebrow>
                            <span>{{ $def->no_finding }}</span>
                            <span>&bull;</span>
                            <span>Room</span>
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $sa?->room_name ?? 'Room' }}</x-slot:title>
                        <x-slot:subtitle>{{ $sa?->plan_date?->format('d M Y') ?? '-' }} &bull; {{ $sa?->station ?? '-' }}@if($sa?->room_location) &bull; {{ $sa->room_location }}@endif</x-slot:subtitle>
                        <x-slot:badge>
                            <span style="font-size:0.7rem; font-weight:800; padding:0.18rem 0.55rem; border-radius:999px; background:{{ $def->is_closed ? 'var(--cbm-status-success-bg)' : 'var(--cbm-status-danger-bg)' }}; color:{{ $def->is_closed ? 'var(--cbm-status-success-text)' : 'var(--cbm-status-danger-text)' }};">
                                {{ $def->is_closed ? 'Cleared' : 'Needs Clearance' }}
                            </span>
                        </x-slot:badge>

                        <div style="font-size:0.82rem; font-weight:600; color:var(--cbm-text); line-height:1.4; margin-bottom:0.5rem;">
                            {{ $def->defect_description }}
                        </div>

                        @if($def->photo_path)
                        <div style="margin-bottom:0.45rem;">
                            <button type="button"
                                    wire:click="openDefectPhoto({{ $def->id }}, 'open')"
                                    style="display:inline-flex; align-items:center; gap:0.6rem; width:100%; padding:0.4rem 0.6rem; border-radius:8px; border:1px solid var(--cbm-card-border); background:var(--cbm-bg-subtle); color:var(--cbm-blue); font-size:0.76rem; font-weight:700; cursor:pointer; text-align:left;">
                                <img src="{{ route('modules.inspection.self-audit.defect-photo', $def->id, false) }}"
                                     alt="{{ $def->no_finding }}"
                                     loading="lazy"
                                     style="width:48px; height:48px; object-fit:cover; border-radius:6px; flex-shrink:0;">
                                <span style="flex:1 1 auto;">Open Evidence Photo</span>
                                <span>View Photo</span>
                            </button>
                        </div>
                        @endif

                        @if($def->closed_photo_path)
                        <div style="margin-bottom:0.55rem;">
                            <button type="button"
                                    wire:click="openDefectPhoto({{ $def->id }}, 'closed')"
                                    style="display:inline-flex; align-items:center; gap:0.6rem; width:100%; padding:0.4rem 0.6rem; border-radius:8px; border:1px solid rgba(16,185,129,0.4); background:rgba(16,185,129,0.08); color:#10b981; font-size:0.76rem; font-weight:700; cursor:pointer; text-align:left;">
                                <img src="{{ route('modules.inspection.self-audit.defect-photo', ['defect' => $def->id, 'type' => 'closed'], false) }}"
                                     alt="{{ $def->no_finding }}"
                                     loading="lazy"
                                     style="width:48px; height:48px; object-fit:cover; border-radius:6px; flex-shrink:0;">
                                <span style="flex:1 1 auto;">Closed Evidence Photo</span>
                                <span>Closed Photo</span>
                            </button>
                        </div>
                        @endif

                        <div class="mcard-details">
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">Area</div>
                                <div class="mcard-kv-value">{{ $def->checkpoint_title ?: 'General Room Area' }}</div>
                            </div>
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">Severity</div>
                                <div class="mcard-kv-value">{{ $def->severity ?: 'Minor' }}</div>
                            </div>
                            @if($def->corrective_action)
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">Action</div>
                                <div class="mcard-kv-value">{{ $def->corrective_action }}</div>
                            </div>
                            @endif
                            @if($def->closing_remarks)
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">Closing Note</div>
                                <div class="mcard-kv-value">{{ $def->closing_remarks }}</div>
                            </div>
                            @endif
                        </div>

                        <x-slot:actions>
                            @if($def->is_closed)
                            <button type="button" wire:click="openEvidenceModal({{ $def->id }}, false)" class="mod-btn-outline" style="padding:0.4rem 0.75rem; font-size:0.76rem; color:#0284c7; border-color:rgba(2,132,199,0.4);">
                                Evidence
                            </button>
                            <button type="button" wire:click="toggleDefectStatus({{ $def->id }})" class="mod-btn-outline" style="flex:1 1 auto; justify-content:center; padding:0.4rem 0.75rem; font-size:0.76rem;">
                                Reopen
                            </button>
                            @else
                            <button type="button" wire:click="openEvidenceModal({{ $def->id }}, true)" class="mod-btn-outline" style="flex:1 1 auto; justify-content:center; padding:0.4rem 0.75rem; font-size:0.76rem;">
                                Mark Cleared
                            </button>
                            @endif
                        </x-slot:actions>
                    </x-mobile.card>
                @empty
                    <div style="padding:2.5rem 1rem; text-align:center; color:var(--cbm-text-muted); grid-column:1 / -1;">
                        No room findings recorded.
                    </div>
                @endforelse
            </div>

            @if($roomFindingsList->hasPages())
            <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--cbm-divider);">
                {{ $roomFindingsList->links() }}
            </div>
            @endif
        </div>
        @endif

        {{-- ════════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 3: SELF AUDIT PLAN                                                --}}
        {{-- ════════════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'plan')
        <div>
            <div style="padding:0.85rem 1.15rem; background:var(--cbm-bg-subtle); border-bottom:1px solid var(--cbm-divider); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
                <div style="font-size:0.8rem; color:var(--cbm-text); line-height:1.45;">
                    <strong style="color:var(--cbm-blue);">Anti-Double Check &bull; {{ $doubleCheckWindowDays }}-Day Window:</strong>
                    Automatically checks active schedules and Self Audit history across <strong>PI, CBM, PAINTING, and AIEC</strong> to prevent duplicate aircraft checks. Saving an audit automatically marks matching plans as <strong>Done</strong>.
                </div>
                <button type="button" wire:click="openPlanModal" class="mod-btn-primary" style="display:inline-flex; align-items:center; gap:0.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/></svg>
                    Add Registration Plan
                </button>
            </div>

            <div class="mod-toolbar mcard-toolbar-wrap" style="flex-wrap:wrap; gap:0.6rem;">
                <div class="mod-filters mcard-filters-wrap" style="display:flex; gap:0.6rem; flex-wrap:wrap; align-items:center; flex:1 1 auto;">
                    <div class="mcard-search-row">
                        <input type="search"
                               wire:model.live.debounce.300ms="planSearch"
                               placeholder="Search Registration, Station, Inspector..."
                               class="cbm-input-control mod-search-input"
                               style="min-width:230px;">
                        <x-mobile.filter-trigger :count="$planFilterCount" />
                    </div>

                    <x-mobile.filter-sheet title="Filter Self Audit Plan" :count="$planFilterCount" reset-action="resetPlanFilters" :has-reset="$planHasAnyFilter" apply-label="Apply Filter" close-label="Close filter">
                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Division</span>
                            <select wire:model.live="planDivisionFilter" class="cbm-select-control">
                                <option value="">All Divisions</option>
                                @foreach(\App\Models\SelfAuditPlan::DIVISIONS as $divOpt)
                                    <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Station</span>
                            <select wire:model.live="planStationFilter" class="cbm-select-control">
                                <option value="">All Stations</option>
                                @foreach($stationOptions as $staOpt)
                                    <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Status</span>
                            <select wire:model.live="planStatusFilter" class="cbm-select-control">
                                <option value="">All Statuses</option>
                                <option value="Planned">Planned &bull; {{ $planStats['planned'] }}</option>
                                <option value="Done">Done &bull; {{ $planStats['done'] }}</option>
                                <option value="Cancelled">Cancelled &bull; {{ $planStats['cancelled'] }}</option>
                            </select>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">From Date</span>
                            <input type="date" wire:model.live="planDateFrom" class="cbm-input-control" title="From Date">
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">To Date</span>
                            <input type="date" wire:model.live="planDateTo" class="cbm-input-control" title="To Date">
                        </div>
                    </x-mobile.filter-sheet>

                    @if($planHasAnyFilter)
                        <button type="button" wire:click="resetPlanFilters" class="mod-action-btn mcard-desktop-reset" style="font-size:0.78rem;">Reset</button>
                    @endif
                </div>
                <div class="mcard-meta-row" style="font-size:0.8rem; color:var(--cbm-text-muted);">
                    <strong>{{ $plans->total() }}</strong> scheduled plans
                </div>
            </div>

            <div class="mod-table-wrap mcard-desktop-table">
                <table class="mod-table capacity-table">
                    <thead>
                        <tr>
                            <th style="width:50px;">NO</th>
                            <th>PLAN DATE</th>
                            <th>DIVISION</th>
                            <th>AC REG</th>
                            <th>AOC</th>
                            <th>STATION</th>
                            <th>ASSIGNED INSPECTOR</th>
                            <th>STATUS</th>
                            <th>AUDIT RESULT</th>
                            <th>NOTES</th>
                            <th style="text-align:right;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($plans as $idx => $plan)
                            @php
                                $pDiv = strtoupper((string) $plan->division);
                            @endphp
                            <tr wire:key="plan-row-{{ $plan->id }}">
                                <td>{{ $plans->firstItem() + $idx }}</td>
                                <td style="white-space:nowrap; font-weight:700;">{{ $plan->plan_date ? $plan->plan_date->format('d M Y') : '-' }}</td>
                                <td>
                                    <span class="mod-badge-neutral">{{ $pDiv }}</span>
                                </td>
                                <td>
                                    <span style="font-weight:800; color:#38bdf8; background:rgba(56,189,248,0.12); padding:0.18rem 0.5rem; border-radius:4px; font-size:0.78rem;">
                                        {{ $plan->aircraft_registration }}
                                    </span>
                                </td>
                                <td style="font-weight:700;">{{ $plan->operator ?: '-' }}</td>
                                <td style="font-weight:800;">{{ $plan->station }}</td>
                                <td>{{ $plan->assigned_inspector ?: '-' }}</td>
                                <td>
                                    @if($plan->status === 'Done')
                                        <span class="mod-badge-closed"><span class="mod-badge-dot"></span>Done</span>
                                    @elseif($plan->status === 'Cancelled')
                                        <span class="mod-badge-inactive">Cancelled</span>
                                    @else
                                        <span class="mod-badge-progress"><span class="mod-badge-dot"></span>Planned</span>
                                    @endif
                                </td>
                                <td>
                                    @if($plan->selfAudit)
                                        <button type="button" wire:click="openDetail({{ $plan->selfAudit->id }})" class="mod-action-btn" style="font-size:0.72rem; padding:0.2rem 0.5rem;">
                                            {{ $plan->selfAudit->no_rec }} &bull; {{ number_format($plan->selfAudit->score, 0) }}%
                                        </button>
                                    @else
                                        <span style="color:var(--cbm-text-muted); font-size:0.75rem;">Not audited yet</span>
                                    @endif
                                </td>
                                <td style="max-width:220px; white-space:normal; font-size:0.78rem; color:var(--cbm-text-muted);">{{ $plan->notes ?: '-' }}</td>
                                <td style="text-align:right; white-space:nowrap;">
                                    <div style="display:inline-flex; gap:0.35rem; align-items:center;">
                                        @if($plan->status === 'Planned')
                                            <button type="button" wire:click="startAuditFromPlan({{ $plan->id }})" class="mod-action-btn" style="background:rgba(16,185,129,0.14); color:#10b981; border-color:rgba(16,185,129,0.4); font-size:0.74rem;">
                                                Start Audit
                                            </button>
                                            <button type="button" wire:click="markPlanStatus({{ $plan->id }}, 'Cancelled')" class="mod-action-btn" style="font-size:0.74rem; color:#f59e0b; border-color:rgba(245,158,11,0.35);">
                                                Cancel
                                            </button>
                                        @elseif($plan->status === 'Cancelled')
                                            <button type="button" wire:click="markPlanStatus({{ $plan->id }}, 'Planned')" class="mod-action-btn" style="font-size:0.74rem;">
                                                Re-Plan
                                            </button>
                                        @endif
                                        <button type="button" wire:click="deletePlan({{ $plan->id }})" wire:confirm="Delete plan for {{ $plan->aircraft_registration }}?" class="mod-action-btn" style="font-size:0.74rem; color:#ef4444; border-color:rgba(239,68,68,0.35);">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" style="padding:3rem; text-align:center; color:var(--cbm-text-muted);">
                                    <div style="font-weight:700; margin-bottom:0.4rem;">No Self Audit registration plans found.</div>
                                    <div style="font-size:0.8rem; margin-bottom:1rem;">Add aircraft registrations for PI or other divisions to prevent duplicate inspections.</div>
                                    <button type="button" wire:click="openPlanModal" class="mod-btn-primary" style="font-size:0.8rem; padding:0.4rem 1rem;">
                                        + Add Registration Plan
                                    </button>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mcard-mobile-list">
                @forelse($plans as $plan)
                    <x-mobile.card :tone="$plan->status === 'Done' ? 'ok' : ($plan->status === 'Cancelled' ? null : 'info')" wire:key="plan-mcard-{{ $plan->id }}">
                        <x-slot:eyebrow>
                            <span>{{ strtoupper((string) $plan->division) }}</span>
                            <span>&bull;</span>
                            <span>{{ $plan->plan_date ? $plan->plan_date->format('d M Y') : '-' }}</span>
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $plan->aircraft_registration }}</x-slot:title>
                        <x-slot:subtitle>{{ $plan->station }}@if($plan->operator) &bull; {{ $plan->operator }}@endif @if($plan->assigned_inspector) &bull; {{ $plan->assigned_inspector }}@endif</x-slot:subtitle>
                        <x-slot:badge>
                            <span style="font-size:0.7rem; font-weight:800; padding:0.18rem 0.55rem; border-radius:999px; background:{{ $plan->status === 'Done' ? 'var(--cbm-status-success-bg)' : ($plan->status === 'Cancelled' ? 'var(--cbm-status-neutral-bg)' : 'var(--cbm-status-info-bg)') }}; color:{{ $plan->status === 'Done' ? 'var(--cbm-status-success-text)' : ($plan->status === 'Cancelled' ? 'var(--cbm-status-neutral-text)' : 'var(--cbm-status-info-text)') }};">
                                {{ $plan->status }}
                            </span>
                        </x-slot:badge>

                        @if($plan->notes || $plan->selfAudit)
                        <div class="mcard-details">
                            @if($plan->selfAudit)
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">Audit Record</div>
                                <div class="mcard-kv-value">#{{ $plan->selfAudit->no_rec }} &bull; {{ number_format($plan->selfAudit->score, 0) }}%</div>
                            </div>
                            @endif
                            @if($plan->notes)
                            <div class="mcard-kv">
                                <div class="mcard-kv-label">Notes</div>
                                <div class="mcard-kv-value">{{ $plan->notes }}</div>
                            </div>
                            @endif
                        </div>
                        @endif

                        <x-slot:actions>
                            @if($plan->status === 'Planned')
                                <button type="button" wire:click="startAuditFromPlan({{ $plan->id }})" class="mod-btn-outline" style="flex:1 1 auto; justify-content:center; padding:0.4rem 0.7rem; font-size:0.76rem; color:#10b981; border-color:rgba(16,185,129,0.4);">
                                    Start Audit
                                </button>
                                <button type="button" wire:click="markPlanStatus({{ $plan->id }}, 'Cancelled')" class="mod-btn-outline" style="padding:0.4rem 0.7rem; font-size:0.76rem; color:#f59e0b; border-color:rgba(245,158,11,0.35);">
                                    Cancel
                                </button>
                            @elseif($plan->status === 'Cancelled')
                                <button type="button" wire:click="markPlanStatus({{ $plan->id }}, 'Planned')" class="mod-btn-outline" style="flex:1 1 auto; justify-content:center; padding:0.4rem 0.7rem; font-size:0.76rem;">
                                    Re-Plan
                                </button>
                            @elseif($plan->selfAudit)
                                <button type="button" wire:click="openDetail({{ $plan->selfAudit->id }})" class="mod-btn-outline" style="flex:1 1 auto; justify-content:center; padding:0.4rem 0.7rem; font-size:0.76rem;">
                                    View Audit
                                </button>
                            @endif
                            <button type="button" wire:click="deletePlan({{ $plan->id }})" wire:confirm="Delete plan for {{ $plan->aircraft_registration }}?" class="mod-btn-outline" style="padding:0.4rem 0.7rem; font-size:0.76rem; color:#ef4444; border-color:rgba(239,68,68,0.35);">
                                Delete
                            </button>
                        </x-slot:actions>
                    </x-mobile.card>
                @empty
                    <div style="padding:2.5rem 1rem; text-align:center; color:var(--cbm-text-muted); grid-column:1 / -1;">
                        <div style="font-weight:700; margin-bottom:0.75rem;">No Self Audit registration plans found.</div>
                        <button type="button" wire:click="openPlanModal" class="mod-btn-primary" style="background:#7c3aed; border-color:#6d28d9; font-size:0.8rem; padding:0.45rem 1rem;">
                            + Add Registration Plan
                        </button>
                    </div>
                @endforelse
            </div>

            @if($plans->hasPages())
                <div style="padding:1rem 1.25rem; border-top:1px solid var(--cbm-divider);">
                    {{ $plans->links() }}
                </div>
            @endif
        </div>
        @endif

        {{-- ════════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 4: CLUSTER DE SUMMARY MATRIX                                      --}}
        {{-- ════════════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'summary')
        @php
            $summaryAocs = $summaryMatrix['aocs'] ?? ['JT', 'ID', 'IU', 'IW', 'OD', 'SL'];
            $summaryRows = $summaryMatrix['rows'] ?? [];
            $summaryColTotals = $summaryMatrix['col_totals'] ?? [];
            $summaryGrandTotal = (int) ($summaryMatrix['grand_total'] ?? 0);
            $summarySourceCounts = $summaryMatrix['source_counts'] ?? ['self_audit' => 0, 'pi' => 0, 'total' => 0];
            $drillItems = collect($summaryMatrix['items'] ?? [])
                ->filter(function ($item) use ($drillPart, $drillAoc) {
                    if ($drillPart === '') {
                        return false;
                    }
                    if ($drillPart !== '__ALL__' && ($item['part'] ?? '') !== $drillPart) {
                        return false;
                    }
                    if ($drillAoc !== '' && ($item['aoc'] ?? '') !== $drillAoc) {
                        return false;
                    }
                    return true;
                })
                ->values();
            $monthNames = [
                1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
            ];
            $currentYearInt = (int) now()->year;
            $yearOptions = range($currentYearInt + 1, $currentYearInt - 4);
        @endphp

        <div class="cbm-fade-in" style="display:flex; flex-direction:column; gap:1rem; padding:1rem;">
            <div style="background:var(--cbm-surface, #ffffff); border:1px solid var(--cbm-border, #e2e8f0); border-radius:12px; padding:1rem 1.15rem;">
                <div class="sa-summary-filters">
                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Data Source</label>
                        <select wire:model.live="summarySource" class="cbm-select-control" style="width:100%;">
                            <option value="all">All Sources</option>
                            <option value="self_audit">Self Audit Form</option>
                            <option value="pi">ICT PI Import</option>
                        </select>
                    </div>

                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Month</label>
                        <select wire:model.live="summaryMonth" class="cbm-select-control" style="width:100%;">
                            @foreach($monthNames as $mNum => $mLabel)
                                <option value="{{ $mNum }}">{{ $mLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Year</label>
                        <select wire:model.live="summaryYear" class="cbm-select-control" style="width:100%;">
                            @foreach($yearOptions as $yOpt)
                                <option value="{{ $yOpt }}">{{ $yOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Week</label>
                        <select wire:model.live="summaryWeek" class="cbm-select-control" style="width:100%;">
                            <option value="0">All Weeks</option>
                            <option value="1">Week 1 &bull; Days 1-7</option>
                            <option value="2">Week 2 &bull; Days 8-14</option>
                            <option value="3">Week 3 &bull; Days 15-21</option>
                            <option value="4">Week 4 &bull; Days 22-28</option>
                            <option value="5">Week 5 &bull; Days 29-31</option>
                        </select>
                    </div>

                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Station</label>
                        <select wire:model.live="summaryStation" class="cbm-select-control" style="width:100%;">
                            <option value="">All Stations</option>
                            @foreach($stationOptions as $stOpt)
                                <option value="{{ $stOpt }}">{{ $stOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Row Order</label>
                        <select wire:model.live="summarySort" class="cbm-select-control" style="width:100%;">
                            <option value="total_desc">Highest Total</option>
                            <option value="standard">Standard 24 Parts</option>
                        </select>
                    </div>
                </div>

                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.65rem; margin-top:0.85rem; padding-top:0.75rem; border-top:1px dashed var(--cbm-border, #e2e8f0); font-size:0.76rem;">
                    <div style="color:var(--cbm-text-muted);">
                        Period: <strong style="color:var(--cbm-text);">{{ $summaryMatrix['date_from'] ?? '-' }}</strong> to <strong style="color:var(--cbm-text);">{{ $summaryMatrix['date_to'] ?? '-' }}</strong>
                        @if(($summaryMatrix['station'] ?? '') !== '')
                            &bull; Station: <strong style="color:var(--cbm-text);">{{ $summaryMatrix['station'] }}</strong>
                        @endif
                    </div>

                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:0.5rem;">
                        <span style="display:inline-flex; align-items:center; gap:0.35rem; background:rgba(37,99,235,0.12); color:#2563eb; border:1px solid rgba(37,99,235,0.28); padding:0.2rem 0.6rem; border-radius:999px; font-weight:700;">
                            Self Audit Form: {{ number_format((int) ($summarySourceCounts['self_audit'] ?? 0)) }}
                        </span>
                        <span style="display:inline-flex; align-items:center; gap:0.35rem; background:rgba(217,119,6,0.12); color:#d97706; border:1px solid rgba(217,119,6,0.28); padding:0.2rem 0.6rem; border-radius:999px; font-weight:700;">
                            ICT PI Import: {{ number_format((int) ($summarySourceCounts['pi'] ?? 0)) }}
                        </span>
                        <span style="display:inline-flex; align-items:center; gap:0.35rem; background:rgba(220,38,38,0.12); color:#dc2626; border:1px solid rgba(220,38,38,0.28); padding:0.2rem 0.6rem; border-radius:999px; font-weight:800;">
                            Grand Total: {{ number_format($summaryGrandTotal) }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Cluster DE Official Summary Matrix --}}
            <div style="background:#05070c; border:2px solid #1e293b; border-radius:10px; overflow:hidden; box-shadow:0 12px 28px rgba(2,6,23,0.22);">
                <div class="sa-cluster-banner">
                    <div class="sa-cluster-badge">
                        CLUSTER DE
                    </div>
                    <div style="flex:1 1 280px; background:linear-gradient(90deg, #545b68 0%, #3d434f 100%); color:#ffffff; padding:0.55rem 1rem; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center;">
                        <div style="font-size:0.9rem; font-weight:800; letter-spacing:0.04em; text-transform:uppercase;">
                            SUMMARY FINDING SELF AUDIT CABIN MAINTENANCE
                        </div>
                        <div style="font-size:0.82rem; font-weight:700; letter-spacing:0.05em; color:#f1f5f9; margin-top:0.1rem; text-transform:uppercase;">
                            {{ $summaryMatrix['period_label'] ?? '' }}
                            @if(($summaryMatrix['station'] ?? '') !== '')
                                &mdash; {{ $summaryMatrix['station'] }}
                            @endif
                        </div>
                    </div>
                </div>

                <div style="overflow-x:auto; padding:0.55rem;">
                    <table class="sa-matrix-sticky" style="width:100%; border-collapse:collapse; font-size:0.78rem; color:#f8fafc; min-width:680px;">
                        <thead>
                            <tr>
                                <th rowspan="2" style="background:#4b5d73; color:#ffffff; border:1px solid #cbd5e1; padding:0.48rem 0.75rem; text-align:center; font-weight:800; letter-spacing:0.03em; min-width:220px;">
                                    DESCRIPTION PART
                                </th>
                                <th colspan="{{ count($summaryAocs) }}" style="background:#4b5d73; color:#ffffff; border:1px solid #cbd5e1; padding:0.35rem 0.5rem; text-align:center; font-weight:800; letter-spacing:0.04em;">
                                    AOC
                                </th>
                                <th rowspan="2" style="background:#4b5d73; color:#ffffff; border:1px solid #cbd5e1; padding:0.48rem 0.75rem; text-align:center; font-weight:800; letter-spacing:0.03em; width:110px;">
                                    GRAND TOTAL
                                </th>
                            </tr>
                            <tr>
                                @foreach($summaryAocs as $aocHeader)
                                    <th style="background:#4b5d73; color:#ffffff; border:1px solid #cbd5e1; padding:0.34rem 0.5rem; text-align:center; font-weight:800; width:70px;">
                                        {{ $aocHeader }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($summaryRows as $row)
                                @php
                                    $rowPart = $row['part'] ?? '';
                                    $rowCounts = $row['counts'] ?? [];
                                    $rowTotal = (int) ($row['total'] ?? 0);
                                    $isRowSelected = $drillPart === $rowPart;
                                    $rowBg = $isRowSelected ? '#172554' : ($loop->odd ? '#05070c' : '#0b101b');
                                @endphp
                                <tr style="background: {{ $rowBg }};">
                                    <td style="border:1px solid #94a3b8; padding:0.34rem 0.65rem; font-weight:700; color:#f8fafc; text-align:left; white-space:nowrap; background: {{ $rowBg }};">
                                        {{ $rowPart }}
                                    </td>
                                    @foreach($summaryAocs as $aocCode)
                                        @php
                                            $cellVal = (int) ($rowCounts[$aocCode] ?? 0);
                                            $isCellSelected = $isRowSelected && $drillAoc === $aocCode;
                                        @endphp
                                        <td style="border:1px solid #94a3b8; padding:0; text-align:center;">
                                            @if($cellVal > 0)
                                                <button type="button"
                                                        wire:click="selectMatrixCell('{{ e(addslashes($rowPart)) }}', '{{ e(addslashes($aocCode)) }}')"
                                                        title="Click to inspect {{ $cellVal }} findings for {{ $rowPart }} {{ $aocCode }}"
                                                        style="width:100%; height:100%; display:block; padding:0.34rem 0.4rem; background: {{ $isCellSelected ? '#dc2626' : 'rgba(59,130,246,0.14)' }}; color:#ffffff; font-weight:800; border:none; cursor:pointer; font-variant-numeric:tabular-nums;">
                                                    {{ number_format($cellVal) }}
                                                </button>
                                            @else
                                                <span style="display:block; padding:0.34rem 0.4rem; color:#64748b; font-variant-numeric:tabular-nums;">0</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td style="border:1px solid #94a3b8; padding:0; text-align:center;">
                                        @if($rowTotal > 0)
                                            <button type="button"
                                                    wire:click="selectMatrixCell('{{ e(addslashes($rowPart)) }}', '')"
                                                    title="Click to inspect all {{ $rowTotal }} findings for {{ $rowPart }}"
                                                    style="width:100%; height:100%; display:block; padding:0.34rem 0.4rem; background: {{ ($isRowSelected && $drillAoc === '') ? '#dc2626' : 'rgba(245,158,11,0.16)' }}; color:#fef08a; font-weight:900; border:none; cursor:pointer; font-variant-numeric:tabular-nums;">
                                                {{ number_format($rowTotal) }}
                                            </button>
                                        @else
                                            <span style="display:block; padding:0.34rem 0.4rem; color:#64748b; font-weight:700; font-variant-numeric:tabular-nums;">0</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="background:#4b5d73; color:#ffffff; font-weight:900;">
                                <td style="border:1px solid #cbd5e1; padding:0.44rem 0.75rem; text-align:center; letter-spacing:0.04em; background:#4b5d73;">
                                    GRAND TOTAL
                                </td>
                                @foreach($summaryAocs as $aocCode)
                                    @php $colVal = (int) ($summaryColTotals[$aocCode] ?? 0); @endphp
                                    <td style="border:1px solid #cbd5e1; padding:0; text-align:center;">
                                        @if($colVal > 0)
                                            <button type="button"
                                                    wire:click="selectMatrixCell('__ALL__', '{{ e(addslashes($aocCode)) }}')"
                                                    title="Click to inspect {{ $colVal }} findings for AOC {{ $aocCode }}"
                                                    style="width:100%; display:block; padding:0.44rem 0.4rem; background: {{ ($drillPart === '__ALL__' && $drillAoc === $aocCode) ? '#dc2626' : 'transparent' }}; color:#ffffff; font-weight:900; border:none; cursor:pointer; font-variant-numeric:tabular-nums;">
                                                {{ number_format($colVal) }}
                                            </button>
                                        @else
                                            <span style="display:block; padding:0.44rem 0.4rem; font-variant-numeric:tabular-nums;">0</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td style="border:1px solid #cbd5e1; padding:0; text-align:center;">
                                    @if($summaryGrandTotal > 0)
                                        <button type="button"
                                                wire:click="selectMatrixCell('__ALL__', '')"
                                                title="Click to inspect all {{ $summaryGrandTotal }} findings"
                                                style="width:100%; display:block; padding:0.44rem 0.4rem; background: {{ ($drillPart === '__ALL__' && $drillAoc === '') ? '#dc2626' : 'transparent' }}; color:#fef08a; font-weight:900; border:none; cursor:pointer; font-variant-numeric:tabular-nums;">
                                            {{ number_format($summaryGrandTotal) }}
                                        </button>
                                    @else
                                        <span style="display:block; padding:0.44rem 0.4rem; font-variant-numeric:tabular-nums;">0</span>
                                    @endif
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div style="padding:0.45rem 0.85rem 0.65rem; font-size:0.72rem; color:#94a3b8; display:flex; flex-wrap:wrap; justify-content:space-between; gap:0.5rem;">
                    <span>Click any count cell or GRAND TOTAL to inspect its source findings.</span>
                    <span>Active source: <strong style="color:#e2e8f0;">{{ strtoupper($summaryMatrix['source'] ?? 'all') }}</strong></span>
                </div>
            </div>

            {{-- Interactive Drill-Down Panel --}}
            @if($drillPart !== '')
            <div style="background:var(--cbm-surface, #ffffff); border:1px solid var(--cbm-border, #e2e8f0); border-radius:12px; overflow:hidden;">
                <div style="padding:0.85rem 1.15rem; background:rgba(15,23,42,0.04); border-bottom:1px solid var(--cbm-border, #e2e8f0); display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.75rem;">
                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:0.5rem;">
                        <span style="font-size:0.88rem; font-weight:800; color:var(--cbm-text);">
                            Finding Details: {{ $drillPart === '__ALL__' ? 'ALL PART CATEGORIES' : $drillPart }}
                        </span>
                        @if($drillAoc !== '')
                            <span style="background:#1e40af; color:#ffffff; font-size:0.72rem; font-weight:800; padding:0.15rem 0.55rem; border-radius:999px;">
                                AOC: {{ $drillAoc }}
                            </span>
                        @endif
                        <span style="background:#dc2626; color:#ffffff; font-size:0.72rem; font-weight:800; padding:0.15rem 0.55rem; border-radius:999px;">
                            {{ number_format($drillItems->count()) }} Findings
                        </span>
                    </div>

                    <button type="button"
                            wire:click="clearMatrixDrill"
                            style="background:transparent; border:1px solid var(--cbm-border, #cbd5e1); color:var(--cbm-text); font-size:0.76rem; font-weight:700; padding:0.35rem 0.75rem; border-radius:8px; cursor:pointer;">
                        Close
                    </button>
                </div>

                @if($drillItems->isEmpty())
                    <div style="padding:1.5rem; text-align:center; color:var(--cbm-text-muted); font-size:0.82rem;">
                        No findings match the selected filter.
                    </div>
                @else
                    <div class="mcard-desktop-table" style="overflow-x:auto;">
                        <table style="width:100%; border-collapse:collapse; font-size:0.78rem;">
                            <thead>
                                <tr style="background:rgba(100,116,139,0.08); text-align:left; color:var(--cbm-text-muted); border-bottom:1px solid var(--cbm-border, #e2e8f0);">
                                    <th style="padding:0.55rem 0.75rem; white-space:nowrap;">Source</th>
                                    <th style="padding:0.55rem 0.75rem; white-space:nowrap;">Date</th>
                                    <th style="padding:0.55rem 0.75rem; white-space:nowrap;">Finding / Doc No.</th>
                                    <th style="padding:0.55rem 0.75rem; white-space:nowrap;">AOC / Reg</th>
                                    <th style="padding:0.55rem 0.75rem; white-space:nowrap;">Station</th>
                                    <th style="padding:0.55rem 0.75rem; white-space:nowrap;">Part Category</th>
                                    <th style="padding:0.55rem 0.75rem;">Finding Description</th>
                                    <th style="padding:0.55rem 0.75rem; white-space:nowrap;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($drillItems as $dItem)
                                    <tr style="border-bottom:1px solid var(--cbm-border, #e2e8f0);">
                                        <td style="padding:0.55rem 0.75rem; white-space:nowrap;">
                                            <span style="display:inline-block; padding:0.15rem 0.5rem; border-radius:999px; font-size:0.7rem; font-weight:700; background: {{ ($dItem['source_key'] ?? '') === 'self_audit' ? 'rgba(37,99,235,0.12)' : 'rgba(217,119,6,0.12)' }}; color: {{ ($dItem['source_key'] ?? '') === 'self_audit' ? '#2563eb' : '#d97706' }};">
                                                {{ $dItem['source_label'] ?? '-' }}
                                            </span>
                                        </td>
                                        <td style="padding:0.55rem 0.75rem; white-space:nowrap; color:var(--cbm-text);">{{ $dItem['date'] ?? '-' }}</td>
                                        <td style="padding:0.55rem 0.75rem; white-space:nowrap; color:var(--cbm-text);">
                                            <div style="font-weight:700;">{{ $dItem['no_finding'] ?? '-' }}</div>
                                            @if(!empty($dItem['no_doc']))
                                                <div style="font-size:0.7rem; color:var(--cbm-text-muted);">{{ $dItem['no_doc'] }}</div>
                                            @endif
                                        </td>
                                        <td style="padding:0.55rem 0.75rem; white-space:nowrap;">
                                            <span style="font-weight:800; color:#2563eb;">{{ $dItem['aoc'] ?? '-' }}</span>
                                            <span style="color:var(--cbm-text-muted);">/</span>
                                            <span style="font-weight:700; color:var(--cbm-text);">{{ $dItem['ac_reg'] ?? '-' }}</span>
                                        </td>
                                        <td style="padding:0.55rem 0.75rem; white-space:nowrap; color:var(--cbm-text);">{{ $dItem['station'] ?: '-' }}</td>
                                        <td style="padding:0.55rem 0.75rem; white-space:nowrap; font-weight:700; color:var(--cbm-text);">{{ $dItem['part'] ?? '-' }}</td>
                                        <td style="padding:0.55rem 0.75rem; color:var(--cbm-text); min-width:240px;">{{ $dItem['description'] ?? '-' }}</td>
                                        <td style="padding:0.55rem 0.75rem; white-space:nowrap;"><span style="font-weight:700; color:var(--cbm-text);">{{ $dItem['status'] ?: 'OPEN' }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mcard-mobile-list">
                        @foreach($drillItems as $dItem)
                            <x-mobile.card :collapsible="false" :tone="strcasecmp((string)($dItem['status'] ?? ''), 'Closed') === 0 ? 'ok' : 'danger'">
                                <x-slot:eyebrow>
                                    <span>{{ $dItem['source_label'] ?? '-' }}</span>
                                    <span>&bull;</span>
                                    <span>{{ $dItem['date'] ?? '-' }}</span>
                                </x-slot:eyebrow>
                                <x-slot:title>{{ $dItem['aoc'] ?? '-' }} / {{ $dItem['ac_reg'] ?? '-' }}</x-slot:title>
                                <x-slot:subtitle>{{ $dItem['no_finding'] ?? '-' }} &bull; {{ $dItem['station'] ?: '-' }}</x-slot:subtitle>
                                <x-slot:badge>
                                    <span style="font-size:0.68rem; font-weight:800; padding:0.15rem 0.5rem; border-radius:999px; background:rgba(220,38,38,0.14); color:#dc2626;">
                                        {{ $dItem['status'] ?: 'OPEN' }}
                                    </span>
                                </x-slot:badge>
                                <div style="font-size:0.8rem; color:var(--cbm-text); line-height:1.4;">{{ $dItem['description'] ?? '-' }}</div>
                            </x-mobile.card>
                        @endforeach
                    </div>
                @endif
            </div>
            @endif
        </div>
        @endif

        {{-- ════════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 5: AUDIT FORM (AIRCRAFT CHECKLIST OR ROOM FORM)                   --}}
        {{-- ════════════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'form')
        <div class="sa-form-pad">
            {{-- Audit Type Mode Bar --}}
            <div class="sa-mode-bar">
                <div>
                    <div style="font-size:0.72rem; font-weight:800; text-transform:uppercase; letter-spacing:0.05em; color:var(--cbm-text-muted);">
                        Audit Target Type
                    </div>
                    <div style="font-size:0.82rem; font-weight:700; color:var(--cbm-text); margin-top:0.1rem;">
                        {{ $f_audit_type === 'room' ? 'Room Audit Form' : 'Aircraft Readiness Checklist' }}
                    </div>
                </div>
                <div class="sa-mode-pills">
                    <button type="button"
                            wire:click="switchAuditType('aircraft')"
                            class="sa-mode-pill {{ $f_audit_type === 'aircraft' ? 'is-active-aircraft' : '' }}">
                        Aircraft
                    </button>
                    <button type="button"
                            wire:click="switchAuditType('room')"
                            class="sa-mode-pill {{ $f_audit_type === 'room' ? 'is-active-room' : '' }}">
                        Room
                    </button>
                </div>
            </div>

            <form wire:submit.prevent="saveAudit">
                @if($f_audit_type === 'room')
                    {{-- ════════════════════════════════════════════════════════ --}}
                    {{-- ROOM SELF AUDIT FORM (NO CHECKLIST)                      --}}
                    {{-- ════════════════════════════════════════════════════════ --}}
                    <div style="background: rgba(59,130,246,0.06); border: 1px solid rgba(59,130,246,0.25); border-radius: 0.75rem; padding: 1.15rem; margin-bottom: 1.25rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem; border-bottom:1px solid rgba(59,130,246,0.15); padding-bottom:0.75rem;">
                            <div>
                                <h2 style="font-size:1.1rem; font-weight:800; color:var(--cbm-text); margin:0;">
                                    ROOM SELF AUDIT FORM
                                </h2>
                                <div style="font-size:0.78rem; color:var(--cbm-text-muted); margin-top:0.2rem;">
                                    Record No: <strong>{{ $f_no_rec }}</strong>
                                </div>
                            </div>

                            <div style="display:inline-flex; align-items:center; gap:0.5rem; background:rgba(59,130,246,0.12); border:1px solid rgba(59,130,246,0.3); padding:0.4rem 0.85rem; border-radius:8px;">
                                <span style="font-size:0.78rem; font-weight:700; color:#60a5fa;">Room Findings:</span>
                                <span style="background:#2563eb; color:#fff; font-size:0.9rem; font-weight:900; padding:0.1rem 0.55rem; border-radius:6px;">
                                    {{ $f_room_condition === 'finding' ? count(array_filter($roomFindings, fn($r) => filled($r['defect_description'] ?? null))) : 0 }}
                                </span>
                            </div>
                        </div>

                        <div class="sa-form-grid">
                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">No. Rec</label>
                                <input type="text" wire:model="f_no_rec" data-nodoc-input class="cbm-input-control" style="width:100%;">
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Division *</label>
                                <select wire:model="f_schedule_type" class="cbm-select-control" style="width:100%;" @disabled($lockedDivision !== null)>
                                    @foreach(\App\Models\SelfAuditPlan::DIVISIONS as $divOpt)
                                        <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                                    @endforeach
                                </select>
                                @if($lockedDivision !== null)
                                    <span style="display:block; margin-top:0.2rem; font-size:0.68rem; color:var(--cbm-text-muted);">Divisi terkunci sesuai akun</span>
                                @endif
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Objectivity</label>
                                <select wire:model="f_objectivity" class="cbm-select-control" style="width:100%;">
                                    @foreach(app(\App\Services\Master\MasterSettings::class)->options('self_audit_objectivity') as $objCode => $objLabel)
                                        <option value="{{ $objCode }}">{{ $objLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Inspection Reference</label>
                                <input type="text" wire:model="f_insp_svr_no" placeholder="e.g. SVR-2026-01" class="cbm-input-control" style="width:100%;">
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Audit Date *</label>
                                <input type="date" wire:model.live="f_plan_date" class="cbm-input-control" style="width:100%;">
                                @error('f_plan_date') <span style="color:#ef4444; font-size:0.72rem;">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Period</label>
                                <input type="text" value="Auto-generated on save" disabled class="cbm-input-control" style="width:100%; color:var(--cbm-text-muted);">
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Station *</label>
                                @if($isStationLocked)
                                    <input type="text" wire:model="f_station" readonly disabled class="cbm-input-control" style="width:100%; text-transform:uppercase; opacity:0.75; cursor:not-allowed;">
                                    <span style="display:block; margin-top:0.2rem; font-size:0.68rem; color:var(--cbm-text-muted);">STA terkunci sesuai akun</span>
                                @elseif($allowedStations !== null)
                                    <select wire:model="f_station" class="cbm-select-control" style="width:100%; text-transform:uppercase;">
                                        @foreach($stationOptions as $staOpt)
                                            <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="text" list="sa-station-list" wire:model="f_station" placeholder="e.g. CGK" class="cbm-input-control" style="width:100%; text-transform:uppercase;">
                                @endif
                                @error('f_station') <span style="color:#ef4444; font-size:0.72rem;">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Room Name *</label>
                                <input type="text" list="sa-room-list" wire:model="f_room_name" placeholder="e.g. CBM Workshop, Cabin Store" class="cbm-input-control" style="width:100%;">
                                @error('f_room_name') <span style="color:#ef4444; font-size:0.72rem;">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Room Location</label>
                                <input type="text" wire:model="f_room_location" placeholder="e.g. Hangar 2 Floor 1, Terminal 3" class="cbm-input-control" style="width:100%;">
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Inspector Name *</label>
                                <input type="text" wire:model="f_inspector_name" placeholder="Inspector Name" class="cbm-input-control" style="width:100%;">
                                @error('f_inspector_name') <span style="color:#ef4444; font-size:0.72rem;">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Inspector ID</label>
                                <input type="text" wire:model="f_inspector_id" placeholder="Employee or License ID" class="cbm-input-control" style="width:100%;">
                            </div>
                        </div>

                        <datalist id="sa-room-list">
                            @foreach($roomOptions as $roomOpt)
                                <option value="{{ $roomOpt }}"></option>
                            @endforeach
                        </datalist>
                        <datalist id="sa-station-list">
                            @foreach($stationOptions as $staOpt)
                                <option value="{{ $staOpt }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    {{-- Audit Result & Room Findings Section --}}
                    <div style="background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:0.75rem; padding:1.15rem; margin-bottom:1.25rem;">
                        <div style="font-size:0.9rem; font-weight:800; color:var(--cbm-text); margin-bottom:0.75rem;">
                            AUDIT RESULT &amp; FINDINGS
                        </div>

                        <div class="sa-room-cond-grid" style="margin-bottom:1rem;">
                            <button type="button"
                                    wire:click="setRoomCondition('passed')"
                                    class="sa-room-cond-btn {{ $f_room_condition === 'passed' ? 'is-passed' : '' }}">
                                <div style="font-weight:800; font-size:0.88rem; color:{{ $f_room_condition === 'passed' ? '#10b981' : 'var(--cbm-text)' }};">
                                    Passed &bull; No Finding
                                </div>
                                <div style="font-size:0.75rem; color:var(--cbm-text-muted);">
                                    Room meets cleanliness, safety, and readiness standards.
                                </div>
                            </button>

                            <button type="button"
                                    wire:click="setRoomCondition('finding')"
                                    class="sa-room-cond-btn {{ $f_room_condition === 'finding' ? 'is-finding' : '' }}">
                                <div style="font-weight:800; font-size:0.88rem; color:{{ $f_room_condition === 'finding' ? '#ef4444' : 'var(--cbm-text)' }};">
                                    Record Findings
                                </div>
                                <div style="font-size:0.75rem; color:var(--cbm-text-muted);">
                                    Log one or more room discrepancies with severity and photo evidence.
                                </div>
                            </button>
                        </div>

                        @if($f_room_condition === 'passed')
                            <div style="padding:0.9rem 1rem; border-radius:0.65rem; background:rgba(16,185,129,0.08); border:1px dashed rgba(16,185,129,0.35); color:#10b981; font-size:0.82rem; font-weight:700;">
                                Room passed audit with zero findings. Add overall remarks below if needed, then save.
                            </div>
                        @else
                            <div style="display:flex; flex-direction:column; gap:0.85rem;">
                                @foreach($roomFindings as $rIdx => $rFinding)
                                <div wire:key="room-finding-{{ $rIdx }}" style="padding:1rem; border-radius:0.7rem; background:rgba(239,68,68,0.05); border:1px solid rgba(239,68,68,0.28);">
                                    <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.65rem;">
                                        <span style="font-size:0.78rem; font-weight:800; color:#ef4444;">Finding {{ $rIdx + 1 }}</span>
                                        @if(count($roomFindings) > 1)
                                        <button type="button"
                                                wire:click="removeRoomFinding({{ $rIdx }})"
                                                style="background:none; border:none; padding:0; font-size:0.74rem; font-weight:700; color:#ef4444; text-decoration:underline; cursor:pointer;">
                                            Remove
                                        </button>
                                        @endif
                                    </div>

                                    <div class="sa-defect-grid">
                                        <div>
                                            <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Area *</label>
                                            <select wire:model="roomFindings.{{ $rIdx }}.area" class="cbm-select-control" style="width:100%;">
                                                @foreach($roomAreas as $areaOpt)
                                                    <option value="{{ $areaOpt }}">{{ $areaOpt }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div>
                                            <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Severity *</label>
                                            <select wire:model="roomFindings.{{ $rIdx }}.severity" class="cbm-select-control" style="width:100%;">
                                                <option value="Minor">Minor</option>
                                                <option value="Major">Major</option>
                                                <option value="Critical">Critical</option>
                                            </select>
                                        </div>

                                        <div>
                                            <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Corrective Action</label>
                                            <input type="text"
                                                   wire:model="roomFindings.{{ $rIdx }}.corrective_action"
                                                   placeholder="Immediate action or recommendation"
                                                   class="cbm-input-control"
                                                   style="width:100%;">
                                        </div>

                                        <div>
                                            <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Open Evidence Photo</label>
                                            <input type="file"
                                                   wire:model="roomFindingPhotos.{{ $rIdx }}"
                                                   accept="image/*"
                                                   style="width:100%; font-size:0.75rem; color:var(--cbm-text-muted);">
                                            <div wire:loading wire:target="roomFindingPhotos.{{ $rIdx }}" style="margin-top:0.35rem; font-size:0.72rem; font-weight:700; color:#0284c7;">
                                                Uploading photo...
                                            </div>
                                            @error("roomFindingPhotos.{$rIdx}")
                                                <div style="margin-top:0.35rem; font-size:0.72rem; font-weight:700; color:#ef4444;">{{ $message }}</div>
                                            @enderror
                                            @php
                                                $roomTmpPhoto = $roomFindingPhotos[$rIdx] ?? null;
                                                $roomTmpUrl = null;
                                                if ($roomTmpPhoto) {
                                                    try {
                                                        $roomTmpUrl = method_exists($roomTmpPhoto, 'temporaryUrl') ? $roomTmpPhoto->temporaryUrl() : null;
                                                    } catch (\Throwable) {
                                                        $roomTmpUrl = null;
                                                    }
                                                }
                                            @endphp
                                            @if($roomTmpPhoto)
                                            <div style="margin-top:0.45rem; display:flex; align-items:center; gap:0.5rem;">
                                                @if($roomTmpUrl)
                                                <img src="{{ $roomTmpUrl }}" alt="Room Photo Preview" style="width:52px; height:52px; object-fit:cover; border-radius:6px; border:1px solid var(--cbm-card-border);">
                                                @endif
                                                <span style="font-size:0.72rem; font-weight:700; color:#10b981;">Photo selected and ready to save</span>
                                            </div>
                                            @endif
                                        </div>

                                        <div style="grid-column: 1 / -1;">
                                            <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Finding Description *</label>
                                            <textarea wire:model.blur="roomFindings.{{ $rIdx }}.defect_description"
                                                      rows="2"
                                                      placeholder="Describe the specific room condition or discrepancy..."
                                                      class="cbm-input-control"
                                                      style="width:100%; resize:vertical;"></textarea>
                                            @error("roomFindings.{$rIdx}.defect_description") <span style="color:#ef4444; font-size:0.72rem;">{{ $message }}</span> @enderror
                                        </div>
                                    </div>
                                </div>
                                @endforeach

                                <div style="display:flex; justify-content:flex-end;">
                                    <button type="button"
                                            wire:click="addRoomFinding"
                                            class="mod-btn-outline"
                                            style="padding:0.4rem 0.9rem; font-size:0.78rem; font-weight:700; color:#ef4444; border-color:rgba(239,68,68,0.4);">
                                        + Add Finding
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Overall Remarks --}}
                    <div style="background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:0.75rem; padding:1.15rem; margin-bottom:1.25rem;">
                        <label style="display:block; font-size:0.78rem; font-weight:800; color:var(--cbm-text); text-transform:uppercase; margin-bottom:0.4rem;">Overall Remarks</label>
                        <textarea wire:model="f_remarks"
                                  rows="3"
                                  placeholder="Optional room inspection notes or observations..."
                                  class="cbm-input-control"
                                  style="width:100%; resize:vertical;"></textarea>
                    </div>

                    <div class="sa-form-actions" style="display:flex; justify-content:flex-end; gap:0.75rem; align-items:center; flex-wrap:wrap;">
                        <button type="button" wire:click="clearForm" class="mod-btn-outline" style="padding:0.6rem 1.25rem;">
                            Reset Form
                        </button>
                        <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="roomFindingPhotos, saveAudit"
                                class="mod-btn-primary"
                                style="background:#2563eb; border-color:#1d4ed8; padding:0.6rem 1.75rem; font-weight:800; font-size:0.9rem; display:inline-flex; align-items:center; gap:0.5rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            <span wire:loading.remove wire:target="roomFindingPhotos, saveAudit">Save Room Self Audit</span>
                            <span wire:loading wire:target="roomFindingPhotos">Waiting for photo upload...</span>
                            <span wire:loading wire:target="saveAudit">Saving...</span>
                        </button>
                    </div>
                @else
                    {{-- ════════════════════════════════════════════════════════ --}}
                    {{-- AIRCRAFT SELF AUDIT CHECKLIST                            --}}
                    {{-- ════════════════════════════════════════════════════════ --}}
                    <div style="background: rgba(59,130,246,0.06); border: 1px solid rgba(59,130,246,0.25); border-radius: 0.75rem; padding: 1.15rem; margin-bottom: 1.25rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem; border-bottom:1px solid rgba(59,130,246,0.15); padding-bottom:0.75rem;">
                            <div>
                                <h2 style="font-size:1.1rem; font-weight:800; color:var(--cbm-text); margin:0;">
                                    SELF AUDIT CHECKLIST
                                </h2>
                                <div style="font-size:0.78rem; color:var(--cbm-text-muted); margin-top:0.2rem;">
                                    Record No: <strong>{{ $f_no_rec }}</strong>
                                </div>
                            </div>

                            <div style="display:inline-flex; align-items:center; gap:0.6rem; background:rgba(239,68,68,0.12); border:1px solid rgba(239,68,68,0.3); padding:0.45rem 0.9rem; border-radius:8px;">
                                <span style="font-size:0.8rem; font-weight:700; color:#ef4444;">Total Published Findings:</span>
                                <span style="background:#ef4444; color:#fff; font-size:0.95rem; font-weight:900; padding:0.1rem 0.6rem; border-radius:6px;">
                                    {{ $formSummary['total_findings'] }}
                                </span>
                            </div>
                        </div>

                        <div class="sa-form-grid">
                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">No. Rec</label>
                                <input type="text" wire:model="f_no_rec" data-nodoc-input class="cbm-input-control" style="width:100%;">
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Division *</label>
                                <select wire:model="f_schedule_type" class="cbm-select-control" style="width:100%;" @disabled($lockedDivision !== null)>
                                    @foreach(\App\Models\SelfAuditPlan::DIVISIONS as $divOpt)
                                        <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                                    @endforeach
                                    @if($f_schedule_type && ! in_array(strtoupper($f_schedule_type), \App\Models\SelfAuditPlan::DIVISIONS, true))
                                        <option value="{{ $f_schedule_type }}">{{ $f_schedule_type }}</option>
                                    @endif
                                </select>
                                @if($lockedDivision !== null)
                                    <span style="display:block; margin-top:0.2rem; font-size:0.68rem; color:var(--cbm-text-muted);">Divisi terkunci sesuai akun</span>
                                @endif
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Objectivity</label>
                                <select wire:model="f_objectivity" class="cbm-select-control" style="width:100%;">
                                    @foreach(app(\App\Services\Master\MasterSettings::class)->options('self_audit_objectivity') as $objCode => $objLabel)
                                        <option value="{{ $objCode }}">{{ $objLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Insp Svr No</label>
                                <input type="text" wire:model="f_insp_svr_no" placeholder="e.g. SVR-2026-01" class="cbm-input-control" style="width:100%;">
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Plan Date *</label>
                                <input type="date" wire:model.live="f_plan_date" class="cbm-input-control" style="width:100%;">
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Periode</label>
                                <input type="text" value="Auto-generated on save" disabled class="cbm-input-control" style="width:100%; color:var(--cbm-text-muted);">
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Provider AOC *</label>
                                <select wire:model="f_provider" class="cbm-select-control" style="width:100%;">
                                    @foreach(\App\Models\Aoc::activeOptions() as $aocCode => $aocName)
                                        <option value="{{ $aocCode }}">{{ $aocCode }} &mdash; {{ $aocName }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Aircraft Registration *</label>
                                <input type="text" list="sa-aircraft-list" wire:model.live.debounce.350ms="f_ac_reg" placeholder="e.g. PK-LUY / PK-SJC" class="cbm-input-control" style="width:100%; text-transform:uppercase;">
                                @error('f_ac_reg') <span style="color:#ef4444; font-size:0.72rem;">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Station *</label>
                                @if($isStationLocked)
                                    <input type="text" wire:model="f_station" readonly disabled class="cbm-input-control" style="width:100%; text-transform:uppercase; opacity:0.75; cursor:not-allowed;">
                                    <span style="display:block; margin-top:0.2rem; font-size:0.68rem; color:var(--cbm-text-muted);">STA terkunci sesuai akun</span>
                                @elseif($allowedStations !== null)
                                    <select wire:model="f_station" class="cbm-select-control" style="width:100%; text-transform:uppercase;">
                                        @foreach($stationOptions as $staOpt)
                                            <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="text" list="sa-station-list" wire:model="f_station" placeholder="e.g. CGK" class="cbm-input-control" style="width:100%; text-transform:uppercase;">
                                @endif
                                @error('f_station') <span style="color:#ef4444; font-size:0.72rem;">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Inspector Name *</label>
                                <input type="text" wire:model="f_inspector_name" placeholder="Inspector Name" class="cbm-input-control" style="width:100%;">
                                @error('f_inspector_name') <span style="color:#ef4444; font-size:0.72rem;">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Inspector ID</label>
                                <input type="text" wire:model="f_inspector_id" placeholder="Employee or License ID" class="cbm-input-control" style="width:100%;">
                            </div>
                        </div>

                        <datalist id="sa-aircraft-list">
                            @foreach($aircraftList as $acOpt)
                                <option value="{{ $acOpt }}"></option>
                            @endforeach
                        </datalist>
                        <datalist id="sa-station-list">
                            @foreach($stationOptions as $staOpt)
                                <option value="{{ $staOpt }}"></option>
                            @endforeach
                        </datalist>

                        @if($formDoubleCheck && $formDoubleCheck['has_conflict'])
                        <div style="margin-top:1rem; padding:0.85rem 1rem; border-radius:0.65rem; background:rgba(245,158,11,0.12); border:1px solid rgba(245,158,11,0.45); color:var(--cbm-text); font-size:0.8rem; line-height:1.45;">
                            <div style="font-weight:800; color:#f59e0b; margin-bottom:0.3rem;">
                                Anti-Double Check Warning &bull; {{ $formDoubleCheck['window_days'] }}-Day Window &bull; {{ $formDoubleCheck['registration'] }}
                            </div>
                            @foreach($formDoubleCheck['audits'] as $recentAudit)
                                <div>&bull; Existing Self Audit {{ $recentAudit['division'] }} on <strong>{{ $recentAudit['plan_date'] }}</strong> at {{ $recentAudit['station'] }} &bull; {{ $recentAudit['no_rec'] }} &bull; {{ $recentAudit['findings_count'] }} findings &bull; {{ $recentAudit['inspector_name'] }}</div>
                            @endforeach
                            @foreach($formDoubleCheck['plans'] as $recentPlan)
                                <div>&bull; Scheduled in Self Audit Plan {{ $recentPlan['division'] }} on <strong>{{ $recentPlan['plan_date'] }}</strong> at {{ $recentPlan['station'] }} &bull; Status: {{ $recentPlan['status'] }}{{ $recentPlan['assigned_inspector'] ? ' &bull; Inspector: '.$recentPlan['assigned_inspector'] : '' }}</div>
                            @endforeach
                        </div>
                        @endif
                    </div>

                    {{-- Category Summary --}}
                    <div style="margin-bottom: 1.25rem; background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; overflow: hidden;">
                        <div style="background: rgba(16,185,129,0.08); padding: 0.75rem 1.15rem; border-bottom: 1px solid var(--cbm-divider); display: flex; justify-content: space-between; align-items: center; flex-wrap:wrap; gap:0.5rem;">
                            <div style="font-weight: 800; font-size: 0.88rem; color: var(--cbm-text);">
                                CATEGORY SUMMARY
                            </div>
                            <div style="font-size: 0.85rem; font-weight: 700;">
                                Score Rate: <strong style="color: {{ $formSummary['score'] >= 90 ? '#10b981' : ($formSummary['score'] >= 75 ? '#f59e0b' : '#ef4444') }};">{{ $formSummary['score'] }}%</strong>
                            </div>
                        </div>

                        <div style="overflow-x:auto;">
                            <table style="width:100%; border-collapse:collapse; font-size:0.82rem; min-width:480px;">
                                <thead>
                                    <tr style="background: var(--cbm-card-bg-elevated, #2C2B33); color: var(--cbm-text, #F5F5F7); border-bottom: 1px solid var(--cbm-card-border, #34333C);">
                                        <th style="padding:0.55rem 0.85rem; width:46px; text-align:center;">NO</th>
                                        <th style="padding:0.55rem 0.85rem; text-align:left;">CATEGORY</th>
                                        <th style="padding:0.55rem 0.85rem; width:75px; text-align:center;">SAT</th>
                                        <th style="padding:0.55rem 0.85rem; width:75px; text-align:center;">UN</th>
                                        <th style="padding:0.55rem 0.85rem; width:70px; text-align:center;">N/A</th>
                                        <th style="padding:0.55rem 0.85rem; width:70px; text-align:center;">NP</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($formSummary['categories'] as $catIdx => $cat)
                                    <tr style="background: {{ $cat['un'] > 0 ? 'rgba(239,68,68,0.05)' : 'rgba(16,185,129,0.06)' }}; border-bottom: 1px solid var(--cbm-divider);">
                                        <td style="padding:0.55rem 0.85rem; text-align:center; font-weight:800;">
                                            @if($cat['un'] === 0 && $cat['sat'] > 0)
                                                <span style="color:#10b981; font-size:1.05rem; line-height:1;">&#10003;</span>
                                            @else
                                                <span>{{ $catIdx }}</span>
                                            @endif
                                        </td>
                                        <td style="padding:0.55rem 0.85rem; font-weight:700; color:var(--cbm-text);">
                                            {{ $cat['name'] }}
                                        </td>
                                        <td style="padding:0.55rem 0.85rem; text-align:center;">
                                            @if($cat['sat'] > 0)
                                            <span style="display:inline-block; min-width:38px; padding:0.2rem 0.55rem; border-radius:999px; background:#86efac; color:#064e3b; font-weight:800;">
                                                {{ $cat['sat'] }}
                                            </span>
                                            @else
                                            <span style="color:var(--cbm-text-muted);">-</span>
                                            @endif
                                        </td>
                                        <td style="padding:0.55rem 0.85rem; text-align:center;">
                                            @if($cat['un'] > 0)
                                            <span style="display:inline-block; min-width:38px; padding:0.2rem 0.55rem; border-radius:999px; background:#ef4444; color:#ffffff; font-weight:800;">
                                                {{ $cat['un'] }}
                                            </span>
                                            @else
                                            <span style="color:var(--cbm-text-muted);">-</span>
                                            @endif
                                        </td>
                                        <td style="padding:0.55rem 0.85rem; text-align:center;">{{ $cat['na'] > 0 ? $cat['na'] : '-' }}</td>
                                        <td style="padding:0.55rem 0.85rem; text-align:center;">{{ $cat['np'] > 0 ? $cat['np'] : '-' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- 23 Checklist Items --}}
                    <div style="margin-bottom:1.25rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:0.75rem; overflow:hidden;">
                        <div style="background:var(--cbm-nav-hover); padding:0.75rem 1.15rem; border-bottom:1px solid var(--cbm-divider); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
                            <h3 style="font-size:0.92rem; font-weight:800; color:var(--cbm-text); margin:0;">
                                CHECKLIST ITEMS &bull; {{ count($checklistItems) }} ITEMS
                            </h3>
                            <div style="font-size:0.75rem; color:var(--cbm-text-muted);">
                                Select SAT, UN, N/A, or NP for each item
                            </div>
                        </div>

                        <div style="padding:0.4rem 0;">
                            @php $currentCat = ''; @endphp
                            @foreach($checklistItems as $idx => $item)
                                @if($currentCat !== $item['category_code'])
                                    @php $currentCat = $item['category_code']; @endphp
                                    <div style="background:rgba(234,179,8,0.18); border-top:1px solid var(--cbm-divider); border-bottom:1px solid var(--cbm-divider); padding:0.5rem 1.15rem; font-weight:800; font-size:0.82rem; color:var(--cbm-text); margin-top:{{ $idx > 0 ? '0.65rem' : '0' }};">
                                        {{ $item['category_name'] }}
                                    </div>
                                @endif

                                <div style="padding:0.85rem 1.15rem; border-bottom:1px solid var(--cbm-divider); background:{{ $item['implementation'] === 'UN' ? 'rgba(239,68,68,0.04)' : 'transparent' }};">
                                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.85rem; flex-wrap:wrap;">
                                        <div style="flex:1 1 300px; min-width:0;">
                                            <div style="display:flex; gap:0.5rem;">
                                                <span style="font-weight:800; color:var(--cbm-text); width:24px; flex-shrink:0;">{{ $item['item_no'] }}.</span>
                                                <div style="flex:1 1 auto; min-width:0;">
                                                    <div style="font-size:0.85rem; font-weight:600; color:var(--cbm-text); line-height:1.4;">
                                                        {{ $item['detail_activity'] }}
                                                    </div>
                                                    <input type="text"
                                                           wire:model="checklistItems.{{ $idx }}.remarks"
                                                           placeholder="Additional remarks or notes..."
                                                           class="cbm-input-control"
                                                           style="width:100%; margin-top:0.4rem; font-size:0.78rem; padding:0.35rem 0.6rem;">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="sa-impl-group">
                                            <button type="button"
                                                    wire:click="setImplementation({{ $idx }}, 'SAT')"
                                                    class="sa-impl-btn"
                                                    style="background:{{ $item['implementation'] === 'SAT' ? '#10b981' : 'transparent' }}; color:{{ $item['implementation'] === 'SAT' ? '#ffffff' : 'var(--cbm-text-muted)' }};">
                                                SAT
                                            </button>
                                            <button type="button"
                                                    wire:click="setImplementation({{ $idx }}, 'UN')"
                                                    class="sa-impl-btn"
                                                    style="background:{{ $item['implementation'] === 'UN' ? '#ef4444' : 'transparent' }}; color:{{ $item['implementation'] === 'UN' ? '#ffffff' : 'var(--cbm-text-muted)' }};">
                                                UN
                                            </button>
                                            <button type="button"
                                                    wire:click="setImplementation({{ $idx }}, 'N/A')"
                                                    class="sa-impl-btn"
                                                    style="background:{{ $item['implementation'] === 'N/A' ? 'var(--cbm-input-bg)' : 'transparent' }}; color:{{ $item['implementation'] === 'N/A' ? 'var(--cbm-text)' : 'var(--cbm-text-muted)' }};">
                                                N/A
                                            </button>
                                            <button type="button"
                                                    wire:click="setImplementation({{ $idx }}, 'NP')"
                                                    class="sa-impl-btn"
                                                    style="background:{{ $item['implementation'] === 'NP' ? 'var(--cbm-input-bg)' : 'transparent' }}; color:{{ $item['implementation'] === 'NP' ? 'var(--cbm-text)' : 'var(--cbm-text-muted)' }};">
                                                NP
                                            </button>
                                        </div>
                                    </div>

                                    @if($item['implementation'] === 'UN')
                                    @php $itemKey = $item['key']; @endphp
                                    <div style="margin-top:0.85rem; padding:0.95rem; border-radius:8px; background:rgba(239,68,68,0.06); border:1px solid rgba(239,68,68,0.25);">
                                        <div style="font-weight:800; font-size:0.82rem; color:#ef4444; margin-bottom:0.6rem; display:flex; align-items:center; gap:0.4rem;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                            <span>Defect Details &bull; {{ count($defectsData[$itemKey] ?? []) }} Logged &bull; Each defect creates 1 Finding</span>
                                        </div>

                                        @foreach(($defectsData[$itemKey] ?? []) as $defectIndex => $defectRow)
                                        <div wire:key="defect-{{ $itemKey }}-{{ $defectIndex }}" style="{{ $defectIndex > 0 ? 'margin-top:0.85rem; padding-top:0.85rem; border-top:1px dashed rgba(239,68,68,0.35);' : '' }}">
                                            <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.5rem;">
                                                <span style="font-size:0.75rem; font-weight:800; color:var(--cbm-text);">Defect {{ $defectIndex + 1 }}</span>
                                                @if(count($defectsData[$itemKey]) > 1)
                                                <button type="button"
                                                        wire:click="removeDefect('{{ $itemKey }}', {{ $defectIndex }})"
                                                        style="background:none; border:none; padding:0; font-size:0.72rem; font-weight:700; color:#ef4444; text-decoration:underline; cursor:pointer;">
                                                    Remove this defect
                                                </button>
                                                @endif
                                            </div>

                                            <div class="sa-defect-grid">
                                                <div style="grid-column: 1 / -1;">
                                                    <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Defect Description</label>
                                                    <textarea wire:model.blur="defectsData.{{ $itemKey }}.{{ $defectIndex }}.defect_description"
                                                              rows="2"
                                                              placeholder="Describe the specific discrepancy or damage..."
                                                              class="cbm-input-control"
                                                              style="width:100%; resize:vertical;"></textarea>
                                                </div>

                                                <div>
                                                    <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Severity Level</label>
                                                    <select wire:model="defectsData.{{ $itemKey }}.{{ $defectIndex }}.severity" class="cbm-select-control" style="width:100%;">
                                                        <option value="Minor">Minor</option>
                                                        <option value="Major">Major</option>
                                                        <option value="Critical">Critical</option>
                                                    </select>
                                                </div>

                                                <div>
                                                    <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Corrective Action</label>
                                                    <input type="text"
                                                           wire:model="defectsData.{{ $itemKey }}.{{ $defectIndex }}.corrective_action"
                                                           placeholder="e.g. Fixed on site / Raised CML"
                                                           class="cbm-input-control"
                                                           style="width:100%;">
                                                </div>

                                                <div>
                                                    <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Part Category</label>
                                                    <select wire:model="defectsData.{{ $itemKey }}.{{ $defectIndex }}.part_category" class="cbm-select-control" style="width:100%;">
                                                        <option value="">Auto-detect from description</option>
                                                        @foreach(($partCategories ?? []) as $partOpt)
                                                            <option value="{{ $partOpt }}">{{ $partOpt }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div>
                                                    <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Open Evidence Photo</label>
                                                    <input type="file"
                                                           wire:model="defectPhotos.{{ $itemKey }}.{{ $defectIndex }}"
                                                           accept="image/*"
                                                           style="width:100%; font-size:0.75rem; color:var(--cbm-text-muted);">
                                                    <div wire:loading wire:target="defectPhotos.{{ $itemKey }}.{{ $defectIndex }}" style="margin-top:0.35rem; font-size:0.72rem; font-weight:700; color:#0284c7;">
                                                        Uploading photo...
                                                    </div>
                                                    @error("defectPhotos.{$itemKey}.{$defectIndex}")
                                                        <div style="margin-top:0.35rem; font-size:0.72rem; font-weight:700; color:#ef4444;">{{ $message }}</div>
                                                    @enderror
                                                    @php
                                                        $defTmpPhoto = $defectPhotos[$itemKey][$defectIndex] ?? null;
                                                        $defTmpUrl = null;
                                                        if ($defTmpPhoto) {
                                                            try {
                                                                $defTmpUrl = method_exists($defTmpPhoto, 'temporaryUrl') ? $defTmpPhoto->temporaryUrl() : null;
                                                            } catch (\Throwable) {
                                                                $defTmpUrl = null;
                                                            }
                                                        }
                                                    @endphp
                                                    @if($defTmpPhoto)
                                                    <div style="margin-top:0.45rem; display:flex; align-items:center; gap:0.5rem;">
                                                        @if($defTmpUrl)
                                                        <img src="{{ $defTmpUrl }}" alt="Defect Photo Preview" style="width:52px; height:52px; object-fit:cover; border-radius:6px; border:1px solid var(--cbm-card-border);">
                                                        @endif
                                                        <span style="font-size:0.72rem; font-weight:700; color:#10b981;">Photo selected and ready to save</span>
                                                    </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        @endforeach

                                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.75rem; flex-wrap:wrap; margin-top:0.85rem;">
                                            <span style="font-size:0.72rem; color:var(--cbm-text-muted);">Finding numbers are generated automatically on save.</span>
                                            <button type="button"
                                                    wire:click="addDefect('{{ $itemKey }}')"
                                                    class="mod-btn-outline"
                                                    style="padding:0.35rem 0.75rem; font-size:0.75rem; font-weight:700; color:#ef4444; border-color:rgba(239,68,68,0.4);">
                                                + Add Defect
                                            </button>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="sa-form-actions" style="display:flex; justify-content:flex-end; gap:0.75rem; align-items:center; flex-wrap:wrap;">
                        <button type="button"
                                wire:click="clearForm"
                                class="mod-btn-outline"
                                style="padding:0.6rem 1.25rem;">
                            Reset Form
                        </button>

                        <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="defectPhotos, saveAudit"
                                class="mod-btn-primary"
                                style="background:#059669; border-color:#047857; padding:0.6rem 1.75rem; font-weight:800; font-size:0.9rem; display:inline-flex; align-items:center; gap:0.5rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            <span wire:loading.remove wire:target="defectPhotos, saveAudit">Save Self Audit</span>
                            <span wire:loading wire:target="defectPhotos">Waiting for photo upload...</span>
                            <span wire:loading wire:target="saveAudit">Saving...</span>
                        </button>
                    </div>
                @endif
            </form>
        </div>
        @endif
    </div>

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL: SELECT SELF AUDIT INPUT TYPE (AIRCRAFT OR ROOM)                   --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showInputChoiceModal)
    <div class="cbm-modal-overlay" style="position:fixed; inset:0; background:var(--cbm-overlay-bg, rgba(4,8,20,.70)); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:10000; padding:1.25rem;" wire:click.self="closeInputChoiceModal">
        <div class="cbm-panel-card cbm-modal-card" style="max-width:540px; width:100%; padding:1.5rem !important; border-radius:0.875rem; box-shadow:0 20px 45px rgba(0,0,0,0.45); background:var(--cbm-card-bg, #ffffff) !important; border:1px solid var(--cbm-card-border, #cbd5e1);">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.75rem; margin-bottom:1rem;">
                <div>
                    <h2 style="font-size:1.1rem; font-weight:800; color:var(--cbm-text); margin:0;">Select Self Audit Type</h2>
                    <p style="font-size:0.78rem; color:var(--cbm-text-muted); margin:0.25rem 0 0;">Choose whether to audit an aircraft or a facility room.</p>
                </div>
                <button type="button" wire:click="closeInputChoiceModal" style="background:none; border:none; font-size:1.25rem; color:var(--cbm-text-muted); cursor:pointer; padding:0.15rem 0.4rem; line-height:1;">&times;</button>
            </div>

            <div class="sa-choice-grid">
                <button type="button" wire:click="startInput('aircraft')" class="sa-choice-card">
                    <div class="sa-choice-icon" style="background:rgba(16,185,129,0.16); color:#10b981;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></svg>
                    </div>
                    <div style="font-size:0.95rem; font-weight:800; color:var(--cbm-text);">Aircraft</div>
                    <div style="font-size:0.76rem; color:var(--cbm-text-muted); line-height:1.4;">
                        23-item cabin and exterior readiness checklist with finding tracking.
                    </div>
                </button>

                <button type="button" wire:click="startInput('room')" class="sa-choice-card">
                    <div class="sa-choice-icon" style="background:rgba(59,130,246,0.16); color:#3b82f6;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    </div>
                    <div style="font-size:0.95rem; font-weight:800; color:var(--cbm-text);">Room</div>
                    <div style="font-size:0.76rem; color:var(--cbm-text-muted); line-height:1.4;">
                        Facility, workshop, store, and office self audit form with findings and photos.
                    </div>
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL: DETAIL SELF AUDIT                                                 --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showDetailModal && $selectedAudit)
    @php
        $detailIsRoom = $selectedAudit->isRoomAudit();
        $openDefectsCount = $selectedAudit->defects->reject->is_closed->count();
        $closedDefectsCount = $selectedAudit->defects->filter->is_closed->count();
    @endphp
    <div class="cbm-modal-overlay" style="position:fixed; inset:0; background:var(--cbm-overlay-bg, rgba(4,8,20,.70)); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:10000; padding:1.5rem 1.25rem;" wire:click.self="closeDetail">
        <div class="cbm-panel-card cbm-modal-card" style="max-width:980px; width:100%; max-height:calc(100vh - 3rem); display:flex; flex-direction:column; padding:0 !important; overflow:hidden; border-radius:0.875rem; box-shadow:0 20px 45px rgba(0,0,0,0.45); background:var(--cbm-card-bg, #ffffff) !important; border:1px solid var(--cbm-card-border, #cbd5e1);">

            {{-- Header --}}
            <div class="cbm-modal-header" style="padding:1.05rem 1.35rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.65rem; border-bottom:1px solid var(--cbm-divider); background:var(--cbm-card-bg, #ffffff); flex-shrink:0;">
                <div style="display:flex; align-items:center; gap:0.55rem; flex-wrap:wrap;">
                    <h2 style="font-size:1.1rem; font-weight:800; color:var(--cbm-text); margin:0;">
                        Self Audit Detail &mdash; {{ $detailIsRoom ? ($selectedAudit->room_name ?: 'Room') : ($selectedAudit->ac_reg ?: 'General Line') }}
                    </h2>
                    <span style="font-size:0.75rem; font-weight:700; color:var(--cbm-text-muted);">
                        No. Rec #{{ $selectedAudit->no_rec }}
                    </span>
                    @if($selectedAudit->defects->count() === 0)
                        <span style="font-size:0.68rem; font-weight:800; padding:0.15rem 0.5rem; border-radius:3px; background:rgba(16,185,129,0.18); color:#10b981;">
                            PASSED
                        </span>
                    @elseif($openDefectsCount === 0)
                        <span style="font-size:0.68rem; font-weight:800; padding:0.15rem 0.5rem; border-radius:3px; background:rgba(59,130,246,0.18); color:#3b82f6;">
                            RESOLVED
                        </span>
                    @else
                        <span style="font-size:0.68rem; font-weight:800; padding:0.15rem 0.5rem; border-radius:3px; background:rgba(239,68,68,0.18); color:#ef4444;">
                            {{ $openDefectsCount }} OPEN
                        </span>
                    @endif
                </div>

                <div class="sa-detail-header-actions" style="display:flex; align-items:center; gap:0.5rem;">
                    <a href="{{ route('modules.inspection.self-audit.pdf', $selectedAudit->id) }}"
                       target="_blank"
                       rel="noopener"
                       class="mod-btn-primary"
                       style="padding:0.35rem 0.85rem; font-size:0.75rem; display:inline-flex; align-items:center; gap:0.35rem; background:#0284c7; border-color:#0369a1; text-decoration:none;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                        <span>Print</span>
                    </a>
                    <button type="button"
                            wire:click="deleteAudit({{ $selectedAudit->id }})"
                            wire:confirm="Delete this Self Audit record?"
                            class="mod-btn-outline"
                            style="padding:0.35rem 0.75rem; font-size:0.75rem; color:#ef4444; border-color:rgba(239,68,68,0.3); background:rgba(239,68,68,0.08); display:inline-flex; align-items:center; gap:0.35rem; cursor:pointer;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        <span>Delete</span>
                    </button>
                    <button type="button" wire:click="closeDetail" class="cbm-modal-close-btn" title="Close" style="background:none; border:none; font-size:1.25rem; color:var(--cbm-text-muted); cursor:pointer; padding:0.2rem 0.5rem; line-height:1;">&times;</button>
                </div>
            </div>

            {{-- Body --}}
            <div class="cbm-modal-body" style="padding:1.25rem; overflow-y:auto; flex:1 1 auto; background:var(--cbm-card-bg, #ffffff);">
                @if(session()->has('detail_message'))
                <div style="margin-bottom:1rem; padding:0.55rem 0.85rem; border-radius:5px; background:rgba(16,185,129,0.12); border:1px solid rgba(16,185,129,0.3); color:#10b981; font-size:0.78rem; font-weight:700;">
                    {{ session('detail_message') }}
                </div>
                @endif

                {{-- Score / Audit Result Summary --}}
                <div class="sa-detail-hero">
                    <div>
                        @if($detailIsRoom)
                            <div style="font-size:0.72rem; color:var(--cbm-text-muted); font-weight:700; text-transform:uppercase; letter-spacing:0.03em; margin-bottom:0.25rem;">Audit Result</div>
                            <div style="display:flex; align-items:center; gap:0.6rem; flex-wrap:wrap;">
                                <span style="font-size:1.7rem; font-weight:800; color:var(--cbm-text); line-height:1;">{{ $selectedAudit->status }}</span>
                                <span style="font-weight:800; font-size:0.78rem; padding:0.2rem 0.55rem; border-radius:4px; background:{{ $openDefectsCount === 0 ? '#10b981' : '#ef4444' }}; color:#ffffff;">
                                    Room Form
                                </span>
                            </div>
                        @else
                            <div style="font-size:0.72rem; color:var(--cbm-text-muted); font-weight:700; text-transform:uppercase; letter-spacing:0.03em; margin-bottom:0.25rem;">Score Rate</div>
                            <div style="display:flex; align-items:center; gap:0.6rem; flex-wrap:wrap;">
                                <span style="font-size:2rem; font-weight:800; color:var(--cbm-text); line-height:1;">{{ number_format($selectedAudit->score, 2) }}%</span>
                                <span style="font-weight:800; font-size:0.8rem; padding:0.2rem 0.55rem; border-radius:4px; background:{{ $selectedAudit->score >= 90 ? '#10b981' : ($selectedAudit->score >= 75 ? '#d97706' : '#ef4444') }}; color:#ffffff;">
                                    {{ $selectedAudit->result_label }}
                                </span>
                            </div>
                        @endif
                    </div>
                    <div class="sa-detail-hero-right" style="text-align:right;">
                        <div style="font-size:0.72rem; color:var(--cbm-text-muted); font-weight:700; text-transform:uppercase; letter-spacing:0.03em; margin-bottom:0.25rem;">Inspection Details</div>
                        <div style="font-size:0.875rem; font-weight:800; color:var(--cbm-text);">
                            {{ \Carbon\Carbon::parse($selectedAudit->plan_date)->format('d M Y') }} &mdash; {{ $selectedAudit->inspector_name }}
                        </div>
                        <div style="font-size:0.75rem; color:var(--cbm-text-muted); margin-top:0.2rem;">
                            Station {{ $selectedAudit->station }} &bull; {{ $detailIsRoom ? ($selectedAudit->room_location ?: 'Facility Room') : $selectedAudit->provider }}
                        </div>
                    </div>
                </div>

                {{-- Metadata Grid --}}
                <div class="sa-detail-meta">
                    <div>
                        <span style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; display:block;">Audit Type</span>
                        <span style="font-weight:800; color:var(--cbm-text);">{{ $detailIsRoom ? 'Room Form' : 'Aircraft Checklist' }}</span>
                    </div>
                    <div>
                        <span style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; display:block;">{{ $detailIsRoom ? 'Room Location' : 'Insp / SVR No' }}</span>
                        <span style="font-weight:800; color:var(--cbm-text);">{{ $detailIsRoom ? ($selectedAudit->room_location ?: '-') : ($selectedAudit->insp_svr_no ?: '-') }}</span>
                    </div>
                    <div>
                        <span style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; display:block;">Division &bull; Objectivity</span>
                        <span style="font-weight:700; color:var(--cbm-text);">{{ $selectedAudit->schedule_type }} / {{ $selectedAudit->objectivity }}</span>
                    </div>
                    <div>
                        <span style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; display:block;">Periode</span>
                        <span style="font-weight:800; color:var(--cbm-text);">{{ $selectedAudit->periode ?: '-' }}</span>
                    </div>
                    <div>
                        <span style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; display:block;">Inspector ID</span>
                        <span style="font-weight:700; color:var(--cbm-text);">{{ $selectedAudit->inspector_id ?: '-' }}</span>
                    </div>
                    <div>
                        <span style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; display:block;">Owner</span>
                        <span style="font-weight:700; color:var(--cbm-text);">{{ $selectedAudit->owner ?: '-' }}</span>
                    </div>
                </div>

                {{-- Findings Table --}}
                <div style="margin-bottom:1.25rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
                        <div style="font-size:0.85rem; font-weight:800; color:var(--cbm-text);">
                            {{ $detailIsRoom ? 'Room Findings' : 'Self Audit Findings' }} &bull; {{ $selectedAudit->defects->count() }}
                        </div>
                        @if($selectedAudit->defects->count() > 0)
                        <div style="font-size:0.72rem; color:var(--cbm-text-muted);">
                            {{ $openDefectsCount }} Open &bull; {{ $closedDefectsCount }} Closed
                        </div>
                        @endif
                    </div>

                    @if($selectedAudit->defects->count() > 0)
                    <div class="mod-table-wrap mcard-desktop-table" style="border:1px solid var(--cbm-border); border-radius:6px; max-height:none;">
                        <table class="mod-table mod-table-nosticky sa-detail-table" style="margin:0;">
                            <colgroup>
                                <col style="width:155px;">
                                <col style="width:165px;">
                                <col>
                                @if(! $detailIsRoom)
                                <col style="width:112px;">
                                <col style="width:84px;">
                                @endif
                                <col style="width:84px;">
                                <col style="width:80px;">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>No. Finding</th>
                                    <th>{{ $detailIsRoom ? 'Area' : 'Area / Checkpoint' }}</th>
                                    <th>Finding Description</th>
                                    @if(! $detailIsRoom)
                                    <th>Peak Doc</th>
                                    <th style="text-align:center;">Doc Status</th>
                                    @endif
                                    <th style="text-align:center;">Status</th>
                                    <th style="text-align:center;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($selectedAudit->defects as $d)
                                @php
                                    $ict = $d->ictFinding;
                                    $hasPeakDoc = $ict?->hasPeakDocument() ?? false;
                                    $isClosed = $d->is_closed;
                                @endphp
                                <tr wire:key="detail-defect-{{ $d->id }}">
                                    <td>
                                        <div style="font-weight:800; line-height:1.3; color:{{ $isClosed ? '#10b981' : '#ef4444' }};">{{ $d->no_finding }}</div>
                                        <div style="font-size:0.7rem; color:var(--cbm-text-muted); margin-top:0.15rem;">{{ $d->severity ?: 'Minor' }}</div>
                                    </td>
                                    <td>
                                        @if($detailIsRoom)
                                            <div style="font-weight:700;">{{ $d->checkpoint_title ?: 'General Room Area' }}</div>
                                        @else
                                            <div style="font-weight:700;">Area {{ $d->category_code }} &bull; Item {{ $d->item_no }}</div>
                                            <div class="sa-detail-clamp" title="{{ $d->checkpoint_title }}" style="font-size:0.7rem; color:var(--cbm-text-muted); line-height:1.35; margin-top:0.15rem;">{{ $d->checkpoint_title }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div style="font-weight:600; line-height:1.35;">{{ $d->defect_description }}</div>
                                        @if($d->corrective_action)
                                            <div style="font-size:0.7rem; color:var(--cbm-text-muted); line-height:1.35; margin-top:0.2rem;">Action: {{ $d->corrective_action }}</div>
                                        @endif
                                        @if($d->closing_remarks)
                                            <div style="font-size:0.7rem; color:#10b981; line-height:1.35; margin-top:0.15rem;">Closing: {{ $d->closing_remarks }}</div>
                                        @endif
                                        @if($d->photo_path || $d->closed_photo_path)
                                            <div style="display:flex; flex-wrap:wrap; gap:0.35rem; margin-top:0.35rem;">
                                                @if($d->photo_path)
                                                <button type="button"
                                                        wire:click="openDefectPhoto({{ $d->id }}, 'open')"
                                                        style="background:none; border:1px solid rgba(2,132,199,0.35); border-radius:6px; padding:0.25rem 0.5rem; font-size:0.72rem; font-weight:700; color:#0284c7; cursor:pointer; display:inline-flex; align-items:center; gap:0.4rem;">
                                                    <img src="{{ route('modules.inspection.self-audit.defect-photo', $d->id, false) }}"
                                                         alt="{{ $d->no_finding }}"
                                                         style="width:28px; height:28px; object-fit:cover; border-radius:4px;">
                                                    <span>View Photo</span>
                                                </button>
                                                @endif
                                                @if($d->closed_photo_path)
                                                <button type="button"
                                                        wire:click="openDefectPhoto({{ $d->id }}, 'closed')"
                                                        style="background:none; border:1px solid rgba(16,185,129,0.4); border-radius:6px; padding:0.25rem 0.5rem; font-size:0.72rem; font-weight:700; color:#10b981; cursor:pointer; display:inline-flex; align-items:center; gap:0.4rem;">
                                                    <img src="{{ route('modules.inspection.self-audit.defect-photo', ['defect' => $d->id, 'type' => 'closed'], false) }}"
                                                         alt="{{ $d->no_finding }}"
                                                         style="width:28px; height:28px; object-fit:cover; border-radius:4px;">
                                                    <span>Closed Photo</span>
                                                </button>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    @if(! $detailIsRoom)
                                    <td>
                                        @if($hasPeakDoc)
                                            <div style="font-weight:800;">{{ $ict->doc_source }} &mdash; {{ $ict->no_doc }}</div>
                                            @if($ict->defer)
                                                <div style="font-size:0.68rem; color:var(--cbm-text-muted);">Defer: {{ $ict->defer }}</div>
                                            @endif
                                        @elseif($ict?->match_hint)
                                            <span style="font-size:0.7rem; color:#f59e0b; font-weight:600;">Hint: {{ $ict->match_hint }}</span>
                                        @else
                                            <span style="color:var(--cbm-text-muted);">-</span>
                                        @endif
                                    </td>
                                    <td class="sa-detail-nowrap" style="text-align:center;">
                                        @if($hasPeakDoc)
                                            <span style="font-size:0.68rem; font-weight:800; padding:0.15rem 0.45rem; border-radius:3px; background:{{ strcasecmp((string)$ict->doc_status, 'closed') === 0 ? 'rgba(16,185,129,0.18)' : 'rgba(245,158,11,0.18)' }}; color:{{ strcasecmp((string)$ict->doc_status, 'closed') === 0 ? '#10b981' : '#f59e0b' }};">
                                                {{ strtoupper($ict->doc_status ?: 'OPEN') }}
                                            </span>
                                        @else
                                            <span style="color:var(--cbm-text-muted);">-</span>
                                        @endif
                                    </td>
                                    @endif
                                    <td class="sa-detail-nowrap" style="text-align:center;">
                                        <span style="font-size:0.68rem; font-weight:800; padding:0.15rem 0.45rem; border-radius:3px; background:{{ $isClosed ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.2)' }}; color:{{ $isClosed ? '#10b981' : '#ef4444' }};">
                                            {{ $isClosed ? 'CLOSED' : 'OPEN' }}
                                        </span>
                                    </td>
                                    <td style="text-align:center;">
                                        <div style="display:inline-flex; flex-direction:column; gap:0.25rem; align-items:center;">
                                            @if($isClosed)
                                                <button type="button"
                                                        wire:click="openEvidenceModal({{ $d->id }}, false)"
                                                        class="mod-btn-outline"
                                                        style="padding:0.2rem 0.5rem; font-size:0.68rem; color:#0284c7; border-color:rgba(2,132,199,0.35); cursor:pointer;">
                                                    Evidence
                                                </button>
                                                <button type="button"
                                                        wire:click="toggleDefectStatus({{ $d->id }})"
                                                        class="mod-btn-outline"
                                                        style="padding:0.2rem 0.5rem; font-size:0.68rem; cursor:pointer;">
                                                    Reopen
                                                </button>
                                            @else
                                                <button type="button"
                                                        wire:click="openEvidenceModal({{ $d->id }}, true)"
                                                        class="mod-btn-outline"
                                                        style="padding:0.2rem 0.55rem; font-size:0.7rem; cursor:pointer;">
                                                    Close
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mcard-mobile-list" style="gap:0.65rem;">
                        @foreach($selectedAudit->defects as $d)
                        @php
                            $ict = $d->ictFinding;
                            $hasPeakDoc = $ict?->hasPeakDocument() ?? false;
                            $isClosed = $d->is_closed;
                        @endphp
                        <div wire:key="detail-defect-mobile-{{ $d->id }}" style="border:1px solid var(--cbm-card-border); border-radius:10px; padding:0.75rem; background:var(--cbm-card-bg);">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.5rem; margin-bottom:0.4rem;">
                                <div>
                                    <div style="font-size:0.78rem; font-weight:800; color:{{ $isClosed ? '#10b981' : '#ef4444' }};">{{ $d->no_finding }}</div>
                                    <div style="font-size:0.7rem; color:var(--cbm-text-muted);">
                                        {{ $detailIsRoom ? ($d->checkpoint_title ?: 'General Room Area') : ('Area '.$d->category_code.' Item '.$d->item_no) }} &bull; {{ $d->severity ?: 'Minor' }}
                                    </div>
                                </div>
                                <span style="font-size:0.66rem; font-weight:800; padding:0.15rem 0.45rem; border-radius:999px; background:{{ $isClosed ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.2)' }}; color:{{ $isClosed ? '#10b981' : '#ef4444' }};">
                                    {{ $isClosed ? 'CLOSED' : 'OPEN' }}
                                </span>
                            </div>

                            <div style="font-size:0.8rem; font-weight:600; color:var(--cbm-text); line-height:1.4; margin-bottom:0.4rem;">
                                {{ $d->defect_description }}
                            </div>

                            @if($d->corrective_action)
                            <div style="font-size:0.72rem; color:var(--cbm-text-muted); margin-bottom:0.4rem;">
                                Action: {{ $d->corrective_action }}
                            </div>
                            @endif

                            @if(! $detailIsRoom && $hasPeakDoc)
                            <div style="font-size:0.72rem; color:var(--cbm-text-muted); margin-bottom:0.4rem;">
                                Peak Doc: <strong>{{ $ict->doc_source }} {{ $ict->no_doc }}</strong> &bull; {{ strtoupper($ict->doc_status ?: 'OPEN') }}
                            </div>
                            @endif

                            @if($d->closing_remarks)
                            <div style="font-size:0.72rem; color:#10b981; margin-bottom:0.4rem;">
                                Closing: {{ $d->closing_remarks }}
                            </div>
                            @endif

                            @if($d->photo_path)
                            <button type="button"
                                    wire:click="openDefectPhoto({{ $d->id }}, 'open')"
                                    style="display:flex; align-items:center; gap:0.6rem; width:100%; padding:0.4rem 0.55rem; margin-bottom:0.4rem; border-radius:8px; border:1px solid rgba(2,132,199,0.35); background:rgba(2,132,199,0.06); color:#0284c7; font-size:0.75rem; font-weight:700; cursor:pointer; text-align:left;">
                                <img src="{{ route('modules.inspection.self-audit.defect-photo', $d->id, false) }}"
                                     alt="{{ $d->no_finding }}"
                                     loading="lazy"
                                     style="width:52px; height:52px; object-fit:cover; border-radius:6px; flex-shrink:0;">
                                <span style="flex:1 1 auto;">Open Evidence</span>
                                <span>View Photo</span>
                            </button>
                            @endif

                            @if($d->closed_photo_path)
                            <button type="button"
                                    wire:click="openDefectPhoto({{ $d->id }}, 'closed')"
                                    style="display:flex; align-items:center; gap:0.6rem; width:100%; padding:0.4rem 0.55rem; margin-bottom:0.5rem; border-radius:8px; border:1px solid rgba(16,185,129,0.4); background:rgba(16,185,129,0.08); color:#10b981; font-size:0.75rem; font-weight:700; cursor:pointer; text-align:left;">
                                <img src="{{ route('modules.inspection.self-audit.defect-photo', ['defect' => $d->id, 'type' => 'closed'], false) }}"
                                     alt="{{ $d->no_finding }}"
                                     loading="lazy"
                                     style="width:52px; height:52px; object-fit:cover; border-radius:6px; flex-shrink:0;">
                                <span style="flex:1 1 auto;">Closed Evidence</span>
                                <span>Closed Photo</span>
                            </button>
                            @endif

                            <div style="display:flex; justify-content:flex-end; gap:0.4rem;">
                                @if($isClosed)
                                <button type="button"
                                        wire:click="openEvidenceModal({{ $d->id }}, false)"
                                        class="mod-btn-outline"
                                        style="padding:0.35rem 0.75rem; font-size:0.74rem; color:#0284c7; border-color:rgba(2,132,199,0.4); cursor:pointer;">
                                    Evidence
                                </button>
                                <button type="button"
                                        wire:click="toggleDefectStatus({{ $d->id }})"
                                        class="mod-btn-outline"
                                        style="padding:0.35rem 0.75rem; font-size:0.74rem; cursor:pointer;">
                                    Reopen
                                </button>
                                @else
                                <button type="button"
                                        wire:click="openEvidenceModal({{ $d->id }}, true)"
                                        class="mod-btn-outline"
                                        style="padding:0.35rem 0.75rem; font-size:0.74rem; cursor:pointer;">
                                    Close Finding
                                </button>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>

                    @php
                        $detailPhotoDefects = $selectedAudit->defects->filter(fn ($d) => filled($d->photo_path) || filled($d->closed_photo_path));
                    @endphp
                    @if($detailPhotoDefects->isNotEmpty())
                    <div style="margin-top:1rem;">
                        <div style="font-size:0.82rem; font-weight:800; color:var(--cbm-text); margin-bottom:0.45rem;">
                            Evidence Photos &bull; Open &amp; Closed
                        </div>
                        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(140px, 1fr)); gap:0.6rem;">
                            @foreach($detailPhotoDefects as $pd)
                                @if($pd->photo_path)
                                <button type="button"
                                        wire:click="openDefectPhoto({{ $pd->id }}, 'open')"
                                        style="display:flex; flex-direction:column; gap:0.3rem; padding:0.35rem; border-radius:8px; border:1px solid var(--cbm-card-border); background:var(--cbm-card-bg); cursor:pointer; text-align:left;">
                                    <img src="{{ route('modules.inspection.self-audit.defect-photo', $pd->id, false) }}"
                                         alt="{{ $pd->no_finding }}"
                                         loading="lazy"
                                         style="width:100%; height:96px; object-fit:cover; border-radius:6px; display:block;">
                                    <div style="display:flex; justify-content:space-between; align-items:center; gap:0.3rem;">
                                        <span style="font-size:0.66rem; font-weight:800; color:#0284c7; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $pd->no_finding }}</span>
                                        <span style="font-size:0.6rem; font-weight:800; padding:0.1rem 0.35rem; border-radius:4px; background:rgba(2,132,199,0.14); color:#0284c7;">OPEN</span>
                                    </div>
                                </button>
                                @endif
                                @if($pd->closed_photo_path)
                                <button type="button"
                                        wire:click="openDefectPhoto({{ $pd->id }}, 'closed')"
                                        style="display:flex; flex-direction:column; gap:0.3rem; padding:0.35rem; border-radius:8px; border:1px solid rgba(16,185,129,0.45); background:rgba(16,185,129,0.04); cursor:pointer; text-align:left;">
                                    <img src="{{ route('modules.inspection.self-audit.defect-photo', ['defect' => $pd->id, 'type' => 'closed'], false) }}"
                                         alt="{{ $pd->no_finding }}"
                                         loading="lazy"
                                         style="width:100%; height:96px; object-fit:cover; border-radius:6px; display:block;">
                                    <div style="display:flex; justify-content:space-between; align-items:center; gap:0.3rem;">
                                        <span style="font-size:0.66rem; font-weight:800; color:#10b981; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $pd->no_finding }}</span>
                                        <span style="font-size:0.6rem; font-weight:800; padding:0.1rem 0.35rem; border-radius:4px; background:rgba(16,185,129,0.18); color:#10b981;">CLOSED</span>
                                    </div>
                                </button>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    @endif
                    @else
                    <div style="padding:1rem; text-align:center; color:var(--cbm-text-muted); font-size:0.8rem; background:rgba(16,185,129,0.05); border:1px dashed rgba(16,185,129,0.3); border-radius:6px;">
                        <span style="color:#10b981; font-weight:800;">&#10003; Zero Defect</span> &mdash; {{ $detailIsRoom ? 'Room passed audit with no findings.' : $selectedAudit->total_sat.' of '.$selectedAudit->items->count().' checklist items satisfied.' }}
                    </div>
                    @endif
                </div>

                @if(! $detailIsRoom)
                {{-- Checklist Summary per Area (Aircraft only) --}}
                @php
                    $categorySummary = collect($selectedAudit->category_summary);
                    $itemsByCategory = $selectedAudit->items->groupBy('category_code');
                    $defectsByItem = $selectedAudit->defects->groupBy('self_audit_item_id');
                    $resultColumns = ['SAT' => 'sat', 'UN' => 'un', 'N/A' => 'na', 'NP' => 'np'];
                    $resultPillStyles = [
                        'SAT' => 'background:#86efac; color:#064e3b;',
                        'UN' => 'background:#ef4444; color:#ffffff;',
                        'N/A' => 'background:rgba(148,163,200,0.22); color:var(--cbm-text);',
                        'NP' => 'background:rgba(148,163,200,0.22); color:var(--cbm-text);',
                    ];
                @endphp
                <div style="margin-bottom:0.75rem;"
                     wire:key="self-audit-area-summary-{{ $selectedAudit->id }}"
                     x-data="{
                         openCategory: null,
                         openResult: null,
                         toggle(category, result = null) {
                             const isSameSelection = this.openCategory === category && this.openResult === result;
                             this.openCategory = isSameSelection ? null : category;
                             this.openResult = isSameSelection ? null : result;
                         },
                     }">
                    <div style="display:flex; justify-content:space-between; align-items:baseline; gap:0.75rem; flex-wrap:wrap; margin-bottom:0.5rem;">
                        <div style="font-size:0.85rem; font-weight:800; color:var(--cbm-text);">
                            Checklist Area Summary
                        </div>
                        <div style="font-size:0.72rem; color:var(--cbm-text-muted);">
                            Click a category or count to view item details
                        </div>
                    </div>

                    <div class="mod-table-wrap" style="border:1px solid var(--cbm-border); border-radius:6px; max-height:none;">
                    <table class="mod-table mod-table-nosticky sa-detail-table" style="margin:0;">
                        <colgroup>
                            <col style="width:52px;">
                            <col>
                            <col style="width:72px;">
                            <col style="width:72px;">
                            <col style="width:72px;">
                            <col style="width:72px;">
                            <col style="width:72px;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th style="text-align:center;">No</th>
                                <th>Category</th>
                                <th style="text-align:center;">SAT</th>
                                <th style="text-align:center;">UN</th>
                                <th style="text-align:center;">N/A</th>
                                <th style="text-align:center;">NP</th>
                                <th style="text-align:center;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($categorySummary as $catCode => $cs)
                            <tr @click="toggle('{{ $catCode }}')"
                                style="cursor:pointer; background:{{ $cs['un'] > 0 ? 'rgba(239,68,68,0.04)' : 'rgba(16,185,129,0.04)' }}; border-bottom:1px solid var(--cbm-divider);">
                                <td style="padding:0.45rem 0.75rem; text-align:center; font-weight:800;">
                                    {{ $catCode }}
                                </td>
                                <td style="padding:0.45rem 0.75rem;">
                                    <button type="button"
                                            @click.stop="toggle('{{ $catCode }}')"
                                            :aria-expanded="openCategory === '{{ $catCode }}'"
                                            style="display:inline-flex; align-items:center; gap:0.4rem; background:none; border:none; padding:0; font:inherit; font-weight:700; color:var(--cbm-text); cursor:pointer; text-align:left;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
                                             :style="{ transform: openCategory === '{{ $catCode }}' ? 'rotate(90deg)' : 'none' }"
                                             style="flex-shrink:0; transition:transform .15s ease;"><polyline points="9 18 15 12 9 6"/></svg>
                                        <span>{{ \Illuminate\Support\Str::after($cs['name'], '. ') }}</span>
                                    </button>
                                </td>
                                @foreach($resultColumns as $resultCode => $countKey)
                                <td style="padding:0.45rem 0.75rem; text-align:center;">
                                    @if($cs[$countKey] > 0)
                                    <button type="button"
                                            @click.stop="toggle('{{ $catCode }}', @js($resultCode))"
                                            :aria-pressed="openCategory === '{{ $catCode }}' && openResult === @js($resultCode)"
                                            :style="{ boxShadow: openCategory === '{{ $catCode }}' && openResult === @js($resultCode) ? '0 0 0 2px var(--cbm-text)' : 'none' }"
                                            title="Show {{ $resultCode }} items in {{ $cs['name'] }}"
                                            style="display:inline-block; min-width:32px; padding:0.15rem 0.45rem; border:none; border-radius:999px; {{ $resultPillStyles[$resultCode] }} font-weight:800; font-size:0.75rem; cursor:pointer;">
                                        {{ $cs[$countKey] }}
                                    </button>
                                    @else
                                    <span style="color:var(--cbm-text-muted);">-</span>
                                    @endif
                                </td>
                                @endforeach
                                <td style="padding:0.45rem 0.75rem; text-align:center; font-weight:700;">{{ $cs['total'] }}</td>
                            </tr>
                            <tr x-show="openCategory === '{{ $catCode }}'" x-cloak style="border-bottom:1px solid var(--cbm-divider);">
                                <td colspan="7" style="padding:0.25rem 0.75rem 0.5rem; background:var(--cbm-card-bg-elevated, rgba(148,163,200,0.06));">
                                    @foreach($itemsByCategory->get($catCode, collect()) as $item)
                                    <div x-show="openResult === null || openResult === @js($item->implementation)"
                                         style="display:grid; grid-template-columns:1.75rem minmax(0, 1fr) auto; gap:0.65rem; align-items:start; padding:0.5rem 0; border-bottom:1px dashed var(--cbm-divider);">
                                        <div style="font-weight:800; color:var(--cbm-text-muted);">{{ $catCode }}{{ $item->item_no }}</div>
                                        <div style="min-width:0; overflow-wrap:anywhere;">
                                            <div style="color:var(--cbm-text); font-weight:600; line-height:1.35;">{{ $item->detail_activity }}</div>
                                            @if($item->remarks)
                                                <div style="font-size:0.72rem; color:var(--cbm-text-muted); margin-top:0.15rem;">Remarks: {{ $item->remarks }}</div>
                                            @endif
                                            @foreach($defectsByItem->get($item->id, collect()) as $itemDefect)
                                                @php $isItemDefectClosed = $itemDefect->is_closed; @endphp
                                                <div style="margin-top:0.35rem; padding:0.4rem 0.6rem; border-left:3px solid {{ $isItemDefectClosed ? '#10b981' : '#ef4444' }}; background:var(--cbm-card-bg, #ffffff); font-size:0.72rem; line-height:1.4;">
                                                    <div style="font-weight:800; color:var(--cbm-text);">
                                                        {{ $itemDefect->no_finding }} &bull; {{ $itemDefect->severity }} &bull;
                                                        <span style="color:{{ $isItemDefectClosed ? '#10b981' : '#ef4444' }};">{{ $isItemDefectClosed ? 'CLOSED' : 'OPEN' }}</span>
                                                    </div>
                                                    <div style="color:var(--cbm-text);">{{ $itemDefect->defect_description }}</div>
                                                    @if($itemDefect->corrective_action)
                                                        <div style="color:var(--cbm-text-muted);">Action: {{ $itemDefect->corrective_action }}</div>
                                                    @endif
                                                    @if($isItemDefectClosed && ($itemDefect->closed_by || $itemDefect->closed_at))
                                                        <div style="color:var(--cbm-text-muted);">
                                                            Closed{{ $itemDefect->closed_by ? ' by '.$itemDefect->closed_by : '' }}{{ $itemDefect->closed_at ? ' on '.$itemDefect->closed_at->format('d/m/Y H:i') : '' }}
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                        <span style="display:inline-block; min-width:38px; padding:0.1rem 0.45rem; border-radius:999px; text-align:center; font-weight:800; font-size:0.68rem; {{ $resultPillStyles[$item->implementation] ?? $resultPillStyles['NP'] }}">
                                            {{ $item->implementation }}
                                        </span>
                                    </div>
                                    @endforeach
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">Total</td>
                                <td style="text-align:center;">{{ $categorySummary->sum('sat') }}</td>
                                <td style="text-align:center;">{{ $categorySummary->sum('un') }}</td>
                                <td style="text-align:center;">{{ $categorySummary->sum('na') }}</td>
                                <td style="text-align:center;">{{ $categorySummary->sum('np') }}</td>
                                <td style="text-align:center;">{{ $categorySummary->sum('total') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                </div>
                @endif

                @if($selectedAudit->remarks)
                <div style="background:var(--cbm-card-bg-elevated, rgba(148,163,200,0.04)); border:1px solid var(--cbm-border); border-radius:6px; padding:0.65rem 0.85rem;">
                    <div style="font-size:0.7rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted); margin-bottom:0.2rem;">Remarks</div>
                    <div style="font-size:0.8rem; color:var(--cbm-text);">{{ $selectedAudit->remarks }}</div>
                </div>
                @endif
            </div>

            {{-- Footer --}}
            <div class="cbm-modal-footer" style="padding:0.75rem 1.35rem; display:flex; justify-content:space-between; align-items:center; border-top:1px solid var(--cbm-divider); background:var(--cbm-card-bg, #ffffff); flex-shrink:0;">
                <div style="font-size:0.75rem; color:var(--cbm-text-muted);">
                    Record ID: #{{ $selectedAudit->id }} &bull; Created: {{ $selectedAudit->created_at->format('d/m/Y H:i') }}
                </div>
                <button type="button" wire:click="closeDetail" class="mod-btn-outline" style="padding:0.35rem 1rem; font-size:0.8rem;">
                    Close
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL: ADD SELF AUDIT PLAN                                               --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showPlanModal)
    <div class="cbm-modal-overlay" style="position:fixed; inset:0; background:var(--cbm-overlay-bg, rgba(4,8,20,.70)); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:10000; padding:1.25rem;" wire:click.self="closePlanModal">
        <form wire:submit="savePlan" class="cbm-panel-card cbm-modal-card" style="max-width:560px; width:100%; max-height:90vh; overflow-y:auto; padding:1.5rem !important; border-radius:0.875rem; box-shadow:0 20px 45px rgba(0,0,0,0.45); background:var(--cbm-card-bg, #ffffff) !important; border:1px solid var(--cbm-card-border, #cbd5e1);">
            <h2 style="font-size:1.05rem; font-weight:800; color:var(--cbm-text); margin:0 0 0.25rem;">Add Self Audit Registration Plan</h2>
            <p style="font-size:0.78rem; color:var(--cbm-text-muted); margin:0 0 1rem; line-height:1.45;">
                Schedule one or more aircraft registrations separated by commas or new lines. Double checks across divisions within {{ $doubleCheckWindowDays }} days are detected automatically.
            </p>

            <div class="sa-plan-grid">
                <div>
                    <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Plan Date *</label>
                    <input type="date" wire:model.live="p_plan_date" class="cbm-input-control" style="width:100%;">
                    @error('p_plan_date') <div class="mod-field-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Division *</label>
                    <select wire:model="p_division" class="cbm-select-control" style="width:100%;">
                        @foreach(\App\Models\SelfAuditPlan::DIVISIONS as $divOpt)
                            <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                        @endforeach
                    </select>
                    @error('p_division') <div class="mod-field-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Station *</label>
                    <select wire:model="p_station" class="cbm-select-control" style="width:100%;">
                        @foreach($stationOptions as $staOpt)
                            <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                        @endforeach
                    </select>
                    @error('p_station') <div class="mod-field-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Assigned Inspector</label>
                    <input type="text" wire:model="p_inspector" placeholder="Inspector or PIC Name" class="cbm-input-control" style="width:100%;">
                    @error('p_inspector') <div class="mod-field-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div style="margin-bottom:0.85rem;">
                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Aircraft Registrations *</label>
                <textarea wire:model.live.debounce.350ms="p_registrations" rows="3" placeholder="e.g. PK-LQP, PK-LQR, PK-BKM" class="cbm-input-control" style="width:100%; text-transform:uppercase; font-family:monospace;"></textarea>
                @error('p_registrations') <div class="mod-field-error" style="margin-top:0.3rem;">{{ $message }}</div> @enderror
            </div>

            @if($planPreviewConflicts !== [])
            <div style="margin-bottom:0.9rem; padding:0.75rem 0.9rem; border-radius:0.65rem; background:rgba(245,158,11,0.12); border:1px solid rgba(245,158,11,0.45); font-size:0.76rem; line-height:1.45;">
                <div style="font-weight:800; color:#f59e0b; margin-bottom:0.35rem;">Double Check Warning:</div>
                @foreach($planPreviewConflicts as $regKey => $conflict)
                    <div style="margin-bottom:0.3rem;">
                        <strong style="color:{{ $conflict['has_exact_plan'] ? '#ef4444' : '#f59e0b' }};">{{ $regKey }}</strong>
                        @if($conflict['has_exact_plan'])
                            <span style="color:#ef4444; font-weight:700;"> &mdash; Already scheduled on this exact date</span>
                        @endif
                        @foreach($conflict['plans'] as $cp)
                            <div>&nbsp;&bull; Plan {{ $cp['division'] }} on {{ $cp['plan_date'] }} &bull; {{ $cp['station'] }} &bull; {{ $cp['status'] }}</div>
                        @endforeach
                        @foreach($conflict['audits'] as $ca)
                            <div>&nbsp;&bull; Audit {{ $ca['division'] }} on {{ $ca['plan_date'] }} &bull; {{ $ca['station'] }} &bull; {{ $ca['no_rec'] }}</div>
                        @endforeach
                    </div>
                @endforeach
                <label style="display:flex; align-items:center; gap:0.45rem; margin-top:0.5rem; font-weight:700; cursor:pointer; color:var(--cbm-text);">
                    <input type="checkbox" wire:model="p_allow_recent_overlap">
                    <span>Schedule anyway on a different date within {{ $doubleCheckWindowDays }} days</span>
                </label>
            </div>
            @endif

            <div style="margin-bottom:1rem;">
                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Notes</label>
                <input type="text" wire:model="p_notes" placeholder="Optional notes such as night transit or PI priority" class="cbm-input-control" style="width:100%;">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:0.5rem;">
                <button type="button" wire:click="closePlanModal" class="mod-btn-outline">Cancel</button>
                <button type="submit" class="mod-btn-primary" style="background:#7c3aed; border-color:#6d28d9;" wire:loading.attr="disabled" wire:target="savePlan">
                    <span wire:loading.remove wire:target="savePlan">Save Plan</span>
                    <span wire:loading wire:target="savePlan">Saving...</span>
                </button>
            </div>
        </form>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL: IMPORT MANUAL SELF AUDIT                                          --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showManualImportModal)
    <div class="cbm-modal-overlay" style="position:fixed; inset:0; background:var(--cbm-overlay-bg, rgba(4,8,20,.70)); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:10000; padding:1.25rem;" wire:click.self="$set('showManualImportModal', false)">
        <form wire:submit="importManualSelfAudit" class="cbm-panel-card cbm-modal-card" style="max-width:520px; width:100%; padding:1.5rem !important; border-radius:0.875rem; box-shadow:0 20px 45px rgba(0,0,0,0.45); background:var(--cbm-card-bg, #ffffff) !important; border:1px solid var(--cbm-card-border, #cbd5e1);">
            <h2 style="font-size:1.05rem; font-weight:800; color:var(--cbm-text); margin:0 0 0.35rem;">Import Manual Self Audit</h2>
            <p style="font-size:0.78rem; color:var(--cbm-text-muted); margin:0 0 0.65rem; line-height:1.45;">
                Upload Excel/CSV Self Audit sheets matching the standard 27-column header (or legacy Google Form CSV). Sessions are grouped by <code>NO_REC</code>, synced to <strong>Self Audit Findings</strong>, matched with <strong>QAA</strong>, and mark matching plans as <strong>Done</strong>.
            </p>
            <div style="font-size:0.65rem; color:var(--cbm-text-muted); background:var(--cbm-bg-subtle, rgba(148,163,184,0.1)); border:1px solid var(--cbm-card-border, #cbd5e1); border-radius:0.5rem; padding:0.45rem 0.6rem; margin-bottom:0.85rem; line-height:1.45; word-break:break-word; font-family:monospace;">
                {{ implode(', ', \App\Services\Inspection\SelfAuditManualImporter::STANDARD_HEADERS) }}
            </div>

            <div style="margin-bottom:0.85rem;">
                <button type="button" wire:click="downloadManualTemplate" class="mod-btn-outline" style="font-size:0.76rem; padding:0.35rem 0.75rem;">
                    Download CSV Template
                </button>
            </div>

            <div style="margin-bottom:0.85rem;">
                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Default Division</label>
                <select wire:model="manualImportDivision" class="cbm-select-control" style="width:100%;">
                    @foreach(\App\Models\SelfAuditPlan::DIVISIONS as $divOpt)
                        <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                    @endforeach
                </select>
            </div>

            <div style="margin-bottom:0.5rem;">
                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Excel / CSV File *</label>
                <input type="file" wire:model="manualImportFile" accept=".xlsx,.xls,.csv" class="cbm-input-control" style="width:100%;">
                <div wire:loading wire:target="manualImportFile" style="margin-top:0.4rem; font-size:0.75rem; color:var(--cbm-text-muted);">Uploading file...</div>
                @error('manualImportFile') <div class="mod-field-error" style="margin-top:0.4rem;">{{ $message }}</div> @enderror
            </div>

            <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:1.25rem;">
                <button type="button" wire:click="$set('showManualImportModal', false)" class="mod-btn-outline">Cancel</button>
                <button type="submit" class="mod-btn-primary" style="background:#059669; border-color:#047857;" wire:loading.attr="disabled" wire:target="manualImportFile, importManualSelfAudit">
                    <span wire:loading.remove wire:target="importManualSelfAudit">Upload &amp; Import</span>
                    <span wire:loading wire:target="importManualSelfAudit">Importing...</span>
                </button>
            </div>
        </form>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL: IMPORT ICT PI                                                     --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showImportModal)
    <div class="cbm-modal-overlay" style="position:fixed; inset:0; background:var(--cbm-overlay-bg, rgba(4,8,20,.70)); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:10000; padding:1.25rem;" wire:click.self="$set('showImportModal', false)">
        <form wire:submit="importPi" class="cbm-panel-card cbm-modal-card" style="max-width:480px; width:100%; padding:1.5rem !important; border-radius:0.875rem; box-shadow:0 20px 45px rgba(0,0,0,0.45); background:var(--cbm-card-bg, #ffffff) !important; border:1px solid var(--cbm-card-border, #cbd5e1);">
            <h2 style="font-size:1.05rem; font-weight:800; color:var(--cbm-text); margin:0 0 0.35rem;">Import ICT PI</h2>
            <p style="font-size:0.78rem; color:var(--cbm-text-muted); margin:0 0 1rem; line-height:1.45;">Only the sheet with DEFER and NO_DOC columns is read. Findings go to ICT Findings PI, and document columns are filled from the Daily Report.</p>
            <input type="file" wire:model="importFile" accept=".xlsx,.xls,.csv" class="cbm-input-control" style="width:100%;">
            <div wire:loading wire:target="importFile" style="margin-top:0.5rem; font-size:0.75rem; color:var(--cbm-text-muted);">Uploading file...</div>
            @error('importFile') <div class="mod-field-error" style="margin-top:0.5rem;">{{ $message }}</div> @enderror
            <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:1.25rem;">
                <button type="button" wire:click="$set('showImportModal', false)" class="mod-btn-outline">Cancel</button>
                <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="importFile, importPi">
                    <span wire:loading.remove wire:target="importPi">Upload &amp; Import</span>
                    <span wire:loading wire:target="importPi">Importing...</span>
                </button>
            </div>
        </form>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL: CLOSE FINDING & UPLOAD OPEN / CLOSED EVIDENCE                     --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showEvidenceModal && $evidenceDefect)
    @php $evAudit = $evidenceDefect->selfAudit; @endphp
    <div class="cbm-modal-overlay" style="position:fixed; inset:0; background:var(--cbm-overlay-bg, rgba(4,8,20,.72)); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:10030; padding:1.25rem;" wire:click.self="closeEvidenceModal">
        <form wire:submit="saveDefectEvidence" class="cbm-panel-card cbm-modal-card" style="max-width:600px; width:100%; max-height:90vh; overflow-y:auto; padding:1.35rem !important; border-radius:0.875rem; box-shadow:0 24px 48px rgba(0,0,0,0.5); background:var(--cbm-card-bg, #ffffff) !important; border:1px solid var(--cbm-card-border, #cbd5e1);">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.75rem; margin-bottom:0.85rem;">
                <div>
                    <h2 style="font-size:1.05rem; font-weight:800; color:var(--cbm-text); margin:0;">
                        {{ $evidenceMarkClosed && ! $evidenceDefect->is_closed ? 'Close Finding & Evidence' : 'Finding Evidence Photos' }}
                    </h2>
                    <div style="font-size:0.76rem; color:var(--cbm-text-muted); margin-top:0.2rem;">
                        {{ $evidenceDefect->no_finding }} &bull; {{ $evAudit?->audit_target_label ?? '-' }} &bull; {{ $evAudit?->station ?? '-' }}
                    </div>
                </div>
                <button type="button" wire:click="closeEvidenceModal" style="background:none; border:none; font-size:1.25rem; color:var(--cbm-text-muted); cursor:pointer; padding:0.15rem 0.4rem; line-height:1;">&times;</button>
            </div>

            <div style="padding:0.65rem 0.85rem; border-radius:8px; background:var(--cbm-bg-subtle, rgba(148,163,200,0.08)); border:1px solid var(--cbm-card-border); font-size:0.8rem; color:var(--cbm-text); margin-bottom:1rem;">
                {{ $evidenceDefect->defect_description }}
            </div>

            <div class="sa-plan-grid" style="margin-bottom:0.9rem;">
                <div style="padding:0.75rem; border-radius:8px; border:1px solid rgba(2,132,199,0.3); background:rgba(2,132,199,0.04);">
                    <label style="display:block; font-size:0.74rem; font-weight:800; color:#0284c7; margin-bottom:0.4rem;">Open Evidence Photo</label>
                    @if($evidenceDefect->photo_path)
                    <div style="margin-bottom:0.5rem;">
                        <button type="button" wire:click="openDefectPhoto({{ $evidenceDefect->id }}, 'open')" style="background:none; border:1px solid rgba(2,132,199,0.35); border-radius:6px; padding:0.25rem; cursor:pointer; display:inline-flex; align-items:center; gap:0.4rem; font-size:0.72rem; color:#0284c7; font-weight:700;">
                            <img src="{{ route('modules.inspection.self-audit.defect-photo', $evidenceDefect->id, false) }}" alt="Open Evidence" style="width:44px; height:44px; object-fit:cover; border-radius:4px;">
                            <span>View Photo</span>
                        </button>
                    </div>
                    @endif
                    <input type="file" wire:model="openEvidencePhoto" accept="image/*" style="width:100%; font-size:0.74rem; color:var(--cbm-text-muted);">
                    <div wire:loading wire:target="openEvidencePhoto" style="margin-top:0.35rem; font-size:0.72rem; font-weight:700; color:#0284c7;">Uploading open photo...</div>
                    @error('openEvidencePhoto') <div class="mod-field-error" style="margin-top:0.3rem;">{{ $message }}</div> @enderror
                    @php
                        $tmpOpenUrl = null;
                        if ($openEvidencePhoto) {
                            try {
                                $tmpOpenUrl = method_exists($openEvidencePhoto, 'temporaryUrl') ? $openEvidencePhoto->temporaryUrl() : null;
                            } catch (\Throwable) {
                                $tmpOpenUrl = null;
                            }
                        }
                    @endphp
                    @if($openEvidencePhoto)
                    <div style="margin-top:0.45rem; display:flex; align-items:center; gap:0.45rem;">
                        @if($tmpOpenUrl)
                        <img src="{{ $tmpOpenUrl }}" alt="Open Preview" style="width:48px; height:48px; object-fit:cover; border-radius:6px;">
                        @endif
                        <span style="font-size:0.7rem; font-weight:700; color:#10b981;">Ready</span>
                    </div>
                    @endif
                </div>

                <div style="padding:0.75rem; border-radius:8px; border:1px solid rgba(16,185,129,0.35); background:rgba(16,185,129,0.05);">
                    <label style="display:block; font-size:0.74rem; font-weight:800; color:#10b981; margin-bottom:0.4rem;">Closed Evidence Photo</label>
                    @if($evidenceDefect->closed_photo_path)
                    <div style="margin-bottom:0.5rem;">
                        <button type="button" wire:click="openDefectPhoto({{ $evidenceDefect->id }}, 'closed')" style="background:none; border:1px solid rgba(16,185,129,0.4); border-radius:6px; padding:0.25rem; cursor:pointer; display:inline-flex; align-items:center; gap:0.4rem; font-size:0.72rem; color:#10b981; font-weight:700;">
                            <img src="{{ route('modules.inspection.self-audit.defect-photo', ['defect' => $evidenceDefect->id, 'type' => 'closed'], false) }}" alt="Closed Evidence" style="width:44px; height:44px; object-fit:cover; border-radius:4px;">
                            <span>Closed Photo</span>
                        </button>
                    </div>
                    @endif
                    <input type="file" wire:model="closedEvidencePhoto" accept="image/*" style="width:100%; font-size:0.74rem; color:var(--cbm-text-muted);">
                    <div wire:loading wire:target="closedEvidencePhoto" style="margin-top:0.35rem; font-size:0.72rem; font-weight:700; color:#10b981;">Uploading closed photo...</div>
                    @error('closedEvidencePhoto') <div class="mod-field-error" style="margin-top:0.3rem;">{{ $message }}</div> @enderror
                    @php
                        $tmpClosedUrl = null;
                        if ($closedEvidencePhoto) {
                            try {
                                $tmpClosedUrl = method_exists($closedEvidencePhoto, 'temporaryUrl') ? $closedEvidencePhoto->temporaryUrl() : null;
                            } catch (\Throwable) {
                                $tmpClosedUrl = null;
                            }
                        }
                    @endphp
                    @if($closedEvidencePhoto)
                    <div style="margin-top:0.45rem; display:flex; align-items:center; gap:0.45rem;">
                        @if($tmpClosedUrl)
                        <img src="{{ $tmpClosedUrl }}" alt="Closed Preview" style="width:48px; height:48px; object-fit:cover; border-radius:6px;">
                        @endif
                        <span style="font-size:0.7rem; font-weight:700; color:#10b981;">Ready</span>
                    </div>
                    @endif
                </div>
            </div>

            <div style="margin-bottom:1rem;">
                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Closing Remarks</label>
                <textarea wire:model="evidenceClosingRemarks" rows="2" placeholder="Rectification notes or clearance summary..." class="cbm-input-control" style="width:100%; resize:vertical;"></textarea>
                @error('evidenceClosingRemarks') <div class="mod-field-error">{{ $message }}</div> @enderror
            </div>

            <div style="display:flex; justify-content:flex-end; gap:0.5rem;">
                <button type="button" wire:click="closeEvidenceModal" class="mod-btn-outline">Cancel</button>
                <button type="submit"
                        class="mod-btn-primary"
                        style="background:#059669; border-color:#047857;"
                        wire:loading.attr="disabled"
                        wire:target="openEvidencePhoto, closedEvidencePhoto, saveDefectEvidence">
                    <span wire:loading.remove wire:target="saveDefectEvidence">
                        {{ $evidenceMarkClosed && ! $evidenceDefect->is_closed ? 'Save & Close Finding' : 'Save Evidence' }}
                    </span>
                    <span wire:loading wire:target="saveDefectEvidence">Saving...</span>
                </button>
            </div>
        </form>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL: EVIDENCE PHOTO LIGHTBOX                                           --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($previewPhotoUrl)
    <div style="position:fixed; inset:0; background:rgba(0,0,0,0.88); backdrop-filter:blur(6px); display:flex; align-items:center; justify-content:center; z-index:10050; padding:0.75rem;" wire:click.self="closePhotoPreview">
        <div style="background:var(--cbm-surface-high, #2C2B33); border:1px solid var(--cbm-card-border, #34333C); border-radius:12px; padding:0.85rem; width:min(96vw, 760px); max-height:92vh; display:flex; flex-direction:column; gap:0.75rem; box-shadow:0 25px 50px rgba(0,0,0,0.7);">
            <div style="display:flex; justify-content:space-between; width:100%; align-items:center; gap:0.5rem;">
                <span style="color:#ffffff; font-weight:800; font-size:0.9rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">Evidence Photo &mdash; {{ $previewPhotoTitle }}</span>
                <button type="button"
                        wire:click="closePhotoPreview"
                        aria-label="Close photo preview"
                        style="width:44px; height:44px; flex-shrink:0; display:inline-flex; align-items:center; justify-content:center; border-radius:8px; background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); color:#ffffff; font-size:1.35rem; font-weight:700; cursor:pointer;">&times;</button>
            </div>
            <div style="display:flex; align-items:center; justify-content:center; width:100%; min-height:180px; max-height:70vh; overflow:hidden; background:rgba(0,0,0,0.35); border-radius:8px;">
                <img src="{{ $previewPhotoUrl }}" alt="Evidence Photo" style="width:100%; max-height:70vh; object-fit:contain; border-radius:8px; display:block;">
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                <a href="{{ $previewPhotoUrl }}"
                   target="_blank"
                   rel="noopener"
                   class="mod-btn-outline"
                   style="color:#ffffff; border-color:rgba(255,255,255,0.28); background:rgba(255,255,255,0.08); text-decoration:none; font-size:0.78rem; padding:0.45rem 0.85rem;">
                    Open Full Size
                </a>
                <button type="button"
                        wire:click="closePhotoPreview"
                        class="mod-btn-outline"
                        style="color:#ffffff; border-color:rgba(255,255,255,0.28); background:rgba(255,255,255,0.08); font-size:0.78rem; padding:0.45rem 0.95rem;">
                    Close
                </button>
            </div>
        </div>
    </div>
    @endif
</div>
