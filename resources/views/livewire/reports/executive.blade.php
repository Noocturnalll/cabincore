<div>
    {{-- Header --}}
    <div class="mod-header" style="margin-bottom:1.25rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-blue">Production Meeting</span>
            <h1 class="mod-title" style="display:flex;align-items:center;gap:.6rem;">
                Executive Production Meeting Dashboard
                <span style="font-size:.75rem;padding:.2rem .6rem;border-radius:999px;background:var(--cbm-status-info-bg);color:var(--cbm-status-info-text);font-weight:700;">
                    3 Pillars
                </span>
            </h1>
            <p class="mod-subtitle">
                Production output for Cabin Maintenance, Aircraft Painting, and Aircraft Cleaning AIEC from DJA data.
            </p>
        </div>
        <div class="mod-actions" style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;">
            {{-- 1-Click WhatsApp Report --}}
            <button type="button" wire:click="openWaModal" class="mod-btn-primary" style="background:var(--cbm-status-success);border-color:var(--cbm-status-success);color:#17161B;display:inline-flex;align-items:center;gap:.4rem;font-weight:800;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1.1rem;height:1.1rem;">
                    <path fill-rule="evenodd" d="M1.5 4.5a3 3 0 013-3h1.372c.86 0 1.61.586 1.819 1.42l1.105 4.423a1.875 1.875 0 01-.694 1.955l-1.293.97c-.135.101-.164.249-.126.352a11.285 11.285 0 006.697 6.697c.103.038.251.009.352-.126l.97-1.293a1.875 1.875 0 011.955-.694l4.423 1.105c.834.209 1.42.959 1.42 1.82V19.5a3 3 0 01-3 3h-2.25C8.552 22.5 1.5 15.448 1.5 6.75V4.5z" clip-rule="evenodd" />
                </svg>
                Send WhatsApp Report
            </button>

            {{-- Official PDF Export --}}
            <a href="{{ route('reports.executive.pdf', ['from' => $startDate, 'to' => $endDate, 'korhub' => $korhub, 'sta' => $station]) }}" target="_blank" class="mod-btn-outline" style="background:var(--cbm-status-info-bg);border-color:var(--cbm-blue);color:var(--cbm-status-info-text);text-decoration:none;display:inline-flex;align-items:center;gap:.4rem;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:1.1rem;height:1.1rem;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
                Export Official PDF
            </a>

            <button type="button" onclick="window.print()" class="mod-btn-outline" style="display:inline-flex;align-items:center;gap:.4rem;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:1.1rem;height:1.1rem;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.656l10.5 0z" />
                </svg>
                Print View
            </button>
            <a href="{{ route('reports.nsrdi-pivot') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none;display:inline-flex;align-items:center;gap:.4rem;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:1.1rem;height:1.1rem;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5" />
                </svg>
                NSRDI Pivot
            </a>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="mod-card" style="margin-bottom:1.25rem; padding:.85rem 1.15rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border);">
        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:.85rem;">
            {{-- Presets --}}
            <div style="display:flex; gap:.35rem; align-items:center; flex-wrap:wrap;">
                <span style="font-size:.78rem; font-weight:700; color:var(--cbm-text-muted); margin-right:.25rem;">Period:</span>
                <button type="button" wire:click="setPreset('today')" class="ch-tab {{ $periodPreset === 'today' ? 'on' : '' }}">Today</button>
                <button type="button" wire:click="setPreset('yesterday')" class="ch-tab {{ $periodPreset === 'yesterday' ? 'on' : '' }}">Yesterday</button>
                <button type="button" wire:click="setPreset('this_week')" class="ch-tab {{ $periodPreset === 'this_week' ? 'on' : '' }}">This Week</button>
                <button type="button" wire:click="setPreset('this_month')" class="ch-tab {{ $periodPreset === 'this_month' ? 'on' : '' }}">Month to Date</button>
            </div>

            {{-- Controls --}}
            <div style="display:flex; gap:.6rem; align-items:center; flex-wrap:wrap;">
                <div style="display:flex; align-items:center; gap:.35rem;">
                    <span style="font-size:.78rem; color:var(--cbm-text-muted);">Date Range:</span>
                    <input type="date" wire:model.live="startDate" style="font-size:.8rem; padding:.3rem .5rem; border-radius:.35rem; background:var(--cbm-input-bg); border:1px solid var(--cbm-input-border); color:var(--cbm-text);" />
                    <span style="font-size:.78rem; color:var(--cbm-text-muted);">&ndash;</span>
                    <input type="date" wire:model.live="endDate" style="font-size:.8rem; padding:.3rem .5rem; border-radius:.35rem; background:var(--cbm-input-bg); border:1px solid var(--cbm-input-border); color:var(--cbm-text);" />
                </div>

                @if($canSelectKorhub)
                    <div style="display:flex; align-items:center; gap:.35rem;">
                        <span style="font-size:.78rem; color:var(--cbm-text-muted);">Korhub:</span>
                        <select wire:model.live="korhub" style="font-size:.8rem; padding:.3rem .6rem; border-radius:.35rem; background:var(--cbm-input-bg); border:1px solid var(--cbm-input-border); color:var(--cbm-text);">
                            <option value="">All Korhub</option>
                            @foreach($korhubOptions as $kh)
                                <option value="{{ $kh }}">{{ $kh }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <span style="font-size:.75rem; font-weight:700; padding:.28rem .65rem; border-radius:999px; background:var(--cbm-status-info-bg); color:var(--cbm-status-info-text); border:1px solid var(--cbm-blue);">
                        Scope: {{ $scopeBadgeLabel }}
                    </span>
                @endif

                <div style="display:flex; align-items:center; gap:.35rem;">
                    <span style="font-size:.78rem; color:var(--cbm-text-muted);">Station:</span>
                    <select wire:model.live="station" style="font-size:.8rem; padding:.3rem .6rem; border-radius:.35rem; background:var(--cbm-input-bg); border:1px solid var(--cbm-input-border); color:var(--cbm-text);">
                        <option value="">{{ $canSelectKorhub && $korhub === '' ? 'All Stations' : 'All Stations · '.$scopeBadgeLabel }}</option>
                        @foreach($stations as $s)
                            <option value="{{ $s }}">{{ $s }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="button" wire:click="resetFilters" style="font-size:.78rem; padding:.3rem .6rem; border-radius:.35rem; background:transparent; border:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); cursor:pointer;">
                    Reset
                </button>
            </div>
        </div>
    </div>

    {{-- TOP KPI CARDS (3 PILAR + MAN HOURS) — FocusFlow Calibrated Bento Quartet --}}
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 15.5rem), 1fr)); gap:1rem; margin-bottom:1.5rem;">
        {{-- 1. CABIN MAINTENANCE (Hero Cobalt Blue Card + Lime Micro-Pill) --}}
        <div class="cbm-kpi-card mod-card-blue">
            <div class="cbm-kpi-header" style="display:flex; justify-content:space-between; align-items:center; gap:.5rem; position:relative; z-index:1;">
                <span class="cbm-kpi-label" style="color:rgba(255,255,255,.88);">Pillar 1: Cabin Maintenance</span>
                <span style="padding:.2rem .58rem; border-radius:999px; font-size:.73rem; font-weight:800; background:#E3FF3B; color:#17161B;">
                    {{ $report['kpis']['cbm']['rate'] }}% Rate
                </span>
            </div>
            <div class="cbm-kpi-value" style="display:flex; align-items:baseline; gap:.5rem; color:#FFFFFF; position:relative; z-index:1;">
                {{ number_format($report['kpis']['cbm']['closed']) }}
                <span style="font-size:.9rem; font-weight:600; color:rgba(255,255,255,.82);">/ {{ number_format($report['kpis']['cbm']['total']) }} Closed</span>
            </div>
            <div style="font-size:.78rem; color:rgba(255,255,255,.86); margin-top:.4rem; display:flex; justify-content:space-between; position:relative; z-index:1;">
                <span>Target: <strong style="color:#FFFFFF;">{{ number_format($report['kpis']['cbm']['target_period']) }}</strong> &middot; {{ $report['kpis']['cbm']['target_achievement'] }}%</span>
                <span>Open: <strong style="color:{{ $report['kpis']['cbm']['open'] > 0 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-lime)' }};">{{ number_format($report['kpis']['cbm']['open']) }}</strong></span>
            </div>
            <div class="cbm-kpi-sub" style="margin-top:.35rem; color:rgba(255,255,255,.8); position:relative; z-index:1;">
                Planned DJA: {{ $report['kpis']['cbm']['planned'] }} &bull; Unplanned: {{ $report['kpis']['cbm']['unplanned'] }}
            </div>
        </div>

        {{-- 2. AIRCRAFT PAINTING (Clean Neutral Bento Card) --}}
        <div class="cbm-kpi-card">
            <div class="cbm-kpi-header" style="display:flex; justify-content:space-between; align-items:center; gap:.5rem;">
                <span class="cbm-kpi-label">Pillar 2: Aircraft Painting</span>
                <span style="padding:.2rem .58rem; border-radius:999px; font-size:.73rem; font-weight:800; background:var(--cbm-status-info-bg); color:var(--cbm-status-info-text);">
                    {{ $report['kpis']['painting']['rate'] }}% Rate
                </span>
            </div>
            <div class="cbm-kpi-value" style="display:flex; align-items:baseline; gap:.5rem;">
                {{ number_format($report['kpis']['painting']['closed']) }}
                <span style="font-size:.9rem; font-weight:600; color:var(--cbm-text-muted);">/ {{ number_format($report['kpis']['painting']['total']) }} Closed</span>
            </div>
            <div style="font-size:.78rem; color:var(--cbm-text-muted); margin-top:.4rem; display:flex; justify-content:space-between;">
                <span>Open: <strong style="color:{{ $report['kpis']['painting']['open'] > 0 ? 'var(--cbm-status-danger)' : 'var(--cbm-status-success)' }};">{{ number_format($report['kpis']['painting']['open']) }} jobs</strong></span>
                <span>Planned: <strong>{{ $report['kpis']['painting']['planned'] }}</strong></span>
            </div>
            <div class="cbm-kpi-sub" style="margin-top:.35rem;">
                PPO &bull; Livery &bull; Exterior Placard &bull; Touch Up
            </div>
        </div>

        {{-- 3. AIRCRAFT CLEANING (Clean Neutral Bento Card + Lime/Emerald Micro-Pill) --}}
        <div class="cbm-kpi-card">
            <div class="cbm-kpi-header" style="display:flex; justify-content:space-between; align-items:center; gap:.5rem;">
                <span class="cbm-kpi-label">Pillar 3: Aircraft Cleaning</span>
                <span style="padding:.2rem .58rem; border-radius:999px; font-size:.73rem; font-weight:800; background:#E3FF3B; color:#17161B;">
                    {{ $report['kpis']['cleaning']['rate'] }}% Closed
                </span>
            </div>
            <div class="cbm-kpi-value" style="display:flex; align-items:baseline; gap:.5rem;">
                {{ number_format($report['kpis']['cleaning']['total']) }}
                <span style="font-size:.9rem; font-weight:600; color:var(--cbm-text-muted);">Activities</span>
            </div>
            <div style="font-size:.78rem; color:var(--cbm-text-muted); margin-top:.4rem; display:flex; justify-content:space-between;">
                <span>DCI: <strong>{{ $report['kpis']['cleaning']['dci'] }}</strong> &middot; Target {{ $report['kpis']['cleaning']['dci_target'] }}</span>
                <span>DCE: <strong>{{ $report['kpis']['cleaning']['dce'] }}</strong> &middot; Target {{ $report['kpis']['cleaning']['dce_target'] }}</span>
            </div>
            <div class="cbm-kpi-sub" style="margin-top:.35rem;">
                Transit: {{ number_format($report['kpis']['cleaning']['transit']) }} &bull; General: {{ number_format($report['kpis']['cleaning']['general']) }}
            </div>
        </div>

        {{-- 4. MAN HOURS & TOTAL RECORD (FocusFlow Soft Periwinkle Lavender Bento Card) --}}
        <div class="cbm-kpi-card mod-card-lavender">
            <div class="cbm-kpi-header" style="display:flex; justify-content:space-between; align-items:center; gap:.5rem;">
                <span class="cbm-kpi-label" style="color:var(--cbm-lavender-text);">Total Production Man-Hours</span>
                <div class="cbm-kpi-icon-badge" style="background:#E3FF3B; color:#17161B; border-radius:999px; width:1.95rem; height:1.95rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd"/></svg>
                </div>
            </div>
            <div class="cbm-kpi-value" style="display:flex; align-items:baseline; gap:.5rem;">
                {{ number_format($report['kpis']['man_hours'], 1) }}
                <span style="font-size:.9rem; font-weight:600; color:var(--cbm-text-muted);">MHRS</span>
            </div>
            <div style="font-size:.78rem; color:var(--cbm-text-muted); margin-top:.4rem;">
                Evaluation Period: <strong>{{ $report['period']['label'] }} &middot; {{ $report['period']['days'] }} days</strong>
            </div>
            <div class="cbm-kpi-sub" style="margin-top:.35rem;">
                Station Scope: <strong>{{ $report['station'] ?: 'All Active Stations' }}</strong>
            </div>
        </div>
    </div>

    {{-- PILLAR TABS NAV --}}
    <div class="ch-tabs" style="margin-bottom:1.25rem;">
        <button type="button" wire:click="setPillar('all')" class="ch-tab {{ $activePillar === 'all' ? 'on' : '' }}">
            All Pillars
        </button>
        <button type="button" wire:click="setPillar('cbm')" class="ch-tab {{ $activePillar === 'cbm' ? 'on' : '' }}">
            Pillar 1: Cabin Maintenance Matrix
        </button>
        <button type="button" wire:click="setPillar('painting')" class="ch-tab {{ $activePillar === 'painting' ? 'on' : '' }}">
            Pillar 2: Aircraft Painting Matrix
        </button>
        <button type="button" wire:click="setPillar('cleaning')" class="ch-tab {{ $activePillar === 'cleaning' ? 'on' : '' }}">
            Pillar 3: Aircraft Cleaning Hub &amp; Capability
        </button>
    </div>

    {{-- SECTION 1: CBM MATRIX --}}
    @if(in_array($activePillar, ['all', 'cbm'], true))
        <div class="mod-card" style="margin-bottom:1.5rem;">
            <div class="mod-card-header" style="flex-wrap:wrap; gap:.5rem;">
                <div>
                    <h3 class="mod-card-title">
                        Cabin Maintenance Production by Station
                    </h3>
                    <p class="mod-card-subtitle">
                        Verified WO, DMI, NSRDI, and CML tasks.
                    </p>
                </div>
                <span style="font-size:.75rem; padding:.25rem .6rem; border-radius:999px; background:var(--cbm-status-info-bg); color:var(--cbm-status-info-text); font-weight:700;">
                    Data Source: DJA &amp; Daily Report
                </span>
            </div>

            <div class="mod-table-wrap">
                <table class="mod-table mod-table-pivot" style="text-align:right;">
                    <thead>
                        <tr>
                            <th style="text-align:left;">Station</th>
                            <th style="text-align:left;">Korhub</th>
                            <th style="text-align:right;">NSRDI Cls/Tot</th>
                            <th style="text-align:right;">WO Cls/Tot</th>
                            <th style="text-align:right;">DMI Cls/Tot</th>
                            <th style="text-align:right;">CML Cls/Tot</th>
                            <th style="text-align:right; font-weight:800;">Total Production</th>
                            <th style="text-align:right;">Closed</th>
                            <th style="text-align:right;">Open</th>
                            <th style="text-align:right;">Closure Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report['matrices']['cbm_stations'] as $m)
                            <tr>
                                <td style="text-align:left; font-weight:700;">{{ $m['station'] }}</td>
                                <td style="text-align:left;">
                                    <span style="font-size:.7rem; font-weight:700; padding:.14rem .45rem; border-radius:.35rem; background:var(--cbm-bg-subtle, rgba(148,163,184,0.12)); color:var(--cbm-text-muted); border:1px solid var(--cbm-card-border);">
                                        {{ $m['korhub'] ?? '-' }}
                                    </span>
                                </td>
                                <td style="font-variant-numeric:tabular-nums;">{{ $m['nsrdi_closed'] }} / {{ $m['nsrdi'] }}</td>
                                <td style="font-variant-numeric:tabular-nums;">{{ $m['wo_closed'] }} / {{ $m['wo'] }}</td>
                                <td style="font-variant-numeric:tabular-nums;">{{ $m['dmi_closed'] }} / {{ $m['dmi'] }}</td>
                                <td style="font-variant-numeric:tabular-nums;">{{ $m['cml_closed'] }} / {{ $m['cml'] }}</td>
                                <td style="font-weight:800; color:var(--cbm-text); font-variant-numeric:tabular-nums;">{{ $m['total'] }}</td>
                                <td style="color:var(--cbm-text); font-weight:700; font-variant-numeric:tabular-nums;">{{ $m['closed'] }}</td>
                                <td style="color:{{ $m['open'] > 0 ? 'var(--cbm-status-danger-text)' : 'var(--cbm-text-muted)' }}; font-weight:700; font-variant-numeric:tabular-nums;">{{ $m['open'] }}</td>
                                <td>
                                    <span style="font-weight:700; padding:.2rem .55rem; border-radius:.375rem; font-size:.75rem; background:{{ $m['rate'] >= 80 ? 'var(--cbm-status-success-bg)' : 'var(--cbm-status-danger-bg)' }}; color:{{ $m['rate'] >= 80 ? 'var(--cbm-status-success-text)' : 'var(--cbm-status-danger-text)' }}; display:inline-block; font-variant-numeric:tabular-nums;">
                                        {{ $m['rate'] }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" style="text-align:center; padding:2.5rem 1rem; color:var(--cbm-text-muted);">
                                    No Cabin Maintenance activity recorded for this period.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(!empty($report['matrices']['cbm_stations']))
                        <tfoot>
                            <tr style="font-weight:800; border-top:2px solid var(--cbm-card-border); background:var(--cbm-bg-subtle);">
                                <td colspan="2" style="text-align:left;">System Total</td>
                                <td style="font-variant-numeric:tabular-nums;">{{ collect($report['matrices']['cbm_stations'])->sum('nsrdi_closed') }} / {{ collect($report['matrices']['cbm_stations'])->sum('nsrdi') }}</td>
                                <td style="font-variant-numeric:tabular-nums;">{{ collect($report['matrices']['cbm_stations'])->sum('wo_closed') }} / {{ collect($report['matrices']['cbm_stations'])->sum('wo') }}</td>
                                <td style="font-variant-numeric:tabular-nums;">{{ collect($report['matrices']['cbm_stations'])->sum('dmi_closed') }} / {{ collect($report['matrices']['cbm_stations'])->sum('dmi') }}</td>
                                <td style="font-variant-numeric:tabular-nums;">{{ collect($report['matrices']['cbm_stations'])->sum('cml_closed') }} / {{ collect($report['matrices']['cbm_stations'])->sum('cml') }}</td>
                                <td style="color:var(--cbm-text); font-size:.95rem; font-variant-numeric:tabular-nums;">{{ $report['kpis']['cbm']['total'] }}</td>
                                <td style="color:var(--cbm-text); font-size:.95rem; font-variant-numeric:tabular-nums;">{{ $report['kpis']['cbm']['closed'] }}</td>
                                <td style="color:{{ $report['kpis']['cbm']['open'] > 0 ? 'var(--cbm-status-danger-text)' : 'var(--cbm-text-muted)' }}; font-size:.95rem; font-variant-numeric:tabular-nums;">{{ $report['kpis']['cbm']['open'] }}</td>
                                <td style="color:{{ $report['kpis']['cbm']['rate'] >= 80 ? 'var(--cbm-status-success-text)' : 'var(--cbm-status-danger-text)' }}; font-size:.95rem; font-variant-numeric:tabular-nums;">{{ $report['kpis']['cbm']['rate'] }}%</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endif

    {{-- SECTION 2: PAINTING MATRIX --}}
    @if(in_array($activePillar, ['all', 'painting'], true))
        <div class="mod-card" style="margin-bottom:1.5rem;">
            <div class="mod-card-header">
                <div>
                    <h3 class="mod-card-title">
                        Aircraft Painting Production by Station &amp; Task Type
                    </h3>
                    <p class="mod-card-subtitle">
                        PPO, livery, placard, and touch-up defects from NSRDI &amp; CML.
                    </p>
                </div>
            </div>

            <div class="mod-table-wrap">
                <table class="mod-table mod-table-pivot" style="text-align:right;">
                    <thead>
                        <tr>
                            <th style="text-align:left;">Station</th>
                            <th style="text-align:left;">Korhub</th>
                            @foreach($report['matrices']['paint_job_types'] as $jt)
                                <th style="text-align:right; font-size:.78rem;">{{ $jt }}</th>
                            @endforeach
                            <th style="text-align:right; font-weight:800;">Total</th>
                            <th style="text-align:right;">Closed</th>
                            <th style="text-align:right;">Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report['matrices']['painting_stations'] as $p)
                            <tr>
                                <td style="text-align:left; font-weight:700;">{{ $p['station'] }}</td>
                                <td style="text-align:left;">
                                    <span style="font-size:.7rem; font-weight:700; padding:.14rem .45rem; border-radius:.35rem; background:var(--cbm-bg-subtle, rgba(148,163,184,0.12)); color:var(--cbm-text-muted); border:1px solid var(--cbm-card-border);">
                                        {{ $p['korhub'] ?? '-' }}
                                    </span>
                                </td>
                                @foreach($report['matrices']['paint_job_types'] as $jt)
                                    <td style="color:{{ $p['types'][$jt] > 0 ? 'var(--cbm-text)' : 'var(--cbm-text-muted)' }}; font-variant-numeric:tabular-nums;">
                                        {{ $p['types'][$jt] ?: '-' }}
                                    </td>
                                @endforeach
                                <td style="font-weight:800; color:var(--cbm-text); font-variant-numeric:tabular-nums;">{{ $p['total'] }}</td>
                                <td style="color:var(--cbm-text); font-weight:700; font-variant-numeric:tabular-nums;">{{ $p['closed'] }}</td>
                                <td style="color:{{ $p['open'] > 0 ? 'var(--cbm-status-danger-text)' : 'var(--cbm-text-muted)' }}; font-weight:700; font-variant-numeric:tabular-nums;">{{ $p['open'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($report['matrices']['paint_job_types']) + 5 }}" style="text-align:center; padding:2.5rem 1rem; color:var(--cbm-text-muted);">
                                    No Aircraft Painting activity recorded for this period.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- SECTION 3: CLEANING HUB CAPABILITY MATRIX --}}
    @if(in_array($activePillar, ['all', 'cleaning'], true))
        <div class="mod-card" style="margin-bottom:1.5rem;">
            <div class="mod-card-header">
                <div>
                    <h3 class="mod-card-title">
                        Aircraft Cleaning Capability &amp; Quota &middot; 10 Hub Stations
                    </h3>
                    <p class="mod-card-subtitle">
                        DCI and DCE quota vs MP Plan.
                    </p>
                </div>
            </div>

            <div class="mod-table-wrap">
                <table class="mod-table mod-table-pivot">
                    <thead>
                        <tr>
                            <th>STA</th>
                            <th>Airport / Hub</th>
                            <th style="text-align:center;">DCI Limit</th>
                            <th style="text-align:center;">DCI Actual</th>
                            <th style="text-align:center;">DCE Limit</th>
                            <th style="text-align:center;">DCE Actual</th>
                            <th>Transit &amp; Gen</th>
                            <th style="text-align:center;">MP Plan</th>
                            <th>Load Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['matrices']['cleaning_hubs'] as $ch)
                            <tr>
                                <td><span style="font-weight:800; color:var(--cbm-text);">{{ $ch['code'] }}</span></td>
                                <td style="font-size:.8rem; font-weight:600;">{{ $ch['name'] }}</td>
                                <td style="text-align:center; font-weight:700;">{{ $ch['dci_cap'] ?: '-' }}</td>
                                <td style="text-align:center; color:var(--cbm-text); font-weight:700; font-variant-numeric:tabular-nums;">
                                    {{ $ch['dci_done'] }}
                                    <div style="font-size:.7rem; color:var(--cbm-text-muted); font-weight:500;">{{ $ch['avg_dci'] }}/day</div>
                                </td>
                                <td style="text-align:center; font-weight:700; font-variant-numeric:tabular-nums;">{{ $ch['dce_cap'] ?: '-' }}</td>
                                <td style="text-align:center; color:var(--cbm-text); font-weight:700; font-variant-numeric:tabular-nums;">
                                    {{ $ch['dce_done'] }}
                                    <div style="font-size:.7rem; color:var(--cbm-text-muted); font-weight:500;">{{ $ch['avg_dce'] }}/day</div>
                                </td>
                                <td style="font-size:.75rem; font-variant-numeric:tabular-nums;">
                                    Gen: {{ $ch['general_done'] }} | Tra: {{ $ch['transit_done'] }}
                                </td>
                                <td style="text-align:center; font-size:.8rem; font-variant-numeric:tabular-nums;">
                                    {{ $ch['mp_plan'] > 0 ? $ch['mp_plan'].' MP' : '-' }}
                                </td>
                                <td>
                                    <span style="font-size:.75rem; font-weight:700; padding:.2rem .55rem; border-radius:.375rem; background:{{ $ch['status_class'] === 'green' ? 'var(--cbm-status-success-bg)' : ($ch['status_class'] === 'amber' ? 'var(--cbm-status-warning-bg)' : 'var(--cbm-status-danger-bg)') }}; color:{{ $ch['status_class'] === 'green' ? 'var(--cbm-status-success-text)' : ($ch['status_class'] === 'amber' ? 'var(--cbm-status-warning-text)' : 'var(--cbm-status-danger-text)') }}; display:inline-block;">
                                        {{ $ch['status_label'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- SECTION 4: PARETO ANALYSIS & MEETING DISCUSSION POINTS --}}
    @php
        $execDefectsAoc = $report['pareto']['top_defects_aoc'] ?? ['items' => ($report['pareto']['top_defects'] ?? []), 'areas' => [], 'total_defects' => 0, 'aoc_totals' => []];
        $execAreas = $execDefectsAoc['areas'] ?? [];
        $execAocCols = \App\Services\Analytics\TopDefectsByAocService::CANONICAL_AOCS;
        $execAocBadges = \App\Services\Analytics\TopDefectsByAocService::AOC_BADGES;
    @endphp
    <div class="mod-card mod-card-pad" style="margin-bottom:1rem;" x-data="{ viewMode: 'items', limit: 15 }">
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.5rem; margin-bottom:.75rem;">
            <div>
                <h4 style="font-size:1rem; font-weight:700; color:var(--cbm-text); margin:0;">
                    Top 10–15 Defects by AOC &amp; Aircraft Area
                </h4>
                <p style="font-size:.78rem; color:var(--cbm-text-muted); margin:.15rem 0 0;">
                    Defect distribution across airlines, aircraft areas, and leading stations.
                </p>
            </div>
            <div style="display:flex; align-items:center; gap:.5rem; flex-wrap:wrap;">
                @foreach($execAocCols as $aocCode)
                    @php
                        $aocSum = (int) ($execDefectsAoc['aoc_totals'][$aocCode] ?? 0);
                        $badge = $execAocBadges[$aocCode];
                    @endphp
                    @if($aocSum > 0)
                        <span style="display:inline-flex;align-items:center;gap:.35rem;padding:.18rem .52rem;border-radius:999px;font-size:.7rem;font-weight:700;background:var(--cbm-bg-subtle, rgba(148,163,184,0.12));color:var(--cbm-text);border:1px solid var(--cbm-card-border);font-variant-numeric:tabular-nums;">
                            <span style="width:6px;height:6px;border-radius:999px;background:{{ $badge['fg'] }};opacity:.75;"></span>
                            {{ $aocCode }} {{ number_format($aocSum) }}
                        </span>
                    @endif
                @endforeach
                <div style="display:inline-flex;gap:.2rem;background:var(--cbm-bg-subtle);padding:.15rem;border-radius:.45rem;border:1px solid var(--cbm-card-border);">
                    <button type="button" @click="viewMode = 'items'" :style="{ background: viewMode === 'items' ? 'var(--cbm-lime, #E3FF3B)' : 'transparent', color: viewMode === 'items' ? 'var(--cbm-lime-text, #17161B)' : 'var(--cbm-text-muted)' }" style="border:0;border-radius:.3rem;padding:.18rem .55rem;font-size:.7rem;font-weight:700;cursor:pointer;">By Defect</button>
                    <button type="button" @click="viewMode = 'areas'" :style="{ background: viewMode === 'areas' ? 'var(--cbm-lime, #E3FF3B)' : 'transparent', color: viewMode === 'areas' ? 'var(--cbm-lime-text, #17161B)' : 'var(--cbm-text-muted)' }" style="border:0;border-radius:.3rem;padding:.18rem .55rem;font-size:.7rem;font-weight:700;cursor:pointer;">By Aircraft Area</button>
                </div>
                <div x-show="viewMode === 'items'" style="display:inline-flex;gap:.2rem;background:var(--cbm-bg-subtle);padding:.15rem;border-radius:.45rem;border:1px solid var(--cbm-card-border);">
                    <button type="button" @click="limit = 10" :style="{ background: limit === 10 ? 'var(--cbm-blue, #33A4FA)' : 'transparent', color: limit === 10 ? '#FFFFFF' : 'var(--cbm-text-muted)' }" style="border:0;border-radius:.3rem;padding:.18rem .5rem;font-size:.7rem;font-weight:700;cursor:pointer;">Top 10</button>
                    <button type="button" @click="limit = 15" :style="{ background: limit === 15 ? 'var(--cbm-blue, #33A4FA)' : 'transparent', color: limit === 15 ? '#FFFFFF' : 'var(--cbm-text-muted)' }" style="border:0;border-radius:.3rem;padding:.18rem .5rem;font-size:.7rem;font-weight:700;cursor:pointer;">Top 15</button>
                </div>
            </div>
        </div>

        {{-- Table 1: Per Defect Item --}}
        <div x-show="viewMode === 'items'">
            @if(! empty($report['pareto']['top_defects']))
                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse; font-size:.78rem;">
                        <thead>
                            <tr style="border-bottom:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); text-align:left;">
                                <th style="padding:.45rem .5rem; width:36px;">#</th>
                                <th style="padding:.45rem .5rem;">Defect / Component</th>
                                <th style="padding:.45rem .5rem; text-align:right; width:90px;">Total</th>
                                @foreach($execAocCols as $aocCode)
                                    <th style="padding:.45rem .4rem; text-align:center; width:54px;">{{ $aocCode }}</th>
                                @endforeach
                                <th style="padding:.45rem .5rem;">Top Station</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($report['pareto']['top_defects'] as $idx => $def)
                                <tr x-show="{{ $idx }} < limit" style="border-bottom:1px solid var(--cbm-divider);">
                                    <td style="padding:.45rem .5rem; font-weight:{{ $idx < 3 ? '800' : '600' }}; color:{{ $idx < 3 ? 'var(--cbm-text)' : 'var(--cbm-text-muted)' }}; font-variant-numeric:tabular-nums;">
                                        {{ $def['rank'] ?? ($idx + 1) }}
                                    </td>
                                    <td style="padding:.45rem .5rem; font-weight:600; color:var(--cbm-text);">
                                        {{ $def['name'] }}
                                    </td>
                                    <td style="padding:.45rem .5rem; text-align:right; font-weight:800; color:var(--cbm-text); white-space:nowrap; font-variant-numeric:tabular-nums;">
                                        {{ number_format((int) $def['count']) }} <span style="font-size:.68rem; color:var(--cbm-text-muted); font-weight:600;">&middot; {{ $def['percentage'] }}%</span>
                                    </td>
                                    @foreach($execAocCols as $aocCode)
                                        @php
                                            $val = (int) ($def['aoc_matrix'][$aocCode] ?? 0);
                                        @endphp
                                        <td style="padding:.45rem .4rem; text-align:center; font-variant-numeric:tabular-nums;">
                                            @if($val > 0)
                                                <span style="font-weight:700; font-size:.76rem; color:var(--cbm-text);">{{ $val }}</span>
                                            @else
                                                <span style="color:var(--cbm-text-muted); opacity:.3;">&ndash;</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td style="padding:.45rem .5rem; font-size:.72rem; color:var(--cbm-text-muted);">
                                        @if(! empty($def['top_stations']))
                                            @foreach(array_slice($def['top_stations'], 0, 3, true) as $staCode => $staCnt)
                                                <strong style="color:var(--cbm-text);">{{ $staCode }}</strong> {{ $staCnt }}@if(! $loop->last), @endif
                                            @endforeach
                                        @else
                                            &ndash;
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p style="font-size:.85rem; color:var(--cbm-text-muted); margin:0;">No defect findings recorded for this period.</p>
            @endif
        </div>

        {{-- Table 2: Defect by Aircraft Area / Zone --}}
        <div x-show="viewMode === 'areas'" x-cloak>
            @if(! empty($execAreas))
                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse; font-size:.78rem;">
                        <thead>
                            <tr style="border-bottom:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); text-align:left;">
                                <th style="padding:.45rem .5rem; width:36px;">#</th>
                                <th style="padding:.45rem .5rem;">Aircraft Area / Zone</th>
                                <th style="padding:.45rem .5rem; text-align:right; width:90px;">Total</th>
                                @foreach($execAocCols as $aocCode)
                                    <th style="padding:.45rem .4rem; text-align:center; width:54px;">{{ $aocCode }}</th>
                                @endforeach
                                <th style="padding:.45rem .5rem;">Dominant Defects in Area</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($execAreas as $aIdx => $area)
                                <tr style="border-bottom:1px solid var(--cbm-divider);">
                                    <td style="padding:.45rem .5rem; font-weight:{{ $aIdx < 3 ? '800' : '600' }}; color:{{ $aIdx < 3 ? 'var(--cbm-text)' : 'var(--cbm-text-muted)' }}; font-variant-numeric:tabular-nums;">
                                        {{ $area['rank'] ?? ($aIdx + 1) }}
                                    </td>
                                    <td style="padding:.45rem .5rem; font-weight:700; color:var(--cbm-text);">
                                        {{ $area['area'] }}
                                    </td>
                                    <td style="padding:.45rem .5rem; text-align:right; font-weight:800; color:var(--cbm-text); white-space:nowrap; font-variant-numeric:tabular-nums;">
                                        {{ number_format((int) $area['count']) }} <span style="font-size:.68rem; color:var(--cbm-text-muted); font-weight:600;">&middot; {{ $area['pct'] }}%</span>
                                    </td>
                                    @foreach($execAocCols as $aocCode)
                                        @php
                                            $val = (int) ($area['aoc_matrix'][$aocCode] ?? 0);
                                        @endphp
                                        <td style="padding:.45rem .4rem; text-align:center; font-variant-numeric:tabular-nums;">
                                            @if($val > 0)
                                                <span style="font-weight:700; font-size:.76rem; color:var(--cbm-text);">{{ $val }}</span>
                                            @else
                                                <span style="color:var(--cbm-text-muted); opacity:.3;">&ndash;</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td style="padding:.45rem .5rem; font-size:.72rem; color:var(--cbm-text-muted);">
                                        @if(! empty($area['top_defects']))
                                            @foreach($area['top_defects'] as $subName => $subCnt)
                                                <strong style="color:var(--cbm-text);">{{ $subName }}</strong> {{ $subCnt }}@if(! $loop->last), @endif
                                            @endforeach
                                        @else
                                            &ndash;
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p style="font-size:.85rem; color:var(--cbm-text-muted); margin:0;">No area-level defect data recorded for this period.</p>
            @endif
        </div>
    </div>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:1rem;">

        {{-- Top Reasons Open --}}
        <div class="mod-card mod-card-pad">
            <h4 style="font-size:1rem; font-weight:700; color:var(--cbm-text); margin:0 0 .85rem;">
                Open Task Bottleneck Analysis
            </h4>
            <div style="display:flex; flex-direction:column; gap:.5rem;">
                @forelse($report['pareto']['top_reasons_open'] as $rea)
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:.55rem .75rem; border-radius:.5rem; background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border);">
                        <span style="font-size:.82rem; font-weight:600; color:var(--cbm-text);">{{ $rea['reason'] }}</span>
                        <span style="font-size:.8rem; font-weight:800; color:var(--cbm-status-danger-text); padding:.15rem .45rem; background:var(--cbm-status-danger-bg); border-radius:.35rem; font-variant-numeric:tabular-nums;">
                            {{ $rea['count'] }} jobs
                        </span>
                    </div>
                @empty
                    <p style="font-size:.85rem; color:var(--cbm-status-success-text); font-weight:600; margin:0;">All tasks in this period are Closed! ✓</p>
                @endforelse
            </div>
        </div>

        {{-- Top Aircraft Affected --}}
        <div class="mod-card mod-card-pad">
            <h4 style="font-size:1rem; font-weight:700; color:var(--cbm-text); margin:0 0 .85rem;">
                Top Aircraft by Defect / Task Volume
            </h4>
            <div style="display:flex; flex-direction:column; gap:.5rem;">
                @forelse($report['pareto']['top_aircraft'] as $ac)
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:.55rem .75rem; border-radius:.5rem; background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border);">
                        <span style="font-size:.85rem; font-weight:800; color:var(--cbm-text);">{{ $ac['reg'] }}</span>
                        <span style="font-size:.8rem; font-weight:700; color:var(--cbm-text); font-variant-numeric:tabular-nums;">{{ $ac['count'] }} tasks</span>
                    </div>
                @empty
                    <p style="font-size:.85rem; color:var(--cbm-text-muted); margin:0;">No aircraft data recorded for this period.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
