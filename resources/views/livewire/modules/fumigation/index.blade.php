<div class="cbm-page-container">
    <style>
        .fum-cal-shell {
            display: grid;
            grid-template-columns: minmax(0, 1.55fr) minmax(20rem, 1fr);
            gap: 1rem;
            align-items: start;
        }
        .fum-cal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .65rem;
            padding: .9rem 1.1rem;
            border-bottom: 1px solid var(--cbm-card-border);
        }
        .fum-cal-nav {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
        }
        .fum-cal-nav-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 2rem;
            height: 2rem;
            padding: 0 .6rem;
            border-radius: .5rem;
            border: 1px solid var(--cbm-card-border);
            background: var(--cbm-bg-subtle);
            color: var(--cbm-text);
            font-size: .82rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }
        .fum-cal-nav-btn:hover {
            border-color: var(--cbm-blue, #3F5FE0);
            color: var(--cbm-blue, #3F5FE0);
        }
        .fum-cal-legend {
            display: flex;
            align-items: center;
            gap: .65rem;
            flex-wrap: wrap;
            font-size: .7rem;
            color: var(--cbm-text-muted);
        }
        .fum-cal-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 999px;
            margin-right: .25rem;
        }
        .fum-cal-weekdays {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            background: var(--cbm-bg-subtle);
            border-bottom: 1px solid var(--cbm-card-border);
        }
        .fum-cal-weekday {
            padding: .48rem .25rem;
            text-align: center;
            font-size: .68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--cbm-text-muted);
        }
        .fum-cal-grid {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
        }
        .fum-cal-cell {
            appearance: none;
            text-align: left;
            display: flex;
            flex-direction: column;
            align-items: stretch;
            gap: .28rem;
            min-height: 92px;
            padding: .45rem;
            border: 0;
            border-right: 1px solid var(--cbm-card-border);
            border-bottom: 1px solid var(--cbm-card-border);
            background: var(--cbm-card-bg);
            color: var(--cbm-text);
            cursor: pointer;
            font-family: inherit;
            min-width: 0;
            transition: background .14s ease, box-shadow .14s ease;
        }
        .fum-cal-cell:nth-child(7n) {
            border-right: 0;
        }
        .fum-cal-cell:hover {
            background: var(--cbm-nav-hover);
        }
        .fum-cal-cell.is-muted {
            opacity: .42;
            background: var(--cbm-bg-subtle);
        }
        .fum-cal-cell.is-today .fum-cal-day-num {
            background: var(--cbm-blue, #3F5FE0);
            color: #fff;
        }
        .fum-cal-cell.is-selected {
            background: rgba(63, 95, 224, .1);
            box-shadow: inset 0 0 0 2px var(--cbm-blue, #3F5FE0);
        }
        .fum-cal-day-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .2rem;
        }
        .fum-cal-day-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.45rem;
            height: 1.45rem;
            border-radius: 999px;
            font-size: .74rem;
            font-weight: 800;
        }
        .fum-cal-chips {
            display: flex;
            flex-direction: column;
            gap: .2rem;
            min-width: 0;
        }
        .fum-cal-chip {
            display: block;
            padding: .1rem .34rem;
            border-radius: .32rem;
            font-size: .64rem;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            border: 1px solid transparent;
        }
        .fum-cal-chip.is-overdue {
            background: rgba(239, 68, 68, .16);
            color: #f87171;
            border-color: rgba(239, 68, 68, .3);
        }
        .fum-cal-chip.is-due-soon {
            background: rgba(245, 158, 11, .16);
            color: #fbbf24;
            border-color: rgba(245, 158, 11, .32);
        }
        .fum-cal-chip.is-scheduled {
            background: rgba(16, 185, 129, .14);
            color: #34d399;
            border-color: rgba(16, 185, 129, .28);
        }
        .cbm-light .fum-cal-chip.is-overdue { color: #252943; }
        .cbm-light .fum-cal-chip.is-due-soon { color: #b45309; }
        .cbm-light .fum-cal-chip.is-scheduled { color: #047857; }
        .fum-cal-mobile-count {
            display: none;
            align-self: flex-start;
            padding: .08rem .35rem;
            border-radius: 999px;
            font-size: .62rem;
            font-weight: 800;
        }
        .fum-sugg-strip {
            display: flex;
            align-items: center;
            gap: .45rem;
            flex-wrap: wrap;
        }
        .fum-sugg-btn {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .32rem .68rem;
            border-radius: 999px;
            border: 1px solid rgba(245, 158, 11, .4);
            background: rgba(245, 158, 11, .1);
            color: var(--cbm-text);
            font-size: .74rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }
        .fum-sugg-btn:hover {
            border-color: #33A4FA;
            background: rgba(245, 158, 11, .18);
        }
        .fum-panel-item {
            border: 1px solid var(--cbm-card-border);
            border-radius: .72rem;
            padding: .72rem .85rem;
            background: var(--cbm-bg-subtle);
            display: flex;
            flex-direction: column;
            gap: .4rem;
        }
        .fum-modal-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .85rem;
            margin-bottom: .85rem;
        }
        .fum-modal-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .85rem;
            margin-bottom: .85rem;
        }
        .fum-filter-card {
            padding: 1rem 1.25rem;
            margin-bottom: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: .85rem;
        }
        .fum-filter-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .7rem;
        }
        .fum-filter-search-group {
            display: flex;
            align-items: center;
            gap: .65rem;
            flex: 1 1 300px;
            min-width: 0;
            flex-wrap: wrap;
        }
        .fum-search-input {
            flex: 1 1 280px;
            min-width: 220px;
            height: 2.6rem;
            font-size: .86rem;
            padding: .5rem .85rem;
            border-radius: .65rem;
        }
        .fum-filter-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: .75rem;
            align-items: end;
        }
        .fum-filter-field {
            display: flex;
            flex-direction: column;
            gap: .3rem;
            min-width: 0;
        }
        .fum-filter-label {
            font-size: .69rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--cbm-text-muted);
        }
        .fum-filter-control {
            width: 100%;
            min-width: 0;
            height: 2.6rem;
            font-size: .85rem;
            padding: .48rem .8rem;
            border-radius: .65rem;
            box-sizing: border-box;
        }
        .fum-reset-btn {
            height: 2.6rem;
            padding: 0 1rem;
            font-size: .83rem;
            border-radius: .65rem;
            white-space: nowrap;
        }
        .fum-pill-btn {
            padding: .42rem .92rem;
            font-size: .8rem;
            border-radius: 9999px;
            font-weight: 700;
            line-height: 1.25;
            white-space: nowrap;
        }
        @media (max-width: 1120px) {
            .fum-filter-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        @media (max-width: 1024px) {
            .fum-cal-shell {
                grid-template-columns: 1fr;
            }
            .fum-cal-cell {
                min-height: 76px;
            }
        }
        @media (max-width: 640px) {
            .fum-cal-cell {
                min-height: 54px;
                padding: .3rem;
            }
            .fum-cal-chips {
                display: none;
            }
            .fum-cal-mobile-count {
                display: inline-flex;
            }
            .fum-cal-weekday {
                font-size: .62rem;
            }
            .fum-search-input {
                font-size: 16px !important;
                width: 100% !important;
                min-width: 0 !important;
            }
            .fum-filter-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .fum-modal-grid-2,
            .fum-modal-grid-3 {
                grid-template-columns: 1fr;
            }
        }
    </style>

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
                    + Catat WO Fumigasi
                </button>
            </div>
        @endif
    </div>

    @if (session()->has('message'))
        <div class="cbm-flash cbm-flash-success">
            {{ session('message') }}
        </div>
    @endif

    {{-- Top Tabs: WO Fumigation | Monitoring Interval | Schedule Calendar --}}
    <div class="mod-card" style="margin-bottom:1.1rem; overflow:hidden;">
        <div class="cbm-tabs" style="overflow-x:auto; flex-wrap:nowrap;">
            <button type="button"
                wire:click="setTab('wo')"
                class="cbm-tab {{ $activeTab === 'wo' ? 'active' : '' }}"
                style="white-space:nowrap; flex-shrink:0;">
                WO Fumigation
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
            <button type="button"
                wire:click="setTab('calendar')"
                class="cbm-tab {{ $activeTab === 'calendar' ? 'active' : '' }}"
                style="white-space:nowrap; flex-shrink:0;">
                Schedule Calendar
                @if(count($upcomingSuggestions) > 0)
                    <span style="display:inline-block; margin-left:.35rem; padding:.08rem .42rem; border-radius:999px; font-size:.68rem; font-weight:800; background:rgba(245,158,11,.18); color:#fbbf24;">
                        {{ count($upcomingSuggestions) }} Saran
                    </span>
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
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#33A4FA;">Open / Progress</div>
            <div style="font-size:1.45rem; font-weight:900; color:#33A4FA; margin-top:.1rem;">{{ $summary['open'] }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#3A4EFB;">Closed</div>
            <div style="font-size:1.45rem; font-weight:900; color:#3A4EFB; margin-top:.1rem;">{{ $summary['closed'] }}</div>
        </div>
    </div>

    {{-- Rekap WO Berdasarkan AOC --}}
    <div class="mod-card" style="overflow:hidden; margin-bottom:1rem;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:.75rem; flex-wrap:wrap; padding:.8rem 1.15rem; border-bottom:1px solid var(--cbm-card-border);">
            <div>
                <div style="font-size:.82rem; font-weight:800; color:var(--cbm-text);">Rekap WO per AOC</div>
                <div class="mod-subtitle" style="font-size:.72rem;">Klik baris AOC untuk memfilter tabel WO di bawah.</div>
            </div>
            @if($aocFilter !== '')
                <button type="button" wire:click="setAocFilter('')" class="mod-btn-outline" style="padding:.28rem .7rem; font-size:.74rem;">
                    Tampilkan Semua AOC
                </button>
            @endif
        </div>
        <div class="mod-table-wrap">
            <table class="mod-table" style="width:100%; text-align:left;">
                <thead>
                    <tr>
                        <th>AOC</th>
                        <th>Maskapai</th>
                        <th style="text-align:right;">Total WO</th>
                        <th style="text-align:right;">DJA WO</th>
                        <th style="text-align:right;">Unplanned</th>
                        <th style="text-align:right;">Manual</th>
                        <th style="text-align:right;">Open</th>
                        <th style="text-align:right;">Closed</th>
                        <th style="text-align:right;">% Closed</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($aocBreakdown as $aocRow)
                        @php
                            $isAocActive = strtoupper($aocFilter) === $aocRow['code'];
                        @endphp
                        <tr wire:key="fum-aoc-sum-{{ $aocRow['code'] }}"
                            wire:click="setAocFilter('{{ $aocRow['code'] }}')"
                            style="cursor:pointer; {{ $isAocActive ? 'background:rgba(63,95,224,.14);' : '' }}">
                            <td style="font-weight:900; color:{{ $isAocActive ? 'var(--cbm-blue,#3F5FE0)' : 'var(--cbm-text)' }};">
                                {{ $aocRow['code'] }}
                            </td>
                            <td style="font-weight:600;">{{ $aocRow['name'] }}</td>
                            <td style="text-align:right; font-weight:800;">{{ number_format($aocRow['total']) }}</td>
                            <td style="text-align:right; color:#60a5fa; font-weight:700;">{{ number_format($aocRow['dja_wo']) }}</td>
                            <td style="text-align:right; color:#a78bfa; font-weight:700;">{{ number_format($aocRow['unplanned_wo']) }}</td>
                            <td style="text-align:right;">{{ number_format($aocRow['manual']) }}</td>
                            <td style="text-align:right; color:{{ $aocRow['open'] > 0 ? '#33A4FA' : 'var(--cbm-text-muted)' }}; font-weight:700;">{{ number_format($aocRow['open']) }}</td>
                            <td style="text-align:right; color:#3A4EFB; font-weight:700;">{{ number_format($aocRow['closed']) }}</td>
                            <td style="text-align:right; font-weight:800;">{{ number_format($aocRow['closed_pct'], 1) }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Filters & Search --}}
    <div class="mod-card fum-filter-card">
        <div class="fum-filter-top">
            <div class="fum-filter-search-group">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search WO No., Reg AC, AOC, Description, Chemical..." class="cbm-input-control fum-search-input">
                @if($search !== '' || $stationFilter !== '' || $sourceFilter !== '' || $statusFilter !== '' || $aocFilter !== '' || $dateFrom !== '' || $dateTo !== '')
                    <button type="button" wire:click="resetWoFilters" class="mod-btn-outline fum-reset-btn">
                        Reset
                    </button>
                @endif
            </div>
            <div style="font-size:.82rem; font-weight:700; color:var(--cbm-text-muted); white-space:nowrap;">
                Total: {{ $records->total() }} Records
            </div>
        </div>

        <div class="fum-filter-grid">
            <div class="fum-filter-field">
                <label class="fum-filter-label">AOC</label>
                <select wire:model.live="aocFilter" class="cbm-select-control fum-filter-control" aria-label="Filter AOC">
                    <option value="">All AOC</option>
                    @foreach($aocBreakdown as $aocOpt)
                        <option value="{{ $aocOpt['code'] }}">{{ $aocOpt['code'] }} &mdash; {{ $aocOpt['name'] }} &middot; {{ $aocOpt['total'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="fum-filter-field">
                <label class="fum-filter-label">Station</label>
                <select wire:model.live="stationFilter" class="cbm-select-control fum-filter-control" aria-label="Filter Station">
                    <option value="">All Stations</option>
                    @foreach($stations as $st)
                        <option value="{{ $st->kode }}">{{ $st->kode }}</option>
                    @endforeach
                </select>
            </div>

            <div class="fum-filter-field">
                <label class="fum-filter-label">Source</label>
                <select wire:model.live="sourceFilter" class="cbm-select-control fum-filter-control" aria-label="Filter Source">
                    <option value="">All Sources</option>
                    <option value="DJA WO">DJA WO</option>
                    <option value="Unplanned WO">Unplanned WO</option>
                    <option value="Manual Record">Manual Record</option>
                    <option value="Daily Report">Daily Report</option>
                </select>
            </div>

            <div class="fum-filter-field">
                <label class="fum-filter-label">Status</label>
                <select wire:model.live="statusFilter" class="cbm-select-control fum-filter-control" aria-label="Filter Status">
                    <option value="">All Status</option>
                    <option value="Open">Open</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Closed">Closed</option>
                </select>
            </div>

            <div class="fum-filter-field">
                <label class="fum-filter-label">Dari Tanggal</label>
                <input type="date" wire:model.live="dateFrom" class="cbm-input-control fum-filter-control" aria-label="Dari Tanggal" title="Dari Tanggal">
            </div>

            <div class="fum-filter-field">
                <label class="fum-filter-label">Sampai Tanggal</label>
                <input type="date" wire:model.live="dateTo" class="cbm-input-control fum-filter-control" aria-label="Sampai Tanggal" title="Sampai Tanggal">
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
                        <th>WO No.</th>
                        <th>Reg AC</th>
                        <th>AOC</th>
                        <th>Date</th>
                        <th>Station</th>
                        <th>Description</th>
                        <th>Chemical</th>
                        <th>Dosage</th>
                        <th>Performed By</th>
                        <th>Status</th>
                        <th>Source</th>
                        @if($canManage)
                            <th style="text-align:right;">Action</th>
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
                                'Daily Report' => 'background:rgba(16,185,129,.14);color:#3A4EFB;border:1px solid rgba(16,185,129,.3);',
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
                            @php
                                $rAoc = $rowAocMap[$r->id] ?? ['code' => ($r->operator ?: '-'), 'name' => ($r->operator ?: '-')];
                            @endphp
                            <td style="white-space:nowrap;">
                                <span title="{{ $rAoc['name'] }}" style="display:inline-block; padding:.14rem .46rem; border-radius:6px; font-size:.7rem; font-weight:800; background:rgba(63,95,224,.12); color:var(--cbm-blue,#3F5FE0); border:1px solid rgba(63,95,224,.28);">
                                    {{ $rAoc['code'] }}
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
                            <td colspan="{{ $canManage ? 13 : 12 }}" style="text-align:center; padding:2.5rem 1rem; color:var(--cbm-text-muted);">
                                Belum ada catatan WO Fumigasi yang sesuai filter.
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
    @elseif($activeTab === 'monitoring')
    {{-- Airline Interval Filter Pills --}}
    <div class="mod-card" style="padding:.95rem 1.25rem; margin-bottom:1rem;">
        <div style="display:flex; align-items:center; gap:.55rem; flex-wrap:wrap;">
            <span style="font-size:.74rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--cbm-text-muted); margin-right:.25rem;">
                Airline Interval:
            </span>
            <button type="button"
                wire:click="setAirlineFilter('')"
                class="mod-btn-outline fum-pill-btn"
                style="{{ $airlineFilter === '' ? 'background:var(--cbm-blue,#3F5FE0); color:#fff; border-color:transparent;' : '' }}">
                All &middot; {{ number_format(array_sum($airlineCounts)) }}
            </button>
            @foreach($airlineIntervals as $code => $info)
                <button type="button"
                    wire:click="setAirlineFilter('{{ $code }}')"
                    class="mod-btn-outline fum-pill-btn"
                    style="{{ $airlineFilter === $code ? 'background:var(--cbm-blue,#3F5FE0); color:#fff; border-color:transparent;' : '' }}">
                    <strong>{{ $code }}</strong> &middot; {{ $info['name'] }} &middot; {{ $info['months'] }} Mo &middot; {{ number_format($airlineCounts[$code] ?? 0) }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Rekap Monitoring Interval Berdasarkan AOC --}}
    <div class="mod-card" style="overflow:hidden; margin-bottom:1rem;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:.75rem; flex-wrap:wrap; padding:.75rem 1.15rem; border-bottom:1px solid var(--cbm-card-border);">
            <strong style="font-size:.82rem; color:var(--cbm-text);">Ringkasan Interval per AOC</strong>
            @if($airlineFilter !== '')
                <button type="button" wire:click="setAirlineFilter('')" class="mod-btn-outline" style="padding:.25rem .65rem; font-size:.72rem;">
                    Tampilkan Semua AOC
                </button>
            @endif
        </div>
        <div class="mod-table-wrap">
            <table class="mod-table" style="width:100%; text-align:left;">
                <thead>
                    <tr>
                        <th>AOC</th>
                        <th>Maskapai</th>
                        <th>Interval</th>
                        <th style="text-align:right;">Total Fleet</th>
                        <th style="text-align:right;">Compliant</th>
                        <th style="text-align:right;">Due Soon</th>
                        <th style="text-align:right;">Overdue</th>
                        <th style="text-align:right;">No Record</th>
                        <th style="text-align:right;">% Compliant</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($monitoringAocBreakdown as $mAoc)
                        @php
                            $isMonActive = $airlineFilter === $mAoc['code'];
                        @endphp
                        <tr wire:key="fum-mon-aoc-{{ $mAoc['code'] }}"
                            wire:click="setAirlineFilter('{{ $mAoc['code'] }}')"
                            style="cursor:pointer; {{ $isMonActive ? 'background:rgba(63,95,224,.14);' : '' }}">
                            <td style="font-weight:900;">{{ $mAoc['code'] }}</td>
                            <td style="font-weight:600;">{{ $mAoc['name'] }}</td>
                            <td style="white-space:nowrap;">{{ $mAoc['interval_months'] }} Mo</td>
                            <td style="text-align:right; font-weight:800;">{{ number_format($mAoc['total']) }}</td>
                            <td style="text-align:right; color:#3A4EFB; font-weight:700;">{{ number_format($mAoc['compliant']) }}</td>
                            <td style="text-align:right; color:#33A4FA; font-weight:700;">{{ number_format($mAoc['due_soon']) }}</td>
                            <td style="text-align:right; color:#252943; font-weight:700;">{{ number_format($mAoc['overdue']) }}</td>
                            <td style="text-align:right; color:var(--cbm-text-muted);">{{ number_format($mAoc['no_record']) }}</td>
                            <td style="text-align:right; font-weight:800;">{{ number_format($mAoc['compliant_pct'], 1) }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Monitoring KPIs --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:.75rem; margin-bottom:1rem;">
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase;">Total Fleet</div>
            <div style="font-size:1.45rem; font-weight:900; margin-top:.1rem;">{{ number_format($monitoringSummary['total']) }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#3A4EFB;">Compliant</div>
            <div style="font-size:1.45rem; font-weight:900; color:#3A4EFB; margin-top:.1rem;">{{ number_format($monitoringSummary['compliant']) }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#33A4FA;">Due Soon</div>
            <div style="font-size:1.45rem; font-weight:900; color:#33A4FA; margin-top:.1rem;">{{ number_format($monitoringSummary['due_soon']) }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#252943;">Overdue</div>
            <div style="font-size:1.45rem; font-weight:900; color:#252943; margin-top:.1rem;">{{ number_format($monitoringSummary['overdue']) }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#94a3b8;">No Record</div>
            <div style="font-size:1.45rem; font-weight:900; color:#94a3b8; margin-top:.1rem;">{{ number_format($monitoringSummary['no_record']) }}</div>
        </div>
    </div>

    {{-- Monitoring Filters --}}
    <div class="mod-card fum-filter-card">
        <div class="fum-filter-top">
            <div class="fum-filter-search-group">
                <input type="text" wire:model.live.debounce.300ms="monitoringSearch" placeholder="Search Reg AC, Type, Airline, WO No..." class="cbm-input-control fum-search-input">
                @if($monitoringSearch !== '' || $monitoringStatusFilter !== '' || $monitoringAcStatusFilter !== 'Aktif' || $airlineFilter !== '' || $monitoringDateFrom !== '' || $monitoringDateTo !== '')
                    <button type="button" wire:click="resetMonitoringFilters" class="mod-btn-outline fum-reset-btn">
                        Reset
                    </button>
                @endif
            </div>
            <div style="font-size:.82rem; font-weight:700; color:var(--cbm-text-muted); white-space:nowrap;">
                Showing: {{ number_format($monitoringRows->total()) }} AC
            </div>
        </div>

        <div class="fum-filter-grid">
            <div class="fum-filter-field">
                <label class="fum-filter-label">Status</label>
                <select wire:model.live="monitoringStatusFilter" class="cbm-select-control fum-filter-control" aria-label="Filter Monitoring Status">
                    <option value="">All Status</option>
                    <option value="OVERDUE">Overdue</option>
                    <option value="DUE_SOON">Due Soon</option>
                    <option value="COMPLIANT">Compliant</option>
                    <option value="NO_RECORD">No Record</option>
                </select>
            </div>

            <div class="fum-filter-field">
                <label class="fum-filter-label">Status A/C</label>
                <select wire:model.live="monitoringAcStatusFilter" class="cbm-select-control fum-filter-control" aria-label="Filter AC Status">
                    <option value="Aktif">A/C Aktif</option>
                    <option value="">All A/C</option>
                    <option value="AOG">AOG Only</option>
                </select>
            </div>

            <div class="fum-filter-field">
                <label class="fum-filter-label">Basis Tanggal</label>
                <select wire:model.live="monitoringDateField" class="cbm-select-control fum-filter-control" aria-label="Jenis Tanggal Monitoring">
                    <option value="next_due">Next Due</option>
                    <option value="last_date">Last Fumigation</option>
                </select>
            </div>

            <div class="fum-filter-field">
                <label class="fum-filter-label">Dari Tanggal</label>
                <input type="date" wire:model.live="monitoringDateFrom" class="cbm-input-control fum-filter-control" aria-label="Dari Tanggal Monitoring" title="Dari Tanggal">
            </div>

            <div class="fum-filter-field">
                <label class="fum-filter-label">Sampai Tanggal</label>
                <input type="date" wire:model.live="monitoringDateTo" class="cbm-input-control fum-filter-control" aria-label="Sampai Tanggal Monitoring" title="Sampai Tanggal">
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
                        <th>Reg AC</th>
                        <th>Airline</th>
                        <th>Interval</th>
                        <th>Last Fumigation</th>
                        <th>Next Due</th>
                        <th>Remaining</th>
                        <th>Status</th>
                        @if($canManage)
                            <th style="text-align:right;">Action</th>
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
                                'DUE_SOON' => 'DUE SOON',
                                'COMPLIANT' => 'COMPLIANT',
                                default => 'NO RECORD',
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
                            <td style="white-space:nowrap; font-weight:700;">{{ $row['interval_months'] }} Mo</td>
                            <td style="white-space:nowrap;">
                                @if($row['last_date'])
                                    <div style="font-weight:700;">{{ \Carbon\Carbon::parse($row['last_date'])->format('d M Y') }}</div>
                                    <div class="mod-subtitle" style="font-size:.7rem;">
                                        WO {{ $row['last_wo_number'] }}{{ $row['last_station'] ? ' · '.$row['last_station'] : '' }}
                                    </div>
                                @else
                                    <span class="mod-subtitle" style="font-size:.76rem;">No record</span>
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
                                    <span style="color:#f87171;">Over {{ abs($days) }}d</span>
                                @elseif($days === 0)
                                    <span style="color:#fbbf24;">Today</span>
                                @else
                                    <span style="color:{{ $mStatus === 'DUE_SOON' ? '#fbbf24' : '#34d399' }};">{{ $days }}d left</span>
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
                                Tidak ada Reg AC yang cocok dengan filter monitoring.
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
    @else
    {{-- Schedule Calendar Tab --}}
    <div class="mod-card" style="padding:.95rem 1.25rem; margin-bottom:1rem;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:.75rem; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; gap:.55rem; flex-wrap:wrap;">
                <span style="font-size:.74rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--cbm-text-muted); margin-right:.25rem;">
                    Airline:
                </span>
                <button type="button"
                    wire:click="setAirlineFilter('')"
                    class="mod-btn-outline fum-pill-btn"
                    style="{{ $airlineFilter === '' ? 'background:var(--cbm-blue,#3F5FE0); color:#fff; border-color:transparent;' : '' }}">
                    All
                </button>
                @foreach($airlineIntervals as $code => $info)
                    <button type="button"
                        wire:click="setAirlineFilter('{{ $code }}')"
                        class="mod-btn-outline fum-pill-btn"
                        style="{{ $airlineFilter === $code ? 'background:var(--cbm-blue,#3F5FE0); color:#fff; border-color:transparent;' : '' }}">
                        <strong>{{ $code }}</strong> &middot; {{ $info['months'] }} Mo
                    </button>
                @endforeach
            </div>

            <select wire:model.live="monitoringAcStatusFilter" class="cbm-select-control" style="min-width:160px; height:2.5rem; font-size:.84rem; padding:.45rem 2.2rem .45rem .8rem;" aria-label="Filter AC Status">
                <option value="Aktif">A/C Aktif</option>
                <option value="">All A/C</option>
                <option value="AOG">AOG Only</option>
            </select>
        </div>
    </div>

    {{-- Upcoming Fumigation Suggestions Strip (<= 14 hari) --}}
    <div class="mod-card" style="padding:.85rem 1.1rem; margin-bottom:1rem;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:.5rem; flex-wrap:wrap; margin-bottom:.5rem;">
            <strong style="font-size:.82rem; color:var(--cbm-text);">Saran Jadwal Fumigasi (14 Hari Ke Depan)</strong>
            <span style="font-size:.72rem; color:var(--cbm-text-muted);">{{ count($upcomingSuggestions) }} Reg AC</span>
        </div>
        @if(count($upcomingSuggestions) > 0)
            <div class="fum-sugg-strip">
                @foreach(array_slice($upcomingSuggestions, 0, 12) as $sugg)
                    @php
                        $sDate = $sugg['next_due_date'];
                        $sDays = (int) $sugg['days_remaining'];
                        $sDaysLabel = $sDays === 0 ? 'Hari ini' : $sDays.' hari lagi';
                    @endphp
                    <button type="button"
                        wire:click="selectCalendarDate('{{ $sDate }}')"
                        class="fum-sugg-btn">
                        <span>{{ \Carbon\Carbon::parse($sDate)->format('d M') }}</span>
                        <span>&middot;</span>
                        <strong>{{ $sugg['aircraft_registration'] }}</strong>
                        <span style="opacity:.78;">({{ $sugg['airline_code'] }} &middot; {{ $sDaysLabel }})</span>
                    </button>
                @endforeach
            </div>
        @else
            <div style="font-size:.78rem; color:var(--cbm-text-muted);">
                Belum ada Reg AC yang masuk jadwal fumigasi dalam 14 hari ke depan.
            </div>
        @endif
    </div>

    <div class="fum-cal-shell">
        {{-- Left / Top: Monthly Calendar Grid --}}
        <div class="mod-card" style="overflow:hidden;">
            <div class="fum-cal-head">
                <div class="fum-cal-nav">
                    <button type="button" wire:click="prevCalendarMonth" class="fum-cal-nav-btn" aria-label="Previous month">&lsaquo;</button>
                    <strong style="font-size:.96rem; min-width:8.5rem; text-align:center;">{{ $calendarMonthLabel }}</strong>
                    <button type="button" wire:click="nextCalendarMonth" class="fum-cal-nav-btn" aria-label="Next month">&rsaquo;</button>
                    <button type="button" wire:click="goToCalendarToday" class="fum-cal-nav-btn" style="font-size:.74rem; margin-left:.25rem;">Today</button>
                </div>
                <div class="fum-cal-legend">
                    <span><span class="fum-cal-dot" style="background:#252943;"></span>Overdue</span>
                    <span><span class="fum-cal-dot" style="background:#33A4FA;"></span>Due Soon</span>
                    <span><span class="fum-cal-dot" style="background:#3A4EFB;"></span>Scheduled</span>
                </div>
            </div>

            <div class="fum-cal-weekdays">
                @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $wd)
                    <div class="fum-cal-weekday">{{ $wd }}</div>
                @endforeach
            </div>

            <div class="fum-cal-grid">
                @foreach($calendarWeeks as $week)
                    @foreach($week as $cell)
                        @php
                            $itemCount = count($cell['items']);
                            $cellCls = trim(
                                'fum-cal-cell'
                                .(! $cell['in_month'] ? ' is-muted' : '')
                                .($cell['is_today'] ? ' is-today' : '')
                                .($cell['is_selected'] ? ' is-selected' : '')
                            );
                            $countStyle = $cell['has_overdue']
                                ? 'background:rgba(239,68,68,.2);color:#f87171;'
                                : ($cell['has_due_soon']
                                    ? 'background:rgba(245,158,11,.2);color:#fbbf24;'
                                    : 'background:rgba(16,185,129,.2);color:#34d399;');
                        @endphp
                        <button type="button"
                            wire:click="selectCalendarDate('{{ $cell['date'] }}')"
                            wire:key="fum-cal-day-{{ $cell['date'] }}"
                            class="{{ $cellCls }}"
                            aria-label="{{ $cell['date'] }}{{ $itemCount > 0 ? ', '.$itemCount.' Reg AC' : '' }}">
                            <div class="fum-cal-day-row">
                                <span class="fum-cal-day-num">{{ $cell['day'] }}</span>
                                @if($itemCount > 0)
                                    <span style="font-size:.62rem; font-weight:800; color:var(--cbm-text-muted);">{{ $itemCount }}</span>
                                @endif
                            </div>

                            @if($itemCount > 0)
                                <div class="fum-cal-chips">
                                    @foreach(array_slice($cell['items'], 0, 3) as $cItem)
                                        @php
                                            $chipCls = match ($cItem['monitoring_status']) {
                                                'OVERDUE' => 'is-overdue',
                                                'DUE_SOON' => 'is-due-soon',
                                                default => 'is-scheduled',
                                            };
                                        @endphp
                                        <span class="fum-cal-chip {{ $chipCls }}">{{ $cItem['aircraft_registration'] }}</span>
                                    @endforeach
                                    @if($itemCount > 3)
                                        <span style="font-size:.62rem; font-weight:700; color:var(--cbm-text-muted);">+{{ $itemCount - 3 }} more</span>
                                    @endif
                                </div>

                                <span class="fum-cal-mobile-count" style="{{ $countStyle }}">
                                    {{ $itemCount }} AC
                                </span>
                            @endif
                        </button>
                    @endforeach
                @endforeach
            </div>
        </div>

        {{-- Right / Bottom: Selected Date Suggestion List + Overdue Backlog --}}
        <div style="display:flex; flex-direction:column; gap:1rem; min-width:0;">
            <div class="mod-card" style="padding:1rem;">
                @php
                    $selCarbon = \Carbon\Carbon::parse($activeSelectedDate)->startOfDay();
                    $selDiff = (int) now()->startOfDay()->diffInDays($selCarbon, false);
                    $selRelLabel = $selDiff === 0
                        ? 'Hari ini'
                        : ($selDiff > 0 ? $selDiff.' hari lagi' : 'Lewat '.abs($selDiff).' hari');
                    $selRelStyle = $selDiff < 0
                        ? 'background:rgba(239,68,68,.16);color:#f87171;'
                        : ($selDiff <= 14 ? 'background:rgba(245,158,11,.16);color:#fbbf24;' : 'background:rgba(16,185,129,.14);color:#34d399;');
                @endphp
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:.5rem; flex-wrap:wrap; margin-bottom:.75rem;">
                    <div>
                        <div style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:var(--cbm-text-muted);">Saran Fumigasi</div>
                        <h3 style="margin:.12rem 0 0; font-size:1rem; font-weight:800;">{{ $selCarbon->format('d M Y') }}</h3>
                    </div>
                    <div style="display:flex; align-items:center; gap:.35rem;">
                        <span style="padding:.16rem .5rem; border-radius:999px; font-size:.68rem; font-weight:800; {{ $selRelStyle }}">
                            {{ $selRelLabel }}
                        </span>
                        <span style="font-size:.74rem; font-weight:700; color:var(--cbm-text-muted);">{{ count($selectedDateItems) }} Reg AC</span>
                    </div>
                </div>

                @if(count($selectedDateItems) > 0)
                    <div style="display:flex; flex-direction:column; gap:.55rem;">
                        @foreach($selectedDateItems as $item)
                            @php
                                $itemBadge = match ($item['monitoring_status']) {
                                    'OVERDUE' => 'background:rgba(239,68,68,.16);color:#f87171;border:1px solid rgba(239,68,68,.32);',
                                    'DUE_SOON' => 'background:rgba(245,158,11,.16);color:#fbbf24;border:1px solid rgba(245,158,11,.32);',
                                    default => 'background:rgba(16,185,129,.14);color:#34d399;border:1px solid rgba(16,185,129,.3);',
                                };
                                $itemDays = $item['days_remaining'];
                                $itemRel = $itemDays === null
                                    ? '-'
                                    : ($itemDays < 0 ? 'Lewat '.abs($itemDays).' hari' : ($itemDays === 0 ? 'Hari ini' : $itemDays.' hari lagi'));
                            @endphp
                            <div class="fum-panel-item" wire:key="fum-cal-item-{{ $item['aircraft_registration'] }}">
                                <div style="display:flex; align-items:center; justify-content:space-between; gap:.5rem; flex-wrap:wrap;">
                                    <div style="display:flex; align-items:center; gap:.4rem; flex-wrap:wrap;">
                                        <span style="font-weight:900; font-size:.88rem; color:var(--cbm-text);">{{ $item['aircraft_registration'] }}</span>
                                        <span style="font-size:.7rem; font-weight:700; color:var(--cbm-text-muted);">{{ $item['airline_code'] }}{{ $item['aircraft_type'] ? ' · '.$item['aircraft_type'] : '' }}</span>
                                    </div>
                                    <span style="padding:.12rem .45rem; border-radius:999px; font-size:.66rem; font-weight:800; {{ $itemBadge }}">
                                        {{ $itemRel }}
                                    </span>
                                </div>
                                <div style="font-size:.73rem; color:var(--cbm-text-muted); line-height:1.4;">
                                    Interval {{ $item['interval_months'] }} Mo
                                    @if($item['last_date'])
                                        &middot; Last {{ \Carbon\Carbon::parse($item['last_date'])->format('d M Y') }} (WO {{ $item['last_wo_number'] }})
                                    @endif
                                </div>
                                <div style="display:flex; align-items:center; justify-content:space-between; gap:.5rem; flex-wrap:wrap;">
                                    @if($item['open_wo_number'])
                                        <span style="padding:.1rem .42rem; border-radius:999px; font-size:.66rem; font-weight:700; background:rgba(59,130,246,.14); color:#60a5fa; border:1px solid rgba(59,130,246,.3);">
                                            WO Open: {{ $item['open_wo_number'] }}
                                        </span>
                                    @else
                                        <span style="font-size:.7rem; color:var(--cbm-text-muted);">Belum ada WO open</span>
                                    @endif

                                    @if($canManage)
                                        <button type="button"
                                            wire:click="openCreateModal('{{ $item['aircraft_registration'] }}', '{{ $activeSelectedDate }}')"
                                            class="mod-btn-primary"
                                            style="padding:.24rem .62rem; font-size:.72rem;">
                                            + Catat WO
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="font-size:.8rem; color:var(--cbm-text-muted); line-height:1.5;">
                        Tidak ada jadwal fumigasi pada tanggal {{ $selCarbon->format('d M Y') }}.
                    </div>
                    @if(count($monthDueDates) > 0)
                        <div style="margin-top:.7rem;">
                            <div style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:var(--cbm-text-muted); margin-bottom:.38rem;">
                                Tanggal Aktif Bulan Ini
                            </div>
                            <div style="display:flex; flex-wrap:wrap; gap:.35rem;">
                                @foreach(array_slice($monthDueDates, 0, 12) as $mDate)
                                    <button type="button"
                                        wire:click="selectCalendarDate('{{ $mDate }}')"
                                        class="mod-btn-outline"
                                        style="padding:.22rem .55rem; font-size:.72rem; border-radius:999px;">
                                        {{ \Carbon\Carbon::parse($mDate)->format('d M') }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endif
            </div>

            @if(count($overdueRows) > 0)
                <div class="mod-card" style="padding:1rem;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:.5rem; margin-bottom:.65rem;">
                        <strong style="font-size:.84rem; color:#f87171;">Overdue ({{ count($overdueRows) }} Reg AC)</strong>
                        <span style="font-size:.7rem; color:var(--cbm-text-muted);">Perlu prioritas</span>
                    </div>
                    <div style="display:flex; flex-direction:column; gap:.42rem; max-height:14rem; overflow-y:auto;">
                        @foreach(array_slice($overdueRows, 0, 15) as $ov)
                            <button type="button"
                                wire:click="selectCalendarDate('{{ $ov['next_due_date'] }}')"
                                style="text-align:left; display:flex; align-items:center; justify-content:space-between; gap:.5rem; width:100%; padding:.45rem .65rem; border-radius:.55rem; border:1px solid rgba(239,68,68,.28); background:rgba(239,68,68,.08); color:var(--cbm-text); cursor:pointer; font-family:inherit; font-size:.76rem;">
                                <span><strong>{{ $ov['aircraft_registration'] }}</strong> &middot; {{ $ov['airline_code'] }}</span>
                                <span style="color:#f87171; font-weight:700; white-space:nowrap;">{{ \Carbon\Carbon::parse($ov['next_due_date'])->format('d M') }} (Lewat {{ abs((int) $ov['days_remaining']) }}h)</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
    @endif

    {{-- Create / Edit Modal --}}
    @if($showModal)
        <div class="cbm-modal-overlay" wire:keydown.escape="closeModal">
            <div class="cbm-modal-panel" style="max-width:560px;">
                <div class="cbm-modal-header">
                    <h3 class="cbm-modal-title" style="margin:0;">
                        {{ $editingId ? 'Edit Catatan WO Fumigasi' : 'Catat WO Fumigasi' }}
                    </h3>
                    <button type="button" wire:click="closeModal" class="cbm-modal-close" aria-label="Tutup">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                    </button>
                </div>

                <form wire:submit.prevent="save">
                    <div class="cbm-modal-body">
                        <div class="fum-modal-grid-2">
                            <div>
                                <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">WO No. *</label>
                                <input type="text" wire:model="wo_number" data-nodoc-input placeholder="Contoh: WO-FUM-2026-01" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                @error('wo_number') <span style="color:var(--cbm-status-danger-text, #252943); font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Reg AC *</label>
                                <input type="text" wire:model="aircraft_registration" placeholder="Contoh: PK-LQF" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                @error('aircraft_registration') <span style="color:var(--cbm-status-danger-text, #252943); font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="fum-modal-grid-3">
                            <div>
                                <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Date *</label>
                                <input type="date" wire:model="date" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                @error('date') <span style="color:var(--cbm-status-danger-text, #252943); font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Station *</label>
                                <select wire:model="station" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                    @foreach($stations as $st)
                                        <option value="{{ $st->kode }}">{{ $st->kode }}{{ $st->kota ? ' ('.$st->kota.')' : '' }}</option>
                                    @endforeach
                                </select>
                                @error('station') <span style="color:var(--cbm-status-danger-text, #252943); font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Status *</label>
                                <select wire:model="status" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                    <option value="Open">Open</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Closed">Closed</option>
                                </select>
                                @error('status') <span style="color:var(--cbm-status-danger-text, #252943); font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div style="margin-bottom:.85rem;">
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Description</label>
                            <input type="text" wire:model="description" placeholder="Fumigasi Cockpit & Cabin Area" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                            @error('description') <span style="color:var(--cbm-status-danger-text, #252943); font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>

                        <div class="fum-modal-grid-2">
                            <div>
                                <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Chemical</label>
                                <input type="text" wire:model="chemical_used" list="fum-chemicals-list" placeholder="Permethrin 10%" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                <datalist id="fum-chemicals-list">
                                    @foreach($chemicals as $chem)
                                        <option value="{{ $chem }}"></option>
                                    @endforeach
                                </datalist>
                            </div>
                            <div>
                                <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Dosage</label>
                                <input type="text" wire:model="dosage" placeholder="2 Canister / 150ml" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                            </div>
                        </div>

                        <div style="margin-bottom:.85rem;">
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Performed By</label>
                            <input type="text" wire:model="performed_by" placeholder="Nama teknisi / tim fumigasi" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                        </div>

                        <div>
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Remarks</label>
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
