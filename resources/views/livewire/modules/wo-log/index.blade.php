<div>
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-green">Cabin Maintenance</div>
            <div class="mod-title">WO</div>
            <div class="mod-subtitle">Task teknis WO cabin maintenance.</div>
        </div>
        <div class="mod-actions" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
            @php
                $unsortedWoCount = \App\Models\DjaSyncReview::whereNull('decision')->where('kind', 'wo')->count();
            @endphp
            <a href="{{ route('modules.dja', ['tab' => 'sortir', 'kind' => 'wo']) }}" wire:navigate class="mod-btn-outline" style="text-decoration:none;display:inline-flex;align-items:center;gap:.4rem;{{ $unsortedWoCount > 0 ? 'border-color:#0d9488;color:#14b8a6;' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 01.628.74v2.288a2.25 2.25 0 01-.659 1.59l-4.682 4.683a2.25 2.25 0 00-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 018 18.25v-5.757a2.25 2.25 0 00-.659-1.591L2.659 6.22A2.25 2.25 0 012 4.629V2.34a.75.75 0 01.628-.74z" clip-rule="evenodd" /></svg>
                Sortir Checkbox WO @if($unsortedWoCount > 0)<span class="cbm-tab-count" style="background:#0d9488;color:#fff;border-color:transparent;">{{ $unsortedWoCount }}</span>@endif
            </a>
            <a href="{{ route('documents.task-cards') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none;display:inline-flex;align-items:center;gap:.4rem;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M4.5 2A1.5 1.5 0 003 3.5v13A1.5 1.5 0 004.5 18h11a1.5 1.5 0 001.5-1.5V7.621a1.5 1.5 0 00-.44-1.06l-4.12-4.122A1.5 1.5 0 0011.378 2H4.5zm2.25 8.5a.75.75 0 000 1.5h6.5a.75.75 0 000-1.5h-6.5zm0 3a.75.75 0 000 1.5h6.5a.75.75 0 000-1.5h-6.5z" clip-rule="evenodd" /></svg>
                Task Cards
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
                Import WO
            </button>
        </div>
    </div>

    @if(($unsortedWoCount ?? 0) > 0)
        <div role="alert" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;background:rgba(13,148,136,0.12);border:1px solid rgba(20,184,166,0.4);border-radius:.75rem;padding:.75rem 1.1rem;margin-bottom:1rem;flex-wrap:wrap;">
            <span style="font-size:.85rem;color:var(--cbm-text);font-weight:600;">
                Terdapat <strong>{{ number_format($unsortedWoCount) }}</strong> baris Task / WO Description baru dari DJA R01 yang belum disortir.
            </span>
            <a href="{{ route('modules.dja', ['tab' => 'sortir', 'kind' => 'wo']) }}" wire:navigate class="mod-btn-primary" style="text-decoration:none;background:#0d9488;border-color:#14b8a6;padding:.4rem .9rem;font-size:.8rem;">
                Sortir Checkbox WO &rarr;
            </a>
        </div>
    @endif

    <div class="mod-card mod-card-accent-green">
        <div class="cbm-tabs">
            <button type="button" wire:click="setTab('planned')" class="cbm-tab {{ $activeTab === 'planned' ? 'active' : '' }}">DJA (Planned)</button>
            <button type="button" wire:click="setTab('unplanned')" class="cbm-tab {{ $activeTab === 'unplanned' ? 'active' : '' }}">Unplanned</button>
        </div>
        {{-- WO Category Filter Bar (R5) --}}
        <div style="display:flex;align-items:center;justify-content:space-between;gap:.65rem;flex-wrap:wrap;padding:.75rem 1.25rem;border-bottom:1px solid var(--cbm-card-border);background:var(--cbm-bg-subtle);">
            <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                <label for="woCategoryFilter" style="font-size:.74rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--cbm-text-muted);">WO Category:</label>
                <select id="woCategoryFilter" wire:model.live="woCategoryFilter" class="cbm-select-control" style="min-width:210px;font-size:.8rem;">
                    <option value="">Semua WO Category</option>
                    <option value="__UNASSIGNED__">Belum Dikategorikan</option>
                    @foreach($woCategories as $catOpt)
                        <option value="{{ $catOpt['code'] }}">{{ $catOpt['label'] }}</option>
                    @endforeach
                </select>
                @if($woCategoryFilter !== '')
                    <button type="button" wire:click="setWoCategoryFilter('')" class="mod-btn-outline" style="padding:.28rem .65rem;font-size:.74rem;">
                        Reset Kategori
                    </button>
                @endif
            </div>
            <div style="font-size:.74rem;color:var(--cbm-text-muted);">
                Klik kolom <strong>WO CAT</strong> pada baris tabel untuk mengatur kategori WO.
            </div>
        </div>
        <x-log-toolbar :logs="$logs" mode="date" :active="(bool) ($search || $dateFilter || $woCategoryFilter)" />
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
                        <th>WO / TASK CARD</th>
                        <th>WO CAT</th>
                        <th>DESCRIPTION</th>
                        <th>DUE / MH</th>
                        <th>STA</th>
                        <th>PART / TOOLS</th>
                        <th>REMARKS / PPC</th>
                        <th>STATUS WO</th>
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
                            $planDateStr = $log->plan_date?->format('d M Y') ?? '';
                            $closeDateStr = $log->close_date?->format('d M Y') ?? '';
                            $planSta = trim((string) ($log->plan_station ?: ($log->dailyJobAssignment?->station ?? '')));
                            $actSta = trim((string) ($log->act_station ?? ''));
                            $riiFlag = $log->rii ?: ($log->etops ?: ($log->eru ?: ($log->iera ?: '')));
                            $partToolsSummary = collect([
                                $log->pn_picklist ? 'PN: '.$log->pn_picklist : null,
                                ($log->materials && $log->materials !== '---') ? 'Mat: '.$log->materials : null,
                                ($log->tools && $log->tools !== '---') ? 'Tool: '.$log->tools : null,
                            ])->filter()->implode(' | ');
                            $ppcMeta = collect([$log->planner, $log->ppc_onduty, $log->highlight])->filter()->implode(' · ');
                            $reasonCode = trim((string) ($log->hold_reason_category ?: ($log->code_open ?? '')));
                            $reasonText = trim((string) ($log->hold_remarks ?: ($log->reason_open ?? '')));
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
                                    <span class="mod-cell-meta">{{ collect([$log->type, $log->operator, $log->work_group])->filter()->implode(' · ') ?: '-' }}</span>
                                    @if(! empty($log->dailyJobAssignment?->reappeared_note))
                                        <span style="display:inline-block;font-size:0.64rem;font-weight:700;padding:0.12rem 0.38rem;border-radius:5px;background:rgba(245,158,11,0.16);color:#f59e0b;border:1px solid rgba(245,158,11,0.4);max-width:170px;white-space:normal;line-height:1.2;">
                                            {{ $log->dailyJobAssignment->reappeared_note }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="mod-cell-stack">
                                    <span style="font-weight:700;font-family:monospace;">{{ $log->wo_number ?? '-' }}</span>
                                    @if(! empty($log->task_card))
                                        <span class="mod-cell-meta" style="font-family:monospace;">{{ $log->task_card }}</span>
                                    @endif
                                    @php $woSub = collect([$log->site, $log->class_wo, $riiFlag])->filter()->implode(' · '); @endphp
                                    @if($woSub !== '')
                                        <span class="mod-cell-meta">{{ $woSub }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <button
                                    type="button"
                                    wire:click="openCategoryModal({{ $log->id }})"
                                    class="mod-btn-outline"
                                    style="padding:.15rem .45rem;font-size:.7rem;font-weight:700;{{ $log->wo_category ? '' : 'color:var(--cbm-text-muted);border-style:dashed;' }}"
                                    title="Atur WO Category"
                                >
                                    {{ $log->wo_category ?: '+ Cat' }}
                                </button>
                            </td>
                            <td>
                                <div class="mod-cell-stack">
                                    <x-text-popup :text="$log->description ?? ''" title="WO Description" max-width="180px" />
                                    @if(! empty($log->task_card_description) && $log->task_card_description !== $log->description)
                                        <div class="mod-cell-meta">
                                            <x-text-popup :text="$log->task_card_description" title="Task Card Description" max-width="180px" />
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td style="white-space:nowrap;">
                                <div class="mod-cell-stack">
                                    <span>{{ $log->due_date_wo?->format('d M Y') ?? '-' }}</span>
                                    @if($log->man_hour !== null)
                                        <span class="mod-cell-meta">{{ rtrim(rtrim((string) $log->man_hour, '0'), '.') }} MH</span>
                                    @endif
                                </div>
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
                                @if($partToolsSummary !== '')
                                    <x-text-popup :text="$partToolsSummary" title="PN Picklist / Materials / Tools" max-width="140px" />
                                @else
                                    <span class="mod-cell-meta">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="mod-cell-stack">
                                    @if(! empty($log->remarks_ppc_to_lm))
                                        <x-text-popup :text="$log->remarks_ppc_to_lm" title="Remarks PPC to LM" max-width="150px" />
                                    @endif
                                    @if($ppcMeta !== '')
                                        <span class="mod-cell-meta">{{ $ppcMeta }}</span>
                                    @elseif(empty($log->remarks_ppc_to_lm))
                                        <span class="mod-cell-meta">—</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if(empty($log->dja_id) || $isClosed)
                                    <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Closed</span>
                                @else
                                    <span class="mod-badge-open"><span class="mod-badge-dot" style="background:#f87171;"></span>Open</span>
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
                                            <x-text-popup :text="$reasonText" title="Reason Open" max-width="150px" />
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
                            <td colspan="12">
                                <div class="mod-empty">
                                    <div class="mod-empty-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z"/></svg>
                                    </div>
                                    <div class="mod-empty-title">{{ ($search || $dateFilter) ? 'Tidak ada data yang cocok' : 'Belum ada data WO' }}</div>
                                    <div class="mod-empty-sub">{{ ($search || $dateFilter) ? 'Ubah kata kunci atau tanggal, atau reset filter.' : 'Klik "Import WO" untuk mengunggah data.' }}</div>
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
                    <div class="cbm-modal-title">Import Data WO</div>
                    <div class="cbm-modal-subtitle">Unggah file Excel untuk memuat data WO</div>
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

            <form wire:submit="importWo">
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
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="file, importWo">
                        <span wire:loading.remove wire:target="importWo">
                            <span style="display:inline-flex;align-items:center;gap:.4rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                                Upload & Import
                            </span>
                        </span>
                        <span wire:loading wire:target="importWo">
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

    {{-- WO Category Modal (R5) --}}
    @if($isCategoryModalOpen)
    <div class="cbm-modal-overlay" wire:click.self="closeCategoryModal" style="display:flex;">
        <div class="cbm-modal-panel" @click.stop style="max-width: 480px;">
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">Atur WO Category</div>
                    <div class="cbm-modal-subtitle">Pilih dari master kategori atau masukkan kode kategori WO.</div>
                </div>
                <button type="button" class="cbm-modal-close" wire:click="closeCategoryModal">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="saveWoCategory">
                <div class="cbm-modal-body" style="display:flex;flex-direction:column;gap:1rem;">
                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.35rem;color:var(--cbm-text);">Pilih WO Category (Master)</label>
                        <select wire:model="editingWoCategory" class="cbm-select-control" style="width:100%;">
                            <option value="">-- Kosongkan / Pilih Kategori --</option>
                            @foreach($woCategories as $catOpt)
                                <option value="{{ $catOpt['code'] }}">{{ $catOpt['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.35rem;color:var(--cbm-text);">Atau Kode Kategori Kustom</label>
                        <input type="text" wire:model="customWoCategory" class="cbm-input" placeholder="Contoh: SEAT, GALLEY, LAV, SAFETY" style="width:100%;" />
                    </div>
                </div>
                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeCategoryModal" class="mod-btn-outline">Batal</button>
                    <button type="submit" class="mod-btn-primary">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>
    @endif

</div>
