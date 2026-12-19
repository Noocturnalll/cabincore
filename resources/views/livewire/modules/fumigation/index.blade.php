<div class="cbm-page-container">
    {{-- Header --}}
    <div class="mod-header" style="margin-bottom:1.25rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-lavender">
                CBM &middot; Aircraft Fumigation
            </span>
            <h1 class="mod-title" style="margin:0;">
                Aircraft Fumigation WO &amp; Monitoring
            </h1>
            <p class="mod-subtitle">
                Sinkronisasi khusus task card <strong>AIRCRAFT FUMIGATION</strong> (termasuk akhiran tipe pesawat seperti FOR A320 / FOR ATR) serta monitoring jadwal interval per maskapai (ID 1 bln, JT/IU/SL 3 bln, IW 6 bln).
            </p>
        </div>

        @if($canManage)
            <div style="display:flex; align-items:center; gap:.55rem; flex-wrap:wrap;">
                <button type="button" wire:click="syncFromWoLogs" wire:loading.attr="disabled" wire:target="syncFromWoLogs" class="mod-btn-outline">
                    <span wire:loading.remove wire:target="syncFromWoLogs">Sync DJA &amp; Unplanned WO</span>
                    <span wire:loading wire:target="syncFromWoLogs">Menyinkronkan...</span>
                </button>
                <button type="button" wire:click="openCreateModal" class="mod-btn-primary">
                    + Catat Pengerjaan Fumigasi
                </button>
            </div>
        @endif
    </div>

    @if (session()->has('message'))
        <div class="cbm-flash cbm-flash-success">
            {{ session('message') }}
        </div>
    @endif

    {{-- Top Tabs: Daftar WO Fumigasi vs Monitoring Interval --}}
    <div class="mod-card" style="margin-bottom:1.1rem; overflow:hidden;">
        <div class="cbm-tabs" style="overflow-x:auto; flex-wrap:nowrap;">
            <button type="button"
                wire:click="setTab('wo')"
                class="cbm-tab {{ $activeTab === 'wo' ? 'active' : '' }}"
                style="white-space:nowrap; flex-shrink:0;">
                Daftar WO Fumigasi
                <span style="opacity:.78; font-size:.74rem; margin-left:.25rem;">({{ number_format($summary['total']) }})</span>
            </button>
            <button type="button"
                wire:click="setTab('monitoring')"
                class="cbm-tab {{ $activeTab === 'monitoring' ? 'active' : '' }}"
                style="white-space:nowrap; flex-shrink:0;">
                Monitoring Interval
                @if(($monitoringSummary['overdue'] ?? 0) > 0)
                    <span style="display:inline-block; margin-left:.35rem; padding:.08rem .42rem; border-radius:999px; font-size:.68rem; font-weight:800; background:rgba(239,68,68,.18); color:#f87171;">
                        {{ number_format($monitoringSummary['overdue']) }} Overdue
                    </span>
                @elseif(($monitoringSummary['due_soon'] ?? 0) > 0)
                    <span style="display:inline-block; margin-left:.35rem; padding:.08rem .42rem; border-radius:999px; font-size:.68rem; font-weight:800; background:rgba(245,158,11,.18); color:#fbbf24;">
                        {{ number_format($monitoringSummary['due_soon']) }} Due
                    </span>
                @else
                    <span style="opacity:.78; font-size:.74rem; margin-left:.25rem;">({{ number_format($monitoringSummary['total'] ?? 0) }})</span>
                @endif
            </button>
        </div>
    </div>

    @if($activeTab === 'wo')
    {{-- Summary KPIs --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:.75rem; margin-bottom:1rem;">
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase;">Total WO</div>
            <div style="font-size:1.45rem; font-weight:900; margin-top:.1rem;">{{ $summary['total'] }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#60a5fa;">DJA WO</div>
            <div style="font-size:1.45rem; font-weight:900; color:#60a5fa; margin-top:.1rem;">{{ $summary['dja_wo'] }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#a78bfa;">Unplanned WO</div>
            <div style="font-size:1.45rem; font-weight:900; color:#a78bfa; margin-top:.1rem;">{{ $summary['unplanned_wo'] }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#f59e0b;">Open / Progress</div>
            <div style="font-size:1.45rem; font-weight:900; color:#f59e0b; margin-top:.1rem;">{{ $summary['open'] }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#10b981;">Closed</div>
            <div style="font-size:1.45rem; font-weight:900; color:#10b981; margin-top:.1rem;">{{ $summary['closed'] }}</div>
        </div>
    </div>

    {{-- Filters & Search --}}
    <div class="mod-card" style="padding:.85rem 1.15rem; margin-bottom:1.25rem;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.75rem;">
            <div style="display:flex; align-items:center; gap:.65rem; flex-wrap:wrap; flex:1 1 auto;">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari WO, Reg Pesawat, Deskripsi, Teknisi, Chemical..." class="cbm-input-control" style="width:280px; max-width:100%; font-size:.82rem; padding:.38rem .75rem;">

                <select wire:model.live="stationFilter" class="cbm-input-control" style="width:145px; font-size:.82rem; padding:.38rem .65rem;" aria-label="Filter Station">
                    <option value="">Semua Station</option>
                    @foreach($stations as $st)
                        <option value="{{ $st->kode }}">{{ $st->kode }}</option>
                    @endforeach
                </select>

                <select wire:model.live="sourceFilter" class="cbm-input-control" style="width:155px; font-size:.82rem; padding:.38rem .65rem;" aria-label="Filter Sumber">
                    <option value="">Semua Sumber</option>
                    <option value="DJA WO">DJA WO</option>
                    <option value="Unplanned WO">Unplanned WO</option>
                    <option value="Manual Record">Manual Record</option>
                    <option value="Daily Report">Daily Report</option>
                </select>

                <select wire:model.live="statusFilter" class="cbm-input-control" style="width:145px; font-size:.82rem; padding:.38rem .65rem;" aria-label="Filter Status">
                    <option value="">Semua Status</option>
                    <option value="Open">Open</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Closed">Closed</option>
                </select>
            </div>
            <div style="font-size:.8rem; font-weight:700; color:var(--cbm-text-muted);">
                Menampilkan: {{ $records->total() }} Catatan
            </div>
        </div>
    </div>

    {{-- Records Table --}}
    <div class="mod-card" style="overflow:hidden;">
        <div class="mod-table-wrap">
            <table class="mod-table" style="width:100%; text-align:left;">
                <thead>
                    <tr>
                        <th style="width:45px;">No</th>
                        <th>No. WO</th>
                        <th>Reg Pesawat</th>
                        <th>Tanggal</th>
                        <th>Station</th>
                        <th>Deskripsi / Pekerjaan</th>
                        <th>Chemical / Obat</th>
                        <th>Dosis</th>
                        <th>Pelaksana / Teknisi</th>
                        <th>Status</th>
                        <th>Sumber</th>
                        @if($canManage)
                            <th style="text-align:right;">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $idx => $r)
                        @php
                            $stLower = strtolower(trim((string) ($r->status ?: 'open')));
                            $statusClass = match ($stLower) {
                                'closed' => 'mod-badge-closed',
                                'in progress', 'in_progress' => 'mod-badge-progress',
                                default => 'mod-badge-open',
                            };
                            $sourceStyle = match ($r->source) {
                                'DJA WO' => 'background:rgba(59,130,246,.14);color:#60a5fa;border:1px solid rgba(59,130,246,.3);',
                                'Unplanned WO' => 'background:rgba(139,92,246,.14);color:#a78bfa;border:1px solid rgba(139,92,246,.3);',
                                'Daily Report' => 'background:rgba(16,185,129,.14);color:#10b981;border:1px solid rgba(16,185,129,.3);',
                                default => 'background:rgba(148,163,184,.14);color:var(--cbm-text-muted);border:1px solid var(--cbm-card-border);',
                            };
                        @endphp
                        <tr wire:key="fumig-row-{{ $r->id }}">
                            <td>{{ $records->firstItem() + $idx }}</td>
                            <td style="font-weight:800; color:var(--cbm-text); white-space:nowrap;">{{ $r->wo_number }}</td>
                            <td>
                                <span style="font-weight:700; padding:.15rem .45rem; border-radius:4px; background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border); white-space:nowrap;">
                                    {{ $r->aircraft_registration }}
                                </span>
                            </td>
                            <td style="white-space:nowrap;">{{ $r->date?->format('d M Y') }}</td>
                            <td style="font-weight:700;">{{ $r->station }}</td>
                            <td style="max-width:280px; font-size:.78rem; line-height:1.35;">
                                {{ $r->description ?: '-' }}
                                @if($r->remarks)
                                    <div class="mod-subtitle" style="font-size:.7rem; margin-top:.15rem;">Note: {{ $r->remarks }}</div>
                                @endif
                            </td>
                            <td>{{ $r->chemical_used ?: '-' }}</td>
                            <td>{{ $r->dosage ?: '-' }}</td>
                            <td>{{ $r->performed_by ?: '-' }}</td>
                            <td>
                                <span class="{{ $statusClass }}">
                                    <span class="mod-badge-dot"></span> {{ $r->status ?: 'Open' }}
                                </span>
                            </td>
                            <td>
                                <span style="display:inline-block; padding:.15rem .48rem; border-radius:999px; font-size:.7rem; font-weight:700; white-space:nowrap; {{ $sourceStyle }}">
                                    {{ $r->source }}
                                </span>
                            </td>
                            @if($canManage)
                                <td style="text-align:right; white-space:nowrap;">
                                    <button type="button" wire:click="openEditModal({{ $r->id }})" class="mod-btn-outline" style="padding:.22rem .55rem; font-size:.74rem;">
                                        Edit
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 12 : 11 }}" style="text-align:center; padding:2.5rem 1rem; color:var(--cbm-text-muted);">
                                Belum ada catatan pengerjaan WO Fumigasi yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($records->hasPages())
            <div style="padding:1rem; border-top:1px solid var(--cbm-card-border);">
                {{ $records->links() }}
            </div>
        @endif
    </div>
    @else
    {{-- Monitoring Interval Tab --}}
    <div class="mod-card" style="padding:.85rem 1.1rem; margin-bottom:1rem;">
        <div style="display:flex; align-items:center; gap:.45rem; flex-wrap:wrap;">
            <span style="font-size:.72rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--cbm-text-muted); margin-right:.2rem;">
                Interval Maskapai:
            </span>
            <button type="button"
                wire:click="setAirlineFilter('')"
                class="mod-btn-outline"
                style="padding:.28rem .72rem; font-size:.74rem; border-radius:9999px; font-weight:700; {{ $airlineFilter === '' ? 'background:var(--cbm-blue,#355BF5); color:#fff; border-color:transparent;' : '' }}">
                Semua ({{ number_format(array_sum($airlineCounts)) }})
            </button>
            @foreach($airlineIntervals as $code => $info)
                <button type="button"
                    wire:click="setAirlineFilter('{{ $code }}')"
                    class="mod-btn-outline"
                    style="padding:.28rem .72rem; font-size:.74rem; border-radius:9999px; font-weight:700; {{ $airlineFilter === $code ? 'background:var(--cbm-blue,#355BF5); color:#fff; border-color:transparent;' : '' }}">
                    <strong>{{ $code }}</strong> &middot; {{ $info['name'] }}
                    <span style="opacity:.8;">({{ $info['months'] }} Bln)</span>
                    <span style="opacity:.7; margin-left:.2rem;">[{{ number_format($airlineCounts[$code] ?? 0) }}]</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Monitoring KPIs --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:.75rem; margin-bottom:1rem;">
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase;">Total Armada</div>
            <div style="font-size:1.45rem; font-weight:900; margin-top:.1rem;">{{ number_format($monitoringSummary['total']) }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#10b981;">Aman / Valid</div>
            <div style="font-size:1.45rem; font-weight:900; color:#10b981; margin-top:.1rem;">{{ number_format($monitoringSummary['compliant']) }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#f59e0b;">Mendekati Due</div>
            <div style="font-size:1.45rem; font-weight:900; color:#f59e0b; margin-top:.1rem;">{{ number_format($monitoringSummary['due_soon']) }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#ef4444;">Overdue</div>
            <div style="font-size:1.45rem; font-weight:900; color:#ef4444; margin-top:.1rem;">{{ number_format($monitoringSummary['overdue']) }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#94a3b8;">Belum Ada Data</div>
            <div style="font-size:1.45rem; font-weight:900; color:#94a3b8; margin-top:.1rem;">{{ number_format($monitoringSummary['no_record']) }}</div>
        </div>
    </div>

    {{-- Monitoring Filters --}}
    <div class="mod-card" style="padding:.85rem 1.15rem; margin-bottom:1.25rem;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.75rem;">
            <div style="display:flex; align-items:center; gap:.65rem; flex-wrap:wrap; flex:1 1 auto;">
                <input type="text" wire:model.live.debounce.300ms="monitoringSearch" placeholder="Cari Reg Pesawat, Tipe, Maskapai, No WO..." class="cbm-input-control" style="width:280px; max-width:100%; font-size:.82rem; padding:.38rem .75rem;">

                <select wire:model.live="monitoringStatusFilter" class="cbm-input-control" style="width:165px; font-size:.82rem; padding:.38rem .65rem;" aria-label="Filter Status Monitoring">
                    <option value="">Semua Status</option>
                    <option value="OVERDUE">Overdue</option>
                    <option value="DUE_SOON">Mendekati Due</option>
                    <option value="COMPLIANT">Aman / Valid</option>
                    <option value="NO_RECORD">Belum Ada Data</option>
                </select>

                <select wire:model.live="monitoringAcStatusFilter" class="cbm-input-control" style="width:140px; font-size:.82rem; padding:.38rem .65rem;" aria-label="Filter Status Pesawat">
                    <option value="Aktif">A/C Aktif</option>
                    <option value="">Semua A/C</option>
                    <option value="AOG">AOG Saja</option>
                </select>
            </div>
            <div style="font-size:.8rem; font-weight:700; color:var(--cbm-text-muted);">
                Menampilkan: {{ number_format($monitoringRows->total()) }} Pesawat
            </div>
        </div>
    </div>

    {{-- Monitoring Table --}}
    <div class="mod-card" style="overflow:hidden;">
        <div class="mod-table-wrap">
            <table class="mod-table" style="width:100%; text-align:left;">
                <thead>
                    <tr>
                        <th style="width:45px;">No</th>
                        <th>Reg Pesawat</th>
                        <th>Maskapai</th>
                        <th>Interval</th>
                        <th>Fumigasi Terakhir</th>
                        <th>Jatuh Tempo (Next Due)</th>
                        <th>Sisa / Lewat</th>
                        <th>Status</th>
                        @if($canManage)
                            <th style="text-align:right;">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($monitoringRows as $idx => $row)
                        @php
                            $mStatus = $row['monitoring_status'];
                            $mBadgeStyle = match ($mStatus) {
                                'OVERDUE' => 'background:rgba(239,68,68,.16);color:#f87171;border:1px solid rgba(239,68,68,.35);',
                                'DUE_SOON' => 'background:rgba(245,158,11,.16);color:#fbbf24;border:1px solid rgba(245,158,11,.35);',
                                'COMPLIANT' => 'background:rgba(16,185,129,.16);color:#34d399;border:1px solid rgba(16,185,129,.35);',
                                default => 'background:rgba(148,163,184,.14);color:var(--cbm-text-muted);border:1px solid var(--cbm-card-border);',
                            };
                            $mLabel = match ($mStatus) {
                                'OVERDUE' => 'OVERDUE',
                                'DUE_SOON' => 'MENDEKATI DUE',
                                'COMPLIANT' => 'AMAN',
                                default => 'BELUM ADA DATA',
                            };
                            $days = $row['days_remaining'];
                        @endphp
                        <tr wire:key="fumig-mon-{{ $row['aircraft_registration'] }}">
                            <td>{{ $monitoringRows->firstItem() + $idx }}</td>
                            <td style="white-space:nowrap;">
                                <span style="font-weight:800; padding:.15rem .45rem; border-radius:4px; background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border);">
                                    {{ $row['aircraft_registration'] }}
                                </span>
                                @if($row['ac_status'] === 'AOG')
                                    <span style="margin-left:.3rem; padding:.1rem .38rem; border-radius:4px; font-size:.65rem; font-weight:800; background:rgba(239,68,68,.18); color:#f87171;">AOG</span>
                                @endif
                                @if($row['aircraft_type'] !== '')
                                    <div class="mod-subtitle" style="font-size:.68rem; margin-top:.12rem;">{{ $row['aircraft_type'] }}</div>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">
                                <strong>{{ $row['airline_code'] }}</strong>
                                <div class="mod-subtitle" style="font-size:.7rem;">{{ $row['airline_name'] }}</div>
                            </td>
                            <td style="white-space:nowrap; font-weight:700;">{{ $row['interval_months'] }} Bulan</td>
                            <td style="white-space:nowrap;">
                                @if($row['last_date'])
                                    <div style="font-weight:700;">{{ \Carbon\Carbon::parse($row['last_date'])->format('d M Y') }}</div>
                                    <div class="mod-subtitle" style="font-size:.7rem;">
                                        WO {{ $row['last_wo_number'] }}{{ $row['last_station'] ? ' · '.$row['last_station'] : '' }}
                                    </div>
                                @else
                                    <span class="mod-subtitle" style="font-size:.76rem;">Belum tercatat</span>
                                @endif
                                @if($row['open_wo_number'])
                                    <div style="margin-top:.18rem;">
                                        <span style="display:inline-block; padding:.08rem .4rem; border-radius:999px; font-size:.66rem; font-weight:700; background:rgba(59,130,246,.14); color:#60a5fa; border:1px solid rgba(59,130,246,.3);">
                                            WO Open: {{ $row['open_wo_number'] }}
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td style="white-space:nowrap; font-weight:700;">
                                {{ $row['next_due_date'] ? \Carbon\Carbon::parse($row['next_due_date'])->format('d M Y') : '-' }}
                            </td>
                            <td style="white-space:nowrap; font-weight:800;">
                                @if($days === null)
                                    <span style="color:var(--cbm-text-muted);">-</span>
                                @elseif($days < 0)
                                    <span style="color:#f87171;">Lewat {{ abs($days) }} hari</span>
                                @elseif($days === 0)
                                    <span style="color:#fbbf24;">Hari ini</span>
                                @else
                                    <span style="color:{{ $mStatus === 'DUE_SOON' ? '#fbbf24' : '#34d399' }};">Sisa {{ $days }} hari</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">
                                <span style="display:inline-block; padding:.18rem .55rem; border-radius:999px; font-size:.7rem; font-weight:800; {{ $mBadgeStyle }}">
                                    {{ $mLabel }}
                                </span>
                            </td>
                            @if($canManage)
                                <td style="text-align:right; white-space:nowrap;">
                                    <button type="button" wire:click="openCreateModal('{{ $row['aircraft_registration'] }}')" class="mod-btn-primary" style="padding:.25rem .6rem; font-size:.73rem;">
                                        + Catat
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 9 : 8 }}" style="text-align:center; padding:2.5rem 1rem; color:var(--cbm-text-muted);">
                                Tidak ada pesawat yang cocok dengan filter monitoring.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($monitoringRows->hasPages())
            <div style="padding:1rem; border-top:1px solid var(--cbm-card-border);">
                {{ $monitoringRows->links() }}
            </div>
        @endif
    </div>
    @endif

    {{-- Create / Edit Modal --}}
    @if($showModal)
        <div class="cbm-modal-overlay" wire:keydown.escape="closeModal">
            <div class="cbm-modal-panel" style="max-width:560px;">
                <div class="cbm-modal-header">
                    <h3 class="cbm-modal-title" style="margin:0;">
                        {{ $editingId ? 'Edit Catatan WO Fumigasi' : 'Catat Pengerjaan WO Fumigasi' }}
                    </h3>
                    <button type="button" wire:click="closeModal" class="cbm-modal-close" aria-label="Tutup">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                    </button>
                </div>

                <form wire:submit.prevent="save">
                    <div class="cbm-modal-body">
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:.85rem; margin-bottom:.85rem;">
                            <div>
                                <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">No. Work Order (WO) *</label>
                                <input type="text" wire:model="wo_number" placeholder="Contoh: WO-FUM-2026-01" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                @error('wo_number') <span style="color:var(--cbm-status-danger-text, #ef4444); font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Reg Pesawat *</label>
                                <input type="text" wire:model="aircraft_registration" placeholder="Contoh: PK-LQF" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                @error('aircraft_registration') <span style="color:var(--cbm-status-danger-text, #ef4444); font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:.85rem; margin-bottom:.85rem;">
                            <div>
                                <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Tanggal Pengerjaan *</label>
                                <input type="date" wire:model="date" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                @error('date') <span style="color:var(--cbm-status-danger-text, #ef4444); font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Station *</label>
                                <select wire:model="station" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                    @foreach($stations as $st)
                                        <option value="{{ $st->kode }}">{{ $st->kode }}{{ $st->kota ? ' ('.$st->kota.')' : '' }}</option>
                                    @endforeach
                                </select>
                                @error('station') <span style="color:var(--cbm-status-danger-text, #ef4444); font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Status *</label>
                                <select wire:model="status" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                    <option value="Open">Open</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Closed">Closed</option>
                                </select>
                                @error('status') <span style="color:var(--cbm-status-danger-text, #ef4444); font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div style="margin-bottom:.85rem;">
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Deskripsi Pekerjaan</label>
                            <input type="text" wire:model="description" placeholder="Fumigasi Cockpit & Cabin Area" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                            @error('description') <span style="color:var(--cbm-status-danger-text, #ef4444); font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:.85rem; margin-bottom:.85rem;">
                            <div>
                                <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Chemical / Obat</label>
                                <input type="text" wire:model="chemical_used" list="fum-chemicals-list" placeholder="Permethrin 10%" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                <datalist id="fum-chemicals-list">
                                    @foreach($chemicals as $chem)
                                        <option value="{{ $chem }}"></option>
                                    @endforeach
                                </datalist>
                            </div>
                            <div>
                                <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Dosis / Jumlah</label>
                                <input type="text" wire:model="dosage" placeholder="2 Canister / 150ml" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                            </div>
                        </div>

                        <div style="margin-bottom:.85rem;">
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Teknisi / Pelaksana</label>
                            <input type="text" wire:model="performed_by" placeholder="Nama teknisi / tim fumigasi" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                        </div>

                        <div>
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Keterangan / Remarks</label>
                            <textarea wire:model="remarks" rows="2" placeholder="Catatan tambahan..." class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;"></textarea>
                        </div>
                    </div>

                    <div class="cbm-modal-footer">
                        <button type="button" wire:click="closeModal" class="mod-btn-outline">
                            Batal
                        </button>
                        <button type="submit" class="mod-btn-primary">
                            Simpan Data
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
