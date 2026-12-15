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
                <table class="mod-table" style="white-space: nowrap; font-size: 0.8rem;">
                    <thead>
                        <tr>
                            <th>DATE</th>
                            <th>OPERATOR</th>
                            <th>AC TYPE</th>
                            <th>AC REG</th>
                            <th>AC STATUS</th>
                            <th>STATION</th>
                            <th>KORHUB</th>
                            <th>SHIFT</th>
                            <th>TASK TYPE</th>
                            <th>DOC TYPE</th>
                            <th>DOC NUMBER</th>
                            <th>STATUS</th>
                            <th>DEFECT FINDING</th>
                            <th>ACTION TAKEN</th>
                            <th>START</th>
                            <th>FINISH</th>
                            <th>MP 1</th>
                            <th>MP 2</th>
                            <th>MP 3</th>
                            <th>MP 4</th>
                            <th>MP 5</th>
                            <th>MP 6</th>
                            <th style="text-align:right;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            @php
                                $pSta = strtoupper(trim((string) ($log->act_station ?: ($log->plan_station ?: '-'))));
                                $pKh = \App\Livewire\Modules\Painting\DailyReport::resolveOperationalKorhub($pSta, true);
                                $pDate = $log->plan_date ? \Carbon\Carbon::parse($log->plan_date)->format('Y-m-d') : ($log->report_date ? \Carbon\Carbon::parse($log->report_date)->format('Y-m-d') : ($log->dailyJobAssignment ? \Carbon\Carbon::parse($log->dailyJobAssignment->date)->format('Y-m-d') : '-'));
                            @endphp
                            <tr wire:key="paint-nsrdi-{{ $log->id }}">
                                <td style="font-weight:600;">{{ $pDate }}</td>
                                <td>{{ $log->operator_name ?: ($log->aoc ?: '-') }}</td>
                                <td>{{ $log->type ?: '-' }}</td>
                                <td>
                                    <div class="mod-aircraft-name">{{ $log->aircraft_registration ?? '-' }}</div>
                                </td>
                                <td>{{ $log->ac_status ?: '-' }}</td>
                                <td style="font-weight:700;">{{ $pSta }}</td>
                                <td>
                                    @if($pKh !== 'Unassigned')
                                        <span style="display:inline-block; padding:.12rem .42rem; border-radius:.3rem; font-size:.68rem; font-weight:700; background:rgba(168,85,247,0.14); color:#c084fc;">{{ $pKh }}</span>
                                    @else
                                        <span style="color:var(--cbm-text-muted);">-</span>
                                    @endif
                                </td>
                                <td>{{ $log->shift ?: '-' }}</td>
                                <td>{{ $log->task_type ?: ($log->dja_id ? 'SCHEDULE' : 'UNSCHEDULE') }}</td>
                                <td>{{ $log->doc_type ?: 'NSRDIL' }}</td>
                                <td style="font-family:monospace; font-weight:700;">{{ $log->nsrdi_number ?: '-' }}</td>
                                <td>
                                    @if(strtolower((string) ($log->status ?? '')) === 'closed')
                                        <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>CLOSED</span>
                                    @else
                                        <span class="mod-badge-open"><span class="mod-badge-dot" style="background:#f87171;"></span>OPEN</span>
                                    @endif
                                </td>
                                <td><x-text-popup :text="$log->description ?? ''" title="Defect Finding" /></td>
                                <td><x-text-popup :text="$log->action_taken ?? $log->remarks ?? ''" title="Action Taken" /></td>
                                <td style="font-family:monospace;">{{ $log->start_time ?: '-' }}</td>
                                <td style="font-family:monospace;">{{ $log->finish_time ?: '-' }}</td>
                                <td style="font-family:monospace;">{{ $log->mp_1 ?: '-' }}</td>
                                <td style="font-family:monospace;">{{ $log->mp_2 ?: '-' }}</td>
                                <td style="font-family:monospace;">{{ $log->mp_3 ?: '-' }}</td>
                                <td style="font-family:monospace;">{{ $log->mp_4 ?: '-' }}</td>
                                <td style="font-family:monospace;">{{ $log->mp_5 ?: '-' }}</td>
                                <td style="font-family:monospace;">{{ $log->mp_6 ?: '-' }}</td>
                                <td style="text-align:right;">
                                    <x-log-status-actions :log="$log" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="23">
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
            <table class="mod-table" style="white-space: nowrap;">
                <thead>
                    <tr>
                        <th>DATE</th>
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
                        <th>PLAN DATE</th>
                        <th>REMARKS</th>
                        <th>STATUS</th>
                        <th>CLOSE DATE</th>
                        <th>ACT STA</th>
                        <th>REASON OPEN</th>
                        <th>CODE OPEN</th>
                        <th style="text-align:right;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $displayDate = (strtolower((string) $log->status) === 'closed' && $log->close_date)
                                ? $log->close_date
                                : ($log->plan_date ?: ($log->dailyJobAssignment?->date ?: ($log->report_date ?: $log->refresh_date)));
                        @endphp
                        <tr>
                            <td>{{ $displayDate ? \Carbon\Carbon::parse($displayDate)->format('d M Y') : '' }}</td>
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
                                @if(! empty($log->dailyJobAssignment?->reappeared_note))
                                    <div style="margin-top:4px;white-space:normal;max-width:210px;">
                                        <span style="display:inline-block;font-size:0.68rem;font-weight:700;padding:0.15rem 0.45rem;border-radius:6px;background:rgba(245,158,11,0.16);color:#f59e0b;border:1px solid rgba(245,158,11,0.4);line-height:1.25;">
                                            {{ $log->dailyJobAssignment->reappeared_note }}
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td>{{ $log->nsrdi_number ?? '' }}</td>
                            <td><x-text-popup :text="$log->description ?? ''" title="Finding Description" /></td>
                            <td>{{ $log->category ?? '' }}</td>
                            <td>{{ $log->report_date ? \Carbon\Carbon::parse($log->report_date)->format('d M Y') : '' }}</td>
                            <td>{{ $log->due_date ? \Carbon\Carbon::parse($log->due_date)->format('d M Y') : '' }}</td>
                            <td>{{ $log->part_number ?? '' }}</td>
                            <td><x-text-popup :text="$log->part_description ?? ''" title="Part Description" /></td>
                            <td>{{ $log->defer ?? '' }}</td>
                            <td>{{ $log->aoc ?? '' }}</td>
                            <td>{{ $log->type ?? '' }}</td>
                            <td>{{ $log->plan_station ?? '' }}</td>
                            <td>{{ $log->plan_date ? \Carbon\Carbon::parse($log->plan_date)->format('d M Y') : '' }}</td>
                            <td><x-text-popup :text="$log->remarks ?? ''" title="Remarks" /></td>
                            <td>
                                @if(empty($log->dja_id) || ($log->status ?? '') === 'Closed')
                                    <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Closed</span>
                                @else
                                    <span class="mod-badge-open"><span class="mod-badge-dot" style="background:#f87171;"></span>Open</span>
                                @endif
                                @if(!empty($log->dja_id))
                                    <div style="margin-top: 4px;">
                                        @if($log->is_submitted)
                                            <span style="font-size: 0.7rem; color: #10b981; font-weight: 600;">
                                                Sent to Daily Report
                                            </span>
                                        @else
                                            <span style="font-size: 0.7rem; color: #f59e0b; font-weight: 600;">
                                                Pending Reason
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>{{ $log->close_date ? \Carbon\Carbon::parse($log->close_date)->format('d M Y') : '' }}</td>
                            <td>{{ $log->act_station ?? '' }}</td>
                            <td>@if(empty($log->dja_id)) — @else <x-text-popup :text="$log->reason_open ?? $log->hold_remarks ?? ''" title="Reason Open" /> @endif</td>
                            <td>{{ empty($log->dja_id) ? '—' : ($log->code_open ?? $log->hold_reason_category ?? '—') }}</td>
                            <td style="text-align:right;">
                                <x-log-status-actions :log="$log" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="22">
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
