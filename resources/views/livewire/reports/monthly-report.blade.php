<div class="cbm-page-container">
    <style>
        .mr-mobile-cards { display: none; }
        @media (max-width: 768px) {
            .mr-desktop-table { display: none; }
            .mr-mobile-cards { display: grid; gap: .65rem; padding: .75rem; }
            .mr-mcard {
                border: 1px solid var(--cbm-card-border, rgba(255,255,255,.08));
                border-radius: .65rem;
                padding: .75rem .85rem;
                background: var(--cbm-nav-hover, rgba(255,255,255,.02));
            }
            .mr-mcard-head {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: .5rem;
                margin-bottom: .45rem;
            }
            .mr-mcard-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: .35rem .75rem;
                font-size: .78rem;
            }
        }
    </style>

    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">Cabin Maintenance KPI &bull; {{ $report['quarter'] }}</div>
            <div class="mod-title">Performance Report &mdash; {{ $report['period_label'] ?? $report['month_label'] }}</div>
            <div class="mod-subtitle">
                Capaian KPI dan volume produksi Cabin Maintenance.
            </div>
        </div>
        <div class="mod-actions" style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
            <div style="display:inline-flex;gap:.25rem;padding:.2rem;border-radius:.5rem;border:1px solid var(--cbm-card-border,rgba(255,255,255,.08));">
                @foreach(['month' => 'Monthly', 'quarter' => 'Quarterly', 'year' => 'Yearly'] as $pKey => $pLbl)
                    <button
                        type="button"
                        wire:click="setPeriodMode('{{ $pKey }}')"
                        class="mod-btn-outline"
                        style="padding:.3rem .65rem;font-size:.76rem;border:none;{{ $periodMode === $pKey ? 'background:var(--cbm-lime, #D2FC59);color:var(--cbm-lime-text, #17161B);font-weight:800;' : '' }}"
                    >
                        {{ $pLbl }}
                    </button>
                @endforeach
            </div>

            @if($periodMode === 'month')
                <select wire:model.live="month" class="cbm-select-control" aria-label="Pilih Bulan">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}">{{ \Carbon\Carbon::create(2026, $m, 1)->format('F') }}</option>
                    @endfor
                </select>
            @elseif($periodMode === 'quarter')
                <select wire:model.live="quarter" class="cbm-select-control" aria-label="Pilih Kuartal">
                    @for($q = 1; $q <= 4; $q++)
                        <option value="{{ $q }}">Q{{ $q }}</option>
                    @endfor
                </select>
            @endif

            <select wire:model.live="year" class="cbm-select-control" aria-label="Pilih Tahun">
                @for($y = now()->year - 1; $y <= now()->year + 1; $y++)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endfor
            </select>

            <a href="{{ route('dashboard', ['t' => 'scorecard']) }}" wire:navigate class="mod-btn-outline" style="text-decoration:none;">
                Edit Target &amp; Input KPI
            </a>
            @if(Route::has('dashboard.export.pptx'))
                <a href="{{ route('dashboard.export.pptx', ['period' => $periodMode, 'year' => $year, 'month' => $month, 'quarter' => $quarter, 'style' => 'full']) }}" class="mod-btn-primary" style="text-decoration:none;">
                    Export PPTX Monthly Report
                </a>
            @endif
        </div>
    </div>

    {{-- Top Summary KPI Cards --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:.85rem;margin-bottom:1.15rem;">
        <div class="mod-card" style="padding:1rem 1.15rem;">
            <div style="font-size:.72rem;font-weight:800;text-transform:uppercase;color:var(--cbm-text-muted);">Total KPI Tracked</div>
            <div style="font-size:1.85rem;font-weight:900;margin-top:.2rem;">{{ $report['summary']['total_kpis'] }}</div>
            <div class="mod-subtitle">{{ count($report['scorecard']) }} Categories &bull; {{ $report['quarter'] }}</div>
        </div>
        <div class="mod-card" style="padding:1rem 1.15rem;">
            <div style="font-size:.72rem;font-weight:800;text-transform:uppercase;color:var(--cbm-status-success-text);">HITS</div>
            <div style="font-size:1.85rem;font-weight:900;color:var(--cbm-status-success-text);margin-top:.2rem;">{{ $report['summary']['hits'] }}</div>
            <div class="mod-subtitle">Target tercapai pada {{ $report['period_label'] ?? $report['month_label'] }}</div>
        </div>
        <div class="mod-card" style="padding:1rem 1.15rem;">
            <div style="font-size:.72rem;font-weight:800;text-transform:uppercase;color:var(--cbm-status-danger-text);">MISSES</div>
            <div style="font-size:1.85rem;font-weight:900;color:var(--cbm-status-danger-text);margin-top:.2rem;">{{ $report['summary']['misses'] }}</div>
            <div class="mod-subtitle">Belum mencapai target</div>
        </div>
        <div class="mod-card" style="padding:1rem 1.15rem;">
            <div style="font-size:.72rem;font-weight:800;text-transform:uppercase;color:var(--cbm-blue);">Overall Hit Rate</div>
            <div style="font-size:1.85rem;font-weight:900;margin-top:.2rem;">{{ $report['summary']['hit_rate'] }}%</div>
            <div class="mod-subtitle">Dari {{ $report['summary']['evaluated'] }} KPI terevaluasi</div>
        </div>
    </div>

    {{-- Production Output Summary: Desktop Table + Mobile Cards --}}
    @if(!empty($report['division_summary']))
        @php
            $div = $report['division_summary'];
            $divRows = [
                ['Work Order', $div['wo']['total'] ?? 0, $div['wo']['closed'] ?? 0, $div['wo']['open'] ?? 0, ($div['wo']['rate'] ?? 0).'%', 'Cabin Maintenance Orders'],
                ['NSRDI CBM', $div['nsrdi_cbm']['total'] ?? 0, $div['nsrdi_cbm']['closed'] ?? 0, $div['nsrdi_cbm']['open'] ?? 0, ($div['nsrdi_cbm']['rate'] ?? 0).'%', 'Cabin Findings & Rectification'],
                ['Deferred Maintenance DMI', $div['dmi']['total'] ?? 0, $div['dmi']['closed'] ?? 0, $div['dmi']['open'] ?? 0, ($div['dmi']['rate'] ?? 0).'%', 'Deferred Items Tracking'],
                ['Cabin Maintenance Log CML', $div['cml']['total'] ?? 0, '-', '-', 'LOGGED', number_format((float) ($div['cml']['hours'] ?? 0), 1).' Actual MHRS'],
                ['Beautification Inspection DBI', $div['dbi']['total'] ?? 0, '-', '-', 'LOGGED', number_format((float) ($div['dbi']['hours'] ?? 0), 1).' Actual MHRS'],
                ['Aircraft Cleaning AIEC', $div['aiec']['total'] ?? 0, $div['aiec']['closed'] ?? 0, max(0, (int) ($div['aiec']['total'] ?? 0) - (int) ($div['aiec']['closed'] ?? 0)), ($div['aiec']['rate'] ?? 0).'%', 'Transit: '.($div['aiec']['transit'] ?? 0).' · Gen: '.($div['aiec']['general'] ?? 0).' · DCIE: '.(($div['aiec']['dci'] ?? 0) + ($div['aiec']['dce'] ?? 0))],
                ['Aircraft Painting KORHUB 7', $div['painting']['total'] ?? 0, $div['painting']['closed'] ?? 0, $div['painting']['open'] ?? 0, ($div['painting']['rate'] ?? 0).'%', 'Schedule: '.($div['painting']['schedule'] ?? 0).' · Unschedule: '.($div['painting']['unschedule'] ?? 0)],
                ['Long Ground Time LGT', $div['lgt']['total'] ?? 0, $div['lgt']['closed'] ?? 0, $div['lgt']['open'] ?? 0, ($div['lgt']['rate'] ?? 0).'%', 'Turnaround LGT Improvement'],
            ];
        @endphp
        <div class="mod-card" style="margin-bottom:1.15rem;">
            <div class="mod-toolbar" style="justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                <div>
                    <strong style="font-size:.95rem;">Production Output Summary &mdash; {{ $report['period_label'] ?? $report['month_label'] }}</strong>
                    <span class="mod-subtitle" style="margin-left:.5rem;">Volume produksi dan tingkat penyelesaian seluruh divisi pada periode ini.</span>
                </div>
            </div>
            <div class="mod-table-wrap mr-desktop-table">
                <table class="mod-table" style="font-size:.82rem;">
                    <thead>
                        <tr>
                            <th>MODULE / OUTPUT</th>
                            <th style="text-align:right;">VOLUME</th>
                            <th style="text-align:right;">CLOSED</th>
                            <th style="text-align:right;">OPEN</th>
                            <th style="text-align:center;">CLOSURE RATE</th>
                            <th>NOTES</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($divRows as [$modLabel, $vol, $cls, $opn, $rt, $note])
                            <tr>
                                <td style="font-weight:700;">{{ $modLabel }}</td>
                                <td style="text-align:right;font-weight:700;">{{ number_format((int) $vol) }}</td>
                                <td style="text-align:right;">{{ is_numeric($cls) ? number_format((int) $cls) : $cls }}</td>
                                <td style="text-align:right;">{{ is_numeric($opn) ? number_format((int) $opn) : $opn }}</td>
                                <td style="text-align:center;">
                                    <span class="{{ str_ends_with((string) $rt, '%') ? ((float) rtrim((string) $rt, '%') >= 95 ? 'mod-badge-closed' : 'mod-badge-open') : '' }}" style="font-weight:700;">{{ $rt }}</span>
                                </td>
                                <td class="mod-subtitle">{{ $note }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mr-mobile-cards">
                @foreach($divRows as [$modLabel, $vol, $cls, $opn, $rt, $note])
                    <div class="mr-mcard">
                        <div class="mr-mcard-head">
                            <strong style="font-size:.84rem;">{{ $modLabel }}</strong>
                            <span class="{{ str_ends_with((string) $rt, '%') ? ((float) rtrim((string) $rt, '%') >= 95 ? 'mod-badge-closed' : 'mod-badge-open') : '' }}" style="font-weight:700;font-size:.74rem;">{{ $rt }}</span>
                        </div>
                        <div class="mr-mcard-grid">
                            <div>Volume: <strong>{{ number_format((int) $vol) }}</strong></div>
                            <div>Closed: <strong>{{ is_numeric($cls) ? number_format((int) $cls) : $cls }}</strong></div>
                            <div>Open: <strong>{{ is_numeric($opn) ? number_format((int) $opn) : $opn }}</strong></div>
                            <div class="mod-subtitle">{{ $note }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Section Filter Pills --}}
    <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:1rem;">
        <button type="button" wire:click="setSection('all')" class="mod-btn-outline" style="padding:.32rem .75rem;font-size:.76rem;{{ $activeSection === 'all' ? 'background:var(--cbm-lime, #D2FC59);color:var(--cbm-lime-text, #17161B);border-color:var(--cbm-lime, #D2FC59);font-weight:800;' : '' }}">
            All Categories &middot; {{ count($report['scorecard']) }}
        </button>
        @foreach($report['section_summaries'] as $secKey => $secSum)
            <button type="button" wire:click="setSection('{{ $secKey }}')" class="mod-btn-outline" style="padding:.32rem .75rem;font-size:.76rem;{{ $activeSection === $secKey ? 'background:var(--cbm-lime, #D2FC59);color:var(--cbm-lime-text, #17161B);border-color:var(--cbm-lime, #D2FC59);font-weight:800;' : '' }}">
                {{ $secSum['name'] }} &middot; {{ $secSum['hits'] }}/{{ $secSum['total'] }}
            </button>
        @endforeach
    </div>

    {{-- 8 PIC Sections Scorecard: Desktop Table + Mobile Cards --}}
    @php
        $currColLabel = match ($periodMode) {
            'quarter' => 'Q'.$quarter.' ACTUAL',
            'year' => 'YTD ACTUAL',
            default => strtoupper(\Carbon\Carbon::create($year, $month, 1)->format('M')).' ACTUAL',
        };
    @endphp
    @foreach($report['scorecard'] as $secKey => $section)
        @if($activeSection === 'all' || $activeSection === $secKey)
            <div class="mod-card" style="margin-bottom:1rem;">
                <div class="mod-toolbar" style="justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                    <div>
                        <strong style="font-size:.95rem;">{{ $section['name'] }}</strong>
                    </div>
                    <div style="font-size:.76rem;font-weight:700;">
                        <span style="color:var(--cbm-status-success-text);">HITS: {{ $report['section_summaries'][$secKey]['hits'] ?? 0 }}</span>
                        &nbsp;&bull;&nbsp;
                        <span style="color:var(--cbm-status-danger-text);">MISSES: {{ $report['section_summaries'][$secKey]['misses'] ?? 0 }}</span>
                    </div>
                </div>
                <div class="mod-table-wrap mr-desktop-table">
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>KEY PRIORITY / KPI</th>
                                <th style="text-align:right;">TARGET BLN</th>
                                <th style="text-align:right;">TARGET THN</th>
                                <th style="text-align:right;">Q1</th>
                                <th style="text-align:right;">Q2</th>
                                <th style="text-align:right;">Q3</th>
                                <th style="text-align:right;">Q4</th>
                                <th style="text-align:right;">{{ $currColLabel }}</th>
                                <th style="text-align:right;">ACHIEVEMENT</th>
                                <th style="text-align:center;">STATUS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($section['kpis'] as $kpiKey => $kpi)
                                @php
                                    $curr = match ($periodMode) {
                                        'quarter' => $kpi['quarters']['Q'.$quarter] ?? ['value' => null, 'achievement' => null, 'status' => null],
                                        'year' => $kpi['ytd'] ?? ['value' => null, 'achievement' => null, 'status' => null],
                                        default => $kpi['months'][$month] ?? ['value' => null, 'achievement' => null, 'status' => null],
                                    };
                                    $suffix = $kpi['unit'] === 'percent' ? '%' : '';
                                @endphp
                                <tr>
                                    <td><strong>{{ $kpi['name'] }}</strong></td>
                                    <td style="text-align:right;">{{ $kpi['target'] }}{{ $suffix }}</td>
                                    <td style="text-align:right;">{{ $kpi['annual_target'] }}{{ $suffix }}</td>
                                    @foreach(['Q1', 'Q2', 'Q3', 'Q4'] as $qKey)
                                        @php $qCell = $kpi['quarters'][$qKey] ?? null; @endphp
                                        <td style="text-align:right;">
                                            {{ $qCell && $qCell['value'] !== null ? $qCell['value'].$suffix : '-' }}
                                        </td>
                                    @endforeach
                                    <td style="text-align:right;font-weight:800;">
                                        {{ $curr['value'] !== null ? $curr['value'].$suffix : '-' }}
                                    </td>
                                    <td style="text-align:right;">
                                        {{ $curr['achievement'] !== null ? $curr['achievement'].'%' : '-' }}
                                    </td>
                                    <td style="text-align:center;">
                                        @if($curr['status'] === 'HITS')
                                            <span class="mod-badge-closed">HITS</span>
                                        @elseif($curr['status'] === 'MISSES')
                                            <span class="mod-badge-open">MISSES</span>
                                        @else
                                            <span class="mod-subtitle">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mr-mobile-cards">
                    @foreach($section['kpis'] as $kpiKey => $kpi)
                        @php
                            $curr = match ($periodMode) {
                                'quarter' => $kpi['quarters']['Q'.$quarter] ?? ['value' => null, 'achievement' => null, 'status' => null],
                                'year' => $kpi['ytd'] ?? ['value' => null, 'achievement' => null, 'status' => null],
                                default => $kpi['months'][$month] ?? ['value' => null, 'achievement' => null, 'status' => null],
                            };
                            $suffix = $kpi['unit'] === 'percent' ? '%' : '';
                        @endphp
                        <div class="mr-mcard">
                            <div class="mr-mcard-head">
                                <strong style="font-size:.82rem;">{{ $kpi['name'] }}</strong>
                                @if($curr['status'] === 'HITS')
                                    <span class="mod-badge-closed">HITS</span>
                                @elseif($curr['status'] === 'MISSES')
                                    <span class="mod-badge-open">MISSES</span>
                                @else
                                    <span class="mod-subtitle">-</span>
                                @endif
                            </div>
                            <div class="mr-mcard-grid">
                                <div>Target Bln: <strong>{{ $kpi['target'] }}{{ $suffix }}</strong></div>
                                <div>{{ $currColLabel }}: <strong>{{ $curr['value'] !== null ? $curr['value'].$suffix : '-' }}</strong></div>
                                <div>Achievement: <strong>{{ $curr['achievement'] !== null ? $curr['achievement'].'%' : '-' }}</strong></div>
                                <div>Target Thn: <strong>{{ $kpi['annual_target'] }}{{ $suffix }}</strong></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach

    {{-- Station Breakdown Table + Mobile Cards --}}
    @if(!empty($report['station_breakdown']))
        <div class="mod-card" style="margin-top:1rem;">
            <div class="mod-toolbar">
                <strong>Station Breakdown &mdash; WO &amp; NSRDI Closure &middot; {{ $report['period_label'] ?? $report['month_label'] }}</strong>
            </div>
            <div class="mod-table-wrap mr-desktop-table">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>STATION</th>
                            <th style="text-align:right;">WO CLOSED / TOTAL</th>
                            <th style="text-align:right;">WO RATE</th>
                            <th style="text-align:right;">NSRDI CLOSED / TOTAL</th>
                            <th style="text-align:right;">NSRDI RATE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['station_breakdown'] as $row)
                            <tr>
                                <td><strong>{{ $row['station'] }}</strong></td>
                                <td style="text-align:right;">{{ $row['wo_closed'] }} / {{ $row['wo_total'] }}</td>
                                <td style="text-align:right;font-weight:700;">{{ $row['wo_rate'] }}%</td>
                                <td style="text-align:right;">{{ $row['nsrdi_closed'] }} / {{ $row['nsrdi_total'] }}</td>
                                <td style="text-align:right;font-weight:700;">{{ $row['nsrdi_rate'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mr-mobile-cards">
                @foreach($report['station_breakdown'] as $row)
                    <div class="mr-mcard">
                        <div class="mr-mcard-head">
                            <strong>{{ $row['station'] }}</strong>
                            <span class="mod-subtitle">WO {{ $row['wo_rate'] }}% &middot; NSRDI {{ $row['nsrdi_rate'] }}%</span>
                        </div>
                        <div class="mr-mcard-grid">
                            <div>WO: <strong>{{ $row['wo_closed'] }} / {{ $row['wo_total'] }}</strong></div>
                            <div>NSRDI: <strong>{{ $row['nsrdi_closed'] }} / {{ $row['nsrdi_total'] }}</strong></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
