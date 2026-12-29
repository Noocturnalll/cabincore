<div class="cbm-page-container">
    <style>
        .la-summary { display:grid; grid-template-columns:repeat(auto-fit, minmax(112px, 1fr)); gap:.6rem; margin-bottom:1rem; }
        .la-stat { background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:.85rem; padding:.75rem .9rem; }
        .la-stat-label { font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:var(--cbm-text-muted); }
        .la-stat-val { font-size:1.35rem; font-weight:900; margin-top:.15rem; color:var(--cbm-text); }
        .la-toolbar { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.65rem; padding:.85rem 1rem; border-radius:.9rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); margin-bottom:1rem; }
        .la-filter-group { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem; }
        .la-pill { border:1px solid var(--cbm-card-border); background:var(--cbm-card-bg-subtle, var(--cbm-card-bg)); color:var(--cbm-text-muted); border-radius:999px; padding:.34rem .78rem; font-size:.78rem; font-weight:700; cursor:pointer; transition:all .15s; white-space:nowrap; }
        .la-pill:hover { color:var(--cbm-text); border-color:var(--cbm-blue, #365CF5); }
        .la-pill.on { background:var(--cbm-lime, #D2FC59); color:var(--cbm-lime-text, #17161B); border-color:transparent; font-weight:800; }
        .cbm-light .la-pill.on { background:#17161B; color:#FFFFFF; border-color:#17161B; }

        .la-radios { display:flex; flex-wrap:wrap; gap:.35rem; align-items:center; }
        .la-radio { position:relative; display:inline-flex; align-items:center; justify-content:center; min-width:3rem; padding:.32rem .62rem; border-radius:.55rem; border:1.5px solid var(--cbm-card-border); background:var(--cbm-card-bg-subtle, var(--cbm-input-bg)); color:var(--cbm-text-muted); font-size:.76rem; font-weight:800; cursor:pointer; transition:all .14s; user-select:none; }
        .la-radio input { position:absolute; opacity:0; width:1px; height:1px; pointer-events:none; }
        .la-radio:hover { border-color:var(--cbm-blue, #365CF5); color:var(--cbm-text); }
        .la-radio.is-active-H { background:var(--cbm-status-success-bg, rgba(16,185,129,.16)); border-color:var(--cbm-status-success, #10b981); color:var(--cbm-status-success-text, #065f46); }
        .la-radio.is-active-S { background:var(--cbm-status-warning-bg, rgba(245,158,11,.16)); border-color:var(--cbm-status-warning, #f59e0b); color:var(--cbm-status-warning-text, #92400e); }
        .la-radio.is-active-SPD { background:var(--cbm-status-info-bg, rgba(59,130,246,.16)); border-color:var(--cbm-blue, #3b82f6); color:var(--cbm-status-info-text, #1e40af); }
        .la-radio.is-active-ASM { background:var(--cbm-lavender-surface, rgba(139,92,246,.16)); border-color:#8b5cf6; color:var(--cbm-lavender-text, #5b21b6); }
        .la-radio.is-active-C { background:var(--cbm-status-danger-bg, rgba(239,68,68,.16)); border-color:var(--cbm-status-danger, #ef4444); color:var(--cbm-status-danger-text, #991b1b); }

        .la-shift-badge { display:inline-flex; align-items:center; gap:.3rem; padding:.18rem .52rem; border-radius:999px; font-size:.7rem; font-weight:800; }
        .la-shift-PAGI { background:var(--cbm-status-warning-bg); color:var(--cbm-status-warning-text); }
        .la-shift-SIANG { background:var(--cbm-status-info-bg); color:var(--cbm-status-info-text); }
        .la-shift-MALAM { background:var(--cbm-lavender-surface); color:var(--cbm-lavender-text); }
        .la-unit-badge { display:inline-block; padding:.14rem .48rem; border-radius:.4rem; font-size:.69rem; font-weight:800; letter-spacing:.03em; background:var(--cbm-bg-subtle, rgba(148,163,184,.16)); color:var(--cbm-text); }

        .la-mobile-cards { display:none; }
        .la-compliance { background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:.9rem; margin-bottom:1rem; overflow:hidden; }
        .la-compliance summary { list-style:none; cursor:pointer; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.5rem; padding:.72rem 1rem; font-size:.82rem; font-weight:800; color:var(--cbm-text); }
        .la-compliance summary::-webkit-details-marker { display:none; }
        .la-comp-badge { display:inline-flex; align-items:center; gap:.25rem; padding:.16rem .56rem; border-radius:999px; font-size:.69rem; font-weight:800; white-space:nowrap; }
        .la-comp-success { background:var(--cbm-status-success-bg, rgba(16,185,129,.16)); color:var(--cbm-status-success-text, #065f46); }
        .la-comp-warning { background:var(--cbm-status-warning-bg, rgba(245,158,11,.16)); color:var(--cbm-status-warning-text, #92400e); }
        .la-comp-danger { background:var(--cbm-status-danger-bg, rgba(239,68,68,.16)); color:var(--cbm-status-danger-text, #991b1b); }
        .la-comp-row { cursor:pointer; transition:background .12s; }
        .la-comp-row:hover { background:var(--cbm-nav-hover, rgba(148,163,184,.08)); }
        .la-comp-row.is-selected { background:var(--cbm-status-info-bg, rgba(59,130,246,.12)); }
        .la-comp-bar { width:72px; height:6px; border-radius:999px; background:var(--cbm-card-border); overflow:hidden; display:inline-block; vertical-align:middle; margin-right:.4rem; }
        .la-comp-bar > span { display:block; height:100%; border-radius:999px; }

        .la-sta-panel { background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:.9rem; padding:1rem 1.15rem; margin-bottom:1rem; }
        .la-sta-head { display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:.75rem; margin-bottom:.85rem; }
        .la-sta-title { font-weight:800; font-size:.94rem; color:var(--cbm-text); display:flex; align-items:center; gap:.45rem; flex-wrap:wrap; }
        .la-sta-sub { font-size:.75rem; color:var(--cbm-text-muted); margin-top:.18rem; }
        .la-sta-filters { display:flex; align-items:center; gap:.42rem; flex-wrap:wrap; }
        .la-sta-filter-btn { display:inline-flex; align-items:center; gap:.35rem; border:1px solid var(--cbm-card-border); background:transparent; color:var(--cbm-text-muted); border-radius:999px; padding:.28rem .72rem; font-size:.74rem; font-weight:700; cursor:pointer; transition:all .14s ease; white-space:nowrap; }
        .la-sta-filter-btn:hover { color:var(--cbm-text); border-color:var(--cbm-blue, #365CF5); }
        .la-sta-filter-btn.is-active-all { border-color:var(--cbm-blue, #365CF5); color:var(--cbm-blue, #365CF5); background:rgba(54,92,245,0.10); }
        .la-sta-filter-btn.is-active-reported { border-color:#10b981; color:#10b981; background:rgba(16,185,129,0.12); }
        .la-sta-filter-btn.is-active-missing { border-color:#ef4444; color:#f87171; background:rgba(239,68,68,0.12); }
        .cbm-light .la-sta-filter-btn.is-active-reported { color:#047857; }
        .cbm-light .la-sta-filter-btn.is-active-missing { color:#dc2626; }
        .la-sta-dot-sm { width:.52rem; height:.52rem; border-radius:999px; display:inline-block; flex-shrink:0; }
        .la-sta-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(148px, 1fr)); gap:.55rem; }
        .la-sta-chip { border-radius:.6rem; padding:.55rem .7rem; text-align:left; cursor:pointer; display:flex; flex-direction:column; gap:.22rem; transition:transform .12s ease, box-shadow .12s ease; color:var(--cbm-text); }
        .la-sta-chip:hover { transform:translateY(-1px); }
        .la-sta-chip.is-green { background:rgba(16,185,129,0.11); border:1px solid rgba(16,185,129,0.40); }
        .la-sta-chip.is-red { background:rgba(239,68,68,0.10); border:1px solid rgba(239,68,68,0.38); }
        .la-sta-chip.is-selected { box-shadow:0 0 0 2px var(--cbm-blue, #365CF5); transform:translateY(-1px); }
        .la-sta-chip-top { display:flex; align-items:center; justify-content:space-between; gap:.35rem; width:100%; }
        .la-sta-code { display:inline-flex; align-items:center; gap:.38rem; font-weight:800; font-size:.87rem; color:var(--cbm-text); }
        .la-sta-dot { width:.58rem; height:.58rem; border-radius:999px; display:inline-block; flex-shrink:0; }
        .la-sta-chip.is-green .la-sta-dot { background:#10b981; }
        .la-sta-chip.is-red .la-sta-dot { background:#ef4444; }
        .la-sta-mp { font-size:.67rem; font-weight:700; color:var(--cbm-text-muted); white-space:nowrap; }
        .la-sta-status { font-size:.7rem; font-weight:700; line-height:1.25; }
        .la-sta-chip.is-green .la-sta-status { color:#10b981; }
        .la-sta-chip.is-red .la-sta-status { color:#f87171; }
        .cbm-light .la-sta-chip.is-green .la-sta-status { color:#047857; }
        .cbm-light .la-sta-chip.is-red .la-sta-status { color:#dc2626; }
        .la-sta-empty { padding:.95rem; text-align:center; color:var(--cbm-text-muted); font-size:.81rem; border:1px dashed var(--cbm-card-border); border-radius:.55rem; }

        .la-export-btn { background:#107c41; color:#fff; border:1px solid #107c41; border-radius:.65rem; padding:.48rem .9rem; font-size:.8rem; font-weight:700; cursor:pointer; transition:filter .15s; white-space:nowrap; }
        .la-export-btn:hover { filter:brightness(1.06); }
        .la-export-btn:disabled { opacity:.6; cursor:not-allowed; }
        .la-card-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.6rem .9rem; padding:.72rem 1rem; border-bottom:1px solid var(--cbm-card-border); background:var(--cbm-card-bg-subtle, transparent); }
        .la-legend { display:flex; flex-wrap:wrap; align-items:center; gap:.45rem .9rem; font-size:.74rem; color:var(--cbm-text-muted); }
        @media (max-width: 768px) {
            .la-desktop-table { display:none; }
            .la-mobile-cards { display:grid; gap:.65rem; padding:.75rem; }
            .la-mcard { border:1px solid var(--cbm-card-border); border-radius:.85rem; padding:.85rem; background:var(--cbm-card-bg-subtle, var(--cbm-card-bg)); display:grid; gap:.6rem; }
            .la-radios { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:.3rem; width:100%; }
            .la-radio { min-width:0; padding:.48rem .2rem; font-size:.74rem; }
            .la-toolbar { padding:.7rem; }
            .la-filter-group { width:100%; }
            .la-filter-group input, .la-filter-group select { flex:1 1 8rem; min-width:0; }
            .la-card-head { padding:.7rem .75rem; }
            .la-card-head .la-mark-all-btn { width:100%; justify-content:center; }
        }
    </style>

    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">
                {{ $scopeUnitLabel }} &bull; {{ $scopeStaLabel }}
                @if(!empty($leaderShiftScope['scoped']))
                    &bull; Your Shift: {{ $leaderShiftScope['leader_code'] }} &middot; {{ $leaderShiftScope['group_label'] }}@if(!empty($leaderShiftScope['leader_time_range'])) &middot; {{ $leaderShiftScope['leader_time_range'] }}@endif
                @endif
            </div>
            <div class="mod-title">Daily Attendance</div>
            <div class="mod-subtitle">
                {{ $dateDisplay }} &mdash; showing only staff scheduled to work on the roster (<strong>OFF / Leave / Sick</strong> entries are excluded).
            </div>
        </div>
        <div class="mod-actions" style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
            @if($hasAnyRows)
                <button
                    type="button"
                    wire:click="exportExcel"
                    wire:loading.attr="disabled"
                    wire:target="exportExcel"
                    class="la-export-btn"
                >
                    <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                    <span wire:loading wire:target="exportExcel">Exporting...</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Summary Strip --}}
    <div class="la-summary">
        <div class="la-stat">
            <div class="la-stat-label">Scheduled</div>
            <div class="la-stat-val">{{ $summary['scheduled'] }}</div>
        </div>
        <div class="la-stat">
            <div class="la-stat-label">Recorded</div>
            <div class="la-stat-val" style="color:var(--cbm-blue, #365CF5);">{{ $summary['filled'] }} / {{ $summary['scheduled'] }}</div>
        </div>
        <div class="la-stat">
            <div class="la-stat-label">Pending</div>
            <div class="la-stat-val" style="color:{{ $summary['unfilled'] > 0 ? 'var(--cbm-status-warning-text, #f59e0b)' : 'var(--cbm-status-success-text, #10b981)' }};">{{ $summary['unfilled'] }}</div>
        </div>
        <div class="la-stat">
            <div class="la-stat-label">H · Present</div>
            <div class="la-stat-val" style="color:var(--cbm-status-success-text, #10b981);">{{ $summary['H'] }}</div>
        </div>
        <div class="la-stat">
            <div class="la-stat-label">S · Sick</div>
            <div class="la-stat-val" style="color:var(--cbm-status-warning-text, #f59e0b);">{{ $summary['S'] }}</div>
        </div>
        <div class="la-stat">
            <div class="la-stat-label">SPD</div>
            <div class="la-stat-val" style="color:var(--cbm-status-info-text, #3b82f6);">{{ $summary['SPD'] }}</div>
        </div>
        <div class="la-stat">
            <div class="la-stat-label">ASM · Assess</div>
            <div class="la-stat-val" style="color:var(--cbm-lavender-text, #8b5cf6);">{{ $summary['ASM'] }}</div>
        </div>
        <div class="la-stat">
            <div class="la-stat-label">C · Leave</div>
            <div class="la-stat-val" style="color:var(--cbm-status-danger-text, #ef4444);">{{ $summary['C'] }}</div>
        </div>
    </div>

    {{-- Station Report Status (Red / Green Grid) --}}
    @if($showStationStatusPanel && !empty($stationStatus) && $stationStatus['total_stations'] > 0)
        @php
            $activeUnitBadge = $divisionFilter !== ''
                ? ($divisionLabels[$divisionFilter] ?? strtoupper($divisionFilter))
                : 'All Units';
        @endphp
        <div class="la-sta-panel">
            <div class="la-sta-head">
                <div>
                    <div class="la-sta-title">
                        <span>Station Report Status</span>
                        <span class="la-unit-badge">{{ $activeUnitBadge }}</span>
                        <span style="font-size:.74rem; font-weight:700; color:var(--cbm-text-muted);">({{ $workDate }})</span>
                    </div>
                    <div class="la-sta-sub">
                        Showing <strong>{{ $stationStatus['total_stations'] }}</strong> active stations &mdash; Green = reported, Red = not reported yet. Click a station to filter.
                    </div>
                </div>
                <div class="la-sta-filters">
                    <button
                        type="button"
                        wire:click="setStationStatusFilter('all')"
                        class="la-sta-filter-btn {{ $stationStatusFilter === 'all' ? 'is-active-all' : '' }}"
                    >
                        All ({{ $stationStatus['total_stations'] }})
                    </button>
                    <button
                        type="button"
                        wire:click="setStationStatusFilter('reported')"
                        class="la-sta-filter-btn {{ $stationStatusFilter === 'reported' ? 'is-active-reported' : '' }}"
                    >
                        <span class="la-sta-dot-sm" style="background:#10b981;"></span>
                        Reported ({{ $stationStatus['reported_count'] }})
                    </button>
                    <button
                        type="button"
                        wire:click="setStationStatusFilter('missing')"
                        class="la-sta-filter-btn {{ $stationStatusFilter === 'missing' ? 'is-active-missing' : '' }}"
                    >
                        <span class="la-sta-dot-sm" style="background:#ef4444;"></span>
                        Not Reported ({{ $stationStatus['missing_count'] }})
                    </button>
                </div>
            </div>

            @if(empty($stationStatus['filtered_stations']))
                <div class="la-sta-empty">
                    No stations match the selected status filter.
                </div>
            @else
                <div class="la-sta-grid">
                    @foreach($stationStatus['filtered_stations'] as $staRow)
                        @php
                            $isGreen = (bool) $staRow['has_report'];
                            $isStaSelected = strtoupper($stationFilter) === $staRow['code'];
                        @endphp
                        <button
                            type="button"
                            wire:key="la-sta-chip-{{ $staRow['code'] }}"
                            wire:click="selectStationCard('{{ $staRow['code'] }}')"
                            title="{{ $staRow['summary_title'] }}"
                            data-sta-code="{{ $staRow['code'] }}"
                            data-sta-status="{{ $isGreen ? 'green' : 'red' }}"
                            class="la-sta-chip {{ $isGreen ? 'is-green' : 'is-red' }} {{ $isStaSelected ? 'is-selected' : '' }}"
                        >
                            <div class="la-sta-chip-top">
                                <span class="la-sta-code">
                                    <span class="la-sta-dot"></span>
                                    {{ $staRow['code'] }}
                                </span>
                                @if($staRow['scheduled'] > 0)
                                    <span class="la-sta-mp">{{ $staRow['scheduled'] }} MP</span>
                                @elseif($staRow['mp_count'] > 0)
                                    <span class="la-sta-mp">{{ $staRow['mp_count'] }} MP</span>
                                @else
                                    <span class="la-sta-mp">No roster</span>
                                @endif
                            </div>
                            <div class="la-sta-status">
                                @if($staRow['is_complete'])
                                    &#10003; {{ $staRow['recorded'] }}/{{ $staRow['scheduled'] }} reported
                                @elseif($isGreen)
                                    &#10003; {{ $staRow['recorded'] }}/{{ $staRow['scheduled'] }} ({{ $staRow['pending'] }} left)
                                @elseif($staRow['scheduled'] > 0)
                                    &#10007; 0/{{ $staRow['scheduled'] }} not reported
                                @else
                                    &#10007; No report
                                @endif
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Station & Unit Compliance Monitoring --}}
    @if($showCompliancePanel && count($complianceRows) > 0)
        @php
            $compComplete = collect($complianceRows)->where('status_label', 'Complete')->count();
            $compPastCutoff = collect($complianceRows)->where('status_label', 'Past Cutoff')->count();
        @endphp
        <details class="la-compliance">
            <summary>
                <div style="display:flex; align-items:center; gap:.55rem; flex-wrap:wrap;">
                    <span>Station &amp; Unit Compliance</span>
                    <span class="la-comp-badge la-comp-success">{{ $compComplete }}/{{ count($complianceRows) }} Complete</span>
                    @if($compPastCutoff > 0)
                        <span class="la-comp-badge la-comp-danger">{{ $compPastCutoff }} Past Cutoff</span>
                    @endif
                </div>
                <span style="font-size:.72rem; font-weight:600; color:var(--cbm-text-muted);">
                    Cutoffs: Morning 09:00 &middot; Afternoon 15:00 &middot; Night 21:00 (click row to filter)
                </span>
            </summary>
            <div style="overflow-x:auto; border-top:1px solid var(--cbm-card-border);">
                <table class="mod-table" style="width:100%; border-collapse:collapse; font-size:.79rem;">
                    <thead>
                        <tr>
                            <th>Station</th>
                            <th>Unit</th>
                            <th style="text-align:right;">Scheduled</th>
                            <th style="text-align:right;">Recorded</th>
                            <th style="text-align:right;">Pending</th>
                            <th>Completion</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($complianceRows as $comp)
                            @php
                                $isSelectedRow = strtoupper($stationFilter) === $comp['station'] && strtolower($divisionFilter) === $comp['unit'];
                                $barColor = $comp['status_tone'] === 'success' ? '#10b981' : ($comp['status_tone'] === 'danger' ? '#ef4444' : '#f59e0b');
                            @endphp
                            <tr
                                wire:key="la-comp-{{ $comp['station'] }}-{{ $comp['unit'] }}"
                                wire:click="filterByStationAndUnit('{{ $comp['station'] }}', '{{ $comp['unit'] }}')"
                                class="la-comp-row {{ $isSelectedRow ? 'is-selected' : '' }}"
                            >
                                <td style="font-weight:800;">{{ $comp['station'] }}</td>
                                <td><span class="la-unit-badge">{{ $comp['unit_label'] }}</span></td>
                                <td style="text-align:right; font-weight:700;">{{ $comp['scheduled'] }}</td>
                                <td style="text-align:right; color:var(--cbm-blue, #365CF5); font-weight:700;">{{ $comp['recorded'] }}</td>
                                <td style="text-align:right; font-weight:800; color:{{ $comp['pending'] > 0 ? 'var(--cbm-status-warning-text, #f59e0b)' : 'var(--cbm-status-success-text, #10b981)' }};">{{ $comp['pending'] }}</td>
                                <td style="white-space:nowrap;">
                                    <span class="la-comp-bar"><span style="width:{{ min(100, max(0, $comp['completion_pct'])) }}%; background:{{ $barColor }};"></span></span>
                                    <span style="font-weight:700;">{{ number_format($comp['completion_pct'], 1) }}%</span>
                                </td>
                                <td>
                                    <span class="la-comp-badge la-comp-{{ $comp['status_tone'] }}">{{ $comp['status_label'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif

    {{-- Filter Toolbar --}}
    <div class="la-toolbar">
        <div class="la-filter-group">
            <input type="date" wire:model.live="workDate" class="mod-input" aria-label="Select Date" style="font-size:.82rem; padding:.4rem .65rem;">

            @if($allowedStations === null || count($allowedStations) > 1)
                <select wire:model.live="stationFilter" class="mod-input" aria-label="Filter Station" style="font-size:.82rem; padding:.4rem .65rem;">
                    <option value="">All Stations</option>
                    @foreach($stationOptions as $staOpt)
                        <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                    @endforeach
                </select>
            @else
                <span class="la-unit-badge">{{ $scopeStaLabel }}</span>
            @endif

            @if(count($allowedDivisions) > 1)
                <div style="display:inline-flex; gap:.3rem; flex-wrap:wrap;">
                    <button type="button" wire:click="$set('divisionFilter', '')" class="la-pill {{ $divisionFilter === '' ? 'on' : '' }}">All Units</button>
                    @foreach($allowedDivisions as $divKey)
                        <button type="button" wire:click="$set('divisionFilter', '{{ $divKey }}')" class="la-pill {{ $divisionFilter === $divKey ? 'on' : '' }}">{{ $divisionLabels[$divKey] ?? strtoupper($divKey) }}</button>
                    @endforeach
                </div>
            @else
                <span class="la-unit-badge">{{ $scopeUnitLabel }}</span>
            @endif
        </div>

        <div class="la-filter-group">
            @if(($leaderShiftScope['status'] ?? '') === 'working_day')
                <div style="display:inline-flex; gap:.25rem; flex-wrap:wrap;">
                    @foreach(['' => 'All Morning-Afternoon', 'PAGI' => 'Morning', 'SIANG' => 'Afternoon'] as $shVal => $shLbl)
                        <button type="button" wire:click="$set('shiftFilter', '{{ $shVal }}')" class="la-pill {{ $shiftFilter === $shVal ? 'on' : '' }}">{{ $shLbl }}</button>
                    @endforeach
                </div>
            @elseif(($leaderShiftScope['status'] ?? '') === 'working_night')
                <span class="la-shift-badge la-shift-MALAM">Night Shift &bull; {{ $leaderShiftScope['leader_code'] }}</span>
            @elseif(($leaderShiftScope['status'] ?? '') === 'off_duty')
                <span class="la-unit-badge">Off Duty &bull; {{ $leaderShiftScope['leader_code'] }}</span>
            @else
                <div style="display:inline-flex; gap:.25rem; flex-wrap:wrap;">
                    @foreach(['' => 'All Shifts', 'DAY' => 'Morning-Afternoon', 'PAGI' => 'Morning', 'SIANG' => 'Afternoon', 'MALAM' => 'Night'] as $shVal => $shLbl)
                        <button type="button" wire:click="$set('shiftFilter', '{{ $shVal }}')" class="la-pill {{ $shiftFilter === $shVal ? 'on' : '' }}">{{ $shLbl }}</button>
                    @endforeach
                </div>
            @endif
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name, ID, shift code..." class="mod-input" style="font-size:.82rem; padding:.4rem .7rem; min-width:190px;">
        </div>
    </div>

    {{-- Main Roster Check-in Card --}}
    <div class="mod-card" style="overflow:hidden;">
        @if($rows->isEmpty())
            <div style="padding:2.5rem 1.5rem; text-align:center;">
                <div style="font-size:1rem; font-weight:800; color:var(--cbm-text); margin-bottom:.35rem;">
                    @if(is_array($allowedStations) && $allowedStations === [])
                        Account station is not assigned
                    @elseif(($leaderShiftScope['status'] ?? '') === 'off_duty')
                        You are scheduled {{ $leaderShiftScope['leader_code'] }} (Off Duty) on {{ $workDate }}
                    @else
                        No scheduled working staff found
                    @endif
                </div>
                <div style="font-size:.82rem; color:var(--cbm-text-muted);">
                    @if(is_array($allowedStations) && $allowedStations === [])
                        Contact an Administrator to assign a Station (STA) code to your account so your roster list can load.
                    @elseif(($leaderShiftScope['status'] ?? '') === 'off_duty')
                        Daily attendance check-in is only required for shifts where you are scheduled on duty.
                    @else
                        Ensure roster data for <strong>{{ $workDate }}</strong> has been imported, or adjust the shift / unit filter.
                    @endif
                </div>
            </div>
        @else
            <div class="la-card-head">
                <div class="la-legend">
                    <span><strong>H</strong> = Present</span>
                    <span><strong>S</strong> = Sick</span>
                    <span><strong>SPD</strong> = Business Trip</span>
                    <span><strong>ASM</strong> = Assessment</span>
                    <span><strong>C</strong> = Leave</span>
                </div>
                @if($summary['unfilled'] > 0)
                    <button
                        type="button"
                        wire:click="markVisiblePresent"
                        wire:loading.attr="disabled"
                        wire:target="markVisiblePresent"
                        class="mod-btn-primary la-mark-all-btn"
                    >
                        <span wire:loading.remove wire:target="markVisiblePresent">Mark All Present ({{ $summary['unfilled'] }})</span>
                        <span wire:loading wire:target="markVisiblePresent">Saving...</span>
                    </button>
                @endif
            </div>

            {{-- Desktop Table --}}
            <div class="la-desktop-table" style="overflow-x:auto;">
                <table class="mod-table" style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr>
                            <th style="width:44px; text-align:center;">No</th>
                            <th>Employee</th>
                            <th style="width:118px;">Unit / STA</th>
                            <th style="width:195px;">Shift &amp; Code</th>
                            <th style="width:310px;">Attendance Status</th>
                            <th style="min-width:210px;">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $idx => $row)
                            <tr wire:key="la-row-{{ $row['id'] }}">
                                <td style="text-align:center; color:var(--cbm-text-muted); font-size:.78rem;">{{ $idx + 1 }}</td>
                                <td>
                                    <div style="font-weight:700; font-size:.86rem; color:var(--cbm-text);">{{ $row['name'] }}</div>
                                    <div style="font-size:.73rem; color:var(--cbm-text-muted);">{{ $row['nik'] }} &middot; {{ $row['position'] }}</div>
                                </td>
                                <td>
                                    <div style="display:flex; flex-direction:column; gap:.2rem; align-items:flex-start;">
                                        <span class="la-unit-badge">{{ $row['unit_label'] }}</span>
                                        <span style="font-size:.72rem; font-weight:700; color:var(--cbm-text-muted);">{{ $row['station'] }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="la-shift-badge la-shift-{{ $row['shift'] }}">{{ $row['shift'] }}</span>
                                    <span style="font-weight:800; font-size:.82rem; margin-left:.3rem;">{{ $row['shift_code'] }}</span>
                                    @if($row['time_range'] !== '')
                                        <div style="font-size:.71rem; color:var(--cbm-text-muted); margin-top:.18rem;">{{ $row['time_range'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="la-radios" role="radiogroup" aria-label="Attendance status {{ $row['name'] }}">
                                        @foreach($statusOptions as $code => $meta)
                                            <label
                                                class="la-radio {{ $row['status_code'] === $code ? 'is-active-'.$code : '' }}"
                                                title="{{ $meta['full'] }}"
                                            >
                                                <input
                                                    type="radio"
                                                    name="att-{{ $row['id'] }}"
                                                    value="{{ $code }}"
                                                    @checked($row['status_code'] === $code)
                                                    wire:click="setAttendance({{ $row['id'] }}, '{{ $code }}')"
                                                >
                                                <span>{{ $meta['label'] }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </td>
                                <td>
                                    <div style="display:flex; gap:.35rem; align-items:center;">
                                        <input
                                            type="text"
                                            wire:model.defer="notes.{{ $row['id'] }}"
                                            wire:keydown.enter="saveNote({{ $row['id'] }})"
                                            placeholder="Optional notes..."
                                            class="mod-input"
                                            style="font-size:.78rem; padding:.3rem .55rem; width:100%;"
                                        >
                                        <button
                                            type="button"
                                            wire:click="saveNote({{ $row['id'] }})"
                                            class="mod-btn-outline"
                                            style="padding:.28rem .55rem; font-size:.72rem; white-space:nowrap;"
                                            title="Save Notes"
                                        >Save</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="la-mobile-cards">
                @foreach($rows as $idx => $row)
                    <div class="la-mcard" wire:key="la-mcard-{{ $row['id'] }}">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:.5rem;">
                            <div>
                                <div style="font-weight:800; font-size:.9rem; color:var(--cbm-text);">{{ $idx + 1 }}. {{ $row['name'] }}</div>
                                <div style="font-size:.74rem; color:var(--cbm-text-muted);">{{ $row['nik'] }} &middot; {{ $row['unit_label'] }} &middot; {{ $row['station'] }}</div>
                            </div>
                            <div style="text-align:right; flex-shrink:0;">
                                <span class="la-shift-badge la-shift-{{ $row['shift'] }}">{{ $row['shift'] }}</span>
                                <div style="font-size:.72rem; font-weight:800; margin-top:.15rem;">{{ $row['shift_code'] }} {{ $row['time_range'] ? '· '.$row['time_range'] : '' }}</div>
                            </div>
                        </div>

                        <div class="la-radios" role="radiogroup" aria-label="Attendance status {{ $row['name'] }}">
                            @foreach($statusOptions as $code => $meta)
                                <label
                                    class="la-radio {{ $row['status_code'] === $code ? 'is-active-'.$code : '' }}"
                                    title="{{ $meta['full'] }}"
                                >
                                    <input
                                        type="radio"
                                        name="att-m-{{ $row['id'] }}"
                                        value="{{ $code }}"
                                        @checked($row['status_code'] === $code)
                                        wire:click="setAttendance({{ $row['id'] }}, '{{ $code }}')"
                                    >
                                    <span>{{ $meta['label'] }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div style="display:flex; gap:.35rem; align-items:center;">
                            <input
                                type="text"
                                wire:model.defer="notes.{{ $row['id'] }}"
                                wire:keydown.enter="saveNote({{ $row['id'] }})"
                                placeholder="Optional notes..."
                                class="mod-input"
                                style="font-size:.78rem; padding:.35rem .55rem; width:100%;"
                            >
                            <button
                                type="button"
                                wire:click="saveNote({{ $row['id'] }})"
                                class="mod-btn-outline"
                                style="padding:.34rem .6rem; font-size:.72rem; white-space:nowrap;"
                            >Save</button>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($rows->hasPages())
                <div class="mod-pagination" style="padding:.75rem 1rem;">
                    {{ $rows->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
