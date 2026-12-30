<div>
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-orange">Cabin Maintenance</div>
            <div class="mod-title">DMI</div>
            <div class="mod-subtitle">Task DMI berdasarkan DJA.</div>
        </div>
        <div class="mod-actions" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
            @php
                $unsortedDmiCount = \App\Models\DjaSyncReview::whereNull('decision')->where('kind', 'dmi')->count();
            @endphp
            <a href="{{ route('modules.dja', ['tab' => 'sortir', 'kind' => 'dmi']) }}" wire:navigate class="mod-btn-outline" style="text-decoration:none;display:inline-flex;align-items:center;gap:.4rem;{{ $unsortedDmiCount > 0 ? 'border-color:#0d9488;color:#14b8a6;' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 01.628.74v2.288a2.25 2.25 0 01-.659 1.59l-4.682 4.683a2.25 2.25 0 00-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 018 18.25v-5.757a2.25 2.25 0 00-.659-1.591L2.659 6.22A2.25 2.25 0 012 4.629V2.34a.75.75 0 01.628-.74z" clip-rule="evenodd" /></svg>
                Sortir Checkbox DMI @if($unsortedDmiCount > 0)<span class="cbm-tab-count" style="background:#0d9488;color:#fff;border-color:transparent;">{{ $unsortedDmiCount }}</span>@endif
            </a>
            <button wire:click="exportExcel" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="exportExcel">
                <span wire:loading.remove wire:target="exportExcel">
                    <span style="display:inline-flex;align-items:center;gap:.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                        Export Excel
                    </span>
                </span>
                <span wire:loading wire:target="exportExcel">
                    <span style="display:inline-flex;align-items:center;gap:.4rem;">
                        <span class="cbm-spinner"></span>
                        Mengexport...
                    </span>
                </span>
            </button>
            <button wire:click="$set('isImportModalOpen', true)" class="mod-btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                Import DMI
            </button>
        </div>
    </div>

    @if(($unsortedDmiCount ?? 0) > 0)
        <div role="alert" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;background:rgba(13,148,136,0.12);border:1px solid rgba(20,184,166,0.4);border-radius:.75rem;padding:.75rem 1.1rem;margin-bottom:1rem;flex-wrap:wrap;">
            <span style="font-size:.85rem;color:var(--cbm-text);font-weight:600;">
                Terdapat <strong>{{ number_format($unsortedDmiCount) }}</strong> baris DMI Description baru dari DJA R01 yang belum disortir.
            </span>
            <a href="{{ route('modules.dja', ['tab' => 'sortir', 'kind' => 'dmi']) }}" wire:navigate class="mod-btn-primary" style="text-decoration:none;background:#0d9488;border-color:#14b8a6;padding:.4rem .9rem;font-size:.8rem;">
                Sortir Checkbox DMI &rarr;
            </a>
        </div>
    @endif

    <div class="mod-card mod-card-accent-orange">
        <div class="cbm-tabs">
            <button type="button" wire:click="setTab('planned')" class="cbm-tab {{ $activeTab === 'planned' ? 'active' : '' }}">DJA (Planned)</button>
            <button type="button" wire:click="setTab('unplanned')" class="cbm-tab {{ $activeTab === 'unplanned' ? 'active' : '' }}">Unplanned</button>
        </div>
        <x-log-toolbar :logs="$logs" mode="date" :active="(bool) ($search || $dateFilter)" />
        @if($carryOver > 0)
            <div class="mod-hint mod-hint-warn" style="margin:1rem 1.25rem 0;">
                {{ $carryOver }} log dari hari sebelumnya masih tampil di sini karena belum Closed dan belum punya code reason + remarks. Setelah dilengkapi, otomatis masuk Daily Report.
            </div>
        @endif

        <div class="mod-table-wrap">
            <table class="mod-table mod-table-compact">
                <thead>
                    <tr>
                        <th>DATE</th>
                        <th>AC REG / WG</th>
                        <th>DMI / WO NO</th>
                        <th>DESCRIPTION</th>
                        <th>DUE DATE</th>
                        <th>PN / PICKLIST</th>
                        <th>STA</th>
                        <th>REMARKS</th>
                        <th>STATUS</th>
                        <th>REASON OPEN</th>
                        <th style="text-align:right;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $isClosed = strtolower(trim((string) ($log->status ?? ''))) === 'closed';
                            $displayDate = ($isClosed && $log->close_date)
                                ? $log->close_date
                                : ($log->plan_date ?: ($log->dailyJobAssignment?->date ?: ($log->date ?: $log->refresh_date)));
                            $displayDateStr = $displayDate ? \Carbon\Carbon::parse($displayDate)->format('d M Y') : '';
                            $planDateStr = $log->plan_date ? \Carbon\Carbon::parse($log->plan_date)->format('d M Y') : '';
                            $closeDateStr = $log->close_date ? \Carbon\Carbon::parse($log->close_date)->format('d M Y') : '';
                            $planSta = trim((string) ($log->plan_station ?: ($log->dailyJobAssignment?->station ?? '')));
                            $actSta = trim((string) ($log->act_station ?? ''));
                            $dmiMeta = collect([
                                $log->dmi_category ? 'Cat '.$log->dmi_category : null,
                                $log->defer_type,
                            ])->filter()->implode(' · ');
                            $pnSummary = collect([
                                $log->pn_required,
                                $log->picklist_number ? 'PL: '.$log->picklist_number : null,
                            ])->filter()->implode(' | ');
                            $reasonCode = trim((string) ($log->code_open ?: ($log->hold_reason_category ?? '')));
                            $reasonText = trim((string) ($log->reason_open ?: ($log->hold_remarks ?? '')));
                            $hasCompleteReason = $reasonCode !== '' && ! in_array($reasonCode, ['-', '--', '---'], true)
                                && $reasonText !== '' && ! in_array($reasonText, ['-', '--', '---'], true);
                        @endphp
                        <tr>
                            <td style="white-space:nowrap;">
                                <div class="mod-cell-stack">
                                    <span style="font-weight:600;">{{ $displayDateStr ?: '-' }}</span>
                                    @if($planDateStr !== '' && $planDateStr !== $displayDateStr)
                                        <span class="mod-cell-meta">Plan: {{ $planDateStr }}</span>
                                    @endif
                                    @if($closeDateStr !== '' && $closeDateStr !== $displayDateStr)
                                        <span class="mod-cell-meta">Close: {{ $closeDateStr }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="mod-cell-stack">
                                    <div style="display:flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                                        <span class="mod-aircraft-name">{{ $log->aircraft_registration ?? '-' }}</span>
                                        @if($log->dja_id)
                                            <span class="mod-type-planned">Planned</span>
                                        @else
                                            <span class="mod-type-unplanned">Unplanned</span>
                                        @endif
                                    </div>
                                    <span class="mod-cell-meta">{{ collect([$log->type, $log->aoc, $log->work_group])->filter()->implode(' · ') ?: '-' }}</span>
                                    @if(! empty($log->dailyJobAssignment?->reappeared_note))
                                        <span style="display:inline-block;font-size:0.64rem;font-weight:700;padding:0.12rem 0.38rem;border-radius:5px;background:rgba(245,158,11,0.16);color:#f59e0b;border:1px solid rgba(245,158,11,0.4);max-width:170px;white-space:normal;line-height:1.2;">
                                            {{ $log->dailyJobAssignment->reappeared_note }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="mod-cell-stack">
                                    <span style="font-weight:700;font-family:monospace;">{{ $log->dmi_number ?? '-' }}</span>
                                    @if(! empty($log->wo_number))
                                        <span class="mod-cell-meta" style="font-family:monospace;">WO: {{ $log->wo_number }}</span>
                                    @endif
                                    @if($dmiMeta !== '')
                                        <span class="mod-cell-meta">{{ $dmiMeta }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="mod-cell-stack">
                                    <x-text-popup :text="$log->description ?? ''" title="DMI Description" max-width="180px" />
                                    @if(! empty($log->ata))
                                        <span class="mod-cell-meta">ATA {{ $log->ata }}</span>
                                    @endif
                                </div>
                            </td>
                            <td style="white-space:nowrap;">{{ $log->due_date_dmi ? \Carbon\Carbon::parse($log->due_date_dmi)->format('d M Y') : '-' }}</td>
                            <td>
                                @if($pnSummary !== '')
                                    <x-text-popup :text="$pnSummary" title="PN Required & Picklist" max-width="145px" />
                                @else
                                    <span class="mod-cell-meta">—</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">
                                <div class="mod-cell-stack">
                                    <span style="font-weight:700;">{{ $planSta !== '' ? $planSta : ($actSta !== '' ? $actSta : '-') }}</span>
                                    @if($actSta !== '' && $planSta !== '' && strtoupper($actSta) !== strtoupper($planSta))
                                        <span class="mod-cell-meta">Act: {{ $actSta }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="mod-cell-stack">
                                    @if(! empty($log->remarks))
                                        <x-text-popup :text="$log->remarks" title="Remarks" max-width="150px" />
                                    @endif
                                    @if(! empty($log->highlight))
                                        <span class="mod-cell-meta">{{ $log->highlight }}</span>
                                    @elseif(empty($log->remarks))
                                        <span class="mod-cell-meta">—</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if(empty($log->dja_id) || $isClosed)
                                    <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Closed</span>
                                @else
                                    <span class="mod-badge-open"><span class="mod-badge-dot" style="background:#f87171;"></span>{{ $log->status ?? 'Open' }}</span>
                                @endif
                                @if(! empty($log->status_wo))
                                    <div class="mod-cell-meta" style="margin-top:2px;">WO: {{ $log->status_wo }}</div>
                                @endif
                                @if(! empty($log->dja_id))
                                    <div style="margin-top: 3px;">
                                        @if($log->is_submitted)
                                            <span style="font-size: 0.66rem; color: #10b981; font-weight: 600; display: inline-flex; align-items: center; gap: 2px;">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" style="width:0.7rem;height:0.7rem;"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                                Sent to Daily Report
                                            </span>
                                        @elseif(! $isClosed && $hasCompleteReason)
                                            <span style="font-size: 0.66rem; color: #38bdf8; font-weight: 600; display: inline-flex; align-items: center; gap: 2px;">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" style="width:0.7rem;height:0.7rem;"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                                Reason Filled
                                            </span>
                                        @elseif(! $isClosed)
                                            <span style="font-size: 0.66rem; color: #f59e0b; font-weight: 600; display: inline-flex; align-items: center; gap: 2px;">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" style="width:0.7rem;height:0.7rem;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                Pending Reason
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if(empty($log->dja_id) || ($isClosed && $reasonCode === '' && $reasonText === ''))
                                    <span class="mod-cell-meta">—</span>
                                @else
                                    <div class="mod-cell-stack">
                                        @if($reasonCode !== '')
                                            <span style="font-size:.68rem;font-weight:700;color:#f59e0b;">{{ $reasonCode }}</span>
                                        @endif
                                        @if($reasonText !== '')
                                            <x-text-popup :text="$reasonText" title="Reason Open" max-width="145px" />
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td style="text-align:right;">
                                <x-log-status-actions :log="$log" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11">
                                <div class="mod-empty">
                                    <div class="mod-empty-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437l1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008z"/></svg>
                                    </div>
                                    <div class="mod-empty-title">{{ ($search || $dateFilter) ? 'Tidak ada data yang cocok' : 'Belum ada data DMI' }}</div>
                                    <div class="mod-empty-sub">{{ ($search || $dateFilter) ? 'Ubah kata kunci atau tanggal, atau reset filter.' : 'Klik "Import DMI" untuk mengunggah data.' }}</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="mod-pagination">{{ $logs->links('pagination::tailwind') }}</div>
        @endif
    </div>

    {{-- ═══════ Status Open modal ═══════ --}}
    <x-quick-unplanned :open="$isQuickOpen" :columns="$this->quickColumns()" />

    <x-log-status-modal :show="$isModalOpen" :codes="$this->openReasonCodes()" />

    {{-- ═══════ Import Modal ═══════ --}}
    @if($isImportModalOpen)
    <div class="cbm-modal-overlay"
         x-data x-init
         x-on:keydown.escape.window="$wire.set('isImportModalOpen', false)"
         wire:click.self="$set('isImportModalOpen', false)"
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
                    <div class="cbm-modal-title">Import Data DMI</div>
                    <div class="cbm-modal-subtitle">Unggah file Excel untuk memuat data DMI</div>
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

            <form wire:submit="importDmi">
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
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="file, importDmi">
                        <span wire:loading.remove wire:target="importDmi">
                            <span style="display:inline-flex;align-items:center;gap:.4rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                                Upload & Import
                            </span>
                        </span>
                        <span wire:loading wire:target="importDmi">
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
