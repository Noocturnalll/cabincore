<div class="cbm-page-container">
    {{-- Header --}}
    <div class="mod-header" style="margin-bottom: 1.25rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-lavender">
                Production &bull; Operasional Transit
            </span>
            <h1 class="mod-title" style="margin-top: 0.25rem;">Transit Check</h1>
            <p class="mod-subtitle">Monitoring data penanganan transit untuk Cabin Maintenance (CBM) dan Cleaning (AIEC) yang terhimpun dari Daily Report.</p>
        </div>
    </div>

    {{-- Division Tabs: CBM vs AIEC --}}
    <div class="mod-card">
        <div class="cbm-tabs">
            <button type="button" wire:click="setTab('cbm')" class="cbm-tab {{ $activeTab === 'cbm' ? 'active' : '' }}">
                Transit CBM (Cabin Technician)
            </button>
            <button type="button" wire:click="setTab('aiec')" class="cbm-tab {{ $activeTab === 'aiec' ? 'active' : '' }}">
                Transit AIEC (Aircraft Cleaning)
            </button>
        </div>

        {{-- Toolbar Filter --}}
        <div class="mod-toolbar" style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--cbm-card-border); display: flex; flex-wrap: wrap; gap: 0.75rem; justify-content: space-between; align-items: center;">
            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center;">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari flight, A/C reg, personil..." class="cbm-input-control" style="min-width: 220px;">
                <select wire:model.live="stationFilter" class="cbm-select-control">
                    <option value="">All Stations</option>
                    <option value="CGK">CGK (Jakarta)</option>
                    <option value="SUB">SUB (Surabaya)</option>
                    <option value="DPS">DPS (Denpasar)</option>
                    <option value="UPG">UPG (Makassar)</option>
                    <option value="BTH">BTH (Batam)</option>
                </select>
            </div>
            <div style="font-size: 0.8rem; color: var(--cbm-text-muted);">
                Data Operasional Transit dari Database
            </div>
        </div>

        {{-- Table Content --}}
        <div class="mod-table-wrap">
            @if($activeTab === 'cbm')
            <table class="mod-table capacity-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">NO</th>
                        <th>FLIGHT NO</th>
                        <th>A/C REG</th>
                        <th>ROUTE</th>
                        <th>STA</th>
                        <th>TRANSIT TIME</th>
                        <th>CABIN CHECKLIST ITEMS</th>
                        <th>DEFECT / ACTION</th>
                        <th>TEKNISI</th>
                        <th>STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cbmRecords as $index => $r)
                        <tr wire:key="cbm-t-{{ $r->id }}">
                            <td>{{ $index + 1 }}</td>
                            <td style="font-weight: 700; color: var(--cbm-blue);">{{ $r->flight }}</td>
                            <td class="sta" style="font-weight: 700;">{{ $r->reg }}</td>
                            <td>{{ $r->route }}</td>
                            <td style="font-weight: 700;">{{ $r->station }}</td>
                            <td>{{ $r->time }}</td>
                            <td style="text-align: left; font-size: 0.82rem;">{{ $r->items_checked }}</td>
                            <td style="text-align: left; font-size: 0.82rem; color: {{ str_contains(strtolower($r->defects ?? ''), 'loose') ? 'var(--cbm-status-warning-text)' : 'var(--cbm-text-muted)' }};">
                                {{ $r->defects ?: '-' }}
                            </td>
                            <td>{{ $r->technician }}</td>
                            <td>
                                <span class="mod-badge-closed"><span class="mod-badge-dot"></span>{{ $r->status }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="padding: 2.5rem; text-align: center; color: var(--cbm-text-muted);">
                                Tidak ada data transit CBM.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            @else
            <table class="mod-table capacity-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">NO</th>
                        <th>FLIGHT NO</th>
                        <th>A/C REG</th>
                        <th>ROUTE</th>
                        <th>STA</th>
                        <th>CLEANING TIME</th>
                        <th>ITEM / SCOPE CLEANING</th>
                        <th>MANPOWER</th>
                        <th>LEAD CLEANER</th>
                        <th>STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($aiecRecords as $index => $r)
                        <tr wire:key="aiec-t-{{ $r->id }}">
                            <td>{{ $index + 1 }}</td>
                            <td style="font-weight: 700; color: #34d399;">{{ $r->flight }}</td>
                            <td class="sta" style="font-weight: 800;">{{ $r->reg }}</td>
                            <td>{{ $r->route }}</td>
                            <td style="font-weight: 700;">{{ $r->station }}</td>
                            <td>{{ $r->time }}</td>
                            <td style="text-align: left; font-size: 0.82rem;">{{ $r->items_checked }}</td>
                            <td style="font-weight: 600;">{{ $r->manpower ? $r->manpower.' Cleaners' : '-' }}</td>
                            <td>{{ $r->technician }}</td>
                            <td>
                                <span class="mod-badge-closed" style="background: rgba(16, 185, 129, 0.2); color: #34d399;"><span class="mod-badge-dot"></span>{{ $r->status }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="padding: 2.5rem; text-align: center; color: var(--cbm-text-muted);">
                                Tidak ada data transit AIEC.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            @endif
        </div>
    </div>
</div>
