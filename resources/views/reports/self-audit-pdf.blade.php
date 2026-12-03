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
            white-space: nowrap;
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

        /* Audit particulars */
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
        .result-badge {
            flex-shrink: 0;
            padding: 1.5mm 3mm;
            border: 1pt solid currentColor;
            font-size: 11pt;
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
            padding: 0.5mm 0 0.5mm 3mm;
            font-size: 8.5pt;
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
        .attachment img {
            display: block;
            width: 80mm;
            height: 60mm;
            object-fit: contain;
            background: #f3f5f8;
            border: 0.5pt solid var(--rule);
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
        $photoDefects = $defects->filter(fn ($defect) => filled($defect->photo_path));
        $sectionIndex = 1;
    @endphp

    {{-- Top Action Bar (Hidden on Print) --}}
    <div class="no-print-bar">
        <div>
            <strong>Self Audit Report Sheet</strong>
        </div>
        <div class="toolbar-actions">
            <button id="btn-print" onclick="window.print()" class="btn-print" disabled>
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
        <table class="info-grid">
            <tr>
                @if($isRoom)
                <td>
                    <span class="info-label">ROOM NAME</span>
                    <span class="info-val is-primary">{{ $audit->room_name ?: '-' }}</span>
                </td>
                <td>
                    <span class="info-label">ROOM LOCATION</span>
                    <span class="info-val">{{ $audit->room_location ?: '-' }}</span>
                </td>
                @else
                <td>
                    <span class="info-label">A/C REGISTRATION</span>
                    <span class="info-val is-primary">{{ $audit->ac_reg ?: '-' }}</span>
                </td>
                <td>
                    <span class="info-label">OPERATOR</span>
                    <span class="info-val">{{ $audit->provider ?: '-' }}</span>
                </td>
                @endif
                <td>
                    <span class="info-label">STATION</span>
                    <span class="info-val">{{ $audit->station ?: '-' }}</span>
                </td>
                <td>
                    <span class="info-label">AUDIT DATE</span>
                    <span class="info-val">{{ $audit->plan_date->format('d F Y') }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="info-label">NO. REC</span>
                    <span class="info-val">{{ $audit->no_rec }}</span>
                </td>
                <td>
                    <span class="info-label">INSP / SVR NO</span>
                    <span class="info-val">{{ $audit->insp_svr_no ?: '-' }}</span>
                </td>
                <td colspan="2">
                    <span class="info-label">PERIODE</span>
                    <span class="info-val">{{ $audit->periode ?: '-' }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <span class="info-label">DIVISION / OBJECTIVITY</span>
                    <span class="info-val">{{ $audit->schedule_type }} / {{ $audit->objectivity }}</span>
                </td>
                <td colspan="2">
                    <span class="info-label">AUDITOR</span>
                    <span class="info-val">{{ $audit->inspector_name ?: '-' }}@if($audit->inspector_id) &bull; {{ $audit->inspector_id }}@endif</span>
                </td>
            </tr>
        </table>

        {{-- Score / Result Banner --}}
        @if($isRoom)
        @php
            $roomResultBadge = $defects->isEmpty() ? 'PASSED' : ($openCount === 0 ? 'RESOLVED' : 'DEFECT FOUND');
        @endphp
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
                            <div class="score-label">Audit Result</div>
                            <div class="score-value">{{ strtoupper($audit->status) }}</div>
                        </div>
                        <div class="result-badge {{ $openCount === 0 ? 'result-pass' : 'result-fail' }}">{{ $roomResultBadge }}</div>
                    </div>
                    <div class="score-caption">Facility and room condition audit recorded via Room Audit Form.</div>
                </td>
                <td>
                    <div class="score-label">Audit Mode</div>
                    <div class="score-count" style="font-size:13pt;">Room Form</div>
                    <div class="score-caption">{{ $audit->checklist_no ?: 'ROOM-FORM' }}</div>
                </td>
                <td>
                    <div class="score-label">Room Findings</div>
                    <div class="score-count">{{ $defects->count() }}</div>
                    <div class="score-caption">{{ $openCount }} Open &bull; {{ $closedCount }} Closed</div>
                </td>
            </tr>
        </table>
        @else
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
                            <div class="score-label">Self Audit Score Rate</div>
                            <div class="score-value">{{ number_format($audit->score, 2) }}%</div>
                        </div>
                        <div class="result-badge {{ $audit->result_label === 'SATISFIED' ? 'result-pass' : 'result-fail' }}">{{ $audit->result_label }}</div>
                    </div>
                    <div class="score-caption">Score Rate equals SAT divided by SAT plus UN. N/A and NP items are excluded.</div>
                </td>
                <td>
                    <div class="score-label">Checkpoints</div>
                    <div class="score-count">{{ $audit->items->count() }}</div>
                    <div class="score-caption">{{ $audit->total_sat }} SAT &bull; {{ $audit->total_un }} UN</div>
                </td>
                <td>
                    <div class="score-label">ICT Findings</div>
                    <div class="score-count">{{ $defects->count() }}</div>
                    <div class="score-caption">{{ $openCount }} Open &bull; {{ $closedCount }} Closed</div>
                </td>
            </tr>
        </table>
        @endif

        @if(! $isRoom)
        {{-- Section 1: Checklist Summary by Area --}}
        <div class="section-header">{{ $sectionIndex++ }}. Checklist Summary by Area</div>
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
        <div class="table-note">SAT = Satisfied &bull; UN = Unsatisfied &bull; N/A = Not Applicable &bull; NP = Not Performed. Item details are in Appendix A.</div>
        @endif

        {{-- Findings List --}}
        <div class="section-header">{{ $sectionIndex++ }}. {{ $isRoom ? 'Room Findings List' : 'ICT Findings List' }}</div>
        @if($defects->isNotEmpty())
        <table class="pdf-table">
            <colgroup>
                <col style="width:27%;">
                <col style="{{ $isRoom ? 'width:18%;' : 'width:9%;' }}">
                <col>
                <col style="width:8%;">
                @if(! $isRoom)
                <col style="width:13%;">
                @endif
                <col style="width:8%;">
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
                        <td class="font-bold" style="white-space:nowrap;">{{ $defect->no_finding }}</td>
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
                <img src="{{ \Illuminate\Support\Facades\Storage::url($defect->photo_path) }}" alt="Evidence photo {{ $defect->no_finding }}">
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
