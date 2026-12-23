<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Repair Order - {{ $project->ro_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #111827;
            background: #f3f4f6;
            margin: 0;
            padding: 18px;
            font-size: 12px;
        }
        .toolbar {
            max-width: 210mm;
            margin: 0 auto 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        .btn {
            border: 1px solid #1f2937;
            background: #111827;
            color: #fff;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-outline {
            background: #fff;
            color: #111827;
        }
        .sheet {
            width: 210mm;
            min-height: 277mm;
            margin: 0 auto;
            background: #fff;
            border: 2px solid #111827;
            padding: 14px 16px;
        }
        .header {
            display: grid;
            grid-template-columns: 1fr auto;
            border-bottom: 2px solid #111827;
            padding-bottom: 10px;
            margin-bottom: 10px;
            gap: 12px;
        }
        .brand-kicker {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .08em;
            color: #374151;
            text-transform: uppercase;
        }
        .brand-title {
            font-size: 20px;
            font-weight: 900;
            margin: 2px 0;
            letter-spacing: -.01em;
        }
        .brand-sub {
            font-size: 10.5px;
            color: #4b5563;
        }
        .doc-meta-box {
            border: 1.5px solid #111827;
            padding: 6px 10px;
            min-width: 225px;
            font-size: 11px;
        }
        .doc-meta-box div {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 2px 0;
            border-bottom: 1px dashed #d1d5db;
        }
        .doc-meta-box div:last-child { border-bottom: 0; }
        .doc-meta-box strong { font-family: monospace; font-size: 12px; }
        .section {
            border: 1.5px solid #111827;
            margin-bottom: 10px;
        }
        .section-title {
            background: #111827;
            color: #fff;
            padding: 4px 8px;
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .06em;
            display: flex;
            justify-content: space-between;
        }
        .grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
        }
        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
        }
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
        }
        .cell {
            padding: 6px 8px;
            border-right: 1px solid #9ca3af;
            border-bottom: 1px solid #9ca3af;
        }
        .cell:last-child { border-right: 0; }
        .no-bt { border-bottom: 0; }
        .lbl {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            color: #4b5563;
            margin-bottom: 3px;
            letter-spacing: .04em;
        }
        .val {
            font-size: 11.5px;
            font-weight: 700;
            color: #111827;
            min-height: 15px;
        }
        .mono { font-family: monospace; }
        .text-box {
            padding: 8px;
            min-height: 62px;
            font-size: 11.5px;
            line-height: 1.45;
            white-space: pre-line;
        }
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: 800;
            border: 1px solid #111827;
            text-transform: uppercase;
        }
        .badge-aog { background: #fee2e2; color: #991b1b; border-color: #991b1b; }
        .badge-urgent { background: #fef3c7; color: #92400e; border-color: #92400e; }
        .badge-ok { background: #d1fae5; color: #065f46; border-color: #065f46; }
        .sig-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            border: 1.5px solid #111827;
            margin-top: 10px;
        }
        .sig-box {
            border-right: 1px solid #111827;
            padding: 8px 10px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 108px;
        }
        .sig-box:last-child { border-right: 0; }
        .sig-role {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            text-align: center;
            border-bottom: 1px solid #d1d5db;
            padding-bottom: 4px;
        }
        .sig-line {
            border-top: 1px solid #111827;
            padding-top: 4px;
            text-align: center;
            font-size: 10.5px;
            font-weight: 700;
        }
        .foot-note {
            margin-top: 10px;
            font-size: 9.5px;
            color: #4b5563;
            display: flex;
            justify-content: space-between;
            border-top: 1px solid #d1d5db;
            padding-top: 6px;
        }
        .notice-strip {
            background: #fef2f2;
            border: 1px solid #991b1b;
            color: #991b1b;
            padding: 5px 8px;
            font-size: 10px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { border: 2px solid #000; width: 100%; min-height: auto; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('modules.specialist') }}" class="btn btn-outline">&larr; Kembali ke Specialist Project</a>
        <div style="display:flex; gap:8px;">
            <a href="{{ route('modules.specialist.us-tag-print', $project->id) }}" class="btn btn-outline">Buka Label Tag U/S</a>
            <button type="button" onclick="window.print()" class="btn">Cetak Form RO</button>
        </div>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <div class="brand-kicker">Cabin Maintenance &bull; Irreg Specialist Workshop</div>
                <div class="brand-title">REPAIR ORDER</div>
                <div class="brand-sub">Form <strong>CBM-IRR-RO-01</strong> &bull; Portal CBM &bull; Lampirkan pada komponen U/S</div>
            </div>
            <div class="doc-meta-box">
                <div><span>RO NUMBER</span><strong>{{ $project->ro_number ?: '-' }}</strong></div>
                <div><span>U/S TAG NO.</span><strong>{{ $project->us_tag_number ?: '-' }}</strong></div>
                <div><span>PORTAL CODE</span><strong>{{ $project->code ?: '-' }}</strong></div>
                <div><span>DATE ISSUED</span><span>{{ ($project->start_date ?? $project->created_at)?->format('d M Y') }}</span></div>
                <div><span>RO STAGE</span><span>{{ $project->roStageLabel() }}</span></div>
            </div>
        </div>

        <div class="notice-strip">
            Komponen U/S wajib ditempeli tag fisik {{ $project->us_tag_number ?: 'U/S TAG' }}, disimpan di rak yang ditentukan, dan dicek harian.
        </div>

        {{-- Section 1: Component & Removal Identity --}}
        <div class="section">
            <div class="section-title">
                <span>1. Component &amp; Removal Identity</span>
                <span class="badge {{ $project->priority === 'AOG' ? 'badge-aog' : ($project->priority === 'URGENT' ? 'badge-urgent' : '') }}" style="background:#fff; color:#111827;">
                    PRIORITY: {{ $project->priority ?: 'NORMAL' }}
                </span>
            </div>
            <div class="grid-4">
                <div class="cell" style="grid-column: span 2;">
                    <div class="lbl">Part Name / Description</div>
                    <div class="val">{{ $project->part_name ?: ($project->title ?: '-') }}</div>
                </div>
                <div class="cell">
                    <div class="lbl">Part Number</div>
                    <div class="val mono">{{ $project->part_number ?: '-' }}</div>
                </div>
                <div class="cell">
                    <div class="lbl">Serial Number</div>
                    <div class="val mono">{{ $project->serial_number ?: '-' }}</div>
                </div>
            </div>
            <div class="grid-4">
                <div class="cell">
                    <div class="lbl">Quantity</div>
                    <div class="val">{{ (int) ($project->quantity ?: 1) }} EA</div>
                </div>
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
            <div class="grid-3">
                <div class="cell no-bt">
                    <div class="lbl">Station / Hangar</div>
                    <div class="val">{{ $project->station ?: '-' }}</div>
                </div>
                <div class="cell no-bt">
                    <div class="lbl">Storage Zone &amp; Rack</div>
                    <div class="val">{{ $project->storage_zone ?: 'Quarantine U/S Rack' }} &mdash; {{ $project->rack_location ?: 'Belum ditentukan' }}</div>
                </div>
                <div class="cell no-bt">
                    <div class="lbl">Removal Reason</div>
                    <div class="val">{{ $project->removal_reason ?: 'Defect / Unserviceable' }}</div>
                </div>
            </div>
        </div>

        {{-- Section 2: Discrepancy & Handover --}}
        <div class="section">
            <div class="section-title">
                <span>2. Discrepancy &amp; Handover</span>
                <span>Tag Fisik: {{ $project->has_physical_label ? 'TERPASANG' : 'BELUM TERPASANG' }}</span>
            </div>
            <div class="text-box" style="border-bottom: 1px solid #9ca3af;">{{ $project->damage_description ?: ($project->description ?: '-') }}</div>
            <div class="grid-3">
                <div class="cell no-bt">
                    <div class="lbl">Diserahkan Oleh</div>
                    <div class="val">{{ $project->handed_over_by ?: '-' }}</div>
                </div>
                <div class="cell no-bt">
                    <div class="lbl">Diterima Oleh</div>
                    <div class="val">{{ $project->received_by ?: ($project->lead ?: '-') }}</div>
                </div>
                <div class="cell no-bt">
                    <div class="lbl">Cek Harian Terakhir</div>
                    <div class="val">
                        {{ $project->last_daily_check_at ? $project->last_daily_check_at->format('d M Y H:i').' · '.$project->last_daily_check_status : 'Belum diverifikasi' }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 3: Workshop Inspection & Repair Action --}}
        <div class="section">
            <div class="section-title">
                <span>3. Inspection &amp; Repair Action</span>
                <span>Progress: {{ (int) ($project->progress ?? 0) }}%</span>
            </div>
            <div class="grid-3" style="border-bottom: 1px solid #9ca3af;">
                <div class="cell no-bt">
                    <div class="lbl">Current Status</div>
                    <div class="val">{{ $project->status ?: '-' }}</div>
                </div>
                <div class="cell no-bt">
                    <div class="lbl">Condition</div>
                    <div class="val">
                        <span class="badge {{ $project->condition === 'SERVICEABLE' ? 'badge-ok' : ($project->condition === 'UNSERVICEABLE' ? 'badge-aog' : '') }}">
                            {{ $project->condition ?: 'UNSERVICEABLE' }}
                        </span>
                    </div>
                </div>
                <div class="cell no-bt">
                    <div class="lbl">Target Completion</div>
                    <div class="val">{{ $project->target_date?->format('d M Y') ?: '-' }}</div>
                </div>
            </div>
            <div class="lbl" style="padding: 6px 8px 0;">Corrective Action / Findings / Material Used</div>
            <div class="text-box" style="min-height: 92px;">{{ $project->repair_action ?: '-' }}</div>
        </div>

        {{-- Section 4: Final Disposition & Serviceable Release --}}
        <div class="section">
            <div class="section-title">
                <span>4. Final Disposition &amp; Internal Release Tag</span>
                <span>Form: CBM-IRR-RO-01</span>
            </div>
            <div class="grid-4">
                <div class="cell no-bt">
                    <div class="lbl">Serviceable Release No.</div>
                    <div class="val mono">{{ $project->release_cert_no ?: '-' }}</div>
                </div>
                <div class="cell no-bt">
                    <div class="lbl">Final Result</div>
                    <div class="val">{{ $project->condition === 'SERVICEABLE' || $project->condition === 'INSTALLED' ? 'SERVICEABLE' : ($project->ro_stage === 'BER_SCRAP' ? 'BER / SCRAP' : 'PENDING') }}</div>
                </div>
                <div class="cell no-bt">
                    <div class="lbl">Installed To A/C / Store</div>
                    <div class="val mono">{{ $project->recipient_reg ?: ($project->asset?->code ?: '-') }}</div>
                </div>
                <div class="cell no-bt">
                    <div class="lbl">Completed Date</div>
                    <div class="val">{{ $project->completed_at?->format('d M Y') ?: '-' }}</div>
                </div>
            </div>
        </div>

        {{-- Section 5: Notes --}}
        <div class="section">
            <div class="section-title"><span>5. Additional Remarks / Tracking History</span></div>
            <div class="text-box" style="min-height: 52px;">{{ $project->description ?: '-' }}</div>
        </div>

        {{-- Signatures --}}
        <div class="sig-grid">
            <div class="sig-box">
                <div class="sig-role">Handed Over By<br>Team Eksekutor</div>
                <div class="sig-line">{{ $project->handed_over_by ?: 'Nama & Tanda Tangan' }}</div>
            </div>
            <div class="sig-box">
                <div class="sig-role">Received / Repaired By<br>Irreg Specialist</div>
                <div class="sig-line">{{ $project->lead ?: ($project->received_by ?: 'Nama & Tanda Tangan') }}</div>
            </div>
            <div class="sig-box">
                <div class="sig-role">Inspected / Released By<br>Inspector / QC</div>
                <div class="sig-line">{{ $project->qc_inspector ?: 'Nama & Stamp / TTD' }}</div>
            </div>
        </div>

        <div class="foot-note">
            <span>CBM-IRR-RO-01 &bull; Rev. 01 &bull; CBM Irreg Specialist</span>
            <span>Dicetak pada: {{ now()->format('d M Y H:i') }} WIB</span>
        </div>
    </div>
</body>
</html>
