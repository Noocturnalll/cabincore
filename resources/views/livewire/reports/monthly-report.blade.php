<div class="cbm-page-container">
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">Cabin Maintenance KPI &bull; {{ $report['quarter'] }}</div>
            <div class="mod-title">Monthly Report &mdash; {{ $report['month_label'] }}</div>
            <div class="mod-subtitle">
                Rekapitulasi 8 bagian PIC (Pembina, Deputy, Inspection, On-Duty, Supporting, Station, Painting, Cleaning) mengacu pada standar Cabin Maintenance KPI.
            </div>
        </div>
        <div class="mod-actions" style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
            <select wire:model.live="month" class="cbm-select-control" aria-label="Pilih Bulan">
                @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}">{{ \Carbon\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                @endfor
            </select>
            <select wire:model.live="year" class="cbm-select-control" aria-label="Pilih Tahun">
                @for($y = now()->year - 1; $y <= now()->year + 1; $y++)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endfor
            </select>
            <a href="{{ route('reports.kpi-scorecard') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none;">
                Edit Target / Input KPI
            </a>
            @if(Route::has('dashboard.export.pptx'))
                <a href="{{ route('dashboard.export.pptx', ['year' => $year, 'month' => $month]) }}" class="mod-btn-primary" style="text-decoration:none;">
                    Export PPTX
                </a>
            @endif
        </div>
    </div>

    {{-- Top Summary KPI Cards --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:.85rem;margin-bottom:1.15rem;">
        <div class="mod-card" style="padding:1rem 1.15rem;">
            <div style="font-size:.72rem;font-weight:800;text-transform:uppercase;color:var(--cbm-text-muted);">Total KPI Tracked</div>
            <div style="font-size:1.85rem;font-weight:900;margin-top:.2rem;">{{ $report['summary']['total_kpis'] }}</div>
            <div class="mod-subtitle">8 Bagian PIC &bull; {{ $report['quarter'] }}</div>
        </div>
        <div class="mod-card" style="padding:1rem 1.15rem;border-left:4px solid #10b981;">
            <div style="font-size:.72rem;font-weight:800;text-transform:uppercase;color:#10b981;">HITS</div>
            <div style="font-size:1.85rem;font-weight:900;color:#10b981;margin-top:.2rem;">{{ $report['summary']['hits'] }}</div>
            <div class="mod-subtitle">Target tercapai di {{ $report['month_label'] }}</div>
        </div>
        <div class="mod-card" style="padding:1rem 1.15rem;border-left:4px solid #ef4444;">
            <div style="font-size:.72rem;font-weight:800;text-transform:uppercase;color:#ef4444;">MISSES</div>
            <div style="font-size:1.85rem;font-weight:900;color:#ef4444;margin-top:.2rem;">{{ $report['summary']['misses'] }}</div>
            <div class="mod-subtitle">Perlu tindak lanjut</div>
        </div>
        <div class="mod-card" style="padding:1rem 1.15rem;border-left:4px solid #355BF5;">
            <div style="font-size:.72rem;font-weight:800;text-transform:uppercase;color:#355BF5;">Overall Hit Rate</div>
            <div style="font-size:1.85rem;font-weight:900;margin-top:.2rem;">{{ $report['summary']['hit_rate'] }}%</div>
            <div class="mod-subtitle">Dari {{ $report['summary']['evaluated'] }} KPI terevaluasi</div>
        </div>
    </div>

    {{-- Section Filter Pills --}}
    <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:1rem;">
        <button type="button" wire:click="setSection('all')" class="mod-btn-outline" style="padding:.32rem .75rem;font-size:.76rem;{{ $activeSection === 'all' ? 'background:var(--cbm-blue,#355BF5);color:#fff;border-color:var(--cbm-blue,#355BF5);' : '' }}">
            Semua PIC ({{ count($report['scorecard']) }})
        </button>
        @foreach($report['section_summaries'] as $secKey => $secSum)
            <button type="button" wire:click="setSection('{{ $secKey }}')" class="mod-btn-outline" style="padding:.32rem .75rem;font-size:.76rem;{{ $activeSection === $secKey ? 'background:var(--cbm-blue,#355BF5);color:#fff;border-color:var(--cbm-blue,#355BF5);' : '' }}">
                {{ $secSum['name'] }}
                <span style="opacity:.85;margin-left:.25rem;">({{ $secSum['hits'] }}/{{ $secSum['total'] }})</span>
            </button>
        @endforeach
    </div>

    {{-- 8 PIC Sections Scorecard Tables --}}
    @foreach($report['scorecard'] as $secKey => $section)
        @if($activeSection === 'all' || $activeSection === $secKey)
            <div class="mod-card" style="margin-bottom:1rem;">
                <div class="mod-toolbar" style="justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                    <div>
                        <strong style="font-size:.95rem;">{{ $section['name'] }}</strong>
                        <span class="mod-subtitle" style="margin-left:.5rem;">
                            PIC: {{ $section['meta']['pic'] ?? '-' }} ({{ $section['meta']['emp_id'] ?? '-' }})
                        </span>
                    </div>
                    <div style="font-size:.76rem;font-weight:700;">
                        <span style="color:#10b981;">HITS: {{ $report['section_summaries'][$secKey]['hits'] ?? 0 }}</span>
                        &nbsp;&bull;&nbsp;
                        <span style="color:#ef4444;">MISSES: {{ $report['section_summaries'][$secKey]['misses'] ?? 0 }}</span>
                    </div>
                </div>
                <div class="mod-table-wrap">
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
                                <th style="text-align:right;">{{ strtoupper(\Carbon\Carbon::create($year, $month, 1)->format('M')) }} ACTUAL</th>
                                <th style="text-align:right;">ACHIEVEMENT</th>
                                <th style="text-align:center;">STATUS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($section['kpis'] as $kpiKey => $kpi)
                                @php
                                    $curr = $kpi['months'][$month] ?? ['value' => null, 'achievement' => null, 'status' => null];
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
            </div>
        @endif
    @endforeach

    {{-- Station Breakdown Table --}}
    @if(!empty($report['station_breakdown']))
        <div class="mod-card" style="margin-top:1rem;">
            <div class="mod-toolbar">
                <strong>Breakdown Station &mdash; WO &amp; NSRDI Closure ({{ $report['month_label'] }})</strong>
            </div>
            <div class="mod-table-wrap">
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
        </div>
    @endif
</div>
