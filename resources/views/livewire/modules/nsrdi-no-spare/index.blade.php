<div>
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-purple">Cabin Maintenance</div>
            <div class="mod-title">NSRDI No Spare</div>
            <div class="mod-subtitle">NSRDI Open dengan reason No Spare (NS).</div>
        </div>
        <div class="mod-actions">
                        <button wire:click="exportExcel" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="exportExcel">
                <span wire:loading.remove wire:target="exportExcel">
                    <span style="display:inline-flex;align-items:center;gap:.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.25rem;height:1.25rem;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                        Export Excel
                    </span>
                </span>
                <span wire:loading wire:target="exportExcel">
                    <span style="display:inline-flex;align-items:center;gap:.4rem;">
                        <svg style="width:1.25rem;height:1.25rem;animation:spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" opacity="0.25"></circle><path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" opacity="0.75"></path></svg>
                        Mengexport...
                    </span>
                </span>
            </button>
            <button wire:click="$set('isImportModalOpen', true)" class="mod-btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                Import NSRDI
            </button>
        </div>
    </div>

    <div class="mod-card mod-card-accent-purple">
        <div class="cbm-tabs" style="display: none;">
            <button type="button" wire:click="setTab('planned')" class="cbm-tab {{ $activeTab === 'planned' ? 'active' : '' }}">DJA (Planned)</button>
            <button type="button" wire:click="setTab('unplanned')" class="cbm-tab {{ $activeTab === 'unplanned' ? 'active' : '' }}">Unplanned</button>
            <button type="button" wire:click="setTab('nospare')" class="cbm-tab {{ $activeTab === 'nospare' ? 'active' : '' }}">No Spare (NS)</button>
        </div>
        <div class="mod-toolbar">
            <div class="mod-search-wrap" style="display: flex; gap: 0.625rem; align-items: center;">
                <div style="position: relative; display: flex; align-items: center;">
                    <svg style="position: absolute; left: 0.625rem; width: 1.125rem; height: 1.125rem; color: #9ca3af;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.300ms="search" class="mod-search-input" type="text" placeholder="Cari registrasi, status..." style="padding-left: 2.1875rem;">
                </div>
                <input wire:model.live="dateFilter" type="date" class="mod-search-input">
            </div>
            <span class="mod-record-count">{{ $logs->total() }} records</span>
        </div>
        <div class="mod-table-wrap">
            <table class="mod-table" style="white-space: nowrap;">
                <thead>
                    <tr>
                        <th>PLAN DATE</th>
                        <th>WG</th>
                        <th>AC REG</th>
                        <th>NSRDI</th>
                        <th>FINDING DESCRIPTION</th>
                        <th>CATEGORY</th>
                        <th>REPORT DATE</th>
                        <th>DUE DATE</th>
                        <th>PART NUMBER</th>
                        <th>PART DESCRIPTION</th>
                        <th>DEFER</th>
                        <th>AOC</th>
                        <th>TYPE</th>
                        <th>PLAN STA</th>
                        <th>REMARKS</th>
                        <th>STATUS</th>
                        <th>CLOSE DATE</th>
                        <th>ACT STA</th>
                        <th>CODE REASON</th>
                        <th>REASON OPEN</th>
                        <th style="text-align:right;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->dailyJobAssignment ? \Carbon\Carbon::parse($log->dailyJobAssignment->date)->format('d M Y') : ($log->plan_date ? \Carbon\Carbon::parse($log->plan_date)->format('d M Y') : '') }}</td>
                            <td>{{ $log->work_group ?? '' }}</td>
                            <td>
                                <div class="mod-aircraft-name">{{ $log->aircraft_registration ?? '' }}</div>
                                <div class="mod-aircraft-sub">
                                    @if($log->dja_id)
                                        <span class="mod-type-planned">Planned</span>
                                    @else
                                        <span class="mod-type-unplanned">Unplanned</span>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $log->nsrdi_number ?? '' }}</td>
                            <td><x-text-popup :text="$log->description ?? ''" title="Action Taken / Reason" /></td>
                            <td>{{ $log->category ?? '' }}</td>
                            <td>{{ $log->report_date ? \Carbon\Carbon::parse($log->report_date)->format('d M Y') : '' }}</td>
                            <td>{{ $log->due_date ? \Carbon\Carbon::parse($log->due_date)->format('d M Y') : '' }}</td>
                            <td>{{ $log->part_number ?? '' }}</td>
                            <td><x-text-popup :text="$log->part_description ?? ''" /></td>
                            <td>{{ $log->defer ?? '' }}</td>
                            <td>{{ $log->aoc ?? '' }}</td>
                            <td>{{ $log->type ?? '' }}</td>
                            <td>{{ $log->plan_station ?? '' }}</td>
                            <td><x-text-popup :text="$log->remarks ?? ''" /></td>
                            <td>
                                @php
                                    $nsClosed = strtolower(trim((string) ($log->status ?? ''))) === 'closed';
                                    $nsCode = trim((string) ($log->code_open ?: ($log->hold_reason_category ?? '')));
                                    $nsReason = trim((string) ($log->reason_open ?: ($log->hold_remarks ?? '')));
                                    $nsHasReason = $nsCode !== '' && ! in_array($nsCode, ['-', '--', '---'], true)
                                        && $nsReason !== '' && ! in_array($nsReason, ['-', '--', '---'], true);
                                @endphp
                                @if(empty($log->dja_id) || $nsClosed)
                                    <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Closed</span>
                                @else
                                    <span class="mod-badge-open"><span class="mod-badge-dot" style="background:#f87171;"></span>Open</span>
                                @endif
                                @if(!empty($log->dja_id))
                                    <div style="margin-top: 4px;">
                                        @if($log->is_submitted)
                                            <span style="font-size: 0.7rem; color: #10b981; font-weight: 600; display: inline-flex; align-items: center; gap: 2px;">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" style="width:0.75rem;height:0.75rem;"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                                Sent to Daily Report
                                            </span>
                                        @elseif(! $nsClosed && $nsHasReason)
                                            <span style="font-size: 0.7rem; color: #38bdf8; font-weight: 600; display: inline-flex; align-items: center; gap: 2px;">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" style="width:0.75rem;height:0.75rem;"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                                Reason Filled
                                            </span>
                                        @elseif(! $nsClosed)
                                            <span style="font-size: 0.7rem; color: #f59e0b; font-weight: 600; display: inline-flex; align-items: center; gap: 2px;">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" style="width:0.75rem;height:0.75rem;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                Pending Reason
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>{{ $log->close_date ? \Carbon\Carbon::parse($log->close_date)->format('d M Y') : '' }}</td>
                            <td>{{ $log->act_station ?? '' }}</td>
                            <td>{{ empty($log->dja_id) ? '—' : ($nsCode !== '' ? $nsCode : '—') }}</td>
                            <td>{{ empty($log->dja_id) ? '—' : ($nsReason !== '' ? $nsReason : '—') }}</td>
                            <td style="text-align:right;">
                                <x-log-status-actions :log="$log" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="22">
                                <div class="mod-empty">
                                    <div class="mod-empty-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z"/></svg>
                                    </div>
                                    <div class="mod-empty-title">Belum ada data NSRDI</div>
                                    <div class="mod-empty-sub">Klik "Import NSRDI" untuk mengunggah data.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div style="padding: .75rem 1rem; border-top: 1px solid var(--cbm-border, rgba(148,163,184,.18));">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

    {{-- ═══════ Status Open modal ═══════ --}}
    <x-log-status-modal :show="$isModalOpen" :codes="$this->openReasonCodes()" />

    {{-- ═══════ Import Modal ═══════ --}}
    @if($isImportModalOpen)
    <div class="cbm-modal-overlay"
         x-data x-init
         x-on:keydown.escape.window="$wire.set('isImportModalOpen', false)"
         style="display:flex;"
         x-show="true"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
    >
        <div class="cbm-modal-panel" @click.stop>
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">Import Data NSRDI</div>
                    <div class="cbm-modal-subtitle">Unggah file Excel untuk memuat data NSRDI</div>
                </div>
                <button class="cbm-modal-close" wire:click="$set('isImportModalOpen', false)">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="cbm-modal-body" style="padding-bottom:0;">
                @if(session()->has('success'))
                <div class="cbm-flash cbm-flash-success" x-data x-init="setTimeout(() => $el.remove(), 4000)">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ session('success') }}
                </div>
                @endif
                @if(session()->has('error'))
                <div class="cbm-flash cbm-flash-error" x-data x-init="setTimeout(() => $el.remove(), 5000)">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                    {{ session('error') }}
                </div>
                @endif
            </div>

            <form wire:submit="importNsrdi">
                <div class="cbm-modal-body">
                    <div class="cbm-upload-zone">
                        <input type="file" wire:model="file" accept=".xlsx,.xls,.csv">
                        <div class="cbm-upload-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                        </div>
                        <div class="cbm-upload-title">{{ $file ? $file->getClientOriginalName() : 'Klik untuk pilih file' }}</div>
                        <div class="cbm-upload-sub">atau drag & drop ke sini</div>
                        <div class="cbm-upload-badge">
                            <span>.xlsx</span><span>.xls</span><span>.csv</span>
                        </div>
                        <div wire:loading wire:target="file" style="margin-top:.75rem; font-size:.8125rem; color:var(--cbm-text-muted);">Mengunggah file...</div>
                    </div>
                    @error('file') <span style="color:#f87171; font-size:.75rem; display:block; margin-top:.5rem; font-weight:600;">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-modal-footer">
                    <button type="button" wire:click="$set('isImportModalOpen', false)" class="mod-btn-outline">Batal</button>
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="importNsrdi">
                            <span style="display:inline-flex;align-items:center;gap:.4rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:.875rem;height:.875rem;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                Upload & Import
                            </span>
                        </span>
                        <span wire:loading wire:target="importNsrdi">
                            <span style="display:inline-flex;align-items:center;gap:.4rem;">
                                <span class="cbm-spinner"></span> Mengimport...
                            </span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

</div>
