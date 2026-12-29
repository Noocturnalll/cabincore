<div class="as-root">
    <style>
        /* Helper Subtitle */
        .kd-sub { color: var(--cbm-text-muted); font-size: .74rem; line-height: 1.35; margin-top: .12rem; }

        /* Tabs Navigation */
        .as-tabs {
            display: inline-flex; flex-wrap: wrap; gap: .35rem;
            padding: .3rem; margin-bottom: 1.25rem;
            background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border);
            border-radius: .9rem; box-shadow: 0 1px 2px rgba(0,0,0,.04);
        }
        .as-tab-btn {
            display: inline-flex; align-items: center; gap: .5rem;
            padding: .5rem 1rem; font-weight: 700; font-size: .825rem;
            border-radius: .65rem; border: 1px solid transparent;
            background: transparent; color: var(--cbm-text-muted);
            cursor: pointer; font-family: inherit; transition: all .15s ease;
        }
        .as-tab-btn:hover { background: var(--cbm-nav-hover); color: var(--cbm-text); }
        .as-tab-btn.active {
            background: linear-gradient(135deg, #3b82f6, #6366f1);
            color: #ffffff !important;
            box-shadow: 0 2px 8px rgba(59,130,246,.32);
        }
        .as-tab-badge {
            display: inline-flex; align-items: center; justify-content: center;
            padding: .1rem .48rem; border-radius: 999px;
            font-size: .72rem; font-weight: 800;
            background: rgba(255,255,255,0.22); color: inherit;
        }
        .as-tab-btn:not(.active) .as-tab-badge {
            background: var(--cbm-input-bg);
            border: 1px solid var(--cbm-input-border);
            color: var(--cbm-text-muted);
        }

        /* Executive 4-Card KPI Grid */
        .as-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: .875rem;
            margin-bottom: 1.25rem;
        }
        @media (max-width: 1180px) { .as-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 600px) { .as-kpi-grid { grid-template-columns: 1fr; } }

        .as-kpi-btn {
            cursor: pointer;
            user-select: none;
            min-width: 0;
        }
        .cbm-light .as-kpi-btn:hover {
            box-shadow: 0 6px 1.25rem rgba(30,58,138,.12);
        }
        .as-kpi-btn.is-active {
            box-shadow: 0 0 0 2px var(--cbm-blue), var(--cbm-card-shadow) !important;
        }
        .cbm-kpi-header {
            display: flex; align-items: center; justify-content: space-between;
            gap: .5rem; margin-bottom: .35rem;
        }
        .cbm-kpi-label {
            font-size: .7rem; font-weight: 800; text-transform: uppercase;
            letter-spacing: .06em; color: var(--cbm-text-muted);
        }
        .cbm-kpi-value {
            font-size: 1.65rem; font-weight: 800; line-height: 1.18;
            color: var(--cbm-text); font-variant-numeric: tabular-nums;
            letter-spacing: -.02em;
        }
        .cbm-kpi-value.is-money {
            font-size: clamp(1.18rem, 1.5vw, 1.42rem);
            line-height: 1.38;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .cbm-kpi-sub {
            display: flex; align-items: center; flex-wrap: wrap; gap: .35rem;
            font-size: .74rem; color: var(--cbm-text-muted);
            margin-top: .45rem; font-weight: 500;
        }
        .as-kpi-pill {
            display: inline-flex; align-items: center; gap: .25rem;
            padding: .12rem .5rem; border-radius: 999px;
            font-size: .7rem; font-weight: 700;
            border: 1px solid var(--cbm-card-border);
            background: var(--cbm-input-bg); color: var(--cbm-text-muted);
            cursor: pointer; transition: all .15s ease;
        }
        .as-kpi-pill:hover { border-color: var(--cbm-blue); color: var(--cbm-blue); }
        .as-kpi-pill.on { background: var(--cbm-blue); border-color: var(--cbm-blue); color: #ffffff !important; }

        /* Clean Toolbar & 5-Filter Grid inside Card */
        .as-toolbar {
            display: flex; flex-direction: column; gap: .75rem;
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--cbm-divider);
        }
        .as-toolbar-top {
            display: flex; align-items: center; justify-content: space-between;
            gap: .75rem; flex-wrap: wrap;
        }
        .as-search-group {
            display: flex; align-items: center; gap: .5rem;
            flex: 1 1 20rem; min-width: 0;
        }
        .as-search-group .mod-field-search {
            flex: 1; max-width: none;
        }
        .as-search-group .mod-search-input {
            width: 100%; height: 2.35rem;
        }
        .as-filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(8.75rem, 1fr));
            gap: .5rem;
            width: 100%;
        }
        .as-filter-grid .cbm-select-control,
        .mod-toolbar .cbm-select-control {
            height: 2.35rem; padding-top: .35rem; padding-bottom: .35rem;
            font-size: .8rem; text-overflow: ellipsis;
        }
        .as-filter-grid .cbm-select-control {
            width: 100%;
        }

        /* Compact 1-Line Table Styling */
        .as-code-badge {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: .76rem; font-weight: 700;
            background: rgba(77, 159, 255, 0.12); color: var(--cbm-blue);
            border: 1px solid rgba(77, 159, 255, 0.25);
            padding: .2rem .48rem; border-radius: .4rem; display: inline-block;
        }
        .cbm-light .as-code-badge {
            background: rgba(29, 78, 216, 0.08); color: #1d4ed8;
            border-color: rgba(29, 78, 216, 0.22);
        }
        .as-name-cell {
            max-width: 18rem; min-width: 11rem;
            white-space: normal !important; line-height: 1.35;
        }
        .as-status-row {
            display: inline-flex; align-items: center; gap: .35rem; flex-wrap: nowrap; white-space: nowrap;
        }
        .as-actions-row {
            display: inline-flex; align-items: center; justify-content: flex-end;
            gap: .3rem; flex-wrap: nowrap; white-space: nowrap;
        }
        .as-icon-btn {
            width: 1.95rem; height: 1.95rem; padding: 0;
            justify-content: center; flex-shrink: 0;
        }
        .as-icon-btn-danger { color: #252943 !important; border-color: rgba(239,68,68,.3) !important; }
        .as-icon-btn-danger:hover { background: rgba(239,68,68,.1) !important; border-color: #252943 !important; }

        /* Chips & Badges */
        .as-chip { display: inline-block; text-align: center; padding: .16rem .5rem; border-radius: 999px; font-size: .7rem; font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .as-status-badge { display: inline-flex; align-items: center; gap: .32rem; padding: .18rem .52rem; border-radius: 999px; font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; border: 1px solid transparent; white-space: nowrap; }
        .as-dot { width: 5px; height: 5px; border-radius: 50%; background: currentColor; flex-shrink: 0; }

        /* Dark Mode Badges */
        .as-badge-good    { background: rgba(74,222,128,.15); color: #4ade80; border-color: rgba(74,222,128,.3); }
        .as-badge-repair  { background: rgba(251,191,36,.15); color: #fbbf24; border-color: rgba(251,191,36,.3); }
        .as-badge-bad     { background: rgba(248,113,113,.15); color: #f87171; border-color: rgba(248,113,113,.3); }
        .as-badge-lost    { background: rgba(148,163,184,.15); color: #94a3b8; border-color: rgba(148,163,184,.3); }

        .as-chip-new      { background: rgba(77,159,255,.15); color: #4d9fff; border: 1px solid rgba(77,159,255,.3); }
        .as-chip-second   { background: rgba(192,132,252,.15); color: #c084fc; border: 1px solid rgba(192,132,252,.3); }
        .as-chip-personal { background: rgba(167,139,250,.15); color: #a78bfa; border: 1px solid rgba(167,139,250,.3); }
        .as-chip-public   { background: rgba(251,191,36,.15); color: #fbbf24; border: 1px solid rgba(251,191,36,.3); }
        .as-chip-good     { background: rgba(74,222,128,.15); color: #4ade80; border: 1px solid rgba(74,222,128,.3); }

        .as-badge-done    { background: rgba(74,222,128,.15); color: #4ade80; border-color: rgba(74,222,128,.3); }
        .as-badge-partial { background: rgba(251,191,36,.15); color: #fbbf24; border-color: rgba(251,191,36,.3); }
        .as-badge-pending { background: rgba(77,159,255,.15); color: #4d9fff; border-color: rgba(77,159,255,.3); }

        /* Light Mode Badges */
        .cbm-light .as-badge-good    { background: rgba(22,163,74,.10); color: #15803d; border-color: rgba(22,163,74,.25); }
        .cbm-light .as-badge-repair  { background: rgba(217,119,6,.10); color: #b45309; border-color: rgba(217,119,6,.25); }
        .cbm-light .as-badge-bad     { background: rgba(220,38,38,.10); color: #252943; border-color: rgba(220,38,38,.25); }
        .cbm-light .as-badge-lost    { background: rgba(100,116,139,.12); color: #475569; border-color: rgba(100,116,139,.25); }

        .cbm-light .as-chip-new      { background: rgba(29,78,216,.10); color: #1d4ed8; border-color: rgba(29,78,216,.25); }
        .cbm-light .as-chip-second   { background: rgba(124,58,237,.10); color: #6d28d9; border-color: rgba(124,58,237,.25); }
        .cbm-light .as-chip-personal { background: rgba(124,58,237,.10); color: #6d28d9; border-color: rgba(124,58,237,.25); }
        .cbm-light .as-chip-public   { background: rgba(217,119,6,.10); color: #b45309; border-color: rgba(217,119,6,.25); }
        .cbm-light .as-chip-good     { background: rgba(22,163,74,.10); color: #15803d; border-color: rgba(22,163,74,.25); }

        .cbm-light .as-badge-done    { background: rgba(22,163,74,.10); color: #15803d; border-color: rgba(22,163,74,.25); }
        .cbm-light .as-badge-partial { background: rgba(217,119,6,.10); color: #b45309; border-color: rgba(217,119,6,.25); }
        .cbm-light .as-badge-pending { background: rgba(29,78,216,.10); color: #1d4ed8; border-color: rgba(29,78,216,.25); }

        /* Detail Card Dialog & Print Layout */
        .as-detail-stack { display: flex; flex-direction: column; gap: .875rem; }
        .as-detail-card {
            background: var(--cbm-input-bg);
            border: 1px solid var(--cbm-card-border);
            border-radius: .9rem;
            padding: .95rem 1.1rem;
        }
        .cbm-light .as-detail-card { background: #f8fafc; border-color: #e2e8f0; }
        .as-detail-card-hero {
            display: flex; align-items: center; justify-content: space-between;
            gap: 1rem; flex-wrap: wrap;
            background: rgba(59,130,246,.06);
            border-color: rgba(59,130,246,.24);
        }
        .cbm-light .as-detail-card-hero { background: #eff6ff; border-color: #bfdbfe; }
        .as-detail-card-head {
            display: flex; align-items: center; justify-content: space-between;
            gap: .5rem; padding-bottom: .55rem; margin-bottom: .75rem;
            border-bottom: 1px solid var(--cbm-divider);
        }
        .as-detail-card-title {
            font-size: .72rem; font-weight: 800; text-transform: uppercase;
            letter-spacing: .06em; color: var(--cbm-blue);
        }
        .as-kv-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .65rem .9rem; }
        .as-kv-item { min-width: 0; }
        .as-kv-item.full { grid-column: 1 / -1; }
        .as-kv-lbl { font-size: .7rem; font-weight: 600; color: var(--cbm-text-muted); }
        .as-kv-val { font-size: .84rem; font-weight: 700; color: var(--cbm-text); margin-top: .12rem; word-break: break-word; }
        .cbm-light .as-kv-val { color: #0f172a; }
        .as-mini-table-wrap { overflow-x: auto; border: 1px solid var(--cbm-divider); border-radius: .65rem; background: var(--cbm-card-bg); }
        .cbm-light .as-mini-table-wrap { background: #ffffff; border-color: #e2e8f0; }
        .as-mini-table { width: 100%; border-collapse: collapse; font-size: .8rem; }
        .as-mini-table th {
            text-align: left; padding: .5rem .65rem; font-size: .68rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: .04em; color: var(--cbm-text-muted);
            background: var(--cbm-nav-hover); border-bottom: 1px solid var(--cbm-divider); white-space: nowrap;
        }
        .as-mini-table td { padding: .55rem .65rem; border-bottom: 1px solid var(--cbm-divider); color: var(--cbm-text); vertical-align: middle; }
        .as-mini-table tbody tr:last-child td { border-bottom: none; }
        .as-maint-item {
            padding: .75rem .85rem; border-radius: .65rem;
            background: var(--cbm-card-bg); border: 1px solid var(--cbm-divider);
        }
        .cbm-light .as-maint-item { background: #ffffff; border-color: #e2e8f0; }
        .as-print-only { display: none; }

        /* Brand & QR Framing */
        .as-modal-logo {
            width: 2.5rem; height: 2.5rem; padding: .25rem;
            border-radius: .65rem; background: #ffffff;
            border: 1px solid var(--cbm-card-border);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .as-modal-logo img { width: 100%; height: 100%; object-fit: contain; display: block; }
        .as-doc-brand { display: flex; align-items: center; gap: .75rem; }
        .as-doc-logo { width: 3rem; height: 3rem; object-fit: contain; flex-shrink: 0; }
        .as-qr-card {
            background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: .65rem;
            padding: .5rem; display: inline-flex; flex-direction: column; align-items: center;
            flex-shrink: 0;
        }
        .as-qr-img {
            display: block; width: 184px; height: 184px;
            aspect-ratio: 1 / 1; object-fit: contain;
            image-rendering: pixelated; background: #ffffff; flex-shrink: 0;
        }
        .as-qr-img-sticker {
            width: 164px; height: 164px;
        }
        .as-qr-brand {
            display: inline-flex; align-items: center; justify-content: center; gap: .28rem;
            margin-top: .25rem; padding-top: .25rem; width: 100%;
            border-top: 1px dashed #cbd5e1;
            font-size: .58rem; font-weight: 800; color: #0f172a; letter-spacing: .04em;
        }
        .as-qr-brand img { width: 13px; height: 13px; object-fit: contain; display: block; flex-shrink: 0; }

        /* Print Header & Signatures */
        .as-doc-header { display: flex; justify-content: space-between; align-items: center; padding-bottom: 1rem; border-bottom: 2px solid #000; margin-bottom: 1rem; gap: 1rem; }
        .as-doc-title { font-size: 1.1rem; font-weight: 800; text-transform: uppercase; color: #000; }
        .as-doc-sub { font-size: .8rem; color: #333; margin-top: .15rem; }
        .as-doc-no { text-align: right; font-family: monospace; font-size: .85rem; font-weight: 700; color: #000; }
        .as-doc-signatures { margin-top: 1.5rem; padding-top: 1rem; border-top: 1px dashed #94a3b8; display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; text-align: center; }
        .as-sig-col { display: flex; flex-direction: column; align-items: center; }
        .as-sig-line { height: 4rem; width: 80%; border-bottom: 1px solid #94a3b8; margin: 0 auto 0.5rem; }
        .as-print-only,
        .as-print-only.as-doc-header,
        .as-print-only.as-doc-signatures { display: none !important; }

        .as-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem 1rem; }
        .as-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem 1rem; }
        .as-grid-4 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem 1rem; }
        .as-pick { display: block; width: 100%; text-align: left; padding: .45rem .65rem; border: 0; border-bottom: 1px solid var(--cbm-divider); background: transparent; color: var(--cbm-text); cursor: pointer; }
        .as-pick:hover { background: var(--cbm-nav-hover); }

        /* Camera Scanner Viewfinder */
        .as-scanner-viewport { position: relative; width: 100%; max-width: 24rem; margin: 0 auto; aspect-ratio: 4/3; background: #000000; border-radius: .85rem; overflow: hidden; display: flex; align-items: center; justify-content: center; }
        .as-scanner-video { width: 100%; height: 100%; object-fit: cover; }
        .as-scanner-frame { position: absolute; inset: 1.5rem; border: 2px solid rgba(255,255,255,0.4); border-radius: .75rem; pointer-events: none; }
        .as-scanner-frame::before { content: ''; position: absolute; inset: -4px; border: 3px solid #3b82f6; border-radius: .85rem; clip-path: polygon(0 0, 25% 0, 25% 4px, 4px 4px, 4px 25%, 0 25%, 0 75%, 4px 75%, 4px 96%, 25% 96%, 25% 100%, 0 100%, 0 75%, 100% 75%, 100% 100%, 75% 100%, 75% 96%, 96% 96%, 96% 75%, 100% 75%, 100% 25%, 96% 25%, 96% 4px, 75% 4px, 75% 0, 100% 0, 100% 25%); }
        .as-scanner-laser { position: absolute; left: 1rem; right: 1rem; height: 3px; background: linear-gradient(90deg, transparent, #252943, transparent); box-shadow: 0 0 12px #252943; animation: as-laser-sweep 2s ease-in-out infinite alternate; pointer-events: none; }
        @keyframes as-laser-sweep { from { top: 2rem; } to { top: calc(100% - 2rem); } }

        @media (max-width: 680px) {
            .as-grid-2, .as-grid-3, .as-grid-4 { grid-template-columns: 1fr; }
            .as-kv-grid { grid-template-columns: 1fr; }
            .as-doc-header { flex-direction: column; gap: .75rem; }
            .as-doc-no { text-align: left; }
            .as-doc-signatures { grid-template-columns: 1fr; gap: 1.25rem; }
            .as-detail-card-hero > div { flex-wrap: wrap; }
            .as-sticker-row { flex-direction: column; align-items: flex-start !important; }
        }

        /* =========================================================================
           PRINT STYLING FOR OFFICIAL CORPORATE A4 DOCUMENTS
           ========================================================================= */
        @media print {
            body, html {
                background: #ffffff !important;
                color: #000000 !important;
                font-family: Arial, Helvetica, sans-serif !important;
            }
            .cbm-sidebar,
            .cbm-topbar,
            .mod-header,
            .as-tabs,
            .as-kpi-grid,
            .mod-card,
            .as-no-print,
            footer {
                display: none !important;
            }
            .as-print-only { display: block !important; }
            .as-print-only.as-doc-header { display: flex !important; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            #as-printable-sticker { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .as-print-only.as-doc-signatures { display: grid !important; }
            .cbm-modal-overlay {
                position: static !important;
                background: transparent !important;
                padding: 0 !important;
                display: block !important;
                overflow: visible !important;
            }
            .cbm-modal-panel {
                position: static !important;
                max-width: 100% !important;
                max-height: none !important;
                overflow: visible !important;
                width: 100% !important;
                background: #ffffff !important;
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                display: block !important;
            }
            .cbm-modal-body {
                padding: 0 !important;
                overflow: visible !important;
                max-height: none !important;
                background: #ffffff !important;
            }
            .as-detail-card, .as-detail-card-hero, .as-maint-item, .as-mini-table-wrap {
                background: #ffffff !important;
                color: #000000 !important;
                border: 1px solid #cbd5e1 !important;
                box-shadow: none !important;
                break-inside: avoid;
            }
            .as-detail-card-title { color: #000000 !important; }
            .as-kv-lbl { color: #475569 !important; }
            .as-kv-val { color: #000000 !important; }
            .as-chip, .as-status-badge, .as-code-badge {
                border: 1px solid #000000 !important;
                background: transparent !important;
                color: #000000 !important;
            }
            .as-doc-signatures { border-top: 1.5px dashed #000000 !important; }
            .as-sig-line { border-bottom: 1.5px solid #000000 !important; }
        }
    </style>

    {{-- Page Header with Primary Actions --}}
    <x-master.page-header
        title="Asset Data"
        subtitle="Daftar inventaris aset & pengajuan barang CBM"
        accent="blue"
        eyebrow="Supporting"
    >
        <button type="button" wire:click="openScanner" class="mod-btn-outline" style="color:var(--cbm-blue);border-color:rgba(59,130,246,.45);" title="Scan QR Code / Barcode">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2m10 0h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M7 12h10"/></svg>
            Scan QR
        </button>

        @if($canManage)
            <button type="button" wire:click="syncInitialAssets" wire:loading.attr="disabled" wire:target="syncInitialAssets" class="mod-btn-outline" title="Tarik data master aset dan pengajuan bawaan sistem">
                <span wire:loading.remove wire:target="syncInitialAssets">Sync Data Asset</span>
                <span wire:loading wire:target="syncInitialAssets">Menarik Data...</span>
            </button>
        @endif

        @if($activeTab === 'inventory')
            <button type="button" wire:click="exportAssets" class="mod-btn-outline" title="Download Excel">
                <svg xmlns="http://www.w3.org/2000/svg" style="color:var(--cbm-green);" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export Excel
            </button>
            @if($canManage)
                <button type="button" wire:click="openImportAsset" class="mod-btn-outline" title="Upload Excel">
                    <svg xmlns="http://www.w3.org/2000/svg" style="color:var(--cbm-blue);" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Import Excel
                </button>
                <button type="button" wire:click="openCreate" class="mod-btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/></svg>
                    Tambah Aset
                </button>
            @endif
        @else
            <button type="button" wire:click="exportRequests" class="mod-btn-outline" title="Download Excel">
                <svg xmlns="http://www.w3.org/2000/svg" style="color:var(--cbm-green);" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export Excel
            </button>
            @if($canManage)
                <button type="button" wire:click="openImportRequest" class="mod-btn-outline" title="Upload Excel">
                    <svg xmlns="http://www.w3.org/2000/svg" style="color:var(--cbm-blue);" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Import Excel
                </button>
                <button type="button" wire:click="openCreateRequest" class="mod-btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/></svg>
                    Buat Pengajuan
                </button>
            @endif
        @endif
    </x-master.page-header>

    <x-flash />

    {{-- Tabs Navigation --}}
    <div class="as-tabs" role="tablist">
        <button type="button" wire:click="switchTab('inventory')" class="as-tab-btn {{ $activeTab === 'inventory' ? 'active' : '' }}" role="tab" aria-selected="{{ $activeTab === 'inventory' ? 'true' : 'false' }}">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
            <span>Database Inventaris Aset</span>
            <span class="as-tab-badge">{{ number_format($totalAssets) }}</span>
        </button>
        <button type="button" wire:click="switchTab('requests')" class="as-tab-btn {{ $activeTab === 'requests' ? 'active' : '' }}" role="tab" aria-selected="{{ $activeTab === 'requests' ? 'true' : 'false' }}">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
            <span>Pengajuan Aset General</span>
            <span class="as-tab-badge">{{ number_format($totalRequests) }}</span>
        </button>
    </div>

    {{-- ========================================================================= --}}
    {{-- TAB 1: DATABASE INVENTARIS ASET --}}
    {{-- ========================================================================= --}}
    @if($activeTab === 'inventory')
        {{-- Balanced 4-Card KPI Summary --}}
        <div class="as-kpi-grid">
            <div class="cbm-kpi-card cbm-kpi-blue as-kpi-btn {{ !$conditionFilter && !$itemStateFilter && !$userTypeFilter ? 'is-active' : '' }}" wire:click="resetFilters" title="Tampilkan semua aset">
                <div>
                    <div class="cbm-kpi-header">
                        <span class="cbm-kpi-label">Total Inventaris</span>
                        <div class="cbm-kpi-icon-badge" style="background:rgba(59,130,246,.14);color:var(--cbm-blue);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
                        </div>
                    </div>
                    <div class="cbm-kpi-value">{{ number_format($totalAssets) }}</div>
                </div>
                <div class="cbm-kpi-sub">
                    <button type="button" wire:click.stop="quickFilterState('NEW')" class="as-kpi-pill {{ $itemStateFilter === 'NEW' ? 'on' : '' }}" title="Filter unit NEW">
                        New: {{ number_format($totalStateNew) }}
                    </button>
                    <button type="button" wire:click.stop="quickFilterState('SECOND')" class="as-kpi-pill {{ $itemStateFilter === 'SECOND' ? 'on' : '' }}" title="Filter unit SECOND">
                        Second: {{ number_format($totalStateSecond) }}
                    </button>
                </div>
            </div>

            <div class="cbm-kpi-card cbm-kpi-green as-kpi-btn {{ $conditionFilter === 'GOOD' ? 'is-active' : '' }}" wire:click="quickFilterCondition('GOOD')" title="Filter kondisi GOOD">
                <div>
                    <div class="cbm-kpi-header">
                        <span class="cbm-kpi-label">Condition: Good</span>
                        <div class="cbm-kpi-icon-badge" style="background:rgba(16,185,129,.14);color:var(--cbm-green);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                        </div>
                    </div>
                    <div class="cbm-kpi-value" style="color:var(--cbm-green);">{{ number_format($totalConditionGood) }}</div>
                </div>
                <div class="cbm-kpi-sub">Siap pakai</div>
            </div>

            <div class="cbm-kpi-card {{ $totalConditionBad > 0 ? 'cbm-kpi-red' : 'cbm-kpi-orange' }} as-kpi-btn {{ in_array($conditionFilter, ['UNDER REPAIR', 'BAD']) ? 'is-active' : '' }}" wire:click="quickFilterCondition('UNDER REPAIR')" title="Filter unit perlu perbaikan">
                <div>
                    <div class="cbm-kpi-header">
                        <span class="cbm-kpi-label">Perbaikan &amp; Rusak</span>
                        <div class="cbm-kpi-icon-badge" style="background:rgba(245,158,11,.14);color:var(--cbm-yellow);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>
                        </div>
                    </div>
                    <div class="cbm-kpi-value" style="color:{{ ($totalConditionRepair + $totalConditionBad) > 0 ? 'var(--cbm-yellow)' : 'var(--cbm-text)' }};">
                        {{ number_format($totalConditionRepair + $totalConditionBad) }}
                    </div>
                </div>
                <div class="cbm-kpi-sub">
                    <button type="button" wire:click.stop="quickFilterCondition('UNDER REPAIR')" class="as-kpi-pill {{ $conditionFilter === 'UNDER REPAIR' ? 'on' : '' }}">
                        Servis: {{ number_format($totalConditionRepair) }}
                    </button>
                    <button type="button" wire:click.stop="quickFilterCondition('BAD')" class="as-kpi-pill {{ $conditionFilter === 'BAD' ? 'on' : '' }}">
                        Rusak/Hilang: {{ number_format($totalConditionBad) }}
                    </button>
                </div>
            </div>

            <div class="cbm-kpi-card cbm-kpi-purple as-kpi-btn {{ in_array($userTypeFilter, ['PERSONAL', 'PUBLIC']) ? 'is-active' : '' }}" wire:click="quickFilterUserType('PERSONAL')" title="Distribusi pemakai aset">
                <div>
                    <div class="cbm-kpi-header">
                        <span class="cbm-kpi-label">Tipe Pemakai</span>
                        <div class="cbm-kpi-icon-badge" style="background:rgba(139,92,246,.14);color:var(--cbm-purple);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                        </div>
                    </div>
                    <div class="cbm-kpi-value" style="color:var(--cbm-purple);">{{ number_format($totalPersonal) }} <span style="font-size:1.05rem;font-weight:700;color:var(--cbm-text-muted);">/ {{ number_format($totalPublic) }}</span></div>
                </div>
                <div class="cbm-kpi-sub">
                    <button type="button" wire:click.stop="quickFilterUserType('PERSONAL')" class="as-kpi-pill {{ $userTypeFilter === 'PERSONAL' ? 'on' : '' }}" title="Filter aset Personal">
                        Personal: {{ number_format($totalPersonal) }}
                    </button>
                    <button type="button" wire:click.stop="quickFilterUserType('PUBLIC')" class="as-kpi-pill {{ $userTypeFilter === 'PUBLIC' ? 'on' : '' }}" title="Filter aset Public">
                        Public: {{ number_format($totalPublic) }}
                    </button>
                </div>
            </div>
        </div>

        {{-- Unified Card Container: Filter Toolbar + Data Table --}}
        <div class="mod-card mod-card-accent-blue">
            <div class="as-toolbar">
                <div class="as-toolbar-top">
                    <div class="as-search-group">
                        <div class="mod-field mod-field-search">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                            <input
                                type="search"
                                wire:model.live.debounce.300ms="search"
                                placeholder="Cari kode, nama barang, tipe, brand, pemegang, atau ruangan..."
                                aria-label="Cari aset"
                                class="mod-search-input"
                            >
                            @if($search)
                                <button type="button" wire:click="$set('search', '')" class="mod-clear-btn" aria-label="Hapus pencarian">&times;</button>
                            @endif
                        </div>
                        <button type="button" wire:click="openScanner" class="mod-action-btn" style="height:2.35rem;color:var(--cbm-blue);border-color:rgba(59,130,246,.35);" title="Scan QR / Barcode">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path><circle cx="12" cy="13" r="4"></circle></svg>
                            <span>Scan</span>
                        </button>
                    </div>

                    <div class="mod-meta">
                        @if($search || $conditionFilter || $itemStateFilter || $userTypeFilter || $categoryFilter || $stationFilter)
                            <button type="button" wire:click="resetFilters" class="mod-action-btn" style="color:var(--cbm-red, #f87171);border-color:rgba(248,113,113,.35);" title="Reset semua filter">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                Reset Filter
                            </button>
                        @endif
                        <span class="mod-record-count">{{ number_format($assets->total()) }} aset</span>
                    </div>
                </div>

                {{-- Equal 5-Column Filter Row --}}
                <div class="as-filter-grid">
                    <select wire:model.live="conditionFilter" class="cbm-select-control" aria-label="Filter Kondisi">
                        <option value="">Semua Kondisi</option>
                        @foreach(app(\App\Services\Master\MasterSettings::class)->options('asset_condition', ['GOOD' => 'Good', 'UNDER REPAIR' => 'Under Repair', 'BAD' => 'Bad', 'LOST' => 'Lost']) as $acCode => $acLabel)
                            <option value="{{ $acCode }}">{{ $acLabel }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="itemStateFilter" class="cbm-select-control" aria-label="Filter Status Barang">
                        <option value="">Semua Status</option>
                        <option value="NEW">New</option>
                        <option value="SECOND">Second</option>
                    </select>
                    <select wire:model.live="userTypeFilter" class="cbm-select-control" aria-label="Filter Tipe Pemakai">
                        <option value="">Semua Pemakai</option>
                        <option value="PERSONAL">Personal</option>
                        <option value="PUBLIC">Public</option>
                    </select>
                    <select wire:model.live="categoryFilter" class="cbm-select-control" aria-label="Filter Kategori">
                        <option value="">Semua Kategori</option>
                        @foreach(app(\App\Services\Master\MasterSettings::class)->options('asset_category', ['IT' => 'IT', 'TOOLS' => 'Tools & GSE', 'GENERAL' => 'General']) as $catCode => $catLabel)
                            <option value="{{ $catCode }}">{{ $catLabel }}</option>
                        @endforeach
                    </select>
                    @if($stations->isNotEmpty())
                        <select wire:model.live="stationFilter" class="cbm-select-control" aria-label="Filter Station">
                            <option value="">Semua Station</option>
                            @foreach($stations as $stn)
                                <option value="{{ $stn }}">{{ $stn }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
            </div>

            <div class="mod-table-wrap mcard-desktop-table">
                @if($assets->isEmpty())
                    <div class="mod-empty">
                        <div class="mod-empty-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                        </div>
                        <div class="mod-empty-title">Belum ada data aset</div>
                        <div class="mod-empty-sub">{{ $canManage ? 'Klik "+ Tambah Aset" atau "Import Excel" untuk mengisi data.' : 'Data belum tersedia.' }}</div>
                    </div>
                @else
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>Kode / Barcode</th>
                                <th>Aset &amp; Spesifikasi</th>
                                <th>Status &amp; Kondisi</th>
                                <th>Pemegang</th>
                                <th>Ruangan &amp; Lokasi</th>
                                <th style="text-align:right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($assets as $a)
                                @php
                                    $cond = strtoupper($a->condition ?? 'GOOD');
                                    $isGood = in_array($cond, ['GOOD', 'BAIK']);
                                    $isRepair = in_array($cond, ['UNDER REPAIR', 'PERBAIKAN']);
                                    $isBad = in_array($cond, ['BAD', 'RUSAK']);
                                    $badgeClass = $isGood ? 'as-badge-good' : ($isRepair ? 'as-badge-repair' : ($isBad ? 'as-badge-bad' : 'as-badge-lost'));
                                    $isNew = strtoupper($a->item_state ?? 'NEW') === 'NEW';
                                    $isPersonal = $a->user_type === 'PERSONAL';
                                    $specParts = collect([$a->type, $a->brand, $a->color, $a->year])
                                        ->filter(fn ($v) => filled($v) && trim((string) $v) !== '-')
                                        ->implode(' · ');
                                @endphp
                                <tr wire:key="ast-row-{{ $a->id }}">
                                    <td>
                                        <span class="as-code-badge">{{ $a->barcode ?: $a->code }}</span>
                                        @if($a->code && $a->barcode && $a->code !== $a->barcode)
                                            <div class="kd-sub">{{ $a->code }}</div>
                                        @endif
                                    </td>
                                    <td class="as-name-cell">
                                        <strong style="color:var(--cbm-text);">{{ $a->name }}</strong>
                                        @if($specParts)
                                            <div class="kd-sub" style="font-weight:600;">{{ $specParts }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="as-status-row">
                                            <span class="as-chip {{ $isNew ? 'as-chip-new' : 'as-chip-second' }}" title="Status: {{ $isNew ? 'Baru' : 'Bekas' }}">
                                                {{ $a->item_state ?: 'NEW' }}
                                            </span>
                                            @if($canManage)
                                                <button type="button" wire:click="openUpdateCondition({{ $a->id }})" class="as-status-badge {{ $badgeClass }}" style="cursor:pointer;" title="Ubah kondisi">
                                                    <span class="as-dot"></span>
                                                    {{ $a->condition }}
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="opacity:.75;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                </button>
                                            @else
                                                <span class="as-status-badge {{ $badgeClass }}">
                                                    <span class="as-dot"></span>
                                                    {{ $a->condition }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:.4rem;">
                                            <strong>{{ $a->pic_name ?: ($a->station ?: '-') }}</strong>
                                            <span class="as-chip {{ $isPersonal ? 'as-chip-personal' : 'as-chip-public' }}" style="font-size:.65rem;padding:.1rem .4rem;">
                                                {{ $a->user_type }}
                                            </span>
                                        </div>
                                        @if($a->pic_id_number)
                                            <div class="kd-sub">ID: {{ $a->pic_id_number }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $locMeta = collect([$a->room_code, $a->station])->filter()->implode(' · ');
                                        @endphp
                                        @if($a->room_name)
                                            <div>{{ $a->room_name }}</div>
                                            @if($locMeta)
                                                <div class="kd-sub">{{ $locMeta }}</div>
                                            @endif
                                        @else
                                            <span class="kd-sub">{{ $a->station ?: '-' }}</span>
                                        @endif
                                    </td>
                                    <td style="text-align:right;">
                                        <div class="as-actions-row">
                                            <button type="button" wire:click="showDetail({{ $a->id }})" class="mod-action-btn" title="Lihat detail aset">
                                                Detail
                                            </button>
                                            <button type="button" wire:click="openSticker({{ $a->id }})" class="mod-action-btn as-icon-btn" style="color:var(--cbm-blue);border-color:rgba(59,130,246,.35);" title="Cetak stiker QR" aria-label="QR Stiker">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><path d="M14 14h3v3h-3z"></path><path d="M17 17h4v4h-4z"></path><path d="M14 20h1"></path><path d="M20 14h1"></path></svg>
                                            </button>
                                            @if($canAssign)
                                                <button type="button" wire:click="openLend({{ $a->id }})" class="mod-action-btn as-icon-btn" title="Serah terima aset" aria-label="Serah Terima">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                                                </button>
                                            @endif
                                            @if($canManage)
                                                <button type="button" wire:click="edit({{ $a->id }})" class="mod-action-btn as-icon-btn" title="Edit aset" aria-label="Edit">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                </button>
                                                <button type="button" wire:click="delete({{ $a->id }})" wire:confirm="Hapus aset '{{ $a->name }}' kode {{ $a->code }} dari inventaris?" class="mod-action-btn as-icon-btn as-icon-btn-danger" title="Hapus aset" aria-label="Hapus">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            <div class="mcard-mobile-list" aria-label="Daftar kartu inventaris aset">
                @if($assets->isEmpty())
                    <div class="mcard-empty">
                        <div class="mod-empty-title">Belum ada data aset</div>
                        <div class="mod-empty-sub">{{ $canManage ? 'Klik Tambah Aset atau Import Excel untuk mengisi data.' : 'Data belum tersedia.' }}</div>
                    </div>
                @else
                    @foreach($assets as $a)
                        @php
                            $cond = strtoupper($a->condition ?? 'GOOD');
                            $isGood = in_array($cond, ['GOOD', 'BAIK']);
                            $isRepair = in_array($cond, ['UNDER REPAIR', 'PERBAIKAN']);
                            $isBad = in_array($cond, ['BAD', 'RUSAK']);
                            $badgeClass = $isGood ? 'as-badge-good' : ($isRepair ? 'as-badge-repair' : ($isBad ? 'as-badge-bad' : 'as-badge-lost'));
                            $isNew = strtoupper($a->item_state ?? 'NEW') === 'NEW';
                            $isPersonal = $a->user_type === 'PERSONAL';
                            $specParts = collect([$a->type, $a->brand, $a->color, $a->year])
                                ->filter(fn ($v) => filled($v) && trim((string) $v) !== '-')
                                ->implode(' · ');
                            $locMeta = collect([$a->room_code, $a->station])->filter()->implode(' · ');
                        @endphp
                        <x-mobile.card wire:key="ast-card-{{ $a->id }}">
                            <x-slot:eyebrow>
                                <span class="as-code-badge">{{ $a->barcode ?: $a->code }}</span>
                                @if($a->code && $a->barcode && $a->code !== $a->barcode)
                                    <span>{{ $a->code }}</span>
                                @endif
                                <span class="as-chip {{ $isNew ? 'as-chip-new' : 'as-chip-second' }}">{{ $a->item_state ?: 'NEW' }}</span>
                            </x-slot:eyebrow>

                            <x-slot:title>{{ $a->name }}</x-slot:title>

                            @if($specParts)
                                <x-slot:subtitle>{{ $specParts }}</x-slot:subtitle>
                            @endif

                            <x-slot:badge>
                                <span class="as-status-badge {{ $badgeClass }}">
                                    <span class="as-dot"></span>
                                    {{ $a->condition }}
                                </span>
                            </x-slot:badge>

                            <x-slot:summary>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Pemegang</span>
                                    <span class="mcard-stat-v">{{ $a->pic_name ?: ($a->station ?: '-') }}</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Ruangan</span>
                                    <span class="mcard-stat-v">{{ $a->room_name ?: ($a->station ?: '-') }}</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Tipe</span>
                                    <span class="mcard-stat-v">{{ $a->user_type ?: '-' }}</span>
                                </div>
                            </x-slot:summary>

                            <x-slot:quickActions>
                                <button type="button" wire:click="showDetail({{ $a->id }})" class="mod-action-btn">Detail</button>
                                <button type="button" wire:click="openSticker({{ $a->id }})" class="mod-action-btn">QR Stiker</button>
                            </x-slot:quickActions>

                            <dl class="mcard-dl">
                                <div class="mcard-kv">
                                    <dt class="mcard-k">Kode</dt>
                                    <dd class="mcard-v">{{ $a->code ?: ($a->barcode ?: '-') }}</dd>
                                </div>
                                <div class="mcard-kv">
                                    <dt class="mcard-k">Kondisi</dt>
                                    <dd class="mcard-v">
                                        @if($canManage)
                                            <button type="button" wire:click="openUpdateCondition({{ $a->id }})" class="as-status-badge {{ $badgeClass }}" style="cursor:pointer;">
                                                <span class="as-dot"></span>
                                                {{ $a->condition }}
                                            </button>
                                        @else
                                            {{ $a->condition }}
                                        @endif
                                    </dd>
                                </div>
                                <div class="mcard-kv">
                                    <dt class="mcard-k">Pemegang</dt>
                                    <dd class="mcard-v">
                                        {{ $a->pic_name ?: ($a->station ?: '-') }}
                                        <span class="as-chip {{ $isPersonal ? 'as-chip-personal' : 'as-chip-public' }}" style="font-size:.62rem;padding:.08rem .35rem;margin-left:.25rem;">{{ $a->user_type }}</span>
                                    </dd>
                                </div>
                                @if($a->pic_id_number)
                                    <div class="mcard-kv">
                                        <dt class="mcard-k">ID Pemegang</dt>
                                        <dd class="mcard-v">{{ $a->pic_id_number }}</dd>
                                    </div>
                                @endif
                                <div class="mcard-kv">
                                    <dt class="mcard-k">Ruangan</dt>
                                    <dd class="mcard-v">{{ $a->room_name ?: '-' }}</dd>
                                </div>
                                <div class="mcard-kv">
                                    <dt class="mcard-k">Lokasi / Station</dt>
                                    <dd class="mcard-v">{{ $locMeta ?: ($a->station ?: '-') }}</dd>
                                </div>
                            </dl>

                            @if($canAssign || $canManage)
                                <x-slot:actions>
                                    @if($canAssign)
                                        <button type="button" wire:click="openLend({{ $a->id }})" class="mod-action-btn">Serah Terima</button>
                                    @endif
                                    @if($canManage)
                                        <button type="button" wire:click="edit({{ $a->id }})" class="mod-action-btn">Edit</button>
                                        <button type="button" wire:click="delete({{ $a->id }})" wire:confirm="Hapus aset '{{ $a->name }}' kode {{ $a->code }} dari inventaris?" class="mod-action-btn as-icon-btn-danger">Hapus</button>
                                    @endif
                                </x-slot:actions>
                            @endif
                        </x-mobile.card>
                    @endforeach
                @endif
            </div>

            @if($assets->hasPages())
                <div class="mod-pagination">
                    {{ $assets->links('pagination::tailwind') }}
                </div>
            @endif
        </div>

        {{-- Riwayat Pemegang & Serah Terima (History Panel) --}}
        @if($historyAsset)
            <div class="mod-card mod-card-accent-blue" aria-label="Riwayat serah terima" style="margin-top: 1.25rem;">
                <div class="mod-card-header">
                    <div>
                        <h2 class="mod-card-title">Riwayat {{ $historyAsset->name }}</h2>
                        <p class="mod-card-subtitle">Daftar serah terima &amp; BAST aset ini</p>
                    </div>
                    <button type="button" wire:click="showHistory(null)" class="mod-action-btn">Tutup</button>
                </div>
                <div class="mod-table-wrap mcard-desktop-table">
                    @if($history->isEmpty())
                        <div class="mod-empty" style="padding:2rem;">Belum ada riwayat serah terima.</div>
                    @else
                        <table class="mod-table">
                            <thead>
                                <tr>
                                    <th>Penerima</th>
                                    <th>Qty</th>
                                    <th>Tgl Serah Terima</th>
                                    <th>Batas Pemakaian</th>
                                    <th>Status</th>
                                    <th style="text-align:right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($history as $h)
                                    @php $late = $h->isOverdue(); @endphp
                                    <tr wire:key="ah-{{ $h->id }}">
                                        <td>
                                            <strong>{{ $h->holder_name }}</strong>
                                            <div class="kd-sub">{{ $h->holder_type === 'employee' ? ($h->employee?->nik ?? 'Karyawan') : 'Station' }}{{ $h->notes ? ' · '.$h->notes : '' }}</div>
                                        </td>
                                        <td>{{ $h->qty }}</td>
                                        <td>{{ $h->assigned_at ? $h->assigned_at->format('d M Y') : '-' }}</td>
                                        <td>{{ $h->due_back?->format('d M Y') ?? '-' }}</td>
                                        <td>
                                            @if($h->returned_at)
                                                <span class="as-chip as-chip-good">Kembali {{ $h->returned_at->format('d M') }}</span>
                                            @elseif($late)
                                                <span class="as-chip as-badge-bad">Lewat jatuh tempo</span>
                                            @else
                                                <span class="as-chip as-badge-repair">Dipakai</span>
                                            @endif
                                        </td>
                                        <td style="text-align:right;">
                                            <div class="as-actions-row">
                                                <button type="button" wire:click="openBast({{ $h->id }})" class="mod-action-btn" title="Lihat & Cetak Berita Acara Serah Terima">
                                                    BAST
                                                </button>
                                                @if(! $h->returned_at && $canAssign)
                                                    <button type="button" wire:click="giveBack({{ $h->id }})" wire:confirm="Konfirmasi aset sudah kembali?" class="mod-action-btn">Kembalikan</button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>

                <div class="mcard-mobile-list" aria-label="Daftar kartu riwayat serah terima">
                    @if($history->isEmpty())
                        <div class="mcard-empty">Belum ada riwayat serah terima.</div>
                    @else
                        @foreach($history as $h)
                            @php $late = $h->isOverdue(); @endphp
                            <x-mobile.card wire:key="ah-card-{{ $h->id }}">
                                <x-slot:eyebrow>
                                    <span>{{ $h->holder_type === 'employee' ? ($h->employee?->nik ?? 'Karyawan') : 'Station' }}</span>
                                    <span>Qty {{ $h->qty }}</span>
                                </x-slot:eyebrow>

                                <x-slot:title>{{ $h->holder_name }}</x-slot:title>

                                @if($h->notes)
                                    <x-slot:subtitle>{{ $h->notes }}</x-slot:subtitle>
                                @endif

                                <x-slot:badge>
                                    @if($h->returned_at)
                                        <span class="as-chip as-chip-good">Kembali {{ $h->returned_at->format('d M') }}</span>
                                    @elseif($late)
                                        <span class="as-chip as-badge-bad">Lewat jatuh tempo</span>
                                    @else
                                        <span class="as-chip as-badge-repair">Dipakai</span>
                                    @endif
                                </x-slot:badge>

                                <x-slot:summary>
                                    <div class="mcard-stat">
                                        <span class="mcard-stat-k">Tgl Serah Terima</span>
                                        <span class="mcard-stat-v">{{ $h->assigned_at ? $h->assigned_at->format('d M Y') : '-' }}</span>
                                    </div>
                                    <div class="mcard-stat">
                                        <span class="mcard-stat-k">Batas Pakai</span>
                                        <span class="mcard-stat-v">{{ $h->due_back?->format('d M Y') ?? '-' }}</span>
                                    </div>
                                </x-slot:summary>

                                <dl class="mcard-dl">
                                    <div class="mcard-kv">
                                        <dt class="mcard-k">Penerima</dt>
                                        <dd class="mcard-v">{{ $h->holder_name }}</dd>
                                    </div>
                                    <div class="mcard-kv">
                                        <dt class="mcard-k">Qty</dt>
                                        <dd class="mcard-v">{{ $h->qty }}</dd>
                                    </div>
                                    @if($h->notes)
                                        <div class="mcard-kv mcard-dl-full">
                                            <dt class="mcard-k">Catatan</dt>
                                            <dd class="mcard-v">{{ $h->notes }}</dd>
                                        </div>
                                    @endif
                                </dl>

                                <x-slot:actions>
                                    <button type="button" wire:click="openBast({{ $h->id }})" class="mod-action-btn">BAST</button>
                                    @if(! $h->returned_at && $canAssign)
                                        <button type="button" wire:click="giveBack({{ $h->id }})" wire:confirm="Konfirmasi aset sudah kembali?" class="mod-action-btn">Kembalikan</button>
                                    @endif
                                </x-slot:actions>
                            </x-mobile.card>
                        @endforeach
                    @endif
                </div>
            </div>
        @endif
    @endif

    {{-- ========================================================================= --}}
    {{-- TAB 2: PENGAJUAN ASET GENERAL --}}
    {{-- ========================================================================= --}}
    @if($activeTab === 'requests')
        {{-- Balanced 4-Card KPI Summary --}}
        <div class="as-kpi-grid">
            <div class="cbm-kpi-card cbm-kpi-blue as-kpi-btn {{ !$requestStatusFilter ? 'is-active' : '' }}" wire:click="resetRequestFilters" title="Tampilkan semua pengajuan">
                <div>
                    <div class="cbm-kpi-header">
                        <span class="cbm-kpi-label">Total Pengajuan</span>
                        <div class="cbm-kpi-icon-badge" style="background:rgba(59,130,246,.14);color:var(--cbm-blue);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                        </div>
                    </div>
                    <div class="cbm-kpi-value">{{ number_format($totalRequests) }}</div>
                </div>
                <div class="cbm-kpi-sub">Total data pengajuan</div>
            </div>

            <div class="cbm-kpi-card cbm-kpi-green as-kpi-btn {{ $requestStatusFilter === 'SUDAH DITERIMA' ? 'is-active' : '' }}" wire:click="quickFilterRequestStatus('SUDAH DITERIMA')" title="Filter Sudah Diterima">
                <div>
                    <div class="cbm-kpi-header">
                        <span class="cbm-kpi-label">Sudah Diterima</span>
                        <div class="cbm-kpi-icon-badge" style="background:rgba(16,185,129,.14);color:var(--cbm-green);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                        </div>
                    </div>
                    <div class="cbm-kpi-value" style="color:var(--cbm-green);">{{ number_format($totalReqDiterima) }}</div>
                </div>
                <div class="cbm-kpi-sub">Barang sudah diterima</div>
            </div>

            <div class="cbm-kpi-card cbm-kpi-orange as-kpi-btn {{ $requestStatusFilter === 'SEBAGIAN DITERIMA' ? 'is-active' : '' }}" wire:click="quickFilterRequestStatus('SEBAGIAN DITERIMA')" title="Filter Sebagian Diterima">
                <div>
                    <div class="cbm-kpi-header">
                        <span class="cbm-kpi-label">Sebagian Diterima</span>
                        <div class="cbm-kpi-icon-badge" style="background:rgba(245,158,11,.14);color:var(--cbm-yellow);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        </div>
                    </div>
                    <div class="cbm-kpi-value" style="color:var(--cbm-yellow);">{{ number_format($totalReqSebagian) }}</div>
                </div>
                <div class="cbm-kpi-sub">Baru diterima sebagian</div>
            </div>

            <div class="cbm-kpi-card cbm-kpi-purple as-kpi-btn {{ $requestStatusFilter === 'PROSES PENGAJUAN' ? 'is-active' : '' }}" wire:click="quickFilterRequestStatus('PROSES PENGAJUAN')" title="Filter Proses Pengajuan">
                <div>
                    <div class="cbm-kpi-header">
                        <span class="cbm-kpi-label">Proses Pengajuan</span>
                        <div class="cbm-kpi-icon-badge" style="background:rgba(139,92,246,.14);color:var(--cbm-purple);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
                        </div>
                    </div>
                    <div class="cbm-kpi-value" style="color:var(--cbm-purple);">{{ number_format($totalReqPending) }}</div>
                </div>
                <div class="cbm-kpi-sub">Masih diproses</div>
            </div>
        </div>

        {{-- Unified Card Container: Filter Toolbar + Requests Table --}}
        <div class="mod-card mod-card-accent-blue">
            <div class="mod-toolbar">
                <div class="mod-filters" style="align-items:center;">
                    <div class="as-search-group" style="max-width:26rem;">
                        <div class="mod-field mod-field-search">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                            <input
                                type="search"
                                wire:model.live.debounce.300ms="requestSearch"
                                placeholder="Cari no. pengajuan, barang, pemohon, ruangan..."
                                aria-label="Cari pengajuan"
                                class="mod-search-input"
                            >
                            @if($requestSearch)
                                <button type="button" wire:click="$set('requestSearch', '')" class="mod-clear-btn" aria-label="Hapus pencarian">&times;</button>
                            @endif
                        </div>
                        <button type="button" wire:click="openScanner" class="mod-action-btn" style="height:2.35rem;color:var(--cbm-blue);border-color:rgba(59,130,246,.35);" title="Scan QR / Barcode">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path><circle cx="12" cy="13" r="4"></circle></svg>
                            <span>Scan</span>
                        </button>
                    </div>
                    <select wire:model.live="requestStatusFilter" class="cbm-select-control" aria-label="Filter Status" style="min-width:12.5rem;">
                        <option value="">Semua Status</option>
                        <option value="SUDAH DITERIMA">Sudah Diterima</option>
                        <option value="SEBAGIAN DITERIMA">Sebagian Diterima</option>
                        <option value="PROSES PENGAJUAN">Proses Pengajuan</option>
                    </select>
                    <select wire:model.live="requestUserTypeFilter" class="cbm-select-control" aria-label="Filter Tipe Pemakai" style="min-width:11.5rem;">
                        <option value="">Semua Pemakai</option>
                        <option value="PUBLIC">Public</option>
                        <option value="PERSONAL">Personal</option>
                    </select>
                </div>

                <div class="mod-meta">
                    @if($requestSearch || $requestStatusFilter || $requestUserTypeFilter)
                        <button type="button" wire:click="resetRequestFilters" class="mod-action-btn" style="color:var(--cbm-red, #f87171);border-color:rgba(248,113,113,.35);" title="Reset filter">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            Reset Filter
                        </button>
                    @endif
                    <span class="mod-record-count">{{ number_format($requests->total()) }} pengajuan</span>
                </div>
            </div>

            <div class="mod-table-wrap mcard-desktop-table">
                @if($requests->isEmpty())
                    <div class="mod-empty">
                        <div class="mod-empty-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        </div>
                        <div class="mod-empty-title">Belum ada data pengajuan</div>
                        <div class="mod-empty-sub">{{ $canManage ? 'Klik "+ Buat Pengajuan" atau "Import Excel" untuk mengisi data.' : 'Data belum tersedia.' }}</div>
                    </div>
                @else
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>No. Pengajuan</th>
                                <th>Pemohon / NIK</th>
                                <th>Barang &amp; Spesifikasi</th>
                                <th>Ruangan</th>
                                <th>Status</th>
                                <th>Catatan</th>
                                <th style="text-align:right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($requests as $r)
                                @php
                                    $isDone = $r->status === 'SUDAH DITERIMA';
                                    $isPartial = $r->status === 'SEBAGIAN DITERIMA';
                                    $statusBadgeClass = $isDone ? 'as-badge-done' : ($isPartial ? 'as-badge-partial' : 'as-badge-pending');
                                    $reqSpecParts = collect([$r->item_type, $r->brand, $r->color, $r->year])
                                        ->filter(fn ($v) => filled($v) && trim((string) $v) !== '-')
                                        ->implode(' · ');
                                @endphp
                                <tr wire:key="req-row-{{ $r->id }}">
                                    <td>
                                        <span class="as-code-badge">{{ $r->request_no }}</span>
                                        <div class="kd-sub">{{ $r->request_date ? $r->request_date->format('d M Y') : '-' }}</div>
                                    </td>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:.4rem;">
                                            <strong>{{ $r->requester_name ?: '-' }}</strong>
                                            <span class="as-chip {{ ($r->user_type ?? 'PUBLIC') === 'PERSONAL' ? 'as-chip-personal' : 'as-chip-public' }}" style="font-size:.65rem;padding:.1rem .4rem;">
                                                {{ $r->user_type ?? 'PUBLIC' }}
                                            </span>
                                        </div>
                                        @if($r->requester_id_number)
                                            <div class="kd-sub">ID: {{ $r->requester_id_number }}</div>
                                        @endif
                                    </td>
                                    <td class="as-name-cell">
                                        <strong style="color:var(--cbm-text);">{{ $r->title }}</strong>
                                        @if($reqSpecParts)
                                            <div class="kd-sub">{{ $reqSpecParts }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div>{{ $r->room_name ?: '-' }}</div>
                                        @if($r->room_code)
                                            <div class="kd-sub">{{ $r->room_code }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="as-status-badge {{ $statusBadgeClass }}">
                                            <span class="as-dot"></span>
                                            {{ $r->status }}
                                        </span>
                                    </td>
                                    <td style="max-width:14rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $r->remarks }}">
                                        {{ $r->remarks ?: '-' }}
                                    </td>
                                    <td style="text-align:right;">
                                        <div class="as-actions-row">
                                            <button type="button" wire:click="showRequestDetail({{ $r->id }})" class="mod-action-btn" title="Lihat Detail">
                                                Detail
                                            </button>

                                            @if($canManage)
                                                @if(! $r->converted_asset_id)
                                                    <button type="button" wire:click="convertToActiveAsset({{ $r->id }})" wire:confirm="Masukkan barang ini ke Database Inventaris Aset?" class="mod-action-btn" style="color:var(--cbm-green, #34d399);border-color:rgba(52,211,153,.35);" title="Jadikan aset aktif">
                                                        + Jadi Aset
                                                    </button>
                                                @else
                                                    <span class="as-chip as-chip-good" style="font-size:.7rem;" title="Sudah masuk ke inventaris">
                                                        Aktif #{{ $r->converted_asset_id }}
                                                    </span>
                                                @endif

                                                <button type="button" wire:click="editRequest({{ $r->id }})" class="mod-action-btn as-icon-btn" title="Edit" aria-label="Edit">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                </button>
                                                <button type="button" wire:click="deleteRequest({{ $r->id }})" wire:confirm="Hapus pengajuan '{{ $r->request_no }}'?" class="mod-action-btn as-icon-btn as-icon-btn-danger" title="Hapus" aria-label="Hapus">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            <div class="mcard-mobile-list" aria-label="Daftar kartu pengajuan aset">
                @if($requests->isEmpty())
                    <div class="mcard-empty">
                        <div class="mod-empty-title">Belum ada data pengajuan</div>
                        <div class="mod-empty-sub">{{ $canManage ? 'Klik Buat Pengajuan atau Import Excel untuk mengisi data.' : 'Data belum tersedia.' }}</div>
                    </div>
                @else
                    @foreach($requests as $r)
                        @php
                            $isDone = $r->status === 'SUDAH DITERIMA';
                            $isPartial = $r->status === 'SEBAGIAN DITERIMA';
                            $statusBadgeClass = $isDone ? 'as-badge-done' : ($isPartial ? 'as-badge-partial' : 'as-badge-pending');
                            $reqSpecParts = collect([$r->item_type, $r->brand, $r->color, $r->year])
                                ->filter(fn ($v) => filled($v) && trim((string) $v) !== '-')
                                ->implode(' · ');
                        @endphp
                        <x-mobile.card wire:key="req-card-{{ $r->id }}">
                            <x-slot:eyebrow>
                                <span class="as-code-badge">{{ $r->request_no }}</span>
                                <span>{{ $r->request_date ? $r->request_date->format('d M Y') : '-' }}</span>
                            </x-slot:eyebrow>

                            <x-slot:title>{{ $r->title }}</x-slot:title>

                            @if($reqSpecParts)
                                <x-slot:subtitle>{{ $reqSpecParts }}</x-slot:subtitle>
                            @endif

                            <x-slot:badge>
                                <span class="as-status-badge {{ $statusBadgeClass }}">
                                    <span class="as-dot"></span>
                                    {{ $r->status }}
                                </span>
                            </x-slot:badge>

                            <x-slot:summary>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Pemohon</span>
                                    <span class="mcard-stat-v">{{ $r->requester_name ?: '-' }}</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Ruangan</span>
                                    <span class="mcard-stat-v">{{ $r->room_name ?: '-' }}</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Tipe</span>
                                    <span class="mcard-stat-v">{{ $r->user_type ?? 'PUBLIC' }}</span>
                                </div>
                            </x-slot:summary>

                            <x-slot:quickActions>
                                <button type="button" wire:click="showRequestDetail({{ $r->id }})" class="mod-action-btn">Detail</button>
                            </x-slot:quickActions>

                            <dl class="mcard-dl">
                                <div class="mcard-kv">
                                    <dt class="mcard-k">Pemohon</dt>
                                    <dd class="mcard-v">{{ $r->requester_name ?: '-' }}</dd>
                                </div>
                                @if($r->requester_id_number)
                                    <div class="mcard-kv">
                                        <dt class="mcard-k">ID Pemohon</dt>
                                        <dd class="mcard-v">{{ $r->requester_id_number }}</dd>
                                    </div>
                                @endif
                                <div class="mcard-kv">
                                    <dt class="mcard-k">Ruangan</dt>
                                    <dd class="mcard-v">{{ $r->room_name ?: '-' }}{{ $r->room_code ? ' · '.$r->room_code : '' }}</dd>
                                </div>
                                <div class="mcard-kv mcard-dl-full">
                                    <dt class="mcard-k">Catatan</dt>
                                    <dd class="mcard-v">{{ $r->remarks ?: '-' }}</dd>
                                </div>
                            </dl>

                            @if($canManage)
                                <x-slot:actions>
                                    @if(! $r->converted_asset_id)
                                        <button type="button" wire:click="convertToActiveAsset({{ $r->id }})" wire:confirm="Masukkan barang ini ke Database Inventaris Aset?" class="mod-action-btn">+ Jadi Aset</button>
                                    @else
                                        <span class="as-chip as-chip-good">Aktif #{{ $r->converted_asset_id }}</span>
                                    @endif
                                    <button type="button" wire:click="editRequest({{ $r->id }})" class="mod-action-btn">Edit</button>
                                    <button type="button" wire:click="deleteRequest({{ $r->id }})" wire:confirm="Hapus pengajuan '{{ $r->request_no }}'?" class="mod-action-btn as-icon-btn-danger">Hapus</button>
                                </x-slot:actions>
                            @endif
                        </x-mobile.card>
                    @endforeach
                @endif
            </div>

            @if($requests->hasPages())
                <div class="mod-pagination">
                    {{ $requests->links('pagination::tailwind') }}
                </div>
            @endif
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- MODAL DETAIL ASET (CARD DIALOG DENGAN SCROLL & PRINT A4) --}}
    {{-- ========================================================================= --}}
    @if($isDetailOpen && $detailAsset)
        @php
            $dCond = strtoupper($detailAsset->condition ?? 'GOOD');
            $dGood = in_array($dCond, ['GOOD', 'BAIK']);
            $dRep = in_array($dCond, ['UNDER REPAIR', 'PERBAIKAN']);
            $dBad = in_array($dCond, ['BAD', 'RUSAK']);
            $dClass = $dGood ? 'as-badge-good' : ($dRep ? 'as-badge-repair' : ($dBad ? 'as-badge-bad' : 'as-badge-lost'));
            $dNew = strtoupper($detailAsset->item_state ?? 'NEW') === 'NEW';
        @endphp
        <div
            wire:key="as-detail-modal-{{ $detailAsset->id }}"
            class="cbm-modal-overlay"
            style="display:flex;"
            x-data
            x-on:keydown.escape.window="$wire.closeDetail()"
            wire:click.self="closeDetail"
            role="dialog"
            aria-modal="true"
            aria-label="Detail Aset"
        >
            <div class="cbm-modal-panel" style="max-width:48rem;" @click.stop>
                {{-- Sticky Modal Header --}}
                <div class="cbm-modal-header as-no-print">
                    <div style="display:flex;align-items:center;gap:.75rem;min-width:0;">
                        <div class="as-modal-logo">
                            <img src="{{ asset('images/lion-logo.png') }}" alt="Logo Batam Aero Technic">
                        </div>
                        <div style="min-width:0;">
                            <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                                <span class="as-code-badge">{{ $detailAsset->code }}</span>
                                <span class="as-chip {{ $dNew ? 'as-chip-new' : 'as-chip-second' }}">{{ $detailAsset->item_state ?: 'NEW' }}</span>
                                <span class="as-status-badge {{ $dClass }}">
                                    <span class="as-dot"></span>
                                    {{ $detailAsset->condition }}
                                </span>
                                @if($detailScanStatus === 'verified')
                                    <span class="as-status-badge as-badge-good"><span class="as-dot"></span>QR VALID</span>
                                @elseif($detailScanStatus === 'registered_legacy')
                                    <span class="as-status-badge as-badge-repair"><span class="as-dot"></span>TERDAFTAR TANPA TANDA TANGAN</span>
                                @elseif($detailScanStatus === 'tampered')
                                    <span class="as-status-badge as-badge-bad"><span class="as-dot"></span>TANDA TANGAN QR TIDAK COCOK</span>
                                @endif
                            </div>
                            <div class="cbm-modal-title" style="margin-top:.35rem;">{{ $detailAsset->name }}</div>
                            <div class="cbm-modal-subtitle">Lembar Inventaris Aset Operasional</div>
                        </div>
                    </div>
                    <button type="button" wire:click="closeDetail" class="cbm-modal-close" aria-label="Tutup">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Scrollable Card Body --}}
                <div class="cbm-modal-body">
                    {{-- Print-Only Corporate Header --}}
                    <div class="as-print-only as-doc-header">
                        <div class="as-doc-brand">
                            <img src="{{ asset('images/lion-logo.png') }}" alt="Logo Batam Aero Technic" class="as-doc-logo">
                            <div>
                                <div style="display:flex;align-items:center;gap:.45rem;margin-bottom:.2rem;">
                                    <span style="display:inline-block;padding:.18rem .45rem;border-radius:.3rem;background:#252943;color:#fff;font-size:.68rem;font-weight:800;letter-spacing:.05em;">BATAM AERO TECHNIC</span>
                                    <span style="font-size:.72rem;font-weight:700;color:#475569;">CLUSTER CABIN MAINTENANCE</span>
                                </div>
                                <div class="as-doc-title">Lembar Inventaris Aset Operasional</div>
                                <div class="as-doc-sub">{{ $detailAsset->name }}</div>
                            </div>
                        </div>
                        <div class="as-doc-no">
                            <div>NO. REGISTER:</div>
                            <div style="font-size:1.05rem;font-weight:800;">{{ $detailAsset->code }}</div>
                            <div style="font-size:.75rem;color:#475569;margin-top:.15rem;">Tercatat: {{ $detailAsset->created_at?->format('d M Y') ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="as-detail-stack">
                        {{-- Card 1: QR & Aksi Cepat --}}
                        <div class="as-detail-card as-detail-card-hero">
                            <div style="display:flex;align-items:center;gap:.9rem;min-width:0;flex-wrap:wrap;">
                                <div class="as-qr-card">
                                    <img src="{{ $detailQrDataUri }}" alt="QR Aset {{ $detailAsset->code }}" class="as-qr-img">
                                    <div class="as-qr-brand">
                                        <img src="{{ asset('images/lion-logo.png') }}" alt="Logo BAT">
                                        <span>BAT &middot; CBM</span>
                                    </div>
                                </div>
                                <div style="min-width:0;">
                                    <div style="font-size:.68rem;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:var(--cbm-blue);">QR Pelacakan Aset</div>
                                    <div style="font-size:1rem;font-weight:800;color:var(--cbm-text);font-family:monospace;margin-top:.1rem;">{{ $detailAsset->code }}</div>
                                    @if($detailAsset->barcode && $detailAsset->barcode !== $detailAsset->code)
                                        <div class="kd-sub" style="font-family:monospace;">Barcode: {{ $detailAsset->barcode }}</div>
                                    @endif
                                    <div class="kd-sub">Scan QR untuk cek detail &amp; riwayat servis barang</div>
                                </div>
                            </div>
                            <div class="as-no-print" style="display:flex;gap:.4rem;flex-wrap:wrap;">
                                <a href="{{ $detailTrackUrl }}" target="_blank" class="mod-action-btn" style="color:var(--cbm-blue);border-color:rgba(59,130,246,.35);background:var(--cbm-card-bg);" title="Buka halaman QR aset">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                                    Halaman QR
                                </a>
                                <button type="button" wire:click="openSticker({{ $detailAsset->id }})" class="mod-action-btn" style="background:var(--cbm-card-bg);" title="Cetak stiker QR barang">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="9" y1="3" x2="9" y2="21"></line></svg>
                                    Cetak Stiker
                                </button>
                            </div>

                            @if($detailAsset->photo_path)
                                <div style="width:100%;padding-top:.75rem;border-top:1px dashed var(--cbm-divider);display:flex;align-items:center;gap:.75rem;">
                                    <img src="{{ \App\Services\Cloud\ModuleMediaDriveService::url($detailAsset->photo_path) }}" alt="Foto Aset" style="width:64px;height:64px;object-fit:cover;border-radius:.5rem;border:1px solid var(--cbm-card-border);">
                                    <div>
                                        <div style="font-size:.8rem;font-weight:700;color:var(--cbm-text);">Foto Barang</div>
                                        <div class="kd-sub">Dokumentasi kondisi barang</div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Card 2 & 3 Side-by-Side: Info Barang + Lokasi & Pemegang --}}
                        <div class="as-grid-2" style="align-items:stretch;">
                            <div class="as-detail-card">
                                <div class="as-detail-card-head">
                                    <span class="as-detail-card-title">Info Barang</span>
                                </div>
                                <div class="as-kv-grid">
                                    <div class="as-kv-item full">
                                        <div class="as-kv-lbl">Nama Barang</div>
                                        <div class="as-kv-val">{{ $detailAsset->name }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Tipe / Model</div>
                                        <div class="as-kv-val">{{ $detailAsset->type ?: '-' }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Merek</div>
                                        <div class="as-kv-val">{{ $detailAsset->brand ?: '-' }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Warna</div>
                                        <div class="as-kv-val">{{ $detailAsset->color ?: '-' }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Tahun</div>
                                        <div class="as-kv-val">{{ $detailAsset->year ?: ($detailAsset->acquired_at?->format('Y') ?? '-') }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Kategori</div>
                                        <div class="as-kv-val">{{ $detailAsset->category ?? 'IT' }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Jumlah</div>
                                        <div class="as-kv-val">{{ $detailAsset->qty_total }} {{ $detailAsset->unit }}</div>
                                    </div>
                                    @if($detailAsset->serial_no)
                                        <div class="as-kv-item full">
                                            <div class="as-kv-lbl">Nomor Seri</div>
                                            <div class="as-kv-val" style="font-family:monospace;">{{ $detailAsset->serial_no }}</div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="as-detail-card">
                                <div class="as-detail-card-head">
                                    <span class="as-detail-card-title">Lokasi &amp; Pemegang</span>
                                </div>
                                <div class="as-kv-grid">
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Tipe Pemakai</div>
                                        <div class="as-kv-val">
                                            <span class="as-chip {{ $detailAsset->user_type === 'PERSONAL' ? 'as-chip-personal' : 'as-chip-public' }}">
                                                {{ $detailAsset->user_type }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Station / Divisi</div>
                                        <div class="as-kv-val">{{ $detailAsset->station ?: 'CGK' }}{{ $detailAsset->division ? ' · '.$detailAsset->division->name : '' }}</div>
                                    </div>
                                    <div class="as-kv-item full">
                                        <div class="as-kv-lbl">Nama Pemegang</div>
                                        <div class="as-kv-val">{{ $detailAsset->pic_name ?: '-' }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">NIK / ID</div>
                                        <div class="as-kv-val">{{ $detailAsset->pic_id_number ?: '-' }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Kode Ruangan</div>
                                        <div class="as-kv-val">{{ $detailAsset->room_code ?: '-' }}</div>
                                    </div>
                                    <div class="as-kv-item full">
                                        <div class="as-kv-lbl">Ruangan</div>
                                        <div class="as-kv-val">{{ $detailAsset->room_name ?: '-' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Card 4: Kondisi & Catatan --}}
                        <div class="as-detail-card">
                            <div class="as-detail-card-head">
                                <span class="as-detail-card-title">Kondisi &amp; Catatan</span>
                                @if($canManage)
                                    <button type="button" wire:click="openUpdateCondition({{ $detailAsset->id }})" class="mod-action-btn as-no-print" style="padding:.22rem .55rem;font-size:.72rem;">
                                        Ubah Kondisi
                                    </button>
                                @endif
                            </div>
                            <div class="as-kv-grid">
                                <div class="as-kv-item">
                                    <div class="as-kv-lbl">Status &amp; Kondisi</div>
                                    <div class="as-kv-val" style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;">
                                        <span class="as-chip {{ $dNew ? 'as-chip-new' : 'as-chip-second' }}">
                                            {{ $detailAsset->item_state ?: 'NEW' }}
                                        </span>
                                        <span class="as-status-badge {{ $dClass }}">
                                            <span class="as-dot"></span>
                                            {{ $detailAsset->condition }}
                                        </span>
                                    </div>
                                </div>
                                <div class="as-kv-item">
                                    <div class="as-kv-lbl">Tgl Masuk</div>
                                    <div class="as-kv-val">{{ $detailAsset->acquired_at ? $detailAsset->acquired_at->format('d M Y') : '-' }}</div>
                                </div>
                                <div class="as-kv-item full">
                                    <div class="as-kv-lbl">Catatan</div>
                                    <div class="as-kv-val" style="font-weight:500;">{{ $detailAsset->notes ?: '-' }}</div>
                                </div>
                            </div>
                        </div>

                        {{-- Card 5: Riwayat Serah Terima & BAST --}}
                        @if($detailAsset->assignments && $detailAsset->assignments->isNotEmpty())
                            <div class="as-detail-card">
                                <div class="as-detail-card-head">
                                    <span class="as-detail-card-title">Riwayat Serah Terima &amp; BAST</span>
                                    <span class="kd-sub">{{ $detailAsset->assignments->count() }} catatan</span>
                                </div>
                                <div class="as-mini-table-wrap">
                                    <table class="as-mini-table">
                                        <thead>
                                            <tr>
                                                <th>Penerima</th>
                                                <th>Tgl Serah Terima</th>
                                                <th>Batas Pemakaian</th>
                                                <th>Status</th>
                                                <th class="as-no-print" style="text-align:right;">Dokumen</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($detailAsset->assignments as $asg)
                                                <tr>
                                                    <td><strong>{{ $asg->holder_name }}</strong> <span class="kd-sub">{{ $asg->holder_type === 'employee' ? 'Karyawan' : 'Station' }}</span></td>
                                                    <td>{{ $asg->assigned_at ? $asg->assigned_at->format('d/m/Y') : '-' }}</td>
                                                    <td>{{ $asg->due_back ? $asg->due_back->format('d/m/Y') : '-' }}</td>
                                                    <td>
                                                        @if($asg->returned_at)
                                                            <span class="as-chip as-chip-good">Selesai</span>
                                                        @else
                                                            <span class="as-chip as-badge-repair">Aktif</span>
                                                        @endif
                                                    </td>
                                                    <td class="as-no-print" style="text-align:right;white-space:nowrap;">
                                                        <button type="button" wire:click="openBast({{ $asg->id }})" class="mod-action-btn" style="padding:.2rem .5rem;font-size:.7rem;">BAST</button>
                                                        @if(! $asg->returned_at && $canAssign)
                                                            <button type="button" wire:click="giveBack({{ $asg->id }})" wire:confirm="Konfirmasi aset sudah kembali?" class="mod-action-btn" style="padding:.2rem .5rem;font-size:.7rem;margin-left:.25rem;">Kembalikan</button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        {{-- Card 6: Riwayat Servis & Perbaikan --}}
                        <div class="as-detail-card">
                            <div class="as-detail-card-head">
                                <span class="as-detail-card-title">Riwayat Servis &amp; Perbaikan</span>
                                @if($canManage)
                                    <button type="button" wire:click="openMaintenanceModal({{ $detailAsset->id }})" class="mod-action-btn as-no-print" style="padding:.22rem .55rem;font-size:.72rem;color:var(--cbm-blue);border-color:rgba(59,130,246,.35);">
                                        + Catat Servis
                                    </button>
                                @endif
                            </div>

                            @if($detailAsset->maintenanceLogs && $detailAsset->maintenanceLogs->isNotEmpty())
                                <div style="display:flex;flex-direction:column;gap:.55rem;">
                                    @foreach($detailAsset->maintenanceLogs as $mlog)
                                        @php
                                            $mDone = $mlog->status === 'COMPLETED';
                                            $mProgress = $mlog->status === 'IN_PROGRESS';
                                        @endphp
                                        <div class="as-maint-item">
                                            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;">
                                                <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                                                    <strong style="font-family:monospace;color:var(--cbm-blue);font-size:.82rem;">{{ $mlog->ticket_no }}</strong>
                                                    <span class="as-chip as-chip-personal">{{ $mlog->maintenance_type }}</span>
                                                    <span class="kd-sub">{{ $mlog->condition_before }} &rarr; {{ $mlog->condition_after }}</span>
                                                </div>
                                                <span class="as-status-badge {{ $mDone ? 'as-badge-good' : ($mProgress ? 'as-badge-repair' : 'as-badge-bad') }}">
                                                    <span class="as-dot"></span>
                                                    {{ $mlog->status }}
                                                </span>
                                            </div>
                                            <div style="font-size:.82rem;color:var(--cbm-text);margin-top:.4rem;">
                                                <strong>Keluhan:</strong> {{ $mlog->issue_description }}
                                            </div>
                                            @if($mlog->action_taken)
                                                <div class="kd-sub" style="margin-top:.2rem;"><strong>Tindakan:</strong> {{ $mlog->action_taken }}</div>
                                            @endif
                                            <div class="kd-sub" style="margin-top:.3rem;display:flex;gap:.75rem;flex-wrap:wrap;">
                                                <span>Tgl: {{ $mlog->started_at ? $mlog->started_at->format('d/m/Y') : '-' }}</span>
                                                <span>Teknisi: {{ $mlog->technician_vendor ?: '-' }}</span>
                                                <span>Pelapor: {{ $mlog->reporter_name ?: '-' }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="kd-sub" style="padding:.5rem 0;text-align:center;">
                                    Belum ada riwayat servis.
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Print-Only 3-Column Corporate Signature Block --}}
                    <div class="as-print-only as-doc-signatures">
                        <div class="as-sig-col">
                            <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;">Diserahkan Oleh</div>
                            <div style="font-size:.7rem;margin-top:.15rem;">Pengelola Aset CBM</div>
                            <div class="as-sig-line"></div>
                            <div style="font-size:.8rem;font-weight:700;">{{ auth()->user()->name ?? 'Pengelola Aset' }}</div>
                            <div style="font-size:.7rem;">Tanggal: {{ now()->format('d/m/Y') }}</div>
                        </div>
                        <div class="as-sig-col">
                            <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;">Diterima Oleh</div>
                            <div style="font-size:.7rem;margin-top:.15rem;">Penerima Aset</div>
                            <div class="as-sig-line"></div>
                            <div style="font-size:.8rem;font-weight:700;">{{ $detailAsset->pic_name ?: '........................................' }}</div>
                            <div style="font-size:.7rem;">ID / NIK: {{ $detailAsset->pic_id_number ?: '-' }}</div>
                        </div>
                        <div class="as-sig-col">
                            <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;">Mengetahui</div>
                            <div style="font-size:.7rem;margin-top:.15rem;">Leader CBM BAT</div>
                            <div class="as-sig-line"></div>
                            <div style="font-size:.8rem;font-weight:700;">Leader Cabin Maintenance</div>
                            <div style="font-size:.7rem;">Batam Aero Technic</div>
                        </div>
                    </div>
                </div>

                {{-- Sticky Modal Footer --}}
                <div class="cbm-modal-footer as-no-print" style="justify-content:space-between;">
                    <div class="kd-sub">Tercatat: {{ $detailAsset->created_at?->format('d M Y') ?? '-' }}</div>
                    <div style="display:flex;gap:.5rem;align-items:center;">
                        <button type="button" onclick="window.print()" class="mod-btn-outline">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                            Cetak
                        </button>
                        <button type="button" wire:click="closeDetail" class="mod-btn-primary">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- MODAL DETAIL PENGAJUAN: FORMULIR PENGAJUAN PENGADAAN --}}
    {{-- ========================================================================= --}}
    @if($isRequestDetailOpen && $detailRequest)
        @php
            $reqDone = $detailRequest->status === 'SUDAH DITERIMA';
            $reqPartial = $detailRequest->status === 'SEBAGIAN DITERIMA';
            $reqClass = $reqDone ? 'as-badge-done' : ($reqPartial ? 'as-badge-partial' : 'as-badge-pending');
        @endphp
        <div
            wire:key="as-req-detail-modal-{{ $detailRequest->id }}"
            class="cbm-modal-overlay"
            style="display:flex;"
            x-data
            x-on:keydown.escape.window="$wire.closeRequestDetail()"
            wire:click.self="closeRequestDetail"
            role="dialog"
            aria-modal="true"
            aria-label="Detail Pengajuan"
        >
            <div class="cbm-modal-panel" style="max-width:44rem;" @click.stop>
                {{-- Sticky Modal Header --}}
                <div class="cbm-modal-header as-no-print">
                    <div style="display:flex;align-items:center;gap:.75rem;min-width:0;">
                        <div class="as-modal-logo">
                            <img src="{{ asset('images/lion-logo.png') }}" alt="Logo Batam Aero Technic">
                        </div>
                        <div style="min-width:0;">
                            <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                                <span class="as-code-badge">{{ $detailRequest->request_no }}</span>
                                <span class="as-status-badge {{ $reqClass }}">
                                    <span class="as-dot"></span>
                                    {{ $detailRequest->status }}
                                </span>
                            </div>
                            <div class="cbm-modal-title" style="margin-top:.35rem;">{{ $detailRequest->title }}</div>
                            <div class="cbm-modal-subtitle">Formulir Pengajuan Pengadaan Aset General</div>
                        </div>
                    </div>
                    <button type="button" wire:click="closeRequestDetail" class="cbm-modal-close" aria-label="Tutup">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Scrollable Card Body --}}
                <div class="cbm-modal-body">
                    {{-- Print-Only Header --}}
                    <div class="as-print-only as-doc-header">
                        <div class="as-doc-brand">
                            <img src="{{ asset('images/lion-logo.png') }}" alt="Logo Batam Aero Technic" class="as-doc-logo">
                            <div>
                                <div style="display:flex;align-items:center;gap:.45rem;margin-bottom:.2rem;">
                                    <span style="display:inline-block;padding:.18rem .45rem;border-radius:.3rem;background:#2563eb;color:#fff;font-size:.68rem;font-weight:800;letter-spacing:.05em;">BATAM AERO TECHNIC</span>
                                    <span style="font-size:.72rem;font-weight:700;color:#475569;">CLUSTER CABIN MAINTENANCE</span>
                                </div>
                                <div class="as-doc-title">Formulir Pengajuan Pengadaan Aset General</div>
                                <div class="as-doc-sub">{{ $detailRequest->title }}</div>
                            </div>
                        </div>
                        <div class="as-doc-no">
                            <div>KODE PENGAJUAN:</div>
                            <div style="font-size:1.05rem;font-weight:800;">{{ $detailRequest->request_no }}</div>
                            <div style="font-size:.75rem;color:#475569;margin-top:.15rem;">Tgl: {{ $detailRequest->request_date ? $detailRequest->request_date->format('d M Y') : '-' }}</div>
                        </div>
                    </div>

                    <div class="as-detail-stack">
                        <div class="as-grid-2" style="align-items:stretch;">
                            {{-- Card 1: Pemohon & Lokasi --}}
                            <div class="as-detail-card">
                                <div class="as-detail-card-head">
                                    <span class="as-detail-card-title">Pemohon &amp; Lokasi</span>
                                </div>
                                <div class="as-kv-grid">
                                    <div class="as-kv-item full">
                                        <div class="as-kv-lbl">Pemohon</div>
                                        <div class="as-kv-val">{{ $detailRequest->requester_name ?: '-' }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">NIK / ID</div>
                                        <div class="as-kv-val">{{ $detailRequest->requester_id_number ?: '-' }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Pemakai</div>
                                        <div class="as-kv-val">
                                            <span class="as-chip {{ $detailRequest->user_type === 'PERSONAL' ? 'as-chip-personal' : 'as-chip-public' }}">
                                                {{ $detailRequest->user_type ?: 'PUBLIC' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Ruangan</div>
                                        <div class="as-kv-val">{{ $detailRequest->room_name ?: '-' }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Kode Ruangan</div>
                                        <div class="as-kv-val">{{ $detailRequest->room_code ?: '-' }}</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Card 2: Detail Barang --}}
                            <div class="as-detail-card">
                                <div class="as-detail-card-head">
                                    <span class="as-detail-card-title">Barang Diajukan</span>
                                </div>
                                <div class="as-kv-grid">
                                    <div class="as-kv-item full">
                                        <div class="as-kv-lbl">Nama Barang</div>
                                        <div class="as-kv-val">{{ $detailRequest->title }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Tipe / Spesifikasi</div>
                                        <div class="as-kv-val">{{ $detailRequest->item_type ?: '-' }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Merek</div>
                                        <div class="as-kv-val">{{ $detailRequest->brand ?: '-' }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Warna</div>
                                        <div class="as-kv-val">{{ $detailRequest->color ?: '-' }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Tahun</div>
                                        <div class="as-kv-val">{{ $detailRequest->year ?: '-' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Card 3: Status & Catatan --}}
                        <div class="as-detail-card">
                            <div class="as-detail-card-head">
                                <span class="as-detail-card-title">Status &amp; Catatan</span>
                            </div>
                            <div class="as-kv-grid">
                                <div class="as-kv-item">
                                    <div class="as-kv-lbl">Status Pengadaan</div>
                                    <div class="as-kv-val">
                                        <span class="as-status-badge {{ $reqClass }}">
                                            <span class="as-dot"></span>
                                            {{ $detailRequest->status }}
                                        </span>
                                    </div>
                                </div>
                                <div class="as-kv-item">
                                    <div class="as-kv-lbl">Tanggal Pengajuan</div>
                                    <div class="as-kv-val">{{ $detailRequest->request_date ? $detailRequest->request_date->format('d M Y') : '-' }}</div>
                                </div>
                                <div class="as-kv-item full">
                                    <div class="as-kv-lbl">Catatan</div>
                                    <div class="as-kv-val" style="font-weight:500;">{{ $detailRequest->remarks ?: '-' }}</div>
                                </div>
                                @if($detailRequest->converted_asset_id)
                                    <div class="as-kv-item full">
                                        <div class="as-kv-lbl">Inventaris</div>
                                        <div class="as-kv-val" style="color:var(--cbm-green);">
                                            Sudah masuk inventaris &middot; Aset #{{ $detailRequest->converted_asset_id }}
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Print-Only 3-Column Corporate Signature Block --}}
                    <div class="as-print-only as-doc-signatures">
                        <div class="as-sig-col">
                            <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;">Diajukan Oleh</div>
                            <div style="font-size:.7rem;margin-top:.15rem;">Pemohon</div>
                            <div class="as-sig-line"></div>
                            <div style="font-size:.8rem;font-weight:700;">{{ $detailRequest->requester_name ?: '........................................' }}</div>
                            <div style="font-size:.7rem;">ID / NIK: {{ $detailRequest->requester_id_number ?: '-' }}</div>
                        </div>
                        <div class="as-sig-col">
                            <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;">Diverifikasi Oleh</div>
                            <div style="font-size:.7rem;margin-top:.15rem;">General Support</div>
                            <div class="as-sig-line"></div>
                            <div style="font-size:.8rem;font-weight:700;">General Support CBM</div>
                            <div style="font-size:.7rem;">Tanggal: {{ $detailRequest->request_date ? $detailRequest->request_date->format('d/m/Y') : now()->format('d/m/Y') }}</div>
                        </div>
                        <div class="as-sig-col">
                            <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;">Disetujui Oleh</div>
                            <div style="font-size:.7rem;margin-top:.15rem;">Leader CBM BAT</div>
                            <div class="as-sig-line"></div>
                            <div style="font-size:.8rem;font-weight:700;">Leader Cabin Maintenance</div>
                            <div style="font-size:.7rem;">Batam Aero Technic</div>
                        </div>
                    </div>
                </div>

                {{-- Sticky Footer --}}
                <div class="cbm-modal-footer as-no-print" style="justify-content:space-between;">
                    <div class="kd-sub">Pengajuan Barang CBM</div>
                    <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
                        <button type="button" onclick="window.print()" class="mod-btn-outline">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                            Cetak
                        </button>
                        @if($canManage && ! $detailRequest->converted_asset_id)
                            <button type="button" wire:click="convertToActiveAsset({{ $detailRequest->id }})" wire:confirm="Masukkan barang ini ke Database Inventaris Aset?" class="mod-btn-primary" style="background:#3A4EFB;">
                                + Jadi Aset
                            </button>
                        @endif
                        <button type="button" wire:click="closeRequestDetail" class="mod-btn-primary">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- MODAL FORM CRUD: TAMBAH / EDIT ASET INVENTARIS --}}
    {{-- ========================================================================= --}}
    <x-master.modal
        :show="$isOpen"
        :title="$assetId ? 'Edit Aset' : 'Tambah Aset'"
        subtitle="Isi data barang, pemegang, dan lokasi penempatan"
        submit="save"
        close="close"
        max-width="44rem"
    >
        <div class="as-grid-2">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-code">Kode Aset *</label>
                <input id="as-code" type="text" wire:model="code" class="cbm-form-input" maxlength="60" placeholder="Contoh: AST-2025-0001" autocomplete="off">
                @error('code')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-barcode">Barcode / No. Tag</label>
                <input id="as-barcode" type="text" wire:model="barcode" class="cbm-form-input" maxlength="60" placeholder="Sama dengan kode jika kosong" autocomplete="off">
                @error('barcode')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="as-grid-2">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-name">Nama Aset *</label>
                <input id="as-name" type="text" wire:model="name" class="cbm-form-input" maxlength="255" placeholder="Contoh: LAPTOP, PC, MEJA KERJA" autocomplete="off">
                @error('name')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-type">Tipe / Model</label>
                <input id="as-type" type="text" wire:model="type" class="cbm-form-input" maxlength="255" placeholder="Contoh: IDEAPAD SLIM 3">
                @error('type')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="as-grid-3">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-brand">Merek</label>
                <input id="as-brand" type="text" wire:model="brand" class="cbm-form-input" maxlength="100" placeholder="Contoh: LENOVO, DELL">
                @error('brand')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-color">Warna</label>
                <input id="as-color" type="text" wire:model="color" class="cbm-form-input" maxlength="60" placeholder="Contoh: HITAM, GREY">
                @error('color')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-year">Tahun</label>
                <input id="as-year" type="text" wire:model="year" class="cbm-form-input" maxlength="10" placeholder="2025">
                @error('year')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="as-grid-2">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-user-type">Tipe Pemakai *</label>
                <div class="cbm-select-wrap">
                    <select id="as-user-type" wire:model="user_type" class="cbm-form-select">
                        <option value="PERSONAL">Personal</option>
                        <option value="PUBLIC">Public</option>
                    </select>
                </div>
                @error('user_type')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-item-state">Status Barang *</label>
                <div class="cbm-select-wrap">
                    <select id="as-item-state" wire:model="item_state" class="cbm-form-select">
                        <option value="NEW">New</option>
                        <option value="SECOND">Second</option>
                    </select>
                </div>
                @error('item_state')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-cond">Kondisi *</label>
                <div class="cbm-select-wrap">
                    <select id="as-cond" wire:model="condition" class="cbm-form-select">
                        @foreach(app(\App\Services\Master\MasterSettings::class)->options('asset_condition', ['GOOD' => 'Good', 'UNDER REPAIR' => 'Under Repair', 'BAD' => 'Bad', 'LOST' => 'Lost']) as $acCode => $acLabel)
                            <option value="{{ $acCode }}">{{ $acLabel }}</option>
                        @endforeach
                    </select>
                </div>
                @error('condition')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-cat">Kategori</label>
                <div class="cbm-select-wrap">
                    <select id="as-cat" wire:model="category" class="cbm-form-select">
                        @foreach(app(\App\Services\Master\MasterSettings::class)->options('asset_category', ['IT' => 'IT & Komputer', 'TOOLS' => 'Tools & GSE', 'GENERAL' => 'General']) as $catCode => $catLabel)
                            <option value="{{ $catCode }}">{{ $catLabel }}</option>
                        @endforeach
                    </select>
                </div>
                @error('category')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="as-grid-2">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-pic-name">Nama Pemegang</label>
                <input id="as-pic-name" type="text" wire:model="pic_name" class="cbm-form-input" maxlength="255" placeholder="Nama pemegang">
                @error('pic_name')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-pic-id">NIK / ID</label>
                <input id="as-pic-id" type="text" wire:model="pic_id_number" class="cbm-form-input" maxlength="60" placeholder="Contoh: 523412">
                @error('pic_id_number')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="as-grid-2">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-room-name">Nama Ruangan</label>
                <input id="as-room-name" type="text" wire:model="room_name" class="cbm-form-input" maxlength="150" placeholder="Contoh: OFFICE CABIN">
                @error('room_name')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-room-code">Kode Ruangan</label>
                <input id="as-room-code" type="text" wire:model="room_code" class="cbm-form-input" maxlength="50" placeholder="Contoh: B.3.2">
                @error('room_code')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="as-grid-3">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-qty">Jumlah</label>
                <input id="as-qty" type="number" min="1" wire:model="qty_total" class="cbm-form-input">
                @error('qty_total')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-unit">Satuan</label>
                <input id="as-unit" type="text" wire:model="unit" class="cbm-form-input" maxlength="20">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-sta">Station</label>
                <input id="as-sta" type="text" wire:model="station" class="cbm-form-input" maxlength="10" placeholder="CGK, BTH..." style="text-transform:uppercase;">
            </div>
        </div>

        <div class="as-grid-2">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-sn">Nomor Seri</label>
                <input id="as-sn" type="text" wire:model="serial_no" class="cbm-form-input" maxlength="60">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="as-acq">Tgl Masuk</label>
                <input id="as-acq" type="date" wire:model="acquired_at" class="cbm-form-input">
            </div>
        </div>

        <div class="cbm-form-group" style="margin-top:.25rem;">
            <label class="cbm-form-label" for="as-notes">Catatan</label>
            <textarea id="as-notes" wire:model="notes" class="cbm-form-textarea" rows="2" maxlength="1000" placeholder="Tambahkan catatan jika ada"></textarea>
        </div>

        <div class="cbm-form-group" style="margin-top:.25rem;margin-bottom:0;">
            <label class="cbm-form-label" for="as-photo">Foto Barang</label>
            <input id="as-photo" type="file" wire:model="assetPhoto" accept="image/*" class="cbm-form-input" style="padding:.42rem .65rem;">
            <div wire:loading wire:target="assetPhoto" class="kd-sub" style="font-size:.75rem;color:var(--cbm-blue);">Mengunggah foto...</div>
            @error('assetPhoto')<span class="mod-field-error">{{ $message }}</span>@enderror
            @if($assetPhoto)
                <div style="margin-top:.5rem;">
                    <img src="{{ $assetPhoto->temporaryUrl() }}" alt="Preview Foto" style="max-height:120px;border-radius:.5rem;border:1px solid var(--cbm-card-border);object-fit:cover;">
                </div>
            @endif
        </div>
    </x-master.modal>

    {{-- ========================================================================= --}}
    {{-- MODAL FORM CRUD: BUAT / EDIT PENGAJUAN ASET GENERAL --}}
    {{-- ========================================================================= --}}
    <x-master.modal
        :show="$isRequestOpen"
        :title="$requestId ? 'Edit Pengajuan' : 'Buat Pengajuan Aset'"
        subtitle="Isi data barang yang diajukan dan pemohonnya"
        submit="saveRequest"
        close="closeRequest"
        max-width="44rem"
    >
        <div class="as-grid-2">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="req-no">No. Pengajuan / Barcode</label>
                <input id="req-no" type="text" wire:model="req_no" class="cbm-form-input" maxlength="60" placeholder="Otomatis jika dikosongkan" autocomplete="off">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="req-date">Tgl Pengajuan</label>
                <input id="req-date" type="datetime-local" wire:model="req_date" class="cbm-form-input">
            </div>
        </div>

        <div class="as-grid-2">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="req-name">Nama Pemohon</label>
                <input id="req-name" type="text" wire:model="req_requester_name" class="cbm-form-input" maxlength="255" placeholder="Nama pemohon">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="req-id">NIK / ID Pemohon</label>
                <input id="req-id" type="text" wire:model="req_requester_id" class="cbm-form-input" maxlength="60" placeholder="Contoh: 523412">
            </div>
        </div>

        <div class="as-grid-2">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="req-title">Nama Barang *</label>
                <input id="req-title" type="text" wire:model="req_title" class="cbm-form-input" maxlength="500" placeholder="Contoh: PC ALL IN ONE, MEJA RAPAT" autocomplete="off">
                @error('req_title')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="req-item-type">Tipe / Spesifikasi</label>
                <input id="req-item-type" type="text" wire:model="req_item_type" class="cbm-form-input" maxlength="255" placeholder="Contoh: CORE I5 / 16GB">
            </div>
        </div>

        <div class="as-grid-3">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="req-brand">Merek</label>
                <input id="req-brand" type="text" wire:model="req_brand" class="cbm-form-input" maxlength="100" placeholder="Contoh: HP, DELL">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="req-color">Warna</label>
                <input id="req-color" type="text" wire:model="req_color" class="cbm-form-input" maxlength="60" placeholder="Contoh: HITAM">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="req-year">Tahun</label>
                <input id="req-year" type="text" wire:model="req_year" class="cbm-form-input" maxlength="10" placeholder="2026">
            </div>
        </div>

        <div class="as-grid-3">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="req-room-name">Ruangan Tujuan</label>
                <input id="req-room-name" type="text" wire:model="req_room_name" class="cbm-form-input" maxlength="150" placeholder="Contoh: OFFICE CABIN">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="req-room-code">Kode Ruangan</label>
                <input id="req-room-code" type="text" wire:model="req_room_code" class="cbm-form-input" maxlength="50" placeholder="Contoh: B.3.2">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="req-user-type">Tipe Pemakai</label>
                <div class="cbm-select-wrap">
                    <select id="req-user-type" wire:model="req_user_type" class="cbm-form-select">
                        <option value="PUBLIC">Public</option>
                        <option value="PERSONAL">Personal</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="cbm-form-group">
            <label class="cbm-form-label" for="req-status">Status Pengajuan *</label>
            <div class="cbm-select-wrap">
                <select id="req-status" wire:model="req_status" class="cbm-form-select">
                    <option value="PROSES PENGAJUAN">PROSES PENGAJUAN</option>
                    <option value="SEBAGIAN DITERIMA">SEBAGIAN DITERIMA</option>
                    <option value="SUDAH DITERIMA">SUDAH DITERIMA</option>
                </select>
            </div>
            @error('req_status')<span class="mod-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="cbm-form-group" style="margin-top:.25rem;margin-bottom:0;">
            <label class="cbm-form-label" for="req-remarks">Catatan</label>
            <textarea id="req-remarks" wire:model="req_remarks" class="cbm-form-textarea" rows="2" maxlength="1000" placeholder="No. PO, estimasi tiba, atau catatan lain"></textarea>
        </div>
    </x-master.modal>

    {{-- ========================================================================= --}}
    {{-- MODAL IMPORT EXCEL: ASET INVENTARIS --}}
    {{-- ========================================================================= --}}
    <x-master.modal
        :show="$isImportAssetOpen"
        title="Import Excel Aset"
        subtitle="Upload file Excel inventaris aset"
        submit="processImportAsset"
        close="closeImportAsset"
        submit-label="Upload & Import"
        max-width="36rem"
    >
        <div style="background:rgba(59,130,246,0.08);border:1px solid rgba(59,130,246,0.2);border-radius:.65rem;padding:.85rem;margin-bottom:1rem;font-size:.8rem;line-height:1.5;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem;flex-wrap:wrap;gap:.5rem;">
                <strong>Format Kolom Excel:</strong>
                <button type="button" wire:click="downloadAssetTemplate" class="mod-action-btn" style="color:var(--cbm-blue, #4d9fff);font-size:.75rem;padding:.25rem .55rem;" title="Download template Excel">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:.25rem;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    Download Template xlsx
                </button>
            </div>
            <ul style="margin:.35rem 0 0 1.25rem;padding:0;">
                <li>Kolom B: Nama Pemegang</li>
                <li>Kolom C: NIK / ID</li>
                <li>Kolom D: Nama Aset *</li>
                <li>Kolom E: Barcode / Kode Aset</li>
                <li>Kolom F-L: Tahun, Ruangan, Kode Ruangan, Warna, Merek, Tipe Pemakai, Tipe Barang</li>
            </ul>
        </div>

        <div class="cbm-form-group" style="margin-bottom:0;">
            <label class="cbm-form-label" for="import-asset-file">Pilih File Excel *</label>
            <input id="import-asset-file" type="file" wire:model="assetUploadFile" class="cbm-form-input" style="padding:.42rem .65rem;" accept=".xlsx,.xls,.csv">
            @error('assetUploadFile')<span class="mod-field-error">{{ $message }}</span>@enderror
        </div>

        <div wire:loading wire:target="assetUploadFile" style="font-size:.8rem;color:var(--cbm-blue, #60a5fa);margin-top:.5rem;">
            <span class="cbm-spinner"></span> Mengunggah file...
        </div>
    </x-master.modal>

    {{-- ========================================================================= --}}
    {{-- MODAL IMPORT EXCEL: PENGAJUAN ASET GENERAL --}}
    {{-- ========================================================================= --}}
    <x-master.modal
        :show="$isImportRequestOpen"
        title="Import Excel Pengajuan"
        subtitle="Upload file Excel daftar pengajuan barang"
        submit="processImportRequest"
        close="closeImportRequest"
        submit-label="Upload & Import"
        max-width="36rem"
    >
        <div style="background:rgba(59,130,246,0.08);border:1px solid rgba(59,130,246,0.2);border-radius:.65rem;padding:.85rem;margin-bottom:1rem;font-size:.8rem;line-height:1.5;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem;flex-wrap:wrap;gap:.5rem;">
                <strong>Format Kolom Excel:</strong>
                <button type="button" wire:click="downloadRequestTemplate" class="mod-action-btn" style="color:var(--cbm-blue, #4d9fff);font-size:.75rem;padding:.25rem .55rem;" title="Download template Excel">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:.25rem;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    Download Template xlsx
                </button>
            </div>
            <ul style="margin:.35rem 0 0 1.25rem;padding:0;">
                <li>Kolom A: No. Urut</li>
                <li>Kolom B: Tgl Pengajuan</li>
                <li>Kolom C-D: Nama Pemohon &amp; NIK / ID</li>
                <li>Kolom E: Nama Barang</li>
                <li>Kolom F: Barcode / No. Pengajuan</li>
                <li>Kolom G-N: Tahun, Ruangan, Kode Ruangan, Warna, Merek, Tipe Pemakai, Tipe Barang, Catatan</li>
            </ul>
        </div>

        <div class="cbm-form-group" style="margin-bottom:0;">
            <label class="cbm-form-label" for="import-request-file">Pilih File Excel *</label>
            <input id="import-request-file" type="file" wire:model="requestUploadFile" class="cbm-form-input" style="padding:.42rem .65rem;" accept=".xlsx,.xls,.csv">
            @error('requestUploadFile')<span class="mod-field-error">{{ $message }}</span>@enderror
        </div>

        <div wire:loading wire:target="requestUploadFile" style="font-size:.8rem;color:var(--cbm-blue, #60a5fa);margin-top:.5rem;">
            <span class="cbm-spinner"></span> Mengunggah file...
        </div>
    </x-master.modal>

    {{-- ========================================================================= --}}
    {{-- MODAL SERAH TERIMA / PENEMPATAN ASET --}}
    {{-- ========================================================================= --}}
    <x-master.modal
        :show="$lendOpen"
        :title="'Serah Terima Aset'"
        subtitle="Pilih karyawan atau station penerima aset"
        submit="lend"
        close="closeLend"
        submit-label="Simpan"
        max-width="32rem"
    >
        <div class="cbm-form-group">
            <label class="cbm-form-label" for="ln-type">Diserahkan ke</label>
            <div class="cbm-select-wrap">
                <select id="ln-type" wire:model.live="holderType" class="cbm-form-select">
                    <option value="employee">Karyawan</option>
                    <option value="station">Station</option>
                </select>
            </div>
        </div>

        @if($holderType === 'employee')
            <div class="cbm-form-group" style="position:relative;">
                <label class="cbm-form-label" for="ln-emp">Karyawan *</label>
                <input
                    id="ln-emp"
                    type="search"
                    wire:model.live.debounce.250ms="employeeSearch"
                    wire:keydown="$set('employeeId', null)"
                    class="cbm-form-input"
                    placeholder="Ketik minimal 2 huruf nama atau NIK..."
                    autocomplete="off"
                >
                @if($employees->isNotEmpty())
                    <div style="border:1px solid var(--cbm-input-border);border-radius:.65rem;margin-top:.25rem;overflow:hidden;background:var(--cbm-input-bg);position:absolute;left:0;right:0;z-index:10;box-shadow:0 8px 16px rgba(0,0,0,.3);">
                        @foreach($employees as $e)
                            <button type="button" class="as-pick" wire:click="chooseEmployee({{ $e->id }})">
                                <strong>{{ $e->name }}</strong>
                                <span class="kd-sub">{{ $e->nik }} · {{ $e->station }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
                @error('employeeId')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
        @else
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="ln-sta">Kode Station *</label>
                <input id="ln-sta" type="text" wire:model="holderStation" class="cbm-form-input" maxlength="10" placeholder="CGK, BTH..." style="text-transform:uppercase;">
                @error('holderStation')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
        @endif

        <div class="as-grid-2">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="ln-qty">Jumlah</label>
                <input id="ln-qty" type="number" min="1" wire:model="lendQty" class="cbm-form-input">
                @error('lendQty')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="ln-due">Batas Pemakaian</label>
                <input id="ln-due" type="date" wire:model="dueBack" class="cbm-form-input">
                @error('dueBack')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="cbm-form-group" style="margin-top:.25rem;margin-bottom:0;">
            <label class="cbm-form-label" for="ln-notes">Catatan</label>
            <input id="ln-notes" type="text" wire:model="lendNotes" class="cbm-form-input" maxlength="255" placeholder="Keperluan atau lokasi pemakaian">
        </div>
    </x-master.modal>

    {{-- ========================================================================= --}}
    {{-- MODAL CEPAT: UPDATE KONDISI ASET --}}
    {{-- ========================================================================= --}}
    <x-master.modal
        :show="$isConditionModalOpen"
        title="Ubah Kondisi Aset"
        subtitle="Perbarui kondisi fisik dan status barang"
        submit="saveCondition"
        close="closeUpdateCondition"
        submit-label="Simpan"
        max-width="32rem"
    >
        <div class="as-grid-2">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="cond-select">Kondisi *</label>
                <div class="cbm-select-wrap">
                    <select id="cond-select" wire:model="newCondition" class="cbm-form-select">
                        @foreach(app(\App\Services\Master\MasterSettings::class)->options('asset_condition') as $condCode => $condLabel)
                            <option value="{{ $condCode }}">{{ $condLabel }}</option>
                        @endforeach
                    </select>
                </div>
                @error('newCondition')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="cond-state">Status Barang *</label>
                <div class="cbm-select-wrap">
                    <select id="cond-state" wire:model="newItemState" class="cbm-form-select">
                        <option value="NEW">New</option>
                        <option value="SECOND">Second</option>
                    </select>
                </div>
                @error('newItemState')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="cbm-form-group" style="margin-top:.25rem;margin-bottom:0;">
            <label class="cbm-form-label" for="cond-remarks">Catatan</label>
            <textarea
                id="cond-remarks"
                wire:model="conditionRemarks"
                class="cbm-form-textarea"
                rows="3"
                maxlength="500"
                placeholder="Contoh: Layar bergaris, diserahkan ke staf baru..."
            ></textarea>
            <div class="kd-sub" style="font-size:.74rem;margin-top:.25rem;">
                Otomatis ditambahkan ke catatan aset.
            </div>
        </div>
    </x-master.modal>

    {{-- ========================================================================= --}}
    {{-- MODAL CETAK STIKER LABEL ASET --}}
    {{-- ========================================================================= --}}
    @if($isStickerModalOpen && $stickerAsset)
        <div
            wire:key="as-sticker-modal-{{ $stickerAsset->id }}"
            class="cbm-modal-overlay"
            style="display:flex;"
            x-data
            x-on:keydown.escape.window="$wire.closeSticker()"
            wire:click.self="closeSticker"
            role="dialog"
            aria-modal="true"
            aria-label="Stiker QR Aset"
        >
            <div class="cbm-modal-panel" style="max-width:34rem;" @click.stop>
                {{-- Sticky Header --}}
                <div class="cbm-modal-header as-no-print">
                    <div style="display:flex;align-items:center;gap:.75rem;min-width:0;">
                        <div class="as-modal-logo">
                            <img src="{{ asset('images/lion-logo.png') }}" alt="Logo Batam Aero Technic">
                        </div>
                        <div style="min-width:0;">
                            <div class="cbm-modal-title">Stiker QR Aset</div>
                            <div class="cbm-modal-subtitle">{{ $stickerAsset->code }} &middot; {{ $stickerAsset->name }}</div>
                        </div>
                    </div>
                    <button type="button" wire:click="closeSticker" class="cbm-modal-close" aria-label="Tutup">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Scrollable Body --}}
                <div class="cbm-modal-body">
                    {{-- Compact Physical Sticker Design (8x5 cm Thermal/Sticker) --}}
                    <div id="as-printable-sticker" style="border:2px solid #0f172a;border-radius:.5rem;padding:1rem;background:#ffffff;color:#0f172a;font-family:'Plus Jakarta Sans',sans-serif;max-width:28rem;margin:0 auto;box-shadow:0 4px 12px rgba(0,0,0,.15);">
                        <div style="display:flex;align-items:center;justify-content:space-between;border-bottom:2px solid #0f172a;padding-bottom:.5rem;margin-bottom:.65rem;">
                            <div style="display:flex;align-items:center;gap:.45rem;">
                                <img src="{{ asset('images/lion-logo.png') }}" alt="Logo Batam Aero Technic" style="width:28px;height:28px;object-fit:contain;flex-shrink:0;">
                                <div>
                                    <div style="font-size:.75rem;font-weight:900;letter-spacing:.03em;line-height:1.1;">BATAM AERO TECHNIC</div>
                                    <div style="font-size:.62rem;font-weight:700;color:#475569;">CLUSTER CABIN MAINTENANCE</div>
                                </div>
                            </div>
                            <div style="text-align:right;">
                                <div style="font-size:.6rem;font-weight:800;color:#64748b;text-transform:uppercase;">PROPERTY OF CBM</div>
                                <div style="font-size:.75rem;font-weight:800;color:#1e40af;">DO NOT REMOVE</div>
                            </div>
                        </div>

                        <div class="as-sticker-row" style="display:flex;align-items:center;gap:.9rem;">
                            <div class="as-qr-card" style="border:1.5px solid #0f172a;border-radius:.4rem;padding:.5rem;">
                                <img src="{{ $stickerQrDataUri }}" alt="Stiker QR Aset {{ $stickerAsset->code }}" class="as-qr-img as-qr-img-sticker">
                                <div class="as-qr-brand" style="margin-top:.18rem;padding-top:.18rem;border-top-color:#94a3b8;">
                                    <img src="{{ asset('images/lion-logo.png') }}" alt="Logo BAT">
                                    <span>BAT &middot; CBM</span>
                                </div>
                            </div>
                            <div style="flex:1;min-width:0;">
                                <div style="font-size:.62rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.05em;">KODE ASET</div>
                                <div style="font-size:1.15rem;font-weight:900;font-family:monospace;letter-spacing:.02em;color:#0f172a;line-height:1.2;">
                                    {{ $stickerAsset->code }}
                                </div>
                                <div style="font-size:.8rem;font-weight:800;color:#1e293b;margin-top:.25rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                    {{ $stickerAsset->name }}
                                </div>
                                <div style="font-size:.68rem;color:#475569;margin-top:.15rem;">
                                    {{ $stickerAsset->brand ?: '-' }} &middot; {{ $stickerAsset->type ?: '-' }}
                                </div>
                                <div style="margin-top:.35rem;display:flex;align-items:center;gap:.35rem;flex-wrap:wrap;font-size:.68rem;font-weight:700;">
                                    <span style="background:#f1f5f9;border:1px solid #cbd5e1;padding:.1rem .35rem;border-radius:.25rem;">
                                        {{ $stickerAsset->pic_name ?: 'STA '.$stickerAsset->station }}
                                    </span>
                                    <span style="background:#f1f5f9;border:1px solid #cbd5e1;padding:.1rem .35rem;border-radius:.25rem;">
                                        {{ $stickerAsset->room_name ?: 'RUANG CBM' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div style="margin-top:.65rem;padding-top:.45rem;border-top:1.5px dashed #94a3b8;display:flex;justify-content:space-between;align-items:center;font-size:.6rem;color:#64748b;">
                            <div>Scan QR untuk cek detail &amp; servis</div>
                            <div style="font-weight:700;">STA: {{ $stickerAsset->station ?: 'CGK' }} &middot; {{ date('Y') }}</div>
                        </div>
                    </div>
                </div>

                {{-- Sticky Footer --}}
                <div class="cbm-modal-footer as-no-print" style="justify-content:space-between;">
                    <button type="button" wire:click="closeSticker" class="mod-btn-outline">
                        Tutup
                    </button>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                        <a href="{{ $stickerTrackUrl }}" target="_blank" class="mod-btn-outline" style="color:var(--cbm-blue);border-color:rgba(59,130,246,.35);">
                            Halaman QR
                        </a>
                        <button type="button" onclick="window.print()" class="mod-btn-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                            Cetak Stiker
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- MODAL BERITA ACARA SERAH TERIMA (BAST) RESMI (CARD DIALOG & PRINT A4) --}}
    {{-- ========================================================================= --}}
    @if($isBastModalOpen && $bastAssignment)
        <div
            wire:key="as-bast-modal-{{ $bastAssignment->id }}"
            class="cbm-modal-overlay"
            style="display:flex;"
            x-data
            x-on:keydown.escape.window="$wire.closeBast()"
            wire:click.self="closeBast"
            role="dialog"
            aria-modal="true"
            aria-label="Berita Acara Serah Terima"
        >
            <div class="cbm-modal-panel" style="max-width:44rem;" @click.stop>
                {{-- Sticky Header --}}
                <div class="cbm-modal-header as-no-print">
                    <div style="display:flex;align-items:center;gap:.75rem;min-width:0;">
                        <div class="as-modal-logo">
                            <img src="{{ asset('images/lion-logo.png') }}" alt="Logo Batam Aero Technic">
                        </div>
                        <div style="min-width:0;">
                            <span class="as-code-badge">BAST/CBM/{{ date('Y') }}/{{ str_pad($bastAssignment->id, 4, '0', STR_PAD_LEFT) }}</span>
                            <div class="cbm-modal-title" style="margin-top:.3rem;">Berita Acara Serah Terima</div>
                            <div class="cbm-modal-subtitle">{{ $bastAssignment->asset?->name }} &middot; {{ $bastAssignment->holder_name }}</div>
                        </div>
                    </div>
                    <button type="button" wire:click="closeBast" class="cbm-modal-close" aria-label="Tutup">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Scrollable Body --}}
                <div class="cbm-modal-body">
                    {{-- Print-Only Corporate Header --}}
                    <div class="as-print-only as-doc-header">
                        <div class="as-doc-brand">
                            <img src="{{ asset('images/lion-logo.png') }}" alt="Logo Batam Aero Technic" class="as-doc-logo">
                            <div>
                                <div style="display:flex;align-items:center;gap:.45rem;margin-bottom:.2rem;">
                                    <span style="display:inline-block;padding:.18rem .45rem;border-radius:.3rem;background:#252943;color:#fff;font-size:.68rem;font-weight:800;letter-spacing:.05em;">BATAM AERO TECHNIC</span>
                                    <span style="font-size:.72rem;font-weight:700;color:#475569;">CLUSTER CABIN MAINTENANCE</span>
                                </div>
                                <div class="as-doc-title">Berita Acara Serah Terima Aset</div>
                                <div class="as-doc-sub">Dokumen serah terima barang inventaris CBM</div>
                            </div>
                        </div>
                        <div class="as-doc-no">
                            <div>NO. BAST:</div>
                            <div style="font-size:1rem;font-weight:800;">BAST/CBM/{{ date('Y') }}/{{ str_pad($bastAssignment->id, 4, '0', STR_PAD_LEFT) }}</div>
                            <div style="font-size:.75rem;color:#475569;margin-top:.15rem;">Tgl: {{ $bastAssignment->assigned_at ? $bastAssignment->assigned_at->format('d M Y') : now()->format('d M Y') }}</div>
                        </div>
                    </div>

                    <div class="as-detail-stack">
                        <div style="font-size:.82rem;line-height:1.5;color:var(--cbm-text-muted);">
                            Serah terima barang inventaris Cluster Cabin Maintenance Batam Aero Technic:
                        </div>

                        <div class="as-grid-2" style="align-items:stretch;">
                            {{-- Card 1: Pihak Serah Terima --}}
                            <div class="as-detail-card">
                                <div class="as-detail-card-head">
                                    <span class="as-detail-card-title">Pihak Serah Terima</span>
                                </div>
                                <div class="as-kv-grid">
                                    <div class="as-kv-item full">
                                        <div class="as-kv-lbl">Yang Menyerahkan</div>
                                        <div class="as-kv-val">Admin Aset CBM BAT</div>
                                    </div>
                                    <div class="as-kv-item full">
                                        <div class="as-kv-lbl">Yang Menerima</div>
                                        <div class="as-kv-val">{{ $bastAssignment->holder_name }}</div>
                                        @if($bastAssignment->employee)
                                            <div class="kd-sub">NIK: {{ $bastAssignment->employee->nik }} &middot; {{ $bastAssignment->employee->station }}</div>
                                        @endif
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Tgl Serah Terima</div>
                                        <div class="as-kv-val">{{ $bastAssignment->assigned_at ? $bastAssignment->assigned_at->format('d M Y') : now()->format('d M Y') }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Batas Pemakaian</div>
                                        <div class="as-kv-val">{{ $bastAssignment->due_back ? $bastAssignment->due_back->format('d M Y') : '-' }}</div>
                                    </div>
                                    <div class="as-kv-item full">
                                        <div class="as-kv-lbl">Keperluan</div>
                                        <div class="as-kv-val" style="font-weight:500;">{{ $bastAssignment->notes ?: 'Operasional CBM' }}</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Card 2: Detail Barang --}}
                            <div class="as-detail-card">
                                <div class="as-detail-card-head">
                                    <span class="as-detail-card-title">Detail Barang</span>
                                </div>
                                <div class="as-kv-grid">
                                    <div class="as-kv-item full">
                                        <div class="as-kv-lbl">Kode Aset</div>
                                        <div class="as-kv-val" style="font-family:monospace;color:var(--cbm-blue);">{{ $bastAssignment->asset?->code }}</div>
                                    </div>
                                    <div class="as-kv-item full">
                                        <div class="as-kv-lbl">Nama Barang</div>
                                        <div class="as-kv-val">{{ $bastAssignment->asset?->name }}</div>
                                    </div>
                                    <div class="as-kv-item full">
                                        <div class="as-kv-lbl">Merek / Tipe / SN</div>
                                        <div class="as-kv-val">{{ $bastAssignment->asset?->brand ?: '-' }} &middot; {{ $bastAssignment->asset?->type ?: '-' }} &middot; SN: {{ $bastAssignment->asset?->serial_no ?: '-' }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Jumlah</div>
                                        <div class="as-kv-val">{{ $bastAssignment->qty }} {{ $bastAssignment->asset?->unit ?: 'unit' }}</div>
                                    </div>
                                    <div class="as-kv-item">
                                        <div class="as-kv-lbl">Kondisi</div>
                                        <div class="as-kv-val">
                                            <span class="as-chip as-chip-good">Good</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="kd-sub" style="line-height:1.5;">
                            Pihak Kedua bertanggung jawab menjaga dan menggunakan barang sesuai ketentuan perusahaan.
                        </div>
                    </div>

                    {{-- Print-Only 3-Column Signatures --}}
                    <div class="as-print-only as-doc-signatures">
                        <div class="as-sig-col">
                            <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;">Yang Menyerahkan</div>
                            <div style="font-size:.7rem;margin-top:.15rem;">Admin Aset CBM</div>
                            <div class="as-sig-line"></div>
                            <div style="font-size:.8rem;font-weight:700;">{{ auth()->user()->name ?? 'Pengelola Aset' }}</div>
                        </div>
                        <div class="as-sig-col">
                            <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;">Yang Menerima</div>
                            <div style="font-size:.7rem;margin-top:.15rem;">Penerima Aset</div>
                            <div class="as-sig-line"></div>
                            <div style="font-size:.8rem;font-weight:700;">{{ $bastAssignment->holder_name }}</div>
                        </div>
                        <div class="as-sig-col">
                            <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;">Mengetahui</div>
                            <div style="font-size:.7rem;margin-top:.15rem;">Leader CBM</div>
                            <div class="as-sig-line"></div>
                            <div style="font-size:.8rem;font-weight:700;">Leader Cabin Maintenance</div>
                        </div>
                    </div>
                </div>

                {{-- Sticky Footer --}}
                <div class="cbm-modal-footer as-no-print" style="justify-content:space-between;">
                    <div class="kd-sub">BAST Aset CBM</div>
                    <div style="display:flex;gap:.5rem;">
                        <button type="button" wire:click="closeBast" class="mod-btn-outline">
                            Tutup
                        </button>
                        <button type="button" onclick="window.print()" class="mod-btn-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                            Cetak BAST
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- MODAL CATAT PEMELIHARAAN / PERBAIKAN ASET --}}
    {{-- ========================================================================= --}}
    <x-master.modal
        :show="$isMaintenanceModalOpen"
        title="Catat Servis / Perbaikan"
        subtitle="Catat kerusakan, tindakan servis, dan kondisi akhir barang"
        submit="saveMaintenance"
        close="closeMaintenanceModal"
        submit-label="Simpan"
        max-width="40rem"
    >
        <div class="as-grid-2">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="m-type">Jenis Servis *</label>
                <div class="cbm-select-wrap">
                    <select id="m-type" wire:model="maintenanceType" class="cbm-form-select">
                        @foreach(app(\App\Services\Master\MasterSettings::class)->options('asset_maintenance_type') as $mtCode => $mtLabel)
                            <option value="{{ $mtCode }}">{{ $mtLabel }}</option>
                        @endforeach
                    </select>
                </div>
                @error('maintenanceType')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="m-reporter">Pelapor *</label>
                <input id="m-reporter" type="text" wire:model="reporterName" class="cbm-form-input" placeholder="Nama pelapor / teknisi" required>
                @error('reporterName')<span class="mod-field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="as-grid-2">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="m-cond-before">Kondisi Sebelum *</label>
                <div class="cbm-select-wrap">
                    <select id="m-cond-before" wire:model="mConditionBefore" class="cbm-form-select">
                        @foreach(app(\App\Services\Master\MasterSettings::class)->options('asset_condition') as $condCode => $condLabel)
                            <option value="{{ $condCode }}">{{ $condLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="m-cond-after">Kondisi Sesudah *</label>
                <div class="cbm-select-wrap">
                    <select id="m-cond-after" wire:model="mConditionAfter" class="cbm-form-select">
                        @foreach(app(\App\Services\Master\MasterSettings::class)->options('asset_condition') as $condCode => $condLabel)
                            <option value="{{ $condCode }}">{{ $condLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="kd-sub" style="font-size:.72rem;margin-top:.2rem;">Kondisi aset otomatis ikut berubah.</div>
            </div>
        </div>

        <div class="cbm-form-group">
            <label class="cbm-form-label" for="m-issue">Kendala / Kerusakan *</label>
            <textarea id="m-issue" wire:model="issueDescription" class="cbm-form-textarea" rows="2" placeholder="Contoh: Kipas berbunyi, layar blank, engsel patah..." required></textarea>
            @error('issueDescription')<span class="mod-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="cbm-form-group">
            <label class="cbm-form-label" for="m-action">Tindakan Perbaikan</label>
            <textarea id="m-action" wire:model="actionTaken" class="cbm-form-textarea" rows="2" placeholder="Contoh: Ganti thermal paste, perbaiki kabel power..."></textarea>
        </div>

        <div class="cbm-form-group">
            <label class="cbm-form-label" for="m-vendor">Teknisi / Vendor</label>
            <input id="m-vendor" type="text" wire:model="technicianVendor" class="cbm-form-input" placeholder="Internal CBM / nama vendor">
        </div>

        <div class="as-grid-3" style="margin-bottom:0;">
            <div class="cbm-form-group" style="margin-bottom:0;">
                <label class="cbm-form-label" for="m-status">Status *</label>
                <div class="cbm-select-wrap">
                    <select id="m-status" wire:model="maintenanceStatus" class="cbm-form-select">
                        <option value="IN_PROGRESS">Dikerjakan</option>
                        <option value="COMPLETED">Selesai</option>
                        <option value="WAITING_PARTS">Tunggu Part</option>
                    </select>
                </div>
            </div>
            <div class="cbm-form-group" style="margin-bottom:0;">
                <label class="cbm-form-label" for="m-start">Tgl Mulai</label>
                <input id="m-start" type="date" wire:model="startedAt" class="cbm-form-input">
            </div>
            <div class="cbm-form-group" style="margin-bottom:0;">
                <label class="cbm-form-label" for="m-done">Tgl Selesai</label>
                <input id="m-done" type="date" wire:model="completedAt" class="cbm-form-input">
            </div>
        </div>
    </x-master.modal>

    {{-- ========================================================================= --}}
    {{-- MODAL IN-APP CAMERA SCANNER (QR CODE & BARCODE SCANNER) --}}
    {{-- ========================================================================= --}}
    @if($isScannerOpen)
        <div
            class="cbm-modal-overlay"
            style="display:flex;"
            role="dialog"
            aria-modal="true"
            aria-label="Scan QR dan Barcode"
            x-data="{
                hasCamera: false,
                isScanning: true,
                errorMessage: '',
                manualCode: '',
                detectorSupported: ('BarcodeDetector' in window),
                stream: null,
                checkInterval: null,
                initCamera() {
                    const video = this.$refs.videoElem;
                    const self = this;
                    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                        this.errorMessage = 'Browser tidak mendukung kamera. Gunakan kamera bawaan HP untuk memindai QR, atau ketik kode aset secara manual di bawah.';
                        return;
                    }
                    const attachStream = (stream) => {
                        self.stream = stream;
                        if (video) {
                            video.srcObject = stream;
                            video.setAttribute('playsinline', true);
                            video.play().catch(() => {});
                            self.hasCamera = true;
                            self.startDetecting();
                        }
                    };
                    navigator.mediaDevices.getUserMedia({
                        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }
                    }).then(attachStream).catch(() => {
                        navigator.mediaDevices.getUserMedia({ video: true })
                            .then(attachStream)
                            .catch((err) => {
                                console.error('Camera access error:', err);
                                self.errorMessage = 'Kamera tidak aktif atau izin ditolak. Aktifkan izin kamera, gunakan Google Lens atau kamera HP, atau ketik kode aset manual di bawah.';
                            });
                    });
                },
                stopCamera() {
                    this.isScanning = false;
                    if (this.checkInterval) {
                        clearInterval(this.checkInterval);
                        this.checkInterval = null;
                    }
                    if (this.stream) {
                        this.stream.getTracks().forEach(t => t.stop());
                        this.stream = null;
                    }
                },
                startDetecting() {
                    const video = this.$refs.videoElem;
                    const self = this;
                    if (!this.detectorSupported) {
                        this.errorMessage = 'Browser ini belum mendukung deteksi QR kamera langsung di dalam halaman. Gunakan aplikasi kamera bawaan HP untuk memindai stiker QR, atau ketik kode aset secara manual di bawah.';
                        return;
                    }
                    try {
                        const detector = new window.BarcodeDetector({
                            formats: ['qr_code', 'code_128', 'code_39', 'ean_13', 'data_matrix']
                        });
                        self.checkInterval = setInterval(async () => {
                            if (!self.isScanning || !self.stream) {
                                if (self.checkInterval) clearInterval(self.checkInterval);
                                return;
                            }
                            if (video && video.readyState >= 2) {
                                try {
                                    const codes = await detector.detect(video);
                                    if (codes && codes.length > 0) {
                                        const rawVal = codes[0].rawValue;
                                        self.onCodeFound(rawVal);
                                    }
                                } catch (e) {}
                            }
                        }, 200);
                    } catch (e) {
                        console.warn('BarcodeDetector error:', e);
                    }
                },
                onCodeFound(val) {
                    if (!this.isScanning) return;
                    this.isScanning = false;
                    this.playBeep();
                    this.stopCamera();
                    $wire.scanCode(val);
                },
                playBeep() {
                    try {
                        const ctx = new (window.AudioContext || window.webkitAudioContext)();
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(880, ctx.currentTime);
                        gain.gain.setValueAtTime(0.25, ctx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.15);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start();
                        osc.stop(ctx.currentTime + 0.15);
                    } catch(e) {}
                },
                onFileSelected(e) {
                    const file = e.target.files[0];
                    if (!file) return;
                    const self = this;
                    const img = new Image();
                    img.onload = async () => {
                        if (self.detectorSupported) {
                            try {
                                const detector = new window.BarcodeDetector({ formats: ['qr_code', 'code_128', 'code_39'] });
                                const codes = await detector.detect(img);
                                if (codes && codes.length > 0) {
                                    self.onCodeFound(codes[0].rawValue);
                                    return;
                                }
                            } catch (e) {}
                        }
                        alert('QR / Barcode tidak terbaca oleh browser ini. Gunakan kamera bawaan HP atau ketik kode manual di kolom bawah.');
                    };
                    img.src = URL.createObjectURL(file);
                },
                submitManual() {
                    if (this.manualCode.trim()) {
                        this.onCodeFound(this.manualCode.trim());
                    }
                }
            }"
            x-init="initCamera()"
            x-on:keydown.escape.window="stopCamera(); $wire.closeScanner();"
            x-on:click.self="stopCamera(); $wire.closeScanner();"
            x-on:unmounted="stopCamera()"
        >
            <div class="cbm-modal-panel" style="max-width:32rem;" @click.stop>
                {{-- Sticky Header --}}
                <div class="cbm-modal-header">
                    <div style="display:flex;align-items:center;gap:.6rem;min-width:0;">
                        <div style="width:2.1rem;height:2.1rem;border-radius:.55rem;background:rgba(59,130,246,0.12);color:var(--cbm-blue);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path><circle cx="12" cy="13" r="4"></circle></svg>
                        </div>
                        <div style="min-width:0;">
                            <div class="cbm-modal-title">Scan QR &amp; Barcode</div>
                            <div class="cbm-modal-subtitle">Arahkan kamera ke stiker aset</div>
                        </div>
                    </div>
                    <button type="button" @click="stopCamera(); $wire.closeScanner();" class="cbm-modal-close" aria-label="Tutup">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Scrollable Body --}}
                <div class="cbm-modal-body">
                    <div class="as-scanner-viewport">
                        <video x-ref="videoElem" class="as-scanner-video" autoplay playsinline muted></video>
                        <div class="as-scanner-frame"></div>
                        <div class="as-scanner-laser"></div>

                        <template x-if="errorMessage">
                            <div style="position:absolute;inset:0;background:rgba(0,0,0,0.85);color:#ffffff;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:1.5rem;text-align:center;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#f87171" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:.5rem;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                                <div style="font-size:.84rem;font-weight:700;" x-text="errorMessage"></div>
                            </div>
                        </template>
                    </div>

                    <div style="text-align:center;margin-top:.65rem;">
                        <span class="kd-sub" style="font-size:.75rem;">
                            Posisikan QR / Barcode di dalam kotak
                        </span>
                    </div>

                    <div style="margin-top:1.1rem;padding-top:1rem;border-top:1px dashed var(--cbm-divider);">
                        <div style="display:flex;gap:.5rem;align-items:center;margin-bottom:.75rem;">
                            <label style="flex:1;display:inline-flex;align-items:center;justify-content:center;gap:.35rem;padding:.55rem .75rem;border-radius:.65rem;border:1px dashed var(--cbm-card-border);background:var(--cbm-input-bg);color:var(--cbm-text);cursor:pointer;font-size:.8rem;font-weight:700;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                                <span>Upload Foto Stiker</span>
                                <input type="file" accept="image/*" @change="onFileSelected($event)" style="display:none;">
                            </label>
                        </div>

                        <div style="display:flex;gap:.45rem;">
                            <input
                                type="text"
                                x-model="manualCode"
                                @keydown.enter.prevent="submitManual()"
                                class="cbm-form-input"
                                placeholder="Ketik kode aset, contoh AST-2025-0001"
                                style="font-size:.84rem;"
                            >
                            <button type="button" @click="submitManual()" class="mod-btn-primary" style="flex-shrink:0;">
                                Buka
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
