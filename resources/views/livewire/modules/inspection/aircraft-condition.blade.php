<div class="cbm-page-container">
    <style>
        .acc-tabular {
            font-variant-numeric: tabular-nums;
        }

        @keyframes accFadeSlide {
            from { opacity: 0; transform: translateY(6px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes accModalPop {
            from { opacity: 0; transform: scale(0.98) translateY(8px); }
            to   { opacity: 1; transform: scale(1) translateY(0); }
        }

        /* ── Collapsible Formula Card ── */
        .acc-formula-card {
            margin-bottom: 1rem;
            border-left: 3px solid var(--cbm-blue, #355BF5);
            animation: accFadeSlide 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .acc-formula-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 270px), 1fr));
            gap: 1rem 1.5rem;
            margin-top: 0.75rem;
        }
        .acc-formula-list {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }
        .acc-formula-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            font-size: 0.78rem;
            padding: 0.35rem 0.6rem;
            border-radius: 0.5rem;
            background: var(--cbm-bg-subtle, rgba(255, 255, 255, 0.03));
            border: 1px solid var(--cbm-divider);
            color: var(--cbm-text-sub);
        }
        .cbm-light .acc-formula-row {
            background: #f8fafc;
        }

        /* ── Filter Bar Card ── */
        .acc-filter-card {
            padding: 1.05rem 1.25rem;
            margin-bottom: 1.15rem;
        }
        .acc-filter-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.75rem;
            padding-bottom: 0.85rem;
            border-bottom: 1px solid var(--cbm-divider);
        }
        .acc-filter-controls {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
            padding-top: 0.9rem;
        }
        .acc-filter-search-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.7rem;
        }
        .acc-filter-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.75rem;
            align-items: end;
        }
        .acc-filter-field {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
            min-width: 0;
        }
        .acc-filter-label {
            font-size: 0.69rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--cbm-text-muted);
        }
        .acc-seg-group {
            display: inline-flex;
            align-items: center;
            background: var(--cbm-input-bg);
            border: 1px solid var(--cbm-input-border);
            border-radius: 0.65rem;
            padding: 3px;
            gap: 3px;
            max-width: 100%;
            overflow-x: auto;
        }
        .acc-seg-btn {
            padding: 0.44rem 0.9rem;
            font-size: 0.8rem;
            font-weight: 700;
            border-radius: 0.48rem;
            border: 1px solid transparent;
            background: transparent;
            color: var(--cbm-text-muted);
            cursor: pointer;
            font-family: inherit;
            white-space: nowrap;
            transition: all 0.16s ease;
            line-height: 1.25;
        }
        .acc-seg-btn:hover {
            color: var(--cbm-text);
        }
        .acc-seg-btn.is-active {
            background: var(--cbm-blue, #355BF5);
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(53, 91, 245, 0.3);
        }
        .acc-week-stepper {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }
        .acc-step-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.35rem;
            height: 2.45rem;
            border-radius: 0.6rem;
            border: 1px solid var(--cbm-input-border);
            background: var(--cbm-input-bg);
            color: var(--cbm-text);
            cursor: pointer;
            font-size: 1rem;
            font-weight: 700;
            transition: all 0.15s ease;
        }
        .acc-step-btn:hover {
            border-color: var(--cbm-blue);
            color: var(--cbm-blue);
        }
        .acc-period-pill {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--cbm-text-muted);
            background: var(--cbm-input-bg);
            border: 1px solid var(--cbm-input-border);
            padding: 0.4rem 0.85rem;
            border-radius: 999px;
            white-space: nowrap;
        }
        .acc-search-wrap {
            flex: 1 1 280px;
            min-width: 220px;
        }
        .acc-search-wrap .acc-search-input {
            width: 100% !important;
            height: 2.65rem;
            font-size: 0.875rem;
            border-radius: 0.68rem;
        }
        .acc-filter-select {
            height: 2.45rem;
            font-size: 0.84rem;
            padding: 0.45rem 2.35rem 0.45rem 0.85rem;
            border-radius: 0.68rem;
        }
        .acc-filter-field .acc-filter-select {
            width: 100%;
            min-width: 0;
            height: 2.65rem;
            font-size: 0.86rem;
            padding: 0.5rem 2.45rem 0.5rem 0.9rem;
        }
        .acc-vip-toggle {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            height: 2.65rem;
            padding: 0 1.05rem;
            border-radius: 0.68rem;
            border: 1px solid var(--cbm-input-border);
            background: var(--cbm-input-bg);
            color: var(--cbm-text-muted);
            font-size: 0.84rem;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.16s ease;
        }
        .acc-vip-toggle:hover {
            border-color: rgba(16, 185, 129, 0.5);
            color: var(--cbm-text);
        }
        .acc-vip-toggle.is-active {
            border-color: rgba(16, 185, 129, 0.55);
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
        }
        .cbm-light .acc-vip-toggle.is-active {
            color: #047857;
            background: rgba(16, 185, 129, 0.12);
        }
        .acc-reset-btn {
            height: 2.65rem;
            padding: 0 1.05rem;
            font-size: 0.84rem;
            border-radius: 0.68rem;
            white-space: nowrap;
        }
        @media (max-width: 1024px) {
            .acc-filter-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 560px) {
            .acc-filter-grid {
                grid-template-columns: 1fr;
            }
            .acc-vip-toggle,
            .acc-reset-btn {
                flex: 1 1 auto;
                justify-content: center;
            }
        }

        /* ── Weekly Strip ── */
        .acc-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 0.55rem;
        }
        .acc-section-title {
            font-size: 0.84rem;
            font-weight: 800;
            color: var(--cbm-text);
            letter-spacing: 0.01em;
        }
        .acc-week-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
            gap: 0.75rem;
            margin-bottom: 1.1rem;
        }
        .acc-week-card {
            position: relative;
            text-align: left;
            background: var(--cbm-card-bg);
            border: 1px solid var(--cbm-card-border);
            border-radius: 0.95rem;
            padding: 0.85rem 0.95rem;
            cursor: pointer;
            width: 100%;
            font-family: inherit;
            color: var(--cbm-text);
            overflow: hidden;
            transition: border-color 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
        }
        .acc-week-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: transparent;
            transition: background 0.18s ease;
        }
        .acc-week-card:hover:not(:disabled) {
            border-color: rgba(53, 91, 245, 0.45);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.16);
        }
        .acc-week-card.is-selected {
            border-color: var(--cbm-blue, #355BF5);
            background: rgba(53, 91, 245, 0.08);
            box-shadow: 0 4px 16px rgba(53, 91, 245, 0.16);
        }
        .acc-week-card.is-selected::before {
            background: var(--cbm-blue, #355BF5);
        }
        .cbm-light .acc-week-card.is-selected {
            background: #f0f5ff;
            box-shadow: 0 4px 14px rgba(53, 91, 245, 0.1);
        }
        .acc-week-card:disabled {
            opacity: 0.48;
            cursor: not-allowed;
        }
        .acc-podium-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.25rem;
            height: 1.25rem;
            border-radius: 999px;
            font-size: 0.66rem;
            font-weight: 800;
            flex-shrink: 0;
        }
        .acc-podium-1 { background: rgba(245, 158, 11, 0.22); color: #fbbf24; }
        .acc-podium-2 { background: rgba(148, 163, 184, 0.22); color: #cbd5e1; }
        .acc-podium-3 { background: rgba(180, 83, 9, 0.22); color: #fdba74; }
        .cbm-light .acc-podium-1 { color: #b45309; }
        .cbm-light .acc-podium-2 { color: #475569; }
        .cbm-light .acc-podium-3 { color: #9a3412; }

        /* ── KPI Strip ── */
        .acc-kpi-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 0.85rem;
            margin-bottom: 1.15rem;
        }
        .acc-kpi-card {
            padding: 0.95rem 1.1rem;
        }
        .acc-grade-bar {
            display: flex;
            height: 6px;
            border-radius: 999px;
            overflow: hidden;
            background: var(--cbm-divider);
            margin-top: 0.55rem;
            margin-bottom: 0.5rem;
            gap: 1px;
        }

        /* ── Badges & Deltas ── */
        .acc-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.68rem;
            font-weight: 800;
            padding: 0.16rem 0.5rem;
            border-radius: 999px;
            letter-spacing: 0.02em;
            white-space: nowrap;
        }
        .acc-grade-A { background: rgba(16, 185, 129, 0.16); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.38); }
        .acc-grade-B { background: rgba(56, 189, 248, 0.16); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.38); }
        .acc-grade-C { background: rgba(245, 158, 11, 0.16); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.38); }
        .acc-grade-D { background: rgba(239, 68, 68, 0.16); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.38); }
        .cbm-light .acc-grade-A { color: #047857; }
        .cbm-light .acc-grade-B { color: #0369a1; }
        .cbm-light .acc-grade-C { color: #b45309; }
        .cbm-light .acc-grade-D { color: #b91c1c; }

        .acc-vip-ready { background: rgba(16, 185, 129, 0.18); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4); }
        .acc-vip-non { background: rgba(148, 163, 184, 0.12); color: var(--cbm-text-muted); border: 1px solid rgba(148, 163, 184, 0.25); }
        .acc-vip-aog { background: rgba(239, 68, 68, 0.14); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.32); }
        .cbm-light .acc-vip-ready { color: #047857; }
        .cbm-light .acc-vip-non { color: #475569; }
        .cbm-light .acc-vip-aog { color: #b91c1c; }

        .acc-delta-up { color: #10b981; font-weight: 800; font-size: 0.7rem; }
        .acc-delta-down { color: #ef4444; font-weight: 800; font-size: 0.7rem; }
        .acc-delta-flat { color: var(--cbm-text-muted); font-weight: 700; font-size: 0.7rem; }

        /* ── Dual Leaderboard ── */
        .acc-dual-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 360px), 1fr));
            gap: 1rem;
            margin-bottom: 1.15rem;
        }
        .acc-rank-list {
            display: flex;
            flex-direction: column;
        }
        .acc-rank-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.68rem 1.25rem;
            border-bottom: 1px solid var(--cbm-divider);
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .acc-rank-row:last-child {
            border-bottom: none;
        }
        .acc-rank-row:hover {
            background: var(--cbm-row-hover, rgba(56, 189, 248, 0.06));
        }
        .acc-rank-row:hover .acc-row-chevron {
            opacity: 1;
            transform: translateX(2px);
        }
        .acc-row-chevron {
            width: 0.9rem;
            height: 0.9rem;
            color: var(--cbm-text-muted);
            opacity: 0.45;
            transition: transform 0.15s ease, opacity 0.15s ease;
            flex-shrink: 0;
        }
        .acc-rank-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.75rem;
            height: 1.75rem;
            border-radius: 0.5rem;
            font-size: 0.73rem;
            font-weight: 800;
            flex-shrink: 0;
            background: var(--cbm-input-bg);
            color: var(--cbm-text-muted);
            border: 1px solid var(--cbm-divider);
        }
        .acc-rank-num.is-gold { background: rgba(245, 158, 11, 0.18); color: #fbbf24; border-color: rgba(245, 158, 11, 0.4); }
        .acc-rank-num.is-silver { background: rgba(148, 163, 184, 0.18); color: #e2e8f0; border-color: rgba(148, 163, 184, 0.4); }
        .acc-rank-num.is-bronze { background: rgba(180, 83, 9, 0.18); color: #fdba74; border-color: rgba(180, 83, 9, 0.4); }
        .acc-rank-num.is-worst { background: rgba(239, 68, 68, 0.14); color: #f87171; border-color: rgba(239, 68, 68, 0.32); }
        .cbm-light .acc-rank-num.is-gold { color: #b45309; }
        .cbm-light .acc-rank-num.is-silver { color: #475569; }
        .cbm-light .acc-rank-num.is-bronze { color: #9a3412; }
        .cbm-light .acc-rank-num.is-worst { color: #b91c1c; }

        .acc-mini-bar {
            width: 48px;
            height: 5px;
            border-radius: 999px;
            background: var(--cbm-divider);
            overflow: hidden;
            flex-shrink: 0;
        }
        .acc-mini-bar-fill {
            height: 100%;
            border-radius: 999px;
        }

        /* ── Table & Mobile Cards ── */
        .acc-zero-muted {
            color: var(--cbm-text-muted);
            opacity: 0.65;
        }
        .acc-mobile-card {
            background: var(--cbm-input-bg);
            border: 1px solid var(--cbm-card-border);
            border-radius: 0.85rem;
            padding: 0.85rem 0.95rem;
            cursor: pointer;
            transition: border-color 0.15s ease, transform 0.15s ease;
        }
        .acc-mobile-card:hover {
            border-color: var(--cbm-blue);
        }
        .acc-mobile-strip {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.45rem;
            margin-top: 0.65rem;
            padding-top: 0.6rem;
            border-top: 1px solid var(--cbm-divider);
            font-size: 0.72rem;
        }

        /* ── Detail Modal ── */
        .acc-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(8, 10, 18, 0.68);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 60;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .acc-modal-card {
            width: 100%;
            max-width: 960px;
            max-height: 88vh;
            overflow-y: auto;
            padding: 1.35rem;
            animation: accModalPop 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .acc-modal-section {
            margin-top: 1rem;
        }
        .acc-modal-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0.45rem;
        }
        .acc-modal-section-title {
            font-size: 0.82rem;
            font-weight: 800;
            color: var(--cbm-text);
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
        }
        .acc-pillar-btn {
            cursor: pointer;
            transition: border-color 0.15s ease, background 0.15s ease;
        }
        .acc-pillar-btn:hover {
            border-color: var(--cbm-blue);
        }
        .acc-pillar-btn.is-active {
            border-color: var(--cbm-blue);
            background: rgba(53, 91, 245, 0.08);
        }
        .acc-modal-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
            gap: 0.65rem;
            margin-bottom: 0.85rem;
        }
        .acc-modal-stat-box {
            padding: 0.7rem 0.85rem;
            border-radius: 0.75rem;
            border: 1px solid var(--cbm-divider);
            background: var(--cbm-input-bg);
        }
        .acc-pillar-strip {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(110px, 1fr));
            gap: 0.5rem;
            margin-bottom: 1.1rem;
        }
        .acc-pillar-box {
            padding: 0.5rem 0.65rem;
            border-radius: 0.6rem;
            border: 1px solid var(--cbm-divider);
            background: var(--cbm-bg-subtle, rgba(255, 255, 255, 0.02));
        }

        @media (max-width: 1180px) {
            .acc-kpi-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        @media (max-width: 680px) {
            .acc-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.65rem;
            }
            .acc-rank-row {
                padding: 0.65rem 0.9rem;
            }
            .acc-mini-bar {
                display: none;
            }
        }
    </style>

    @php
        $summary = $eval['summary'];
        $period = $eval['period'];
        $formula = $eval['formula'];
        $leader = $summary['leader'];
        $totalActiveForBar = max(1, (int) array_sum($summary['grade_counts'] ?? []));
    @endphp

    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-blue">Inspection</span>
            <h1 class="mod-title">AC Condition</h1>
            <p class="mod-subtitle">
                Penilaian kondisi armada mingguan &amp; status VIP (Grade A &ge; {{ (int) $formula['grades']['A'] }})
            </p>
        </div>
        <div class="mod-actions" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <button type="button" wire:click="$toggle('showFormulaInfo')" class="mod-btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 0.95rem; height: 0.95rem;"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                <span>{{ $showFormulaInfo ? 'Tutup Rumus' : 'Rumus Skor' }}</span>
            </button>
            <button type="button" wire:click="exportExcel" class="mod-btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Export Excel</span>
            </button>
        </div>
    </div>

    {{-- Collapsible Formula Reference --}}
    @if($showFormulaInfo)
        <div class="mod-card mod-card-pad acc-formula-card">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <strong style="font-size: 0.92rem; color: var(--cbm-text);">Perhitungan Skor (0 &ndash; 100)</strong>
                <span class="acc-badge acc-vip-ready">VIP = Grade A (&ge; {{ (int) $formula['grades']['A'] }})</span>
            </div>
            <div class="acc-formula-grid">
                <div>
                    <div style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text-muted); margin-bottom: 0.45rem;">
                        Bobot Penilaian
                    </div>
                    <div class="acc-formula-list acc-tabular">
                        <div class="acc-formula-row">
                            <span>AC Surveillance</span>
                            <strong>{{ (int) $formula['weights']['acsc'] }}%</strong>
                        </div>
                        <div class="acc-formula-row">
                            <span>NSRDI</span>
                            <strong>{{ (int) $formula['weights']['nsrdi'] }}%</strong>
                        </div>
                        <div class="acc-formula-row">
                            <span>Self Audit</span>
                            <strong>{{ (int) $formula['weights']['self_audit'] }}%</strong>
                        </div>
                        <div class="acc-formula-row">
                            <span>Inspection Findings</span>
                            <strong>{{ (int) $formula['weights']['ict'] }}%</strong>
                        </div>
                        <div class="acc-formula-row">
                            <span>DMI</span>
                            <strong>{{ (int) $formula['weights']['dmi'] }}%</strong>
                        </div>
                        <div class="acc-formula-row">
                            <span>CML</span>
                            <strong>{{ (int) $formula['weights']['cml'] }}%</strong>
                        </div>
                    </div>
                </div>
                <div>
                    <div style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text-muted); margin-bottom: 0.45rem;">
                        Pengurangan Nilai
                    </div>
                    <div class="acc-formula-list acc-tabular">
                        <div class="acc-formula-row">
                            <span>NSRDI</span>
                            <span>Open <strong>-{{ $formula['penalties']['nsrdi_open'] }}</strong> &middot; Overdue <strong style="color: #ef4444;">-{{ $formula['penalties']['nsrdi_overdue'] }}</strong></span>
                        </div>
                        <div class="acc-formula-row">
                            <span>DMI</span>
                            <span>Open <strong>-{{ $formula['penalties']['dmi_open'] }}</strong> &middot; Overdue <strong style="color: #ef4444;">-{{ $formula['penalties']['dmi_overdue'] }}</strong></span>
                        </div>
                        <div class="acc-formula-row">
                            <span>Inspection Finding</span>
                            <span>Open <strong>-{{ $formula['penalties']['ict_open'] }}</strong> &middot; Overdue <strong style="color: #ef4444;">-{{ $formula['penalties']['ict_overdue'] }}</strong></span>
                        </div>
                        <div class="acc-formula-row">
                            <span>CML</span>
                            <span>Open <strong>-{{ $formula['penalties']['cml_open'] }}</strong> / item</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Two-Tier Sleek Filter Card --}}
    <div class="mod-card acc-filter-card">
        <div class="acc-filter-top">
            <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 0.55rem;">
                <div class="acc-seg-group" role="tablist" aria-label="Mode Periode">
                    <button type="button" wire:click="setPeriodMode('weekly')" class="acc-seg-btn {{ $periodMode === 'weekly' ? 'is-active' : '' }}">
                        Mingguan
                    </button>
                    <button type="button" wire:click="setPeriodMode('monthly')" class="acc-seg-btn {{ $periodMode === 'monthly' ? 'is-active' : '' }}">
                        Bulanan
                    </button>
                    <button type="button" wire:click="setPeriodMode('quarterly')" class="acc-seg-btn {{ $periodMode === 'quarterly' ? 'is-active' : '' }}">
                        Kuartal
                    </button>
                    <button type="button" wire:click="setPeriodMode('all_time')" class="acc-seg-btn {{ $periodMode === 'all_time' ? 'is-active' : '' }}">
                        Semua
                    </button>
                </div>

                @if(in_array($periodMode, ['weekly', 'monthly'], true))
                    <select wire:model.live="month" class="cbm-select-control acc-filter-select" aria-label="Pilih Bulan">
                        @foreach($months as $mNum => $mName)
                            <option value="{{ $mNum }}">{{ $mName }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="year" class="cbm-select-control acc-filter-select" aria-label="Pilih Tahun">
                        @foreach($years as $yVal)
                            <option value="{{ $yVal }}">{{ $yVal }}</option>
                        @endforeach
                    </select>
                @endif

                @if($periodMode === 'weekly')
                    <div class="acc-week-stepper">
                        <button type="button" wire:click="previousWeek" class="acc-step-btn" title="Minggu Sebelumnya">&lsaquo;</button>
                        <select wire:model.live="weekNo" class="cbm-select-control acc-filter-select" aria-label="Pilih Minggu">
                            @foreach($weeks as $wk)
                                <option value="{{ $wk['week_no'] }}">{{ $wk['label'] }}</option>
                            @endforeach
                        </select>
                        <button type="button" wire:click="nextWeek" class="acc-step-btn" title="Minggu Berikutnya">&rsaquo;</button>
                    </div>
                @endif
            </div>

            <span class="acc-period-pill acc-tabular">
                {{ $period['label'] }} &middot; s/d {{ $period['as_of'] }}
            </span>
        </div>

        <div class="acc-filter-controls">
            <div class="acc-filter-search-row">
                <div class="mod-search-wrap acc-search-wrap">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari registrasi, negara, AOC, atau tipe..." class="mod-search-input acc-search-input" />
                </div>

                <button type="button" wire:click="$toggle('vipOnly')" class="acc-vip-toggle {{ $vipOnly ? 'is-active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="width: 0.9rem; height: 0.9rem;"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Hanya VIP &middot; Grade A</span>
                </button>

                <button type="button" wire:click="resetFilters" class="mod-btn-outline acc-reset-btn">
                    Reset
                </button>
            </div>

            <div class="acc-filter-grid">
                <div class="acc-filter-field">
                    <label class="acc-filter-label">Negara</label>
                    <select wire:model.live="countryFilter" class="cbm-select-control acc-filter-select" aria-label="Filter Negara">
                        <option value="">Semua Negara</option>
                        @foreach($eval['countries'] ?? [] as $countryOpt)
                            <option value="{{ $countryOpt['code'] }}">{{ $countryOpt['label'] }} &middot; {{ $countryOpt['count'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="acc-filter-field">
                    <label class="acc-filter-label">AOC</label>
                    <select wire:model.live="aocFilter" wire:key="ac-aoc-filter-{{ md5($countryFilter) }}" class="cbm-select-control acc-filter-select" aria-label="Filter AOC">
                        <option value="">Semua AOC</option>
                        @foreach($eval['aocs'] as $aocOpt)
                            <option value="{{ $aocOpt }}">{{ $aocOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="acc-filter-field">
                    <label class="acc-filter-label">Tipe Pesawat</label>
                    <select wire:model.live="typeFilter" wire:key="ac-type-filter-{{ md5($countryFilter.'|'.$aocFilter) }}" class="cbm-select-control acc-filter-select" aria-label="Filter Tipe">
                        <option value="">Semua Tipe</option>
                        @foreach($eval['types'] as $typeOpt)
                            <option value="{{ $typeOpt }}">{{ $typeOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="acc-filter-field">
                    <label class="acc-filter-label">Grade</label>
                    <select wire:model.live="gradeFilter" class="cbm-select-control acc-filter-select" aria-label="Filter Grade">
                        <option value="">Semua Grade</option>
                        <option value="A">Grade A &middot; &ge;90</option>
                        <option value="B">Grade B &middot; 80-89</option>
                        <option value="C">Grade C &middot; 60-79</option>
                        <option value="D">Grade D &middot; &lt;60</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Weekly Ranking Strip --}}
    <div class="acc-section-head">
        <span class="acc-section-title">Peringkat Mingguan &mdash; {{ $months[$month] ?? '' }} {{ $year }}</span>
    </div>
    <div class="acc-week-grid">
        @foreach($weeklyChampions as $wk)
            @php
                $isSelected = $periodMode === 'weekly' && $weekNo === $wk['week_no'];
                $podium = $wk['podium'];
            @endphp
            <button
                type="button"
                wire:click="selectWeek({{ $wk['week_no'] }})"
                @disabled($wk['is_future'])
                class="acc-week-card {{ $isSelected ? 'is-selected' : '' }}"
            >
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.4rem; margin-bottom: 0.55rem;">
                    <span style="font-weight: 800; font-size: 0.78rem;">{{ $wk['label'] }}</span>
                    @if($wk['is_current'])
                        <span class="acc-badge acc-grade-B">Minggu Ini</span>
                    @elseif($wk['is_future'])
                        <span class="acc-badge acc-vip-non">Belum Mulai</span>
                    @else
                        <span style="font-size: 0.7rem; color: #10b981; font-weight: 700;" class="acc-tabular">{{ $wk['vip_ready_count'] }} VIP</span>
                    @endif
                </div>
                @if($wk['is_future'])
                    <div style="font-size: 0.74rem; color: var(--cbm-text-muted);">Belum berjalan</div>
                @elseif(count($podium) === 0)
                    <div style="font-size: 0.74rem; color: var(--cbm-text-muted);">Belum ada data</div>
                @else
                    <div style="display: flex; flex-direction: column; gap: 0.3rem; font-size: 0.75rem;" class="acc-tabular">
                        @foreach($podium as $p)
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.4rem;">
                                <span style="display: flex; align-items: center; gap: 0.38rem; min-width: 0;">
                                    <span class="acc-podium-num acc-podium-{{ min(3, $p['rank']) }}">{{ $p['rank'] }}</span>
                                    <strong style="white-space: nowrap;">{{ $p['reg'] }}</strong>
                                    <span style="font-size: 0.67rem; color: var(--cbm-text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $p['type'] ?: $p['aoc'] }}</span>
                                </span>
                                <span style="font-weight: 800; color: {{ $p['vip_ready'] ? '#10b981' : '#f59e0b' }}; white-space: nowrap;">
                                    {{ number_format($p['final_score'], 1) }} &middot; {{ $p['grade'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </button>
        @endforeach
    </div>

    {{-- KPI Summary Strip --}}
    <div class="acc-kpi-grid acc-tabular">
        <div class="mod-card acc-kpi-card" @if($leader) wire:click="openDetail('{{ $leader['reg'] }}')" style="cursor: pointer;" @endif>
            <div class="mod-stat-label">Peringkat #1</div>
            <div class="mod-stat-value" style="color: #10b981; font-size: 1.35rem; margin-top: 0.3rem;">
                {{ $leader ? $leader['reg'] : '-' }}
            </div>
            <div style="font-size: 0.74rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">
                @if($leader)
                    Skor {{ number_format($leader['final_score'], 1) }} ({{ $leader['grade'] }}) &middot; {{ $leader['aoc'] }}
                @else
                    Tidak ada data
                @endif
            </div>
        </div>

        <div class="mod-card acc-kpi-card" @if($leader) wire:click="openDetail('{{ $leader['reg'] }}')" style="cursor: pointer;" @endif>
            <div class="mod-stat-label">VIP Ready</div>
            <div class="mod-stat-value" style="margin-top: 0.3rem;">
                {{ $summary['vip_ready_count'] }}
                <span style="font-size: 0.85rem; font-weight: 600; color: var(--cbm-text-muted);">/ {{ $summary['active_count'] }}</span>
            </div>
            <div style="font-size: 0.74rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">
                AOG / MX: {{ $summary['grounded_count'] }} pesawat
            </div>
        </div>

        <div class="mod-card acc-kpi-card" @if($leader) wire:click="openDetail('{{ $leader['reg'] }}')" style="cursor: pointer;" @endif>
            <div class="mod-stat-label">Rata-rata Skor</div>
            <div class="mod-stat-value" style="margin-top: 0.3rem;">
                {{ number_format($summary['avg_score'], 1) }}
            </div>
            <div style="font-size: 0.74rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">
                {{ $summary['total_fleet'] }} pesawat terdata
            </div>
        </div>

        <div class="mod-card acc-kpi-card" @if($leader) wire:click="openDetail('{{ $leader['reg'] }}')" style="cursor: pointer;" @endif>
            <div class="mod-stat-label">Sebaran Grade</div>
            <div class="acc-grade-bar">
                @foreach(['A' => '#10b981', 'B' => '#38bdf8', 'C' => '#f59e0b', 'D' => '#ef4444'] as $gKey => $gColor)
                    @php
                        $gPct = round((($summary['grade_counts'][$gKey] ?? 0) / $totalActiveForBar) * 100, 1);
                    @endphp
                    @if($gPct > 0)
                        <div style="width: {{ $gPct }}%; background: {{ $gColor }};"></div>
                    @endif
                @endforeach
            </div>
            <div style="display: flex; gap: 0.35rem; flex-wrap: wrap;">
                <span class="acc-badge acc-grade-A">A {{ $summary['grade_counts']['A'] ?? 0 }}</span>
                <span class="acc-badge acc-grade-B">B {{ $summary['grade_counts']['B'] ?? 0 }}</span>
                <span class="acc-badge acc-grade-C">C {{ $summary['grade_counts']['C'] ?? 0 }}</span>
                <span class="acc-badge acc-grade-D">D {{ $summary['grade_counts']['D'] ?? 0 }}</span>
            </div>
        </div>

        <div class="mod-card acc-kpi-card" @if($leader) wire:click="openDetail('{{ $leader['reg'] }}')" style="cursor: pointer;" @endif>
            <div class="mod-stat-label">Open &amp; Overdue</div>
            <div class="mod-stat-value" style="margin-top: 0.3rem; color: {{ $summary['overdue_total'] > 0 ? '#ef4444' : '#10b981' }};">
                {{ $summary['overdue_total'] }} <span style="font-size: 0.82rem; font-weight: 700;">Overdue</span>
            </div>
            <div style="font-size: 0.74rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">
                {{ $summary['open_total'] }} item open
            </div>
        </div>
    </div>

    {{-- Top 10 Terbaik & Top 10 Terendah --}}
    <div class="acc-dual-grid">
        {{-- Top 10 Terbaik --}}
        <div class="mod-card">
            <div class="mod-card-header">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span style="width: 8px; height: 8px; border-radius: 999px; background: #10b981; box-shadow: 0 0 8px rgba(16, 185, 129, 0.55);"></span>
                    <h2 class="mod-card-title">Top 10 Terbaik</h2>
                </div>
                <span class="mod-record-count">{{ count($eval['top10']) }} pesawat</span>
            </div>
            <div class="acc-rank-list acc-tabular">
                @forelse($eval['top10'] as $row)
                    @php
                        $rankClass = match ($row['rank']) {
                            1 => 'is-gold',
                            2 => 'is-silver',
                            3 => 'is-bronze',
                            default => '',
                        };
                        $scoreColor = $row['final_score'] >= 90 ? '#10b981' : ($row['final_score'] >= 80 ? '#38bdf8' : ($row['final_score'] >= 60 ? '#f59e0b' : '#ef4444'));
                    @endphp
                    <div wire:click="openDetail('{{ $row['reg'] }}')" class="acc-rank-row">
                        <div style="display: flex; align-items: center; gap: 0.65rem; min-width: 0;">
                            <span class="acc-rank-num {{ $rankClass }}">{{ $row['rank'] }}</span>
                            <div style="min-width: 0;">
                                <div style="display: flex; align-items: center; gap: 0.35rem; font-weight: 800; font-size: 0.85rem; color: var(--cbm-text);">
                                    <span>{{ $row['reg'] }}</span>
                                    @if($row['rank_delta'] !== null && $row['rank_delta'] !== 0)
                                        @if($row['rank_delta'] > 0)
                                            <span class="acc-delta-up">&uarr;{{ $row['rank_delta'] }}</span>
                                        @else
                                            <span class="acc-delta-down">&darr;{{ abs($row['rank_delta']) }}</span>
                                        @endif
                                    @endif
                                </div>
                                <div style="font-size: 0.71rem; color: var(--cbm-text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    {{ $row['aoc'] }} &middot; {{ $row['type'] ?: '-' }} &middot; Open {{ $row['open_total'] }} &middot; Due {{ $row['overdue_total'] }}
                                </div>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.45rem; flex-shrink: 0;">
                            <div class="acc-mini-bar">
                                <div class="acc-mini-bar-fill" style="width: {{ max(0, min(100, $row['final_score'])) }}%; background: {{ $scoreColor }};"></div>
                            </div>
                            <strong style="font-size: 0.88rem; min-width: 2.6rem; text-align: right; color: var(--cbm-text);">{{ number_format($row['final_score'], 1) }}</strong>
                            <span class="acc-badge acc-grade-{{ $row['grade'] }}">{{ $row['grade'] }}</span>
                            @if($row['vip_ready'])
                                <span class="acc-badge acc-vip-ready">VIP</span>
                            @endif
                            <svg class="acc-row-chevron" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                        </div>
                    </div>
                @empty
                    <div style="padding: 1.75rem 1.25rem; text-align: center; font-size: 0.8rem; color: var(--cbm-text-muted);">
                        Tidak ada data.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Top 10 Terendah --}}
        <div class="mod-card">
            <div class="mod-card-header">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span style="width: 8px; height: 8px; border-radius: 999px; background: #ef4444; box-shadow: 0 0 8px rgba(239, 68, 68, 0.55);"></span>
                    <h2 class="mod-card-title">Top 10 Terendah</h2>
                </div>
                <span class="mod-record-count">{{ count($eval['worst10']) }} pesawat</span>
            </div>
            <div class="acc-rank-list acc-tabular">
                @forelse($eval['worst10'] as $row)
                    @php
                        $scoreColor = $row['final_score'] >= 90 ? '#10b981' : ($row['final_score'] >= 80 ? '#38bdf8' : ($row['final_score'] >= 60 ? '#f59e0b' : '#ef4444'));
                    @endphp
                    <div wire:click="openDetail('{{ $row['reg'] }}')" class="acc-rank-row">
                        <div style="display: flex; align-items: center; gap: 0.65rem; min-width: 0;">
                            <span class="acc-rank-num is-worst">{{ $row['rank'] }}</span>
                            <div style="min-width: 0;">
                                <div style="display: flex; align-items: center; gap: 0.35rem; font-weight: 800; font-size: 0.85rem; color: var(--cbm-text);">
                                    <span>{{ $row['reg'] }}</span>
                                    @if($row['score_delta'] !== null)
                                        <span class="{{ $row['score_delta'] >= 0 ? 'acc-delta-up' : 'acc-delta-down' }}">
                                            ({{ $row['score_delta'] >= 0 ? '+' : '' }}{{ number_format($row['score_delta'], 1) }})
                                        </span>
                                    @endif
                                </div>
                                <div style="font-size: 0.71rem; color: var(--cbm-text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    {{ $row['aoc'] }} &middot; {{ $row['type'] ?: '-' }} &middot; Open {{ $row['open_total'] }} &middot; Due <strong style="color: {{ $row['overdue_total'] > 0 ? '#ef4444' : 'inherit' }};">{{ $row['overdue_total'] }}</strong>
                                </div>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.45rem; flex-shrink: 0;">
                            <div class="acc-mini-bar">
                                <div class="acc-mini-bar-fill" style="width: {{ max(0, min(100, $row['final_score'])) }}%; background: {{ $scoreColor }};"></div>
                            </div>
                            <strong style="font-size: 0.88rem; min-width: 2.6rem; text-align: right; color: var(--cbm-text);">{{ number_format($row['final_score'], 1) }}</strong>
                            <span class="acc-badge acc-grade-{{ $row['grade'] }}">{{ $row['grade'] }}</span>
                            <svg class="acc-row-chevron" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                        </div>
                    </div>
                @empty
                    <div style="padding: 1.75rem 1.25rem; text-align: center; font-size: 0.8rem; color: var(--cbm-text-muted);">
                        Tidak ada data.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Full Fleet List --}}
    <div class="mod-card mcard-host">
        <div class="mod-card-header">
            <div style="display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap;">
                <h2 class="mod-card-title">Daftar Pesawat</h2>
                <span class="mod-record-count acc-tabular">{{ $filteredTotal }} pesawat</span>
            </div>
            <span style="font-size: 0.72rem; color: var(--cbm-text-muted);">C = Closed &middot; O = Open &middot; D = Overdue</span>
        </div>

        {{-- Desktop Table --}}
        <div class="mcard-desktop-table">
            <div class="mod-table-wrap">
                <table class="mod-table mod-table-nosticky acc-tabular">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Registrasi</th>
                            <th>AOC</th>
                            <th>Tipe</th>
                            <th>ACSC</th>
                            <th>Self Audit</th>
                            <th>DMI (C/O/D)</th>
                            <th>NSRDI (C/O/D)</th>
                            <th>CML (C/O)</th>
                            <th>Finding (C/O/D)</th>
                            <th>Base</th>
                            <th>Penalti</th>
                            <th>Final Score</th>
                            <th>Grade</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($fleetRows as $row)
                            @php
                                $vipClass = $row['is_grounded'] ? 'acc-vip-aog' : ($row['vip_ready'] ? 'acc-vip-ready' : 'acc-vip-non');
                                $scoreColor = $row['final_score'] >= 90 ? '#10b981' : ($row['final_score'] >= 80 ? '#38bdf8' : ($row['final_score'] >= 60 ? '#f59e0b' : '#ef4444'));
                            @endphp
                            <tr wire:click="openDetail('{{ $row['reg'] }}')" style="cursor: pointer;">
                                <td>
                                    @if($row['rank'] !== null)
                                        <strong>#{{ $row['rank'] }}</strong>
                                        @if($row['rank_delta'] !== null && $row['rank_delta'] !== 0)
                                            <span class="{{ $row['rank_delta'] > 0 ? 'acc-delta-up' : 'acc-delta-down' }}">
                                                {{ $row['rank_delta'] > 0 ? '▲'.$row['rank_delta'] : '▼'.abs($row['rank_delta']) }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="acc-zero-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <strong style="color: var(--cbm-blue);">{{ $row['reg'] }}</strong>
                                    @if(! empty($row['country_name']))
                                        <div style="font-size: 0.67rem; color: var(--cbm-text-muted); font-weight: 600;">{{ $row['country_name'] }}</div>
                                    @endif
                                </td>
                                <td>{{ $row['aoc'] }}</td>
                                <td>{{ $row['type'] ?: '-' }}</td>
                                <td>{{ $row['acsc_score'] !== null ? number_format($row['acsc_score'], 1) : '-' }}</td>
                                <td>{{ $row['self_audit_score'] !== null ? number_format($row['self_audit_score'], 1) : '-' }}</td>
                                <td>
                                    <span class="{{ $row['dmi']['closed'] === 0 ? 'acc-zero-muted' : '' }}">{{ $row['dmi']['closed'] }}</span>
                                    /
                                    <span class="{{ $row['dmi']['open'] === 0 ? 'acc-zero-muted' : '' }}">{{ $row['dmi']['open'] }}</span>
                                    /
                                    <span class="{{ $row['dmi']['overdue'] === 0 ? 'acc-zero-muted' : '' }}" style="{{ $row['dmi']['overdue'] > 0 ? 'color: #ef4444; font-weight: 800;' : '' }}">{{ $row['dmi']['overdue'] }}</span>
                                </td>
                                <td>
                                    <span class="{{ $row['nsrdi']['closed'] === 0 ? 'acc-zero-muted' : '' }}">{{ $row['nsrdi']['closed'] }}</span>
                                    /
                                    <span class="{{ $row['nsrdi']['open'] === 0 ? 'acc-zero-muted' : '' }}">{{ $row['nsrdi']['open'] }}</span>
                                    /
                                    <span class="{{ $row['nsrdi']['overdue'] === 0 ? 'acc-zero-muted' : '' }}" style="{{ $row['nsrdi']['overdue'] > 0 ? 'color: #ef4444; font-weight: 800;' : '' }}">{{ $row['nsrdi']['overdue'] }}</span>
                                </td>
                                <td>
                                    <span class="{{ $row['cml']['closed'] === 0 ? 'acc-zero-muted' : '' }}">{{ $row['cml']['closed'] }}</span>
                                    /
                                    <span class="{{ $row['cml']['open'] === 0 ? 'acc-zero-muted' : '' }}">{{ $row['cml']['open'] }}</span>
                                </td>
                                <td>
                                    <span class="{{ $row['ict']['closed'] === 0 ? 'acc-zero-muted' : '' }}">{{ $row['ict']['closed'] }}</span>
                                    /
                                    <span class="{{ $row['ict']['open'] === 0 ? 'acc-zero-muted' : '' }}">{{ $row['ict']['open'] }}</span>
                                    /
                                    <span class="{{ $row['ict']['overdue'] === 0 ? 'acc-zero-muted' : '' }}" style="{{ $row['ict']['overdue'] > 0 ? 'color: #ef4444; font-weight: 800;' : '' }}">{{ $row['ict']['overdue'] }}</span>
                                </td>
                                <td>{{ number_format($row['base_score'], 2) }}</td>
                                <td style="color: {{ $row['total_penalty'] > 0 ? '#f87171' : 'var(--cbm-text-muted)' }}; font-weight: {{ $row['total_penalty'] > 0 ? '700' : '500' }};">
                                    -{{ number_format($row['total_penalty'], 2) }}
                                </td>
                                <td>
                                    <div style="display: inline-flex; align-items: center; gap: 0.45rem;">
                                        <div class="acc-mini-bar" style="width: 38px;">
                                            <div class="acc-mini-bar-fill" style="width: {{ max(0, min(100, $row['final_score'])) }}%; background: {{ $scoreColor }};"></div>
                                        </div>
                                        <strong style="font-size: 0.88rem; color: var(--cbm-text);">{{ number_format($row['final_score'], 2) }}</strong>
                                    </div>
                                </td>
                                <td>
                                    <span class="acc-badge acc-grade-{{ $row['grade'] }}">{{ $row['grade'] }}</span>
                                </td>
                                <td>
                                    <span class="acc-badge {{ $vipClass }}">{{ $row['vip_label'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="15" style="text-align: center; padding: 2rem; color: var(--cbm-text-muted);">
                                    Data tidak ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Mobile Cards --}}
        <div class="mcard-mobile-list acc-tabular">
            @forelse($fleetRows as $row)
                @php
                    $vipClass = $row['is_grounded'] ? 'acc-vip-aog' : ($row['vip_ready'] ? 'acc-vip-ready' : 'acc-vip-non');
                    $scoreColor = $row['final_score'] >= 90 ? '#10b981' : ($row['final_score'] >= 80 ? '#38bdf8' : ($row['final_score'] >= 60 ? '#f59e0b' : '#ef4444'));
                @endphp
                <div wire:click="openDetail('{{ $row['reg'] }}')" class="acc-mobile-card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <span style="font-size: 0.72rem; font-weight: 800; color: var(--cbm-text-muted);">
                                    {{ $row['rank'] !== null ? '#'.$row['rank'] : '-' }}
                                </span>
                                <strong style="font-size: 0.92rem; color: var(--cbm-blue);">{{ $row['reg'] }}</strong>
                            </div>
                            <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.1rem;">
                                {{ ! empty($row['country_name']) ? $row['country_name'].' · ' : '' }}{{ $row['aoc'] }} &middot; {{ $row['type'] ?: '-' }}
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; justify-content: flex-end;">
                            <strong style="font-size: 0.95rem; color: {{ $scoreColor }};">{{ number_format($row['final_score'], 1) }}</strong>
                            <span class="acc-badge acc-grade-{{ $row['grade'] }}">{{ $row['grade'] }}</span>
                            <span class="acc-badge {{ $vipClass }}">{{ $row['vip_label'] }}</span>
                        </div>
                    </div>
                    <div class="acc-mobile-strip">
                        <div>
                            <div style="font-size: 0.65rem; color: var(--cbm-text-muted);">ACSC</div>
                            <strong>{{ $row['acsc_score'] !== null ? number_format($row['acsc_score'], 1) : '-' }}</strong>
                        </div>
                        <div>
                            <div style="font-size: 0.65rem; color: var(--cbm-text-muted);">Self Audit</div>
                            <strong>{{ $row['self_audit_score'] !== null ? number_format($row['self_audit_score'], 1) : '-' }}</strong>
                        </div>
                        <div>
                            <div style="font-size: 0.65rem; color: var(--cbm-text-muted);">Open / Due</div>
                            <strong>
                                {{ $row['open_total'] }} /
                                <span style="color: {{ $row['overdue_total'] > 0 ? '#ef4444' : 'inherit' }};">{{ $row['overdue_total'] }}</span>
                            </strong>
                        </div>
                    </div>
                </div>
            @empty
                <div style="padding: 1.5rem; text-align: center; font-size: 0.8rem; color: var(--cbm-text-muted);">
                    Data tidak ditemukan.
                </div>
            @endforelse
        </div>

        @if($fleetRows->hasPages())
            <div style="padding: 0.85rem 1.25rem; border-top: 1px solid var(--cbm-divider);">
                {{ $fleetRows->links() }}
            </div>
        @endif
    </div>

    {{-- Detail Modal --}}
    @if($showDetailModal && $detailBreakdown !== null)
        @php
            $dAc = $detailBreakdown['aircraft'];
            $dItems = $detailBreakdown['active_items'];
            $dDmiItems = $detailBreakdown['dmi_open_items'] ?? [];
            $dNsrdiItems = $detailBreakdown['nsrdi_open_items'] ?? [];
            $dOtherItems = $detailBreakdown['other_open_items'] ?? [];
        @endphp
        <div class="acc-modal-backdrop" wire:click.self="closeDetail" wire:key="acc-detail-modal-{{ $dAc['reg'] }}">
            <div class="mod-card acc-modal-card acc-tabular" x-data="{ modalTab: 'all' }">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem; margin-bottom: 1rem;">
                    <div>
                        <div style="font-size: 0.72rem; font-weight: 700; color: var(--cbm-text-muted); text-transform: uppercase; letter-spacing: 0.04em;">
                            Detail Kondisi &middot; {{ $detailBreakdown['period']['label'] }}
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap; margin-top: 0.2rem;">
                            <h3 style="margin: 0; font-size: 1.25rem; font-weight: 800; color: var(--cbm-text);">{{ $dAc['reg'] }}</h3>
                            @if(! empty($dAc['country_label']))
                                <span class="acc-badge acc-vip-non">{{ $dAc['country_label'] }}</span>
                            @endif
                            <span class="acc-badge acc-grade-{{ $dAc['grade'] }}">Grade {{ $dAc['grade'] }}</span>
                            <span class="acc-badge {{ $dAc['is_grounded'] ? 'acc-vip-aog' : ($dAc['vip_ready'] ? 'acc-vip-ready' : 'acc-vip-non') }}">
                                {{ $dAc['vip_label'] }}
                            </span>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.45rem;">
                        @if(Route::has('aircraft.history'))
                            <a href="{{ route('aircraft.history', ['view' => 'detail', 'reg' => $dAc['reg']]) }}" wire:navigate class="mod-btn-outline" style="font-size: 0.76rem; text-decoration: none;">
                                Aircraft History
                            </a>
                        @endif
                        <button type="button" wire:click="closeDetail" class="mod-btn-outline" style="padding: 0.35rem 0.65rem; font-size: 1rem; line-height: 1;" aria-label="Tutup">&times;</button>
                    </div>
                </div>

                <div class="acc-modal-stats">
                    <div class="acc-modal-stat-box">
                        <div class="mod-stat-label">Base Score</div>
                        <div style="font-weight: 800; font-size: 1.05rem; margin-top: 0.2rem;">{{ number_format($dAc['base_score'], 2) }}</div>
                    </div>
                    <div class="acc-modal-stat-box">
                        <div class="mod-stat-label">Penalti</div>
                        <div style="font-weight: 800; font-size: 1.05rem; margin-top: 0.2rem; color: #f87171;">-{{ number_format($dAc['total_penalty'], 2) }}</div>
                    </div>
                    <div class="acc-modal-stat-box">
                        <div class="mod-stat-label">Final Score</div>
                        <div style="font-weight: 800; font-size: 1.1rem; margin-top: 0.2rem; color: #10b981;">{{ number_format($dAc['final_score'], 2) }}</div>
                    </div>
                    <div class="acc-modal-stat-box">
                        <div class="mod-stat-label">ACSC / Self Audit</div>
                        <div style="font-weight: 800; font-size: 0.95rem; margin-top: 0.25rem;">
                            {{ $dAc['acsc_score'] !== null ? number_format($dAc['acsc_score'], 1) : '-' }} /
                            {{ $dAc['self_audit_score'] !== null ? number_format($dAc['self_audit_score'], 1) : '-' }}
                        </div>
                    </div>
                </div>

                <div class="acc-pillar-strip">
                    <div class="acc-pillar-box">
                        <div style="font-size: 0.65rem; font-weight: 700; color: var(--cbm-text-muted);">ACSC</div>
                        <strong style="font-size: 0.85rem;">{{ $dAc['acsc_score'] !== null ? number_format($dAc['acsc_score'], 1).'%' : '-' }}</strong>
                    </div>
                    <div class="acc-pillar-box">
                        <div style="font-size: 0.65rem; font-weight: 700; color: var(--cbm-text-muted);">Self Audit</div>
                        <strong style="font-size: 0.85rem;">{{ $dAc['self_audit_score'] !== null ? number_format($dAc['self_audit_score'], 1).'%' : '-' }}</strong>
                    </div>
                    <div class="acc-pillar-box acc-pillar-btn" @click="modalTab = 'nsrdi'" :class="{ 'is-active': modalTab === 'nsrdi' }">
                        <div style="font-size: 0.65rem; font-weight: 700; color: var(--cbm-text-muted);">NSRDI</div>
                        <strong style="font-size: 0.85rem;">{{ number_format($dAc['nsrdi_score'], 1) }}%</strong>
                        <div style="font-size: 0.64rem; color: var(--cbm-text-muted);">{{ $dAc['nsrdi']['closed'] }}C / {{ $dAc['nsrdi']['open'] }}O / {{ $dAc['nsrdi']['overdue'] }}D</div>
                    </div>
                    <div class="acc-pillar-box acc-pillar-btn" @click="modalTab = 'dmi'" :class="{ 'is-active': modalTab === 'dmi' }">
                        <div style="font-size: 0.65rem; font-weight: 700; color: var(--cbm-text-muted);">DMI</div>
                        <strong style="font-size: 0.85rem;">{{ number_format($dAc['dmi_score'], 1) }}%</strong>
                        <div style="font-size: 0.64rem; color: var(--cbm-text-muted);">{{ $dAc['dmi']['closed'] }}C / {{ $dAc['dmi']['open'] }}O / {{ $dAc['dmi']['overdue'] }}D</div>
                    </div>
                    <div class="acc-pillar-box">
                        <div style="font-size: 0.65rem; font-weight: 700; color: var(--cbm-text-muted);">CML</div>
                        <strong style="font-size: 0.85rem;">{{ number_format($dAc['cml_score'], 1) }}%</strong>
                        <div style="font-size: 0.64rem; color: var(--cbm-text-muted);">{{ $dAc['cml']['closed'] }}C / {{ $dAc['cml']['open'] }}O</div>
                    </div>
                    <div class="acc-pillar-box">
                        <div style="font-size: 0.65rem; font-weight: 700; color: var(--cbm-text-muted);">Findings</div>
                        <strong style="font-size: 0.85rem;">{{ number_format($dAc['ict_score'], 1) }}%</strong>
                        <div style="font-size: 0.64rem; color: var(--cbm-text-muted);">{{ $dAc['ict']['closed'] }}C / {{ $dAc['ict']['open'] }}O / {{ $dAc['ict']['overdue'] }}D</div>
                    </div>
                </div>

                {{-- Modal Open-Item Filter Tabs --}}
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <div class="acc-seg-group">
                        <button type="button" @click="modalTab = 'all'" :class="{ 'is-active': modalTab === 'all' }" class="acc-seg-btn">
                            Semua ({{ count($dItems) }})
                        </button>
                        <button type="button" @click="modalTab = 'dmi'" :class="{ 'is-active': modalTab === 'dmi' }" class="acc-seg-btn">
                            DMI Open ({{ count($dDmiItems) }})
                        </button>
                        <button type="button" @click="modalTab = 'nsrdi'" :class="{ 'is-active': modalTab === 'nsrdi' }" class="acc-seg-btn">
                            NSRDI Open ({{ count($dNsrdiItems) }})
                        </button>
                        <button type="button" @click="modalTab = 'other'" :class="{ 'is-active': modalTab === 'other' }" class="acc-seg-btn">
                            CML &amp; Finding ({{ count($dOtherItems) }})
                        </button>
                    </div>
                </div>

                {{-- Section 1: DMI Open --}}
                <div class="acc-modal-section" x-show="modalTab === 'all' || modalTab === 'dmi'">
                    <div class="acc-modal-section-head">
                        <span class="acc-modal-section-title">
                            DMI Open
                            <span class="acc-badge {{ count($dDmiItems) > 0 ? 'acc-grade-C' : 'acc-grade-A' }}">{{ count($dDmiItems) }}</span>
                        </span>
                    </div>
                    @if(count($dDmiItems) === 0)
                        <div style="padding: 0.75rem 0.9rem; border-radius: 0.65rem; border: 1px dashed var(--cbm-divider); color: var(--cbm-text-muted); font-size: 0.78rem;">
                            Tidak ada DMI Open.
                        </div>
                    @else
                        <div class="mod-table-wrap">
                            <table class="mod-table mod-table-nosticky">
                                <thead>
                                    <tr>
                                        <th>DMI No</th>
                                        <th>Cat / Defer</th>
                                        <th>Deskripsi</th>
                                        <th>PN Required</th>
                                        <th>Plan STA</th>
                                        <th>Due Date</th>
                                        <th>Remarks</th>
                                        <th>Status</th>
                                        <th>Penalti</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($dDmiItems as $it)
                                        <tr>
                                            <td><strong>{{ $it['doc_no'] }}</strong></td>
                                            <td>
                                                {{ $it['category'] ?: '-' }}
                                                @if(! empty($it['defer_type']))
                                                    <div style="font-size: 0.68rem; color: var(--cbm-text-muted);">{{ $it['defer_type'] }}</div>
                                                @endif
                                            </td>
                                            <td style="white-space: normal; min-width: 190px; max-width: 260px;">{{ \Illuminate\Support\Str::limit($it['description'], 120) }}</td>
                                            <td>{{ $it['part_number'] ?: '-' }}</td>
                                            <td>{{ $it['station'] ?: '-' }}</td>
                                            <td>{{ $it['due_date'] ?: '-' }}</td>
                                            <td style="white-space: normal; min-width: 130px; max-width: 210px;">{{ $it['remarks'] ? \Illuminate\Support\Str::limit($it['remarks'], 90) : '-' }}</td>
                                            <td>
                                                <span class="acc-badge {{ $it['is_overdue'] ? 'acc-grade-D' : 'acc-grade-C' }}">
                                                    {{ $it['is_overdue'] ? 'OVERDUE' : 'OPEN' }}
                                                </span>
                                            </td>
                                            <td style="color: #f87171; font-weight: 800;">-{{ number_format($it['penalty'], 1) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- Section 2: NSRDI Open --}}
                <div class="acc-modal-section" x-show="modalTab === 'all' || modalTab === 'nsrdi'">
                    <div class="acc-modal-section-head">
                        <span class="acc-modal-section-title">
                            NSRDI Open
                            <span class="acc-badge {{ count($dNsrdiItems) > 0 ? 'acc-grade-C' : 'acc-grade-A' }}">{{ count($dNsrdiItems) }}</span>
                        </span>
                    </div>
                    @if(count($dNsrdiItems) === 0)
                        <div style="padding: 0.75rem 0.9rem; border-radius: 0.65rem; border: 1px dashed var(--cbm-divider); color: var(--cbm-text-muted); font-size: 0.78rem;">
                            Tidak ada NSRDI Open.
                        </div>
                    @else
                        <div class="mod-table-wrap">
                            <table class="mod-table mod-table-nosticky">
                                <thead>
                                    <tr>
                                        <th>NSRDI</th>
                                        <th>Deskripsi</th>
                                        <th>Part Number</th>
                                        <th>Plan STA</th>
                                        <th>Due Date</th>
                                        <th>Remarks</th>
                                        <th>Status</th>
                                        <th>Penalti</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($dNsrdiItems as $it)
                                        <tr>
                                            <td>
                                                <strong>{{ $it['doc_no'] }}</strong>
                                                @if(! empty($it['category']))
                                                    <div style="font-size: 0.68rem; color: var(--cbm-text-muted);">{{ $it['category'] }}</div>
                                                @endif
                                            </td>
                                            <td style="white-space: normal; min-width: 190px; max-width: 260px;">{{ \Illuminate\Support\Str::limit($it['description'], 120) }}</td>
                                            <td style="white-space: normal; min-width: 110px; max-width: 170px;">
                                                {{ $it['part_number'] ?: '-' }}
                                                @if(! empty($it['part_description']))
                                                    <div style="font-size: 0.68rem; color: var(--cbm-text-muted);">{{ \Illuminate\Support\Str::limit($it['part_description'], 60) }}</div>
                                                @endif
                                            </td>
                                            <td>{{ $it['station'] ?: '-' }}</td>
                                            <td>{{ $it['due_date'] ?: '-' }}</td>
                                            <td style="white-space: normal; min-width: 130px; max-width: 210px;">{{ $it['remarks'] ? \Illuminate\Support\Str::limit($it['remarks'], 90) : '-' }}</td>
                                            <td>
                                                <span class="acc-badge {{ $it['is_overdue'] ? 'acc-grade-D' : 'acc-grade-C' }}">
                                                    {{ $it['is_overdue'] ? 'OVERDUE' : 'OPEN' }}
                                                </span>
                                            </td>
                                            <td style="color: #f87171; font-weight: 800;">-{{ number_format($it['penalty'], 1) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- Section 3: CML & Finding Open --}}
                @if(count($dOtherItems) > 0)
                    <div class="acc-modal-section" x-show="modalTab === 'all' || modalTab === 'other'">
                        <div class="acc-modal-section-head">
                            <span class="acc-modal-section-title">
                                CML &amp; Finding Open
                                <span class="acc-badge acc-grade-C">{{ count($dOtherItems) }}</span>
                            </span>
                        </div>
                        <div class="mod-table-wrap">
                            <table class="mod-table mod-table-nosticky">
                                <thead>
                                    <tr>
                                        <th>Sumber</th>
                                        <th>No. Dokumen</th>
                                        <th>Deskripsi</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                        <th>Penalti</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($dOtherItems as $it)
                                        <tr>
                                            <td><strong>{{ $it['source'] }}</strong></td>
                                            <td>{{ $it['doc_no'] }}</td>
                                            <td style="white-space: normal; min-width: 200px; max-width: 280px;">{{ \Illuminate\Support\Str::limit($it['description'], 110) }}</td>
                                            <td>{{ $it['due_date'] ?: '-' }}</td>
                                            <td>
                                                <span class="acc-badge {{ $it['is_overdue'] ? 'acc-grade-D' : 'acc-grade-C' }}">
                                                    {{ $it['is_overdue'] ? 'OVERDUE' : 'OPEN' }}
                                                </span>
                                            </td>
                                            <td style="color: #f87171; font-weight: 800;">-{{ number_format($it['penalty'], 1) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @else
                    <div class="acc-modal-section" x-show="modalTab === 'other'">
                        <div style="padding: 0.75rem 0.9rem; border-radius: 0.65rem; border: 1px dashed var(--cbm-divider); color: var(--cbm-text-muted); font-size: 0.78rem;">
                            Tidak ada CML atau Finding Open.
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
