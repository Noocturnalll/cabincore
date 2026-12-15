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
    .wf-tab:hover { color:var(--cbm-text); background:var(--cbm-nav-hover); border-color:var(--cbm-blue); }
    .wf-tab.on { background:var(--cbm-primary, #D2FC59); color:var(--cbm-primary-text, #17161B); border-color:transparent; font-weight:800; box-shadow:0 2px 10px rgba(210,252,89,.22); }
    .cbm-light .wf-tab.on { background:var(--cbm-primary, #17161B); color:var(--cbm-primary-text, #FFFFFF); border-color:var(--cbm-primary, #17161B); box-shadow:0 2px 8px rgba(23,22,27,.15); }
    .wf-tab[role="tab"][aria-selected="true"]::after { display:none; }
    .wf-tab-count { font-size:.72rem; font-weight:800; background:var(--cbm-bg-subtle); color:var(--cbm-text); padding:.08rem .46rem; border-radius:999px; }
    .wf-tab.on .wf-tab-count { background:#17161B; color:var(--cbm-lime, #D2FC59); }
    .cbm-light .wf-tab.on .wf-tab-count { background:var(--cbm-lime, #CCF952); color:#17161B; }
    .wf-kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 10.5rem),1fr)); gap:.85rem; }
    .wf-kpi { background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:1.125rem; padding:1rem 1.15rem; box-shadow:var(--cbm-card-shadow); min-width:0; transition:border-color .15s ease, transform .15s ease; }
    .wf-kpi:hover { border-color:var(--cbm-blue); }
    .wf-kpi-t { font-size:.72rem; font-weight:700; letter-spacing:.01em; color:var(--cbm-text-muted); }
    .wf-kpi-v { font-size:1.6rem; font-weight:800; color:var(--cbm-text); line-height:1.15; margin:.3rem 0; letter-spacing:-.02em; }
    .wf-kpi-s { font-size:.72rem; color:var(--cbm-text-muted); }
    .wf-siblings { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 13rem),1fr)); gap:.75rem; }
    .wf-sibling { display:flex; flex-direction:column; gap:.4rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:1.125rem; padding:1rem 1.15rem; text-decoration:none; color:var(--cbm-text); box-shadow:var(--cbm-card-shadow); transition:border-color .15s, transform .15s, box-shadow .15s; }
    .wf-sibling:hover { border-color:var(--cbm-blue); transform:translateY(-2px); }
    .wf-sibling.active { background:linear-gradient(135deg, var(--cbm-blue-strong, #3F5FE0) 0%, var(--cbm-blue, #5B7FFF) 100%); border-color:transparent; color:#FFFFFF; box-shadow:0 10px 24px -8px rgba(63,95,224,.42); }
    .cbm-light .wf-sibling.active { background:linear-gradient(135deg, var(--cbm-blue-strong, #2D50E6) 0%, var(--cbm-blue, #365CF5) 100%); border-color:transparent; color:#FFFFFF; box-shadow:0 10px 24px -8px rgba(54,92,245,.32); }
    .wf-sibling.active .wf-sibling-name { color:#FFFFFF; }
    .wf-sibling.active .wf-sibling-meta { color:rgba(255,255,255,.88); }
    .wf-sibling.active .wf-badge { background:var(--cbm-lime, #D2FC59); color:var(--cbm-lime-text, #17161B); border-color:transparent; }
    .wf-sibling.active .wf-badge-rejected,
    .wf-sibling.active .wf-badge-danger { background:rgba(23,22,27,.34); color:#FF9E9E; border-color:rgba(255,107,107,.45); }
    .wf-sibling.active .wf-badge-pending,
    .wf-sibling.active .wf-badge-asm,
    .wf-sibling.active .wf-badge-cuti { background:rgba(23,22,27,.34); color:#FFD08A; border-color:rgba(255,184,77,.45); }
    .wf-sibling-top { display:flex; align-items:center; justify-content:space-between; gap:.5rem; }
    .wf-sibling-name { font-size:.88rem; font-weight:800; color:var(--cbm-text); }
    .wf-sibling-meta { display:flex; flex-wrap:wrap; gap:.45rem; font-size:.73rem; color:var(--cbm-text-muted); }
    .wf-badge { display:inline-flex; align-items:center; gap:.25rem; padding:.18rem .58rem; border-radius:999px; font-size:.72rem; font-weight:700; white-space:nowrap; }
    .wf-badge-pending,
    .wf-badge-asm,
    .wf-badge-cuti { background:var(--cbm-status-warning-bg); color:var(--cbm-status-warning-text); border:1px solid rgba(255,184,77,.3); }
    .wf-badge-approved,
    .wf-badge-tr,
    .wf-badge-spd { background:var(--cbm-status-success-bg); color:var(--cbm-status-success-text); border:1px solid rgba(61,220,151,.3); }
    .wf-badge-info { background:var(--cbm-status-info-bg); color:var(--cbm-status-info-text); border:1px solid rgba(91,127,255,.3); }
    .wf-badge-rejected,
    .wf-badge-sakit,
    .wf-badge-danger { background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text); border:1px solid rgba(255,107,107,.3); }
    .wf-badge-cancelled { background:var(--cbm-status-neutral-bg); color:var(--cbm-status-neutral-text); border:1px solid var(--cbm-border); }
    .wf-badge-neutral { background:var(--cbm-status-neutral-bg); color:var(--cbm-text); border:1px solid var(--cbm-border); }
    .cbm-light .wf-badge-approved,
    .cbm-light .wf-badge-tr,
    .cbm-light .wf-badge-spd { border-color:rgba(21,128,61,.26); }
    .cbm-light .wf-badge-info { border-color:rgba(29,78,216,.24); }
    .cbm-light .wf-badge-pending,
    .cbm-light .wf-badge-asm,
    .cbm-light .wf-badge-cuti { border-color:rgba(180,83,9,.26); }
    .cbm-light .wf-badge-rejected,
    .cbm-light .wf-badge-sakit,
    .cbm-light .wf-badge-danger { border-color:rgba(185,28,28,.24); }
    .wf-btn { display:inline-flex; align-items:center; gap:.35rem; border:1px solid var(--cbm-card-border); background:var(--cbm-input-bg); color:var(--cbm-text); padding:.42rem .85rem; border-radius:999px; font-size:.78rem; font-weight:600; cursor:pointer; transition:all .15s; text-decoration:none; }
    .wf-btn:hover { border-color:var(--cbm-blue); background:var(--cbm-nav-hover); color:var(--cbm-text); }
    .wf-btn-xs { padding:.28rem .68rem; font-size:.73rem; border-radius:999px; }
    .wf-btn-primary { background:var(--cbm-primary, #D2FC59); color:var(--cbm-primary-text, #17161B); border-color:transparent; font-weight:800; box-shadow:0 2px 10px rgba(210,252,89,.22); }
    .wf-btn-primary:hover { filter:brightness(0.95); background:var(--cbm-primary, #D2FC59); color:var(--cbm-primary-text, #17161B); border-color:transparent; }
    .cbm-light .wf-btn-primary { background:var(--cbm-primary, #17161B); color:var(--cbm-primary-text, #FFFFFF); border-color:var(--cbm-primary, #17161B); box-shadow:0 2px 8px rgba(23,22,27,.15); }
    .cbm-light .wf-btn-primary:hover { background:#2C2B33; color:#FFFFFF; border-color:#2C2B33; filter:none; }
    .wf-btn-success { background:var(--cbm-status-success-bg); color:var(--cbm-status-success-text); border:1px solid rgba(61,220,151,.3); font-weight:700; }
    .wf-btn-success:hover { filter:brightness(1.08); background:var(--cbm-status-success-bg); color:var(--cbm-status-success-text); border-color:var(--cbm-status-success); }
    .cbm-light .wf-btn-success { border-color:rgba(21,128,61,.28); }
    .wf-btn-danger { background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text); border:1px solid rgba(255,107,107,.3); font-weight:700; }
    .wf-btn-danger:hover { filter:brightness(1.08); background:var(--cbm-status-danger-bg); border-color:var(--cbm-status-danger); color:var(--cbm-status-danger-text); }
    .cbm-light .wf-btn-danger { border-color:rgba(185,28,28,.25); }
    .wf-btn-warn { background:var(--cbm-status-warning-bg); color:var(--cbm-status-warning-text); border:1px solid rgba(255,184,77,.3); font-weight:700; }
    .wf-btn-warn:hover { filter:brightness(1.08); background:var(--cbm-status-warning-bg); border-color:var(--cbm-status-warning); color:var(--cbm-status-warning-text); }
    .cbm-light .wf-btn-warn { border-color:rgba(180,83,9,.26); }
    .wf-pill-danger { background:var(--cbm-status-danger-bg) !important; color:var(--cbm-status-danger-text) !important; border-color:var(--cbm-status-danger) !important; font-weight:800; }
    .wf-pill-info { background:var(--cbm-status-info-bg) !important; color:var(--cbm-status-info-text) !important; border-color:var(--cbm-blue) !important; font-weight:800; }
    .wf-col-danger { background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text); font-weight:800; }
    .wf-col-info { background:var(--cbm-status-info-bg); color:var(--cbm-status-info-text); font-weight:800; }
    .wf-text-success { color:var(--cbm-status-success-text); font-weight:700; }
    .wf-text-danger { color:var(--cbm-status-danger-text); font-weight:700; }
    .wf-text-info { color:var(--cbm-blue); font-weight:700; }
    .wf-alert-danger { padding:.65rem .8rem; border-radius:.65rem; border:1px solid var(--cbm-status-danger); background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text); font-size:.82rem; }
    .wf-alert-warn { padding:.65rem .8rem; border-radius:.65rem; border:1px solid var(--cbm-status-warning); background:var(--cbm-status-warning-bg); color:var(--cbm-status-warning-text); font-size:.82rem; }
    .wf-toolbar { display:flex; flex-wrap:wrap; gap:.6rem; align-items:center; justify-content:space-between; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:1.125rem; padding:.85rem 1.1rem; }
    .wf-group { display:flex; flex-wrap:wrap; gap:.45rem; align-items:center; }
    .wf-modal-backdrop { position:fixed; inset:0; background:var(--cbm-overlay-bg); backdrop-filter:blur(6px); z-index:1200; display:flex; align-items:center; justify-content:center; padding:1rem; }
    .wf-modal { width:100%; max-width:44rem; background:var(--cbm-card-bg-elevated, #2C2B33); border:1px solid var(--cbm-card-border); border-radius:1.25rem; padding:1.35rem; box-shadow:0 20px 50px rgba(0,0,0,.6); max-height:90vh; overflow-y:auto; }
    .wf-emp-list { border:1px solid var(--cbm-input-border); border-radius:.75rem; max-height:11.5rem; overflow-y:auto; background:var(--cbm-input-bg); }
    .wf-emp-item { display:flex; align-items:center; justify-content:space-between; gap:.5rem; padding:.45rem .75rem; border-bottom:1px solid var(--cbm-divider); font-size:.78rem; cursor:pointer; }
    .wf-emp-item:hover { background:var(--cbm-nav-hover); }
    .wf-emp-item.selected { background:var(--cbm-status-info-bg); }
    .wf-notice { padding:.65rem .9rem; border-radius:.75rem; font-size:.79rem; border:1px solid var(--cbm-lavender-border); background:var(--cbm-lavender-surface); color:var(--cbm-lavender-text); }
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
