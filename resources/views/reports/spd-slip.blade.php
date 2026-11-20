<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Travel (SPD) Slip - {{ $spd->request_no }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            padding: 20px;
            font-size: 12px;
            line-height: 1.45;
        }
        .no-print-bar {
            max-width: 820px;
            margin: 0 auto 16px;
            background: #0f172a;
            color: #ffffff;
            padding: 12px 18px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .btn-bar { display: flex; gap: 8px; }
        .btn-print {
            background: #2563eb;
            color: #ffffff;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            font-size: 12px;
        }
        .btn-back {
            background: #334155;
            color: #ffffff;
            border: none;
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
        }
        .sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 28px 32px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .brand { font-size: 15px; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; color: #0f172a; }
        .doc-title { font-size: 18px; font-weight: 800; color: #0e7490; margin-top: 2px; }
        .meta-right { text-align: right; font-size: 11px; color: #475569; }
        .doc-no {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12px;
            font-weight: 700;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 4px 8px;
            border-radius: 4px;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .status-pill {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            border: 1px solid #cbd5e1;
        }
        .status-approved { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
        .status-pending { background: #fffbeb; color: #b45309; border-color: #fde68a; }
        .section-title {
            background: #f1f5f9;
            border-left: 4px solid #0e7490;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            margin: 16px 0 10px;
        }
        table.info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.info-grid th, table.info-grid td {
            border: 1px solid #cbd5e1;
            padding: 7px 10px;
            text-align: left;
            vertical-align: top;
        }
        table.info-grid th {
            width: 24%;
            background: #f8fafc;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #475569;
        }
        .sig-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 28px;
            padding-top: 14px;
            border-top: 1px dashed #cbd5e1;
        }
        .sig-box { text-align: center; font-size: 11px; }
        .sig-role { font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 52px; }
        .sig-name {
            display: inline-block;
            min-width: 150px;
            border-bottom: 1px solid #0f172a;
            font-weight: 700;
            padding-bottom: 3px;
        }
        .sig-sub { font-size: 10px; color: #64748b; margin-top: 3px; }
        .footer-note { margin-top: 18px; font-size: 10px; color: #64748b; text-align: right; }
        @media print {
            body { background: #ffffff; padding: 0; }
            .no-print-bar { display: none !important; }
            .sheet { border: none; padding: 0; max-width: 100%; }
            @page { size: A4 portrait; margin: 12mm; }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <div>
            <strong>Official Travel Assignment Slip (SPD)</strong> &mdash; Print or Save as PDF
        </div>
        <div class="btn-bar">
            <button type="button" onclick="window.print()" class="btn-print">Print / Save PDF</button>
            <a href="{{ route('modules.spd') }}" class="btn-back">Back to SPD Module</a>
        </div>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <div class="brand">Lion Group · Cluster Cabin Maintenance</div>
                <div class="doc-title">OFFICIAL TRAVEL ORDER (SPD)</div>
                <div style="margin-top:4px;font-size:11px;color:#475569;">
                    Roster Status Code: <strong>{{ $spd->target_code }}</strong>
                    @if($spd->reference_no) &bull; Ref Document: <strong>{{ $spd->reference_no }}</strong> @endif
                </div>
            </div>
            <div class="meta-right">
                <div class="doc-no">{{ $spd->request_no }}</div>
                <div>
                    <span class="status-pill {{ $spd->status === 'approved' ? 'status-approved' : 'status-pending' }}">
                        {{ $spd->statusLabel() }}
                    </span>
                </div>
                <div style="margin-top:4px;">Issued: {{ $spd->requested_at?->format('d M Y H:i') ?? $spd->created_at?->format('d M Y H:i') }}</div>
            </div>
        </div>

        <div class="section-title">1. Personnel Information</div>
        <table class="info-grid">
            <tr>
                <th>Employee Name</th>
                <td><strong>{{ $spd->employee_name }}</strong></td>
                <th>Employee ID</th>
                <td><code>{{ $spd->employee_nik ?: '-' }}</code></td>
            </tr>
            <tr>
                <th>Division</th>
                <td>{{ $divisionName }}</td>
                <th>Home Station</th>
                <td><strong>{{ strtoupper((string) ($spd->station ?: '-')) }}</strong></td>
            </tr>
            <tr>
                <th>Position</th>
                <td>{{ $positionName }}</td>
                <th>Operational Team</th>
                <td>{{ $spd->team ?: '-' }}</td>
            </tr>
        </table>

        <div class="section-title">2. Travel Assignment &amp; Itinerary</div>
        <table class="info-grid">
            <tr>
                <th>Purpose / Title</th>
                <td colspan="3"><strong>{{ $spd->title }}</strong></td>
            </tr>
            <tr>
                <th>Origin Station</th>
                <td><strong>{{ strtoupper((string) ($spd->origin_station ?: $spd->station ?: '-')) }}</strong></td>
                <th>Destination</th>
                <td><strong>{{ $spd->location ?: '-' }}</strong></td>
            </tr>
            <tr>
                <th>Travel Category</th>
                <td>{{ $spd->category ?: '-' }}</td>
                <th>Transport Mode</th>
                <td>{{ $spd->transport_mode ?: '-' }}</td>
            </tr>
            <tr>
                <th>Departure Date</th>
                <td><strong>{{ $spd->start_date->format('d M Y') }}</strong></td>
                <th>Return Date</th>
                <td><strong>{{ $spd->end_date->format('d M Y') }}</strong> ({{ $spd->dayCount() }} day{{ $spd->dayCount() === 1 ? '' : 's' }})</td>
            </tr>
            <tr>
                <th>Roster Sync Status</th>
                <td colspan="3">
                    @if($spd->status === 'approved')
                        Approved &amp; synchronized with Roster ({{ $spd->target_code }}) on {{ $spd->roster_synced_at?->format('d M Y H:i') ?? '-' }}.
                    @else
                        Pending approval (scheduled Roster shifts remain unchanged until approved).
                    @endif
                </td>
            </tr>
            <tr>
                <th>Assignment Notes</th>
                <td colspan="3">{{ $spd->notes ?: '-' }}</td>
            </tr>
        </table>

        <div class="sig-row">
            <div class="sig-box">
                <div class="sig-role">Requested By</div>
                <div class="sig-name">{{ $spd->requester?->name ?? '-' }}</div>
                <div class="sig-sub">{{ $spd->requested_at?->format('d M Y H:i') ?? '' }}</div>
            </div>
            <div class="sig-box">
                <div class="sig-role">Assigned Personnel</div>
                <div class="sig-name">{{ $spd->employee_name }}</div>
                <div class="sig-sub">ID: {{ $spd->employee_nik ?: '-' }}</div>
            </div>
            <div class="sig-box">
                <div class="sig-role">Approved By</div>
                <div class="sig-name">{{ $spd->approver?->name ?? ($spd->status === 'approved' ? 'Approver' : 'Pending') }}</div>
                <div class="sig-sub">{{ $spd->approved_at?->format('d M Y H:i') ?? '' }}</div>
            </div>
        </div>

        <div class="footer-note">
            Printed on {{ $printedAt }} by {{ $printedBy }}
        </div>
    </div>
</body>
</html>

