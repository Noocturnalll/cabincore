<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Self Audit Report - {{ $audit->audit_target_label }} - {{ $docNumber }}</title>
    <style>
        :root {
            --ink: #1f2933;
            --navy: #14284b;
            --muted: #5b6673;
            --rule: #c9d0d9;
            --rule-strong: #14284b;
            --pass: #166534;
            --fail: #b91c1c;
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
        }
        .toolbar-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn-print,
        .btn-close {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 14px;
            border: 1px solid var(--navy);
            font-family: inherit;
            font-size: 9.5pt;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            border-radius: 4px;
        }
        .btn-print {
            background: var(--navy);
            color: #ffffff;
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
            padding: 14mm;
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
            min-width: 0;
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
        .doc-no {
            font-weight: 700;
            color: var(--navy);
            overflow-wrap: anywhere;
        }

        /* Document title */
        .doc-title {
            margin: 4.5mm 0 3.5mm;
            font-size: 15pt;
            font-weight: 700;
            color: var(--navy);
            letter-spacing: 0.02em;
            line-height: 1.2;
        }

        /* Audit particulars grid */
        .info-grid-box {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            border-top: 0.5pt solid var(--rule);
            border-left: 0.5pt solid var(--rule);
            margin-bottom: 4mm;
        }
        .info-cell {
            border-right: 0.5pt solid var(--rule);
            border-bottom: 0.5pt solid var(--rule);
            padding: 2mm 2.5mm;
            min-width: 0;
        }
        .info-cell.span-2 {
            grid-column: span 2;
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
            margin-top: 0.8mm;
            overflow-wrap: anywhere;
        }
        .info-val.is-primary {
            color: var(--navy);
            font-size: 11pt;
        }

        /* Result summary grid */
        .score-grid-box {
            display: grid;
            grid-template-columns: 1.85fr 1fr 1fr;
            border-top: 1.5pt solid var(--rule-strong);
            border-bottom: 1.5pt solid var(--rule-strong);
            margin-bottom: 3mm;
        }
        .score-cell {
            padding: 3mm 3.5mm;
            border-left: 0.5pt solid var(--rule);
            min-width: 0;
        }
        .score-cell:first-child {
            border-left: none;
            padding-left: 0;
        }
        .score-main {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 3mm;
            flex-wrap: wrap;
        }
        .score-label {
            font-size: 6.5pt;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .score-value {
            font-size: 19pt;
            font-weight: 700;
            color: var(--navy);
            line-height: 1.15;
            margin-top: 0.8mm;
            font-variant-numeric: tabular-nums;
        }
        .score-value.is-text {
            font-size: 15pt;
        }
        .score-count {
            font-size: 14pt;
            font-weight: 700;
            color: var(--navy);
            line-height: 1.2;
            margin-top: 0.8mm;
            font-variant-numeric: tabular-nums;
        }
        .score-caption {
            font-size: 7pt;
            color: var(--muted);
            margin-top: 0.6mm;
        }
        .result-badge {
            flex-shrink: 0;
            padding: 1.3mm 2.6mm;
            border: 1pt solid currentColor;
            font-size: 9.5pt;
            font-weight: 700;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }
        .result-pass { color: var(--pass); }
        .result-fail { color: var(--fail); }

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
        .table-scroll {
            width: 100%;
        }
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
            padding: 1.2mm 2mm;
            vertical-align: top;
            border-bottom: 0.5pt solid var(--rule);
            overflow-wrap: anywhere;
            word-break: break-word;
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
        table.pdf-table.checklist-form th { text-align: left; }
        table.pdf-table.checklist-form tfoot { display: table-row-group; }
        table.pdf-table.checklist-form th.text-center { text-align: center; }
        table.pdf-table td.category-row {
            padding-top: 2mm;
            font-weight: 700;
            color: var(--navy);
            border-bottom: 0.75pt solid var(--rule-strong);
        }
        .finding-no-cell {
            font-weight: 700;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        .text-center { text-align: center !important; }
        .text-right {
            text-align: right !important;
            font-variant-numeric: tabular-nums;
        }
        .font-bold { font-weight: 700; }
        .text-muted { color: var(--muted) !important; }
        .text-small { font-size: 7pt; }
        .table-note {
            font-size: 7pt;
            color: var(--muted);
            margin-top: 1mm;
        }
        .status-closed,
        .status-open {
            font-weight: 700;
            font-size: 7.5pt;
        }
        .status-closed { color: var(--pass); }
        .status-open { color: var(--fail); }

        .remarks-box {
            border-left: 1.5pt solid var(--rule-strong);
            padding: 0.8mm 0 0.8mm 3mm;
            font-size: 8.5pt;
            overflow-wrap: anywhere;
        }

        /* Remarks and sign-off stay together */
        .closing-block {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .sig-container {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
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
        }
        .sig-title {
            font-size: 7pt;
            color: var(--muted);
            margin-top: 0.3mm;
        }

        /* Attachments */
        .attachment-section {
            break-before: page;
            page-break-before: always;
        }
        .attachment {
            padding: 2.5mm 0 3.5mm;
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
        .attachment img {
            display: block;
            width: auto;
            max-width: 90mm;
            max-height: 65mm;
            height: auto;
            object-fit: contain;
            background: #f3f5f8;
            border: 0.5pt solid var(--rule);
        }

        /* Mobile screen preview ONLY — never affects A4 print output */
        @media screen and (max-width: 767px) {
            body {
                padding: 10px;
                font-size: 13px;
            }
            .no-print-bar {
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
                margin-bottom: 10px;
            }
            .toolbar-actions {
                display: grid;
                grid-template-columns: 1fr auto;
                gap: 8px;
            }
            .btn-print,
            .btn-close {
                min-height: 40px;
                font-size: 13px;
            }
            .pdf-container {
                width: 100%;
                min-height: auto;
                padding: 14px;
                border-radius: 8px;
            }
            .official-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
                padding-bottom: 10px;
            }
            .brand-logo {
                width: 40px;
                height: 40px;
            }
            .doc-control {
                width: 100%;
                font-size: 11px;
            }
            .doc-title {
                margin: 12px 0;
                font-size: 17px;
            }
            .info-grid-box {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                margin-bottom: 12px;
            }
            .info-cell {
                padding: 8px 10px;
            }
            .info-cell.span-2 {
                grid-column: span 2;
            }
            .info-label {
                font-size: 10px;
            }
            .info-val {
                font-size: 13px;
            }
            .info-val.is-primary {
                font-size: 14px;
            }
            .score-grid-box {
                grid-template-columns: minmax(0, 1fr);
                margin-bottom: 12px;
            }
            .score-cell {
                border-left: none;
                border-top: 1px solid var(--rule);
                padding: 10px 0;
            }
            .score-cell:first-child {
                border-top: none;
            }
            .score-value {
                font-size: 24px;
            }
            .score-value.is-text {
                font-size: 20px;
            }
            .score-count {
                font-size: 20px;
            }
            .score-label {
                font-size: 10px;
            }
            .score-caption {
                font-size: 11px;
            }
            .section-header {
                font-size: 14px;
                margin-top: 16px;
                margin-bottom: 8px;
            }
            .table-scroll {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                border: 1px solid var(--rule);
                border-radius: 6px;
            }
            .table-scroll table.pdf-table {
                min-width: 540px;
                font-size: 11.5px;
            }
            .table-scroll table.pdf-table th {
                font-size: 10px;
                padding: 8px;
            }
            .table-scroll table.pdf-table td {
                padding: 8px;
            }
            .table-scroll table.pdf-table th:first-child,
            .table-scroll table.pdf-table td:first-child {
                padding-left: 8px;
            }
            .table-scroll table.pdf-table th:last-child,
            .table-scroll table.pdf-table td:last-child {
                padding-right: 8px;
            }
            .sig-container {
                grid-template-columns: minmax(0, 1fr);
                gap: 16px;
                margin-top: 16px;
            }
            .sig-space {
                height: 44px;
            }
            .attachment img {
                width: 100%;
                max-width: 340px;
                max-height: none;
                height: auto;
            }
        }

        @media print {
            html,
            body {
                width: 100%;
                background: #ffffff;
                padding: 0;
                margin: 0;
            }
            .no-print-bar {
                display: none !important;
            }
            .pdf-container {
                width: 100% !important;
                max-width: none !important;
                min-height: 0;
                padding: 0;
                margin: 0;
                box-shadow: none;
            }
            .table-scroll {
                overflow: visible !important;
                border: none !important;
            }
            table.pdf-table {
                width: 100% !important;
                min-width: 0 !important;
            }
            .info-grid-box {
                grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            }
            .score-grid-box {
                grid-template-columns: 1.85fr 1fr 1fr !important;
            }
            .sig-container {
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            }
        }

        @page {
            size: A4 portrait;
            margin: 12mm 12mm 15mm;

            @bottom-left {
                content: "{{ $docNumber }}";
                font-family: Arial, Helvetica, sans-serif;
                font-size: 7pt;
                color: #5b6673;
            }
            @bottom-right {
                content: "Page " counter(page) " of " counter(pages);
                font-family: Arial, Helvetica, sans-serif;
                font-size: 7pt;
                color: #5b6673;
            }
        }
    </style>
</head>
<body>
    @php
        $isRoom = $audit->isRoomAudit();
        $categorySummary = collect($audit->category_summary);
        $defects = $audit->defects->values();
        $openCount = $defects->reject->is_closed->count();
        $closedCount = $defects->count() - $openCount;
        $photoDefects = $defects->filter(fn ($defect) => filled($defect->photo_path) || filled($defect->closed_photo_path));
        $sectionIndex = 1;
    @endphp

    {{-- Top Action Bar --}}
    <div class="no-print-bar">
        <div>
            <strong>Self Audit Report Sheet</strong>
        </div>
        <div class="toolbar-actions">
            <button id="btn-print" type="button" onclick="window.print()" class="btn-print">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                Print / Save PDF
            </button>
            <a href="javascript:window.close()" class="btn-close">Close</a>
        </div>
    </div>

    <div class="pdf-container">

        {{-- Official Header --}}
        <div class="official-header">
            <div class="brand">
                <img src="{{ asset('images/lion-logo.png') }}" alt="Lion Air Group Logo" class="brand-logo">
                <div>
                    <div class="company-title">BATAM AERO TECHNIC</div>
                    <div class="company-group">LION AIR GROUP</div>
                    <div class="company-unit">Cluster Cabin Maintenance &bull; Quality &amp; Surveillance</div>
                </div>
            </div>
            <table class="doc-control">
                <tr>
                    <th scope="row">Document No.</th>
                    <td class="doc-no">{{ $docNumber }}</td>
                </tr>
                <tr>
                    <th scope="row">Printed</th>
                    <td>{{ $printedAt }}</td>
                </tr>
                <tr>
                    <th scope="row">Printed By</th>
                    <td>{{ $printedBy }}</td>
                </tr>
            </table>
        </div>

        <div class="doc-title">{{ $isRoom ? 'Room Self Audit Report' : 'Aircraft Cabin Self Audit Report' }}</div>

        {{-- Audit Info Grid --}}
        <div class="info-grid-box">
            @if($isRoom)
            <div class="info-cell">
                <span class="info-label">ROOM NAME</span>
                <span class="info-val is-primary">{{ $audit->room_name ?: '-' }}</span>
            </div>
            <div class="info-cell">
                <span class="info-label">ROOM LOCATION</span>
                <span class="info-val">{{ $audit->room_location ?: '-' }}</span>
            </div>
            @else
            <div class="info-cell">
                <span class="info-label">A/C REGISTRATION</span>
                <span class="info-val is-primary">{{ $audit->ac_reg ?: '-' }}</span>
            </div>
            <div class="info-cell">
                <span class="info-label">OPERATOR</span>
                <span class="info-val">{{ $audit->provider ?: '-' }}</span>
            </div>
            @endif
            <div class="info-cell">
                <span class="info-label">STATION</span>
                <span class="info-val">{{ $audit->station ?: '-' }}</span>
            </div>
            <div class="info-cell">
                <span class="info-label">AUDIT DATE</span>
                <span class="info-val">{{ $audit->plan_date->format('d F Y') }}</span>
            </div>

            <div class="info-cell">
                <span class="info-label">NO. REC</span>
                <span class="info-val">{{ $audit->no_rec }}</span>
            </div>
            <div class="info-cell">
                <span class="info-label">INSP / SVR NO</span>
                <span class="info-val">{{ $audit->insp_svr_no ?: '-' }}</span>
            </div>
            <div class="info-cell span-2">
                <span class="info-label">PERIODE</span>
                <span class="info-val">{{ $audit->periode ?: '-' }}</span>
            </div>

            <div class="info-cell span-2">
                <span class="info-label">DIVISION / OBJECTIVITY</span>
                <span class="info-val">{{ $audit->schedule_type }} / {{ $audit->objectivity }}</span>
            </div>
            <div class="info-cell span-2">
                <span class="info-label">AUDITOR</span>
                <span class="info-val">{{ $audit->inspector_name ?: '-' }}@if($audit->inspector_id) &bull; {{ $audit->inspector_id }}@endif</span>
            </div>
        </div>

        {{-- Score / Result Banner --}}
        @if($isRoom)
        @php
            $roomResultBadge = $defects->isEmpty() ? 'PASSED' : ($openCount === 0 ? 'RESOLVED' : 'DEFECT FOUND');
        @endphp
        <div class="score-grid-box">
            <div class="score-cell">
                <div class="score-main">
                    <div>
                        <div class="score-label">Audit Result</div>
                        <div class="score-value is-text">{{ strtoupper($audit->status) }}</div>
                    </div>
                    <div class="result-badge {{ $openCount === 0 ? 'result-pass' : 'result-fail' }}">{{ $roomResultBadge }}</div>
                </div>
                <div class="score-caption">Facility and room condition audit recorded via Room Audit Form.</div>
            </div>
            <div class="score-cell">
                <div class="score-label">Audit Mode</div>
                <div class="score-count">Room Form</div>
                <div class="score-caption">{{ $audit->checklist_no ?: 'ROOM-FORM' }}</div>
            </div>
            <div class="score-cell">
                <div class="score-label">Room Findings</div>
                <div class="score-count">{{ $defects->count() }}</div>
                <div class="score-caption">{{ $openCount }} Open &bull; {{ $closedCount }} Closed</div>
            </div>
        </div>
        @else
        <div class="score-grid-box">
            <div class="score-cell">
                <div class="score-main">
                    <div>
                        <div class="score-label">Self Audit Score Rate</div>
                        <div class="score-value">{{ number_format($audit->score, 2) }}%</div>
                    </div>
                    <div class="result-badge {{ $audit->result_label === 'SATISFIED' ? 'result-pass' : 'result-fail' }}">{{ $audit->result_label }}</div>
                </div>
                <div class="score-caption">Score Rate equals SAT divided by SAT plus UN. N/A and NP items are excluded.</div>
            </div>
            <div class="score-cell">
                <div class="score-label">Checkpoints</div>
                <div class="score-count">{{ $audit->items->count() }}</div>
                <div class="score-caption">{{ $audit->total_sat }} SAT &bull; {{ $audit->total_un }} UN</div>
            </div>
            <div class="score-cell">
                <div class="score-label">Self Audit Findings</div>
                <div class="score-count">{{ $defects->count() }}</div>
                <div class="score-caption">{{ $openCount }} Open &bull; {{ $closedCount }} Closed</div>
            </div>
        </div>
        @endif

        @if(! $isRoom)
        {{-- Section 1: Checklist Summary by Area --}}
        <div class="section-header">{{ $sectionIndex++ }}. Checklist Summary by Area</div>
        <div class="table-scroll">
            <table class="pdf-table">
                <colgroup>
                    <col style="width:7%;">
                    <col>
                    <col style="width:10%;">
                    <col style="width:10%;">
                    <col style="width:10%;">
                    <col style="width:10%;">
                    <col style="width:10%;">
                </colgroup>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Inspection Area</th>
                        <th class="text-right">SAT</th>
                        <th class="text-right">UN</th>
                        <th class="text-right">N/A</th>
                        <th class="text-right">NP</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($categorySummary as $code => $category)
                        <tr>
                            <td class="font-bold">{{ $code }}</td>
                            <td class="font-bold">{{ \Illuminate\Support\Str::after($category['name'], '. ') }}</td>
                            <td class="text-right">{{ $category['sat'] ?: '-' }}</td>
                            <td class="text-right {{ $category['un'] > 0 ? 'status-open' : '' }}">{{ $category['un'] ?: '-' }}</td>
                            <td class="text-right">{{ $category['na'] ?: '-' }}</td>
                            <td class="text-right">{{ $category['np'] ?: '-' }}</td>
                            <td class="text-right font-bold">{{ $category['total'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2">Total</td>
                        <td class="text-right">{{ $categorySummary->sum('sat') }}</td>
                        <td class="text-right">{{ $categorySummary->sum('un') }}</td>
                        <td class="text-right">{{ $categorySummary->sum('na') }}</td>
                        <td class="text-right">{{ $categorySummary->sum('np') }}</td>
                        <td class="text-right">{{ $categorySummary->sum('total') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="table-note">SAT = Satisfied &bull; UN = Unsatisfied &bull; N/A = Not Applicable &bull; NP = Not Performed. Item details are in Appendix A.</div>
        @endif

        {{-- Findings List --}}
        <div class="section-header">{{ $sectionIndex++ }}. {{ $isRoom ? 'Room Findings List' : 'Self Audit Findings List' }}</div>
        @if($defects->isNotEmpty())
        <div class="table-scroll">
            <table class="pdf-table">
                <colgroup>
                    <col style="width:24%;">
                    <col style="{{ $isRoom ? 'width:20%;' : 'width:11%;' }}">
                    <col>
                    <col style="width:9%;">
                    @if(! $isRoom)
                    <col style="width:14%;">
                    @endif
                    <col style="width:9%;">
                </colgroup>
                <thead>
                    <tr>
                        <th>Finding No.</th>
                        <th>{{ $isRoom ? 'Area' : 'Area / Item' }}</th>
                        <th>Finding Description &amp; Action</th>
                        <th>Severity</th>
                        @if(! $isRoom)
                        <th>CML / NSRDI</th>
                        @endif
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($defects as $defect)
                        @php
                            $ict = $defect->ictFinding;
                            $hasPeakDoc = $ict?->hasPeakDocument() ?? false;
                        @endphp
                        <tr>
                            <td class="finding-no-cell">{{ $defect->no_finding }}</td>
                            <td class="font-bold">{{ $isRoom ? ($defect->checkpoint_title ?: 'General Room Area') : ($defect->category_code.' / '.$defect->item_no) }}</td>
                            <td>
                                <div>{{ $defect->defect_description }}</div>
                                @if($defect->corrective_action)
                                    <div class="text-small text-muted">Action: {{ $defect->corrective_action }}</div>
                                @endif
                            </td>
                            <td>{{ $defect->severity ?: 'Minor' }}</td>
                            @if(! $isRoom)
                            <td>
                                @if($hasPeakDoc)
                                    <div class="font-bold">{{ $ict->doc_source }} {{ $ict->no_doc }}</div>
                                    <div class="text-small text-muted">Doc: {{ $ict->doc_status ?: 'Open' }}</div>
                                @else
                                    -
                                @endif
                            </td>
                            @endif
                            <td>
                                @if($defect->is_closed)
                                    <span class="status-closed">CLOSED</span>
                                @else
                                    <span class="status-open">OPEN</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(! $isRoom)
        <div class="table-note">Checkpoint descriptions for each Area / Item are listed in Appendix A.</div>
        @endif
        @else
        <div class="remarks-box">No findings recorded.</div>
        @endif

        <div class="closing-block">
            {{-- Remarks --}}
            <div class="section-header">{{ $sectionIndex++ }}. Remarks</div>
            <div class="remarks-box">{{ $audit->remarks ?: 'No remarks.' }}</div>

            {{-- Signatures --}}
            <div class="sig-container">
                <div>
                    <div class="sig-role">Inspected By</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ $audit->inspector_name ?: '' }}&nbsp;</div>
                    <div class="sig-title">Self Audit Inspector</div>
                </div>
                <div>
                    <div class="sig-role">Verified By</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">&nbsp;</div>
                    <div class="sig-title">Line Lead Cabin Maintenance</div>
                </div>
                <div>
                    <div class="sig-role">Approved By</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">&nbsp;</div>
                    <div class="sig-title">Manager Cabin Maintenance</div>
                </div>
            </div>
        </div>

        @if(! $isRoom)
        {{-- Appendix A: Checklist Details --}}
        <div class="attachment-section">
            <div class="section-header" style="margin-top:0;">Appendix A &mdash; Checklist Details</div>
            <div class="table-note" style="margin-bottom:1.5mm;">Checklist No: {{ $audit->checklist_no && $audit->checklist_no !== 'SELF-AUDIT' ? $audit->checklist_no : 'LG-CL-CBM-01' }} &bull; Periode: {{ $audit->periode ?: '-' }}</div>
            <div class="table-scroll">
                <table class="pdf-table checklist-form">
                    <colgroup>
                        <col style="width:6%;">
                        <col>
                        <col style="width:7%;">
                        <col style="width:7%;">
                        <col style="width:7%;">
                        <col style="width:7%;">
                        <col style="width:22%;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th rowspan="2">No</th>
                            <th rowspan="2">Detail Activity</th>
                            <th colspan="4" class="text-center">Implementation</th>
                            <th rowspan="2">Remarks</th>
                        </tr>
                        <tr>
                            <th class="text-center">YES</th>
                            <th class="text-center">NO</th>
                            <th class="text-center">N/A</th>
                            <th class="text-center">NP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($audit->items->groupBy('category_code') as $categoryItems)
                            <tr>
                                <td colspan="7" class="category-row">{{ $categoryItems->first()->category_name }}</td>
                            </tr>
                            @foreach($categoryItems as $item)
                                @php $result = in_array($item->implementation, ['N/A', 'NA'], true) ? 'N/A' : $item->implementation; @endphp
                                <tr>
                                    <td>{{ $item->item_no }}</td>
                                    <td>{{ $item->detail_activity }}</td>
                                    <td class="text-center font-bold">{{ $result === 'SAT' ? '✓' : '' }}</td>
                                    <td class="text-center status-open">{{ $result === 'UN' ? '✓' : '' }}</td>
                                    <td class="text-center font-bold">{{ $result === 'N/A' ? '✓' : '' }}</td>
                                    <td class="text-center font-bold">{{ $result === 'NP' ? '✓' : '' }}</td>
                                    <td>{{ $item->remarks ?: '' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2">Total Score</td>
                            <td class="text-center">{{ $audit->total_sat }}</td>
                            <td class="text-center">{{ $audit->total_un }}</td>
                            <td class="text-center">{{ $audit->total_na }}</td>
                            <td class="text-center">{{ $audit->total_np }}</td>
                            <td>Total published findings: {{ $audit->defects->count() }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="table-note">YES = SAT &bull; NO = UN &bull; N/A = Not Applicable &bull; NP = Not Performed.</div>
        </div>
        @endif

        {{-- Evidence Photos --}}
        @if($photoDefects->isNotEmpty())
        <div class="attachment-section">
            <div class="section-header" style="margin-top:0;">{{ $isRoom ? 'Appendix A' : 'Appendix B' }} &mdash; Evidence Photos</div>
            @foreach($photoDefects as $defect)
            <div class="attachment">
                <div class="attachment-head">
                    {{ $defect->no_finding }} | {{ $isRoom ? ($defect->checkpoint_title ?: 'General Room Area') : ('Area '.$defect->category_code.' Item '.$defect->item_no) }} |
                    <span class="{{ $defect->is_closed ? 'status-closed' : 'status-open' }}">{{ $defect->is_closed ? 'CLOSED' : 'OPEN' }}</span>
                </div>
                <div class="attachment-desc">{{ $defect->defect_description }}</div>
                @if($defect->closing_remarks)
                    <div class="text-small text-muted" style="margin-bottom:2mm;">Closing Remarks: {{ $defect->closing_remarks }}</div>
                @endif
                <div style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:4mm;">
                    <div>
                        <div class="text-small font-bold text-muted" style="margin-bottom:1mm;">OPEN EVIDENCE</div>
                        @if($defect->photo_path)
                            <img src="{{ route('modules.inspection.self-audit.defect-photo', $defect->id, false) }}" alt="Open evidence photo {{ $defect->no_finding }}">
                        @else
                            <div class="text-small text-muted">No open photo attached.</div>
                        @endif
                    </div>
                    <div>
                        <div class="text-small font-bold" style="color:var(--pass); margin-bottom:1mm;">CLOSED EVIDENCE</div>
                        @if($defect->closed_photo_path)
                            <img src="{{ route('modules.inspection.self-audit.defect-photo', ['defect' => $defect->id, 'type' => 'closed'], false) }}" alt="Closed evidence photo {{ $defect->no_finding }}">
                        @else
                            <div class="text-small text-muted">No closed photo attached.</div>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endif

    </div>

</body>
</html>
