<div>
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">Cabin Maintenance</div>
            <div class="mod-title">CML</div>
            <div class="mod-subtitle">Database defect Cabin Aircraft.</div>
        </div>
        <div class="mod-actions" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
            <button type="button" wire:click="openWaModal" class="mod-btn-primary" style="background:#238636;border-color:#2ea043;display:inline-flex;align-items:center;gap:.4rem;box-shadow:0 3px 10px rgba(35,134,54,.25);">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1.1rem;height:1.1rem;">
                    <path fill-rule="evenodd" d="M1.5 4.5a3 3 0 013-3h1.372c.86 0 1.61.586 1.819 1.42l1.105 4.423a1.875 1.875 0 01-.694 1.955l-1.293.97c-.135.101-.164.249-.126.352a11.285 11.285 0 006.697 6.697c.103.038.251.009.352-.126l.97-1.293a1.875 1.875 0 011.955-.694l4.423 1.105c.834.209 1.42.959 1.42 1.82V19.5a3 3 0 01-3 3h-2.25C8.552 22.5 1.5 15.448 1.5 6.75V4.5z" clip-rule="evenodd" />
                </svg>
                Kirim Laporan WA
            </button>
            <button wire:click="exportExcel" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="exportExcel">
                <span wire:loading.remove wire:target="exportExcel">
                    <span style="display:inline-flex;align-items:center;gap:.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.1rem;height:1.1rem;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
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
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.1rem;height:1.1rem;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                Import CML
            </button>
        </div>
    </div>

    {{-- Main Tabs --}}
    <div class="ch-tabs" style="margin-bottom:1.25rem;flex-wrap:wrap;">
        <button type="button" wire:click="setTab('logs')" class="ch-tab {{ $activeTab === 'logs' ? 'on' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M2 4.75A.75.75 0 012.75 4h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 4.75zM2 10a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 10zm0 5.25a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75a.75.75 0 01-.75-.75z" clip-rule="evenodd" /></svg>
            Daftar Log CML <span class="cbm-tab-count">{{ number_format($cmlCount ?? 0) }}</span>
        </button>
        <button type="button" wire:click="setTab('transit')" class="ch-tab {{ $activeTab === 'transit' ? 'on' : '' }}" title="Transit Check CBM">
            Transit Check (CBM) <span class="cbm-tab-count">{{ number_format($transitCount ?? 0) }}</span>
        </button>
        <button type="button" wire:click="setTab('dbi')" class="ch-tab {{ $activeTab === 'dbi' ? 'on' : '' }}" title="DBI">
            DBI <span class="cbm-tab-count">{{ number_format($dbiCount) }}</span>
        </button>
        <button type="button" wire:click="setTab('afml')" class="ch-tab {{ $activeTab === 'afml' ? 'on' : '' }}" title="AFML (Terpisah dari perhitungan CML)">
            AFML <span class="cbm-tab-count">{{ number_format($afmlCount ?? 0) }}</span>
        </button>
        <button type="button" wire:click="setTab('other')" class="ch-tab {{ $activeTab === 'other' ? 'on' : '' }}" title="Lainnya">
            Lainnya <span class="cbm-tab-count">{{ number_format($otherCount ?? 0) }}</span>
        </button>
        <button type="button" wire:click="setTab('all')" class="ch-tab {{ $activeTab === 'all' ? 'on' : '' }}" title="Semua CML (Gabungan Perhitungan)">
            Semua CML <span class="cbm-tab-count">{{ number_format($allCount ?? 0) }}</span>
        </button>
        <button type="button" wire:click="setTab('pivot')" class="ch-tab {{ $activeTab === 'pivot' ? 'on' : '' }}" title="CML Summary (Pivot Matrix)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path d="M15.5 2A1.5 1.5 0 0014 3.5v13a1.5 1.5 0 001.5 1.5h1a1.5 1.5 0 001.5-1.5v-13A1.5 1.5 0 0016.5 2h-1zM9.5 6A1.5 1.5 0 008 7.5v9A1.5 1.5 0 009.5 18h1a1.5 1.5 0 001.5-1.5v-9A1.5 1.5 0 0010.5 6h-1zM3.5 10A1.5 1.5 0 002 11.5v5A1.5 1.5 0 003.5 18h1A1.5 1.5 0 006 16.5v-5A1.5 1.5 0 004.5 10h-1z" /></svg>
            Summary (Pivot)
        </button>
    </div>

    {{-- TAB 1: LOG TABLE --}}
    @if(in_array($activeTab, ['logs', 'transit', 'dbi', 'afml', 'other', 'all'], true))
        <div class="mod-card mod-card-accent-blue">
            @if(count($selectedLogs) > 0)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;background:rgba(13,148,136,0.1);border:1px solid rgba(20,184,166,0.35);border-radius:.65rem;padding:.75rem 1rem;margin-bottom:1rem;flex-wrap:wrap;">
                    <div style="display:flex;align-items:center;gap:.6rem;">
                        <span style="font-weight:700;color:var(--cbm-text);font-size:.875rem;">
                            <span style="background:#0d9488;color:#fff;border-radius:999px;padding:.15rem .6rem;font-size:.78rem;font-weight:800;">{{ count($selectedLogs) }}</span>
                            baris CML dipilih — pindahkan tipe (perhitungan total tetap tergabung di CML):
                        </span>
                    </div>
                    <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                        <button type="button" wire:click="$set('selectedLogs', []); $set('selectAllLogs', false)" class="mod-btn-outline" style="padding:.35rem .75rem;font-size:.78rem;">Batal</button>
                        <button type="button" wire:click="moveSelectedToKind('CML')" class="mod-btn-primary" style="background:#0f766e;border-color:#0d9488;padding:.35rem .8rem;font-size:.78rem;">&rarr; CML Defect</button>
                        <button type="button" wire:click="moveSelectedToKind('TRANSIT')" class="mod-btn-primary" style="background:#0d9488;border-color:#14b8a6;padding:.35rem .8rem;font-size:.78rem;">&rarr; Transit Check (CBM)</button>
                        <button type="button" wire:click="moveSelectedToKind('DBI')" class="mod-btn-primary" style="background:#115e59;border-color:#0d9488;padding:.35rem .8rem;font-size:.78rem;">&rarr; DBI</button>
                        <button type="button" wire:click="moveSelectedToKind('AFML')" class="mod-btn-primary" style="background:#b45309;border-color:#252943;padding:.35rem .8rem;font-size:.78rem;">&rarr; AFML</button>
                        <button type="button" wire:click="moveSelectedToKind('OTHER')" class="mod-btn-outline" style="padding:.35rem .8rem;font-size:.78rem;">&rarr; Lainnya</button>
                        @if($canDelete ?? false)
                            <button type="button" wire:click="deleteSelectedLogs"
                                    wire:confirm="Hapus {{ count($selectedLogs) }} data CML terpilih dari database lokal CBM saja? Data di Google Spreadsheet R01 TIDAK akan terhapus."
                                    class="mod-btn-primary" style="background:#252943;border-color:#252943;padding:.35rem .8rem;font-size:.78rem;">
                                Hapus Terpilih
                            </button>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Toolbar --}}
            <x-log-toolbar :logs="$logs" mode="range" :active="(bool) ($search || $filterStation)" />

            {{-- Table --}}
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th style="width:2.5rem;text-align:center;">
                                <input type="checkbox" wire:model.live="selectAllLogs" style="width:1.05rem;height:1.05rem;accent-color:#0d9488;cursor:pointer;border-radius:.25rem;" title="Pilih Semua">
                            </th>
                            <th>DATE</th>
                            <th>OPERATOR</th>
                            <th>A/C TYPE</th>
                            <th>A/C REG</th>
                            <th>A/C STATUS</th>
                            <th>STA</th>
                            <th>KORHUB</th>
                            <th>SHIFT</th>
                            <th>TASK TYPE</th>
                            <th>DOC TYPE</th>
                            <th>STATUS</th>
                            <th>NO.DOC</th>
                            <th>ACTION TAKEN / REASON</th>
                            <th>START PERFORM</th>
                            <th>FINISH PERFORM</th>
                            <th>MP 1</th>
                            <th>MP 2</th>
                            <th>MP 3</th>
                            <th>MP 4</th>
                            <th>MP 5</th>
                            <th>TOTAL MP</th>
                            <th>INDIVIDUAL MHRS</th>
                            <th>ACTUAL MHRS</th>
                            @if($canDelete ?? false)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr wire:key="cml-row-{{ $log->id }}">
                                <td style="text-align:center;">
                                    <input type="checkbox" wire:model.live="selectedLogs" value="{{ $log->id }}" style="width:1.05rem;height:1.05rem;accent-color:#0d9488;cursor:pointer;border-radius:.25rem;">
                                </td>
                                <td>{{ $log->date ? \Carbon\Carbon::parse($log->date)->format('d M Y') : '' }}</td>
                                <td>{{ $log->operator ?? '' }}</td>
                                <td>{{ $log->ac_type ?? '' }}</td>
                                <td><div class="mod-aircraft-name">{{ $log->aircraft_registration ?? '' }}</div></td>
                                <td>{{ $log->ac_status ?? '' }}</td>
                                <td><strong>{{ $log->station ?? '' }}</strong></td>
                                <td>
                                    @php $cmlKh = \App\Livewire\Modules\Painting\DailyReport::resolveOperationalKorhub($log->station ?? ''); @endphp
                                    @if($cmlKh !== 'Unassigned')
                                        <span style="font-size:.68rem;font-weight:700;padding:.12rem .42rem;border-radius:.3rem;background:rgba(59,130,246,0.14);color:#60a5fa;">{{ $cmlKh }}</span>
                                    @else
                                        <span style="color:var(--cbm-text-muted);">-</span>
                                    @endif
                                </td>
                                <td>{{ $log->shift ?? '' }}</td>
                                <td>{{ $log->task_type ?? '' }}</td>
                                <td>{{ $log->doc_type ?? '' }}</td>
                                <td>
                                    @if(strtolower((string) $log->status) === 'closed')
                                        <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Closed</span>
                                    @else
                                        <span class="mod-badge-open"><span class="mod-badge-dot" style="background:#f87171;"></span>Open</span>
                                    @endif
                                </td>
                                <td>{{ $log->no_doc ?? '' }}</td>
                                <td><x-text-popup :text="$log->description ?? ''" title="Action Taken / Reason" /></td>
                                <td>{{ \App\Support\ManHours::clockText($log->start_perform) ?? '' }}</td>
                                <td>{{ \App\Support\ManHours::clockText($log->finish_perform) ?? '' }}</td>
                                <td>{{ $log->mp1 ?? '' }}</td>
                                <td>{{ $log->mp2 ?? '' }}</td>
                                <td>{{ $log->mp3 ?? '' }}</td>
                                <td>{{ $log->mp4 ?? '' }}</td>
                                <td>{{ $log->mp5 ?? '' }}</td>
                                <td>{{ $log->man_power ?? '' }}</td>
                                <td>{{ $log->individual_mhrs !== null ? number_format((float) $log->individual_mhrs, 2) : '' }}</td>
                                <td>{{ $log->man_hour !== null ? number_format((float) $log->man_hour, 2) : '' }}</td>
                                @if($canDelete ?? false)
                                    <td style="text-align:right;">
                                        <button type="button" wire:click="deleteLog({{ $log->id }})"
                                                wire:confirm="Hapus {{ strtoupper((string) ($log->kind ?: 'CML')) }} {{ $log->no_doc ?: '#'.$log->id }}{{ $log->aircraft_registration ? ' ('.$log->aircraft_registration.')' : '' }} dari database lokal CBM saja? Data di Google Spreadsheet R01 TIDAK akan terhapus."
                                                class="mod-action-btn" style="color:#f87171;border-color:rgba(248,113,113,.4);"
                                                title="Hapus dari database lokal saja (tidak mengubah Google Sheet R01)">
                                            Hapus
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ ($canDelete ?? false) ? 25 : 24 }}">
                                    <div class="mod-empty">
                                        <div class="mod-empty-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                                        </div>
                                        <div class="mod-empty-title">{{ ($search || $filterStation) ? 'Tidak ada data yang cocok' : 'Belum ada data CML' }}</div>
                                        <div class="mod-empty-sub">{{ ($search || $filterStation) ? 'Ubah kata kunci atau tanggal, atau reset filter.' : 'Klik "Import CML" untuk mengunggah log pertama.' }}</div>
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
    @elseif($activeTab === 'pivot')
        <div style="margin-top: 1rem;">
            <livewire:modules.cml-log.pivot :wire:key="'cml-pivot-embedded'" />
        </div>
    @endif

    {{-- Import modal --}}
    @if($isImportModalOpen)
        <div class="cbm-modal-overlay" wire:click.self="$set('isImportModalOpen', false)" style="display:flex;">
            <div class="cbm-modal-panel" style="max-width:32rem;" @click.stop role="dialog" aria-modal="true">
                <div class="cbm-modal-header">
                    <h3 class="cbm-modal-title" style="margin:0;">Import Data CML</h3>
                    <button type="button" class="cbm-modal-close" wire:click="$set('isImportModalOpen', false)" aria-label="Tutup">&times;</button>
                </div>
                <div class="cbm-modal-body">
                    <p style="font-size:.85rem;color:var(--cbm-text-muted);margin:0 0 1rem;">
                        Unggah file Excel (<code>.xlsx</code>, <code>.xls</code>, atau <code>.csv</code>) untuk memuat data CML.
                    </p>
                    <input type="file" wire:model="file" accept=".xlsx,.xls,.csv" class="cbm-form-input" style="margin-bottom:.75rem;">
                    @error('file') <span class="cbm-form-error" style="margin-bottom:.75rem;">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-modal-footer">
                    <button type="button" class="mod-btn-outline" wire:click="$set('isImportModalOpen', false)">Batal</button>
                    <button type="button" class="mod-btn-primary" wire:click="importCml" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="importCml">Import Sekarang</span>
                        <span wire:loading wire:target="importCml">Mengimpor...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
