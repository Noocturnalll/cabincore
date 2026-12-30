<div>
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-purple">{{ $isPainting ? 'Aircraft Painting' : 'Cabin Maintenance' }}</div>
            <div class="mod-title">NSRDI {{ $isPainting ? 'Aircraft Painting' : 'Cabin Maintenance' }}</div>
            <div class="mod-subtitle">
                @if($isPainting)
                    Item deferral pengecatan dan PPO.
                @else
                    Item deferral cabin maintenance.
                @endif
            </div>
        </div>
        <div class="mod-actions">
            <button wire:click="exportExcel" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="exportExcel">
                <span wire:loading.remove wire:target="exportExcel">
                    Export Excel
                </span>
                <span wire:loading wire:target="exportExcel">
                    Mengexport...
                </span>
            </button>
            <button wire:click="$set('isImportModalOpen', true)" class="mod-btn-primary">
                Import NSRDI
            </button>
        </div>
    </div>

    <div class="mod-card mod-card-accent-purple">
        {{-- Category Filter Tabs: CBM vs Painting (R4) --}}
        <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;padding:.85rem 1.25rem;border-bottom:1px solid var(--cbm-card-border);">
            <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;" role="tablist" aria-label="Filter Kategori NSRDI">
                <span style="font-size:.74rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--cbm-text-muted);margin-right:.25rem;">Kategori:</span>
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $category === 'CBM' ? 'true' : 'false' }}"
                    wire:click="setCategory('CBM')"
                    class="cbm-tab {{ $category === 'CBM' ? 'active' : '' }}"
                    style="border-radius:999px;padding:.38rem .95rem;border:1px solid {{ $category === 'CBM' ? 'var(--cbm-blue, #355BF5)' : 'var(--cbm-card-border)' }};"
                >
                    CBM
                </button>
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $category === 'PAINTING' ? 'true' : 'false' }}"
                    wire:click="setCategory('PAINTING')"
                    class="cbm-tab {{ $category === 'PAINTING' ? 'active' : '' }}"
                    style="border-radius:999px;padding:.38rem .95rem;border:1px solid {{ $category === 'PAINTING' ? 'var(--cbm-blue, #355BF5)' : 'var(--cbm-card-border)' }};"
                >
                    Painting
                </button>
            </div>
        </div>
        <div class="cbm-tabs">
            <button type="button" wire:click="setTab('planned')" class="cbm-tab {{ $activeTab === 'planned' ? 'active' : '' }}">DJA (Planned)</button>
            <button type="button" wire:click="setTab('unplanned')" class="cbm-tab {{ $activeTab === 'unplanned' ? 'active' : '' }}">Unplanned</button>
            <button type="button" wire:click="setTab('nospare')" class="cbm-tab {{ $activeTab === 'nospare' ? 'active' : '' }}">No Spare (NS)</button>
            @if($isPainting)
                <button type="button" wire:click="setTab('ppo')" class="cbm-tab {{ $activeTab === 'ppo' ? 'active' : '' }}">PPO (Touch-up &amp; Defect)</button>
            @endif
        </div>
        @if($isPainting && $activeTab === 'ppo')
            <div style="padding: 1rem 1.25rem;">
                <livewire:modules.ppo.index :wire:key="'painting-ppo-tab'" />
            </div>
        @else
        <x-log-toolbar :logs="$logs" mode="date" :active="(bool) ($search || $dateFilter)" />
        @if($carryOver > 0)
            <div class="mod-hint mod-hint-warn" style="margin:1rem 1.25rem 0;">
                {{ $carryOver }} log dari hari sebelumnya masih tampil di sini karena belum Closed dan belum punya code reason + remarks. Setelah dilengkapi, otomatis masuk Daily Report.
            </div>
        @endif

        <div class="mod-table-wrap">
            @if($isPainting)
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            <th>DATE</th>
                            <th>AC REG / OP</th>
                            <th>STA / KORHUB</th>
                            <th>DOC NO / TYPE</th>
                            <th>STATUS</th>
                            <th>DEFECT FINDING</th>
                            <th>ACTION TAKEN</th>
                            <th>WAKTU</th>
                            <th>MANPOWER</th>
                            <th style="text-align:right;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            @php
                                $pSta = strtoupper(trim((string) ($log->act_station ?: ($log->plan_station ?: '-'))));
                                $pKh = \App\Livewire\Modules\Painting\DailyReport::resolveOperationalKorhub($pSta, true);
                                $pDate = $log->plan_date ? \Carbon\Carbon::parse($log->plan_date)->format('d M Y') : ($log->report_date ? \Carbon\Carbon::parse($log->report_date)->format('d M Y') : ($log->dailyJobAssignment ? \Carbon\Carbon::parse($log->dailyJobAssignment->date)->format('d M Y') : '-'));
                                $pIsClosed = strtolower(trim((string) ($log->status ?? ''))) === 'closed';
                                $mps = collect([$log->mp_1, $log->mp_2, $log->mp_3, $log->mp_4, $log->mp_5, $log->mp_6])->filter()->implode(', ');
                            @endphp
                            <tr wire:key="paint-nsrdi-{{ $log->id }}">
                                <td style="white-space:nowrap;font-weight:600;">{{ $pDate }}</td>
                                <td>
                                    <div class="mod-cell-stack">
                                        <span class="mod-aircraft-name">{{ $log->aircraft_registration ?? '-' }}</span>
                                        <span class="mod-cell-meta">{{ collect([$log->operator_name ?: $log->aoc, $log->type, $log->ac_status])->filter()->implode(' · ') ?: '-' }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="mod-cell-stack">
                                        <span style="font-weight:700;">{{ $pSta }}{{ $log->shift ? ' · '.$log->shift : '' }}</span>
                                        @if($pKh !== 'Unassigned')
                                            <span style="display:inline-block;padding:.1rem .38rem;border-radius:.3rem;font-size:.64rem;font-weight:700;background:rgba(168,85,247,0.14);color:#c084fc;width:max-content;">{{ $pKh }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="mod-cell-stack">
                                        <span style="font-family:monospace;font-weight:700;">{{ $log->nsrdi_number ?: '-' }}</span>
                                        <span class="mod-cell-meta">{{ ($log->doc_type ?: 'NSRDIL').' · '.($log->task_type ?: ($log->dja_id ? 'SCHEDULE' : 'UNSCHEDULE')) }}</span>
                                    </div>
                                </td>
                                <td>
                                    @if($pIsClosed)
                                        <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>CLOSED</span>
                                    @else
                                        <span class="mod-badge-open"><span class="mod-badge-dot" style="background:#f87171;"></span>OPEN</span>
                                    @endif
                                </td>
                                <td><x-text-popup :text="$log->description ?? ''" title="Defect Finding" max-width="180px" /></td>
                                <td><x-text-popup :text="$log->action_taken ?? $log->remarks ?? ''" title="Action Taken" max-width="165px" /></td>
                                <td style="font-family:monospace;font-size:.7rem;">
                                    {{ ($log->start_time ?: '-') }}–{{ ($log->finish_time ?: '-') }}
                                </td>
                                <td>
                                    @if($mps !== '')
                                        <x-text-popup :text="$mps" title="Manpower (MP 1–6)" max-width="130px" />
                                    @else
                                        <span class="mod-cell-meta">—</span>
                                    @endif
                                </td>
                                <td style="text-align:right;">
                                    <x-log-status-actions :log="$log" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10">
                                    <div class="mod-empty">
                                        <div class="mod-empty-title">{{ ($search || $dateFilter) ? 'Tidak ada data yang cocok' : 'Belum ada data Aircraft Painting' }}</div>
                                        <div class="mod-empty-sub">{{ ($search || $dateFilter) ? 'Ubah kata kunci atau tanggal, atau reset filter.' : 'Klik "Import NSRDI" untuk mengunggah file Excel Painting.' }}</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
            <table class="mod-table mod-table-compact">
                <thead>
                    <tr>
                        <th>DATE</th>
                        <th>AC REG / WG</th>
                        <th>NSRDI / CAT</th>
                        <th>FINDING DESCRIPTION</th>
                        <th>DUE DATE</th>
                        <th>PART / DESC</th>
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
                                : ($log->plan_date ?: ($log->dailyJobAssignment?->date ?: ($log->report_date ?: $log->refresh_date)));
                            $displayDateStr = $displayDate ? \Carbon\Carbon::parse($displayDate)->format('d M Y') : '';
                            $repDateStr = $log->report_date ? \Carbon\Carbon::parse($log->report_date)->format('d M Y') : '';
                            $closeDateStr = $log->close_date ? \Carbon\Carbon::parse($log->close_date)->format('d M Y') : '';
                            $planSta = trim((string) ($log->plan_station ?: ($log->dailyJobAssignment?->station ?? '')));
                            $actSta = trim((string) ($log->act_station ?? ''));
                            $reasonCode = trim((string) ($log->code_open ?: ($log->hold_reason_category ?? '')));
                            $reasonText = trim((string) ($log->reason_open ?: ($log->hold_remarks ?? '')));
                            $hasCompleteReason = $reasonCode !== '' && ! in_array($reasonCode, ['-', '--', '---'], true)
                                && $reasonText !== '' && ! in_array($reasonText, ['-', '--', '---'], true);
                        @endphp
                        <tr>
                            <td style="white-space:nowrap;">
                                <div class="mod-cell-stack">
                                    <span style="font-weight:600;">{{ $displayDateStr ?: '-' }}</span>
                                    @if($repDateStr !== '' && $repDateStr !== $displayDateStr)
                                        <span class="mod-cell-meta">Rep: {{ $repDateStr }}</span>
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
                                    <span style="font-weight:700;font-family:monospace;">{{ $log->nsrdi_number ?? '-' }}</span>
                                    @php $nsSub = collect([$log->category, $log->defer])->filter()->implode(' · '); @endphp
                                    @if($nsSub !== '')
                                        <span class="mod-cell-meta">{{ $nsSub }}</span>
                                    @endif
                                </div>
                            </td>
                            <td><x-text-popup :text="$log->description ?? ''" title="Finding Description" max-width="185px" /></td>
                            <td style="white-space:nowrap;">{{ $log->due_date ? \Carbon\Carbon::parse($log->due_date)->format('d M Y') : '-' }}</td>
                            <td>
                                <div class="mod-cell-stack">
                                    @if(! empty($log->part_number))
                                        <span style="font-family:monospace;font-size:.7rem;">{{ $log->part_number }}</span>
                                        @include('livewire.partials.ims-stock-badge', ['partNumber' => $log->part_number, 'imsStockMap' => $imsStockMap])
                                    @endif
                                    @if(! empty($log->part_description))
                                        <x-text-popup :text="$log->part_description" title="Part Description" max-width="145px" />
                                    @elseif(empty($log->part_number))
                                        <span class="mod-cell-meta">—</span>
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
                                @if(! empty($log->remarks))
                                    <x-text-popup :text="$log->remarks" title="Remarks" max-width="150px" />
                                @else
                                    <span class="mod-cell-meta">—</span>
                                @endif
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
                                            <span style="font-size: 0.66rem; color: #10b981; font-weight: 600;">
                                                Sent to Daily Report
                                            </span>
                                        @elseif(! $isClosed && $hasCompleteReason)
                                            <span style="font-size: 0.66rem; color: #38bdf8; font-weight: 600;">
                                                Reason Filled
                                            </span>
                                        @elseif(! $isClosed)
                                            <span style="font-size: 0.66rem; color: #f59e0b; font-weight: 600;">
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
                                    <div class="mod-empty-title">{{ ($search || $dateFilter) ? 'Tidak ada data yang cocok' : 'Belum ada data NSRDI' }}</div>
                                    <div class="mod-empty-sub">{{ ($search || $dateFilter) ? 'Ubah kata kunci atau tanggal, atau reset filter.' : 'Klik "Import NSRDI" untuk mengunggah data.' }}</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            @endif
        </div>
        @if($logs->hasPages())
            <div class="mod-pagination">{{ $logs->links('pagination::tailwind') }}</div>
        @endif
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
                <button class="cbm-modal-close" wire:click="$set('isImportModalOpen', false)" aria-label="Tutup">&times;</button>
            </div>

            <div class="cbm-modal-body" style="padding-bottom:0;">
                @if(session()->has('success'))
                <div class="cbm-flash cbm-flash-success" x-data x-init="setTimeout(() => $el.remove(), 4000)">
                    {{ session('success') }}
                </div>
                @endif
                @if(session()->has('error'))
                <div class="cbm-flash cbm-flash-error" x-data x-init="setTimeout(() => $el.remove(), 5000)">
                    {{ session('error') }}
                </div>
                @endif
            </div>

            <form wire:submit="importNsrdi">
                <div class="cbm-modal-body">
                    <div class="cbm-upload-zone">
                        <input type="file" wire:model="file" accept=".xlsx,.xls,.csv">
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
                            Upload & Import
                        </span>
                        <span wire:loading wire:target="importNsrdi">
                            <span class="cbm-spinner"></span> Mengimport...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

</div>
