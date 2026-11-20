<div class="cbm-page-container">
    {{-- Header --}}
    <div class="mod-header" style="margin-bottom: 1.25rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-purple">
                Inspection &bull; Quality &amp; Defect Database
            </span>
            <h1 class="mod-title" style="margin-top: 0.25rem;">ICT Findings</h1>
            <p class="mod-subtitle">Findings from our team (PI, Self Audit) and Quality (QAA), with documents connected to the Daily Report.</p>
        </div>
        <div class="mod-actions" style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
            <button type="button"
                    wire:click="matchDocuments"
                    class="mod-btn-outline"
                    wire:loading.attr="disabled"
                    wire:target="matchDocuments"
                    title="Match findings against CML / NSRDI Daily Report documents">
                <span wire:loading.remove wire:target="matchDocuments">
                    <span style="display:inline-flex; align-items:center; gap:0.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2v6h-6"/><path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M3 22v-6h6"/><path d="M21 12a9 9 0 0 1-15 6.7L3 16"/></svg>
                        Sync CML / NSRDI Docs
                    </span>
                </span>
                <span wire:loading wire:target="matchDocuments">
                    <span style="display:inline-flex; align-items:center; gap:0.4rem;">
                        <span class="cbm-spinner"></span> Syncing...
                    </span>
                </span>
            </button>

            <button type="button"
                    wire:click="export"
                    class="mod-btn-outline"
                    wire:loading.attr="disabled"
                    wire:target="export">
                <span wire:loading.remove wire:target="export">
                    <span style="display:inline-flex; align-items:center; gap:0.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem; height:1rem;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                        Export Excel
                    </span>
                </span>
                <span wire:loading wire:target="export">
                    <span style="display:inline-flex; align-items:center; gap:0.4rem;">
                        <span class="cbm-spinner"></span> Exporting...
                    </span>
                </span>
            </button>

            <button type="button"
                    wire:click="$set('isImportModalOpen', true)"
                    class="mod-btn-outline">
                <span style="display:inline-flex; align-items:center; gap:0.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem; height:1rem;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                    Import Excel
                </span>
            </button>

            <button type="button"
                    wire:click="openCreateModal"
                    class="mod-btn-primary"
                    style="background: #0284c7; border-color: #0369a1; display: inline-flex; align-items: center; gap: 0.4rem;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1.1rem; height: 1.1rem;">
                    <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
                </svg>
                New Finding
            </button>
        </div>
    </div>

    @if(session()->has('message'))
    <div style="margin-bottom:1.25rem; padding:0.85rem 1.25rem; border-radius:0.75rem; background:rgba(16,185,129,0.12); border:1px solid rgba(16,185,129,0.3); color:#10b981; font-weight:700; font-size:0.85rem; display:flex; align-items:center; justify-content:space-between;">
        <span>{{ session('message') }}</span>
        <button type="button" onclick="this.parentElement.remove()" style="background:transparent; border:none; color:inherit; cursor:pointer; font-size:1.1rem;">&times;</button>
    </div>
    @endif

    {{-- Stats Cards (4 Cards) --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
        <div class="cbm-card" style="padding: 1.15rem; border-radius: 0.75rem; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg);">
            <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text-muted);">Total Findings</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.25rem;">{{ $stats['total'] }}</div>
            <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.35rem;">Category: {{ $activeCategory }}</div>
        </div>

        <div class="cbm-card {{ $stats['open_ict'] > 0 ? 'cbm-stat-card-amber' : 'cbm-stat-card-green' }}" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Open ICT Findings</div>
            <div class="stat-value">{{ $stats['open_ict'] }}</div>
            <div class="stat-sub">Awaiting Follow-Up Document</div>
        </div>

        <div class="cbm-card {{ $stats['physically_open'] > 0 ? 'cbm-stat-card-red' : 'cbm-stat-card-green' }}" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Physically Open on A/C</div>
            <div class="stat-value">{{ $stats['physically_open'] }}</div>
            <div class="stat-sub">Penalizing AC Score Rate</div>
        </div>

        <div class="cbm-card cbm-stat-card-green" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Closed &amp; Resolved</div>
            <div class="stat-value">{{ $stats['closed_resolved'] }}</div>
            <div class="stat-sub">Physical Defect Cleared</div>
        </div>
    </div>

    @if($qaaComparison)
    {{-- QAA vs temuan tim sendiri (PI dan Self Audit) --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
        <div class="cbm-card cbm-stat-card-green" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Also Found by Our Team</div>
            <div class="stat-value">{{ $qaaComparison['also_found'] }} <span style="font-size:0.9rem; font-weight:700;">/ {{ $qaaComparison['total'] }}</span></div>
            <div class="stat-sub">{{ number_format($qaaComparison['percent'], 1) }}% of QAA findings match PI or Self Audit on the same aircraft</div>
        </div>
        @if($qaaComparison['average_lead_days'] !== null)
        <div class="cbm-card cbm-stat-card-green" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Average Days Earlier</div>
            <div class="stat-value">{{ number_format($qaaComparison['average_lead_days'], 1) }}</div>
            <div class="stat-sub">Only for QAA findings that have a date</div>
        </div>
        @endif
        <div class="cbm-card {{ count($qaaComparison['not_audited']) > 0 ? 'cbm-stat-card-amber' : 'cbm-stat-card-green' }}" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">QAA Aircraft Not Audited by Our Team</div>
            <div class="stat-value">{{ count($qaaComparison['not_audited']) }}</div>
            @if(count($qaaComparison['not_audited']) > 0)
            <details class="stat-sub" style="cursor:pointer;">
                <summary>Show aircraft</summary>
                <div style="margin-top:0.35rem; line-height:1.5;">{{ implode(', ', $qaaComparison['not_audited']) }}</div>
            </details>
            @else
            <div class="stat-sub">Every QAA aircraft has PI or Self Audit findings</div>
            @endif
        </div>
    </div>
    @endif

    {{-- Main Container Card --}}
    <div class="mod-card mod-card-accent-purple">
        {{-- Category Tabs --}}
        <div class="cbm-tabs" style="display:flex; gap:0.5rem; padding:0.75rem 1.25rem 0; border-bottom:1px solid var(--cbm-divider); overflow-x:auto;">
            <button type="button"
                    wire:click="setCategory('ALL')"
                    class="cbm-tab {{ $activeCategory === 'ALL' ? 'active' : '' }}">
                All Findings
            </button>
            <button type="button"
                    wire:click="setCategory('PI')"
                    class="cbm-tab {{ $activeCategory === 'PI' ? 'active' : '' }}">
                Findings PI
            </button>
            <button type="button"
                    wire:click="setCategory('QAA')"
                    class="cbm-tab {{ $activeCategory === 'QAA' ? 'active' : '' }}">
                Findings Quality
            </button>
            <button type="button"
                    wire:click="setCategory('SELF_AUDIT')"
                    class="cbm-tab {{ $activeCategory === 'SELF_AUDIT' ? 'active' : '' }}">
                Self Audit Findings
            </button>
        </div>

        {{-- Toolbar Filters (Like Daily Report) --}}
        <div class="mod-toolbar">
            <div style="display:flex; gap:0.65rem; flex-wrap:wrap; align-items:center; flex: 1 1 auto;">
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Search No. Finding, AC Reg, Description, No Doc..."
                       class="cbm-input-control"
                       style="min-width: 260px; flex: 1 1 240px;">

                @if($activeCategory !== 'QAA')
                <input type="date"
                       wire:model.live="dateFilter"
                       class="cbm-input-control"
                       style="width: 140px;"
                       title="Filter by Date">
                @else
                <select wire:model.live="ownFindingFilter" class="cbm-select-control" style="min-width: 170px;">
                    <option value="">All QAA Findings</option>
                    <option value="found">Also found by our team</option>
                    <option value="not_found">Not found by our team</option>
                </select>
                @endif

                <select wire:model.live="operatorFilter" class="cbm-select-control" style="min-width: 120px;">
                    <option value="">All Operators</option>
                    @foreach($operatorOptions as $op)
                        <option value="{{ $op }}">{{ $op }}</option>
                    @endforeach
                </select>

                <select wire:model.live="stationFilter" class="cbm-select-control" style="min-width: 120px;">
                    <option value="">All Stations</option>
                    @foreach($stationOptions as $sta)
                        <option value="{{ $sta }}">{{ $sta }}</option>
                    @endforeach
                </select>

                <select wire:model.live="statusFilter" class="cbm-select-control" style="min-width: 130px;">
                    <option value="">All ICT Status</option>
                    <option value="Open">ICT Open</option>
                    <option value="Closed">ICT Closed</option>
                </select>

                <select wire:model.live="physicalStatusFilter" class="cbm-select-control" style="min-width: 150px;">
                    <option value="">All Physical Status</option>
                    <option value="Open">Physically Open</option>
                    <option value="Closed">Physically Closed</option>
                </select>

                @if($search || $dateFilter || $operatorFilter || $stationFilter || $statusFilter || $physicalStatusFilter || $ownFindingFilter)
                <button type="button"
                        wire:click="resetFilters"
                        class="mod-btn-outline"
                        style="padding: 0.45rem 0.75rem; font-size: 0.75rem;"
                        title="Reset Filters">
                    Clear Filters
                </button>
                @endif
            </div>
        </div>

        {{-- Table View --}}
        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th style="width:3rem;">NO</th>
                        @if($activeCategory === 'PI')
                            <th>NO_REC</th>
                            <th>NOMOR</th>
                            <th>PERIODE</th>
                            <th>PERFORM_DATE</th>
                            <th>SCHEDULE_TYPE</th>
                            <th>PROVIDER</th>
                            <th>AC</th>
                            <th>STATION</th>
                            <th>INSPECTOR</th>
                            <th>SCOPE</th>
                            <th>FINDING_DESCRIPTION</th>
                            <th>DUE_DATE</th>
                            <th>STATUS</th>
                            <th>CLOSED_DATE</th>
                        @elseif($activeCategory === 'QAA')
                            <th>SCHEDULE_TYPE</th>
                            <th>PROVIDER</th>
                            <th>A/C REG or STA</th>
                            <th>AREA_DEPT</th>
                            <th>MONTH SUBMITTED</th>
                            <th>NO_REC</th>
                            <th>FINDING_DESCRIPTION</th>
                            <th>CORRECTIVE_ACTION</th>
                            <th>STATUS</th>
                        @else
                            <th>DATE</th>
                            <th>NO. FINDING</th>
                            <th>CAT</th>
                            <th>OPERATOR</th>
                            <th>REG A/C</th>
                            <th>STATION / AREA</th>
                            <th>DEFECT DESCRIPTION</th>
                            <th>STATUS ICT</th>
                        @endif
                        <th>DEFER</th>
                        <th>NO_DOC</th>
                        <th>STATUS DOC</th>
                        <th>CLOSED DATE</th>
                        <th>STA</th>
                        @if($activeCategory === 'QAA')
                            <th>ALSO FOUND BY OUR TEAM</th>
                        @elseif($activeCategory !== 'PI')
                            <th>PHYSICAL STATUS</th>
                            <th>REMARKS</th>
                        @endif
                        <th style="text-align:right;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($findings as $index => $finding)
                        <tr wire:key="ict-row-{{ $finding->id }}">
                            <td>{{ $findings->firstItem() + $index }}</td>
                            @if($activeCategory === 'PI')
                                <td style="white-space:nowrap;">{{ $finding->no_rec ?: '-' }}</td>
                                <td style="font-weight:700; white-space:nowrap;">{{ $finding->nomor ?: $finding->no_finding }}</td>
                                <td style="white-space:nowrap;">{{ $finding->periode ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    @php $performedOn = $finding->perform_date ?: $finding->date; @endphp
                                    {{ $performedOn ? \Carbon\Carbon::parse($performedOn)->format('d M Y') : '-' }}
                                </td>
                                <td>{{ $finding->schedule_type ?: '-' }}</td>
                                <td>{{ $finding->provider ?: ($finding->operator ?: '-') }}</td>
                                <td><div class="mod-aircraft-name">{{ $finding->aircraft_registration ?: '-' }}</div></td>
                                <td>{{ $finding->station ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    {{ $finding->inspector_name ?: '-' }}
                                    @if($finding->inspector_id)
                                        <div style="font-size:.7rem; color:var(--cbm-text-muted);">{{ $finding->inspector_id }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">{{ $finding->scope ?: ($finding->area_dept ?: '-') }}</td>
                                <td style="max-width:320px; min-width:240px; white-space:normal; font-size:0.8rem;">{{ $finding->defect_description ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ $finding->due_date ? $finding->due_date->format('d M Y') : '-' }}</td>
                                @include('livewire.partials.ict-status-cell')
                                <td style="white-space:nowrap;">{{ $finding->closed_date ? $finding->closed_date->format('d M Y') : '-' }}</td>
                            @elseif($activeCategory === 'QAA')
                                <td>{{ $finding->schedule_type ?: '-' }}</td>
                                <td>{{ $finding->provider ?: ($finding->operator ?: '-') }}</td>
                                <td><div class="mod-aircraft-name">{{ $finding->aircraft_registration ?: '-' }}</div></td>
                                <td style="white-space:nowrap;">{{ $finding->area_dept ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ $finding->month_submitted ?: '-' }}</td>
                                <td style="font-weight:700; white-space:nowrap;">{{ $finding->no_rec ?: $finding->no_finding }}</td>
                                <td style="max-width:320px; min-width:240px; white-space:normal; font-size:0.8rem;">{{ $finding->defect_description ?: '-' }}</td>
                                <td title="{{ $finding->remarks }}" style="max-width:240px; min-width:180px; white-space:normal; font-size:0.75rem; color:var(--cbm-text-muted);">{{ \Illuminate\Support\Str::limit((string) $finding->remarks, 90) ?: '-' }}</td>
                                @include('livewire.partials.ict-status-cell')
                            @else
                                <td style="white-space:nowrap;">{{ $finding->date ? \Carbon\Carbon::parse($finding->date)->format('d M Y') : '-' }}</td>
                                <td style="font-weight:700; white-space:nowrap;">{{ $finding->no_finding }}</td>
                                <td>
                                    <span style="font-size:0.7rem; font-weight:800; padding:0.15rem 0.45rem; border-radius:4px; border:1px solid rgba(148,163,200,0.25); background:var(--cbm-input-bg);">
                                        {{ $finding->category }}
                                    </span>
                                </td>
                                <td>{{ $finding->operator ?: '-' }}</td>
                                <td><div class="mod-aircraft-name">{{ $finding->aircraft_registration }}</div></td>
                                <td style="white-space:nowrap;">
                                    {{ $finding->station ?: '-' }}
                                    @if($finding->area_dept)
                                        <div style="font-size:.7rem; color:var(--cbm-text-muted);">{{ $finding->area_dept }}</div>
                                    @endif
                                </td>
                                <td style="max-width:320px; white-space:normal; font-size:0.8rem;">
                                    {{ $finding->defect_description ?: '-' }}
                                    @if($finding->photo_path)
                                        <div style="margin-top:0.25rem;">
                                            <button type="button"
                                                    wire:click="openPhotoPreview('{{ Storage::url($finding->photo_path) }}', '{{ $finding->no_finding }}')"
                                                    style="background:none; border:none; padding:0; font-size:0.72rem; font-weight:700; color:#0284c7; text-decoration:underline; cursor:pointer; display:inline-flex; align-items:center; gap:0.25rem;">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                                Photo Evidence
                                            </button>
                                        </div>
                                    @endif
                                </td>
                                @include('livewire.partials.ict-status-cell')
                            @endif

                            @include('livewire.partials.ict-doc-cells')

                            @if($activeCategory === 'QAA')
                                <td style="white-space:nowrap; font-size:0.78rem;">
                                    @if($finding->ownFinding)
                                        @php $ownDate = $finding->ownFinding->date ?: $finding->ownFinding->perform_date; @endphp
                                        <div style="font-weight:800; color:#10b981;">{{ $finding->ownFinding->category === 'SELF_AUDIT' ? 'Self Audit' : 'PI' }} &bull; {{ $finding->ownFinding->nomor ?: $finding->ownFinding->no_finding }}</div>
                                        <div style="font-size:.7rem; color:var(--cbm-text-muted);">
                                            Found {{ $ownDate ? \Carbon\Carbon::parse($ownDate)->format('d M Y') : '-' }}
                                            @if(($finding->own_finding_lead_days ?? 0) > 0)
                                                &bull; {{ $finding->own_finding_lead_days }} days earlier
                                            @endif
                                        </div>
                                    @else
                                        <span style="color:var(--cbm-text-muted);">-</span>
                                    @endif
                                </td>
                            @elseif($activeCategory !== 'PI')
                                <td style="white-space:nowrap;">
                                    @if($finding->isPhysicallyOpenOnAircraft())
                                        <span class="mod-badge-open" style="border-color:rgba(239,68,68,0.4);"><span class="mod-badge-dot" style="background:#f87171;"></span>Open on A/C</span>
                                    @else
                                        <span class="mod-badge-closed" style="border-color:rgba(16,185,129,0.4);"><span class="mod-badge-dot" style="background:#34d399;"></span>Resolved</span>
                                    @endif
                                </td>
                                <td style="max-width:180px; white-space:normal; font-size:0.75rem; color:var(--cbm-text-muted);">{{ $finding->remarks ?: '-' }}</td>
                            @endif

                            @include('livewire.partials.ict-action-cell')
                        </tr>
                    @empty
                        <tr>
                            <td colspan="30">
                                <div class="mod-empty">
                                    <div class="mod-empty-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/></svg>
                                    </div>
                                    <div class="mod-empty-title">No findings found</div>
                                    <div class="mod-empty-sub">Adjust your search, filter, or import new findings.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($findings->hasPages())
            <div class="mod-pagination">{{ $findings->links('pagination::tailwind') }}</div>
        @endif
    </div>

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL 1: CREATE NEW FINDING                                              --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showCreateModal)
    <div class="cbm-modal-overlay" x-data x-on:keydown.escape.window="$wire.closeCreateModal()" wire:click.self="closeCreateModal" style="display:flex;">
        <div class="cbm-modal-panel" style="max-width:32rem;" @click.stop>
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">New ICT Finding</div>
                    <div class="cbm-modal-subtitle">Log a manual finding to trigger automatic CML/NSRDI matching</div>
                </div>
                <button class="cbm-modal-close" wire:click="closeCreateModal" aria-label="Close">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="cbm-modal-body">
                <div style="display:grid; grid-template-columns: repeat(2, 1fr); gap: 0.85rem;">
                    <div class="cbm-form-group">
                        <label class="cbm-form-label">Category</label>
                        <select wire:model.live="f_category" class="cbm-select-control" style="width:100%;">
                            <option value="PI">PI (Production)</option>
                            <option value="QAA">QAA (Quality)</option>
                        </select>
                        @error('f_category') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="cbm-form-group">
                        <label class="cbm-form-label">No. Finding</label>
                        <input type="text" wire:model="f_no_finding" class="cbm-input-control" style="width:100%;">
                        @error('f_no_finding') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="cbm-form-group">
                        <label class="cbm-form-label">Date</label>
                        <input type="date" wire:model="f_date" class="cbm-input-control" style="width:100%;">
                        @error('f_date') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="cbm-form-group">
                        <label class="cbm-form-label">Operator</label>
                        <select wire:model="f_operator" class="cbm-select-control" style="width:100%;">
                            <option value="JT">JT (Lion Air)</option>
                            <option value="ID">ID (Batik Air)</option>
                            <option value="IW">IW (Wings Air)</option>
                            <option value="IU">IU (Super Air Jet)</option>
                        </select>
                        @error('f_operator') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="cbm-form-group">
                        <label class="cbm-form-label">AC Registration</label>
                        <input type="text" wire:model="f_ac_reg" placeholder="e.g. PK-LOP" class="cbm-input-control" style="width:100%; text-transform:uppercase;">
                        @error('f_ac_reg') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="cbm-form-group">
                        <label class="cbm-form-label">Station</label>
                        <input type="text" wire:model="f_station" class="cbm-input-control" style="width:100%; text-transform:uppercase;">
                        @error('f_station') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="cbm-form-group">
                    <label class="cbm-form-label">Area / Dept</label>
                    <input type="text" wire:model="f_area_dept" placeholder="e.g. CABIN, GALLEYS, LAVATORY" class="cbm-input-control" style="width:100%;">
                    @error('f_area_dept') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>

                <div class="cbm-form-group">
                    <label class="cbm-form-label">Defect Description</label>
                    <textarea wire:model="f_defect_description" rows="3" class="cbm-form-textarea" placeholder="Detail defect description..."></textarea>
                    @error('f_defect_description') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>

                <div class="cbm-form-group">
                    <label class="cbm-form-label">Photo Evidence (Optional)</label>
                    <input type="file" wire:model="photoFile" accept="image/*" class="cbm-input-control" style="width:100%; font-size:0.8rem;">
                    @error('photoFile') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>

                <div class="cbm-form-group" style="margin-bottom:0;">
                    <label class="cbm-form-label">Remarks</label>
                    <input type="text" wire:model="f_remarks" class="cbm-input-control" style="width:100%;">
                </div>
            </div>
            <div class="cbm-modal-footer">
                <button type="button" wire:click="closeCreateModal" class="mod-btn-outline">Cancel</button>
                <button type="button" wire:click="saveNewFinding" class="mod-btn-primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="saveNewFinding">Save Finding</span>
                    <span wire:loading wire:target="saveNewFinding"><span class="cbm-spinner"></span> Saving...</span>
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL 2: EDIT FINDING                                                    --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showEditModal)
    <div class="cbm-modal-overlay" x-data x-on:keydown.escape.window="$wire.closeEditModal()" wire:click.self="closeEditModal" style="display:flex;">
        <div class="cbm-modal-panel" style="max-width:27.5rem;" @click.stop>
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">Update Finding</div>
                    <div class="cbm-modal-subtitle">Update status and follow-up remarks</div>
                </div>
                <button class="cbm-modal-close" wire:click="closeEditModal" aria-label="Close">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="cbm-modal-body">
                <div class="cbm-form-group">
                    <label class="cbm-form-label">ICT Status</label>
                    <select wire:model.live="editStatus" class="cbm-form-select {{ $editStatus === 'Open' ? 'cbm-status-open' : 'cbm-status-closed' }}">
                        <option value="Open">Open</option>
                        <option value="Closed">Closed</option>
                    </select>
                    @error('editStatus') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>

                <div class="cbm-form-group" style="margin-bottom:0;">
                    <label class="cbm-form-label">Remarks</label>
                    <textarea wire:model="editRemarks" class="cbm-form-textarea" placeholder="Remarks / action taken..."></textarea>
                    @error('editRemarks') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="cbm-modal-footer">
                <button type="button" wire:click="closeEditModal" class="mod-btn-outline">Cancel</button>
                <button type="button" wire:click="saveFinding" class="mod-btn-primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="saveFinding">Save Changes</span>
                    <span wire:loading wire:target="saveFinding"><span class="cbm-spinner"></span> Saving...</span>
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL 3: IMPORT EXCEL                                                    --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($isImportModalOpen)
    <div class="cbm-modal-overlay" x-data x-on:keydown.escape.window="$wire.set('isImportModalOpen', false)" wire:click.self="$set('isImportModalOpen', false)" style="display:flex;">
        <div class="cbm-modal-panel" @click.stop>
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">Import ICT Findings</div>
                    <div class="cbm-modal-subtitle">PI reads only the sheet with DEFER and NO_DOC. QAA reads every sheet with NO_REC. Document columns come from the Daily Report.</div>
                </div>
                <button class="cbm-modal-close" wire:click="$set('isImportModalOpen', false)" aria-label="Close">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="import">
                <div class="cbm-modal-body">
                    <div class="cbm-form-group">
                        <label class="cbm-form-label">Target Category</label>
                        <select wire:model.live="importCategory" class="cbm-select-control" style="width:100%;">
                            <option value="PI">Findings PI</option>
                            <option value="QAA">Findings Quality</option>
                        </select>
                    </div>

                    <div class="cbm-upload-zone">
                        <input type="file" wire:model="importFile" accept=".xlsx,.xls,.csv">
                        <div class="cbm-upload-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                        </div>
                        <div class="cbm-upload-title">{{ $importFile ? $importFile->getClientOriginalName() : 'Click or drop file to upload' }}</div>
                        <div class="cbm-upload-sub">Supports .xlsx, .xls, .csv up to 10MB</div>
                        <div class="cbm-upload-badge">@if($importCategory === 'PI')<span>NOMOR</span><span>AC</span><span>FINDING_DESCRIPTION</span><span>DEFER</span><span>NO_DOC</span>@else<span>NO_REC</span><span>A/C REG or STA</span><span>FINDING_DESCRIPTION</span>@endif</div>
                        <div wire:loading wire:target="importFile" style="margin-top:.75rem; font-size:.8125rem; color:var(--cbm-text-muted);">Uploading file...</div>
                    </div>
                    @error('importFile') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-modal-footer">
                    <button type="button" wire:click="$set('isImportModalOpen', false)" class="mod-btn-outline">Cancel</button>
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="importFile, import">
                        <span wire:loading.remove wire:target="import">Upload &amp; Import</span>
                        <span wire:loading wire:target="import"><span class="cbm-spinner"></span> Importing...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Photo Preview Modal --}}
    @if($previewPhotoUrl)
    <div class="cbm-modal-overlay" style="display:flex; z-index:10050;" wire:click.self="closePhotoPreview">
        <div class="cbm-modal-panel" style="max-width:36rem; padding:1.25rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.75rem;">
                <div style="font-weight:800; font-size:0.95rem; color:var(--cbm-text);">{{ $previewPhotoTitle ?: 'Finding Photo Evidence' }}</div>
                <button type="button" wire:click="closePhotoPreview" style="background:none; border:none; font-size:1.25rem; color:var(--cbm-text-muted); cursor:pointer;">✕</button>
            </div>
            <div style="text-align:center;">
                <img src="{{ $previewPhotoUrl }}" alt="Photo Evidence" style="max-width:100%; max-height:70vh; border-radius:6px; object-fit:contain;">
            </div>
        </div>
    </div>
    @endif
</div>

