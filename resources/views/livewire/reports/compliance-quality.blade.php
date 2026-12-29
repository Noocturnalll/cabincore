<div class="cbm-page-container">
    <style>
        .cq-kpi-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(195px, 1fr)); gap:.85rem; margin-bottom:1.1rem; }
        .cq-kpi { background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:.85rem; padding:1rem 1.1rem; }
        .cq-kpi-label { font-size:.7rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; color:var(--cbm-text-muted); }
        .cq-kpi-val { font-size:1.65rem; font-weight:900; margin-top:.25rem; color:var(--cbm-text); line-height:1.1; }
        .cq-kpi-sub { font-size:.74rem; color:var(--cbm-text-muted); margin-top:.28rem; }
        .cq-toolbar { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.65rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:.85rem; padding:.8rem 1rem; margin-bottom:1.1rem; }
        .cq-group { display:flex; flex-wrap:wrap; align-items:center; gap:.45rem; }
        .cq-badge { display:inline-flex; align-items:center; padding:.16rem .55rem; border-radius:999px; font-size:.71rem; font-weight:800; white-space:nowrap; }
        .cq-badge-green { background:var(--cbm-status-success-bg, rgba(16,185,129,.16)); color:var(--cbm-status-success-text, #3A4EFB); }
        .cq-badge-yellow { background:var(--cbm-status-warning-bg, rgba(245,158,11,.16)); color:var(--cbm-status-warning-text, #33A4FA); }
        .cq-badge-red { background:var(--cbm-status-danger-bg, rgba(239,68,68,.16)); color:var(--cbm-status-danger-text, #252943); }
        .cq-bar-track { width:84px; height:6px; border-radius:999px; background:var(--cbm-card-border); overflow:hidden; display:inline-block; vertical-align:middle; margin-right:.4rem; }
        .cq-bar-fill { display:block; height:100%; border-radius:999px; }
        .cq-reason-row { display:grid; grid-template-columns:minmax(130px, 200px) minmax(0, 1fr) 92px; gap:.65rem; align-items:center; padding:.5rem 0; border-bottom:1px solid var(--cbm-divider, rgba(148,163,184,.14)); font-size:.82rem; }
        .cq-reason-row:last-child { border-bottom:0; }
        @media (max-width: 640px) {
            .cq-reason-row { grid-template-columns:1fr auto; }
            .cq-reason-bar { grid-column:1 / -1; order:3; }
        }
    </style>

    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">Analytics &amp; Reporting</div>
            <h1 class="mod-title">Compliance &amp; Quality Analytics</h1>
            <p class="mod-subtitle">Kepatuhan laporan harian STA, presensi, Briefing &amp; 5R, kualitas kabin, fumigasi, dan aging backlog.</p>
        </div>
        <div class="mod-actions" style="display:flex; gap:.45rem; flex-wrap:wrap;">
            @if(Route::has('dashboard.export.pptx'))
                <a href="{{ route('dashboard.export.pptx', ['period' => $preset === 'today' ? 'daily' : ($preset === '7d' ? 'weekly' : 'monthly'), 'date' => $endDate, 'year' => \Carbon\Carbon::parse($endDate)->year, 'month' => \Carbon\Carbon::parse($endDate)->month, 'style' => 'executive']) }}" class="mod-btn-outline" style="text-decoration:none;">
                    Export PPTX
                </a>
            @endif
            <button type="button" wire:click="refreshData" wire:loading.attr="disabled" wire:target="refreshData" class="mod-btn-primary">
                <span wire:loading.remove wire:target="refreshData">Refresh Data</span>
                <span wire:loading wire:target="refreshData">Refreshing...</span>
            </button>
            <button type="button" wire:click="resetFilters" class="mod-btn-outline">Reset</button>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="cq-toolbar">
        <div class="cq-group">
            @foreach(['today' => 'Today', '7d' => '7 Days', '30d' => '30 Days', 'this_month' => 'This Month'] as $pKey => $pLabel)
                <button
                    type="button"
                    wire:click="setPreset('{{ $pKey }}')"
                    class="ch-tab {{ $preset === $pKey ? 'on' : '' }}"
                >
                    {{ $pLabel }}
                </button>
            @endforeach
        </div>
        <div class="cq-group">
            <input type="date" wire:model.live="startDate" class="mod-input" aria-label="Start Date" style="font-size:.8rem; padding:.38rem .6rem;">
            <span style="color:var(--cbm-text-muted); font-size:.8rem;">s/d</span>
            <input type="date" wire:model.live="endDate" class="mod-input" aria-label="End Date" style="font-size:.8rem; padding:.38rem .6rem;">

            @if($canSelectKorhub)
                <select wire:model.live="korhub" class="mod-input" aria-label="Filter Korhub" style="font-size:.8rem; padding:.38rem .6rem;">
                    <option value="">All Korhub</option>
                    @foreach($korhubOptions as $kh)
                        <option value="{{ $kh }}">{{ $kh }}</option>
                    @endforeach
                </select>
            @endif

            <select wire:model.live="station" class="mod-input" aria-label="Filter Station" style="font-size:.8rem; padding:.38rem .6rem;">
                <option value="">All Stations</option>
                @foreach($stationOptions as $sta)
                    <option value="{{ $sta }}">{{ $sta }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="ch-tabs" role="tablist" style="margin-bottom:1.1rem;">
        <button type="button" role="tab" aria-selected="{{ $activeTab === 'compliance' ? 'true' : 'false' }}" wire:click="setTab('compliance')" class="ch-tab {{ $activeTab === 'compliance' ? 'on' : '' }}">
            STA Compliance
        </button>
        <button type="button" role="tab" aria-selected="{{ $activeTab === 'quality' ? 'true' : 'false' }}" wire:click="setTab('quality')" class="ch-tab {{ $activeTab === 'quality' ? 'on' : '' }}">
            Quality &amp; Fumigation
        </button>
        <button type="button" role="tab" aria-selected="{{ $activeTab === 'aging' ? 'true' : 'false' }}" wire:click="setTab('aging')" class="ch-tab {{ $activeTab === 'aging' ? 'on' : '' }}">
            Backlog Aging &amp; Bottlenecks
        </button>
    </div>

    {{-- TAB 1: STA COMPLIANCE --}}
    @if($activeTab === 'compliance')
        @php $cs = $analytics['sta_compliance']['summary']; @endphp
        <div class="cq-kpi-grid">
            <div class="cq-kpi">
                <div class="cq-kpi-label">Active Stations</div>
                <div class="cq-kpi-val">{{ number_format($cs['total_stations']) }}</div>
                <div class="cq-kpi-sub">{{ $analytics['range']['days'] }} hari &middot; {{ $analytics['range']['from'] }} s/d {{ $analytics['range']['to'] }}</div>
            </div>
            <div class="cq-kpi">
                <div class="cq-kpi-label">Avg Daily Report</div>
                <div class="cq-kpi-val" style="color:{{ $cs['avg_report_pct'] >= 85 ? 'var(--cbm-status-success-text)' : ($cs['avg_report_pct'] >= 60 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-status-danger-text)') }};">{{ number_format($cs['avg_report_pct'], 1) }}%</div>
                <div class="cq-kpi-sub">Hari ada laporan WO, DMI, NSRDI, CML, AIEC</div>
            </div>
            <div class="cq-kpi">
                <div class="cq-kpi-label">Avg Daily Attendance</div>
                <div class="cq-kpi-val" style="color:{{ $cs['avg_att_pct'] >= 85 ? 'var(--cbm-status-success-text)' : ($cs['avg_att_pct'] >= 60 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-status-danger-text)') }};">{{ number_format($cs['avg_att_pct'], 1) }}%</div>
                <div class="cq-kpi-sub">Staf kerja tercatat vs roster</div>
            </div>
            <div class="cq-kpi">
                <div class="cq-kpi-label">Avg 5R Complete</div>
                <div class="cq-kpi-val" style="color:{{ $cs['avg_comp_pct'] >= 85 ? 'var(--cbm-status-success-text)' : ($cs['avg_comp_pct'] >= 60 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-status-danger-text)') }};">{{ number_format($cs['avg_comp_pct'], 1) }}%</div>
                <div class="cq-kpi-sub">{{ $cs['attention_count'] }} station perlu perhatian di bawah 60%</div>
            </div>
        </div>

        <div class="mod-card mod-card-accent-blue" style="overflow:hidden;">
            <div style="padding:.95rem 1.2rem; border-bottom:1px solid var(--cbm-card-border); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.5rem;">
                <strong>Unified STA Compliance Matrix</strong>
                <span class="mod-subtitle" style="margin:0; font-size:.76rem;">Diurutkan dari kepatuhan terendah agar station bermasalah langsung terlihat.</span>
            </div>
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>Station</th>
                            <th>Korhub</th>
                            <th style="text-align:right;">Daily Report</th>
                            <th style="text-align:right;">Attendance</th>
                            <th style="text-align:right;">Briefing &amp; 5R</th>
                            <th>Overall Score</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($analytics['sta_compliance']['rows'] as $row)
                            @php
                                $barCol = $row['tone'] === 'green' ? 'var(--cbm-status-success)' : ($row['tone'] === 'yellow' ? 'var(--cbm-status-warning)' : 'var(--cbm-status-danger)');
                            @endphp
                            <tr wire:key="cq-sta-{{ $row['station'] }}">
                                <td><strong>{{ $row['station'] }}</strong></td>
                                <td style="color:var(--cbm-text-muted); font-size:.78rem;">{{ $row['korhub'] }}</td>
                                <td style="text-align:right;">
                                    <strong>{{ number_format($row['report_pct'], 1) }}%</strong>
                                    <div style="font-size:.7rem; color:var(--cbm-text-muted);">{{ $row['report_days'] }}/{{ $row['days_total'] }} hari</div>
                                </td>
                                <td style="text-align:right;">
                                    @if($row['att_pct'] !== null)
                                        <strong>{{ number_format($row['att_pct'], 1) }}%</strong>
                                        <div style="font-size:.7rem; color:var(--cbm-text-muted);">{{ $row['att_recorded'] }}/{{ $row['att_scheduled'] }}</div>
                                    @else
                                        <span style="color:var(--cbm-text-muted);">-</span>
                                    @endif
                                </td>
                                <td style="text-align:right;">
                                    @if($row['comp_pct'] !== null)
                                        <strong>{{ number_format($row['comp_pct'], 1) }}%</strong>
                                        <div style="font-size:.7rem; color:var(--cbm-text-muted);">{{ $row['comp_complete'] }}/{{ $row['comp_submitted'] }}</div>
                                    @else
                                        <span style="color:var(--cbm-text-muted);">-</span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    <span class="cq-bar-track"><span class="cq-bar-fill" style="width:{{ min(100, max(0, $row['overall_pct'])) }}%; background:{{ $barCol }};"></span></span>
                                    <strong>{{ number_format($row['overall_pct'], 1) }}%</strong>
                                </td>
                                <td>
                                    <span class="cq-badge cq-badge-{{ $row['tone'] }}">
                                        {{ $row['tone'] === 'green' ? 'On Track' : ($row['tone'] === 'yellow' ? 'Watch' : 'Attention') }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" style="text-align:center; padding:2rem; color:var(--cbm-text-muted);">Tidak ada data station pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 2: QUALITY & FUMIGATION --}}
    @if($activeTab === 'quality')
        @php
            $qf = $analytics['quality_fumigation'];
            $acscTot = $qf['acsc_totals'];
            $fumSum = $qf['fumigation']['summary'];
        @endphp
        <div class="cq-kpi-grid">
            <div class="cq-kpi">
                <div class="cq-kpi-label">AC Surveillance Avg</div>
                <div class="cq-kpi-val" style="color:{{ $acscTot['avg_score'] === null ? 'var(--cbm-text-muted)' : ($acscTot['avg_score'] >= 90 ? 'var(--cbm-status-success-text)' : ($acscTot['avg_score'] >= 80 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-status-danger-text)')) }};">
                    {{ $acscTot['avg_score'] !== null ? number_format($acscTot['avg_score'], 1) : '-' }}
                </div>
                <div class="cq-kpi-sub">{{ $acscTot['inspections'] }} inspeksi · {{ $acscTot['open_defects'] }} open defects</div>
            </div>
            <div class="cq-kpi">
                <div class="cq-kpi-label">Self Audit Closure</div>
                <div class="cq-kpi-val">{{ number_format($qf['self_audit']['closure_pct'], 1) }}%</div>
                <div class="cq-kpi-sub">{{ $qf['self_audit']['closed'] }}/{{ $qf['self_audit']['total'] }} closed · {{ $qf['self_audit']['open'] }} open</div>
            </div>
            <div class="cq-kpi">
                <div class="cq-kpi-label">ICT Findings Closure</div>
                <div class="cq-kpi-val">{{ number_format($qf['ict_findings']['closure_pct'], 1) }}%</div>
                <div class="cq-kpi-sub">{{ $qf['ict_findings']['closed'] }}/{{ $qf['ict_findings']['total'] }} closed · {{ $qf['ict_findings']['open'] }} open</div>
            </div>
            <div class="cq-kpi">
                <div class="cq-kpi-label">Fumigation Compliance</div>
                <div class="cq-kpi-val" style="color:{{ $fumSum['compliance_pct'] >= 90 ? 'var(--cbm-status-success-text)' : ($fumSum['compliance_pct'] >= 70 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-status-danger-text)') }};">{{ number_format($fumSum['compliance_pct'], 1) }}%</div>
                <div class="cq-kpi-sub">{{ $fumSum['overdue'] }} overdue · {{ $fumSum['due_soon'] }} due soon</div>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 420px), 1fr)); gap:1rem;">
            <div class="mod-card mod-card-accent-blue" style="overflow:hidden;">
                <div style="padding:.95rem 1.2rem; border-bottom:1px solid var(--cbm-card-border);"><strong>AC Surveillance by AOC</strong></div>
                <div class="mod-table-wrap">
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>AOC</th>
                                <th style="text-align:right;">Inspections</th>
                                <th style="text-align:right;">Avg Score</th>
                                <th style="text-align:right;">Open Defects</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($qf['acsc_by_aoc'] as $row)
                                <tr wire:key="cq-acsc-{{ $row['aoc'] }}">
                                    <td><strong>{{ $row['aoc'] }}</strong></td>
                                    <td style="text-align:right;">{{ number_format($row['inspections']) }}</td>
                                    <td style="text-align:right;">
                                        @if($row['avg_score'] !== null)
                                            <span class="cq-badge {{ $row['avg_score'] >= 90 ? 'cq-badge-green' : ($row['avg_score'] >= 80 ? 'cq-badge-yellow' : 'cq-badge-red') }}">
                                                {{ number_format($row['avg_score'], 1) }}
                                            </span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td style="text-align:right; color:{{ $row['open_defects'] > 0 ? 'var(--cbm-status-danger-text)' : 'var(--cbm-status-success-text)' }}; font-weight:700;">{{ number_format($row['open_defects']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" style="text-align:center; padding:1.75rem; color:var(--cbm-text-muted);">Belum ada inspeksi AC Surveillance pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mod-card mod-card-accent-yellow" style="overflow:hidden;">
                <div style="padding:.95rem 1.2rem; border-bottom:1px solid var(--cbm-card-border);"><strong>Fumigation Interval by Airline</strong></div>
                <div class="mod-table-wrap">
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>Airline</th>
                                <th style="text-align:right;">Interval</th>
                                <th style="text-align:right;">Compliant</th>
                                <th style="text-align:right;">Due Soon</th>
                                <th style="text-align:right;">Overdue</th>
                                <th style="text-align:right;">Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($qf['fumigation']['aoc_breakdown'] as $row)
                                <tr wire:key="cq-fum-{{ $row['code'] }}">
                                    <td><strong>{{ $row['code'] }}</strong> <span style="font-size:.72rem; color:var(--cbm-text-muted);">{{ $row['name'] }}</span></td>
                                    <td style="text-align:right;">{{ $row['interval_months'] }} bln</td>
                                    <td style="text-align:right; color:var(--cbm-status-success-text); font-weight:700;">{{ $row['compliant'] }}</td>
                                    <td style="text-align:right; color:var(--cbm-status-warning-text); font-weight:700;">{{ $row['due_soon'] }}</td>
                                    <td style="text-align:right; color:{{ $row['overdue'] > 0 ? 'var(--cbm-status-danger-text)' : 'var(--cbm-text-muted)' }}; font-weight:700;">{{ $row['overdue'] }}</td>
                                    <td style="text-align:right;"><strong>{{ number_format($row['compliant_pct'] ?? 0, 1) }}%</strong></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" style="text-align:center; padding:1.75rem; color:var(--cbm-text-muted);">Belum ada data armada fumigasi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 3: BACKLOG AGING & BOTTLENECKS --}}
    @if($activeTab === 'aging')
        @php
            $ag = $analytics['backlog_aging'];
            $agTot = $ag['totals'];
        @endphp
        <div class="cq-kpi-grid">
            <div class="cq-kpi">
                <div class="cq-kpi-label">Total Open Backlog</div>
                <div class="cq-kpi-val">{{ number_format($agTot['total']) }}</div>
                <div class="cq-kpi-sub">WO, NSRDI, DMI, Specialist, Self Audit</div>
            </div>
            <div class="cq-kpi">
                <div class="cq-kpi-label">0 - 7 Hari</div>
                <div class="cq-kpi-val" style="color:var(--cbm-status-success-text);">{{ number_format($agTot['b0_3'] + $agTot['b4_7']) }}</div>
                <div class="cq-kpi-sub">Backlog operasional baru</div>
            </div>
            <div class="cq-kpi">
                <div class="cq-kpi-label">8 - 30 Hari</div>
                <div class="cq-kpi-val" style="color:var(--cbm-status-warning-text);">{{ number_format($agTot['b8_14'] + $agTot['b15_30']) }}</div>
                <div class="cq-kpi-sub">Perlu eskalasi tindak lanjut</div>
            </div>
            <div class="cq-kpi">
                <div class="cq-kpi-label">&gt; 30 Hari</div>
                <div class="cq-kpi-val" style="color:{{ $agTot['b30_plus'] > 0 ? 'var(--cbm-status-danger-text)' : 'var(--cbm-status-success-text)' }};">{{ number_format($agTot['b30_plus']) }}</div>
                <div class="cq-kpi-sub">Backlog kronis</div>
            </div>
        </div>

        <div class="mod-card mod-card-accent-red" style="overflow:hidden; margin-bottom:1rem;">
            <div style="padding:.95rem 1.2rem; border-bottom:1px solid var(--cbm-card-border);"><strong>Cross-Module Open Aging Matrix</strong></div>
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>Module</th>
                            <th style="text-align:right;">0-3d</th>
                            <th style="text-align:right;">4-7d</th>
                            <th style="text-align:right;">8-14d</th>
                            <th style="text-align:right;">15-30d</th>
                            <th style="text-align:right;">&gt;30d</th>
                            <th style="text-align:right;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ag['rows'] as $row)
                            <tr wire:key="cq-age-{{ $row['source'] }}">
                                <td><strong>{{ $row['source'] }}</strong></td>
                                <td style="text-align:right;">{{ number_format($row['b0_3']) }}</td>
                                <td style="text-align:right;">{{ number_format($row['b4_7']) }}</td>
                                <td style="text-align:right; color:{{ $row['b8_14'] > 0 ? 'var(--cbm-status-warning-text)' : 'inherit' }};">{{ number_format($row['b8_14']) }}</td>
                                <td style="text-align:right; color:{{ $row['b15_30'] > 0 ? 'var(--cbm-status-warning-text)' : 'inherit' }};">{{ number_format($row['b15_30']) }}</td>
                                <td style="text-align:right; color:{{ $row['b30_plus'] > 0 ? 'var(--cbm-status-danger-text)' : 'inherit' }}; font-weight:700;">{{ number_format($row['b30_plus']) }}</td>
                                <td style="text-align:right;"><strong>{{ number_format($row['total']) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="font-weight:800; border-top:2px solid var(--cbm-card-border);">
                            <td>TOTAL</td>
                            <td style="text-align:right;">{{ number_format($agTot['b0_3']) }}</td>
                            <td style="text-align:right;">{{ number_format($agTot['b4_7']) }}</td>
                            <td style="text-align:right;">{{ number_format($agTot['b8_14']) }}</td>
                            <td style="text-align:right;">{{ number_format($agTot['b15_30']) }}</td>
                            <td style="text-align:right; color:{{ $agTot['b30_plus'] > 0 ? 'var(--cbm-status-danger-text)' : 'inherit' }};">{{ number_format($agTot['b30_plus']) }}</td>
                            <td style="text-align:right;">{{ number_format($agTot['total']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="mod-card mod-card-accent-yellow" style="padding:1rem 1.2rem;">
            <strong style="display:block; margin-bottom:.75rem;">Top 10 Holding Reasons</strong>
            @forelse($ag['reasons'] as $r)
                <div class="cq-reason-row" wire:key="cq-rsn-{{ $r['reason'] }}">
                    <div style="font-weight:700;">{{ $r['reason'] }}</div>
                    <div class="cq-reason-bar" style="height:8px; border-radius:999px; background:var(--cbm-card-border); overflow:hidden;">
                        <div style="height:100%; width:{{ min(100, max(2, $r['pct'])) }}%; background:var(--cbm-status-warning); border-radius:999px;"></div>
                    </div>
                    <div style="text-align:right; font-weight:700;">{{ number_format($r['count']) }} <span style="color:var(--cbm-text-muted); font-size:.72rem;">&middot; {{ number_format($r['pct'], 1) }}%</span></div>
                </div>
            @empty
                <div style="padding:1.25rem; text-align:center; color:var(--cbm-text-muted); font-size:.82rem;">Tidak ada task Open saat ini.</div>
            @endforelse
        </div>
    @endif
</div>
