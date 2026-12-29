<div>
    <x-flow-guide
        id="dja"
        title="Alur DJA"
        :steps="['Sinkron atau Import DJA', 'Pantau Status Pekerjaan', 'Pastikan Tidak Ada Data Ganda']"
    />
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">Planner</div>
            <div class="mod-title">Daily Job Assignment</div>
            <div class="mod-subtitle">Monitoring dan sinkronisasi penugasan kerja harian.</div>
        </div>
        <div class="mod-actions" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
            @if($canViewJobs)
                <a href="{{ route('modules.jobs', array_filter(['tab' => 'planned', 'd' => $dateFilter ?: null])) }}" wire:navigate class="mod-btn-outline" style="border-color:rgba(13,148,136,.45);color:#0d9488;text-decoration:none;font-weight:700;">
                    Buka Modul Job &rarr;
                </a>
            @endif
            @if($canReview)
                <button type="button" wire:click="openQuickFilterModal('wo')" class="mod-btn-primary" style="background:#3A4EFB;border-color:#3A4EFB;display:inline-flex;align-items:center;gap:.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 01.628.74v2.288a2.25 2.25 0 01-.659 1.59l-4.682 4.683a2.25 2.25 0 00-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 018 18.25v-5.757a2.25 2.25 0 00-.659-1.591L2.659 6.22A2.25 2.25 0 012 4.629V2.34a.75.75 0 01.628-.74z" clip-rule="evenodd"/></svg>
                    <span>Quick Filter WO &amp; DMI</span>
                    @if(($newSortirCounts['total'] ?? 0) > 0)
                        <span style="background:rgba(255,255,255,.22);color:#fff;border-radius:999px;padding:.05rem .45rem;font-size:.7rem;font-weight:800;">{{ $newSortirCounts['total'] }}</span>
                    @endif
                </button>
            @endif
            <button type="button" wire:click="matchDailyReport" wire:loading.attr="disabled" wire:target="matchDailyReport" class="mod-btn-outline" style="border-color:rgba(59,130,246,.45);color:var(--cbm-blue,#3b82f6);display:inline-flex;align-items:center;gap:.4rem;">
                <span wire:loading.remove wire:target="matchDailyReport">Match Daily Report</span>
                <span wire:loading wire:target="matchDailyReport"><span class="cbm-spinner"></span> Mencocokkan...</span>
            </button>
            <button type="button" wire:click="collectAndPushR01" wire:loading.attr="disabled" wire:target="collectAndPushR01" class="mod-btn-primary" style="background:#0d9488;border-color:#14b8a6;display:inline-flex;align-items:center;gap:.45rem;box-shadow:0 3px 10px rgba(13,148,136,.25);">
                <span wire:loading.remove wire:target="collectAndPushR01" style="display:inline-flex;align-items:center;gap:.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                    Collect &amp; Push R01
                </span>
                <span wire:loading wire:target="collectAndPushR01"><span class="cbm-spinner"></span> Memproses R01...</span>
            </button>
            @if($activeTab === 'data')
                <button type="button" wire:click="exportExcel" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="exportExcel">
                    <span wire:loading.remove wire:target="exportExcel">
                        <span style="display:inline-flex;align-items:center;gap:.4rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                            Export Excel
                        </span>
                    </span>
                    <span wire:loading wire:target="exportExcel"><span class="cbm-spinner"></span> Mengexport...</span>
                </button>
            @endif
        </div>
    </div>

    <div class="cbm-seg" role="tablist" aria-label="Tampilan DJA">
        <button type="button" role="tab" wire:click="setTab('data')" class="cbm-seg-btn {{ $activeTab === 'data' ? 'active' : '' }}" aria-selected="{{ $activeTab === 'data' ? 'true' : 'false' }}">DJA Data</button>
        @if($canReview)
            <button type="button" role="tab" wire:click="setTab('sortir')" class="cbm-seg-btn {{ $activeTab === 'sortir' ? 'active' : '' }}" aria-selected="{{ $activeTab === 'sortir' ? 'true' : 'false' }}">
                Sortir Checkbox (WO &amp; DMI) @if(($newSortirCounts['total'] ?? 0) > 0)<span class="cbm-tab-count" style="background:#0d9488;color:#fff;border-color:transparent;">{{ $newSortirCounts['total'] }}</span>@endif
            </button>
            <button type="button" role="tab" wire:click="setTab('review')" class="cbm-seg-btn {{ $activeTab === 'review' ? 'active' : '' }}" aria-selected="{{ $activeTab === 'review' ? 'true' : 'false' }}">
                Review Sync @if($reviewCounts['review'] > 0)<span class="cbm-tab-count" style="background:#33A4FA;color:#fff;border-color:transparent;">{{ $reviewCounts['review'] }}</span>@endif
            </button>
        @endif
        <button type="button" role="tab" wire:click="setTab('sync')" class="cbm-seg-btn {{ $activeTab === 'sync' ? 'active' : '' }}" aria-selected="{{ $activeTab === 'sync' ? 'true' : 'false' }}">Import &amp; Sync</button>
    </div>

    <x-flash />

    @if(($newSortirCounts['total'] ?? 0) > 0 && $canReview && $activeTab !== 'sortir')
        <div role="alert" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;background:rgba(13,148,136,0.12);border:1px solid rgba(20,184,166,0.4);border-radius:.75rem;padding:.85rem 1.15rem;margin-bottom:1rem;flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:.65rem;">
                <span style="background:#0d9488;color:#fff;border-radius:999px;padding:.2rem .65rem;font-size:.78rem;font-weight:800;">BARU</span>
                <span style="font-size:.875rem;color:var(--cbm-text);font-weight:600;">
                    Terdapat <strong>{{ number_format($newSortirCounts['total']) }}</strong> baris deskripsi baru dari DJA R01 (WO: {{ $newSortirCounts['wo'] }}, DMI: {{ $newSortirCounts['dmi'] }}) yang belum disortir.
                </span>
            </div>
            <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                <button type="button" wire:click="openQuickFilterModal('wo')" class="mod-btn-primary" style="background:#3A4EFB;border-color:#3A4EFB;padding:.45rem .95rem;font-size:.8125rem;">
                    Quick Filter Modal &rarr;
                </button>
                <button type="button" wire:click="setTab('sortir')" class="mod-btn-primary" style="background:#0d9488;border-color:#14b8a6;padding:.45rem .95rem;font-size:.8125rem;">
                    Buka Sortir Checkbox &rarr;
                </button>
            </div>
        </div>
    @endif

    @if($syncSetting->spreadsheet_id)
        @if($freshness['failed'])
            <div class="cbm-flash cbm-flash-error" role="alert" style="margin-bottom:1rem; border-radius:.75rem; padding:.85rem 1rem; word-break:break-word;">
                <div style="font-weight:700; display:flex; align-items:center; gap:.45rem; margin-bottom:.3rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" style="width:1.2rem;height:1.2rem;flex-shrink:0;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    <span>Sync DJA Terakhir Gagal ({{ $freshness['minutes'] !== null ? $freshness['minutes'].' menit lalu' : 'belum pernah berhasil' }})</span>
                </div>
                <div style="font-size:.82rem; line-height:1.5;">
                    @php $saEmail = \App\Models\SyncSetting::canOverrideSheet() ? \App\Services\GoogleSheetsReader::getServiceAccountEmail() : null; @endphp
                    @if(str_contains($syncSetting->last_message, '403') || str_contains($syncSetting->last_message, 'PERMISSION_DENIED') || str_contains($syncSetting->last_message, 'permission'))
                        Izin akses ditolak (403): Google Sheet belum dibagikan ke Service Account sebagai <strong>Viewer / Pelihat</strong>.
                        @if($saEmail)
                            <div style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(0,0,0,0.3); border-radius:4px; padding:.2rem .5rem; margin-top:.35rem; font-family:monospace; font-size:.78rem; word-break:break-all;">
                                <span>{{ $saEmail }}</span>
                            </div>
                        @endif
                    @else
                        {{ Str::limit($syncSetting->last_message, 250) }}
                    @endif
                </div>
            </div>
        @elseif($freshness['stale'])
            <div class="mod-hint mod-hint-warn" role="alert">
                Data DJA belum diperbarui {{ $freshness['minutes'] !== null ? $freshness['minutes'].' menit' : 'sama sekali' }}. Sync otomatis seharusnya berjalan setiap 15 menit.
                Pastikan scheduler server aktif (<code>php artisan schedule:run</code> tiap menit), atau jalankan sinkronisasi manual di tab Import &amp; Sinkronisasi.
            </div>
        @endif
    @endif

    @if($activeTab === 'data')
        {{-- Summary --}}
        <div class="mod-stats">
            <div class="mod-stat"><div class="mod-stat-label">Total Tasks</div><div class="mod-stat-value">{{ number_format($stats['total']) }}</div><div class="mod-stat-sub">{{ ($search || $dateFilter) ? 'sesuai filter' : 'semua tanggal' }}</div></div>
            <div class="mod-stat"><div class="mod-stat-label">Pesawat</div><div class="mod-stat-value">{{ number_format($stats['aircraft']) }}</div><div class="mod-stat-sub">registrasi unik</div></div>
            <div class="mod-stat"><div class="mod-stat-label">Station</div><div class="mod-stat-value">{{ number_format($stats['stations']) }}</div><div class="mod-stat-sub">station terlibat</div></div>
            <div class="mod-stat"><div class="mod-stat-label">Tanggal terbaru</div><div class="mod-stat-value">{{ $stats['latest'] ? \Carbon\Carbon::parse($stats['latest'])->format('d M Y') : '-' }}</div><div class="mod-stat-sub">data DJA terakhir</div></div>
        </div>

        <div class="mod-card mod-card-accent-blue">
            @if(count($selectedDjas) > 0 && $canReview)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.25);border-radius:.65rem;padding:.75rem 1rem;margin-bottom:1rem;flex-wrap:wrap;">
                    <div style="display:flex;align-items:center;gap:.6rem;">
                        <span style="font-weight:700;color:var(--cbm-text);font-size:.875rem;">
                            <span style="background:var(--cbm-red,#252943);color:#fff;border-radius:999px;padding:.15rem .6rem;font-size:.78rem;font-weight:800;">{{ count($selectedDjas) }}</span>
                            tugas dipilih
                        </span>
                        <span style="color:var(--cbm-text-muted);font-size:.8125rem;">(Bukan jobdesk CBM / tidak sengaja lolos sync)</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:.5rem;">
                        <button type="button" wire:click="$set('selectedDjas', []); $set('selectAllDjas', false)" class="mod-btn-outline" style="padding:.4rem .85rem;font-size:.8125rem;">
                            Batal
                        </button>
                        <button type="button" wire:click="bulkRemoveFromDja" wire:confirm="Yakin ingin mengeluarkan {{ count($selectedDjas) }} tugas dari DJA? Log terkait yang belum disubmit akan dihapus dan tugas ditandai ditolak." wire:loading.attr="disabled" style="display:inline-flex;align-items:center;gap:.4rem;padding:.4rem .9rem;font-size:.8125rem;background:#252943;color:#fff;border:none;border-radius:.5rem;cursor:pointer;font-weight:700;">
                            <svg xmlns="http://www.w3.org/2000/svg" style="width:1rem;height:1rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>
                            Keluarkan dari DJA &amp; Pindahkan ke Ditolak
                        </button>
                    </div>
                </div>
            @endif

            <x-log-toolbar :logs="$rows" mode="date" :active="(bool) ($search || $dateFilter)" placeholder="Cari registrasi, task ID, station..." />

            <div class="mod-table-wrap">
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            @if($canReview)
                                <th style="width:2.5rem;text-align:center;">
                                    <input type="checkbox" wire:model.live="selectAllDjas" style="width:1.05rem;height:1.05rem;accent-color:var(--cbm-blue,#3b82f6);cursor:pointer;border-radius:.25rem;" title="Pilih Semua">
                                </th>
                            @endif
                            <th>DATE</th>
                            <th>REG A/C</th>
                            <th>TASK ID</th>
                            <th>JOB TYPE</th>
                            <th>STATION</th>
                            <th>DESKRIPSI</th>
                            <th>RELATED REPORT</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            @php
                                $linked = [
                                    'WO' => $row->wo_logs_count, 'DMI' => $row->dmi_logs_count,
                                    'NSRDI' => $row->nsrdi_logs_count, 'CML' => $row->cml_logs_count,
                                ];
                            @endphp
                            <tr wire:key="dja-{{ $row->id }}">
                                @if($canReview)
                                    <td style="text-align:center;">
                                        <input type="checkbox" wire:model.live="selectedDjas" value="{{ $row->id }}" style="width:1.05rem;height:1.05rem;accent-color:var(--cbm-blue,#3b82f6);cursor:pointer;border-radius:.25rem;">
                                    </td>
                                @endif
                                <td style="white-space:nowrap;">
                                    {{ \Carbon\Carbon::parse($row->date)->format('d M Y') }}
                                    @if(! empty($row->last_dja_date) && substr((string) $row->last_dja_date, 0, 10) !== substr((string) $row->date, 0, 10))
                                        <div style="font-size:0.68rem;color:var(--cbm-text-muted);margin-top:2px;">
                                            DJA: {{ \Carbon\Carbon::parse($row->last_dja_date)->format('d M Y') }}
                                        </div>
                                    @endif
                                </td>
                                <td><div class="mod-aircraft-name">{{ $row->aircraft_registration }}</div></td>
                                <td>{{ $row->task_id }}</td>
                                <td>{{ $row->job_type }}</td>
                                <td>{{ $row->station ?: '-' }}</td>
                                <td>
                                    <x-text-popup :text="$row->description ?: '-'" title="Deskripsi Tugas" />
                                    @if(! empty($row->reappeared_note))
                                        <div style="margin-top:4px;">
                                            <span style="display:inline-flex;align-items:center;gap:4px;font-size:0.69rem;font-weight:700;padding:0.15rem 0.48rem;border-radius:999px;background:rgba(245,158,11,0.16);color:#33A4FA;border:1px solid rgba(245,158,11,0.4);">
                                                {{ $row->reappeared_note }}
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if(array_sum($linked) === 0)
                                        <span class="mod-badge-inactive">Belum ada</span>
                                    @else
                                        <div style="display:flex;gap:.25rem;flex-wrap:wrap;">
                                            @foreach($linked as $label => $n)
                                                @if($n > 0)<span class="mod-badge-closed">{{ $label }} {{ $n }}</span>@endif
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canReview ? 8 : 7 }}">
                                    <div class="mod-empty">
                                        <div class="mod-empty-title">{{ ($search || $dateFilter) ? 'Tidak ada data yang cocok' : 'Belum ada data DJA' }}</div>
                                        <div class="mod-empty-sub">
                                            @if($search || $dateFilter)
                                                Ubah kata kunci, tanggal, atau reset filter.
                                            @else
                                                Buka tab <a href="#" wire:click.prevent="setTab('sync')" style="color:var(--cbm-blue);font-weight:700;">Import &amp; Sinkronisasi</a> untuk memuat data DJA.
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($rows->hasPages())
                <div class="mod-pagination">{{ $rows->links('pagination::tailwind') }}</div>
            @endif
        </div>
    @elseif($activeTab === 'sortir')
        <div class="mod-hint" style="background:var(--cbm-nav-hover);color:var(--cbm-text-muted);border-color:var(--cbm-card-border);">
            <strong>Sortir Checkbox Deskripsi (DJA WO &amp; DJA DMI):</strong> Centang baris berdasarkan <strong>Task Description / WO Description</strong> (untuk WO) atau <strong>DMI Description</strong> (untuk DMI) yang termasuk pekerjaan CBM, lalu klik <strong>Masukkan ke DJA CBM</strong>. Semua baris dengan deskripsi yang sama otomatis ikut tersortir dan diingat pada sync berikutnya.
        </div>

        <div class="mod-card mod-card-accent-blue">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:1rem;">
                <div class="cbm-tabs" style="margin-bottom:0;">
                    <button type="button" wire:click="setSortirKind('wo')" class="cbm-tab {{ $sortirKind === 'wo' ? 'active' : '' }}">
                        DJA WO (Task &amp; WO Description) <span class="cbm-tab-count">{{ number_format($newSortirCounts['wo'] ?? 0) }}</span>
                    </button>
                    <button type="button" wire:click="setSortirKind('dmi')" class="cbm-tab {{ $sortirKind === 'dmi' ? 'active' : '' }}">
                        DJA DMI (DMI Description) <span class="cbm-tab-count">{{ number_format($newSortirCounts['dmi'] ?? 0) }}</span>
                    </button>
                    <button type="button" wire:click="setSortirKind('unplanned_collect')" class="cbm-tab {{ $sortirKind === 'unplanned_collect' ? 'active' : '' }}">
                        Collect Unplanned R01 (WO &amp; DMI) <span class="cbm-tab-count">{{ number_format($newSortirCounts['unplanned_collect'] ?? 0) }}</span>
                    </button>
                </div>

                @if($sortirKind !== 'unplanned_collect')
                    <div style="display:flex;gap:.35rem;flex-wrap:wrap;">
                        @foreach(['pending' => 'Belum Disortir (Baru)', 'accepted' => 'CBM (Diterima)', 'rejected' => 'Bukan CBM (Ditolak)', 'all' => 'Semua'] as $sVal => $sLabel)
                            <button type="button" wire:click="setSortirStatus('{{ $sVal }}')" class="mod-btn-outline" style="padding:.35rem .75rem;font-size:.78rem;{{ $sortirStatus === $sVal ? 'background:#0d9488;color:#fff;border-color:#0d9488;' : '' }}">
                                {{ $sLabel }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            @if($sortirKind === 'unplanned_collect')
                @if(count($selectedUnplannedCollect) > 0)
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;background:rgba(13,148,136,0.1);border:1px solid rgba(20,184,166,0.35);border-radius:.65rem;padding:.75rem 1rem;margin-bottom:1rem;flex-wrap:wrap;">
                        <span style="font-weight:700;color:var(--cbm-text);font-size:.875rem;">
                            {{ count($selectedUnplannedCollect) }} Unplanned WO/DMI dipilih untuk dikoleksi ke Laporan Harian
                        </span>
                        <button type="button" wire:click="collectSelectedUnplanned" class="mod-btn-primary" style="background:#0d9488;border-color:#14b8a6;padding:.45rem .95rem;font-size:.8125rem;">
                            Koleksi ke Laporan Harian ({{ count($selectedUnplannedCollect) }})
                        </button>
                    </div>
                @endif

                <div class="mod-table-wrap">
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th style="width:2.75rem;text-align:center;">PILIH</th>
                                <th>JENIS</th>
                                <th>NO. DOC</th>
                                <th>AC REG</th>
                                <th>STATION</th>
                                <th style="min-width:28rem;">DESKRIPSI PEKERJAAN</th>
                                <th>STATUS</th>
                                <th>TANGGAL</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($unplannedCollectRows as $uRow)
                                <tr wire:key="ucol-{{ $uRow->token }}">
                                    <td style="text-align:center;">
                                        <input type="checkbox" wire:model.live="selectedUnplannedCollect" value="{{ $uRow->token }}" style="width:1.1rem;height:1.1rem;accent-color:#0d9488;cursor:pointer;">
                                    </td>
                                    <td><span class="mod-badge-progress">{{ $uRow->kind }}</span></td>
                                    <td style="font-weight:700;">{{ $uRow->doc_no ?: '-' }}</td>
                                    <td><div class="mod-aircraft-name">{{ $uRow->ac_reg ?: '-' }}</div></td>
                                    <td>{{ $uRow->station ?: '-' }}</td>
                                    <td style="white-space:normal;line-height:1.5;font-size:.875rem;">{{ $uRow->description ?: '-' }}</td>
                                    <td><span class="mod-badge-closed">{{ $uRow->status ?: 'Closed' }}</span></td>
                                    <td>{{ $uRow->date ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="mod-empty">
                                            <div class="mod-empty-title">Semua data Unplanned WO &amp; DMI sudah dikoleksi</div>
                                            <div class="mod-empty-sub">Data Unplanned WO &amp; DMI dari R01 yang belum dikoleksi akan muncul di sini.</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                @if(count($selectedSortIds) > 0 && $canReview)
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;background:rgba(13,148,136,0.1);border:1px solid rgba(20,184,166,0.35);border-radius:.65rem;padding:.8rem 1rem;margin-bottom:1rem;flex-wrap:wrap;">
                        <div style="display:flex;align-items:center;gap:.6rem;">
                            <span style="font-weight:700;color:var(--cbm-text);font-size:.875rem;">
                                <span style="background:#0d9488;color:#fff;border-radius:999px;padding:.15rem .65rem;font-size:.78rem;font-weight:800;">{{ count($selectedSortIds) }}</span>
                                baris deskripsi dipilih
                            </span>
                        </div>
                        <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                            <button type="button" wire:click="$set('selectedSortIds', []); $set('selectAllSort', false)" class="mod-btn-outline" style="padding:.4rem .85rem;font-size:.8125rem;">
                                Batal
                            </button>
                            <button type="button" wire:click="acceptSelectedSort" wire:loading.attr="disabled" style="display:inline-flex;align-items:center;gap:.4rem;padding:.45rem 1rem;font-size:.8125rem;background:#0d9488;color:#fff;border:none;border-radius:.5rem;cursor:pointer;font-weight:700;">
                                <svg xmlns="http://www.w3.org/2000/svg" style="width:1rem;height:1rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                                Masukkan ke DJA CBM ({{ count($selectedSortIds) }})
                            </button>
                            <button type="button" wire:click="rejectSelectedSort" wire:loading.attr="disabled" style="display:inline-flex;align-items:center;gap:.4rem;padding:.45rem 1rem;font-size:.8125rem;background:#252943;color:#fff;border:none;border-radius:.5rem;cursor:pointer;font-weight:700;">
                                <svg xmlns="http://www.w3.org/2000/svg" style="width:1rem;height:1rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                                Tandai Bukan CBM ({{ count($selectedSortIds) }})
                            </button>
                        </div>
                    </div>
                @endif

                <x-log-toolbar :logs="$sortirRows" mode="date" :active="(bool) ($search || $dateFilter)" placeholder="Filter teks deskripsi (Task Description / WO Description / DMI Description), No. Doc, ATA, atau Reg A/C..." />

                <div class="mod-table-wrap">
                    <table class="mod-table mod-table-compact">
                        <thead>
                            <tr>
                                @if($canReview)
                                    <th style="width:2.5rem;text-align:center;">
                                        <input type="checkbox" wire:model.live="selectAllSort" style="width:1.05rem;height:1.05rem;accent-color:#0d9488;cursor:pointer;border-radius:.25rem;" title="Pilih Semua">
                                    </th>
                                @endif
                                <th>NO. DOC</th>
                                <th>AC REG</th>
                                <th>PLAN STA</th>
                                <th>PLAN DATE</th>
                                @if($sortirKind === 'wo')
                                    <th>TASK CARD</th>
                                @endif
                                <th style="min-width:15rem;max-width:22rem;">{{ $sortirKind === 'wo' ? 'TASK CARD DESCRIPTION & WO DESCRIPTION' : 'DMI DESCRIPTION' }}</th>
                                <th>ATA / CAT</th>
                                <th>STATUS SORTIR</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sortirRows as $sRow)
                                @php
                                    $tcDesc = $sRow->payload['log']['task_card_description'] ?? null;
                                    $tcCode = $sRow->payload['log']['task_card'] ?? ($sRow->payload['task_card'] ?? null);
                                    $planSta = $sRow->payload['log']['plan_station'] ?? ($sRow->payload['station'] ?? '-');
                                    $planDateRaw = $sRow->payload['log']['plan_date'] ?? ($sRow->payload['date'] ?? null);
                                    $isUnplannedSort = ! empty($sRow->payload['is_unplanned']) || stripos((string) $sRow->tab, 'UNPLAN') !== false;
                                @endphp
                                <tr wire:key="sortir-{{ $sRow->id }}">
                                    @if($canReview)
                                        <td style="text-align:center;vertical-align:top;padding-top:.85rem;">
                                            <input type="checkbox" wire:model.live="selectedSortIds" value="{{ $sRow->id }}" style="width:1.15rem;height:1.15rem;accent-color:#0d9488;cursor:pointer;border-radius:.25rem;">
                                        </td>
                                    @endif
                                    <td style="vertical-align:top;font-weight:700;white-space:nowrap;">
                                        {{ $sRow->task_id ?: '-' }}
                                        @if($isUnplannedSort)
                                            <div style="margin-top:.2rem;"><span class="mod-badge-progress" style="font-size:.62rem;background:rgba(245,158,11,.15);color:#33A4FA;">UNPLANNED</span></div>
                                        @endif
                                    </td>
                                    <td style="vertical-align:top;"><div class="mod-aircraft-name">{{ $sRow->aircraft_registration ?: '-' }}</div></td>
                                    <td style="vertical-align:top;font-weight:700;white-space:nowrap;">{{ $planSta ?: '-' }}</td>
                                    <td style="vertical-align:top;white-space:nowrap;font-size:.8rem;color:var(--cbm-text-muted);">{{ $planDateRaw ? \Carbon\Carbon::parse($planDateRaw)->format('d M Y') : '-' }}</td>
                                    @if($sortirKind === 'wo')
                                        <td style="vertical-align:top;font-family:monospace;font-weight:700;color:#0d9488;white-space:nowrap;">{{ $tcCode ?: '-' }}</td>
                                    @endif
                                    <td style="white-space:normal;line-height:1.55;font-size:.875rem;padding:.75rem 1rem;">
                                        @if($tcDesc && $tcDesc !== $sRow->description)
                                            <div style="font-weight:700;color:var(--cbm-text);margin-bottom:.25rem;">
                                                @if($tcCode)<span style="color:#0d9488;font-family:monospace;">[{{ $tcCode }}]</span> @endif{{ $tcDesc }}
                                            </div>
                                        @endif
                                        <div style="color:var(--cbm-text);font-weight:{{ $tcDesc ? '500' : '600' }};">{{ $sRow->description ?: '-' }}</div>
                                    </td>
                                    <td style="vertical-align:top;">
                                        <div>{{ $sRow->ata ?: '-' }}</div>
                                        @if($sRow->category)<div class="mod-aircraft-sub">{{ $sRow->category }}</div>@endif
                                    </td>
                                    <td style="vertical-align:top;">
                                        @if($sRow->decision === 'accepted')
                                            <span class="mod-badge-closed">{{ $isUnplannedSort ? 'CBM (Unplanned)' : 'CBM (DJA)' }}</span>
                                        @elseif($sRow->decision === 'rejected')
                                            <span class="mod-badge-open">Bukan CBM</span>
                                        @else
                                            <span class="mod-badge-progress" style="background:rgba(245,158,11,.15);color:#fbbf24;">Belum Disortir</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ ($canReview ? 8 : 7) + ($sortirKind === 'wo' ? 1 : 0) }}">
                                        <div class="mod-empty">
                                            <div class="mod-empty-title">Tidak ada baris deskripsi pada filter ini</div>
                                            <div class="mod-empty-sub">Ubah filter status di kanan atas atau jalankan sinkronisasi DJA R01.</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($sortirRows && $sortirRows->hasPages())
                    <div class="mod-pagination">{{ $sortirRows->links('pagination::tailwind') }}</div>
                @endif
            @endif
        </div>
    @elseif($activeTab === 'review')
        <div class="mod-hint" style="background:var(--cbm-nav-hover);color:var(--cbm-text-muted);border-color:var(--cbm-card-border);">
            Baris dari sheet planner yang belum masuk DJA (termasuk <strong>WO &amp; DMI</strong> yang belum disaring dan <strong>NSRDI</strong> tanpa/non-CBM category) ditampung sementara di sini.
            Untuk menyaring WO &amp; DMI sekaligus membuang sisanya secara otomatis, gunakan <strong>Quick Filter WO &amp; DMI</strong>. Atau gunakan <strong>Bersihkan Tab Ini</strong> untuk membuang seluruh item pada tab ini.
        </div>

        <div class="mod-card mod-card-accent-blue">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;margin-bottom:.75rem;">
                <div class="cbm-tabs" style="margin-bottom:0;">
                    @foreach(['review' => 'Perlu review', 'reject' => 'Ditolak aturan', 'decided' => 'Sudah diputuskan'] as $value => $label)
                        <button type="button" wire:click="$set('reviewFilter', '{{ $value }}')" class="cbm-tab {{ $reviewFilter === $value ? 'active' : '' }}">
                            {{ $label }} <span class="cbm-tab-count">{{ number_format($reviewCounts[$value]) }}</span>
                        </button>
                    @endforeach
                </div>

                @if($canReview)
                    <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                        @if(($newSortirCounts['wo'] ?? 0) > 0)
                            <button type="button" wire:click="openQuickFilterModal('wo')" class="mod-btn-outline" style="padding:.35rem .75rem;font-size:.78rem;border-color:rgba(53,91,245,.45);color:var(--cbm-blue,#3A4EFB);">
                                Quick Filter WO ({{ $newSortirCounts['wo'] }})
                            </button>
                        @endif
                        @if(($newSortirCounts['dmi'] ?? 0) > 0)
                            <button type="button" wire:click="openQuickFilterModal('dmi')" class="mod-btn-outline" style="padding:.35rem .75rem;font-size:.78rem;border-color:rgba(245,158,11,.45);color:#33A4FA;">
                                Quick Filter DMI ({{ $newSortirCounts['dmi'] }})
                            </button>
                        @endif
                        @if($reviews && $reviews->total() > 0)
                            <button
                                type="button"
                                wire:click="clearCurrentReviewBucket"
                                wire:confirm="Yakin ingin membuang/membersihkan semua item pada tab Review Sync ini? Item pending tidak akan muncul lagi kecuali datanya berubah."
                                wire:loading.attr="disabled"
                                class="mod-btn-outline"
                                style="padding:.35rem .75rem;font-size:.78rem;color:#252943;border-color:rgba(239,68,68,.4);"
                            >
                                {{ $search !== '' ? 'Bersihkan Hasil Ini' : 'Bersihkan Tab Ini' }} ({{ number_format($reviews->total()) }})
                            </button>
                        @endif
                    </div>
                @endif
            </div>

            @if(count($selectedReviews) > 0 && $canReview)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;background:rgba(59,130,246,0.08);border:1px solid rgba(59,130,246,0.25);border-radius:.65rem;padding:.75rem 1rem;margin-bottom:1rem;flex-wrap:wrap;">
                    <div style="display:flex;align-items:center;gap:.6rem;">
                        <span style="font-weight:700;color:var(--cbm-text);font-size:.875rem;">
                            <span style="background:var(--cbm-blue,#3b82f6);color:#fff;border-radius:999px;padding:.15rem .6rem;font-size:.78rem;font-weight:800;">{{ count($selectedReviews) }}</span>
                            baris dipilih
                        </span>
                    </div>
                    <div style="display:flex;align-items:center;gap:.5rem;">
                        <button type="button" wire:click="$set('selectedReviews', []); $set('selectAllReviews', false)" class="mod-btn-outline" style="padding:.4rem .85rem;font-size:.8125rem;">
                            Batal
                        </button>
                        <button type="button" wire:click="bulkAcceptReviews" wire:loading.attr="disabled" style="display:inline-flex;align-items:center;gap:.4rem;padding:.4rem .9rem;font-size:.8125rem;background:#3A4EFB;color:#fff;border:none;border-radius:.5rem;cursor:pointer;font-weight:700;">
                            <svg xmlns="http://www.w3.org/2000/svg" style="width:1rem;height:1rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                            Terima Terpilih ({{ count($selectedReviews) }})
                        </button>
                        <button type="button" wire:click="bulkRejectReviews" wire:loading.attr="disabled" style="display:inline-flex;align-items:center;gap:.4rem;padding:.4rem .9rem;font-size:.8125rem;background:#252943;color:#fff;border:none;border-radius:.5rem;cursor:pointer;font-weight:700;">
                            <svg xmlns="http://www.w3.org/2000/svg" style="width:1rem;height:1rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                            Tolak Terpilih ({{ count($selectedReviews) }})
                        </button>
                    </div>
                </div>
            @endif

            <x-log-toolbar :logs="$reviews" mode="none" :active="(bool) $search" placeholder="Cari task, registrasi, deskripsi, alasan..." />

            <div class="mod-table-wrap">
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            @if($canReview)
                                <th style="width:2.5rem;text-align:center;">
                                    <input type="checkbox" wire:model.live="selectAllReviews" style="width:1.05rem;height:1.05rem;accent-color:var(--cbm-blue,#3b82f6);cursor:pointer;border-radius:.25rem;" title="Pilih Semua">
                                </th>
                            @endif
                            <th>JENIS</th><th>TASK ID</th><th>REG A/C</th><th>DESKRIPSI</th><th>ATA / CATEGORY</th><th>ALASAN SISTEM</th><th>LAST SEEN</th><th style="text-align:right;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reviews as $r)
                            <tr wire:key="review-{{ $r->id }}">
                                @if($canReview)
                                    <td style="text-align:center;">
                                        <input type="checkbox" wire:model.live="selectedReviews" value="{{ $r->id }}" style="width:1.05rem;height:1.05rem;accent-color:var(--cbm-blue,#3b82f6);cursor:pointer;border-radius:.25rem;">
                                    </td>
                                @endif
                                @php
                                    $isUnplannedReview = ! empty($r->payload['is_unplanned']) || stripos((string) $r->tab, 'UNPLAN') !== false;
                                @endphp
                                <td>
                                    <span class="mod-badge-progress" style="text-transform:uppercase;">{{ $r->kind }}</span>
                                    @if($isUnplannedReview)
                                        <span class="mod-badge-progress" style="font-size:.62rem;margin-left:.25rem;background:rgba(245,158,11,.15);color:#33A4FA;">UNPLANNED</span>
                                    @endif
                                </td>
                                <td>{{ $r->task_id ?: '-' }}</td>
                                <td><div class="mod-aircraft-name">{{ $r->aircraft_registration ?: '-' }}</div></td>
                                <td style="max-width:22rem;white-space:normal;"><x-text-popup :text="$r->description ?: '-'" title="Deskripsi" /></td>
                                <td>{{ $r->ata ?: '-' }}@if($r->category) <span class="mod-aircraft-sub">{{ $r->category }}</span>@endif</td>
                                <td style="max-width:18rem;white-space:normal;">
                                    <div style="font-size:.8125rem;">{{ $r->reason }}</div>
                                    <div class="mod-aircraft-sub">{{ $r->rule }}</div>
                                </td>
                                <td style="white-space:nowrap;">{{ $r->last_seen_at?->diffForHumans() }}</td>
                                <td style="text-align:right;">
                                    <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                                        @if($r->decision)
                                            <span class="{{ $r->decision === 'accepted' ? 'mod-badge-closed' : 'mod-badge-open' }}">{{ $r->decision === 'accepted' ? 'Diterima' : 'Ditolak' }}@if($r->decider) &middot; {{ $r->decider->name }}@endif</span>
                                            <button type="button" wire:click="resetReview({{ $r->id }})" class="mod-action-btn">Batalkan</button>
                                        @else
                                            <button type="button" wire:click="acceptReview({{ $r->id }})" wire:loading.attr="disabled" class="mod-action-btn" style="color:#3A4EFB;border-color:rgba(16,185,129,.4);">Terima</button>
                                            <button type="button" wire:click="rejectReview({{ $r->id }})" wire:loading.attr="disabled" class="mod-action-btn" style="color:#252943;border-color:rgba(239,68,68,.35);">Tolak</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canReview ? 9 : 8 }}">
                                <div class="mod-empty">
                                    <div class="mod-empty-title">{{ $reviewFilter === 'review' ? 'Tidak ada baris yang perlu review' : 'Tidak ada data' }}</div>
                                    <div class="mod-empty-sub">Baris baru muncul di sini setelah sync berikutnya.</div>
                                </div>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($reviews->hasPages())
                <div class="mod-pagination">{{ $reviews->links('pagination::tailwind') }}</div>
            @endif
        </div>
    @else
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,22rem),1fr));gap:1.25rem;align-items:start;">
            {{-- Google Sheets (Primary) --}}
            <div class="mod-card mod-card-accent-green" style="padding:1.5rem;">
                <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.35rem;">
                    <div style="width:2rem;height:2rem;border-radius:.5rem;background:rgba(52,211,153,0.12);display:flex;align-items:center;justify-content:center;color:#34d399;">
                        <svg xmlns="http://www.w3.org/2000/svg" style="width:1.2rem;height:1.2rem;" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                    </div>
                    <h3 style="font-size:1.05rem;font-weight:800;color:var(--cbm-text);">Google Sheets Sync</h3>
                </div>
                <p style="font-size:.8125rem;color:var(--cbm-text-muted);margin-bottom:1rem;line-height:1.5;">
                    Tempel link sheet DJA hari ini lalu sinkronkan. Setelah itu sistem melakukan auto-sync berkala memakai link yang sama.
                </p>

                {{-- Service Account Permission Instruction Card --}}
                @php $syncSaEmail = \App\Models\SyncSetting::canOverrideSheet() ? \App\Services\GoogleSheetsReader::getServiceAccountEmail() : null; @endphp
                @if($syncSaEmail)
                <div style="background:rgba(59,130,246,0.06);border:1px solid rgba(59,130,246,0.22);border-radius:.65rem;padding:.75rem .85rem;margin-bottom:1rem;" x-data="{ copied: false }">
                    <div style="font-size:.78rem;font-weight:700;color:var(--cbm-blue);margin-bottom:.25rem;display:flex;align-items:center;gap:.35rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" style="width:1rem;height:1rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        Izin Akses Google Sheet (Penting):
                    </div>
                    <div style="font-size:.75rem;color:var(--cbm-text-muted);line-height:1.45;">
                        Agar sistem dapat membaca sheet, bagikan (Share) Google Sheet Anda ke email service account di bawah ini sebagai <strong>Viewer / Pelihat</strong>:
                    </div>
                    <div style="display:flex;align-items:center;gap:.4rem;margin-top:.45rem;background:var(--cbm-input-bg);border:1px solid var(--cbm-input-border);border-radius:6px;padding:.3rem .55rem;">
                        <span style="font-size:.74rem;color:var(--cbm-text);word-break:break-all;font-family:monospace;flex:1;">{{ $syncSaEmail }}</span>
                        <button type="button" @click="navigator.clipboard.writeText(@js($syncSaEmail)); copied = true; setTimeout(() => copied = false, 2000)" style="background:var(--cbm-nav-hover);border:1px solid var(--cbm-card-border);color:var(--cbm-blue);border-radius:4px;padding:.2rem .45rem;font-size:.7rem;font-weight:700;cursor:pointer;white-space:nowrap;">
                            <span x-text="copied ? 'Tersalin!' : 'Salin Email'"></span>
                        </button>
                    </div>
                </div>
                @endif

                <form wire:submit="syncNow" style="display:flex;flex-direction:column;gap:.625rem;">
                    <label style="font-size:.75rem;font-weight:700;color:var(--cbm-text-muted);">Link Google Sheet DJA:</label>
                    <input type="text" wire:model="sheetUrl" placeholder="https://docs.google.com/spreadsheets/d/..." class="mod-search-input mod-input-plain" style="width:100%;text-align:left;" aria-label="Link Google Sheet">
                    @error('sheetUrl') <span class="mod-field-error">{{ $message }}</span> @enderror
                    <button type="submit" class="mod-btn-primary" style="width:100%;justify-content:center;padding:.6rem 1rem;" wire:loading.attr="disabled" wire:target="syncNow">
                        <span wire:loading.remove wire:target="syncNow">Mulai Sinkronisasi</span>
                        <span wire:loading wire:target="syncNow"><span class="cbm-spinner"></span> Menyinkronkan...</span>
                    </button>
                    @if($canReview)
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;">
                            <button type="button" wire:click="openQuickFilterModal('wo')" class="mod-btn-outline" style="width:100%;justify-content:center;padding:.5rem .75rem;border-color:rgba(53,91,245,.45);color:var(--cbm-blue,#3A4EFB);">
                                Filter WO ({{ $newSortirCounts['wo'] ?? 0 }})
                            </button>
                            <button type="button" wire:click="openQuickFilterModal('dmi')" class="mod-btn-outline" style="width:100%;justify-content:center;padding:.5rem .75rem;border-color:rgba(245,158,11,.45);color:#33A4FA;">
                                Filter DMI ({{ $newSortirCounts['dmi'] ?? 0 }})
                            </button>
                        </div>
                    @endif
                </form>

                @include('livewire.modules.partials.sync-status', [
                    'syncSetting' => $syncSetting,
                    'hint' => 'Sheet DJA berganti tiap hari: tempel link sheet hari ini lalu klik sinkronisasi. Setelah itu sistem auto-sync tiap 15 menit.',
                ])
            </div>

            {{-- Import All Sheets Excel --}}
            <div class="mod-card mod-card-accent-blue" style="padding:1.5rem;">
                <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.35rem;">
                    <div style="width:2rem;height:2rem;border-radius:.5rem;background:rgba(59,130,246,0.12);display:flex;align-items:center;justify-content:center;color:#60a5fa;">
                        <svg xmlns="http://www.w3.org/2000/svg" style="width:1.2rem;height:1.2rem;" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                    </div>
                    <h3 style="font-size:1.05rem;font-weight:800;color:var(--cbm-text);">Import All Sheets Excel DJA</h3>
                </div>
                <p style="font-size:.8125rem;color:var(--cbm-text-muted);margin-bottom:1rem;line-height:1.5;">
                    Baca semua sheet DJA seperti <code>List AC</code>, <code>DJA</code>, <code>DJA DMI</code>, dan <code>DJA NSRD</code> secara langsung tanpa sync Google Sheets (bisa pilih <strong>banyak file sekaligus</strong>), lalu mencocokkan nomor dokumen dengan Daily Report untuk memisahkan Planned dan Unplanned.
                </p>

                <div
                    wire:key="dja-multi-upload-panel"
                    wire:ignore
                    data-upload-url="{{ route('uploads.chunk') }}"
                    data-csrf="{{ csrf_token() }}"
                    x-data="{
                        uploadUrl: ($el && $el.dataset && $el.dataset.uploadUrl) ? $el.dataset.uploadUrl : '/uploads/chunk',
                        csrfToken: ($el && $el.dataset && $el.dataset.csrf) ? $el.dataset.csrf : '',
                        queue: [],
                        running: false,
                        currentPosition: 0,
                        runTotal: 0,
                        uploadError: '',
                        rawStore() {
                            if (!window.__cbmDjaRawFiles) {
                                window.__cbmDjaRawFiles = {};
                            }
                            return window.__cbmDjaRawFiles;
                        },
                        formatSize(bytes) {
                            if (!bytes || bytes < 1024) {
                                return (bytes || 0) + ' B';
                            }
                            if (bytes < 1024 * 1024) {
                                return Math.round(bytes / 1024) + ' KB';
                            }
                            return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
                        },
                        handleFilesChange(event) {
                            if (this.running) {
                                return;
                            }
                            var input = event && event.target ? event.target : null;
                            var files = input && input.files ? Array.from(input.files) : [];
                            this.uploadError = '';

                            if (files.length === 0) {
                                return;
                            }

                            var maxBytes = 55 * 1024 * 1024;
                            var rejected = [];
                            var store = this.rawStore();

                            for (var i = 0; i < files.length; i++) {
                                var file = files[i];
                                var ext = (file.name.split('.').pop() || '').toLowerCase();
                                if (['xlsx', 'xls', 'xlsm', 'csv'].indexOf(ext) === -1) {
                                    rejected.push(file.name + ' (format bukan xlsx/xls/xlsm/csv)');
                                    continue;
                                }
                                if (file.size > maxBytes) {
                                    rejected.push(file.name + ' (melebihi batas 55 MB)');
                                    continue;
                                }

                                var duplicate = this.queue.some(function (q) {
                                    return q.name === file.name && q.size === file.size && q.lastModified === file.lastModified;
                                });
                                if (duplicate) {
                                    continue;
                                }

                                var id = 'dja-q-' + Date.now() + '-' + i + '-' + Math.random().toString(36).slice(2, 7);
                                store[id] = file;
                                this.queue.push({
                                    id: id,
                                    name: file.name,
                                    size: file.size,
                                    lastModified: file.lastModified,
                                    sizeLabel: this.formatSize(file.size),
                                    status: 'pending',
                                    progress: 0,
                                    detail: 'Siap diunggah & diimport',
                                });
                            }

                            if (rejected.length > 0) {
                                this.uploadError = 'Sebagian file dilewati: ' + rejected.join(', ');
                            }
                            if (input) {
                                input.value = '';
                            }
                        },
                        removeFile(id) {
                            if (this.running) {
                                return;
                            }
                            delete this.rawStore()[id];
                            this.queue = this.queue.filter(function (item) {
                                return item.id !== id;
                            });
                        },
                        clearQueue() {
                            if (this.running) {
                                return;
                            }
                            var store = this.rawStore();
                            this.queue.forEach(function (item) {
                                delete store[item.id];
                            });
                            this.queue = [];
                            this.uploadError = '';
                        },
                        hasRunnable() {
                            return this.queue.some(function (item) {
                                return item.status === 'pending' || item.status === 'error';
                            });
                        },
                        async uploadFileChunks(rawFile, onProgress) {
                            var uploadUrl = this.uploadUrl || (this.$root && this.$root.dataset && this.$root.dataset.uploadUrl) || '/uploads/chunk';
                            var csrfMeta = document.querySelector('meta[name=\'csrf-token\']');
                            var csrf = (csrfMeta && csrfMeta.getAttribute('content'))
                                ? csrfMeta.getAttribute('content')
                                : (this.csrfToken || (this.$root && this.$root.dataset && this.$root.dataset.csrf) || '');

                            var chunkSize = 750 * 1024;
                            var totalChunks = Math.max(1, Math.ceil(rawFile.size / chunkSize));
                            var uploadId = (window.crypto && typeof window.crypto.randomUUID === 'function')
                                ? window.crypto.randomUUID()
                                : ('chk-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12));

                            var finalResult = null;
                            for (var idx = 0; idx < totalChunks; idx++) {
                                var start = idx * chunkSize;
                                var end = Math.min(rawFile.size, start + chunkSize);
                                var blob = rawFile.slice(start, end);

                                var formData = new FormData();
                                formData.append('upload_id', uploadId);
                                formData.append('chunk_index', String(idx));
                                formData.append('total_chunks', String(totalChunks));
                                formData.append('filename', rawFile.name);
                                formData.append('chunk', blob, rawFile.name);

                                var response = await fetch(uploadUrl, {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': csrf,
                                        'Accept': 'application/json',
                                    },
                                    credentials: 'same-origin',
                                    body: formData,
                                });

                                var payload = null;
                                try {
                                    payload = await response.json();
                                } catch (parseErr) {
                                    payload = null;
                                }

                                if (!response.ok) {
                                    var msg = (payload && payload.message)
                                        ? payload.message
                                        : ('Gagal mengunggah potongan file ke server HTTP ' + response.status);
                                    throw new Error(msg);
                                }

                                if (typeof onProgress === 'function') {
                                    onProgress(Math.round(((idx + 1) / totalChunks) * 100));
                                }
                                finalResult = payload;
                            }

                            if (!finalResult || !finalResult.done || !finalResult.token) {
                                throw new Error('Server belum menyelesaikan penggabungan file unggahan.');
                            }

                            return {
                                token: finalResult.token,
                                filename: finalResult.filename || rawFile.name,
                            };
                        },
                        async submitQueue(wire) {
                            if (this.running) {
                                return;
                            }

                            var targets = this.queue.filter(function (item) {
                                return item.status === 'pending' || item.status === 'error';
                            });
                            if (targets.length === 0) {
                                return;
                            }

                            this.running = true;
                            this.uploadError = '';
                            this.runTotal = targets.length;
                            this.currentPosition = 0;

                            var store = this.rawStore();
                            var successFiles = 0;
                            var failedFiles = 0;
                            var totalSheets = 0;
                            var totalStored = 0;
                            var totalCreated = 0;
                            var totalUpdated = 0;
                            var totalMatched = 0;
                            var totalReview = 0;
                            var totalRejected = 0;
                            var totalUnplanned = 0;
                            var totalRonStations = 0;

                            try {
                                for (var i = 0; i < targets.length; i++) {
                                    var item = targets[i];
                                    var rawFile = store[item.id];
                                    this.currentPosition = i + 1;
                                    item.status = 'uploading';
                                    item.progress = 0;
                                    item.detail = 'Mengunggah ke server...';

                                    try {
                                        if (!rawFile) {
                                            throw new Error('File lokal tidak ditemukan. Silakan pilih ulang.');
                                        }
                                        var uploaded = await this.uploadFileChunks(rawFile, function (pct) {
                                            item.progress = pct;
                                        });

                                        item.status = 'importing';
                                        item.progress = 100;
                                        item.detail = 'Memproses semua sheet...';

                                        var res = await wire.importSingleChunk(uploaded.token, uploaded.filename);
                                        if (res && res.ok) {
                                            item.status = 'done';
                                            item.detail = res.message || 'Berhasil diimport';
                                            delete store[item.id];
                                            successFiles++;
                                            totalSheets += Number(res.sheets || 0);
                                            totalStored += Number(res.stored || 0);
                                            totalCreated += Number(res.created || 0);
                                            totalUpdated += Number(res.updated || 0);
                                            totalMatched += Number(res.matched_total || 0);
                                            totalReview += Number(res.review || 0);
                                            totalRejected += Number(res.rejected || 0);
                                            totalUnplanned += Number(res.unplanned_created || 0) + Number(res.unplanned_updated || 0);
                                            totalRonStations += Number(res.ron_stations || 0);
                                        } else {
                                            item.status = 'error';
                                            item.detail = (res && res.message) ? res.message : 'Gagal mengimport workbook.';
                                            failedFiles++;
                                        }
                                    } catch (err) {
                                        item.status = 'error';
                                        item.detail = (err && err.message) ? err.message : 'Gagal mengunggah atau memproses file.';
                                        failedFiles++;
                                    }
                                }

                                await wire.finishBatchImport(
                                    targets.length,
                                    successFiles,
                                    failedFiles,
                                    totalSheets,
                                    totalStored,
                                    totalCreated,
                                    totalUpdated,
                                    totalMatched,
                                    totalReview,
                                    totalRejected,
                                    totalRonStations,
                                    totalUnplanned
                                );

                                if (failedFiles === 0) {
                                    this.queue.forEach(function (q) {
                                        delete store[q.id];
                                    });
                                    this.queue = [];
                                }
                            } finally {
                                this.running = false;
                                this.currentPosition = 0;
                                this.runTotal = 0;
                            }
                        }
                    }"
                >
                    <form x-on:submit.prevent="submitQueue($wire)">
                        <div class="cbm-upload-zone" style="padding:1.5rem 1rem;">
                            <input type="file" multiple x-on:change="handleFilesChange($event)" accept=".xlsx,.xls,.xlsm,.csv" x-bind:disabled="running" style="z-index:2;">
                            <div class="cbm-upload-icon" style="width:2.5rem;height:2.5rem;margin-bottom:.5rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:1.25rem;height:1.25rem;"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                            </div>
                            <div class="cbm-upload-title" style="font-size:.85rem;" x-text="queue.length > 0 ? (queue.length + ' workbook DJA dipilih (klik untuk tambah lagi)') : 'Klik untuk pilih satu atau banyak workbook Excel DJA'">Klik untuk pilih satu atau banyak workbook Excel DJA</div>
                            <div class="cbm-upload-sub" style="font-size:.75rem;">atau drag &amp; drop banyak file sekaligus &middot; maks. 55 MB per file</div>
                            <div class="cbm-upload-badge" style="margin-top:.4rem;"><span>.xlsx</span><span>.xlsm</span><span>.xls</span><span>.csv</span></div>
                        </div>

                        <div x-show="queue.length > 0" style="margin-top:.75rem;border:1px solid var(--cbm-card-border, rgba(255,255,255,.1));border-radius:.75rem;padding:.7rem .85rem;background:var(--cbm-bg-subtle, rgba(255,255,255,.02));">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin-bottom:.5rem;">
                                <span style="font-size:.76rem;font-weight:800;color:var(--cbm-text);">
                                    Antrean Import (<span x-text="queue.length"></span> file)
                                </span>
                                <button type="button" x-show="!running" x-on:click="clearQueue()" class="mod-action-btn" style="font-size:.7rem;padding:.18rem .5rem;">
                                    Kosongkan
                                </button>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:.4rem;max-height:14rem;overflow-y:auto;">
                                <template x-for="item in queue" :key="item.id">
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:.6rem;padding:.45rem .6rem;border-radius:.55rem;background:var(--cbm-card-bg);border:1px solid var(--cbm-card-border, rgba(255,255,255,.08));font-size:.76rem;">
                                        <div style="min-width:0;flex:1;">
                                            <div style="font-weight:700;color:var(--cbm-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" x-text="item.name"></div>
                                            <div style="font-size:.7rem;color:var(--cbm-text-muted);margin-top:.1rem;">
                                                <span x-text="item.sizeLabel"></span> &bull; <span x-text="item.detail"></span>
                                            </div>
                                        </div>
                                        <div style="display:flex;align-items:center;gap:.4rem;flex-shrink:0;">
                                            <span x-show="item.status === 'pending'" class="mod-badge-progress" style="font-size:.66rem;">Siap</span>
                                            <span x-show="item.status === 'uploading'" class="mod-badge-progress" style="font-size:.66rem;background:rgba(59,130,246,.12);color:#60a5fa;" x-text="'Upload ' + item.progress + '%'"></span>
                                            <span x-show="item.status === 'importing'" class="mod-badge-progress" style="font-size:.66rem;">Memproses...</span>
                                            <span x-show="item.status === 'done'" class="mod-badge-closed" style="font-size:.66rem;">Selesai</span>
                                            <span x-show="item.status === 'error'" class="mod-badge-open" style="font-size:.66rem;">Gagal</span>
                                            <button type="button" x-show="!running" x-on:click="removeFile(item.id)" title="Hapus dari antrean" style="background:none;border:none;color:var(--cbm-text-muted);cursor:pointer;font-size:.95rem;line-height:1;padding:0 .2rem;">&times;</button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div x-show="uploadError" x-text="uploadError" style="color:#252943;font-size:.78rem;font-weight:700;margin-top:.45rem;"></div>

                        <div style="margin-top:.85rem;">
                            <button type="submit" class="mod-btn-primary" style="width:100%;justify-content:center;padding:.6rem 1rem;" x-bind:disabled="running || !hasRunnable()">
                                <span x-show="!running" x-text="queue.length > 1 ? ('Import ' + queue.length + ' File Excel') : 'Import All Sheets Excel'">Import All Sheets Excel</span>
                                <span x-show="running"><span class="cbm-spinner"></span> Memproses file <span x-text="currentPosition + '/' + runTotal"></span>...</span>
                            </button>
                        </div>
                    </form>
                </div>

                @error('file') <span class="mod-field-error">{{ $message }}</span> @enderror
                <div style="margin-top:.55rem;display:grid;gap:.5rem;">
                    @if($canReview)
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;">
                            <button type="button" wire:click="openQuickFilterModal('wo')" class="mod-btn-outline" style="width:100%;justify-content:center;padding:.5rem .75rem;border-color:rgba(53,91,245,.45);color:var(--cbm-blue,#3A4EFB);">
                                Quick Filter WO ({{ $newSortirCounts['wo'] ?? 0 }} antrian · {{ $importedDjaCounts['wo'] ?? 0 }} DJA)
                            </button>
                            <button type="button" wire:click="openQuickFilterModal('dmi')" class="mod-btn-outline" style="width:100%;justify-content:center;padding:.5rem .75rem;border-color:rgba(245,158,11,.45);color:#33A4FA;">
                                Quick Filter DMI ({{ $newSortirCounts['dmi'] ?? 0 }} antrian · {{ $importedDjaCounts['dmi'] ?? 0 }} DJA)
                            </button>
                        </div>
                    @endif
                    <button type="button" wire:click="matchDailyReport" class="mod-btn-outline" style="width:100%;justify-content:center;padding:.55rem 1rem;" wire:loading.attr="disabled" wire:target="matchDailyReport">
                        <span wire:loading.remove wire:target="matchDailyReport">Match Daily Report</span>
                        <span wire:loading wire:target="matchDailyReport"><span class="cbm-spinner"></span> Mencocokkan...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ==================== QUICK FILTER MODAL (WO & DMI DESCRIPTIONS) ==================== --}}
    @if($isQuickFilterOpen && $canReview && is_array($quickFilterData))
        @php
            $qfSaved = $quickFilterData['saved_filters'];
            $qfQueue = $quickFilterData['queue_groups'];
            $qfTotalRows = (int) ($quickFilterData['total_queue_rows'] ?? 0);
            $qfTotalPlanned = (int) ($quickFilterData['total_planned_queue_rows'] ?? 0);
            $qfTotalUnplanned = (int) ($quickFilterData['total_unplanned_queue_rows'] ?? 0);
            $qfTotalImported = (int) ($quickFilterData['total_imported_rows'] ?? 0);
            $qfTotalProtected = (int) ($quickFilterData['total_protected_rows'] ?? 0);
        @endphp
        <div class="cbm-modal-overlay" x-on:keydown.escape.window="$wire.closeQuickFilterModal()" wire:click.self="closeQuickFilterModal" style="display:flex;">
            <div class="cbm-modal-panel" style="max-width:58rem;width:96%;" @click.stop role="dialog" aria-modal="true" aria-labelledby="qf-modal-title">
                <div class="cbm-modal-header">
                    <div>
                        <h3 id="qf-modal-title" class="cbm-modal-title" style="margin:0;">Quick Filter Pekerjaan CBM (WO Task Card &amp; DMI)</h3>
                        <div class="cbm-modal-subtitle">
                            Menyaring <strong>antrian baru (Planned &amp; Unplanned)</strong> sekaligus <strong>data DJA {{ strtoupper($quickFilterKind) }} yang sudah terimport</strong>. Centang yang dibutuhkan sebagai CBM — item Unplanned yang dicentang langsung masuk sebagai Unplanned CBM (tanpa membuat Planned DJA); item yang tidak dicentang otomatis terbuang (data yang sudah disubmit ke Daily Report tetap dilindungi).
                        </div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeQuickFilterModal" aria-label="Tutup">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="cbm-modal-body" style="display:grid;gap:.9rem;max-height:72vh;overflow-y:auto;">
                    {{-- Kind Switcher --}}
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:.65rem;flex-wrap:wrap;">
                        <div class="cbm-seg">
                            <button type="button" wire:click="setQuickFilterKind('wo')" class="cbm-seg-btn {{ $quickFilterKind === 'wo' ? 'active' : '' }}">
                                WO (Kolom Task Card)
                                <span class="cbm-tab-count">{{ $newSortirCounts['wo'] ?? 0 }} antrian · {{ $importedDjaCounts['wo'] ?? 0 }} DJA</span>
                            </button>
                            <button type="button" wire:click="setQuickFilterKind('dmi')" class="cbm-seg-btn {{ $quickFilterKind === 'dmi' ? 'active' : '' }}">
                                DMI (DMI Description)
                                <span class="cbm-tab-count">{{ $newSortirCounts['dmi'] ?? 0 }} antrian · {{ $importedDjaCounts['dmi'] ?? 0 }} DJA</span>
                            </button>
                        </div>
                        <div style="display:flex;gap:.45rem;flex-wrap:wrap;">
                            <button type="button" wire:click="selectAllQuickFilterQueue" class="mod-btn-outline" style="padding:.35rem .7rem;font-size:.75rem;">
                                Centang Semua
                            </button>
                            <button type="button" wire:click="clearQuickFilterSelection" class="mod-btn-outline" style="padding:.35rem .7rem;font-size:.75rem;">
                                Kosongkan Pilihan
                            </button>
                        </div>
                    </div>

                    {{-- Search from Sheet --}}
                    <div>
                        <input
                            type="search"
                            wire:model.live.debounce.200ms="quickFilterSearch"
                            class="mod-search-input mod-input-plain"
                            style="width:100%;padding-left:.75rem;"
                            placeholder="{{ $quickFilterKind === 'wo' ? 'Cari Task Card, deskripsi, task ID, atau registrasi...' : 'Cari DMI description, DMI NO, atau registrasi...' }}"
                        >
                    </div>

                    {{-- Section 1: Antrian & Data Terimport dari Sync / Import --}}
                    <div style="border:1px solid var(--cbm-card-border);border-radius:.75rem;overflow:hidden;">
                        <div style="display:flex;align-items:center;justify-content:space-between;padding:.65rem .9rem;background:var(--cbm-bg-subtle);border-bottom:1px solid var(--cbm-divider);flex-wrap:wrap;gap:.4rem;">
                            <strong style="font-size:.82rem;">
                                @if($qfTotalUnplanned > 0)
                                    Daftar {{ strtoupper($quickFilterKind) }} ({{ $qfTotalPlanned }} antrian Planned · {{ $qfTotalUnplanned }} antrian Unplanned + {{ $qfTotalImported }} DJA terimport{{ $qfTotalProtected > 0 ? ' + '.$qfTotalProtected.' terkunci DR' : '' }} / {{ count($qfQueue) }} {{ $quickFilterKind === 'wo' ? 'Task Card' : 'deskripsi' }} unik)
                                @else
                                    Daftar {{ strtoupper($quickFilterKind) }} ({{ $qfTotalRows }} antrian + {{ $qfTotalImported }} DJA terimport{{ $qfTotalProtected > 0 ? ' + '.$qfTotalProtected.' terkunci DR' : '' }} / {{ count($qfQueue) }} {{ $quickFilterKind === 'wo' ? 'Task Card' : 'deskripsi' }} unik)
                                @endif
                            </strong>
                            <span style="font-size:.73rem;color:var(--cbm-text-muted);">
                                Yang tidak dicentang otomatis terbuang dari antrian &amp; DJA/WO/DMI saat Terapkan Filter
                            </span>
                        </div>

                        @if(empty($qfQueue))
                            <div style="padding:1.25rem;text-align:center;color:var(--cbm-text-muted);font-size:.82rem;">
                                Tidak ada item antrian maupun data DJA {{ strtoupper($quickFilterKind) }} terimport untuk disortir.
                            </div>
                        @else
                            <div style="max-height:17rem;overflow-y:auto;divide-y:1px solid var(--cbm-divider);">
                                @foreach($qfQueue as $gIdx => $group)
                                    <label
                                        wire:key="qf-q-{{ $quickFilterKind }}-{{ md5($group['normalized_key']) }}"
                                        style="display:flex;align-items:flex-start;gap:.75rem;padding:.65rem .9rem;cursor:pointer;border-bottom:1px solid var(--cbm-divider);"
                                    >
                                        <input
                                            type="checkbox"
                                            wire:model.live="quickFilterCheckedKeys"
                                            value="{{ $group['normalized_key'] }}"
                                            style="width:1.1rem;height:1.1rem;margin-top:.15rem;accent-color:#3A4EFB;flex-shrink:0;cursor:pointer;"
                                        >
                                        <div style="flex:1;min-width:0;">
                                            <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                                                @if(!empty($group['is_task_card']))
                                                    <span style="font-weight:800;font-size:.84rem;font-family:monospace;color:#38bdf8;background:rgba(56,189,248,.12);border:1px solid rgba(56,189,248,.3);border-radius:.35rem;padding:.08rem .45rem;word-break:break-word;">
                                                        {{ $group['primary_description'] }}
                                                    </span>
                                                @else
                                                    <span style="font-weight:700;font-size:.84rem;color:var(--cbm-text);word-break:break-word;">
                                                        {{ $group['primary_description'] }}
                                                    </span>
                                                @endif
                                                @if(($group['planned_queue_count'] ?? 0) > 0)
                                                    <span class="mod-badge-progress" style="font-size:.66rem;">
                                                        {{ $group['planned_queue_count'] }} antrian Planned
                                                    </span>
                                                @endif
                                                @if(($group['unplanned_queue_count'] ?? 0) > 0)
                                                    <span class="mod-badge-progress" style="font-size:.66rem;background:rgba(245,158,11,.15);color:#33A4FA;">
                                                        {{ $group['unplanned_queue_count'] }} antrian Unplanned
                                                    </span>
                                                @endif
                                                @if(($group['imported_count'] ?? 0) > 0)
                                                    <span class="mod-badge-progress" style="font-size:.66rem;background:rgba(59,130,246,.14);color:#60a5fa;">
                                                        {{ $group['imported_count'] }} di DJA
                                                    </span>
                                                @endif
                                                @if(($group['protected_count'] ?? 0) > 0)
                                                    <span class="mod-badge-closed" style="font-size:.65rem;">
                                                        {{ $group['protected_count'] }} terkunci DR
                                                    </span>
                                                @endif
                                                @if($group['is_saved'])
                                                    <span class="mod-badge-closed" style="font-size:.65rem;">Filter Aktif</span>
                                                @endif
                                            </div>
                                            @if(!empty($group['secondary_descriptions']))
                                                <div style="font-size:.74rem;color:var(--cbm-text-muted);margin-top:.18rem;">
                                                    Deskripsi: {{ implode(' | ', $group['secondary_descriptions']) }}
                                                </div>
                                            @endif
                                            @if(!empty($group['sample_tasks']))
                                                <div style="font-size:.7rem;color:var(--cbm-text-muted);font-family:monospace;margin-top:.15rem;">
                                                    {{ implode(' • ', $group['sample_tasks']) }}
                                                </div>
                                            @endif
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Section 2: Daftar Filter CBM Tersimpan (Auto-Sah di Sync/Import berikutnya) --}}
                    <div style="border:1px solid var(--cbm-card-border);border-radius:.75rem;overflow:hidden;">
                        <div style="display:flex;align-items:center;justify-content:space-between;padding:.65rem .9rem;background:var(--cbm-bg-subtle);border-bottom:1px solid var(--cbm-divider);flex-wrap:wrap;gap:.4rem;">
                            <strong style="font-size:.82rem;">
                                Filter {{ strtoupper($quickFilterKind) }} Tersimpan ({{ $qfSaved->count() }} {{ $quickFilterKind === 'wo' ? 'Task Card' : 'deskripsi' }} aktif)
                            </strong>
                            <span style="font-size:.73rem;color:var(--cbm-text-muted);">
                                Otomatis sah masuk DJA tanpa masuk antrian pada sync/import berikutnya
                            </span>
                        </div>

                        @if($qfSaved->isEmpty())
                            <div style="padding:1rem;text-align:center;color:var(--cbm-text-muted);font-size:.8rem;">
                                Belum ada filter {{ strtoupper($quickFilterKind) }} tersimpan. Centang dari daftar antrian sheet di atas lalu klik Terapkan Filter.
                            </div>
                        @else
                            <div style="max-height:13rem;overflow-y:auto;">
                                @foreach($qfSaved as $savedItem)
                                    <div
                                        wire:key="qf-s-{{ $savedItem->id }}"
                                        style="display:flex;align-items:center;justify-content:space-between;gap:.65rem;padding:.5rem .9rem;border-bottom:1px solid var(--cbm-divider);"
                                    >
                                        <label style="display:flex;align-items:center;gap:.65rem;flex:1;min-width:0;cursor:pointer;">
                                            <input
                                                type="checkbox"
                                                wire:model.live="quickFilterCheckedKeys"
                                                value="{{ $savedItem->normalized_key }}"
                                                style="width:1rem;height:1rem;accent-color:#3A4EFB;flex-shrink:0;cursor:pointer;"
                                            >
                                            <span style="font-size:.81rem;font-weight:600;color:var(--cbm-text);word-break:break-word;">
                                                {{ $savedItem->description }}
                                            </span>
                                        </label>
                                        <button
                                            type="button"
                                            wire:click="removeQuickFilterItem({{ $savedItem->id }})"
                                            class="mod-btn-outline"
                                            style="padding:.2rem .55rem;font-size:.72rem;color:#252943;border-color:rgba(239,68,68,.35);flex-shrink:0;"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="cbm-modal-footer" style="justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                    <div style="font-size:.76rem;color:var(--cbm-text-muted);">
                        <strong>{{ count($quickFilterCheckedKeys) }}</strong> {{ $quickFilterKind === 'wo' ? 'Task Card' : 'deskripsi' }} dipertahankan. Sisanya (antrian &amp; DJA belum submit) otomatis terbuang; log Daily Report tetap aman.
                    </div>
                    <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                        <button type="button" wire:click="closeQuickFilterModal" class="mod-btn-outline">Tutup</button>
                        <button
                            type="button"
                            wire:click="applyQuickFilter(false)"
                            wire:loading.attr="disabled"
                            class="mod-btn-primary"
                            style="background:#0d9488;border-color:#14b8a6;"
                        >
                            Terapkan Filter (Hapus Sisanya)
                        </button>
                        <button
                            type="button"
                            wire:click="applyQuickFilter(true)"
                            wire:loading.attr="disabled"
                            class="mod-btn-primary"
                        >
                            Terapkan &amp; Compare Daily Report
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
