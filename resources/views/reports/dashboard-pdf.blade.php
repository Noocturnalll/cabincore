<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard &amp; Monthly KPI Report &mdash; {{ $report['month_label'] }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 24px; font-size: 12px; }
        .hdr { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #dc2626; padding-bottom: 12px; margin-bottom: 16px; }
        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 18px; }
        .kpi-box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 12px; }
        .kpi-lbl { font-size: 10px; text-transform: uppercase; color: #475569; font-weight: 700; }
        .kpi-val { font-size: 20px; font-weight: 800; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; font-size: 11px; }
        .hits { color: #047857; font-weight: 700; }
        .misses { color: #b91c1c; font-weight: 700; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:14px;display:flex;gap:8px;">
        <button type="button" onclick="window.print()" style="padding:8px 14px;background:#0f172a;color:#fff;border:none;border-radius:6px;cursor:pointer;font-weight:700;">Cetak / Simpan PDF</button>
        <a href="{{ route('dashboard.export.pptx', ['year' => $report['year'], 'month' => $report['month']]) }}" style="padding:8px 14px;background:#dc2626;color:#fff;text-decoration:none;border-radius:6px;font-weight:700;">Download PPTX</a>
    </div>

    <div class="hdr">
        <div>
            <h1 style="margin:0;font-size:18px;">Cabin Maintenance &mdash; Dashboard &amp; Monthly KPI Report</h1>
            <div style="color:#475569;margin-top:4px;">Periode: {{ $report['month_label'] }} ({{ $report['quarter'] }}) &bull; Scope: {{ $scopeLabel }}</div>
        </div>
        <div style="text-align:right;font-size:11px;color:#475569;">
            Batam Aero Technic<br>Dicetak: {{ now()->format('d M Y H:i') }}
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-box"><div class="kpi-lbl">Total KPI</div><div class="kpi-val">{{ $report['summary']['total_kpis'] }}</div></div>
        <div class="kpi-box"><div class="kpi-lbl">HITS</div><div class="kpi-val hits">{{ $report['summary']['hits'] }}</div></div>
        <div class="kpi-box"><div class="kpi-lbl">MISSES</div><div class="kpi-val misses">{{ $report['summary']['misses'] }}</div></div>
        <div class="kpi-box"><div class="kpi-lbl">Hit Rate</div><div class="kpi-val">{{ $report['summary']['hit_rate'] }}%</div></div>
    </div>

    @foreach($report['scorecard'] as $section)
        <h3 style="margin:12px 0 6px;">{{ $section['name'] }} &mdash; PIC: {{ $section['meta']['pic'] ?? '-' }}</h3>
        <table>
            <thead>
                <tr>
                    <th>KPI</th>
                    <th>Target Bln</th>
                    <th>Q1</th>
                    <th>Q2</th>
                    <th>Q3</th>
                    <th>Q4</th>
                    <th>Actual</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($section['kpis'] as $kpi)
                    @php
                        $c = $kpi['months'][$report['month']] ?? ['value' => null, 'status' => null];
                        $sfx = $kpi['unit'] === 'percent' ? '%' : '';
                    @endphp
                    <tr>
                        <td>{{ $kpi['name'] }}</td>
                        <td>{{ $kpi['target'] }}{{ $sfx }}</td>
                        <td>{{ $kpi['quarters']['Q1']['value'] !== null ? $kpi['quarters']['Q1']['value'].$sfx : '-' }}</td>
                        <td>{{ $kpi['quarters']['Q2']['value'] !== null ? $kpi['quarters']['Q2']['value'].$sfx : '-' }}</td>
                        <td>{{ $kpi['quarters']['Q3']['value'] !== null ? $kpi['quarters']['Q3']['value'].$sfx : '-' }}</td>
                        <td>{{ $kpi['quarters']['Q4']['value'] !== null ? $kpi['quarters']['Q4']['value'].$sfx : '-' }}</td>
                        <td><strong>{{ $c['value'] !== null ? $c['value'].$sfx : '-' }}</strong></td>
                        <td class="{{ $c['status'] === 'HITS' ? 'hits' : ($c['status'] === 'MISSES' ? 'misses' : '') }}">{{ $c['status'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach
</body>
</html>
