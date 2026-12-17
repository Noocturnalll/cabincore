<style>
/* ═══ Dashboard ─ Clean & Balanced Theme ═══ */

/* ── Page header ── */
.cbm-page-header { margin-bottom: 1.5rem; }
.cbm-eyebrow-lime {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    background: rgba(218, 217, 251, .08);
    color: var(--cbm-lavender, #DAD9FB);
    border: 1px solid rgba(218, 217, 251, .16);
    font-size: .68rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    padding: .26rem .75rem;
    border-radius: 999px;
    margin-bottom: .5rem;
}
.cbm-eyebrow-lime::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #D2FC59;
    box-shadow: 0 0 8px rgba(210, 252, 89, .75);
    flex-shrink: 0;
}
.cbm-light .cbm-eyebrow-lime {
    background: #E8EAF8;
    color: #2E2D4D;
    border-color: #D2D5F3;
}
.cbm-light .cbm-eyebrow-lime::before {
    background: #365CF5;
    box-shadow: 0 0 0 3px rgba(54, 92, 245, .16);
}
.cbm-lime-pill {
    display: inline-flex;
    align-items: center;
    background: #D2FC59 !important;
    color: #17161B !important;
    font-size: .68rem;
    font-weight: 800;
    padding: .14rem .48rem;
    border-radius: 999px;
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
}
.cbm-greeting {
    font-size: clamp(1.35rem, 2.6vw, 1.85rem);
    font-weight: 800;
    color: var(--cbm-text);
    letter-spacing: -.02em;
    line-height: 1.2;
}
.cbm-greeting span {
    color: var(--cbm-blue);
}
.cbm-greeting-sub {
    font-size: .875rem;
    color: var(--cbm-text-muted);
    margin-top: .3rem;
    font-weight: 500;
}

/* ── Section title ── */
.cbm-section-title {
    font-size: .75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .08em;
    color: var(--cbm-text-muted);
    margin: 1.75rem 0 1rem;
    display: flex;
    align-items: center;
    gap: .5rem;
}
.cbm-section-title::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--cbm-divider);
}

