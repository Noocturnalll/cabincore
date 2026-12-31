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
    .wf-tab.on { background:var(--cbm-primary); color:var(--cbm-primary-text); border-color:var(--cbm-primary); font-weight:800; box-shadow:0 2px 10px var(--cbm-blue-glow); }
    .cbm-light .wf-tab.on { background:var(--cbm-primary); color:var(--cbm-primary-text); border-color:var(--cbm-primary); box-shadow:0 2px 8px rgba(37,41,67,.16); }
    .wf-tab[role="tab"][aria-selected="true"]::after { display:none; }
    .wf-tab-count { font-size:.72rem; font-weight:800; background:var(--cbm-bg-subtle); color:var(--cbm-text); padding:.08rem .46rem; border-radius:999px; }
    .wf-tab.on .wf-tab-count { background:rgba(255,255,255,.18); color:#FFFFFF; }
    .cbm-light .wf-tab.on .wf-tab-count { background:rgba(255,255,255,.18); color:#FFFFFF; }
    .wf-kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 10.5rem),1fr)); gap:.85rem; }
    .wf-kpi { background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:1.125rem; padding:1rem 1.15rem; box-shadow:var(--cbm-card-shadow); min-width:0; transition:border-color .15s ease, transform .15s ease; }
    .wf-kpi:hover { border-color:var(--cbm-blue); }
    .wf-kpi-t { font-size:.72rem; font-weight:700; letter-spacing:.01em; color:var(--cbm-text-muted); }
    .wf-kpi-v { font-size:1.6rem; font-weight:800; color:var(--cbm-text); line-height:1.15; margin:.3rem 0; letter-spacing:-.02em; }
    .wf-kpi-s { font-size:.72rem; color:var(--cbm-text-muted); }
    .wf-siblings { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 13rem),1fr)); gap:.75rem; }
    .wf-sibling { display:flex; flex-direction:column; gap:.4rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:1.125rem; padding:1rem 1.15rem; text-decoration:none; color:var(--cbm-text); box-shadow:var(--cbm-card-shadow); transition:border-color .15s, transform .15s, box-shadow .15s; }
    .wf-sibling:hover { border-color:var(--cbm-blue); transform:translateY(-2px); }
    .wf-sibling.active { background:var(--cbm-blue-gradient); border-color:transparent; color:#FFFFFF; box-shadow:0 10px 24px -8px rgba(58,86,240,.42); }
    .cbm-light .wf-sibling.active { background:var(--cbm-blue-gradient); border-color:transparent; color:#FFFFFF; box-shadow:0 10px 24px -8px rgba(46,75,224,.30); }
    .wf-sibling.active .wf-sibling-name { color:#FFFFFF; }
    .wf-sibling.active .wf-sibling-meta { color:rgba(255,255,255,.92); }
    .wf-sibling.active .wf-badge { background:rgba(255,255,255,.2); color:#FFFFFF; border-color:rgba(255,255,255,.32); }
    .wf-sibling.active .wf-badge-rejected,
    .wf-sibling.active .wf-badge-danger { background:rgba(239,68,68,.9); color:#FFFFFF; border-color:transparent; }
    .wf-sibling.active .wf-badge-pending,
    .wf-sibling.active .wf-badge-asm,
    .wf-sibling.active .wf-badge-cuti { background:rgba(255,255,255,.9); color:#17161B; border-color:transparent; }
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
    .wf-btn:disabled { opacity:.45; cursor:not-allowed; pointer-events:none; }
    .wf-btn-xs { padding:.28rem .68rem; font-size:.73rem; border-radius:999px; }
    .wf-btn-primary { background:var(--cbm-primary); color:var(--cbm-primary-text); border-color:var(--cbm-primary); font-weight:700; box-shadow:0 2px 10px var(--cbm-blue-glow); }
    .wf-btn-primary:hover { filter:brightness(1.08); background:var(--cbm-primary); color:var(--cbm-primary-text); border-color:var(--cbm-primary); }
    .cbm-light .wf-btn-primary { background:var(--cbm-primary); color:var(--cbm-primary-text); border-color:var(--cbm-primary); box-shadow:0 2px 8px rgba(37,41,67,.16); }
    .cbm-light .wf-btn-primary:hover { background:#32385C; color:#FFFFFF; border-color:#32385C; filter:none; }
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
    .wf-col-danger,
    .mod-table thead th.wf-col-danger,
    .mod-table tbody td.wf-col-danger { background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text); font-weight:800; }
    .wf-col-info,
    .mod-table thead th.wf-col-info,
    .mod-table tbody td.wf-col-info { background:var(--cbm-status-info-bg); color:var(--cbm-status-info-text); font-weight:800; }
    .wf-text-success,
    .mod-table tbody td.wf-text-success { color:var(--cbm-status-success-text); font-weight:700; }
    .wf-text-danger,
    .mod-table tbody td.wf-text-danger { color:var(--cbm-status-danger-text); font-weight:700; }
    .wf-text-info,
    .mod-table tbody td.wf-text-info { color:var(--cbm-status-info-text); font-weight:700; }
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

    /* Active Days & Absence Calendar (Clean White/Neutral — Click for Detail) */
    .wf-cal-head-stats { display:flex; flex-wrap:wrap; gap:.4rem; align-items:center; }
    .wf-cal-stat-chip { display:inline-flex; align-items:center; gap:.3rem; padding:.22rem .6rem; border-radius:999px; font-size:.72rem; font-weight:800; white-space:nowrap; }
    .wf-cal-stat-blue { background:var(--cbm-status-info-bg); color:var(--cbm-status-info-text); border:1px solid rgba(59,130,246,.28); }
    .wf-cal-stat-lime { background:var(--cbm-card-bg); color:var(--cbm-text); border:1px solid var(--cbm-card-border); }
    .wf-cal-stat-navy { background:var(--cbm-lavender-surface); color:var(--cbm-lavender-text); border:1px solid var(--cbm-lavender-border); }
    .wf-cal-stat-porcelain { background:var(--cbm-status-neutral-bg); color:var(--cbm-text); border:1px solid var(--cbm-card-border); }
    .wf-cal-legend { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.5rem .9rem; padding:.6rem 1.1rem; border-bottom:1px solid var(--cbm-divider); background:var(--cbm-card-bg-subtle); font-size:.73rem; color:var(--cbm-text-muted); }
    .wf-cal-swatch { display:inline-block; width:.72rem; height:.72rem; border-radius:.22rem; vertical-align:-1px; margin-right:.28rem; }
    .wf-cal-swatch.is-full { background:var(--cbm-card-bg); border:1px solid var(--cbm-border); }
    .wf-cal-swatch.is-absent { background:var(--cbm-lavender-surface); border:1px solid var(--cbm-lavender-border); }
    .wf-cal-swatch.is-inactive { background:var(--cbm-card-bg-subtle); border:1px dashed var(--cbm-card-border); }
    .cbm-light .wf-cal-swatch.is-full { background:var(--cbm-card-bg); border-color:var(--cbm-border); }
    .cbm-light .wf-cal-swatch.is-absent { background:var(--cbm-lavender-surface); border-color:var(--cbm-lavender-border); }
    .wf-cal-wrap { padding:.9rem 1rem 1rem; }
    .wf-cal-grid { display:grid; grid-template-columns:repeat(7, minmax(0, 1fr)); gap:.42rem; }
    .wf-cal-dow { text-align:center; font-family:'Montserrat', 'Helvetica Neue', sans-serif; font-size:.7rem; font-weight:800; letter-spacing:.04em; text-transform:uppercase; color:var(--cbm-text-muted); padding:.2rem 0; }
    .wf-cal-blank { min-height:66px; border-radius:.75rem; background:transparent; }
    .wf-cal-cell-btn {
        width:100%;
        min-height:68px;
        border-radius:.8rem;
        border:1px solid var(--cbm-card-border);
        background:var(--cbm-card-bg);
        color:var(--cbm-text);
        padding:.45rem .5rem;
        display:flex;
        flex-direction:column;
        justify-content:space-between;
        align-items:flex-start;
        text-align:left;
        cursor:pointer;
        font-family:inherit;
        transition:transform .14s cubic-bezier(.16,1,.3,1), box-shadow .16s ease, border-color .16s ease;
    }
    .wf-cal-cell-btn:hover { transform:translateY(-1px); border-color:var(--cbm-blue); }
    .wf-cal-cell-btn:active { transform:scale(.97); }
    .wf-cal-cell-btn.is-active-full { background:var(--cbm-card-bg); border-color:var(--cbm-card-border); color:var(--cbm-text); }
    .cbm-light .wf-cal-cell-btn.is-active-full { background:var(--cbm-card-bg); border-color:var(--cbm-card-border); color:var(--cbm-text); }
    .wf-cal-cell-btn.is-has-absent { background:var(--cbm-card-bg); border-color:var(--cbm-border); color:var(--cbm-text); }
    .cbm-light .wf-cal-cell-btn.is-has-absent { background:var(--cbm-card-bg); border-color:var(--cbm-border); color:var(--cbm-text); }
    .wf-cal-cell-btn.is-inactive { background:var(--cbm-card-bg-subtle); border-color:var(--cbm-divider); color:var(--cbm-text-muted); }
    .wf-cal-cell-btn.is-today { box-shadow:0 0 0 2px var(--cbm-blue); }
    .wf-cal-cell-btn.is-selected { box-shadow:0 0 0 2.5px var(--cbm-blue), 0 6px 16px var(--cbm-blue-glow); }
    .wf-cal-day-row { width:100%; display:flex; align-items:center; justify-content:space-between; gap:.2rem; }
    .wf-cal-day-num { font-family:'Montserrat', 'Helvetica Neue', sans-serif; font-size:.86rem; font-weight:800; line-height:1; }
    .wf-cal-mp { font-size:.66rem; font-weight:700; opacity:.85; white-space:nowrap; }
    .wf-cal-pill { font-size:.66rem; font-weight:800; line-height:1.15; padding:.14rem .46rem; border-radius:999px; white-space:nowrap; max-width:100%; overflow:hidden; text-overflow:ellipsis; }
    .wf-cal-cell-btn.is-active-full .wf-cal-pill { background:var(--cbm-bg-subtle); color:var(--cbm-text-muted); border:1px solid var(--cbm-card-border); }
    .cbm-light .wf-cal-cell-btn.is-active-full .wf-cal-pill { background:var(--cbm-bg-subtle); color:var(--cbm-text-muted); border:1px solid var(--cbm-card-border); }
    .wf-cal-cell-btn.is-has-absent .wf-cal-pill { background:var(--cbm-lavender-surface); color:var(--cbm-lavender-text); border:1px solid var(--cbm-lavender-border); }
    .cbm-light .wf-cal-cell-btn.is-has-absent .wf-cal-pill { background:var(--cbm-lavender-surface); color:var(--cbm-lavender-text); border:1px solid var(--cbm-lavender-border); }
    .wf-cal-cell-btn.is-inactive .wf-cal-pill { background:transparent; color:var(--cbm-text-muted); padding:0; }
    .wf-abs-list { display:flex; flex-direction:column; gap:.45rem; }
    .wf-abs-item { display:flex; flex-direction:column; gap:.18rem; padding:.55rem .65rem; border-radius:.65rem; border:1px solid var(--cbm-card-border); background:var(--cbm-card-bg-subtle); }
    .wf-abs-top { display:flex; align-items:center; justify-content:space-between; gap:.4rem; }
    .wf-abs-name { font-weight:800; font-size:.82rem; color:var(--cbm-text); }
    .wf-abs-cat { font-size:.68rem; font-weight:800; padding:.12rem .48rem; border-radius:999px; background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text); border:1px solid rgba(239,68,68,.28); white-space:nowrap; }
    .wf-abs-meta { font-size:.73rem; color:var(--cbm-text-muted); }

    /* Korhub 1–5 Absence Monitoring Cards & Detail Modal */
    .wf-kh-section { margin-bottom:.85rem; }
    .wf-kh-head { display:flex; flex-wrap:wrap; align-items:flex-start; justify-content:space-between; gap:.75rem 1rem; padding:.95rem 1.15rem; border-bottom:1px solid var(--cbm-divider); }
    .wf-kh-title-row { display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; }
    .wf-kh-title { font-family:'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size:1rem; font-weight:800; letter-spacing:-.015em; color:var(--cbm-text); }
    .wf-kh-summary-row { display:flex; flex-wrap:wrap; gap:.38rem; align-items:center; margin-top:.38rem; }
    .wf-kh-controls { display:flex; flex-wrap:wrap; align-items:center; gap:.38rem; }
    .wf-kh-grid { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:.75rem; padding:.95rem 1.1rem 1.1rem; }
    .wf-kh-card {
        width:100%;
        display:flex;
        flex-direction:column;
        gap:.55rem;
        padding:.9rem .95rem;
        border-radius:.95rem;
        border:1px solid var(--cbm-card-border);
        background:var(--cbm-card-bg);
        box-shadow:none;
        color:var(--cbm-text);
        text-align:left;
        font-family:inherit;
        cursor:pointer;
        will-change:transform;
        transition:transform .2s cubic-bezier(.16,1,.3,1), border-color .2s ease, box-shadow .22s ease, background-color .2s ease;
    }
    .wf-kh-card:hover {
        transform:translateY(-5px) scale(1.015);
        border-color:var(--cbm-blue);
        background:var(--cbm-card-bg-elevated, #252943);
        box-shadow:0 16px 32px -10px rgba(0,0,0,.55), 0 0 0 1px var(--cbm-blue-glow);
    }
    .cbm-light .wf-kh-card:hover {
        background:var(--cbm-card-bg);
        border-color:var(--cbm-blue);
        box-shadow:0 16px 30px -10px rgba(37,41,67,.22), 0 4px 12px -4px rgba(46,75,224,.16);
    }
    .wf-kh-card:focus-visible { outline:2px solid var(--cbm-blue); outline-offset:2px; }
    .wf-kh-card:active { transform:translateY(-1px) scale(.995); }
    .wf-kh-card-top { width:100%; display:flex; align-items:flex-start; justify-content:space-between; gap:.45rem; }
    .wf-kh-card-heading { display:flex; flex-direction:column; gap:.14rem; min-width:0; }
    .wf-kh-card-name { font-family:'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size:.95rem; font-weight:800; letter-spacing:-.015em; color:var(--cbm-text); line-height:1.2; }
    .wf-kh-card-pic { font-size:.76rem; font-weight:700; color:var(--cbm-blue); line-height:1.25; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .wf-kh-card-pic.is-empty { color:var(--cbm-text-sub); font-weight:500; font-style:italic; }
    .wf-kh-card-meta { font-size:.76rem; color:var(--cbm-text-muted); line-height:1.4; }
    .wf-kh-sta-wrap { display:flex; flex-wrap:wrap; gap:.3rem; }
    .wf-kh-sta-pill {
        display:inline-flex;
        align-items:center;
        gap:.22rem;
        padding:.18rem .5rem;
        border-radius:.45rem;
        font-size:.72rem;
        font-weight:800;
        border:1px solid var(--cbm-card-border);
        background:var(--cbm-card-bg-subtle);
        color:var(--cbm-text-muted);
    }
    .wf-kh-sta-pill.is-affected {
        background:var(--cbm-status-danger-bg);
        color:var(--cbm-status-danger-text);
        border-color:rgba(248,113,113,.38);
    }
    .cbm-light .wf-kh-sta-pill.is-affected {
        border-color:rgba(180,35,24,.28);
    }
    .wf-kh-cat-wrap { display:flex; flex-wrap:wrap; gap:.28rem; }
    .wf-kh-preview { display:flex; flex-direction:column; gap:.26rem; padding-top:.45rem; border-top:1px dashed var(--cbm-divider); }
    .wf-kh-preview-row { display:flex; align-items:center; justify-content:space-between; gap:.4rem; font-size:.76rem; line-height:1.35; }
    .wf-kh-preview-name { color:var(--cbm-text); font-weight:700; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; min-width:0; }
    .wf-kh-preview-tag { color:var(--cbm-text-muted); font-weight:600; white-space:nowrap; font-size:.71rem; flex-shrink:0; }
    .wf-kh-preview-more { font-size:.73rem; color:var(--cbm-text-muted); font-weight:700; }
    .wf-kh-card-foot { margin-top:auto; padding-top:.35rem; font-size:.75rem; font-weight:700; color:var(--cbm-blue); display:flex; align-items:center; justify-content:space-between; }
    .wf-kh-modal { max-width:66rem; padding:1.25rem 1.35rem; display:flex; flex-direction:column; gap:.85rem; }
    .wf-kh-modal-head { display:flex; align-items:flex-start; justify-content:space-between; gap:.75rem; flex-wrap:wrap; }
    .wf-kh-switcher { display:flex; flex-wrap:wrap; gap:.32rem; margin-top:.45rem; }
    .wf-kh-kpi-strip { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:.65rem; }
    .wf-kh-kpi-tile { background:var(--cbm-card-bg-subtle); border:1px solid var(--cbm-card-border); border-radius:.8rem; padding:.65rem .8rem; }
    .wf-kh-kpi-label { font-size:.74rem; font-weight:700; color:var(--cbm-text-muted); }
    .wf-kh-kpi-val { font-family:'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size:1.35rem; font-weight:800; letter-spacing:-.015em; color:var(--cbm-text); margin-top:.12rem; line-height:1.15; }
    .wf-kh-filters { display:flex; flex-direction:column; gap:.5rem; padding:.75rem .9rem; border-radius:.85rem; background:var(--cbm-card-bg-subtle); border:1px solid var(--cbm-card-border); }
    .wf-kh-filter-row { display:flex; flex-wrap:wrap; align-items:center; gap:.35rem; }
    .wf-kh-filter-label { font-size:.74rem; font-weight:800; color:var(--cbm-text-muted); min-width:3.8rem; }
    .wf-kh-table-scroll { max-height:46vh; overflow-y:auto; }
    .wf-kh-table-scroll thead th { position:sticky; top:0; z-index:2; background:var(--cbm-card-bg-elevated, #252943); border-bottom:1px solid var(--cbm-card-border); }
    .cbm-light .wf-kh-table-scroll thead th { background:var(--cbm-card-bg-subtle); }
    .wf-kh-modal-foot { display:flex; align-items:center; justify-content:space-between; gap:.5rem; flex-wrap:wrap; padding-top:.65rem; border-top:1px solid var(--cbm-divider); }
    @media (max-width: 1200px) {
        .wf-kh-grid { grid-template-columns:repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 860px) {
        .wf-kh-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        .wf-kh-kpi-strip { grid-template-columns:repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 600px) {
        .wf-kh-grid { grid-template-columns:1fr; padding:.75rem .85rem .9rem; }
        .wf-kh-head { padding:.8rem .85rem; }
        .wf-kh-modal { padding:1rem; }
    }

    /* Resign Monitoring Cards, Timeline & Detail Modal */
    .wf-res-section { margin-bottom:.85rem; }
    .wf-res-grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:.75rem; padding:.95rem 1.1rem; }
    .wf-res-card {
        width:100%;
        display:flex;
        flex-direction:column;
        gap:.45rem;
        padding:.9rem .95rem;
        border-radius:.95rem;
        border:1px solid var(--cbm-card-border);
        background:var(--cbm-card-bg);
        box-shadow:none;
        color:var(--cbm-text);
        text-align:left;
        font-family:inherit;
        cursor:pointer;
        will-change:transform;
        transition:transform .2s cubic-bezier(.16,1,.3,1), border-color .2s ease, box-shadow .22s ease, background-color .2s ease;
    }
    .wf-res-card:hover {
        transform:translateY(-5px) scale(1.015);
        border-color:var(--cbm-blue);
        background:var(--cbm-card-bg-elevated, #252943);
        box-shadow:0 16px 32px -10px rgba(0,0,0,.55), 0 0 0 1px var(--cbm-blue-glow);
    }
    .cbm-light .wf-res-card:hover {
        background:var(--cbm-card-bg);
        border-color:var(--cbm-blue);
        box-shadow:0 16px 30px -10px rgba(37,41,67,.22), 0 4px 12px -4px rgba(46,75,224,.16);
    }
    .wf-res-card:focus-visible { outline:2px solid var(--cbm-blue); outline-offset:2px; }
    .wf-res-card:active { transform:translateY(-1px) scale(.995); }
    .wf-res-card-label { font-size:.75rem; font-weight:700; color:var(--cbm-text-muted); }
    .wf-res-card-val { font-family:'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size:1.55rem; font-weight:800; letter-spacing:-.02em; color:var(--cbm-text); line-height:1.15; }
    .wf-res-card-sub { font-size:.75rem; color:var(--cbm-text-sub); line-height:1.35; }
    .wf-res-card-foot { margin-top:auto; padding-top:.3rem; font-size:.74rem; font-weight:700; color:var(--cbm-blue); display:flex; align-items:center; justify-content:space-between; }
    .wf-res-timeline { display:flex; flex-wrap:wrap; align-items:center; gap:.4rem; padding:.65rem 1.1rem; border-top:1px solid var(--cbm-divider); border-bottom:1px solid var(--cbm-divider); background:var(--cbm-card-bg-subtle); }
    .wf-res-timeline-label { font-size:.74rem; font-weight:800; color:var(--cbm-text-muted); margin-right:.2rem; }
    .wf-res-preview-foot { display:flex; align-items:center; justify-content:space-between; gap:.5rem; flex-wrap:wrap; padding:.65rem 1.1rem; border-top:1px solid var(--cbm-divider); }
    @media (max-width: 960px) {
        .wf-res-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 600px) {
        .wf-res-grid { grid-template-columns:1fr; padding:.75rem .85rem .9rem; }
        .wf-res-timeline { padding:.6rem .85rem; }
    }
    @media (max-width: 639px) {
        .wf-toolbar { padding:.7rem .85rem; gap:.55rem; }
        .wf-group { width:100%; }
        .wf-group > input,
        .wf-group > select { flex:1 1 8.5rem; min-width:0; max-width:100%; }
        .wf-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); gap:.6rem; }
        .wf-kpi { padding:.85rem .9rem; }
        .wf-kpi-v { font-size:1.35rem; }
        .wf-cal-wrap { padding:.65rem .6rem .8rem; }
        .wf-cal-grid { gap:.28rem; }
        .wf-cal-blank { min-height:52px; }
        .wf-cal-cell-btn { min-height:52px; padding:.32rem .28rem; border-radius:.6rem; align-items:center; }
        .wf-cal-day-row { justify-content:center; }
        .wf-cal-mp { display:none; }
        .wf-cal-pill { font-size:.6rem; padding:.1rem .28rem; }
    }
</style>
