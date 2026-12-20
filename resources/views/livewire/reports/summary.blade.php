<div>
    <style>
        @media print {
            body * { visibility: hidden; }
            #print-area, #print-area * { visibility: visible; }
            #print-area { position: absolute; left: 0; top: 0; width: 100%; }
            .no-print { display: none !important; }
            .cbm-card { box-shadow: none !important; border: 1px solid #ccc !important; break-inside: avoid; margin-bottom: 1.5rem !important; }
            .print-color-adjust { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .kpi-grid { grid-template-columns: repeat(4, 1fr) !important; gap: 0.75rem !important; }
            .station-table th, .station-table td { border: 1px solid #e5e7eb !important; padding: 0.4rem !important; }
        }

        .summary-tab-btn {
            padding: 0.65rem 1.15rem;
            border-radius: 0.5rem;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            border: 1px solid transparent;
            background: transparent;
            color: var(--cbm-text-muted, #94a3b8);
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            white-space: nowrap;
        }
        .summary-tab-btn:hover {
            color: var(--cbm-text, #f8fafc);
            background: rgba(255, 255, 255, 0.04);
        }
        .summary-tab-btn.active {
            background: var(--cbm-lime, #D2FC59);
            border-color: transparent;
            color: #17161B !important;
            font-weight: 800;
            box-shadow: 0 4px 12px rgba(210, 252, 89, 0.22);
        }
        .cbm-light .summary-tab-btn.active {
            background: #17161B;
            color: #FFFFFF !important;
            box-shadow: 0 4px 12px rgba(23, 22, 27, 0.15);
        }

        .kpi-card-v2 {
            background: var(--cbm-card-bg, #222127);
            border: 1px solid var(--cbm-card-border, rgba(255, 255, 255, 0.08));
            border-radius: 0.85rem;
            padding: 1.25rem;
            position: relative;
            overflow: hidden;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .kpi-card-v2:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .badge-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.02em;
        }
        .badge-chip-green {
            background: var(--cbm-status-success-bg, rgba(16, 185, 129, 0.12));
            color: var(--cbm-status-success-text, #10b981);
            border: 1px solid transparent;
        }
        .badge-chip-red {
            background: var(--cbm-status-danger-bg, rgba(239, 68, 68, 0.12));
            color: var(--cbm-status-danger-text, #ef4444);
            border: 1px solid transparent;
        }
        .badge-chip-blue,
        .badge-chip-purple,
        .badge-chip-pink {
            background: var(--cbm-bg-subtle, rgba(148, 163, 184, 0.12));
            color: var(--cbm-text-muted, #94a3b8);
            border: 1px solid var(--cbm-card-border, rgba(148, 163, 184, 0.2));
        }
        .badge-chip-amber {
            background: var(--cbm-status-warning-bg, rgba(245, 158, 11, 0.12));
            color: var(--cbm-status-warning-text, #d97706);
            border: 1px solid transparent;
        }

        .data-table-v2 {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.825rem;
        }
        .data-table-v2 th {
            padding: 0.85rem 1rem;
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--cbm-text-muted, #94a3b8);
            border-bottom: 1px solid var(--cbm-card-border, rgba(255, 255, 255, 0.08));
            background: rgba(0, 0, 0, 0.15);
            white-space: nowrap;
        }
        .data-table-v2 td {
            padding: 0.85rem 1rem;
            border-bottom: 1px solid var(--cbm-card-border, rgba(255, 255, 255, 0.05));
            color: var(--cbm-text, #f8fafc);
            vertical-align: middle;
            font-variant-numeric: tabular-nums;
        }
        .data-table-v2 tbody tr:hover td {
            background: rgba(255, 255, 255, 0.02);
        }
        .data-table-v2 tfoot td {
            padding: 0.85rem 1rem;
            font-weight: 800;
            background: rgba(0, 0, 0, 0.25);
            border-top: 2px solid var(--cbm-card-border, rgba(255, 255, 255, 0.15));
            color: var(--cbm-text, #f8fafc);
        }
    </style>

    <div id="print-area">
        {{-- Header Section --}}
        <div class="cbm-page-header no-print" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1.25rem; margin-bottom:1.5rem;">
            <div style="display:flex; align-items:center; gap:1.25rem;">
                <div style="width:3.5rem; height:3.5rem; border-radius:1rem; background:linear-gradient(135deg, #355BF5, #4C73FF); display:flex; align-items:center; justify-content:center; color:white; flex-shrink:0; box-shadow:0 8px 16px rgba(53,91,245,0.28);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" style="width:1.85rem; height:1.85rem;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                    </svg>
                </div>
                <div>
                    <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                        <h1 style="font-size:1.75rem; font-weight:800; margin:0; letter-spacing:-0.025em; color:var(--cbm-text, #f8fafc);">
                            Production Summary
                        </h1>
                        <span class="badge-chip" style="background:var(--cbm-lavender-surface, #2E2D4D); color:var(--cbm-lavender-text, #DAD9FB); border:1px solid var(--cbm-lavender-border, #423F73);">
                            Daily &bull; Weekly &bull; Monthly &bull; Quarterly &bull; Yearly
                        </span>
                        <span class="badge-chip badge-chip-blue">
                            Latest Data: {{ \Carbon\Carbon::parse($summary['meta']['latest_operational_date'])->format('d M Y') }}
                        </span>
                    </div>
                    <p style="font-size:0.875rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem; margin-bottom:0;">
                        Rekap gabungan dan per stream untuk WO, DMI, NSRDI, CML, dan DBI beserta pencapaian closed dan status DJA.
                    </p>
                </div>
            </div>

            <div style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
                <button type="button" onclick="window.print()" class="mod-btn-outline" style="padding:0.45rem 0.85rem; font-size:0.82rem; border-radius:0.45rem; background:transparent; border:1px solid var(--cbm-card-border, rgba(255,255,255,0.1)); color:var(--cbm-text, #f8fafc); cursor:pointer; display:inline-flex; align-items:center; gap:0.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" style="width:1rem; height:1rem;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.656l10.5 0z" />
                    </svg>
                    Print View
                </button>
                <a href="{{ route('reports.executive') }}" wire:navigate style="padding:0.45rem 0.85rem; font-size:0.82rem; border-radius:0.45rem; background:rgba(59,130,246,0.12); border:1px solid rgba(59,130,246,0.3); color:#60a5fa; text-decoration:none; display:inline-flex; align-items:center; gap:0.4rem;">
                    Executive Dashboard &rarr;
                </a>
            </div>
        </div>

        {{-- Filter & Preset Control Toolbar --}}
        <div class="cbm-card no-print" style="margin-bottom:1.5rem; padding:1rem 1.25rem; background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.85rem;">
            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:1rem;">
                {{-- Period Selector Buttons --}}
                <div style="display:flex; align-items:center; gap:0.35rem; flex-wrap:wrap;">
                    <span style="font-size:0.78rem; font-weight:700; color:var(--cbm-text-muted, #94a3b8); margin-right:0.35rem; text-transform:uppercase; letter-spacing:0.04em;">
                        Periode:
                    </span>
                    <button type="button" wire:click="setPeriod('daily')" class="ch-tab {{ $period === 'daily' ? 'on' : '' }}">
                        Daily
                    </button>
                    <button type="button" wire:click="setPeriod('weekly')" class="ch-tab {{ $period === 'weekly' ? 'on' : '' }}">
                        Weekly
                    </button>
                    <button type="button" wire:click="setPeriod('monthly')" class="ch-tab {{ $period === 'monthly' ? 'on' : '' }}">
                        Monthly
                    </button>
                    <button type="button" wire:click="setPeriod('quarterly')" class="ch-tab {{ $period === 'quarterly' ? 'on' : '' }}">
                        Quarterly
                    </button>
                    <button type="button" wire:click="setPeriod('yearly')" class="ch-tab {{ $period === 'yearly' ? 'on' : '' }}">
                        Yearly
                    </button>
                    <button type="button" wire:click="setPeriod('custom')" class="ch-tab {{ $period === 'custom' ? 'on' : '' }}">
                        Custom
                    </button>
                </div>

                {{-- Date Inputs & Station Filter --}}
                <div style="display:flex; align-items:center; gap:0.65rem; flex-wrap:wrap;">
                    <div style="display:flex; align-items:center; gap:0.35rem;">
                        <input type="date" wire:model.live.debounce.300ms="startDate" class="cbm-input-control" style="font-size:0.8rem; padding:0.35rem 0.6rem; border-radius:0.4rem;" />
                        <span style="font-size:0.8rem; color:var(--cbm-text-muted);">&ndash;</span>
                        <input type="date" wire:model.live.debounce.300ms="endDate" class="cbm-input-control" style="font-size:0.8rem; padding:0.35rem 0.6rem; border-radius:0.4rem;" />
                    </div>

                    <select wire:model.live="selectedStation" class="cbm-select-control" style="font-size:0.8rem; padding:0.35rem 2rem 0.35rem 0.65rem; border-radius:0.4rem; min-width:140px;">
                        <option value="">All Stations</option>
                        @foreach($stationsList as $code => $name)
                            <option value="{{ $code }}">{{ $code }} - {{ $name }}</option>
                        @endforeach
                    </select>

                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari sta / no doc..." class="cbm-input-control" style="font-size:0.8rem; padding:0.35rem 0.65rem; border-radius:0.4rem; width:140px;" />

                    @if($selectedStation || $search || $period !== 'daily')
                        <button type="button" wire:click="resetFilters" style="font-size:0.78rem; padding:0.35rem 0.6rem; border-radius:0.4rem; background:transparent; border:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); cursor:pointer;">
                            Reset
                        </button>
                    @endif
                </div>
            </div>

            <div style="margin-top:0.65rem; padding-top:0.65rem; border-top:1px solid rgba(255,255,255,0.05); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8);">
                <div>
                    <strong style="color:var(--cbm-text, #f8fafc);">Periode Aktif:</strong> {{ $summary['meta']['label'] }} ({{ $summary['meta']['days_count'] }} hari)
                    @if($summary['meta']['filter_station'])
                        &bull; Filter Station: <strong style="color:#60a5fa;">{{ $summary['meta']['filter_station'] }}</strong>
                    @endif
                </div>
                <div style="display:flex; gap:0.75rem;">
                    <span>Target Harian: <strong>{{ $summary['capacity']['daily_target'] }} NSRDI/hari</strong></span>
                    <span>Target Periode: <strong>{{ $summary['capacity']['target_period'] }} NSRDI</strong></span>
                </div>
            </div>
        </div>

        {{-- Multi-Tab Navigation Bar --}}
        <div class="no-print" style="margin-bottom:1.25rem; overflow-x:auto; padding-bottom:0.25rem; scrollbar-width:none; -webkit-overflow-scrolling:touch;">
            <div style="display:inline-flex; gap:0.4rem; background:var(--cbm-card-bg, #222127); padding:0.35rem; border-radius:0.75rem; border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08));">
                <button type="button" wire:click="setTab('all')" class="summary-tab-btn {{ $activeTab === 'all' ? 'active' : '' }}">
                    <span>Ringkasan Gabungan</span>
                    <span style="font-size:0.72rem; padding:0.15rem 0.45rem; border-radius:999px; background:var(--cbm-bg-subtle, rgba(148,163,184,0.14)); color:var(--cbm-text-muted); font-variant-numeric:tabular-nums;">
                        {{ number_format($summary['consolidated']['total_work']) }}
                    </span>
                </button>
                <button type="button" wire:click="setTab('wo')" class="summary-tab-btn {{ $activeTab === 'wo' ? 'active' : '' }}">
                    <span>WO</span>
                    <span style="font-size:0.72rem; padding:0.15rem 0.45rem; border-radius:999px; background:var(--cbm-bg-subtle, rgba(148,163,184,0.14)); color:var(--cbm-text-muted); font-variant-numeric:tabular-nums;">
                        {{ $summary['streams']['wo']['closed'] }}/{{ $summary['streams']['wo']['total'] }}
                    </span>
                </button>
                <button type="button" wire:click="setTab('dmi')" class="summary-tab-btn {{ $activeTab === 'dmi' ? 'active' : '' }}">
                    <span>DMI</span>
                    <span style="font-size:0.72rem; padding:0.15rem 0.45rem; border-radius:999px; background:var(--cbm-bg-subtle, rgba(148,163,184,0.14)); color:var(--cbm-text-muted); font-variant-numeric:tabular-nums;">
                        {{ $summary['streams']['dmi']['closed'] }}/{{ $summary['streams']['dmi']['total'] }}
                    </span>
                </button>
                <button type="button" wire:click="setTab('nsrdi')" class="summary-tab-btn {{ $activeTab === 'nsrdi' ? 'active' : '' }}">
                    <span>NSRDI</span>
                    <span style="font-size:0.72rem; padding:0.15rem 0.45rem; border-radius:999px; background:var(--cbm-bg-subtle, rgba(148,163,184,0.14)); color:var(--cbm-text-muted); font-variant-numeric:tabular-nums;">
                        {{ $summary['streams']['nsrdi']['closed'] }}/{{ $summary['streams']['nsrdi']['total'] }}
                    </span>
                </button>
                <button type="button" wire:click="setTab('cml')" class="summary-tab-btn {{ $activeTab === 'cml' ? 'active' : '' }}">
                    <span>CML</span>
                    <span style="font-size:0.72rem; padding:0.15rem 0.45rem; border-radius:999px; background:var(--cbm-bg-subtle, rgba(148,163,184,0.14)); color:var(--cbm-text-muted); font-variant-numeric:tabular-nums;">
                        {{ $summary['streams']['cml']['total'] }}
                    </span>
                </button>
                <button type="button" wire:click="setTab('dbi')" class="summary-tab-btn {{ $activeTab === 'dbi' ? 'active' : '' }}">
                    <span>DBI</span>
                    <span style="font-size:0.72rem; padding:0.15rem 0.45rem; border-radius:999px; background:var(--cbm-bg-subtle, rgba(148,163,184,0.14)); color:var(--cbm-text-muted); font-variant-numeric:tabular-nums;">
                        {{ $summary['streams']['dbi']['total'] }} ({{ $summary['streams']['dbi']['station_count'] }} STA)
                    </span>
                </button>
                <button type="button" wire:click="setTab('manhours')" class="summary-tab-btn {{ $activeTab === 'manhours' ? 'active' : '' }}">
                    <span>Man Hours</span>
                    <span style="font-size:0.72rem; padding:0.15rem 0.45rem; border-radius:999px; background:var(--cbm-bg-subtle, rgba(148,163,184,0.14)); color:var(--cbm-text-muted); font-variant-numeric:tabular-nums;">
                        {{ number_format($summary['consolidated']['total_man_hours'], 1) }}h
                    </span>
                </button>
                <button type="button" wire:click="setTab('capacity')" class="summary-tab-btn {{ $activeTab === 'capacity' ? 'active' : '' }}">
                    <span>Kapasitas &amp; Matching</span>
                    <span style="font-size:0.72rem; padding:0.15rem 0.45rem; border-radius:999px; background:var(--cbm-bg-subtle, rgba(148,163,184,0.14)); color:var(--cbm-text-muted); font-variant-numeric:tabular-nums;">
                        {{ $summary['consolidated']['matching_rate'] }}% Match
                    </span>
                </button>
            </div>
        </div>

        {{-- ======================================================== --}}
        {{-- TAB 1: ALL (RINGKASAN GABUNGAN)                           --}}
        {{-- ======================================================== --}}
        @if($activeTab === 'all')
            {{-- Top KPI Cards --}}
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:1.25rem; margin-bottom:1.5rem;">
                {{-- Total Produksi --}}
                <div class="kpi-card-v2">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                            <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8); letter-spacing:0.05em;">
                                Total Hasil Produksi
                            </span>
                            <div style="font-size:2.2rem; font-weight:800; color:var(--cbm-text, #f8fafc); margin-top:0.25rem; line-height:1.1;">
                                {{ number_format($summary['consolidated']['total_work']) }}
                            </div>
                        </div>
                        <div style="width:2.75rem; height:2.75rem; border-radius:0.65rem; background:var(--cbm-bg-subtle, rgba(148,163,184,0.12)); display:flex; align-items:center; justify-content:center; color:var(--cbm-text-muted);">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" style="width:1.5rem; height:1.5rem;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                            </svg>
                        </div>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:0.35rem 0.65rem; margin-top:0.75rem; font-size:0.75rem; color:var(--cbm-text-muted); font-variant-numeric:tabular-nums;">
                        <span>Closed: <strong style="color:var(--cbm-text);">{{ number_format($summary['consolidated']['total_closed']) }}</strong></span>
                        <span>&middot;</span>
                        <span>Open: <strong style="color:{{ $summary['consolidated']['total_open'] > 0 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-text)' }};">{{ number_format($summary['consolidated']['total_open']) }}</strong></span>
                        <span>&middot;</span>
                        <span>DBI: <strong style="color:var(--cbm-text);">{{ number_format($summary['consolidated']['total_dbi']) }}</strong></span>
                    </div>
                </div>

                {{-- Status Achievement Rate --}}
                <div class="kpi-card-v2">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                            <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8); letter-spacing:0.05em;">
                                Status Achievement Rate
                            </span>
                            <div style="font-size:2.2rem; font-weight:800; color:var(--cbm-text, #f8fafc); margin-top:0.25rem; line-height:1.1; font-variant-numeric:tabular-nums;">
                                {{ $summary['consolidated']['achievement_rate'] }}%
                            </div>
                        </div>
                        <div style="width:2.75rem; height:2.75rem; border-radius:0.65rem; background:var(--cbm-bg-subtle, rgba(148,163,184,0.12)); display:flex; align-items:center; justify-content:center; color:var(--cbm-text-muted);">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" style="width:1.5rem; height:1.5rem;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <div style="width:100%; height:0.4rem; background:var(--cbm-bg-subtle, rgba(148,163,184,0.14)); border-radius:999px; margin-top:0.75rem; overflow:hidden;">
                        <div style="width:{{ min(100, $summary['consolidated']['achievement_rate']) }}%; height:100%; background:var(--cbm-blue, #365CF5); border-radius:999px;"></div>
                    </div>
                    <div style="font-size:0.72rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.45rem;">
                        {{ $summary['consolidated']['achievement_rate'] >= 80 ? 'Target Achieved' : 'Masih ada open task' }} (Closed vs Total Task)
                    </div>
                </div>

                {{-- DJA Matching Rate --}}
                <div class="kpi-card-v2">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                            <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8); letter-spacing:0.05em;">
                                DJA Matching Rate (Planned)
                            </span>
                            <div style="font-size:2.2rem; font-weight:800; color:var(--cbm-text, #f8fafc); margin-top:0.25rem; line-height:1.1; font-variant-numeric:tabular-nums;">
                                {{ $summary['consolidated']['matching_rate'] }}%
                            </div>
                        </div>
                        <div style="width:2.75rem; height:2.75rem; border-radius:0.65rem; background:var(--cbm-bg-subtle, rgba(148,163,184,0.12)); display:flex; align-items:center; justify-content:center; color:var(--cbm-text-muted);">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" style="width:1.5rem; height:1.5rem;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m3.75 9v6m3-3H9m1.5-12H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                        </div>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:0.35rem 0.65rem; margin-top:0.75rem; font-size:0.75rem; color:var(--cbm-text-muted); font-variant-numeric:tabular-nums;">
                        <span>Planned (DJA): <strong style="color:var(--cbm-text);">{{ number_format($summary['consolidated']['total_planned']) }}</strong></span>
                        <span>&middot;</span>
                        <span>Unplanned: <strong style="color:var(--cbm-text);">{{ number_format($summary['consolidated']['total_unplanned']) }}</strong></span>
                    </div>
                </div>

                {{-- Man Hours & DBI Overview --}}
                <div class="kpi-card-v2">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                            <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8); letter-spacing:0.05em;">
                                Total Man Hours &amp; DBI
                            </span>
                            <div style="font-size:2.2rem; font-weight:800; color:var(--cbm-text, #f8fafc); margin-top:0.25rem; line-height:1.1; font-variant-numeric:tabular-nums;">
                                {{ number_format($summary['consolidated']['total_man_hours'], 1) }}h
                            </div>
                        </div>
                        <div style="width:2.75rem; height:2.75rem; border-radius:0.65rem; background:var(--cbm-bg-subtle, rgba(148,163,184,0.12)); display:flex; align-items:center; justify-content:center; color:var(--cbm-text-muted);">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" style="width:1.5rem; height:1.5rem;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:0.35rem 0.65rem; margin-top:0.75rem; font-size:0.75rem; color:var(--cbm-text-muted); font-variant-numeric:tabular-nums;">
                        <span><strong style="color:var(--cbm-text);">{{ $summary['streams']['dbi']['total'] }}</strong> DBI ({{ $summary['streams']['dbi']['station_count'] }} STA)</span>
                        <span>&middot;</span>
                        <span><strong style="color:var(--cbm-text);">{{ $summary['consolidated']['stations_with_activity'] }}</strong> Station Aktif</span>
                    </div>
                </div>
            </div>

            {{-- 5-Stream Summary Cards --}}
            <div style="margin-bottom:1.5rem;">
                <h3 style="font-size:1.05rem; font-weight:800; margin-bottom:0.75rem; color:var(--cbm-text, #f8fafc); display:flex; align-items:center; gap:0.5rem;">
                    <span>Production Stream Breakdown</span>
                    <span style="font-size:0.75rem; font-weight:600; color:var(--cbm-text-muted, #94a3b8);">
                        (Klik tab di atas untuk melihat detail per stream)
                    </span>
                </h3>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:1rem;">
                    {{-- WO --}}
                    <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.75rem; padding:1rem; cursor:pointer;" wire:click="setTab('wo')">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="font-size:0.78rem; font-weight:800; color:var(--cbm-text-muted);">WORK ORDER</span>
                            <span class="badge-chip {{ $summary['streams']['wo']['rate'] >= 80 ? 'badge-chip-green' : 'badge-chip-amber' }}">{{ $summary['streams']['wo']['rate'] }}% Achiev</span>
                        </div>
                        <div style="font-size:1.6rem; font-weight:800; color:var(--cbm-text, #f8fafc); margin-top:0.4rem;">
                            {{ $summary['streams']['wo']['closed'] }} <span style="font-size:0.9rem; font-weight:600; color:var(--cbm-text-muted, #94a3b8);">/ {{ $summary['streams']['wo']['total'] }}</span>
                        </div>
                        <div style="font-size:0.72rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem; display:flex; justify-content:space-between;">
                            <span>Matching DJA: <strong>{{ $summary['streams']['wo']['matching_rate'] }}%</strong></span>
                            <span>{{ number_format($summary['streams']['wo']['man_hours'], 1) }} MH</span>
                        </div>
                    </div>

                    {{-- DMI --}}
                    <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.75rem; padding:1rem; cursor:pointer;" wire:click="setTab('dmi')">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="font-size:0.78rem; font-weight:800; color:var(--cbm-text-muted);">DMI</span>
                            <span class="badge-chip {{ $summary['streams']['dmi']['rate'] >= 80 ? 'badge-chip-green' : 'badge-chip-amber' }}">{{ $summary['streams']['dmi']['rate'] }}% Achiev</span>
                        </div>
                        <div style="font-size:1.6rem; font-weight:800; color:var(--cbm-text, #f8fafc); margin-top:0.4rem;">
                            {{ $summary['streams']['dmi']['closed'] }} <span style="font-size:0.9rem; font-weight:600; color:var(--cbm-text-muted, #94a3b8);">/ {{ $summary['streams']['dmi']['total'] }}</span>
                        </div>
                        <div style="font-size:0.72rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem; display:flex; justify-content:space-between;">
                            <span>Matching DJA: <strong>{{ $summary['streams']['dmi']['matching_rate'] }}%</strong></span>
                            <span>Open: {{ $summary['streams']['dmi']['open'] }}</span>
                        </div>
                    </div>

                    {{-- NSRDI --}}
                    <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.75rem; padding:1rem; cursor:pointer;" wire:click="setTab('nsrdi')">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="font-size:0.78rem; font-weight:800; color:var(--cbm-text-muted);">NSRDI</span>
                            <span class="badge-chip {{ $summary['streams']['nsrdi']['rate'] >= 80 ? 'badge-chip-green' : 'badge-chip-amber' }}">{{ $summary['streams']['nsrdi']['rate'] }}% Achiev</span>
                        </div>
                        <div style="font-size:1.6rem; font-weight:800; color:var(--cbm-text, #f8fafc); margin-top:0.4rem;">
                            {{ $summary['streams']['nsrdi']['closed'] }} <span style="font-size:0.9rem; font-weight:600; color:var(--cbm-text-muted, #94a3b8);">/ {{ $summary['streams']['nsrdi']['total'] }}</span>
                        </div>
                        <div style="font-size:0.72rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem; display:flex; justify-content:space-between;">
                            <span>Target: <strong>{{ $summary['streams']['nsrdi']['target_period'] }}</strong></span>
                            <span>Target Achiev: {{ $summary['streams']['nsrdi']['target_achievement'] }}%</span>
                        </div>
                    </div>

                    {{-- CML --}}
                    <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.75rem; padding:1rem; cursor:pointer;" wire:click="setTab('cml')">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="font-size:0.78rem; font-weight:800; color:var(--cbm-text-muted);">CABIN LOG</span>
                            <span class="badge-chip {{ $summary['streams']['cml']['rate'] >= 80 ? 'badge-chip-green' : 'badge-chip-amber' }}">{{ $summary['streams']['cml']['rate'] }}% Closed</span>
                        </div>
                        <div style="font-size:1.6rem; font-weight:800; color:var(--cbm-text, #f8fafc); margin-top:0.4rem;">
                            {{ $summary['streams']['cml']['closed'] }} <span style="font-size:0.9rem; font-weight:600; color:var(--cbm-text-muted, #94a3b8);">/ {{ $summary['streams']['cml']['total'] }}</span>
                        </div>
                        <div style="font-size:0.72rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem; display:flex; justify-content:space-between;">
                            <span>Man Hours: <strong>{{ number_format($summary['streams']['cml']['man_hours'], 1) }}h</strong></span>
                            <span>Open: {{ $summary['streams']['cml']['open'] }}</span>
                        </div>
                    </div>

                    {{-- DBI --}}
                    <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.75rem; padding:1rem; cursor:pointer;" wire:click="setTab('dbi')">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="font-size:0.78rem; font-weight:800; color:var(--cbm-text-muted);">DBI</span>
                            <span class="badge-chip badge-chip-pink">{{ $summary['streams']['dbi']['station_count'] }} Station</span>
                        </div>
                        <div style="font-size:1.6rem; font-weight:800; color:var(--cbm-text, #f8fafc); margin-top:0.4rem;">
                            {{ $summary['streams']['dbi']['total'] }} <span style="font-size:0.9rem; font-weight:600; color:var(--cbm-text-muted, #94a3b8);">Task</span>
                        </div>
                        <div style="font-size:0.72rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem; display:flex; justify-content:space-between;">
                            <span>Closed: <strong>{{ $summary['streams']['dbi']['closed'] }}</strong></span>
                            <span>Man Hours: {{ number_format($summary['streams']['dbi']['man_hours'], 1) }}h</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Consolidated Station Matrix Table --}}
            <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.85rem; overflow:hidden;">
                <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
                    <div>
                        <h3 style="font-size:1.05rem; font-weight:800; margin:0; color:var(--cbm-text, #f8fafc);">
                            Combined Production by Station
                        </h3>
                        <p style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.25rem; margin-bottom:0;">
                            Data hasil produksi terintegrasi per station: WO, DMI, NSRDI, CML, DBI &bull; Status Achievement vs Matching DJA
                        </p>
                    </div>
                    <span style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8);">
                        Menampilkan {{ count($summary['matrices']['consolidated']) }} Station
                    </span>
                </div>

                <div style="overflow-x:auto;">
                    <table class="data-table-v2">
                        <thead>
                            <tr>
                                <th style="width:40px;">No</th>
                                <th>Station</th>
                                <th style="text-align:right;">Total Work</th>
                                <th style="text-align:right;">Closed</th>
                                <th style="text-align:right;">Open</th>
                                <th style="text-align:center;">Achiev %</th>
                                <th style="text-align:right;">DJA Planned</th>
                                <th style="text-align:right;">Unplanned</th>
                                <th style="text-align:center;">Matching %</th>
                                <th style="text-align:right;">WO Cls</th>
                                <th style="text-align:right;">DMI Cls</th>
                                <th style="text-align:right;">NSRDI Cls</th>
                                <th style="text-align:right;">CML Cls</th>
                                <th style="text-align:right;">DBI Total</th>
                                <th style="text-align:right;">Man Hours</th>
                                <th style="text-align:center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $totWork = 0; $totClosed = 0; $totOpen = 0;
                                $totPlan = 0; $totUnplan = 0;
                                $totWoCls = 0; $totDmiCls = 0; $totNsrdiCls = 0; $totCmlCls = 0; $totDbi = 0;
                                $totMh = 0;
                            @endphp
                            @forelse($summary['matrices']['consolidated'] as $idx => $row)
                                @php
                                    $totWork += $row['total_work'];
                                    $totClosed += $row['closed'];
                                    $totOpen += $row['open'];
                                    $totPlan += $row['planned'];
                                    $totUnplan += $row['unplanned'];
                                    $totWoCls += $row['wo_closed'];
                                    $totDmiCls += $row['dmi_closed'];
                                    $totNsrdiCls += $row['nsrdi_closed'];
                                    $totCmlCls += $row['cml_closed'];
                                    $totDbi += $row['dbi_count'];
                                    $totMh += $row['man_hours'];
                                @endphp
                                <tr style="{{ ! $row['is_active'] ? 'opacity:0.4;' : '' }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:0.4rem;">
                                            <strong style="color:var(--cbm-text, #f8fafc); font-size:0.9rem;">{{ $row['station'] }}</strong>
                                            <span style="font-size:0.72rem; color:var(--cbm-text-muted, #94a3b8);">{{ Str::limit($row['station_name'], 15) }}</span>
                                        </div>
                                    </td>
                                    <td style="text-align:right; font-weight:800; color:var(--cbm-text, #f8fafc);">
                                        {{ number_format($row['total_work']) }}
                                    </td>
                                    <td style="text-align:right; color:var(--cbm-text); font-weight:700;">
                                        {{ number_format($row['closed']) }}
                                    </td>
                                    <td style="text-align:right; color:{{ $row['open'] > 0 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-text-muted)' }};">
                                        {{ number_format($row['open']) }}
                                    </td>
                                    <td style="text-align:center;">
                                        <span class="badge-chip {{ $row['achievement_rate'] >= 80 ? 'badge-chip-green' : ($row['achievement_rate'] >= 50 ? 'badge-chip-amber' : 'badge-chip-red') }}">
                                            {{ $row['achievement_rate'] }}%
                                        </span>
                                    </td>
                                    <td style="text-align:right; color:var(--cbm-text);">
                                        {{ number_format($row['planned']) }}
                                    </td>
                                    <td style="text-align:right; color:var(--cbm-text-muted);">
                                        {{ number_format($row['unplanned']) }}
                                    </td>
                                    <td style="text-align:center; color:var(--cbm-text); font-weight:600;">
                                        {{ $row['matching_rate'] }}%
                                    </td>
                                    <td style="text-align:right;">{{ $row['wo_closed'] }}</td>
                                    <td style="text-align:right;">{{ $row['dmi_closed'] }}</td>
                                    <td style="text-align:right;">{{ $row['nsrdi_closed'] }}</td>
                                    <td style="text-align:right;">{{ $row['cml_closed'] }}</td>
                                    <td style="text-align:right; font-weight:700; color:var(--cbm-text);">
                                        {{ $row['dbi_count'] }}
                                    </td>
                                    <td style="text-align:right; font-weight:700;">
                                        {{ number_format($row['man_hours'], 1) }}h
                                    </td>
                                    <td style="text-align:center;">
                                        @if($row['achievement_rate'] >= 80 && $row['matching_rate'] >= 50)
                                            <span class="badge-chip badge-chip-green">Achieved</span>
                                        @elseif($row['total_work'] > 0)
                                            <span class="badge-chip badge-chip-amber">In Progress</span>
                                        @else
                                            <span class="badge-chip" style="background:rgba(255,255,255,0.05); color:var(--cbm-text-muted, #94a3b8);">No Work</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="16" style="text-align:center; padding:2rem; color:var(--cbm-text-muted, #94a3b8);">
                                        Tidak ada data laporan produksi untuk filter dan rentang tanggal ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(!empty($summary['matrices']['consolidated']))
                            <tfoot>
                                <tr>
                                    <td colspan="2" style="text-align:center;">TOTAL NASIONAL</td>
                                    <td style="text-align:right; color:var(--cbm-text); font-weight:800;">{{ number_format($totWork) }}</td>
                                    <td style="text-align:right; color:var(--cbm-text);">{{ number_format($totClosed) }}</td>
                                    <td style="text-align:right; color:var(--cbm-text);">{{ number_format($totOpen) }}</td>
                                    <td style="text-align:center; color:var(--cbm-text);">
                                        {{ $totWork > 0 ? round(($totClosed / $totWork) * 100) : 100 }}%
                                    </td>
                                    <td style="text-align:right; color:var(--cbm-text);">{{ number_format($totPlan) }}</td>
                                    <td style="text-align:right; color:var(--cbm-text);">{{ number_format($totUnplan) }}</td>
                                    <td style="text-align:center; color:var(--cbm-text);">
                                        {{ ($totPlan + $totUnplan) > 0 ? round(($totPlan / ($totPlan + $totUnplan)) * 100) : 100 }}%
                                    </td>
                                    <td style="text-align:right;">{{ number_format($totWoCls) }}</td>
                                    <td style="text-align:right;">{{ number_format($totDmiCls) }}</td>
                                    <td style="text-align:right;">{{ number_format($totNsrdiCls) }}</td>
                                    <td style="text-align:right;">{{ number_format($totCmlCls) }}</td>
                                    <td style="text-align:right; color:var(--cbm-text);">{{ number_format($totDbi) }}</td>
                                    <td style="text-align:right; color:var(--cbm-text);">{{ number_format($totMh, 1) }}h</td>
                                    <td style="text-align:center;">&bull;</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        @endif

        {{-- ======================================================== --}}
        {{-- TAB 2: WO                                                --}}
        {{-- ======================================================== --}}
        @if($activeTab === 'wo')
            {{-- WO Stat Cards --}}
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1.25rem; margin-bottom:1.5rem;">
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Total WO</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ number_format($summary['streams']['wo']['total']) }}
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        R01 / Cabin WO
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">WO Closed (Achieved)</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ number_format($summary['streams']['wo']['closed']) }}
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Achievement Rate: <strong>{{ $summary['streams']['wo']['rate'] }}%</strong>
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">WO Open (Pending)</span>
                    <div style="font-size:2rem; font-weight:800; color:{{ $summary['streams']['wo']['open'] > 0 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-text-muted)' }}; margin-top:0.25rem;">
                        {{ number_format($summary['streams']['wo']['open']) }}
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Dalam penanganan teknisi
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Matching DJA vs Unplanned</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ $summary['streams']['wo']['matching_rate'] }}%
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Planned: <strong>{{ $summary['streams']['wo']['planned'] }}</strong> &bull; Unplanned: <strong>{{ $summary['streams']['wo']['unplanned'] }}</strong>
                    </div>
                </div>
            </div>

            {{-- WO Station Matrix Table --}}
            <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.85rem; overflow:hidden; margin-bottom:1.5rem;">
                <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,0.08));">
                    <h3 style="font-size:1.05rem; font-weight:800; margin:0; color:var(--cbm-text, #f8fafc);">
                        WO Station Pivot
                    </h3>
                </div>
                <div style="overflow-x:auto;">
                    <table class="data-table-v2">
                        <thead>
                            <tr>
                                <th>Station</th>
                                <th style="text-align:right;">Total WO</th>
                                <th style="text-align:right;">Closed</th>
                                <th style="text-align:right;">Open</th>
                                <th style="text-align:center;">Achiev %</th>
                                <th style="text-align:right;">DJA Planned</th>
                                <th style="text-align:right;">Unplanned</th>
                                <th style="text-align:center;">Matching %</th>
                                <th style="text-align:right;">Man Hours</th>
                                <th style="text-align:center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($summary['matrices']['wo'] as $row)
                                <tr>
                                    <td>
                                        <strong>{{ $row['station'] }}</strong>
                                        <span style="font-size:0.72rem; color:var(--cbm-text-muted, #94a3b8);">{{ Str::limit($row['station_name'], 20) }}</span>
                                    </td>
                                    <td style="text-align:right; font-weight:800;">{{ $row['total'] }}</td>
                                    <td style="text-align:right; color:var(--cbm-text); font-weight:700;">{{ $row['closed'] }}</td>
                                    <td style="text-align:right; color:{{ $row['open'] > 0 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-text-muted)' }};">{{ $row['open'] }}</td>
                                    <td style="text-align:center;">
                                        <span class="badge-chip {{ $row['achievement_rate'] >= 80 ? 'badge-chip-green' : 'badge-chip-amber' }}">{{ $row['achievement_rate'] }}%</span>
                                    </td>
                                    <td style="text-align:right; color:var(--cbm-text);">{{ $row['planned'] }}</td>
                                    <td style="text-align:right;">{{ $row['unplanned'] }}</td>
                                    <td style="text-align:center; color:var(--cbm-text); font-weight:600;">
                                        {{ $row['matching_rate'] }}%
                                    </td>
                                    <td style="text-align:right; font-weight:700;">{{ number_format($row['man_hours'], 1) }}h</td>
                                    <td style="text-align:center;">
                                        @if($row['achievement_rate'] >= 80)
                                            <span class="badge-chip badge-chip-green">Achieved</span>
                                        @else
                                            <span class="badge-chip badge-chip-amber">Not Achieved</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="10" style="text-align:center; padding:2rem;">Tidak ada WO pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Recent WO Drilldown --}}
            @if(!empty($summary['drilldown']['wo']))
            <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.85rem; overflow:hidden;">
                <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,0.08));">
                    <h3 style="font-size:1.05rem; font-weight:800; margin:0; color:var(--cbm-text, #f8fafc);">
                        Recent WO Tasks
                    </h3>
                </div>
                <div style="overflow-x:auto;">
                    <table class="data-table-v2">
                        <thead>
                            <tr>
                                <th>No WO / Doc</th>
                                <th>A/C Reg</th>
                                <th>Station</th>
                                <th>DATE</th>
                                <th style="text-align:center;">Status</th>
                                <th style="text-align:center;">DJA Link</th>
                                <th>Deskripsi Task</th>
                                <th style="text-align:right;">Man Hours</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($summary['drilldown']['wo'] as $item)
                                <tr>
                                    <td><strong style="color:var(--cbm-text);">{{ $item['task_id'] }}</strong></td>
                                    <td><strong>{{ $item['reg'] }}</strong></td>
                                    <td>{{ $item['station'] }}</td>
                                    <td>{{ $item['date'] }}</td>
                                    <td style="text-align:center;">
                                        <span class="badge-chip {{ $item['status'] === 'Closed' ? 'badge-chip-green' : 'badge-chip-amber' }}">
                                            {{ $item['status'] }}
                                        </span>
                                    </td>
                                    <td style="text-align:center;">
                                        <span class="badge-chip {{ $item['is_planned'] ? 'badge-chip-blue' : 'badge-chip-amber' }}">
                                            {{ $item['matching_label'] }}
                                        </span>
                                    </td>
                                    <td style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); max-width:350px;">
                                        {{ Str::limit($item['description'], 70) }}
                                    </td>
                                    <td style="text-align:right; font-weight:700;">
                                        {{ $item['man_hours'] ? number_format($item['man_hours'], 1).'h' : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        @endif

        {{-- ======================================================== --}}
        {{-- TAB 3: DMI                                                --}}
        {{-- ======================================================== --}}
        @if($activeTab === 'dmi')
            {{-- DMI Stat Cards --}}
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1.25rem; margin-bottom:1.5rem;">
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Total DMI</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ number_format($summary['streams']['dmi']['total']) }}
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        R01 / Cabin DMI
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">DMI Closed (Achieved)</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ number_format($summary['streams']['dmi']['closed']) }}
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Achievement Rate: <strong>{{ $summary['streams']['dmi']['rate'] }}%</strong>
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">DMI Open (Holding)</span>
                    <div style="font-size:2rem; font-weight:800; color:{{ $summary['streams']['dmi']['open'] > 0 ? 'var(--cbm-status-danger-text)' : 'var(--cbm-text-muted)' }}; margin-top:0.25rem;">
                        {{ number_format($summary['streams']['dmi']['open']) }}
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Butuh Part / Tindak Lanjut
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Matching DJA vs Unplanned</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ $summary['streams']['dmi']['matching_rate'] }}%
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Planned: <strong>{{ $summary['streams']['dmi']['planned'] }}</strong> &bull; Unplanned: <strong>{{ $summary['streams']['dmi']['unplanned'] }}</strong>
                    </div>
                </div>
            </div>

            {{-- DMI Station Matrix Table --}}
            <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.85rem; overflow:hidden; margin-bottom:1.5rem;">
                <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,0.08));">
                    <h3 style="font-size:1.05rem; font-weight:800; margin:0; color:var(--cbm-text, #f8fafc);">
                        DMI Station Pivot
                    </h3>
                </div>
                <div style="overflow-x:auto;">
                    <table class="data-table-v2">
                        <thead>
                            <tr>
                                <th>Station</th>
                                <th style="text-align:right;">Total DMI</th>
                                <th style="text-align:right;">Closed</th>
                                <th style="text-align:right;">Open</th>
                                <th style="text-align:center;">Achiev %</th>
                                <th style="text-align:right;">DJA Planned</th>
                                <th style="text-align:right;">Unplanned</th>
                                <th style="text-align:center;">Matching %</th>
                                <th style="text-align:center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($summary['matrices']['dmi'] as $row)
                                <tr>
                                    <td>
                                        <strong>{{ $row['station'] }}</strong>
                                        <span style="font-size:0.72rem; color:var(--cbm-text-muted, #94a3b8);">{{ Str::limit($row['station_name'], 20) }}</span>
                                    </td>
                                    <td style="text-align:right; font-weight:800;">{{ $row['total'] }}</td>
                                    <td style="text-align:right; color:var(--cbm-text); font-weight:700;">{{ $row['closed'] }}</td>
                                    <td style="text-align:right; color:{{ $row['open'] > 0 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-text-muted)' }};">{{ $row['open'] }}</td>
                                    <td style="text-align:center;">
                                        <span class="badge-chip {{ $row['achievement_rate'] >= 80 ? 'badge-chip-green' : 'badge-chip-amber' }}">{{ $row['achievement_rate'] }}%</span>
                                    </td>
                                    <td style="text-align:right; color:var(--cbm-text);">{{ $row['planned'] }}</td>
                                    <td style="text-align:right;">{{ $row['unplanned'] }}</td>
                                    <td style="text-align:center; color:var(--cbm-text); font-weight:600;">
                                        {{ $row['matching_rate'] }}%
                                    </td>
                                    <td style="text-align:center;">
                                        @if($row['achievement_rate'] >= 80)
                                            <span class="badge-chip badge-chip-green">Achieved</span>
                                        @else
                                            <span class="badge-chip badge-chip-amber">Not Achieved</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" style="text-align:center; padding:2rem;">Tidak ada DMI pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Recent DMI Drilldown --}}
            @if(!empty($summary['drilldown']['dmi']))
            <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.85rem; overflow:hidden;">
                <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,0.08));">
                    <h3 style="font-size:1.05rem; font-weight:800; margin:0; color:var(--cbm-text, #f8fafc);">
                        Recent DMI Tasks
                    </h3>
                </div>
                <div style="overflow-x:auto;">
                    <table class="data-table-v2">
                        <thead>
                            <tr>
                                <th>No DMI / Doc</th>
                                <th>A/C Reg</th>
                                <th>Station</th>
                                <th>DATE</th>
                                <th style="text-align:center;">Status</th>
                                <th style="text-align:center;">DJA Link</th>
                                <th>CATEGORY</th>
                                <th>Deskripsi Defect</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($summary['drilldown']['dmi'] as $item)
                                <tr>
                                    <td><strong style="color:var(--cbm-text);">{{ $item['task_id'] }}</strong></td>
                                    <td><strong>{{ $item['reg'] }}</strong></td>
                                    <td>{{ $item['station'] }}</td>
                                    <td>{{ $item['date'] }}</td>
                                    <td style="text-align:center;">
                                        <span class="badge-chip {{ $item['status'] === 'Closed' ? 'badge-chip-green' : 'badge-chip-amber' }}">
                                            {{ $item['status'] }}
                                        </span>
                                    </td>
                                    <td style="text-align:center;">
                                        <span class="badge-chip {{ $item['is_planned'] ? 'badge-chip-blue' : 'badge-chip-amber' }}">
                                            {{ $item['matching_label'] }}
                                        </span>
                                    </td>
                                    <td>{{ $item['category'] ?? '-' }}</td>
                                    <td style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); max-width:350px;">
                                        {{ Str::limit($item['description'], 70) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        @endif

        {{-- ======================================================== --}}
        {{-- TAB 4: NSRDI (AOC / NSRDI)                                --}}
        {{-- ======================================================== --}}
        @if($activeTab === 'nsrdi')
            {{-- NSRDI Stat Cards --}}
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1.25rem; margin-bottom:1.5rem;">
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Total NSRDI</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ number_format($summary['streams']['nsrdi']['total']) }}
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Target Periode: <strong>{{ $summary['streams']['nsrdi']['target_period'] }}</strong>
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">NSRDI Closed (Achieved)</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ number_format($summary['streams']['nsrdi']['closed']) }}
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Achievement Rate: <strong>{{ $summary['streams']['nsrdi']['rate'] }}%</strong>
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Target Achiev %</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ $summary['streams']['nsrdi']['target_achievement'] }}%
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Target {{ $summary['capacity']['daily_target'] }}/hari x {{ $summary['meta']['days_count'] }} hari
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Matching DJA vs Unplanned</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ $summary['streams']['nsrdi']['matching_rate'] }}%
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Planned: <strong>{{ $summary['streams']['nsrdi']['planned'] }}</strong> &bull; Unplanned: <strong>{{ $summary['streams']['nsrdi']['unplanned'] }}</strong>
                    </div>
                </div>
            </div>

            {{-- NSRDI Station Matrix Table --}}
            <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.85rem; overflow:hidden; margin-bottom:1.5rem;">
                <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,0.08));">
                    <h3 style="font-size:1.05rem; font-weight:800; margin:0; color:var(--cbm-text, #f8fafc);">
                        NSRDI Station Pivot
                    </h3>
                </div>
                <div style="overflow-x:auto;">
                    <table class="data-table-v2">
                        <thead>
                            <tr>
                                <th>Station</th>
                                <th style="text-align:right;">Total NSRDI</th>
                                <th style="text-align:right;">Closed</th>
                                <th style="text-align:right;">Open</th>
                                <th style="text-align:center;">Achiev %</th>
                                <th style="text-align:right;">DJA Planned</th>
                                <th style="text-align:right;">Unplanned</th>
                                <th style="text-align:center;">Matching %</th>
                                <th style="text-align:right;">Target</th>
                                <th style="text-align:center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($summary['matrices']['nsrdi'] as $row)
                                <tr>
                                    <td>
                                        <strong>{{ $row['station'] }}</strong>
                                        <span style="font-size:0.72rem; color:var(--cbm-text-muted, #94a3b8);">{{ Str::limit($row['station_name'], 20) }}</span>
                                    </td>
                                    <td style="text-align:right; font-weight:800;">{{ $row['total'] }}</td>
                                    <td style="text-align:right; color:var(--cbm-text); font-weight:700;">{{ $row['closed'] }}</td>
                                    <td style="text-align:right; color:{{ $row['open'] > 0 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-text-muted)' }};">{{ $row['open'] }}</td>
                                    <td style="text-align:center;">
                                        <span class="badge-chip {{ $row['achievement_rate'] >= 80 ? 'badge-chip-green' : 'badge-chip-amber' }}">{{ $row['achievement_rate'] }}%</span>
                                    </td>
                                    <td style="text-align:right; color:var(--cbm-text);">{{ $row['planned'] }}</td>
                                    <td style="text-align:right;">{{ $row['unplanned'] }}</td>
                                    <td style="text-align:center; color:var(--cbm-text); font-weight:600;">
                                        {{ $row['matching_rate'] }}%
                                    </td>
                                    <td style="text-align:right;">{{ $row['target'] }}</td>
                                    <td style="text-align:center;">
                                        @if($row['achievement_rate'] >= 80)
                                            <span class="badge-chip badge-chip-green">Achieved</span>
                                        @else
                                            <span class="badge-chip badge-chip-amber">Not Achieved</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="10" style="text-align:center; padding:2rem;">Tidak ada NSRDI pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Recent NSRDI Drilldown --}}
            @if(!empty($summary['drilldown']['nsrdi']))
            <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.85rem; overflow:hidden;">
                <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,0.08));">
                    <h3 style="font-size:1.05rem; font-weight:800; margin:0; color:var(--cbm-text, #f8fafc);">
                        Recent NSRDI Tasks
                    </h3>
                </div>
                <div style="overflow-x:auto;">
                    <table class="data-table-v2">
                        <thead>
                            <tr>
                                <th>No NSRDI / Doc</th>
                                <th>A/C Reg</th>
                                <th>Station</th>
                                <th>DATE</th>
                                <th style="text-align:center;">Status</th>
                                <th style="text-align:center;">DJA Link</th>
                                <th>Work Group</th>
                                <th>Deskripsi Finding</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($summary['drilldown']['nsrdi'] as $item)
                                <tr>
                                    <td><strong style="color:var(--cbm-text);">{{ $item['task_id'] }}</strong></td>
                                    <td><strong>{{ $item['reg'] }}</strong></td>
                                    <td>{{ $item['station'] }}</td>
                                    <td>{{ $item['date'] }}</td>
                                    <td style="text-align:center;">
                                        <span class="badge-chip {{ $item['status'] === 'Closed' ? 'badge-chip-green' : 'badge-chip-amber' }}">
                                            {{ $item['status'] }}
                                        </span>
                                    </td>
                                    <td style="text-align:center;">
                                        <span class="badge-chip {{ $item['is_planned'] ? 'badge-chip-blue' : 'badge-chip-amber' }}">
                                            {{ $item['matching_label'] }}
                                        </span>
                                    </td>
                                    <td>{{ $item['work_group'] ?? '-' }}</td>
                                    <td style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); max-width:350px;">
                                        {{ Str::limit($item['description'], 70) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        @endif

        {{-- ======================================================== --}}
        {{-- TAB 5: CML                                               --}}
        {{-- ======================================================== --}}
        @if($activeTab === 'cml')
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1.25rem; margin-bottom:1.5rem;">
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Total CML</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ number_format($summary['streams']['cml']['total']) }}
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Cabin Maintenance Log (CML)
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">CML Closed</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ number_format($summary['streams']['cml']['closed']) }}
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Achievement Rate: <strong>{{ $summary['streams']['cml']['rate'] }}%</strong>
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">CML Open</span>
                    <div style="font-size:2rem; font-weight:800; color:{{ $summary['streams']['cml']['open'] > 0 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-text-muted)' }}; margin-top:0.25rem;">
                        {{ number_format($summary['streams']['cml']['open']) }}
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Defect masih terbuka
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Total Man Hours CML</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ number_format($summary['streams']['cml']['man_hours'], 1) }}h
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Durasi task terverifikasi
                    </div>
                </div>
            </div>

            <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.85rem; overflow:hidden;">
                <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,0.08));">
                    <h3 style="font-size:1.05rem; font-weight:800; margin:0; color:var(--cbm-text, #f8fafc);">
                        CML Station Pivot
                    </h3>
                </div>
                <div style="overflow-x:auto;">
                    <table class="data-table-v2">
                        <thead>
                            <tr>
                                <th>Station</th>
                                <th style="text-align:right;">Total CML</th>
                                <th style="text-align:right;">Closed</th>
                                <th style="text-align:right;">Open</th>
                                <th style="text-align:center;">Achiev %</th>
                                <th style="text-align:right;">Man Hours</th>
                                <th style="text-align:center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($summary['matrices']['cml'] as $row)
                                <tr>
                                    <td>
                                        <strong>{{ $row['station'] }}</strong>
                                        <span style="font-size:0.72rem; color:var(--cbm-text-muted, #94a3b8);">{{ Str::limit($row['station_name'], 20) }}</span>
                                    </td>
                                    <td style="text-align:right; font-weight:800;">{{ $row['total'] }}</td>
                                    <td style="text-align:right; color:var(--cbm-text); font-weight:700;">{{ $row['closed'] }}</td>
                                    <td style="text-align:right; color:{{ $row['open'] > 0 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-text-muted)' }};">{{ $row['open'] }}</td>
                                    <td style="text-align:center;">
                                        <span class="badge-chip {{ $row['achievement_rate'] >= 80 ? 'badge-chip-green' : 'badge-chip-amber' }}">{{ $row['achievement_rate'] }}%</span>
                                    </td>
                                    <td style="text-align:right; font-weight:700;">{{ number_format($row['man_hours'], 1) }}h</td>
                                    <td style="text-align:center;">
                                        @if($row['achievement_rate'] >= 80)
                                            <span class="badge-chip badge-chip-green">Achieved</span>
                                        @else
                                            <span class="badge-chip badge-chip-amber">Not Achieved</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" style="text-align:center; padding:2rem;">Tidak ada CML pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- ======================================================== --}}
        {{-- TAB 6: DBI                                                --}}
        {{-- ======================================================== --}}
        @if($activeTab === 'dbi')
            {{-- DBI Overview Banner --}}
            <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.85rem; padding:1.25rem; margin-bottom:1.5rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
                <div>
                    <span class="badge-chip badge-chip-blue" style="margin-bottom:0.35rem;">
                        DBI
                    </span>
                    <h2 style="font-size:1.5rem; font-weight:800; color:var(--cbm-text, #f8fafc); margin:0.25rem 0 0.2rem 0;">
                        Total {{ number_format($summary['streams']['dbi']['total']) }} DBI Completed Across {{ count($summary['matrices']['dbi']) }} Stations
                    </h2>
                    <p style="font-size:0.82rem; color:var(--cbm-text-muted, #94a3b8); margin:0;">
                        Ringkasan operasional beautification check per station aktif.
                    </p>
                </div>
                <div style="display:flex; gap:0.75rem;">
                    <div style="text-align:center; padding:0.5rem 1rem; background:var(--cbm-bg-subtle, rgba(148,163,184,0.1)); border-radius:0.5rem;">
                        <span style="font-size:0.72rem; color:var(--cbm-text-muted, #94a3b8);">Total DBI</span>
                        <div style="font-size:1.4rem; font-weight:800; color:var(--cbm-text); font-variant-numeric:tabular-nums;">{{ number_format($summary['streams']['dbi']['total']) }}</div>
                    </div>
                    <div style="text-align:center; padding:0.5rem 1rem; background:var(--cbm-bg-subtle, rgba(148,163,184,0.1)); border-radius:0.5rem;">
                        <span style="font-size:0.72rem; color:var(--cbm-text-muted, #94a3b8);">Active Stations</span>
                        <div style="font-size:1.4rem; font-weight:800; color:var(--cbm-text); font-variant-numeric:tabular-nums;">{{ count($summary['matrices']['dbi']) }} STA</div>
                    </div>
                    <div style="text-align:center; padding:0.5rem 1rem; background:var(--cbm-bg-subtle, rgba(148,163,184,0.1)); border-radius:0.5rem;">
                        <span style="font-size:0.72rem; color:var(--cbm-text-muted, #94a3b8);">Closed Rate</span>
                        <div style="font-size:1.4rem; font-weight:800; color:var(--cbm-text); font-variant-numeric:tabular-nums;">{{ $summary['streams']['dbi']['rate'] }}%</div>
                    </div>
                </div>
            </div>

            {{-- DBI Station Matrix Table --}}
            <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.85rem; overflow:hidden; margin-bottom:1.5rem;">
                <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="font-size:1.05rem; font-weight:800; margin:0; color:var(--cbm-text, #f8fafc);">
                        DBI Station Distribution
                    </h3>
                    <span style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8);">
                        Diurutkan dari station dengan DBI terbanyak
                    </span>
                </div>
                <div style="overflow-x:auto;">
                    <table class="data-table-v2">
                        <thead>
                            <tr>
                                <th style="width:50px;">Rank</th>
                                <th>Station</th>
                                <th>AIRPORT NAME</th>
                                <th style="text-align:right;">Total DBI Dilakukan</th>
                                <th style="text-align:right;">Closed</th>
                                <th style="text-align:center;">Kontribusi Nasional</th>
                                <th style="text-align:right;">Man Hours</th>
                                <th style="text-align:center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $dbiNationalTotal = max(1, $summary['streams']['dbi']['total']);
                            @endphp
                            @forelse($summary['matrices']['dbi'] as $idx => $row)
                                @php
                                    $pct = round(($row['total_dbi'] / $dbiNationalTotal) * 100, 1);
                                @endphp
                                <tr>
                                    <td style="font-weight:700; color:var(--cbm-text-muted); font-variant-numeric:tabular-nums;">
                                        #{{ $loop->iteration }}
                                    </td>
                                    <td><strong style="font-size:0.95rem; color:var(--cbm-text);">{{ $row['station'] }}</strong></td>
                                    <td>{{ $row['station_name'] }}</td>
                                    <td style="text-align:right; font-weight:800; font-size:1rem; color:var(--cbm-text, #f8fafc);">
                                        {{ number_format($row['total_dbi']) }}
                                    </td>
                                    <td style="text-align:right; color:var(--cbm-text); font-weight:700;">
                                        {{ number_format($row['closed']) }}
                                    </td>
                                    <td style="text-align:center;">
                                        <div style="display:flex; align-items:center; justify-content:center; gap:0.4rem;">
                                            <div style="width:60px; height:6px; background:var(--cbm-bg-subtle, rgba(148,163,184,0.14)); border-radius:999px; overflow:hidden;">
                                                <div style="width:{{ min(100, $pct * 2.5) }}%; height:100%; background:var(--cbm-blue, #365CF5); border-radius:999px;"></div>
                                            </div>
                                            <span style="font-size:0.75rem; font-weight:700;">{{ $pct }}%</span>
                                        </div>
                                    </td>
                                    <td style="text-align:right; font-weight:700;">
                                        {{ number_format($row['man_hours'], 1) }}h
                                    </td>
                                    <td style="text-align:center;">
                                        <span class="badge-chip badge-chip-green">Active DBI</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" style="text-align:center; padding:2rem;">Tidak ada catatan DBI pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                        @if(!empty($summary['matrices']['dbi']))
                            <tfoot>
                                <tr>
                                    <td colspan="3" style="text-align:center;">TOTAL NASIONAL DBI</td>
                                    <td style="text-align:right; color:var(--cbm-text); font-size:1rem;">{{ number_format($summary['streams']['dbi']['total']) }}</td>
                                    <td style="text-align:right; color:var(--cbm-text);">{{ number_format($summary['streams']['dbi']['closed']) }}</td>
                                    <td style="text-align:center; color:var(--cbm-text); font-weight:800;">100%</td>
                                    <td style="text-align:right; color:var(--cbm-text);">{{ number_format($summary['streams']['dbi']['man_hours'], 1) }}h</td>
                                    <td style="text-align:center;">&bull;</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            {{-- Recent DBI Drilldown --}}
            @if(!empty($summary['drilldown']['dbi']))
            <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.85rem; overflow:hidden;">
                <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,0.08));">
                    <h3 style="font-size:1.05rem; font-weight:800; margin:0; color:var(--cbm-text, #f8fafc);">
                        Recent Beautification Tasks
                    </h3>
                </div>
                <div style="overflow-x:auto;">
                    <table class="data-table-v2">
                        <thead>
                            <tr>
                                <th>No Doc / CML</th>
                                <th>A/C Reg</th>
                                <th>Station</th>
                                <th>DATE</th>
                                <th style="text-align:center;">Status</th>
                                <th>Action Taken</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($summary['drilldown']['dbi'] as $item)
                                <tr>
                                    <td><strong style="color:var(--cbm-text);">{{ $item['task_id'] }}</strong></td>
                                    <td><strong>{{ $item['reg'] }}</strong></td>
                                    <td>{{ $item['station'] }}</td>
                                    <td>{{ $item['date'] }}</td>
                                    <td style="text-align:center;">
                                        <span class="badge-chip badge-chip-green">{{ $item['status'] }}</span>
                                    </td>
                                    <td style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); max-width:400px;">
                                        {{ $item['description'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        @endif

        {{-- ======================================================== --}}
        {{-- TAB 7: MAN HOURS ANALYSIS                                --}}
        {{-- ======================================================== --}}
        @if($activeTab === 'manhours')
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1.25rem; margin-bottom:1.5rem;">
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Total Man Hours Produksi</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ number_format($summary['consolidated']['total_man_hours'], 1) }}h
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Gabungan WO, CML, &amp; DBI
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Man Hours WO</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ number_format($summary['streams']['wo']['man_hours'], 1) }}h
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        WO Maintenance
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Man Hours CML</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ number_format($summary['streams']['cml']['man_hours'], 1) }}h
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Cabin Log Repairs
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Man Hours DBI</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ number_format($summary['streams']['dbi']['man_hours'], 1) }}h
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Beautification Checks
                    </div>
                </div>
            </div>

            <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.85rem; overflow:hidden;">
                <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,0.08));">
                    <h3 style="font-size:1.05rem; font-weight:800; margin:0; color:var(--cbm-text, #f8fafc);">
                        Station Man Hours Distribution
                    </h3>
                </div>
                <div style="overflow-x:auto;">
                    <table class="data-table-v2">
                        <thead>
                            <tr>
                                <th>Station</th>
                                <th>AIRPORT NAME</th>
                                <th style="text-align:right;">WO Man Hours</th>
                                <th style="text-align:right;">CML Man Hours</th>
                                <th style="text-align:right;">DBI Man Hours</th>
                                <th style="text-align:right;">Total Man Hours</th>
                                <th style="text-align:center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($summary['matrices']['consolidated'] as $row)
                                @if($row['man_hours'] > 0)
                                    <tr>
                                        <td><strong>{{ $row['station'] }}</strong></td>
                                        <td>{{ $row['station_name'] }}</td>
                                        <td style="text-align:right;">{{ number_format($row['wo_man_hours'], 1) }}h</td>
                                        <td style="text-align:right;">{{ number_format($row['cml_man_hours'], 1) }}h</td>
                                        <td style="text-align:right;">{{ number_format($row['dbi_man_hours'], 1) }}h</td>
                                        <td style="text-align:right; font-weight:800; color:var(--cbm-text);">{{ number_format($row['man_hours'], 1) }}h</td>
                                        <td style="text-align:center;">
                                            <span class="badge-chip badge-chip-green">Productive</span>
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr><td colspan="7" style="text-align:center; padding:2rem;">Tidak ada jam kerja tercatat.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- ======================================================== --}}
        {{-- TAB 8: CAPACITY & MATCHING MATRIX                         --}}
        {{-- ======================================================== --}}
        @if($activeTab === 'capacity')
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1.25rem; margin-bottom:1.5rem;">
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Target Harian Nasional</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ $summary['capacity']['daily_target'] }}
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        NSRDI target per hari
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Target Periode ({{ $summary['meta']['days_count'] }} Hari)</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ number_format($summary['capacity']['target_period']) }}
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Target kumulatif periode
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Target Achievement</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ $summary['capacity']['target_achievement'] }}%
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        NSRDI Closed vs Target
                    </div>
                </div>
                <div class="kpi-card-v2">
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted, #94a3b8);">Overall Matching Rate</span>
                    <div style="font-size:2rem; font-weight:800; color:var(--cbm-text); margin-top:0.25rem;">
                        {{ $summary['consolidated']['matching_rate'] }}%
                    </div>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted, #94a3b8); margin-top:0.35rem;">
                        Planned DJA vs Unplanned
                    </div>
                </div>
            </div>

            <div style="background:var(--cbm-card-bg, #222127); border:1px solid var(--cbm-card-border, rgba(255,255,255,0.08)); border-radius:0.85rem; overflow:hidden;">
                <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,0.08));">
                    <h3 style="font-size:1.05rem; font-weight:800; margin:0; color:var(--cbm-text, #f8fafc);">
                        Station Capacity vs Production Matrix
                    </h3>
                </div>
                <div style="overflow-x:auto;">
                    <table class="data-table-v2">
                        <thead>
                            <tr>
                                <th>Station</th>
                                <th>AIRPORT NAME</th>
                                <th style="text-align:right;">Target NSRDI</th>
                                <th style="text-align:right;">Tech Siang</th>
                                <th style="text-align:right;">Tech Malam</th>
                                <th style="text-align:right;">Total Tech</th>
                                <th style="text-align:right;">Kapasitas RON</th>
                                <th style="text-align:right;">Aktual Closed</th>
                                <th style="text-align:center;">DJA Matching %</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($summary['matrices']['capacity'] as $row)
                                <tr>
                                    <td><strong>{{ $row['station'] }}</strong></td>
                                    <td>{{ $row['station_name'] }}</td>
                                    <td style="text-align:right; font-weight:700;">{{ $row['target_nsrdi'] }}</td>
                                    <td style="text-align:right;">{{ $row['tech_day'] }}</td>
                                    <td style="text-align:right;">{{ $row['tech_night'] }}</td>
                                    <td style="text-align:right; font-weight:700;">{{ $row['tech_total'] }}</td>
                                    <td style="text-align:right;">{{ $row['ron_capacity'] }}</td>
                                    <td style="text-align:right; color:var(--cbm-text); font-weight:700;">{{ $row['actual_closed'] }}</td>
                                    <td style="text-align:center; color:var(--cbm-text); font-weight:600;">
                                        {{ $row['matching_rate'] }}%
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" style="text-align:center; padding:2rem;">Tidak ada data kapasitas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>
