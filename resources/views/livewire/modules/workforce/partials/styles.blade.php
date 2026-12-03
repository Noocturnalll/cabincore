<style>
    .visually-hidden:where(:not(:focus-within, :active)) {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip-path: inset(50%);
        white-space: nowrap;
    }
    .wf-wrap { display:flex; flex-direction:column; gap:1rem; }
    .wf-tabs { display:flex; flex-wrap:wrap; gap:.45rem; border-bottom:1px solid var(--cbm-divider); padding-bottom:.6rem; }
    .wf-tab { position:relative; display:inline-flex; align-items:center; gap:.4rem; border:1px solid var(--cbm-card-border); background:var(--cbm-card-bg); color:var(--cbm-text-muted); padding:.48rem 1rem; border-radius:999px; font-size:.82rem; font-weight:700; cursor:pointer; transition:all .15s; text-decoration:none; }
    .wf-tab:hover { color:var(--cbm-text); background:var(--cbm-nav-hover); border-color:#5B7FFF; }
    .wf-tab.on { background:var(--cbm-lime, #D2FC59); color:#17161B; border-color:transparent; font-weight:800; box-shadow:0 2px 10px rgba(210,252,89,.22); }
    .cbm-light .wf-tab.on { background:#17161B; color:#FFFFFF; border-color:#17161B; }
    .wf-tab[role="tab"][aria-selected="true"]::after { display:none; }
    .wf-tab-count { font-size:.72rem; font-weight:800; background:rgba(222,224,237,.16); padding:.08rem .46rem; border-radius:999px; }
    .cbm-light .wf-tab-count { background:#DEE0ED; color:#252943; }
    .wf-tab.on .wf-tab-count { background:#17161B; color:#D2FC59; }
    .cbm-light .wf-tab.on .wf-tab-count { background:#FFFFFF; color:#17161B; }
    .wf-kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 10.5rem),1fr)); gap:.85rem; }
    .wf-kpi { background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:1.125rem; padding:1rem 1.15rem; box-shadow:var(--cbm-card-shadow); min-width:0; }
    .wf-kpi-t { font-size:.72rem; font-weight:700; letter-spacing:.01em; color:var(--cbm-text-muted); }
    .wf-kpi-v { font-size:1.6rem; font-weight:800; color:var(--cbm-text); line-height:1.15; margin:.3rem 0; letter-spacing:-.02em; }
    .wf-kpi-s { font-size:.72rem; color:var(--cbm-text-muted); }
    .wf-siblings { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 13rem),1fr)); gap:.75rem; }
    .wf-sibling { display:flex; flex-direction:column; gap:.4rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:1.125rem; padding:1rem 1.15rem; text-decoration:none; color:var(--cbm-text); transition:border-color .15s, transform .15s; }
    .wf-sibling:hover { border-color:#5B7FFF; transform:translateY(-2px); }
    .wf-sibling.active { background:var(--cbm-card-bg-elevated, #2C2B33); border-color:#5B7FFF; color:#FFFFFF; }
    .wf-sibling.active .wf-sibling-name,
    .wf-sibling.active .wf-sibling-meta { color:#FFFFFF; }
    .cbm-light .wf-sibling.active { background:#17161B; border-color:#17161B; color:#FFFFFF; }
    .cbm-light .wf-sibling.active .wf-sibling-name,
    .cbm-light .wf-sibling.active .wf-sibling-meta { color:#FFFFFF; }
    .wf-sibling-top { display:flex; align-items:center; justify-content:space-between; gap:.5rem; }
    .wf-sibling-name { font-size:.88rem; font-weight:800; color:var(--cbm-text); }
    .wf-sibling-meta { display:flex; flex-wrap:wrap; gap:.45rem; font-size:.73rem; color:var(--cbm-text-muted); }
    .wf-badge { display:inline-flex; align-items:center; gap:.25rem; padding:.18rem .58rem; border-radius:999px; font-size:.72rem; font-weight:700; white-space:nowrap; }
    .wf-badge-pending,
    .wf-badge-asm,
    .wf-badge-cuti { background:#3A2A0E; color:#FFD08A; border:1px solid rgba(255,184,77,.3); }
    .wf-badge-approved,
    .wf-badge-tr,
    .wf-badge-spd { background:#123326; color:#7BEBB8; border:1px solid rgba(61,220,151,.3); }
    .wf-badge-info { background:#1E2447; color:#9DB2FF; border:1px solid rgba(91,127,255,.3); }
    .cbm-light .wf-badge-approved,
    .cbm-light .wf-badge-tr,
    .cbm-light .wf-badge-spd { background:rgba(22,163,74,.10); color:#15803d; border-color:rgba(22,163,74,.3); }
    .cbm-light .wf-badge-info { background:rgba(37,99,235,.10); color:#1d4ed8; border-color:rgba(37,99,235,.3); }
    .cbm-light .wf-badge-pending,
    .cbm-light .wf-badge-asm,
    .cbm-light .wf-badge-cuti { background:rgba(217,119,6,.10); color:#b45309; border-color:rgba(217,119,6,.3); }
    .wf-badge-rejected,
    .wf-badge-sakit { background:#3A1A1C; color:#FF9E9E; border:1px solid rgba(255,107,107,.3); }
    .cbm-light .wf-badge-rejected,
    .cbm-light .wf-badge-sakit { background:rgba(220,38,38,.10); color:#dc2626; }
    .wf-badge-cancelled { background:#2C2B33; color:var(--cbm-text-muted); border:1px solid #34333C; }
    .cbm-light .wf-badge-cancelled { background:#F1F5F9; color:#64748B; border-color:#CBD5E1; }
    .wf-badge-neutral { background:#2C2B33; color:var(--cbm-text); border:1px solid #34333C; }
    .cbm-light .wf-badge-neutral { background:#E5E8F4; color:#17161B; border-color:#CBD5E1; }
    .wf-badge-danger { background:#3A1A1C; color:#FF9E9E; border:1px solid rgba(255,107,107,.3); }
    .cbm-light .wf-badge-danger { background:rgba(220,38,38,.10); color:#dc2626; border-color:rgba(220,38,38,.25); }
    .wf-btn { display:inline-flex; align-items:center; gap:.35rem; border:1px solid var(--cbm-card-border); background:var(--cbm-input-bg); color:var(--cbm-text); padding:.42rem .85rem; border-radius:999px; font-size:.78rem; font-weight:600; cursor:pointer; transition:all .15s; text-decoration:none; }
    .wf-btn:hover { border-color:#5B7FFF; background:var(--cbm-nav-hover); }
    .wf-btn-xs { padding:.28rem .68rem; font-size:.73rem; border-radius:999px; }
    .wf-btn-primary { background:var(--cbm-lime, #D2FC59); color:#17161B; border-color:transparent; font-weight:800; box-shadow:0 2px 10px rgba(210,252,89,.22); }
    .wf-btn-primary:hover { filter:brightness(0.95); color:#17161B; }
    .cbm-light .wf-btn-primary { background:#17161B; color:#FFFFFF; border-color:#17161B; }
    .wf-btn-success { background:#123326; color:#7BEBB8; border:1px solid rgba(61,220,151,.3); font-weight:700; }
    .wf-btn-success:hover { filter:brightness(1.1); color:#7BEBB8; }
    .cbm-light .wf-btn-success { background:#15803d; color:#FFFFFF; }
    .wf-btn-danger { background:transparent; color:var(--cbm-text-muted); border-color:var(--cbm-card-border); }
    .wf-btn-danger:hover { border-color:#FF6B6B; color:#FF6B6B; }
    .wf-btn-warn { background:#3A2A0E; color:#FFD08A; border:1px solid rgba(255,184,77,.3); font-weight:700; }
    .wf-toolbar { display:flex; flex-wrap:wrap; gap:.6rem; align-items:center; justify-content:space-between; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:1.125rem; padding:.85rem 1.1rem; }
    .wf-group { display:flex; flex-wrap:wrap; gap:.45rem; align-items:center; }
    .wf-modal-backdrop { position:fixed; inset:0; background:var(--cbm-overlay-bg); backdrop-filter:blur(6px); z-index:1200; display:flex; align-items:center; justify-content:center; padding:1rem; }
    .wf-modal { width:100%; max-width:44rem; background:var(--cbm-card-bg-elevated, #2C2B33); border:1px solid var(--cbm-card-border); border-radius:1.25rem; padding:1.35rem; box-shadow:0 20px 50px rgba(0,0,0,.6); max-height:90vh; overflow-y:auto; }
    .wf-emp-list { border:1px solid var(--cbm-input-border); border-radius:.75rem; max-height:11.5rem; overflow-y:auto; background:var(--cbm-input-bg); }
    .wf-emp-item { display:flex; align-items:center; justify-content:space-between; gap:.5rem; padding:.45rem .75rem; border-bottom:1px solid var(--cbm-divider); font-size:.78rem; cursor:pointer; }
    .wf-emp-item:hover { background:var(--cbm-nav-hover); }
    .wf-emp-item.selected { background:rgba(91,127,255,.14); }
    .wf-notice { padding:.65rem .9rem; border-radius:.75rem; font-size:.79rem; border:1px solid rgba(91,127,255,.35); background:rgba(91,127,255,.1); color:var(--cbm-text); }
    @media (max-width: 639px) {
        .wf-toolbar { padding:.7rem .85rem; gap:.55rem; }
        .wf-group { width:100%; }
        .wf-group > input,
        .wf-group > select { flex:1 1 8.5rem; min-width:0; max-width:100%; }
        .wf-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); gap:.6rem; }
        .wf-kpi { padding:.85rem .9rem; }
        .wf-kpi-v { font-size:1.35rem; }
    }
</style>
