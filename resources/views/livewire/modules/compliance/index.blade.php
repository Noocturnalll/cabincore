<div
    x-data="{
        lb: { open: false, src: '', srcs: [], idx: 0, openUrl: '', title: '', loading: false, failed: false },
        openLightbox(driveId, fallbackUrl, openUrl, title) {
            const srcs = driveId ? [
                `https://drive.google.com/thumbnail?id=${driveId}&sz=w1600`,
                `https://lh3.googleusercontent.com/d/${driveId}=w1600`,
                `https://drive.google.com/thumbnail?id=${driveId}&sz=w800`
            ] : (fallbackUrl ? [fallbackUrl] : []);
            this.lb = {
                open: true,
                src: srcs[0] || '',
                srcs,
                idx: 0,
                openUrl: openUrl || fallbackUrl || '',
                title: title || 'Preview Foto',
                loading: srcs.length > 0,
                failed: srcs.length === 0
            };
        },
        lbLoaded() {
            this.lb.loading = false;
            this.lb.failed = false;
        },
        lbError() {
            if (!this.lb.open) return;
            const nextIdx = this.lb.idx + 1;
            if (nextIdx < this.lb.srcs.length) {
                this.lb.idx = nextIdx;
                this.lb.src = this.lb.srcs[nextIdx];
            } else {
                this.lb.loading = false;
                this.lb.failed = true;
            }
        },
        closeLightbox() {
            this.lb.open = false;
            this.lb.src = '';
        }
    }"
    @keydown.escape.window="if (lb.open) { closeLightbox(); }"
