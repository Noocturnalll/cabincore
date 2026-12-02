<div class="cbm-page-container">
    {{-- Tabel detail: kolom wrap dan lebar tetap, tanpa nowrap bawaan .mod-table --}}
    <style>
        .sa-detail-table.mod-table { min-width: 760px; table-layout: fixed; font-size: .78rem; }
        .sa-detail-table.mod-table thead th { position: static; padding: .55rem .65rem; white-space: normal; vertical-align: bottom; line-height: 1.25; letter-spacing: .05em; }
        .sa-detail-table.mod-table tbody td { padding: .6rem .65rem; white-space: normal; overflow-wrap: anywhere; vertical-align: top; }
        .sa-detail-table.mod-table tbody td:last-child { background: transparent; }
        .sa-detail-table.mod-table thead th:last-child { box-shadow: inset 0 -2px 0 var(--cbm-divider) !important; }
        .sa-detail-table.mod-table tbody td.sa-detail-nowrap, .sa-detail-nowrap { white-space: nowrap; overflow-wrap: normal; }
        .sa-detail-table.mod-table tfoot td { padding: .55rem .65rem; font-weight: 800; color: var(--cbm-text); border-top: 2px solid var(--cbm-divider); }
        .sa-detail-clamp { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    </style>

    {{-- Header --}}
    <div class="mod-header" style="margin-bottom: 1.25rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-green">
                Inspection &bull; Cabin &amp; Aircraft Readiness
            </span>
            <h1 class="mod-title" style="margin-top: 0.25rem;">Self Audit</h1>
            <p class="mod-subtitle">Aircraft readiness checklist, defect logging, and automatic ICT finding synchronization.</p>
        </div>
        <div class="mod-actions" style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
            <button type="button"
                    wire:click="$set('showManualImportModal', true)"
                    class="mod-btn-outline"
                    style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight:700; border-color:rgba(16,185,129,0.45); color:#10b981;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 12 15 15"/></svg>
                Import GForm / Manual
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
                    wire:click="setTab('form')"
                    class="mod-btn-primary"
                    style="background: #059669; border-color: #047857; display: inline-flex; align-items: center; gap: 0.4rem; font-weight:700;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1.1rem; height: 1.1rem;">
                    <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
                </svg>
                New Self Audit
            </button>
        </div>
    </div>

    {{-- Flash Message Notification --}}
    @if(session()->has('message'))
    <div style="margin-bottom:1.25rem; padding:0.85rem 1.25rem; border-radius:0.75rem; background:rgba(16,185,129,0.12); border:1px solid rgba(16,185,129,0.3); color:#10b981; font-weight:700; font-size:0.85rem; display:flex; align-items:center; justify-content:space-between;">
        <div style="display:flex; align-items:center; gap:0.6rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <span>{{ session('message') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" style="background:transparent; border:none; color:inherit; cursor:pointer; font-size:1.1rem;">&times;</button>
    </div>
    @endif

    {{-- Stats Cards (4 Cards) --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
        <div class="cbm-card" style="padding: 1.15rem; border-radius: 0.75rem; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg);">
            <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text-muted);">Audits This Month</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.25rem;">{{ $stats['total_audits_month'] }} <span style="font-size: 0.82rem; font-weight:600; color:var(--cbm-text-muted);">Records</span></div>
            <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.35rem;">All-Time Total: {{ $stats['total_audits_all'] }} Audits</div>
        </div>
        <div class="cbm-card cbm-stat-card-green" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Pass Rate</div>
            <div class="stat-value">{{ $stats['pass_rate'] }}</div>
            <div class="stat-sub">Zero Defect Compliance</div>
        </div>
        <div class="cbm-card {{ $stats['open_findings'] > 0 ? 'cbm-stat-card-amber' : 'cbm-stat-card-green' }}" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">ICT Findings</div>
            <div class="stat-value">{{ $stats['total_findings'] }} <span style="font-size: 0.82rem; font-weight:600; color:var(--cbm-text-muted);">Findings</span></div>
            <div class="stat-sub">{{ $stats['open_findings'] }} Open &bull; {{ $stats['total_findings'] - $stats['open_findings'] }} Closed</div>
        </div>
        <div class="cbm-card cbm-stat-card-blue" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Active Inspectors</div>
            <div class="stat-value">{{ $stats['active_technicians'] }}</div>
            <div class="stat-sub">All Stations</div>
        </div>
    </div>

    {{-- Multi-Division Readiness Strip (Antisipasi Quality Inspection Feb 2027) --}}
    @php
        $divBadgeMeta = [
            'CBM' => ['label' => 'CBM', 'color' => '#38bdf8', 'bg' => 'rgba(56,189,248,0.12)', 'border' => 'rgba(56,189,248,0.35)'],
            'PAINTING' => ['label' => 'PAINTING', 'color' => '#f59e0b', 'bg' => 'rgba(245,158,11,0.12)', 'border' => 'rgba(245,158,11,0.35)'],
            'AIEC' => ['label' => 'AIEC', 'color' => '#10b981', 'bg' => 'rgba(16,185,129,0.12)', 'border' => 'rgba(16,185,129,0.35)'],
            'PI' => ['label' => 'PI', 'color' => '#a855f7', 'bg' => 'rgba(168,85,247,0.12)', 'border' => 'rgba(168,85,247,0.35)'],
        ];
    @endphp
    <div style="margin-bottom: 1.25rem; padding: 0.9rem 1.1rem; border-radius: 0.75rem; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg); display: flex; flex-direction: column; gap: 0.75rem;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
            <div>
                <div style="font-size:0.78rem; font-weight:800; color:var(--cbm-text); text-transform:uppercase; letter-spacing:0.04em;">
                    Kesiapan Self Audit Multi-Divisi &bull; Target Quality Inspection Feb 2027
                </div>
                <div style="font-size:0.73rem; color:var(--cbm-text-muted); margin-top:0.15rem;">
                    Armada tercakup Self Audit: <strong>{{ $readiness['unique_audited_fleet'] }}</strong> / {{ $readiness['active_fleet_total'] }} pesawat aktif (<strong>{{ $readiness['fleet_coverage_pct'] }}%</strong>)
                    @if(($readiness['qaa_overlap']['total'] ?? 0) > 0)
                        &middot; Pre-Found vs Quality (QAA): <strong style="color:#10b981;">{{ $readiness['qaa_overlap']['also_found'] }}/{{ $readiness['qaa_overlap']['total'] }} ({{ $readiness['qaa_overlap']['percent'] }}%)</strong>
                    @endif
                </div>
            </div>
            <button type="button" wire:click="setTab('plan')" class="mod-action-btn" style="font-size:0.76rem; padding:0.35rem 0.75rem;">
                Kelola Plan Registrasi PI ({{ $planStats['pi_planned'] }} Planned)
            </button>
        </div>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(175px, 1fr)); gap:0.65rem;">
            @foreach($divBadgeMeta as $divKey => $meta)
                @php $dStat = $readiness['divisions'][$divKey] ?? ['audits' => 0, 'unique_aircraft' => 0, 'findings' => 0, 'open_findings' => 0, 'planned' => 0]; @endphp
                <button type="button"
                        wire:click="$set('divisionFilter', '{{ $divisionFilter === $divKey ? '' : $divKey }}')"
                        style="text-align:left; cursor:pointer; padding:0.6rem 0.8rem; border-radius:0.6rem; border:1px solid {{ $divisionFilter === $divKey ? $meta['color'] : $meta['border'] }}; background:{{ $divisionFilter === $divKey ? $meta['bg'] : 'transparent' }}; transition:all .15s ease;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-size:0.75rem; font-weight:800; color:{{ $meta['color'] }};">{{ $meta['label'] }}</span>
                        <span style="font-size:0.7rem; font-weight:700; color:var(--cbm-text-muted);">{{ $dStat['unique_aircraft'] }} A/C</span>
                    </div>
                    <div style="font-size:0.8rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ $dStat['audits'] }} Audit &middot; {{ $dStat['findings'] }} Finding
                    </div>
                    <div style="font-size:0.7rem; color:var(--cbm-text-muted); margin-top:0.1rem;">
                        {{ $dStat['open_findings'] }} Open &bull; {{ $dStat['planned'] }} Planned
                    </div>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Main Container Card --}}
    <div class="mod-card mod-card-accent-green">
        {{-- Navigation Tabs --}}
        <div class="cbm-tabs" style="padding: 0.75rem 1.25rem 0; border-bottom: 1px solid var(--cbm-divider); display: flex; gap: 0.5rem; overflow-x: auto;">
            <button type="button"
                    wire:click="setTab('history')"
                    class="cbm-tab {{ $activeTab === 'history' ? 'active' : '' }}"
                    style="display:inline-flex; align-items:center; gap:0.45rem; cursor:pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>Self Audit History</span>
                <span class="cbm-tab-count">{{ $audits->total() }}</span>
            </button>

            <button type="button"
                    wire:click="setTab('defects')"
                    class="cbm-tab {{ $activeTab === 'defects' ? 'active' : '' }}"
                    style="display:inline-flex; align-items:center; gap:0.45rem; cursor:pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                <span>ICT Findings (Self Audit)</span>
                @if($stats['open_findings'] > 0)
                <span style="background:#ef4444; color:#fff; border-radius:10px; font-size:0.68rem; font-weight:800; padding:0.1rem 0.45rem;">
                    {{ $stats['open_findings'] }} Open
                </span>
                @endif
            </button>

            <button type="button"
                    wire:click="setTab('plan')"
                    class="cbm-tab {{ $activeTab === 'plan' ? 'active' : '' }}"
                    style="display:inline-flex; align-items:center; gap:0.45rem; cursor:pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <span>Self Audit Plan (PI)</span>
                <span class="cbm-tab-count" style="{{ $planStats['planned'] > 0 ? 'background:rgba(168,85,247,0.2);color:#a855f7;' : '' }}">{{ $planStats['planned'] }}</span>
            </button>

            <button type="button"
                    wire:click="setTab('summary')"
                    class="cbm-tab {{ $activeTab === 'summary' ? 'active' : '' }}"
                    style="display:inline-flex; align-items:center; gap:0.45rem; cursor:pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M3 15h18"/><path d="M9 3v18"/><path d="M15 3v18"/></svg>
                <span>Summary Finding (Cluster DE)</span>
                <span style="background: {{ ($summaryMatrix['grand_total'] ?? 0) > 0 ? '#dc2626' : '#64748b' }}; color:#fff; font-size:0.68rem; font-weight:800; padding:0.1rem 0.45rem; border-radius:999px;">
                    {{ number_format((int) ($summaryMatrix['grand_total'] ?? 0)) }}
                </span>
            </button>

            <button type="button"
                    wire:click="setTab('form')"
                    class="cbm-tab {{ $activeTab === 'form' ? 'active' : '' }}"
                    style="display:inline-flex; align-items:center; gap:0.45rem; cursor:pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                <span>Input Self Audit</span>
            </button>
        </div>

        {{-- ════════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 1: RIWAYAT SELF AUDIT                                             --}}
        {{-- ════════════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'history')
        <div>
            {{-- Toolbar Filter & Search --}}
            <div class="mod-toolbar">
                <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center;">
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Search No. Rec, Periode, AC Reg, Station, Inspector..."
                           class="cbm-input-control"
                           style="min-width: 260px;">

                    <select wire:model.live="divisionFilter" class="cbm-select-control">
                        <option value="">All Divisions</option>
                        @foreach(\App\Models\SelfAuditPlan::DIVISIONS as $divOpt)
                            <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="stationFilter" class="cbm-select-control">
                        <option value="">All Stations</option>
                        @foreach($stationOptions as $staOpt)
                            <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="providerFilter" class="cbm-select-control">
                        <option value="">All Airlines (AOC)</option>
                        @foreach(\App\Models\Aoc::activeOptions() as $aocCode => $aocName)
                            <option value="{{ $aocCode }}">{{ $aocName }} ({{ $aocCode }})</option>
                        @endforeach
                    </select>

                    <select wire:model.live="statusFilter" class="cbm-select-control">
                        <option value="">All Status</option>
                        <option value="Passed">Passed (Zero Defect)</option>
                        <option value="Defect Found">Defect Found</option>
                        <option value="Resolved">Resolved</option>
                    </select>

                    @if($search || $divisionFilter || $stationFilter || $providerFilter || $statusFilter || $dateStart || $dateEnd)
                    <button type="button"
                            wire:click="resetFilters"
                            style="background:transparent; border:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); padding:0.4rem 0.75rem; border-radius:6px; font-size:0.8rem; cursor:pointer;">
                        Reset
                    </button>
                    @endif
                </div>

                <div style="font-size: 0.8rem; color: var(--cbm-text-muted);">
                    Showing <strong>{{ $audits->total() }}</strong> Self Audit records
                </div>
            </div>

            {{-- Table Riwayat --}}
            <div class="mod-table-wrap">
                <table class="mod-table capacity-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">NO</th>
                            <th>NO_REC</th>
                            <th>PERIODE</th>
                            <th>PERFORM_DATE</th>
                            <th>SCHEDULE_TYPE</th>
                            <th>PROVIDER</th>
                            <th>AC</th>
                            <th>STATION</th>
                            <th>INSPECTOR</th>
                            <th style="text-align:center;">SAT / UN</th>
                            <th style="text-align:center;">TOTAL_FINDING</th>
                            <th style="text-align:center;">SCORE</th>
                            <th>STATUS</th>
                            <th style="text-align:center;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($audits as $index => $a)
                            <tr wire:key="audit-row-{{ $a->id }}">
                                <td>{{ $audits->firstItem() + $index }}</td>
                                <td style="font-weight: 800; color: var(--cbm-blue);">{{ $a->no_rec }}</td>
                                <td style="white-space:nowrap; font-weight:700;">{{ $a->periode ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ \Carbon\Carbon::parse($a->plan_date)->format('d M Y') }}</td>
                                <td>
                                    @php
                                        $rowDiv = strtoupper(trim((string) ($a->schedule_type ?: 'CBM')));
                                        $dm = $divBadgeMeta[$rowDiv] ?? ['color' => '#94a3b8', 'bg' => 'rgba(148,163,184,0.14)', 'border' => 'rgba(148,163,184,0.3)'];
                                    @endphp
                                    <span style="display:inline-block; font-weight:800; font-size:0.72rem; padding:0.15rem 0.5rem; border-radius:999px; color:{{ $dm['color'] }}; background:{{ $dm['bg'] }}; border:1px solid {{ $dm['border'] }};">
                                        {{ $rowDiv }}
                                    </span>
                                </td>
                                <td style="font-weight: 800;">{{ $a->provider }}</td>
                                <td>
                                    @if($a->ac_reg)
                                    <span style="font-weight: 700; color: #38bdf8; background: rgba(56,189,248,0.12); padding: 0.15rem 0.45rem; border-radius: 4px; font-size: 0.75rem;">
                                        {{ $a->ac_reg }}
                                    </span>
                                    @else
                                    -
                                    @endif
                                </td>
                                <td>
                                    <span style="font-weight: 800;">{{ $a->station }}</span>
                                </td>
                                <td>
                                    <div style="font-weight: 600;">{{ $a->inspector_name }}</div>
                                    @if($a->inspector_id)
                                    <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">ID: {{ $a->inspector_id }}</div>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    <span style="display:inline-flex; align-items:center; gap:0.35rem;">
                                        <span style="background:rgba(16,185,129,0.2); color:#10b981; font-weight:800; font-size:0.72rem; padding:0.15rem 0.5rem; border-radius:999px;">
                                            {{ $a->total_sat }} SAT
                                        </span>
                                        @if($a->total_un > 0)
                                        <span style="background:rgba(239,68,68,0.2); color:#ef4444; font-weight:800; font-size:0.72rem; padding:0.15rem 0.5rem; border-radius:999px;">
                                            {{ $a->total_un }} UN
                                        </span>
                                        @endif
                                    </span>
                                </td>
                                <td style="text-align:center;">
                                    @if($a->total_published_findings > 0)
                                    <span style="background:rgba(245,158,11,0.2); color:#f59e0b; border:1px solid rgba(245,158,11,0.3); font-weight:800; font-size:0.75rem; padding:0.15rem 0.55rem; border-radius:6px;">
                                        {{ $a->total_published_findings }} Finding
                                    </span>
                                    @else
                                    <span style="color:var(--cbm-text-muted); font-size:0.75rem;">0</span>
                                    @endif
                                </td>
                                <td style="text-align:center; font-weight:800; color: {{ $a->score >= 90 ? '#10b981' : ($a->score >= 75 ? '#f59e0b' : '#ef4444') }};">
                                    {{ number_format($a->score, 2) }}%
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
                                                wire:confirm="Are you sure you want to delete Self Audit #{{ $a->no_rec }}?"
                                                title="Delete Audit"
                                                style="padding:0.35rem 0.5rem; font-size:0.78rem; border-radius:6px; border:1px solid rgba(239,68,68,0.3); background:rgba(239,68,68,0.08); color:#ef4444; cursor:pointer;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" style="padding: 3rem; text-align: center; color: var(--cbm-text-muted);">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin: 0 auto 0.75rem; opacity: 0.5;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                    <div>Belum ada data Self Audit yang cocok dengan filter pencarian.</div>
                                    <button type="button" wire:click="setTab('form')" class="mod-btn-primary" style="margin-top: 1rem; font-size: 0.8rem; padding: 0.4rem 1rem;">
                                        Mulai Input Self Audit Sekarang
                                    </button>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($audits->hasPages())
            <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--cbm-divider);">
                {{ $audits->links() }}
            </div>
            @endif
        </div>
        @endif

        {{-- ════════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 2: LOG FINDING ICT DARI SELF AUDIT                               --}}
        {{-- ════════════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'defects')
        <div>
            <div class="mod-toolbar">
                <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center;">
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Search No. Finding, Defect Description, AC Reg..."
                           class="cbm-input-control"
                           style="min-width: 280px;">

                    <select wire:model.live="divisionFilter" class="cbm-select-control">
                        <option value="">All Divisions</option>
                        @foreach(\App\Models\SelfAuditPlan::DIVISIONS as $divOpt)
                            <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="statusFilter" class="cbm-select-control">
                        <option value="">All Status</option>
                        <option value="Open">Status: Open</option>
                        <option value="Closed">Status: Closed</option>
                    </select>
                </div>
                <div style="font-size:0.8rem; color:var(--cbm-text-muted);">
                    Automatic Synchronization with CML / NSRDI &amp; AC Surveillance
                </div>
            </div>

            <div class="mod-table-wrap">
                <table class="mod-table capacity-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">NO</th>
                            <th>NO_REC</th>
                            <th>FINDING_NO</th>
                            <th>PERIODE</th>
                            <th>PERFORM_DATE</th>
                            <th>PROVIDER</th>
                            <th>AC</th>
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
                            <th style="text-align:center;">PHOTO</th>
                            <th style="text-align:center;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($defectFindings as $index => $def)
                            @php
                                $ict = $def->ictFinding;
                                $hasPeakDoc = $ict?->hasPeakDocument() ?? false;
                            @endphp
                            <tr wire:key="defect-log-{{ $def->id }}">
                                <td>{{ $defectFindings->firstItem() + $index }}</td>
                                <td>{{ $def->selfAudit?->no_rec ?? '-' }}</td>
                                <td style="font-weight: 800; color: #f59e0b; white-space:nowrap;">{{ $def->no_finding }}</td>
                                <td style="white-space:nowrap;">{{ $def->selfAudit?->periode ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ $def->selfAudit?->plan_date?->format('d M Y') ?? '-' }}</td>
                                <td>{{ $def->selfAudit?->provider ?? '-' }}</td>
                                <td style="font-weight:800; color:#38bdf8;">{{ $def->selfAudit?->ac_reg ?: '-' }}</td>
                                <td>{{ $def->selfAudit?->station ?? '-' }}</td>
                                <td style="white-space:nowrap;" title="{{ $def->checkpoint_title }}">{{ $def->selfAudit?->items->firstWhere('category_code', $def->category_code)?->category_name ?? $def->category_code }} (Item {{ $def->item_no }})</td>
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
                                @if($ict)
                                    @include('livewire.partials.ict-doc-cells', ['finding' => $ict])
                                @else
                                    <td>-</td><td>-</td><td>-</td><td>-</td><td>-</td>
                                @endif
                                <td style="text-align:center;">
                                    @if($def->photo_path)
                                    <button type="button"
                                            wire:click="openDefectPhoto({{ $def->id }})"
                                            style="background:none; border:none; cursor:pointer; color:var(--cbm-blue); display:inline-flex; align-items:center; gap:0.25rem; font-size:0.75rem;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                        <span>Photo</span>
                                    </button>
                                    @else
                                    <span style="color:var(--cbm-text-muted); font-size:0.75rem;">-</span>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    <button type="button"
                                            wire:click="toggleDefectStatus({{ $def->id }})"
                                            class="mod-btn-outline"
                                            style="padding:0.3rem 0.6rem; font-size:0.72rem;">
                                        {{ $def->is_closed ? 'Reopen' : 'Close' }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="19" style="padding: 2.5rem; text-align: center; color: var(--cbm-text-muted);">
                                    No ICT findings found for Self Audit.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($defectFindings->hasPages())
            <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--cbm-divider);">
                {{ $defectFindings->links() }}
            </div>
            @endif
        </div>
        @endif

        {{-- ════════════════════════════════════════════════════════════════════ --}}
        {{-- ════════════════════════════════════════════════════════════════════ --}}
        {{-- TAB PLAN: SELF AUDIT PLAN REGISTRASI (PI & ANTI-DOUBLE CHECK)        --}}
        {{-- ════════════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'plan')
        <div>
            <div style="padding:0.85rem 1.25rem; background:rgba(168,85,247,0.08); border-bottom:1px solid var(--cbm-divider); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
                <div style="font-size:0.8rem; color:var(--cbm-text); line-height:1.45;">
                    <strong style="color:#a855f7;">Anti-Double Check Registrasi (±{{ $doubleCheckWindowDays }} Hari):</strong>
                    Sistem otomatis memeriksa jadwal plan &amp; riwayat Self Audit lintas divisi (<strong>PI, CBM, PAINTING, AIEC</strong>) agar pesawat yang sama tidak diperiksa ganda.
                    Saat Self Audit pada registrasi terkait disimpan, status Plan otomatis berubah menjadi <strong>Done</strong>.
                </div>
                <button type="button" wire:click="openPlanModal" class="mod-btn-primary" style="background:#7c3aed; border-color:#6d28d9; font-weight:700; display:inline-flex; align-items:center; gap:0.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/></svg>
                    Tambah Plan Registrasi
                </button>
            </div>

            <div class="mod-toolbar">
                <div style="display:flex; gap:0.65rem; flex-wrap:wrap; align-items:center;">
                    <input type="text"
                           wire:model.live.debounce.300ms="planSearch"
                           placeholder="Cari Registrasi (PK-...), Station, Inspector..."
                           class="cbm-input-control"
                           style="min-width:230px;">

                    <select wire:model.live="planDivisionFilter" class="cbm-select-control">
                        <option value="">All Divisions</option>
                        @foreach(\App\Models\SelfAuditPlan::DIVISIONS as $divOpt)
                            <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="planStationFilter" class="cbm-select-control">
                        <option value="">All Stations</option>
                        @foreach($stationOptions as $staOpt)
                            <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="planStatusFilter" class="cbm-select-control">
                        <option value="">All Status</option>
                        <option value="Planned">Planned ({{ $planStats['planned'] }})</option>
                        <option value="Done">Done ({{ $planStats['done'] }})</option>
                        <option value="Cancelled">Cancelled ({{ $planStats['cancelled'] }})</option>
                    </select>

                    <input type="date" wire:model.live="planDateFrom" class="cbm-input-control" title="Dari Tanggal">
                    <input type="date" wire:model.live="planDateTo" class="cbm-input-control" title="Sampai Tanggal">

                    @if($planSearch || $planDivisionFilter || $planStationFilter || $planStatusFilter || $planDateFrom || $planDateTo)
                        <button type="button" wire:click="resetPlanFilters" class="mod-action-btn" style="font-size:0.78rem;">Reset</button>
                    @endif
                </div>
                <div style="font-size:0.8rem; color:var(--cbm-text-muted);">
                    <strong>{{ $plans->total() }}</strong> jadwal plan
                </div>
            </div>

            <div class="mod-table-wrap">
                <table class="mod-table capacity-table">
                    <thead>
                        <tr>
                            <th style="width:50px;">NO</th>
                            <th>PLAN DATE</th>
                            <th>DIVISI</th>
                            <th>AC REG</th>
                            <th>AOC</th>
                            <th>STATION</th>
                            <th>ASSIGNED INSPECTOR</th>
                            <th>STATUS</th>
                            <th>HASIL AUDIT</th>
                            <th>NOTES</th>
                            <th style="text-align:right;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($plans as $idx => $plan)
                            @php
                                $pDiv = strtoupper((string) $plan->division);
                                $pdm = $divBadgeMeta[$pDiv] ?? ['color' => '#94a3b8', 'bg' => 'rgba(148,163,184,0.14)', 'border' => 'rgba(148,163,184,0.3)'];
                            @endphp
                            <tr wire:key="plan-row-{{ $plan->id }}">
                                <td>{{ $plans->firstItem() + $idx }}</td>
                                <td style="white-space:nowrap; font-weight:700;">{{ $plan->plan_date ? $plan->plan_date->format('d M Y') : '-' }}</td>
                                <td>
                                    <span style="display:inline-block; font-weight:800; font-size:0.72rem; padding:0.15rem 0.5rem; border-radius:999px; color:{{ $pdm['color'] }}; background:{{ $pdm['bg'] }}; border:1px solid {{ $pdm['border'] }};">
                                        {{ $pDiv }}
                                    </span>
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
                                        <span class="mod-badge-progress" style="background:rgba(168,85,247,0.16); color:#a855f7; border-color:rgba(168,85,247,0.35);"><span class="mod-badge-dot" style="background:#a855f7;"></span>Planned</span>
                                    @endif
                                </td>
                                <td>
                                    @if($plan->selfAudit)
                                        <button type="button" wire:click="openDetail({{ $plan->selfAudit->id }})" class="mod-action-btn" style="font-size:0.72rem; padding:0.2rem 0.5rem;">
                                            {{ $plan->selfAudit->no_rec }} ({{ number_format($plan->selfAudit->score, 0) }}%)
                                        </button>
                                    @else
                                        <span style="color:var(--cbm-text-muted); font-size:0.75rem;">Belum diaudit</span>
                                    @endif
                                </td>
                                <td style="max-width:220px; white-space:normal; font-size:0.78rem; color:var(--cbm-text-muted);">{{ $plan->notes ?: '-' }}</td>
                                <td style="text-align:right; white-space:nowrap;">
                                    <div style="display:inline-flex; gap:0.35rem; align-items:center;">
                                        @if($plan->status === 'Planned')
                                            <button type="button" wire:click="startAuditFromPlan({{ $plan->id }})" class="mod-action-btn" style="background:rgba(16,185,129,0.14); color:#10b981; border-color:rgba(16,185,129,0.4); font-size:0.74rem;">
                                                Mulai Audit
                                            </button>
                                            <button type="button" wire:click="markPlanStatus({{ $plan->id }}, 'Cancelled')" class="mod-action-btn" style="font-size:0.74rem; color:#f59e0b; border-color:rgba(245,158,11,0.35);">
                                                Cancel
                                            </button>
                                        @elseif($plan->status === 'Cancelled')
                                            <button type="button" wire:click="markPlanStatus({{ $plan->id }}, 'Planned')" class="mod-action-btn" style="font-size:0.74rem;">
                                                Re-Plan
                                            </button>
                                        @endif
                                        <button type="button" wire:click="deletePlan({{ $plan->id }})" wire:confirm="Hapus plan registrasi {{ $plan->aircraft_registration }}?" class="mod-action-btn" style="font-size:0.74rem; color:#ef4444; border-color:rgba(239,68,68,0.35);">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" style="padding:3rem; text-align:center; color:var(--cbm-text-muted);">
                                    <div style="font-weight:700; margin-bottom:0.4rem;">Belum ada Self Audit Plan Registrasi.</div>
                                    <div style="font-size:0.8rem; margin-bottom:1rem;">Tambahkan daftar registrasi pesawat untuk PI maupun divisi agar tidak terjadi double check.</div>
                                    <button type="button" wire:click="openPlanModal" class="mod-btn-primary" style="background:#7c3aed; border-color:#6d28d9; font-size:0.8rem; padding:0.4rem 1rem;">
                                        + Tambah Plan Registrasi
                                    </button>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($plans->hasPages())
                <div style="padding:1rem 1.25rem; border-top:1px solid var(--cbm-divider);">
                    {{ $plans->links() }}
                </div>
            @endif
        </div>
        @endif

        {{-- TAB SUMMARY: SUMMARY FINDING SELF AUDIT (CLUSTER DE MATRIX)           --}}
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
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];
            $currentYearInt = (int) now()->year;
            $yearOptions = range($currentYearInt + 1, $currentYearInt - 4);
        @endphp

        <div class="cbm-fade-in" style="display:flex; flex-direction:column; gap:1rem;">
            {{-- Filter & Source Info Card --}}
            <div style="background:var(--cbm-surface, #ffffff); border:1px solid var(--cbm-border, #e2e8f0); border-radius:12px; padding:1rem 1.15rem;">
                <div style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:0.75rem;">
                    <div style="flex:1 1 200px;">
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-muted, #64748b); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Sumber Data</label>
                        <select wire:model.live="summarySource" class="cbm-select-control" style="width:100%;">
                            <option value="all">Semua Sumber (Self Audit + ICT PI)</option>
                            <option value="self_audit">Form Input Self Audit</option>
                            <option value="pi">Import Excel ICT PI</option>
                        </select>
                    </div>

                    <div style="flex:1 1 140px;">
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-muted, #64748b); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Bulan</label>
                        <select wire:model.live="summaryMonth" class="cbm-select-control" style="width:100%;">
                            @foreach($monthNames as $mNum => $mLabel)
                                <option value="{{ $mNum }}">{{ $mLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="flex:0 1 110px;">
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-muted, #64748b); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Tahun</label>
                        <select wire:model.live="summaryYear" class="cbm-select-control" style="width:100%;">
                            @foreach($yearOptions as $yOpt)
                                <option value="{{ $yOpt }}">{{ $yOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="flex:1 1 165px;">
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-muted, #64748b); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Minggu (Week)</label>
                        <select wire:model.live="summaryWeek" class="cbm-select-control" style="width:100%;">
                            <option value="0">Semua Minggu (Full Bulan)</option>
                            <option value="1">Week 1 (Tgl 1–7)</option>
                            <option value="2">Week 2 (Tgl 8–14)</option>
                            <option value="3">Week 3 (Tgl 15–21)</option>
                            <option value="4">Week 4 (Tgl 22–28)</option>
                            <option value="5">Week 5 (Tgl 29–31)</option>
                        </select>
                    </div>

                    <div style="flex:1 1 140px;">
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-muted, #64748b); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Station</label>
                        <select wire:model.live="summaryStation" class="cbm-select-control" style="width:100%;">
                            <option value="">Semua Station</option>
                            @foreach($stationOptions as $stOpt)
                                <option value="{{ $stOpt }}">{{ $stOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="flex:1 1 175px;">
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-muted, #64748b); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem;">Urutan Baris</label>
                        <select wire:model.live="summarySort" class="cbm-select-control" style="width:100%;">
                            <option value="total_desc">Terbanyak (Grand Total)</option>
                            <option value="standard">Urutan Standar (24 Part)</option>
                        </select>
                    </div>
                </div>

                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.65rem; margin-top:0.85rem; padding-top:0.75rem; border-top:1px dashed var(--cbm-border, #e2e8f0); font-size:0.76rem;">
                    <div style="color:var(--cbm-muted, #64748b);">
                        Periode: <strong style="color:var(--cbm-text, #0f172a);">{{ $summaryMatrix['date_from'] ?? '-' }}</strong> s/d <strong style="color:var(--cbm-text, #0f172a);">{{ $summaryMatrix['date_to'] ?? '-' }}</strong>
                        @if(($summaryMatrix['station'] ?? '') !== '')
                            &bull; Station: <strong style="color:var(--cbm-text, #0f172a);">{{ $summaryMatrix['station'] }}</strong>
                        @endif
                    </div>

                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:0.5rem;">
                        <span style="display:inline-flex; align-items:center; gap:0.35rem; background:rgba(37,99,235,0.12); color:#2563eb; border:1px solid rgba(37,99,235,0.28); padding:0.2rem 0.6rem; border-radius:999px; font-weight:700;">
                            Form Self Audit: {{ number_format((int) ($summarySourceCounts['self_audit'] ?? 0)) }}
                        </span>
                        <span style="display:inline-flex; align-items:center; gap:0.35rem; background:rgba(217,119,6,0.12); color:#d97706; border:1px solid rgba(217,119,6,0.28); padding:0.2rem 0.6rem; border-radius:999px; font-weight:700;">
                            Import ICT PI: {{ number_format((int) ($summarySourceCounts['pi'] ?? 0)) }}
                        </span>
                        <span style="display:inline-flex; align-items:center; gap:0.35rem; background:rgba(220,38,38,0.12); color:#dc2626; border:1px solid rgba(220,38,38,0.28); padding:0.2rem 0.6rem; border-radius:999px; font-weight:800;">
                            Grand Total: {{ number_format($summaryGrandTotal) }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Cluster DE Official Summary Matrix --}}
            <div style="background:#05070c; border:2px solid #1e293b; border-radius:10px; overflow:hidden; box-shadow:0 12px 28px rgba(2,6,23,0.22);">
                {{-- Top Cluster DE Header Banner --}}
                <div style="display:flex; flex-wrap:wrap; align-items:stretch; border-bottom:2px solid #cbd5e1;">
                    <div style="background:#c80000; color:#ffffff; min-width:210px; padding:0.7rem 1.4rem; display:flex; align-items:center; justify-content:center; font-size:0.95rem; font-weight:900; letter-spacing:0.06em; text-decoration:underline; text-underline-offset:4px;">
                        CLUSTER DE
                    </div>
                    <div style="flex:1 1 320px; background:linear-gradient(90deg, #545b68 0%, #3d434f 100%); color:#ffffff; padding:0.55rem 1.25rem; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center;">
                        <div style="font-size:0.95rem; font-weight:800; letter-spacing:0.04em; text-transform:uppercase;">
                            SUMMARY FINDING SELF AUDIT CABIN MAINTENANCE
                        </div>
                        <div style="font-size:0.84rem; font-weight:700; letter-spacing:0.05em; color:#f1f5f9; margin-top:0.1rem; text-transform:uppercase;">
                            {{ $summaryMatrix['period_label'] ?? '' }}
                            @if(($summaryMatrix['station'] ?? '') !== '')
                                &mdash; {{ $summaryMatrix['station'] }}
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Matrix Table --}}
                <div style="overflow-x:auto; padding:0.55rem;">
                    <table style="width:100%; border-collapse:collapse; font-size:0.78rem; color:#f8fafc; min-width:740px;">
                        <thead>
                            <tr>
                                <th rowspan="2" style="background:#4b5d73; color:#ffffff; border:1px solid #cbd5e1; padding:0.48rem 0.75rem; text-align:center; font-weight:800; letter-spacing:0.03em; min-width:270px;">
                                    DESCRIPTION PART
                                </th>
                                <th colspan="{{ count($summaryAocs) }}" style="background:#4b5d73; color:#ffffff; border:1px solid #cbd5e1; padding:0.35rem 0.5rem; text-align:center; font-weight:800; letter-spacing:0.04em;">
                                    AOC
                                </th>
                                <th rowspan="2" style="background:#4b5d73; color:#ffffff; border:1px solid #cbd5e1; padding:0.48rem 0.75rem; text-align:center; font-weight:800; letter-spacing:0.03em; width:115px;">
                                    GRAND TOTAL
                                </th>
                            </tr>
                            <tr>
                                @foreach($summaryAocs as $aocHeader)
                                    <th style="background:#4b5d73; color:#ffffff; border:1px solid #cbd5e1; padding:0.34rem 0.5rem; text-align:center; font-weight:800; width:76px;">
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
                                @endphp
                                <tr style="background: {{ $isRowSelected ? '#172554' : ($loop->odd ? '#05070c' : '#0b101b') }};">
                                    <td style="border:1px solid #94a3b8; padding:0.34rem 0.65rem; font-weight:700; color:#f8fafc; text-align:left; white-space:nowrap;">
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
                                                        title="Klik untuk melihat {{ $cellVal }} temuan {{ $rowPart }} ({{ $aocCode }})"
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
                                                    title="Klik untuk melihat semua {{ $rowTotal }} temuan {{ $rowPart }}"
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
                                <td style="border:1px solid #cbd5e1; padding:0.44rem 0.75rem; text-align:center; letter-spacing:0.04em;">
                                    GRAND TOTAL
                                </td>
                                @foreach($summaryAocs as $aocCode)
                                    @php $colVal = (int) ($summaryColTotals[$aocCode] ?? 0); @endphp
                                    <td style="border:1px solid #cbd5e1; padding:0; text-align:center;">
                                        @if($colVal > 0)
                                            <button type="button"
                                                    wire:click="selectMatrixCell('__ALL__', '{{ e(addslashes($aocCode)) }}')"
                                                    title="Klik untuk melihat {{ $colVal }} temuan AOC {{ $aocCode }}"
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
                                                title="Klik untuk melihat semua {{ $summaryGrandTotal }} temuan"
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
                    <span>Klik angka pada sel tabel atau kolom GRAND TOTAL untuk melihat rincian temuan sumbernya.</span>
                    <span>Sumber aktif: <strong style="color:#e2e8f0;">{{ strtoupper($summaryMatrix['source'] ?? 'all') }}</strong></span>
                </div>
            </div>

            {{-- Interactive Drill-Down Panel --}}
            @if($drillPart !== '')
            <div style="background:var(--cbm-surface, #ffffff); border:1px solid var(--cbm-border, #e2e8f0); border-radius:12px; overflow:hidden;">
                <div style="padding:0.85rem 1.15rem; background:rgba(15,23,42,0.04); border-bottom:1px solid var(--cbm-border, #e2e8f0); display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.75rem;">
                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:0.5rem;">
                        <span style="font-size:0.88rem; font-weight:800; color:var(--cbm-text, #0f172a);">
                            Rincian Temuan: {{ $drillPart === '__ALL__' ? 'SEMUA KATEGORI PART' : $drillPart }}
                        </span>
                        @if($drillAoc !== '')
                            <span style="background:#1e40af; color:#ffffff; font-size:0.72rem; font-weight:800; padding:0.15rem 0.55rem; border-radius:999px;">
                                AOC: {{ $drillAoc }}
                            </span>
                        @endif
                        <span style="background:#dc2626; color:#ffffff; font-size:0.72rem; font-weight:800; padding:0.15rem 0.55rem; border-radius:999px;">
                            {{ number_format($drillItems->count()) }} Temuan
                        </span>
                    </div>

                    <button type="button"
                            wire:click="clearMatrixDrill"
                            style="background:transparent; border:1px solid var(--cbm-border, #cbd5e1); color:var(--cbm-text, #0f172a); font-size:0.76rem; font-weight:700; padding:0.3rem 0.75rem; border-radius:8px; cursor:pointer;">
                        Tutup / Reset
                    </button>
                </div>

                @if($drillItems->isEmpty())
                    <div style="padding:1.5rem; text-align:center; color:var(--cbm-muted, #64748b); font-size:0.82rem;">
                        Tidak ada detail temuan untuk filter yang dipilih.
                    </div>
                @else
                    <div style="overflow-x:auto;">
                        <table style="width:100%; border-collapse:collapse; font-size:0.78rem;">
                            <thead>
                                <tr style="background:rgba(100,116,139,0.08); text-align:left; color:var(--cbm-muted, #475569); border-bottom:1px solid var(--cbm-border, #e2e8f0);">
                                    <th style="padding:0.55rem 0.75rem; white-space:nowrap;">Sumber</th>
                                    <th style="padding:0.55rem 0.75rem; white-space:nowrap;">Tanggal</th>
                                    <th style="padding:0.55rem 0.75rem; white-space:nowrap;">No. Finding / Doc</th>
                                    <th style="padding:0.55rem 0.75rem; white-space:nowrap;">AOC / Reg</th>
                                    <th style="padding:0.55rem 0.75rem; white-space:nowrap;">Station</th>
                                    <th style="padding:0.55rem 0.75rem; white-space:nowrap;">Kategori Part</th>
                                    <th style="padding:0.55rem 0.75rem;">Deskripsi Temuan</th>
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
                                        <td style="padding:0.55rem 0.75rem; white-space:nowrap; color:var(--cbm-text, #0f172a);">
                                            {{ $dItem['date'] ?? '-' }}
                                        </td>
                                        <td style="padding:0.55rem 0.75rem; white-space:nowrap; color:var(--cbm-text, #0f172a);">
                                            <div style="font-weight:700;">{{ $dItem['no_finding'] ?? '-' }}</div>
                                            @if(!empty($dItem['no_doc']))
                                                <div style="font-size:0.7rem; color:var(--cbm-muted, #64748b);">{{ $dItem['no_doc'] }}</div>
                                            @endif
                                        </td>
                                        <td style="padding:0.55rem 0.75rem; white-space:nowrap;">
                                            <span style="font-weight:800; color:#2563eb;">{{ $dItem['aoc'] ?? '-' }}</span>
                                            <span style="color:var(--cbm-muted, #64748b);">/</span>
                                            <span style="font-weight:700; color:var(--cbm-text, #0f172a);">{{ $dItem['ac_reg'] ?? '-' }}</span>
                                        </td>
                                        <td style="padding:0.55rem 0.75rem; white-space:nowrap; color:var(--cbm-text, #0f172a);">
                                            {{ $dItem['station'] ?: '-' }}
                                        </td>
                                        <td style="padding:0.55rem 0.75rem; white-space:nowrap; font-weight:700; color:var(--cbm-text, #0f172a);">
                                            {{ $dItem['part'] ?? '-' }}
                                        </td>
                                        <td style="padding:0.55rem 0.75rem; color:var(--cbm-text, #0f172a); min-width:240px;">
                                            {{ $dItem['description'] ?? '-' }}
                                        </td>
                                        <td style="padding:0.55rem 0.75rem; white-space:nowrap;">
                                            <span style="font-weight:700; color:var(--cbm-text, #0f172a);">{{ $dItem['status'] ?: 'OPEN' }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            @endif
        </div>
        @endif

        {{-- ════════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 3: FORM INPUT SELF AUDIT                                          --}}
        {{-- ════════════════════════════════════════════════════════════════════ --}}
        @if($activeTab === 'form')
        <div style="padding: 1.5rem;">
            <form wire:submit.prevent="saveAudit">
                {{-- Banner Instruksi / Header Box --}}
                <div style="background: rgba(59,130,246,0.06); border: 1px solid rgba(59,130,246,0.25); border-radius: 0.75rem; padding: 1.25rem; margin-bottom: 1.5rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem; border-bottom:1px solid rgba(59,130,246,0.15); padding-bottom:0.75rem;">
                        <div>
                            <h2 style="font-size:1.15rem; font-weight:800; color:var(--cbm-text); margin:0;">
                                SELF AUDIT CHECKLIST
                            </h2>
                            <div style="font-size:0.78rem; color:var(--cbm-text-muted); margin-top:0.2rem;">
                                Record No: <strong>{{ $f_no_rec }}</strong>
                            </div>
                        </div>

                        {{-- Total Published Findings Pill --}}
                        <div style="display:inline-flex; align-items:center; gap:0.6rem; background:rgba(239,68,68,0.12); border:1px solid rgba(239,68,68,0.3); padding:0.45rem 0.9rem; border-radius:8px;">
                            <span style="font-size:0.8rem; font-weight:700; color:#ef4444;">Total Published Findings:</span>
                            <span style="background:#ef4444; color:#fff; font-size:0.95rem; font-weight:900; padding:0.1rem 0.6rem; border-radius:6px;">
                                {{ $formSummary['total_findings'] }}
                            </span>
                        </div>
                    </div>

                    {{-- Form Fields Grid --}}
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1rem;">
                        <div>
                            <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">0. No. Rec</label>
                            <input type="text" wire:model="f_no_rec" class="cbm-input-control" style="width:100%;">
                        </div>

                        <div>
                            <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">1. Divisi / Schedule Type *</label>
                            <select wire:model="f_schedule_type" class="cbm-select-control" style="width:100%;">
                                @foreach(\App\Models\SelfAuditPlan::DIVISIONS as $divOpt)
                                    <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                                @endforeach
                                @if($f_schedule_type && ! in_array(strtoupper($f_schedule_type), \App\Models\SelfAuditPlan::DIVISIONS, true))
                                    <option value="{{ $f_schedule_type }}">{{ $f_schedule_type }}</option>
                                @endif
                            </select>
                        </div>

                        <div>
                            <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">2. Objectivity</label>
                            <select wire:model="f_objectivity" class="cbm-select-control" style="width:100%;">
                                <option value="BEAUTIFICATION_INSP">BEAUTIFICATION_INSP</option>
                                <option value="SELF_AUDIT">SELF_AUDIT</option>
                                <option value="PRE_FLIGHT">PRE_FLIGHT</option>
                                <option value="SHIFT_CHECK">SHIFT_CHECK</option>
                            </select>
                        </div>

                        <div>
                            <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">3. Insp Svr No</label>
                            <input type="text" wire:model="f_insp_svr_no" placeholder="e.g. SVR-2026-01" class="cbm-input-control" style="width:100%;">
                        </div>

                        <div>
                            <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">4. Plan Date *</label>
                            <input type="date" wire:model.live="f_plan_date" class="cbm-input-control" style="width:100%;">
                        </div>

                        <div>
                            <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">5. Periode</label>
                            <input type="text" value="Diisi sistem saat disimpan" disabled class="cbm-input-control" style="width:100%; color:var(--cbm-text-muted);" title="Format: PROVIDER-SCHEDULE-STATION-YYMM + urutan, contoh ID-CBM-CGK-261072">
                        </div>

                        <div>
                            <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">6. Provider (AOC) *</label>
                            <select wire:model="f_provider" class="cbm-select-control" style="width:100%;">
                                @foreach(\App\Models\Aoc::activeOptions() as $aocCode => $aocName)
                                    <option value="{{ $aocCode }}">{{ $aocName }} ({{ $aocCode }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">7. AC Reg *</label>
                            <input type="text" list="sa-aircraft-list" wire:model.live.debounce.350ms="f_ac_reg" placeholder="e.g. PK-LUY / PK-SJC" class="cbm-input-control" style="width:100%; text-transform:uppercase;">
                            @error('f_ac_reg') <span style="color:#ef4444; font-size:0.72rem;">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">8. Station *</label>
                            <input type="text" list="sa-station-list" wire:model="f_station" placeholder="e.g. CGK" class="cbm-input-control" style="width:100%; text-transform:uppercase;">
                        </div>

                        <div>
                            <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">9. Inspector Name *</label>
                            <input type="text" wire:model="f_inspector_name" placeholder="Inspector Name" class="cbm-input-control" style="width:100%;">
                        </div>

                        <div>
                            <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">10. Inspector ID</label>
                            <input type="text" wire:model="f_inspector_id" placeholder="Employee / License ID" class="cbm-input-control" style="width:100%;">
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

                    {{-- Live Anti-Double Check Warning Banner --}}
                    @if($formDoubleCheck && $formDoubleCheck['has_conflict'])
                    <div style="margin-top:1rem; padding:0.85rem 1rem; border-radius:0.65rem; background:rgba(245,158,11,0.12); border:1px solid rgba(245,158,11,0.45); color:var(--cbm-text); font-size:0.8rem; line-height:1.45;">
                        <div style="font-weight:800; color:#f59e0b; margin-bottom:0.3rem;">
                            Peringatan Anti-Double Check (±{{ $formDoubleCheck['window_days'] }} Hari) untuk {{ $formDoubleCheck['registration'] }}
                        </div>
                        @foreach($formDoubleCheck['audits'] as $recentAudit)
                            <div>&bull; Sudah ada <strong>Self Audit ({{ $recentAudit['division'] }})</strong> pada <strong>{{ $recentAudit['plan_date'] }}</strong> di {{ $recentAudit['station'] }} ({{ $recentAudit['no_rec'] }}, {{ $recentAudit['findings_count'] }} finding, oleh {{ $recentAudit['inspector_name'] }}).</div>
                        @endforeach
                        @foreach($formDoubleCheck['plans'] as $recentPlan)
                            <div>&bull; Terjadwal di <strong>Self Audit Plan ({{ $recentPlan['division'] }})</strong> tanggal <strong>{{ $recentPlan['plan_date'] }}</strong> di {{ $recentPlan['station'] }} (Status: {{ $recentPlan['status'] }}{{ $recentPlan['assigned_inspector'] ? ', Inspector: '.$recentPlan['assigned_inspector'] : '' }}).</div>
                        @endforeach
                    </div>
                    @endif
                </div>

                {{-- ════════════════════════════════════════════════════════════ --}}
                {{-- SUMMARY PILL BAR PER KATEGORI                                 --}}
                {{-- ════════════════════════════════════════════════════════════ --}}
                <div style="margin-bottom: 1.5rem; background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; overflow: hidden; box-shadow: 0 2px 6px rgba(0,0,0,0.06);">
                    <div style="background: rgba(16,185,129,0.08); padding: 0.75rem 1.25rem; border-bottom: 1px solid var(--cbm-divider); display: flex; justify-content: space-between; align-items: center;">
                        <div style="font-weight: 800; font-size: 0.9rem; color: var(--cbm-text);">
                            CATEGORY SUMMARY (SAT / UN)
                        </div>
                        <div style="font-size: 0.85rem; font-weight: 700;">
                            Score Rate: <strong style="color: {{ $formSummary['score'] >= 90 ? '#10b981' : ($formSummary['score'] >= 75 ? '#f59e0b' : '#ef4444') }};">{{ $formSummary['score'] }}%</strong>
                        </div>
                    </div>

                    <div style="overflow-x:auto;">
                        <table style="width:100%; border-collapse:collapse; font-size:0.82rem;">
                            <thead>
                                <tr style="background: var(--cbm-card-bg-elevated, #2C2B33); color: var(--cbm-text, #F5F5F7); border-bottom: 1px solid var(--cbm-card-border, #34333C);">
                                    <th style="padding:0.6rem 1rem; width:50px; text-align:center;">NO</th>
                                    <th style="padding:0.6rem 1rem; text-align:left;">CATEGORY</th>
                                    <th style="padding:0.6rem 1rem; width:90px; text-align:center;">SAT</th>
                                    <th style="padding:0.6rem 1rem; width:90px; text-align:center;">UN</th>
                                    <th style="padding:0.6rem 1rem; width:80px; text-align:center;">N/A</th>
                                    <th style="padding:0.6rem 1rem; width:80px; text-align:center;">NP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($formSummary['categories'] as $catIdx => $cat)
                                <tr style="background: {{ $cat['un'] > 0 ? 'rgba(239,68,68,0.05)' : 'rgba(16,185,129,0.06)' }}; border-bottom: 1px solid var(--cbm-divider);">
                                    <td style="padding:0.65rem 1rem; text-align:center; font-weight:800;">
                                        @if($cat['un'] === 0 && $cat['sat'] > 0)
                                            <span style="color:#10b981; font-size:1.1rem; line-height:1;">&#10003;</span>
                                        @else
                                            <span>{{ $catIdx }}</span>
                                        @endif
                                    </td>
                                    <td style="padding:0.65rem 1rem; font-weight:700; color:var(--cbm-text);">
                                        {{ $cat['name'] }}
                                    </td>
                                    <td style="padding:0.65rem 1rem; text-align:center;">
                                        @if($cat['sat'] > 0)
                                        <span style="display:inline-block; min-width:45px; padding:0.25rem 0.65rem; border-radius:999px; background:#86efac; color:#064e3b; font-weight:800;">
                                            {{ $cat['sat'] }}
                                        </span>
                                        @else
                                        <span style="color:var(--cbm-text-muted);">-</span>
                                        @endif
                                    </td>
                                    <td style="padding:0.65rem 1rem; text-align:center;">
                                        @if($cat['un'] > 0)
                                        <span style="display:inline-block; min-width:45px; padding:0.25rem 0.65rem; border-radius:999px; background:#ef4444; color:#ffffff; font-weight:800;">
                                            {{ $cat['un'] }}
                                        </span>
                                        @else
                                        <span style="color:var(--cbm-text-muted);">-</span>
                                        @endif
                                    </td>
                                    <td style="padding:0.65rem 1rem; text-align:center;">
                                        {{ $cat['na'] > 0 ? $cat['na'] : '-' }}
                                    </td>
                                    <td style="padding:0.65rem 1rem; text-align:center;">
                                        {{ $cat['np'] > 0 ? $cat['np'] : '-' }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ════════════════════════════════════════════════════════════ --}}
                {{-- 23 CHECKLIST ITEMS                                            --}}
                {{-- ════════════════════════════════════════════════════════════ --}}
                <div style="margin-bottom:1.5rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:0.75rem; overflow:hidden;">
                    <div style="background:var(--cbm-nav-hover); padding:0.75rem 1.25rem; border-bottom:1px solid var(--cbm-divider); display:flex; justify-content:space-between; align-items:center;">
                        <h3 style="font-size:0.95rem; font-weight:800; color:var(--cbm-text); margin:0;">
                            CHECKLIST ITEMS (23 ITEMS)
                        </h3>
                        <div style="font-size:0.75rem; color:var(--cbm-text-muted);">
                            Select SAT / UN / N/A / NP for each item
                        </div>
                    </div>

                    <div style="padding:0.5rem 0;">
                        @php $currentCat = ''; @endphp
                        @foreach($checklistItems as $idx => $item)
                            @if($currentCat !== $item['category_code'])
                                @php $currentCat = $item['category_code']; @endphp
                                <div style="background:rgba(234,179,8,0.18); border-top:1px solid var(--cbm-divider); border-bottom:1px solid var(--cbm-divider); padding:0.5rem 1.25rem; font-weight:800; font-size:0.82rem; color:var(--cbm-text); margin-top:{{ $idx > 0 ? '0.75rem' : '0' }};">
                                    {{ $item['category_name'] }}
                                </div>
                            @endif

                            <div style="padding:0.85rem 1.25rem; border-bottom:1px solid var(--cbm-divider); background:{{ $item['implementation'] === 'UN' ? 'rgba(239,68,68,0.04)' : 'transparent' }};">
                                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; flex-wrap:wrap;">
                                    <div style="flex:1 1 320px;">
                                        <div style="display:flex; gap:0.5rem;">
                                            <span style="font-weight:800; color:var(--cbm-text); width:24px;">{{ $item['item_no'] }}.</span>
                                            <div>
                                                <div style="font-size:0.85rem; font-weight:600; color:var(--cbm-text); line-height:1.4;">
                                                    {{ $item['detail_activity'] }}
                                                </div>
                                                <input type="text"
                                                       wire:model="checklistItems.{{ $idx }}.remarks"
                                                       placeholder="Catatan / keterangan tambahan..."
                                                       class="cbm-input-control"
                                                       style="width:100%; margin-top:0.4rem; font-size:0.78rem; padding:0.3rem 0.6rem;">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Implementation Selector Buttons --}}
                                    <div style="display:inline-flex; border-radius:8px; overflow:hidden; border:1px solid var(--cbm-border); flex-shrink:0;">
                                        <button type="button"
                                                wire:click="setImplementation({{ $idx }}, 'SAT')"
                                                style="padding:0.4rem 0.85rem; font-size:0.78rem; font-weight:800; border:none; cursor:pointer; background:{{ $item['implementation'] === 'SAT' ? '#10b981' : 'transparent' }}; color:{{ $item['implementation'] === 'SAT' ? '#ffffff' : 'var(--cbm-text-muted)' }};">
                                            SAT
                                        </button>
                                        <button type="button"
                                                wire:click="setImplementation({{ $idx }}, 'UN')"
                                                style="padding:0.4rem 0.85rem; font-size:0.78rem; font-weight:800; border:none; border-left:1px solid var(--cbm-border); cursor:pointer; background:{{ $item['implementation'] === 'UN' ? '#ef4444' : 'transparent' }}; color:{{ $item['implementation'] === 'UN' ? '#ffffff' : 'var(--cbm-text-muted)' }};">
                                            UN
                                        </button>
                                        <button type="button"
                                                wire:click="setImplementation({{ $idx }}, 'N/A')"
                                                style="padding:0.4rem 0.65rem; font-size:0.78rem; font-weight:700; border:none; border-left:1px solid var(--cbm-border); cursor:pointer; background:{{ $item['implementation'] === 'N/A' ? 'var(--cbm-input-bg)' : 'transparent' }}; color:{{ $item['implementation'] === 'N/A' ? 'var(--cbm-text)' : 'var(--cbm-text-muted)' }};">
                                            N/A
                                        </button>
                                        <button type="button"
                                                wire:click="setImplementation({{ $idx }}, 'NP')"
                                                style="padding:0.4rem 0.65rem; font-size:0.78rem; font-weight:700; border:none; border-left:1px solid var(--cbm-border); cursor:pointer; background:{{ $item['implementation'] === 'NP' ? 'var(--cbm-input-bg)' : 'transparent' }}; color:{{ $item['implementation'] === 'NP' ? 'var(--cbm-text)' : 'var(--cbm-text-muted)' }};">
                                            NP
                                        </button>
                                    </div>
                                </div>

                                {{-- IF UN: FORM INPUT DEFECT & FOTO OTOMATIS MUNCUL --}}
                                @if($item['implementation'] === 'UN')
                                @php $itemKey = $item['key']; @endphp
                                <div style="margin-top:0.85rem; padding:1rem; border-radius:8px; background:rgba(239,68,68,0.06); border:1px solid rgba(239,68,68,0.25);">
                                    <div style="font-weight:800; font-size:0.82rem; color:#ef4444; margin-bottom:0.6rem; display:flex; align-items:center; gap:0.4rem;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                        <span>Rincian Temuan Defect ({{ count($defectsData[$itemKey] ?? []) }}) &bull; Setiap defect menjadi 1 Finding ICT</span>
                                    </div>

                                    @foreach(($defectsData[$itemKey] ?? []) as $defectIndex => $defectRow)
                                    <div wire:key="defect-{{ $itemKey }}-{{ $defectIndex }}" style="{{ $defectIndex > 0 ? 'margin-top:0.85rem; padding-top:0.85rem; border-top:1px dashed rgba(239,68,68,0.35);' : '' }}">
                                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.5rem;">
                                            <span style="font-size:0.75rem; font-weight:800; color:var(--cbm-text);">Defect {{ $defectIndex + 1 }}</span>
                                            @if(count($defectsData[$itemKey]) > 1)
                                            <button type="button"
                                                    wire:click="removeDefect('{{ $itemKey }}', {{ $defectIndex }})"
                                                    style="background:none; border:none; padding:0; font-size:0.72rem; font-weight:700; color:#ef4444; text-decoration:underline; cursor:pointer;">
                                                Hapus defect ini
                                            </button>
                                            @endif
                                        </div>

                                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:0.75rem;">
                                            <div style="grid-column: 1 / -1;">
                                                <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Uraian Defect / Ketidaksesuaian</label>
                                                <textarea wire:model.blur="defectsData.{{ $itemKey }}.{{ $defectIndex }}.defect_description"
                                                          rows="2"
                                                          placeholder="Jelaskan kondisi kerusakan / ketidaksesuaian spesifik..."
                                                          class="cbm-input-control"
                                                          style="width:100%; resize:vertical;"></textarea>
                                            </div>

                                            <div>
                                                <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Tingkat Severity</label>
                                                <select wire:model="defectsData.{{ $itemKey }}.{{ $defectIndex }}.severity" class="cbm-select-control" style="width:100%;">
                                                    <option value="Minor">Minor (Perbaikan Rutin)</option>
                                                    <option value="Major">Major (Perlu Tindakan Khusus)</option>
                                                    <option value="Critical">Critical (Immediate Attention)</option>
                                                </select>
                                            </div>

                                            <div>
                                                <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Tindakan Langsung / Rekomendasi</label>
                                                <input type="text"
                                                       wire:model="defectsData.{{ $itemKey }}.{{ $defectIndex }}.corrective_action"
                                                       placeholder="e.g. Diperbaiki di tempat / Dibuat CML"
                                                       class="cbm-input-control"
                                                       style="width:100%;">
                                            </div>

                                            <div>
                                                <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Kategori Part (Cluster DE)</label>
                                                <select wire:model="defectsData.{{ $itemKey }}.{{ $defectIndex }}.part_category" class="cbm-select-control" style="width:100%;">
                                                    <option value="">Otomatis dari Deskripsi</option>
                                                    @foreach(($partCategories ?? []) as $partOpt)
                                                        <option value="{{ $partOpt }}">{{ $partOpt }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div>
                                                <label style="display:block; font-size:0.72rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.25rem;">Upload Foto Bukti Temuan</label>
                                                <input type="file"
                                                       wire:model="defectPhotos.{{ $itemKey }}.{{ $defectIndex }}"
                                                       accept="image/*"
                                                       style="font-size:0.75rem; color:var(--cbm-text-muted);">
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach

                                    <div style="display:flex; justify-content:space-between; align-items:center; gap:0.75rem; flex-wrap:wrap; margin-top:0.85rem;">
                                        <span style="font-size:0.72rem; color:var(--cbm-text-muted);">Nomor Finding ICT dibuat otomatis saat disimpan. Defect tanpa uraian tidak disimpan.</span>
                                        <button type="button"
                                                wire:click="addDefect('{{ $itemKey }}')"
                                                class="mod-btn-outline"
                                                style="padding:0.3rem 0.75rem; font-size:0.75rem; font-weight:700; color:#ef4444; border-color:rgba(239,68,68,0.4);">
                                            + Tambah defect
                                        </button>
                                    </div>
                                </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div style="display:flex; justify-content:flex-end; gap:0.75rem; align-items:center; flex-wrap:wrap;">
                    <button type="button"
                            wire:click="clearForm"
                            class="mod-btn-outline"
                            style="padding:0.6rem 1.25rem;">
                        Reset Form
                    </button>

                    <button type="submit"
                            class="mod-btn-primary"
                            style="background:#059669; border-color:#047857; padding:0.6rem 1.75rem; font-weight:800; font-size:0.9rem; display:inline-flex; align-items:center; gap:0.5rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        <span>Simpan &amp; Terbitkan Finding ICT</span>
                    </button>
                </div>
            </form>
        </div>
        @endif
    </div>

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL DETAIL SELF AUDIT (UNIFORM CLEAN MRO TABLE LAYOUT)                  --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showDetailModal && $selectedAudit)
    @php
        $openDefectsCount = $selectedAudit->defects->reject->is_closed->count();
        $closedDefectsCount = $selectedAudit->defects->filter->is_closed->count();
    @endphp
    <div style="position:fixed; inset:0; background:var(--cbm-overlay-bg, rgba(4,8,20,.70)); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:10000; padding:2rem 1.25rem;" wire:click.self="closeDetail">
        <div class="cbm-panel-card cbm-modal-card" style="max-width:980px; width:100%; max-height:calc(100vh - 4.5rem); display:flex; flex-direction:column; padding:0 !important; overflow:hidden; border-radius:0.875rem; box-shadow:0 20px 45px rgba(0,0,0,0.45); background:var(--cbm-card-bg, #ffffff) !important; border:1px solid var(--cbm-card-border, #cbd5e1);">
            
            {{-- Header (Fixed) --}}
            <div class="cbm-modal-header" style="padding:1.15rem 1.5rem; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--cbm-divider); background:var(--cbm-card-bg, #ffffff); flex-shrink:0;">
                <div style="display:flex; align-items:center; gap:0.6rem; flex-wrap:wrap;">
                    <h2 style="font-size:1.15rem; font-weight:800; color:var(--cbm-text); margin:0;">
                        Self Audit Detail &mdash; {{ $selectedAudit->ac_reg ?: 'General Line' }}
                    </h2>
                    <span style="font-size:0.75rem; font-weight:700; color:var(--cbm-text-muted);">
                        (No. Rec: #{{ $selectedAudit->no_rec }})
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

                <div style="display:flex; align-items:center; gap:0.5rem;">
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
                            wire:confirm="Are you sure you want to delete this Self Audit record?"
                            class="mod-btn-outline"
                            style="padding:0.35rem 0.75rem; font-size:0.75rem; color:#ef4444; border-color:rgba(239,68,68,0.3); background:rgba(239,68,68,0.08); display:inline-flex; align-items:center; gap:0.35rem; cursor:pointer;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        <span>Delete</span>
                    </button>
                    <button type="button" wire:click="closeDetail" class="cbm-modal-close-btn" title="Close" style="background:none; border:none; font-size:1.25rem; color:var(--cbm-text-muted); cursor:pointer; padding:0.2rem 0.5rem; line-height:1;">✕</button>
                </div>
            </div>

            {{-- Body (Scrollable with clean layout) --}}
            <div class="cbm-modal-body" style="padding:1.5rem; overflow-y:auto; flex:1 1 auto; background:var(--cbm-card-bg, #ffffff);">
                
                {{-- Flash detail message --}}
                @if(session()->has('detail_message'))
                <div style="margin-bottom:1rem; padding:0.55rem 0.85rem; border-radius:5px; background:rgba(16,185,129,0.12); border:1px solid rgba(16,185,129,0.3); color:#10b981; font-size:0.78rem; font-weight:700;">
                    {{ session('detail_message') }}
                </div>
                @endif

                {{-- 1. Score Rate & Inspection Summary --}}
                <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:1rem; background:var(--cbm-card-bg-elevated, rgba(148,163,200,0.06)); border:1px solid var(--cbm-border, rgba(148,163,200,0.16)); border-radius:8px; padding:0.9rem 1.25rem;">
                    <div>
                        <div style="font-size:0.72rem; color:var(--cbm-text-muted); font-weight:700; text-transform:uppercase; letter-spacing:0.03em; margin-bottom:0.25rem;">Score Rate</div>
                        <div style="display:flex; align-items:center; gap:0.6rem;">
                            <span style="font-size:2.1rem; font-weight:800; color:var(--cbm-text); line-height:1;">{{ number_format($selectedAudit->score, 2) }}%</span>
                            <span style="font-weight:800; font-size:0.8rem; padding:0.2rem 0.55rem; border-radius:4px; background:{{ $selectedAudit->score >= 90 ? '#10b981' : ($selectedAudit->score >= 75 ? '#d97706' : '#ef4444') }}; color:#ffffff;">
                                {{ $selectedAudit->result_label }}
                            </span>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:0.72rem; color:var(--cbm-text-muted); font-weight:700; text-transform:uppercase; letter-spacing:0.03em; margin-bottom:0.25rem;">Inspection Details</div>
                        <div style="font-size:0.875rem; font-weight:800; color:var(--cbm-text);">
                            {{ \Carbon\Carbon::parse($selectedAudit->plan_date)->format('d M Y') }} &mdash; {{ $selectedAudit->inspector_name }}
                        </div>
                        <div style="font-size:0.75rem; color:var(--cbm-text-muted); margin-top:0.2rem;">
                            Station {{ $selectedAudit->station }} &bull; {{ $selectedAudit->provider }}
                        </div>
                    </div>
                </div>

                {{-- 2. Metadata Grid (Standard ERP Format) --}}
                <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:0.65rem 1rem; background:var(--cbm-card-bg-elevated, rgba(148,163,200,0.04)); border:1px solid var(--cbm-border, rgba(148,163,200,0.12)); border-radius:8px; padding:0.8rem 1.1rem; margin-bottom:1.25rem; font-size:0.78rem;">
                    <div>
                        <span style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; display:block;">Insp / SVR No</span>
                        <span style="font-weight:800; color:var(--cbm-text);">{{ $selectedAudit->insp_svr_no ?: '-' }}</span>
                    </div>
                    <div>
                        <span style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; display:block;">Schedule &bull; Objectivity</span>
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

                {{-- 3. Structured ICT Findings Table (Clean MRO Table, Zero AI Card Style) --}}
                <div style="margin-bottom:1.35rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
                        <div style="font-size:0.85rem; font-weight:800; color:var(--cbm-text);">
                            ICT Findings ({{ $selectedAudit->defects->count() }})
                        </div>
                        @if($selectedAudit->defects->count() > 0)
                        <div style="font-size:0.72rem; color:var(--cbm-text-muted);">
                            {{ $openDefectsCount }} Open &bull; {{ $closedDefectsCount }} Closed
                        </div>
                        @endif
                    </div>

                    @if($selectedAudit->defects->count() > 0)
                    <div class="mod-table-wrap" style="border:1px solid var(--cbm-border); border-radius:6px; max-height:none;">
                        <table class="mod-table mod-table-nosticky sa-detail-table" style="margin:0;">
                            <colgroup>
                                <col style="width:158px;">
                                <col style="width:170px;">
                                <col>
                                <col style="width:112px;">
                                <col style="width:84px;">
                                <col style="width:84px;">
                                <col style="width:80px;">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>No. Finding</th>
                                    <th>Area / Checkpoint</th>
                                    <th>Defect Description</th>
                                    <th>Peak Doc (CML / NSRDI)</th>
                                    <th style="text-align:center;">Doc Status</th>
                                    <th style="text-align:center;">ICT Status</th>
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
                                        <div style="font-weight:700;">Area {{ $d->category_code }} (Item {{ $d->item_no }})</div>
                                        <div class="sa-detail-clamp" title="{{ $d->checkpoint_title }}" style="font-size:0.7rem; color:var(--cbm-text-muted); line-height:1.35; margin-top:0.15rem;">{{ $d->checkpoint_title }}</div>
                                    </td>
                                    <td>
                                        <div style="font-weight:600; line-height:1.35;">{{ $d->defect_description }}</div>
                                        @if($d->corrective_action)
                                            <div style="font-size:0.7rem; color:var(--cbm-text-muted); line-height:1.35; margin-top:0.2rem;">Action: {{ $d->corrective_action }}</div>
                                        @endif
                                        @if($d->photo_path)
                                            <button type="button"
                                                    wire:click="openDefectPhoto({{ $d->id }})"
                                                    style="background:none; border:none; padding:0; margin-top:0.2rem; font-size:0.7rem; font-weight:700; color:#0284c7; text-decoration:underline; cursor:pointer;">
                                                View Photo
                                            </button>
                                        @endif
                                    </td>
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
                                    <td class="sa-detail-nowrap" style="text-align:center;">
                                        <span style="font-size:0.68rem; font-weight:800; padding:0.15rem 0.45rem; border-radius:3px; background:{{ $isClosed ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.2)' }}; color:{{ $isClosed ? '#10b981' : '#ef4444' }};">
                                            {{ $isClosed ? 'CLOSED' : 'OPEN' }}
                                        </span>
                                    </td>
                                    <td style="text-align:center;">
                                        <button type="button"
                                                wire:click="toggleDefectStatus({{ $d->id }})"
                                                class="mod-btn-outline"
                                                style="padding:0.2rem 0.55rem; font-size:0.7rem; cursor:pointer;">
                                            {{ $isClosed ? 'Reopen' : 'Close' }}
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div style="padding:1rem; text-align:center; color:var(--cbm-text-muted); font-size:0.8rem; background:rgba(16,185,129,0.05); border:1px dashed rgba(16,185,129,0.3); border-radius:6px;">
                        <span style="color:#10b981; font-weight:800;">✓ Zero Defect</span> &mdash; {{ $selectedAudit->total_sat }} of {{ $selectedAudit->items->count() }} checklist items satisfied.
                    </div>
                    @endif
                </div>

                {{-- 4. Checklist Summary per Area (A - E) --}}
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
                            Click a category or count to see item details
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

                @if($selectedAudit->remarks)
                <div style="background:var(--cbm-card-bg-elevated, rgba(148,163,200,0.04)); border:1px solid var(--cbm-border); border-radius:6px; padding:0.65rem 0.85rem;">
                    <div style="font-size:0.7rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted); margin-bottom:0.2rem;">Remarks:</div>
                    <div style="font-size:0.8rem; color:var(--cbm-text);">{{ $selectedAudit->remarks }}</div>
                </div>
                @endif
            </div>

            {{-- Footer (Fixed) --}}
            <div class="cbm-modal-footer" style="padding:0.75rem 1.5rem; display:flex; justify-content:space-between; align-items:center; border-top:1px solid var(--cbm-divider); background:var(--cbm-card-bg, #ffffff); flex-shrink:0;">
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
    {{-- MODAL TAMBAH SELF AUDIT PLAN REGISTRASI (PI & ANTI-DOUBLE CHECK)         --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showPlanModal)
    <div style="position:fixed; inset:0; background:var(--cbm-overlay-bg, rgba(4,8,20,.70)); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:10000; padding:1.25rem;" wire:click.self="closePlanModal">
        <form wire:submit="savePlan" class="cbm-panel-card cbm-modal-card" style="max-width:560px; width:100%; max-height:90vh; overflow-y:auto; padding:1.5rem !important; border-radius:0.875rem; box-shadow:0 20px 45px rgba(0,0,0,0.45); background:var(--cbm-card-bg, #ffffff) !important; border:1px solid var(--cbm-card-border, #cbd5e1);">
            <h2 style="font-size:1.05rem; font-weight:800; color:var(--cbm-text); margin:0 0 0.25rem;">Tambah Self Audit Plan Registrasi</h2>
            <p style="font-size:0.78rem; color:var(--cbm-text-muted); margin:0 0 1rem; line-height:1.45;">
                Jadwalkan 1 atau banyak registrasi pesawat sekaligus (pisahkan dengan koma atau baris baru). Sistem otomatis mendeteksi double check dalam ±{{ $doubleCheckWindowDays }} hari lintas divisi.
            </p>

            <div style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:0.85rem; margin-bottom:0.85rem;">
                <div>
                    <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Tanggal Plan *</label>
                    <input type="date" wire:model.live="p_plan_date" class="cbm-input-control" style="width:100%;">
                    @error('p_plan_date') <div class="mod-field-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Divisi *</label>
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
                    <input type="text" wire:model="p_inspector" placeholder="Nama Inspector PI / PIC" class="cbm-input-control" style="width:100%;">
                    @error('p_inspector') <div class="mod-field-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div style="margin-bottom:0.85rem;">
                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Registrasi Pesawat * (bisa lebih dari satu)</label>
                <textarea wire:model.live.debounce.350ms="p_registrations" rows="3" placeholder="Contoh: PK-LQP, PK-LQR, PK-BKM" class="cbm-input-control" style="width:100%; text-transform:uppercase; font-family:monospace;"></textarea>
                @error('p_registrations') <div class="mod-field-error" style="margin-top:0.3rem;">{{ $message }}</div> @enderror
            </div>

            @if($planPreviewConflicts !== [])
            <div style="margin-bottom:0.9rem; padding:0.75rem 0.9rem; border-radius:0.65rem; background:rgba(245,158,11,0.12); border:1px solid rgba(245,158,11,0.45); font-size:0.76rem; line-height:1.45;">
                <div style="font-weight:800; color:#f59e0b; margin-bottom:0.35rem;">Deteksi Anti-Double Check:</div>
                @foreach($planPreviewConflicts as $regKey => $conflict)
                    <div style="margin-bottom:0.3rem;">
                        <strong style="color:{{ $conflict['has_exact_plan'] ? '#ef4444' : '#f59e0b' }};">{{ $regKey }}</strong>
                        @if($conflict['has_exact_plan'])
                            <span style="color:#ef4444; font-weight:700;"> (Sudah terjadwal di tanggal yang sama — diblokir)</span>
                        @endif
                        @foreach($conflict['plans'] as $cp)
                            <div>&nbsp;&bull; Plan {{ $cp['division'] }} tgl {{ $cp['plan_date'] }} ({{ $cp['station'] }}, {{ $cp['status'] }})</div>
                        @endforeach
                        @foreach($conflict['audits'] as $ca)
                            <div>&nbsp;&bull; Audit {{ $ca['division'] }} tgl {{ $ca['plan_date'] }} ({{ $ca['station'] }}, {{ $ca['no_rec'] }})</div>
                        @endforeach
                    </div>
                @endforeach
                <label style="display:flex; align-items:center; gap:0.45rem; margin-top:0.5rem; font-weight:700; cursor:pointer; color:var(--cbm-text);">
                    <input type="checkbox" wire:model="p_allow_recent_overlap">
                    <span>Saya mengerti &amp; tetap jadwalkan registrasi yang sudah pernah diaudit dalam ±{{ $doubleCheckWindowDays }} hari (beda tanggal)</span>
                </label>
            </div>
            @endif

            <div style="margin-bottom:1rem;">
                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Catatan</label>
                <input type="text" wire:model="p_notes" placeholder="Catatan opsional (misal: RON malam / prioritas PI)" class="cbm-input-control" style="width:100%;">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:0.5rem;">
                <button type="button" wire:click="closePlanModal" class="mod-btn-outline">Batal</button>
                <button type="submit" class="mod-btn-primary" style="background:#7c3aed; border-color:#6d28d9;" wire:loading.attr="disabled" wire:target="savePlan">
                    <span wire:loading.remove wire:target="savePlan">Simpan Plan</span>
                    <span wire:loading wire:target="savePlan">Menyimpan...</span>
                </button>
            </div>
        </form>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL IMPORT SELF AUDIT MANUAL / GFORM (CBM, PAINTING, AIEC, PI)         --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showManualImportModal)
    <div style="position:fixed; inset:0; background:var(--cbm-overlay-bg, rgba(4,8,20,.70)); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:10000; padding:1.25rem;" wire:click.self="$set('showManualImportModal', false)">
        <form wire:submit="importManualSelfAudit" class="cbm-panel-card cbm-modal-card" style="max-width:520px; width:100%; padding:1.5rem !important; border-radius:0.875rem; box-shadow:0 20px 45px rgba(0,0,0,0.45); background:var(--cbm-card-bg, #ffffff) !important; border:1px solid var(--cbm-card-border, #cbd5e1);">
            <h2 style="font-size:1.05rem; font-weight:800; color:var(--cbm-text); margin:0 0 0.35rem;">Import Self Audit Manual / GForm</h2>
            <p style="font-size:0.78rem; color:var(--cbm-text-muted); margin:0 0 0.9rem; line-height:1.45;">
                Unggah hasil Google Form atau Excel/CSV manual (CBM, Painting, AIEC, PI). Data akan otomatis membentuk sesi Self Audit, masuk ke <strong>ICT Findings</strong>, dicocokkan dengan <strong>QAA</strong> (bukti pre-found), dan menandai Plan terkait sebagai <strong>Done</strong>.
            </p>

            <div style="margin-bottom:0.85rem;">
                <button type="button" wire:click="downloadManualTemplate" class="mod-btn-outline" style="font-size:0.76rem; padding:0.35rem 0.75rem;">
                    Download Template CSV GForm / Manual
                </button>
            </div>

            <div style="margin-bottom:0.85rem;">
                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">Default Divisi (jika kolom Divisi kosong di file)</label>
                <select wire:model="manualImportDivision" class="cbm-select-control" style="width:100%;">
                    @foreach(\App\Models\SelfAuditPlan::DIVISIONS as $divOpt)
                        <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                    @endforeach
                </select>
            </div>

            <div style="margin-bottom:0.5rem;">
                <label style="display:block; font-size:0.75rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.3rem;">File Excel / CSV *</label>
                <input type="file" wire:model="manualImportFile" accept=".xlsx,.xls,.csv" class="cbm-input-control" style="width:100%;">
                <div wire:loading wire:target="manualImportFile" style="margin-top:0.4rem; font-size:0.75rem; color:var(--cbm-text-muted);">Mengunggah file...</div>
                @error('manualImportFile') <div class="mod-field-error" style="margin-top:0.4rem;">{{ $message }}</div> @enderror
            </div>

            <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:1.25rem;">
                <button type="button" wire:click="$set('showManualImportModal', false)" class="mod-btn-outline">Batal</button>
                <button type="submit" class="mod-btn-primary" style="background:#059669; border-color:#047857;" wire:loading.attr="disabled" wire:target="manualImportFile, importManualSelfAudit">
                    <span wire:loading.remove wire:target="importManualSelfAudit">Upload &amp; Import</span>
                    <span wire:loading wire:target="importManualSelfAudit">Mengimpor...</span>
                </button>
            </div>
        </form>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL IMPORT ICT PI                                                       --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showImportModal)
    <div style="position:fixed; inset:0; background:var(--cbm-overlay-bg, rgba(4,8,20,.70)); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:10000; padding:1.25rem;" wire:click.self="$set('showImportModal', false)">
        <form wire:submit="importPi" class="cbm-panel-card cbm-modal-card" style="max-width:480px; width:100%; padding:1.5rem !important; border-radius:0.875rem; box-shadow:0 20px 45px rgba(0,0,0,0.45); background:var(--cbm-card-bg, #ffffff) !important; border:1px solid var(--cbm-card-border, #cbd5e1);">
            <h2 style="font-size:1.05rem; font-weight:800; color:var(--cbm-text); margin:0 0 0.35rem;">Import ICT PI</h2>
            <p style="font-size:0.78rem; color:var(--cbm-text-muted); margin:0 0 1rem; line-height:1.45;">Only the sheet with DEFER and NO_DOC columns is read. Findings go to ICT Findings (PI), and document columns are filled from the Daily Report.</p>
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
    {{-- MODAL LIGHTBOX PREVIEW FOTO DEFECT                                        --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($previewPhotoUrl)
    <div style="position:fixed; inset:0; background:rgba(0,0,0,0.85); backdrop-filter:blur(6px); display:flex; align-items:center; justify-content:center; z-index:10010; padding:1.5rem;" wire:click.self="closePhotoPreview">
        <div style="background:var(--cbm-surface-high, #2C2B33); border:1px solid var(--cbm-card-border, #34333C); border-radius:12px; padding:1rem; max-width:90vw; max-height:90vh; display:flex; flex-direction:column; align-items:center; box-shadow:0 25px 50px rgba(0,0,0,0.7);">
            <div style="display:flex; justify-content:space-between; width:100%; align-items:center; margin-bottom:0.75rem;">
                <span style="color:#ffffff; font-weight:800; font-size:0.9rem;">Foto Bukti Temuan &mdash; {{ $previewPhotoTitle }}</span>
                <button type="button" wire:click="closePhotoPreview" style="background:transparent; border:none; color:#ffffff; font-size:1.5rem; cursor:pointer;">&times;</button>
            </div>
            <img src="{{ $previewPhotoUrl }}" alt="Defect Photo" style="max-width:100%; max-height:75vh; object-fit:contain; border-radius:8px;">
        </div>
    </div>
    @endif
</div>
