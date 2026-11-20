<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AC Surveillance Report - {{ $inspection->ac_reg }} ({{ $docNumber }})</title>
    <style>
        :root {
            --ink: #1f2933;
            --navy: #14284b;
            --muted: #5b6673;
            --rule: #c9d0d9;
            --rule-strong: #14284b;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: var(--ink);
            background: #e5e8ec;
            padding: 20px;
            font-size: 9pt;
            line-height: 1.4;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Screen-only toolbar */
        .no-print-bar {
            width: 210mm;
            max-width: 100%;
            margin: 0 auto 16px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: space-between;
            align-items: center;
            font-size: 10pt;
            color: var(--ink);
        }
        .toolbar-actions {
            display: flex;
            gap: 8px;
        }
        .btn-print,
        .btn-close {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border: 1px solid var(--navy);
            font-family: inherit;
            font-size: 9.5pt;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-print {
            background: var(--navy);
            color: #ffffff;
        }
        .btn-print:disabled {
            opacity: 0.6;
            cursor: wait;
        }
        .btn-close {
            background: #ffffff;
            color: var(--navy);
        }

        /* A4 sheet */
        .pdf-container {
            width: 210mm;
            max-width: 100%;
            min-height: 297mm;
            margin: 0 auto;
            padding: 15mm;
            background: #ffffff;
            box-shadow: 0 1px 4px rgba(20, 40, 75, 0.2);
        }

        /* Letterhead */
        .official-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8mm;
            padding-bottom: 3mm;
            border-bottom: 1.5pt solid var(--rule-strong);
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 3.5mm;
        }
        .brand-logo {
            width: 15mm;
            height: 15mm;
            object-fit: contain;
            flex-shrink: 0;
        }
        .company-title {
            font-size: 12pt;
            font-weight: 700;
            color: var(--navy);
            letter-spacing: 0.03em;
        }
        .company-group {
            font-size: 8.5pt;
            font-weight: 700;
            color: var(--ink);
            margin-top: 0.5mm;
        }
        .company-unit {
            font-size: 8pt;
            color: var(--muted);
            margin-top: 0.5mm;
        }
        .doc-control {
            flex-shrink: 0;
            border-collapse: collapse;
            font-size: 7.5pt;
        }
        .doc-control th,
        .doc-control td {
            padding: 0.8mm 0;
            text-align: left;
            vertical-align: top;
        }
        .doc-control th {
            padding-right: 3mm;
            font-weight: 400;
            color: var(--muted);
            white-space: nowrap;
        }
        .doc-control td {
            color: var(--ink);
        }
        .doc-no {
            font-weight: 700;
            color: var(--navy);
            white-space: nowrap;
        }

        /* Document title */
        .doc-title-block {
            margin: 4.5mm 0 3.5mm;
        }
        .doc-title {
            font-size: 15pt;
            font-weight: 700;
            color: var(--navy);
            letter-spacing: 0.02em;
            line-height: 1.2;
        }

        /* Aircraft & inspection particulars */
        .info-grid {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 4mm;
        }
        .info-grid td {
            border: 0.5pt solid var(--rule);
            padding: 1.8mm 2.5mm;
            vertical-align: top;
        }
        .info-label {
            display: block;
            font-size: 6.5pt;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: var(--muted);
        }
        .info-val {
            display: block;
            font-size: 9.5pt;
            font-weight: 700;
            color: var(--ink);
            margin-top: 0.8mm;
            overflow-wrap: anywhere;
        }
        .info-val.is-primary {
            color: var(--navy);
            font-size: 11pt;
        }

        /* Result summary */
        .score-banner {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            border-top: 1.5pt solid var(--rule-strong);
            border-bottom: 1.5pt solid var(--rule-strong);
            margin-bottom: 2mm;
        }
        .score-banner td {
            padding: 3mm 3.5mm;
            vertical-align: top;
            border-left: 0.5pt solid var(--rule);
        }
        .score-banner td:first-child {
            border-left: none;
            padding-left: 0;
        }
        .score-main {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 4mm;
        }
        .score-label {
            font-size: 6.5pt;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .score-value {
            font-size: 20pt;
            font-weight: 700;
            color: var(--navy);
            line-height: 1.15;
            margin-top: 0.8mm;
            font-variant-numeric: tabular-nums;
        }
        .score-scale {
            font-size: 9pt;
            font-weight: 400;
            color: var(--muted);
        }
        .score-count {
            font-size: 15pt;
            font-weight: 700;
            color: var(--navy);
            line-height: 1.2;
            margin-top: 0.8mm;
            font-variant-numeric: tabular-nums;
        }
        .score-caption {
            font-size: 7pt;
            color: var(--muted);
            margin-top: 0.5mm;
        }
        .grade-badge {
            flex-shrink: 0;
            padding: 1.5mm 3mm;
            border: 1pt solid currentColor;
            font-size: 11pt;
            font-weight: 700;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }
        .grade-A { color: #166534; }
        .grade-B { color: #92400e; }
        .grade-C { color: #b91c1c; }
        .grade-D { color: #7f1d1d; }

        /* Sections */
        .section-header {
            font-size: 9.5pt;
            font-weight: 700;
            color: var(--navy);
            margin-top: 4.5mm;
            margin-bottom: 1.5mm;
            break-after: avoid;
            page-break-after: avoid;
        }

        /* Data tables */
        table.pdf-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            font-size: 8pt;
            border-bottom: 1pt solid var(--rule-strong);
        }
        table.pdf-table thead {
            display: table-header-group;
        }
        table.pdf-table th {
            padding: 1.5mm 2mm;
            font-size: 7pt;
            font-weight: 700;
            color: var(--navy);
            text-align: left;
            vertical-align: bottom;
            border-top: 1pt solid var(--rule-strong);
            border-bottom: 1pt solid var(--rule-strong);
        }
        table.pdf-table td {
            padding: 1.1mm 2mm;
            color: var(--ink);
            vertical-align: top;
            border-bottom: 0.5pt solid var(--rule);
            overflow-wrap: anywhere;
        }
        table.pdf-table tbody tr:last-child td {
            border-bottom: none;
        }
        table.pdf-table tfoot td {
            padding-top: 1.4mm;
            padding-bottom: 1.4mm;
            font-weight: 700;
            color: var(--navy);
            border-top: 1pt solid var(--rule-strong);
            border-bottom: none;
        }
        .table-note {
            font-size: 7pt;
            color: var(--muted);
            margin-top: 1mm;
        }
        table.pdf-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        table.pdf-table th:first-child,
        table.pdf-table td:first-child {
            padding-left: 0;
        }
        table.pdf-table th:last-child,
        table.pdf-table td:last-child {
            padding-right: 0;
        }
        .text-center { text-align: center !important; }
        .text-right {
            text-align: right !important;
            font-variant-numeric: tabular-nums;
        }
        .font-bold { font-weight: 700; }
        .text-muted { color: var(--muted) !important; }

        .status-closed,
        .status-open {
            font-weight: 700;
            font-size: 7.5pt;
        }
        .status-closed { color: #166534; }
        .status-open { color: #b91c1c; }
        .status-note {
            font-size: 7.5pt;
            color: var(--muted);
        }

        .remarks-box {
            border-left: 1.5pt solid var(--rule-strong);
            padding: 0.5mm 0 0.5mm 3mm;
            font-size: 8.5pt;
            color: var(--ink);
        }

        /* Remarks and sign-off stay together so signatures never sit alone on a page */
        .closing-block {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .sig-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8mm;
            margin-top: 6mm;
        }
        .sig-role {
            font-size: 7.5pt;
            font-weight: 700;
            color: var(--navy);
        }
        .sig-space {
            height: 14mm;
            border-bottom: 0.75pt solid var(--ink);
        }
        .sig-name {
            min-height: 4.5mm;
            margin-top: 1.5mm;
            font-size: 8.5pt;
            font-weight: 700;
            color: var(--ink);
        }
        .sig-title {
            font-size: 7pt;
            color: var(--muted);
            margin-top: 0.3mm;
        }

        /* Photo attachment */
        .attachment-section {
            break-before: page;
            page-break-before: always;
        }
        .attachment {
            padding: 2.5mm 0 3mm;
            border-top: 0.5pt solid var(--rule);
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .attachment-head {
            font-size: 8pt;
            font-weight: 700;
            color: var(--navy);
        }
        .attachment-desc {
            font-size: 8pt;
            margin: 0.8mm 0 2mm;
            overflow-wrap: anywhere;
        }
        .attachment-photos {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 3mm;
        }
        .attachment-photos img {
            display: block;
            width: 100%;
            height: 44mm;
            object-fit: contain;
            background: #f3f5f8;
            border: 0.5pt solid var(--rule);
        }
        .attachment-photos figcaption {
            font-size: 7pt;
            color: var(--muted);
            margin-top: 0.8mm;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print-bar {
                display: none !important;
            }
            .pdf-container {
                width: auto;
                max-width: none;
                min-height: 0;
                padding: 0;
                box-shadow: none;
            }
        }

        @page {
            size: A4 portrait;
            margin: 15mm 15mm 17mm;

            @bottom-left {
                content: "{{ $docNumber }}";
                font-family: Arial, Helvetica, sans-serif;
                font-size: 7pt;
                color: #5b6673;
            }
            @bottom-right {
                content: "Halaman " counter(page) " dari " counter(pages);
                font-family: Arial, Helvetica, sans-serif;
                font-size: 7pt;
                color: #5b6673;
            }
        }
    </style>
</head>
<body>

    {{-- Top Action Bar (Hidden on Print) --}}
    <div class="no-print-bar">
        <div>
            <strong>Lembar Hasil AC Surveillance</strong>
        </div>
        <div class="toolbar-actions">
            <button id="btn-print" onclick="window.print()" class="btn-print" disabled>
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                Cetak / Simpan PDF
            </button>
            <a href="javascript:window.close()" class="btn-close">Tutup</a>
        </div>
    </div>

    {{-- Main PDF Container --}}
    <div class="pdf-container">

        {{-- Official Header --}}
        <div class="official-header">
            <div class="brand">
                <img src="{{ asset('images/lion-logo.png') }}" alt="Logo Lion Air Group" class="brand-logo">
                <div>
                    <div class="company-title">BATAM AERO TECHNIC</div>
                    <div class="company-group">LION AIR GROUP</div>
                    <div class="company-unit">Cluster Cabin Maintenance (CBM) &bull; Quality &amp; Surveillance</div>
                </div>
            </div>
            <table class="doc-control">
                <tr>
                    <th scope="row">No. Dokumen</th>
                    <td class="doc-no">{{ $docNumber }}</td>
                </tr>
                <tr>
                    <th scope="row">Dicetak</th>
                    <td>{{ $printedAt }}</td>
                </tr>
                <tr>
                    <th scope="row">Petugas</th>
                    <td>{{ $printedBy }}</td>
                </tr>
            </table>
        </div>

        <div class="doc-title-block">
            <div class="doc-title">Aircraft Cabin Surveillance Report</div>
        </div>

        {{-- Aircraft & Inspection Info Grid --}}
        <table class="info-grid">
            <tr>
                <td>
                    <span class="info-label">A/C REGISTRATION</span>
                    <span class="info-val is-primary">{{ $inspection->ac_reg }}</span>
                </td>
                <td>
                    <span class="info-label">OPERATOR / AOC</span>
                    <span class="info-val">{{ $inspection->operator ?: ($inspection->aoc ?: '-') }}</span>
                </td>
                <td>
                    <span class="info-label">AIRCRAFT TYPE</span>
                    <span class="info-val">{{ $inspection->type ?: '-' }}</span>
                </td>
                <td>
                    <span class="info-label">SURVEILLANCE DATE</span>
                    <span class="info-val">{{ \Carbon\Carbon::parse($inspection->date)->format('d F Y') }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="info-label">LOCATION / SECTOR</span>
                    <span class="info-val">{{ $inspection->sta_sector ?: '-' }}</span>
                </td>
                <td>
                    <span class="info-label">QUALITY SURVEYOR</span>
                    <span class="info-val">{{ $inspection->surveyor ?: '-' }}</span>
                </td>
                <td>
                    <span class="info-label">TOTAL CHECKPOINTS</span>
                    <span class="info-val">{{ $inspection->items->count() }} Item Dinilai</span>
                </td>
                <td>
                    <span class="info-label">DEFECT FINDINGS</span>
                    <span class="info-val">{{ $inspection->defects->count() }} Temuan</span>
                </td>
            </tr>
        </table>

        {{-- Score Banner --}}
        <table class="score-banner">
            <colgroup>
                <col style="width:56%;">
                <col style="width:22%;">
                <col style="width:22%;">
            </colgroup>
            <tr>
                <td>
                    <div class="score-main">
                        <div>
                            <div class="score-label">Surveillance Score Result</div>
                            <div class="score-value">
                                {{ number_format($inspection->score_total, 1) }} <span class="score-scale">/ 100</span>
                            </div>
                        </div>
                        <div class="grade-badge grade-{{ $inspection->grade }}">GRADE {{ $inspection->grade }}</div>
                    </div>
                    <div class="score-caption">Skor setelah penalti temuan.</div>
                </td>
                <td>
                    <div class="score-label">Temuan NSRDI</div>
                    <div class="score-count">{{ $inspection->defects->where('doc_type', 'NSRDI')->count() }}</div>
                    <div class="score-caption">Non-Standard Report</div>
                </td>
                <td>
                    <div class="score-label">Temuan CML / Add</div>
                    <div class="score-count">{{ $inspection->defects->where('doc_type', '!=', 'NSRDI')->count() }}</div>
                    <div class="score-caption">Cabin Maintenance Log</div>
                </td>
            </tr>
        </table>

        {{-- Section 1: Breakdown Skor per 7 Area Cabin --}}
        <div class="section-header">1. Rincian Skor per Area Cabin (Checklist Weights)</div>
        <table class="pdf-table">
            <colgroup>
                <col style="width:7%;">
                <col>
                <col style="width:13%;">
                <col style="width:19%;">
                <col style="width:13%;">
                <col style="width:17%;">
            </colgroup>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Area Pemeriksaan</th>
                    <th class="text-right">Bobot Area</th>
                    <th class="text-right">Checkpoints Dinilai</th>
                    <th class="text-right">Skor Area</th>
                    <th class="text-right">Kontribusi Skor</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $areaWeights = config('acsc.areas', [
                        'COCKPIT' => 5,
                        'CABIN' => 25,
                        'LAVATORIES' => 25,
                        'GALLEYS' => 10,
                        'DOORS' => 10,
                        'OTHERS' => 10,
                        'EXTERIOR' => 15,
                    ]);
                    $no = 1;
                @endphp
                @foreach($areaWeights as $areaName => $w)
                    @php
                        $count = $inspection->items->where('area', $areaName)->count();
                        $areaScore = $inspection->area_scores[$areaName] ?? null;
                        $contrib = ((float) $areaScore * $w) / 100;
                    @endphp
                    <tr>
                        <td>{{ $no++ }}</td>
                        <td class="font-bold">{{ $areaName }}</td>
                        <td class="text-right">{{ $w }}%</td>
                        <td class="text-right">{{ $count }} item</td>
                        <td class="text-right">{{ $areaScore !== null ? number_format($areaScore, 1) : '-' }}</td>
                        <td class="text-right font-bold">{{ number_format($contrib, 2) }} pts</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2">Skor Akhir</td>
                    <td class="text-right">{{ array_sum($areaWeights) }}%</td>
                    <td class="text-right">{{ $inspection->items->count() }} item</td>
                    <td></td>
                    <td class="text-right">{{ number_format($inspection->score_total, 2) }} pts</td>
                </tr>
            </tfoot>
        </table>
        <div class="table-note">Penalti {{ config('acsc.defect_penalty', 2) }} poin per temuan OPEN sudah termasuk di Skor Area; temuan CLOSED tidak kena penalti. Kontribusi Skor = Skor Area &times; Bobot Area.</div>

        {{-- Section 2: Daftar Temuan Defect --}}
        <div class="section-header">2. Daftar Temuan Kerusakan / Defect Cabin</div>
        @if($inspection->defects->count() > 0)
        <table class="pdf-table">
            <colgroup>
                <col style="width:6%;">
                <col style="width:13%;">
                <col style="width:11%;">
                <col style="width:14%;">
                <col>
                <col style="width:15%;">
            </colgroup>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Area</th>
                    <th>Doc Type</th>
                    <th>No. Dokumen</th>
                    <th>Deskripsi Temuan Defect</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($inspection->defects as $idx => $def)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="font-bold">{{ $def->area ?: '-' }}</td>
                        <td>{{ $def->doc_type }}</td>
                        <td>{{ $def->no_doc ?: '-' }}</td>
                        <td>{{ $def->description }}</td>
                        <td>
                            @if($def->status === 'Closed')
                                <span class="status-closed">CLOSED</span>
                            @else
                                <span class="status-open">OPEN</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <div class="remarks-box">
            Tidak ada temuan.
        </div>
        @endif

        <div class="closing-block">
            {{-- Remarks --}}
            <div class="section-header">3. Catatan &amp; Rekomendasi Tambahan</div>
            <div class="remarks-box">
                {{ $inspection->remarks ?: 'Tidak ada catatan.' }}
            </div>

            {{-- Signatures --}}
            <div class="sig-container">
                <div>
                    <div class="sig-role">Inspected By (Surveyor)</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ $inspection->surveyor ?: 'Surveyor' }}</div>
                    <div class="sig-title">Quality &amp; Cabin Surveillance Inspector</div>
                </div>
                <div>
                    <div class="sig-role">Verified By (Line Lead)</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">&nbsp;</div>
                    <div class="sig-title">Lead Aircraft Cabin Maintenance</div>
                </div>
                <div>
                    <div class="sig-role">Approved By (Manager)</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">&nbsp;</div>
                    <div class="sig-title">Manager Aircraft Cabin Maintenance</div>
                </div>
            </div>
        </div>

        {{-- Photo Attachment --}}
        @if(count($attachments) > 0)
        <div class="attachment-section">
            <div class="section-header">Lampiran Foto Temuan</div>
            @foreach($attachments as $attachment)
            <div class="attachment">
                <div class="attachment-head">
                    Temuan {{ $attachment['number'] }} | {{ $attachment['defect']->area ?: '-' }} | {{ $attachment['defect']->doc_type }} {{ $attachment['defect']->no_doc }}
                    @if($attachment['status'])
                        | <span class="{{ $attachment['status'] === 'CLOSED' ? 'status-closed' : 'status-open' }}">{{ $attachment['status'] === 'CLOSED' ? 'CLOSED' : 'OPEN' }}</span>
                    @endif
                </div>
                <div class="attachment-desc">{{ $attachment['defect']->description }}</div>
                <div class="attachment-photos">
                    @foreach($attachment['photos'] as $photo)
                    <figure>
                        <img src="{{ $photo['url'] }}" alt="{{ $photo['label'] }} temuan {{ $attachment['number'] }}">
                        <figcaption>{{ $photo['label'] }}</figcaption>
                    </figure>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
        @endif

    </div>

    <script>
        window.addEventListener('load', function () {
            document.getElementById('btn-print').disabled = false;
        });
    </script>

</body>
</html>
