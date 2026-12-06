<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Aircraft History &mdash; {{ $payload['reg'] }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 22px; font-size: 11.5px; line-height: 1.4; }
        .hdr { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #1e293b; padding-bottom: 10px; margin-bottom: 14px; gap: 16px; }
        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 16px; }
        .kpi-box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 10px; }
        .kpi-lbl { font-size: 9.5px; text-transform: uppercase; color: #475569; font-weight: 700; }
        .kpi-val { font-size: 18px; font-weight: 800; margin-top: 3px; }
        .val-open { color: #b45309; }
        .val-closed { color: #047857; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-size: 10px; text-transform: uppercase; }
        .badge { display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 9.5px; font-weight: 700; border: 1px solid #cbd5e1; background: #f8fafc; }
        .badge-open { color: #b45309; border-color: #f59e0b; background: #fffbeb; }
        .badge-closed { color: #047857; border-color: #10b981; background: #ecfdf5; }
        .muted { color: #475569; font-size: 10px; }
        @media print {
            body { margin: 12px; }
            .no-print { display: none; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    @php
        $aircraft = $payload['aircraft'];
        $acscSummary = $payload['acsc_summary'];
        $healthData = $payload['health_data'] ?? null;
        $hasSurveillance = (bool) ($healthData['has_surveillance'] ?? false);
        $surveillanceScoreText = $hasSurveillance
            ? rtrim(rtrim(number_format((float) $healthData['score'], 2, '.', ''), '0'), '.')
            : null;
        $stats = $payload['stats'];
        $records = $payload['records'];
        $acType = $aircraft?->tipe ?: ($aircraft?->type_raw ?: ($acscSummary?->type ?: '-'));
        $acOperator = $aircraft?->maskapai ?: ($acscSummary?->operator ?: 'LION GROUP');
    @endphp

    <div class="no-print" style="margin-bottom: 14px; display: flex; gap: 8px; flex-wrap: wrap;">
        <button type="button" onclick="window.print()" style="padding: 8px 14px; background: #0f172a; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: 700;">
            Cetak / Simpan PDF
        </button>
        <a href="{{ route('aircraft.history.export.excel', ['reg' => $payload['reg'], 'days' => $payload['period_days'], 'tab' => $payload['active_tab'], 'mod' => $payload['module'], 'sta' => $payload['station']]) }}" style="padding: 8px 14px; background: #047857; color: #fff; text-decoration: none; border-radius: 6px; font-weight: 700;">
            Download Excel (.xlsx)
        </a>
    </div>

    <div class="hdr">
        <div>
            <div style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: #475569;">Cluster Cabin Maintenance &bull; Aircraft History Report</div>
            <h1 style="margin: 3px 0 4px; font-size: 20px;">{{ $payload['reg'] }} &mdash; {{ $acType }} ({{ $acOperator }})</h1>
            <div class="muted">
                Periode: <strong>{{ $payload['window_label'] }}</strong>
                &bull; Tab: <strong>{{ strtoupper($payload['active_tab']) }}</strong>
                @if($payload['module'] !== '')
                    &bull; Modul: <strong>{{ $payload['module'] }}</strong>
                @endif
                @if($payload['station'] !== '')
                    &bull; Station: <strong>{{ $payload['station'] }}</strong>
                @endif
                @if($healthData && $hasSurveillance)
                    &bull; ACSC Grade: <strong>{{ $healthData['grade_letter'] }} &mdash; {{ $surveillanceScoreText }}</strong>
                @elseif($acscSummary)
                    &bull; ACSC Grade: <strong>{{ $acscSummary->last_grade }} &mdash; {{ rtrim(rtrim(number_format((float) $acscSummary->last_score, 2, '.', ''), '0'), '.') }}</strong>
                @endif
            </div>
        </div>
        <div style="text-align: right; font-size: 10.5px; color: #475569; white-space: nowrap;">
            <strong>Batam Aero Technic</strong><br>
            Dicetak: {{ $printedAt }}<br>
            Oleh: {{ $printedBy }}
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-box">
            <div class="kpi-lbl">Total Pengerjaan</div>
            <div class="kpi-val">{{ number_format($stats['all']) }}</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-lbl">Item Open</div>
            <div class="kpi-val val-open">{{ number_format($stats['open']) }}</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-lbl">Item Closed</div>
            <div class="kpi-val val-closed">{{ number_format($stats['closed']) }}</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-lbl">Findings (Open / Total)</div>
            <div class="kpi-val">{{ number_format($stats['open_findings']) }} / {{ number_format($stats['findings']) }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                <th style="width: 78px;">Tanggal</th>
                <th style="width: 110px;">Modul &amp; Doc</th>
                <th>Deskripsi Defect / Pengerjaan</th>
                <th style="width: 68px;">Station</th>
                <th style="width: 120px;">Personel</th>
                <th style="width: 64px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $idx => $item)
                @php
                    $isOpen = ($item['state'] ?? '') === 'open';
                    $performers = collect($item['performers'] ?? [])
                        ->map(fn (array $p): string => trim(($p['name'] ?? '').(! empty($p['nik']) ? ' ('.$p['nik'].')' : '')))
                        ->filter()
                        ->implode(', ');
                    $location = trim(implode(' - ', array_filter([
                        ! empty($item['seat_no']) ? 'Seat '.$item['seat_no'] : null,
                        $item['cabin_component_label'] ?? (($item['cabin_zone'] ?? 'general') !== 'general' ? ($item['cabin_zone_label'] ?? null) : null),
                        $item['exterior_area_label'] ?? null,
                    ])));
                @endphp
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td style="white-space: nowrap;">
                        <div><strong>{{ $item['date_display'] ?? '-' }}</strong></div>
                        <div class="muted">{{ $item['time_meta'] ?? '' }}</div>
                    </td>
                    <td>
                        <div><span class="badge">{{ $item['module'] ?? '-' }}</span></div>
                        <div style="font-family: monospace; font-weight: 700; margin-top: 2px;">{{ $item['doc_no'] ?? '-' }}</div>
                        <div class="muted">{{ $item['category'] ?? '' }}</div>
                    </td>
                    <td>
                        <div><strong>{{ $item['description'] ?? '-' }}</strong></div>
                        @if($location !== '')
                            <div class="muted">Lokasi: {{ $location }}</div>
                        @endif
                        @if(! empty($item['remarks']))
                            <div class="muted">Catatan: {{ $item['remarks'] }}</div>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $item['station'] ?? '-' }}</strong>
                        @if(! empty($item['korhub']))
                            <div class="muted">{{ $item['korhub'] }}</div>
                        @endif
                    </td>
                    <td>{{ $performers !== '' ? $performers : '-' }}</td>
                    <td>
                        <span class="badge {{ $isOpen ? 'badge-open' : 'badge-closed' }}">{{ $item['status'] ?? '-' }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 18px; color: #64748b;">
                        Tidak ada catatan pengerjaan atau defect pada filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
