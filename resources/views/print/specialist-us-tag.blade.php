<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Part Label Tag - {{ $project->us_tag_number }}</title>
    @php
        $isServiceable = in_array($project->condition, ['SERVICEABLE', 'INSTALLED'], true);
        $accent = $isServiceable ? '#047857' : '#b91c1c';
        $accentSoft = $isServiceable ? '#ecfdf5' : '#fef2f2';
        $tagHeader = $isServiceable ? 'SERVICEABLE TAG' : 'UNSERVICEABLE TAG';
        $tagSub = $isServiceable ? 'READY FOR USE' : 'DO NOT INSTALL — QUARANTINE RACK ONLY';
    @endphp
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f3f4f6;
            color: #111827;
        }
        .toolbar {
            max-width: 148mm;
            margin: 0 auto 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        .btn {
            border: 1px solid #111827;
            background: #111827;
            color: #fff;
            padding: 7px 14px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-outline { background: #fff; color: #111827; }
        .tag-card {
            width: 148mm;
            margin: 0 auto;
            background: #fff;
            border: 3px solid {{ $accent }};
            border-radius: 6px;
            overflow: hidden;
        }
        .tag-hole {
            width: 14px;
            height: 14px;
            border: 2px solid #fff;
            border-radius: 999px;
            margin: 0 auto 6px;
        }
        .tag-head {
            background: {{ $accent }};
            color: #fff;
            padding: 10px 14px 12px;
            text-align: center;
        }
        .tag-head h1 {
            margin: 0;
            font-size: 19px;
            font-weight: 900;
            letter-spacing: .04em;
        }
        .tag-head p {
            margin: 4px 0 0;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: .06em;
        }
        .tag-ids {
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: {{ $accentSoft }};
            border-bottom: 2px solid {{ $accent }};
        }
        .tag-ids > div {
            padding: 8px 12px;
            border-right: 1px solid {{ $accent }};
        }
        .tag-ids > div:last-child { border-right: 0; }
        .lbl {
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #4b5563;
            margin-bottom: 2px;
        }
        .val {
            font-size: 13px;
            font-weight: 800;
            color: #111827;
        }
        .mono { font-family: monospace; }
        .row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            border-bottom: 1px solid #d1d5db;
        }
        .row-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            border-bottom: 1px solid #d1d5db;
        }
        .cell {
            padding: 7px 12px;
            border-right: 1px solid #d1d5db;
        }
        .cell:last-child { border-right: 0; }
        .box {
            padding: 8px 12px;
            border-bottom: 1px solid #d1d5db;
            min-height: 56px;
        }
        .foot {
            padding: 8px 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 9.5px;
            color: #4b5563;
            background: #f9fafb;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .tag-card { width: 100%; max-width: 148mm; border-radius: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('modules.specialist') }}" class="btn btn-outline">&larr; Kembali</a>
        <div style="display:flex; gap:8px;">
            <a href="{{ route('modules.specialist.ro-print', $project->id) }}" class="btn btn-outline">Buka Form RO</a>
            <button type="button" onclick="window.print()" class="btn">Cetak Label Tag</button>
        </div>
    </div>

    <div class="tag-card">
        <div class="tag-head">
            <div class="tag-hole"></div>
            <h1>{{ $tagHeader }}</h1>
            <p>{{ $tagSub }}</p>
        </div>

        <div class="tag-ids">
            <div>
                <div class="lbl">U/S Tag Number</div>
                <div class="val mono">{{ $project->us_tag_number ?: '-' }}</div>
            </div>
            <div>
                <div class="lbl">Repair Order No.</div>
                <div class="val mono">{{ $project->ro_number ?: '-' }}</div>
            </div>
        </div>

        <div class="box" style="min-height:44px;">
            <div class="lbl">Part Name / Description</div>
            <div class="val" style="font-size:15px;">{{ $project->part_name ?: ($project->title ?: '-') }}</div>
        </div>

        <div class="row-3">
            <div class="cell">
                <div class="lbl">Part Number</div>
                <div class="val mono">{{ $project->part_number ?: '-' }}</div>
            </div>
            <div class="cell">
                <div class="lbl">Serial Number</div>
                <div class="val mono">{{ $project->serial_number ?: '-' }}</div>
            </div>
            <div class="cell">
                <div class="lbl">Qty</div>
                <div class="val">{{ (int) ($project->quantity ?: 1) }} EA</div>
            </div>
        </div>

        <div class="row-3">
            <div class="cell">
                <div class="lbl">Removed From A/C</div>
                <div class="val mono">{{ $project->donor_reg ?: ($project->reg ?: '-') }}</div>
            </div>
            <div class="cell">
                <div class="lbl">Removal Date</div>
                <div class="val">{{ ($project->removed_date ?? $project->start_date)?->format('d M Y') ?: '-' }}</div>
            </div>
            <div class="cell">
                <div class="lbl">Ref WO / CML / NSRDI</div>
                <div class="val mono">{{ $project->source_doc_ref ?: ($project->wo_number ?: '-') }}</div>
            </div>
        </div>

        <div class="row">
            <div class="cell">
                <div class="lbl">Designated Storage Zone</div>
                <div class="val">{{ $project->storage_zone ?: ($isServiceable ? 'Serviceable Ready Rack' : 'Quarantine U/S Rack') }}</div>
            </div>
            <div class="cell">
                <div class="lbl">Station &amp; Rack Location</div>
                <div class="val">{{ $project->station ?: '-' }} / {{ $project->rack_location ?: 'TBD' }}</div>
            </div>
        </div>

        <div class="box">
            <div class="lbl">{{ $isServiceable ? 'Release Action / Notes' : 'Defect / Reason For Removal' }}</div>
            <div style="font-size:11.5px; line-height:1.4; white-space:pre-line;">{{ $isServiceable ? ($project->repair_action ?: $project->damage_description ?: '-') : ($project->damage_description ?: $project->description ?: '-') }}</div>
        </div>

        <div class="row">
            <div class="cell">
                <div class="lbl">Handed Over By</div>
                <div class="val" style="font-size:11.5px;">{{ $project->handed_over_by ?: '________________' }}</div>
            </div>
            <div class="cell">
                <div class="lbl">Received By</div>
                <div class="val" style="font-size:11.5px;">{{ $project->received_by ?: ($project->lead ?: '________________') }}</div>
            </div>
        </div>

        <div class="foot">
            <span>CBM Irreg Specialist &bull; Portal Code: <strong>{{ $project->code }}</strong></span>
            <span>Printed: {{ now()->format('d M Y H:i') }} WIB</span>
        </div>
    </div>
</body>
</html>