/* ── Tabs Navigation ── */
.cbm-section { scroll-margin-top: 9rem; }
.cbm-tabs-container {
    position: sticky; top: 4.375rem; z-index: 40;
    margin: 0 0 1.75rem 0;
    padding: 0.45rem 0.65rem;
    background: var(--cbm-card-bg);
    border: 1px solid var(--cbm-card-border);
    border-radius: 0.95rem;
    box-shadow: var(--cbm-card-shadow);
    display: flex; gap: 0.4rem;
    overflow-x: auto;
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
}
.cbm-tabs-container::-webkit-scrollbar { display: none; }
.cbm-tab-btn {
    padding: 0.55rem 1.1rem;
    font-size: 0.8125rem; font-weight: 600;
    color: var(--cbm-text-muted);
    border-radius: 0.65rem;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.2s ease;
    border: 1px solid transparent; 
    background: transparent;
}
.cbm-tab-btn:hover { 
    color: var(--cbm-text); 
    background: var(--cbm-nav-hover); 
}
.cbm-tab-btn.active {
    background: var(--cbm-lime, #D2FC59);
    color: var(--cbm-lime-text, #17161B);
    border: 1px solid #D2FC59;
    font-weight: 800;
    box-shadow: 0 2px 10px rgba(210, 252, 89, 0.22);
}
.cbm-light .cbm-tab-btn.active {
    background: #17161B;
    color: #FFFFFF;
    border-color: #17161B;
    box-shadow: 0 2px 8px rgba(23, 22, 27, 0.15);
}

/* ── Stats Grid ── */
.cbm-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 15rem), 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.cbm-stats-grid-6 {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

/* ── Stat Cards — Clean Minimalist Bento ── */
.cbm-stat-card {
    position: relative;
    background: var(--cbm-card-bg);
    border: 1px solid var(--cbm-card-border);
    border-radius: 1.125rem;
    padding: 1.2rem 1.15rem 1rem;
    overflow: hidden;
    box-shadow: var(--cbm-card-shadow);
    transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
}
.cbm-stat-card:hover {
    transform: translateY(-2px);
    border-color: var(--cbm-blue);
}

.cbm-sc-blue,
.cbm-sc-green,
.cbm-sc-orange,
.cbm-sc-cyan,
.cbm-sc-rose,
.cbm-sc-teal { border-top: 1px solid var(--cbm-card-border); }

.cbm-sc-lavender,
.cbm-sc-purple,
.cbm-sc-indigo {
    background: var(--cbm-lavender-surface, #2E2D4D) !important;
    border: 1px solid var(--cbm-lavender-border, #423F73) !important;
}
.cbm-sc-lavender .cbm-stat-label,
.cbm-sc-purple .cbm-stat-label,
.cbm-sc-indigo .cbm-stat-label {
    color: var(--cbm-lavender, #DAD9FB) !important;
}
.cbm-sc-lavender .cbm-stat-value,
.cbm-sc-purple .cbm-stat-value,
.cbm-sc-indigo .cbm-stat-value {
    color: #F5F5F7 !important;
}
.cbm-sc-lavender .cbm-stat-chip,
.cbm-sc-purple .cbm-stat-chip,
.cbm-sc-indigo .cbm-stat-chip {
    background: rgba(218, 217, 251, 0.12) !important;
    color: #DAD9FB !important;
    border-color: rgba(218, 217, 251, 0.25) !important;
}
.cbm-light .cbm-sc-lavender,
.cbm-light .cbm-sc-purple,
.cbm-light .cbm-sc-indigo {
    background: #E4E3FC !important;
    border-color: #C6C4F7 !important;
}
.cbm-light .cbm-sc-lavender .cbm-stat-label,
.cbm-light .cbm-sc-purple .cbm-stat-label,
.cbm-light .cbm-sc-indigo .cbm-stat-label { color: #38366B !important; }
.cbm-light .cbm-sc-lavender .cbm-stat-value,
.cbm-light .cbm-sc-purple .cbm-stat-value,
.cbm-light .cbm-sc-indigo .cbm-stat-value { color: #17161B !important; }
.cbm-light .cbm-sc-lavender .cbm-stat-chip,
.cbm-light .cbm-sc-purple .cbm-stat-chip,
.cbm-light .cbm-sc-indigo .cbm-stat-chip { background: rgba(255, 255, 255, 0.72) !important; color: #38366B !important; border-color: #C6C4F7 !important; }

.cbm-sc-lavender-dark {
    background: var(--cbm-lavender-dark, #38366B) !important;
    border: 1px solid #4A4878 !important;
}
.cbm-sc-lavender-dark .cbm-stat-label {
    color: var(--cbm-lavender, #DAD9FB) !important;
}
.cbm-sc-lavender-dark .cbm-stat-value {
    color: #FFFFFF !important;
}

.cbm-sc-blue-card {
    background: linear-gradient(135deg, #355BF5 0%, #4C73FF 100%) !important;
    border: 1px solid rgba(114, 144, 255, 0.38) !important;
    color: #FFFFFF !important;
    box-shadow: 0 10px 26px -6px rgba(53, 91, 245, 0.38) !important;
}
.cbm-sc-blue-card::before,
.cbm-sc-blue-card::after {
    content: '';
    position: absolute;
    border-radius: 50%;
    pointer-events: none;
    transition: transform .45s cubic-bezier(.22, 1, .36, 1);
}
.cbm-sc-blue-card::before {
    width: 7.5rem;
    height: 7.5rem;
    right: -1.75rem;
    bottom: -2.25rem;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.16) 0%, rgba(255, 255, 255, 0.04) 70%, transparent 100%);
}
.cbm-sc-blue-card::after {
    width: 4.5rem;
    height: 4.5rem;
    right: 2.2rem;
    bottom: -1.2rem;
    background: rgba(255, 255, 255, 0.10);
}
.cbm-sc-blue-card:hover::before { transform: scale(1.08) translate(-3px, -3px); }
.cbm-sc-blue-card:hover::after  { transform: scale(1.12) translate(3px, -2px); }
.cbm-sc-blue-card .cbm-stat-label {
    color: rgba(255, 255, 255, 0.9) !important;
}
.cbm-sc-blue-card .cbm-stat-value {
    color: #FFFFFF !important;
}
.cbm-sc-blue-card .cbm-stat-chip {
    background: rgba(23, 22, 27, 0.24) !important;
    color: #FFFFFF !important;
    border-color: rgba(255, 255, 255, 0.22) !important;
}
.cbm-sc-blue-card .cbm-progress-label {
    color: rgba(255, 255, 255, 0.92) !important;
}
.cbm-sc-blue-card .cbm-progress-track {
    background: rgba(23, 22, 27, 0.28) !important;
}
.cbm-sc-blue-card .cbm-stat-icon {
    background: #D2FC59 !important;
    color: #17161B !important;
    border: none !important;
    border-radius: 999px !important;
    box-shadow: 0 4px 12px rgba(23, 22, 27, 0.18) !important;
}

.cbm-stat-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: .75rem; position: relative; z-index: 1; }
.cbm-stat-label { font-size: .75rem; font-weight: 700; color: var(--cbm-text-muted); letter-spacing: .01em; }
.cbm-stat-icon {
    width: 2.25rem; height: 2.25rem;
    border-radius: 999px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    transition: transform .28s cubic-bezier(.22, 1, .36, 1), background-color .2s ease;
}
.cbm-stat-card:hover .cbm-stat-icon {
    transform: translate(1px, -1px) scale(1.07);
}
.cbm-stat-icon svg { width: 1.2rem; height: 1.2rem; color: currentColor; }
.cbm-si-blue,
.cbm-si-cyan { background: rgba(91, 127, 255, .18); color: #5B7FFF; }
.cbm-light .cbm-si-blue,
.cbm-light .cbm-si-cyan { background: rgba(55, 96, 249, .10); color: #3760F9; }
.cbm-si-green,
.cbm-si-teal { background: #123326; color: #3DDC97; border: 1px solid rgba(61, 220, 151, 0.2); }
.cbm-light .cbm-si-green,
.cbm-light .cbm-si-teal { background: rgba(16, 185, 129, 0.12); color: #059669; border-color: rgba(16, 185, 129, 0.22); }
.cbm-si-orange { background: #3A2A0E; color: #FFB84D; border: 1px solid rgba(255, 184, 77, 0.2); }
.cbm-light .cbm-si-orange { background: rgba(245, 158, 11, 0.12); color: #d97706; border-color: rgba(245, 158, 11, 0.22); }
.cbm-si-rose { background: #3A1A1C; color: #FF6B6B; border: 1px solid rgba(255, 107, 107, 0.2); }
.cbm-light .cbm-si-rose { background: rgba(239, 68, 68, 0.10); color: #dc2626; border-color: rgba(239, 68, 68, 0.22); }
.cbm-si-lime { background: #D2FC59; color: #17161B; }
.cbm-si-purple,
.cbm-si-indigo,
.cbm-si-lavender { background: #38366B; color: #DAD9FB; border: 1px solid #4A4878; }
.cbm-light .cbm-si-purple,
.cbm-light .cbm-si-indigo,
.cbm-light .cbm-si-lavender { background: #DAD9FB; color: #38366B; border: 1px solid #C6C4F7; }
.cbm-lavender-pct { color: #D2FC59; font-weight: 700; }
.cbm-light .cbm-lavender-pct { color: #38366B; }

.cbm-stat-value { font-size: 1.85rem; font-weight: 800; color: var(--cbm-text); line-height: 1.05; margin-bottom: .5rem; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
.cbm-stat-sub-row { display: flex; gap: .4rem; flex-wrap: wrap; }
.cbm-stat-chip {
    font-size: .65rem; font-weight: 600;
    background: var(--cbm-bg-subtle);
    color: var(--cbm-text-muted);
    padding: .175rem .5rem; border-radius: 999px;
    border: 1px solid var(--cbm-card-border);
}

/* ── Progress bar inside card ── */
.cbm-progress-bar-wrap { margin-top: .625rem; }
.cbm-progress-label { display: flex; justify-content: space-between; font-size: .7rem; font-weight: 700; color: var(--cbm-text-muted); margin-bottom: .3rem; }
.cbm-progress-track { height: 5px; border-radius: 999px; background: var(--cbm-divider); overflow: hidden; }
.cbm-progress-fill { height: 100%; border-radius: 999px; transition: width .5s ease; }

/* ── KPI Row ── */
.cbm-kpi-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 14rem), 1fr));
    gap: 1rem;
    margin-bottom: 1.25rem;
}

.cbm-kpi-card {
    background: var(--cbm-card-bg);
    border: 1px solid var(--cbm-card-border);
    border-radius: .95rem;
    padding: .9rem 1.1rem;
    display: flex;
    align-items: center;
    gap: .875rem;
    box-shadow: var(--cbm-card-shadow);
    transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
}
.cbm-kpi-card:hover { transform: translateY(-2px); border-color: var(--cbm-blue); box-shadow: 0 6px 14px rgba(0, 0, 0, .35); }
.cbm-kpi-card.cbm-kpi-lavender,
.cbm-kpi-card.cbm-kpi-purple,
.cbm-kpi-card.cbm-kpi-indigo {
    background: var(--cbm-lavender-surface, #2E2D4D) !important;
    border: 1px solid var(--cbm-lavender-border, #423F73) !important;
}
.cbm-kpi-card.cbm-kpi-lavender .cbm-kpi-label,
.cbm-kpi-card.cbm-kpi-purple .cbm-kpi-label,
.cbm-kpi-card.cbm-kpi-indigo .cbm-kpi-label {
    color: var(--cbm-lavender, #DAD9FB) !important;
}
.cbm-kpi-card.cbm-kpi-lavender .cbm-kpi-value,
.cbm-kpi-card.cbm-kpi-purple .cbm-kpi-value,
.cbm-kpi-card.cbm-kpi-indigo .cbm-kpi-value {
    color: #F5F5F7 !important;
}
.cbm-kpi-card.cbm-kpi-lavender:hover,
.cbm-kpi-card.cbm-kpi-purple:hover,
.cbm-kpi-card.cbm-kpi-indigo:hover {
    border-color: var(--cbm-lavender, #DAD9FB) !important;
}
.cbm-light .cbm-kpi-card.cbm-kpi-lavender,
.cbm-light .cbm-kpi-card.cbm-kpi-purple,
.cbm-light .cbm-kpi-card.cbm-kpi-indigo {
    background: #E4E3FC !important;
    border-color: #C6C4F7 !important;
}
.cbm-light .cbm-kpi-card.cbm-kpi-lavender .cbm-kpi-label,
.cbm-light .cbm-kpi-card.cbm-kpi-purple .cbm-kpi-label,
.cbm-light .cbm-kpi-card.cbm-kpi-indigo .cbm-kpi-label {
    color: #38366B !important;
}
.cbm-light .cbm-kpi-card.cbm-kpi-lavender .cbm-kpi-value,
.cbm-light .cbm-kpi-card.cbm-kpi-purple .cbm-kpi-value,
.cbm-light .cbm-kpi-card.cbm-kpi-indigo .cbm-kpi-value {
    color: #17161B !important;
}
.cbm-light .cbm-kpi-card.cbm-kpi-lavender .cbm-kpi-sub,
.cbm-light .cbm-kpi-card.cbm-kpi-purple .cbm-kpi-sub,
.cbm-light .cbm-kpi-card.cbm-kpi-indigo .cbm-kpi-sub {
    color: #4A4780 !important;
}
.cbm-kpi-card.cbm-kpi-blue-hero {
    position: relative;
    overflow: hidden;
    background: linear-gradient(135deg, #355BF5 0%, #4C73FF 100%) !important;
    border: 1px solid rgba(114, 144, 255, .38) !important;
    color: #FFFFFF !important;
    box-shadow: 0 10px 26px -6px rgba(53, 91, 245, .34) !important;
}
.cbm-kpi-card.cbm-kpi-blue-hero::before {
    content: '';
    position: absolute;
    width: 6.5rem;
    height: 6.5rem;
    right: -1.5rem;
    bottom: -2rem;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(255, 255, 255, .17) 0%, rgba(255, 255, 255, .04) 70%, transparent 100%);
    pointer-events: none;
    transition: transform .45s cubic-bezier(.22, 1, .36, 1);
}
.cbm-kpi-card.cbm-kpi-blue-hero:hover::before { transform: scale(1.08) translate(-3px, -3px); }
.cbm-light .cbm-kpi-card.cbm-kpi-blue-hero {
    background: linear-gradient(135deg, #355BF5 0%, #4C73FF 100%) !important;
    border-color: transparent !important;
    box-shadow: 0 10px 24px -4px rgba(53, 91, 245, .24) !important;
}
.cbm-kpi-card.cbm-kpi-blue-hero .cbm-kpi-label { color: rgba(255, 255, 255, .88) !important; }
.cbm-kpi-card.cbm-kpi-blue-hero .cbm-kpi-value { color: #FFFFFF !important; }
.cbm-kpi-card.cbm-kpi-blue-hero .cbm-kpi-value span { color: rgba(255, 255, 255, .85) !important; }
.cbm-kpi-card.cbm-kpi-blue-hero .cbm-kpi-sub   { color: rgba(255, 255, 255, .88) !important; }
.cbm-kpi-card.cbm-kpi-blue-hero .cbm-kpi-icon  { background: #D2FC59 !important; color: #17161B !important; border: none !important; border-radius: 999px !important; box-shadow: 0 4px 10px rgba(23, 22, 27, .16) !important; }
.cbm-kpi-card.cbm-kpi-blue-hero .cbm-hero-pill { background: rgba(255, 255, 255, .22) !important; color: #FFFFFF !important; font-size: .68rem; font-weight: 800; padding: .14rem .48rem; border-radius: 999px; line-height: 1.2; font-variant-numeric: tabular-nums; }

/* Calibrated FocusFlow "Team tasks: 56" Card — Clean Neutral Bento Card + Crisp Lime Micro-Accent Badge (Never Full-Card Lime Glare) */
.cbm-kpi-card.cbm-kpi-lime-hero {
    background: var(--cbm-card-bg) !important;
    border: 1px solid var(--cbm-card-border) !important;
    color: var(--cbm-text) !important;
}
.cbm-light .cbm-kpi-card.cbm-kpi-lime-hero {
    background: #FFFFFF !important;
    border-color: #E5E8F4 !important;
    box-shadow: var(--cbm-card-shadow) !important;
}
.cbm-kpi-card.cbm-kpi-lime-hero:hover { border-color: var(--cbm-blue) !important; }
.cbm-kpi-card.cbm-kpi-lime-hero .cbm-kpi-label { color: var(--cbm-text-muted) !important; }
.cbm-kpi-card.cbm-kpi-lime-hero .cbm-kpi-value { color: var(--cbm-text) !important; }
.cbm-kpi-card.cbm-kpi-lime-hero .cbm-kpi-value span:not(.cbm-hero-pill) { color: var(--cbm-text-muted) !important; }
.cbm-kpi-card.cbm-kpi-lime-hero .cbm-kpi-sub   { color: var(--cbm-text-muted) !important; }
.cbm-kpi-card.cbm-kpi-lime-hero .cbm-kpi-icon  { background: #D2FC59 !important; color: #17161B !important; border: none !important; border-radius: 999px !important; }
.cbm-kpi-card.cbm-kpi-lime-hero .cbm-hero-pill { background: #D2FC59 !important; color: #17161B !important; font-size: .68rem; font-weight: 800; padding: .14rem .48rem; border-radius: 999px; line-height: 1.2; font-variant-numeric: tabular-nums; }
.cbm-kpi-icon {
    width: 2.3rem; height: 2.3rem;
    border-radius: 999px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    transition: transform .28s cubic-bezier(.22, 1, .36, 1);
}
.cbm-kpi-card:hover .cbm-kpi-icon {
    transform: translate(1px, -1px) scale(1.07);
}
.cbm-kpi-icon svg { width: 1.2rem; height: 1.2rem; color: currentColor; }
.cbm-kpi-label { font-size: .65rem; font-weight: 700; color: var(--cbm-text-muted); text-transform: uppercase; letter-spacing: .05em; }
.cbm-kpi-value { font-size: 1.25rem; font-weight: 800; color: var(--cbm-text); margin-top: .1rem; letter-spacing: -.015em; font-variant-numeric: tabular-nums; }
.cbm-kpi-sub   { font-size: .7rem; color: var(--cbm-text-muted); margin-top: .15rem; font-weight: 500; }

/* ── Charts Row ── */
.cbm-charts-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 26rem), 1fr));
    gap: 1.15rem;
    margin-bottom: 1.25rem;
}
.cbm-charts-row > * { min-width: 0; }

.cbm-chart-card {
    background: var(--cbm-card-bg);
    border: 1px solid var(--cbm-card-border);
    border-radius: 1rem;
    padding: 1.25rem;
    display: flex;
    flex-direction: column;
    box-shadow: var(--cbm-card-shadow);
    transition: box-shadow .2s ease, border-color .2s ease;
}
.cbm-chart-card:hover { box-shadow: 0 6px 18px rgba(15, 23, 42, .12); }

.cbm-card-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem; gap: .5rem; }
.cbm-card-title { font-size: .925rem; font-weight: 700; color: var(--cbm-text); letter-spacing: -.01em; }
.cbm-card-sub   { font-size: .76rem; color: var(--cbm-text-muted); margin-top: .2rem; font-weight: 500; }
.cbm-chart-container { flex: 1; min-height: 13.125rem; position: relative; }

/* ── Donut ── */
.cbm-donut-wrap { position: relative; display: flex; flex-direction: column; align-items: center; }
.cbm-donut-center {
    position: absolute; top: 50%; left: 50%;
    transform: translate(-50%,-50%);
    text-align: center; pointer-events: none;
}
.cbm-donut-center-value { font-size: 1.45rem; font-weight: 800; color: var(--cbm-text); line-height: 1; }
.cbm-donut-center-label { font-size: .65rem; color: var(--cbm-text-muted); font-weight: 600; margin-top: .2rem; }
.cbm-donut-legend { display: flex; flex-direction: column; gap: .45rem; margin-top: .875rem; width: 100%; }
.cbm-donut-legend-item { display: flex; align-items: center; justify-content: space-between; font-size: .775rem; font-weight: 600; }
.cbm-dli-left  { display: flex; align-items: center; gap: .45rem; color: var(--cbm-text); }
.cbm-dli-dot   { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
.cbm-dli-val   { font-weight: 700; color: var(--cbm-text); }
.cbm-dli-detail{ font-size: .675rem; color: var(--cbm-text-muted); padding-left: 1.125rem; margin-top: .1rem; }

/* ── Legend ── */
.cbm-legend { display: flex; align-items: center; gap: .625rem; flex-wrap: wrap; }
.cbm-legend-item { display: flex; align-items: center; gap: .3rem; font-size: .7rem; font-weight: 600; color: var(--cbm-text-muted); }
.cbm-legend-dot { width: .45rem; height: .45rem; border-radius: 50%; }

/* ── AC Type Cards ── */
.cbm-ac-type-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 13rem), 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}
.cbm-period-tabs { display: inline-flex; gap: .25rem; padding: .25rem; margin-bottom: 1rem; background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: .75rem; }
.cbm-range-pill { display: inline-flex; align-items: center; gap: .5rem; background: var(--cbm-nav-active); border: 1px solid var(--cbm-card-border); border-radius: .75rem; padding: .45rem .9rem; font-size: .8rem; font-weight: 600; color: var(--cbm-nav-active-t); }
.cbm-range-pill svg { width: 1rem; height: 1rem; }
.cbm-ac-mini { display: flex; gap: .5rem; flex-wrap: wrap; margin-top: .75rem; }
[wire\:loading].cbm-loading { opacity: .6; }

.cbm-ac-card {
    background: var(--cbm-card-bg);
    border: 1px solid var(--cbm-card-border);
    border-radius: .95rem;
    padding: 1.1rem;
    box-shadow: var(--cbm-card-shadow);
    transition: transform .2s ease;
}
.cbm-ac-card:hover { transform: translateY(-2px); }
.cbm-ac-card-header { display: flex; align-items: center; gap: .625rem; margin-bottom: .875rem; }
.cbm-ac-type-badge {
    display: inline-flex; align-items: center; gap: .3rem;
    padding: .25rem .625rem; border-radius: .45rem;
    font-size: .65rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em;
}
.cbm-ac-stat-row { display: flex; justify-content: space-between; align-items: center; }
.cbm-ac-big-num { font-size: 2.1rem; font-weight: 800; color: var(--cbm-text); letter-spacing: -.02em; line-height: 1; }
.cbm-ac-sub-col { display: flex; flex-direction: column; gap: .2rem; align-items: flex-end; }
.cbm-ac-sub-item { font-size: .7rem; font-weight: 600; }

/* ── Bottom Table ── */
.cbm-bottom-table {
    background: var(--cbm-card-bg);
    border: 1px solid var(--cbm-card-border);
    border-radius: 1rem;
    padding: 1.25rem;
    box-shadow: var(--cbm-card-shadow);
    overflow: hidden;
}

/* ── Badge ── */
.cbm-badge-open   { background: #3A1A1C; color: #FF9E9E; border: 1px solid rgba(255,107,107,.3); padding: .25rem .6rem; border-radius: .375rem; font-weight: 700; font-size: .7rem; }
.cbm-badge-closed { background: #123326; color: #7BEBB8; border: 1px solid rgba(61,220,151,.3); padding: .25rem .6rem; border-radius: .375rem; font-weight: 700; font-size: .7rem; }
.cbm-light .cbm-badge-open   { background: rgba(220, 38, 38, .08); color: #b91c1c; border-color: rgba(220, 38, 38, .25); }
.cbm-light .cbm-badge-closed { background: rgba(22, 163, 74, .10); color: #15803d; border-color: rgba(22, 163, 74, .30); }

/* ── Operational Summary Box (formerly Insight Box) ── */
.cbm-insight-box {
    background: var(--cbm-card-bg);
    border: 1px solid var(--cbm-card-border);
    border-radius: 1rem;
    padding: 1.25rem 1.4rem;
    margin-bottom: 1.35rem;
    box-shadow: var(--cbm-card-shadow);
    position: relative;
    overflow: hidden;
}
.cbm-insight-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: .75rem;
    padding-bottom: .9rem;
    border-bottom: 1px solid var(--cbm-divider);
    margin-bottom: 1.1rem;
}
.cbm-insight-title {
    font-size: 1rem;
    font-weight: 700;
    color: var(--cbm-text);
    display: flex;
    align-items: center;
    gap: .55rem;
    letter-spacing: -.01em;
}
.cbm-insight-sub {
    font-size: .78rem;
    color: var(--cbm-text-muted);
    margin-top: .15rem;
}
.cbm-insight-badge {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    padding: .3rem .7rem;
    border-radius: 999px;
    font-size: .7rem;
    font-weight: 700;
    letter-spacing: .03em;
    text-transform: uppercase;
}
.cbm-insight-optimal {
    background: #123326;
    color: #7BEBB8;
    border: 1px solid rgba(61, 220, 151, 0.3);
}
.cbm-insight-warning {
    background: #3A2A0E;
    color: #FFD08A;
    border: 1px solid rgba(255, 184, 77, 0.3);
}
.cbm-insight-critical {
    background: #3A1A1C;
    color: #FF9E9E;
    border: 1px solid rgba(255, 107, 107, 0.3);
}
.cbm-light .cbm-insight-optimal {
    background: rgba(22, 163, 74, 0.10);
    color: #15803d;
    border-color: rgba(22, 163, 74, 0.25);
}
.cbm-light .cbm-insight-warning {
    background: rgba(217, 119, 6, 0.10);
    color: #b45309;
    border-color: rgba(217, 119, 6, 0.25);
}
.cbm-light .cbm-insight-critical {
    background: rgba(220, 38, 38, 0.10);
    color: #b91c1c;
    border-color: rgba(220, 38, 38, 0.25);
}
.cbm-insight-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1rem;
}
@media (min-width: 48rem) {
    .cbm-insight-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .cbm-insight-grid > .cbm-insight-col:nth-child(3) { grid-column: 1 / -1; }
}
@media (min-width: 80rem) {
    .cbm-insight-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .cbm-insight-grid > .cbm-insight-col:nth-child(3) { grid-column: auto; }
}
.cbm-insight-col {
    background: var(--cbm-bg-subtle);
    border: 1px solid var(--cbm-card-border);
    border-radius: .75rem;
    padding: 1rem;
    display: flex;
    flex-direction: column;
}
.cbm-insight-col-lavender {
    background: var(--cbm-lavender-surface, #2E2D4D);
    border-color: var(--cbm-lavender-border, #423F73);
}
.cbm-light .cbm-insight-col-lavender {
    background: #EAE9FD;
    border-color: #C6C4F7;
}
.cbm-insight-col-title {
    font-size: .78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
    margin-bottom: .75rem;
    display: flex;
    align-items: center;
    gap: .45rem;
}
.cbm-insight-list {
    display: flex;
    flex-direction: column;
    gap: .55rem;
    font-size: .8rem;
    color: var(--cbm-text);
    line-height: 1.5;
}
.cbm-insight-list-item {
    display: flex;
    align-items: flex-start;
    gap: .5rem;
}
.cbm-insight-list-item::before {
    content: '•';
    color: var(--cbm-blue);
    font-size: 1rem;
    line-height: 1.1;
}
.cbm-rec-card {
    background: var(--cbm-card-bg);
    border: 1px solid var(--cbm-card-border);
    border-radius: .55rem;
    padding: .7rem .8rem;
    margin-bottom: .45rem;
}
.cbm-rec-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: .25rem;
}
.cbm-rec-badge {
    font-size: .65rem;
    font-weight: 700;
    padding: .15rem .45rem;
    border-radius: .35rem;
}

/* ── Advanced Charts Subtabs ── */
.cbm-subtabs-nav {
    display: flex;
    gap: .35rem;
    padding: .3rem;
    background: var(--cbm-bg-subtle);
    border: 1px solid var(--cbm-card-border);
    border-radius: .7rem;
    margin-bottom: 1.15rem;
    overflow-x: auto;
}
.cbm-subtab-btn {
    padding: .45rem .9rem;
    font-size: .78rem;
    font-weight: 600;
    border-radius: .5rem;
    cursor: pointer;
    border: 1px solid transparent;
    background: transparent;
    color: var(--cbm-text-muted);
    transition: all .18s ease;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    gap: .4rem;
}
.cbm-subtab-btn:hover {
    color: var(--cbm-text);
    background: var(--cbm-nav-hover);
}
.cbm-subtab-btn.active {
    background: var(--cbm-lime, #D2FC59);
    color: var(--cbm-lime-text, #17161B);
    border-color: #D2FC59;
    font-weight: 800;
}
.cbm-light .cbm-subtab-btn.active {
    background: #17161B;
    color: #FFFFFF;
    border-color: #17161B;
}

/* ── Heatmap Grid ── */
.cbm-heatmap-wrap {
    overflow-x: auto;
    padding: .5rem 0;
}
.cbm-heatmap-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 6px;
    font-size: .8rem;
}
.cbm-heatmap-table th {
    font-size: .72rem;
    font-weight: 700;
    color: var(--cbm-text-muted);
    text-transform: uppercase;
    padding: .4rem;
    text-align: center;
}
.cbm-heatmap-table td.header-col {
    text-align: left;
    font-weight: 600;
    color: var(--cbm-text);
    white-space: nowrap;
}
.cbm-heatmap-cell {
    height: 46px;
    border-radius: 8px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: .8rem;
    transition: transform .18s ease, box-shadow .18s ease;
    cursor: default;
}
.cbm-heatmap-cell:hover {
    transform: scale(1.02);
    z-index: 2;
}

/* ── DJA NSRDI 30-Day Heatmap ── */
.cbm-nsrdi-hm-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: .75rem 1rem;
    margin-bottom: .9rem;
}
.cbm-nsrdi-hm-title {
    font-size: .95rem;
    font-weight: 800;
    color: var(--cbm-text);
    display: flex;
    align-items: center;
    gap: .5rem;
}
.cbm-nsrdi-hm-dot {
    display: inline-block;
    width: .5rem;
    height: .5rem;
    border-radius: 9999px;
    background: #10b981;
    flex-shrink: 0;
}
.cbm-nsrdi-hm-sub {
    font-size: .74rem;
    color: var(--cbm-text-muted);
    margin-top: .15rem;
}
.cbm-nsrdi-hm-chips {
    display: flex;
    align-items: center;
    gap: .5rem;
    flex-wrap: wrap;
}
.cbm-nsrdi-hm-chip-primary {
    background: rgba(16, 185, 129, .14);
    color: #10b981;
    border-color: rgba(16, 185, 129, .3);
    font-weight: 700;
}
.cbm-nsrdi-hm-chip-muted {
    background: var(--cbm-bg-subtle);
    color: var(--cbm-text-muted);
    border-color: var(--cbm-card-border);
    font-weight: 600;
}
.cbm-nsrdi-hm-legend {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    font-size: .68rem;
    color: var(--cbm-text-muted);
    background: var(--cbm-bg-subtle);
    padding: .24rem .55rem;
    border-radius: 999px;
    border: 1px solid var(--cbm-card-border);
}
.cbm-nsrdi-hm-legend-swatch {
    display: inline-block;
    width: 11px;
    height: 11px;
    border-radius: 3px;
}
.cbm-nsrdi-hm-scroll {
    overflow-x: auto;
    max-width: 100%;
    border: 1px solid var(--cbm-card-border);
    border-radius: .75rem;
    background: var(--cbm-card-bg);
    scrollbar-width: thin;
    scrollbar-color: var(--cbm-card-border) transparent;
}
.cbm-nsrdi-hm-scroll::-webkit-scrollbar { height: 7px; }
.cbm-nsrdi-hm-scroll::-webkit-scrollbar-track { background: transparent; }
.cbm-nsrdi-hm-scroll::-webkit-scrollbar-thumb {
    background: var(--cbm-card-border);
    border-radius: 999px;
}
.cbm-nsrdi-hm-table {
    width: max-content;
    min-width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: .74rem;
    text-align: center;
    font-variant-numeric: tabular-nums;
}
.cbm-nsrdi-hm-table th,
.cbm-nsrdi-hm-table td {
    border-bottom: 1px solid var(--cbm-divider);
    border-right: 1px solid var(--cbm-divider);
}
.cbm-nsrdi-hm-table thead th {
    background: var(--cbm-bg-subtle);
    color: var(--cbm-text-muted);
}
.cbm-nsrdi-hm-month-th {
    padding: .35rem .5rem;
    font-size: .64rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    text-align: left;
    color: var(--cbm-text-muted);
}
.cbm-nsrdi-hm-day-th {
    padding: .38rem .22rem;
    min-width: 2.55rem;
    font-weight: 600;
}
.cbm-nsrdi-hm-weekday {
    font-size: .58rem;
    text-transform: uppercase;
    opacity: .72;
    line-height: 1.1;
}
.cbm-nsrdi-hm-daynum {
    font-size: .74rem;
    font-weight: 700;
    line-height: 1.25;
}
.cbm-nsrdi-hm-table th.is-month-start,
.cbm-nsrdi-hm-table td.is-month-start {
    border-left: 1px solid var(--cbm-card-border);
}
.cbm-nsrdi-hm-table th.is-weekend,
.cbm-nsrdi-hm-table td.is-weekend {
    background: rgba(148, 163, 184, .05);
}
.cbm-nsrdi-hm-table th.is-today {
    background: rgba(59, 130, 246, .12);
    color: #3b82f6;
}
.cbm-nsrdi-hm-table td.is-today {
    background: rgba(59, 130, 246, .05);
}
.cbm-nsrdi-hm-table tbody td {
    padding: .32rem .22rem;
    transition: background-color .15s ease;
}
.cbm-nsrdi-hm-table tbody tr:hover td {
    background: rgba(16, 185, 129, .05);
}
.cbm-nsrdi-hm-sticky-left {
    position: sticky;
    left: 0;
    z-index: 2;
    background: var(--cbm-card-bg) !important;
    border-right: 1px solid var(--cbm-card-border) !important;
    box-shadow: 4px 0 10px -6px rgba(0, 0, 0, .28);
    text-align: left !important;
    min-width: 6.25rem;
    padding: .45rem .8rem !important;
    white-space: nowrap;
}
.cbm-nsrdi-hm-sticky-right {
    position: sticky;
    right: 0;
    z-index: 2;
    background: var(--cbm-card-bg) !important;
    border-left: 1px solid var(--cbm-card-border) !important;
    border-right: none !important;
    box-shadow: -4px 0 10px -6px rgba(0, 0, 0, .28);
    text-align: center !important;
    min-width: 4.5rem;
    padding: .45rem .75rem !important;
    white-space: nowrap;
}
.cbm-nsrdi-hm-table thead .cbm-nsrdi-hm-sticky-left,
.cbm-nsrdi-hm-table thead .cbm-nsrdi-hm-sticky-right {
    z-index: 4;
    background: var(--cbm-bg-subtle) !important;
    font-size: .68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .04em;
    color: var(--cbm-text-muted);
    vertical-align: middle;
}
.cbm-nsrdi-hm-table tbody tr:hover .cbm-nsrdi-hm-sticky-left,
.cbm-nsrdi-hm-table tbody tr:hover .cbm-nsrdi-hm-sticky-right {
    background: var(--cbm-bg-subtle) !important;
}
.cbm-nsrdi-hm-station {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    font-weight: 800;
    color: var(--cbm-text);
    letter-spacing: .02em;
}
.cbm-nsrdi-hm-station-sq {
    display: inline-block;
    width: .4rem;
    height: .4rem;
    border-radius: 2px;
    background: #10b981;
    flex-shrink: 0;
}
.cbm-nsrdi-hm-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 2rem;
    height: 1.7rem;
    padding: 0 .35rem;
    border-radius: .375rem;
    font-weight: 800;
    font-size: .72rem;
    line-height: 1;
    box-shadow: 0 1px 2px rgba(0, 0, 0, .08);
    cursor: default;
}
.cbm-nsrdi-hm-empty {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 2rem;
    height: 1.7rem;
    color: var(--cbm-text-sub);
    opacity: .38;
    font-size: .75rem;
}
.cbm-nsrdi-hm-row-total {
    font-weight: 800;
    color: #10b981;
    font-size: .8rem;
}
.cbm-nsrdi-hm-table tfoot th,
.cbm-nsrdi-hm-table tfoot td {
    background: var(--cbm-bg-subtle);
    border-top: 1px solid var(--cbm-card-border);
    border-bottom: none;
    padding: .48rem .22rem;
    font-weight: 800;
}
.cbm-nsrdi-hm-table tfoot .cbm-nsrdi-hm-sticky-left,
.cbm-nsrdi-hm-table tfoot .cbm-nsrdi-hm-sticky-right {
    background: var(--cbm-bg-subtle) !important;
}
.cbm-nsrdi-hm-grand-total {
    color: #10b981;
    font-size: .88rem;
    font-weight: 800;
}
.cbm-nsrdi-hm-empty-state {
    padding: 2rem 1rem !important;
    text-align: center;
    color: var(--cbm-text-muted);
    border-right: none !important;
}

/* ── Annotated Timeline ── */
.cbm-timeline-wrap {
    position: relative;
    padding-left: 1.85rem;
    display: flex;
    flex-direction: column;
    gap: .85rem;
}
.cbm-timeline-wrap::before {
    content: '';
    position: absolute;
    top: .5rem; bottom: .5rem; left: .6rem;
    width: 2px;
    background: var(--cbm-divider);
}
.cbm-timeline-node {
    position: relative;
    background: var(--cbm-bg-subtle);
    border: 1px solid var(--cbm-card-border);
    border-radius: .75rem;
    padding: .8rem 1.05rem;
    transition: border-color .18s ease;
}
.cbm-timeline-node:hover {
    border-color: rgba(59, 130, 246, .35);
}
.cbm-timeline-dot {
    position: absolute;
    left: -1.6rem;
    top: 1.05rem;
    width: 10px; height: 10px;
    border-radius: 50%;
    background: var(--cbm-blue);
    border: 2px solid var(--cbm-card-bg);
}

/* ── Table Chart Matrix ── */
.cbm-table-chart-wrap {
    overflow-x: auto;
}
.cbm-table-chart {
    width: 100%;
    border-collapse: collapse;
    font-size: .8125rem;
}
.cbm-table-chart th {
    padding: .75rem 1rem;
    text-align: left;
    font-size: .7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: var(--cbm-text-muted);
    border-bottom: 1px solid var(--cbm-divider);
}
.cbm-table-chart td {
    padding: .8rem 1rem;
    border-bottom: 1px solid var(--cbm-divider);
    color: var(--cbm-text);
}
.cbm-table-chart tr:hover td {
    background: var(--cbm-row-hover);
}

/* ── Fluid & Smooth GPU Transitions ── */
.cbm-fluid-wrapper {
    transition: opacity 0.2s ease, filter 0.2s ease;
    will-change: opacity;
}
.cbm-loading-state {
    opacity: 0.65;
    filter: saturate(0.85);
    pointer-events: none;
}

.cbm-fade-enter {
    transition: opacity 0.2s ease, transform 0.2s ease;
}
.cbm-fade-enter-start {
    opacity: 0;
    transform: translateY(4px);
}
.cbm-fade-enter-end {
    opacity: 1;
    transform: translateY(0);
}

/* ── AOC Segmented Pill Tabs ── */
.cbm-aoc-tabs {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.25rem;
    background: var(--cbm-bg-subtle);
    border: 1px solid var(--cbm-card-border);
    border-radius: 0.65rem;
    flex-wrap: wrap;
}
.cbm-aoc-tab-btn {
    padding: 0.4rem 0.85rem;
    font-size: 0.75rem;
    font-weight: 600;
    border-radius: 0.45rem;
    cursor: pointer;
    border: 1px solid transparent;
    background: transparent;
    color: var(--cbm-text-muted);
    transition: all 0.16s ease;
    white-space: nowrap;
}
.cbm-aoc-tab-btn:hover {
    color: var(--cbm-text);
    background: var(--cbm-nav-hover);
}
.cbm-aoc-tab-btn.active {
    background: var(--cbm-lime, #D2FC59);
    color: var(--cbm-lime-text, #17161B);
    border-color: #D2FC59;
    font-weight: 800;
}
.cbm-light .cbm-aoc-tab-btn.active {
    background: #17161B;
    color: #FFFFFF;
    border-color: #17161B;
}

/* ── Filter Select Dropdowns (Dark & Light Mode) ── */
.cbm-filter-select {
    background-color: var(--cbm-input-bg);
    color: var(--cbm-text);
    border: 1px solid var(--cbm-input-border);
    border-radius: 0.45rem;
    transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
    cursor: pointer;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%23A09FAB' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
    background-position: right 0.45rem center;
    background-repeat: no-repeat;
    background-size: 1.15em 1.15em;
    padding-right: 1.85rem !important;
}
.cbm-filter-select:focus {
    outline: none;
    border-color: var(--cbm-blue) !important;
    box-shadow: 0 0 0 2px var(--cbm-blue-glow);
}
.cbm-filter-select option {
    background-color: var(--cbm-card-bg);
    color: var(--cbm-text);
}
.cbm-light .cbm-filter-select {
    background-color: #FFFFFF !important;
    color: #17161B !important;
    border-color: #DEE0ED !important;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%2317161B' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
}
.cbm-light .cbm-filter-select option {
    background-color: #FFFFFF !important;
    color: #17161B !important;
}

/* ── Smooth Table Row Hover ── */
.cbm-row-hover {
    transition: background-color 0.15s ease;
}
.cbm-row-hover:hover {
    background-color: var(--cbm-row-hover) !important;
}
.cbm-table-scroll-fluid {
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
}
.cbm-table-scroll-fluid::-webkit-scrollbar { display: none; }

/* ── Responsive Dashboard Filter Bar & All-Device Fluid Polish ── */
.cbm-dash-controls {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: .75rem;
    margin-bottom: 1rem;
}
.cbm-dash-filter-bar {
    display: flex;
    align-items: center;
    gap: .5rem;
    flex-wrap: wrap;
    background: var(--cbm-card-bg);
    border: 1px solid var(--cbm-card-border);
    box-shadow: var(--cbm-card-shadow);
    border-radius: .75rem;
    padding: .4rem .65rem;
    max-width: 100%;
}
.cbm-dash-filter-item {
    display: flex;
    align-items: center;
    gap: .35rem;
    min-width: 0;
}
.cbm-dash-filter-item select {
    max-width: 100%;
    min-width: 0;
}
@media (max-width: 767px) {
    .cbm-tabs-container {
        top: 3.75rem;
        margin-bottom: 1.25rem;
        padding: .35rem .45rem;
        scroll-snap-type: x proximity;
    }
    .cbm-tab-btn {
        scroll-snap-align: start;
        padding: .45rem .85rem;
        font-size: .78rem;
    }
    .cbm-dash-controls {
        flex-direction: column;
        align-items: stretch;
    }
    .cbm-dash-filter-bar {
        width: 100%;
    }
    .cbm-dash-filter-item {
        flex: 1 1 11rem;
    }
    .cbm-dash-filter-item select {
        flex: 1 1 auto;
        width: 100%;
    }
    .cbm-chart-card { padding: 1rem; }
    .cbm-chart-container { min-height: 11.5rem; }
    .cbm-insight-box { padding: 1rem; }
    .cbm-bottom-table { padding: .9rem; }
    .cbm-nsrdi-hm-sticky-left { min-width: 5rem; padding: .4rem .55rem !important; }
    .cbm-nsrdi-hm-sticky-right { min-width: 3.75rem; padding: .4rem .55rem !important; }
    .cbm-nsrdi-hm-day-th { min-width: 2.25rem; }
    .cbm-stat-value { font-size: 1.55rem; }
    .cbm-ac-big-num { font-size: 1.75rem; }
}
@media (max-width: 479px) {
    .cbm-stats-grid,
    .cbm-kpi-row {
        grid-template-columns: minmax(0, 1fr);
        gap: .75rem;
    }
    .cbm-stats-grid-6,
    .cbm-ac-type-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .65rem;
    }
    .cbm-range-pill {
        width: 100%;
        justify-content: center;
    }
}
</style>
