<div>
    <style>
        .cbm-pivot-select, .cbm-pivot-input {
            background: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid var(--cbm-input-border, rgba(255, 255, 255, 0.12)) !important;
            color: var(--cbm-text, #f1f5f9) !important;
            border-radius: 6px;
            outline: none;
            transition: all 0.2s ease;
        }
        .cbm-pivot-select:focus, .cbm-pivot-input:focus {
            border-color: var(--cbm-blue, #5B7FFF) !important;
            box-shadow: 0 0 0 2px rgba(91, 127, 255, 0.25) !important;
        }
        .cbm-pivot-select option {
            background: var(--cbm-card-bg-elevated, #2C2B33);
            color: var(--cbm-text, #F5F5F7);
        }
        .cbm-light .cbm-pivot-select, .cbm-light .cbm-pivot-input {
            background: #ffffff !important;
            border-color: #cbd5e1 !important;
            color: #1e293b !important;
        }
        .cbm-light .cbm-pivot-select option {
            background: #ffffff !important;
            color: #1e293b !important;
        }
        .mod-table-pivot thead th {
            border-bottom: 1px solid var(--cbm-divider, rgba(255, 255, 255, 0.08));
            padding: 0.65rem 0.75rem;
            letter-spacing: 0.04em;
            font-size: 0.72rem;
            text-transform: uppercase;
        }
    </style>

    {{-- Header --}}
    <div class="mod-header" style="margin-bottom:1.25rem;">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">Cabin Maintenance</div>
            <h1 class="mod-title" style="margin:0 0 .25rem;">CML Closed Summary</h1>
            <div class="mod-subtitle">Rekap CML Closed per station, AOC, dan defect category.</div>
        </div>
        <div class="mod-actions" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
            <button type="button" wire:click="openWaModal" class="mod-btn-primary" style="background:#238636;border-color:#2ea043;display:inline-flex;align-items:center;gap:.4rem;box-shadow:0 3px 10px rgba(35,134,54,.25);">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1.1rem;height:1.1rem;">
                    <path fill-rule="evenodd" d="M1.5 4.5a3 3 0 013-3h1.372c.86 0 1.61.586 1.819 1.42l1.105 4.423a1.875 1.875 0 01-.694 1.955l-1.293.97c-.135.101-.164.249-.126.352a11.285 11.285 0 006.697 6.697c.103.038.251.009.352-.126l.97-1.293a1.875 1.875 0 011.955-.694l4.423 1.105c.834.209 1.42.959 1.42 1.82V19.5a3 3 0 01-3 3h-2.25C8.552 22.5 1.5 15.448 1.5 6.75V4.5z" clip-rule="evenodd" />
                </svg>
                Kirim Laporan WA
            </button>
            <button wire:click="exportExcel" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="exportExcel" style="display:inline-flex;align-items:center;gap:.4rem;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.1rem;height:1.1rem;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                Export Excel
            </button>
            <a href="{{ route('modules.cml') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none;display:inline-flex;align-items:center;gap:.4rem;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M17 10a.75.75 0 01-.75.75H5.612l4.158 3.96a.75.75 0 11-1.04 1.08l-5.5-5.25a.75.75 0 010-1.08l5.5-5.25a.75.75 0 111.04 1.08L5.612 9.25H16.25A.75.75 0 0117 10z" clip-rule="evenodd" /></svg>
                Daftar CML Log
            </a>
        </div>
    </div>

    {{-- Controls & Date Reference Toolbar --}}
    <div class="mod-card" style="margin-bottom:1.25rem; padding:.85rem 1.15rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border);">
        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:.85rem;">
            {{-- Date Navigation --}}
            <div style="display:flex; align-items:center; gap:.4rem; flex-wrap:wrap;">
                <span style="font-size:.78rem; font-weight:700; color:var(--cbm-text-muted); margin-right:.25rem;">TANGGAL ACUAN:</span>
                <div style="display:inline-flex; align-items:center; background:rgba(255,255,255,0.04); border:1px solid var(--cbm-input-border); border-radius:.5rem; padding:.2rem;">
                    <button type="button" wire:click="navigateDate(-1)" class="mod-btn-outline" style="border:none; padding:.25rem .5rem; font-size:.85rem; font-weight:800;" title="Hari Sebelumnya">‹</button>
                    <input type="date" wire:model.live="targetDate" style="border:none; background:transparent; font-size:.85rem; font-weight:700; color:var(--cbm-text); padding:.2rem .4rem; text-align:center;" />
                    <button type="button" wire:click="navigateDate(1)" class="mod-btn-outline" style="border:none; padding:.25rem .5rem; font-size:.85rem; font-weight:800;" title="Hari Berikutnya">›</button>
                </div>
                <button type="button" wire:click="today" class="mod-btn-outline" style="font-size:.78rem; padding:.3rem .6rem;">Hari Ini</button>
                <button type="button" wire:click="latestDate" class="mod-btn-outline" style="font-size:.78rem; padding:.3rem .6rem; color:#3b82f6; border-color:rgba(59,130,246,0.3);">Data Terakhir</button>
            </div>

            {{-- Filter Controls --}}
            <div style="display:flex; align-items:center; gap:.6rem; flex-wrap:wrap;">
                <div style="display:flex; align-items:center; gap:.35rem;">
                    <label style="font-size:.75rem; font-weight:700; color:var(--cbm-text-muted);">Korhub:</label>
                    <select wire:model.live="filterArea" class="cbm-pivot-select" style="font-size:.8rem; padding:.35rem .6rem; min-width:8.5rem;">
                        <option value="">All Korhub</option>
                        @foreach($areas as $area)
                            <option value="{{ $area }}">{{ $area }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="display:flex; align-items:center; gap:.35rem;">
                    <label style="font-size:.75rem; font-weight:700; color:var(--cbm-text-muted);">AOC:</label>
                    <select wire:model.live="filterOperator" class="cbm-pivot-select" style="font-size:.8rem; padding:.35rem .6rem; min-width:9rem;">
                        <option value="">All Operators</option>
                        <option value="LION AIR">LION AIR (JT)</option>
                        <option value="BATIK AIR">BATIK AIR (ID)</option>
                        <option value="SUPER AIR JET">SUPER AIR JET (IU)</option>
                        <option value="WINGS AIR">WINGS AIR (IW)</option>
                    </select>
                </div>

                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari station / reg..." class="cbm-pivot-input" style="font-size:.8rem; padding:.35rem .65rem; min-width:9.5rem;" />

                <button type="button" wire:click="resetFilters" class="mod-btn-outline" style="font-size:.75rem; padding:.35rem .65rem;" title="Reset Filter">
                    Reset
                </button>
            </div>
        </div>
    </div>

    {{-- Top KPI Cards --}}
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:1rem; margin-bottom:1.5rem;">
        {{-- 1. Daily Closed --}}
        <div class="cbm-kpi-card cbm-kpi-blue">
            <div class="cbm-kpi-header">
                <span class="cbm-kpi-label">Daily Closed</span>
                <span style="font-size:.75rem; font-weight:800; padding:.2rem .55rem; border-radius:999px; background:rgba(59,130,246,.15); color:#60a5fa;">
                    Harian
                </span>
            </div>
            <div class="cbm-kpi-value" style="display:flex; align-items:baseline; gap:.4rem;">
                {{ number_format($dailyClosed) }}
                <span style="font-size:.85rem; font-weight:600; color:var(--cbm-text-muted);">Closed</span>
            </div>
            <div class="cbm-kpi-sub" style="margin-top:.35rem;">
                {{ $dayLabel }} &middot; of {{ number_format($dailyTotal) }} Total
            </div>
        </div>

        {{-- 2. Weekly Closed --}}
        <div class="cbm-kpi-card cbm-kpi-purple">
            <div class="cbm-kpi-header">
                <span class="cbm-kpi-label">Weekly Closed</span>
                <span style="font-size:.75rem; font-weight:800; padding:.2rem .55rem; border-radius:999px; background:rgba(168,85,247,.15); color:#a855f7;">
                    Mingguan
                </span>
            </div>
            <div class="cbm-kpi-value" style="display:flex; align-items:baseline; gap:.4rem;">
                {{ number_format($weeklyClosed) }}
                <span style="font-size:.85rem; font-weight:600; color:var(--cbm-text-muted);">Closed</span>
            </div>
            <div class="cbm-kpi-sub" style="margin-top:.35rem;">
                {{ $weekLabel }} &middot; of {{ number_format($weeklyTotal) }} Total
            </div>
        </div>

        {{-- 3. Monthly Closed --}}
        <div class="cbm-kpi-card cbm-kpi-green">
            <div class="cbm-kpi-header">
                <span class="cbm-kpi-label">Monthly Closed</span>
                <span style="font-size:.75rem; font-weight:800; padding:.2rem .55rem; border-radius:999px; background:rgba(16,185,129,.15); color:#10b981;">
                    Bulanan
                </span>
            </div>
            <div class="cbm-kpi-value" style="display:flex; align-items:baseline; gap:.4rem;">
                {{ number_format($monthlyClosed) }}
                <span style="font-size:.85rem; font-weight:600; color:var(--cbm-text-muted);">Closed</span>
            </div>
            <div class="cbm-kpi-sub" style="margin-top:.35rem;">
                {{ $monthLabel }} &middot; of {{ number_format($monthlyTotal) }} Total
            </div>
        </div>

        {{-- 4. Close Rate --}}
        <div class="cbm-kpi-card cbm-kpi-pink">
            <div class="cbm-kpi-header">
                <span class="cbm-kpi-label">Month Close Rate</span>
                <span style="font-size:.75rem; font-weight:800; padding:.2rem .55rem; border-radius:999px; background:rgba(236,72,153,.15); color:#ec4899;">
                    {{ count($stationRows) }} Sta
                </span>
            </div>
            <div class="cbm-kpi-value" style="display:flex; align-items:baseline; gap:.4rem; color:{{ $monthlyRate >= 80 ? '#10b981' : ($monthlyRate >= 50 ? '#f59e0b' : '#ef4444') }};">
                {{ $monthlyRate }}%
            </div>
            <div class="cbm-kpi-sub" style="margin-top:.35rem;">
                Closed: {{ number_format($monthlyClosed) }} &bull; Open: <strong style="color:{{ $monthlyOpen > 0 ? '#ef4444' : '#10b981' }};">{{ number_format($monthlyOpen) }}</strong>
            </div>
        </div>
    </div>

    {{-- SECTION 0: KORHUB SUMMARY TABLE --}}
    @if(!empty($korhubRows))
        <div class="mod-card" style="margin-bottom:1.5rem;">
            <div class="mod-card-header" style="flex-wrap:wrap; gap:.5rem; justify-content:space-between; align-items:center;">
                <div>
                    <h3 class="mod-card-title">CML Closed per Korhub</h3>
                    <p class="mod-card-subtitle">Rekapitulasi capaian closed harian ({{ $dayLabel }}), mingguan ({{ $weekLabel }}), dan bulanan ({{ $monthLabel }}) per wilayah Korhub</p>
                </div>
                <span style="font-size:.75rem; font-weight:700; padding:.25rem .65rem; border-radius:999px; background:rgba(168,85,247,0.14); color:#c084fc;">
                    {{ count($korhubRows) }} Wilayah Korhub
                </span>
            </div>

            <div class="mod-table-wrap">
                <table class="mod-table mod-table-pivot" style="text-align:right;">
                    <thead>
                        <tr>
                            <th style="text-align:left; width:45px;">NO</th>
                            <th style="text-align:left;">KORHUB</th>
                            <th style="text-align:left;">CAKUPAN STATION</th>
                            <th style="text-align:center; font-weight:800; color:#60a5fa;">DAILY CLOSED</th>
                            <th style="text-align:center; font-weight:800; color:#c084fc;">WEEKLY CLOSED</th>
                            <th style="text-align:center; font-weight:800; color:#34d399;">MONTHLY CLOSED</th>
                            <th style="text-align:center; font-weight:800; color:#f87171;">OPEN (MONTH)</th>
                            <th style="text-align:right;">CLOSE RATE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $khIdx = 1; @endphp
                        @foreach($korhubRows as $khKey => $khRow)
                            <tr style="cursor:pointer;" wire:click="$set('filterArea', '{{ $filterArea === $khKey ? '' : $khKey }}')">
                                <td style="text-align:left; color:var(--cbm-text-muted); font-size:.8rem;">{{ $khIdx++ }}</td>
                                <td style="text-align:left; font-weight:800; color:#60a5fa;">{{ $khRow['korhub'] }}</td>
                                <td style="text-align:left; font-size:.78rem; color:var(--cbm-text-muted);">{{ $khRow['stations_label'] }}</td>
                                <td style="text-align:center; font-weight:800; font-size:.9rem; color:#3b82f6; background:rgba(59,130,246,0.03);">
                                    {{ $khRow['daily_closed'] > 0 ? $khRow['daily_closed'] : '-' }}
                                </td>
                                <td style="text-align:center; font-weight:800; font-size:.9rem; color:#a855f7; background:rgba(168,85,247,0.03);">
                                    {{ $khRow['weekly_closed'] > 0 ? $khRow['weekly_closed'] : '-' }}
                                </td>
                                <td style="text-align:center; font-weight:800; font-size:.95rem; color:#10b981; background:rgba(16,185,129,0.03);">
                                    {{ $khRow['monthly_closed'] > 0 ? $khRow['monthly_closed'] : '-' }}
                                </td>
                                <td style="text-align:center; font-weight:700; color:{{ $khRow['monthly_open'] > 0 ? '#ef4444' : 'var(--cbm-text-muted)' }};">
                                    {{ $khRow['monthly_open'] }}
                                </td>
                                <td style="text-align:right;">
                                    <span style="font-weight:700; padding:.2rem .55rem; border-radius:.375rem; font-size:.75rem; background:{{ $khRow['rate'] >= 80 ? 'rgba(16,185,129,.15)' : ($khRow['rate'] >= 50 ? 'rgba(245,158,11,.15)' : 'rgba(239,68,68,.15)') }}; color:{{ $khRow['rate'] >= 80 ? '#10b981' : ($khRow['rate'] >= 50 ? '#f59e0b' : '#ef4444') }}; display:inline-block;">
                                        {{ $khRow['rate'] }}%
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- SECTION 1: STATION SUMMARY TABLE --}}
    <div class="mod-card" style="margin-bottom:1.5rem;">
        <div class="mod-card-header" style="flex-wrap:wrap; gap:.5rem; justify-content:space-between; align-items:center;">
            <div>
                <h3 class="mod-card-title">CML Closed per Station</h3>
                <p class="mod-card-subtitle">Perbandingan capaian closed harian ({{ $dayLabel }}), mingguan ({{ $weekLabel }}), dan bulanan ({{ $monthLabel }})</p>
            </div>
            <span style="font-size:.75rem; font-weight:700; padding:.25rem .65rem; border-radius:999px; background:rgba(59,130,246,0.12); color:#60a5fa;">
                {{ count($stationRows) }} Station Terdata
            </span>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table mod-table-pivot" style="text-align:right;">
                <thead>
                    <tr>
                        <th style="text-align:left; width:45px;">NO</th>
                        <th style="text-align:left;">STATION</th>
                        <th style="text-align:left;">KORHUB</th>
                        <th style="text-align:center; font-weight:800; color:#60a5fa;">DAILY CLOSED</th>
                        <th style="text-align:center; font-weight:800; color:#c084fc;">WEEKLY CLOSED</th>
                        <th style="text-align:center; font-weight:800; color:#34d399;">MONTHLY CLOSED</th>
                        <th style="text-align:center; font-weight:800; color:#f87171;">OPEN (MONTH)</th>
                        <th style="text-align:right;">CLOSE RATE</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $no = 1;
                        $korhubBadgeStyles = [
                            'KORHUB 1' => 'background:rgba(59,130,246,0.15); color:#60a5fa; border:1px solid rgba(59,130,246,0.28);',
                            'KORHUB 2' => 'background:rgba(16,185,129,0.15); color:#34d399; border:1px solid rgba(16,185,129,0.28);',
                            'KORHUB 3' => 'background:rgba(168,85,247,0.15); color:#c084fc; border:1px solid rgba(168,85,247,0.28);',
                            'KORHUB 4' => 'background:rgba(245,158,11,0.15); color:#fbbf24; border:1px solid rgba(245,158,11,0.28);',
                            'KORHUB 5' => 'background:rgba(6,182,212,0.15); color:#22d3ee; border:1px solid rgba(6,182,212,0.28);',
                            'KORHUB 6' => 'background:rgba(236,72,153,0.15); color:#f472b6; border:1px solid rgba(236,72,153,0.28);',
                            'KORHUB 7' => 'background:rgba(99,102,241,0.15); color:#818cf8; border:1px solid rgba(99,102,241,0.28);',
                        ];
                    @endphp
                    @forelse($stationRows as $sta => $row)
                        @php
                            $khBadge = $korhubBadgeStyles[$row['korhub']] ?? 'background:rgba(148,163,184,0.14); color:var(--cbm-text-muted); border:1px solid rgba(148,163,184,0.25);';
                        @endphp
                        <tr>
                            <td style="text-align:left; color:var(--cbm-text-muted); font-size:.8rem;">{{ $no++ }}</td>
                            <td style="text-align:left; font-weight:700;">
                                <span style="font-size:.9rem; color:var(--cbm-text);">{{ $row['station'] }}</span>
                                @if($row['name'])
                                    <div style="font-size:.7rem; font-weight:400; color:var(--cbm-text-muted);">{{ $row['name'] }}</div>
                                @endif
                            </td>
                            <td style="text-align:left;">
                                <span style="font-size:0.7rem; font-weight:700; padding:0.16rem 0.5rem; border-radius:0.375rem; display:inline-block; {{ $khBadge }}">
                                    {{ $row['korhub'] }}
                                </span>
                            </td>
                            <td style="text-align:center; font-weight:800; font-size:.9rem; color:#3b82f6; background:rgba(59,130,246,0.03);">
                                {{ $row['daily_closed'] > 0 ? $row['daily_closed'] : '-' }}
                            </td>
                            <td style="text-align:center; font-weight:800; font-size:.9rem; color:#a855f7; background:rgba(168,85,247,0.03);">
                                {{ $row['weekly_closed'] > 0 ? $row['weekly_closed'] : '-' }}
                            </td>
                            <td style="text-align:center; font-weight:800; font-size:.95rem; color:#10b981; background:rgba(16,185,129,0.03);">
                                {{ $row['monthly_closed'] > 0 ? $row['monthly_closed'] : '-' }}
                            </td>
                            <td style="text-align:center; font-weight:700; color:{{ $row['monthly_open'] > 0 ? '#ef4444' : 'var(--cbm-text-muted)' }};">
                                {{ $row['monthly_open'] }}
                            </td>
                            <td style="text-align:right;">
                                <span style="font-weight:700; padding:.2rem .55rem; border-radius:.375rem; font-size:.75rem; background:{{ $row['rate'] >= 80 ? 'rgba(16,185,129,.15)' : ($row['rate'] >= 50 ? 'rgba(245,158,11,.15)' : 'rgba(239,68,68,.15)') }}; color:{{ $row['rate'] >= 80 ? '#10b981' : ($row['rate'] >= 50 ? '#f59e0b' : '#ef4444') }}; display:inline-block;">
                                    {{ $row['rate'] }}%
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center; padding:2.5rem 1rem; color:var(--cbm-text-muted);">
                                Belum ada data CML untuk filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if(!empty($stationRows))
                    <tfoot>
                        <tr style="background:var(--cbm-bg-subtle, rgba(255,255,255,0.03)); font-weight:800; border-top:2px solid var(--cbm-card-border);">
                            <td colspan="3" style="text-align:left;">GRAND TOTAL</td>
                            <td style="text-align:center; color:#3b82f6; font-size:.95rem;">{{ $dailyClosed }}</td>
                            <td style="text-align:center; color:#a855f7; font-size:.95rem;">{{ $weeklyClosed }}</td>
                            <td style="text-align:center; color:#10b981; font-size:1rem;">{{ $monthlyClosed }}</td>
                            <td style="text-align:center; color:#ef4444; font-size:.95rem;">{{ $monthlyOpen }}</td>
                            <td style="text-align:right; color:#10b981; font-size:.95rem;">{{ $monthlyRate }}%</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- SECTION 2 & 3: AOC & DEFECT CATEGORY GRID --}}
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap:1.25rem; margin-bottom:1.5rem;">
        {{-- AOC Breakdown --}}
        <div class="mod-card">
            <div class="mod-card-header" style="flex-wrap:wrap; gap:.5rem; justify-content:space-between; align-items:center;">
                <div>
                    <h3 class="mod-card-title">CML Closed per AOC</h3>
                    <p class="mod-card-subtitle">Sebaran closed harian, mingguan, dan bulanan per maskapai</p>
                </div>
            </div>

            <div class="mod-table-wrap">
                <table class="mod-table mod-table-pivot" style="text-align:right;">
                    <thead>
                        <tr>
                            <th style="text-align:left; width:40px;">NO</th>
                            <th style="text-align:left;">OPERATOR / AOC</th>
                            <th style="text-align:center; font-weight:800; color:#3b82f6;">DAILY</th>
                            <th style="text-align:center; font-weight:800; color:#a855f7;">WEEKLY</th>
                            <th style="text-align:center; font-weight:800; color:#10b981;">MONTHLY</th>
                            <th style="text-align:right;">RATE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $aocNo = 1; @endphp
                        @forelse($aocRows as $op => $row)
                            <tr>
                                <td style="text-align:left; color:var(--cbm-text-muted); font-size:.8rem;">{{ $aocNo++ }}</td>
                                <td style="text-align:left; font-weight:800; color:var(--cbm-text);">{{ $op }}</td>
                                <td style="text-align:center; font-weight:800; font-size:.85rem; color:#3b82f6;">
                                    {{ $row['daily_closed'] > 0 ? $row['daily_closed'] : '-' }}
                                </td>
                                <td style="text-align:center; font-weight:800; font-size:.85rem; color:#a855f7;">
                                    {{ $row['weekly_closed'] > 0 ? $row['weekly_closed'] : '-' }}
                                </td>
                                <td style="text-align:center; font-weight:800; font-size:.9rem; color:#10b981;">
                                    {{ $row['monthly_closed'] > 0 ? $row['monthly_closed'] : '-' }}
                                </td>
                                <td style="text-align:right;">
                                    <span style="font-weight:700; padding:.15rem .45rem; border-radius:.35rem; font-size:.72rem; background:{{ $row['rate'] >= 80 ? 'rgba(16,185,129,.15)' : ($row['rate'] >= 50 ? 'rgba(245,158,11,.15)' : 'rgba(239,68,68,.15)') }}; color:{{ $row['rate'] >= 80 ? '#10b981' : ($row['rate'] >= 50 ? '#f59e0b' : '#ef4444') }}; display:inline-block;">
                                        {{ $row['rate'] }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align:center; padding:2rem 1rem; color:var(--cbm-text-muted);">
                                    Belum ada data operator.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Defect Category Breakdown --}}
        <div class="mod-card">
            <div class="mod-card-header" style="flex-wrap:wrap; gap:.5rem; justify-content:space-between; align-items:center;">
                <div>
                    <h3 class="mod-card-title">CML Closed per Defect Category</h3>
                    <p class="mod-card-subtitle">Klasifikasi Cabin System yang terselesaikan (Closed)</p>
                </div>
            </div>

            <div class="mod-table-wrap">
                <table class="mod-table mod-table-pivot" style="text-align:right;">
                    <thead>
                        <tr>
                            <th style="text-align:left; width:40px;">NO</th>
                            <th style="text-align:left;">CABIN SYSTEM</th>
                            <th style="text-align:center; font-weight:800; color:#3b82f6;">DAILY</th>
                            <th style="text-align:center; font-weight:800; color:#a855f7;">WEEKLY</th>
                            <th style="text-align:center; font-weight:800; color:#10b981;">MONTHLY</th>
                            <th style="text-align:right;">PORSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $catNo = 1; @endphp
                        @forelse($categoriesMap as $catName => $row)
                            @php $share = $monthlyClosed > 0 ? round(($row['monthly_closed'] / $monthlyClosed) * 100, 1) : 0; @endphp
                            <tr>
                                <td style="text-align:left; color:var(--cbm-text-muted); font-size:.8rem;">{{ $catNo++ }}</td>
                                <td style="text-align:left; font-weight:700; color:var(--cbm-text); font-size:.82rem;">{{ $catName }}</td>
                                <td style="text-align:center; font-weight:800; font-size:.85rem; color:#3b82f6;">
                                    {{ $row['daily_closed'] > 0 ? $row['daily_closed'] : '-' }}
                                </td>
                                <td style="text-align:center; font-weight:800; font-size:.85rem; color:#a855f7;">
                                    {{ $row['weekly_closed'] > 0 ? $row['weekly_closed'] : '-' }}
                                </td>
                                <td style="text-align:center; font-weight:800; font-size:.9rem; color:#10b981;">
                                    {{ $row['monthly_closed'] > 0 ? $row['monthly_closed'] : '-' }}
                                </td>
                                <td style="text-align:right;">
                                    <span style="font-size:0.75rem; font-weight:700; color:var(--cbm-text);">{{ $share }}%</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align:center; padding:2rem 1rem; color:var(--cbm-text-muted);">
                                    Belum ada data kategori.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
