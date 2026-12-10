<div>
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-{{ $meta['accent'] }}">{{ $meta['section'] ?? 'Cabin Maintenance' }}</div>
            <div class="mod-title">{{ $meta['title'] }}</div>
            <div class="mod-subtitle">{{ $meta['subtitle'] }}</div>
        </div>
        <div class="mod-actions" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
            <button type="button" wire:click="syncFromSources" wire:loading.attr="disabled" wire:target="syncFromSources" class="mod-btn-outline" style="display:inline-flex;align-items:center;gap:.35rem;" title="Klasifikasi ulang & tarik DBI terbaru dari CML dan Daily Report">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M4.755 10.059a7.5 7.5 0 0112.548-3.364l1.903 1.903h-3.183a.75.75 0 100 1.5h4.992a.75.75 0 00.75-.75V4.356a.75.75 0 00-1.5 0v3.18l-1.9-1.9A9 9 0 003.306 9.67a.75.75 0 101.45.388zm15.408 3.352a.75.75 0 00-.919.53 7.5 7.5 0 01-12.548 3.364l-1.902-1.903h3.183a.75.75 0 000-1.5H2.984a.75.75 0 00-.75.75v4.992a.75.75 0 001.5 0v-3.18l1.9 1.9a9 9 0 0015.059-4.035.75.75 0 00-.53-.918z" clip-rule="evenodd"/></svg>
                <span wire:loading.remove wire:target="syncFromSources">Tarik dari CML &amp; Daily Report</span>
                <span wire:loading wire:target="syncFromSources">Menarik...</span>
            </button>
            <button type="button" wire:click="exportExcel" wire:loading.attr="disabled" class="mod-btn-outline" style="display:inline-flex;align-items:center;gap:.35rem;" title="Download Excel data DBI">
                <svg xmlns="http://www.w3.org/2000/svg" style="width:1rem;height:1rem;color:var(--cbm-green,#10b981);" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                <span wire:loading wire:target="exportExcel">...</span>
            </button>
            <button wire:click="create" class="mod-btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/></svg>
                Tambah Data
            </button>
        </div>
    </div>

    {{-- Source Tabs --}}
    <div class="ch-tabs" style="margin-bottom:.85rem;flex-wrap:wrap;">
        @foreach(['all' => 'Semua Sumber', 'cml' => 'CML / Daily Report', 'wo' => 'Daily Report (WO)', 'manual' => 'Input Manual'] as $srcKey => $srcLabel)
            <button type="button" wire:click="setSourceTab('{{ $srcKey }}')" class="ch-tab {{ $sourceTab === $srcKey ? 'on' : '' }}">
                {{ $srcLabel }} <span class="cbm-tab-count">{{ number_format($sourceCounts[$srcKey] ?? 0) }}</span>
            </button>
        @endforeach
    </div>

    <div class="mod-card mod-card-accent-blue">
        <div class="cbm-tabs">
            @foreach(['' => 'All', 'Open' => 'Open', 'Closed' => 'Closed'] as $value => $label)
                <button type="button" wire:click="$set('statusFilter', '{{ $value }}')" class="cbm-tab {{ $statusFilter === $value ? 'active' : '' }}">
                    {{ $label }} <span class="cbm-tab-count">{{ number_format($counts[$value] ?? 0) }}</span>
                </button>
            @endforeach
        </div>

        <div class="mod-toolbar" style="flex-wrap:wrap;gap:.5rem;">
            <div class="mod-filters" style="align-items:center;flex-wrap:wrap;">
                <div class="mod-field mod-field-search">
                    <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd"/></svg>
                    <input type="search" wire:model.live.debounce.250ms="search" class="mod-search-input" placeholder="Cari reg, no. doc, station, teknisi, remarks...">
                </div>

                <input type="date" wire:model.live="dateFilter" class="cbm-input-control" style="width:auto;" aria-label="Filter Tanggal">

                <select wire:model.live="stationFilter" class="cbm-select-control" aria-label="Filter Station">
                    <option value="">Semua Station</option>
                    @foreach($dbiStationOptions as $staOpt)
                        <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                    @endforeach
                </select>

                @if($search !== '' || $dateFilter !== '' || $statusFilter !== '' || $stationFilter !== '' || $sourceTab !== 'all')
                    <button type="button" wire:click="resetDbiFilters" class="wf-btn wf-btn-xs">
                        Reset
                    </button>
                @endif
            </div>
            <div class="mod-meta">
                <span class="mod-record-count">{{ number_format($cleanings->total()) }} Data</span>
            </div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th>SUMBER</th>
                        <th>REGISTRASI</th>
                        <th>DOC TYPE</th>
                        <th>NO. DOC</th>
                        <th>DATE</th>
                        <th>STATION</th>
                        <th>SHIFT / MP</th>
                        <th>OPERATOR / TEKNISI</th>
                        <th>DESKRIPSI / REMARKS</th>
                        <th>STATUS</th>
                        <th style="text-align:right;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cleanings as $cln)
                        @php
                            $isWoDoc = $cln->doc_type === 'WO';
                            $srcBadgeStyle = match ($cln->source) {
                                'cml' => 'background:rgba(59,130,246,.16);color:#60a5fa;border:1px solid rgba(59,130,246,.3);',
                                'wo' => 'background:rgba(168,85,247,.16);color:#c084fc;border:1px solid rgba(168,85,247,.3);',
                                default => 'background:rgba(16,185,129,.16);color:#34d399;border:1px solid rgba(16,185,129,.3);',
                            };
                        @endphp
                        <tr wire:key="dbi-{{ $cln->uid }}">
                            <td style="white-space:nowrap;">
                                <span style="display:inline-block;padding:.15rem .48rem;border-radius:.3rem;font-size:.7rem;font-weight:700;{{ $srcBadgeStyle }}">
                                    {{ $cln->source_label }}
                                </span>
                            </td>
                            <td><div class="mod-aircraft-name">{{ $cln->aircraft_registration }}</div></td>
                            <td style="white-space:nowrap;">
                                @if($isWoDoc)
                                    <span style="display:inline-block;padding:.15rem .45rem;border-radius:.25rem;font-size:.72rem;font-weight:700;background:rgba(56,189,248,.16);color:#38bdf8;border:1px solid rgba(56,189,248,.3);">WO</span>
                                @else
                                    {{ $cln->doc_type ?: '-' }}
                                @endif
                            </td>
                            <td style="white-space:nowrap;font-family:monospace;{{ $isWoDoc && $cln->ref_no ? 'font-weight:700;color:#fbbf24;' : '' }}">{{ $cln->ref_no ?: '-' }}</td>
                            <td style="white-space:nowrap;">
                                <div>{{ $cln->date_display }}</div>
                                @if($cln->start_display !== '-' || $cln->finish_display !== '-')
                                    <div style="font-size:.69rem;color:var(--cbm-text-muted);">{{ $cln->start_display }} - {{ $cln->finish_display }}</div>
                                @endif
                            </td>
                            <td><strong>{{ $cln->station ?: '-' }}</strong></td>
                            <td style="white-space:nowrap;">
                                <div>{{ $cln->shift ?: '-' }}</div>
                                @if($cln->man_power || $cln->man_hour)
                                    <div style="font-size:.69rem;color:var(--cbm-text-muted);">
                                        {{ $cln->man_power ? $cln->man_power.' MP' : '' }}{{ $cln->man_power && $cln->man_hour ? ' · ' : '' }}{{ $cln->man_hour ? rtrim(rtrim(number_format((float) $cln->man_hour, 2, '.', ''), '0'), '.').' MH' : '' }}
                                    </div>
                                @endif
                            </td>
                            <td style="white-space:normal;min-width:10rem;">
                                @if($cln->operator && $cln->operator !== '-')
                                    <div style="font-weight:600;font-size:.78rem;">{{ $cln->operator }}</div>
                                @endif
                                @if($cln->technicians_display && $cln->technicians_display !== '-' && $cln->technicians_display !== $cln->operator)
                                    <div style="font-size:.73rem;color:var(--cbm-text-muted);">{{ $cln->technicians_display }}</div>
                                @elseif(!$cln->operator || $cln->operator === '-')
                                    <span style="color:var(--cbm-text-muted);">-</span>
                                @endif
                            </td>
                            <td><x-text-popup :text="$cln->remarks ?: '-'" title="Deskripsi / Remarks" /></td>
                            <td>
                                @if($cln->status === 'Closed')
                                    <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Closed</span>
                                @else
                                    <span class="mod-badge-open"><span class="mod-badge-dot" style="background:#f87171;"></span>Open</span>
                                @endif
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                @if($cln->is_manual)
                                    <button wire:click="edit({{ $cln->id }})" class="mod-btn-outline" style="padding:.25rem .625rem;font-size:.75rem;">Edit</button>
                                    <button wire:click="deleteConfirm({{ $cln->id }})" class="mod-btn-outline" style="padding:.25rem .625rem;font-size:.75rem;color:#ef4444;border-color:rgba(239,68,68,.35);" aria-label="Hapus {{ $cln->aircraft_registration }}">Hapus</button>
                                @else
                                    <span style="font-size:.72rem;color:var(--cbm-text-muted);">Sync {{ strtoupper((string) $cln->source) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11">
                                <div class="mod-empty">
                                    <div class="mod-empty-title">{{ ($search || $dateFilter || $statusFilter || $stationFilter || $sourceTab !== 'all') ? 'Tidak ada data yang cocok' : 'Belum ada data DBI' }}</div>
                                    <div class="mod-empty-sub">{{ ($search || $dateFilter || $statusFilter || $stationFilter || $sourceTab !== 'all') ? 'Ubah filter atau klik Reset.' : 'Import CML / Daily Report atau klik "Tambah Data" untuk mencatat DBI pertama.' }}</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($cleanings->hasPages())
            <div class="mod-pagination">{{ $cleanings->links() }}</div>
        @endif
    </div>

    {{-- ═══════ Form Modal (Input Manual) ═══════ --}}
    @if($isModalOpen)
    <div class="cbm-modal-overlay" x-data x-on:keydown.escape.window="$wire.closeModal()" wire:click.self="closeModal" style="display:flex;">
        <div class="cbm-modal-panel" style="max-width:32rem;" @click.stop>
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">{{ $cleaningId ? 'Edit' : 'Tambah' }} {{ $meta['title'] }}</div>
                    <div class="cbm-modal-subtitle">Kolom bertanda * wajib diisi</div>
                </div>
                <button class="cbm-modal-close" wire:click="closeModal" aria-label="Tutup">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form wire:submit="save">
                <div class="cbm-modal-body">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));gap:1rem;">
                        <div class="cbm-form-group">
                            <label class="cbm-form-label" for="cln-reg">A/C Reg *</label>
                            <input id="cln-reg" type="text" wire:model="aircraft_registration" class="cbm-form-input" placeholder="PK-..." autocomplete="off" style="text-transform:uppercase;">
                            @error('aircraft_registration') <span style="color:#f87171;font-size:.75rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group">
                            <label class="cbm-form-label" for="cln-sta">Station *</label>
                            <div class="cbm-select-wrap">
                                <select id="cln-sta" wire:model="station" class="cbm-form-select">
                                    <option value="">-- Pilih --</option>
                                    @foreach($stationOptions as $sta)<option value="{{ $sta }}">{{ $sta }}</option>@endforeach
                                </select>
                            </div>
                            @error('station') <span style="color:#f87171;font-size:.75rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group">
                            <label class="cbm-form-label" for="cln-date">Tanggal *</label>
                            <input id="cln-date" type="date" wire:model="date" class="cbm-form-input">
                            @error('date') <span style="color:#f87171;font-size:.75rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group">
                            <label class="cbm-form-label" for="cln-start">Jam mulai</label>
                            <input id="cln-start" type="time" wire:model="start_time" class="cbm-form-input">
                            @error('start_time') <span style="color:#f87171;font-size:.75rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group">
                            <label class="cbm-form-label" for="cln-end">Jam selesai</label>
                            <input id="cln-end" type="time" wire:model="end_time" class="cbm-form-input">
                            @error('end_time') <span style="color:#f87171;font-size:.75rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group">
                            <label class="cbm-form-label" for="cln-shift">Shift *</label>
                            <div class="cbm-select-wrap">
                                <select id="cln-shift" wire:model="shift" class="cbm-form-select">
                                    <option value="">-- Pilih --</option>
                                    @foreach($shifts as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach
                                </select>
                            </div>
                            @error('shift') <span style="color:#f87171;font-size:.75rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group">
                            <label class="cbm-form-label" for="cln-doc-type">Doc Type</label>
                            <input id="cln-doc-type" type="text" wire:model="doc_type" class="cbm-form-input" placeholder="CML / WO / DBI" style="text-transform:uppercase;">
                            @error('doc_type') <span style="color:#f87171;font-size:.75rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group">
                            <label class="cbm-form-label" for="cln-ref-no">No. Doc</label>
                            <input id="cln-ref-no" type="text" wire:model="ref_no" class="cbm-form-input" placeholder="Nomor dokumen">
                            @error('ref_no') <span style="color:#f87171;font-size:.75rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group">
                            <label class="cbm-form-label" for="cln-op">Operator / Tim</label>
                            <input id="cln-op" type="text" wire:model="operator" class="cbm-form-input" placeholder="Nama / tim">
                            @error('operator') <span style="color:#f87171;font-size:.75rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                        <div class="cbm-form-group">
                            <label class="cbm-form-label" for="cln-status">Status *</label>
                            <div class="cbm-select-wrap">
                                <select id="cln-status" wire:model.live="status" class="cbm-form-select {{ $status === 'Open' ? 'cbm-status-open' : 'cbm-status-closed' }}">
                                    <option value="Open">Open (dalam proses)</option>
                                    <option value="Closed">Closed (selesai)</option>
                                </select>
                            </div>
                            @error('status') <span style="color:#f87171;font-size:.75rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="cbm-form-group" style="margin-bottom:0;">
                        <label class="cbm-form-label" for="cln-remarks">Remarks</label>
                        <textarea id="cln-remarks" wire:model="remarks" class="cbm-form-textarea" placeholder="Catatan tambahan (opsional)"></textarea>
                        @error('remarks') <span style="color:#f87171;font-size:.75rem;font-weight:600;">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeModal" class="mod-btn-outline">Batal</button>
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">Simpan</span>
                        <span wire:loading wire:target="save"><span class="cbm-spinner"></span> Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- ═══════ Delete confirmation ═══════ --}}
    @if($deleteId)
    <div class="cbm-modal-overlay" x-data x-on:keydown.escape.window="$wire.cancelDelete()" wire:click.self="cancelDelete" style="display:flex;">
        <div class="cbm-modal-panel" style="max-width:24rem;" @click.stop>
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">Hapus data?</div>
                    <div class="cbm-modal-subtitle">Data yang dihapus tidak dapat dikembalikan.</div>
                </div>
            </div>
            <div class="cbm-modal-footer">
                <button type="button" wire:click="cancelDelete" class="mod-btn-outline">Batal</button>
                <button type="button" wire:click="delete" class="mod-btn-primary" style="background:linear-gradient(135deg,#ef4444,#dc2626);box-shadow:0 4px .875rem rgba(239,68,68,.4);" wire:loading.attr="disabled" wire:target="delete">
                    <span wire:loading.remove wire:target="delete">Ya, hapus</span>
                    <span wire:loading wire:target="delete"><span class="cbm-spinner"></span> Menghapus...</span>
                </button>
            </div>
        </div>
    </div>
    @endif
</div>
