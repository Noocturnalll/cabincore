<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>CBM {{ $data['period']['title_prefix'] }} Executive Report &mdash; {{ $data['period']['label'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #17161B; margin: 20px; font-size: 11px; line-height: 1.45; background: #fff; }
        h1, h2, h3, .section-bar, .kpi-val { font-family: 'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif; }
        .no-print { margin-bottom: 14px; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; padding: 10px 14px; background: #F6F7FB; border: 1px solid #D8DDEC; border-radius: 8px; }
        .btn { padding: 7px 13px; border-radius: 6px; text-decoration: none; font-weight: 700; font-size: 11px; border: 1px solid transparent; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; }
        .btn-dark { background: #17161B; color: #fff; }
        .btn-blue { background: #3F5FE0; color: #fff; }
        .btn-light { background: #fff; color: #17161B; border-color: #D8DDEC; }
        .btn-active { background: #D2FC59; color: #17161B; border-color: #17161B; }
        .hdr { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 3px solid #3F5FE0; padding-bottom: 12px; margin-bottom: 14px; }
        .eyebrow { font-size: 10px; font-weight: 800; color: #3F5FE0; text-transform: uppercase; letter-spacing: .5px; font-family: 'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif; }
        .doc-no { font-family: monospace; font-weight: 700; font-size: 10.5px; background: #F6F7FB; border: 1px solid #D8DDEC; padding: 2px 7px; border-radius: 4px; display: inline-block; margin-bottom: 4px; }
        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 14px; page-break-inside: avoid; }
        .kpi-box { border: 1px solid #E5E8F4; border-top: 3px solid #3F5FE0; border-radius: 8px; padding: 10px 12px; background: #F6F7FB; }
        .kpi-box.green { border-top-color: #16A34A; }
        .kpi-box.orange { border-top-color: #D97706; }
        .kpi-box.red { border-top-color: #DC2626; }
        .kpi-lbl { font-size: 9.5px; text-transform: uppercase; color: #5E6484; font-weight: 700; letter-spacing: .3px; }
        .kpi-val { font-size: 22px; font-weight: 800; margin: 3px 0 2px; color: #17161B; }
        .kpi-sub { font-size: 9.5px; font-weight: 600; color: #5E6484; }
        .narrative-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px; page-break-inside: avoid; }
        .card { border: 1px solid #E5E8F4; border-radius: 8px; padding: 12px 14px; background: #fff; }
        .card-wins { border-left: 4px solid #16A34A; }
        .card-risks { border-left: 4px solid #DC2626; }
        .card h3 { margin: 0 0 6px; font-size: 12px; color: #17161B; }
        .card ul { margin: 6px 0 0 16px; padding: 0; }
        .card li { margin-bottom: 3px; }
        .section-bar { background: #17161B; color: #fff; border-left: 4px solid #D2FC59; padding: 6px 10px; font-size: 11px; font-weight: 700; text-transform: uppercase; margin: 14px 0 8px; border-radius: 4px; page-break-after: avoid; }
        .chart-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px; page-break-inside: avoid; }
        .chart-card { border: 1px solid #E5E8F4; border-radius: 8px; padding: 8px; background: #fff; text-align: center; }
        .chart-card img { width: 100%; height: auto; display: block; border-radius: 4px; }
        .chart-note { text-align: left; font-size: 10px; color: #5E6484; margin-top: 6px; padding: 6px 8px; background: #F6F7FB; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; page-break-inside: auto; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #D8DDEC; padding: 5px 8px; text-align: left; font-size: 10.5px; }
        th { background: #17161B; color: #fff; font-size: 9.5px; text-transform: uppercase; }
        tr:nth-child(even) td { background: #F6F7FB; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-weight: 700; font-size: 9px; }
        .b-hit { background: #DCFCE7; color: #166534; }
        .b-warn { background: #FEF3C7; color: #92400E; }
        .b-miss { background: #FEE2E2; color: #991B1B; }
        .b-idle { background: #E5E8F4; color: #5E6484; }
        .sig-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 22px; padding-top: 12px; border-top: 1px dashed #D8DDEC; page-break-inside: avoid; }
        .sig-box { text-align: center; font-size: 10px; }
        .sig-role { font-weight: 700; text-transform: uppercase; color: #17161B; margin-bottom: 42px; }
        .sig-line { font-weight: 700; border-bottom: 1px solid #17161B; display: inline-block; min-width: 150px; padding-bottom: 2px; }
        .sig-sub { color: #5E6484; font-size: 9px; margin-top: 2px; }
        .closing-banner { background: #17161B; color: #fff; border-left: 5px solid #D2FC59; padding: 10px 14px; border-radius: 6px; margin-bottom: 12px; page-break-inside: avoid; }
        @media print {
            .no-print { display: none !important; }
            @page { size: A4 landscape; margin: 10mm; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    @php
        $period = $data['period'];
        $h = $data['headline'];
        $activeMode = $period['mode'];
        $docNo = sprintf('LG-CBM-EXEC-%s-%s', strtoupper($period['title_prefix']), str_replace('-', '', $period['to']));
        $qParams = [
            'date' => $period['to'],
            'year' => $period['year'],
            'month' => $period['month'],
            'quarter' => $period['quarter'],
            'ai' => $useAi ? 1 : 0,
        ];
    @endphp

    <div class="no-print">
        <button type="button" onclick="window.print()" class="btn btn-dark">Cetak / Simpan PDF</button>
        <a href="{{ route('dashboard.export.pptx', array_merge($qParams, ['period' => $activeMode, 'style' => 'executive'])) }}" class="btn btn-blue">Download PPTX Executive</a>
        <span style="margin-left:auto; font-size:10.5px; font-weight:700; color:#5E6484;">Periode:</span>
        @foreach(['daily' => 'Daily', 'weekly' => 'Weekly', 'biweekly' => 'Biweekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'] as $pKey => $pLbl)
            <a href="{{ route('dashboard.export.pdf', array_merge($qParams, ['period' => $pKey])) }}" class="btn {{ $activeMode === $pKey ? 'btn-active' : 'btn-light' }}">{{ $pLbl }}</a>
        @endforeach
    </div>

    <div class="hdr">
        <div>
            <div class="eyebrow">Batam Aero Technic &bull; Cluster Cabin Maintenance</div>
            <h1 style="margin:2px 0 0; font-size:19px;">CBM {{ $period['title_prefix'] }} Executive Report</h1>
            <div style="color:#475569; margin-top:3px;">
                Periode: <strong>{{ $period['label'] }}</strong> &bull; Pembanding: <strong>{{ $period['previous_label'] }}</strong> &bull; Scope: <strong>{{ $scopeLabel }}</strong>
            </div>
        </div>
        <div style="text-align:right; font-size:10px; color:#5E6484;">
            <div class="doc-no">{{ $docNo }}</div><br>
            Disusun: {{ $period['generated_at'] }}<br>
            Format: <strong>Laporan Ringkas Manajemen</strong>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-box">
            <div class="kpi-lbl">Total Output (WO/DMI/NSRDI)</div>
            <div class="kpi-val">{{ number_format($h['total_work']) }}</div>
            <div class="kpi-sub">{{ $h['delta_work_pct'] >= 0 ? '▲ +' : '▼ ' }}{{ $h['delta_work_pct'] }}% vs periode lalu</div>
        </div>
        <div class="kpi-box green">
            <div class="kpi-lbl">Closure Rate</div>
            <div class="kpi-val" style="color:#059669;">{{ $h['closure_rate'] }}%</div>
            <div class="kpi-sub">{{ $h['delta_rate_pts'] >= 0 ? '▲ +' : '▼ ' }}{{ $h['delta_rate_pts'] }} pts vs periode lalu ({{ $h['prev_closure_rate'] }}%)</div>
        </div>
        <div class="kpi-box orange">
            <div class="kpi-lbl">Open Backlog</div>
            <div class="kpi-val" style="color:#ea580c;">{{ number_format($h['total_open']) }}</div>
            <div class="kpi-sub">{{ number_format($h['total_closed']) }} item telah Closed</div>
        </div>
        <div class="kpi-box red">
            <div class="kpi-lbl">NSRDI Overdue</div>
            <div class="kpi-val" style="color:#dc2626;">{{ number_format($h['overdue_open']) }}</div>
            <div class="kpi-sub">{{ number_format($h['overdue_past_due']) }} past due &bull; {{ number_format($h['overdue_closed_period']) }} closed periode ini</div>
        </div>
    </div>

    <div class="narrative-grid">
        <div class="card card-wins">
            <h3>Ringkasan Eksekutif &amp; Capaian Utama</h3>
            <p style="margin:0 0 6px; color:#334155;">{{ $narrative['headline_summary'] }}</p>
            <ul style="color:#166534;">
                @foreach($narrative['wins'] as $win)
                    <li>{{ $win }}</li>
                @endforeach
            </ul>
        </div>
        <div class="card card-risks">
            <h3>Fokus Perhatian &amp; Risiko Operasional</h3>
            <ul style="color:#991b1b; margin-top:2px;">
                @foreach($narrative['risks'] as $risk)
                    <li>{{ $risk }}</li>
                @endforeach
            </ul>
            <p style="margin:8px 0 0; padding:6px 8px; background:#fef2f2; border-radius:4px; color:#7f1d1d; font-size:10px;">
                <strong>Arahan Prioritas:</strong> {{ $narrative['closing_note'] }}
            </p>
        </div>
    </div>

    <div class="section-bar">1. Visualisasi Tren Produksi &amp; Performa Lintas Divisi</div>
    <div class="chart-grid">
        <div class="chart-card">
            <img src="{{ $charts['trend'] }}" alt="Grafik Tren Produksi">
            <div class="chart-note">{{ $narrative['trend_insight'] }}</div>
        </div>
        <div class="chart-card">
            <img src="{{ $charts['divisions'] }}" alt="Grafik Performa Divisi">
            <div class="chart-note">{{ $narrative['division_insight'] }}</div>
        </div>
    </div>

    <div class="section-bar">2. Performa Station, Backlog Aging &amp; Hold Reasons</div>
    <div class="chart-grid">
        <div class="chart-card">
            <img src="{{ $charts['stations'] }}" alt="Grafik Top Stations">
            <div class="chart-note">{{ $narrative['station_insight'] }}</div>
        </div>
        <div class="chart-card">
            <img src="{{ $charts['aging'] }}" alt="Grafik Usia Backlog">
            <div class="chart-note">{{ $narrative['backlog_insight'] }}</div>
        </div>
    </div>
    <div class="chart-grid">
        <div class="chart-card">
            <img src="{{ $charts['reasons'] }}" alt="Grafik Top Hold Reasons">
        </div>
        <div class="chart-card">
            <img src="{{ $charts['aiec'] }}" alt="Grafik Komposisi AIEC Cleaning">
            <div class="chart-note">{{ $narrative['support_insight'] }}</div>
        </div>
    </div>

    <div class="section-bar">3. Ringkasan Performa Divisi</div>
    <table>
        <thead>
            <tr>
                <th>Divisi</th>
                <th style="text-align:right;">Total</th>
                <th style="text-align:right;">Closed</th>
                <th style="text-align:right;">Open</th>
                <th style="text-align:center;">Closure Rate</th>
                <th style="text-align:center;">Target</th>
                <th style="text-align:center;">vs Periode Lalu</th>
                <th style="text-align:center;">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['divisions'] as $div)
                @php
                    $badgeCls = match($div['status']) { 'HIT' => 'b-hit', 'WARN' => 'b-warn', 'MISS' => 'b-miss', default => 'b-idle' };
                @endphp
                <tr>
                    <td><strong>{{ $div['label'] }}</strong></td>
                    <td style="text-align:right;">{{ number_format($div['total']) }}</td>
                    <td style="text-align:right;">{{ number_format($div['closed']) }}</td>
                    <td style="text-align:right;">{{ number_format($div['open']) }}</td>
                    <td style="text-align:center;"><strong>{{ $div['total'] > 0 ? $div['rate'].'%' : '-' }}</strong></td>
                    <td style="text-align:center;">{{ $div['target'] }}%</td>
                    <td style="text-align:center;">{{ $div['delta_rate'] >= 0 ? '+' : '' }}{{ $div['delta_rate'] }} pts</td>
                    <td style="text-align:center;"><span class="badge {{ $badgeCls }}">{{ $div['status'] }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if(!empty($data['stations']))
        <div class="section-bar">4. Top 10 Station Output &amp; Closure Rate</div>
        <table>
            <thead>
                <tr>
                    <th>Station</th>
                    <th style="text-align:right;">WO</th>
                    <th style="text-align:right;">DMI</th>
                    <th style="text-align:right;">NSRDI</th>
                    <th style="text-align:right;">Total</th>
                    <th style="text-align:right;">Closed</th>
                    <th style="text-align:right;">Open</th>
                    <th style="text-align:center;">Rate</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['stations'] as $sta)
                    <tr>
                        <td><strong>{{ $sta['station'] }}</strong></td>
                        <td style="text-align:right;">{{ number_format($sta['wo']) }}</td>
                        <td style="text-align:right;">{{ number_format($sta['dmi']) }}</td>
                        <td style="text-align:right;">{{ number_format($sta['nsrdi']) }}</td>
                        <td style="text-align:right;"><strong>{{ number_format($sta['total']) }}</strong></td>
                        <td style="text-align:right;">{{ number_format($sta['closed']) }}</td>
                        <td style="text-align:right;">{{ number_format($sta['open']) }}</td>
                        <td style="text-align:center;"><strong>{{ $sta['rate'] }}%</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @php
        $cq = $data['compliance_quality'] ?? [];
        $cqStaSum = $cq['sta_compliance']['summary'] ?? [];
        $cqStaRows = array_slice($cq['sta_compliance']['rows'] ?? [], 0, 8);
        $cqQf = $cq['quality_fumigation'] ?? [];
        $cqAcsc = $cqQf['acsc_totals'] ?? [];
        $cqSa = $cqQf['self_audit'] ?? [];
        $cqFum = $cqQf['fumigation']['summary'] ?? [];
        $cqFumTotal = (int) ($cqFum['total'] ?? 0);
        $cqFumPct = $cqFumTotal > 0 ? round((((int) ($cqFum['compliant'] ?? 0)) / $cqFumTotal) * 100, 1) : 0.0;
    @endphp
    <div class="section-bar">5. Compliance &amp; Quality Analytics (STA, Attendance, ACSC, Self Audit &amp; Fumigasi)</div>
    <table style="margin-bottom:8px;">
        <thead>
            <tr>
                <th style="text-align:center;">Avg Daily Report</th>
                <th style="text-align:center;">Avg Attendance</th>
                <th style="text-align:center;">Briefing &amp; 5R 3/3</th>
                <th style="text-align:center;">ACSC Avg Score</th>
                <th style="text-align:center;">Self Audit Closure</th>
                <th style="text-align:center;">Fumigation Fleet</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="text-align:center;"><strong>{{ number_format((float) ($cqStaSum['avg_report_pct'] ?? 0), 1) }}%</strong></td>
                <td style="text-align:center;"><strong>{{ number_format((float) ($cqStaSum['avg_att_pct'] ?? 0), 1) }}%</strong></td>
                <td style="text-align:center;"><strong>{{ number_format((float) ($cqStaSum['avg_comp_pct'] ?? 0), 1) }}%</strong></td>
                <td style="text-align:center;"><strong>{{ isset($cqAcsc['avg_score']) && $cqAcsc['avg_score'] !== null ? number_format((float) $cqAcsc['avg_score'], 1) : '-' }}</strong></td>
                <td style="text-align:center;"><strong>{{ number_format((float) ($cqSa['closure_pct'] ?? 0), 1) }}%</strong> ({{ (int) ($cqSa['open'] ?? 0) }} open)</td>
                <td style="text-align:center;"><strong>{{ number_format($cqFumPct, 1) }}%</strong> ({{ (int) ($cqFum['overdue'] ?? 0) }} overdue)</td>
            </tr>
        </tbody>
    </table>
    @if(!empty($cqStaRows))
        <table>
            <thead>
                <tr>
                    <th>Station</th>
                    <th>Korhub</th>
                    <th style="text-align:right;">Daily Report</th>
                    <th style="text-align:right;">Attendance</th>
                    <th style="text-align:right;">Briefing &amp; 5R</th>
                    <th style="text-align:right;">Overall</th>
                    <th style="text-align:center;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($cqStaRows as $cr)
                    @php
                        $cCls = match($cr['tone'] ?? 'red') { 'green' => 'b-hit', 'yellow' => 'b-warn', default => 'b-miss' };
                    @endphp
                    <tr>
                        <td><strong>{{ $cr['station'] }}</strong></td>
                        <td>{{ $cr['korhub'] }}</td>
                        <td style="text-align:right;">{{ number_format((float) ($cr['report_pct'] ?? 0), 1) }}%</td>
                        <td style="text-align:right;">{{ isset($cr['att_pct']) && $cr['att_pct'] !== null ? number_format((float) $cr['att_pct'], 1).'%' : '-' }}</td>
                        <td style="text-align:right;">{{ isset($cr['comp_pct']) && $cr['comp_pct'] !== null ? number_format((float) $cr['comp_pct'], 1).'%' : '-' }}</td>
                        <td style="text-align:right;"><strong>{{ isset($cr['overall_pct']) ? number_format((float) $cr['overall_pct'], 1).'%' : '-' }}</strong></td>
                        <td style="text-align:center;"><span class="badge {{ $cCls }}">{{ strtoupper((string) ($cr['tone'] ?? 'alert') === 'green' ? 'GOOD' : (($cr['tone'] ?? '') === 'yellow' ? 'WATCH' : 'ALERT')) }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section-bar">6. Matriks Action Plan &amp; Prioritas Eksekusi</div>
    <table>
        <thead>
            <tr>
                <th style="width:76px; text-align:center;">Prioritas</th>
                <th style="width:150px;">Area / Divisi</th>
                <th style="width:200px;">Isu Aktual</th>
                <th style="width:165px;">Metrik</th>
                <th>Rekomendasi Tindak Lanjut</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['action_plan'] as $act)
                @php
                    $pCls = match($act['priority']) { 'HIGH' => 'b-miss', 'MEDIUM' => 'b-warn', default => 'b-hit' };
                @endphp
                <tr>
                    <td style="text-align:center;"><span class="badge {{ $pCls }}">{{ $act['priority'] }}</span></td>
                    <td><strong>{{ $act['area'] }}</strong></td>
                    <td>{{ $act['issue'] }}</td>
                    <td>{{ $act['metric'] }}</td>
                    <td>{{ $act['recommendation'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="closing-banner">
        <div style="font-size:9px; font-weight:800; letter-spacing:.5px; color:#D2FC59; margin-bottom:2px;">KESIMPULAN &amp; ARAHAN PERIODE BERIKUTNYA</div>
        <div style="font-size:11px;">{{ $narrative['closing_note'] }}</div>
    </div>

    <div class="sig-grid">
        <div class="sig-box">
            <div class="sig-role">Prepared By</div>
            <div class="sig-line">{{ auth()->user()?->name ?? 'Administrator' }}</div>
            <div class="sig-sub">Cluster Cabin Maintenance</div>
        </div>
        <div class="sig-box">
            <div class="sig-role">Reviewed By</div>
            <div class="sig-line">&nbsp;</div>
            <div class="sig-sub">Deputy / Manager CBM</div>
        </div>
        <div class="sig-box">
            <div class="sig-role">Approved By</div>
            <div class="sig-line">&nbsp;</div>
            <div class="sig-sub">Head of Cabin Maintenance</div>
        </div>
    </div>
</body>
</html>
