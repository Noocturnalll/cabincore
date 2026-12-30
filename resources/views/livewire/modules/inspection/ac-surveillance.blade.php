<div class="cbm-page-container">
    <style>
        /* ═══════════════════════════════════════════════════════════
           GLOBAL RESET & OUTLINE PREVENTION (No ugly browser white rings)
        ═══════════════════════════════════════════════════════════ */
        .cbm-page-container button,
        .cbm-page-container select,
        .cbm-page-container input,
        .cbm-page-container textarea {
            outline: none !important;
        }
        .cbm-page-container button:focus,
        .cbm-page-container button:focus-visible,
        .cbm-page-container select:focus,
        .cbm-page-container select:focus-visible,
        .cbm-page-container input:focus,
        .cbm-page-container input:focus-visible,
        .cbm-page-container textarea:focus,
        .cbm-page-container textarea:focus-visible {
            outline: none !important;
        }

        /* ═══════════════════════════════════════════════════════════
           CBM CARD PANELS & SUB-SURFACES (Seamless Dark & Light Mode)
        ═══════════════════════════════════════════════════════════ */
        .cbm-panel-card {
            background: var(--cbm-card-bg, #222127);
            border: 1px solid var(--cbm-card-border, #34333C);
            border-radius: 0.875rem;
            padding: 1.25rem;
            box-shadow: var(--cbm-card-shadow, 0 4px 1.5rem rgba(0, 0, 0, 0.45));
            transition: var(--cbm-transition, all 0.3s ease);
        }
        .cbm-sub-card {
            background: #17161B;
            border: 1px solid var(--cbm-border, #34333C);
            border-radius: 0.625rem;
            transition: all 0.2s ease;
        }
        .cbm-sub-card:hover {
            border-color: rgba(99, 130, 246, 0.35);
        }
        /* Light mode sub-card overrides */
        .cbm-light .cbm-sub-card {
            background: #f8fafc !important;
            border-color: #e2e8f0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }
        .cbm-light .cbm-sub-card:hover {
            border-color: #93c5fd;
        }

        /* ── Live Estimate Pill ── */
        .cbm-live-estimate {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.35);
            border-radius: 6px;
            padding: 0.35rem 0.85rem;
        }
        .cbm-live-estimate-label {
            font-size: 0.75rem;
            font-weight: 700;
            color: #a7f3d0;
        }
        .cbm-light .cbm-live-estimate-label {
            color: #047857 !important;
        }

        /* ── 5 Mini Stats Strip ── */
        .cbm-stat-strip {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(4.2rem, 1fr));
            gap: 0.35rem;
            text-align: center;
            margin-bottom: 0.85rem;
            background: var(--cbm-input-bg, #17161B);
            border: 1px solid var(--cbm-card-border, #34333C);
            padding: 0.5rem 0.25rem;
            border-radius: 6px;
        }
        .cbm-light .cbm-stat-strip {
            background: #ffffff !important;
            border-color: #e2e8f0 !important;
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.03);
        }

        /* ── Progress Bar Tracks ── */
        .cbm-progress-track {
            height: 6px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 9999px;
            overflow: hidden;
        }
        .cbm-light .cbm-progress-track {
            background: #e2e8f0 !important;
        }
        .cbm-progress-track-lg {
            height: 10px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 9999px;
            overflow: hidden;
        }
        .cbm-light .cbm-progress-track-lg {
            background: #e2e8f0 !important;
        }

        /* ── Per-AOC Breakdown Chips (Month & Quarter) ── */
        .cbm-aoc-chip {
            background: rgba(15, 22, 35, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 5px;
            padding: 0.25rem 0.35rem;
            text-align: center;
            transition: all 0.15s ease;
        }
        .cbm-light .cbm-aoc-chip {
            background: #ffffff !important;
            border-color: #e2e8f0 !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }
        .cbm-aoc-chip.is-achieved {
            border-color: rgba(16, 185, 129, 0.35);
        }
        .cbm-light .cbm-aoc-chip.is-achieved {
            border-color: rgba(16, 185, 129, 0.45) !important;
            background: rgba(16, 185, 129, 0.06) !important;
        }

        /* ── Month Card October Highlight ── */
        .cbm-card-october {
            border: 1px solid rgba(16, 185, 129, 0.45) !important;
            background: rgba(16, 185, 129, 0.05) !important;
            box-shadow: 0 2px 10px rgba(16, 185, 129, 0.08) !important;
        }
        .cbm-light .cbm-card-october {
            border: 1px solid rgba(16, 185, 129, 0.55) !important;
            background: rgba(16, 185, 129, 0.08) !important;
            box-shadow: 0 2px 10px rgba(16, 185, 129, 0.12) !important;
        }

        /* ── Leaderboard AOC Switcher Segment ── */
        .cbm-aoc-switcher {
            display: inline-flex;
            align-items: center;
            background: var(--cbm-input-bg, #1e2a40);
            border: 1px solid var(--cbm-input-border, rgba(99, 130, 180, 0.25));
            border-radius: 0.55rem;
            padding: 3px;
            gap: 3px;
            margin-bottom: 0.85rem;
            overflow-x: auto;
            max-width: 100%;
        }
        .cbm-light .cbm-aoc-switcher {
            background: #f1f5f9 !important;
            border-color: #cbd5e1 !important;
        }

        /* ═══════════════════════════════════════════════════════════
           PILL SEGMENTED TOGGLE (Quarterly | Monthly, Latest | Avg)
        ═══════════════════════════════════════════════════════════ */
        .cbm-pill-toggle {
            display: inline-flex;
            align-items: center;
            background: var(--cbm-input-bg, #1e2a40);
            border: 1px solid var(--cbm-input-border, rgba(99, 130, 180, 0.25));
            border-radius: 0.5rem;
            padding: 3px;
            gap: 3px;
            user-select: none;
        }
        .cbm-light .cbm-pill-toggle {
            background: #f1f5f9 !important;
            border-color: #cbd5e1 !important;
        }
        .cbm-pill-toggle-btn {
            padding: 0.35rem 0.85rem;
            font-size: 0.75rem;
            font-weight: 700;
            border-radius: 0.375rem;
            border: 1px solid transparent;
            background: transparent;
            color: var(--cbm-text-muted, #8899b4);
            cursor: pointer;
            font-family: inherit;
            transition: all 0.18s ease;
            white-space: nowrap;
            line-height: 1.2;
            outline: none !important;
            text-decoration: none !important;
            -webkit-tap-highlight-color: transparent;
        }
        .cbm-pill-toggle-btn:focus,
        .cbm-pill-toggle-btn:focus-visible {
            outline: none !important;
            box-shadow: none !important;
        }
        .cbm-pill-toggle-btn:hover {
            color: var(--cbm-text, #e8edf5);
        }
        .cbm-light .cbm-pill-toggle-btn {
            color: #64748b;
        }
        .cbm-light .cbm-pill-toggle-btn:hover {
            color: #0f172a;
        }
        .cbm-pill-toggle-btn.is-active {
            background: var(--cbm-blue, #0284c7);
            color: #ffffff !important;
            border-color: rgba(255, 255, 255, 0.15);
            box-shadow: 0 2px 8px rgba(2, 132, 199, 0.35) !important;
            outline: none !important;
        }

        /* ═══════════════════════════════════════════════════════════
           CONTROLS: SELECT & INPUTS (CBM Styled with SVG Chevron)
        ═══════════════════════════════════════════════════════════ */
        .cbm-select-control {
            background-color: var(--cbm-input-bg, #1e2a40);
            border: 1px solid var(--cbm-input-border, rgba(99, 130, 180, 0.25));
            border-radius: 0.5rem;
            padding: 0.45rem 2.25rem 0.45rem 0.75rem;
            font-size: 0.8125rem;
            font-weight: 600;
            font-family: inherit;
            color: var(--cbm-text, #e8edf5);
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%238899b4' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            cursor: pointer;
            transition: all 0.2s ease;
            line-height: 1.3;
        }
        .cbm-light .cbm-select-control {
            background-color: #ffffff !important;
            border-color: #cbd5e1 !important;
            color: #1e293b !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        }
        .cbm-select-control:hover {
            border-color: rgba(77, 159, 255, 0.5);
        }
        .cbm-select-control:focus {
            border-color: var(--cbm-blue, #4d9fff);
            box-shadow: 0 0 0 3px var(--cbm-blue-glow, rgba(77, 159, 255, 0.25));
        }
        .cbm-select-control option {
            background-color: var(--cbm-sidebar-bg, #17161B);
            color: var(--cbm-text, #e8edf5);
            padding: 0.4rem;
        }
        .cbm-light .cbm-select-control option {
            background-color: #ffffff !important;
            color: #1e293b !important;
        }

        .cbm-input-control {
            background-color: var(--cbm-input-bg, #1e2a40);
            border: 1px solid var(--cbm-input-border, rgba(99, 130, 180, 0.25));
            border-radius: 0.5rem;
            padding: 0.45rem 0.75rem;
            font-size: 0.8125rem;
            font-weight: 500;
            font-family: inherit;
            color: var(--cbm-text, #e8edf5);
            transition: all 0.2s ease;
            line-height: 1.3;
        }
        .cbm-light .cbm-input-control {
            background-color: #ffffff !important;
            border-color: #cbd5e1 !important;
            color: #1e293b !important;
        }
        .cbm-input-control:hover {
            border-color: rgba(77, 159, 255, 0.5);
        }
        .cbm-input-control:focus {
            border-color: var(--cbm-blue, #4d9fff);
            box-shadow: 0 0 0 3px var(--cbm-blue-glow, rgba(77, 159, 255, 0.25));
        }
        .cbm-input-control::placeholder {
            color: var(--cbm-text-sub, #5c6e88);
        }
        .cbm-light .cbm-input-control::placeholder {
            color: #94a3b8;
        }

        /* ═══════════════════════════════════════════════════════════
           AOC BRANDED TAB BUTTONS
        ═══════════════════════════════════════════════════════════ */
        .cbm-aoc-btn {
            padding: 0.42rem 0.9rem;
            font-size: 0.75rem;
            border-radius: 0.45rem;
            border: 1px solid transparent;
            background: transparent;
            color: var(--cbm-text-muted, #8899b4);
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-family: inherit;
            font-weight: 600;
            outline: none !important;
            text-decoration: none !important;
            -webkit-tap-highlight-color: transparent;
        }
        .cbm-aoc-btn:focus,
        .cbm-aoc-btn:focus-visible {
            outline: none !important;
        }
        .cbm-aoc-btn:hover {
            color: var(--cbm-text, #e8edf5);
            background: rgba(255, 255, 255, 0.05);
        }
        .cbm-light .cbm-aoc-btn {
            color: #475569;
        }
        .cbm-light .cbm-aoc-btn:hover {
            color: #0f172a;
            background: rgba(0, 0, 0, 0.04);
        }
        .cbm-light .cbm-aoc-btn.is-active {
            color: var(--aoc-accent, #0284c7) !important;
            font-weight: 800;
        }

        /* ═══════════════════════════════════════════════════════════
           SUB-NAV TABS (Fluid Transition, Zero Invisible Text)
        ═══════════════════════════════════════════════════════════ */
        .cbm-fluid-tabs-container {
            display: inline-flex;
            align-items: center;
            background: var(--cbm-input-bg, #1e2a40);
            border: 1px solid var(--cbm-card-border, rgba(99, 130, 180, 0.25));
            border-radius: 0.75rem;
            padding: 0.35rem;
            gap: 0.35rem;
            margin-bottom: 1.5rem;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.25), 0 2px 8px rgba(0, 0, 0, 0.1);
            overflow-x: auto;
            max-width: 100%;
            scrollbar-width: none;
        }
        .cbm-light .cbm-fluid-tabs-container {
            background: #ffffff !important;
            border-color: #cbd5e1 !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06), inset 0 1px 2px rgba(0, 0, 0, 0.02) !important;
        }
        .cbm-fluid-tabs-container::-webkit-scrollbar {
            display: none;
        }
        .cbm-fluid-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.55rem 1.15rem;
            font-size: 0.8125rem;
            font-weight: 600;
            border-radius: 0.55rem;
            border: 1px solid transparent;
            background: transparent;
            color: var(--cbm-text-muted, #8899b4);
            cursor: pointer;
            font-family: inherit;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            white-space: nowrap;
            user-select: none;
            outline: none !important;
            text-decoration: none !important;
            -webkit-tap-highlight-color: transparent;
        }
        .cbm-fluid-tab-btn:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.06);
        }
        .cbm-fluid-tab-btn:focus,
        .cbm-fluid-tab-btn:focus-visible {
            outline: none !important;
            box-shadow: none !important;
        }
        /* Active button in Dark Mode: Solid blue pill */
        .cbm-fluid-tab-btn.is-active,
        .cbm-fluid-tab-btn.is-active-init {
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%) !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            border-color: rgba(56, 189, 248, 0.6) !important;
            box-shadow: 0 4px 14px rgba(2, 132, 199, 0.4), inset 0 1px 1px rgba(255, 255, 255, 0.25) !important;
        }

        /* Light Mode Tab Styles */
        .cbm-light .cbm-fluid-tab-btn {
            color: #475569 !important;
            background: transparent !important;
            border-color: transparent !important;
        }
        .cbm-light .cbm-fluid-tab-btn:hover {
            color: #0f172a !important;
            background: rgba(0, 0, 0, 0.04) !important;
        }
        /* Active button in Light Mode: Solid bright blue pill with white text */
        .cbm-light .cbm-fluid-tab-btn.is-active,
        .cbm-light .cbm-fluid-tab-btn.is-active-init {
            background: #0284c7 !important;
            color: #ffffff !important;
            border-color: #0284c7 !important;
            box-shadow: 0 2px 8px rgba(2, 132, 199, 0.35) !important;
        }

        .cbm-tab-svg {
            width: 1rem;
            height: 1rem;
            flex-shrink: 0;
            opacity: 0.75;
            transition: opacity 0.2s ease, transform 0.2s ease;
            stroke: currentColor;
        }
        .cbm-fluid-tab-btn:hover .cbm-tab-svg {
            opacity: 1;
            transform: translateY(-0.5px);
        }
        .cbm-fluid-tab-btn.is-active .cbm-tab-svg,
        .cbm-fluid-tab-btn.is-active-init .cbm-tab-svg {
            opacity: 1;
            transform: translateY(-0.5px);
            stroke: #ffffff !important;
            color: #ffffff !important;
        }
        .cbm-tab-count-badge {
            font-size: 0.6875rem;
            font-weight: 800;
            padding: 0.1rem 0.5rem;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.12);
            color: #cbd5e1;
            transition: all 0.2s ease;
        }
        .cbm-light .cbm-tab-count-badge {
            background: #e2e8f0 !important;
            color: #475569 !important;
        }
        .cbm-fluid-tab-btn.is-active .cbm-tab-count-badge,
        .cbm-fluid-tab-btn.is-active-init .cbm-tab-count-badge {
            background: rgba(255, 255, 255, 0.25) !important;
            color: #ffffff !important;
            box-shadow: none !important;
        }

        /* ═══════════════════════════════════════════════════════════
           PAGINATION (Seamless Light & Dark Mode)
        ═══════════════════════════════════════════════════════════ */
        .cbm-pagination-wrapper {
            margin-top: 1.25rem;
            padding-top: 1rem;
            border-top: 1px solid var(--cbm-divider, rgba(99, 130, 180, 0.15));
        }
        .cbm-light .cbm-pagination-wrapper {
            border-top-color: #e2e8f0 !important;
        }

        /* Light Mode: Pristine white buttons, slate text, blue active page */
        .cbm-light .cbm-pagination-wrapper nav[role="navigation"] p {
            color: #475569 !important;
        }
        .cbm-light .cbm-pagination-wrapper nav[role="navigation"] p span {
            color: #0f172a !important;
            font-weight: 700 !important;
        }
        .cbm-light .cbm-pagination-wrapper nav[role="navigation"] a,
        .cbm-light .cbm-pagination-wrapper nav[role="navigation"] span.inline-flex,
        .cbm-light .cbm-pagination-wrapper nav[role="navigation"] span[aria-disabled="true"] span {
            background-color: #ffffff !important;
            border-color: #cbd5e1 !important;
            color: #334155 !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
        }
        .cbm-light .cbm-pagination-wrapper nav[role="navigation"] a:hover {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
            border-color: #94a3b8 !important;
        }
        .cbm-light .cbm-pagination-wrapper nav[role="navigation"] span[aria-current="page"] span,
        .cbm-light .cbm-pagination-wrapper nav[role="navigation"] span[aria-current="page"] span.inline-flex {
            background-color: #0284c7 !important;
            border-color: #0284c7 !important;
            color: #ffffff !important;
            font-weight: 800 !important;
            box-shadow: 0 2px 6px rgba(2, 132, 199, 0.35) !important;
        }
        .cbm-light .cbm-pagination-wrapper nav[role="navigation"] span[aria-disabled="true"] span,
        .cbm-light .cbm-pagination-wrapper nav[role="navigation"] span[aria-disabled="true"] span.inline-flex {
            background-color: #f8fafc !important;
            border-color: #e2e8f0 !important;
            color: #94a3b8 !important;
            cursor: not-allowed !important;
            box-shadow: none !important;
        }
        .cbm-light .cbm-pagination-wrapper nav[role="navigation"] svg {
            color: currentColor !important;
            fill: currentColor !important;
        }

        /* Dark Mode: Sleek navy buttons, blue active page */
        .cbm-pagination-wrapper nav[role="navigation"] p {
            color: var(--cbm-text-muted, #8899b4);
        }
        .cbm-pagination-wrapper nav[role="navigation"] p span {
            color: var(--cbm-text, #e8edf5);
            font-weight: 700;
        }
        .cbm-pagination-wrapper nav[role="navigation"] a,
        .cbm-pagination-wrapper nav[role="navigation"] span.inline-flex {
            background-color: #1e2a40;
            border-color: rgba(99, 130, 180, 0.25);
            color: var(--cbm-text-muted, #8899b4);
        }
        .cbm-pagination-wrapper nav[role="navigation"] a:hover {
            background-color: #263550;
            color: #ffffff;
            border-color: rgba(99, 130, 180, 0.45);
        }
        .cbm-pagination-wrapper nav[role="navigation"] span[aria-current="page"] span,
        .cbm-pagination-wrapper nav[role="navigation"] span[aria-current="page"] span.inline-flex {
            background-color: #0284c7 !important;
            border-color: #0284c7 !important;
            color: #ffffff !important;
            font-weight: 800 !important;
            box-shadow: 0 2px 8px rgba(2, 132, 199, 0.4) !important;
        }
        .cbm-pagination-wrapper nav[role="navigation"] span[aria-disabled="true"] span,
        .cbm-pagination-wrapper nav[role="navigation"] span[aria-disabled="true"] span.inline-flex {
            background-color: #222127 !important;
            border-color: #34333C !important;
            color: #6B6A75 !important;
            cursor: not-allowed !important;
        }
        .cbm-pagination-wrapper nav[role="navigation"] svg {
            color: currentColor;
            fill: currentColor;
        }

        /* ═══════════════════════════════════════════════════════════
           TABLES & ROW HOVER
        ═══════════════════════════════════════════════════════════ */
        .cbm-table-row {
            border-bottom: 1px solid var(--cbm-divider, rgba(99, 130, 180, 0.14));
            transition: background-color 0.15s ease;
        }
        .cbm-table-row:hover {
            background-color: var(--cbm-nav-hover, rgba(99, 130, 246, 0.10));
        }
        .cbm-clickable-row {
            cursor: pointer;
            user-select: none;
            transition: background-color 0.15s ease, transform 0.1s ease;
        }
        .cbm-clickable-row:hover {
            background-color: var(--cbm-nav-hover, rgba(99, 130, 246, 0.14)) !important;
        }
        .cbm-clickable-row:active {
            transform: scale(0.998);
        }
        .cbm-regn-link {
            transition: color 0.15s ease;
        }
        .cbm-clickable-row:hover .cbm-regn-link {
            color: #0284c7 !important;
            text-decoration: underline;
        }

        .cbm-defect-card {
            border-left: 3px solid #ef4444;
            background: rgba(239, 68, 68, 0.06);
            border-radius: 5px;
            padding: 0.65rem 0.85rem;
            transition: all 0.15s ease;
        }
        .cbm-light .cbm-defect-card {
            background: #fff5f5 !important;
            border-color: rgba(239, 68, 68, 0.25);
        }

        /* ── Detail Modal Card, Scrollbar & Layout ── */
        .cbm-modal-card {
            max-width: 680px;
            width: 100%;
            max-height: calc(100vh - 4.5rem);
            display: flex;
            flex-direction: column;
            padding: 0 !important;
            overflow: hidden;
            border-radius: 0.875rem;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.45);
            background: var(--cbm-surface-high, #2C2B33);
            border: 1px solid var(--cbm-card-border, #34333C);
        }
        .cbm-light .cbm-modal-card {
            background: #ffffff !important;
            border-color: #cbd5e1 !important;
            box-shadow: 0 20px 35px rgba(0, 0, 0, 0.12) !important;
        }
        .cbm-modal-header {
            padding: 1.25rem 1.75rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #34333C;
            background: #222127;
            flex-shrink: 0;
        }
        .cbm-light .cbm-modal-header {
            background: #f8fafc !important;
            border-bottom: 1px solid #e2e8f0 !important;
        }
        .cbm-modal-close-btn {
            background: none;
            border: none;
            font-size: 1.25rem;
            color: var(--cbm-text-muted, #A09FAB);
            cursor: pointer;
            padding: 0.25rem 0.5rem;
            line-height: 1;
            border-radius: 4px;
            transition: all 0.15s ease;
        }
        .cbm-modal-close-btn:hover {
            color: #ef4444 !important;
            background: rgba(239, 68, 68, 0.1);
        }
        .cbm-modal-body {
            padding: 1.5rem 1.75rem;
            overflow-y: auto;
            flex: 1 1 auto;
            min-height: 0;
            scrollbar-width: none;
        }
        .cbm-modal-body::-webkit-scrollbar {
            display: none;
        }
        .cbm-modal-footer {
            padding: 1rem 1.75rem;
            display: grid;
            grid-template-columns: 1.2fr 1fr 1fr;
            gap: 0.75rem;
            border-top: 1px solid #34333C;
            background: #222127;
            flex-shrink: 0;
        }
        .cbm-light .cbm-modal-footer {
            background: #f8fafc !important;
            border-top: 1px solid #e2e8f0 !important;
        }
        .cbm-modal-action-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.65rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.85rem;
            font-weight: 700;
            background: transparent;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .cbm-modal-action-btn:hover {
            background: rgba(148, 163, 200, 0.1);
        }
        .cbm-light .cbm-modal-action-btn:hover {
            background: #f1f5f9;
        }

        /* ── Calendar Grid & Cards ── */
        .cbm-cal-day-card {
            background: var(--cbm-card-bg, #222127);
            border: 1px solid var(--cbm-card-border, #34333C);
            border-radius: 0.625rem;
            padding: 0.65rem 0.8rem;
            display: flex;
            flex-direction: column;
            min-height: 105px;
            transition: all 0.15s ease;
        }
        .cbm-cal-day-card:hover {
            border-color: rgba(99, 130, 246, 0.4);
        }
        .cbm-cal-day-card.is-today {
            border-color: #f59e0b !important;
            box-shadow: 0 0 0 1px #f59e0b;
        }
        .cbm-light .cbm-cal-day-card {
            background: #ffffff !important;
            border-color: #e2e8f0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }
        .cbm-light .cbm-cal-day-card.is-today {
            border-color: #f59e0b !important;
            box-shadow: 0 0 0 1px #f59e0b;
        }
        .cbm-cal-tag {
            display: inline-block;
            font-size: 0.68rem;
            font-weight: 800;
            padding: 0.15rem 0.42rem;
            border-radius: 4px;
            letter-spacing: 0.02em;
            color: #ffffff;
            transition: transform 0.1s ease, filter 0.15s ease;
        }
        .cbm-cal-tag.is-done {
            background: #123326;
            color: #7BEBB8;
            border: 1px solid rgba(61, 220, 151, 0.35);
        }
        .cbm-cal-tag.is-done:hover {
            filter: brightness(1.15);
            transform: scale(1.04);
        }
        .cbm-cal-tag.is-pending {
            background: #3A1A1C;
            color: #FF9E9E;
            border: 1px solid rgba(255, 107, 107, 0.35);
        }
        .cbm-cal-tag.is-important, .cbm-cal-tag.type-important {
            background: #5B7FFF !important;
            color: #ffffff !important;
        }
        .cbm-cal-tag.is-everyday, .cbm-cal-tag.type-everyday {
            background: #D2FC59 !important;
            color: #17161B !important;
        }
        .cbm-cal-tag.is-team, .cbm-cal-tag.type-team {
            background: #38366B !important;
            color: #DAD9FB !important;
        }
        .cbm-cal-tag.is-unfulfilled, .cbm-cal-tag.type-unfulfilled {
            background: repeating-linear-gradient(45deg, #222127, #222127 4px, #6B6A75 4px, #6B6A75 8px) !important;
            color: #F5F5F7 !important;
            border: 1px solid #6B6A75 !important;
        }
        .cbm-cal-tag.is-manual {
            box-shadow: 0 0 0 2px #FFB84D !important;
        }
        .cbm-cal-day-card.is-drop-target {
            border: 2px dashed #f59e0b !important;
            background: rgba(245, 158, 11, 0.12) !important;
            transform: scale(1.02);
        }
        .cbm-btn-toggle-edit {
            background: transparent;
            border: 1px solid var(--cbm-border);
            color: var(--cbm-text);
            transition: all 0.2s ease;
        }
        .cbm-btn-toggle-edit:hover {
            border-color: #f59e0b;
            color: #f59e0b;
        }
        .cbm-btn-toggle-edit.is-active {
            background: #5B7FFF !important;
            border-color: #d97706 !important;
            color: #ffffff !important;
            box-shadow: 0 0 10px rgba(245, 158, 11, 0.45);
        }
        .cbm-aoc-ac-badge {
            display: block;
            width: 100%;
            font-size: 0.65rem;
            font-weight: 800;
            padding: 0.22rem 0.25rem;
            border-radius: 4px;
            letter-spacing: 0.02em;
            text-align: center;
            border: none;
            cursor: pointer;
            color: #ffffff;
            transition: transform 0.1s ease, filter 0.15s ease;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .cbm-aoc-ac-badge.is-done {
            background: #15803d;
        }
        .cbm-aoc-ac-badge.is-pending {
            background: #b91c1c;
        }
        .cbm-aoc-ac-badge.is-aog {
            background: var(--cbm-card-bg-elevated, #2C2B33);
            color: var(--cbm-text-muted, #A09FAB);
            border: 1px solid var(--cbm-border, #34333C);
        }
        .cbm-aoc-ac-badge.is-aogdone {
            background: #7c3aed !important;
            color: #ffffff !important;
            border: 1px solid #6d28d9 !important;
        }
        .cbm-aoc-ac-badge:hover {
            transform: scale(1.06);
            filter: brightness(1.2);
            z-index: 2;
        }
        .cbm-aoc-ac-sub {
            display: block;
            font-size: 0.5rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            opacity: 0.88;
            line-height: 1.05;
            margin-top: 1px;
        }
        .cbm-op-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.58rem;
            font-weight: 800;
            line-height: 1.1;
            padding: 0.1rem 0.34rem;
            border-radius: 4px;
            letter-spacing: 0.03em;
            white-space: nowrap;
            vertical-align: middle;
        }
        .cbm-op-filter-btn {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.24rem 0.62rem;
            border-radius: 9999px;
            border: 1px solid var(--cbm-border, rgba(148,163,200,0.22));
            background: transparent;
            color: var(--cbm-text-muted);
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .cbm-op-filter-btn:hover {
            border-color: var(--cbm-blue, #38bdf8);
            color: var(--cbm-text);
        }
        .cbm-op-filter-btn.is-active {
            background: rgba(56,189,248,0.16);
            border-color: rgba(56,189,248,0.55);
            color: #38bdf8;
        }
        .cbm-light .cbm-aoc-ac-badge.is-done {
            background: #16a34a;
            color: #ffffff;
        }
        .cbm-light .cbm-aoc-ac-badge.is-pending {
            background: #dc2626;
            color: #ffffff;
        }
        .cbm-light .cbm-aoc-ac-badge.is-aog {
            background: #334155;
            color: #e2e8f0;
            border: 1px solid rgba(0, 0, 0, 0.15);
        }

        /* ── Input Form Accordion Header & Rating Buttons in Light Mode ── */
        .cbm-accordion-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.85rem 1.15rem;
            background: #17161B;
            cursor: pointer;
            user-select: none;
            transition: background 0.15s ease;
        }
        .cbm-light .cbm-accordion-header {
            background: #f1f5f9 !important;
        }
        .cbm-rating-btn {
            width: 24px;
            height: 24px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 700;
            border: 1px solid var(--cbm-card-border);
            cursor: pointer;
            outline: none !important;
            transition: all 0.15s ease;
        }
        .cbm-rating-btn-off {
            background: rgba(255, 255, 255, 0.04);
            color: var(--cbm-text-muted);
        }
        .cbm-light .cbm-rating-btn-off {
            background: #ffffff !important;
            color: #475569 !important;
            border-color: #cbd5e1 !important;
        }

        /* ── Defect Findings Sticky Bar & Accessible Add Buttons ── */
        .cbm-defect-sticky-bar {
            position: sticky;
            top: 4rem;
            z-index: 30;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            margin: -1.25rem -1.25rem 0.75rem -1.25rem;
            padding: 0.85rem 1.25rem;
            background: var(--cbm-card-bg, #222127);
            border-bottom: 1px solid var(--cbm-divider, rgba(99, 130, 180, 0.16));
            border-radius: 0.875rem 0.875rem 0 0;
        }
        @media (max-width: 639px) {
            .cbm-defect-sticky-bar {
                top: 3.5rem;
                padding: 0.7rem 1rem;
            }
        }
        .cbm-light .cbm-defect-sticky-bar {
            background: #ffffff !important;
            border-bottom-color: #e2e8f0 !important;
        }
        .cbm-add-defect-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            background: rgba(56, 189, 248, 0.12);
            border: 1px solid #38bdf8;
            color: #38bdf8;
            padding: 0.4rem 0.85rem;
            border-radius: 0.45rem;
            font-size: 0.76rem;
            font-weight: 700;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .cbm-add-defect-btn:hover {
            background: rgba(56, 189, 248, 0.22);
        }
        .cbm-add-defect-btn:disabled {
            opacity: 0.6;
            cursor: wait;
        }
        .cbm-light .cbm-add-defect-btn {
            background: rgba(2, 132, 199, 0.08);
            border-color: #0284c7;
            color: #0284c7;
        }
        .cbm-light .cbm-add-defect-btn:hover {
            background: rgba(2, 132, 199, 0.16);
        }
        .cbm-add-defect-bottom-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            width: 100%;
            margin-top: 0.85rem;
            padding: 0.7rem 1rem;
            min-height: 2.75rem;
            border-radius: 0.625rem;
            border: 1.5px dashed rgba(56, 189, 248, 0.55);
            background: rgba(56, 189, 248, 0.07);
            color: #38bdf8;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .cbm-add-defect-bottom-btn:hover {
            background: rgba(56, 189, 248, 0.16);
            border-color: #38bdf8;
        }
        .cbm-add-defect-bottom-btn:disabled {
            opacity: 0.6;
            cursor: wait;
        }
        .cbm-light .cbm-add-defect-bottom-btn {
            background: rgba(2, 132, 199, 0.05);
            border-color: rgba(2, 132, 199, 0.45);
            color: #0284c7;
        }
        .cbm-light .cbm-add-defect-bottom-btn:hover {
            background: rgba(2, 132, 199, 0.12);
            border-color: #0284c7;
        }
        .cbm-defect-item-card {
            scroll-margin-top: 8.5rem;
            scroll-margin-bottom: 1.5rem;
        }
        .cbm-defect-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.55rem;
            padding-bottom: 0.4rem;
            border-bottom: 1px solid var(--cbm-divider, rgba(99, 130, 180, 0.12));
        }
        .cbm-light .cbm-defect-item-header {
            border-bottom-color: #e2e8f0;
        }

        @keyframes cbmTabContentFadeSlide {
            0% {
                opacity: 0;
                transform: translateY(8px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .cbm-tab-pane-animated {
            animation: cbmTabContentFadeSlide 0.24s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .cbm-grade-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.68rem;
            padding: 0.12rem 0.42rem;
            border-radius: 4px;
            border: 1px solid transparent;
            line-height: 1.2;
        }
        .cbm-grade-A { background: rgba(16, 185, 129, 0.16); color: #34d399; border-color: rgba(16, 185, 129, 0.38); }
        .cbm-grade-B { background: rgba(56, 189, 248, 0.16); color: #38bdf8; border-color: rgba(56, 189, 248, 0.38); }
        .cbm-grade-C { background: rgba(245, 158, 11, 0.16); color: #fbbf24; border-color: rgba(245, 158, 11, 0.38); }
        .cbm-grade-D { background: rgba(239, 68, 68, 0.16); color: #f87171; border-color: rgba(239, 68, 68, 0.38); }
        .cbm-light .cbm-grade-A { color: #047857; }
        .cbm-light .cbm-grade-B { color: #0369a1; }
        .cbm-light .cbm-grade-C { color: #b45309; }
        .cbm-light .cbm-grade-D { color: #b91c1c; }
    </style>

    <x-flow-guide
        id="ac_surveillance"
        title="Alur Surveillance"
        :steps="['Pilih Pesawat dari Rotasi Aktif', 'Catat Temuan dan Foto', 'Pantau Penutupan CML atau WO']"
    />

    {{-- Header & Actions --}}
    <div class="mod-header" style="margin-bottom: 1.25rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-blue">
                Inspection &bull; Quality &amp; Aircraft Surveillance
            </span>
            <h1 class="mod-title" style="margin-top: 0.25rem;">AC Surveillance</h1>
        </div>
        <div class="mod-actions" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <a href="{{ route('modules.inspection.aircraft-condition') }}" wire:navigate class="mod-btn-outline" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                AC Condition
            </a>
            <button type="button" wire:click="exportExcel" wire:loading.attr="disabled" wire:target="exportExcel" class="mod-btn-outline" style="display: inline-flex; align-items: center; gap: 0.35rem; color: #10b981; border-color: rgba(16, 185, 129, 0.45);">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                <span wire:loading wire:target="exportExcel">Exporting...</span>
            </button>
            <button type="button" wire:click="openNewInspection" class="mod-btn-primary" style="background: #0284c7; border-color: #0369a1; display: inline-flex; align-items: center; gap: 0.4rem;">
                + New Inspection
            </button>
        </div>
    </div>

    {{-- Fluid Sub Nav Tabs (Instant Feedback, Zero Invisible Text) --}}
    <div x-data="{
        tab: '{{ $activeTab }}',
        setTab(t) {
            this.tab = t;
            $wire.set('activeTab', t);
        }
    }"
    x-init="$watch('$wire.activeTab', val => { tab = val; })"
    class="cbm-fluid-tabs-container">

        <button type="button" 
                @click="setTab('ringkasan')"
                :class="{ 'is-active': tab === 'ringkasan' || tab === 'overview' }"
                class="cbm-fluid-tab-btn {{ ($activeTab === 'ringkasan' || $activeTab === 'overview') ? 'is-active-init' : '' }}">
            <svg class="cbm-tab-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>
            </svg>
            <span>Overview</span>
        </button>

        @if($activeTab === 'input')
        <button type="button" 
                @click="setTab('input')"
                :class="{ 'is-active': tab === 'input' }"
                class="cbm-fluid-tab-btn is-active-init">
            <svg class="cbm-tab-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
            </svg>
            <span>Input Inspection</span>
        </button>
        @endif

        <button type="button" 
                @click="setTab('riwayat')"
                :class="{ 'is-active': tab === 'riwayat' }"
                class="cbm-fluid-tab-btn {{ $activeTab === 'riwayat' ? 'is-active-init' : '' }}">
            <svg class="cbm-tab-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
            </svg>
            <span>History</span>
            <span class="cbm-tab-count-badge">{{ $inspectionsList->total() }}</span>
        </button>

        <button type="button" 
                @click="setTab('calendar')"
                :class="{ 'is-active': tab === 'calendar' }"
                class="cbm-fluid-tab-btn {{ $activeTab === 'calendar' ? 'is-active-init' : '' }}">
            <svg class="cbm-tab-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
            </svg>
            <span>Calendar</span>
        </button>

        <button type="button" 
                @click="setTab('findings')"
                :class="{ 'is-active': tab === 'findings' }"
                class="cbm-fluid-tab-btn {{ $activeTab === 'findings' ? 'is-active-init' : '' }}">
            <svg class="cbm-tab-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
            <span>Findings</span>
            <span class="cbm-tab-count-badge">{{ $findingTotalCount }}</span>
        </button>

        <button type="button" 
                @click="setTab('ict')"
                :class="{ 'is-active': tab === 'ict' }"
                class="cbm-fluid-tab-btn {{ $activeTab === 'ict' ? 'is-active-init' : '' }}">
            <svg class="cbm-tab-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
            </svg>
            <span>ICT Findings</span>
        </button>

        <button type="button" 
                @click="setTab('kpi')"
                :class="{ 'is-active': tab === 'kpi' }"
                class="cbm-fluid-tab-btn {{ $activeTab === 'kpi' ? 'is-active-init' : '' }}">
            <svg class="cbm-tab-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>
            </svg>
            <span>KPI Personel</span>
        </button>

        <button type="button"
                @click="setTab('non_rotation')"
                :class="{ 'is-active': tab === 'non_rotation' }"
                class="cbm-fluid-tab-btn {{ $activeTab === 'non_rotation' ? 'is-active-init' : '' }}">
            <svg class="cbm-tab-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
            <span>Non-Rotasi</span>
            @if(($nonRotationCount ?? 0) > 0)
                <span class="cbm-tab-count-badge" style="background:rgba(245,158,11,.18);color:#d97706;">{{ $nonRotationCount }}</span>
            @endif
        </button>
    </div>

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- TAB 1: OVERVIEW (DASHBOARD 4 AOC + LEADERBOARD + ACHIEVEMENT)            --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'ringkasan' || $activeTab === 'overview')
    <div class="cbm-tab-pane-animated">
        {{-- Filter Bar --}}
        <div class="cbm-panel-card" style="padding: 0.85rem 1.25rem; margin-bottom: 1.25rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
                <div style="display:flex; align-items:center; gap:1.25rem; flex-wrap:wrap;">
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <span style="font-size:0.75rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em;">Year</span>
                        <select wire:model.live="year" class="cbm-select-control">
                            @for($y = now()->year - 2; $y <= now()->year + 2; $y++)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <span style="font-size:0.75rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em;">Quarter</span>
                        <select wire:model.live="quarter" class="cbm-select-control">
                            <option value="">All Time — Latest</option>
                            <option value="1">Q1 — Jan - Mar</option>
                            <option value="2">Q2 — Apr - Jun</option>
                            <option value="3">Q3 — Jul - Sep</option>
                            <option value="4">Q4 — Oct - Dec</option>
                        </select>
                    </div>
                </div>
                <div style="background:var(--cbm-input-bg, #1e2a40); border:1px solid var(--cbm-input-border, rgba(99,130,180,.25)); padding:0.35rem 0.85rem; border-radius:9999px; font-size:0.75rem; font-weight:600; color:var(--cbm-text-muted);">
                    ACSC Cabin Surveillance &bull; <strong style="color:var(--cbm-text);">{{ $inspectionsList->total() }}</strong> total inspections
                    @if($lastDataUpdate)
                        &bull; Last Update: <strong style="color:#10b981;">{{ $lastDataUpdate }}</strong>
                    @endif
                </div>
            </div>
        </div>

        {{-- Aircraft Score Grade Scale Legend --}}
        <div class="cbm-panel-card" style="padding: 0.9rem 1.15rem; margin-bottom: 1.25rem;">
            <div style="font-size:0.72rem; font-weight:800; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.65rem;">
                Aircraft Score Grade Scale 0 - 100
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:0.75rem;">
                <div class="cbm-sub-card" style="padding:0.65rem 0.8rem; display:flex; align-items:center; gap:0.75rem;">
                    <span style="width:34px; height:34px; border-radius:8px; background:#10b981; color:#fff; font-weight:800; font-size:1.05rem; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;">A</span>
                    <div style="min-width:0;">
                        <div style="font-size:0.78rem; font-weight:800; color:var(--cbm-text);">Excellent <span style="font-weight:600; color:var(--cbm-text-muted); font-size:0.7rem;"> — 90-100</span></div>
                        <div style="font-size:0.68rem; color:var(--cbm-text-muted); line-height:1.3;">The Best Ones, all Flights</div>
                    </div>
                </div>
                <div class="cbm-sub-card" style="padding:0.65rem 0.8rem; display:flex; align-items:center; gap:0.75rem;">
                    <span style="width:34px; height:34px; border-radius:8px; background:#d97706; color:#fff; font-weight:800; font-size:1.05rem; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;">B</span>
                    <div style="min-width:0;">
                        <div style="font-size:0.78rem; font-weight:800; color:var(--cbm-text);">Good <span style="font-weight:600; color:var(--cbm-text-muted); font-size:0.7rem;"> — 80-90</span></div>
                        <div style="font-size:0.68rem; color:var(--cbm-text-muted); line-height:1.3;">CIP, VVIP, VIP &amp; International</div>
                    </div>
                </div>
                <div class="cbm-sub-card" style="padding:0.65rem 0.8rem; display:flex; align-items:center; gap:0.75rem;">
                    <span style="width:34px; height:34px; border-radius:8px; background:#ef4444; color:#fff; font-weight:800; font-size:1.05rem; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;">C</span>
                    <div style="min-width:0;">
                        <div style="font-size:0.78rem; font-weight:800; color:var(--cbm-text);">Medium <span style="font-weight:600; color:var(--cbm-text-muted); font-size:0.7rem;"> — 60-80</span></div>
                        <div style="font-size:0.68rem; color:var(--cbm-text-muted); line-height:1.3;">Acceptable, Regulatory &amp; Intl.</div>
                    </div>
                </div>
                <div class="cbm-sub-card" style="padding:0.65rem 0.8rem; display:flex; align-items:center; gap:0.75rem;">
                    <span style="width:34px; height:34px; border-radius:8px; background:#991b1b; color:#fff; font-weight:800; font-size:1.05rem; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;">D</span>
                    <div style="min-width:0;">
                        <div style="font-size:0.78rem; font-weight:800; color:var(--cbm-text);">Poor <span style="font-weight:600; color:var(--cbm-text-muted); font-size:0.7rem;"> — &lt; 60</span></div>
                        <div style="font-size:0.68rem; color:var(--cbm-text-muted); line-height:1.3;">Domestic Only &amp; No VIP Flights</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4 KPI Summary Cards --}}
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:1rem; margin-bottom:1.25rem;">
            {{-- Card 1: Total Completed Inspections --}}
            <div class="cbm-panel-card" style="padding:1rem 1.15rem;">
                <div style="font-size:0.7rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.35rem;">
                    TOTAL INSPECTIONS COMPLETED
                </div>
                <div style="font-size:1.65rem; font-weight:800; color:var(--cbm-blue); display:flex; align-items:baseline; gap:0.4rem;">
                    {{ $inspectionsList->total() }} <span style="font-size:0.8rem; font-weight:600; color:var(--cbm-text-muted);">A/C</span>
                </div>
                <div style="font-size:0.72rem; color:var(--cbm-text-muted); margin-top:0.25rem;">
                    Period {{ $year }} {{ $quarter ? 'Q'.$quarter : 'All Quarters' }}
                </div>
            </div>

            {{-- Card 2: Total Defect Findings --}}
            <div class="cbm-panel-card" style="padding:1rem 1.15rem;">
                <div style="font-size:0.7rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.35rem;">
                    TOTAL DEFECT FINDINGS
                </div>
                <div style="font-size:1.65rem; font-weight:800; color:#f59e0b; display:flex; align-items:baseline; gap:0.4rem;">
                    {{ $insights['total_defects'] }} <span style="font-size:0.8rem; font-weight:600; color:var(--cbm-text-muted);">items</span>
                </div>
                <div style="font-size:0.72rem; color:var(--cbm-text-muted); margin-top:0.25rem;">
                    {{ $insights['nsrdi_defects_count'] }} NSRDI &bull; {{ max(0, $insights['total_defects'] - $insights['nsrdi_defects_count']) }} CML / Add.
                </div>
            </div>

            {{-- Card 3: CBM Document Integration --}}
            <div class="cbm-panel-card" style="padding:1rem 1.15rem;">
                <div style="font-size:0.7rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.35rem;">
                    CBM SYSTEM INTEGRATION
                </div>
                <div style="font-size:1.65rem; font-weight:800; color:#10b981; display:flex; align-items:baseline; gap:0.4rem;">
                    {{ $insights['cbm_matched_nsrdi'] }} <span style="font-size:0.8rem; font-weight:600; color:var(--cbm-text-muted);">match</span>
                </div>
                <div style="font-size:0.72rem; margin-top:0.25rem;">
                    <span style="color:#10b981; font-weight:700;">{{ $insights['cbm_closed_nsrdi'] }} CLOSED</span>
                    <span style="color:var(--cbm-text-muted); margin:0 0.25rem;">&bull;</span>
                    <span style="color:var(--cbm-text); font-weight:700;">{{ $insights['cbm_open_nsrdi'] }} OPEN</span>
                </div>
            </div>

            {{-- Card 4: Most Active Surveyor --}}
            @php $topSurv = $insights['surveyor_stats']->first(); @endphp
            <div class="cbm-panel-card" style="padding:1rem 1.15rem;">
                <div style="font-size:0.7rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.35rem;">
                    MOST ACTIVE SURVEYOR
                </div>
                <div style="font-size:1.45rem; font-weight:800; color:var(--cbm-text); text-overflow:ellipsis; overflow:hidden; white-space:nowrap;">
                    {{ $topSurv?->surveyor ?? '-' }}
                </div>
                <div style="font-size:0.72rem; color:var(--cbm-text-muted); margin-top:0.25rem;">
                    {{ $topSurv ? $topSurv->count . ' inspections · Avg ' . $topSurv->avg_score : 'No records' }}
                </div>
            </div>
        </div>

        {{-- CBM Follow-Up Action Alert Banner --}}
        @if($insights['cbm_open_nsrdi'] > 0)
        <div style="background:rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.35); border-left:4px solid #ef4444; border-radius:0.625rem; padding:0.85rem 1.15rem; margin-bottom:1.25rem; display:flex; gap:0.75rem; align-items:flex-start;">
            <div style="flex:1;">
                <div style="font-size:0.82rem; font-weight:800; color:#f87171; margin-bottom:0.2rem;">
                    CBM Follow-up Notice: {{ $insights['cbm_open_nsrdi'] }} surveillance defect findings with NSRDI numbers remain OPEN in CBM production system!
                </div>
                <div style="font-size:0.75rem; color:var(--cbm-text-muted); line-height:1.4;">
                    Top cabin areas with defect findings:
                    @foreach(array_slice($insights['defects_by_area'], 0, 3, true) as $aArea => $aCnt)
                    <span style="font-weight:700; color:var(--cbm-text);">{{ $aArea }} ({{ $aCnt }} items)</span>@if(!$loop->last) &bull; @endif
                    @endforeach
                    &mdash; Ensure scheduled cabin on-duty maintenance prioritizes these components.
                </div>
            </div>
        </div>
        @endif

        {{-- Fleet Dashboard per 4 AOC --}}
        <div class="cbm-panel-card" style="margin-bottom: 1.25rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.85rem;">
                <div style="font-size:0.92rem; font-weight:800; color:var(--cbm-text); display:flex; align-items:center; gap:0.4rem;">
                    <span style="display:inline-block; width:0.45rem; height:0.45rem; border-radius:9999px; background:var(--cbm-blue);"></span>
                    Fleet Surveillance Status (4 AOC)
                </div>
                @if(!empty($rotationSnapshot['has_rotation']))
                    @php
                        $rotTitles = collect($rotationSnapshot['rotations'] ?? [])->pluck('title')->implode(' + ');
                        $rotDateLabel = !empty($rotationSnapshot['latest_date'])
                            ? \Carbon\Carbon::parse($rotationSnapshot['latest_date'])->format('d M Y')
                            : '-';
                    @endphp
                    <span class="cbm-op-pill"
                          style="font-size:0.68rem; padding:0.2rem 0.55rem; background:rgba(16,185,129,0.14); color:#10b981; border:1px solid rgba(16,185,129,0.35);"
                          title="Sumber: {{ $rotTitles }} ({{ $rotationSnapshot['tracked_count'] ?? 0 }} pesawat terlacak)">
                        <span style="width:6px; height:6px; border-radius:9999px; background:#10b981; display:inline-block;"></span>
                        <span>Sync AC Rotation: {{ $rotDateLabel }}</span>
                    </span>
                @else
                    <span class="cbm-op-pill"
                          style="font-size:0.68rem; padding:0.2rem 0.55rem; background:var(--cbm-bg-subtle); color:var(--cbm-text-muted); border:1px solid var(--cbm-card-border);"
                          title="Belum ada file Excel AC Rotation aktif">
                        <span style="width:6px; height:6px; border-radius:9999px; background:var(--cbm-text-muted); display:inline-block;"></span>
                        <span>Status: Master Fleet</span>
                    </span>
                @endif
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap:1rem;">
                @foreach($dashboardData as $aocName => $d)
                @php
                    $aocColor = match($aocName) {
                        'LION AIR' => 'var(--cbm-status-danger)',
                        'BATIK AIR' => 'var(--cbm-lavender-text)',
                        'SUPER AIR JET' => 'var(--cbm-status-warning)',
                        'WINGS AIR' => 'var(--cbm-blue)',
                        default => 'var(--cbm-blue)'
                    };
                    $maxG = max(1, max(array_values($d['gradeCounts'])));
                @endphp
                <div class="cbm-sub-card" style="padding:1rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.75rem;">
                        <span style="font-weight:800; font-size:0.95rem; color:var(--cbm-text);">{{ $aocName }}</span>
                        <span style="font-size:0.75rem; font-weight:700; color:{{ $aocColor }}; background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border); padding:0.15rem 0.5rem; border-radius:4px;">
                            Avg Score: {{ $d['avgScore'] }}
                        </span>
                    </div>

                    {{-- 5 mini stats: TARGET, AOG, CLOSED, OPEN, DEFECT --}}
                    <div class="cbm-stat-strip">
                        <div>
                            <div style="font-size:0.95rem; font-weight:800; color:var(--cbm-text);">{{ $d['total'] }}</div>
                            <div style="font-size:0.6rem; color:var(--cbm-text-muted); text-transform:uppercase; font-weight:700;">Target</div>
                        </div>
                        <div>
                            <div style="font-size:0.95rem; font-weight:800; color:var(--cbm-text-muted);">{{ $d['aog'] }}</div>
                            <div style="font-size:0.6rem; color:var(--cbm-text-muted); text-transform:uppercase; font-weight:700;">AOG</div>
                        </div>
                        <div>
                            <div style="font-size:0.95rem; font-weight:800; color:#10b981;">{{ $d['sudah'] }}</div>
                            <div style="font-size:0.6rem; color:#10b981; font-weight:800; text-transform:uppercase;">CLOSED</div>
                        </div>
                        <div>
                            <div style="font-size:0.95rem; font-weight:800; color:{{ $d['belum'] > 0 ? '#ef4444' : 'var(--cbm-text-muted)' }};">{{ $d['belum'] }}</div>
                            <div style="font-size:0.6rem; color:{{ $d['belum'] > 0 ? '#ef4444' : 'var(--cbm-text-muted)' }}; font-weight:800; text-transform:uppercase;">OPEN</div>
                        </div>
                        <div>
                            <div style="font-size:0.95rem; font-weight:800; color:#f59e0b;">{{ $d['totalOpenDefects'] }}</div>
                            <div style="font-size:0.6rem; color:var(--cbm-text-muted); text-transform:uppercase; font-weight:700;">Defect Open</div>
                        </div>
                    </div>

                    {{-- Live operational status breakdown from AC Rotation --}}
                    @if(!empty($rotationSnapshot['has_rotation']) && !empty($d['statusBreakdown']))
                    @php $sb = $d['statusBreakdown']; @endphp
                    <div style="display:flex; flex-wrap:wrap; gap:0.3rem; margin-bottom:0.7rem;">
                        @if(($sb['operate'] ?? 0) > 0)
                        <span class="cbm-op-pill" style="background:rgba(16,185,129,0.14); color:#10b981; border:1px solid rgba(16,185,129,0.32);">OPR {{ $sb['operate'] }}</span>
                        @endif
                        @if(($sb['standby'] ?? 0) > 0)
                        <span class="cbm-op-pill" style="background:rgba(14,165,233,0.14); color:#0ea5e9; border:1px solid rgba(14,165,233,0.32);">STBY {{ $sb['standby'] }}</span>
                        @endif
                        @if(($sb['aog'] ?? 0) > 0)
                        <span class="cbm-op-pill" style="background:rgba(239,68,68,0.16); color:#ef4444; border:1px solid rgba(239,68,68,0.35);">AOG {{ $sb['aog'] }}</span>
                        @endif
                        @if(($sb['maintenance'] ?? 0) > 0)
                        <span class="cbm-op-pill" style="background:rgba(245,158,11,0.16); color:#f59e0b; border:1px solid rgba(245,158,11,0.35);">MNT {{ $sb['maintenance'] }}</span>
                        @endif
                        @if(($sb['otherGrounded'] ?? 0) > 0)
                        <span class="cbm-op-pill" style="background:rgba(100,116,139,0.2); color:#94a3b8; border:1px solid rgba(100,116,139,0.35);">GRD/DRG {{ $sb['otherGrounded'] }}</span>
                        @endif
                    </div>
                    @endif

                    {{-- Grade bars --}}
                    <div>
                        @foreach(['A' => '#10b981', 'B' => '#f59e0b', 'C' => '#ef4444', 'D' => '#991b1b'] as $g => $color)
                        @php $cnt = $d['gradeCounts'][$g] ?? 0; $pct = round(($cnt / $maxG) * 100); @endphp
                        <div style="display:flex; align-items:center; gap:0.5rem; font-size:0.72rem; margin-bottom:0.25rem;">
                            <span style="width:3.2rem; font-weight:700; color:var(--cbm-text-muted);">Grade {{ $g }}:</span>
                            <div class="cbm-progress-track" style="flex:1;">
                                <div style="height:100%; width:{{ $pct }}%; background:{{ $color }}; border-radius:9999px;"></div>
                            </div>
                            <span style="font-weight:700; width:1.5rem; text-align:right; color:var(--cbm-text);">{{ $cnt }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Leaderboard & Surveillance Achievement Grid (2 Columns) --}}
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 360px), 1fr)); gap:1.25rem;">
            {{-- Column 1: CABIN CLEANLINESS LEADERBOARD --}}
            <div class="cbm-panel-card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.75rem;">
                    <div style="font-size:0.92rem; font-weight:800; color:var(--cbm-text); display:flex; align-items:center; gap:0.4rem;">
                        <span style="display:inline-block; width:0.45rem; height:0.45rem; border-radius:9999px; background:#f59e0b;"></span>
                        Cabin Cleanliness Leaderboard
                    </div>
                    <div style="font-size:0.72rem; color:var(--cbm-text-muted); font-weight:600;">
                        Click aircraft to view detail
                    </div>
                </div>

                {{-- AOC Segmented Tabs Switcher --}}
                <div class="cbm-aoc-switcher">
                    @foreach(['BATIK AIR', 'SUPER AIR JET', 'LION AIR', 'WINGS AIR'] as $aocTab)
                    @php
                        $isActive = ($leaderboardAoc === $aocTab);
                        $aocAccent = match($aocTab) {
                            'LION AIR' => '#ef4444',
                            'BATIK AIR' => '#8b5cf6',
                            'SUPER AIR JET' => '#f59e0b',
                            'WINGS AIR' => '#5B7FFF',
                            default => '#0284c7'
                        };
                    @endphp
                    <button type="button" 
                            wire:click="$set('leaderboardAoc', '{{ $aocTab }}')" 
                            class="cbm-aoc-btn {{ $isActive ? 'is-active' : '' }}"
                            style="
                                --aoc-accent: {{ $aocAccent }};
                                {{ $isActive ? 'border-color: ' . $aocAccent . '; background: ' . $aocAccent . '25; box-shadow: 0 2px 8px ' . $aocAccent . '35;' : '' }}
                            ">
                        <span style="display:inline-block; width:7px; height:7px; border-radius:9999px; background:{{ $aocAccent }}; {{ $isActive ? 'box-shadow: 0 0 6px ' . $aocAccent : 'opacity: 0.5' }};"></span>
                        <span>{{ $aocTab }}</span>
                    </button>
                    @endforeach
                </div>

                <div style="font-size:0.75rem; font-weight:700; color:#10b981; margin-bottom:0.35rem; display:flex; align-items:center; gap:0.35rem;">
                    <span style="width:6px; height:6px; border-radius:9999px; background:#10b981;"></span>
                    Top 10 Best Cabin Aircraft:
                </div>
                <div style="overflow-x:auto; margin-bottom:1rem;">
                    <table style="width:100%; border-collapse:collapse; font-size:0.75rem;">
                        <thead>
                            <tr style="border-bottom:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); text-align:left;">
                                <th style="padding:0.4rem;">#</th>
                                <th style="padding:0.4rem;">Regn</th>
                                <th style="padding:0.4rem;">Last Surv.</th>
                                <th style="padding:0.4rem; text-align:center;">Score</th>
                                <th style="padding:0.4rem; text-align:center;">Grade</th>
                                <th style="padding:0.4rem; text-align:center;">Defect</th>
                                <th style="padding:0.4rem;">Last Insp.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($leaderboardData['top'] as $idx => $r)
                            @php
                                $opMeta = \App\Services\Acsc\AcscRotationStatusService::badgeMeta($r['opStatus'] ?? 'Aktif');
                                $opTip = ($r['opStatus'] ?? 'Aktif')
                                    . (!empty($r['opStation']) ? ' @ '.$r['opStation'] : '')
                                    . (!empty($r['opRoute']) ? ' | '.$r['opRoute'] : '')
                                    . (!empty($r['opRemarks']) ? ' | '.$r['opRemarks'] : '')
                                    . (($r['opSource'] ?? 'master') === 'rotation' ? ' (AC Rotation'.(!empty($r['opRotationDate']) ? ' '.$r['opRotationDate'] : '').')' : ' (Master Fleet)');
                            @endphp
                            <tr class="cbm-table-row cbm-clickable-row" wire:click="openDetailByReg('{{ $r['reg'] }}')" title="Click to view detail for {{ $r['reg'] }}">
                                <td style="padding:0.45rem 0.4rem; font-weight:700; color:var(--cbm-text-muted);">{{ $idx + 1 }}</td>
                                <td style="padding:0.45rem 0.4rem; font-weight:800; white-space:nowrap;">
                                    <span class="cbm-regn-link">{{ $r['reg'] }}</span>
                                    @if(!empty($rotationSnapshot['has_rotation']) || ($r['opStatusCode'] ?? 'AKTIF') !== 'AKTIF')
                                    <span class="cbm-op-pill" title="{{ $opTip }}" style="margin-left:0.25rem; background:{{ $opMeta['bg'] }}; color:{{ $opMeta['color'] }}; border:1px solid {{ $opMeta['border'] }};">{{ $opMeta['short'] }}</span>
                                    @endif
                                </td>
                                <td style="padding:0.45rem 0.4rem; color:var(--cbm-text-muted); white-space:nowrap;">{{ $r['lastDate'] ? \Carbon\Carbon::parse($r['lastDate'])->format('d-M-y') : '-' }}</td>
                                <td style="padding:0.45rem 0.4rem; text-align:center; font-weight:800; color:#10b981;">{{ $r['score'] }}</td>
                                <td style="padding:0.45rem 0.4rem; text-align:center;">
                                    <span class="cbm-grade-pill cbm-grade-{{ strtoupper($r['grade'] ?? 'D') }}">{{ $r['grade'] }}</span>
                                </td>
                                <td style="padding:0.45rem 0.4rem; text-align:center; color:var(--cbm-text-muted);">{{ $r['defectCount'] }}</td>
                                <td style="padding:0.45rem 0.4rem; color:var(--cbm-text-muted); white-space:nowrap;">{{ !empty($r['lastInspectionDate']) ? \Carbon\Carbon::parse($r['lastInspectionDate'])->format('d-M-y') : '-' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="7" style="padding:1rem; text-align:center; color:var(--cbm-text-muted);">No inspection data for this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div style="font-size:0.75rem; font-weight:700; color:#ef4444; margin-bottom:0.35rem; display:flex; align-items:center; gap:0.35rem;">
                    <span style="width:6px; height:6px; border-radius:9999px; background:#ef4444;"></span>
                    10 Aircraft Attention Required (Lowest Score):
                </div>
                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse; font-size:0.75rem;">
                        <thead>
                            <tr style="border-bottom:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); text-align:left;">
                                <th style="padding:0.4rem;">Regn</th>
                                <th style="padding:0.4rem;">Last Surv.</th>
                                <th style="padding:0.4rem; text-align:center;">Score</th>
                                <th style="padding:0.4rem; text-align:center;">Grade</th>
                                <th style="padding:0.4rem; text-align:center;">Defect</th>
                                <th style="padding:0.4rem;">Last Insp.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($leaderboardData['bottom'] as $r)
                            @php
                                $opMeta = \App\Services\Acsc\AcscRotationStatusService::badgeMeta($r['opStatus'] ?? 'Aktif');
                                $opTip = ($r['opStatus'] ?? 'Aktif')
                                    . (!empty($r['opStation']) ? ' @ '.$r['opStation'] : '')
                                    . (!empty($r['opRoute']) ? ' | '.$r['opRoute'] : '')
                                    . (!empty($r['opRemarks']) ? ' | '.$r['opRemarks'] : '')
                                    . (($r['opSource'] ?? 'master') === 'rotation' ? ' (AC Rotation'.(!empty($r['opRotationDate']) ? ' '.$r['opRotationDate'] : '').')' : ' (Master Fleet)');
                            @endphp
                            <tr class="cbm-table-row cbm-clickable-row" wire:click="openDetailByReg('{{ $r['reg'] }}')" title="Click to view detail for {{ $r['reg'] }}">
                                <td style="padding:0.45rem 0.4rem; font-weight:800; white-space:nowrap;">
                                    <span class="cbm-regn-link">{{ $r['reg'] }}</span>
                                    @if(!empty($rotationSnapshot['has_rotation']) || ($r['opStatusCode'] ?? 'AKTIF') !== 'AKTIF')
                                    <span class="cbm-op-pill" title="{{ $opTip }}" style="margin-left:0.25rem; background:{{ $opMeta['bg'] }}; color:{{ $opMeta['color'] }}; border:1px solid {{ $opMeta['border'] }};">{{ $opMeta['short'] }}</span>
                                    @endif
                                </td>
                                <td style="padding:0.45rem 0.4rem; color:var(--cbm-text-muted); white-space:nowrap;">{{ $r['lastDate'] ? \Carbon\Carbon::parse($r['lastDate'])->format('d-M-y') : '-' }}</td>
                                <td style="padding:0.45rem 0.4rem; text-align:center; font-weight:800; color:#ef4444;">{{ $r['score'] }}</td>
                                <td style="padding:0.45rem 0.4rem; text-align:center;">
                                    <span class="cbm-grade-pill cbm-grade-{{ strtoupper($r['grade'] ?? 'D') }}">{{ $r['grade'] }}</span>
                                </td>
                                <td style="padding:0.45rem 0.4rem; text-align:center; font-weight:700; color:#f59e0b;">{{ $r['defectCount'] }}</td>
                                <td style="padding:0.45rem 0.4rem; color:var(--cbm-text-muted); white-space:nowrap;">{{ !empty($r['lastInspectionDate']) ? \Carbon\Carbon::parse($r['lastInspectionDate'])->format('d-M-y') : '-' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="6" style="padding:1rem; text-align:center; color:var(--cbm-text-muted);">-</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Column 2: SURVEILLANCE ACHIEVEMENT (QUARTERLY & MONTHLY) --}}
            <div class="cbm-panel-card" x-data="{ viewMode: 'quarter' }">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.75rem;">
                    <div style="font-size:0.92rem; font-weight:800; color:var(--cbm-text); display:flex; align-items:center; gap:0.4rem;">
                        <span style="display:inline-block; width:0.45rem; height:0.45rem; border-radius:9999px; background:var(--cbm-blue);"></span>
                        Surveillance Achievement ({{ $year }})
                    </div>
                    <div class="cbm-pill-toggle">
                        <button type="button" 
                                @click="viewMode = 'quarter'" 
                                :class="{ 'is-active': viewMode === 'quarter' }"
                                class="cbm-pill-toggle-btn">
                            Quarterly
                        </button>
                        <button type="button" 
                                @click="viewMode = 'month'" 
                                :class="{ 'is-active': viewMode === 'month' }"
                                class="cbm-pill-toggle-btn">
                            Monthly
                        </button>
                    </div>
                </div>

                {{-- Annual Progress Bar --}}
                <div class="cbm-sub-card" style="padding:0.75rem 1rem; margin-bottom:1rem;">
                    <div style="display:flex; justify-content:space-between; font-size:0.8rem; margin-bottom:0.35rem;">
                        <span style="font-weight:700; color:var(--cbm-text);">Annual Total Achievement ({{ $year }})</span>
                        <span style="font-weight:800; color:var(--cbm-blue);">{{ $yearlyOverview['yearProgress']['done'] }} / {{ $yearlyOverview['yearProgress']['target'] }} ({{ $yearlyOverview['yearProgress']['pct'] }}%)</span>
                    </div>
                    <div class="cbm-progress-track-lg">
                        <div style="height:100%; width:{{ min(100, $yearlyOverview['yearProgress']['pct']) }}%; background:#10b981; border-radius:9999px;"></div>
                    </div>
                </div>

                {{-- View 1: QUARTERLY --}}
                <div x-show="viewMode === 'quarter'" style="display:flex; flex-direction:column; gap:0.75rem;">
                    @foreach($yearlyOverview['quarters'] as $qItem)
                    @php
                        $statusBadge = match($qItem['status']) {
                            'achieved' => ['#10b981', 'ACHIEVED'],
                            'on-track' => ['#3b82f6', 'ON TRACK'],
                            'missed' => ['#ef4444', 'MISSED'],
                            default => ['#64748b', 'PENDING'],
                        };
                    @endphp
                    <div class="cbm-sub-card" style="padding:0.75rem 0.95rem; {{ $qItem['status'] === 'achieved' ? 'border-color: rgba(16,185,129,0.35);' : '' }}">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.35rem;">
                            <div style="display:flex; align-items:center; gap:0.4rem;">
                                <strong style="color:var(--cbm-text); font-size:0.85rem;">Quarter Q{{ $qItem['quarter'] }}</strong>
                                <span style="font-size:0.65rem; color:var(--cbm-text-muted);">({{ $qItem['range']['from'] }} to {{ $qItem['range']['to'] }})</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:0.5rem;">
                                <span style="font-size:0.78rem; font-weight:700; color:var(--cbm-text);">{{ $qItem['done'] }} / {{ $qItem['target'] }} ({{ $qItem['pct'] }}%)</span>
                                <span style="font-size:0.62rem; font-weight:800; padding:0.12rem 0.4rem; border-radius:3px; background:{{ $statusBadge[0] }}20; color:{{ $statusBadge[0] }};">
                                    {{ $statusBadge[1] }}
                                </span>
                            </div>
                        </div>

                        {{-- Progress bar --}}
                        <div class="cbm-progress-track" style="margin-bottom:0.45rem;">
                            <div style="height:100%; width:{{ min(100, $qItem['pct']) }}%; background:{{ $statusBadge[0] }}; border-radius:9999px;"></div>
                        </div>

                        {{-- Per-AOC Quarterly breakdown chips --}}
                        <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:0.35rem; padding-top:0.35rem; border-top:1px solid var(--cbm-divider, rgba(255,255,255,0.06));">
                            @foreach(['BATIK AIR', 'SUPER AIR JET', 'LION AIR', 'WINGS AIR'] as $aocKey)
                            @php
                                $aocQ = $qItem['byAoc'][$aocKey] ?? ['done' => 0, 'target' => 51, 'pct' => 0];
                                $aColor = match($aocKey) {
                                    'BATIK AIR' => 'var(--cbm-lavender-text)',
                                    'SUPER AIR JET' => 'var(--cbm-status-warning)',
                                    'LION AIR' => 'var(--cbm-status-danger)',
                                    'WINGS AIR' => 'var(--cbm-blue)',
                                    default => 'var(--cbm-blue)'
                                };
                                $aocShort = match($aocKey) {
                                    'BATIK AIR' => 'Batik',
                                    'SUPER AIR JET' => 'SAJ',
                                    'LION AIR' => 'Lion',
                                    'WINGS AIR' => 'Wings',
                                    default => $aocKey
                                };
                                $isQAchieved = $aocQ['done'] >= $aocQ['target'] && $aocQ['done'] > 0;
                            @endphp
                            <div class="cbm-aoc-chip {{ $isQAchieved ? 'is-achieved' : '' }}">
                                <div style="display:flex; align-items:center; justify-content:center; gap:0.25rem; font-size:0.63rem; font-weight:700; color:{{ $aColor }}; margin-bottom:0.1rem;">
                                    <span style="display:inline-block; width:5px; height:5px; border-radius:9999px; background:{{ $aColor }};"></span>
                                    <span>{{ $aocShort }}</span>
                                </div>
                                <div style="font-size:0.75rem; font-weight:800; color:{{ $isQAchieved ? '#10b981' : 'var(--cbm-text)' }}; line-height:1.1;">
                                    {{ $aocQ['done'] }}<span style="font-size:0.6rem; font-weight:600; color:var(--cbm-text-muted);">/{{ $aocQ['target'] }}</span>
                                </div>
                                <div style="font-size:0.6rem; font-weight:700; color:{{ $isQAchieved ? '#10b981' : ($aocQ['pct'] > 0 ? 'var(--cbm-blue)' : 'var(--cbm-text-muted)') }};">
                                    {{ $aocQ['pct'] }}%
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- View 2: MONTHLY --}}
                <div x-show="viewMode === 'month'" style="display:flex; flex-direction:column; gap:0.65rem; max-height:480px; overflow-y:auto; padding-right:0.25rem;">
                    @foreach($yearlyOverview['months'] as $mItem)
                    @php
                        $mBadge = match($mItem['status']) {
                            'achieved' => ['#10b981', 'ACHIEVED'],
                            'on-track' => ['#3b82f6', 'ON TRACK'],
                            'missed' => ['#ef4444', 'MISSED'],
                            default => ['#64748b', 'PENDING'],
                        };
                        $isCurrentOrOct = ($mItem['name'] === 'October');
                    @endphp
                    <div class="cbm-sub-card {{ $isCurrentOrOct ? 'cbm-card-october' : '' }}" style="padding:0.7rem 0.9rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.35rem;">
                            <div style="display:flex; align-items:center; gap:0.4rem;">
                                <strong style="color:var(--cbm-text); font-size:0.85rem;">{{ $mItem['name'] }}</strong>
                                <span style="font-size:0.65rem; color:var(--cbm-text-muted);">({{ $mItem['range']['from'] }} to {{ $mItem['range']['to'] }})</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:0.5rem;">
                                <span style="font-size:0.78rem; font-weight:700; color:var(--cbm-text);">{{ $mItem['done'] }} / {{ $mItem['target'] }} ({{ $mItem['pct'] }}%)</span>
                                <span style="font-size:0.62rem; font-weight:800; padding:0.12rem 0.4rem; border-radius:3px; background:{{ $mBadge[0] }}20; color:{{ $mBadge[0] }};">
                                    {{ $mBadge[1] }}
                                </span>
                            </div>
                        </div>

                        {{-- Progress bar --}}
                        <div class="cbm-progress-track" style="margin-bottom:0.5rem;">
                            <div style="height:100%; width:{{ min(100, $mItem['pct']) }}%; background:{{ $mBadge[0] }}; border-radius:9999px;"></div>
                        </div>

                        {{-- Per-AOC breakdown chips (Batik 17, SAJ 17, Lion 17, Wings 14) --}}
                        <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:0.35rem; padding-top:0.35rem; border-top:1px solid var(--cbm-divider, rgba(255,255,255,0.06));">
                            @foreach(['BATIK AIR', 'SUPER AIR JET', 'LION AIR', 'WINGS AIR'] as $aocKey)
                            @php
                                $aocM = $mItem['byAoc'][$aocKey] ?? ['done' => 0, 'target' => 17, 'pct' => 0, 'status' => 'pending'];
                                $aColor = match($aocKey) {
                                    'BATIK AIR' => 'var(--cbm-lavender-text)',
                                    'SUPER AIR JET' => 'var(--cbm-status-warning)',
                                    'LION AIR' => 'var(--cbm-status-danger)',
                                    'WINGS AIR' => 'var(--cbm-blue)',
                                    default => 'var(--cbm-blue)'
                                };
                                $aocShort = match($aocKey) {
                                    'BATIK AIR' => 'Batik',
                                    'SUPER AIR JET' => 'SAJ',
                                    'LION AIR' => 'Lion',
                                    'WINGS AIR' => 'Wings',
                                    default => $aocKey
                                };
                                $isMAchieved = $aocM['done'] >= $aocM['target'] && $aocM['done'] > 0;
                            @endphp
                            <div class="cbm-aoc-chip {{ $isMAchieved ? 'is-achieved' : '' }}">
                                <div style="display:flex; align-items:center; justify-content:center; gap:0.25rem; font-size:0.65rem; font-weight:700; color:{{ $aColor }}; margin-bottom:0.15rem;">
                                    <span style="display:inline-block; width:5px; height:5px; border-radius:9999px; background:{{ $aColor }};"></span>
                                    <span>{{ $aocShort }}</span>
                                </div>
                                <div style="font-size:0.75rem; font-weight:800; color:{{ $isMAchieved ? '#10b981' : 'var(--cbm-text)' }}; line-height:1.1;">
                                    {{ $aocM['done'] }}<span style="font-size:0.62rem; font-weight:600; color:var(--cbm-text-muted);">/{{ $aocM['target'] }}</span>
                                </div>
                                <div style="font-size:0.6rem; font-weight:700; color:{{ $isMAchieved ? '#10b981' : ($aocM['pct'] > 0 ? 'var(--cbm-blue)' : 'var(--cbm-text-muted)') }};">
                                    {{ $aocM['pct'] }}%
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- TAB 2: INPUT CHECKLIST FORM (FIELD CHECKLIST + REALTIME SCORING)         --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'input')
    <div class="cbm-tab-pane-animated">
        {{-- Metadata Header Card --}}
        <div class="cbm-panel-card" style="margin-bottom:1.25rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
                <div style="font-size:0.92rem; font-weight:800; color:var(--cbm-text);">
                    {{ $editingInspectionId ? 'Edit Inspection Data' : 'Cabin Inspection Form' }}
                </div>
                @if($currentEstimateScore)
                <div class="cbm-live-estimate">
                    <span class="cbm-live-estimate-label">Live Score Estimate:</span>
                    <span style="font-size:1.1rem; font-weight:800; color:#10b981;">{{ $currentEstimateScore['finalScore'] }}</span>
                    <span class="cbm-grade-pill cbm-grade-{{ strtoupper($currentEstimateScore['grade'] ?? 'D') }}">Grade {{ $currentEstimateScore['grade'] }}</span>
                </div>
                @endif
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:0.85rem;">
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--cbm-text-muted); display:block; margin-bottom:0.35rem;">AIRCRAFT REGISTRATION</label>
                    <input list="ac_regs_list" wire:model.live.debounce.300ms="f_acreg" placeholder="e.g. PK-LQP..." class="cbm-input-control" style="width:100%;">
                    <datalist id="ac_regs_list">
                        @foreach($aircraftOptions as $opt)
                        <option value="{{ $opt }}">{{ $opt }}</option>
                        @endforeach
                    </datalist>
                    @if(!empty($selectedInputAircraftStatus))
                    @php
                        $inMeta = \App\Services\Acsc\AcscRotationStatusService::badgeMeta($selectedInputAircraftStatus['status'] ?? 'Aktif');
                    @endphp
                    <div style="margin-top:0.35rem; display:flex; align-items:center; flex-wrap:wrap; gap:0.35rem; font-size:0.68rem;">
                        <span class="cbm-op-pill" style="font-size:0.62rem; background:{{ $inMeta['bg'] }}; color:{{ $inMeta['color'] }}; border:1px solid {{ $inMeta['border'] }};">
                            Status AC: {{ $inMeta['label'] }}
                        </span>
                        @if(!empty($selectedInputAircraftStatus['station']))
                        <span style="color:var(--cbm-text-muted); font-weight:600;">{{ $selectedInputAircraftStatus['station'] }}</span>
                        @endif
                        <span style="color:var(--cbm-text-muted);">
                            {{ ($selectedInputAircraftStatus['source'] ?? 'master') === 'rotation' ? 'AC Rotation'.(!empty($selectedInputAircraftStatus['rotation_date']) ? ' '.$selectedInputAircraftStatus['rotation_date'] : '') : 'Master Fleet' }}
                        </span>
                    </div>
                    @endif
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--cbm-text-muted); display:block; margin-bottom:0.35rem;">OPERATOR</label>
                    <input type="text" value="{{ $f_operator }}" disabled placeholder="Auto-filled..." class="cbm-input-control" style="width:100%; opacity:0.75; cursor:not-allowed;">
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--cbm-text-muted); display:block; margin-bottom:0.35rem;">AIRCRAFT TYPE</label>
                    <input type="text" value="{{ $f_actype }}" disabled placeholder="Auto-filled..." class="cbm-input-control" style="width:100%; opacity:0.75; cursor:not-allowed;">
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--cbm-text-muted); display:block; margin-bottom:0.35rem;">STA / SECTOR</label>
                    <input type="text" wire:model="f_sta" placeholder="e.g. CGK..." class="cbm-input-control" style="width:100%;">
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--cbm-text-muted); display:block; margin-bottom:0.35rem;">SURVEYOR</label>
                    <select wire:model="f_surveyor" class="cbm-select-control" style="width:100%;">
                        @foreach($surveyorsList as $surv)
                        <option value="{{ $surv }}">{{ $surv }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--cbm-text-muted); display:block; margin-bottom:0.35rem;">INSPECTION DATE</label>
                    <input type="date" wire:model="f_date" class="cbm-input-control" style="width:100%;">
                </div>
            </div>
        </div>

        {{-- Checklist 7 Areas Accordions --}}
        @php
            $bizGroup = config('acsc.business_class_group', 'C CLASS SEAT');
        @endphp
        <div style="display:flex; flex-direction:column; gap:0.85rem; margin-bottom:1.25rem;">
            @foreach($checklistStructure as $areaIdx => $area)
            <div wire:key="acsc-area-{{ $areaIdx }}" x-data="{ openArea: false }" class="cbm-panel-card" style="padding:0; overflow:hidden;">
                <div @click="openArea = !openArea" class="cbm-accordion-header">
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <span style="font-size:0.88rem; font-weight:800; color:var(--cbm-text);">{{ $area['name'] }}</span>
                        <span style="font-size:0.72rem; font-weight:700; color:#f59e0b; background:rgba(245,158,11,0.15); padding:0.1rem 0.4rem; border-radius:4px;">{{ $area['weight'] }}%</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <button type="button" @click.stop="$wire.setAreaAllGood({{ json_encode($area['name']) }})" style="background:#10b981; color:#ffffff; border:none; border-radius:4px; font-size:0.7rem; font-weight:800; padding:0.25rem 0.65rem; cursor:pointer;">
                            All Good — 5/5
                        </button>
                        <button type="button" @click.stop="$wire.resetAreaRating({{ json_encode($area['name']) }})" style="background:transparent; color:var(--cbm-text-muted); border:1px solid var(--cbm-card-border); border-radius:4px; font-size:0.7rem; font-weight:600; padding:0.25rem 0.65rem; cursor:pointer;">
                            Reset
                        </button>
                        <span style="font-size:0.75rem; color:var(--cbm-text-muted); margin-left:0.25rem;" x-text="openArea ? '▲' : '▼'"></span>
                    </div>
                </div>

                {{-- Area Body --}}
                <div x-show="openArea" style="padding:1rem 1.15rem; border-top:1px solid var(--cbm-card-border);">
                    @foreach($area['groups'] as $groupIdx => $group)
                    @if(($group['label'] ?? null) === $bizGroup && !$f_has_biz)
                        {{-- Skip business class for non-Batik --}}
                    @else
                        @if($group['label'])
                        <div style="font-size:0.72rem; font-weight:800; text-transform:uppercase; color:#f59e0b; letter-spacing:0.04em; margin-top:0.75rem; margin-bottom:0.4rem; border-bottom:1px solid var(--cbm-divider); padding-bottom:0.25rem;">
                            {{ $group['label'] }}
                        </div>
                        @endif

                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap:0.65rem; margin-bottom:0.75rem;">
                            @foreach($group['items'] as $itemIdx => $item)
                            @php
                                $groupLabel = ($group['label'] ?? null) !== null && trim((string) $group['label']) !== '' ? trim((string) $group['label']) : null;
                                $rKey = \App\Livewire\Modules\Inspection\AcSurveillance::ratingKey($area['name'], $groupLabel, $item);
                                $currentF = $ratingState[$rKey]['func'] ?? null;
                                $currentA = $ratingState[$rKey]['appearance'] ?? null;
                            @endphp
                            <div wire:key="acsc-item-{{ $areaIdx }}-{{ $groupIdx }}-{{ $itemIdx }}" class="cbm-sub-card" style="padding:0.55rem 0.75rem;">
                                <div style="font-size:0.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.35rem;">
                                    {{ $item }}
                                </div>

                                {{-- Function 1..5 --}}
                                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.35rem;">
                                    <span style="font-size:0.68rem; font-weight:600; color:var(--cbm-text-muted);">Function</span>
                                    <div style="display:flex; gap:0.2rem;">
                                        @for($v = 1; $v <= 5; $v++)
                                        <button type="button" 
                                                wire:click="setRating({{ json_encode($area['name']) }}, {{ json_encode($item) }}, 'func', {{ $v }}, {{ json_encode($groupLabel) }})" 
                                                class="cbm-rating-btn {{ $currentF === $v ? '' : 'cbm-rating-btn-off' }}"
                                                style="{{ $currentF === $v ? 'background:' . ($v >= 4 ? '#10b981' : ($v === 3 ? '#f59e0b' : '#ef4444')) . '; color:#fff; border-color:transparent;' : '' }}">
                                            {{ $v }}
                                        </button>
                                        @endfor
                                    </div>
                                </div>

                                {{-- Appearance 1..5 --}}
                                <div style="display:flex; align-items:center; justify-content:space-between;">
                                    <span style="font-size:0.68rem; font-weight:600; color:var(--cbm-text-muted);">Appearance</span>
                                    <div style="display:flex; gap:0.2rem;">
                                        @for($v = 1; $v <= 5; $v++)
                                        <button type="button" 
                                                wire:click="setRating({{ json_encode($area['name']) }}, {{ json_encode($item) }}, 'appearance', {{ $v }}, {{ json_encode($groupLabel) }})" 
                                                class="cbm-rating-btn {{ $currentA === $v ? '' : 'cbm-rating-btn-off' }}"
                                                style="{{ $currentA === $v ? 'background:' . ($v >= 4 ? '#10b981' : ($v === 3 ? '#f59e0b' : '#ef4444')) . '; color:#fff; border-color:transparent;' : '' }}">
                                            {{ $v }}
                                        </button>
                                        @endfor
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @endif
                    @endforeach
                    <div style="display:flex; justify-content:flex-end; padding-top:0.55rem; margin-top:0.25rem; border-top:1px solid var(--cbm-divider, rgba(99, 130, 180, 0.12));">
                        <button
                            type="button"
                            wire:click="addDefect({{ json_encode($area['name']) }})"
                            wire:loading.attr="disabled"
                            wire:target="addDefect"
                            class="cbm-add-defect-btn"
                        >
                            + Add Defect ({{ $area['name'] }})
                        </button>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- Defect Findings Card --}}
        <div
            class="cbm-panel-card"
            style="margin-bottom:1.25rem;"
            x-data
            @acsc-defect-added.window="
                const targetId = $event.detail?.id ?? $event.detail?.[0]?.id;
                if (!targetId) return;
                $nextTick(() => {
                    const el = $el.querySelector(`[data-defect-id='${targetId}']`);
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                });
            "
        >
            <div class="cbm-defect-sticky-bar">
                <div style="font-size:0.92rem; font-weight:800; color:var(--cbm-text);">
                    Defect Findings ({{ count($defects) }})
                </div>
                <button
                    type="button"
                    wire:click="addDefect"
                    wire:loading.attr="disabled"
                    wire:target="addDefect"
                    class="cbm-add-defect-btn"
                >
                    <span wire:loading.remove wire:target="addDefect">+ Add Defect</span>
                    <span wire:loading wire:target="addDefect">Adding...</span>
                </button>
            </div>
            <div style="font-size:0.72rem; font-weight:500; color:var(--cbm-text-muted); margin-bottom:0.9rem;">
                Each OPEN defect deducts {{ config('acsc.defect_penalty', 2) }} points from its area score; CLOSED defects deduct nothing
            </div>

            <div style="display:flex; flex-direction:column; gap:0.75rem;">
                @forelse($defects as $idx => $def)
                <div wire:key="defect-{{ $def['id'] }}" data-defect-id="{{ $def['id'] }}" class="cbm-sub-card cbm-defect-item-card" style="border-left:3px solid #ef4444; padding:0.85rem 1rem;">
                    <div class="cbm-defect-item-header">
                        <span style="font-size:0.72rem; font-weight:800; letter-spacing:0.04em; color:var(--cbm-text-muted);">
                            DEFECT #{{ $idx + 1 }}
                        </span>
                        <button
                            type="button"
                            wire:click="removeDefect({{ $def['id'] }})"
                            style="background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.3); color:#ef4444; border-radius:4px; padding:0.2rem 0.55rem; font-size:0.72rem; font-weight:700; cursor:pointer;"
                            title="Remove defect"
                        >
                            &times; Remove
                        </button>
                    </div>
                    
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:0.65rem; margin-bottom:0.5rem;">
                        <div>
                            <label style="font-size:0.7rem; font-weight:700; color:var(--cbm-text-muted); display:block; margin-bottom:0.25rem;">AREA</label>
                            <select wire:model="defects.{{ $idx }}.area" class="cbm-select-control" style="width:100%; padding-top:0.35rem; padding-bottom:0.35rem;">
                                @foreach($checklistStructure as $a)
                                <option value="{{ $a['name'] }}">{{ $a['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label style="font-size:0.7rem; font-weight:700; color:var(--cbm-text-muted); display:block; margin-bottom:0.25rem;">DOC TYPE</label>
                            <select wire:model="defects.{{ $idx }}.docType" class="cbm-select-control" style="width:100%; padding-top:0.35rem; padding-bottom:0.35rem;">
                                <option value="NSRDI">NSRDI</option>
                                <option value="CML">CML</option>
                                <option value="Additional">Additional</option>
                            </select>
                        </div>
                        <div>
                            <label style="font-size:0.7rem; font-weight:700; color:var(--cbm-text-muted); display:block; margin-bottom:0.25rem;">STATUS</label>
                            <select wire:model.live="defects.{{ $idx }}.status" class="cbm-select-control" title="Mengikuti status CBM jika No. Doc ditemukan di CBM" style="width:100%; padding-top:0.35rem; padding-bottom:0.35rem;">
                                <option value="Open">Open</option>
                                <option value="Closed">Closed</option>
                            </select>
                        </div>
                        <div>
                            <label style="font-size:0.7rem; font-weight:700; color:var(--cbm-text-muted); display:block; margin-bottom:0.25rem;">NO. DOC</label>
                            <input type="text" wire:model="defects.{{ $idx }}.noDoc" data-nodoc-input placeholder="e.g. NSAJ030913..." class="cbm-input-control" style="width:100%; padding-top:0.35rem; padding-bottom:0.35rem;">
                        </div>
                    </div>
                    <div>
                        <label style="font-size:0.7rem; font-weight:700; color:var(--cbm-text-muted); display:block; margin-bottom:0.25rem;">DEFECT DESCRIPTION</label>
                        <textarea wire:model="defects.{{ $idx }}.description" rows="2" placeholder="Describe defect condition / findings..." class="cbm-input-control" style="width:100%;"></textarea>
                    </div>
                    <div style="margin-top:0.5rem;">
                        <label style="font-size:0.7rem; font-weight:700; color:var(--cbm-text-muted); display:block; margin-bottom:0.25rem;">FOTO DEFECT (MAKS. {{ config('acsc.max_photos_per_defect', 3) }})</label>
                        <div style="display:flex; flex-wrap:wrap; gap:0.5rem; align-items:center;">
                            @foreach($def['photos'] ?? [] as $photo)
                            @php
                                $photoId = (string) ($photo['id'] ?? '');
                                $photoKey = $photoId !== '' ? $photoId : (string) ($photo['drive_id'] ?? '');
                                $photoThumbUrl = preg_match('/^[A-Za-z0-9_-]{8,128}$/', $photoKey) === 1
                                    ? route('modules.inspection.acsc.photo', $photoKey)
                                    : '';
                            @endphp
                            @if($photoThumbUrl !== '')
                            <div wire:key="defect-photo-{{ $photoId }}" style="position:relative; width:72px; height:72px;">
                                <img src="{{ $photoThumbUrl }}" alt="Foto defect" style="width:100%; height:100%; object-fit:cover; border-radius:0.375rem; border:1px solid var(--cbm-card-border);">
                                <button type="button" wire:click="removeDefectPhoto({{ $def['id'] }}, '{{ $photoId }}')" title="Hapus foto" style="position:absolute; top:2px; right:2px; width:18px; height:18px; line-height:16px; padding:0; border:none; border-radius:9999px; background:rgba(15,23,42,0.75); color:#fff; font-size:0.65rem; cursor:pointer;">✕</button>
                            </div>
                            @endif
                            @endforeach
                            @if(count($def['photos'] ?? []) < config('acsc.max_photos_per_defect', 3))
                            <input type="file" wire:model="photoUploads.{{ $def['id'] }}" accept="image/jpeg,image/png,image/webp" multiple style="font-size:0.72rem; color:var(--cbm-text-muted);">
                            @endif
                            <span wire:loading wire:target="photoUploads.{{ $def['id'] }}" style="font-size:0.72rem; color:var(--cbm-text-muted);">Mengunggah...</span>
                        </div>
                    </div>
                </div>
                @empty
                <div style="padding:1.25rem; text-align:center; color:var(--cbm-text-muted); font-size:0.8rem; border:1px dashed var(--cbm-card-border, rgba(148,163,200,0.25)); border-radius:0.625rem; display:flex; flex-direction:column; align-items:center; gap:0.65rem;">
                    <span>No defects added yet.</span>
                    <button
                        type="button"
                        wire:click="addDefect"
                        wire:loading.attr="disabled"
                        wire:target="addDefect"
                        class="cbm-add-defect-btn"
                    >
                        <span wire:loading.remove wire:target="addDefect">+ Add Defect</span>
                        <span wire:loading wire:target="addDefect">Adding...</span>
                    </button>
                </div>
                @endforelse
            </div>

            @if(count($defects) > 0)
            <button
                type="button"
                wire:click="addDefect"
                wire:loading.attr="disabled"
                wire:target="addDefect"
                class="cbm-add-defect-bottom-btn"
            >
                <span wire:loading.remove wire:target="addDefect">+ Add Defect</span>
                <span wire:loading wire:target="addDefect">Adding Defect...</span>
            </button>
            @endif
        </div>

        {{-- Remarks & Submit --}}
        <div class="cbm-panel-card">
            <div style="margin-bottom:0.85rem;">
                <label style="font-size:0.75rem; font-weight:700; color:var(--cbm-text-muted); display:block; margin-bottom:0.35rem;">REMARKS / INSPECTION NOTES</label>
                <textarea wire:model="f_remarks" rows="2" placeholder="Survey conclusion notes..." class="cbm-input-control" style="width:100%;"></textarea>
            </div>
            <div style="display:flex; gap:0.5rem;">
                <button type="button" wire:click="submitInspection" class="mod-btn-primary" style="background:#0284c7; border-color:#0369a1; padding:0.6rem 1.25rem; font-size:0.85rem; font-weight:700;">
                    Save Inspection Data
                </button>
                <button type="button" wire:click="resetInputForm" class="cbm-aoc-btn" style="padding:0.6rem 1.25rem; font-size:0.85rem; border:1px solid var(--cbm-card-border);">
                    Cancel
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- TAB 3: RIWAYAT INSPEKSI (HISTORY TABLE + PAGINATION + DETAILS)           --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'riwayat')
    <div class="cbm-panel-card cbm-tab-pane-animated">
        {{-- Toolbar Filters --}}
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
            <div style="display:flex; gap:0.65rem; flex-wrap:wrap; align-items:center;">
                <input type="text" wire:model.live.debounce.300ms="historySearch" placeholder="Search regn, surveyor, STA..." class="cbm-input-control" style="min-width:200px;">
                <select wire:model.live="historyAoc" class="cbm-select-control">
                    <option value="">All Operators — AOC</option>
                    @foreach(\App\Models\Aoc::activeOptions() as $aocCode => $aocName)
                        <option value="{{ strtoupper($aocName) }}">{{ $aocName }}</option>
                    @endforeach
                </select>
                <input type="date" wire:model.live="historyDateFrom" class="cbm-input-control" title="Start Date" aria-label="Start Date">
                <input type="date" wire:model.live="historyDateTo" class="cbm-input-control" title="End Date" aria-label="End Date">
            </div>
            <div style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap;">
                <div style="font-size:0.75rem; color:var(--cbm-text-muted);">
                    Showing total <strong style="color:var(--cbm-text);">{{ $inspectionsList->total() }}</strong> cabin inspections
                </div>
                <button type="button" wire:click="exportExcel" wire:loading.attr="disabled" wire:target="exportExcel" class="mod-btn-outline" style="padding:0.4rem 0.75rem; font-size:0.78rem; display:inline-flex; align-items:center; gap:0.35rem; color:#10b981; border-color:rgba(16,185,129,0.45);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Export Excel</span>
                </button>
            </div>
        </div>

        {{-- Table --}}
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:0.8rem; text-align:left;">
                <thead>
                    <tr style="border-bottom:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); font-size:0.72rem; text-transform:uppercase; letter-spacing:0.04em;">
                        <th style="padding:0.6rem 0.75rem;">Date</th>
                        <th style="padding:0.6rem 0.75rem;">A/C Regn</th>
                        <th style="padding:0.6rem 0.75rem;">Operator</th>
                        <th style="padding:0.6rem 0.75rem;">STA</th>
                        <th style="padding:0.6rem 0.75rem;">Surveyor</th>
                        <th style="padding:0.6rem 0.75rem; text-align:center;">Score</th>
                        <th style="padding:0.6rem 0.75rem; text-align:center;">Grade</th>
                        <th style="padding:0.6rem 0.75rem; text-align:center;">Defect</th>
                        <th style="padding:0.6rem 0.75rem;">Remarks</th>
                        <th style="padding:0.6rem 0.75rem; text-align:center;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inspectionsList as $insp)
                    @php
                        $gradeColor = match($insp->grade) {
                            'A' => '#10b981',
                            'B' => '#0284c7',
                            'C' => '#d97706',
                            default => '#dc2626',
                        };
                    @endphp
                    <tr class="cbm-table-row">
                        @php
                            $histOp = $aircraftStatusMap[strtoupper(trim($insp->ac_reg))] ?? null;
                            $histMeta = $histOp ? \App\Services\Acsc\AcscRotationStatusService::badgeMeta($histOp['status']) : null;
                            $histTip = $histOp
                                ? $histOp['status']
                                    . (!empty($histOp['station']) ? ' @ '.$histOp['station'] : '')
                                    . (!empty($histOp['route']) ? ' | '.$histOp['route'] : '')
                                    . (!empty($histOp['remarks']) ? ' | '.$histOp['remarks'] : '')
                                    . (($histOp['source'] ?? 'master') === 'rotation' ? ' (AC Rotation'.(!empty($histOp['rotation_date']) ? ' '.$histOp['rotation_date'] : '').')' : ' (Master Fleet)')
                                : '';
                        @endphp
                        <td style="padding:0.55rem 0.75rem; color:var(--cbm-text-muted);">{{ $insp->date->format('d M Y') }}</td>
                        <td style="padding:0.55rem 0.75rem; font-weight:800; color:var(--cbm-text); white-space:nowrap;">
                            <span>{{ $insp->ac_reg }}</span>
                            @if($histMeta && (!empty($rotationSnapshot['has_rotation']) || ($histOp['code'] ?? 'AKTIF') !== 'AKTIF'))
                            <span class="cbm-op-pill" title="{{ $histTip }}" style="margin-left:0.25rem; background:{{ $histMeta['bg'] }}; color:{{ $histMeta['color'] }}; border:1px solid {{ $histMeta['border'] }};">{{ $histMeta['short'] }}</span>
                            @endif
                        </td>
                        <td style="padding:0.55rem 0.75rem; color:var(--cbm-text-muted);">{{ $insp->operator ?? $insp->aoc }}</td>
                        <td style="padding:0.55rem 0.75rem; font-weight:600; color:#38bdf8;">{{ $insp->sta_sector }}</td>
                        <td style="padding:0.55rem 0.75rem; color:var(--cbm-text);">{{ $insp->surveyor }}</td>
                        <td style="padding:0.55rem 0.75rem; text-align:center; font-weight:800; color:{{ $gradeColor }};">{{ $insp->score_total }}</td>
                        <td style="padding:0.55rem 0.75rem; text-align:center;">
                            <span style="font-weight:800; font-size:0.7rem; padding:0.1rem 0.4rem; border-radius:3px; background:{{ $gradeColor }}20; color:{{ $gradeColor }};">
                                {{ $insp->grade }}
                            </span>
                        </td>
                        <td style="padding:0.55rem 0.75rem; text-align:center; font-weight:700; color:{{ $insp->defects->count() > 0 ? '#f59e0b' : 'var(--cbm-text-muted)' }};">
                            {{ $insp->defects->count() }}
                        </td>
                        <td style="padding:0.55rem 0.75rem; color:var(--cbm-text-muted); max-width:220px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            {{ $insp->remarks ?: '-' }}
                        </td>
                        <td style="padding:0.55rem 0.75rem; text-align:center; white-space:nowrap; display:flex; gap:0.35rem; justify-content:center;">
                            <button type="button" wire:click="openDetail({{ $insp->id }})" class="cbm-aoc-btn" style="font-size:0.72rem; padding:0.25rem 0.55rem; background:var(--cbm-input-bg); border:1px solid var(--cbm-card-border);">
                                Detail
                            </button>
                            <a href="{{ route('modules.inspection.acsc.pdf', $insp->id) }}" target="_blank" class="cbm-aoc-btn" style="font-size:0.72rem; padding:0.25rem 0.55rem; color:#38bdf8; text-decoration:none; background:rgba(56,189,248,0.1); border:1px solid rgba(56,189,248,0.3);" title="Export PDF">
                                PDF
                            </a>
                            <button type="button" wire:click="editInspection({{ $insp->id }})" class="cbm-aoc-btn" style="font-size:0.72rem; padding:0.25rem 0.55rem; color:#f59e0b; background:rgba(245,158,11,0.1); border:1px solid rgba(245,158,11,0.3);">
                                Edit
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" style="padding:2rem; text-align:center; color:var(--cbm-text-muted);">No inspection records match the current filter.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="cbm-pagination-wrapper">
            {{ $inspectionsList->links() }}
        </div>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- TAB 4: CALENDAR                                                          --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'calendar')
    <div class="cbm-tab-pane-animated"
         x-data="{
             statusSearch: '',
             opFilter: 'ALL',
             draggedReg: null,
             draggedFromDate: null,
             dragOverDate: null,
             handleDragStart(e, reg, date) {
                 if (!@js($editManual)) return;
                 this.draggedReg = reg;
                 this.draggedFromDate = date;
                 e.dataTransfer.effectAllowed = 'move';
                 e.dataTransfer.setData('text/plain', JSON.stringify({ reg: reg, date: date }));
             },
             handleDragOver(e, date) {
                 if (!@js($editManual)) return;
                 e.preventDefault();
                 e.dataTransfer.dropEffect = 'move';
                 this.dragOverDate = date;
             },
             handleDragLeave(e, date) {
                 if (this.dragOverDate === date) {
                     this.dragOverDate = null;
                 }
             },
             handleDropOnDay(e, targetDate) {
                 if (!@js($editManual) || !this.draggedReg) return;
                 e.preventDefault();
                 const reg = this.draggedReg;
                 const fromDate = this.draggedFromDate;
                 this.draggedReg = null;
                 this.draggedFromDate = null;
                 this.dragOverDate = null;
                 if (fromDate === targetDate) return;
                 $wire.moveAircraftSchedule(reg, targetDate);
             },
             handleDropOnAircraft(e, targetReg, targetDate) {
                 if (!@js($editManual) || !this.draggedReg) return;
                 e.stopPropagation();
                 e.preventDefault();
                 const regA = this.draggedReg;
                 const dateA = this.draggedFromDate;
                 this.draggedReg = null;
                 this.draggedFromDate = null;
                 this.dragOverDate = null;
                 if (regA === targetReg) return;
                 $wire.swapAircraftSchedule(regA, targetReg, dateA, targetDate);
             }
         }">

        {{-- ────────────────────────────────────────────────────────────────── --}}
        {{-- SECTION 1: STATUS SURVEI PER AOC                                   --}}
        {{-- ────────────────────────────────────────────────────────────────── --}}
        <div class="cbm-panel-card" style="padding:1.15rem 1.35rem; margin-bottom:1.35rem;">
            {{-- Header & Legend --}}
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1rem;">
                <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                    <span style="display:inline-flex; align-items:center; justify-content:center; width:22px; height:22px; border-radius:4px; background:#10b981; color:#ffffff;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </span>
                    <h3 style="font-size:0.98rem; font-weight:800; color:var(--cbm-text); margin:0;">Status Survei per AOC</h3>
                    @if(!empty($rotationSnapshot['has_rotation']))
                    @php
                        $calRotDate = !empty($rotationSnapshot['latest_date'])
                            ? \Carbon\Carbon::parse($rotationSnapshot['latest_date'])->format('d M Y')
                            : '-';
                        $calRotTitles = collect($rotationSnapshot['rotations'] ?? [])->pluck('title')->implode(' + ');
                    @endphp
                    <span class="cbm-op-pill"
                          style="font-size:0.66rem; padding:0.18rem 0.5rem; background:rgba(16,185,129,0.14); color:#10b981; border:1px solid rgba(16,185,129,0.35);"
                          title="Sumber: {{ $calRotTitles }} ({{ $rotationSnapshot['tracked_count'] ?? 0 }} pesawat terlacak)">
                        <span style="width:6px; height:6px; border-radius:9999px; background:#10b981; display:inline-block;"></span>
                        <span>Sync AC Rotation: {{ $calRotDate }}</span>
                    </span>
                    @endif
                </div>

                {{-- Status Legend --}}
                <div style="display:flex; align-items:center; gap:1.25rem; font-size:0.75rem; font-weight:700; flex-wrap:wrap;">
                    <span style="display:inline-flex; align-items:center; gap:0.45rem; color:var(--cbm-text);">
                        <span style="width:12px; height:12px; border-radius:3px; background:#15803d; display:inline-block;"></span>
                        <span>Sudah disurvei</span>
                    </span>
                    <span style="display:inline-flex; align-items:center; gap:0.45rem; color:var(--cbm-text);">
                        <span style="width:12px; height:12px; border-radius:3px; background:#b91c1c; display:inline-block;"></span>
                        <span>Belum disurvei</span>
                    </span>
                    <span style="display:inline-flex; align-items:center; gap:0.45rem; color:var(--cbm-text);">
                        <span style="width:12px; height:12px; border-radius:3px; background:var(--cbm-card-bg-elevated, #2C2B33); border:1px solid var(--cbm-border, #34333C); display:inline-block;"></span>
                        <span>AOG / Maintenance</span>
                    </span>
                    <span style="display:inline-flex; align-items:center; gap:0.45rem; color:var(--cbm-text);">
                        <span style="width:12px; height:12px; border-radius:3px; background:#7c3aed; display:inline-block;"></span>
                        <span>AOG / Maintenance — disurvei</span>
                    </span>
                </div>
            </div>

            {{-- Real-Time Registration Search Input & Operational Status Filters --}}
            <div style="margin-bottom:1.15rem;">
                <div style="position:relative; width:100%;">
                    <input type="text"
                           x-model="statusSearch"
                           placeholder="Cari registrasi (contoh: PK-LRV)..."
                           class="cbm-search-input"
                           style="width:100%; padding:0.55rem 0.85rem 0.55rem 2.25rem; font-size:0.82rem; border-radius:8px; border:1px solid var(--cbm-border); background:var(--cbm-input-bg, rgba(255,255,255,0.04)); color:var(--cbm-text);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="position:absolute; left:0.8rem; top:50%; transform:translateY(-50%); color:var(--cbm-text-muted); pointer-events:none;">
                        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                </div>
                <div style="display:flex; align-items:center; flex-wrap:wrap; gap:0.4rem; margin-top:0.65rem;">
                    <span style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); margin-right:0.2rem;">Filter Status AC:</span>
                    <button type="button" @click="opFilter = 'ALL'" :class="{ 'is-active': opFilter === 'ALL' }" class="cbm-op-filter-btn">Semua</button>
                    <button type="button" @click="opFilter = 'OPERATE'" :class="{ 'is-active': opFilter === 'OPERATE' }" class="cbm-op-filter-btn">Operate</button>
                    <button type="button" @click="opFilter = 'STBY'" :class="{ 'is-active': opFilter === 'STBY' }" class="cbm-op-filter-btn">Standby</button>
                    <button type="button" @click="opFilter = 'AOG'" :class="{ 'is-active': opFilter === 'AOG' }" class="cbm-op-filter-btn">AOG</button>
                    <button type="button" @click="opFilter = 'MAINTENANCE'" :class="{ 'is-active': opFilter === 'MAINTENANCE' }" class="cbm-op-filter-btn">Maintenance</button>
                    <button type="button" @click="opFilter = 'OTHER_GRD'" :class="{ 'is-active': opFilter === 'OTHER_GRD' }" class="cbm-op-filter-btn">Grounded / Dereg</button>
                </div>
            </div>

            {{-- 4 Columns Grid (Lion Air, Batik Air, Super Air Jet, Wings Air) --}}
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:1.15rem; align-items:start;">
                @foreach($fleetSurveillanceStatus as $aocKey => $aocData)
                <div style="background:var(--cbm-card-bg-subtle, rgba(255,255,255,0.02)); border:1px solid var(--cbm-border, rgba(148,163,200,0.15)); border-radius:8px; padding:0.85rem;">
                    {{-- Column Header --}}
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.65rem; padding-bottom:0.45rem; border-bottom:1px solid var(--cbm-divider, rgba(148,163,200,0.12));">
                        <span style="font-size:0.82rem; font-weight:800; color:var(--cbm-text); letter-spacing:0.02em;">
                            {{ $aocData['label'] }}
                        </span>
                        <span style="font-size:0.72rem; font-weight:700; color:var(--cbm-text-muted);">
                            {{ $aocData['doneCount'] }}/{{ $aocData['activeCount'] }} &bull; AOG {{ $aocData['aogCount'] }}
                        </span>
                    </div>

                    {{-- 5-Col Grid of Aircraft Badges --}}
                    <div style="display:grid; grid-template-columns:repeat(5, 1fr); gap:4px;">
                        @foreach($aocData['aircraft'] as $ac)
                        @php
                            $acOpCode = strtoupper((string) ($ac['opStatusCode'] ?? 'AKTIF'));
                            $acOpFilterKey = in_array($acOpCode, ['GROUNDED', 'DEREG', 'NON-AKTIF', 'PARKED', 'STORED'], true) ? 'OTHER_GRD' : $acOpCode;
                            $acOpMeta = \App\Services\Acsc\AcscRotationStatusService::badgeMeta($ac['opStatus'] ?? 'Aktif');
                            $acOpDetail = ($ac['opStatus'] ?? 'Aktif')
                                . (!empty($ac['opStation']) ? ' @ '.$ac['opStation'] : '')
                                . (!empty($ac['opRoute']) ? ' | '.$ac['opRoute'] : '')
                                . (!empty($ac['opRemarks']) ? ' | '.$ac['opRemarks'] : '')
                                . (($ac['opSource'] ?? 'master') === 'rotation' ? ' [AC Rotation'.(!empty($ac['rotationDate']) ? ' '.$ac['rotationDate'] : '').']' : ' [Master Fleet]');
                            $showSubCode = !empty($rotationSnapshot['has_rotation']) || $acOpCode !== 'AKTIF';
                        @endphp
                        <div x-show="(!statusSearch || '{{ $ac['reg'] }}'.toLowerCase().includes(statusSearch.toLowerCase())) && (opFilter === 'ALL' || opFilter === '{{ $acOpFilterKey }}')">
                            <button type="button"
                                    @if($editManual)
                                        draggable="true"
                                        @dragstart="handleDragStart($event, '{{ $ac['reg'] }}', null)"
                                    @else
                                        wire:click="openDetailByReg('{{ $ac['reg'] }}')"
                                    @endif
                                    class="cbm-aoc-ac-badge is-{{ $ac['status'] }}"
                                    style="{{ $editManual ? 'cursor:grab;' : 'cursor:pointer;' }}"
                                    title="{{ $ac['reg'] }} &bull; {{ $ac['type'] }} &bull; {{ strtoupper($ac['status']) }}{{ $ac['doneDate'] ? ' ('.$ac['doneDate'].')' : '' }} &bull; {{ $acOpDetail }}{{ $editManual ? ' - Drag ke kalender untuk menjadwalkan' : ' - Klik untuk lihat detail / ubah status' }}">
                                <span>{{ $ac['reg'] }}</span>
                                @if($showSubCode)
                                <span class="cbm-aoc-ac-sub">{{ $acOpMeta['short'] }}</span>
                                @endif
                            </button>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- ────────────────────────────────────────────────────────────────── --}}
        {{-- SECTION 2: RENCANA HARIAN (CALENDAR & DRAG & DROP)                 --}}
        {{-- ────────────────────────────────────────────────────────────────── --}}
        <div class="cbm-panel-card" style="padding:1.15rem 1.35rem; margin-bottom:1.35rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
                {{-- Left: Section Title & Month/Year selectors --}}
                <div style="display:flex; align-items:center; gap:1.25rem; flex-wrap:wrap;">
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--cbm-primary);"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <h3 style="font-size:0.98rem; font-weight:800; color:var(--cbm-text); margin:0;">Rencana Harian</h3>
                    </div>

                    <div style="display:flex; align-items:center; gap:0.6rem; flex-wrap:wrap;">
                        <span style="font-size:0.75rem; font-weight:700; color:var(--cbm-text-muted);">Tahun:</span>
                        <select wire:model.live="calYear" class="cbm-select-control" style="font-size:0.78rem; padding:0.35rem 2.1rem 0.35rem 0.75rem; min-width:85px; background-position:right 0.65rem center;">
                            @for($y = now()->year - 2; $y <= now()->year + 2; $y++)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endfor
                        </select>

                        <span style="font-size:0.75rem; font-weight:700; color:var(--cbm-text-muted); margin-left:0.35rem;">Bulan:</span>
                        <select wire:model.live="calMonth" class="cbm-select-control" style="font-size:0.78rem; padding:0.35rem 2.1rem 0.35rem 0.75rem; min-width:90px; background-position:right 0.65rem center;">
                            @foreach(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'] as $mIdx => $mName)
                            <option value="{{ $mIdx + 1 }}">{{ $mName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Right: Reset & Edit Manual Toggle Buttons --}}
                <div style="display:flex; align-items:center; gap:0.65rem; flex-wrap:wrap;">
                    <button type="button"
                            wire:click="resetCalendarOverrides"
                            wire:confirm="Reset semua pengaturan manual kuartal ini dan kembalikan ke pembagian rata?"
                            class="cbm-btn-outline"
                            style="font-size:0.75rem; font-weight:700; padding:0.4rem 0.85rem; border-radius:6px; display:inline-flex; align-items:center; gap:0.4rem; color:#ef4444; border:1px solid rgba(239, 68, 68, 0.4); background:transparent; cursor:pointer;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
                        <span>Reset Jadwal Kuartal</span>
                    </button>

                    <button type="button"
                            wire:click="toggleEditManual"
                            class="cbm-btn-toggle-edit {{ $editManual ? 'is-active' : '' }}"
                            style="font-size:0.75rem; font-weight:700; padding:0.4rem 0.85rem; border-radius:6px; display:inline-flex; align-items:center; gap:0.4rem; cursor:pointer;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        <span>Edit Manual: {{ $editManual ? 'ON' : 'OFF' }}</span>
                    </button>
                </div>
            </div>

            {{-- Legend Badges (matching image 2) --}}
            <div style="display:flex; align-items:center; gap:1.25rem; font-size:0.75rem; font-weight:700; flex-wrap:wrap; margin-top:0.95rem;">
                <span style="display:inline-flex; align-items:center; gap:0.45rem; color:var(--cbm-text);">
                    <span style="width:12px; height:12px; border-radius:3px; background:#15803d; display:inline-block;"></span>
                    <span>Sudah disurvei</span>
                </span>
                <span style="display:inline-flex; align-items:center; gap:0.45rem; color:var(--cbm-text);">
                    <span style="width:12px; height:12px; border-radius:3px; background:#b91c1c; display:inline-block;"></span>
                    <span>Belum disurvei</span>
                </span>
                <span style="display:inline-flex; align-items:center; gap:0.45rem; color:var(--cbm-text);">
                    <span style="width:12px; height:12px; border-radius:3px; border:2px solid #f59e0b; background:transparent; display:inline-block;"></span>
                    <span>Jadwal manual</span>
                </span>
            </div>

            {{-- Explanatory help text (matching image 2) --}}
            <div style="font-size:0.74rem; color:var(--cbm-text-muted); line-height:1.45; margin-top:0.75rem; padding-top:0.75rem; border-top:1px solid var(--cbm-divider, rgba(148,163,200,0.12));">
                Semua pesawat aktif dibagi rata ke seluruh hari dalam kuartal (pesawat AOG/Maintenance tidak diplot karena tidak bisa diinspeksi). Pesawat yang disurvei lebih awal dari jadwal otomatis pindah ke hari survei dan jadi hijau, lalu bertukar slot dengan pesawat belum-survei di hari itu supaya beban harian tetap merata. Tiap hari menampilkan jumlah pesawat beserta yang sudah dan belum disurvei. Aktifkan Edit Manual untuk klik/drag pesawat ke hari lain (drop di atas pesawat lain untuk menukar). Tombol Reset menghapus semua pengaturan manual kuartal ini dan mengembalikan pembagian rata.
            </div>
        </div>

        {{-- Manual Override Notice Banner (if any overrides exist) --}}
        @if(($calendarPlan['overrideCount'] ?? 0) > 0)
        <div style="background:rgba(245, 158, 11, 0.1); border:1px solid rgba(245, 158, 11, 0.35); border-radius:8px; padding:0.75rem 1.15rem; margin-bottom:1.15rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
            <div style="font-size:0.8rem; color:#f59e0b; font-weight:700; display:flex; align-items:center; gap:0.5rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                <span>{{ $calendarPlan['overrideCount'] }} pesawat memakai jadwal manual di kuartal ini, jadi pembagian rata tidak berlaku untuk mereka.</span>
            </div>
            <button type="button" wire:click="resetCalendarOverrides" wire:confirm="Reset semua jadwal manual kuartal ini ke pembagian rata?" class="mod-btn-outline" style="font-size:0.75rem; padding:0.35rem 0.75rem; display:inline-flex; align-items:center; gap:0.35rem; color:#f59e0b; border-color:rgba(245, 158, 11, 0.4); background:transparent; cursor:pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
                <span>Reset ke pembagian rata</span>
            </button>
        </div>
        @endif

        {{-- Quarter & Monthly Target Summary Strip --}}
        <div style="font-size:0.85rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.75rem; display:flex; align-items:center; gap:1.25rem; flex-wrap:wrap;">
            <span>Kuartal Q{{ $calendarPlan['quarter'] }}</span>
            <span style="color:var(--cbm-text-muted);">Target bulan ini: <strong style="color:var(--cbm-text);">{{ $calendarPlan['summary']['target'] }}</strong></span>
            <span style="color:var(--cbm-status-success-text, #7BEBB8); font-weight:800;">✓ Sudah {{ $calendarPlan['summary']['done'] }}</span>
            <span style="color:var(--cbm-status-danger-text, #FF9E9E); font-weight:800;">○ Belum {{ $calendarPlan['summary']['pending'] }}</span>
        </div>

        {{-- Legenda Kalender (Sesuai Desain Sistem) --}}
        <div class="cbm-cal-legend" style="margin-bottom: 1.15rem; padding: 0.65rem 0.95rem; background: var(--cbm-card-bg, #222127); border: 1px solid var(--cbm-card-border, #34333C); border-radius: 0.65rem;">
            <span style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text-muted); margin-right: 0.25rem;">Legenda:</span>
            <div class="cbm-cal-legend-item">
                <span class="cbm-cal-legend-dot" style="background: #5B7FFF;"></span>
                <span>Important tasks</span>
            </div>
            <div class="cbm-cal-legend-item">
                <span class="cbm-cal-legend-dot" style="background: #D2FC59;"></span>
                <span>Everyday tasks</span>
            </div>
            <div class="cbm-cal-legend-item">
                <span class="cbm-cal-legend-dot" style="background: #38366B; border: 1px solid #4A4878;"></span>
                <span>Team tasks</span>
            </div>
            <div class="cbm-cal-legend-item">
                <span class="cbm-cal-legend-stripe"></span>
                <span>Unfulfilled tasks</span>
            </div>
        </div>

        {{-- Calendar Grid (Responsive cards) --}}
        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(180px, 1fr)); gap:0.75rem;">
            @foreach($calendarPlan['days'] as $day)
            @php $isToday = $day['date'] === now()->toDateString(); @endphp
            <div class="cbm-cal-day-card {{ $isToday ? 'is-today' : '' }}"
                 :class="{ 'is-drop-target': @js($editManual) && dragOverDate === '{{ $day['date'] }}' }"
                 @dragover="handleDragOver($event, '{{ $day['date'] }}')"
                 @dragleave="handleDragLeave($event, '{{ $day['date'] }}')"
                 @drop="handleDropOnDay($event, '{{ $day['date'] }}')">
                {{-- Date & Count Header + Add Plan Button --}}
                <div style="margin-bottom:0.45rem; display:flex; justify-content:space-between; align-items:flex-start; gap:0.35rem;">
                    <div>
                        <div style="font-size:0.8rem; font-weight:800; color:{{ $isToday ? '#f59e0b' : 'var(--cbm-text)' }};">
                            {{ \Carbon\Carbon::parse($day['date'])->format('D, d-M-y') }}
                        </div>
                        <div style="font-size:0.69rem; font-weight:600; color:var(--cbm-text-muted); margin-top:0.15rem;">
                            {{ $day['totalCount'] }} pesawat &mdash; <span style="color:var(--cbm-status-success-text, #7BEBB8); font-weight:700;">✓ {{ $day['done'] }}</span> <span style="color:var(--cbm-status-danger-text, #FF9E9E); font-weight:700;">○ {{ $day['pending'] }}</span>
                        </div>
                    </div>
                    @if($editManual)
                    <button type="button"
                            wire:click="openAddPlanModal('{{ $day['date'] }}')"
                            style="border:none; background:rgba(245, 158, 11, 0.18); color:#f59e0b; border:1px solid rgba(245, 158, 11, 0.4); border-radius:4px; font-size:0.65rem; font-weight:800; padding:0.15rem 0.4rem; cursor:pointer;"
                            title="Tambah pesawat ke tanggal ini">
                        +
                    </button>
                    @endif
                </div>

                {{-- Aircraft Badge Tags --}}
                <div style="display:flex; flex-wrap:wrap; gap:0.25rem; margin-top:auto;">
                    @forelse($day['aircraft'] as $acItem)
                    @php
                        $isDone = $acItem['status'] === 'done';
                        $isManual = !empty($acItem['manual']);
                    @endphp
                    <span 
                        @if($editManual)
                            draggable="true"
                            @dragstart="handleDragStart($event, '{{ $acItem['reg'] }}', '{{ $day['date'] }}')"
                            @drop="handleDropOnAircraft($event, '{{ $acItem['reg'] }}', '{{ $day['date'] }}')"
                        @else
                            wire:click="openDetailByReg('{{ $acItem['reg'] }}')"
                        @endif
                        class="cbm-cal-tag {{ $isDone ? 'is-done' : 'is-pending' }} {{ $isManual ? 'is-manual' : '' }}"
                        style="{{ $editManual ? 'cursor:grab;' : 'cursor:pointer;' }} display:inline-flex; align-items:center; gap:0.25rem;"
                        title="{{ $acItem['reg'] }} &bull; {{ $isDone ? 'Sudah disurvei (CLOSED '.$acItem['doneDate'].') - Klik untuk lihat detail' : 'Belum disurvei (Plan)' }}{{ $isManual ? ' (Jadwal Manual)' : '' }}{{ $editManual ? ' - Drag untuk memindahkan atau swap' : '' }}">
                        <span>{{ $acItem['reg'] }}</span>
                        @if($editManual && $isManual)
                        <span wire:click.stop="removeAircraftFromDate('{{ $acItem['reg'] }}', '{{ $day['date'] }}')"
                              style="cursor:pointer; font-size:0.75rem; line-height:1; opacity:0.8; font-weight:900; margin-left:0.15rem; color:#ffffff;"
                              title="Hapus jadwal manual pesawat ini">
                            &times;
                        </span>
                        @endif
                    </span>
                    @empty
                    <span style="font-size:0.72rem; color:var(--cbm-text-muted); opacity:0.4;">-</span>
                    @endforelse
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- TAB 5: FINDINGS (A/C FINDING & ITEM FINDINGS)                            --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'findings' && $acFindingData && $itemFindingData)
    @php
        $fdSummary = $findingsSubTab === 'item' ? $itemFindingData['summary'] : $acFindingData['summary'];
    @endphp
    <div class="cbm-tab-pane-animated" x-data="{ fdPhoto: null }" @keydown.escape.window="fdPhoto = null">
        {{-- Sub-Tab Toggle & Summary KPIs --}}
        <div class="cbm-panel-card" style="margin-bottom:1.25rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
                <div>
                    <div style="font-size:0.98rem; font-weight:800; color:var(--cbm-text);">
                        {{ $findingsSubTab === 'item' ? 'Item Findings (24 Categories)' : 'A/C Findings by Area' }}
                    </div>
                    <div style="font-size:0.74rem; color:var(--cbm-text-muted);">
                        Click OPEN/CLOSED status badge to toggle directly (recalculates inspection score automatically).
                    </div>
                </div>
                <div class="cbm-pill-toggle">
                    <button type="button" wire:click="setFindingsSubTab('ac')" class="cbm-pill-toggle-btn {{ $findingsSubTab === 'ac' ? 'is-active' : '' }}">A/C Finding</button>
                    <button type="button" wire:click="setFindingsSubTab('item')" class="cbm-pill-toggle-btn {{ $findingsSubTab === 'item' ? 'is-active' : '' }}">Item Findings</button>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:0.75rem;">
                <div class="cbm-sub-card" style="padding:0.85rem; text-align:center;">
                    <div style="font-size:1.5rem; font-weight:800; color:var(--cbm-blue);">{{ $fdSummary['total'] }}</div>
                    <div style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase;">Total Finding</div>
                </div>
                <div class="cbm-sub-card" style="padding:0.85rem; text-align:center;">
                    <div style="font-size:1.5rem; font-weight:800; color:#ef4444;">{{ $fdSummary['open'] }}</div>
                    <div style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase;">Open</div>
                </div>
                <div class="cbm-sub-card" style="padding:0.85rem; text-align:center;">
                    <div style="font-size:1.5rem; font-weight:800; color:#10b981;">{{ $fdSummary['closed'] }}</div>
                    <div style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase;">Closed</div>
                </div>
                <div class="cbm-sub-card" style="padding:0.85rem; text-align:center;">
                    <div style="font-size:1.5rem; font-weight:800; color:var(--cbm-text);">{{ $fdSummary['closed_pct'] }}%</div>
                    <div style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase;">% Closed</div>
                </div>
            </div>
        </div>

        @if($findingsSubTab === 'ac')
            {{-- A/C Finding Area Cards --}}
            <div class="cbm-panel-card" style="margin-bottom:1.25rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:0.85rem;">
                    <div style="font-size:0.88rem; font-weight:800; color:var(--cbm-text);">Finding Dashboard per Area</div>
                    <div class="cbm-aoc-switcher" style="margin-bottom:0;">
                        <button type="button" wire:click="$set('findingAoc', '')" class="cbm-aoc-btn {{ $findingAoc === '' ? 'is-active' : '' }}" style="{{ $findingAoc === '' ? 'background:rgba(2,132,199,0.2); border-color:#0284c7; color:var(--cbm-text);' : '' }}">All AOC</button>
                        @foreach(['LION AIR', 'BATIK AIR', 'SUPER AIR JET', 'WINGS AIR'] as $fAoc)
                            <button type="button" wire:click="$set('findingAoc', '{{ $fAoc }}')" class="cbm-aoc-btn {{ $findingAoc === $fAoc ? 'is-active' : '' }}" style="{{ $findingAoc === $fAoc ? 'background:rgba(2,132,199,0.2); border-color:#0284c7; color:var(--cbm-text);' : '' }}">{{ $fAoc }}</button>
                        @endforeach
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:0.65rem;">
                    @foreach($acFindingData['area_boxes'] as $box)
                    @php $isSelectedBox = ($findingArea === $box['key'] && $box['key'] !== ''); @endphp
                    <button type="button"
                            wire:click="selectFindingArea('{{ $box['key'] }}')"
                            class="cbm-sub-card"
                            style="text-align:left; padding:0.75rem 0.85rem; cursor:pointer; {{ $box['is_total'] ? 'border-color:rgba(2,132,199,0.5); background:rgba(2,132,199,0.12);' : ($isSelectedBox ? 'border-color:#f59e0b; box-shadow:0 0 0 1px #f59e0b;' : '') }}">
                        <div style="font-size:0.68rem; font-weight:800; color:var(--cbm-text-muted); margin-bottom:0.25rem;">{{ $box['label'] }}</div>
                        <div style="font-size:1.45rem; font-weight:800; color:var(--cbm-text); line-height:1.1;">{{ $box['count'] }}</div>
                        <div style="font-size:0.65rem; color:var(--cbm-text-muted); margin-top:0.3rem;">CML {{ $box['cml'] }} &bull; NSRDI {{ $box['nsrdi'] }} &bull; Add {{ $box['additional'] }}</div>
                    </button>
                    @endforeach
                </div>
            </div>

            {{-- A/C Finding Table --}}
            @php
                $fdPerPage = 25;
                $fdTotal = count($acFindingData['items']);
                $fdLastPage = max(1, (int) ceil($fdTotal / $fdPerPage));
                $fdCurPage = min(max(1, $findingPage), $fdLastPage);
                $fdSlice = array_slice($acFindingData['items'], ($fdCurPage - 1) * $fdPerPage, $fdPerPage);
            @endphp
            <div class="cbm-panel-card">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:0.85rem;">
                    <div style="font-size:0.88rem; font-weight:800; color:var(--cbm-text);">
                        Findings List <span style="font-weight:600; color:var(--cbm-text-muted);">({{ $fdTotal }}{{ $findingArea ? ' &bull; '.$findingArea : '' }})</span>
                    </div>
                    <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                        <select wire:model.live="findingStatus" class="cbm-select-control">
                            <option value="">All Status</option>
                            <option value="Open">OPEN</option>
                            <option value="Closed">CLOSED</option>
                        </select>
                        <input type="text" wire:model.live.debounce.300ms="findingSearch" placeholder="Search reg, doc, desc, surveyor..." class="cbm-input-control" style="min-width:240px;">
                    </div>
                </div>
                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse; font-size:0.76rem; text-align:left; min-width:980px;">
                        <thead>
                            <tr style="border-bottom:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); font-size:0.68rem; text-transform:uppercase;">
                                <th style="padding:0.5rem;">Date</th>
                                <th style="padding:0.5rem;">A/C Reg</th>
                                <th style="padding:0.5rem;">AOC</th>
                                <th style="padding:0.5rem;">Area</th>
                                <th style="padding:0.5rem;">Type</th>
                                <th style="padding:0.5rem;">No. Doc</th>
                                <th style="padding:0.5rem;">Surveyor</th>
                                <th style="padding:0.5rem;">Description</th>
                                <th style="padding:0.5rem; text-align:center;">Photo</th>
                                <th style="padding:0.5rem; text-align:center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($fdSlice as $fdRow)
                            <tr wire:key="ac-finding-{{ $fdRow['defect_id'] }}" class="cbm-table-row">
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap; color:var(--cbm-text-muted);">{{ $fdRow['date'] }}</td>
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap;">
                                    <button type="button" wire:click="openDetail({{ $fdRow['inspection_id'] }})" style="background:none; border:none; padding:0; color:#38bdf8; font-weight:800; cursor:pointer; text-decoration:underline;">{{ $fdRow['ac_reg'] }}</button>
                                </td>
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap; color:var(--cbm-text-muted);">{{ $fdRow['aoc'] }}</td>
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap; font-weight:700;">{{ $fdRow['area'] }}</td>
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap;">
                                    <span style="font-size:0.66rem; font-weight:700; padding:0.12rem 0.4rem; border-radius:4px; background:var(--cbm-input-bg); border:1px solid var(--cbm-card-border);">{{ $fdRow['doc_type'] }}</span>
                                </td>
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap; font-weight:600;">{{ $fdRow['no_doc'] ?: '-' }}</td>
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap;">{{ $fdRow['surveyor'] ?: '-' }}</td>
                                <td style="padding:0.45rem 0.5rem; max-width:340px; line-height:1.35;">{{ $fdRow['description'] ?: '-' }}</td>
                                <td style="padding:0.45rem 0.5rem; text-align:center; white-space:nowrap;">
                                    @if(count($fdRow['photos']) > 0)
                                        <button type="button" @click="fdPhoto = {{ \Illuminate\Support\Js::from(['url' => $fdRow['photos'][0]['url'], 'title' => $fdRow['ac_reg'].' - '.$fdRow['area'], 'drive' => $fdRow['photos'][0]['drive_url']]) }}" style="background:none; border:none; padding:0; color:#38bdf8; font-weight:700; cursor:pointer; text-decoration:underline;">{{ count($fdRow['photos']) }} Foto</button>
                                    @else
                                        <span style="color:var(--cbm-text-muted);">-</span>
                                    @endif
                                </td>
                                <td style="padding:0.45rem 0.5rem; text-align:center; white-space:nowrap;">
                                    @if($canWrite)
                                        <button type="button" wire:click="toggleDefectStatus({{ $fdRow['defect_id'] }})" title="Click to toggle OPEN / CLOSED" style="border:none; cursor:pointer; font-size:0.66rem; font-weight:800; padding:0.18rem 0.55rem; border-radius:4px; background:{{ $fdRow['status'] === 'Closed' ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.2)' }}; color:{{ $fdRow['status'] === 'Closed' ? '#10b981' : '#ef4444' }};">
                                            {{ strtoupper($fdRow['status']) }}
                                        </button>
                                    @else
                                        <span style="font-size:0.66rem; font-weight:800; padding:0.18rem 0.55rem; border-radius:4px; background:{{ $fdRow['status'] === 'Closed' ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.2)' }}; color:{{ $fdRow['status'] === 'Closed' ? '#10b981' : '#ef4444' }};">
                                            {{ strtoupper($fdRow['status']) }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="10" style="padding:1.5rem; text-align:center; color:var(--cbm-text-muted);">No findings match the current filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($fdLastPage > 1)
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:0.85rem; font-size:0.75rem; color:var(--cbm-text-muted);">
                    <span>Page {{ $fdCurPage }} of {{ $fdLastPage }} ({{ $fdTotal }} items)</span>
                    <div style="display:flex; gap:0.4rem;">
                        <button type="button" wire:click="$set('findingPage', {{ max(1, $fdCurPage - 1) }})" @disabled($fdCurPage <= 1) class="mod-btn-outline" style="padding:0.25rem 0.65rem; font-size:0.72rem;">Prev</button>
                        <button type="button" wire:click="$set('findingPage', {{ min($fdLastPage, $fdCurPage + 1) }})" @disabled($fdCurPage >= $fdLastPage) class="mod-btn-outline" style="padding:0.25rem 0.65rem; font-size:0.72rem;">Next</button>
                    </div>
                </div>
                @endif
            </div>
        @else
            {{-- Item Findings Sub-Tab --}}
            <div class="cbm-panel-card" style="margin-bottom:1.25rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.65rem; margin-bottom:0.9rem;">
                    <div class="cbm-pill-toggle">
                        <button type="button" wire:click="setItemPreset('a')" class="cbm-pill-toggle-btn {{ $itemPreset === 'a' ? 'is-active' : '' }}">All</button>
                        <button type="button" wire:click="setItemPreset('m')" class="cbm-pill-toggle-btn {{ $itemPreset === 'm' ? 'is-active' : '' }}">This Month</button>
                        <button type="button" wire:click="setItemPreset('w')" class="cbm-pill-toggle-btn {{ $itemPreset === 'w' ? 'is-active' : '' }}">This Week</button>
                    </div>
                    <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                        <input type="date" wire:model.live="itemDateFrom" class="cbm-input-control">
                        <input type="date" wire:model.live="itemDateTo" class="cbm-input-control">
                        <select wire:model.live="itemAoc" class="cbm-select-control">
                            <option value="">All AOC</option>
                            <option value="LION AIR">LION AIR</option>
                            <option value="BATIK AIR">BATIK AIR</option>
                            <option value="SUPER AIR JET">SUPER AIR JET</option>
                            <option value="WINGS AIR">WINGS AIR</option>
                        </select>
                        <select wire:model.live="itemStatus" class="cbm-select-control">
                            <option value="">All Status</option>
                            <option value="Open">OPEN</option>
                            <option value="Closed">CLOSED</option>
                        </select>
                        <select wire:model.live="itemSurveyor" class="cbm-select-control">
                            <option value="">All Surveyors</option>
                            @foreach($itemFindingData['surveyors'] as $svName)
                                <option value="{{ $svName }}">{{ $svName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(170px, 1fr)); gap:0.55rem;">
                    <button type="button" wire:click="selectItemCategory('')" class="cbm-sub-card" style="text-align:left; padding:0.65rem 0.75rem; cursor:pointer; border-color:rgba(2,132,199,0.5); background:rgba(2,132,199,0.12);">
                        <div style="font-size:0.63rem; font-weight:800; color:var(--cbm-text-muted);">ALL CATEGORIES</div>
                        <div style="font-size:1.3rem; font-weight:800; color:var(--cbm-text);">{{ $itemFindingData['grand_total'] }}</div>
                        <div style="font-size:0.64rem; color:var(--cbm-text-muted);">Open {{ $itemFindingData['total_open'] }} &bull; Closed {{ $itemFindingData['total_closed'] }}</div>
                    </button>
                    @foreach($itemFindingData['category_boxes'] as $catBox)
                    <button type="button" wire:click="selectItemCategory('{{ $catBox['name'] }}')" class="cbm-sub-card" style="text-align:left; padding:0.65rem 0.75rem; cursor:pointer; {{ $itemCategory === $catBox['name'] ? 'border-color:#f59e0b; box-shadow:0 0 0 1px #f59e0b;' : '' }}">
                        <div style="font-size:0.63rem; font-weight:800; color:var(--cbm-text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="{{ $catBox['name'] }}">{{ $catBox['name'] }}</div>
                        <div style="font-size:1.3rem; font-weight:800; color:var(--cbm-text);">{{ $catBox['total'] }}</div>
                        <div style="font-size:0.64rem; color:var(--cbm-text-muted);">Open {{ $catBox['open'] }} &bull; Closed {{ $catBox['closed'] }}</div>
                    </button>
                    @endforeach
                </div>
            </div>

            {{-- Summary Matrix Table (Description Part x AOC) --}}
            <div class="cbm-panel-card" style="margin-bottom:1.25rem;">
                <div style="font-size:0.88rem; font-weight:800; color:var(--cbm-text); margin-bottom:0.75rem;">
                    Summary Finding Self Audit Cabin Maintenance
                    <span style="font-weight:500; font-size:0.72rem; color:var(--cbm-text-muted);"> — Click a row to filter findings list below</span>
                </div>
                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse; font-size:0.76rem; text-align:center;">
                        <thead>
                            <tr style="border-bottom:1px solid var(--cbm-card-border); background:var(--cbm-input-bg); color:var(--cbm-text);">
                                <th rowspan="2" style="padding:0.5rem 0.75rem; text-align:left; min-width:260px;">DESCRIPTION PART</th>
                                <th colspan="4" style="padding:0.35rem; border-bottom:1px solid var(--cbm-card-border);">AOC</th>
                                <th rowspan="2" style="padding:0.5rem 0.75rem;">GRAND TOTAL</th>
                            </tr>
                            <tr style="border-bottom:1px solid var(--cbm-card-border); background:var(--cbm-input-bg); color:var(--cbm-text-muted); font-size:0.7rem;">
                                <th style="padding:0.35rem;">JT</th>
                                <th style="padding:0.35rem;">ID</th>
                                <th style="padding:0.35rem;">IU</th>
                                <th style="padding:0.35rem;">IW</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($itemFindingData['matrix'] as $mRow)
                            <tr wire:click="selectItemCategory('{{ $mRow['name'] }}')" class="cbm-table-row cbm-clickable-row" style="{{ $itemCategory === $mRow['name'] ? 'background:rgba(2,132,199,0.16);' : '' }}">
                                <td style="padding:0.4rem 0.75rem; text-align:left; font-weight:700;">{{ $mRow['name'] }}</td>
                                <td style="padding:0.4rem; color:{{ $mRow['JT'] > 0 ? 'var(--cbm-text)' : 'var(--cbm-text-muted)' }}; font-weight:{{ $mRow['JT'] > 0 ? '700' : '400' }};">{{ $mRow['JT'] }}</td>
                                <td style="padding:0.4rem; color:{{ $mRow['ID'] > 0 ? 'var(--cbm-text)' : 'var(--cbm-text-muted)' }}; font-weight:{{ $mRow['ID'] > 0 ? '700' : '400' }};">{{ $mRow['ID'] }}</td>
                                <td style="padding:0.4rem; color:{{ $mRow['IU'] > 0 ? 'var(--cbm-text)' : 'var(--cbm-text-muted)' }}; font-weight:{{ $mRow['IU'] > 0 ? '700' : '400' }};">{{ $mRow['IU'] }}</td>
                                <td style="padding:0.4rem; color:{{ $mRow['IW'] > 0 ? 'var(--cbm-text)' : 'var(--cbm-text-muted)' }}; font-weight:{{ $mRow['IW'] > 0 ? '700' : '400' }};">{{ $mRow['IW'] }}</td>
                                <td style="padding:0.4rem; font-weight:800; color:var(--cbm-blue);">{{ $mRow['total'] }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="border-top:2px solid var(--cbm-card-border); background:var(--cbm-input-bg); font-weight:800;">
                                <td style="padding:0.5rem 0.75rem; text-align:left;">GRAND TOTAL</td>
                                <td style="padding:0.5rem;">{{ $itemFindingData['col_totals']['JT'] }}</td>
                                <td style="padding:0.5rem;">{{ $itemFindingData['col_totals']['ID'] }}</td>
                                <td style="padding:0.5rem;">{{ $itemFindingData['col_totals']['IU'] }}</td>
                                <td style="padding:0.5rem;">{{ $itemFindingData['col_totals']['IW'] }}</td>
                                <td style="padding:0.5rem; color:var(--cbm-blue);">{{ $itemFindingData['grand_total'] }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Filtered Item Findings List --}}
            @php
                $itPerPage = 30;
                $itTotal = count($itemFindingData['items']);
                $itLastPage = max(1, (int) ceil($itTotal / $itPerPage));
                $itCurPage = min(max(1, $itemPage), $itLastPage);
                $itSlice = array_slice($itemFindingData['items'], ($itCurPage - 1) * $itPerPage, $itPerPage);
            @endphp
            <div class="cbm-panel-card">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:0.85rem;">
                    <div style="font-size:0.88rem; font-weight:800; color:var(--cbm-text);">
                        Findings by Category <span style="font-weight:600; color:var(--cbm-text-muted);">({{ $itTotal }}{{ $itemCategory ? ' &bull; '.$itemCategory : '' }})</span>
                    </div>
                    <input type="text" wire:model.live.debounce.300ms="itemSearch" placeholder="Search reg, doc, desc, surveyor..." class="cbm-input-control" style="min-width:240px;">
                </div>
                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse; font-size:0.75rem; text-align:left; min-width:960px;">
                        <thead>
                            <tr style="border-bottom:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); font-size:0.68rem; text-transform:uppercase;">
                                <th style="padding:0.5rem;">Category</th>
                                <th style="padding:0.5rem;">Date</th>
                                <th style="padding:0.5rem;">A/C Reg</th>
                                <th style="padding:0.5rem;">AOC</th>
                                <th style="padding:0.5rem;">Surveyor</th>
                                <th style="padding:0.5rem;">Description</th>
                                <th style="padding:0.5rem; text-align:center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($itSlice as $itRow)
                            <tr wire:key="item-finding-{{ $itRow['defect_id'] }}" class="cbm-table-row">
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap; font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted);">{{ $itRow['item_category'] }}</td>
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap;">{{ $itRow['date'] }}</td>
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap;">
                                    <button type="button" wire:click="openDetail({{ $itRow['inspection_id'] }})" style="background:none; border:none; padding:0; color:#38bdf8; font-weight:800; cursor:pointer; text-decoration:underline;">{{ $itRow['ac_reg'] }}</button>
                                </td>
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap;">{{ $itRow['aoc_code'] }}</td>
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap;">{{ $itRow['surveyor'] ?: '-' }}</td>
                                <td style="padding:0.45rem 0.5rem; max-width:360px;">{{ $itRow['description'] ?: '-' }}</td>
                                <td style="padding:0.45rem 0.5rem; text-align:center; white-space:nowrap;">
                                    @if($canWrite)
                                        <button type="button" wire:click="toggleDefectStatus({{ $itRow['defect_id'] }})" style="border:none; cursor:pointer; font-size:0.66rem; font-weight:800; padding:0.18rem 0.55rem; border-radius:4px; background:{{ $itRow['status'] === 'Closed' ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.2)' }}; color:{{ $itRow['status'] === 'Closed' ? '#10b981' : '#ef4444' }};">
                                            {{ strtoupper($itRow['status']) }}
                                        </button>
                                    @else
                                        <span style="font-size:0.66rem; font-weight:800; padding:0.18rem 0.55rem; border-radius:4px; background:{{ $itRow['status'] === 'Closed' ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.2)' }}; color:{{ $itRow['status'] === 'Closed' ? '#10b981' : '#ef4444' }};">
                                            {{ strtoupper($itRow['status']) }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="7" style="padding:1.5rem; text-align:center; color:var(--cbm-text-muted);">No findings match the current filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($itLastPage > 1)
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:0.85rem; font-size:0.75rem; color:var(--cbm-text-muted);">
                    <span>Page {{ $itCurPage }} of {{ $itLastPage }} ({{ $itTotal }} items)</span>
                    <div style="display:flex; gap:0.4rem;">
                        <button type="button" wire:click="$set('itemPage', {{ max(1, $itCurPage - 1) }})" @disabled($itCurPage <= 1) class="mod-btn-outline" style="padding:0.25rem 0.65rem; font-size:0.72rem;">Prev</button>
                        <button type="button" wire:click="$set('itemPage', {{ min($itLastPage, $itCurPage + 1) }})" @disabled($itCurPage >= $itLastPage) class="mod-btn-outline" style="padding:0.25rem 0.65rem; font-size:0.72rem;">Next</button>
                    </div>
                </div>
                @endif
            </div>
        @endif

        {{-- Photo Preview Lightbox inside Findings tab --}}
        <div x-show="fdPhoto" x-cloak x-transition.opacity @click.self="fdPhoto = null"
             style="position:fixed; inset:0; z-index:10002; background:rgba(4,8,20,.85); display:flex; align-items:center; justify-content:center; padding:1.5rem;">
            <div style="max-width:min(900px, 100%); max-height:100%; display:flex; flex-direction:column; gap:0.6rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:1rem; color:#fff; font-size:0.85rem; font-weight:700;">
                    <span x-text="fdPhoto?.title"></span>
                    <span style="display:flex; align-items:center; gap:0.9rem;">
                        <a x-show="fdPhoto?.drive" :href="fdPhoto?.drive" target="_blank" rel="noopener" style="color:#38bdf8; font-size:0.78rem; text-decoration:underline;">Buka di Google Drive</a>
                        <button type="button" @click="fdPhoto = null" title="Close" style="background:none; border:none; color:#fff; cursor:pointer; display:inline-flex; align-items:center;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </span>
                </div>
                <img :src="fdPhoto?.url" :alt="fdPhoto?.title" style="max-width:100%; max-height:calc(100vh - 7rem); object-fit:contain; border-radius:0.5rem; background:#17161B;">
            </div>
        </div>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- TAB 6: ICT FINDINGS DATABASE & ACSC CROSS-CHECK                          --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'ict')
    <div class="cbm-tab-pane-animated">
        {{-- Sub-Tab Toggle --}}
        <div class="cbm-panel-card" style="padding:0.8rem 1.15rem; margin-bottom:1.15rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
            <div style="font-size:0.88rem; font-weight:800; color:var(--cbm-text);">
                ICT Findings Integration
            </div>
            <div class="cbm-pill-toggle">
                <button type="button" wire:click="setIctSubTab('database')" class="cbm-pill-toggle-btn {{ $ictSubTab === 'database' ? 'is-active' : '' }}">ICT Database — CBM</button>
                <button type="button" wire:click="setIctSubTab('reconcile')" class="cbm-pill-toggle-btn {{ $ictSubTab === 'reconcile' ? 'is-active' : '' }}">ACSC vs ICT Cross-Check</button>
            </div>
        </div>

        @if($ictSubTab === 'database')
        {{-- Stats Bar --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
            <div class="cbm-card cbm-stat-card-blue" style="padding: 1.15rem;">
                <div class="stat-label">Total Fleet ICT Findings</div>
                <div class="stat-value">{{ $ictStats['total'] }}</div>
                <div class="stat-sub">Self Audit, PI &amp; QAA</div>
            </div>

            <div class="cbm-card {{ $ictStats['open_ict'] > 0 ? 'cbm-stat-card-amber' : 'cbm-stat-card-green' }}" style="padding: 1.15rem;">
                <div class="stat-label">Open ICT Status</div>
                <div class="stat-value">{{ $ictStats['open_ict'] }}</div>
                <div class="stat-sub">Awaiting Follow-Up Document</div>
            </div>

            <div class="cbm-card {{ $ictStats['physically_open'] > 0 ? 'cbm-stat-card-red' : 'cbm-stat-card-green' }}" style="padding: 1.15rem;">
                <div class="stat-label">Physically Open on Fleet</div>
                <div class="stat-value">{{ $ictStats['physically_open'] }}</div>
                <div class="stat-sub">Penalizing Aircraft Score Rate</div>
            </div>

            <div class="cbm-card cbm-stat-card-green" style="padding: 1.15rem;">
                <div class="stat-label">Closed &amp; Cleared</div>
                <div class="stat-value">{{ $ictStats['closed_resolved'] }}</div>
                <div class="stat-sub">Docs Closed in Daily Report</div>
            </div>
        </div>

        {{-- Main Table Panel --}}
        <div class="mod-card mod-card-accent-purple">
            <div class="mod-toolbar" style="padding: 0.85rem 1.25rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; width:100%;">
                    <div style="display:flex; gap:0.65rem; flex-wrap:wrap; align-items:center; flex: 1 1 auto;">
                        <input type="text"
                               wire:model.live.debounce.300ms="ictSearch"
                               placeholder="Search AC Reg, Finding No, Description, No Doc..."
                               class="cbm-input-control"
                               style="min-width: 250px; flex: 1 1 200px;">

                        <select wire:model.live="ictCategory" class="cbm-select-control" style="min-width: 130px;">
                            <option value="">All Categories</option>
                            <option value="SELF_AUDIT">Self Audit</option>
                            <option value="PI">PI</option>
                            <option value="QAA">QAA</option>
                        </select>

                        <select wire:model.live="ictOperator" class="cbm-select-control" style="min-width: 130px;">
                            <option value="">All Operators</option>
                            @foreach(\App\Models\Aoc::activeOptions() as $aocCode => $aocName)
                                <option value="{{ $aocCode }}">{{ $aocName }} ({{ $aocCode }})</option>
                            @endforeach
                        </select>

                        <select wire:model.live="ictPhysicalStatus" class="cbm-select-control" style="min-width: 150px;">
                            <option value="">All Physical Status</option>
                            <option value="Open">Physically Open — -2 Score</option>
                            <option value="Closed">Resolved — Clean</option>
                        </select>

                        @if($ictSearch || $ictCategory || $ictOperator || $ictPhysicalStatus)
                        <button type="button" wire:click="resetIctFilters" class="mod-btn-outline" style="padding:0.45rem 0.75rem; font-size:0.75rem;">
                            Reset
                        </button>
                        @endif
                    </div>

                    <div style="display:flex; gap:0.5rem; align-items:center;">
                        <button type="button"
                                wire:click="syncIctDocs"
                                class="mod-btn-outline"
                                wire:loading.attr="disabled"
                                title="Sync CML & NSRDI documents">
                            <span wire:loading.remove wire:target="syncIctDocs">Sync Docs</span>
                            <span wire:loading wire:target="syncIctDocs"><span class="cbm-spinner"></span> Syncing...</span>
                        </button>
                        <a href="{{ route('modules.inspection.ict-findings') }}"
                           class="mod-btn-primary"
                           style="text-decoration: none;">
                            Full Database &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th style="width:3rem;">NO</th>
                            <th>DATE</th>
                            <th>NO. FINDING</th>
                            <th>CAT</th>
                            <th>OPERATOR</th>
                            <th>A/C REG</th>
                            <th>DEFECT DESCRIPTION</th>
                            <th>ICT STATUS</th>
                            <th>PEAK DOC — CML / NSRDI</th>
                            <th>IMPACT ON A/C</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($ictList)
                            @forelse($ictList as $index => $ict)
                            <tr wire:key="acsc-ict-{{ $ict->id }}">
                                <td>{{ $ictList->firstItem() + $index }}</td>
                                <td style="white-space:nowrap;">{{ $ict->date ? \Carbon\Carbon::parse($ict->date)->format('d M Y') : '-' }}</td>
                                <td style="font-weight:700; white-space:nowrap;">{{ $ict->no_finding }}</td>
                                <td>
                                    <span style="font-size:0.7rem; font-weight:800; padding:0.15rem 0.45rem; border-radius:4px; border:1px solid rgba(148,163,200,0.25); background:var(--cbm-input-bg);">
                                        {{ $ict->category }}
                                    </span>
                                </td>
                                <td>{{ $ict->operator ?: '-' }}</td>
                                <td>
                                    <button type="button"
                                            wire:click="openDetailByReg('{{ $ict->aircraft_registration }}')"
                                            class="mod-aircraft-name"
                                            style="background:none; border:none; padding:0; cursor:pointer; color:#0284c7; font-weight:800; text-decoration:underline;"
                                            title="View Inspection Detail for {{ $ict->aircraft_registration }}">
                                        {{ $ict->aircraft_registration }}
                                    </button>
                                </td>
                                <td style="max-width:320px; white-space:normal; font-size:0.8rem;">
                                    {{ $ict->defect_description ?: '-' }}
                                </td>
                                <td style="white-space:nowrap;">
                                    @if(($ict->status ?? 'Open') === 'Closed')
                                        <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Closed</span>
                                    @else
                                        <span class="mod-badge-open"><span class="mod-badge-dot" style="background:#f87171;"></span>Open</span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    @if($ict->no_doc)
                                        <div class="mod-aircraft-name" style="font-size:0.8rem;">
                                            {{ $ict->doc_source }}: {{ $ict->no_doc }}
                                        </div>
                                        <div style="font-size:.7rem; color:var(--cbm-text-muted);">
                                            Doc Status: {{ $ict->doc_status ?: 'Open' }}
                                            @if($ict->defer) &bull; Defer: {{ $ict->defer }} @endif
                                        </div>
                                    @else
                                        <span style="color:var(--cbm-text-muted); font-size:0.75rem;">None</span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    @if($ict->isPhysicallyOpenOnAircraft())
                                        <span class="mod-badge-open" style="border-color:rgba(239,68,68,0.4); font-size:0.7rem;">
                                            <span class="mod-badge-dot" style="background:#f87171;"></span>Penalizing (-2.0)
                                        </span>
                                    @else
                                        <span class="mod-badge-closed" style="border-color:rgba(16,185,129,0.4); font-size:0.7rem;">
                                            <span class="mod-badge-dot" style="background:#34d399;"></span>Cleared (0.0)
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="10">
                                    <div class="mod-empty">
                                        <div class="mod-empty-title">No ICT findings matching filter</div>
                                        <div class="mod-empty-sub">Adjust your search or category filter above.</div>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        @endif
                    </tbody>
                </table>
            </div>

            @if($ictList && $ictList->hasPages())
                <div class="mod-pagination">{{ $ictList->links('pagination::tailwind') }}</div>
            @endif
        </div>
        @else
        {{-- ACSC vs ICT Cross-Check (Reconciliation) Sub-Tab --}}
        <div class="cbm-panel-card" style="margin-bottom:1.15rem;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem;">
                <div>
                    <div style="font-size:0.95rem; font-weight:800; color:var(--cbm-text);">ACSC vs ICT Cross-Check</div>
                    <div style="font-size:0.74rem; color:var(--cbm-text-muted); margin-top:0.2rem;">
                        Matches ACSC findings against CBM ICT Findings (exact + Dice similarity &ge; 60%) and optionally imports Apps Script FINDING_MONITOR Excel files.
                    </div>
                </div>
                @if($canWrite)
                <div style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
                    <input type="file" wire:model="ictUploadFile" accept=".xlsx,.xls" style="font-size:0.72rem; color:var(--cbm-text-muted); max-width:210px;">
                    <button type="button" wire:click="uploadIctMonitorExcel" wire:loading.attr="disabled" class="mod-btn-primary" style="padding:0.4rem 0.85rem; font-size:0.76rem;" @disabled(!$ictUploadFile)>
                        <span wire:loading.remove wire:target="uploadIctMonitorExcel">Upload &amp; Compare</span>
                        <span wire:loading wire:target="uploadIctMonitorExcel">Processing...</span>
                    </button>
                    <button type="button" wire:click="batchCloseFromIct" wire:loading.attr="disabled" class="mod-btn-outline" style="padding:0.4rem 0.85rem; font-size:0.76rem; color:#10b981; border-color:rgba(16,185,129,0.45);">
                        Sync Closed from ICT
                    </button>
                </div>
                @endif
            </div>
        </div>

        @if(!$reconcileData || !empty($reconcileData['empty']))
            <div class="cbm-panel-card" style="text-align:center; padding:2rem; color:var(--cbm-text-muted);">
                No ICT Findings stored in CBM yet. Upload a FINDING_MONITOR Excel file above or import via the ICT Findings module.
            </div>
        @else
            @php
                $rc = $reconcileData['counts'];
                $rcTot = max(1, $rc['total']);
                $rcPct = fn (int $n): float => round(($n / $rcTot) * 100, 1);
            @endphp
            <div class="cbm-panel-card" style="margin-bottom:1.15rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.65rem; margin-bottom:0.9rem;">
                    <div class="cbm-pill-toggle">
                        <button type="button" wire:click="setRecPreset('m')" class="cbm-pill-toggle-btn {{ $recPreset === 'm' ? 'is-active' : '' }}">This Month</button>
                        <button type="button" wire:click="setRecPreset('q')" class="cbm-pill-toggle-btn {{ $recPreset === 'q' ? 'is-active' : '' }}">This Quarter</button>
                        <button type="button" wire:click="setRecPreset('y')" class="cbm-pill-toggle-btn {{ $recPreset === 'y' ? 'is-active' : '' }}">This Year</button>
                        <button type="button" wire:click="setRecPreset('a')" class="cbm-pill-toggle-btn {{ $recPreset === 'a' ? 'is-active' : '' }}">All</button>
                    </div>
                    <div style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
                        <input type="date" wire:model.live="recDateFrom" class="cbm-input-control">
                        <input type="date" wire:model.live="recDateTo" class="cbm-input-control">
                        <span style="font-size:0.72rem; color:var(--cbm-text-muted);">
                            ICT rows: <strong>{{ $reconcileData['ict_info']['rows'] }}</strong> ({{ $reconcileData['ict_info']['from'] }} .. {{ $reconcileData['ict_info']['to'] }})
                        </span>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(175px, 1fr)); gap:0.7rem;">
                    <button type="button" wire:click="selectRecStatus('')" class="cbm-sub-card" style="text-align:left; padding:0.75rem 0.85rem; cursor:pointer; border-color:rgba(2,132,199,0.5); background:rgba(2,132,199,0.12);">
                        <div style="font-size:0.65rem; font-weight:800; color:var(--cbm-text-muted);">TOTAL ACSC FINDINGS</div>
                        <div style="font-size:1.4rem; font-weight:800; color:var(--cbm-text);">{{ $rc['total'] }}</div>
                        <div style="font-size:0.65rem; color:var(--cbm-text-muted);">ICT Open {{ $rc['ict_open'] }} &bull; Closed {{ $rc['ict_closed'] }}</div>
                    </button>
                    <button type="button" wire:click="selectRecStatus('done')" class="cbm-sub-card" style="text-align:left; padding:0.75rem 0.85rem; cursor:pointer; {{ $recStatusFilter === 'done' ? 'border-color:#10b981; box-shadow:0 0 0 1px #10b981;' : '' }}">
                        <div style="font-size:0.65rem; font-weight:800; color:var(--cbm-text-muted);">MATCHED IN ICT</div>
                        <div style="font-size:1.4rem; font-weight:800; color:#10b981;">{{ $rc['done'] }} <span style="font-size:0.78rem; color:var(--cbm-text-muted);">{{ $rcPct($rc['done']) }}%</span></div>
                        <div style="font-size:0.65rem; color:var(--cbm-text-muted);">Exact match found</div>
                    </button>
                    <button type="button" wire:click="selectRecStatus('similar')" class="cbm-sub-card" style="text-align:left; padding:0.75rem 0.85rem; cursor:pointer; {{ $recStatusFilter === 'similar' ? 'border-color:#f59e0b; box-shadow:0 0 0 1px #f59e0b;' : '' }}">
                        <div style="font-size:0.65rem; font-weight:800; color:var(--cbm-text-muted);">SIMILAR (CHECK MANUAL)</div>
                        <div style="font-size:1.4rem; font-weight:800; color:#f59e0b;">{{ $rc['similar'] }} <span style="font-size:0.78rem; color:var(--cbm-text-muted);">{{ $rcPct($rc['similar']) }}%</span></div>
                        <div style="font-size:0.65rem; color:var(--cbm-text-muted);">Dice similarity &ge; 60%</div>
                    </button>
                    <button type="button" wire:click="selectRecStatus('missing')" class="cbm-sub-card" style="text-align:left; padding:0.75rem 0.85rem; cursor:pointer; {{ $recStatusFilter === 'missing' ? 'border-color:#ef4444; box-shadow:0 0 0 1px #ef4444;' : '' }}">
                        <div style="font-size:0.65rem; font-weight:800; color:var(--cbm-text-muted);">NOT YET IN ICT</div>
                        <div style="font-size:1.4rem; font-weight:800; color:#ef4444;">{{ $rc['missing'] }} <span style="font-size:0.78rem; color:var(--cbm-text-muted);">{{ $rcPct($rc['missing']) }}%</span></div>
                        <div style="font-size:0.65rem; color:var(--cbm-text-muted);">Needs upload to ICT</div>
                    </button>
                    <button type="button" wire:click="selectRecStatus('out')" class="cbm-sub-card" style="text-align:left; padding:0.75rem 0.85rem; cursor:pointer; {{ $recStatusFilter === 'out' ? 'border-color:#64748b; box-shadow:0 0 0 1px #64748b;' : '' }}">
                        <div style="font-size:0.65rem; font-weight:800; color:var(--cbm-text-muted);">OUTSIDE ICT PERIOD</div>
                        <div style="font-size:1.4rem; font-weight:800; color:var(--cbm-text-muted);">{{ $rc['out'] }} <span style="font-size:0.78rem;">{{ $rcPct($rc['out']) }}%</span></div>
                        <div style="font-size:0.65rem; color:var(--cbm-text-muted);">Outside ICT date range</div>
                    </button>
                </div>
            </div>

            @php
                $recFiltered = array_values(array_filter($reconcileData['items'], function (array $it) use ($recStatusFilter, $recIctStatusFilter, $recSearch): bool {
                    if ($recStatusFilter !== '' && $it['status'] !== $recStatusFilter) {
                        return false;
                    }
                    if ($recIctStatusFilter !== '' && ($it['ict']['status'] ?? '') !== $recIctStatusFilter) {
                        return false;
                    }
                    $q = strtoupper(trim($recSearch));
                    if ($q !== '') {
                        $hay = strtoupper($it['reg'].' '.$it['desc'].' '.$it['surveyor'].' '.$it['area'].' '.($it['ict']['finding_no'] ?? '').' '.($it['ict']['desc'] ?? ''));
                        if (! str_contains($hay, $q)) {
                            return false;
                        }
                    }

                    return true;
                }));
                $recOrder = ['missing' => 0, 'similar' => 1, 'done' => 2, 'out' => 3];
                usort($recFiltered, fn ($a, $b) => ($recOrder[$a['status']] <=> $recOrder[$b['status']]) ?: strcmp($b['date'], $a['date']));
                $recPerPage = 25;
                $recTotal = count($recFiltered);
                $recLastPage = max(1, (int) ceil($recTotal / $recPerPage));
                $recCurPage = min(max(1, $recPage), $recLastPage);
                $recSlice = array_slice($recFiltered, ($recCurPage - 1) * $recPerPage, $recPerPage);
            @endphp
            <div class="cbm-panel-card" style="margin-bottom:1.15rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:0.85rem;">
                    <div style="font-size:0.88rem; font-weight:800; color:var(--cbm-text);">Comparison Result ({{ $recTotal }})</div>
                    <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                        <select wire:model.live="recIctStatusFilter" class="cbm-select-control">
                            <option value="">All ICT Status</option>
                            <option value="OPEN">OPEN</option>
                            <option value="CLOSED">CLOSED</option>
                        </select>
                        <input type="text" wire:model.live.debounce.300ms="recSearch" placeholder="Search reg, desc, finding no..." class="cbm-input-control" style="min-width:220px;">
                    </div>
                </div>
                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse; font-size:0.74rem; text-align:left; min-width:1000px;">
                        <thead>
                            <tr style="border-bottom:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); font-size:0.68rem; text-transform:uppercase;">
                                <th style="padding:0.5rem;">Match Status</th>
                                <th style="padding:0.5rem;">Date</th>
                                <th style="padding:0.5rem;">A/C Reg</th>
                                <th style="padding:0.5rem;">Surveyor</th>
                                <th style="padding:0.5rem;">Finding — ACSC</th>
                                <th style="padding:0.5rem;">Finding — ICT</th>
                                <th style="padding:0.5rem;">ICT Info</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recSlice as $rItem)
                            @php
                                $badgeMap = [
                                    'done' => ['label' => 'Matched in ICT', 'bg' => 'rgba(16,185,129,0.2)', 'fg' => '#10b981'],
                                    'similar' => ['label' => 'Similar (Check)', 'bg' => 'rgba(245,158,11,0.2)', 'fg' => '#f59e0b'],
                                    'missing' => ['label' => 'Not Yet in ICT', 'bg' => 'rgba(239,68,68,0.2)', 'fg' => '#ef4444'],
                                    'out' => ['label' => 'Outside Period', 'bg' => 'rgba(100,116,139,0.2)', 'fg' => '#94a3b8'],
                                ];
                                $bm = $badgeMap[$rItem['status']] ?? $badgeMap['out'];
                            @endphp
                            <tr class="cbm-table-row">
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap;">
                                    <span style="font-size:0.65rem; font-weight:800; padding:0.15rem 0.45rem; border-radius:4px; background:{{ $bm['bg'] }}; color:{{ $bm['fg'] }};">{{ $bm['label'] }}</span>
                                    @if($rItem['score'] !== null)
                                        <div style="font-size:0.65rem; color:var(--cbm-text-muted); margin-top:2px;">{{ $rItem['score'] }}% match</div>
                                    @endif
                                </td>
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap;">{{ $rItem['date'] }}</td>
                                <td style="padding:0.45rem 0.5rem; font-weight:800; white-space:nowrap;">{{ $rItem['reg'] }}</td>
                                <td style="padding:0.45rem 0.5rem; white-space:nowrap;">{{ $rItem['surveyor'] ?: '-' }}</td>
                                <td style="padding:0.45rem 0.5rem; max-width:260px;">{{ $rItem['desc'] }}</td>
                                <td style="padding:0.45rem 0.5rem; max-width:260px;">{{ $rItem['ict']['desc'] ?? '-' }}</td>
                                <td style="padding:0.45rem 0.5rem; font-size:0.7rem; color:var(--cbm-text-muted);">
                                    @if($rItem['ict'])
                                        <strong style="color:var(--cbm-text);">{{ $rItem['ict']['finding_no'] ?: '-' }}</strong><br>
                                        {{ $rItem['ict']['inspector'] }} &bull; {{ $rItem['ict']['status'] }} &bull; {{ $rItem['ict']['station'] }}<br>
                                        {{ $rItem['ict']['date'] }}@if($rItem['day_diff'] !== 0) ({{ abs($rItem['day_diff']) }}d diff)@endif
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="7" style="padding:1.5rem; text-align:center; color:var(--cbm-text-muted);">No matching records.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($recLastPage > 1)
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:0.85rem; font-size:0.75rem; color:var(--cbm-text-muted);">
                    <span>Page {{ $recCurPage }} of {{ $recLastPage }} ({{ $recTotal }} items)</span>
                    <div style="display:flex; gap:0.4rem;">
                        <button type="button" wire:click="$set('recPage', {{ max(1, $recCurPage - 1) }})" @disabled($recCurPage <= 1) class="mod-btn-outline" style="padding:0.25rem 0.65rem; font-size:0.72rem;">Prev</button>
                        <button type="button" wire:click="$set('recPage', {{ min($recLastPage, $recCurPage + 1) }})" @disabled($recCurPage >= $recLastPage) class="mod-btn-outline" style="padding:0.25rem 0.65rem; font-size:0.72rem;">Next</button>
                    </div>
                </div>
                @endif
            </div>

            {{-- In ICT, Not in ACSC --}}
            @php
                $onlyIctFiltered = array_values(array_filter($reconcileData['only_ict'], fn (array $r): bool => $recIctStatusFilter === '' || $r['status'] === $recIctStatusFilter));
                $onlyPerPage = 25;
                $onlyTotal = count($onlyIctFiltered);
                $onlyLastPage = max(1, (int) ceil($onlyTotal / $onlyPerPage));
                $onlyCurPage = min(max(1, $recOnlyPage), $onlyLastPage);
                $onlySlice = array_slice($onlyIctFiltered, ($onlyCurPage - 1) * $onlyPerPage, $onlyPerPage);
            @endphp
            <div class="cbm-panel-card">
                <div style="font-size:0.88rem; font-weight:800; color:var(--cbm-text); margin-bottom:0.25rem;">In ICT, Not in ACSC ({{ $onlyTotal }})</div>
                <div style="font-size:0.72rem; color:var(--cbm-text-muted); margin-bottom:0.75rem;">CBM ICT records from the 8 ACSC surveyors with no matching finding in ACSC.</div>
                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse; font-size:0.74rem; text-align:left; min-width:780px;">
                        <thead>
                            <tr style="border-bottom:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); font-size:0.68rem; text-transform:uppercase;">
                                <th style="padding:0.45rem;">Date</th>
                                <th style="padding:0.45rem;">Reg</th>
                                <th style="padding:0.45rem;">Inspector</th>
                                <th style="padding:0.45rem;">Finding No</th>
                                <th style="padding:0.45rem;">Status</th>
                                <th style="padding:0.45rem;">STA</th>
                                <th style="padding:0.45rem;">Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($onlySlice as $oi)
                            <tr class="cbm-table-row">
                                <td style="padding:0.4rem 0.45rem; white-space:nowrap;">{{ $oi['date'] }}</td>
                                <td style="padding:0.4rem 0.45rem; font-weight:800; white-space:nowrap;">{{ $oi['reg'] }}</td>
                                <td style="padding:0.4rem 0.45rem; white-space:nowrap;">{{ $oi['inspector'] }}</td>
                                <td style="padding:0.4rem 0.45rem; white-space:nowrap;">{{ $oi['finding_no'] ?: '-' }}</td>
                                <td style="padding:0.4rem 0.45rem; white-space:nowrap;">{{ $oi['status'] }}</td>
                                <td style="padding:0.4rem 0.45rem; white-space:nowrap;">{{ $oi['station'] ?: '-' }}</td>
                                <td style="padding:0.4rem 0.45rem; max-width:340px;">{{ $oi['desc'] }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="7" style="padding:1.25rem; text-align:center; color:var(--cbm-text-muted);">None.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($onlyLastPage > 1)
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:0.85rem; font-size:0.75rem; color:var(--cbm-text-muted);">
                    <span>Page {{ $onlyCurPage }} of {{ $onlyLastPage }} ({{ $onlyTotal }} items)</span>
                    <div style="display:flex; gap:0.4rem;">
                        <button type="button" wire:click="$set('recOnlyPage', {{ max(1, $onlyCurPage - 1) }})" @disabled($onlyCurPage <= 1) class="mod-btn-outline" style="padding:0.25rem 0.65rem; font-size:0.72rem;">Prev</button>
                        <button type="button" wire:click="$set('recOnlyPage', {{ min($onlyLastPage, $onlyCurPage + 1) }})" @disabled($onlyCurPage >= $onlyLastPage) class="mod-btn-outline" style="padding:0.25rem 0.65rem; font-size:0.72rem;">Next</button>
                    </div>
                </div>
                @endif
            </div>
        @endif
        @endif
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- TAB 7: KPI PERSONEL SURVEYOR                                             --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'kpi' && $kpiData)
    <div class="cbm-tab-pane-animated">
        <div class="cbm-panel-card" style="margin-bottom:1.25rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
                <div>
                    <div style="font-size:0.98rem; font-weight:800; color:var(--cbm-text);">KPI Personel Surveyor</div>
                    <div style="font-size:0.74rem; color:var(--cbm-text-muted);">Target {{ $kpiData['target_label'] }} scaled by {{ $kpiData['quarters'] }} quarter(s). Click a row for surveyor detail.</div>
                </div>
                <div style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
                    <div class="cbm-pill-toggle">
                        <button type="button" wire:click="setKpiPreset('m')" class="cbm-pill-toggle-btn {{ $kpiPreset === 'm' ? 'is-active' : '' }}">This Month</button>
                        <button type="button" wire:click="setKpiPreset('q')" class="cbm-pill-toggle-btn {{ $kpiPreset === 'q' ? 'is-active' : '' }}">This Quarter</button>
                        <button type="button" wire:click="setKpiPreset('y')" class="cbm-pill-toggle-btn {{ $kpiPreset === 'y' ? 'is-active' : '' }}">This Year</button>
                        <button type="button" wire:click="setKpiPreset('a')" class="cbm-pill-toggle-btn {{ $kpiPreset === 'a' ? 'is-active' : '' }}">All</button>
                    </div>
                    <input type="date" wire:model.live="kpiDateFrom" class="cbm-input-control">
                    <input type="date" wire:model.live="kpiDateTo" class="cbm-input-control">
                </div>
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:0.75rem;">
                <div class="cbm-sub-card" style="padding:0.85rem; text-align:center;">
                    <div style="font-size:1.5rem; font-weight:800; color:var(--cbm-blue);">{{ $kpiData['totals']['surveyors'] }}</div>
                    <div style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase;">Active Surveyors</div>
                </div>
                <div class="cbm-sub-card" style="padding:0.85rem; text-align:center;">
                    <div style="font-size:1.5rem; font-weight:800; color:#10b981;">{{ $kpiData['totals']['inspections'] }}</div>
                    <div style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase;">Total Inspections</div>
                </div>
                <div class="cbm-sub-card" style="padding:0.85rem; text-align:center;">
                    <div style="font-size:1.5rem; font-weight:800; color:var(--cbm-text);">{{ $kpiData['totals']['target'] }}</div>
                    <div style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase;">Target {{ $kpiData['target_label'] }}{{ $kpiData['quarters'] > 1 ? ' x'.$kpiData['quarters'] : '' }}</div>
                </div>
                <div class="cbm-sub-card" style="padding:0.85rem; text-align:center;">
                    <div style="font-size:1.5rem; font-weight:800; color:#f59e0b;">{{ $kpiData['totals']['defects'] }}</div>
                    <div style="font-size:0.68rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase;">Total Findings</div>
                </div>
            </div>
        </div>

        <div class="cbm-panel-card">
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; font-size:0.78rem; text-align:center; min-width:860px;">
                    <thead>
                        <tr style="border-bottom:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); font-size:0.68rem; text-transform:uppercase;">
                            <th style="padding:0.55rem;">#</th>
                            <th style="padding:0.55rem; text-align:left;">Surveyor</th>
                            <th style="padding:0.55rem;">Inspections</th>
                            <th style="padding:0.55rem;">Target</th>
                            <th style="padding:0.55rem;">Achievement</th>
                            <th style="padding:0.55rem;">Findings</th>
                            <th style="padding:0.55rem;">Find/Insp</th>
                            <th style="padding:0.55rem;">Avg Score</th>
                            <th style="padding:0.55rem;">CML</th>
                            <th style="padding:0.55rem;">NSRDI</th>
                            <th style="padding:0.55rem;">Add.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kpiData['people'] as $idx => $person)
                        @php
                            $achColor = $person['target_pct'] === null ? 'var(--cbm-text-muted)' : ($person['target_pct'] >= 100 ? '#10b981' : ($person['target_pct'] >= 70 ? '#f59e0b' : '#ef4444'));
                        @endphp
                        <tr wire:click="openKpiPersonDetail('{{ $person['name'] }}')" class="cbm-table-row cbm-clickable-row">
                            <td style="padding:0.5rem; color:var(--cbm-text-muted); font-weight:700;">{{ $idx + 1 }}</td>
                            <td style="padding:0.5rem; text-align:left; font-weight:800; color:var(--cbm-text);">{{ $person['name'] }}</td>
                            <td style="padding:0.5rem; font-weight:800;">{{ $person['inspections'] }}</td>
                            <td style="padding:0.5rem; color:var(--cbm-text-muted);">{{ $person['target'] ?? '-' }}</td>
                            <td style="padding:0.5rem; font-weight:800; color:{{ $achColor }};">{{ $person['target_pct'] !== null ? $person['target_pct'].'%' : '-' }}</td>
                            <td style="padding:0.5rem; font-weight:700; color:#f59e0b;">{{ $person['defects'] }}</td>
                            <td style="padding:0.5rem;">{{ $person['defect_per_insp'] }}</td>
                            <td style="padding:0.5rem; font-weight:700;">{{ $person['avg_score'] }}</td>
                            <td style="padding:0.5rem;">{{ $person['doc_types']['CML'] }}</td>
                            <td style="padding:0.5rem;">{{ $person['doc_types']['NSRDI'] }}</td>
                            <td style="padding:0.5rem;">{{ $person['doc_types']['Additional'] }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="11" style="padding:1.5rem; text-align:center; color:var(--cbm-text-muted);">No inspection records in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- KPI Person Detail Modal --}}
        @if($showKpiPersonModal && $selectedKpiPersonData)
        <div style="position:fixed; inset:0; background:var(--cbm-overlay-bg, rgba(4,8,20,.70)); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:10001; padding:1.5rem;" wire:click.self="closeKpiPersonDetail">
            <div class="cbm-panel-card cbm-modal-card" style="max-width:860px; width:100%; max-height:90vh; display:flex; flex-direction:column;">
                <div class="cbm-modal-header">
                    <h2 style="font-size:1.1rem; font-weight:800; color:var(--cbm-text); margin:0;">
                        Surveyor Detail &mdash; {{ $selectedKpiPersonData['name'] }}
                    </h2>
                    <button type="button" wire:click="closeKpiPersonDetail" class="cbm-modal-close-btn" title="Close">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <div class="cbm-modal-body" style="overflow-y:auto;">
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(120px, 1fr)); gap:0.65rem; margin-bottom:1.1rem;">
                        <div class="cbm-sub-card" style="padding:0.65rem; text-align:center;">
                            <div style="font-size:1.2rem; font-weight:800;">{{ $selectedKpiPersonData['inspections'] }}</div>
                            <div style="font-size:0.64rem; color:var(--cbm-text-muted); font-weight:700;">INSPECTIONS</div>
                        </div>
                        <div class="cbm-sub-card" style="padding:0.65rem; text-align:center;">
                            <div style="font-size:1.2rem; font-weight:800;">{{ $selectedKpiPersonData['aircraft_count'] }}</div>
                            <div style="font-size:0.64rem; color:var(--cbm-text-muted); font-weight:700;">UNIQUE A/C</div>
                        </div>
                        <div class="cbm-sub-card" style="padding:0.65rem; text-align:center;">
                            <div style="font-size:1.2rem; font-weight:800; color:#f59e0b;">{{ $selectedKpiPersonData['defects'] }}</div>
                            <div style="font-size:0.64rem; color:var(--cbm-text-muted); font-weight:700;">FINDINGS</div>
                        </div>
                        <div class="cbm-sub-card" style="padding:0.65rem; text-align:center;">
                            <div style="font-size:1.2rem; font-weight:800; color:#10b981;">{{ $selectedKpiPersonData['avg_score'] }}</div>
                            <div style="font-size:0.64rem; color:var(--cbm-text-muted); font-weight:700;">AVG SCORE</div>
                        </div>
                    </div>

                    <div style="display:flex; gap:0.5rem; flex-wrap:wrap; margin-bottom:1.1rem;">
                        @foreach(['A' => '#10b981', 'B' => '#d97706', 'C' => '#ef4444', 'D' => '#991b1b'] as $gKey => $gCol)
                            <span style="font-size:0.72rem; font-weight:800; padding:0.2rem 0.6rem; border-radius:4px; background:{{ $gCol }}25; color:{{ $gCol }};">Grade {{ $gKey }}: {{ $selectedKpiPersonData['grades'][$gKey] }}</span>
                        @endforeach
                    </div>

                    <div style="font-size:0.82rem; font-weight:800; margin-bottom:0.5rem;">Aircraft Inspected ({{ count($selectedKpiPersonData['aircraft']) }})</div>
                    <div style="overflow-x:auto; margin-bottom:1.1rem;">
                        <table style="width:100%; border-collapse:collapse; font-size:0.74rem; text-align:left;">
                            <thead>
                                <tr style="border-bottom:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); font-size:0.66rem; text-transform:uppercase;">
                                    <th style="padding:0.4rem;">Reg</th>
                                    <th style="padding:0.4rem;">Type</th>
                                    <th style="padding:0.4rem; text-align:center;">Count</th>
                                    <th style="padding:0.4rem; text-align:center;">Avg Score</th>
                                    <th style="padding:0.4rem; text-align:center;">Defects</th>
                                    <th style="padding:0.4rem;">Last Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($selectedKpiPersonData['aircraft'] as $acRow)
                                <tr class="cbm-table-row">
                                    <td style="padding:0.35rem 0.4rem; font-weight:800;">{{ $acRow['reg'] }}</td>
                                    <td style="padding:0.35rem 0.4rem; color:var(--cbm-text-muted);">{{ $acRow['type'] }}</td>
                                    <td style="padding:0.35rem 0.4rem; text-align:center;">{{ $acRow['count'] }}</td>
                                    <td style="padding:0.35rem 0.4rem; text-align:center; font-weight:700;">{{ $acRow['avg_score'] }}</td>
                                    <td style="padding:0.35rem 0.4rem; text-align:center;">{{ $acRow['defects'] }}</td>
                                    <td style="padding:0.35rem 0.4rem;">{{ $acRow['last_date'] }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if(!empty($selectedKpiPersonData['by_area']))
                    <div style="font-size:0.82rem; font-weight:800; margin-bottom:0.5rem;">Findings by Area</div>
                    <div style="display:flex; gap:0.45rem; flex-wrap:wrap; margin-bottom:0.5rem;">
                        @foreach($selectedKpiPersonData['by_area'] as $areaLabel => $areaCnt)
                            <span style="font-size:0.7rem; font-weight:700; padding:0.2rem 0.55rem; border-radius:4px; background:var(--cbm-input-bg); border:1px solid var(--cbm-card-border);">{{ $areaLabel }}: {{ $areaCnt }}</span>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
        </div>
        @endif
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- TAB 8: PESAWAT NON-ROTASI (MASTER DB VS AC ROTATION)                     --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($activeTab === 'non_rotation')
    <div class="cbm-tab-pane-animated">
        <div class="cbm-panel-card" style="padding: 1rem 1.25rem; margin-bottom: 1rem; border-left: 4px solid #f59e0b;">
            <div style="font-size:0.95rem; font-weight:800; color:var(--cbm-text); margin-bottom:0.25rem;">
                Pesawat Tidak Ada di AC Rotation Terbaru
            </div>
            <div style="font-size:0.78rem; color:var(--cbm-text-muted); line-height:1.5;">
                @if($rotationSnapshot['has_rotation'] ?? false)
                    Pesawat berikut masih tercatat di Database Pesawat (<code>aircrafts</code>), namun <strong>tidak muncul pada AC Rotation terbaru</strong> ({{ $rotationSnapshot['latest_date'] ?? '-' }}) sehingga otomatis dikeluarkan dari target aktif AC Surveillance. Jika sudah berbulan-bulan tidak beroperasi, Admin/PIC dapat menghapusnya dari Database Pesawat &mdash; seluruh histori inspeksi &amp; log lama tetap aman.
                @else
                    Belum ada file AC Rotation yang diunggah, sehingga seluruh armada saat ini masih mengacu pada status Master Fleet.
                @endif
            </div>
        </div>

        <div class="cbm-panel-card" style="padding: 0.85rem 1.25rem; margin-bottom: 1rem;">
            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem;">
                <div style="display:flex; align-items:center; gap:0.65rem; flex-wrap:wrap;">
                    <input type="text" wire:model.live.debounce.300ms="nonRotSearch" placeholder="Cari registrasi, tipe, operator..." class="cbm-input-control" style="min-width:15rem;">
                    <select wire:model.live="nonRotAoc" class="cbm-select-control">
                        <option value="">Semua AOC</option>
                        @foreach(\App\Services\Acsc\AcscFleetService::AOC_LIST as $aocOpt)
                            <option value="{{ $aocOpt }}">{{ $aocOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <span style="font-size:0.78rem; font-weight:700; color:var(--cbm-text-muted);">
                    {{ count($nonRotationFleet ?? []) }} pesawat
                </span>
            </div>
        </div>

        <div class="cbm-panel-card" style="overflow-x:auto;">
            <table class="mod-table" style="width:100%; font-size:0.8rem;">
                <thead>
                    <tr>
                        <th>Registrasi</th>
                        <th>Tipe</th>
                        <th>AOC / Operator</th>
                        <th>Status Master</th>
                        <th>Inspeksi Terakhir</th>
                        <th>Aktivitas Log Terakhir</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($nonRotationFleet ?? [] as $nr)
                        <tr wire:key="nonrot-{{ $nr['id'] }}">
                            <td style="font-family:monospace; font-weight:800; color:var(--cbm-blue);">{{ $nr['reg'] }}</td>
                            <td>{{ $nr['type'] }}</td>
                            <td>
                                <div style="font-weight:700;">{{ $nr['aoc'] }}</div>
                                <div style="font-size:0.72rem; color:var(--cbm-text-muted);">{{ $nr['operator'] }}</div>
                            </td>
                            <td>
                                @php $nrMeta = \App\Services\Acsc\AcscRotationStatusService::badgeMeta($nr['status']); @endphp
                                <span style="display:inline-flex;align-items:center;padding:0.16rem 0.5rem;border-radius:999px;font-size:0.68rem;font-weight:800;background:{{ $nrMeta['bg'] }};color:{{ $nrMeta['color'] }};border:1px solid {{ $nrMeta['border'] }};">
                                    {{ $nrMeta['label'] }}
                                </span>
                            </td>
                            <td>{{ $nr['last_inspection_date'] ?? '-' }}</td>
                            <td>
                                <div>{{ $nr['last_activity_date'] ?? '-' }}</div>
                                <div style="font-size:0.72rem; font-weight:700; color:{{ ($nr['idle_days'] ?? 0) >= 60 ? '#ef4444' : 'var(--cbm-text-muted)' }};">
                                    {{ $nr['idle_label'] }}
                                </div>
                            </td>
                            <td style="text-align:right; white-space:nowrap;">
                                <div style="display:inline-flex; gap:0.4rem; align-items:center;">
                                    <a href="{{ route('aircraft.history', ['reg' => $nr['reg']]) }}" class="mod-action-btn" style="text-decoration:none; font-size:0.72rem;">
                                        History
                                    </a>
                                    @if($canWrite)
                                        <button type="button" wire:click="openFleetStatusModal('{{ $nr['reg'] }}')" class="mod-action-btn" style="font-size:0.72rem;">
                                            Status
                                        </button>
                                        <button type="button"
                                                wire:click="deleteNonRotationAircraft({{ $nr['id'] }})"
                                                wire:confirm="Hapus {{ $nr['reg'] }} dari Database Pesawat? Riwayat inspeksi dan log lama tetap tersimpan."
                                                class="mod-action-btn"
                                                style="font-size:0.72rem; color:#ef4444; border-color:rgba(239,68,68,.35);">
                                            Hapus DB
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center; padding:2rem; color:var(--cbm-text-muted);">
                                {{ ($rotationSnapshot['has_rotation'] ?? false) ? 'Semua pesawat pada filter ini terdaftar aktif di AC Rotation terbaru.' : 'Belum ada data AC Rotation untuk dibandingkan.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- DETAIL MODAL                                                             --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showDetailModal && $detailData)
    @php
        $insp = $detailData['inspection'];
        $gradeColor = match($insp->grade) {
            'A' => '#10b981',
            'B' => '#0284c7',
            'C' => '#d97706',
            default => '#dc2626',
        };
    @endphp
    <div style="position:fixed; inset:0; background:var(--cbm-overlay-bg, rgba(4,8,20,.70)); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:10000; padding:2rem 1.25rem;" wire:click.self="closeDetail">
        <div class="cbm-panel-card cbm-modal-card">
            {{-- Header (Fixed) --}}
            <div class="cbm-modal-header">
                <h2 style="font-size:1.15rem; font-weight:800; color:var(--cbm-text); margin:0;">
                    Detail &mdash; {{ $insp->ac_reg }}
                </h2>
                <div style="display:flex; align-items:center; gap:0.65rem;">
                    <a href="{{ route('modules.inspection.acsc.pdf', $insp->id) }}" target="_blank" class="mod-btn-primary" style="padding:0.35rem 0.85rem; font-size:0.75rem; text-decoration:none; display:inline-flex; align-items:center; gap:0.35rem;" title="Print Report">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                        <span>Print</span>
                    </a>
                    <button type="button" wire:click="closeDetail" class="cbm-modal-close-btn" title="Close">✕</button>
                </div>
            </div>

            {{-- Body (Scrollable with single sleek scrollbar) --}}
            <div class="cbm-modal-body">
                {{-- Skor Total & Inspeksi Terakhir --}}
                <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:1.5rem; background:var(--cbm-card-bg-elevated, rgba(148,163,200,0.05)); border:1px solid var(--cbm-border, rgba(148,163,200,0.12)); border-radius:8px; padding:1rem 1.25rem;">
                    <div>
                        <div style="font-size:0.75rem; color:var(--cbm-text-muted); font-weight:600; margin-bottom:0.25rem;">Skor Total</div>
                        <div style="display:flex; align-items:center; gap:0.6rem;">
                            <span style="font-size:2.2rem; font-weight:800; color:var(--cbm-text); line-height:1;">{{ (float)$insp->score_total == (int)$insp->score_total ? (int)$insp->score_total : number_format((float)$insp->score_total, 2, '.', '') }}</span>
                            <span style="font-weight:800; font-size:0.85rem; padding:0.2rem 0.6rem; border-radius:4px; background:{{ $gradeColor }}; color:#ffffff;">{{ $insp->grade }}</span>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:0.75rem; color:var(--cbm-text-muted); font-weight:600; margin-bottom:0.25rem;">Inspeksi Terakhir</div>
                        <div style="font-size:0.875rem; font-weight:700; color:var(--cbm-text);">
                            {{ $insp->date->format('Y-m-d') }} &mdash; {{ $insp->surveyor }}
                        </div>
                        @php
                            $dtStatusInfo = $detailData['aircraft_status_info'] ?? [];
                            $dtStatusMeta = \App\Services\Acsc\AcscRotationStatusService::badgeMeta($detailData['aircraft_status'] ?? 'AKTIF');
                            $dtIsRotation = ($dtStatusInfo['source'] ?? 'master') === 'rotation';
                        @endphp
                        <div style="margin-top:0.3rem;">
                            <span style="font-size:0.65rem; font-weight:800; padding:0.12rem 0.5rem; border-radius:4px; background:{{ $dtStatusMeta['bg'] }}; color:{{ $dtStatusMeta['color'] }}; border:1px solid {{ $dtStatusMeta['border'] }};">
                                Fleet Status: {{ strtoupper($detailData['aircraft_status'] ?? 'AKTIF') }}
                            </span>
                        </div>
                        <div style="margin-top:0.25rem; font-size:0.66rem; color:var(--cbm-text-muted); max-width:260px; margin-left:auto; line-height:1.35;">
                            @if($dtIsRotation)
                                <strong>AC Rotation</strong>@if(!empty($dtStatusInfo['rotation_date'])) ({{ \Carbon\Carbon::parse($dtStatusInfo['rotation_date'])->format('d M Y') }})@endif
                                @if(!empty($dtStatusInfo['station'])) &bull; {{ $dtStatusInfo['station'] }}@endif
                                @if(!empty($dtStatusInfo['route']))<br>{{ $dtStatusInfo['route'] }}@endif
                                @if(!empty($dtStatusInfo['remarks']))<br>{{ $dtStatusInfo['remarks'] }}@endif
                            @else
                                Sumber: Master Fleet
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Skor per Area --}}
                <div style="margin-bottom:1.5rem;">
                    <div style="font-size:0.88rem; font-weight:800; color:var(--cbm-text); margin-bottom:0.6rem;">Skor per Area</div>
                    <div style="background:var(--cbm-card-bg-elevated, rgba(148,163,200,0.05)); border:1px solid var(--cbm-border, rgba(148,163,200,0.12)); border-radius:8px; padding:0.5rem 1rem; display:flex; flex-direction:column;">
                        @foreach($insp->area_scores ?? [] as $aName => $sc)
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:0.45rem 0; {{ !$loop->last ? 'border-bottom:1px solid var(--cbm-divider, rgba(148,163,200,0.12));' : '' }} font-size:0.8125rem;">
                            <span style="font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.02em;">{{ $aName }}</span>
                            <span style="font-weight:800; color:var(--cbm-text); font-variant-numeric:tabular-nums;">
                                @if($sc === null)
                                    -
                                @elseif(is_numeric($sc))
                                    {{ (float)$sc == (int)$sc ? (int)$sc : number_format((float)$sc, 2, '.', '') }}
                                @else
                                    {{ $sc }}
                                @endif
                            </span>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Defect Findings (flows naturally without nested inner scrollbar) --}}
                <div style="margin-bottom:0.5rem;" x-data="{ photo: null }" @keydown.escape.window="photo = null">
                    <div style="font-size:0.88rem; font-weight:800; color:var(--cbm-text); margin-bottom:0.6rem;">
                        Defect ({{ count($detailData['defects']) }})
                    </div>
                    <div style="display:flex; flex-direction:column; gap:0.65rem;">
                        @forelse($detailData['defects'] as $df)
                        <div class="cbm-defect-card" style="border-left-color: {{ $df['status'] === 'Closed' ? '#10b981' : '#ef4444' }};">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.35rem; gap:0.5rem; flex-wrap:wrap;">
                                <div style="display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap;">
                                    <span style="font-weight:800; font-size:0.8125rem; color:var(--cbm-text);">
                                        @if(!empty($df['is_ict']))
                                            {{ $df['area'] }} &mdash; {!! $df['doc_label'] !!}
                                        @else
                                            {{ $df['area'] }} &mdash; {{ $df['doc_type'] }} &mdash; {{ $df['no_doc'] ?: '-' }}
                                        @endif
                                    </span>
                                    @if(!empty($df['is_ict']))
                                        <span style="font-size:0.65rem; font-weight:700; padding:0.1rem 0.4rem; border-radius:3px; background:var(--cbm-status-info-bg); color:var(--cbm-status-info-text);">
                                            ICT: {{ $df['ict_no_finding'] }} ({{ $df['ict_status'] }})
                                        </span>
                                    @endif
                                </div>
                                @if(empty($df['is_ict']) && !empty($df['defect_id']) && $canWrite)
                                <button type="button" wire:click="toggleDefectStatus({{ $df['defect_id'] }})" title="Click to toggle OPEN / CLOSED" style="border:none; cursor:pointer; font-size:0.68rem; font-weight:800; padding:0.15rem 0.5rem; border-radius:3px; background:{{ $df['status'] === 'Closed' ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.2)' }}; color:{{ $df['status'] === 'Closed' ? '#10b981' : '#ef4444' }};">
                                    {{ strtoupper($df['status']) }}@if(!empty($df['closed_at'])) ({{ $df['closed_at'] }})@endif
                                </button>
                                @else
                                <span style="font-size:0.68rem; font-weight:800; padding:0.15rem 0.5rem; border-radius:3px; background:{{ $df['status'] === 'Closed' ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.2)' }}; color:{{ $df['status'] === 'Closed' ? '#10b981' : '#ef4444' }};">
                                    {{ strtoupper($df['status']) }}
                                </span>
                                @endif
                            </div>
                            <div style="font-size:0.78rem; color:var(--cbm-text); margin-bottom:0.4rem; line-height:1.45;">
                                {{ $df['description'] ?: 'No description provided.' }}
                            </div>
                            <div style="font-size:0.72rem; color:var(--cbm-text-muted); display:flex; align-items:center; gap:0.4rem 0.75rem; flex-wrap:wrap;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:inline-block; vertical-align:-2px;"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                                @php $photoCount = []; @endphp
                                @forelse($df['photos'] as $photo)
                                    @php
                                        $photoCount[$photo['label']] = ($photoCount[$photo['label']] ?? 0) + 1;
                                        $photoTitle = $photo['label'].' '.$photoCount[$photo['label']];
                                    @endphp
                                    <button type="button"
                                            @click="photo = {{ \Illuminate\Support\Js::from(['url' => $photo['url'], 'title' => $photoTitle, 'drive' => $photo['drive_url']]) }}"
                                            style="background:none; border:none; padding:0; font:inherit; font-weight:700; color:{{ $photo['label'] === 'Foto Evidence' ? '#f59e0b' : '#38bdf8' }}; text-decoration:underline; cursor:pointer;">
                                        {{ $photoTitle }}
                                    </button>
                                @empty
                                    <span>Belum ada foto</span>
                                @endforelse
                            </div>
                        </div>
                        @empty
                        <div style="padding:1.5rem; text-align:center; color:var(--cbm-text-muted); font-size:0.8rem; background:var(--cbm-card-bg-elevated, rgba(148,163,200,0.05)); border:1px dashed var(--cbm-border, rgba(148,163,200,0.2)); border-radius:8px;">
                            No defects recorded for this inspection.
                        </div>
                        @endforelse
                    </div>

                    {{-- Photo popup --}}
                    <div x-show="photo" x-cloak x-transition.opacity @click.self="photo = null"
                         style="position:fixed; inset:0; z-index:10001; background:rgba(4,8,20,.85); display:flex; align-items:center; justify-content:center; padding:1.5rem;">
                        <div style="max-width:min(900px, 100%); max-height:100%; display:flex; flex-direction:column; gap:0.6rem;">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:1rem; color:#fff; font-size:0.85rem; font-weight:700;">
                                <span x-text="photo?.title"></span>
                                <span style="display:flex; align-items:center; gap:0.9rem;">
                                    <a x-show="photo?.drive" :href="photo?.drive" target="_blank" rel="noopener" style="color:#38bdf8; font-size:0.78rem; text-decoration:underline;">Buka di Google Drive</a>
                                    <button type="button" @click="photo = null" title="Tutup" style="background:none; border:none; color:#fff; font-size:1.1rem; cursor:pointer;">✕</button>
                                </span>
                            </div>
                            <img :src="photo?.url" :alt="photo?.title" style="max-width:100%; max-height:calc(100vh - 7rem); object-fit:contain; border-radius:0.5rem; background:#17161B;">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer (Fixed) --}}
            <div class="cbm-modal-footer">
                <a href="{{ route('modules.inspection.acsc.pdf', $insp->id) }}" target="_blank" class="mod-btn-primary" style="display:flex; align-items:center; justify-content:center; gap:0.4rem; padding:0.65rem 1rem; font-size:0.85rem; text-decoration:none;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    <span>Print / PDF</span>
                </a>
                <button type="button" wire:click="openFleetStatusModal('{{ $insp->ac_reg }}')" class="cbm-modal-action-btn" style="border:1px solid rgba(245, 158, 11, 0.5); color:#f59e0b;" title="Ubah status operasional pesawat (Aktif / AOG / Maintenance)">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    <span>Status Pesawat</span>
                </button>
                <button type="button" wire:click="editInspection({{ $insp->id }})" class="cbm-modal-action-btn" style="border:1px solid var(--cbm-card-border, #cbd5e1); color:var(--cbm-text);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    <span>Edit</span>
                </button>
                <button type="button" wire:click="deleteInspection({{ $insp->id }})" wire:confirm="Are you sure you want to delete this inspection?" class="cbm-modal-action-btn" style="border:1px solid rgba(239,68,68,0.4); color:#ef4444;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    <span>Hapus</span>
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL: TAMBAH PESAWAT KE JADWAL                                           --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showAddPlanModal)
    <div style="position:fixed; inset:0; background:var(--cbm-overlay-bg, rgba(4,8,20,.70)); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:10000; padding:1.5rem;" wire:click.self="closeAddPlanModal">
        <div class="cbm-panel-card" style="width:100%; max-width:440px; padding:0; overflow:hidden; border-radius:12px; box-shadow:0 10px 25px rgba(0,0,0,0.5);">
            {{-- Modal Header --}}
            <div class="cbm-modal-header" style="display:flex; justify-content:space-between; align-items:center; padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border, #e2e8f0);">
                <div>
                    <h3 style="font-size:1.05rem; font-weight:800; color:var(--cbm-text); margin:0;">Tambah Pesawat ke Jadwal</h3>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted); margin-top:0.2rem;">
                        Tanggal: <strong>{{ \Carbon\Carbon::parse($addPlanDate)->format('D, d-M-Y') }}</strong>
                    </div>
                </div>
                <button type="button" wire:click="closeAddPlanModal" style="background:transparent; border:none; cursor:pointer; color:var(--cbm-text-muted); font-size:1.25rem; line-height:1;">&times;</button>
            </div>

            {{-- Modal Body --}}
            <div style="padding:1.25rem;">
                <label style="display:block; font-size:0.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.4rem;">Pilih Registrasi Pesawat:</label>
                <select wire:model="addPlanReg" class="cbm-select-control" style="width:100%; padding:0.5rem 2rem 0.5rem 0.75rem; font-size:0.85rem; border-radius:6px;">
                    <option value="">-- Pilih Pesawat --</option>
                    @foreach($aircraftOptions as $optReg)
                    <option value="{{ $optReg }}">{{ $optReg }}</option>
                    @endforeach
                </select>

                <div style="font-size:0.72rem; color:var(--cbm-text-muted); margin-top:0.6rem; line-height:1.4;">
                    Pesawat yang ditambahkan akan otomatis diplot pada tanggal ini dan ditandai dengan outline border kuning/amber (<em>Jadwal manual</em>).
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="cbm-modal-footer" style="display:flex; justify-content:flex-end; gap:0.5rem; padding:0.85rem 1.25rem; border-top:1px solid var(--cbm-card-border, #e2e8f0);">
                <button type="button" wire:click="closeAddPlanModal" class="cbm-modal-action-btn" style="border:1px solid var(--cbm-card-border, #cbd5e1); color:var(--cbm-text);">Batal</button>
                <button type="button" wire:click="saveAddPlan" class="mod-btn-primary" style="background:#f59e0b; border-color:#d97706; color:#fff; font-weight:700; padding:0.45rem 1rem; border-radius:6px; cursor:pointer;">Tambahkan ke Jadwal</button>
            </div>
        </div>
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    {{-- MODAL: UBAH STATUS OPERASIONAL PESAWAT                                 --}}
    {{-- ════════════════════════════════════════════════════════════════════════ --}}
    @if($showFleetStatusModal)
    <div style="position:fixed; inset:0; background:var(--cbm-overlay-bg, rgba(4,8,20,.70)); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:10000; padding:1.5rem;" wire:click.self="closeFleetStatusModal">
        <div class="cbm-panel-card" style="width:100%; max-width:440px; padding:0; overflow:hidden; border-radius:12px; box-shadow:0 10px 25px rgba(0,0,0,0.5);">
            {{-- Modal Header --}}
            <div class="cbm-modal-header" style="display:flex; justify-content:space-between; align-items:center; padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border, #e2e8f0);">
                <div>
                    <h3 style="font-size:1.05rem; font-weight:800; color:var(--cbm-text); margin:0;">Status Pesawat &mdash; {{ $fleetStatusReg }}</h3>
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted); margin-top:0.2rem;">
                        {{ $fleetStatusOperator }} &bull; {{ $fleetStatusType }}
                    </div>
                </div>
                <button type="button" wire:click="closeFleetStatusModal" style="background:transparent; border:none; cursor:pointer; color:var(--cbm-text-muted); font-size:1.25rem; line-height:1;">&times;</button>
            </div>

            {{-- Modal Body --}}
            <div style="padding:1.25rem;">
                @if(!empty($fleetStatusLiveInfo) && ($fleetStatusLiveInfo['source'] ?? 'master') === 'rotation')
                @php
                    $fmMeta = \App\Services\Acsc\AcscRotationStatusService::badgeMeta($fleetStatusLiveInfo['status'] ?? 'Aktif');
                @endphp
                <div style="margin-bottom:1rem; padding:0.75rem 0.85rem; border-radius:8px; border:1px solid {{ $fmMeta['border'] }}; background:{{ $fmMeta['bg'] }};">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.25rem;">
                        <span style="font-size:0.7rem; font-weight:800; color:{{ $fmMeta['color'] }}; text-transform:uppercase; letter-spacing:0.03em;">
                            Live dari AC Rotation
                        </span>
                        <span class="cbm-op-pill" style="background:{{ $fmMeta['bg'] }}; color:{{ $fmMeta['color'] }}; border:1px solid {{ $fmMeta['border'] }};">
                            {{ $fmMeta['label'] }}
                        </span>
                    </div>
                    <div style="font-size:0.72rem; color:var(--cbm-text); line-height:1.4;">
                        @if(!empty($fleetStatusLiveInfo['rotation_title']))
                            <div><strong>{{ $fleetStatusLiveInfo['rotation_title'] }}</strong>@if(!empty($fleetStatusLiveInfo['rotation_date'])) ({{ \Carbon\Carbon::parse($fleetStatusLiveInfo['rotation_date'])->format('d M Y') }})@endif</div>
                        @endif
                        @if(!empty($fleetStatusLiveInfo['station']) || !empty($fleetStatusLiveInfo['route']))
                            <div>{{ $fleetStatusLiveInfo['route'] ?: $fleetStatusLiveInfo['station'] }}</div>
                        @endif
                        @if(!empty($fleetStatusLiveInfo['remarks']))
                            <div style="color:var(--cbm-text-muted); margin-top:0.15rem;">{{ $fleetStatusLiveInfo['remarks'] }}</div>
                        @endif
                    </div>
                    <div style="font-size:0.66rem; color:var(--cbm-text-muted); margin-top:0.35rem;">
                        Status live otomatis mengikuti file AC Rotation terbaru. Pilihan di bawah mengatur status cadangan (Master Fleet) bila pesawat tidak tercantum di rotasi.
                    </div>
                </div>
                @endif

                <label style="display:block; font-size:0.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:0.5rem;">Status Operasional Pesawat:</label>
                
                <div style="display:flex; flex-direction:column; gap:0.6rem;">
                    <label style="display:flex; align-items:center; gap:0.6rem; padding:0.65rem 0.85rem; border-radius:6px; border:1px solid {{ $fleetStatusVal === 'Aktif' ? '#10b981' : 'var(--cbm-border)' }}; background:{{ $fleetStatusVal === 'Aktif' ? 'rgba(16,185,129,0.1)' : 'transparent' }}; cursor:pointer;">
                        <input type="radio" wire:model="fleetStatusVal" value="Aktif" style="accent-color:#10b981;">
                        <div>
                            <div style="font-size:0.82rem; font-weight:700; color:var(--cbm-text);">Aktif (Siap Operasi)</div>
                            <div style="font-size:0.7rem; color:var(--cbm-text-muted);">Pesawat aktif masuk dalam target inspeksi kuartal dan pembagian rata.</div>
                        </div>
                    </label>

                    <label style="display:flex; align-items:center; gap:0.6rem; padding:0.65rem 0.85rem; border-radius:6px; border:1px solid {{ $fleetStatusVal === 'AOG' ? '#ef4444' : 'var(--cbm-border)' }}; background:{{ $fleetStatusVal === 'AOG' ? 'rgba(239,68,68,0.08)' : 'transparent' }}; cursor:pointer;">
                        <input type="radio" wire:model="fleetStatusVal" value="AOG" style="accent-color:#ef4444;">
                        <div>
                            <div style="font-size:0.82rem; font-weight:700; color:var(--cbm-text);">AOG (Aircraft On Ground)</div>
                            <div style="font-size:0.7rem; color:var(--cbm-text-muted);">Pesawat grounded tidak dapat disurvei dan keluar dari target harian.</div>
                        </div>
                    </label>

                    <label style="display:flex; align-items:center; gap:0.6rem; padding:0.65rem 0.85rem; border-radius:6px; border:1px solid {{ $fleetStatusVal === 'Maintenance' ? '#f59e0b' : 'var(--cbm-border)' }}; background:{{ $fleetStatusVal === 'Maintenance' ? 'rgba(245,158,11,0.10)' : 'transparent' }}; cursor:pointer;">
                        <input type="radio" wire:model="fleetStatusVal" value="Maintenance" style="accent-color:#f59e0b;">
                        <div>
                            <div style="font-size:0.82rem; font-weight:700; color:var(--cbm-text);">Maintenance (Perawatan / C-Check)</div>
                            <div style="font-size:0.7rem; color:var(--cbm-text-muted);">Pesawat dalam perawatan hanggar berkala.</div>
                        </div>
                    </label>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="cbm-modal-footer" style="display:flex; justify-content:flex-end; gap:0.5rem; padding:0.85rem 1.25rem; border-top:1px solid var(--cbm-card-border, #e2e8f0);">
                <button type="button" wire:click="closeFleetStatusModal" class="cbm-modal-action-btn" style="border:1px solid var(--cbm-card-border, #cbd5e1); color:var(--cbm-text);">Batal</button>
                <button type="button" wire:click="saveFleetStatus" class="mod-btn-primary" style="background:var(--cbm-blue, #365CF5); border-color:var(--cbm-blue, #365CF5); color:#fff; font-weight:700; padding:0.45rem 1rem; border-radius:6px; cursor:pointer;">Simpan Status</button>
            </div>
        </div>
    </div>
    @endif
</div>
