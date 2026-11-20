<div class="cbm-page-container">
    {{-- Header --}}
    <div class="mod-header" style="margin-bottom: 1.25rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-blue" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border-color: rgba(16, 185, 129, 0.3);">
                AIEC Production &bull; Daily Cleanliness
            </span>
            <h1 class="mod-title" style="margin-top: 0.25rem;">AC Healthy</h1>
            <p class="mod-subtitle">Kumpulan data dari laporan Daily Report AIEC yang berstatus Healthy (Clean &amp; Fresh).</p>
        </div>
        <div class="mod-actions">
            <span class="mod-badge-closed" style="background: rgba(16, 185, 129, 0.2); color: #34d399; padding: 0.5rem 1rem; font-size: 0.85rem; font-weight: 700; border-radius: 8px;">
                <span class="mod-badge-dot"></span>Total {{ number_format($stats['total_healthy_ac']) }} A/C Healthy Terdata
            </span>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="cbm-seg" role="tablist" style="margin-bottom: 1.25rem;">
        <button type="button" wire:click="setTab('fleet')" class="cbm-seg-btn {{ $activeTab === 'fleet' ? 'active' : '' }}">
            Status Armada Healthy (Per A/C Reg)
        </button>
        <button type="button" wire:click="setTab('log')" class="cbm-seg-btn {{ $activeTab === 'log' ? 'active' : '' }}">
            Log Laporan Daily AIEC (Semua Data)
        </button>
    </div>

    <x-flash />

    {{-- Stats Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
        <div class="cbm-card cbm-stat-card-green" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Total A/C Healthy</div>
            <div class="stat-value">{{ number_format($stats['total_healthy_ac']) }} <span style="font-size: 0.85rem; font-weight: 600; color: var(--cbm-text-muted);">A/C</span></div>
            <div class="stat-sub">Armada berstatus Healthy AIEC</div>
        </div>
        <div class="cbm-card cbm-stat-card-blue" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Healthy DCI / DCE</div>
            <div class="stat-value">{{ number_format($stats['dci_dce_healthy']) }} <span style="font-size: 0.85rem; font-weight: 600; color: var(--cbm-text-muted);">Task</span></div>
            <div class="stat-sub">Pembersihan Deep Cleaning tuntas</div>
        </div>
        <div class="cbm-card" style="padding: 1.15rem; border-radius: 0.75rem; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg);">
            <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text-muted);">Transit &amp; General Healthy</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: var(--cbm-blue, #60a5fa); margin-top: 0.25rem;">{{ number_format($stats['transit_general_healthy']) }}</div>
            <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.35rem;">Pembersihan Transit / General tuntas</div>
        </div>
        <div class="cbm-card" style="padding: 1.15rem; border-radius: 0.75rem; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg);">
            <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text-muted);">Active Stations</div>
            <div style="font-size: 1.05rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.35rem; display: flex; gap: 0.35rem; flex-wrap: wrap;">
                @foreach($stats['active_stations'] as $stn => $cnt)
                    <span style="background: var(--cbm-nav-hover); border: 1px solid var(--cbm-card-border); padding: 0.15rem 0.45rem; border-radius: 0.35rem; font-size: 0.75rem;">
                        {{ $stn }}: <strong style="color: var(--cbm-green, #10b981);">{{ number_format($cnt) }}</strong>
                    </span>
                @endforeach
            </div>
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.35rem;">Sebaran station laporan</div>
        </div>
    </div>

    {{-- Main Filter & Table Card --}}
    <div class="mod-card mod-card-accent-blue" style="border-radius: 0.75rem;">
        <div class="mod-toolbar" style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--cbm-card-border); display: flex; flex-wrap: wrap; gap: 0.75rem; justify-content: space-between; align-items: center;">
            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center;">
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari A/C reg, station, operator..." class="cbm-input-control" style="min-width: 220px; font-size: 0.8125rem;">
                
                <select wire:model.live="stationFilter" class="cbm-select-control" style="font-size: 0.8125rem;">
                    <option value="">Semua Station</option>
                    @foreach($stations as $stn)
                        <option value="{{ $stn }}">{{ $stn }}</option>
                    @endforeach
                </select>

                <select wire:model.live="operatorFilter" class="cbm-select-control" style="font-size: 0.8125rem;">
                    <option value="">Semua Operator</option>
                    @foreach($operators as $op)
                        <option value="{{ $op }}">{{ $op }}</option>
                    @endforeach
                </select>

                <select wire:model.live="cleaningTypeFilter" class="cbm-select-control" style="font-size: 0.8125rem;">
                    <option value="">Semua Jenis Cleaning</option>
                    <option value="DCI">DCI</option>
                    <option value="DCE">DCE</option>
                    <option value="Transit">Transit</option>
                    <option value="General">General</option>
                    <option value="GCI">GCI</option>
                    <option value="GCE">GCE</option>
                </select>

                <input type="date" wire:model.live="dateFilter" class="cbm-input-control" style="padding: 0.4rem 0.6rem; font-size: 0.8125rem;" title="Filter Tanggal">

                @if($search || $stationFilter || $operatorFilter || $cleaningTypeFilter || $dateFilter)
                    <button type="button" wire:click="resetFilters" class="mod-btn-outline" style="padding: 0.4rem 0.75rem; font-size: 0.78rem;">
                        Reset Filter
                    </button>
                @endif
            </div>
            <div style="font-size: 0.8rem; color: var(--cbm-text-muted);">
                {{ $records->total() }} data ditemukan
            </div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table capacity-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">NO</th>
                        <th>A/C REG</th>
                        <th>OPERATOR</th>
                        <th>STATION</th>
                        <th>JENIS CLEANING</th>
                        <th>TANGGAL &amp; SHIFT</th>
                        <th>STATUS AIEC</th>
                        <th>MANPOWER / HOUR</th>
                        <th>CATATAN / REMARKS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $index => $item)
                        @php
                            $typeBadge = match($item->type) {
                                'DCI', 'DCE' => 'mod-badge-success',
                                'Transit' => 'mod-badge-info',
                                'General' => 'mod-badge-lavender',
                                default => 'mod-badge-neutral',
                            };
                        @endphp
                        <tr wire:key="healthy-{{ $item->id }}">
                            <td>{{ $records->firstItem() + $index }}</td>
                            <td class="sta" style="font-weight: 700; color: var(--cbm-blue);">
                                {{ $item->aircraft_registration }}
                            </td>
                            <td style="font-weight: 600;">{{ $item->operator ?: '-' }}</td>
                            <td>
                                <span class="mod-badge-info">{{ $item->station ?: '-' }}</span>
                            </td>
                            <td>
                                <span class="{{ $typeBadge }}">{{ $item->type }}</span>
                            </td>
                            <td style="white-space: nowrap;">
                                <div><strong>{{ \Carbon\Carbon::parse($item->date)->format('d M Y') }}</strong></div>
                                <div style="font-size: 0.72rem; color: var(--cbm-text-muted);">Shift: {{ $item->shift ?: '-' }}</div>
                            </td>
                            <td>
                                <span class="mod-badge-closed">
                                    <span class="mod-badge-dot"></span> Healthy
                                </span>
                            </td>
                            <td style="font-size: 0.8rem;">
                                <div>{{ $item->man_power ? $item->man_power . ' MP' : '-' }}</div>
                                @if($item->man_hour)
                                    <div style="font-size: 0.72rem; color: var(--cbm-text-muted);">{{ round((float)$item->man_hour, 2) }} MH</div>
                                @endif
                            </td>
                            <td style="max-width: 16rem; font-size: 0.8rem; color: var(--cbm-text-muted);">
                                {{ $item->remarks ?: ($item->type . ' cleaning tuntas di station ' . $item->station) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="mod-empty" style="padding: 2.5rem 1rem;">
                                    <div class="mod-empty-title">Tidak ada data AIEC Healthy</div>
                                    <div class="mod-empty-sub">Coba sesuaikan kata kunci pencarian atau ubah filter di atas.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($records->hasPages())
            <div class="mod-pagination" style="padding: 1rem 1.25rem; border-top: 1px solid var(--cbm-card-border);">
                {{ $records->links('pagination::tailwind') }}
            </div>
        @endif
    </div>
</div>
