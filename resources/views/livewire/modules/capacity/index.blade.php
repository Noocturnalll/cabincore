<div>
    <style>
        .cap-targets { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr)); gap: .875rem; padding: 1rem 1.25rem 0; }
        .cap-target { border: 1px solid var(--cbm-card-border); border-left-width: 4px; border-radius: .875rem; padding: .75rem 1rem; background: var(--cbm-card-bg); }
        .cap-target.ok { border-left-color: #10b981; background: rgba(16,185,129,.08); }
        .cap-target.warn { border-left-color: #f59e0b; background: rgba(245,158,11,.08); }
        .cap-target.danger { border-left-color: #ef4444; background: rgba(239,68,68,.08); }
        .cap-target-head { display: flex; justify-content: space-between; align-items: baseline; gap: .5rem; }
        .cap-target-name { font-size: .7rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: var(--cbm-text-muted); }
        .cap-target-value { font-size: 1.5rem; font-weight: 800; color: var(--cbm-text); line-height: 1.1; }
        .cap-target-value small { font-size: .85rem; font-weight: 700; color: var(--cbm-text-muted); }
        .cap-target-note { font-size: .75rem; font-weight: 600; margin-top: .35rem; }
        .cap-target.ok .cap-target-note { color: #10b981; }
        .cap-target.warn .cap-target-note { color: #d97706; }
        .cap-target.danger .cap-target-note { color: #ef4444; }
        .cap-bar { height: 5px; border-radius: 62.4375rem; background: rgba(148,163,184,.25); margin-top: .5rem; overflow: hidden; }
        .cap-bar > span { display: block; height: 100%; border-radius: inherit; }
        .cap-target.ok .cap-bar > span { background: #10b981; }
        .cap-target.warn .cap-bar > span { background: #f59e0b; }
        .cap-target.danger .cap-bar > span { background: #ef4444; }

        .capacity-table { white-space: nowrap; }
        .capacity-table th, .capacity-table td { border: 1px solid var(--cbm-divider); padding: .35rem .6rem; vertical-align: middle; text-align: center; }
        .capacity-table thead th { position: sticky; z-index: 2; background: var(--cbm-card-bg); box-shadow: none; text-align: center; }
        .capacity-table thead tr:first-child th { top: 0; }
        .capacity-table thead tr:nth-child(2) th { top: 2.1rem; }
        .capacity-table .grp-head { letter-spacing: .08em; }
        .capacity-table .grp-ron { background: rgba(59,130,246,.10); }
        .capacity-table .grp-nsrdi { background: rgba(168,85,247,.10); }
        .capacity-table td.kh { font-weight: 800; background: var(--cbm-nav-hover); }
        .capacity-table td.sta { font-weight: 800; }
        .capacity-table td.zero { color: var(--cbm-text-sub); }
        .capacity-table tr.kh-first td { border-top: 2px solid var(--cbm-divider); }
        .capacity-table tfoot td { font-weight: 800; background: var(--cbm-nav-hover); }
        .capacity-table tfoot tr.grand td { font-size: 1rem; }
        .cap-date-nav { display: inline-flex; align-items: flex-end; gap: .375rem; flex-wrap: wrap; }
        .cap-date-nav .mod-btn-outline { padding: .5rem .75rem; }
    </style>

    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-purple">Operations</div>
            <div class="mod-title">Station Capacity &amp; Target</div>
            <div class="mod-subtitle">Technician capacity, live Roster availability deductions (TR/SPD/ASM/Leave/Sick), A/C RON, and NSRDI targets per station &middot; {{ $day->format('l, d F Y') }}</div>
        </div>
    </div>

    <div class="mod-card mod-card-accent-purple">
        {{-- Division Tabs (CBM, AIEC, Painting) --}}
        <div style="display: flex; gap: 0.5rem; padding: 1rem 1.25rem 0.65rem; border-bottom: 1.5px solid var(--cbm-card-border, rgba(255,255,255,.08)); overflow-x: auto; scrollbar-width: none; -webkit-overflow-scrolling: touch; background: rgba(0,0,0,0.12);">
            <button type="button" wire:click="setDivision('cbm')" style="padding: 0.55rem 1.15rem; font-weight: 700; font-size: 0.85rem; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; border: 1px solid {{ $division === 'cbm' ? 'rgba(168, 85, 247, 0.4)' : 'transparent' }}; background: {{ $division === 'cbm' ? 'rgba(168, 85, 247, 0.2)' : 'transparent' }}; color: {{ $division === 'cbm' ? '#c084fc' : 'var(--cbm-text-muted, #94a3b8)' }}; box-shadow: {{ $division === 'cbm' ? '0 2px 8px rgba(168, 85, 247, 0.15)' : 'none' }}; transition: all .2s ease;">
                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #a855f7;"></span>
                CBM (CABIN MAINTENANCE)
            </button>
            <button type="button" wire:click="setDivision('aiec')" style="padding: 0.55rem 1.15rem; font-weight: 700; font-size: 0.85rem; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; border: 1px solid {{ $division === 'aiec' ? 'rgba(16, 185, 129, 0.4)' : 'transparent' }}; background: {{ $division === 'aiec' ? 'rgba(16, 185, 129, 0.2)' : 'transparent' }}; color: {{ $division === 'aiec' ? '#34d399' : 'var(--cbm-text-muted, #94a3b8)' }}; box-shadow: {{ $division === 'aiec' ? '0 2px 8px rgba(16, 185, 129, 0.15)' : 'none' }}; transition: all .2s ease;">
                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #10b981;"></span>
                AIEC (CAPABILITY &amp; CAPACITY)
            </button>
            <button type="button" wire:click="setDivision('painting')" style="padding: 0.55rem 1.15rem; font-weight: 700; font-size: 0.85rem; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; border: 1px solid {{ $division === 'painting' ? 'rgba(245, 158, 11, 0.4)' : 'transparent' }}; background: {{ $division === 'painting' ? 'rgba(245, 158, 11, 0.2)' : 'transparent' }}; color: {{ $division === 'painting' ? '#fbbf24' : 'var(--cbm-text-muted, #94a3b8)' }}; box-shadow: {{ $division === 'painting' ? '0 2px 8px rgba(245, 158, 11, 0.15)' : 'none' }}; transition: all .2s ease;">
                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #f59e0b;"></span>
                PAINTING
            </button>
        </div>

        <div class="mod-toolbar">
            <div class="mod-filters">
                <div class="cap-date-nav">
                    <button type="button" class="mod-btn-outline" wire:click="shiftDay(-1)" aria-label="Previous day">&lsaquo;</button>
                    <label class="mod-field mod-field-labelled"><span>Date</span>
                        <input wire:model.live="activeDate" type="date" class="mod-search-input mod-input-plain">
                    </label>
                    <button type="button" class="mod-btn-outline" wire:click="shiftDay(1)" aria-label="Next day">&rsaquo;</button>
                    <button type="button" class="mod-btn-outline" wire:click="goToActiveDate">Active Date</button>
                    <label class="mod-field mod-field-labelled"><span>Station</span>
                        <select wire:model.live="stationFilter" class="cbm-form-select" style="min-width:8.5rem;" aria-label="Filter Station">
                            <option value="">All Stations</option>
                            @foreach($stationOptions as $stn)
                                <option value="{{ $stn }}">{{ $stn }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if($stationFilter !== '')
                        <button type="button" class="mod-btn-outline" wire:click="resetFilters">✕ Reset</button>
                    @endif
                </div>
                <span wire:loading wire:target="activeDate, shiftDay, goToActiveDate, setDivision, stationFilter, resetFilters" class="cbm-spinner" aria-label="Loading"></span>
            </div>
            <div class="mod-meta" style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                <button type="button" wire:click="exportExcel" wire:loading.attr="disabled" class="mod-btn-outline" style="padding:.4rem .75rem;font-size:.8rem;display:inline-flex;align-items:center;gap:.35rem;" title="Download Multi-Sheet Station Capacity Workbook">
                    <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                    <span wire:loading wire:target="exportExcel">Exporting...</span>
                </button>
                @if($division === 'cbm')
                    @if($hasReport)
                        <span class="mod-badge-closed" title="This date has an archived report snapshot"><span class="mod-badge-dot"></span>Archived Data (Saved)</span>
                    @else
                        <span class="mod-badge-progress" title="No archived report yet; using Master Station template"><span class="mod-badge-dot"></span>Live Data (Master Template)</span>
                    @endif
                    <span class="mod-record-count">{{ $stationCount }} {{ $stationCount === 1 ? 'station' : 'stations' }}</span>
                @elseif($division === 'aiec')
                    <span class="mod-badge-closed"><span class="mod-badge-dot"></span>{{ count($aiecCapabilities) }} Listed Stations</span>
                @else
                    <span class="mod-badge-closed"><span class="mod-badge-dot"></span>NSRDI Painting ({{ count($paintingStations) }})</span>
                @endif
            </div>
        </div>

        @if($division === 'cbm')
        {{-- Target NSRDI --}}
        <div class="cap-targets">
            @foreach(['JT', 'IU', 'ID'] as $aoc)
                @php
                    $current = $nsrdiTotals[$aoc] ?? 0;
                    $target = (int) ($targets[$aoc] ?? 0);
                    $reached = $target > 0 ? $current >= $target : false;
                    $pct = $target > 0 ? min(100, (int) round($current / $target * 100)) : 0;
                    $statusClass = $target <= 0 ? 'warn' : ($pct >= 80 ? 'ok' : ($pct >= 50 ? 'warn' : 'danger'));
                @endphp
                <div class="cap-target {{ $statusClass }}">
                    <div class="cap-target-head">
                        <span class="cap-target-name">{{ $aoc }} &middot; NSRDI Closed Target</span>
                        <span class="cap-target-value">{{ $current }} <small>/ {{ $target }}</small></span>
                    </div>
                    <div class="cap-bar" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ $pct }}%;"></span></div>
                    <div class="cap-target-note">
                        @if($target <= 0)
                            Target not configured
                        @elseif($reached)
                            Target reached{{ $current > $target ? ' (+'.($current - $target).')' : '' }} ({{ $pct }}%)
                        @else
                            {{ $target - $current }} remaining to target ({{ $pct }}%)
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mod-table-wrap" style="margin-top:1rem;">
            @if($stationCount === 0)
                <div class="mod-empty">
                    <div class="mod-empty-title">{{ $stationFilter !== '' ? 'No matching station' : 'No stations configured' }}</div>
                    <div class="mod-empty-sub">
                        @if($stationFilter !== '')
                            Station {{ $stationFilter }} is not present in the CBM Station Capacity list.
                        @else
                            Station capacity list has not been configured yet.
                            @if(auth()->user()?->hasRole(\App\Helpers\RoleHelper::SUPER_ADMIN))
                                <a href="{{ route('master.capacity-config') }}" wire:navigate style="color:var(--cbm-blue);font-weight:700;">Configure in Capacity Config</a>
                            @else
                                Contact Super Admin to configure stations.
                            @endif
                        @endif
                    </div>
                </div>
            @else
            <table class="mod-table capacity-table">
                <thead>
                    <tr>
                        <th rowspan="2" colspan="3">NO</th>
                        <th rowspan="2" colspan="2">STA</th>
                        <th colspan="6" class="grp-head">CABIN TECHNICIAN &amp; LIVE AVAILABILITY</th>
                        <th colspan="6" class="grp-head grp-ron">A/C RON</th>
                        <th colspan="5" class="grp-head grp-nsrdi">NSRDI CLOSED</th>
                    </tr>
                    <tr>
                        <th>TIME</th>
                        <th>DAY</th>
                        <th>NIGHT</th>
                        <th>PLANNED</th>
                        <th title="Away on Training, SPD, Assessment, Leave, or Sick">AWAY</th>
                        <th>NET ACTIVE</th>
                        @foreach(['JT','IW','ID','IU','SL','OD'] as $k)<th class="grp-ron">{{ $k }}</th>@endforeach
                        @foreach(['JT','IW','ID','IU'] as $k)<th class="grp-nsrdi">{{ $k }}</th>@endforeach
                        <th class="grp-nsrdi">TOTAL</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($capacityData as $kh => $rows)
                        @foreach($rows as $index => $row)
                            @php
                                $d = $row['deduction'] ?? ['training' => 0, 'spd' => 0, 'assessment' => 0, 'cuti' => 0, 'sakit' => 0];
                                $awayTip = "TR: {$d['training']}, SPD: {$d['spd']}, ASM: {$d['assessment']}, Leave: {$d['cuti']}, Sick: {$d['sakit']}";
                            @endphp
                            <tr class="{{ $index === 0 ? 'kh-first' : '' }}" wire:key="cap-{{ $kh }}-{{ $row['sta'] }}-{{ $index }}">
                                @if($index === 0)
                                    <td rowspan="{{ count($rows) }}" class="kh">{{ $kh }}</td>
                                @endif
                                <td>{{ $row['no'] }}</td>
                                <td>{{ $row['group'] }}</td>
                                <td class="sta">{{ $row['sta'] }}</td>
                                <td class="sta">{{ $row['code_store'] }}</td>
                                <td>{{ $row['time'] }}</td>
                                <td class="{{ $row['day'] ? '' : 'zero' }}">{{ $row['day'] ?: '-' }}</td>
                                <td class="{{ $row['night'] ? '' : 'zero' }}">{{ $row['night'] ?: '-' }}</td>
                                <td style="font-weight:700;">{{ $row['planned'] ?: '-' }}</td>
                                <td title="{{ $awayTip }}" class="{{ $row['away'] ? '' : 'zero' }}" style="{{ $row['away'] ? 'color:#f59e0b;font-weight:800;' : '' }}">
                                    {{ $row['away'] ? '-'.$row['away'] : '-' }}
                                </td>
                                <td style="font-weight:800;color:{{ $row['away'] > 0 ? '#34d399' : 'var(--cbm-text)' }};">{{ $row['net'] }}</td>
                                @foreach(['JT','IW','ID','IU','SL','OD'] as $k)
                                    <td class="{{ $row['ron'][$k] ? '' : 'zero' }}">{{ $row['ron'][$k] ?: '-' }}</td>
                                @endforeach
                                @foreach(['JT','IW','ID','IU'] as $k)
                                    <td class="{{ $row['nsrdi'][$k] ? '' : 'zero' }}">{{ $row['nsrdi'][$k] ?: '-' }}</td>
                                @endforeach
                                <td style="font-weight:800;" class="{{ $row['nsrdi']['TOTAL'] ? '' : 'zero' }}">{{ $row['nsrdi']['TOTAL'] ?: '-' }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" style="text-align:right;">TOTAL</td>
                        <td>{{ $totals['day'] }}</td>
                        <td>{{ $totals['night'] }}</td>
                        <td>{{ $totals['planned'] }}</td>
                        <td style="color:#f59e0b;">{{ $totals['away'] ? '-'.$totals['away'] : '0' }}</td>
                        <td style="color:#34d399;">{{ $totals['net'] }}</td>
                        @foreach(['JT','IW','ID','IU','SL','OD'] as $k)<td>{{ $totals['ron'][$k] }}</td>@endforeach
                        @foreach(['JT','IW','ID','IU','TOTAL'] as $k)<td>{{ $totals['nsrdi'][$k] }}</td>@endforeach
                    </tr>
                    <tr class="grand">
                        <td colspan="6" style="text-align:right;">GRAND TOTAL</td>
                        <td colspan="3">{{ $totals['planned'] }} Planned</td>
                        <td>{{ $totals['away'] }} Away</td>
                        <td>{{ $totals['net'] }} Net Active</td>
                        <td colspan="6">{{ array_sum($totals['ron']) }} A/C RON</td>
                        <td colspan="5">{{ $totals['nsrdi']['TOTAL'] }} NSRDI</td>
                    </tr>
                </tfoot>
            </table>
            @endif
        </div>

        @if($unlistedTotal > 0)
            <div class="mod-hint mod-hint-warn" style="margin:1rem 1.25rem;">
                {{ $unlistedTotal }} closed NSRDI records came from stations not in the CBM Capacity list
                ({{ implode(', ', array_map(fn ($s, $v) => $s.': '.$v['TOTAL'], array_keys($unlisted), $unlisted)) }}).
                They are included in the AOC target cards above, not in the table.
            </div>
        @endif
        @elseif($division === 'aiec')
        {{-- AIEC Capability & Capacity Table --}}
        <div class="mod-table-wrap" style="margin-top:1rem;">
            <table class="mod-table capacity-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">NO</th>
                        <th>STATION</th>
                        <th>AIRPORT / STATION NAME</th>
                        <th>FLEET TYPE</th>
                        <th>PLAN MP</th>
                        <th>AWAY</th>
                        <th>NET MP</th>
                        <th class="grp-head" style="background: rgba(16, 185, 129, 0.15);">DCI CAPACITY</th>
                        <th class="grp-head" style="background: rgba(16, 185, 129, 0.15);">DCI ACTUAL</th>
                        <th class="grp-head" style="background: rgba(59, 130, 246, 0.15);">DCE CAPACITY</th>
                        <th class="grp-head" style="background: rgba(59, 130, 246, 0.15);">DCE ACTUAL</th>
                        <th>OPERATIONAL NOTES</th>
                    </tr>
                </thead>
                <tbody>
                    @php $no = 1; @endphp
                    @forelse($aiecCapabilities as $code => $cap)
                        @php
                            $realDci = $aiecDone[$code]['DCI'] ?? 0;
                            $realDce = $aiecDone[$code]['DCE'] ?? 0;
                            $maxDci = $cap['dci_cap'] ?? 0;
                            $maxDce = $cap['dce_cap'] ?? 0;
                            $dedAiec = $rosterDeductions[$code] ?? ['training' => 0, 'spd' => 0, 'assessment' => 0, 'cuti' => 0, 'sakit' => 0, 'total_away' => 0];
                            $awayAiec = (int) $dedAiec['total_away'];
                            $netAiec = max(0, round((float) $cap['mp_plan'] - $awayAiec, 1));
                            $awayTipAiec = "TR: {$dedAiec['training']}, SPD: {$dedAiec['spd']}, ASM: {$dedAiec['assessment']}, Leave: {$dedAiec['cuti']}, Sick: {$dedAiec['sakit']}";
                        @endphp
                        <tr wire:key="aiec-cap-{{ $code }}">
                            <td>{{ $no++ }}</td>
                            <td class="sta" style="font-weight: 800; color: #34d399;">{{ $code }}</td>
                            <td style="text-align: left; font-weight: 600;">{{ $cap['name'] }}</td>
                            <td>{{ $cap['ac_types'] }}</td>
                            <td>{{ $cap['mp_plan'] }} MP</td>
                            <td title="{{ $awayTipAiec }}" style="color:{{ $awayAiec > 0 ? '#f59e0b' : 'var(--cbm-text-muted)' }};font-weight:{{ $awayAiec > 0 ? '800' : '400' }};">
                                {{ $awayAiec > 0 ? '-'.$awayAiec : '-' }}
                            </td>
                            <td style="font-weight:800;color:{{ $awayAiec > 0 ? '#34d399' : 'var(--cbm-text)' }};">{{ $netAiec }} MP</td>
                            <td style="font-weight: 700;">{{ $maxDci }} / day</td>
                            <td style="font-weight: 800; color: {{ $realDci >= $maxDci && $maxDci > 0 ? '#10b981' : 'var(--cbm-text)' }};">
                                {{ $realDci }}
                            </td>
                            <td style="font-weight: 700;">{{ $maxDce }} / day</td>
                            <td style="font-weight: 800; color: {{ $realDce >= $maxDce && $maxDce > 0 ? '#3b82f6' : 'var(--cbm-text)' }};">
                                {{ $realDce }}
                            </td>
                            <td style="text-align: left; font-size: 0.8rem; color: var(--cbm-text-muted);">
                                {{ $cap['notes'] ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="12" class="mod-subtitle" style="padding:1.25rem;">No AIEC stations match this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @else
        {{-- Painting Capacity & Target Table --}}
        <div class="mod-table-wrap" style="margin-top:1rem;">
            <table class="mod-table capacity-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">NO</th>
                        <th>STATION</th>
                        <th>LOCATION NAME</th>
                        <th>HANGAR / LINE CAPACITY</th>
                        <th>AWAY (ROSTER)</th>
                        <th>NSRDI PAINTING CLOSED</th>
                        <th>TARGET STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    @php $pNo = 1; @endphp
                    @forelse($paintingStations as $ps)
                        @php
                            $realP = $paintingLogs[$ps['code']] ?? 0;
                            $dedPaint = $rosterDeductions[$ps['code']] ?? ['training' => 0, 'spd' => 0, 'assessment' => 0, 'cuti' => 0, 'sakit' => 0, 'total_away' => 0];
                            $awayPaint = (int) $dedPaint['total_away'];
                            $awayTipPaint = "TR: {$dedPaint['training']}, SPD: {$dedPaint['spd']}, ASM: {$dedPaint['assessment']}, Leave: {$dedPaint['cuti']}, Sick: {$dedPaint['sakit']}";
                        @endphp
                        <tr wire:key="paint-cap-{{ $ps['code'] }}">
                            <td>{{ $pNo++ }}</td>
                            <td class="sta" style="font-weight: 800; color: #fbbf24;">{{ $ps['code'] }}</td>
                            <td style="text-align: left; font-weight: 600;">{{ $ps['name'] }}</td>
                            <td style="text-align: left;">{{ $ps['cap'] }}</td>
                            <td title="{{ $awayTipPaint }}" style="color:{{ $awayPaint > 0 ? '#f59e0b' : 'var(--cbm-text-muted)' }};font-weight:{{ $awayPaint > 0 ? '800' : '400' }};">
                                {{ $awayPaint > 0 ? '-'.$awayPaint : '-' }}
                            </td>
                            <td style="font-weight: 800; font-size: 1rem; color: #fbbf24;">{{ $realP }} {{ $realP === 1 ? 'job' : 'jobs' }} closed</td>
                            <td>
                                @if($realP >= $ps['target'])
                                    <span class="mod-badge-closed" style="background: rgba(16, 185, 129, 0.2); color: #34d399;"><span class="mod-badge-dot"></span>Target Reached ({{ $realP }}/{{ $ps['target'] }})</span>
                                @elseif($realP > 0)
                                    <span class="mod-badge-progress" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24;"><span class="mod-badge-dot"></span>In Progress ({{ $realP }}/{{ $ps['target'] }})</span>
                                @else
                                    <span style="color: var(--cbm-text-muted); font-size: 0.8rem;">Standby / No Jobs</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="mod-subtitle" style="padding:1.25rem;">No Painting stations match this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
