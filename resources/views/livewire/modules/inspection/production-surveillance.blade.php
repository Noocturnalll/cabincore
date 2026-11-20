<div class="cbm-page-container">
    {{-- Header --}}
    <div class="mod-header" style="margin-bottom: 1.25rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-blue">
                Inspection &bull; Production &amp; Line Surveillance
            </span>
            <h1 class="mod-title" style="margin-top: 0.25rem;">Production Surveillance</h1>
            <p class="mod-subtitle">Production inspection findings (ICT PI) with automatic 85% matching to CML / NSRDI and AC Surveillance Score Rate.</p>
        </div>
        <div class="mod-actions" style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
            <button type="button"
                    wire:click="matchDocuments"
                    class="mod-btn-outline"
                    style="display: inline-flex; align-items: center; gap: 0.4rem;">
                <span>Sync CML / NSRDI Docs</span>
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

    {{-- Stats Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
        <div class="cbm-card" style="padding: 1.15rem; border-radius: 0.75rem; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg);">
            <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text-muted);">Total Findings (PI)</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.25rem;">{{ $stats['total_findings'] }}</div>
            <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.35rem;">All Stations &amp; Fleet</div>
        </div>
        <div class="cbm-card {{ $stats['open_findings'] > 0 ? 'cbm-stat-card-amber' : 'cbm-stat-card-green' }}" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Open ICT Findings</div>
            <div class="stat-value">{{ $stats['open_findings'] }}</div>
            <div class="stat-sub">Awaiting Follow-Up Doc</div>
        </div>
        <div class="cbm-card cbm-stat-card-green" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Closed ICT Findings</div>
            <div class="stat-value">{{ $stats['closed_findings'] }}</div>
            <div class="stat-sub">Document Issued / Resolved</div>
        </div>
        <div class="cbm-card cbm-stat-card-blue" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Matched CML / NSRDI</div>
            <div class="stat-value">{{ $stats['matched_docs'] }}</div>
            <div class="stat-sub">&ge; 85% Auto-Matched</div>
        </div>
    </div>

    {{-- Main Table Card --}}
    <div class="mod-card mod-card-accent-blue">
        <div class="mod-toolbar" style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--cbm-card-border); display: flex; flex-wrap: wrap; gap: 0.75rem; justify-content: space-between; align-items: center;">
            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center;">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search No. Finding, AC Reg, Defect, No. Doc..." class="cbm-input-control" style="min-width: 260px;">
                <select wire:model.live="stationFilter" class="cbm-select-control">
                    <option value="">All Stations</option>
                    @foreach($stationOptions as $staOpt)
                        <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                    @endforeach
                </select>
                <select wire:model.live="statusFilter" class="cbm-select-control">
                    <option value="">All ICT Status</option>
                    <option value="Open">Open</option>
                    <option value="Closed">Closed</option>
                </select>
            </div>
            <div style="font-size: 0.8rem; color: var(--cbm-text-muted);">
                Showing <strong>{{ $findings->total() }}</strong> records
            </div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table capacity-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">NO</th>
                        <th>DATE</th>
                        <th>NO. FINDING</th>
                        <th>OPERATOR / AC REG</th>
                        <th>STATION / AREA</th>
                        <th>DEFECT DESCRIPTION</th>
                        <th>PEAK DOC (CML / NSRDI)</th>
                        <th style="text-align:center;">DOC STATUS</th>
                        <th>ICT STATUS</th>
                        <th style="text-align:right;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($findings as $index => $f)
                        <tr wire:key="prd-srv-{{ $f->id }}">
                            <td>{{ $findings->firstItem() + $index }}</td>
                            <td style="white-space:nowrap;">{{ $f->date ? \Carbon\Carbon::parse($f->date)->format('d M Y') : '-' }}</td>
                            <td style="font-weight: 800; color: var(--cbm-blue, #38bdf8);">{{ $f->no_finding }}</td>
                            <td>
                                <span style="font-weight: 700;">{{ $f->operator ?: '-' }}</span>
                                @if($f->aircraft_registration)
                                <span style="margin-left:0.3rem; font-weight:800; color:#38bdf8; background:rgba(56,189,248,0.12); padding:0.15rem 0.45rem; border-radius:4px; font-size:0.75rem;">
                                    {{ $f->aircraft_registration }}
                                </span>
                                @endif
                            </td>
                            <td>
                                <div style="font-weight: 700;">{{ $f->station ?: '-' }}</div>
                                @if($f->area_dept)
                                <div style="font-size:0.72rem; color:var(--cbm-text-muted);">{{ $f->area_dept }}</div>
                                @endif
                            </td>
                            <td style="text-align: left; font-size: 0.82rem; max-width: 280px;">
                                <div>{{ $f->defect_description }}</div>
                                @if($f->remarks)
                                <div style="font-size:0.72rem; color:var(--cbm-text-muted); margin-top:0.15rem;">Remarks: {{ $f->remarks }}</div>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">
                                @if($f->no_doc)
                                    <div style="font-weight:800; color:var(--cbm-text);">{{ $f->doc_source }} &mdash; {{ $f->no_doc }}</div>
                                    @if($f->defer)
                                        <div style="font-size:0.7rem; color:var(--cbm-text-muted);">Defer: {{ $f->defer }}</div>
                                    @endif
                                @elseif($f->match_hint)
                                    <span style="font-size:0.72rem; color:#f59e0b; font-weight:600;">Hint: {{ $f->match_hint }}</span>
                                @else
                                    <span style="color:var(--cbm-text-muted);">-</span>
                                @endif
                            </td>
                            <td style="text-align:center;">
                                @if($f->no_doc)
                                    <span style="font-size:0.7rem; font-weight:800; padding:0.15rem 0.5rem; border-radius:4px; background:{{ strcasecmp((string)$f->doc_status, 'closed') === 0 ? 'rgba(16,185,129,0.18)' : 'rgba(245,158,11,0.18)' }}; color:{{ strcasecmp((string)$f->doc_status, 'closed') === 0 ? '#10b981' : '#f59e0b' }};">
                                        {{ strtoupper($f->doc_status ?: 'OPEN') }}
                                    </span>
                                @else
                                    <span style="color:var(--cbm-text-muted);">-</span>
                                @endif
                            </td>
                            <td>
                                @if($f->status === 'Closed')
                                    <span class="mod-badge-closed"><span class="mod-badge-dot"></span>Closed</span>
                                @else
                                    <span class="mod-badge-progress" style="background:rgba(239,68,68,0.15); color:#ef4444; border-color:rgba(239,68,68,0.3);"><span class="mod-badge-dot" style="background:#ef4444;"></span>Open</span>
                                @endif
                            </td>
                            <td style="text-align:right;">
                                <button type="button" wire:click="editFinding({{ $f->id }})" class="mod-btn-outline" style="padding:0.25rem 0.65rem; font-size:0.75rem;">
                                    Edit
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="padding: 2.5rem; text-align: center; color: var(--cbm-text-muted);">
                                No Production Surveillance findings found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($findings->hasPages())
        <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--cbm-divider);">
            {{ $findings->links() }}
        </div>
        @endif
    </div>

    {{-- Modal Create / Edit Production Surveillance Finding --}}
    @if($showCreateModal)
    <div class="cbm-modal-overlay" wire:click.self="closeCreateModal" style="display:flex;">
        <div class="cbm-modal-panel" style="max-width:34rem;" @click.stop>
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">{{ $editingId ? 'Edit Finding' : 'New Production Surveillance Finding' }}</div>
                    <div class="cbm-modal-subtitle">Automatically matches with CML / NSRDI (&ge; 85%) and updates AC Surveillance</div>
                </div>
                <button class="cbm-modal-close" wire:click="closeCreateModal" aria-label="Close">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit.prevent="saveFinding">
                <div class="cbm-modal-body">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.85rem;">
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">No. Finding</label>
                            <input type="text" wire:model="f_no_finding" class="cbm-input-control" style="width:100%;">
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Date *</label>
                            <input type="date" wire:model="f_date" class="cbm-input-control" style="width:100%;">
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Operator (AOC) *</label>
                            <select wire:model="f_operator" class="cbm-select-control" style="width:100%;">
                                <option value="JT">Lion Air (JT)</option>
                                <option value="ID">Batik Air (ID)</option>
                                <option value="IU">Super Air Jet (IU)</option>
                                <option value="IW">Wings Air (IW)</option>
                            </select>
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">AC Reg *</label>
                            <input type="text" wire:model="f_ac_reg" placeholder="e.g. PK-LOP" class="cbm-input-control" style="width:100%; text-transform:uppercase;">
                            @error('f_ac_reg') <span style="color:#f87171;font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Station *</label>
                            <input type="text" wire:model="f_station" placeholder="e.g. CGK" class="cbm-input-control" style="width:100%; text-transform:uppercase;">
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Area *</label>
                            <select wire:model="f_area_dept" class="cbm-select-control" style="width:100%;">
                                <option value="CABIN">CABIN</option>
                                <option value="COCKPIT">COCKPIT</option>
                                <option value="GALLEYS">GALLEYS</option>
                                <option value="LAVATORIES">LAVATORIES</option>
                                <option value="DOORS">DOORS</option>
                                <option value="EXTERIOR">EXTERIOR</option>
                                <option value="OTHERS">OTHERS</option>
                            </select>
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Inspector Name</label>
                            <input type="text" wire:model="f_inspector_name" class="cbm-input-control" style="width:100%;">
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">ICT Status</label>
                            <select wire:model="f_status" class="cbm-select-control" style="width:100%;">
                                <option value="Open">Open</option>
                                <option value="Closed">Closed</option>
                            </select>
                        </div>
                        <div class="cbm-form-group" style="grid-column:1 / -1; margin-bottom:0;">
                            <label class="cbm-form-label">Defect Description *</label>
                            <textarea wire:model="f_defect_description" rows="3" class="cbm-form-textarea" placeholder="Describe the defect found on the aircraft..."></textarea>
                            @error('f_defect_description') <span style="color:#f87171;font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group" style="grid-column:1 / -1; margin-bottom:0;">
                            <label class="cbm-form-label">Remarks</label>
                            <input type="text" wire:model="f_remarks" class="cbm-input-control" style="width:100%;" placeholder="Optional follow-up notes...">
                        </div>
                    </div>
                </div>
                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeCreateModal" class="mod-btn-outline">Cancel</button>
                    <button type="submit" class="mod-btn-primary">Save Finding</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
