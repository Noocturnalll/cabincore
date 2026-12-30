<div>
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-purple">NSRDI Overdue Management</div>
            <div class="mod-title">NSRDI Overdue</div>
            <div class="mod-subtitle" style="display:flex; align-items:center; gap:0.6rem; flex-wrap:wrap;">
                <span>NSRDI overdue, due date, dan status otomatis dari Bank Data &amp; Daily Report.</span>
                @if($rotationSnapshot['has_rotation'] ?? false)
                    @php
                        $rotDateLabel = ! empty($rotationSnapshot['latest_date'])
                            ? \Carbon\Carbon::parse($rotationSnapshot['latest_date'])->format('d M Y')
                            : 'Aktif';
                    @endphp
                    <span style="display:inline-flex; align-items:center; gap:0.35rem; font-size:0.72rem; font-weight:700; padding:0.15rem 0.55rem; border-radius:999px; background:rgba(16,185,129,0.14); color:#059669; border:1px solid rgba(16,185,129,0.35);" title="Status A/C diambil secara live dari AC Rotation terbaru ({{ $rotationSnapshot['tracked_count'] ?? 0 }} pesawat)">
                        Sync AC Rotation: {{ $rotDateLabel }}
                    </span>
                @endif
            </div>
        </div>
        <div class="mod-actions" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <button wire:click="syncData" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="syncData" style="display: inline-flex; align-items: center; justify-content: center; min-width: 8.5rem;" title="Sinkronkan nomor defect dengan Bank Data / Daily Report">
                <span wire:loading.remove wire:target="syncData">
                    <span style="display:inline-flex;align-items:center;gap:.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.15rem;height:1.15rem;"><path fill-rule="evenodd" d="M4 2a1 1 0 011 1v2.101a7.002 7.002 0 0111.601 2.566 1 1 0 11-1.885.666A5.002 5.002 0 005.999 7H9a1 1 0 010 2H4a1 1 0 01-1-1V3a1 1 0 011-1zm.008 9.057a1 1 0 011.276.61A5.002 5.002 0 0014.001 13H11a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0v-2.101a7.002 7.002 0 01-11.601-2.566 1 1 0 01.61-1.276z" clip-rule="evenodd" /></svg>
                        Sync Status
                    </span>
                </span>
                <span wire:loading wire:target="syncData">
                    <span style="display:inline-flex;align-items:center;gap:.4rem;">
                        <svg style="width:1.15rem;height:1.15rem;animation:spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" opacity="0.25"></circle><path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" opacity="0.75"></path></svg>
                        Sinkronisasi...
                    </span>
                </span>
            </button>
            <button wire:click="exportData" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="exportData" style="display: inline-flex; align-items: center; justify-content: center; min-width: 8.75rem;">
                <span wire:loading.remove wire:target="exportData">
                    <span style="display:inline-flex;align-items:center;gap:.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.15rem;height:1.15rem;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                        Export Excel
                    </span>
                </span>
                <span wire:loading wire:target="exportData">
                    <span style="display:inline-flex;align-items:center;gap:.4rem;">
                        <svg style="width:1.15rem;height:1.15rem;animation:spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" opacity="0.25"></circle><path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" opacity="0.75"></path></svg>
                        Mengexport...
                    </span>
                </span>
            </button>
            <button wire:click="$set('isImportModalOpen', true)" class="mod-btn-primary" style="display:inline-flex;align-items:center;gap:.4rem;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.15rem;height:1.15rem;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                Import Excel
            </button>
        </div>
    </div>

    {{-- Executive Stat Summary Cards --}}
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
        <div class="cbm-kpi-card cbm-kpi-orange">
            <div class="cbm-kpi-header">
                <span class="cbm-kpi-label">Open Defect</span>
                <div class="cbm-kpi-icon-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.15rem;height:1.15rem;"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd" /></svg>
                </div>
            </div>
            <div class="cbm-kpi-value">{{ number_format($openCount) }}</div>
            <div class="cbm-kpi-sub">Pending cabin action</div>
        </div>

        <div class="cbm-kpi-card cbm-kpi-red">
            <div class="cbm-kpi-header">
                <span class="cbm-kpi-label">Past Due Date</span>
                <div class="cbm-kpi-icon-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.15rem;height:1.15rem;"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" /></svg>
                </div>
            </div>
            <div class="cbm-kpi-value">{{ number_format($overduePassCount) }}</div>
            <div class="cbm-kpi-sub">Past allowable due date</div>
        </div>

        <div class="cbm-kpi-card cbm-kpi-green">
            <div class="cbm-kpi-header">
                <span class="cbm-kpi-label">Closed / Solved</span>
                <div class="cbm-kpi-icon-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.15rem;height:1.15rem;"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" /></svg>
                </div>
            </div>
            <div class="cbm-kpi-value">{{ number_format($closedCount) }}</div>
            <div class="cbm-kpi-sub">Synced to Data Bank</div>
        </div>

        <div class="cbm-kpi-card cbm-kpi-purple">
            <div class="cbm-kpi-header">
                <span class="cbm-kpi-label">Total Database</span>
                <div class="cbm-kpi-icon-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.15rem;height:1.15rem;"><path d="M2 3a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H3a1 1 0 01-1-1V3zm0 6a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H3a1 1 0 01-1-1V9zm1 5a1 1 0 00-1 1v2a1 1 0 001 1h14a1 1 0 001-1v-2a1 1 0 00-1-1H3z" /></svg>
                </div>
            </div>
            <div class="cbm-kpi-value">{{ number_format($allCount) }}</div>
            <div class="cbm-kpi-sub">Total Overdue Records</div>
        </div>
    </div>

    {{-- ════ OVERDUE PIVOT MATRIX CARD (SHEET1 STYLE) ════ --}}
    <div x-data="{ openMatrix: true }" class="mod-card nsrdi-pivot-card" style="margin-bottom: 1.25rem;">
        <div class="nsrdi-pivot-header">
            <div style="display:flex; align-items:center; gap:0.5rem;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.25rem;height:1.25rem;color:var(--cbm-text);"><path fill-rule="evenodd" d="M2 3.75A.75.75 0 012.75 3h14.5a.75.75 0 01.75.75v12.5a.75.75 0 01-.75.75H2.75a.75.75 0 01-.75-.75V3.75zm1.5 1.5v3.5h5.5v-3.5h-5.5zm7 0v3.5h6v-3.5h-6zm6 5h-6v3.5h6v-3.5zm0 5h-6v3.5h6v-3.5zm-7.5 3.5v-3.5h-5.5v3.5h5.5zm-5.5-5h5.5v-3.5h-5.5v3.5z" clip-rule="evenodd"/></svg>
                <span style="font-weight:800; font-size:0.95rem; color:var(--cbm-text);">Overdue Pivot</span>
                <span style="font-size:0.72rem; padding:0.15rem 0.5rem; border-radius:999px; background:var(--cbm-status-warning-bg); color:var(--cbm-status-warning-text); font-weight:700;">Open Overdue Active</span>
            </div>
            <button type="button" @click="openMatrix = !openMatrix" class="mod-btn-outline" style="font-size:0.75rem; padding:0.25rem 0.6rem;">
                <span x-text="openMatrix ? 'Sembunyikan Pivot' : 'Tampilkan Pivot'">Sembunyikan Pivot</span>
            </button>
        </div>

        <div x-show="openMatrix"
             x-transition:enter="nsrdi-fade-enter"
             x-transition:enter-start="nsrdi-fade-enter-start"
             x-transition:enter-end="nsrdi-fade-enter-end"
             style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.25rem; margin-top: 0.85rem;">
            {{-- Pivot 1: Month Due Matrix --}}
            <div class="nsrdi-pivot-box">
                <div style="font-size: 0.78rem; font-weight: 700; color: var(--cbm-text); margin-bottom: 0.5rem; display:flex; justify-content:space-between;">
                    <span>Rekap Jatuh Tempo — Month Due</span>
                    <span style="font-size:0.7rem; color:var(--cbm-text-muted);">Klik sel untuk filter</span>
                </div>
                <table style="width:100%; border-collapse: collapse; font-size: 0.75rem; text-align: center;">
                    <thead>
                        <tr class="nsrdi-pivot-thead-row">
                            <th style="padding: 0.35rem 0.5rem; text-align: left;">AOC</th>
                            @foreach($pivotMonthCols as $col)
                                <th style="padding: 0.35rem 0.4rem;">{{ $col }}</th>
                            @endforeach
                            <th style="padding: 0.35rem 0.5rem; font-weight: 800; color: var(--cbm-text);">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(array_merge($standardAocs, isset($monthMatrix['OTHER']) ? ['OTHER'] : []) as $aoc)
                            <tr class="nsrdi-pivot-tbody-row">
                                <td style="padding: 0.35rem 0.5rem; text-align: left; font-weight: 700; color: var(--cbm-text);">
                                    <span style="cursor:pointer;" wire:click="filterByPivot('month', '{{ $aoc }}', 'Total')">{{ $aoc }}</span>
                                </td>
                                @foreach($pivotMonthCols as $col)
                                    @php $cnt = $monthMatrix[$aoc][$col] ?? 0; @endphp
                                    <td style="padding: 0.35rem 0.4rem;">
                                        @if($cnt > 0)
                                            <span wire:click="filterByPivot('month', '{{ $aoc }}', '{{ $col }}')" style="cursor:pointer; font-weight:700; padding: 0.15rem 0.35rem; border-radius:4px; background: var(--cbm-status-warning-bg); color: var(--cbm-status-warning-text);" title="Filter {{ $aoc }} - {{ $col }}">{{ $cnt }}</span>
                                        @else
                                            <span style="color:var(--cbm-text-muted); opacity:0.4;">-</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td style="padding: 0.35rem 0.5rem; font-weight: 800; color: var(--cbm-text);">
                                    {{ $monthMatrix[$aoc]['total'] ?? 0 }}
                                </td>
                            </tr>
                        @endforeach
                        <tr class="nsrdi-pivot-tfoot-row">
                            <td style="padding: 0.4rem 0.5rem; text-align: left; color: var(--cbm-text);">GRAND TOTAL</td>
                            @foreach($pivotMonthCols as $col)
                                <td style="padding: 0.4rem 0.4rem; color: var(--cbm-text); font-weight: 800;">{{ $monthColTotals[$col] ?? 0 }}</td>
                            @endforeach
                            <td style="padding: 0.4rem 0.5rem; color: var(--cbm-text); font-weight: 800;">{{ $monthGrandTotal }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Pivot 2: Status Final TMM Matrix --}}
            <div class="nsrdi-pivot-box">
                <div style="font-size: 0.78rem; font-weight: 700; color: var(--cbm-text); margin-bottom: 0.5rem; display:flex; justify-content:space-between;">
                    <span>Rekap Status Penahan — Status Final TMM</span>
                    <span style="font-size:0.7rem; color:var(--cbm-text-muted);">Klik sel untuk filter</span>
                </div>
                <table style="width:100%; border-collapse: collapse; font-size: 0.75rem; text-align: center;">
                    <thead>
                        <tr class="nsrdi-pivot-thead-row">
                            <th style="padding: 0.35rem 0.5rem; text-align: left;">AOC</th>
                            @foreach($pivotStatusCols as $col)
                                <th style="padding: 0.35rem 0.4rem; max-width: 80px; white-space: normal; line-height: 1.1;">{{ str_replace('WAITING ', 'W. ', $col) }}</th>
                            @endforeach
                            <th style="padding: 0.35rem 0.5rem; font-weight: 800; color: var(--cbm-text);">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(array_merge($standardAocs, isset($statusMatrix['OTHER']) ? ['OTHER'] : []) as $aoc)
                            <tr class="nsrdi-pivot-tbody-row">
                                <td style="padding: 0.35rem 0.5rem; text-align: left; font-weight: 700; color: var(--cbm-text);">
                                    <span style="cursor:pointer;" wire:click="filterByPivot('status', '{{ $aoc }}', 'Total')">{{ $aoc }}</span>
                                </td>
                                @foreach($pivotStatusCols as $col)
                                    @php $cnt = $statusMatrix[$aoc][$col] ?? 0; @endphp
                                    <td style="padding: 0.35rem 0.4rem;">
                                        @if($cnt > 0)
                                            <span wire:click="filterByPivot('status', '{{ $aoc }}', '{{ $col }}')" style="cursor:pointer; font-weight:700; padding: 0.15rem 0.35rem; border-radius:4px; background: var(--cbm-status-info-bg); color: var(--cbm-status-info-text);" title="Filter {{ $aoc }} - {{ $col }}">{{ $cnt }}</span>
                                        @else
                                            <span style="color:var(--cbm-text-muted); opacity:0.4;">-</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td style="padding: 0.35rem 0.5rem; font-weight: 800; color: var(--cbm-text);">
                                    {{ $statusMatrix[$aoc]['total'] ?? 0 }}
                                </td>
                            </tr>
                        @endforeach
                        <tr class="nsrdi-pivot-tfoot-row">
                            <td style="padding: 0.4rem 0.5rem; text-align: left; color: var(--cbm-text);">GRAND TOTAL</td>
                            @foreach($pivotStatusCols as $col)
                                <td style="padding: 0.4rem 0.4rem; color: var(--cbm-text); font-weight: 800;">{{ $statusColTotals[$col] ?? 0 }}</td>
                            @endforeach
                            <td style="padding: 0.4rem 0.5rem; color: var(--cbm-text); font-weight: 800;">{{ $statusGrandTotal }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Main Tabs Navigation --}}
    <div class="ch-tabs" style="margin-bottom:1.25rem;">
        <button type="button" wire:click="setTab('open')" class="ch-tab {{ $activeTab === 'open' ? 'on' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd" /></svg>
            Tab Open / Outstanding <span class="cbm-tab-count" style="background:var(--cbm-status-warning-bg);color:var(--cbm-status-warning-text);">{{ number_format($openCount) }}</span>
        </button>
        <button type="button" wire:click="setTab('closed')" class="ch-tab {{ $activeTab === 'closed' ? 'on' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" /></svg>
            Tab Closed <span class="cbm-tab-count" style="background:var(--cbm-status-success-bg);color:var(--cbm-status-success-text);">{{ number_format($closedCount) }}</span>
        </button>
        <button type="button" wire:click="setTab('all')" class="ch-tab {{ $activeTab === 'all' ? 'on' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M2 4.75A.75.75 0 012.75 4h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 4.75zM2 10a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 10zm0 5.25a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75a.75.75 0 01-.75-.75z" clip-rule="evenodd" /></svg>
            All Data <span class="cbm-tab-count">{{ number_format($allCount) }}</span>
        </button>
    </div>

    {{-- Main Table Card --}}
    <div class="mod-card mod-card-accent-purple">
        <div class="mod-toolbar" style="display:flex; flex-wrap:wrap; gap:0.75rem; justify-content:space-between; align-items:center;">
            <div class="mod-search-wrap" style="display: flex; gap: 0.625rem; align-items: center; flex: 1; flex-wrap:wrap; min-width: 18rem;">
                <div style="position: relative; display: flex; align-items: center; width: 100%; max-width: 18rem;">
                    <svg style="position: absolute; left: 0.625rem; width: 1.125rem; height: 1.125rem; color: #9ca3af;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.300ms="search" class="mod-search-input" type="text" placeholder="Cari registrasi, no defect, mddr, part..." style="padding-left: 2.1875rem; width: 100%;">
                </div>

                {{-- Operator Filter --}}
                <div style="display:flex; align-items:center; gap:0.35rem;">
                    <span style="font-size:0.78rem; font-weight:600; color:var(--cbm-text-muted);">AOC:</span>
                    <select wire:model.live="filterOperator" style="padding:0.4rem 0.65rem; border:1px solid var(--cbm-border); border-radius:6px; background:var(--cbm-card-bg); color:var(--cbm-text-main); font-size:0.82rem; cursor:pointer;">
                        <option value="">All Operators</option>
                        @foreach($operators as $op)
                            <option value="{{ $op }}">{{ $op }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Month Due Filter --}}
                <div style="display:flex; align-items:center; gap:0.35rem;">
                    <span style="font-size:0.78rem; font-weight:600; color:var(--cbm-text-muted);">Month Due:</span>
                    <select wire:model.live="filterMonthDue" style="padding:0.4rem 0.65rem; border:1px solid var(--cbm-border); border-radius:6px; background:var(--cbm-card-bg); color:var(--cbm-text-main); font-size:0.82rem; cursor:pointer;">
                        <option value="">All Months</option>
                        @foreach($availableMonthDues as $md)
                            <option value="{{ $md }}">{{ $md }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Status A/C Filter --}}
                <div style="display:flex; align-items:center; gap:0.35rem;">
                    <span style="font-size:0.78rem; font-weight:600; color:var(--cbm-text-muted);">Status A/C:</span>
                    <select wire:model.live="filterAcStatus" style="padding:0.4rem 0.65rem; border:1px solid var(--cbm-border); border-radius:6px; background:var(--cbm-card-bg); color:var(--cbm-text-main); font-size:0.82rem; cursor:pointer;">
                        <option value="">All Status A/C</option>
                        @foreach($availableAcStatuses as $acSta)
                            <option value="{{ $acSta }}">{{ $acSta === 'NON_ROTATION' ? 'Non-Rotasi' : $acSta }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Area Filter --}}
                <div style="display:flex; align-items:center; gap:0.35rem;">
                    <span style="font-size:0.78rem; font-weight:600; color:var(--cbm-text-muted);">Area:</span>
                    <select wire:model.live="filterArea" style="padding:0.4rem 0.65rem; border:1px solid var(--cbm-border); border-radius:6px; background:var(--cbm-card-bg); color:var(--cbm-text-main); font-size:0.82rem; cursor:pointer;">
                        <option value="">All Areas</option>
                        @foreach($availableAreas as $areaOpt)
                            <option value="{{ $areaOpt }}">{{ $areaOpt }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Sort Order --}}
                <div style="display:flex; align-items:center; gap:0.35rem;">
                    <span style="font-size:0.78rem; font-weight:600; color:var(--cbm-text-muted);">Urutan:</span>
                    <select wire:model.live="sortBy" style="padding:0.4rem 0.65rem; border:1px solid var(--cbm-border); border-radius:6px; background:var(--cbm-card-bg); color:var(--cbm-text-main); font-size:0.82rem; cursor:pointer;">
                        <option value="due_date_asc">Jatuh Tempo Terdekat — Urgent</option>
                        <option value="latest">Input Terbaru</option>
                    </select>
                </div>

                @if($search || $filterOperator || $filterMonthDue || $filterAcStatus || $filterArea || $filterStatusFinal)
                    <button type="button" wire:click="resetFilters" class="mod-btn-outline" style="padding: 0.35rem 0.65rem; font-size: 0.75rem; color:var(--cbm-text); border-color:var(--cbm-border);">
                        Reset Filter
                    </button>
                @endif
            </div>
            <div style="display:flex; align-items:center; gap:0.75rem;">
                <span class="mod-record-count">{{ number_format($logs->total()) }} records ditampilkan</span>
            </div>
        </div>
        
        <div class="mod-table-wrap" wire:loading.class="nsrdi-table-loading" wire:target="setTab, search, filterOperator, filterMonthDue, filterAcStatus, filterArea, filterStatusFinal, resetFilters, sortBy, filterByPivot, gotoPage, nextPage, previousPage">
            <table class="mod-table" style="white-space: nowrap;">
                <thead>
                    <tr>
                        <th>PROVIDER</th>
                        <th>A/C</th>
                        <th>STATUS A/C</th>
                        <th>DEFECT — NSRDI NO</th>
                        <th>MDDR</th>
                        <th>STATUS</th>
                        <th>AREA</th>
                        <th>REPORT DATE</th>
                        <th>DUE DATE / OVERDUE</th>
                        <th>MONTH DUE</th>
                        <th>STATUS FINAL TMM</th>
                        <th>PART NUMBER</th>
                        <th>DEFECT DESCRIPTION</th>
                        <th>REMARKS</th>
                        <th>CLOSED AT</th>
                        <th style="text-align: right;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $isClosed = strtolower((string) $log->status) === 'closed';
                            $dueDateObj = $log->due_date ? \Carbon\Carbon::parse($log->due_date) : null;
                            $isPassedDue = $dueDateObj && ! $isClosed && $dueDateObj->lt(now()->startOfDay());
                        @endphp
                        <tr wire:key="overdue-row-{{ $log->id }}" class="nsrdi-row" style="{{ $isPassedDue ? 'background: rgba(239, 68, 68, 0.04);' : '' }}">
                            <td>
                                <span style="font-weight: 600; color: var(--cbm-text-main);">{{ $log->operator ?? '-' }}</span>
                            </td>
                            <td>
                                <div class="mod-ac-badge">{{ $log->aircraft_registration ?? '-' }}</div>
                            </td>
                            <td>
                                @php
                                    $liveAc = $acStatusMap[$log->id] ?? [
                                        'status' => trim((string) ($log->ac_status ?? '')),
                                        'source' => filled($log->ac_status) ? 'imported' : 'none',
                                        'station' => '',
                                        'remarks' => '',
                                    ];
                                    $liveStatusText = trim((string) ($liveAc['status'] ?? ''));
                                @endphp
                                @if($liveStatusText !== '')
                                    @php
                                        $acBadge = \App\Services\Acsc\AcscRotationStatusService::badgeMeta($liveStatusText);
                                        $isFromRotation = ($liveAc['source'] ?? '') === 'rotation';
                                        $acTooltip = $isFromRotation ? 'Live AC Rotation' : 'Data Import';
                                        if ($isFromRotation && ! empty($liveAc['station'])) {
                                            $acTooltip .= ' | STA: '.$liveAc['station'];
                                        }
                                        if ($isFromRotation && ! empty($liveAc['remarks'])) {
                                            $acTooltip .= ' | '.$liveAc['remarks'];
                                        }
                                    @endphp
                                    <div style="display:flex; flex-direction:column; align-items:flex-start; gap:0.15rem;">
                                        <span title="{{ $acTooltip }}" style="display:inline-flex; align-items:center; padding:0.15rem 0.45rem; border-radius:4px; font-size:0.72rem; font-weight:700; letter-spacing:0.02em; background:{{ $acBadge['bg'] }}; color:{{ $acBadge['color'] }}; border:1px solid {{ $acBadge['border'] }};">
                                            {{ $acBadge['label'] }}
                                        </span>
                                        @if($isFromRotation && ! empty($liveAc['station']))
                                            <span style="font-size:0.68rem; color:var(--cbm-text-muted); line-height:1;">STA: {{ $liveAc['station'] }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span style="font-size: 0.8rem; color: var(--cbm-text-muted);">-</span>
                                @endif
                            </td>
                            <td style="font-weight: 600; font-family: monospace; color: var(--cbm-accent-purple);">
                                {{ $log->nsrdi_number ?? '-' }}
                            </td>
                            <td style="font-family: monospace; color: var(--cbm-text-sub);">
                                {{ $log->mddr ?? '-' }}
                            </td>
                            <td>
                                @if($isClosed)
                                    <span class="mod-status-badge mod-status-success">
                                        Closed
                                    </span>
                                @elseif($isPassedDue)
                                    <span class="mod-status-badge" style="background: var(--cbm-status-danger-bg); color: var(--cbm-status-danger-text); border: 1px solid rgba(239,68,68,0.3);">
                                        Overdue
                                    </span>
                                @else
                                    <span class="mod-status-badge mod-status-warning">
                                        {{ $log->status ?? 'Open' }}
                                    </span>
                                @endif
                            </td>
                            <td>{{ $log->area ?? '-' }}</td>
                            <td>{{ $log->report_date ? \Carbon\Carbon::parse($log->report_date)->format('d M Y') : '-' }}</td>
                            <td>
                                @if($dueDateObj)
                                    @if($isPassedDue)
                                        <div style="display:inline-flex; align-items:center; gap:0.35rem; padding: 0.2rem 0.5rem; background: var(--cbm-status-danger-bg); border-radius: 4px; border: 1px solid rgba(239,68,68,0.3); color: var(--cbm-status-danger-text); font-weight: 700;">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:0.875rem;height:0.875rem;"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd" /></svg>
                                            {{ $dueDateObj->format('d M Y') }}
                                        </div>
                                    @else
                                        <span style="font-weight: 500; color: var(--cbm-text-main);">{{ $dueDateObj->format('d M Y') }}</span>
                                    @endif
                                    @if(! $isClosed)
                                        @php $days = (int) now()->startOfDay()->diffInDays($dueDateObj->copy()->startOfDay(), false); @endphp
                                        <div class="mod-subtitle" style="font-size:.72rem; font-weight:{{ $days <= 30 ? '700' : '500' }}; color:var(--cbm-text-muted);">
                                            {{ $days < 0 ? 'terlambat '.abs($days).' hari' : ($days === 0 ? 'jatuh tempo hari ini' : $days.' hari lagi') }}
                                        </div>
                                    @endif
                                @else
                                    <span style="color: var(--cbm-text-muted);">-</span>
                                @endif
                            </td>
                            <td>{{ $log->month_due ?? '-' }}</td>
                            <td>
                                @if($log->status_final)
                                    <span style="display:inline-block; padding: 0.15rem 0.45rem; background: var(--cbm-bg); border: 1px solid var(--cbm-border); border-radius: 4px; font-size: 0.75rem; font-weight: 500;">
                                        {{ $log->status_final }}
                                    </span>
                                @else
                                    <span style="color: var(--cbm-text-muted);">-</span>
                                @endif
                            </td>
                            <td style="font-family: monospace; font-size: 0.82rem;">
                                @php
                                    $rawPn = trim((string) ($log->part_number ?? ''));
                                    $normPn = strtoupper($rawPn);
                                    $imsItem = ($normPn !== '' && isset($imsItems[$normPn])) ? $imsItems[$normPn] : null;
                                @endphp
                                @if($rawPn !== '')
                                    <div style="display:flex; flex-direction:column; gap:0.25rem;">
                                        <span style="font-weight:600; color:var(--cbm-text-main);">{{ $rawPn }}</span>
                                        @if($imsItem)
                                            @php
                                                $onHand = $imsItem->stocks->sum('qty_on_hand');
                                                $reserved = $imsItem->stocks->sum('qty_reserved');
                                                $avail = max(0, $onHand - $reserved);
                                            @endphp
                                            @if($avail > 0)
                                                <button type="button" wire:click="showImsDetail({{ \Illuminate\Support\Js::from($normPn) }})" class="ims-stock-badge ready" title="Klik untuk cek detail stok & lokasi di IMS">
                                                    IMS: {{ $avail }} Ready
                                                </button>
                                            @else
                                                <button type="button" wire:click="showImsDetail({{ \Illuminate\Support\Js::from($normPn) }})" class="ims-stock-badge empty" title="Stok habis di IMS. Klik untuk detail / permintaan">
                                                    IMS: Stok 0
                                                </button>
                                            @endif
                                        @else
                                            <button type="button" wire:click="openQuickRegisterIms({{ \Illuminate\Support\Js::from($rawPn) }}, {{ $log->id }})" class="ims-stock-badge not-found" title="Part belum terdaftar di IMS. Klik untuk daftarkan">
                                                + Daftarkan ke IMS
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <span style="color: var(--cbm-text-muted);">-</span>
                                @endif
                            </td>
                            <td>
                                <x-text-popup :text="$log->description ?? '-'" />
                            </td>
                            <td>
                                <x-text-popup :text="$log->remarks ?? '-'" />
                            </td>
                            <td>
                                @if($log->closed_at)
                                    <span style="font-size: 0.8rem; font-weight: 700; color: var(--cbm-text);">
                                        {{ \Carbon\Carbon::parse($log->closed_at)->format($log->closed_via ? 'd M Y' : 'd M Y H:i') }}
                                    </span>
                                    @if($log->closed_via)
                                        <div class="mod-subtitle" style="font-size:.72rem;" title="Dicocokkan dengan nomor NSRDI di bank data">via {{ ['daily_report' => 'Daily Report', 'bank' => 'Bank Data', 'file' => 'File', 'manual' => 'Manual'][$log->closed_via] ?? $log->closed_via }}@if($log->bank_ref) · {{ $log->bank_ref }}@endif</div>
                                    @endif
                                @else
                                    <span style="color: var(--cbm-text-muted);">-</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <button wire:click="openEditModal({{ $log->id }})" class="mod-btn-outline" style="padding: 0.25rem 0.625rem; font-size: 0.75rem;">
                                    Update Status
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="16">
                                <div class="mod-empty-state" style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 4rem 1rem; text-align: center;">
                                    <svg style="width: 4rem; height: 4rem; margin-bottom: 1rem; color: #9ca3af;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                                    <p style="color: #6b7280; font-size: 0.95rem;">Tidak ada data NSRDI Overdue pada tab {{ strtoupper($activeTab) }}</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="mod-pagination" style="padding:.75rem 1.25rem;border-top:1px solid var(--cbm-divider);">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Edit Status --}}
    @if($isEditModalOpen)
    <div class="cbm-modal-backdrop" style="position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:100; display:flex; align-items:center; justify-content:center;">
        <div class="cbm-modal-content" style="background:var(--cbm-card-bg); width:100%; max-width:30rem; border-radius:0.75rem; overflow:hidden; box-shadow:0 0.625rem 0.9375rem -3px rgba(0,0,0,0.1);">
            <form wire:submit.prevent="updateOverdue">
                <div style="padding:1.25rem 1.5rem; border-bottom:1px solid var(--cbm-border); display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="margin:0; font-weight:600; font-size:1.1rem; color:var(--cbm-text-main);">Update NSRDI Overdue Status</h3>
                    <button type="button" wire:click="$set('isEditModalOpen', false)" style="background:transparent; border:none; color:var(--cbm-text-sub); cursor:pointer;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.25rem; height:1.25rem;"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                    </button>
                </div>
                <div style="padding:1.5rem; display:flex; flex-direction:column; gap:1rem;">
                    <div>
                        <label style="display:block; font-size:0.875rem; font-weight:500; color:var(--cbm-text-main); margin-bottom:0.4rem;">Status</label>
                        <select wire:model="editStatus" style="display:block; width:100%; padding:0.5rem; border:1px solid var(--cbm-border); border-radius:6px; background:var(--cbm-bg); color:var(--cbm-text-main);">
                            <option value="Open">Open</option>
                            <option value="Overdue">Overdue</option>
                            <option value="Closed">Closed</option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block; font-size:0.875rem; font-weight:500; color:var(--cbm-text-main); margin-bottom:0.4rem;">Status Final / Part Action</label>
                        <input type="text" wire:model="editStatusFinal" placeholder="Contoh: AVAILABLE, CHECKING BY CBM, Replaced, dll" style="display:block; width:100%; padding:0.5rem; border:1px solid var(--cbm-border); border-radius:6px; background:var(--cbm-bg); color:var(--cbm-text-main);">
                    </div>
                    <div>
                        <label style="display:block; font-size:0.875rem; font-weight:500; color:var(--cbm-text-main); margin-bottom:0.4rem;">Remarks / Catatan</label>
                        <textarea wire:model="editRemarks" rows="3" placeholder="Catatan part, no order, atau keterangan tindak lanjut..." style="display:block; width:100%; padding:0.5rem; border:1px solid var(--cbm-border); border-radius:6px; background:var(--cbm-bg); color:var(--cbm-text-main);"></textarea>
                    </div>
                </div>
                <div style="padding:1rem 1.5rem; border-top:1px solid var(--cbm-border); background:var(--cbm-bg); display:flex; justify-content:flex-end; gap:0.75rem;">
                    <button type="button" wire:click="$set('isEditModalOpen', false)" class="mod-btn-outline" style="border-radius:6px;">Batal</button>
                    <button type="submit" class="mod-btn-primary" style="border-radius:6px;" wire:loading.attr="disabled" wire:target="updateOverdue">
                        <span wire:loading.remove wire:target="updateOverdue">Simpan Perubahan</span>
                        <span wire:loading wire:target="updateOverdue">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Modal Import --}}
    @if($isImportModalOpen)
    @php
        $an = $analysis;
        $viaLabel = ['daily_report' => 'Daily Report', 'bank' => 'Bank Data', 'file' => 'File', 'manual' => 'Manual'];
    @endphp
    <div class="cbm-modal-overlay" wire:key="nsrdi-overdue-import-modal" wire:click.self="closeImportModal" style="display:flex;">
        <div class="cbm-modal-content"
            @click.stop
            x-data="cbmChunkUploader({ uploadUrl: @js(route('uploads.chunk')), csrfToken: @js(csrf_token()), tokenProp: 'chunkToken', nameProp: 'chunkFilename' })"
            x-on:nsrdi-chunk-reset.window="resetState()"
            style="background:var(--cbm-card-bg); width:100%; max-width:46rem; max-height:92vh; display:flex; flex-direction:column; border-radius:0.75rem; overflow:hidden; box-shadow:0 0.625rem 0.9375rem -3px rgba(0,0,0,0.1);">
            <div style="padding:1.1rem 1.5rem; border-bottom:1px solid var(--cbm-card-border); display:flex; justify-content:space-between; align-items:center;">
                <h3 style="margin:0; font-weight:600; font-size:1.1rem; color:var(--cbm-text);">Import NSRDI Overdue</h3>
                <button type="button" wire:click="closeImportModal" aria-label="Tutup" style="background:transparent; border:none; color:var(--cbm-text-muted); cursor:pointer; font-size:1.4rem; line-height:1;">×</button>
            </div>

            <div style="padding:1.25rem 1.5rem; overflow-y:auto;">
                @error('file')
                    <div style="margin-bottom:1rem; padding:0.75rem; background:var(--cbm-status-danger-bg); border:1px solid rgba(239,68,68,0.35); border-radius:6px; color:var(--cbm-status-danger-text); font-size:0.875rem; font-weight:600;">{{ $message }}</div>
                @enderror
                <div x-show="uploadError" x-text="uploadError" style="display:none; margin-bottom:1rem; padding:0.75rem; background:var(--cbm-status-danger-bg); border:1px solid rgba(239,68,68,0.35); border-radius:6px; color:var(--cbm-status-danger-text); font-size:0.875rem; font-weight:600;"></div>

                @if(! $importDone)
                    <div wire:ignore>
                        <label style="display:block; font-size:0.875rem; font-weight:500; color:var(--cbm-text); margin-bottom:0.5rem;">Pilih file NSRDI mingguan format xlsx, xls, xlsm, atau csv</label>
                        <input type="file" x-on:change="handleFileChange($event, $wire)" accept=".xlsx,.xls,.xlsm,.csv" style="display:block; width:100%; padding:0.5rem; border:1px solid var(--cbm-card-border); border-radius:6px; background:var(--cbm-input-bg); color:var(--cbm-text);">
                        <div x-show="uploading" class="mod-subtitle" style="display:none; margin-top:.4rem; color:var(--cbm-text); font-weight:700;">
                            Mengunggah file ke server: <span x-text="progress + '%'"></span>
                        </div>
                        <div x-show="ready && !uploading" class="mod-subtitle" style="display:none; margin-top:.4rem; color:var(--cbm-text); font-weight:700;">
                            File siap diproses: <span x-text="readyName"></span>
                        </div>
                    </div>
                    <div style="margin-top:.9rem; padding:.7rem .85rem; background:var(--cbm-input-bg); border:1px solid var(--cbm-card-border); border-radius:6px; font-size:.78rem; color:var(--cbm-text-muted); line-height:1.55;">
                        Sheet daftar defect (PROVIDER, A/C, DEFECT, MDDR, STATUS, AREA, REPORTED_DATE, DUE-DATE) dan sheet part (DOC NO., PART NUMBER, STATUS FINAL) dibaca otomatis.
                        Nomor <strong>MDDR</strong> atau <strong>DEFECT</strong> yang sudah <strong>Closed</strong> di Bank Data / Daily Report ditutup otomatis pada tanggal close di bank;
                        sisanya tetap <strong>Open</strong> dengan due date-nya.
                    </div>
                @endif

                @if($an)
                    <div style="margin-top:1rem; font-weight:600; color:var(--cbm-text);">{{ $importDone ? 'Hasil import' : 'Hasil analisis (belum disimpan)' }}</div>
                    <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(8.5rem,1fr)); gap:.55rem; margin-top:.55rem;">
                        @foreach([
                            ['Dokumen unik', $an['unique'], '#60a5fa'],
                            ['Baru', $an['created'], '#34d399'],
                            ['Diperbarui', $an['updated'], '#94a3b8'],
                            ['Ditutup otomatis', count($an['closed_by_bank']) + $an['closed_by_file'], '#34d399'],
                            ['Masih open', $an['still_open'], '#f59e0b'],
                            ['Lewat due date', $an['past_due'], '#ef4444'],
                            ['Due ≤ 30 hari', $an['due_30'], '#f59e0b'],
                            ['Tidak ada di file', $an['missing_from_file'], '#94a3b8'],
                        ] as [$label, $value, $color])
                            <div style="padding:.6rem .7rem; border:1px solid var(--cbm-card-border); border-radius:.75rem;">
                                <div style="font-size:.7rem; color:var(--cbm-text-muted);">{{ $label }}</div>
                                <div style="font-size:1.3rem; font-weight:700; color:var(--cbm-text);">{{ number_format($value) }}</div>
                            </div>
                        @endforeach
                    </div>
                    @if($an['duplicates'])
                        <div class="mod-subtitle" style="margin-top:.5rem;">{{ $an['duplicates'] }} baris ganda (nomor defect sama) dilewati.</div>
                    @endif
                    @if($an['missing_from_file'])
                        <div class="mod-subtitle" style="margin-top:.35rem;">"Tidak ada di file": dokumen open di sistem yang tidak lagi tercantum di file ini (kemungkinan sudah ditutup planner). Status tidak diubah.</div>
                    @endif

                    @if(count($an['closed_by_bank']))
                        <div style="margin-top:1rem; font-weight:600; color:var(--cbm-text);">Ditutup karena nomornya Closed di bank data ({{ count($an['closed_by_bank']) }})</div>
                        <div style="margin-top:.4rem; border:1px solid var(--cbm-card-border); border-radius:8px; max-height:14rem; overflow:auto;">
                            <table class="mod-table" style="font-size:.8rem;">
                                <thead><tr><th>DEFECT</th><th>MDDR</th><th>A/C</th><th>COCOK DENGAN</th><th>CLOSE</th><th>SUMBER</th></tr></thead>
                                <tbody>
                                    @foreach(array_slice($an['closed_by_bank'], 0, 60) as $c)
                                        <tr>
                                            <td style="font-family:monospace;">{{ $c['doc'] }}</td>
                                            <td style="font-family:monospace;">{{ $c['mddr'] ?: '-' }}</td>
                                            <td>{{ $c['aircraft'] ?: '-' }}</td>
                                            <td style="font-family:monospace;">{{ $c['bank_ref'] }}</td>
                                            <td style="white-space:nowrap;">{{ $c['date'] ? \Carbon\Carbon::parse($c['date'])->format('d M Y') : '-' }}</td>
                                            <td>{{ $viaLabel[$c['source']] ?? $c['source'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if(count($an['closed_by_bank']) > 60)<div class="mod-subtitle" style="margin-top:.3rem;">…dan {{ count($an['closed_by_bank']) - 60 }} lainnya.</div>@endif
                    @endif

                    @if(! empty($an['by_operator']))
                        <div style="margin-top:1rem; font-weight:600; color:var(--cbm-text);">Masih open per AOC</div>
                        <div style="margin-top:.4rem; display:flex; gap:.4rem; flex-wrap:wrap;">
                            @foreach($an['by_operator'] as $op => $n)
                                <span style="padding:.2rem .6rem; border-radius:999px; background:var(--cbm-status-neutral-bg); color:var(--cbm-text); font-size:.8rem;"><strong>{{ $op }}</strong> {{ number_format($n) }}</span>
                            @endforeach
                            @foreach($an['by_month'] as $mo => $n)
                                <span style="padding:.2rem .6rem; border-radius:999px; background:var(--cbm-status-info-bg); color:var(--cbm-status-info-text); font-size:.8rem;">due {{ $mo }}: <strong>{{ number_format($n) }}</strong></span>
                            @endforeach
                        </div>
                    @endif
                @endif
            </div>

            <div style="padding:1rem 1.5rem; border-top:1px solid var(--cbm-card-border); background:var(--cbm-input-bg); display:flex; justify-content:flex-end; gap:0.75rem; flex-wrap:wrap;">
                <button type="button" wire:click="closeImportModal" class="mod-btn-outline" style="border-radius:6px;">{{ $importDone ? 'Selesai' : 'Batal' }}</button>
                @if(! $importDone)
                    <button type="button" wire:click="analyzeFile" class="mod-btn-outline" style="border-radius:6px;" wire:loading.attr="disabled" wire:target="analyzeFile, importData" x-bind:disabled="uploading || (!ready && !@js((bool) ($file || $chunkToken !== '')))" @disabled(! $file && $chunkToken === '')>
                        <span wire:loading.remove wire:target="analyzeFile">Analisis dulu</span>
                        <span wire:loading wire:target="analyzeFile">Menganalisis…</span>
                    </button>
                    <button type="button" wire:click="importData" class="mod-btn-primary" style="border-radius:6px;" wire:loading.attr="disabled" wire:target="analyzeFile, importData" x-bind:disabled="uploading || (!ready && !@js((bool) ($file || $chunkToken !== '')))" @disabled(! $file && $chunkToken === '')>
                        <span wire:loading.remove wire:target="importData">{{ $an ? 'Terapkan import' : 'Import langsung' }}</span>
                        <span wire:loading wire:target="importData">Memproses…</span>
                    </button>
                @endif
            </div>
        </div>
    </div>
    @endif
    {{-- Modal Detail Stok IMS --}}
    @if($isImsModalOpen && $selectedImsItem)
    <div class="cbm-modal-backdrop" style="position:fixed; inset:0; background:rgba(0,0,0,0.6); backdrop-filter:blur(4px); z-index:100; display:flex; align-items:center; justify-content:center; padding:1rem;" wire:keydown.escape="closeImsModal">
        <div class="cbm-modal-content" style="background:var(--cbm-card-bg); width:100%; max-width:36rem; border-radius:0.875rem; overflow:hidden; box-shadow:0 1.25rem 1.875rem -0.5rem rgba(0,0,0,0.3); border:1px solid var(--cbm-card-border);">
            <div style="padding:1.15rem 1.5rem; border-bottom:1px solid var(--cbm-card-border); display:flex; justify-content:space-between; align-items:center; background:var(--cbm-card-bg-subtle);">
                <div style="display:flex; align-items:center; gap:0.5rem;">
                    
                    <div>
                        <h3 style="margin:0; font-weight:700; font-size:1.05rem; color:var(--cbm-text);">Detail Stok IMS</h3>
                        <div style="font-size:0.75rem; color:var(--cbm-text-muted);">P/N: <strong style="font-family:monospace; color:var(--cbm-text-main);">{{ $selectedImsItem->part_number }}</strong> &bull; {{ $selectedImsItem->name }}</div>
                    </div>
                </div>
                <button type="button" wire:click="closeImsModal" style="background:transparent; border:none; color:var(--cbm-text-muted); cursor:pointer; font-size:1.25rem; line-height:1;" aria-label="Tutup">&times;</button>
            </div>

            <div style="padding:1.25rem 1.5rem; display:flex; flex-direction:column; gap:1rem;">
                {{-- Item Overview Badges --}}
                <div style="display:flex; gap:0.5rem; flex-wrap:wrap; font-size:0.75rem;">
                    <span style="background:var(--cbm-bg); border:1px solid var(--cbm-border); padding:0.2rem 0.55rem; border-radius:0.35rem;">Kategori: <strong>{{ $selectedImsItem->category?->name ?? '-' }}</strong></span>
                    <span style="background:var(--cbm-bg); border:1px solid var(--cbm-border); padding:0.2rem 0.55rem; border-radius:0.35rem;">Satuan: <strong>{{ $selectedImsItem->unit?->name ?? 'PCS' }}</strong></span>
                    @if($selectedImsItem->location)
                        <span style="background:var(--cbm-bg); border:1px solid var(--cbm-border); padding:0.2rem 0.55rem; border-radius:0.35rem;">Gudang Utama: <strong>{{ $selectedImsItem->location->name }}</strong></span>
                    @endif
                    <span style="background:var(--cbm-bg); border:1px solid var(--cbm-border); padding:0.2rem 0.55rem; border-radius:0.35rem;">Tipe: <strong>{{ $selectedImsItem->is_rotable ? 'Rotable' : 'Expendable / Consumable' }}</strong></span>
                </div>

                {{-- Deskripsi Part --}}
                @if($selectedImsItem->description)
                <div style="font-size:0.8rem; color:var(--cbm-text-sub); line-height:1.4; background:var(--cbm-bg); padding:0.6rem 0.8rem; border-radius:0.4rem; border:1px solid var(--cbm-border);">
                    {{ $selectedImsItem->description }}
                </div>
                @endif

                {{-- Stocks Table per Location --}}
                <div>
                    <div style="font-size:0.75rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.4rem;">
                        Ketersediaan Stok per Lokasi / Gudang
                    </div>
                    <div style="border:1px solid var(--cbm-border); border-radius:0.5rem; overflow:hidden;">
                        <table style="width:100%; border-collapse:collapse; font-size:0.8rem; text-align:left;">
                            <thead style="background:var(--cbm-bg); border-bottom:1px solid var(--cbm-border); color:var(--cbm-text-muted); font-size:0.72rem; text-transform:uppercase;">
                                <tr>
                                    <th style="padding:0.5rem 0.75rem;">Location / Warehouse</th>
                                    <th style="padding:0.5rem 0.75rem; text-align:center;">On Hand</th>
                                    <th style="padding:0.5rem 0.75rem; text-align:center;">Reserved</th>
                                    <th style="padding:0.5rem 0.75rem; text-align:center;">Available</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($selectedImsItem->stocks as $stock)
                                    @php
                                        $stockAvail = max(0, $stock->qty_on_hand - $stock->qty_reserved);
                                    @endphp
                                    <tr style="border-bottom:1px solid var(--cbm-border);">
                                        <td style="padding:0.55rem 0.75rem; font-weight:600; color:var(--cbm-text-main);">
                                            {{ $stock->location?->name ?? 'Gudang Utama' }}
                                            <span style="font-size:0.7rem; color:var(--cbm-text-muted); font-family:monospace;">({{ $stock->location?->code ?? '-' }})</span>
                                        </td>
                                        <td style="padding:0.55rem 0.75rem; text-align:center; font-family:monospace;">{{ $stock->qty_on_hand }}</td>
                                        <td style="padding:0.55rem 0.75rem; text-align:center; font-family:monospace; color:var(--cbm-text);">{{ $stock->qty_reserved }}</td>
                                        <td style="padding:0.55rem 0.75rem; text-align:center; font-family:monospace; font-weight:800; color:var(--cbm-text);">
                                            {{ $stockAvail }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" style="padding:1.5rem; text-align:center; color:var(--cbm-text-muted);">
                                            Belum ada pencatatan kuantitas stok di lokasi gudang.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if($selectedImsItem->stocks->isNotEmpty())
                                @php
                                    $totOnHand = $selectedImsItem->stocks->sum('qty_on_hand');
                                    $totRes = $selectedImsItem->stocks->sum('qty_reserved');
                                    $totAvail = max(0, $totOnHand - $totRes);
                                @endphp
                                <tfoot style="background:var(--cbm-bg); font-weight:700; border-top:2px solid var(--cbm-border);">
                                    <tr>
                                        <td style="padding:0.55rem 0.75rem;">Total Keseluruhan</td>
                                        <td style="padding:0.55rem 0.75rem; text-align:center; font-family:monospace;">{{ $totOnHand }}</td>
                                        <td style="padding:0.55rem 0.75rem; text-align:center; font-family:monospace; color:var(--cbm-text);">{{ $totRes }}</td>
                                        <td style="padding:0.55rem 0.75rem; text-align:center; font-family:monospace; color:var(--cbm-text); font-size:0.95rem;">
                                            {{ $totAvail }}
                                        </td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>

            <div style="padding:1rem 1.5rem; border-top:1px solid var(--cbm-card-border); background:var(--cbm-bg); display:flex; justify-content:space-between; align-items:center;">
                <div style="display:flex; gap:0.5rem;">
                    @if(\Illuminate\Support\Facades\Route::has('ims.requests'))
                        <a href="{{ route('ims.requests') }}" class="mod-btn-outline" style="font-size:0.78rem; display:inline-flex; align-items:center; gap:0.35rem;" target="_blank">
                            Buat Permintaan Part
                        </a>
                    @endif
                </div>
                <button type="button" wire:click="closeImsModal" class="mod-btn-primary" style="padding:0.45rem 1.15rem; font-size:0.82rem;">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- Modal Quick Register Part to IMS --}}
    @if($isQuickRegisterModalOpen)
    <div class="cbm-modal-backdrop" style="position:fixed; inset:0; background:rgba(0,0,0,0.6); backdrop-filter:blur(4px); z-index:100; display:flex; align-items:center; justify-content:center; padding:1rem;" wire:keydown.escape="closeQuickRegisterModal">
        <div class="cbm-modal-content" style="background:var(--cbm-card-bg); width:100%; max-width:32rem; border-radius:0.875rem; overflow:hidden; box-shadow:0 1.25rem 1.875rem -0.5rem rgba(0,0,0,0.3); border:1px solid var(--cbm-card-border);">
            <form wire:submit.prevent="saveQuickRegisterIms">
                <div style="padding:1.15rem 1.5rem; border-bottom:1px solid var(--cbm-card-border); display:flex; justify-content:space-between; align-items:center; background:rgba(139,92,246,0.06);">
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        
                        <div>
                            <h3 style="margin:0; font-weight:700; font-size:1.05rem; color:var(--cbm-text);">Register New Part to IMS</h3>
                            <div style="font-size:0.75rem; color:var(--cbm-text-muted);">Integrasikan Part Number NSRDI Overdue ke katalog inventory</div>
                        </div>
                    </div>
                    <button type="button" wire:click="closeQuickRegisterModal" style="background:transparent; border:none; color:var(--cbm-text-muted); cursor:pointer; font-size:1.25rem; line-height:1;" aria-label="Tutup">&times;</button>
                </div>

                <div style="padding:1.25rem 1.5rem; display:flex; flex-direction:column; gap:0.9rem;">
                    <div>
                        <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--cbm-text-main); margin-bottom:0.35rem;">Part Number *</label>
                        <input type="text" wire:model="newPartNumber" class="mod-search-input" style="width:100%; font-family:monospace; font-weight:700; text-transform:uppercase;" placeholder="Contoh: 123-456-789">
                        @error('newPartNumber') <span style="color:#ef4444; font-size:0.75rem; margin-top:0.25rem; display:block;">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--cbm-text-main); margin-bottom:0.35rem;">Nama Part / Item Name *</label>
                        <input type="text" wire:model="newName" class="mod-search-input" style="width:100%;" placeholder="Contoh: Passenger Seat Cushion / Recline Lock">
                        @error('newName') <span style="color:#ef4444; font-size:0.75rem; margin-top:0.25rem; display:block;">{{ $message }}</span> @enderror
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                        <div>
                            <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--cbm-text-main); margin-bottom:0.35rem;">Kategori IMS *</label>
                            <select wire:model="newCategoryId" style="display:block; width:100%; padding:0.5rem; border:1px solid var(--cbm-border); border-radius:6px; background:var(--cbm-bg); color:var(--cbm-text-main); font-size:0.82rem;">
                                @foreach($imsCategories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                            @error('newCategoryId') <span style="color:#ef4444; font-size:0.75rem; margin-top:0.25rem; display:block;">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--cbm-text-main); margin-bottom:0.35rem;">Satuan (Unit) *</label>
                            <select wire:model="newUnitId" style="display:block; width:100%; padding:0.5rem; border:1px solid var(--cbm-border); border-radius:6px; background:var(--cbm-bg); color:var(--cbm-text-main); font-size:0.82rem;">
                                @foreach($imsUnits as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                            @error('newUnitId') <span style="color:#ef4444; font-size:0.75rem; margin-top:0.25rem; display:block;">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1.5fr 1fr; gap:0.75rem;">
                        <div>
                            <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--cbm-text-main); margin-bottom:0.35rem;">Lokasi / Gudang Awal</label>
                            <select wire:model="newLocationId" style="display:block; width:100%; padding:0.5rem; border:1px solid var(--cbm-border); border-radius:6px; background:var(--cbm-bg); color:var(--cbm-text-main); font-size:0.82rem;">
                                <option value="">Tanpa Lokasi Awal</option>
                                @foreach($imsLocations as $loc)
                                    <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--cbm-text-main); margin-bottom:0.35rem;">Stok Awal (Qty)</label>
                            <input type="number" wire:model="newInitialStock" min="0" class="mod-search-input" style="width:100%;" placeholder="0">
                        </div>
                    </div>

                    <div>
                        <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--cbm-text-main); margin-bottom:0.35rem;">Keterangan / Defect Asal</label>
                        <textarea wire:model="newDescription" rows="2" class="mod-search-input" style="width:100%; font-size:0.8rem;" placeholder="Catatan part atau deskripsi defect..."></textarea>
                    </div>
                </div>

                <div style="padding:1rem 1.5rem; border-top:1px solid var(--cbm-card-border); background:var(--cbm-bg); display:flex; justify-content:flex-end; gap:0.75rem;">
                    <button type="button" wire:click="closeQuickRegisterModal" class="mod-btn-outline" style="border-radius:6px;">Batal</button>
                    <button type="submit" class="mod-btn-primary" style="border-radius:6px;" wire:loading.attr="disabled" wire:target="saveQuickRegisterIms">
                        <span wire:loading.remove wire:target="saveQuickRegisterIms">Daftarkan ke IMS</span>
                        <span wire:loading wire:target="saveQuickRegisterIms">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- IMS Badges Style --}}
    <style>
        .ims-stock-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.15rem 0.5rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            line-height: 1;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            white-space: nowrap;
        }
        .ims-stock-badge.ready {
            background: rgba(16, 185, 129, 0.12);
            color: #10b981;
            border-color: rgba(16, 185, 129, 0.35);
        }
        .ims-stock-badge.ready:hover {
            background: rgba(16, 185, 129, 0.25);
            transform: translateY(-1px);
        }
        .ims-stock-badge.empty {
            background: rgba(245, 158, 11, 0.12);
            color: #f59e0b;
            border-color: rgba(245, 158, 11, 0.35);
        }
        .ims-stock-badge.empty:hover {
            background: rgba(245, 158, 11, 0.25);
            transform: translateY(-1px);
        }
        .ims-stock-badge.not-found {
            background: rgba(139, 92, 246, 0.08);
            color: #10b981;
            border: 1px dashed rgba(139, 92, 246, 0.45);
        }
        .ims-stock-badge.not-found:hover {
            background: rgba(139, 92, 246, 0.2);
            border-style: solid;
            transform: translateY(-1px);
        }
        .mod-table-wrap {
            transition: opacity 0.18s cubic-bezier(0.22, 1, 0.36, 1);
            -webkit-overflow-scrolling: touch;
        }
        .nsrdi-table-loading {
            opacity: 0.58;
            pointer-events: none;
        }
        .nsrdi-row {
            transition: background-color 0.15s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .nsrdi-row:hover {
            background-color: rgba(139, 92, 246, 0.06) !important;
        }
        .nsrdi-fade-enter {
            transition: opacity 0.2s cubic-bezier(0.22, 1, 0.36, 1), transform 0.2s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .nsrdi-fade-enter-start {
            opacity: 0;
            transform: translateY(-4px);
        }
        .nsrdi-fade-enter-end {
            opacity: 1;
            transform: translateY(0);
        }
        .nsrdi-pivot-card {
            border: 1px solid rgba(139, 92, 246, 0.25);
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.6) 0%, rgba(15, 23, 42, 0.8) 100%);
        }
        .cbm-light .nsrdi-pivot-card {
            background: linear-gradient(135deg, rgba(245, 243, 255, 0.7) 0%, rgba(255, 255, 255, 0.95) 100%);
            border-color: rgba(139, 92, 246, 0.28);
            box-shadow: var(--cbm-card-shadow);
        }
        .nsrdi-pivot-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--cbm-divider, rgba(255, 255, 255, 0.08));
        }
        .nsrdi-pivot-box {
            background: rgba(0, 0, 0, 0.15);
            border: 1px solid var(--cbm-card-border, rgba(255, 255, 255, 0.06));
            border-radius: 0.5rem;
            padding: 0.75rem;
            overflow-x: auto;
        }
        .cbm-light .nsrdi-pivot-box {
            background: #f8fafc;
            border-color: #e2e8f0;
        }
        .nsrdi-pivot-thead-row {
            background: rgba(255, 255, 255, 0.05);
            color: var(--cbm-text-muted);
        }
        .cbm-light .nsrdi-pivot-thead-row {
            background: #f1f5f9;
        }
        .nsrdi-pivot-tbody-row {
            border-top: 1px solid var(--cbm-divider, rgba(255, 255, 255, 0.05));
        }
        .nsrdi-pivot-tfoot-row {
            border-top: 2px solid var(--cbm-card-border, rgba(255, 255, 255, 0.12));
            font-weight: 800;
            background: rgba(255, 255, 255, 0.04);
        }
        .cbm-light .nsrdi-pivot-tfoot-row {
            background: #f1f5f9;
            border-top-color: #cbd5e1;
        }
    </style>
</div>