>
    @php
        $isExtra = $unit === 'EXTRA';
        $unitLabel = $units[$unit]['label'] ?? $unit;
        $pctColor = fn (?float $p): string => $p === null ? 'var(--cbm-text-muted)' : ($p < 50 ? '#ef4444' : ($p < 90 ? '#f59e0b' : '#10b981'));
        $pctBg = fn (?float $p): string => $p === null ? 'rgba(148,163,184,.14)' : ($p < 50 ? 'rgba(239,68,68,.15)' : ($p < 90 ? 'rgba(245,158,11,.16)' : 'rgba(16,185,129,.16)'));
        $pctTone = fn (?float $p): string => $p === null ? 'none' : ($p < 50 ? 'red' : ($p < 90 ? 'yellow' : 'green'));
        $barColor = fn (?float $p): string => $p === null ? '#64748b' : ($p < 50 ? '#ef4444' : ($p < 90 ? '#f59e0b' : '#10b981'));
        $docSlots = [
            '5r' => ['label' => '5R', 'prop' => 'upFile5r', 'value' => $upFile5r],
            'att' => ['label' => 'Att List', 'prop' => 'upFileAtt', 'value' => $upFileAtt],
            'brf' => ['label' => 'Briefing', 'prop' => 'upFileBrf', 'value' => $upFileBrf],
        ];
    @endphp

    <style>
        /* ── Scoped Briefing & 5R Compliance Styles (CBM Theme Tokens) ── */
        .cp-top-controls {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            flex-wrap: wrap;
        }
        .cp-seg {
            display: inline-flex;
            align-items: center;
            background: var(--cbm-input-bg, #1e2a40);
            border: 1px solid var(--cbm-card-border, #34333C);
            border-radius: 0.65rem;
            padding: 3px;
            gap: 3px;
            overflow-x: auto;
            max-width: 100%;
            scrollbar-width: none;
        }
        .cp-seg::-webkit-scrollbar { display: none; }
        .cbm-light .cp-seg {
            background: #f1f5f9 !important;
            border-color: #cbd5e1 !important;
        }
        .cp-seg-btn {
            border: 0;
            background: transparent;
            color: var(--cbm-text-muted);
            font-size: 0.78rem;
            font-weight: 700;
            padding: 0.4rem 0.9rem;
            border-radius: 0.48rem;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.16s ease;
        }
        .cp-seg-btn:hover { color: var(--cbm-text); }
        .cp-seg-btn.is-active {
            background: var(--cbm-blue, #0284c7);
            color: #ffffff !important;
            box-shadow: 0 2px 8px rgba(2, 132, 199, 0.35);
        }
        .cp-month-nav {
            display: inline-flex;
            align-items: center;
            background: var(--cbm-input-bg, #1e2a40);
            border: 1px solid var(--cbm-card-border, #34333C);
            border-radius: 0.65rem;
            padding: 3px;
            gap: 2px;
        }
        .cbm-light .cp-month-nav {
            background: #ffffff !important;
            border-color: #cbd5e1 !important;
        }
        .cp-month-btn {
            border: 0;
            background: transparent;
            width: 2rem;
            height: 2rem;
            border-radius: 0.45rem;
            color: var(--cbm-text-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .cp-month-btn:hover:not(:disabled) {
            background: var(--cbm-nav-hover);
            color: var(--cbm-blue);
        }
        .cp-month-btn:disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }
        .cp-month-label {
            min-width: 8.5rem;
            text-align: center;
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--cbm-text);
            padding: 0 0.25rem;
        }

        /* Sub-nav primary tabs */
        .cp-tabs-bar {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            background: var(--cbm-input-bg, #1e2a40);
            border: 1px solid var(--cbm-card-border, #34333C);
            border-radius: 0.75rem;
            padding: 0.3rem;
            margin-bottom: 1.15rem;
            max-width: 100%;
            overflow-x: auto;
            scrollbar-width: none;
        }
        .cp-tabs-bar::-webkit-scrollbar { display: none; }
        .cbm-light .cp-tabs-bar {
            background: #ffffff !important;
            border-color: #cbd5e1 !important;
        }
        .cp-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            border: 0;
            background: transparent;
            color: var(--cbm-text-muted);
            font-size: 0.82rem;
            font-weight: 700;
            padding: 0.5rem 1rem;
            border-radius: 0.55rem;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.18s ease;
        }
        .cp-tab-btn:hover { color: var(--cbm-text); background: var(--cbm-nav-hover); }
        .cp-tab-btn.is-active {
            background: var(--cbm-blue, #0284c7);
            color: #ffffff !important;
            box-shadow: 0 3px 10px rgba(2, 132, 199, 0.35);
        }
        .cp-tab-count {
            font-size: 0.68rem;
            font-weight: 800;
            padding: 0.1rem 0.48rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            color: inherit;
        }
        .cbm-light .cp-tab-btn:not(.is-active) .cp-tab-count {
            background: #e2e8f0;
            color: #475569;
        }

        /* Matrix grid */
        .cp-grid-wrap {
            overflow: auto;
            max-height: calc(100vh - 16rem);
            border-radius: 0 0 0.9rem 0.9rem;
        }
        .cp-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.75rem;
            font-variant-numeric: tabular-nums;
        }
        .cp-grid th, .cp-grid td {
            padding: 0.4rem 0.45rem;
            text-align: center;
            border-bottom: 1px solid var(--cbm-card-border, #34333C);
            border-right: 1px solid var(--cbm-card-border, #34333C);
            white-space: nowrap;
        }
        .cbm-light .cp-grid th, .cbm-light .cp-grid td {
            border-bottom-color: #cbd5e1;
            border-right-color: #cbd5e1;
        }
        .cp-grid thead th {
            position: sticky;
            top: 0;
            background: var(--cbm-card-bg-elevated, #2C2B33);
            color: var(--cbm-text);
            font-weight: 800;
            height: 2rem;
            z-index: 3;
        }
        .cbm-light .cp-grid thead th {
            background: #f1f5f9 !important;
            color: #0f172a !important;
        }
        .cp-grid thead tr:nth-child(2) th {
            top: 2rem;
            left: auto;
            color: var(--cbm-text-muted);
            font-size: 0.68rem;
            font-weight: 700;
            text-align: center;
            padding: 0.35rem 0.3rem;
            min-width: 2rem;
            z-index: 2;
        }
        .cp-grid thead tr:first-child th:first-child,
        .cp-grid tbody td:first-child,
        .cp-grid tfoot td:first-child {
            position: sticky;
            left: 0;
            z-index: 4;
            text-align: left;
            padding: 0.4rem 0.75rem;
            background: var(--cbm-card-bg, #222127);
            color: var(--cbm-text-muted);
            font-weight: 600;
            min-width: 6.8rem;
        }
        .cbm-light .cp-grid td:first-child {
            background: #ffffff !important;
            color: #334155 !important;
        }
        .cp-grid thead tr:first-child th:first-child {
            z-index: 6;
            background: var(--cbm-card-bg-elevated, #2C2B33);
            text-align: center;
        }
        .cbm-light .cp-grid thead tr:first-child th:first-child {
            background: #f1f5f9 !important;
        }
        .cp-grid tr.is-today td:first-child {
            color: var(--cbm-blue, #38bdf8) !important;
            font-weight: 800;
        }
        .cp-grid tr.is-today td:first-child::after {
            content: " •";
        }
        .cp-grid td:last-child, .cp-grid th:last-child { border-right: 0; }
        .cp-grid tbody tr:last-child td { border-bottom: 0; }
        .cp-grid tfoot td {
            position: sticky;
            bottom: 0;
            z-index: 3;
            background: var(--cbm-card-bg-elevated, #2C2B33);
            font-weight: 800;
            border-top: 2px solid var(--cbm-border, #475569);
            border-bottom: 0;
            padding: 0.5rem 0.35rem;
        }
        .cbm-light .cp-grid tfoot td {
            background: #f1f5f9 !important;
            border-top-color: #94a3b8;
        }
        .cp-grid tfoot td:first-child {
            z-index: 5;
            background: var(--cbm-card-bg-elevated, #2C2B33);
            color: var(--cbm-text);
        }
        .cbm-light .cp-grid tfoot td:first-child {
            background: #f1f5f9 !important;
            color: #0f172a !important;
        }

        /* Cell states */
        .cp-cell-btn {
            min-width: 2rem;
            height: 1.95rem;
            cursor: pointer;
            font-weight: 800;
            user-select: none;
            transition: filter 0.12s ease, background 0.12s ease;
        }
        .cp-cell-btn:hover { filter: brightness(1.12); }
        .cp-cell-ok {
            background: rgba(16, 185, 129, 0.18);
            color: #34d399;
        }
        .cbm-light .cp-cell-ok {
            background: #d1fae5;
            color: #059669;
        }
        .cp-cell-part {
            background: rgba(245, 158, 11, 0.2);
            color: #fbbf24;
        }
        .cbm-light .cp-cell-part {
            background: #fef3c7;
            color: #d97706;
        }
        .cp-cell-empty {
            color: var(--cbm-text-muted);
            opacity: 0.65;
        }
        .cp-cell-empty:hover {
            background: var(--cbm-nav-hover);
            color: var(--cbm-blue);
            opacity: 1;
        }
        .cp-cell-off {
            color: var(--cbm-text-muted);
            font-size: 0.62rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            background: repeating-linear-gradient(135deg, transparent 0 5px, rgba(148, 163, 184, 0.12) 5px 10px);
        }
        .cp-cell-off.is-manual {
            cursor: pointer;
            color: #f59e0b;
        }
        .cp-cell-readonly { cursor: default; }

        /* Dashboard stats & insights */
        .cp-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr));
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        .cp-kpi-card {
            position: relative;
            padding: 0.85rem 1rem 0.85rem 1.15rem;
            overflow: hidden;
        }
        .cp-kpi-card::before {
            content: "";
            position: absolute;
            left: 0;
            top: 0.65rem;
            bottom: 0.65rem;
            width: 3px;
            border-radius: 0 3px 3px 0;
            background: var(--cbm-blue, #0284c7);
        }
        .cp-kpi-card.tone-red::before { background: #ef4444; }
        .cp-kpi-card.tone-yellow::before { background: #f59e0b; }
        .cp-kpi-card.tone-green::before { background: #10b981; }
        .cp-kpi-label {
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--cbm-text-muted);
            margin-bottom: 0.2rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .cp-kpi-val {
            font-size: 1.55rem;
            font-weight: 800;
            line-height: 1.15;
            font-variant-numeric: tabular-nums;
            color: var(--cbm-text);
        }
        .cp-insights-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(16.5rem, 1fr));
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        .cp-rk-row {
            display: grid;
            grid-template-columns: 1.55rem 3.4rem 1fr 3rem 2.7rem;
            align-items: center;
            gap: 0.55rem;
            padding: 0.42rem 0;
            font-size: 0.78rem;
        }
        .cp-rk-row + .cp-rk-row {
            border-top: 1px solid var(--cbm-divider, rgba(99, 130, 180, 0.14));
        }
        .cp-rk-badge {
            width: 1.45rem;
            height: 1.45rem;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.68rem;
            font-weight: 800;
            background: var(--cbm-input-bg);
            color: var(--cbm-text-muted);
        }
        .cp-rk-badge.m1 { background: #fde68a; color: #92400e; }
        .cp-rk-badge.m2 { background: #e2e8f0; color: #334155; }
        .cp-rk-badge.m3 { background: #fed7aa; color: #9a3412; }
        .cp-rk-badge.warn { background: rgba(239, 68, 68, 0.18); color: #ef4444; }
        .cp-meter {
            display: inline-block;
            width: 100%;
            height: 6px;
            background: var(--cbm-input-bg);
            border-radius: 999px;
            overflow: hidden;
            vertical-align: middle;
        }
        .cbm-light .cp-meter { background: #e2e8f0; }
        .cp-meter > i {
            display: block;
            height: 100%;
            border-radius: 999px;
        }
        .cp-report-grid {
            display: grid;
            grid-template-columns: 20.5rem minmax(0, 1fr);
            gap: 1rem;
            align-items: start;
        }
        @media (max-width: 960px) {
            .cp-report-grid { grid-template-columns: minmax(0, 1fr); }
        }
        .cp-card-head {
            padding: 0.85rem 1.15rem;
            background: var(--cbm-card-bg-elevated, #2C2B33);
            border-bottom: 1px solid var(--cbm-divider);
            font-size: 0.76rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--cbm-blue, #38bdf8);
        }
        .cbm-light .cp-card-head {
            background: #f8fafc !important;
            color: #0284c7 !important;
        }
        .cp-sum-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1.15rem;
            border-bottom: 1px solid var(--cbm-divider);
            font-size: 0.82rem;
        }
        .cp-sum-row:last-child { border-bottom: 0; }
        .cp-sum-row span { color: var(--cbm-text-muted); font-weight: 500; }
        .cp-sum-row strong { font-weight: 800; text-align: right; font-variant-numeric: tabular-nums; }

        /* Modal photo slots */
        .cp-slots-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.85rem;
        }
        @media (max-width: 520px) {
            .cp-slots-grid { grid-template-columns: 1fr; }
        }
        .cp-slot-label {
            font-size: 0.76rem;
            font-weight: 800;
            color: var(--cbm-text);
            margin-bottom: 0.4rem;
        }
        .cp-pic-box {
            position: relative;
            aspect-ratio: 1 / 1;
            border: 2px dashed var(--cbm-card-border, #475569);
            border-radius: 0.75rem;
            background: var(--cbm-input-bg, #17161B);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            color: var(--cbm-blue, #38bdf8);
            cursor: pointer;
            overflow: hidden;
            transition: border-color 0.15s ease, background 0.15s ease;
        }
        .cp-pic-box:hover {
            border-color: var(--cbm-blue, #38bdf8);
        }
        .cp-pic-box.has-media {
            border-style: solid;
            border-color: var(--cbm-card-border);
            cursor: zoom-in;
        }
        .cp-pic-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .cp-pic-acts {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.4rem;
            margin-top: 0.4rem;
            min-height: 1.5rem;
            font-size: 0.75rem;
        }
        .cp-file-input {
            position: absolute;
            width: 1px;
            height: 1px;
            opacity: 0;
            overflow: hidden;
        }
        .cp-slot { display: inline-flex; align-items: center; gap: 0.15rem; margin: 0 0.3rem 0.3rem 0; }
        .cp-slot .cp-file { position: absolute; width: 1px; height: 1px; opacity: 0; overflow: hidden; }
        .cp-slot label { cursor: pointer; margin: 0; }
        .cp-slot .cp-x { border: 0; background: transparent; color: #ef4444; cursor: pointer; padding: 0 0.25rem; font-size: 1rem; line-height: 1; }
        .cp-miss { padding: 0.2rem 0.5rem; border-radius: 0.4rem; font-size: 0.75rem; color: #ef4444; background: rgba(239, 68, 68, 0.12); }
        .cp-cell { white-space: normal; min-width: 11rem; }

        /* Lightbox */
        .cp-lb-overlay {
            position: fixed;
            inset: 0;
            z-index: 10020;
            background: rgba(5, 8, 18, 0.92);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.85rem;
            padding: 1.5rem;
            cursor: zoom-out;
        }
        .cp-lb-close {
            position: fixed;
            top: 1rem;
            right: 1rem;
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            cursor: pointer;
        }
        .cp-lb-close:hover { background: rgba(255, 255, 255, 0.28); }
    </style>

    {{-- Header with Unit Segmented Control & Month Switcher --}}
    <x-master.page-header
        title="Briefing & 5R Compliance"
        subtitle="Monitoring kepatuhan harian Briefing, Attendant List, dan 5R terpusat (1 pintu)."
        accent="blue"
        eyebrow="Supporting • Briefing & 5R"
    >
        <div class="cp-top-controls">
            <div class="cp-seg" role="tablist" aria-label="Unit">
                @foreach($units as $key => $cfg)
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $unit === $key ? 'true' : 'false' }}"
                        wire:click="setUnit('{{ $key }}')"
                        class="cp-seg-btn {{ $unit === $key ? 'is-active' : '' }}"
                    >
                        {{ $cfg['short'] ?? $cfg['label'] }}
                    </button>
                @endforeach
            </div>

            <div class="cp-month-nav" aria-label="Pilih Bulan">
                <button type="button" class="cp-month-btn" wire:click="prevMonth" @disabled(!$canPrevMonth) aria-label="Bulan sebelumnya">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <span class="cp-month-label">{{ $monthLabel }}</span>
                <button type="button" class="cp-month-btn" wire:click="nextMonth" aria-label="Bulan berikutnya">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </div>
        </div>
    </x-master.page-header>

    <x-flash />

    {{-- Primary 3 Tabs (matching familiar Apps Script navigation) --}}
    <div class="cp-tabs-bar" role="tablist" aria-label="Menu Briefing Report">
        <button type="button" role="tab" aria-selected="{{ $activeTab === 'input' ? 'true' : 'false' }}" wire:click="setTab('input')" class="cp-tab-btn {{ $activeTab === 'input' ? 'is-active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
            <span>Input Laporan</span>
        </button>

        <button type="button" role="tab" aria-selected="{{ $activeTab === 'dashboard' ? 'true' : 'false' }}" wire:click="setTab('dashboard')" class="cp-tab-btn {{ $activeTab === 'dashboard' ? 'is-active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg>
            <span>Dashboard</span>
        </button>

        <button type="button" role="tab" aria-selected="{{ $activeTab === 'log' ? 'true' : 'false' }}" wire:click="setTab('log')" class="cp-tab-btn {{ $activeTab === 'log' ? 'is-active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
            <span>Log</span>
            <span class="cp-tab-count">{{ $totalMonthEntries }}</span>
        </button>
    </div>

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- TAB 1: INPUT LAPORAN (MONTHLY MATRIX GRID / TAMBAHAN)                    --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'input')
        <div class="mod-card" style="padding:0.85rem 1.1rem; margin-bottom:1rem; display:flex; flex-wrap:wrap; gap:0.65rem; align-items:center; justify-content:space-between;">
            <div style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
                @if($canUpload)
                    <button type="button" wire:click="openUploadModal" class="mod-btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        <span>Upload Foto</span>
                    </button>
                @endif

                @if($canSync)
                    <button type="button" wire:click="syncNow" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="syncNow">
                        <span wire:loading.remove wire:target="syncNow">Sinkron Sheet {{ $unit }}</span>
                        <span wire:loading wire:target="syncNow"><span class="cbm-spinner"></span> Membaca sheet...</span>
                    </button>
                @endif

                <button type="button" wire:click="$refresh" class="mod-btn-outline">Refresh</button>

                @if(!$isExtra && !empty($matrix['stations']))
                    <button type="button" wire:click="exportCsv" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="exportCsv">
                        Export CSV
                    </button>
                @endif
            </div>

            <div class="mod-subtitle" style="font-size:0.75rem;">
                @if($isExtra)
                    Tambahan: bukti di luar rutinitas harian (tanpa target)
                @elseif($canUpload)
                    Klik sel untuk upload/lihat &bull; Klik kanan sel untuk tandai OFF / ON (OFF tidak dihitung)
                @else
                    Mode lihat saja &bull; Klik sel berisi foto untuk preview
                @endif
                @if(in_array($unit, ['AIEC', 'CBM'], true) && $setting->last_synced_at)
                    &bull; Sinkron terakhir: {{ $setting->last_synced_at->diffForHumans() }}
                @endif
            </div>
        </div>

        @if($isExtra)
            @if($canUpload)
                <div class="mod-card" style="padding:1rem 1.15rem; margin-bottom:1rem;">
                    <div style="font-weight:700; font-size:0.9rem; margin-bottom:0.65rem; color:var(--cbm-text);">Tambah baris bukti</div>
                    <form wire:submit="addExtra" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(10rem, 1fr)); gap:0.65rem; align-items:end;">
                        <div class="cbm-form-group" style="margin:0;">
                            <label class="cbm-form-label" for="cx-sta">Station</label>
                            <input id="cx-sta" list="cx-stations" type="text" wire:model="extraStation" class="cbm-form-input" maxlength="4" placeholder="CGK" style="text-transform:uppercase;">
                            <datalist id="cx-stations">@foreach($stationOptions as $code)<option value="{{ $code }}">@endforeach</datalist>
                            @error('extraStation')<span class="mod-field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="cbm-form-group" style="margin:0;">
                            <label class="cbm-form-label" for="cx-date">Tanggal</label>
                            <input id="cx-date" type="date" wire:model="extraDate" class="cbm-form-input" max="{{ now()->toDateString() }}">
                            @error('extraDate')<span class="mod-field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="cbm-form-group" style="margin:0;">
                            <label class="cbm-form-label" for="cx-shift">Shift</label>
                            <select id="cx-shift" wire:model="extraShift" class="cbm-form-input">@foreach($shifts as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select>
                        </div>
                        <div class="cbm-form-group" style="margin:0;">
                            <label class="cbm-form-label" for="cx-note">Keterangan</label>
                            <input id="cx-note" type="text" wire:model="extraNote" class="cbm-form-input" maxlength="200" placeholder="Opsional">
                        </div>
                        <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="addExtra">Tambah</button>
                    </form>
                </div>
            @endif

            <div class="mod-card mod-card-accent-blue">
                <div class="mod-table-wrap">
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>TANGGAL</th>
                                <th>STATION</th>
                                <th>SHIFT</th>
                                <th>KETERANGAN</th>
                                <th>BUKTI</th>
                                <th style="text-align:right;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($extraEntries as $e)
                                <tr wire:key="ce-{{ $e->id }}">
                                    <td style="white-space:nowrap;">{{ $e->work_date->format('D, d M Y') }}</td>
                                    <td><strong>{{ $e->station }}</strong></td>
                                    <td>{{ $e->shift }}</td>
                                    <td class="mod-subtitle">{{ $e->note ?: '-' }}</td>
                                    <td class="cp-cell">
                                        @foreach($documents as $doc => $label)
                                            @include('livewire.modules.compliance.slot', ['url' => $e->{'url_'.$doc}, 'doc' => $doc, 'label' => $label, 'key' => 'e'.$e->id.'_'.$doc, 'entryId' => $e->id])
                                        @endforeach
                                    </td>
                                    <td style="text-align:right; white-space:nowrap;">
                                        <button type="button" wire:click="openViewModal({{ $e->id }})" class="mod-action-btn">Lihat</button>
                                        @if($canUpload)
                                            <button type="button" wire:click="deleteEntry({{ $e->id }})" wire:confirm="Hapus entry tambahan ini?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="mod-empty">
                                            <div class="mod-empty-title">Belum ada bukti tambahan</div>
                                            <div class="mod-empty-sub">Tambahkan baris di atas atau gunakan tombol Upload Foto.</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="mod-card mod-card-accent-blue">
                @if(empty($matrix['stations']))
                    <div class="mod-empty">
                        <div class="mod-empty-title">Belum ada jadwal {{ $unitLabel }}</div>
                        <div class="mod-empty-sub">
                            @if($unit === 'PAINTING')
                                Roster {{ $unitLabel }} belum memuat shift pada bulan {{ $monthLabel }}. Impor roster terlebih dahulu.
                            @else
                                Tidak ada stasiun aktif yang sesuai dengan akses Anda.
                            @endif
                        </div>
                    </div>
                @else
                    <div class="cp-grid-wrap">
                        <table class="cp-grid">
                            <thead>
                                <tr>
                                    <th rowspan="2">Tanggal</th>
                                    @foreach($matrix['stations'] as $code => $cfg)
                                        <th colspan="{{ count($cfg['shifts']) }}" wire:key="cs-{{ $unit }}-{{ $code }}">{{ $code }}</th>
                                    @endforeach
                                </tr>
                                <tr>
                                    @foreach($matrix['stations'] as $code => $cfg)
                                        @foreach($cfg['shifts'] as $sh)
                                            <th title="{{ $code }} - {{ $sh }}">{{ strtoupper(substr($sh, 0, 1)) }}</th>
                                        @endforeach
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($matrix['days'] as $day)
                                    <tr class="{{ $day['is_today'] ? 'is-today' : '' }}">
                                        <td>{{ $day['label'] }}</td>
                                        @foreach($matrix['stations'] as $code => $cfg)
                                            @foreach($cfg['shifts'] as $sh)
                                                @php
                                                    $cell = $day['cells'][$code.'|'.$sh];
                                                    $st = $cell['status'];
                                                @endphp
                                                @if($st === 'auto_off')
                                                    <td class="cp-cell-off" title="OFF otomatis (jadwal)">OFF</td>
                                                @elseif($st === 'manual_off')
                                                    <td
                                                        class="cp-cell-off is-manual"
                                                        @if($canUpload)
                                                            wire:click="toggleCellOff('{{ $code }}', '{{ $day['date'] }}', '{{ $sh }}')"
                                                            @contextmenu.prevent="$wire.toggleCellOff('{{ $code }}', '{{ $day['date'] }}', '{{ $sh }}')"
                                                            title="OFF manual. Klik untuk mengaktifkan kembali (ON)."
                                                        @else
                                                            title="OFF manual"
                                                        @endif
                                                    >OFF</td>
                                                @elseif($st === 'complete')
                                                    <td
                                                        class="cp-cell-btn cp-cell-ok"
                                                        wire:click="openViewModal({{ $cell['entry_id'] }})"
                                                        @if($canUpload)
                                                            @contextmenu.prevent="$wire.toggleCellOff('{{ $code }}', '{{ $day['date'] }}', '{{ $sh }}')"
                                                        @endif
                                                        title="{{ $code }} {{ $day['date'] }} {{ $sh }} - Lengkap 3/3 foto"
                                                    >
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="display:inline-block;vertical-align:-2px;"><polyline points="20 6 9 17 4 12"/></svg>
                                                    </td>
                                                @elseif($st === 'partial')
                                                    <td
                                                        class="cp-cell-btn cp-cell-part"
                                                        wire:click="openViewModal({{ $cell['entry_id'] }})"
                                                        @if($canUpload)
                                                            @contextmenu.prevent="$wire.toggleCellOff('{{ $code }}', '{{ $day['date'] }}', '{{ $sh }}')"
                                                        @endif
                                                        title="{{ $code }} {{ $day['date'] }} {{ $sh }} - {{ $cell['photo_count'] }}/3 foto"
                                                    >!</td>
                                                @else
                                                    <td
                                                        class="cp-cell-btn cp-cell-empty {{ $canUpload ? '' : 'cp-cell-readonly' }}"
                                                        @if($canUpload)
                                                            wire:click="openUploadModal('{{ $code }}', '{{ $day['date'] }}', '{{ $sh }}')"
                                                            @contextmenu.prevent="$wire.toggleCellOff('{{ $code }}', '{{ $day['date'] }}', '{{ $sh }}')"
                                                            title="Klik untuk upload foto {{ $code }} {{ $day['date'] }} {{ $sh }}"
                                                        @else
                                                            title="Belum ada foto"
                                                        @endif
                                                    >&middot;</td>
                                                @endif
                                            @endforeach
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td>Compliance</td>
                                    @foreach($matrix['stations'] as $code => $cfg)
                                        @php $fp = $matrix['footer'][$code] ?? null; @endphp
                                        <td colspan="{{ count($cfg['shifts']) }}" style="color:{{ $pctColor($fp) }};">
                                            {{ $fp !== null ? $fp.'%' : '-' }}
                                        </td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>
        @endif
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- TAB 2: DASHBOARD (EXECUTIVE COMPLIANCE REPORT)                           --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'dashboard')
        @php
            $dTotal = $dashboard['report']['total'];
            $avgComp = $dashboard['avg_compliance'];
            $fullPct = $dashboard['full_photo_pct'];
            $lastDay = $dashboard['last_day'];
        @endphp

        <div class="mod-card" style="padding:0.9rem 1.15rem; margin-bottom:1rem; display:flex; flex-wrap:wrap; gap:0.75rem; align-items:center; justify-content:space-between;">
            <div style="font-size:0.95rem; font-weight:800; color:var(--cbm-text);">
                Compliance Report {{ $unitLabel }}
            </div>
            <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                <span class="mod-subtitle" style="font-size:0.78rem;">Filter Period:</span>
                <input type="date" wire:model.live="reportFrom" class="cbm-form-input" style="width:auto; padding:0.38rem 0.65rem;">
                <span class="mod-subtitle" style="font-size:0.78rem;">to</span>
                <input type="date" wire:model.live="reportTo" class="cbm-form-input" style="width:auto; padding:0.38rem 0.65rem;">
            </div>
        </div>

        {{-- 6 KPI Summary Cards --}}
        <div class="cp-kpi-grid">
            <div class="mod-card cp-kpi-card tone-{{ $pctTone($avgComp) }}">
                <div class="cp-kpi-label">Rata-rata compliance</div>
                <div class="cp-kpi-val" style="color:{{ $pctColor($avgComp) }};">{{ $avgComp !== null ? $avgComp.'%' : '-' }}</div>
            </div>
            <div class="mod-card cp-kpi-card">
                <div class="cp-kpi-label">Lengkap dari {{ $dTotal['expected'] }} jadwal</div>
                <div class="cp-kpi-val">{{ $dTotal['complete'] }}</div>
            </div>
            <div class="mod-card cp-kpi-card {{ $dashboard['total_missing'] > 0 ? 'tone-red' : 'tone-green' }}">
                <div class="cp-kpi-label">Belum dikirim</div>
                <div class="cp-kpi-val" style="color:{{ $dashboard['total_missing'] > 0 ? '#ef4444' : 'var(--cbm-text)' }};">{{ $dashboard['total_missing'] }}</div>
            </div>
            <div class="mod-card cp-kpi-card {{ $dashboard['total_incomplete'] > 0 ? 'tone-yellow' : 'tone-green' }}">
                <div class="cp-kpi-label">Foto belum lengkap</div>
                <div class="cp-kpi-val" style="color:{{ $dashboard['total_incomplete'] > 0 ? '#f59e0b' : 'var(--cbm-text)' }};">{{ $dashboard['total_incomplete'] }}</div>
            </div>
            <div class="mod-card cp-kpi-card tone-{{ $pctTone($lastDay['percent'] ?? null) }}">
                <div class="cp-kpi-label">Lengkap {{ $dashboard['last_day_label'] }}</div>
                <div class="cp-kpi-val" style="color:{{ $pctColor($lastDay['percent'] ?? null) }};">
                    {{ ($lastDay['expected'] ?? 0) > 0 ? $lastDay['complete'].'/'.$lastDay['expected'] : '-' }}
                </div>
            </div>
            <div class="mod-card cp-kpi-card tone-{{ $pctTone($fullPct) }}">
                <div class="cp-kpi-label">Kelengkapan foto</div>
                <div class="cp-kpi-val" style="color:{{ $pctColor($fullPct) }};">{{ $fullPct !== null ? $fullPct.'%' : '-' }}</div>
            </div>
        </div>

        {{-- 3 Insight Ranking Cards --}}
        <div class="cp-insights-grid">
            <div class="mod-card" style="padding:0.9rem 1.1rem;">
                <div style="font-size:0.78rem; font-weight:700; color:var(--cbm-text-muted); margin-bottom:0.45rem;">Top 3 Stasiun Terbaik</div>
                @forelse($dashboard['top_stations'] as $idx => $stRow)
                    <div class="cp-rk-row">
                        <span class="cp-rk-badge m{{ $idx + 1 }}">{{ $idx + 1 }}</span>
                        <strong>{{ $stRow['station'] }}</strong>
                        <span class="cp-meter"><i style="width:{{ min(100, (float) $stRow['percent']) }}%; background:{{ $barColor($stRow['percent']) }};"></i></span>
                        <strong style="text-align:right; color:{{ $pctColor($stRow['percent']) }};">{{ $stRow['percent'] }}%</strong>
                        <span class="mod-subtitle" style="text-align:right; font-size:0.7rem;">{{ $stRow['complete'] }}/{{ $stRow['expected'] }}</span>
                    </div>
                @empty
                    <div class="mod-subtitle" style="font-size:0.8rem;">Belum ada data</div>
                @endforelse
            </div>

            <div class="mod-card" style="padding:0.9rem 1.1rem;">
                <div style="font-size:0.78rem; font-weight:700; color:var(--cbm-text-muted); margin-bottom:0.45rem;">Perlu Perhatian</div>
                @forelse($dashboard['low_stations'] as $stRow)
                    <div class="cp-rk-row">
                        <span class="cp-rk-badge warn">!</span>
                        <strong>{{ $stRow['station'] }}</strong>
                        <span class="cp-meter"><i style="width:{{ min(100, (float) $stRow['percent']) }}%; background:{{ $barColor($stRow['percent']) }};"></i></span>
                        <strong style="text-align:right; color:{{ $pctColor($stRow['percent']) }};">{{ $stRow['percent'] }}%</strong>
                        <span class="mod-subtitle" style="text-align:right; font-size:0.7rem;">{{ $stRow['complete'] }}/{{ $stRow['expected'] }}</span>
                    </div>
                @empty
                    <div class="mod-subtitle" style="font-size:0.8rem;">Belum ada data</div>
                @endforelse
            </div>

            <div class="mod-card" style="padding:0.9rem 1.1rem;">
                <div style="font-size:0.78rem; font-weight:700; color:var(--cbm-text-muted); margin-bottom:0.45rem;">Compliance per Shift</div>
                @foreach($dashboard['shift_stats'] as $shName => $shStat)
                    <div class="cp-rk-row" style="grid-template-columns:1.55rem 4rem 1fr 3rem 2.7rem;">
                        <span class="cp-rk-badge">{{ strtoupper(substr($shName, 0, 1)) }}</span>
                        <strong>{{ $shName }}</strong>
                        <span class="cp-meter"><i style="width:{{ min(100, (float) ($shStat['percent'] ?? 0)) }}%; background:{{ $barColor($shStat['percent']) }};"></i></span>
                        <strong style="text-align:right; color:{{ $pctColor($shStat['percent']) }};">{{ $shStat['percent'] !== null ? $shStat['percent'].'%' : '-' }}</strong>
                        <span class="mod-subtitle" style="text-align:right; font-size:0.7rem;">{{ $shStat['complete'] }}/{{ $shStat['expected'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- 2-Column Executive Summary + Station Table --}}
        <div class="cp-report-grid">
            <div class="mod-card" style="padding:0; overflow:hidden;">
                <div class="cp-card-head">Executive Summary</div>
                <div class="cp-sum-row"><span>Analysis Period</span><strong>{{ $fromDate->format('d M') }} &ndash; {{ $toDate->format('d M Y') }}</strong></div>
                <div class="cp-sum-row"><span>Avg Compliance</span><strong style="color:{{ $pctColor($avgComp) }};">{{ $avgComp !== null ? $avgComp.'%' : '-' }}</strong></div>
                <div class="cp-sum-row"><span>Complete Reports (3/3)</span><strong>{{ $dTotal['complete'] }}</strong></div>
                <div class="cp-sum-row"><span>Total Submitted</span><strong>{{ $dTotal['submitted'] }}</strong></div>
                <div class="cp-sum-row"><span>Total Miss</span><strong style="color:{{ $dashboard['total_missing'] > 0 ? '#ef4444' : '#10b981' }};">{{ $dashboard['total_missing'] }}</strong></div>
                <div class="cp-sum-row"><span>Incomplete Photos</span><strong style="color:{{ $dashboard['total_incomplete'] > 0 ? '#f59e0b' : '#10b981' }};">{{ $dashboard['total_incomplete'] }} Reports</strong></div>
                <div class="cp-sum-row"><span>Top Performers</span><strong style="color:#10b981;">{{ !empty($dashboard['top_stations']) ? implode(', ', array_column($dashboard['top_stations'], 'station')) : '-' }}</strong></div>
                <div class="cp-sum-row"><span>Needs Attention</span><strong style="color:#ef4444;">{{ !empty($dashboard['low_stations']) ? implode(', ', array_column($dashboard['low_stations'], 'station')) : '-' }}</strong></div>
            </div>

            <div class="mod-card mod-card-accent-blue" style="padding:0; overflow:hidden;">
                <div class="cp-card-head">Compliance Per Station</div>
                <div class="mod-table-wrap">
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>STATION</th>
                                <th>SHIFT</th>
                                <th>COMPLIANCE</th>
                                <th style="text-align:right;">REPORTS (3/3)</th>
                                <th style="text-align:center;">INCOMPLETE</th>
                                <th style="text-align:center;">STATUS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($dashboard['station_rows'] as $row)
                                <tr wire:key="dash-st-{{ $row['station'] }}" style="cursor:pointer;" wire:click="jumpToStationLog('{{ $row['station'] }}')" title="Klik untuk lihat log {{ $row['station'] }}">
                                    <td><strong>{{ $row['station'] }}</strong></td>
                                    <td class="mod-subtitle">{{ $row['shifts'] ? implode(' / ', $row['shifts']) : '-' }}</td>
                                    <td style="min-width:10rem;">
                                        @if($row['percent'] !== null)
                                            <div style="display:flex; align-items:center; gap:0.55rem;">
                                                <span class="cp-meter" style="max-width:6.5rem;"><i style="width:{{ min(100, (float) $row['percent']) }}%; background:{{ $barColor($row['percent']) }};"></i></span>
                                                <strong style="color:{{ $pctColor($row['percent']) }};">{{ $row['percent'] }}%</strong>
                                            </div>
                                        @else
                                            <span class="mod-subtitle">-</span>
                                        @endif
                                    </td>
                                    <td style="text-align:right;">
                                        @if($isExtra)
                                            {{ $row['submitted'] }}
                                        @else
                                            {{ $row['complete'] }}/{{ $row['expected'] }}
                                        @endif
                                    </td>
                                    <td style="text-align:center;">
                                        @if($row['incomplete'] > 0)
                                            <span style="display:inline-block; padding:0.15rem 0.55rem; border-radius:0.45rem; font-size:0.74rem; font-weight:700; background:rgba(245,158,11,.16); color:#f59e0b;">! {{ $row['incomplete'] }}</span>
                                        @else
                                            <span class="mod-subtitle">-</span>
                                        @endif
                                    </td>
                                    <td style="text-align:center;">
                                        @if($isExtra)
                                            <span class="mod-badge-info">Tambahan</span>
                                        @elseif($row['missing'] > 0)
                                            <span style="display:inline-block; padding:0.15rem 0.55rem; border-radius:0.45rem; font-size:0.74rem; font-weight:700; background:rgba(239,68,68,.16); color:#ef4444;">{{ $row['missing'] }} Miss</span>
                                        @else
                                            <span style="display:inline-flex; align-items:center; gap:0.25rem; padding:0.15rem 0.55rem; border-radius:0.45rem; font-size:0.74rem; font-weight:700; background:rgba(16,185,129,.16); color:#10b981;">OK</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6"><div class="mod-empty"><div class="mod-empty-title">Belum ada data pada periode ini</div></div></td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- TAB 3: LOG RIWAYAT ENTRY                                                 --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'log')
        <div class="mod-card mod-card-accent-blue">
            <div class="mod-toolbar">
                <div class="mod-filters">
                    <div class="mod-field mod-field-search">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                        <input type="search" wire:model.live.debounce.250ms="logSearch" class="mod-search-input" placeholder="Cari stasiun, tanggal, shift..." aria-label="Cari log">
                    </div>

                    <select wire:model.live="logStation" class="cbm-form-input" style="width:auto; min-width:9rem;">
                        <option value="">Semua stasiun</option>
                        @foreach($logStationOptions as $stOpt)
                            <option value="{{ $stOpt }}">{{ $stOpt }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="logShift" class="cbm-form-input" style="width:auto; min-width:8.5rem;">
                        <option value="">Semua shift</option>
                        @foreach($shifts as $shOpt)
                            <option value="{{ $shOpt }}">{{ $shOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mod-meta">
                    <span class="mod-record-count">{{ $logEntries->count() }} entry</span>
                </div>
            </div>

            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>TANGGAL</th>
                            <th>STASIUN</th>
                            <th>SHIFT</th>
                            <th style="text-align:center;">FOTO</th>
                            <th>DIUPLOAD</th>
                            <th style="text-align:right;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logEntries as $le)
                            @php $cnt = $le->photoCount(); @endphp
                            <tr wire:key="log-{{ $le->id }}">
                                <td style="white-space:nowrap;">{{ $le->work_date->format('Y-m-d') }}</td>
                                <td><strong>{{ $le->station }}</strong></td>
                                <td>{{ $le->shift }}</td>
                                <td style="text-align:center;">
                                    <span style="display:inline-block; padding:0.15rem 0.55rem; border-radius:999px; font-size:0.74rem; font-weight:700; background:{{ $cnt === 3 ? 'rgba(16,185,129,.16)' : 'rgba(245,158,11,.16)' }}; color:{{ $cnt === 3 ? '#10b981' : '#f59e0b' }};">
                                        {{ $cnt }}/3
                                    </span>
                                </td>
                                <td class="mod-subtitle" style="white-space:nowrap;">
                                    {{ $le->submitted_at ? $le->submitted_at->format('d M Y H:i') : '-' }}
                                    @if($le->uploader)
                                        &bull; {{ $le->uploader->name }}
                                    @endif
                                </td>
                                <td style="text-align:right; white-space:nowrap;">
                                    <button type="button" wire:click="openViewModal({{ $le->id }})" class="mod-action-btn">Lihat</button>
                                    @if($canUpload)
                                        <button type="button" wire:click="deleteEntry({{ $le->id }})" wire:confirm="Hapus entry {{ $le->station }} ({{ $le->work_date->format('Y-m-d') }} {{ $le->shift }})?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="mod-empty">
                                        <div class="mod-empty-title">Belum ada entry</div>
                                        <div class="mod-empty-sub">Belum ada laporan pada bulan {{ $monthLabel }} yang sesuai filter.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL 1: UPLOAD FOTO                                                     --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showUploadModal)
        <div class="cbm-modal-overlay" style="display:flex;" wire:click.self="closeModal" x-data x-on:keydown.escape.window="$wire.closeModal()">
            <div class="cbm-modal-panel" style="max-width:40rem;" @click.stop role="dialog" aria-modal="true">
                <div class="cbm-modal-header">
                    <div>
                        <h3 class="cbm-modal-title" style="margin:0;">Upload Foto {{ $unitLabel }}</h3>
                        <div class="cbm-modal-subtitle">Unggah foto 5R, Att List, dan Briefing (JPG, PNG, WEBP, atau PDF maks. {{ config('compliance.upload.max_mb', 8) }} MB).</div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeModal" aria-label="Tutup">&times;</button>
                </div>

                <div class="cbm-modal-body">
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(9rem, 1fr)); gap:0.75rem; margin-bottom:1.1rem;">
                        <div class="cbm-form-group" style="margin:0;">
                            <label class="cbm-form-label" for="up-sta">Stasiun</label>
                            @if($isExtra)
                                <input id="up-sta" list="up-sta-list" type="text" wire:model.live="upStation" class="cbm-form-input" maxlength="10" placeholder="CGK" style="text-transform:uppercase;">
                                <datalist id="up-sta-list">@foreach($stationOptions as $opt)<option value="{{ $opt }}">@endforeach</datalist>
                            @else
                                <select id="up-sta" wire:model.live="upStation" class="cbm-form-input">
                                    <option value="">Pilih</option>
                                    @foreach($stationOptions as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            @endif
                            @error('upStation')<span class="mod-field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="cbm-form-group" style="margin:0;">
                            <label class="cbm-form-label" for="up-shift">Shift</label>
                            <select id="up-shift" wire:model="upShift" class="cbm-form-input">
                                <option value="">Pilih</option>
                                @foreach($upShiftOptions as $shOpt)
                                    <option value="{{ $shOpt }}">{{ $shOpt }}</option>
                                @endforeach
                            </select>
                            @error('upShift')<span class="mod-field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="cbm-form-group" style="margin:0;">
                            <label class="cbm-form-label" for="up-date">Tanggal</label>
                            <input id="up-date" type="date" wire:model="upDate" class="cbm-form-input" max="{{ now()->toDateString() }}">
                            @error('upDate')<span class="mod-field-error">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    @if($isExtra)
                        <div class="cbm-form-group" style="margin-bottom:1.1rem;">
                            <label class="cbm-form-label" for="up-note">Keterangan (opsional)</label>
                            <input id="up-note" type="text" wire:model="upNote" class="cbm-form-input" maxlength="200" placeholder="Contoh: Audit mendadak">
                        </div>
                    @endif

                    <div class="cp-slots-grid">
                        @foreach($docSlots as $docKey => $slotMeta)
                            @php
                                $tmpFile = $slotMeta['value'];
                                $tmpPreview = null;
                                if ($tmpFile && is_object($tmpFile) && method_exists($tmpFile, 'isPreviewable') && $tmpFile->isPreviewable()) {
                                    try { $tmpPreview = $tmpFile->temporaryUrl(); } catch (\Throwable) { $tmpPreview = null; }
                                }
                            @endphp
                            <div wire:key="up-slot-{{ $docKey }}">
                                <div class="cp-slot-label">{{ $slotMeta['label'] }}</div>
                                <label
                                    class="cp-pic-box {{ $tmpFile ? 'has-media' : '' }}"
                                    style="cursor:pointer;"
                                    @dragover.prevent
                                    @drop.prevent="
                                        const f = $event.dataTransfer?.files?.[0];
                                        if (f) { $wire.upload('{{ $slotMeta['prop'] }}', f); }
                                    "
                                >
                                    @if($tmpPreview)
                                        <img src="{{ $tmpPreview }}" alt="Preview {{ $slotMeta['label'] }}">
                                    @elseif($tmpFile)
                                        <span style="font-size:0.78rem; font-weight:800; color:#10b981; text-align:center; padding:0.5rem;">
                                            File siap diunggah
                                        </span>
                                    @else
                                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                        <span style="font-size:0.72rem; color:var(--cbm-text-muted);">Pilih / drop file</span>
                                    @endif
                                    <input type="file" accept="image/*,application/pdf" wire:model="{{ $slotMeta['prop'] }}" class="cp-file-input">
                                </label>
                                <div class="cp-pic-acts">
                                    <span wire:loading wire:target="{{ $slotMeta['prop'] }}" class="mod-subtitle">Memuat...</span>
                                    @if($tmpFile)
                                        <button type="button" wire:click="clearUploadSlot('{{ $docKey }}')" style="border:0; background:none; color:#ef4444; font-weight:700; cursor:pointer; padding:0;">Hapus</button>
                                    @endif
                                </div>
                                @error($slotMeta['prop'])<span class="mod-field-error">{{ $message }}</span>@enderror
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="cbm-modal-footer" style="justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        @if(!$isExtra && $upStation !== '' && $upDate !== '' && $upShift !== '')
                            <button type="button" wire:click="toggleCellOff('{{ $upStation }}', '{{ $upDate }}', '{{ $upShift }}')" class="mod-btn-outline" style="color:#f59e0b; border-color:rgba(245,158,11,.45);">
                                Tandai OFF
                            </button>
                        @endif
                    </div>
                    <div style="display:flex; gap:0.5rem;">
                        <button type="button" wire:click="closeModal" class="mod-btn-outline">Batal</button>
                        <button type="button" wire:click="saveUpload" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="saveUpload, upFile5r, upFileAtt, upFileBrf">
                            <span wire:loading.remove wire:target="saveUpload">Simpan</span>
                            <span wire:loading wire:target="saveUpload"><span class="cbm-spinner"></span> Menyimpan...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL 2: VIEWER / EDIT ENTRY                                             --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showViewerModal && $viewerEntry)
        <div class="cbm-modal-overlay" style="display:flex;" wire:click.self="closeModal" x-data x-on:keydown.escape.window="if (!lb.open) { $wire.closeModal(); }">
            <div class="cbm-modal-panel" style="max-width:44rem;" @click.stop role="dialog" aria-modal="true">
                <div class="cbm-modal-header">
                    <div style="display:flex; align-items:center; gap:0.6rem; flex-wrap:wrap;">
                        <h3 class="cbm-modal-title" style="margin:0;">
                            {{ $unit }} &bull; {{ $viewerEntry->station }} &bull; {{ $viewerEntry->work_date->format('Y-m-d') }} &bull; {{ $viewerEntry->shift }}
                        </h3>
                        @if(!$viewerEntry->isComplete())
                            <span style="font-size:0.7rem; font-weight:800; padding:0.15rem 0.55rem; border-radius:999px; background:rgba(245,158,11,.18); color:#f59e0b;">
                                Foto belum lengkap ({{ $viewerEntry->photoCount() }}/3)
                            </span>
                        @endif
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeModal" aria-label="Tutup">&times;</button>
                </div>

                <div class="cbm-modal-body">
                    <div class="cp-slots-grid">
                        @foreach($documents as $docKey => $docLabel)
                            @php
                                $driveId = $viewerEntry->driveFileId($docKey);
                                $thumbUrl = $viewerEntry->thumbnailUrl($docKey);
                                $openUrl = $viewerEntry->openUrl($docKey);
                                $hasFile = $thumbUrl !== null || $driveId !== null;
                                $isPdf = $viewerEntry->isPdf($docKey);
                            @endphp
                            <div wire:key="vw-slot-{{ $viewerEntry->id }}-{{ $docKey }}">
                                <div class="cp-slot-label">{{ $docLabel }}</div>
                                @if($hasFile && $isPdf)
                                    <a href="{{ $openUrl }}" target="_blank" rel="noopener noreferrer" class="cp-pic-box has-media" style="text-decoration:none; cursor:pointer;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                        <span style="font-size:0.76rem; font-weight:700;">Buka PDF</span>
                                    </a>
                                @elseif($hasFile)
                                    <div
                                        class="cp-pic-box has-media"
                                        @click="openLightbox(@js($driveId), @js($thumbUrl), @js($openUrl), @js($viewerEntry->station.' - '.$viewerEntry->work_date->format('Y-m-d').' '.$viewerEntry->shift.' - '.$docLabel))"
                                        title="Klik untuk memperbesar"
                                    >
                                        <img src="{{ $thumbUrl }}" alt="{{ $docLabel }}" referrerpolicy="no-referrer" loading="lazy">
                                    </div>
                                @elseif($canUpload)
                                    <label class="cp-pic-box" style="cursor:pointer;" title="Upload {{ $docLabel }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                        <span style="font-size:0.72rem; color:var(--cbm-text-muted);">Upload</span>
                                        <input type="file" accept="image/*,application/pdf" wire:model="viewerFiles.{{ $docKey }}" class="cp-file-input">
                                    </label>
                                @else
                                    <div class="cp-pic-box" style="cursor:default; color:var(--cbm-text-muted);">
                                        <span style="font-size:0.74rem;">Belum ada</span>
                                    </div>
                                @endif

                                <div class="cp-pic-acts">
                                    @if($canUpload)
                                        <label style="color:var(--cbm-blue, #38bdf8); font-weight:700; cursor:pointer; margin:0;">
                                            <span wire:loading.remove wire:target="viewerFiles.{{ $docKey }}">{{ $hasFile ? 'Ganti' : 'Upload' }}</span>
                                            <span wire:loading wire:target="viewerFiles.{{ $docKey }}">Mengunggah...</span>
                                            <input type="file" accept="image/*,application/pdf" wire:model="viewerFiles.{{ $docKey }}" class="cp-file-input">
                                        </label>
                                        @if($hasFile)
                                            <button type="button" wire:click="removeDoc({{ $viewerEntry->id }}, '{{ $docKey }}')" wire:confirm="Hapus foto {{ $docLabel }}?" style="border:0; background:none; color:#ef4444; font-weight:700; cursor:pointer; padding:0;">Hapus</button>
                                        @endif
                                    @elseif($openUrl)
                                        <a href="{{ $openUrl }}" target="_blank" rel="noopener noreferrer" style="color:var(--cbm-blue, #38bdf8); font-weight:700; text-decoration:none;">Buka tab baru</a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="cbm-modal-footer" style="justify-content:space-between; flex-wrap:wrap;">
                    <span class="mod-subtitle" style="font-size:0.76rem;">
                        Diupload {{ $viewerEntry->submitted_at ? $viewerEntry->submitted_at->format('d M Y H:i') : '-' }}
                        @if($viewerEntry->uploader)
                            oleh {{ $viewerEntry->uploader->name }}
                        @endif
                    </span>
                    <div style="display:flex; gap:0.5rem;">
                        @if($canUpload)
                            <button type="button" wire:click="deleteEntry({{ $viewerEntry->id }})" wire:confirm="Hapus seluruh entry ini?" class="mod-btn-outline" style="color:#ef4444; border-color:rgba(239,68,68,.4);">
                                Hapus Entry
                            </button>
                        @endif
                        <button type="button" wire:click="closeModal" class="mod-btn-outline">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- LIGHTBOX: FULLSCREEN PHOTO PREVIEW (WITH GOOGLE DRIVE FALLBACK CHAIN)    --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    <div x-show="lb.open" x-cloak x-transition.opacity class="cp-lb-overlay" @click.self="closeLightbox()">
        <button type="button" class="cp-lb-close" @click="closeLightbox()" aria-label="Tutup">&times;</button>
        <div x-show="lb.title" x-text="lb.title" style="color:#e2e8f0; font-size:0.86rem; font-weight:700;"></div>
        <div x-show="lb.loading" style="color:#cbd5e1; font-size:0.85rem; font-weight:600;">Memuat foto...</div>
        <div x-show="lb.failed" style="color:#f8fafc; font-size:0.85rem; font-weight:600; text-align:center;">
            Preview gagal dimuat.<br>
            <a x-show="lb.openUrl" :href="lb.openUrl" target="_blank" rel="noopener noreferrer" style="color:#38bdf8; text-decoration:underline;">Buka di tab baru</a>
        </div>
        <img
            x-show="lb.src && !lb.failed"
            :src="lb.src"
            :alt="lb.title"
            referrerpolicy="no-referrer"
            @load="lbLoaded()"
            x-on:error="lbError()"
            style="max-width:94vw; max-height:82vh; border-radius:0.65rem; object-fit:contain; cursor:default;"
        >
        <a x-show="lb.openUrl && !lb.failed" :href="lb.openUrl" target="_blank" rel="noopener noreferrer" style="color:#38bdf8; font-size:0.78rem; font-weight:700; text-decoration:underline;">
            Buka file asli di tab baru
        </a>
    </div>
</div>
