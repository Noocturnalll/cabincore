<div class="cbm-page-container">
    {{-- Header --}}
    <div class="mod-header" style="margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-lavender">
                Production &bull; Operasional Transit
            </span>
            <h1 class="mod-title" style="margin-top: 0.25rem;">Transit Check</h1>
            <p class="mod-subtitle">Monitoring real-time penanganan transit Cabin Maintenance CBM dan Aircraft Cleaning AIEC langsung dari Daily Report.</p>
        </div>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
            @if(auth()->user()?->canAny(['menu.production', 'menu.painting']))
                <a href="{{ route('modules.daily-report') }}" wire:navigate class="mod-btn-outline" style="font-size: 0.78rem;">
                    Daily Report CBM
                </a>
            @endif
            @if(auth()->user()?->can('menu.cleaning'))
                <a href="{{ route('modules.cleaning.daily-report') }}" wire:navigate class="mod-btn-outline" style="font-size: 0.78rem;">
                    Daily Report AIEC
                </a>
            @endif
        </div>
    </div>

    {{-- Summary KPIs (Bento grid, no left accent stripes) --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: 0.875rem; margin-bottom: 1.25rem;">
        <div class="mod-card" style="padding: 1rem 1.15rem;">
            <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--cbm-text-muted);">Total Transit Check</div>
            <div style="font-size: 1.55rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.25rem;">{{ number_format($summary['total']) }}</div>
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.15rem;">Gabungan CBM &amp; AIEC Daily Report</div>
        </div>
        <div class="mod-card" style="padding: 1rem 1.15rem;">
            <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--cbm-text-muted);">Transit CBM</div>
            <div style="font-size: 1.55rem; font-weight: 800; color: var(--cbm-blue); margin-top: 0.25rem;">{{ number_format($summary['cbm']) }}</div>
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.15rem;">CML, WO, DMI &amp; NSRDI CBM</div>
        </div>
        <div class="mod-card" style="padding: 1rem 1.15rem;">
            <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--cbm-text-muted);">Transit AIEC</div>
            <div style="font-size: 1.55rem; font-weight: 800; color: #10b981; margin-top: 0.25rem;">{{ number_format($summary['aiec']) }}</div>
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.15rem;">Laporan Cleaning Transit</div>
        </div>
        <div class="mod-card" style="padding: 1rem 1.15rem;">
            <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--cbm-text-muted);">Selesai / Closed</div>
            <div style="font-size: 1.55rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.25rem;">{{ number_format($summary['cleared']) }}</div>
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.15rem;">Temuan tercatat: {{ number_format($summary['defects']) }}</div>
        </div>
    </div>

    {{-- Division Tabs: CBM vs AIEC --}}
    <div class="mod-card">
        <div class="cbm-tabs">
            <button type="button" wire:click="setTab('cbm')" class="cbm-tab {{ $activeTab === 'cbm' ? 'active' : '' }}">
                Transit CBM &middot; {{ number_format($summary['cbm']) }}
            </button>
            <button type="button" wire:click="setTab('aiec')" class="cbm-tab {{ $activeTab === 'aiec' ? 'active' : '' }}">
                Transit AIEC &middot; {{ number_format($summary['aiec']) }}
            </button>
        </div>

        {{-- Toolbar Filter --}}
        <div class="mod-toolbar" style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--cbm-card-border); display: flex; flex-wrap: wrap; gap: 0.75rem; justify-content: space-between; align-items: center;">
            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center;">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari No. Doc, A/C Reg, personil, uraian..." class="cbm-input-control" style="min-width: 220px;">
                <input type="date" wire:model.live="dateFilter" class="cbm-input-control" aria-label="Filter tanggal">
                <select wire:model.live="stationFilter" class="cbm-select-control" aria-label="Filter station">
                    <option value="">All Stations</option>
                    @foreach($stationOptions as $sta)
                        <option value="{{ $sta->kode }}">{{ $sta->kode }} ({{ $sta->nama }})</option>
                    @endforeach
                </select>
                @if($search !== '' || $stationFilter !== '' || $dateFilter !== '')
                    <button type="button" wire:click="resetFilters" class="mod-btn-outline" style="padding: 0.42rem 0.75rem; font-size: 0.76rem;">Reset</button>
                @endif
            </div>
            <div style="font-size: 0.8rem; color: var(--cbm-text-muted);">
                Sumber Langsung Daily Report
            </div>
        </div>

        @if($activeTab === 'cbm')
            {{-- Desktop Table: CBM --}}
            <div class="mod-table-wrap cbm-desktop-only">
                <table class="mod-table capacity-table">
                    <thead>
                        <tr>
                            <th style="width: 48px;">NO</th>
                            <th>TANGGAL</th>
                            <th>SUMBER</th>
                            <th>NO. DOC</th>
                            <th>A/C REG</th>
                            <th>OPERATOR</th>
                            <th>STA</th>
                            <th>JAM PERFORM</th>
                            <th>URAIAN / ACTION TAKEN</th>
                            <th>MP /MHRS</th>
                            <th>TEKNISI</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($cbmRecords as $index => $r)
                            <tr wire:key="{{ $r['key'] }}">
                                <td>{{ ($cbmRecords->firstItem() ?? 1) + $index }}</td>
                                <td>{{ $r['date'] }}</td>
                                <td><span class="mod-badge-info" style="font-size: 0.68rem;">{{ $r['source'] }}</span></td>
                                <td style="font-weight: 700; color: var(--cbm-blue);">{{ $r['doc_no'] }}</td>
                                <td class="sta" style="font-weight: 700;">{{ $r['reg'] }}</td>
                                <td>{{ $r['operator'] }}</td>
                                <td style="font-weight: 700;">{{ $r['station'] }}</td>
                                <td>{{ $r['time'] }}</td>
                                <td style="text-align: left; font-size: 0.82rem; max-width: 24rem; white-space: normal;">{{ $r['description'] }}</td>
                                <td>
                                    @if($r['manpower'] !== null || $r['man_hour'] !== null)
                                        {{ $r['manpower'] ?? '-' }} MP &middot; {{ $r['man_hour'] !== null ? number_format((float) $r['man_hour'], 2).'h' : '-' }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td style="font-size: 0.8rem; white-space: normal; max-width: 12rem;">{{ $r['technician'] }}</td>
                                <td>
                                    @php $isOpen = strcasecmp($r['status'], 'Open') === 0; @endphp
                                    <span class="{{ $isOpen ? 'mod-badge-warning' : 'mod-badge-green' }}">{{ $r['status'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" style="padding: 2.5rem; text-align: center; color: var(--cbm-text-muted);">
                                    Tidak ada data transit check CBM dari Daily Report.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards: CBM --}}
            <div class="cbm-mobile-only" style="padding: 0.85rem; display: flex; flex-direction: column; gap: 0.75rem;">
                @forelse($cbmRecords as $r)
                    <x-mobile.card wire:key="m-{{ $r['key'] }}">
                        <x-slot:eyebrow>{{ $r['date'] }} &middot; {{ $r['source'] }} &middot; {{ $r['station'] }}</x-slot:eyebrow>
                        <x-slot:title>{{ $r['reg'] }} &middot; {{ $r['doc_no'] }}</x-slot:title>
                        <x-slot:subtitle>{{ $r['operator'] }} &middot; {{ $r['scope'] }}</x-slot:subtitle>
                        <x-slot:badge>
                            @php $isOpen = strcasecmp($r['status'], 'Open') === 0; @endphp
                            <span class="{{ $isOpen ? 'mod-badge-warning' : 'mod-badge-green' }}" style="font-size: 0.68rem;">{{ $r['status'] }}</span>
                        </x-slot:badge>
                        <x-slot:summary>
                            <div class="mcard-kv"><span class="mcard-k">Jam</span><span class="mcard-v">{{ $r['time'] }}</span></div>
                            <div class="mcard-kv"><span class="mcard-k">MP / MHRS</span><span class="mcard-v">{{ $r['manpower'] ?? '-' }} MP &middot; {{ $r['man_hour'] !== null ? number_format((float) $r['man_hour'], 2).'h' : '-' }}</span></div>
                        </x-slot:summary>
                        <div style="font-size: 0.8rem; color: var(--cbm-text); line-height: 1.45;">{{ $r['description'] }}</div>
                        @if($r['technician'] !== '-')
                            <div style="font-size: 0.74rem; color: var(--cbm-text-muted); margin-top: 0.4rem;">Teknisi: {{ $r['technician'] }}</div>
                        @endif
                    </x-mobile.card>
                @empty
                    <div style="padding: 2rem 1rem; text-align: center; color: var(--cbm-text-muted); font-size: 0.85rem;">
                        Tidak ada data transit check CBM dari Daily Report.
                    </div>
                @endforelse
            </div>

            @if($cbmRecords->hasPages())
                <div style="padding: 0.85rem 1.25rem; border-top: 1px solid var(--cbm-card-border);">
                    {{ $cbmRecords->links() }}
                </div>
            @endif
        @else
            {{-- Desktop Table: AIEC --}}
            <div class="mod-table-wrap cbm-desktop-only">
                <table class="mod-table capacity-table">
                    <thead>
                        <tr>
                            <th style="width: 48px;">NO</th>
                            <th>TANGGAL</th>
                            <th>REF / FLIGHT</th>
                            <th>A/C REG</th>
                            <th>OPERATOR</th>
                            <th>STA</th>
                            <th>SHIFT</th>
                            <th>CLEANING TIME</th>
                            <th>TIPE TASK</th>
                            <th>MP / MHRS</th>
                            <th>CLEANER</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($aiecRecords as $index => $r)
                            <tr wire:key="aiec-t-{{ $r['id'] }}">
                                <td>{{ ($aiecRecords->firstItem() ?? 1) + $index }}</td>
                                <td>{{ $r['date'] }}</td>
                                <td style="font-weight: 700; color: #10b981;">{{ $r['ref_no'] }}</td>
                                <td class="sta" style="font-weight: 800;">{{ $r['reg'] }}</td>
                                <td>{{ $r['operator'] }}</td>
                                <td style="font-weight: 700;">{{ $r['station'] }}</td>
                                <td>{{ $r['shift'] }}</td>
                                <td>{{ $r['time'] }}</td>
                                <td style="text-align: left; font-size: 0.82rem;">
                                    <strong>{{ $r['scope'] }}</strong>
                                    @if($r['remarks'] !== '-')
                                        <div style="font-size: 0.72rem; color: var(--cbm-text-muted); white-space: normal;">{{ $r['remarks'] }}</div>
                                    @endif
                                </td>
                                <td style="font-weight: 600;">
                                    {{ $r['manpower'] !== null ? $r['manpower'].' Cleaners' : '-' }}
                                    @if($r['man_hour'] !== null)
                                        &middot; {{ number_format((float) $r['man_hour'], 2) }}h
                                    @endif
                                </td>
                                <td style="font-size: 0.78rem; white-space: normal; max-width: 11rem;">{{ $r['crew'] }}</td>
                                <td>
                                    @php $isOpen = strcasecmp($r['status'], 'Open') === 0; @endphp
                                    <span class="{{ $isOpen ? 'mod-badge-warning' : 'mod-badge-green' }}">{{ $r['status'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" style="padding: 2.5rem; text-align: center; color: var(--cbm-text-muted);">
                                    Tidak ada data transit AIEC dari Daily Report.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards: AIEC --}}
            <div class="cbm-mobile-only" style="padding: 0.85rem; display: flex; flex-direction: column; gap: 0.75rem;">
                @forelse($aiecRecords as $r)
                    <x-mobile.card wire:key="m-aiec-{{ $r['id'] }}">
                        <x-slot:eyebrow>{{ $r['date'] }} &middot; {{ $r['station'] }} &middot; {{ $r['shift'] }}</x-slot:eyebrow>
                        <x-slot:title>{{ $r['reg'] }} &middot; {{ $r['ref_no'] }}</x-slot:title>
                        <x-slot:subtitle>{{ $r['operator'] }} &middot; {{ $r['scope'] }}</x-slot:subtitle>
                        <x-slot:badge>
                            @php $isOpen = strcasecmp($r['status'], 'Open') === 0; @endphp
                            <span class="{{ $isOpen ? 'mod-badge-warning' : 'mod-badge-green' }}" style="font-size: 0.68rem;">{{ $r['status'] }}</span>
                        </x-slot:badge>
                        <x-slot:summary>
                            <div class="mcard-kv"><span class="mcard-k">Cleaning Time</span><span class="mcard-v">{{ $r['time'] }}</span></div>
                            <div class="mcard-kv"><span class="mcard-k">Manpower</span><span class="mcard-v">{{ $r['manpower'] !== null ? $r['manpower'].' Cleaners' : '-' }} @if($r['man_hour'] !== null) &middot; {{ number_format((float) $r['man_hour'], 2) }}h @endif</span></div>
                        </x-slot:summary>
                        @if($r['crew'] !== '-')
                            <div style="font-size: 0.78rem; color: var(--cbm-text);">Cleaner: {{ $r['crew'] }}</div>
                        @endif
                        @if($r['remarks'] !== '-')
                            <div style="font-size: 0.76rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">{{ $r['remarks'] }}</div>
                        @endif
                    </x-mobile.card>
                @empty
                    <div style="padding: 2rem 1rem; text-align: center; color: var(--cbm-text-muted); font-size: 0.85rem;">
                        Tidak ada data transit AIEC dari Daily Report.
                    </div>
                @endforelse
            </div>

            @if($aiecRecords->hasPages())
                <div style="padding: 0.85rem 1.25rem; border-top: 1px solid var(--cbm-card-border);">
                    {{ $aiecRecords->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
