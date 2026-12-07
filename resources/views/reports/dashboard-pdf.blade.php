<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard &amp; Monthly KPI Report &mdash; {{ $report['month_label'] }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 24px; font-size: 11.5px; line-height: 1.4; }
        .hdr { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 3px solid #dc2626; padding-bottom: 12px; margin-bottom: 16px; }
        .doc-no { font-family: monospace; font-weight: 700; font-size: 11px; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 3px 6px; border-radius: 4px; display: inline-block; margin-bottom: 4px; }
        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 18px; }
        .kpi-box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 12px; background: #f8fafc; }
        .kpi-lbl { font-size: 10px; text-transform: uppercase; color: #475569; font-weight: 700; }
        .kpi-val { font-size: 20px; font-weight: 800; margin-top: 4px; }
        .section-bar { background: #f1f5f9; border-left: 4px solid #0f172a; padding: 5px 8px; font-size: 11.5px; font-weight: 700; text-transform: uppercase; margin: 14px 0 6px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 8px; text-align: left; }
        th { background: #0f172a; color: #fff; font-size: 10px; text-transform: uppercase; }
        tr:nth-child(even) td { background: #f8fafc; }
        .hits { color: #047857; font-weight: 700; }
        .misses { color: #b91c1c; font-weight: 700; }
        .sig-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 26px; padding-top: 12px; border-top: 1px dashed #cbd5e1; page-break-inside: avoid; }
        .sig-box { text-align: center; font-size: 10px; }
        .sig-role { font-weight: 700; text-transform: uppercase; color: #334155; margin-bottom: 44px; }
        .sig-line { font-weight: 700; border-bottom: 1px solid #334155; display: inline-block; min-width: 150px; padding-bottom: 2px; }
        .sig-sub { color: #64748b; font-size: 9px; margin-top: 2px; }
        @media print { .no-print { display: none !important; } @page { size: A4 landscape; margin: 10mm; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:14px;display:flex;gap:8px;align-items:center;">
        <button type="button" onclick="window.print()" style="padding:8px 14px;background:#0f172a;color:#fff;border:none;border-radius:6px;cursor:pointer;font-weight:700;">Cetak / Simpan PDF</button>
        <a href="{{ route('dashboard.export.pptx', ['year' => $report['year'], 'month' => $report['month'], 'period' => $report['period_mode'] ?? 'month', 'quarter' => $report['quarter_num'] ?? 1]) }}" style="padding:8px 14px;background:#dc2626;color:#fff;text-decoration:none;border-radius:6px;font-weight:700;">Download PPTX</a>
        <a href="{{ route('reports.template.download', ['type' => 'executive-action']) }}" style="padding:8px 14px;background:#2563eb;color:#fff;text-decoration:none;border-radius:6px;font-weight:700;">Download Template Action Taken Excel</a>
    </div>

    @php
        $docNo = sprintf('LG-CBM-KPI-%d%02d', (int) $report['year'], (int) $report['month']);
        $missesItems = [];
    @endphp

    <div class="hdr">
        <div>
            <div style="font-size:11px;font-weight:700;color:#dc2626;text-transform:uppercase;letter-spacing:.4px;">Batam Aero Technic &bull; Member of Lion Group</div>
            <h1 style="margin:2px 0 0;font-size:18px;">Cluster Cabin Maintenance &mdash; Monthly KPI &amp; Action Taken Report</h1>
            <div style="color:#475569;margin-top:4px;">Periode: <strong>{{ $report['period_label'] ?? $report['month_label'] }}</strong> &bull; Scope: <strong>{{ $scopeLabel }}</strong> &bull; Struktur: <strong>KORHUB 1&ndash;7 &mdash; Painting di KORHUB 7</strong></div>
        </div>
        <div style="text-align:right;font-size:10.5px;color:#475569;">
            <div class="doc-no">{{ $docNo }}</div><br>
            Dicetak: {{ now()->format('d M Y H:i') }} WIB<br>
            Oleh: {{ auth()->user()?->name ?? 'Administrator' }}
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-box"><div class="kpi-lbl">Total KPI</div><div class="kpi-val">{{ $report['summary']['total_kpis'] }}</div></div>
        <div class="kpi-box"><div class="kpi-lbl">HITS</div><div class="kpi-val hits">{{ $report['summary']['hits'] }}</div></div>
        <div class="kpi-box"><div class="kpi-lbl">MISSES</div><div class="kpi-val misses">{{ $report['summary']['misses'] }}</div></div>
        <div class="kpi-box"><div class="kpi-lbl">Hit Rate</div><div class="kpi-val">{{ $report['summary']['hit_rate'] }}%</div></div>
    </div>

    @foreach($report['scorecard'] as $section)
        <div class="section-bar">{{ $section['name'] }}</div>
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
                    <th>Action Taken / Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($section['kpis'] as $kpi)
                    @php
                        $c = $kpi['months'][$report['month']] ?? ['value' => null, 'status' => null];
                        $sfx = $kpi['unit'] === 'percent' ? '%' : '';
                        $isMiss = ($c['status'] ?? '') === 'MISSES';
                        $ownerKorhub = str_contains(strtolower((string) $section['name']), 'painting') ? 'KORHUB 7 (Painting)' : $section['name'];
                        $actionNote = $isMiss
                            ? 'Evaluasi backlog, percepatan closing & eskalasi part/manpower.'
                            : (($c['status'] ?? '') === 'HITS' ? 'Pertahankan performa & monitoring harian.' : 'Menunggu realisasi data.');
                        if ($isMiss) {
                            $missesItems[] = [
                                'owner' => $ownerKorhub,
                                'kpi' => $kpi['name'],
                                'target' => ($kpi['target'] ?? 0).$sfx,
                                'actual' => ($c['value'] !== null ? $c['value'].$sfx : '-'),
                                'action' => $actionNote,
                            ];
                        }
                    @endphp
                    <tr>
                        <td>{{ $kpi['name'] }}</td>
                        <td>{{ $kpi['target'] }}{{ $sfx }}</td>
                        <td>{{ $kpi['quarters']['Q1']['value'] !== null ? $kpi['quarters']['Q1']['value'].$sfx : '-' }}</td>
                        <td>{{ $kpi['quarters']['Q2']['value'] !== null ? $kpi['quarters']['Q2']['value'].$sfx : '-' }}</td>
                        <td>{{ $kpi['quarters']['Q3']['value'] !== null ? $kpi['quarters']['Q3']['value'].$sfx : '-' }}</td>
                        <td>{{ $kpi['quarters']['Q4']['value'] !== null ? $kpi['quarters']['Q4']['value'].$sfx : '-' }}</td>
                        <td><strong>{{ $c['value'] !== null ? $c['value'].$sfx : '-' }}</strong></td>
                        <td class="{{ $c['status'] === 'HITS' ? 'hits' : ($isMiss ? 'misses' : '') }}">{{ $c['status'] ?? '-' }}</td>
                        <td style="font-size:10.5px;">{{ $actionNote }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <div class="section-bar">Ringkasan Action Taken &amp; Corrective Follow-Up Plan</div>
    <table>
        <thead>
            <tr>
                <th style="width:32px;">No</th>
                <th style="width:150px;">PIC / Korhub</th>
                <th>Indikator KPI (MISSES)</th>
                <th style="width:90px;">Target / Actual</th>
                <th>Action Taken / Rencana Tindak Lanjut</th>
                <th style="width:85px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($missesItems as $mItem)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td><strong>{{ $mItem['owner'] }}</strong></td>
                    <td>{{ $mItem['kpi'] }}</td>
                    <td>{{ $mItem['actual'] }} / {{ $mItem['target'] }}</td>
                    <td>{{ $mItem['action'] }}</td>
                    <td class="misses">FOLLOW-UP</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align:center;color:#047857;font-weight:700;">Seluruh indikator KPI mencapai target (HITS). Lanjutkan kontrol rutin KORHUB 1&ndash;7 (termasuk Painting di KORHUB 7).</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="sig-grid">
        <div class="sig-box">
            <div class="sig-role">Prepared By</div>
            <div class="sig-line">{{ auth()->user()?->name ?? 'Administrator' }}</div>
            <div class="sig-sub">PIC Production &amp; Bank Data</div>
        </div>
        <div class="sig-box">
            <div class="sig-role">Checked By</div>
            <div class="sig-line">&nbsp;</div>
            <div class="sig-sub">Manager Aircraft Cabin Technician</div>
        </div>
        <div class="sig-box">
            <div class="sig-role">Approved By</div>
            <div class="sig-line">&nbsp;</div>
            <div class="sig-sub">General Manager Aircraft Cabin Technician</div>
        </div>
    </div>
</body>
</html>
