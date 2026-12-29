<div class="cbm-page-container">
    {{-- Top Navigation Sub-Tabs --}}
    <div style="display: flex; gap: 0.5rem; margin-bottom: 1.25rem; border-bottom: 1px solid var(--cbm-card-border); padding-bottom: 0.75rem; flex-wrap: wrap;">
        <a href="{{ route('modules.inspection.pn-master') }}" wire:navigate style="padding: 0.5rem 1rem; border-radius: 0.5rem; font-size: 0.85rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.45rem; background: var(--cbm-card-bg, #fff); color: var(--cbm-text, #1e293b); border: 1px solid var(--cbm-card-border, #e2e8f0);">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 6h10"/><path d="M6 10h10"/></svg>
            P/N Master Catalog (AMM / CMM / IPC)
        </a>
        <a href="{{ route('modules.inspection.pn-investigate') }}" wire:navigate style="padding: 0.5rem 1rem; border-radius: 0.5rem; font-size: 0.85rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.45rem; background: var(--cbm-primary, #2563eb); color: #fff;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            P/N Investigation Tickets
        </a>
        <a href="{{ route('manual.index') }}" wire:navigate style="padding: 0.5rem 1rem; border-radius: 0.5rem; font-size: 0.85rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.45rem; background: var(--cbm-card-bg, #fff); color: var(--cbm-text, #1e293b); border: 1px solid var(--cbm-card-border, #e2e8f0);">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            Manual Reference Docs
        </a>
    </div>

    {{-- Header --}}
    <div class="mod-header" style="margin-bottom: 1.25rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-orange">
                Inspection &bull; EMRO &amp; NSRDI Part Verification
            </span>
            <h1 class="mod-title" style="margin-top: 0.25rem;">P/N Investigation</h1>
            <p class="mod-subtitle">Support ticket &amp; request system for NSRDI defects with missing or mismatched Part Numbers — IPC / CMM / AMM lookup.</p>
        </div>
        <div class="mod-actions" style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
            <button type="button"
                    wire:click="export"
                    class="mod-btn-outline"
                    style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight:700;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export Excel
            </button>
            <button type="button"
                    wire:click="openRequestModal"
                    class="mod-btn-primary"
                    style="background: #252943; border-color: #252943; display: inline-flex; align-items: center; gap: 0.4rem; font-weight:700;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1.1rem; height: 1.1rem;">
                    <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
                </svg>
                New P/N Request
            </button>
        </div>
    </div>

    @if(session()->has('message'))
    <div style="margin-bottom:1.25rem; padding:0.85rem 1.25rem; border-radius:0.75rem; background:rgba(16,185,129,0.12); border:1px solid rgba(16,185,129,0.3); color:#3A4EFB; font-weight:700; font-size:0.85rem; display:flex; align-items:center; justify-content:space-between;">
        <span>{{ session('message') }}</span>
        <button type="button" onclick="this.parentElement.remove()" style="background:transparent; border:none; color:inherit; cursor:pointer; font-size:1.1rem;">&times;</button>
    </div>
    @endif

    {{-- Stats Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
        <div class="cbm-card" style="padding: 1.15rem; border-radius: 0.75rem; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg);">
            <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text-muted);">Total P/N Requests</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.25rem;">{{ $stats['total_tickets'] }}</div>
            <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.35rem;">EMRO &amp; NSRDI Support Tickets</div>
        </div>
        <div class="cbm-card {{ $stats['open_tickets'] > 0 ? 'cbm-stat-card-amber' : 'cbm-stat-card-green' }}" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Open / In Progress</div>
            <div class="stat-value">{{ $stats['open_tickets'] }}</div>
            <div class="stat-sub">Awaiting P/N Verification</div>
        </div>
        <div class="cbm-card cbm-stat-card-blue" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">P/N Mismatch Cases</div>
            <div class="stat-value">{{ $stats['mismatch_tickets'] }}</div>
            <div class="stat-sub">EMRO vs Physical Part</div>
        </div>
        <div class="cbm-card cbm-stat-card-green" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Solved</div>
            <div class="stat-value">{{ $stats['solved_tickets'] }}</div>
            <div class="stat-sub">Valid P/N Identified &amp; Solved</div>
        </div>
    </div>

    {{-- Main Table Card --}}
    <div class="mod-card mod-card-accent-blue">
        <div class="mod-toolbar" style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--cbm-card-border); display: flex; flex-wrap: wrap; gap: 0.75rem; justify-content: space-between; align-items: center;">
            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center;">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search Ticket, NSRDI, AC Reg, P/N, Part Name, IPC..." class="cbm-input-control" style="min-width: 280px;">
                <select wire:model.live="issueFilter" class="cbm-select-control" style="max-width:220px;">
                    <option value="">All Issue Types</option>
                    @foreach(\App\Models\PnInvestigation::getIssueTypes() as $key => $label)
                        <option value="{{ $key }}">{{ $key }}</option>
                    @endforeach
                </select>
                <select wire:model.live="storeFilter" class="cbm-select-control">
                    <option value="">All Store Status</option>
                    <option value="Waiting Store">Waiting Store</option>
                    <option value="Ready at Store">Ready at Store</option>
                </select>
                <select wire:model.live="statusFilter" class="cbm-select-control">
                    <option value="">All Status</option>
                    <option value="Open">Open</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Solved">Solved</option>
                </select>
            </div>
            <div style="font-size: 0.8rem; color: var(--cbm-text-muted);">
                Showing <strong>{{ $investigations->total() }}</strong> P/N tickets
            </div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table capacity-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">NO</th>
                        <th>TICKET NO / DATE</th>
                        <th>NSRDI NO / AC REG</th>
                        <th>ISSUE SITUATION</th>
                        <th>DEFECT DESCRIPTION</th>
                        <th>VALID P/N &amp; PART NAME</th>
                        <th>IPC / CMM / AMM REF</th>
                        <th>STORE STATUS</th>
                        <th>STATUS</th>
                        <th style="text-align:right;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($investigations as $index => $i)
                        <tr wire:key="inv-pn-{{ $i->id }}">
                            <td>{{ $investigations->firstItem() + $index }}</td>
                            <td style="white-space:nowrap;">
                                <div style="font-weight: 800; color: #f87171;">{{ $i->ticket_no }}</div>
                                <div style="font-size: 0.72rem; color: var(--cbm-text-muted);">{{ $i->request_date ? $i->request_date->format('d M Y') : '-' }}</div>
                            </td>
                            <td style="white-space:nowrap;">
                                <div style="font-weight: 800; color: var(--cbm-text);">{{ $i->nsrdi_number ?: '-' }}</div>
                                <div style="font-size: 0.74rem; color: #38bdf8; font-weight: 700;">
                                    {{ $i->aircraft_registration }}
                                    @if($i->aoc) <span style="color:var(--cbm-text-muted);">({{ $i->aoc }})</span> @endif
                                </div>
                            </td>
                            <td>
                                <span style="font-size:0.72rem; font-weight:800; padding:0.15rem 0.5rem; border-radius:4px; background:{{ $i->issue_type === \App\Models\PnInvestigation::ISSUE_PN_MISMATCH ? 'rgba(239,68,68,0.15)' : 'rgba(245,158,11,0.15)' }}; color:{{ $i->issue_type === \App\Models\PnInvestigation::ISSUE_PN_MISMATCH ? '#252943' : '#33A4FA' }};">
                                    {{ $i->issue_type }}
                                </span>
                                @if($i->reported_pn)
                                <div style="font-size:0.7rem; color:var(--cbm-text-muted); margin-top:0.2rem;">
                                    Reported: <strong>{{ $i->reported_pn }}</strong>
                                </div>
                                @endif
                            </td>
                            <td style="text-align: left; font-size: 0.82rem; max-width: 240px; white-space: normal;">
                                {{ $i->defect_description }}
                                @if($i->photo_path)
                                <div style="margin-top:0.25rem;">
                                    <button type="button"
                                            wire:click="openPhotoPreview('{{ \App\Services\Cloud\ModuleMediaDriveService::url($i->photo_path) }}', '{{ $i->ticket_no }} - Defect Photo')"
                                            style="background:none; border:none; padding:0; font-size:0.72rem; font-weight:700; color:#0284c7; text-decoration:underline; cursor:pointer; display:inline-flex; align-items:center; gap:0.25rem;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                        Photo Evidence
                                    </button>
                                </div>
                                @endif
                            </td>
                            <td style="text-align: left; white-space: normal; max-width: 200px;">
                                @if($i->valid_pn)
                                    <div style="font-weight: 800; color: #3A4EFB; font-size: 0.85rem;">{{ $i->valid_pn }}</div>
                                    <div style="font-size: 0.76rem; font-weight: 600; color: var(--cbm-text);">{{ $i->part_name }}</div>
                                    @if($i->alternate_pn)
                                        <div style="font-size: 0.68rem; color: var(--cbm-text-muted);">Alt P/N: {{ $i->alternate_pn }}</div>
                                    @endif
                                @else
                                    <span style="color: var(--cbm-text-muted); font-size: 0.75rem;">Pending Answer</span>
                                @endif
                            </td>
                            <td style="text-align: left; font-size: 0.75rem; white-space: nowrap;">
                                @if($i->ipc_ref || $i->cmm_ref || $i->amm_ref)
                                    <div><strong>IPC:</strong> {{ $i->ipc_ref ?: '-' }}</div>
                                    <div><strong>CMM:</strong> {{ $i->cmm_ref ?: '-' }}</div>
                                    <div><strong>AMM:</strong> {{ $i->amm_ref ?: '-' }}</div>
                                @else
                                    <span style="color: var(--cbm-text-muted);">-</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">
                                @if($i->store_status === 'Ready at Store')
                                    <span class="mod-badge-closed" style="border-color:rgba(16,185,129,0.4);"><span class="mod-badge-dot" style="background:#34d399;"></span>Ready at Store</span>
                                @else
                                    <span class="mod-badge-open" style="border-color:rgba(245,158,11,0.4);"><span class="mod-badge-dot" style="background:#33A4FA;"></span>Waiting Store</span>
                                @endif
                            </td>
                            <td>
                                @if(in_array($i->status, ['Solved', 'Closed', 'Answered'], true))
                                    <span class="mod-badge-closed" style="background:rgba(16,185,129,0.18); color:#3A4EFB; border-color:rgba(16,185,129,0.3);"><span class="mod-badge-dot" style="background:#3A4EFB;"></span>Solved</span>
                                @elseif($i->status === 'In Progress')
                                    <span class="mod-badge-progress"><span class="mod-badge-dot"></span>In Progress</span>
                                @else
                                    <span class="mod-badge-progress" style="background:rgba(239,68,68,0.15); color:#252943; border-color:rgba(239,68,68,0.3);"><span class="mod-badge-dot" style="background:#252943;"></span>Open</span>
                                @endif
                            </td>
                            <td style="text-align:right; white-space:nowrap;">
                                <div style="display:inline-flex; align-items:center; gap:0.35rem; justify-content:flex-end;">
                                    <button type="button"
                                            wire:click="openAnswerModal({{ $i->id }})"
                                            class="mod-btn-outline"
                                            style="padding: 0.28rem 0.65rem; font-size: 0.75rem;">
                                        {{ $i->valid_pn ? 'Detail / Update' : 'Answer P/N' }}
                                    </button>
                                    <button type="button"
                                            wire:click="deleteTicket({{ $i->id }})"
                                            wire:confirm="Are you sure you want to delete ticket {{ $i->ticket_no }}?"
                                            title="Delete Ticket"
                                            style="padding:0.28rem 0.45rem; font-size:0.75rem; border-radius:6px; border:1px solid rgba(239,68,68,0.3); background:rgba(239,68,68,0.08); color:#252943; cursor:pointer;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="padding: 2.5rem; text-align: center; color: var(--cbm-text-muted);">
                                No P/N Investigation tickets found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($investigations->hasPages())
        <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--cbm-divider);">
            {{ $investigations->links() }}
        </div>
        @endif
    </div>

    {{-- Modal 1: New P/N Request Ticket (Requester) --}}
    @if($showRequestModal)
    <div class="cbm-modal-overlay" wire:click.self="closeRequestModal" style="display:flex;">
        <div class="cbm-modal-panel" style="max-width:36rem;" @click.stop>
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">New P/N Request Ticket</div>
                    <div class="cbm-modal-subtitle">Request Part Number verification for NSRDI / EMRO defect</div>
                </div>
                <button class="cbm-modal-close" wire:click="closeRequestModal" aria-label="Close">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit.prevent="submitRequest">
                <div class="cbm-modal-body">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.85rem;">
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Ticket No</label>
                            <input type="text" wire:model="r_ticket_no" class="cbm-input-control" style="width:100%;" readonly>
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Request Date *</label>
                            <input type="date" wire:model="r_request_date" class="cbm-input-control" style="width:100%;">
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">NSRDI Number — Auto-Fill</label>
                            <input type="text" wire:model.live.debounce.400ms="r_nsrdi_number" data-nodoc-input placeholder="e.g. NBA-047649" class="cbm-input-control" style="width:100%; text-transform:uppercase;">
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">AC Reg *</label>
                            <input type="text" wire:model.live.debounce.300ms="r_ac_reg" placeholder="e.g. PK-LOP" class="cbm-input-control" style="width:100%; text-transform:uppercase;">
                            @error('r_ac_reg') <span style="color:#f87171;font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Operator — AOC</label>
                            <select wire:model="r_aoc" class="cbm-select-control" style="width:100%;">
                                @foreach(\App\Models\Aoc::activeOptions() as $aocCode => $aocName)
                                    <option value="{{ $aocCode }}">{{ $aocName }} ({{ $aocCode }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Station</label>
                            <input type="text" wire:model="r_station" placeholder="e.g. CGK" class="cbm-input-control" style="width:100%; text-transform:uppercase;">
                        </div>
                        <div class="cbm-form-group" style="grid-column:1 / -1; margin-bottom:0;">
                            <label class="cbm-form-label">Issue Situation — Support Ticket Reason *</label>
                            <select wire:model="r_issue_type" class="cbm-select-control" style="width:100%;">
                                @foreach(\App\Models\PnInvestigation::getIssueTypes() as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Reported / Mismatched P/N — If Any</label>
                            <input type="text" wire:model="r_reported_pn" placeholder="e.g. 132-15421-000" class="cbm-input-control" style="width:100%; text-transform:uppercase;">
                        </div>
                        <div class="cbm-form-group" style="grid-column:1 / -1; margin-bottom:0;">
                            <label class="cbm-form-label">Defect Description *</label>
                            <textarea wire:model="r_defect_description" rows="3" class="cbm-form-textarea" placeholder="Describe the NSRDI defect and part location..."></textarea>
                            @error('r_defect_description') <span style="color:#f87171;font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Requested By</label>
                            <input type="text" wire:model="r_requested_by" class="cbm-input-control" style="width:100%;">
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Part / Defect Photo — Optional</label>
                            <input type="file" wire:model="r_photo" accept="image/*" style="font-size:0.75rem; color:var(--cbm-text-muted);">
                        </div>
                    </div>
                </div>
                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeRequestModal" class="mod-btn-outline">Cancel</button>
                    <button type="submit" class="mod-btn-primary">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Modal 2: Answer / Resolve P/N Ticket (P/N Investigate Team) --}}
    @if($showAnswerModal && $selectedTicket)
    <div class="cbm-modal-overlay" wire:click.self="closeAnswerModal" style="display:flex;">
        <div class="cbm-modal-panel" style="max-width:38rem;" @click.stop>
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">Answer P/N Request &mdash; {{ $selectedTicket->ticket_no }}</div>
                    <div class="cbm-modal-subtitle">
                        AC Reg: <strong>{{ $selectedTicket->aircraft_registration }}</strong>
                        @if($selectedTicket->nsrdi_number) &bull; NSRDI: <strong>{{ $selectedTicket->nsrdi_number }}</strong> @endif
                        &bull; Issue: <strong>{{ $selectedTicket->issue_type }}</strong>
                    </div>
                </div>
                <button class="cbm-modal-close" wire:click="closeAnswerModal" aria-label="Close">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit.prevent="submitAnswer">
                <div class="cbm-modal-body">
                    {{-- Request Context Box --}}
                    <div style="background:rgba(148,163,200,0.06); border:1px solid var(--cbm-border); border-radius:6px; padding:0.75rem 1rem; margin-bottom:1rem; font-size:0.78rem;">
                        <div style="font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; font-size:0.68rem; margin-bottom:0.2rem;">Defect Description:</div>
                        <div style="font-weight:600; color:var(--cbm-text);">{{ $selectedTicket->defect_description }}</div>
                        @if($selectedTicket->reported_pn)
                            <div style="margin-top:0.3rem; color:#33A4FA;">Reported / Mismatched P/N: <strong>{{ $selectedTicket->reported_pn }}</strong></div>
                        @endif
                        @if($selectedTicket->photo_path)
                            <div style="margin-top:0.4rem;">
                                <button type="button"
                                        wire:click="openPhotoPreview('{{ \App\Services\Cloud\ModuleMediaDriveService::url($selectedTicket->photo_path) }}', '{{ $selectedTicket->ticket_no }} - Defect Photo')"
                                        style="background:none; border:none; padding:0; font-size:0.72rem; font-weight:700; color:#0284c7; text-decoration:underline; cursor:pointer; display:inline-flex; align-items:center; gap:0.25rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                    View Attached Photo
                                </button>
                            </div>
                        @endif
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.85rem;">
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Valid Part Number — P/N *</label>
                            <input type="text" wire:model="a_valid_pn" placeholder="e.g. 9237R-428" class="cbm-input-control" style="width:100%; font-weight:800; text-transform:uppercase;">
                            @error('a_valid_pn') <span style="color:#f87171;font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Part Name / Description *</label>
                            <input type="text" wire:model="a_part_name" placeholder="e.g. Tray Table Latch Assembly" class="cbm-input-control" style="width:100%;">
                            @error('a_part_name') <span style="color:#f87171;font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">IPC Reference</label>
                            <input type="text" wire:model="a_ipc_ref" placeholder="e.g. IPC 25-21-14 Fig 02 Item 15" class="cbm-input-control" style="width:100%;">
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">CMM Reference</label>
                            <input type="text" wire:model="a_cmm_ref" placeholder="e.g. CMM 25-21-88 Rev 12" class="cbm-input-control" style="width:100%;">
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">AMM Reference</label>
                            <input type="text" wire:model="a_amm_ref" placeholder="e.g. AMM 25-21-00-400-801" class="cbm-input-control" style="width:100%;">
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Alternate / Interchangeable P/N</label>
                            <input type="text" wire:model="a_alternate_pn" placeholder="Optional alternate P/N" class="cbm-input-control" style="width:100%; text-transform:uppercase;">
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Physical Store Status *</label>
                            <select wire:model="a_store_status" class="cbm-select-control" style="width:100%;">
                                <option value="Waiting Store">Waiting Store — Part Not Yet at Store</option>
                                <option value="Ready at Store">Ready at Store — Physical Part Available</option>
                            </select>
                        </div>
                        <div class="cbm-form-group" style="margin-bottom:0;">
                            <label class="cbm-form-label">Ticket Status</label>
                            <select wire:model="a_status" class="cbm-select-control" style="width:100%;">
                                <option value="Solved">Solved (P/N Identified &amp; Solved)</option>
                                <option value="In Progress">In Progress — Still Investigating</option>
                                <option value="Open">Open</option>
                            </select>
                        </div>
                        <div class="cbm-form-group" style="grid-column:1 / -1; margin-bottom:0;">
                            <label class="cbm-form-label">Investigated By</label>
                            <input type="text" wire:model="a_investigated_by" class="cbm-input-control" style="width:100%;">
                        </div>
                        <div class="cbm-form-group" style="grid-column:1 / -1; margin-bottom:0;">
                            <label class="cbm-form-label">Investigation Remarks / Technical Notes</label>
                            <textarea wire:model="a_investigation_remarks" rows="2" class="cbm-form-textarea" placeholder="e.g. Need P/N: 9237R-428, verified via IPC 25-11-01 / AMM..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeAnswerModal" class="mod-btn-outline">Cancel</button>
                    <button type="submit" class="mod-btn-primary">Save Answer &amp; Sync NSRDI</button>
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
                <div style="font-weight:800; font-size:0.95rem; color:var(--cbm-text);">{{ $previewPhotoTitle ?: 'Defect Photo' }}</div>
                <button type="button" wire:click="closePhotoPreview" style="background:none; border:none; font-size:1.25rem; color:var(--cbm-text-muted); cursor:pointer;">✕</button>
            </div>
            <div style="text-align:center;">
                <img src="{{ $previewPhotoUrl }}" alt="Photo Evidence" style="max-width:100%; max-height:70vh; border-radius:6px; object-fit:contain;">
            </div>
        </div>
    </div>
    @endif
</div>
